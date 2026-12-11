<?php $sbase=$sbase??'statuses.php'; $sep=strpos($sbase,'?')===false?'?':'&';
$rows=$pdo->query("SELECT * FROM $cur ORDER BY `key`")->fetchAll(); ?>
<p class="muted">All lifecycle states, roles, and report types are database-driven.</p>
<div class="tabs" style="margin:12px 0">
<?php foreach($tables as $tk=>$info): ?>
<a href="<?=$sbase?><?=$sep?>t=<?=$tk?>" class="<?= $cur==$tk?'on':''?>"><?=esc($info['label'])?></a>
<?php endforeach; ?>
</div>
<h3><?=esc($tables[$cur]['label'])?></h3>
<form method="POST" class="form-card" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap">
<?=csrf_field()?>
<input type="hidden" name="list_tab" value="statuses">
<input type="hidden" name="t" value="<?=$cur?>">
<div class="form-group"><label>Key</label><input name="key" required placeholder="pending"></div>
<div class="form-group"><label>Label</label><input name="label" required placeholder="Pending Approval"></div>
<?php if(in_array('color',$tables[$cur]['cols'])): ?><div class="form-group"><label>Color</label><input name="color" placeholder="yellow"></div><?php endif; ?>
<?php if(in_array('sort_order',$tables[$cur]['cols'])): ?><div class="form-group"><label>Order</label><input type="number" name="sort_order" value="0" style="width:80px"></div><?php endif; ?>
<button class="btn-primary small"><?=icon('plus',14)?> Add / Update</button>
</form>
<div class="table-wrap"><table class="tbl"><tr><?php foreach($tables[$cur]['cols'] as $c): ?><th><?=esc($c)?></th><?php endforeach; ?><th>Action</th></tr>
<?php foreach($rows as $r): ?><tr>
<?php foreach($tables[$cur]['cols'] as $c): ?><td><?=esc($r[$c]??'')?></td><?php endforeach; ?>
<td><form method="POST" style="display:inline"><?=csrf_field()?><input type="hidden" name="list_tab" value="statuses"><input type="hidden" name="t" value="<?=$cur?>"><button class="btn-no small" type="submit" name="delkey" value="<?=esc($r['key'])?>" onclick="return confirm('Delete this entry?')"><?=icon('trash',13)?> Delete</button></form></td>
</tr><?php endforeach; ?></table></div>
