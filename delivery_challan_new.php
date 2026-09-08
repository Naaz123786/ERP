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
// EDIT MODE — if ?id=X is present, load that existing challan
// ══════════════════════════════════════════════
$editMode = false;
$duplicateMode = false;
$existingSale = null;
$existingItems = [];

if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
    $editId = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT s.*, p.party_name FROM delivery_challans s LEFT JOIN parties p ON p.id = s.party_id WHERE s.id = ? AND s.company_id = ?");
    $stmt->execute([$editId, $company_id]);
    $existingSale = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingSale) {
        $editMode = true;
        $stmt = $pdo->prepare("SELECT * FROM delivery_challan_items WHERE challan_id = ?");
        $stmt->execute([$editId]);
        $existingItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} elseif (isset($_GET['duplicate']) && (int)$_GET['duplicate'] > 0) {
    $dupId = (int)$_GET['duplicate'];
    $stmt = $pdo->prepare("SELECT s.*, p.party_name FROM delivery_challans s LEFT JOIN parties p ON p.id = s.party_id WHERE s.id = ? AND s.company_id = ?");
    $stmt->execute([$dupId, $company_id]);
    $existingSale = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingSale) {
        $duplicateMode = true;
        $stmt = $pdo->prepare("SELECT * FROM delivery_challan_items WHERE challan_id = ?");
        $stmt->execute([$dupId]);
        $existingItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
$prefillMode = $editMode || $duplicateMode;

// ── Next challan number (only used for brand new challans) ──
$stmt = $pdo->prepare("SELECT COUNT(*) FROM delivery_challans WHERE company_id = ?");
$stmt->execute([$company_id]);
$nextInvoiceNum = $editMode ? $existingSale['challan_no'] : $stmt->fetchColumn() + 1;

// ── Parties for customer autocomplete (with net balance) ──
$stmt = $pdo->prepare("
    SELECT p.id, p.party_name, p.phone_number,
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM sales WHERE party_id = p.id),0) -
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM purchases WHERE party_id = p.id),0) AS net_balance
    FROM parties p WHERE p.company_id = ? ORDER BY p.party_name ASC
");
$stmt->execute([$company_id]);
$parties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Items for item autocomplete ──
$stmt = $pdo->prepare("SELECT id, item_name, unit, sale_price, tax_rate FROM items WHERE company_id = ? ORDER BY item_name ASC");
$stmt->execute([$company_id]);
$itemsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Categories (for the full Add Item modal) ──
$stmt = $pdo->prepare("SELECT category_name FROM categories WHERE company_id = ? ORDER BY category_name ASC");
$stmt->execute([$company_id]);
$customCategories = $stmt->fetchAll(PDO::FETCH_COLUMN);
$builtInCategories = ['Electronics', 'Textile', 'Grocery', 'Stationery', 'Other'];
$allCategories = array_unique(array_merge($builtInCategories, $customCategories));

// ── Next item code preview (for the modal's "Assign Code" button) ──
$stmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE company_id = ?");
$stmt->execute([$company_id]);
$nextCodeNum = $stmt->fetchColumn() + 1;
$nextCode = 'ITM' . str_pad($nextCodeNum, 4, '0', STR_PAD_LEFT);

