<?php
require_once __DIR__.'/header.php';
$page=max(1,(int)($_GET['p']??1)); $per=25; $off=($page-1)*$per;
$total=$pdo->query("SELECT COUNT(*) c FROM audit_logs")->fetch()['c'];
$rows=$pdo->query("SELECT a.*, u.full_name FROM audit_logs a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.created_at DESC LIMIT $per OFFSET $off")->fetchAll();
?>
<h2>Activity Log</h2>
<p class="muted">Audit trail of administrative and system actions.</p>
<div class="table-wrap"><table class="tbl"><tr><th>Date / Time</th><th>User</th><th>Action</th><th>Details</th></tr>
<?php foreach($rows as $r): ?>
<tr><td><?=esc($r['created_at'])?></td><td><?=esc($r['full_name']??'System')?></td><td><span class="badge"><?=esc(str_replace('_',' ',$r['action']))?></span></td><td><?=esc($r['details'])?></td></tr>
<?php endforeach; ?></table></div>
<?php if(!count($rows)) echo "<p class='muted'>No activity recorded yet.</p>"; ?>
<div style="margin-top:12px;display:flex;gap:8px">
<?php if($page>1): ?><a class="btn-secondary small" href="?p=<?=$page-1?>">Newer</a><?php endif; ?>
<?php if($total>$page*$per): ?><a class="btn-secondary small" href="?p=<?=$page+1?>">Older</a><?php endif; ?>
</div>
<?php require_once __DIR__.'/footer.php'; ?>
