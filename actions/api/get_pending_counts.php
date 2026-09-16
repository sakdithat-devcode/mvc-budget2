<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Notification.php';

$role = $_SESSION['role'] ?? 'unknown';
$user_id = $_SESSION['user_id'];
$active_fy_id = $_SESSION['fiscal_year_id'] ?? null;

$pending_counts = [
    'plan_cut_budget' => 0,
    'plan_borrow_trip' => 0,
    'plan_clear_borrow' => 0,
    'supply_purchase' => 0,
    'supply_borrow' => 0,
    'finance_transfer' => 0,
    'finance_active_loans' => 0
];

if ($conn && $role !== 'unknown') {
    if ($role === 'plan') {
        $r = $conn->query("SELECT COUNT(*) FROM transactions WHERE status = 'pending_plan' AND transaction_type = 'purchase'");
        $pending_counts['plan_cut_budget'] = $r ? (int)$r->fetch_array()[0] : 0;
        
        $r = $conn->query("SELECT COUNT(*) FROM transactions WHERE transaction_type = 'borrow_trip' AND status = 'pending_plan'");
        $pending_counts['plan_borrow_trip'] = $r ? (int)$r->fetch_array()[0] : 0;
        
        $r = $conn->query("SELECT COUNT(*) FROM transactions WHERE 
            (transaction_type IN ('borrow', 'borrow_project') AND status IN ('pending_plan', 'pending_plan_clear')) 
            OR (transaction_type = 'borrow_trip' AND status = 'pending_plan_clear')");
        $pending_counts['plan_clear_borrow'] = $r ? (int)$r->fetch_array()[0] : 0;
    } elseif ($role === 'supply') {
        $r = $conn->query("SELECT COUNT(*) FROM transactions WHERE current_assignee = 'supply' AND transaction_type = 'purchase'");
        $pending_counts['supply_purchase'] = $r ? (int)$r->fetch_array()[0] : 0;
        
        $r = $conn->query("SELECT COUNT(*) FROM transactions WHERE current_assignee = 'supply' AND transaction_type IN ('borrow_project', 'borrow')");
        $pending_counts['supply_borrow'] = $r ? (int)$r->fetch_array()[0] : 0;
    } elseif ($role === 'finance') {
        $r = $conn->query("SELECT COUNT(*) FROM transactions WHERE status = 'pending_finance'");
        $pending_counts['finance_transfer'] = $r ? (int)$r->fetch_array()[0] : 0;
    } elseif ($role === 'director') {
        $r = $conn->query("SELECT COUNT(*) FROM transactions WHERE status IN ('pending_supply', 'pending_plan', 'pending_plan_clear', 'pending_finance')");
        $pending_counts['director_dashboard'] = $r ? (int)$r->fetch_array()[0] : 0;
        
        $r2 = $conn->query("SELECT SUM(amount) FROM transactions WHERE status IN ('pending_supply', 'pending_plan', 'pending_plan_clear', 'pending_finance')");
        $pending_counts['director_dashboard_amount'] = $r2 ? (int)$r2->fetch_array()[0] : 0;
    }
}

// Get unread notification count
$unread_count = Notification::getUnreadCount($conn, $role, $user_id, $active_fy_id);
$pending_counts['unread_notifications'] = $unread_count;

echo json_encode([
    'status' => 'success',
    'counts' => $pending_counts
]);
