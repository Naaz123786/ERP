<?php
session_start();
require_once 'db.php';

if (!isset($_SESSION['logged_in']) || !isset($_SESSION['company_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'verify';
    $company_id = $_SESSION['company_id'];
    
    if ($action === 'reset') {
        $login_password = trim($_POST['login_password'] ?? '');
        $user_id = $_SESSION['user_id'];
        
        if (!$login_password) {
            echo json_encode(['success' => false, 'message' => 'Please enter your login password.']);
            exit;
        }
        
        try {
            $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $user_password = $stmt->fetchColumn();
            
            if ($user_password && password_verify($login_password, $user_password)) {
                $stmt = $pdo->prepare("DELETE FROM page_locks WHERE company_id = ?");
                $stmt->execute([$company_id]);
                
                if (isset($_SESSION['page_unlocked'])) {
                    unset($_SESSION['page_unlocked']);
                }
                echo json_encode(['success' => true, 'message' => 'All page locks have been removed.']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Incorrect login password.']);
            }
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error']);
        }
        exit;
    }
    
    // Normal verify path
    $page_key = trim($_POST['page_key'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$page_key || !$password) {
        echo json_encode(['success' => false, 'message' => 'Missing data']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT password_hash FROM page_locks WHERE company_id = ? AND page_key = ?");
        $stmt->execute([$company_id, $page_key]);
        $hash = $stmt->fetchColumn();

        if ($hash && password_verify($password, $hash)) {
            $_SESSION['page_unlocked'][$page_key] = true;
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Incorrect password']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}
?>
