<?php
$lq=trim($_GET['q']??'');
$lcat=$_GET['category']??'';
$lsort=in_array($_GET['sort']??'', ['title','newest']) ? $_GET['sort'] : 'title';
$lwhere=["i.status<>'returned'"]; $largs=[];
if($lq){ $lwhere[]="(i.title LIKE ? OR i.description LIKE ? OR i.location LIKE ? OR u.full_name LIKE ?)"; $largs=array_merge($largs,["%$lq%","%$lq%","%$lq%","%$lq%"]); }
if($lcat){ $lwhere[]="i.category=?"; $largs[]=$lcat; }
$lsql="SELECT i.*, u.full_name FROM items i JOIN users u ON u.id=i.reported_by";
if($lwhere) $lsql.=" WHERE ".implode(" AND ",$lwhere);
$perPage=max(1,(int)get_setting($pdo,'per_page',10));
$lpage=max(1,(int)($_GET['page']??1));
$cnt=$pdo->prepare("SELECT COUNT(*) c FROM items i JOIN users u ON u.id=i.reported_by".($lwhere?" WHERE ".implode(" AND ",$lwhere):""));
$cnt->execute($largs); $ltotal=(int)$cnt->fetch()['c'];
$lpages=max(1,(int)ceil($ltotal/$perPage)); $lpage=min($lpage,$lpages);
$loffset=($lpage-1)*$perPage;
$lsql.=" ORDER BY ".($lsort=='newest'?"i.created_at DESC":"i.title ASC")." LIMIT $perPage OFFSET $loffset";
$lst=$pdo->prepare($lsql); $lst->execute($largs); $arows=$lst->fetchAll();
$lcats=get_categories($pdo);
?>
<p class="muted">Active reports. Returned items are removed from this list but remain recorded in Reports.</p>
<form method="GET" class="filters">
<input type="hidden" name="tab" value="all">
<select name="category"><option value="">All Categories</option><?php foreach($lcats as $c): ?><option value="<?=esc($c['name'])?>" <?= $lcat==$c['name']?'selected':''?>><?=esc($c['name'])?></option><?php endforeach; ?></select>
<input type="text" name="q" placeholder="Search title, location, or reporter" value="<?=esc($lq)?>">
<select name="sort" aria-label="Sort listings"><option value="title" <?=($lsort=='title')?'selected':''?>>Title A-Z</option><option value="newest" <?=($lsort=='newest')?'selected':''?>>Newest First</option></select>
<button class="btn-secondary small"><?=icon('search',15)?> Filter</button>
<?php if($lq||$lcat): ?><a class="btn-secondary small" href="listings.php?tab=all">Clear</a><?php endif; ?>
</form>
<div class="table-wrap"><table class="tbl"><tr><th>Title</th><th>Photo</th><th>Type</th><th>Category</th><th>Location</th><th>Status</th><th>Reported By</th><th>Pickup Code</th><th>Action</th></tr>
<?php foreach($arows as $r): ?><tr><td><?=esc($r['title'])?></td><td><?php if($r['photo']): ?><img src="../<?=esc($r['photo'])?>" style="width:56px;height:56px;object-fit:cover;border-radius:6px" alt=""><?php else: ?>—<?php endif; ?></td><td><?=esc(lookup_label($pdo,'report_types',$r['report_type']))?></td><td><?=esc($r['category'])?></td><td><?=esc($r['location'])?></td><td><?=esc(lookup_label($pdo,'item_statuses',$r['status']))?></td><td><?=esc($r['full_name'])?></td><td><?=($r['status']=='at_office' && !empty($r['pickup_code'])) ? esc($r['pickup_code']) : '—'?></td>
<td><div style="display:flex;gap:6px;flex-wrap:wrap">
<a class="btn-secondary small" href="../item.php?id=<?=$r['id']?>"><?=icon('eye',13)?> View</a>
<a class="btn-secondary small" href="../edit_item.php?id=<?=$r['id']?>"><?=icon('edit',13)?> Edit</a>
<?php if($r['report_type']=='lost' && $r['status']=='listed'): ?>
<form method="POST" action="mark_found.php" style="display:inline" onsubmit="return confirm('Mark this lost item as found and now at the OSAS office?')"><?=csrf_field()?><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn-ok small" type="submit"><?=icon('check',13)?> At Office</button></form>
<?php endif; ?>
<?php if($r['status']=='at_office'): ?>
<form method="POST" action="mark_returned.php" style="display:inline" onsubmit="return confirm('Mark this item as picked up / returned?')"><?=csrf_field()?><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn-ok small" type="submit"><?=icon('check',13)?> Returned</button></form>
<?php endif; ?>
<form method="POST" action="delete_item.php" style="display:inline" onsubmit="return confirm('Delete this item permanently? This cannot be undone.')"><?=csrf_field()?><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn-no small" type="submit"><?=icon('trash',13)?> Delete</button></form>
</div></td></tr><?php endforeach; if(!count($arows)) echo "<tr><td colspan='9' class='muted'>No records found.</td></tr>"; ?></table></div>
<?php if($ltotal): ?><p class="muted small" style="margin-top:10px">Showing <?=($loffset+1)?>–<?=min($loffset+$perPage,$ltotal)?> of <?=$ltotal?> reports.</p><?=blf_pagination($ltotal,$lpage,$perPage,'listings.php',['tab'=>'all','q'=>$lq,'category'=>$lcat,'sort'=>$lsort])?><?php endif; ?>
