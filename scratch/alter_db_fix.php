<?php
require_once __DIR__ . '/../config/db.php';

$queries = [
    "UPDATE audit_logs SET project_id = NULL WHERE project_id IS NOT NULL AND project_id NOT IN (SELECT id FROM projects)",
    "UPDATE audit_logs SET transaction_id = NULL WHERE transaction_id IS NOT NULL AND transaction_id NOT IN (SELECT id FROM transactions)",
    "ALTER TABLE audit_logs ADD CONSTRAINT fk_audit_proj FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL",
    "ALTER TABLE audit_logs ADD CONSTRAINT fk_audit_trans FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE SET NULL"
];

$results = [];
foreach ($queries as $sql) {
    if ($conn->query($sql)) {
        $results[] = ["sql" => $sql, "status" => "success"];
    } else {
        $results[] = ["sql" => $sql, "status" => "error", "error" => $conn->error];
    }
}

echo json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
