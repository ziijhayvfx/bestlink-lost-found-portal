<?php
require_once __DIR__.'/config.php';
require_login();
$u=current_user();
if($u['role']!=='student'){
    die("Only student accounts can file claims. OSAS and admin accounts are for verification and management. <a href='dashboard.php'>Back to Browse</a>");
}
$item_id=(int)($_GET['item_id']??0);
$lost_id=(int)($_GET['lost_id']??0);
$stmt=$pdo->prepare("SELECT * FROM items WHERE id=? AND report_type='found' AND status='listed'");
$stmt->execute([$item_id]); $item=$stmt->fetch();
if(!$item) die("Item is not available for claiming.");
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $ac=trim($_POST['answer_contents']); $am=trim($_POST['answer_marking']);
    $proof=null;
    if(!empty($_FILES['proof_photo']['name'])){
        $ext=strtolower(pathinfo($_FILES['proof_photo']['name'],PATHINFO_EXTENSION));
        $maxb=(float)get_setting($pdo,'upload_max_mb',5)*1048576;
        if(in_array($ext,allowed_upload_exts($pdo)) && $_FILES['proof_photo']['size']<=$maxb && @getimagesize($_FILES['proof_photo']['tmp_name'])){
            $fn='uploads/'.uniqid('p_').'.'.$ext;
            move_uploaded_file($_FILES['proof_photo']['tmp_name'], __DIR__.'/'.$fn);
            $proof=$fn;
        }
    }
    $score=0;
    if($lost_id){
        $lost=$pdo->query("SELECT * FROM items WHERE id=".(int)$lost_id)->fetch();
        if($lost) $score=calculate_match($lost,$item,$pdo)['score'];
    }
    $code=gen_claim_code($pdo);
    $stmt=$pdo->prepare("INSERT INTO claims (claim_code, item_id, claimant_id, lost_report_id, answer_contents, answer_marking, proof_photo, match_score) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->execute([$code,$item_id,$u['id'],$lost_id?:null,$ac,$am,$proof,$score]);
    $pdo->prepare("UPDATE items SET status='claimed' WHERE id=?")->execute([$item_id]);
    audit($pdo,'claim_filed',"Claim $code filed for item #$item_id");
    foreach($pdo->query("SELECT id FROM users WHERE role IN ('osas','admin') AND status='approved'")->fetchAll() as $a){
        notify_user($pdo,$a['id'],"New Claim for Verification","{$u['full_name']} submitted claim $code for '{$item['title']}'.","admin/verify.php");
    }
    notify_user($pdo,$u['id'],"Claim Submitted","Your claim ticket is $code for '{$item['title']}'. Present this code at the OSAS office. Status: pending OSAS verification.","my_claims.php");
    header("Location: my_claims.php?ok=1"); exit;
}
$title='Claim Item';
require_once __DIR__.'/includes/header.php';
?>
<h2>Claim: <?=esc($item['title'])?></h2>
<p class="muted">Ownership verification is conducted by OSAS prior to release. Provide accurate identifying details.</p>
<div class="form-card">
<p><strong>Location:</strong> <?=esc($item['location'])?> &middot; <strong>Date:</strong> <?=esc($item['date_event'])?></p>
<?php if($item['photo']): ?><img src="<?=esc($item['photo'])?>" style="max-width:260px;border-radius:6px;margin:10px 0"><p></p><?php endif; ?>
<form method="POST" data-loading="Submitting claim..." enctype="multipart/form-data">
<?=csrf_field()?>
<div class="form-group"><label>Describe the contents of the item</label><textarea name="answer_contents" required rows="2" placeholder="e.g. Student ID, ATM cards, cash amount"></textarea></div>
<div class="form-group"><label>Describe identifying marks</label><textarea name="answer_marking" required rows="2" placeholder="e.g. Stitching condition, scratches, engravings"></textarea></div>
<div class="form-group"><label>Proof Photo (Optional)</label><input type="file" name="proof_photo" accept="image/*"><small class="muted">A photo of the same or a similar item helps OSAS confirm it is yours.</small></div>
<button class="btn-primary"><?=icon('shield-check',16)?> Submit Claim for Verification</button>
</form>
</div>
<?php require_once __DIR__.'/includes/footer.php'; ?>
