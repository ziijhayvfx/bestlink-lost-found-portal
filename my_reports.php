<?php
$title='My Reports'; $active='myrep'; require_once __DIR__.'/includes/header.php';
$rows=$pdo->prepare("SELECT * FROM items WHERE reported_by=? AND status<>'returned' ORDER BY created_at DESC");
$rows->execute([$u['id']]); $rows=$rows->fetchAll();
$statuses=get_item_statuses($pdo);
$lifecycle=implode(' → ', array_map(fn($s)=>$s['label'], $statuses));
$tab=in_array($_GET['tab']??'', ['lost','found']) ? $_GET['tab'] : 'myrep';
?>
<h2>My Reports</h2>
<div class="rtabs" id="reportTabs">
<button type="button" class="rtab<?=$tab=='myrep'?' on':''?>" id="rtab-myrep" onclick="switchReportTab('myrep')"><?=icon('file',15)?> My Reports</button>
<button type="button" class="rtab<?=$tab=='lost'?' on':''?>" id="rtab-lost" onclick="switchReportTab('lost')"><?=icon('flag',15)?> Report Lost Item</button>
<button type="button" class="rtab<?=$tab=='found'?' on':''?>" id="rtab-found" onclick="switchReportTab('found')"><?=icon('plus',15)?> Report Found Item</button>
</div>
<?php if(isset($_GET['ok'])) echo "<div class='alert ok'>".icon('check-circle',16)." Report submitted and pending OSAS review.</div>"; ?>
<div class="tabpanel<?=$tab=='myrep'?'':' hidden'?>" id="panel-myrep">
<p class="muted small">Returned items are removed from this list but remain recorded in OSAS Reports.</p>
<div class="cards">
<?php foreach($rows as $it): ?>
<div class="card"><div class="card-body">
<div><span class="badge <?=esc($it['report_type'])?>"><?=esc(lookup_label($pdo,'report_types',$it['report_type']))?></span> <span class="badge"><?=esc(lookup_label($pdo,'item_statuses',$it['status']))?></span></div>
<strong><?=esc($it['title'])?></strong><small><?=icon('pin',13)?> <?=esc($it['location'])?> &middot; <?=esc($it['date_event'])?></small>
<small class="muted">Lifecycle: <?=esc($lifecycle)?></small>
<?php if($it['status']=='at_office' && !empty($it['pickup_code'])): ?><div style="margin-top:8px"><button type="button" class="btn-secondary small" onclick="openPickupModal('<?=esc($it['pickup_code'])?>','<?=esc(addslashes($it['title']))?>')"><?=icon('camera',13)?> Show Pickup Code</button></div><?php endif; ?>
<?php if(in_array($it['status'],['pending','listed'])): ?><div style="margin-top:8px"><a class="btn-secondary small" href="edit_item.php?id=<?=$it['id']?>"><?=icon('edit',13)?> Edit Report</a></div><?php endif; ?>
</div></div>
<?php endforeach; if(!count($rows)): ?>
<div class="form-card center" style="padding:32px 20px">
<div style="margin-bottom:10px;opacity:.5"><?=icon('file',40)?></div>
<p class="muted" style="margin:0 0 4px"><strong>No reports on file.</strong></p>
<p class="muted small" style="margin:0">Lost something or found an item? Use the tabs above to file your first report.</p>
</div>
<?php endif; ?>
</div>
</div>
<div class="tabpanel<?=$tab=='lost'?'':' hidden'?>" id="panel-lost">
<p class="muted" style="margin-bottom:12px">File a Missing Item Report. The system will automatically search for potential matches.</p>
<?php $form_action='report_lost.php'; include __DIR__.'/includes/form_report_lost.php'; ?>
</div>
<div class="tabpanel<?=$tab=='found'?'':' hidden'?>" id="panel-found">
<p class="muted" style="margin-bottom:12px">Submit the item for OSAS custody. Provide complete details and a photograph.</p>
<?php $form_action='report_found.php'; include __DIR__.'/includes/form_report_found.php'; ?>
</div>
<script>
function switchReportTab(which){
  document.querySelectorAll('#reportTabs .rtab').forEach(function(t){ t.classList.remove('on'); });
  document.getElementById('rtab-'+which).classList.add('on');
  document.querySelectorAll('.tabpanel').forEach(function(p){ p.classList.add('hidden'); });
  document.getElementById('panel-'+which).classList.remove('hidden');
  try{ var u=new URL(window.location.href); u.searchParams.set('tab',which); window.history.replaceState({},'',u); }catch(e){}
}
</script>
<?php require_once __DIR__.'/includes/pickup_dialog.php'; ?>
<?php require_once __DIR__.'/includes/footer.php'; ?>
