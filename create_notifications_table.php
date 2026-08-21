<?php
require_once __DIR__ . '/config/db.php';

echo "<h2>Database Updates</h2>";

try {
    // 1. Create notifications table
    $sql1 = "CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NULL,
        role VARCHAR(50) NOT NULL,
        message TEXT NOT NULL,
        is_read TINYINT(1) DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_role (role),
        INDEX idx_user (user_id),
        INDEX idx_is_read (is_read)
    )";
    
    if ($conn->query($sql1)) {
        echo "<p>Table 'notifications' created or already exists.</p>";
    } else {
        echo "<p>Error creating table 'notifications': " . $conn->error . "</p>";
    }

    // 2. Add rejection_reason column to transactions
    $checkColSql = "SHOW COLUMNS FROM transactions LIKE 'rejection_reason'";
    $result = $conn->query($checkColSql);
    
    if ($result->num_rows == 0) {
        $sql2 = "ALTER TABLE transactions ADD COLUMN rejection_reason TEXT NULL AFTER status";
        if ($conn->query($sql2)) {
            echo "<p>Column 'rejection_reason' added to 'transactions' table.</p>";
        } else {
            echo "<p>Error adding column: " . $conn->error . "</p>";
        }
    } else {
        echo "<p>Column 'rejection_reason' already exists in 'transactions' table.</p>";
    }

} catch (Exception $e) {
    echo "<p>Exception: " . $e->getMessage() . "</p>";
}

echo "<p>Done.</p>";
?>
