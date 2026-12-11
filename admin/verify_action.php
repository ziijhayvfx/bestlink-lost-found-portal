<?php
require_once __DIR__.'/../config.php'; require_role(['osas','admin']);
if($_SERVER['REQUEST_METHOD']!=='POST'){ header("Location: verify.php"); exit; }
verify_csrf();
$claim_id=(int)($_POST['claim_id']??0);
$action=$_POST['action']??'';
$note=trim($_POST['release_note']??'');

$stmt=$pdo->prepare("SELECT * FROM claims WHERE id=?"); $stmt->execute([$claim_id]); $c=$stmt->fetch();
if(!$c) die("Claim not found");
$code=$c['claim_code']??('C-'.str_pad($c['id'],4,'0',STR_PAD_LEFT));

if($action==='approve'){
  $pdo->prepare("UPDATE claims SET status='approved', verified_by=?, release_note=? WHERE id=?")->execute([current_user()['id'],$note,$claim_id]);
  audit($pdo,'claim_approved',"Claim $code approved, awaiting pickup");
  notify_user($pdo,$c['claimant_id'],"Claim approved","Your claim $code was approved. Present this ticket code at the OSAS office to pick up the item. Note: $note","../my_claims.php");
} elseif($action==='release'){
  $pdo->prepare("UPDATE claims SET status='released', verified_by=?, release_note=? WHERE id=?")->execute([current_user()['id'],$note,$claim_id]);
  try{ $pdo->prepare("UPDATE items SET status='returned', returned_by=?, returned_at=NOW() WHERE id=?")->execute([current_user()['id'],$c['item_id']]); }
  catch(Throwable $e){ $pdo->prepare("UPDATE items SET status='returned' WHERE id=?")->execute([$c['item_id']]); }
  audit($pdo,'claim_released',"Claim $code released, item #{$c['item_id']} returned");
  notify_user($pdo,$c['claimant_id'],"Item released","Your claimed item ($code) has been released. Thank you for using the portal.","../my_claims.php");
  header("Location: receipt.php?claim_id=$claim_id&print=1"); exit;
} elseif($action==='need_proof'){
  $pdo->prepare("UPDATE claims SET status='need_proof', release_note=? WHERE id=?")->execute([$note,$claim_id]);
  audit($pdo,'claim_need_proof',"Claim $code needs more proof");
  notify_user($pdo,$c['claimant_id'],"More proof needed","OSAS requested more proof for your claim $code. Please visit OSAS.","../my_claims.php");
} else {
  $pdo->prepare("UPDATE claims SET status='rejected', release_note=? WHERE id=?")->execute([$note,$claim_id]);
  $pdo->prepare("UPDATE items SET status='listed' WHERE id=?")->execute([$c['item_id']]);
  audit($pdo,'claim_rejected',"Claim $code rejected");
  notify_user($pdo,$c['claimant_id'],"Claim rejected","Your claim $code was rejected. Contact OSAS.","../my_claims.php");
}
header("Location: verify.php");
