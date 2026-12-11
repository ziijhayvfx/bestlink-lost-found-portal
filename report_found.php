<?php
require_once __DIR__.'/config.php';
require_login();
$u=current_user();
if($_SERVER['REQUEST_METHOD']==='POST'){
    verify_csrf();
    $title2=trim($_POST['title']); $cat=$_POST['category']; $desc=trim($_POST['description']);
    $loc=trim($_POST['location']); $date=$_POST['date_event'];
    $photo=null;
    if(!empty($_FILES['photo']['name'])){
        $ext=strtolower(pathinfo($_FILES['photo']['name'],PATHINFO_EXTENSION));
        $maxb=(float)get_setting($pdo,'upload_max_mb',5)*1048576;
        if(in_array($ext,allowed_upload_exts($pdo)) && $_FILES['photo']['size']<=$maxb && @getimagesize($_FILES['photo']['tmp_name'])){
            $fn='uploads/'.uniqid('f_').'.'.$ext;
            move_uploaded_file($_FILES['photo']['tmp_name'], __DIR__.'/'.$fn);
            $photo=$fn;
        }
    }
    $stmt=$pdo->prepare("INSERT INTO items (report_type,title,category,description,location,date_event,photo,status,reported_by) VALUES ('found',?,?,?,?,?,?,'pending',?)");
    $stmt->execute([$title2,$cat,$desc,$loc,$date,$photo,$u['id']]);
    $itemId=$pdo->lastInsertId();
    $st=$pdo->prepare("SELECT * FROM items WHERE id=?");
    $st->execute([$itemId]);
    $item=$st->fetch();
    $ml=find_matches_for_found($pdo,$item,5);
    foreach($ml as $m){
        notify_user($pdo,$m['reported_by'],"Potential Match Identified","Your lost item '{$m['title']}' matches found item '{$item['title']}' ({$m['_match']['score']}%).","dashboard.php");
    }
    foreach($pdo->query("SELECT id FROM users WHERE role IN ('osas','admin') AND status='approved'")->fetchAll() as $a){
        notify_user($pdo,$a['id'],"New Found Report","$title2 requires review.","admin/listings.php?tab=pending");
    }
    header("Location: my_reports.php?ok=1"); exit;
}
$title='Report Found Item'; $active='found';
require_once __DIR__.'/includes/header.php';
?>
<h2>Report Found Item</h2><p class="muted">Submit the item for OSAS custody. Provide complete details and a photograph.</p>
<?php include __DIR__.'/includes/form_report_found.php'; ?>
<?php require_once __DIR__.'/includes/footer.php'; ?>
