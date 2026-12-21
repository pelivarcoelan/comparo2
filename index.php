<?php

include_once 'includes.php';

$js = array("js/vendor/jquery.min.js",
            "js/vendor/jquery-ui/jquery-ui.min.js",
            "js/vendor/js.cookie.min.js", "js/comparo-cookie.js",
            "js/comparo-options.js",
            "js/comparo-menuindex.js");

$smarty->assign("js", $js);
$smarty->assign("css", array("styles/comparo.css"));


$smarty->display("index.tpl");