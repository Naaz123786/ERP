<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('inventory');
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
$activePage = 'inventory';

// Ensure table for Godown transfers exists
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS `godown_transfers` (
      `id` INT AUTO_INCREMENT PRIMARY KEY,
      `company_id` INT NOT NULL,
      `transfer_no` VARCHAR(50) NOT NULL,
      `transfer_date` DATE NOT NULL,
      `from_godown` VARCHAR(100) NOT NULL,
      `to_godown` VARCHAR(100) NOT NULL,
      `item_id` INT NOT NULL,
      `item_name` VARCHAR(150) NOT NULL,
      `qty` DECIMAL(10,2) NOT NULL,
      `unit` VARCHAR(20) DEFAULT 'PCS',
      `status` ENUM('completed','in_transit') DEFAULT 'completed',
      `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $e) {}

$successMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_transfer') {
    $tNo = trim($_POST['transfer_no']);
    $tDate = $_POST['transfer_date'];
    $fromG = trim($_POST['from_godown']);
    $toG = trim($_POST['to_godown']);
    $itmId = (int)$_POST['item_id'];
    $itmName = trim($_POST['item_name']);
    $qty = (float)$_POST['qty'];
    $unit = trim($_POST['unit'] ?: 'PCS');

    if ($itmId > 0 && $qty > 0 && $fromG !== $toG) {
        $stmtT = $pdo->prepare("INSERT INTO godown_transfers (company_id, transfer_no, transfer_date, from_godown, to_godown, item_id, item_name, qty, unit) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmtT->execute([$company_id, $tNo, $tDate, $fromG, $toG, $itmId, $itmName, $qty, $unit]);
        $successMsg = "Stock Transfer #" . htmlspecialchars($tNo) . " recorded from $fromG to $toG!";
    }
}

// Fetch items
$stmtItems = $pdo->prepare("SELECT id, item_name, unit, opening_qty FROM items WHERE company_id = ? ORDER BY item_name ASC");
$stmtItems->execute([$company_id]);
$items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

// Fetch recent transfers
$stmtTrans = $pdo->prepare("SELECT * FROM godown_transfers WHERE company_id = ? ORDER BY id DESC LIMIT 15");
$stmtTrans->execute([$company_id]);
$transfers = $stmtTrans->fetchAll(PDO::FETCH_ASSOC);

$godowns = ['Main Warehouse / Central Godown', 'Retail Store Front', 'Secondary Storage Facility', 'Branch Office Depot'];
$nextTransferNo = 'GT-' . sprintf('%04d', count($transfers) + 1);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Multi-Godown Stock Transfer — ERP SOFTWARE v4.0 PRO</title>
    <link href="theme.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link href="app-layout.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .gd-wrapper { padding: 24px; max-width: 1200px; margin: 0 auto; }
        .gd-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); padding: 24px; margin-bottom: 24px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .stat-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; text-align: center; }
        .stat-val { font-size: 28px; font-weight: 800; color: #2563eb; margin-top: 6px; }
        .stat-lbl { font-size: 13px; font-weight: 600; color: #64748b; text-transform: uppercase; }
        .table-custom { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .table-custom th { background: #f1f5f9; color: #475569; font-size: 12px; font-weight: 700; text-transform: uppercase; padding: 12px 16px; border-bottom: 2px solid #cbd5e1; text-align: left; }
        .table-custom td { padding: 14px 16px; font-size: 13.5px; border-bottom: 1px solid #e2e8f0; }
        .badge-completed { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; font-weight: 700; font-size: 11px; padding: 4px 8px; border-radius: 6px; }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Inventory &gt; Multi-Warehouse & Godown Stock Transfer</div>
            <div class="topbar-actions">
                <a href="items_list.php" class="btn btn-outline">← Master Items List</a>
            </div>
        </div>

        <div class="content">
            <div class="gd-wrapper">
                
                <?php if ($successMsg): ?>
                    <div style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #16a34a; padding: 14px 20px; border-radius: 10px; font-weight: 700; margin-bottom: 20px;">
                        <i class="fas fa-check-circle me-1"></i> <?php echo $successMsg; ?>
                    </div>
                <?php endif; ?>

                <!-- BANNER -->
                <div class="gd-card" style="background: linear-gradient(135deg, #7c3aed, #6d28d9); color: white;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                        <div>
                            <h2 style="margin: 0 0 8px 0; font-size: 22px; font-weight: 800;"><i class="fas fa-warehouse me-2" style="color: #c4b5fd;"></i> Multi-Godown & Warehouse Stock Transfer</h2>
                            <p style="margin: 0; color: #ddd6fe; font-size: 14px;">Transfer inventory seamlessly across warehouses, retail stores, and godowns with real-time stock balances.</p>
                        </div>
                        <button onclick="document.getElementById('transferForm').scrollIntoView({behavior:'smooth'})" class="btn" style="background: #a78bfa; color: white; font-weight: 700; border: none; padding: 12px 20px; border-radius: 10px; cursor: pointer;">
                            <i class="fas fa-arrow-right-arrow-left me-1"></i> New Inter-Godown Transfer
                        </button>
                    </div>
                </div>

                <!-- METRICS -->
                <div class="grid-3" style="margin-bottom: 24px;">
                    <div class="stat-box">
                        <div class="stat-lbl"><i class="fas fa-building me-1"></i> Active Godowns / Locations</div>
                        <div class="stat-val" style="color: #7c3aed;"><?php echo count($godowns); ?></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-lbl"><i class="fas fa-boxes-stacked me-1"></i> Total Products</div>
                        <div class="stat-val" style="color: #2563eb;"><?php echo count($items); ?></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-lbl"><i class="fas fa-right-left me-1"></i> Total Transfers Logged</div>
                        <div class="stat-val" style="color: #16a34a;"><?php echo count($transfers); ?></div>
                    </div>
                </div>

                <!-- NEW TRANSFER FORM -->
                <div class="gd-card" id="transferForm">
                    <h3 style="margin-top: 0; font-size: 16px; font-weight: 800; color: #0f172a;"><i class="fas fa-truck-moving me-2" style="color: #7c3aed;"></i> Create Inter-Godown Stock Transfer Entry</h3>
                    <form method="POST" action="godown_transfer.php">
                        <input type="hidden" name="action" value="save_transfer">

                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                            <div>
                                <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">Transfer Memo No.</label>
                                <input type="text" name="transfer_no" value="<?php echo htmlspecialchars($nextTransferNo); ?>" required class="vyapar-input" style="width:100%; border:1px solid #cbd5e1; padding:10px; border-radius:8px; font-weight:700; color:#7c3aed;">
                            </div>
                            <div>
                                <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">Transfer Date</label>
                                <input type="date" name="transfer_date" value="<?php echo date('Y-m-d'); ?>" required class="vyapar-input" style="width:100%; border:1px solid #cbd5e1; padding:10px; border-radius:8px;">
                            </div>
                            <div>
                                <label style="font-size: 12px; font-weight: 700; color: #64748b; display: block; margin-bottom: 6px;">Select Product</label>
                                <select name="item_id" class="vyapar-input" required style="width:100%; border:1px solid #cbd5e1; padding:10px; border-radius:8px;" onchange="
                                    const opt = this.options[this.selectedIndex];
                                    this.form.item_name.value = opt.text.split(' (')[0];
                                    this.form.unit.value = opt.dataset.unit || 'PCS';
                                ">
                                    <option value="">Select Item</option>
                                    <?php foreach ($items as $it): ?>
                                        <option value="<?php echo $it['id']; ?>" data-unit="<?php echo htmlspecialchars($it['unit']?:'PCS'); ?>">
                                            <?php echo htmlspecialchars($it['item_name']); ?> (Bal: <?php echo (float)$it['opening_qty']; ?> <?php echo htmlspecialchars($it['unit']?:'PCS'); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="hidden" name="item_name" value="">
                                <input type="hidden" name="unit" value="PCS">
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin-bottom: 16px; background: #fdf4ff; padding: 16px; border-radius: 12px; border: 1px solid #f5d0fe;">
                            <div>
                                <label style="font-size: 12px; font-weight: 800; color: #dc2626; display: block; margin-bottom: 6px;">SOURCE GODOWN (OUTWARD)</label>
                                <select name="from_godown" class="vyapar-input" required style="width:100%; border:1.5px solid #fca5a5; padding:10px; border-radius:8px; font-weight:700;">
                                    <?php foreach ($godowns as $g): ?>
                                        <option value="<?php echo htmlspecialchars($g); ?>"><?php echo htmlspecialchars($g); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label style="font-size: 12px; font-weight: 800; color: #16a34a; display: block; margin-bottom: 6px;">DESTINATION GODOWN (INWARD)</label>
                                <select name="to_godown" class="vyapar-input" required style="width:100%; border:1.5px solid #86efac; padding:10px; border-radius:8px; font-weight:700;">
                                    <?php foreach (array_reverse($godowns) as $g): ?>
                                        <option value="<?php echo htmlspecialchars($g); ?>"><?php echo htmlspecialchars($g); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label style="font-size: 12px; font-weight: 800; color: #7c3aed; display: block; margin-bottom: 6px;">TRANSFER QUANTITY</label>
                                <input type="number" step="0.01" name="qty" placeholder="e.g. 50" required class="vyapar-input" style="width:100%; border:1.5px solid #c4b5fd; padding:10px; border-radius:8px; font-weight:800; font-size:16px;">
                            </div>
                        </div>

                        <div style="text-align: right;">
                            <button type="submit" class="btn" style="background: #7c3aed; color: white; font-weight: 800; border: none; padding: 12px 28px; border-radius: 8px; cursor: pointer; font-size: 14px;">
                                <i class="fas fa-check-double me-1"></i> Post Stock Transfer
                            </button>
                        </div>
                    </form>
                </div>

                <!-- TRANSFERS REGISTER -->
                <div class="gd-card">
                    <h3 style="margin-top: 0; font-size: 16px; font-weight: 800; color: #0f172a;"><i class="fas fa-list-check me-2" style="color: #7c3aed;"></i> Stock Transfer Register</h3>
                    <div style="overflow-x: auto;">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Memo No</th>
                                    <th>Date</th>
                                    <th>Product Name</th>
                                    <th>From Godown</th>
                                    <th>To Godown</th>
                                    <th>Qty Transferred</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($transfers)): ?>
                                    <tr><td colspan="7" style="text-align: center; color: #94a3b8; padding: 24px;">No inter-godown transfers recorded yet.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($transfers as $tr): ?>
                                    <tr>
                                        <td style="font-weight: 700; color: #7c3aed;"><?php echo htmlspecialchars($tr['transfer_no']); ?></td>
                                        <td><?php echo date('d M Y', strtotime($tr['transfer_date'])); ?></td>
                                        <td style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($tr['item_name']); ?></td>
                                        <td style="color: #dc2626; font-weight: 600;"><?php echo htmlspecialchars($tr['from_godown']); ?></td>
                                        <td style="color: #16a34a; font-weight: 600;"><?php echo htmlspecialchars($tr['to_godown']); ?></td>
                                        <td style="font-weight: 800; color: #2563eb;"><?php echo (float)$tr['qty']; ?> <?php echo htmlspecialchars($tr['unit']?:'PCS'); ?></td>
                                        <td><span class="badge-completed">TRANSFERRED</span></td>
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
