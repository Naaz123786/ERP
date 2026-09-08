<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('salary_labor');
require_once 'db.php';

// actionMenu() is in action_menu_fn.php
require_once __DIR__ . '/action_menu_fn_.php';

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
$activePage = 'salary_labor';

$stmt = $pdo->prepare("SELECT * FROM employees WHERE company_id = ? ORDER BY employee_name ASC");
$stmt->execute([$company_id]);
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

$activeCount = count(array_filter($employees, fn($e) => $e['status'] === 'Active'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Employees — Successworks</title>
<link href="theme.css?v=20260715" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime(__DIR__ . '/app-layout.css'); ?>" rel="stylesheet">
<link rel="stylesheet" href="print-styles.css" media="print">
<style>
    .stat-card{background:#fff;border:1px solid var(--border);border-radius:10px;padding:18px 22px;margin-bottom:16px;max-width:340px;}
    .stat-label{font-size:11.5px;color:var(--muted);}
    .stat-value{font-size:22px;font-weight:800;color:var(--text);margin:6px 0 4px;}
    .chip-active{background:rgba(31,169,113,.12);color:#1fa971;}
    .chip-inactive{background:rgba(140,148,163,.15);color:#6b7280;}
    .empty-big{text-align:center;padding:60px 20px;}
    .empty-big .icon{font-size:3rem;margin-bottom:14px;}
</style>
<script src="export-toolbar.js"></script>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Employees</div>
            <div class="topbar-actions">
                <div class="export-toolbar">
                    <button type="button" class="export-btn export-btn-excel" onclick="exportTableToExcel('employeesTable','Employees')"><i class="ph ph-file-csv ic"></i><span>Excel</span></button>
                    <button type="button" class="export-btn export-btn-print" onclick="window.print()"><i class="ph ph-printer ic"></i><span>Print</span></button>
                </div>
                <a href="employee_new.php" class="btn btn-blue">+ Add Employee</a>
            </div>
        </div>
        <div class="content">
            <?php if (isset($_GET['saved'])): ?>
                <div style="background:#e7f7ee;color:#1fa971;padding:10px 16px;border-radius:8px;font-size:12.5px;font-weight:600;margin-bottom:16px;">✓ Saved successfully!</div>
            <?php endif; ?>

            <div class="stat-card">
                <div class="stat-label">Active Employees</div>
                <div class="stat-value"><?php echo $activeCount; ?></div>
                <div style="font-size:11.5px;color:var(--muted);"><?php echo count($employees); ?> total (including inactive)</div>
            </div>

            <div class="card" style="padding:0;overflow:hidden;">
                <?php if (empty($employees)): ?>
                    <div class="empty-big">
                        <div class="icon">👷</div>
                        <div style="font-weight:600;margin-bottom:4px;">No employees added yet</div>
                        <div style="color:var(--muted);font-size:12.5px;margin-bottom:18px;">Add your first employee to start tracking attendance and salary.</div>
                        <a href="employee_new.php" class="btn btn-blue" style="display:inline-flex;">+ Add Employee</a>
                    </div>
                <?php else: ?>
                <table class="tbl" id="employeesTable">
                    <thead><tr>
                        <th>Name</th><th>Phone</th><th>Designation</th><th>Salary Type</th>
                        <th>Amount</th><th>Joining Date</th><th>Status</th><th class="no-export" style="width:44px"></th>
                    </tr></thead>
                    <tbody>
                        <?php foreach ($employees as $e): ?>
                        <tr data-id="<?php echo $e['id']; ?>" onclick="window.location.href='employee_new.php?id=<?php echo $e['id']; ?>'" style="cursor:pointer;">
                            <td><b><?php echo htmlspecialchars($e['employee_name']); ?></b></td>
                            <td><?php echo htmlspecialchars($e['phone_number'] ?: '—'); ?></td>
                            <td><?php echo htmlspecialchars($e['designation'] ?: '—'); ?></td>
                            <td><?php echo htmlspecialchars($e['salary_type']); ?></td>
                            <td class="num">₹ <?php echo number_format($e['salary_type']==='Monthly' ? $e['monthly_salary'] : $e['daily_wage'], 2); ?><?php echo $e['salary_type']==='Daily' ? ' /day' : ' /mo'; ?></td>
                            <td><?php echo !empty($e['joining_date']) ? date('d/m/Y', strtotime($e['joining_date'])) : '—'; ?></td>
                            <td><span class="chip <?php echo $e['status']==='Active' ? 'chip-active' : 'chip-inactive'; ?>"><?php echo $e['status']; ?></span></td>
                            <td class="no-export"><?php echo actionMenu($e['id'], 'employee', 'employee_new.php?id='.$e['id']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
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
