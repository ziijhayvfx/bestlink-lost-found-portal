<?php
require_once __DIR__.'/../config.php';
require_role(['osas','admin']);
if($_SERVER['REQUEST_METHOD']!=='POST'){ header("Location: listings.php?tab=all"); exit; }
verify_csrf();
$id=(int)($_POST['id']??0);
$ret=in_array($_POST['return']??'', ['item','listings']) ? $_POST['return'] : 'listings';
$it=$pdo->query("SELECT * FROM items WHERE id=$id")->fetch();
if($it && $it['report_type']=='lost' && $it['status']=='listed'){
    $pickup='PKP-'.strtoupper(substr(bin2hex(random_bytes(3)),0,6));
    $pdo->prepare("UPDATE items SET status='at_office', pickup_code=? WHERE id=?")->execute([$pickup,$id]);
    audit($pdo,'item_marked_found',"Item #$id '{$it['title']}' marked as found - now at OSAS office");
    notify_user($pdo,$it['reported_by'],"Item at OSAS Office","Your lost item '{$it['title']}' is now at the OSAS office. Your pickup code is $pickup. Present it at the office to claim your item.","item.php?id=$id");
}
header("Location: ".($ret=='item' ? "../item.php?id=$id" : "listings.php?tab=all"));
