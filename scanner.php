<?php
session_start();
require_once 'db.php';

echo "<div style='font-family: monospace; background: #1e1e1e; color: #00ff00; padding: 20px;'>";
echo "<h3>1. SCANNING SIDEBAR CODE FOR 'SHOP PORTAL' RULE...</h3><pre>";

$files = ['includes/sidebar.php', 'includes/header.php', 'includes/topbar.php'];
foreach ($files as $file) {
    if (file_exists($file)) {
        $lines = explode("\n", file_get_contents($file));
        foreach ($lines as $i => $line) {
            if (stripos($line, 'SHOP PORTAL') !== false || stripos($line, 'SHOP USER') !== false) {
                echo "<b style='color: yellow;'>--- RULE FOUND IN $file ---</b>\n";
                // Print the 6 lines of code right above it so we can see the exact IF condition!
                for ($j = max(0, $i - 6); $j <= $i; $j++) {
                    echo htmlspecialchars($lines[$j]) . "\n";
                }
                echo "\n";
            }
        }
    }
}

echo "</pre><hr><h3>2. CHECKING SUBSCRIPTION TABLE FOR ID 19...</h3><pre>";
$stmt = $pdo->query("SELECT * FROM subscriptions WHERE user_id = 19");
print_r($stmt->fetch(PDO::FETCH_ASSOC));

echo "</pre><hr><h3>3. CHECKING CURRENT BROWSER MEMORY...</h3><pre>";
print_r($_SESSION);

echo "</pre></div>";
?>