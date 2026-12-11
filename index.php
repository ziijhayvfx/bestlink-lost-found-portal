<?php
require_once __DIR__.'/config.php';
$login_error=''; $login_id='';
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  $login_id=trim($_POST['login_id'] ?? '');
  $password=$_POST['password'] ?? '';
  $stmt=$pdo->prepare("SELECT * FROM users WHERE student_id=? OR LOWER(email)=LOWER(?) LIMIT 1");
  $stmt->execute([$login_id,$login_id]);
  $user=$stmt->fetch();
  if($user && !empty($user['locked_until']) && strtotime($user['locked_until'])>time()){
    $login_error='Too many failed login attempts. Try again after '.date('h:i A',strtotime($user['locked_until'])).'.';
  } elseif(!$user || !password_verify($password,$user['password_hash'])){
    if($user){
      $maxAttempts=max(1,(int)get_setting($pdo,'login_max_attempts',5));
      $lockMins=max(1,(int)get_setting($pdo,'login_lockout_minutes',15));
      $fails=((int)($user['failed_attempts']??0))+1;
      try{
        if($fails>=$maxAttempts){
          $pdo->prepare("UPDATE users SET failed_attempts=?, locked_until=DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id=?")->execute([$fails,$lockMins,$user['id']]);
          audit($pdo,'login_locked',"User #{$user['id']} locked after $fails failed login attempts");
          $login_error='Too many failed login attempts. Your account is locked for '.$lockMins.' minutes.';
        } else {
          $pdo->prepare("UPDATE users SET failed_attempts=? WHERE id=?")->execute([$fails,$user['id']]);
          $login_error='Invalid credentials. Check your Student ID / email and password, then try again.';
        }
      }catch(Throwable $e){
        $login_error='Invalid credentials. Check your Student ID / email and password, then try again.';
      }
    } else {
      $login_error='Invalid credentials. Check your Student ID / email and password, then try again.';
    }
  } elseif($user['status']==='pending'){
    $login_error='Your account is still waiting for OSAS/Admin approval. Check your email.';
  } elseif($user['status']==='rejected'){
    $login_error='Your account was rejected. Contact OSAS.';
  } else {
    try{ $pdo->prepare("UPDATE users SET failed_attempts=0, locked_until=NULL WHERE id=?")->execute([$user['id']]); }catch(Throwable $e){}
    unset($user['password_hash']);
    session_regenerate_id(true);
    $_SESSION['user']=$user;
    if(!empty($_POST['remember'])) remember_user($pdo,$user['id']);
    audit($pdo,'login',"User #{$user['id']} logged in");
    if($user['role']==='student') header("Location: dashboard.php");
    else header("Location: admin/index.php");
    exit;
  }
}
if($_SERVER['REQUEST_METHOD']!=='POST' && ($me=try_remember_login($pdo))){
  if($me['role']==='student') header("Location: dashboard.php");
  else header("Location: admin/index.php");
  exit;
}
$programs=$pdo->query("SELECT * FROM programs WHERE is_active=1 ORDER BY FIELD(level,'shs','college'), code")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Intra-Campus Lost and Found Portal - Bestlink College of the Philippines</title>
<link rel="icon" type="image/png" href="assets/bestlink/logo.png">
<link rel="stylesheet" href="assets/css/style.css">
<script>try{var t=localStorage.getItem('bl-theme');if(!t){t=window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';}document.documentElement.setAttribute('data-theme',t);}catch(e){}</script>
</head>
<body class="login-page auth-bg">
<div class="splash" id="splash">
  <img src="assets/bestlink/logo.png" class="splash-logo" alt="Bestlink College of the Philippines">
  <div class="splash-title">Bestlink College of the Philippines</div>
  <div class="splash-sub">Intra-Campus Lost and Found Portal</div>
  <div class="splash-bar"><span></span></div>
</div>
<button type="button" class="theme-toggle theme-toggle-floating" onclick="toggleTheme()" aria-label="Toggle light and dark mode"><span class="icon-sun" style="display:none"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg></span><span class="icon-moon"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg></span></button>
<div class="auth-wrap">
  <div class="auth-card">
    <img src="assets/bestlink/logo.png" class="auth-logo" alt="Bestlink College of the Philippines">
    <div class="auth-kicker">Intra-Campus</div>
    <h1 class="auth-title">Lost and Found Portal</h1>
    <div class="auth-access" id="accessLabel">Student Access</div>
    <div class="auth-rule"></div>
    <?php if($login_error): ?>
    <div class="alert err" style="margin-bottom:12px"><?=esc($login_error)?></div>
    <?php endif; ?>
    <p class="auth-desc">Log in to report, search, or manage lost and found items.</p>
    <div class="auth-tabs" id="authTabs">
      <button type="button" class="auth-tab on" id="tabStudent" onclick="switchTab('student')"><?=icon('cap',16)?> Student Login</button>
      <button type="button" class="auth-tab" id="tabAdmin" onclick="switchTab('admin')"><?=icon('users',16)?> Admin Log In</button>
    </div>
    <form id="loginForm" action="index.php" method="POST" data-loading="Signing in...">
      <?=csrf_field()?>
      <div class="form-group"><label id="loginIdLabel">Student ID</label>
        <div class="input-icon"><span class="ii"><?=icon('users',17)?></span><input type="text" name="login_id" id="loginIdField" placeholder="e.g. 202112345" value="<?=esc($login_id)?>" required></div>
      </div>
      <div class="form-group"><label>Password</label>
        <div class="input-icon"><span class="ii"><?=icon('key',17)?></span><input type="password" name="password" id="pwField" placeholder="Password" required><button type="button" class="eye" onclick="togglePw()" aria-label="Show password"><?=icon('eye',17)?></button></div>
      </div>
      <div class="auth-row">
        <label class="remember"><input type="checkbox" name="remember" value="1"> Remember me</label>
        <a href="forgot.php" class="forgot">Forgot your password?</a>
      </div>
      <button class="btn-primary auth-login" type="submit">Log In <span class="arr">&rarr;</span></button>
      <div class="auth-or" id="authOr"><span>or</span></div>
      <div id="registerLink">
        <p class="center muted small" style="margin:0 0 8px">No account yet?</p>
        <button type="button" class="btn-secondary" onclick="toggleForms()">Create Student Account</button>
      </div>
    </form>
    <form id="registerForm" action="process_register.php" method="POST" class="hidden" data-loading="Submitting registration...">
      <?=csrf_field()?>
      <div class="form-group"><label>Full Name</label><input type="text" name="full_name" placeholder="Juan D. Cruz" required></div>
      <div class="form-group"><label>Student ID Number</label><input type="text" name="student_id" placeholder="2022-01234" required></div>
      <div class="form-group"><label>Program / Strand</label><select name="program_id" required>
        <option value="">Select your program / strand</option>
        <?php $lv=''; foreach($programs as $p){ if($p['level']!==$lv){ if($lv) echo '</optgroup>'; echo '<optgroup label="'.($p['level']=='shs'?'Senior High Strands':'College Programs').'">'; $lv=$p['level']; } echo '<option value="'.$p['id'].'">'.esc($p['code']).'</option>'; } if($lv) echo '</optgroup>'; ?>
      </select></div>
      <div class="form-group"><label>Email Address</label><input type="email" name="email" placeholder="you@bestlink.edu.ph" required></div>
      <div class="form-group"><label>Password</label><input type="password" name="password" required></div>
      <button class="btn-primary" type="submit">Submit for Verification</button>
      <button type="button" class="btn-secondary" onclick="toggleForms()" style="margin-top:10px">Back to Sign In</button>
    </form>
    <div class="auth-note" id="authNote"><?=icon('shield-check',18)?><span>Your account keeps the campus community safe and ensures trusted reporting. Always use your official Bestlink student account.</span></div>
    <div class="auth-badges"><?=icon('shield-check',14)?> SECURE &nbsp;|&nbsp; AUTHENTICATED &nbsp;|&nbsp; FOR A BETTER CAMPUS</div>
  </div>
</div>
<script src="assets/js/script.js"></script>
<script>
function switchTab(which){
  var s=document.getElementById('tabStudent'), a=document.getElementById('tabAdmin');
  var label=document.getElementById('accessLabel'), note=document.getElementById('authNote'), reg=document.getElementById('registerLink'), orD=document.getElementById('authOr');
  document.getElementById('loginForm').classList.remove('hidden');
  document.getElementById('registerForm').classList.add('hidden');
  var tabs=document.getElementById('authTabs');
  if(tabs) tabs.classList.remove('hidden');
  var idLabel=document.getElementById('loginIdLabel'), idField=document.getElementById('loginIdField');
  if(which==='admin'){
    a.classList.add('on'); s.classList.remove('on');
    label.textContent='Admin Access';
    note.querySelector('span').textContent='Restricted area. Authorized OSAS and administrator personnel only. All actions are logged.';
    reg.style.display='none';
    orD.style.display='none';
    if(idLabel) idLabel.textContent='Username';
    if(idField) idField.placeholder='Enter your username';
  } else {
    s.classList.add('on'); a.classList.remove('on');
    label.textContent='Student Access';
    note.querySelector('span').textContent='Your account keeps the campus community safe and ensures trusted reporting. Always use your official Bestlink student account.';
    reg.style.display='';
    orD.style.display='';
    if(idLabel) idLabel.textContent='Student ID';
    if(idField) idField.placeholder='e.g. 202112345';
  }
}
function togglePw(){
  var f=document.getElementById('pwField');
  f.type = f.type==='password' ? 'text' : 'password';
}
</script>
</body></html>
