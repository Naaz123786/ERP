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
$currentPage = 'aging_report.php';

$tab = $_GET['tab'] ?? 'receivables'; // 'receivables' or 'payables'
$today = date('Y-m-d');

$agingData = [];
$totalAll = 0;
$total0_30 = 0;
$total31_60 = 0;
$total61_90 = 0;
$total90_plus = 0;

if ($tab === 'receivables') {
    // ── Customer Aging from Unpaid Sales ──
    try {
        $stmt = $pdo->prepare("
            SELECT p.id AS party_id, p.party_name, p.phone_number, p.credit_limit,
                   s.id AS invoice_id, s.invoice_number, s.invoice_date,
                   (s.total_amount - s.paid_amount) AS pending_amount,
                   DATEDIFF(?, s.invoice_date) AS age_days
            FROM sales s
            JOIN parties p ON s.party_id = p.id
            WHERE s.company_id = ? AND (s.total_amount - s.paid_amount) > 0.01
            ORDER BY p.party_name ASC, s.invoice_date ASC
        ");
        $stmt->execute([$today, $company_id]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $partyMap = [];
        foreach ($rows as $r) {
            $pid = $r['party_id'];
            if (!isset($partyMap[$pid])) {
                $partyMap[$pid] = [
                    'party_id' => $pid,
                    'party_name' => $r['party_name'],
                    'phone_number' => $r['phone_number'],
                    'credit_limit' => (float)($r['credit_limit'] ?? 0),
                    'total_pending' => 0,
                    'b_0_30' => 0,
                    'b_31_60' => 0,
                    'b_61_90' => 0,
                    'b_90_plus' => 0,
                    'oldest_invoice_date' => $r['invoice_date'],
                    'invoice_count' => 0
                ];
            }

            $amt = (float)$r['pending_amount'];
            $days = (int)$r['age_days'];

            $partyMap[$pid]['total_pending'] += $amt;
            $partyMap[$pid]['invoice_count']++;

            if ($days <= 30) {
                $partyMap[$pid]['b_0_30'] += $amt;
                $total0_30 += $amt;
            } elseif ($days <= 60) {
                $partyMap[$pid]['b_31_60'] += $amt;
                $total31_60 += $amt;
            } elseif ($days <= 90) {
                $partyMap[$pid]['b_61_90'] += $amt;
                $total61_90 += $amt;
            } else {
                $partyMap[$pid]['b_90_plus'] += $amt;
                $total90_plus += $amt;
            }

            $totalAll += $amt;
        }
        $agingData = array_values($partyMap);
    } catch (Exception $e) {
        $agingData = [];
    }

} else {
    // ── Vendor Aging from Unpaid Purchases ──
    try {
        $stmt = $pdo->prepare("
            SELECT p.id AS party_id, p.party_name, p.phone_number,
                   pu.id AS bill_id, pu.bill_number, pu.bill_date,
                   (pu.total_amount - pu.paid_amount) AS pending_amount,
                   DATEDIFF(?, pu.bill_date) AS age_days
            FROM purchases pu
            JOIN parties p ON pu.party_id = p.id
            WHERE pu.company_id = ? AND (pu.total_amount - pu.paid_amount) > 0.01
            ORDER BY p.party_name ASC, pu.bill_date ASC
        ");
        $stmt->execute([$today, $company_id]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $partyMap = [];
        foreach ($rows as $r) {
            $pid = $r['party_id'];
            if (!isset($partyMap[$pid])) {
                $partyMap[$pid] = [
                    'party_id' => $pid,
                    'party_name' => $r['party_name'],
                    'phone_number' => $r['phone_number'],
                    'credit_limit' => 0,
                    'total_pending' => 0,
                    'b_0_30' => 0,
                    'b_31_60' => 0,
                    'b_61_90' => 0,
                    'b_90_plus' => 0,
                    'oldest_invoice_date' => $r['bill_date'],
                    'invoice_count' => 0
                ];
            }

            $amt = (float)$r['pending_amount'];
            $days = (int)$r['age_days'];

            $partyMap[$pid]['total_pending'] += $amt;
            $partyMap[$pid]['invoice_count']++;

            if ($days <= 30) {
                $partyMap[$pid]['b_0_30'] += $amt;
                $total0_30 += $amt;
            } elseif ($days <= 60) {
                $partyMap[$pid]['b_31_60'] += $amt;
                $total31_60 += $amt;
            } elseif ($days <= 90) {
                $partyMap[$pid]['b_61_90'] += $amt;
                $total61_90 += $amt;
            } else {
                $partyMap[$pid]['b_90_plus'] += $amt;
                $total90_plus += $amt;
            }

            $totalAll += $amt;
        }
        $agingData = array_values($partyMap);
    } catch (Exception $e) {
        $agingData = [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer &amp; Vendor Aging Report — ERP</title>
    <link href="theme.css?v=2" rel="stylesheet">
    <link href="app-layout.css" rel="stylesheet">
    <link rel="stylesheet" href="print-styles.css" media="print">
    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.0.3/src/regular/style.css">
    <style>
        .aging-container { max-width: 1300px; margin: 0 auto; padding: 20px; }
        .tab-wrap { display: flex; gap: 8px; margin-bottom: 20px; }
        .tab-btn { padding: 10px 20px; border-radius: 10px; font-weight: 700; font-size: 13.5px; border: none; cursor: pointer; text-decoration: none; transition: all 0.2s; display: inline-flex; align-items: center; gap: 8px; }
        .tab-active { background: #3b82f6; color: #fff; box-shadow: 0 4px 12px rgba(59,130,246,0.25); }
        .tab-inactive { background: var(--card-bg, #fff); border: 1px solid var(--border, #cbd5e1); color: #64748b; }
        .tab-inactive:hover { background: #f8fafc; color: #1e293b; }
        
        .grid-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .card-stat { background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; padding: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .stat-label { font-size: 11.5px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-val { font-size: 22px; font-weight: 800; color: #0f172a; margin-top: 4px; }
        
        .aging-table { width: 100%; border-collapse: separate; border-spacing: 0; background: var(--card-bg, #fff); border: 1px solid var(--border, #e2e8f0); border-radius: 12px; overflow: hidden; }
        .aging-table th { background: #f8fafc; color: #475569; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; padding: 14px 16px; border-bottom: 1px solid var(--border, #e2e8f0); text-align: left; }
        .aging-table td { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 13.5px; color: #1e293b; }
        .aging-table tr:hover td { background: #f8fafc; }
        .aging-table tr:last-child td { border-bottom: none; }
        
        .btn-sm { display: inline-flex; align-items: center; gap: 4px; padding: 5px 10px; border-radius: 6px; font-size: 12px; font-weight: 600; text-decoration: none; border: none; cursor: pointer; }
        .btn-wa { background: #22c55e; color: #fff; }
        .btn-wa:hover { background: #16a34a; }
        .btn-ledger { background: #e0e7ff; color: #3730a3; }
        .btn-ledger:hover { background: #c7d2fe; }

        @media print {
            .app-sidebar, .tab-wrap, .no-print, header, .sb-main { display: none !important; }
            .aging-container { max-width: 100%; padding: 0; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="content" style="overflow-y:auto; padding:20px 28px; height:100vh;">
            <div class="aging-container">
            
            <!-- Header -->
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;" class="no-print">
                <div>
                    <h1 style="font-size:22px; font-weight:800; color:var(--text, #0f172a); margin:0;">📅 Aging Analysis &amp; Overdue Recovery</h1>
                    <p style="font-size:13px; color:#64748b; margin:4px 0 0 0;">Track 0-30, 31-60, 61-90, and 90+ days pending outstanding balances</p>
                </div>
                <div style="display:flex; gap:10px;">
                    <button onclick="window.print()" class="btn-sm" style="background:#fff; border:1px solid #cbd5e1; padding:8px 14px; font-size:13px; color:#475569;"><i class="ph ph-printer"></i> Print Report</button>
                </div>
            </div>

            <!-- Tab Navigation -->
            <div class="tab-wrap no-print">
                <a href="aging_report.php?tab=receivables" class="tab-btn <?php echo $tab==='receivables' ? 'tab-active' : 'tab-inactive'; ?>">
                    <i class="ph ph-arrow-down-left"></i> Receivables Aging (Customers / Debtors)
                </a>
                <a href="aging_report.php?tab=payables" class="tab-btn <?php echo $tab==='payables' ? 'tab-active' : 'tab-inactive'; ?>">
                    <i class="ph ph-arrow-up-right"></i> Payables Aging (Vendors / Creditors)
                </a>
            </div>

            <!-- Metric Summary Cards -->
            <div class="grid-stats">
                <div class="card-stat">
                    <div class="stat-label">Total Outstanding</div>
                    <div class="stat-val" style="color:#0f172a;">₹<?php echo number_format($totalAll, 2); ?></div>
                    <div style="font-size:11.5px; color:#64748b; margin-top:4px;">Across <?php echo count($agingData); ?> Parties</div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">0 - 30 Days (Current)</div>
                    <div class="stat-val" style="color:#16a34a;">₹<?php echo number_format($total0_30, 2); ?></div>
                    <div style="font-size:11.5px; color:#16a34a; margin-top:4px;">Healthy / Standard Terms</div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">31 - 60 Days (Due)</div>
                    <div class="stat-val" style="color:#2563eb;">₹<?php echo number_format($total31_60, 2); ?></div>
                    <div style="font-size:11.5px; color:#2563eb; margin-top:4px;">Follow-up required</div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">61 - 90 Days (Overdue)</div>
                    <div class="stat-val" style="color:#d97706;">₹<?php echo number_format($total61_90, 2); ?></div>
                    <div style="font-size:11.5px; color:#d97706; margin-top:4px;">High Priority Collection</div>
                </div>

                <div class="card-stat">
                    <div class="stat-label">90+ Days (Critical)</div>
                    <div class="stat-val" style="color:#dc2626;">₹<?php echo number_format($total90_plus, 2); ?></div>
                    <div style="font-size:11.5px; color:#dc2626; margin-top:4px; font-weight:700;">⚠️ Immediate Action Needed</div>
                </div>
            </div>

            <!-- Aging Breakdown Table -->
            <div style="background:var(--card-bg, #fff); border-radius:12px; overflow:hidden; border:1px solid var(--border, #e2e8f0);">
                <div style="padding:16px 20px; border-bottom:1px solid var(--border, #e2e8f0); display:flex; justify-content:space-between; align-items:center;">
                    <div style="font-size:15px; font-weight:700; color:#0f172a;">
                        <?php echo $tab === 'receivables' ? 'Customer Wise Aging Dues' : 'Vendor Wise Aging Dues'; ?> (As on <?php echo date('d M Y'); ?>)
                    </div>
                    <div style="font-size:12px; color:#64748b;">Showing <strong><?php echo count($agingData); ?></strong> Parties with pending balance</div>
                </div>

                <div style="overflow-x:auto;">
                    <table class="aging-table">
                        <thead>
                            <tr>
                                <th>Party Name &amp; Contact</th>
                                <th style="text-align:right;">0-30 Days</th>
                                <th style="text-align:right;">31-60 Days</th>
                                <th style="text-align:right;">61-90 Days</th>
                                <th style="text-align:right;">90+ Days</th>
                                <th style="text-align:right;">Total Pending</th>
                                <th style="text-align:center;" class="no-print">Quick Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($agingData)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center; padding:40px; color:#94a3b8;">
                                    <i class="ph ph-check-circle" style="font-size:36px; color:#22c55e; display:block; margin-bottom:8px;"></i>
                                    All accounts are clear! No pending <?php echo $tab; ?> found.
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($agingData as $p): ?>
                            <tr>
                                <td>
                                    <div style="font-weight:700; color:#0f172a;"><?php echo htmlspecialchars($p['party_name']); ?></div>
                                    <div style="font-size:12px; color:#64748b; margin-top:2px;">
                                        <?php if (!empty($p['phone_number'])): ?>
                                            <span><i class="ph ph-phone"></i> <?php echo htmlspecialchars($p['phone_number']); ?></span> • 
                                        <?php endif; ?>
                                        <span><?php echo $p['invoice_count']; ?> Unpaid Bills</span>
                                    </div>
                                </td>
                                
                                <td style="text-align:right; font-weight:600; color:<?php echo $p['b_0_30'] > 0 ? '#16a34a' : '#94a3b8'; ?>;">
                                    <?php echo $p['b_0_30'] > 0 ? '₹' . number_format($p['b_0_30'], 2) : '—'; ?>
                                </td>

                                <td style="text-align:right; font-weight:600; color:<?php echo $p['b_31_60'] > 0 ? '#2563eb' : '#94a3b8'; ?>;">
                                    <?php echo $p['b_31_60'] > 0 ? '₹' . number_format($p['b_31_60'], 2) : '—'; ?>
                                </td>

                                <td style="text-align:right; font-weight:600; color:<?php echo $p['b_61_90'] > 0 ? '#d97706' : '#94a3b8'; ?>;">
                                    <?php echo $p['b_61_90'] > 0 ? '₹' . number_format($p['b_61_90'], 2) : '—'; ?>
                                </td>

                                <td style="text-align:right; font-weight:700; color:<?php echo $p['b_90_plus'] > 0 ? '#dc2626' : '#94a3b8'; ?>;">
                                    <?php echo $p['b_90_plus'] > 0 ? '₹' . number_format($p['b_90_plus'], 2) : '—'; ?>
                                </td>

                                <td style="text-align:right; font-weight:800; font-size:15px; color:#0f172a;">
                                    ₹<?php echo number_format($p['total_pending'], 2); ?>
                                </td>

                                <td style="text-align:center;" class="no-print">
                                    <div style="display:inline-flex; gap:6px;">
                                        <a href="party_ledger.php?party_id=<?php echo $p['party_id']; ?>" class="btn-sm btn-ledger" title="View Full Ledger"><i class="ph ph-notebook"></i> Ledger</a>
                                        <?php if (!empty($p['phone_number'])): ?>
                                        <?php 
                                            $waReminder = urlencode("Namaste " . $p['party_name'] . " Ji,\n\nThis is a friendly reminder regarding your outstanding dues of Rs " . number_format($p['total_pending'], 2) . " pending with us.\n\nPlease process the payment at your earliest convenience.\n\nThank you!");
                                        ?>
                                        <a href="https://wa.me/91<?php echo preg_replace('/[^0-9]/', '', $p['phone_number']); ?>?text=<?php echo $waReminder; ?>" target="_blank" class="btn-sm btn-wa" title="Send WhatsApp Reminder"><i class="ph ph-whatsapp-logo"></i> Remind</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>

                            <!-- Total Summary Row -->
                            <tr style="background:#f1f5f9; font-weight:800; border-top:2px solid #cbd5e1;">
                                <td style="text-transform:uppercase; font-size:12px; letter-spacing:0.5px;">Grand Total</td>
                                <td style="text-align:right; color:#16a34a; font-size:14px;">₹<?php echo number_format($total0_30, 2); ?></td>
                                <td style="text-align:right; color:#2563eb; font-size:14px;">₹<?php echo number_format($total31_60, 2); ?></td>
                                <td style="text-align:right; color:#d97706; font-size:14px;">₹<?php echo number_format($total61_90, 2); ?></td>
                                <td style="text-align:right; color:#dc2626; font-size:14px;">₹<?php echo number_format($total90_plus, 2); ?></td>
                                <td style="text-align:right; color:#0f172a; font-size:16px;">₹<?php echo number_format($totalAll, 2); ?></td>
                                <td class="no-print"></td>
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
