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
$activePage = 'reports';
$currentPage = 'day_book.php';

// ── Selected Date Filter ──
$selectedDate = $_GET['date'] ?? date('Y-m-d');
if (!strtotime($selectedDate)) $selectedDate = date('Y-m-d');

$typeFilter = $_GET['type'] ?? 'all';

$vouchers = [];
$totalInflow = 0;
$totalOutflow = 0;
$totalSale = 0;
$totalPurchase = 0;
$totalExpense = 0;

// 1. Sales on this date
try {
    $stmt = $pdo->prepare("
        SELECT s.id, 'Sale Invoice' AS v_type, s.invoice_number AS v_no, s.invoice_date AS v_date,
               p.party_name AS account_name, s.payment_type, s.total_amount, s.paid_amount,
               s.paid_amount AS inflow, 0 AS outflow, s.description, 'sales_list.php' AS link_page
        FROM sales s
        LEFT JOIN parties p ON s.party_id = p.id
        WHERE s.company_id = ? AND s.invoice_date = ?
    ");
    $stmt->execute([$company_id, $selectedDate]);
    $sales = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($sales as $s) {
        $totalSale += (float)$s['total_amount'];
        $totalInflow += (float)$s['inflow'];
        $vouchers[] = $s;
    }
} catch (Exception $e) {}

// 2. Payments In on this date
try {
    $stmt = $pdo->prepare("
        SELECT pi.id, 'Payment-In' AS v_type, pi.receipt_no AS v_no, pi.payment_date AS v_date,
               p.party_name AS account_name, 'Cash/Bank' AS payment_type, pi.total_received AS total_amount, pi.total_received AS paid_amount,
               pi.total_received AS inflow, 0 AS outflow, pi.description, 'payments_in_list.php' AS link_page
        FROM payments_in pi
        LEFT JOIN parties p ON pi.party_id = p.id
        WHERE pi.company_id = ? AND pi.payment_date = ?
    ");
    $stmt->execute([$company_id, $selectedDate]);
    $payIns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($payIns as $pi) {
        $totalInflow += (float)$pi['inflow'];
        $vouchers[] = $pi;
    }
} catch (Exception $e) {}

// 3. Purchases on this date
try {
    $stmt = $pdo->prepare("
        SELECT pu.id, 'Purchase Bill' AS v_type, pu.bill_number AS v_no, pu.bill_date AS v_date,
               p.party_name AS account_name, pu.payment_type, pu.total_amount, pu.paid_amount,
               0 AS inflow, pu.paid_amount AS outflow, pu.description, 'purchase_bills_list.php' AS link_page
        FROM purchases pu
        LEFT JOIN parties p ON pu.party_id = p.id
        WHERE pu.company_id = ? AND pu.bill_date = ?
    ");
    $stmt->execute([$company_id, $selectedDate]);
    $purchases = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($purchases as $pu) {
        $totalPurchase += (float)$pu['total_amount'];
        $totalOutflow += (float)$pu['outflow'];
        $vouchers[] = $pu;
    }
} catch (Exception $e) {}

// 4. Payments Out on this date
try {
    $stmt = $pdo->prepare("
        SELECT po.id, 'Payment-Out' AS v_type, po.receipt_no AS v_no, po.payment_date AS v_date,
               p.party_name AS account_name, po.payment_type, po.total_amount, po.total_amount AS paid_amount,
               0 AS inflow, po.total_amount AS outflow, po.description, 'payment_out_list.php' AS link_page
        FROM payments_out po
        LEFT JOIN parties p ON po.party_id = p.id
        WHERE po.company_id = ? AND po.payment_date = ?
    ");
    $stmt->execute([$company_id, $selectedDate]);
    $payOuts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($payOuts as $po) {
        $totalOutflow += (float)$po['outflow'];
        $vouchers[] = $po;
    }
} catch (Exception $e) {}

// 5. Expenses on this date
try {
    $stmt = $pdo->prepare("
        SELECT e.id, 'Expense' AS v_type, CONCAT('EXP-', e.id) AS v_no, e.expense_date AS v_date,
               e.expense_category AS account_name, e.payment_type, e.total_amount, e.total_amount AS paid_amount,
               0 AS inflow, e.total_amount AS outflow, e.description, 'expenses_list.php' AS link_page
        FROM expenses e
        WHERE e.company_id = ? AND e.expense_date = ?
    ");
    $stmt->execute([$company_id, $selectedDate]);
    $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($expenses as $ex) {
        $totalExpense += (float)$ex['total_amount'];
        $totalOutflow += (float)$ex['outflow'];
        $vouchers[] = $ex;
    }
} catch (Exception $e) {}

// Apply filter if selected
if ($typeFilter !== 'all') {
    $vouchers = array_filter($vouchers, function($v) use ($typeFilter) {
        if ($typeFilter === 'sales') return $v['v_type'] === 'Sale Invoice';
        if ($typeFilter === 'purchases') return $v['v_type'] === 'Purchase Bill';
        if ($typeFilter === 'payments') return in_array($v['v_type'], ['Payment-In', 'Payment-Out']);
        if ($typeFilter === 'expenses') return $v['v_type'] === 'Expense';
        return true;
    });
}

$netDayFlow = $totalInflow - $totalOutflow;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Day Book &amp; Daily Journal — ERP</title>
    <link href="theme.css?v=2" rel="stylesheet">
    <link href="app-layout.css" rel="stylesheet">
    <link rel="stylesheet" href="print-styles.css" media="print">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <style>
        .daybook-container { max-width: 1300px; margin: 0 auto; padding: 20px; }
        .grid-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .card-stat { background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; padding: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .stat-label { font-size: 11.5px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-val { font-size: 22px; font-weight: 800; color: #0f172a; margin-top: 4px; }
        .filter-bar { background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; padding: 14px 18px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 20px; }
        .day-table { width: 100%; border-collapse: separate; border-spacing: 0; background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; overflow: hidden; }
        .day-table th { background: #f8fafc; color: #475569; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; padding: 14px 16px; border-bottom: 1px solid var(--border, #e2e8f0); text-align: left; }
        .day-table td { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 13.5px; color: #1e293b; }
        .day-table tr:hover td { background: #f8fafc; }
        .day-table tr:last-child td { border-bottom: none; }
        .v-badge { display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .vb-sale { background: #e0e7ff; color: #3730a3; }
        .vb-payin { background: #dcfce7; color: #166534; }
        .vb-purch { background: #ffedd5; color: #9a3412; }
        .vb-payout { background: #fee2e2; color: #991b1b; }
        .vb-exp { background: #f3e8ff; color: #6b21a8; }
        .btn-act { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s; border: none; text-decoration: none; }
        .btn-primary { background: #3b82f6; color: #fff; }
        .btn-primary:hover { background: #2563eb; }
        @media print {
            .app-sidebar, .filter-bar, .no-print, header, .sb-main { display: none !important; }
            .daybook-container { max-width: 100%; padding: 0; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="content" style="overflow-y:auto; padding:20px 28px; height:100vh;">
            <div class="daybook-container">
            
            <!-- Header -->
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;" class="no-print">
                <div>
                    <h1 style="font-size:22px; font-weight:800; color:var(--text, #0f172a); margin:0;">📖 Day Book &amp; Daily Journal</h1>
                    <p style="font-size:13px; color:#64748b; margin:4px 0 0 0;">Unified daily financial activity log — Sales, Purchases, Receipts, Payments &amp; Expenses</p>
                </div>
                <div style="display:flex; gap:10px;">
                    <button onclick="window.print()" class="btn-act" style="background:#fff; border:1px solid #cbd5e1; color:#475569;"><i class="ph ph-printer"></i> Print Day Sheet</button>
                </div>
            </div>

            <!-- Filter Controls -->
            <div class="filter-bar no-print">
                <form method="GET" action="day_book.php" style="display:flex; flex-wrap:wrap; align-items:center; gap:14px; width:100%;">
                    
                    <!-- Date Picker -->
                    <div style="display:flex; align-items:center; gap:8px;">
                        <label style="font-size:12px; font-weight:700; color:#64748b;">DATE:</label>
                        <input type="date" name="date" value="<?php echo htmlspecialchars($selectedDate); ?>" onchange="this.form.submit()" style="height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; font-weight:700; font-size:13.5px; background:var(--card-bg, #fff);">
                    </div>

                    <!-- Quick Day Navigation -->
                    <div style="display:flex; gap:6px;">
                        <a href="day_book.php?date=<?php echo date('Y-m-d', strtotime($selectedDate . ' -1 day')); ?>" class="btn-act" style="background:#f1f5f9; color:#475569;"><i class="ph ph-caret-left"></i> Prev Day</a>
                        <a href="day_book.php?date=<?php echo date('Y-m-d'); ?>" class="btn-act" style="background:#f1f5f9; color:#475569;">Today</a>
                        <a href="day_book.php?date=<?php echo date('Y-m-d', strtotime($selectedDate . ' +1 day')); ?>" class="btn-act" style="background:#f1f5f9; color:#475569;">Next Day <i class="ph ph-caret-right"></i></a>
                    </div>

                    <!-- Type Filter -->
                    <div style="margin-left:auto; display:flex; align-items:center; gap:8px;">
                        <label style="font-size:12px; font-weight:700; color:#64748b;">VOUCHER TYPE:</label>
                        <select name="type" onchange="this.form.submit()" style="height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; font-weight:600; font-size:13px; background:var(--card-bg, #fff);">
                            <option value="all" <?php echo $typeFilter==='all'?'selected':''; ?>>All Transactions</option>
                            <option value="sales" <?php echo $typeFilter==='sales'?'selected':''; ?>>Sales Invoices Only</option>
                            <option value="purchases" <?php echo $typeFilter==='purchases'?'selected':''; ?>>Purchase Bills Only</option>
                            <option value="payments" <?php echo $typeFilter==='payments'?'selected':''; ?>>Payments In/Out Only</option>
                            <option value="expenses" <?php echo $typeFilter==='expenses'?'selected':''; ?>>Expenses Only</option>
                        </select>
                    </div>
                </form>
            </div>

            <!-- Daily KPI Cards -->
            <div class="grid-stats">
                <div class="card-stat">
                    <div class="stat-label">Total Cash/Bank Inflow</div>
                    <div class="stat-val" style="color:#16a34a;">+₹<?php echo number_format($totalInflow, 2); ?></div>
                    <div style="font-size:11.5px; color:#16a34a; margin-top:4px;">Receipts + Cash Sales</div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">Total Cash/Bank Outflow</div>
                    <div class="stat-val" style="color:#dc2626;">-₹<?php echo number_format($totalOutflow, 2); ?></div>
                    <div style="font-size:11.5px; color:#dc2626; margin-top:4px;">Payments + Expenses</div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">Net Day Cash Flow</div>
                    <div class="stat-val" style="color:<?php echo $netDayFlow >= 0 ? '#16a34a' : '#dc2626'; ?>;">
                        <?php echo $netDayFlow >= 0 ? '+₹'.number_format($netDayFlow, 2) : '-₹'.number_format(abs($netDayFlow), 2); ?>
                    </div>
                    <div style="font-size:11.5px; color:#64748b; margin-top:4px;">Inflow minus Outflow</div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">Day Gross Sales</div>
                    <div class="stat-val" style="color:#2563eb;">₹<?php echo number_format($totalSale, 2); ?></div>
                    <div style="font-size:11.5px; color:#64748b; margin-top:4px;">Total Invoiced Today</div>
                </div>
            </div>

            <!-- Day Book Table -->
            <div style="background:var(--card-bg, #fff); border-radius:12px; overflow:hidden; border:1px solid var(--border, #e2e8f0);">
                <div style="padding:16px 20px; border-bottom:1px solid var(--border, #e2e8f0); display:flex; justify-content:space-between; align-items:center;">
                    <div style="font-size:15px; font-weight:700; color:#0f172a;">
                        Day Book Entries for <span style="color:#3b82f6;"><?php echo date('d F Y (l)', strtotime($selectedDate)); ?></span>
                    </div>
                    <div style="font-size:12px; color:#64748b;">Total Vouchers: <strong><?php echo count($vouchers); ?></strong></div>
                </div>

                <div style="overflow-x:auto;">
                    <table class="day-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Voucher Type</th>
                                <th>Voucher / Ref No</th>
                                <th>Party / Account / Head</th>
                                <th>Payment Mode</th>
                                <th>Particulars / Remarks</th>
                                <th style="text-align:right;">Cash In (+)</th>
                                <th style="text-align:right;">Cash Out (-)</th>
                                <th style="text-align:right;">Voucher Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($vouchers)): ?>
                            <tr>
                                <td colspan="9" style="text-align:center; padding:40px; color:#94a3b8;">
                                    <i class="ph ph-calendar-x" style="font-size:36px; display:block; margin-bottom:8px;"></i>
                                    No transactions recorded on <?php echo date('d M Y', strtotime($selectedDate)); ?>.
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php $idx = 1; foreach ($vouchers as $v): 
                                $vClass = 'vb-sale';
                                if ($v['v_type'] === 'Payment-In') $vClass = 'vb-payin';
                                elseif ($v['v_type'] === 'Purchase Bill') $vClass = 'vb-purch';
                                elseif ($v['v_type'] === 'Payment-Out') $vClass = 'vb-payout';
                                elseif ($v['v_type'] === 'Expense') $vClass = 'vb-exp';
                            ?>
                            <tr>
                                <td style="color:#94a3b8; font-weight:600;"><?php echo $idx++; ?></td>
                                <td><span class="v-badge <?php echo $vClass; ?>"><?php echo htmlspecialchars($v['v_type']); ?></span></td>
                                <td>
                                    <a href="<?php echo htmlspecialchars($v['link_page']); ?>" style="color:#3b82f6; font-weight:600; text-decoration:none;">
                                        <?php echo htmlspecialchars($v['v_no'] ?: '#'.$v['id']); ?>
                                    </a>
                                </td>
                                <td style="font-weight:700; color:#0f172a;"><?php echo htmlspecialchars($v['account_name'] ?: 'General'); ?></td>
                                <td><span style="font-size:12px; background:#f1f5f9; padding:2px 6px; border-radius:4px; font-weight:600; color:#475569;"><?php echo htmlspecialchars($v['payment_type'] ?: 'Cash'); ?></span></td>
                                <td style="font-size:12.5px; color:#64748b;"><?php echo htmlspecialchars($v['description'] ?: '—'); ?></td>
                                
                                <td style="text-align:right; font-weight:700; color:#16a34a;">
                                    <?php echo (float)$v['inflow'] > 0 ? '+₹'.number_format($v['inflow'], 2) : '—'; ?>
                                </td>
                                
                                <td style="text-align:right; font-weight:700; color:#dc2626;">
                                    <?php echo (float)$v['outflow'] > 0 ? '-₹'.number_format($v['outflow'], 2) : '—'; ?>
                                </td>

                                <td style="text-align:right; font-weight:800; color:#0f172a;">
                                    ₹<?php echo number_format((float)$v['total_amount'], 2); ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>

                            <!-- Summary Row -->
                            <tr style="background:#f1f5f9; font-weight:800; border-top:2px solid #cbd5e1;">
                                <td colspan="6" style="text-align:right; text-transform:uppercase; font-size:12px; letter-spacing:0.5px;">Day Cash Flow Totals</td>
                                <td style="text-align:right; color:#16a34a; font-size:15px;">+₹<?php echo number_format($totalInflow, 2); ?></td>
                                <td style="text-align:right; color:#dc2626; font-size:15px;">-₹<?php echo number_format($totalOutflow, 2); ?></td>
                                <td style="text-align:right; color:#2563eb; font-size:16px;">
                                    Net: <?php echo $netDayFlow >= 0 ? '+₹'.number_format($netDayFlow, 2) : '-₹'.number_format(abs($netDayFlow), 2); ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
