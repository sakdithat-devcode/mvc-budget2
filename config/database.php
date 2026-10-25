<?php
// กำหนดผ่าน environment หรือ config/database.local.php ซึ่งไม่เก็บใน Git
$config = [
    'host' => getenv('DB_HOST') ?: '127.0.0.1',
    'port' => (int)(getenv('DB_PORT') ?: 3306),
    'username' => getenv('DB_USER') ?: 'root',
    'password' => getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '',
    'database' => getenv('DB_NAME') ?: 'mvc_budget',
];
$local = __DIR__ . '/database.local.php';
if (is_file($local)) {
    $config = array_replace($config, require $local);
}
return $config;