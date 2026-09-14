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
// EDIT / DUPLICATE / PRODUCTION / CONVERT MODE
// ══════════════════════════════════════════════
$editMode = false;
$duplicateMode = false;
$fromProductionMode = false;
$fromOrderMode = false;
$fromEstimateMode = false;
$existingSale = null;
$existingItems = [];
$orderId = null;
$estimateId = null;

if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
    $editId = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT s.*, p.party_name FROM sales s LEFT JOIN parties p ON p.id = s.party_id WHERE s.id = ? AND s.company_id = ?");
    $stmt->execute([$editId, $company_id]);
    $existingSale = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingSale) {
        $editMode = true;
        $stmt = $pdo->prepare("SELECT * FROM sale_items WHERE sale_id = ?");
        $stmt->execute([$editId]);
        $existingItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} elseif (isset($_GET['duplicate']) && (int)$_GET['duplicate'] > 0) {
    $dupId = (int)$_GET['duplicate'];
    $stmt = $pdo->prepare("SELECT s.*, p.party_name FROM sales s LEFT JOIN parties p ON p.id = s.party_id WHERE s.id = ? AND s.company_id = ?");
    $stmt->execute([$dupId, $company_id]);
    $existingSale = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existingSale) {
        $duplicateMode = true;
        $stmt = $pdo->prepare("SELECT * FROM sale_items WHERE sale_id = ?");
        $stmt->execute([$dupId]);
        $existingItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} elseif (isset($_GET['from_production']) && (int)$_GET['from_production'] > 0) {
    $prodId = (int)$_GET['from_production'];
    $stmt = $pdo->prepare("SELECT pe.*, p.party_name, p.phone_number FROM production_entries pe LEFT JOIN parties p ON p.id = pe.party_id WHERE pe.id = ? AND pe.company_id = ?");
    $stmt->execute([$prodId, $company_id]);
    $productionEntry = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($productionEntry) {
        $fromProductionMode = true;
        $existingSale = [
            'party_id' => $productionEntry['party_id'],
            'party_name' => $productionEntry['party_name'],
            'phone_no' => $productionEntry['phone_number'],
            'invoice_date' => date('Y-m-d'), 
            'state_of_supply' => '',
            'payment_type' => 'Credit', 
            'billing_name' => '',
            'billing_address' => '',
            'description' => 'Converted from Production #' . $productionEntry['production_no'],
            'terms_conditions' => '',
            'image_path' => '',
            'document_path' => '',
            'paid_amount' => 0
        ];

        $stmt = $pdo->prepare("SELECT * FROM production_items WHERE production_id = ?");
        $stmt->execute([$prodId]);
        $prodItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($prodItems as $pi) {
            $qtyToSell = (float)$pi['qty'] - (float)$pi['damage_qty'];
            if ($qtyToSell <= 0) continue; 
            
            $existingItems[] = [
                'item_id' => $pi['item_id'],
                'item_name' => $pi['item_name'],
                'qty' => $qtyToSell,
                'unit' => $pi['unit'],
                'price_per_unit' => $pi['rate'],
                'price_tax_type' => 'Without Tax',
                'discount_percent' => 0,
                'tax_rate' => 'NONE',
            ];
        }
    }
} elseif (isset($_GET['from_order']) && (int)$_GET['from_order'] > 0) {
    $orderId = (int)$_GET['from_order'];
    $stmt = $pdo->prepare("SELECT so.*, p.party_name, p.phone_number FROM sale_orders so LEFT JOIN parties p ON p.id = so.party_id WHERE so.id = ? AND so.company_id = ?");
    $stmt->execute([$orderId, $company_id]);
    $orderEntry = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($orderEntry) {
        $fromOrderMode = true;
        $existingSale = [
            'party_id' => $orderEntry['party_id'],
            'party_name' => $orderEntry['party_name'],
            'phone_no' => $orderEntry['phone_number'],
            'invoice_date' => date('Y-m-d'), 
            'state_of_supply' => $orderEntry['state_of_supply'],
            'payment_type' => 'Credit', 
            'billing_name' => '',
            'billing_address' => '',
            'description' => trim("Converted from Sale Order #" . $orderEntry['order_no'] . "\n" . $orderEntry['description']),
            'terms_conditions' => $orderEntry['terms_conditions'],
            'image_path' => $orderEntry['image_path'] ?? '',
            'document_path' => $orderEntry['document_path'] ?? '',
            'paid_amount' => 0
        ];

        $stmt = $pdo->prepare("SELECT * FROM sale_order_items WHERE order_id = ?");
        $stmt->execute([$orderId]);
        $orderItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($orderItems as $oi) {
            $existingItems[] = [
                'item_id' => $oi['item_id'],
                'item_name' => $oi['item_name'],
                'qty' => $oi['qty'],
                'unit' => $oi['unit'],
                'price_per_unit' => $oi['price_per_unit'],
                'price_tax_type' => $oi['price_tax_type'],
                'discount_percent' => $oi['discount_percent'],
                'tax_rate' => $oi['tax_rate'],
            ];
        }
    }
} elseif (isset($_GET['from_estimate']) && (int)$_GET['from_estimate'] > 0) {
    $estimateId = (int)$_GET['from_estimate'];
    $stmt = $pdo->prepare("SELECT est.*, p.party_name, p.phone_number FROM estimates est LEFT JOIN parties p ON p.id = est.party_id WHERE est.id = ? AND est.company_id = ?");
    $stmt->execute([$estimateId, $company_id]);
    $estEntry = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($estEntry) {
        $fromEstimateMode = true;
        $existingSale = [
            'party_id' => $estEntry['party_id'],
            'party_name' => $estEntry['party_name'],
            'phone_no' => $estEntry['phone_no'] ?? $estEntry['phone_number'],
            'invoice_date' => date('Y-m-d'), 
            'state_of_supply' => $estEntry['state_of_supply'],
            'payment_type' => 'Credit', 
            'billing_name' => '',
            'billing_address' => '',
            'description' => trim("Converted from Estimate/Quotation #" . $estEntry['ref_no'] . "\n" . $estEntry['description']),
            'terms_conditions' => $estEntry['terms_conditions'],
            'image_path' => $estEntry['image_path'] ?? '',
            'document_path' => $estEntry['document_path'] ?? '',
            'paid_amount' => 0
        ];

        $stmt = $pdo->prepare("SELECT * FROM estimate_items WHERE estimate_id = ?");
        $stmt->execute([$estimateId]);
        $estItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($estItems as $ei) {
            $existingItems[] = [
                'item_id' => $ei['item_id'],
                'item_name' => $ei['item_name'],
                'qty' => $ei['qty'],
                'unit' => $ei['unit'],
                'price_per_unit' => $ei['price_per_unit'],
                'price_tax_type' => $ei['price_tax_type'],
                'discount_percent' => $ei['discount_percent'],
                'tax_rate' => $ei['tax_rate'],
            ];
        }
    }
}

$fromProformaMode = false;
$proformaId = null;

if (isset($_GET['from_proforma']) && (int)$_GET['from_proforma'] > 0) {
    $proformaId = (int)$_GET['from_proforma'];
    $stmt = $pdo->prepare("SELECT pr.*, p.party_name, p.phone_number FROM proformas pr LEFT JOIN parties p ON p.id = pr.party_id WHERE pr.id = ? AND pr.company_id = ?");
    $stmt->execute([$proformaId, $company_id]);
    $proEntry = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($proEntry) {
        $fromProformaMode = true;
        $existingSale = [
            'party_id' => $proEntry['party_id'],
            'party_name' => $proEntry['party_name'],
            'phone_no' => $proEntry['phone_no'] ?? $proEntry['phone_number'] ?? '',
            'invoice_date' => date('Y-m-d'),
            'state_of_supply' => $proEntry['state_of_supply'] ?? '',
            'payment_type' => 'Credit',
            'billing_name' => '',
            'billing_address' => '',
            'description' => trim("Converted from Proforma Invoice #" . $proEntry['ref_no'] . "\n" . ($proEntry['description'] ?? '')),
            'terms_conditions' => $proEntry['terms_conditions'] ?? '',
            'image_path' => $proEntry['image_path'] ?? '',
            'document_path' => $proEntry['document_path'] ?? '',
            'paid_amount' => 0
        ];

        $stmt = $pdo->prepare("SELECT * FROM proforma_items WHERE proforma_id = ?");
        $stmt->execute([$proformaId]);
        $proItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($proItems as $pi) {
            $existingItems[] = [
                'item_id' => $pi['item_id'],
                'item_name' => $pi['item_name'],
                'qty' => $pi['qty'],
                'unit' => $pi['unit'],
                'price_per_unit' => $pi['price_per_unit'],
                'price_tax_type' => $pi['price_tax_type'],
                'discount_percent' => $pi['discount_percent'],
                'tax_rate' => $pi['tax_rate'],
            ];
        }
    }
}

$fromAiVoiceMode = false;
if (isset($_GET['ai_voice']) && (int)$_GET['ai_voice'] === 1) {
    $fromAiVoiceMode = true;
    $aiPartyId = !empty($_GET['party_id']) ? (int)$_GET['party_id'] : null;
    $aiPartyName = trim($_GET['party_name'] ?? '');
    
    $aiPhone = trim($_GET['phone_no'] ?? '');
    if ($aiPartyId > 0 && empty($aiPhone)) {
        $stmtParty = $pdo->prepare("SELECT phone_number, party_name FROM parties WHERE id = ? AND company_id = ?");
        $stmtParty->execute([$aiPartyId, $company_id]);
        $pRes = $stmtParty->fetch(PDO::FETCH_ASSOC);
        if ($pRes) {
            $aiPhone = $pRes['phone_number'] ?? '';
            $aiPartyName = $pRes['party_name'];
        }
    }

    $existingSale = [
        'party_id' => $aiPartyId,
        'party_name' => $aiPartyName,
        'phone_no' => $aiPhone,
        'invoice_date' => date('Y-m-d'),
        'state_of_supply' => '',
        'payment_type' => 'Credit',
        'billing_name' => '',
        'billing_address' => '',
        'description' => 'Generated via AI Voice-to-Invoice POS Assistant',
        'terms_conditions' => '',
        'image_path' => '',
        'document_path' => '',
        'paid_amount' => 0
    ];

    $aiItemId = !empty($_GET['item_id']) ? (int)$_GET['item_id'] : null;
    $aiItemName = trim($_GET['item_name'] ?? 'Voice Item');
    $aiQty = !empty($_GET['qty']) ? (float)$_GET['qty'] : 1;
    $aiUnit = !empty($_GET['unit']) ? trim($_GET['unit']) : 'PCS';
    $aiRate = !empty($_GET['rate']) ? (float)$_GET['rate'] : 0;
    $aiTaxRate = !empty($_GET['tax_rate']) ? (float)$_GET['tax_rate'] : 0;

    if ($aiItemId > 0) {
        $stmtItm = $pdo->prepare("SELECT item_name, unit, sale_price, tax_rate FROM items WHERE id = ? AND company_id = ?");
        $stmtItm->execute([$aiItemId, $company_id]);
        $iRes = $stmtItm->fetch(PDO::FETCH_ASSOC);
        if ($iRes) {
            $aiItemName = $iRes['item_name'];
            if (empty($_GET['unit']) && !empty($iRes['unit'])) {
                $aiUnit = $iRes['unit'];
            }
            if ($aiRate == 0) $aiRate = (float)$iRes['sale_price'];
        }
    }

    $taxRateStr = 'NONE';
    if ($aiTaxRate > 0) {
        $taxRateStr = 'GST@' . (int)$aiTaxRate . '%';
    }

    $existingItems[] = [
        'item_id' => $aiItemId,
        'item_name' => $aiItemName,
        'qty' => $aiQty,
        'unit' => strtoupper($aiUnit),
        'price_per_unit' => $aiRate,
        'price_tax_type' => 'Without Tax',
        'discount_percent' => 0,
        'tax_rate' => $taxRateStr,
    ];
}

$prefillMode = $editMode || $duplicateMode || $fromProductionMode || $fromOrderMode || $fromEstimateMode || $fromProformaMode || $fromAiVoiceMode;

// ── SMART AUTO-INCREMENT FOR INVOICE NUMBERS ──
$stmt = $pdo->prepare("SELECT invoice_number FROM sales WHERE company_id = ? ORDER BY id DESC LIMIT 1");
$stmt->execute([$company_id]);
$lastInvoice = $stmt->fetchColumn();

if ($lastInvoice) {
    if (preg_match('/^(.*?)(\d+)$/', $lastInvoice, $matches)) {
        $prefix = $matches[1];
        $numberStr = $matches[2];
        $nextNumber = str_pad((int)$numberStr + 1, strlen($numberStr), '0', STR_PAD_LEFT);
        $nextInvoiceNum = $prefix . $nextNumber;
    } else {
        $nextInvoiceNum = $lastInvoice . '-1'; 
    }
} else {
    $nextInvoiceNum = '1';
}

if ($editMode) {
    $nextInvoiceNum = $existingSale['invoice_number'];
}

// ── Parties for customer autocomplete ──
$stmt = $pdo->prepare("
    SELECT p.id, p.party_name, p.phone_number, p.gstin, p.billing_address,
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM sales WHERE party_id = p.id),0) -
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM purchases WHERE party_id = p.id),0) AS net_balance
    FROM parties p WHERE p.company_id = ? ORDER BY p.party_name ASC
");
$stmt->execute([$company_id]);
$parties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Items for item autocomplete ──
$stmt = $pdo->prepare("SELECT id, item_name, unit, sale_price, tax_rate, hsn_code FROM items WHERE company_id = ? ORDER BY item_name ASC");
$stmt->execute([$company_id]);
$itemsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Categories ──
$stmt = $pdo->prepare("SELECT category_name FROM categories WHERE company_id = ? ORDER BY category_name ASC");
$stmt->execute([$company_id]);
$customCategories = $stmt->fetchAll(PDO::FETCH_COLUMN);
$builtInCategories = ['Electronics', 'Textile', 'Grocery', 'Stationery', 'Other'];
$allCategories = array_unique(array_merge($builtInCategories, $customCategories));

// ── Next item code preview ──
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

