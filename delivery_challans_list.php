<?php
header('Content-Type: text/html; charset=UTF-8');
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('sale');
require_once 'db.php';

// ── INLINE SVG ICONS ──
function svg($name, $size=18, $color='currentColor') {
    $icons = [
        'edit'    => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'print'   => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'copy'    => '<rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'trash'   => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/>',
        'share'   => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>',
    ];
    $path = isset($icons[$name]) ? $icons[$name] : '';
    return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="'.htmlspecialchars($color).'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;vertical-align:middle;min-width:'.$size.'px;">'.$path.'</svg>';
}

// 🚀 ACTION MENU INTEGRATED WITH WHATSAPP ENGINE
function actionMenu(int $id, string $module, string $editUrl, string $printUrl = '', string $duplicateUrl = '', string $phoneNo = '', string $refNo = '', float $totalAmount = 0.0, string $partyId = '', string $partyName = '', string $token = ''): string
{
    $ddId = 'am-dd-challan-' . $id;

    $opts = [];
    $opts[] = "<a class='am-item am-safe-item' href='" . htmlspecialchars($editUrl) . "' onclick='event.stopPropagation()'>" . svg('edit',16,'#3b82f6') . "<span>View / Edit</span></a>";
    
    if ($printUrl) {
        $opts[] = "<a class='am-item am-safe-item' href='javascript:void(0)' onclick='event.stopPropagation(); window.open(\"" . htmlspecialchars($printUrl) . "\", \"_blank\", \"noopener\")'>" . svg('print',16,'#10b981') . "<span>Print</span></a>";
    }

    // 🚀 Share Link mapping to whatsapp_engine.php with module flag "challan"
    $opts[] = "<a class='am-item am-safe-item' href='javascript:void(0)' onclick='event.stopPropagation(); shareDocumentWhatsApp(" . json_encode($phoneNo) . ", " . json_encode($refNo) . ", " . json_encode($totalAmount) . ", " . json_encode($id) . ", " . json_encode($partyId) . ", " . json_encode($partyName) . ", this, " . json_encode($token) . ", \"challan\")'>" . svg('share',16,'#16a34a') . "<span>Share</span></a>";

    if ($duplicateUrl) {
        $opts[] = "<a class='am-item am-safe-item' href='" . htmlspecialchars($duplicateUrl) . "' onclick='event.stopPropagation()'>" . svg('copy',16,'#64748b') . "<span>Duplicate</span></a>";
    }

    $opts[] = "<div class='am-divider'></div>";
    $opts[] = "<button class='am-item am-safe-item am-delete' onclick=\"event.stopPropagation();confirmDelete({$id},'{$module}')\" style='color:#ef4444;'>" . svg('trash',16,'#ef4444') . "<span>Delete</span></button>";

    $items = implode("\n", $opts);

    return <<<HTML
<div style="display:flex; align-items:center; justify-content:flex-end; gap:8px; white-space:nowrap;" onclick="event.stopPropagation()">
    <div class="am-wrap" onclick="event.stopPropagation()">
        <button class="am-trigger" data-target="{$ddId}" onclick="event.stopPropagation();toggleMenu(this)" title="More actions">⋮</button>
        <div class="am-dropdown" id="{$ddId}">
            {$items}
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

// 🚀 Pull Phone Number for WhatsApp Engine
$phoneColExists = false;
try {
    $phoneColExists = (bool)$pdo->query("SHOW COLUMNS FROM delivery_challans LIKE 'phone_no'")->fetch();
} catch (Exception $e) {}
$phoneSelect = $phoneColExists ? "COALESCE(NULLIF(dc.phone_no, ''), p.phone_number, '') AS phone_no" : "COALESCE(p.phone_number, '') AS phone_no";

$stmt = $pdo->prepare("
    SELECT dc.id, dc.challan_no, dc.invoice_date, dc.total_amount, dc.party_id, p.party_name, $phoneSelect
    FROM delivery_challans dc
    LEFT JOIN parties p ON p.id = dc.party_id
    WHERE dc.company_id IN ($inPlaceholders)
    ORDER BY dc.invoice_date DESC, dc.id DESC
");
$stmt->execute($filterCompanyIds);
$challans = $stmt->fetchAll(PDO::FETCH_ASSOC);

// 🚀 Fetch Shared Invoices Logs to show the "✓ Shared" Chip
$sharedInvoices = [];
if (!empty($challans)) {
    try {
        $docIds = array_column($challans, 'id');
        $idsPH = implode(',', array_fill(0, count($docIds), '?'));
        $shStmt = $pdo->prepare("SELECT sale_id, MAX(sent_at) AS last_sent FROM whatsapp_send_log WHERE message_type = 'challan' AND sale_id IN ($idsPH) GROUP BY sale_id");
        $shStmt->execute($docIds);
        foreach ($shStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $sharedInvoices[(int) $row['sale_id']] = $row['last_sent'];
        }
    } catch (Exception $e) { }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Delivery Challan — Successworks</title>
<link href="theme.css?v=20260715" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime(__DIR__ . '/app-layout.css'); ?>" rel="stylesheet">
<style>
    .btn-orange{background:#f5a623;color:#fff;}
    .btn-orange:hover{background:#e0951a;}
    .empty-big{text-align:center;padding:70px 20px;}
    .empty-big .illo{font-size:4rem;margin-bottom:18px;}
    .empty-big h3{font-size:15px;font-weight:700;color:var(--text);margin-bottom:6px;}
    .empty-big p{color:var(--muted);font-size:12.5px;margin-bottom:22px;max-width:420px;margin-left:auto;margin-right:auto;}

    .table-responsive { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; border-radius: 8px; display: block; border: 1px solid var(--border); background: #fff; margin-bottom: 24px; }
    
    table.tbl { display: table !important; width: 100% !important; min-width: 900px !important; border-collapse: collapse !important; table-layout: auto !important; margin: 0 !important; }
    table.tbl thead { display: table-header-group !important; }
    table.tbl tbody { display: table-row-group !important; }
    table.tbl tr { display: table-row !important; }
    table.tbl th, table.tbl td { display: table-cell !important; white-space: nowrap !important; padding: 14px 16px !important; vertical-align: middle !important; border-bottom: 1px solid #f1f5f9 !important; font-size: 13.5px !important; color: var(--text) !important; }
    table.tbl th { background: #f8fafc !important; color: var(--muted) !important; font-size: 11px !important; font-weight: 700 !important; text-transform: uppercase !important; text-align: left; }

    table.tbl th.strict-right, table.tbl td.strict-right { text-align: right !important; padding-right: 36px !important; }
    table.tbl th.action-header { text-align: right !important; }

    /* 🚀 ACTION MENU CSS FOR DROPDOWN */
    .am-wrap { position:relative; display:flex; align-items:center; justify-content:center; }
    .am-trigger { background:none; border:none; color:#64748b; cursor:pointer; width:34px; height:34px; display:flex; align-items:center; justify-content:center; border-radius:6px; transition:background 0.15s; padding:0; margin:0 auto; font-size:22px; font-weight:700;}
    .am-trigger:hover { background:#f1f5f9; color:#0f172a; }
    .am-dropdown {
        display:none; position:fixed; z-index:99999;
        background:#fff; border:1px solid #e8edf3; border-radius:10px;
        box-shadow:0 8px 24px rgba(0,0,0,0.13);
        min-width:210px; width:max-content; padding:4px 0;
    }
    .am-dropdown.am-open { display:block; animation:amFadeIn .12s ease; }
    @keyframes amFadeIn { from { opacity:0; transform:translateY(-6px); } to { opacity:1; transform:translateY(0); } }

    a.am-safe-item, button.am-safe-item {
        display: flex !important; flex-direction: row !important; align-items: center !important; justify-content: flex-start !important;
        gap: 12px !important; padding: 10px 16px !important; font-size: 13.5px !important; font-weight: 600 !important;
        text-decoration: none !important; background: none !important; border: none !important; width: 100% !important;
        text-align: left !important; cursor: pointer !important; box-sizing: border-box !important; height: auto !important; color:#374151;
    }
    a.am-safe-item:hover, button.am-safe-item:hover { background: #f8fafc !important; color: #1d4ed8 !important; }
    a.am-safe-item::before, a.am-safe-item::after { display: none !important; content: none !important; }
    a.am-safe-item span, button.am-safe-item span { display: inline-block !important; font-size: 13.5px !important; line-height: 1 !important; margin: 0 !important; padding: 0 !important; color: inherit !important; font-weight: 600 !important; }
    .am-delete:hover { background:#fef2f2 !important; color:#ef4444 !important; }
    .am-divider { height:1px; background:#f1f5f9; margin:4px 0; }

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
    tr.am-deleting { transition:opacity .25s, transform .25s; opacity:0; }
</style>
<script src="export-toolbar.js"></script>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Delivery Challan</div>
            <div class="topbar-actions">
                <div class="export-toolbar">
                    <button type="button" class="export-btn export-btn-excel" onclick="exportTableToExcel('challansTable','Delivery_Challans')"><i class="ph ph-file-csv ic"></i><span>Excel</span></button>
                    <button type="button" class="export-btn export-btn-print" onclick="window.print()"><i class="ph ph-printer ic"></i><span>Print</span></button>
                </div>
                <a href="delivery_challan_new.php" class="btn btn-orange">+ Add Delivery Challan</a>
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
            <div class="card" style="padding:0;overflow:hidden; border:none; box-shadow:none;">
                <?php if (empty($challans)): ?>
                    <div class="empty-big">
                        <div class="illo">&#128666;&#128203;</div>
                        <h3>No Delivery Challans Yet</h3>
                        <p>Make &amp; share delivery challans with your customers &amp; convert them to a sale whenever you want.</p>
                        <a href="delivery_challan_new.php" class="btn btn-orange" style="display:inline-flex;">+ Add Your First Delivery Challan</a>
                    </div>
                <?php else: ?>
                <div class="table-responsive" style="padding:0;">
                    <table class="tbl" id="challansTable">
                        <thead><tr>
                            <th style="min-width: 120px;">Challan No.</th>
                            <th style="min-width: 120px;">Date</th>
                            <th style="min-width: 200px;">Party</th>
                            <th class="strict-right" style="min-width: 140px;">Total</th>
                            <th class="action-header no-export no-filter" data-no-filter="true" style="min-width: 120px; padding-right: 24px;">Action</th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($challans as $c): ?>
                            <tr data-id="<?php echo $c['id']; ?>" onclick="window.location.href='delivery_challan_new.php?id=<?php echo $c['id']; ?>'" style="cursor:pointer;">
                                <td class="num" style="font-weight:700;">
                                    <?php echo htmlspecialchars($c['challan_no']); ?>
                                    <!-- 🚀 WhatsApp Shared Status Chip -->
                                    <?php if (isset($sharedInvoices[(int) $c['id']])): ?>
                                        <span class="chip chip-shared" style="display:inline-block;margin-left:6px;font-size:10.5px;font-weight:800;padding:3px 9px;border-radius:20px;background:#E4F1EC;color:#0E6E59;vertical-align:middle;" title="Last shared <?php echo htmlspecialchars(date('d M, g:i A', strtotime($sharedInvoices[(int) $c['id']]))); ?>">✓ Shared</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($c['invoice_date'])); ?></td>
                                <td><b><?php echo htmlspecialchars($c['party_name'] ?? '—'); ?></b></td>
                                <td class="num strict-right">₹ <?php echo number_format($c['total_amount'], 2); ?></td>
                                <td class="align-right no-export" style="padding-right: 24px;" onclick="event.stopPropagation();">
                                    <?php 
                                    $token = md5($c['id'] . $company_id . 'SuccessWorks2026');
                                    echo actionMenu($c['id'], 'delivery_challan', 'delivery_challan_new.php?id='.$c['id'], 'delivery_challan_print.php?id='.$c['id'], 'delivery_challan_new.php?duplicate='.$c['id'], $c['phone_no'] ?? '', $c['challan_no'], (float)$c['total_amount'], (string)($c['party_id'] ?? ''), $c['party_name'] ?? '', $token); 
                                    ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="am-overlay" id="amOverlay">
    <div class="am-confirm-box">
        <h3>🗑️ Delete Record?</h3>
        <p>This action cannot be undone.<br>The entry will be permanently removed.</p>
        <div class="am-confirm-actions">
            <button class="am-btn-cancel" onclick="amCloseConfirm()">Cancel</button>
            <button class="am-btn-delete" id="amConfirmBtn">Yes, Delete</button>
        </div>
    </div>
</div>

<script>
// Action Menu Engine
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

let _amId = null, _amModule = null;
function confirmDelete(id, module) {
    amCloseAll();
    _amId = id; _amModule = module;
    document.getElementById('amOverlay').classList.add('am-show');
}
function amCloseConfirm() {
    document.getElementById('amOverlay').classList.remove('am-show');
    const btn = document.getElementById('amConfirmBtn');
    btn.textContent = 'Yes, Delete'; btn.disabled = false;
    _amId = _amModule = null;
}
document.getElementById('amConfirmBtn').addEventListener('click', function () {
    if (!_amId || !_amModule) return;
    const btn = this; btn.textContent = 'Deleting…'; btn.disabled = true;

    const fd = new FormData();
    fd.append('id', _amId);
    fd.append('module', _amModule);

    fetch('delete_record.php', { method:'POST', body:fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const row = document.querySelector('tr[data-id="' + _amId + '"]');
                if (row) {
                    row.classList.add('am-deleting');
                    setTimeout(() => { row.remove(); }, 280);
                } else { location.reload(); }
                amCloseConfirm();
            } else {
                alert('Could not delete: ' + (data.error || 'Unknown error'));
                btn.textContent = 'Yes, Delete'; btn.disabled = false;
            }
        }).catch(() => {
            alert('Network error — please try again.');
            btn.textContent = 'Yes, Delete'; btn.disabled = false;
        });
});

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
    html body * { visibility: hidden !important; }
    html body table.tbl, html body table.tbl * { visibility: visible !important; }
    html body table.tbl .no-export, html body table.tbl button, html body table.tbl svg, html body table.tbl [onclick] { visibility: hidden !important; }
    html body table.tbl { position: absolute !important; left: 0 !important; top: 0 !important; width: 100% !important; background: #fff !important; }
    table.tbl th, table.tbl td { background: #fff !important; box-shadow: none !important; }
    table.tbl tr { page-break-inside: avoid; }
    table.tbl thead { display: table-header-group; }
    html, body { background: #fff !important; }
}
</style>

<!-- 🚀 UNIVERSAL WHATSAPP ENGINE INCLUDED HERE 🚀 -->
<?php include 'includes/whatsapp_engine.php'; ?>

</body>
</html>