<?php
require_once __DIR__.'/../config.php';
require_role(['osas','admin']);
if(isset($_GET['export']) && $_GET['export']=='csv'){
  audit($pdo,'report_exported',"CSV report exported");
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="lostfound_report_'.date('Ymd').'.csv"');
  $out=fopen('php://output','w');
  fputcsv($out,['ID','Type','Title','Category','Location','Date','Status','Reported By','Created']);
  foreach($pdo->query("SELECT i.*, u.full_name FROM items i JOIN users u ON u.id=i.reported_by ORDER BY i.created_at DESC") as $r){
    fputcsv($out,[$r['id'],$r['report_type'],$r['title'],$r['category'],$r['location'],$r['date_event'],$r['status'],$r['full_name'],$r['created_at']]);
  }
  fclose($out); exit;
}
require_once __DIR__.'/header.php';
$total=$pdo->query("SELECT COUNT(*) c FROM items")->fetch()['c'];
$ret=$pdo->query("SELECT COUNT(*) c FROM items WHERE status='returned'")->fetch()['c'];
$arch=$pdo->query("SELECT COUNT(*) c FROM items WHERE status='archived'")->fetch()['c'];
$byCat=$pdo->query("SELECT category, COUNT(*) c FROM items GROUP BY category ORDER BY c DESC")->fetchAll();
$months=[];
for($i=5;$i>=0;$i--){
  $m=date('Y-m',strtotime("-$i months"));
  $months[$m]=['label'=>date('M Y',strtotime($m.'-01')),'lost'=>0,'found'=>0,'returned'=>0];
}
foreach($pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') m, report_type, COUNT(*) c FROM items WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY m, report_type") as $r){
  if(isset($months[$r['m']])) $months[$r['m']][$r['report_type']]=(int)$r['c'];
}
foreach($pdo->query("SELECT DATE_FORMAT(created_at,'%Y-%m') m, COUNT(*) c FROM items WHERE status='returned' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) GROUP BY m") as $r){
  if(isset($months[$r['m']])) $months[$r['m']]['returned']=(int)$r['c'];
}
$max=1; foreach($months as $m) $max=max($max,$m['lost'],$m['found'],$m['returned']);
?>
<h2>Reports</h2>
<p class="muted">Summary of portal activity.</p>
<div class="stats">
<div class="stat"><strong><?=$total?></strong><small>Total Reports</small></div>
<div class="stat"><strong><?=$ret?></strong><small>Items Returned</small></div>
<div class="stat"><strong><?=$arch?></strong><small>Archived</small></div>
</div>
<h3>Last 6 Months</h3>
<div class="form-card">
<div style="display:flex;align-items:flex-end;gap:14px;height:190px;padding-top:10px;overflow-x:auto">
<?php foreach($months as $m): ?>
<div style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;height:100%;gap:3px">
<div style="display:flex;gap:3px;align-items:flex-end;height:150px">
<div title="Lost: <?=$m['lost']?>" style="width:14px;background:#3b82f6;border-radius:3px 3px 0 0;height:<?=max(2,round($m['lost']/$max*150))?>px"></div>
<div title="Found: <?=$m['found']?>" style="width:14px;background:#d4af37;border-radius:3px 3px 0 0;height:<?=max(2,round($m['found']/$max*150))?>px"></div>
<div title="Returned: <?=$m['returned']?>" style="width:14px;background:#22c55e;border-radius:3px 3px 0 0;height:<?=max(2,round($m['returned']/$max*150))?>px"></div>
</div>
<small class="muted" style="font-size:.68rem"><?=esc($m['label'])?></small>
</div>
<?php endforeach; ?>
</div>
<div style="display:flex;gap:16px;margin-top:10px;justify-content:center;flex-wrap:wrap" class="small">
<span><span style="display:inline-block;width:10px;height:10px;background:#3b82f6;border-radius:2px"></span> Lost</span>
<span><span style="display:inline-block;width:10px;height:10px;background:#d4af37;border-radius:2px"></span> Found</span>
<span><span style="display:inline-block;width:10px;height:10px;background:#22c55e;border-radius:2px"></span> Returned</span>
</div>
</div>
<h3>Reports by Category</h3><div class="table-wrap"><table class="tbl"><tr><th>Category</th><th>Count</th></tr><?php foreach($byCat as $b): ?><tr><td><?=esc($b['category'])?></td><td><?=$b['c']?></td></tr><?php endforeach; ?></table></div>
<div style="margin-top:16px;display:flex;gap:8px;flex-wrap:wrap">
<a class="btn-primary small" href="report_print.php" style="text-decoration:none"><?=icon('printer',15)?> Generate Formal Report (PDF)</a>
<a class="btn-secondary small" href="?export=csv"><?=icon('upload',15)?> Export CSV</a>
</div>
<?php require_once __DIR__.'/footer.php'; ?>
