<?php
require_once 'db.php';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $mobile = $_POST['mobile'];
    $answer = $_POST['answer'];
    $stmt = $pdo->prepare("SELECT id FROM users WHERE mobile_number = ? AND security_answer = ?");
    $stmt->execute([$mobile, $answer]);
    if ($stmt->rowCount() > 0) {
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Incorrect Answer."]);
    }
}
?>