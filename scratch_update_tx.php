<?php
require 'config/db.php';
// Update transactions that have a project assigned
$sql1 = "UPDATE transactions t 
         JOIN projects p ON t.project_id = p.id 
         SET t.actual_funding_source_id = p.funding_source_id 
         WHERE t.actual_funding_source_id IS NULL";
$conn->query($sql1);

// Update any remaining transactions to use Income (2) as default
$sql2 = "UPDATE transactions 
         SET actual_funding_source_id = 2 
         WHERE actual_funding_source_id IS NULL";
$conn->query($sql2);

echo "Updated transactions";
