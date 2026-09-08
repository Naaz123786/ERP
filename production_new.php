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

// Production is a Company User feature only — Shop User accounts don't get it,
// even via a direct URL, not just a hidden sidebar link.
if (($_SESSION['portal_type'] ?? 'company') !== 'company') {
    header("Location: dashboard.php");
    exit();
}

$company_id = (int)$_SESSION['company_id'];
$panelMode = isset($_GET['panel']) && $_GET['panel'] == '1';
$activePage = 'production';

// Crash-proof initialization
$editMode = false;
$existingProd = [];
$existingItems = [];

if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
    $editId = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM production_entries WHERE id = ? AND company_id = ?");
    $stmt->execute([$editId, $company_id]);
    $fetched = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($fetched) {
        $existingProd = $fetched;
        $editMode = true;
        
        $stmt = $pdo->prepare("SELECT * FROM production_items WHERE production_id = ?");
        $stmt->execute([$editId]);
        $existingItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $existingItemDetails = [];
        if (!empty($existingItems) && !empty($existingItems[0]['item_id'])) {
            $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ? AND company_id = ?");
            $stmt->execute([$existingItems[0]['item_id'], $company_id]);
            $existingItemDetails = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
        }
    }
}

// ── Departments — only manufacturing depts (created via Add Costing) ──
$stmt = $pdo->prepare("SELECT id, department_name FROM departments WHERE company_id = ? AND dept_type = 'manufacturing' ORDER BY department_name ASC");
$stmt->execute([$company_id]);
$departmentsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Products ──
$stmt = $pdo->prepare("SELECT id, item_name FROM items WHERE company_id = ? AND item_type = 'product' ORDER BY item_name ASC");
$stmt->execute([$company_id]);
$productsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Combine them into a single array for rendering
$dropdownOptions = [];
foreach ($departmentsList as $d) {
    $dropdownOptions[] = [
        'value' => 'dept_' . $d['id'],
        'name' => $d['department_name']
    ];
}
foreach ($productsList as $p) {
    $dropdownOptions[] = [
        'value' => 'item_' . $p['id'],
        'name' => $p['item_name']
    ];
}

// ── Fetch manufacturing department IDs to distinguish them from regular items ──
$mfgDeptIds = [];
try {
    $mfgStmt = $pdo->prepare("SELECT id FROM departments WHERE company_id = ? AND dept_type = 'manufacturing'");
    $mfgStmt->execute([$company_id]);
    $mfgDeptIds = array_map('intval', $mfgStmt->fetchAll(PDO::FETCH_COLUMN));
} catch (Exception $e) {}

$preselectVal = '';
if (isset($_GET['department_id']) && (int)$_GET['department_id'] > 0) {
    $preselectVal = 'dept_' . (int)$_GET['department_id'];
} elseif (isset($_GET['item_id']) && (int)$_GET['item_id'] > 0) {
    $rawItemId = (int)$_GET['item_id'];
    // If this ID belongs to a manufacturing department, pre-select it as a dept
    if (in_array($rawItemId, array_map('intval', $mfgDeptIds))) {
        $preselectVal = 'dept_' . $rawItemId;
    } else {
        $preselectVal = 'item_' . $rawItemId;
    }
} elseif ($editMode) {
    if (!empty($existingProd['department_id'])) {
        $preselectVal = 'dept_' . (int)$existingProd['department_id'];
    } elseif (!empty($existingItems[0]['item_id'])) {
        $preselectVal = 'item_' . (int)$existingItems[0]['item_id'];
    }
}
if (empty($preselectVal) && !empty($dropdownOptions)) {
    $preselectVal = $dropdownOptions[0]['value'];
}

// ── Parties ──
$stmt = $pdo->prepare("SELECT id, party_name FROM parties WHERE company_id = ? ORDER BY party_name ASC");
$stmt->execute([$company_id]);
$parties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Next production number ──
$stmt = $pdo->prepare("SELECT COUNT(*) FROM production_entries WHERE company_id = ?");
$stmt->execute([$company_id]);
$nextCount = $stmt->fetchColumn() + 1;
$nextProdNum = $editMode ? (string)$existingProd['production_no'] : (string)$nextCount;

