<?php $programs=$pdo->query("SELECT p.*, (SELECT COUNT(*) FROM users u WHERE u.program_id=p.id) AS total FROM programs p ORDER BY FIELD(p.level,'shs','college'), p.code")->fetchAll(); ?>
<p class="muted">Manage Senior High strands and College programs. Students select their program during registration.</p>
<?php if(!empty($err)): ?><div class="alert err"><?=esc($err)?></div><?php endif; ?>
<form method="POST" class="filters">
<?=csrf_field()?>
<input type="hidden" name="list_tab" value="programs">
<input type="text" name="code" placeholder="Code (e.g. BSCPE)" required maxlength="20" style="max-width:180px">
<input type="text" name="name" placeholder="Full program name" required maxlength="140" style="flex:1;min-width:200px">
<select name="level"><option value="shs">Senior High Strand</option><option value="college">College Program</option></select>
<button class="btn-primary small" type="submit"><?=icon('plus',14)?> Add Program</button>
</form>
<?php $lv=''; foreach($programs as $p): if($p['level']!==$lv){ if($lv) echo '</div>'; echo '<h3 style="margin:18px 0 10px">'.($p['level']=='shs'?'Senior High Strands':'College Programs').'</h3><div class="table-wrap"><table class="tbl"><tr><th>Code</th><th>Name</th><th>Students</th><th>Active</th><th>Action</th></tr>'; $lv=$p['level']; } ?>
<tr><td><strong><?=esc($p['code'])?></strong></td><td><?=esc($p['name'])?></td><td><?=$p['total']?></td><td><?=($p['is_active']?'Yes':'No')?></td>
<td><form method="POST" style="display:inline-flex;gap:6px"><?=csrf_field()?><input type="hidden" name="list_tab" value="programs"><button class="btn-secondary small" type="submit" name="toggle" value="<?=$p['id']?>">Toggle</button><?php if(!$p['total']): ?><button class="btn-no small" type="submit" name="delete" value="<?=$p['id']?>" onclick="return confirm('Delete this program?')">Delete</button><?php endif; ?></form></td></tr>
<?php endforeach; if($lv) echo '</table></div>'; ?>
