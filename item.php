<?php
require_once __DIR__.'/config.php';
require_login();
$u=current_user();
$id=(int)($_GET['id']??0);
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add_comment'])){
    verify_csrf();
    $text=trim($_POST['comment']??'');
    $parent=(int)($_POST['parent_id']??0);
    if($parent>0){
        $pv=$pdo->prepare("SELECT user_id FROM item_comments WHERE id=? AND item_id=?"); $pv->execute([$parent,$id]);
        if(!$pv->fetch()) $parent=0;
    }
    if($text!==''){
        $stmt=$pdo->prepare("INSERT INTO item_comments (item_id,user_id,parent_id,comment) VALUES (?,?,?,?)");
        $stmt->execute([$id,$u['id'],$parent?:null,mb_substr($text,0,1000)]);
        $it0=$pdo->query("SELECT reported_by, title FROM items WHERE id=$id")->fetch();
        if($it0 && (int)$it0['reported_by']!==$u['id']) notify_user($pdo,$it0['reported_by'],"New Comment","{$u['full_name']} commented on your report '{$it0['title']}'.","item.php?id=$id");
        if($parent>0){
            $pa=$pdo->prepare("SELECT user_id FROM item_comments WHERE id=?"); $pa->execute([$parent]); $par=$pa->fetch();
            if($par && (int)$par['user_id']!==$u['id'] && (!$it0 || (int)$par['user_id']!==(int)$it0['reported_by'])) notify_user($pdo,$par['user_id'],"Reply to Your Comment","{$u['full_name']} replied to your comment on '{$it0['title']}'.","item.php?id=$id");
        }
        audit($pdo,'comment_added',"Comment on item #$id");
    }
    header("Location: item.php?id=$id"); exit;
}
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['delete_comment'])){
    verify_csrf();
    $cid=(int)$_POST['delete_comment'];
    $c=$pdo->prepare("SELECT * FROM item_comments WHERE id=? AND item_id=?"); $c->execute([$cid,$id]); $c=$c->fetch();
    if($c && ((int)$c['user_id']===$u['id'] || in_array($u['role'],['osas','admin']))){
        $pdo->prepare("DELETE FROM item_comments WHERE id=?")->execute([$cid]);
        audit($pdo,'comment_deleted',"Comment #$cid on item #$id deleted");
    }
    header("Location: item.php?id=$id"); exit;
}
function blf_comment_row($cm,$u,$pdo,$depth=0,$parentName=null){
    $style=$depth>0?"margin-left:".(min($depth,4)*24)."px;border-left:2px solid var(--border);padding-left:12px":"";
    echo '<div class="list-row" style="align-items:flex-start;'.$style.'"><div><strong>'.esc($cm['full_name']).'</strong> <small class="muted">'.esc(lookup_label($pdo,'roles',$cm['role'])).' &middot; '.esc($cm['created_at']).'</small>';
    if($parentName) echo '<div><small class="muted">Replied to <strong>'.esc($parentName).'</strong></small></div>';
    echo '<p style="margin:4px 0 0;overflow-wrap:anywhere">'.nl2br(esc($cm['comment'])).'</p>';
    echo '<button class="btn-secondary small" type="button" style="margin-top:8px" onclick="toggleReply('.$cm['id'].')">'.icon('comment',13).' Reply</button>';
    echo '<form method="POST" id="rf-'.$cm['id'].'" style="display:none;margin-top:8px" data-loading="Posting reply...">'.csrf_field().'<input type="hidden" name="parent_id" value="'.$cm['id'].'"><div class="form-group"><textarea name="comment" required rows="2" maxlength="1000" placeholder="Write a reply..."></textarea></div><button class="btn-primary small" type="submit" name="add_comment">'.icon('comment',14).' Post Reply</button></form>';
    echo '</div>';
    if((int)$cm['user_id']===$u['id'] || in_array($u['role'],['osas','admin'])){
        echo '<form method="POST" style="display:inline" onsubmit="return confirm(\'Delete this comment?\')">'.csrf_field().'<button class="btn-no small" type="submit" name="delete_comment" value="'.$cm['id'].'">'.icon('trash',13).'</button></form>';
    }
    echo '</div>';
}
function blf_render_thread($list,$children,$byId,$u,$pdo,$depth){
    foreach($list as $cm){
        $pn=null;
        if(!empty($cm['parent_id']) && isset($byId[(int)$cm['parent_id']])) $pn=$byId[(int)$cm['parent_id']]['full_name'];
        blf_comment_row($cm,$u,$pdo,$depth,$pn);
        if(!empty($children[$cm['id']])) blf_render_thread($children[$cm['id']],$children,$byId,$u,$pdo,$depth+1);
    }
}
$title='Item Details'; require_once __DIR__.'/includes/header.php';
$stmt=$pdo->prepare("SELECT i.*, u.full_name FROM items i JOIN users u ON u.id=i.reported_by WHERE i.id=?");
$stmt->execute([$id]); $it=$stmt->fetch();
if(!$it) die("Record not found.");
$cstmt=$pdo->prepare("SELECT c.*, u.full_name, u.role FROM item_comments c JOIN users u ON u.id=c.user_id WHERE c.item_id=? ORDER BY c.created_at ASC");
$cstmt->execute([$id]); $comments=$cstmt->fetchAll();
?>
<?php if(isset($_GET['edited'])): ?><div class="alert ok"><?=icon('check-circle',16)?> <?= ((int)$it['reported_by']===$u['id'] && $it['status']=='pending') ? 'Report updated and sent back to OSAS for approval.' : 'Report updated.' ?></div><?php endif; ?>
<h2><?=esc($it['title'])?></h2>
<div class="form-card">
<p><span class="badge <?=esc($it['report_type'])?>"><?=esc(lookup_label($pdo,'report_types',$it['report_type']))?></span> <span class="badge"><?=esc(lookup_label($pdo,'item_statuses',$it['status']))?></span></p>
<?php if($it['status']=='at_office'): ?><div class="alert ok"><?=icon('check-circle',16)?> <strong>Please claim at the office.</strong> This item is now with OSAS. Present a valid ID when claiming.</div><?php endif; ?>
<?php if($it['status']=='at_office' && !empty($it['pickup_code']) && ((int)$it['reported_by']===$u['id'] || in_array($u['role'],['osas','admin']))): ?>
<div style="display:flex;gap:14px;align-items:center;flex-wrap:wrap;margin:12px 0;padding:12px;border:1px dashed var(--border);border-radius:8px">
<img src="qr.php?code=<?=urlencode($it['pickup_code'])?>" width="110" height="110" alt="Pickup QR" style="border:1px solid var(--border);border-radius:8px">
<div><small class="muted">Pickup Code</small><div style="font-size:1.4rem;font-weight:bold;letter-spacing:.08em"><?=esc($it['pickup_code'])?></div><small class="muted">Present this code at the OSAS office to claim your item. Only you and OSAS can see it.</small><div style="margin-top:8px"><button type="button" class="btn-secondary small" onclick="openPickupModal('<?=esc($it['pickup_code'])?>','<?=esc(addslashes($it['title']))?>')"><?=icon('eye',13)?> View Larger</button></div></div>
</div>
<?php endif; ?>
<?php if($it['photo']): ?><img src="<?=esc($it['photo'])?>" style="max-width:320px;border-radius:6px;margin:12px 0"><?php endif; ?>
<p><strong>Category:</strong> <?=esc($it['category'])?></p>
<p><strong>Location:</strong> <?=esc($it['location'])?></p>
<p><strong>Date:</strong> <?=esc($it['date_event'])?></p>
<p><strong>Description:</strong><br><?=nl2br(esc($it['description']))?></p>
<?php if($it['report_type']=='found' && $it['status']=='listed' && $u['role']=='student'): ?>
<p style="margin-top:14px"><a class="btn-primary small" href="claim.php?item_id=<?=$it['id']?>"><?=icon('shield-check',15)?> Claim This Item</a></p>
<?php endif; ?>
<?php if((int)$it['reported_by']===$u['id'] && in_array($it['status'],['pending','listed'])): ?>
<p style="margin-top:14px"><a class="btn-secondary small" href="edit_item.php?id=<?=$it['id']?>"><?=icon('edit',13)?> Edit My Report</a></p>
<?php endif; ?>
<?php if(in_array($u['role'],['osas','admin'])): ?>
<div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:16px;border-top:1px solid var(--border);padding-top:14px">
<a class="btn-secondary small" href="edit_item.php?id=<?=$it['id']?>"><?=icon('edit',13)?> Edit Report</a>
<?php if($it['report_type']=='lost' && $it['status']=='listed'): ?>
<form method="POST" action="admin/mark_found.php" style="display:inline" onsubmit="return confirm('Mark this lost item as found and now at the OSAS office?')"><?=csrf_field()?><input type="hidden" name="id" value="<?=$it['id']?>"><input type="hidden" name="return" value="item"><button class="btn-ok small" type="submit"><?=icon('check',13)?> Mark as Found - At Office</button></form>
<?php endif; ?>
<?php if($it['status']=='at_office'): ?>
<form method="POST" action="admin/mark_returned.php" style="display:inline" onsubmit="return confirm('Mark this item as picked up / returned?')"><?=csrf_field()?><input type="hidden" name="id" value="<?=$it['id']?>"><input type="hidden" name="return" value="item"><button class="btn-ok small" type="submit"><?=icon('check',13)?> Mark as Returned</button></form>
<?php endif; ?>
<form method="POST" action="admin/delete_item.php" style="display:inline" onsubmit="return confirm('Delete this item permanently? This cannot be undone.')"><?=csrf_field()?><input type="hidden" name="id" value="<?=$it['id']?>"><button class="btn-no small" type="submit"><?=icon('trash',13)?> Delete Item</button></form>
</div>
<?php endif; ?>
</div>
<div class="form-card" style="margin-top:16px">
<h3 style="margin-top:0"><?=icon('comment',17)?> Comments</h3>
<?php
$parents=[]; $children=[]; $byId=[];
foreach($comments as $cm){ $byId[(int)$cm['id']]=$cm; if(empty($cm['parent_id'])) $parents[]=$cm; else $children[(int)$cm['parent_id']][]=$cm; }
blf_render_thread($parents,$children,$byId,$u,$pdo,0);
if(!count($comments)) echo "<p class='muted'>No comments yet. Be the first to share information about this item.</p>";
?>
<script>
function toggleReply(id){ var f=document.getElementById('rf-'+id); if(f) f.style.display=(f.style.display==='none')?'block':'none'; }
</script>
<form method="POST" style="margin-top:12px" data-loading="Posting comment...">
<?=csrf_field()?>
<div class="form-group"><label>Add a comment</label><textarea name="comment" required rows="2" maxlength="1000" placeholder="e.g. I saw this near the Library, or I think this is mine."></textarea></div>
<button class="btn-primary small" type="submit" name="add_comment"><?=icon('comment',14)?> Post Comment</button>
</form>
</div>
<?php require_once __DIR__.'/includes/pickup_dialog.php'; ?>
<?php require_once __DIR__.'/includes/footer.php'; ?>
