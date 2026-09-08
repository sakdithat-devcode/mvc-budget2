<?php
session_start();
require_once '../../config/db.php';
require_once '../../helpers/Auth.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../../helpers/CSRF.php';
    CSRF::validateToken();

    require_once '../../helpers/UserSettings.php';
    
    $data = [
        'font' => $_POST['font'] ?? 'sarabun',
        'theme' => $_POST['theme'] ?? 'light',
        'language' => $_POST['language'] ?? 'th',
        'notif_email' => $_POST['notif_email'] ?? '0',
        'notif_system' => $_POST['notif_system'] ?? '0'
    ];

    if (UserSettings::save($conn, $_SESSION['user_id'], $data)) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => $conn->error]);
    }
}
