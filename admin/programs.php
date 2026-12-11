<?php
require_once __DIR__.'/../config.php';
require_role(['osas','admin']);
if($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['code'],$_POST['name'],$_POST['level'])){
  verify_csrf();
  $code=strtoupper(trim($_POST['code'])); $name=trim($_POST['name']); $level=$_POST['level']=='shs'?'shs':'college';
  if($code && $name){
    try{ $pdo->prepare("INSERT INTO programs (code,name,level) VALUES (?,?,?)")->execute([$code,$name,$level]); audit($pdo,'program_added',"Program $code added"); }
    catch(PDOException $e){ $err="Program code already exists."; }
  }
  if(empty($err)){ header("Location: programs.php"); exit; }
}
if($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['toggle'])){
  verify_csrf();
  $id=(int)$_POST['toggle'];
  $pdo->prepare("UPDATE programs SET is_active=1-is_active WHERE id=?")->execute([$id]);
  audit($pdo,'program_toggled',"Program #$id toggled");
  header("Location: programs.php"); exit;
}
if($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['delete'])){
  verify_csrf();
  $id=(int)$_POST['delete'];
  $used=$pdo->prepare("SELECT COUNT(*) c FROM users WHERE program_id=?"); $used->execute([$id]);
  if($used->fetch()['c']==0){ $pdo->prepare("DELETE FROM programs WHERE id=?")->execute([$id]); audit($pdo,'program_deleted',"Program #$id deleted"); }
  header("Location: programs.php"); exit;
}
require_once __DIR__.'/header.php';
?>
<h2>Programs &amp; Strands</h2>
<?php include __DIR__.'/../includes/panel_programs.php'; ?>
<?php require_once __DIR__.'/footer.php'; ?>
