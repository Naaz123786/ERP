<?php /* action_menu_ui.php — Include once, just before </body> on every list page.
   Provides: CSS, confirm-delete overlay, all JS (toggleMenu, confirmDelete,
   bulk-select, bulk-delete). Checkboxes + bulk bar are injected automatically
   into any .tbl table that has action-menu triggers on the page. */ ?>
<style>
/* ═══ Action-menu ═══════════════════════════════════════════════════ */
.am-wrap{position:relative;display:inline-block;}
.am-trigger{
    background:none;border:none;font-size:22px;font-weight:700;
    cursor:pointer;color:#9ca3af;padding:2px 8px;
    border-radius:6px;line-height:1;transition:background .15s,color .15s;
    letter-spacing:1px;
}
.am-trigger:hover{background:#f3f4f6;color:#111;}
.am-dropdown{
    display:none;position:fixed;min-width:195px;background:#fff;
    border:1px solid #e5e7eb;border-radius:10px;
    box-shadow:0 10px 30px rgba(0,0,0,.18);z-index:99999;overflow:hidden;
}
.am-dropdown.am-open{display:block;animation:amFadeIn .12s ease;}
@keyframes amFadeIn{from{opacity:0;transform:translateY(-6px);}to{opacity:1;transform:translateY(0);}}

/* 🚀 IMPENETRABLE ACTION MENU SHIELD (Fixes the SVG Stacking Issue) */
a.am-item, button.am-item,
a.am-safe-item, button.am-safe-item {
    display: flex !important; 
    flex-direction: row !important; 
    align-items: center !important; 
    justify-content: flex-start !important;
    gap: 12px !important; 
    padding: 10px 16px !important; 
    font-size: 13.5px !important; 
    font-weight: 600 !important;
    text-decoration: none !important; 
    background: none !important; 
    border: none !important; 
    width: 100% !important;
    text-align: left !important; 
    cursor: pointer !important; 
    box-sizing: border-box !important; 
    height: auto !important; 
    color: #374151 !important;
    border-bottom: 1px solid #f1f5f9 !important;
    transition: background .1s !important;
    white-space: nowrap !important;
}
a.am-item:last-child, button.am-item:last-child,
a.am-safe-item:last-child, button.am-safe-item:last-child {
    border-bottom: none !important;
}
a.am-item:hover, button.am-item:hover,
a.am-safe-item:hover, button.am-safe-item:hover { 
    background: #f8fafc !important; 
    color: #2563eb !important; 
}
a.am-item span, button.am-item span,
a.am-safe-item span, button.am-safe-item span { 
    display: inline-block !important; 
    font-size: 13.5px !important; 
    line-height: 1 !important; 
    margin: 0 !important; 
    padding: 0 !important; 
    color: inherit !important; 
    font-weight: 600 !important; 
}
/* Ensure icons are locked to 18px and don't break layout */
a.am-item svg, button.am-item svg,
a.am-safe-item svg, button.am-safe-item svg,
.am-item i {
    flex-shrink: 0 !important;
    vertical-align: middle !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
}

.am-delete{color:#ef4444 !important;}
.am-delete:hover{background:#fef2f2 !important; color:#dc2626 !important;}

/* Inline print icon beside ⋮ */
.am-print-btn{
    display:inline-flex;align-items:center;justify-content:center;
    color:#3b82f6;font-size:20px;text-decoration:none;
    padding:2px 5px;border-radius:6px;transition:background .12s;
}
.am-print-btn:hover{background:#eff6ff;}
/* Action-column header */
.th-action{width:1%;white-space:nowrap;text-align:right;}

/* ═══ Bulk-action bar ═══════════════════════════════════════════════ */
.bulk-bar{
    display:none;align-items:center;gap:12px;flex-wrap:wrap;
    padding:10px 20px;background:#eff6ff;
    border:1px solid #bfdbfe;border-radius:8px;margin-bottom:14px;
}
.bulk-bar.show{display:flex;}
.bulk-bar-count{font-size:13px;font-weight:700;color:#1d4ed8;}
.bulk-btn-del{
    display:inline-flex;align-items:center;gap:6px;
    background:#ef4444;color:#fff;border:none;
    padding:7px 16px;border-radius:7px;font-size:12.5px;font-weight:700;
    cursor:pointer;transition:background .15s;
}
.bulk-btn-del:hover{background:#dc2626;}
.bulk-btn-cancel{
    background:#fff;color:#475569;border:1px solid #cbd5e1;
    padding:7px 14px;border-radius:7px;font-size:12.5px;font-weight:600;cursor:pointer;
}
.th-check,.td-check{width:36px !important;padding-left:14px !important;padding-right:4px !important;}
.th-check input,.td-check input{cursor:pointer;width:15px;height:15px;}
tr.row-selected{background:#eff6ff !important;}
tr.am-deleting{transition:opacity .25s;opacity:0;}

/* ═══ Confirm overlay ════════════════════════════════════════════════ */
.am-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:999999;align-items:center;justify-content:center;}
.am-overlay.am-show{display:flex;}
.am-confirm-box{background:#fff;border-radius:14px;padding:32px 28px 24px;max-width:380px;width:90%;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,.2);}
.am-confirm-box h3{margin:0 0 10px;font-size:17px;color:#111;display:flex;align-items:center;justify-content:center;gap:8px;}
.am-confirm-box p{margin:0 0 24px;font-size:13px;color:#6b7280;line-height:1.6;}
.am-confirm-actions{display:flex;gap:12px;justify-content:center;}
.am-btn-cancel{padding:10px 24px;border:1px solid #d1d5db;background:#fff;color:#374151;border-radius:8px;cursor:pointer;font-weight:600;font-size:13px;}
.am-btn-delete{padding:10px 24px;border:none;background:#dc2626;color:#fff;border-radius:8px;cursor:pointer;font-weight:600;font-size:13px;}
.am-btn-delete:hover{background:#b91c1c;}
.am-btn-delete:disabled{background:#f87171;cursor:not-allowed;}
</style>

<!-- Confirm-delete overlay -->
<div class="am-overlay" id="amOverlay">
    <div class="am-confirm-box">
        <h3><i class="ph ph-trash" style="color:#dc2626;"></i> Delete Record?</h3>
        <p id="amConfirmMsg">This action cannot be undone.<br>The entry will be permanently removed.</p>
        <div class="am-confirm-actions">
            <button class="am-btn-cancel" onclick="amCloseConfirm()">Cancel</button>
            <button class="am-btn-delete" id="amConfirmBtn">Yes, Delete</button>
        </div>
    </div>
</div>

<script>
/* ── 3-dot menu (uses data-target; moves dropdown to <body> to escape overflow) ── */
var _amOpenCount = 0; // cheap flag so the scroll handler can skip work when nothing is open
function toggleMenu(btn){
    var targetId=btn.getAttribute('data-target');
    var dd=document.getElementById(targetId);
    if(!dd)return;
    var wasOpen=dd.classList.contains('am-open');
    amCloseAll();
    if(wasOpen)return;
    document.body.appendChild(dd);
    dd.style.visibility='hidden';
    dd.classList.add('am-open');
    _amOpenCount++;
    var ddR=dd.getBoundingClientRect(),btnR=btn.getBoundingClientRect();
    var ddW=ddR.width||195,ddH=ddR.height||180;
    var left=btnR.right-ddW;
    if(left<8)left=8;
    if(left+ddW>window.innerWidth-8)left=window.innerWidth-ddW-8;
    var top=btnR.bottom+4;
    if(top+ddH>window.innerHeight-8){top=btnR.top-ddH-4;if(top<8)top=8;}
    dd.style.left=left+'px';dd.style.top=top+'px';dd.style.visibility='visible';
}
function amCloseAll(){
    if(_amOpenCount===0)return; // nothing open — skip the DOM query entirely
    document.querySelectorAll('.am-dropdown.am-open').forEach(function(d){d.classList.remove('am-open');d.style.visibility='';});
    _amOpenCount=0;
}
document.addEventListener('click',amCloseAll);
// passive:true tells the browser this listener never calls preventDefault(),
// so it can start scrolling immediately instead of waiting to see if we
// block it — this alone measurably reduces scroll jank/hang on mobile.
window.addEventListener('scroll',amCloseAll,{capture:true,passive:true});
window.addEventListener('resize',amCloseAll);

/* ── Single delete ── */
var _amId=null,_amModule=null,_bulkMode=false,_bulkIds=[];
function confirmDelete(id,module){
    amCloseAll();_amId=id;_amModule=module;
    document.getElementById('amConfirmMsg').innerHTML='This action cannot be undone.<br>The entry will be permanently removed.';
    document.getElementById('amOverlay').classList.add('am-show');
}
function amCloseConfirm(){
    document.getElementById('amOverlay').classList.remove('am-show');
    var b=document.getElementById('amConfirmBtn');b.textContent='Yes, Delete';b.disabled=false;
    _amId=_amModule=null;_bulkMode=false;
}
document.getElementById('amConfirmBtn').addEventListener('click',function(){
    if(_bulkMode){executeBulkDelete();return;}
    if(!_amId)return;
    var btn=this;btn.textContent='Deleting…';btn.disabled=true;
    var fd=new FormData();fd.append('id',_amId);fd.append('module',_amModule);
    fetch('delete_record.php',{method:'POST',body:fd})
        .then(function(r){return r.json();})
        .then(function(data){
            if(data.success){
                var row=document.querySelector('tr[data-id="'+_amId+'"]');
                if(row){row.classList.add('am-deleting');setTimeout(function(){row.remove();_updateBulkBar();},280);}
                else location.reload();
                amCloseConfirm();
            }else{alert('Could not delete: '+(data.error||'Unknown'));btn.textContent='Yes, Delete';btn.disabled=false;}
        })
        .catch(function(){alert('Network error.');btn.textContent='Yes, Delete';btn.disabled=false;});
});

/* ── Bulk select / delete ── */
function _updateBulkBar(){
    var checked=document.querySelectorAll('.row-check:checked');
    var total=document.querySelectorAll('.row-check').length;
    var count=checked.length;
    var el=document.getElementById('bulkCount');if(el)el.textContent=count+' selected';
    var bar=document.getElementById('bulkBar');if(bar)bar.classList.toggle('show',count>0);
    var sa=document.getElementById('selectAllRows');
    if(sa){sa.indeterminate=count>0&&count<total;sa.checked=count>0&&count===total;}
    document.querySelectorAll('tr[data-id]').forEach(function(r){
        var cb=r.querySelector('.row-check');r.classList.toggle('row-selected',!!cb&&cb.checked);
    });
}
function toggleAllRows(src){
    document.querySelectorAll('.row-check').forEach(function(cb){cb.checked=src.checked;});
    _updateBulkBar();
}
function clearSelection(){
    document.querySelectorAll('.row-check').forEach(function(cb){cb.checked=false;});
    var sa=document.getElementById('selectAllRows');if(sa){sa.checked=false;sa.indeterminate=false;}
    _updateBulkBar();
}
function bulkDelete(){
    _bulkIds=Array.from(document.querySelectorAll('.row-check:checked')).map(function(cb){return cb.dataset.id;});
    if(!_bulkIds.length)return;
    _bulkMode=true;
    document.getElementById('amConfirmMsg').innerHTML='Delete <b>'+_bulkIds.length+' record(s)</b>?<br>This action cannot be undone.';
    document.getElementById('amOverlay').classList.add('am-show');
}
function executeBulkDelete(){
    _bulkMode=false;
    var btn=document.getElementById('amConfirmBtn');btn.textContent='Deleting…';btn.disabled=true;
    // derive module from first checked row's dropdown id "am-dd-MODULE-ID"
    var firstCb=document.querySelector('.row-check:checked');
    var trigger=firstCb?firstCb.closest('tr').querySelector('.am-trigger'):null;
    var ddId=trigger?trigger.getAttribute('data-target'):'';
    var parts=ddId.split('-');
    // am-dd-sale-123 → parts: [am,dd,sale,123]
    // Remove first two ('am','dd') and last (id), middle parts are module
    var module=parts.slice(2,parts.length-1).join('_');
    var fd=new FormData();fd.append('ids',JSON.stringify(_bulkIds));fd.append('module',module);
    fetch('bulk_delete.php',{method:'POST',body:fd})
        .then(function(r){return r.json();})
        .then(function(data){
            if(data.success){
                _bulkIds.forEach(function(id){
                    var row=document.querySelector('tr[data-id="'+id+'"]');
                    if(row){row.classList.add('am-deleting');setTimeout(function(){row.remove();},280);}
                });
                setTimeout(function(){clearSelection();amCloseConfirm();},300);
            }else{alert('Could not delete: '+(data.error||'Unknown'));btn.textContent='Yes, Delete';btn.disabled=false;}
        })
        .catch(function(){alert('Network error.');btn.textContent='Yes, Delete';btn.disabled=false;});
}

/* ── Auto-inject checkboxes + bulk bar into any .tbl with action menus ── */
document.addEventListener('DOMContentLoaded', function(){
    var tables=document.querySelectorAll('table.tbl');
    tables.forEach(function(tbl){
        // Only process tables that contain action menu triggers
        if(!tbl.querySelector('.am-trigger'))return;

        var tableId=tbl.id||'tbl';
        var module=null;

        // Add checkbox TH to each thead row
        tbl.querySelectorAll('thead tr').forEach(function(tr){
            var th=document.createElement('th');
            th.className='th-check no-export';
            var cb=document.createElement('input');
            cb.type='checkbox';
            cb.id='selectAllRows';
            cb.title='Select All';
            cb.addEventListener('change',function(){toggleAllRows(this);});
            th.appendChild(cb);
            tr.insertBefore(th,tr.firstChild);
        });

        // Add data-id + checkbox TD to each tbody data row
        tbl.querySelectorAll('tbody tr[data-id], tbody tr:has(.am-trigger)').forEach(function(tr){
            // Get id from trigger's data-target: "am-dd-MODULE-ID"
            var trigger=tr.querySelector('.am-trigger');
            var rowId=tr.getAttribute('data-id');
            if(!rowId&&trigger){
                var ddParts=trigger.getAttribute('data-target').split('-');
                rowId=ddParts[ddParts.length-1];
                if(!module) module=ddParts.slice(2,ddParts.length-1).join('_');
            }
            if(!rowId||isNaN(rowId))return;
            tr.setAttribute('data-id',rowId);

            // Prevent duplicate injection
            if(tr.querySelector('.td-check'))return;

            var td=document.createElement('td');
            td.className='td-check no-export';
            td.addEventListener('click',function(e){e.stopPropagation();});
            var cb=document.createElement('input');
            cb.type='checkbox';
            cb.className='row-check';
            cb.dataset.id=rowId;
            cb.addEventListener('change',_updateBulkBar);
            td.appendChild(cb);
            tr.insertBefore(td,tr.firstChild);
        });

        // Inject bulk bar before the nearest .card ancestor
        var card=tbl.closest('.card')||tbl.parentElement;
        if(card&&!card.parentElement.querySelector('.bulk-bar')){
            var bar=document.createElement('div');
            bar.className='bulk-bar';
            bar.id='bulkBar';
            bar.innerHTML=
                '<span class="bulk-bar-count" id="bulkCount">0 selected</span>'+
                '<button type="button" class="bulk-btn-del" onclick="bulkDelete()">'+
                '<i class="ph ph-trash"></i> Delete Selected</button>'+
                '<button type="button" class="bulk-btn-cancel" onclick="clearSelection()">✕ Cancel</button>';
            card.parentElement.insertBefore(bar,card);
        }
    });
});
</script>