<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('items');
require_once 'db.php';

// Prevent browser/service-worker from ever caching this page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
require_once 'includes/trial_check.php';
if (!isset($_SESSION['company_id'])) { header("Location: select_company.php"); exit(); }

$company_id = $_SESSION['company_id'];
$activePage = 'items';

// ── Check if costing_items table exists ──
$costingItemsExists = false;
try {
    $costingItemsExists = (bool)$pdo->query("SHOW TABLES LIKE 'costing_items'")->fetch();
} catch (Exception $e) {}

// 🚀 FIX: damage_qty is read by the stock-deduction formula below. This page
// never created that column itself (it relied on product_costing.php having
// run first) — if this page loads before that, the query throws an uncaught
// PDOException and 500s. Self-heal it here too.
try { $pdo->exec("ALTER TABLE production_items ADD COLUMN damage_qty DECIMAL(14,2) NOT NULL DEFAULT 0"); } catch (Exception $e) {}

$costingItemsDeduction = '';
if ($costingItemsExists) {
    $costingItemsDeduction = "- COALESCE((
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
    ), 0)";
}

// 🚀 FIX: wrapped in try/catch — a missing column here previously threw an
// uncaught PDOException and 500'd the whole page instead of degrading gracefully.
$items = [];
try {
    $stmt = $pdo->prepare("
        SELECT i.*,
            (i.opening_qty
                + COALESCE((SELECT SUM(qty) FROM purchase_items WHERE item_id = i.id), 0)
                - COALESCE((SELECT SUM(qty) FROM sale_items WHERE item_id = i.id), 0)
                + COALESCE((SELECT SUM(qty) FROM credit_note_items WHERE item_id = i.id), 0)
                - COALESCE((SELECT SUM(qty) FROM debit_note_items WHERE item_id = i.id), 0)
                - COALESCE((SELECT SUM(qty) FROM delivery_challan_items WHERE item_id = i.id), 0)
                + IF(i.item_type != 'raw_material', COALESCE((SELECT SUM(pi.qty - pi.damage_qty) FROM production_items pi JOIN production_entries pe ON pi.production_id = pe.id WHERE pi.item_id = i.id AND pe.company_id = i.company_id), 0), 0)
                - IF(i.item_type = 'raw_material', COALESCE((SELECT SUM(pi.qty - pi.damage_qty) FROM production_items pi JOIN production_entries pe ON pi.production_id = pe.id WHERE pi.item_id = i.id AND pe.company_id = i.company_id), 0), 0)
                $costingItemsDeduction
            ) AS current_stock
        FROM items i
        WHERE i.company_id = ?
        HAVING (
            LOWER(i.item_name) NOT IN (SELECT LOWER(department_name) FROM departments WHERE company_id = i.company_id)
            OR (
                i.opening_qty > 0
                OR EXISTS (
                    SELECT 1 FROM production_items pi
                    JOIN production_entries pe ON pi.production_id = pe.id
                    WHERE pi.item_id = i.id AND pe.company_id = i.company_id
                )
            )
        )
        ORDER BY i.item_name ASC
    ");
    $stmt->execute([$company_id]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $items = [];
}
foreach ($items as &$it) {
    $it['current_stock'] = (float)$it['current_stock'];
    $it['stock_value']   = $it['current_stock'] * (float)$it['purchase_price'];
}
unset($it);

// ── DETERMINE SELECTED ITEM ──
$selectedId   = isset($_GET['item_id']) ? (int)$_GET['item_id'] : (count($items) ? $items[0]['id'] : 0);
$selectedItem = null;
$transactions = [];

if ($selectedId) {
    foreach ($items as $it) { if ($it['id'] == $selectedId) { $selectedItem = $it; break; } }

    if ($selectedItem) {
        // 🚀 Costing saves ("Save to Item" from Product Costing) show up here too,
        // via a small dedicated costing_history table — created on first use if missing.
        $costingTableExists = false;
        try {
            $costingTableExists = (bool)$pdo->query("SHOW TABLES LIKE 'costing_history'")->fetch();
        } catch (Exception $e) {
            $costingTableExists = false;
        }

        $costingUnion = '';
        if ($costingTableExists) {
            if (($selectedItem['item_type'] ?? '') === 'raw_material' && $costingItemsExists) {
                $costingUnion = "
                UNION ALL
                SELECT ci.id, 
                       CONVERT('Costing' USING utf8mb4) AS type, 
                       CONVERT(ch.cost_type USING utf8mb4) AS number, 
                       ch.costing_date AS date,
                       CONVERT(p.item_name USING utf8mb4) AS party, 
                       ((ci.qty / COALESCE(NULLIF(ch.output_qty, 0), 1)) *
                        GREATEST(
                            COALESCE(ch.output_qty, 1),
                            COALESCE(p.opening_qty, 0)
                            + COALESCE((SELECT SUM(qty) FROM purchase_items WHERE item_id = p.id), 0)
                            + COALESCE((SELECT SUM(pi.qty - pi.damage_qty) FROM production_items pi JOIN production_entries pe ON pi.production_id = pe.id WHERE pi.item_id = p.id AND pe.company_id = p.company_id), 0)
                        )) AS quantity, 
                       ci.rate AS price,
                       (((ci.qty / COALESCE(NULLIF(ch.output_qty, 0), 1)) *
                         GREATEST(
                             COALESCE(ch.output_qty, 1),
                             COALESCE(p.opening_qty, 0)
                             + COALESCE((SELECT SUM(qty) FROM purchase_items WHERE item_id = p.id), 0)
                             + COALESCE((SELECT SUM(pi.qty - pi.damage_qty) FROM production_items pi JOIN production_entries pe ON pi.production_id = pe.id WHERE pi.item_id = p.id AND pe.company_id = p.company_id), 0)
                         )) * ci.rate) AS amount,
                       CONVERT('Consumed' USING utf8mb4) AS status
                FROM costing_items ci
                JOIN costing_history ch ON ci.costing_history_id = ch.id
                LEFT JOIN items p ON p.id = ch.item_id
                JOIN (
                    SELECT item_id, company_id, MAX(id) AS max_id
                    FROM costing_history
                    GROUP BY item_id, company_id
                ) latest ON ch.item_id = latest.item_id AND ch.company_id = latest.company_id AND ch.id = latest.max_id
                WHERE (ci.item_id = ? OR (ci.item_id IS NULL AND CONVERT(ci.item_name USING utf8mb4) = CONVERT(? USING utf8mb4)))
                  AND ci.company_id = ?";
            } else {
                $costingUnion = "
                UNION ALL
                SELECT ch.id, 
                       CONVERT('Costing' USING utf8mb4) AS type, 
                       CONVERT(ch.cost_type USING utf8mb4) AS number, 
                       ch.costing_date AS date,
                       CAST(NULL AS CHAR CHARACTER SET utf8mb4) AS party, 
                       ch.output_qty AS quantity, 
                       ch.per_unit_cost AS price,
                       ch.total_cost AS amount,
                       CONVERT('Costed' USING utf8mb4) AS status
                FROM costing_history ch
                WHERE ch.item_id = ? AND ch.company_id = ?";
            }
        }

        $stmt = $pdo->prepare("
            SELECT s.id, 
                   CONVERT('Sale' USING utf8mb4) AS type, 
                   CONVERT(s.invoice_number USING utf8mb4) AS number, 
                   s.invoice_date AS date,
                   CONVERT(p.party_name USING utf8mb4) AS party, 
                   si.qty AS quantity, 
                   si.price_per_unit AS price,
                   si.row_amount AS amount,
                   CONVERT(CASE WHEN (s.total_amount - s.paid_amount) > 0.5 THEN 'Unpaid' ELSE 'Paid' END USING utf8mb4) AS status
            FROM sale_items si
            JOIN sales s ON s.id = si.sale_id
            LEFT JOIN parties p ON p.id = s.party_id
            WHERE si.item_id = ? AND s.company_id = ?
            UNION ALL
            SELECT pu.id, 
                   CONVERT('Purchase' USING utf8mb4) AS type, 
                   CONVERT(pu.bill_number USING utf8mb4) AS number, 
                   pu.bill_date AS date,
                   CONVERT(p.party_name USING utf8mb4) AS party, 
                   pui.qty AS quantity, 
                   pui.price_per_unit AS price,
                   pui.row_amount AS amount,
                   CONVERT(CASE WHEN (pu.total_amount - pu.paid_amount) > 0.5 THEN 'Unpaid' ELSE 'Paid' END USING utf8mb4) AS status
            FROM purchase_items pui
            JOIN purchases pu ON pu.id = pui.purchase_id
            LEFT JOIN parties p ON p.id = pu.party_id
            WHERE pui.item_id = ? AND pu.company_id = ?
            $costingUnion
            ORDER BY date DESC
        ");
        $execParams = [$selectedId, $company_id, $selectedId, $company_id];
        if ($costingTableExists) {
            if (($selectedItem['item_type'] ?? '') === 'raw_material' && $costingItemsExists) {
                $execParams[] = $selectedId;
                $execParams[] = $selectedItem['item_name'] ?? '';
                $execParams[] = $company_id;
            } else {
                $execParams[] = $selectedId;
                $execParams[] = $company_id;
            }
        }
        $stmt->execute($execParams);
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// ── INLINE SVG ICONS (no font dependency, same approach as parties.php) ──
function svg($name, $size=18, $color='currentColor') {
    $icons = [
        'search'  => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>',
        'print'   => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'sort'    => '<path d="M3 6h18M7 12h10M11 18h2"/>',
        'filter'  => '<path d="M22 3H2l8 9.46V19l4 2v-8.54L22 3z"/>',
        'dots'    => '<circle cx="12" cy="5" r="1.5" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="1.5" fill="currentColor" stroke="none"/><circle cx="12" cy="19" r="1.5" fill="currentColor" stroke="none"/>',
        'edit'    => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'copy'    => '<rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>',
        'eye'     => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        'trash'   => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/>',
        'adjust'  => '<line x1="4" y1="21" x2="4" y2="14"/><line x1="4" y1="10" x2="4" y2="3"/><line x1="12" y1="21" x2="12" y2="12"/><line x1="12" y1="8" x2="12" y2="3"/><line x1="20" y1="21" x2="20" y2="16"/><line x1="20" y1="12" x2="20" y2="3"/><line x1="1" y1="14" x2="7" y2="14"/><line x1="9" y1="8" x2="15" y2="8"/><line x1="17" y1="16" x2="23" y2="16"/>',
        'plus'    => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'warn'    => '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
    ];
    $path = isset($icons[$name]) ? $icons[$name] : '';
    return '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="'.htmlspecialchars($color).'" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;vertical-align:middle;min-width:'.$size.'px;">'.$path.'</svg>';
}

// 🚀 FIX: Build one action-menu <a> item WITH the am-safe-item class
function mi($href, $icon, $color, $label, $confirmJs='', $target='', $red=false) {
    $textColor = $red ? '#ef4444' : '#334155';
    $onclick = $confirmJs !== ''
        ? 'event.stopPropagation(); return confirm(\''.addslashes($confirmJs).'\');'
        : 'event.stopPropagation();';
    $targetAttr = $target !== '' ? ' target="'.htmlspecialchars($target).'"' : '';
    return '<a class="am-item am-safe-item" href="'.htmlspecialchars($href).'"'.$targetAttr.' onclick="'.$onclick.'" style="color:'.$textColor.';">'.svg($icon,16,$color).'<span>'.$label.'</span></a>';
}

// ── SUMMARY TOTALS ──
$totalStockValue = 0; $lowStockCount = 0;
foreach ($items as $it) {
    $totalStockValue += $it['stock_value'];
    if ((float)$it['min_stock'] > 0 && $it['current_stock'] <= (float)$it['min_stock']) $lowStockCount++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Items — Successworks</title>
<link href="theme.css?v=<?php echo filemtime('theme.css'); ?>" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime('app-layout.css'); ?>" rel="stylesheet">
<style>
    /* ── LAYOUT (same split-screen as Parties) ── */
    @media screen and (min-width: 993px) {
        .party-layout { display:flex !important; flex-direction:row !important; height:calc(100vh - 120px) !important; }
        .party-list { width:320px !important; max-width:320px !important; border-right:1px solid var(--border) !important; border-bottom:none !important; display:flex !important; flex-direction:column !important; }
        .party-detail { flex:1 !important; display:flex !important; flex-direction:column !important; }
    }

    /* ── Type badge ── */
    .item-row-type { display:inline-block; padding:2px 9px; border-radius:5px; font-size:10px; font-weight:700; }
    .type-product { background:rgba(63,127,224,.12); color:var(--blue); }
    .type-service  { background:rgba(31,169,113,.12); color:var(--green); }

    /* ── TOOLBAR ICON BUTTON (shared style w/ Parties) ── */
    .tb-btn {
        flex-shrink:0; width:36px; height:36px;
        border:1.5px solid #e2e8f0; border-radius:10px;
        background:#fff; display:flex; align-items:center; justify-content:center;
        cursor:pointer; color:#475569; transition:all 0.15s; position:relative; padding:0; outline:none;
    }
    .tb-btn:hover { border-color:#2563eb; color:#2563eb; background:#eef4ff; }
    .tb-btn.active { border-color:#2563eb; color:#2563eb; background:#eef4ff; }
    .tb-btn svg { display:block; }
    .tb-btn.xls-btn { background:#16a34a; border-color:#16a34a; color:#fff; width:auto; padding:0 12px; font-size:12px; font-weight:800; }
    .tb-btn.xls-btn:hover { background:#15803d; border-color:#15803d; color:#fff; }
    .filter-dot { position:absolute; top:4px; right:4px; width:7px; height:7px; background:#ef4444; border-radius:50%; display:none; border:1.5px solid #fff; }
    .tb-btn.has-filter .filter-dot { display:block; }

    /* ── ITEM LIST TOOLBAR ── */
    .pl-toolbar { display:flex; align-items:center; gap:7px; padding:8px 10px; border-bottom:1px solid var(--border); background:#fff; position:relative; }
    .pl-search-wrap { flex:1; }
    .pl-search-wrap input { width:100%; border:1.5px solid #e2e8f0; border-radius:8px; padding:7px 12px; font-size:13px; background:#f8fafc; outline:none; box-sizing:border-box; font-family:inherit; }
    .pl-search-wrap input:focus { border-color:#2563eb; background:#fff; }

    /* ── SUMMARY BAR ── */
    .item-summary-bar { display:flex; border-bottom:1px solid #f1f5f9; background:#fafbfc; flex-shrink:0; }
    .isb-item { flex:1; text-align:center; padding:7px 4px; border-right:1px solid #f1f5f9; }
    .isb-item:last-child { border-right:none; }
    .isb-lbl { font-size:9.5px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.3px; }
    .isb-val { font-size:12px; font-weight:800; margin-top:1px; }
    .isb-val.green { color:#16a34a; } .isb-val.red { color:#dc2626; } .isb-val.blue { color:#2563eb; }

    /* ── FILTER PANEL (identical pattern to Parties) ── */
    .filter-panel { position:absolute; top:calc(100% + 4px); left:8px; right:8px; background:#fff; border:1px solid #e2e8f0; border-radius:12px; box-shadow:0 16px 40px rgba(0,0,0,0.16); z-index:500; padding:16px; display:none; }
    .filter-panel.open { display:block; }
    @media screen and (min-width:993px) {
        .fp-item  { width:290px; left:8px; right:auto; }
        .fp-trans { width:270px; right:0; left:auto; }
    }
    .fp-hd { font-size:11px; font-weight:800; color:#94a3b8; text-transform:uppercase; letter-spacing:0.6px; margin-bottom:12px; }
    .fp-section { margin-bottom:14px; }
    .fp-lbl { font-size:12.5px; font-weight:700; color:#334155; margin-bottom:7px; }
    .fp-chips { display:flex; flex-wrap:wrap; gap:6px; }
    .fp-chip { padding:5px 13px; border-radius:100px; border:1.5px solid #e2e8f0; background:#f8fafc; font-size:12px; font-weight:600; color:#475569; cursor:pointer; transition:all 0.15s; user-select:none; }
    .fp-chip:hover { border-color:#2563eb; color:#2563eb; }
    .fp-chip.selected { background:#2563eb; border-color:#2563eb; color:#fff; }
    .fp-chip.chip-green.selected { background:#16a34a; border-color:#16a34a; }
    .fp-chip.chip-red.selected { background:#dc2626; border-color:#dc2626; }
    .fp-row { display:flex; gap:8px; }
    .fp-select,.fp-input { padding:7px 10px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; color:#334155; font-family:inherit; background:#f8fafc; outline:none; }
    .fp-select { flex:1; cursor:pointer; } .fp-input { flex:1.2; }
    .fp-select:focus,.fp-input:focus { border-color:#2563eb; background:#fff; }
    .fp-actions { display:flex; justify-content:flex-end; gap:8px; margin-top:14px; padding-top:12px; border-top:1px solid #f1f5f9; }
    .fp-clear { padding:8px 18px; border:1.5px solid #e2e8f0; border-radius:8px; background:#fff; font-size:13px; font-weight:700; color:#475569; cursor:pointer; font-family:inherit; }
    .fp-apply { padding:8px 22px; border:none; border-radius:8px; background:#dc2626; color:#fff; font-size:13px; font-weight:700; cursor:pointer; font-family:inherit; }
    .fp-apply:hover { background:#b91c1c; }

    /* ── ITEM DETAIL: pricing/stock header cards ── */
    .item-hero {
        display:flex; justify-content:space-between; align-items:flex-start;
        padding:20px 24px; border-bottom:1px solid #f1f5f9; flex-wrap:wrap; gap:16px;
    }
    .item-hero-left .pd-name { font-size:20px; font-weight:800; color:#0f172a; margin-bottom:10px; }
    .item-hero-prices { display:flex; gap:28px; flex-wrap:wrap; }
    .ihp-lbl { font-size:11px; font-weight:700; color:#94a3b8; text-transform:uppercase; letter-spacing:0.4px; }
    .ihp-val { font-size:15px; font-weight:800; color:#0f172a; margin-top:2px; }
    .ihp-val .tax-note { font-size:11px; font-weight:600; color:#94a3b8; }
    .item-hero-right { text-align:right; }
    .item-hero-right .stock-warn { display:flex; align-items:center; gap:6px; justify-content:flex-end; color:#dc2626; font-weight:700; font-size:13px; }
    .item-hero-right .stock-ok { color:#16a34a; font-weight:700; font-size:13px; }
    .item-hero-right .stock-value-lbl { font-size:11px; color:#94a3b8; font-weight:700; text-transform:uppercase; margin-top:8px; }
    .item-hero-right .stock-value-val { font-size:13px; font-weight:800; color:#0f172a; }
    .btn-adjust {
        display:inline-flex; align-items:center; gap:7px;
        background:#eef4ff; color:#2563eb; border:1.5px solid #bfdbfe;
        padding:8px 16px; border-radius:8px; font-size:12.5px; font-weight:800;
        cursor:pointer; text-decoration:none;
    }
    .btn-adjust:hover { background:#dbeafe; }

    /* ── TRANSACTION TOOLBAR (identical to Parties) ── */
    .trans-toolbar { display:flex; align-items:center; gap:7px; padding:10px 14px; border-bottom:1px solid #f1f5f9; background:#fff; position:relative; }
    .trans-title-lbl { font-size:13px; font-weight:800; color:#0f172a; flex:1; }
    .trans-search-bar { display:none; padding:8px 14px; border-bottom:1px solid #f1f5f9; background:#fafbfc; }
    .trans-search-bar input { width:100%; padding:7px 12px; border:1.5px solid #e2e8f0; border-radius:8px; font-size:13px; outline:none; box-sizing:border-box; font-family:inherit; }
    .trans-search-bar input:focus { border-color:#2563eb; }

    /* 🚀 IMPENETRABLE ACTION MENU SHIELD (Fixes Preview Icon Alignment) */
    .tbl th, .tbl td { vertical-align: middle !important; }
    .col-action { text-align: center !important; width: 64px; }
    .party-row-wrap { border-bottom:1px solid #f1f5f9; }
    .party-row-wrap:hover { background:#f8fafc; }
    .party-row-wrap .party-row { border-bottom:none !important; }
    .party-row-wrap .am-wrap { justify-content:flex-end; padding-right:10px; }
    .am-wrap { position:relative; display:flex; align-items:center; justify-content:center; width:100%; }
    .am-trigger { background:none; border:none; color:#64748b; cursor:pointer; width:34px; height:34px; display:flex; align-items:center; justify-content:center; border-radius:6px; transition:background 0.15s; padding:0; margin:0 auto; }
    .am-trigger:hover { background:#f1f5f9; color:#0f172a; }
    
    .am-menu {
        display:none; position:fixed; z-index:9999;
        background:#fff; border:1px solid #e8edf3; border-radius:10px;
        box-shadow:0 8px 24px rgba(0,0,0,0.13);
        min-width:240px; width:max-content; padding:4px 0;
    }
    .am-menu.open { display:block; animation:amFade 0.14s ease; }
    @keyframes amFade { from{opacity:0;transform:scale(0.95) translateY(-4px);} to{opacity:1;transform:scale(1) translateY(0);} }
    
    /* Forces standard horizontal layout regardless of global CSS */
    a.am-safe-item {
        display: flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: flex-start !important;
        gap: 12px !important;
        padding: 10px 16px !important;
        font-size: 13.5px !important;
        font-weight: 600 !important;
        text-decoration: none !important;
        background: none !important;
        border: none !important;
        width: 100% !important;
        text-align: left !important;
        cursor: pointer !important;
        box-sizing: border-box !important;
        height: auto !important;
    }
    a.am-safe-item:hover { background: #f8fafc !important; color: #1d4ed8 !important; }
    
    /* Protect the pseudo-elements (removes generic injected text like "Print") */
    a.am-safe-item::before, a.am-safe-item::after { display: none !important; content: none !important; }
    
    /* Protect the text span */
    a.am-safe-item span {
        display: inline-block !important;
        font-size: 13.5px !important;
        line-height: 1 !important;
        margin: 0 !important;
        padding: 0 !important;
        color: inherit !important;
        font-weight: 600 !important;
    }

    /* Protect the SVG icon */
    a.am-safe-item svg {
        display: block !important;
        width: 18px !important;
        height: 18px !important;
        flex-shrink: 0 !important;
        margin: 0 !important;
        padding: 0 !important;
    }
    
    .am-safe-item.red { color:#ef4444 !important; }
    .am-safe-item.red:hover { background:#fef2f2 !important; color:#ef4444 !important; }
    .am-divider { height:1px; background:#f1f5f9; margin:4px 0; }

    /* ── TABLE ── */
    .trans-table-wrap { padding:0 14px 24px; overflow-x:auto; overflow-y:auto; flex:1; min-height:200px; }
    tr.trans-row:hover { background:#f7f9fc; }
    tr.trans-row.clickable { cursor:pointer; }
    .type-badge { display:inline-block; padding:2px 10px; border-radius:100px; font-size:11px; font-weight:700; }
    .status-badge { display:inline-block; padding:2px 10px; border-radius:100px; font-size:11px; font-weight:700; }
    .status-unpaid { background:#fef2f2; color:#dc2626; }
    .status-paid   { background:#f0fdf4; color:#16a34a; }
    .sort-th { cursor:pointer; user-select:none; white-space:nowrap; }
    .sort-th:hover { color:#2563eb; }

    @media (max-width:640px) {
        .trans-toolbar { padding:8px 10px; gap:5px; }
        .trans-table-wrap { padding:0 8px 16px; }
        .item-hero { flex-direction:column; }
        .item-hero-right { text-align:left; width:100%; }
        .item-hero-right .stock-warn, .item-hero-right .stock-ok { justify-content:flex-start; }
    }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>

    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Items</div>
            <div class="topbar-actions">
                <a href="item_new.php" class="btn btn-blue" style="text-decoration:none;gap:8px;display:inline-flex;align-items:center;">
                    <?php echo svg('plus',16); ?> Add Item
                </a>
            </div>
        </div>

        <div class="content" style="padding:0;">
            <div class="party-layout">

                <!-- ══ LEFT: ITEM LIST ══ -->
                <div class="party-list" style="position:relative; display:flex; flex-direction:column;">

                    <div class="pl-toolbar">
                        <div class="pl-search-wrap">
                            <input type="text" id="itemSearchInput" placeholder="Search Item Name" oninput="applyItemFilter()" autocomplete="off">
                        </div>
                        <button class="tb-btn" id="itemSortBtn" title="Sort items" onclick="cycleSortItems()">
                            <?php echo svg('sort',16); ?>
                        </button>
                        <button class="tb-btn" id="itemFilterBtn" title="Filter items" onclick="togglePanel('itemFilterPanel','itemFilterBtn',event)">
                            <?php echo svg('filter',16); ?>
                            <span class="filter-dot" id="itemFilterDot"></span>
                        </button>

                        <!-- Item Filter Panel -->
                        <div class="filter-panel fp-item" id="itemFilterPanel">
                            <div class="fp-hd">Filter Items</div>
                            <div class="fp-section">
                                <div class="fp-lbl">Type</div>
                                <div class="fp-chips">
                                    <div class="fp-chip selected" data-if="all"     onclick="pickChip(this,'if')">All</div>
                                    <div class="fp-chip"          data-if="product" onclick="pickChip(this,'if')">Product</div>
                                    <div class="fp-chip"          data-if="service" onclick="pickChip(this,'if')">Service</div>
                                </div>
                            </div>
                            <div class="fp-section">
                                <div class="fp-lbl">Stock Status</div>
                                <div class="fp-chips">
                                    <div class="fp-chip selected"  data-sf="all"    onclick="pickChip(this,'sf')">All</div>
                                    <div class="fp-chip chip-red"  data-sf="low"    onclick="pickChip(this,'sf')">Low Stock</div>
                                    <div class="fp-chip chip-green" data-sf="instock" onclick="pickChip(this,'sf')">In Stock</div>
                                </div>
                            </div>
                            <div class="fp-section">
                                <div class="fp-lbl">Stock Quantity</div>
                                <div class="fp-row">
                                    <select class="fp-select" id="ifQtyOp">
                                        <option value="">Equal to</option>
                                        <option value="lt">Less Than</option>
                                        <option value="gt">Greater Than</option>
                                    </select>
                                    <input type="number" class="fp-input" id="ifQtyVal" placeholder="Qty">
                                </div>
                            </div>
                            <div class="fp-actions">
                                <button class="fp-clear" onclick="clearItemFilter()">Clear</button>
                                <button class="fp-apply" onclick="applyItemFilter(true)">Apply</button>
                            </div>
                        </div>
                    </div>

                    <!-- Summary Bar -->
                    <div class="item-summary-bar">
                        <div class="isb-item"><div class="isb-lbl">Stock Value</div><div class="isb-val blue" id="summStockValue">₹ <?php echo number_format($totalStockValue,0); ?></div></div>
                        <div class="isb-item"><div class="isb-lbl">Low Stock</div><div class="isb-val red" id="summLowStock"><?php echo $lowStockCount; ?></div></div>
                        <div class="isb-item"><div class="isb-lbl">Items</div><div class="isb-val green" id="summCount"><?php echo count($items); ?></div></div>
                    </div>

                    <div class="party-thead"><span>Item Name</span><span>Quantity</span></div>

                    <div class="party-rows" id="itemRows">
                        <?php if (empty($items)): ?>
                            <div class="empty-state">No items yet. Click "+ Add Item" to create your first product or service.</div>
                        <?php endif; ?>
                        <?php foreach ($items as $it):
                            $isActive = ($it['id'] == $selectedId);
                            $stock    = $it['current_stock'];
                            $isLow    = ((float)$it['min_stock'] > 0 && $stock <= (float)$it['min_stock']);
                            $itemMenuId = 'am-item-' . $it['id'];
                        ?>
                        <div class="party-row-wrap" style="position:relative;display:flex;align-items:stretch;">
                            <a href="items.php?item_id=<?php echo $it['id']; ?>"
                               class="party-row <?php echo $isActive ? 'active' : ''; ?>"
                               style="flex:1;"
                               data-name="<?php echo strtolower(htmlspecialchars($it['item_name'])); ?>"
                               data-type="<?php echo htmlspecialchars($it['item_type']); ?>"
                               data-stock="<?php echo $stock; ?>"
                               data-low="<?php echo $isLow ? '1':'0'; ?>">
                                <span><?php echo htmlspecialchars($it['item_name']); ?></span>
                                <span class="<?php echo $stock < 0 ? 'amt-red' : ''; ?>">
                                    <?php echo $it['item_type']==='service' ? '—' : number_format($stock, ($stock == (int)$stock) ? 0 : 2); ?>
                                </span>
                            </a>
                            <div class="am-wrap" style="width:34px;flex:none;padding-right:8px;">
                                <button class="am-trigger" onclick="toggleAmMenu('<?php echo $itemMenuId;?>',event)" title="Actions"><?php echo svg('dots',18); ?></button>
                                <?php
                                echo '<div class="am-menu" id="'.$itemMenuId.'">';
                                echo mi("item_new.php?item_id={$it['id']}", 'edit', '#3b82f6', 'View / Edit');
                                echo '<div style="height:1px;background:#f1f5f9;margin:3px 0;"></div>';
                                echo '<a class="am-item am-safe-item" href="#" onclick="event.stopPropagation();event.preventDefault();confirmDeleteItem('.(int)$it['id'].');" style="color:#ef4444;">'.svg('trash',16,'#ef4444').'<span>Delete</span></a>';
                                echo '</div>';
                                ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- ══ RIGHT: ITEM DETAIL ══ -->
                <div class="party-detail">
                    <?php if ($selectedItem):
                        $stock = $selectedItem['current_stock'];
                        $isLow = ((float)$selectedItem['min_stock'] > 0 && $stock <= (float)$selectedItem['min_stock']);
                    ?>

                    <div class="item-hero">
                        <div class="item-hero-left">
                            <div class="pd-name"><?php echo htmlspecialchars($selectedItem['item_name']); ?></div>
                            <div class="item-hero-prices">
                                <div>
                                    <div class="ihp-lbl">Sale Price</div>
                                    <div class="ihp-val">₹ <?php echo number_format($selectedItem['sale_price'],2); ?> <span class="tax-note">(<?php echo $selectedItem['sale_price_tax_type']==='Without Tax'?'excl':'incl'; ?>)</span></div>
                                </div>
                                <div>
                                    <div class="ihp-lbl">Purchase Price</div>
                                    <div class="ihp-val">₹ <?php echo number_format($selectedItem['purchase_price'],2); ?> <span class="tax-note">(<?php echo $selectedItem['purchase_price_tax_type']==='Without Tax'?'excl':'incl'; ?>)</span></div>
                                </div>
                            </div>
                        </div>
                        <div class="item-hero-right">
                            <a href="#" class="btn-adjust" onclick="alert('Adjust item stock — hook this to your adjust-stock page.'); return false;">
                                <?php echo svg('adjust',15,'#2563eb'); ?> Adjust Item
                            </a>
                            <?php if ($selectedItem['item_type']==='product'): ?>
                                <?php if ($isLow): ?>
                                <div class="stock-warn" style="margin-top:10px;"><?php echo svg('warn',14,'#dc2626'); ?> Stock Quantity: <?php echo number_format($stock,0); ?></div>
                                <?php else: ?>
                                <div class="stock-ok" style="margin-top:10px;">Stock Quantity: <?php echo number_format($stock,0); ?></div>
                                <?php endif; ?>
                                <div class="stock-value-lbl">Stock Value</div>
                                <div class="stock-value-val">₹ <?php echo number_format($selectedItem['stock_value'],2); ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Transaction Toolbar -->
                    <div style="position:relative;">
                        <div class="trans-toolbar">
                            <span class="trans-title-lbl">Transactions</span>
                            <button class="tb-btn" title="Search" onclick="toggleTransSearch()"><?php echo svg('search',16); ?></button>
                            <button class="tb-btn xls-btn" onclick="exportItemCSV()">xls</button>
                            <button class="tb-btn" id="transSortBtn" title="Sort by Date" onclick="sortTransBy('date')"><?php echo svg('sort',16); ?></button>
                            <button class="tb-btn" id="transFilterBtn" title="Filter" onclick="togglePanel('transFilterPanel','transFilterBtn',event)">
                                <?php echo svg('filter',16); ?>
                                <span class="filter-dot" id="transFilterDot"></span>
                            </button>
                        </div>

                        <!-- Transaction Filter Panel -->
                        <div class="filter-panel fp-trans" id="transFilterPanel">
                            <div class="fp-hd">Filter Transactions</div>
                            <div class="fp-section">
                                <div class="fp-lbl">Type</div>
                                <div class="fp-chips">
                                    <div class="fp-chip selected" data-tf="all"      onclick="pickChip(this,'tf')">All</div>
                                    <div class="fp-chip"          data-tf="Sale"     onclick="pickChip(this,'tf')">Sale</div>
                                    <div class="fp-chip"          data-tf="Purchase" onclick="pickChip(this,'tf')">Purchase</div>
                                </div>
                            </div>
                            <div class="fp-section">
                                <div class="fp-lbl">Status</div>
                                <div class="fp-chips">
                                    <div class="fp-chip selected" data-stf="all"    onclick="pickChip(this,'stf')">All</div>
                                    <div class="fp-chip chip-red" data-stf="Unpaid" onclick="pickChip(this,'stf')">Unpaid</div>
                                    <div class="fp-chip chip-green" data-stf="Paid" onclick="pickChip(this,'stf')">Paid</div>
                                </div>
                            </div>
                            <div class="fp-actions">
                                <button class="fp-clear" onclick="clearTransFilter()">Clear</button>
                                <button class="fp-apply" onclick="applyTransFilter(true)">Apply</button>
                            </div>
                        </div>
                    </div>

                    <div class="trans-search-bar" id="transSearchBar">
                        <input type="text" id="transSearchInput" placeholder="Search transactions..." oninput="applyTransFilter()">
                    </div>

                    <div class="trans-table-wrap">
                        <table class="tbl" id="transTable">
                            <thead>
                                <tr>
                                    <th class="sort-th" onclick="sortTransBy('type')">Type ↕</th>
                                    <th>Invoice/Ref</th>
                                    <th>Name</th>
                                    <th class="sort-th" onclick="sortTransBy('date')">Date ↕</th>
                                    <th class="sort-th" onclick="sortTransBy('quantity')">Quantity ↕</th>
                                    <th class="sort-th" onclick="sortTransBy('price')">Price/Unit ↕</th>
                                    <th>Status</th>
                                    <th class="col-action">Action</th>
                                </tr>
                            </thead>
                            <tbody id="transBody">
                            <?php if (empty($transactions)): ?>
                                <tr><td colspan="8" class="empty-state">No transactions yet for this item.</td></tr>
                            <?php else: foreach ($transactions as $t):
                                $type = $t['type']; $id = $t['id'];
                                if ($type === 'Sale') {
                                    $moduleKey = 'sale';
                                    $editUrl="sale_invoice_new.php?id=$id"; $printUrl="invoice_print.php?id=$id";
                                    $dupUrl="sale_invoice_new.php?duplicate=$id";
                                    $tColor = '#2563eb'; $tBg = '#eef4ff';
                                } elseif ($type === 'Costing') {
                                    $moduleKey = 'costing';
                                    $editUrl="product_costing.php?product_name=".urlencode($selectedItem['item_name']); $printUrl="#";
                                    $dupUrl="#";
                                    $tColor = '#16a34a'; $tBg = '#eafaf0';
                                } else {
                                    $moduleKey = 'purchase';
                                    $editUrl="purchase_new.php?id=$id"; $printUrl="purchase_print.php?id=$id";
                                    $dupUrl="purchase_new.php?duplicate=$id";
                                    $tColor = '#7c3aed'; $tBg = '#f5f3ff';
                                }
                                $statusClass = $t['status']==='Unpaid' ? 'status-unpaid' : 'status-paid';
                                $menuId = 'am-'.preg_replace('/[^a-z0-9]/','',strtolower($type)).$id;
                            ?>
                            <tr class="trans-row <?php echo $type==='Costing' ? '' : 'clickable'; ?>"
                                data-type="<?php echo $type; ?>"
                                data-quantity="<?php echo $t['quantity']; ?>"
                                data-price="<?php echo $t['price']; ?>"
                                data-date="<?php echo $t['date']; ?>"
                                data-status="<?php echo $t['status']; ?>"
                                data-search="<?php echo strtolower(htmlspecialchars($type.' '.($t['number']??'').' '.($t['party']??'').' '.$t['date'])); ?>"
                                <?php if ($type !== 'Costing'): ?>onclick="window.location.href='<?php echo htmlspecialchars($editUrl); ?>';"<?php endif; ?>>
                                <td><span class="type-badge" style="background:<?php echo $tBg;?>;color:<?php echo $tColor;?>;"><?php echo $type;?></span></td>
                                <td><?php echo htmlspecialchars($t['number']?:'—'); ?></td>
                                <td><?php echo htmlspecialchars($t['party']?:'—'); ?></td>
                                <td><?php echo date('d/m/Y',strtotime($t['date'])); ?></td>
                                <td><?php echo number_format($t['quantity'],($t['quantity']==(int)$t['quantity'])?0:2); ?></td>
                                <td>₹ <?php echo number_format($t['price'],2); ?></td>
                                <td><span class="status-badge <?php echo $statusClass; ?>"><?php echo $t['status']; ?></span></td>
                                
                                <!-- 🚀 ACTION CELL FULLY FIXED -->
                                <td class="col-action" onclick="event.stopPropagation();">
                                    <?php if ($type === 'Costing'): ?>
                                        <span style="color:#94a3b8;font-size:12px;">—</span>
                                    <?php else: ?>
                                    <div class="am-wrap">
                                        <button class="am-trigger" onclick="toggleAmMenu('<?php echo $menuId;?>',event)" title="Actions"><?php echo svg('dots',18); ?></button>
                                        <?php
                                        echo '<div class="am-menu" id="'.$menuId.'">';
                                        echo mi($editUrl,'edit','#3b82f6','View / Edit');
                                        echo mi($dupUrl,'copy','#f59e0b','Duplicate');
                                        echo mi($printUrl,'eye','#8b5cf6','Preview','','_blank');
                                        echo '<div class="am-divider"></div>';
                                        echo '<a class="am-item am-safe-item" href="#" onclick="event.stopPropagation();event.preventDefault();confirmDeleteTxnItem('.(int)$id.',\''.$moduleKey.'\');" style="color:#ef4444;">'.svg('trash',16,'#ef4444').'<span>Delete</span></a>';
                                        echo '</div>';
                                        ?>
                                    </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                        <div id="noTransMsg" style="display:none;text-align:center;padding:28px;color:#94a3b8;font-size:13px;">No transactions match your filter.</div>
                    </div>

                    <?php else: ?>
                        <div class="empty-state">Select an item from the list, or click "+ Add Item" to create one.</div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
var itemTypeFilter='all', itemStockFilter='all', transTypeFilter='all', transStatusFilter='all';
var itemSortIdx=0, transSortCol='date', transSortDir='desc';

function pickChip(el,group){
    el.closest('.fp-chips').querySelectorAll('.fp-chip').forEach(c=>c.classList.remove('selected'));
    el.classList.add('selected');
    if(group==='if')  itemTypeFilter=el.dataset.if;
    if(group==='sf')  itemStockFilter=el.dataset.sf;
    if(group==='tf')  transTypeFilter=el.dataset.tf;
    if(group==='stf') transStatusFilter=el.dataset.stf;
}

function togglePanel(panelId,btnId,e){
    if(e) e.stopPropagation();
    ['itemFilterPanel','transFilterPanel'].forEach(function(id){
        if(id!==panelId) document.getElementById(id).classList.remove('open');
    });
    document.getElementById(panelId).classList.toggle('open');
}

document.addEventListener('click',function(e){
    if(!e.target.closest('.filter-panel')&&!e.target.closest('#itemFilterBtn')&&!e.target.closest('#transFilterBtn')){
        document.getElementById('itemFilterPanel').classList.remove('open');
        document.getElementById('transFilterPanel').classList.remove('open');
    }
    if(!e.target.closest('.am-wrap')){
        document.querySelectorAll('.am-menu.open').forEach(m=>m.classList.remove('open'));
    }
});

// ── ITEM FILTER ──
function applyItemFilter(closePanel){
    var q=document.getElementById('itemSearchInput').value.toLowerCase().trim();
    var qtyOp=document.getElementById('ifQtyOp').value;
    var qtyVal=parseFloat(document.getElementById('ifQtyVal').value);
    var hasFilter=(itemTypeFilter!=='all')||(itemStockFilter!=='all')||(qtyOp&&!isNaN(qtyVal));
    document.getElementById('itemFilterBtn').classList.toggle('has-filter',hasFilter);
    document.getElementById('itemFilterDot').style.display=hasFilter?'block':'none';

    var rows=document.querySelectorAll('#itemRows .party-row');
    var cnt=0, lowCnt=0;
    rows.forEach(function(row){
        var name=row.dataset.name||'', type=row.dataset.type||'', stock=parseFloat(row.dataset.stock)||0, isLow=row.dataset.low==='1', show=true;
        if(q&&!name.includes(q)) show=false;
        if(show&&itemTypeFilter!=='all'&&type!==itemTypeFilter) show=false;
        if(show&&itemStockFilter==='low'&&!isLow) show=false;
        if(show&&itemStockFilter==='instock'&&isLow) show=false;
        if(show&&qtyOp&&!isNaN(qtyVal)){
            if(qtyOp==='lt'&&!(stock<qtyVal)) show=false;
            if(qtyOp==='gt'&&!(stock>qtyVal)) show=false;
            if(qtyOp===''&&Math.abs(stock-qtyVal)>0.01) show=false;
        }
        row.style.display=show?'flex':'none';
        if(show){ cnt++; if(isLow) lowCnt++; }
    });
    document.getElementById('summCount').textContent=cnt;
    document.getElementById('summLowStock').textContent=lowCnt;
    if(closePanel) document.getElementById('itemFilterPanel').classList.remove('open');
}
function clearItemFilter(){
    itemTypeFilter='all'; itemStockFilter='all';
    document.getElementById('ifQtyOp').value='';
    document.getElementById('ifQtyVal').value='';
    document.querySelectorAll('#itemFilterPanel .fp-chip').forEach(c=>c.classList.remove('selected'));
    document.querySelector('#itemFilterPanel .fp-chip[data-if="all"]').classList.add('selected');
    document.querySelector('#itemFilterPanel .fp-chip[data-sf="all"]').classList.add('selected');
    applyItemFilter(true);
}

// ── ITEM SORT ──
var sortModes=['name','stock-desc','stock-asc'];
function cycleSortItems(){
    itemSortIdx=(itemSortIdx+1)%sortModes.length;
    var mode=sortModes[itemSortIdx];
    var c=document.getElementById('itemRows');
    var rows=Array.from(c.querySelectorAll('.party-row'));
    rows.sort(function(a,b){
        if(mode==='name') return a.dataset.name.localeCompare(b.dataset.name);
        var sa=parseFloat(a.dataset.stock), sb=parseFloat(b.dataset.stock);
        return mode==='stock-desc'?sb-sa:sa-sb;
    });
    rows.forEach(r=>c.appendChild(r));
}

// ── TRANS SEARCH ──
function toggleTransSearch(){
    var bar=document.getElementById('transSearchBar');
    var vis=bar.style.display==='block';
    bar.style.display=vis?'none':'block';
    if(!vis) document.getElementById('transSearchInput').focus();
}

// ── TRANS FILTER ──
function applyTransFilter(closePanel){
    var searchQ=document.getElementById('transSearchInput')?document.getElementById('transSearchInput').value.toLowerCase():'';
    var hasFilter=(transTypeFilter!=='all')||(transStatusFilter!=='all');
    document.getElementById('transFilterBtn').classList.toggle('has-filter',hasFilter);
    document.getElementById('transFilterDot').style.display=hasFilter?'block':'none';
    var rows=document.querySelectorAll('#transBody .trans-row'), anyVis=false;
    rows.forEach(function(row){
        var type=row.dataset.type||'', status=row.dataset.status||'', search=row.dataset.search||'', show=true;
        if(transTypeFilter!=='all'&&type!==transTypeFilter) show=false;
        if(show&&transStatusFilter!=='all'&&status!==transStatusFilter) show=false;
        if(show&&searchQ&&!search.includes(searchQ)) show=false;
        row.style.display=show?'':'none';
        if(show) anyVis=true;
    });
    document.getElementById('noTransMsg').style.display=anyVis?'none':'block';
    if(closePanel) document.getElementById('transFilterPanel').classList.remove('open');
}
function clearTransFilter(){
    transTypeFilter='all'; transStatusFilter='all';
    document.querySelectorAll('#transFilterPanel .fp-chip').forEach(c=>c.classList.remove('selected'));
    document.querySelector('#transFilterPanel .fp-chip[data-tf="all"]').classList.add('selected');
    document.querySelector('#transFilterPanel .fp-chip[data-stf="all"]').classList.add('selected');
    applyTransFilter(true);
}

// ── TRANS SORT ──
function sortTransBy(col){
    if(transSortCol===col){ transSortDir=transSortDir==='asc'?'desc':'asc'; }
    else { transSortCol=col; transSortDir=col==='date'?'desc':'asc'; }
    var tbody=document.getElementById('transBody'); if(!tbody) return;
    var rows=Array.from(tbody.querySelectorAll('.trans-row'));
    rows.sort(function(a,b){
        var va,vb;
        if(col==='type'){va=a.dataset.type;vb=b.dataset.type;}
        if(col==='date'){va=a.dataset.date;vb=b.dataset.date;}
        if(col==='quantity'){va=parseFloat(a.dataset.quantity);vb=parseFloat(b.dataset.quantity);}
        if(col==='price'){va=parseFloat(a.dataset.price);vb=parseFloat(b.dataset.price);}
        if(typeof va==='string') return transSortDir==='asc'?va.localeCompare(vb):vb.localeCompare(va);
        return transSortDir==='asc'?va-vb:vb-va;
    });
    rows.forEach(r=>tbody.appendChild(r));
}

// ── 3-DOT MENU (fixed positioning — same fix as Parties) ──
// ── DELETE a transaction row (Sale/Purchase) shown under an item ──
function confirmDeleteTxnItem(id, module) {
    if (!confirm('Delete this transaction permanently? This cannot be undone.')) return;

    var fd = new FormData();
    fd.append('id', id);
    fd.append('module', module);

    fetch('delete_record.php', { method: 'POST', body: fd })
        .then(function(r){ return r.json(); })
        .then(function(data){
            if (data.success) {
                window.location.reload();
            } else {
                alert('Could not delete: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(function(){ alert('Network error while deleting. Please try again.'); });
}

// ── DELETE ITEM (via delete_record.php AJAX endpoint — must be POST, not GET) ──
function confirmDeleteItem(id) {
    if (!confirm('Delete this item permanently? This cannot be undone.')) return;

    var fd = new FormData();
    fd.append('id', id);
    fd.append('module', 'item');

    fetch('delete_record.php', { method: 'POST', body: fd })
        .then(function(r){ return r.json(); })
        .then(function(data){
            if (data.success) {
                // Item deleted — go back to the item list without this item selected
                window.location.href = 'items.php';
            } else {
                alert('Could not delete: ' + (data.error || 'Unknown error'));
            }
        })
        .catch(function(){ alert('Network error while deleting. Please try again.'); });
}

function toggleAmMenu(menuId,e){
    e.stopPropagation();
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
// passive:true lets the browser start scrolling immediately instead
// of waiting to see if this handler blocks it; the cheap querySelector
// check below skips the heavier querySelectorAll+forEach entirely when
// no menu is open, which is true for the vast majority of scroll events.
window.addEventListener('scroll', function(){
    if (!document.querySelector('.am-menu.open')) return;
    document.querySelectorAll('.am-menu.open').forEach(function(m){ m.classList.remove('open'); });
}, {capture: true, passive: true});
window.addEventListener('resize', function(){
    document.querySelectorAll('.am-menu.open').forEach(function(m){ m.classList.remove('open'); });
});

// ── EXCEL EXPORT (UTF-8 BOM) ──
function exportItemCSV(){
    var item=<?php echo json_encode($selectedItem?$selectedItem['item_name']:'Item'); ?>;
    var rows=document.querySelectorAll('#transBody .trans-row');
    if(!rows.length){alert('No transactions to export.');return;}
    var lines=['"Type","Invoice/Ref","Name","Date","Quantity","Price/Unit","Status"'];
    rows.forEach(function(row){
        if(row.style.display==='none') return;
        var cells=row.querySelectorAll('td');
        var vals=[];
        for(var i=0;i<7;i++){
            var text=cells[i]?cells[i].textContent.trim():'';
            if(i===5) text=text.replace(/[₹,\s]/g,'');
            vals.push(i===5?text:'"'+text+'"');
        }
        lines.push(vals.join(','));
    });
    var csv='\uFEFF'+lines.join('\r\n');
    var blob=new Blob([csv],{type:'text/csv;charset=utf-8;'});
    var a=document.createElement('a');
    a.href=URL.createObjectURL(blob);
    a.download='item_'+item.replace(/\s+/g,'_')+'_transactions.csv';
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