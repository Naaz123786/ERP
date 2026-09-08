<?php
session_start();
require_once 'db.php';

try {
    // 1. Fix the hidden 'portal_type' inside the subscriptions table!
    $pdo->query("UPDATE subscriptions SET portal_type = 'company' WHERE user_id = 19");
    
    // 2. Overwrite the live browser memory instantly so you don't have to log out
    $_SESSION['portal_type'] = 'company';
    
    echo "<div style='text-align:center; padding: 50px; font-family: sans-serif; background: #f8fafc; height: 100vh;'>";
    echo "<h1 style='color: #16a34a; font-size: 35px;'>✅ HIDDEN SWITCH FLIPPED!</h1>";
    echo "<h3 style='color: #333;'>The portal_type has been successfully forced to 'company'.</h3>";
    echo "<br><br>";
    echo "<a href='dashboard.php' style='padding: 15px 30px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 8px; font-weight: bold; font-size: 20px;'>Go to Dashboard Now</a>";
    echo "</div>";

} catch (Exception $e) {
    echo "<h2>Error: " . $e->getMessage() . "</h2>";
}
?>