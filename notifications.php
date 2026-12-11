<?php
$title='Notifications'; $active='notif'; require_once __DIR__.'/includes/header.php';
$pdo->prepare("UPDATE notifications SET is_read=1 WHERE user_id=?")->execute([$u['id']]);
$rows=$pdo->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
$rows->execute([$u['id']]); $rows=$rows->fetchAll();
?>
<h2>Notifications</h2>
<?php foreach($rows as $n): ?>
<div class="form-card"><strong><?=esc($n['title'])?></strong><p class="muted"><?=esc($n['message'])?></p><small class="muted"><?=esc($n['created_at'])?></small>
<?php if($n['link']): ?> <a href="<?=esc($n['link'])?>">View Record</a><?php endif; ?></div>
<?php endforeach; if(!count($rows)) echo "<p class='muted'>No notifications.</p>"; ?>
<?php require_once __DIR__.'/includes/footer.php'; ?>
