<?php
require_once __DIR__.'/../config.php';
require_role(['osas','admin']);
if($_SERVER['REQUEST_METHOD']!=='POST'){ header("Location: listings.php?tab=all"); exit; }
verify_csrf();
$id=(int)($_POST['id']??0);
$it=$pdo->query("SELECT * FROM items WHERE id=$id")->fetch();
if($it && $it['status']=='at_office'){
    try{ $pdo->prepare("UPDATE items SET status='returned', returned_by=?, returned_at=NOW() WHERE id=?")->execute([current_user()['id'],$id]); }
    catch(Throwable $e){ $pdo->prepare("UPDATE items SET status='returned' WHERE id=?")->execute([$id]); }
    audit($pdo,'item_marked_returned',"Item #$id '{$it['title']}' marked as returned / picked up from office");
    notify_user($pdo,$it['reported_by'],"Item Returned","Your lost item '{$it['title']}' has been marked as picked up / returned.","my_reports.php");
    header("Location: receipt.php?id=$id&print=1"); exit;
}
header("Location: listings.php?tab=all");
