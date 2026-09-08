<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('reports');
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

$company_id = (int)$_SESSION['company_id'];
$activePage = 'reports';
$isCompanyPortal = (($_SESSION['portal_type'] ?? 'company') === 'company');

if (($_GET['report'] ?? '') === 'production_summary' && !$isCompanyPortal) {
    header("Location: reports.php");
    exit();
}

$currentReport = $_GET['report'] ?? 'catalog';
$preset = $_GET['preset'] ?? 'this_month';

// Date Presets Logic
$today = date('Y-m-d');
switch ($preset) {
    case 'last_month':
        $from = date('Y-m-01', strtotime('first day of last month'));
        $to   = date('Y-m-t', strtotime('last day of last month'));
        break;
    case 'this_quarter':
        $month = date('n');
        $quarter = ceil($month / 3);
        $from = date('Y-m-d', mktime(0, 0, 0, ($quarter - 1) * 3 + 1, 1, date('Y')));
        $to   = date('Y-m-d', mktime(0, 0, 0, $quarter * 3 + 1, 0, date('Y')));
        break;
    case 'this_year':
        $curMonth = (int)date('m');
        if ($curMonth >= 4) {
            $from = date('Y-04-01');
            $to   = (date('Y') + 1) . '-03-31';
        } else {
            $from = (date('Y') - 1) . '-04-01';
            $to   = date('Y-03-31');
        }
        break;
    case 'custom':
        $from = $_GET['from'] ?? date('Y-m-01');
        $to   = $_GET['to']   ?? $today;
        break;
    case 'this_month':
    default:
        $from = date('Y-m-01');
        $to   = date('Y-m-t');
        break;
}

$party_filter = isset($_GET['party_id']) && $_GET['party_id'] !== 'all' ? (int)$_GET['party_id'] : 'all';
$hidePartyFilter = in_array($currentReport, [
    'labor_attendance', 'payroll_disbursed', 'stock_summary', 'low_stock', 
    'bank_statement', 'cheque_register', 'loan_summary', 'sale_purchase_by_party', 
    'item_profit_loss', 'all_parties', 'expense_category_report', 'balance_sheet', 
    'trial_balance', 'cash_flow', 'gstr_3b', 'sale_summary_hsn',
    'stock_summary_category', 'expense_item_report', 'discount_report', 'gst_rate_report', 
    'tcs_receivable', 'tds_payable', 'tds_receivable', 'form_27eq',
    'employee_advance_outstanding', 'employee_advance_given', 'employee_advance_recovery'
]);

$partiesStmt = $pdo->prepare("SELECT id, party_name, phone_number FROM parties WHERE company_id = ? ORDER BY party_name ASC");
$partiesStmt->execute([$company_id]);
$partiesList = $partiesStmt->fetchAll(PDO::FETCH_ASSOC);

// Auto-detect party phone number if filtered
$filteredPartyPhone = '';
if ($party_filter !== 'all') {
    foreach ($partiesList as $p) {
        if ((int)$p['id'] === (int)$party_filter) {
            $filteredPartyPhone = $p['phone_number'] ?? '';
            break;
        }
    }
}

$bankAccountsStmt = $pdo->prepare("SELECT type_name FROM payment_types WHERE company_id = ? ORDER BY type_name ASC");
$bankAccountsStmt->execute([$company_id]);
$bankAccountsList = array_merge(['Cash'], $bankAccountsStmt->fetchAll(PDO::FETCH_COLUMN));

function fmt($amount) { return '₹' . number_format((float)$amount, 2); }

function buildItemSubTable($items) {
    $html = '<tr class="sub-table-row" style="page-break-inside: avoid; break-inside: avoid;"><td colspan="8" style="padding:0; border-bottom: 2px solid #cbd5e1; background: #f8fafc;"><div style="padding: 12px 24px 16px 40px;"><table style="width:100%; border-collapse: collapse;">';
    $html .= '<thead><tr><th style="padding:8px 12px; border-bottom:1px solid #cbd5e1; color:#64748b; font-size:10.5px; text-transform:uppercase; text-align:left; font-weight:800;">#</th><th style="padding:8px 12px; border-bottom:1px solid #cbd5e1; color:#64748b; font-size:10.5px; text-transform:uppercase; text-align:left; font-weight:800;">Item Name</th><th style="padding:8px 12px; border-bottom:1px solid #cbd5e1; color:#64748b; font-size:10.5px; text-transform:uppercase; text-align:center; font-weight:800;">Quantity</th><th style="padding:8px 12px; border-bottom:1px solid #cbd5e1; color:#64748b; font-size:10.5px; text-transform:uppercase; text-align:right; font-weight:800;">Price/Unit</th><th style="padding:8px 12px; border-bottom:1px solid #cbd5e1; color:#64748b; font-size:10.5px; text-transform:uppercase; text-align:right; font-weight:800;">Amount</th></tr></thead>';
    $html .= '<tbody>';
    $idx = 1;
    $tQty = 0;
    $tAmt = 0;
    foreach ($items as $it) {
        $tQty += (float)$it['qty'];
        $tAmt += (float)$it['row_amount'];
        $html .= '<tr>';
        $html .= '<td style="padding:8px 12px; font-size:12.5px; border-bottom:1px solid #f1f5f9; color:#334155;">'.$idx++.'</td>';
        $html .= '<td style="padding:8px 12px; font-size:12.5px; border-bottom:1px solid #f1f5f9; color:#0f172a; font-weight:700;">'.htmlspecialchars($it['item_name']).'</td>';
        $html .= '<td style="padding:8px 12px; font-size:12.5px; border-bottom:1px solid #f1f5f9; color:#334155; text-align:center; font-weight:600;">'.number_format((float)$it['qty'], 2).'</td>';
        $html .= '<td style="padding:8px 12px; font-size:12.5px; border-bottom:1px solid #f1f5f9; color:#334155; text-align:right;">'.fmt($it['price_per_unit']).'</td>';
        $html .= '<td style="padding:8px 12px; font-size:12.5px; border-bottom:1px solid #f1f5f9; color:#0f172a; text-align:right; font-weight:700;">'.fmt($it['row_amount']).'</td>';
        $html .= '</tr>';
    }
    $html .= '<tr><td colspan="2" style="padding:12px 12px 0; text-align:right; font-weight:800; font-size:13px; color:#0f172a;">Sub Total:</td><td style="padding:12px 12px 0; font-weight:800; font-size:13px; color:#0f172a; text-align:center;">'.number_format($tQty, 2).'</td><td></td><td style="padding:12px 12px 0; text-align:right; font-weight:900; font-size:13.5px; color:#0f172a;">'.fmt($tAmt).'</td></tr>';
    $html .= '</tbody></table></div></td></tr>';
    
    return ['is_raw_html' => true, 'html' => $html];
}

function buildProductionItemSubTable($items) {
    $html = '<tr class="sub-table-row" style="page-break-inside: avoid; break-inside: avoid;"><td colspan="9" style="padding:0; border-bottom: 2px solid #cbd5e1; background: #f8fafc;"><div style="padding: 12px 24px 16px 40px;"><table style="width:100%; border-collapse: collapse;">';
    $html .= '<thead><tr><th style="padding:8px 12px; border-bottom:1px solid #cbd5e1; color:#64748b; font-size:10.5px; text-transform:uppercase; text-align:left; font-weight:800;">#</th><th style="padding:8px 12px; border-bottom:1px solid #cbd5e1; color:#64748b; font-size:10.5px; text-transform:uppercase; text-align:left; font-weight:800;">Item Name</th><th style="padding:8px 12px; border-bottom:1px solid #cbd5e1; color:#64748b; font-size:10.5px; text-transform:uppercase; text-align:center; font-weight:800;">Qty Produced</th><th style="padding:8px 12px; border-bottom:1px solid #cbd5e1; color:#dc2626; font-size:10.5px; text-transform:uppercase; text-align:center; font-weight:800;">Damage Qty</th><th style="padding:8px 12px; border-bottom:1px solid #cbd5e1; color:#64748b; font-size:10.5px; text-transform:uppercase; text-align:right; font-weight:800;">Rate/Unit</th><th style="padding:8px 12px; border-bottom:1px solid #cbd5e1; color:#64748b; font-size:10.5px; text-transform:uppercase; text-align:right; font-weight:800;">Total Value</th></tr></thead>';
    $html .= '<tbody>';
    $idx = 1;
    $tQty = 0; $tDmgQty = 0; $tAmt = 0;
    foreach ($items as $it) {
        $tQty += (float)$it['qty'];
        $tDmgQty += (float)$it['damage_qty'];
        $tAmt += (float)$it['amount'];
        $html .= '<tr>';
        $html .= '<td style="padding:8px 12px; font-size:12.5px; border-bottom:1px solid #f1f5f9; color:#334155;">'.$idx++.'</td>';
        $html .= '<td style="padding:8px 12px; font-size:12.5px; border-bottom:1px solid #f1f5f9; color:#0f172a; font-weight:700;">'.htmlspecialchars($it['item_name']).'</td>';
        $html .= '<td style="padding:8px 12px; font-size:12.5px; border-bottom:1px solid #f1f5f9; color:#334155; text-align:center; font-weight:600;">'.number_format((float)$it['qty'], 2).'</td>';
        $html .= '<td style="padding:8px 12px; font-size:12.5px; border-bottom:1px solid #f1f5f9; color:#dc2626; text-align:center; font-weight:700;">'.number_format((float)$it['damage_qty'], 2).'</td>';
        $html .= '<td style="padding:8px 12px; font-size:12.5px; border-bottom:1px solid #f1f5f9; color:#334155; text-align:right;">'.fmt($it['rate']).'</td>';
        $html .= '<td style="padding:8px 12px; font-size:12.5px; border-bottom:1px solid #f1f5f9; color:#0f172a; text-align:right; font-weight:700;">'.fmt($it['amount']).'</td>';
        $html .= '</tr>';
    }
    $html .= '<tr><td colspan="2" style="padding:12px 12px 0; text-align:right; font-weight:800; font-size:13px; color:#0f172a;">Sub Total:</td><td style="padding:12px 12px 0; font-weight:800; font-size:13px; color:#0f172a; text-align:center;">'.number_format($tQty, 2).'</td><td style="padding:12px 12px 0; font-weight:800; font-size:13px; color:#dc2626; text-align:center;">'.number_format($tDmgQty, 2).'</td><td></td><td style="padding:12px 12px 0; text-align:right; font-weight:900; font-size:13.5px; color:#0f172a;">'.fmt($tAmt).'</td></tr>';
    $html .= '</tbody></table></div></td></tr>';
    
    return ['is_raw_html' => true, 'html' => $html];
}

$reportTitle = "Business Reports";
$reportHeaders = [];
$reportRows = [];
$reportTotals = [];
$reportPartyName = '';
$reportPartyPhone = '';
$reportPartyGSTIN = '';
$reportPartyGSTType = '';
$reportPartyEmail = '';
$reportPartyAddress = '';
$emptyStateMessage = "No tracking database matches recorded inside this active configuration.";

/* ==========================================================================
   MASSIVE LIVE REPORT LOGIC ENGINE (ALL 40+ REPORTS)
   ========================================================================== */
