<?php

include_once 'includes.php';
include_once 'inc/key.php';
error_reporting(0);
$action = req_string($_POST, 'action');
if ( $action == "set" ) {
  $privateKey = isset($_POST['privateKey']) ? filter($_POST['privateKey']) : -1;
  $comparo = isset($_POST['comparo']) ? filter($_POST['comparo']) : -1;
  $index = isset($_POST['index']) ? intval($_POST['index']) : -1;
  // `text` est un TINYTEXT : 255 octets au plus (le mode strict refuse les dépassements)
  $value = $db->escape(mb_strcut(trim(req_string($_POST, 'value')), 0, 255, 'UTF-8'));
    
  // Vérification clé
  $idComparo = check_key($comparo, $privateKey);
    
  if ( $idComparo !== false && $idComparo !== null ) {
    if ( $value == "" ) {
      $sql = $db->query("DELETE FROM commentaires WHERE `index` = '{$index}' AND comparo = '{$idComparo}' LIMIT 1");
      if ( $sql ) { echo "ok"; exit; }
      else { echo "Erreur lors de l'enregistrement du commentaire"; exit; }
    }
    else {   
      $i = $db->query("INSERT INTO commentaires (comparo, `index`, text, heure) VALUES ('{$idComparo}', '{$index}', '{$value}', '".date('Y-m-d H:i:s')."') "
                      ."ON DUPLICATE KEY UPDATE text = '{$value}', heure = '".date('Y-m-d H:i:s')."'");
      if ( $i ) { echo "ok"; exit; }
      else { echo "Erreur lors de l'enregistrement du commentaire"; exit; }
    }
  }
  else {
    echo "Vous n'avez pas les droits pour ajouter un commentaire sur ce comparo"; exit;
  }
}

elseif ( $action == "discuss" ) {
  $comparo = isset($_POST['comparo']) ? filter($_POST['comparo']) : -1;
  $index = isset($_POST['index']) ? intval($_POST['index']) : -1;
  $value = db_truncate(trim(req_string($_POST, 'value')), 256);
  $pseudo = db_truncate(trim(req_string($_POST, 'pseudo')), 32);
    
  $sql = $db->query("SELECT id FROM comparos WHERE id = '{$comparo}' AND discuss = '1'");
  if ( $sql->num_rows ) {
    $i = $db->insert("discuss", array("comparo" => $comparo, "ind" => $index, "value" => $value, "pseudo" => $pseudo, "heure" => date('Y-m-d H:i:s')));
    if ( $i ) { echo $db->insertid(); exit; }
    else { echo "Erreur lors de l'enregistrement du commentaire"; exit; }
  }
  else {
    echo "Il est impossible de discuter sur ce comparo"; exit;
  }
}

elseif ( $action == "get" ) {
  $comparo = isset($_POST['comparo']) ? filter($_POST['comparo']) : -1;
  
  header("content-type: application/xml");
  echo "<?xml version=\"1.0\" encoding=\"utf-8\" ?>\n";
  echo "<data>\n";
  $sql = $db->query("SELECT `index`, text FROM commentaires WHERE comparo = '{$comparo}'");
  while ( $com = $sql->fetch_assoc() ) {
    echo "<commentaire index=\"".$com['index']."\">".convert($com['text'])."</commentaire> \n";  
  }
  $sql = $db->query("SELECT id, ind, value, pseudo FROM discuss WHERE comparo = '{$comparo}' ORDER BY id ASC");
  while ( $dis = $sql->fetch_assoc() ) {
    echo "<discuss id=\"{$dis['id']}\" index=\"".$dis['ind']."\" pseudo=\"".convert($dis['pseudo'])."\">".convert($dis['value'])."</discuss> \n";  
  }
  
  $sql = $db->query("SELECT idline, value FROM modified_lines WHERE comparoid = '{$comparo}' ORDER BY idline ASC");
  while ( $mod = $sql->fetch_assoc() ) {
    echo "<modif idline=\"{$mod['idline']}\">".convert($mod['value'])."</modif> \n";  
  }
  
  
  echo "</data>";
  exit;
}

elseif ( $action == "disable_discuss" || $action == "enable_discuss" ) {
  $privateKey = isset($_POST['privateKey']) ? filter($_POST['privateKey']) : -1;
  $comparo = isset($_POST['comparo']) ? filter($_POST['comparo']) : -1;
  $idComparo = check_key($comparo, $privateKey);
    
  // La condition d'origine (!== false || !== null) était toujours vraie : n'importe qui pouvait modifier ce réglage
  if ( $idComparo !== false && $idComparo !== null ) {
    if ( $db->query("UPDATE comparos SET discuss = '".($action == "disable_discuss" ? "0" : "1" )."' WHERE id = '{$comparo}' LIMIT 1") ) {
      echo "ok"; exit;
    }    
  }
  else {
    echo "Vous n'avez pas les droits pour gérer les discussions sur ce comparo"; exit;
  }
}

elseif ( $action == "delete" ) {
  $privateKey = isset($_POST['privateKey']) ? filter($_POST['privateKey']) : -1;
  $comparo = isset($_POST['comparo']) ? filter($_POST['comparo']) : -1;
  $idComparo = check_key($comparo, $privateKey);
  $idDiscuss = isset($_POST['discussId']) ? intval($_POST['discussId']) : -1;
    
  if ( $idComparo != false || $idComparo != null ) {
    if ( $db->query("DELETE FROM discuss WHERE comparo = '{$comparo}' AND id = '{$idDiscuss}' LIMIT 1") ) {
      if ( $db->affectedrows() ) {
        echo "ok"; exit;
      }
      else {
        echo $idDiscuss; exit;
      }
    }    
  }
  else {
    echo "Vous n'avez pas les droits pour gérer les discussions sur ce comparo"; exit;
  }
}

elseif ( $action == "modif" ) {
  $comparo = isset($_POST['comparo']) ? filter($_POST['comparo']) : -1;
  $privateKey = isset($_POST['privateKey']) ? filter($_POST['privateKey']) : -1;
  $idLine = isset($_POST['idline']) ? intval($_POST['idline']) : -1;
  $value = $db->escape(req_string($_POST, 'value'));
  $index = isset($_POST['index']) ? intval($_POST['index']) : "Erreur : aucun index spécifié";
  
  // Vérification clé
  $idComparo = check_key($comparo, $privateKey);
  
  if ( $idComparo !== false && $idComparo !== null ) {
    $db->query("INSERT INTO modified_lines(comparoid, idline, value) VALUES('{$idComparo}', '{$idLine}', '{$value}') ON DUPLICATE KEY UPDATE value = '{$value}'");
    echo $index; exit;
  } else {
    echo "Vous n'avez pas les droits pour modifier ce comparo"; exit;
  }
}

else {
  echo "Erreur dans la requête";
}
