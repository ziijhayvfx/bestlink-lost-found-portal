<?php require_once __DIR__.'/header.php';
$archivedCount=auto_archive($pdo);
if($archivedCount) audit($pdo,'auto_archive',"$archivedCount unclaimed item(s) auto-archived");
?>
<h2>Administrative Dashboard</h2>
<p class="muted">Overview of portal activity and pending actions.</p>
<?php if($archivedCount): ?><div class="alert warn"><?=icon('clock',16)?> <?=$archivedCount?> unclaimed item(s) were automatically archived (older than <?=esc(get_setting($pdo,'archive_days','30'))?> days).</div><?php endif; ?>
<div class="stats">
<div class="stat"><strong><?=$pdo->query("SELECT COUNT(*) c FROM items WHERE status='pending'")->fetch()['c']?></strong><small>Pending Approval</small></div>
<div class="stat"><strong><?=$pdo->query("SELECT COUNT(*) c FROM claims WHERE status='pending'")->fetch()['c']?></strong><small>Claims for Verification</small></div>
<div class="stat"><strong><?=$pdo->query("SELECT COUNT(*) c FROM items WHERE status IN ('listed','at_office')")->fetch()['c']?></strong><small>Active Listings</small></div>
<div class="stat"><strong><?=$pdo->query("SELECT COUNT(*) c FROM items WHERE status='returned'")->fetch()['c']?></strong><small>Total Returned</small></div>
</div>
<h3>Recent Activity</h3>
<?php $rows=$pdo->query("SELECT i.*, u.full_name FROM items i JOIN users u ON u.id=i.reported_by ORDER BY i.created_at DESC LIMIT 10")->fetchAll(); ?>
<?php foreach($rows as $r): ?><div class="list-row"><div><strong><?=esc($r['title'])?></strong> <span class="badge"><?=esc(lookup_label($pdo,'item_statuses',$r['status']))?></span><small><?=esc($r['full_name'])?> &middot; <?=esc($r['created_at'])?></small></div></div><?php endforeach; ?>
<?php require_once __DIR__.'/footer.php'; ?>
