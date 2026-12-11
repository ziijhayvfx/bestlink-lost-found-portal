<?php
require_once __DIR__.'/../config.php';
require_role(['osas','admin']);
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['name'])){
  verify_csrf();
  $name=trim($_POST['name']); $icn=trim($_POST['icon'])?:'box';
  if($name){
    $st=$pdo->prepare("INSERT INTO categories (name,icon) VALUES (?,?) ON DUPLICATE KEY UPDATE icon=VALUES(icon), is_active=1");
    $st->execute([$name,$icn]);
    audit($pdo,'category_saved',"Category '$name' saved");
  }
  header("Location: categories.php"); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['toggle'])){
  verify_csrf();
  $id=(int)$_POST['toggle'];
  $pdo->prepare("UPDATE categories SET is_active = 1-is_active WHERE id=?")->execute([$id]);
  audit($pdo,'category_toggled',"Category #$id toggled");
  header("Location: categories.php"); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delete'])){
  verify_csrf();
  $id=(int)$_POST['delete'];
  $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
  audit($pdo,'category_deleted',"Category #$id deleted");
  header("Location: categories.php"); exit;
}
require_once __DIR__.'/header.php';
?>
<h2>Category Management</h2>
<?php include __DIR__.'/../includes/panel_categories.php'; ?>
<?php require_once __DIR__.'/footer.php'; ?>
