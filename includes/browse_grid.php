<div class="cards">
<?php foreach($browseItems as $it): $cicon=$browseIconMap[$it['category']]??'box'; ?>
<div class="card">
  <div class="card-illu"><?=icon($cicon,26)?></div>
  <div class="card-body">
  <div><span class="badge <?=esc($it['report_type'])?>"><?=esc(lookup_label($pdo,'report_types',$it['report_type']))?></span><?php if($it['status']=='at_office'): ?> <span class="badge warn"><?=esc(lookup_label($pdo,'item_statuses','at_office'))?></span><?php endif; ?></div>
  <strong><?=esc($it['title'])?></strong>
  <small><?=icon('pin',13)?> <?=esc($it['location'])?></small>
  <small><?=icon('calendar',13)?> <?=esc($it['date_event'])?> &middot; <?=esc($it['category'])?></small>
  <?php if($it['photo']): ?><img src="<?=esc($browsePrefix.$it['photo'])?>" class="thumb"><?php endif; ?>
  <div style="margin-top:auto;padding-top:8px">
  <?php if($browseOsas): ?>
    <div style="display:flex;gap:6px;flex-wrap:wrap">
    <a class="btn-secondary small" href="<?=esc($browsePrefix)?>item.php?id=<?=$it['id']?>"><?=icon('eye',13)?> View</a>
    <?php if($it['report_type']=='lost' && $it['status']=='listed'): ?>
    <form method="POST" action="mark_found.php" style="display:inline" onsubmit="return confirm('Mark this lost item as found and now at the OSAS office?')"><?=csrf_field()?><input type="hidden" name="id" value="<?=$it['id']?>"><button class="btn-ok small" type="submit"><?=icon('check',13)?> At Office</button></form>
    <?php endif; ?>
    <?php if($it['status']=='at_office'): ?>
    <form method="POST" action="mark_returned.php" style="display:inline" onsubmit="return confirm('Mark this item as picked up / returned?')"><?=csrf_field()?><input type="hidden" name="id" value="<?=$it['id']?>"><button class="btn-ok small" type="submit"><?=icon('check',13)?> Returned</button></form>
    <?php endif; ?>
    <form method="POST" action="delete_item.php" style="display:inline" onsubmit="return confirm('Delete this item permanently? This cannot be undone.')"><?=csrf_field()?><input type="hidden" name="id" value="<?=$it['id']?>"><button class="btn-no small" type="submit"><?=icon('trash',13)?> Delete</button></form>
    </div>
  <?php elseif($it['report_type']=='found'): ?>
    <?php if($u['role']=='student'): ?><a class="btn-secondary small" href="claim.php?item_id=<?=$it['id']?>">Claim This Item</a><?php endif; ?>
  <?php else: ?>
    <a class="btn-secondary small" href="item.php?id=<?=$it['id']?>">View Details</a>
  <?php endif; ?>
  </div>
  </div>
</div>
<?php endforeach; if(!count($browseItems)) echo "<p class='muted'>No records found.</p>"; ?>
</div>
