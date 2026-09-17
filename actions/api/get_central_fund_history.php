<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';

Auth::requireRole('plan');

header('Content-Type: application/json; charset=utf-8');

$funding_source_id = isset($_GET['funding_source_id']) ? (int)$_GET['funding_source_id'] : 0;
$amount_type = isset($_GET['amount_type']) ? $_GET['amount_type'] : '';
$fiscal_year_id = $_SESSION['fiscal_year_id'] ?? 0;

if (!$funding_source_id || !$amount_type || !$fiscal_year_id) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid parameters']);
    exit;
}

$sql = "SELECT c.*, u.username as created_by_name, p.name as project_name 
        FROM central_fund_transactions c
        LEFT JOIN user u ON c.created_by = u.id
        LEFT JOIN projects p ON c.project_id = p.id
        WHERE c.fiscal_year_id = ? AND c.funding_source_id = ? AND c.amount_type = ?
        ORDER BY c.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("iis", $fiscal_year_id, $funding_source_id, $amount_type);
$stmt->execute();
$result = $stmt->get_result();

$history = [];
while ($row = $result->fetch_assoc()) {
    // Format amount for display
    $row['amount_formatted'] = number_format($row['amount'], 2);
    
    // Format date
    $date = new DateTime($row['created_at']);
    $row['created_at_formatted'] = $date->format('d/m/Y H:i');
    
    // Determine sign based on transaction type
    if ($row['transaction_type'] === 'add' || $row['transaction_type'] === 'initial' || $row['transaction_type'] === 'return') {
        $row['type_label'] = '<span class="badge bg-success-subtle text-success">รายรับ</span>';
        $row['sign'] = '+';
        $row['color_class'] = 'text-success';
    } elseif ($row['transaction_type'] === 'allocate') {
        $row['type_label'] = '<span class="badge bg-danger-subtle text-danger">จัดสรร (รายจ่าย)</span>';
        $row['sign'] = '-';
        $row['color_class'] = 'text-danger';
    } else {
        $row['type_label'] = '<span class="badge bg-secondary-subtle text-secondary">ไม่ทราบ</span>';
        $row['sign'] = '';
        $row['color_class'] = '';
    }
    
    $history[] = $row;
}

echo json_encode(['status' => 'success', 'data' => $history]);
