<?php
session_start();
require_once 'includes/page_lock_protect.php';
enforce_page_lock('salary_labor');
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

$company_id = $_SESSION['company_id'];
$activePage = 'salary_labor';

$editMode = false;
$existingEmp = null;

if (isset($_GET['id']) && (int)$_GET['id'] > 0) {
    $editId = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ? AND company_id = ?");
    $stmt->execute([$editId, $company_id]);
    $existingEmp = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($existingEmp) { $editMode = true; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title><?php echo $editMode ? 'Edit' : 'New'; ?> Employee — Successworks</title>
<link href="theme.css?v=20260715" rel="stylesheet">
<link href="app-layout.css?v=<?php echo filemtime(__DIR__ . '/app-layout.css'); ?>" rel="stylesheet">
<style>
    .inv-page{max-width:640px;margin:0 auto;background:#fff;border:1px solid var(--border);border-radius:10px;overflow:hidden;}
    .inv-topbar{display:flex;align-items:center;justify-content:space-between;padding:14px 24px;border-bottom:1px solid var(--border);}
    .inv-topbar h2{font-size:16px;font-weight:800;margin:0;}
    .inv-body{padding:22px 24px;display:flex;flex-direction:column;gap:16px;}
    .fi-row label{font-size:11px;color:var(--muted);font-weight:600;display:block;margin-bottom:5px;}
    .fi-row label.req::after{content:' *';color:var(--red);}
    .fi-row input, .fi-row select{width:100%;border:1px solid var(--border);border-radius:6px;padding:9px 10px;font-size:13px;box-sizing:border-box;}
    .fi-row input:focus, .fi-row select:focus{border-color:var(--blue);}
    .fi-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
    .salary-toggle{display:flex;gap:0;border:1px solid var(--border);border-radius:6px;overflow:hidden;width:fit-content;}
    .salary-toggle button{padding:8px 18px;border:none;background:#f7f9fc;color:var(--muted);font-size:12.5px;font-weight:600;cursor:pointer;}
    .salary-toggle button.active{background:var(--blue);color:#fff;}
    .inv-footer{display:flex;justify-content:flex-end;gap:10px;padding:16px 24px;border-top:1px solid var(--border);}

    /* MOBILE FIX: collapse multi-column form grids to single column so fields
       and labels never get cut off / squeezed on phone-width screens (APK/TWA). */
    @media screen and (max-width: 768px) {
        .fi-grid { grid-template-columns: 1fr !important; gap: 16px !important; }
        .left-col { border-right: none !important; padding-right: 0 !important; border-bottom: 1px dashed #e0e0e0; padding-bottom: 20px; margin-bottom: 10px; }
        .form-footer { flex-wrap: wrap; }
    }
</style>
</head>
<body>
<div class="app">
    <?php include 'includes/sidebar.php'; ?>
    <div class="main">
        <div class="topbar">
            <div class="topbar-title">Salary &amp; Labor &gt; Employees &gt; <?php echo $editMode ? 'Edit' : 'New'; ?></div>
            <div class="topbar-actions">
                <a href="employees_list.php" class="btn btn-outline">← Back to List</a>
            </div>
        </div>

        <div class="content">
        <div class="inv-page">
            <form action="save_employee.php" method="POST">
                <input type="hidden" name="employee_id" value="<?php echo $editMode ? $existingEmp['id'] : ''; ?>">

                <div class="inv-topbar">
                    <h2>Employee<?php echo $editMode ? ' — Edit' : ''; ?></h2>
                </div>

                <div class="inv-body">
                    <div class="fi-row">
                        <label class="req">Employee Name</label>
                        <input type="text" name="employee_name" placeholder="Full name" required
                               value="<?php echo $editMode ? htmlspecialchars($existingEmp['employee_name']) : ''; ?>">
                    </div>

                    <div class="fi-grid">
                        <div class="fi-row">
                            <label>Phone Number</label>
                            <input type="text" name="phone_number" placeholder="Phone number"
                                   value="<?php echo $editMode ? htmlspecialchars($existingEmp['phone_number'] ?? '') : ''; ?>">
                        </div>
                        <div class="fi-row">
                            <label>Designation</label>
                            <input type="text" name="designation" placeholder="e.g. Tailor, Helper, Manager"
                                   value="<?php echo $editMode ? htmlspecialchars($existingEmp['designation'] ?? '') : ''; ?>">
                        </div>
                    </div>

                    <div class="fi-row">
                        <label>Salary Type</label>
                        <div class="salary-toggle" id="salaryToggle">
                            <button type="button" data-val="Monthly" onclick="setSalaryType('Monthly')" class="<?php echo (!$editMode || $existingEmp['salary_type']==='Monthly') ? 'active' : ''; ?>">Monthly</button>
                            <button type="button" data-val="Daily" onclick="setSalaryType('Daily')" class="<?php echo ($editMode && $existingEmp['salary_type']==='Daily') ? 'active' : ''; ?>">Daily Wage</button>
                        </div>
                        <input type="hidden" name="salary_type" id="salaryTypeInput" value="<?php echo $editMode ? $existingEmp['salary_type'] : 'Monthly'; ?>">
                    </div>

                    <div class="fi-row" id="divideDaysBox" style="<?php echo ($editMode && $existingEmp['salary_type']==='Daily') ? 'display:none;' : ''; ?>">
                        <label>Salary Divide By</label>
                        <div class="salary-toggle" id="divideDaysToggle">
                            <button type="button" data-val="26" onclick="setDivideDays(26)" class="<?php echo (!$editMode || (int)$existingEmp['salary_divide_days']===26) ? 'active' : ''; ?>">26 Days</button>
                            <button type="button" data-val="30" onclick="setDivideDays(30)" class="<?php echo ($editMode && (int)$existingEmp['salary_divide_days']===30) ? 'active' : ''; ?>">30 Days</button>
                        </div>
                        <input type="hidden" name="salary_divide_days" id="divideDaysInput" value="<?php echo $editMode ? (int)$existingEmp['salary_divide_days'] : 26; ?>">
                    </div>

                    <div class="fi-grid">
                        <div class="fi-row" id="monthlyBox" style="<?php echo ($editMode && $existingEmp['salary_type']==='Daily') ? 'display:none;' : ''; ?>">
                            <label>Monthly Salary (₹)</label>
                            <input type="number" step="0.01" name="monthly_salary" placeholder="0.00"
                                   value="<?php echo $editMode ? (float)$existingEmp['monthly_salary'] : ''; ?>">
                        </div>
                        <div class="fi-row" id="dailyBox" style="<?php echo (!$editMode || $existingEmp['salary_type']==='Monthly') ? 'display:none;' : ''; ?>">
                            <label>Daily Wage (₹)</label>
                            <input type="number" step="0.01" name="daily_wage" placeholder="0.00"
                                   value="<?php echo $editMode ? (float)$existingEmp['daily_wage'] : ''; ?>">
                        </div>
                        <div class="fi-row">
                            <label>Joining Date</label>
                            <input type="date" name="joining_date" id="joiningDate"
                                   value="<?php echo $editMode ? $existingEmp['joining_date'] : ''; ?>">
                        </div>
                    </div>

                    <div class="fi-row" style="max-width:200px;">
                        <label>Status</label>
                        <select name="status">
                            <option value="Active" <?php echo (!$editMode || $existingEmp['status']==='Active') ? 'selected' : ''; ?>>Active</option>
                            <option value="Inactive" <?php echo ($editMode && $existingEmp['status']==='Inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="inv-footer">
                    <button type="submit" class="btn btn-blue">Save</button>
                </div>
            </form>
        </div>
        </div>
    </div>
</div>

<script>
function setSalaryType(val){
    document.getElementById('salaryTypeInput').value = val;
    document.querySelectorAll('#salaryToggle button').forEach(b => b.classList.toggle('active', b.dataset.val === val));
    document.getElementById('monthlyBox').style.display = val === 'Monthly' ? '' : 'none';
    document.getElementById('dailyBox').style.display = val === 'Daily' ? '' : 'none';
    document.getElementById('divideDaysBox').style.display = val === 'Monthly' ? '' : 'none';
}
function setDivideDays(val){
    document.getElementById('divideDaysInput').value = val;
    document.querySelectorAll('#divideDaysToggle button').forEach(b => b.classList.toggle('active', parseInt(b.dataset.val) === val));
}
<?php if (!$editMode): ?>
document.getElementById('joiningDate').value = new Date().toISOString().split('T')[0];
<?php endif; ?>
</script>
</body>
</html>
