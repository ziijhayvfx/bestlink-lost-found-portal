<?php
require_once __DIR__.'/../config.php';
require_role(['osas','admin']);
$keys=[
  'match_category_weight'=>['label'=>'Category Weight (pts)','type'=>'number'],
  'match_keyword_weight'=>['label'=>'Keyword Weight (pts)','type'=>'number'],
  'match_location_weight'=>['label'=>'Location Weight (pts)','type'=>'number'],
  'match_date_weight'=>['label'=>'Date Weight (pts)','type'=>'number'],
  'match_threshold'=>['label'=>'Match Threshold (%)','type'=>'number'],
  'email_approval_subject'=>['label'=>'Email Subject (Approval)','type'=>'text'],
  'email_approval_body'=>['label'=>'Email Body (Approval) - use {name}, {email}','type'=>'textarea'],
  'mail_provider'=>['label'=>'Email Provider','type'=>'select','options'=>['auto'=>'Automatic (Resend > Brevo > Gmail > PHP mail)','resend'=>'Resend API','brevo'=>'Brevo API','gmail'=>'Gmail SMTP','phpmail'=>'PHP mail()']],
  'resend_api_key'=>['label'=>'Resend API Key (starts with re_)','type'=>'text'],
  'brevo_api_key'=>['label'=>'Brevo API Key (starts with xkeysib-)','type'=>'text'],
  'smtp_enabled'=>['label'=>'Gmail SMTP','type'=>'select','options'=>['0'=>'Off','1'=>'On']],
  'smtp_host'=>['label'=>'SMTP Host','type'=>'text'],
  'smtp_port'=>['label'=>'SMTP Port','type'=>'number'],
  'smtp_user'=>['label'=>'SMTP Username (Gmail address)','type'=>'text'],
  'smtp_pass'=>['label'=>'SMTP App Password (no spaces)','type'=>'text'],
  'smtp_from'=>['label'=>'SMTP From Address','type'=>'text'],
  'smtp_from_name'=>['label'=>'SMTP From Name','type'=>'text'],
  'upload_allowed_ext'=>['label'=>'Allowed Upload Extensions (comma-separated)','type'=>'text'],
  'upload_max_mb'=>['label'=>'Maximum Upload Size (MB)','type'=>'number'],
  'archive_days'=>['label'=>'Auto-Archive Found Items After (days unclaimed)','type'=>'number'],
  'per_page'=>['label'=>'Rows Per Page (Listings & Users)','type'=>'number'],
  'login_max_attempts'=>['label'=>'Login Attempts Before Lockout','type'=>'number'],
  'login_lockout_minutes'=>['label'=>'Login Lockout Duration (minutes)','type'=>'number'],
];
if(isset($_POST['test_email'])){
  verify_csrf();
  $to=trim($_POST['test_email']);
  $via=$to && filter_var($to,FILTER_VALIDATE_EMAIL) ? mailer_send($to,'Bestlink Lost & Found - Test Email',"This is a test email from the Bestlink Lost & Found Portal.\n\nIf you received this, email delivery is working correctly.\n\n- OSAS Office",$pdo) : false;
  header("Location: settings.php?test=".($via?$via:'0')); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST'){
  verify_csrf();
  foreach($keys as $k=>$info){
    if(isset($_POST[$k])){
      $v=trim($_POST[$k]);
      $st=$pdo->prepare("INSERT INTO settings (`key`,`value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`)");
      $st->execute([$k,$v]);
    }
  }
  header("Location: settings.php?ok=1"); exit;
}
require_once __DIR__.'/header.php';
$vals=[];
foreach($keys as $k=>$info) $vals[$k]=get_setting($pdo,$k,'');
?>
<h2>System Settings</h2>
<?php if(isset($_GET['ok'])) echo "<div class='alert ok'>".icon('check-circle',16)." Settings saved.</div>"; ?>
<?php if(isset($_GET['test'])) echo $_GET['test']!=='0' ? "<div class='alert ok'>".icon('check-circle',16)." Test email sent successfully via ".esc(ucfirst($_GET['test'])).".</div>" : "<div class='alert err'>".icon('x',16)." Test email failed. Check the email provider settings below.</div>"; ?>
<form method="POST" class="form-card" style="margin-bottom:16px">
<h3 style="margin-bottom:10px">Test Email Delivery</h3>
<?=csrf_field()?>
<div class="form-group"><label>Send test email to</label><input type="email" name="test_email" placeholder="you@gmail.com" required></div>
<button class="btn-secondary" name="test_send" value="1"><?=icon('check',16)?> Send Test Email</button>
</form>
<form method="POST" class="form-card">
<?=csrf_field()?>
<?php foreach($keys as $k=>$info): ?>
<div class="form-group"><label><?=esc($info['label'])?></label>
<?php if($info['type']=='textarea'): ?><textarea name="<?=esc($k)?>" rows="4"><?=esc($vals[$k])?></textarea>
<?php elseif($info['type']=='select'): ?><select name="<?=esc($k)?>"><?php foreach($info['options'] as $ov=>$ol): ?><option value="<?=esc($ov)?>" <?=($vals[$k]===(string)$ov)?'selected':''?>><?=esc($ol)?></option><?php endforeach; ?></select>
<?php elseif($info['type']=='number'): ?><input type="number" name="<?=esc($k)?>" value="<?=esc($vals[$k])?>">
<?php else: ?><input type="text" name="<?=esc($k)?>" value="<?=esc($vals[$k])?>"><?php endif; ?>
</div>
<?php endforeach; ?>
<button class="btn-primary"><?=icon('check',16)?> Save Settings</button>
</form>
<div class="form-card" style="margin-top:16px">
<h3 style="margin-bottom:10px">Database Backup</h3>
<p class="muted small" style="margin-bottom:10px">Download a complete .sql backup of the portal database.</p>
<form method="POST" action="backup.php"><?=csrf_field()?><button class="btn-secondary" type="submit"><?=icon('box',16)?> Download Backup</button></form>
</div>
<?php require_once __DIR__.'/footer.php'; ?>
