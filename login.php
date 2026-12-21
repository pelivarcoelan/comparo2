<?php

include_once 'includes.php';

$js = array("js/vendor/jquery.min.js",
            "js/vendor/jquery-ui/jquery-ui.min.js",
            "js/vendor/js.cookie.min.js", "js/comparo-cookie.js",
            "js/comparo-options.js",
            "js/comparo-menuindex.js");

$smarty->assign("js", $js);
$smarty->assign("css", array("styles/comparo.css"));

if ( isset($_GET['disconnect']) ) {
  comparo_logout();
  header("location:login.php");
  exit;
}

if ( $user->isLogged() ) { header("location:index.php"); exit; }


if ( isset($_POST['login']) ) {
  try {
    $uid = comparo_authenticate(req_string($_POST, 'username'), trim(req_string($_POST, 'password')));
    if ( ! $uid ) throw new Exception("Logins invalides");

    comparo_login($uid);
    header("location:index.php");
    exit;
  } catch ( Exception $e ) {
    $smarty->assign("error", $e->getMessage());
  }
}

$smarty->display("login.tpl");
