<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('sale');
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
if (!isset($_SESSION['company_id'])) {
    header("Location: select_company.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$activePage = 'sale';

// Ensure table exists for recurring invoice schedules
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `recurring_schedules` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `company_id` INT NOT NULL,
      `party_id` INT NOT NULL,
      `party_name` VARCHAR(150) NOT NULL,
      `billing_cycle` ENUM('weekly','monthly','quarterly','yearly') DEFAULT 'monthly',
      `amount` DECIMAL(10,2) NOT NULL,
      `next_invoice_date` DATE NOT NULL,
      `status` ENUM('active','paused','cancelled') DEFAULT 'active',
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $e) {}

// Handle new schedule submission
$successMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_schedule') {
    $pId = (int)$_POST['party_id'];
    $pName = trim($_POST['party_name']);
    $cycle = $_POST['billing_cycle'];
    $amt = (float)$_POST['amount'];
    $nextDate = $_POST['next_invoice_date'];

    if ($pId > 0 && $amt > 0 && !empty($nextDate)) {
        $stmtIns = $pdo->prepare("INSERT INTO recurring_schedules (company_id, party_id, party_name, billing_cycle, amount, next_invoice_date) VALUES (?, ?, ?, ?, ?, ?)");
        $stmtIns->execute([$company_id, $pId, $pName, $cycle, $amt, $nextDate]);
        $successMsg = "Recurring invoice schedule successfully created!";
    }
}

// Fetch all active recurring schedules
$stmtSchedules = $pdo->prepare("SELECT * FROM recurring_schedules WHERE company_id = ? ORDER BY next_invoice_date ASC");
$stmtSchedules->execute([$company_id]);
$schedules = $stmtSchedules->fetchAll(PDO::FETCH_ASSOC);

// Fetch parties for select dropdown
$stmtParties = $pdo->prepare("SELECT id, party_name FROM parties WHERE company_id = ? ORDER BY party_name ASC");
$stmtParties->execute([$company_id]);
$parties = $stmtParties->fetchAll(PDO::FETCH_ASSOC);

