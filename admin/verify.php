<?php require_once __DIR__.'/header.php';
$pending=$pdo->query("SELECT COUNT(*) c FROM items WHERE status='pending'")->fetch()['c'];
$toverify=$pdo->query("SELECT COUNT(*) c FROM claims WHERE status='pending'")->fetch()['c'];
$listed=$pdo->query("SELECT COUNT(*) c FROM items WHERE status='listed'")->fetch()['c'];
$returned=$pdo->query("SELECT COUNT(*) c FROM items WHERE status='returned' AND MONTH(updated_at)=MONTH(CURDATE())")->fetch()['c'];
$codeSearch=trim($_GET['code']??'');
$codeMatched=false; $claimCid=0; $pickupFound=null; $codeError=false;
if($codeSearch){
  $fs=$pdo->prepare("SELECT id FROM claims WHERE claim_code=?"); $fs->execute([$codeSearch]);
  if($fr=$fs->fetch()){ $claimCid=(int)$fr['id']; $codeMatched=true; }
  else {
    $ps=$pdo->prepare("SELECT i.*, u.full_name AS reporter, u.student_id, p.code AS program_code FROM items i JOIN users u ON u.id=i.reported_by LEFT JOIN programs p ON p.id=u.program_id WHERE i.pickup_code=? AND i.status='at_office' LIMIT 1");
    $ps->execute([$codeSearch]);
    $pickupFound=$ps->fetch();
    if(!$pickupFound) $codeError=true;
  }
}
?>
<h2>Claim Verification</h2>
<p class="muted">Verify ownership prior to release. Approved claims are recorded as Returned with date and verifying personnel.</p>
<form method="GET" class="filters" style="margin-top:12px" id="codeForm">
<input type="text" name="code" id="codeInput" placeholder="Find by claim ticket (BLF-...) or pickup code (PKP-...)" value="<?=esc($_GET['code']??'')?>" style="flex:1;min-width:220px">
<button class="btn-secondary small" type="submit"><?=icon('search',14)?> Find Code</button>
<button class="btn-primary small" type="button" id="scanBtn"><?=icon('camera',14)?> Scan QR</button>
</form>
<?php if($codeError): ?><p class="alert err">Code not found. Check the claim ticket or pickup code and try again.</p><?php endif; ?>
<div id="qrBox" style="display:none;max-width:420px;margin:12px 0">
<div id="qr-reader" style="border-radius:10px;overflow:hidden"></div>
<button class="btn-secondary small" type="button" id="qrClose" style="margin-top:8px"><?=icon('x',14)?> Close Scanner</button>
<p class="muted small" style="margin-top:6px">Point the camera at the student's QR code (claim ticket or pickup code). Requires camera permission; works on localhost/HTTPS.</p>
</div>
<script src="../assets/js/html5-qrcode.min.js"></script>
<script>
(function(){
var scanBtn=document.getElementById('scanBtn'),qrBox=document.getElementById('qrBox'),qrClose=document.getElementById('qrClose'),scanner=null;
function stopScan(){ if(scanner){ scanner.stop().then(function(){scanner.clear();scanner=null;}).catch(function(){}); } qrBox.style.display='none'; }
scanBtn.addEventListener('click',function(){
  if(typeof Html5Qrcode==='undefined'){ alert('QR scanner failed to load. Type the code manually instead.'); return; }
  qrBox.style.display='block';
  scanner=new Html5Qrcode('qr-reader');
  scanner.start({facingMode:'environment'},{fps:10,qrbox:{width:250,height:250}},
    function(text){ stopScan(); document.getElementById('codeInput').value=text.trim(); document.getElementById('codeForm').submit(); },
    function(){}
  ).catch(function(err){ alert('Camera unavailable: '+err+'. Type the code manually instead.'); qrBox.style.display='none'; });
});
qrClose.addEventListener('click',stopScan);
})();
</script>
<div style="text-align:right;margin:10px 0"><a class="btn-secondary small" href="reports.php"><?=icon('printer',15)?> Generate Report</a></div>
<div class="stats">
<div class="stat"><strong><?=$pending?></strong><small>Pending Approval</small></div>
<div class="stat"><strong><?=$toverify?></strong><small>Claims for Verification</small></div>
<div class="stat"><strong><?=$listed?></strong><small>Currently Listed</small></div>
<div class="stat"><strong><?=$returned?></strong><small>Returned This Month</small></div>
</div>
<div class="admin-grid">
<div>
<h4>Verification Queue</h4>
<?php
$claims=$pdo->query("SELECT c.*, i.title, u.full_name FROM claims c JOIN items i ON i.id=c.item_id JOIN users u ON u.id=c.claimant_id WHERE c.status='pending' ORDER BY c.created_at DESC LIMIT 10")->fetchAll();
foreach($claims as $cl): ?>
<a class="list-row <?=($_GET['claim_id']??'')==$cl['id']?'sel':''?>" href="verify.php?claim_id=<?=$cl['id']?>">
<div><strong><?=esc($cl['title'])?></strong><small><?=esc($cl['claim_code']??('C-'.str_pad($cl['id'],4,'0',STR_PAD_LEFT)))?> &middot; Claimant: <?=esc($cl['full_name'])?> &middot; <?=esc($cl['created_at'])?></small></div><?=icon('shield-check',18)?>
</a>
<?php endforeach; if(!count($claims)) echo "<p class='muted'>No pending claims.</p>"; ?>
<h4 style="margin-top:20px">Awaiting Pickup</h4>
<?php
$pickups=$pdo->query("SELECT c.*, i.title, u.full_name FROM claims c JOIN items i ON i.id=c.item_id JOIN users u ON u.id=c.claimant_id WHERE c.status='approved' ORDER BY c.created_at DESC LIMIT 10")->fetchAll();
foreach($pickups as $cl): ?>
<div class="list-row"><div><strong><?=esc($cl['title'])?></strong><small><?=esc($cl['claim_code']??('C-'.str_pad($cl['id'],4,'0',STR_PAD_LEFT)))?> &middot; <?=esc($cl['full_name'])?></small></div>
<form method="POST" action="verify_action.php" style="display:inline" onsubmit="return confirm('Confirm item pickup/release?')"><?=csrf_field()?><input type="hidden" name="claim_id" value="<?=$cl['id']?>"><button name="action" value="release" class="btn-ok small" type="submit"><?=icon('check',13)?> Release</button></form>
</div>
<?php endforeach; if(!count($pickups)) echo "<p class='muted'>No approved claims awaiting pickup.</p>"; ?>
<h4 style="margin-top:20px">To Be Picked Up</h4>
<?php
$pickupItems=$pdo->query("SELECT i.*, u.full_name FROM items i JOIN users u ON u.id=i.reported_by WHERE i.status='at_office' ORDER BY i.created_at DESC LIMIT 10")->fetchAll();
foreach($pickupItems as $p2): ?>
<div class="list-row"><div><strong><?=esc($p2['title'])?></strong><small>Pickup Code: <strong style="letter-spacing:.06em"><?=esc($p2['pickup_code'])?></strong> &middot; <?=esc($p2['full_name'])?></small></div>
<form method="POST" action="mark_returned.php" style="display:inline" onsubmit="return confirm('Mark this item as picked up / returned?')"><?=csrf_field()?><input type="hidden" name="id" value="<?=$p2['id']?>"><button class="btn-ok small" type="submit"><?=icon('check',13)?> Mark Returned</button></form>
</div>
<?php endforeach; if(!count($pickupItems)) echo "<p class='muted'>No items waiting for pickup.</p>"; ?>
<?php if($pickupFound): ?>
<div class="modal-overlay" id="pickupModal" onclick="if(event.target===this)closePickupModal()">
<div class="modal-box" style="max-width:640px">
<button type="button" class="modal-close" onclick="closePickupModal()" aria-label="Close"><?=icon('x',18)?></button>
<h3><?=esc($pickupFound['title'])?> <span class="badge ok">At Office — Ready for Pickup</span></h3>
<p class="muted small">Reported by <?=esc($pickupFound['reporter'])?> (<?=esc($pickupFound['student_id'])?>) &middot; <?=esc($pickupFound['program_code']??'—')?> &middot; <?=esc($pickupFound['created_at'])?></p>
<?php if(!empty($pickupFound['photo'])): ?><img src="../<?=esc($pickupFound['photo'])?>" style="max-width:300px;border-radius:8px;margin:12px 0"><?php endif; ?>
<div style="display:flex;gap:16px;align-items:center;flex-wrap:wrap;margin:12px 0">
<img src="../qr.php?code=<?=urlencode($pickupFound['pickup_code'])?>" width="110" height="110" alt="Pickup QR" style="border:1px solid var(--border);border-radius:8px">
<div><small class="muted">Pickup Code</small><div style="font-size:1.6rem;font-weight:bold;letter-spacing:.08em"><?=esc($pickupFound['pickup_code'])?></div><small class="muted">Verify this code against the one the student presents.</small></div>
</div>
<p><strong>Description</strong></p><p><?=nl2br(esc($pickupFound['description']))?></p>
<div class="grid3">
<div class="info-box"><small>Category</small><strong><?=esc($pickupFound['category'])?></strong></div>
<div class="info-box"><small>Location</small><strong><?=esc($pickupFound['location'])?></strong></div>
<div class="info-box"><small>Type</small><strong><?=esc(lookup_label($pdo,'report_types',$pickupFound['report_type']))?></strong></div>
</div>
<form method="POST" action="mark_returned.php" style="margin-top:14px" onsubmit="return confirm('Mark this item as picked up / returned?')"><?=csrf_field()?><input type="hidden" name="id" value="<?=$pickupFound['id']?>"><button class="btn-ok" type="submit"><?=icon('check',15)?> Mark Returned</button></form>
</div>
</div>
<script>
document.body.style.overflow='hidden';
function closePickupModal(){ document.getElementById('pickupModal').classList.add('hidden'); document.body.style.overflow=''; }
document.addEventListener('keydown',function(e){ if(e.key==='Escape') closePickupModal(); });
</script>
<?php endif; ?>
<h4 style="margin-top:20px">Posts Awaiting Approval</h4>
<?php $posts=$pdo->query("SELECT i.*, u.full_name FROM items i JOIN users u ON u.id=i.reported_by WHERE i.status='pending' ORDER BY i.created_at DESC LIMIT 10")->fetchAll();
foreach($posts as $p): ?>
<div class="list-row"><div><strong><?=esc($p['title'])?> (<?=esc(lookup_label($pdo,'report_types',$p['report_type']))?>)</strong><small>Submitted by <?=esc($p['full_name'])?> &middot; <?=esc($p['created_at'])?></small></div>
<div style="display:flex;gap:6px">
<form method="POST" action="approve_post.php" style="display:inline"><?=csrf_field()?><input type="hidden" name="id" value="<?=$p['id']?>"><button class="btn-ok small" type="submit"><?=icon('check',14)?></button></form>
<form method="POST" action="reject_post.php" style="display:inline" onsubmit="return confirm('Reject this post?')"><?=csrf_field()?><input type="hidden" name="id" value="<?=$p['id']?>"><button class="btn-no small" type="submit"><?=icon('x',14)?></button></form>
</div></div>
<?php endforeach; ?>
</div>
<div class="verify-panel">
<?php
$cid=(int)($_GET['claim_id']??0);
if($codeMatched) $cid=$claimCid;
if(!$cid && count($claims)) $cid=$claims[0]['id'];
if($cid):
$st=$pdo->prepare("SELECT c.*, c.id AS claim_id, c.status AS claim_status, i.*, u.full_name as claimant, u.student_id, p.code as program_code, u.email FROM claims c JOIN items i ON i.id=c.item_id JOIN users u ON u.id=c.claimant_id LEFT JOIN programs p ON p.id=u.program_id WHERE c.id=?");
$st->execute([$cid]); $d=$st->fetch();
if($d):
$lost=null; if($d['lost_report_id']){ $lost=$pdo->query("SELECT * FROM items WHERE id=".$d['lost_report_id'])->fetch(); }
$match=$lost? calculate_match($lost,$d,$pdo):['score'=>$d['match_score'],'breakdown'=>[]];
?>
<div id="verifyDetail">
<h3><?=esc($d['claim_code']??('C-'.str_pad($d['id'],4,'0',STR_PAD_LEFT)))?> &middot; <?=esc($d['title'])?> <span class="badge warn">Verification Required</span></h3>
<p class="muted small"><?= $lost? 'Linked to Missing Report L-'.str_pad($lost['id'],4,'0',STR_PAD_LEFT)." &middot; Match Score: {$match['score']}%":'Manual claim submission'?>.</p>
<div style="overflow-x:auto;-webkit-overflow-scrolling:touch;margin:16px 0">
<table class="verify-table">
<tr><th>Verification Point</th><th>Record on File</th><th>Claimant Response</th></tr>
<tr><td><strong>Contents</strong></td><td><?=esc($d['description'])?></td><td class="ok"><?=icon('check',14)?> <?=esc($d['answer_contents'])?></td></tr>
<tr><td><strong>Identifying Marks</strong></td><td><?=esc($d['description'])?></td><td class="ok"><?=icon('check',14)?> <?=esc($d['answer_marking'])?></td></tr>
<tr><td><strong>Claimant Identity</strong></td><td><?=esc($d['claimant'])?></td><td class="ok"><?=icon('check',14)?> Consistent with account</td></tr>
</table>
</div>
<?php if(!empty($d['proof_photo'])): ?><p><strong>Claimant Proof Photo</strong></p><img src="../<?=esc($d['proof_photo'])?>" style="max-width:320px;border-radius:6px;margin:0 0 14px"><?php endif; ?>
<div class="grid3">
<div class="info-box"><small>Claimant</small><strong><?=esc($d['claimant'])?></strong></div>
<div class="info-box"><small>Student ID</small><strong><?=esc($d['student_id'])?></strong></div>
<div class="info-box"><small>Program</small><strong><?=esc($d['program_code']??'—')?></strong></div>
</div>
<form method="POST" action="verify_action.php">
<?=csrf_field()?>
<input type="hidden" name="claim_id" value="<?=$d['claim_id']?>">
<div class="form-group"><input type="text" name="release_note" placeholder="Release note (optional)"></div>
<div class="btn-row">
<?php if(($d['claim_status']??'')=='approved'): ?>
<button name="action" value="release" class="btn-ok" onclick="return confirm('Confirm item pickup/release?')"><?=icon('check-circle',15)?> Confirm Release / Pickup</button>
<?php else: ?>
<button name="action" value="approve" class="btn-ok"><?=icon('check-circle',15)?> Approve Claim</button>
<button name="action" value="need_proof" class="btn-secondary"><?=icon('eye',15)?> Request More Proof</button>
<button name="action" value="reject" class="btn-no"><?=icon('x',15)?> Reject Claim</button>
<?php endif; ?>
</div>
</form>
</div>
<?php if($codeMatched): ?>
<div class="modal-overlay" id="ticketModal" onclick="if(event.target===this)closeTicketModal()">
<div class="modal-box" style="max-width:680px">
<button type="button" class="modal-close" onclick="closeTicketModal()" aria-label="Close"><?=icon('x',18)?></button>
<div id="ticketModalBody"></div>
</div>
</div>
<script>
document.getElementById('ticketModalBody').innerHTML=document.getElementById('verifyDetail').innerHTML;
document.body.style.overflow='hidden';
function closeTicketModal(){ document.getElementById('ticketModal').classList.add('hidden'); document.body.style.overflow=''; }
document.addEventListener('keydown',function(e){ if(e.key==='Escape') closeTicketModal(); });
</script>
<?php endif; ?>
<?php endif; else: echo "<p class='muted'>Select a claim from the queue.</p>"; endif; ?>
</div>
</div>
<?php require_once __DIR__.'/footer.php'; ?>
