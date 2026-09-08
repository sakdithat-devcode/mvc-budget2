<?php
require_once __DIR__ . '/config/db.php';
$conn->query("UPDATE transactions SET actual_funding_source_id = 1 WHERE actual_funding_source_id IS NULL");
echo "Fixed actual_funding_source_id.";
