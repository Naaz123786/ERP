<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false]);
    exit();
}

// Store which portal this check passed for — if they switch portals
// (shop vs company), each has its own subscription/device_type, so the
// check needs to run again for the other portal.
$_SESSION['device_check_passed'] = $_SESSION['portal_type'] ?? null;

echo json_encode(['success' => true]);
?>
