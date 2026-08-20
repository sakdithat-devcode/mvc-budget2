<?php
session_start();
require_once '../../config/db.php';
require_once '../../helpers/Auth.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $font = $_POST['font'] ?? 'sarabun';
    $theme = $_POST['theme'] ?? 'light';
    $language = $_POST['language'] ?? 'th';
    $notif_email = $_POST['notif_email'] ?? '0';
    $notif_system = $_POST['notif_system'] ?? '0';
    $username = $_SESSION['username'];

    $preferences = json_encode([
        'font' => $font,
        'theme' => $theme,
        'language' => $language,
        'notif_email' => $notif_email === '1',
        'notif_system' => $notif_system === '1'
    ]);

    $stmt = $conn->prepare("UPDATE user SET preferences = ? WHERE username = ?");
    $stmt->bind_param("ss", $preferences, $username);
    
    if ($stmt->execute()) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false]);
    }
}
