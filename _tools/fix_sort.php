<?php
require 'config/db.php';
$conn->query("SET @row_num=0");
$conn->query("UPDATE budget_categories SET sort_order = (@row_num:=@row_num+1) ORDER BY id");
echo "Done";
