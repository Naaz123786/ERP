<?php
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
$activePage = 'partydetails';

// ── DATE RANGE FILTER LOGIC ──
$today = date('Y-m-d');

// If the user manually clicked the "Apply" button on the date boxes
if (isset($_GET['apply_dates'])) {
    $preset = 'custom';
    $from = $_GET['from'] ?? date('Y-m-01');
    $to = $_GET['to'] ?? $today;
} else {
    $preset = $_GET['preset'] ?? 'this_month';
    switch ($preset) {
        case 'last_month':
            $from = date('Y-m-01', strtotime('first day of last month'));
            $to = date('Y-m-t', strtotime('last day of last month'));
            break;
        case 'this_quarter':
            $current_month = date('m');
            $current_quarter_start = ceil($current_month/4)*3 - 2;
            $from = date('Y-m-01', mktime(0, 0, 0, $current_quarter_start, 1, date('Y')));
            $to = $today;
            break;
        case 'this_year':
            $from = date('Y-01-01');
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
}

if (!strtotime($from)) $from = date('Y-m-01');
if (!strtotime($to)) $to = $today;
if (strtotime($from) > strtotime($to)) { $tmp = $from; $from = $to; $to = $tmp; }

// ── LEFT SIDEBAR: PARTY LIST BALANCE ──
$stmt = $pdo->prepare("
    SELECT p.id, p.party_name, p.opening_balance,
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM sales WHERE party_id = p.id AND company_id = ?),0)
            - COALESCE((SELECT SUM(total_received) FROM payments_in WHERE party_id = p.id AND company_id = ?),0)
            - COALESCE((SELECT SUM(total_amount) FROM credit_notes WHERE party_id = p.id AND company_id = ?),0) AS receivable,
        COALESCE((SELECT SUM(total_amount - paid_amount) FROM purchases WHERE party_id = p.id AND company_id = ?),0)
            - COALESCE((SELECT SUM(total_amount) FROM payments_out WHERE party_id = p.id AND company_id = ?),0)
            - COALESCE((SELECT SUM(total_amount) FROM debit_notes WHERE party_id = p.id AND company_id = ?),0) AS payable
    FROM parties p WHERE p.company_id = ? ORDER BY p.party_name ASC
");
$stmt->execute([$company_id, $company_id, $company_id, $company_id, $company_id, $company_id, $company_id]);
$parties = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalReceivable = 0; $totalPayable = 0;
foreach ($parties as &$p) {
    $p['net'] = (float)$p['opening_balance'] + (float)$p['receivable'] - (float)$p['payable'];
    if ($p['net'] > 0) $totalReceivable += $p['net'];
    elseif ($p['net'] < 0) $totalPayable += abs($p['net']);
}
unset($p);

// ── RIGHT PANEL: SELECTED PARTY STATEMENT ──
$selectedId = isset($_GET['party_id']) ? (int)$_GET['party_id'] : (count($parties) ? $parties[0]['id'] : 0);
$selectedParty = null;
$transactions  = [];

$period_opening_bal = 0;
$total_billed = 0;
$total_received = 0;
$closing_bal = 0;

