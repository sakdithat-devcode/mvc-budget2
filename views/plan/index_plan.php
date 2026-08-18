<?php
// ไฟล์: views/plan/index.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

$budgetCtrl = new BudgetController($conn);
$projects = [];
$message = '';

try {
    $projects = $budgetCtrl->getAllProjects();
} catch (Exception $e) {
    $message = 'เกิดข้อผิดพลาด: ' . htmlspecialchars($e->getMessage());
}

if (isset($_SESSION['success'])) {
    $message = $_SESSION['success'];
    unset($_SESSION['success']);
} elseif (isset($_SESSION['error'])) {
    $message = $_SESSION['error'];
    unset($_SESSION['error']);
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>งานแผน | ระบบบริหารจัดการงบประมาณ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0 fw-bold" style="color: var(--brand-dark);">งานแผน - จัดการโครงการและงบประมาณ</h4>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-info alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <i class="bi bi-info-circle me-2"></i> <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="card card-modern">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <h5 class="fw-semibold mb-0" style="color: var(--text-dark);">รายการโครงการ</h5>
                        <button class="btn btn-primary px-4" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                            <i class="bi bi-plus-lg me-2"></i> เพิ่มโครงการใหม่
                        </button>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead style="background-color: #f8fafc;">
                                <tr>
                                    <th class="text-muted fw-semibold">ID</th>
                                    <th class="text-muted fw-semibold">ชื่อโครงการ</th>
                                    <th class="text-muted fw-semibold">หมวดหมู่</th>
                                    <th class="text-muted fw-semibold">งบประมาณ</th>
                                    <th class="text-muted fw-semibold">ใช้จ่ายจริง</th>
                                    <th class="text-muted fw-semibold">คงเหลือ</th>
                                    <th class="text-muted fw-semibold">สถานะ</th>
                                    <th class="text-muted fw-semibold text-end">การกระทำ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($projects as $p): ?>
                                <tr>
                                    <td><span class="text-muted">#<?php echo htmlspecialchars($p['id']); ?></span></td>
                                    <td class="fw-medium"><?php echo htmlspecialchars($p['name']); ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($p['category_name'] ?? '-'); ?></span></td>
                                    <td>฿<?php echo number_format($p['estimated_amount'], 2); ?></td>
                                    <td>฿<?php echo number_format($p['actual_amount'], 2); ?></td>
                                    <td class="text-success fw-semibold">฿<?php echo number_format($p['estimated_amount'] - $p['actual_amount'], 2); ?></td>
                                    <td>
                                        <?php if($p['status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#createTransactionModal"
                                                onclick="document.getElementById('transProjectId').value = <?php echo $p['id']; ?>;">
                                            จองงบ/จัดซื้อ
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal เพิ่มโครงการ -->
    <div class="modal fade" id="addProjectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">เพิ่มโครงการใหม่</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/plan/add_project.php" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">หมวดหมู่</label>
                            <select name="category_id" class="form-control" required>
                                <option value="">--เลือกหมวดหมู่--</option>
                                <?php
                                $categories = $budgetCtrl->getAllCategories();
                                foreach ($categories as $cat): ?>
                                    <option value="<?php echo htmlspecialchars($cat['id']); ?>">
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">ชื่อโครงการ</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">จำนวนเงิน</label>
                            <input type="number" name="amount" class="form-control" step="0.01" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary">บันทึก</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal จองงบ -->
    <div class="modal fade" id="createTransactionModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">สร้างรายการ (จองงบ)</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/plan/create_transaction.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="project_id" id="transProjectId">
                        <div class="mb-3">
                            <label class="form-label">ประเภทรายการ</label>
                            <select name="transaction_type" class="form-control" required>
                                <option value="purchase">จัดซื้อจัดจ้าง (ปกติ)</option>
                                <option value="borrow">ยืมเงินทดรอง</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">จำนวนเงิน (โดยประมาณ)</label>
                            <input type="number" name="amount" class="form-control" step="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">หมายเหตุ</label>
                            <input type="text" name="remark" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary">ส่งให้พัสดุ/การเงิน</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
