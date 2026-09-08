<?php
// Force UTF-8 in the actual HTTP response header
header('Content-Type: text/html; charset=UTF-8');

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
$activePage = 'sale';

// --- Firm filter (matches the pattern used on Sales/Estimates/etc.) ---
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT id, company_name FROM companies WHERE user_id = ? ORDER BY company_name ASC");
$stmt->execute([$user_id]);
$userCompanies = $stmt->fetchAll(PDO::FETCH_ASSOC);
$companyIds = array_column($userCompanies, 'id');
if (empty($companyIds)) $companyIds = [$company_id];

$firm = $_GET['firm'] ?? (string)$company_id;
if ($firm !== 'all' && in_array((int)$firm, $companyIds)) {
    $filterCompanyIds = [(int)$firm];
} else {
    $firm = 'all';
    $filterCompanyIds = $companyIds;
}
$inPlaceholders = implode(',', array_fill(0, count($filterCompanyIds), '?'));

// --- SVG ICONS FOR ACTION MENU ---
function svg($name, $size=18, $color='currentColor') {
    $icons = [
        'dots' => '<circle cx="12" cy="5" r="1.5" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.5" fill="currentColor" stroke="none"/><circle cx="12" cy="19" r="1.5" fill="currentColor" stroke="none"/>',
        'edit' => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'trash'=> '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/>',
        'copy' => '<rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'print'=> '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'share'=> '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>'
    ];
    return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="'.$color.'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;vertical-align:middle;">'.$icons[$name].'</svg>';
}

function actionMenu(int $id, string $module, string $editUrl, string $printUrl = '', string $phoneNo = '', float $totalAmount = 0.0, string $invoiceNumber = ''): string
{
    $opts = [];
    $opts[] = "<a class='am-item am-safe-item' href='" . htmlspecialchars($editUrl) . "' onclick='event.stopPropagation()'>" . svg('edit',16,'#3b82f6') . "<span>View / Edit</span></a>";
    
    if ($printUrl) {
        $opts[] = "<a class='am-item am-safe-item' href='javascript:void(0)' onclick='event.stopPropagation(); window.open(" . json_encode($printUrl) . ", \"_blank\", \"noopener\");'>" . svg('print',16,'#10b981') . "<span>Print</span></a>";
    }

    if ($module === 'sale') {
        $opts[] = "<a class='am-item am-safe-item' href='javascript:void(0)' onclick='event.stopPropagation(); shareInvoiceWhatsApp(" . json_encode($phoneNo) . ", " . json_encode($invoiceNumber) . ", " . json_encode($totalAmount) . ", " . json_encode($id) . ")'>" . svg('share',16,'#16a34a') . "<span>Share</span></a>";
    }

    $opts[] = "<a class='am-item am-safe-item' href='sale_invoice_new.php?duplicate={$id}' onclick='event.stopPropagation()'>" . svg('copy',16,'#64748b') . "<span>Duplicate</span></a>";
    $opts[] = "<div class='am-divider'></div>";
    $opts[] = "<button class='am-item am-safe-item am-delete' onclick=\"event.stopPropagation();confirmDelete({$id},'{$module}')\" style='color:#ef4444;'>" . svg('trash',16,'#ef4444') . "<span>Delete</span></button>";

    $items = implode("\n", $opts);

    return <<<HTML
<div class="am-wrap" onclick="event.stopPropagation()">
    <button class="am-trigger" onclick="event.stopPropagation();toggleMenu(this)" title="More actions">&#8942;</button>
    <div class="am-dropdown">
        {$items}
    </div>
</div>
HTML;
}

