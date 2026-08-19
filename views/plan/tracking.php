<?php
// ไฟล์: views/plan/tracking.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';
Auth::requireRole('plan');

$budgetCtrl = new BudgetController($conn);
$periods = $budgetCtrl->getActivePeriods();

$fiscal_year_id = $_SESSION['fiscal_year_id'] ?? null;
$sql = "SELECT t.*, p.name as project_name 
        FROM transactions t 
        LEFT JOIN projects p ON t.project_id = p.id
        WHERE 1=1 ";
        
if ($fiscal_year_id) {
    $sql .= " AND p.fiscal_year_id = $fiscal_year_id ";
}
$sql .= " ORDER BY t.id DESC";
$result = $conn->query($sql);
$transactions = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$page_title = 'ติดตามสถานะเบิกจ่าย';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ติดตามสถานะ | งานแผน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            <h4 class="mb-4 fw-bold text-dark"><i class="bi bi-clock-history me-2 text-primary"></i> ติดตามสถานะเบิกจ่าย</h4>
            
            <div class="card card-modern">
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="bg-light">
                                <tr>
                                    <th>ID</th>
                                    <th>โครงการ</th>
                                    <th>ประเภท</th>
                                    <th>จำนวนเงิน (จอง)</th>
                                    <th>จำนวนเงิน (จ่ายจริง)</th>
                                    <th>สถานะ</th>
                                    <th>อัปเดตล่าสุด</th>
                                    <th class="text-center">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($transactions as $t): ?>
                                <tr>
                                    <td>#<?php echo $t['id']; ?></td>
                                    <td class="fw-medium text-dark"><?php echo htmlspecialchars($t['project_name']); ?></td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?php echo $t['transaction_type'] === 'purchase' ? 'จัดซื้อ' : 'เงินยืม'; ?>
                                        </span>
                                    </td>
                                    <td>฿<?php echo number_format($t['amount'], 2); ?></td>
                                    <td class="text-success fw-bold">
                                        <?php echo isset($t['actual_amount']) && $t['actual_amount'] > 0 ? '฿'.number_format($t['actual_amount'], 2) : '-'; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $status_class = 'bg-secondary';
                                        $status_text = $t['status'];
                                        if ($t['status'] === 'pending_supply') { $status_class = 'bg-warning text-dark'; $status_text = 'รอดำเนินการ (พัสดุ)'; }
                                        elseif ($t['status'] === 'pending_plan') { $status_class = 'bg-info text-dark'; $status_text = 'รอตัดงบ (แผนงาน)'; }
                                        elseif ($t['status'] === 'pending_finance') { $status_class = 'bg-primary text-white'; $status_text = 'รอโอนเงิน (การเงิน)'; }
                                        elseif ($t['status'] === 'completed') { $status_class = 'bg-success text-white'; $status_text = 'เสร็จสิ้น'; }
                                        ?>
                                        <span class="badge <?php echo $status_class; ?> rounded-pill px-3"><?php echo $status_text; ?></span>
                                    </td>
                                    <td class="text-muted small">
                                        <?php echo date('d/m/Y H:i', strtotime($t['updated_at'] ?? $t['created_at'])); ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($t['status'] === 'pending_plan'): ?>
                                        <button type="button" class="btn btn-sm btn-primary" onclick="confirmCutBudget(<?php echo $t['id']; ?>, '<?php echo htmlspecialchars($t['project_name'], ENT_QUOTES); ?>', <?php echo $t['actual_amount'] ?? $t['amount']; ?>)">
                                            <i class="bi bi-scissors me-1"></i> ตัดงบ
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($transactions)): ?>
                                <tr><td colspan="7" class="text-center text-muted py-4">ไม่มีประวัติการเบิกจ่าย</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
    <script>
        function confirmCutBudget(id, projectName, amount) {
            Swal.fire({
                title: 'ยืนยันการตัดงบประมาณ?',
                html: `คุณกำลังจะตัดงบจากยอดรวมของโครงการ<br><strong>${projectName}</strong><br><br>จำนวนเงิน: <strong class="text-success fs-4">฿${new Intl.NumberFormat('en-US', {minimumFractionDigits: 2}).format(amount)}</strong>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#0d6efd',
                cancelButtonColor: '#6c757d',
                confirmButtonText: '<i class="bi bi-check-circle me-1"></i> ยืนยันตัดงบ',
                cancelButtonText: 'ยกเลิก'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = `../../actions/plan/cut_budget.php?id=${id}`;
                }
            });
        }
    </script>
</body>
</html>