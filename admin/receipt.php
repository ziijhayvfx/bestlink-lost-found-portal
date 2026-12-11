<?php
require_once __DIR__.'/../config.php';
require_role(['osas','admin']);
$id=(int)($_GET['id']??0);
$claimId=(int)($_GET['claim_id']??0);
$claimMode=false; $claimCode=null; $releaseNote=null;
if($claimId){
$st=$pdo->prepare("SELECT c.id AS claim_id, c.claim_code, c.status AS claim_status, c.release_note, i.*, u.full_name AS receiver, u.student_id, p.code AS program_code, vb.full_name AS released_by FROM claims c JOIN items i ON i.id=c.item_id JOIN users u ON u.id=c.claimant_id LEFT JOIN programs p ON p.id=u.program_id LEFT JOIN users vb ON vb.id=c.verified_by WHERE c.id=?");
$st->execute([$claimId]); $it=$st->fetch();
if(!$it) die("Receipt not found.");
if($it['claim_status']!=='released') die("Receipt is available only after the claim is released.");
$claimMode=true; $claimCode=$it['claim_code']??('C-'.str_pad($it['claim_id'],4,'0',STR_PAD_LEFT)); $releaseNote=$it['release_note'];
$it['reporter']=$it['receiver'];
} else {
try{
$st=$pdo->prepare("SELECT i.*, u.full_name AS reporter, u.student_id, p.code AS program_code, rb.full_name AS released_by FROM items i JOIN users u ON u.id=i.reported_by LEFT JOIN programs p ON p.id=u.program_id LEFT JOIN users rb ON rb.id=i.returned_by WHERE i.id=?");
$st->execute([$id]); $it=$st->fetch();
}catch(Throwable $e){
$st=$pdo->prepare("SELECT i.*, u.full_name AS reporter, u.student_id, p.code AS program_code FROM items i JOIN users u ON u.id=i.reported_by LEFT JOIN programs p ON p.id=u.program_id WHERE i.id=?");
$st->execute([$id]); $it=$st->fetch();
if($it) $it['released_by']=null;
}
if(!$it) die("Receipt not found.");
if($it['status']!=='returned') die("Receipt is available only after the item is marked as returned.");
}
$autoPrint=isset($_GET['print']) && $_GET['print']=='1';
?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pickup Receipt - <?=esc($it['title'])?></title>
<link rel="icon" type="image/png" href="../assets/bestlink/logo.png">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',Arial,sans-serif}
body{background:#525659;color:#111;font-size:13px;line-height:1.55}
.doc{background:#fff;max-width:640px;margin:24px auto;box-shadow:0 4px 24px rgba(0,0,0,.35);padding:40px 44px}
.letterhead{display:flex;align-items:center;gap:14px;border-bottom:3px double #1a365d;padding-bottom:14px;margin-bottom:8px}
.letterhead img{width:56px;height:auto}
.letterhead .sch{flex:1;text-align:center}
.letterhead .sch strong{font-size:16px;color:#1a365d;letter-spacing:.02em}
.letterhead .sch div{font-size:11px;color:#333}
.ref{display:flex;justify-content:space-between;font-size:11.5px;color:#333;margin:10px 0 16px;flex-wrap:wrap;gap:4px}
h1.rep-title{text-align:center;font-size:18px;color:#1a365d;letter-spacing:.08em;margin:6px 0 2px}
.rep-sub{text-align:center;font-size:12px;color:#555;margin-bottom:18px}
table{width:100%;border-collapse:collapse;margin-bottom:6px;font-size:12.5px}
th{background:#1a365d;color:#fff;padding:8px 10px;text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.04em;width:34%}
td{padding:7px 10px;border-bottom:1px solid #ddd;word-break:break-word}
tr:nth-child(even) td{background:#f7f9fc}
.photo{text-align:center;margin:4px 0 14px}
.photo img{max-width:180px;border-radius:6px}
.sign{display:flex;gap:32px;margin-top:36px}
.sign div{flex:1;text-align:center;font-size:12px}
.sign .line{border-top:1px solid #111;margin-top:48px;padding-top:6px}
.sign small{color:#555}
.footer-note{text-align:center;font-size:10.5px;color:#777;margin-top:24px;border-top:1px solid #ddd;padding-top:10px}
.toolbar{max-width:640px;margin:16px auto;display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
.toolbar a,.toolbar button{font-family:inherit;font-size:13px;font-weight:600;padding:10px 18px;border-radius:8px;border:1px solid #ccc;background:#fff;color:#1a365d;cursor:pointer;text-decoration:none}
.toolbar .primary{background:#1a365d;color:#fff;border-color:#1a365d}
@media(max-width:640px){
  .doc{padding:24px 16px;margin:12px}
  .letterhead{flex-direction:column;text-align:center}
  .sign{gap:16px}
}
@media print{
  body{background:#fff}
  .toolbar{display:none !important}
  .doc{box-shadow:none;margin:0;max-width:100%;padding:0}
  @page{size:A4;margin:14mm}
}
</style></head><body>
<div class="toolbar">
<button class="primary" onclick="window.print()">Print Receipt</button>
<a href="verify.php">Back to Claim Verification</a>
<a href="listings.php?tab=all">Back to Listings</a>
</div>
<div class="doc">
<div class="letterhead">
<img src="../assets/bestlink/logo.png" alt="Bestlink Logo">
<div class="sch"><strong>Bestlink College of the Philippines</strong><div>Office of Security and Services<br>Intra-Campus Lost and Found Portal</div></div>
</div>
<div class="ref"><span>Receipt No: <strong>RCPT-<?=str_pad($it['id'],5,'0',STR_PAD_LEFT)?></strong></span><span>Date: <?=esc($it['returned_at']??$it['updated_at'])?></span></div>
<h1 class="rep-title">PICKUP RECEIPT</h1>
<p class="rep-sub">This confirms that the item below was claimed and released by the OSAS office.</p>
<?php if(!empty($it['photo'])): ?><div class="photo"><img src="../<?=esc($it['photo'])?>" alt="Item photo"></div><?php endif; ?>
<table>
<tr><th>Item</th><td><?=esc($it['title'])?></td></tr>
<tr><th>Category</th><td><?=esc($it['category'])?></td></tr>
<tr><th>Type</th><td><?=esc(lookup_label($pdo,'report_types',$it['report_type']))?></td></tr>
<tr><th>Description</th><td><?=nl2br(esc($it['description']))?></td></tr>
<tr><th>Location</th><td><?=esc($it['location'])?></td></tr>
<tr><th>Pickup Code</th><td><strong style="letter-spacing:.08em"><?=esc($it['pickup_code']??'—')?></strong></td></tr>
<?php if($claimMode): ?><tr><th>Claim Ticket</th><td><strong style="letter-spacing:.08em"><?=esc($claimCode)?></strong></td></tr><?php endif; ?>
<tr><th>Date Reported</th><td><?=esc($it['created_at'])?></td></tr>
<tr><th>Date Returned</th><td><?=esc($it['returned_at']??$it['updated_at'])?></td></tr>
<?php if($claimMode && !empty($releaseNote)): ?><tr><th>Release Note</th><td><?=nl2br(esc($releaseNote))?></td></tr><?php endif; ?>
</table>
<table>
<tr><th>Received By</th><td><?=esc($it['reporter'])?> (<?=esc($it['student_id'])?>) &middot; <?=esc($it['program_code']??'—')?></td></tr>
<tr><th>Released By</th><td><?=esc($it['released_by']??'OSAS Office')?></td></tr>
</table>
<div class="sign">
<div><div class="line"><?=esc($it['reporter'])?></div><small>Received by (Signature over Printed Name)</small></div>
<div><div class="line"><?=esc($it['released_by']??'OSAS Staff')?></div><small>Released by (OSAS Staff)</small></div>
</div>
<p class="footer-note">Keep this receipt for your records. For questions, visit the OSAS office.</p>
</div>
<?php if($autoPrint): ?><script>window.addEventListener('load',function(){ window.print(); });</script><?php endif; ?>
</body></html>
