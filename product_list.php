<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('product_costing');
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
require_once 'includes/trial_check.php';
if (!isset($_SESSION['company_id'])) {
    header('Location: select_company.php');
    exit();
}

$company_id = $_SESSION['company_id'];
$activePage = 'product_list';

// ── INLINE SVG ICONS ──
function svg($name, $size=18, $color='currentColor') {
    $icons = [
        'search'  => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>',
        'print'   => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'edit'    => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'costing' => '<path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
        'trash'   => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/>',
    ];
    $path = isset($icons[$name]) ? $icons[$name] : '';
    return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="'.htmlspecialchars($color).'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;vertical-align:middle;min-width:'.$size.'px;">'.$path.'</svg>';
}

// 🚀 REWRITTEN TO USE 3-DOT ACTION MENU (Matches Sales List)
function actionMenu(int $id, string $itemName): string
{
    $editUrl = "product_costing.php?item_id={$id}";

    $opts = [];
    $opts[] = "<a class='am-item am-safe-item' href='" . htmlspecialchars($editUrl) . "' onclick='event.stopPropagation()'>" . svg('edit',16,'#3b82f6') . "<span>View / Edit</span></a>";
    $opts[] = "<div class='am-divider'></div>";
    $opts[] = "<button type='button' class='am-item am-safe-item am-delete' onclick=\"event.stopPropagation();confirmDelete({$id},'mfg_dept')\" style='color:#ef4444;'>" . svg('trash',16,'#ef4444') . "<span>Delete</span></button>";

    $items = implode("\n", $opts);

    return <<<HTML
<div class="am-wrap" onclick="event.stopPropagation()">
    <button type="button" class="am-trigger" onclick="event.stopPropagation();toggleMenu(this)" title="More actions">⋮</button>
    <div class="am-dropdown">
        {$items}
    </div>
</div>
HTML;
}

// 🚀 Self-healing database schema updates for costing columns
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS costing_history (
        id INT AUTO_INCREMENT PRIMARY KEY, company_id INT NOT NULL, item_id INT NOT NULL,
        cost_type VARCHAR(50) NOT NULL, output_qty DECIMAL(14,2) NOT NULL DEFAULT 1,
        per_unit_cost DECIMAL(14,2) NOT NULL DEFAULT 0, total_cost DECIMAL(14,2) NOT NULL DEFAULT 0,
        total_discount DECIMAL(14,2) NOT NULL DEFAULT 0,
        costing_date DATE NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_item (item_id), INDEX idx_company (company_id))");
    $pdo->exec("ALTER TABLE costing_history ADD COLUMN total_discount DECIMAL(14,2) NOT NULL DEFAULT 0");
} catch (Exception $e) {}
try { $pdo->exec("ALTER TABLE items ADD COLUMN costing_discount DECIMAL(14,2) NOT NULL DEFAULT 0"); } catch (Exception $e) {}
try { $pdo->exec("ALTER TABLE items ADD COLUMN costing_amount DECIMAL(14,2) NOT NULL DEFAULT 0"); } catch (Exception $e) {}
// 🚀 FIX: this page's own query below needs dept_type — self-heal it here
// too instead of relying on product_costing.php/sidebar.php having run first.
try { $pdo->exec("ALTER TABLE departments ADD COLUMN dept_type VARCHAR(30) NOT NULL DEFAULT 'regular'"); } catch (Exception $e) {}
// 🚀 FIX: damage_qty is read by the stock-deduction formula in items.php /
// product_costing.php that this page's data indirectly depends on.
try { $pdo->exec("ALTER TABLE production_items ADD COLUMN damage_qty DECIMAL(14,2) NOT NULL DEFAULT 0"); } catch (Exception $e) {}

