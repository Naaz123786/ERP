<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
if (!isset($_SESSION['company_id'])) { header("Location: select_company.php"); exit(); }

$company_id = $_SESSION['company_id'];
$id = (int)($_GET['id'] ?? 0);

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT employee_id, amount FROM employee_advances WHERE id = ? AND company_id = ?");
    $stmt->execute([$id, $company_id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        // Mark fully recovered + settled (writes off any remaining balance manually)
        $stmt = $pdo->prepare("UPDATE employee_advances
            SET recovered_amount = amount, status = 'Settled'
            WHERE id = ? AND company_id = ?");
        $stmt->execute([$id, $company_id]);

        header("Location: advances_list.php?settled=1&employee_id=" . $row['employee_id']);
        exit();
    }
}

header("Location: advances_list.php");
exit();