// ── Items for autocomplete (BUG FIX: Removed strict item_type filter so all materials load) ──
$stmt = $pdo->prepare("
    SELECT i.id, i.item_name, i.unit, i.sale_price, i.department_id, d.department_name 
    FROM items i 
    LEFT JOIN departments d ON i.department_id = d.id 
    WHERE i.company_id = ? 
    ORDER BY i.item_name ASC
");
$stmt->execute([$company_id]);
$itemsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Units ──
$stmt = $pdo->prepare("SELECT unit_name, unit_short FROM units WHERE company_id = ? ORDER BY unit_name ASC");
$stmt->execute([$company_id]);
$customUnits = $stmt->fetchAll(PDO::FETCH_ASSOC);
$builtInUnits = [
    ['unit_name'=>'BAGS','unit_short'=>'BAG'], ['unit_name'=>'BOX','unit_short'=>'BOX'],
    ['unit_name'=>'PCS','unit_short'=>'PCS'], ['unit_name'=>'KG','unit_short'=>'KG'],
    ['unit_name'=>'METER','unit_short'=>'MTR'], ['unit_name'=>'DOZEN','unit_short'=>'DOZ'],
];
$allUnits = array_merge($builtInUnits, $customUnits);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?php echo $editMode ? 'Edit' : 'New'; ?> Production Entry — Successworks</title>
<link href="theme.css?v=9" rel="stylesheet">
<link href="app-layout.css" rel="stylesheet">
<style>
    .inv-page{max-width:1180px;margin:0 auto;background:#fff;border:1px solid var(--border);border-radius:10px;overflow:hidden;}
    .inv-topbar{display:flex;align-items:center;justify-content:space-between;padding:14px 24px;border-bottom:1px solid var(--border);}
    .inv-topbar h2{font-size:16px;font-weight:800;margin:0;}
    .inv-body{padding:22px 24px;}
    .inv-header-grid{display:grid;grid-template-columns:1fr 1fr;gap:30px;margin-bottom:22px;}
    .fi-row label{font-size:11px;color:var(--muted);font-weight:600;display:block;margin-bottom:5px;}
    .fi-row label.req::after{content:' *';color:var(--red);}
    .fi-row select, .fi-row input{width:100%;border:1px solid var(--border);border-radius:6px;padding:9px 10px;font-size:13px;box-sizing:border-box;}
    .meta-grid{display:flex;flex-direction:column;gap:10px;align-items:flex-end;}
    .meta-row{display:flex;align-items:center;gap:14px;font-size:12.5px;}
    .meta-row label{color:var(--muted);min-width:110px;text-align:right;}
    .meta-row input{width:160px;border:1px solid var(--border);border-radius:6px;padding:7px 8px;}

    .table-responsive-wrapper { 
        width: 100%; 
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding-bottom: 200px; 
        margin-bottom: -180px;
    }

    .inv-table{width:100%;border-collapse:collapse;font-size:12.5px;margin-bottom:6px;}
    .inv-table th{background:#f7f9fc;padding:9px 10px;text-align:left;font-size:10.5px;text-transform:uppercase;color:var(--muted);font-weight:700;border-bottom:1px solid var(--border);}
    
    #itemsTbody tr { position: relative; z-index: 1; }
    .inv-table td{padding:6px 8px;border-bottom:1px solid #f0f2f6;position:relative; overflow: visible !important;}
    .inv-table input, .inv-table select{width:100%;border:1px solid var(--border);border-radius:5px;padding:6px 8px;font-size:12px;box-sizing:border-box;}
    
    .row-amount{font-weight:700;text-align:right;padding-right:10px !important;}
    .damage-amount{font-weight:700;text-align:right;padding-right:10px !important;color:var(--red,#e5484d);}
    .del-row-btn{background:none;border:none;color:var(--red);cursor:pointer;font-size:14px;text-align:center;padding:5px;}

    .item-dropdown{
        position:absolute; top:calc(100% + 2px); left:0; width:280px; background:#ffffff; border:1px solid var(--border);
        border-radius:6px; box-shadow:0 12px 30px rgba(0,0,0,.15); z-index:999999 !important; 
        max-height:220px; overflow-y:auto; display:none;
    }
    .item-dropdown.open{display:block !important;}
    .item-dd-row{padding:10px 14px;cursor:pointer;font-size:13px;display:flex;justify-content:space-between;border-bottom:1px solid #f1f5f9; color: #1e293b;}
    .item-dd-row:last-child{border-bottom:none;}
    .item-dd-row:hover{background:#f0f5ff;color:#2563eb;font-weight:600;}

    .add-row-btn{color:var(--blue);font-size:12.5px;font-weight:700;background:none;border:none;cursor:pointer;padding:12px 0;margin-top:10px;}
    .inv-totals-row{display:flex;justify-content:flex-end;gap:30px;padding:16px 8px;font-size:12.5px;font-weight:700;border-top:1px solid var(--border);flex-wrap:wrap;}
    .inv-footer{display:flex;justify-content:flex-end;gap:10px;padding:16px 24px;border-top:1px solid var(--border);}
    .attach-section{display:flex;flex-direction:column;gap:10px;max-width:320px;margin-top:20px;}
    .bottom-link-btn{background:#f7f9fc;border:1px solid var(--border);border-radius:8px;padding:11px 14px;font-size:12px;color:var(--muted);
        cursor:pointer;display:flex;align-items:center;gap:8px;font-weight:600;width:100%;box-sizing:border-box;}
    .bottom-link-btn:hover{border-color:var(--blue);color:var(--blue);}

    @media screen and (max-width: 992px) {
        .inv-header-grid { grid-template-columns: 1fr; gap: 15px; }
        .meta-grid { align-items: flex-start; }
        .meta-row { justify-content: space-between; width: 100%; }
        .meta-row input { width: calc(100% - 120px); }
        .inv-totals-row { justify-content: flex-start; flex-direction: column; gap: 8px; background:#f8fafc; padding:15px; border-radius:8px; }
    }

    /* Underline inputs style for Sale Price */
    .price-section {
        margin-top: 20px;
        background: #fff;
        border: 1px solid #e8edf5;
        border-radius: 16px;
        padding: 22px 24px;
        max-width: 800px;
        margin-left: 0;
    }
    .price-section-title {
        font-weight: 700;
        font-size: 15px;
        color: #1e293b;
        margin-bottom: 16px;
    }
    .price-fields-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    .fi-group { display: flex; align-items: flex-end; }
    .fi-group input {
        border: none !important;
        border-bottom: 1.5px solid #d8dfec !important;
        border-radius: 0 !important;
        background: transparent !important;
        flex: 1 1 0 !important;
        min-width: 80px !important;
        width: auto !important;
        padding: 8px 2px !important;
        font-size: 14px !important;
        min-height: 38px !important;
        box-sizing: border-box !important;
        box-shadow: none !important;
    }
    .fi-group input:focus {
        border-bottom-color: var(--blue) !important;
        box-shadow: none !important;
        outline: none !important;
    }
    .fi-group select {
        border: none !important;
        border-bottom: 1.5px solid #d8dfec !important;
        border-radius: 0 !important;
        background-color: transparent !important;
        width: 140px !important;
        min-width: 140px !important;
        flex: 0 0 140px !important;
        padding: 8px 24px 8px 10px !important;
        font-size: 14px !important;
        min-height: 38px !important;
        box-sizing: border-box !important;
        box-shadow: none !important;
    }
    .fi-group select:focus {
        border-bottom-color: var(--blue) !important;
        box-shadow: none !important;
        outline: none !important;
    }
    .wholesale-link {
        color: var(--blue);
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        margin-top: 12px;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
</style>
</head>
<body<?php echo $panelMode ? ' style="background:#fff;"' : ''; ?>>
<?php if ($panelMode): ?>
    <div class="content" style="padding:0;">
    <div class="inv-page" style="max-width:100%;border:none;border-radius:0;">
        <form action="save_production.php" method="POST" enctype="multipart/form-data" id="panelProdForm">
        <input type="hidden" name="panel_mode" value="1">
<?php else: ?>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Production &gt; <?php echo $editMode ? 'Edit' : 'New'; ?></div>
            <div class="topbar-actions"><a href="production_list.php" class="btn btn-outline">← Back to List</a></div>
        </div>

        <div class="content">
        <div class="inv-page">
            <form action="save_production.php" method="POST" enctype="multipart/form-data">
<?php endif; ?>
                <input type="hidden" name="production_id" value="<?php echo $editMode ? htmlspecialchars((string)$existingProd['id']) : ''; ?>">

                <div class="inv-topbar">
                    <h2>Production Entry<?php echo $editMode ? ' — Edit' : ''; ?></h2>
                </div>

                <div class="inv-body">
                    <div class="inv-header-grid">
                        <div class="fi-row" style="display: flex !important; gap: 16px !important; flex-wrap: wrap !important; width: 100% !important;">
                            <div style="flex: 1 !important; min-width: 200px !important;">
                                <label class="req">Department</label>
                                <select name="department_id" id="prodDepartmentSelect" required onchange="updateSingleItemName()">
                                    <?php if (empty($dropdownOptions)): ?>
                                        <option value="">No departments or products yet</option>
                                    <?php else: foreach ($dropdownOptions as $opt): ?>
                                        <option value="<?php echo htmlspecialchars($opt['value']); ?>" <?php echo $opt['value']===$preselectVal?'selected':''; ?>><?php echo htmlspecialchars($opt['name']); ?></option>
                                    <?php endforeach; endif; ?>
                                </select>
                            </div>
                            <div style="flex: 1 !important; min-width: 200px !important;">
                                <label>Qty</label>
                                <input type="number" step="0.01" class="fi" name="total_qty" id="hiddenTotalQty" placeholder="0.00" oninput="document.getElementById('hiddenQtySingle').value = this.value;" value="<?php echo $editMode ? htmlspecialchars((string)($existingProd['total_qty'] ?? '0')) : '0'; ?>">
                            </div>
                        </div>
                        <div class="meta-grid">
                            <div class="meta-row">
                                <label>Production No.</label>
                                <input type="text" name="production_no" value="<?php echo htmlspecialchars($nextProdNum); ?>" readonly style="background:#f7f9fc;">
                            </div>
                            <div class="meta-row">
                                <label>Date</label>
                                <input type="date" name="production_date" id="prodDate" value="<?php echo $editMode ? htmlspecialchars((string)$existingProd['production_date']) : ''; ?>">
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="item_name[]" id="costProductNameHidden" value="<?php echo $editMode ? htmlspecialchars((string)($existingItems[0]['item_name'] ?? '')) : ''; ?>">
                    <input type="hidden" name="qty[]" id="hiddenQtySingle" value="<?php echo $editMode ? htmlspecialchars((string)($existingItems[0]['qty'] ?? '0')) : '0'; ?>">
                    <input type="hidden" name="rate[]" id="costRateHidden" value="<?php echo $editMode ? htmlspecialchars((string)($existingItems[0]['rate'] ?? '0.00')) : '0.00'; ?>">
                    <input type="hidden" name="damage_qty[]" id="costDamageQty" value="0">
                    <input type="hidden" name="row_discount[]" id="costDiscount" value="0">
                    <input type="hidden" name="row_tax_rate[]" id="costTaxRate" value="None">
                    <input type="hidden" name="item_id[]" id="costProductId" value="<?php echo $editMode ? htmlspecialchars((string)($existingItems[0]['item_id'] ?? '')) : ''; ?>">

                    <!-- SALE PRICE DETAILS -->
                    <div class="price-section">
                        <div class="price-section-title">Sale Price</div>
                        <div class="price-fields-row">
                            <div class="fi-group">
                                <input class="fi" type="number" step="0.01" name="sale_price" id="costSalePrice" placeholder="Sale Price" value="<?php echo $editMode ? htmlspecialchars((string)($existingItemDetails['sale_price'] ?? '')) : ''; ?>">
                                <select class="fi" name="sale_price_tax_type" id="costSaleTaxType">
                                    <option <?php echo (!$editMode || ($existingItemDetails['sale_price_tax_type'] ?? '')==='Without Tax') ? 'selected' : ''; ?>>Without Tax</option>
                                    <option <?php echo ($editMode && ($existingItemDetails['sale_price_tax_type'] ?? '')==='With Tax') ? 'selected' : ''; ?>>With Tax</option>
                                </select>
                            </div>
                            <div class="fi-group">
                                <input class="fi" type="number" step="0.01" name="discount_on_sale" id="costDiscountOnSale" placeholder="Disc. On Sale Price" value="<?php echo $editMode ? htmlspecialchars((string)($existingItemDetails['discount_on_sale'] ?? '')) : ''; ?>">
                                <select class="fi" name="discount_type" id="costDiscountType">
                                    <option <?php echo (!$editMode || ($existingItemDetails['discount_type'] ?? '')==='Percentage') ? 'selected' : ''; ?>>Percentage</option>
                                    <option <?php echo ($editMode && ($existingItemDetails['discount_type'] ?? '')==='Amount') ? 'selected' : ''; ?>>Amount</option>
                                </select>
                            </div>
                        </div>
                        <div class="wholesale-link" onclick="document.getElementById('costWholesaleRow').style.display='flex'">+ Add Wholesale Price</div>
                        <div class="mfg" id="costWholesaleRow" style="<?php echo ($editMode && !empty($existingItemDetails['wholesale_price'])) ? 'display:flex;' : 'display:none;'; ?> margin-top:14px; max-width:300px;">
                            <label style="font-size:11px;color:var(--muted);font-weight:600;display:block;margin-bottom:5px;">WHOLESALE PRICE</label>
                            <input class="fi" type="number" step="0.01" name="wholesale_price" id="costWholesalePrice" placeholder="0.00" value="<?php echo $editMode ? htmlspecialchars((string)($existingItemDetails['wholesale_price'] ?? '')) : ''; ?>" style="border:1px solid var(--border); border-radius:6px; padding:9px 10px; font-size:13px; box-sizing:border-box; width:100%;">
                        </div>
                    </div>




                    <input type="hidden" name="total_amount" id="hiddenTotalAmount" value="0">
                    <input type="hidden" name="total_damage_qty" id="hiddenTotalDamageQty" value="0">
                    <input type="hidden" name="total_damage_amount" id="hiddenTotalDamageAmount" value="0">

                    <input type="hidden" name="description" value="<?php echo $editMode ? htmlspecialchars((string)($existingProd['description'] ?? '')) : ''; ?>">
                </div>

                <div class="inv-footer">
                    <button type="submit" name="save_to_item" value="1" class="btn btn-blue" style="padding: 12px 30px; font-size: 14px;">Save to Item</button>
                </div>
            </form>
        </div>
        </div>
<?php if (!$panelMode): ?>
    </div>
</div>
<?php endif; ?>

<script>
// Load full items safely encoded
const ITEMS = <?php echo json_encode($itemsList, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
const UNITS = <?php echo json_encode($allUnits); ?>;

<?php if (!$editMode): ?>
document.getElementById('prodDate').value = new Date().toISOString().split('T')[0];
<?php endif; ?>

let rowCounter = 0;
function unitOptions(selected){
    return UNITS.map(u => `<option value="${u.unit_name}" ${u.unit_name===selected?'selected':''}>${u.unit_name}</option>`).join('');
}

function addItemRow(){
    rowCounter++;
    const id = rowCounter;
    const tbody = document.getElementById('itemsTbody');
    const tr = document.createElement('tr');
    tr.id = 'row-' + id;
    
    const deptSelect = document.getElementById('prodDepartmentSelect');
    let deptName = 'item';
    if(deptSelect && deptSelect.selectedIndex >= 0) {
        deptName = deptSelect.options[deptSelect.selectedIndex].text.trim();
    }

    tr.innerHTML = `
        <td style="text-align: center; color:#64748b; font-weight:600;">${document.querySelectorAll('#itemsTbody tr').length + 1}</td>
        <td style="position:relative;">
            <input type="text" class="item-name-input" placeholder="Search ${deptName}..." autocomplete="off"
                   oninput="filterItems(${id}, this.value)" 
                   onfocus="filterItems(${id}, this.value)"
                   onclick="filterItems(${id}, this.value)">
            <input type="hidden" class="item-id-input" name="item_id[]">
            <input type="hidden" class="item-name-hidden" name="item_name[]">
            <div class="item-dropdown" id="itemDd-${id}"></div>
        </td>
        <td><input type="number" step="0.01" class="qty-input" name="qty[]" value="0" oninput="calcRow(${id})" onfocus="if(this.value==='0')this.value='';"></td>
        <td><select class="unit-input" name="unit[]">${unitOptions('PCS')}</select></td>
        <td><input type="number" step="0.01" class="item-rate-input" name="rate[]" value="0" oninput="calcRow(${id})" onfocus="if(this.value==='0')this.value='';"></td>
        <td><input type="number" step="0.01" class="damage-input" name="damage_qty[]" value="0" oninput="calcRow(${id})" onfocus="if(this.value==='0')this.value='';"></td>
        <td class="row-amount" id="amt-${id}">0.00</td>
        <td class="damage-amount" id="damageAmt-${id}">0.00</td>
        <td style="text-align: center;"><button type="button" class="del-row-btn" onclick="removeRow(${id})">✕</button></td>
    `;
    tbody.appendChild(tr);
}

function filterItems(id, q){
    const dd = document.getElementById('itemDd-' + id);
    if (!dd) return;

    q = (q || '').toLowerCase();
    
    const deptSelect = document.getElementById('prodDepartmentSelect');
    const selectedDeptId = deptSelect ? String(deptSelect.value) : '';
    let selectedDeptName = '';
    if (deptSelect && deptSelect.selectedIndex >= 0) {
        selectedDeptName = deptSelect.options[deptSelect.selectedIndex].text.trim().toLowerCase();
    }
    
    const filtered = ITEMS.filter(it => {
        const matchesName = (it.item_name || '').toLowerCase().includes(q);
        const itemDeptId = (it.department_id === null || it.department_id === undefined) ? "" : String(it.department_id);
        const itemDeptName = (it.department_name || '').trim().toLowerCase();
        
        // Match conditions: 
        // 1. Unassigned/NULL items show for everyone (like generic tape/rubber)
        // 2. Or the Department ID matches exactly.
        // 3. Or the Text Name of the Department matches exactly (prevents duplicate packing DB bugs)
        const matchesDept = (itemDeptId === "" || itemDeptId === "0" || itemDeptId === selectedDeptId || itemDeptName === selectedDeptName);
        
        return matchesName && matchesDept;
    });
    
    if (filtered.length === 0) {
        dd.innerHTML = `<div class="item-dd-row" style="color:#94a3b8; justify-content:center; cursor:default; pointer-events:none;">No matching items found</div>`;
    } else {
        dd.innerHTML = filtered.map(it => 
            `<div class="item-dd-row" onclick="selectItemById(${id}, ${it.id})">
                <span>${it.item_name}</span><span style="color:#10b981; font-weight:700;">₹${it.sale_price}</span>
            </div>`
        ).join('');
    }
    
    // Assure z-index handles the layering over the next table row
    document.querySelectorAll('#itemsTbody tr').forEach(tr => tr.style.zIndex = '1');
    const currentRow = document.getElementById('row-' + id);
    if (currentRow) currentRow.style.zIndex = '9999';
    
    dd.classList.add('open');
}

function selectItemById(rowId, itemId) {
    const it = ITEMS.find(i => String(i.id) === String(itemId));
    if(it) selectItem(rowId, it);
}

function filterAllOpenRowsForDepartment(){
    const deptSelect = document.getElementById('prodDepartmentSelect');
    if(!deptSelect) return;
    
    const newDeptId = String(deptSelect.value);
    let newDeptName = '';
    let newDeptNameRaw = 'item';
    if (deptSelect.selectedIndex >= 0) {
        newDeptName = deptSelect.options[deptSelect.selectedIndex].text.trim().toLowerCase();
        newDeptNameRaw = deptSelect.options[deptSelect.selectedIndex].text.trim();
    }

    document.querySelectorAll('#itemsTbody tr').forEach(tr => {
        const rowDeptId = tr.dataset.itemDeptId || "";
        const rowDeptName = (tr.dataset.itemDeptName || "").trim().toLowerCase();
        const nameInput = tr.querySelector('.item-name-input');
        
        // Auto-wipe row if it violates both ID and Name
        if (rowDeptId !== "" && rowDeptId !== "null" && rowDeptId !== "0" && rowDeptId !== newDeptId && rowDeptName !== newDeptName) {
            if(nameInput && nameInput.value !== '') {
                nameInput.value = '';
                tr.querySelector('.item-name-hidden').value = '';
                tr.querySelector('.item-id-input').value = '';
                tr.querySelector('.item-rate-input').value = 0;
                tr.dataset.itemDeptId = '';
                tr.dataset.itemDeptName = '';
                calcRow(tr.id.replace('row-', ''));
            }
        }
        
        if (nameInput) nameInput.placeholder = 'Search ' + newDeptNameRaw + '...';
    });

    document.querySelectorAll('.item-dropdown.open').forEach(dd => {
        const rowId = dd.id.replace('itemDd-', '');
        const input = document.querySelector('#row-' + rowId + ' .item-name-input');
        if (input) filterItems(rowId, input.value);
    });
}

function selectItem(id, it){
    const tr = document.getElementById('row-' + id);
    tr.querySelector('.item-name-input').value = it.item_name;
    tr.querySelector('.item-id-input').value = it.id;
    tr.querySelector('.item-name-hidden').value = it.item_name;
    tr.querySelector('.item-rate-input').value = it.sale_price || 0;
    if (it.unit) tr.querySelector('.unit-input').value = it.unit;
    
    tr.dataset.itemDeptId = (it.department_id === null || it.department_id === undefined) ? "" : String(it.department_id); 
    tr.dataset.itemDeptName = it.department_name || "";
    
    document.getElementById('itemDd-' + id).classList.remove('open');
    calcRow(id);
}

document.addEventListener('click', function(e){
    if (!e.target.closest('td')) {
        document.querySelectorAll('.item-dropdown').forEach(d => d.classList.remove('open'));
    }
});

function removeRow(id){
    document.getElementById('row-' + id).remove();
    const rows = document.querySelectorAll('#itemsTbody tr');
    rows.forEach((tr, idx) => {
        tr.querySelector('td:first-child').textContent = idx + 1;
    });
    calcTotals();
}

function calcRow(id){
    const tr = document.getElementById('row-' + id);
    tr.querySelector('.item-name-hidden').value = tr.querySelector('.item-name-input').value;

    const qty = parseFloat(tr.querySelector('.qty-input').value) || 0;
    const damageQty = parseFloat(tr.querySelector('.damage-input').value) || 0;
    const rate = parseFloat(tr.querySelector('.item-rate-input').value) || 0;

    const amt = qty * rate;
    const damageAmt = damageQty * rate;

    tr.querySelector('#amt-' + id).textContent = amt.toFixed(2);
    tr.querySelector('#damageAmt-' + id).textContent = damageAmt.toFixed(2);
    tr.dataset.amt = amt.toFixed(2);
    tr.dataset.damageAmt = damageAmt.toFixed(2);

    calcTotals();
}

function calcTotals(){
    let totQty=0, totDamageQty=0, totAmt=0, totDamageAmt=0;
    document.querySelectorAll('#itemsTbody tr').forEach(tr => {
        totQty += parseFloat(tr.querySelector('.qty-input')?.value) || 0;
        totDamageQty += parseFloat(tr.querySelector('.damage-input')?.value) || 0;
        totAmt += parseFloat(tr.dataset.amt) || 0;
        totDamageAmt += parseFloat(tr.dataset.damageAmt) || 0;
    });
    document.getElementById('totalQty').textContent = totQty;
    document.getElementById('totalDamageQty').textContent = totDamageQty;
    document.getElementById('totalAmount').textContent = totAmt.toFixed(2);
    document.getElementById('totalDamageAmount').textContent = totDamageAmt.toFixed(2);

    document.getElementById('hiddenTotalQty').value = totQty;
    document.getElementById('hiddenTotalAmount').value = totAmt.toFixed(2);
    document.getElementById('hiddenTotalDamageQty').value = totDamageQty;
    document.getElementById('hiddenTotalDamageAmount').value = totDamageAmt.toFixed(2);
}

function showFileName(input, spanId){
    document.getElementById(spanId).textContent = input.files[0] ? '✓ ' + input.files[0].name : '';
}

function previewAttachedImage(input, imgId){
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e){
            const img = document.getElementById(imgId);
            img.src = e.target.result;
            img.style.display = 'inline-block';
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function updateSingleItemName() {
    const select = document.getElementById('prodDepartmentSelect');
    const hidden = document.getElementById('costProductNameHidden');
    if (select && hidden && select.selectedIndex >= 0) {
        hidden.value = select.options[select.selectedIndex].text.trim();
    }
}
// Run on load
document.addEventListener('DOMContentLoaded', function() {
    updateSingleItemName();
    // Also copy top Qty value to hiddenQtySingle on load if it's prefilled
    const qtyInput = document.getElementById('hiddenTotalQty');
    const hiddenQty = document.getElementById('hiddenQtySingle');
    if (qtyInput && hiddenQty) {
        hiddenQty.value = qtyInput.value;
    }
});
</script>
</body>
</html>