// 🚀 FETCH MANUFACTURING DEPARTMENTS
// 🚀 FIX: wrapped in try/catch — a missing column here previously threw an
// uncaught PDOException and 500'd the whole page instead of degrading gracefully.
$items = [];
try {
    $stmt = $pdo->prepare("SELECT d.id, d.department_name AS item_name, d.created_at,
            COALESCE(
                (SELECT ch.costing_date FROM costing_history ch WHERE ch.item_id = d.id AND ch.company_id = d.company_id ORDER BY ch.id DESC LIMIT 1),
                DATE(d.created_at),
                CURDATE()
            ) AS costing_date
        FROM departments d
        WHERE d.company_id = ? 
          AND d.dept_type = 'manufacturing'
        ORDER BY d.department_name ASC");
    $stmt->execute([$company_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $items = [];
}

$totalStockValue = 0; $lowStockCount = 0; $totalItems = count($items);

$costingItemsMap = [];
if (!empty($items)) {
    try {
        $ciStmt = $pdo->prepare("SELECT ci.costing_history_id, ch.item_id AS product_id, ci.item_name, ci.qty, ci.unit, ci.rate, COALESCE(ci.discount, 0) AS discount, ci.amount
            FROM costing_items ci
            JOIN costing_history ch ON ci.costing_history_id = ch.id
            JOIN (
                SELECT item_id, MAX(id) as max_id 
                FROM costing_history 
                WHERE company_id = ? 
                GROUP BY item_id
            ) latest ON ch.item_id = latest.item_id AND ch.id = latest.max_id
            WHERE ch.company_id = ?
            ORDER BY ci.id ASC");
        $ciStmt->execute([$company_id, $company_id]);
        $rawCi = $ciStmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rawCi as $r) {
            $costingItemsMap[$r['product_id']][] = $r;
        }
    } catch (Exception $e) {}
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Product List — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css?v=<?php echo file_exists('app-layout.css') ? filemtime('app-layout.css') : time(); ?>" rel="stylesheet">
<link rel="stylesheet" href="print-styles.css" media="print">
<style>
    .product-list-grid { display:grid; grid-template-columns: 340px minmax(0,1fr); gap:20px; }
    .product-list-panel, .product-detail-panel { background:#fff; border:1px solid var(--border); border-radius:14px; overflow:hidden; }
    .product-list-toolbar { display:flex; align-items:center; gap:10px; padding:14px 16px; border-bottom:1px solid var(--border); background:#f8fafc; }
    .product-list-toolbar input { flex:1; border:1px solid #d8dfec; border-radius:10px; padding:10px 12px; outline:none; background:#fff; }
    .product-list-toolbar button { border:1px solid #d8dfec; background:#fff; border-radius:10px; padding:10px 14px; cursor:pointer; color:#334155; font-weight:700; }
    .product-summary-row { display:flex; gap:10px; padding:12px 16px; border-bottom:1px solid #f1f5f9; background:#fafbfc; }
    .product-summary-card { flex:1; text-align:center; padding:12px 10px; border:1px solid #e2e8f0; border-radius:10px; }
    .product-summary-card .label { display:block; font-size:10px; color:#64748b; text-transform:uppercase; letter-spacing:.4px; margin-bottom:4px; }
    .product-summary-card .value { font-size:16px; font-weight:800; color:#0f172a; }
    .product-items { max-height: calc(100vh - 220px); overflow-y:auto; }
    .product-item { display:flex; justify-content:space-between; align-items:center; gap:12px; padding:14px 16px; border-bottom:1px solid #f1f5f9; cursor:pointer; transition:background .15s; }
    .product-item:hover { background:#f8fafc; }
    .product-item.active { background:#eff6ff; }
    .product-item-name { font-weight:700; color:#0f172a; }
    .product-item-meta { text-align:right; font-size:13px; color:#64748b; }
    .product-detail-header { padding:20px 24px; border-bottom:1px solid #f1f5f9; display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; }
    .product-detail-title { font-size:20px; font-weight:800; color:#0f172a; margin:0; }
    .product-detail-meta { display:grid; grid-template-columns: 1fr 1fr; gap:14px; width:100%; max-width:520px; }
    .product-detail-card { background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:16px; }
    .product-detail-card strong { display:block; font-size:13px; color:#0f172a; margin-bottom:6px; }
    .product-detail-card span { color:#64748b; font-size:13px; }
    .product-detail-actions { padding:20px 24px; display:flex; gap:12px; flex-wrap:wrap; }
    .product-detail-actions a, .product-detail-actions button { border-radius:10px; padding:12px 18px; font-size:14px; font-weight:700; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:8px; }
    .btn-light { background:#fff; border:1px solid #d8dfec; color:#334155; }
    .btn-primary { background:var(--blue); border:none; color:#fff; }
    .product-detail-note { padding:0 24px 24px; color:#64748b; font-size:13px; line-height:1.6; }
    .stat-card { background:#fff; border:1px solid #e2e8f0; border-radius:12px; padding:20px; margin-bottom:18px; }
    .stat-label { font-size:12px; font-weight:700; color:#64748b; margin-bottom:6px; }
    .stat-value { font-size:28px; font-weight:800; color:#0f172a; margin-bottom:10px; }
    .stat-sub { display:flex; gap:18px; font-size:13px; color:#475569; }
    .trans-toolbar { display:flex; align-items:center; gap:10px; padding:14px 18px; border-bottom:1px solid #f1f5f9; background:#fff; }
    .trans-title-lbl { flex:1; font-size:14px; font-weight:800; color:#0f172a; }
    .tb-btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; border:1.5px solid #e2e8f0; border-radius:10px; background:#fff; color:#475569; padding:10px 14px; font-size:13px; cursor:pointer; }
    .tb-btn:hover { border-color:#2563eb; color:#2563eb; }
    .tb-btn.xls-btn { background:#22c55e; border-color:#22c55e; color:#fff; }
    .tb-btn.xls-btn:hover { background:#16a34a; border-color:#16a34a; color:#fff; }
    .trans-search-bar { padding:14px 18px; border-bottom:1px solid #f1f5f9; background:#f8fafc; }
    .trans-search-bar input { width:100%; padding:12px 14px; border:1.5px solid #e2e8f0; border-radius:10px; outline:none; font-size:13px; }
    .table-responsive { width:100%; overflow-x:auto; padding:18px; }
    .tbl { width:100%; border-collapse:collapse; min-width:760px; }
    .tbl th, .tbl td { border:1px solid #e2e8f0; padding:14px 12px; text-align:left; vertical-align:middle !important; }
    .tbl th { background:#f8fafc; color:#334155; font-size:12px; font-weight:700; text-transform:uppercase; }
    .tbl tr:hover { background:#f7fbff; }
    .empty-big { text-align:center; padding:40px 0; color:#64748b; }

    /* 🚀 THE IMPENETRABLE ACTION MENU SHIELD (Matches Sales List) */
    .am-wrap { position:relative; display:flex; align-items:center; justify-content:center; width:100%; }
    .am-trigger { background:none; border:none; color:#64748b; cursor:pointer; width:34px; height:34px; display:flex; align-items:center; justify-content:center; border-radius:6px; transition:background 0.15s; padding:0; margin:0 auto; font-size:22px; font-weight:700;}
    .am-trigger:hover { background:#f1f5f9; color:#0f172a; }
    .am-dropdown {
        display:none; position:fixed; z-index:99999;
        background:#fff; border:1px solid #e8edf3; border-radius:10px;
        box-shadow:0 8px 24px rgba(0,0,0,0.13);
        min-width:180px; width:max-content; padding:4px 0;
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
    .col-action { text-align: center !important; width: 64px; }

    @media (max-width: 960px) { .product-list-grid { grid-template-columns: 1fr; } .product-detail-meta { grid-template-columns: 1fr; } }
</style>
<script src="export-toolbar.js"></script>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Product List</div>
            <div class="topbar-actions">
                <a href="product_costing.php?hide_list=1" class="btn btn-blue">+ Add Costing</a>
            </div>
        </div>
        <div class="content">
            <div class="stat-card">
                <div class="stat-label">Product Summary</div>
                <div class="stat-value" id="summaryStockValue">₹ <?php echo number_format($totalStockValue, 2); ?></div>
                <div class="stat-sub">
                    <span><strong id="summaryProductCount"><?php echo $totalItems; ?></strong> products</span>
                    <span><strong id="summaryLowStockCount"><?php echo $lowStockCount; ?></strong> low stock</span>
                </div>
            </div>

            <div class="card" style="padding:0; overflow:hidden;">
                <div class="trans-toolbar">
                    <span class="trans-title-lbl">Products</span>
                    <button class="tb-btn" title="Search" onclick="toggleSearch()">🔍</button>
                    <button class="tb-btn" type="button" onclick="applyFilter()">Search</button>
                    <button class="tb-btn xls-btn" type="button" onclick="exportTableToExcel('productListTable','Product_List')">Excel</button>
                    <button class="tb-btn" type="button" onclick="window.print()"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;vertical-align:-3px;margin-right:4px;"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>Print</button>
                    <button class="tb-btn" type="button" onclick="window.location.href='product_costing.php?hide_list=1'">+ Costing</button>
                </div>
                <div class="trans-search-bar" style="display:block;">
                    <input type="text" id="itemSearchInput" placeholder="Search department name" oninput="applyFilter()">
                </div>
                <?php if (empty($items)): ?>
                    <div class="empty-big" style="padding:48px 24px;">
                        <h2 style="margin:0 0 8px 0; font-size:20px; color:#0f172a;">No departments yet</h2>
                        <p style="margin:0 0 18px 0; color:#64748b;">You haven't added any departments. Add your first department or create a costing to get started.</p>
                        <div style="display:flex;gap:12px;justify-content:center;margin-top:10px;">
                            <button type="button" onclick="window.openMfgAddDeptModal()" class="tb-btn" style="background:#2563eb;color:#fff;border:none;">+ Add Department</button>
                            <a href="product_costing.php?hide_list=1" class="tb-btn">+ Add Costing</a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="tbl" id="productListTable">
                            <thead>
                                <tr>
                                    <th style="width:60px;">S.No</th>
                                    <th>Department Name</th>
                                    <th>Date</th>
                                    <th class="col-action no-export" style="text-align:right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $sno = 1; 
                                foreach ($items as $it): 
                                    $pId = (int)$it['id'];
                                    $rawDate = !empty($it['costing_date']) ? $it['costing_date'] : (!empty($it['created_at']) ? $it['created_at'] : null);
                                    $pDate = !empty($rawDate) ? date('d-m-Y', strtotime($rawDate)) : date('d-m-Y');
                                ?>
                                    <tr class="product-row" data-id="<?php echo $pId; ?>" onclick="window.location.href='product_costing.php?item_id=<?php echo $pId; ?>'" style="cursor:pointer;">
                                        <td><?php echo $sno++; ?></td>
                                        <td><b><?php echo htmlspecialchars($it['item_name']); ?></b></td>
                                        <td><?php echo htmlspecialchars($pDate); ?></td>
                                        <td class="col-action no-export" onclick="event.stopPropagation();" style="text-align:right;">
                                            <?php echo actionMenu($pId, $it['item_name']); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <tr id="productListEmptyRow" style="display:none;">
                                    <td colspan="4" class="product-list-empty" style="text-align:center; padding: 20px; color: #64748b;">Type a department name to search.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- 🚀 CONFIRMATION DELETE OVERLAY -->
<div class="am-overlay" id="amOverlay">
    <div class="am-confirm-box">
        <h3>Delete Product?</h3>
        <p>Are you sure you want to delete this product? This action cannot be undone.</p>
        <div class="am-confirm-actions">
            <button type="button" class="am-btn-cancel" onclick="amCloseConfirm()">Cancel</button>
            <button type="button" class="am-btn-delete" id="amConfirmBtn">Yes, Delete</button>
        </div>
    </div>
</div>

<script>
function applyFilter() {
    const q = document.getElementById('itemSearchInput').value.trim().toLowerCase();
    const rows = document.querySelectorAll('#productListTable tbody tr.product-row');
    const emptyRow = document.getElementById('productListEmptyRow');
    let visibleCount = 0;

    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        const match = q.length === 0 || text.includes(q);
        row.style.display = match ? 'table-row' : 'none';
        if (match) visibleCount += 1;
    });

    if (emptyRow) {
        const showEmpty = visibleCount === 0;
        emptyRow.style.display = showEmpty ? 'table-row' : 'none';
        emptyRow.querySelector('td').textContent = q.length === 0
            ? 'Start typing a product name to find and use it in costing.'
            : 'No matching products found.';
    }
}

function toggleSearch() {
    document.getElementById('itemSearchInput').focus();
}

// 🚀 ACTION MENU DROPDOWN ENGINE (Matches Sales List)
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

    const ddWidth  = ddRect.width  || 180;
    const ddHeight = ddRect.height || 140;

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
</script>
</body>
</html>