<?php
require_once __DIR__.'/config.php';
$token=$_GET['token']??$_POST['token']??'';
$valid=null; $done=false; $err='';
if($token){
  $st=$pdo->prepare("SELECT pr.*, u.full_name FROM password_resets pr JOIN users u ON u.id=pr.user_id WHERE pr.token_hash=? AND pr.used=0 AND pr.expires_at>NOW()");
  $st->execute([hash('sha256',$token)]); $valid=$st->fetch();
}
if($_SERVER['REQUEST_METHOD']==='POST' && $valid){
  verify_csrf();
  $new=$_POST['new_password']??''; $con=$_POST['confirm_password']??'';
  if(strlen($new)<6){ $err='Password must be at least 6 characters.'; }
  elseif($new!==$con){ $err='Passwords do not match.'; }
  else{
    $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($new,PASSWORD_DEFAULT),$valid['user_id']]);
    $pdo->prepare("UPDATE password_resets SET used=1 WHERE id=?")->execute([$valid['id']]);
    $pdo->prepare("DELETE FROM remember_tokens WHERE user_id=?")->execute([$valid['user_id']]);
    audit($pdo,'password_reset_completed',"User #{$valid['user_id']} reset password via email");
    $done=true;
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reset Password - Intra-Campus Lost and Found Portal</title>
<link rel="icon" type="image/png" href="assets/bestlink/logo.png">
<link rel="stylesheet" href="assets/css/style.css">
<script>try{var t=localStorage.getItem('bl-theme');if(!t){t=window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';}document.documentElement.setAttribute('data-theme',t);}catch(e){}</script>
</head>
<body class="login-page auth-bg">
<div class="auth-wrap"><div class="auth-card">
<img src="assets/bestlink/logo.png" class="auth-logo" alt="Bestlink">
<div class="auth-kicker">Intra-Campus</div>
<h1 class="auth-title">Lost and Found Portal</h1>
<div class="auth-rule"></div>
<?php if($done): ?>
<div class="alert ok"><?=icon('check-circle',16)?> Password reset successful. You may now sign in.</div>
<p class="center" style="margin-top:14px"><a href="index.php" class="btn-primary" style="text-decoration:none">Go to Sign In</a></p>
<?php elseif(!$valid): ?>
<div class="alert err"><?=icon('x',16)?> This reset link is invalid or has expired.</div>
<p class="center" style="margin-top:14px"><a href="forgot.php" class="btn-secondary" style="text-decoration:none">Request a New Link</a></p>
<?php else: ?>
<p class="auth-desc">Set a new password for <strong><?=esc($valid['full_name'])?></strong>.</p>
<?php if($err): ?><div class="alert err"><?=esc($err)?></div><?php endif; ?>
<form method="POST" data-loading="Updating...">
<?=csrf_field()?>
<input type="hidden" name="token" value="<?=esc($token)?>">
<div class="form-group"><label>New Password</label><input type="password" name="new_password" required minlength="6"></div>
<div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm_password" required></div>
<button class="btn-primary" type="submit">Reset Password</button>
</form>
<?php endif; ?>
</div></div>
<script src="assets/js/script.js"></script>
</body></html>