if ($selectedId) {
    $stmt = $pdo->prepare("SELECT * FROM parties WHERE id = ? AND company_id = ?");
    $stmt->execute([$selectedId, $company_id]);
    $selectedParty = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($selectedParty) {
        // CALCULATE OPENING BALANCE UP TO $from DATE
        $stmt = $pdo->prepare("
            SELECT
                COALESCE((SELECT SUM(total_amount - paid_amount) FROM sales WHERE party_id = ? AND company_id = ? AND invoice_date < ?),0)
                - COALESCE((SELECT SUM(total_received) FROM payments_in WHERE party_id = ? AND company_id = ? AND payment_date < ?),0)
                - COALESCE((SELECT SUM(total_amount) FROM credit_notes WHERE party_id = ? AND company_id = ? AND return_date < ?),0) AS rec_before,
                COALESCE((SELECT SUM(total_amount - paid_amount) FROM purchases WHERE party_id = ? AND company_id = ? AND bill_date < ?),0)
                - COALESCE((SELECT SUM(total_amount) FROM payments_out WHERE party_id = ? AND company_id = ? AND payment_date < ?),0)
                - COALESCE((SELECT SUM(total_amount) FROM debit_notes WHERE party_id = ? AND company_id = ? AND return_date < ?),0) AS pay_before
        ");
        $stmt->execute([
            $selectedId, $company_id, $from,
            $selectedId, $company_id, $from,
            $selectedId, $company_id, $from,
            $selectedId, $company_id, $from,
            $selectedId, $company_id, $from,
            $selectedId, $company_id, $from
        ]);
        $before = $stmt->fetch(PDO::FETCH_ASSOC);
        $period_opening_bal = (float)$selectedParty['opening_balance'] + (float)$before['rec_before'] - (float)$before['pay_before'];
        
        // FETCH TRANSACTIONS WITHIN DATE RANGE
        $stmt = $pdo->prepare("
            SELECT id,'Sale' AS type,invoice_number AS number,invoice_date AS date,
                   total_amount,paid_amount,(total_amount-paid_amount) AS balance
            FROM sales WHERE party_id=? AND company_id=? AND invoice_date BETWEEN ? AND ?
            UNION ALL
            SELECT id,'Purchase' AS type,bill_number AS number,bill_date AS date,
                   total_amount,paid_amount,(total_amount-paid_amount) AS balance
            FROM purchases WHERE party_id=? AND company_id=? AND bill_date BETWEEN ? AND ?
            UNION ALL
            SELECT id,'Payment-In' AS type,receipt_no AS number,payment_date AS date,
                   total_received AS total_amount,total_received AS paid_amount,0 AS balance
            FROM payments_in WHERE party_id=? AND company_id=? AND payment_date BETWEEN ? AND ?
            UNION ALL
            SELECT id,'Payment-Out' AS type,receipt_no AS number,payment_date AS date,
                   total_amount,total_amount AS paid_amount,0 AS balance
            FROM payments_out WHERE party_id=? AND company_id=? AND payment_date BETWEEN ? AND ?
            UNION ALL
            SELECT id,'Credit Note' AS type,return_no AS number,return_date AS date,
                   total_amount,total_amount AS paid_amount,0 AS balance
            FROM credit_notes WHERE party_id=? AND company_id=? AND return_date BETWEEN ? AND ?
            UNION ALL
            SELECT id,'Debit Note' AS type,return_no AS number,return_date AS date,
                   total_amount,total_amount AS paid_amount,0 AS balance
            FROM debit_notes WHERE party_id=? AND company_id=? AND return_date BETWEEN ? AND ?
            ORDER BY date ASC, id ASC
        ");
        $stmt->execute([
            $selectedId, $company_id, $from, $to,
            $selectedId, $company_id, $from, $to,
            $selectedId, $company_id, $from, $to,
            $selectedId, $company_id, $from, $to,
            $selectedId, $company_id, $from, $to,
            $selectedId, $company_id, $from, $to
        ]);
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // CALCULATE RUNNING BALANCE
        $running_bal = $period_opening_bal;
        
        foreach ($transactions as &$t) {
            $amt = (float)$t['total_amount'];
            $paid = (float)$t['paid_amount'];
            
            if ($t['type'] === 'Sale') {
                $running_bal += ($amt - $paid); // Net impact of the sale minus any amount paid directly
                $total_billed += $amt;
                $total_received += $paid; // Include directly paid amounts in the "Total Received" block
            } elseif ($t['type'] === 'Purchase') {
                $running_bal -= ($amt - $paid);
            } elseif ($t['type'] === 'Payment-In') {
                $running_bal -= $amt;
                $total_received += $amt;
            } elseif ($t['type'] === 'Payment-Out') {
                $running_bal += $amt;
            } elseif ($t['type'] === 'Credit Note') {
                $running_bal -= $amt;
            } elseif ($t['type'] === 'Debit Note') {
                $running_bal += $amt;
            }
            
            $t['running_balance'] = $running_bal;
        }
        unset($t);
        
        $closing_bal = $running_bal;
        $transactions = array_reverse($transactions); // Reverse for UI display (newest top)
    }
}

// ── ICONS ──
function svg($name, $size=18, $color='currentColor') {
    $icons = [
        'search'    => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>',
        'print'     => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'pdf'       => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M9 15v-4m3 4v-2m3 2v-3"/>',
        'csv'       => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><path d="M9 12l2 2 4-4"/>',
        'dots'      => '<circle cx="12" cy="5" r="1.5" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.5" fill="currentColor" stroke="none"/><circle cx="12" cy="19" r="1.5" fill="currentColor" stroke="none"/>',
        'edit'      => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'copy'      => '<rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'trash'     => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/>',
        'payment'   => '<rect x="2" y="5" width="20" height="14" rx="2" ry="2"/><line x1="2" y1="10" x2="22" y2="10"/>',
    ];
    $path = isset($icons[$name]) ? $icons[$name] : '';
    return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="'.htmlspecialchars($color).'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;vertical-align:middle;min-width:'.$size.'px;">'.$path.'</svg>';
}

function mi($href, $icon, $color, $label, $confirmJs='', $target='', $red=false) {
    $textColor = $red ? '#ef4444' : '#334155';
    $onclick = $confirmJs !== '' ? 'event.stopPropagation(); return confirm(\''.addslashes($confirmJs).'\');' : 'event.stopPropagation();';
    $targetAttr = $target !== '' ? ' target="'.htmlspecialchars($target).'"' : '';
    return '<a class="am-item am-safe-item" href="'.htmlspecialchars($href).'"'.$targetAttr.' onclick="'.$onclick.'" style="color:'.$textColor.';">'.svg($icon,16,$color).'<span>'.$label.'</span></a>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Parties — Successworks</title>
    <link href="theme.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link href="app-layout.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <style>
        /* ── LAYOUT ── */
        .party-layout { display:flex !important; flex-direction:row !important; height:calc(100vh - 120px) !important; width: 100% !important; }
        .party-list { width:320px !important; max-width:320px !important; border-right:1px solid var(--border) !important; border-bottom:none !important; display:flex !important; flex-direction:column !important; flex-shrink: 0; background: #fff;}
        .party-detail { flex:1 !important; display:flex !important; flex-direction:column !important; min-width: 0; background: #fff; overflow-y: auto;}

        /* ── TOOLBAR ICON BUTTON ── */
        .tb-btn { flex-shrink:0; width:36px; height:36px; border:1.5px solid #e2e8f0; border-radius:10px; background:#fff; display:flex; align-items:center; justify-content:center; cursor:pointer; color:#475569; transition:all 0.15s; outline:none; }
        .tb-btn:hover, .tb-btn.active { border-color:#2563eb; color:#2563eb; background:#eef4ff; }
        .tb-btn svg { display:block; }

        /* ── PARTY LIST TOOLBAR ── */
        .pl-toolbar { display:flex; align-items:center; gap:7px; padding:8px 10px; border-bottom:1px solid var(--border); background:#fff; position:relative; }
        .pl-search-wrap { flex:1; }
        .pl-search-wrap input { width:100%; border:1.5px solid #e2e8f0; border-radius:8px; padding:7px 12px; font-size:13px; background:#f8fafc; outline:none; box-sizing:border-box; font-family:inherit; }
        .pl-search-wrap input:focus { border-color:#2563eb; background:#fff; }

        /* ── SUMMARY BAR ── */
        .party-summary-bar { display:flex; border-bottom:1px solid #f1f5f9; background:#fafbfc; flex-shrink:0; }
        .psb-item { flex:1; text-align:center; padding:7px 4px; border-right:1px solid #f1f5f9; }
        .psb-item:last-child { border-right:none; }
        .psb-lbl { font-size:9.5px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.3px; }
        .psb-val { font-size:12px; font-weight:800; margin-top:1px; }
        .psb-val.green { color:#16a34a; } .psb-val.red { color:#dc2626; } .psb-val.blue { color:#2563eb; }

        /* ── FILTER BAR (Redesigned Date Range) ── */
        .vy-top-filter-bar { display:flex; align-items:center; gap:12px; flex-wrap:wrap; padding:16px 24px; background:#fff; border-bottom:1px solid var(--border); }
        .vy-select { padding:0 12px; height:42px; border:1px solid #d1d5db; border-radius:6px; font-size:13.5px; color:#334155; font-weight:600; background:#fff; outline:none; cursor:pointer; }
        
        .custom-date-row { display: flex; align-items: center; gap: 10px; }
        .custom-date-row input { height: 42px; border: 1px solid #d1d5db; border-radius: 6px; padding: 0 12px; font-size: 13.5px; font-weight: 600; color: #334155; outline: none; width: 140px; background: #fff;}
        .custom-date-row input:focus { border-color: var(--blue); }
        .custom-date-row .btn-apply { height: 42px; padding: 0 20px; font-weight: 700; background: var(--blue); color: #fff; border: none; border-radius: 6px; cursor: pointer; font-size: 13.5px; transition: 0.15s;}
        .custom-date-row .btn-apply:hover { background: var(--blue-d); }
        .to-lbl { font-size: 11px; font-weight: 800; color: #94a3b8; }

        /* ── STATEMENT HEADER & SUMMARY ── */
        .statement-summary { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 16px; padding: 16px 24px; background: #fff; border-bottom: 1px solid var(--border); }
        .ss-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; box-shadow: 0 1px 2px rgba(0,0,0,0.02); }
        .ss-lbl { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; }
        .ss-val { font-size: 18px; font-weight: 800; color: #0f172a; margin-top: 6px; }
        .ss-val.green { color: #16a34a; }
        .ss-val.red { color: #dc2626; }
        .ss-sub { font-size: 11px; color: #94a3b8; font-weight: 600; margin-top: 4px; }

        /* ── TABLE STYLES (CLEAN & SIMPLE) ── */
        .trans-table-wrap { padding:0; overflow-x:auto; overflow-y:auto; flex:1; min-height:200px; }
        .tbl { width: 100%; border-collapse: collapse; font-family: 'Plus Jakarta Sans', sans-serif; }
        .tbl th { background: #f8fafc; padding: 12px 14px; text-align: left; font-size: 10.5px; text-transform: uppercase; color: #64748b; font-weight: 800; border-bottom: 1px solid var(--border); white-space: nowrap; }
        .tbl td { padding: 14px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; font-size: 13.5px; white-space: nowrap;}
        tr.trans-row:hover { background:#f8fafc; cursor: pointer; }
        
        /* 🚀 COLORFUL PILLS FOR TRANSACTION TYPES */
        .type-badge { display:inline-flex; align-items:center; justify-content:center; padding:5px 12px; border-radius:100px; font-size:11.5px; font-weight:800; text-transform:uppercase; letter-spacing:0.5px; }
        .type-sale { background: #eff6ff; color: #2563eb; }
        .type-purchase { background: #faf5ff; color: #9333ea; }
        .type-paymentin { background: #f0fdf4; color: #16a34a; }
        .type-paymentout { background: #fef2f2; color: #dc2626; }
        .type-creditnote { background: #fffbeb; color: #d97706; }
        .type-debitnote { background: #fdf4ff; color: #c026d3; }

        /* 🚀 MENU SHIELD */
        .col-action { text-align: center !important; width: 64px; }
        .am-wrap { position:relative; display:flex; align-items:center; justify-content:center; width:100%; }
        .am-trigger { background:none; border:none; color:#64748b; cursor:pointer; width:34px; height:34px; display:flex; align-items:center; justify-content:center; border-radius:6px; transition:background 0.15s; padding:0; margin:0 auto; }
        .am-trigger:hover { background:#f1f5f9; color:#0f172a; }
        .am-menu { display:none; position:fixed; z-index:9999; background:#fff; border:1px solid #e8edf3; border-radius:10px; box-shadow:0 8px 24px rgba(0,0,0,0.13); min-width:240px; width:max-content; padding:4px 0; }
        .am-menu.open { display:block; }
        a.am-safe-item, button.am-safe-item { display: flex !important; flex-direction: row !important; align-items: center !important; justify-content: flex-start !important; gap: 12px !important; padding: 10px 16px !important; font-size: 13.5px !important; font-weight: 600 !important; text-decoration: none !important; background: none !important; border: none !important; width: 100% !important; text-align: left !important; cursor: pointer !important; box-sizing: border-box !important; height: auto !important; color:#334155; }
        a.am-safe-item:hover, button.am-safe-item:hover { background: #f8fafc !important; color: #1d4ed8 !important; }
        a.am-safe-item.red { color:#ef4444 !important; }
        a.am-safe-item.red:hover { background:#fef2f2 !important; color:#ef4444 !important; }
        .am-divider { height:1px; background:#f1f5f9; margin:4px 0; }

        /* 🚀 POPUP MODAL FOR DELETE */
        .am-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.45); z-index:999999; align-items:center; justify-content:center; }
        .am-overlay.am-show { display:flex; }
        .am-confirm-box { background:#fff; border-radius:14px; padding:32px 28px 24px; max-width:380px; width:90%; text-align:center; box-shadow:0 20px 60px rgba(0,0,0,.2); }
        .am-confirm-box h3 { margin:0 0 10px; font-size:17px; color:#111; }
        .am-confirm-box p  { margin:0 0 24px; font-size:13px; color:#6b7280; line-height:1.6; }
        .am-confirm-actions { display:flex; gap:12px; justify-content:center; }
        .am-btn-cancel, .am-btn-delete { padding:10px 24px; border-radius:8px; cursor:pointer; font-weight:600; font-size:13px; }
        .am-btn-cancel { border:1px solid #d1d5db; background:#fff; color:#374151; }
        .am-btn-delete { border:none; background:#dc2626; color:#fff; }
        .am-btn-delete:hover { background:#b91c1c; }

        /* 🚀 FLATPICKR CALENDAR FIX (MONTH & YEAR VISIBILITY) 🚀 */
        .flatpickr-calendar { z-index: 99999 !important; font-family: 'Plus Jakarta Sans', sans-serif !important; }
        .flatpickr-current-month { display: flex !important; align-items: center !important; justify-content: center !important; gap: 5px !important; padding: 0 !important; height: 100% !important; }
        .flatpickr-monthDropdown-months {
            appearance: menulist !important; -webkit-appearance: menulist !important;
            background: transparent !important; border: none !important; outline: none !important;
            font-size: 14px !important; font-weight: 700 !important; color: #334155 !important;
            height: auto !important; padding: 2px !important; margin: 0 !important; width: auto !important;
            box-shadow: none !important;
        }
        .flatpickr-current-month .numInputWrapper { width: 6ch !important; display: inline-block !important; }
        .flatpickr-current-month input.cur-year {
            background: transparent !important; border: none !important; outline: none !important;
            font-size: 14px !important; font-weight: 700 !important; color: #334155 !important;
            height: auto !important; padding: 2px !important; margin: 0 !important; box-shadow: none !important;
            display: inline-block !important; width: 100% !important;
        }

        /* PRINT STYLES FOR EXACT PDF MATCH */
        @media print {
            body { background: #fff !important; margin: 0; padding: 0; }
            .sidebar, .topbar, .party-list, .vy-top-filter-bar, .col-action, .am-wrap { display: none !important; }
            .party-detail { width: 100% !important; margin: 0 !important; padding: 0 !important; border: none !important; box-shadow: none !important; overflow: visible !important;}
            .party-detail-hd, .statement-summary { display: none !important; }
            .print-header { display: flex !important; justify-content: space-between; margin-bottom: 20px; font-family: sans-serif;}
            .print-header-left strong { font-size: 14px; }
            .print-header-left span { font-size: 11px; color: #555; }
            .print-header-right { font-size: 11px; color: #555; text-align: right; }
            
            .tbl { border: none !important; width: 100% !important; }
            .tbl th { background: #fcfcfc !important; color: #666 !important; font-size: 9px !important; border-top: 1px solid #eee; border-bottom: 1px solid #eee; padding: 8px !important; }
            .tbl td { font-size: 11px !important; padding: 8px !important; border-bottom: 1px solid #f5f5f5 !important; color: #222 !important;}
            .type-badge { padding: 0 !important; background: none !important; font-size: 11px !important; font-weight: 600 !important; color: #333 !important; }
        }
        
        .print-header { display: none; }

        /* 🚀 Responsive Mobile Layout Fixes */
        @media (max-width: 768px) { 
            .party-layout { flex-direction: column !important; height: auto !important; width: 100% !important; }
            .party-list { width: 100% !important; max-width: 100% !important; max-height: 280px !important; border-right: none !important; border-bottom: 1px solid #e2e8f0 !important; }
            .statement-summary { grid-template-columns: 1fr 1fr; padding: 12px 16px; gap: 10px;}
            
            /* Date Box Stack Fix */
            .vy-top-filter-bar { flex-direction: column !important; align-items: stretch !important; padding: 16px !important; gap: 12px !important;}
            .vy-select { width: 100% !important; }
            
            .custom-date-row { 
                flex-direction: column !important; 
                align-items: stretch !important; 
                width: 100% !important; 
                gap: 10px !important; 
            }
            .custom-date-row .to-lbl { display: none !important; }
            
            /* Flatpickr wrapper fix for mobile */
            .custom-date-row .flatpickr-wrapper { display: block !important; width: 100% !important; }
            .custom-date-row input { width: 100% !important; display: block !important; }
            
            .custom-date-row .btn-apply { width: 100% !important; }

            .export-toolbar { display: flex; flex-direction: row; gap: 8px; width: 100%; }
            .export-btn { flex: 1 !important; justify-content: center !important; padding: 10px 8px !important; }
        }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Parties &gt; Ledger Statement</div>
            <div class="topbar-actions">
                <div style="display:flex; align-items:center; gap:10px;">
                    <a href="party_new.php" class="btn btn-blue" style="text-decoration:none;">+ Add Party</a>
                    <?php if ($selectedParty): ?>
                    <a href="payments_in_list.php?open=1&party_id=<?php echo (int)$selectedParty['id']; ?>" class="btn" style="text-decoration:none; background:#dc2626; color:#fff; border-color:#dc2626;">+ Payment In</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="content" style="padding:0;">
            <div class="party-layout">

                <!-- ══ LEFT: PARTY LIST ══ -->
                <div class="party-list">
                    <div class="pl-toolbar">
                        <div class="pl-search-wrap">
                            <input type="text" id="partySearchInput" placeholder="Search Party Name" oninput="applyPartyFilter()" autocomplete="off">
                        </div>
                    </div>

                    <div class="party-summary-bar">
                        <div class="psb-item"><div class="psb-lbl">To Receive</div><div class="psb-val green" id="summReceive">₹ <?php echo number_format($totalReceivable,0); ?></div></div>
                        <div class="psb-item"><div class="psb-lbl">To Pay</div><div class="psb-val red" id="summPay">₹ <?php echo number_format($totalPayable,0); ?></div></div>
                        <div class="psb-item"><div class="psb-lbl">Parties</div><div class="psb-val blue" id="summCount"><?php echo count($parties); ?></div></div>
                    </div>

                    <div class="party-thead" style="display:flex; justify-content:space-between; padding:12px 16px; font-size:11px; color:var(--muted); font-weight:600; text-transform:uppercase; border-bottom:1px solid var(--border); background:#f8fafc;">
                        <span>Party Name</span><span>Balance</span>
                    </div>

                    <div class="party-rows" id="partyRows" style="flex:1; overflow-y:auto;">
                        <?php if (empty($parties)): ?>
                            <div style="padding: 20px; text-align:center; color:var(--muted); font-size: 13px;">No parties yet. Click "+ Add Party".</div>
                        <?php endif; ?>
                        <?php foreach ($parties as $p):
                            $net   = $p['net'];
                            $isActive = ($p['id'] == $selectedId);
                        ?>
                        <a href="parties.php?party_id=<?php echo $p['id']; ?>&preset=<?php echo $preset; ?>&from=<?php echo $from; ?>&to=<?php echo $to; ?>"
                           class="party-row <?php echo $isActive ? 'active' : ''; ?>"
                           data-name="<?php echo strtolower(htmlspecialchars($p['party_name'])); ?>"
                           style="display:flex; justify-content:space-between; align-items:center; padding:14px 16px; cursor:pointer; border-bottom:1px solid #f1f5f9; font-size:13px; text-decoration:none; color:var(--text); font-weight:500; <?php echo $isActive ? 'background:#eff6ff; border-left:3px solid var(--blue); padding-left:13px; font-weight:600;' : ''; ?>">
                            <span><?php echo htmlspecialchars($p['party_name']); ?></span>
                            <div style="display:flex; align-items:center; gap:8px;">
                                <span class="<?php echo $net < 0 ? 'amt-red' : ($net > 0 ? 'amt-green' : ''); ?>" style="<?php echo $net < 0 ? 'color:var(--red);font-weight:600;' : ($net > 0 ? 'color:var(--green);font-weight:600;' : ''); ?>">
                                    <?php echo $net == 0 ? '<span style="color:#94a3b8">—</span>' : '₹ '.number_format(abs($net),2); ?>
                                </span>
                                <button type="button" class="btn-dots" onclick="openPartyMenu(event, <?php echo $p['id']; ?>)" style="background:none; border:none; font-size:18px; color:#94a3b8; cursor:pointer; padding:0 4px; line-height: 1;">⋮</button>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- ══ RIGHT: PARTY DETAIL / LEDGER STATEMENT ══ -->
                <div class="party-detail" id="printableArea">
                    <?php if ($selectedParty): ?>

                        <!-- 🚀 REDESIGNED FILTER BAR (Date boxes ALWAYS VISIBLE, perfectly stacked on mobile) -->
                        <form method="GET" class="vy-top-filter-bar">
                            <input type="hidden" name="party_id" value="<?php echo $selectedId; ?>">
                            
                            <select name="preset" class="vy-select" onchange="this.form.submit();" style="width:140px;">
                                <option value="this_month" <?php echo $preset==='this_month'?'selected':''; ?>>This Month</option>
                                <option value="last_month" <?php echo $preset==='last_month'?'selected':''; ?>>Last Month</option>
                                <option value="this_quarter" <?php echo $preset==='this_quarter'?'selected':''; ?>>This Quarter</option>
                                <option value="this_year" <?php echo $preset==='this_year'?'selected':''; ?>>This Year</option>
                                <option value="custom" <?php echo $preset==='custom'?'selected':''; ?>>Custom Dates</option>
                            </select>
                            
                            <!-- Custom Date Row (always shows, native styling without grey blocks) -->
                            <div id="customDateRow" class="custom-date-row">
                                <input type="date" name="from" value="<?php echo $from; ?>" placeholder="From Date">
                                <span class="to-lbl">TO</span>
                                <input type="date" name="to" value="<?php echo $to; ?>" placeholder="To Date">
                                <button type="submit" name="apply_dates" value="1" class="btn-apply">Apply</button>
                            </div>

                            <!-- Export Toolbar -->
                            <div class="export-toolbar" style="margin-left: auto;">
                                <button type="button" class="export-btn export-btn-excel" onclick="exportPartyCSV()"><i class="ph ph-file-csv ic" style="color:#16a34a"></i><span>Excel</span></button>
                                <button type="button" class="export-btn export-btn-print" onclick="window.print()"><i class="ph ph-printer ic" style="color:#475569"></i><span>Print</span></button>
                                <button type="button" class="export-btn export-btn-pdf" onclick="window.print()" style="background:#fef2f2; border-color:#fca5a5; color:#dc2626;"><i class="ph ph-file-pdf ic" style="color:#dc2626"></i><span>PDF Download</span></button>
                            </div>
                        </form>

                        <!-- PRINT-ONLY HEADER (Matches PDF perfectly) -->
                        <div class="print-header">
                            <div class="print-header-left">
                                <div style="font-size:10px; color:#666; margin-bottom: 2px;">Party name: <strong style="color:#000; font-size:12px;"><?php echo htmlspecialchars($selectedParty['party_name']); ?></strong></div>
                                <span>Contact no.: <?php echo htmlspecialchars($selectedParty['phone_number'] ?: '-'); ?></span>
                            </div>
                            <div class="print-header-right">
                                Duration: From <?php echo date('d/m/Y', strtotime($from)); ?> to <?php echo date('d/m/Y', strtotime($to)); ?>
                            </div>
                        </div>

                        <!-- WEB HEADER -->
                        <div class="party-detail-hd" style="padding: 24px; border-bottom: 1px solid var(--border); background: #fff;">
                            <div style="display:flex; align-items:center; gap:14px; margin-bottom: 6px;">
                                <div class="pd-name" style="margin:0; font-size: 20px; font-weight: 700; color: var(--text);"><?php echo htmlspecialchars($selectedParty['party_name']); ?></div>
                                <button type="button" class="btn-dots" onclick="openPartyMenu(event, <?php echo $selectedParty['id']; ?>)" style="background:none; border:none; font-size:24px; color:#64748b; cursor:pointer; padding: 0;">⋮</button>
                            </div>
                            
                            <div class="pd-meta" style="display: flex; gap: 40px; flex-wrap: wrap;">
                                <div class="pd-meta-item">
                                    <div class="lbl" style="font-size: 11px; color: var(--muted); text-transform: uppercase; font-weight: 600; margin-bottom: 4px;">Phone Number</div>
                                    <div class="val" style="font-size: 13.5px; font-weight: 500; color: var(--text);"><?php echo htmlspecialchars($selectedParty['phone_number'] ?: '—'); ?></div>
                                </div>
                                <div class="pd-meta-item">
                                    <div class="lbl" style="font-size: 11px; color: var(--muted); text-transform: uppercase; font-weight: 600; margin-bottom: 4px;">Billing Address</div>
                                    <div class="val" style="font-size: 13.5px; font-weight: 500; color: var(--text);"><?php echo htmlspecialchars($selectedParty['billing_address'] ?: '—'); ?></div>
                                </div>
                                <?php if($selectedParty['gstin']): ?>
                                <div class="pd-meta-item">
                                    <div class="lbl" style="font-size: 11px; color: var(--muted); text-transform: uppercase; font-weight: 600; margin-bottom: 4px;">GSTIN</div>
                                    <div class="val" style="font-size: 13.5px; font-weight: 500; color: var(--text);"><?php echo htmlspecialchars($selectedParty['gstin']); ?></div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- 🚀 STATEMENT SUMMARY CARDS -->
                        <div class="statement-summary">
                            <div class="ss-card">
                                <div class="ss-lbl">Opening Balance</div>
                                <div class="ss-val">₹ <?php echo number_format(abs($period_opening_bal), 2); ?></div>
                                <div class="ss-sub"><?php echo $period_opening_bal >= 0 ? '(You Receive)' : '(You Pay)'; ?></div>
                            </div>
                            <div class="ss-card">
                                <div class="ss-lbl">Total Billed</div>
                                <div class="ss-val green">+ ₹ <?php echo number_format($total_billed, 2); ?></div>
                                <div class="ss-sub">Total Sales</div>
                            </div>
                            <div class="ss-card">
                                <div class="ss-lbl">Total Received</div>
                                <div class="ss-val red">- ₹ <?php echo number_format($total_received, 2); ?></div>
                                <div class="ss-sub">Total Payment-In</div>
                            </div>
                            <div class="ss-card" style="background: <?php echo $closing_bal >= 0 ? '#f0fdf4' : '#fef2f2'; ?>; border-color: <?php echo $closing_bal >= 0 ? '#bbf7d0' : '#fecaca'; ?>;">
                                <div class="ss-lbl" style="color: <?php echo $closing_bal >= 0 ? '#166534' : '#991b1b'; ?>;">Closing Balance</div>
                                <div class="ss-val <?php echo $closing_bal >= 0 ? 'green' : 'red'; ?>">₹ <?php echo number_format(abs($closing_bal), 2); ?></div>
                                <div class="ss-sub" style="color: <?php echo $closing_bal >= 0 ? '#16a34a' : '#dc2626'; ?>;"><?php echo $closing_bal >= 0 ? 'They Owe You' : 'You Owe Them'; ?></div>
                            </div>
                        </div>

                        <!-- 🚀 CLEAN & SIMPLE LEDGER TABLE -->
                        <div class="trans-table-wrap">
                            <table class="tbl" id="transTable">
                                <thead>
                                    <tr>
                                        <th>TYPE</th>
                                        <th>NUMBER</th>
                                        <th>DATE</th>
                                        <th style="text-align:right;">TOTAL</th>
                                        <th style="text-align:right;">BALANCE</th>
                                        <th class="col-action no-export"></th>
                                    </tr>
                                </thead>
                                <tbody id="transBody">
                                
                                <!-- OPENING BALANCE ROW -->
                                <tr>
                                    <td><span class="type-badge" style="background:#f1f5f9; color:#475569;">Opening Bal</span></td>
                                    <td style="color: #64748b;">—</td>
                                    <td style="color: #64748b; font-weight: 500;"><?php echo date('d/m/Y', strtotime($from)); ?></td>
                                    <td style="text-align:right; color:#64748b;">—</td>
                                    <td style="text-align:right; font-weight: 700; color: <?php echo $period_opening_bal >= 0 ? '#16a34a' : '#dc2626'; ?>;">
                                        ₹<?php echo number_format(abs($period_opening_bal), 2); ?>
                                    </td>
                                    <td class="no-export"></td>
                                </tr>

                                <?php if (!empty($transactions)): foreach ($transactions as $t):
                                    $type = $t['type']; $id = $t['id'];
                                    $editUrl=$printUrl=$dupUrl=$previewUrl='#';
                                    $delType = '';
                                    
                                    if ($type==='Sale') {
                                        $editUrl="sale_invoice_new.php?id=$id";
                                        $printUrl=$previewUrl="invoice_print.php?id=$id";
                                        $delType = 'sale';
                                    } elseif ($type==='Purchase') {
                                        $editUrl="purchase_new.php?id=$id";
                                        $printUrl=$previewUrl="purchase_print.php?id=$id";
                                        $delType = 'purchase';
                                    } elseif ($type==='Payment-In') {
                                        $editUrl="save_payment_in.php?id=$id";
                                        $delType = 'payment_in';
                                    } elseif ($type==='Payment-Out') {
                                        $editUrl="payment_out_new.php?id=$id";
                                        $delType = 'payment_out';
                                    } elseif ($type==='Credit Note') {
                                        $editUrl="credit_note_new.php?id=$id";
                                        $printUrl=$previewUrl="credit_note_print.php?id=$id";
                                        $delType = 'credit_note';
                                    } elseif ($type==='Debit Note') {
                                        $editUrl="debit_note_new.php?id=$id";
                                        $printUrl=$previewUrl="debit_note_print.php?id=$id";
                                        $delType = 'debit_note';
                                    }
                                    
                                    $menuId = 'am-'.preg_replace('/[^a-z0-9]/','',strtolower($type)).$id;
                                    $typeCssClass = 'type-' . strtolower(str_replace([' ', '-'], '', $type));
                                ?>
                                <tr class="trans-row clickable" onclick="window.location.href='<?php echo htmlspecialchars($editUrl, ENT_QUOTES); ?>'">
                                    
                                    <!-- Colored Type Pill -->
                                    <td>
                                        <span class="type-badge <?php echo $typeCssClass; ?>">
                                            <?php echo $type; ?>
                                        </span>
                                    </td>
                                    
                                    <td style="color: #64748b; font-weight: 600;"><?php echo htmlspecialchars($t['number']?:'—'); ?></td>
                                    <td style="color: #64748b; font-weight: 500;"><?php echo date('d/m/Y',strtotime($t['date'])); ?></td>
                                    
                                    <td style="text-align:right; color:#334155; font-weight: 600;">₹<?php echo number_format($t['total_amount'], 2); ?></td>
                                    
                                    <!-- 🚀 FIXED: Actual Running Balance Output Here -->
                                    <td style="text-align:right; font-weight: 700; color: <?php echo ((float)$t['running_balance'] >= 0) ? '#16a34a' : '#dc2626'; ?>;">
                                        ₹<?php echo number_format(abs($t['running_balance']), 2); ?>
                                    </td>
                                    
                                    <td class="col-action no-export" onclick="event.stopPropagation();">
                                        <div class="am-wrap">
                                            <button class="am-trigger" onclick="toggleAmMenu('<?php echo $menuId;?>',event)" title="Actions"><?php echo svg('dots',18); ?></button>
                                            <?php
                                            echo '<div class="am-menu" id="'.$menuId.'">';
                                            echo mi($editUrl,'edit','#3b82f6','View / Edit');
                                            
                                            if ($previewUrl!=='#') {
                                                echo mi($printUrl,'print','#10b981','Print','','_blank');
                                            }
                                            if ($type==='Sale') {
                                                echo mi("payments_in_list.php?open=1&party_id=$selectedId",'payment','#16a34a','Receive Payment');
                                            }
                                            
                                            echo '<div class="am-divider"></div>';
                                            echo "<button class='am-safe-item red' onclick=\"event.stopPropagation(); confirmDelete({$id}, '{$delType}');\" style=\"width:100%; border:none; background:none; cursor:pointer; text-align:left;\">" . svg('trash',16,'#ef4444') . "<span>Delete</span></button>";
                                            echo '</div>';
                                            ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>

                    <?php else: ?>
                        <div class="empty-state" style="padding: 40px; text-align:center; color:var(--muted); font-size: 14px;">Select a party from the list, or add a new one.</div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- 🚀 DELETE CONFIRMATION MODAL -->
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

<!-- 🚀 UNIVERSAL 3-DOT PARTY MENU -->
<div id="partyActionMenu" style="display:none; position:fixed; background:#fff; border:1px solid #e2e8f0; border-radius:8px; box-shadow:0 10px 25px rgba(0,0,0,0.1); width:130px; z-index:999999; overflow:hidden;">
    <a href="#" id="editPartyLink" style="display:flex; align-items:center; gap:8px; padding:10px 14px; color:#1e293b; text-decoration:none; font-size:13px; font-weight:600; border-bottom:1px solid #f1f5f9; transition:background 0.2s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='none'">✏️ Edit</a>
    <a href="#" id="deletePartyLink" style="display:flex; align-items:center; gap:8px; padding:10px 14px; color:#dc2626; text-decoration:none; font-size:13px; font-weight:600; transition:background 0.2s;" onmouseover="this.style.background='#fef2f2'" onmouseout="this.style.background='none'">🗑️ Delete</a>
</div>

<script>
// 🚀 FORCE FLAT PICKR FOR PERFECT DD/MM/YYYY
document.addEventListener("DOMContentLoaded", function() {
    if (typeof flatpickr !== 'undefined') {
        flatpickr("input[type='date']", {
            dateFormat: "Y-m-d",
            altInput: true,
            altFormat: "d/m/Y",
            disableMobile: true // Forces flatpickr UI on mobile (blocks native mm/dd/yyyy spinner)
        });
    }
});

// ── PARTY FILTER ──
function applyPartyFilter(){
    var q=document.getElementById('partySearchInput').value.toLowerCase().trim();
    var rows=document.querySelectorAll('#partyRows .party-row');
    rows.forEach(function(row){
        var name=row.dataset.name||'', show=true;
        if(q&&!name.includes(q)) show=false;
        row.style.display=show?'flex':'none';
    });
}

// ── 3-DOT MENU FOR TRANSACTIONS ──
function toggleAmMenu(menuId,e){
    e.stopPropagation();
    e.preventDefault();
    var trigger = e.currentTarget || e.target.closest('.am-trigger');
    document.querySelectorAll('.am-menu.open').forEach(function(m){ if(m.id!==menuId) m.classList.remove('open'); });
    var menu = document.getElementById(menuId);
    if(!menu) return;

    var willOpen = !menu.classList.contains('open');
    menu.classList.toggle('open');

    if (willOpen && trigger) {
        menu.style.visibility = 'hidden';
        menu.style.left = '0px';
        menu.style.top = '0px';

        var btnRect  = trigger.getBoundingClientRect();
        var menuRect = menu.getBoundingClientRect();
        var vw = window.innerWidth;
        var vh = window.innerHeight;
        var margin = 8;

        var top  = btnRect.bottom + 4;
        var left = btnRect.right - menuRect.width;

        if (left + menuRect.width > vw - margin) left = vw - menuRect.width - margin;
        if (left < margin) left = margin;
        if (top + menuRect.height > vh - margin) {
            top = btnRect.top - menuRect.height - 4;
            if (top < margin) top = margin;
        }

        menu.style.top = top + 'px';
        menu.style.left = left + 'px';
        menu.style.visibility = 'visible';
    }
}

// 🚀 3-DOT MENU FOR PARTIES
function openPartyMenu(e, partyId) {
    e.preventDefault();
    e.stopPropagation(); 
    const menu = document.getElementById('partyActionMenu');
    
    if (menu.style.display === 'block' && menu.dataset.pid == partyId) {
        menu.style.display = 'none';
        return;
    }

    document.getElementById('editPartyLink').href = 'party_new.php?id=' + partyId;
    document.getElementById('deletePartyLink').onclick = function(ev) {
        ev.preventDefault();
        confirmDelete(partyId, 'party');
        menu.style.display = 'none';
    };

    const rect = e.target.getBoundingClientRect();
    menu.style.display = 'block';
    menu.style.left = (rect.left - 100) + 'px';
    menu.style.top = (rect.bottom + 4) + 'px';
    menu.dataset.pid = partyId;
}

// ── SECURE DELETE AJAX SCRIPT ──
let _delId = null, _delType = null;

function confirmDelete(id, type) {
    _delId = id; 
    _delType = type;
    document.getElementById('amOverlay').classList.add('am-show');
    document.querySelectorAll('.am-menu.open').forEach(m => m.classList.remove('open'));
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
            if (_delType === 'party') {
                window.location.href = 'parties.php';
            } else {
                location.reload(); 
            }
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

window.addEventListener('scroll', function(){
    if (!document.querySelector('.am-menu.open')) return;
    document.querySelectorAll('.am-menu.open').forEach(function(m){ m.classList.remove('open'); });
}, {capture: true, passive: true});

window.addEventListener('resize', function(){
    document.querySelectorAll('.am-menu.open').forEach(function(m){ m.classList.remove('open'); });
});

document.addEventListener('click',function(e){
    if(!e.target.closest('.am-wrap')){
        document.querySelectorAll('.am-menu.open').forEach(m=>m.classList.remove('open'));
    }
    if(!e.target.closest('.btn-dots')){
        var pm = document.getElementById('partyActionMenu');
        if(pm) pm.style.display = 'none';
    }
});

// ── EXCEL EXPORT (UPDATED DECIMAL FIX) ──
function exportPartyCSV(){
    var party=<?php echo json_encode($selectedParty?$selectedParty['party_name']:'Party'); ?>;
    var rows=document.querySelectorAll('#transBody tr');
    if(!rows.length){alert('No transactions to export.');return;}
    var lines=['"Type","Number","Date","Total Amount","Running Balance"'];
    
    rows.forEach(function(row){
        if(row.style.display==='none' || !row.classList.contains('trans-row')) return;
        var cells=row.querySelectorAll('td');
        var type = cells[0]?cells[0].textContent.trim():'';
        var ref  = cells[1]?cells[1].textContent.trim():'';
        var date = cells[2]?cells[2].textContent.trim():'';
        var tot  = cells[3]?cells[3].textContent.trim().replace(/[^\d.-]/g, ''):'0';
        var bal  = cells[4]?cells[4].textContent.trim().replace(/[^\d.-]/g, ''):'0';
        
        lines.push('"'+type+'","'+ref+'","'+date+'",'+tot+','+bal);
    });
    
    var csv='\uFEFF'+lines.join('\r\n');
    var blob=new Blob([csv],{type:'text/csv;charset=utf-8;'});
    var a=document.createElement('a');
    a.href=URL.createObjectURL(blob);
    a.download='Statement_'+party.replace(/\s+/g,'_')+'.csv';
    document.body.appendChild(a); a.click(); document.body.removeChild(a);
}
</script>
<script>
// ══════════════════════════════════════════════════════════
// Keyboard navigation for the party/item switcher sidebar on this
// page (Up/Down moves between parties or items, Enter opens the
// highlighted one). Scoped to .party-row only — deliberately does
// NOT touch the transaction table on the right; that stays
// mouse/tap-only on this page by design.
// Ignored while focus is inside a text input/search box.
// ══════════════════════════════════════════════════════════
(function () {
    function getRows() {
        var rows = document.querySelectorAll('.party-row');
        return Array.prototype.filter.call(rows, function (r) {
            return r.offsetParent !== null; // only visible rows (respects search filtering)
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

    // Start the highlight on whichever party/item is already active
    // (the one currently shown in the detail panel), so the first
    // arrow press moves from there rather than jumping to the top.
    function initialIndex(rows) {
        for (var i = 0; i < rows.length; i++) {
            if (rows[i].classList.contains('active')) return i;
        }
        return -1;
    }

    document.addEventListener('keydown', function (e) {
        var tag = (document.activeElement && document.activeElement.tagName) || '';
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;

        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp' && e.key !== 'Enter') return;

        var rows = getRows();
        if (!rows.length) return;

        if (activeIndex === -1) activeIndex = initialIndex(rows);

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
            rows[activeIndex].click(); // follows the <a href> like a normal click
        }
    });
})();
</script>
<style>
.party-row.kb-row-active { outline: 2px solid #001a40; outline-offset: -2px; }
</style>

</body>
</html>