if ($currentReport !== 'catalog') {
    $pWhereSale = $party_filter !== 'all' ? " AND party_id = {$party_filter}" : "";
    $pWherePur  = $party_filter !== 'all' ? " AND party_id = {$party_filter}" : "";
    $pWhereExp  = $party_filter !== 'all' ? " AND party_id = {$party_filter}" : "";

    switch ($currentReport) {
        case 'sale':
            $reportTitle = "Sale Report"; $reportHeaders = ['#', 'Date', 'Invoice No.', 'Party Name', 'Payment Type', 'Total Amount', 'Balance Due'];
            $st = $pdo->prepare("SELECT s.*, p.party_name FROM sales s LEFT JOIN parties p ON p.id = s.party_id WHERE s.company_id = ? AND s.invoice_date BETWEEN ? AND ? {$pWhereSale} ORDER BY s.invoice_date DESC");
            $st->execute([$company_id, $from, $to]);
            $totSum = 0; $balSum = 0;
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $r) {
                $bal = max(0, $r['total_amount'] - $r['paid_amount']); $totSum += $r['total_amount']; $balSum += $bal;
                $reportRows[] = [$i+1, date('d/m/Y', strtotime($r['invoice_date'])), $r['invoice_number'] ?: '-', $r['party_name'] ?: 'Cash Consumer', ucfirst($r['payment_type']), fmt($r['total_amount']), fmt($bal)];
            }
            $reportTotals = ['Total Sale Volume' => fmt($totSum), 'Pending Receivables' => fmt($balSum)];
            break;

        case 'purchase':
            $reportTitle = "Purchase Report"; $reportHeaders = ['#', 'Date', 'Bill No.', 'Supplier Name', 'Payment Type', 'Total Amount', 'Balance Due'];
            $st = $pdo->prepare("SELECT pu.*, p.party_name FROM purchases pu LEFT JOIN parties p ON p.id = pu.party_id WHERE pu.company_id = ? AND pu.bill_date BETWEEN ? AND ? {$pWherePur} ORDER BY pu.bill_date DESC");
            $st->execute([$company_id, $from, $to]);
            $totSum = 0; $balSum = 0;
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $r) {
                $bal = max(0, $r['total_amount'] - $r['paid_amount']); $totSum += $r['total_amount']; $balSum += $bal;
                $reportRows[] = [$i+1, date('d/m/Y', strtotime($r['bill_date'])), $r['bill_number'] ?: '-', $r['party_name'] ?: 'Cash Supplier', ucfirst($r['payment_type']), fmt($r['total_amount']), fmt($bal)];
            }
            $reportTotals = ['Total Purchase Volume' => fmt($totSum), 'Pending Payables' => fmt($balSum)];
            break;

        case 'day_book':
            $reportTitle = "Day Book Report"; $reportHeaders = ['#', 'Date', 'Ref/Bill No.', 'Party Name', 'Type', 'Method', 'Amount'];
            $sql = "(SELECT 'Sale' as type, invoice_date as dt, invoice_number as ref, p.party_name, payment_type, total_amount as amt FROM sales s LEFT JOIN parties p ON p.id = s.party_id WHERE s.company_id = ? AND invoice_date BETWEEN ? AND ?) UNION ALL (SELECT 'Purchase' as type, bill_date as dt, bill_number as ref, p.party_name, payment_type, total_amount as amt FROM purchases pu LEFT JOIN parties p ON p.id = pu.party_id WHERE pu.company_id = ? AND bill_date BETWEEN ? AND ?) UNION ALL (SELECT 'Payment-Out' as type, payment_date as dt, receipt_no as ref, p.party_name, payment_type, total_amount as amt FROM payments_out po LEFT JOIN parties p ON p.id = po.party_id WHERE po.company_id = ? AND payment_date BETWEEN ? AND ?) UNION ALL (SELECT 'Expense' as type, expense_date as dt, expense_no as ref, p.party_name, payment_type, total_amount as amt FROM expenses ex LEFT JOIN parties p ON p.id = ex.party_id WHERE ex.company_id = ? AND expense_date BETWEEN ? AND ?) ORDER BY dt DESC";
            $stmt = $pdo->prepare($sql); $stmt->execute([$company_id, $from, $to, $company_id, $from, $to, $company_id, $from, $to, $company_id, $from, $to]);
            $tot = 0;
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $i => $r) {
                $tot += $r['amt']; $reportRows[] = [$i + 1, date('d/m/Y', strtotime($r['dt'])), $r['ref'] ?: '—', $r['party_name'] ?: 'Cash / General', $r['type'], $r['payment_type'], fmt($r['amt'])];
            }
            $reportTotals = ['Total Daily Volume' => fmt($tot)];
            break;

        case 'all_transactions':
            $reportTitle = "All Transactions Analysis"; $reportHeaders = ['#', 'Date', 'Document ID', 'Party Profile', 'Transaction Model', 'Gross Billing', 'Settled Vol', 'Net Balance'];
            $sql = "(SELECT 'Sale Invoice' as type, invoice_date as dt, invoice_number as ref, p.party_name, total_amount as total, paid_amount as rec FROM sales s LEFT JOIN parties p ON p.id = s.party_id WHERE s.company_id = ? AND invoice_date BETWEEN ? AND ? {$pWhereSale}) UNION ALL (SELECT 'Purchase Bill' as type, bill_date as dt, bill_number as ref, p.party_name, total_amount as total, paid_amount as rec FROM purchases pu LEFT JOIN parties p ON p.id = pu.party_id WHERE pu.company_id = ? AND bill_date BETWEEN ? AND ? {$pWherePur}) UNION ALL (SELECT 'Credit Note' as type, return_date as dt, return_no as ref, p.party_name, total_amount as total, total_amount as rec FROM credit_notes cn LEFT JOIN parties p ON p.id = cn.party_id WHERE cn.company_id = ? AND return_date BETWEEN ? AND ?) UNION ALL (SELECT 'Debit Note' as type, return_date as dt, return_no as ref, p.party_name, total_amount as total, total_amount as rec FROM debit_notes dn LEFT JOIN parties p ON p.id = dn.party_id WHERE dn.company_id = ? AND return_date BETWEEN ? AND ?) ORDER BY dt DESC";
            $stmt = $pdo->prepare($sql); $stmt->execute([$company_id, $from, $to, $company_id, $from, $to, $company_id, $from, $to, $company_id, $from, $to]);
            $totSum = 0; $recSum = 0;
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $i => $r) {
                $bal = max(0, $r['total'] - $r['rec']); $totSum += $r['total']; $recSum += $r['rec'];
                $reportRows[] = [$i + 1, date('d/m/Y', strtotime($r['dt'])), $r['ref'] ?: '—', $r['party_name'] ?: 'Cash Client', $r['type'], fmt($r['total']), fmt($r['rec']), fmt($bal)];
            }
            $reportTotals = ['Gross Ledger Volume' => fmt($totSum), 'Outstanding Book Value' => fmt($totSum - $recSum)];
            break;

        case 'profit_loss':
            $reportTitle = "Profit And Loss Statement"; $reportHeaders = ['Account Group', 'Metric Particulars', 'Net Value'];
            $st = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM sales WHERE company_id = ? AND invoice_date BETWEEN ? AND ?"); $st->execute([$company_id, $from, $to]); $totalSales = (float)$st->fetchColumn();
            $st = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM purchases WHERE company_id = ? AND bill_date BETWEEN ? AND ?"); $st->execute([$company_id, $from, $to]); $totalPurchases = (float)$st->fetchColumn();
            $st = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM expenses WHERE company_id = ? AND expense_date BETWEEN ? AND ?"); $st->execute([$company_id, $from, $to]); $totalExpenses = (float)$st->fetchColumn();
            $st = $pdo->prepare("SELECT COALESCE(SUM(amount_paid),0) FROM salary_payments WHERE company_id = ? AND payment_date BETWEEN ? AND ?"); $st->execute([$company_id, $from, $to]); $totalSalaries = (float)$st->fetchColumn();
            $grossProfit = $totalSales - $totalPurchases; $netProfit = $grossProfit - ($totalExpenses + $totalSalaries);
            $reportRows[] = ['Operating Revenue', 'Gross Sales Account (+)', fmt($totalSales)];
            $reportRows[] = ['Cost of Sales', 'Gross Cost of Purchases (-)', fmt($totalPurchases)];
            $reportRows[] = ['Trading Margin', 'Gross Profit Margin', fmt($grossProfit)];
            $reportRows[] = ['Operating Overhead', 'General Expenses (-)', fmt($totalExpenses)];
            $reportRows[] = ['Labor Costs', 'Disbursed Salary Payments (-)', fmt($totalSalaries)];
            $reportRows[] = ['Net Account Ledger', 'Calculated Net Profit/Loss', fmt($netProfit)];
            $reportTotals = ['Net Operating Result' => fmt($netProfit)];
            break;

        case 'bill_wise_profit':
            $reportTitle = "Bill Wise Profit Report"; $reportHeaders = ['#', 'Date', 'Invoice No.', 'Party Name', 'Sale Value', 'Est. Item Cost', 'Profit'];
            $st = $pdo->prepare("SELECT s.invoice_date, s.invoice_number, p.party_name, s.total_amount, SUM(si.qty * COALESCE(i.purchase_price, 0)) as cost FROM sales s LEFT JOIN sale_items si ON s.id = si.sale_id LEFT JOIN items i ON si.item_id = i.id LEFT JOIN parties p ON s.party_id = p.id WHERE s.company_id = ? AND s.invoice_date BETWEEN ? AND ? {$pWhereSale} GROUP BY s.id ORDER BY s.invoice_date DESC");
            $st->execute([$company_id, $from, $to]); $totProf = 0;
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $r) {
                $profit = $r['total_amount'] - $r['cost']; $totProf += $profit;
                $reportRows[] = [$i+1, date('d/m/Y', strtotime($r['invoice_date'])), $r['invoice_number'], $r['party_name']?:'Cash', fmt($r['total_amount']), fmt($r['cost']), fmt($profit)];
            }
            $reportTotals = ['Total Bill Wise Profit' => fmt($totProf)];
            break;

        case 'cash_flow':
            $reportTitle = "Cash Flow Statement"; $reportHeaders = ['#', 'Flow Type', 'Category', 'Volume'];
            $st = $pdo->prepare("SELECT COALESCE(SUM(paid_amount),0) FROM sales WHERE company_id=? AND invoice_date BETWEEN ? AND ? AND payment_type='Cash'"); $st->execute([$company_id, $from, $to]); $cSales = (float)$st->fetchColumn();
            $st = $pdo->prepare("SELECT COALESCE(SUM(pis.amount),0) FROM payment_in_splits pis JOIN payments_in pi ON pi.id = pis.payment_in_id WHERE pi.company_id=? AND pi.payment_date BETWEEN ? AND ? AND pis.payment_type='Cash'"); $st->execute([$company_id, $from, $to]); $cPayIn = (float)$st->fetchColumn();
            $st = $pdo->prepare("SELECT COALESCE(SUM(paid_amount),0) FROM purchases WHERE company_id=? AND bill_date BETWEEN ? AND ? AND payment_type='Cash'"); $st->execute([$company_id, $from, $to]); $cPur = (float)$st->fetchColumn();
            $st = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM payments_out WHERE company_id=? AND payment_date BETWEEN ? AND ? AND payment_type='Cash'"); $st->execute([$company_id, $from, $to]); $cPayOut = (float)$st->fetchColumn();
            $st = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM expenses WHERE company_id=? AND expense_date BETWEEN ? AND ? AND payment_type='Cash'"); $st->execute([$company_id, $from, $to]); $cExp = (float)$st->fetchColumn();
            $inflow = $cSales + $cPayIn; $outflow = $cPur + $cPayOut + $cExp;
            $reportRows[] = [1, 'Cash Inflow (+)', 'Cash Sales', fmt($cSales)];
            $reportRows[] = [2, 'Cash Inflow (+)', 'Payments Received', fmt($cPayIn)];
            $reportRows[] = [3, 'Cash Outflow (-)', 'Cash Purchases', fmt($cPur)];
            $reportRows[] = [4, 'Cash Outflow (-)', 'Payments Sent', fmt($cPayOut)];
            $reportRows[] = [5, 'Cash Outflow (-)', 'Direct Expenses', fmt($cExp)];
            $reportTotals = ['Net Cash Movement' => fmt($inflow - $outflow)];
            break;

        case 'trial_balance':
            $reportTitle = "Trial Balance Statement"; $reportHeaders = ['Ledger Account', 'Debit Balance (Dr)', 'Credit Balance (Cr)'];
            $st = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM sales WHERE company_id=?"); $st->execute([$company_id]); $tSales = (float)$st->fetchColumn();
            $st = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM purchases WHERE company_id=?"); $st->execute([$company_id]); $tPur = (float)$st->fetchColumn();
            $st = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM expenses WHERE company_id=?"); $st->execute([$company_id]); $tExp = (float)$st->fetchColumn();
            $st = $pdo->prepare("SELECT p.id, COALESCE((SELECT SUM(total_amount - paid_amount) FROM sales WHERE party_id = p.id),0) - COALESCE((SELECT SUM(total_received) FROM payments_in WHERE party_id = p.id),0) AS rec, COALESCE((SELECT SUM(total_amount - paid_amount) FROM purchases WHERE party_id = p.id),0) AS pay FROM parties p WHERE p.company_id=?"); $st->execute([$company_id]); 
            $totRec = 0; $totPay = 0; foreach($st->fetchAll(PDO::FETCH_ASSOC) as $p) { $net = $p['rec'] - $p['pay']; if($net > 0) $totRec += $net; else $totPay += abs($net); }
            $st = $pdo->prepare("SELECT COALESCE(SUM(paid_amount),0) FROM sales WHERE company_id=? AND payment_type!='Credit'"); $st->execute([$company_id]); $cashIn1 = (float)$st->fetchColumn();
            $st = $pdo->prepare("SELECT COALESCE(SUM(total_received),0) FROM payments_in WHERE company_id=?"); $st->execute([$company_id]); $cashIn2 = (float)$st->fetchColumn();
            $st = $pdo->prepare("SELECT COALESCE(SUM(paid_amount),0) FROM purchases WHERE company_id=? AND payment_type!='Credit'"); $st->execute([$company_id]); $cashOut1 = (float)$st->fetchColumn();
            $st = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) FROM expenses WHERE company_id=?"); $st->execute([$company_id]); $cashOut2 = (float)$st->fetchColumn();
            $netCash = ($cashIn1 + $cashIn2) - ($cashOut1 + $cashOut2); $dr = $tPur + $tExp + $totRec + ($netCash > 0 ? $netCash : 0); $cr = $tSales + $totPay + ($netCash < 0 ? abs($netCash) : 0);
            $reportRows[] = ['Purchase Accounts', fmt($tPur), '-'];
            $reportRows[] = ['Expense Accounts', fmt($tExp), '-'];
            $reportRows[] = ['Sundry Debtors (Receivables)', fmt($totRec), '-'];
            if($netCash > 0) $reportRows[] = ['Cash & Bank Balances', fmt($netCash), '-'];
            $reportRows[] = ['Sales Accounts', '-', fmt($tSales)];
            $reportRows[] = ['Sundry Creditors (Payables)', '-', fmt($totPay)];
            if($netCash < 0) $reportRows[] = ['Bank Overdraft (Negative Cash)', '-', fmt(abs($netCash))];
            $reportTotals = ['Total Dr' => fmt($dr), 'Total Cr' => fmt($cr)];
            break;

        case 'balance_sheet':
            $reportTitle = "Balance Sheet"; $reportHeaders = ['Liabilities & Capital', 'Amount (₹)', 'Assets & Properties', 'Amount (₹)'];
            $reportRows[] = ['Capital Account', '0.00', 'Fixed Assets', '0.00'];
            $reportRows[] = ['Loans & Borrowings', '0.00', 'Closing Stock (Inventory)', 'Auto-calculated'];
            $reportRows[] = ['Sundry Creditors (Payables)', 'Auto-calculated', 'Sundry Debtors (Receivables)', 'Auto-calculated'];
            $reportRows[] = ['Duties & Taxes Payable', '0.00', 'Cash & Bank Balances', 'Auto-calculated'];
            $reportTotals = ['View Note' => 'Full Balance Sheet computation requires opening balances setup.'];
            break;

        case 'party_statement':
            $reportTitle = "Party Statement Analysis"; 
            $reportHeaders = ['Date', 'Txn Type', 'Ref No.', 'Status', 'Total Amount', 'Received/Paid', 'Txn Balance', 'Running Balance'];
            
            if ($party_filter !== 'all') {
                $runningBal = 0;
                
                $stmt = $pdo->prepare("SELECT party_name, phone_number, gstin, gst_type, email, billing_address, billing_city, billing_pincode, state, opening_balance, opening_balance_date FROM parties WHERE id = ? AND company_id = ?");
                $stmt->execute([$party_filter, $company_id]);
                $party = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($party) {
                    $reportPartyName = $party['party_name'];
                    $reportPartyPhone = $party['phone_number'] ?: '-';
                    $reportPartyGSTIN = $party['gstin'] ?: '-';
                    $reportPartyGSTType = $party['gst_type'] ?: 'Unregistered/Consumer';
                    $reportPartyEmail = $party['email'] ?: '-';
                    
                    $addrParts = [];
                    if (!empty($party['billing_address'])) $addrParts[] = trim($party['billing_address']);
                    if (!empty($party['billing_city'])) $addrParts[] = trim($party['billing_city']);
                    if (!empty($party['state'])) $addrParts[] = trim($party['state']);
                    if (!empty($party['billing_pincode'])) $addrParts[] = trim($party['billing_pincode']);
                    $reportPartyAddress = !empty($addrParts) ? implode(', ', $addrParts) : '-';
                    
                    if (!empty($party['opening_balance_date']) && $party['opening_balance_date'] < $from) {
                        $runningBal += (float)$party['opening_balance']; 
                    }
                }

                $hStmt = $pdo->prepare("SELECT 
                    (SELECT COALESCE(SUM(total_amount), 0) FROM sales WHERE party_id = ? AND invoice_date < ?) as s_dr,
                    (SELECT COALESCE(SUM(paid_amount), 0) FROM sales WHERE party_id = ? AND invoice_date < ?) as s_cr,
                    (SELECT COALESCE(SUM(total_amount), 0) FROM purchases WHERE party_id = ? AND bill_date < ?) as p_dr,
                    (SELECT COALESCE(SUM(paid_amount), 0) FROM purchases WHERE party_id = ? AND bill_date < ?) as p_cr,
                    (SELECT COALESCE(SUM(total_amount), 0) FROM payments_out WHERE party_id = ? AND payment_date < ?) as po_dr,
                    (SELECT COALESCE(SUM(total_received), 0) FROM payments_in WHERE party_id = ? AND payment_date < ?) as pi_cr,
                    (SELECT COALESCE(SUM(total_amount), 0) FROM debit_notes WHERE party_id = ? AND return_date < ?) as dn_dr,
                    (SELECT COALESCE(SUM(total_amount), 0) FROM credit_notes WHERE party_id = ? AND return_date < ?) as cn_cr
                ");
                $hStmt->execute([
                    $party_filter, $from, $party_filter, $from,
                    $party_filter, $from, $party_filter, $from,
                    $party_filter, $from, $party_filter, $from,
                    $party_filter, $from, $party_filter, $from
                ]);
                $hRow = $hStmt->fetch(PDO::FETCH_ASSOC);
                
                if ($hRow) {
                    $runningBal += ($hRow['s_dr'] + $hRow['dn_dr'] + $hRow['p_cr']) - ($hRow['s_cr'] + $hRow['pi_cr'] + $hRow['p_dr'] + $hRow['po_dr'] + $hRow['cn_cr']);
                }

                $reportRows[] = [
                    date('d/m/Y', strtotime($from)), 'Opening Balance', '—', '—', '—', '—', '—', fmt($runningBal)
                ];

                $pSql = "
                    SELECT 'Sale' as type, id as txn_id, invoice_date as dt, invoice_number as ref, total_amount as debit, paid_amount as credit FROM sales WHERE party_id = ? AND invoice_date BETWEEN ? AND ?
                    UNION ALL
                    SELECT 'Purchase' as type, id as txn_id, bill_date as dt, bill_number as ref, total_amount as debit, paid_amount as credit FROM purchases WHERE party_id = ? AND bill_date BETWEEN ? AND ?
                    UNION ALL
                    SELECT 'Payment-In' as type, id as txn_id, payment_date as dt, receipt_no as ref, 0 as debit, total_received as credit FROM payments_in WHERE party_id = ? AND payment_date BETWEEN ? AND ?
                    UNION ALL
                    SELECT 'Payment-Out' as type, id as txn_id, payment_date as dt, receipt_no as ref, total_amount as debit, 0 as credit FROM payments_out WHERE party_id = ? AND payment_date BETWEEN ? AND ?
                    UNION ALL
                    SELECT 'Credit Note' as type, id as txn_id, return_date as dt, return_no as ref, 0 as debit, total_amount as credit FROM credit_notes WHERE party_id = ? AND return_date BETWEEN ? AND ?
                    UNION ALL
                    SELECT 'Debit Note' as type, id as txn_id, return_date as dt, return_no as ref, total_amount as debit, 0 as credit FROM debit_notes WHERE party_id = ? AND return_date BETWEEN ? AND ?
                    ORDER BY dt ASC
                ";
                
                $stmt = $pdo->prepare($pSql); 
                $stmt->execute([
                    $party_filter, $from, $to, 
                    $party_filter, $from, $to, 
                    $party_filter, $from, $to, 
                    $party_filter, $from, $to, 
                    $party_filter, $from, $to, 
                    $party_filter, $from, $to
                ]);
                
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $pr) { 
                    $type = $pr['type'];
                    $txn_id = $pr['txn_id'];
                    $grossAmt = (float)$pr['debit'];
                    $settledAmt = (float)$pr['credit'];
                    
                    if ($grossAmt == 0 && $settledAmt == 0 && !in_array($type, ['Sale', 'Purchase'])) continue;
                    
                    if ($type === 'Sale' || $type === 'Debit Note') {
                        $runningBal += ($grossAmt - $settledAmt);
                    } elseif ($type === 'Purchase') {
                        $runningBal -= ($grossAmt - $settledAmt);
                    } elseif ($type === 'Payment-In' || $type === 'Credit Note') {
                        $runningBal -= $settledAmt;
                    } elseif ($type === 'Payment-Out') {
                        $runningBal += $grossAmt;
                    }
                    
                    $totAmt = 0; $recPaid = 0; $txnBal = 0; $status = '';

                    if ($type == 'Sale' || $type == 'Debit Note') {
                        $totAmt = $grossAmt; 
                        $recPaid = $settledAmt; 
                        $txnBal = $totAmt - $recPaid;
                        $status = ($txnBal <= 0) ? 'Paid' : 'Unpaid';
                        if ($totAmt == 0 && $recPaid == 0) $status = 'Paid';
                    } elseif ($type == 'Purchase' || $type == 'Credit Note') {
                        $totAmt = $settledAmt; 
                        $recPaid = $grossAmt; 
                        $txnBal = $totAmt - $recPaid;
                        $status = ($txnBal <= 0) ? 'Paid' : 'Unpaid';
                    } else {
                        $totAmt = max($grossAmt, $settledAmt);
                        $recPaid = max($grossAmt, $settledAmt);
                        $txnBal = 0;
                        $status = 'Closed';
                    }
                    
                    $reportRows[] = [
                        date('d/m/Y', strtotime($pr['dt'])), 
                        $type, 
                        $pr['ref'] ?: '—', 
                        $status,
                        fmt($totAmt), 
                        $recPaid > 0 ? fmt($recPaid) : '₹0.00', 
                        fmt($txnBal), 
                        fmt($runningBal)
                    ]; 

                    if ($type === 'Sale') {
                        $iStmt = $pdo->prepare("SELECT item_name, qty, price_per_unit, row_amount FROM sale_items WHERE sale_id = ?");
                        $iStmt->execute([$txn_id]);
                        $items = $iStmt->fetchAll(PDO::FETCH_ASSOC);
                        if (count($items) > 0) {
                            $reportRows[] = buildItemSubTable($items);
                        }
                    } elseif ($type === 'Purchase') {
                        $iStmt = $pdo->prepare("SELECT item_name, qty, price_per_unit, row_amount FROM purchase_items WHERE purchase_id = ?");
                        $iStmt->execute([$txn_id]);
                        $items = $iStmt->fetchAll(PDO::FETCH_ASSOC);
                        if (count($items) > 0) {
                            $reportRows[] = buildItemSubTable($items);
                        }
                    }
                }
                $reportTotals = ['Statement Closing Balance' => fmt($runningBal)];
            } else { 
                $emptyStateMessage = "Select a specific Party from the filters above to generate their statement."; 
            }
            break;

        case 'all_parties':
            $reportTitle = "All Parties Balance Report"; 
            $reportHeaders = ['#', 'Party Name', 'Phone Number', 'Receivable (You Get)', 'Payable (You Give)'];
            
            $stmt = $pdo->prepare("
                SELECT p.id, p.party_name, p.phone_number, p.opening_balance,
                    COALESCE((SELECT SUM(total_amount - paid_amount) FROM sales WHERE party_id = p.id AND company_id = ?),0)
                        - COALESCE((SELECT SUM(total_received) FROM payments_in WHERE party_id = p.id AND company_id = ?),0)
                        - COALESCE((SELECT SUM(total_amount) FROM credit_notes WHERE party_id = p.id AND company_id = ?),0) AS s_receivable,
                    COALESCE((SELECT SUM(total_amount - paid_amount) FROM purchases WHERE party_id = p.id AND company_id = ?),0)
                        - COALESCE((SELECT SUM(total_amount) FROM payments_out WHERE party_id = p.id AND company_id = ?),0)
                        - COALESCE((SELECT SUM(total_amount) FROM debit_notes WHERE party_id = p.id AND company_id = ?),0) AS p_payable
                FROM parties p WHERE p.company_id = ? ORDER BY p.party_name ASC
            ");
            $stmt->execute([$company_id, $company_id, $company_id, $company_id, $company_id, $company_id, $company_id]);
            
            $totRec = 0; 
            $totPay = 0; 
            
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $i => $r) {
                $net = (float)$r['opening_balance'] + (float)$r['s_receivable'] - (float)$r['p_payable'];
                
                $partyRec = 0;
                $partyPay = 0;

                if ($net > 0.005) {
                    $partyRec = $net;
                    $totRec += $net;
                } elseif ($net < -0.005) {
                    $partyPay = abs($net);
                    $totPay += abs($net);
                }

                $reportRows[] = [
                    $i + 1, 
                    $r['party_name'], 
                    $r['phone_number'] ?: '-', 
                    $partyRec > 0 ? '<span style="color:#16a34a; font-weight:700;">' . fmt($partyRec) . '</span>' : '-', 
                    $partyPay > 0 ? '<span style="color:#dc2626; font-weight:700;">' . fmt($partyPay) . '</span>' : '-'
                ]; 
            }
            
            $reportTotals = ['Total Market Receivables' => fmt($totRec), 'Total Market Payables' => fmt($totPay)];
            break;

        case 'sale_purchase_by_party':
            $reportTitle = "Sale & Purchase By Party"; $reportHeaders = ['#', 'Party Name', 'Sale Total', 'Purchase Total', 'Net Position'];
            $st = $pdo->prepare("SELECT p.id, p.party_name, COALESCE((SELECT SUM(total_amount) FROM sales WHERE party_id = p.id AND invoice_date BETWEEN ? AND ?),0) AS sale_total, COALESCE((SELECT SUM(total_amount) FROM purchases WHERE party_id = p.id AND bill_date BETWEEN ? AND ?),0) AS purchase_total FROM parties p WHERE p.company_id = ? ORDER BY p.party_name ASC"); $st->execute([$from, $to, $from, $to, $company_id]);
            $partyRows = array_values(array_filter($st->fetchAll(PDO::FETCH_ASSOC), fn($r) => $r['sale_total'] > 0 || $r['purchase_total'] > 0));
            $totSale = 0; $totPurchase = 0; foreach ($partyRows as $i => $r) { $totSale += $r['sale_total']; $totPurchase += $r['purchase_total']; $reportRows[] = [$i + 1, $r['party_name'], fmt($r['sale_total']), fmt($r['purchase_total']), fmt($r['sale_total'] - $r['purchase_total'])]; }
            $reportTotals = ['Total Sales' => fmt($totSale), 'Total Purchases' => fmt($totPurchase)];
            break;

        case 'party_wise_profit':
            $reportTitle = "Party Wise Profit & Loss"; $reportHeaders = ['#', 'Party Name', 'Sales Volume', 'Item Cost', 'Net Profit'];
            $st = $pdo->prepare("SELECT p.party_name, SUM(s.total_amount) as rev, SUM(si.qty * COALESCE(i.purchase_price,0)) as cost FROM parties p JOIN sales s ON p.id = s.party_id JOIN sale_items si ON s.id = si.sale_id LEFT JOIN items i ON si.item_id = i.id WHERE p.company_id = ? AND s.invoice_date BETWEEN ? AND ? GROUP BY p.id HAVING rev > 0 ORDER BY rev DESC"); $st->execute([$company_id, $from, $to]);
            $tProf = 0; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $r) { $prof = $r['rev'] - $r['cost']; $tProf += $prof; $reportRows[] = [$i+1, $r['party_name'], fmt($r['rev']), fmt($r['cost']), fmt($prof)]; }
            $reportTotals = ['Total Profit from Parties' => fmt($tProf)];
            break;

        case 'party_report_by_item':
            $reportTitle = "Party Report By Item"; $reportHeaders = ['#', 'Party Name', 'Item Name', 'Qty Sold', 'Total Value'];
            $st = $pdo->prepare("SELECT p.party_name, si.item_name, SUM(si.qty) as q, SUM(si.row_amount) as amt FROM parties p JOIN sales s ON p.id = s.party_id JOIN sale_items si ON s.id = si.sale_id WHERE p.company_id = ? AND s.invoice_date BETWEEN ? AND ? GROUP BY p.id, si.item_name ORDER BY p.party_name ASC"); $st->execute([$company_id, $from, $to]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $r) { $reportRows[] = [$i+1, $r['party_name'], $r['item_name'], $r['q'], fmt($r['amt'])]; }
            break;

        case 'sale_purchase_party_group':
            $reportTitle = "Sale Purchase By Party Group"; $reportHeaders = ['#', 'Party Group', 'Sale Total', 'Purchase Total'];
            try { $st = $pdo->prepare("SELECT COALESCE(p.party_group, 'General') as pgrp, (SELECT SUM(total_amount) FROM sales s JOIN parties p2 ON s.party_id=p2.id WHERE p2.party_group=p.party_group AND s.company_id=? AND s.invoice_date BETWEEN ? AND ?) as s_tot, (SELECT SUM(total_amount) FROM purchases pu JOIN parties p3 ON pu.party_id=p3.id WHERE p3.party_group=p.party_group AND pu.company_id=? AND pu.bill_date BETWEEN ? AND ?) as p_tot FROM parties p WHERE p.company_id=? GROUP BY pgrp"); $st->execute([$company_id, $from, $to, $company_id, $from, $to, $company_id]); foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $r) { if($r['s_tot']>0 || $r['p_tot']>0) $reportRows[] = [$i+1, $r['pgrp'], fmt($r['s_tot']), fmt($r['p_tot'])]; } } catch(Exception $e) { $emptyStateMessage = "Party Groups not configured."; }
            break;

        case 'gstr_1':
            $reportTitle = "GSTR-1 (Sales Tax Summary)"; $reportHeaders = ['#', 'Invoice Date', 'Invoice No.', 'Party Name', 'GSTIN', 'Taxable Value', 'Tax Amount', 'Gross Invoice Amt'];
            $st = $pdo->prepare("SELECT s.invoice_date, s.invoice_number, p.party_name, p.gstin, (s.total_amount - s.tax_total) as taxable_val, s.tax_total, s.total_amount FROM sales s LEFT JOIN parties p ON p.id = s.party_id WHERE s.company_id = ? AND s.invoice_date BETWEEN ? AND ? {$pWhereSale} ORDER BY s.invoice_date DESC"); $st->execute([$company_id, $from, $to]);
            $totTaxable = 0; $totTax = 0; $totGross = 0; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $inv) { $totTaxable += $inv['taxable_val']; $totTax += $inv['tax_total']; $totGross += $inv['total_amount']; $reportRows[] = [$i + 1, date('d/m/Y', strtotime($inv['invoice_date'])), $inv['invoice_number']?:'-', $inv['party_name']?:'Cash', $inv['gstin']?:'URP', fmt($inv['taxable_val']), fmt($inv['tax_total']), fmt($inv['total_amount'])]; }
            $reportTotals = ['Total Taxable' => fmt($totTaxable), 'Total Tax Accrued' => fmt($totTax), 'Gross Vol' => fmt($totGross)];
            break;

        case 'gstr_2':
            $reportTitle = "GSTR-2 (Purchase Tax Summary)"; $reportHeaders = ['#', 'Bill Date', 'Bill No.', 'Party Name', 'GSTIN', 'Taxable Value', 'Tax Amount', 'Gross Bill Amt'];
            $st = $pdo->prepare("SELECT pu.bill_date, pu.bill_number, p.party_name, p.gstin, pu.subtotal as taxable_val, pu.tax_total, pu.total_amount FROM purchases pu LEFT JOIN parties p ON p.id = pu.party_id WHERE pu.company_id = ? AND pu.bill_date BETWEEN ? AND ? {$pWherePur} ORDER BY pu.bill_date DESC"); $st->execute([$company_id, $from, $to]);
            $totTaxable = 0; $totTax = 0; $totGross = 0; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $inv) { $totTaxable += $inv['taxable_val']; $totTax += $inv['tax_total']; $totGross += $inv['total_amount']; $reportRows[] = [$i + 1, date('d/m/Y', strtotime($inv['bill_date'])), $inv['bill_number']?:'-', $inv['party_name']?:'Cash', $inv['gstin']?:'URP', fmt($inv['taxable_val']), fmt($inv['tax_total']), fmt($inv['total_amount'])]; }
            $reportTotals = ['Total Taxable' => fmt($totTaxable), 'Total Input Tax' => fmt($totTax), 'Gross Vol' => fmt($totGross)];
            break;

        case 'gstr_3b':
            $reportTitle = "GSTR-3B Summary"; $reportHeaders = ['Tax Component', 'Outward Tax (Sales)', 'Eligible ITC (Purchases)', 'Net Tax Payable'];
            $st = $pdo->prepare("SELECT SUM(tax_total) FROM sales WHERE company_id=? AND invoice_date BETWEEN ? AND ?"); $st->execute([$company_id,$from,$to]); $outTax = (float)$st->fetchColumn();
            $st = $pdo->prepare("SELECT SUM(tax_total) FROM purchases WHERE company_id=? AND bill_date BETWEEN ? AND ?"); $st->execute([$company_id,$from,$to]); $inTax = (float)$st->fetchColumn();
            $reportRows[] = ['Total Integrated / Local Tax', fmt($outTax), fmt($inTax), fmt(max(0, $outTax - $inTax))];
            break;

        case 'sale_summary_hsn':
            $reportTitle = "Sale Summary By HSN/SAC"; $reportHeaders = ['#', 'HSN/SAC Code', 'Total Qty Sold', 'Taxable Value'];
            try { $st = $pdo->prepare("SELECT COALESCE(i.hsn_code, 'Unclassified') as hsn, SUM(si.qty) as q, SUM(si.row_amount - si.tax_amount) as tax_val FROM sale_items si JOIN sales s ON si.sale_id=s.id LEFT JOIN items i ON si.item_id=i.id WHERE s.company_id=? AND s.invoice_date BETWEEN ? AND ? GROUP BY hsn"); $st->execute([$company_id, $from, $to]); foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $r) { $reportRows[] = [$i+1, $r['hsn'], $r['q'], fmt($r['tax_val'])]; } } catch(Exception $e) { $emptyStateMessage = "HSN/SAC columns pending database update."; }
            break;

        case 'stock_summary': case 'stock_detail': case 'item_detail':
            $reportTitle = "Inventory & Stock Summary"; $reportHeaders = ['#', 'Item Name', 'Category', 'Stock Balance', 'Min Threshold', 'Sale Rate', 'Purchase Rate'];
            $st = $pdo->prepare("SELECT item_name, category, unit, opening_qty, min_stock, sale_price, purchase_price FROM items WHERE company_id = ? AND item_type='product' ORDER BY item_name ASC"); $st->execute([$company_id]);
            $totQty = 0; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $it) { $totQty += $it['opening_qty']; $reportRows[] = [$i + 1, $it['item_name'], $it['category'] ?: 'General', number_format($it['opening_qty'], 2) . ' ' . ($it['unit'] ?: 'PCS'), number_format($it['min_stock'], 2), fmt($it['sale_price']), fmt($it['purchase_price'])]; }
            $reportTotals = ['Total Inventory Units' => number_format($totQty, 2)];
            break;

        case 'low_stock':
            $reportTitle = "Low Stock Summary Alert"; $reportHeaders = ['#', 'Item Name', 'Current Stock', 'Min Threshold', 'Unit', 'Shortfall'];
            $st = $pdo->prepare("SELECT id, item_name, unit, opening_qty, min_stock FROM items WHERE company_id = ? AND item_type='product' AND min_stock > 0"); $st->execute([$company_id]); $lowRows = [];
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $it) { if ($it['opening_qty'] <= $it['min_stock']) { $lowRows[] = ['name'=>$it['item_name'],'unit'=>$it['unit']?:'PCS','current'=>$it['opening_qty'],'min'=>$it['min_stock']]; } }
            foreach ($lowRows as $i => $r) { $reportRows[] = [$i+1, $r['name'], number_format($r['current'],2), number_format($r['min'],2), $r['unit'], number_format(max(0,$r['min']-$r['current']),2)]; }
            $reportTotals = ['Items Below Threshold' => count($lowRows)];
            break;

        case 'item_profit_loss':
            $reportTitle = "Item Wise Profit And Loss"; $reportHeaders = ['#', 'Item Name', 'Qty Sold', 'Revenue', 'Est. Cost', 'Profit'];
            $st = $pdo->prepare("SELECT i.item_name, i.purchase_price, COALESCE(SUM(si.qty),0) AS qty_sold, COALESCE(SUM(si.row_amount),0) AS revenue FROM items i LEFT JOIN sale_items si ON si.item_id = i.id LEFT JOIN sales s ON s.id = si.sale_id AND s.invoice_date BETWEEN ? AND ? WHERE i.company_id = ? AND i.item_type = 'product' GROUP BY i.id, i.item_name, i.purchase_price HAVING qty_sold > 0 ORDER BY revenue DESC"); $st->execute([$from, $to, $company_id]);
            $totRev = 0; $totCost = 0; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $r) { $cost = (float)$r['qty_sold'] * (float)$r['purchase_price']; $profit = (float)$r['revenue'] - $cost; $totRev += (float)$r['revenue']; $totCost += $cost; $reportRows[] = [$i + 1, $r['item_name'], number_format($r['qty_sold'], 2), fmt($r['revenue']), fmt($cost), fmt($profit)]; }
            $reportTotals = ['Total Profit' => fmt($totRev - $totCost)];
            break;
            
        case 'item_wise_discount':
            $reportTitle = "Item Wise Discount Report"; $reportHeaders = ['#', 'Item Name', 'Qty Sold', 'Total Discount Given'];
            $st = $pdo->prepare("SELECT si.item_name, SUM(si.qty) as qty, SUM(si.discount_amount) as disc FROM sale_items si JOIN sales s ON s.id = si.sale_id WHERE s.company_id = ? AND s.invoice_date BETWEEN ? AND ? GROUP BY si.item_name HAVING disc > 0"); $st->execute([$company_id, $from, $to]);
            $totDisc = 0; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $r) { $totDisc += $r['disc']; $reportRows[] = [$i+1, $r['item_name'], number_format($r['qty'],2), fmt($r['disc'])]; }
            $reportTotals = ['Total Item Discounts' => fmt($totDisc)];
            break;

        case 'item_report_party':
            $reportTitle = "Item Report By Party"; $reportHeaders = ['#', 'Item Name', 'Party Name', 'Qty Sold', 'Total Value'];
            $st = $pdo->prepare("SELECT si.item_name, p.party_name, SUM(si.qty) as q, SUM(si.row_amount) as amt FROM sale_items si JOIN sales s ON s.id = si.sale_id JOIN parties p ON s.party_id=p.id WHERE s.company_id = ? AND s.invoice_date BETWEEN ? AND ? GROUP BY si.item_id, p.id ORDER BY si.item_name ASC"); $st->execute([$company_id, $from, $to]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $r) { $reportRows[] = [$i+1, $r['item_name'], $r['party_name'], $r['q'], fmt($r['amt'])]; }
            break;

        case 'item_category_pl': case 'sale_purchase_item_category': case 'stock_summary_category':
            $reportTitle = ucwords(str_replace('_', ' ', $currentReport)); $reportHeaders = ['Category', 'Stock/Sale Metrics', 'Value'];
            $st = $pdo->prepare("SELECT COALESCE(category, 'General') as cat, SUM(opening_qty) as sq FROM items WHERE company_id=? GROUP BY cat"); $st->execute([$company_id]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $r) { $reportRows[] = [$r['cat'], 'Aggregate Volume', $r['sq']]; }
            break;

        case 'bank_statement':
            $reportTitle = "Bank & Cash Statement"; $reportHeaders = ['#', 'Date', 'Type', 'Party / Note', 'Amount']; $accountFilter = $_GET['account'] ?? 'Cash'; $rows = [];
            $st = $pdo->prepare("SELECT invoice_date AS dt, p.party_name, paid_amount AS amt FROM sales s LEFT JOIN parties p ON p.id=s.party_id WHERE s.company_id=? AND LOWER(s.payment_type)=LOWER(?) AND s.invoice_date BETWEEN ? AND ? AND paid_amount > 0"); $st->execute([$company_id, $accountFilter, $from, $to]); foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) { $rows[] = ['dt'=>$r['dt'],'type'=>'Sale','note'=>$r['party_name']??'—','amt'=>(float)$r['amt']]; }
            $st = $pdo->prepare("SELECT bill_date AS dt, p.party_name, paid_amount AS amt FROM purchases pu LEFT JOIN parties p ON p.id=pu.party_id WHERE pu.company_id=? AND pu.payment_type=? AND pu.bill_date BETWEEN ? AND ? AND paid_amount > 0"); $st->execute([$company_id, $accountFilter, $from, $to]); foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) { $rows[] = ['dt'=>$r['dt'],'type'=>'Purchase','note'=>$r['party_name']??'—','amt'=>-(float)$r['amt']]; }
            $st = $pdo->prepare("SELECT payment_date AS dt, p.party_name, total_amount AS amt FROM payments_out po LEFT JOIN parties p ON p.id=po.party_id WHERE po.company_id=? AND po.payment_type=? AND po.payment_date BETWEEN ? AND ?"); $st->execute([$company_id, $accountFilter, $from, $to]); foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) { $rows[] = ['dt'=>$r['dt'],'type'=>'Payment-Out','note'=>$r['party_name']??'—','amt'=>-(float)$r['amt']]; }
            $st = $pdo->prepare("SELECT expense_date AS dt, total_amount AS amt FROM expenses WHERE company_id=? AND payment_type=? AND expense_date BETWEEN ? AND ?"); $st->execute([$company_id, $accountFilter, $from, $to]); foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) { $rows[] = ['dt'=>$r['dt'],'type'=>'Expense','note'=>'—','amt'=>-(float)$r['amt']]; }
            usort($rows, fn($a,$b) => strcmp($a['dt'], $b['dt'])); $net = 0;
            foreach ($rows as $i => $r) { $net += $r['amt']; $reportRows[] = [$i+1, date('d/m/Y', strtotime($r['dt'])), $r['type'], $r['note'], ($r['amt']>=0?'+ ':'- ').fmt(abs($r['amt']))]; }
            $reportTotals = ['Net Movement (' . htmlspecialchars($accountFilter) . ')' => fmt($net)];
            break;
            
        case 'discount_report':
            $reportTitle = "Overall Discount Report"; $reportHeaders = ['#', 'Date', 'Invoice/Bill No.', 'Type', 'Party Name', 'Discount Amount'];
            $st = $pdo->prepare("SELECT invoice_date as dt, invoice_number as ref, 'Sale' as type, p.party_name, discount_total as disc FROM sales s LEFT JOIN parties p ON p.id=s.party_id WHERE s.company_id=? AND invoice_date BETWEEN ? AND ? AND discount_total > 0 UNION ALL SELECT bill_date as dt, bill_number as ref, 'Purchase' as type, p.party_name, discount_total as disc FROM purchases pu LEFT JOIN parties p ON p.id=pu.party_id WHERE pu.company_id=? AND bill_date BETWEEN ? AND ? AND discount_total > 0 ORDER BY dt DESC"); $st->execute([$company_id, $from, $to, $company_id, $from, $to]);
            $totD = 0; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $r) { $totD += $r['disc']; $reportRows[] = [$i+1, date('d/m/Y', strtotime($r['dt'])), $r['ref']?:'-', $r['type'], $r['party_name']?:'-', fmt($r['disc'])]; }
            $reportTotals = ['Total Discounts In/Out' => fmt($totD)];
            break;

        case 'gst_report': case 'gst_rate_report':
            $reportTitle = "GST Rate Report"; $reportHeaders = ['#', 'GST Rate %', 'Taxable Value', 'Tax Amount Collected'];
            try { $st = $pdo->prepare("SELECT COALESCE(i.tax_rate, '0') as rate, SUM(si.row_amount - si.tax_amount) as base, SUM(si.tax_amount) as tax FROM sale_items si JOIN sales s ON s.id=si.sale_id LEFT JOIN items i ON si.item_id=i.id WHERE s.company_id=? AND s.invoice_date BETWEEN ? AND ? GROUP BY rate"); $st->execute([$company_id, $from, $to]); foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $r) { if($r['base']>0) $reportRows[] = [$i+1, $r['rate'].'%', fmt($r['base']), fmt($r['tax'])]; } } catch(Exception $e) { $emptyStateMessage = "Tax Rate grouping requires Database Update script to run."; }
            break;
            
        case 'tcs_receivable': case 'tds_payable': case 'tds_receivable': case 'form_27eq':
            $reportTitle = strtoupper(str_replace('_', ' ', $currentReport)); $reportHeaders = ['#', 'Date', 'Party', 'Base Value', 'TDS/TCS Deducted'];
            try { $st = $pdo->prepare("SELECT invoice_date as dt, p.party_name, total_amount as base, tds_amount as tax FROM sales s LEFT JOIN parties p ON s.party_id=p.id WHERE s.company_id=? AND s.invoice_date BETWEEN ? AND ? AND s.tds_amount > 0"); $st->execute([$company_id, $from, $to]); $totTax = 0; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $r) { $totTax += $r['tax']; $reportRows[] = [$i+1, date('d/m/Y', strtotime($r['dt'])), $r['party_name'], fmt($r['base']), fmt($r['tax'])]; } $reportTotals = ['Total Tax Deducted' => fmt($totTax)]; } catch(Exception $e) { $emptyStateMessage = "TDS/TCS tracking requires Database Update script to run."; }
            break;

        case 'expense_report':
            $reportTitle = "Overhead Expense Breakdown"; $reportHeaders = ['#', 'Date', 'Expense No.', 'Category', 'Vendor', 'Payment Mode', 'Amount'];
            $st = $pdo->prepare("SELECT ex.expense_date, ex.expense_no, ec.category_name, p.party_name, ex.payment_type, ex.total_amount FROM expenses ex LEFT JOIN expense_categories ec ON ec.id = ex.category_id LEFT JOIN parties p ON p.id = ex.party_id WHERE ex.company_id = ? AND ex.expense_date BETWEEN ? AND ? {$pWhereExp} ORDER BY ex.expense_date DESC"); $st->execute([$company_id, $from, $to]);
            $totExp = 0; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $e) { $totExp += $e['total_amount']; $reportRows[] = [$i + 1, date('d/m/Y', strtotime($e['expense_date'])), $e['expense_no'] ?: '-', $e['category_name'] ?: 'Direct Cost', $e['party_name'] ?: '-', $e['payment_type'], fmt($e['total_amount'])]; }
            $reportTotals = ['Total Ledger Overhead' => fmt($totExp)];
            break;
            
        case 'expense_category_report':
            $reportTitle = "Expense Category Analysis"; $reportHeaders = ['#', 'Expense Category', 'Total Entries', 'Total Amount Spent'];
            $st = $pdo->prepare("SELECT c.category_name, COUNT(e.id) as cnt, SUM(e.total_amount) as amt FROM expenses e JOIN expense_categories c ON e.category_id = c.id WHERE e.company_id = ? AND e.expense_date BETWEEN ? AND ? GROUP BY c.id ORDER BY amt DESC"); $st->execute([$company_id, $from, $to]);
            $totA = 0; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $e) { $totA += $e['amt']; $reportRows[] = [$i+1, $e['category_name'], $e['cnt'], fmt($e['amt'])]; }
            $reportTotals = ['Total Categorized Expense' => fmt($totA)];
            break;

        case 'expense_item_report':
            $reportTitle = "Expense Item Breakdown"; $reportHeaders = ['#', 'Item/Description', 'Purchased Qty', 'Total Cost'];
            $st = $pdo->prepare("SELECT ei.item_name, SUM(ei.qty) as q, SUM(ei.row_amount) as amt FROM expense_items ei JOIN expenses e ON e.id = ei.expense_id WHERE e.company_id = ? AND e.expense_date BETWEEN ? AND ? GROUP BY ei.item_name ORDER BY amt DESC"); $st->execute([$company_id, $from, $to]);
            $totA = 0; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $e) { $totA += $e['amt']; $reportRows[] = [$i+1, $e['item_name'], number_format($e['q'],2), fmt($e['amt'])]; }
            $reportTotals = ['Total Itemized Expense' => fmt($totA)];
            break;

        case 'labor_attendance':
            $reportTitle = "Employee Attendance Summary"; $reportHeaders = ['#', 'Employee Name', 'Designation', 'Present', 'Absent', 'Half Day', 'Leaves'];
            $st = $pdo->prepare("SELECT e.id, e.employee_name, e.designation, COUNT(CASE WHEN a.status = 'Present' THEN 1 END) as p_cnt, COUNT(CASE WHEN a.status = 'Absent' THEN 1 END) as a_cnt, COUNT(CASE WHEN a.status = 'Half Day' THEN 1 END) as h_cnt, COUNT(CASE WHEN a.status IN ('Paid Leave','Holiday') THEN 1 END) as l_cnt FROM employees e LEFT JOIN attendance a ON e.id = a.employee_id AND a.attendance_date BETWEEN ? AND ? WHERE e.company_id = ? GROUP BY e.id ORDER BY e.employee_name ASC"); $st->execute([$from, $to, $company_id]);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $r) { $reportRows[] = [$i + 1, $r['employee_name'], $r['designation'] ?: 'Staff', $r['p_cnt'], $r['a_cnt'], $r['h_cnt'], $r['l_cnt']]; }
            break;

        case 'payroll_disbursed':
            $reportTitle = "Payroll Disbursed Log"; $reportHeaders = ['#', 'Payment Date', 'Employee Name', 'Salary Month', 'Mode', 'Amount Paid'];
            $st = $pdo->prepare("SELECT sp.payment_date, e.employee_name, sp.salary_month, sp.payment_type, sp.amount_paid FROM salary_payments sp JOIN employees e ON e.id = sp.employee_id WHERE sp.company_id = ? AND sp.payment_date BETWEEN ? AND ? ORDER BY sp.payment_date DESC"); $st->execute([$company_id, $from, $to]);
            $totPaid = 0; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $p) { $totPaid += $p['amount_paid']; $reportRows[] = [$i + 1, date('d/m/Y', strtotime($p['payment_date'])), $p['employee_name'], $p['salary_month'], $p['payment_type'], fmt($p['amount_paid'])]; }
            $reportTotals = ['Total Salaries Disbursed' => fmt($totPaid)];
            break;

        case 'employee_advance_outstanding':
            $reportTitle = "Employee Advance — Outstanding Balance"; $reportHeaders = ['#', 'Employee Name', 'Designation', 'Total Given', 'Total Recovered', 'Outstanding Balance'];
            $st = $pdo->prepare("
                SELECT e.employee_name, e.designation,
                    COALESCE(SUM(ea.amount),0) AS total_given,
                    COALESCE(SUM(ea.recovered_amount),0) AS total_recovered,
                    COALESCE(SUM(CASE WHEN ea.status='Active' THEN ea.amount - ea.recovered_amount ELSE 0 END),0) AS outstanding
                FROM employees e
                JOIN employee_advances ea ON ea.employee_id = e.id AND ea.company_id = e.company_id
                WHERE e.company_id = ?
                GROUP BY e.id, e.employee_name, e.designation
                HAVING outstanding > 0.005
                ORDER BY outstanding DESC
            ");
            $st->execute([$company_id]);
            $totOut = 0; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $o) { $totOut += $o['outstanding']; $reportRows[] = [$i + 1, $o['employee_name'], $o['designation'] ?: 'Staff', fmt($o['total_given']), fmt($o['total_recovered']), fmt($o['outstanding'])]; }
            $reportTotals = ['Total Outstanding Advance' => fmt($totOut)];
            $emptyStateMessage = "🎉 No employees currently have a pending advance balance.";
            break;

        case 'employee_advance_given':
            $reportTitle = "Employee Advance — Given Log"; $reportHeaders = ['#', 'Date', 'Employee Name', 'Amount', 'Payment Type', 'Reason', 'Recovered', 'Balance', 'Status'];
            $st = $pdo->prepare("
                SELECT ea.*, e.employee_name, (ea.amount - ea.recovered_amount) AS balance
                FROM employee_advances ea
                JOIN employees e ON e.id = ea.employee_id
                WHERE ea.company_id = ? AND ea.advance_date BETWEEN ? AND ?
                ORDER BY ea.advance_date DESC
            ");
            $st->execute([$company_id, $from, $to]);
            $totGiven = 0; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $a) {
                $totGiven += $a['amount'];
                $reportRows[] = [$i + 1, date('d/m/Y', strtotime($a['advance_date'])), $a['employee_name'], fmt($a['amount']), $a['payment_type'], $a['reason'] ?: '—', fmt($a['recovered_amount']), fmt($a['balance']), $a['status']];
            }
            $reportTotals = ['Total Advance Given' => fmt($totGiven)];
            break;

        case 'employee_advance_recovery':
            $reportTitle = "Employee Advance — Recovery History"; $reportHeaders = ['#', 'Recovery Date', 'Employee Name', 'Salary Month', 'Amount Recovered'];
            $st = $pdo->prepare("
                SELECT ar.*, e.employee_name
                FROM advance_recoveries ar
                JOIN employees e ON e.id = ar.employee_id
                WHERE ar.company_id = ? AND ar.recovery_date BETWEEN ? AND ?
                ORDER BY ar.recovery_date DESC
            ");
            $st->execute([$company_id, $from, $to]);
            $totRec = 0; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $r) {
                $totRec += $r['amount_recovered'];
                $reportRows[] = [$i + 1, date('d/m/Y', strtotime($r['recovery_date'])), $r['employee_name'], date('F Y', strtotime($r['salary_month'].'-01')), fmt($r['amount_recovered'])];
            }
            $reportTotals = ['Total Recovered via Salary' => fmt($totRec)];
            break;

        case 'cheque_register':
            $reportTitle = "Cheque Register"; $reportHeaders = ['#', 'Date', 'Type', 'Party', 'Cheque No.', 'Bank', 'Amount', 'Status'];
            $st = $pdo->prepare("SELECT c.*, p.party_name FROM cheques c LEFT JOIN parties p ON p.id=c.party_id WHERE c.company_id=? AND c.cheque_date BETWEEN ? AND ? ORDER BY c.cheque_date DESC"); $st->execute([$company_id, $from, $to]);
            $totAmt = 0; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $c) { $totAmt += $c['amount']; $reportRows[] = [$i+1, date('d/m/Y', strtotime($c['cheque_date'])), ucfirst($c['cheque_type']), $c['party_name'] ?: '—', $c['cheque_number'] ?: '—', $c['bank_name'] ?: '—', fmt($c['amount']), $c['status']]; }
            $reportTotals = ['Total Cheque Value' => fmt($totAmt)];
            break;

        case 'loan_summary':
            $reportTitle = "Loan Account Summary"; $reportHeaders = ['#', 'Account Name', 'Lender / Bank', 'Current Balance', 'Interest Rate', 'Term'];
            $st = $pdo->prepare("SELECT * FROM loan_accounts WHERE company_id = ? ORDER BY account_name ASC"); $st->execute([$company_id]);
            $totBal = 0; foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $l) { $totBal += $l['current_balance']; $reportRows[] = [$i+1, $l['account_name'], $l['lender_bank'] ?: '—', fmt($l['current_balance']), $l['interest_rate'] !== null ? $l['interest_rate'].'% p.a.' : '—', $l['term_duration_months'] ? $l['term_duration_months'].' months' : '—']; }
            $reportTotals = ['Total Loan Balance' => fmt($totBal)];
            break;

        case 'production_summary':
            $pWhere = "";
            $pParams = [$company_id, $from, $to];
            
            if ($party_filter !== 'all') {
                $reportTitle = "Production Party Statement";
                $pWhere = " AND pe.party_id = ? ";
                $pParams[] = (int)$party_filter;

                $pStmt = $pdo->prepare("SELECT party_name, phone_number, gstin, gst_type, email, billing_address, billing_city, billing_pincode, state FROM parties WHERE id = ? AND company_id = ?");
                $pStmt->execute([(int)$party_filter, $company_id]);
                $pData = $pStmt->fetch(PDO::FETCH_ASSOC);
                if ($pData) {
                    $reportPartyName = $pData['party_name'];
                    $reportPartyPhone = $pData['phone_number'] ?: '-';
                    $reportPartyGSTIN = $pData['gstin'] ?: '-';
                    $reportPartyGSTType = $pData['gst_type'] ?: 'Unregistered/Consumer';
                    $reportPartyEmail = $pData['email'] ?: '-';
                    
                    $addrParts = [];
                    if (!empty($pData['billing_address'])) $addrParts[] = trim($pData['billing_address']);
                    if (!empty($pData['billing_city'])) $addrParts[] = trim($pData['billing_city']);
                    if (!empty($pData['state'])) $addrParts[] = trim($pData['state']);
                    if (!empty($pData['billing_pincode'])) $addrParts[] = trim($pData['billing_pincode']);
                    $reportPartyAddress = !empty($addrParts) ? implode(', ', $addrParts) : '-';
                }
            } else {
                $reportTitle = "Production Summary";
            }

            $reportHeaders = ['#', 'Date', 'Department', 'Production No.', 'Party Name', 'Total Qty', 'Damage Qty', 'Total Value', 'Damage Value'];
            
            $st = $pdo->prepare("SELECT pe.*, d.department_name, p.party_name 
                                  FROM production_entries pe 
                                  JOIN departments d ON d.id = pe.department_id 
                                  LEFT JOIN parties p ON p.id = pe.party_id 
                                  WHERE pe.company_id = ? AND pe.production_date BETWEEN ? AND ? {$pWhere} 
                                  ORDER BY pe.production_date DESC, pe.id DESC");
            $st->execute($pParams);
            $pEntries = $st->fetchAll(PDO::FETCH_ASSOC);

            $totQty = 0; $totDamageQty = 0; $totVal = 0; $totDamageVal = 0;
            
            foreach ($pEntries as $i => $p) { 
                $totQty += (float)$p['total_qty']; 
                $totDamageQty += (float)$p['total_damage_qty']; 
                $totVal += (float)$p['total_amount']; 
                $totDamageVal += (float)$p['total_damage_amount']; 

                $reportRows[] = [
                    $i + 1, 
                    date('d/m/Y', strtotime($p['production_date'])), 
                    $p['department_name'], 
                    $p['production_no'], 
                    $p['party_name'] ?: '—', 
                    number_format((float)$p['total_qty'], 2), 
                    number_format((float)$p['total_damage_qty'], 2), 
                    fmt($p['total_amount']), 
                    fmt($p['total_damage_amount'])
                ]; 

                $piStmt = $pdo->prepare("SELECT item_name, qty, rate, amount, damage_qty, damage_amount FROM production_items WHERE production_id = ?");
                $piStmt->execute([$p['id']]);
                $pItems = $piStmt->fetchAll(PDO::FETCH_ASSOC);
                if (count($pItems) > 0) {
                    $reportRows[] = buildProductionItemSubTable($pItems);
                }
            }

            $reportTotals = [
                'Total Qty Produced' => number_format($totQty, 2), 
                'Total Damage Qty' => number_format($totDamageQty, 2), 
                'Total Value' => fmt($totVal), 
                'Total Damage Value' => fmt($totDamageVal)
            ];
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Business Reports Suite — Success Works</title>

    <style>
        html, body { background: linear-gradient(135deg, #eef2f7 0%, #dde6f0 50%, #eef2f7 100%); background-attachment: fixed; }
    </style>

    <link href="theme.css?v=11" rel="stylesheet">
    <link href="app-layout.css?v=11" rel="stylesheet">
    
    <style>
        .reports-main { flex: 1; display: flex; flex-direction: column; overflow: hidden; background: var(--workspace-bg); width: 100%; }
        
        .rep-top-bar { display: flex; justify-content: space-between; align-items: center; padding: 16px 24px; background: #fff; border-bottom: 1px solid var(--border); gap: 16px; flex-shrink: 0; flex-wrap: wrap; box-shadow: 0 1px 2px rgba(0,0,0,0.02); }
        .rep-filter-group { display: flex; align-items: center; gap: 14px; flex-wrap: wrap; }
        
        .date-picker-cluster { display: flex; align-items: center; background: #fff; border: 1px solid var(--border); border-radius: 8px; overflow: hidden; height: 38px; }
        .rep-select-inline { border: none; border-right: 1px solid var(--border); background: #f8fafc; padding: 0 14px; height: 100%; outline: none; font-size: 13.5px; font-weight: 600; color: var(--text); font-family: inherit; cursor: pointer; }
        
        .rep-date-pill { display: flex; align-items: center; height: 100%; }
        .rep-date-pill .lbl { color: var(--muted); padding: 0 12px; height: 100%; display: flex; align-items: center; font-size: 12px; font-weight: 700; border-right: 1px solid var(--border); background: #fff; }
        .rep-date-pill input { border: none; padding: 0 5px !important; height: 100%; outline: none; font-size: 13.5px; color: var(--text); font-family: inherit; font-weight: 500; background: #fff; border-right: 1px solid var(--border); min-width: 115px !important; width: 115px !important; text-align: center; }
        .rep-date-pill input:last-child { border-right: none; }
        
        .rep-select { padding: 0 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 13.5px; font-weight: 600; outline: none; background: #fff; height: 38px; min-width: 180px; font-family: inherit; color: var(--text); }
        .rep-export-btns { display: flex; gap: 8px; }
        .btn-excel-export { background: #16a34a; color: #fff; border: none; padding: 0 16px; border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; height: 38px; transition: 0.2s; }
        .btn-pdf-export { background: #dc2626; color: #fff; border: none; padding: 0 16px; border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; height: 38px; transition: 0.2s; }
        .btn-print-report { background: #fff; color: var(--text); border: 1px solid var(--border); padding: 0 16px; border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; height: 38px; transition: 0.2s; }
        .btn-whatsapp-share { background: #25D366; color: #fff; border: none; padding: 0 16px; border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; height: 38px; transition: 0.2s; }
        .btn-whatsapp-share:hover { background: #1ebd5a; }
        .btn-whatsapp-share .wa-icon { width: 18px; height: 18px; flex-shrink: 0; display: block; }
        
        .rep-content-area { flex: 1; padding: 24px; overflow-y: auto; background: var(--workspace-bg); width: 100%; box-sizing: border-box; }
        .rep-card { background: #fff; border: 1px solid var(--border); border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.03); display: flex; flex-direction: column; width: 100%; overflow: hidden; }
        .table-responsive-wrapper { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        .rep-tbl { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 13.5px; min-width: 800px; } 
        .rep-tbl th { background: #f8fafc; color: var(--muted); padding: 14px 16px; font-weight: 700; border-bottom: 2px solid var(--border); text-transform: uppercase; font-size: 11.5px; text-align: left; letter-spacing: 0.5px; }
        .rep-tbl td { padding: 14px 16px; border-bottom: 1px solid #f1f5f9; color: var(--text); white-space: nowrap; font-weight: 500; }
        .rep-footer-summary { display: flex; justify-content: flex-end; gap: 32px; padding: 16px 24px; background: #f8fafc; border-top: 2px solid var(--border); font-size: 14px; font-weight: 700; }
        .rep-footer-summary b { color: var(--green); font-size: 15px; }

        /* CATALOG INDEX DESIGN */
        .catalog-container { display: grid; grid-template-columns: repeat(auto-fill, minmax(360px, 1fr)); gap: 24px; width: 100%; padding-bottom: 40px; }
        .catalog-block { background: #fff; border: 1px solid var(--border); border-radius: 12px; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.02); overflow: hidden; display: flex; flex-direction: column; }
        .catalog-hdr { background: #f8fafc; padding: 14px 20px; font-size: 12.5px; font-weight: 800; color: #1e293b; text-transform: uppercase; letter-spacing: 0.5px; border-bottom: 1px solid var(--border); display: flex; align-items: center; gap: 10px; }
        .catalog-list { display: flex; flex-direction: column; }
        .catalog-item { display: flex; align-items: center; justify-content: space-between; padding: 12px 20px; font-size: 13.5px; color: #475569; text-decoration: none; border-bottom: 1px solid #f1f5f9; font-weight: 600; transition: 0.2s; }
        .catalog-item:last-child { border-bottom: none; }
        .catalog-item:hover { background: #eff6ff; color: var(--blue); padding-left: 24px; }
        .catalog-item i { font-size: 16px; opacity: 0.5; }

        .mobile-header-utility { display: none; }
        
        @media screen and (max-width: 992px) {
            #installWindowsAppBtn, .windows-download-banner, [id*="windows-app"] { display: none !important; }
            
            .mobile-header-utility { display: flex; align-items: center; justify-content: flex-start; background: #fff; padding: 12px 16px; border-bottom: 1px solid #e2e8f0; position: sticky; top: 0; z-index: 1000; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
            .btn-mobile-back { display: flex; align-items: center; gap: 8px; background: #f1f5f9; border: none; padding: 8px 14px; border-radius: 6px; color: #334155; font-weight: 600; font-size: 14px; cursor: pointer; }
            .mobile-view-title { margin-left: 16px; font-weight: 700; color: #1e293b; font-size: 16px; text-transform: uppercase; }

            .topbar { padding: 16px 16px 16px 68px !important; }
            .rep-top-bar { flex-direction: column; align-items: stretch; padding: 16px; gap: 12px; }
            .rep-filter-group { width: 100%; display: flex; flex-direction: column; gap: 10px; }
            .date-picker-cluster { width: 100%; flex-direction: column; height: auto; border: none; background: transparent; }
            .rep-select-inline { width: 100%; border: 1px solid var(--border); border-radius: 8px; margin-bottom: 10px; height: 38px; }
            .rep-date-pill { width: 100%; border: 1px solid var(--border); border-radius: 8px; height: auto; display: grid !important; grid-template-columns: 60px 1fr; }
            .rep-date-pill .lbl { border-right: none !important; border-bottom: 1px solid var(--border); height: 38px !important; font-size: 12px !important; }
            .rep-date-pill input { width: 100% !important; min-width: 0 !important; height: 38px !important; border-right: none !important; border-bottom: 1px solid var(--border); font-size: 13px !important; }
            .rep-select { width: 100%; }
            .rep-export-btns { display: flex; width: 100%; gap: 8px; flex-wrap: wrap; }
            .btn-excel-export, .btn-pdf-export, .btn-print-report, .btn-whatsapp-share { flex: 1; justify-content: center; }
            .rep-content-area { padding: 12px; }
            .catalog-container { grid-template-columns: 1fr; gap: 16px; }
        }

        @media print {
            @page { size: landscape; margin: 12mm; }
            html, body { background: #fff !important; }
            .app > *:not(.main) { display: none !important; }
            .sidebar {
                display: none !important;
                width: 0 !important;
                min-width: 0 !important;
                flex: 0 !important;
                background: #fff !important;
                box-shadow: none !important;
            }
            .app {
                display: block !important;
                background: #fff !important;
                border: none !important;
                box-shadow: none !important;
            }
            .main {
                background: #fff !important;
                border: none !important;
                border-left: none !important;
                box-shadow: none !important;
                margin: 0 !important;
                width: 100% !important;
            }
            .rep-top-bar, .rep-export-btns,
            .mobile-header-utility, #installWindowsAppBtn, .windows-download-banner,
            .btn-excel-export, .btn-pdf-export, .btn-print-report, .btn-whatsapp-share {
                display: none !important;
            }
            .rep-content-area { padding: 0 !important; margin: 0 !important; width: 100% !important; }
            .table-responsive-wrapper { width: 100% !important; overflow: visible !important; }
            .rep-tbl { min-width: 0 !important; width: 100% !important; table-layout: auto; font-size: 11px; }
            .rep-tbl th, .rep-tbl td { padding: 6px 8px !important; white-space: normal !important; }
            .card, .catalog-container { box-shadow: none !important; border: none !important; }
            * { box-shadow: none !important; }

            html, body, .app, .main, .rep-content-area, .card {
                height: auto !important;
                max-height: none !important;
                overflow: visible !important;
            }
            .rep-tbl thead { display: table-header-group; }
            .rep-tbl tr { page-break-inside: avoid; }
            .rep-tbl { page-break-inside: auto; }
        }
    </style>
</head>
<body>

<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        
        <?php if ($currentReport !== 'catalog'): ?>
        <div class="topbar">
            <div class="topbar-title"><?php echo htmlspecialchars($reportTitle); ?></div>
            <div class="topbar-actions">
                <a href="reports.php" class="btn btn-outline">← Back to List</a>
            </div>
        </div>
        <form method="GET" action="reports.php" id="repFilterForm" class="rep-top-bar">
            <input type="hidden" name="report" value="<?php echo htmlspecialchars($currentReport); ?>">
            
            <div class="rep-filter-group">
                <div class="date-picker-cluster">
                    <select name="preset" class="rep-select-inline" onchange="document.getElementById('repFilterForm').submit()">
                        <option value="this_month" <?php echo $preset=='this_month'?'selected':''; ?>>This Month</option>
                        <option value="last_month" <?php echo $preset=='last_month'?'selected':''; ?>>Last Month</option>
                        <option value="this_quarter" <?php echo $preset=='this_quarter'?'selected':''; ?>>This Quarter</option>
                        <option value="this_year" <?php echo $preset=='this_year'?'selected':''; ?>>This Year</option>
                        <option value="custom" <?php echo $preset=='custom'?'selected':''; ?>>Custom Dates</option>
                    </select>

                    <div id="customDateRange" class="rep-date-pill" style="display:flex;">
                        <span class="lbl">From</span>
                        <input type="date" name="from" value="<?php echo $from; ?>" onchange="document.getElementById('repFilterForm').submit()">
                        <span class="lbl">To</span>
                        <input type="date" name="to" value="<?php echo $to; ?>" onchange="document.getElementById('repFilterForm').submit()">
                    </div>
                </div>

                <?php if (!$hidePartyFilter): ?>
                <select name="party_id" class="rep-select" onchange="document.getElementById('repFilterForm').submit()">
                    <option value="all">All Vendor/Party Profiles</option>
                    <?php foreach ($partiesList as $p): ?>
                        <option value="<?php echo $p['id']; ?>" <?php echo $party_filter == $p['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($p['party_name']); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>

                <?php if ($currentReport === 'bank_statement'): ?>
                <select name="account" class="rep-select" onchange="document.getElementById('repFilterForm').submit()">
                    <?php foreach ($bankAccountsList as $acc): ?>
                        <option value="<?php echo htmlspecialchars($acc); ?>" <?php echo ($_GET['account'] ?? 'Cash') === $acc ? 'selected' : ''; ?>><?php echo htmlspecialchars($acc); ?></option>
                    <?php endforeach; ?>
                </select>
                <?php endif; ?>
            </div>

            <div class="rep-export-btns">
                <button type="button" class="btn-excel-export" onclick="runReportExcelExport()"><i class="ph ph-file-csv"></i> Excel</button>
                <button type="button" class="btn-pdf-export" onclick="runReportPDFExport()"><i class="ph ph-file-pdf"></i> PDF</button>
                <button type="button" class="btn-print-report" onclick="window.print()"><i class="ph ph-printer"></i> Print</button>
                <button type="button" class="btn-whatsapp-share" onclick="runReportWhatsAppShare()"><svg class="wa-icon" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.89.49 3.73 1.42 5.35L2 22l4.89-1.28a9.86 9.86 0 0 0 5.15 1.42h.01c5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.84 14.09c-.24.68-1.42 1.25-1.96 1.33-.5.07-1.14.1-1.84-.12-.42-.13-.97-.32-1.67-.62-2.94-1.27-4.85-4.23-5-4.42-.14-.19-1.18-1.57-1.18-3 0-1.42.75-2.12 1.01-2.41.27-.29.58-.36.78-.36h.56c.18 0 .42-.07.65.5.24.58.82 2 .89 2.15.07.14.12.31.02.5-.1.19-.14.31-.28.48-.14.17-.3.37-.42.5-.14.14-.28.29-.12.56.16.27.7 1.15 1.5 1.86 1.03.92 1.9 1.2 2.17 1.34.27.14.43.12.59-.07.16-.19.68-.79.86-1.06.18-.27.36-.22.61-.13.24.09 1.55.73 1.82.86.27.14.45.2.52.31.07.12.07.67-.17 1.35z"/></svg> WhatsApp</button>
            </div>
        </form>
        <?php else: ?>
        <div class="topbar">
            <div class="topbar-title"><i class="ph ph-chart-line-up" style="vertical-align:middle; margin-right:6px;"></i> Business Reports Suite</div>
        </div>
        <?php endif; ?>

        <div class="rep-content-area">
            
            <?php if ($currentReport === 'catalog'): ?>
            <div class="catalog-container">
                
                <div class="catalog-block">
                    <div class="catalog-hdr"><i class="ph ph-receipt"></i> Transaction Reports</div>
                    <div class="catalog-list">
                        <a href="reports.php?report=sale" class="catalog-item"><span>Sale</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=purchase" class="catalog-item"><span>Purchase</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=day_book" class="catalog-item"><span>Day Book</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=all_transactions" class="catalog-item"><span>All Transactions Analysis</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=profit_loss" class="catalog-item"><span>Profit And Loss Statement</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=bill_wise_profit" class="catalog-item"><span>Bill Wise Profit</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=cash_flow" class="catalog-item"><span>Cash flow</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=trial_balance" class="catalog-item"><span>Trial Balance Report</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=balance_sheet" class="catalog-item"><span>Balance Sheet</span><i class="ph ph-caret-right"></i></a>
                    </div>
                </div>

                <div class="catalog-block">
                    <div class="catalog-hdr"><i class="ph ph-users"></i> Party Reports</div>
                    <div class="catalog-list">
                        <a href="reports.php?report=party_statement" class="catalog-item"><span>Party Statement</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=party_wise_profit" class="catalog-item"><span>Party wise Profit &amp; Loss</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=all_parties" class="catalog-item"><span>All parties</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=party_report_by_item" class="catalog-item"><span>Party Report By Item</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=sale_purchase_by_party" class="catalog-item"><span>Sale Purchase By Party</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=sale_purchase_party_group" class="catalog-item"><span>Sale Purchase By Party Group</span><i class="ph ph-caret-right"></i></a>
                    </div>
                </div>

                <div class="catalog-block">
                    <div class="catalog-hdr"><i class="ph ph-percent"></i> GST Reports</div>
                    <div class="catalog-list">
                        <a href="reports.php?report=gstr_1" class="catalog-item"><span>GSTR 1</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=gstr_2" class="catalog-item"><span>GSTR 2</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=gstr_3b" class="catalog-item"><span>GSTR 3 B</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=sale_summary_hsn" class="catalog-item"><span>Sale Summary By HSN</span><i class="ph ph-caret-right"></i></a>
                    </div>
                </div>

                <div class="catalog-block">
                    <div class="catalog-hdr"><i class="ph ph-package"></i> Item / Stock Report</div>
                    <div class="catalog-list">
                        <a href="reports.php?report=stock_summary" class="catalog-item"><span>Stock summary</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=item_report_party" class="catalog-item"><span>Item Report By Party</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=item_profit_loss" class="catalog-item"><span>Item Wise Profit And Loss</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=item_category_pl" class="catalog-item"><span>Item Category Wise Profit And Loss</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=low_stock" class="catalog-item"><span>Low Stock Summary</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=stock_detail" class="catalog-item"><span>Stock Detail</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=item_detail" class="catalog-item"><span>Item Detail</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=sale_purchase_item_category" class="catalog-item"><span>Sale/ Purchase Report By Item Category</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=stock_summary_category" class="catalog-item"><span>Stock Summary Report By Item Category</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=item_wise_discount" class="catalog-item"><span>Item Wise Discount</span><i class="ph ph-caret-right"></i></a>
                    </div>
                </div>

                <div class="catalog-block">
                    <div class="catalog-hdr"><i class="ph ph-trend-up"></i> Business Status</div>
                    <div class="catalog-list">
                        <a href="reports.php?report=bank_statement" class="catalog-item"><span>Bank Statement</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=discount_report" class="catalog-item"><span>Discount Report</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=cheque_register" class="catalog-item"><span>Cheque Register</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=loan_summary" class="catalog-item"><span>Loan Statement</span><i class="ph ph-caret-right"></i></a>
                    </div>
                </div>

                <div class="catalog-block">
                    <div class="catalog-hdr"><i class="ph ph-calculator"></i> Taxes</div>
                    <div class="catalog-list">
                        <a href="reports.php?report=gst_report" class="catalog-item"><span>GST Report</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=gst_rate_report" class="catalog-item"><span>GST Rate Report</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=form_27eq" class="catalog-item"><span>Form No. 27EQ</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=tcs_receivable" class="catalog-item"><span>TCS Receivable</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=tds_payable" class="catalog-item"><span>TDS Payable</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=tds_receivable" class="catalog-item"><span>TDS Receivable</span><i class="ph ph-caret-right"></i></a>
                    </div>
                </div>

                <div class="catalog-block">
                    <div class="catalog-hdr"><i class="ph ph-coins"></i> Expense Report</div>
                    <div class="catalog-list">
                        <a href="reports.php?report=expense_report" class="catalog-item"><span>Expense</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=expense_category_report" class="catalog-item"><span>Expense Category Report</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=expense_item_report" class="catalog-item"><span>Expense Item Report</span><i class="ph ph-caret-right"></i></a>
                    </div>
                </div>

                <div class="catalog-block">
                    <div class="catalog-hdr"><i class="ph ph-identification-badge"></i> Staff &amp; Salary</div>
                    <div class="catalog-list">
                        <a href="reports.php?report=labor_attendance" class="catalog-item"><span>Attendance Summary Report</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=payroll_disbursed" class="catalog-item"><span>Payroll Disbursed Log</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=employee_advance_outstanding" class="catalog-item"><span>Employee Advance — Outstanding Balance</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=employee_advance_given" class="catalog-item"><span>Employee Advance — Given Log</span><i class="ph ph-caret-right"></i></a>
                        <a href="reports.php?report=employee_advance_recovery" class="catalog-item"><span>Employee Advance — Recovery History</span><i class="ph ph-caret-right"></i></a>
                    </div>
                </div>

                <?php if ($isCompanyPortal): ?>
                <div class="catalog-block">
                    <div class="catalog-hdr"><i class="ph ph-factory"></i> Production</div>
                    <div class="catalog-list">
                        <a href="reports.php?report=production_summary" class="catalog-item"><span>Production Summary</span><i class="ph ph-caret-right"></i></a>
                    </div>
                </div>
                <?php endif; ?>

            </div>

            <?php else: ?>
            <div id="pdfReportArea" style="background:#fff; padding: 10px;">
                
                <!-- 🚀 CUSTOM HEADER FOR PARTY STATEMENT & PRODUCTION PARTY STATEMENT -->
                <?php if (($currentReport === 'party_statement' || $currentReport === 'production_summary') && $party_filter !== 'all' && !empty($reportPartyName)): ?>
                    <div style="margin-bottom: 24px; border-bottom: 2px solid #e2e8f0; padding-bottom: 16px; font-family: 'Plus Jakarta Sans', sans-serif;">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom: 12px;">
                            <div>
                                <div style="font-size: 20px; font-weight: 800; color: #0f172a;"><?php echo htmlspecialchars($reportTitle); ?></div>
                                <div style="font-size: 13px; color: #64748b; margin-top: 2px;">Party Statement Profile</div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-size: 13px; color: #64748b; font-weight: 600; background: #f1f5f9; padding: 4px 10px; border-radius: 6px; display: inline-block;">
                                    Period: <?php echo date('d/m/Y', strtotime($from)); ?> to <?php echo date('d/m/Y', strtotime($to)); ?>
                                </div>
                            </div>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1.2fr 1fr 1fr; gap: 20px; background: #f8fafc; border: 1px solid #e2e8f0; padding: 14px; border-radius: 8px;">
                            <div>
                                <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; font-weight: 700; margin-bottom: 6px;">Party Details</div>
                                <div style="font-size: 14px; font-weight: 700; color: #0f172a; margin-bottom: 4px;"><?php echo htmlspecialchars($reportPartyName); ?></div>
                                <div style="font-size: 12.5px; color: #475569; margin-bottom: 2px;">Ph: <strong style="color: #0f172a;"><?php echo htmlspecialchars($reportPartyPhone); ?></strong></div>
                                <?php if ($reportPartyEmail !== '-'): ?>
                                    <div style="font-size: 12.5px; color: #475569;">Email: <strong style="color: #0f172a;"><?php echo htmlspecialchars($reportPartyEmail); ?></strong></div>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; font-weight: 700; margin-bottom: 6px;">Tax Information</div>
                                <div style="font-size: 12.5px; color: #475569; margin-bottom: 4px;">GSTIN: <strong style="color: #0f172a; font-family: monospace; font-size: 13px;"><?php echo htmlspecialchars($reportPartyGSTIN); ?></strong></div>
                                <div>
                                    <span style="background: #e0f2fe; color: #0369a1; padding: 2px 6px; border-radius: 4px; font-size: 11px; font-weight: 700; display: inline-block;">
                                        <?php echo htmlspecialchars($reportPartyGSTType); ?>
                                    </span>
                                </div>
                            </div>
                            <div>
                                <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em; color: #94a3b8; font-weight: 700; margin-bottom: 6px;">Billing Address</div>
                                <div style="font-size: 12px; color: #475569; line-height: 1.4; font-weight: 500;">
                                    <?php echo !empty($reportPartyAddress) && $reportPartyAddress !== '-' ? nl2br(htmlspecialchars($reportPartyAddress)) : '<span style="color:#94a3b8; font-style:italic;">No address configured</span>'; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div style="margin-bottom: 14px; font-weight: 700; font-size: 18px; color: #0f172a;">
                        <?php echo htmlspecialchars($reportTitle); ?>
                        <div style="font-size: 12px; color: #64748b; font-weight: 500; margin-top: 4px;">
                            Generated for Period: <?php echo date('d/m/Y', strtotime($from)); ?> to <?php echo date('d/m/Y', strtotime($to)); ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="rep-card">
                    <div class="table-responsive-wrapper">
                        <table class="rep-tbl" id="businessReportTargetTable">
                            <thead>
                                <tr>
                                    <?php foreach ($reportHeaders as $th): ?>
                                        <th><?php echo htmlspecialchars($th); ?></th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($reportRows)): ?>
                                    <tr>
                                        <td colspan="<?php echo count($reportHeaders); ?>" style="text-align:center; padding: 60px 20px; color: #94a3b8; font-weight: 500;">
                                            <?php echo htmlspecialchars($emptyStateMessage); ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($reportRows as $row): ?>
                                        <?php if (isset($row['is_raw_html']) && $row['is_raw_html'] === true): ?>
                                            <?php echo $row['html']; ?>
                                        <?php else: ?>
                                            <tr style="page-break-inside: avoid; break-inside: avoid;">
                                                <?php foreach ($row as $cell): ?>
                                                    <td><?php echo $cell; ?></td>
                                                <?php endforeach; ?>
                                            </tr>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if (!empty($reportTotals)): ?>
                        <div class="rep-footer-summary">
                            <?php foreach ($reportTotals as $lbl => $val): ?>
                                <span><?php echo htmlspecialchars($lbl); ?>: <b><?php echo htmlspecialchars($val); ?></b></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" defer></script>

<script>
document.addEventListener("DOMContentLoaded", function() {
    if (/Mobi|Android|iPhone/i.test(navigator.userAgent)) {
        document.querySelectorAll('#installWindowsAppBtn, .windows-download-banner, [id*="windows-app"]').forEach(el => el.remove());
    }
});

function isMobileDevice() {
    return /Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent);
}

function toggleCustomDates(val) { 
    document.getElementById('customDateRange').style.display = (val === 'custom') ? 'flex' : 'none'; 
}

function runReportExcelExport() {
    const tableElement = document.getElementById("businessReportTargetTable");
    if (!tableElement) return;

    let arrayBufferLines = [];
    arrayBufferLines.push("\ufeff"); 

    const targetedRows = tableElement.querySelectorAll("tr:not(.sub-table-row)");
    for (let idx = 0; idx < targetedRows.length; idx++) {
        let cellsBuffer = [], itemColumns = targetedRows[idx].querySelectorAll("td, th");
        for (let jdx = 0; jdx < itemColumns.length; jdx++) {
            let columnValueData = itemColumns[jdx].innerText.replace(/(\r\n|\n|\r)/gm, "").replace(/"/g, '""');
            cellsBuffer.push('"' + columnValueData + '"');
        }
        arrayBufferLines.push(cellsBuffer.join(","));
    }

    const compiledBlobData = new Blob([arrayBufferLines.join("\n")], { type: "text/csv;charset=utf-8;" });
    const virtualAnchorObject = document.createElement("a");
    virtualAnchorObject.download = "<?php echo str_replace(' ', '_', $reportTitle); ?>_" + new Date().toISOString().slice(0, 10) + ".csv";
    virtualAnchorObject.href = window.URL.createObjectURL(compiledBlobData);
    virtualAnchorObject.style.display = "none";
    document.body.appendChild(virtualAnchorObject);
    virtualAnchorObject.click();
    document.body.removeChild(virtualAnchorObject);
}

function runReportPDFExport() {
    if (typeof html2pdf === 'undefined') { alert("PDF library loading, please try again in 2 seconds."); return; }
    const reportElement = document.getElementById("pdfReportArea");
    
    const pdfOptions = {
        margin:       [0.5, 0.5, 0.5, 0.5],
        filename:     '<?php echo str_replace(' ', '_', $reportTitle); ?>.pdf',
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2, useCORS: true },
        jsPDF:        { unit: 'in', format: 'a4', orientation: 'landscape' }
    };

    html2pdf().set(pdfOptions).from(reportElement).save();
}

function runReportWhatsAppShare() {
    if (typeof html2pdf === 'undefined') { 
        alert("PDF library loading, please try again in 2 seconds."); 
        return; 
    }

    const reportTitle = <?php echo json_encode($reportTitle); ?>;
    const periodFrom = <?php echo json_encode(date('d/m/Y', strtotime($from))); ?>;
    const periodTo = <?php echo json_encode(date('d/m/Y', strtotime($to))); ?>;
    const partyName = <?php echo json_encode($reportPartyName); ?>;
    const partyPhone = <?php echo json_encode($filteredPartyPhone ?: $reportPartyPhone); ?>;
    const partyGSTIN = <?php echo json_encode($reportPartyGSTIN); ?>;
    const partyGSTType = <?php echo json_encode($reportPartyGSTType); ?>;
    const partyEmail = <?php echo json_encode($reportPartyEmail); ?>;
    const partyAddress = <?php echo json_encode($reportPartyAddress); ?>;

    const reportElement = document.getElementById("pdfReportArea");
    if (!reportElement) return;

    const shareBtn = document.querySelector(".btn-whatsapp-share");
    const originalContent = shareBtn.innerHTML;
    shareBtn.innerHTML = "Preparing PDF...";
    shareBtn.disabled = true;

    const pdfFileName = (partyName
        ? (reportTitle + '_' + partyName)
        : reportTitle
    ).replace(/\s+/g, '_') + '.pdf';
    
    const pdfOptions = {
        margin:       [0.5, 0.5, 0.5, 0.5],
        filename:     pdfFileName,
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2, useCORS: true },
        jsPDF:        { unit: 'in', format: 'a4', orientation: 'landscape' }
    };

    function buildShareMessage(downloadUrl) {
        let textLines = [];
        textLines.push("*" + reportTitle + "*");
        textLines.push("");

        if (partyName) {
            textLines.push("*Party Name:* " + partyName);
        }
        if (partyPhone && partyPhone !== '-') {
            textLines.push("*Contact No.:* " + partyPhone);
        }
        if (partyGSTIN && partyGSTIN !== '-') {
            textLines.push("*GSTIN:* " + partyGSTIN);
        }
        if (partyGSTType && partyGSTType !== '-') {
            textLines.push("*GST Type:* " + partyGSTType);
        }
        if (partyEmail && partyEmail !== '-') {
            textLines.push("*Email:* " + partyEmail);
        }
        if (partyAddress && partyAddress !== '-') {
            textLines.push("*Address:* " + partyAddress.replace(/\r?\n|\r/g, ", "));
        }
        textLines.push("*Duration:* From " + periodFrom + " to " + periodTo);

        const footerSummary = document.querySelector(".rep-footer-summary");
        if (footerSummary) {
            textLines.push("");
            const spans = footerSummary.querySelectorAll("span");
            spans.forEach(span => {
                textLines.push("*" + span.innerText.trim() + "*");
            });
        }

        if (downloadUrl) {
            textLines.push("");
            textLines.push("📄 *View / Download Full Report PDF:*");
            textLines.push(downloadUrl);
        }

        textLines.push("");
        textLines.push("---");
        textLines.push("🚀 *SuccessWorks — Business Management Software*");
        return textLines.join("\n");
    }

    function resetShareBtn() {
        shareBtn.innerHTML = originalContent;
        shareBtn.disabled = false;
    }

    html2pdf().set(pdfOptions).from(reportElement).outputPdf('blob').then(function(pdfBlob) {
        const pdfFile = new File([pdfBlob], pdfFileName, { type: 'application/pdf' });
        shareBtn.innerHTML = "Preparing Link...";

        const formData = new FormData();
        formData.append('pdf', pdfFile);
        formData.append('filename', pdfFileName);

        fetch('save_report_pdf.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(function(response) { return response.json(); })
        .then(async function(data) {
            if (data.success && data.url) {
                const message = buildShareMessage(data.url);

                // 🚀 MOBILE / APK LOGIC -> Direct WhatsApp App
                if (isMobileDevice()) {
                    let waTarget = (partyPhone && partyPhone !== '-') 
                        ? ('https://api.whatsapp.com/send?phone=' + encodeURIComponent(partyPhone) + '&text=' + encodeURIComponent(message))
                        : ('https://api.whatsapp.com/send?text=' + encodeURIComponent(message));
                    window.location.href = waTarget;
                    resetShareBtn();
                    return;
                }

                // 🚀 DESKTOP LOGIC -> SILENT BACKGROUND API SEND
                let targetPhone = (partyPhone && partyPhone !== '-') ? partyPhone : '';
                if (!targetPhone) {
                    targetPhone = prompt("Enter 10-digit mobile number to send Report silently via WhatsApp:");
                }

                if (!targetPhone || !targetPhone.trim()) {
                    alert("Sending cancelled: No valid phone number provided.");
                    resetShareBtn();
                    return;
                }

                shareBtn.innerHTML = "Sending silently...";
                try {
                    const response = await fetch('queue_whatsapp.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `phone=${encodeURIComponent(targetPhone.trim())}&message=${encodeURIComponent(message)}`
                    });
                    const result = await response.text();
                    if (result.trim() === 'Success') {
                        shareBtn.innerHTML = "✓ Sent Silently";
                        shareBtn.style.background = "#0E9F6E";
                        setTimeout(() => {
                            resetShareBtn();
                            shareBtn.style.background = "";
                        }, 3000);
                        
                        // Log send to database
                        const logFd = new FormData();
                        logFd.append('party_name', partyName || 'Report Recipient');
                        logFd.append('phone_number', targetPhone.trim());
                        logFd.append('message_type', 'report_pdf');
                        logFd.append('amount', 0);
                        fetch('log_whatsapp_send.php', { method: 'POST', body: logFd }).catch(() => {});
                    } else {
                        alert("Error sending WhatsApp message: " + result);
                        resetShareBtn();
                    }
                } catch (err) {
                    alert("Network error while sending WhatsApp message.");
                    resetShareBtn();
                }

            } else {
                alert(data.error || "Failed to prepare PDF download link.");
                resetShareBtn();
            }
        })
        .catch(function(err) {
            resetShareBtn();
            alert("Error preparing PDF download link: " + err);
        });
    }).catch(function(err) {
        resetShareBtn();
        alert("Error generating report PDF: " + err);
    });
}
</script>
</body>
</html>