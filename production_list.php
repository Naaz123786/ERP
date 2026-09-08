<?php
session_start();
require_once 'db.php';

try {
    $pdo->exec("ALTER TABLE production_entries ADD COLUMN party_id INT NULL DEFAULT NULL");
} catch (Exception $e) {}
try {
    $pdo->exec("ALTER TABLE production_entries ADD COLUMN status ENUM('open','converted') NOT NULL DEFAULT 'open'");
} catch (Exception $e) {}

// 🚀 UPDATED ACTION MENU: Button placed outside next to the 3 dots, styled perfectly
function actionMenu(int $id, string $status = 'open'): string
{
    $ddId = 'am-dd-production-' . $id;
    $convertBtn = $status === 'converted'
        ? '<span style="background:#f3f4f6; color:#9ca3af; border:1px solid #e5e7eb; padding:6px 12px; border-radius:6px; font-size:12.5px; font-weight:700; display:inline-flex; align-items:center; cursor:not-allowed;">✓ Converted</span>'
        : '<a href="sale_invoice_new.php?from_production=' . $id . '" style="background:#eef4ff; color:#2563eb; border:1px solid #bfdbfe; padding:6px 12px; border-radius:6px; font-size:12.5px; font-weight:700; text-decoration:none; display:inline-flex; align-items:center; transition:all 0.2s;" onmouseover="this.style.background=\'#2563eb\'; this.style.color=\'#fff\';" onmouseout="this.style.background=\'#eef4ff\'; this.style.color=\'#2563eb\';">🛍️ Convert to Sale</a>';
    return <<<HTML
<div style="display:flex; align-items:center; justify-content:flex-end; gap:8px; white-space:nowrap;" onclick="event.stopPropagation()">
    {$convertBtn}
    <div class="am-wrap" onclick="event.stopPropagation()">
        <button class="am-trigger" data-target="{$ddId}" onclick="event.stopPropagation();toggleMenu(this)" title="More actions">⋮</button>
        <div class="am-dropdown" id="{$ddId}">
            <a class="am-item" href="production_entry.php?id={$id}" onclick="event.stopPropagation()">✏️ View / Edit</a>
            <button class="am-item am-delete" onclick="event.stopPropagation();confirmDelete({$id},'production')">🗑️ Delete</button>
        </div>
    </div>
</div>
HTML;
}

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'includes/trial_check.php';
if (!isset($_SESSION['company_id'])) {
    header("Location: select_company.php");
    exit();
}

