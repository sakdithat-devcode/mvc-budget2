<?php

$host = 'localhost';
$dbname = 'mvc_budget_v2';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $e->getMessage());
}

function getDbConnection(): PDO
{
    global $pdo;

    if (!isset($pdo) || !$pdo instanceof PDO) {
        throw new Exception('Database connection is not available.');
    }

    return $pdo;
}
