<?php
/**
 * admin_dashboard.php
 * -------------------------------------------------------------
 * Owner-only page: shows every registered user, their trial
 * status (start + finish date), login identity (username /
 * mobile / email), and live plan/subscription purchase status.
 *
 * Data is pulled live from the database on every page load —
 * no caching — so it always reflects the current DB state.
 *
 * Access: only logged-in users whose email is in $ADMIN_EMAILS
 * below may view this page. Everyone else is redirected.
 * -------------------------------------------------------------
 */

// TEMP DEBUG: shows real PHP errors on screen instead of a blank/500 page.
// Remove these two lines once the page is confirmed working on live.
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
require_once __DIR__ . '/db.php'; // real DB connection file — provides $pdo (PDO), matches every other page in the app

// ---------------------------------------------------------------
// 1. ACCESS CONTROL — only the boss / trusted admins can open this
// ---------------------------------------------------------------
$ADMIN_EMAILS = [
    'virutailor@gmail.com',
    'ganeeshkarri143@gmail.com',
    'success.works.software@gmail.com',
    'tailormanya2@gmail.com',
];

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$currentUserEmail = null;
$stmtMe = $pdo->prepare("SELECT email FROM users WHERE id = :uid LIMIT 1");
$stmtMe->execute([':uid' => $_SESSION['user_id']]);
$rowMe = $stmtMe->fetch();
if ($rowMe) {
    $currentUserEmail = $rowMe['email'];
}

if (!$currentUserEmail || !in_array(strtolower($currentUserEmail), array_map('strtolower', $ADMIN_EMAILS), true)) {
    http_response_code(403);
    echo "<h2 style='font-family:sans-serif;text-align:center;margin-top:80px;'>Access denied. This page is for admin use only.</h2>";
    exit;
}

// ---------------------------------------------------------------
// 2. TRIAL LENGTH — matches the app-wide 15-day free trial
// ---------------------------------------------------------------
const TRIAL_DAYS = 15;

// ---------------------------------------------------------------
// 2b. SELF-HEALING: acquisition_source column (added for ad-channel
// tracking) may not exist yet on some installs — check once here so
// the main query below never fails with an unknown-column error.
// business_activations is an existing table from elsewhere in the app
// (not created here); its query below uses a correlated subquery, so
// it simply returns NULL/empty per row if the table is somehow missing
// rather than failing the whole page.
// ---------------------------------------------------------------
try {
    $hasSourceCol = $pdo->query("SHOW COLUMNS FROM users LIKE 'acquisition_source'")->fetch();
    if (!$hasSourceCol) {
        $pdo->exec("ALTER TABLE users ADD COLUMN acquisition_source VARCHAR(100) NULL DEFAULT NULL AFTER referral_code");
    }
} catch (Exception $e) {
    // If this fails, the main query below still runs — acquisition_source
    // just won't exist as a real column, so that value will show as
    // empty for every user until this is resolved.
}

// ---------------------------------------------------------------
// 3. PULL EVERY USER + their latest plan info, live, in one go
// ---------------------------------------------------------------
$sql = "
    SELECT
        u.id,
        u.username,
        u.email,
        u.mobile_number,
        u.password,
        u.role,
        u.status,
        u.created_at,
        u.is_premium,
        u.payment_activated_at,
        u.trial_activated_at,
        u.acquisition_source,
        (SELECT COUNT(*) FROM companies c WHERE c.user_id = u.id) AS company_count,
        (
            SELECT GROUP_CONCAT(DISTINCT ba.business_type ORDER BY ba.business_type SEPARATOR ', ')
            FROM business_activations ba
            WHERE ba.user_id = u.id
        ) AS business_types,
        s.portal_type      AS sub_portal_type,
        s.billing_period   AS sub_billing_period,
        s.amount_paid      AS sub_amount_paid,
        s.starts_at        AS sub_starts_at,
        s.expires_at       AS sub_expires_at
    FROM users u
    LEFT JOIN (
        -- latest subscription row per user (by starts_at)
        SELECT s1.*
        FROM subscriptions s1
        INNER JOIN (
            SELECT user_id, MAX(starts_at) AS max_start
            FROM subscriptions
            GROUP BY user_id
        ) s2 ON s1.user_id = s2.user_id AND s1.starts_at = s2.max_start
    ) s ON s.user_id = u.id
    ORDER BY u.created_at DESC
