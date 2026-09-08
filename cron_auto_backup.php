<?php
// ══════════════════════════════════════════════════════════
// AUTO-BACKUP CRON ENTRY POINT
//
// Runs the daily/weekly auto-backup for every company whose
// schedule is due. Designed to be called two ways:
//
//   1) Real server cron (recommended, if your hosting supports it):
//      In cPanel → Advanced → Cron Jobs, add a job that runs
//      once a day, e.g. at 3:00 AM, with this command
//      (replace the path with your actual account path):
//
//        php /home/USERNAME/public_html/cron_auto_backup.php YOUR_SECRET_HERE
//
//      If your host only allows a URL-based cron ("wget"/"curl"
//      cron), use this URL instead:
//
//        https://app.successworks.in/cron_auto_backup.php?key=YOUR_SECRET_HERE
//
//   2) If you have no cron access at all, you don't need to call
//      this file yourself — dashboard.php already triggers the
//      same backup logic automatically for whichever company a
//      user is logged into, once per day, the next time they log
//      in. This file is only needed for guaranteed daily backups
//      even on days nobody opens the app.
//
// SECURITY: change AUTO_BACKUP_SECRET below to your own random
// string before relying on the URL-based trigger — anyone who
// knows the URL and secret can trigger a backup run (harmless,
// but there's no reason to leave it open).
// ══════════════════════════════════════════════════════════

define('AUTO_BACKUP_SECRET', 'change-this-to-your-own-secret-CB93x1');

$providedKey = $argv[1] ?? ($_GET['key'] ?? null);
if ($providedKey !== AUTO_BACKUP_SECRET) {
    http_response_code(403);
    echo "Forbidden — invalid or missing key.\n";
    exit();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/includes/run_auto_backup.php';

header('Content-Type: text/plain');

$stmt = $pdo->query("SELECT id FROM companies");
$companies = $stmt->fetchAll(PDO::FETCH_COLUMN);

$ran = 0;
$skipped = 0;
$failed = 0;

foreach ($companies as $companyId) {
    $companyId = (int)$companyId;
    if (!ab_is_due($pdo, $companyId)) {
        $skipped++;
        continue;
    }
    $result = ab_run_for_company($pdo, $companyId);
    if ($result['success']) {
        $ran++;
        echo "Company #$companyId: backed up -> {$result['file']}\n";
    } else {
        $failed++;
        echo "Company #$companyId: FAILED -> {$result['error']}\n";
    }
}

echo "\nDone. Ran: $ran, Skipped (not due): $skipped, Failed: $failed.\n";
