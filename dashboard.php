<?php
$currentHost = $_SERVER['HTTP_HOST'] ?? '';
if (!preg_match('/successworks\.in$/i', $currentHost)) {
    ini_set('session.cookie_domain', '');
}
session_start();
require_once 'db.php';

// Force UTF-8 in the actual HTTP response header — some hosts/servers
// default to a different charset (e.g. ISO-8859-1) at the header level
// even when the HTML <meta charset="UTF-8"> tag is correct, which
// corrupts multi-byte characters like ₹ (shows as "â,¹" garbage).
// The meta tag alone isn't always enough; this header takes priority.
header("Content-Type: text/html; charset=utf-8");

// Prevent any service worker or proxy from caching this page (caches dynamic dashboard data)
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

// Security check
if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Run premium validation gate status check
require_once 'includes/trial_check.php';

if (!isset($_SESSION['company_id'])) {
    header("Location: select_company.php");
    exit();
}
if (!isset($_SESSION['portal_type'])) {
    header("Location: select_portal.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$activePage = 'home';

// ── AUTO-BACKUP: schedule after page is sent so it never blocks the dashboard render ──
$runBackup = function($pdo, $company_id) {
    require_once 'includes/run_auto_backup.php';
    ab_maybe_run_for_logged_in_company($pdo, $company_id);
};

// ── FETCH COMPANY DETAILS FOR TOPBAR (Including Business Type) ──
$companyLogo = null;
$companyName = isset($_SESSION['company_name']) ? $_SESSION['company_name'] : 'Company';
$businessType = '';

$stmtLogo = $pdo->prepare("SELECT logo_path, company_name, business_type FROM companies WHERE id = ?");
$stmtLogo->execute([$company_id]);
$companyData = $stmtLogo->fetch(PDO::FETCH_ASSOC);

if ($companyData) {
    $companyName = $companyData['company_name'];
    $businessType = $companyData['business_type'] ?? '';
    
    if (!empty($companyData['logo_path']) && file_exists($companyData['logo_path'])) {
        $companyLogo = $companyData['logo_path'];
        $_SESSION['company_logo_path'] = $companyLogo;
    } else {
        $_SESSION['company_logo_path'] = null;
    }
}

// ── Detect an unfinished placeholder company (auto-created right
//    after the ₹1 business-type activation, before the user has
//    entered their real company details) so the dashboard can
//    auto-open the Add Company popup and prompt them to fill it in. ──
$needsCompanyDetails = in_array($companyName, ['My Shop', 'My Garage', 'My Hotel'], true);

// 🚀 ── PERFECT PARTY BALANCES (Synced exactly with parties.php) ──
$stmt = $pdo->prepare("
    SELECT p.id, p.party_name, p.opening_balance,
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM sales WHERE party_id = p.id AND company_id = ?),0)
            - COALESCE((SELECT SUM(total_received) FROM payments_in WHERE party_id = p.id AND company_id = ?),0)
            - COALESCE((SELECT SUM(total_amount) FROM credit_notes WHERE party_id = p.id AND company_id = ?),0) AS receivable,
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM purchases WHERE party_id = p.id AND company_id = ?),0)
            - COALESCE((SELECT SUM(total_amount) FROM payments_out WHERE party_id = p.id AND company_id = ?),0)
            - COALESCE((SELECT SUM(total_amount) FROM debit_notes WHERE party_id = p.id AND company_id = ?),0) AS payable
    FROM parties p WHERE p.company_id = ?
");
$stmt->execute([$company_id, $company_id, $company_id, $company_id, $company_id, $company_id, $company_id]);

$totalReceivable = 0;
$totalPayable = 0;
$receivablePartyCount = 0;
$payablePartyCount = 0;

$allDebtors = [];
$allCreditors = [];

// Calculate Individual Nets to avoid mixing cross-party overpayments
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
    $net = (float)$p['opening_balance'] + (float)$p['receivable'] - (float)$p['payable'];
    
    if ($net > 0.005) {
        $totalReceivable += $net;
        $receivablePartyCount++;
        $allDebtors[] = ['party_name' => $p['party_name'], 'due' => $net];
    } elseif ($net < -0.005) {
        $totalPayable += abs($net);
        $payablePartyCount++;
        $allCreditors[] = ['party_name' => $p['party_name'], 'due' => abs($net)];
    }
}

// Sort for Top Debtors & Creditors
usort($allDebtors, function($a, $b) { return $b['due'] <=> $a['due']; });
usort($allCreditors, function($a, $b) { return $b['due'] <=> $a['due']; });

$topDebtors = array_slice($allDebtors, 0, 4);
$topCreditors = array_slice($allCreditors, 0, 4);

// ── OVERDUE PAYMENT ALERT: compute $overdueParties (render happens after <body>) ──
include 'overdue_payment_alert_compute.php';


// ── TOTAL SALE THIS MONTH ──
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) AS total
                        FROM sales WHERE company_id = ?
                        AND MONTH(invoice_date) = MONTH(CURDATE())
                        AND YEAR(invoice_date) = YEAR(CURDATE())");
$stmt->execute([$company_id]);
$totalSaleThisMonth = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// ── TOTAL EXPENSES THIS MONTH ──
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) AS total FROM expenses WHERE company_id = ? 
                        AND MONTH(expense_date) = MONTH(CURDATE()) 
                        AND YEAR(expense_date) = YEAR(CURDATE())");
$stmt->execute([$company_id]);
$totalExpenses = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

$stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM expenses WHERE company_id = ? 
                        AND MONTH(expense_date) = MONTH(CURDATE()) 
                        AND YEAR(expense_date) = YEAR(CURDATE())");
$stmt->execute([$company_id]);
$expenseCount = $stmt->fetch(PDO::FETCH_ASSOC)['cnt'];

// ── TOTAL SALE LAST MONTH ──
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) AS total
                        FROM sales WHERE company_id = ?
                        AND MONTH(invoice_date) = MONTH(CURDATE() - INTERVAL 1 MONTH)
                        AND YEAR(invoice_date) = YEAR(CURDATE() - INTERVAL 1 MONTH)");
$stmt->execute([$company_id]);
$totalSaleLastMonth = (float)$stmt->fetch(PDO::FETCH_ASSOC)['total'];

$saleTrendPct = null;
if ($totalSaleLastMonth > 0) {
    $saleTrendPct = (($totalSaleThisMonth - $totalSaleLastMonth) / $totalSaleLastMonth) * 100;
} elseif ($totalSaleThisMonth > 0) {
    $saleTrendPct = 100;
}

// ── DAILY SALE DATA FOR CHART (current month) ──
$stmt = $pdo->prepare("SELECT DAY(invoice_date) AS d, SUM(total_amount) AS amt
                        FROM sales WHERE company_id = ?
                        AND MONTH(invoice_date) = MONTH(CURDATE())
                        AND YEAR(invoice_date) = YEAR(CURDATE())
                        GROUP BY DAY(invoice_date)");
$stmt->execute([$company_id]);
$chartRaw = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$daysInMonth = (int) date('t');
$chartData = [];
$chartLabels = [];
for ($d = 1; $d <= $daysInMonth; $d++) {
    $chartData[] = isset($chartRaw[$d]) ? (float)$chartRaw[$d] : 0;
    $chartLabels[] = (string)$d;
}
$maxVal = max(max($chartData), 100);

// ── TODAY'S ATTENDANCE SUMMARY ──
$stmt = $pdo->prepare("SELECT COUNT(*) FROM employees WHERE company_id = ? AND status = 'Active'");
$stmt->execute([$company_id]);
$totalActiveEmployees = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT status, COUNT(*) AS cnt FROM attendance
                        WHERE company_id = ? AND attendance_date = CURDATE() GROUP BY status");
$stmt->execute([$company_id]);
$todayCounts = ['Present'=>0,'Absent'=>0,'Half Day'=>0,'Paid Leave'=>0,'Holiday'=>0];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) { $todayCounts[$r['status']] = (int)$r['cnt']; }
$todayMarkedTotal = array_sum($todayCounts);
$todayUnmarked = max(0, $totalActiveEmployees - $todayMarkedTotal);

// ── SALARY DUE THIS MONTH (batched queries) ──
$currentMonth = date('Y-m');
$stmt = $pdo->prepare("SELECT * FROM employees WHERE company_id = ? AND status = 'Active'");
$stmt->execute([$company_id]);
$activeEmpsForSalary = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Batch attendance counts for all employees
$attendanceCounts = [];
if (!empty($activeEmpsForSalary)) {
    $empIds = array_column($activeEmpsForSalary, 'id');
    $inPH = implode(',', array_fill(0, count($empIds), '?'));
    $stmt = $pdo->prepare("SELECT employee_id, status, COUNT(*) AS cnt FROM attendance
                            WHERE employee_id IN ($inPH) AND attendance_date LIKE ? GROUP BY employee_id, status");
    $stmt->execute(array_merge($empIds, [$currentMonth . '-%']));
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        if (!isset($attendanceCounts[$r['employee_id']])) {
            $attendanceCounts[$r['employee_id']] = ['Present'=>0,'Absent'=>0,'Half Day'=>0,'Paid Leave'=>0,'Holiday'=>0];
        }
        $attendanceCounts[$r['employee_id']][$r['status']] = (int)$r['cnt'];
    }
}

// Batch salary payments for all employees
$paidMap = [];
if (!empty($activeEmpsForSalary)) {
    $empIds = array_column($activeEmpsForSalary, 'id');
    $inPH = implode(',', array_fill(0, count($empIds), '?'));
    $stmt = $pdo->prepare("SELECT employee_id, COALESCE(SUM(amount_paid),0) AS total FROM salary_payments WHERE employee_id IN ($inPH) AND salary_month = ? GROUP BY employee_id");
    $stmt->execute(array_merge($empIds, [$currentMonth]));
    $paidMap = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
}

$totalSalaryDue = 0;
foreach ($activeEmpsForSalary as $emp) {
    $c = isset($attendanceCounts[$emp['id']]) ? $attendanceCounts[$emp['id']] : ['Present'=>0,'Absent'=>0,'Half Day'=>0,'Paid Leave'=>0,'Holiday'=>0];
    $paidDayEquiv = $c['Present'] + ($c['Half Day'] * 0.5) + $c['Paid Leave'] + $c['Holiday'];
    if ($emp['salary_type'] === 'Monthly') {
        $divideDays = isset($emp['salary_divide_days']) ? (int)$emp['salary_divide_days'] : 26;
        if ($divideDays <= 0) $divideDays = 26;
        $perDayRate = (float)$emp['monthly_salary'] / $divideDays;
    } else {
        $perDayRate = (float)$emp['daily_wage'];
    }
    $payable = $perDayRate * $paidDayEquiv;
    $paid = isset($paidMap[$emp['id']]) ? (float)$paidMap[$emp['id']] : 0;
    $totalSalaryDue += max(0, $payable - $paid);
}

// ── TOTAL PURCHASE THIS MONTH ──
$stmt = $pdo->prepare("SELECT COALESCE(SUM(total_amount),0) AS total
                        FROM purchases WHERE company_id = ?
                        AND MONTH(bill_date) = MONTH(CURDATE())
                        AND YEAR(bill_date) = YEAR(CURDATE())");
$stmt->execute([$company_id]);
$totalPurchaseThisMonth = $stmt->fetch(PDO::FETCH_ASSOC)['total'];

// ── CASH & BANK BALANCE ──
$stmt = $pdo->prepare("SELECT type_name, opening_balance FROM payment_types WHERE company_id = ?");
$stmt->execute([$company_id]);
$paymentTypeRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$accountBalances = ['cash' => 0.0]; // keyed by lowercased account name
foreach ($paymentTypeRows as $b) {
    $accountBalances[strtolower($b['type_name'])] = (float)$b['opening_balance'];
}

function addGroupedSums(PDO $pdo, array &$accountBalances, string $sql, array $params, int $sign): void {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $key = strtolower($row['payment_type'] ?? '');
        if (!isset($accountBalances[$key])) $accountBalances[$key] = 0.0;
        $accountBalances[$key] += $sign * (float)$row['total'];
    }
}

addGroupedSums($pdo, $accountBalances,
    "SELECT payment_type, COALESCE(SUM(paid_amount),0) AS total FROM sales WHERE company_id=? GROUP BY payment_type",
    [$company_id], 1);
addGroupedSums($pdo, $accountBalances,
    "SELECT pis.payment_type, COALESCE(SUM(pis.amount),0) AS total FROM payment_in_splits pis
     JOIN payments_in pi ON pi.id = pis.payment_in_id WHERE pi.company_id=? GROUP BY pis.payment_type",
    [$company_id], 1);
addGroupedSums($pdo, $accountBalances,
    "SELECT payment_type, COALESCE(SUM(paid_amount),0) AS total FROM purchases WHERE company_id=? GROUP BY payment_type",
    [$company_id], -1);
addGroupedSums($pdo, $accountBalances,
    "SELECT payment_type, COALESCE(SUM(total_amount),0) AS total FROM payments_out WHERE company_id=? GROUP BY payment_type",
    [$company_id], -1);
addGroupedSums($pdo, $accountBalances,
    "SELECT payment_type, COALESCE(SUM(total_amount),0) AS total FROM expenses WHERE company_id=? GROUP BY payment_type",
    [$company_id], -1);
addGroupedSums($pdo, $accountBalances,
    "SELECT payment_type, COALESCE(SUM(amount_paid),0) AS total FROM salary_payments WHERE company_id=? GROUP BY payment_type",
    [$company_id], -1);

$totalCashBank = array_sum($accountBalances);

// ── LOW STOCK ALERT (single query) ──
$stmt = $pdo->prepare("
    SELECT i.id, i.item_name, i.opening_qty, i.min_stock, i.unit,
        COALESCE((SELECT SUM(qty) FROM purchase_items WHERE item_id = i.id), 0) AS purchased,
        COALESCE((SELECT SUM(qty) FROM sale_items WHERE item_id = i.id), 0) AS sold,
        COALESCE((SELECT SUM(qty) FROM credit_note_items WHERE item_id = i.id), 0) AS credit_in,
        COALESCE((SELECT SUM(qty) FROM debit_note_items WHERE item_id = i.id), 0) AS debit_out,
        COALESCE((SELECT SUM(qty) FROM delivery_challan_items WHERE item_id = i.id), 0) AS challan_out
    FROM items i
    WHERE i.company_id = ? AND i.item_type = 'product' AND i.min_stock > 0
    HAVING (i.opening_qty + purchased - sold + credit_in - debit_out - challan_out) <= i.min_stock
");
$stmt->execute([$company_id]);
$lowStockItems = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $it) {
    $lowStockItems[] = ['name' => $it['item_name'], 'current' => (float)$it['opening_qty'] + (float)$it['purchased'] - (float)$it['sold'] + (float)$it['credit_in'] - (float)$it['debit_out'] - (float)$it['challan_out'], 'min' => $it['min_stock'], 'unit' => $it['unit']];
}

