<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_id = $_SESSION['company_id'];
    
    // We expect an array of keys
    $selected_keys = $_POST['locked_keys'] ?? [];
    if (!is_array($selected_keys)) {
        $selected_keys = [];
    }
    
    $selected_keys = array_map('trim', $selected_keys);
    $selected_keys = array_filter($selected_keys);
    
    $password = trim($_POST['password'] ?? '');
    
    try {
        $hash = '';
        if ($password !== '') {
            if (strlen($password) < 4) {
                echo json_encode(['success' => false, 'message' => 'Password must be at least 4 characters long.']);
                exit;
            }
            $hash = password_hash($password, PASSWORD_BCRYPT);
        } else {
            // Password is empty. If there are selected keys, we need to try to get the existing hash from DB.
            if (!empty($selected_keys)) {
                $stmt = $pdo->prepare("SELECT password_hash FROM page_locks WHERE company_id = ? LIMIT 1");
                $stmt->execute([$company_id]);
                $hash = $stmt->fetchColumn();
                
                if (!$hash) {
                    echo json_encode(['success' => false, 'message' => 'Please enter a password to lock the selected pages.']);
                    exit;
                }
            }
        }
        
        // 1. Delete all existing locks for this company
        $stmt = $pdo->prepare("DELETE FROM page_locks WHERE company_id = ?");
        $stmt->execute([$company_id]);
        
        // 2. Clear session unlocked flags
        if (isset($_SESSION['page_unlocked'])) {
            unset($_SESSION['page_unlocked']);
        }
        
        // 3. Insert new locks
        if (!empty($selected_keys) && $hash) {
            $stmt = $pdo->prepare("INSERT INTO page_locks (company_id, page_key, password_hash) VALUES (?, ?, ?)");
            foreach ($selected_keys as $key) {
                $stmt->execute([$company_id, $key, $hash]);
            }
        }
        
        echo json_encode(['success' => true]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>
