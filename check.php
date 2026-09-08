<?php
require_once 'db.php';
$stmt = $pdo->query("SELECT * FROM salesman_locations ORDER BY id DESC LIMIT 5");
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h2 style='font-family:sans-serif;'>Live Database Check</h2>";
if(empty($data)) {
    echo "<h3 style='color:red;'>TABLE IS EMPTY! The phone is not saving data.</h3>";
} else {
    echo "<h3 style='color:green;'>SUCCESS! Data is arriving!</h3>";
    echo "<pre>"; print_r($data); echo "</pre>";
}
?>