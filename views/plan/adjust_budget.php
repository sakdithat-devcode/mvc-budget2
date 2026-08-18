<?php
// ไฟล์: views/plan/adjust_budget.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('plan');

$projects = [];
$sql = "SELECT * FROM projects WHERE status = 'active' ORDER BY id DESC";
$result = $conn->query($sql);
$projects = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ปรับปรุงงบประมาณ | งานแผน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0 fw-bold" style="color: var(--brand-dark);"><i class="bi bi-sliders text-info me-2"></i> ปรับปรุงงบประมาณโครงการ</h4>
            </div>
            
            <div class="card card-modern">
                <div class="card-body p-4">
                    <h5 class="fw-semibold mb-4" style="color: var(--text-dark);">รายการโครงการที่กำลังดำเนินการ</h5>
                    
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead style="background-color: #f8fafc;">
                                <tr>
                                    <th class="text-muted fw-semibold">โครงการ</th>
                                    <th class="text-muted fw-semibold text-end">งบประมาณตั้งไว้</th>
                                    <th class="text-muted fw-semibold text-end">ใช้จ่ายไป</th>
                                    <th class="text-muted fw-semibold text-end">คงเหลือ</th>
                                    <th class="text-muted fw-semibold text-end">การกระทำ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($projects as $p): ?>
                                <tr>
                                    <td class="fw-medium text-dark"><?php echo htmlspecialchars($p['name']); ?></td>
                                    <td class="text-end">฿<?php echo number_format($p['estimated_amount'], 2); ?></td>
                                    <td class="text-end text-danger">฿<?php echo number_format($p['actual_amount'], 2); ?></td>
                                    <td class="text-end text-success fw-semibold">฿<?php echo number_format($p['estimated_amount'] - $p['actual_amount'], 2); ?></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-info rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#adjustModal" 
                                                onclick="setProjectId(<?php echo $p['id']; ?>)">
                                            <i class="bi bi-sliders"></i> ปรับปรุง
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($projects)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-5">
                                        <i class="bi bi-inbox fs-1 d-block mb-2 text-black-50"></i>
                                        ไม่มีโครงการที่สามารถปรับปรุงงบประมาณได้
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Modal -->
    <div class="modal fade" id="adjustModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">ปรับปรุงงบประมาณ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/plan/adjust_budget.php" method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="project_id" id="modalProjectId">
                        <div class="mb-3">
                            <label class="form-label">ประเภทการปรับปรุง</label>
                            <select name="adjust_type" class="form-control" required>
                                <option value="increase">เพิ่มงบประมาณ</option>
                                <option value="decrease">ลดงบประมาณ</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">จำนวนเงินที่ต้องการปรับ</label>
                            <input type="number" name="amount" class="form-control" step="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">เหตุผล</label>
                            <textarea name="reason" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary">ยืนยัน</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function setProjectId(id) {
            document.getElementById('modalProjectId').value = id;
        }
    </script>
</body>
</html>
