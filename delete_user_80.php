<?php
/**
 * delete_user_80.php — ONE-TIME cleanup
 * Deletes user #80 only (confirmed test entry, no company/subscription/
 * business_activation rows exist for this id — verified against a real
 * DB export before writing this script).
 *
 * Delete this file from the server after running it once.
 */

session_start();
require_once __DIR__ . '/db.php';

$ADMIN_EMAILS = [
    'virutailor@gmail.com',
    'ganeeshkarri143@gmail.com',
    'success.works.software@gmail.com',
    'tailormanya2@gmail.com',
];

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$stmtMe = $pdo->prepare("SELECT email FROM users WHERE id = :uid LIMIT 1");
$stmtMe->execute([':uid' => $_SESSION['user_id']]);
$rowMe = $stmtMe->fetch();
$currentUserEmail = $rowMe['email'] ?? null;

if (!$currentUserEmail || !in_array(strtolower($currentUserEmail), array_map('strtolower', $ADMIN_EMAILS), true)) {
    http_response_code(403);
    die("Access denied.");
}

$targetId = 80;

// Safety check: confirm this id has no related data before deleting, exactly
// as verified manually — if that has changed, stop and show what's there
// instead of deleting blindly.
$checks = [
    'companies' => 'user_id',
    'subscriptions' => 'user_id',
    'business_activations' => 'user_id',
];
$blockers = [];
foreach ($checks as $table => $col) {
    $stmt = $pdo->prepare("SELECT COUNT(*) AS cnt FROM `$table` WHERE `$col` = :id");
    $stmt->execute([':id' => $targetId]);
    $cnt = (int)$stmt->fetch()['cnt'];
    if ($cnt > 0) $blockers[] = "$table ($cnt row(s))";
}

if (!empty($blockers)) {
    die("Not deleting — user #$targetId has related data in: " . implode(', ', $blockers) . ". Review manually.");
}

$stmt = $pdo->prepare("SELECT id, username, email FROM users WHERE id = :id");
$stmt->execute([':id' => $targetId]);
$user = $stmt->fetch();

if (!$user) {
    die("User #$targetId not found — may already be deleted.");
}

$del = $pdo->prepare("DELETE FROM users WHERE id = :id");
$del->execute([':id' => $targetId]);

echo "Deleted user #$targetId — username: " . htmlspecialchars($user['username']) . ", email: " . htmlspecialchars($user['email']);
