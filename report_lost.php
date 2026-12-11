<?php
require_once __DIR__.'/config.php';
require_login();
$u=current_user();
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $t=trim($_POST['title']); $cat=$_POST['category']; $desc=trim($_POST['description']);
    $loc=trim($_POST['location']); $date=$_POST['date_event'];
    $photo=null;
    if(!empty($_FILES['photo']['name'])){
        $ext=strtolower(pathinfo($_FILES['photo']['name'],PATHINFO_EXTENSION));
        $maxb=(float)get_setting($pdo,'upload_max_mb',5)*1048576;
        if(in_array($ext,allowed_upload_exts($pdo)) && $_FILES['photo']['size']<=$maxb && @getimagesize($_FILES['photo']['tmp_name'])){
            $fn='uploads/'.uniqid('l_').'.'.$ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__.'/'.$fn);
            $photo=$fn;
        }
    }
    $stmt=$pdo->prepare("INSERT INTO items (report_type,title,category,description,location,date_event,photo,status,reported_by) VALUES ('lost',?,?,?,?,?,?,'pending',?)");
    $stmt->execute([$t,$cat,$desc,$loc,$date,$photo,$u['id']]);
    $lid=$pdo->lastInsertId();
    $st=$pdo->prepare("SELECT * FROM items WHERE id=?");
    $st->execute([$lid]);
    $lost=$st->fetch();
    $matches=find_matches_for_lost($pdo,$lost,5);
    foreach($matches as $m){
        notify_user($pdo,$u['id'],"Potential Match: {$m['title']}","A {$m['_match']['score']}% match was found for your lost item '{$t}'.","dashboard.php");
    }
    foreach($pdo->query("SELECT id FROM users WHERE role IN ('osas','admin') AND status='approved'")->fetchAll() as $a){
        notify_user($pdo,$a['id'],"New Lost Report","$t requires review.","admin/listings.php?tab=pending");
    }
    header("Location: my_reports.php?ok=1"); exit;
}
$title='Report Lost Item'; $active='lost';
require_once __DIR__.'/includes/header.php';
?>
<h2>Report Lost Item</h2><p class="muted">File a Missing Item Report. The system will automatically search for potential matches.</p>
<?php include __DIR__.'/includes/form_report_lost.php'; ?>
<?php require_once __DIR__.'/includes/footer.php'; ?>
