<?php

// On ne met pas de cache, les informations changent tout le temps
header("Cache-Control: no-cache, must-revalidate"); // HTTP/1.1
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT"); // Date du passé
header('Content-Type: text/html; charset=utf-8');
include_once __DIR__.'/config.inc.php';

// Extensions PHP nécessaires (paquets php8.x-mysql et php8.x-mbstring sous Debian/Ubuntu)
foreach ( array('mysqli', 'mbstring', 'iconv', 'zlib') as $ext ) {
  if ( ! extension_loaded($ext) ) {
    die("Extension PHP manquante : {$ext}. Installez-la puis redémarrez le serveur web.");
  }
}

if ( ! is_file(__DIR__.'/vendor/autoload.php') ) {
  die("Dépendances manquantes : lancez « composer install --no-dev » à la racine de Comparo.");
}
require_once __DIR__.'/vendor/autoload.php';

include_once __DIR__.'/inc/utils.php';
include_once __DIR__.'/inc/db.inc.php';
include_once __DIR__.'/inc/auth.inc.php';

$db = new db();
$user = new User();

$smarty = new \Smarty\Smarty();
$smarty->setTemplateDir(__DIR__.'/templates');
$smarty->setCompileDir(isset($config['compile_dir']) ? $config['compile_dir'] : __DIR__.'/templates_c');
// Smarty 2 ignorait silencieusement les variables non assignées : on garde ce comportement
$smarty->muteUndefinedOrNullWarnings();
// Smarty 5 n'autorise plus les fonctions PHP comme modificateurs sans enregistrement explicite
$smarty->registerPlugin(\Smarty\Smarty::PLUGIN_MODIFIER, 'convert', 'convert');

$smarty->assign("user", $user);
// Les pages teams/ remplacent "user" par un tableau : l'en-tête utilise donc sa propre variable
$smarty->assign("current_user", $user);

function show_error($msg, $url = "index.php", $exit = true) {
  global $smarty, $useAPI;

  if ( isset($useAPI) && $useAPI ) {
    echo "ERR:".$msg;
    if ( $exit ) exit;
  }

  $smarty->assign("msg", $msg);
  $smarty->assign("url", $url);
  $smarty->display('error.tpl');
  if ( $exit ) exit;
}
