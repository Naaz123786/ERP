<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('purchase');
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
$activePage = 'purchase';

// ══════════════════════════════════════════════
// EDIT MODE — if ?id=X is present, load that existing expense
// ══════════════════════════════════════════════
$editMode = false;
$duplicateMode = false;
$existingExp = null;
$existingItems = [];

if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
    $editId = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT ex.*, p.party_name FROM expenses ex LEFT JOIN parties p ON p.id = ex.party_id WHERE ex.id = ? AND ex.company_id = ?");
    $stmt->execute([$editId, $company_id]);
    $existingExp = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingExp) {
        $editMode = true;
        $stmt = $pdo->prepare("SELECT * FROM expense_items WHERE expense_id = ?");
        $stmt->execute([$editId]);
        $existingItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} elseif (isset($_GET['duplicate']) && (int)$_GET['duplicate'] > 0) {
    $dupId = (int)$_GET['duplicate'];
    $stmt = $pdo->prepare("SELECT ex.*, p.party_name FROM expenses ex LEFT JOIN parties p ON p.id = ex.party_id WHERE ex.id = ? AND ex.company_id = ?");
    $stmt->execute([$dupId, $company_id]);
    $existingExp = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingExp) {
        $duplicateMode = true;
        $stmt = $pdo->prepare("SELECT * FROM expense_items WHERE expense_id = ?");
        $stmt->execute([$dupId]);
        $existingItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
$prefillMode = $editMode || $duplicateMode;

// ── Next expense number ──
$stmt = $pdo->prepare("SELECT COUNT(*) FROM expenses WHERE company_id = ?");
$stmt->execute([$company_id]);
$nextExpenseNum = $editMode ? $existingExp['expense_no'] : $stmt->fetchColumn() + 1;

// ── Expense categories ──
$stmt = $pdo->prepare("SELECT id, category_name, category_type FROM expense_categories WHERE company_id = ? ORDER BY category_name ASC");
$stmt->execute([$company_id]);
$expenseCategories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Payment types (Cash + company custom bank accounts) ──
$stmt = $pdo->prepare("SELECT type_name FROM payment_types WHERE company_id = ? ORDER BY type_name ASC");
$stmt->execute([$company_id]);
$customPaymentTypes = $stmt->fetchAll(PDO::FETCH_COLUMN);

// ── Parties (only relevant when GST is ON) ──
$stmt = $pdo->prepare("SELECT id, party_name, phone_number FROM parties WHERE company_id = ? ORDER BY party_name ASC");
$stmt->execute([$company_id]);
$parties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Items for autocomplete ──
$stmt = $pdo->prepare("SELECT id, item_name, unit, sale_price, tax_rate FROM items WHERE company_id = ? ORDER BY item_name ASC");
$stmt->execute([$company_id]);
$itemsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Units ──
$stmt = $pdo->prepare("SELECT unit_name, unit_short FROM units WHERE company_id = ? ORDER BY unit_name ASC");
$stmt->execute([$company_id]);
$customUnits = $stmt->fetchAll(PDO::FETCH_ASSOC);
$builtInUnits = [
    ['unit_name'=>'BAGS','unit_short'=>'BAG'], ['unit_name'=>'BOTTLES','unit_short'=>'BTL'],
    ['unit_name'=>'BOX','unit_short'=>'BOX'], ['unit_name'=>'PCS','unit_short'=>'PCS'],
    ['unit_name'=>'KG','unit_short'=>'KG'], ['unit_name'=>'LITRE','unit_short'=>'LTR'],
    ['unit_name'=>'NONE','unit_short'=>'NONE'],
];
$allUnits = array_merge($builtInUnits, $customUnits);

$taxRates = ['NONE','GST@0%','GST@5%','GST@12%','GST@18%','GST@28%'];
$indianStates = [
    'Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat',
    'Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh',
    'Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab',
    'Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh',
    'Uttarakhand','West Bengal','Delhi','Jammu and Kashmir','Ladakh','Puducherry'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?php echo $editMode ? 'Edit' : 'New'; ?> Expense — Successworks</title>
<link href="theme.css?v=20260715" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime(__DIR__ . '/app-layout.css'); ?>" rel="stylesheet">
<style>
    .inv-page{max-width:1180px;margin:0 auto;background:#fff;border:1px solid var(--border);border-radius:10px;overflow:hidden;}
    .inv-topbar{display:flex;align-items:center;justify-content:space-between;padding:14px 24px;border-bottom:1px solid var(--border);}
    .inv-title-row{display:flex;align-items:center;gap:18px;}
    .inv-title-row h2{font-size:16px;font-weight:800;margin:0;}

    .gst-toggle-wrap{display:flex;align-items:center;gap:8px;font-size:12.5px;color:var(--muted);font-weight:600;}
    .gst-switch{position:relative;width:38px;height:20px;background:#d1d9e6;border-radius:10px;cursor:pointer;transition:background .2s;}
    .gst-switch.on{background:#1976d2;}
    .gst-switch .knob{position:absolute;top:2px;left:2px;width:16px;height:16px;background:#fff;border-radius:50%;transition:transform .2s;}
    .gst-switch.on .knob{transform:translateX(18px);}

    .inv-body{padding:22px 24px;}
    .inv-header-grid{display:grid;grid-template-columns:1fr 1fr;gap:30px;margin-bottom:20px;}
    .customer-box{position:relative;}
    .customer-box label{font-size:11px;color:var(--muted);font-weight:600;}
    .customer-box label.req::after{content:' *';color:var(--red);}
    .cust-select-wrap{position:relative;flex:1;}
    .cust-select-wrap input{width:100%;padding:8px 30px 8px 2px;cursor:pointer;background:transparent;
        border:none;border-bottom:1.5px solid #d8dfec;border-radius:0;}
    .cust-select-wrap input:focus{border-bottom-color:var(--blue);box-shadow:none;}
    .cust-select-wrap::after{content:'▾';position:absolute;right:8px;top:8px;color:var(--muted);pointer-events:none;font-size:12px;}
    .cust-input-row{display:flex;gap:10px;margin-top:5px;}
    .cust-input-row input{flex:1;}
    .party-dropdown{position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid var(--border);
        border-radius:8px;box-shadow:0 8px 24px rgba(20,40,80,.12);z-index:50;max-height:260px;overflow-y:auto;margin-top:4px;display:none;}
    .party-dropdown.open{display:block;}
    .party-dd-header{padding:10px 14px;color:var(--blue);font-size:12.5px;font-weight:700;cursor:pointer;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:8px;}
    .party-dd-row{display:flex;justify-content:space-between;padding:9px 14px;cursor:pointer;font-size:13px;}
    .party-dd-row:hover{background:#f7f9fc;}
    .party-dd-row .pname{font-weight:600;}
    .party-dd-row .pphone{font-size:10.5px;color:var(--muted);display:block;}

    .cat-box{position:relative;}
    .cat-box label{font-size:11px;color:var(--muted);font-weight:600;}
    .cat-box label.req::after{content:' *';color:var(--red);}
    .cat-select-input{width:100%;padding:8px 30px 8px 2px;cursor:pointer;background:transparent;
        border:none;border-bottom:1.5px solid #d8dfec;border-radius:0;}
    .cat-select-input:focus{border-bottom-color:var(--blue);box-shadow:none;}
    .cat-box::after{content:'▾';position:absolute;right:8px;top:32px;color:var(--muted);pointer-events:none;font-size:12px;}

    .inv-meta{display:flex;flex-direction:column;gap:10px;align-items:flex-end;}
    .inv-meta-row{display:flex;align-items:center;gap:14px;font-size:12.5px;}
    .inv-meta-row label{color:var(--muted);min-width:110px;text-align:right;}
    .inv-meta-row input, .inv-meta-row select{width:160px;border:none;border-bottom:1.5px solid #d8dfec;
        border-radius:0;background:transparent;padding:7px 4px;}
    .inv-meta-row input:focus, .inv-meta-row select:focus{border-bottom-color:var(--blue);box-shadow:none;}

    .table-responsive-wrapper {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    .inv-table{width:100%;min-width:820px;table-layout:fixed;border-collapse:collapse;font-size:12.5px;margin-bottom:6px;}
    .inv-table th{background:#f7f9fc;padding:9px 10px;text-align:left;font-size:10.5px;text-transform:uppercase;color:var(--muted);font-weight:700;border-bottom:1px solid var(--border);}
    .inv-table td{padding:6px 8px;border-bottom:1px solid #f0f2f6;position:relative;}
    .inv-table input, .inv-table select{width:100%;border:1px solid var(--border);border-radius:5px;padding:6px 8px;font-size:12px;}
    .price-tax-select{margin-top:4px;font-size:10.5px !important;padding:4px 6px !important;color:var(--muted);}
    .inv-table input:focus, .inv-table select:focus{border-color:var(--blue);}
    .row-amount{font-weight:700;text-align:right;padding-right:10px !important;}
    .calc-mini{font-size:10.5px;color:var(--muted);text-align:right;padding-top:3px;font-variant-numeric:tabular-nums;}
    .del-row-btn{background:none;border:none;color:var(--red);cursor:pointer;font-size:14px;}
    .disc-col, .disc-col-hdr{transition:opacity .15s;}
    .no-gst .disc-col, .no-gst .disc-col-hdr{display:none;}

    .item-dropdown{position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid var(--border);
        border-radius:6px;box-shadow:0 8px 20px rgba(20,40,80,.12);z-index:60;max-height:200px;overflow-y:auto;display:none;}
    .item-dropdown.open{display:block;}
    .item-dd-row{padding:8px 12px;cursor:pointer;font-size:12px;display:flex;justify-content:space-between;}
    .item-dd-row:hover{background:#f7f9fc;}

    .add-row-btn{color:var(--blue);font-size:12.5px;font-weight:700;background:none;border:none;cursor:pointer;padding:8px 0;}
    .inv-totals-row{display:flex;justify-content:flex-end;gap:40px;padding:10px 8px;font-size:12.5px;font-weight:700;border-top:1px solid var(--border);}

    .inv-bottom-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;margin-top:22px;align-items:start;}
    .bottom-link-btn{background:#f7f9fc;border:1px solid var(--border);border-radius:8px;padding:11px 14px;font-size:12px;color:var(--muted);
        cursor:pointer;display:flex;align-items:center;gap:8px;font-weight:600;}
    .bottom-link-btn:hover{border-color:var(--blue);color:var(--blue);}
    .add-payment-link{color:var(--blue);font-size:12px;font-weight:600;cursor:pointer;margin-top:8px;display:inline-block;}
    .add-payment-link:hover{text-decoration:underline;}

    .round-total-box{display:flex;flex-direction:column;align-items:flex-end;gap:10px;}
    .round-off-row{display:flex;align-items:center;gap:10px;font-size:12.5px;}
    .round-off-row input[type=text]{width:80px;text-align:right;}
    .final-total-row{display:flex;align-items:center;gap:14px;}
    .final-total-row label{font-weight:700;font-size:13px;}
    .final-total-row input{width:140px;text-align:right;font-weight:800;font-size:14px;color:var(--blue);border:1px solid var(--border);border-radius:6px;padding:8px 10px;}

    .inv-footer{display:flex;justify-content:flex-end;gap:10px;padding:16px 24px;border-top:1px solid var(--border);}

    .am-modal-backdrop{display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:9999;align-items:center;justify-content:center;}
    .am-modal-backdrop.open{display:flex;}
    .am-modal-box{background:#fff;border-radius:12px;width:100%;max-width:420px;overflow:hidden;box-shadow:0 10px 25px rgba(0,0,0,.1);}
    .am-modal-hdr{padding:16px 20px;border-bottom:1px solid #edf2f7;display:flex;justify-content:space-between;align-items:center;}
    .am-modal-hdr h3{margin:0;font-size:16px;font-weight:700;color:#1a202c;}
    .am-modal-hdr .close-x{font-size:20px;color:#a0aec0;cursor:pointer;border:none;background:transparent;}
    .am-modal-bdy{padding:20px;}
    .am-modal-bdy input, .am-modal-bdy select{width:100%;padding:9px 12px;border:1px solid var(--border);border-radius:6px;font-size:13px;margin-bottom:12px;}
    .am-modal-ftr{padding:14px 20px;background:#f7fafc;border-top:1px solid #edf2f7;display:flex;justify-content:flex-end;gap:12px;}

    /* MOBILE FIX: collapse multi-column form grids to single column so fields
       and labels never get cut off / squeezed on phone-width screens (APK/TWA). */
    @media screen and (max-width: 768px) {
        .inv-header-grid,.inv-bottom-grid { grid-template-columns: 1fr !important; gap: 16px !important; }
        .left-col { border-right: none !important; padding-right: 0 !important; border-bottom: 1px dashed #e0e0e0; padding-bottom: 20px; margin-bottom: 10px; }
        .form-footer { flex-wrap: wrap; }
    }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Purchase &amp; Expense &gt; Expense &gt; <?php echo $editMode ? 'Edit' : 'New'; ?></div>
            <div class="topbar-actions">
                <a href="expenses_list.php" class="btn btn-outline">← Back to List</a>
            </div>
        </div>

        <div class="content">
        <div class="inv-page" id="pageWrap">

            <form id="expenseForm" action="save_expense.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="expense_id" value="<?php echo $editMode ? $existingExp['id'] : ''; ?>">
                <input type="hidden" name="is_gst" id="isGstInput" value="<?php echo ($prefillMode && !empty($existingExp['is_gst'])) ? '1' : '0'; ?>">
                <input type="hidden" name="category_id" id="categoryIdInput" value="<?php echo $prefillMode ? $existingExp['category_id'] : ''; ?>">

                <div class="inv-topbar">
                    <div class="inv-title-row">
                        <h2>Expense<?php echo $editMode ? ' — Edit' : ''; ?></h2>
                    </div>
                    <div class="gst-toggle-wrap">
                        GST
                        <div class="gst-switch <?php echo ($prefillMode && !empty($existingExp['is_gst'])) ? 'on' : ''; ?>" id="gstSwitch" onclick="toggleGst()">
                            <div class="knob"></div>
                        </div>
                    </div>
                </div>

                <div class="inv-body">
                    <div class="inv-header-grid">
                        <!-- LEFT COLUMN: Party (GST only) + Category -->
                        <div>
                            <div class="customer-box" id="partyBox" style="<?php echo (!$prefillMode || empty($existingExp['is_gst'])) ? 'display:none;' : ''; ?> margin-bottom:18px;">
                                <label>Search by Name/Phone</label>
                                <div class="cust-input-row">
                                    <div class="cust-select-wrap">
                                        <input type="text" id="customerSearch" placeholder="Search by Name/Phone" autocomplete="off"
                                               value="<?php echo $prefillMode ? htmlspecialchars($existingExp['party_name'] ?? '') : ''; ?>"
                                               oninput="filterParties(this.value)" onfocus="showPartyDropdown()">
                                    </div>
                                </div>
                                <input type="hidden" name="party_id" id="partyIdInput" value="<?php echo $prefillMode ? ($existingExp['party_id'] ?? '') : ''; ?>">

                                <div class="party-dropdown" id="partyDropdown">
                                    <div id="partyDdRows"></div>
                                </div>
                            </div>

                            <div class="cat-box">
                                <label class="req">Expense Category</label>
                                <input type="text" id="categorySearch" class="cat-select-input" placeholder="Select Expense Category" autocomplete="off" readonly
                                       value="<?php
                                            if ($prefillMode) {
                                                foreach ($expenseCategories as $c) { if ($c['id'] == $existingExp['category_id']) { echo htmlspecialchars($c['category_name']); break; } }
                                            }
                                       ?>"
                                       onclick="showCategoryDropdown()">
                                <div class="party-dropdown" id="categoryDropdown">
                                    <div class="party-dd-header" onclick="openCategoryModal()">➕ Add Expense Category</div>
                                    <div id="categoryDdRows"></div>
                                </div>
                            </div>
                        </div>

                        <!-- RIGHT COLUMN: Expense No / Date / State of supply -->
                        <div class="inv-meta">
                            <div class="inv-meta-row">
                                <label>Expense No</label>
                                <input type="text" name="expense_no" value="<?php echo htmlspecialchars($existingExp['expense_no'] ?? $nextExpenseNum); ?>">
                            </div>
                            <div class="inv-meta-row">
                                <label>Date</label>
                                <input type="date" name="expense_date" id="expenseDate" value="<?php echo $editMode ? $existingExp['expense_date'] : ''; ?>">
                            </div>
                            <div class="inv-meta-row" id="stateBox" style="<?php echo (!$prefillMode || empty($existingExp['is_gst'])) ? 'display:none;' : ''; ?>">
                                <label>State of supply</label>
                                <select name="state_of_supply">
                                    <option value="">Select</option>
                                    <?php foreach ($indianStates as $st): ?>
                                        <option <?php echo ($prefillMode && ($existingExp['state_of_supply'] ?? '') === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- ITEMS TABLE -->
                    <div class="table-responsive-wrapper">
                    <table class="inv-table" id="itemsTable">
                        <thead>
                            <tr>
                                <th style="width:26px;">#</th>
                                <th style="width:28%;">Item</th>
                                <th style="width:8%;">Qty</th>
                                <th style="width:10%;">Unit</th>
                                <th style="width:14%;">Price/Unit</th>
                                <th style="width:13%;" class="disc-col-hdr">Discount</th>
                                <th style="width:16%;">Tax</th>
                                <th style="width:11%;">Amount</th>
                                <th style="width:24px;"></th>
                            </tr>
                        </thead>
                        <tbody id="itemsTbody"></tbody>
                    </table>
                    </div>
                    <button type="button" class="add-row-btn" onclick="addItemRow()">+ ADD ROW</button>

                    <div class="inv-totals-row">
                        <span>Total Qty: <span id="totalQty">0</span></span>
                        <span class="disc-col">Discount: ₹<span id="totalDiscount">0</span></span>
                        <span>Tax: ₹<span id="totalTax">0</span></span>
                        <span>Amount: ₹<span id="totalAmount">0</span></span>
                    </div>

                    <!-- BOTTOM SECTION -->
                    <div class="inv-bottom-grid">
                        <div>
                            <label style="font-size:11px;color:var(--muted);font-weight:600;">Payment Type</label>
                            <select name="payment_type" id="paymentTypeSelect">
                                <option value="Cash" <?php echo ($prefillMode && ($existingExp['payment_type'] ?? '')==='Cash') ? 'selected' : ''; ?>>Cash</option>
                                <option value="Cheque" <?php echo ($prefillMode && ($existingExp['payment_type'] ?? '')==='Cheque') ? 'selected' : ''; ?>>Cheque</option>
                                <?php foreach ($customPaymentTypes as $pt): ?>
                                    <option <?php echo ($prefillMode && ($existingExp['payment_type'] ?? '')===$pt) ? 'selected' : ''; ?>><?php echo htmlspecialchars($pt); ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="add-payment-link" onclick="openPaymentTypeModal()">+ Add Payment type</div>
                        </div>

                        <div style="display:flex;flex-direction:column;gap:10px;">
                            <label class="bottom-link-btn" for="descToggle">📝 Add Description</label>
                            <textarea name="description" id="descArea" style="display:none;border:1px solid var(--border);border-radius:6px;padding:8px;font-size:12px;" rows="3" placeholder="Expense description..."><?php echo $prefillMode ? htmlspecialchars($existingExp['description'] ?? '') : ''; ?></textarea>
                            <input type="checkbox" id="descToggle" style="display:none;" onchange="document.getElementById('descArea').style.display=this.checked?'block':'none'">

                            <label class="bottom-link-btn" for="imgInput">📷 <span id="imgBtnLabel"><?php echo ($editMode && !empty($existingExp['image_path'])) ? 'Change Image' : 'Add Image'; ?></span></label>
                            <input type="file" name="expense_image" id="imgInput" accept="image/*" style="display:none;" onchange="showFileName(this,'imgFileName');previewAttachedImage(this,'imgPreview')">
                            <span id="imgFileName" style="font-size:11px;color:var(--green);"></span>
                            <?php if ($editMode && !empty($existingExp['image_path'])): ?>
                                <a href="<?php echo htmlspecialchars($existingExp['image_path']); ?>" target="_blank">
                                    <img id="imgPreview" src="<?php echo htmlspecialchars($existingExp['image_path']); ?>" style="width:64px;height:64px;object-fit:cover;border-radius:6px;border:1px solid var(--border);">
                                </a>
                            <?php else: ?>
                                <img id="imgPreview" src="" style="display:none;width:64px;height:64px;object-fit:cover;border-radius:6px;border:1px solid var(--border);">
                            <?php endif; ?>

                            <label class="bottom-link-btn" for="docInput">📄 <?php echo ($editMode && !empty($existingExp['document_path'])) ? 'Change Document' : 'Add Document'; ?></label>
                            <input type="file" name="expense_document" id="docInput" style="display:none;" onchange="showFileName(this,'docFileName')">
                            <span id="docFileName" style="font-size:11px;color:var(--green);"></span>
                            <?php if ($editMode && !empty($existingExp['document_path'])): ?>
                                <a href="<?php echo htmlspecialchars($existingExp['document_path']); ?>" target="_blank" style="font-size:11px;color:var(--blue);font-weight:700;">✓ Current document (click to view)</a>
                            <?php endif; ?>
                        </div>

                        <div class="round-total-box">
                            <div class="final-total-row" id="cgstRow" style="display:none;">
                                <label>CGST</label>
                                <input type="text" id="cgstAmt" readonly style="background:#f7f9fc;">
                            </div>
                            <div class="final-total-row" id="sgstRow" style="display:none;">
                                <label>SGST</label>
                                <input type="text" id="sgstAmt" readonly style="background:#f7f9fc;">
                            </div>
                            <div class="final-total-row" id="igstRow" style="display:none;">
                                <label>IGST</label>
                                <input type="text" id="igstAmt" readonly style="background:#f7f9fc;">
                            </div>
                            <div class="round-off-row">
                                <input type="checkbox" id="roundOffCheck" checked onchange="calcTotals()">
                                <label for="roundOffCheck">Round Off</label>
                                <input type="text" id="roundOffAmt" readonly style="background:#f7f9fc;">
                            </div>
                            <div class="final-total-row">
                                <label>Total</label>
                                <input type="number" step="0.01" id="finalTotal" value="<?php echo $prefillMode ? htmlspecialchars($existingExp['total_amount']) : ''; ?>" oninput="handleManualTotal(this.value)">
                            </div>

                            <input type="hidden" name="subtotal" id="hiddenSubtotal" value="<?php echo $prefillMode ? htmlspecialchars($existingExp['subtotal']) : ''; ?>">
                            <input type="hidden" name="discount_total" id="hiddenDiscountTotal" value="<?php echo $prefillMode ? htmlspecialchars($existingExp['discount_total']) : ''; ?>">
                            <input type="hidden" name="tax_total" id="hiddenTaxTotal" value="<?php echo $prefillMode ? htmlspecialchars($existingExp['tax_total']) : ''; ?>">
                            <input type="hidden" name="round_off" id="hiddenRoundOff" value="<?php echo $prefillMode ? htmlspecialchars($existingExp['round_off']) : ''; ?>">
                            <input type="hidden" name="final_total" id="hiddenFinalTotal" value="<?php echo $prefillMode ? htmlspecialchars($existingExp['total_amount']) : ''; ?>">
                        </div>
                    </div>
                </div>

                <div class="inv-footer">
                    <button type="button" class="btn btn-outline" onclick="submitForPrint()">🖨 Print</button>
                    <button type="submit" name="action" value="save" class="btn btn-blue">Save</button>
                </div>
            </form>
        </div>
        </div>
    </div>
</div>

<!-- ── Add Expense Category modal ── -->
<div class="am-modal-backdrop" id="categoryModal">
    <div class="am-modal-box">
        <div class="am-modal-hdr">
            <h3>Add Expense Category</h3>
            <button class="close-x" onclick="closeCategoryModal()">&times;</button>
        </div>
        <div class="am-modal-bdy">
            <input type="text" id="newCategoryName" placeholder="Category Name (e.g. Internet Bill)">
        </div>
        <div class="am-modal-ftr">
            <button type="button" class="btn btn-outline" onclick="closeCategoryModal()">Cancel</button>
            <button type="button" class="btn btn-blue" onclick="saveNewCategory()">Save</button>
        </div>
    </div>
</div>

<!-- ── Add Payment Type modal ── -->
<div class="am-modal-backdrop" id="paymentTypeModal">
    <div class="am-modal-box">
        <div class="am-modal-hdr">
            <h3>Add Payment Type</h3>
            <button class="close-x" onclick="closePaymentTypeModal()">&times;</button>
        </div>
        <div class="am-modal-bdy">
            <input type="text" id="newPaymentTypeName" placeholder="Account Display Name (e.g. HDFC Bank)">
            <input type="number" id="newPaymentOpeningBal" placeholder="Opening Balance" value="0">
        </div>
        <div class="am-modal-ftr">
            <button type="button" class="btn btn-outline" onclick="closePaymentTypeModal()">Cancel</button>
            <button type="button" class="btn btn-blue" onclick="saveNewPaymentType()">Save</button>
        </div>
    </div>
</div>

<script src="tax-calc.js"></script>
<script>
const PARTIES = <?php echo json_encode($parties); ?>;
const ITEMS   = <?php echo json_encode($itemsList); ?>;
const UNITS   = <?php echo json_encode($allUnits); ?>;
const TAX_RATES = <?php echo json_encode($taxRates); ?>;
let CATEGORIES = <?php echo json_encode($expenseCategories); ?>;

<?php if (!$editMode): ?>
document.getElementById('expenseDate').value = new Date().toISOString().split('T')[0];
<?php endif; ?>

// ══════════════════════════════════════════════
// GST TOGGLE
// ══════════════════════════════════════════════
function toggleGst(){
    const sw = document.getElementById('gstSwitch');
    const isOn = sw.classList.toggle('on');
    document.getElementById('isGstInput').value = isOn ? '1' : '0';
    document.getElementById('partyBox').style.display = isOn ? 'block' : 'none';
    document.getElementById('stateBox').style.display = isOn ? 'flex' : 'none';
    document.getElementById('itemsTable').closest('.inv-page') ; // no-op safe check
    document.getElementById('pageWrap').classList.toggle('no-gst', !isOn);
}
<?php if (!$prefillMode): ?>
document.getElementById('pageWrap').classList.add('no-gst');
<?php else: ?>
document.getElementById('pageWrap').classList.toggle('no-gst', <?php echo empty($existingExp['is_gst']) ? 'true' : 'false'; ?>);
<?php endif; ?>

// ══════════════════════════════════════════════
// PARTY SEARCH / SELECT
// ══════════════════════════════════════════════
function renderPartyDropdown(list){
    const wrap = document.getElementById('partyDdRows');
    wrap.innerHTML = list.map(p =>
        `<div class="party-dd-row" onclick='selectParty(${JSON.stringify(p)})'>
            <div><span class="pname">${p.party_name}</span><span class="pphone">${p.phone_number||''}</span></div>
        </div>`
    ).join('') || '<div style="padding:14px;color:#8792a2;font-size:12px;text-align:center;">No parties found</div>';
}
function showPartyDropdown(){
    renderPartyDropdown(PARTIES);
    document.getElementById('partyDropdown').classList.add('open');
}
function filterParties(q){
    q = q.toLowerCase();
    const filtered = PARTIES.filter(p => p.party_name.toLowerCase().includes(q) || (p.phone_number||'').includes(q));
    renderPartyDropdown(filtered);
    document.getElementById('partyDropdown').classList.add('open');
}
function selectParty(p){
    document.getElementById('customerSearch').value = p.party_name;
    document.getElementById('partyIdInput').value = p.id;
    document.getElementById('partyDropdown').classList.remove('open');
}

// ══════════════════════════════════════════════
// EXPENSE CATEGORY SEARCH / SELECT / QUICK-ADD
// ══════════════════════════════════════════════
function renderCategoryDropdown(list){
    const wrap = document.getElementById('categoryDdRows');
    wrap.innerHTML = list.map(c =>
        `<div class="party-dd-row" onclick='selectCategory(${JSON.stringify(c)})'>
            <div><span class="pname">${c.category_name}</span></div>
        </div>`
    ).join('') || '<div style="padding:14px;color:#8792a2;font-size:12px;text-align:center;">No categories yet</div>';
}
function showCategoryDropdown(){
    renderCategoryDropdown(CATEGORIES);
    document.getElementById('categoryDropdown').classList.add('open');
}
function selectCategory(c){
    document.getElementById('categorySearch').value = c.category_name;
    document.getElementById('categoryIdInput').value = c.id;
    document.getElementById('categoryDropdown').classList.remove('open');
}
function openCategoryModal(){
    document.getElementById('categoryDropdown').classList.remove('open');
    document.getElementById('categoryModal').classList.add('open');
}
function closeCategoryModal(){
    document.getElementById('categoryModal').classList.remove('open');
    document.getElementById('newCategoryName').value = '';
}
function saveNewCategory(){
    const name = document.getElementById('newCategoryName').value.trim();
    if (!name) { alert('Please enter a category name.'); return; }
    const fd = new FormData();
    fd.append('category_name', name);
    fetch('add_expense_category.php', { method:'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.status === 'ok') {
                CATEGORIES.push({ id: data.id, category_name: data.name });
                selectCategory({ id: data.id, category_name: data.name });
                closeCategoryModal();
            } else {
                alert(data.message || 'Could not add category.');
            }
        });
}

// ══════════════════════════════════════════════
// ADD PAYMENT TYPE (real endpoint — add_payment_type.php)
// ══════════════════════════════════════════════
function openPaymentTypeModal(){ document.getElementById('paymentTypeModal').classList.add('open'); }
function closePaymentTypeModal(){
    document.getElementById('paymentTypeModal').classList.remove('open');
    document.getElementById('newPaymentTypeName').value = '';
    document.getElementById('newPaymentOpeningBal').value = '0';
}
function saveNewPaymentType(){
    const name = document.getElementById('newPaymentTypeName').value.trim();
    const bal  = document.getElementById('newPaymentOpeningBal').value || '0';
    if (!name) { alert('Please enter an account display name.'); return; }
    const fd = new FormData();
    fd.append('type_name', name);
    fd.append('opening_balance', bal);
    fd.append('as_of_date', new Date().toISOString().split('T')[0]);
    fetch('add_payment_type.php', { method:'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            const select = document.getElementById('paymentTypeSelect');
            const opt = document.createElement('option');
            opt.value = name; opt.textContent = name;
            select.appendChild(opt);
            select.value = name;
            closePaymentTypeModal();
        });
}

document.addEventListener('click', function(e){
    if (!e.target.closest('.customer-box') && !e.target.closest('.cat-box')) {
        document.getElementById('partyDropdown')?.classList.remove('open');
        document.getElementById('categoryDropdown')?.classList.remove('open');
    }
});

// ══════════════════════════════════════════════
// ITEM ROWS (same calc engine as Purchase)
// ══════════════════════════════════════════════
let rowCounter = 0;
function unitOptions(selected){
    return UNITS.map(u => `<option value="${u.unit_name}" ${u.unit_name===selected?'selected':''}>${u.unit_name}</option>`).join('');
}
function taxOptions(){
    return TAX_RATES.map(t => `<option value="${t}">${t}</option>`).join('');
}

function addItemRow(){
    rowCounter++;
    const id = rowCounter;
    const tbody = document.getElementById('itemsTbody');
    const tr = document.createElement('tr');
    tr.id = 'row-' + id;
    tr.innerHTML = `
        <td>${document.querySelectorAll('#itemsTbody tr').length + 1}</td>
        <td style="position:relative;">
            <input type="text" class="item-name-input" placeholder="Item / expense description" autocomplete="off"
                   oninput="filterItems(${id}, this.value)" onfocus="filterItems(${id}, this.value)">
            <input type="hidden" class="item-id-input" name="item_id[]">
            <input type="hidden" class="item-name-hidden" name="item_name[]">
            <div class="item-dropdown" id="itemDd-${id}"></div>
        </td>
        <td><input type="number" step="0.01" class="qty-input" name="qty[]" value="1" oninput="calcRow(${id})"></td>
        <td><select class="unit-input" name="unit[]">${unitOptions('NONE')}</select></td>
        <td>
            <input type="number" step="0.01" class="price-input" name="price_per_unit[]" value="0" oninput="calcRow(${id})">
            <select class="price-tax-select" name="price_tax_type[]" onchange="calcRow(${id})">
                <option>Without Tax</option>
                <option>With Tax</option>
            </select>
        </td>
        <td class="disc-col">
            <input type="number" step="0.01" class="disc-pct-input" name="discount_percent[]" placeholder="%" value="0" oninput="calcRow(${id})">
            <div class="calc-mini">₹<span class="disc-amt-display">0.00</span></div>
        </td>
        <td>
            <select class="tax-input" name="tax_rate[]" onchange="calcRow(${id})">${taxOptions()}</select>
            <div class="calc-mini">₹<span class="tax-amt-display">0.00</span></div>
        </td>
        <td class="row-amount" id="amt-${id}">0.00</td>
        <td><button type="button" class="del-row-btn" onclick="removeRow(${id})">✕</button></td>
    `;
    tbody.appendChild(tr);
}

function filterItems(id, q){
    const dd = document.getElementById('itemDd-' + id);
    q = q.toLowerCase();
    const filtered = ITEMS.filter(it => it.item_name.toLowerCase().includes(q));
    dd.innerHTML = filtered.map(it =>
        `<div class="item-dd-row" onclick='selectItem(${id}, ${JSON.stringify(it)})'>
            <span>${it.item_name}</span><span style="color:#8792a2">₹${it.sale_price}</span>
        </div>`
    ).join('') || `<div class="item-dd-row" style="color:#8792a2">Type a custom expense description</div>`;
    dd.classList.add('open');
}
function selectItem(id, it){
    const tr = document.getElementById('row-' + id);
    tr.querySelector('.item-name-input').value = it.item_name;
    tr.querySelector('.item-id-input').value = it.id;
    tr.querySelector('.item-name-hidden').value = it.item_name;
    tr.querySelector('.price-input').value = it.sale_price || 0;
    if (it.unit) tr.querySelector('.unit-input').value = it.unit;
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
    calcTotals();
}

function calcRow(id){
    const tr = document.getElementById('row-' + id);
    tr.querySelector('.item-name-hidden').value = tr.querySelector('.item-name-input').value;

    const qty = parseFloat(tr.querySelector('.qty-input').value) || 0;
    const price = parseFloat(tr.querySelector('.price-input').value) || 0;
    const priceTaxType = tr.querySelector('.price-tax-select').value;
    const discPct = parseFloat(tr.querySelector('.disc-pct-input').value) || 0;
    const taxRateStr = tr.querySelector('.tax-input').value;

    let taxPct = 0;
    const match = taxRateStr.match(/([\d.]+)%/);
    if (match) taxPct = parseFloat(match[1]);

    const gross = qty * price;
    const discAmt = gross * (discPct / 100);
    const afterDisc = gross - discAmt;

    let taxAmt, rowTotal;
    if (priceTaxType === 'With Tax') {
        const baseAmount = afterDisc / (1 + (taxPct / 100));
        taxAmt = afterDisc - baseAmount;
        rowTotal = afterDisc;
    } else {
        taxAmt = afterDisc * (taxPct / 100);
        rowTotal = afterDisc + taxAmt;
    }
    tr.querySelector('#amt-' + id).textContent = rowTotal.toFixed(2);
    tr.querySelector('.disc-amt-display').textContent = discAmt.toFixed(2);
    tr.querySelector('.tax-amt-display').textContent = taxAmt.toFixed(2);
    tr.dataset.discAmt = discAmt.toFixed(2);
    tr.dataset.taxAmt = taxAmt.toFixed(2);
    tr.dataset.rowTotal = rowTotal.toFixed(2);

    calcTotals();
}

function calcTotals(){
    let totalQty=0, totalDisc=0, totalTax=0, totalAmt=0;
    document.querySelectorAll('#itemsTbody tr').forEach(tr => {
        totalQty += parseFloat(tr.querySelector('.qty-input')?.value) || 0;
        totalDisc += parseFloat(tr.dataset.discAmt) || 0;
        totalTax += parseFloat(tr.dataset.taxAmt) || 0;
        totalAmt += parseFloat(tr.dataset.rowTotal) || 0;
    });

    // 🚀 Shared CGST/SGST/IGST split (tax-calc.js).
    applyTaxSplit('#itemsTbody');

    document.getElementById('totalQty').textContent = totalQty;
    document.getElementById('totalDiscount').textContent = totalDisc.toFixed(2);
    document.getElementById('totalTax').textContent = totalTax.toFixed(2);
    document.getElementById('totalAmount').textContent = totalAmt.toFixed(2);

    let roundOff = 0;
    let finalTotal = totalAmt;
    if (document.getElementById('roundOffCheck').checked){
        finalTotal = Math.round(totalAmt);
        roundOff = finalTotal - totalAmt;
    }
    document.getElementById('roundOffAmt').value = roundOff.toFixed(2);
    document.getElementById('finalTotal').value = finalTotal.toFixed(2);

    document.getElementById('hiddenSubtotal').value = totalAmt.toFixed(2);
    document.getElementById('hiddenDiscountTotal').value = totalDisc.toFixed(2);
    document.getElementById('hiddenTaxTotal').value = totalTax.toFixed(2);
    document.getElementById('hiddenRoundOff').value = roundOff.toFixed(2);
    document.getElementById('hiddenFinalTotal').value = finalTotal.toFixed(2);
}

function handleManualTotal(val){
    let num = parseFloat(val) || 0;
    document.getElementById('hiddenFinalTotal').value = num.toFixed(2);
    document.getElementById('hiddenSubtotal').value = num.toFixed(2);
}

function submitForPrint(){
    const form = document.getElementById('expenseForm');
    const actInput = document.createElement('input');
    actInput.type = 'hidden';
    actInput.name = 'action';
    actInput.value = 'print';
    form.appendChild(actInput);
    form.submit();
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

// Start with existing items (edit/duplicate mode) or two empty rows like Vyapar
const EXISTING_ITEMS = <?php echo json_encode($existingItems); ?>;

if (EXISTING_ITEMS.length > 0) {
    EXISTING_ITEMS.forEach(function(existingItem){
        addItemRow();
        const lastRow = document.querySelector('#itemsTbody tr:last-child');
        lastRow.querySelector('.item-name-input').value = existingItem.item_name || '';
        lastRow.querySelector('.item-name-hidden').value = existingItem.item_name || '';
        lastRow.querySelector('.item-id-input').value = existingItem.item_id || '';
        lastRow.querySelector('.qty-input').value = existingItem.qty || 0;
        lastRow.querySelector('.unit-input').value = existingItem.unit || 'NONE';
        lastRow.querySelector('.price-input').value = existingItem.price_per_unit || 0;
        lastRow.querySelector('.price-tax-select').value = existingItem.price_tax_type || 'Without Tax';
        lastRow.querySelector('.disc-pct-input').value = existingItem.discount_percent || 0;
        lastRow.querySelector('.tax-input').value = existingItem.tax_rate || 'NONE';
        calcRow(parseInt(lastRow.id.replace('row-', '')));
    });
} else {
    addItemRow();
    addItemRow();
}
</script>
</body>
</html>