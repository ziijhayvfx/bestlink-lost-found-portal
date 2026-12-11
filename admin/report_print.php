<?php
require_once __DIR__.'/../config.php';
require_role(['osas','admin']);
$u=current_user();
audit($pdo,'report_generated',"Formal activity report generated (range: ".($_GET['range']??'6').")");
$range=$_GET['range']??'6';
$allowed=['3','6','12','all'];
if(!in_array($range,$allowed)) $range='6';
$where=$range=='all' ? '' : "WHERE i.created_at >= DATE_SUB(CURDATE(), INTERVAL ".(int)$range." MONTH)";
$w2=$range=='all' ? '' : "AND i.created_at >= DATE_SUB(CURDATE(), INTERVAL ".(int)$range." MONTH)";
$periodLabel=$range=='all' ? 'All Time' : "Last $range Month(s)";
$total=$pdo->query("SELECT COUNT(*) c FROM items i $where")->fetch()['c'];
$lost=$pdo->query("SELECT COUNT(*) c FROM items i $where".($where?" AND ":"WHERE ")."i.report_type='lost'")->fetch()['c'];
$found=$pdo->query("SELECT COUNT(*) c FROM items i $where".($where?" AND ":"WHERE ")."i.report_type='found'")->fetch()['c'];
$byStatus=$pdo->query("SELECT i.status, COUNT(*) c FROM items i $where GROUP BY i.status")->fetchAll(PDO::FETCH_KEY_PAIR);
$byCat=$pdo->query("SELECT i.category, COUNT(*) c FROM items i $where GROUP BY i.category ORDER BY c DESC")->fetchAll();
$byProg=$pdo->query("SELECT COALESCE(p.code,'Unassigned') code, COALESCE(p.name,'No program') name, COUNT(*) c FROM items i JOIN users u ON u.id=i.reported_by LEFT JOIN programs p ON p.id=u.program_id $where GROUP BY p.code, p.name ORDER BY c DESC LIMIT 10")->fetchAll();
$mCount=$range=='all'?12:(int)$range;
$months=[];
for($i=$mCount-1;$i>=0;$i--){
  $m=date('Y-m',strtotime("-$i months"));
  $months[$m]=['label'=>date('F Y',strtotime($m.'-01')),'lost'=>0,'found'=>0,'returned'=>0];
}
$cut=$range=='all' ? 12 : (int)$range;
foreach($pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') m, report_type, COUNT(*) c FROM items WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL $cut MONTH) GROUP BY m, report_type") as $r){
  if(isset($months[$r['m']])) $months[$r['m']][$r['report_type']]=(int)$r['c'];
}
foreach($pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) c FROM items WHERE status='returned' AND created_at >= DATE_SUB(CURDATE(), INTERVAL $cut MONTH) GROUP BY m") as $r){
  if(isset($months[$r['m']])) $months[$r['m']]['returned']=(int)$r['c'];
}
$recent=$pdo->query("SELECT i.title, i.report_type, i.location, i.created_at FROM items i $where ORDER BY i.created_at DESC LIMIT 15")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Activity Report - Intra-Campus Lost and Found Portal</title>
<link rel="icon" type="image/png" href="../assets/bestlink/logo.png">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Segoe UI',Arial,sans-serif}
body{background:#525659;color:#111;font-size:13px;line-height:1.55}
.doc{background:#fff;max-width:820px;margin:24px auto;box-shadow:0 4px 24px rgba(0,0,0,.35);padding:48px 52px}
.letterhead{display:flex;align-items:center;gap:16px;border-bottom:3px double #1a365d;padding-bottom:16px;margin-bottom:8px}
.letterhead img{width:64px;height:auto}
.letterhead .sch{flex:1;text-align:center}
.letterhead .sch strong{font-size:17px;color:#1a365d;letter-spacing:.02em}
.letterhead .sch div{font-size:11.5px;color:#333}
.ref{display:flex;justify-content:space-between;font-size:11.5px;color:#333;margin:10px 0 18px}
h1.rep-title{text-align:center;font-size:18px;color:#1a365d;letter-spacing:.06em;margin:6px 0 2px}
.rep-sub{text-align:center;font-size:12px;color:#555;margin-bottom:20px}
h2.sec{font-size:13.5px;color:#1a365d;border-bottom:2px solid #1a365d;padding-bottom:4px;margin:24px 0 12px;text-transform:uppercase;letter-spacing:.04em}
table{width:100%;border-collapse:collapse;margin-bottom:6px;font-size:12.5px}
th{background:#1a365d;color:#fff;padding:8px 10px;text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:.04em}
td{padding:7px 10px;border-bottom:1px solid #ddd}
tr:nth-child(even) td{background:#f7f9fc}
td.num,th.num{text-align:right}
.kpis{display:flex;gap:12px;margin-bottom:6px}
.kpi{flex:1;border:1px solid #d5dde8;border-radius:8px;padding:12px;text-align:center}
.kpi strong{font-size:22px;color:#1a365d;display:block}
.kpi small{font-size:10.5px;color:#555;text-transform:uppercase;letter-spacing:.05em}
p.find{margin-bottom:8px;text-align:justify}
.sign{display:flex;gap:40px;margin-top:44px}
.sign div{flex:1;text-align:center;font-size:12px}
.sign .line{border-top:1px solid #111;margin-top:56px;padding-top:6px}
.sign small{color:#555}
.toolbar{max-width:820px;margin:16px auto;display:flex;gap:10px;justify-content:center;flex-wrap:wrap}
.toolbar a,.toolbar button{font-family:inherit;font-size:13px;font-weight:600;padding:10px 18px;border-radius:8px;border:1px solid #ccc;background:#fff;color:#1a365d;cursor:pointer;text-decoration:none}
.toolbar .primary{background:#1a365d;color:#fff;border-color:#1a365d}
.footer-note{text-align:center;font-size:10.5px;color:#777;margin-top:28px;border-top:1px solid #ddd;padding-top:10px}
@media(max-width:640px){
  .doc{padding:24px 16px;margin:12px}
  .letterhead{flex-direction:column;text-align:center}
  .kpis{flex-wrap:wrap}
  .kpi{flex:1 1 40%}
  table{font-size:11.5px}
  th,td{padding:6px}
  .sign{gap:16px}
  .ref{flex-direction:column;gap:4px}
}
@media print{
  body{background:#fff}
  .toolbar{display:none !important}
  .doc{box-shadow:none;margin:0;max-width:100%;padding:0}
  @page{size:A4;margin:14mm}
}
</style>
</head>
<body>
<div class="toolbar">
  <form method="GET" style="display:flex;gap:8px;align-items:center">
    <select name="range" onchange="this.form.submit()" style="padding:10px;border-radius:8px;border:1px solid #ccc">
      <option value="3" <?=($range=='3')?'selected':''?>>Last 3 months</option>
      <option value="6" <?=($range=='6')?'selected':''?>>Last 6 months</option>
      <option value="12" <?=($range=='12')?'selected':''?>>Last 12 months</option>
      <option value="all" <?=($range=='all')?'selected':''?>>All time</option>
    </select>
  </form>
  <button class="primary" onclick="window.print()">Print / Save as PDF</button>
  <a href="reports.php">Back to Reports</a>
</div>
<div class="doc">
  <div class="letterhead">
    <img src="../assets/bestlink/logo.png" alt="Bestlink">
    <div class="sch">
      <strong>BESTLINK COLLEGE OF THE PHILIPPINES</strong>
      <div>Office of Security and Services (OSAS)</div>
      <div>Quirino Highway, Novaliches, Caloocan City</div>
    </div>
    <img src="../assets/bestlink/logo.png" alt="Bestlink" style="visibility:hidden">
  </div>
  <div class="ref">
    <span>Report Period: <strong><?=esc($periodLabel)?></strong></span>
    <span>Date Generated: <strong><?=date('F d, Y')?></strong></span>
    <span>Generated by: <strong><?=esc($u['full_name'])?></strong></span>
  </div>
  <h1 class="rep-title">INTRA-CAMPUS LOST AND FOUND PORTAL</h1>
  <div class="rep-sub">Activity Report &mdash; Summary of lost and found operations for the covered period</div>

  <h2 class="sec">I. Executive Summary</h2>
  <div class="kpis">
    <div class="kpi"><strong><?=$total?></strong><small>Total Reports</small></div>
    <div class="kpi"><strong><?=$lost?></strong><small>Lost Reports</small></div>
    <div class="kpi"><strong><?=$found?></strong><small>Found Reports</small></div>
    <div class="kpi"><strong><?=$byStatus['returned']??0?></strong><small>Items Returned</small></div>
  </div>
  <p class="find" style="margin-top:10px">During the covered period, the portal recorded <strong><?=$total?> report(s)</strong>, composed of <?=$lost?> lost item report(s) and <?=$found?> found item report(s). Of these, <strong><?=$byStatus['returned']??0?> item(s) were successfully returned</strong> to their rightful owners through the OSAS verification process. There are currently <?=$byStatus['listed']??0?> active listing(s), <?=$byStatus['pending']??0?> pending review(s), and <?=$byStatus['archived']??0?> archived record(s).</p>

  <h2 class="sec">II. Monthly Breakdown</h2>
  <table><tr><th>Month</th><th class="num">Lost Reports</th><th class="num">Found Reports</th><th class="num">Items Returned</th></tr>
  <?php $tl=$tf=$tr=0; foreach($months as $m): $tl+=$m['lost']; $tf+=$m['found']; $tr+=$m['returned']; ?>
  <tr><td><?=esc($m['label'])?></td><td class="num"><?=$m['lost']?></td><td class="num"><?=$m['found']?></td><td class="num"><?=$m['returned']?></td></tr>
  <?php endforeach; ?>
  <tr><td><strong>Total</strong></td><td class="num"><strong><?=$tl?></strong></td><td class="num"><strong><?=$tf?></strong></td><td class="num"><strong><?=$tr?></strong></td></tr>
  </table>

  <h2 class="sec">III. Reports by Category</h2>
  <table><tr><th>#</th><th>Category</th><th class="num">Reports</th></tr>
  <?php $i=1; foreach($byCat as $b): ?>
  <tr><td><?=$i++?></td><td><?=esc($b['category'])?></td><td class="num"><?=$b['c']?></td></tr>
  <?php endforeach; if(!count($byCat)) echo "<tr><td colspan='3'>No records for the covered period.</td></tr>"; ?>
  </table>

  <h2 class="sec">IV. Reports by Program / Strand</h2>
  <table><tr><th>#</th><th>Program / Strand</th><th class="num">Reports</th></tr>
  <?php $i=1; foreach($byProg as $b): ?>
  <tr><td><?=$i++?></td><td><?=esc($b['code'])?> &mdash; <?=esc($b['name'])?></td><td class="num"><?=$b['c']?></td></tr>
  <?php endforeach; if(!count($byProg)) echo "<tr><td colspan='3'>No records for the covered period.</td></tr>"; ?>
  </table>

  <h2 class="sec">V. Recent Reports</h2>
  <table><tr><th>#</th><th>Item</th><th>Type</th><th>Location</th><th>Date Reported</th></tr>
  <?php $i=1; foreach($recent as $r): ?>
  <tr><td><?=$i++?></td><td><?=esc($r['title'])?></td><td><?=esc(ucfirst($r['report_type']))?></td><td><?=esc($r['location'])?></td><td><?=esc(date('M d, Y',strtotime($r['created_at'])))?></td></tr>
  <?php endforeach; if(!count($recent)) echo "<tr><td colspan='5'>No records for the covered period.</td></tr>"; ?>
  </table>

  <div class="sign">
    <div><div class="line"><strong><?=esc($u['full_name'])?></strong><br><small>Prepared by, OSAS Staff</small><br><small>Date: _______________</small></div></div>
    <div><div class="line"><strong>_________________________</strong><br><small>Noted by, Head, OSAS</small><br><small>Date: _______________</small></div></div>
  </div>
  <div class="footer-note">This is a system-generated report from the Intra-Campus Lost and Found Portal &middot; Bestlink College of the Philippines</div>
</div>
</body></html>
