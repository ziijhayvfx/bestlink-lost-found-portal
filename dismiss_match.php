<?php
require_once __DIR__.'/config.php';
require_login();
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  $lost=(int)($_POST['lost_id']??0); $found=(int)($_POST['found_id']??0);
  if($lost && $found){
    try{ $pdo->prepare("INSERT IGNORE INTO dismissed_matches (lost_id,found_id,user_id) VALUES (?,?,?)")->execute([$lost,$found,current_user()['id']]); }catch(Throwable $e){}
    audit($pdo,'match_dismissed',"Match lost #$lost / found #$found dismissed");
  }
}
header("Location: dashboard.php");
