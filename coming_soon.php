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

$activePage = 'sale';
$module = $_GET['module'] ?? 'This Module';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?php echo htmlspecialchars($module); ?> — Successworks</title>
<link href="theme.css?v=20260715" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime(__DIR__ . '/app-layout.css'); ?>" rel="stylesheet">
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar"><div class="topbar-title"><?php echo htmlspecialchars($module); ?></div></div>
        <div class="content">
            <div class="card" style="text-align:center;padding:60px 24px;">
                <div style="font-size:2.5rem;margin-bottom:12px;">🚧</div>
                <div style="font-size:16px;font-weight:700;margin-bottom:8px;"><?php echo htmlspecialchars($module); ?> — Coming Soon</div>
                <div style="font-size:12.5px;color:var(--muted);max-width:400px;margin:0 auto;">
                    This module is being built next. Sale Invoices is fully working right now — check that out in the meantime!
                </div>
                <a href="sales_list.php" class="btn btn-blue" style="margin-top:20px;display:inline-flex;">Go to Sale Invoices</a>
            </div>
        </div>
    </div>
</div>
</body>
</html>