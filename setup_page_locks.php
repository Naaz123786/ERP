<?php
require_once 'db.php';

try {
    $sql = "CREATE TABLE IF NOT EXISTS page_locks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        company_id INT NOT NULL,
        page_key VARCHAR(60) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY (company_id, page_key)
    )";
    $pdo->exec($sql);
    echo "Table created successfully.";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
