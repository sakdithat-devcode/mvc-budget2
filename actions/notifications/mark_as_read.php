<?php
// ไฟล์: actions/notifications/mark_as_read.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Notification.php';

$role = $_SESSION['role'] ?? null;
$user_id = $_SESSION['user_id'] ?? null;

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$id = isset($_POST['id']) ? intval($_POST['id']) : (isset($_GET['id']) ? intval($_GET['id']) : 0);

if ($action === 'mark_all') {
    $active_fy_id = $_SESSION['fiscal_year_id'] ?? null;
    $res = Notification::markAllAsRead($conn, $role, $user_id, $active_fy_id);
    echo json_encode(['success' => $res]);
    exit;
} elseif ($id > 0) {
    $res = Notification::markAsRead($conn, $id);
    echo json_encode(['success' => $res]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid request']);
