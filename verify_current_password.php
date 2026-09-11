<?php
// ══════════════════════════════════════════════════════════
// Step 1 of the logged-out "Change Password" popup on login.php.
// Confirms the person at the keyboard actually knows the current
// password before update_password_by_login.php will touch anything.
// Distinct from check_security.php (forgot-password path, which
// trusts a security question instead since the person doesn't
// know their password at all).
// ══════════════════════════════════════════════════════════
require_once 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request.']);
    exit();
}

$login_id = trim($_POST['login_id'] ?? '');
$current_password = trim($_POST['current_password'] ?? '');

if ($login_id === '' || $current_password === '') {
    echo json_encode(['status' => 'error', 'message' => 'Please fill in all fields.']);
    exit();
}

$stmt = $pdo->prepare("SELECT id, password FROM users WHERE email = ? OR mobile_number = ? OR username = ?");
$stmt->execute([$login_id, $login_id, $login_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($current_password, $user['password'])) {
    // Same message either way — don't reveal whether the account exists.
    echo json_encode(['status' => 'error', 'message' => 'Incorrect email/mobile or current password.']);
    exit();
}

echo json_encode(['status' => 'success', 'user_id' => $user['id']]);
?>
