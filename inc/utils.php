<?php

// On cherche à partir d'un temps en secondes, à obtenir le tag type 00:00:02,200
function get_timetag($time) {
  // Le chiffre après la virgule
  $mil = round(($time - floor($time)) * 1000);
  // Le chiffre des heures
  $hou = floor($time / 3600);
  // Et les minutes
  $min = floor(($time - ($hou*3600)) / 60);
   // Et les secondes
  $sec = floor($time - ($hou*3600) - ($min*60));
  
  $mil = str_pad(strval($mil), 3, "0", STR_PAD_LEFT);
  $hou = str_pad(strval($hou), 2, "0", STR_PAD_LEFT); 
  $min = str_pad(strval($min), 2, "0", STR_PAD_LEFT); 
  $sec = str_pad(strval($sec), 2, "0", STR_PAD_LEFT); 
  return $hou.":".$min.":".$sec.",".$mil;
}

function extract_array($st, $data) {
  $retour = array();
  foreach ( $st as $id => $line ) {
    $retour[$id] = $line[$data];
  }
  return $retour;
}

function byteConvert( $bytes ) {
    if ($bytes<=0)
        return '0 Byte';
    
    $convention=1024; //[1000->10^x|1024->2^x]
    $s=array('B', 'kB', 'MB', 'GB', 'TB', 'PB', 'EB', 'ZB');
    $e=(int) floor(log($bytes,$convention));
    return round($bytes/pow($convention,$e),2).' '.$s[$e];
}

function rand_str($length=8,$maj=false,$addchrs='') {
  $letters = 'abcdefghijklmnopqrstuvwxyz1234567890'.$addchrs.(($maj) ? "ABCDEFGHIJKLMNOPQRSTUVWXYZ" : "");
  $number = strlen($letters)-1;
  $rand = '';
  for ($i = 0; $i<$length; $i++)
    $rand .=  $letters[random_int(0,$number)];

  return $rand;
}

function filter($in) {
  // Les classes ci-dessous sont des octets ISO-8859-1 (le fichier l'était à l'origine) :
  // on garde exactement le même comportement qu'avant la conversion du fichier en UTF-8.
  if ( ! is_scalar($in) ) return '';
  $search = array('@[\xE9\xE8\xEA\xEB\xCA\xCB]@i', '@[\xE0\xE2\xE4\xC2\xC4]@i', '@[\xEE\xEF\xCE\xCF]@i',
                  '@[\xFB\xF9\xFC\xDB\xDC]@i', '@[\xF4\xF6\xD4\xD6]@i', '@[\xE7]@i', '@[ ]@i', '@[^a-zA-Z0-9_]@');
  $replace = array('e', 'a', 'i', 'u', 'o', 'c', '_', '');
  return preg_replace($search, $replace, (string) $in);
}

// htmlentities configuré
function convert($str) {
  if ( is_array($str) ) {
    return array_map("convert", $str);
  }
  if ( $str === null ) return '';
  return htmlspecialchars((string) $str, ENT_COMPAT | ENT_HTML401 | ENT_SUBSTITUTE, "UTF-8");
}

function addslashes_a($str) {
  if ( is_array($str) ) {
    return array_map("addslashes_a", $str);
  }
  return addslashes((string) $str);
}

function save_error($string) {
  global $db;
  
  $db->insert("erreurs", array("error" => $string, "heure" => date('Y-m-d H:i:s')));
}

// Lecture d'un paramètre ($_GET, $_POST, $_COOKIE...) sous forme de chaîne.
// En PHP 8, trim()/preg_match() sur un tableau (ex. ?id[]=x) provoquent une erreur fatale.
function req_string($from, $key, $default = '') {
  if ( isset($from[$key]) && is_scalar($from[$key]) ) return (string) $from[$key];
  return $default;
}

// Tronque une chaîne UTF-8 à la taille d'une colonne SQL (le mode strict de MariaDB refuse les dépassements)
function db_truncate($str, $length) {
  return mb_substr((string) $str, 0, $length, 'UTF-8');
}
