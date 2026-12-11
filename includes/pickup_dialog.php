<div class="modal-overlay hidden" id="pickupModal" onclick="if(event.target===this)closePickupModal()">
<div class="modal-box" style="max-width:420px;text-align:center">
<button type="button" class="modal-close" onclick="closePickupModal()" aria-label="Close"><?=icon('x',18)?></button>
<h3 style="margin:0 0 4px">Pickup Code</h3>
<p class="muted small" style="margin:0 0 14px" id="pickupModalTitle"></p>
<img id="pickupModalQr" width="260" height="260" alt="Pickup QR" style="border:1px solid var(--border);border-radius:10px">
<div id="pickupModalCode" style="font-size:2rem;font-weight:bold;letter-spacing:.1em;margin:14px 0 4px"></div>
<p class="muted small" style="margin:0">Present this code at the OSAS office to claim your item.</p>
</div>
</div>
<script>
function openPickupModal(code,title){
  document.getElementById('pickupModalCode').textContent=code;
  document.getElementById('pickupModalTitle').textContent=title||'';
  document.getElementById('pickupModalQr').src='qr.php?code='+encodeURIComponent(code);
  document.getElementById('pickupModal').classList.remove('hidden');
  document.body.style.overflow='hidden';
}
function closePickupModal(){
  document.getElementById('pickupModal').classList.add('hidden');
  document.body.style.overflow='';
}
document.addEventListener('keydown',function(e){ if(e.key==='Escape') closePickupModal(); });
</script>