// Production is a Company User feature only
if (($_SESSION['portal_type'] ?? 'company') !== 'company') {
    header("Location: dashboard.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$activePage = 'production';

// ── Departments ──
$stmt = $pdo->prepare("SELECT id, department_name FROM departments WHERE company_id = ? AND (dept_type IS NULL OR dept_type != 'manufacturing') ORDER BY department_name ASC");
$stmt->execute([$company_id]);
$departmentsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Products ──
$stmt = $pdo->prepare("SELECT id, item_name FROM items WHERE company_id = ? AND item_type = 'product' ORDER BY item_name ASC");
$stmt->execute([$company_id]);
$productsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Combine them into a single array for rendering/filtering
$dropdownOptions = [];
foreach ($departmentsList as $d) {
    $dropdownOptions[] = [
        'value' => 'dept_' . $d['id'],
        'name' => $d['department_name'],
        'type' => 'dept',
        'real_id' => $d['id']
    ];
}
foreach ($productsList as $p) {
    $dropdownOptions[] = [
        'value' => 'item_' . $p['id'],
        'name' => $p['item_name'],
        'type' => 'item',
        'real_id' => $p['id']
    ];
}

$preselectVal = '';
if (isset($_GET['department_id']) && $_GET['department_id'] !== '') {
    $preselectVal = $_GET['department_id'];
    if (is_numeric($preselectVal)) {
        $preselectVal = 'dept_' . $preselectVal;
    }
} elseif (!empty($dropdownOptions)) {
    $preselectVal = $dropdownOptions[0]['value'];
}

$selectedOpt = null;
foreach ($dropdownOptions as $opt) {
    if ($opt['value'] === $preselectVal) {
        $selectedOpt = $opt;
        break;
    }
}

$entries = [];
if ($selectedOpt) {
    if ($selectedOpt['type'] === 'dept') {
        $stmt = $pdo->prepare("SELECT pe.*, p.party_name 
                                FROM production_entries pe 
                                LEFT JOIN parties p ON p.id = pe.party_id 
                                WHERE pe.company_id = ? AND pe.department_id = ? 
                                ORDER BY pe.production_date DESC, pe.id DESC");
        $stmt->execute([$company_id, $selectedOpt['real_id']]);
        $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Filter by item_id in production_items table
        $stmt = $pdo->prepare("SELECT pe.*, p.party_name 
                                FROM production_entries pe 
                                JOIN production_items pi ON pi.production_id = pe.id
                                LEFT JOIN parties p ON p.id = pe.party_id 
                                WHERE pe.company_id = ? AND pi.item_id = ? 
                                ORDER BY pe.production_date DESC, pe.id DESC");
        $stmt->execute([$company_id, $selectedOpt['real_id']]);
        $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$totalQty = array_sum(array_column($entries, 'total_qty'));
$totalDamageQty = array_sum(array_column($entries, 'total_damage_qty'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Production — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css" rel="stylesheet">
<link rel="stylesheet" href="print-styles.css" media="print">
<style>
    .stat-row{display:flex;gap:16px;margin-bottom:16px;flex-wrap:wrap;}
    .stat-card{background:#fff;border:1px solid var(--border);border-radius:10px;padding:16px 20px;flex:1;min-width:180px;}
    .stat-label{font-size:11.5px;color:var(--muted);}
    .stat-value{font-size:20px;font-weight:800;margin-top:4px;}
    .val-red{color:var(--red,#e5484d);}
    .empty-big{text-align:center;padding:60px 20px;}

    /* 🚀 FIX: BULLETPROOF RESPONSIVE TABLE CONTAINER */
    .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; border-radius: 8px; display: block; border: 1px solid var(--border); background: #fff; }
    .tbl { width: 100%; min-width: 1100px; border-collapse: collapse; table-layout: auto; }
    .tbl th { white-space: nowrap; padding: 14px 16px; background:#f8fafc; color:var(--muted); font-size:11px; font-weight:700; text-transform:uppercase; border-bottom:1px solid var(--border); text-align: left; }
    .tbl td { white-space: nowrap; padding: 14px 16px; vertical-align: middle; border-bottom:1px solid #f1f5f9; color: var(--text); font-weight: 500; font-size: 13.5px; }

    /* 🚀 Explicitly align numbers to the right to fix visual offset */
    .align-right { text-align: right !important; }

    .am-wrap { position:relative; display:inline-block; }
    .am-trigger { background:none; border:none; font-size:22px; font-weight:700; cursor:pointer; color:#9ca3af; padding:2px 8px; border-radius:6px; }
    .am-trigger:hover { background:#f3f4f6; color:#111; }
    .am-dropdown { display:none; position:fixed; min-width:170px; background:#fff; border:1px solid #e5e7eb; border-radius:10px; box-shadow:0 10px 30px rgba(0,0,0,.18); z-index:99999; overflow:hidden; }
    .am-dropdown.am-open { display:block; }
    .am-item { display:flex; align-items:center; gap:10px; width:100%; padding:10px 16px; font-size:13px; font-weight:500; color:#374151; background:none; border:none; text-decoration:none; cursor:pointer; text-align:left; font-family:inherit; box-sizing:border-box; }
    .am-item:hover { background:#f9fafb; }
    .am-delete{color:#dc2626 !important;border-top:1px solid #f3f4f6 !important;}
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title" style="display: flex; align-items: center; gap: 8px;">
                Production — 
                <?php if (empty($dropdownOptions)): ?>
                    <span style="font-size: 15px; font-weight: 700; color: #1e293b;">None</span>
                <?php else: ?>
                    <select onchange="window.location.href='production_list.php?department_id='+this.value" style="font-size: 15px; font-weight: 700; color: #1e293b; border: 1px solid var(--border); border-radius: 6px; padding: 6px 12px; background: #fff; cursor: pointer; outline: none; margin-left: 5px;">
                        <?php foreach ($dropdownOptions as $opt): ?>
                            <option value="<?php echo htmlspecialchars($opt['value']); ?>" <?php echo $opt['value']===$preselectVal?'selected':''; ?>><?php echo htmlspecialchars($opt['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>

                <?php if ($selectedOpt && $selectedOpt['type'] === 'dept'): ?>
                <!-- Contextual 3-Dot Department Menu -->
                <div class="am-wrap" onclick="event.stopPropagation()" style="position: relative; display: inline-block;">
                    <button class="am-trigger" onclick="event.stopPropagation(); toggleDeptMenu(this)" title="Department actions" style="background: none; border: none; font-size: 20px; color: var(--muted); cursor: pointer; padding: 2px 6px;">⋮</button>
                    <div id="deptActionDropdown" class="am-dropdown" style="display: none; position: absolute; left: 0; top: 28px; min-width: 150px; background: #fff; border: 1px solid var(--border); border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); z-index: 1000; overflow: hidden;">
                        <button type="button" class="am-item" onclick="openRenameDeptModal()" style="display: flex; align-items: center; width: 100%; padding: 10px 14px; font-size: 13.0px; font-weight: 600; color: var(--text); border: none; background: none; cursor: pointer; text-align: left; font-family: inherit;">✏️ Rename</button>
                        <button type="button" class="am-item am-delete" onclick="openDeleteDeptModal()" style="display: flex; align-items: center; width: 100%; padding: 10px 14px; font-size: 13.0px; font-weight: 600; color: #dc2626; border: none; background: none; cursor: pointer; text-align: left; border-top: 1px solid #f3f4f6; font-family: inherit;">🗑️ Delete</button>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <div class="topbar-actions">
                <?php if (!empty($dropdownOptions)): ?>
                <a href="production_entry.php?department_id=<?php echo isset($selectedOpt['real_id']) ? $selectedOpt['real_id'] : ''; ?>" class="btn btn-blue">+ Add Production</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="content">
            <?php if (isset($_GET['saved'])): ?>
                <div style="background:#e7f7ee;color:#1fa971;padding:10px 16px;border-radius:8px;font-size:12.5px;font-weight:600;margin-bottom:16px;">✓ Production entry saved successfully!</div>
            <?php endif; ?>

            <?php if (empty($dropdownOptions)): ?>
                <div class="card empty-big">
                    <div style="font-size:3rem;margin-bottom:14px;">🏭</div>
                    <div style="font-weight:600;margin-bottom:4px;">No departments or products yet</div>
                    <div style="color:var(--muted);font-size:12.5px;margin-bottom:18px;">Add a department or create a costing first.</div>
                    <a href="departments_manage.php" class="btn btn-blue" style="display:inline-flex; margin-right: 8px;">+ Add Department</a>
                    <a href="product_costing.php" class="btn btn-outline" style="display:inline-flex;">+ Create Costing</a>
                </div>
            <?php else: ?>
                <div class="stat-row">
                    <div class="stat-card">
                        <div class="stat-label">Total Produced</div>
                        <div class="stat-value"><?php echo number_format($totalQty, 2); ?></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-label">Total Damaged</div>
                        <div class="stat-value val-red"><?php echo number_format($totalDamageQty, 2); ?></div>
                    </div>
                </div>

                <div class="table-responsive" style="padding:0; margin-bottom: 24px;">
                    <?php if (empty($entries)): ?>
                        <div class="empty-big" style="color:var(--muted);">No production entries yet for this department.</div>
                    <?php else: ?>
                    <table class="tbl">
                        <thead><tr>
                            <th style="width:44px"></th>
                            <th style="min-width: 100px;">Date</th>
                            <th style="min-width: 140px;">Production No.</th>
                            <th style="min-width: 160px;">Party</th>
                            <!-- 🚀 Aligned Headers to match Data -->
                            <th class="align-right" style="min-width: 120px;">Total Qty</th>
                            <th class="align-right" style="min-width: 130px;">Total Amount</th>
                            <th class="align-right" style="min-width: 120px;">Damage Qty</th>
                            <th class="align-right" style="min-width: 140px;">Damage Amount</th>
                            <th style="text-align:right; min-width: 250px;">Action</th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($entries as $e): ?>
                            <tr data-id="<?php echo $e['id']; ?>" onclick="window.location.href='production_entry.php?id=<?php echo $e['id']; ?>'" style="cursor:pointer;">
                                <td>
                                    <?php if (!empty($e['image_path'])): ?>
                                        <img src="<?php echo htmlspecialchars($e['image_path']); ?>" style="width:32px;height:32px;object-fit:cover;border-radius:6px;">
                                    <?php else: ?>
                                        <div style="width:32px;height:32px;background:#eef2fa;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:14px;">🏭</div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($e['production_date'])); ?></td>
                                <td class="num" style="font-weight:700;"><?php echo htmlspecialchars($e['production_no']); ?></td>
                                <td><?php echo htmlspecialchars($e['party_name'] ?? '—'); ?></td>
                                <!-- 🚀 Aligned Data -->
                                <td class="num align-right"><?php echo number_format($e['total_qty'], 2); ?></td>
                                <td class="num align-right">₹ <?php echo number_format($e['total_amount'], 2); ?></td>
                                <td class="num align-right" style="<?php echo $e['total_damage_qty']>0?'color:var(--red,#e5484d);font-weight:700;':''; ?>"><?php echo number_format($e['total_damage_qty'], 2); ?></td>
                                <td class="num align-right">₹ <?php echo number_format($e['total_damage_amount'], 2); ?></td>
                                
                                <td style="text-align:right;"><?php echo actionMenu($e['id'], $e['status'] ?? 'open'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Rename/Delete Modals contextually for the selected department -->
<?php if ($selectedOpt && $selectedOpt['type'] === 'dept'): ?>
<!-- Rename Modal -->
<div class="am-overlay" id="renameDeptModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:99999;align-items:center;justify-content:center;">
    <div class="am-confirm-box" style="background:#fff;border-radius:12px;width:100%;max-width:400px;overflow:hidden; box-sizing: border-box; text-align: left; padding: 0;">
        <div style="padding:16px 20px;border-bottom:1px solid #edf2f7;display:flex;justify-content:space-between;align-items:center;">
            <h3 style="margin:0;font-size:15px;font-weight:700;">Rename Department</h3>
            <button type="button" onclick="closeRenameDeptModal()" style="background:none;border:none;font-size:20px;color:#a0aec0;cursor:pointer;">&times;</button>
        </div>
        <div style="padding:20px;">
            <label style="font-size:11px;color:var(--muted);font-weight:600;display:block;margin-bottom:5px;text-transform:uppercase;">Department Name *</label>
            <input type="text" id="renameDeptNameInput" value="<?php echo htmlspecialchars($selectedOpt['name']); ?>" style="width:100%;border:1px solid var(--border);border-radius:6px;padding:9px 10px;font-size:13px;box-sizing:border-box;">
        </div>
        <div style="padding:14px 20px;background:#f7fafc;border-top:1px solid #edf2f7;display:flex;justify-content:flex-end;gap:12px;">
            <button type="button" class="am-btn-cancel" onclick="closeRenameDeptModal()">Cancel</button>
            <button type="button" class="btn btn-blue" onclick="saveRenameDept(<?php echo $selectedOpt['real_id']; ?>)">Save</button>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="am-overlay" id="deleteDeptModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:99999;align-items:center;justify-content:center;">
    <div class="am-confirm-box" style="background:#fff;border-radius:12px;width:100%;max-width:380px;overflow:hidden;text-align:center;padding:26px 20px; box-sizing: border-box;">
        <h3 style="margin:0 0 10px 0; font-size: 16px;">🗑️ Delete Department?</h3>
        <p style="color:var(--muted);font-size:13px;margin: 0 0 20px 0; line-height: 1.4;">This will permanently delete the department <strong><?php echo htmlspecialchars($selectedOpt['name']); ?></strong> and all its production entries.</p>
        <div style="display:flex;justify-content:center;gap:12px;">
            <button type="button" class="am-btn-cancel" onclick="closeDeleteDeptModal()">Cancel</button>
            <button type="button" class="am-btn-delete" style="background:#dc2626; border: none; color: #fff;" onclick="saveDeleteDept(<?php echo $selectedOpt['real_id']; ?>)">Yes, Delete</button>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/action_menu_ui.php'; ?>

<script>
function toggleDeptMenu(btn) {
    const menu = document.getElementById('deptActionDropdown');
    menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
}

function openRenameDeptModal() {
    const dropdown = document.getElementById('deptActionDropdown');
    if (dropdown) dropdown.style.display = 'none';
    document.getElementById('renameDeptModal').style.display = 'flex';
}
function closeRenameDeptModal() {
    document.getElementById('renameDeptModal').style.display = 'none';
}
function saveRenameDept(id) {
    const name = document.getElementById('renameDeptNameInput').value.trim();
    if (!name) { alert('Please enter a department name.'); return; }
    const fd = new FormData();
    fd.append('id', id);
    fd.append('department_name', name);
    fetch('update_department.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => { if (data.success) location.reload(); else alert('Could not rename: ' + (data.error || 'Unknown error')); });
}

function openDeleteDeptModal() {
    const dropdown = document.getElementById('deptActionDropdown');
    if (dropdown) dropdown.style.display = 'none';
    document.getElementById('deleteDeptModal').style.display = 'flex';
}
function closeDeleteDeptModal() {
    document.getElementById('deleteDeptModal').style.display = 'none';
}
function saveDeleteDept(id) {
    const fd = new FormData();
    fd.append('id', id);
    fd.append('module', 'department');
    fetch('delete_record.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => { if (data.success) window.location.href = 'production_list.php'; else alert('Could not delete department.'); });
}

document.addEventListener('click', function(e) {
    const dropdown = document.getElementById('deptActionDropdown');
    if (dropdown && !e.target.closest('.am-wrap')) {
        dropdown.style.display = 'none';
    }
});
</script>
<script>
// ══════════════════════════════════════════════════════════
// Keyboard row navigation (Up/Down to move, Enter to open).
// ══════════════════════════════════════════════════════════
(function () {
    function getRows() {
        var rows = document.querySelectorAll(
            'table.tbl tbody tr[data-id], table.vy-table tbody tr[data-id], ' +
            'table.tbl tbody tr.trans-row, table.tbl tbody tr.clickable, ' +
            '.acct-card'
        );
        return Array.prototype.filter.call(rows, function (r) {
            return r.offsetParent !== null; 
        });
    }

    var activeIndex = -1;

    function clearHighlight(rows) {
        rows.forEach(function (r) { r.classList.remove('kb-row-active'); });
    }

    function highlight(rows, index) {
        clearHighlight(rows);
        var row = rows[index];
        if (!row) return;
        row.classList.add('kb-row-active');
        row.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }

    document.addEventListener('keydown', function (e) {
        var tag = (document.activeElement && document.activeElement.tagName) || '';
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;

        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp' && e.key !== 'Enter') return;

        var rows = getRows();
        if (!rows.length) return;

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeIndex = Math.min(activeIndex + 1, rows.length - 1);
            highlight(rows, activeIndex);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeIndex = Math.max(activeIndex - 1, 0);
            highlight(rows, activeIndex);
        } else if (e.key === 'Enter') {
            if (activeIndex < 0 || !rows[activeIndex]) return;
            e.preventDefault();
            rows[activeIndex].click();
        }
    });
})();
</script>
<style>
.kb-row-active { outline: 2px solid #001a40; outline-offset: -2px; background-color: #eef2ff !important; }
</style>

<!-- 🚀 FIX: Removed the duplicate table_filter.js reference here -->
</body>
</html>