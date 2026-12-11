<div class="modal-overlay hidden" id="annModal" onclick="if(event.target===this)closeAnnModal()">
<div class="modal-box">
<button type="button" class="modal-close" onclick="closeAnnModal()" aria-label="Close"><?=icon('x',18)?></button>
<img id="annModalImg" class="announce-img" alt="" style="display:none">
<h3 id="annModalTitle" style="margin:0 0 6px"></h3>
<p class="muted small" id="annModalDate" style="margin:0 0 12px"></p>
<div id="annModalBody" style="white-space:pre-line;font-size:.92rem;overflow-wrap:anywhere"></div>
</div>
</div>
<script>
var ANN_DATA=<?=json_encode($annModalData??[], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP)?>;
function openAnnModal(id){
  var d=ANN_DATA[id]; if(!d) return;
  var img=document.getElementById('annModalImg');
  if(d.image){ img.src=d.image; img.style.display='block'; } else { img.style.display='none'; }
  document.getElementById('annModalTitle').textContent=d.title;
  document.getElementById('annModalDate').textContent=d.date;
  document.getElementById('annModalBody').textContent=d.body;
  document.getElementById('annModal').classList.remove('hidden');
  document.body.style.overflow='hidden';
}
function closeAnnModal(){
  document.getElementById('annModal').classList.add('hidden');
  document.body.style.overflow='';
}
document.addEventListener('keydown',function(e){ if(e.key==='Escape') closeAnnModal(); });
</script>
