<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
if (!isset($_SESSION['company_id'])) {
    header("Location: select_company.php");
    exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: employees_list.php");
    exit();
}

$company_id = $_SESSION['company_id'];
$employee_id = !empty($_POST['employee_id']) ? (int)$_POST['employee_id'] : null;

$employee_name = trim($_POST['employee_name'] ?? '');
$phone_number  = trim($_POST['phone_number'] ?? '');
$designation   = trim($_POST['designation'] ?? '');
$salary_type   = ($_POST['salary_type'] ?? 'Monthly') === 'Daily' ? 'Daily' : 'Monthly';
$salary_divide_days = (int)($_POST['salary_divide_days'] ?? 26);
if (!in_array($salary_divide_days, [26, 30], true)) $salary_divide_days = 26;
$monthly_salary = (float)($_POST['monthly_salary'] ?? 0);
$daily_wage    = (float)($_POST['daily_wage'] ?? 0);
$joining_date  = !empty($_POST['joining_date']) ? $_POST['joining_date'] : date('Y-m-d');
$status        = ($_POST['status'] ?? 'Active') === 'Inactive' ? 'Inactive' : 'Active';

if (empty($employee_name)) {
    echo "<script>alert('Please enter the employee name.'); window.history.back();</script>";
    exit();
}

try {
    if ($employee_id) {
        $stmt = $pdo->prepare("UPDATE employees SET
            employee_name=?, phone_number=?, designation=?, salary_type=?, salary_divide_days=?, monthly_salary=?, daily_wage=?,
            joining_date=?, status=?
            WHERE id=? AND company_id=?");
        $stmt->execute([
            $employee_name, $phone_number, $designation, $salary_type, $salary_divide_days, $monthly_salary, $daily_wage,
            $joining_date, $status, $employee_id, $company_id
        ]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO employees
            (company_id, employee_name, phone_number, designation, salary_type, salary_divide_days, monthly_salary, daily_wage, joining_date, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $company_id, $employee_name, $phone_number, $designation, $salary_type, $salary_divide_days, $monthly_salary, $daily_wage,
            $joining_date, $status
        ]);
    }

    header("Location: employees_list.php?saved=1");
    exit();

} catch (Exception $e) {
    echo "<script>alert('Error saving employee: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
    exit();
}
?>