// --- EDIT MODE LOGIC ---
$editMode = false;
$editData = null;
$editSplits = [];
if (isset($_GET['edit_id'])) {
    $editId = (int)$_GET['edit_id'];
    $stmt = $pdo->prepare("SELECT * FROM payments_in WHERE id = ? AND company_id = ?");
    $stmt->execute([$editId, $company_id]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($editData) {
        $editMode = true;
        $stmt = $pdo->prepare("SELECT * FROM payment_in_splits WHERE payment_in_id = ?");
        $stmt->execute([$editId]);
        $editSplits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// --- Next receipt number ---
$stmt = $pdo->prepare("SELECT COUNT(*) FROM payments_in WHERE company_id = ?");
$stmt->execute([$company_id]);
$nextReceiptNo = $stmt->fetchColumn() + 1;

// --- Payments list (scoped to selected firm(s)) ---
$stmt = $pdo->prepare("
    SELECT pi.id, pi.receipt_no, pi.payment_date, pi.total_received, p.party_name
    FROM payments_in pi
    LEFT JOIN parties p ON p.id = pi.party_id
    WHERE pi.company_id IN ($inPlaceholders)
    ORDER BY pi.payment_date DESC, pi.id DESC
");
$stmt->execute($filterCompanyIds);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalReceived = array_sum(array_column($payments, 'total_received'));

// --- Parties for dropdown with accurate net balance calculation ---
$stmt = $pdo->prepare("
    SELECT p.id, p.party_name, p.phone_number,
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM sales WHERE party_id = p.id),0) -
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM purchases WHERE party_id = p.id),0) -
        COALESCE((SELECT SUM(total_received) FROM payments_in WHERE party_id = p.id),0) AS net_balance
    FROM parties p WHERE p.company_id = ? ORDER BY p.party_name ASC
");
$stmt->execute([$company_id]);
$parties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Payment types ---
$stmt = $pdo->prepare("SELECT type_name FROM payment_types WHERE company_id = ? ORDER BY type_name ASC");
$stmt->execute([$company_id]);
$customPaymentTypes = $stmt->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Payment-In &#8212; Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css" rel="stylesheet">
<style>
    .btn-red{background:#e5484d;color:#fff;}
    .btn-red:hover{background:#c93d42;}
    .empty-big{text-align:center;padding:60px 20px;}
    .empty-big .icon{font-size:3rem;margin-bottom:14px;}

    .pi-modal-box{background:#fff;border-radius:12px;width:640px;max-width:96vw;max-height:92vh;overflow-y:auto;}
    .pi-hd{display:flex;justify-content:space-between;align-items:center;padding:18px 24px;border-bottom:1px solid #eee;}
    .pi-hd h3{font-size:16px;font-weight:800;margin:0;}
    .pi-body{padding:22px 24px;display:grid;grid-template-columns:1fr 1fr;gap:24px;}
    .pi-footer{display:flex;justify-content:flex-end;gap:10px;padding:16px 24px;border-top:1px solid #eee;}

    .customer-box{position:relative;}
    .customer-box label{font-size:11px;color:var(--muted);font-weight:600;}
    .customer-box label.req::after{content:' *';color:var(--red);}
    .cust-select-wrap{position:relative;}
    .cust-select-wrap input{width:100%;padding:8px 30px 8px 2px;border:none;border-bottom:1.5px solid #d8dfec;border-radius:0;background:transparent;}
    .cust-select-wrap input:focus{border-bottom-color:var(--blue);box-shadow:none;}
    .cust-select-wrap::after{content:'\25BE';position:absolute;right:8px;top:8px;color:var(--muted);pointer-events:none;font-size:12px;}
    .party-dropdown{position:absolute;top:100%;left:0;right:0;background:#fff;border:1px solid var(--border);
        border-radius:8px;box-shadow:0 8px 24px rgba(20,40,80,.12);z-index:50;max-height:220px;overflow-y:auto;margin-top:4px;display:none;}
    .party-dropdown.open{display:block;}
    .party-dd-header{padding:10px 14px;color:var(--blue);font-size:12.5px;font-weight:700;cursor:pointer;border-bottom:1px solid var(--border);}
    .party-dd-row{display:flex;justify-content:space-between;padding:9px 14px;cursor:pointer;font-size:13px;}
    .party-dd-row:hover{background:#f7f9fc;}
    .party-dd-row .pname{font-weight:600;}
    .party-dd-row .pphone{font-size:10.5px;color:var(--muted);display:block;}
    .party-dd-row .pbal{font-size:12px;font-weight:700;}

    .pi-meta-row{display:flex;align-items:center;gap:14px;font-size:12.5px;margin-bottom:14px;}
    .pi-meta-row label{color:var(--muted);min-width:90px;text-align:right;}
    .pi-meta-row input{width:150px;border:none;border-bottom:1.5px solid #d8dfec;border-radius:0;padding:7px 4px;background:transparent;}

    @media screen and (max-width: 768px) {
        .pi-body { grid-template-columns: 1fr !important; gap: 16px !important; }
        .pi-meta-row { flex-wrap: nowrap !important; }
        .pi-meta-row label { min-width: 80px !important; flex-shrink: 0 !important; }
        .pi-meta-row input { width: 100% !important; flex: 1 !important; min-width: 0 !important; }
    }

    .paytype-box{background:#f7f9fc;border:1px solid var(--border);border-radius:10px;padding:16px;}
    .paytype-row{display:flex;flex-direction:column;gap:8px;margin-bottom:14px;}
    .paytype-row .row-inline{display:flex;gap:8px;align-items:center;}
    .paytype-row select{
        width:100% !important;
        border:1.5px solid var(--border);
        border-radius:8px;
        padding:9px 30px 9px 12px !important;
        font-size:13.5px;
        height:40px;
        box-sizing:border-box;
        background-color:#fff;
    }
    .paytype-row input[type="number"]{
        flex:1 1 auto !important;
        width:100% !important;
        min-width:0 !important;
        border:1.5px solid var(--border);
        border-radius:8px;
        padding:9px 12px !important;
        font-size:13.5px;
        height:40px;
        box-sizing:border-box;
        text-align:right;
    }
    .paytype-row .del-row{background:none;border:none;color:var(--red);cursor:pointer;font-size:16px;padding:4px 8px;flex-shrink:0;}

    .add-paytype-link{color:var(--blue);font-size:12px;font-weight:600;cursor:pointer;margin-bottom:10px;display:inline-block;}
    .total-payment-row{font-size:12.5px;font-weight:700;text-align:right;padding-top:8px;border-top:1px solid var(--border);}
    .bottom-link-btn{background:#f7f9fc;border:1px solid var(--border);border-radius:8px;padding:9px 14px;font-size:12px;color:var(--muted);
        cursor:pointer;display:inline-flex;align-items:center;gap:8px;font-weight:600;margin-top:14px;}

    /* --- 3-DOT MENU UI SHIELD --- */
    tr.trans-row.clickable { cursor:pointer; transition: background 0.15s; }
    tr.trans-row.clickable:hover { background: #f7f9fc; }
    .col-action { text-align: center !important; width: 64px; }
    .am-wrap { position:relative; display:flex; align-items:center; justify-content:center; width:100%; }
    .am-trigger { background:none; border:none; color:#64748b; cursor:pointer; width:34px; height:34px; display:flex; align-items:center; justify-content:center; border-radius:6px; transition:background 0.15s; padding:0; margin:0 auto; font-size:22px; font-weight:700;}
    .am-trigger:hover { background:#f1f5f9; color:#0f172a; }
    .am-dropdown { display:none; position:fixed; z-index:99999; background:#fff; border:1px solid #e8edf3; border-radius:10px; box-shadow:0 8px 24px rgba(0,0,0,0.13); min-width:210px; width:max-content; padding:4px 0; }
    .am-dropdown.am-open { display:block; animation:amFadeIn .12s ease; }
    @keyframes amFadeIn { from { opacity:0; transform:translateY(-6px); } to { opacity:1; transform:translateY(0); } }
    a.am-safe-item, button.am-safe-item { display: flex !important; flex-direction: row !important; align-items: center !important; justify-content: flex-start !important; gap: 12px !important; padding: 10px 16px !important; font-size: 13.5px !important; font-weight: 600 !important; text-decoration: none !important; color: #334155 !important; background: none !important; border: none !important; width: 100% !important; text-align: left !important; box-sizing: border-box !important; cursor: pointer !important; }
    a.am-safe-item:hover, button.am-safe-item:hover { background: #f8fafc !important; color: #1d4ed8 !important; }
    .am-safe-item.red { color:#ef4444 !important; }
    .am-safe-item.red:hover { background:#fef2f2 !important; color:#ef4444 !important; }

    /* --- DELETE CONFIRMATION MODAL --- */
    .am-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:999999; align-items:center; justify-content:center; }
    .am-overlay.am-show { display:flex; }
    .am-confirm-box { background:#fff; border-radius:14px; padding:32px 28px 24px; max-width:380px; width:90%; text-align:center; box-shadow:0 20px 60px rgba(0,0,0,.2); }
    .am-confirm-box h3 { margin:0 0 10px; font-size:17px; color:#111; }
    .am-confirm-box p  { margin:0 0 24px; font-size:13px; color:#6b7280; line-height:1.6; }
    .am-confirm-actions { display:flex; gap:12px; justify-content:center; }
    .am-btn-cancel { padding:10px 24px; border:1px solid #d1d5db; background:#fff; color:#374151; border-radius:8px; cursor:pointer; font-weight:600; font-size:13px; }
    .am-btn-delete { padding:10px 24px; border:none; background:#dc2626; color:#fff; border-radius:8px; cursor:pointer; font-weight:600; font-size:13px; }
    .am-btn-delete:hover { background:#b91c1c; }
    .am-btn-delete:disabled { background:#f87171; cursor:not-allowed; }
</style>
<script src="export-toolbar.js"></script>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Payment-In</div>
            <div class="topbar-actions">
                <div class="export-toolbar">
                    <button type="button" class="export-btn export-btn-excel" onclick="exportTableToExcel('paymentsInTable','Payments_In')"><i class="ph ph-file-csv ic"></i><span>Excel</span></button>
                    <button type="button" class="export-btn export-btn-print" onclick="window.print()"><i class="ph ph-printer ic"></i><span>Print</span></button>
                </div>
                <button class="btn btn-red" onclick="openPaymentInModal()">+ Add Payment-In</button>
            </div>
        </div>
        <div class="content">

            <form method="GET" id="firmFilterForm" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:16px;">
                <label for="firmFilterSelect" style="font-size:12.5px;font-weight:700;color:#334155;">Firm</label>
                <select name="firm" id="firmFilterSelect" onchange="document.getElementById('firmFilterForm').submit()" style="padding:8px 12px;border:1.5px solid #e2e8f0;border-radius:8px;font-size:13px;color:#334155;font-family:inherit;background:#f8fafc;outline:none;cursor:pointer;max-width:100%;">
                    <option value="all" <?php if ($firm === 'all') echo 'selected'; ?>>All Firms</option>
                    <?php foreach ($userCompanies as $c): ?>
                        <option value="<?php echo $c['id']; ?>" <?php if ((string)$firm === (string)$c['id']) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($c['company_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>

            <div style="background:#fff;border:1px solid var(--border);border-radius:10px;padding:18px 22px;margin-bottom:16px;max-width:340px;">
                <div style="font-size:11.5px;color:var(--muted);">Total Received</div>
                <div style="font-size:22px;font-weight:800;margin:6px 0;">&#8377; <?php echo number_format($totalReceived, 2); ?></div>
                <div style="font-size:11.5px;color:var(--muted);"><?php echo count($payments); ?> payment<?php echo count($payments)==1?'':'s'; ?> recorded</div>
            </div>

            <div class="card" style="padding:0;overflow:hidden;">
                <?php if (empty($payments)): ?>
                    <div class="empty-big">
                        <div class="icon">&#128176;</div>
                        <div style="font-weight:600;margin-bottom:4px;">No Transactions to show</div>
                        <div style="color:var(--muted);font-size:12.5px;margin-bottom:18px;">You haven't recorded any payments yet.</div>
                        <button class="btn btn-red" onclick="openPaymentInModal()">+ Add Payment-In</button>
                    </div>
                <?php else: ?>
                <table class="tbl" id="paymentsInTable">
                    <thead><tr><th>Receipt#</th><th>Date</th><th>Party</th><th>Amount Received</th><th class="no-export col-action">Action</th></tr></thead>
                    <tbody>
                        <?php foreach ($payments as $p): ?>
                        <tr data-id="<?php echo $p['id']; ?>" class="trans-row clickable" onclick="window.location.href='payments_in_list.php?edit_id=<?php echo $p['id']; ?>'">
                            <td class="num"><?php echo htmlspecialchars($p['receipt_no']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($p['payment_date'])); ?></td>
                            <td><b><?php echo htmlspecialchars($p['party_name'] ?? '&#8212;'); ?></b></td>
                            <td class="num">&#8377; <?php echo number_format($p['total_received'], 2); ?></td>
                            <td class="no-export col-action" onclick="event.stopPropagation();">
                                <?php 
                                echo actionMenu(
                                    $p['id'], 
                                    'payment_in', 
                                    'payments_in_list.php?edit_id='.$p['id'], 
                                    '', // no print url
                                    '', // no phone
                                    (float)$p['total_received'],
                                    $p['receipt_no']
                                ); 
                                ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- PAYMENT-IN MODAL -->
<div class="modal-overlay" id="paymentInModal">
    <div class="pi-modal-box">
        <form action="save_payment_in.php" method="POST" enctype="multipart/form-data">
            <!-- Fix: Added the hidden ID field for edit updates -->
            <input type="hidden" name="payment_in_id" id="piEditIdInput" value="">
            
            <div class="pi-hd">
                <h3 id="piModalTitleText">Payment-In</h3>
                <button type="button" onclick="closePaymentInModal()" style="background:none;border:none;font-size:18px;cursor:pointer;color:#8792a2;">&#10005;</button>
            </div>

            <div class="pi-body">
                <div>
                    <div class="customer-box">
                        <label class="req">Party</label>
                        <div class="cust-select-wrap">
                            <input type="text" id="piPartySearch" placeholder="Search by Name/Phone" autocomplete="off"
                                   oninput="filterPiParties(this.value)" onfocus="showPiPartyDropdown()">
                        </div>
                        <input type="hidden" name="party_id" id="piPartyIdInput" required>
                        <div id="piPartyBalanceInfo" style="font-size:12px;margin-top:6px;font-weight:700;display:none;"></div>
                        <div class="party-dropdown" id="piPartyDropdown">
                            <div id="piPartyDdRows"></div>
                        </div>
                    </div>

                    <div class="paytype-box" style="margin-top:20px;">
                        <div id="paytypeRows"></div>
                        <input type="text" name="reference_no" placeholder="Reference No." style="width:100%;border:1px solid var(--border);border-radius:6px;padding:8px;font-size:12.5px;margin-bottom:10px;">
                        <div class="add-paytype-link" onclick="addPaytypeRow()">+ Add Payment type</div>
                        <div class="total-payment-row">Total payment: &#8377;<span id="totalPaymentDisplay">0.00</span></div>
                    </div>

                    <label class="bottom-link-btn" for="piDescToggle" style="margin-right: 8px;">&#128221; Add Description</label>
                    <textarea name="description" id="piDescArea" style="display:none;width:100%;border:1px solid var(--border);border-radius:6px;padding:8px;font-size:12px;margin-top:8px;" rows="2"></textarea>
                    <input type="checkbox" id="piDescToggle" style="display:none;" onchange="document.getElementById('piDescArea').style.display=this.checked?'block':'none'">

                    <label class="bottom-link-btn" for="piImgInput" id="piImgLabel">&#128247; Add Image</label>
                    <input type="file" name="payment_image" id="piImgInput" accept="image/*" style="display:none;" onchange="handlePiImageSelect(this)">
                    <div id="piImgPreviewWrap" style="display:none;margin-top:10px;align-items:center;gap:10px;">
                        <img id="piImgPreviewThumb" src="" alt="preview" style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid var(--border);">
                        <span id="piImgFileName" style="font-size:12px;color:#334155;font-weight:600;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"></span>
                        <button type="button" onclick="clearPiImage()" style="background:none;border:none;color:var(--red);cursor:pointer;font-size:16px;padding:2px 6px;">&#10005;</button>
                    </div>
                </div>

                <div>
                    <div class="pi-meta-row"><label>Receipt No</label><input type="text" name="receipt_no" id="piReceiptNo" value="<?php echo $nextReceiptNo; ?>" readonly style="background:#f7f9fc;"></div>
                    <div class="pi-meta-row"><label>Date</label><input type="date" name="payment_date" id="piDate"></div>

                    <div style="margin-top:40px;">
                        <div class="pi-meta-row">
                                <label>Received</label>
                                <input type="text" name="total_received" id="piReceivedInput" placeholder="0.00" style="font-weight:700;" title="Click to edit total received">
                        </div>
                    </div>
                </div>
            </div>

            <div class="pi-footer">
                <button type="button" class="btn btn-outline" onclick="closePaymentInModal()">Cancel</button>
                <button type="submit" name="save_action" value="save_new" class="btn btn-outline">Save &amp; New</button>
                <button type="submit" name="save_action" value="save" class="btn btn-red">Save</button>
            </div>
        </form>
    </div>
</div>

<!-- --- DELETE CONFIRMATION MODAL --- -->
<div class="am-overlay" id="amOverlay">
    <div class="am-confirm-box">
        <h3>&#128465; Delete Record?</h3>
        <p>This action cannot be undone.<br>The entry will be permanently removed.</p>
        <div class="am-confirm-actions">
            <button class="am-btn-cancel" onclick="amCloseConfirm()">Cancel</button>
            <button class="am-btn-delete" id="amConfirmBtn">Yes, Delete</button>
        </div>
    </div>
</div>

<script>
// --- ACTION MENU LOGIC ---
function toggleMenu(btn) {
    const dd = btn.nextElementSibling;
    const wasOpen = dd.classList.contains('am-open');
    amCloseAll();
    if (wasOpen) return;

    dd.style.visibility = 'hidden';
    dd.classList.add('am-open');
    _amAnyOpen = true;
    const ddRect  = dd.getBoundingClientRect();
    const btnRect = btn.getBoundingClientRect();

    const ddWidth  = ddRect.width  || 210;
    const ddHeight = ddRect.height || 200;

    let left = btnRect.right - ddWidth;
    if (left < 8) left = 8;
    if (left + ddWidth > window.innerWidth - 8) left = window.innerWidth - ddWidth - 8;

    let top = btnRect.bottom + 4;
    if (top + ddHeight > window.innerHeight - 8) {
        top = btnRect.top - ddHeight - 4;
        if (top < 8) top = 8;
    }

    dd.style.left = left + 'px';
    dd.style.top  = top + 'px';
    dd.style.visibility = 'visible';
}

var _amAnyOpen = false;
function amCloseAll() {
    if (!_amAnyOpen) return;
    document.querySelectorAll('.am-dropdown.am-open').forEach(d => {
        d.classList.remove('am-open');
        d.style.visibility = '';
    });
    _amAnyOpen = false;
}

document.addEventListener('click', function(e) {
    if (!e.target.closest('.am-wrap')) {
        document.querySelectorAll('.am-dropdown.am-open').forEach(d => {
            d.classList.remove('am-open');
            d.style.visibility = '';
        });
    }
});

window.addEventListener('scroll', amCloseAll, {capture: true, passive: true});
window.addEventListener('resize', amCloseAll);

// --- SECURE DELETE AJAX SCRIPT ---
let _delId = null, _delType = null;

function confirmDelete(id, type) {
    _delId = id; 
    _delType = type;
    document.getElementById('amOverlay').classList.add('am-show');
    document.querySelectorAll('.am-dropdown.am-open').forEach(m => m.classList.remove('am-open'));
}

function amCloseConfirm() {
    document.getElementById('amOverlay').classList.remove('am-show');
    const btn = document.getElementById('amConfirmBtn');
    btn.textContent = 'Yes, Delete'; 
    btn.disabled = false;
    _delId = _delType = null;
}

document.getElementById('amConfirmBtn').addEventListener('click', function() {
    if (!_delId || !_delType) return;
    
    const btn = this;
    btn.textContent = 'Deleting...'; 
    btn.disabled = true;

    const fd = new FormData();
    fd.append('id', _delId);
    fd.append('type', _delType);
    fd.append('module', _delType);

    fetch('delete_record.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
        if(data.success) {
            location.reload(); 
        } else {
            alert('Error: ' + (data.error || 'Invalid request'));
            btn.textContent = 'Yes, Delete'; 
            btn.disabled = false;
        }
    })
    .catch(() => {
        alert('Network error. Please try again.');
        btn.textContent = 'Yes, Delete'; 
        btn.disabled = false;
    });
});

var piAllParties = <?php echo json_encode(array_map(function($p) {
    return ['id' => $p['id'], 'name' => $p['party_name'], 'phone' => $p['phone_number'], 'balance' => (float)$p['net_balance']];
}, $parties)); ?>;
var piPaymentTypes = <?php echo json_encode(array_values(array_unique(array_merge(['Cash', 'Cheque'], $customPaymentTypes)))); ?>;
var piRowCount = 0;

function openPaymentInModal(prefillPartyId, prefillPartyName) {
    document.getElementById('paymentInModal').classList.add('open');
    document.getElementById('piEditIdInput').value = '';
    document.getElementById('piModalTitleText').textContent = 'Payment-In';
    document.getElementById('piPartyIdInput').value = '';
    document.getElementById('piPartySearch').value = '';
    document.getElementById('piReceivedInput').value = '';
    document.getElementById('paytypeRows').innerHTML = '';
    document.getElementById('piDate').value = new Date().toISOString().split('T')[0];
    document.getElementById('piReceiptNo').value = "<?php echo $nextReceiptNo; ?>";
    
    var balInfo = document.getElementById('piPartyBalanceInfo');
    if (balInfo) { balInfo.style.display = 'none'; balInfo.textContent = ''; }

    piRowCount = 0;
    addPaytypeRow();
    clearPiImage();

    if (prefillPartyId) {
        var found = piAllParties.find(function(p) { return String(p.id) === String(prefillPartyId); });
        if (found) { selectPiParty(found.id, found.name, found.balance); } 
        else {
            document.getElementById('piPartyIdInput').value = prefillPartyId;
            document.getElementById('piPartySearch').value = prefillPartyName || '';
        }
    }
}

function closePaymentInModal() { document.getElementById('paymentInModal').classList.remove('open'); }

function handlePiImageSelect(input) {
    const file = input.files && input.files[0];
    if (!file) { clearPiImage(); return; }
    if (!file.type.startsWith('image/')) { alert('Please choose an image file.'); input.value = ''; clearPiImage(); return; }
    document.getElementById('piImgFileName').textContent = file.name;
    document.getElementById('piImgLabel').innerHTML = '&#128247; Change Image';
    const reader = new FileReader();
    reader.onload = function(e) { document.getElementById('piImgPreviewThumb').src = e.target.result; document.getElementById('piImgPreviewWrap').style.display = 'flex'; };
    reader.readAsDataURL(file);
}

function clearPiImage() {
    const input = document.getElementById('piImgInput');
    if (input) input.value = '';
    document.getElementById('piImgPreviewWrap').style.display = 'none';
    document.getElementById('piImgPreviewThumb').src = '';
    document.getElementById('piImgFileName').textContent = '';
    document.getElementById('piImgLabel').innerHTML = '&#128247; Add Image';
}

function showPiPartyDropdown() { renderPiPartyDropdown(document.getElementById('piPartySearch').value); document.getElementById('piPartyDropdown').classList.add('open'); }
function filterPiParties(query) { renderPiPartyDropdown(query); document.getElementById('piPartyDropdown').classList.add('open'); }
function renderPiPartyDropdown(query) {
    var q = (query || '').toLowerCase().trim();
    var matches = piAllParties.filter(function(p) { return !q || p.name.toLowerCase().includes(q) || (p.phone && p.phone.includes(q)); });
    var rowsHtml = matches.slice(0, 30).map(function(p) {
        var balText = ''; var balColor = '#16a34a';
        if (p.balance > 0) { balText = 'To Receive: &#8377; ' + p.balance.toLocaleString('en-IN', {minimumFractionDigits: 2}); balColor = '#16a34a'; } 
        else if (p.balance < 0) { balText = 'To Pay: &#8377; ' + Math.abs(p.balance).toLocaleString('en-IN', {minimumFractionDigits: 2}); balColor = '#dc2626'; } 
        else { balText = 'Balance: &#8377; 0.00'; balColor = '#64748b'; }
        return '<div class="party-dd-row" onclick="selectPiParty(' + p.id + ',\'' + p.name.replace(/'/g, "\\'") + '\', ' + p.balance + ')">' +
               '<div><span class="pname">' + p.name + '</span><span class="pphone">' + (p.phone || '') + '</span></div>' +
               '<div class="pbal" style="color:' + balColor + '">' + balText + '</div></div>';
    }).join('');
    if (!rowsHtml) rowsHtml = '<div style="padding:14px;color:#94a3b8;font-size:12.5px;">No matching party found.</div>';
    document.getElementById('piPartyDdRows').innerHTML = rowsHtml;
}

function selectPiParty(id, name, balance) {
    document.getElementById('piPartyIdInput').value = id;
    document.getElementById('piPartySearch').value = name;
    document.getElementById('piPartyDropdown').classList.remove('open');
    var balInfo = document.getElementById('piPartyBalanceInfo');
    if (balInfo) {
        balInfo.style.display = 'block';
        if (balance > 0) { balInfo.style.color = '#16a34a'; balInfo.innerHTML = 'Current Balance (To Receive): &#8377; ' + balance.toLocaleString('en-IN', {minimumFractionDigits: 2}); } 
        else if (balance < 0) { balInfo.style.color = '#dc2626'; balInfo.innerHTML = 'Current Balance (To Pay): &#8377; ' + Math.abs(balance).toLocaleString('en-IN', {minimumFractionDigits: 2}); } 
        else { balInfo.style.color = '#64748b'; balInfo.innerHTML = 'Current Balance: &#8377; 0.00 (Settled)'; }
    }
    var firstAmtInput = document.querySelector('input[name="pay_amount[]"]');
    if (firstAmtInput && balance > 0 && (!firstAmtInput.value || parseFloat(firstAmtInput.value) === 0)) {
        firstAmtInput.value = balance.toFixed(2); recalcPiTotal();
    }
}
document.addEventListener('click', function(e) {
    if (!e.target.closest('.customer-box')) { var dd = document.getElementById('piPartyDropdown'); if (dd) dd.classList.remove('open'); }
});

function addPaytypeRow() {
    piRowCount++; var rowId = 'ptRow' + piRowCount;
    var optionsHtml = piPaymentTypes.map(function(t) { return '<option value="' + t + '">' + t + '</option>'; }).join('');
    var rowHtml = '<div class="paytype-row" id="' + rowId + '"><select name="payment_type[]">' + optionsHtml + '</select><div class="row-inline"><input type="text" name="pay_amount[]" placeholder="0" oninput="recalcPiTotal()">' + (piRowCount > 1 ? '<button type="button" class="del-row" onclick="removePaytypeRow(\'' + rowId + '\')">&#10005;</button>' : '') + '</div></div>';
    document.getElementById('paytypeRows').insertAdjacentHTML('beforeend', rowHtml);
}
function addPaytypeRowPreVal(type, amount) {
    piRowCount++; var rowId = 'ptRow' + piRowCount;
    var optionsHtml = piPaymentTypes.map(function(t) { var sel = (t === type) ? 'selected' : ''; return '<option value="' + t + '" ' + sel + '>' + t + '</option>'; }).join('');
    var rowHtml = '<div class="paytype-row" id="' + rowId + '"><select name="payment_type[]">' + optionsHtml + '</select><div class="row-inline"><input type="text" name="pay_amount[]" placeholder="0" value="' + amount + '" oninput="recalcPiTotal()">' + (piRowCount > 1 ? '<button type="button" class="del-row" onclick="removePaytypeRow(\'' + rowId + '\')">&#10005;</button>' : '') + '</div></div>';
    document.getElementById('paytypeRows').insertAdjacentHTML('beforeend', rowHtml);
}
function removePaytypeRow(rowId) { var el = document.getElementById(rowId); if (el) el.remove(); recalcPiTotal(); }
function recalcPiTotal() {
    var total = 0;
    function parseNum(s){ if(s===undefined||s===null) return 0; s = String(s).replace(/,/g,'').replace(/[^0-9.\-]/g,''); var n = parseFloat(s); return isNaN(n)?0:n; }
    document.querySelectorAll('input[name="pay_amount[]"]').forEach(function(inp) { total += parseNum(inp.value); });
    document.getElementById('totalPaymentDisplay').textContent = total.toFixed(2);
    try {
        var recv = document.getElementById('piReceivedInput');
        if (document.activeElement !== recv) recv.value = total ? total.toFixed(2) : '';
    } catch(e){}
}

document.addEventListener('input', function(e){
    if (!e.target || e.target.id !== 'piReceivedInput') return;
    var raw = e.target.value || '';
    var sanitized = String(raw).replace(/,/g,'').replace(/[^0-9.\-]/g,'');
    var v = parseFloat(sanitized) || 0;
    var first = document.querySelector('input[name="pay_amount[]"]');
    if (first) {
        first.value = raw;
    }
    document.getElementById('totalPaymentDisplay').textContent = v.toFixed(2);
    setTimeout(recalcPiTotal, 10);
});

<?php if ($editMode && $editData): ?>
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('paymentInModal').classList.add('open');
    document.getElementById('piModalTitleText').textContent = 'Edit Payment-In';
    document.getElementById('piEditIdInput').value = '<?php echo $editData['id']; ?>';
    document.getElementById('piReceiptNo').value = '<?php echo htmlspecialchars($editData['receipt_no']); ?>';
    document.getElementById('piDate').value = '<?php echo $editData['payment_date']; ?>';
    
    var partyId = <?php echo $editData['party_id']; ?>;
    var found = piAllParties.find(function(p) { return String(p.id) === String(partyId); });
    if (found) { selectPiParty(found.id, found.name, found.balance); }

    <?php if (!empty($editData['description'])): ?>
    document.getElementById('piDescToggle').checked = true;
    document.getElementById('piDescArea').style.display = 'block';
    document.getElementById('piDescArea').value = <?php echo json_encode($editData['description']); ?>;
    <?php endif; ?>

    document.getElementById('paytypeRows').innerHTML = '';
    piRowCount = 0;
    <?php foreach ($editSplits as $split): ?>
    addPaytypeRowPreVal(<?php echo json_encode($split['payment_type']); ?>, <?php echo $split['amount']; ?>);
    <?php endforeach; ?>
    if (piRowCount === 0) addPaytypeRow();
    
    document.querySelector('input[name="reference_no"]').value = <?php echo json_encode($editSplits[0]['reference_no'] ?? ''); ?>;
    recalcPiTotal();
});
<?php endif; ?>

document.addEventListener('DOMContentLoaded', function() {
    var params = new URLSearchParams(window.location.search);
    if (params.get('open') === '1') {
        var partyId = params.get('party_id');
        var partyName = '';
        var partyBal = 0;
        if (partyId) {
            var found = piAllParties.find(function(p) { return String(p.id) === String(partyId); });
            if (found) { partyName = found.name; partyBal = found.balance; }
        }
        openPaymentInModal(partyId, partyName);
        if (partyId) selectPiParty(partyId, partyName, partyBal);
    }
});
</script>
<script>
// --- Keyboard row navigation ---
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

    @media print {
        /* Hide everything by default, then explicitly re-show only the
           table -- proven more reliable than listing individual elements
           to hide, since that approach lost to competing CSS elsewhere
           on other pages despite matching specificity. */
        html body * {
            visibility: hidden !important;
        }
        html body table.tbl,
        html body table.tbl * {
            visibility: visible !important;
        }
        html body table.tbl .no-export,
        html body table.tbl button,
        html body table.tbl svg,
        html body table.tbl [onclick] {
            visibility: hidden !important;
        }
        html body table.tbl {
            position: absolute !important;
            left: 0 !important;
            top: 0 !important;
            width: 100% !important;
            background: #fff !important;
        }
        table.tbl th,
        table.tbl td {
            background: #fff !important;
            box-shadow: none !important;
        }
        table.tbl tr {
            page-break-inside: avoid;
        }
        table.tbl thead {
            display: table-header-group;
        }
        html, body {
            background: #fff !important;
        }
    }
</style>

</body>
</html>