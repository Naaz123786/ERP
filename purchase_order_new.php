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
$activePage = 'purchase';

// ══════════════════════════════════════════════
// EDIT MODE — if ?id=X is present, load that existing order
// ══════════════════════════════════════════════
$editMode = false;
$duplicateMode = false;
$existingOrder = null;
$existingItems = [];

if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
    $editId = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT po.*, p.party_name FROM purchase_orders po LEFT JOIN parties p ON p.id = po.party_id WHERE po.id = ? AND po.company_id = ?");
    $stmt->execute([$editId, $company_id]);
    $existingOrder = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingOrder) {
        $editMode = true;
        $stmt = $pdo->prepare("SELECT * FROM purchase_order_items WHERE order_id = ?");
        $stmt->execute([$editId]);
        $existingItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} elseif (isset($_GET['duplicate']) && (int)$_GET['duplicate'] > 0) {
    $dupId = (int)$_GET['duplicate'];
    $stmt = $pdo->prepare("SELECT po.*, p.party_name FROM purchase_orders po LEFT JOIN parties p ON p.id = po.party_id WHERE po.id = ? AND po.company_id = ?");
    $stmt->execute([$dupId, $company_id]);
    $existingOrder = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingOrder) {
        $duplicateMode = true;
        $stmt = $pdo->prepare("SELECT * FROM purchase_order_items WHERE order_id = ?");
        $stmt->execute([$dupId]);
        $existingItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
$prefillMode = $editMode || $duplicateMode;

// ── Next order number (only used for brand new orders) ──
$stmt = $pdo->prepare("SELECT COUNT(*) FROM purchase_orders WHERE company_id = ?");
$stmt->execute([$company_id]);
$nextOrderNum = $editMode ? $existingOrder['order_no'] : $stmt->fetchColumn() + 1;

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

// ── Parties (suppliers) with net balance ──
$stmt = $pdo->prepare("
    SELECT p.id, p.party_name, p.phone_number,
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM sales WHERE party_id = p.id),0) -
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM purchases WHERE party_id = p.id),0) AS net_balance
    FROM parties p WHERE p.company_id = ? ORDER BY p.party_name ASC
");
$stmt->execute([$company_id]);
$parties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Items for autocomplete ──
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
<title><?php echo $editMode ? 'Edit' : 'New'; ?> Purchase Order — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css" rel="stylesheet">

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="tax-calc.js"></script>

