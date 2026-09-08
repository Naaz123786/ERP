<?php
session_start();
require_once 'db.php';
header('Content-Type: text/plain');

$login_id = trim($_GET['login_id'] ?? '');
$stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR mobile_number = ?");
$stmt->execute([$login_id, $login_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) { echo "no user\n"; exit(); }

echo "=== ALL companies rows for user_id={$user['id']} ===\n";
$stmt = $pdo->prepare("SELECT id, company_name, business_type, created_at FROM companies WHERE user_id = ?");
$stmt->execute([$user['id']]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $c) {
    echo "id={$c['id']} name='{$c['company_name']}' business_type=" . var_export($c['business_type'], true) . " created={$c['created_at']}\n";
}
?>
