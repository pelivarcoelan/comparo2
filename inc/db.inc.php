<?php

class db {
  var $config = array();
  var $connexion = null;

  function __construct() {
    global $config;

    $this->config = $config;

    // Depuis PHP 8.1, mysqli lève des exceptions par défaut : on garde le comportement
    // historique (valeur de retour false + message d'erreur) attendu par le reste du code.
    mysqli_report(MYSQLI_REPORT_OFF);

    $this->connexion = @new mysqli($this->config['mysql_server'], $this->config['mysql_user'], $this->config['mysql_pass'], $this->config['mysql_db']);
    if ( $this->connexion->connect_errno ) {
      die("Connection au serveur SQL impossible / Impossible de selectionner la base de donnees");
    }
    $this->connexion->set_charset(isset($this->config['mysql_charset']) ? $this->config['mysql_charset'] : 'utf8mb4');
  }

  function query($query) {
    $sql = $this->connexion->query($query);
    if ( $sql === false ) {
      // Comme avant, on affiche l'erreur SQL, sauf si 'hide_sql_errors' est activé dans la config.
      die(empty($this->config['hide_sql_errors']) ? $this->connexion->error : "Erreur SQL");
    }
    return $sql;
  }

  function insert($table, $data) {
    $data = array_map(array($this, 'escape'), $data);

    $champs = implode(", ", array_keys($data));
    $values = '"'.implode('", "', $data).'"';

    return $this->query("INSERT INTO {$table} ({$champs}) VALUES ({$values})");
  }

  function update($table, $data, $where = false) {
    $data = array_map(array($this, 'escape'), $data);

    $values = array();
    foreach ( $data as $champ => $value ) {
      $values[] = $champ." = '{$value}'";
    }

    $values = implode(', ', $values);
    return $this->query("UPDATE {$table} SET {$values}".($where ? " WHERE ".$where : ""));
  }

  function insertid() {
    return $this->connexion->insert_id;
  }

  function affectedrows() {
    return $this->connexion->affected_rows;
  }

  function free($req) {
    if ( $req instanceof mysqli_result ) $req->free();
    return true;
  }

  function escape($str) {
    // Comme en PHP 7 (où un tableau donnait une chaîne vide), sans l'avertissement « Array to string conversion »
    if ( is_array($str) || is_object($str) ) $str = '';
    return $this->connexion->real_escape_string((string) $str);
  }

  function fetch_assoc($query) {
    return $query->fetch_assoc();
  }

  function fetch_array($query) {
    return $query->fetch_array();
  }

  function num_rows($query) {
    return $query->num_rows;
  }

}
