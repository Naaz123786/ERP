<?php
// To use: require_once 'includes/page_lock_protect.php'; enforce_page_lock('purchase');
function enforce_page_lock($page_key) {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    
    if (!defined('REFRESH_CHECKED')) {
        define('REFRESH_CHECKED', true);
        $current_url = $_SERVER['REQUEST_URI'] ?? '';
        $last_url = $_SESSION['global_last_url'] ?? '';
        $is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
        
        if (!$is_ajax && $_SERVER['REQUEST_METHOD'] === 'GET' && !empty($last_url) && $current_url === $last_url) {
            $_SESSION['page_unlocked'] = []; // Lock all pages on refresh
        }
        
        if (!$is_ajax && $_SERVER['REQUEST_METHOD'] === 'GET') {
            $_SESSION['global_last_url'] = $current_url;
        }
    }
    
    // Check if already unlocked in session
    if (isset($_SESSION['page_unlocked'][$page_key]) && $_SESSION['page_unlocked'][$page_key] === true) {
        return true;
    }
    
    global $pdo;
    if (!isset($pdo)) {
        require_once __DIR__ . '/../db.php';
    }
    
    $company_id = $_SESSION['company_id'] ?? 0;
    
    try {
        $stmt = $pdo->prepare("SELECT 1 FROM page_locks WHERE company_id = ? AND page_key = ?");
        $stmt->execute([$company_id, $page_key]);
        if ($stmt->fetchColumn()) {
            // Page is locked and not unlocked in session -> Redirect to dashboard with lock query
            $current_url = $_SERVER['REQUEST_URI'];
            header("Location: dashboard.php?lock=" . urlencode($page_key) . "&return=" . urlencode($current_url));
            exit();
        }
    } catch (Exception $e) {
        // Ignore DB errors and allow access if we can't check
    }
    return true;
}
?>
