<?php
header('Content-Type: text/html; charset=UTF-8');
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('purchase');
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php"); exit();
}
require_once 'includes/trial_check.php';
if (!isset($_SESSION['company_id'])) {
    header("Location: select_company.php"); exit();
}

$company_id = $_SESSION['company_id'];
$activePage = 'purchase';

// ── PHP function for the 3-dot action menu (View/Edit, Print, Duplicate, Delete) ──
// actionMenu() is in action_menu_fn.php
require_once __DIR__ . '/action_menu_fn_.php';

// ── Firm filter (matches the pattern used across Sale/Purchase modules) ──
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT id, company_name FROM companies WHERE user_id = ? ORDER BY company_name ASC");
$stmt->execute([$user_id]);
$userCompanies = $stmt->fetchAll(PDO::FETCH_ASSOC);
$companyIds = array_column($userCompanies, 'id');
if (empty($companyIds)) $companyIds = [$company_id];

$firm = $_GET['firm'] ?? (string)$company_id;
if ($firm !== 'all' && in_array((int)$firm, $companyIds)) {
    $filterCompanyIds = [(int)$firm];
} else {
    $firm = 'all';
    $filterCompanyIds = $companyIds;
}
$inPlaceholders = implode(',', array_fill(0, count($filterCompanyIds), '?'));

