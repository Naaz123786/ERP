<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit();
}

$company_id = $_SESSION['company_id'];
$employee_id = (int)($_POST['employee_id'] ?? 0);
$attendance_date = $_POST['attendance_date'] ?? '';
$status = $_POST['status'] ?? '';

$validStatuses = ['Present', 'Absent', 'Half Day', 'Paid Leave', 'Holiday'];

if ($employee_id <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $attendance_date) || !in_array($status, $validStatuses)) {
    echo json_encode(['success' => false, 'error' => 'Invalid data']);
    exit();
}

try {
    // Verify the employee actually belongs to this company
    $stmt = $pdo->prepare("SELECT id FROM employees WHERE id = ? AND company_id = ?");
    $stmt->execute([$employee_id, $company_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Employee not found']);
        exit();
    }

    $stmt = $pdo->prepare("INSERT INTO attendance (company_id, employee_id, attendance_date, status)
                            VALUES (?, ?, ?, ?)
                            ON DUPLICATE KEY UPDATE status = VALUES(status)");
    $stmt->execute([$company_id, $employee_id, $attendance_date, $status]);

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
?>