// Calculate subscription MRR stats
$mrr = 0;
$activeCount = 0;
foreach ($schedules as $s) {
    if ($s['status'] === 'active') {
        $activeCount++;
        $amt = (float)$s['amount'];
        if ($s['billing_cycle'] === 'monthly') $mrr += $amt;
        elseif ($s['billing_cycle'] === 'weekly') $mrr += ($amt * 4);
        elseif ($s['billing_cycle'] === 'yearly') $mrr += ($amt / 12);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Automated Recurring Billing & Subscriptions — ERP SOFTWARE v4.0 PRO</title>
    <link href="theme.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link href="app-layout.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .rec-wrapper { padding: 24px; max-width: 1200px; margin: 0 auto; }
        .rec-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); padding: 24px; margin-bottom: 24px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .stat-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; text-align: center; }
        .stat-val { font-size: 28px; font-weight: 800; color: #2563eb; margin-top: 6px; }
        .stat-lbl { font-size: 13px; font-weight: 600; color: #64748b; text-transform: uppercase; }
        .table-custom { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .table-custom th { background: #f1f5f9; color: #475569; font-size: 12px; font-weight: 700; text-transform: uppercase; padding: 12px 16px; border-bottom: 2px solid #cbd5e1; text-align: left; }
        .table-custom td { padding: 14px 16px; font-size: 13.5px; border-bottom: 1px solid #e2e8f0; }
        .badge-active { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; font-weight: 700; font-size: 11px; padding: 4px 8px; border-radius: 6px; }
        .badge-paused { background: #fffbeb; color: #d97706; border: 1px solid #fef3c7; font-weight: 700; font-size: 11px; padding: 4px 8px; border-radius: 6px; }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Recurring Billing & Subscription Auto-Pilot</div>
            <div class="topbar-actions">
                <a href="sales_list.php" class="btn btn-outline">← Sales Invoices</a>
            </div>
        </div>

        <div class="content">
            <div class="rec-wrapper">
                
                <?php if ($successMsg): ?>
                    <div style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #16a34a; padding: 14px 20px; border-radius: 10px; font-weight: 700; margin-bottom: 20px;">
                        <i class="fas fa-check-circle me-1"></i> <?php echo $successMsg; ?>
                    </div>
                <?php endif; ?>

                <!-- BANNER -->
                <div class="rec-card" style="background: linear-gradient(135deg, #0284c7, #0369a1); color: white;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                        <div>
                            <h2 style="margin: 0 0 8px 0; font-size: 22px; font-weight: 800;"><i class="fas fa-arrows-rotate me-2" style="color: #7dd3fc;"></i> Automated Recurring Billing Engine</h2>
                            <p style="margin: 0; color: #bae6fd; font-size: 14px;">Automatically generates weekly, monthly, and annual subscription invoices with WhatsApp payment links.</p>
                        </div>
                        <button onclick="document.getElementById('newScheduleForm').scrollIntoView({behavior:'smooth'})" class="btn" style="background: #38bdf8; color: white; font-weight: 700; border: none; padding: 12px 20px; border-radius: 10px; cursor: pointer;">
                            <i class="fas fa-plus me-1"></i> New Subscription Schedule
                        </button>
                    </div>
                </div>

                <!-- METRICS -->
                <div class="grid-3" style="margin-bottom: 24px;">
                    <div class="stat-box">
                        <div class="stat-lbl"><i class="fas fa-chart-pie me-1"></i> Est. Monthly Recurring Revenue (MRR)</div>
                        <div class="stat-val" style="color: #0284c7;">₹<?php echo number_format($mrr, 2); ?></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-lbl"><i class="fas fa-user-check me-1"></i> Active Subscriptions</div>
                        <div class="stat-val" style="color: #16a34a;"><?php echo $activeCount; ?></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-lbl"><i class="fas fa-calendar-check me-1"></i> Total Schedules</div>
                        <div class="stat-val" style="color: #9333ea;"><?php echo count($schedules); ?></div>
                    </div>
                </div>

                <!-- NEW SCHEDULE FORM -->
                <div class="rec-card" id="newScheduleForm">
                    <h3 style="margin-top: 0; font-size: 16px; font-weight: 800; color: #0f172a;"><i class="fas fa-calendar-plus me-2" style="color: #0284c7;"></i> Create New Recurring Invoice Schedule</h3>
                    <form method="POST" action="recurring_billing.php">
                        <input type="hidden" name="action" value="add_schedule">
                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px; margin-top: 16px;">
                            <div>
                                <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">Customer Party</label>
                                <select name="party_id" class="vyapar-input" required style="width:100%; border:1px solid #cbd5e1; padding:10px; border-radius:8px;" onchange="this.form.party_name.value = this.options[this.selectedIndex].text">
                                    <option value="">Select Customer</option>
                                    <?php foreach ($parties as $p): ?>
                                        <option value="<?php echo $p['id']; ?>"><?php echo htmlspecialchars($p['party_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="hidden" name="party_name" value="">
                            </div>
                            <div>
                                <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">Billing Frequency</label>
                                <select name="billing_cycle" class="vyapar-input" style="width:100%; border:1px solid #cbd5e1; padding:10px; border-radius:8px;">
                                    <option value="monthly">Monthly Cycle</option>
                                    <option value="weekly">Weekly Cycle</option>
                                    <option value="quarterly">Quarterly Cycle</option>
                                    <option value="yearly">Annual Cycle</option>
                                </select>
                            </div>
                            <div>
                                <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">Invoice Amount (₹)</label>
                                <input type="number" step="0.01" name="amount" placeholder="e.g. 5000" class="vyapar-input" required style="width:100%; border:1px solid #cbd5e1; padding:10px; border-radius:8px;">
                            </div>
                            <div>
                                <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">First Invoice Date</label>
                                <input type="date" name="next_invoice_date" value="<?php echo date('Y-m-d'); ?>" class="vyapar-input" required style="width:100%; border:1px solid #cbd5e1; padding:10px; border-radius:8px;">
                            </div>
                        </div>
                        <div style="margin-top: 16px; text-align: right;">
                            <button type="submit" class="btn" style="background: #0284c7; color: white; font-weight: 700; border: none; padding: 10px 24px; border-radius: 8px; cursor: pointer;">
                                <i class="fas fa-floppy-disk me-1"></i> Save Schedule
                            </button>
                        </div>
                    </form>
                </div>

                <!-- SCHEDULES TABLE -->
                <div class="rec-card">
                    <h3 style="margin-top: 0; font-size: 16px; font-weight: 800; color: #0f172a;"><i class="fas fa-list-check me-2" style="color: #16a34a;"></i> Active Subscription Schedules</h3>
                    <div style="overflow-x: auto;">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Customer Party</th>
                                    <th>Cycle</th>
                                    <th>Recurring Amount</th>
                                    <th>Next Run Date</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($schedules)): ?>
                                    <tr><td colspan="6" style="text-align: center; color: #94a3b8; padding: 24px;">No recurring billing schedules found. Create one above.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($schedules as $s): ?>
                                    <tr>
                                        <td style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($s['party_name']); ?></td>
                                        <td style="text-transform: capitalize; font-weight: 600; color: #0284c7;"><?php echo htmlspecialchars($s['billing_cycle']); ?></td>
                                        <td style="font-weight: 700; color: #16a34a;">₹<?php echo number_format($s['amount'], 2); ?></td>
                                        <td style="font-weight: 700; color: #2563eb;"><?php echo date('d M Y', strtotime($s['next_invoice_date'])); ?></td>
                                        <td>
                                            <?php if ($s['status'] === 'active'): ?>
                                                <span class="badge-active">ACTIVE</span>
                                            <?php else: ?>
                                                <span class="badge-paused">PAUSED</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="sale_invoice_new.php?ai_voice=1&party_id=<?php echo $s['party_id']; ?>&party_name=<?php echo urlencode($s['party_name']); ?>&rate=<?php echo $s['amount']; ?>&item_name=<?php echo urlencode(ucfirst($s['billing_cycle']).' Subscription'); ?>" class="btn" style="background:#f0fdf4; color:#16a34a; border:1px solid #bbf7d0; font-weight:700; font-size:12px; padding:6px 12px; text-decoration:none; border-radius:6px;">
                                                <i class="fas fa-play me-1"></i> Generate Invoice Now
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
</body>
</html>