// ── Fetch all categories with running total for the selected firm(s) ──
$stmt = $pdo->prepare("
    SELECT ec.id, ec.category_name, ec.category_type,
           COALESCE(SUM(ex.total_amount), 0) AS total_amount
    FROM expense_categories ec
    LEFT JOIN expenses ex ON ex.category_id = ec.id AND ex.company_id = ec.company_id
    WHERE ec.company_id IN ($inPlaceholders)
    GROUP BY ec.id, ec.category_name, ec.category_type
    ORDER BY ec.category_name ASC
");
$stmt->execute($filterCompanyIds);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ── Determine selected category (default: first one) ──
$selectedCategoryId = isset($_GET['category']) ? (int)$_GET['category'] : (count($categories) ? $categories[0]['id'] : 0);

$selectedCategory = null;
foreach ($categories as $c) {
    if ($c['id'] == $selectedCategoryId) { $selectedCategory = $c; break; }
}

// ── Fetch transactions for the selected category, scoped to the selected firm(s) ──
$expenses = [];
if ($selectedCategoryId) {
    $stmt = $pdo->prepare("
        SELECT ex.id, ex.expense_no, ex.expense_date, ex.total_amount, ex.payment_type, p.party_name
        FROM expenses ex
        LEFT JOIN parties p ON p.id = ex.party_id
        WHERE ex.company_id IN ($inPlaceholders) AND ex.category_id = ?
        ORDER BY ex.expense_date DESC, ex.id DESC
    ");
    $stmt->execute(array_merge($filterCompanyIds, [$selectedCategoryId]));
    $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
$categoryTotal = $selectedCategory ? (float)$selectedCategory['total_amount'] : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Expenses — Successworks</title>
<link href="theme.css?v=2" rel="stylesheet">
<link href="app-layout.css" rel="stylesheet">
<style>
    .exp-wrap{display:flex;flex-wrap:wrap;gap:0;min-height:calc(100vh - 120px);background:#fff;border:1px solid var(--border);border-radius:10px;overflow:hidden;}
    .exp-cat-panel{width:clamp(220px, 26vw, 320px);flex:1 1 clamp(220px, 26vw, 320px);border-right:1px solid var(--border);display:flex;flex-direction:column;min-width:0;}
    .exp-cat-hdr{padding:16px;border-bottom:1px solid var(--border);}
    .exp-add-btn{width:100%;background:#e5484d;color:#fff;border:none;padding:10px;border-radius:8px;font-weight:700;font-size:13px;cursor:pointer;margin-bottom:12px;text-decoration:none;display:flex;align-items:center;justify-content:center;gap:6px;}
    .exp-search{width:100%;padding:8px 10px;border:1px solid var(--border);border-radius:6px;font-size:12.5px;}
    .exp-cat-list{flex:1;overflow-y:auto;}
    .exp-cat-row{display:flex;justify-content:space-between;align-items:center;padding:12px 16px;cursor:pointer;font-size:13px;border-bottom:1px solid #f4f5f7;text-decoration:none;color:inherit;}
    .exp-cat-row:hover{background:#f7f9fc;}
    .exp-cat-row.active{background:#eaf2fd;border-left:3px solid var(--blue);font-weight:700;}
    .exp-cat-amt{font-variant-numeric:tabular-nums;color:var(--muted);}
    .exp-cat-row.active .exp-cat-amt{color:var(--blue);font-weight:700;}

    .exp-detail-panel{flex:999 1 480px;display:flex;flex-direction:column;overflow:hidden;min-width:0;}
    .exp-detail-hdr{padding:16px 22px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:flex-start;}
    .exp-detail-hdr h3{margin:0;font-size:16px;font-weight:800;}
    .exp-detail-hdr .sub{font-size:11.5px;color:var(--muted);margin-top:2px;}
    .exp-detail-totals{text-align:right;font-size:12.5px;}
    .exp-detail-totals .t1{color:var(--muted);}
    .exp-detail-totals .t1 b{color:var(--text);}

    .exp-search-row{padding:12px 22px;border-bottom:1px solid var(--border);}
    .exp-table-wrap{flex:1;overflow-y:auto;}
    .empty-state{text-align:center;padding:60px 20px;color:var(--muted);}

    @media screen and (max-width: 1024px) {
        .exp-cat-panel { width: clamp(200px, 30vw, 280px); }
    }

    @media screen and (max-width: 768px) {
        .exp-wrap { height: auto !important; border-radius: 0 !important; border-left: none !important; border-right: none !important; }
        .exp-cat-panel { width: 100% !important; flex-basis: 100% !important; border-right: none !important; border-bottom: 1px solid var(--border); }
        .exp-cat-list { max-height: 38vh !important; overflow-y: auto !important; -webkit-overflow-scrolling: touch !important; }
        .exp-add-btn { padding: 10px; font-size: 13px; }

        .exp-detail-hdr { flex-direction: column; align-items: flex-start; gap: 8px; padding: 14px 16px; }
        .exp-detail-totals { text-align: left; }

        .exp-search-row { padding: 12px 16px; flex-direction: column; align-items: stretch !important; }
        .exp-search-row .exp-search { max-width: 100% !important; }
        .exp-search-row .export-toolbar { justify-content: flex-start; }
    }

    /* Defeats a global rule (a[href*="excel" i], button[onclick*="print" i])
       that forces a tiny stacked icon-over-text layout on any element whose
       href/onclick mentions excel/print/export — it was overriding these
       two buttons' normal horizontal .export-btn pill style. Scoped to this
       page's toolbar only. */
    .exp-search-row .export-toolbar .export-btn {
        flex-direction: row !important;
        font-size: 13.5px !important;
        padding: 8px 14px !important;
        color: var(--text) !important;
    }
    /* 🚨 FORCE ROW LAYOUT — something outside this file's own CSS is
       forcing .exp-wrap to flex-direction:column at every screen width
       (confirmed: still stacked even at 50% browser zoom, which rules
       out any width/breakpoint cause). Neither app-layout.css nor
       theme.css contain a matching rule, so this must be coming from a
       stylesheet or inline <style> not included in what's been reviewed.
       This uses a long, high-specificity selector chain + !important
       specifically to out-rank whatever that unidentified rule is. */
    html body .app .main .content .exp-wrap {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: wrap !important;
    }
    html body .app .main .content .exp-wrap > .exp-cat-panel {
        flex: 1 1 clamp(220px, 26vw, 320px) !important;
        width: clamp(220px, 26vw, 320px) !important;
        max-width: 320px !important;
        flex-direction: column !important;
    }
    html body .app .main .content .exp-wrap > .exp-detail-panel {
        flex: 999 1 480px !important;
        flex-direction: column !important;
    }

    @media screen and (max-width: 768px) {
        html body .app .main .content .exp-wrap {
            flex-direction: column !important;
        }
        html body .app .main .content .exp-wrap > .exp-cat-panel {
            width: 100% !important;
            max-width: 100% !important;
            flex: 1 1 100% !important;
        }
    }
</style>
<script src="export-toolbar.js"></script>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Expenses</div>
        </div>
        <div class="content">
            <?php if (isset($_GET['saved'])): ?>
                <div style="background:#e7f7ee;color:#1fa971;padding:10px 16px;border-radius:8px;font-size:12.5px;font-weight:600;margin-bottom:16px;">&#10003; Expense saved successfully!</div>
            <?php endif; ?>

            <div class="exp-wrap">
                <!-- LEFT: CATEGORY PANEL -->
                <div class="exp-cat-panel">
                    <div class="exp-cat-hdr">
                        <a href="expense_new.php" class="exp-add-btn">+ Add Expense</a>
                        <form method="GET" id="firmFilterForm" style="margin-bottom:10px;">
                            <?php if ($selectedCategoryId): ?><input type="hidden" name="category" value="<?php echo $selectedCategoryId; ?>"><?php endif; ?>
                            <select name="firm" onchange="document.getElementById('firmFilterForm').submit()" class="exp-search" style="cursor:pointer;">
                                <option value="all" <?php if ($firm === 'all') echo 'selected'; ?>>All Firms</option>
                                <?php foreach ($userCompanies as $c): ?>
                                    <option value="<?php echo $c['id']; ?>" <?php if ((string)$firm === (string)$c['id']) echo 'selected'; ?>>
                                        <?php echo htmlspecialchars($c['company_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                        <input type="text" id="catSearch" class="exp-search" placeholder="Search category..." oninput="filterCategories()">
                    </div>
                    <div class="exp-cat-list" id="catList">
                        <?php if (empty($categories)): ?>
                            <div class="empty-state" style="padding:30px 16px;">
                                No categories yet.<br>Click "+ Add Expense" to create your first one.
                            </div>
                        <?php else: foreach ($categories as $c): ?>
                            <a href="expenses_list.php?category=<?php echo $c['id']; ?>"
                               class="exp-cat-row <?php echo $c['id'] == $selectedCategoryId ? 'active' : ''; ?>"
                               data-name="<?php echo strtolower(htmlspecialchars($c['category_name'])); ?>">
                                <span><?php echo htmlspecialchars($c['category_name']); ?></span>
                                <span class="exp-cat-amt">₹<?php echo number_format($c['total_amount'], 0); ?></span>
                            </a>
                        <?php endforeach; endif; ?>
                    </div>
                </div>

                <!-- RIGHT: TRANSACTION DETAIL -->
                <div class="exp-detail-panel">
                    <?php if ($selectedCategory): ?>
                        <div class="exp-detail-hdr">
                            <div>
                                <h3><?php echo strtoupper(htmlspecialchars($selectedCategory['category_name'])); ?></h3>
                                <div class="sub"><?php echo htmlspecialchars($selectedCategory['category_type']); ?></div>
                            </div>
                            <div class="exp-detail-totals">
                                <div class="t1">Total : <b>₹<?php echo number_format($categoryTotal, 2); ?></b></div>
                                <div class="t1">Balance : <b>₹0.00</b></div>
                            </div>
                        </div>

                        <div class="exp-search-row" style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                            <input type="text" id="txnSearch" class="exp-search" style="max-width:320px;" placeholder="&#128269; Search" oninput="filterTxns()">
                            <div class="export-toolbar">
                                <button type="button" class="export-btn export-btn-excel" onclick="exportTableToExcel('expensesTable','Expenses')"><i class="ph ph-file-csv ic"></i><span>Excel</span></button>
                                <button type="button" class="export-btn export-btn-print" onclick="window.print()"><i class="ph ph-printer ic"></i><span>Print</span></button>
                            </div>
                        </div>

                        <div class="exp-table-wrap">
                            <table class="tbl" id="expensesTable">
                                <thead><tr>
                                    <th>Date</th><th>Exp No.</th><th>Party</th><th>Payment Type</th>
                                    <th>Amount</th><th>Balance</th><th class="no-export" style="width:44px"></th>
                                </tr></thead>
                                <tbody id="txnBody">
                                    <?php if (empty($expenses)): ?>
                                        <tr><td colspan="7" class="empty-state">No expenses recorded in this category yet.</td></tr>
                                    <?php else: foreach ($expenses as $e): ?>
                                        <tr data-id="<?php echo $e['id']; ?>" data-party="<?php echo strtolower(htmlspecialchars($e['party_name'] ?? '')); ?>"
                                            onclick="window.location.href='expense_new.php?id=<?php echo $e['id']; ?>'" style="cursor:pointer;">
                                            <td><?php echo date('d/m/Y', strtotime($e['expense_date'])); ?></td>
                                            <td><?php echo htmlspecialchars($e['expense_no']); ?></td>
                                            <td><?php echo htmlspecialchars($e['party_name'] ?? '—'); ?></td>
                                            <td><?php echo htmlspecialchars($e['payment_type']); ?></td>
                                            <td class="num">₹<?php echo number_format($e['total_amount'], 2); ?></td>
                                            <td class="num">₹0.00</td>
                                            <td class="no-export"><?php echo actionMenu($e['id'], 'expense', 'expense_new.php?id='.$e['id'], 'expense_print.php?id='.$e['id'], 'expense_new.php?duplicate='.$e['id']); ?></td>
                                        </tr>
                                    <?php endforeach; endif; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state" style="margin:auto;">Select or create an expense category to get started.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ═══ ACTION MENU — styles, confirm dialog, JS ═══ -->



<?php include __DIR__ . '/action_menu_ui.php'; ?>
<script>
// ══════════════════════════════════════════════════════════
// Keyboard row navigation (Up/Down to move, Enter to open).
// Works across every list module regardless of which table class
// is used (.tbl or .vy-table) or the bank-accounts card grid —
// it looks for the first matching pattern it finds on the page.
// Ignored while focus is inside a text input/search box so typing
// still works normally.
// ══════════════════════════════════════════════════════════
(function () {
    function getRows() {
        var rows = document.querySelectorAll(
            'table.tbl tbody tr[data-id], table.vy-table tbody tr[data-id], ' +
            'table.tbl tbody tr.trans-row, table.tbl tbody tr.clickable, ' +
            '.acct-card'
        );
        return Array.prototype.filter.call(rows, function (r) {
            return r.offsetParent !== null; // only visible rows (respects search/filter hiding)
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

    document.addEventListener('keydown', function (e) {
        var tag = (document.activeElement && document.activeElement.tagName) || '';
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;

        if (e.key !== 'ArrowDown' && e.key !== 'ArrowUp' && e.key !== 'Enter') return;

        var rows = getRows();
        if (!rows.length) return;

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
            rows[activeIndex].click();
        }
    });
})();
</script>
<style>
.kb-row-active { outline: 2px solid #001a40; outline-offset: -2px; background-color: #eef2ff !important; }
</style>

</body>
</html>