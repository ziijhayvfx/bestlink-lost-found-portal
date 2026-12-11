<?php
require_once __DIR__.'/../config.php';
require_role(['osas','admin']);
$tables=[
  'item_statuses'=>['label'=>'Item Statuses','cols'=>['key','label','color','sort_order']],
  'claim_statuses'=>['label'=>'Claim Statuses','cols'=>['key','label','color']],
  'user_statuses'=>['label'=>'User Statuses','cols'=>['key','label','color']],
  'roles'=>['label'=>'Roles','cols'=>['key','label']],
  'report_types'=>['label'=>'Report Types','cols'=>['key','label']],
];
$cur=$_POST['t']??$_GET['t']??'item_statuses';
if(!isset($tables[$cur])) $cur='item_statuses';
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['key'])){
  verify_csrf();
  $k=trim($_POST['key']); $label=trim($_POST['label']); $color=trim($_POST['color']??'gray');
  if($k && $label){
    try{
      if($cur==='item_statuses'){
        $so=(int)($_POST['sort_order']??0);
        $pdo->prepare("INSERT INTO $cur (`key`,label,color,sort_order) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE label=VALUES(label),color=VALUES(color),sort_order=VALUES(sort_order)")->execute([$k,$label,$color,$so]);
      } else {
        $pdo->prepare("INSERT INTO $cur (`key`,label,color) VALUES (?,?,?) ON DUPLICATE KEY UPDATE label=VALUES(label),color=VALUES(color)")->execute([$k,$label,$color]);
      }
    }catch(Exception $e){
      $pdo->prepare("INSERT INTO $cur (`key`,label) VALUES (?,?) ON DUPLICATE KEY UPDATE label=VALUES(label)")->execute([$k,$label]);
    }
    audit($pdo,'lookup_saved',"$cur: '$k' saved");
  }
  header("Location: statuses.php?t=$cur"); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delkey'])){
  verify_csrf();
  $k=$_POST['delkey'];
  $pdo->prepare("DELETE FROM $cur WHERE `key`=?")->execute([$k]);
  audit($pdo,'lookup_deleted',"$cur: '$k' deleted");
  header("Location: statuses.php?t=$cur"); exit;
}
require_once __DIR__.'/header.php';
$sbase='statuses.php';
?>
<h2>Statuses and Types</h2>
<?php include __DIR__.'/../includes/panel_statuses.php'; ?>
<?php require_once __DIR__.'/footer.php'; ?>
