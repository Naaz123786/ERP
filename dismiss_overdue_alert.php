<?php
/*
====================================================================
 DISMISS OVERDUE PAYMENT ALERT — records that this user dismissed
 the popup for today, so overdue_payment_alert_compute.php skips
 showing it again until tomorrow (or until a new party newly
 becomes overdue, which recomputes $overdueParties fresh each day).
====================================================================
 Called via fetch() from the Dismiss button in
 overdue_payment_alert_render.php. Session-only — no DB table
 needed, no schema changes.
*/
session_start();

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo 'Not logged in';
    exit();
}

$company_id = $_SESSION['company_id'] ?? '0';
$opaDismissKey = 'opa_dismissed_' . $company_id . '_' . date('Y-m-d');
$_SESSION[$opaDismissKey] = true;

echo 'OK';
