<?php
require_once 'db.php';
 
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $mobile = trim($_POST['mobile']);
 
    $stmt = $pdo->prepare("SELECT security_question FROM users WHERE mobile_number = ?");
    $stmt->execute([$mobile]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
 
    if ($user) {
        echo json_encode([
            "status"   => "success",
            "question" => $user['security_question']
        ]);
    } else {
        echo json_encode([
            "status"  => "error",
            "message" => "No account found with this mobile number."
        ]);
    }
} else {
    echo json_encode([
        "status"  => "error",
        "message" => "Invalid request."
    ]);
}
?>
 