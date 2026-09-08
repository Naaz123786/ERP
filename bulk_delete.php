<?php
/**
 * bulk_delete.php — Bulk AJAX delete handler for items and parties
 * POST: ids (JSON array), module (party|item)
 * Returns JSON: {"success": true, "deleted": N} or {"success": false, "error": "..."}
 */
session_start();
require_once 'db.php';

header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not authenticated']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit();
}

$rawIds     = $_POST['ids'] ?? '[]';
$module     = trim($_POST['module'] ?? '');
$company_id = (int)$_SESSION['company_id'];

$ids = json_decode($rawIds, true);
if (!is_array($ids)) $ids = [];
$ids = array_values(array_filter(array_map('intval', $ids), fn($id) => $id > 0));

if (empty($ids) || empty($module)) {
    echo json_encode(['success' => false, 'error' => 'Missing parameters']);
    exit();
}

$allowed = [
    'party' => 'parties',
    'item'  => 'items',
];

if (!isset($allowed[$module])) {
    echo json_encode(['success' => false, 'error' => 'Unknown module']);
    exit();
}

$table = $allowed[$module];

try {
    $pdo->beginTransaction();

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $params = array_merge($ids, [$company_id]);

    // Verify all records belong to this company
    $check = $pdo->prepare("SELECT COUNT(*) FROM `{$table}` WHERE `id` IN ({$placeholders}) AND `company_id` = ?");
    $check->execute($params);
    $found = (int)$check->fetchColumn();

    if ($found !== count($ids)) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'error' => 'Some records not found or access denied']);
        exit();
    }

    $pdo->prepare("DELETE FROM `{$table}` WHERE `id` IN ({$placeholders}) AND `company_id` = ?")->execute($params);

    $pdo->commit();
    echo json_encode(['success' => true, 'deleted' => count($ids)]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