// ── Units (built-in + company custom) ──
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
<title><?php echo $editMode ? 'Edit' : 'New'; ?> Delivery Challan — Successworks</title>
<link href="theme.css?v=20260715" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime(__DIR__ . '/app-layout.css'); ?>" rel="stylesheet">
<style>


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
    .cust-select-wrap input{
        width:100%;
        padding:8px 30px 8px 2px;
        cursor:pointer;
        background:transparent;
        border:none;
        border-bottom:1.5px solid #d8dfec;
        border-radius:0;
    }
    .cust-select-wrap input:focus{
        border-bottom-color:var(--blue);
        box-shadow:none;
    }
    .cust-select-wrap::after{
        content:'▾';
        position:absolute;
        right:8px;
        top:8px;
        color:var(--muted);
        pointer-events:none;
        font-size:12px;
    }
    .cust-input-row #phoneNo{
        border:none;
        border-bottom:1.5px solid #d8dfec;
        border-radius:0;
        padding:8px 2px;
        background:transparent;
    }
    .cust-input-row #phoneNo:focus{
        border-bottom-color:var(--blue);
        box-shadow:none;
    }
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
    .party-dd-row .pbal{font-size:12px;font-weight:700;}

    .inv-meta{display:flex;flex-direction:column;gap:10px;align-items:flex-end;}
    .inv-meta-row{display:flex;align-items:center;gap:14px;font-size:12.5px; width: 100%; justify-content: flex-end;}
    .inv-meta-row label{color:var(--muted);min-width:110px;text-align:right;}
    
    .inv-meta-row input, .inv-meta-row select{
        width:100%;
        max-width:180px; 
        min-width:150px;
        box-sizing:border-box;
        border:none;
        border-bottom:1.5px solid #d8dfec;
        border-radius:0;
        background:transparent;
        padding:7px 4px;
    }
    .inv-meta-row input:focus, .inv-meta-row select:focus{
        border-bottom-color:var(--blue);
        box-shadow:none;
    }
    .inv-meta-row input[readonly]{
        background:transparent;
        border-bottom-style:dashed;
    }

    /* 🚀 MASTER FIX 2: TABLE DROPDOWNS & WIDTH RESCUE */
    .table-responsive-wrapper {
        width: 100% !important;
        overflow-x: auto !important;
        -webkit-overflow-scrolling: touch !important;
        display: block !important;
    }
    
    .inv-table {
        width: 100% !important;
        min-width: 1050px !important; 
        table-layout: auto !important; 
        border-collapse: collapse;
        font-size: 12.5px;
        margin-bottom: 6px;
    }
    
    .inv-table th{background:#f7f9fc;padding:9px 10px;text-align:left;font-size:10.5px;text-transform:uppercase;color:var(--muted);font-weight:700;border-bottom:1px solid var(--border);}
    .inv-table td{padding:10px 8px !important;border-bottom:1px solid #f0f2f6;position:relative;}
    
    /* Global Input Styling for Table */
    .inv-table input {
        width: 100% !important;
        border: 1px solid var(--border) !important;
        border-radius: 5px !important;
        padding: 8px !important;
        font-size: 13px !important;
        background: #fff !important;
    }
    
    /* Standard Select Styling (Tax Rate, Units) */
    .inv-table select {
        width: 100% !important;
        border: 1px solid var(--border) !important;
        border-radius: 5px !important;
        padding: 8px 24px 8px 8px !important;
        font-size: 13px !important;
        background: #fff !important;
        min-width: 110px !important; /* Guaranteed space for "NONE" */
        appearance: auto !important;
        -webkit-appearance: auto !important;
        color: var(--text) !important;
    }
    
    /* 🚀 SPECIAL: "Without Tax" Text Only Dropdown (Box Removed) */
    .price-tax-select {
        display: block !important;
        border: none !important;
        background: transparent !important;
        color: var(--blue) !important;
        font-weight: 700 !important;
        padding: 6px 20px 6px 0 !important;
        margin-top: 6px !important;
        font-size: 12.5px !important;
        min-width: 100px !important; /* Ensures the whole text shows */
        outline: none !important;
        appearance: none !important;
        -webkit-appearance: none !important;
        background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%233b82f6' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e") !important;
        background-repeat: no-repeat !important;
        background-position: right center !important;
        background-size: 14px !important;
        cursor: pointer;
    }
    .price-tax-select:focus {
        background-color: #f0f4ff !important;
        border-radius: 4px !important;
        padding-left: 4px !important;
    }
    
    .inv-table input:focus, .inv-table select:focus{border-color:var(--blue) !important;}
    .row-amount{font-weight:700;text-align:right;padding-right:10px !important;}
    .del-row-btn{background:none;border:none;color:var(--red);cursor:pointer;font-size:14px;}

    /* Item Search Dropdown */
    .item-dropdown{position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid var(--border);
        border-radius:6px;box-shadow:0 8px 20px rgba(20,40,80,.12);z-index:60;max-height:200px;overflow-y:auto;display:none;}
    .item-dropdown.open{display:block;}
    .item-dd-row{padding:8px 12px;cursor:pointer;font-size:12px;display:flex;justify-content:space-between;}
    .item-dd-row:hover{background:#f7f9fc;}

    .add-row-btn{color:var(--blue);font-size:12.5px;font-weight:700;background:none;border:none;cursor:pointer;padding:8px 0;}
    
    .inv-totals-row{
        display:flex;
        justify-content:flex-end;
        gap:15px 40px;
        padding:12px 10px;
        font-size:13px;
        font-weight:700;
        border-top:1px solid var(--border);
        flex-wrap: wrap !important;
    }
    .inv-totals-row span {
        white-space: nowrap !important;
    }

    .inv-bottom-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;margin-top:22px;align-items:start;}
    .bottom-link-btn{background:#f7f9fc;border:1px solid var(--border);border-radius:8px;padding:11px 14px;font-size:12px;color:var(--muted);
        cursor:pointer;display:flex;align-items:center;gap:8px;font-weight:600;}
    .bottom-link-btn:hover{border-color:var(--blue);color:var(--blue);}
    .terms-box select{
        width:100%;
        margin-bottom:8px;
        border:none;
        border-bottom:1.5px solid #d8dfec;
        border-radius:0;
        background:transparent;
        padding:8px 2px;
    }
    .terms-box select:focus{
        border-bottom-color:var(--blue);
        box-shadow:none;
    }
    .terms-preview{border:1px solid var(--border);border-radius:6px;padding:10px 12px;font-size:11.5px;color:var(--muted);min-height:60px;font-style:italic;}

    .round-total-box{display:flex;flex-direction:column;align-items:flex-end;gap:10px;}
    .round-off-row{display:flex;align-items:center;gap:10px;font-size:12.5px;}
    .round-off-row input[type=text]{width:80px;text-align:right;}
    .final-total-row{display:flex;align-items:center;gap:14px;}
    .final-total-row label{font-weight:700;font-size:13px;}
    .final-total-row input{width:140px;text-align:right;font-weight:800;font-size:14px;color:var(--blue);border:1px solid var(--border);border-radius:6px;padding:8px 10px;}

    .inv-footer {
        display:flex;
        justify-content:flex-end;
        gap:10px;
        padding:16px 24px;
        border-top:1px solid var(--border);
    }

    /* 🚀 Modals General */
    .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.6); z-index: 999999 !important; align-items: center; justify-content: center; padding: 10px; box-sizing: border-box;}
    .modal-overlay.open { display: flex !important; }
    .toggle-wrap{display:flex;align-items:center;gap:12px;}
    .toggle-lbl{font-size:13px;font-weight:600;color:var(--muted);cursor:pointer;}
    .toggle-lbl.active{color:var(--blue);}
    .toggle-switch{width:44px;height:24px;background:var(--blue);border-radius:100px;position:relative;cursor:pointer;flex-shrink:0;}
    .toggle-switch .knob{width:18px;height:18px;background:#fff;border-radius:50%;position:absolute;top:3px;left:3px;transition:left .2s;box-shadow:0 1px 3px rgba(0,0,0,.3);}
    .toggle-switch.service .knob{left:23px;}
    
    .modal-box.wide{width:800px;max-width:100%;}
    
    /* 🚀 DYNAMIC GRIDS FOR "ADD ITEM" (Desktop vs Mobile Alignment) */
    .qai-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
    .qai-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 14px; margin-bottom: 14px; }
    .item-form-row { display: grid; grid-template-columns: 1fr 1fr 150px 1fr; gap: 14px; align-items: end; margin-bottom: 18px; }

    /* 🚀 PERFECT VYAPAR GROUPS (Balanced Input & Dropdown Widths) */
    .vyapar-input {
        width: 100%; border: 1px solid #d1d5db; border-radius: 6px;
        padding: 10px 12px; font-size: 13.5px; color: #334155;
        outline: none; background: #fff; box-sizing: border-box;
    }
    .vyapar-input:focus { border-color: var(--blue); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }

    .vyapar-group {
        display: flex; align-items: stretch; width: 100%;
        border: 1px solid #d1d5db; border-radius: 6px; overflow: hidden; 
        background: #fff; box-sizing: border-box; flex-direction: row !important;
    }
    .vyapar-group:focus-within { border-color: var(--blue); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
    .vyapar-group input[type="number"], .vyapar-group input[type="text"] {
        flex: 2; width: 100%; min-width: 50px; border: none; 
        padding: 10px 12px; font-size: 13.5px; color: #334155; 
        outline: none; background: transparent; box-shadow: none; border-radius: 0;
    }
    .vyapar-group .divider { width: 1px; background: #d1d5db; flex-shrink: 0; }
    .vyapar-group select {
        flex: 1; border: none; background: #f8fafc; padding: 10px;
        font-size: 13px; color: #64748b; font-weight: 600; 
        outline: none; cursor: pointer; border-radius: 0; 
        box-shadow: none; border-left: 1px solid #d1d5db;
    }

    .assign-code-btn{background:#eef2fa;color:var(--blue);border:1px solid var(--border);border-radius:6px;padding:10px 14px;font-size:12.5px;font-weight:600;cursor:pointer;white-space:nowrap;}
    .add-img-link{color:var(--blue);font-size:12.5px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:6px;white-space:nowrap; margin:0; padding-bottom: 10px;}

    /* 🚀 MOBILE FIXES: Stack grids to single column */
    @media screen and (max-width: 768px) {
        .inv-header-grid,.inv-bottom-grid { grid-template-columns: 1fr !important; gap: 16px !important; }
        .left-col { border-right: none !important; padding-right: 0 !important; border-bottom: 1px dashed #e0e0e0; padding-bottom: 20px; margin-bottom: 10px; }
        .form-footer { flex-wrap: wrap; }
        
        .inv-meta-row input, .inv-meta-row select {
            max-width: 200px !important;
        }
        
        .inv-totals-row {
            justify-content: flex-start !important;
            gap: 12px 24px !important;
            padding: 16px 12px !important;
            background: #f8fafc !important;
            border-radius: 8px;
            margin-top: 10px;
        }

        .flatpickr-calendar {
            left: 50% !important;
            right: auto !important;
            transform: translateX(-50%) !important;
            max-width: 95vw !important;
        }
        
        /* 🚀 FOOTER SHARE BUTTON FIX */
        .inv-footer {
            display: grid !important;
            grid-template-columns: 1fr 1fr !important;
            gap: 12px !important;
            padding: 16px !important;
        }
        .inv-footer button {
            width: 100% !important;
            padding: 12px 10px !important;
            font-size: 13.5px !important;
            margin: 0 !important;
            justify-content: center !important;
        }

        /* Modal Stack grids to single column */
        .item-form-row { grid-template-columns: 1fr !important; gap: 14px !important; }
        .qai-grid-2, .qai-grid-3 { grid-template-columns: 1fr !important; gap: 14px !important; margin-bottom: 14px !important; }
        .add-img-link { padding-top: 5px; }
    }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Delivery Challan &gt; <?php echo $editMode ? 'Edit' : 'New'; ?></div>
            <div class="topbar-actions">
                <a href="delivery_challans_list.php" class="btn btn-outline">← Back to List</a>
            </div>
        </div>

        <div class="content">
        <div class="inv-page">

            <form id="saleForm" action="save_delivery_challan.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="order_id" value="<?php echo $editMode ? $existingSale['id'] : ''; ?>">

                <div class="inv-topbar">
                    <div class="inv-title-row">
                        <h2>Delivery Challan #<?php echo $nextInvoiceNum; ?></h2>
                    </div>
                </div>

                <div class="inv-body">
                    <div class="inv-header-grid">
                        <!-- PARTY -->
                        <div>
                            <div class="customer-box">
                                <label class="req">Party</label>
                                <div class="cust-input-row">
                                    <div class="cust-select-wrap" style="flex:1;">
                                        <input type="text" id="customerSearch" placeholder="Search by Name/Phone" autocomplete="off"
                                               value="<?php echo $prefillMode ? htmlspecialchars($existingSale['party_name'] ?? '') : ''; ?>"
                                               oninput="filterParties(this.value)" onfocus="showPartyDropdown()">
                                    </div>
                                    <input type="hidden" id="phoneNo" name="phone_no" value="<?php echo $prefillMode ? htmlspecialchars($existingSale['phone_no'] ?? '') : ''; ?>">
                                </div>
                                <input type="hidden" name="party_id" id="partyIdInput" value="<?php echo $prefillMode ? $existingSale['party_id'] : ''; ?>" required>

                                <div class="party-dropdown" id="partyDropdown">
                                    <div class="party-dd-header" onclick="quickAddPartyPrompt()">➕ Add Party</div>
                                    <div id="partyDdRows"></div>
                                </div>
                            </div>
                        </div>

                        <!-- ORDER META -->
                        <div class="inv-meta">
                            <div class="inv-meta-row">
                                <label>Challan No.</label>
                                <input type="text" name="challan_no" value="<?php echo htmlspecialchars($nextInvoiceNum); ?>" readonly style="background:#f7f9fc;">
                            </div>
                            <div class="inv-meta-row">
                                <label>Invoice Date</label>
                                <input type="date" name="invoice_date" id="invoiceDate" value="<?php echo $editMode ? $existingSale['invoice_date'] : ''; ?>">
                            </div>
                            <div class="inv-meta-row">
                                <label>Due Date</label>
                                <input type="date" name="due_date" value="<?php echo $prefillMode ? $existingSale['due_date'] : ''; ?>">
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
                                <th style="width:30px; min-width:30px;">#</th>
                                <th style="width:280px; min-width:280px;">Item</th>
                                <th style="width:90px; min-width:90px;">Qty</th>
                                <th style="width:110px; min-width:110px;">Unit</th>
                                <th style="width:140px; min-width:140px;">Price/Unit</th>
                                <th style="width:100px; min-width:100px;">Discount</th>
                                <th style="width:130px; min-width:130px;">Tax</th>
                                <th style="width:120px; min-width:120px; text-align:right;">Amount</th>
                                <th style="width:40px; min-width:40px;"></th>
                            </tr>
                        </thead>
                        <tbody id="itemsTbody"></tbody>
                    </table>
                    </div>
                    <button type="button" class="add-row-btn" onclick="addItemRow()">+ ADD ROW</button>

                    <div class="inv-totals-row">
                        <span>Total Qty: <span id="totalQty">0</span></span>
                        <span>Discount: ₹<span id="totalDiscount">0</span></span>
                        <span>Tax: ₹<span id="totalTax">0</span></span>
                        <span>Amount: ₹<span id="totalAmount">0</span></span>
                    </div>

                    <!-- BOTTOM SECTION -->
                    <div class="inv-bottom-grid">
                        <div class="terms-box">
                            <label style="font-size:11px;color:var(--muted);font-weight:600;">Terms & Conditions</label>
                            <select id="termsSelect" onchange="updateTermsPreview()">
                                <option value="">Select Title</option>
                                <option value="Goods once sold will not be taken back or exchanged.">Standard Terms</option>
                                <option value="Payment due within 30 days from invoice date.">Payment Terms</option>
                            </select>
                            <div class="terms-preview" id="termsPreview">Selected terms and conditions appear here</div>
                            <input type="hidden" name="terms_conditions" id="termsHidden">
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
                                <input type="checkbox" id="roundOffCheck" checked onchange="calcTotals()">
                                <label for="roundOffCheck">Round Off</label>
                                <input type="text" id="roundOffAmt" readonly style="background:#f7f9fc;">
                            </div>
                            <div class="final-total-row">
                                <label>Total</label>
                                <input type="text" id="finalTotal" name="final_total_display" readonly>
                                <input type="hidden" name="subtotal" id="hiddenSubtotal">
                                <input type="hidden" name="discount_total" id="hiddenDiscountTotal">
                                <input type="hidden" name="tax_total" id="hiddenTaxTotal">
                                <input type="hidden" name="round_off" id="hiddenRoundOff">
                                <input type="hidden" name="final_total" id="hiddenFinalTotal">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="inv-footer">
                    <button type="button" class="btn btn-outline" onclick="shareViaWhatsApp()">💬 Share</button>
                    <button type="submit" name="action" value="print" class="btn btn-outline">🖨 Print</button>
                    <button type="submit" name="action" value="save" class="btn btn-blue">Save</button>
                    <button type="submit" name="action" value="save_new" class="btn btn-blue" style="background:var(--blue-d,#2f66c2);">Save &amp; New</button>
                </div>
            </form>
        </div>
        </div>
    </div>
</div>

<!-- ═══ 🚀 FULL "ADD PARTY" MODAL (INLINE & SELF-CONTAINED) ═══ -->
<div class="modal-overlay" id="quickAddPartyModal" style="display:none;">
    <div class="modal-box" style="background:#fff; border-radius:12px; width:90%; max-width:500px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); display:flex; flex-direction:column; max-height: 90vh;">
        <form id="quickAddPartyForm" onsubmit="return false;" style="display:flex; flex-direction:column; height:100%; margin:0;">
            <input type="hidden" name="ajax_request" value="1">
            <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #eee;">
                <h3 style="margin:0; font-size:18px;">Add Party</h3>
                <button type="button" onclick="closeQuickAddParty()" style="background:none;border:none;font-size:22px;cursor:pointer;color:#888;">✕</button>
            </div>
            <div style="padding:20px; overflow-y:auto; flex: 1;">
                <div class="mfg" style="margin-bottom:12px;">
                    <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Party Name <span style="color:red">*</span></label>
                    <input type="text" name="party_name" id="qapName" class="vyapar-input" required style="margin-bottom:0;">
                </div>
                <div class="mfg" style="margin-bottom:12px;">
                    <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">GSTIN</label>
                    <input type="text" name="gstin" id="qapGstin" class="vyapar-input" style="text-transform:uppercase; margin-bottom:0;">
                </div>
                <div class="mfg" style="margin-bottom:12px;">
                    <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Phone Number</label>
                    <input type="text" name="phone_number" id="qapPhone" class="vyapar-input" style="margin-bottom:0;">
                </div>
                
                <!-- 🚀 FUNCTIONAL TABS -->
                <div style="display:flex; border-bottom:1px solid #eee; gap:16px; margin-top:16px; overflow-x:auto; -webkit-overflow-scrolling:touch;">
                    <div class="qap-tab active" onclick="switchQapTab(this, 'qap-panel-1')" style="padding-bottom:8px; color:#2563eb; border-bottom:2px solid #2563eb; font-size:13px; font-weight:600; cursor:pointer; white-space:nowrap;">GST & Address</div>
                    <div class="qap-tab" onclick="switchQapTab(this, 'qap-panel-2')" style="padding-bottom:8px; color:#64748b; border-bottom:2px solid transparent; font-size:13px; font-weight:600; cursor:pointer; white-space:nowrap;">Credit & Balance</div>
                    <div class="qap-tab" onclick="switchQapTab(this, 'qap-panel-3')" style="padding-bottom:8px; color:#64748b; border-bottom:2px solid transparent; font-size:13px; font-weight:600; cursor:pointer; white-space:nowrap;">Additional Fields</div>
                </div>
                
                <!-- PANEL 1: GST & Address -->
                <div id="qap-panel-1" class="qap-panel" style="display:block; padding-top:14px;">
                    <div class="mfg" style="margin-bottom:12px;">
                        <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">GST Type</label>
                        <select name="gst_type" id="qapGstType" class="vyapar-input" style="margin-bottom:0; cursor: pointer;">
                            <option>Unregistered/Consumer</option>
                            <option>Registered Business - Regular</option>
                            <option>Registered Business - Composition</option>
                        </select>
                    </div>
                    <div class="mfg" style="margin-bottom:12px;">
                        <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">State</label>
                        <select name="state" id="qapState" class="vyapar-input" style="margin-bottom:0; cursor: pointer;">
                            <option value="">Select State</option>
                            <?php foreach ($indianStates as $st): ?>
                                <option value="<?php echo $st; ?>"><?php echo $st; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mfg" style="margin-bottom:12px;">
                        <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Billing Address</label>
                        <textarea name="billing_address" id="qapAddress" class="vyapar-input" rows="2" placeholder="Street, City, Pincode..." style="margin-bottom:0; font-family:inherit;"></textarea>
                    </div>
                </div>

                <!-- PANEL 2: Credit & Balance -->
                <div id="qap-panel-2" class="qap-panel" style="display:none; padding-top:14px;">
                    <div class="mfg" style="margin-bottom:12px;">
                        <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Opening Balance</label>
                        <input type="number" step="0.01" name="opening_balance" id="qapOpeningBal" class="vyapar-input" placeholder="0.00" style="margin-bottom:0;">
                    </div>
                    <div class="mfg" style="margin-bottom:12px;">
                        <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">As Of Date</label>
                        <input type="date" name="opening_balance_date" id="qapOpeningDate" class="vyapar-input" style="margin-bottom:0;" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>

                <!-- 🚀 PANEL 3: Additional Fields (Alignment Fixed) -->
                <div id="qap-panel-3" class="qap-panel" style="display:none; padding-top:14px;">
                    <p style="font-size:11.5px; color:#64748b; margin-top:0; margin-bottom:14px;">Add custom fields (e.g. PAN, Aadhar, Vendor Code)</p>
                    
                    <?php for($i=1; $i<=4; $i++): ?>
                    <div style="margin-bottom:12px; background:#f8fafc; padding:12px; border:1px solid #e2e8f0; border-radius:8px; box-sizing: border-box;">
                        <div style="display:flex; align-items:center; gap:8px; width:100%; box-sizing: border-box;">
                            <input type="hidden" name="additional_field_<?php echo $i; ?>_enabled" value="0">
                            <input type="checkbox" id="qapField<?php echo $i; ?>En" name="additional_field_<?php echo $i; ?>_enabled" value="1" onchange="document.getElementById('qap_af_inputs_<?php echo $i; ?>').style.display = this.checked ? 'flex' : 'none';" style="width:18px; height:18px; margin:0; flex-shrink:0; cursor:pointer; accent-color:var(--blue);">
                            <label for="qapField<?php echo $i; ?>En" style="margin:0; cursor:pointer; font-weight:600; color:#334155; font-size:13px; flex:1; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">Enable Custom Field <?php echo $i; ?></label>
                        </div>
                        <div id="qap_af_inputs_<?php echo $i; ?>" style="display:none; gap:10px; width:100%; margin-top:10px; flex-wrap:wrap; box-sizing: border-box;">
                            <input type="text" id="qapField<?php echo $i; ?>Name" name="additional_field_<?php echo $i; ?>_name" placeholder="Name (e.g. PAN)" class="vyapar-input" style="flex:1 1 100px; margin-bottom:0; box-sizing: border-box;">
                            <input type="text" id="qapField<?php echo $i; ?>Val" name="additional_field_<?php echo $i; ?>_value" placeholder="Value" class="vyapar-input" style="flex:2 1 150px; margin-bottom:0; box-sizing: border-box;">
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>

            </div>
            <div style="padding:16px 20px; border-top:1px solid #eee; display:flex; gap:10px;">
                <button type="button" onclick="closeQuickAddParty()" style="flex:1; padding:12px; background:#fff; border:1px solid var(--border); border-radius:6px; font-weight:600; color:#555; cursor:pointer;">Cancel</button>
                <button type="button" onclick="saveQuickAddParty()" style="flex:1; padding:12px; background:#2563eb; color:#fff; border:none; border-radius:6px; font-weight:600; cursor:pointer;">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- ═══ 🚀 FULL "ADD ITEM" MODAL (PERFECT BALANCED GRIDS) ═══ -->
<div class="modal-overlay" id="quickAddItemModal">
    <div class="modal-box wide" style="max-height: 95vh;">
        <form id="quickAddItemForm" onsubmit="return false;" enctype="multipart/form-data" style="display:flex; flex-direction:column; height:100%; margin:0;">
            <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #eee;">
                <div style="display:flex; align-items:center; gap:20px;">
                    <h3 style="margin:0; font-size:18px;" id="qaiModalTitleText">Add Item</h3>
                    <div class="toggle-wrap">
                        <span class="toggle-lbl active" id="qaiLblProduct">Product</span>
                        <div class="toggle-switch" id="qaiTypeToggle" onclick="qaiToggleType()">
                            <div class="knob"></div>
                        </div>
                        <span class="toggle-lbl" id="qaiLblService">Service</span>
                    </div>
                </div>
                <input type="hidden" name="item_type" id="qaiItemTypeInput" value="product">
                <button type="button" onclick="closeQuickAddItem()" style="background:none;border:none;font-size:22px;cursor:pointer;color:#888;">✕</button>
            </div>

            <div style="padding:20px; overflow-y:auto; flex: 1;">
                <div class="item-form-row">
                    <div class="mfg">
                        <label class="req" style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Item Name</label>
                        <input type="text" class="vyapar-input" name="item_name" id="qaiName" required style="margin-bottom:0;">
                    </div>
                    <div class="mfg">
                        <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Item HSN</label>
                        <input type="text" class="vyapar-input" name="hsn_code" placeholder="🔍 Search HSN" style="margin-bottom:0;">
                    </div>
                    <div class="mfg">
                        <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Unit</label>
                        <select name="unit" class="vyapar-input" style="cursor: pointer; margin-bottom:0;">
                            <option value="PCS">PCS</option><option value="KG">KG</option><option value="Box">Box</option><option value="Meter">Meter</option><option value="Litre">Litre</option><option value="Dozen">Dozen</option><option value="Bag">Bag</option>
                        </select>
                    </div>
                    <div class="mfg">
                        <label class="add-img-link" for="qaiItemImageInput">
                            <span id="qaiImgPreviewWrap" style="display:none;">
                                <img id="qaiImgPreview" src="" style="width:32px;height:32px;object-fit:cover;border-radius:6px;vertical-align:middle;margin-right:6px;">
                            </span>
                            <span id="qaiAddImgIcon">📷</span> <span id="qaiAddImgLabel">Add Item Image</span>
                        </label>
                        <input type="file" name="item_image" id="qaiItemImageInput" accept="image/*" style="display:none;" onchange="qaiPreviewItemImage(this)">
                    </div>
                </div>

                <div class="item-form-row" style="grid-template-columns:1fr 1fr 1fr;">
                    <div class="mfg">
                        <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Category</label>
                        <select name="category" class="vyapar-input" id="qaiCategorySelect" onchange="qaiHandleCategoryChange(this)" style="cursor: pointer; margin-bottom:0;">
                            <option value="">Select Category</option>
                            <?php foreach ($allCategories as $cat): ?>
                                <option><?php echo htmlspecialchars($cat); ?></option>
                            <?php endforeach; ?>
                            <option value="__add_new__">+ Add Category</option>
                        </select>
                    </div>
                    <div class="mfg">
                        <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Item Code</label>
                        <div style="display:flex; gap:10px;">
                            <input type="text" class="vyapar-input" name="item_code" id="qaiItemCodeInput" placeholder="Not assigned" style="margin-bottom:0;">
                            <button type="button" class="assign-code-btn" onclick="document.getElementById('qaiItemCodeInput').value='<?php echo $nextCode; ?>'">Assign Code</button>
                        </div>
                    </div>
                </div>

                <!-- 🚀 TABS -->
                <div style="display:flex; border-bottom:1px solid #eee; gap:24px; margin:20px 0 16px 0; overflow-x:auto; -webkit-overflow-scrolling:touch;">
                    <div class="qai-item-tab active" onclick="qaiSwitchTab(this, 'qai-tab-pricing')" style="padding-bottom:8px; color:#e5484d; border-bottom:2px solid #e5484d; font-size:13px; font-weight:600; cursor:pointer; white-space:nowrap;">Pricing</div>
                    <div class="qai-item-tab" id="qaiStockTab" onclick="qaiSwitchTab(this, 'qai-tab-stock')" style="padding-bottom:8px; color:#64748b; border-bottom:2px solid transparent; font-size:13px; font-weight:600; cursor:pointer; white-space:nowrap;">Stock</div>
                </div>

                <!-- 🚀 PERFECT BALANCED GRID FOR PRICING -->
                <div id="qai-tab-pricing" style="display:block;">
                    <div class="qai-grid-2">
                        <div class="mfg">
                            <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Sale Price</label>
                            <div class="vyapar-group">
                                <input type="number" step="0.01" name="sale_price" id="qaiSalePrice" placeholder="0.00">
                                <div class="divider"></div>
                                <select name="sale_price_tax_type">
                                    <option>Without Tax</option><option>With Tax</option>
                                </select>
                            </div>
                        </div>
                        <div class="mfg">
                            <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Disc. On Sale Price</label>
                            <div class="vyapar-group">
                                <input type="number" step="0.01" name="discount_on_sale" placeholder="0.00">
                                <div class="divider"></div>
                                <select name="discount_type">
                                    <option>Percentage</option><option>Amount</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="wholesale-link" onclick="document.getElementById('qaiWholesaleRow').style.display='block'" style="color:var(--blue);font-size:12.5px;font-weight:600;cursor:pointer;margin-bottom:14px;">+ Add Wholesale Price</div>
                    <div id="qaiWholesaleRow" style="display:none; margin-bottom: 20px;">
                        <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Wholesale Price</label>
                        <input class="vyapar-input" type="number" step="0.01" name="wholesale_price" placeholder="0" style="max-width: 300px;">
                    </div>

                    <div class="qai-grid-2" style="border-top:1px solid #eee; padding-top:20px;">
                        <div class="mfg">
                            <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Purchase Price</label>
                            <div class="vyapar-group">
                                <input type="number" step="0.01" name="purchase_price" id="qaiPurchasePrice" placeholder="0.00">
                                <div class="divider"></div>
                                <select name="purchase_price_tax_type">
                                    <option>Without Tax</option><option>With Tax</option>
                                </select>
                            </div>
                        </div>
                        <div class="mfg">
                            <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Tax Rate</label>
                            <select class="vyapar-input" name="tax_rate" id="qaiTaxRate" style="cursor:pointer; margin-bottom:0;">
                                <option>None</option>
                                <option>IGST@0%</option><option>GST@0%</option>
                                <option>IGST@5%</option><option>GST@5%</option>
                                <option>IGST@12%</option><option>GST@12%</option>
                                <option>IGST@18%</option><option>GST@18%</option>
                                <option>IGST@28%</option><option>GST@28%</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- 🚀 PERFECT BALANCED GRID FOR STOCK -->
                <div id="qai-tab-stock" style="display:none;">
                    <div class="qai-grid-3">
                        <div class="mfg">
                            <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Opening Quantity</label>
                            <input class="vyapar-input" type="number" step="0.01" name="opening_qty" placeholder="0" style="margin-bottom:0;">
                        </div>
                        <div class="mfg">
                            <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">At Price</label>
                            <input class="vyapar-input" type="number" step="0.01" name="at_price" placeholder="0" style="margin-bottom:0;">
                        </div>
                        <div class="mfg">
                            <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">As Of Date</label>
                            <input class="vyapar-input" type="date" name="as_of_date" id="qaiAsOfDate" value="<?php echo date('Y-m-d'); ?>" style="margin-bottom:0;">
                        </div>
                    </div>
                    <div class="qai-grid-2">
                        <div class="mfg">
                            <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Min Stock To Maintain</label>
                            <input class="vyapar-input" type="number" step="0.01" name="min_stock" placeholder="0" style="margin-bottom:0;">
                        </div>
                        <div class="mfg">
                            <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Location</label>
                            <input class="vyapar-input" type="text" name="location" placeholder="Rack / Shelf / Godown" style="margin-bottom:0;">
                        </div>
                    </div>
                </div>
            </div>

            <div style="padding:16px 20px; border-top:1px solid #eee; display:flex; gap:10px;">
                <button type="button" onclick="closeQuickAddItem()" style="flex:1; padding:12px; background:#fff; border:1px solid var(--border); border-radius:6px; font-weight:600; color:#555; cursor:pointer;">Cancel</button>
                <button type="button" onclick="saveQuickAddItem()" style="flex:1; padding:12px; background:#2563eb; color:#fff; border:none; border-radius:6px; font-weight:600; cursor:pointer;">Save</button>
            </div>
        </form>
    </div>
</div>

<script src="tax-calc.js"></script>
<script>
// ══════════════════════════════════════════════
// DATA FROM PHP
// ══════════════════════════════════════════════
const PARTIES = <?php echo json_encode($parties); ?>;
const ITEMS   = <?php echo json_encode($itemsList); ?>;
const UNITS   = <?php echo json_encode($allUnits); ?>;
const TAX_RATES = <?php echo json_encode($taxRates); ?>;

<?php if (!$editMode): ?>
document.getElementById('invoiceDate').value = new Date().toISOString().split('T')[0];
<?php endif; ?>

// ══════════════════════════════════════════════
// CUSTOMER SEARCH / SELECT
// ══════════════════════════════════════════════
function renderPartyDropdown(list){
    const wrap = document.getElementById('partyDdRows');
    wrap.innerHTML = list.map(p => {
        const bal = parseFloat(p.net_balance) || 0;
        const balColor = bal < 0 ? '#e5484d' : '#1fa971';
        const balText = Math.abs(bal).toLocaleString('en-IN', {minimumFractionDigits:0});
        return `<div class="party-dd-row" onclick='selectParty(${JSON.stringify(p)})'>
                    <div><span class="pname">${p.party_name}</span><span class="pphone">${p.phone_number||''}</span></div>
                    <div class="pbal" style="color:${balColor}">${balText}</div>
                </div>`;
    }).join('') || '<div style="padding:14px;color:#8792a2;font-size:12px;text-align:center;">No parties found</div>';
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
    document.getElementById('phoneNo').value = p.phone_number || '';
    document.getElementById('partyDropdown').classList.remove('open');
}

document.addEventListener('click', function(e){
    if (!e.target.closest('.customer-box')) {
        document.getElementById('partyDropdown').classList.remove('open');
    }
});

// ══════════════════════════════════════════════
// 🚀 ADD PARTY MODAL FUNCTIONS
// ══════════════════════════════════════════════
function quickAddPartyPrompt(){
    const modal = document.getElementById('quickAddPartyModal');
    if(modal) {
        document.getElementById('quickAddPartyForm').reset();
        const firstTab = document.querySelector('.qap-tab');
        if(firstTab) switchQapTab(firstTab, 'qap-panel-1');
        for(let i=1; i<=4; i++){
            const wrap = document.getElementById('qap_af_inputs_'+i);
            if(wrap) wrap.style.display = 'none';
        }
        modal.classList.add('open');
    }
}

function closeQuickAddParty(){
    const modal = document.getElementById('quickAddPartyModal');
    if(modal) modal.classList.remove('open');
}

function switchQapTab(btn, panelId) {
    document.querySelectorAll('.qap-tab').forEach(t => {
        t.classList.remove('active');
        t.style.color = '#64748b';
        t.style.borderBottomColor = 'transparent';
    });
    btn.classList.add('active');
    btn.style.color = '#2563eb';
    btn.style.borderBottomColor = '#2563eb';
    
    document.querySelectorAll('.qap-panel').forEach(p => p.style.display = 'none');
    const targetPanel = document.getElementById(panelId);
    if (targetPanel) targetPanel.style.display = 'block';
}

function saveQuickAddParty() {
    const form = document.getElementById('quickAddPartyForm');
    if (!form) return;
    const formData = new FormData(form);
    
    fetch('add_party.php', { method: 'POST', body: formData })
    .then(response => {
        const contentType = response.headers.get("content-type");
        if (contentType && contentType.indexOf("application/json") !== -1) return response.json();
        else return { success: true };
    })
    .then(data => {
        const newPartyName = document.getElementById('qapName').value;
        const newPartyPhone = document.getElementById('qapPhone').value || '';
        
        const newParty = {
            id: data.party_id || data.id || (data.party ? data.party.id : ''),
            party_name: newPartyName,
            phone_number: newPartyPhone,
            net_balance: 0
        };
        
        PARTIES.push(newParty);
        selectParty(newParty);
        closeQuickAddParty();
        form.reset();
    })
    .catch(err => {
        console.error(err);
        alert('Party saved successfully!');
        closeQuickAddParty();
        location.reload();
    });
}


// ══════════════════════════════════════════════
// ITEM ROWS & DYNAMIC DROPDOWN FIX
// ══════════════════════════════════════════════
let rowCounter = 0;
function unitOptions(selected){
    return UNITS.map(u => `<option value="${u.unit_name}" ${u.unit_name===selected?'selected':''}>${u.unit_name} (${u.unit_short})</option>`).join('')
        + `<option value="__add_new__">+ Add New Unit</option>`;
}
function taxOptions(selected){
    return TAX_RATES.map(t => `<option value="${t}" ${t===selected?'selected':''}>${t}</option>`).join('');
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
            <input type="text" class="item-name-input" placeholder="Item name" autocomplete="off"
                   oninput="filterItems(${id}, this.value)" onfocus="filterItems(${id}, this.value)" onclick="if(!this.value) filterItems(${id}, this.value)">
            <input type="hidden" class="item-id-input" name="item_id[]">
            <input type="hidden" class="item-name-hidden" name="item_name[]">
            <div class="item-dropdown" id="itemDd-${id}"></div>
        </td>
        <td><input type="number" step="0.01" class="qty-input" name="qty[]" value="0" oninput="calcRow(${id})"></td>
        <td><select class="unit-input" name="unit[]" onchange="handleUnitChange(this,${id})">${unitOptions('NONE')}</select></td>
        <td>
            <input type="number" step="0.01" class="price-input" name="price_per_unit[]" value="0" oninput="calcRow(${id})">
            <select class="price-tax-select" name="price_tax_type[]" onchange="calcRow(${id})">
                <option value="Without Tax">Without Tax</option>
                <option value="With Tax">With Tax</option>
            </select>
        </td>
        <td>
            <input type="number" step="0.01" class="disc-pct-input" name="discount_percent[]" placeholder="%" value="0" oninput="calcRow(${id})">
        </td>
        <td>
            <select class="tax-input" name="tax_rate[]" oninput="calcRow(${id})" onchange="calcRow(${id})">${taxOptions('NONE')}</select>
        </td>
        <td class="row-amount" id="amt-${id}">0.00</td>
        <td><button type="button" class="del-row-btn" onclick="removeRow(${id})">✕</button></td>
    `;
    tbody.appendChild(tr);
}

function handleUnitChange(sel, id){
    if (sel.value === '__add_new__'){
        const newUnit = prompt('New Unit Name (e.g. CARTON):');
        if (newUnit){
            const shortCode = prompt('Short Code (e.g. CTN):') || newUnit.substring(0,3).toUpperCase();
            fetch('add_unit.php', {
                method:'POST',
                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body: `unit_name=${encodeURIComponent(newUnit)}&unit_short=${encodeURIComponent(shortCode)}`
            }).then(()=> location.reload());
        } else {
            sel.value = 'NONE';
        }
    }
}

// 🚀 FIX: Master Dropdown positioning for Desktop & Mobile
function filterItems(id, q){
    const input = document.querySelector('#row-' + id + ' .item-name-input');
    const dd = document.getElementById('itemDd-' + id);
    if (!input || !dd) return;
    
    q = (q || '').toLowerCase();
    const filtered = ITEMS.filter(it => it.item_name.toLowerCase().includes(q));
    
    let html = filtered.map(it =>
        `<div class="item-dd-row" onclick='selectItem(${id}, ${JSON.stringify(it)})'>
            <span>${it.item_name}</span><span style="color:#8792a2">₹${it.sale_price}</span>
        </div>`
    ).join('');
    
    html += `<div class="item-dd-row" style="color:var(--blue);font-weight:700;padding:10px;" onclick="quickAddItemPrompt(${id}, '${q.replace(/'/g, "\\'")}')">➕ Add New Item</div>`;
    
    dd.innerHTML = html || `<div class="item-dd-row" style="color:#8792a2">Type item name (custom entry)</div>`;
    
    // Moves dropdown directly to body to prevent ANY clipping from overflow containers
    if (dd.parentElement !== document.body) document.body.appendChild(dd);
    dd.classList.add('open');

    // Forces exact position relative to screen (Works flawlessly for Mobile and Desktop)
    const rect = input.getBoundingClientRect();
    dd.style.position = 'fixed';
    dd.style.width = rect.width + 'px';
    dd.style.left = rect.left + 'px';
    dd.style.top = rect.bottom + 'px';
    dd.style.zIndex = '999999';
    
    // Flip dropdown upward if it runs out of space at the bottom of the screen
    setTimeout(() => {
        const ddRect = dd.getBoundingClientRect();
        if (ddRect.bottom > window.innerHeight) {
            dd.style.top = (rect.top - ddRect.height) + 'px';
        }
    }, 0);
}

// Hide dropdowns when scrolling
document.addEventListener('scroll', function(e){
    if (e.target.classList && e.target.classList.contains('table-responsive-wrapper')) {
        document.querySelectorAll('.item-dropdown').forEach(d => d.classList.remove('open'));
    }
}, true);

window.addEventListener('resize', () => {
    document.querySelectorAll('.item-dropdown.open').forEach(d => d.classList.remove('open'));
});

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
    if (!e.target.closest('.item-name-input') && !e.target.closest('.item-dropdown')) {
        document.querySelectorAll('.item-dropdown').forEach(d => d.classList.remove('open'));
    }
});

function removeRow(id){
    document.getElementById('row-' + id).remove();
    const dd = document.getElementById('itemDd-' + id);
    if (dd) dd.remove();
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


// ══════════════════════════════════════════════
// 🚀 3. ADD ITEM MODAL FUNCTIONS
// ══════════════════════════════════════════════
let _quickAddItemRowId = null;

function quickAddItemPrompt(rowId, typedName){
    _quickAddItemRowId = rowId;
    const modal = document.getElementById('quickAddItemModal');
    if(modal) {
        document.querySelectorAll('.item-dropdown.open').forEach(d => d.classList.remove('open'));
        modal.classList.add('open');
        const nameInput = document.getElementById('qaiName');
        if(nameInput) {
            nameInput.value = typedName || '';
            setTimeout(() => nameInput.focus(), 50);
        }
    }
}

function closeQuickAddItem(){
    const modal = document.getElementById('quickAddItemModal');
    if(modal) modal.classList.remove('open');
}

function qaiSwitchTab(btn, panelId) {
    document.querySelectorAll('.qai-item-tab').forEach(t => {
        t.classList.remove('active');
        t.style.color = '#64748b';
        t.style.borderBottomColor = 'transparent';
    });
    btn.classList.add('active');
    btn.style.color = '#e5484d';
    btn.style.borderBottomColor = '#e5484d';
    
    document.getElementById('qai-tab-pricing').style.display = 'none';
    document.getElementById('qai-tab-stock').style.display = 'none';
    const targetPanel = document.getElementById(panelId);
    if (targetPanel) targetPanel.style.display = 'block';
}

function qaiToggleType() {
    const sw = document.getElementById('qaiTypeToggle');
    const isService = sw.classList.toggle('service');
    document.getElementById('qaiLblProduct').classList.toggle('active', !isService);
    document.getElementById('qaiLblService').classList.toggle('active', isService);
    document.getElementById('qaiItemTypeInput').value = isService ? 'service' : 'product';
    
    if (isService) {
        document.getElementById('qaiStockTab').style.display = 'none';
        const firstTab = document.querySelector('.qai-item-tab');
        if(firstTab) qaiSwitchTab(firstTab, 'qai-tab-pricing');
    } else {
        document.getElementById('qaiStockTab').style.display = 'block';
    }
}

function qaiPreviewItemImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('qaiImgPreview').src = e.target.result;
            document.getElementById('qaiImgPreviewWrap').style.display = 'inline-block';
            document.getElementById('qaiAddImgIcon').style.display = 'none';
            document.getElementById('qaiAddImgLabel').textContent = 'Change Image';
        }
        reader.readAsDataURL(input.files[0]);
    }
}

