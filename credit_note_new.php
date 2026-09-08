<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('sale');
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
$activePage = 'sale';

// ══════════════════════════════════════════════
// EDIT MODE
// ══════════════════════════════════════════════
$editMode = false;
$duplicateMode = false;
$existingSale = null;
$existingItems = [];

if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
    $editId = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT s.*, p.party_name FROM credit_notes s LEFT JOIN parties p ON p.id = s.party_id WHERE s.id = ? AND s.company_id = ?");
    $stmt->execute([$editId, $company_id]);
    $existingSale = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingSale) {
        $editMode = true;
        $stmt = $pdo->prepare("SELECT * FROM credit_note_items WHERE credit_note_id = ?");
        $stmt->execute([$editId]);
        $existingItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} elseif (isset($_GET['duplicate']) && (int)$_GET['duplicate'] > 0) {
    $dupId = (int)$_GET['duplicate'];
    $stmt = $pdo->prepare("SELECT s.*, p.party_name FROM credit_notes s LEFT JOIN parties p ON p.id = s.party_id WHERE s.id = ? AND s.company_id = ?");
    $stmt->execute([$dupId, $company_id]);
    $existingSale = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingSale) {
        $duplicateMode = true;
        $stmt = $pdo->prepare("SELECT * FROM credit_note_items WHERE credit_note_id = ?");
        $stmt->execute([$dupId]);
        $existingItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$prefillMode = $editMode || $duplicateMode;

// ── Next invoice number ──
$stmt = $pdo->prepare("SELECT COUNT(*) FROM credit_notes WHERE company_id = ?");
$stmt->execute([$company_id]);
$nextInvoiceNum = $editMode ? $existingSale['return_no'] : $stmt->fetchColumn() + 1;

// ── Parties ──
$stmt = $pdo->prepare("
    SELECT p.id, p.party_name, p.phone_number,
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM sales WHERE party_id = p.id),0) -
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM purchases WHERE party_id = p.id),0) AS net_balance
    FROM parties p WHERE p.company_id = ? ORDER BY p.party_name ASC
");
$stmt->execute([$company_id]);
$parties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Items ──
$stmt = $pdo->prepare("SELECT id, item_name, unit, sale_price, tax_rate FROM items WHERE company_id = ? ORDER BY item_name ASC");
$stmt->execute([$company_id]);
$itemsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Categories ──
$stmt = $pdo->prepare("SELECT category_name FROM categories WHERE company_id = ? ORDER BY category_name ASC");
$stmt->execute([$company_id]);
$customCategories = $stmt->fetchAll(PDO::FETCH_COLUMN);
$builtInCategories = ['Electronics', 'Textile', 'Grocery', 'Stationery', 'Other'];
$allCategories = array_unique(array_merge($builtInCategories, $customCategories));

// ── Next item code ──
$stmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE company_id = ?");
$stmt->execute([$company_id]);
$nextCodeNum = $stmt->fetchColumn() + 1;
$nextCode = 'ITM' . str_pad($nextCodeNum, 4, '0', STR_PAD_LEFT);

// ── Units ──
$stmt = $pdo->prepare("SELECT unit_name, unit_short FROM units WHERE company_id = ? ORDER BY unit_name ASC");
$stmt->execute([$company_id]);
$customUnits = $stmt->fetchAll(PDO::FETCH_ASSOC);

$builtInUnits = [
    ['unit_name'=>'BAGS','unit_short'=>'BAG'], ['unit_name'=>'BOTTLES','unit_short'=>'BTL'],
    ['unit_name'=>'BOX','unit_short'=>'BOX'], ['unit_name'=>'BUNDLES','unit_short'=>'BDL'],
    ['unit_name'=>'KG','unit_short'=>'KG'], ['unit_name'=>'PCS','unit_short'=>'PCS'],
    ['unit_name'=>'METER','unit_short'=>'MTR'], ['unit_name'=>'LITRE','unit_short'=>'LTR'],
];
$allUnits = array_merge($builtInUnits, $customUnits);

// ── Payment types (Cash/Cheque/Credit + every saved bank account,
// with UPI shown as its own separate selectable option). Self-
// contained here — no external include file — so this page can
// never break due to a missing/misplaced file.
$stmt = $pdo->prepare("SELECT type_name, upi_id, is_primary FROM payment_types WHERE company_id = ? ORDER BY is_primary DESC, type_name ASC");
$stmt->execute([$company_id]);
$paymentTypeRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$customPaymentTypes = array_column($paymentTypeRows, 'type_name');
$paymentTypesWithUpi = [];
foreach ($paymentTypeRows as $r) {
    $paymentTypesWithUpi[$r['type_name']] = trim($r['upi_id'] ?? '');
}

