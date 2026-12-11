<?php
$title='My Claims'; $active='claims'; require_once __DIR__.'/includes/header.php';
$stmt=$pdo->prepare("SELECT c.*, i.title, i.location, i.status as istatus FROM claims c JOIN items i ON i.id=c.item_id WHERE c.claimant_id=? ORDER BY c.created_at DESC");
$stmt->execute([$u['id']]); $rows=$stmt->fetchAll();
?>
<h2>My Claims</h2>
<?php if(isset($_GET['ok'])) echo "<div class='alert ok'>".icon('check-circle',16)." Claim submitted. Pending OSAS verification. Keep your claim ticket code.</div>"; ?>
<?php foreach($rows as $c): $code=$c['claim_code']??('C-'.str_pad($c['id'],4,'0',STR_PAD_LEFT)); ?>
<div class="form-card">
<div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap">
<img src="qr.php?code=<?=urlencode($code)?>" width="110" height="110" alt="Claim QR" style="border:1px solid var(--border);border-radius:8px">
<div style="flex:1;min-width:200px">
<strong><?=esc($c['title'])?></strong> <span class="badge"><?=esc(lookup_label($pdo,'claim_statuses',$c['status']))?></span>
<p class="muted small">Filed <?=esc($c['created_at'])?> &middot; Match Score: <?=(int)$c['match_score']?>%</p>
<p style="margin:6px 0"><span class="muted small">Claim Ticket:</span> <strong style="font-size:1.05rem;letter-spacing:.06em"><?=esc($code)?></strong></p>
<button class="btn-secondary small" onclick="printSlip('<?=esc($code)?>','<?=esc(addslashes($c['title']))?>','<?=esc($c['created_at'])?>')"><?=icon('printer',14)?> Print Claim Slip</button>
</div>
</div>
<?php if($c['status']=='need_proof') echo "<div class='alert warn'>Additional proof required. Please visit the OSAS office.</div>"; ?>
<?php if($c['status']=='approved') echo "<div class='alert ok'>Approved! Present your claim ticket <strong>".esc($code)."</strong> at the OSAS office to pick up the item.</div>"; ?>
<?php if($c['status']=='released') echo "<div class='alert ok'>Item released / picked up. Thank you!</div>"; ?>
<?php if($c['status']=='rejected') echo "<div class='alert err'>Claim was not approved.</div>"; ?>
</div>
<?php endforeach; if(!count($rows)) echo "<p class='muted'>No claims on file.</p>"; ?>
<script>
function printSlip(code,title,filed){
  var w=window.open('','_blank','width=420,height=560');
  w.document.write('<html><head><title>Claim Slip '+code+'</title><style>body{font-family:Arial,sans-serif;padding:28px;color:#111}h2{margin:0 0 4px}.box{border:2px dashed #333;border-radius:10px;padding:22px;text-align:center}.code{font-size:26px;letter-spacing:3px;font-weight:bold;margin:14px 0}.muted{color:#555;font-size:13px}</style></head><body><div class="box"><h2>Bestlink College of the Philippines</h2><p class="muted">Office of Security and Services<br>Lost & Found Claim Slip</p><img src="qr.php?code='+encodeURIComponent(code)+'" width="120" height="120" style="margin:8px 0"><div class="code">'+code+'</div><p><strong>'+title+'</strong></p><p class="muted">Filed: '+filed+'<br>Present this ticket when claiming at the OSAS office.</p></div><scr'+'ipt>window.print()</scr'+'ipt></body></html>');
  w.document.close();
}
</script>
<?php require_once __DIR__.'/includes/footer.php'; ?>
