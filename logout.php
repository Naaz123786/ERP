<?php
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    session_start();
}

$company_id = $_SESSION['company_id'] ?? null;

// 🚀 UNLINK WHATSAPP SESSION FROM RENDER API ON APPLICATION LOGOUT
if ($company_id) {
    try {
        $renderApiUrl = "https://success-whatsapp-api.onrender.com/session/logout/" . urlencode((string)$company_id);
        
        $ch = curl_init($renderApiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 2); // 2-second limit so logout remains instant
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        curl_exec($ch);
        curl_close($ch);
    } catch (Exception $e) {
        // Silently continue logout if Render API is sleeping or unreachable
    }
}

// Clear all session variables
$_SESSION = array();

// Prevent caching of the logout process itself
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logging Out</title>
    <script>
        // 1. Wipe all local storage & session storage
        localStorage.clear();
        sessionStorage.clear();

        // 2. Clear Service Worker Caches (Kills the ghost sidebar)
        if ('caches' in window) {
            caches.keys().then(function(names) {
                for (let name of names) { caches.delete(name); }
            });
        }

        // 3. Unregister the Service Worker
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.getRegistrations().then(function(registrations) {
                for(let registration of registrations) { registration.unregister(); }
            });
        }

        // 4. COLLAPSE THE HISTORY STACK (The Android Gesture Fix)
        var isMobileDevice = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent);
        if (isMobileDevice) {
            let stepsBack = window.history.length - 1;
            if (stepsBack > 0) {
                window.history.go(-stepsBack);
            }
        }
        
        // 5. Always ensure we end up at login.php after the stack collapses
        setTimeout(function() {
            window.location.replace("login.php");
        }, 300); 
    </script>
</head>
<body style="background-color: #F4F7FE; display:flex; justify-content:center; align-items:center; height:100vh; margin:0;">
    <h3 style="color:#001a40; font-family:sans-serif;">Signing out securely...</h3>
</body>
</html>