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
$tab=in_array($_GET['tab']??'', ['categories','programs','statuses']) ? $_GET['tab'] : 'categories';
$cur=$_POST['t']??$_GET['t']??'item_statuses';
if(!isset($tables[$cur])) $cur='item_statuses';
$lt=$_POST['list_tab']??'';
if($_SERVER['REQUEST_METHOD']==='POST' && $lt==='categories' && isset($_POST['name'])){
  verify_csrf();
  $name=trim($_POST['name']); $icn=trim($_POST['icon'])?:'box';
  if($name){
    $st=$pdo->prepare("INSERT INTO categories (name,icon) VALUES (?,?) ON DUPLICATE KEY UPDATE icon=VALUES(icon), is_active=1");
    $st->execute([$name,$icn]);
    audit($pdo,'category_saved',"Category '$name' saved");
  }
  header("Location: lists.php?tab=categories"); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST' && $lt==='categories' && isset($_POST['toggle'])){
  verify_csrf();
  $id=(int)$_POST['toggle'];
  $pdo->prepare("UPDATE categories SET is_active = 1-is_active WHERE id=?")->execute([$id]);
  audit($pdo,'category_toggled',"Category #$id toggled");
  header("Location: lists.php?tab=categories"); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST' && $lt==='categories' && isset($_POST['delete'])){
  verify_csrf();
  $id=(int)$_POST['delete'];
  $pdo->prepare("DELETE FROM categories WHERE id=?")->execute([$id]);
  audit($pdo,'category_deleted',"Category #$id deleted");
  header("Location: lists.php?tab=categories"); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST' && $lt==='programs' && isset($_POST['code'],$_POST['name'],$_POST['level'])){
  verify_csrf();
  $code=strtoupper(trim($_POST['code'])); $name=trim($_POST['name']); $level=$_POST['level']=='shs'?'shs':'college';
  if($code && $name){
    try{ $pdo->prepare("INSERT INTO programs (code,name,level) VALUES (?,?,?)")->execute([$code,$name,$level]); audit($pdo,'program_added',"Program $code added"); }
    catch(PDOException $e){ $err="Program code already exists."; }
  }
  if(empty($err)){ header("Location: lists.php?tab=programs"); exit; }
  $tab='programs';
}
if($_SERVER['REQUEST_METHOD']==='POST' && $lt==='programs' && isset($_POST['toggle'])){
  verify_csrf();
  $id=(int)$_POST['toggle'];
  $pdo->prepare("UPDATE programs SET is_active=1-is_active WHERE id=?")->execute([$id]);
  audit($pdo,'program_toggled',"Program #$id toggled");
  header("Location: lists.php?tab=programs"); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST' && $lt==='programs' && isset($_POST['delete'])){
  verify_csrf();
  $id=(int)$_POST['delete'];
  $used=$pdo->prepare("SELECT COUNT(*) c FROM users WHERE program_id=?"); $used->execute([$id]);
  if($used->fetch()['c']==0){ $pdo->prepare("DELETE FROM programs WHERE id=?")->execute([$id]); audit($pdo,'program_deleted',"Program #$id deleted"); }
  header("Location: lists.php?tab=programs"); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST' && $lt==='statuses' && isset($_POST['key'])){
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
  header("Location: lists.php?tab=statuses&t=$cur"); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST' && $lt==='statuses' && isset($_POST['delkey'])){
  verify_csrf();
  $k=$_POST['delkey'];
  $pdo->prepare("DELETE FROM $cur WHERE `key`=?")->execute([$k]);
  audit($pdo,'lookup_deleted',"$cur: '$k' deleted");
  header("Location: lists.php?tab=statuses&t=$cur"); exit;
}
require_once __DIR__.'/header.php';
$sbase='lists.php?tab=statuses';
?>
<h2>System Lists</h2>
<p class="muted">The dropdown choices used across the portal — edit them here and they update everywhere automatically.</p>
<div class="rtabs" id="listTabs">
<button type="button" class="rtab<?=$tab=='categories'?' on':''?>" id="rtab-categories" onclick="switchListTab('categories')"><?=icon('tag',15)?> Categories</button>
<button type="button" class="rtab<?=$tab=='programs'?' on':''?>" id="rtab-programs" onclick="switchListTab('programs')"><?=icon('cap',15)?> Programs &amp; Strands</button>
<button type="button" class="rtab<?=$tab=='statuses'?' on':''?>" id="rtab-statuses" onclick="switchListTab('statuses')"><?=icon('flag',15)?> Statuses &amp; Types</button>
</div>
<div class="tabpanel<?=$tab=='categories'?'':' hidden'?>" id="panel-categories">
<?php include __DIR__.'/../includes/panel_categories.php'; ?>
</div>
<div class="tabpanel<?=$tab=='programs'?'':' hidden'?>" id="panel-programs">
<?php include __DIR__.'/../includes/panel_programs.php'; ?>
</div>
<div class="tabpanel<?=$tab=='statuses'?'':' hidden'?>" id="panel-statuses">
<?php include __DIR__.'/../includes/panel_statuses.php'; ?>
</div>
<script>
function switchListTab(which){
  document.querySelectorAll('#listTabs .rtab').forEach(function(t){ t.classList.remove('on'); });
  document.getElementById('rtab-'+which).classList.add('on');
  document.querySelectorAll('.tabpanel').forEach(function(p){ p.classList.add('hidden'); });
  document.getElementById('panel-'+which).classList.remove('hidden');
  try{ var u=new URL(window.location.href); u.searchParams.set('tab',which); window.history.replaceState({},'',u); }catch(e){}
}
</script>
<?php require_once __DIR__.'/footer.php'; ?>
