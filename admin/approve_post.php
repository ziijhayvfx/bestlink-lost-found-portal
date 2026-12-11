<?php
require_once __DIR__.'/../config.php';
require_role(['osas','admin']);
if($_SERVER['REQUEST_METHOD']!=='POST'){ header("Location: listings.php?tab=pending"); exit; }
verify_csrf();
$id=(int)($_POST['id']??0);
$pdo->prepare("UPDATE items SET status='listed', approved_by=? WHERE id=?")->execute([current_user()['id'],$id]);
$item=$pdo->query("SELECT * FROM items WHERE id=$id")->fetch();
if($item){
  audit($pdo,'post_approved',"Item #$id '{$item['title']}' approved");
  notify_user($pdo,$item['reported_by'],"Report Approved","Your {$item['report_type']} report '{$item['title']}' is now listed.","../my_reports.php");
  if($item['report_type']=='lost'){
    foreach(find_matches_for_lost($pdo,$item,3) as $m){
      notify_user($pdo,$item['reported_by'],"Potential Match","Found '{$m['title']}' matches your lost '{$item['title']}' ({$m['_match']['score']}%).","../dashboard.php");
    }
  } else {
    foreach(find_matches_for_found($pdo,$item,3) as $m){
      notify_user($pdo,$m['reported_by'],"Potential Match","Found '{$item['title']}' may match your lost '{$m['title']}'.","../dashboard.php");
    }
  }
}
header("Location: listings.php?tab=pending");
