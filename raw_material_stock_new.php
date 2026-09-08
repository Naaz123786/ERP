<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('production');
require_once 'db.php';

// Prevent browser/mobile cache from ever serving a stale version of this page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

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
$activePage = 'raw_material_stock';

// ── EDIT MODE — load existing raw material item if item_id is provided ──
$editMode = false;
$existingItem = null;
if (isset($_GET['item_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ? AND company_id = ?");
    $stmt->execute([(int)$_GET['item_id'], $company_id]);
    $existingItem = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($existingItem) {
        $editMode = true;
    }
}

// ── FETCH DEPARTMENTS ──
$stmt = $pdo->prepare("SELECT id, department_name FROM departments WHERE company_id = ? ORDER BY department_name ASC");
$stmt->execute([$company_id]);
$allDepartments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── FETCH CATEGORIES ──
$stmt = $pdo->prepare("SELECT category_name FROM categories WHERE company_id = ? ORDER BY category_name ASC");
$stmt->execute([$company_id]);
$customCategories = $stmt->fetchAll(PDO::FETCH_COLUMN);
$builtInCategories = ['Raw Material', 'Yarn', 'Fabric', 'Chemicals', 'Packing', 'Other'];
$allCategories = array_unique(array_merge($builtInCategories, $customCategories));

// Auto-generate next code
$stmt = $pdo->prepare("SELECT COUNT(*) FROM items WHERE company_id = ?");
$stmt->execute([$company_id]);
$nextCodeNum = $stmt->fetchColumn() + 1;
$nextCode = 'RM' . str_pad($nextCodeNum, 4, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?php echo $editMode ? 'Edit Raw Material' : 'Add Raw Material'; ?> — Successworks</title>
<link href="theme.css?v=<?php echo filemtime('theme.css'); ?>" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime('app-layout.css'); ?>" rel="stylesheet">
<style>
    .item-page{max-width:1000px;margin:0 auto;background:#fff;border:1px solid var(--border);border-radius:10px;overflow:hidden;}
    .item-page-hd{display:flex;align-items:center;padding:14px 24px;border-bottom:1px solid var(--border);}
    .item-page-hd h2{font-size:16px;font-weight:800;margin:0;}
    .item-page-body{padding:22px 24px;}
    .item-page-footer{display:flex;justify-content:flex-end;gap:12px;padding:16px 24px;border-top:1px solid var(--border);background:#fff;}

    .item-form-row{display:grid;grid-template-columns:1fr 1fr 200px 1fr;gap:14px;align-items:end;margin-bottom:18px;}
    .assign-code-btn{background:#eef2fa;color:var(--blue);border:1px solid var(--border);border-radius:6px;padding:8px 14px;font-size:11.5px;font-weight:600;cursor:pointer;white-space:nowrap;}
    .add-img-link{color:var(--blue);font-size:12.5px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:6px;white-space:nowrap;}
    .select-unit-btn{background:#eef2fa;color:var(--blue);border:1px solid var(--border);border-radius:6px;padding:8px 14px;font-size:12.5px;font-weight:600;cursor:pointer;width:100%;}

    .price-section-title{font-size:14px;font-weight:700;color:var(--text);margin-bottom:14px;}
    .price-fields-row{display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;}
    .fi-group{display:flex;}
    .fi-group input{
        border:none !important;
        border-bottom:1.5px solid #d8dfec !important;
        border-radius:0 !important;
        background:transparent !important;
        flex:1 1 0 !important;
        min-width:80px !important;
        width:auto !important;
        padding:8px 2px;
        font-size:14px;
        min-height:38px;
        box-sizing:border-box;
    }
    .fi-group input:focus{border-bottom-color:var(--blue) !important;box-shadow:none !important;}
    .fi-group select{
        border:none !important;
        border-bottom:1.5px solid #d8dfec !important;
        border-radius:0 !important;
        background:transparent !important;
        width:110px !important;
        padding:8px 2px;
        font-size:13px;
        color:var(--muted);
        cursor:pointer;
        min-height:38px;
        box-sizing:border-box;
    }
    .mfg{margin-bottom:16px;}
    .mfg label{display:block;font-size:11px;font-weight:600;color:var(--muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:6px;}
    .mfg input,.mfg select{width:100%;border:1px solid var(--border);border-radius:6px;padding:8px 12px;font-size:13.5px;box-sizing:border-box;}
    .mfg input:focus,.mfg select:focus{border-color:var(--blue);outline:none;}
    .stock-row{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;margin-bottom:14px;}

    @media(max-width:768px){
        .item-form-row{grid-template-columns:1fr;}
        .price-fields-row{grid-template-columns:1fr;}
        .stock-row{grid-template-columns:1fr;}
    }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title"><?php echo $editMode ? 'Edit Raw Material' : 'Add Raw Material'; ?></div>
            <div class="topbar-actions">
                <a href="raw_material_stock.php" class="btn btn-outline" style="text-decoration:none;">← Back to List</a>
            </div>
        </div>
        <div class="content">
            <form action="add_item.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="item_type" value="raw_material">
                <input type="hidden" name="return_to" value="raw_material_stock">
                <?php if ($editMode): ?>
                    <input type="hidden" name="item_id" value="<?php echo $existingItem['id']; ?>">
                <?php endif; ?>

                <div class="item-page">
                    <div class="item-page-hd">
                        <h2><?php echo $editMode ? 'Edit Raw Material' : 'Add Raw Material'; ?></h2>
                    </div>

                    <div class="item-page-body">
                        <!-- Top details row -->
                        <div class="item-form-row">
                            <div class="mfg" style="margin:0;">
                                <label>Raw Material Name *</label>
                                <input type="text" name="item_name" id="itemName" required
                                       placeholder="e.g. Cotton Thread / Dye Color"
                                       value="<?php echo htmlspecialchars($existingItem['item_name'] ?? ''); ?>"
                                       autocomplete="off">
                            </div>
                            <div class="mfg" style="margin:0;">
                                <label>Category</label>
                                <select name="category">
                                    <option value="">Select Category</option>
                                    <?php foreach ($allCategories as $cat): ?>
                                        <option value="<?php echo htmlspecialchars($cat); ?>" <?php echo (isset($existingItem['category']) && $existingItem['category'] === $cat) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mfg" style="margin:0;">
                                <label>Material Code</label>
                                <div style="display:flex;gap:6px;">
                                    <input type="text" name="item_code" id="itemCode" placeholder="RM0001"
                                           value="<?php echo htmlspecialchars($existingItem['item_code'] ?? ''); ?>">
                                    <button type="button" class="assign-code-btn" onclick="document.getElementById('itemCode').value='<?php echo $nextCode; ?>'">Assign Code</button>
                                </div>
                            </div>
                            <div class="mfg" style="margin:0;">
                                <label>Department</label>
                                <select name="department_id">
                                    <option value="">None (General Raw Material)</option>
                                    <?php foreach ($allDepartments as $dept): ?>
                                        <option value="<?php echo $dept['id']; ?>" <?php echo (isset($existingItem['department_id']) && (int)$existingItem['department_id'] === (int)$dept['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($dept['department_name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Secondary details row -->
                        <div class="item-form-row" style="grid-template-columns:1fr 1fr 1fr;">
                            <div class="mfg" style="margin:0;">
                                <label>HSN / SAC Code</label>
                                <input type="text" name="hsn_code" placeholder="e.g. 5205"
                                       value="<?php echo htmlspecialchars($existingItem['hsn_code'] ?? ''); ?>">
                            </div>
                            <div class="mfg" style="margin:0;">
                                <label>Measuring Unit</label>
                                <select name="unit" required>
                                    <?php
                                    $units = ['PCS', 'KG', 'MTR', 'BAGS', 'ROL', 'BND', 'LTR', 'BOX', 'NONE'];
                                    $currUnit = $existingItem['unit'] ?? 'PCS';
                                    foreach ($units as $u):
                                    ?>
                                        <option value="<?php echo $u; ?>" <?php echo ($currUnit === $u) ? 'selected' : ''; ?>><?php echo $u; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mfg" style="margin:0;">
                                <label>Material Image</label>
                                <input type="file" name="item_image" accept="image/*">
                            </div>
                        </div>

                        <hr style="border:none;border-top:1px solid #f1f5f9;margin:24px 0;">

                        <!-- Sale Price Section -->
                        <div class="price-section">
                            <div class="price-section-title">Sale Price</div>
                            <div class="price-fields-row">
                                <div>
                                    <div class="mfg">
                                        <label>Sale Price</label>
                                        <div class="fi-group">
                                            <input type="number" step="0.01" name="sale_price" placeholder="0.00"
                                                   value="<?php echo htmlspecialchars($existingItem['sale_price'] ?? ''); ?>">
                                            <select name="sale_price_tax_type">
                                                <option <?php echo (isset($existingItem['sale_price_tax_type']) && $existingItem['sale_price_tax_type']==='Without Tax') ? 'selected':''; ?>>Without Tax</option>
                                                <option <?php echo (isset($existingItem['sale_price_tax_type']) && $existingItem['sale_price_tax_type']==='With Tax') ? 'selected':''; ?>>With Tax</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <div class="mfg">
                                        <label>Disc. On Sale Price</label>
                                        <div class="fi-group">
                                            <input type="number" step="0.01" name="discount_on_sale" placeholder="0.00"
                                                   value="<?php echo htmlspecialchars($existingItem['discount_on_sale'] ?? ''); ?>">
                                            <select name="discount_type">
                                                <option value="Percentage" <?php echo (isset($existingItem['discount_type']) && $existingItem['discount_type']==='Percentage') ? 'selected':''; ?>>Percentage</option>
                                                <option value="Amount" <?php echo (isset($existingItem['discount_type']) && $existingItem['discount_type']==='Amount') ? 'selected':''; ?>>Amount</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div id="wholesaleRow" style="<?php echo !empty($existingItem['wholesale_price']) ? 'display:block;' : 'display:none;'; ?>margin-bottom:14px;">
                                <div class="mfg" style="max-width:300px;">
                                    <label>Wholesale Price</label>
                                    <input type="number" step="0.01" name="wholesale_price" placeholder="0.00"
                                           value="<?php echo htmlspecialchars($existingItem['wholesale_price'] ?? ''); ?>">
                                </div>
                            </div>
                            <div style="margin-bottom:14px;">
                                <a href="javascript:void(0)" id="addWholesaleBtn" onclick="document.getElementById('wholesaleRow').style.display='block';this.style.display='none';" style="<?php echo !empty($existingItem['wholesale_price']) ? 'display:none;' : 'display:inline-block;'; ?>color:var(--blue);font-size:13px;font-weight:600;text-decoration:none;">+ Add Wholesale Price</a>
                            </div>
                        </div>

                        <hr style="border:none;border-top:1px solid #f1f5f9;margin:24px 0;">

                        <!-- Pricing Section -->
                        <div class="price-section">
                            <div class="price-section-title">Purchase Price & Taxes</div>
                            <div class="price-fields-row">
                                <div>
                                    <div class="mfg">
                                        <label>Purchase Price (Cost per Unit)</label>
                                        <div class="fi-group">
                                            <input type="number" step="0.01" name="purchase_price" placeholder="0.00"
                                                   value="<?php echo htmlspecialchars($existingItem['purchase_price'] ?? ''); ?>">
                                            <select name="purchase_price_tax_type">
                                                <option <?php echo (isset($existingItem['purchase_price_tax_type']) && $existingItem['purchase_price_tax_type']==='Without Tax') ? 'selected':''; ?>>Without Tax</option>
                                                <option <?php echo (isset($existingItem['purchase_price_tax_type']) && $existingItem['purchase_price_tax_type']==='With Tax') ? 'selected':''; ?>>With Tax</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <div class="mfg">
                                        <label>Tax Rate</label>
                                        <select name="tax_rate">
                                            <?php
                                            $taxRates = ['None','IGST@0%','GST@0%','IGST@5%','GST@5%','IGST@12%','GST@12%','IGST@18%','GST@18%','IGST@28%','GST@28%'];
                                            $currTax = $existingItem['tax_rate'] ?? 'None';
                                            foreach ($taxRates as $tr):
                                            ?>
                                                <option value="<?php echo $tr; ?>" <?php echo ($currTax === $tr) ? 'selected' : ''; ?>><?php echo $tr; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr style="border:none;border-top:1px solid #f1f5f9;margin:24px 0;">

                        <!-- Stock Section -->
                        <div class="price-section-title">Stock Details</div>
                        <div class="stock-row">
                            <div class="mfg">
                                <label><?php echo $editMode ? 'Add / Adjust Stock' : 'Opening Quantity'; ?></label>
                                <input type="number" step="0.01" name="opening_qty" placeholder="0.00" value="">
                            </div>
                            <div class="mfg">
                                <label>At Price (Cost Rate)</label>
                                <input type="number" step="0.01" name="at_price" placeholder="0.00"
                                       value="<?php echo htmlspecialchars($existingItem['at_price'] ?? ''); ?>">
                            </div>
                            <div class="mfg">
                                <label>As Of Date</label>
                                <input type="date" name="as_of_date"
                                       value="<?php echo htmlspecialchars($existingItem['as_of_date'] ?? date('Y-m-d')); ?>">
                            </div>
                        </div>
                        <div class="stock-row" style="grid-template-columns:1fr 1fr;">
                            <div class="mfg">
                                <label>Min Stock To Maintain</label>
                                <input type="number" step="0.01" name="min_stock" placeholder="0.00"
                                       value="<?php echo htmlspecialchars($existingItem['min_stock'] ?? ''); ?>">
                            </div>
                            <div class="mfg">
                                <label>Godown / Storage Location</label>
                                <input type="text" name="location" placeholder="e.g. Rack A / Godown 1"
                                       value="<?php echo htmlspecialchars($existingItem['location'] ?? ''); ?>">
                            </div>
                        </div>

                    </div>

                    <div class="item-page-footer">
                        <a href="raw_material_stock.php" class="btn btn-outline" style="text-decoration:none;">Cancel</a>
                        <button type="submit" class="btn btn-blue">Save Raw Material</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>
