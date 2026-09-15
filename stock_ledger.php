<?php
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

$user_id = $_SESSION['user_id'];
$company_id = $_SESSION['company_id'];
$activePage = 'items';
$currentPage = 'stock_ledger.php';

// ── Date Range Filter ──
$preset = $_GET['preset'] ?? 'this_month';
$today = date('Y-m-d');

switch ($preset) {
    case 'today':
        $from = $today;
        $to = $today;
        break;
    case 'this_week':
        $from = date('Y-m-d', strtotime('monday this week'));
        $to = $today;
        break;
    case 'last_month':
        $from = date('Y-m-01', strtotime('first day of last month'));
        $to = date('Y-m-t', strtotime('last day of last month'));
        break;
    case 'this_quarter':
        $month = (int)date('m');
        $quarterMonth = floor(($month - 1) / 3) * 3 + 1;
        $from = date('Y') . '-' . str_pad($quarterMonth, 2, '0', STR_PAD_LEFT) . '-01';
        $to = $today;
        break;
    case 'this_year':
        $from = date('Y-01-01');
        $to = $today;
        break;
    case 'this_fy':
        $month = (int)date('m');
        $year = (int)date('Y');
        $fyStartYear = ($month < 4) ? $year - 1 : $year;
        $from = $fyStartYear . '-04-01';
        $to = $today;
        break;
    case 'custom':
        $from = $_GET['from'] ?? date('Y-m-01');
        $to = $_GET['to'] ?? $today;
        break;
    case 'this_month':
    default:
        $preset = 'this_month';
        $from = date('Y-m-01');
        $to = $today;
        break;
}

if (!strtotime($from)) $from = date('Y-m-01');
if (!strtotime($to)) $to = $today;
if (strtotime($from) > strtotime($to)) { $tmp = $from; $from = $to; $to = $tmp; }

