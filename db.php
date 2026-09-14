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
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_PERSISTENT         => false,
    PDO::ATTR_TIMEOUT            => 4,
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
];

// Candidates for local / live credentials
$passwordsToTry = ['root', '', '123456'];
$dbNamesToTry   = ['erp software', 'erp_software', 'successw1_sucessworks_db'];

$connected = false;
$lastException = null;

// 3. Smart Auto-Detect & Auto-Create Connection Engine
foreach ($passwordsToTry as $pwd) {
    foreach ($dbNamesToTry as $dbCandidate) {
        try {
            $pdo = new PDO("mysql:host=$host;dbname=$dbCandidate;charset=utf8mb4", 'root', $pwd, $options);
            $connected = true;
            break 2;
        } catch (PDOException $e) {
            $lastException = $e;
            
            // If access was granted but database didn't exist yet, auto-create it!
            $errMsg = strtolower($e->getMessage());
            if (strpos($errMsg, 'unknown database') !== false || strpos($errMsg, '1049') !== false) {
                try {
                    $rawPdo = new PDO("mysql:host=$host;charset=utf8mb4", 'root', $pwd, $options);
                    $escapedDbName = "`" . str_replace("`", "``", $dbCandidate) . "`";
                    $rawPdo->exec("CREATE DATABASE IF NOT EXISTS $escapedDbName DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                    $rawPdo = null;

                    // Re-connect to the created DB
                    $pdo = new PDO("mysql:host=$host;dbname=$dbCandidate;charset=utf8mb4", 'root', $pwd, $options);
                    $connected = true;
                    break 2;
                } catch (Exception $exCreate) {
                    $lastException = $exCreate;
                }
            }
        }
    }
}

if ($connected && isset($pdo) && $pdo instanceof PDO) {
    register_shutdown_function(function() {
        global $pdo;
        $pdo = null;
    });
} else {
    // 4. Smart Auto-Recovery UI instead of dead error page
    http_response_code(503);
    header('Retry-After: 3');
    $errDetail = $lastException ? htmlspecialchars($lastException->getMessage()) : 'Database Connection Failed';
    die('
        <div style="font-family: system-ui, sans-serif; text-align: center; margin-top: 15vh; color: #1e293b; padding: 20px;">
            <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2" style="margin-bottom:15px;">
                <circle cx="12" cy="12" r="10"></circle>
                <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
            <h2 style="margin-bottom: 8px;">Traffic Spike Detected / Database Connecting</h2>
            <p style="color: #64748b; font-size: 14px; max-width: 500px; margin: 0 auto 12px;">' . $errDetail . '</p>
            <p style="color: #2563eb; font-weight: bold; font-size: 14px;">Auto-reconnecting in <span id="sec">3</span> seconds...</p>
            <script>
                let s = 3;
                setInterval(() => { s--; if(s>0) document.getElementById("sec").innerText = s; }, 1000);
                setTimeout(() => { window.location.reload(); }, 3000);
            </script>
        </div>
    ');
}
?>