<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
if (!isset($_SESSION['company_id'])) { header("Location: select_company.php"); exit(); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: advances_list.php"); exit(); }

$company_id    = $_SESSION['company_id'];
$id            = (int)($_POST['id'] ?? 0);
$employee_id   = (int)($_POST['employee_id'] ?? 0);
$amount        = (float)($_POST['amount'] ?? 0);
$advance_date  = !empty($_POST['advance_date']) ? $_POST['advance_date'] : date('Y-m-d');
$payment_type  = trim($_POST['payment_type'] ?? 'Cash');
$reason        = trim($_POST['reason'] ?? '');
$notes         = trim($_POST['notes'] ?? '');

if ($employee_id <= 0 || $amount <= 0) {
    echo "<script>alert('Please select an employee and enter a valid advance amount.'); window.history.back();</script>";
    exit();
}

// Verify employee belongs to this company
$stmt = $pdo->prepare("SELECT id FROM employees WHERE id = ? AND company_id = ?");
$stmt->execute([$employee_id, $company_id]);
if (!$stmt->fetch()) {
    echo "<script>alert('Employee not found.'); window.history.back();</script>";
    exit();
}

try {
    if ($id > 0) {
        // ── EDIT existing advance (only if not yet recovered at all, to keep math simple/safe) ──
        $stmt = $pdo->prepare("SELECT recovered_amount FROM employee_advances WHERE id = ? AND company_id = ?");
        $stmt->execute([$id, $company_id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$existing) {
            echo "<script>alert('Advance record not found.'); window.history.back();</script>";
            exit();
        }
        if ((float)$existing['recovered_amount'] > 0 && $amount < (float)$existing['recovered_amount']) {
            echo "<script>alert('Cannot set advance amount below the already-recovered amount (₹" . number_format($existing['recovered_amount'],2) . "). Please adjust manually if needed.'); window.history.back();</script>";
            exit();
        }

        $stmt = $pdo->prepare("UPDATE employee_advances
            SET employee_id = ?, advance_date = ?, amount = ?, payment_type = ?, reason = ?, notes = ?
            WHERE id = ? AND company_id = ?");
        $stmt->execute([$employee_id, $advance_date, $amount, $payment_type, $reason, $notes, $id, $company_id]);

        header("Location: advances_list.php?updated=1&advance_id=" . $id);
        exit();
    } else {
        // ── NEW advance ──
        $stmt = $pdo->prepare("INSERT INTO employee_advances
            (company_id, employee_id, advance_date, amount, payment_type, reason, notes, recovered_amount, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 0, 'Active')");
        $stmt->execute([$company_id, $employee_id, $advance_date, $amount, $payment_type, $reason, $notes]);
        $newId = $pdo->lastInsertId();

        header("Location: advances_list.php?added=1&advance_id=" . $newId);
        exit();
    }
} catch (Exception $e) {
    echo "<script>alert('Error saving advance: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
    exit();
}
