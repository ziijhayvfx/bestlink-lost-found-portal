<?php
require_once __DIR__.'/../config.php';
require_role(['osas','admin']);
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['approve_user'])){
  verify_csrf();
  $uid=(int)$_POST['approve_user'];
  $u2=$pdo->query("SELECT * FROM users WHERE id=$uid")->fetch();
  $pdo->prepare("UPDATE users SET status='approved' WHERE id=?")->execute([$uid]);
  $sent=false;
  if($u2) { audit($pdo,'user_approved',"User #$uid {$u2['full_name']} approved"); $sent=send_approval_email($u2['email'],$u2['full_name'],true,$pdo,$u2); notify_user($pdo,$uid,"Account Approved","Your account has been approved. You may now sign in.","../index.php"); }
  header("Location: users.php?mail=".($sent?'1':'0')); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['reject_user'])){
  verify_csrf();
  $uid=(int)$_POST['reject_user'];
  $pdo->prepare("UPDATE users SET status='rejected' WHERE id=?")->execute([$uid]);
  audit($pdo,'user_rejected',"User #$uid rejected");
  header("Location: users.php"); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['bulk_user'],$_POST['uids'])){
  verify_csrf();
  $ids=array_map('intval',(array)$_POST['uids']);
  $act=$_POST['bulk_user']==='approve'?'approved':'rejected';
  $n=0;
  foreach($ids as $id){
    if($id>0){ $pdo->prepare("UPDATE users SET status=? WHERE id=? AND status='pending'")->execute([$act,$id]); $n++; }
  }
  audit($pdo,'bulk_users',"Bulk $act on $n user(s)");
  header("Location: users.php"); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['edit_email_uid'],$_POST['new_email'])){
  verify_csrf();
  $uid=(int)$_POST['edit_email_uid'];
  $em=strtolower(trim($_POST['new_email']));
  $st=$pdo->prepare("SELECT * FROM users WHERE id=?"); $st->execute([$uid]); $u2=$st->fetch();
  if($u2 && filter_var($em,FILTER_VALIDATE_EMAIL)){
    $dup=$pdo->prepare("SELECT id FROM users WHERE email=? AND id<>?"); $dup->execute([$em,$uid]);
    if(!$dup->fetch()){
      $pdo->prepare("UPDATE users SET email=? WHERE id=?")->execute([$em,$uid]);
      audit($pdo,'user_email_changed',"User #$uid ({$u2['full_name']}) email changed from {$u2['email']} to $em");
      notify_user($pdo,$uid,"Email Updated","Your account email was updated by OSAS. Use Forgot Password on the login page if you need to reset your password.","../profile.php");
      header("Location: users.php?emailedit=1"); exit;
    }
    header("Location: users.php?emailedit=dup"); exit;
  }
  header("Location: users.php?emailedit=0"); exit;
}
if(isset($_GET['export']) && $_GET['export']==='csv'){
  audit($pdo,'users_exported',"Users list exported to CSV");
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="users_'.date('Ymd_His').'.csv"');
  $o=fopen('php://output','w');
  fputcsv($o,['Full Name','Student ID','Email','Program','Role','Status','Registered']);
  foreach($pdo->query("SELECT u.*, p.code AS program_code FROM users u LEFT JOIN programs p ON p.id=u.program_id ORDER BY u.created_at DESC") as $r){
    fputcsv($o,[$r['full_name'],$r['student_id'],$r['email'],$r['program_code']??'',$r['role'],$r['status'],$r['created_at']]);
  }
  fclose($o); exit;
}
require_once __DIR__.'/header.php';
$view=$_GET['view']??'all';
$prog=isset($_GET['program'])?(int)$_GET['program']:0;
$sort=in_array($_GET['sort']??'', ['name','newest']) ? $_GET['sort'] : 'name';
$search=trim($_GET['search']??'');
$programs=$pdo->query("SELECT * FROM programs WHERE is_active=1 ORDER BY FIELD(level,'shs','college'), code")->fetchAll();
$where=[]; $args=[];
if($view=='students'){ $where[]="u.role='student'"; }
elseif($view=='staff'){ $where[]="u.role IN ('osas','admin')"; $prog=0; }
if($prog){ $where[]="u.program_id=?"; $args[]=$prog; }
if($search){ $where[]="(u.full_name LIKE ? OR u.student_id LIKE ? OR u.email LIKE ?)"; $args[]="%$search%"; $args[]="%$search%"; $args[]="%$search%"; }
$sql="SELECT u.*, p.code AS program_code FROM users u LEFT JOIN programs p ON p.id=u.program_id";
if($where) $sql.=" WHERE ".implode(" AND ",$where);
$perPage=max(1,(int)get_setting($pdo,'per_page',10));
$upage=max(1,(int)($_GET['page']??1));
$csql="SELECT COUNT(*) c FROM users u LEFT JOIN programs p ON p.id=u.program_id";
if($where) $csql.=" WHERE ".implode(" AND ",$where);
$cnt=$pdo->prepare($csql); $cnt->execute($args); $utotal=(int)$cnt->fetch()['c'];
$upages=max(1,(int)ceil($utotal/$perPage)); $upage=min($upage,$upages);
$uoffset=($upage-1)*$perPage;
$sql.=" ORDER BY ".($sort=='newest'?"u.created_at DESC":"u.full_name ASC")." LIMIT $perPage OFFSET $uoffset";
$stmt=$pdo->prepare($sql); $stmt->execute($args); $users=$stmt->fetchAll();
$counts=[
'all'=>$pdo->query("SELECT COUNT(*) c FROM users")->fetch()['c'],
'students'=>$pdo->query("SELECT COUNT(*) c FROM users WHERE role='student'")->fetch()['c'],
'staff'=>$pdo->query("SELECT COUNT(*) c FROM users WHERE role IN ('osas','admin')")->fetch()['c']];
?>
<h2>User Management</h2>
<p class="muted">Review student registrations by program, or manage office staff accounts. Approval notifications are sent via email.</p>
<?php if(isset($_GET['mail'])): ?>
<?php if($_GET['mail']=='1'): ?><div class="alert ok"><?=icon('check-circle',16)?> Approval email sent.</div>
<?php else: ?><div class="alert err"><?=icon('x',16)?> Approval email failed. Check SMTP settings.</div><?php endif; ?>
<?php endif; ?>
<?php if(isset($_GET['deleted'])): ?><div class="alert ok"><?=icon('check-circle',16)?> User deleted. Their reports, claims, and comments were also removed.</div><?php endif; ?>
<?php if(isset($_GET['emailedit'])): ?>
<?php if($_GET['emailedit']=='1'): ?><div class="alert ok"><?=icon('check-circle',16)?> Email updated. The user can now use Forgot Password with the new email.</div>
<?php elseif($_GET['emailedit']=='dup'): ?><div class="alert err"><?=icon('x',16)?> That email is already used by another account.</div>
<?php else: ?><div class="alert err"><?=icon('x',16)?> Invalid email address.</div><?php endif; ?>
<?php endif; ?>
<div class="tabs">
<a href="?view=all" class="<?=($view=='all')?'on':''?>"><?=icon('users',15)?> All Users <span class="pill"><?=$counts['all']?></span></a>
<a href="?view=students" class="<?=($view=='students')?'on':''?>"><?=icon('cap',15)?> Students <span class="pill"><?=$counts['students']?></span></a>
<a href="?view=staff" class="<?=($view=='staff')?'on':''?>"><?=icon('shield',15)?> Office Staff <span class="pill"><?=$counts['staff']?></span></a>
</div>
<form method="GET" class="filters" style="margin-top:12px">
<input type="hidden" name="view" value="<?=esc($view)?>">
<?php if($view!='staff'): ?>
<select name="program" onchange="this.form.submit()" aria-label="Filter by program">
<option value="0">All Programs / Strands</option>
<?php $lv=''; foreach($programs as $p){ if($p['level']!==$lv){ if($lv) echo '</optgroup>'; echo '<optgroup label="'.($p['level']=='shs'?'Senior High Strands':'College Programs').'">'; $lv=$p['level']; } ?>
<option value="<?=$p['id']?>" <?=($prog==$p['id'])?'selected':''?>><?=esc($p['code'])?> - <?=esc($p['name'])?></option>
<?php } if($lv) echo '</optgroup>'; ?>
</select>
<?php endif; ?>
<input type="text" name="search" placeholder="Search name, student ID, or email" value="<?=esc($search)?>">
<select name="sort" onchange="this.form.submit()" aria-label="Sort users">
<option value="name" <?=($sort=='name')?'selected':''?>>Name A-Z</option>
<option value="newest" <?=($sort=='newest')?'selected':''?>>Newest First</option>
</select>
<?php if($prog||$search): ?><a class="btn-secondary small" href="?view=<?=esc($view)?>">Clear</a><?php endif; ?>
</form>
<form method="POST" id="bulkUserForm" onsubmit="return confirm('Apply bulk action to selected users?')" style="display:flex;gap:8px;margin:12px 0;align-items:center;flex-wrap:wrap">
<?=csrf_field()?>
<label style="font-size:.85rem"><input type="checkbox" id="checkAllU" style="width:auto"> Select all pending</label>
<button class="btn-ok small" type="submit" name="bulk_user" value="approve"><?=icon('check',13)?> Approve Selected</button>
<button class="btn-no small" type="submit" name="bulk_user" value="reject"><?=icon('x',13)?> Reject Selected</button>
<a class="btn-secondary small" href="?export=csv" style="text-decoration:none"><?=icon('upload',13)?> Export CSV</a>
</form>
<div class="table-wrap"><table class="tbl"><tr><th></th><th>Full Name</th><th>Student ID</th><th>Email</th><?php if($view!='staff'): ?><th>Program</th><?php endif; ?><th>Role</th><th>Status</th><th>Action</th></tr>
<?php foreach($users as $x): ?>
<tr><td><?php if($x['status']=='pending'): ?><input type="checkbox" name="uids[]" value="<?=$x['id']?>" class="bulkU" form="bulkUserForm" style="width:auto"><?php endif; ?></td><td><?=esc($x['full_name'])?></td><td><?=esc($x['student_id'])?></td><td><span id="em-<?=$x['id']?>"><?=esc($x['email'])?></span>
<form method="POST" id="emf-<?=$x['id']?>" style="display:none;align-items:center;gap:6px;flex-wrap:wrap" onsubmit="return confirm('Update email for <?=esc($x['full_name'])?>?')"><?=csrf_field()?>
<input type="hidden" name="edit_email_uid" value="<?=$x['id']?>">
<input type="email" name="new_email" value="<?=esc($x['email'])?>" required style="max-width:220px">
<button class="btn-ok small" type="submit">Save</button>
<button class="btn-secondary small" type="button" onclick="cancelEmailEdit(<?=$x['id']?>)">Cancel</button></form></td><?php if($view!='staff'): ?><td><?=esc($x['program_code']??'—')?></td><?php endif; ?><td><?=esc(lookup_label($pdo,'roles',$x['role']))?></td><td><span class="badge"><?=esc(lookup_label($pdo,'user_statuses',$x['status']))?></span></td>
<td><div style="display:flex;gap:6px;flex-wrap:wrap"><?php if($x['status']=='pending'): ?><form method="POST" style="display:inline-flex;gap:6px"><?=csrf_field()?><button class="btn-ok small" type="submit" name="approve_user" value="<?=$x['id']?>"><?=icon('check',13)?> Approve</button><button class="btn-no small" type="submit" name="reject_user" value="<?=$x['id']?>" onclick="return confirm('Reject this user?')"><?=icon('x',13)?> Reject</button></form><?php endif; ?><button class="btn-secondary small" id="emb-<?=$x['id']?>" onclick="startEmailEdit(<?=$x['id']?>)"><?=icon('edit',13)?> Email</button><?php if((int)$x['id']!==$u['id']): ?><form method="POST" action="delete_user.php" style="display:inline" onsubmit="return confirm('Delete <?=esc(addslashes($x['full_name']))?> permanently? Their reports, claims, and comments will also be removed. This cannot be undone.')"><?=csrf_field()?><input type="hidden" name="uid" value="<?=$x['id']?>"><button class="btn-no small" type="submit"><?=icon('trash',13)?> Delete</button></form><?php endif; ?></div></td></tr>
<?php endforeach; ?></table></div>
<?php if($utotal): ?><p class="muted small" style="margin-top:10px">Showing <?=($uoffset+1)?>–<?=min($uoffset+$perPage,$utotal)?> of <?=$utotal?> users.</p><?=blf_pagination($utotal,$upage,$perPage,'users.php',['view'=>$view,'program'=>$prog,'search'=>$search,'sort'=>$sort])?><?php endif; ?>
<script>
var ca=document.getElementById('checkAllU'); if(ca) ca.addEventListener('change',function(){document.querySelectorAll('.bulkU').forEach(c=>c.checked=this.checked);});
function startEmailEdit(id){
  document.getElementById('em-'+id).style.display='none';
  document.getElementById('emb-'+id).style.display='none';
  var f=document.getElementById('emf-'+id); f.style.display='inline-flex';
}
function cancelEmailEdit(id){
  document.getElementById('em-'+id).style.display='';
  document.getElementById('emb-'+id).style.display='';
  document.getElementById('emf-'+id).style.display='none';
}
</script>
<?php require_once __DIR__.'/footer.php'; ?>