";

$stmt = $pdo->query($sql);
$users = $stmt ? $stmt->fetchAll() : [];

// ---------------------------------------------------------------
// 3b. MONTHLY INCOME — real money collected, grouped by calendar month
//     Based on subscriptions.created_at (when the payment was actually
//     recorded), not starts_at/expires_at, so this reflects real cash-in
//     per month rather than which plan period the payment covers.
//
//     🚀 DATA BUG SAFETY NET: some ₹1 trial signups bypassed the real
//     Razorpay charge and got a subscriptions row with amount_paid = 0
//     instead of 1.00 (no razorpay_payment_id on those rows either).
//     The CASE below corrects the SUM so income totals reflect the real
//     ₹1 that trial is supposed to represent, without touching the
//     underlying data. The raw rows should still be corrected for real
//     via a one-time UPDATE once the actual signup bug is found and fixed.
// ---------------------------------------------------------------
$sqlMonthly = "
    SELECT
        DATE_FORMAT(created_at, '%Y-%m') AS ym,
        COUNT(*) AS payment_count,
        SUM(CASE WHEN billing_period = 'trial' AND amount_paid = 0 THEN 1.00 ELSE amount_paid END) AS total_amount
    FROM subscriptions
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY ym DESC
";
$stmtMonthly = $pdo->query($sqlMonthly);
$monthlyRevenue = $stmtMonthly ? $stmtMonthly->fetchAll() : [];

$currentMonthKey = (new DateTime())->format('Y-m');
$currentMonthTotal = 0;
$currentMonthCount = 0;
$allTimeTotal = 0;
foreach ($monthlyRevenue as $mr) {
    $allTimeTotal += (float)$mr['total_amount'];
    if ($mr['ym'] === $currentMonthKey) {
        $currentMonthTotal = (float)$mr['total_amount'];
        $currentMonthCount = (int)$mr['payment_count'];
    }
}

// ---------------------------------------------------------------
// 4. SUMMARY COUNTS
// ---------------------------------------------------------------
$totalUsers      = count($users);
$now             = new DateTime();
$trialActiveCnt  = 0;
$trialExpiredCnt = 0;
$noTrialCnt      = 0;
$paidActiveCnt   = 0;
$paidExpiredCnt  = 0;
$neverPaidCnt    = 0;

foreach ($users as &$u) {
    // ---- Trial calculation ----
    $u['trial_finish'] = null;
    $u['trial_state']  = 'no_trial';
    if (!empty($u['trial_activated_at'])) {
        $start  = new DateTime($u['trial_activated_at']);
        $finish = (clone $start)->modify('+' . TRIAL_DAYS . ' days');
        $u['trial_finish'] = $finish->format('Y-m-d H:i');
        if ($finish >= $now) {
            $u['trial_state'] = 'active';
            $u['trial_days_left'] = $now->diff($finish)->days;
            $trialActiveCnt++;
        } else {
            $u['trial_state'] = 'expired';
            $u['trial_days_left'] = 0;
            $trialExpiredCnt++;
        }
    } else {
        $noTrialCnt++;
    }

    // ---- Plan / subscription calculation ----
    $u['plan_state'] = 'never_purchased';
    if (!empty($u['sub_expires_at'])) {
        $expires = new DateTime($u['sub_expires_at']);
        if ($expires >= $now) {
            $u['plan_state'] = 'active';
            $paidActiveCnt++;
        } else {
            $u['plan_state'] = 'expired';
            $paidExpiredCnt++;
        }
    } else {
        $neverPaidCnt++;
    }
}
unset($u);

