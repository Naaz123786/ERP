<?php
/*
====================================================================
 OVERDUE PAYMENT ALERT — computation only (no HTML output here)
====================================================================
 Included from dashboard.php's PHP logic section, right after
 $topDebtors/$topCreditors are built. Produces $overdueParties,
 which overdue_payment_alert_render.php then displays after <body>.

 Reuses the SAME receivable numbers dashboard.php already computed
 in $allDebtors (opening_balance + sales - payments_in - credit_notes),
 so amounts here always match the rest of the dashboard. Adds one
 more check: how many days ago the party's OLDEST unpaid sale
 invoice was raised. 30+ days (see $OVERDUE_DAYS) = flagged.
====================================================================
*/

$OVERDUE_DAYS = 30; // 1 month overdue — the real production threshold (was left at 0 for testing, which showed every unpaid invoice regardless of age)

$overdueParties = [];

// 🚀 Don't recompute/reshow the popup if this user already dismissed it
// today for this company — dismiss_overdue_alert.php (called by the
// Dismiss button) sets this session key. Resets naturally each day, and
// is per-company so switching companies doesn't hide a real alert there.
$opaDismissKey = 'opa_dismissed_' . ($company_id ?? '0') . '_' . date('Y-m-d');
if (!empty($_SESSION[$opaDismissKey])) {
    return;
}

// Clean a raw phone number into WhatsApp's required format: digits only,
// with country code, no leading zeros/spaces/dashes/plus sign.
// Assumes India (+91) when the number doesn't already start with a
// recognizable country code and is 10 digits long — adjust if you also
// have international parties.
function opa_format_whatsapp_number($raw) {
    if (empty($raw)) return null;
    $digits = preg_replace('/\D/', '', $raw); // strip everything but digits
    if (strlen($digits) === 10) {
        return '91' . $digits; // bare 10-digit Indian mobile
    }
    if (strlen($digits) === 11 && $digits[0] === '0') {
        return '91' . substr($digits, 1); // leading 0 + 10 digits
    }
    if (strlen($digits) === 12 && substr($digits, 0, 2) === '91') {
        return $digits; // already has country code
    }
    if (strlen($digits) >= 10) {
        return $digits; // fallback: assume it already includes a country code
    }
    return null; // too short to be a usable number
}

if (!empty($allDebtors) && isset($pdo, $company_id)) {
    $debtorNames = array_column($allDebtors, 'party_name');
    $placeholders = implode(',', array_fill(0, count($debtorNames), '?'));

    $oldestStmt = $pdo->prepare("
        SELECT p.party_name, p.phone_number,
               MIN(s.invoice_date) AS oldest_unpaid_date,
               COUNT(s.id) AS unpaid_invoice_count
        FROM sales s
        INNER JOIN parties p ON p.id = s.party_id
        WHERE s.company_id = ?
          AND (s.total_amount - s.paid_amount) > 0.005
          AND p.party_name IN ($placeholders)
        GROUP BY p.party_name, p.phone_number
    ");
    $oldestStmt->execute(array_merge([$company_id], $debtorNames));
    $oldestByParty = [];
    foreach ($oldestStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $oldestByParty[$row['party_name']] = $row;
    }

    $today = strtotime(date('Y-m-d'));
    foreach ($allDebtors as $debtor) {
        $meta = $oldestByParty[$debtor['party_name']] ?? null;
        if (!$meta || empty($meta['oldest_unpaid_date'])) continue;

        $daysAgo = (int)(($today - strtotime($meta['oldest_unpaid_date'])) / 86400);
        if ($daysAgo >= $OVERDUE_DAYS) {
            $overdueParties[] = [
                'party_name' => $debtor['party_name'],
                'due' => $debtor['due'],
                'phone_number' => $meta['phone_number'],
                'whatsapp_number' => opa_format_whatsapp_number($meta['phone_number']),
                'days_ago' => $daysAgo,
                'invoice_count' => $meta['unpaid_invoice_count'],
            ];
        }
    }

    usort($overdueParties, function($a, $b) { return $b['days_ago'] <=> $a['days_ago']; });
}