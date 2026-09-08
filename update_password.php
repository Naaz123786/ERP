<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $mobile = $_POST['mobile'];
    $new_password = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE mobile_number = ?");
    
    if ($stmt->execute([$new_password, $mobile])) {
        echo "<script>alert('Password updated successfully!'); window.location.href='login.php';</script>";
    } else {
        echo "Error: Could not update password.";
    }
} else {
    echo "Invalid request.";
}
?>