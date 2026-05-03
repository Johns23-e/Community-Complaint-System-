<?php
// One-time script to create complaint_messages table if it does not exist
// Usage: load this file in a browser or run via CLI once after deployment.

require_once __DIR__ . '/includes/db_connect.php';

try {
    $sql = "
        CREATE TABLE IF NOT EXISTS complaint_messages (
            id INT AUTO_INCREMENT PRIMARY KEY,
            complaint_id INT NOT NULL,
            sender_type ENUM('user','admin') NOT NULL,
            sender_id INT NULL,
            message TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_complaint_created (complaint_id, created_at),
            CONSTRAINT fk_cm_complaint FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";

    $pdo->exec($sql);
    echo 'complaint_messages table ensured.';
} catch (Exception $e) {
    http_response_code(500);
    echo 'Error creating table: ' . htmlspecialchars($e->getMessage());
}


