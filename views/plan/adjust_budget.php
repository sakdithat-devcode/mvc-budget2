<?php
// ไฟล์: views/plan/adjust_budget.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('plan');

$page_title = 'ปรับปรุงงบประมาณ';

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
                <div>
                    <h4 class="mb-1 fw-bold text-dark">
                        <i class="bi bi-sliders icon-gradient-primary me-2"></i> ปรับปรุงงบประมาณโครงการ
                    </h4>
                    <p class="text-muted mb-0">ปรับเพิ่มหรือลดงบประมาณสำหรับโครงการที่กำลังดำเนินการ</p>
                </div>
            </div>
            
            <?php if (isset($_SESSION['success'])): ?>
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="card card-enterprise overflow-hidden border-0">
                <div class="card-header bg-white border-0 p-4">
                    <h5 class="fw-bold text-dark mb-0">เลือกโครงการที่ต้องการปรับปรุง</h5>
                </div>
                
                <div class="table-responsive">
                    <table class="table table-enterprise mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">โครงการ</th>
                                <th class="text-end">งบประมาณตั้งไว้</th>
                                <th class="text-end">ใช้จ่ายไป</th>
                                <th class="text-end">คงเหลือ</th>
                                <th class="text-end pe-4">การกระทำ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($projects as $p): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-dark"><?php echo htmlspecialchars($p['name']); ?></td>
                                <td class="text-end fw-semibold text-muted">฿<?php echo number_format($p['estimated_amount'], 2); ?></td>
                                <td class="text-end text-danger fw-semibold">฿<?php echo number_format($p['actual_amount'], 2); ?></td>
                                <td class="text-end text-success fw-bold">฿<?php echo number_format($p['estimated_amount'] - $p['actual_amount'], 2); ?></td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-outline-primary px-3 rounded-pill" style="font-size: 0.85rem;" data-bs-toggle="modal" data-bs-target="#adjustModal" 
                                            onclick="openAdjustModal(<?php echo $p['id']; ?>, '<?php echo htmlspecialchars($p['name'], ENT_QUOTES); ?>', <?php echo $p['estimated_amount']; ?>)">
                                        <i class="bi bi-pencil-square me-1"></i> ปรับปรุง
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
    
    <!-- Enterprise Modal -->
    <div class="modal fade" id="adjustModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark">
                        <i class="bi bi-sliders text-primary me-2"></i> ปรับปรุงงบประมาณ
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/plan/adjust_budget.php" method="POST">
                    <div class="modal-body p-4">
                        <input type="hidden" name="project_id" id="modalProjectId">
                        
                        <div class="mb-4">
                            <label class="form-label-enterprise">โครงการที่เลือก</label>
                            <input type="text" id="modalProjectName" class="form-control form-control-enterprise bg-light text-muted" readonly>
                        </div>
                        
                        <div class="row mb-4">
                            <div class="col-6">
                                <label class="form-label-enterprise">งบประมาณปัจจุบัน</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted border-end-0">฿</span>
                                    <input type="text" id="currentBudget" class="form-control form-control-enterprise bg-light border-start-0 ps-0 text-muted" readonly>
                                </div>
                            </div>
                            <div class="col-6">
                                <label class="form-label-enterprise">งบประมาณใหม่ (พรีวิว)</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-success text-white border-0">฿</span>
                                    <input type="text" id="newBudgetPreview" class="form-control form-control-enterprise fw-bold text-success border-success" readonly style="background-color: #f0fdf4;">
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label-enterprise">ประเภทการปรับปรุง</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-arrow-down-up"></i></span>
                                <select name="adjust_type" id="adjustType" class="form-select form-control-enterprise border-start-0 ps-0" required onchange="calculatePreview()">
                                    <option value="increase">เพิ่มงบประมาณ (+)</option>
                                    <option value="decrease">ลดงบประมาณ (-)</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label-enterprise">จำนวนเงินที่ปรับ</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0">฿</span>
                                <input type="number" name="amount" id="adjustAmount" class="form-control form-control-enterprise border-start-0 ps-0" step="0.01" required oninput="calculatePreview()" placeholder="0.00">
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label-enterprise">หมายเหตุ / เหตุผล</label>
                            <textarea name="reason" class="form-control form-control-enterprise" rows="2" placeholder="ระบุเหตุผลในการปรับปรุงงบ..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0 bg-white rounded-bottom-4">
                        <button type="button" class="btn btn-light px-4" style="border-radius: 8px;" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary px-4" style="border-radius: 8px;">ยืนยันการปรับปรุง</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        let currentAmountValue = 0;

        function openAdjustModal(id, name, amount) {
            document.getElementById('modalProjectId').value = id;
            document.getElementById('modalProjectName').value = name;
            currentAmountValue = parseFloat(amount);
            document.getElementById('currentBudget').value = currentAmountValue.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            document.getElementById('adjustAmount').value = '';
            calculatePreview();
        }

        function calculatePreview() {
            let adjustType = document.getElementById('adjustType').value;
            let adjustAmountStr = document.getElementById('adjustAmount').value;
            let adjustAmount = parseFloat(adjustAmountStr) || 0;
            
            let newAmount = currentAmountValue;
            if (adjustType === 'increase') {
                newAmount += adjustAmount;
            } else if (adjustType === 'decrease') {
                newAmount -= adjustAmount;
            }
            
            let previewInput = document.getElementById('newBudgetPreview');
            previewInput.value = newAmount.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            
            if (newAmount < 0) {
                previewInput.classList.remove('text-success');
                previewInput.classList.add('text-danger');
            } else {
                previewInput.classList.remove('text-danger');
                previewInput.classList.add('text-success');
            }
        }
    </script>
</body>
</html>
