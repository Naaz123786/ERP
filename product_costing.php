<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('product_costing');
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
    header('Location: login.php');
    exit();
}

$company_id = $_SESSION['company_id'];

// Helper to record production from costing
function autoRecordCostingProduction($pdo, $company_id, $item_id, $item_name, $unit, $rate, $prod_dept_id, $prod_qty) {
    if ($prod_qty > 0) {
        try {
            if ($prod_dept_id <= 0) {
                $deptStmt = $pdo->prepare("SELECT id FROM departments WHERE company_id = ? ORDER BY id ASC LIMIT 1");
                $deptStmt->execute([$company_id]);
                $prod_dept_id = (int)$deptStmt->fetchColumn();
            }
            
            // Get next production number
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM production_entries WHERE company_id = ?");
            $stmt->execute([$company_id]);
            $count = (int)$stmt->fetchColumn() + 1;
            $prod_no = 'PE' . str_pad($count, 4, '0', STR_PAD_LEFT);
            
            // Insert production entry
            $stmt = $pdo->prepare("INSERT INTO production_entries 
                (company_id, department_id, party_id, production_no, production_date, total_qty, total_amount, total_damage_qty, total_damage_amount, description) 
                VALUES (?, ?, NULL, ?, NOW(), ?, ?, 0, 0, 'Production logged from Product Costing')");
            $stmt->execute([$company_id, $prod_dept_id > 0 ? $prod_dept_id : NULL, $prod_no, $prod_qty, $prod_qty * $rate]);
            $prod_id = $pdo->lastInsertId();
            
            // Insert production item (finished goods produced)
            $stmt = $pdo->prepare("INSERT INTO production_items 
                (production_id, item_id, item_name, qty, unit, rate, amount, damage_qty, damage_amount) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 0, 0)");
            $stmt->execute([$prod_id, $item_id, $item_name, $prod_qty, $unit ?: 'PCS', $rate, $prod_qty * $rate]);
        } catch (Exception $e) {}
    }
}

// Helper function to self-heal database schema for costing tables and extra item columns
function ensureCostingSchema($pdo) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS costing_history (
            id INT AUTO_INCREMENT PRIMARY KEY, company_id INT NOT NULL, item_id INT NOT NULL,
            cost_type VARCHAR(50) NOT NULL, output_qty DECIMAL(14,2) NOT NULL DEFAULT 1,
            per_unit_cost DECIMAL(14,2) NOT NULL DEFAULT 0, total_cost DECIMAL(14,2) NOT NULL DEFAULT 0,
            total_discount DECIMAL(14,2) NOT NULL DEFAULT 0, department_id INT DEFAULT 0,
            costing_date DATE NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_item (item_id), INDEX idx_company (company_id))");
        $pdo->exec("ALTER TABLE costing_history ADD COLUMN total_discount DECIMAL(14,2) NOT NULL DEFAULT 0");
        try { $pdo->exec("ALTER TABLE costing_history ADD COLUMN department_id INT DEFAULT 0"); } catch (Exception $e) {}
    } catch (Exception $e) {}

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS costing_items (
            id INT AUTO_INCREMENT PRIMARY KEY, costing_history_id INT NOT NULL, company_id INT NOT NULL,
            item_id INT DEFAULT NULL, item_name VARCHAR(150) NOT NULL,
            qty DECIMAL(14,2) NOT NULL DEFAULT 0, unit VARCHAR(30) DEFAULT 'PCS',
            rate DECIMAL(14,2) NOT NULL DEFAULT 0, discount DECIMAL(14,2) NOT NULL DEFAULT 0, amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_costing (costing_history_id), INDEX idx_item (item_id), INDEX idx_company (company_id))");
        $pdo->exec("ALTER TABLE costing_items ADD COLUMN discount DECIMAL(14,2) NOT NULL DEFAULT 0");
    } catch (Exception $e) {}

    try { $pdo->exec("ALTER TABLE items ADD COLUMN costing_discount DECIMAL(14,2) NOT NULL DEFAULT 0"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE items ADD COLUMN costing_amount DECIMAL(14,2) NOT NULL DEFAULT 0"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE items ADD COLUMN description TEXT DEFAULT NULL"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE items ADD COLUMN hsn_code VARCHAR(50) DEFAULT NULL"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE items ADD COLUMN item_code VARCHAR(50) DEFAULT NULL"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE items ADD COLUMN category VARCHAR(100) DEFAULT NULL"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE items ADD COLUMN sale_price_tax_type VARCHAR(50) DEFAULT 'Without Tax'"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE items ADD COLUMN purchase_price_tax_type VARCHAR(50) DEFAULT 'Without Tax'"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE items ADD COLUMN discount_type VARCHAR(50) DEFAULT 'Percentage'"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE items ADD COLUMN wholesale_price DECIMAL(14,2) DEFAULT NULL"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE items ADD COLUMN at_price DECIMAL(14,2) DEFAULT 0"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE items ADD COLUMN as_of_date DATE DEFAULT NULL"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE items ADD COLUMN min_stock DECIMAL(14,2) DEFAULT 0"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE items ADD COLUMN location VARCHAR(100) DEFAULT NULL"); } catch (Exception $e) {}
    // Ensure departments table has dept_type column for manufacturing departments
    try { $pdo->exec("ALTER TABLE departments ADD COLUMN dept_type VARCHAR(30) NOT NULL DEFAULT 'regular'"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE departments ADD COLUMN purchase_price DECIMAL(14,2) DEFAULT 0"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE departments ADD COLUMN costing_amount DECIMAL(14,2) DEFAULT 0"); } catch (Exception $e) {}
    // 🚀 FIX: damage_qty is read by the stock-deduction formula below but was
    // never created anywhere — missing this column throws an uncaught
    // PDOException (500 error) the moment any page runs that formula.
    try { $pdo->exec("ALTER TABLE production_items ADD COLUMN damage_qty DECIMAL(14,2) NOT NULL DEFAULT 0"); } catch (Exception $e) {}
}

// Helper: UPSERT costing_history — update existing record or create new one.
// This prevents double-deduction when user edits and re-saves the same costing.
function upsertCostingHistory($pdo, $company_id, $item_id, $cost_type, $output_qty, $per_unit_cost, $total_cost, $total_discount, $costing_date, $dept_id) {
    $existStmt = $pdo->prepare("SELECT id FROM costing_history WHERE company_id = ? AND item_id = ? ORDER BY id DESC LIMIT 1");
    $existStmt->execute([$company_id, $item_id]);
    $existId = $existStmt->fetchColumn();
    if ($existId) {
        $pdo->prepare("UPDATE costing_history SET cost_type=?, output_qty=?, per_unit_cost=?, total_cost=?, total_discount=?, costing_date=?, department_id=? WHERE id=?")
            ->execute([$cost_type, $output_qty, $per_unit_cost, $total_cost, $total_discount, $costing_date, $dept_id, $existId]);
        $pdo->prepare("DELETE FROM costing_items WHERE costing_history_id=?")->execute([$existId]);
        return (int)$existId;
    } else {
        $pdo->prepare("INSERT INTO costing_history (company_id, item_id, cost_type, output_qty, per_unit_cost, total_cost, total_discount, costing_date, department_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
            ->execute([$company_id, $item_id, $cost_type, $output_qty, $per_unit_cost, $total_cost, $total_discount, $costing_date, $dept_id]);
        return (int)$pdo->lastInsertId();
    }
}

// ─── AJAX SAVE COSTING (ajax_save_cost) ────────────────────────────────────────
// Saves costing to departments table (dept_type=manufacturing). Does NOT touch
// the items/stock table. Raw-material rows only go to costing_items (no deduction).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_save_cost'])) {
    header('Content-Type: application/json');
    ensureCostingSchema($pdo);

    $dept_name      = trim($_POST['item_name'] ?? '');
    $dept_id_posted = (int)($_POST['item_id'] ?? 0);   // 0 if new
    $total_cost     = (float)($_POST['total_cost'] ?? 0);
    $total_amount   = (float)($_POST['total_amount'] ?? $total_cost);
    $total_discount = (float)($_POST['total_discount'] ?? 0);

    $costingRowItemIds   = $_POST['costing_row_item_id'] ?? [];
    $costingRowItemNames = $_POST['costing_row_item_name'] ?? [];
    $costingRowQtys      = $_POST['costing_row_qty'] ?? [];
    $costingRowRates     = $_POST['costing_row_rate'] ?? [];
    $costingRowDiscounts = $_POST['costing_row_discount'] ?? [];
    $costingRowAmounts   = $_POST['costing_row_amount'] ?? [];

    if ($dept_name === '') {
        echo json_encode(['success' => false, 'error' => 'Please enter a department name.']);
        exit;
    }

    // Find or create the manufacturing department
    if ($dept_id_posted > 0) {
        $dept_id = $dept_id_posted;
        // Update cost info on the department row
        try {
            $pdo->prepare("UPDATE departments SET department_name=?, purchase_price=?, costing_amount=? WHERE id=? AND company_id=?")
                ->execute([$dept_name, $total_cost, $total_amount, $dept_id, $company_id]);
        } catch (Exception $e) {}
    } else {
        // Check if a manufacturing dept with this name already exists
        $chk = $pdo->prepare("SELECT id FROM departments WHERE company_id=? AND LOWER(department_name)=LOWER(?) AND dept_type='manufacturing' LIMIT 1");
        $chk->execute([$company_id, $dept_name]);
        $exists = $chk->fetchColumn();
        if ($exists) {
            $dept_id = (int)$exists;
            $pdo->prepare("UPDATE departments SET purchase_price=?, costing_amount=? WHERE id=?")
                ->execute([$total_cost, $total_amount, $dept_id]);
        } else {
            $ins = $pdo->prepare("INSERT INTO departments (company_id, department_name, dept_type, purchase_price, costing_amount) VALUES (?, ?, 'manufacturing', ?, ?)");
            $ins->execute([$company_id, $dept_name, $total_cost, $total_amount]);
            $dept_id = (int)$pdo->lastInsertId();
        }
    }

    // Save costing history (linked to dept_id, not item_id — reuse item_id column as dept_id here)
    try {
        $chId = upsertCostingHistory($pdo, $company_id, $dept_id, 'Manufacturing', 1, $total_cost, $total_amount, $total_discount, date('Y-m-d'), $dept_id);
        $ciStmt = $pdo->prepare("INSERT INTO costing_items (costing_history_id, company_id, item_id, item_name, qty, rate, discount, amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        for ($ri = 0; $ri < count($costingRowItemNames); $ri++) {
            $rName = trim($costingRowItemNames[$ri] ?? '');
            if ($rName === '') continue;
            $rItemId = !empty($costingRowItemIds[$ri]) ? (int)$costingRowItemIds[$ri] : null;
            // Lookup item id if not provided (for reference only - NO stock deduction)
            if (!$rItemId) {
                $lkp = $pdo->prepare("SELECT id FROM items WHERE company_id=? AND LOWER(item_name)=LOWER(?) LIMIT 1");
                $lkp->execute([$company_id, $rName]);
                $fId = $lkp->fetchColumn();
                if ($fId) $rItemId = (int)$fId;
            }
            $rQty  = (float)($costingRowQtys[$ri] ?? 0);
            $rRate = (float)($costingRowRates[$ri] ?? 0);
            $rDisc = (float)($costingRowDiscounts[$ri] ?? 0);
            $rAmt  = (float)($costingRowAmounts[$ri] ?? 0);
            if ($rQty > 0) $ciStmt->execute([$chId, $company_id, $rItemId, $rName, $rQty, $rRate, $rDisc, $rAmt]);
        }
    } catch (Exception $e) {}

    echo json_encode(['success' => true, 'message' => 'Costing saved!', 'item_id' => $dept_id]);
    exit;
}

// 🚀 "SAVE TO ITEM" — writes the FULL Add-Item-style field set (HSN, Unit, Category,
// Item Code, Sale/Purchase pricing, Tax Rate, Stock) to the item, then the client
// redirects to that item's edit page in the Items module so everything shows there.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax_save_cost_full'])) {
    header('Content-Type: application/json');
    ensureCostingSchema($pdo);

    $item_id = (int)$_POST['item_id'];
    $item_name = trim($_POST['item_name']);
    $total_cost = (float)$_POST['total_cost'];
    $postTotalDiscount = isset($_POST['total_discount']) ? (float)$_POST['total_discount'] : 0;
    $postTotalAmount   = isset($_POST['total_amount']) ? (float)$_POST['total_amount'] : $total_cost;
    $pDeptId = !empty($_POST['production_dept_id']) ? (int)$_POST['production_dept_id'] : 0;

    // Do not auto-create department in costing
    $deptIdInDb = 0;

    $hsn_code        = trim($_POST['hsn_code'] ?? '');
    $unit            = trim($_POST['unit'] ?? '') ?: 'PCS';
    $category        = trim($_POST['category'] ?? '');
    $item_code       = trim($_POST['item_code'] ?? '');
    $sale_price      = isset($_POST['sale_price']) && $_POST['sale_price'] !== '' ? (float)$_POST['sale_price'] : null;
    $sale_tax_type   = trim($_POST['sale_price_tax_type'] ?? 'Without Tax');
    $discount        = isset($_POST['discount_on_sale']) && $_POST['discount_on_sale'] !== '' ? (float)$_POST['discount_on_sale'] : 0;
    $discount_type   = trim($_POST['discount_type'] ?? 'Percentage');
    $wholesale_price = isset($_POST['wholesale_price']) && $_POST['wholesale_price'] !== '' ? (float)$_POST['wholesale_price'] : null;
    $purchase_tax_type = trim($_POST['purchase_price_tax_type'] ?? 'Without Tax');
    $tax_rate        = trim($_POST['tax_rate'] ?? 'None');
    $opening_qty     = isset($_POST['opening_qty']) && $_POST['opening_qty'] !== '' ? (float)$_POST['opening_qty'] : 0;
    $at_price        = isset($_POST['at_price']) && $_POST['at_price'] !== '' ? (float)$_POST['at_price'] : 0;
    $as_of_date      = !empty($_POST['as_of_date']) ? $_POST['as_of_date'] : null;
    $min_stock       = isset($_POST['min_stock']) && $_POST['min_stock'] !== '' ? (float)$_POST['min_stock'] : 0;
    $location        = trim($_POST['location'] ?? '');
    $description     = trim($_POST['description'] ?? '');
    $output_qty      = isset($_POST['output_qty']) && $_POST['output_qty'] !== '' ? (float)$_POST['output_qty'] : 1;
    $costing_date    = !empty($_POST['costing_date']) ? $_POST['costing_date'] : date('Y-m-d');
    $cost_type       = trim($_POST['cost_type'] ?? 'Manufacturing');

    // Ensure the costing_history table exists (self-healing, same pattern used elsewhere in this app)
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS costing_history (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            item_id INT NOT NULL,
            cost_type VARCHAR(50) NOT NULL,
            output_qty DECIMAL(14,2) NOT NULL DEFAULT 1,
            per_unit_cost DECIMAL(14,2) NOT NULL DEFAULT 0,
            total_cost DECIMAL(14,2) NOT NULL DEFAULT 0,
            costing_date DATE NOT NULL,
            department_id INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_item (item_id),
            INDEX idx_company (company_id)
        )");
    } catch (Exception $e) {}

    // Ensure costing_items table exists — tracks raw materials consumed per costing
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS costing_items (
            id INT AUTO_INCREMENT PRIMARY KEY,
            costing_history_id INT NOT NULL,
            company_id INT NOT NULL,
            item_id INT DEFAULT NULL,
            item_name VARCHAR(150) NOT NULL,
            qty DECIMAL(14,2) NOT NULL DEFAULT 0,
            unit VARCHAR(30) DEFAULT 'PCS',
            rate DECIMAL(14,2) NOT NULL DEFAULT 0,
            amount DECIMAL(14,2) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_costing (costing_history_id),
            INDEX idx_item (item_id),
            INDEX idx_company (company_id)
        )");
    } catch (Exception $e) {}

    // Collect consumed raw material rows from POST
    $costingRowItemIds   = $_POST['costing_row_item_id'] ?? [];
    $costingRowItemNames = $_POST['costing_row_item_name'] ?? [];
    $costingRowQtys      = $_POST['costing_row_qty'] ?? [];
    $costingRowRates     = $_POST['costing_row_rate'] ?? [];
    $costingRowAmounts   = $_POST['costing_row_amount'] ?? [];

    if ($item_id <= 0 && $item_name !== '') {
        $stmt = $pdo->prepare("SELECT id FROM items WHERE company_id = ? AND item_name = ?");
        $stmt->execute([$company_id, $item_name]);
        $fetched_id = $stmt->fetchColumn();
        if ($fetched_id) {
            $item_id = (int)$fetched_id;
        }
    }

    if ($item_id > 0) {
        $stmt = $pdo->prepare("UPDATE items SET
            purchase_price = ?, hsn_code = ?, unit = ?, category = ?, item_code = ?,
            sale_price = COALESCE(?, sale_price), sale_price_tax_type = ?, discount_on_sale = ?, discount_type = ?,
            wholesale_price = COALESCE(?, wholesale_price), purchase_price_tax_type = ?, tax_rate = ?,
            min_stock = ?, location = ?, description = ?,
            costing_discount = ?, costing_amount = ?
            WHERE id = ? AND company_id = ?");
        if ($stmt->execute([
            $total_cost, $hsn_code, $unit, $category, $item_code,
            $sale_price, $sale_tax_type, $discount, $discount_type,
            $wholesale_price, $purchase_tax_type, $tax_rate,
            $min_stock, $location, $description,
            $postTotalDiscount, $postTotalAmount,
            $item_id, $company_id
        ])) {
            try {
                $costingHistoryId = upsertCostingHistory($pdo, $company_id, $item_id, $cost_type, $output_qty, $total_cost, $postTotalAmount, $postTotalDiscount, $costing_date, $pDeptId);
                // Save consumed raw material rows
                $ciStmt = $pdo->prepare("INSERT INTO costing_items (costing_history_id, company_id, item_id, item_name, qty, rate, discount, amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                for ($ri = 0; $ri < count($costingRowItemNames); $ri++) {
                    $rName = trim($costingRowItemNames[$ri] ?? '');
                    if ($rName === '') continue;
                    $rItemId = !empty($costingRowItemIds[$ri]) ? (int)$costingRowItemIds[$ri] : null;
                    if (!$rItemId) {
                        $lookupStmt = $pdo->prepare("SELECT id FROM items WHERE company_id = ? AND LOWER(item_name) = LOWER(CONVERT(? USING utf8mb4)) LIMIT 1");
                        $lookupStmt->execute([$company_id, $rName]);
                        $foundId = $lookupStmt->fetchColumn();
                        if ($foundId) { $rItemId = (int)$foundId; }
                    }
                    $rQty = (float)($costingRowQtys[$ri] ?? 0);
                    $rRate = (float)($costingRowRates[$ri] ?? 0);
                    $rDisc = (float)($costingRowDiscounts[$ri] ?? 0);
                    $rAmt = (float)($costingRowAmounts[$ri] ?? 0);
                    if ($rQty > 0) $ciStmt->execute([$costingHistoryId, $company_id, $rItemId, $rName, $rQty, $rRate, $rDisc, $rAmt]);
                }
                
                // Auto-log production if requested
                $pDeptId = !empty($_POST['production_dept_id']) ? (int)$_POST['production_dept_id'] : 0;
                $pQty = !empty($_POST['production_qty']) ? (float)$_POST['production_qty'] : 0;
                autoRecordCostingProduction($pdo, $company_id, $item_id, $item_name, $unit, $total_cost, $pDeptId, $pQty);
            } catch (Exception $e) {}
            echo json_encode(['success' => true, 'message' => 'All details saved to item!', 'item_id' => $item_id]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Database update failed.']);
        }
    } elseif ($item_name !== '') {
        // Create brand new item if it doesn't exist — same full field set as Add Item
        $stmt = $pdo->prepare("INSERT INTO items
            (company_id, item_type, item_name, hsn_code, unit, category, item_code,
             sale_price, sale_price_tax_type, discount_on_sale, discount_type, wholesale_price,
             purchase_price, purchase_price_tax_type, tax_rate,
             opening_qty, at_price, as_of_date, min_stock, location, description, costing_discount, costing_amount)
            VALUES (?, 'product', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([
            $company_id, $item_name, $hsn_code, $unit, $category, $item_code,
            ($sale_price ?? 0), $sale_tax_type, $discount, $discount_type, $wholesale_price,
            $total_cost, $purchase_tax_type, $tax_rate,
            $opening_qty, $at_price, $as_of_date, $min_stock, $location, $description,
            $postTotalDiscount, $postTotalAmount
        ])) {
            $newItemId = $pdo->lastInsertId();
            try {
                $costingHistoryId = upsertCostingHistory($pdo, $company_id, $newItemId, $cost_type, $output_qty, $total_cost, $postTotalAmount, $postTotalDiscount, $costing_date, $pDeptId);
                $ciStmt = $pdo->prepare("INSERT INTO costing_items (costing_history_id, company_id, item_id, item_name, qty, rate, discount, amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                for ($ri = 0; $ri < count($costingRowItemNames); $ri++) {
                    $rName = trim($costingRowItemNames[$ri] ?? '');
                    if ($rName === '') continue;
                    $rItemId = !empty($costingRowItemIds[$ri]) ? (int)$costingRowItemIds[$ri] : null;
                    if (!$rItemId) {
                        $lookupStmt = $pdo->prepare("SELECT id FROM items WHERE company_id = ? AND LOWER(item_name) = LOWER(CONVERT(? USING utf8mb4)) LIMIT 1");
                        $lookupStmt->execute([$company_id, $rName]);
                        $foundId = $lookupStmt->fetchColumn();
                        if ($foundId) { $rItemId = (int)$foundId; }
                    }
                    $rQty = (float)($costingRowQtys[$ri] ?? 0);
                    $rRate = (float)($costingRowRates[$ri] ?? 0);
                    $rDisc = (float)($costingRowDiscounts[$ri] ?? 0);
                    $rAmt = (float)($costingRowAmounts[$ri] ?? 0);
                    if ($rQty > 0) $ciStmt->execute([$costingHistoryId, $company_id, $rItemId, $rName, $rQty, $rRate, $rDisc, $rAmt]);
                }
                
                // Auto-log production if requested
                $pDeptId = !empty($_POST['production_dept_id']) ? (int)$_POST['production_dept_id'] : 0;
                $pQty = !empty($_POST['production_qty']) ? (float)$_POST['production_qty'] : 0;
                autoRecordCostingProduction($pdo, $company_id, $newItemId, $item_name, $unit, $total_cost, $pDeptId, $pQty);
            } catch (Exception $e) {}
            echo json_encode(['success' => true, 'message' => 'New product created with all details!', 'item_id' => $newItemId]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Database insert failed.']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Please enter a product name.']);
    }
    exit;
}


// Ensure all required costing tables and item columns exist
ensureCostingSchema($pdo);

// Check if costing_items table exists for stock deduction
$ciTableExists = false;
try { $ciTableExists = (bool)$pdo->query("SHOW TABLES LIKE 'costing_items'")->fetch(); } catch (Exception $e) {}
$ciDeduction = $ciTableExists ? "- COALESCE((
    SELECT SUM(
        (ci.qty / COALESCE(NULLIF(ch.output_qty, 0), 1)) *
        GREATEST(
            COALESCE(ch.output_qty, 1),
            COALESCE(p.opening_qty, 0)
            + COALESCE((SELECT SUM(qty) FROM purchase_items WHERE item_id = p.id), 0)
            + COALESCE((SELECT SUM(pi.qty - pi.damage_qty) FROM production_items pi JOIN production_entries pe ON pi.production_id = pe.id WHERE pi.item_id = p.id AND pe.company_id = p.company_id), 0)
        )
    )
    FROM costing_items ci
    JOIN costing_history ch ON ci.costing_history_id = ch.id
    JOIN (
        SELECT item_id, company_id, MAX(id) AS max_id
        FROM costing_history
        GROUP BY item_id, company_id
    ) latest ON ch.item_id = latest.item_id AND ch.company_id = latest.company_id AND ch.id = latest.max_id
    JOIN items p ON ch.item_id = p.id AND ch.company_id = p.company_id
    WHERE (ci.item_id = i.id OR (ci.item_id IS NULL AND CONVERT(ci.item_name USING utf8mb4) = CONVERT(i.item_name USING utf8mb4)))
      AND ch.company_id = i.company_id
), 0)" : "";