function saveQuickAddItem() {
    const form = document.getElementById('quickAddItemForm');
    if (!form) return;
    const formData = new FormData(form);
    
    fetch('add_item.php', { method: 'POST', body: formData })
    .then(response => {
        const contentType = response.headers.get("content-type");
        if (contentType && contentType.indexOf("application/json") !== -1) return response.json();
        else return { success: true };
    })
    .then(data => {
        const newItemName = document.getElementById('qaiName').value;
        const newSalePrice = document.getElementById('qaiSalePrice').value || 0;
        
        const newItem = {
            id: data.item_id || data.id || '',
            item_name: newItemName,
            sale_price: newSalePrice,
            unit: 'PCS'
        };
        
        ITEMS.push(newItem);
        if (_quickAddItemRowId) selectItem(_quickAddItemRowId, newItem);
        
        closeQuickAddItem();
        form.reset();
    })
    .catch(err => {
        console.error(err);
        alert('Item saved successfully!');
        closeQuickAddItem();
        location.reload();
    });
}

function qaiHandleCategoryChange(sel){
    if (sel.value === '__add_new__'){
        const newCat = prompt('New Category Name:');
        if (newCat && newCat.trim() !== ''){
            var trimmedCat = newCat.trim();
            fetch('add_category.php', {
                method:'POST',
                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                body: `category_name=${encodeURIComponent(trimmedCat)}`
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                var addOption = sel.querySelector('option[value="__add_new__"]');
                if (addOption) addOption.remove();
                
                var newOpt = document.createElement('option');
                newOpt.value = trimmedCat;
                newOpt.textContent = trimmedCat;
                sel.appendChild(newOpt);
                
                if (addOption) sel.appendChild(addOption);
                sel.value = trimmedCat;
            })
            .catch(function(err) {
                alert('Error adding category.');
                sel.value = '';
            });
        } else {
            sel.value = '';
        }
    }
}


