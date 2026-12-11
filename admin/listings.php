<?php
require_once __DIR__.'/../config.php';
require_role(['osas','admin']);
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['bulk'],$_POST['ids'])){
  verify_csrf();
  $ids=array_map('intval',(array)$_POST['ids']);
  $act=$_POST['bulk']==='approve'?'listed':'rejected';
  $n=0;
  foreach($ids as $id){
    if($id>0){ $pdo->prepare("UPDATE items SET status=? WHERE id=? AND status='pending'")->execute([$act,$id]); $n++; }
  }
  audit($pdo,'bulk_posts',"Bulk $act on $n post(s)");
  header("Location: listings.php?tab=pending"); exit;
}
$tab=in_array($_GET['tab']??'', ['pending','all']) ? $_GET['tab'] : 'pending';
$pcount=$pdo->query("SELECT COUNT(*) c FROM items WHERE status='pending'")->fetch()['c'];
require_once __DIR__.'/header.php';
?>
<h2>Listings</h2>
<p class="muted">Review new submissions and browse the complete record of reports.</p>
<div class="rtabs" id="listingTabs">
<button type="button" class="rtab<?=$tab=='pending'?' on':''?>" id="rtab-pending" onclick="switchListingTab('pending')"><?=icon('hourglass',15)?> Pending Approval<?php if($pcount) echo " <span class='pill'>$pcount</span>"; ?></button>
<button type="button" class="rtab<?=$tab=='all'?' on':''?>" id="rtab-all" onclick="switchListingTab('all')"><?=icon('box',15)?> All Listings</button>
</div>
<div class="tabpanel<?=$tab=='pending'?'':' hidden'?>" id="panel-pending">
<?php include __DIR__.'/../includes/panel_pending.php'; ?>
</div>
<div class="tabpanel<?=$tab=='all'?'':' hidden'?>" id="panel-all">
<?php include __DIR__.'/../includes/panel_all_listings.php'; ?>
</div>
<script>
function switchListingTab(which){
  document.querySelectorAll('#listingTabs .rtab').forEach(function(t){ t.classList.remove('on'); });
  document.getElementById('rtab-'+which).classList.add('on');
  document.querySelectorAll('.tabpanel').forEach(function(p){ p.classList.add('hidden'); });
  document.getElementById('panel-'+which).classList.remove('hidden');
  try{ var u=new URL(window.location.href); u.searchParams.set('tab',which); window.history.replaceState({},'',u); }catch(e){}
}
</script>
<?php require_once __DIR__.'/footer.php'; ?>