// ── Fetch Items List ──
$items = [];
try {
    $stmt = $pdo->prepare("SELECT id, item_name, item_code, unit, sale_price, purchase_price, opening_qty, min_stock, item_type FROM items WHERE company_id = ? ORDER BY item_name ASC");
    $stmt->execute([$company_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $items = [];
}

$selectedItemId = isset($_GET['item_id']) ? (int)$_GET['item_id'] : (!empty($items) ? (int)$items[0]['id'] : 0);
$selectedItem = null;

if ($selectedItemId > 0) {
    foreach ($items as $it) {
        if ($it['id'] == $selectedItemId) {
            $selectedItem = $it;
            break;
        }
    }
}

$movements = [];
$openingStockQty = 0;
$totalInwardQty = 0;
$totalOutwardQty = 0;
$closingStockQty = 0;

if ($selectedItem) {
    $openingQtyBase = (float)($selectedItem['opening_qty'] ?? 0);

    // Opening Stock before $from date
    try {
        $pBefore = $pdo->prepare("SELECT COALESCE(SUM(pi.qty),0) FROM purchase_items pi JOIN purchases p ON pi.purchase_id = p.id WHERE pi.item_id = ? AND p.company_id = ? AND p.bill_date < ?");
        $pBefore->execute([$selectedItemId, $company_id, $from]);
        $purchBefore = (float)$pBefore->fetchColumn();

        $sBefore = $pdo->prepare("SELECT COALESCE(SUM(si.qty),0) FROM sale_items si JOIN sales s ON si.sale_id = s.id WHERE si.item_id = ? AND s.company_id = ? AND s.invoice_date < ?");
        $sBefore->execute([$selectedItemId, $company_id, $from]);
        $salesBefore = (float)$sBefore->fetchColumn();

        $crBefore = 0;
        try {
            $cr = $pdo->prepare("SELECT COALESCE(SUM(cni.qty),0) FROM credit_note_items cni JOIN credit_notes cn ON cni.credit_note_id = cn.id WHERE cni.item_id = ? AND cn.company_id = ? AND cn.return_date < ?");
            $cr->execute([$selectedItemId, $company_id, $from]);
            $crBefore = (float)$cr->fetchColumn();
        } catch (Exception $e) {}

        $drBefore = 0;
        try {
            $dr = $pdo->prepare("SELECT COALESCE(SUM(dni.qty),0) FROM debit_note_items dni JOIN debit_notes dn ON dni.debit_note_id = dn.id WHERE dni.item_id = ? AND dn.company_id = ? AND dn.return_date < ?");
            $dr->execute([$selectedItemId, $company_id, $from]);
            $drBefore = (float)$dr->fetchColumn();
        } catch (Exception $e) {}

        $openingStockQty = $openingQtyBase + $purchBefore - $salesBefore + $crBefore - $drBefore;
    } catch (Exception $e) {
        $openingStockQty = $openingQtyBase;
    }

    // Fetch movements in date range
    $rawMovements = [];

    // 1. Purchases (IN)
    try {
        $q = $pdo->prepare("
            SELECT p.bill_date AS m_date, 'Purchase Bill' AS m_type, p.bill_number AS m_ref,
                   pt.party_name AS party_details, pi.qty AS in_qty, 0 AS out_qty,
                   pi.price_per_unit AS unit_rate, (pi.qty * pi.price_per_unit) AS total_val,
                   'purchase_bills_list.php' AS link_page
            FROM purchase_items pi
            JOIN purchases p ON pi.purchase_id = p.id
            LEFT JOIN parties pt ON p.party_id = pt.id
            WHERE pi.item_id = ? AND p.company_id = ? AND p.bill_date BETWEEN ? AND ?
        ");
        $q->execute([$selectedItemId, $company_id, $from, $to]);
        $rawMovements = array_merge($rawMovements, $q->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) {}

    // 2. Sales (OUT)
    try {
        $q = $pdo->prepare("
            SELECT s.invoice_date AS m_date, 'Sale Invoice' AS m_type, s.invoice_number AS m_ref,
                   pt.party_name AS party_details, 0 AS in_qty, si.qty AS out_qty,
                   si.price_per_unit AS unit_rate, (si.qty * si.price_per_unit) AS total_val,
                   'sales_list.php' AS link_page
            FROM sale_items si
            JOIN sales s ON si.sale_id = s.id
            LEFT JOIN parties pt ON s.party_id = pt.id
            WHERE si.item_id = ? AND s.company_id = ? AND s.invoice_date BETWEEN ? AND ?
        ");
        $q->execute([$selectedItemId, $company_id, $from, $to]);
        $rawMovements = array_merge($rawMovements, $q->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) {}

    // 3. Credit Notes / Sales Return (IN)
    try {
        $q = $pdo->prepare("
            SELECT cn.return_date AS m_date, 'Sales Return (CN)' AS m_type, cn.return_no AS m_ref,
                   pt.party_name AS party_details, cni.qty AS in_qty, 0 AS out_qty,
                   cni.price_per_unit AS unit_rate, (cni.qty * cni.price_per_unit) AS total_val,
                   'credit_notes_list.php' AS link_page
            FROM credit_note_items cni
            JOIN credit_notes cn ON cni.credit_note_id = cn.id
            LEFT JOIN parties pt ON cn.party_id = pt.id
            WHERE cni.item_id = ? AND cn.company_id = ? AND cn.return_date BETWEEN ? AND ?
        ");
        $q->execute([$selectedItemId, $company_id, $from, $to]);
        $rawMovements = array_merge($rawMovements, $q->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) {}

    // 4. Debit Notes / Purchase Return (OUT)
    try {
        $q = $pdo->prepare("
            SELECT dn.return_date AS m_date, 'Purchase Return (DN)' AS m_type, dn.return_no AS m_ref,
                   pt.party_name AS party_details, 0 AS in_qty, dni.qty AS out_qty,
                   dni.price_per_unit AS unit_rate, (dni.qty * dni.price_per_unit) AS total_val,
                   'debit_notes_list.php' AS link_page
            FROM debit_note_items dni
            JOIN debit_notes dn ON dni.debit_note_id = dn.id
            LEFT JOIN parties pt ON dn.party_id = pt.id
            WHERE dni.item_id = ? AND dn.company_id = ? AND dn.return_date BETWEEN ? AND ?
        ");
        $q->execute([$selectedItemId, $company_id, $from, $to]);
        $rawMovements = array_merge($rawMovements, $q->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) {}

    // 5. Godown Transfers
    try {
        $q = $pdo->prepare("
            SELECT transfer_date AS m_date, 'Godown Transfer' AS m_type, transfer_no AS m_ref,
                   CONCAT(from_godown, ' ➔ ', to_godown) AS party_details, 0 AS in_qty, qty AS out_qty,
                   0 AS unit_rate, 0 AS total_val,
                   'godown_transfer.php' AS link_page
            FROM godown_transfers
            WHERE item_id = ? AND company_id = ? AND transfer_date BETWEEN ? AND ?
        ");
        $q->execute([$selectedItemId, $company_id, $from, $to]);
        $rawMovements = array_merge($rawMovements, $q->fetchAll(PDO::FETCH_ASSOC));
    } catch (Exception $e) {}

    // Sort by date ascending
    usort($rawMovements, function($a, $b) {
        return strcmp($a['m_date'], $b['m_date']);
    });

    $runningStock = $openingStockQty;
    foreach ($rawMovements as $m) {
        $inQ = (float)$m['in_qty'];
        $outQ = (float)$m['out_qty'];
        $totalInwardQty += $inQ;
        $totalOutwardQty += $outQ;
        $runningStock += ($inQ - $outQ);
        $m['running_stock'] = $runningStock;
        $movements[] = $m;
    }
    $closingStockQty = $runningStock;
}

$unitPrice = (float)($selectedItem['purchase_price'] ?? 0);
$stockValuation = $closingStockQty * $unitPrice;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stock Ledger — <?php echo htmlspecialchars($selectedItem['item_name'] ?? 'ERP'); ?></title>
    <link href="theme.css?v=2" rel="stylesheet">
    <link href="app-layout.css" rel="stylesheet">
    <link rel="stylesheet" href="print-styles.css" media="print">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <style>
        .ledger-container { max-width: 1300px; margin: 0 auto; padding: 20px; }
        .card-stat { background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; padding: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .grid-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .stat-label { font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-val { font-size: 22px; font-weight: 700; color: #0f172a; margin-top: 4px; }
        .item-hero { background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #fff; border-radius: 14px; padding: 24px; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(15,23,42,0.15); }
        .item-title { font-size: 24px; font-weight: 800; letter-spacing: -0.5px; }
        .item-meta { display: flex; flex-wrap: wrap; gap: 20px; margin-top: 12px; font-size: 13px; color: #cbd5e1; }
        .item-meta span { display: flex; align-items: center; gap: 6px; }
        .filter-bar { background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; padding: 14px 18px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 20px; }
        .stock-table { width: 100%; border-collapse: separate; border-spacing: 0; background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; overflow: hidden; }
        .stock-table th { background: #f8fafc; color: #475569; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; padding: 14px 16px; border-bottom: 1px solid var(--border, #e2e8f0); text-align: left; }
        .stock-table td { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 13.5px; color: #1e293b; }
        .stock-table tr:hover td { background: #f8fafc; }
        .stock-table tr:last-child td { border-bottom: none; }
        .btn-act { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s; border: none; text-decoration: none; }
        .btn-primary { background: #3b82f6; color: #fff; }
        .btn-primary:hover { background: #2563eb; }
        .btn-outline { background: transparent; border: 1px solid var(--border, #cbd5e1); color: #475569; }
        .btn-outline:hover { background: #f8fafc; }
        .m-badge { display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .mb-purch { background: #dcfce7; color: #166534; }
        .mb-sale { background: #fee2e2; color: #991b1b; }
        .mb-return { background: #e0e7ff; color: #3730a3; }
        .mb-transfer { background: #fef3c7; color: #92400e; }
        @media print {
            .app-sidebar, .filter-bar, .no-print, header, .sb-main { display: none !important; }
            .ledger-container { max-width: 100%; padding: 0; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body>
<div class="app-layout">
    <?php include 'includes/sidebar.php'; ?>
    <div class="app-main">
        <div class="ledger-container">
            
            <!-- Page Header -->
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;" class="no-print">
                <div>
                    <h1 style="font-size:22px; font-weight:800; color:var(--text, #0f172a); margin:0;">📦 Stock Movement Ledger</h1>
                    <p style="font-size:13px; color:#64748b; margin:4px 0 0 0;">Item-wise inward, outward, returns and physical stock audit trail</p>
                </div>
                <div style="display:flex; gap:10px;">
                    <button onclick="window.print()" class="btn-act btn-outline"><i class="ph ph-printer"></i> Print Stock Sheet</button>
                    <a href="items.php" class="btn-act btn-primary"><i class="ph ph-list"></i> Items Master</a>
                </div>
            </div>

            <!-- Filter Controls -->
            <div class="filter-bar no-print">
                <form method="GET" action="stock_ledger.php" style="display:flex; flex-wrap:wrap; align-items:center; gap:12px; width:100%;">
                    
                    <!-- Item Selector -->
                    <div style="flex: 2; min-width: 250px;">
                        <label style="font-size:11px; font-weight:700; color:#64748b; display:block; margin-bottom:4px;">SELECT ITEM</label>
                        <select name="item_id" onchange="this.form.submit()" style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; font-weight:600; font-size:13.5px; background:var(--card-bg, #fff);">
                            <?php if (empty($items)): ?>
                                <option value="">No items found</option>
                            <?php endif; ?>
                            <?php foreach ($items as $it): ?>
                                <option value="<?php echo $it['id']; ?>" <?php echo ($it['id'] == $selectedItemId) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($it['item_name']); ?> <?php echo !empty($it['item_code']) ? '('.htmlspecialchars($it['item_code']).')' : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Period Filter -->
                    <div style="flex: 1; min-width: 150px;">
                        <label style="font-size:11px; font-weight:700; color:#64748b; display:block; margin-bottom:4px;">PERIOD</label>
                        <select name="preset" onchange="this.form.submit()" style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; font-weight:600; font-size:13.5px; background:var(--card-bg, #fff);">
                            <option value="today" <?php echo $preset==='today'?'selected':''; ?>>Today</option>
                            <option value="this_week" <?php echo $preset==='this_week'?'selected':''; ?>>This Week</option>
                            <option value="this_month" <?php echo $preset==='this_month'?'selected':''; ?>>This Month</option>
                            <option value="last_month" <?php echo $preset==='last_month'?'selected':''; ?>>Last Month</option>
                            <option value="this_quarter" <?php echo $preset==='this_quarter'?'selected':''; ?>>This Quarter</option>
                            <option value="this_fy" <?php echo $preset==='this_fy'?'selected':''; ?>>This Financial Year</option>
                            <option value="custom" <?php echo $preset==='custom'?'selected':''; ?>>Custom Range</option>
                        </select>
                    </div>

                    <!-- Date Range Inputs -->
                    <div style="display:flex; gap:8px; align-items:flex-end;">
                        <div>
                            <label style="font-size:11px; font-weight:700; color:#64748b; display:block; margin-bottom:4px;">FROM</label>
                            <input type="date" name="from" value="<?php echo htmlspecialchars($from); ?>" style="height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 10px; font-size:13px;">
                        </div>
                        <div>
                            <label style="font-size:11px; font-weight:700; color:#64748b; display:block; margin-bottom:4px;">TO</label>
                            <input type="date" name="to" value="<?php echo htmlspecialchars($to); ?>" style="height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 10px; font-size:13px;">
                        </div>
                        <button type="submit" class="btn-act btn-primary" style="height:40px;"><i class="ph ph-magnifying-glass"></i> View</button>
                    </div>
                </form>
            </div>

            <?php if ($selectedItem): ?>
            <!-- Item Details Hero Card -->
            <div class="item-hero">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:16px;">
                    <div>
                        <span style="font-size:11px; font-weight:700; background:rgba(255,255,255,0.2); padding:3px 10px; border-radius:20px; text-transform:uppercase; letter-spacing:0.5px;">
                            <?php echo htmlspecialchars($selectedItem['item_type'] ?: 'Standard Product'); ?>
                        </span>
                        <div class="item-title" style="margin-top:8px;"><?php echo htmlspecialchars($selectedItem['item_name']); ?></div>
                        <div class="item-meta">
                            <?php if (!empty($selectedItem['item_code'])): ?>
                                <span><i class="ph ph-barcode"></i> Code: <?php echo htmlspecialchars($selectedItem['item_code']); ?></span>
                            <?php endif; ?>
                            <span><i class="ph ph-scales"></i> Unit: <?php echo htmlspecialchars($selectedItem['unit'] ?: 'PCS'); ?></span>
                            <span><i class="ph ph-tag"></i> Sale Price: ₹<?php echo number_format((float)$selectedItem['sale_price'], 2); ?></span>
                            <span><i class="ph ph-shopping-bag"></i> Purchase Cost: ₹<?php echo number_format((float)$selectedItem['purchase_price'], 2); ?></span>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:12px; color:#94a3b8; text-transform:uppercase; font-weight:600;">Stock Valuation</div>
                        <div style="font-size:28px; font-weight:900; color:#38bdf8; margin-top:4px;">
                            ₹<?php echo number_format($stockValuation, 2); ?>
                        </div>
                        <div style="font-size:12px; color:#cbd5e1; margin-top:4px;">
                            Closing Qty: <strong><?php echo number_format($closingStockQty, 2); ?> <?php echo htmlspecialchars($selectedItem['unit'] ?: 'PCS'); ?></strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KPI Metric Cards -->
            <div class="grid-stats">
                <div class="card-stat">
                    <div class="stat-label">Opening Stock</div>
                    <div class="stat-val" style="color:#0f172a;">
                        <?php echo number_format($openingStockQty, 2); ?> <span style="font-size:13px; color:#64748b;"><?php echo htmlspecialchars($selectedItem['unit'] ?: 'PCS'); ?></span>
                    </div>
                    <div style="font-size:11.5px; color:#94a3b8; margin-top:4px;">Before <?php echo date('d M Y', strtotime($from)); ?></div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">Total Inward (IN +)</div>
                    <div class="stat-val" style="color:#16a34a;">
                        +<?php echo number_format($totalInwardQty, 2); ?> <span style="font-size:13px; color:#64748b;"><?php echo htmlspecialchars($selectedItem['unit'] ?: 'PCS'); ?></span>
                    </div>
                    <div style="font-size:11.5px; color:#94a3b8; margin-top:4px;">Purchases &amp; Returns In</div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">Total Outward (OUT -)</div>
                    <div class="stat-val" style="color:#dc2626;">
                        -<?php echo number_format($totalOutwardQty, 2); ?> <span style="font-size:13px; color:#64748b;"><?php echo htmlspecialchars($selectedItem['unit'] ?: 'PCS'); ?></span>
                    </div>
                    <div style="font-size:11.5px; color:#94a3b8; margin-top:4px;">Sales &amp; Dispatches</div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">Closing Balance Stock</div>
                    <div class="stat-val" style="color:<?php echo $closingStockQty < (float)($selectedItem['min_stock'] ?? 0) ? '#dc2626' : '#2563eb'; ?>;">
                        <?php echo number_format($closingStockQty, 2); ?> <span style="font-size:13px; color:#64748b;"><?php echo htmlspecialchars($selectedItem['unit'] ?: 'PCS'); ?></span>
                    </div>
                    <div style="font-size:11.5px; color:#94a3b8; margin-top:4px;">
                        <?php if ($closingStockQty <= (float)($selectedItem['min_stock'] ?? 0)): ?>
                            <span style="color:#dc2626; font-weight:700;">⚠️ Low Stock Alert</span>
                        <?php else: ?>
                            <span>Healthy Stock</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Movements Table -->
            <div style="background:var(--card-bg, #fff); border-radius:12px; overflow:hidden; border:1px solid var(--border, #e2e8f0);">
                <div style="padding:16px 20px; border-bottom:1px solid var(--border, #e2e8f0); display:flex; justify-content:space-between; align-items:center;">
                    <div style="font-size:15px; font-weight:700; color:#0f172a;">
                        Stock Movement Timeline: <span style="color:#3b82f6;"><?php echo date('d M Y', strtotime($from)); ?></span> to <span style="color:#3b82f6;"><?php echo date('d M Y', strtotime($to)); ?></span>
                    </div>
                    <div style="font-size:12px; color:#64748b;">Total Movements: <strong><?php echo count($movements) + 1; ?></strong></div>
                </div>

                <div style="overflow-x:auto;">
                    <table class="stock-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Movement Type</th>
                                <th>Voucher / Ref #</th>
                                <th>Party / Source / Godown</th>
                                <th style="text-align:right;">Inward Qty (+)</th>
                                <th style="text-align:right;">Outward Qty (-)</th>
                                <th style="text-align:right;">Balance Stock</th>
                                <th style="text-align:right;">Unit Rate</th>
                                <th style="text-align:right;">Movement Value</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Opening Row -->
                            <tr style="background:#f8fafc; font-weight:700;">
                                <td><?php echo date('d-m-Y', strtotime($from)); ?></td>
                                <td><span class="m-badge" style="background:#e2e8f0; color:#334155;">OPENING</span></td>
                                <td>—</td>
                                <td>Opening Stock Balance</td>
                                <td style="text-align:right; color:#16a34a;"><?php echo $openingStockQty > 0 ? number_format($openingStockQty, 2) : '—'; ?></td>
                                <td style="text-align:right; color:#dc2626;">—</td>
                                <td style="text-align:right; color:#0f172a; font-weight:800;"><?php echo number_format($openingStockQty, 2); ?> <?php echo htmlspecialchars($selectedItem['unit'] ?: 'PCS'); ?></td>
                                <td style="text-align:right;">₹<?php echo number_format($unitPrice, 2); ?></td>
                                <td style="text-align:right; font-weight:700;">₹<?php echo number_format($openingStockQty * $unitPrice, 2); ?></td>
                            </tr>

                            <?php if (empty($movements)): ?>
                            <tr>
                                <td colspan="9" style="text-align:center; padding:40px; color:#94a3b8;">
                                    <i class="ph ph-package" style="font-size:32px; display:block; margin-bottom:8px;"></i>
                                    No stock movements recorded in this period.
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($movements as $m): 
                                $bClass = 'mb-purch';
                                if ($m['m_type'] === 'Sale Invoice') $bClass = 'mb-sale';
                                elseif (strpos($m['m_type'], 'Return') !== false) $bClass = 'mb-return';
                                elseif (strpos($m['m_type'], 'Transfer') !== false) $bClass = 'mb-transfer';
                            ?>
                            <tr>
                                <td><?php echo date('d-m-Y', strtotime($m['m_date'])); ?></td>
                                <td><span class="m-badge <?php echo $bClass; ?>"><?php echo htmlspecialchars($m['m_type']); ?></span></td>
                                <td>
                                    <a href="<?php echo htmlspecialchars($m['link_page']); ?>" style="color:#3b82f6; font-weight:600; text-decoration:none;">
                                        <?php echo htmlspecialchars($m['m_ref'] ?: 'Voucher'); ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($m['party_details'] ?: '—'); ?></td>
                                <td style="text-align:right; font-weight:700; color:#16a34a;">
                                    <?php echo (float)$m['in_qty'] > 0 ? '+'.number_format($m['in_qty'], 2) : '—'; ?>
                                </td>
                                <td style="text-align:right; font-weight:700; color:#dc2626;">
                                    <?php echo (float)$m['out_qty'] > 0 ? '-'.number_format($m['out_qty'], 2) : '—'; ?>
                                </td>
                                <td style="text-align:right; font-weight:800; color:#0f172a;">
                                    <?php echo number_format($m['running_stock'], 2); ?>
                                </td>
                                <td style="text-align:right; color:#64748b;">
                                    <?php echo (float)$m['unit_rate'] > 0 ? '₹'.number_format($m['unit_rate'], 2) : '—'; ?>
                                </td>
                                <td style="text-align:right; font-weight:600;">
                                    <?php echo (float)$m['total_val'] > 0 ? '₹'.number_format($m['total_val'], 2) : '—'; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>

                            <!-- Closing Footer -->
                            <tr style="background:#f1f5f9; font-weight:800; border-top:2px solid #cbd5e1;">
                                <td colspan="4" style="text-align:right; text-transform:uppercase; font-size:12px; letter-spacing:0.5px;">Closing Stock as of <?php echo date('d M Y', strtotime($to)); ?></td>
                                <td style="text-align:right; color:#16a34a; font-size:15px;">+<?php echo number_format($totalInwardQty, 2); ?></td>
                                <td style="text-align:right; color:#dc2626; font-size:15px;">-<?php echo number_format($totalOutwardQty, 2); ?></td>
                                <td style="text-align:right; color:#2563eb; font-size:16px;">
                                    <?php echo number_format($closingStockQty, 2); ?> <?php echo htmlspecialchars($selectedItem['unit'] ?: 'PCS'); ?>
                                </td>
                                <td style="text-align:right;">₹<?php echo number_format($unitPrice, 2); ?></td>
                                <td style="text-align:right; color:#0f172a; font-size:16px;">₹<?php echo number_format($stockValuation, 2); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php else: ?>
            <div style="text-align:center; padding:80px 20px; background:var(--card-bg, #fff); border-radius:12px; border:1px solid var(--border, #e2e8f0);">
                <i class="ph ph-package" style="font-size:48px; color:#94a3b8; display:block; margin-bottom:12px;"></i>
                <h3 style="font-size:18px; font-weight:700; color:#0f172a;">No Item Selected</h3>
                <p style="font-size:13px; color:#64748b; margin-top:4px;">Please select an item from the dropdown above to view its movement history.</p>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>
</body>
</html>