// ── Payment types ──
$stmt = $pdo->prepare("SELECT type_name, upi_id, is_primary FROM payment_types WHERE company_id = ? ORDER BY is_primary DESC, type_name ASC");
$stmt->execute([$company_id]);
$paymentTypeRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$customPaymentTypes = array_column($paymentTypeRows, 'type_name');
$paymentTypesWithUpi = [];
foreach ($paymentTypeRows as $r) {
    $paymentTypesWithUpi[$r['type_name']] = trim($r['upi_id'] ?? '');
}
$allPaymentTypes = array_unique(array_merge(['Cash', 'Cheque', 'Credit'], $customPaymentTypes));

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
<title>New Sale Invoice — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css?v=<?php echo file_exists('app-layout.css') ? filemtime('app-layout.css') : time(); ?>" rel="stylesheet">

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

    .inv-page{max-width:1180px;margin:0 auto;background:#fff;border:1px solid var(--border, #e2e8f0);border-radius:10px;overflow:hidden;}
    .inv-topbar{display:flex;align-items:center;justify-content:space-between;padding:14px 24px;border-bottom:1px solid var(--border, #e2e8f0);}
    .inv-title-row{display:flex;align-items:center;gap:18px;}
    .inv-title-row h2{font-size:16px;font-weight:800;margin:0;}
    .toggle-cc{display:flex;align-items:center;gap:10px;font-size:12.5px;color:var(--muted, #64748b);}
    .toggle-cc .active-lbl{color:var(--blue, #2563eb);font-weight:700;}
    .cc-switch{width:38px;height:20px;background:var(--blue, #2563eb);border-radius:100px;position:relative;cursor:pointer;}
    .cc-switch .knob{width:14px;height:14px;background:#fff;border-radius:50%;position:absolute;top:3px;left:3px;transition:left .15s;}
    .cc-switch.cash .knob{left:21px;}

    .inv-body{padding:22px 24px;}
    .inv-header-grid{display:grid;grid-template-columns:1fr 1fr;gap:30px;margin-bottom:20px;}
    .customer-box{position:relative;}
    .customer-box label{font-size:11px;color:var(--muted, #64748b);font-weight:600;}
    .customer-box label.req::after{content:' *';color:var(--red, #ef4444);}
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
    .cust-select-wrap input:focus{border-bottom-color:var(--blue, #2563eb);box-shadow:none;}
    .cust-select-wrap::after{content:'▾';position:absolute;right:8px;top:8px;color:var(--muted, #64748b);pointer-events:none;font-size:12px;}
    
    .cust-input-row #phoneNo{border:none;border-bottom:1.5px solid #d8dfec;border-radius:0;padding:8px 2px;background:transparent;}
    .cust-input-row #phoneNo:focus{border-bottom-color:var(--blue, #2563eb);box-shadow:none;}
    .cust-input-row{display:flex;gap:10px;margin-top:5px;}
    .cust-input-row input{flex:1;}
    
    /* 🚀 DROPDOWN MENUS (ABSOLUTE POSITIONED TO PREVENT OVERFLOW CUTTING) */
    .party-dropdown, .item-dropdown {
        position: absolute; 
        background: #ffffff !important; 
        border: 1px solid #cbd5e1;
        border-radius: 8px; 
        box-shadow: 0 10px 30px rgba(0,0,0,0.18); 
        z-index: 9999999 !important;
        max-height: 250px; 
        overflow-y: auto; 
        display: none; 
        flex-direction: column;
        box-sizing: border-box;
    }
    .party-dropdown.open, .item-dropdown.open { display: flex !important; }
    
    /* 🚀 STICKY HEADERS FOR DROPDOWNS */
    .party-dd-header, .item-dd-header { 
        position: sticky; top: 0; z-index: 10;
        padding: 12px 14px; color: var(--blue, #2563eb); font-size: 13.5px; font-weight: 700; cursor: pointer; 
        border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; gap: 8px; 
        justify-content: center; background: #eff6ff; flex-shrink: 0; 
    }
    .party-dd-rows, .item-dd-rows { overflow-y: auto; flex: 1; }

    .party-dd-row, .item-dd-row {
        display: flex; justify-content: space-between; align-items: center;
        padding: 12px 14px; cursor: pointer; font-size: 13.5px; border-bottom: 1px solid #f1f5f9; 
        transition: background 0.1s;
    }
    .party-dd-row:hover, .item-dd-row:hover { background: #f8fafc; }
    
    .kb-highlight { background-color: #eef2ff !important; outline: 1px solid #a5b4fc; }

    .party-dd-row .pname{font-weight:600;}
    .party-dd-row .pphone{font-size:10.5px;color:var(--muted, #64748b);display:block;}
    .party-dd-row .pbal{font-size:13px;font-weight:700;}

    .inv-meta{display:flex;flex-direction:column;gap:10px;align-items:flex-end;}
    .inv-meta-row{display:flex;align-items:center;gap:14px;font-size:12.5px; width:100%; justify-content:flex-end;}
    .inv-meta-row label{color:var(--muted, #64748b);min-width:110px;text-align:right;}
    .inv-meta-row input, .inv-meta-row select{
        width:100%; max-width:180px; min-width:150px; box-sizing:border-box;
        border:none; border-bottom:1.5px solid #d8dfec; border-radius:0; background:transparent; padding:7px 4px;
    }
    .inv-meta-row input:focus, .inv-meta-row select:focus{border-bottom-color:var(--blue, #2563eb);box-shadow:none;}

    .table-responsive-wrapper { width: 100% !important; overflow-x: auto !important; -webkit-overflow-scrolling: touch !important; display: block !important; margin-bottom: 16px; border: 1px solid var(--border, #e2e8f0); border-radius: 8px; }
    .inv-table { width: 100% !important; min-width: 1050px !important; table-layout: auto !important; border-collapse: collapse; font-size: 12.5px; margin-bottom: 6px; }
    .inv-table th{background:#f7f9fc;padding:9px 10px;text-align:left;font-size:10.5px;text-transform:uppercase;color:var(--muted, #64748b);font-weight:700;border-bottom:1px solid var(--border, #e2e8f0);}
    .inv-table td{padding:10px 8px !important;border-bottom:1px solid #f0f2f6;position:relative; vertical-align: top !important; }
    .inv-table th:nth-child(2), .inv-table td:nth-child(2) { min-width: 300px !important; }
    .item-name-input { width: 100% !important; min-width: 280px !important; }

    .wg-chip-row { display: flex; gap: 12px; margin-top: 14px; }
    .wg-chip {
        height: 44px; padding: 0 18px; font-size: 14px; font-weight: 700;
        border: 1.5px solid var(--border, #e2e8f0); border-radius: 10px; background: #fff;
        color: #334155; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;
        transition: background 0.1s, border-color 0.1s, color 0.1s, box-shadow 0.1s;
    }
    .wg-chip:hover { background: #f7f9fc; border-color: #c7d0dd; }
    .wg-chip.wg-chip-set { background: #eff6ff; border-color: var(--blue, #2563eb); color: var(--blue, #2563eb); box-shadow: 0 0 0 1px var(--blue, #2563eb) inset; }
    .wg-chip .ti-icon { font-style: normal; font-size: 17px; }

    .wg-popover {
        position: absolute; z-index: 999999; background: #fff; border: 1px solid var(--border, #e2e8f0);
        border-radius: 12px; box-shadow: 0 12px 32px rgba(0,0,0,0.2); padding: 16px;
        width: 260px; display: none; top: 100%; left: 0; margin-top: 6px;
    }
    .wg-popover.open { display: block; }
    .wg-popover-label { font-size: 12px; color: var(--muted, #64748b); font-weight: 700; margin: 0 0 10px; text-transform: uppercase; letter-spacing: 0.3px; }
    .wg-preset-row { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
    .wg-preset-btn {
        flex: 1 1 calc(33.33% - 4px); min-width: 56px; height: 32px; font-size: 12.5px; font-weight: 600;
        border: 1px solid var(--border, #e2e8f0); border-radius: 7px; background: #f7f9fc; color: #334155; cursor: pointer;
    }
    .wg-preset-btn:hover { background: #eff6ff; border-color: var(--blue, #2563eb); color: var(--blue, #2563eb); }
    .wg-popover-or { font-size: 11px; color: var(--muted, #64748b); margin: 0 0 8px; text-align: center; }
    .wg-custom-row { display: flex; gap: 8px; margin-bottom: 14px; }
    .wg-custom-amount { flex: 1; min-width: 0; }
    .wg-custom-unit { flex: 1; min-width: 0; }
    .wg-popover-actions { display: flex; gap: 8px; }
    .wg-popover-actions button { flex: 1; height: 34px; font-size: 12.5px; border-radius: 7px; cursor: pointer; font-weight: 600; }
    .wg-popover-apply { background: var(--blue, #2563eb); color: #fff; border: none; }
    .wg-popover-clear { background: #fff; border: 1px solid var(--border, #e2e8f0); color: var(--muted, #64748b); }

    .inv-table input, .inv-table select{width:100%;border:1px solid var(--border, #e2e8f0);border-radius:5px;padding:8px;font-size:13px;background: #fff !important;}
    .inv-table input:focus, .inv-table select:focus{border-color:var(--blue, #2563eb);}
    
    .price-tax-select {
        display: block !important; border: none !important; background: transparent !important; color: var(--blue, #2563eb) !important;
        font-weight: 700 !important; padding: 6px 20px 6px 0 !important; margin-top: 6px !important; font-size: 12.5px !important;
        min-width: 100px !important; outline: none !important; appearance: none !important; -webkit-appearance: none !important;
        background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%233b82f6' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e") !important;
        background-repeat: no-repeat !important; background-position: right center !important; background-size: 14px !important; cursor: pointer;
    }
    .price-tax-select:focus { background-color: #f0f4ff !important; border-radius: 4px !important; padding-left: 4px !important; }

    .row-amount{font-weight:700;text-align:right;padding-right:10px !important;}
    .del-row-btn{background:none;border:none;color:var(--red, #ef4444);cursor:pointer;font-size:14px; padding-top: 8px;}
    .add-row-btn{color:var(--blue, #2563eb);font-size:12.5px;font-weight:700;background:none;border:none;cursor:pointer;padding:12px 0;}
    
    .inv-totals-row{display:flex;justify-content:flex-end;gap:40px;padding:12px 10px;font-size:13.5px;font-weight:700;border-top:1px solid var(--border, #e2e8f0); flex-wrap: wrap !important;}
    .inv-totals-row span { white-space: nowrap !important; }

    .inv-bottom-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px;margin-top:22px;align-items:start;}
    .bottom-link-btn{background:#f7f9fc;border:1px solid var(--border, #e2e8f0);border-radius:8px;padding:11px 14px;font-size:12px;color:var(--muted, #64748b);
        cursor:pointer;display:flex;align-items:center;gap:8px;font-weight:600;}
    .bottom-link-btn:hover{border-color:var(--blue, #2563eb);color:var(--blue, #2563eb);}
    .terms-box select{
        width:100%;margin-bottom:8px;border:none;border-bottom:1.5px solid #d8dfec;border-radius:0;background:transparent;padding:8px 2px;
    }
    .terms-box select:focus{border-bottom-color:var(--blue, #2563eb);box-shadow:none;}
    .terms-preview{border:1px solid var(--border, #e2e8f0);border-radius:6px;padding:10px 12px;font-size:11.5px;color:var(--muted, #64748b);min-height:60px;font-style:italic;}

    .round-total-box{display:flex;flex-direction:column;align-items:flex-end;gap:10px;}
    .round-off-row{display:flex;align-items:center;gap:10px;font-size:12.5px;}
    .round-off-row input[type=text]{width:80px;text-align:right;}
    .final-total-row{display:flex;align-items:center;gap:14px;}
    .final-total-row label{font-weight:700;font-size:13px;}
    .final-total-row input{width:140px;text-align:right;font-weight:800;font-size:14px;color:var(--blue, #2563eb);border:1px solid var(--border, #e2e8f0);border-radius:6px;padding:8px 10px;}

    .inv-footer{display:flex;justify-content:flex-end;gap:10px;padding:16px 24px;border-top:1px solid var(--border, #e2e8f0);}

    /* FULL MODAL CSS */
    .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.6); z-index: 999999 !important; align-items: center; justify-content: center; padding: 10px; box-sizing: border-box;}
    .modal-overlay.open { display: flex !important; }
    .mfg { margin-bottom: 14px; }
    .mfg label { font-size: 12px; color: #555; font-weight: 600; display: block; margin-bottom: 4px; }
    .vyapar-input { width: 100%; padding: 10px; border: 1px solid var(--border, #e2e8f0); border-radius: 6px; box-sizing: border-box; background: #fff; outline:none; font-size:14px; color:#334155;}
    .vyapar-input:focus { border-color:var(--blue, #2563eb); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }

    .toggle-wrap{display:flex;align-items:center;gap:12px;}
    .toggle-lbl{font-size:13px;font-weight:600;color:var(--muted, #64748b);cursor:pointer;transition:color 0.2s;}
    .toggle-lbl.active{color:var(--blue, #2563eb);}
    .toggle-switch{width:44px;height:24px;background:var(--blue, #2563eb);border-radius:100px;position:relative;cursor:pointer;flex-shrink:0;}
    .toggle-switch .knob{width:18px;height:18px;background:#fff;border-radius:50%;position:absolute;top:3px;left:3px;transition:left .2s cubic-bezier(0.4, 0, 0.2, 1);box-shadow:0 1px 3px rgba(0,0,0,.3);}
    .toggle-switch.service .knob{left:23px;}
    
    .modal-box.wide{width:800px;max-width:100%;}
    
    .qai-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
    .qai-grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 14px; margin-bottom: 14px; }

    /* E-WAY BILL / GOVT MODAL STYLES */
    .gov-section-title { font-size: 13px; font-weight: 800; color: #1e293b; border-bottom: 2px solid #e2e8f0; padding-bottom: 8px; margin: 20px 0 14px 0; text-transform: uppercase; letter-spacing: 0.5px; }
    .gov-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

    .vy-chk { width: 18px !important; height: 18px !important; min-width: 18px !important; min-height: 18px !important; padding: 0 !important; margin: 0 !important; flex-shrink: 0 !important; -webkit-appearance: checkbox !important; appearance: checkbox !important; box-shadow: none !important; outline: none !important; cursor: pointer !important; }

    /* MOBILE STYLES */
    @media screen and (max-width: 768px) {
        .inv-header-grid,.inv-bottom-grid { grid-template-columns: 1fr !important; gap: 16px !important; }
        .inv-meta { align-items: stretch; width: 100%; }
        .inv-meta-row { flex-direction: row; justify-content: space-between; width: 100%; margin-bottom: 6px; }
        .inv-meta-row label { text-align: left; min-width: auto; }
        .inv-meta-row input, .inv-meta-row select { width: 60%; flex: 1; margin-left: 10px; }
        .modal-box { height: 95vh; margin: auto; display: flex; flex-direction: column; }
        
        .inv-totals-row { display: grid !important; grid-template-columns: repeat(2, 1fr) !important; gap: 16px 12px !important; padding: 16px !important; background: #f8fafc !important; border-radius: 8px; margin-top: 10px; }
        .inv-totals-row span { display: flex !important; flex-direction: column !important; font-size: 13px !important; color: var(--muted, #64748b) !important; font-weight: 600 !important; }
        .inv-totals-row span span { font-size: 17px !important; font-weight: 800 !important; color: var(--blue, #2563eb) !important; margin-top: 4px !important; }
        
        .inv-footer { display: grid !important; grid-template-columns: 1fr 1fr !important; gap: 12px !important; padding: 16px !important; }
        .inv-footer button { width: 100% !important; padding: 14px 10px !important; font-size: 14px !important; margin: 0 !important; justify-content: center !important; }
        
        .qai-grid-2, .qai-grid-3 { grid-template-columns: 1fr !important; gap: 14px !important; }
        .flatpickr-calendar { left: 50% !important; right: auto !important; transform: translateX(-50%) !important; max-width: 95vw !important; }
        .gov-grid { grid-template-columns: 1fr !important; gap: 12px !important; }
    }
    
    .hsn-dropdown {
        display: none;
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        z-index: 50;
        background: #fff;
        border: 1px solid var(--border, #e2e8f0);
        border-radius: 8px;
        box-shadow: 0 8px 24px rgba(0,0,0,0.12);
        max-height: 240px;
        overflow-y: auto;
        margin-top: 4px;
    }
    .hsn-dropdown.open { display: block; }
    .hsn-dd-row {
        padding: 9px 12px;
        cursor: pointer;
        border-bottom: 1px solid #f1f1f1;
        display: flex;
        align-items: baseline;
        gap: 10px;
    }
    .hsn-dd-row:last-child { border-bottom: none; }
    .hsn-dd-row:hover, .hsn-dd-row.active { background: #eef4ff; }
    .hsn-dd-code { font-weight: 700; color: var(--blue, #2563eb); font-size: 13.5px; flex-shrink: 0; }
    .hsn-dd-desc { font-size: 12.5px; color: #475569; }
    .hsn-dd-empty { padding: 12px; font-size: 12.5px; color: #94a3b8; text-align: center; }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Sale &gt; <?php echo $editMode ? 'Edit Invoice' : 'New Invoice'; ?></div>
            <div class="topbar-actions" style="display:flex;gap:10px;">
                <a href="ai_voice_billing.php" class="btn" style="background:linear-gradient(135deg, #6366f1, #a855f7); border:none; color:white; font-weight:700; border-radius:6px; padding:6px 14px; text-decoration:none;"><i class="fas fa-microphone me-1"></i> 🎙️ AI Voice POS Assistant</a>
                <a href="sales_list.php" class="btn btn-outline">← Back to List</a>
            </div>
        </div>

        <div class="content">
        <div class="inv-page">

            <form id="saleForm" action="save_sale_invoice.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="sale_id" value="<?php echo $editMode ? $existingSale['id'] : ''; ?>">
                <input type="hidden" name="converted_from_order_id" value="<?php echo $fromOrderMode ? $orderId : ''; ?>">
                <input type="hidden" name="converted_from_estimate_id" value="<?php echo $fromEstimateMode ? $estimateId : ''; ?>">
                <input type="hidden" name="converted_from_proforma_id" value="<?php echo $fromProformaMode ? $proformaId : ''; ?>">
                <input type="hidden" name="converted_from_production_id" value="<?php echo (!empty($fromProductionMode)) ? $prodId : ''; ?>">

                <input type="hidden" name="irn" id="einvoiceIrn" value="">
                <input type="hidden" name="eway_bill_no" id="ewayBillNo" value="">
                <input type="hidden" name="signed_qr_code" id="signedQrCode" value="">
                <input type="hidden" name="ack_no" id="ackNo" value="">
                <input type="hidden" name="ack_date" id="ackDate" value="">

                <div class="inv-topbar">
                    <div class="inv-title-row">
                        <h2>Sale</h2>
                        <div class="toggle-cc">
                            <span class="<?php echo (!$prefillMode || strtolower($existingSale['payment_type'])==='credit') ? 'active-lbl' : ''; ?>" id="lblCredit" onclick="toggleCreditCash(false)" style="cursor:pointer;">Credit</span>
                            <div class="cc-switch <?php echo ($prefillMode && strtolower($existingSale['payment_type'])!=='credit') ? 'cash' : ''; ?>" id="ccSwitch" onclick="toggleCreditCash()"><div class="knob"></div></div>
                            <span class="<?php echo ($prefillMode && strtolower($existingSale['payment_type'])!=='credit') ? 'active-lbl' : ''; ?>" id="lblCash" onclick="toggleCreditCash(true)" style="cursor:pointer;">Cash</span>
                        </div>
                        <input type="hidden" name="payment_type" id="paymentTypeInput" value="<?php echo $prefillMode ? $existingSale['payment_type'] : 'credit'; ?>">
                    </div>
                </div>

                <div class="inv-body">
                    <div class="inv-header-grid">
                        <!-- CUSTOMER (Credit mode) -->
                        <div id="creditFields" style="<?php echo ($prefillMode && strtolower($existingSale['payment_type'])!=='credit') ? 'display:none;' : ''; ?>">
                            <div class="customer-box">
                                <label class="req">Customer</label>
                                <div class="cust-input-row">
                                    <div class="cust-select-wrap">
                                        <input type="text" id="customerSearch" placeholder="Search by Name/Phone" autocomplete="off"
                                               value="<?php echo $prefillMode ? htmlspecialchars($existingSale['party_name'] ?? '') : ''; ?>"
                                               oninput="filterParties(this.value)" onfocus="filterParties(this.value)" onclick="filterParties(this.value)"
                                               <?php echo (!$prefillMode || strtolower($existingSale['payment_type'])==='credit') ? 'required' : ''; ?>>
                                    </div>
                                    <input type="text" id="phoneNo" name="phone_no" placeholder="Phone No." style="max-width:140px;" value="<?php echo $prefillMode ? htmlspecialchars($existingSale['phone_no'] ?? '') : ''; ?>">
                                </div>
                                
                                <input type="hidden" name="party_id"    id="partyIdInput"   value="<?php echo $prefillMode ? $existingSale['party_id'] : ''; ?>">
                                <input type="hidden" name="party_name"  id="partyNameInput" value="<?php echo $prefillMode ? htmlspecialchars($existingSale['party_name'] ?? '') : ''; ?>">
                                <input type="hidden" name="party_phone" id="partyPhoneInput" value="<?php echo $prefillMode ? htmlspecialchars($existingSale['phone_no'] ?? '') : ''; ?>">
                                
                                <input type="hidden" id="partyGstinHidden" value="">
                                <input type="hidden" id="partyAddressHidden" value="">

                                <div class="party-dropdown" id="partyDropdown">
                                    <div class="party-dd-header" onclick="quickAddPartyPrompt()">➕ Add Party</div>
                                    <div class="party-dd-rows" id="partyDdRows"></div>
                                </div>
                            </div>
                        </div>

                        <!-- BILLING NAME/ADDRESS (Cash mode) -->
                        <div id="cashFields" style="<?php echo ($prefillMode && strtolower($existingSale['payment_type'])!=='credit') ? 'display:block;' : 'display:none;'; ?>">
                            <div class="mfg" style="margin-bottom:10px;">
                                <label style="font-size:11px;color:var(--muted, #64748b);font-weight:600;">Billing Name (Optional)</label>
                                <input type="text" name="billing_name" id="billingName" placeholder="Billing Name(Optional)" value="<?php echo $prefillMode ? htmlspecialchars($existingSale['billing_name'] ?? '') : ''; ?>" style="width: 100%; border:none; border-bottom:1.5px solid #d8dfec; padding:8px 2px; font-size:13.5px; outline:none;">
                            </div>
                            <div class="mfg">
                                <label style="font-size:11px;color:var(--muted, #64748b);font-weight:600;">Billing Address</label>
                                <textarea name="billing_address" id="billingAddress" rows="2" placeholder="Billing Address" style="width: 100%; border:none; border-bottom:1.5px solid #d8dfec; padding:8px 2px; font-size:13.5px; outline:none; font-family: inherit;"><?php echo $prefillMode ? htmlspecialchars($existingSale['billing_address'] ?? '') : ''; ?></textarea>
                            </div>
                        </div>

                        <!-- INVOICE META -->
                        <div class="inv-meta">
                            <div class="inv-meta-row">
                                <label>Invoice Number</label>
                                <input type="text" name="invoice_number" id="invoiceNumber" value="<?php echo htmlspecialchars($nextInvoiceNum); ?>" style="background:#fff; cursor:text; font-weight:700; color:var(--blue, #2563eb);">
                            </div>
                            <div class="inv-meta-row">
                                <label>Invoice Date</label>
                                <input type="date" name="invoice_date" id="invoiceDate" value="<?php echo $prefillMode ? $existingSale['invoice_date'] : ''; ?>" style="background: #fff; cursor: pointer;">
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

                    <!-- 🚀 TABLE STRUCTURE -->
                    <div class="table-responsive-wrapper">
                        <table class="inv-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Item</th>
                                    <th>Qty</th>
                                    <th>Unit</th>
                                    <th>Price/Unit</th>
                                    <th>Discount</th>
                                    <th>Tax</th>
                                    <th>Amount</th>
                                    <th></th>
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
                            <label style="font-size:11px;color:var(--muted, #64748b);font-weight:600;">Terms & Conditions</label>
                            <select id="termsSelect" onchange="updateTermsPreview()">
                                <option value="">Select Title</option>
                                <option value="Goods once sold will not be taken back or exchanged.">Standard Terms</option>
                                <option value="Payment due within 30 days from invoice date.">Payment Terms</option>
                            </select>
                            <div class="terms-preview" id="termsPreview">Selected terms and conditions appear here</div>
                            <input type="hidden" name="terms_conditions" id="termsHidden">

                            <div class="wg-chip-row" style="margin-top:12px;">
                                <button type="button" class="wg-chip" id="wgWarrantyChip" onclick="wgOpen('warranty', this)">
                                    <i class="ti-icon">🛡</i> Warranty
                                </button>
                                <button type="button" class="wg-chip" id="wgGuaranteeChip" onclick="wgOpen('guarantee', this)">
                                    <i class="ti-icon">📜</i> Guarantee
                                </button>
                            </div>
                            <input type="hidden" name="warranty_years" id="warrantyYearsInput" value="0">
                            <input type="hidden" name="guarantee_years" id="guaranteeYearsInput" value="0">
                        </div>

                        <div style="display:flex;flex-direction:column;gap:10px;">
                            <div class="payment-type-box" style="margin-bottom: 12px; width: 100%;">
                                <label style="font-size:11px;color:var(--muted, #64748b);font-weight:600;display:block;margin-bottom:6px;">Payment Type</label>
                                <select name="payment_type" id="invoicePaymentType" style="width:100%; border:none; border-bottom:1.5px solid #d8dfec; border-radius:0; background:transparent; padding:8px 2px; font-size:13.5px; font-weight: 500;" onchange="handlePaymentTypeChange(this.value)">
                                    <?php foreach ($allPaymentTypes as $t): ?>
                                        <option value="<?php echo htmlspecialchars($t); ?>" <?php echo (($prefillMode && strcasecmp($existingSale['payment_type'], $t) === 0) || (!$prefillMode && $t === 'Credit')) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($t); ?>
                                        </option>
                                        <?php if (!empty($paymentTypesWithUpi[$t])):
                                            $upiOptionValue = $t . ' UPI: ' . $paymentTypesWithUpi[$t]; ?>
                                        <option value="<?php echo htmlspecialchars($upiOptionValue); ?>" <?php echo ($prefillMode && strcasecmp($existingSale['payment_type'], $upiOptionValue) === 0) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($upiOptionValue); ?>
                                        </option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                                <a href="bank_accounts_list.php" style="font-size: 11px; color: var(--blue, #2563eb); font-weight: 700; text-decoration: none; display: inline-block; margin-top: 4px;">+ Add Payment type</a>
                            </div>

                            <label class="bottom-link-btn" for="descToggle">📝 Add Description</label>
                            <textarea name="description" id="descArea" style="display:none;border:1px solid var(--border, #e2e8f0);border-radius:6px;padding:8px;font-size:12px;" rows="3" placeholder="Invoice description..."></textarea>
                            <input type="checkbox" id="descToggle" style="display:none;" onchange="document.getElementById('descArea').style.display=this.checked?'block':'none'">

                            <label class="bottom-link-btn" for="imgInput">📷 <span id="imgBtnLabel"><?php echo ($editMode && !empty($existingSale['image_path'])) ? 'Change Image' : 'Add Image'; ?></span></label>
                            <input type="file" name="invoice_image" id="imgInput" accept="image/*" style="display:none;" onchange="showFileName(this,'imgFileName');previewAttachedImage(this,'imgPreview')">
                            <span id="imgFileName" style="font-size:11px;color:var(--green, #16a34a);"></span>
                            <?php if ($editMode && !empty($existingSale['image_path'])): ?>
                                <a href="<?php echo htmlspecialchars($existingSale['image_path']); ?>" target="_blank">
                                    <img id="imgPreview" src="<?php echo htmlspecialchars($existingSale['image_path']); ?>" style="width:64px;height:64px;object-fit:cover;border-radius:6px;border:1px solid var(--border, #e2e8f0);">
                                </a>
                            <?php else: ?>
                                <img id="imgPreview" src="" style="display:none;width:64px;height:64px;object-fit:cover;border-radius:6px;border:1px solid var(--border, #e2e8f0);">
                            <?php endif; ?>

                            <label class="bottom-link-btn" for="docInput">📄 <?php echo ($editMode && !empty($existingSale['document_path'])) ? 'Change Document' : 'Add Document'; ?></label>
                            <input type="file" name="invoice_document" id="docInput" style="display:none;" onchange="showFileName(this,'docFileName')">
                            <span id="docFileName" style="font-size:11px;color:var(--green, #16a34a);"></span>
                            <?php if ($editMode && !empty($existingSale['document_path'])): ?>
                                <a href="<?php echo htmlspecialchars($existingSale['document_path']); ?>" target="_blank" style="font-size:11px;color:var(--blue, #2563eb);font-weight:700;">✓ Current document (click to view)</a>
                            <?php endif; ?>
                        </div>

                        <div class="round-total-box">
                            <div class="round-off-row">
                                <input type="checkbox" id="roundOffCheck" checked onchange="calcTotals()" class="vy-chk">
                                <label for="roundOffCheck" style="cursor:pointer;">Round Off</label>
                                <input type="text" id="roundOffAmt" readonly style="background:#f7f9fc;">
                            </div>
                            
                            <div class="final-total-row" id="cgstRow" style="display:none; margin-top:8px;">
                                <label style="font-weight:600; font-size:13px; color:#64748b;">CGST</label>
                                <input type="text" id="cgstAmt" readonly style="width:140px; text-align:right; font-weight:700; font-size:13px; color:#475569; border:none; background:transparent; padding:0 10px;">
                            </div>
                            <div class="final-total-row" id="sgstRow" style="display:none; margin-top:4px;">
                                <label style="font-weight:600; font-size:13px; color:#64748b;">SGST</label>
                                <input type="text" id="sgstAmt" readonly style="width:140px; text-align:right; font-weight:700; font-size:13px; color:#475569; border:none; background:transparent; padding:0 10px;">
                            </div>
                            <div class="final-total-row" id="igstRow" style="display:none; margin-top:4px;">
                                <label style="font-weight:600; font-size:13px; color:#64748b;">IGST</label>
                                <input type="text" id="igstAmt" readonly style="width:140px; text-align:right; font-weight:700; font-size:13px; color:#475569; border:none; background:transparent; padding:0 10px;">
                            </div>

                            <div class="final-total-row" style="margin-top: 10px;">
                                <label>Total</label>
                                <input type="text" id="finalTotal" name="final_total_display" readonly style="color: #1e293b;">
                                <input type="hidden" name="subtotal"      id="hiddenSubtotal">
                                <input type="hidden" name="discount_total" id="hiddenDiscountTotal">
                                <input type="hidden" name="tax_total"      id="hiddenTaxTotal">
                                <input type="hidden" name="round_off"      id="hiddenRoundOff">
                                <input type="hidden" name="final_total"    id="hiddenFinalTotal">
                                <input type="hidden" name="total_amount"   id="hiddenTotalAmount">
                            </div>
                            
                            <?php
                            $isReceivedChecked = false;
                            $receivedValue = '';
                            if ($prefillMode) {
                                if ((float)($existingSale['paid_amount'] ?? 0) > 0) {
                                    $isReceivedChecked = true;
                                    $receivedValue = (float)$existingSale['paid_amount'];
                                }
                            }
                            ?>
                            <div class="final-total-row" style="margin-top: 10px;">
                                <input type="checkbox" id="receivedCheck" <?php echo $isReceivedChecked ? 'checked' : ''; ?> onchange="toggleReceivedInput()" class="vy-chk">
                                <label for="receivedCheck" style="margin-right: 4px; font-weight: 700; font-size: 13px;">Received</label>
                                <input type="number" id="receivedAmt" name="paid_amount" step="0.01" min="0" value="<?php echo htmlspecialchars($receivedValue); ?>" <?php echo $isReceivedChecked ? '' : 'disabled'; ?> oninput="this.dataset.autoFilled='0'; calcBalance()" style="width: 140px; text-align: right; border: 1px solid var(--border, #e2e8f0); border-radius: 6px; padding: 8px 10px; font-size: 14px; font-weight: 700;">
                            </div>
                            <div class="final-total-row" style="margin-top: 10px; display: flex; align-items: center; justify-content: flex-end; gap: 14px;">
                                <label style="font-weight: 700; font-size: 13px; color: var(--muted, #64748b);">Balance</label>
                                <span id="balanceDisplay" style="width: 140px; text-align: right; padding-right: 10px; font-weight: 800; font-size: 14px; color: var(--blue, #2563eb);">₹0.00</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="inv-footer">
                    <button type="button" id="btnGovDocuments" class="btn btn-outline" style="border-color: #8b5cf6; color: #8b5cf6; font-weight: 700;" onclick="openGovModal()">🧾 Generate E-Invoice & E-Way Bill</button>
                    
                    <button type="submit" name="action" value="print" class="btn btn-outline" onclick="submitForPrint()">🖨 Print</button>
                    <button type="submit" name="action" value="save" class="btn btn-blue">Save</button>
                </div>
            </form>
        </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 🚀 E-INVOICE & E-WAY BILL MODAL -->
<!-- ========================================== -->
<div class="modal-overlay" id="govIntegrationModal">
    <div class="modal-box wide" style="background:#fff; border-radius:12px; max-width:700px; box-shadow: 0 10px 30px rgba(0,0,0,0.25); display:flex; flex-direction:column; max-height: 95vh;">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:18px 24px; border-bottom:1px solid #e2e8f0; background:#f8fafc; border-radius:12px 12px 0 0;">
            <h3 style="margin:0; font-size:17px; color:#1e293b; font-weight:800;">Generate Government Documents</h3>
            <button type="button" onclick="closeGovModal()" style="background:none;border:none;font-size:24px;cursor:pointer;color:#64748b;">✕</button>
        </div>
        
        <div style="padding:24px; overflow-y:auto; flex: 1; background: #fff;">
            <div id="govApiErrorAlert" style="display:none; background:#fee2e2; color:#b91c1c; padding:12px; border-radius:6px; margin-bottom:16px; font-size:13px; font-weight:600;"></div>
            <p style="font-size:13px; color:#64748b; margin-top:0; margin-bottom:8px;">Ensure Buyer details are accurate for E-Invoicing. Provide Transport details to automatically generate the E-Way Bill simultaneously.</p>

            <div class="gov-section-title">👤 Buyer Details</div>
            <div class="gov-grid">
                <div class="mfg">
                    <label>Buyer GSTIN <span style="color:red">*</span></label>
                    <input type="text" id="govBuyerGstin" class="vyapar-input" placeholder="e.g. 27AAAAA0000A1Z5" style="text-transform: uppercase;">
                </div>
                <div class="mfg">
                    <label>Buyer Pincode <span style="color:red">*</span></label>
                    <input type="text" id="govBuyerPin" class="vyapar-input" placeholder="6 Digit Code" maxlength="6">
                </div>
                <div class="mfg">
                    <label>Buyer City</label>
                    <input type="text" id="govBuyerCity" class="vyapar-input" placeholder="e.g. Mumbai">
                </div>
            </div>

            <div class="gov-section-title">🚚 Transport Details (For E-Way Bill)</div>
            <div class="gov-grid">
                <div class="mfg">
                    <label>Distance (in Kms) <span style="color:red">*</span></label>
                    <input type="number" id="govTransDistance" class="vyapar-input" placeholder="e.g. 250">
                </div>
                <div class="mfg">
                    <label>Transporter Name</label>
                    <input type="text" id="govTransName" class="vyapar-input" placeholder="e.g. FastTrack Logistics">
                </div>
                <div class="mfg">
                    <label>Transporter ID (GSTIN)</label>
                    <input type="text" id="govTransId" class="vyapar-input" placeholder="Optional if Vehicle No provided">
                </div>
                <div class="mfg">
                    <label>Vehicle Number <span style="color:red">*</span></label>
                    <input type="text" id="govVehNo" class="vyapar-input" placeholder="e.g. MH01AB1234">
                </div>
            </div>
            
        </div>
        <div style="padding:16px 24px; border-top:1px solid #e2e8f0; display:flex; gap:12px; background:#f8fafc; border-radius:0 0 12px 12px;">
            <button type="button" onclick="closeGovModal()" style="flex:1; padding:14px; background:#fff; border:1px solid #cbd5e1; border-radius:8px; font-weight:700; color:#475569; cursor:pointer;">Cancel</button>
            <button type="button" id="btnExecuteGovApi" onclick="generateLiveDocuments()" style="flex:1.5; padding:14px; background:#8b5cf6; color:#fff; border:none; border-radius:8px; font-weight:800; cursor:pointer; font-size: 14px;">Confirm & Generate (API)</button>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 🚀 ADD PARTY MODAL -->
<!-- ========================================== -->
<div class="modal-overlay" id="quickAddPartyModal">
    <div class="modal-box" style="background:#fff; border-radius:12px; width:90%; max-width:450px; box-shadow: 0 10px 30px rgba(0,0,0,0.15); display:flex; flex-direction:column; max-height: 90vh;">
        <div style="display:flex; justify-content:space-between; align-items:center; padding:16px 20px; border-bottom:1px solid #eee;">
            <h3 style="margin:0; font-size:18px;">Add Party</h3>
            <button type="button" onclick="closeQuickAddParty()" style="background:none;border:none;font-size:26px;cursor:pointer;color:#888;">✕</button>
        </div>
        <div style="padding:20px; overflow-y:auto; flex: 1;">
            <form id="quickAddPartyForm" onsubmit="return false;" style="margin:0;">
                <input type="hidden" name="ajax_request" value="1">
                <div class="mfg">
                    <label>Party Name <span style="color:red">*</span></label>
                    <input type="text" name="party_name" id="qapName" class="vyapar-input" required>
                </div>
                <div class="mfg">
                    <label>GSTIN</label>
                    <input type="text" name="gstin" id="qapGstin" class="vyapar-input" style="text-transform:uppercase;" maxlength="15" autocomplete="off">
                    <div style="font-size:11px;color:var(--blue, #2563eb) !important;margin-top:3px;">Enter GSTIN to auto-fill business name &amp; address</div>
                    <div id="qapGstinStatus" style="font-size:11.5px; margin-top:5px; min-height:15px;"></div>
                </div>
                <div class="mfg">
                    <label>Phone Number</label>
                    <input type="text" name="phone_number" id="qapPhone" class="vyapar-input">
                </div>
                
                <div style="display:flex; border-bottom:1px solid #eee; margin-bottom:18px; gap:16px; margin-top:24px; overflow-x:auto;">
                    <div class="qap-tab active" onclick="switchQapTab(this, 'qap-panel-1')" style="padding-bottom:8px; border-bottom:2px solid #2563eb; color:#2563eb; font-size:14px; font-weight:700; cursor:pointer; white-space:nowrap;">GST & Address</div>
                    <div class="qap-tab" onclick="switchQapTab(this, 'qap-panel-2')" style="padding-bottom:8px; color:#666; border-bottom:2px solid transparent; font-size:14px; font-weight:700; cursor:pointer; white-space:nowrap;">Credit & Balance</div>
                    <div class="qap-tab" onclick="switchQapTab(this, 'qap-panel-3')" style="padding-bottom:8px; color:#666; border-bottom:2px solid transparent; font-size:14px; font-weight:700; cursor:pointer; white-space:nowrap;">Additional Fields</div>
                </div>
                
                <!-- PANEL 1 -->
                <div id="qap-panel-1" class="qap-panel" style="display:block;">
                    <div class="mfg">
                        <label>GST Type</label>
                        <select name="gst_type" id="qapGstType" class="vyapar-input">
                            <option>Unregistered/Consumer</option>
                            <option>Registered Business - Regular</option>
                            <option>Registered Business - Composition</option>
                        </select>
                    </div>
                    <div class="mfg">
                        <label>State</label>
                        <select name="state" id="qapState" class="vyapar-input">
                            <option value="">Select State</option>
                            <?php foreach ($indianStates as $st): ?>
                                <option value="<?php echo $st; ?>"><?php echo $st; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mfg">
                        <label>Billing Address</label>
                        <textarea name="billing_address" id="qapAddress" class="vyapar-input" rows="2" placeholder="Street, City, Pincode..."></textarea>
                    </div>
                </div>

                <!-- PANEL 2 -->
                <div id="qap-panel-2" class="qap-panel" style="display:none;">
                    <div class="mfg">
                        <label>Opening Balance</label>
                        <input type="number" step="0.01" name="opening_balance" id="qapOpeningBal" class="vyapar-input" placeholder="0.00">
                    </div>
                    <div class="mfg">
                        <label>As Of Date</label>
                        <input type="date" name="opening_balance_date" id="qapOpeningDate" class="vyapar-input" value="<?php echo date('Y-m-d'); ?>">
                    </div>
                </div>

                <!-- PANEL 3 -->
                <div id="qap-panel-3" class="qap-panel" style="display:none;">
                    <p style="font-size:12px; color:#64748b; margin-top:0; margin-bottom:16px;">Add custom fields (e.g. PAN, Vendor Code)</p>
                    
                    <?php for($i=1; $i<=4; $i++): ?>
                    <div style="margin-bottom:14px; background:#f8fafc; padding:16px; border:1px solid #e2e8f0; border-radius:8px;">
                        <label style="display:flex !important; align-items:center !important; justify-content:flex-start !important; gap:10px !important; margin:0 !important; cursor:pointer !important;">
                            <input type="hidden" name="additional_field_<?php echo $i; ?>_enabled" value="0">
                            <input type="checkbox" id="qapField<?php echo $i; ?>En" name="additional_field_<?php echo $i; ?>_enabled" value="1" onchange="document.getElementById('qap_af_inputs_<?php echo $i; ?>').style.display = this.checked ? 'flex' : 'none';" class="vy-chk" style="accent-color:var(--blue, #2563eb) !important;">
                            <span style="font-weight:700 !important; color:#334155 !important; font-size:14px !important;">Enable Custom Field <?php echo $i; ?></span>
                        </label>
                        <div id="qap_af_inputs_<?php echo $i; ?>" style="display:none; gap:12px; width:100%; margin-top:14px; flex-wrap:wrap;">
                            <input type="text" id="qapField<?php echo $i; ?>Name" name="additional_field_<?php echo $i; ?>_name" placeholder="Name (e.g. PAN)" class="vyapar-input" style="flex:1; min-width:100px;">
                            <input type="text" id="qapField<?php echo $i; ?>Val" name="additional_field_<?php echo $i; ?>_value" placeholder="Value" class="vyapar-input" style="flex:2; min-width:150px;">
                        </div>
                    </div>
                    <?php endfor; ?>
                </div>
            </form>
        </div>
        <div style="padding:16px 20px; border-top:1px solid #eee; display:flex; gap:12px;">
            <button type="button" onclick="closeQuickAddParty()" style="flex:1; padding:14px; background:#f1f5f9; border:1px solid #cbd5e1; border-radius:8px; font-weight:700; color:#334155; cursor:pointer;">Cancel</button>
            <button type="button" onclick="saveQuickParty()" style="flex:1; padding:14px; background:var(--blue, #2563eb); color:#fff; border:none; border-radius:8px; font-weight:700; cursor:pointer;">Save</button>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 🚀 ADD ITEM MODAL -->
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
                <input type="hidden" name="ajax_request" value="1">
                <div class="qai-grid-2" style="margin-bottom:14px;">
                    <div class="mfg">
                        <label class="req" id="qaiLblItemName">Item Name</label>
                        <input type="text" class="vyapar-input" name="item_name" id="qaiName" required>
                    </div>
                    <div class="mfg" style="position:relative;">
                        <label id="qaiLblItemHsn">Item HSN</label>
                        <input type="text" class="vyapar-input" name="hsn_code" id="qaiHsnInput" placeholder="🔍 Search HSN" autocomplete="off">
                        <div id="qaiHsnDropdown" class="hsn-dropdown"></div>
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
                    <label class="add-img-link" for="qaiItemImageInput" style="color:var(--blue, #2563eb);">
                        <span id="qaiImgPreviewWrap" style="display:none;">
                            <img id="qaiImgPreview" src="" style="width:32px;height:32px;object-fit:cover;border-radius:6px;vertical-align:middle;margin-right:6px;">
                        </span>
                        <span id="qaiAddImgIcon">📷</span> <span id="qaiAddImgLabel">Add Item Image</span>
                    </label>
                    <input type="file" name="item_image" id="qaiItemImageInput" accept="image/*" style="display:none;" onchange="qaiPreviewItemImage(this)">
                </div>

                <!-- TABS -->
                <div style="display:flex; border-bottom:1px solid #eee; gap:24px; margin:24px 0 16px 0; overflow-x:auto;">
                    <div class="qai-item-tab active" onclick="qaiSwitchTab(this, 'qai-tab-pricing')" style="padding-bottom:8px; color:var(--blue, #2563eb); border-bottom:2px solid var(--blue, #2563eb); font-size:14px; font-weight:700; cursor:pointer;">Pricing</div>
                    <div class="qai-item-tab" id="qaiStockTab" onclick="qaiSwitchTab(this, 'qai-tab-stock')" style="padding-bottom:8px; color:#64748b; border-bottom:2px solid transparent; font-size:14px; font-weight:700; cursor:pointer;">Stock</div>
                </div>

                <!-- PRICING TAB -->
                <div id="qai-tab-pricing" style="display:block;">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px;">
                        <div class="mfg">
                            <label>Sale Price</label>
                            <div style="display:flex; border:1px solid #d1d5db; border-radius:6px; overflow:hidden;">
                                <input type="number" step="0.01" name="sale_price" id="qaiSalePrice" placeholder="0.00" style="flex:2; border:none; padding:10px; outline:none;">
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

                    <div style="color:var(--blue, #2563eb); font-size:13px; font-weight:700; cursor:pointer; margin-bottom:14px;" onclick="document.getElementById('qaiWholesaleRow').style.display='block'">+ Add Wholesale Price</div>
                    <div id="qaiWholesaleRow" style="display:none; margin-bottom: 20px;">
                        <label>Wholesale Price</label>
                        <input class="vyapar-input" type="number" step="0.01" name="wholesale_price" placeholder="0" style="max-width: 300px;">
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; border-top:1px solid #eee; padding-top:20px;">
                        <div class="mfg">
                            <label>Purchase Price</label>
                            <div style="display:flex; border:1px solid #d1d5db; border-radius:6px; overflow:hidden;">
                                <input type="number" step="0.01" name="purchase_price" id="qaiPurchasePrice" placeholder="0.00" style="flex:2; border:none; padding:10px; outline:none;">
                                <div style="width:1px; background:#d1d5db;"></div>
                                <select name="purchase_price_tax_type" style="flex:1; border:none; background:#f8fafc; padding:10px; outline:none; cursor:pointer;">
                                    <option>Without Tax</option><option>With Tax</option>
                                </select>
                            </div>
                        </div>
                        <div class="mfg">
                            <label>Tax Rate</label>
                            <select class="vyapar-input" name="tax_rate" id="qaiTaxRate" style="cursor:pointer;">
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
            <button type="button" onclick="saveQuickItem()" style="flex:1; padding:14px; background:var(--blue, #2563eb); color:#fff; border:none; border-radius:8px; font-weight:700; cursor:pointer;">Save Item</button>
        </div>
    </div>
</div>

<script>
function isMobileDevice() {
    return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent) || window.innerWidth <= 768;
}

document.addEventListener("DOMContentLoaded", function() {
    if (typeof flatpickr !== 'undefined') {
        var isMobile = window.innerWidth <= 768;
        
        flatpickr("input[type='date'], #invoiceDate, #qapOpeningDate, #qaiAsOfDate", {
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d/m/Y",
            disableMobile: false, 
            allowInput: !isMobile, 
            monthSelectorType: "dropdown",
            onReady: function(sd, ds, inst) { if(typeof syncYearDropdown === 'function') syncYearDropdown(inst); },
            onOpen: function(sd, ds, inst) { if(typeof syncYearDropdown === 'function') syncYearDropdown(inst); },
            onMonthChange: function(sd, ds, inst) { if(typeof syncYearDropdown === 'function') syncYearDropdown(inst); },
            onYearChange: function(sd, ds, inst) { if(typeof syncYearDropdown === 'function') syncYearDropdown(inst); }
        });
    }
});

const PARTIES = <?php echo json_encode($parties); ?>;
const ITEMS   = <?php echo json_encode($itemsList); ?>;
const UNITS   = <?php echo json_encode($allUnits); ?>;
const TAX_RATES = <?php echo json_encode($taxRates); ?>;

<?php if (!$prefillMode): ?>
document.getElementById('invoiceDate').value = new Date().toISOString().split('T')[0];
<?php endif; ?>

// 🚀 REVISED ABSOLUTE DROPDOWN POSITIONING
function alignDropdown(inputEl, dropdownId) {
    const dd = document.getElementById(dropdownId);
    if (!dd || !inputEl) return;
    
    if (dd.parentElement !== document.body) {
        document.body.appendChild(dd);
    }
    
    dd.style.display = 'flex';
    dd.style.position = 'absolute'; 
    dd.classList.add('open');
    
    const rect = inputEl.getBoundingClientRect();
    const dropdownWidth = Math.max(rect.width, 280);
    
    // Boundary check for horizontal cut off
    let leftPos = rect.left + window.scrollX;
    if (leftPos + dropdownWidth > window.innerWidth - 10) {
        leftPos = Math.max(10, (window.innerWidth - dropdownWidth - 10) + window.scrollX);
    }
    
    // Boundary check for vertical cut off
    let topPos = rect.bottom + window.scrollY + 4;
    const estHeight = 240;
    if (rect.bottom + estHeight > window.innerHeight && rect.top > estHeight) {
        topPos = rect.top + window.scrollY - estHeight - 4;
    }
    
    dd.style.left = leftPos + 'px';
    dd.style.width = dropdownWidth + 'px';
    dd.style.top = topPos + 'px';
    dd.style.maxHeight = '240px';
    dd.style.zIndex = '9999999';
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
// 🚀 KEYBOARD NAVIGATION
// ══════════════════════════════════════════════
let ddActiveIndex = -1;

function focusAndSelect(el) {
    if (!el) return false;
    try {
        el.focus();
        if (typeof el.select === 'function' && el.tagName === 'INPUT' && (el.type === 'text' || el.type === 'number' || el.type === 'search')) {
            el.select();
        }
        return true;
    } catch(err) {
        return false;
    }
}

function submitFormSave() {
    calcBalance();
    const form = document.getElementById('saleForm');
    if (!form) return;
    let actInput = form.querySelector('input[name="action"]');
    if (!actInput) {
        actInput = document.createElement('input');
        actInput.type = 'hidden';
        actInput.name = 'action';
        form.appendChild(actInput);
    }
    actInput.value = 'save';
    if (typeof form.requestSubmit === 'function') {
        form.requestSubmit();
    } else {
        form.submit();
    }
}

function focusBottomFields() {
    const recCheck = document.getElementById('receivedCheck');
    const recAmt = document.getElementById('receivedAmt');
    const saveBtn = document.querySelector('#saleForm button[value="save"]') || document.querySelector('#saleForm .btn-blue');

    if (recAmt && !recAmt.disabled && recCheck && recCheck.checked) {
        focusAndSelect(recAmt);
    } else if (recCheck) {
        recCheck.focus();
    } else if (saveBtn) {
        saveBtn.focus();
    }
}

document.addEventListener('keydown', function(e) {
    if (e.key !== 'Enter') {
        const isCustomerSearch = e.target.id === 'customerSearch';
        const isItemSearch = e.target.classList && e.target.classList.contains('item-name-input');
        if (!isCustomerSearch && !isItemSearch) {
            ddActiveIndex = -1;
            return;
        }
        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;

        let ddRows = [];
        if (isCustomerSearch) {
            const dd = document.getElementById('partyDropdown');
            if (dd && dd.classList.contains('open')) ddRows = dd.querySelectorAll('.party-dd-row');
        } else if (isItemSearch) {
            const idMatch = e.target.getAttribute('oninput')?.match(/\d+/);
            if (idMatch) {
                const dd = document.getElementById('itemDd-' + idMatch[0]);
                if (dd && dd.classList.contains('open')) ddRows = dd.querySelectorAll('.item-dd-row');
            }
        }

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (ddRows.length > 0) {
                ddActiveIndex = Math.min(ddActiveIndex + 1, ddRows.length - 1);
                updateDdHighlight(ddRows);
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (ddRows.length > 0) {
                ddActiveIndex = Math.max(ddActiveIndex - 1, 0);
                updateDdHighlight(ddRows);
            }
        }
        return;
    }

    if (e.target.tagName === 'TEXTAREA' && e.shiftKey) return;

    const openModal = document.querySelector('.modal-overlay.open');
    if (openModal) {
        e.preventDefault();
        const modalInputs = Array.from(openModal.querySelectorAll('input:not([type="hidden"]), select, textarea, button.btn-blue, button.btn-save2, button[type="submit"]'))
            .filter(el => el.offsetWidth > 0 && el.offsetHeight > 0 && !el.disabled);
        const idx = modalInputs.indexOf(e.target);
        if (idx >= 0 && idx < modalInputs.length - 1) {
            focusAndSelect(modalInputs[idx + 1]);
        } else {
            const saveBtn = openModal.querySelector('button.btn-blue, button.btn-save2, #btnExecuteGovApi') || modalInputs[modalInputs.length - 1];
            if (saveBtn) saveBtn.click();
        }
        return;
    }

    const isCustomerSearch = e.target.id === 'customerSearch';
    const isItemSearch = e.target.classList && e.target.classList.contains('item-name-input');
    
    if (isCustomerSearch) {
        const dd = document.getElementById('partyDropdown');
        if (dd && dd.classList.contains('open')) {
            const ddRows = dd.querySelectorAll('.party-dd-row');
            if (ddActiveIndex >= 0 && ddRows.length > 0 && ddRows[ddActiveIndex]) {
                e.preventDefault();
                ddRows[ddActiveIndex].click();
                ddActiveIndex = -1;
                return;
            }
        }
    } else if (isItemSearch) {
        const idMatch = e.target.getAttribute('oninput')?.match(/\d+/);
        if (idMatch) {
            const dd = document.getElementById('itemDd-' + idMatch[0]);
            if (dd && dd.classList.contains('open')) {
                const ddRows = dd.querySelectorAll('.item-dd-row');
                if (ddActiveIndex >= 0 && ddRows.length > 0 && ddRows[ddActiveIndex]) {
                    e.preventDefault();
                    ddRows[ddActiveIndex].click();
                    ddActiveIndex = -1;
                    return;
                }
            }
        }
    }

    hideAllDropdowns();

    const target = e.target;

    if (target.id === 'receivedAmt' || target.id === 'receivedCheck') {
        e.preventDefault();
        submitFormSave();
        return;
    }

    if (target.type === 'submit' || (target.tagName === 'BUTTON' && target.value === 'save')) {
        return;
    }

    e.preventDefault();

    if (target.id === 'customerSearch') {
        focusAndSelect(document.getElementById('phoneNo'));
        return;
    }
    if (target.id === 'billingName') {
        focusAndSelect(document.getElementById('billingAddress'));
        return;
    }
    if (target.id === 'phoneNo' || target.id === 'billingAddress') {
        focusAndSelect(document.getElementById('invoiceNumber'));
        return;
    }

    if (target.id === 'invoiceNumber') {
        focusAndSelect(document.getElementById('invoiceDate'));
        return;
    }
    if (target.id === 'invoiceDate') {
        focusAndSelect(document.querySelector('select[name="state_of_supply"]'));
        return;
    }
    if (target.name === 'state_of_supply') {
        const firstRowItem = document.querySelector('#itemsTbody tr .item-name-input');
        if (firstRowItem) {
            focusAndSelect(firstRowItem);
        } else {
            addItemRow();
            const newRowItem = document.querySelector('#itemsTbody tr:last-child .item-name-input');
            focusAndSelect(newRowItem);
        }
        return;
    }

    const tr = target.closest('tr');
    if (tr && tr.parentNode && tr.parentNode.id === 'itemsTbody') {
        if (target.classList.contains('item-name-input')) {
            const hasValue = target.value.trim() !== '' || tr.querySelector('.item-id-input')?.value !== '';
            const allRows = document.querySelectorAll('#itemsTbody tr');
            if (!hasValue && allRows.length > 1) {
                focusBottomFields();
            } else {
                focusAndSelect(tr.querySelector('.qty-input'));
            }
            return;
        }

        if (target.classList.contains('qty-input')) {
            focusAndSelect(tr.querySelector('.unit-input'));
            return;
        }

        if (target.classList.contains('unit-input')) {
            focusAndSelect(tr.querySelector('.price-input'));
            return;
        }

        if (target.classList.contains('price-input')) {
            focusAndSelect(tr.querySelector('.price-tax-select'));
            return;
        }

        if (target.classList.contains('price-tax-select')) {
            focusAndSelect(tr.querySelector('.disc-pct-input'));
            return;
        }

        if (target.classList.contains('disc-pct-input')) {
            focusAndSelect(tr.querySelector('.tax-input'));
            return;
        }

        if (target.classList.contains('tax-input')) {
            const nextTr = tr.nextElementSibling;
            if (nextTr && nextTr.querySelector('.item-name-input')) {
                focusAndSelect(nextTr.querySelector('.item-name-input'));
            } else {
                focusBottomFields();
            }
            return;
        }
    }

    if (target.id === 'termsSelect') {
        focusAndSelect(document.getElementById('invoicePaymentType'));
        return;
    }

    if (target.id === 'invoicePaymentType' || target.id === 'descArea') {
        focusBottomFields();
        return;
    }

    const form = document.getElementById('saleForm');
    if (form) {
        const focusables = Array.from(form.querySelectorAll('input:not([type="hidden"]), select, textarea, button.btn-blue'))
            .filter(el => el.offsetWidth > 0 && el.offsetHeight > 0 && !el.disabled && el.tabIndex !== -1);
        const idx = focusables.indexOf(target);
        if (idx >= 0 && idx < focusables.length - 1) {
            focusAndSelect(focusables[idx + 1]);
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
// CUSTOMER SEARCH & SELECT
// ══════════════════════════════════════════════
function renderPartyDropdown(list){
    const wrap = document.getElementById('partyDdRows');
    let html = list.map(p => {
        const bal = parseFloat(p.net_balance) || 0;
        const balColor = bal < 0 ? '#e5484d' : '#1fa971';
        const balText = Math.abs(bal).toLocaleString('en-IN', {minimumFractionDigits:0});
        return `<div class="party-dd-row" onmousedown='selectParty(event, ${JSON.stringify(p).replace(/'/g, "&#39;")})' onclick='selectParty(event, ${JSON.stringify(p).replace(/'/g, "&#39;")})'>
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

function selectParty(e, p){
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }
    document.getElementById('customerSearch').value = p.party_name;
    document.getElementById('partyIdInput').value = p.id;
    document.getElementById('partyNameInput').value = p.party_name;
    document.getElementById('partyPhoneInput').value = p.phone_number || '';
    document.getElementById('phoneNo').value = p.phone_number || '';
    
    document.getElementById('partyGstinHidden').value = p.gstin || '';
    document.getElementById('partyAddressHidden').value = p.billing_address || '';
    
    hideAllDropdowns();
    document.getElementById('phoneNo').focus(); 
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

<?php if (file_exists(__DIR__ . '/includes/gstin_autofill.php')) { include __DIR__ . '/includes/gstin_autofill.php'; } ?>

function saveQuickParty(){
    const name = document.getElementById('qapName').value.trim();
    const phone = document.getElementById('qapPhone').value.trim();
    if(!name) { alert('Party Name is required'); return; }
    
    const fd = new FormData(document.getElementById('quickAddPartyForm'));
    
    fetch('add_party.php', { method:'POST', body: fd })
    .then(r => r.json())
    .then(data => {
        const newParty = { id: data.party ? data.party.id : data.party_id, party_name: name, phone_number: phone, net_balance: 0 };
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
    btn.style.color = 'var(--blue, #2563eb)';
    btn.style.borderBottomColor = 'var(--blue, #2563eb)';
    
    document.querySelectorAll('.qap-panel').forEach(p => p.style.display = 'none');
    document.getElementById(panelId).style.display = 'block';
}

function toggleCreditCash(forceCash) {
    const sw = document.getElementById('ccSwitch');
    let isCash;
    if (typeof forceCash === 'boolean') {
        isCash = forceCash;
        if (isCash) sw.classList.add('cash');
        else sw.classList.remove('cash');
    } else {
        isCash = sw.classList.toggle('cash');
    }
    
    document.getElementById('lblCredit').classList.toggle('active-lbl', !isCash);
    document.getElementById('lblCash').classList.toggle('active-lbl', isCash);
    
    document.getElementById('creditFields').style.display = isCash ? 'none' : 'block';
    document.getElementById('cashFields').style.display = isCash ? 'block' : 'none';
    
    const partyInput = document.getElementById('customerSearch');
    if (isCash) {
        partyInput.removeAttribute('required');
    } else {
        partyInput.setAttribute('required', 'required');
    }

    const paySelect = document.getElementById('invoicePaymentType');
    if (isCash && paySelect.value === 'Credit') {
        paySelect.value = 'Cash';
        handlePaymentTypeChange('Cash', true);
    } else if (!isCash && paySelect.value !== 'Credit') {
        paySelect.value = 'Credit';
        handlePaymentTypeChange('Credit', true);
    }
}

function handlePaymentTypeChange(value, fromTopToggle = false) {
    let receivedInput = document.getElementById('receivedAmt');
    let receivedCheck = document.getElementById('receivedCheck');
    
    if (value === 'Credit') {
        receivedCheck.checked = false;
        receivedInput.disabled = true;
        receivedInput.value = '';
        receivedInput.dataset.autoFilled = '0';
        if (!fromTopToggle) toggleCreditCash(false);
    } else {
        receivedCheck.checked = true;
        receivedInput.disabled = false;
        let finalTotal = parseFloat(document.getElementById('finalTotal').value) || 0;
        if (!receivedInput.value || parseFloat(receivedInput.value) === 0) {
            receivedInput.value = finalTotal > 0 ? finalTotal : '';
            receivedInput.dataset.autoFilled = '1';
        }
        if (!fromTopToggle) toggleCreditCash(true);
    }
    calcBalance();
}

function toggleReceivedInput() {
    let receivedInput = document.getElementById('receivedAmt');
    let receivedCheck = document.getElementById('receivedCheck');
    let payTypeSelect = document.getElementById('invoicePaymentType');
    
    if (receivedCheck.checked) {
        receivedInput.disabled = false;
        let finalTotal = parseFloat(document.getElementById('finalTotal').value) || 0;
        receivedInput.value = finalTotal > 0 ? finalTotal : '';
        receivedInput.dataset.autoFilled = '1';
        if (payTypeSelect.value === 'Credit') {
            payTypeSelect.value = 'Cash';
            handlePaymentTypeChange('Cash', true);
        }
    } else {
        receivedInput.disabled = true;
        receivedInput.value = '';
        receivedInput.dataset.autoFilled = '0';
        payTypeSelect.value = 'Credit';
        handlePaymentTypeChange('Credit', true);
    }
    calcBalance();
}

// ══════════════════════════════════════════════
// ITEM ROWS & DYNAMIC DROPDOWN
// ══════════════════════════════════════════════
let rowCounter = 0;
function unitOptions(selected){
    const unitsArr = (typeof UNITS !== 'undefined' && Array.isArray(UNITS)) ? UNITS : [];
    let found = false;
    let opts = unitsArr.map(u => {
        const uName = (u && u.unit_name) ? u.unit_name : (typeof u === 'string' ? u : '');
        const uShort = (u && u.unit_short) ? u.unit_short : uName;
        if (!uName) return '';
        const isSel = (selected && uName.toString().toUpperCase() === selected.toString().toUpperCase());
        if (isSel) found = true;
        return `<option value="${uName}" ${isSel ? 'selected' : ''}>${uName}${uShort && uShort !== uName ? ' (' + uShort + ')' : ''}</option>`;
    }).filter(Boolean).join('');
    
    if (selected && selected !== 'NONE' && selected !== '__add_new__' && !found) {
        opts += `<option value="${selected}" selected>${selected}</option>`;
    }
    
    if (!opts) {
        opts = `<option value="NONE" ${(!selected || selected==='NONE')?'selected':''}>NONE</option>
                <option value="PCS" ${selected==='PCS'?'selected':''}>PCS</option>
                <option value="KG" ${selected==='KG'?'selected':''}>KG</option>
                <option value="BOX" ${selected==='BOX'?'selected':''}>BOX</option>
                <option value="QTR" ${selected==='QTR'?'selected':''}>QTR</option>`;
    }
    
    return opts + `<option value="__add_new__">+ Add New Unit</option>`;
}

function taxOptions(selected){
    const taxArr = (typeof TAX_RATES !== 'undefined' && Array.isArray(TAX_RATES) && TAX_RATES.length > 0)
        ? TAX_RATES
        : ['NONE', 'IGST@0%', 'GST@0%', 'IGST@5%', 'GST@5%', 'IGST@12%', 'GST@12%', 'IGST@18%', 'GST@18%', 'IGST@28%', 'GST@28%'];
    return taxArr.map(t => {
        const val = t.toString();
        const isSel = (selected && val.toUpperCase() === selected.toString().toUpperCase()) ? 'selected' : '';
        return `<option value="${val}" ${isSel}>${val}</option>`;
    }).join('');
}

function addItemRow(){
    try {
        rowCounter++;
        const id = rowCounter;
        const tbody = document.getElementById('itemsTbody');
        if (!tbody) return;

        let defaultUnit = 'NONE';
        const existingRows = tbody.querySelectorAll('tr');
        if (existingRows.length > 0) {
            const lastRow = existingRows[existingRows.length - 1];
            const lastUnit = lastRow.querySelector('.unit-input');
            if (lastUnit && lastUnit.value) {
                defaultUnit = lastUnit.value;
            }
        }

        const tr = document.createElement('tr');
        tr.id = 'row-' + id;
        tr.dataset.hsn = '851712'; 
        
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
            <td><select class="unit-input" name="unit[]" onchange="handleUnitChange(this,${id})">${unitOptions(defaultUnit)}</select></td>
            <td>
                <div style="display:flex; flex-direction:column; gap:4px; min-width: 95px;">
                    <input type="number" step="0.01" class="price-input" name="price_per_unit[]" value="0" oninput="calcRow(${id})" style="width:100%;">
                    <select class="price-tax-select" name="price_tax_type[]" onchange="calcRow(${id})" style="width:100%; font-size:10.5px; padding:4px;">
                        <option value="Without Tax">Without Tax</option>
                        <option value="With Tax">With Tax</option>
                    </select>
                </div>
            </td>
            <td><input type="number" step="0.01" class="disc-pct-input" name="discount_percent[]" placeholder="%" value="0" oninput="calcRow(${id})"></td>
            <td><select class="tax-input" name="tax_rate[]" onchange="calcRow(${id})">${taxOptions()}</select></td>
            <td class="row-amount" id="amt-${id}">0.00</td>
            <td style="text-align:center;"><button type="button" class="del-row-btn" onclick="removeRow(${id})">✕</button></td>
        `;
        tbody.appendChild(tr);
        calcRow(id);
    } catch(err) {
        console.error('Error in addItemRow:', err);
    }
}

const WG_PRESETS = [
    { years: 0.5, label: '6 mo' },
    { years: 1, label: '1 yr' },
    { years: 2, label: '2 yr' },
    { years: 3, label: '3 yr' },
    { years: 5, label: '5 yr' },
];

function wgFormatDuration(years){
    years = parseFloat(years) || 0;
    if (years <= 0) return '';
    const wholeYears = Math.floor(years);
    const remMonths = Math.round((years - wholeYears) * 12);
    if (remMonths === 0) return wholeYears + ' yr';
    if (wholeYears === 0) return remMonths + ' mo';
    return wholeYears + ' yr ' + remMonths + ' mo';
}

function wgClose(){
    document.querySelectorAll('.wg-popover').forEach(p => p.remove());
}

function wgOpen(type, chipEl){
    const alreadyOpenForThis = chipEl.dataset.wgOpen === '1';
    wgClose();
    if (alreadyOpenForThis) { chipEl.dataset.wgOpen = '0'; return; }
    document.querySelectorAll('.wg-chip').forEach(c => c.dataset.wgOpen = '0');
    chipEl.dataset.wgOpen = '1';

    const hiddenInput = document.getElementById(type === 'warranty' ? 'warrantyYearsInput' : 'guaranteeYearsInput');
    const currentYears = parseFloat(hiddenInput ? hiddenInput.value : '0') || 0;
    const label = type === 'warranty' ? 'Warranty period' : 'Guarantee period';

    const startUnit = (currentYears > 0 && currentYears < 1) ? 'months' : 'years';
    const startAmount = startUnit === 'months' ? Math.round(currentYears * 12) : currentYears;

    const pop = document.createElement('div');
    pop.className = 'wg-popover open';
    pop.innerHTML = `
        <p class="wg-popover-label">${label}</p>
        <div class="wg-preset-row">
            ${WG_PRESETS.map(p => `<button type="button" class="wg-preset-btn" data-years="${p.years}">${p.label}</button>`).join('')}
        </div>
        <p class="wg-popover-or">or enter a custom duration</p>
        <div class="wg-custom-row">
            <input type="number" class="wg-custom-amount" min="0" step="0.5" value="${startAmount || ''}" placeholder="e.g. 6">
            <select class="wg-custom-unit">
                <option value="months" ${startUnit === 'months' ? 'selected' : ''}>Months</option>
                <option value="years" ${startUnit === 'years' ? 'selected' : ''}>Years</option>
            </select>
        </div>
        <div class="wg-popover-actions">
            <button type="button" class="wg-popover-clear">Clear</button>
            <button type="button" class="wg-popover-apply">Apply</button>
        </div>
    `;
    chipEl.parentElement.style.position = 'relative';
    chipEl.parentElement.appendChild(pop);

    const popRect = pop.getBoundingClientRect();
    const spaceBelow = window.innerHeight - popRect.top;
    const popHeight = popRect.height;
    if (spaceBelow < popHeight + 16) {
        pop.style.top = 'auto';
        pop.style.bottom = '100%';
        pop.style.marginTop = '0';
        pop.style.marginBottom = '6px';
    }

    function applyYears(years){
        years = Math.max(0, parseFloat(years) || 0);
        if (hiddenInput) hiddenInput.value = years;

        const icon = type === 'warranty' ? '🛡' : '📜';
        const baseLabel = type === 'warranty' ? 'Warranty' : 'Guarantee';
        const durationLabel = wgFormatDuration(years);
        chipEl.innerHTML = durationLabel
            ? `<i class="ti-icon">${icon}</i> ${baseLabel} · ${durationLabel}`
            : `<i class="ti-icon">${icon}</i> ${baseLabel}`;
        chipEl.classList.toggle('wg-chip-set', years > 0);
        wgClose();
    }

    pop.querySelectorAll('.wg-preset-btn').forEach(function(btn){
        btn.onclick = function(){ applyYears(btn.dataset.years); };
    });

    pop.querySelector('.wg-popover-apply').onclick = function(){
        const amount = parseFloat(pop.querySelector('.wg-custom-amount').value) || 0;
        const unit = pop.querySelector('.wg-custom-unit').value;
        const years = unit === 'months' ? (amount / 12) : amount;
        applyYears(years);
    };
    pop.querySelector('.wg-popover-clear').onclick = function(){ applyYears(0); };
}

function wgRestore(type, years){
    years = parseFloat(years) || 0;
    const hiddenInput = document.getElementById(type === 'warranty' ? 'warrantyYearsInput' : 'guaranteeYearsInput');
    const chipEl = document.getElementById(type === 'warranty' ? 'wgWarrantyChip' : 'wgGuaranteeChip');
    if (!hiddenInput || !chipEl) return;
    hiddenInput.value = years;
    if (years <= 0) return;

    const icon = type === 'warranty' ? '🛡' : '📜';
    const baseLabel = type === 'warranty' ? 'Warranty' : 'Guarantee';
    chipEl.innerHTML = `<i class="ti-icon">${icon}</i> ${baseLabel} · ${wgFormatDuration(years)}`;
    chipEl.classList.add('wg-chip-set');
}

document.addEventListener('click', function(e){
    if (!e.target.closest('.wg-chip') && !e.target.closest('.wg-popover')) {
        wgClose();
        document.querySelectorAll('.wg-chip').forEach(c => c.dataset.wgOpen = '0');
    }
});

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
    try {
        const dd = document.getElementById('itemDd-' + id);
        if (!inputEl || !dd) return;
        
        q = (q || '').toLowerCase();
        const itemsArr = (typeof ITEMS !== 'undefined' && Array.isArray(ITEMS)) ? ITEMS : [];
        const filtered = itemsArr.filter(it => it && it.item_name && it.item_name.toString().toLowerCase().includes(q));
        
        let html = `<div class="item-dd-header" onclick="quickAddItemPrompt(${id}, '${q.replace(/'/g, "\\'")}')">➕ Add New Item</div>`;
        
        html += `<div class="item-dd-rows" style="max-height:200px;">`;
        html += filtered.map(it =>
            `<div class="item-dd-row" onmousedown='selectItem(event, ${id}, ${JSON.stringify(it).replace(/'/g, "&#39;")})' onclick='selectItem(event, ${id}, ${JSON.stringify(it).replace(/'/g, "&#39;")})'>
                <span style="font-weight:600;">${it.item_name}</span><span style="color:#8792a2">₹${parseFloat(it.sale_price||0).toFixed(2)}</span>
            </div>`
        ).join('');
        
        if (filtered.length === 0) {
            html += `<div style="padding:14px;color:#8792a2;font-size:12px;text-align:center;">No items found</div>`;
        }
        html += `</div>`;
        
        dd.innerHTML = html;
        alignDropdown(inputEl, 'itemDd-' + id);
    } catch(err) {
        console.error('Error in filterItems:', err);
    }
}

function selectItem(e, id, it){
    if (e) {
        e.preventDefault();
        e.stopPropagation();
    }
    try {
        const tr = document.getElementById('row-' + id);
        if (!tr) return;
        if (tr.querySelector('.item-name-input')) tr.querySelector('.item-name-input').value = it.item_name || '';
        if (tr.querySelector('.item-id-input')) tr.querySelector('.item-id-input').value = it.id || '';
        if (tr.querySelector('.item-name-hidden')) tr.querySelector('.item-name-hidden').value = it.item_name || '';
        if (tr.querySelector('.price-input')) tr.querySelector('.price-input').value = it.sale_price || 0;
        
        let selHsn = (it.hsn_code && it.hsn_code.trim() !== '') ? it.hsn_code.trim() : '851712';
        if (selHsn.length < 6) selHsn = selHsn.padEnd(6, '0'); 
        tr.dataset.hsn = selHsn;
        
        const unitSelect = tr.querySelector('.unit-input');
        if (unitSelect && it.unit) {
            let targetUnit = it.unit.toString().trim().toUpperCase();
            let foundUnit = Array.from(unitSelect.options).find(o => o.value.toUpperCase() === targetUnit || o.text.toUpperCase().includes(targetUnit));
            if (foundUnit) {
                unitSelect.value = foundUnit.value;
            } else if (targetUnit && targetUnit !== 'NONE') {
                let opt = document.createElement('option');
                opt.value = targetUnit;
                opt.textContent = targetUnit;
                unitSelect.appendChild(opt);
                unitSelect.value = targetUnit;
            }
        }
        
        calcRow(id);
        hideAllDropdowns();
        const qtyInp = tr.querySelector('.qty-input');
        if (qtyInp) focusAndSelect(qtyInp);
    } catch(err) {
        console.error('Error in selectItem:', err);
    }
}

document.addEventListener('click', function(e){
    if (!e.target.closest('.customer-box') && !e.target.closest('.party-dropdown')) {
        hideDropdown(document.getElementById('partyDropdown'));
    }
    if (!e.target.closest('.item-name-input') && !e.target.closest('.item-dropdown')) {
        document.querySelectorAll('.item-dropdown').forEach(hideDropdown);
    }
});

document.addEventListener('scroll', function(e){
    if (e.target.classList && e.target.classList.contains('table-responsive-wrapper')) {
        document.querySelectorAll('.item-dropdown').forEach(hideDropdown);
    }
}, true);

function removeRow(id){ 
    try {
        const row = document.getElementById('row-' + id);
        if (row) row.remove(); 
        
        // Renumber table row index numbers
        const rows = document.querySelectorAll('#itemsTbody tr');
        rows.forEach((r, idx) => {
            const firstTd = r.querySelector('td:first-child');
            if (firstTd) firstTd.textContent = idx + 1;
        });

        // Ensure at least 1 row exists
        if (rows.length === 0) {
            addItemRow();
        } else {
            calcTotals();
        }
    } catch(err) {
        console.error('Error removing row:', err);
    }
}

function calcRow(id){
    try {
        const tr = document.getElementById('row-' + id);
        if(!tr) return;
        
        const nameInp = tr.querySelector('.item-name-input');
        const nameHid = tr.querySelector('.item-name-hidden');
        if (nameInp && nameHid) nameHid.value = nameInp.value;
        
        const qty = parseFloat(tr.querySelector('.qty-input')?.value) || 0;
        const price = parseFloat(tr.querySelector('.price-input')?.value) || 0;
        const priceTaxType = tr.querySelector('.price-tax-select')?.value || 'Without Tax';
        const discPct = parseFloat(tr.querySelector('.disc-pct-input')?.value) || 0;
        const taxRateStr = tr.querySelector('.tax-input')?.value || 'NONE';

        let taxPct = 0; 
        const match = taxRateStr.match(/([\d.]+)%/);
        if (match) taxPct = parseFloat(match[1]) || 0;

        const gross = qty * price;
        const discAmt = gross * (discPct / 100);
        const afterDisc = gross - discAmt;

        let taxAmt = 0, rowTotal = 0;
        if (priceTaxType === 'With Tax') {
            const baseAmount = afterDisc / (1 + (taxPct / 100));
            taxAmt = afterDisc - baseAmount;
            rowTotal = afterDisc;
        } else {
            taxAmt = afterDisc * (taxPct / 100);
            rowTotal = afterDisc + taxAmt;
        }

        const amtEl = tr.querySelector('#amt-' + id);
        if (amtEl) amtEl.textContent = rowTotal.toFixed(2);
        
        tr.dataset.grossAmt = gross.toFixed(2);
        tr.dataset.discAmt = discAmt.toFixed(2);
        tr.dataset.taxAmt = taxAmt.toFixed(2);
        tr.dataset.rowTotal = rowTotal.toFixed(2);
        
        calcTotals();
    } catch(err) {
        console.error('Error in calcRow:', err);
    }
}

function calcTotals(){
    try {
        let totalQty=0, totalDisc=0, totalTax=0, totalAmt=0, totalAssessable=0;
        let totalIgst=0, totalCgst=0, totalSgst=0; 
        
        document.querySelectorAll('#itemsTbody tr').forEach(tr => {
            totalQty += parseFloat(tr.querySelector('.qty-input')?.value) || 0;
            totalDisc += parseFloat(tr.dataset.discAmt) || 0;
            
            let tAmt = parseFloat(tr.dataset.taxAmt) || 0;
            totalTax += tAmt;
            
            let taxType = tr.querySelector('.tax-input')?.value || '';
            if (tAmt > 0) {
                if (taxType.includes('IGST')) {
                    totalIgst += tAmt;
                } else {
                    totalCgst += tAmt / 2;
                    totalSgst += tAmt / 2;
                }
            }
            
            totalAmt += parseFloat(tr.dataset.rowTotal) || 0;
            let gross = parseFloat(tr.dataset.grossAmt) || 0;
            let disc = parseFloat(tr.dataset.discAmt) || 0;
            totalAssessable += (gross - disc);
        });

        const totalQtyEl = document.getElementById('totalQty');
        if (totalQtyEl) totalQtyEl.innerHTML = `<span>${totalQty}</span>`;
        
        const totalDiscEl = document.getElementById('totalDiscount');
        if (totalDiscEl) totalDiscEl.innerHTML = `<span>₹${totalDisc.toFixed(2)}</span>`;
        
        const totalTaxEl = document.getElementById('totalTax');
        if (totalTaxEl) totalTaxEl.innerHTML = `<span>₹${totalTax.toFixed(2)}</span>`;
        
        const totalAmtEl = document.getElementById('totalAmount');
        if (totalAmtEl) totalAmtEl.innerHTML = `<span>₹${totalAmt.toFixed(2)}</span>`;

        let roundOff = 0, finalTotal = totalAmt;
        const roundChk = document.getElementById('roundOffCheck');
        if (roundChk && roundChk.checked){ 
            finalTotal = Math.round(totalAmt); 
            roundOff = finalTotal - totalAmt; 
        }
        
        const roundOffAmt = document.getElementById('roundOffAmt');
        if (roundOffAmt) roundOffAmt.value = roundOff.toFixed(2);
        
        const finalTotalEl = document.getElementById('finalTotal');
        if (finalTotalEl) finalTotalEl.value = finalTotal.toFixed(2);
        
        const hiddenSubtotal = document.getElementById('hiddenSubtotal');
        if (hiddenSubtotal) hiddenSubtotal.value = totalAssessable.toFixed(2);
        
        const hiddenDiscountTotal = document.getElementById('hiddenDiscountTotal');
        if (hiddenDiscountTotal) hiddenDiscountTotal.value = totalDisc.toFixed(2);
        
        const hiddenTaxTotal = document.getElementById('hiddenTaxTotal');
        if (hiddenTaxTotal) hiddenTaxTotal.value = totalTax.toFixed(2);
        
        const hiddenRoundOff = document.getElementById('hiddenRoundOff');
        if (hiddenRoundOff) hiddenRoundOff.value = roundOff.toFixed(2);
        
        const hiddenFinalTotal = document.getElementById('hiddenFinalTotal');
        if (hiddenFinalTotal) hiddenFinalTotal.value = finalTotal.toFixed(2);
        
        const hiddenTotalAmount = document.getElementById('hiddenTotalAmount');
        if (hiddenTotalAmount) hiddenTotalAmount.value = finalTotal.toFixed(2);
        
        const cgstAmt = document.getElementById('cgstAmt');
        if (cgstAmt) cgstAmt.value = '+ ₹' + totalCgst.toFixed(2);
        
        const sgstAmt = document.getElementById('sgstAmt');
        if (sgstAmt) sgstAmt.value = '+ ₹' + totalSgst.toFixed(2);
        
        const igstAmt = document.getElementById('igstAmt');
        if (igstAmt) igstAmt.value = '+ ₹' + totalIgst.toFixed(2);

        const cgstRow = document.getElementById('cgstRow');
        if (cgstRow) cgstRow.style.display = totalCgst > 0 ? 'flex' : 'none';
        
        const sgstRow = document.getElementById('sgstRow');
        if (sgstRow) sgstRow.style.display = totalSgst > 0 ? 'flex' : 'none';
        
        const igstRow = document.getElementById('igstRow');
        if (igstRow) igstRow.style.display = totalIgst > 0 ? 'flex' : 'none';
        
        calcBalance();
    } catch(err) {
        console.error('Error in calcTotals:', err);
    }
}

function calcBalance() {
    let finalTotal = parseFloat(document.getElementById('finalTotal').value) || 0;
    let receivedInput = document.getElementById('receivedAmt');
    let receivedCheck = document.getElementById('receivedCheck');
    
    let received = 0;
    if (receivedCheck.checked) {
        received = parseFloat(receivedInput.value) || 0;
    } else {
        received = 0;
    }
    
    let balance = finalTotal - received;
    document.getElementById('balanceDisplay').textContent = '₹' + balance.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

// ══════════════════════════════════════════════
// 🚀 QUICK ADD ITEM MODAL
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
    btn.style.color = 'var(--blue, #2563eb)';
    btn.style.borderBottomColor = 'var(--blue, #2563eb)';
    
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

function saveQuickItem(){
    const name = document.getElementById('qaiName').value.trim();
    if(!name) { alert('Name is required'); return; }
    
    const fd = new FormData(document.getElementById('quickAddItemForm'));
    
    fetch('add_item.php', { method:'POST', body: fd })
    .then(r => r.text())
    .then(rawText => {
        let data;
        try {
            data = JSON.parse(rawText);
        } catch (parseErr) {
            console.error('add_item.php returned non-JSON response:', rawText);
            alert('Could not save item. Server response:\n\n' + rawText.substring(0, 500));
            return;
        }
        if (!data.success) {
            alert(data.error || 'Could not save item.');
            return;
        }
        const saved = data.item || {};
        let savedHsn = (saved.hsn_code && saved.hsn_code.trim() !== '') ? saved.hsn_code.trim() : '851712';
        if (savedHsn.length < 6) savedHsn = savedHsn.padEnd(6, '0');
        const newItem = { id: saved.id || '', item_name: saved.item_name || name, sale_price: saved.sale_price || fd.get('sale_price') || 0, unit: saved.unit || fd.get('unit') || 'PCS', hsn_code: savedHsn };
        ITEMS.push(newItem);
        if (_quickAddItemRowId) selectItem(null, _quickAddItemRowId, newItem);
        closeQuickAddItem();
    })
    .catch((networkErr) => {
        console.error('Network error saving item:', networkErr);
        alert('Could not save item — network error. Please check your connection and try again.');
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
// 🚀 E-INVOICE & E-WAY BILL GENERATION LOGIC
// ══════════════════════════════════════════════
function openGovModal() {
    const pGstin = document.getElementById('partyGstinHidden').value;
    if(pGstin) document.getElementById('govBuyerGstin').value = pGstin;
    
    document.getElementById('govApiErrorAlert').style.display = 'none';
    document.getElementById('govIntegrationModal').classList.add('open');
}

function closeGovModal() {
    document.getElementById('govIntegrationModal').classList.remove('open');
}

async function generateLiveDocuments() {
    const btn = document.getElementById('btnExecuteGovApi');
    const errBox = document.getElementById('govApiErrorAlert');
    errBox.style.display = 'none';
    btn.textContent = 'Transmitting Data...';
    btn.disabled = true;

    try {
        const invNoField = document.getElementById('invoiceNumber') || document.querySelector("input[name='invoice_number']");
        const invNo = invNoField ? invNoField.value.trim() : "123";
        
        const invDtField = document.getElementById('invoiceDate') || document.querySelector("input[name='invoice_date']");
        const invDtRaw = invDtField ? invDtField.value : new Date().toISOString().split('T')[0];

        const dtParts = invDtRaw.split('-');
        const invDtFormatted = `${dtParts[2]}/${dtParts[1]}/${dtParts[0]}`; 
        
        const bGstin = document.getElementById('govBuyerGstin').value.toUpperCase().trim();
        const bPin = document.getElementById('govBuyerPin').value.trim();
        const bCity = document.getElementById('govBuyerCity').value.trim();
        const bName = document.getElementById('customerSearch').value || "Cash Customer";
        const bAddr = document.getElementById('partyAddressHidden').value || "Main Address";
        
        if (!bGstin || !bPin) throw new Error("Buyer GSTIN and Pincode are strictly required for API connection.");
        const pos = bGstin.substring(0, 2);

        const tDist = document.getElementById('govTransDistance').value;
        const tVehNo = document.getElementById('govVehNo').value.toUpperCase().trim().replace(/[\s-]/g, '');
        
        let itemList = [];
        let index = 1;
        document.querySelectorAll('#itemsTbody tr').forEach(tr => {
            const qty = parseFloat(tr.querySelector('.qty-input').value) || 0;
            if(qty <= 0) return;

            const name = tr.querySelector('.item-name-input').value || "Item";
            const price = parseFloat(tr.querySelector('.price-input').value) || 0;
            const grossAmt = parseFloat(tr.dataset.grossAmt) || (qty * price);
            const discAmt = parseFloat(tr.dataset.discAmt) || 0;
            const assAmt = grossAmt - discAmt; 
            
            const taxStr = tr.querySelector('.tax-input').value || "";
            let taxPct = parseFloat((taxStr.match(/[\d.]+/) || [0])[0]);
            let isIgst = taxStr.includes("IGST");
            
            const taxVal = parseFloat(tr.dataset.taxAmt) || 0;

            let itemHsn = tr.dataset.hsn || "851712";
            if (itemHsn.length < 6) {
                itemHsn = itemHsn.padEnd(6, "0");
            }
            if (tDist && itemHsn.startsWith("99")) {
                itemHsn = "851712";
            }

            itemList.push({
                "SlNo": index.toString(),
                "PrdDesc": name,
                "IsServc": itemHsn.startsWith("99") ? "Y" : "N",
                "HsnCd": itemHsn, 
                "Qty": qty,
                "Unit": "OTH",
                "UnitPrice": price,
                "TotAmt": grossAmt,
                "AssAmt": assAmt,
                "GstRt": taxPct,
                "IgstAmt": isIgst ? taxVal : 0,
                "CgstAmt": !isIgst ? (taxVal / 2) : 0,
                "SgstAmt": !isIgst ? (taxVal / 2) : 0,
                "TotItemVal": parseFloat(tr.dataset.rowTotal) || 0
            });
            index++;
        });

        if(itemList.length === 0) throw new Error("Please add at least one valid item to the invoice before generating.");

        const nicData = {
            "Version": "1.1",
            "TranDtls": { "TaxSch": "GST", "SupTyp": "B2B" },
            "DocDtls": { 
                "Typ": "INV", 
                "No": invNo, 
                "Dt": invDtFormatted 
            },
            "SellerDtls": {
                "Gstin": "24CELPG1481E1ZR", 
                "LglNm": "SUCCESS WORKS",
                "Addr1": "Main Road",
                "Loc": "Surat",
                "Pin": 395003,
                "Stcd": "24"
            },
            "BuyerDtls": {
                "Gstin": bGstin,
                "LglNm": bName,
                "Pos": pos,
                "Addr1": bAddr,
                "Loc": bCity,
                "Pin": parseInt(bPin),
                "Stcd": pos
            },
            "ItemList": itemList,
            "ValDtls": {
                "AssVal": parseFloat(document.getElementById('hiddenSubtotal').value) || 0,
                "IgstVal": parseFloat(document.getElementById('igstAmt').value.replace(/[^\d.]/g, '')) || 0,
                "CgstVal": parseFloat(document.getElementById('cgstAmt').value.replace(/[^\d.]/g, '')) || 0,
                "SgstVal": parseFloat(document.getElementById('sgstAmt').value.replace(/[^\d.]/g, '')) || 0,
                "TotInvVal": parseFloat(document.getElementById('hiddenFinalTotal').value) || 0
            }
        };

        if (tDist) {
            nicData["EwbDtls"] = {
                "Distance": parseInt(tDist),
                "TransName": document.getElementById('govTransName').value || "Logistics Partner",
                "TransId": document.getElementById('govTransId').value.toUpperCase().trim() || "",
                "VehNo": tVehNo,
                "VehType": "R",
                "TransMode": "1"
            };
        }

        const finalPayload = {
            "transaction": nicData
        };

        const response = await fetch('generate_einvoice.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(finalPayload)
        });

        const resultText = await response.text();
        let resultData;
        try {
            resultData = JSON.parse(resultText);
        } catch(e) {
            throw new Error("Invalid response from server. Check network tab.");
        }

        if (response.ok && resultData[0] && resultData[0].govt_response && resultData[0].govt_response.Success === "Y") {
            const govtData = resultData[0].govt_response;
            
            document.getElementById('einvoiceIrn').value = govtData.Irn || '';
            document.getElementById('ewayBillNo').value = govtData.EwbNo || '';
            if(document.getElementById('signedQrCode')) document.getElementById('signedQrCode').value = govtData.SignedQRCode || '';
            if(document.getElementById('ackNo')) document.getElementById('ackNo').value = govtData.AckNo || '';
            if(document.getElementById('ackDate')) document.getElementById('ackDate').value = govtData.AckDt || '';

            closeGovModal();
            
            alert(`✅ E-Invoice Successfully Generated!\n\nIRN: ${govtData.Irn || 'N/A'}\n\nThe system will now auto-save and open your E-Invoice Print format.`);

            const form = document.getElementById('saleForm');
            const actInput = document.createElement('input'); 
            actInput.type = 'hidden'; 
            actInput.name = 'action'; 
            actInput.value = 'print';
            form.appendChild(actInput);
            form.submit();

        } else if (resultData[0] && resultData[0].govt_response && resultData[0].govt_response.Success === "PENDING") {
            const govtData = resultData[0].govt_response;
            closeGovModal();
            document.getElementById('btnGovDocuments').textContent = '⏳ Submitted — pending government confirmation';
            document.getElementById('btnGovDocuments').style.background = "#fffbeb";
            document.getElementById('btnGovDocuments').style.borderColor = "#f59e0b";
            document.getElementById('btnGovDocuments').style.color = "#b45309";
        } else {
            let errMsg = resultData[0]?.govt_response?.ErrorDetails?.[0]?.ErrorMessage || JSON.stringify(resultData);
            throw new Error(errMsg);
        }

    } catch (err) {
        errBox.textContent = `API Error: ${err.message}`;
        errBox.style.display = 'block';
    } finally {
        btn.textContent = 'Confirm & Generate (API)';
        btn.disabled = false;
    }
}

function submitForPrint(){
    const form = document.getElementById('saleForm');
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

// ══════════════════════════════════════════════
// EDIT / PREFILL DATA INJECTION
// ══════════════════════════════════════════════
const EXISTING_ITEMS = <?php echo json_encode($existingItems); ?>;

function loadPrefilledItems() {
    const tbody = document.getElementById('itemsTbody');
    if (!tbody) return;
    tbody.innerHTML = ''; // Clear default rows
    rowCounter = 0;

    if (typeof EXISTING_ITEMS !== 'undefined' && Array.isArray(EXISTING_ITEMS) && EXISTING_ITEMS.length > 0) {
        EXISTING_ITEMS.forEach(function(existingItem){
            addItemRow();
            const lastRow = document.querySelector('#itemsTbody tr:last-child');
            if (!lastRow) return;

            const rowId = parseInt(lastRow.id.replace('row-', ''));
            const nameInput = lastRow.querySelector('.item-name-input');
            const nameHidden = lastRow.querySelector('.item-name-hidden');
            const idInput = lastRow.querySelector('.item-id-input');
            const qtyInput = lastRow.querySelector('.qty-input');
            const unitSelect = lastRow.querySelector('.unit-input');
            const priceInput = lastRow.querySelector('.price-input');
            const priceTaxSelect = lastRow.querySelector('.price-tax-select');
            const discPctInput = lastRow.querySelector('.disc-pct-input');
            const taxSelect = lastRow.querySelector('.tax-input');

            if (nameInput) nameInput.value = existingItem.item_name || '';
            if (nameHidden) nameHidden.value = existingItem.item_name || '';
            if (idInput) idInput.value = existingItem.item_id || '';
            if (qtyInput) qtyInput.value = existingItem.qty || 1;
            if (priceInput) priceInput.value = existingItem.price_per_unit || 0;
            if (priceTaxSelect) priceTaxSelect.value = existingItem.price_tax_type || 'Without Tax';
            if (discPctInput) discPctInput.value = existingItem.discount_percent || 0;

            if (unitSelect && existingItem.unit) {
                let targetUnit = existingItem.unit.toString().trim().toUpperCase();
                let foundUnit = Array.from(unitSelect.options).find(o => o.value.toUpperCase() === targetUnit || o.text.toUpperCase().includes(targetUnit));
                if (foundUnit) {
                    unitSelect.value = foundUnit.value;
                } else if (targetUnit && targetUnit !== 'NONE') {
                    let opt = document.createElement('option');
                    opt.value = targetUnit;
                    opt.textContent = targetUnit;
                    unitSelect.appendChild(opt);
                    unitSelect.value = targetUnit;
                }
            }

            if (taxSelect && existingItem.tax_rate) {
                let savedTax = existingItem.tax_rate.toString().trim();
                let foundTax = Array.from(taxSelect.options).find(o => o.value === savedTax || o.value.toLowerCase() === savedTax.toLowerCase());
                if (foundTax) {
                    taxSelect.value = foundTax.value;
                } else if (savedTax !== 'NONE') {
                    let numMatch = savedTax.match(/[\d.]+/);
                    if (numMatch) {
                        let num = parseFloat(numMatch[0]);
                        let isIgst = savedTax.toUpperCase().includes('IGST');
                        let searchStr = isIgst ? ('IGST@' + num) : ('GST@' + num);
                        let fallback = Array.from(taxSelect.options).find(o => o.value.includes(searchStr) || parseFloat(o.value.match(/[\d.]+/)?.[0]) === num);
                        if (fallback) taxSelect.value = fallback.value;
                    }
                }
            }

            calcRow(rowId);
        });
    }
    
    if (tbody.querySelectorAll('tr').length === 0) {
        addItemRow();
    }
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', loadPrefilledItems);
} else {
    loadPrefilledItems();
}

<?php if ($prefillMode): ?>
if (document.getElementById('customerSearch')) {
    document.getElementById('customerSearch').value = <?php echo json_encode($existingSale['party_name'] ?? ''); ?>;
}
if (document.getElementById('partyNameInput')) {
    document.getElementById('partyNameInput').value = <?php echo json_encode($existingSale['party_name'] ?? ''); ?>;
}
if (document.getElementById('partyIdInput')) {
    document.getElementById('partyIdInput').value = <?php echo json_encode($existingSale['party_id'] ?? ''); ?>;
}
if (document.getElementById('phoneNo')) {
    document.getElementById('phoneNo').value = <?php echo json_encode($existingSale['phone_no'] ?? ''); ?>;
}
if (document.getElementById('partyPhoneInput')) {
    document.getElementById('partyPhoneInput').value = <?php echo json_encode($existingSale['phone_no'] ?? ''); ?>;
}
<?php if (strtolower($existingSale['payment_type'] ?? '') === 'cash'): ?>
document.getElementById('billingName').value = <?php echo json_encode($existingSale['billing_name'] ?? ''); ?>;
document.getElementById('billingAddress').value = <?php echo json_encode($existingSale['billing_address'] ?? ''); ?>;
<?php endif; ?>
<?php if (!empty($existingSale['description'])): ?>
document.getElementById('descToggle').checked = true;
document.getElementById('descArea').style.display = 'block';
document.getElementById('descArea').value = <?php echo json_encode($existingSale['description']); ?>;
<?php endif; ?>
<?php if (!empty($existingSale['terms_conditions'])): ?>
document.getElementById('termsHidden').value = <?php echo json_encode($existingSale['terms_conditions']); ?>;
document.getElementById('termsPreview').textContent = <?php echo json_encode($existingSale['terms_conditions']); ?>;
<?php endif; ?>
<?php if (!empty($existingSale['warranty_years']) && (float)$existingSale['warranty_years'] > 0): ?>
wgRestore('warranty', <?php echo json_encode((float)$existingSale['warranty_years']); ?>);
<?php endif; ?>
<?php if (!empty($existingSale['guarantee_years']) && (float)$existingSale['guarantee_years'] > 0): ?>
wgRestore('guarantee', <?php echo json_encode((float)$existingSale['guarantee_years']); ?>);
<?php endif; ?>
<?php endif; ?>

<?php if (isset($_GET['saved']) && $_GET['saved'] == '1' && $editMode && $existingSale): ?>
(function(){
    const waSaleId = <?php echo json_encode((string)$existingSale['id']); ?>;
    const waPhone = <?php echo json_encode($existingSale['phone_no'] ?? ''); ?>;
    const waInvoiceNo = <?php echo json_encode($existingSale['invoice_number'] ?? ''); ?>;
    const waAmount = <?php echo json_encode((float)($existingSale['total_amount'] ?? 0)); ?>;
    const waPartyId = <?php echo json_encode($existingSale['party_id'] ?? ''); ?>;
    const waPartyName = <?php echo json_encode($existingSale['party_name'] ?? $existingSale['billing_name'] ?? ''); ?>;
    const waToken = <?php echo json_encode(md5($existingSale['id'] . $company_id . 'SuccessWorks2026')); ?>;

    const params = new URLSearchParams(window.location.search);
    params.delete('saved');
    const newQuery = params.toString();
    window.history.replaceState({}, '', window.location.pathname + (newQuery ? '?' + newQuery : ''));

    const banner = document.createElement('div');
    banner.id = 'saveSuccessBanner';
    banner.style.cssText = 'position:fixed;bottom:20px;left:50%;transform:translateX(-50%);background:#1fa971;color:#fff;padding:14px 20px;border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.2);z-index:9999;display:flex;align-items:center;gap:14px;font-size:13.5px;font-weight:600;';
    banner.innerHTML = `<span>✅ Invoice saved!</span>
        <button id="sendWaBtn" style="background:#fff;color:#1fa971;border:none;padding:8px 16px;border-radius:8px;font-weight:700;cursor:pointer;">📤 Send on WhatsApp</button>
        <button id="dismissWaBtn" style="background:transparent;border:none;color:#fff;font-size:18px;cursor:pointer;">&times;</button>`;
    document.body.appendChild(banner);

    var autoRedirectTimer = setTimeout(function () {
        window.location.href = 'sales_list.php';
    }, 3000);

    document.getElementById('dismissWaBtn').onclick = () => { clearTimeout(autoRedirectTimer); banner.remove(); };

    document.getElementById('sendWaBtn').onclick = function(){
        clearTimeout(autoRedirectTimer);
        const btn = this;
        let phone = waPhone;
        if (!phone || phone.trim() === '') {
            phone = prompt("Enter WhatsApp number (10 digits):");
            if (!phone) { autoRedirectTimer = setTimeout(() => window.location.href = 'sales_list.php', 2000); return; }
        }
        phone = phone.replace(/[^0-9]/g, '');
        if (phone.length === 10) phone = '91' + phone;

        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Sending...';
        btn.disabled = true;

        sendInvoiceLinkOnWhatsApp(waSaleId, phone, waInvoiceNo, waAmount, waPartyId, waPartyName, btn, waToken);
    };
})();
<?php endif; ?>

function sendInvoiceLinkOnWhatsApp(saleId, waPhone, invoiceNo, amount, partyId, partyName, btnEl, token){
    var amountStr = 'Rs ' + parseFloat(amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    var fallbackPdfUrl = "https://app.successworks.in/invoice_print.php?id=" + saleId + (token ? "&token=" + token : "");

    function buildMessage(downloadUrl, snapshotUrl) {
        var msg = "Hello,\n\nYour invoice #" + invoiceNo + " for " + amountStr + " has been generated.\n\n";
        if (snapshotUrl && snapshotUrl.trim() !== '') { 
            msg += "📷 Quick View Image:\n" + snapshotUrl + "\n\n"; 
        } 
        var finalLink = downloadUrl ? downloadUrl : fallbackPdfUrl;
        msg += "📄 Download PDF Invoice:\n" + finalLink + "\n\n"; 
        msg += "Thank you for your business!\n\n---\n🚀 *Make your business easy with SuccessWorks!*\nSoftware developed by SuccessWorks.\n🌐 https://app.successworks.in";
        return msg;
    }

    function logSend() {
        try {
            const fd = new FormData();
            fd.append('party_id', partyId || '');
            fd.append('party_name', partyName || '');
            fd.append('phone_number', waPhone || '');
            fd.append('message_type', 'invoice');
            fd.append('sale_id', saleId || '');
            fd.append('invoice_number', invoiceNo || '');
            fd.append('amount', amount || 0);
            if (navigator.sendBeacon) { navigator.sendBeacon('log_whatsapp_send.php', fd); } 
            else { fetch('log_whatsapp_send.php', { method: 'POST', body: fd, keepalive: true }); }
        } catch (e) { }
    }

    var settled = false;
    var safetyTimer = setTimeout(function () {
        if (settled) return;
        settled = true;
        finish(buildMessage(fallbackPdfUrl, '')); 
    }, 8000);

    function finish(msg) {
        if (isMobileDevice()) {
            let origBanner = document.getElementById('saveSuccessBanner');
            if (origBanner) {
                origBanner.innerHTML = '<span>✅ Opened in WhatsApp! Redirecting...</span>';
            }
            window.open('https://api.whatsapp.com/send?phone=' + waPhone + '&text=' + encodeURIComponent(msg), '_blank');
            logSend();
            setTimeout(function () { window.location.href = 'sales_list.php'; }, 1500);
            return;
        }

        // 🚀 DESKTOP SILENT SEND - BACKGROUND API WITH QR INTERCEPTION
        fetch('queue_whatsapp.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `phone=${encodeURIComponent(waPhone)}&message=${encodeURIComponent(msg)}`
        })
        .then(r => r.text())
        .then(result => {
            if (result.trim() === 'Success') {
                logSend();
                let origBanner = document.getElementById('saveSuccessBanner');
                if (origBanner) {
                    origBanner.innerHTML = '<span>✅ Sent successfully! Redirecting...</span>';
                }
                setTimeout(function () { window.location.href = 'sales_list.php'; }, 1500);
            } else {
                if (btnEl) { btnEl.innerHTML = '📤 Send on WhatsApp'; btnEl.disabled = false; }
                
                // 🚀 INTERCEPT NOT CONNECTED ERROR
                if (result.includes("WhatsApp is not connected")) {
                    triggerWhatsAppConnectQR();
                } else {
                    alert("Failed to send. Error: " + result);
                }
            }
        })
        .catch(err => {
            alert('Network error while sending message.');
            if (btnEl) { btnEl.innerHTML = '📤 Send on WhatsApp'; btnEl.disabled = false; }
        });
    }

    if (!saleId) { 
        settled = true;
        clearTimeout(safetyTimer);
        finish(buildMessage(fallbackPdfUrl, '')); 
        return; 
    }

    fetch('build_invoice_share_link.php?id=' + encodeURIComponent(saleId))
        .then(r => r.json())
        .then(data => {
            var downloadUrl = (data && data.ok && data.download_url) ? data.download_url : fallbackPdfUrl;
            generateAndUploadSnapshot(saleId, function(snapshotUrl) {
                if (settled) return; 
                settled = true;
                clearTimeout(safetyTimer);
                finish(buildMessage(downloadUrl, snapshotUrl || ''));
            });
        })
        .catch(function () {
            if (settled) return; 
            settled = true;
            clearTimeout(safetyTimer);
            finish(buildMessage(fallbackPdfUrl, ''));
        });
}

function generateAndUploadSnapshot(saleId, callback, retriesLeft) {
    if (retriesLeft === undefined) retriesLeft = 6;

    if (typeof html2canvas === 'undefined') {
        if (retriesLeft === 6) {
            var backupScript = document.createElement('script');
            backupScript.src = 'https://cdn.jsdelivr.net/npm/html2canvas@1.4.1/dist/html2canvas.min.js';
            document.head.appendChild(backupScript);
        }
        if (retriesLeft > 0) {
            setTimeout(function () { generateAndUploadSnapshot(saleId, callback, retriesLeft - 1); }, 600);
            return;
        }
        callback(null, 'html2canvas load failed');
        return;
    }

    fetch('invoice_print.php?id=' + encodeURIComponent(saleId))
        .then(r => {
            if (!r.ok) throw new Error("HTTP " + r.status);
            return r.text();
        })
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const invBox = doc.querySelector('.inv-box');
            const invStyle = doc.querySelector('style');
            
            if (!invBox) { callback(null, 'No template'); return; }

            const holder = document.createElement('div');
            holder.style.cssText = 'position:fixed;top:-9999px;left:-9999px;width:900px;';
            if (invStyle) {
                var strippedCss = invStyle.textContent.replace(/@media\s*\(max-width:\s*640px\)\s*\{[\s\S]*?\n    \}/g, '');
                strippedCss += '\n.table-wrapper { overflow-x: visible !important; }\ntable.inv-table { min-width: 0 !important; width: 100% !important; }';
                const styleTag = document.createElement('style');
                styleTag.textContent = strippedCss;
                holder.appendChild(styleTag);
            }
            holder.appendChild(invBox);
            document.body.appendChild(holder);

            holder.querySelectorAll('img[src*="quickchart.io"]').forEach(function(img) { img.remove(); });

            html2canvas(invBox, { scale: 1.5, useCORS: true, logging: false, width: 900, windowWidth: 900 }).then(function (canvas) {
                document.body.removeChild(holder);
                var imageData;
                try { imageData = canvas.toDataURL('image/png'); } catch (e) { callback(null, 'error'); return; }

                const formData = new FormData();
                formData.append('sale_id', saleId);
                formData.append('image_data', imageData);

                fetch('save_invoice_snapshot.php', { method: 'POST', body: formData })
                    .then(r => r.json().catch(function(){ return null; }).then(json => ({ status: r.status, json: json })))
                    .then(result => {
                        if (!result.json || !result.json.ok) { callback(null, 'fail'); return; }
                        callback(result.json.url);
                    }).catch(function () { callback(null, 'fail'); });
            }).catch(function () {
                document.body.removeChild(holder);
                callback(null, 'fail');
            });
        }).catch(function () { callback(null, 'fail'); });
}

// ══════════════════════════════════════════════
// 🚀 HSN AUTOCOMPLETE MODULE
// ══════════════════════════════════════════════
(function () {
    const hsnInput = document.getElementById('qaiHsnInput');
    const hsnDropdown = document.getElementById('qaiHsnDropdown');
    if (!hsnInput || !hsnDropdown) return;

    let debounceTimer = null;
    let currentResults = [];

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function renderResults(results) {
        currentResults = results;
        if (!results || results.length === 0) {
            hsnDropdown.innerHTML = '<div class="hsn-dd-empty">No match found. You can type code directly.</div>';
        } else {
            hsnDropdown.innerHTML = results.map((r, i) =>
                `<div class="hsn-dd-row" data-index="${i}">
                    <span class="hsn-dd-code">${escapeHtml(r.code || r.hsn_code || '')}</span>
                    <span class="hsn-dd-desc">${escapeHtml(r.desc || r.description || '')}</span>
                </div>`
            ).join('');
        }
        hsnDropdown.classList.add('open');
    }

    function fetchHsn(query) {
        if (!query || query.trim().length < 2) {
            hsnDropdown.classList.remove('open');
            return;
        }
        fetch('search_hsn.php?q=' + encodeURIComponent(query))
            .then(r => r.json())
            .then(data => {
                if (Array.isArray(data)) renderResults(data);
                else if (data && Array.isArray(data.results)) renderResults(data.results);
                else renderResults([]);
            })
            .catch(() => {
                renderResults([]);
            });
    }

    hsnInput.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        const q = this.value.trim();
        debounceTimer = setTimeout(() => fetchHsn(q), 250);
    });

    hsnDropdown.addEventListener('click', function (e) {
        const row = e.target.closest('.hsn-dd-row');
        if (!row) return;
        const idx = parseInt(row.dataset.index);
        if (currentResults[idx]) {
            hsnInput.value = currentResults[idx].code || currentResults[idx].hsn_code || '';
            hsnDropdown.classList.remove('open');
        }
    });

    document.addEventListener('click', function (e) {
        if (!hsnInput.contains(e.target) && !hsnDropdown.contains(e.target)) {
            hsnDropdown.classList.remove('open');
        }
    });
})();
</script>

<!-- 🚀 DYNAMIC IN-PAGE QR CODE MODAL 🚀 -->
<div id="wa-qr-modal" style="display:none; z-index:9999999; flex-direction:column; align-items:center; justify-content:center; position:fixed; inset:0; background:rgba(17,27,33,0.85); backdrop-filter:blur(4px);">
    <div style="background:#fff; width:400px; max-width:90vw; border-radius:20px; padding:28px; position:relative; text-align:center; box-shadow:0 24px 48px rgba(0,0,0,0.2);">
        <button onclick="closeQrModal()" style="position:absolute; top:16px; right:16px; background:#f0f2f5; border:none; width:34px; height:34px; border-radius:50%; cursor:pointer; font-size:18px; color:#667781;">✕</button>
        <h3 style="margin:0 0 10px; font-size:20px; font-weight:800; color:#111b21;">Link WhatsApp</h3>
        <p style="font-size:14px; color:#667781; margin-bottom:20px;">Scan this QR code with your phone to connect.</p>
        
        <div style="background:#fff; border:1px solid #d1d7db; padding:12px; border-radius:16px; display:inline-block; margin-bottom:20px; min-width:240px; min-height:240px;">
            <div id="qrLoadingState" style="width:240px; height:240px; display:flex; flex-direction:column; align-items:center; justify-content:center; font-weight:bold; color:#667781;"></div>
            <img id="wa-qr-image" src="" style="width:240px; height:240px; display:none;">
        </div>
        
        <ol style="max-width:300px; margin:0 auto; text-align:left; font-size:13.5px; color:#3b4a54; line-height:1.6; padding-left:20px;">
            <li>Open WhatsApp on your phone</li>
            <li>Tap Menu (⋮) or Settings (⚙️)</li>
            <li>Select <strong>Linked Devices</strong></li>
            <li>Tap <strong>Link a Device</strong></li>
        </ol>
    </div>
</div>

<script>
// 🚀 FETCH LIVE QR FROM RENDER
const WA_API_URL = 'https://success-whatsapp-api-b55x.onrender.com';
const WA_COMPANY_ID = '<?php echo $company_id; ?>';

function closeQrModal() {
    document.getElementById('wa-qr-modal').style.display = 'none';
}

function triggerWhatsAppConnectQR() {
    const modal = document.getElementById('wa-qr-modal');
    const img = document.getElementById('wa-qr-image');
    const loader = document.getElementById('qrLoadingState');
    
    modal.style.display = 'flex';
    img.style.display = 'none';
    loader.style.display = 'flex';
    loader.innerHTML = 'Generating QR Code...';

    fetch(`${WA_API_URL}/session/status/${WA_COMPANY_ID}`)
    .then(res => res.json())
    .then(data => {
        if (data.status === 'SCAN_QR' && data.qr) {
            img.src = data.qr;
            img.style.display = 'block';
            loader.style.display = 'none';
        } else if (data.status === 'CONNECTED') {
            loader.innerHTML = '<span style="color:#1fa971;">✅ WhatsApp is already connected! Try sending again.</span>';
            setTimeout(closeQrModal, 2500);
        } else {
            loader.innerHTML = '<span style="color:#ef4444;">Failed to generate QR. Please try again.</span>';
        }
    })
    .catch(err => {
        loader.innerHTML = '<span style="color:#ef4444;">Server error. Please check API status.</span>';
    });
}
</script>
</body>
</html>