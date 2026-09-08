<?php
session_start();
require_once 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not logged in.']);
    exit();
}

$theme = $_POST['theme'] ?? '';
if (!in_array($theme, ['light', 'dark', 'system'], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid theme value.']);
    exit();
}

try {
    // Self-heal, same as theme_init.php, in case this endpoint is ever hit first.
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS theme_preference VARCHAR(10) NOT NULL DEFAULT 'system'");
    } catch (Exception $e) {
        $colCheck = $pdo->query("SHOW COLUMNS FROM users LIKE 'theme_preference'");
        if ($colCheck && $colCheck->rowCount() === 0) {
            $pdo->exec("ALTER TABLE users ADD COLUMN theme_preference VARCHAR(10) NOT NULL DEFAULT 'system'");
        }
    }

    $stmt = $pdo->prepare("UPDATE users SET theme_preference = ? WHERE id = ?");
    $stmt->execute([$theme, $_SESSION['user_id']]);

    // Keep the fast-path cookie in sync so the very next page load doesn't need a DB hit.
    setcookie('theme_pref', $theme, time() + 31536000, '/', '', false, false);

    echo json_encode(['success' => true, 'theme' => $theme]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not save preference.']);
}