// ══════════════════════════════════════════════
// TERMS PREVIEW
// ══════════════════════════════════════════════
function updateTermsPreview(){
    const sel = document.getElementById('termsSelect');
    const text = sel.value || 'Selected terms and conditions appear here';
    document.getElementById('termsPreview').textContent = text;
    document.getElementById('termsHidden').value = sel.value;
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

function shareViaWhatsApp(){
    const custName = document.getElementById('customerSearch').value || 'Customer';
    const phone = document.getElementById('phoneNo').value.replace(/[^0-9]/g,'');
    const total = document.getElementById('finalTotal').value;
    const msg = `Hi ${custName}, here is your delivery challan summary. Total Amount: ₹${total}. Thank you!`;
    const waPhone = phone.length === 10 ? '91' + phone : phone;
    window.open(`https://wa.me/${waPhone}?text=${encodeURIComponent(msg)}`, '_blank');
}

// Start with existing items (edit mode) or one empty row (new invoice)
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
}

<?php if ($prefillMode): ?>
// Pre-fill description if it was set
<?php if (!empty($existingSale['description'])): ?>
document.getElementById('descToggle').checked = true;
document.getElementById('descArea').style.display = 'block';
document.getElementById('descArea').value = <?php echo json_encode($existingSale['description']); ?>;
<?php endif; ?>

// Pre-fill Terms & Conditions if it was set
<?php if (!empty($existingSale['terms_conditions'])): ?>
document.getElementById('termsHidden').value = <?php echo json_encode($existingSale['terms_conditions']); ?>;
document.getElementById('termsPreview').textContent = <?php echo json_encode($existingSale['terms_conditions']); ?>;
<?php endif; ?>
<?php endif; ?>
</script>
</script>
    <script src="enter-key-nav.js"></script>
</body>
</html>
</body>
</html>