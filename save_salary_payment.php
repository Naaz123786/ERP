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
    header("Location: salary_list.php");
    exit();
}

$company_id       = $_SESSION['company_id'];
$employee_id      = (int)($_POST['employee_id'] ?? 0);
$salary_month     = $_POST['salary_month'] ?? date('Y-m');
$amount_paid      = (float)($_POST['amount_paid'] ?? 0);
$payment_date     = !empty($_POST['payment_date']) ? $_POST['payment_date'] : date('Y-m-d');
$payment_type     = trim($_POST['payment_type'] ?? 'Cash');
$notes            = trim($_POST['notes'] ?? '');
$advanceDeduction = (float)($_POST['advance_deduction'] ?? 0); // computed by salary_list.php at page-render time

if ($employee_id <= 0 || $amount_paid <= 0) {
    echo "<script>alert('Please enter a valid amount.'); window.history.back();</script>";
    exit();
}

// Verify the employee belongs to this company
$stmt = $pdo->prepare("SELECT id FROM employees WHERE id = ? AND company_id = ?");
$stmt->execute([$employee_id, $company_id]);
if (!$stmt->fetch()) {
    echo "<script>alert('Employee not found.'); window.history.back();</script>";
    exit();
}

$pdo->beginTransaction();
try {
    // 1. Record the salary payment itself (unchanged behaviour)
    $stmt = $pdo->prepare("INSERT INTO salary_payments
        (company_id, employee_id, payment_date, salary_month, amount_paid, payment_type, notes)
        VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$company_id, $employee_id, $payment_date, $salary_month, $amount_paid, $payment_type, $notes]);
    $salaryPaymentId = $pdo->lastInsertId();

    // 2. Auto-recover outstanding advance, oldest-first, capped at what was actually
    //    already deducted on the payroll screen (never recover more than shown to the user).
    $advanceRecoveredTotal = 0;

    if ($advanceDeduction > 0) {
        $stmt = $pdo->prepare("
            SELECT id, amount, recovered_amount, (amount - recovered_amount) AS balance
            FROM employee_advances
            WHERE employee_id = ? AND company_id = ? AND status = 'Active' AND (amount - recovered_amount) > 0.001
            ORDER BY advance_date ASC, id ASC
        ");
        $stmt->execute([$employee_id, $company_id]);
        $openAdvances = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $remainingToRecover = $advanceDeduction;

        foreach ($openAdvances as $adv) {
            if ($remainingToRecover <= 0.001) break;

            $advBalance     = (float)$adv['balance'];
            $recoverFromThis = min($advBalance, $remainingToRecover);

            $newRecovered = (float)$adv['recovered_amount'] + $recoverFromThis;
            $newStatus    = ($newRecovered >= (float)$adv['amount'] - 0.001) ? 'Settled' : 'Active';

            $stmt = $pdo->prepare("UPDATE employee_advances SET recovered_amount = ?, status = ? WHERE id = ?");
            $stmt->execute([$newRecovered, $newStatus, $adv['id']]);

            // Audit trail row
            $stmt = $pdo->prepare("INSERT INTO advance_recoveries
                (advance_id, salary_payment_id, employee_id, company_id, salary_month, amount_recovered, recovery_date)
                VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$adv['id'], $salaryPaymentId, $employee_id, $company_id, $salary_month, $recoverFromThis, $payment_date]);

            $remainingToRecover    -= $recoverFromThis;
            $advanceRecoveredTotal += $recoverFromThis;
        }
    }

    $pdo->commit();

    header("Location: salary_list.php?month=" . urlencode($salary_month) . "&paid=1&advance_recovered=" . $advanceRecoveredTotal);
    exit();

} catch (Exception $e) {
    $pdo->rollBack();
    echo "<script>alert('Error recording payment: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
    exit();
}