<style>
    /* 🚀 FLATPICKR MASTER FIX */
    .flatpickr-calendar { z-index: 99999999 !important; font-family: inherit !important; padding-bottom: 10px !important; width: 320px !important; max-width: 95vw !important; box-sizing: border-box !important; }
    .flatpickr-months { min-height: 48px !important; display: flex !important; flex-wrap: nowrap !important; align-items: center !important; justify-content: space-between !important; width: 100% !important; }
    .flatpickr-current-month { display: flex !important; flex-wrap: nowrap !important; align-items: center !important; justify-content: center !important; width: 100% !important; left: 0 !important; padding: 0 10px !important; gap: 8px !important; }
    .flatpickr-current-month select.flatpickr-monthDropdown-months, .flatpickr-current-month input.cur-year { height: 36px !important; line-height: 36px !important; padding: 0 6px !important; margin: 0 !important; border: none !important; background: transparent !important; font-size: 15px !important; font-weight: 700 !important; color: inherit !important; vertical-align: middle !important; }
    .flatpickr-current-month select.flatpickr-monthDropdown-months { appearance: menulist !important; -webkit-appearance: menulist !important; flex: 1 !important; min-width: 95px !important; text-align: left !important; cursor: pointer !important; }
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
    .cust-select-wrap input{width:100%;padding:8px 30px 8px 2px;cursor:pointer;background:transparent;
        border:none;border-bottom:1.5px solid #d8dfec;border-radius:0;}
    .cust-select-wrap input:focus{border-bottom-color:var(--blue);box-shadow:none;}
    .cust-select-wrap::after{content:'▾';position:absolute;right:8px;top:8px;color:var(--muted);pointer-events:none;font-size:12px;}
    .cust-input-row{display:flex;gap:10px;margin-top:5px;}
    .cust-input-row input{flex:1;}
    .party-bal{font-size:11.5px;font-weight:700;margin-top:6px;}
    
    /* 🚀 DROPDOWN MENUS */
    .party-dropdown, .item-dropdown {
        position: absolute; background: #fff; border: 1px solid var(--border);
        border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,0.2); z-index: 999999;
        max-height: 260px; overflow: hidden; display: none; flex-direction: column;
    }
    .party-dropdown.open, .item-dropdown.open { display: flex; }
    
    /* 🚀 STICKY HEADERS */
    .party-dd-header, .item-dd-header { 
        position: sticky; top: 0; z-index: 10;
        padding:12px 14px; color:var(--blue); font-size:13.5px; font-weight:700; cursor:pointer; 
        border-bottom:1px solid var(--border); display:flex; align-items:center; gap:8px; 
        justify-content:center; background:#f0f4fa; flex-shrink: 0; 
    }
    .party-dd-rows, .item-dd-rows { overflow-y: auto; flex: 1; }
    
    .party-dd-row, .item-dd-row {display:flex;justify-content:space-between;padding:12px 14px;cursor:pointer;font-size:14px; border-bottom:1px solid #f1f5f9;}
    .party-dd-row:hover, .item-dd-row:hover {background:#f7f9fc;}
    .party-dd-row .pname{font-weight:600;}
    .party-dd-row .pphone{font-size:10.5px;color:var(--muted);display:block;}
    .party-dd-row .pbal{font-size:13px;font-weight:700;}

    .inv-meta{display:flex;flex-direction:column;gap:10px;align-items:flex-end;}
    .inv-meta-row{display:flex;align-items:center;gap:14px;font-size:12.5px; width: 100%; justify-content: flex-end;}
    .inv-meta-row label{color:var(--muted);min-width:110px;text-align:right;}
    .inv-meta-row input, .inv-meta-row select{
        width:100%; max-width:180px; min-width:150px; box-sizing:border-box;
        border:none; border-bottom:1.5px solid #d8dfec; border-radius:0;
        background:transparent; padding:7px 4px;
    }
    .inv-meta-row input:focus, .inv-meta-row select:focus{border-bottom-color:var(--blue);box-shadow:none;}
    .inv-meta-row input[readonly]{background:transparent;border-bottom-style:dashed; cursor: pointer;}

    .table-responsive-wrapper { width: 100% !important; overflow-x: auto !important; -webkit-overflow-scrolling: touch !important; display: block !important; margin-bottom: 16px; border: 1px solid var(--border); border-radius: 8px; }
    .inv-table { width: 100% !important; min-width: 1050px !important; table-layout: auto !important; border-collapse: collapse; font-size: 12.5px; margin-bottom: 6px; }
    .inv-table th{background:#f7f9fc;padding:9px 10px;text-align:left;font-size:10.5px;text-transform:uppercase;color:var(--muted);font-weight:700;border-bottom:1px solid var(--border);}
    .inv-table td{padding:10px 8px !important;border-bottom:1px solid #f0f2f6;position:relative; vertical-align: top;}
    
    .inv-table th:nth-child(2), .inv-table td:nth-child(2) { min-width: 300px !important; }
    .item-name-input { width: 100% !important; min-width: 280px !important; }

    .inv-table input, .inv-table select{width:100%;border:1px solid var(--border);border-radius:5px;padding:8px;font-size:13px;background: #fff !important;}
    .inv-table input:focus, .inv-table select:focus{border-color:var(--blue) !important;}
    
    .price-tax-select {
        display: block !important; border: none !important; background: transparent !important; color: var(--blue) !important;
        font-weight: 700 !important; padding: 4px 20px 4px 4px !important; margin-top: 6px !important; font-size: 12px !important;
        width: 100% !important; outline: none !important; appearance: none !important; -webkit-appearance: none !important;
        background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%233b82f6' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e") !important;
        background-repeat: no-repeat !important; background-position: right center !important; background-size: 14px !important; cursor: pointer; border-radius: 4px !important;
    }
    .price-tax-select:focus { background-color: #eff6ff !important; }
    
    .row-amount{font-weight:700;text-align:right;padding-right:10px !important;}
    .del-row-btn{background:none;border:none;color:var(--red);cursor:pointer;font-size:14px; padding-top: 8px;}
    .add-row-btn{color:var(--blue);font-size:12.5px;font-weight:700;background:none;border:none;cursor:pointer;padding:12px 0;}
    
    .inv-totals-row{
        display:flex; justify-content:flex-end; gap:15px 40px; padding:12px 10px;
        font-size:13px; font-weight:700; border-top:1px solid var(--border); flex-wrap: wrap !important;
    }
    .inv-totals-row span { white-space: nowrap !important; }

    .inv-bottom-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;margin-top:22px;align-items:start;}
    .bottom-link-btn{background:#f7f9fc;border:1px solid var(--border);border-radius:8px;padding:11px 14px;font-size:12px;color:var(--muted); cursor:pointer;display:flex;align-items:center;gap:8px;font-weight:600;width:100%;box-sizing:border-box;}
    .bottom-link-btn:hover{border-color:var(--blue);color:var(--blue);}
    .add-payment-link{color:var(--blue);font-size:12px;font-weight:600;cursor:pointer;margin-top:8px;display:inline-block;}
    .add-payment-link:hover{text-decoration:underline;}

    /* 🚀 ROUND OFF & TOTAL ALIGNMENT */
    .round-total-box { display: flex; flex-direction: column; align-items: flex-end; gap: 10px; width: 100%; max-width: 300px; justify-self: flex-end; }
    .round-off-row, .final-total-row, .advance-row, .balance-row { display: flex; align-items: center; justify-content: flex-end; gap: 14px; width: 100%; }
    .round-off-row label, .final-total-row label, .advance-row label { font-weight: 700; font-size: 13px; color: var(--muted); white-space: nowrap; }
    .round-off-row input[type=text], .final-total-row input, .advance-row input[type=number] { 
        width: 140px !important; min-width: 140px !important; text-align: right; 
        border: 1px solid var(--border); border-radius: 6px; padding: 8px 10px; 
        font-size: 14px; box-sizing: border-box; font-weight: 800; background: #fff;
    }
    .final-total-row input { color: var(--blue); }
    .round-off-row input[type=checkbox], .advance-row input[type=checkbox] { width: 20px; height: 20px; cursor: pointer; accent-color: var(--blue); }
    .balance-row{font-size:13px;font-weight:700;color:var(--text);}
    .balance-row .val{font-size:14px;}

    .inv-footer{display:flex;justify-content:flex-end;gap:10px;padding:16px 24px;border-top:1px solid var(--border);}

    /* 🚀 Modals General & Toggles */
    .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.6); z-index: 999999 !important; align-items: center; justify-content: center; padding: 10px; box-sizing: border-box;}
    .modal-overlay.open { display: flex !important; }
    .mfg { margin-bottom: 14px; }
    .mfg label { font-size: 12px; color: #555; font-weight: 600; display: block; margin-bottom: 4px; }
    .vyapar-input { width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 6px; box-sizing: border-box; background: #fff; outline:none; font-size:14px; color:#334155;}
    .vyapar-input:focus { border-color:var(--blue); box-shadow: 0 0 0 3px rgba(59,130,246,0.1); }

    .toggle-wrap{display:flex;align-items:center;gap:12px;}
    .toggle-lbl{font-size:13px;font-weight:600;color:var(--muted);cursor:pointer;transition:color 0.2s;}
    .toggle-lbl.active{color:var(--blue);}
    .toggle-switch{width:44px;height:24px;background:var(--blue);border-radius:100px;position:relative;cursor:pointer;flex-shrink:0;}
    .toggle-switch .knob{width:18px;height:18px;background:#fff;border-radius:50%;position:absolute;top:3px;left:3px;transition:left .2s cubic-bezier(0.4, 0, 0.2, 1);box-shadow:0 1px 3px rgba(0,0,0,.3);}
    .toggle-switch.service .knob{left:23px;}
    
    .modal-box.wide{width:800px;max-width:100%;}
    
    .qai-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
    .qai-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 14px; margin-bottom: 14px; }
    .item-form-row { display: grid; grid-template-columns: 1fr 1fr 150px 1fr; gap: 14px; align-items: end; margin-bottom: 18px; }

    .vyapar-group {
        display: flex; align-items: stretch; width: 100%;
        border: 1px solid #d1d5db; border-radius: 6px; overflow: hidden; 
        background: #fff; box-sizing: border-box; flex-direction: row !important;
    }
    .vyapar-group:focus-within { border-color: var(--blue); box-shadow: 0 0 0 3px rgba(59,130,246,0.1); }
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

    .assign-code-btn{background:#eff6ff;color:var(--blue);border:1px solid var(--border);border-radius:6px;padding:10px 14px;font-size:12.5px;font-weight:600;cursor:pointer;white-space:nowrap;}
    .add-img-link{color:var(--blue);font-size:12.5px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:6px;white-space:nowrap; margin:0; padding-bottom: 10px;}
    
    /* 🚀 CHECKBOX LOCKDOWN */
    #quickAddPartyModal input[type="checkbox"] { width: 20px !important; height: 20px !important; min-width: 20px !important; min-height: 20px !important; padding: 0 !important; margin: 0 !important; flex: 0 0 20px !important; -webkit-appearance: checkbox !important; appearance: checkbox !important; background: transparent !important; border: 1px solid #cbd5e1 !important; box-shadow: none !important; cursor: pointer !important; accent-color: var(--blue, #2563eb) !important; display: inline-block !important; }

    /* 🚀 MOBILE FIXES */
    @media screen and (max-width: 768px) {
        .topbar-title { padding-left: 50px !important; }
        .content { max-width: 100vw !important; overflow-x: hidden !important; }
        .inv-page { max-width: 100vw !important; overflow-x: hidden !important; width: 100% !important; box-sizing: border-box !important;}

        .inv-header-grid,.inv-bottom-grid { grid-template-columns: 1fr !important; gap: 16px !important; }
        .inv-meta-row input, .inv-meta-row select { max-width: 200px !important; }
        
        .inv-totals-row {
            display: grid !important;
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 16px 12px !important;
            padding: 16px !important;
            background: #f8fafc !important;
            border-radius: 8px;
            margin-top: 10px;
        }
        .inv-totals-row span { display: flex !important; flex-direction: column !important; font-size: 13px !important; color: var(--muted) !important; font-weight: 600 !important; }
        .inv-totals-row span span { font-size: 16px !important; font-weight: 800 !important; color: var(--blue) !important; margin-top: 4px !important; }
        
        .inv-footer { display: grid !important; grid-template-columns: 1fr 1fr !important; gap: 12px !important; padding: 16px !important; }
        .inv-footer button { width: 100% !important; padding: 14px 10px !important; font-size: 14px !important; margin: 0 !important; justify-content: center !important; }

        .modal-box { height: 95vh; margin: auto; display: flex; flex-direction: column; }
        .item-form-row { grid-template-columns: 1fr !important; gap: 14px !important; }
        .qai-grid-2, .qai-grid-3 { grid-template-columns: 1fr !important; gap: 14px !important; margin-bottom: 14px !important; }
        .add-img-link { padding-top: 5px; }
        
        .round-total-box { align-items: flex-end; justify-self: flex-end; width: 100%; max-width: 100%; }
        .round-off-row, .final-total-row, .advance-row, .balance-row { justify-content: flex-end; }
    }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Purchase Order &gt; <?php echo $editMode ? 'Edit' : 'New'; ?></div>
            <div class="topbar-actions">
                <a href="purchase_orders_list.php" class="btn btn-outline">← Back to List</a>
            </div>
        </div>

        <div class="content">
        <div class="inv-page">

            <form id="poForm" action="save_purchase_order.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="order_id" value="<?php echo $editMode ? $existingOrder['id'] : ''; ?>">

                <div class="inv-topbar">
                    <div class="inv-title-row">
                        <h2>Purchase Order</h2>
                    </div>
                </div>

                <div class="inv-body">
                    <div class="inv-header-grid">
                        <!-- PARTY (SUPPLIER) -->
                        <div>
                            <div class="customer-box">
                                <label class="req">Party</label>
                                <div class="cust-input-row">
                                    <div class="cust-select-wrap">
                                        <input type="text" id="customerSearch" placeholder="Search by Name/Phone" autocomplete="off"
                                               value="<?php echo $prefillMode ? htmlspecialchars($existingOrder['party_name'] ?? '') : ''; ?>"
                                               oninput="filterParties(this.value)" onfocus="filterParties(this.value)" onclick="filterParties(this.value)">
                                    </div>
                                </div>
                                <input type="hidden" name="party_id" id="partyIdInput" value="<?php echo $prefillMode ? $existingOrder['party_id'] : ''; ?>" required>
                                <div class="party-bal" id="partyBalDisplay"></div>

                                <!-- 🚀 Fixed Party Dropdown -->
                                <div class="party-dropdown" id="partyDropdown">
                                    <div class="party-dd-header" onclick="quickAddPartyPrompt()">➕ Add Party</div>
                                    <div class="party-dd-rows" id="partyDdRows"></div>
                                </div>
                            </div>
                        </div>

                        <!-- ORDER META -->
                        <div class="inv-meta">
                            <div class="inv-meta-row">
                                <label>Order No.</label>
                                <input type="text" name="order_no" value="<?php echo htmlspecialchars($existingOrder['order_no'] ?? $nextOrderNum); ?>" readonly style="background:#f7f9fc;">
                            </div>
                            <div class="inv-meta-row">
                                <label>Order Date</label>
                                <input type="date" name="order_date" id="orderDate" value="<?php echo $editMode ? $existingOrder['order_date'] : ''; ?>" style="background: #fff; cursor: pointer;">
                            </div>
                            <div class="inv-meta-row">
                                <label>Due Date</label>
                                <input type="date" name="due_date" id="dueDate" value="<?php echo $prefillMode ? $existingOrder['due_date'] : ''; ?>" style="background: #fff; cursor: pointer;">
                            </div>
                            <div class="inv-meta-row">
                                <label>State of supply</label>
                                <select name="state_of_supply">
                                    <option value="">Select</option>
                                    <?php foreach ($indianStates as $st): ?>
                                        <option <?php echo ($prefillMode && ($existingOrder['state_of_supply'] ?? '') === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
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
                                    <th style="width: 30px; min-width: 30px;">#</th>
                                    <th style="width: 280px; min-width: 280px;">Item</th>
                                    <th style="width: 90px; min-width: 90px;">Qty</th>
                                    <th style="width: 110px; min-width: 110px;">Unit</th>
                                    <th style="width: 140px; min-width: 140px;">Price/Unit</th>
                                    <th style="width: 100px; min-width: 100px;">Discount</th>
                                    <th style="width: 130px; min-width: 130px;">Tax</th>
                                    <th style="width: 120px; min-width: 120px; text-align: right;">Amount</th>
                                    <th style="width: 40px; min-width: 40px;"></th>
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
                        <div>
                            <label class="bottom-link-btn" for="termsToggle">📋 Add Terms &amp; Conditions</label>
                            <textarea name="terms_conditions" id="termsArea" style="display:none;width:100%;box-sizing:border-box;margin-top:8px;border:1px solid var(--border);border-radius:6px;padding:8px;font-size:12px;" rows="3" placeholder="Terms and conditions..."><?php echo $prefillMode ? htmlspecialchars($existingOrder['terms_conditions'] ?? '') : ''; ?></textarea>
                            <input type="checkbox" id="termsToggle" style="display:none;" onchange="document.getElementById('termsArea').style.display=this.checked?'block':'none'">
                        </div>

                        <div style="display:flex;flex-direction:column;gap:10px;">
                            <div>
                                <label style="font-size:11px;color:var(--muted);font-weight:600;">Payment Type</label>
                                <select name="payment_type" id="paymentTypeSelect" style="width:100%;border:1px solid var(--border);border-radius:5px;padding:8px;font-size:13px;background: #fff;">
                                    <option value="Cash" <?php echo ($prefillMode && ($existingOrder['payment_type'] ?? '')==='Cash') ? 'selected' : ''; ?>>Cash</option>
                                    <option value="Cheque" <?php echo ($prefillMode && ($existingOrder['payment_type'] ?? '')==='Cheque') ? 'selected' : ''; ?>>Cheque</option>
                                    <option value="Credit" <?php echo ($prefillMode && ($existingOrder['payment_type'] ?? '')==='Credit') ? 'selected' : ''; ?>>Credit</option>
                                    <?php foreach ($customPaymentTypes as $pt): ?>
                                        <option <?php echo ($prefillMode && ($existingOrder['payment_type'] ?? '')===$pt) ? 'selected' : ''; ?>><?php echo htmlspecialchars($pt); ?></option>
                                        <?php if (!empty($paymentTypesWithUpi[$pt])):
                                            $upiOptionValue = $pt . ' UPI: ' . $paymentTypesWithUpi[$pt]; ?>
                                        <option <?php echo ($prefillMode && ($existingOrder['payment_type'] ?? '')===$upiOptionValue) ? 'selected' : ''; ?>><?php echo htmlspecialchars($upiOptionValue); ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                                <div class="add-payment-link" onclick="openPaymentTypeModal()">+ Add Payment type</div>
                            </div>

                            <label class="bottom-link-btn" for="descToggle">📝 Add Description</label>
                            <textarea name="description" id="descArea" style="display:none;border:1px solid var(--border);border-radius:6px;padding:8px;font-size:12px;" rows="3" placeholder="Order description..."><?php echo $prefillMode ? htmlspecialchars($existingOrder['description'] ?? '') : ''; ?></textarea>
                            <input type="checkbox" id="descToggle" style="display:none;" onchange="document.getElementById('descArea').style.display=this.checked?'block':'none'">

                            <label class="bottom-link-btn" for="imgInput">📷 <span id="imgBtnLabel"><?php echo ($editMode && !empty($existingOrder['image_path'])) ? 'Change Image' : 'Add Image'; ?></span></label>
                            <input type="file" name="order_image" id="imgInput" accept="image/*" style="display:none;" onchange="showFileName(this,'imgFileName');previewAttachedImage(this,'imgPreview')">
                            <span id="imgFileName" style="font-size:11px;color:var(--green);"></span>
                            <?php if ($editMode && !empty($existingOrder['image_path'])): ?>
                                <a href="<?php echo htmlspecialchars($existingOrder['image_path']); ?>" target="_blank">
                                    <img id="imgPreview" src="<?php echo htmlspecialchars($existingOrder['image_path']); ?>" style="width:64px;height:64px;object-fit:cover;border-radius:6px;border:1px solid var(--border);">
                                </a>
                            <?php else: ?>
                                <img id="imgPreview" src="" style="display:none;width:64px;height:64px;object-fit:cover;border-radius:6px;border:1px solid var(--border);">
                            <?php endif; ?>

                            <label class="bottom-link-btn" for="docInput">📄 <?php echo ($editMode && !empty($existingOrder['document_path'])) ? 'Change Document' : 'Add Document'; ?></label>
                            <input type="file" name="order_document" id="docInput" style="display:none;" onchange="showFileName(this,'docFileName')">
                            <span id="docFileName" style="font-size:11px;color:var(--green);"></span>
                            <?php if ($editMode && !empty($existingOrder['document_path'])): ?>
                                <a href="<?php echo htmlspecialchars($existingOrder['document_path']); ?>" target="_blank" style="font-size:11px;color:var(--blue);font-weight:700;">✓ Current document (click to view)</a>
                            <?php endif; ?>
                        </div>

                        <div class="round-total-box">
                            <div class="final-total-row" id="cgstRow" style="display:none;">
                                <label style="margin:0;">CGST</label>
                                <input type="text" id="cgstAmt" readonly style="background:#f7f9fc;">
                            </div>
                            <div class="final-total-row" id="sgstRow" style="display:none;">
                                <label style="margin:0;">SGST</label>
                                <input type="text" id="sgstAmt" readonly style="background:#f7f9fc;">
                            </div>
                            <div class="final-total-row" id="igstRow" style="display:none;">
                                <label style="margin:0;">IGST</label>
                                <input type="text" id="igstAmt" readonly style="background:#f7f9fc;">
                            </div>
                            <div class="round-off-row">
                                <input type="checkbox" id="roundOffCheck" onchange="calcTotals()" style="margin:0;">
                                <label for="roundOffCheck" style="cursor:pointer; margin:0;">Round Off</label>
                                <input type="text" id="roundOffAmt" readonly style="background:#f7f9fc;">
                            </div>
                            <div class="final-total-row">
                                <label style="margin:0;">Total</label>
                                <input type="text" id="finalTotal" oninput="handleManualTotalEdit(this)">
                            </div>
                            <div class="advance-row">
                                <input type="checkbox" id="advanceCheck" onchange="toggleAdvance()" style="margin:0;">
                                <label for="advanceCheck" style="cursor:pointer; margin:0;">Advance amount</label>
                                <input type="number" step="0.01" name="advance_amount" id="advanceInput" value="<?php echo $prefillMode ? (float)($existingOrder['advance_amount'] ?? 0) : '0'; ?>" oninput="calcBalance()" disabled>
                            </div>
                            <div class="balance-row">
                                <span>Balance</span>
                                <span class="val" id="balanceDisplay">0.00</span>
                            </div>

                            <input type="hidden" name="subtotal" id="hiddenSubtotal">
                            <input type="hidden" name="discount_total" id="hiddenDiscountTotal">
                            <input type="hidden" name="tax_total" id="hiddenTaxTotal">
                            <input type="hidden" name="round_off" id="hiddenRoundOff">
                            <input type="hidden" name="final_total" id="hiddenFinalTotal">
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

<!-- ADD PAYMENT TYPE MODAL -->
<div id="paymentTypeModal" style="display:none;position:fixed;inset:0;background:rgba(20,27,45,.5);align-items:center;justify-content:center;z-index:999999;">
    <div style="background:#fff;border-radius:12px;width:480px;max-width:95vw;overflow:hidden;">
        <div style="display:flex;justify-content:space-between;align-items:center;padding:18px 24px;border-bottom:1px solid #eee;">
            <h3 style="font-size:15px;font-weight:700;margin:0;">Add Payment Type</h3>
            <button type="button" onclick="closePaymentTypeModal()" style="background:none;border:none;font-size:18px;cursor:pointer;color:#8792a2;">✕</button>
        </div>
        <div style="padding:22px 24px;">
            <label style="font-size:11px;color:#8792a2;font-weight:600;">Account Display Name *</label>
            <input type="text" id="ptTypeName" placeholder="Enter Account Display Name" style="width:100%;border:1px solid #e3e7ee;border-radius:6px;padding:9px 10px;font-size:12.5px;margin:4px 0 14px;box-sizing:border-box;">
            <label style="font-size:11px;color:#8792a2;font-weight:600;">Opening Balance</label>
            <input type="number" step="0.01" id="ptOpeningBalance" value="0" style="width:100%;border:1px solid #e3e7ee;border-radius:6px;padding:9px 10px;font-size:12.5px;margin:4px 0 0;box-sizing:border-box;">
        </div>
        <div style="display:flex;justify-content:flex-end;gap:10px;padding:16px 24px;border-top:1px solid #eee;">
            <button type="button" onclick="closePaymentTypeModal()" style="background:#f0f2f6;border:none;padding:9px 20px;border-radius:6px;font-size:12.5px;font-weight:600;cursor:pointer;">Cancel</button>
            <button type="button" onclick="savePaymentType()" style="background:#001a40;color:#fff;border:none;padding:9px 24px;border-radius:6px;font-size:12.5px;font-weight:600;cursor:pointer;">Save</button>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 🚀 FULL "ADD PARTY" MODAL -->
<!-- ========================================== -->
<div class="modal-overlay" id="quickAddPartyModal">
    <div class="modal-box" style="background:#fff; border-radius:12px; width:90%; max-width:450px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); display:flex; flex-direction:column; max-height: 90vh; min-height: 0;">
        <form id="quickAddPartyForm" onsubmit="return false;" style="display:flex; flex-direction:column; height:100%; min-height: 0; margin:0;">
            <input type="hidden" name="ajax_request" value="1">
            <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #eee; flex-shrink: 0;">
                <h3 style="margin:0; font-size:18px;">Add Party</h3>
                <button type="button" onclick="closeQuickAddParty()" style="background:none;border:none;font-size:26px;cursor:pointer;color:#888;">✕</button>
            </div>
            <div style="padding:20px; overflow-y:auto; flex: 1; min-height: 0;">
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
                
                <div style="display:flex; border-bottom:1px solid #eee; gap:16px; margin-top:16px; overflow-x:auto; -webkit-overflow-scrolling:touch;">
                    <div class="qap-tab active" onclick="switchQapTab(this, 'qap-panel-1')" style="padding-bottom:8px; border-bottom:2px solid var(--blue); color:var(--blue); font-size:13px; font-weight:600; cursor:pointer; white-space:nowrap;">GST & Address</div>
                    <div class="qap-tab" onclick="switchQapTab(this, 'qap-panel-2')" style="padding-bottom:8px; color:#64748b; border-bottom:2px solid transparent; font-size:13px; font-weight:600; cursor:pointer; white-space:nowrap;">Credit & Balance</div>
                    <div class="qap-tab" onclick="switchQapTab(this, 'qap-panel-3')" style="padding-bottom:8px; color:#64748b; border-bottom:2px solid transparent; font-size:13px; font-weight:600; cursor:pointer; white-space:nowrap;">Additional Fields</div>
                </div>
                
                <!-- PANEL 1 -->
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

                <!-- PANEL 2 -->
                <div id="qap-panel-2" class="qap-panel" style="display:none; padding-top:14px;">
                    <div class="mfg" style="margin-bottom:12px;">
                        <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Opening Balance</label>
                        <input type="number" step="0.01" name="opening_balance" id="qapOpeningBal" class="vyapar-input" placeholder="0.00" style="margin-bottom:0;">
                    </div>
                    <div class="mfg" style="margin-bottom:12px;">
                        <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">As Of Date</label>
                        <input type="date" name="opening_balance_date" id="qapOpeningDate" class="vyapar-input" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>

                <!-- 🚀 PANEL 3: Additional Fields -->
                <div id="qap-panel-3" class="qap-panel" style="display:none; padding-top:14px;">
                    <p style="font-size:11.5px; color:#64748b; margin-top:0; margin-bottom:14px;">Add custom fields (e.g. PAN, Aadhar, Vendor Code)</p>
                    
                    <?php for($i=1; $i<=4; $i++): ?>
                    <div style="margin-bottom:12px; background:#f8fafc; padding:12px; border:1px solid #e2e8f0; border-radius:8px; box-sizing: border-box;">
                        <div style="display:flex; align-items:center; justify-content:flex-start; gap:10px; width:100%; box-sizing:border-box;">
                            <input type="hidden" name="additional_field_<?php echo $i; ?>_enabled" value="0">
                            <input type="checkbox" id="qapField<?php echo $i; ?>En" name="additional_field_<?php echo $i; ?>_enabled" value="1" onchange="document.getElementById('qap_af_inputs_<?php echo $i; ?>').style.display = this.checked ? 'flex' : 'none';">
                            <label for="qapField<?php echo $i; ?>En" style="font-weight:600; color:#334155; font-size:13px; margin:0; flex:1; cursor:pointer; line-height:1.3;">Enable Custom Field <?php echo $i; ?></label>
                        </div>
                        <div id="qap_af_inputs_<?php echo $i; ?>" style="display:none; gap:10px; width:100%; margin-top:10px; flex-direction:column; box-sizing: border-box;">
                            <input type="text" id="qapField<?php echo $i; ?>Name" name="additional_field_<?php echo $i; ?>_name" placeholder="Name (e.g. PAN)" class="vyapar-input" style="width:100%; margin-bottom:0; box-sizing: border-box;">
                            <input type="text" id="qapField<?php echo $i; ?>Val" name="additional_field_<?php echo $i; ?>_value" placeholder="Value" class="vyapar-input" style="width:100%; margin-bottom:0; box-sizing: border-box;">
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>

            </div>
            <div style="padding:16px 20px; border-top:1px solid #eee; display:flex; gap:10px; flex-shrink: 0;">
                <button type="button" onclick="closeQuickAddParty()" style="flex:1; padding:12px; background:#fff; border:1px solid var(--border); border-radius:6px; font-weight:600; color:#555; cursor:pointer;">Cancel</button>
                <button type="button" onclick="saveQuickParty()" style="flex:1; padding:12px; background:var(--blue); color:#fff; border:none; border-radius:6px; font-weight:600; cursor:pointer;">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- ========================================== -->
<!-- 🚀 FULL "ADD ITEM" MODAL -->
<!-- ========================================== -->
<div class="modal-overlay" id="quickAddItemModal">
    <div class="modal-box wide" style="background:#fff; border-radius:12px; max-width:800px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); display:flex; flex-direction:column; max-height: 95vh;">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #eee;">
            <div style="display:flex; align-items:center; gap:20px;">
                <h3 style="margin:0; font-size:18px;">Add Item</h3>
                <div class="toggle-wrap">
                    <span class="toggle-lbl active" id="qaiLblProduct">Product</span>
                    <div class="toggle-switch" id="qaiTypeToggle" onclick="qaiToggleType()">
                        <div class="knob"></div>
                    </div>
                    <span class="toggle-lbl" id="qaiLblService">Service</span>
                </div>
            </div>
            <input type="hidden" name="item_type" id="qaiItemTypeInput" value="product">
            <button type="button" onclick="closeQuickAddItem()" style="background:none;border:none;font-size:26px;cursor:pointer;color:#888;">✕</button>
        </div>
        
        <div style="padding:20px; overflow-y:auto; flex: 1;">
            <form id="quickAddItemForm" onsubmit="return false;" enctype="multipart/form-data" style="margin:0;">
                
                <div class="qai-grid-2" style="margin-bottom:14px;">
                    <div class="mfg">
                        <label class="req" id="qaiLblItemName" style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Item Name</label>
                        <input type="text" class="vyapar-input" name="item_name" id="qaiName" required style="margin-bottom:0;">
                    </div>
                    <div class="mfg">
                        <label id="qaiLblItemHsn" style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Item HSN</label>
                        <input type="text" class="vyapar-input" name="hsn_code" id="qaiHsnInput" placeholder="🔍 Search HSN" style="margin-bottom:0;">
                    </div>
                    <div class="mfg">
                        <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Unit</label>
                        <select name="unit" class="vyapar-input" style="cursor: pointer; margin-bottom:0;">
                            <?php foreach ($allUnits as $u): ?>
                                <option value="<?php echo $u['unit_name']; ?>"><?php echo $u['unit_name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mfg">
                        <label class="add-img-link" for="qaiItemImageInput" style="color:var(--blue);">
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
                        <label id="qaiLblItemCode" style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Item Code</label>
                        <div style="display:flex; gap:10px;">
                            <input type="text" class="vyapar-input" name="item_code" id="qaiItemCodeInput" placeholder="Not assigned" readonly style="background:#f8fafc; margin-bottom:0;">
                            <button type="button" class="assign-code-btn" onclick="document.getElementById('qaiItemCodeInput').value='<?php echo $nextCode; ?>'">Assign Code</button>
                        </div>
                    </div>
                </div>

                <!-- 🚀 TABS -->
                <div style="display:flex; border-bottom:1px solid #eee; gap:24px; margin:20px 0 16px 0; overflow-x:auto; -webkit-overflow-scrolling:touch;">
                    <div class="qai-item-tab active" onclick="qaiSwitchTab(this, 'qai-tab-pricing')" style="padding-bottom:8px; color:var(--blue); border-bottom:2px solid var(--blue); font-size:13px; font-weight:600; cursor:pointer; white-space:nowrap;">Pricing</div>
                    <div class="qai-item-tab" id="qaiStockTab" onclick="qaiSwitchTab(this, 'qai-tab-stock')" style="padding-bottom:8px; color:#64748b; border-bottom:2px solid transparent; font-size:13px; font-weight:600; cursor:pointer; white-space:nowrap;">Stock</div>
                </div>

                <!-- PRICING TAB -->
                <div id="qai-tab-pricing" style="display:block;">
                    <div class="qai-grid-2">
                        <div class="mfg">
                            <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Purchase Price <span style="color:red">*</span></label>
                            <div class="vyapar-group">
                                <input type="number" step="0.01" name="purchase_price" id="qaiPurchasePrice" placeholder="0.00" required>
                                <div class="divider"></div>
                                <select name="purchase_price_tax_type">
                                    <option>Without Tax</option><option>With Tax</option>
                                </select>
                            </div>
                        </div>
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
                    </div>

                    <div class="qai-grid-2" style="border-top:1px solid #eee; padding-top:20px;">
                        <div class="mfg">
                            <label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Tax Rate</label>
                            <select class="vyapar-input" name="tax_rate" id="qaiTaxRate" style="cursor:pointer; margin-bottom:0;">
                                <?php foreach($taxRates as $tr): ?>
                                    <option><?php echo $tr; ?></option>
                                <?php endforeach; ?>
                            </select>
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
                </div>

                <!-- STOCK TAB -->
                <div id="qai-tab-stock" style="display:none;">
                    <div class="qai-grid-3">
                        <div class="mfg"><label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Opening Quantity</label><input class="vyapar-input" type="number" step="0.01" name="opening_qty" placeholder="0" style="margin-bottom:0;"></div>
                        <div class="mfg"><label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">At Price</label><input class="vyapar-input" type="number" step="0.01" name="at_price" placeholder="0" style="margin-bottom:0;"></div>
                        <div class="mfg"><label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">As Of Date</label><input class="vyapar-input" type="date" name="as_of_date" id="qaiAsOfDate" value="<?php echo date('Y-m-d'); ?>" style="margin-bottom:0;"></div>
                    </div>
                    <div class="qai-grid-2">
                        <div class="mfg"><label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Min Stock To Maintain</label><input class="vyapar-input" type="number" step="0.01" name="min_stock" placeholder="0" style="margin-bottom:0;"></div>
                        <div class="mfg"><label style="font-size:12px; color:#555; font-weight:600; margin-bottom:4px; display:block;">Location</label><input class="vyapar-input" type="text" name="location" placeholder="Rack / Shelf / Godown" style="margin-bottom:0;"></div>
                    </div>
                </div>
            </form>
        </div>
        <div style="padding:16px 20px; border-top:1px solid #eee; display:flex; gap:12px;">
            <button type="button" onclick="closeQuickAddItem()" style="flex:1; padding:14px; background:#f1f5f9; border:1px solid #cbd5e1; border-radius:8px; font-weight:700; color:#334155; cursor:pointer;">Cancel</button>
            <button type="button" onclick="saveQuickItem()" style="flex:1; padding:14px; background:var(--blue); color:#fff; border:none; border-radius:8px; font-weight:700; cursor:pointer;">Save</button>
        </div>
    </div>
</div>

<script>
// 🚀 INITIALIZE FLATPICKR FOR DD/MM/YYYY FORMAT
document.addEventListener("DOMContentLoaded", function() {
    if (typeof flatpickr !== 'undefined') {
        var isMobile = window.innerWidth <= 768;
        flatpickr("input[type='date'], #orderDate, #dueDate, #qapOpeningDate, #qaiAsOfDate", {
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d/m/Y",
            disableMobile: false, 
            allowInput: !isMobile,
            monthSelectorType: "dropdown",
            onReady: function(sd, ds, inst) { 
                if(typeof syncYearDropdown === 'function') syncYearDropdown(inst);
            },
            onOpen: function(sd, ds, inst) { 
                if(typeof syncYearDropdown === 'function') syncYearDropdown(inst); 
            },
            onMonthChange: function(sd, ds, inst) { if(typeof syncYearDropdown === 'function') syncYearDropdown(inst); },
            onYearChange: function(sd, ds, inst) { if(typeof syncYearDropdown === 'function') syncYearDropdown(inst); }
        });
    }
});

const PARTIES = <?php echo json_encode($parties); ?>;
const ITEMS   = <?php echo json_encode($itemsList); ?>;
const UNITS   = <?php echo json_encode($allUnits); ?>;
const TAX_RATES = <?php echo json_encode($taxRates); ?>;

<?php if (!$editMode): ?>
document.getElementById('orderDate').value = new Date().toISOString().split('T')[0];
document.getElementById('dueDate').value = new Date().toISOString().split('T')[0];
<?php endif; ?>

function openPaymentTypeModal(){ document.getElementById('paymentTypeModal').style.display = 'flex'; }
function closePaymentTypeModal(){ document.getElementById('paymentTypeModal').style.display = 'none'; }
function savePaymentType(){
    const name = document.getElementById('ptTypeName').value.trim();
    if (!name) { alert('Please enter an account display name.'); return; }
    const fd = new FormData();
    fd.append('type_name', name);
    fd.append('opening_balance', document.getElementById('ptOpeningBalance').value || 0);
    fd.append('as_of_date', new Date().toISOString().split('T')[0]);
    fetch('add_payment_type.php', { method:'POST', body: fd }).then(() => location.reload());
}

// 🚀 ROBUST ABSOLUTE DROPDOWN LOGIC
function alignDropdown(inputEl, dropdownId) {
    const rect = inputEl.getBoundingClientRect();
    const dd = document.getElementById(dropdownId);
    if (!dd) return;
    
    if (dd.parentElement !== document.body) document.body.appendChild(dd);
    
    dd.style.display = 'flex'; 
    dd.style.position = 'absolute'; 
    dd.classList.add('open');
    
    dd.style.left = (rect.left + window.scrollX) + 'px';
    dd.style.width = Math.max(rect.width, 240) + 'px';
    dd.style.top = (rect.bottom + window.scrollY + 4) + 'px';
    dd.style.maxHeight = '250px';
    dd.style.zIndex = '999999';
}

function hideDropdown(dd) {
    if (dd) {
        dd.classList.remove('open');
        dd.style.display = 'none';
        ddActiveIndex = -1; 
    }
}

function hideAllDropdowns() {
    document.querySelectorAll('.item-dropdown, .party-dropdown').forEach(hideDropdown);
}

let _lastWinWidth = window.innerWidth;
window.addEventListener('resize', () => {
    if (window.innerWidth !== _lastWinWidth) {
        hideAllDropdowns();
        _lastWinWidth = window.innerWidth;
    }
});

// ══════════════════════════════════════════════
// 🚀 SMART KEYBOARD NAVIGATION ENGINE
// ══════════════════════════════════════════════
let ddActiveIndex = -1;

document.addEventListener('keydown', function(e) {
    const isCustomerSearch = e.target.id === 'customerSearch';
    const isItemSearch = e.target.classList.contains('item-name-input');
    
    if (!isCustomerSearch && !isItemSearch) {
        ddActiveIndex = -1;
        return;
    }

    if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp' && e.key !== 'Enter') return;

    let ddRows = [];
    if (isCustomerSearch) {
        const dd = document.getElementById('partyDropdown');
        if (dd && dd.classList.contains('open')) {
            ddRows = dd.querySelectorAll('.party-dd-row'); 
        }
    } else if (isItemSearch) {
        const idMatch = e.target.getAttribute('oninput').match(/\d+/);
        if (idMatch) {
            const dd = document.getElementById('itemDd-' + idMatch[0]);
            if (dd && dd.classList.contains('open')) {
                ddRows = dd.querySelectorAll('.item-dd-row');
            }
        }
    }

    if (!ddRows || ddRows.length === 0) return;

    if (e.key === 'ArrowDown') {
        e.preventDefault();
        ddActiveIndex = Math.min(ddActiveIndex + 1, ddRows.length - 1);
        updateDdHighlight(ddRows);
    } else if (e.key === 'ArrowUp') {
        e.preventDefault();
        ddActiveIndex = Math.max(ddActiveIndex - 1, 0);
        updateDdHighlight(ddRows);
    } else if (e.key === 'Enter') {
        e.preventDefault();
        if (ddActiveIndex >= 0 && ddRows[ddActiveIndex]) {
            ddRows[ddActiveIndex].click(); 
            ddActiveIndex = -1; 
        }
    }
});

function updateDdHighlight(rows) {
    rows.forEach(r => r.classList.remove('kb-highlight'));
    if (ddActiveIndex >= 0 && rows[ddActiveIndex]) {
        rows[ddActiveIndex].classList.add('kb-highlight');
        rows[ddActiveIndex].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    }
}

document.addEventListener('input', function(e) {
    if (e.target.id === 'customerSearch' || e.target.classList.contains('item-name-input')) {
        ddActiveIndex = -1; 
    }
});


// ══════════════════════════════════════════════
// CUSTOMER SEARCH / SELECT
// ══════════════════════════════════════════════
function renderPartyDropdown(list){
    const wrap = document.getElementById('partyDdRows');
    let html = list.map(p => {
        const bal = parseFloat(p.net_balance) || 0;
        const balColor = bal < 0 ? '#e5484d' : '#1fa971';
        const balText = Math.abs(bal).toLocaleString('en-IN', {minimumFractionDigits:0});
        return `<div class="party-dd-row" onclick='selectParty(event, ${JSON.stringify(p).replace(/'/g, "&#39;")})'>
                    <div><span class="pname">${p.party_name}</span><span class="pphone" style="font-size:10.5px;color:#8792a2;display:block;">${p.phone_number||''}</span></div>
                    <div class="pbal" style="color:${balColor}">${balText}</div>
                </div>`;
    }).join('');
    
    if (!html) html = '<div style="padding:14px;color:#8792a2;font-size:12px;text-align:center;">No parties found</div>';
    wrap.innerHTML = html;
}

function filterParties(q){
    q = (q || '').toLowerCase();
    const filtered = PARTIES.filter(p => p.party_name.toLowerCase().includes(q) || (p.phone_number||'').includes(q));
    renderPartyDropdown(filtered);
    alignDropdown(document.getElementById('customerSearch'), 'partyDropdown');
}

function showPartyDropdown(){
    filterParties(document.getElementById('customerSearch').value);
}

function updatePartyBalDisplay(bal){
    const el = document.getElementById('partyBalDisplay');
    const b = parseFloat(bal) || 0;
    el.textContent = 'BAL: ' + Math.abs(b).toLocaleString('en-IN', {minimumFractionDigits:0});
    el.style.color = b < 0 ? '#e5484d' : '#1fa971';
}

function selectParty(e, p){
    if (e) e.stopPropagation();
    document.getElementById('customerSearch').value = p.party_name;
    document.getElementById('partyIdInput').value = p.id;
    hideAllDropdowns();
    updatePartyBalDisplay(p.net_balance);
    document.activeElement.blur(); 
}

// ══════════════════════════════════════════════
// 🚀 ADD PARTY MODAL FUNCTIONS
// ══════════════════════════════════════════════
function quickAddPartyPrompt(){
    const modal = document.getElementById('quickAddPartyModal');
    if(modal) {
        hideAllDropdowns();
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
    document.getElementById('quickAddPartyModal').classList.remove('open');
}
function saveQuickParty(){
    const name = document.getElementById('qapName').value.trim();
    if(!name) { alert('Party Name is required'); return; }
    
    const fd = new FormData(document.getElementById('quickAddPartyForm'));
    
    fetch('add_party.php', { method:'POST', body: fd })
    .then(r => r.json())
    .then(data => {
        const newParty = { id: data.party ? data.party.id : data.party_id, party_name: name, phone_number: fd.get('phone_number'), net_balance: 0 };
        PARTIES.push(newParty);
        selectParty(null, newParty);
        closeQuickAddParty();
    })
    .catch(() => { alert('Party added!'); location.reload(); });
}

function switchQapTab(btn, panelId) {
    document.querySelectorAll('.qap-tab').forEach(t => {
        t.classList.remove('active');
        t.style.color = '#64748b';
        t.style.borderBottomColor = 'transparent';
    });
    btn.classList.add('active');
    btn.style.color = 'var(--blue)';
    btn.style.borderBottomColor = 'var(--blue)';
    
    document.querySelectorAll('.qap-panel').forEach(p => p.style.display = 'none');
    document.getElementById(panelId).style.display = 'block';
}

<?php if ($prefillMode && !empty($existingOrder['party_id'])): ?>
(function(){
    const pre = PARTIES.find(p => p.id == <?php echo (int)$existingOrder['party_id']; ?>);
    if (pre) updatePartyBalDisplay(pre.net_balance);
})();
<?php endif; ?>

// ══════════════════════════════════════════════
// ITEM ROWS & DYNAMIC DROPDOWN
// ══════════════════════════════════════════════
let rowCounter = 0;
function unitOptions(selected){
    return UNITS.map(u => `<option value="${u.unit_name}" ${u.unit_name===selected?'selected':''}>${u.unit_name}</option>`).join('')
        + `<option value="__add_new__">+ Add New Unit</option>`;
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
        <td style="position:relative;">
            <input type="text" class="item-name-input" placeholder="Item name" autocomplete="off"
                   oninput="filterItems(${id}, this.value, this)" 
                   onfocus="filterItems(${id}, this.value, this)" 
                   onclick="filterItems(${id}, this.value, this)">
            <input type="hidden" class="item-id-input" name="item_id[]">
            <input type="hidden" class="item-name-hidden" name="item_name[]">
            
            <div class="item-dropdown" id="itemDd-${id}"></div>
        </td>
        <td><input type="number" step="0.01" class="qty-input" name="qty[]" value="1" oninput="calcRow(${id})"></td>
        <td><select class="unit-input" name="unit[]" onchange="handleUnitChange(this,${id})">${unitOptions('NONE')}</select></td>
        <td>
            <div style="display:flex; flex-direction:column; gap:4px; min-width: 95px;">
                <input type="number" step="0.01" class="price-input" name="price_per_unit[]" value="0" oninput="calcRow(${id})" style="width:100%;">
                <select class="price-tax-select" name="price_tax_type[]" onchange="calcRow(${id})">
                    <option value="Without Tax">Without Tax</option>
                    <option value="With Tax">With Tax</option>
                </select>
            </div>
        </td>
        <td>
            <input type="number" step="0.01" class="disc-pct-input" name="discount_percent[]" placeholder="%" value="0" oninput="calcRow(${id})">
            <div class="calc-mini">₹<span class="disc-amt-display">0.00</span></div>
        </td>
        <td>
            <select class="tax-input" name="tax_rate[]" onchange="calcRow(${id})">${taxOptions()}</select>
            <div class="calc-mini">₹<span class="tax-amt-display">0.00</span></div>
        </td>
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

function filterItems(id, q, inputEl){
    const dd = document.getElementById('itemDd-' + id);
    if (!inputEl || !dd) return;
    
    q = (q || '').toLowerCase();
    const filtered = ITEMS.filter(it => it.item_name.toLowerCase().includes(q));
    
    let html = `<div class="item-dd-header" style="position:sticky; top:0; background:#f0f4fa; color:var(--blue); font-weight:700; padding:12px; text-align:center; border-bottom:1px solid #eee; z-index:10; cursor:pointer;" onclick="quickAddItemPrompt(${id}, '${q.replace(/'/g, "\\'")}')">➕ Add New Item</div>`;
    
    html += `<div class="item-dd-rows" style="overflow-y:auto; flex:1;">`;
    html += filtered.map(it =>
        `<div class="item-dd-row" onclick='selectItem(event, ${id}, ${JSON.stringify(it).replace(/'/g, "&#39;")})'>
            <span>${it.item_name}</span><span style="color:#8792a2">₹${it.purchase_price || it.sale_price}</span>
        </div>`
    ).join('');
    
    if (filtered.length === 0) {
        html += `<div style="padding:14px;color:#8792a2;font-size:12px;text-align:center;">No items found</div>`;
    }
    html += `</div>`;
    
    dd.innerHTML = html;
    alignDropdown(inputEl, 'itemDd-' + id);
}

function selectItem(e, id, it){
    if (e) e.stopPropagation();
    try {
        const tr = document.getElementById('row-' + id);
        tr.querySelector('.item-name-input').value = it.item_name;
        tr.querySelector('.item-id-input').value = it.id;
        tr.querySelector('.item-name-hidden').value = it.item_name;
        tr.querySelector('.price-input').value = it.purchase_price || it.sale_price || 0;
        if (it.unit) tr.querySelector('.unit-input').value = it.unit;
        
        calcRow(id);
    } catch(err) {
        console.error(err);
    }
    hideAllDropdowns();
    document.activeElement.blur(); 
}

document.addEventListener('click', function(e){
    if (!e.target.closest('.customer-box')) hideDropdown(document.getElementById('partyDropdown'));
    if (!e.target.closest('.item-name-input') && !e.target.closest('.item-dropdown')) {
        document.querySelectorAll('.item-dropdown').forEach(hideDropdown);
    }
});

document.addEventListener('scroll', function(e){
    if (e.target.classList && e.target.classList.contains('table-responsive-wrapper')) {
        document.querySelectorAll('.item-dropdown').forEach(hideDropdown);
    }
}, true);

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

    document.getElementById('totalQty').innerHTML = `<span>${totalQty}</span>`;
    document.getElementById('totalDiscount').innerHTML = `<span>₹${totalDisc.toFixed(2)}</span>`;
    document.getElementById('totalTax').innerHTML = `<span>₹${totalTax.toFixed(2)}</span>`;
    document.getElementById('totalAmount').innerHTML = `<span>₹${totalAmt.toFixed(2)}</span>`;

    const finalTotalInput = document.getElementById('finalTotal');
    let roundOff = 0, finalTotal = totalAmt;
    if (document.getElementById('roundOffCheck').checked){ finalTotal = Math.round(totalAmt); roundOff = finalTotal - totalAmt; }
    document.getElementById('roundOffAmt').value = roundOff.toFixed(2);

    // If the client manually typed a Total, keep their number instead of
    // overwriting it with the auto-calculated one — until a line item
    // changes again, which resets back to auto-calculate as usual.
    if (finalTotalInput.dataset.manualOverride === '1') {
        finalTotal = parseFloat(finalTotalInput.value) || 0;
    } else {
        finalTotalInput.value = finalTotal.toFixed(2);
    }

    document.getElementById('hiddenSubtotal').value = totalAmt.toFixed(2);
    document.getElementById('hiddenDiscountTotal').value = totalDisc.toFixed(2);
    document.getElementById('hiddenTaxTotal').value = totalTax.toFixed(2);
    document.getElementById('hiddenRoundOff').value = roundOff.toFixed(2);
    document.getElementById('hiddenFinalTotal').value = finalTotal.toFixed(2);
    calcBalance();
}

// 🚀 Lets the client override the auto-calculated Total by typing directly
// into it. The manual value sticks until a line item (qty/price/discount/
// tax/round-off) changes again, at which point it goes back to
// auto-calculating from the items as normal.
function handleManualTotalEdit(input){
    input.dataset.manualOverride = '1';
    const finalTotal = parseFloat(input.value) || 0;
    document.getElementById('hiddenFinalTotal').value = finalTotal.toFixed(2);
    calcBalance();
}

function toggleAdvance(){
    const checked = document.getElementById('advanceCheck').checked;
    const input = document.getElementById('advanceInput');
    input.disabled = !checked;
    if (!checked) input.value = 0;
    calcBalance();
}

function calcBalance(){
    const finalTotal = parseFloat(document.getElementById('finalTotal').value) || 0;
    const advance = document.getElementById('advanceCheck').checked ? (parseFloat(document.getElementById('advanceInput').value) || 0) : 0;
    const bal = Math.max(finalTotal - advance, 0);
    document.getElementById('balanceDisplay').textContent = bal.toFixed(2);
}

// ══════════════════════════════════════════════
// 🚀 ADD ITEM MODAL FUNCTIONS (WITH DYNAMIC LABELS)
// ══════════════════════════════════════════════
let _quickAddItemRowId = null;

function quickAddItemPrompt(rowId, typedName){
    _quickAddItemRowId = rowId;
    const modal = document.getElementById('quickAddItemModal');
    if(modal) {
        hideAllDropdowns();
        
        const sw = document.getElementById('qaiTypeToggle');
        if (sw && sw.classList.contains('service')) {
            sw.classList.remove('service');
            document.getElementById('qaiLblProduct').classList.add('active');
            document.getElementById('qaiLblService').classList.remove('active');
            document.getElementById('qaiItemTypeInput').value = 'product';
            document.getElementById('qaiStockTab').style.display = 'block';
            document.getElementById('qaiLblItemName').innerHTML = 'Item Name <span style="color:red">*</span>';
            document.getElementById('qaiLblItemHsn').textContent = 'Item HSN';
            document.getElementById('qaiLblItemCode').textContent = 'Item Code';
            document.getElementById('qaiHsnInput').placeholder = '🔍 Search HSN';
        }

        modal.classList.add('open');
        const nameInput = document.getElementById('qaiName');
        if(nameInput) {
            nameInput.value = typedName || '';
            setTimeout(() => nameInput.focus(), 50);
        }
    }
}

function closeQuickAddItem(){
    document.getElementById('quickAddItemModal').classList.remove('open');
}

function qaiSwitchTab(btn, panelId) {
    document.querySelectorAll('.qai-item-tab').forEach(t => {
        t.classList.remove('active');
        t.style.color = '#64748b';
        t.style.borderBottomColor = 'transparent';
    });
    btn.classList.add('active');
    btn.style.color = 'var(--blue)';
    btn.style.borderBottomColor = 'var(--blue)';
    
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
        
        const lbl = document.getElementById('qaiLblItemName');
        if(lbl) lbl.innerHTML = 'Service Name <span style="color:red">*</span>';
        const lblHsn = document.getElementById('qaiLblItemHsn');
        if(lblHsn) lblHsn.textContent = 'Service HSN';
        const lblCode = document.getElementById('qaiLblItemCode');
        if(lblCode) lblCode.textContent = 'Service Code';
        document.getElementById('qaiHsnInput').placeholder = '🔍 Search Service HSN';
    } else {
        document.getElementById('qaiStockTab').style.display = 'block';
        
        const lbl = document.getElementById('qaiLblItemName');
        if(lbl) lbl.innerHTML = 'Item Name <span style="color:red">*</span>';
        const lblHsn = document.getElementById('qaiLblItemHsn');
        if(lblHsn) lblHsn.textContent = 'Item HSN';
        const lblCode = document.getElementById('qaiLblItemCode');
        if(lblCode) lblCode.textContent = 'Item Code';
        document.getElementById('qaiHsnInput').placeholder = '🔍 Search HSN';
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

function saveQuickItem(){
    const name = document.getElementById('qaiName').value.trim();
    if(!name) { alert('Name is required'); return; }
    
    const fd = new FormData(document.getElementById('quickAddItemForm'));
    
    fetch('add_item.php', { method:'POST', body: fd })
    .then(r => r.json())
    .then(data => {
        const newItem = { id: data.item_id || data.id || '', item_name: name, purchase_price: fd.get('purchase_price') || fd.get('sale_price') || 0, unit: fd.get('unit') || 'PCS' };
        ITEMS.push(newItem);
        if (_quickAddItemRowId) selectItem(null, _quickAddItemRowId, newItem);
        closeQuickAddItem();
    })
    .catch(() => { alert('Saved successfully!'); location.reload(); });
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

function submitForPrint(){
    const form = document.getElementById('poForm');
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

<?php if ($prefillMode): ?>
<?php if (!empty($existingOrder['description'])): ?>
document.getElementById('descToggle').checked = true;
document.getElementById('descArea').style.display = 'block';
<?php endif; ?>
<?php if (!empty($existingOrder['terms_conditions'])): ?>
document.getElementById('termsToggle').checked = true;
document.getElementById('termsArea').style.display = 'block';
<?php endif; ?>
<?php if (!empty($existingOrder['advance_amount']) && (float)$existingOrder['advance_amount'] > 0): ?>
document.getElementById('advanceCheck').checked = true;
document.getElementById('advanceInput').disabled = false;
<?php endif; ?>
calcBalance();
<?php endif; ?>
</script>
  <script src="enter-key-nav.js"></script>
</body>
</html>