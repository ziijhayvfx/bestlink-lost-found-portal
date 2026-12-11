<?php
$title='My Profile'; $active='profile';
require_once __DIR__.'/includes/header.php';
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  $cur=$_POST['current_password']??''; $new=$_POST['new_password']??''; $con=$_POST['confirm_password']??'';
  $st=$pdo->prepare("SELECT * FROM users WHERE id=?"); $st->execute([$u['id']]); $me=$st->fetch();
  if(!$me || !password_verify($cur,$me['password_hash'])){ $msg='err:Current password is incorrect.'; }
  elseif(strlen($new)<6){ $msg='err:New password must be at least 6 characters.'; }
  elseif($new!==$con){ $msg='err:New passwords do not match.'; }
  else{
    $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($new,PASSWORD_DEFAULT),$u['id']]);
    audit($pdo,'password_changed',"User #{$u['id']} changed password");
    $msg='ok:Password updated successfully.';
  }
}
$st=$pdo->prepare("SELECT u.*, p.code AS program_code FROM users u LEFT JOIN programs p ON p.id=u.program_id WHERE u.id=?");
$st->execute([$u['id']]); $me=$st->fetch();
?>
<h2>My Profile</h2>
<div class="form-card" style="margin-bottom:16px">
<p><strong><?=esc($me['full_name'])?></strong></p>
<p class="muted small">Student ID: <?=esc($me['student_id'])?><br>Email: <?=esc($me['email'])?><br>
<?php if($me['program_code']): ?>Program: <?=esc($me['program_code'])?><br><?php endif; ?>
Role: <?=esc(lookup_label($pdo,'roles',$me['role']))?></p>
</div>
<div class="form-card">
<h3>Change Password</h3>
<?php if($msg): [$t,$m]=explode(':',$msg,2); echo "<div class='alert $t'>".esc($m)."</div>"; endif; ?>
<form method="POST">
<?=csrf_field()?>
<div class="form-group"><label>Current Password</label><input type="password" name="current_password" required></div>
<div class="form-group"><label>New Password</label><input type="password" name="new_password" required minlength="6"></div>
<div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm_password" required></div>
<button class="btn-primary"><?=icon('key',16)?> Update Password</button>
</form>
</div>
<?php require_once __DIR__.'/includes/footer.php'; ?>
