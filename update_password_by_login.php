<?php
// ══════════════════════════════════════════════════════════
// Step 2 of the logged-out "Change Password" popup on login.php.
// Only ever called after verify_current_password.php has returned
// success for this user_id in the same popup session — the browser
// holds user_id in memory between the two calls, same pattern as
// forgot_password.php holding currentMobile between its steps.
//
// Keyed by user_id rather than mobile_number: update_password.php
// (the forgot-password endpoint) updates by mobile, which is fine
// there because check_security.php already looked up a single row
// by mobile first. Same reasoning applies here — user_id is what
// verify_current_password.php actually confirmed, so that's what
// this should act on.
// ══════════════════════════════════════════════════════════
require_once 'db.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request.']);
    exit();
}

$user_id = $_POST['user_id'] ?? '';
$new_password = trim($_POST['new_password'] ?? '');
$confirm_password = trim($_POST['confirm_password'] ?? '');

if ($user_id === '' || $new_password === '' || $confirm_password === '') {
    echo json_encode(['success' => false, 'error' => 'Please fill in all fields.']);
    exit();
}

if ($new_password !== $confirm_password) {
    echo json_encode(['success' => false, 'error' => 'New password and confirmation do not match.']);
    exit();
}

// Same minimum-length rule used in change_password.php / register.php,
// so this popup doesn't hold users to a different standard.
if (strlen($new_password) < 6) {
    echo json_encode(['success' => false, 'error' => 'New password must be at least 6 characters.']);
    exit();
}

$stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    echo json_encode(['success' => false, 'error' => 'Account not found.']);
    exit();
}

if (password_verify($new_password, $user['password'])) {
    echo json_encode(['success' => false, 'error' => 'New password must be different from your current password.']);
    exit();
}

$newHash = password_hash($new_password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
$stmt->execute([$newHash, $user_id]);

echo json_encode(['success' => true, 'message' => 'Password changed successfully. Please sign in with your new password.']);
?>
