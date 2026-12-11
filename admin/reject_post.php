<?php
require_once __DIR__.'/../config.php'; require_role(['osas','admin']);
if($_SERVER['REQUEST_METHOD']!=='POST'){ header("Location: listings.php?tab=pending"); exit; }
verify_csrf();
$id=(int)($_POST['id']??0);
$pdo->prepare("UPDATE items SET status='rejected' WHERE id=?")->execute([$id]);
audit($pdo,'post_rejected',"Item #$id rejected");
header("Location: listings.php?tab=pending");
