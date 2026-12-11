<?php
$title='Browse Items'; $active='browse';
require_once __DIR__.'/includes/header.php';
$q = trim($_GET['q'] ?? '');
$cat = $_GET['category'] ?? '';
$loc = trim($_GET['location'] ?? '');
$type = $_GET['type'] ?? 'all';
$where=["i.status IN ('listed','at_office')"]; $params=[];
if($q){ $where[]="(i.title LIKE ? OR i.description LIKE ? OR i.location LIKE ?)"; $params=array_merge($params,["%$q%","%$q%","%$q%"]); }
if($cat){ $where[]="i.category=?"; $params[]=$cat; }
if($loc){ $where[]="i.location LIKE ?"; $params[]="%$loc%"; }
$validTypes=array_column(get_report_types($pdo),'key');
if(in_array($type,$validTypes)){ $where[]="i.report_type=?"; $params[]=$type; }
$sql="SELECT i.*, u.full_name FROM items i JOIN users u ON u.id=i.reported_by WHERE ".implode(' AND ',$where)." ORDER BY i.created_at DESC LIMIT 100";
$stmt=$pdo->prepare($sql); $stmt->execute($params); $items=$stmt->fetchAll();
$myLost=$pdo->prepare("SELECT * FROM items WHERE reported_by=? AND report_type='lost' AND status='listed' ORDER BY created_at DESC LIMIT 1");
$myLost->execute([$u['id']]); $myLost=$myLost->fetch();
$matches=[];
if($myLost){ $matches=find_matches_for_lost($pdo,$myLost,3); }
$allCats=get_categories($pdo);
$iconMap=category_icon_map($pdo);
$reportTypes=get_report_types($pdo);
?>
<h2>Browse Items</h2>
<p class="muted">Records from the last 30 days. Found items remain listed until released by OSAS.</p>
<?php try{ $dAnn=$pdo->query("SELECT * FROM announcements WHERE is_active=1 ORDER BY created_at DESC LIMIT 5")->fetchAll(); }catch(Throwable $e){ $dAnn=[]; }
$annModalData=[]; foreach($dAnn as $a){ $annModalData[$a['id']]=['title'=>$a['title'],'body'=>$a['body'],'image'=>$a['image']??'','date'=>date('M d, Y',strtotime($a['created_at']))]; } ?>
<div class="toolbar">
  <div class="tabs">
    <a href="?type=all" class="<?= $type=='all'?'on':''?>">All <span class="pill" style="background:rgba(255,255,255,.25)"><?=count($items)?></span></a>
    <?php foreach($reportTypes as $rt): $rk=$rt['key']; $cnt=$pdo->query("SELECT COUNT(*) c FROM items WHERE status IN ('listed','at_office') AND report_type='".$rk."'")->fetch()['c']; ?>
    <a href="?type=<?=$rk?>" class="<?= $type==$rk?'on':''?>"><?=esc($rt['label'])?> <?=$cnt?></a>
    <?php endforeach; ?>
  </div>
  <div class="toolbar-actions">
    <a class="btn-secondary small" href="report_lost.php"><?=icon('flag',15)?> Report Lost</a>
    <a class="btn-primary small" href="report_found.php"><?=icon('plus',15)?> Report Found</a>
  </div>
</div>
<form class="filters" method="GET">
  <input type="hidden" name="type" value="<?=esc($type)?>">
  <select name="category"><option value="">All Categories</option><?php foreach($allCats as $c): $cn=$c['name']; ?><option value="<?=esc($cn)?>" <?= $cat==$cn?'selected':''?>><?=esc($cn)?></option><?php endforeach; ?></select>
  <input type="text" name="location" placeholder="Location" value="<?=esc($loc)?>">
  <input type="text" name="q" placeholder="Keyword search" value="<?=esc($q)?>">
  <button class="btn-secondary small"><?=icon('search',15)?> Filter</button>
</form>
<div class="browse-grid">
<?php $browseItems=$items; $browseIconMap=$iconMap; $browsePrefix=''; $browseOsas=false; include __DIR__.'/includes/browse_grid.php'; ?>
<aside class="matches">
<?php if(count($dAnn)): ?>
<div class="side-box">
<h4><?=icon('bell',15)?> Announcements</h4>
<ul class="ann-list">
<?php foreach($dAnn as $a): ?>
<li><button type="button" class="ann-item" onclick="openAnnModal(<?=$a['id']?>)">
<?php if(!empty($a['image'])): ?><img src="<?=esc($a['image'])?>" class="ann-thumb" alt=""><?php endif; ?>
<span><strong><?=esc($a['title'])?></strong><small class="muted"><?=esc(date('M d, Y',strtotime($a['created_at'])))?></small></span>
</button></li>
<?php endforeach; ?>
</ul>
</div>
<?php endif; ?>
<?php if($myLost && $matches): ?>
<h4>Potential Matches</h4><p class="muted small">For your report: <strong><?=esc($myLost['title'])?></strong> &middot; <?=esc($myLost['date_event'])?> &middot; <?=esc($myLost['location'])?></p>
<?php foreach($matches as $m): $s=$m['_match']['score']; ?>
<div class="match-card">
  <div class="match-head">
  <div class="ring" style="--p:<?=$s?>"><span><?=$s?>%</span></div>
  <div><strong><?=esc($m['title'])?></strong><br><small class="muted"><?=icon('pin',12)?> <?=esc($m['location'])?> &middot; <?=esc($m['date_event'])?></small>
  <div class="checks">
    <?php foreach($m['_match']['breakdown'] as $k=>$b): if($b['score']>0): ?><span class="ok"><?=icon('check',11)?> <?=esc($k)?></span><?php endif; endforeach; ?>
  </div>
  <div style="margin-top:10px;display:flex;gap:8px">
    <?php if($u['role']=='student'): ?><a class="btn-primary small" href="claim.php?item_id=<?=$m['id']?>&lost_id=<?=$myLost['id']?>">Claim</a><?php endif; ?>
    <form method="POST" action="dismiss_match.php" style="display:inline"><?=csrf_field()?><input type="hidden" name="found_id" value="<?=$m['id']?>"><input type="hidden" name="lost_id" value="<?=$myLost['id']?>"><button class="btn-secondary small" type="submit">Not Mine</button></form>
  </div>
  </div>
  </div>
</div>
<?php endforeach; ?>
<div class="status-line"><h4>Report Status</h4><div class="steps"><span class="done">Reported</span><span> &rarr; </span><span class="done">Listed</span><span> &rarr; </span><span class="cur">Matched</span><span> &rarr; </span><span>Claimed</span><span> &rarr; </span><span>Returned</span></div></div>
<?php elseif($myLost): ?><p class="muted small">No strong matches for your latest lost report at this time. You will be notified when a potential match is identified.</p><?php else: ?><p class="muted small">File a Missing Item Report to enable automated matching.</p><?php endif; ?>
</aside>
</div>
<?php require_once __DIR__.'/includes/announce_modal.php'; ?>
<?php require_once __DIR__.'/includes/footer.php'; ?>
