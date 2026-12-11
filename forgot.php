<?php
require_once __DIR__.'/config.php';
$sent=false;
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  $email=trim($_POST['email']??'');
  $st=$pdo->prepare("SELECT * FROM users WHERE email=? AND status='approved'"); $st->execute([$email]); $user=$st->fetch();
  if($user){
    $token=bin2hex(random_bytes(32));
    $pdo->prepare("INSERT INTO password_resets (user_id,token_hash,expires_at) VALUES (?,?,DATE_ADD(NOW(),INTERVAL 1 HOUR))")->execute([$user['id'],hash('sha256',$token)]);
    $scheme=(!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off')?'https':'http';
    $base=$scheme.'://'.$_SERVER['HTTP_HOST'].rtrim(dirname($_SERVER['SCRIPT_NAME']),'/\\');
    $link=$base.'/reset.php?token='.$token;
    mailer_send($user['email'],'Bestlink Lost & Found - Password Reset',"Hi {$user['full_name']},\n\nYou requested a password reset. Click the link below within 1 hour:\n\n$link\n\nIf you did not request this, please ignore this email.\n\n- OSAS Office",$pdo);
    audit($pdo,'password_reset_requested',"Reset requested for user #{$user['id']}");
  }
  $sent=true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password - Intra-Campus Lost and Found Portal</title>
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
<?php if($sent): ?>
<div class="alert ok"><?=icon('check-circle',16)?> If the email address is registered and approved, a password reset link has been sent. Check your inbox.</div>
<p class="center" style="margin-top:14px"><a href="index.php" class="btn-secondary" style="text-decoration:none">Back to Sign In</a></p>
<?php else: ?>
<p class="auth-desc">Enter your registered email address to receive a password reset link.</p>
<form method="POST" data-loading="Sending...">
<?=csrf_field()?>
<div class="form-group"><label>Email Address</label><input type="email" name="email" placeholder="you@bestlink.edu.ph" required></div>
<button class="btn-primary" type="submit">Send Reset Link</button>
<a href="index.php" class="btn-secondary" style="margin-top:10px;text-decoration:none">Back to Sign In</a>
</form>
<?php endif; ?>
</div></div>
<script src="assets/js/script.js"></script>
</body></html>
