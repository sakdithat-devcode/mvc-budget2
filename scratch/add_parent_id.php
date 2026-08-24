<?php
require_once __DIR__ . '/../config/db.php';

try {
    // Check if parent_id exists
    $res = $conn->query("SHOW COLUMNS FROM projects LIKE 'parent_id'");
    if ($res->num_rows == 0) {
        $conn->query("ALTER TABLE projects ADD COLUMN parent_id int(11) DEFAULT NULL AFTER id");
        echo "Column parent_id added.\n";
        
        $conn->query("ALTER TABLE projects ADD CONSTRAINT fk_proj_parent FOREIGN KEY (parent_id) REFERENCES projects(id) ON DELETE CASCADE");
        echo "Foreign key constraint added.\n";
    } else {
        echo "Column parent_id already exists.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
