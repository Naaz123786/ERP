<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'includes/trial_check.php';
if (!isset($_SESSION['company_id'])) {
    header("Location: select_company.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$activePage = 'production';

$stmt = $pdo->prepare("SELECT d.id, d.department_name, COUNT(pe.id) AS entry_count
                        FROM departments d LEFT JOIN production_entries pe ON pe.department_id = d.id
                        WHERE d.company_id = ? GROUP BY d.id, d.department_name ORDER BY d.department_name ASC");
$stmt->execute([$company_id]);
$departments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Manage Departments — Successworks</title>
<link href="theme.css?v=20260715" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime(__DIR__ . '/app-layout.css'); ?>" rel="stylesheet">
<style>
    .dept-row{display:flex;align-items:center;justify-content:space-between;padding:14px 20px;border-bottom:1px solid #f0f2f6;}
    .dept-name{font-weight:700;font-size:13.5px;}
    .dept-sub{font-size:11px;color:var(--muted);}
    .dept-actions{display:flex;gap:8px;}
    .icon-btn{background:#f7f9fc;border:1px solid var(--border);border-radius:6px;width:32px;height:32px;display:flex;align-items:center;justify-content:center;cursor:pointer;font-size:13px;}
    .icon-btn:hover{border-color:var(--blue);}
    .icon-btn.danger:hover{border-color:var(--red,#e5484d);color:var(--red,#e5484d);}

    .modal-backdrop{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:9999;align-items:center;justify-content:center;}
    .modal-backdrop.open{display:flex;}
    .modal-box{background:#fff;border-radius:12px;width:100%;max-width:400px;overflow:hidden;}
    .modal-hdr{padding:16px 20px;border-bottom:1px solid #edf2f7;display:flex;justify-content:space-between;align-items:center;}
    .modal-hdr h3{margin:0;font-size:16px;font-weight:700;}
    .modal-hdr button{background:none;border:none;font-size:20px;color:#a0aec0;cursor:pointer;}
    .modal-bdy{padding:20px;}
    .modal-bdy label{font-size:11px;color:var(--muted);font-weight:600;display:block;margin-bottom:5px;}
    .modal-bdy input{width:100%;border:1px solid var(--border);border-radius:6px;padding:9px 10px;font-size:13px;box-sizing:border-box;}
    .modal-ftr{padding:14px 20px;background:#f7fafc;border-top:1px solid #edf2f7;display:flex;justify-content:flex-end;gap:12px;}
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Manage Departments</div>
            <div class="topbar-actions">
                <button type="button" class="btn btn-blue" onclick="openAddModal()">+ Add Department</button>
            </div>
        </div>
        <div class="content">
            <div class="card" style="padding:0;overflow:hidden;max-width:600px;">
                <?php if (empty($departments)): ?>
                    <div style="text-align:center;padding:60px 20px;color:var(--muted);">
                        No departments yet. Click "+ Add Department" to create your first one (e.g. Cutting, Stitching, Packing).
                    </div>
                <?php else: foreach ($departments as $d): ?>
                <div class="dept-row" data-id="<?php echo $d['id']; ?>">
                    <div>
                        <div class="dept-name" id="name-<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['department_name']); ?></div>
                        <div class="dept-sub"><?php echo $d['entry_count']; ?> production entr<?php echo $d['entry_count']==1?'y':'ies'; ?></div>
                    </div>
                    <div class="dept-actions">
                        <button type="button" class="icon-btn" onclick="openRenameModal(<?php echo $d['id']; ?>, '<?php echo htmlspecialchars(addslashes($d['department_name'])); ?>')" title="Rename">✏️</button>
                        <button type="button" class="icon-btn danger" onclick="confirmDelete(<?php echo $d['id']; ?>)" title="Delete">🗑️</button>
                    </div>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="addModal">
    <div class="modal-box">
        <div class="modal-hdr"><h3>Add Department</h3><button type="button" onclick="closeAddModal()">&times;</button></div>
        <div class="modal-bdy">
            <label>Department Name *</label>
            <input type="text" id="newDeptName" placeholder="e.g. Cutting, Stitching, Packing">
        </div>
        <div class="modal-ftr">
            <button type="button" class="btn btn-outline" onclick="closeAddModal()">Cancel</button>
            <button type="button" class="btn btn-blue" onclick="saveNewDepartment()">Save</button>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="renameModal">
    <div class="modal-box">
        <div class="modal-hdr"><h3>Rename Department</h3><button type="button" onclick="closeRenameModal()">&times;</button></div>
        <div class="modal-bdy">
            <label>Department Name *</label>
            <input type="text" id="renameDeptName">
            <input type="hidden" id="renameDeptId">
        </div>
        <div class="modal-ftr">
            <button type="button" class="btn btn-outline" onclick="closeRenameModal()">Cancel</button>
            <button type="button" class="btn btn-blue" onclick="saveRename()">Save</button>
        </div>
    </div>
</div>

<div class="modal-backdrop" id="deleteOverlay">
    <div class="modal-box" style="max-width:380px;text-align:center;padding:10px;">
        <div class="modal-bdy">
            <h3 style="margin-bottom:10px;">🗑️ Delete Department?</h3>
            <p style="color:var(--muted);font-size:13px;">This will also permanently delete every production entry recorded under this department.</p>
        </div>
        <div class="modal-ftr" style="justify-content:center;">
            <button type="button" class="btn btn-outline" onclick="document.getElementById('deleteOverlay').classList.remove('open')">Cancel</button>
            <button type="button" class="btn btn-blue" style="background:#dc2626;" id="confirmDeleteBtn">Yes, Delete</button>
        </div>
    </div>
</div>

<script>
function openAddModal(){ document.getElementById('newDeptName').value=''; document.getElementById('addModal').classList.add('open'); }
function closeAddModal(){ document.getElementById('addModal').classList.remove('open'); }
function saveNewDepartment(){
    const name = document.getElementById('newDeptName').value.trim();
    if (!name) { alert('Please enter a department name.'); return; }
    const fd = new FormData();
    fd.append('department_name', name);
    fetch('save_department.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => { if (data.success) location.reload(); else alert('Could not save: ' + (data.error || 'Unknown error')); });
}

function openRenameModal(id, name){
    document.getElementById('renameDeptId').value = id;
    document.getElementById('renameDeptName').value = name;
    document.getElementById('renameModal').classList.add('open');
}
function closeRenameModal(){ document.getElementById('renameModal').classList.remove('open'); }
function saveRename(){
    const id = document.getElementById('renameDeptId').value;
    const name = document.getElementById('renameDeptName').value.trim();
    if (!name) { alert('Please enter a department name.'); return; }
    const fd = new FormData();
    fd.append('id', id);
    fd.append('department_name', name);
    fetch('update_department.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => { if (data.success) location.reload(); else alert('Could not rename: ' + (data.error || 'Unknown error')); });
}

let _delId = null;
function confirmDelete(id){ _delId = id; document.getElementById('deleteOverlay').classList.add('open'); }
document.getElementById('confirmDeleteBtn').addEventListener('click', function(){
    if (!_delId) return;
    const fd = new FormData();
    fd.append('id', _delId);
    fd.append('module', 'department');
    fetch('delete_record.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => { if (data.success) location.reload(); else alert('Could not delete.'); });
});
</script>
</body>
</html>
