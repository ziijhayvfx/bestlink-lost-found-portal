<?php
require_once __DIR__.'/config.php';
require_login();
$u=current_user();
$id=(int)($_GET['id']??0);
$st=$pdo->prepare("SELECT * FROM items WHERE id=?"); $st->execute([$id]); $it=$st->fetch();
if(!$it) die("Report not found.");
$isStaff=in_array($u['role'],['osas','admin']);
$isReporter=(int)$it['reported_by']===$u['id'];
if(!$isStaff && !$isReporter) die("Access denied.");
if(!$isStaff && !in_array($it['status'],['pending','listed'])) die("This report can no longer be edited.");
if($isStaff && in_array($it['status'],['returned','archived'])) die("Returned or archived reports can no longer be edited.");
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $t=trim($_POST['title']); $cat=$_POST['category']; $desc=trim($_POST['description']);
    $loc=trim($_POST['location']); $date=$_POST['date_event'];
    if($t==='' || $cat==='' || $desc==='' || $loc==='' || $date===''){ header("Location: edit_item.php?id=$id&err=1"); exit; }
    $photo=$it['photo'];
    if(!empty($_FILES['photo']['name'])){
        $ext=strtolower(pathinfo($_FILES['photo']['name'],PATHINFO_EXTENSION));
        $maxb=(float)get_setting($pdo,'upload_max_mb',5)*1048576;
        if(in_array($ext,allowed_upload_exts($pdo)) && $_FILES['photo']['size']<=$maxb && @getimagesize($_FILES['photo']['tmp_name'])){
            $fn='uploads/'.uniqid('e_').'.'.$ext;
            if(move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__.'/'.$fn)){
                if($photo && file_exists(__DIR__.'/'.$photo)) unlink(__DIR__.'/'.$photo);
                $photo=$fn;
            }
        }
    }
    if($isStaff){
        $pdo->prepare("UPDATE items SET title=?, category=?, description=?, location=?, date_event=?, photo=? WHERE id=?")->execute([$t,$cat,$desc,$loc,$date,$photo,$id]);
        audit($pdo,'item_edited',"Item #$id '{$it['title']}' edited by OSAS/Admin");
        header("Location: item.php?id=$id&edited=1"); exit;
    }
    $pdo->prepare("UPDATE items SET title=?, category=?, description=?, location=?, date_event=?, photo=?, status='pending' WHERE id=?")->execute([$t,$cat,$desc,$loc,$date,$photo,$id]);
    audit($pdo,'item_edited',"Item #$id '{$it['title']}' edited by reporter, sent back for approval");
    header("Location: item.php?id=$id&edited=1"); exit;
}
$title='Edit Report'; $active='myrep';
require_once __DIR__.'/includes/header.php';
$cats=get_categories($pdo);
?>
<h2>Edit Report</h2>
<p class="muted"><?= $isStaff ? 'Update the report details below. The status will not change.' : 'Update your report below. Editing sends it back to OSAS for re-approval.' ?></p>
<?php if(isset($_GET['err'])): ?><div class="alert err">Please fill in all fields.</div><?php endif; ?>
<form method="POST" enctype="multipart/form-data" class="form-card" data-loading="Saving changes...">
<?=csrf_field()?>
<div class="form-group"><label>Title</label><input type="text" name="title" value="<?=esc($it['title'])?>" required maxlength="150"></div>
<div class="grid2">
<div class="form-group"><label>Category</label><select name="category" required><?php foreach($cats as $c): ?><option value="<?=esc($c['name'])?>" <?=($it['category']==$c['name'])?'selected':''?>><?=esc($c['name'])?></option><?php endforeach; ?></select></div>
<div class="form-group"><label>Date</label><input type="date" name="date_event" value="<?=esc($it['date_event'])?>" required></div>
</div>
<div class="form-group"><label>Location</label><input type="text" name="location" value="<?=esc($it['location'])?>" required maxlength="150"></div>
<div class="form-group"><label>Description</label><textarea name="description" rows="4" required><?=esc($it['description'])?></textarea></div>
<div class="form-group"><label>Photo (leave empty to keep the current photo)</label><?php if($it['photo']): ?><div><img src="<?=esc($it['photo'])?>" style="max-width:200px;border-radius:6px;margin-bottom:8px"></div><?php endif; ?><input type="file" name="photo" accept="image/*"></div>
<div class="btn-row"><button class="btn-primary" type="submit"><?=icon('check',15)?> Save Changes</button><a class="btn-secondary" href="item.php?id=<?=$id?>">Cancel</a></div>
</form>
<?php require_once __DIR__.'/includes/footer.php'; ?>
