<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
if (!isset($_SESSION['company_id'])) { header("Location: select_company.php"); exit(); }

$company_id = $_SESSION['company_id'];
$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    // Verify ownership before deleting
    $stmt = $pdo->prepare("SELECT employee_id FROM employee_advances WHERE id = ? AND company_id = ?");
    $stmt->execute([$id, $company_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $pdo->beginTransaction();
        try {
            // Remove any recovery audit rows tied to this advance first (FK safety)
            $stmt = $pdo->prepare("DELETE FROM advance_recoveries WHERE advance_id = ?");
            $stmt->execute([$id]);

            $stmt = $pdo->prepare("DELETE FROM employee_advances WHERE id = ? AND company_id = ?");
            $stmt->execute([$id, $company_id]);

            $pdo->commit();
            header("Location: advances_list.php?deleted=1&employee_id=" . $row['employee_id']);
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            echo "<script>alert('Error deleting advance: " . addslashes($e->getMessage()) . "'); window.history.back();</script>";
            exit();
        }
    }
}

header("Location: advances_list.php");
exit();