function h($v) {
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}
function fmtDate($v) {
    if (empty($v)) return '—';
    try {
        return (new DateTime($v))->format('d M Y, h:i A');
    } catch (Exception $e) {
        return h($v);
    }
}
function fmtMonth($ym) {
    try {
        return (new DateTime($ym . '-01'))->format('F Y');
    } catch (Exception $e) {
        return h($ym);
    }
}
function fmtMoney($v) {
    return '₹' . number_format((float)$v, 2);
}
function fmtBusinessTypes($v) {
    if (empty($v)) return '—';
    $labels = ['manufacturing' => 'Shop/Manufacturing', 'garage' => 'Garage', 'hotel' => 'Hotel'];
    $types = array_map('trim', explode(',', $v));
    $out = array_map(function ($t) use ($labels) {
        return $labels[$t] ?? ucfirst($t);
    }, $types);
    return h(implode(', ', $out));
}
function fmtSourceBadge($v) {
    $v = trim((string)($v ?? ''));
    if ($v === '') {
        return '<span class="pill" style="background:#f1f2f4;color:#5f6570;">Direct / organic</span>';
    }
    $known = [
        'instagram' => ['Instagram', '#fce4ec', '#c2185b'],
        'facebook'  => ['Facebook', '#e3f2fd', '#1565c0'],
        'google'    => ['Google Ads', '#fff3e0', '#e65100'],
        'referral'  => ['Referral', '#e8f5e9', '#2e7d32'],
        'whatsapp'  => ['WhatsApp', '#e8f5e9', '#2e7d32'],
    ];
    $key = strtolower($v);
    if (isset($known[$key])) {
        [$label, $bg, $fg] = $known[$key];
        return '<span class="pill" style="background:' . $bg . ';color:' . $fg . ';">' . h($label) . '</span>';
    }
    // Unrecognized/custom source value (e.g. a new ad channel someone
    // started using in a ?source= link) — show it as-is rather than
    // hiding it, so nothing new falls through unnoticed.
    return '<span class="pill" style="background:#f1f2f4;color:#5f6570;">' . h(ucfirst($v)) . '</span>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard — Successworks</title>
<style>
    :root {
        --brand: #2d6cdf;
        --green: #1a9c5b;
        --red: #d3402a;
        --amber: #c98a1f;
        --gray: #6b7280;
        --border: #e5e7eb;
        --bg: #f6f7fb;
    }
    * { box-sizing: border-box; }
    body {
        margin: 0;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
        background: var(--bg);
        color: #1f2430;
    }
    header {
        background: #fff;
        border-bottom: 1px solid var(--border);
        padding: 18px 28px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    header h1 {
        font-size: 20px;
        margin: 0;
        font-weight: 600;
    }
    header .meta {
        font-size: 13px;
        color: var(--gray);
    }
    .refresh-btn {
        background: var(--brand);
        color: #fff;
        border: none;
        padding: 8px 16px;
        border-radius: 6px;
        font-size: 13px;
        cursor: pointer;
    }
    .refresh-btn:hover { background: #2158b8; }

    .export-btn {
        background: #fff;
        color: #1f2430;
        border: 1px solid var(--border);
        padding: 8px 14px;
        border-radius: 6px;
        font-size: 13px;
        cursor: pointer;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 7px;
    }
    .export-btn:hover { background: #f3f4f6; }
    .export-btn.xls-btn { color: #1a7a3d; border-color: #b7e3c8; }
    .export-btn.xls-btn:hover { background: #e6f7ef; }
    .export-btn.print-table-btn { color: #2d6cdf; border-color: #bcd2f5; }
    .export-btn.print-table-btn:hover { background: #eef4ff; }

    .summary-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 12px;
        padding: 20px 28px 0;
    }
    .stat-card {
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 14px 16px;
    }
    .stat-card .num {
        font-size: 26px;
        font-weight: 700;
        line-height: 1.1;
    }
    .stat-card .label {
        font-size: 12.5px;
        color: var(--gray);
        margin-top: 4px;
    }
    .stat-card.total .num { color: var(--brand); }
    .stat-card.trial-active .num { color: var(--amber); }
    .stat-card.trial-expired .num { color: var(--red); }
    .stat-card.paid-active .num { color: var(--green); }
    .stat-card.paid-expired .num { color: var(--red); }
    .stat-card.never-paid .num { color: var(--gray); }
    .stat-card.income .num { color: #0891b2; }
    .stat-card.income-total .num { color: #7c3aed; }

    .controls {
        padding: 18px 28px 0;
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        align-items: center;
    }
    .controls input[type="text"] {
        padding: 8px 12px;
        border: 1px solid var(--border);
        border-radius: 6px;
        font-size: 13px;
        min-width: 220px;
    }
    .controls select {
        padding: 8px 12px;
        border: 1px solid var(--border);
        border-radius: 6px;
        font-size: 13px;
        background: #fff;
    }

    .table-wrap {
        margin: 18px 28px 40px;
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 10px;
        overflow-x: auto;
    }
    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
        min-width: 1100px;
    }
    thead th {
        text-align: left;
        padding: 12px 14px;
        background: #fafbfc;
        border-bottom: 1px solid var(--border);
        font-weight: 600;
        color: #374151;
        white-space: nowrap;
        position: sticky;
        top: 0;
    }
    tbody td {
        padding: 11px 14px;
        border-bottom: 1px solid var(--border);
        vertical-align: middle;
        white-space: nowrap;
    }
    tbody tr:hover { background: #f9fafc; }

    .badge {
        display: inline-block;
        padding: 3px 9px;
        border-radius: 20px;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
    }
    .badge.active   { background: #e6f7ef; color: var(--green); }
    .badge.expired  { background: #fde9e6; color: var(--red); }
    .badge.no_trial, .badge.never_purchased { background: #f0f1f3; color: var(--gray); }

    .pill {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 5px;
        font-size: 11px;
        background: #eef2ff;
        color: #3b4bb8;
        font-weight: 600;
    }

    footer {
        text-align: center;
        color: var(--gray);
        font-size: 12px;
        padding: 10px 0 30px;
    }

    @media (max-width: 700px) {
        header, .controls, .summary-grid, .table-wrap { padding-left: 14px; padding-right: 14px; margin-left: 14px; margin-right: 14px;}
        header { padding: 14px; }
    }
</style>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
</head>
<body>

<header>
    <div>
        <h1>📊 User &amp; Plan Dashboard</h1>
        <div class="meta">Live data from database · Loaded <?php echo date('d M Y, h:i:s A'); ?></div>
    </div>
    <button class="refresh-btn" onclick="location.reload();">🔄 Refresh Now</button>
</header>

<!-- ========================================== -->
<!-- WHATSAPP CONNECTION WIDGET FOR ADMIN       -->
<!-- ========================================== -->
<div style="margin: 20px 28px 0; background: #fff; border: 1px solid var(--border); border-radius: 10px; padding: 16px 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
    <div>
        <h3 style="margin: 0 0 4px 0; font-size: 16px; display: flex; align-items: center; gap: 8px;">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="#25D366"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.305-.885-.653-1.484-1.459-1.657-1.757-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 00-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
            WhatsApp Autopilot Connection
        </h3>
        <div id="wa-status-text" style="font-size: 13px; color: var(--gray);">Checking server status...</div>
    </div>
    <div>
        <button id="wa-connect-btn" onclick="openWaQr()" style="display: none; background: #eab308; color: #fff; border: none; padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer;">⚠️ Scan QR to Connect</button>
        <span id="wa-connected-badge" style="display: none; background: #dcfce7; color: #16a34a; padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: 600; border: 1px solid #bbf7d0;">✅ Connected & Active</span>
        <button id="wa-logout-btn" onclick="logoutWa()" style="display: none; background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer; margin-left: 8px;">Disconnect</button>
    </div>
</div>

<!-- QR MODAL POPUP -->
<div id="wa-qr-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(31, 36, 48, 0.7); z-index: 9999; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
    <div style="background: #fff; padding: 30px; border-radius: 12px; text-align: center; max-width: 400px; width: 90%; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);">
        <h3 style="margin-top: 0; margin-bottom: 10px; color: #1f2430;">Link WhatsApp</h3>
        <p style="font-size: 13px; color: var(--gray); margin-bottom: 20px;">Open WhatsApp on your phone > Menu > Linked Devices > Link a Device</p>
        
        <div style="background: #f9fafc; border: 1px dashed var(--border); border-radius: 8px; min-height: 250px; display: flex; align-items: center; justify-content: center; margin-bottom: 20px;">
            <img id="wa-qr-image" src="" style="max-width: 100%; display: none; border-radius: 8px;">
            <span id="wa-qr-loading" style="color: var(--gray); font-size: 13px;">Generating code...</span>
        </div>
        
        <button onclick="closeWaQr()" style="background: var(--bg); color: #1f2430; border: 1px solid var(--border); padding: 10px; border-radius: 6px; width: 100%; cursor: pointer; font-weight: 600;">Cancel</button>
    </div>
</div>
<!-- ========================================== -->

<div class="summary-grid">
    <div class="stat-card total">
        <div class="num"><?php echo $totalUsers; ?></div>
        <div class="label">Total Registered Users</div>
    </div>
    <div class="stat-card trial-active">
        <div class="num"><?php echo $trialActiveCnt; ?></div>
        <div class="label">Trial Active</div>
    </div>
    <div class="stat-card trial-expired">
        <div class="num"><?php echo $trialExpiredCnt; ?></div>
        <div class="label">Trial Expired</div>
    </div>
    <div class="stat-card paid-active">
        <div class="num"><?php echo $paidActiveCnt; ?></div>
        <div class="label">Plan Active (Paid)</div>
    </div>
    <div class="stat-card paid-expired">
        <div class="num"><?php echo $paidExpiredCnt; ?></div>
        <div class="label">Plan Expired</div>
    </div>
    <div class="stat-card never-paid">
        <div class="num"><?php echo $neverPaidCnt; ?></div>
        <div class="label">Never Purchased</div>
    </div>
    <div class="stat-card income">
        <div class="num"><?php echo fmtMoney($currentMonthTotal); ?></div>
        <div class="label">Income This Month (<?php echo (new DateTime())->format('M Y'); ?>) · <?php echo $currentMonthCount; ?> payment(s)</div>
    </div>
    <div class="stat-card income-total">
        <div class="num"><?php echo fmtMoney($allTimeTotal); ?></div>
        <div class="label">All-Time Total Income</div>
    </div>
</div>

<div class="table-wrap" style="margin-top:0;">
    <div style="padding:16px 18px 4px; font-weight:700; font-size:15px;">📅 Monthly Income</div>
    <div style="padding:0 18px 14px; font-size:12.5px; color:var(--gray);">How much money came in each month, based on real recorded payments — updates live as new plans are purchased.</div>
    <table>
        <thead>
            <tr>
                <th>Month</th>
                <th>Payments Received</th>
                <th>Total Income</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($monthlyRevenue as $mr): ?>
            <tr<?php echo $mr['ym'] === $currentMonthKey ? ' style="background:#f0f9ff;"' : ''; ?>>
                <td><strong><?php echo fmtMonth($mr['ym']); ?></strong><?php echo $mr['ym'] === $currentMonthKey ? ' <span class="badge active">Current</span>' : ''; ?></td>
                <td><?php echo (int)$mr['payment_count']; ?></td>
                <td><strong><?php echo fmtMoney($mr['total_amount']); ?></strong></td>
            </tr>
        <?php endforeach; ?>
        <?php if (empty($monthlyRevenue)): ?>
            <tr><td colspan="3" style="text-align:center;color:#9aa0ab;padding:24px;">No payments recorded yet.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<div class="controls">
    <input type="text" id="searchBox" placeholder="Search username, email or mobile..." onkeyup="filterTable()">
    <select id="filterState" onchange="filterTable()">
        <option value="">All Users</option>
        <option value="trial-active">Trial Active</option>
        <option value="trial-expired">Trial Expired</option>
        <option value="paid-active">Plan Active</option>
        <option value="paid-expired">Plan Expired</option>
        <option value="never">Never Purchased</option>
    </select>
    <select id="filterSource" onchange="filterTable()">
        <option value="">All Sources</option>
        <option value="instagram">Instagram</option>
        <option value="facebook">Facebook</option>
        <option value="google">Google Ads</option>
        <option value="referral">Referral</option>
        <option value="whatsapp">WhatsApp</option>
        <option value="direct">Direct / organic</option>
    </select>
    <button class="export-btn xls-btn" onclick="exportTableToExcel()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="3" y="3" width="18" height="18" rx="2" stroke="#1a7a3d" stroke-width="1.8"/>
            <path d="M3 9H21" stroke="#1a7a3d" stroke-width="1.8"/>
            <path d="M3 15H21" stroke="#1a7a3d" stroke-width="1.8"/>
            <path d="M9 3V21" stroke="#1a7a3d" stroke-width="1.8"/>
            <path d="M15 3V21" stroke="#1a7a3d" stroke-width="1.8"/>
        </svg>
        Excel
    </button>
    <button class="export-btn print-table-btn" onclick="printUserTable()">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M6 9V3H18V9" stroke="#2d6cdf" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M6 18H4C3.44772 18 3 17.5523 3 17V11C3 10.4477 3.44772 10 4 10H20C20.5523 10 21 10.4477 21 11V17C21 17.5523 20.5523 18 20 18H18" stroke="#2d6cdf" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="6" y="14" width="12" height="8" stroke="#2d6cdf" stroke-width="1.8" stroke-linejoin="round"/>
        </svg>
        Print
    </button>
</div>

<div class="table-wrap">
<table id="userTable">
    <thead>
        <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Email</th>
            <th>Mobile</th>
            <th>Password</th>
            <th>Role</th>
            <th>Registered On</th>
            <th>Trial Started</th>
            <th>Trial Finishes</th>
            <th>Trial Status</th>
            <th>Plan</th>
            <th>Plan Amount</th>
            <th>Plan Expires</th>
            <th>Plan Status</th>
            <th>Business Type</th>
            <th>Source</th>
            <th>Companies</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($users as $u): ?>
        <tr
            data-search="<?php echo h(strtolower($u['username'] . ' ' . $u['email'] . ' ' . $u['mobile_number'])); ?>"
            data-trial="<?php echo h($u['trial_state']); ?>"
            data-plan="<?php echo h($u['plan_state']); ?>"
            data-source="<?php echo h(strtolower(trim((string)($u['acquisition_source'] ?? '')) !== '' ? $u['acquisition_source'] : 'direct')); ?>"
        >
            <td>#<?php echo (int)$u['id']; ?></td>
            <td><strong><?php echo h($u['username']); ?></strong></td>
            <td><?php echo h($u['email'] ?: '—'); ?></td>
            <td><?php echo h($u['mobile_number']); ?></td>
            <td>
                <?php echo !empty($u['password']) ? '<span class="pill">Password set</span>' : '<span class="pill" style="background:#fde9e6;color:#d3402a;">Not set</span>'; ?>
            </td>
            <td><?php echo h(ucfirst($u['role'])); ?></td>
            <td><?php echo fmtDate($u['created_at']); ?></td>
            <td><?php echo fmtDate($u['trial_activated_at']); ?></td>
            <td><?php echo fmtDate($u['trial_finish']); ?></td>
            <td>
                <?php if ($u['trial_state'] === 'active'): ?>
                    <span class="badge active"><?php echo $u['trial_days_left']; ?> day(s) left</span>
                <?php elseif ($u['trial_state'] === 'expired'): ?>
                    <span class="badge expired">Expired</span>
                <?php else: ?>
                    <span class="badge no_trial">No trial yet</span>
                <?php endif; ?>
            </td>
            <td><?php echo h($u['sub_billing_period'] ? ucfirst($u['sub_billing_period']) . ' / ' . ucfirst($u['sub_portal_type'] ?? '') : '—'); ?></td>
            <td><?php
                $displayAmount = $u['sub_amount_paid'];
                // Same safety net as the monthly income query above: a
                // bugged trial signup can leave amount_paid = 0. Show the
                // real ₹1 trial fee here instead of a misleading ₹0.
                if ($u['sub_billing_period'] === 'trial' && (float)$displayAmount === 0.0) {
                    $displayAmount = 1.00;
                }
                echo $displayAmount !== null ? '₹' . number_format((float)$displayAmount, 2) : '—';
            ?></td>
            <td><?php echo fmtDate($u['sub_expires_at']); ?></td>
            <td>
                <?php if ($u['plan_state'] === 'active'): ?>
                    <span class="badge active">Active</span>
                <?php elseif ($u['plan_state'] === 'expired'): ?>
                    <span class="badge expired">Expired</span>
                <?php else: ?>
                    <span class="badge never_purchased">Never bought</span>
                <?php endif; ?>
            </td>
            <td><?php echo fmtBusinessTypes($u['business_types']); ?></td>
            <td><?php echo fmtSourceBadge($u['acquisition_source']); ?></td>
            <td style="text-align:center;"><?php echo (int)$u['company_count']; ?></td>
        </tr>
    <?php endforeach; ?>
    <?php if (empty($users)): ?>
        <tr><td colspan="17" style="text-align:center;color:#9aa0ab;padding:30px;">No users found.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</div>

<footer>
    Successworks Admin Dashboard · Data refreshes on page load / manual refresh · Passwords are securely hashed and cannot be displayed in plain text
</footer>

<script>
// ==========================================
// WHATSAPP API WIDGET JAVASCRIPT
// ==========================================
const waApiUrl = 'https://success-whatsapp-api-b55x.onrender.com';
const waCompanyId = '1';

function checkWaStatus() {
    fetch(`${waApiUrl}/session/status/${waCompanyId}`)
        .then(res => res.json())
        .then(data => {
            const statusText = document.getElementById('wa-status-text');
            const connectBtn = document.getElementById('wa-connect-btn');
            const logoutBtn = document.getElementById('wa-logout-btn');
            const connectedBadge = document.getElementById('wa-connected-badge');

            if (data.status === 'CONNECTED') {
                statusText.innerText = 'Autopilot is Active. Automated trial reminders will be sent daily.';
                connectBtn.style.display = 'none';
                connectedBadge.style.display = 'inline-block';
                logoutBtn.style.display = 'inline-block';
                closeWaQr(); 
            } else {
                statusText.innerText = 'Autopilot is Offline. You must scan the QR code to send reminders.';
                connectBtn.style.display = 'inline-block';
                connectedBadge.style.display = 'none';
                logoutBtn.style.display = 'none';
            }
        })
        .catch(err => {
            document.getElementById('wa-status-text').innerText = 'Error connecting to Render API server.';
        });
}

function openWaQr() {
    clearTimeout(autoRefreshTimer); // Stop auto-refresh while scanning
    document.getElementById('wa-qr-modal').style.display = 'flex';
    document.getElementById('wa-qr-loading').style.display = 'inline-block';
    document.getElementById('wa-qr-image').style.display = 'none';

    // 🚀 FIX: /session/qr/{id} is not a real endpoint on this API — it
    // returns "Cannot GET /session/qr/1" (confirmed directly), which is
    // why this always failed with "Failed to load QR code. Server might
    // be sleeping." even when the server was fully awake. The QR code is
    // actually returned by /session/status/{id} (the SAME endpoint
    // checkWaStatus() above already calls) — its response includes a
    // "qr" field whenever status is "SCAN_QR". Using that here instead.
    fetch(`${waApiUrl}/session/status/${waCompanyId}`)
        .then(res => res.json())
        .then(data => {
            if (data.qr) {
                document.getElementById('wa-qr-image').src = data.qr;
                document.getElementById('wa-qr-image').style.display = 'block';
                document.getElementById('wa-qr-loading').style.display = 'none';
            } else if (data.status === 'CONNECTED') {
                document.getElementById('wa-qr-loading').innerText = 'Already connected! Closing…';
                setTimeout(closeWaQr, 1200);
            } else {
                document.getElementById('wa-qr-loading').innerText = 'QR Code not ready yet. Please wait...';
            }
        })
        .catch(err => {
            document.getElementById('wa-qr-loading').innerText = 'Failed to load QR code. Server might be sleeping.';
        });
}

function closeWaQr() {
    document.getElementById('wa-qr-modal').style.display = 'none';
    autoRefreshTimer = setTimeout(() => { location.reload(); }, 20000); // Restart auto-refresh
}

function logoutWa() {
    if(confirm("Disconnect WhatsApp? Trial clients will NOT receive automatic reminders until you reconnect.")) {
        // 🚀 FIX: this endpoint only accepts POST (confirmed directly —
        // a plain GET request returns "Cannot GET /session/logout/1").
        // fetch() defaults to GET when no method is specified, which is
        // why clicking Disconnect silently did nothing before. index.php
        // already calls this same endpoint correctly with POST.
        fetch(`${waApiUrl}/session/logout/${waCompanyId}`, { method: 'POST' })
            .then(() => checkWaStatus())
            .catch(() => {
                alert('Could not disconnect — please check your connection and try again.');
            });
    }
}

// Initial status check
document.addEventListener('DOMContentLoaded', () => {
    checkWaStatus();
    setInterval(checkWaStatus, 5000); // Poll status every 5 seconds
});
// ==========================================


function filterTable() {
    const q = document.getElementById('searchBox').value.toLowerCase();
    const state = document.getElementById('filterState').value;
    const sourceFilter = document.getElementById('filterSource').value;
    const rows = document.querySelectorAll('#userTable tbody tr');

    rows.forEach(row => {
        const search = row.getAttribute('data-search') || '';
        const trial  = row.getAttribute('data-trial') || '';
        const plan   = row.getAttribute('data-plan') || '';
        const source = row.getAttribute('data-source') || '';

        let matchesSearch = search.includes(q);
        let matchesState = true;
        let matchesSource = true;

        if (state === 'trial-active')  matchesState = trial === 'active';
        if (state === 'trial-expired') matchesState = trial === 'expired';
        if (state === 'paid-active')   matchesState = plan === 'active';
        if (state === 'paid-expired')  matchesState = plan === 'expired';
        if (state === 'never')         matchesState = plan === 'never_purchased';

        if (sourceFilter !== '') matchesSource = source === sourceFilter;

        row.style.display = (matchesSearch && matchesState && matchesSource) ? '' : 'none';
    });
}

// Auto-refresh every 20 seconds so boss sees new registrations/payments almost live
let autoRefreshTimer = setTimeout(() => { location.reload(); }, 20000);

// Export the currently visible rows (respects search box + filter dropdown)
function getVisibleRows() {
    return Array.from(document.querySelectorAll('#userTable tbody tr')).filter(r => r.style.display !== 'none');
}

function exportTableToExcel() {
    clearTimeout(autoRefreshTimer); // don't let a refresh interrupt the download
    const headers = Array.from(document.querySelectorAll('#userTable thead th')).map(th => th.innerText.trim());
    const rows = getVisibleRows().map(tr =>
        Array.from(tr.querySelectorAll('td')).map(td => td.innerText.trim())
    );
    const wsData = [headers, ...rows];
    const ws = XLSX.utils.aoa_to_sheet(wsData);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Users');
    const dateStr = new Date().toISOString().slice(0, 10);
    XLSX.writeFile(wb, `successworks_users_${dateStr}.xlsx`);
    autoRefreshTimer = setTimeout(() => { location.reload(); }, 20000);
}

function printUserTable() {
    clearTimeout(autoRefreshTimer);
    const headers = Array.from(document.querySelectorAll('#userTable thead th')).map(th => th.outerHTML).join('');
    const rows = getVisibleRows().map(tr => tr.outerHTML).join('');
    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html><head><title>Successworks — User List</title>
        <style>
            body { font-family: Arial, sans-serif; padding: 20px; }
            h2 { margin-bottom: 4px; }
            .meta { color: #666; font-size: 12px; margin-bottom: 16px; }
            table { border-collapse: collapse; width: 100%; font-size: 11px; }
            th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; white-space: nowrap; }
            th { background: #f3f4f6; }
        </style>
        </head><body>
        <h2>Successworks — User &amp; Plan List</h2>
        <div class="meta">Printed ${new Date().toLocaleString()}</div>
        <table><thead><tr>${headers}</tr></thead><tbody>${rows}</tbody></table>
        </body></html>
    `);
    printWindow.document.close();
    printWindow.onload = function () {
        printWindow.focus();
        printWindow.print();
    };
    autoRefreshTimer = setTimeout(() => { location.reload(); }, 20000);
}
</script>

</body>
</html>