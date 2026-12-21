<?php

include_once '../includes.php';

$uid = comparo_authenticate(trim(req_string($_POST, 'username')), trim(req_string($_POST, 'password')));
if ( $uid ) {
  comparo_login($uid);
  header("location:index.php");
  exit;
}

echo "LOGIN INVALIDE";
