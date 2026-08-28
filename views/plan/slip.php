<?php
// ไฟล์: views/plan/slip.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';

Auth::requireRole('plan');

if (!isset($_GET['id'])) {
    header('Location: ../../views/plan/cut_budget.php');
    exit();
}

$transaction_id = (int)$_GET['id'];

// ดึงข้อมูลรายการ
$sql = "SELECT t.*, p.name as project_name, u.username as creator_name, fs.name as funding_source_name, u_plan.username as plan_approver
        FROM transactions t 
        LEFT JOIN projects p ON t.project_id = p.id 
        LEFT JOIN user u ON t.created_by = u.id
        LEFT JOIN funding_sources fs ON t.actual_funding_source_id = fs.id
        LEFT JOIN audit_logs al ON t.id = al.transaction_id AND al.action LIKE 'แผนอนุมัติเงินยืม%'
        LEFT JOIN user u_plan ON al.user_id = u_plan.id
        WHERE t.id = ? 
        ORDER BY al.created_at DESC LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $transaction_id);
$stmt->execute();
$t = $stmt->get_result()->fetch_assoc();

if (!$t) {
    header('Location: ../../views/plan/cut_budget.php');
    exit();
}

$page_title = 'สลิปการตัดงบประมาณ';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สลิปการตัดงบประมาณ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .slip-container {
            max-width: 500px;
            margin: 40px auto;
            background: #fff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            border-top: 6px solid #0dcaf0;
        }
        .slip-header { text-align: center; margin-bottom: 25px; border-bottom: 2px dashed #eee; padding-bottom: 20px; }
        .slip-row { display: flex; justify-content: space-between; margin-bottom: 15px; }
        .slip-label { color: #6c757d; font-size: 0.9rem; }
        .slip-value { font-weight: 600; color: #212529; text-align: right; }
        .slip-amount { font-size: 1.8rem; font-weight: bold; color: #dc3545; text-align: center; margin: 20px 0; padding: 15px; background: #fff5f5; border-radius: 8px; }
        @media print {
            body { background-color: #fff; }
            .slip-container { box-shadow: none; margin: 0; padding: 0; max-width: 100%; border: none; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="container">
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show shadow-sm mt-4 max-w-500 mx-auto no-print" style="max-width: 500px;" role="alert">
                <div class="d-flex align-items-center">
                    <i class="bi bi-check-circle-fill fs-4 me-3"></i>
                    <div>
                        <h6 class="fw-bold mb-1">สำเร็จ</h6>
                        <span><?= htmlspecialchars($_SESSION['success']) ?></span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <div class="slip-container">
            <div class="slip-header">
                <i class="bi bi-receipt fs-1 text-info mb-2 d-block"></i>
                <h4 class="fw-bold mb-1">สลิปยืนยันการตัดงบ</h4>
                <p class="text-muted small mb-0">ระบบบริหารงบประมาณ</p>
            </div>
            
            <div class="slip-row">
                <span class="slip-label">รหัสรายการ</span>
                <span class="slip-value">#<?= htmlspecialchars($t['id']) ?></span>
            </div>
            <div class="slip-row">
                <span class="slip-label">วันที่ดำเนินการ</span>
                <span class="slip-value"><?= date('d/m/Y H:i', strtotime($t['updated_at'])) ?></span>
            </div>
            <div class="slip-row">
                <span class="slip-label">ประเภท</span>
                <span class="slip-value"><?= $t['transaction_type'] === 'purchase' ? 'จัดซื้อจัดจ้าง' : ($t['transaction_type'] === 'borrow_project' ? 'ยืมเงินโครงการ' : 'เงินยืมราชการ') ?></span>
            </div>
            <div class="slip-row">
                <span class="slip-label">แหล่งเงิน</span>
                <span class="slip-value"><?= htmlspecialchars($t['funding_source_name'] ?? 'เงินรายได้สถานศึกษา') ?></span>
            </div>
            <div class="slip-row">
                <span class="slip-label">โครงการ/รายการ</span>
                <span class="slip-value"><?= htmlspecialchars($t['project_name'] ?? $t['remark'] ?? '-') ?></span>
            </div>
            
            <div class="slip-amount">
                <div class="small text-muted fw-normal mb-1">จำนวนเงินที่ตัดงบ</div>
                ฿<?= number_format($t['actual_amount'] ?? $t['amount'], 2) ?>
            </div>
            
            <div class="slip-row">
                <span class="slip-label">ผู้ทำรายการ</span>
                <span class="slip-value"><?= htmlspecialchars($_SESSION['username']) ?></span>
            </div>
            <div class="slip-row">
                <span class="slip-label">สถานะปัจจุบัน</span>
                <span class="slip-value text-warning"><i class="bi bi-clock me-1"></i>รอการเงินโอนเบิกจ่าย</span>
            </div>
            
            <div class="text-center mt-4 pt-3 border-top no-print">
                <button onclick="window.print()" class="btn btn-primary px-4 me-2">
                    <i class="bi bi-printer me-2"></i> พิมพ์สลิป
                </button>
                <a href="cut_budget.php" class="btn btn-outline-secondary px-4">
                    กลับหน้าหลัก
                </a>
            </div>
        </div>
    </div>
</body>
</html>
