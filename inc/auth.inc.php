<?php

class User {
  var $_userData = false;
  var $_teams = array();

  function __construct() {
    global $db;

    // Session : jeton aléatoire dans le cookie, seule son empreinte SHA-256 est en base (table user_sessions)
    $token = isset($_COOKIE['comparoSession']) && is_string($_COOKIE['comparoSession']) ? $_COOKIE['comparoSession'] : '';
    if ( preg_match('/^[0-9a-f]{64}$/', $token) ) {
      $sql = $db->query("SELECT u.uid, u.username, u.email, i.invits FROM user_sessions s "
                        ."JOIN users u ON u.uid = s.uid "
                        ."LEFT OUTER JOIN (SELECT COUNT(*) as invits, userid FROM users_teams WHERE status = '0' GROUP BY userid) i ON i.userid = u.uid "
                        ."WHERE s.token = '".hash('sha256', $token)."' AND s.expires > '".date('Y-m-d H:i:s')."'");
      // fetch_assoc() renvoie null (et non false) quand il n'y a pas de ligne
      $this->_userData = $sql ? ($sql->fetch_assoc() ?: false) : false;
      $uid = $this->_userData ? intval($this->_userData['uid']) : 0;

      if ( $this->_userData ) {
        $sql = $db->query("SELECT t.teamid FROM teams t LEFT OUTER JOIN users_teams ut ON ut.teamid = t.teamid WHERE t.userid = '{$uid}' OR (ut.userid = '{$uid}' and ut.status = '1')");
        while ( $t = $sql->fetch_assoc() )
          $this->_teams[] = intval($t['teamid']);
        $this->_teams = array_values(array_unique($this->_teams));
      }
    }
  }

  function isLogged() {
    return ($this->_userData !== false);
  }

  function username() {
    return $this->_userData ? $this->_userData['username'] : '';
  }

  function check_connected() {
    if ( ! $this->isLogged() ) {
      echo "Vous n'etes pas identifie";
      exit;
    }
  }

  // Données de l'utilisateur sous forme de tableau, utilisées par le module teams/
  function toArray() {
    return array("uid" => intval($this->_userData['uid']),
                 "username" => $this->_userData['username'],
                 "email" => $this->_userData['email'],
                 "invits" => intval($this->_userData['invits']),
                 "teams" => $this->_teams);
  }
}

// Point d'entrée utilisé par le module teams/ (la classe n'existait pas dans le code d'origine)
class auth {
  static function check_connected() {
    global $user;

    if ( ! ($user instanceof User) ) $user = new User();
    $user->check_connected();
    return $user->toArray();
  }
}

// --- Mots de passe et sessions -------------------------------------------------------------
// Les mots de passe étaient hachés en SHA-1 (+ grain de sel commun) et ce hachage servait de cookie
// de connexion permanent. Désormais : password_hash() (bcrypt) et un jeton de session aléatoire.
// Les anciens hachages SHA-1 sont convertis automatiquement à la connexion suivante.

function comparo_hash_password($password) {
  return password_hash($password, PASSWORD_DEFAULT);
}

// Renvoie l'uid si l'identifiant et le mot de passe sont bons, false sinon
function comparo_authenticate($username, $password) {
  global $db, $config;

  $sql = $db->query("SELECT uid, password FROM users WHERE username = '".$db->escape($username)."'");
  $row = $sql ? $sql->fetch_assoc() : null;
  if ( ! $row ) {
    password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG'); // temps constant
    return false;
  }

  $stored = $row['password'];
  if ( preg_match('/^[0-9a-f]{40}$/', $stored) ) {
    // Ancien format SHA-1
    $salt = isset($config['grain_de_sel']) ? $config['grain_de_sel'] : '';
    $ok = hash_equals($stored, sha1($password.$salt));
    // Mot de passe accentué enregistré autrefois en Latin-1 / Windows-1252
    if ( ! $ok && preg_match('/[^\x00-\x7F]/', $password) ) {
      $legacy = @iconv('UTF-8', 'Windows-1252//IGNORE', $password);
      $ok = $legacy !== false && hash_equals($stored, sha1($legacy.$salt));
    }
    $rehash = $ok;
  }
  else {
    $ok = password_verify($password, $stored);
    $rehash = $ok && password_needs_rehash($stored, PASSWORD_DEFAULT);
  }

  if ( ! $ok ) return false;
  if ( $rehash ) {
    $db->query("UPDATE users SET password = '".$db->escape(comparo_hash_password($password))."' WHERE uid = '".intval($row['uid'])."'");
  }
  return intval($row['uid']);
}

function comparo_set_cookie($name, $value, $expires) {
  global $config;
  setcookie($name, $value, array(
    'expires' => $expires,
    'path' => isset($config['cookie_path']) ? $config['cookie_path'] : '/',
    'secure' => ! empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax'));
}

function comparo_login($uid) {
  global $db;
  $token = bin2hex(random_bytes(32));
  $expires = time() + 60*60*24*30;
  $db->query("DELETE FROM user_sessions WHERE expires < '".date('Y-m-d H:i:s')."'");
  $db->insert("user_sessions", array("token" => hash('sha256', $token), "uid" => intval($uid), "expires" => date('Y-m-d H:i:s', $expires)));
  comparo_set_cookie("comparoSession", $token, $expires);
}

function comparo_logout() {
  global $db;
  if ( isset($_COOKIE['comparoSession']) && is_string($_COOKIE['comparoSession']) && preg_match('/^[0-9a-f]{64}$/', $_COOKIE['comparoSession']) ) {
    $db->query("DELETE FROM user_sessions WHERE token = '".hash('sha256', $_COOKIE['comparoSession'])."'");
  }
  comparo_set_cookie("comparoSession", "", 1);
  // Cookies de l'ancien système, devenus inutiles
  comparo_set_cookie("comparoUid", "", 1);
  comparo_set_cookie("comparoPass", "", 1);
}
