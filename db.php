<?php
// 1. Force Global Scope to prevent duplicate connections opening in the background
global $pdo;
if (isset($pdo) && $pdo instanceof PDO) {
    return;
}

// 2. Prevent aggressive browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

$host = 'localhost'; 
$dbname = 'successw1_sucessworks_db'; 
$username = 'root'; 
$password = 'root'; 

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_PERSISTENT         => false, // STRICTLY FALSE to prevent connection leaks
    PDO::ATTR_TIMEOUT            => 4,     // Kill stuck connections after 4 seconds to free up space
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
];

$maxAttempts = 5; // Allow 5 retry attempts
$attempt = 0;

while ($attempt < $maxAttempts) {
    $attempt++;
    try {
        $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, $options);
        
        // 3. Force immediate garbage collection when the script ends
        // This is the most critical fix for shared hosting
        register_shutdown_function(function() {
            global $pdo;
            $pdo = null;
        });

        break; // Connection successful, break the loop
        
    } catch (PDOException $e) {
        $err = strtolower($e->getMessage());
        $isLimitError = strpos($err, '1040') !== false || strpos($err, 'too many connections') !== false;

        if ($isLimitError && $attempt < $maxAttempts) {
            // Exponential backoff: Wait 0.2s, then 0.4s, then 0.6s to let server breathe
            usleep(200000 * $attempt);
            continue;
        }

        // 4. Smart Auto-Recovery UI instead of a dead error page
        http_response_code(503);
        header('Retry-After: 3');
        die('
            <div style="font-family: system-ui, sans-serif; text-align: center; margin-top: 15vh; color: #1e293b;">
                <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2" style="margin-bottom:15px;">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                <h2 style="margin-bottom: 8px;">Traffic Spike Detected</h2>
                <p style="color: #64748b; font-size: 14px;">The database is currently handling heavy traffic.</p>
                <p style="color: #2563eb; font-weight: bold; font-size: 14px;">Auto-reconnecting in <span id="sec">3</span> seconds...</p>
                <script>
                    let s = 3;
                    setInterval(() => { s--; if(s>0) document.getElementById("sec").innerText = s; }, 1000);
                    setTimeout(() => { window.location.reload(); }, 3000);
                </script>
            </div>
        ');
    }
}
?>