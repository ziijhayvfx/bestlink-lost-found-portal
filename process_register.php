<?php
require_once __DIR__.'/config.php';
verify_csrf();
if($_SERVER['REQUEST_METHOD']!=='POST'){ header("Location: index.php"); exit; }
$student_id = trim($_POST['student_id'] ?? '');
$full_name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$program_id = (int)($_POST['program_id'] ?? 0);
$password = $_POST['password'] ?? '';
if(!$student_id || !$email || !$password || !$full_name || !$program_id){
    die("All required fields must be filled. <a href='index.php'>Back</a>");
}
$chk=$pdo->prepare("SELECT id FROM programs WHERE id=? AND is_active=1");
$chk->execute([$program_id]);
if(!$chk->fetch()){
    die("Please select a valid program. <a href='index.php'>Back</a>");
}
if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
    die("Invalid email address. <a href='index.php'>Back</a>");
}
$stmt = $pdo->prepare("SELECT id FROM users WHERE student_id=? OR email=?");
$stmt->execute([$student_id,$email]);
if($stmt->fetch()){
    die("Student ID or Email already registered. <a href='index.php'>Back</a>");
}
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("INSERT INTO users (student_id, full_name, email, password_hash, program_id, role, status) VALUES (?,?,?,?,?,'student','pending')");
$stmt->execute([$student_id,$full_name,$email,$hash,$program_id]);
$admins = $pdo->query("SELECT id FROM users WHERE role IN ('osas','admin') AND status='approved'")->fetchAll();
foreach($admins as $a){
    notify_user($pdo,$a['id'],"New Student Registration","$full_name ($student_id) is pending approval.","admin/users.php");
}
?>
<!DOCTYPE html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Registration Submitted</title><link rel="icon" href="assets/bestlink/logo.png"><link rel="stylesheet" href="assets/css/style.css">
<script>try{var t=localStorage.getItem('bl-theme');if(!t){t=window.matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';}document.documentElement.setAttribute('data-theme',t);}catch(e){}</script>
</head>
<body class="login-page auth-bg">
<div class="auth-wrap"><div class="auth-card">
<img src="assets/bestlink/logo.png" class="auth-logo" alt="Bestlink">
<div class="auth-kicker">Intra-Campus</div>
<h1 class="auth-title">Lost and Found Portal</h1>
<div class="auth-rule"></div>
<div class="alert ok" style="text-align:left"><?=icon('check-circle',16)?> Registration submitted successfully.</div>
<p class="muted" style="margin:14px 0;font-size:.88rem">Thank you, <strong><?=esc($full_name)?></strong>. Your account is pending verification by the Office of Security and Services.<br>You will receive an email at <strong><?=esc($email)?></strong> upon approval.</p>
<a href="index.php" class="btn-primary" style="text-decoration:none">Return to Sign In</a>
</div></div>
<script src="assets/js/script.js"></script></body></html>
