<form method="POST" action="<?=esc($form_action??'')?>" enctype="multipart/form-data" class="form-card" data-loading="Submitting report...">
<?=csrf_field()?>
<div class="grid2">
<div class="form-group"><label>Item Name *</label><input name="title" required placeholder="e.g. Black Bifold Wallet"></div>
<div class="form-group"><label>Category *</label><select name="category" required><?php foreach(get_categories($pdo) as $c) echo "<option value=\"".esc($c['name'])."\">".esc($c['name'])."</option>"; ?></select></div>
</div>
<div class="form-group"><label>Description</label><textarea name="description" rows="3" placeholder="Color, brand, contents, distinguishing marks"></textarea></div>
<div class="grid2">
<div class="form-group"><label>Location Found *</label><input name="location" required placeholder="e.g. Library, 2nd Floor"></div>
<div class="form-group"><label>Date Found *</label><input type="date" name="date_event" required value="<?=date('Y-m-d')?>"></div>
</div>
<div class="form-group"><label>Photograph</label><input type="file" name="photo" accept="image/*"></div>
<button class="btn-primary"><?=icon('check',16)?> Submit for Review</button>
</form>
