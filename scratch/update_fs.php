<?php
require_once __DIR__ . '/../config/db.php';
$conn->query("UPDATE funding_sources SET name='งบประมาณ' WHERE id=1");
$conn->query("UPDATE funding_sources SET name='งบรายได้' WHERE id=2");
echo "Updated successfully.";
