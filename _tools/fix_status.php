<?php
require 'config/db.php';
$conn->query("UPDATE projects SET status = 'active' WHERE status = '' OR status IS NULL");
echo "Updated.";
?>
