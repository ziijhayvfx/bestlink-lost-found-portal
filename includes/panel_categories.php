<?php $cats=$pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$iconOpts=['box','wallet','file','tag','key','umbrella','book','image','settings']; ?>
<p class="muted">Categories are stored in the database and reflected across all forms and filters.</p>
<form method="POST" class="form-card" style="display:flex;gap:10px;align-items:end;flex-wrap:wrap">
<?=csrf_field()?>
<input type="hidden" name="list_tab" value="categories">
<div class="form-group" style="flex:1;min-width:200px"><label>Category Name</label><input name="name" required placeholder="e.g. Laboratory Equipment"></div>
<div class="form-group"><label>Icon</label><select name="icon"><?php foreach($iconOpts as $o): ?><option value="<?=$o?>"><?=$o?></option><?php endforeach; ?></select></div>
<button class="btn-primary small"><?=icon('plus',14)?> Add Category</button>
</form>
<div class="table-wrap"><table class="tbl"><tr><th>Icon</th><th>Name</th><th>Active</th><th>Action</th></tr>
<?php foreach($cats as $c): ?>
<tr><td><?=icon($c['icon']??'box',20)?></td><td><?=esc($c['name'])?></td><td><?= $c['is_active']?'Yes':'No'?></td>
<td><form method="POST" style="display:inline-flex;gap:6px"><?=csrf_field()?><input type="hidden" name="list_tab" value="categories"><button class="btn-secondary small" type="submit" name="toggle" value="<?=$c['id']?>">Toggle</button><button class="btn-no small" type="submit" name="delete" value="<?=$c['id']?>" onclick="return confirm('Delete this category?')">Delete</button></form></td></tr>
<?php endforeach; ?></table></div>
