<?php
session_start();
// 🚀 FORCE INDIAN STANDARD TIME SO DASHBOARD MATH WORKS PERFECTLY
date_default_timezone_set('Asia/Kolkata');

require_once 'db.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? $_GET['action'] ?? '';

// 1. SAVE LOCATION (From Mobile Phone)
if ($action === 'save_location') {
    $company_id = (int)$_POST['company_id'];
    $salesman_id = (int)$_POST['salesman_id'];
    $salesman_name = trim($_POST['salesman_name']);
    $lat = (float)$_POST['lat'];
    $lng = (float)$_POST['lng'];
    $status = trim($_POST['status'] ?? 'moving');
    
    $tracked_at = date('Y-m-d H:i:s');
    $date_only = date('Y-m-d');

    if ($lat && $lng && $salesman_id) {
        $stmt = $pdo->prepare("INSERT INTO salesman_locations (company_id, salesman_id, salesman_name, lat, lng, status, tracked_at, date_only) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$company_id, $salesman_id, $salesman_name, $lat, $lng, $status, $tracked_at, $date_only]);
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Missing data']);
    }
    exit;
}

// 2. GET LIVE LOCATIONS
if ($action === 'get_live') {
    $company_id = (int)$_SESSION['company_id'];
    $today = date('Y-m-d');
    
    $stmt = $pdo->prepare("
        SELECT sl1.* 
        FROM salesman_locations sl1
        INNER JOIN (
            SELECT salesman_id, MAX(tracked_at) as max_time 
            FROM salesman_locations 
            WHERE company_id = ? AND date_only = ?
            GROUP BY salesman_id
        ) sl2 ON sl1.salesman_id = sl2.salesman_id AND sl1.tracked_at = sl2.max_time
    ");
    $stmt->execute([$company_id, $today]);
    $locations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $locations]);
    exit;
}

// 3. GET ROUTE HISTORY (All day coordinates)
if ($action === 'get_history') {
    $company_id = (int)$_SESSION['company_id'];
    $salesman_id = (int)$_POST['salesman_id'];
    $date = trim($_POST['date']);
    
    $stmt = $pdo->prepare("SELECT lat, lng, tracked_at, status FROM salesman_locations WHERE company_id = ? AND salesman_id = ? AND date_only = ? ORDER BY tracked_at ASC");
    $stmt->execute([$company_id, $salesman_id, $date]);
    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['success' => true, 'data' => $history]);
    exit;
}

echo json_encode(['success' => false, 'error' => 'Invalid action']);
?>