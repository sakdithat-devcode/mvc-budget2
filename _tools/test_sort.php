<?php
require 'config/db.php';
$category_id = 7;
$action = 'down';
$stmt = $conn->prepare("SELECT id, sort_order FROM budget_categories WHERE id = ?");
$stmt->bind_param("i", $category_id);
$stmt->execute();
$res = $stmt->get_result();
$cat = $res->fetch_assoc();
print_r($cat);

$stmt2 = $conn->prepare("SELECT id, sort_order FROM budget_categories WHERE sort_order > ? ORDER BY sort_order ASC LIMIT 1");
$stmt2->bind_param("i", $cat['sort_order']);
$stmt2->execute();
$swap_cat = $stmt2->get_result()->fetch_assoc();
print_r($swap_cat);

$upd1 = $conn->prepare("UPDATE budget_categories SET sort_order = ? WHERE id = ?");
$upd1->bind_param("ii", $swap_cat['sort_order'], $cat['id']);
var_dump($upd1->execute());

$upd2 = $conn->prepare("UPDATE budget_categories SET sort_order = ? WHERE id = ?");
$upd2->bind_param("ii", $cat['sort_order'], $swap_cat['id']);
var_dump($upd2->execute());
