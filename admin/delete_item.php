<?php
require_once __DIR__.'/../config.php';
require_role(['osas','admin']);
if($_SERVER['REQUEST_METHOD']!=='POST'){ header("Location: listings.php?tab=all"); exit; }
verify_csrf();
$id=(int)($_POST['id']??0);
$it=$pdo->query("SELECT * FROM items WHERE id=$id")->fetch();
if($it){
    if(!empty($it['photo']) && file_exists(__DIR__.'/../'.$it['photo'])) @unlink(__DIR__.'/../'.$it['photo']);
    foreach($pdo->query("SELECT proof_photo FROM claims WHERE item_id=$id AND proof_photo IS NOT NULL") as $cr){
        if(!empty($cr['proof_photo']) && file_exists(__DIR__.'/../'.$cr['proof_photo'])) @unlink(__DIR__.'/../'.$cr['proof_photo']);
    }
    $pdo->prepare("DELETE FROM dismissed_matches WHERE lost_id=? OR found_id=?")->execute([$id,$id]);
    $pdo->prepare("DELETE FROM items WHERE id=?")->execute([$id]);
    audit($pdo,'item_deleted',"Item #$id '{$it['title']}' deleted");
}
header("Location: listings.php?tab=all");
