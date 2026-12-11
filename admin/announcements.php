<?php
require_once __DIR__.'/../config.php';
require_role(['osas','admin']);
if($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['title'],$_POST['body'])){
  verify_csrf();
  $title=trim($_POST['title']); $body=trim($_POST['body']);
  if($title && $body){
    $img=null;
    if(!empty($_FILES['image']['name'])){
      $ext=strtolower(pathinfo($_FILES['image']['name'],PATHINFO_EXTENSION));
      $maxb=(float)get_setting($pdo,'upload_max_mb',5)*1048576;
      if(in_array($ext,allowed_upload_exts($pdo)) && $_FILES['image']['size']<=$maxb && @getimagesize($_FILES['image']['tmp_name'])){
        $fn='uploads/'.uniqid('ann_').'.'.$ext;
        if(move_uploaded_file($_FILES['image']['tmp_name'], __DIR__.'/../'.$fn)) $img=$fn;
      }
    }
    $pdo->prepare("INSERT INTO announcements (title,body,image,created_by) VALUES (?,?,?,?)")->execute([$title,$body,$img,current_user()['id']]);
    audit($pdo,'announcement_added',"Announcement '$title' added");
  }
  header("Location: announcements.php"); exit;
}
if($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['toggle'])){
  verify_csrf();
  $id=(int)$_POST['toggle'];
  $pdo->prepare("UPDATE announcements SET is_active=1-is_active WHERE id=?")->execute([$id]);
  audit($pdo,'announcement_toggled',"Announcement #$id toggled");
  header("Location: announcements.php"); exit;
}
if($_SERVER['REQUEST_METHOD']=='POST' && isset($_POST['delete'])){
  verify_csrf();
  $id=(int)$_POST['delete'];
  $old=$pdo->prepare("SELECT image FROM announcements WHERE id=?"); $old->execute([$id]);
  $oldImg=$old->fetchColumn();
  $pdo->prepare("DELETE FROM announcements WHERE id=?")->execute([$id]);
  if($oldImg && file_exists(__DIR__.'/../'.$oldImg)) @unlink(__DIR__.'/../'.$oldImg);
  audit($pdo,'announcement_deleted',"Announcement #$id deleted");
  header("Location: announcements.php"); exit;
}
require_once __DIR__.'/header.php';
$rows=$pdo->query("SELECT a.*, u.full_name FROM announcements a LEFT JOIN users u ON u.id=a.created_by ORDER BY a.created_at DESC")->fetchAll();
?>
<h2>Announcements</h2>
<p class="muted">Post announcements shown on the login page and student dashboard.</p>
<form method="POST" enctype="multipart/form-data" class="form-card">
<?=csrf_field()?>
<div class="form-group"><label>Title</label><input type="text" name="title" required maxlength="150" placeholder="e.g. Unclaimed items deadline"></div>
<div class="form-group"><label>Message</label><textarea name="body" rows="3" required placeholder="Announcement details"></textarea></div>
<div class="form-group"><label>Picture (Optional)</label><input type="file" name="image" accept="image/*"></div>
<button class="btn-primary small" type="submit"><?=icon('plus',14)?> Post Announcement</button>
</form>
<div class="table-wrap"><table class="tbl"><tr><th>Picture</th><th>Title</th><th>Message</th><th>Active</th><th>Posted</th><th>Action</th></tr>
<?php foreach($rows as $r): ?>
<tr><td><?php if(!empty($r['image'])): ?><img src="../<?=esc($r['image'])?>" style="width:64px;height:42px;object-fit:cover;border-radius:6px" alt=""><?php else: ?><span class="muted">—</span><?php endif; ?></td><td><strong><?=esc($r['title'])?></strong></td><td><?=esc(mb_substr($r['body'],0,80))?><?=mb_strlen($r['body'])>80?'...':''?></td><td><?=($r['is_active']?'Yes':'No')?></td><td><?=esc($r['created_at'])?></td>
<td><form method="POST" style="display:inline-flex;gap:6px"><?=csrf_field()?><button class="btn-secondary small" type="submit" name="toggle" value="<?=$r['id']?>">Toggle</button><button class="btn-no small" type="submit" name="delete" value="<?=$r['id']?>" onclick="return confirm('Delete this announcement?')">Delete</button></form></td></tr>
<?php endforeach; ?></table></div>
<?php require_once __DIR__.'/footer.php'; ?>