// 🚀 FIX: wrapped in try/catch — a missing column here previously threw an
// uncaught PDOException and 500'd the whole page instead of degrading gracefully.
$itemsList = [];
try {
    $stmt = $pdo->prepare("
        SELECT i.id, i.item_name, i.unit, i.sale_price, i.tax_rate, i.item_type,
            (COALESCE(i.opening_qty, 0)
                + COALESCE((SELECT SUM(qty) FROM purchase_items WHERE item_id = i.id), 0)
                - COALESCE((SELECT SUM(qty) FROM sale_items WHERE item_id = i.id), 0)
                + COALESCE((SELECT SUM(qty) FROM credit_note_items WHERE item_id = i.id), 0)
                - COALESCE((SELECT SUM(qty) FROM debit_note_items WHERE item_id = i.id), 0)
                - COALESCE((SELECT SUM(qty) FROM delivery_challan_items WHERE item_id = i.id), 0)
                + IF(i.item_type != 'raw_material', COALESCE((SELECT SUM(pi.qty - pi.damage_qty) FROM production_items pi JOIN production_entries pe ON pi.production_id = pe.id WHERE pi.item_id = i.id AND pe.company_id = i.company_id), 0), 0)
                - IF(i.item_type = 'raw_material', COALESCE((SELECT SUM(pi.qty - pi.damage_qty) FROM production_items pi JOIN production_entries pe ON pi.production_id = pe.id WHERE pi.item_id = i.id AND pe.company_id = i.company_id), 0), 0)
                $ciDeduction
            ) AS current_stock
        FROM items i WHERE i.company_id = ? ORDER BY i.item_name ASC");
    $stmt->execute([$company_id]);
    $itemsList = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $itemsList = [];
}

$allCostingDepartments = [];
try {
    $deptStmt = $pdo->prepare("SELECT id, department_name FROM departments WHERE company_id = ? ORDER BY department_name ASC");
    $deptStmt->execute([$company_id]);
    $allCostingDepartments = $deptStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $allCostingDepartments = [];
}
$activePage = 'product_costing';
$currentPage = basename(__FILE__);

if (!function_exists('costingActionMenu')) {
    function costingActionMenu(int $id, string $itemName): string
    {
        $editUrl = "product_costing.php?item_id={$id}";
        $itemNameJs = json_encode($itemName);

        $opts = [];
        $opts[] = "<a class='am-item am-safe-item' href='" . htmlspecialchars($editUrl) . "' onclick='event.stopPropagation()'><svg width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='#3b82f6' stroke-width='2' stroke-linecap='round' stroke-linejoin='round' style='flex-shrink:0;vertical-align:middle;min-width:16px;'><path d='M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7'/><path d='M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z'/></svg><span>View / Edit</span></a>";
        $opts[] = "<button type='button' class='am-item am-safe-item' onclick='event.stopPropagation();setCostProductName({$itemNameJs});amCloseAll();'><svg width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='#10b981' stroke-width='2' stroke-linecap='round' stroke-linejoin='round' style='flex-shrink:0;vertical-align:middle;min-width:16px;'><path d='M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6'/></svg><span>Use in Costing</span></button>";
        $opts[] = "<div class='am-divider'></div>";
        $opts[] = "<button type='button' class='am-item am-safe-item am-delete' onclick=\"event.stopPropagation();confirmDelete({$id},'item')\" style='color:#ef4444;'><svg width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='#ef4444' stroke-width='2' stroke-linecap='round' stroke-linejoin='round' style='flex-shrink:0;vertical-align:middle;min-width:16px;'><polyline points='3 6 5 6 21 6'/><path d='M19 6l-1 14H6L5 6'/><path d='M10 11v6M14 11v6'/><path d='M9 6V4h6v2'/></svg><span>Delete</span></button>";

        $items = implode("\n", $opts);
        $ddId = 'am-dd-item-' . $id;

        return <<<HTML
<div class="am-wrap" onclick="event.stopPropagation()">
    <button type="button" class="am-trigger" data-target="{$ddId}" onclick="event.stopPropagation();toggleMenu(this)" title="More actions">⋮</button>
    <div class="am-dropdown" id="{$ddId}">
        {$items}
    </div>
</div>
HTML;
    }
}

$totalItems = count($itemsList);
$taxableItems = 0;
foreach ($itemsList as $it) {
    if (!empty($it['tax_rate']) && strtoupper($it['tax_rate']) !== 'NONE' && !str_contains(strtoupper($it['tax_rate']), '@0')) {
        $taxableItems++;
    }
}
$zeroTaxItems = $totalItems - $taxableItems;
$prefillItemId = isset($_GET['item_id']) ? (int)$_GET['item_id'] : 0;
$prefillProductName = isset($_GET['product_name']) ? trim($_GET['product_name']) : '';
$prefillItemData = null;
$prefillCostingItems = [];
$prefillCostingHistory = null;
$hideList = isset($_GET['hide_list']) && $_GET['hide_list'] === '1';
// When item_id refers to a manufacturing department (not a regular item),
// set prefillItemId to 0 and use the dept id as the costing subject.
$prefillIsMfgDept = false;
$prefillDeptId = 0;

if ($prefillItemId > 0) {
    try {
        // First: check if this ID belongs to a manufacturing department
        $deptChk = $pdo->prepare("SELECT id, department_name FROM departments WHERE id = ? AND company_id = ? AND dept_type = 'manufacturing' LIMIT 1");
        $deptChk->execute([$prefillItemId, $company_id]);
        $mfgDeptRow = $deptChk->fetch(PDO::FETCH_ASSOC);

        if ($mfgDeptRow) {
            // This is a manufacturing department — load costing from departments/costing_history
            $prefillIsMfgDept = true;
            $prefillDeptId    = (int)$mfgDeptRow['id'];
            $prefillProductName = $mfgDeptRow['department_name'];
            $hideList = true;

            // Costing history is stored with item_id = dept_id for manufacturing depts
            $chStmt = $pdo->prepare("SELECT * FROM costing_history WHERE item_id = ? AND company_id = ? ORDER BY id DESC LIMIT 1");
            $chStmt->execute([$prefillDeptId, $company_id]);
            $prefillCostingHistory = $chStmt->fetch(PDO::FETCH_ASSOC);

            if ($prefillCostingHistory) {
                $ciStmt = $pdo->prepare("SELECT ci.* FROM costing_items ci
                    WHERE ci.costing_history_id = ? AND ci.company_id = ? ORDER BY ci.id ASC");
                $ciStmt->execute([$prefillCostingHistory['id'], $company_id]);
                $prefillCostingItems = $ciStmt->fetchAll(PDO::FETCH_ASSOC);
            }
            $prefillTotalProducedOrAdded = 0;

            // Suppress the regular item prefill so JS doesn't see PREFILL_ITEM_DATA
            $prefillItemData = null;
            // Re-encode dept id as a pseudo item_id so JS can pass it back on save
            // (the backend ajax_save_cost already handles dept_id_posted)
            $prefillItemId = $prefillDeptId; // keep same value so JS sends it back correctly
        } else {
            // Regular item path
            $stmt = $pdo->prepare("SELECT * FROM items WHERE id = ? AND company_id = ?");
            $stmt->execute([$prefillItemId, $company_id]);
            $prefillItemData = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($prefillItemData) {
                $prefillProductName = $prefillItemData['item_name'];
                $hideList = true;

                $chStmt = $pdo->prepare("SELECT * FROM costing_history WHERE item_id = ? AND company_id = ? ORDER BY id DESC LIMIT 1");
                $chStmt->execute([$prefillItemId, $company_id]);
                $prefillCostingHistory = $chStmt->fetch(PDO::FETCH_ASSOC);

                $ciStmt = $pdo->prepare("SELECT ci.* FROM costing_items ci
                    JOIN costing_history ch ON ci.costing_history_id = ch.id
                    WHERE ch.item_id = ? AND ch.company_id = ? AND ch.id = (
                        SELECT id FROM costing_history WHERE item_id = ? AND company_id = ? ORDER BY id DESC LIMIT 1
                    ) ORDER BY ci.id ASC");
                $ciStmt->execute([$prefillItemId, $company_id, $prefillItemId, $company_id]);
                $prefillCostingItems = $ciStmt->fetchAll(PDO::FETCH_ASSOC);

                $prodStmt = $pdo->prepare("
                    SELECT COALESCE(i.opening_qty, 0)
                        + COALESCE((SELECT SUM(qty) FROM purchase_items WHERE item_id = i.id), 0)
                        + COALESCE((SELECT SUM(pi.qty - pi.damage_qty) FROM production_items pi JOIN production_entries pe ON pi.production_id = pe.id WHERE pi.item_id = i.id AND pe.company_id = i.company_id), 0)
                    FROM items i WHERE i.id = ? AND i.company_id = ?
                ");
                $prodStmt->execute([$prefillItemId, $company_id]);
                $prefillTotalProducedOrAdded = (float)$prodStmt->fetchColumn();
            }
        }
    } catch (Exception $e) {}
}

// Determine header/logo to use for printable invoice (fallback to bundled header)
$displayHeaderUrl = null;
$sessionLogo = !empty($_SESSION['company_logo_path']) ? $_SESSION['company_logo_path'] : null;
$fallbackHeader = 'assets/invoice_header.png';
if ($sessionLogo && file_exists($sessionLogo)) {
    $displayHeaderUrl = $sessionLogo . '?v=' . (@filemtime($sessionLogo) ?: time());
} elseif (file_exists($fallbackHeader)) {
    $displayHeaderUrl = $fallbackHeader . '?v=' . (@filemtime($fallbackHeader) ?: time());
}

// 🚀 Fetch full company details so the costing print preview can match invoice_print.php's header
$emailColumnExists = false;
try {
    $emailColumnExists = (bool)$pdo->query("SHOW COLUMNS FROM companies LIKE 'email'")->fetch();
} catch (Exception $e) {
    $emailColumnExists = false;
}
$panColumnExists = false;
try {
    $panColumnExists = (bool)$pdo->query("SHOW COLUMNS FROM companies LIKE 'pan'")->fetch();
} catch (Exception $e) {
    $panColumnExists = false;
}
$selectCompanyColumns = "company_name, business_type, logo_path, signatory_name, gstin, address, phone_number";
if ($emailColumnExists) { $selectCompanyColumns .= ", email"; }
if ($panColumnExists) { $selectCompanyColumns .= ", pan"; }

$compDetails = [];
try {
    $stmt = $pdo->prepare("SELECT $selectCompanyColumns FROM companies WHERE id = ?");
    $stmt->execute([$_SESSION['company_id'] ?? 0]);
    $compDetails = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
    $compDetails = [];
}
$printLogoPath = (!empty($compDetails['logo_path']) && file_exists($compDetails['logo_path'])) ? $compDetails['logo_path'] : null;

// Categories, for the new "Add Item"-style fields on the costing form
$customCategories = [];
try {
    $stmt = $pdo->prepare("SELECT category_name FROM categories WHERE company_id = ? ORDER BY category_name ASC");
    $stmt->execute([$company_id]);
    $customCategories = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    $customCategories = [];
}
$builtInCategories = ['Electronics', 'Textile', 'Grocery', 'Stationery', 'Other'];
$allCategories = array_unique(array_merge($builtInCategories, $customCategories));

$taxRates = ['NONE','IGST@0%','GST@0%','IGST@0.25%','GST@0.25%','IGST@5%','GST@5%','IGST@12%','GST@12%','IGST@18%','GST@18%','IGST@28%','GST@28%'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Product Costing — Successworks</title>
    <link href="theme.css?v=2" rel="stylesheet">
    <link href="app-layout.css?v=<?php echo file_exists('app-layout.css') ? filemtime('app-layout.css') : time(); ?>" rel="stylesheet">
    <style>
        .inv-page { max-width: 1180px; margin: 0 auto; background: #fff; border: 1px solid #e8edf5; border-radius: 16px; overflow: hidden; box-shadow: 0 20px 40px rgba(15, 23, 42, 0.08); }
        .inv-topbar { display: flex; align-items: center; justify-content: space-between; padding: 18px 28px; border-bottom: 1px solid #eff2f7; background: #fcfdff; }
        .inv-title-row { display: flex; align-items: center; gap: 18px; }
        .page-title { display: flex; align-items: center; gap: 12px; font-size: 18px; font-weight: 800; color: #0f172a; }
        .inv-title-row h2 { font-size: 18px; font-weight: 800; margin: 0; letter-spacing: 0.02em; }
        .inv-body { padding: 28px 28px 32px; }
        .product-list-panel { border: 1px solid #e8edf5; border-radius: 18px; margin-bottom: 28px; overflow: hidden; background: #fff; }
        .product-list-header { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 20px 24px; background: #f8fbff; border-bottom: 1px solid #eef4fb; }
        .product-list-title { margin: 0; font-size: 20px; font-weight: 800; color: #0f172a; }
        .product-list-subtitle { margin: 6px 0 0; color: #64748b; font-size: 13px; }
        .product-list-summary { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; padding: 22px 24px; }
        .product-list-card { background: #fff; border: 1px solid #eef2f7; border-radius: 16px; padding: 18px; box-shadow: inset 0 0 0 1px rgba(226,232,240,.6); }
        .product-list-card .label { display: block; font-size: 11px; color: #64748b; text-transform: uppercase; margin-bottom: 8px; letter-spacing: .4px; }
        .product-list-card .value { font-size: 22px; font-weight: 800; color: #0f172a; }
        .product-list-actions { display: flex; align-items: center; gap: 10px; }
        .product-list-actions .tb-btn { display: inline-flex; align-items: center; justify-content: center; width: 42px; height: 42px; border-radius: 12px; background: #f8fafc; border: 1px solid #d8dfec; color: #2563eb; cursor: pointer; font-size: 16px; }
        .product-list-actions .tb-btn:hover { background: #eff6ff; }
        .product-list-actions .xls-btn { background: #22c55e; color: #fff; border-color: #22c55e; }
        .product-list-actions .xls-btn:hover { background: #16a34a; }
        .product-list-search { display: flex; gap: 10px; padding: 18px 24px; border-top: 1px solid #eef2f7; background: #fff; }
        .product-list-search input { flex: 1; border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px 16px; background: #f8fafc; color: #0f172a; }
        .product-list-search button { border-radius: 14px; border: 1px solid #d2dfe8; background: #2563eb; color: #fff; padding: 13px 18px; font-weight: 700; cursor: pointer; }
        .product-list-search button:hover { background: #1e40af; }
        .product-list-table { width: 100%; border-collapse: separate; border-spacing: 0; min-width: 860px; }
        .product-list-table th, .product-list-table td { border-bottom: 1px solid #eef2f7; padding: 14px 16px; text-align: left; }
        .product-list-table th { background: #fafbff; color: #334155; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
        .product-list-row { transition: background .18s ease, transform .15s ease; }
        .product-list-row:hover { background: #f7f9ff; transform: translateY(-1px); }
        .product-action-btn, .product-list-row button { border: none; background: #2563eb; color: #fff; padding: 10px 14px; border-radius: 12px; cursor: pointer; font-weight: 700; transition: background .2s ease; }
        .product-action-btn:hover { background: #1f40b8; }
        .product-list-empty { padding: 28px; text-align: center; color: #64748b; }
        .product-cost-section { display: block; }
        .product-cost-intro { padding: 24px 24px; border: 1px dashed #d8dee8; border-radius: 18px; margin-bottom: 24px; background: #f8fbff; color: #334155; }
        .product-cost-intro strong { display: block; margin-bottom: 10px; font-size: 15px; }
        .product-cost-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 20px; margin-bottom: 24px; }
        .product-cost-card { background: #fff; border: 1px solid #e8edf5; border-radius: 18px; padding: 20px; box-shadow: 0 10px 24px rgba(15, 23, 42, 0.05); }
        .product-cost-card label { display: block; font-size: 12px; font-weight: 700; color: #475569; text-transform: uppercase; margin-bottom: 10px; }
        .product-cost-card input, .product-cost-card select { width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 14px; background: #fff; color: #0f172a; font-size: 14px; outline: none; }
        .product-cost-card textarea { width: 100%; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; resize: vertical; min-height: 120px; background: #fff; color: #0f172a; font-size: 14px; }
        .product-cost-card input:focus, .product-cost-card select:focus, .product-cost-card textarea:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12); }
        .table-responsive-wrapper { width: 100%; overflow-x: auto; margin-bottom: 16px; }
        table.cost-table { width: 100%; border-collapse: separate; border-spacing: 0; min-width: 860px; margin-bottom: 16px; }
        table.cost-table th, table.cost-table td { border-bottom: 1px solid #eef2f7; padding: 14px 12px; }
        table.cost-table th { background: #fafbff; color: #334155; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; }
        table.cost-table td { background: #fff; color: #0f172a; }
        table.cost-table input, table.cost-table select { width: 100%; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px 12px; font-size: 13px; color: #0f172a; background: #fff; }
        table.cost-table input:focus, table.cost-table select:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12); }
        .add-row-btn { display: inline-flex; align-items: center; gap: 8px; font-size: 13px; color: #2563eb; font-weight: 800; background: transparent; border: none; cursor: pointer; margin-top: 4px; padding: 10px 0; }
        .add-row-btn:hover { text-decoration: underline; }
        .inv-totals-row { display: flex; justify-content: flex-end; align-items: center; gap: 32px; padding: 12px 0; font-size: 13.5px; font-weight: 700; color: #475569; border-top: 1px solid #e2e8f0; flex-wrap: wrap; margin-top: 12px; }
        .inv-totals-row span { display: inline-flex; flex-direction: row; align-items: center; gap: 6px; font-size: 13.5px; color: #64748b; font-weight: 600; white-space: nowrap; }
        .inv-totals-row span span { font-size: 14px; font-weight: 800; color: #0f172a; margin-top: 0; }
        .bottom-grid { display: grid; grid-template-columns: 1.2fr .8fr; gap: 20px; margin-top: 24px; }
        .bottom-box { background: #fff; border: 1px solid #e8edf5; border-radius: 18px; padding: 20px; box-shadow: 0 12px 30px rgba(15,23,42,.05); }
        .bottom-box h3 { margin: 0 0 14px; font-size: 16px; color: #0f172a; }
        .bottom-box textarea, .bottom-box input, .bottom-box select { width: 100%; border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px; background: #f8fbff; font-size: 13px; color: #0f172a; }
        .bottom-box textarea { min-height: 120px; resize: vertical; }
        .bottom-box .row { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .bottom-box .field { margin-bottom: 0; }
        .bottom-box label { display: block; margin-bottom: 10px; font-size: 11px; color: #64748b; font-weight: 700; text-transform: uppercase; }
        .invoice-bottom { display: flex; justify-content: flex-start; gap: 20px; margin-top: 24px; align-items: start; }
        .invoice-bottom-card { background: #fff; border: 1px solid #e8edf5; border-radius: 18px; padding: 20px; box-shadow: 0 12px 30px rgba(15,23,42,.05); max-width: 380px; width: 100%; margin-left: 0; }
        .invoice-bottom-card h3 { margin: 0 0 16px; font-size: 15px; color: #0f172a; }
        .invoice-bottom-card .field { margin-bottom: 14px; }
        .invoice-bottom-card label { display: block; margin-bottom: 8px; font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; }
        .invoice-bottom-card input, .invoice-bottom-card select, .invoice-bottom-card textarea { background: #f8fafc; border-radius: 14px; padding: 14px; }
        .invoice-summary-card .summary-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
        .invoice-summary-card .summary-row label { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #334155; text-transform: none; }
        .invoice-summary-card .summary-row input[type="text"], .invoice-summary-card .summary-row input[type="number"] { width: 100%; }
        .invoice-summary-card .summary-field { margin-bottom: 14px; }
        .invoice-summary-card .summary-field label { margin-bottom: 6px; font-size: 12px; color: #64748b; }
        .invoice-summary-card .summary-field input { padding: 14px 16px; border-radius: 14px; border: 1px solid #e2e8f0; }
        .invoice-summary-card .summary-balance { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding-top: 12px; border-top: 1px solid #e8edf5; margin-top: 14px; }
        .invoice-summary-card .summary-balance strong { font-size: 18px; color: #2563eb; }
        .final-total-row { display:block; margin-top:10px; }
        .final-total-row label { display:block; font-size:13px; color:#64748b; font-weight:600; }
        .invoice-actions { display: flex; gap: 14px; flex-wrap: wrap; justify-content: flex-end; margin-top: 24px; }
        .invoice-actions .btn-outline { border: 1px solid #cbd5e1; background: #fff; color: #334155; padding: 12px 24px; border-radius: 12px; font-weight: 700; cursor: pointer; transition: background 0.2s; }
        .invoice-actions .btn-outline:hover { background: #f8fafc; }
        .invoice-actions .btn-primary { border:none; background: var(--blue); color: #fff; padding: 12px 28px; border-radius: 12px; box-shadow: 0 12px 30px rgba(37,99,235,.16); font-weight: 700; cursor: pointer; transition: background 0.2s; }
        .invoice-actions .btn-primary:hover { background: #1d4ed8; }
        .invoice-actions .btn-save-to-item { border:none; background: #16a34a; color: #fff; padding: 12px 24px; border-radius: 12px; box-shadow: 0 12px 30px rgba(22,163,74,.16); font-weight: 700; cursor: pointer; transition: background 0.2s; }
        .invoice-actions .btn-save-to-item:hover { background: #15803d; }
        .customer-panel { display: grid; grid-template-columns: 1.7fr 0.9fr; gap: 20px; margin-bottom: 20px; }
        .customer-card { background: #fff; border: 1px solid #e8edf5; border-radius: 18px; padding: 20px; box-shadow: 0 10px 24px rgba(15,23,42,.05); }
        .item-dropdown { position: absolute; top: calc(100% + 6px); background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 16px 40px rgba(15,23,42,.14); z-index: 9999; display: none; max-height: 340px; min-width: 320px; overflow-y: auto; box-sizing: border-box; }
        .item-dropdown.open { display: block; }
        .party-dd-header, .item-dd-header { position: sticky; top: 0; z-index: 10; background: #f8fbff; padding: 12px 14px; color: #2563eb; font-size: 13px; font-weight: 700; cursor: pointer; border-bottom: 1px solid #e2e8f0; }
        .party-dd-row, .item-dd-row { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 14px; cursor: pointer; border-bottom: 1px solid #f1f5f9; }
        .party-dd-row:hover, .item-dd-row:hover { background: #f3f5ff; }
        .kb-highlight { background-color: #eef2ff !important; }
        @media (max-width: 960px) { .invoice-bottom { grid-template-columns: 1fr; } .customer-panel { grid-template-columns: 1fr; } }
        @media (max-width: 960px) { .product-cost-grid { grid-template-columns: 1fr 1fr; } .inv-totals-row { grid-template-columns: 1fr 1fr; } .bottom-grid { grid-template-columns: 1fr; } }
        @media (max-width: 720px) { .product-cost-grid { grid-template-columns: 1fr; } .inv-totals-row { grid-template-columns: 1fr; } }

        /* ── Add-Item-style fields (HSN search, Unit, Category, Pricing, Stock) ── */
        .mfg{display:flex;flex-direction:column;gap:6px;}
        .mfg label{font-size:12px;font-weight:700;color:#475569;text-transform:uppercase;letter-spacing:.02em;}
        .mfg label.req::after{content:" *";color:#ef4444;}
        .mfg input, .mfg select{width:100%;border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px;background-color:#fff;color:#0f172a;font-size:14px;outline:none;box-sizing:border-box;}
        .mfg select{
            appearance:none;-webkit-appearance:none;-moz-appearance:none;
            background-image:url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat:no-repeat;background-position:right 12px center;background-size:14px;padding-right:32px !important;
        }
        .mfg input:focus, .mfg select:focus{outline:none;border-color:#2563eb;box-shadow:0 0 0 4px rgba(37,99,235,.12);}
        .mfg .fi{width:100%;border:1px solid #e2e8f0;border-radius:10px;padding:10px 12px;background-color:#fff;color:#0f172a;font-size:14px;box-sizing:border-box;}
        .select-unit-btn{background:#eef2fa;color:#2563eb;border:1px solid #e2e8f0;border-radius:6px;padding:8px 14px;font-size:12.5px;font-weight:600;cursor:pointer;width:100%;}
        .assign-code-btn{background:#eef2fa;color:#2563eb;border:1px solid #e2e8f0;border-radius:6px;padding:8px 14px;font-size:11.5px;font-weight:600;cursor:pointer;white-space:nowrap;}
        .hsn-dropdown { display: none; position: absolute; top: 100%; left: 0; right: 0; z-index: 50; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 8px 24px rgba(0,0,0,0.12); max-height: 240px; overflow-y: auto; margin-top: 4px; }
        .hsn-dropdown.open { display: block; }
        .hsn-dd-row { padding: 9px 12px; cursor: pointer; border-bottom: 1px solid #f1f1f1; display: flex; align-items: baseline; gap: 10px; }
        .hsn-dd-row:last-child { border-bottom: none; }
        .hsn-dd-row:hover, .hsn-dd-row.active { background: #eef4ff; }
        .hsn-dd-code { font-weight: 700; color: #2563eb; font-size: 13.5px; flex-shrink: 0; }
        .hsn-dd-desc { font-size: 12.5px; color: #475569; }
        .hsn-dd-empty { padding: 12px; font-size: 12.5px; color: #94a3b8; text-align: center; }
        .kb-highlight { background-color: #eef2ff !important; outline: 1px solid #a5b4fc; }
        .item-tabs{display:flex;gap:24px;border-bottom:1px solid #e8edf5;margin-bottom:18px;margin-top:24px;}
        .item-tab{padding:8px 0;font-size:13px;font-weight:600;color:#64748b;cursor:pointer;border-bottom:2px solid transparent;}
        .item-tab.active{color:#e5484d;border-bottom-color:#e5484d;}
        .price-section{padding:0;margin-bottom:24px;}
        .price-section-title{font-size:14px;font-weight:700;color:#0f172a;margin-bottom:14px;}
        .price-fields-row{display:grid;grid-template-columns:1fr 1fr;gap:20px;}
        .fi-group{display:flex;}
        .fi-group input{border:none !important;border-bottom:1.5px solid #d8dfec !important;border-radius:0 !important;background:transparent !important;flex:1 1 0 !important;min-width:80px !important;width:auto !important;padding:8px 2px;font-size:14px;min-height:38px;box-sizing:border-box;}
        .fi-group input:focus{border-bottom-color:#2563eb !important;box-shadow:none !important;}
        .fi-group select{border:none !important;border-bottom:1.5px solid #d8dfec !important;border-radius:0 !important;background-color:transparent !important;width:140px !important;min-width:140px !important;flex:0 0 140px !important;padding:8px 24px 8px 10px !important;font-size:14px;min-height:38px;box-sizing:border-box;}
        .fi-group select:focus{border-bottom-color:#2563eb !important;box-shadow:none !important;}
        .wholesale-link{color:#2563eb;font-size:12.5px;font-weight:600;cursor:pointer;margin-top:12px;display:inline-flex;align-items:center;gap:4px;}
        .price-cards-row{display:grid;grid-template-columns:1fr 1fr;gap:24px;padding-top:20px;border-top:1px solid #e8edf5;}
        .stock-row{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;margin-bottom:14px;}
        .costing-extra-row{display:grid;grid-template-columns:1fr 1fr 200px 1fr;gap:14px;align-items:end;margin-bottom:18px;}
        .costing-extra-row2{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;margin-bottom:18px;}
        @media screen and (max-width: 768px) {
            .costing-extra-row,.costing-extra-row2,.stock-row { grid-template-columns: 1fr !important; gap: 16px !important; }
            .price-fields-row,.price-cards-row { grid-template-columns: 1fr !important; gap: 18px !important; }
            .fi-group { flex-direction: column !important; gap: 10px; }
            .fi-group input,.fi-group select { width: 100% !important; flex: none !important; min-height: 44px; font-size: 15px !important; padding: 8px 6px !important; }
            .mfg select,.mfg .fi { min-height: 44px; font-size: 15px !important; }
        }
    </style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <!-- 🚀 REMOVED THE BLUE "PC" BADGE HERE -->
            <div class="topbar-title page-title">Product Costing</div>
            <div class="topbar-actions">
                <a href="product_list.php" class="btn btn-outline">← Back to List</a>
            </div>
        </div>

        <div class="content">
            <div class="inv-page">
                <div class="inv-topbar">
                    <div class="inv-title-row">
                        <h2>Product Costing</h2>
                    </div>
                </div>

                <div class="inv-body">
                    <?php if (!$hideList): ?>
                    <div class="product-list-panel">
                        <div class="product-list-header">
                            <div>
                                <h3 class="product-list-title">Product Costing List</h3>
                                <p class="product-list-subtitle">Browse products and use the selected item for costing.</p>
                            </div>
                            <div class="product-list-actions">
                                <button type="button" class="tb-btn" onclick="document.getElementById('productListSearch').focus()">🔍</button>
                                <button type="button" class="tb-btn xls-btn" onclick="exportProductList()">XLS</button>
                                <button type="button" class="tb-btn" onclick="window.print()">🖨</button>
                                <button type="button" class="tb-btn" onclick="toggleFilter()">☰</button>
                            </div>
                        </div>
                        <div class="product-list-search">
                            <input type="text" id="productListSearch" placeholder="Search product name" oninput="filterProductList()">
                            <button type="button" onclick="filterProductList()">Search</button>
                        </div>
                        <div class="table-responsive-wrapper" style="overflow-x:auto;">
                            <table class="product-list-table" id="productListTable">
                                <thead>
                                    <tr>
                                        <th>Product</th>
                                        <th>Unit</th>
                                        <th>Sale Price</th>
                                        <th>Tax Rate</th>
                                        <th style="text-align:right;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($itemsList)): ?>
                                        <tr><td colspan="5" class="product-list-empty">No products available.</td></tr>
                                    <?php else: ?>
                                        <?php foreach ($itemsList as $item): ?>
                                            <tr data-id="<?php echo $item['id']; ?>">
                                                <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                                                <td><?php echo htmlspecialchars($item['unit']); ?></td>
                                                <td>₹ <?php echo number_format($item['sale_price'], 2); ?></td>
                                                <td><?php echo htmlspecialchars($item['tax_rate']); ?></td>
                                                <td style="text-align:right; white-space:nowrap;">
                                                    <div style="display:inline-flex; align-items:center; justify-content:flex-end; gap:8px;">
                                                        <button type="button" class="product-action-btn" onclick="setCostProductName(<?php echo json_encode($item['item_name']); ?>)">Use in Costing</button>
                                                        <?php echo costingActionMenu((int)$item['id'], $item['item_name']); ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div id="costingForm">
                        <div class="product-cost-grid">
                            <div class="product-cost-card">
                                <label>Department Name</label>
                                <input type="text" id="costProductName" placeholder="Enter department name">
                                <input type="hidden" id="costProductId"> 
                            </div>
                            <!-- 🚀 NEW FIELD: EXPECTED OUTPUT QTY SO WE CAN CALCULATE PER UNIT COST -->
                            <div class="product-cost-card">
                                <label>Expected Output Qty</label>
                                <input type="number" id="outputQty" value="1" min="1" step="0.01" oninput="updatePerUnitCost()" style="font-weight:800; color:var(--blue);">
                                <div style="font-size:11.5px; color:var(--muted); margin-top:8px; font-weight:600;">Cost Per Unit: <strong id="perUnitCostDisplay" style="color:#0f172a; font-size:14px;">₹0.00</strong></div>
                            </div>
                            <div class="product-cost-card">
                                <label>Costing Date</label>
                                <input type="date" id="costDate" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                            <div class="product-cost-card">
                                <label>Cost Type</label>
                                <select id="costType">
                                    <option value="Manufacturing">Manufacturing Cost</option>
                                    <option value="Purchase">Purchase Cost</option>
                                    <option value="Overheads">Overhead Cost</option>
                                </select>
                            </div>
                        </div>

                        <!-- 🚀 Add-Item-style fields: HSN search, Unit, Category, Item Code -->
                        <div class="costing-extra-row">
                            <div class="mfg" style="position:relative;">
                                <label>Product HSN</label>
                                <input type="text" id="costHsnInput" placeholder="🔍 Search HSN (code or product name)" autocomplete="off">
                                <div id="costHsnDropdown" class="hsn-dropdown"></div>
                            </div>
                            <div class="mfg">
                                <label>&nbsp;</label>
                                <button type="button" class="select-unit-btn" id="costSelectUnitBtn" onclick="document.getElementById('costUnitSelect').style.display='block';this.style.display='none';">Select Unit</button>
                                <select id="costUnitSelect" class="fi" style="display:none;">
                                    <option value="PCS">PCS</option>
                                    <option value="KG">KG</option>
                                    <option value="Box">Box</option>
                                    <option value="Meter">Meter</option>
                                    <option value="Litre">Litre</option>
                                    <option value="Dozen">Dozen</option>
                                    <option value="Bag">Bag</option>
                                </select>
                            </div>
                            <div class="mfg">
                                <label>Category</label>
                                <select id="costCategorySelect" class="fi" onchange="handleCostCategoryChange(this)">
                                    <option value="">Select Category</option>
                                    <?php foreach ($allCategories as $cat): ?>
                                        <option><?php echo htmlspecialchars($cat); ?></option>
                                    <?php endforeach; ?>
                                    <option value="__add_new__">+ Add Category</option>
                                </select>
                            </div>
                            <div class="mfg">
                                <label>Product Code</label>
                                <input type="text" id="costItemCodeInput" placeholder="Not assigned">
                            </div>
                        </div>

                        <div class="table-responsive-wrapper">
                            <table class="cost-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Item</th>
                                        <th>Qty</th>
                                        <th>Cost / Unit</th>
                                        <th>Discount</th>
                                        <th>Tax %</th>
                                        <th>Amount</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody id="costItemsBody"></tbody>
                            </table>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 4px; flex-wrap: wrap; gap: 20px;">
                            <div style="display: flex; gap: 20px; align-items: center;">
                                <button type="button" class="add-row-btn" onclick="addCostRow()">+ ADD ROW</button>
                            </div>
                            <div style="display: flex; gap: 14px; align-items: center;">
                                <button type="button" onclick="saveCosting()" style="border: none; background: #16a34a; color: #fff; padding: 10px 20px; font-size: 13px; font-weight: 700; border-radius: 10px; cursor: pointer; box-shadow: 0 8px 20px rgba(22,163,74,.16); margin: 0; transition: background 0.2s;" onmouseover="this.style.background='#15803d'" onmouseout="this.style.background='#16a34a'">Save to Department</button>
                            </div>
                        </div>

                        <div class="inv-totals-row">
                            <span>Total Qty: <span id="summaryQty">0</span></span>
                            <span>Discount: <span id="summaryDiscount">₹0.00</span></span>
                            <span>Tax: <span id="summaryTax">₹0.00</span></span>
                            <span>Amount: <span id="summaryAmount">₹0.00</span></span>
                        </div>

                        <div class="invoice-bottom">
                            <div class="invoice-bottom-card invoice-summary-card">
                                <div class="summary-row">
                                    <label><input type="checkbox" id="roundOff" onchange="updateBalance()"> Round Off</label>
                                    <input type="text" id="roundOffValue" placeholder="0.00" oninput="updateBalance()">
                                </div>
                                <div class="summary-field">
                                    <label>Total</label>
                                    <input type="text" id="totalValue" readonly value="₹0.00">
                                </div>
                                <div class="summary-field">
                                    <label>Received</label>
                                    <input type="number" min="0" step="0.01" id="receivedValue" placeholder="0.00" oninput="updateBalance()">
                                </div>
                                <div class="summary-balance">
                                    <span>Balance</span>
                                    <strong id="balanceValue">₹0.00</strong>
                                </div>
                                <div id="cgstRow" class="final-total-row" style="display:none;">
                                    <label style="font-weight:600; font-size:13px; color:#64748b;">CGST</label>
                                    <input type="text" id="cgstAmt" readonly style="width:140px; text-align:right; font-weight:700; font-size:13px; color:#475569; border:none; background:transparent; padding:0 10px;">
                                </div>
                                <div id="sgstRow" class="final-total-row" style="display:none;">
                                    <label style="font-weight:600; font-size:13px; color:#64748b;">SGST</label>
                                    <input type="text" id="sgstAmt" readonly style="width:140px; text-align:right; font-weight:700; font-size:13px; color:#475569; border:none; background:transparent; padding:0 10px;">
                                </div>
                                <div id="igstRow" class="final-total-row" style="display:none;">
                                    <label style="font-weight:600; font-size:13px; color:#64748b;">IGST</label>
                                    <input type="text" id="igstAmt" readonly style="width:140px; text-align:right; font-weight:700; font-size:13px; color:#475569; border:none; background:transparent; padding:0 10px;">
                                </div>
                            </div>
                        </div>

                        <div class="invoice-actions">
                            <button type="button" class="btn-outline" onclick="printInvoice()" id="printButton"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:16px;height:16px;vertical-align:-3px;margin-right:6px;"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>Print</button>
                            <button type="button" class="btn-primary" onclick="saveCosting()">Save</button>
                        </div>
                        <div id="invoiceStatus" class="invoice-status" style="margin-top:12px; color:#2563eb; font-weight:700; font-size:13px; text-align:right;"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const costBody = document.getElementById('costItemsBody');
    const summaryQty = document.getElementById('summaryQty');
    const summaryDiscount = document.getElementById('summaryDiscount');
    const summaryTax = document.getElementById('summaryTax');
    const summaryAmount = document.getElementById('summaryAmount');
    const roundOffCheckbox = document.getElementById('roundOff');
    const roundOffValue = document.getElementById('roundOffValue');
    const receivedValue = document.getElementById('receivedValue');
    const totalValue = document.getElementById('totalValue');
    const balanceValue = document.getElementById('balanceValue');
    const invoiceStatus = document.getElementById('invoiceStatus');
    const printButton = document.getElementById('printButton');
    let invoiceGenerated = false;

    const ITEMS = <?php echo json_encode($itemsList); ?>;
    const PREFILL_PRODUCT_NAME = <?php echo json_encode($prefillProductName); ?>;
    const PREFILL_ITEM_DATA = <?php echo json_encode($prefillItemData); ?>;
    const PREFILL_COSTING_HISTORY = <?php echo json_encode($prefillCostingHistory); ?>;
    const PREFILL_COSTING_ITEMS = <?php echo json_encode($prefillCostingItems); ?>;
    const PREFILL_TOTAL_PRODUCED_OR_ADDED = <?php echo json_encode($prefillTotalProducedOrAdded ?? 0); ?>;
    const HIDE_LIST = <?php echo json_encode($hideList); ?>;
    const PREFILL_IS_MFG_DEPT = <?php echo json_encode($prefillIsMfgDept); ?>;
    const PREFILL_DEPT_ID = <?php echo json_encode($prefillDeptId); ?>;
    const DISPLAY_HEADER_URL = <?php echo json_encode($displayHeaderUrl); ?>;
    const PRINT_LOGO_URL = <?php echo json_encode($printLogoPath); ?>;
    const COMPANY_DETAILS = <?php echo json_encode($compDetails); ?>;
    const TAX_RATES = <?php echo json_encode($taxRates); ?>;

    function fmt(n) {
        const val = Number(n || 0);
        if (val % 1 === 0) {
            return '₹' + val.toFixed(0);
        }
        return '₹' + val.toFixed(2);
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function formatNumber(n) {
        if (n === null || n === undefined || n === '') return '';
        const val = parseFloat(String(n).replace(/[^0-9.-]+/g, '')) || 0;
        if (val % 1 === 0) {
            return '₹' + val.toFixed(0);
        }
        return '₹' + val.toFixed(2);
    }

    function parseTaxPercent(val) {
        if (!val) return 0;
        const m = String(val).match(/@([0-9.]+)%/);
        if (m) return parseFloat(m[1]) || 0;
        const num = parseFloat(String(val).replace(/[^0-9.-]+/g, ''));
        return isNaN(num) ? 0 : num;
    }

    function filterProductList() {
        const query = document.getElementById('productListSearch').value.toLowerCase().trim();
        const rows = document.querySelectorAll('#productListTable tbody tr');
        rows.forEach(row => {
            const name = row.children[0]?.textContent?.toLowerCase() || '';
            const unit = row.children[1]?.textContent?.toLowerCase() || '';
            const price = row.children[2]?.textContent?.toLowerCase() || '';
            const tax = row.children[3]?.textContent?.toLowerCase() || '';
            row.style.display = (name.includes(query) || unit.includes(query) || price.includes(query) || tax.includes(query)) ? '' : 'none';
        });
    }

    function hideDropdown(el) {
        if (!el) return;
        el.classList.remove('open');
    }

    function hideAllDropdowns() {
        document.querySelectorAll('.item-dropdown, .party-dropdown').forEach(hideDropdown);
    }

    function alignDropdown(inputEl, dropdownId) {
        const dd = document.getElementById(dropdownId);
        if (!dd || !inputEl) return;
        const inputRect = inputEl.getBoundingClientRect();
        const dropdownHeight = 190;
        const gap = 6;
        const spaceBelow = window.innerHeight - inputRect.bottom;
        const spaceAbove = inputRect.top;

        dd.style.position = 'fixed';
        dd.style.width = inputRect.width + 'px';
        dd.style.left = inputRect.left + 'px';

        if (spaceBelow < dropdownHeight + gap && spaceAbove > dropdownHeight + gap) {
            dd.style.top = (inputRect.top - dropdownHeight - gap) + 'px';
        } else {
            dd.style.top = (inputRect.bottom + gap) + 'px';
        }

        dd.classList.add('open');
    }

    // Returns total qty of item that was saved in the DB for the product currently being edited
    function getSavedQty(it) {
        if (!it || !Array.isArray(PREFILL_COSTING_ITEMS) || PREFILL_COSTING_ITEMS.length === 0) return 0;
        let saved = 0;
        const prodStock = typeof PREFILL_TOTAL_PRODUCED_OR_ADDED !== 'undefined' ? PREFILL_TOTAL_PRODUCED_OR_ADDED : 0;
        const outQty = PREFILL_COSTING_HISTORY ? (parseFloat(PREFILL_COSTING_HISTORY.output_qty || 1) || 1) : 1;
        PREFILL_COSTING_ITEMS.forEach(ci => {
            let rowQty = 0;
            if (it.id && ci.item_id && parseInt(ci.item_id) === parseInt(it.id)) {
                rowQty = parseFloat(ci.qty || 0);
            } else if (ci.item_name && it.item_name && ci.item_name.toLowerCase().trim() === it.item_name.toLowerCase().trim()) {
                rowQty = parseFloat(ci.qty || 0);
            }
            if (rowQty > 0) {
                saved += (rowQty / outQty) * Math.max(outQty, prodStock);
            }
        });
        return saved;
    }

    // Returns total qty already entered in all rows for a given item_id (excluding current row)
    function getUsedQty(itemId, excludeRowId) {
        let used = 0;
        const formOutQty = parseFloat(document.getElementById('outputQty')?.value || 1) || 1;
        const formProdInput = parseFloat(document.getElementById('productionQty')?.value || 0);
        const prefillStock = typeof PREFILL_TOTAL_PRODUCED_OR_ADDED !== 'undefined' ? PREFILL_TOTAL_PRODUCED_OR_ADDED : 0;
        const formProdQty = formProdInput > 0 ? formProdInput : Math.max(formOutQty, prefillStock);

        document.querySelectorAll('#costItemsBody tr').forEach(tr => {
            if (excludeRowId && tr.id === 'row-' + excludeRowId) return;
            const idInput = tr.querySelector('.item-id-input');
            const nameInput = tr.querySelector('.item-name-input');
            const qtyInput = tr.querySelector('.qty-input');
            const rowItemId = idInput ? parseInt(idInput.value || 0) : 0;
            const rowItemName = nameInput ? nameInput.value.toLowerCase().trim() : '';
            const targetItem = ITEMS.find(i => parseInt(i.id) === parseInt(itemId));
            const targetName = targetItem ? targetItem.item_name.toLowerCase().trim() : '';

            if ((itemId && rowItemId === parseInt(itemId)) || (targetName && rowItemName === targetName)) {
                const rQty = parseFloat(qtyInput?.value || 0);
                if (rQty > 0) {
                    used += (rQty / formOutQty) * formProdQty;
                }
            }
        });
        return used;
    }

    function filterItems(id, q, inputEl) {
        const dd = document.getElementById('itemDd-' + id);
        if (!inputEl || !dd) return;
        q = (q || '').toLowerCase();
        const filtered = ITEMS.filter(it => it.item_name.toLowerCase().includes(q));
        let html = filtered.map(it => {
            const usedQty = getUsedQty(it.id, id);
            const savedQty = getSavedQty(it);
            const qty = (parseFloat(it.current_stock || 0) + savedQty) - usedQty;
            const qtyLabel = qty % 1 === 0 ? qty.toFixed(0) : qty.toFixed(2);
            const isRaw = it.item_type === 'raw_material';
            const qtyColor = isRaw && qty <= 0 ? '#e11d48' : (isRaw ? '#16a34a' : '#8792a2');
            return `<div class="item-dd-row" onclick='selectItem(event, ${id}, ${JSON.stringify(it).replace(/'/g, "&#39;")})'>
                <span>${it.item_name}</span><span style="color:${qtyColor};font-size:12px;">Qty: ${qtyLabel} ${it.unit||''}</span>
            </div>`;
        }).join('');
        if (!html) html = '<div style="padding:14px;color:#8792a2;font-size:12px;text-align:center;">No items found</div>';
        dd.innerHTML = html;
        alignDropdown(inputEl, 'itemDd-' + id);
    }

    function selectItem(e, id, it) {
        if (e) e.stopPropagation();
        const tr = document.getElementById('row-' + id);
        if (!tr) return;
        tr.querySelector('.item-name-input').value = it.item_name;
        tr.querySelector('.item-id-input').value = it.id;
        tr.querySelector('.cost-input').value = it.sale_price || 0;
        const taxSelect = tr.querySelector('.tax-select');
        if (taxSelect && it.tax_rate) {
            taxSelect.value = it.tax_rate;
        }
        hideAllDropdowns();
        const qtyInp = tr.querySelector('.qty-input');
        if (qtyInp) {
            qtyInp.focus();
            try { qtyInp.select(); } catch(err){}
        }
        recalculate();
    }

    function exportProductList() {
        alert('Export is not implemented yet, but the UI is ready.');
    }

    function toggleFilter() {
        alert('Filter panel is not implemented yet.');
    }

    document.addEventListener('click', function(e) {
        if (!e.target.closest('.item-name-input') && !e.target.closest('.item-dropdown')) {
            document.querySelectorAll('.item-dropdown').forEach(hideDropdown);
        }
    });

    function addCostRow() {
        const index = costBody.children.length + 1;
        const tr = document.createElement('tr');
        tr.id = 'row-' + index;
        const taxOptions = TAX_RATES.map(r => `<option value="${r}">${r}</option>`).join('');
        tr.innerHTML = `
            <td style="text-align:center; font-weight:700;">${index}</td>
            <td style="position:relative;">
                <input type="text" class="item-name-input" placeholder="Item name" autocomplete="off"
                       oninput="filterItems(${index}, this.value, this)"
                       onfocus="filterItems(${index}, this.value, this)"
                       onclick="filterItems(${index}, this.value, this)">
                <input type="hidden" class="item-id-input">
                <div class="item-dropdown" id="itemDd-${index}"></div>
            </td>
            <td><input type="number" min="0" step="1" class="qty-input" value="0" oninput="recalculate()" onchange="recalculate()"></td>
            <td><input type="number" min="0" step="0.01" class="cost-input" value="0" oninput="recalculate()" onchange="recalculate()"></td>
            <td><input type="number" min="0" step="0.01" class="discount-input" value="0" oninput="recalculate()" onchange="recalculate()"></td>
            <td>
                <select class="tax-select" onchange="recalculate()" style="width:100%;border-radius:6px;padding:8px;border:1px solid #d8dfec;background:#fff;">
                    ${taxOptions}
                </select>
            </td>
            <td><input type="text" class="amount-input" value="₹0.00" readonly tabindex="-1"></td>
            <td style="text-align:center;"><button type="button" onclick="removeRow(this)" style="border:none;background:transparent;color:#ef4444;font-weight:700;cursor:pointer;">✕</button></td>
        `;
        costBody.appendChild(tr);
        recalculate();
    }

    function removeRow(button) {
        const tr = button.closest('tr');
        if (!tr) return;
        tr.remove();
        Array.from(costBody.children).forEach((row, idx) => {
            row.children[0].textContent = idx + 1;
        });
        recalculate();
    }

    // 🚀 NEW: Math to calculate PER UNIT COST
    function updatePerUnitCost(finalTotal = null) {
        if (finalTotal === null) {
            const totalStr = document.getElementById('totalValue').value;
            finalTotal = parseFloat(totalStr.replace(/[^0-9.-]+/g, '')) || 0;
            
            if(document.getElementById('roundOff').checked) {
                const roundOffAmt = parseFloat(document.getElementById('roundOffValue').value) || 0;
                finalTotal += roundOffAmt;
            }
        }
        
        let outQty = parseFloat(document.getElementById('outputQty').value) || 1;
        if (outQty <= 0) outQty = 1; // Prevent division by zero
        
        const perUnit = finalTotal / outQty;
        document.getElementById('perUnitCostDisplay').textContent = fmt(perUnit);
        return perUnit;
    }

    function recalculate() {
        let totalQty = 0;
        let totalDiscount = 0;
        let totalTax = 0;
        let totalAmount = 0;
        let total_cgst = 0;
        let total_sgst = 0;
        let total_igst = 0;

        Array.from(costBody.children).forEach(row => {
            const qty = parseFloat(row.querySelector('.qty-input').value) || 0;
            const cost = parseFloat(row.querySelector('.cost-input').value) || 0;
            const discount = parseFloat(row.querySelector('.discount-input').value) || 0;
            let taxPct = 0;
            const taxSelect = row.querySelector('.tax-select');
            if (taxSelect) {
                taxPct = parseTaxPercent(taxSelect.value);
            } else {
                taxPct = parseFloat(row.querySelector('.tax-input')?.value) || 0;
            }
            const rowValue = qty * cost;
            const discountAmount = Math.min(rowValue, discount);
            const taxableValue = rowValue - discountAmount;
            const taxAmount = taxableValue * (taxPct / 100);
            const rowTotal = taxableValue + taxAmount;

            const taxStr = row.querySelector('.tax-select')?.value || row.querySelector('.tax-input')?.value || '';
            if (taxAmount > 0) {
                if (/IGST/i.test(taxStr)) {
                    total_igst += taxAmount;
                } else if (/GST/i.test(taxStr)) {
                    total_cgst += taxAmount / 2;
                    total_sgst += taxAmount / 2;
                } else {
                    total_cgst += taxAmount / 2;
                    total_sgst += taxAmount / 2;
                }
            }

            row.querySelector('.amount-input').value = fmt(rowTotal);
            totalQty += qty;
            totalDiscount += discountAmount;
            totalTax += taxAmount;
            totalAmount += rowTotal;
        });

        summaryQty.textContent = totalQty;
        summaryDiscount.textContent = fmt(totalDiscount);
        summaryTax.textContent = fmt(totalTax);
        summaryAmount.textContent = fmt(totalAmount);
        totalValue.value = fmt(totalAmount);

        const cgstEl = document.getElementById('cgstRow');
        const sgstEl = document.getElementById('sgstRow');
        const igstEl = document.getElementById('igstRow');
        const cgstAmtEl = document.getElementById('cgstAmt');
        const sgstAmtEl = document.getElementById('sgstAmt');
        const igstAmtEl = document.getElementById('igstAmt');

        if (cgstAmtEl) cgstAmtEl.value = fmt(total_cgst);
        if (sgstAmtEl) sgstAmtEl.value = fmt(total_sgst);
        if (igstAmtEl) igstAmtEl.value = fmt(total_igst);

        if (cgstEl) cgstEl.style.display = total_cgst > 0 ? 'block' : 'none';
        if (sgstEl) sgstEl.style.display = total_sgst > 0 ? 'block' : 'none';
        if (igstEl) igstEl.style.display = total_igst > 0 ? 'block' : 'none';

        updateBalance();
    }

    function updateBalance() {
        const total = parseFloat(totalValue.value.replace(/[^0-9.-]+/g, '')) || 0;
        const received = parseFloat(receivedValue.value) || 0;
        const roundOff = parseFloat(roundOffValue.value) || 0;
        const roundOn = roundOffCheckbox.checked;
        const finalTotal = total + (roundOn ? roundOff : 0);
        const balance = finalTotal - received;
        balanceValue.textContent = fmt(balance);
        
        updatePerUnitCost(finalTotal);
    }

    function toggleCostingSection(show) {
        const section = document.getElementById('costingForm');
        const intro = document.getElementById('costingIntro');
        if (show) {
            section.classList.add('active');
            intro.style.display = 'none';
            section.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else {
            section.classList.remove('active');
            intro.style.display = 'block';
        }
    }

    function showCostingForm(productName = '') {
        if (productName) {
            document.getElementById('costProductName').value = productName;
        }
        const form = document.getElementById('costingForm');
        if (form) {
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
        document.getElementById('costProductName').focus();
    }

    function setCostProductName(productName) {
        showCostingForm(productName);
        let targetRow = null;
        if (costBody.children.length === 1 && costBody.firstElementChild.querySelector('.item-name-input').value.trim() === '') {
            targetRow = costBody.firstElementChild;
        } else {
            addCostRow();
            targetRow = costBody.lastElementChild;
        }
        if (targetRow) {
            targetRow.querySelector('.item-name-input').value = productName || '';
            const match = ITEMS.find(it => it.item_name === productName || String(it.id) === String(productName));
            if (match) {
                document.getElementById('costProductId').value = match.id;
                targetRow.querySelector('.item-id-input').value = match.id || '';
                if (targetRow.querySelector('.cost-input') && (match.sale_price || match.sale_price === 0)) targetRow.querySelector('.cost-input').value = match.sale_price || 0;
                if (targetRow.querySelector('.tax-select') && match.tax_rate) {
                    targetRow.querySelector('.tax-select').value = match.tax_rate;
                }
            }
            recalculate();
        }
    }

    function resetCosting() {
        costBody.innerHTML = '';
        document.getElementById('costProductName').value = '';
        document.getElementById('costProductId').value = '';
        document.getElementById('outputQty').value = '1';
        document.getElementById('costDate').value = new Date().toISOString().split('T')[0];
        document.getElementById('costType').value = 'Manufacturing';
        
        const deptIdEl = document.getElementById('productionDeptId');
        if (deptIdEl) deptIdEl.value = '';
        const prodQtyEl = document.getElementById('productionQty');
        if (prodQtyEl) prodQtyEl.value = '';

        roundOffCheckbox.checked = false;
        roundOffValue.value = '';
        receivedValue.value = '';
        totalValue.value = '₹0.00';
        balanceValue.textContent = '₹0.00';
        document.getElementById('perUnitCostDisplay').textContent = '₹0.00';
        if (PREFILL_PRODUCT_NAME) {
            document.getElementById('costProductName').value = PREFILL_PRODUCT_NAME;
        }
        addCostRow();
        recalculate();
    }

    function generateInvoice(printAfter) {
        const companyName = <?php echo json_encode($_SESSION['company_name'] ?? ''); ?>;
        const productName = document.getElementById('costProductName').value || '';
        const date = document.getElementById('costDate').value || '';
        const outQty = parseFloat(document.getElementById('outputQty').value) || 1;
        const comp = COMPANY_DETAILS || {};

        let rowsHtml = '';
        let total_cgst = 0, total_sgst = 0, total_igst = 0;
        Array.from(costBody.children).forEach((row, idx) => {
            const item = row.querySelector('.item-name-input')?.value || '';
            const qty = parseFloat(row.querySelector('.qty-input')?.value) || 0;
            const cost = parseFloat(row.querySelector('.cost-input')?.value) || 0;
            const discount = parseFloat(row.querySelector('.discount-input')?.value) || 0;
            const taxStr = row.querySelector('.tax-select')?.value || row.querySelector('.tax-input')?.value || '';
            const amountStr = row.querySelector('.amount-input')?.value || '';
            const taxPct = parseTaxPercent(taxStr);
            const rowValue = qty * cost;
            const discountAmt = Math.min(rowValue, discount);
            const taxableValue = rowValue - discountAmt;
            const taxAmt = taxableValue * (taxPct / 100);
            let cgst = 0, sgst = 0, igst = 0;
            if (taxAmt > 0) {
                if (/IGST/i.test(taxStr)) { igst = taxAmt; } else { cgst = taxAmt / 2; sgst = taxAmt / 2; }
            }
            total_cgst += cgst; total_sgst += sgst; total_igst += igst;
            rowsHtml += `<tr>
                <td style="text-align: center; color: #94a3b8; font-weight: 500;">${idx+1}</td>
                <td style="font-weight: 700; color: #0f172a;">${escapeHtml(item)}</td>
                <td style="text-align: right; font-weight: 600;">${qty}</td>
                <td style="text-align: right;">₹${formatNumber(cost)}</td>
                <td style="text-align: right; color: #64748b;">${discountAmt > 0 ? ('₹' + formatNumber(discountAmt)) : '—'}</td>
                <td style="text-align: right; color: #475569;">${cgst > 0 ? ('₹' + formatNumber(cgst)) : '<span style="color:#cbd5e1;">—</span>'}</td>
                <td style="text-align: right; color: #475569;">${sgst > 0 ? ('₹' + formatNumber(sgst)) : '<span style="color:#cbd5e1;">—</span>'}</td>
                <td style="text-align: right; color: #475569;">${igst > 0 ? ('₹' + formatNumber(igst)) : '<span style="color:#cbd5e1;">—</span>'}</td>
                <td style="text-align: right; font-weight: 700; color: #0f172a;">${amountStr}</td>
            </tr>`;
        });

        const totalAmountStr = document.getElementById('totalValue').value || '₹0.00';
        const roundOffAmt = roundOffCheckbox.checked ? (parseFloat(roundOffValue.value) || 0) : 0;
        const perUnitCostStr = document.getElementById('perUnitCostDisplay').textContent || '₹0.00';

        const logoBlock = PRINT_LOGO_URL
            ? `<div class="logo-box"><img src="${PRINT_LOGO_URL}" alt="Company Logo"></div>`
            : `<div class="logo-box logo-placeholder">Add Logo</div>`;

        const invoiceHtml = `
            <!doctype html>
            <html>
            <head>
                <meta charset="utf-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Costing - ${escapeHtml(productName)}</title>
                <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
                <style>
                    body { font-family: 'Inter', -apple-system, sans-serif; background: #f8fafc; padding: 30px 20px; color: #1e293b; margin: 0; }
                    .print-btn { text-align: center; margin-bottom: 24px; }
                    .print-btn button { background: #0f172a; color: #fff; border: none; padding: 12px 28px; border-radius: 8px; font-weight: 700; font-size: 14px; cursor: pointer; }
                    .inv-box { max-width: 840px; margin: 0 auto; background: #fff; border-radius: 12px; padding: 40px; border: 1px solid #e2e8f0; }
                    .header-top { display:flex; justify-content:space-between; align-items:center; font-size:12px; color:#1e293b; margin-bottom:12px; padding-bottom:8px; border-bottom:1px solid #cbd5e1; }
                    .header-top-left, .header-top-right { width:33%; }
                    .header-top-center { width:34%; text-align:center; font-weight:800; letter-spacing:1px; }
                    .header-block { display:flex; gap:20px; margin-bottom:18px; align-items:flex-start; }
                    .header-logo { width:110px; }
                    .logo-box { width:110px; height:90px; border:1px solid #cbd5e1; display:flex; align-items:center; justify-content:center; background:#f8fafc; padding:10px; border-radius:6px; overflow:hidden; }
                    .logo-box img { width:100%; height:100%; object-fit:contain; }
                    .logo-placeholder { color:#94a3b8; font-weight:700; text-align:center; background:#f8fafc; }
                    .header-company { flex:1; text-align:center; padding-top:4px; }
                    .company-title { font-size:24px; font-weight:900; color:#0f172a; text-transform:uppercase; letter-spacing:0.5px; }
                    .company-sub { font-size:12px; color:#64748b; font-weight:700; margin-top:4px; letter-spacing:0.5px; }
                    .company-address, .company-contact, .company-gstin { font-size:12px; color:#475569; margin-top:6px; }
                    .company-contact { font-weight:600; }
                    .header-meta { width:220px; }
                    .meta-box { border:1px solid #cbd5e1; padding:10px 12px; border-radius:6px; background:#fff; font-size:12px; color:#0f172a; line-height:1.7; }
                    .info-row { display:flex; gap:18px; margin-top:10px; margin-bottom: 24px; }
                    .info-box { flex:1; border:1px solid #cbd5e1; background:#fff; padding:12px; border-radius:8px; }
                    .info-title { font-weight:800; font-size:13px; margin-bottom:10px; color:#0f172a; }
                    .info-grid { font-size:12px; color:#475569; display:grid; grid-template-columns:1fr; gap:8px; }
                    .table-wrapper { width: 100%; overflow-x: auto; }
                    table.inv-table { width: 100%; border-collapse: collapse; margin-bottom: 24px; min-width: 600px; border: 1px solid #cbd5e1; }
                    table.inv-table th { background: #f1f5f9; color: #1e293b; padding: 8px 6px; font-size: 10px; font-weight: 800; text-transform: uppercase; border: 1px solid #cbd5e1; }
                    table.inv-table td { padding: 8px 6px; border: 1px solid #cbd5e1; font-size: 12px; color: #334155; }
                    .bottom-section { display: flex; justify-content: flex-end; }
                    .summary-box { width: 320px; }
                    .summary-row { display: flex; justify-content: space-between; padding: 4px 0; font-size: 13px; color: #475569; }
                    .summary-value { font-weight: 600; color: #0f172a; }
                    .summary-total { font-size: 16px; font-weight: 900; color: #0f172a; border-top: 1px solid #e2e8f0; border-bottom: 2px double #cbd5e1; padding: 8px 0; margin: 6px 0; }
                    .summary-perunit { color: #2563eb; }
                    .summary-perunit .summary-value { color: #2563eb; font-size: 16px; }
                    .sig-area { display: flex; justify-content: flex-end; margin-top: 30px; }
                    .sig-container { text-align: center; width: 220px; }
                    .sig-label-for { font-size: 10px; color: #64748b; text-transform: uppercase; margin-bottom: 24px; }
                    .sig-name { font-family: 'Brush Script MT', 'Segoe Script', cursive; font-size: 22px; color: #0f172a; min-height: 28px; }
                    .sig-bar { border-top: 1px solid #e2e8f0; padding-top: 4px; font-size: 11px; font-weight: 700; color: #475569; }
                    .footer-note { text-align: center; font-size: 10px; color: #94a3b8; margin-top: 40px; border-top: 1px solid #f1f5f9; padding-top: 12px; text-transform: uppercase; }
                    @media print {
                        body { background: #fff; padding: 0; color: #000; }
                        .inv-box { box-shadow: none; padding: 0; border-radius: 0; max-width: 100%; border: none; }
                        .print-btn { display: none !important; }
                    }
                </style>
            </head>
            <body>
                <div class="print-btn"><button onclick="window.print()">🖨 Print</button></div>
                <div class="inv-box">
                    <div class="header-top">
                        <div class="header-top-left"></div>
                        <div class="header-top-center">PRODUCT COSTING SHEET</div>
                        <div class="header-top-right"></div>
                    </div>

                    <div class="header-block">
                        <div class="header-logo">${logoBlock}</div>
                        <div class="header-company">
                            <div class="company-title">${escapeHtml(companyName || comp.company_name || 'Company Name')}</div>
                            ${comp.business_type ? `<div class="company-sub">${escapeHtml(comp.business_type)}</div>` : ''}
                            ${comp.address ? `<div class="company-address">${escapeHtml(comp.address)}</div>` : ''}
                            ${(comp.phone_number || comp.email) ? `<div class="company-contact">${comp.phone_number ? 'Mobile: ' + escapeHtml(comp.phone_number) : ''}${(comp.phone_number && comp.email) ? ' | ' : ''}${comp.email ? 'Email: ' + escapeHtml(comp.email) : ''}</div>` : ''}
                            ${(comp.gstin || comp.pan) ? `<div class="company-gstin">${comp.gstin ? 'GSTIN - ' + escapeHtml(comp.gstin) : ''}${(comp.gstin && comp.pan) ? ' | ' : ''}${comp.pan ? 'PAN - ' + escapeHtml(comp.pan) : ''}</div>` : ''}
                        </div>
                        <div class="header-meta">
                            <div class="meta-box">
                                <div><strong>Date :</strong> ${escapeHtml(date)}</div>
                                <div><strong>Cost Type :</strong> ${escapeHtml(document.getElementById('costType').value || '')}</div>
                            </div>
                        </div>
                    </div>

                    <div class="info-row">
                        <div class="info-box">
                            <div class="info-title">Product Target</div>
                            <div class="info-grid">
                                <div><strong>Product Name :</strong> ${escapeHtml(productName || 'Unknown Item')}</div>
                                <div><strong>Expected Output Qty :</strong> ${outQty} Units</div>
                            </div>
                        </div>
                    </div>

                    <div class="table-wrapper">
                        <table class="inv-table">
                            <thead>
                                <tr>
                                    <th style="width: 4%; text-align: center;">#</th>
                                    <th style="width: 28%; text-align: left;">Item</th>
                                    <th style="width: 11%; text-align: right;">Quantity</th>
                                    <th style="width: 11%; text-align: right;">Price</th>
                                    <th style="width: 9%; text-align: right;">Disc</th>
                                    <th style="width: 9%; text-align: right;">CGST</th>
                                    <th style="width: 9%; text-align: right;">SGST</th>
                                    <th style="width: 9%; text-align: right;">IGST</th>
                                    <th style="width: 10%; text-align: right;">Amount</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${rowsHtml}
                            </tbody>
                        </table>
                    </div>

                    <div class="bottom-section">
                        <div class="summary-box">
                            ${total_igst > 0 ? `<div class="summary-row"><span class="summary-label">Total IGST:</span><span class="summary-value">+ ₹${formatNumber(total_igst)}</span></div>` : ''}
                            ${total_cgst > 0 ? `<div class="summary-row"><span class="summary-label">Total CGST:</span><span class="summary-value">+ ₹${formatNumber(total_cgst)}</span></div>` : ''}
                            ${total_sgst > 0 ? `<div class="summary-row"><span class="summary-label">Total SGST:</span><span class="summary-value">+ ₹${formatNumber(total_sgst)}</span></div>` : ''}
                            ${roundOffAmt !== 0 ? `<div class="summary-row"><span class="summary-label">Round Off:</span><span class="summary-value">₹${formatNumber(roundOffAmt)}</span></div>` : ''}
                            <div class="summary-row summary-total">
                                <span class="summary-label">Total Amount:</span>
                                <span class="summary-value">${totalAmountStr}</span>
                            </div>
                            <div class="summary-row summary-perunit">
                                <span class="summary-label">Cost Per Unit:</span>
                                <span class="summary-value">${perUnitCostStr}</span>
                            </div>
                        </div>
                    </div>

                    <div class="sig-area">
                        <div class="sig-container">
                            <div class="sig-label-for">For ${escapeHtml(companyName || comp.company_name || '')}</div>
                            <div class="sig-name">${comp.signatory_name ? escapeHtml(comp.signatory_name) : ''}</div>
                            <div class="sig-bar">Authorized Signatory</div>
                        </div>
                    </div>

                    <div class="footer-note">Internal Costing Document · ${escapeHtml(companyName || comp.company_name || '')}</div>
                </div>
            </body>
            </html>`;

        try {
            if (window.invoiceWindow && !window.invoiceWindow.closed) window.invoiceWindow.close();
            window.invoiceWindow = window.open('', 'invoicePreview', 'width=900,height=800');
            if (!window.invoiceWindow) {
                alert('Unable to open invoice preview window. Please allow popups for this site.');
                return;
            }
            if (printAfter) {
                // Print automatically once the popup has fully loaded — no guessing/polling.
                window.invoiceWindow.onload = function() {
                    window.invoiceWindow.focus();
                    window.invoiceWindow.print();
                };
            }
            window.invoiceWindow.document.open();
            window.invoiceWindow.document.write(invoiceHtml);
            window.invoiceWindow.document.close();
            invoiceGenerated = true;
            invoiceStatus.textContent = 'Costing sheet generated. Preview opened in new window.';
            printButton.disabled = false;
        } catch (e) {
            alert('Unable to open invoice preview window. Please allow popups for this site.');
        }
    }

    function printInvoice() {
        // Always regenerate fresh and print only the popup once it has loaded —
        // never falls back to printing the main page.
        generateInvoice(true);
    }

    // 🚀 NEW: SAVE COSTING DIRECTLY TO DATABASE
    // Helper: append all cost-item rows to a FormData so the backend can record consumed raw materials
    function appendCostingRows(fd) {
        document.querySelectorAll('#costItemsBody tr').forEach(tr => {
            const nameVal = (tr.querySelector('.item-name-input')?.value || '').trim();
            if (!nameVal) return;
            fd.append('costing_row_item_id[]', tr.querySelector('.item-id-input')?.value || '');
            fd.append('costing_row_item_name[]', nameVal);
            fd.append('costing_row_qty[]', tr.querySelector('.qty-input')?.value || '0');
            fd.append('costing_row_rate[]', tr.querySelector('.cost-input')?.value || '0');
            fd.append('costing_row_discount[]', tr.querySelector('.discount-input')?.value || '0');
            const amtText = (tr.querySelector('.amount-input')?.value || '0').replace(/[₹,]/g, '');
            fd.append('costing_row_amount[]', amtText);
        });
    }

    function saveCosting() {
        const itemName = document.getElementById('costProductName').value.trim();
        let itemId = document.getElementById('costProductId').value;

        if (!itemName) {
            alert("Please enter a Department Name at the top.");
            document.getElementById('costProductName').focus();
            return;
        }
        
        if (!itemId) {
            const match = ITEMS.find(it => it.item_name.toLowerCase() === itemName.toLowerCase());
            if (match) itemId = match.id;
        }

        // Send the UNIT cost, not the total batch cost!
        const perUnitCost = updatePerUnitCost();

        const btn = document.querySelector('.invoice-actions .btn-primary');
        const origText = btn.textContent;
        btn.textContent = 'Saving...';
        btn.disabled = true;

        const fd = new FormData();
        fd.append('ajax_save_cost', '1');
        fd.append('item_id', itemId || 0);
        fd.append('item_name', itemName);
        fd.append('total_cost', perUnitCost);
        fd.append('production_dept_id', document.getElementById('productionDeptId')?.value || '');
        fd.append('production_qty', document.getElementById('productionQty')?.value || '');
        
        const totalDiscountVal = parseFloat((document.getElementById('summaryDiscount')?.textContent || '0').replace(/[^0-9.-]+/g, '')) || 0;
        const totalAmountVal = parseFloat((document.getElementById('summaryAmount')?.textContent || '0').replace(/[^0-9.-]+/g, '')) || (perUnitCost * (parseFloat(document.getElementById('outputQty')?.value) || 1));
        fd.append('total_discount', totalDiscountVal);
        fd.append('total_amount', totalAmountVal);

        appendCostingRows(fd);

        fetch('product_costing.php', { method: 'POST', body: fd })
        .then(async r => {
            const text = await r.text();
            try { return JSON.parse(text); } catch(e) { throw new Error(text.replace(/<[^>]*>?/gm, '').trim().substring(0, 300) || 'Server error'); }
        })
        .then(res => {
            if(res.success) {
                window.location.href = 'product_list.php';
            } else {
                alert(res.error || 'Failed to save.');
            }
        })
        .catch(err => alert(err.message || 'Network error while saving. Please check your connection.'))
        .finally(() => {
            btn.textContent = origText;
            btn.disabled = false;
        });
    }

    // 🚀 "SAVE TO ITEM" — writes the full Add-Item-style field set (HSN, Unit, Category,
    // Item Code, Pricing, Stock) to the item, then jumps to that item's edit page in
    // the Items module so the client sees every detail there.
    function saveCostingToItem() {
        const itemName = document.getElementById('costProductName').value.trim();
        let itemId = document.getElementById('costProductId').value;

        if (!itemName) {
            alert("Please enter a Department Name at the top.");
            document.getElementById('costProductName').focus();
            return;
        }

        if (!itemId) {
            const match = ITEMS.find(it => it.item_name.toLowerCase() === itemName.toLowerCase());
            if (match) itemId = match.id;
        }

        const perUnitCost = updatePerUnitCost();

        const btn = document.getElementById('saveToItemButton');
        const origText = btn.textContent;
        btn.textContent = 'Saving...';
        btn.disabled = true;

        const fd = new FormData();
        fd.append('ajax_save_cost_full', '1');
        fd.append('item_id', itemId || 0);
        fd.append('item_name', itemName);
        fd.append('total_cost', perUnitCost);
        fd.append('production_dept_id', document.getElementById('productionDeptId')?.value || '');
        fd.append('production_qty', document.getElementById('productionQty')?.value || '');

        const costUnitSelect = document.getElementById('costUnitSelect');
        fd.append('hsn_code', document.getElementById('costHsnInput')?.value.trim() || '');
        fd.append('unit', (costUnitSelect && costUnitSelect.style.display !== 'none') ? costUnitSelect.value : '');
        fd.append('category', document.getElementById('costCategorySelect')?.value || '');
        fd.append('item_code', document.getElementById('costItemCodeInput')?.value.trim() || '');
        fd.append('sale_price', document.getElementById('costSalePrice')?.value || '');
        fd.append('sale_price_tax_type', document.getElementById('costSalePriceTaxType')?.value || 'Without Tax');
        fd.append('discount_on_sale', document.getElementById('costDiscountOnSale')?.value || '');
        fd.append('discount_type', document.getElementById('costDiscountType')?.value || 'Percentage');
        fd.append('wholesale_price', document.getElementById('costWholesalePrice')?.value || '');
        fd.append('purchase_price_tax_type', document.getElementById('costPurchasePriceTaxType')?.value || 'Without Tax');
        fd.append('tax_rate', document.getElementById('costItemTaxRate')?.value || 'None');
        fd.append('opening_qty', document.getElementById('costOpeningQty')?.value || '');
        fd.append('at_price', document.getElementById('costAtPrice')?.value || '');
        fd.append('as_of_date', document.getElementById('costAsOfDate')?.value || '');
        fd.append('min_stock', document.getElementById('costMinStock')?.value || '');
        fd.append('location', document.getElementById('costLocation')?.value || '');
        fd.append('description', document.getElementById('costDescription')?.value.trim() || '');
        fd.append('output_qty', document.getElementById('outputQty')?.value || '1');
        fd.append('costing_date', document.getElementById('costDate')?.value || '');
        fd.append('cost_type', document.getElementById('costType')?.value || 'Manufacturing');
        
        const totalDiscountVal = parseFloat((document.getElementById('summaryDiscount')?.textContent || '0').replace(/[^0-9.-]+/g, '')) || 0;
        const totalAmountVal = parseFloat((document.getElementById('summaryAmount')?.textContent || '0').replace(/[^0-9.-]+/g, '')) || (perUnitCost * (parseFloat(document.getElementById('outputQty')?.value) || 1));
        fd.append('total_discount', totalDiscountVal);
        fd.append('total_amount', totalAmountVal);

        appendCostingRows(fd);

        fetch('product_costing.php', { method: 'POST', body: fd })
        .then(async r => {
            const text = await r.text();
            try { return JSON.parse(text); } catch(e) { throw new Error(text.replace(/<[^>]*>?/gm, '').trim().substring(0, 300) || 'Server error'); }
        })
        .then(res => {
            if (res.success) {
                window.location.href = 'product_list.php';
            } else {
                alert(res.error || 'Failed to save.');
            }
        })
        .catch(err => alert(err.message || 'Network error while saving. Please check your connection.'))
        .finally(() => {
            btn.textContent = origText;
            btn.disabled = false;
        });
    }

    roundOffValue.addEventListener('input', updateBalance);
    receivedValue.addEventListener('input', updateBalance);
    resetCosting();

    if (PREFILL_IS_MFG_DEPT && PREFILL_DEPT_ID) {
        // Manufacturing department prefill: show name, load costing rows, skip item-specific fields
        showCostingForm(PREFILL_PRODUCT_NAME);
        document.getElementById('costProductId').value = PREFILL_DEPT_ID;

        if (PREFILL_COSTING_HISTORY && PREFILL_COSTING_HISTORY.output_qty) {
            document.getElementById('outputQty').value = PREFILL_COSTING_HISTORY.output_qty;
        }

        if (Array.isArray(PREFILL_COSTING_ITEMS) && PREFILL_COSTING_ITEMS.length > 0) {
            costBody.innerHTML = '';
            PREFILL_COSTING_ITEMS.forEach((ci, idx) => {
                addCostRow();
                const row = costBody.children[idx];
                if (row) {
                    row.querySelector('.item-name-input').value = ci.item_name || '';
                    if (row.querySelector('.item-id-input')) row.querySelector('.item-id-input').value = ci.item_id || '';
                    if (row.querySelector('.qty-input')) row.querySelector('.qty-input').value = ci.qty || 0;
                    if (row.querySelector('.cost-input')) row.querySelector('.cost-input').value = ci.rate || 0;
                    if (row.querySelector('.discount-input')) row.querySelector('.discount-input').value = ci.discount || 0;
                }
            });
            recalculate();
        }
    } else if (PREFILL_ITEM_DATA) {
        showCostingForm(PREFILL_ITEM_DATA.item_name);
        document.getElementById('costProductId').value = PREFILL_ITEM_DATA.id || '';
        if (document.getElementById('costHsnInput')) document.getElementById('costHsnInput').value = PREFILL_ITEM_DATA.hsn_code || '';
        if (document.getElementById('costUnitSelect')) {
            document.getElementById('costUnitSelect').value = PREFILL_ITEM_DATA.unit || 'PCS';
            document.getElementById('costUnitSelect').style.display = 'block';
            if (document.getElementById('costSelectUnitBtn')) document.getElementById('costSelectUnitBtn').style.display = 'none';
        }
        if (document.getElementById('costCategorySelect')) document.getElementById('costCategorySelect').value = PREFILL_ITEM_DATA.category || '';
        if (document.getElementById('costItemCodeInput')) document.getElementById('costItemCodeInput').value = PREFILL_ITEM_DATA.item_code || '';
        if (document.getElementById('costSalePrice')) document.getElementById('costSalePrice').value = PREFILL_ITEM_DATA.sale_price || '';
        if (document.getElementById('costSalePriceTaxType')) document.getElementById('costSalePriceTaxType').value = PREFILL_ITEM_DATA.sale_price_tax_type || 'Without Tax';
        if (document.getElementById('costDiscountOnSale')) document.getElementById('costDiscountOnSale').value = PREFILL_ITEM_DATA.discount_on_sale || '';
        if (document.getElementById('costDiscountType')) document.getElementById('costDiscountType').value = PREFILL_ITEM_DATA.discount_type || 'Percentage';
        if (document.getElementById('costWholesalePrice')) document.getElementById('costWholesalePrice').value = PREFILL_ITEM_DATA.wholesale_price || '';
        if (document.getElementById('costPurchasePriceTaxType')) document.getElementById('costPurchasePriceTaxType').value = PREFILL_ITEM_DATA.purchase_price_tax_type || 'Without Tax';
        if (document.getElementById('costItemTaxRate')) document.getElementById('costItemTaxRate').value = PREFILL_ITEM_DATA.tax_rate || 'None';
        if (document.getElementById('costOpeningQty')) document.getElementById('costOpeningQty').value = PREFILL_ITEM_DATA.opening_qty || '';
        if (document.getElementById('costAtPrice')) document.getElementById('costAtPrice').value = PREFILL_ITEM_DATA.at_price || '';
        if (document.getElementById('costMinStock')) document.getElementById('costMinStock').value = PREFILL_ITEM_DATA.min_stock || '';
        if (document.getElementById('costLocation')) document.getElementById('costLocation').value = PREFILL_ITEM_DATA.location || '';
        if (document.getElementById('costDescription')) document.getElementById('costDescription').value = PREFILL_ITEM_DATA.description || '';
        
        if (PREFILL_COSTING_HISTORY && PREFILL_COSTING_HISTORY.output_qty) {
            document.getElementById('outputQty').value = PREFILL_COSTING_HISTORY.output_qty;
        }

        if (Array.isArray(PREFILL_COSTING_ITEMS) && PREFILL_COSTING_ITEMS.length > 0) {
            costBody.innerHTML = '';
            PREFILL_COSTING_ITEMS.forEach((ci, idx) => {
                addCostRow();
                const row = costBody.children[idx];
                if (row) {
                    row.querySelector('.item-name-input').value = ci.item_name || '';
                    if (row.querySelector('.item-id-input')) row.querySelector('.item-id-input').value = ci.item_id || '';
                    if (row.querySelector('.qty-input')) row.querySelector('.qty-input').value = ci.qty || 0;
                    if (row.querySelector('.cost-input')) row.querySelector('.cost-input').value = ci.rate || 0;
                    if (row.querySelector('.discount-input')) row.querySelector('.discount-input').value = ci.discount || 0;
                }
            });
            recalculate();
        }
    } else if (PREFILL_PRODUCT_NAME) {
        showCostingForm(PREFILL_PRODUCT_NAME);
        if (costBody.children.length === 0) {
            addCostRow();
        }
        const lastRow = costBody.lastElementChild;
        if (lastRow) {
            lastRow.querySelector('.item-name-input').value = PREFILL_PRODUCT_NAME || '';
            const match = ITEMS.find(it => it.item_name === PREFILL_PRODUCT_NAME);
            if (match) {
                document.getElementById('costProductId').value = match.id;
                lastRow.querySelector('.item-id-input').value = match.id || '';
                if (lastRow.querySelector('.cost-input') && (match.sale_price || match.sale_price === 0)) lastRow.querySelector('.cost-input').value = match.sale_price || 0;
                if (lastRow.querySelector('.tax-select') && match.tax_rate) {
                    lastRow.querySelector('.tax-select').value = match.tax_rate;
                }
            }
            recalculate();
        }
    } else if (HIDE_LIST) {
        showCostingForm();
    }

    // ── Default As Of Date to today, same as Add Item form ──
    const costAsOfDateEl = document.getElementById('costAsOfDate');
    if (costAsOfDateEl && !costAsOfDateEl.value) {
        costAsOfDateEl.value = new Date().toISOString().split('T')[0];
    }

    // ── Pricing / Stock tab switch (Add-Item-style) ──
    function switchCostTab(el, tabId){
        document.querySelectorAll('.item-tabs .item-tab').forEach(t=>t.classList.remove('active'));
        el.classList.add('active');
        document.getElementById('cost-tab-pricing').style.display = (tabId==='cost-tab-pricing') ? 'block' : 'none';
        document.getElementById('cost-tab-stock').style.display = (tabId==='cost-tab-stock') ? 'block' : 'none';
    }

    // ── Category "+ Add Category" handler (same pattern as Add Item form) ──
    function handleCostCategoryChange(sel){
        if (sel.value === '__add_new__'){
            const newCat = prompt('New Category Name:');
            if (newCat && newCat.trim() !== ''){
                const trimmedCat = newCat.trim();
                fetch('add_category.php', {
                    method:'POST',
                    headers:{'Content-Type':'application/x-www-form-urlencoded'},
                    body: `category_name=${encodeURIComponent(trimmedCat)}`
                })
                .then(r => r.json())
                .then(() => {
                    const addOption = sel.querySelector('option[value="__add_new__"]');
                    if (addOption) addOption.remove();
                    const newOpt = document.createElement('option');
                    newOpt.value = trimmedCat;
                    newOpt.textContent = trimmedCat;
                    sel.appendChild(newOpt);
                    if (addOption) sel.appendChild(addOption);
                    sel.value = trimmedCat;
                })
                .catch(() => {
                    alert('Error adding category.');
                    sel.value = '';
                });
            } else {
                sel.value = '';
            }
        }
    }

    // ── HSN SEARCH for Product Costing — same search_hsn.php endpoint the Add Item form uses ──
    (function () {
        const hsnInput = document.getElementById('costHsnInput');
        const hsnDropdown = document.getElementById('costHsnDropdown');
        if (!hsnInput || !hsnDropdown) return;

        let debounceTimer = null;
        let activeIndex = -1;
        let currentResults = [];

        function renderResults(results) {
            currentResults = results;
            activeIndex = -1;
            if (results.length === 0) {
                hsnDropdown.innerHTML = '<div class="hsn-dd-empty">No match — you can still type any HSN code directly.</div>';
            } else {
                hsnDropdown.innerHTML = results.map((r, i) =>
                    `<div class="hsn-dd-row" data-index="${i}">
                        <span class="hsn-dd-code">${escapeHtml(r.code)}</span>
                        <span class="hsn-dd-desc">${escapeHtml(r.desc)}</span>
                    </div>`
                ).join('');
            }
            hsnDropdown.classList.add('open');
        }

        function closeDropdown() {
            hsnDropdown.classList.remove('open');
            activeIndex = -1;
        }

        function selectResult(index) {
            const r = currentResults[index];
            if (!r) return;
            hsnInput.value = r.code;
            closeDropdown();
        }

        hsnInput.addEventListener('input', function () {
            const q = hsnInput.value.trim();
            clearTimeout(debounceTimer);
            if (q.length < 2) {
                closeDropdown();
                return;
            }
            debounceTimer = setTimeout(function () {
                fetch('search_hsn.php?q=' + encodeURIComponent(q))
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) renderResults(data.results);
                    })
                    .catch(() => closeDropdown());
            }, 220);
        });

        hsnDropdown.addEventListener('click', function (e) {
            const row = e.target.closest('.hsn-dd-row');
            if (row && row.dataset.index !== undefined) {
                selectResult(parseInt(row.dataset.index, 10));
            }
        });

        hsnInput.addEventListener('keydown', function (e) {
            if (!hsnDropdown.classList.contains('open') || currentResults.length === 0) return;
            const rows = hsnDropdown.querySelectorAll('.hsn-dd-row');
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                activeIndex = Math.min(activeIndex + 1, rows.length - 1);
                rows.forEach((r, i) => r.classList.toggle('active', i === activeIndex));
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                activeIndex = Math.max(activeIndex - 1, 0);
                rows.forEach((r, i) => r.classList.toggle('active', i === activeIndex));
            } else if (e.key === 'Enter') {
                if (activeIndex >= 0) {
                    e.preventDefault();
                    selectResult(activeIndex);
                }
            } else if (e.key === 'Escape') {
                closeDropdown();
            }
        });

        document.addEventListener('click', function (e) {
            if (e.target !== hsnInput && !hsnDropdown.contains(e.target)) {
                closeDropdown();
            }
        });
    })();

    // 🚀 KEYBOARD NAVIGATION ENGINE FOR PRODUCT COSTING
    let ddActiveIndex = -1;

    function focusAndSelect(el) {
        if (!el) return false;
        try {
            el.focus();
            if (typeof el.select === 'function' && el.tagName === 'INPUT' && (el.type === 'text' || el.type === 'number' || el.type === 'search')) {
                el.select();
            }
            return true;
        } catch(err) {
            return false;
        }
    }

    function updateDdHighlight(rows) {
        rows.forEach(r => r.classList.remove('kb-highlight'));
        if (ddActiveIndex >= 0 && rows[ddActiveIndex]) {
            rows[ddActiveIndex].classList.add('kb-highlight');
            rows[ddActiveIndex].scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        }
    }

    document.addEventListener('keydown', function(e) {
        const isItemSearch = e.target.classList && e.target.classList.contains('item-name-input');

        if (e.key !== 'Enter') {
            if (!isItemSearch) {
                ddActiveIndex = -1;
                return;
            }
            if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp') return;

            const idMatch = e.target.getAttribute('oninput')?.match(/\d+/);
            let ddRows = [];
            if (idMatch) {
                const dd = document.getElementById('itemDd-' + idMatch[0]);
                if (dd && dd.classList.contains('open')) {
                    ddRows = dd.querySelectorAll('.item-dd-row');
                }
            }

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (ddRows.length > 0) {
                    ddActiveIndex = Math.min(ddActiveIndex + 1, ddRows.length - 1);
                    updateDdHighlight(ddRows);
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (ddRows.length > 0) {
                    ddActiveIndex = Math.max(ddActiveIndex - 1, 0);
                    updateDdHighlight(ddRows);
                }
            }
            return;
        }

        // --- ENTER KEY LOGIC ---

        if (e.target.tagName === 'TEXTAREA' && e.shiftKey) return;

        // 1. If autocomplete dropdown is open & item highlighted
        if (isItemSearch) {
            const idMatch = e.target.getAttribute('oninput')?.match(/\d+/);
            if (idMatch) {
                const dd = document.getElementById('itemDd-' + idMatch[0]);
                if (dd && dd.classList.contains('open')) {
                    const ddRows = dd.querySelectorAll('.item-dd-row');
                    if (ddActiveIndex >= 0 && ddRows.length > 0 && ddRows[ddActiveIndex]) {
                        e.preventDefault();
                        ddRows[ddActiveIndex].click();
                        ddActiveIndex = -1;
                        return;
                    }
                }
            }
        }

        hideAllDropdowns();

        const target = e.target;

        // 2. Direct save when pressing Enter on receivedValue or Save button
        if (target.id === 'receivedValue' || (target.tagName === 'BUTTON' && (target.classList.contains('btn-primary') || target.id === 'saveToItemButton'))) {
            e.preventDefault();
            saveCosting();
            return;
        }

        if (target.tagName === 'INPUT' || target.tagName === 'SELECT' || target.tagName === 'TEXTAREA') {
            e.preventDefault();
        }

        // 3. Top Header Product Name
        if (target.id === 'costProductName') {
            const firstRowItem = document.querySelector('#costItemsBody tr .item-name-input');
            if (firstRowItem) {
                focusAndSelect(firstRowItem);
            } else {
                addCostRow();
                const newRowItem = document.querySelector('#costItemsBody tr:last-child .item-name-input');
                focusAndSelect(newRowItem);
            }
            return;
        }

        // 4. Item Table Row Fields (ITEM -> QTY -> COST / UNIT -> DISCOUNT -> TAX %)
        const tr = target.closest('tr');
        if (tr && tr.parentNode && tr.parentNode.id === 'costItemsBody') {
            if (target.classList.contains('item-name-input')) {
                focusAndSelect(tr.querySelector('.qty-input'));
                return;
            }

            if (target.classList.contains('qty-input')) {
                focusAndSelect(tr.querySelector('.cost-input'));
                return;
            }

            if (target.classList.contains('cost-input')) {
                focusAndSelect(tr.querySelector('.discount-input'));
                return;
            }

            if (target.classList.contains('discount-input')) {
                focusAndSelect(tr.querySelector('.tax-select') || tr.querySelector('.tax-input'));
                return;
            }

            if (target.classList.contains('tax-select') || target.classList.contains('tax-input')) {
                const nextTr = tr.nextElementSibling;
                if (nextTr && nextTr.querySelector('.item-name-input')) {
                    focusAndSelect(nextTr.querySelector('.item-name-input'));
                } else {
                    // Jumps DIRECTLY to Received field!
                    const recVal = document.getElementById('receivedValue');
                    if (recVal) {
                        focusAndSelect(recVal);
                    } else {
                        const saveBtn = document.querySelector('.invoice-actions .btn-primary');
                        if (saveBtn) saveBtn.focus();
                    }
                }
                return;
            }
        }

        // 5. Generic Fallback: Jump to receivedValue
        const recVal = document.getElementById('receivedValue');
        if (recVal && target !== recVal) {
            focusAndSelect(recVal);
        }
    });
</script>
<?php if (file_exists(__DIR__ . '/action_menu_ui.php')) include __DIR__ . '/action_menu_ui.php'; ?>
</body>
</html>