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
$activePage = 'partydetails';
$currentPage = 'party_ledger.php';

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

// ── Fetch Parties List for Selector ──
$partyTypeFilter = $_GET['party_type'] ?? 'all';
$parties = [];
try {
    $pQuery = "SELECT id, party_name, phone_number, party_group, gstin, opening_balance FROM parties WHERE company_id = ?";
    if ($partyTypeFilter === 'customer') {
        $pQuery .= " AND (party_group = 'Customer' OR party_group = 'Sundry Debtors' OR party_group IS NULL OR party_group = '')";
    } elseif ($partyTypeFilter === 'vendor') {
        $pQuery .= " AND (party_group = 'Supplier' OR party_group = 'Sundry Creditors' OR party_group = 'Vendor')";
    }
    $pQuery .= " ORDER BY party_name ASC";
    $pStmt = $pdo->prepare($pQuery);
    $pStmt->execute([$company_id]);
    $parties = $pStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $parties = [];
}

$selectedPartyId = isset($_GET['party_id']) ? (int)$_GET['party_id'] : (!empty($parties) ? (int)$parties[0]['id'] : 0);
$selectedParty = null;

if ($selectedPartyId > 0) {
    try {
        $st = $pdo->prepare("SELECT * FROM parties WHERE id = ? AND company_id = ?");
        $st->execute([$selectedPartyId, $company_id]);
        $selectedParty = $st->fetch(PDO::FETCH_ASSOC);
    } catch (Exception $e) {}
}

$transactions = [];
$openingBalance = 0;
$totalDebit = 0;
$totalCredit = 0;
$closingBalance = 0;