$taxRates = ['NONE','IGST@0%','GST@0%','IGST@0.25%','GST@0.25%','IGST@5%','GST@5%','IGST@12%','GST@12%','IGST@18%','GST@18%','IGST@28%','GST@28%'];
$indianStates = [
    'Andhra Pradesh','Arunachal Pradesh','Assam','Bihar','Chhattisgarh','Goa','Gujarat',
    'Haryana','Himachal Pradesh','Jharkhand','Karnataka','Kerala','Madhya Pradesh',
    'Maharashtra','Manipur','Meghalaya','Mizoram','Nagaland','Odisha','Punjab',
    'Rajasthan','Sikkim','Tamil Nadu','Telangana','Tripura','Uttar Pradesh',
    'Uttarakhand','West Bengal',
    'Andaman and Nicobar Islands','Chandigarh','Dadra and Nagar Haveli and Daman and Diu',
    'Delhi','Jammu and Kashmir','Ladakh','Lakshadweep','Puducherry'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?php echo $editMode ? 'Edit' : 'New'; ?> Credit Note — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css" rel="stylesheet">

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="tax-calc.js"></script>

<style>
    /* 🚀 FLATPICKR CALENDAR SHIELD (Bypasses Cache) */
    .flatpickr-calendar { z-index: 99999999 !important; font-family: inherit !important; padding-bottom: 10px !important; width: 320px !important; max-width: 95vw !important; box-sizing: border-box !important; }
    .flatpickr-months { min-height: 48px !important; display: flex !important; flex-wrap: nowrap !important; align-items: center !important; width: 100% !important; }
    .flatpickr-current-month { display: flex !important; flex-wrap: nowrap !important; align-items: center !important; justify-content: center !important; width: 100% !important; left: 0 !important; padding: 0 10px !important; }
    .flatpickr-current-month select.flatpickr-monthDropdown-months, .flatpickr-current-month input.cur-year { height: 36px !important; line-height: 36px !important; padding: 0 6px !important; margin: 0 !important; border: none !important; background: transparent !important; font-size: 15px !important; font-weight: 700 !important; color: inherit !important; vertical-align: middle !important; }
    .flatpickr-current-month select.flatpickr-monthDropdown-months { appearance: menulist !important; -webkit-appearance: menulist !important; flex: 1 !important; text-align: right !important; }
    .flatpickr-current-month input.cur-year { appearance: none !important; -webkit-appearance: none !important; pointer-events: none !important; user-select: none !important; padding-right: 24px !important; }
    .flatpickr-current-month .numInputWrapper { flex: 1 !important; height: 36px !important; min-width: 80px !important; vertical-align: middle !important; border: none !important; background: transparent !important; padding: 0 !important; margin: 0 !important; text-align: left !important; pointer-events: auto !important; }
    .flatpickr-current-month .numInputWrapper span.arrowUp, .flatpickr-current-month .numInputWrapper span.arrowDown { display: block !important; width: 24px !important; border: 1px solid rgba(0,0,0,0.05) !important; background: #f8fafc !important; }
    .flatpickr-current-month .numInputWrapper span.arrowUp { top: 0 !important; }
    .flatpickr-current-month .numInputWrapper span.arrowDown { top: 50% !important; }

    .inv-page{max-width:1180px;margin:0 auto;background:#fff;border:1px solid var(--border);border-radius:10px;overflow:hidden;}
    .inv-topbar{display:flex;align-items:center;justify-content:space-between;padding:14px 24px;border-bottom:1px solid var(--border);}
    .inv-title-row{display:flex;align-items:center;gap:18px;}
    .inv-title-row h2{font-size:16px;font-weight:800;margin:0;}

    .inv-body{padding:22px 24px;}
    .inv-header-grid{display:grid;grid-template-columns:1fr 1fr;gap:30px;margin-bottom:20px;}
    .customer-box{position:relative;}
    .customer-box label{font-size:11px;color:var(--muted);font-weight:600;}
    .customer-box label.req::after{content:' *';color:var(--red);}
    .cust-select-wrap{position:relative;flex:1;}
    .cust-select-wrap input{ width:100%; padding:8px 30px 8px 2px; cursor:pointer; background:transparent; border:none; border-bottom:1.5px solid #d8dfec; border-radius:0; }
    .cust-select-wrap input:focus{ border-bottom-color:var(--blue); box-shadow:none; }
    .cust-select-wrap::after{ content:'▾'; position:absolute; right:8px; top:8px; color:var(--muted); pointer-events:none; font-size:12px; }
    .cust-input-row #phoneNo{ border:none; border-bottom:1.5px solid #d8dfec; border-radius:0; padding:8px 2px; background:transparent; }
    .cust-input-row #phoneNo:focus{ border-bottom-color:var(--blue); box-shadow:none; }
    .cust-input-row{display:flex;gap:10px;margin-top:5px;}
    .cust-input-row input{flex:1;}
    
    /* 🚀 GLOBAL FIXED DROPDOWNS */
    .global-dropdown { position: fixed; background: #fff; border: 1px solid var(--border); border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,0.2); z-index: 999999; max-height: 260px; overflow-y: auto; display: none; flex-direction: column; }
    .party-dd-header, .item-dd-header { position: sticky; top: 0; z-index: 10; padding:12px 14px; color:var(--blue); font-size:13.5px; font-weight:700; cursor:pointer; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:8px; justify-content:center; background:#eff6ff; flex-shrink: 0; }
    .party-dd-row, .item-dd-row {display:flex;justify-content:space-between;padding:12px 14px;cursor:pointer;font-size:14px; border-bottom:1px solid #f1f5f9;}
    .party-dd-row:hover, .item-dd-row:hover {background:#f7f9fc;}
    .party-dd-row .pname{font-weight:600;}
    .party-dd-row .pphone{font-size:10.5px;color:var(--muted);display:block;}
    .party-dd-row .pbal{font-size:13px;font-weight:700;}

    .inv-meta{display:flex;flex-direction:column;gap:10px;align-items:flex-end;}
    .inv-meta-row{display:flex;align-items:center;gap:14px;font-size:12.5px; width:100%; justify-content:flex-end;}
    .inv-meta-row label{color:var(--muted);min-width:110px;text-align:right;}
    .inv-meta-row input, .inv-meta-row select{ width:100%; max-width:180px; min-width:150px; box-sizing:border-box; border:none; border-bottom:1.5px solid #d8dfec; border-radius:0; background:transparent; padding:7px 4px; }
    .inv-meta-row input:focus, .inv-meta-row select:focus{border-bottom-color:var(--blue);box-shadow:none;}
    .inv-meta-row input[readonly]{background:transparent;border-bottom-style:dashed; cursor: pointer;}

    /* 🚀 TABLE & ALIGNMENT FIX */
    .table-responsive-wrapper { width: 100% !important; overflow-x: auto !important; -webkit-overflow-scrolling: touch !important; display: block !important; margin-bottom: 16px; border: 1px solid var(--border); border-radius: 8px; }
    .inv-table { width: 100% !important; min-width: 1050px !important; table-layout: auto !important; border-collapse: collapse; font-size: 12.5px; margin-bottom: 6px; }
    .inv-table th{background:#f7f9fc;padding:9px 10px;text-align:left;font-size:10.5px;text-transform:uppercase;color:var(--muted);font-weight:700;border-bottom:1px solid var(--border);}
    
    /* Forces all cells to align their contents directly at the top to prevent staggering */
    .inv-table td { padding: 10px 8px !important; border-bottom: 1px solid #f0f2f6; position: relative; vertical-align: top !important; }
    
    .inv-table th:nth-child(2), .inv-table td:nth-child(2) { min-width: 300px !important; }
    .item-name-input { width: 100% !important; min-width: 280px !important; }

    .inv-table input, .inv-table select{width:100%;border:1px solid var(--border);border-radius:5px;padding:8px;font-size:13px;background: #fff !important; box-sizing: border-box;}
    .inv-table input:focus, .inv-table select:focus{border-color:var(--blue);}
    
    /* Perfect clean Link styling for "Without Tax" */
    .price-tax-select {
        display: block !important; border: none !important; background: transparent !important; color: var(--blue) !important;
        font-weight: 700 !important; padding: 6px 20px 6px 0 !important; margin-top: 6px !important; font-size: 12.5px !important;
        min-width: 100px !important; outline: none !important; appearance: none !important; -webkit-appearance: none !important;
        background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%232563eb' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e") !important;
        background-repeat: no-repeat !important; background-position: right center !important; background-size: 14px !important; cursor: pointer;
    }
    .price-tax-select:focus { background-color: #f0f4ff !important; border-radius: 4px !important; padding-left: 4px !important; outline: none !important;}

    .row-amount{font-weight:700;text-align:right;padding-right:10px !important;}
    .del-row-btn{background:none;border:none;color:var(--red);cursor:pointer;font-size:14px; padding-top:8px;}
    .add-row-btn{color:var(--blue);font-size:12.5px;font-weight:700;background:none;border:none;cursor:pointer;padding:12px 0;}
    
    /* 🚀 TOTALS ROW GRID (Wrap protected) */
    .inv-totals-row { display: flex; justify-content: flex-end; gap: 15px 40px; padding: 16px 12px; font-size: 13px; font-weight: 700; border-top: 1px solid var(--border); background: #f8fafc; border-radius: 8px; margin-top: 10px; flex-wrap: wrap !important; }
    .inv-totals-row span { white-space: nowrap !important; }

    .inv-bottom-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;margin-top:22px;align-items:start;}
    .bottom-link-btn{background:#f7f9fc;border:1px solid var(--border);border-radius:8px;padding:11px 14px;font-size:12px;color:var(--muted); cursor:pointer;display:flex;align-items:center;gap:8px;font-weight:600;}
    .bottom-link-btn:hover{border-color:var(--blue);color:var(--blue);}
    .terms-box select{ width:100%; margin-bottom:8px; border:none; border-bottom:1.5px solid #d8dfec; border-radius:0; background:transparent; padding:8px 2px; }
    .terms-box select:focus{ border-bottom-color:var(--blue); box-shadow:none; }
    .terms-preview{border:1px solid var(--border);border-radius:6px;padding:10px 12px;font-size:11.5px;color:var(--muted);min-height:60px;font-style:italic;}

    .round-total-box{display:flex;flex-direction:column;align-items:flex-end;gap:10px;}
    .round-off-row{display:flex;align-items:center;gap:10px;font-size:12.5px;}
    .round-off-row input[type=text]{width:80px;text-align:right;}
    .final-total-row{display:flex;align-items:center;gap:14px;}
    .final-total-row label{font-weight:700;font-size:13px;}
    .final-total-row input{width:140px;text-align:right;font-weight:800;font-size:14px;color:var(--blue);border:1px solid var(--border);border-radius:6px;padding:8px 10px;}

    .inv-footer{display:flex;justify-content:flex-end;gap:10px;padding:16px 24px;border-top:1px solid var(--border);}

    /* 🚀 FULL MODAL CSS */
    .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.6); z-index: 999999 !important; align-items: center; justify-content: center; padding: 10px; box-sizing: border-box;}
    .modal-overlay.open { display: flex !important; }
    .mfg { margin-bottom: 14px; }
    .mfg label { font-size: 12px; color: #555; font-weight: 600; display: block; margin-bottom: 4px; }
    .vyapar-input { width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 6px; box-sizing: border-box; background: #fff; outline:none; font-size:14px; color:#334155;}
    .vyapar-input:focus { border-color:var(--blue); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }

    .toggle-wrap{display:flex;align-items:center;gap:12px;}
    .toggle-lbl{font-size:13px;font-weight:600;color:var(--muted);cursor:pointer;transition:color 0.2s;}
    .toggle-lbl.active{color:var(--blue);}
    .toggle-switch{width:44px;height:24px;background:var(--blue);border-radius:100px;position:relative;cursor:pointer;flex-shrink:0;}
    .toggle-switch .knob{width:18px;height:18px;background:#fff;border-radius:50%;position:absolute;top:3px;left:3px;transition:left .2s cubic-bezier(0.4, 0, 0.2, 1);box-shadow:0 1px 3px rgba(0,0,0,.3);}
    .toggle-switch.service .knob{left:23px;}
    
    .modal-box.wide{width:800px;max-width:100%;}
    .qai-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
    .qai-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 14px; margin-bottom: 14px; }

    /* 🚀 CHECKBOX LOCKDOWN (Fixes Giant Checkboxes) */
    .vy-chk {
        width: 18px !important;
        height: 18px !important;
        min-width: 18px !important;
        min-height: 18px !important;
        padding: 0 !important;
        margin: 0 !important;
        flex-shrink: 0 !important;
        -webkit-appearance: checkbox !important;
        appearance: checkbox !important;
        box-shadow: none !important;
        outline: none !important;
        cursor: pointer !important;
    }

    /* 🚀 MOBILE FIXES */
    @media screen and (max-width: 768px) {
        .topbar-title { padding-left: 50px !important; }
        .content { max-width: 100vw !important; overflow-x: hidden !important; }
        .inv-page { max-width: 100vw !important; overflow-x: hidden !important; width: 100% !important; box-sizing: border-box !important;}
        .inv-header-grid,.inv-bottom-grid { grid-template-columns: 1fr !important; gap: 16px !important; }
        .inv-meta { align-items: stretch; width: 100%; }
        .inv-meta-row { flex-direction: row; justify-content: space-between; width: 100%; margin-bottom: 6px; }
        .inv-meta-row label { text-align: left; min-width: auto; }
        .inv-meta-row input, .inv-meta-row select { width: 60%; flex: 1; margin-left: 10px; }
        
        .inv-totals-row { display: grid !important; grid-template-columns: repeat(2, 1fr) !important; gap: 16px 12px !important; padding: 16px !important; background: #f8fafc !important; border-radius: 8px; margin-top: 10px; }
        .inv-totals-row span { display: flex !important; flex-direction: column !important; font-size: 13px !important; color: var(--muted) !important; font-weight: 600 !important; }
        .inv-totals-row span span { font-size: 17px !important; font-weight: 800 !important; color: var(--blue) !important; margin-top: 4px !important; }
        
        .inv-footer { display: grid !important; grid-template-columns: 1fr 1fr !important; gap: 12px !important; padding: 16px !important; }
        .inv-footer button { width: 100% !important; padding: 14px 10px !important; font-size: 14px !important; margin: 0 !important; justify-content: center !important; }
        
        .qai-grid-2, .qai-grid-3 { grid-template-columns: 1fr !important; gap: 14px !important; }
        .modal-box { height: 95vh; margin: auto; display: flex; flex-direction: column; }
        
        .flatpickr-calendar { left: 50% !important; right: auto !important; transform: translateX(-50%) !important; max-width: 95vw !important; }
    }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Credit Note &gt; <?php echo $editMode ? 'Edit' : 'New'; ?></div>
            <div class="topbar-actions">
                <a href="credit_notes_list.php" class="btn btn-outline">← Back to List</a>
            </div>
        </div>

        <div class="content">
        <div class="inv-page">

            <form id="saleForm" action="save_credit_note.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="credit_note_id" value="<?php echo $editMode ? $existingSale['id'] : ''; ?>">

                <div class="inv-topbar">
                    <div class="inv-title-row">
                        <h2>Credit Note #<?php echo $nextInvoiceNum; ?></h2>
                    </div>
                </div>

                <div class="inv-body">
                    <div class="inv-header-grid">
                        <!-- PARTY -->
                        <div>
                            <div class="customer-box">
                                <label class="req">Party</label>
                                <div class="cust-input-row">
                                    <div class="cust-select-wrap">
                                        <input type="text" id="customerSearch" placeholder="Search by Name/Phone" autocomplete="off"
                                               value="<?php echo $prefillMode ? htmlspecialchars($existingSale['party_name'] ?? '') : ''; ?>"
                                               oninput="filterParties(this.value, this)" onfocus="showPartyDropdown(this)">
                                    </div>
                                    <input type="text" id="phoneNo" name="phone_no" placeholder="Phone No." style="max-width:140px;" value="<?php echo $prefillMode ? htmlspecialchars($existingSale['phone_no'] ?? '') : ''; ?>">
                                </div>
                                <input type="hidden" name="party_id" id="partyIdInput" value="<?php echo $prefillMode ? $existingSale['party_id'] : ''; ?>" required>
                            </div>
                        </div>

                        <!-- CREDIT NOTE META -->
                        <div class="inv-meta">
                            <div class="inv-meta-row">
                                <label>Return No.</label>
                                <input type="text" name="return_no" value="<?php echo htmlspecialchars($nextInvoiceNum); ?>" readonly style="background:#f7f9fc;">
                            </div>
                            <div class="inv-meta-row">
                                <label>Invoice Number</label>
                                <input type="text" name="ref_invoice_number" placeholder="Optional" value="<?php echo $prefillMode ? htmlspecialchars($existingSale['invoice_number'] ?? '') : ''; ?>">
                            </div>
                            <div class="inv-meta-row">
                                <label>Invoice Date</label>
                                <input type="date" name="ref_invoice_date" value="<?php echo $prefillMode ? $existingSale['invoice_date'] : ''; ?>">
                            </div>
                            <div class="inv-meta-row">
                                <label>Date</label>
                                <input type="date" name="return_date" id="invoiceDate" value="<?php echo $editMode ? $existingSale['return_date'] : ''; ?>">
                            </div>
                            <div class="inv-meta-row">
                                <label>State of supply</label>
                                <select name="state_of_supply">
                                    <option value="">Select</option>
                                    <?php foreach ($indianStates as $st): ?>
                                        <option <?php echo ($prefillMode && $existingSale['state_of_supply'] === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- ITEMS TABLE -->
                    <div class="table-responsive-wrapper">
                    <table class="inv-table">
                        <thead>
                            <tr>
                                <th style="width:30px;">#</th>
                                <th style="width:240px;">Item</th>
                                <th style="width:80px;">Qty</th>
                                <th style="width:100px;">Unit</th>
                                <th style="width:130px;">Price/Unit</th>
                                <th style="width:100px;">Discount</th>
                                <th style="width:140px;">Tax</th>
                                <th style="width:120px;">Amount</th>
                                <th style="width:30px;"></th>
                            </tr>
                        </thead>
                        <tbody id="itemsTbody"></tbody>
                    </table>
                    </div>
                    <button type="button" class="add-row-btn" onclick="addItemRow()">+ ADD ROW</button>

                    <div class="inv-totals-row">
                        <span>Total Qty: <span id="totalQty">0</span></span>
                        <span>Discount: <span id="totalDiscount">₹0.00</span></span>
                        <span>Tax: <span id="totalTax">₹0.00</span></span>
                        <span>Amount: <span id="totalAmount">₹0.00</span></span>
                    </div>

                    <!-- BOTTOM SECTION -->
                    <div class="inv-bottom-grid">
                        <div class="terms-box">
                            <div>
                                <label style="font-size:11px;color:var(--muted);font-weight:600;">Payment Type</label>
                                <select name="payment_type" id="paymentTypeSelect" class="vyapar-input" style="padding: 8px 10px; margin-bottom: 8px;">
                                    <option value="Cash" <?php echo ($prefillMode && $existingSale['payment_type']==='Cash') ? 'selected' : ''; ?>>Cash</option>
                                    <option value="Cheque" <?php echo ($prefillMode && $existingSale['payment_type']==='Cheque') ? 'selected' : ''; ?>>Cheque</option>
                                    <option value="Credit" <?php echo ($prefillMode && $existingSale['payment_type']==='Credit') ? 'selected' : ''; ?>>Credit</option>
                                    <?php foreach ($customPaymentTypes as $pt): ?>
                                        <option <?php echo ($prefillMode && $existingSale['payment_type']===$pt) ? 'selected' : ''; ?>><?php echo htmlspecialchars($pt); ?></option>
                                        <?php if (!empty($paymentTypesWithUpi[$pt])):
                                            $upiOptionValue = $pt . ' UPI: ' . $paymentTypesWithUpi[$pt]; ?>
                                        <option <?php echo ($prefillMode && $existingSale['payment_type']===$upiOptionValue) ? 'selected' : ''; ?>><?php echo htmlspecialchars($upiOptionValue); ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                                <input type="hidden" name="terms_conditions" id="termsHidden" value="">
                            </div>
                        </div>

                        <div style="display:flex;flex-direction:column;gap:10px;">
                            <label class="bottom-link-btn" for="descToggle">📝 Add Description</label>
                            <textarea name="description" id="descArea" style="display:none;border:1px solid var(--border);border-radius:6px;padding:8px;font-size:12px;" rows="3" placeholder="Invoice description..."></textarea>
                            <input type="checkbox" id="descToggle" style="display:none;" onchange="document.getElementById('descArea').style.display=this.checked?'block':'none'">

                            <label class="bottom-link-btn" for="imgInput">📷 <span id="imgBtnLabel"><?php echo ($editMode && !empty($existingSale['image_path'])) ? 'Change Image' : 'Add Image'; ?></span></label>
                            <input type="file" name="invoice_image" id="imgInput" accept="image/*" style="display:none;" onchange="showFileName(this,'imgFileName');previewAttachedImage(this,'imgPreview')">
                            <span id="imgFileName" style="font-size:11px;color:var(--green);"></span>
                            <?php if ($editMode && !empty($existingSale['image_path'])): ?>
                                <a href="<?php echo htmlspecialchars($existingSale['image_path']); ?>" target="_blank">
                                    <img id="imgPreview" src="<?php echo htmlspecialchars($existingSale['image_path']); ?>" style="width:64px;height:64px;object-fit:cover;border-radius:6px;border:1px solid var(--border);">
                                </a>
                            <?php else: ?>
                                <img id="imgPreview" src="" style="display:none;width:64px;height:64px;object-fit:cover;border-radius:6px;border:1px solid var(--border);">
                            <?php endif; ?>

                            <label class="bottom-link-btn" for="docInput">📄 <?php echo ($editMode && !empty($existingSale['document_path'])) ? 'Change Document' : 'Add Document'; ?></label>
                            <input type="file" name="invoice_document" id="docInput" style="display:none;" onchange="showFileName(this,'docFileName')">
                            <span id="docFileName" style="font-size:11px;color:var(--green);"></span>
                            <?php if ($editMode && !empty($existingSale['document_path'])): ?>
                                <a href="<?php echo htmlspecialchars($existingSale['document_path']); ?>" target="_blank" style="font-size:11px;color:var(--blue);font-weight:700;">✓ Current document (click to view)</a>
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
                                <input type="checkbox" id="roundOffCheck" checked onchange="calcTotals()" class="vy-chk">
                                <label for="roundOffCheck" style="cursor:pointer;">Round Off</label>
                                <input type="text" id="roundOffAmt" readonly style="background:#f7f9fc;">
                            </div>
                            <div class="final-total-row">
                                <label>Total</label>
                                <input type="text" id="finalTotal" name="final_total_display" readonly style="color: #1e293b;">
                                <input type="hidden" name="subtotal"      id="hiddenSubtotal">
                                <input type="hidden" name="discount_total" id="hiddenDiscountTotal">
                                <input type="hidden" name="tax_total"      id="hiddenTaxTotal">
                                <input type="hidden" name="round_off"      id="hiddenRoundOff">
                                <input type="hidden" name="final_total"    id="hiddenFinalTotal">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="inv-footer">
                    <button type="button" class="btn btn-outline" onclick="shareViaWhatsApp()">💬 Share</button>
                    <button type="submit" name="action" value="print" class="btn btn-outline">🖨 Print</button>
                    <button type="submit" name="action" value="save" class="btn btn-blue">Save</button>
                </div>
            </form>
        </div>
        </div>
    </div>
</div>

<!-- 🚀 GLOBAL DROPDOWNS -->
<div class="global-dropdown" id="globalPartyDropdown"></div>
<div class="global-dropdown" id="globalItemDropdown"></div>

<!-- ========================================== -->
<!-- 🚀 FULL "ADD PARTY" MODAL -->
<!-- ========================================== -->
<div class="modal-overlay" id="addPartyModal">
    <div class="modal-box" style="background:#fff; border-radius:12px; width:90%; max-width:450px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); display:flex; flex-direction:column; max-height: 90vh;">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #eee;">
            <h3 style="margin:0; font-size:18px;">Add Party</h3>
            <button type="button" onclick="closeAddPartyModal()" style="background:none;border:none;font-size:26px;cursor:pointer;color:#888;">✕</button>
        </div>
        <div style="padding:20px; overflow-y:auto; flex: 1;">
            <form id="addPartyForm" onsubmit="return false;" style="margin:0;">
                <input type="hidden" name="ajax_request" value="1">
                <div class="mfg">
                    <label>Party Name <span style="color:red">*</span></label>
                    <input type="text" name="party_name" id="apName" class="vyapar-input" required>
                </div>
                <div class="mfg">
                    <label>GSTIN</label>
                    <input type="text" name="gstin" id="apGstin" class="vyapar-input" style="text-transform:uppercase;">
                </div>
                <div class="mfg">
                    <label>Phone Number</label>
                    <input type="text" name="phone_number" id="apPhone" class="vyapar-input">
                </div>
                
                <div style="display:flex; border-bottom:1px solid #eee; margin-bottom:18px; gap:16px; margin-top:24px; overflow-x:auto;">
                    <div class="ap-tab active" onclick="switchApTab(this, 'ap-panel-1')" style="padding-bottom:8px; border-bottom:2px solid #2563eb; color:#2563eb; font-size:14px; font-weight:700; cursor:pointer; white-space:nowrap;">GST & Address</div>
                    <div class="ap-tab" onclick="switchApTab(this, 'ap-panel-2')" style="padding-bottom:8px; color:#666; border-bottom:2px solid transparent; font-size:14px; font-weight:700; cursor:pointer; white-space:nowrap;">Credit & Balance</div>
                    <div class="ap-tab" onclick="switchApTab(this, 'ap-panel-3')" style="padding-bottom:8px; color:#666; border-bottom:2px solid transparent; font-size:14px; font-weight:700; cursor:pointer; white-space:nowrap;">Additional Fields</div>
                </div>
                
                <div id="ap-panel-1" class="ap-panel" style="display:block;">
                    <div class="mfg">
                        <label>GST Type</label>
                        <select name="gst_type" class="vyapar-input">
                            <option>Unregistered/Consumer</option>
                            <option>Registered Business - Regular</option>
                            <option>Registered Business - Composition</option>
                        </select>
                    </div>
                    <div class="mfg">
                        <label>State</label>
                        <select name="state" class="vyapar-input">
                            <option value="">Select State</option>
                            <?php foreach ($indianStates as $st): ?>
                                <option value="<?php echo $st; ?>"><?php echo $st; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mfg">
                        <label>Billing Address</label>
                        <textarea name="billing_address" class="vyapar-input" rows="2" placeholder="Street, City, Pincode..."></textarea>
                    </div>
                </div>

                <div id="ap-panel-2" class="ap-panel" style="display:none;">
                    <div class="mfg">
                        <label>Opening Balance</label>
                        <input type="number" step="0.01" name="opening_balance" class="vyapar-input" placeholder="0.00">
                    </div>
                    <div class="mfg">
                        <label>As Of Date</label>
                        <input type="date" name="opening_balance_date" class="vyapar-input" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>

                <div id="ap-panel-3" class="ap-panel" style="display:none;">
                    <p style="font-size:12px; color:#64748b; margin-top:0; margin-bottom:16px;">Add custom fields (e.g. PAN, Aadhar, Vendor Code)</p>
                    <?php for($i=1; $i<=4; $i++): ?>
                    <div style="margin-bottom:14px; background:#f8fafc; padding:16px; border:1px solid #e2e8f0; border-radius:8px;">
                        <label style="display:flex !important; align-items:center !important; justify-content:flex-start !important; gap:10px !important; margin:0 !important; cursor:pointer !important;">
                            <input type="hidden" name="additional_field_<?php echo $i; ?>_enabled" value="0">
                            <!-- 🚀 FIXED: Checkbox uses .vy-chk for strict inline sizing -->
                            <input type="checkbox" class="vy-chk" name="additional_field_<?php echo $i; ?>_enabled" value="1" onchange="document.getElementById('ap_af_inputs_<?php echo $i; ?>').style.display = this.checked ? 'flex' : 'none';">
                            <span style="font-weight:700; color:#334155; font-size:14px;">Enable Custom Field <?php echo $i; ?></span>
                        </label>
                        <div id="ap_af_inputs_<?php echo $i; ?>" style="display:none; gap:12px; width:100%; margin-top:14px; flex-wrap:wrap;">
                            <input type="text" name="additional_field_<?php echo $i; ?>_name" placeholder="Name (e.g. PAN)" class="vyapar-input" style="flex:1;">
                            <input type="text" name="additional_field_<?php echo $i; ?>_value" placeholder="Value" class="vyapar-input" style="flex:2;">
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>
            </form>
        </div>
        <div style="padding:16px 20px; border-top:1px solid #eee; display:flex; gap:12px;">
            <button type="button" onclick="closeAddPartyModal()" style="flex:1; padding:14px; background:#f1f5f9; border:1px solid #cbd5e1; border-radius:8px; font-weight:700; color:#334155; cursor:pointer;">Cancel</button>
            <button type="button" onclick="submitAddParty()" style="flex:1; padding:14px; background:var(--blue); color:#fff; border:none; border-radius:8px; font-weight:700; cursor:pointer;">Save</button>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 🚀 FULL "ADD ITEM" MODAL -->
<!-- ========================================== -->
<div class="modal-overlay" id="addItemModal">
    <div class="modal-box wide" style="background:#fff; border-radius:12px; max-width:800px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); display:flex; flex-direction:column; max-height: 95vh;">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #eee;">
            <div style="display:flex; align-items:center; gap:20px;">
                <h3 style="margin:0; font-size:18px;">Add Item</h3>
                <div class="toggle-wrap">
                    <span class="toggle-lbl active" id="aiLblProduct">Product</span>
                    <div class="toggle-switch" id="aiTypeToggle" onclick="toggleAddItemType()">
                        <div class="knob"></div>
                    </div>
                    <span class="toggle-lbl" id="aiLblService">Service</span>
                </div>
            </div>
            <button type="button" onclick="closeAddItemModal()" style="background:none;border:none;font-size:26px;cursor:pointer;color:#888;">✕</button>
        </div>
        
        <div style="padding:20px; overflow-y:auto; flex: 1;">
            <form id="addItemForm" onsubmit="return false;" enctype="multipart/form-data" style="margin:0;">
                <input type="hidden" name="item_type" id="aiItemType" value="product">
                
                <div class="qai-grid-2" style="margin-bottom:14px;">
                    <div class="mfg">
                        <label class="req" id="aiLblItemName">Item Name</label>
                        <input type="text" class="vyapar-input" name="item_name" id="aiName" required>
                    </div>
                    <div class="mfg">
                        <label id="aiLblItemHsn">Item HSN</label>
                        <input type="text" class="vyapar-input" name="hsn_code" id="aiHsnInput" placeholder="🔍 Search HSN">
                    </div>
                </div>

                <div class="qai-grid-3" style="margin-bottom:14px;">
                    <div class="mfg">
                        <label>Unit</label>
                        <select name="unit" class="vyapar-input" id="aiUnit" style="cursor: pointer;"></select>
                    </div>
                    <div class="mfg">
                        <label>Category</label>
                        <select name="category" class="vyapar-input" style="cursor: pointer;">
                            <option value="">Select Category</option>
                            <?php foreach ($allCategories as $cat): ?>
                                <option><?php echo htmlspecialchars($cat); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mfg">
                        <label id="aiLblItemCode">Item Code</label>
                        <div style="display:flex; gap:10px;">
                            <input type="text" class="vyapar-input" name="item_code" id="aiItemCodeInput" placeholder="Not assigned" readonly style="background:#f8fafc;">
                            <button type="button" class="assign-code-btn" style="background:#eef2fa;color:var(--blue);border:1px solid var(--border);border-radius:6px;padding:10px 14px;font-size:12.5px;font-weight:600;cursor:pointer;white-space:nowrap;" onclick="document.getElementById('aiItemCodeInput').value='<?php echo $nextCode; ?>'">Assign Code</button>
                        </div>
                    </div>
                </div>

                <div style="display:flex; border-bottom:1px solid #eee; gap:24px; margin:24px 0 16px 0; overflow-x:auto;">
                    <div class="ai-tab active" onclick="switchAiTab(this, 'ai-tab-pricing')" style="padding-bottom:8px; color:var(--blue); border-bottom:2px solid var(--blue); font-size:14px; font-weight:700; cursor:pointer;">Pricing</div>
                    <div class="ai-tab" id="aiStockTab" onclick="switchAiTab(this, 'ai-tab-stock')" style="padding-bottom:8px; color:#64748b; border-bottom:2px solid transparent; font-size:14px; font-weight:700; cursor:pointer;">Stock</div>
                </div>

                <!-- PRICING TAB -->
                <div id="ai-tab-pricing" style="display:block;">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
                        <div class="mfg">
                            <label>Sale Price</label>
                            <div style="display:flex; border:1px solid #d1d5db; border-radius:6px; overflow:hidden;">
                                <input type="number" step="0.01" name="sale_price" id="aiSalePrice" placeholder="0.00" style="flex:2; border:none; padding:10px; outline:none;">
                                <div style="width:1px; background:#d1d5db;"></div>
                                <select name="sale_price_tax_type" style="flex:1; border:none; background:#f8fafc; padding:10px; outline:none; cursor:pointer;">
                                    <option>Without Tax</option><option>With Tax</option>
                                </select>
                            </div>
                        </div>
                        <div class="mfg">
                            <label>Disc. On Sale Price</label>
                            <div style="display:flex; border:1px solid #d1d5db; border-radius:6px; overflow:hidden;">
                                <input type="number" step="0.01" name="discount_on_sale" placeholder="0.00" style="flex:2; border:none; padding:10px; outline:none;">
                                <div style="width:1px; background:#d1d5db;"></div>
                                <select name="discount_type" style="flex:1; border:none; background:#f8fafc; padding:10px; outline:none; cursor:pointer;">
                                    <option>Percentage</option><option>Amount</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; border-top:1px solid #eee; padding-top:20px;">
                        <div class="mfg">
                            <label>Purchase Price</label>
                            <div style="display:flex; border:1px solid #d1d5db; border-radius:6px; overflow:hidden;">
                                <input type="number" step="0.01" name="purchase_price" placeholder="0.00" style="flex:2; border:none; padding:10px; outline:none;">
                                <div style="width:1px; background:#d1d5db;"></div>
                                <select name="purchase_price_tax_type" style="flex:1; border:none; background:#f8fafc; padding:10px; outline:none; cursor:pointer;">
                                    <option>Without Tax</option><option>With Tax</option>
                                </select>
                            </div>
                        </div>
                        <div class="mfg">
                            <label>Tax Rate</label>
                            <select class="vyapar-input" name="tax_rate" id="aiTaxRate" style="cursor:pointer;"></select>
                        </div>
                    </div>
                </div>

                <!-- STOCK TAB -->
                <div id="ai-tab-stock" style="display:none;">
                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:14px; margin-bottom:14px;">
                        <div class="mfg"><label>Opening Quantity</label><input class="vyapar-input" type="number" step="0.01" name="opening_qty" placeholder="0"></div>
                        <div class="mfg"><label>At Price</label><input class="vyapar-input" type="number" step="0.01" name="at_price" placeholder="0"></div>
                        <div class="mfg"><label>As Of Date</label><input class="vyapar-input" type="date" name="as_of_date" value="<?php echo date('Y-m-d'); ?>"></div>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                        <div class="mfg"><label>Min Stock To Maintain</label><input class="vyapar-input" type="number" step="0.01" name="min_stock" placeholder="0"></div>
                        <div class="mfg"><label>Location</label><input class="vyapar-input" type="text" name="location" placeholder="Rack / Shelf / Godown"></div>
                    </div>
                </div>
            </form>
        </div>
        <div style="padding:16px 20px; border-top:1px solid #eee; display:flex; gap:12px;">
            <button type="button" onclick="closeAddItemModal()" style="flex:1; padding:14px; background:#f1f5f9; border:1px solid #cbd5e1; border-radius:8px; font-weight:700; color:#334155; cursor:pointer;">Cancel</button>
            <button type="button" onclick="submitAddItem()" style="flex:1; padding:14px; background:var(--blue); color:#fff; border:none; border-radius:8px; font-weight:700; cursor:pointer;">Save Item</button>
        </div>
    </div>
</div>

<script>
// 🚀 INITIALIZE FLATPICKR
document.addEventListener("DOMContentLoaded", function() {
    if (typeof flatpickr !== 'undefined') {
        flatpickr("input[type='date'], #invoiceDate", {
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d/m/Y",
            disableMobile: false, 
            allowInput: false,    
            onReady: function(selectedDates, dateStr, instance) {
                if(instance.altInput) { instance.altInput.setAttribute('readonly', 'readonly'); }
                if (instance.currentYearElement) {
                    instance.currentYearElement.setAttribute('readonly', 'readonly');
                    instance.currentYearElement.addEventListener('focus', function() { this.blur(); });
                }
            }
        });
    }
});

const PARTIES = <?php echo json_encode($parties); ?>;
const ITEMS   = <?php echo json_encode($itemsList); ?>;
const UNITS   = <?php echo json_encode($allUnits); ?>;
const TAX_RATES = <?php echo json_encode($taxRates); ?>;

<?php if (!$editMode): ?>
document.getElementById('invoiceDate').value = new Date().toISOString().split('T')[0];
<?php endif; ?>

// ══════════════════════════════════════════════
// 🚀 POSITIONING & GLOBAL DROPDOWNS
// ══════════════════════════════════════════════
function positionGlobalDropdown(inputEl, ddEl) {
    const rect = inputEl.getBoundingClientRect();
    ddEl.style.top = rect.bottom + 'px';
    ddEl.style.left = rect.left + 'px';
    ddEl.style.width = Math.max(rect.width, 240) + 'px';
    ddEl.style.display = 'block';
}

function hideAllDropdowns() {
    document.getElementById('globalPartyDropdown').style.display = 'none';
    document.getElementById('globalItemDropdown').style.display = 'none';
}

document.addEventListener('scroll', function(e){
    if (e.target.classList && e.target.classList.contains('table-responsive-wrapper')) {
        hideAllDropdowns();
    }
}, true);
document.addEventListener('click', function(e){
    if (!e.target.closest('.customer-box') && !e.target.closest('#globalPartyDropdown')) {
        document.getElementById('globalPartyDropdown').style.display = 'none';
    }
    if (!e.target.closest('td') && !e.target.closest('#globalItemDropdown')) {
        document.getElementById('globalItemDropdown').style.display = 'none';
    }
});

// ══════════════════════════════════════════════
// 🚀 PARTY SELECTION & MODAL
// ══════════════════════════════════════════════
function renderGlobalPartyDropdown(list){
    const dd = document.getElementById('globalPartyDropdown');
    let html = `<div class="party-dd-header" onclick="openAddPartyModal()">➕ Add Party</div>`;
    html += list.map(p => {
        const bal = parseFloat(p.net_balance) || 0;
        const balColor = bal < 0 ? '#e5484d' : '#1fa971';
        const balText = Math.abs(bal).toLocaleString('en-IN', {minimumFractionDigits:0});
        return `<div class="party-dd-row" onclick='selectParty(event, ${JSON.stringify(p).replace(/'/g, "&apos;")})'>
                    <div><span class="pname">${p.party_name}</span><span class="pphone" style="font-size:10.5px;color:#8792a2;display:block;">${p.phone_number||''}</span></div>
                    <div class="pbal" style="color:${balColor}">${balText}</div>
                </div>`;
    }).join('') || '<div style="padding:14px;color:#8792a2;font-size:12px;text-align:center;">No parties found</div>';
    dd.innerHTML = html;
}

function showPartyDropdown(inputEl){
    renderGlobalPartyDropdown(PARTIES);
    positionGlobalDropdown(inputEl, document.getElementById('globalPartyDropdown'));
}

function filterParties(q, inputEl){
    q = (q || '').toLowerCase();
    const filtered = PARTIES.filter(p => p.party_name.toLowerCase().includes(q) || (p.phone_number||'').includes(q));
    renderGlobalPartyDropdown(filtered);
    positionGlobalDropdown(inputEl, document.getElementById('globalPartyDropdown'));
}

function selectParty(e, p){
    if (e) e.stopPropagation();
    document.getElementById('customerSearch').value = p.party_name;
    document.getElementById('partyIdInput').value = p.id;
    document.getElementById('phoneNo').value = p.phone_number || '';
    hideAllDropdowns();
    document.activeElement.blur(); 
}

function openAddPartyModal() {
    hideAllDropdowns();
    document.getElementById('addPartyForm').reset();
    switchApTab(document.querySelector('.ap-tab'), 'ap-panel-1');
    document.getElementById('addPartyModal').classList.add('open');
}
function closeAddPartyModal() { document.getElementById('addPartyModal').classList.remove('open'); }

function switchApTab(btn, panelId) {
    document.querySelectorAll('.ap-tab').forEach(t => {
        t.classList.remove('active'); t.style.color = '#666'; t.style.borderBottomColor = 'transparent';
    });
    btn.classList.add('active'); btn.style.color = '#2563eb'; btn.style.borderBottomColor = '#2563eb';
    document.querySelectorAll('.ap-panel').forEach(p => p.style.display = 'none');
    document.getElementById(panelId).style.display = 'block';
}

function submitAddParty() {
    const name = document.getElementById('apName').value.trim();
    if(!name) { alert('Party Name is required'); return; }
    
    const fd = new FormData(document.getElementById('addPartyForm'));
    fetch('add_party.php', { method:'POST', body: fd })
    .then(r => r.json())
    .then(data => {
        const newParty = { id: data.party ? data.party.id : data.party_id, party_name: name, phone_number: fd.get('phone_number'), net_balance: 0 };
        PARTIES.push(newParty);
        selectParty(null, newParty);
        closeAddPartyModal();
    })
    .catch(() => { location.reload(); });
}

// ══════════════════════════════════════════════
// 🚀 ITEM ROWS & ITEM MODAL
// ══════════════════════════════════════════════
let rowCounter = 0;
function unitOptions(selected){
    return UNITS.map(u => `<option value="${u.unit_name}" ${u.unit_name===selected?'selected':''}>${u.unit_name} (${u.unit_short})</option>`).join('') + `<option value="__add_new__">+ Add New Unit</option>`;
}
function taxOptions(){ return TAX_RATES.map(t => `<option value="${t}">${t}</option>`).join(''); }

function addItemRow(){
    rowCounter++;
    const id = rowCounter;
    const tbody = document.getElementById('itemsTbody');
    const tr = document.createElement('tr');
    tr.id = 'row-' + id;
    tr.innerHTML = `
        <td>${document.querySelectorAll('#itemsTbody tr').length + 1}</td>
        <td>
            <input type="text" class="item-name-input" placeholder="Item name" autocomplete="off"
                   oninput="filterItems(${id}, this.value, this)" 
                   onfocus="filterItems(${id}, this.value, this)" 
                   onclick="filterItems(${id}, this.value, this)">
            <input type="hidden" class="item-id-input" name="item_id[]">
            <input type="hidden" class="item-name-hidden" name="item_name[]">
        </td>
        <td><input type="number" step="0.01" class="qty-input" name="qty[]" value="0" oninput="calcRow(${id})"></td>
        <td><select class="unit-input" name="unit[]" onchange="handleUnitChange(this,${id})">${unitOptions('NONE')}</select></td>
        <td>
            <div style="display:flex; flex-direction:column; gap:4px; min-width: 95px;">
                <input type="number" step="0.01" class="price-input" name="price_per_unit[]" value="0" oninput="calcRow(${id})" style="width:100%;">
                <select class="price-tax-select" name="price_tax_type[]" onchange="calcRow(${id})">
                    <option value="Without Tax">Without Tax</option><option value="With Tax">With Tax</option>
                </select>
            </div>
        </td>
        <td><input type="number" step="0.01" class="disc-pct-input" name="discount_percent[]" placeholder="%" value="0" oninput="calcRow(${id})"></td>
        <td><select class="tax-input" name="tax_rate[]" onchange="calcRow(${id})">${taxOptions()}</select></td>
        <td class="row-amount" id="amt-${id}">0.00</td>
        <td style="text-align:center;"><button type="button" class="del-row-btn" onclick="removeRow(${id})">✕</button></td>
    `;
    tbody.appendChild(tr);
}

function handleUnitChange(sel, id){
    if (sel.value === '__add_new__'){
        const newUnit = prompt('New Unit Name (e.g. CARTON):');
        if (newUnit){
            const shortCode = prompt('Short Code (e.g. CTN):') || newUnit.substring(0,3).toUpperCase();
            fetch('add_unit.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body: `unit_name=${encodeURIComponent(newUnit)}&unit_short=${encodeURIComponent(shortCode)}` })
                .then(()=> location.reload());
        } else { sel.value = 'NONE'; }
    }
}

let activeItemRowId = null;
function filterItems(id, q, inputEl){
    activeItemRowId = id;
    const dd = document.getElementById('globalItemDropdown');
    q = (q || '').toLowerCase();
    const filtered = ITEMS.filter(it => it.item_name.toLowerCase().includes(q));
    
    let html = `<div class="item-dd-header" style="position:sticky; top:0; background:#eff6ff; color:var(--blue); font-weight:700; padding:12px; text-align:center; border-bottom:1px solid #eee; z-index:10; cursor:pointer;" onclick="openAddItemModal('${q.replace(/'/g, "\\'")}')">➕ Add New Item</div>`;
    
    html += `<div style="max-height:200px; overflow-y:auto;">`;
    html += filtered.map(it =>
        `<div class="item-dd-row" onclick='selectItem(event, ${id}, ${JSON.stringify(it).replace(/'/g, "&#39;")})'>
            <span>${it.item_name}</span><span style="color:#8792a2">₹${it.sale_price}</span>
        </div>`
    ).join('');
    if (filtered.length === 0) { html += `<div style="padding:14px;color:#8792a2;font-size:12px;text-align:center;">No items found</div>`; }
    html += `</div>`;
    
    dd.innerHTML = html;
    positionGlobalDropdown(inputEl, dd);
}

function selectItem(e, id, it){
    if (e) e.stopPropagation();
    try {
        const tr = document.getElementById('row-' + id);
        tr.querySelector('.item-name-input').value = it.item_name;
        tr.querySelector('.item-id-input').value = it.id;
        tr.querySelector('.item-name-hidden').value = it.item_name;
        tr.querySelector('.price-input').value = it.sale_price || 0;
        if (it.unit) tr.querySelector('.unit-input').value = it.unit;
        calcRow(id);
    } catch(err) { console.error(err); }
    hideAllDropdowns();
    document.activeElement.blur(); 
}

function openAddItemModal(typedName) {
    hideAllDropdowns();
    document.getElementById('addItemForm').reset();
    document.getElementById('aiName').value = typedName || '';
    document.getElementById('aiUnit').innerHTML = unitOptions('NONE');
    document.getElementById('aiTaxRate').innerHTML = taxOptions();
    switchAiTab(document.querySelector('.ai-tab'), 'ai-tab-pricing');
    document.getElementById('addItemModal').classList.add('open');
}
function closeAddItemModal() { document.getElementById('addItemModal').classList.remove('open'); }

function switchAiTab(btn, panelId) {
    document.querySelectorAll('.ai-tab').forEach(t => {
        t.classList.remove('active'); t.style.color = '#64748b'; t.style.borderBottomColor = 'transparent';
    });
    btn.classList.add('active'); btn.style.color = 'var(--blue)'; btn.style.borderBottomColor = 'var(--blue)';
    document.getElementById('ai-tab-pricing').style.display = 'none';
    document.getElementById('ai-tab-stock').style.display = 'none';
    document.getElementById(panelId).style.display = 'block';
}

function toggleAddItemType() {
    const sw = document.getElementById('aiTypeToggle');
    const isService = sw.classList.toggle('service');
    document.getElementById('aiLblProduct').classList.toggle('active', !isService);
    document.getElementById('aiLblService').classList.toggle('active', isService);
    document.getElementById('aiItemType').value = isService ? 'service' : 'product';
    
    if (isService) {
        document.getElementById('aiStockTab').style.display = 'none';
        switchAiTab(document.querySelector('.ai-tab'), 'ai-tab-pricing');
        document.getElementById('aiLblItemName').innerHTML = 'Service Name <span style="color:red">*</span>';
        document.getElementById('aiLblItemHsn').textContent = 'Service HSN';
        document.getElementById('aiLblItemCode').textContent = 'Service Code';
        document.getElementById('aiHsnInput').placeholder = '🔍 Search Service HSN';
    } else {
        document.getElementById('aiStockTab').style.display = 'block';
        document.getElementById('aiLblItemName').innerHTML = 'Item Name <span style="color:red">*</span>';
        document.getElementById('aiLblItemHsn').textContent = 'Item HSN';
        document.getElementById('aiLblItemCode').textContent = 'Item Code';
        document.getElementById('aiHsnInput').placeholder = '🔍 Search HSN';
    }
}

function submitAddItem() {
    const name = document.getElementById('aiName').value.trim();
    if(!name) return alert('Item Name is required.');
    
    const fd = new FormData(document.getElementById('addItemForm'));
    fetch('add_item.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            const newItem = { id: data.item_id || data.id || '', item_name: name, sale_price: fd.get('sale_price') || 0, unit: fd.get('unit') || 'PCS' };
            ITEMS.push(newItem);
            if (activeItemRowId) selectItem(null, activeItemRowId, newItem);
            closeAddItemModal();
        })
        .catch(() => location.reload());
}

function removeRow(id){ document.getElementById('row-' + id).remove(); calcTotals(); }

function calcRow(id){
    const tr = document.getElementById('row-' + id);
    tr.querySelector('.item-name-hidden').value = tr.querySelector('.item-name-input').value;
    const qty = parseFloat(tr.querySelector('.qty-input').value) || 0;
    const price = parseFloat(tr.querySelector('.price-input').value) || 0;
    const priceTaxType = tr.querySelector('.price-tax-select').value;
    const discPct = parseFloat(tr.querySelector('.disc-pct-input').value) || 0;
    const taxRateStr = tr.querySelector('.tax-input').value;

    let taxPct = 0; const match = taxRateStr.match(/([\d.]+)%/);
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

    document.getElementById('totalQty').innerHTML = `<span>${totalQty}</span>`;
    document.getElementById('totalDiscount').innerHTML = `<span>₹${totalDisc.toFixed(2)}</span>`;
    document.getElementById('totalTax').innerHTML = `<span>₹${totalTax.toFixed(2)}</span>`;
    document.getElementById('totalAmount').innerHTML = `<span>₹${totalAmt.toFixed(2)}</span>`;

    let roundOff = 0, finalTotal = totalAmt;
    if (document.getElementById('roundOffCheck').checked){ finalTotal = Math.round(totalAmt); roundOff = finalTotal - totalAmt; }
    document.getElementById('roundOffAmt').value = roundOff.toFixed(2);
    document.getElementById('finalTotal').value = finalTotal.toFixed(2);
    document.getElementById('hiddenSubtotal').value = totalAmt.toFixed(2);
    document.getElementById('hiddenDiscountTotal').value = totalDisc.toFixed(2);
    document.getElementById('hiddenTaxTotal').value = totalTax.toFixed(2);
    document.getElementById('hiddenRoundOff').value = roundOff.toFixed(2);
    document.getElementById('hiddenFinalTotal').value = finalTotal.toFixed(2);
}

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
} else { addItemRow(); }

</script>

    <script src="enter-key-nav.js"></script>
</body>
</html>