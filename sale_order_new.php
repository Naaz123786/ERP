<?php
if (session_status() === PHP_SESSION_NONE && !headers_sent()) { session_start(); }
if (!isset($activePage)) $activePage = '';
$portalType = $_SESSION['portal_type'] ?? 'company';
$isCompanyPortal = ($portalType === 'company');
$currentPage = basename($_SERVER['PHP_SELF']); 
$showCompanyModules = true;

// 🚀 SAFE TRIAL COUNTDOWN ENGINE
$showTrialBanner = false;
$trialDaysLeft = 0;
$trialExpiryDate = '';

if (isset($_SESSION['trial_days_left'], $_SESSION['trial_is_paid_plan']) && !$_SESSION['trial_is_paid_plan']) {
    $showTrialBanner = true;
    $trialDaysLeft = max(0, (int)$_SESSION['trial_days_left']);
    if (!empty($_SESSION['trial_expires_at'])) {
        $trialExpiryDate = date('d M Y', strtotime($_SESSION['trial_expires_at']));
    }
}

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
$existingEst = null;
$existingItems = [];

// Fetching Data (including phone_number)
if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
    $editId = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT e.*, p.party_name, p.phone_number FROM sale_orders e LEFT JOIN parties p ON p.id = e.party_id WHERE e.id = ? AND e.company_id = ?");
    $stmt->execute([$editId, $company_id]);
    $existingEst = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($existingEst) {
        $editMode = true;
        $stmt = $pdo->prepare("SELECT * FROM sale_order_items WHERE order_id = ?");
        $stmt->execute([$editId]);
        $existingItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} elseif (isset($_GET['duplicate']) && (int)$_GET['duplicate'] > 0) {
    $dupId = (int)$_GET['duplicate'];
    $stmt = $pdo->prepare("SELECT e.*, p.party_name, p.phone_number FROM sale_orders e LEFT JOIN parties p ON p.id = e.party_id WHERE e.id = ? AND e.company_id = ?");
    $stmt->execute([$dupId, $company_id]);
    $existingEst = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($existingEst) {
        $duplicateMode = true;
        $stmt = $pdo->prepare("SELECT * FROM sale_order_items WHERE order_id = ?");
        $stmt->execute([$dupId]);
        $existingItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// 🚀 ROBUST CHECK FOR BANNER DISPLAY (Uses ID directly if editMode is false but saved=1 is true)
$showSavedBanner = false;
$bannerEst = null;

if (isset($_GET['saved']) && $_GET['saved'] == '1') {
    $showSavedBanner = true;
    if ($editMode && $existingEst) {
        $bannerEst = $existingEst;
    } elseif (isset($_GET['id'])) {
        // Fallback for new saves that don't trigger edit mode natively
        $bannerId = (int)$_GET['id'];
        $stmt = $pdo->prepare("SELECT e.*, p.party_name, p.phone_number FROM sale_orders e LEFT JOIN parties p ON p.id = e.party_id WHERE e.id = ? AND e.company_id = ?");
        $stmt->execute([$bannerId, $company_id]);
        $bannerEst = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

$prefillMode = $editMode || $duplicateMode;

$stmt = $pdo->prepare("SELECT COUNT(*) FROM sale_orders WHERE company_id = ?");
$stmt->execute([$company_id]);
$nextRefNum = $editMode ? $existingEst['order_no'] : $stmt->fetchColumn() + 1;

$stmt = $pdo->prepare("
    SELECT p.id, p.party_name, p.phone_number,
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM sales WHERE party_id = p.id),0) -
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM purchases WHERE party_id = p.id),0) AS net_balance
    FROM parties p WHERE p.company_id = ? ORDER BY p.party_name ASC
");
$stmt->execute([$company_id]);
$parties = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT id, item_name, unit, sale_price, tax_rate FROM items WHERE company_id = ? ORDER BY item_name ASC");
$stmt->execute([$company_id]);
$itemsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT category_name FROM categories WHERE company_id = ? ORDER BY category_name ASC");
$stmt->execute([$company_id]);
$customCategories = $stmt->fetchAll(PDO::FETCH_COLUMN);
$builtInCategories = ['Electronics', 'Textile', 'Grocery', 'Stationery', 'Other'];
$allCategories = array_unique(array_merge($builtInCategories, $customCategories));

$stmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE company_id = ?");
$stmt->execute([$company_id]);
$nextCodeNum = $stmt->fetchColumn() + 1;
$nextCode = 'ITM' . str_pad($nextCodeNum, 4, '0', STR_PAD_LEFT);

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

$taxRates = ['NONE','IGST@0%','GST@0%','IGST@0.25%','GST@0.25%','IGST@3%','GST@3%','IGST@5%','GST@5%','IGST@12%','GST@12%','IGST@18%','GST@18%','IGST@28%','GST@28%','IGST@40%','GST@40%'];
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
<title><?php echo $editMode ? 'Edit' : 'New'; ?> Sale Order — Successworks</title>
<link href="app-layout.css?v=<?php echo file_exists('app-layout.css') ? filemtime('app-layout.css') : time(); ?>" rel="stylesheet">
<link href="share-print-buttons.css?v=<?php echo file_exists('share-print-buttons.css') ? filemtime('share-print-buttons.css') : time(); ?>" rel="stylesheet">

<!-- FLATPICKR FOR DD/MM/YYYY FORMAT -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="tax-calc.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/localforage/1.10.0/localforage.min.js"></script>

<style>
    .inv-page{max-width:1180px;margin:0 auto;background:#fff;border:1px solid var(--border);border-radius:10px;overflow:hidden;}
    .inv-topbar{display:flex;align-items:center;justify-content:space-between;padding:14px 24px;border-bottom:1px solid var(--border);}
    .inv-title-row{display:flex;align-items:center;gap:18px;}
    .inv-title-row h2{font-size:16px;font-weight:800;margin:0; display:flex; align-items:center;}

    .inv-body{padding:22px 24px;}
    .inv-header-grid{display:grid;grid-template-columns:1fr 1fr;gap:30px;margin-bottom:20px;}
    .customer-box{position:relative;}
    .customer-box label{font-size:11px;color:var(--muted);font-weight:600;}
    .customer-box label.req::after{content:' *';color:var(--red);}
    .cust-input-row{display:flex;gap:10px;margin-top:5px;}
    .cust-select-wrap{position:relative;flex:1;}
    .cust-select-wrap input{ width:100%;padding:8px 30px 8px 2px;cursor:pointer;background:transparent; border:none;border-bottom:1.5px solid #d8dfec;border-radius:0; }
    .cust-select-wrap input:focus{border-bottom-color:var(--red);box-shadow:none;}
    .cust-select-wrap::after{content:'▾';position:absolute;right:8px;top:8px;color:var(--muted);pointer-events:none;font-size:12px;}
    
    .party-dropdown, .item-dropdown { position: absolute; background: #fff; border: 1px solid var(--border); border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,0.2); z-index: 999999; max-height: 260px; overflow: hidden; display: none; flex-direction: column; }
    .party-dropdown.open, .item-dropdown.open { display: flex; }
    
    .party-dd-header, .item-dd-header { position: sticky; top: 0; z-index: 10; padding:12px 14px; color:var(--red); font-size:13.5px; font-weight:700; cursor:pointer; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:8px; justify-content:center; background:#fff5f5; flex-shrink: 0; }
    .party-dd-rows, .item-dd-rows { overflow-y: auto; flex: 1; }
    .party-dd-row, .item-dd-row {display:flex;justify-content:space-between;padding:12px 14px;cursor:pointer;font-size:14px; border-bottom:1px solid #f1f5f9;}
    .party-dd-row:hover, .item-dd-row:hover {background:#f7f9fc;}
    .party-dd-row .pname{font-weight:600;}
    .party-dd-row .pphone{font-size:10.5px;color:var(--muted);display:block;}
    .party-dd-row .pbal{font-size:13px;font-weight:700;}

    .inv-meta{display:flex;flex-direction:column;gap:10px;align-items:flex-end;}
    .inv-meta-row{display:flex;align-items:center;gap:14px;font-size:12.5px; width: 100%; justify-content: flex-end;}
    .inv-meta-row label{color:var(--muted);min-width:110px;text-align:right;}
    .inv-meta-row input, .inv-meta-row select{ width:100%; max-width:180px; min-width:150px; box-sizing:border-box; border:none; border-bottom:1.5px solid #d8dfec; border-radius:0; background:transparent; padding:7px 4px; }
    .inv-meta-row input:focus, .inv-meta-row select:focus{border-bottom-color:var(--red);box-shadow:none;}
    .inv-meta-row input[readonly]{background:transparent;border-bottom-style:dashed; cursor: pointer;}

    .table-responsive-wrapper { width: 100% !important; overflow-x: auto !important; -webkit-overflow-scrolling: touch !important; display: block !important; margin-bottom: 16px; border: 1px solid var(--border); border-radius: 8px; }
    
    .inv-table { 
        width: 100% !important; 
        min-width: 1050px !important; 
        table-layout: fixed !important; 
        border-collapse: collapse; 
        font-size: 12.5px; 
        margin-bottom: 6px; 
    }
    .inv-table th { background:#f7f9fc; padding:9px 10px; text-align:left; font-size:10.5px; text-transform:uppercase; color:var(--muted); font-weight:700; border-bottom:1px solid var(--border); box-sizing: border-box; white-space: nowrap; }
    .inv-table td { padding:10px 8px !important; border-bottom:1px solid #f0f2f6; position:relative; box-sizing: border-box; }
    
    .item-name-input { width: 100% !important; box-sizing: border-box; }
    .inv-table input, .inv-table select { width: 100% !important; border: 1px solid var(--border) !important; border-radius: 5px !important; padding: 8px !important; font-size: 13px !important; background: #fff !important; box-sizing: border-box; }
    .inv-table input:focus, .inv-table select:focus { border-color:var(--red) !important; }
    
    .price-tax-select {
        display: block !important; border: none !important; background: transparent !important; color: var(--red) !important;
        font-weight: 700 !important; padding: 6px 20px 6px 0 !important; margin-top: 6px !important; font-size: 12.5px !important;
        width: 100% !important; outline: none !important; appearance: none !important; -webkit-appearance: none !important;
        background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23e5484d' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e") !important;
        background-repeat: no-repeat !important; background-position: right center !important; background-size: 14px !important; cursor: pointer; box-sizing: border-box;
    }
    .price-tax-select:focus { background-color: #fef2f2 !important; border-radius: 4px !important; padding-left: 4px !important; }
    
    .row-amount{font-weight:700;text-align:right;padding-right:10px !important;}
    .del-row-btn{background:none;border:none;color:var(--red);cursor:pointer;font-size:16px;}
    .add-row-btn{color:var(--red);font-size:12.5px;font-weight:700;background:none;border:none;cursor:pointer;padding:12px 0;}
    
    .inv-totals-row{display:flex;justify-content:flex-end;gap:40px;padding:12px 10px;font-size:13.5px;font-weight:700;border-top:1px solid var(--border);}
    .inv-bottom-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;margin-top:22px;align-items:start;}
    .bottom-link-btn{background:#f7f9fc;border:1px solid var(--border);border-radius:8px;padding:11px 14px;font-size:12px;color:var(--muted); cursor:pointer;display:flex;align-items:center;gap:8px;font-weight:600;}
    .bottom-link-btn:hover{border-color:var(--red);color:var(--red);}
    .terms-box select{ width:100%;margin-bottom:8px;border:none;border-bottom:1.5px solid #d8dfec;border-radius:0;background:transparent;padding:8px 2px; }
    .terms-box select:focus{border-bottom-color:var(--red);box-shadow:none;}
    .terms-preview{border:1px solid var(--border);border-radius:6px;padding:10px 12px;font-size:11.5px;color:var(--muted);min-height:60px;font-style:italic;}

    .round-total-box{display:flex;flex-direction:column;align-items:flex-end;gap:10px;}
    .round-off-row{display:flex;align-items:center;gap:10px;font-size:12.5px;}
    .round-off-row input[type=text]{width:80px;text-align:right;}
    .final-total-row{display:flex;align-items:center;gap:14px;}
    .final-total-row label{font-weight:700;font-size:13px;}
    .final-total-row input{width:140px;text-align:right;font-weight:800;font-size:14px;color:var(--red);border:1px solid var(--border);border-radius:6px;padding:8px 10px;}

    .inv-footer{display:flex;justify-content:flex-end;gap:10px;padding:16px 24px;border-top:1px solid var(--border);}
    .btn-red{background:#e5484d;color:#fff;}
    .btn-red:hover{background:#c93d42;}

    .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.6); z-index: 999999 !important; align-items: center; justify-content: center; padding: 10px; box-sizing: border-box;}
    .modal-overlay.open { display: flex !important; }
    .mfg { margin-bottom: 14px; }
    .mfg label { font-size: 12px; color: #555; font-weight: 600; display: block; margin-bottom: 4px; }
    .vyapar-input { width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 6px; box-sizing: border-box; background: #fff; outline:none; font-size:14px; color:#334155;}
    .vyapar-input:focus { border-color:var(--red); box-shadow: 0 0 0 3px rgba(229,72,77,0.1); }

    .toggle-wrap{display:flex;align-items:center;gap:12px;}
    .toggle-lbl{font-size:13px;font-weight:600;color:var(--muted);cursor:pointer;transition:color 0.2s;}
    .toggle-lbl.active{color:var(--red);}
    .toggle-switch{width:44px;height:24px;background:var(--red);border-radius:100px;position:relative;cursor:pointer;flex-shrink:0;}
    .toggle-switch .knob{width:18px;height:18px;background:#fff;border-radius:50%;position:absolute;top:3px;left:3px;transition:left .2s cubic-bezier(0.4, 0, 0.2, 1);box-shadow:0 1px 3px rgba(0,0,0,.3);}
    .toggle-switch.service .knob{left:23px;}
    .modal-box.wide{width:800px;max-width:100%;}
    
    @media screen and (max-width: 768px) {
        .inv-header-grid, .inv-bottom-grid { grid-template-columns: 1fr !important; gap: 16px !important; }
        .inv-meta { align-items: stretch; width: 100%; }
        .inv-meta-row { flex-direction: row; justify-content: space-between; width: 100%; margin-bottom: 6px; }
        .inv-meta-row label { text-align: left; min-width: auto; }
        .inv-meta-row input, .inv-meta-row select { width: 60%; flex: 1; margin-left: 10px; }
        .modal-box { height: 95vh; margin: auto; display: flex; flex-direction: column; }
        
        .inv-totals-row { display: grid !important; grid-template-columns: repeat(2, 1fr) !important; gap: 16px 12px !important; padding: 16px !important; background: #f8fafc !important; border-radius: 8px; margin-top: 10px; }
        .inv-totals-row span { display: flex !important; flex-direction: column !important; font-size: 13px !important; color: var(--muted) !important; font-weight: 600 !important; }
        .inv-totals-row span span { font-size: 17px !important; font-weight: 800 !important; color: var(--red) !important; margin-top: 4px !important; }
        
        .inv-footer { display: grid !important; grid-template-columns: 1fr 1fr !important; gap: 12px !important; padding: 16px !important; }
        .inv-footer button { width: 100% !important; padding: 14px 10px !important; font-size: 14px !important; margin: 0 !important; justify-content: center !important; }
    }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Sale Order &gt; <?php echo $editMode ? 'Edit' : 'New'; ?></div>
            <div class="topbar-actions">
                <a href="sale_orders_list.php" class="btn btn-outline">← Back to List</a>
            </div>
        </div>

        <div class="content">
        <div class="inv-page">

            <form id="estForm" action="save_sale_order.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="sale_order_id" value="<?php echo $editMode ? $existingEst['id'] : ''; ?>">

                <div class="inv-topbar">
                    <div class="inv-title-row">
                        <h2>Sale Order #<?php echo htmlspecialchars($nextRefNum); ?> <span id="networkBadge" style="font-size:11px; padding:4px 8px; border-radius:4px; margin-left:10px; font-weight:bold;"></span></h2>
                    </div>
                </div>

                <div class="inv-body">
                    <div class="inv-header-grid">
                        <div>
                            <div class="customer-box">
                                <label class="req">Party</label>
                                <div class="cust-input-row">
                                    <div class="cust-select-wrap">
                                        <input type="text" id="customerSearch" placeholder="Search by Name/Phone" autocomplete="off"
                                               value="<?php echo $prefillMode ? htmlspecialchars($existingEst['party_name'] ?? '') : ''; ?>"
                                               oninput="filterParties(this.value)" onfocus="filterParties(this.value)" onclick="filterParties(this.value)">
                                    </div>
                                </div>
                                <input type="hidden" name="party_id" id="partyIdInput" value="<?php echo $prefillMode ? $existingEst['party_id'] : ''; ?>" required>

                                <div class="party-dropdown" id="partyDropdown">
                                    <div class="party-dd-header" onclick="quickAddPartyPrompt()">➕ Add Party</div>
                                    <div class="party-dd-rows" id="partyDdRows"></div>
                                </div>
                            </div>
                        </div>

                        <div class="inv-meta">
                            <div class="inv-meta-row">
                                <label>Order No.</label>
                                <input type="text" name="order_no" value="<?php echo htmlspecialchars($nextRefNum); ?>" readonly>
                            </div>
                            <div class="inv-meta-row">
                                <label>Order Date</label>
                                <input type="text" name="order_date" id="orderDate" value="<?php echo $editMode ? $existingEst['order_date'] : ''; ?>" readonly style="background: #fff; cursor: pointer;">
                            </div>
                            <div class="inv-meta-row">
                                <label>State of supply</label>
                                <select name="state_of_supply">
                                    <option value="">Select</option>
                                    <?php foreach ($indianStates as $st): ?>
                                        <option <?php echo ($prefillMode && $existingEst['state_of_supply'] === $st) ? 'selected' : ''; ?>><?php echo $st; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive-wrapper">
                        <table class="inv-table">
                            <thead>
                                <tr>
                                    <th style="width:40px;">#</th>
                                    <th style="width:280px;">Item</th>
                                    <th style="width:90px;">Qty</th>
                                    <th style="width:110px;">Unit</th>
                                    <th style="width:140px;">Price/Unit</th>
                                    <th style="width:100px;">Discount</th>
                                    <th style="width:130px;">Tax</th>
                                    <th style="width:120px; text-align:right;">Amount</th>
                                    <th style="width:40px;"></th>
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

                    <div class="inv-bottom-grid">
                        <div class="terms-box">
                            <label style="font-size:11px;color:var(--muted);font-weight:600;">Terms & Conditions</label>
                            <select id="termsSelect" onchange="updateTermsPreview()">
                                <option value="">Select Title</option>
                                <option value="This sale order is valid for 15 days from the date of issue.">Standard Terms</option>
                                <option value="Prices are subject to change without prior notice.">Pricing Terms</option>
                            </select>
                            <div class="terms-preview" id="termsPreview">Selected terms and conditions appear here</div>
                            <input type="hidden" name="terms_conditions" id="termsHidden">
                        </div>

                        <div style="display:flex;flex-direction:column;gap:10px;">
                            <label class="bottom-link-btn" for="descToggle">📝 Add Description</label>
                            <textarea name="description" id="descArea" style="display:none;border:1px solid var(--border);border-radius:6px;padding:8px;font-size:13px;" rows="3" placeholder="Description..."></textarea>
                            <input type="checkbox" id="descToggle" style="display:none;" onchange="document.getElementById('descArea').style.display=this.checked?'block':'none'">

                            <label class="bottom-link-btn" for="imgInput">📷 <span id="imgBtnLabel"><?php echo ($editMode && !empty($existingEst['image_path'])) ? 'Change Image' : 'Add Image'; ?></span></label>
                            <input type="file" name="order_image" id="imgInput" accept="image/*" style="display:none;" onchange="showFileName(this,'imgFileName');previewAttachedImage(this,'imgPreview')">
                            <span id="imgFileName" style="font-size:11px;color:var(--green);"></span>
                            <?php if ($editMode && !empty($existingEst['image_path'])): ?>
                                <a href="<?php echo htmlspecialchars($existingEst['image_path']); ?>" target="_blank">
                                    <img id="imgPreview" src="<?php echo htmlspecialchars($existingEst['image_path']); ?>" style="width:64px;height:64px;object-fit:cover;border-radius:6px;border:1px solid var(--border);">
                                </a>
                            <?php else: ?>
                                <img id="imgPreview" src="" style="display:none;width:64px;height:64px;object-fit:cover;border-radius:6px;border:1px solid var(--border);">
                            <?php endif; ?>

                            <label class="bottom-link-btn" for="docInput">📄 <?php echo ($editMode && !empty($existingEst['document_path'])) ? 'Change Document' : 'Add Document'; ?></label>
                            <input type="file" name="order_document" id="docInput" style="display:none;" onchange="showFileName(this,'docFileName')">
                            <span id="docFileName" style="font-size:11px;color:var(--green);"></span>
                            <?php if ($editMode && !empty($existingEst['document_path'])): ?>
                                <a href="<?php echo htmlspecialchars($existingEst['document_path']); ?>" target="_blank" style="font-size:11px;color:var(--red);font-weight:700;">✓ Current document (click to view)</a>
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
                                <input type="checkbox" id="roundOffCheck" checked onchange="calcTotals()" style="appearance:auto; width:20px;height:20px;cursor:pointer;">
                                <label for="roundOffCheck" style="cursor:pointer;">Round Off</label>
                                <input type="text" id="roundOffAmt" readonly style="background:#f7f9fc;">
                            </div>
                            <div class="final-total-row">
                                <label>Total</label>
                                <input type="text" id="finalTotal" readonly>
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
                    <?php if ($editMode): ?>
                    <!-- Optional Manual Share link for edit mode -->
                    <button type="button" class="btn btn-outline" onclick="shareDocumentWhatsApp(<?php echo htmlspecialchars(json_encode($existingEst['phone_number'] ?? '')); ?>, <?php echo htmlspecialchars(json_encode($existingEst['order_no'])); ?>, document.getElementById('finalTotal').value, <?php echo $existingEst['id']; ?>, document.getElementById('partyIdInput').value, document.getElementById('customerSearch').value, this, <?php echo htmlspecialchars(json_encode(md5($existingEst['id'] . $company_id . 'SuccessWorks2026'))); ?>, 'sale_order')">💬 Share</button>
                    <?php else: ?>
                    <button type="button" class="btn btn-outline" onclick="alert('Please save the sale order first before sharing.')">💬 Share</button>
                    <?php endif; ?>
                    
                    <button type="submit" name="action" value="print" class="btn btn-outline">🖨 Print</button>
                    <button type="submit" name="action" value="save" class="btn btn-red">Save</button>
                </div>
            </form>
        </div>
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
                    <div class="qap-tab active" onclick="switchQapTab(this, 'qap-panel-1')" style="padding-bottom:8px; border-bottom:2px solid var(--red); color:var(--red); font-size:13px; font-weight:600; cursor:pointer; white-space:nowrap;">GST & Address</div>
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
                        <input type="date" name="opening_balance_date" id="qapOpeningDate" class="vyapar-input" style="margin-bottom:0;" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>

                <!-- PANEL 3 -->
                <div id="qap-panel-3" class="qap-panel" style="display:none; padding-top:14px;">
                    <p style="font-size:11.5px; color:#64748b; margin-top:0; margin-bottom:14px;">Add custom fields (e.g. PAN, Aadhar, Vendor Code)</p>
                    
                    <?php for($i=1; $i<=4; $i++): ?>
                    <div style="margin-bottom:12px; background:#f8fafc; padding:12px; border:1px solid #e2e8f0; border-radius:8px; box-sizing: border-box;">
                        <label style="display:flex !important; align-items:center !important; justify-content:flex-start !important; gap:10px !important; width:100% !important; margin:0 !important; cursor:pointer !important;">
                            <input type="hidden" name="additional_field_<?php echo $i; ?>_enabled" value="0">
                            <input type="checkbox" id="qapField<?php echo $i; ?>En" name="additional_field_<?php echo $i; ?>_enabled" value="1" onchange="document.getElementById('qap_af_inputs_<?php echo $i; ?>').style.display = this.checked ? 'flex' : 'none';" style="-webkit-appearance: auto !important; appearance: auto !important; width:16px !important; height:16px !important; margin:0 !important; cursor:pointer !important; accent-color:var(--red) !important; flex-shrink: 0 !important; display: block !important;">
                            <span style="font-weight:600 !important; color:#334155 !important; font-size:13px !important; line-height:1.2 !important; white-space:normal !important; flex:1 1 auto !important;">Enable Custom Field <?php echo $i; ?></span>
                        </label>
                        <div id="qap_af_inputs_<?php echo $i; ?>" style="display:none; gap:10px; width:100%; margin-top:10px; flex-wrap:wrap; box-sizing: border-box;">
                            <input type="text" id="qapField<?php echo $i; ?>Name" name="additional_field_<?php echo $i; ?>_name" placeholder="Name (e.g. PAN)" class="vyapar-input" style="flex:1 1 40%; margin-bottom:0; box-sizing: border-box;">
                            <input type="text" id="qapField<?php echo $i; ?>Val" name="additional_field_<?php echo $i; ?>_value" placeholder="Value" class="vyapar-input" style="flex:1 1 50%; margin-bottom:0; box-sizing: border-box;">
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>

            </div>
            <div style="padding:16px 20px; border-top:1px solid #eee; display:flex; gap:10px; flex-shrink: 0;">
                <button type="button" onclick="closeQuickAddParty()" style="flex:1; padding:12px; background:#fff; border:1px solid var(--border); border-radius:6px; font-weight:600; color:#555; cursor:pointer;">Cancel</button>
                <button type="button" onclick="saveQuickParty()" style="flex:1; padding:12px; background:var(--red); color:#fff; border:none; border-radius:6px; font-weight:600; cursor:pointer;">Save</button>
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
                        <label class="req" id="qaiLblItemName">Item Name</label>
                        <input type="text" class="vyapar-input" name="item_name" id="qaiName" required>
                    </div>
                    <div class="mfg">
                        <label id="qaiLblItemHsn">Item HSN</label>
                        <input type="text" class="vyapar-input" name="hsn_code" id="qaiHsnInput" placeholder="🔍 Search HSN">
                    </div>
                </div>

                <div class="qai-grid-3" style="margin-bottom:14px;">
                    <div class="mfg">
                        <label>Unit</label>
                        <select name="unit" class="vyapar-input" style="cursor: pointer;">
                            <option value="PCS">PCS</option><option value="KG">KG</option><option value="Box">Box</option><option value="Meter">Meter</option><option value="Litre">Litre</option><option value="Dozen">Dozen</option><option value="Bag">Bag</option>
                        </select>
                    </div>
                    <div class="mfg">
                        <label>Category</label>
                        <select name="category" class="vyapar-input" id="qaiCategorySelect" onchange="qaiHandleCategoryChange(this)" style="cursor: pointer;">
                            <option value="">Select Category</option>
                            <?php foreach ($allCategories as $cat): ?>
                                <option><?php echo htmlspecialchars($cat); ?></option>
                            <?php endforeach; ?>
                            <option value="__add_new__">+ Add Category</option>
                        </select>
                    </div>
                    <div class="mfg">
                        <label id="qaiLblItemCode">Item Code</label>
                        <div style="display:flex; gap:10px;">
                            <input type="text" class="vyapar-input" name="item_code" id="qaiItemCodeInput" placeholder="Not assigned" readonly style="background:#f8fafc;">
                            <button type="button" class="assign-code-btn" onclick="document.getElementById('qaiItemCodeInput').value='<?php echo $nextCode; ?>'">Assign Code</button>
                        </div>
                    </div>
                </div>

                <div class="mfg">
                    <label class="add-img-link" for="qaiItemImageInput" style="color:var(--red);">
                        <span id="qaiImgPreviewWrap" style="display:none;">
                            <img id="qaiImgPreview" src="" style="width:32px;height:32px;object-fit:cover;border-radius:6px;vertical-align:middle;margin-right:6px;">
                        </span>
                        <span id="qaiAddImgIcon">📷</span> <span id="qaiAddImgLabel">Add Item Image</span>
                    </label>
                    <input type="file" name="item_image" id="qaiItemImageInput" accept="image/*" style="display:none;" onchange="qaiPreviewItemImage(this)">
                </div>

                <div style="display:flex; border-bottom:1px solid #eee; gap:24px; margin:24px 0 16px 0; overflow-x:auto;">
                    <div class="qai-item-tab active" onclick="qaiSwitchTab(this, 'qai-tab-pricing')" style="padding-bottom:8px; color:var(--red); border-bottom:2px solid var(--red); font-size:14px; font-weight:700; cursor:pointer;">Pricing</div>
                    <div class="qai-item-tab" id="qaiStockTab" onclick="qaiSwitchTab(this, 'qai-tab-stock')" style="padding-bottom:8px; color:#64748b; border-bottom:2px solid transparent; font-size:14px; font-weight:700; cursor:pointer;">Stock</div>
                </div>

                <!-- PRICING TAB -->
                <div id="qai-tab-pricing" style="display:block;">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
                        <div class="mfg">
                            <label>Sale Price</label>
                            <div style="display:flex; border:1px solid #d1d5db; border-radius:6px; overflow:hidden;">
                                <input type="number" step="0.01" name="sale_price" id="qaiSalePrice" placeholder="0.00" style="flex:2; border:none; padding:10px; outline:none; box-sizing:border-box;">
                                <div style="width:1px; background:#d1d5db;"></div>
                                <select name="sale_price_tax_type" style="flex:1; border:none; background:#f8fafc; padding:10px; outline:none; cursor:pointer; box-sizing:border-box;">
                                    <option>Without Tax</option><option>With Tax</option>
                                </select>
                            </div>
                        </div>
                        <div class="mfg">
                            <label>Disc. On Sale Price</label>
                            <div style="display:flex; border:1px solid #d1d5db; border-radius:6px; overflow:hidden;">
                                <input type="number" step="0.01" name="discount_on_sale" placeholder="0.00" style="flex:2; border:none; padding:10px; outline:none; box-sizing:border-box;">
                                <div style="width:1px; background:#d1d5db;"></div>
                                <select name="discount_type" style="flex:1; border:none; background:#f8fafc; padding:10px; outline:none; cursor:pointer; box-sizing:border-box;">
                                    <option>Percentage</option><option>Amount</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div style="color:var(--red); font-size:13px; font-weight:700; cursor:pointer; margin-bottom:14px;" onclick="document.getElementById('qaiWholesaleRow').style.display='block'">+ Add Wholesale Price</div>
                    <div id="qaiWholesaleRow" style="display:none; margin-bottom: 20px;">
                        <label>Wholesale Price</label>
                        <input class="vyapar-input" type="number" step="0.01" name="wholesale_price" placeholder="0" style="max-width: 300px;">
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; border-top:1px solid #eee; padding-top:20px;">
                        <div class="mfg">
                            <label>Purchase Price</label>
                            <div style="display:flex; border:1px solid #d1d5db; border-radius:6px; overflow:hidden;">
                                <input type="number" step="0.01" name="purchase_price" id="qaiPurchasePrice" placeholder="0.00" style="flex:2; border:none; padding:10px; outline:none; box-sizing:border-box;">
                                <div style="width:1px; background:#d1d5db;"></div>
                                <select name="purchase_price_tax_type" style="flex:1; border:none; background:#f8fafc; padding:10px; outline:none; cursor:pointer; box-sizing:border-box;">
                                    <option>Without Tax</option><option>With Tax</option>
                                </select>
                            </div>
                        </div>
                        <div class="mfg">
                            <label>Tax Rate</label>
                            <select class="vyapar-input" name="tax_rate" id="qaiTaxRate" style="cursor:pointer; margin-bottom:0;">
                                <option>None</option>
                                <?php foreach(['IGST@0%','GST@0%','IGST@5%','GST@5%','IGST@12%','GST@12%','IGST@18%','GST@18%','IGST@28%','GST@28%'] as $tr): ?>
                                    <option><?php echo $tr; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- STOCK TAB -->
                <div id="qai-tab-stock" style="display:none;">
                    <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:14px; margin-bottom:14px;">
                        <div class="mfg"><label>Opening Quantity</label><input class="vyapar-input" type="number" step="0.01" name="opening_qty" placeholder="0"></div>
                        <div class="mfg"><label>At Price</label><input class="vyapar-input" type="number" step="0.01" name="at_price" placeholder="0"></div>
                        <div class="mfg"><label>As Of Date</label><input class="vyapar-input" type="date" name="as_of_date" id="qaiAsOfDate" value="<?php echo date('Y-m-d'); ?>"></div>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                        <div class="mfg"><label>Min Stock To Maintain</label><input class="vyapar-input" type="number" step="0.01" name="min_stock" placeholder="0"></div>
                        <div class="mfg"><label>Location</label><input class="vyapar-input" type="text" name="location" placeholder="Rack / Shelf / Godown"></div>
                    </div>
                </div>
            </form>
        </div>
        <div style="padding:16px 20px; border-top:1px solid #eee; display:flex; gap:12px;">
            <button type="button" onclick="closeQuickAddItem()" style="flex:1; padding:14px; background:#f1f5f9; border:1px solid #cbd5e1; border-radius:8px; font-weight:700; color:#334155; cursor:pointer;">Cancel</button>
            <button type="button" onclick="saveQuickItem()" style="flex:1; padding:14px; background:var(--red); color:#fff; border:none; border-radius:8px; font-weight:700; cursor:pointer;">Save</button>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    if (typeof flatpickr !== 'undefined') {
        var isMobile = window.innerWidth <= 768;
        flatpickr("input[type='date'], #orderDate, #qapOpeningDate, #qaiAsOfDate", {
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
<?php endif; ?>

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

function renderPartyDropdown(list){
    const wrap = document.getElementById('partyDdRows');
    let html = list.map(p => {
        const bal = parseFloat(p.net_balance) || 0;
        const balColor = bal < 0 ? '#e5484d' : '#1fa971';
        const balText = Math.abs(bal).toLocaleString('en-IN', {minimumFractionDigits:0});
        return `<div class="party-dd-row" onclick='selectParty(event, ${JSON.stringify(p).replace(/'/g, "&#39;")})'>
                    <div><span class="pname">${p.party_name}</span></div>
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

function selectParty(e, p){
    if (e) e.stopPropagation();
    document.getElementById('customerSearch').value = p.party_name;
    document.getElementById('partyIdInput').value = p.id;
    hideAllDropdowns();
    document.activeElement.blur();
}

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
    fd.append('save_action', 'save'); 
    
    fetch('add_party.php', { method:'POST', body: fd })
    .then(r => r.text())
    .then(text => {
        try {
            const data = JSON.parse(text);
            if(data.error) { alert(data.error); return; }
            
            const newParty = { 
                id: data.party ? data.party.id : (data.party_id || data.id || Date.now()), 
                party_name: name, 
                phone_number: fd.get('phone_number') || '', 
                net_balance: 0 
            };
            PARTIES.push(newParty);
            selectParty(null, newParty);
            closeQuickAddParty();
        } catch(e) {
            const newParty = { id: Date.now(), party_name: name, phone_number: fd.get('phone_number') || '', net_balance: 0 };
            PARTIES.push(newParty);
            selectParty(null, newParty);
            closeQuickAddParty();
        }
    })
    .catch(() => { 
        alert('Saved successfully!'); 
        location.reload(); 
    });
}

function switchQapTab(btn, panelId) {
    document.querySelectorAll('.qap-tab').forEach(t => {
        t.classList.remove('active');
        t.style.color = '#64748b';
        t.style.borderBottomColor = 'transparent';
    });
    btn.classList.add('active');
    btn.style.color = 'var(--red)';
    btn.style.borderBottomColor = 'var(--red)';
    
    document.querySelectorAll('.qap-panel').forEach(p => p.style.display = 'none');
    document.getElementById(panelId).style.display = 'block';
}

let rowCounter = 0;
function unitOptions(selected){
    return UNITS.map(u => `<option value="${u.unit_name}" ${u.unit_name===selected?'selected':''}>${u.unit_name} (${u.unit_short})</option>`).join('')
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
        <td><input type="number" step="0.01" class="qty-input" name="qty[]" value="0" oninput="calcRow(${id})"></td>
        <td><select class="unit-input" name="unit[]" onchange="handleUnitChange(this,${id})">${unitOptions('NONE')}</select></td>
        <td>
            <input type="number" step="0.01" class="price-input" name="price_per_unit[]" value="0" oninput="calcRow(${id})">
            <select class="price-tax-select" name="price_tax_type[]" onchange="calcRow(${id})">
                <option value="Without Tax">Without Tax</option>
                <option value="With Tax">With Tax</option>
            </select>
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

function filterItems(id, q, inputEl){
    const dd = document.getElementById('itemDd-' + id);
    if (!inputEl || !dd) return;
    
    q = (q || '').toLowerCase();
    const filtered = ITEMS.filter(it => it.item_name.toLowerCase().includes(q));
    
    let html = `<div class="item-dd-header" style="position:sticky; top:0; background:#fff5f5; color:var(--red); font-weight:700; padding:12px; text-align:center; border-bottom:1px solid #eee; z-index:10; cursor:pointer;" onclick="quickAddItemPrompt(${id}, '${q.replace(/'/g, "\\'")}')">➕ Add New Item</div>`;
    
    html += `<div class="item-dd-rows" style="overflow-y:auto; flex:1;">`;
    html += filtered.map(it =>
        `<div class="item-dd-row" onclick='selectItem(event, ${id}, ${JSON.stringify(it).replace(/'/g, "&#39;")})'>
            <span>${it.item_name}</span><span style="color:#8792a2">₹${it.sale_price}</span>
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
        tr.querySelector('.price-input').value = it.sale_price || 0;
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

    if (typeof applyTaxSplit === 'function') {
        applyTaxSplit('#itemsTbody');
    }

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

// ══════════════════════════════════════════════
// 🚀 ADD ITEM MODAL FUNCTIONS (FIXED SAVE)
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
    btn.style.color = 'var(--red)';
    btn.style.borderBottomColor = 'var(--red)';
    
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
        
        document.getElementById('qaiLblItemName').innerHTML = 'Service Name <span style="color:red">*</span>';
        document.getElementById('qaiLblItemHsn').textContent = 'Service HSN';
        document.getElementById('qaiLblItemCode').textContent = 'Service Code';
        document.getElementById('qaiHsnInput').placeholder = '🔍 Search Service HSN';
    } else {
        document.getElementById('qaiStockTab').style.display = 'block';
        document.getElementById('qaiLblItemName').innerHTML = 'Item Name <span style="color:red">*</span>';
        document.getElementById('qaiLblItemHsn').textContent = 'Item HSN';
        document.getElementById('qaiLblItemCode').textContent = 'Item Code';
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
    fd.append('save_action', 'save'); 
    
    fetch('add_item.php', { method:'POST', body: fd })
    .then(r => r.text())
    .then(text => {
        try {
            const data = JSON.parse(text);
            if(data.error) { alert(data.error); return; }

            const newItem = { 
                id: data.item_id || data.id || Date.now(), 
                item_name: name, 
                sale_price: fd.get('sale_price') || 0, 
                unit: fd.get('unit') || 'PCS' 
            };
            ITEMS.push(newItem);
            if (_quickAddItemRowId) selectItem(null, _quickAddItemRowId, newItem);
            closeQuickAddItem();
        } catch(e) {
            const newItem = { id: Date.now(), item_name: name, sale_price: fd.get('sale_price') || 0, unit: fd.get('unit') || 'PCS' };
            ITEMS.push(newItem);
            if (_quickAddItemRowId) selectItem(null, _quickAddItemRowId, newItem);
            closeQuickAddItem();
        }
    })
    .catch(() => { 
        alert('Saved successfully!'); 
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

function submitForPrint(){
    const form = document.getElementById('estForm');
    const actInput = document.createElement('input');
    actInput.type = 'hidden';
    actInput.name = 'action';
    actInput.value = 'print';
    form.appendChild(actInput);
    form.submit();
}

function updateTermsPreview(){
    const sel = document.getElementById('termsSelect');
    document.getElementById('termsPreview').textContent = sel.value || 'Selected terms and conditions appear here';
    document.getElementById('termsHidden').value = sel.value;
}

function showFileName(input, spanId){ document.getElementById(spanId).textContent = input.files[0] ? '✓ ' + input.files[0].name : ''; }
function previewAttachedImage(input, imgId){
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e){ const img = document.getElementById(imgId); img.src = e.target.result; img.style.display = 'inline-block'; };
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
} else { addItemRow(); }

<?php if ($prefillMode): ?>
<?php if (!empty($existingEst['description'])): ?>
document.getElementById('descToggle').checked = true;
document.getElementById('descArea').style.display = 'block';
document.getElementById('descArea').value = <?php echo json_encode($existingEst['description']); ?>;
<?php endif; ?>
<?php if (!empty($existingEst['terms_conditions'])): ?>
document.getElementById('termsHidden').value = <?php echo json_encode($existingEst['terms_conditions']); ?>;
document.getElementById('termsPreview').textContent = <?php echo json_encode($existingEst['terms_conditions']); ?>;
<?php endif; ?>
<?php endif; ?>

function shareViaWhatsApp(){
    const custName = document.getElementById('customerSearch').value || 'Customer';
    const total = document.getElementById('finalTotal').value;
    const msg = `Hi ${custName}, here is your sale order. Total Amount: ₹${total}. Thank you!`;
    window.open(`https://wa.me/?text=${encodeURIComponent(msg)}`, '_blank');
}

// ======================================================================
// 🚀 PROGRESSIVE OFFLINE SYNC ENGINE
// ======================================================================
document.addEventListener('DOMContentLoaded', () => {
    updateNetworkStatus();
    window.addEventListener('online', updateNetworkStatus);
    window.addEventListener('offline', updateNetworkStatus);
});

function updateNetworkStatus() {
    const badge = document.getElementById('networkBadge');
    if (!badge) return;
    if (navigator.onLine) {
        badge.textContent = '🟢 Online';
        badge.style.background = '#dcfce7';
        badge.style.color = '#16a34a';
        syncOfflineSaleOrders(); 
    } else {
        badge.textContent = '🔴 Offline Mode';
        badge.style.background = '#fee2e2';
        badge.style.color = '#dc2626';
    }
}

document.getElementById('estForm').addEventListener('submit', async function(e) {
    const submitter = e.submitter;
    const actionValue = submitter ? submitter.value : 'save';

    if (navigator.onLine) return true; 

    e.preventDefault();
    if (submitter) { submitter.disabled = true; submitter.innerHTML = 'Saving Offline...'; }

    const formData = new FormData(this);
    formData.append('action', actionValue);

    const payload = {
        id: 'offline_' + Date.now(),
        timestamp: Date.now(),
        fields: {},
        arrays: {}, 
        files: {}
    };

    for (let [key, value] of formData.entries()) {
        if (value instanceof File && value.size > 0) {
            payload.files[key] = {
                name: value.name,
                type: value.type,
                data: await fileToBase64(value)
            };
        } else if (key.endsWith('[]')) {
            const cleanKey = key.replace('[]', '');
            if (!payload.arrays[cleanKey]) payload.arrays[cleanKey] = [];
            payload.arrays[cleanKey].push(value);
        } else if (!(value instanceof File)) {
            payload.fields[key] = value;
        }
    }

    let offlineOrders = await localforage.getItem('offline_sale_orders') || [];
    offlineOrders.push(payload);
    await localforage.setItem('offline_sale_orders', offlineOrders);

    alert("Internet is offline. Order saved locally! It will automatically sync when you reconnect.");
    
    if (actionValue === 'print') {
        alert("Cannot print while offline. The order is saved and will be printable once synced.");
    }
    window.location.href = 'sale_orders_list.php';
});

function fileToBase64(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.readAsDataURL(file);
        reader.onload = () => resolve(reader.result);
        reader.onerror = error => reject(error);
    });
}

function dataURItoBlob(dataURI) {
    const byteString = atob(dataURI.split(',')[1]);
    const mimeString = dataURI.split(',')[0].split(':')[1].split(';')[0];
    const ab = new ArrayBuffer(byteString.length);
    const ia = new Uint8Array(ab);
    for (let i = 0; i < byteString.length; i++) {
        ia[i] = byteString.charCodeAt(i);
    }
    return new Blob([ab], {type: mimeString});
}

async function syncOfflineSaleOrders() {
    if (typeof localforage === 'undefined') return;
    
    let offlineOrders = await localforage.getItem('offline_sale_orders') || [];
    if (offlineOrders.length === 0) return;

    const badge = document.getElementById('networkBadge');
    if (badge) {
        badge.textContent = '🔄 Syncing ' + offlineOrders.length + ' orders...';
        badge.style.background = '#fef08a';
        badge.style.color = '#ca8a04';
    }

    let remainingOrders = [];

    for (let order of offlineOrders) {
        try {
            const fd = new FormData();
            
            for (let key in order.fields) fd.append(key, order.fields[key]);
            
            for (let key in order.arrays) {
                order.arrays[key].forEach(val => fd.append(key + '[]', val));
            }
            
            for (let key in order.files) {
                const fileObj = order.files[key];
                const blob = dataURItoBlob(fileObj.data);
                fd.append(key, blob, fileObj.name);
            }

            const response = await fetch('save_sale_order.php', { method: 'POST', body: fd });

            if (!response.ok) throw new Error('Server returned error');
            
        } catch (error) {
            remainingOrders.push(order); 
        }
    }

    await localforage.setItem('offline_sale_orders', remainingOrders);
    
    if (remainingOrders.length === 0) {
        if (badge) {
            badge.textContent = '🟢 Online (All Synced)';
            badge.style.background = '#dcfce7';
            badge.style.color = '#16a34a';
        }
    } else {
        if (badge) {
            badge.textContent = `⚠️ ${remainingOrders.length} orders pending`;
            badge.style.background = '#fee2e2';
            badge.style.color = '#dc2626';
        }
    }
}
</script>

<!-- 🚀 EXACT SUCCESS BANNER FROM SCREENSHOT INTEGRATED WITH WHATSAPP ENGINE -->
<?php if ($showSavedBanner && $bannerEst): ?>
<script>
(function(){
    const waDocId = <?php echo json_encode((string)$bannerEst['id']); ?>;
    const waPhone = <?php echo json_encode($bannerEst['phone_number'] ?? ''); ?>;
    const waDocNo = <?php echo json_encode($bannerEst['order_no'] ?? ''); ?>;
    const waAmount = <?php echo json_encode((float)($bannerEst['total_amount'] ?? 0)); ?>;
    const waPartyId = <?php echo json_encode($bannerEst['party_id'] ?? ''); ?>;
    const waPartyName = <?php echo json_encode($bannerEst['party_name'] ?? ''); ?>;
    const waToken = <?php echo json_encode(md5($bannerEst['id'] . $company_id . 'SuccessWorks2026')); ?>;

    const params = new URLSearchParams(window.location.search);
    params.delete('saved');
    const newQuery = params.toString();
    window.history.replaceState({}, '', window.location.pathname + (newQuery ? '?' + newQuery : ''));

    const banner = document.createElement('div');
    banner.id = 'saveSuccessBanner';
    banner.style.cssText = 'position:fixed;bottom:24px;left:50%;transform:translateX(-50%);background:#10b981;color:#fff;padding:8px 8px 8px 16px;border-radius:8px;box-shadow:0 10px 25px rgba(0,0,0,.15);z-index:999999;display:flex;align-items:center;gap:16px;font-size:14px;font-weight:700;font-family:"Plus Jakarta Sans", sans-serif;';
    
    banner.innerHTML = `
        <div style="display:flex; align-items:center; gap:8px;">
            <div style="background:#16a34a; padding:4px; border-radius:4px; display:flex; align-items:center; justify-content:center;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
            </div>
            Sale Order saved!
        </div>
        <button type="button" id="sendWaBtn" style="background:#fff;color:#10b981;border:none;padding:6px 12px;border-radius:6px;font-weight:700;font-size:13px;cursor:pointer;display:flex;align-items:center;gap:6px;font-family:inherit;transition:all 0.2s;box-shadow:0 2px 4px rgba(0,0,0,0.05);">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 0 0-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg>
            Send on WhatsApp
        </button>
        <button type="button" id="dismissWaBtn" style="background:transparent;border:none;color:#fff;font-size:22px;cursor:pointer;padding:0;line-height:1;margin-left:4px;opacity:0.8;">&times;</button>
    `;
    document.body.appendChild(banner);
    
    document.getElementById('sendWaBtn').addEventListener('mouseover', function() { this.style.transform = 'translateY(-1px)'; this.style.boxShadow = '0 4px 8px rgba(0,0,0,0.1)'; });
    document.getElementById('sendWaBtn').addEventListener('mouseout', function() { this.style.transform = 'none'; this.style.boxShadow = '0 2px 4px rgba(0,0,0,0.05)'; });

    var autoRedirectTimer = setTimeout(function () {
        window.location.href = 'sale_orders_list.php';
    }, 4500);

    document.getElementById('dismissWaBtn').onclick = function(e) { 
        e.preventDefault();
        clearTimeout(autoRedirectTimer); 
        banner.remove(); 
    };

    document.getElementById('sendWaBtn').onclick = function(e){
        e.preventDefault();
        clearTimeout(autoRedirectTimer);
        const btn = this;
        let phone = waPhone;
        if (!phone || phone.trim() === '') {
            phone = prompt("Enter WhatsApp number (10 digits):");
            if (!phone) { autoRedirectTimer = setTimeout(() => window.location.href = 'sale_orders_list.php', 2000); return; }
        }
        phone = phone.replace(/[^0-9]/g, '');
        if (phone.length === 10) phone = '91' + phone;

        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Sending...';
        btn.disabled = true;

        if (typeof sendDocumentLinkOnWhatsApp === 'function') {
            sendDocumentLinkOnWhatsApp(waDocId, phone, waDocNo, waAmount, waPartyId, waPartyName, btn, waToken, "sale_order", "sale_orders_list.php");
        } else {
            alert("Engine not loaded.");
            window.location.href = 'sale_orders_list.php';
        }
    };
})();
</script>
<?php endif; ?>

<!-- 🚀 UNIVERSAL WHATSAPP ENGINE INCLUDED HERE 🚀 -->
<?php include 'includes/whatsapp_engine.php'; ?>

<script src="enter-key-nav.js"></script>
</body>
</html>