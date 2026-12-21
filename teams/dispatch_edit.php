<?php

include_once '../includes.php';
include_once '../inc/auth.inc.php';
include_once 'common.php';

$smarty->assign("css", array("styles/teams.css", "js/vendor/jquery-ui/jquery-ui.min.css"));
$smarty->assign("js", array("js/vendor/jquery.min.js",
                            "js/vendor/jquery-ui/jquery-ui.min.js",
                            "js/team/dispatch.js"));


$sub = get_sub();

$index = get_get_val("step");
$index = set_in_range($index, 0, 4, 0);

if ( isset($_POST['set_dispatch']) ) {
  $mode = get_post_val("mode", 0);
  $mode = set_in_range($mode, 0, 1, 0);

  $step = get_post_val("step");
  $step = set_in_range($step, 0, 4, 0);

  $db->query("INSERT INTO dispatch_modes (subid,`index`,mode) VALUES ('{$sub['subid']}','{$step}','{$mode}') "
                       ."ON DUPLICATE KEY UPDATE mode='{$mode}'");

  $db->query("DELETE FROM dispatch WHERE step = '{$step}' AND subid = '{$sub['subid']}'");
  
  $i = 0;
  while ( $uid = get_post_val("job_uid", false, false, $i) ) {
    $db->insert("dispatch", array("userid" => intval($uid),
                                  "`index`" => $i,
                                  "subid" => $sub['subid'],
                                  "`from`" => set_in_range(get_post_val("job_from", 0, false, $i), 0, 100, 0),
                                  "`to`" => set_in_range(get_post_val("job_to", 0, false, $i), 0, 100, 0),
                                  "step" => $step));
    $i++;
  }
  
  header("location:dispatch.php?sid={$sub['subid']}&action=updated");
  exit;
}

// mode
$mode = 0;
$sql = $db->query("SELECT mode FROM dispatch_modes WHERE `index` = {$index} AND subid = '{$sub['subid']}' AND mode = '1'");

if ( $sql->num_rows ) $mode = 1;

// Jobs
$js_data = array();
$sql = $db->query("SELECT * FROM dispatch d JOIN users u ON u.uid = d.userid WHERE step = '{$index}' AND subid = '{$sub['subid']}' ORDER BY `index` ASC");
$jobs = array();
while ( $row = $sql->fetch_assoc() ) {
  $jobs[] = $row;
  $js_data[] = "[{$row['uid']},\"".addslashes($row['username'])."\",{$row['from']},{$row['to']}]";
}

// Users
$users = array();
$users[] = array(intval($sub['userid']), $sub['username']);

// List members
$sql = $db->query("SELECT u.uid, u.username FROM users_teams ut "
                ."JOIN users u ON ut.userid = u.uid "
                ."WHERE ut.teamid = '{$sub['teamid']}' AND status = '1' ORDER BY username ASC");
while ( $row = $sql->fetch_assoc() ) {
  $users[] = array(intval($row['uid']), $row['username']);
}

$smarty->assign("jobs", convert($jobs));
$smarty->assign("users", convert($users));
$smarty->assign("step", $index);
$smarty->assign("alerts", $alerts);
$smarty->assign("js_head", "var dispatch = [".implode(",",$js_data)."];\nvar mode = {$mode};\nvar timing = ".intval($sub['timing']).";");
$smarty->display("teams/dispatch_edit.tpl");
