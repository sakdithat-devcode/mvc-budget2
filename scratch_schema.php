<?php
require 'config/db.php';
$sql = "ALTER TABLE user ADD COLUMN profile_pic VARCHAR(255) NULL, ADD COLUMN preferences TEXT NULL";
if ($conn->query($sql)) {
    echo "Success\n";
} else {
    echo "Error: " . $conn->error . "\n";
}