if ($selectedParty) {
    $rawOpeningBal = (float)($selectedParty['opening_balance'] ?? 0);
    $openingType = strtolower($selectedParty['opening_balance_type'] ?? 'receivable'); // 'receivable' (Dr) or 'payable' (Cr)
    $initialBal = ($openingType === 'payable') ? -$rawOpeningBal : $rawOpeningBal;

    // Opening Balance before $from date
    try {
        $bStmt = $pdo->prepare("
            SELECT
                COALESCE((SELECT SUM(total_amount - paid_amount) FROM sales WHERE party_id = ? AND company_id = ? AND invoice_date < ?), 0)
                - COALESCE((SELECT SUM(total_received) FROM payments_in WHERE party_id = ? AND company_id = ? AND payment_date < ?), 0)
                - COALESCE((SELECT SUM(total_amount) FROM credit_notes WHERE party_id = ? AND company_id = ? AND return_date < ?), 0) AS rec_before,
                COALESCE((SELECT SUM(total_amount - paid_amount) FROM purchases WHERE party_id = ? AND company_id = ? AND bill_date < ?), 0)
                - COALESCE((SELECT SUM(total_amount) FROM payments_out WHERE party_id = ? AND company_id = ? AND payment_date < ?), 0)
                - COALESCE((SELECT SUM(total_amount) FROM debit_notes WHERE party_id = ? AND company_id = ? AND return_date < ?), 0) AS pay_before
        ");
        $bStmt->execute([
            $selectedPartyId, $company_id, $from,
            $selectedPartyId, $company_id, $from,
            $selectedPartyId, $company_id, $from,
            $selectedPartyId, $company_id, $from,
            $selectedPartyId, $company_id, $from,
            $selectedPartyId, $company_id, $from
        ]);
        $prior = $bStmt->fetch(PDO::FETCH_ASSOC);
        $openingBalance = $initialBal + (float)($prior['rec_before'] ?? 0) - (float)($prior['pay_before'] ?? 0);
    } catch (Exception $e) {
        $openingBalance = $initialBal;
    }

    // Fetch transactions in date range
    try {
        $txnStmt = $pdo->prepare("
            SELECT id, 'Sale Invoice' AS voucher_type, invoice_number AS voucher_no, invoice_date AS voucher_date,
                   total_amount, paid_amount, description, total_amount AS debit, 0 AS credit, 'sales_list.php' AS link_page
            FROM sales WHERE party_id = ? AND company_id = ? AND invoice_date BETWEEN ? AND ?
            
            UNION ALL
            
            SELECT id, 'Payment-In' AS voucher_type, receipt_no AS voucher_no, payment_date AS voucher_date,
                   total_received AS total_amount, total_received AS paid_amount, description, 0 AS debit, total_received AS credit, 'payments_in_list.php' AS link_page
            FROM payments_in WHERE party_id = ? AND company_id = ? AND payment_date BETWEEN ? AND ?
            
            UNION ALL
            
            SELECT id, 'Credit Note' AS voucher_type, return_no AS voucher_no, return_date AS voucher_date,
                   total_amount, total_amount AS paid_amount, description, 0 AS debit, total_amount AS credit, 'credit_notes_list.php' AS link_page
            FROM credit_notes WHERE party_id = ? AND company_id = ? AND return_date BETWEEN ? AND ?
            
            UNION ALL
            
            SELECT id, 'Purchase Bill' AS voucher_type, bill_number AS voucher_no, bill_date AS voucher_date,
                   total_amount, paid_amount, description, 0 AS debit, total_amount AS credit, 'purchase_bills_list.php' AS link_page
            FROM purchases WHERE party_id = ? AND company_id = ? AND bill_date BETWEEN ? AND ?
            
            UNION ALL
            
            SELECT id, 'Payment-Out' AS voucher_type, receipt_no AS voucher_no, payment_date AS voucher_date,
                   total_amount, total_amount AS paid_amount, description, total_amount AS debit, 0 AS credit, 'payment_out_list.php' AS link_page
            FROM payments_out WHERE party_id = ? AND company_id = ? AND payment_date BETWEEN ? AND ?
            
            UNION ALL
            
            SELECT id, 'Debit Note' AS voucher_type, return_no AS voucher_no, return_date AS voucher_date,
                   total_amount, total_amount AS paid_amount, description, total_amount AS debit, 0 AS credit, 'debit_notes_list.php' AS link_page
            FROM debit_notes WHERE party_id = ? AND company_id = ? AND return_date BETWEEN ? AND ?
            
            ORDER BY voucher_date ASC, id ASC
        ");
        $txnStmt->execute([
            $selectedPartyId, $company_id, $from, $to,
            $selectedPartyId, $company_id, $from, $to,
            $selectedPartyId, $company_id, $from, $to,
            $selectedPartyId, $company_id, $from, $to,
            $selectedPartyId, $company_id, $from, $to,
            $selectedPartyId, $company_id, $from, $to
        ]);
        $transactions = $txnStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $transactions = [];
    }

    $runningBal = $openingBalance;
    foreach ($transactions as &$t) {
        $deb = (float)$t['debit'];
        $cred = (float)$t['credit'];
        $totalDebit += $deb;
        $totalCredit += $cred;
        $runningBal += ($deb - $cred);
        $t['running_balance'] = $runningBal;
    }
    unset($t);
    $closingBalance = $runningBal;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Party Ledger Statement — <?php echo htmlspecialchars($selectedParty['party_name'] ?? 'ERP'); ?></title>
    <link href="theme.css?v=2" rel="stylesheet">
    <link href="app-layout.css" rel="stylesheet">
    <link rel="stylesheet" href="print-styles.css" media="print">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <style>
        .ledger-container { max-width: 1300px; margin: 0 auto; padding: 20px; }
        .card-stat { background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; padding: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .grid-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .stat-label { font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-val { font-size: 22px; font-weight: 700; color: #0f172a; margin-top: 4px; }
        .badge-dr { background: #fee2e2; color: #b91c1c; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; }
        .badge-cr { background: #dcfce7; color: #15803d; padding: 2px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; }
        .party-card { background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); color: #fff; border-radius: 14px; padding: 24px; margin-bottom: 20px; box-shadow: 0 4px 15px rgba(15,23,42,0.15); }
        .party-name { font-size: 24px; font-weight: 800; letter-spacing: -0.5px; }
        .party-meta { display: flex; flex-wrap: wrap; gap: 20px; margin-top: 12px; font-size: 13px; color: #cbd5e1; }
        .party-meta span { display: flex; align-items: center; gap: 6px; }
        .filter-bar { background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; padding: 14px 18px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 20px; }
        .ledger-table { width: 100%; border-collapse: separate; border-spacing: 0; background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; overflow: hidden; }
        .ledger-table th { background: #f8fafc; color: #475569; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; padding: 14px 16px; border-bottom: 1px solid var(--border, #e2e8f0); text-align: left; }
        .ledger-table td { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 13.5px; color: #1e293b; }
        .ledger-table tr:hover td { background: #f8fafc; }
        .ledger-table tr:last-child td { border-bottom: none; }
        .btn-act { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 8px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s; border: none; text-decoration: none; }
        .btn-primary { background: #3b82f6; color: #fff; }
        .btn-primary:hover { background: #2563eb; }
        .btn-outline { background: transparent; border: 1px solid var(--border, #cbd5e1); color: #475569; }
        .btn-outline:hover { background: #f8fafc; }
        .btn-wa { background: #22c55e; color: #fff; }
        .btn-wa:hover { background: #16a34a; }
        .voucher-badge { display: inline-block; padding: 3px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .v-sale { background: #e0e7ff; color: #3730a3; }
        .v-payment-in { background: #dcfce7; color: #166534; }
        .v-purchase { background: #ffedd5; color: #9a3412; }
        .v-payment-out { background: #fee2e2; color: #991b1b; }
        .v-credit-note { background: #f3e8ff; color: #6b21a8; }
        .v-debit-note { background: #e0f2fe; color: #075985; }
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
                    <h1 style="font-size:22px; font-weight:800; color:var(--text, #0f172a); margin:0;">📒 Party Ledger Statement</h1>
                    <p style="font-size:13px; color:#64748b; margin:4px 0 0 0;">Complete chronological account statement with live running balance</p>
                </div>
                <div style="display:flex; gap:10px;">
                    <button onclick="window.print()" class="btn-act btn-outline"><i class="ph ph-printer"></i> Print Statement</button>
                    <?php if ($selectedParty && !empty($selectedParty['phone_number'])): ?>
                    <?php 
                        $waMsg = urlencode("Namaste " . $selectedParty['party_name'] . " Ji,\n\nHere is your ledger summary as of " . date('d M Y', strtotime($to)) . ":\n- Total Debit: Rs " . number_format($totalDebit, 2) . "\n- Total Credit: Rs " . number_format($totalCredit, 2) . "\n- Outstanding Balance: Rs " . number_format(abs($closingBalance), 2) . " " . ($closingBalance >= 0 ? "(Receivable/Dr)" : "(Payable/Cr)") . "\n\nThank you for your business!");
                    ?>
                    <a href="https://wa.me/91<?php echo preg_replace('/[^0-9]/', '', $selectedParty['phone_number']); ?>?text=<?php echo $waMsg; ?>" target="_blank" class="btn-act btn-wa"><i class="ph ph-whatsapp-logo"></i> Send on WhatsApp</a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Filter Controls -->
            <div class="filter-bar no-print">
                <form method="GET" action="party_ledger.php" style="display:flex; flex-wrap:wrap; align-items:center; gap:12px; width:100%;">
                    
                    <!-- Party Selector -->
                    <div style="flex: 2; min-width: 250px;">
                        <label style="font-size:11px; font-weight:700; color:#64748b; display:block; margin-bottom:4px;">SELECT PARTY</label>
                        <select name="party_id" onchange="this.form.submit()" style="width:100%; height:40px; border-radius:8px; border:1px solid #cbd5e1; padding:0 12px; font-weight:600; font-size:13.5px; background:var(--card-bg, #fff);">
                            <?php if (empty($parties)): ?>
                                <option value="">No parties found</option>
                            <?php endif; ?>
                            <?php foreach ($parties as $p): ?>
                                <option value="<?php echo $p['id']; ?>" <?php echo ($p['id'] == $selectedPartyId) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($p['party_name']); ?> <?php echo !empty($p['phone_number']) ? '('.htmlspecialchars($p['phone_number']).')' : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Date Range Presets -->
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

            <?php if ($selectedParty): ?>
            <!-- Party Profile Hero Card -->
            <div class="party-card">
                <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:16px;">
                    <div>
                        <span style="font-size:11px; font-weight:700; background:rgba(255,255,255,0.2); padding:3px 10px; border-radius:20px; text-transform:uppercase; letter-spacing:0.5px;">
                            <?php echo htmlspecialchars($selectedParty['party_group'] ?: 'Customer / Party'); ?>
                        </span>
                        <div class="party-name" style="margin-top:8px;"><?php echo htmlspecialchars($selectedParty['party_name']); ?></div>
                        <div class="party-meta">
                            <?php if (!empty($selectedParty['phone_number'])): ?>
                                <span><i class="ph ph-phone"></i> <?php echo htmlspecialchars($selectedParty['phone_number']); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($selectedParty['gstin'])): ?>
                                <span><i class="ph ph-receipt"></i> GSTIN: <?php echo htmlspecialchars($selectedParty['gstin']); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($selectedParty['billing_city'])): ?>
                                <span><i class="ph ph-map-pin"></i> <?php echo htmlspecialchars($selectedParty['billing_city']); ?>, <?php echo htmlspecialchars($selectedParty['state'] ?? ''); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div style="text-align:right;">
                        <div style="font-size:12px; color:#94a3b8; text-transform:uppercase; font-weight:600;">Net Balance (As of <?php echo date('d M Y', strtotime($to)); ?>)</div>
                        <div style="font-size:28px; font-weight:900; color:<?php echo $closingBalance >= 0 ? '#4ade80' : '#f87171'; ?>; margin-top:4px;">
                            ₹<?php echo number_format(abs($closingBalance), 2); ?>
                            <span style="font-size:14px; font-weight:700; vertical-align:middle; background:rgba(255,255,255,0.15); padding:2px 8px; border-radius:6px;">
                                <?php echo $closingBalance >= 0 ? 'Dr (Receivable)' : 'Cr (Payable)'; ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- KPI Metric Cards -->
            <div class="grid-stats">
                <div class="card-stat">
                    <div class="stat-label">Opening Balance</div>
                    <div class="stat-val" style="color:<?php echo $openingBalance >= 0 ? '#1e293b' : '#dc2626'; ?>;">
                        ₹<?php echo number_format(abs($openingBalance), 2); ?>
                        <span class="<?php echo $openingBalance >= 0 ? 'badge-dr' : 'badge-cr'; ?>"><?php echo $openingBalance >= 0 ? 'Dr' : 'Cr'; ?></span>
                    </div>
                    <div style="font-size:11.5px; color:#94a3b8; margin-top:4px;">Before <?php echo date('d M Y', strtotime($from)); ?></div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">Total Debit (+)</div>
                    <div class="stat-val" style="color:#2563eb;">₹<?php echo number_format($totalDebit, 2); ?></div>
                    <div style="font-size:11.5px; color:#94a3b8; margin-top:4px;">Sales &amp; Payments Out</div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">Total Credit (-)</div>
                    <div class="stat-val" style="color:#16a34a;">₹<?php echo number_format($totalCredit, 2); ?></div>
                    <div style="font-size:11.5px; color:#94a3b8; margin-top:4px;">Payments In &amp; Purchases</div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">Closing Balance</div>
                    <div class="stat-val" style="color:<?php echo $closingBalance >= 0 ? '#1e293b' : '#dc2626'; ?>;">
                        ₹<?php echo number_format(abs($closingBalance), 2); ?>
                        <span class="<?php echo $closingBalance >= 0 ? 'badge-dr' : 'badge-cr'; ?>"><?php echo $closingBalance >= 0 ? 'Dr' : 'Cr'; ?></span>
                    </div>
                    <div style="font-size:11.5px; color:#94a3b8; margin-top:4px;">As on <?php echo date('d M Y', strtotime($to)); ?></div>
                </div>
            </div>

            <!-- Detailed Ledger Table -->
            <div style="background:var(--card-bg, #fff); border-radius:12px; overflow:hidden; border:1px solid var(--border, #e2e8f0);">
                <div style="padding:16px 20px; border-bottom:1px solid var(--border, #e2e8f0); display:flex; justify-content:space-between; align-items:center;">
                    <div style="font-size:15px; font-weight:700; color:#0f172a;">
                        Statement of Accounts: <span style="color:#3b82f6;"><?php echo date('d M Y', strtotime($from)); ?></span> to <span style="color:#3b82f6;"><?php echo date('d M Y', strtotime($to)); ?></span>
                    </div>
                    <div style="font-size:12px; color:#64748b;">Total Entries: <strong><?php echo count($transactions) + 1; ?></strong></div>
                </div>

                <div style="overflow-x:auto;">
                    <table class="ledger-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Voucher Type</th>
                                <th>Voucher / Ref #</th>
                                <th>Description / Particulars</th>
                                <th style="text-align:right;">Debit (Dr)</th>
                                <th style="text-align:right;">Credit (Cr)</th>
                                <th style="text-align:right;">Running Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Opening Balance Row -->
                            <tr style="background:#f8fafc; font-weight:700;">
                                <td><?php echo date('d-m-Y', strtotime($from)); ?></td>
                                <td><span class="voucher-badge" style="background:#e2e8f0; color:#334155;">OPENING BAL</span></td>
                                <td>—</td>
                                <td>Balance Brought Forward</td>
                                <td style="text-align:right; color:#2563eb;"><?php echo $openingBalance > 0 ? '₹' . number_format($openingBalance, 2) : '—'; ?></td>
                                <td style="text-align:right; color:#16a34a;"><?php echo $openingBalance < 0 ? '₹' . number_format(abs($openingBalance), 2) : '—'; ?></td>
                                <td style="text-align:right; color:#0f172a;">
                                    ₹<?php echo number_format(abs($openingBalance), 2); ?> 
                                    <span class="<?php echo $openingBalance >= 0 ? 'badge-dr' : 'badge-cr'; ?>"><?php echo $openingBalance >= 0 ? 'Dr' : 'Cr'; ?></span>
                                </td>
                            </tr>

                            <?php if (empty($transactions)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center; padding:40px; color:#94a3b8;">
                                    <i class="ph ph-receipt" style="font-size:32px; display:block; margin-bottom:8px;"></i>
                                    No transaction vouchers found in this period.
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($transactions as $t): 
                                $vTypeClass = 'v-sale';
                                if ($t['voucher_type'] === 'Payment-In') $vTypeClass = 'v-payment-in';
                                elseif ($t['voucher_type'] === 'Purchase Bill') $vTypeClass = 'v-purchase';
                                elseif ($t['voucher_type'] === 'Payment-Out') $vTypeClass = 'v-payment-out';
                                elseif ($t['voucher_type'] === 'Credit Note') $vTypeClass = 'v-credit-note';
                                elseif ($t['voucher_type'] === 'Debit Note') $vTypeClass = 'v-debit-note';
                            ?>
                            <tr>
                                <td><?php echo date('d-m-Y', strtotime($t['voucher_date'])); ?></td>
                                <td><span class="voucher-badge <?php echo $vTypeClass; ?>"><?php echo htmlspecialchars($t['voucher_type']); ?></span></td>
                                <td>
                                    <a href="<?php echo htmlspecialchars($t['link_page']); ?>" style="color:#3b82f6; font-weight:600; text-decoration:none;">
                                        <?php echo htmlspecialchars($t['voucher_no'] ?: '#'.$t['id']); ?>
                                    </a>
                                </td>
                                <td><?php echo htmlspecialchars($t['description'] ?: '—'); ?></td>
                                <td style="text-align:right; font-weight:600; color:#2563eb;">
                                    <?php echo (float)$t['debit'] > 0 ? '₹' . number_format($t['debit'], 2) : '—'; ?>
                                </td>
                                <td style="text-align:right; font-weight:600; color:#16a34a;">
                                    <?php echo (float)$t['credit'] > 0 ? '₹' . number_format($t['credit'], 2) : '—'; ?>
                                </td>
                                <td style="text-align:right; font-weight:700; color:#0f172a;">
                                    ₹<?php echo number_format(abs($t['running_balance']), 2); ?>
                                    <span class="<?php echo $t['running_balance'] >= 0 ? 'badge-dr' : 'badge-cr'; ?>"><?php echo $t['running_balance'] >= 0 ? 'Dr' : 'Cr'; ?></span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>

                            <!-- Closing Balance Footer Row -->
                            <tr style="background:#f1f5f9; font-weight:800; border-top:2px solid #cbd5e1;">
                                <td colspan="4" style="text-align:right; text-transform:uppercase; font-size:12px; letter-spacing:0.5px;">Period Total / Closing Balance</td>
                                <td style="text-align:right; color:#2563eb; font-size:15px;">₹<?php echo number_format($totalDebit, 2); ?></td>
                                <td style="text-align:right; color:#16a34a; font-size:15px;">₹<?php echo number_format($totalCredit, 2); ?></td>
                                <td style="text-align:right; color:#0f172a; font-size:16px;">
                                    ₹<?php echo number_format(abs($closingBalance), 2); ?>
                                    <span class="<?php echo $closingBalance >= 0 ? 'badge-dr' : 'badge-cr'; ?>"><?php echo $closingBalance >= 0 ? 'Dr' : 'Cr'; ?></span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php else: ?>
            <div style="text-align:center; padding:80px 20px; background:var(--card-bg, #fff); border-radius:12px; border:1px solid var(--border, #e2e8f0);">
                <i class="ph ph-user-circle-gear" style="font-size:48px; color:#94a3b8; display:block; margin-bottom:12px;"></i>
                <h3 style="font-size:18px; font-weight:700; color:#0f172a;">No Party Selected</h3>
                <p style="font-size:13px; color:#64748b; margin-top:4px;">Please select a party from the dropdown above to view their ledger statement.</p>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>
</body>
</html>