// ── RECENT ACTIVITY FEED ──
$recentActivity = [];
$actSpecs = [
    ['table'=>'sales','date_col'=>'invoice_date','ref_col'=>'invoice_number','amt_col'=>'total_amount','label'=>'Sale','type'=>'sale','url'=>'sale_invoice_new.php?id='],
    ['table'=>'purchases','date_col'=>'bill_date','ref_col'=>'bill_number','amt_col'=>'total_amount','label'=>'Purchase','type'=>'purchase','url'=>'purchase_new.php?id='],
    ['table'=>'payments_in','date_col'=>'payment_date','ref_col'=>'receipt_no','amt_col'=>'total_received','label'=>'Payment-In','type'=>'payment_in','url'=>'payments_in_list.php'],
    ['table'=>'payments_out','date_col'=>'payment_date','ref_col'=>'receipt_no','amt_col'=>'total_amount','label'=>'Payment-Out','type'=>'payment_out','url'=>'payment_out_new.php?id='],
    ['table'=>'expenses','date_col'=>'expense_date','ref_col'=>'expense_no','amt_col'=>'total_amount','label'=>'Expense','type'=>'expense','url'=>'expense_new.php?id='],
];
foreach ($actSpecs as $spec) {
    $stmt = $pdo->prepare("SELECT x.id, x.{$spec['date_col']} AS dt, x.{$spec['ref_col']} AS ref_no, x.{$spec['amt_col']} AS amt, p.party_name, x.created_at
                            FROM {$spec['table']} x LEFT JOIN parties p ON p.id = x.party_id
                            WHERE x.company_id = ? ORDER BY x.created_at DESC LIMIT 8");
    $stmt->execute([$company_id]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $recentActivity[] = [
            'date' => $r['dt'], 'created_at' => $r['created_at'], 'ref_no' => $r['ref_no'],
            'party_name' => $r['party_name'], 'amt' => (float)$r['amt'],
            'label' => $spec['label'], 'type' => $spec['type'],
            'url' => $spec['url'] . $r['id'],
        ];
    }
}
usort($recentActivity, function($a, $b) { return strcmp($b['created_at'], $a['created_at']); });
$recentActivity = array_slice($recentActivity, 0, 8);

function dactIcon($type) {
    switch ($type) {
        case 'sale':
            return ['bg' => '#eaf1ff', 'fg' => '#2563eb', 'svg' => '<path d="M9 2 6 6H3a1 1 0 0 0-1 1v13a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V7a1 1 0 0 0-1-1h-3l-3-4Z"/><path d="M3 6h18"/>'];
        case 'purchase':
            return ['bg' => '#f2ecfe', 'fg' => '#7c3aed', 'svg' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/>'];
        case 'payment_in':
            return ['bg' => '#e7f9ef', 'fg' => '#16a34a', 'svg' => '<path d="M12 5v14M5 12l7 7 7-7"/>'];
        case 'payment_out':
            return ['bg' => '#fdecec', 'fg' => '#dc2626', 'svg' => '<path d="M12 19V5M5 12l7-7 7 7"/>'];
        case 'expense':
            return ['bg' => '#fef3e2', 'fg' => '#d97706', 'svg' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>'];
        default:
            return ['bg' => '#f1f5f9', 'fg' => '#64748b', 'svg' => '<circle cx="12" cy="12" r="9"/>'];
    }
}
function actTypeLabel($type) {
    switch($type) {
        case 'sale': return 'Sale';
        case 'purchase': return 'Purchase';
        case 'payment_in': return 'Payment In';
        case 'payment_out': return 'Payment Out';
        case 'expense': return 'Expense';
        default: return 'Transaction';
    }
}
function actAmountClass($type) {
    if (in_array($type, ['sale','payment_in'])) return 'in';
    if (in_array($type, ['purchase','payment_out','expense'])) return 'out';
    return 'net';
}

// Greeting based on Indian Standard Time (IST = Asia/Kolkata)
$istNow  = new DateTime('now', new DateTimeZone('Asia/Kolkata'));
$istHour = (int) $istNow->format('H');
if      ($istHour < 12) $greeting = 'Good Morning';
elseif  ($istHour < 16) $greeting = 'Good Afternoon';
else                    $greeting = 'Good Evening';

// Max values for progress bars
$maxDebt = empty($topDebtors) ? 0 : (float)$topDebtors[0]['due'];
$maxCred = empty($topCreditors) ? 0 : (float)$topCreditors[0]['due'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="description" content="SuccessWorks Business Manager Dashboard">
    <title>Dashboard &mdash; <?php echo htmlspecialchars($companyName); ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;0,900&display=swap" rel="stylesheet">
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    <link rel="dns-prefetch" href="https://cdnjs.cloudflare.com" crossorigin>

    <link href="theme.css?v=<?php echo file_exists('theme.css') ? filemtime('theme.css') : time(); ?>" rel="stylesheet">
    <link href="app-layout.css?v=<?php echo file_exists('app-layout.css') ? filemtime('app-layout.css') : time(); ?>" rel="stylesheet">

    <!-- 🚀 SAFE, NON-RELOADING PWA SCRIPT 🚀 -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#001a40">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <script>
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', function() {
            navigator.serviceWorker.register('\service-worker.js').catch(function(){});
        });
    }
    (function () {
        var deferredPrompt = null;
        function isStandalone() {
            return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        }

        window.addEventListener('beforeinstallprompt', function (e) {
            e.preventDefault();
            deferredPrompt = e;
            if (isStandalone()) return;
            var btn = document.getElementById('installAppBtn');
            // Show the button when app is not installed
            if (btn) btn.style.display = 'inline-flex';
        });

        window.addEventListener('appinstalled', function () {
            var btn = document.getElementById('installAppBtn');
            // Hide the button permanently once installed
            if (btn) btn.style.display = 'none';
            deferredPrompt = null;
        });

        document.addEventListener('DOMContentLoaded', function () {
            var btn = document.getElementById('installAppBtn');
            if (!btn) return;
            if (isStandalone()) btn.style.display = 'none';

            btn.addEventListener('click', function () {
                if (deferredPrompt) {
                    deferredPrompt.prompt();
                    deferredPrompt.userChoice.then(function (choice) {
                        if (choice.outcome === 'accepted') btn.style.display = 'none';
                        deferredPrompt = null;
                    });
                } else {
                    var backdrop = document.getElementById('installHelpBackdrop');
                    if (backdrop) backdrop.classList.add('open');
                }
            });
        });
    })();
    </script>

    <!-- Chart.js Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js" defer></script>

    <style>
        :root {
            --db-primary: #2563eb;
            --db-primary-light: #eef4ff;
            --db-surface: #ffffff;
            --db-border: rgba(226, 232, 240, 0.8);
            --db-shadow-sm: 0 2px 8px rgba(15, 23, 42, 0.04);
            --db-shadow-md: 0 8px 24px rgba(15, 23, 42, 0.08);
            --db-shadow-lg: 0 18px 44px rgba(15, 23, 42, 0.14);
            --db-radius: 18px;
        }

        /* Global font */
        * { font-family: 'Plus Jakarta Sans', sans-serif !important; }

        /* 🚀 REFACTORED HEADER & BUSINESS TYPE CSS */
        .db-header {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            flex: 1;
            gap: 16px;
            flex-wrap: wrap;
        }
        .db-brand {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
        }
        .db-logo {
            width: 52px;
            height: 52px;
            border-radius: 16px;
            background: linear-gradient(135deg, #eef4ff 0%, #ffffff 100%);
            border: 1px solid rgba(63, 127, 224, 0.18);
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
            box-shadow: 0 6px 18px rgba(63, 127, 224, 0.18), inset 0 1px 0 rgba(255,255,255,0.8);
        }
        .db-logo img { width: 100%; height: 100%; object-fit: contain; padding: 5px; }
        .db-logo .fallback {
            font-size: 22px;
            font-weight: 900;
            color: #2563eb;
            text-shadow: 0 2px 4px rgba(37,99,235,0.2);
        }

        .db-title-group { 
            min-width: 0; 
            display: flex; 
            flex-direction: column; 
            justify-content: center;
        }
        .db-greeting {
            font-size: 11px;
            color: #64748b;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }
        .db-company-row {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 4px;
        }
        .db-company {
            font-size: 20px;
            font-weight: 900;
            color: #0f172a;
            line-height: 1.2;
            letter-spacing: -0.5px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: color 0.15s;
        }
        .db-company:hover { color: #2563eb; }
        
        .db-business-type {
            font-size: 11px;
            font-weight: 800;
            color: #94a3b8;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 2px;
        }

        /* 🚀 Animated trial countdown banner in dashboard header */
        @keyframes dbTrialPulse {
            0%, 100% { box-shadow: 0 0 0 0 rgba(37, 99, 235, 0.35); }
            50% { box-shadow: 0 0 0 6px rgba(37, 99, 235, 0); }
        }
        @keyframes dbTrialPulseUrgent {
            0%, 100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.4); }
            50% { box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); }
        }
        @keyframes dbTrialDotBlink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.35; }
        }
        .db-trial-header-banner {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-top: 6px;
            padding: 6px 12px;
            border-radius: 20px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            width: fit-content;
            animation: dbTrialPulse 2.4s ease-in-out infinite;
            transition: transform 0.15s, background 0.15s;
        }
        .db-trial-header-banner:hover {
            background: #dbeafe;
            transform: translateY(-1px);
        }
        .db-trial-header-banner.urgent {
            background: #fef2f2;
            border-color: #fecaca;
            color: #dc2626;
            animation: dbTrialPulseUrgent 1.6s ease-in-out infinite;
        }
        .db-trial-header-banner.urgent:hover {
            background: #fee2e2;
        }
        .db-trial-header-pulse-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: currentColor;
            flex-shrink: 0;
            animation: dbTrialDotBlink 1.4s ease-in-out infinite;
        }
        .db-trial-header-text {
            transition: opacity 0.4s ease-in-out;
        }
        @media (max-width: 640px) {
            .db-trial-header-banner { font-size: 11px; padding: 5px 10px; }
        }
        
        .db-portal-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 3px 10px;
            border-radius: 100px;
            border: 1px solid transparent;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        }
        .db-portal-badge.company { background: linear-gradient(135deg, #eaf1ff, #f6faff); color: #2563eb; border-color: rgba(37,99,235,0.15); }
        .db-portal-badge.shop { background: linear-gradient(135deg, #fdecec, #fff6f6); color: #dc2626; border-color: rgba(220,38,38,0.12); }
        .db-portal-badge svg { width: 11px; height: 11px; }

        /* 🚀 Refer & Earn header link — its own line below the company
           name (see markup below), not inline with the Company Portal
           badge anymore. Playful wiggle motion (scale + tilt) rather
           than the earlier color-cycling glow, dark background with
           gold text for higher contrast against the white header. */
        @keyframes referWiggle {
            0%, 100% { transform: scale(1) rotate(0deg); }
            25%      { transform: scale(1.05) rotate(-2deg); }
            75%      { transform: scale(1.05) rotate(2deg); }
        }
        .db-refer-header {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 6px 14px;
            border-radius: 100px;
            border: 1px solid rgba(251,191,36,0.4);
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
            background: linear-gradient(135deg, #0f172a, #1e293b);
            color: #fbbf24;
            text-decoration: none;
            width: fit-content;
            margin-top: 6px;
            animation: referWiggle 1.4s ease-in-out infinite;
        }
        .db-refer-header svg { width: 14px; height: 14px; flex-shrink: 0; }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            padding: 16px 28px 20px;
        }
        .topbar-title { flex: 1; min-width: 0; }

        /* ── ACTION PANEL ── */
        .db-action-panel {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 10px;
            min-width: 0;
            max-width: 100%;
        }

        /* 🚀 ANIMATED INSTALL APP BUTTON (SLOW, SMOOTH, EYE-FRIENDLY GLIDE) 🚀 */
        #installAppBtn {
            display: none; /* Hidden until JS shows it */
            align-items: center;
            justify-content: center;
            gap: 7px;
            background: #fff;
            color: #1d4ed8;
            border: 1.5px solid #bfdbfe;
            padding: 8px 16px;
            height: 36px;
            border-radius: 100px;
            font-size: 12.5px;
            font-weight: 700;
            cursor: pointer;
            width: auto;
            white-space: nowrap;
            box-sizing: border-box;
            line-height: 1;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
            margin-bottom: 5px;
            position: relative;
            z-index: 100;
            
            /* The sliding loop animation - very slow and smooth (14 seconds) */
            animation: slideToCompany 14s infinite cubic-bezier(0.4, 0, 0.2, 1) !important;
        }
        
        /* Pause the animation instantly if the user hovers over it to click! */
        #installAppBtn:hover {
            background: #eff6ff;
            border-color: #93c5fd;
            box-shadow: 0 4px 10px rgba(37,99,235,0.15);
            animation-play-state: paused !important; 
        }
        
        #installAppBtn svg { flex-shrink: 0; }

        /* 🚀 THE FIX: SLOW, GENTLE GLIDE THAT DOESN'T HURT THE EYES 🚀 */
        @keyframes slideToCompany {
            0%   { transform: translateX(0); opacity: 1; z-index: 100; }
            45%  { transform: translateX(0); opacity: 1; z-index: 100; } /* Rests perfectly still for over 6 seconds so user can click */
            /* Starts fading out immediately as it begins moving, and finishes
               fading out well BEFORE it travels far enough to reach the
               company name's position — previously it stayed fully opaque
               the whole way and visually landed on top of the company name
               text. z-index also drops below the header the moment it
               starts moving, as a second safety net against ever overlapping
               the text even if the fade timing is tight on a very small
               screen. */
            60%  { transform: translateX(-15vw); opacity: 0.5; z-index: 1; }
            72%  { transform: translateX(-28vw); opacity: 0; z-index: 1; } /* Fully invisible well short of the company name */
            74%  { transform: translateX(0); opacity: 0; z-index: 1; } /* Resets while invisible */
            76%  { transform: translateX(0); opacity: 0; z-index: 100; } /* z-index restored before it becomes visible again */
            100% { transform: translateX(0); opacity: 1; z-index: 100; } /* Soft, gradual fade back in on the right */
        }

        @media (max-width: 768px) {
            @keyframes slideToCompany {
                0%   { transform: translateX(0); opacity: 1; z-index: 100; }
                45%  { transform: translateX(0); opacity: 1; z-index: 100; }
                60%  { transform: translateX(-10vw); opacity: 0.5; z-index: 1; }
                72%  { transform: translateX(-20vw); opacity: 0; z-index: 1; } /* Shorter slide on mobile, still fades before reaching text */
                74%  { transform: translateX(0); opacity: 0; z-index: 1; }
                76%  { transform: translateX(0); opacity: 0; z-index: 100; }
                100% { transform: translateX(0); opacity: 1; z-index: 100; }
            }
        }

        /* ── Manual-install helper popover ── */
        .install-help-backdrop {
            display: none;
            position: fixed; inset: 0;
            background: rgba(15,23,42,0.45);
            z-index: 9998;
            align-items: center;
            justify-content: center;
        }
        .install-help-backdrop.open { display: flex; }
        .install-help-card {
            background: #fff;
            border-radius: 16px;
            max-width: 380px;
            width: 92%;
            padding: 24px;
            box-shadow: 0 20px 50px rgba(0,0,0,0.25);
            text-align: left;
        }
        .install-help-card h3 {
            margin: 0 0 6px;
            font-size: 16px;
            font-weight: 800;
            color: #0f172a;
            display: flex; align-items: center; gap: 8px;
        }
        .install-help-card p.sub {
            margin: 0 0 18px;
            font-size: 12.5px;
            color: #64748b;
        }
        .install-help-step {
            display: flex;
            gap: 12px;
            align-items: flex-start;
            margin-bottom: 14px;
        }
        .install-help-step .num {
            flex-shrink: 0;
            width: 24px; height: 24px;
            border-radius: 50%;
            background: #eff6ff;
            color: #1d4ed8;
            font-size: 12px;
            font-weight: 800;
            display: flex; align-items: center; justify-content: center;
        }
        .install-help-step .txt { font-size: 13px; color: #334155; line-height: 1.5; }
        .install-help-close {
            margin-top: 8px;
            width: 100%;
            padding: 10px;
            border: none;
            border-radius: 10px;
            background: #2563eb;
            color: #fff;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
        }
        .install-help-close:hover { background: #1d4ed8; }

        /* ── INLINE CSS FIX FOR THE TOP ACTION BAR ── */
        .db-top-actions-bar {
            display: flex !important;
            flex-direction: row !important;
            align-items: center !important;
            flex-wrap: nowrap !important;
            gap: 10px !important;
            width: 100% !important;
            min-width: 0 !important;
            margin-top: 10px;
        }
        .db-top-actions-bar .btn {
            flex: 1 1 0 !important;
            min-width: 0 !important;
            width: auto !important;
            padding: 10px 8px !important;
            font-size: 13.5px !important;
            border-radius: 12px !important;
            justify-content: center !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            display: inline-flex !important;
            align-items: center !important;
            border: none !important;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            transition: transform 0.2s ease, box-shadow 0.2s ease, filter 0.2s ease;
            text-decoration: none !important;
        }
        .db-top-actions-bar .btn-red { background: #ef4444 !important; color: #fff !important; }
        .db-top-actions-bar .btn-blue { background: #2563eb !important; color: #fff !important; }
        .db-top-actions-bar .btn:hover { transform: translateY(-2px); box-shadow: 0 6px 16px rgba(0,0,0,0.12); filter: brightness(1.05); }

        /* 🚀 Visible keyboard-shortcut label under Add Sale / Add Purchase.
           A wrapper (not the .btn itself) holds the button + the label
           stacked vertically, so the existing flex:1 1 0 row layout for
           the buttons is completely unaffected. */
        .db-top-actions-bar .btn-with-shortcut {
            flex: 1 1 0 !important;
            min-width: 0 !important;
            display: flex !important;
            flex-direction: column !important;
            align-items: stretch !important;
            gap: 4px !important;
        }
        .db-top-actions-bar .btn-with-shortcut .btn {
            flex: 1 1 auto !important;
        }
        .db-shortcut-label {
            display: block;
            text-align: center;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.03em;
            color: var(--muted, #64748b);
            line-height: 1.2;
            user-select: none;
        }

        .db-top-actions-bar .qa-print-row {
            display: flex !important;
            flex-direction: row !important;
            align-items: center !important;
            gap: 10px !important;
            flex-shrink: 1 !important;
            min-width: 0 !important;
        }
        
        .db-top-actions-bar .qa-wrap,
        .db-top-actions-bar .print-icon-btn {
            width: 44px !important;
            height: 44px !important;
            flex-shrink: 0 !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            padding: 0 !important;
            text-decoration: none !important;
        }
        
        .db-top-actions-bar .qa-fab {
            width: 100% !important;
            height: 100% !important;
            font-size: 26px !important;
            border-radius: 50% !important;
            margin: 0 !important;
            border: none !important;
            background: #eef4ff !important;
            color: #2563eb !important;
            cursor: pointer !important;
            box-shadow: 0 2px 6px rgba(63, 127, 224, 0.25) !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
        }
        .db-top-actions-bar .qa-fab:active { transform: scale(0.95); }

        .db-top-actions-bar .print-icon-btn {
            border-radius: 12px !important;
            background: #fff !important;
            border: 1px solid #cbd5e1 !important;
            color: #475569 !important;
            box-shadow: 0 2px 6px rgba(0,0,0,0.05) !important;
        }
        .db-top-actions-bar .print-icon-btn i { font-size: 20px !important; margin: 0 !important; }

        @media (max-width: 640px) {
            .db-top-actions-bar { gap: 6px !important; }
            .db-top-actions-bar .btn { font-size: 12px !important; padding: 10px 4px !important; gap: 4px !important; border-radius: 8px !important;}
            .db-top-actions-bar .btn i { font-size: 14px !important; margin: 0 !important; }
            .db-top-actions-bar .qa-print-row { gap: 6px !important; }
            .db-top-actions-bar .qa-wrap, .db-top-actions-bar .print-icon-btn { width: 40px !important; height: 40px !important; }
            .db-top-actions-bar .qa-fab { font-size: 24px !important; }
            .db-shortcut-label { font-size: 9.5px !important; }
            
            .db-title-group { align-items: center; text-align: center; margin-top: 4px; }
            .db-company-row { justify-content: center; margin-bottom: 2px; gap: 6px; }
            .db-business-type { text-align: center; margin-top: 0px; }
            .db-company { font-size: 18px; }

            /* Refer & Earn now sits on its own line below the company
               name/portal badge (see markup) — .db-title-group is a
               flex column with align-items: center on mobile (set just
               above), which already centers this as a flex child, so
               no extra margin-auto centering is needed here. Just
               shrink it slightly to match the rest of the header's
               mobile scale. */
            .db-refer-header {
                font-size: 12px;
                padding: 5px 12px;
            }

            /* Search (added later) makes the row too wide for the
               original nowrap layout — let the whole action bar wrap so
               Add Sale / Add Purchase get their own full line instead of
               being squeezed down to slivers. */
            .db-top-actions-bar {
                flex-wrap: wrap !important;
            }
            .db-top-actions-bar .btn-with-shortcut {
                flex: 1 1 40% !important;
                min-width: 120px !important;
            }
            .db-top-actions-bar .qa-print-row {
                flex: 1 1 100% !important;
                width: 100% !important;
            }
        }

        /* ── DESKTOP ONLY (min-width: 769px) ── */
        @media screen and (min-width: 769px) {
            .db-title-group { align-items: flex-start; text-align: left; }
            .db-company {
                white-space: normal !important;
                overflow: visible !important;
                text-overflow: unset !important;
            }

            .topbar {
                flex-wrap: nowrap !important;
                align-items: flex-start !important;
                padding-top: 20px !important;
                padding-bottom: 20px !important;
            }
            .topbar-title {
                flex: 1 1 auto !important;
                min-width: 0 !important;
            }

            .db-action-panel {
                width: auto !important;
                max-width: 100% !important;
                flex: 1 1 auto !important;
                min-width: 0 !important;
                flex-direction: column !important;
                align-items: flex-end !important;
                gap: 6px !important;
            }

            .db-top-actions-bar {
                width: auto !important;
                max-width: 100% !important;
                min-width: 0 !important;
                margin-top: 0 !important;
                gap: 10px !important;
            }

            .db-top-actions-bar .btn {
                flex: 0 1 auto !important;
                min-width: 0 !important;
                padding: 9px 22px !important;
                font-size: 13.5px !important;
                border-radius: 10px !important;
                white-space: nowrap !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
            }

            .db-top-actions-bar .qa-wrap,
            .db-top-actions-bar .print-icon-btn { width: 38px !important; height: 38px !important; }
            .db-top-actions-bar .qa-fab { font-size: 20px !important; }
            .db-top-actions-bar .print-icon-btn i { font-size: 17px !important; }
            .db-top-actions-bar .qa-print-row { gap: 8px !important; }
        }

        /* ── LAPTOP RANGE (769px–1279px) ──
           The desktop rule above forces flex-wrap: nowrap on the whole
           actions bar (Add Sale, Add Purchase, search, print icon all in
           one row) with no room to spare below ~1280px — on common laptop
           resolutions (1366×768, 1280×800, etc.) this pushed the search
           box past its own min-width and cut it off. Allowing a wrap here
           lets the search box drop to its own line instead of being
           squeezed or clipped, while leaving true desktop/wide-monitor
           layouts (1280px+) exactly as they were. */
        @media screen and (min-width: 769px) and (max-width: 1279px) {
            .db-top-actions-bar {
                flex-wrap: wrap !important;
                row-gap: 8px !important;
            }
            .db-global-search {
                flex: 1 1 100% !important;
                width: 100% !important;
                order: 3;
            }
        }

        .qa-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15,23,42,0.45);
            z-index: 2147483000;
        }
        .qa-backdrop.open { display: block; }

        /* Quick-Add '+' dropdown menu. Lives as a direct child of <body>
           now (see markup near </body>) rather than nested inside the
           small .qa-wrap button — its left/top/width are set directly by
           positionQuickAddMenu() in JS every time it opens, computed from
           the button's real on-screen position, so this base rule only
           needs to set what JS doesn't. */
        .qa-menu {
            display: none;
            position: fixed;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 12px;
            box-shadow: 0 12px 32px rgba(0,0,0,0.18);
            z-index: 2147483001;
            overflow: hidden;
        }
        .qa-menu.open { display: block !important; }
        .qa-cols { display: flex; gap: 0; padding: 20px 24px; }
        .qa-col { flex: 1; min-width: 0; padding: 0 12px; border-right: 1px solid #f0f0f0; }
        .qa-col:last-child { border-right: none; }
        .qa-col-hdr { font-size: 11px; font-weight: 800; color: var(--muted); letter-spacing: 0.5px; margin-bottom: 10px; }
        .qa-item { display: flex; align-items: center; justify-content: space-between; gap: 8px; padding: 8px 6px; font-size: 13.5px; color: var(--text); text-decoration: none; border-radius: 6px; }
        .qa-item:hover { background: #f4f7fe; color: var(--blue); }
        .qa-item small { color: var(--muted); font-size: 10.5px; margin-right: auto; padding-left: 6px; }
        .qa-key { font-size: 10.5px; color: var(--muted); flex-shrink: 0; white-space: nowrap; }
        .qa-footer { background: #0b1121; padding: 12px 24px; font-size: 12.5px; color: #94a3b8; border-top: 2px solid #1e3460; display: flex; align-items: center; gap: 6px; font-weight: 600; letter-spacing: 0.2px; }
        .qa-footer b { background: #2563eb; border: none; border-radius: 5px; padding: 2px 9px; color: #ffffff; font-weight: 700; font-size: 12px; }

        @media screen and (max-width: 640px) {
            .qa-menu {
                position: fixed !important;
                top: 50% !important;
                left: 50% !important;
                right: auto !important;
                transform: translate(-50%, -50%) !important;
                min-width: 0 !important;
                width: calc(100vw - 32px) !important;
                max-width: 420px !important;
                max-height: 80vh !important;
                overflow-y: auto !important;
            }
            .qa-cols { flex-direction: column !important; padding: 16px !important; gap: 16px !important; }
            .qa-col { border-right: none !important; padding: 0 !important; }
            .qa-col:not(:last-child) { border-bottom: 1px solid #f0f0f0; padding-bottom: 12px; }
        }

        @media screen and (max-width: 768px) {
            .db-panels { gap: 12px !important; grid-template-columns: 1fr !important; width: 100% !important; align-items: start !important; }
            .db-panel-stack { gap: 12px !important; height: auto !important; }
            .db-panel-stack > .db-panel:last-child { flex: none !important; display: block !important; }
            .db-panel-stack > .db-panel:last-child .db-panel-empty { display: block !important; }
            .db-panel { width: 100% !important; }
            .db-panel-hd { padding: 14px 16px !important; font-size: 13px !important; flex-shrink: 0; }
            .db-panel-empty { padding: 20px 16px !important; font-size: 12.5px !important; }
            .db-list-row { padding: 10px 16px !important; }
        }

        /* KPI Cards */
        .db-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 22px;
        }
        .db-card {
            background: var(--db-surface);
            border-radius: var(--db-radius);
            padding: 20px 18px;
            position: relative;
            overflow: hidden;
            text-decoration: none;
            color: inherit;
            display: block;
            border: 1px solid var(--db-border);
            box-shadow: var(--db-shadow-sm);
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.3s ease;
            isolation: isolate;
        }
        .db-card:hover {
            transform: translateY(-5px) scale(1.01);
            box-shadow: var(--db-shadow-lg);
            z-index: 2;
        }
        .db-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--accent), var(--accent-light));
            opacity: 0.9;
        }
        .db-card::after {
            content: "";
            position: absolute;
            top: -60px;
            right: -60px;
            width: 140px;
            height: 140px;
            border-radius: 50%;
            background: radial-gradient(circle, var(--glow) 0%, transparent 70%);
            opacity: 0.22;
            transition: transform 0.5s ease;
            z-index: -1;
        }
        .db-card:hover::after { transform: scale(1.2); }
        .db-card .shimmer {
            position: absolute;
            top: 0;
            left: -100%;
            width: 50%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.5), transparent);
            transform: skewX(-20deg);
            transition: left 0.6s ease;
            pointer-events: none;
            z-index: 1;
        }
        .db-card:hover .shimmer { left: 150%; }
        .db-card.green { --accent: #16a34a; --accent-light: #4ade80; --glow: rgba(22, 163, 74, 0.35); }
        .db-card.red { --accent: #dc2626; --accent-light: #f87171; --glow: rgba(220, 38, 38, 0.35); }
        .db-card.blue { --accent: #2563eb; --accent-light: #60a5fa; --glow: rgba(63, 127, 224, 0.35); }
        .db-card.amber { --accent: #d97706; --accent-light: #fbbf24; --glow: rgba(217, 119, 6, 0.35); }
        .db-card.violet { --accent: #7c3aed; --accent-light: #a78bfa; --glow: rgba(124, 58, 237, 0.35); }
        .db-card.cyan { --accent: #0891b2; --accent-light: #22d3ee; --glow: rgba(8, 145, 178, 0.35); }
        .db-card.rose { --accent: #e11d48; --accent-light: #fb7185; --glow: rgba(225, 29, 72, 0.35); }
        .db-card.orange { --accent: #f97316; --accent-light: #fdba74; --glow: rgba(249, 115, 22, 0.35); }

        .db-card-hd {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 14px;
            position: relative;
            z-index: 2;
        }
        .db-card-lbl {
            font-size: 11px;
            font-weight: 800;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }
        .db-card-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background: linear-gradient(135deg, var(--bg-soft), #ffffff);
            color: var(--fg, #64748b);
            box-shadow: 0 4px 10px rgba(0,0,0,0.05), inset 0 1px 0 rgba(255,255,255,0.8);
            transition: transform 0.3s ease;
        }
        .db-card:hover .db-card-icon { transform: scale(1.1) rotate(-4deg); }
        .db-card-icon svg { width: 20px; height: 20px; }
        .db-card.green .db-card-icon { --bg-soft: #ecfdf4; --fg: #16a34a; }
        .db-card.red .db-card-icon { --bg-soft: #fef2f2; --fg: #dc2626; }
        .db-card.blue .db-card-icon { --bg-soft: #eef4ff; --fg: #2563eb; }
        .db-card.amber .db-card-icon { --bg-soft: #fff8ec; --fg: #d97706; }
        .db-card.violet .db-card-icon { --bg-soft: #f6f2fe; --fg: #7c3aed; }
        .db-card.cyan .db-card-icon { --bg-soft: #ecfdff; --fg: #0891b2; }
        .db-card.rose .db-card-icon { --bg-soft: #fff1f3; --fg: #e11d48; }
        .db-card.orange .db-card-icon { --bg-soft: #fff7ed; --fg: #f97316; }

        .db-card-val {
            font-size: 24px;
            font-weight: 900;
            color: #0f172a;
            letter-spacing: -0.6px;
            line-height: 1.2;
            position: relative;
            z-index: 2;
        }
        .db-card-val .unit {
            font-size: 14px;
            font-weight: 600;
            color: #64748b;
        }
        .db-card-sub {
            font-size: 11.5px;
            color: #64748b;
            font-weight: 600;
            margin-top: 6px;
            line-height: 1.4;
            position: relative;
            z-index: 2;
        }
        .db-card-trend {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            font-size: 11px;
            font-weight: 700;
            margin-top: 6px;
            padding: 3px 8px;
            border-radius: 100px;
            background: #f1f5f9;
            color: #475569;
        }
        .db-card-trend.up { background: #dcfce7; color: #16a34a; }
        .db-card-trend.down { background: #fee2e2; color: #dc2626; }

        /* Chart Section */
        .db-chart-card {
            background: var(--db-surface);
            border-radius: var(--db-radius);
            overflow: hidden;
            border: 1px solid var(--db-border);
            box-shadow: var(--db-shadow-md);
            margin-bottom: 22px;
            position: relative;
        }
        .db-chart-head {
            background: linear-gradient(135deg, #0b1121 0%, #162040 50%, #0b1121 100%);
            padding: 26px 28px 60px;
            position: relative;
            overflow: hidden;
        }
        .db-chart-head::before {
            content: "";
            position: absolute;
            top: -80px;
            right: -60px;
            width: 280px;
            height: 280px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(37,99,235,0.35) 0%, rgba(37,99,235,0) 70%);
            animation: float 8s ease-in-out infinite;
        }
        .db-chart-head::after {
            content: "";
            position: absolute;
            bottom: -100px;
            left: 15%;
            width: 320px;
            height: 220px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(37,99,235,0.18) 0%, rgba(37,99,235,0) 70%);
            animation: float 10s ease-in-out infinite reverse;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0) scale(1); }
            50% { transform: translateY(-15px) scale(1.05); }
        }
        .db-chart-hd {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 14px;
            position: relative;
            z-index: 1;
        }
        .db-chart-title {
            font-size: 11px;
            font-weight: 800;
            color: #93c5fd;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 6px;
        }
        .db-chart-val {
            font-size: 32px;
            font-weight: 900;
            color: #fff;
            letter-spacing: -0.8px;
            text-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }
        .db-chart-trend {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 12px;
            font-weight: 800;
            padding: 7px 14px;
            border-radius: 100px;
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255,255,255,0.1);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .db-chart-trend.up { background: rgba(34, 197, 94, 0.22); color: #4ade80; }
        .db-chart-trend.down { background: rgba(239, 68, 68, 0.22); color: #f87171; }
        .db-chart-trend svg { width: 14px; height: 14px; }
        .db-chart-body {
            position: relative;
            height: 280px;
            margin: -48px 18px 0;
            background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            border-radius: 16px 16px 0 0;
            padding: 18px 14px 0;
            box-shadow: 0 -12px 32px rgba(15, 23, 42, 0.1);
            overflow: hidden;
        }
        .db-chart-body::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, rgba(37,99,235,0.03) 0%, transparent 60%);
            pointer-events: none;
        }
        .db-chart-body canvas { position: absolute; top: 0; left: 0; width: 100%; height: 100%; padding: 14px; }

        /* Lower Panels */
        .db-panels {
            display: grid;
            grid-template-columns: 1.4fr 1fr;
            gap: 20px;
            align-items: stretch;
        }
        .db-panel {
            background: var(--db-surface);
            border-radius: var(--db-radius);
            border: 1px solid var(--db-border);
            box-shadow: var(--db-shadow-sm);
            overflow: hidden;
            transition: box-shadow 0.3s ease;
        }
        .db-panel:hover { box-shadow: var(--db-shadow-md); }
        .db-panel-hd {
            padding: 18px 22px;
            border-bottom: 1px solid #f1f5f9;
            font-weight: 900;
            font-size: 14px;
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: linear-gradient(180deg, #ffffff, #fafbfc);
        }
        .db-panel-hd .tag {
            font-weight: 700;
            color: #94a3b8;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .db-panel-empty {
            padding: 32px 24px;
            text-align: center;
            color: #94a3b8;
            font-size: 13px;
        }

        .db-panel-stack {
            display: flex;
            flex-direction: column;
            gap: 20px;
            height: 100%;
        }
        .db-panel-stack > .db-panel:last-child {
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .db-panel-stack > .db-panel:last-child .db-panel-empty {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Activity Timeline */
        .db-act-list {
            padding: 18px 0;
            position: relative;
        }
        .db-act-list::before {
            content: "";
            position: absolute;
            top: 24px;
            bottom: 24px;
            left: 39px;
            width: 2px;
            background: linear-gradient(180deg, #e2e8f0, #cbd5e1, #e2e8f0);
            border-radius: 2px;
        }
        .db-act-row {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 10px 22px;
            text-decoration: none;
            color: inherit;
            transition: background 0.2s ease;
            position: relative;
        }
        .db-act-row:hover { background: rgba(241, 245, 249, 0.6); }
        .db-act-row:hover .db-act-ic { transform: scale(1.15); box-shadow: 0 6px 16px rgba(0,0,0,0.12); }
        .db-act-ic {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            z-index: 1;
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.3s ease;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08), inset 0 1px 0 rgba(255,255,255,0.8);
        }
        .db-act-ic svg { width: 18px; height: 18px; }
        .db-act-body { flex: 1; min-width: 0; padding-top: 2px; }
        .db-act-title {
            font-size: 13px;
            font-weight: 800;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .db-act-title .party { color: #64748b; font-weight: 600; }
        .db-act-title .type-tag {
            font-size: 10px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 2px 7px;
            border-radius: 100px;
            background: #f1f5f9;
            color: #64748b;
            flex-shrink: 0;
        }
        .db-act-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-top: 4px;
        }
        .db-act-date { font-size: 11px; color: #94a3b8; font-weight: 600; }
        .db-act-amt {
            font-weight: 900;
            font-size: 13px;
            white-space: nowrap;
            padding: 4px 10px;
            border-radius: 8px;
            background: #f8fafc;
        }
        .db-act-amt.in { color: #16a34a; background: #f0fdf4; }
        .db-act-amt.out { color: #dc2626; background: #fef2f2; }
        .db-act-amt.net { color: #475569; background: #f1f5f9; }

        /* List rows with progress */
        .db-list-row {
            display: flex;
            flex-direction: column;
            padding: 14px 22px;
            border-bottom: 1px solid #f8fafc;
            font-size: 12px;
            transition: background 0.2s ease;
        }
        .db-list-row:hover { background: #fafbfc; }
        .db-list-row:last-child { border-bottom: none; }
        .db-list-main {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .db-list-party {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 800;
            color: #0f172a;
            min-width: 0;
        }
        .db-list-party span { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .db-list-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: linear-gradient(135deg, #eef4ff, #ffffff);
            color: #2563eb;
            font-weight: 900;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(0,0,0,0.06), inset 0 1px 0 rgba(255,255,255,0.8);
        }
        .db-list-amt { font-weight: 900; white-space: nowrap; font-size: 13px; }
        .db-list-amt.owe-me { color: #16a34a; }
        .db-list-amt.i-owe { color: #dc2626; }
        .db-list-bar {
            height: 5px;
            width: 100%;
            background: #f1f5f9;
            border-radius: 100px;
            margin-top: 10px;
            overflow: hidden;
        }
        .db-list-bar span {
            display: block;
            height: 100%;
            border-radius: 100px;
            transition: width 1s ease-out;
            background: linear-gradient(90deg, var(--bar-color), var(--bar-light));
        }
        .db-list-bar.owe-me span { --bar-color: #16a34a; --bar-light: #4ade80; }
        .db-list-bar.i-owe span { --bar-color: #dc2626; --bar-light: #f87171; }
    </style>

    <style>
        /* ══════════════════ GLOBAL SEARCH (new, additive only) ══════════════════ */
        .db-global-search {
            position: relative;
            width: clamp(150px, 18vw, 320px);
            max-width: 100%;
            flex: 1 1 clamp(150px, 18vw, 320px);
            min-width: 0;
            animation: dbSearchFadeIn .5s cubic-bezier(0.16, 1, 0.3, 1) backwards;
            animation-delay: .15s;
        }
        @keyframes dbSearchFadeIn {
            from { opacity: 0; transform: translateY(-4px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .db-search-box {
            display: flex;
            align-items: center;
            gap: 9px;
            background: linear-gradient(180deg, #eaf2ff, #dbeafe);
            border: 1.5px solid #bfdbfe;
            border-radius: 100px;
            padding: 0 16px;
            height: 46px;
            transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease, background .2s ease;
            box-shadow: 0 1px 3px rgba(37,99,235,0.1);
            animation: dbSearchBreathe 3.5s ease-in-out infinite;
            cursor: text;
        }
        @keyframes dbSearchBreathe {
            0%, 100% { box-shadow: 0 1px 3px rgba(37,99,235,0.1); }
            50%      { box-shadow: 0 1px 3px rgba(37,99,235,0.1), 0 0 0 5px rgba(37,99,235,0.08); }
        }
        /* Clear, immediate response the moment the mouse enters —
           separate and stronger than the idle breathing animation. */
        .db-search-box:hover {
            border-color: #60a5fa;
            background: linear-gradient(180deg, #dbeafe, #bfdbfe);
            box-shadow: 0 4px 16px rgba(37,99,235,0.22), 0 0 0 3px rgba(37,99,235,0.1);
            transform: translateY(-2px) scale(1.015);
            animation-play-state: paused;
        }
        .db-search-box:hover .db-search-icon { color: #1d4ed8; transform: scale(1.1); }
        .db-global-search.focused .db-search-box {
            border-color: #2563eb;
            background: linear-gradient(180deg, #ffffff, #eef4ff);
            box-shadow: 0 0 0 4px rgba(37,99,235,0.18), 0 6px 18px rgba(37,99,235,0.18);
            transform: translateY(-2px);
            animation-play-state: paused;
        }
        .db-search-icon {
            color: #2563eb;
            font-size: 18px;
            flex-shrink: 0;
            transition: color .2s ease, transform .2s ease;
        }
        .db-global-search.focused .db-search-icon { color: #1d4ed8; transform: scale(1.12); }
        .db-search-input {
            flex: 1;
            min-width: 0;
            border: none;
            outline: none;
            background: transparent;
            font-size: 13px;
            font-weight: 600;
            color: #0f172a;
            font-family: inherit;
            height: 100%;
        }
        .db-search-input::placeholder { color: #5b7bb8; font-weight: 500; }
        .db-search-kbd {
            flex-shrink: 0;
            background: #ffffff;
            color: #2563eb;
            border: 1px solid #93c5fd;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 700;
            padding: 2px 7px;
            font-family: monospace;
        }
        .db-global-search.focused .db-search-kbd,
        .db-global-search.has-value .db-search-kbd { display: none; }
        .db-search-clear {
            display: none;
            align-items: center;
            justify-content: center;
            width: 20px; height: 20px;
            border: none;
            background: #f1f5f9;
            color: #64748b;
            border-radius: 50%;
            cursor: pointer;
            flex-shrink: 0;
            font-size: 11px;
        }
        .db-search-clear:hover { background: #e2e8f0; }
        .db-global-search.has-value .db-search-clear { display: flex; }

        .db-search-results {
            display: none;
            position: fixed;
            width: 320px;
            max-width: 90vw;
            background: #fff;
            border-radius: 14px;
            box-shadow: 0 16px 40px rgba(15,23,42,0.16), 0 2px 8px rgba(15,23,42,0.06);
            border: 1px solid #eef2f7;
            max-height: 420px;
            overflow-y: auto;
            z-index: 99999;
            padding: 8px;
            animation: dbSearchDrop .16s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes dbSearchDrop {
            from { opacity: 0; transform: translateY(-6px) scale(0.98); }
            to   { opacity: 1; transform: translateY(0) scale(1); }
        }
        .db-global-search.show-results .db-search-results { display: block; }

        .db-search-group-label {
            font-size: 10.5px;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #94a3b8;
            padding: 8px 10px 4px;
        }
        .db-search-item {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 9px 10px;
            border-radius: 10px;
            text-decoration: none;
            color: #0f172a;
            cursor: pointer;
            transition: background .1s ease;
        }
        .db-search-item:hover,
        .db-search-item.active { background: #eff6ff; }
        .db-search-item-icon {
            width: 30px; height: 30px;
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            background: #eff6ff;
            color: #2563eb;
            font-size: 15px;
        }
        .db-search-item-text { flex: 1; min-width: 0; }
        .db-search-item-name {
            font-size: 13px;
            font-weight: 700;
            color: #0f172a;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .db-search-item-name mark {
            background: #fef08a;
            color: #713f12;
            border-radius: 3px;
            padding: 0 1px;
        }
        .db-search-item-path {
            font-size: 10.5px;
            color: #94a3b8;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .db-search-empty {
            padding: 24px 16px;
            text-align: center;
            color: #94a3b8;
        }
        .db-search-empty i { font-size: 24px; display: block; margin-bottom: 8px; color: #cbd5e1; }
        .db-search-empty .t1 { font-size: 13px; font-weight: 700; color: #64748b; }
        .db-search-empty .t2 { font-size: 11px; margin-top: 2px; }

        /* Small desktop / laptop screens (between typical mobile and full
           desktop widths) — the action row (Add Sale, Add Purchase, +,
           Print, Search) can outgrow the available topbar width here.
           Compact everything proportionally so search shrinks smoothly
           instead of getting visually cut off at the edge. */
        @media (max-width: 1150px) and (min-width: 901px) {
            .db-top-actions-bar .btn { padding: 9px 14px !important; font-size: 12.5px !important; }
        }

        @media (max-width: 900px) {
            /* The search box lives inside .qa-print-row alongside the
               fixed-size + / print icons. That row is flex-nowrap and
               flex-shrink:0 by design (original CSS), so the search box
               was being forced into the same line and pushed off-screen.
               Let this row wrap on mobile so search drops to its own
               full-width line underneath + and print instead. */
            .db-top-actions-bar .qa-print-row {
                flex-wrap: wrap !important;
                flex-shrink: 1 !important;
                width: 100% !important;
                row-gap: 8px !important;
            }
            .db-global-search {
                width: 100% !important;
                flex: 1 1 100% !important;
                order: 99;
                margin-top: 4px;
            }
            /* Mobile: full-width panel pinned just under the search box,
               clamped to the viewport with side margins so it never runs
               off-screen. Desktop uses the same position:fixed approach
               now (see positionResultsMobile() in the script below) but
               keeps its narrower 320px width, set there via JS instead. */
            .db-search-results {
                position: fixed !important;
                left: 12px !important;
                right: 12px !important;
                width: auto !important;
                max-width: none !important;
                max-height: 45vh !important;
            }
        }
        @media (max-width: 480px) {
            .db-search-box { height: 42px; padding: 0 12px; }
            .db-search-input { font-size: 13px; }
        }

        /* ══════════════════════════════════════════════════════════════
           🚀 FINAL SAFETY NET — placed last on purpose so it wins over
           every earlier rule touching these same elements (several of
           which use !important at different breakpoints and were
           fighting each other, which is why the search box kept
           overflowing the screen edge no matter which single rule got
           adjusted). This guarantees, at ANY screen width with no
           breakpoint gaps, that:
           1) the action panel and its row can always shrink,
           2) the search box always has a real floor it won't go below,
           3) if truly nothing else fits, the row scrolls horizontally
              instead of silently overflowing past the visible window.
           ══════════════════════════════════════════════════════════════ */
        .db-action-panel {
            min-width: 0 !important;
            max-width: 100% !important;
        }
        .db-top-actions-bar {
            min-width: 0 !important;
            max-width: 100% !important;
            overflow-x: auto !important;
            overflow-y: hidden !important;
            scrollbar-width: thin !important;
        }
        .db-top-actions-bar .qa-print-row {
            min-width: 0 !important;
            flex-shrink: 1 !important;
        }
        .db-global-search {
            min-width: 160px !important;
            flex: 1 1 160px !important;
            max-width: 320px !important;
        }
    </style>

</head>
<body>
<?php if (file_exists(__DIR__ . '/includes/announcement_banner.php')) include __DIR__ . '/includes/announcement_banner.php'; ?>
<?php include 'overdue_payment_alert_render.php'; ?>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main">
        <div class="topbar">
            <div class="topbar-title">
                <div class="db-header">
                    <div class="db-brand">
                        <div class="db-logo">
                            <?php if ($companyLogo): ?>
                                <img src="<?php echo htmlspecialchars($companyLogo); ?>" alt="<?php echo htmlspecialchars($companyName); ?>" width="52" height="52" loading="eager" decoding="async">
                            <?php else: ?>
                                <span class="fallback"><?php echo strtoupper(substr($companyName, 0, 1)); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="db-title-group">
                            <div class="db-greeting"><?php echo $greeting; ?></div>
                            
                            <div class="db-company-row">
                                <a href="settings.php" class="db-company" title="Click to Edit Company">
                                    <?php echo htmlspecialchars($companyName); ?>
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                </a>
                                
                                <?php $isCoPortal = ((isset($_SESSION['portal_type']) ? $_SESSION['portal_type'] : 'none') === 'company'); ?>
                                <span class="db-portal-badge <?php echo $isCoPortal ? 'company' : 'shop'; ?>">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                        <?php echo $isCoPortal
                                            ? '<path d="M3 21h18M5 21V7l8-4v18M13 21V11l6-3v13"/>'
                                            : '<path d="M3 9l1-5h16l1 5M4 9v11h16V9M4 9h16"/>'; ?>
                                    </svg>
                                    <?php echo $isCoPortal ? 'Company Portal' : 'Shop Portal'; ?>
                                </span>
                            </div>

                            <a href="refer_and_earn.php" class="db-refer-header" title="Refer & Earn">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="18" cy="5" r="3"></circle>
                                    <circle cx="6" cy="12" r="3"></circle>
                                    <circle cx="18" cy="19" r="3"></circle>
                                    <line x1="8.6" y1="13.5" x2="15.4" y2="17.5"></line>
                                    <line x1="15.4" y1="6.5" x2="8.6" y2="10.5"></line>
                                </svg>
                                <span>Refer &amp; Earn</span>
                            </a>
                            
                            <!-- 🚀 BUSINESS TYPE DISPLAY -->
                            <?php if (!empty($businessType)): ?>
                                <div class="db-business-type">
                                    <?php echo htmlspecialchars($businessType); ?>
                                </div>
                            <?php endif; ?>

                            <?php
                            // ══════════════════════════════════════════════════════════
                            // 🚀 ANIMATED TRIAL COUNTDOWN BANNER (dashboard header)
                            // Queries the subscriptions table directly, by user_id only —
                            // the SAME proven-working query includes/sidebar.php's own
                            // trial banner already uses successfully. (An earlier version
                            // of this banner relied on $_SESSION['trial_days_left'] set by
                            // includes/trial_check.php, which additionally filters by
                            // portal_type — that stricter filter was silently returning
                            // nothing for some accounts, so the banner never appeared even
                            // on a genuinely active trial. Querying directly here, exactly
                            // like the sidebar does, avoids that mismatch entirely.)
                            // ══════════════════════════════════════════════════════════
                            $headerTrialDaysLeft = null;
                            $headerShowBanner = false;
                            if (isset($_SESSION['user_id']) && isset($pdo)) {
                                try {
                                    $hdrStmt = $pdo->prepare("SELECT billing_period, expires_at FROM subscriptions WHERE user_id = ? AND expires_at > NOW() ORDER BY expires_at DESC LIMIT 1");
                                    $hdrStmt->execute([$_SESSION['user_id']]);
                                    $hdrSub = $hdrStmt->fetch(PDO::FETCH_ASSOC);
                                    if ($hdrSub && trim(strtolower($hdrSub['billing_period'])) === 'trial') {
                                        // Use ceil(), matching includes/sidebar.php's own trial
                                        // banner calculation exactly — using floor() here (as an
                                        // earlier version of this code did) could show one fewer
                                        // day than the sidebar for the same account, since floor()
                                        // and ceil() round in opposite directions and can differ
                                        // by exactly 1 near a day boundary.
                                        $headerTrialDaysLeft = max(0, (int)ceil((strtotime($hdrSub['expires_at']) - time()) / 86400));
                                        $headerShowBanner = true;
                                    }
                                } catch (Exception $e) {
                                    // Leave banner hidden on any query failure.
                                }
                            }
                            $showHeaderTrialBanner = $headerShowBanner;
                            ?>
                            <?php if ($showHeaderTrialBanner): ?>
                                <a href="plans_pricing.php" class="db-trial-header-banner <?php echo ($headerTrialDaysLeft <= 3) ? 'urgent' : ''; ?>" id="dbTrialHeaderBanner" data-days-left="<?php echo (int)$headerTrialDaysLeft; ?>">
                                    <span class="db-trial-header-pulse-dot"></span>
                                    <span class="db-trial-header-text" id="dbTrialHeaderText">
                                        <?php if ($headerTrialDaysLeft > 0): ?>
                                            <?php echo (int)$headerTrialDaysLeft; ?> day<?php echo ((int)$headerTrialDaysLeft === 1) ? '' : 's'; ?> left in trial — Upgrade plan
                                        <?php else: ?>
                                            Trial finished — Upgrade plan
                                        <?php endif; ?>
                                    </span>
                                </a>
                                <script>
                                (function () {
                                    // 🚀 Cycles the trial banner's wording every 30 minutes, fading
                                    // out/in between messages — purely cosmetic (keeps the real
                                    // day-count value from PHP, only the surrounding phrase rotates),
                                    // no page reload needed.
                                    var textEl = document.getElementById('dbTrialHeaderText');
                                    var bannerEl = document.getElementById('dbTrialHeaderBanner');
                                    if (!textEl || !bannerEl) return;

                                    var daysLeft = parseInt(bannerEl.getAttribute('data-days-left'), 10) || 0;

                                    var messages = (daysLeft > 0) ? [
                                        daysLeft + ' day' + (daysLeft === 1 ? '' : 's') + ' left in trial — Upgrade plan',
                                        'Don\'t lose access — Upgrade now',
                                        'Unlock full features — Upgrade today'
                                    ] : [
                                        'Trial finished — Upgrade plan',
                                        'Upgrade now to keep using Successworks',
                                        'Choose a plan to continue'
                                    ];

                                    var idx = 0;
                                    setInterval(function () {
                                        idx = (idx + 1) % messages.length;
                                        textEl.style.opacity = '0';
                                        setTimeout(function () {
                                            textEl.textContent = messages[idx];
                                            textEl.style.opacity = '1';
                                        }, 400);
                                    }, 30 * 60 * 1000); // every 30 minutes
                                })();
                                </script>
                            <?php endif; ?>
                            
                        </div>
                    </div>
                </div>
            </div>

            <div class="db-action-panel">
                <button id="installAppBtn">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                    Download Windows App
                </button>

                <div class="install-help-backdrop" id="installHelpBackdrop" onclick="if(event.target===this) this.classList.remove('open')">
                    <div class="install-help-card">
                        <h3>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1d4ed8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                            Install Windows App
                        </h3>
                        <p class="sub">Your browser hasn't offered the install prompt yet &mdash; here's how to do it manually:</p>
                        <div class="install-help-step">
                            <div class="num">1</div>
                            <div class="txt">Look for an <b>install icon (&oplus;)</b> in your browser's address bar, on the right side.</div>
                        </div>
                        <div class="install-help-step">
                            <div class="num">2</div>
                            <div class="txt">Click it, then choose <b>"Install"</b> in the popup.</div>
                        </div>
                        <div class="install-help-step">
                            <div class="num">3</div>
                            <div class="txt">Don't see the icon? Open the browser menu (&#8942;) and look for <b>"Install Successworks"</b> or <b>"Install app"</b>.</div>
                        </div>
                        <button class="install-help-close" onclick="document.getElementById('installHelpBackdrop').classList.remove('open')">Got it</button>
                    </div>
                </div>
                
                <div class="db-top-actions-bar">
                    <div class="btn-with-shortcut">
                        <a href="sale_invoice_new.php" class="btn btn-red"><i class="ph ph-receipt"></i> Add Sale</a>
                        <span class="db-shortcut-label">ALT + S</span>
                    </div>
                    <div class="btn-with-shortcut">
                        <a href="purchase_new.php" class="btn btn-blue"><i class="ph ph-shopping-cart"></i> Add Purchase</a>
                        <span class="db-shortcut-label">ALT + P</span>
                    </div>
                    <div class="qa-print-row">
                        <div class="qa-wrap" style="position:relative;">
                            <button id="qaBtn" onclick="toggleQuickAdd(event)" class="qa-fab" aria-label="Quick add">+</button>
                        </div>
                        <a href="transactions_all.php" class="print-icon-btn" title="Bulk Print" aria-label="Bulk Print">
                            <i class="ph ph-printer"></i>
                        </a>

                        <div class="db-global-search" id="dbSearchWrap">
                            <div class="db-search-box">
                                <i class="ph ph-magnifying-glass db-search-icon"></i>
                                <input type="text" id="dbSearchInput" class="db-search-input" placeholder="Search modules..." autocomplete="off">
                                <span class="db-search-kbd">/</span>
                                <button type="button" id="dbSearchClear" class="db-search-clear" aria-label="Clear search"><i class="ph ph-x"></i></button>
                            </div>
                            <div id="dbSearchResults" class="db-search-results"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="content">
            <div class="db-grid">

                <a href="parties.php" class="db-card green">
                    <span class="shimmer"></span>
                    <div class="db-card-hd">
                        <span class="db-card-lbl">Total Receivable</span>
                        <div class="db-card-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12l7 7 7-7"/></svg>
                        </div>
                    </div>
                    <div class="db-card-val">&#8377; <?php echo number_format($totalReceivable, 0); ?></div>
                    <div class="db-card-sub">
                        <?php echo $receivablePartyCount > 0
                            ? "From $receivablePartyCount " . ($receivablePartyCount == 1 ? 'party' : 'parties')
                            : "No pending receivables"; ?>
                    </div>
                </a>

                <a href="parties.php" class="db-card red">
                    <span class="shimmer"></span>
                    <div class="db-card-hd">
                        <span class="db-card-lbl">Total Payable</span>
                        <div class="db-card-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                        </div>
                    </div>
                    <div class="db-card-val">&#8377; <?php echo number_format($totalPayable, 0); ?></div>
                    <div class="db-card-sub">
                        <?php echo $payablePartyCount > 0
                            ? "To $payablePartyCount " . ($payablePartyCount == 1 ? 'party' : 'parties')
                            : "No pending payables"; ?>
                    </div>
                </a>

                <a href="bank_accounts_list.php" class="db-card cyan">
                    <span class="shimmer"></span>
                    <div class="db-card-hd">
                        <span class="db-card-lbl">Cash & Bank</span>
                        <div class="db-card-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="10" width="18" height="10" rx="1"/><path d="M3 10 12 4l9 6"/><path d="M7 14v3M12 14v3M17 14v3"/></svg>
                        </div>
                    </div>
                    <div class="db-card-val" style="<?php echo $totalCashBank < 0 ? 'color:#dc2626;' : ''; ?>">&#8377; <?php echo number_format($totalCashBank, 0); ?></div>
                    <div class="db-card-sub">Live cash + bank balance</div>
                </a>

                <a href="sales_list.php" class="db-card blue">
                    <span class="shimmer"></span>
                    <div class="db-card-hd">
                        <span class="db-card-lbl">Sale This Month</span>
                        <div class="db-card-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 2 6 6H3a1 1 0 0 0-1 1v13a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V7a1 1 0 0 0-1-1h-3l-3-4Z"/><path d="M3 6h18"/></svg>
                        </div>
                    </div>
                    <div class="db-card-val">&#8377; <?php echo number_format($totalSaleThisMonth, 0); ?></div>
                    <div class="db-card-sub">
                        <?php echo $saleTrendPct !== null
                            ? ($saleTrendPct >= 0 ? '&#9650; ' : '&#9660; ') . number_format(abs($saleTrendPct), 1) . '% vs last month'
                            : 'Current calendar month'; ?>
                    </div>
                </a>

                <a href="attendance.php" class="db-card violet">
                    <span class="shimmer"></span>
                    <div class="db-card-hd">
                        <span class="db-card-lbl">Today's Attendance</span>
                        <div class="db-card-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </div>
                    </div>
                    <div class="db-card-val"><?php echo $todayCounts['Present']; ?> <span class="unit">/ <?php echo $totalActiveEmployees; ?></span></div>
                    <div class="db-card-sub">
                        <?php echo $totalActiveEmployees === 0
                            ? 'No employees added'
                            : $todayCounts['Absent'] . ' absent &middot; ' . $todayCounts['Half Day'] . ' half day'; ?>
                    </div>
                </a>

                <a href="salary_list.php" class="db-card amber">
                    <span class="shimmer"></span>
                    <div class="db-card-hd">
                        <span class="db-card-lbl">Salary Due</span>
                        <div class="db-card-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg>
                        </div>
                    </div>
                    <div class="db-card-val">&#8377; <?php echo number_format($totalSalaryDue, 0); ?></div>
                    <div class="db-card-sub"><?php echo $totalSalaryDue > 0 ? 'Pending salaries' : 'All settled'; ?></div>
                </a>

                <a href="items.php" class="db-card rose">
                    <span class="shimmer"></span>
                    <div class="db-card-hd">
                        <span class="db-card-lbl">Low Stock</span>
                        <div class="db-card-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                        </div>
                    </div>
                    <div class="db-card-val"><?php echo count($lowStockItems); ?> <span class="unit">item<?php echo count($lowStockItems)==1?'':'s'; ?></span></div>
                    <div class="db-card-sub">
                        <?php echo empty($lowStockItems)
                            ? 'Stock levels healthy'
                            : htmlspecialchars(implode(', ', array_slice(array_column($lowStockItems,'name'), 0, 2))) . (count($lowStockItems) > 2 ? ' +' . (count($lowStockItems)-2) . ' more' : ''); ?>
                    </div>
                </a>
                
                <a href="expenses_list.php" class="db-card orange">
                    <span class="shimmer"></span>
                    <div class="db-card-hd">
                        <span class="db-card-lbl">Expenses This Month</span>
                        <div class="db-card-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1Z"/><path d="M8 8h8M8 12h8M8 16h5"/></svg>
                        </div>
                    </div>
                    <div class="db-card-val">&#8377; <?php echo number_format($totalExpenses, 0); ?></div>
                    <div class="db-card-sub">
                        <?php echo $expenseCount > 0
                            ? "Across " . $expenseCount . " " . ($expenseCount == 1 ? 'transaction' : 'transactions')
                            : "No expenses recorded"; ?>
                    </div>
                </a>
            </div>

            <div class="db-chart-card">
                <div class="db-chart-head">
                    <div class="db-chart-hd">
                        <div>
                            <div class="db-chart-title">Sales Trend &mdash; This Month</div>
                            <div class="db-chart-val">&#8377; <?php echo number_format($totalSaleThisMonth, 0); ?></div>
                        </div>
                        <?php if ($saleTrendPct !== null): ?>
                            <div class="db-chart-trend <?php echo $saleTrendPct >= 0 ? 'up' : 'down'; ?>">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <?php echo $saleTrendPct >= 0 ? '<path d="M12 19V5M5 12l7-7 7 7"/>' : '<path d="M12 5v14M5 12l7 7 7-7"/>'; ?>
                                </svg>
                                <?php echo number_format(abs($saleTrendPct), 1); ?>% vs last month
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="db-chart-body">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>

            <div class="db-panels">
                <div class="db-panel">
                    <div class="db-panel-hd">Recent Activity</div>
                    <?php if (empty($recentActivity)): ?>
                        <div class="db-panel-empty">No transactions recorded yet.</div>
                    <?php else: ?>
                        <div class="db-act-list">
                            <?php foreach ($recentActivity as $act): $ic = dactIcon($act['type']); $amtClass = actAmountClass($act['type']); ?>
                                <a href="<?php echo htmlspecialchars($act['url']); ?>" class="db-act-row">
                                    <div class="db-act-ic" style="background:<?php echo $ic['bg']; ?>;color:<?php echo $ic['fg']; ?>;">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><?php echo $ic['svg']; ?></svg>
                                    </div>
                                    <div class="db-act-body">
                                        <div class="db-act-title">
                                            <span class="type-tag" style="background:<?php echo $ic['bg']; ?>;color:<?php echo $ic['fg']; ?>;"><?php echo htmlspecialchars(actTypeLabel($act['type'])); ?></span>
                                            <?php echo !empty($act['ref_no']) ? '#' . htmlspecialchars($act['ref_no']) : ''; ?>
                                            <?php if (!empty($act['party_name'])): ?><span class="party"> &middot; <?php echo htmlspecialchars($act['party_name']); ?></span><?php endif; ?>
                                        </div>
                                        <div class="db-act-meta">
                                            <div class="db-act-date"><?php echo date('d M Y', strtotime($act['date'])); ?></div>
                                            <div class="db-act-amt <?php echo $amtClass; ?>">&#8377; <?php echo number_format($act['amt'], 0); ?></div>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="db-panel-stack">
                    <div class="db-panel">
                        <div class="db-panel-hd">Top Debtors <span class="tag">(owe you)</span></div>
                        <?php if (empty($topDebtors)): ?>
                            <div class="db-panel-empty">No pending receivables</div>
                        <?php else: foreach ($topDebtors as $d): $pct = $maxDebt > 0 ? round(((float)$d['due'] / $maxDebt) * 100) : 0; ?>
                            <div class="db-list-row">
                                <div class="db-list-main">
                                    <span class="db-list-party">
                                        <span class="db-list-avatar"><?php echo strtoupper(substr($d['party_name'], 0, 1)); ?></span>
                                        <span><?php echo htmlspecialchars($d['party_name']); ?></span>
                                    </span>
                                    <span class="db-list-amt owe-me">&#8377; <?php echo number_format($d['due'], 0); ?></span>
                                </div>
                                <div class="db-list-bar owe-me"><span style="width:<?php echo $pct; ?>%"></span></div>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                    <div class="db-panel">
                        <div class="db-panel-hd">Top Creditors <span class="tag">(you owe)</span></div>
                        <?php if (empty($topCreditors)): ?>
                            <div class="db-panel-empty">No pending payables</div>
                        <?php else: foreach ($topCreditors as $c): $pct = $maxCred > 0 ? round(((float)$c['due'] / $maxCred) * 100) : 0; ?>
                            <div class="db-list-row">
                                <div class="db-list-main">
                                    <span class="db-list-party">
                                        <span class="db-list-avatar" style="background:linear-gradient(135deg,#fdecec,#ffffff);color:#dc2626;"><?php echo strtoupper(substr($c['party_name'], 0, 1)); ?></span>
                                        <span><?php echo htmlspecialchars($c['party_name']); ?></span>
                                    </span>
                                    <span class="db-list-amt i-owe">&#8377; <?php echo number_format($c['due'], 0); ?></span>
                                </div>
                                <div class="db-list-bar i-owe"><span style="width:<?php echo $pct; ?>%"></span></div>
                            </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const ctx = document.getElementById('salesChart');
    if (!ctx || typeof Chart === 'undefined') {
        const wrap = document.querySelector('.db-chart-body');
        if (wrap) {
            wrap.innerHTML = '<div style="height:100%;display:flex;align-items:center;justify-content:center;color:#94a3b8;font-size:12.5px;">Chart could not load &mdash; please refresh.</div>';
        }
        return;
    }

    const labels = <?php echo json_encode($chartLabels); ?>;
    const data = <?php echo json_encode($chartData); ?>;

    const canvasCtx = ctx.getContext('2d');
    const gradient = canvasCtx.createLinearGradient(0, 0, 0, 280);
    gradient.addColorStop(0, 'rgba(37,99,235,0.45)');
    gradient.addColorStop(0.4, 'rgba(37,99,235,0.15)');
    gradient.addColorStop(1, 'rgba(37,99,235,0.00)');

    const chart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                borderColor: '#2563eb',
                backgroundColor: gradient,
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointRadius: 4, 
                pointBackgroundColor: '#ffffff',
                pointBorderColor: '#2563eb',
                pointBorderWidth: 2,
                pointHoverRadius: 7,
                pointHoverBackgroundColor: '#2563eb',
                pointHoverBorderColor: '#fff',
                pointHoverBorderWidth: 3,
            }]
        },
        plugins: [{
            id: 'lineShadow',
            beforeDatasetsDraw(chart) {
                chart.ctx.save();
                chart.ctx.shadowColor = 'rgba(37,99,235,0.35)';
                chart.ctx.shadowBlur = 14;
                chart.ctx.shadowOffsetY = 8;
            },
            afterDatasetsDraw(chart) { chart.ctx.restore(); }
        }],
        options: {
            responsive: true,
            maintainAspectRatio: false,
            devicePixelRatio: Math.min(window.devicePixelRatio || 1, 2),
            animation: window.innerWidth <= 768 ? false : { duration: 700, easing: 'easeOutQuart' },
            events: window.innerWidth <= 768
                ? ['click']
                : ['mousemove', 'mouseout', 'click', 'touchstart'],
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(15, 27, 51, 0.95)',
                    titleFont: { size: 12, weight: '700' },
                    bodyFont: { size: 14, weight: '800' },
                    padding: 14,
                    cornerRadius: 12,
                    displayColors: false,
                    borderColor: 'rgba(37,99,235,0.3)',
                    borderWidth: 1,
                    callbacks: {
                        title: (items) => 'Day ' + items[0].label,
                        label: (item) => '\u20B9 ' + Number(item.raw).toLocaleString('en-IN')
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { color: '#e2e8f0' },
                    ticks: { color: '#94a3b8', font: { size: 11, weight: '600' }, maxTicksLimit: 10 }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#f1f5f9' },
                    border: { display: false },
                    ticks: {
                        color: '#94a3b8', font: { size: 11, weight: '600' },
                        callback: (val) => val >= 1000 ? (val/1000) + 'k' : val
                    }
                }
            }
        }
    });

    document.querySelectorAll('.db-list-bar span').forEach(bar => {
        const width = bar.style.width;
        bar.style.width = '0';
        setTimeout(() => bar.style.width = width, 100);
    });
});
</script>
<script>
function positionQuickAddMenu() {
    const btn = document.getElementById('qaBtn');
    const menu = document.getElementById('qaMenu');
    if (!btn || !menu) return;
    const rect = btn.getBoundingClientRect();
    const menuWidth = Math.min(620, window.innerWidth - 32);
    // Anchor the menu's right edge under the button's right edge, same as
    // the original design intent — but computed from the button's REAL
    // on-screen position every time, via fixed positioning relative to
    // the viewport. This can never be squeezed or clipped by a parent
    // container's width, because it no longer has one that matters: this
    // menu is placed as a direct child of <body>, not inside .qa-wrap.
    let left = rect.right - menuWidth;
    if (left < 16) left = 16; // never run off the left edge of the screen
    menu.style.left = left + 'px';
    menu.style.top = (rect.bottom + 12) + 'px';
    menu.style.width = menuWidth + 'px';
}
function toggleQuickAdd(e) {
    e.stopPropagation();
    const menu = document.getElementById('qaMenu');
    const backdrop = document.getElementById('qaBackdrop');
    const isOpening = !menu.classList.contains('open');
    menu.classList.toggle('open');
    backdrop.classList.toggle('open');
    // 🚀 Force every property that determines visibility directly via
    // inline style, with !important, so nothing else on the page — no
    // matter its specificity or load order — can silently override this
    // and make the button appear to "do nothing" the way it was before.
    if (isOpening) {
        positionQuickAddMenu();
        menu.style.setProperty('display', 'block', 'important');
        backdrop.style.setProperty('display', 'block', 'important');
    } else {
        menu.style.removeProperty('display');
        backdrop.style.removeProperty('display');
    }
}
window.addEventListener('resize', function () {
    const menu = document.getElementById('qaMenu');
    if (menu && menu.classList.contains('open')) positionQuickAddMenu();
});
document.addEventListener('click', function(e) {
    const menu = document.getElementById('qaMenu');
    const btn = document.getElementById('qaBtn');
    if (menu && menu.classList.contains('open') && !menu.contains(e.target) && e.target !== btn) {
        menu.classList.remove('open');
        menu.style.removeProperty('display');
        const backdrop = document.getElementById('qaBackdrop');
        backdrop.classList.remove('open');
        backdrop.style.removeProperty('display');
    }
});

const QUICK_ADD_SHORTCUTS = {
    's': 'sale_invoice_new.php',
    'i': 'payments_in_list.php?open=1',
    'r': 'credit_note_new.php',
    'f': 'sale_order_new.php',
    'm': 'estimate_new.php',
    'k': 'proforma_new.php',
    'd': 'delivery_challan_new.php',
    'p': 'purchase_new.php',
    'o': 'payment_out_new.php',
    'l': 'debit_note_new.php',
    'g': 'purchase_order_new.php',
    'e': 'expenses_list.php'
};

document.addEventListener('keydown', function(e) {
    const tag = (e.target.tagName || '').toLowerCase();
    const typing = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;

    if (e.ctrlKey && e.key === 'Enter' && !typing) {
        e.preventDefault();
        const menu = document.getElementById('qaMenu');
        const backdrop = document.getElementById('qaBackdrop');
        menu.classList.add('open');
        positionQuickAddMenu();
        menu.style.setProperty('display', 'block', 'important');
        backdrop.classList.add('open');
        backdrop.style.setProperty('display', 'block', 'important');
        return;
    }

    if (e.altKey && !typing) {
        const dest = QUICK_ADD_SHORTCUTS[e.key.toLowerCase()];
        if (dest) {
            e.preventDefault();
            window.location.href = dest;
        }
    }

    if (e.key === 'Escape') {
        const menu = document.getElementById('qaMenu');
        if (menu) {
            menu.classList.remove('open');
            menu.style.removeProperty('display');
        }
        const backdrop = document.getElementById('qaBackdrop');
        if (backdrop) {
            backdrop.classList.remove('open');
            backdrop.style.removeProperty('display');
        }
    }
});
</script>

<?php
// ── AUTO-BACKUP TRIGGER ──────────────────────────────────────────────
// fastcgi_finish_request() is the ONLY reliable way to run this heavy,
// multi-table backup AFTER the user's page has actually been delivered
// and their connection closed. It only exists under PHP-FPM.
//
// Many shared cPanel hosts (mod_php / suPHP / CGI) do NOT have this
// function, so this used to silently fall through to ob_end_flush()+
// flush() and then run the full backup anyway — on those hosts that
// does NOT detach from the request, so the backup ran while the user's
// PHP process (and its database connection) stayed open and busy,
// once per company per day, on the single busiest page in the app.
// That's a real contributor to "everything feels slow" on shared
// hosting with a limited, shared connection pool.
//
// Fix: only ever run the backup inline when we can PROVE it will
// actually run after the response is sent. Otherwise, skip it here —
// cron_auto_backup.php (real server cron) is the reliable way to run
// backups on hosts where fastcgi_finish_request isn't available.
// See the setup instructions at the top of cron_auto_backup.php.
if (function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
    $runBackup($pdo, $company_id);
}
// else: intentionally skipped — set up the cron job described in
// cron_auto_backup.php so backups still run reliably once a day.
?>
<script>
/* ══════════════════ GLOBAL MODULE SEARCH (new, additive only) ══════════════════ */
const DB_SEARCH_INDEX = [
    { name: 'Dashboard', group: 'Home', url: 'dashboard.php', icon: 'squares-four' },
    { name: 'Parties', group: 'Parties', url: 'parties.php', icon: 'users' },
    { name: 'Whatsapp Connect', group: 'Parties', url: 'whatsapp.php', icon: 'whatsapp-logo' },
    { name: 'Items', group: 'Items', url: 'items.php', icon: 'package' },
    { name: 'Sale Invoice', group: 'Sale', url: 'sale_invoice_new.php', icon: 'receipt' },
    { name: 'Estimate / Quotation', group: 'Sale', url: 'estimate_new.php', icon: 'file-text' },
    { name: 'Proforma Invoice', group: 'Sale', url: 'proforma_new.php', icon: 'file-text' },
    { name: 'Payment-In', group: 'Sale', url: 'payments_in_list.php?open=1', icon: 'arrow-down-left' },
    { name: 'Sale Order', group: 'Sale', url: 'sale_order_new.php', icon: 'clipboard-text' },
    { name: 'Delivery Challan', group: 'Sale', url: 'delivery_challan_new.php', icon: 'truck' },
    { name: 'Sale Return / Credit Note', group: 'Sale', url: 'credit_note_new.php', icon: 'arrow-u-down-left' },
    { name: 'Salesmen / Tracking', group: 'Sale', url: 'salesmen_master.php', icon: 'map-pin' },
    { name: 'Purchase Bill', group: 'Purchase & Expense', url: 'purchase_new.php', icon: 'shopping-cart' },
    { name: 'Payment-Out', group: 'Purchase & Expense', url: 'payment_out_new.php', icon: 'arrow-up-right' },
    { name: 'Expense', group: 'Purchase & Expense', url: 'expense_new.php', icon: 'file-minus' },
    { name: 'Purchase Order', group: 'Purchase & Expense', url: 'purchase_order_new.php', icon: 'clipboard-text' },
    { name: 'Purchase Return / Dr. Note', group: 'Purchase & Expense', url: 'debit_note_new.php', icon: 'arrow-u-up-right' },
    { name: 'Bank Accounts', group: 'Cash & Bank', url: 'bank_accounts_list.php', icon: 'bank' },
    { name: 'Cash In Hand', group: 'Cash & Bank', url: 'cash_in_hand.php', icon: 'money' },
    { name: 'Cheques', group: 'Cash & Bank', url: 'cheques_list.php', icon: 'file-text' },
    { name: 'Loan Accounts', group: 'Cash & Bank', url: 'loan_accounts_list.php', icon: 'bank' },
    { name: 'New Costing', group: 'Product Costing', url: 'product_costing.php?hide_list=1', icon: 'calculator' },
    { name: 'Product List', group: 'Product Costing', url: 'product_list.php', icon: 'list' },
    { name: 'Production', group: 'Production', url: 'production_list.php', icon: 'factory' },
    { name: 'Employee', group: 'Staff & Salary', url: 'employee_new.php', icon: 'address-book' },
    { name: 'Attendance', group: 'Staff & Salary', url: 'attendance.php', icon: 'calendar-check' },
    { name: 'Salary / Payroll', group: 'Staff & Salary', url: 'salary_list.php', icon: 'money' },
    { name: 'Advance', group: 'Staff & Salary', url: 'advance_new.php', icon: 'cash' },
    { name: 'Reports', group: 'Reports', url: 'reports.php', icon: 'chart-line-up' },
    { name: 'Sale Report', group: 'Reports', url: 'reports.php?report=sale', icon: 'receipt' },
    { name: 'Purchase Report', group: 'Reports', url: 'reports.php?report=purchase', icon: 'shopping-cart' },
    { name: 'Day Book Report', group: 'Reports', url: 'reports.php?report=day_book', icon: 'book-open' },
    { name: 'All Transactions Report', group: 'Reports', url: 'reports.php?report=all_transactions', icon: 'list-bullets' },
    { name: 'Profit And Loss Report', group: 'Reports', url: 'reports.php?report=profit_loss', icon: 'chart-line-up' },
    { name: 'Bill Wise Profit Report', group: 'Reports', url: 'reports.php?report=bill_wise_profit', icon: 'receipt' },
    { name: 'Cash Flow Report', group: 'Reports', url: 'reports.php?report=cash_flow', icon: 'arrows-left-right' },
    { name: 'Trial Balance Report', group: 'Reports', url: 'reports.php?report=trial_balance', icon: 'scales' },
    { name: 'Balance Sheet Report', group: 'Reports', url: 'reports.php?report=balance_sheet', icon: 'file-text' },
    { name: 'Party Statement Report', group: 'Reports', url: 'reports.php?report=party_statement', icon: 'users' },
    { name: 'Party Profit Loss Report', group: 'Reports', url: 'reports.php?report=party_wise_profit', icon: 'users' },
    { name: 'All Parties Report', group: 'Reports', url: 'reports.php?report=all_parties', icon: 'users' },
    { name: 'Party Report By Item', group: 'Reports', url: 'reports.php?report=party_report_by_item', icon: 'users' },
    { name: 'Sale Purchase By Party Report', group: 'Reports', url: 'reports.php?report=sale_purchase_by_party', icon: 'users' },
    { name: 'Sale Purchase Party Group Report', group: 'Reports', url: 'reports.php?report=sale_purchase_party_group', icon: 'users' },
    { name: 'GSTR 1 Report', group: 'Reports', url: 'reports.php?report=gstr_1', icon: 'file-text' },
    { name: 'GSTR 2 Report', group: 'Reports', url: 'reports.php?report=gstr_2', icon: 'file-text' },
    { name: 'GSTR 3B Report', group: 'Reports', url: 'reports.php?report=gstr_3b', icon: 'file-text' },
    { name: 'Sale Summary HSN Report', group: 'Reports', url: 'reports.php?report=sale_summary_hsn', icon: 'receipt' },
    { name: 'Stock Summary Report', group: 'Reports', url: 'reports.php?report=stock_summary', icon: 'package' },
    { name: 'Item Report By Party', group: 'Reports', url: 'reports.php?report=item_report_party', icon: 'package' },
    { name: 'Item Profit Loss Report', group: 'Reports', url: 'reports.php?report=item_profit_loss', icon: 'package' },
    { name: 'Item Category Profit Loss Report', group: 'Reports', url: 'reports.php?report=item_category_pl', icon: 'package' },
    { name: 'Low Stock Report', group: 'Reports', url: 'reports.php?report=low_stock', icon: 'warning' },
    { name: 'Stock Detail Report', group: 'Reports', url: 'reports.php?report=stock_detail', icon: 'package' },
    { name: 'Item Detail Report', group: 'Reports', url: 'reports.php?report=item_detail', icon: 'package' },
    { name: 'Sale/Purchase Report By Item Category', group: 'Reports', url: 'reports.php?report=sale_purchase_item_category', icon: 'package' },
    { name: 'Stock Summary Report By Item Category', group: 'Reports', url: 'reports.php?report=stock_summary_category', icon: 'package' },
    { name: 'Item Discount Report', group: 'Reports', url: 'reports.php?report=item_wise_discount', icon: 'tag' },
    { name: 'Bank Statement Report', group: 'Reports', url: 'reports.php?report=bank_statement', icon: 'bank' },
    { name: 'Discount Report', group: 'Reports', url: 'reports.php?report=discount_report', icon: 'tag' },
    { name: 'Cheque Register Report', group: 'Reports', url: 'reports.php?report=cheque_register', icon: 'file-text' },
    { name: 'Loan Statement Report', group: 'Reports', url: 'reports.php?report=loan_summary', icon: 'bank' },
    { name: 'GST Report', group: 'Reports', url: 'reports.php?report=gst_report', icon: 'file-text' },
    { name: 'GST Rate Report', group: 'Reports', url: 'reports.php?report=gst_rate_report', icon: 'file-text' },
    { name: 'Form 27EQ Report', group: 'Reports', url: 'reports.php?report=form_27eq', icon: 'file-text' },
    { name: 'TCS Receivable', group: 'Reports', url: 'reports.php?report=tcs_receivable', icon: 'file-text' },
    { name: 'TDS Payable', group: 'Reports', url: 'reports.php?report=tds_payable', icon: 'file-text' },
    { name: 'TDS Receivable', group: 'Reports', url: 'reports.php?report=tds_receivable', icon: 'file-text' },
    { name: 'Expense Report', group: 'Reports', url: 'reports.php?report=expense_report', icon: 'file-minus' },
    { name: 'Expense Category Report', group: 'Reports', url: 'reports.php?report=expense_category_report', icon: 'file-minus' },
    { name: 'Expense Item Report', group: 'Reports', url: 'reports.php?report=expense_item_report', icon: 'file-minus' },
    { name: 'Attendance Summary Report', group: 'Reports', url: 'reports.php?report=labor_attendance', icon: 'calendar-check' },
    { name: 'Payroll Disbursed Report', group: 'Reports', url: 'reports.php?report=payroll_disbursed', icon: 'money' },
    { name: 'Employee Advance Outstanding Report', group: 'Reports', url: 'reports.php?report=employee_advance_outstanding', icon: 'cash' },
    { name: 'Employee Advance Given Report', group: 'Reports', url: 'reports.php?report=employee_advance_given', icon: 'cash' },
    { name: 'Employee Advance Recovery Report', group: 'Reports', url: 'reports.php?report=employee_advance_recovery', icon: 'cash' },
    { name: 'Production Summary Report', group: 'Reports', url: 'reports.php?report=production_summary', icon: 'factory' },
    { name: 'Backup & Restore', group: 'System', url: 'backup_restore.php', icon: 'database' },
    { name: 'Settings', group: 'System', url: 'settings.php', icon: 'gear' },
    { name: 'Plans & Pricing', group: 'System', url: 'plans_pricing.php', icon: 'tag' },
    { name: 'Contact Us', group: 'System', url: 'contact.php', icon: 'phone' },
    { name: 'Technical Support', group: 'System', action: 'techSupport', icon: 'headset' },
];

(function () {
    const wrap = document.getElementById('dbSearchWrap');
    const input = document.getElementById('dbSearchInput');
    const results = document.getElementById('dbSearchResults');
    const clearBtn = document.getElementById('dbSearchClear');
    if (!wrap || !input || !results) return;

    let activeIndex = -1;
    let currentItems = [];
    let mouseIsOverSearch = false;

    // Track whether the mouse is resting over the search box, so a bare
    // Enter press (no click needed) can jump straight into it.
    wrap.addEventListener('mouseenter', function () { mouseIsOverSearch = true; });
    wrap.addEventListener('mouseleave', function () { mouseIsOverSearch = false; });
    document.addEventListener('keydown', function (e) {
        if (mouseIsOverSearch && e.key === 'Enter' && document.activeElement !== input) {
            e.preventDefault();
            input.focus();
        }
    });

    function highlight(text, query) {
        if (!query) return text;
        const idx = text.toLowerCase().indexOf(query.toLowerCase());
        if (idx === -1) return text;
        return text.slice(0, idx) + '<mark>' + text.slice(idx, idx + query.length) + '</mark>' + text.slice(idx + query.length);
    }

    function activateItem(item) {
        if (item.action === 'techSupport' && typeof window.openTechSupportModal === 'function') {
            window.openTechSupportModal();
        } else if (item.url) {
            window.location.href = item.url;
        }
    }

    // 🚀 ROOT-CAUSE FIX: .db-search-results is position:fixed on every
    // screen size now (was previously absolute on desktop, which put it
    // inside .main's overflow:hidden — .main clips anything that
    // extends past its own box, so the dropdown was being rendered
    // correctly but silently clipped to invisible on desktop, with zero
    // JS errors, exactly matching what was reported). Since fixed
    // positioning is relative to the viewport, not any scrolling
    // ancestor, this can never be clipped by .main again — on any
    // screen size. JS measures the search box's real on-screen
    // position every time the panel opens and pins the results
    // directly beneath it, aligned to its right edge on wide screens
    // and clamped to stay within the viewport on narrow ones.
    function positionResultsMobile() {
        const rect = wrap.getBoundingClientRect();
        results.style.top = (rect.bottom + 8) + 'px';
        if (window.innerWidth <= 900) {
            results.style.left = '12px';
            results.style.right = '12px';
            results.style.width = 'auto';
        } else {
            const desiredLeft = rect.right - 320;
            results.style.left = Math.max(12, desiredLeft) + 'px';
            results.style.right = 'auto';
            results.style.width = '320px';
        }
    }

    // Small edit-distance check so a minor typo ("stament" vs
    // "statement") still finds the right report instead of returning
    // nothing. Only used as a fallback when no direct substring match
    // exists, so exact/partial typing still ranks highest as before.
    function levenshtein(a, b) {
        const m = a.length, n = b.length;
        if (m === 0) return n;
        if (n === 0) return m;
        const dp = Array.from({ length: m + 1 }, () => new Array(n + 1).fill(0));
        for (let i = 0; i <= m; i++) dp[i][0] = i;
        for (let j = 0; j <= n; j++) dp[0][j] = j;
        for (let i = 1; i <= m; i++) {
            for (let j = 1; j <= n; j++) {
                dp[i][j] = a[i - 1] === b[j - 1]
                    ? dp[i - 1][j - 1]
                    : 1 + Math.min(dp[i - 1][j], dp[i][j - 1], dp[i - 1][j - 1]);
            }
        }
        return dp[m][n];
    }

    // Best (smallest) edit distance between the query and any word, or
    // any contiguous word-window, in the item's name — catches typos
    // in multi-word searches like "party stament" -> "party statement".
    function fuzzyScore(name, query) {
        const nameWords = name.toLowerCase().split(/\s+/);
        const queryWords = query.toLowerCase().split(/\s+/).filter(Boolean);
        let totalDist = 0;
        let totalLen = 0;
        for (const qw of queryWords) {
            let best = Infinity;
            for (const nw of nameWords) {
                const d = levenshtein(qw, nw);
                if (d < best) best = d;
            }
            totalDist += best;
            totalLen += qw.length;
        }
        return totalLen ? totalDist / totalLen : 1;
    }

    function render(query) {
        const q = query.trim().toLowerCase();
        if (!q) {
            results.innerHTML = '';
            currentItems = [];
            wrap.classList.remove('show-results');
            return;
        }

        let matches = DB_SEARCH_INDEX
            .map(item => {
                const nameLower = item.name.toLowerCase();
                const nameIdx = nameLower.indexOf(q);
                const groupIdx = item.group.toLowerCase().indexOf(q);
                if (nameIdx === -1 && groupIdx === -1) return null;
                // Exact full-name match scores highest, then "starts with",
                // then "starts with" but shorter names beat longer ones
                // (so "Sale Report" outranks "Sale Report By Item Category"
                // for the same query), then any substring match.
                let score;
                if (nameLower === q) score = 100;
                else if (nameIdx === 0) score = 50 - Math.min(nameLower.length, 40);
                else if (nameIdx > -1) score = 10 - Math.min(nameLower.length, 8) * 0.1;
                else score = 1;
                return { item, score };
            })
            .filter(Boolean)
            .sort((a, b) => b.score - a.score)
            .map(m => m.item);

        // Fall back to typo-tolerant matching only when the exact/partial
        // search above found nothing at all.
        if (!matches.length && q.length >= 3) {
            matches = DB_SEARCH_INDEX
                .map(item => ({ item, dist: fuzzyScore(item.name, q) }))
                .filter(m => m.dist <= 0.34) // allow roughly 1 typo per ~3 letters
                .sort((a, b) => a.dist - b.dist)
                .map(m => m.item);
        }

        matches = matches.slice(0, 8);

        currentItems = matches;
        activeIndex = matches.length ? 0 : -1;

        if (!matches.length) {
            results.innerHTML = `
                <div class="db-search-empty">
                    <i class="ph ph-magnifying-glass-minus"></i>
                    <div class="t1">No module found</div>
                    <div class="t2">Try "Sale", "Party", "Salary"...</div>
                </div>`;
            positionResultsMobile();
            wrap.classList.add('show-results');
            return;
        }

        let lastGroup = null;
        let html = '';
        matches.forEach((item, i) => {
            if (item.group !== lastGroup) {
                html += `<div class="db-search-group-label">${item.group}</div>`;
                lastGroup = item.group;
            }
            html += `
                <a href="${item.url || 'javascript:void(0)'}" class="db-search-item${i === activeIndex ? ' active' : ''}" data-idx="${i}" onclick="${item.action ? 'event.preventDefault();' : ''}">
                    <div class="db-search-item-icon"><i class="ph ph-${item.icon}"></i></div>
                    <div class="db-search-item-text">
                        <div class="db-search-item-name">${highlight(item.name, query.trim())}</div>
                        <div class="db-search-item-path">${item.url ? item.url.split('?')[0] : 'Opens support chat'}</div>
                    </div>
                </a>`;
        });
        results.innerHTML = html;
        positionResultsMobile();
        wrap.classList.add('show-results');
    }

    function setActive(i) {
        const items = results.querySelectorAll('.db-search-item');
        items.forEach(el => el.classList.remove('active'));
        if (items[i]) { items[i].classList.add('active'); items[i].scrollIntoView({ block: 'nearest' }); }
        activeIndex = i;
    }

    input.addEventListener('input', function () {
        wrap.classList.toggle('has-value', input.value.length > 0);
        render(input.value);
    });
    const searchBox = wrap.querySelector('.db-search-box');
    if (searchBox) {
        searchBox.addEventListener('mousedown', function (e) {
            if (e.target !== input) {
                // Clicking the icon, padding, or kbd hint still focuses
                // the real input instead of doing nothing.
                setTimeout(() => input.focus(), 0);
            }
        });
    }

    input.addEventListener('focus', function () {
        wrap.classList.add('focused');
        if (input.value.trim()) {
            positionResultsMobile();
            wrap.classList.add('show-results');
        }
    });
    input.addEventListener('blur', function () {
        wrap.classList.remove('focused');
        setTimeout(() => wrap.classList.remove('show-results'), 150);
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown') {
            if (!currentItems.length) return;
            e.preventDefault(); setActive(Math.min(activeIndex + 1, currentItems.length - 1));
        }
        else if (e.key === 'ArrowUp') {
            if (!currentItems.length) return;
            e.preventDefault(); setActive(Math.max(activeIndex - 1, 0));
        }
        else if (e.key === 'Enter') {
            e.preventDefault();
            // If nothing typed yet, Enter just keeps focus in the box
            // instead of silently doing nothing.
            if (!input.value.trim()) return;
            if (activeIndex > -1 && currentItems[activeIndex]) {
                activateItem(currentItems[activeIndex]);
            }
        }
        else if (e.key === 'Escape') { input.blur(); wrap.classList.remove('show-results'); }
    });
    results.addEventListener('mousedown', function (e) {
        const el = e.target.closest('.db-search-item');
        if (!el) return;
        const idx = parseInt(el.getAttribute('data-idx'), 10);
        const item = currentItems[idx];
        if (item && item.action) { e.preventDefault(); activateItem(item); }
    });
    clearBtn.addEventListener('click', function () {
        input.value = '';
        wrap.classList.remove('has-value', 'show-results');
        input.focus();
    });
    document.addEventListener('keydown', function (e) {
        const tag = (e.target.tagName || '').toLowerCase();
        const typing = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;
        if (e.key === '/' && !typing) { e.preventDefault(); input.focus(); }
    });
    window.addEventListener('resize', function () {
        if (wrap.classList.contains('show-results')) positionResultsMobile();
    });
})();
</script>

<!-- ADD COMPANY DETAILS MODAL (auto-opens once for a freshly-activated
     placeholder company, right after the ₹1 business-type payment) -->
<?php if ($needsCompanyDetails): ?>
<div class="modal-overlay" id="addCoDetailsModal" style="display:flex;position:fixed;inset:0;background:rgba(20,27,45,.5);align-items:center;justify-content:center;z-index:9999;">
    <div style="background:#fff;border-radius:14px;width:480px;max-width:95vw;padding:24px;">
        <h5 style="font-weight:700;margin-bottom:4px;">Add Your Company Details</h5>
        <p style="font-size:12.5px;color:#8792a2;margin-bottom:16px;">You're all set — just fill in your real company details to finish setup.</p>
        <form action="add_company.php" method="POST">
            <input type="hidden" name="company_id" value="<?php echo (int)$company_id; ?>">
            <div style="display:flex;flex-direction:column;gap:12px;">
                <div>
                    <label style="font-size:11px;color:#8792a2;font-weight:600;">Company Name *</label>
                    <input type="text" name="company_name" required placeholder="Enter your company name" style="width:100%;border:1px solid #e3e7ee;border-radius:6px;padding:9px 12px;font-size:13px;margin-top:4px;">
                </div>
                <div style="display:flex;gap:10px;">
                    <div style="flex:1;">
                        <label style="font-size:11px;color:#8792a2;font-weight:600;">GSTIN</label>
                        <input type="text" name="gstin" style="width:100%;border:1px solid #e3e7ee;border-radius:6px;padding:9px 12px;font-size:13px;margin-top:4px;">
                    </div>
                    <div style="flex:1;">
                        <label style="font-size:11px;color:#8792a2;font-weight:600;">Phone Number</label>
                        <input type="text" name="phone_number" style="width:100%;border:1px solid #e3e7ee;border-radius:6px;padding:9px 12px;font-size:13px;margin-top:4px;">
                    </div>
                </div>
                <div>
                    <label style="font-size:11px;color:#8792a2;font-weight:600;">Address</label>
                    <textarea name="address" rows="2" style="width:100%;border:1px solid #e3e7ee;border-radius:6px;padding:9px 12px;font-size:13px;margin-top:4px;"></textarea>
                </div>
            </div>
            <div style="display:flex;justify-content:flex-end;margin-top:20px;">
                <button type="submit" style="background:#001a40;color:#fff;border:none;padding:9px 24px;border-radius:6px;font-size:12.5px;font-weight:600;cursor:pointer;">Save Company Details</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<!-- 🚀 Quick-Add menu + backdrop, placed here at the very end of <body>
     (rather than nested inside the small qa-wrap button) specifically so
     it can NEVER be squeezed, clipped, or hidden by any parent container's
     width/overflow/positioning — its own position is set directly by
     JavaScript in the script block below, computed fresh from the "+"
     button's actual on-screen location every time it opens. -->
<div id="qaBackdrop" class="qa-backdrop" onclick="toggleQuickAdd(event)" style="z-index:2147483000;"></div>
<div id="qaMenu" class="qa-menu" style="position:fixed; z-index:2147483001;">
    <div class="qa-cols">
        <div class="qa-col">
            <div class="qa-col-hdr">SALE</div>
            <a href="sale_invoice_new.php" class="qa-item">Sale Invoice <span class="qa-key">ALT+S</span></a>
            <a href="payments_in_list.php?open=1" class="qa-item">Payment-In <span class="qa-key">ALT+I</span></a>
            <a href="credit_note_new.php" class="qa-item">Sale Return <small>Cr Note</small> <span class="qa-key">ALT+R</span></a>
            <a href="sale_order_new.php" class="qa-item">Sale Order <span class="qa-key">ALT+F</span></a>
            <a href="estimate_new.php" class="qa-item">Estimate/Quotation <span class="qa-key">ALT+M</span></a>
            <a href="proforma_new.php" class="qa-item">Proforma Invoice <span class="qa-key">ALT+K</span></a>
            <a href="delivery_challan_new.php" class="qa-item">Delivery Challan <span class="qa-key">ALT+D</span></a>
        </div>
        <div class="qa-col">
            <div class="qa-col-hdr">PURCHASE</div>
            <a href="purchase_new.php" class="qa-item">Purchase Bill <span class="qa-key">ALT+P</span></a>
            <a href="payment_out_new.php" class="qa-item">Payment-Out <span class="qa-key">ALT+O</span></a>
            <a href="debit_note_new.php" class="qa-item">Purchase Return <small>Dr Note</small> <span class="qa-key">ALT+L</span></a>
            <a href="purchase_order_new.php" class="qa-item">Purchase Order <span class="qa-key">ALT+G</span></a>
        </div>
        <div class="qa-col">
            <div class="qa-col-hdr">OTHERS</div>
            <a href="expenses_list.php" class="qa-item">Expenses <span class="qa-key">ALT+E</span></a>
        </div>
    </div>
    <div class="qa-footer">Shortcut to open this menu: <b>Ctrl</b> + <b>Enter</b></div>
</div>

</body>
</html>