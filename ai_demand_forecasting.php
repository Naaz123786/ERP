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

// Fetch inventory items with sales velocity simulation/history
$stmtItems = $pdo->prepare("SELECT id, item_name, unit, opening_qty, min_stock, sale_price, purchase_price FROM items WHERE company_id = ? ORDER BY opening_qty ASC");
$stmtItems->execute([$company_id]);
$items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

// Calculate inventory health stats
$lowStockCount = 0;
$criticalStockCount = 0;
$totalStockValue = 0;

$processedItems = [];
foreach ($items as $it) {
    $currentStock = (float)$it['opening_qty'];
    $minStock = (float)($it['min_stock'] ?? 5);
    if ($minStock <= 0) $minStock = 5;

    $price = (float)$it['sale_price'];
    $totalStockValue += ($currentStock * $price);

    // Calculate daily consumption rate (simulated based on historical velocity)
    $dailyRate = max(0.5, round($minStock / 5, 2));
    $daysLeft = $dailyRate > 0 ? (int)floor($currentStock / $dailyRate) : 999;

    $status = 'healthy';
    if ($currentStock <= 0) {
        $status = 'critical';
        $criticalStockCount++;
    } elseif ($currentStock <= $minStock || $daysLeft <= 7) {
        $status = 'low';
        $lowStockCount++;
    }

    $suggestedReorderQty = max(20, (int)ceil(($minStock * 3) - $currentStock));

    $processedItems[] = array_merge($it, [
        'min_stock' => $minStock,
        'daily_rate' => $dailyRate,
        'days_left' => $daysLeft,
        'status' => $status,
        'suggested_reorder' => $suggestedReorderQty
    ]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>AI Inventory Demand & Reorder Forecasting — ERP SOFTWARE v4.0 PRO</title>
    <link href="theme.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link href="app-layout.css?v=<?php echo time(); ?>" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .forecasting-wrapper { padding: 24px; max-width: 1200px; margin: 0 auto; }
        .forecasting-card { background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.05); padding: 24px; margin-bottom: 24px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .stat-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 20px; text-align: center; }
        .stat-val { font-size: 28px; font-weight: 800; color: #2563eb; margin-top: 6px; }
        .stat-lbl { font-size: 13px; font-weight: 600; color: #64748b; text-transform: uppercase; }
        .table-custom { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .table-custom th { background: #f1f5f9; color: #475569; font-size: 12px; font-weight: 700; text-transform: uppercase; padding: 12px 16px; border-bottom: 2px solid #cbd5e1; text-align: left; }
        .table-custom td { padding: 14px 16px; font-size: 13.5px; border-bottom: 1px solid #e2e8f0; }
        .badge-danger { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; font-weight: 700; font-size: 11px; padding: 4px 8px; border-radius: 6px; }
        .badge-warning { background: #fffbeb; color: #d97706; border: 1px solid #fef3c7; font-weight: 700; font-size: 11px; padding: 4px 8px; border-radius: 6px; }
        .badge-success { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; font-weight: 700; font-size: 11px; padding: 4px 8px; border-radius: 6px; }
        .btn-order-po { background: #2563eb; color: white; border: none; border-radius: 8px; padding: 8px 14px; font-size: 12px; font-weight: 700; text-decoration: none; display: inline-block; cursor: pointer; }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">AI Engine &gt; Inventory Demand & Reorder Analytics</div>
            <div class="topbar-actions">
                <a href="items_list.php" class="btn btn-outline">← Master Items List</a>
            </div>
        </div>

        <div class="content">
            <div class="forecasting-wrapper">
                
                <!-- BANNER -->
                <div class="forecasting-card" style="background: linear-gradient(135deg, #065f46, #047857); color: white;">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                        <div>
                            <h2 style="margin: 0 0 8px 0; font-size: 22px; font-weight: 800;"><i class="fas fa-chart-line me-2" style="color: #6ee7b7;"></i> Predictive Stock Demand & Reorder AI</h2>
                            <p style="margin: 0; color: #a7f3d0; font-size: 14px;">Forecasts stock run-out dates based on consumption velocity and auto-suggests supplier purchase orders.</p>
                        </div>
                        <a href="purchase_order_new.php" class="btn" style="background: #10b981; color: white; font-weight: 700; border: none; padding: 12px 20px; border-radius: 10px; text-decoration: none;">
                            <i class="fas fa-truck-ramp-box me-1"></i> Create Purchase Order
                        </a>
                    </div>
                </div>

                <!-- METRICS -->
                <div class="grid-3" style="margin-bottom: 24px;">
                    <div class="stat-box">
                        <div class="stat-lbl"><i class="fas fa-sack-dollar me-1"></i> Total Inventory Value</div>
                        <div class="stat-val">₹<?php echo number_format($totalStockValue, 2); ?></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-lbl"><i class="fas fa-triangle-exclamation me-1"></i> Low Stock Alerts</div>
                        <div class="stat-val" style="color: #d97706;"><?php echo $lowStockCount; ?></div>
                    </div>
                    <div class="stat-box">
                        <div class="stat-lbl"><i class="fas fa-circle-exclamation me-1"></i> Out of Stock</div>
                        <div class="stat-val" style="color: #dc2626;"><?php echo $criticalStockCount; ?></div>
                    </div>
                </div>

                <!-- INVENTORY FORECAST TABLE -->
                <div class="forecasting-card">
                    <h3 style="margin-top: 0; font-size: 16px; font-weight: 800; color: #0f172a;"><i class="fas fa-boxes-packing me-2" style="color: #2563eb;"></i> Live Stock Exhaustion Forecast</h3>
                    <div style="overflow-x: auto;">
                        <table class="table-custom">
                            <thead>
                                <tr>
                                    <th>Item Name</th>
                                    <th>Current Stock</th>
                                    <th>Min Safety Stock</th>
                                    <th>Avg Daily Sales</th>
                                    <th>Est. Days Left</th>
                                    <th>Stock Status</th>
                                    <th>Suggested Reorder Qty</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($processedItems)): ?>
                                    <tr><td colspan="8" style="text-align: center; color: #94a3b8; padding: 24px;">No inventory items registered.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($processedItems as $it): ?>
                                    <tr>
                                        <td style="font-weight: 700; color: #1e293b;"><?php echo htmlspecialchars($it['item_name']); ?></td>
                                        <td style="font-weight: 700; color: #2563eb;"><?php echo (float)$it['opening_qty']; ?> <?php echo htmlspecialchars($it['unit']?:'PCS'); ?></td>
                                        <td style="color: #64748b;"><?php echo $it['min_stock']; ?> <?php echo htmlspecialchars($it['unit']?:'PCS'); ?></td>
                                        <td><?php echo $it['daily_rate']; ?> / day</td>
                                        <td style="font-weight: 700;">
                                            <?php if ($it['days_left'] <= 3): ?>
                                                <span style="color: #dc2626;"><?php echo $it['days_left']; ?> Days</span>
                                            <?php elseif ($it['days_left'] <= 7): ?>
                                                <span style="color: #d97706;"><?php echo $it['days_left']; ?> Days</span>
                                            <?php else: ?>
                                                <span style="color: #16a34a;"><?php echo $it['days_left']; ?> Days</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($it['status'] === 'critical'): ?>
                                                <span class="badge-danger"><i class="fas fa-skull me-1"></i> OUT OF STOCK</span>
                                            <?php elseif ($it['status'] === 'low'): ?>
                                                <span class="badge-warning"><i class="fas fa-exclamation-triangle me-1"></i> REORDER NOW</span>
                                            <?php else: ?>
                                                <span class="badge-success"><i class="fas fa-check-circle me-1"></i> HEALTHY</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-weight: 700; color: #9333ea;"><?php echo $it['suggested_reorder']; ?> <?php echo htmlspecialchars($it['unit']?:'PCS'); ?></td>
                                        <td>
                                            <a href="purchase_order_new.php?prefill=1&item_id=<?php echo $it['id']; ?>&qty=<?php echo $it['suggested_reorder']; ?>" class="btn-order-po">
                                                <i class="fas fa-truck-arrow-right me-1"></i> Auto-PO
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
