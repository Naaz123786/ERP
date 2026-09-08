<?php
// ══════════════════════════════════════════════════════════
// CHANGE PASSWORD (while logged in) — distinct from update_password.php,
// which is the FORGOT-password flow (no session, identity confirmed via
// security question instead). This endpoint requires the person to already
// be logged in AND to correctly type their CURRENT password before a new
// one is accepted — that's the authentication check here, replacing the
// security-question step since a logged-in session already proves some
// identity, but not that the person currently at the keyboard is really
// the account owner (e.g. a shared/public computer).
// ══════════════════════════════════════════════════════════
session_start();
require_once 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'You must be logged in to change your password.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request.']);
    exit();
}

$user_id = $_SESSION['user_id'];
$currentPassword = trim($_POST['current_password'] ?? '');
$newPassword = trim($_POST['new_password'] ?? '');
$confirmPassword = trim($_POST['confirm_password'] ?? '');

if ($currentPassword === '' || $newPassword === '' || $confirmPassword === '') {
    echo json_encode(['success' => false, 'error' => 'Please fill in all fields.']);
    exit();
}

if ($newPassword !== $confirmPassword) {
    echo json_encode(['success' => false, 'error' => 'New password and confirmation do not match.']);
    exit();
}

// Same minimum-length rule as signup/forgot-password, so users aren't held
// to a stricter standard here than anywhere else in the app.
if (strlen($newPassword) < 6) {
    echo json_encode(['success' => false, 'error' => 'New password must be at least 6 characters.']);
    exit();
}

if ($newPassword === $currentPassword) {
    echo json_encode(['success' => false, 'error' => 'New password must be different from your current password.']);
    exit();
}

$stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($currentPassword, $user['password'])) {
    echo json_encode(['success' => false, 'error' => 'Current password is incorrect.']);
    exit();
}

$newHash = password_hash($newPassword, PASSWORD_DEFAULT);

$stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
$stmt->execute([$newHash, $user_id]);

// ══════════════════════════════════════════════════════════
// Regenerate the session id after a password change — standard security
// practice (prevents a stale session id, if it had ever leaked, from
// remaining valid after a credential change) and also guarantees this
// tab's own session keeps working immediately, without forcing an
// unnecessary re-login for the very account that just proved it knows
// both the old and new password.
// ══════════════════════════════════════════════════════════
session_regenerate_id(true);

echo json_encode(['success' => true, 'message' => 'Password changed successfully.']);
?>
