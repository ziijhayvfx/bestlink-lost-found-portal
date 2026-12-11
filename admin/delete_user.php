<?php
require_once __DIR__.'/../config.php';
require_role(['osas','admin']);
if($_SERVER['REQUEST_METHOD']!=='POST'){ header("Location: users.php"); exit; }
verify_csrf();
$uid=(int)($_POST['uid']??0);
$me=current_user();
if($uid>0 && $uid!==(int)$me['id']){
    $target=$pdo->query("SELECT * FROM users WHERE id=$uid")->fetch();
    if($target){
        foreach($pdo->query("SELECT photo FROM items WHERE reported_by=$uid AND photo IS NOT NULL") as $r){
            if(!empty($r['photo']) && file_exists(__DIR__.'/../'.$r['photo'])) @unlink(__DIR__.'/../'.$r['photo']);
        }
        foreach($pdo->query("SELECT c.proof_photo FROM claims c JOIN items i ON i.id=c.item_id WHERE i.reported_by=$uid AND c.proof_photo IS NOT NULL") as $r){
            if(!empty($r['proof_photo']) && file_exists(__DIR__.'/../'.$r['proof_photo'])) @unlink(__DIR__.'/../'.$r['proof_photo']);
        }
        foreach($pdo->query("SELECT proof_photo FROM claims WHERE claimant_id=$uid AND proof_photo IS NOT NULL") as $r){
            if(!empty($r['proof_photo']) && file_exists(__DIR__.'/../'.$r['proof_photo'])) @unlink(__DIR__.'/../'.$r['proof_photo']);
        }
        $pdo->prepare("DELETE FROM remember_tokens WHERE user_id=?")->execute([$uid]);
        $pdo->prepare("DELETE FROM password_resets WHERE user_id=?")->execute([$uid]);
        $pdo->prepare("DELETE FROM users WHERE id=?")->execute([$uid]);
        audit($pdo,'user_deleted',"User #$uid {$target['full_name']} ({$target['student_id']}) deleted");
    }
}
header("Location: users.php?deleted=1");
