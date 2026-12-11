<?php $prows=$pdo->query("SELECT i.*, u.full_name FROM items i JOIN users u ON u.id=i.reported_by WHERE i.status='pending' ORDER BY i.created_at DESC")->fetchAll(); ?>
<p class="muted">Review submissions before they are listed publicly.</p>
<?php if(count($prows)): ?>
<form method="POST" id="bulkForm" onsubmit="return confirm('Apply bulk action to selected posts?')" style="display:flex;gap:8px;margin-bottom:12px;align-items:center;flex-wrap:wrap">
<?=csrf_field()?>
<label style="font-size:.85rem"><input type="checkbox" id="checkAll" style="width:auto"> Select all</label>
<button class="btn-ok small" type="submit" name="bulk" value="approve"><?=icon('check',14)?> Approve Selected</button>
<button class="btn-no small" type="submit" name="bulk" value="reject"><?=icon('x',14)?> Reject Selected</button>
</form>
<?php foreach($prows as $p): ?>
<div class="list-row"><input type="checkbox" name="ids[]" value="<?=$p['id']?>" class="bulkCheck" form="bulkForm" style="width:auto;margin-right:8px"><div><strong><?=esc($p['title'])?></strong> <span class="badge <?=esc($p['report_type'])?>"><?=esc(lookup_label($pdo,'report_types',$p['report_type']))?></span>
<small><?=esc($p['full_name'])?> &middot; <?=esc($p['location'])?> &middot; <?=esc($p['date_event'])?></small><p class="muted small"><?=esc($p['description'])?></p>
<?php if($p['photo']): ?><img src="../<?=esc($p['photo'])?>" style="max-width:160px;border-radius:6px;margin-top:8px"><?php endif; ?></div>
<div style="display:flex;gap:6px">
<form method="POST" action="approve_post.php" style="display:inline"><?=csrf_field()?><input type="hidden" name="id" value="<?=$p['id']?>"><button class="btn-ok small" type="submit"><?=icon('check',14)?> Approve</button></form>
<form method="POST" action="reject_post.php" style="display:inline" onsubmit="return confirm('Reject this post?')"><?=csrf_field()?><input type="hidden" name="id" value="<?=$p['id']?>"><button class="btn-no small" type="submit"><?=icon('x',14)?> Reject</button></form>
</div></div>
<?php endforeach; ?>
<script>
var ca2=document.getElementById('checkAll'); if(ca2) ca2.addEventListener('change',function(){document.querySelectorAll('.bulkCheck').forEach(c=>c.checked=this.checked);});
</script>
<?php else: echo "<p class='muted'>No pending submissions.</p>"; endif; ?>
