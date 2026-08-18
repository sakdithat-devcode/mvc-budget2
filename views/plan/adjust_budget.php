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
        <div class="p-4">
            <h2 class="mb-4">🔄 ปรับปรุงงบประมาณโครงการ</h2>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-primary">
                        <tr>
                            <th>โครงการ</th>
                            <th>งบประมาณตั้งไว้</th>
                            <th>ใช้จ่ายไป</th>
                            <th>คงเหลือ</th>
                            <th>การกระทำ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($projects as $p): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($p['name']); ?></td>
                            <td><?php echo number_format($p['estimated_amount'], 2); ?></td>
                            <td><?php echo number_format($p['actual_amount'], 2); ?></td>
                            <td><?php echo number_format($p['estimated_amount'] - $p['actual_amount'], 2); ?></td>
                            <td>
                                <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#adjustModal" 
                                        onclick="setProjectId(<?php echo $p['id']; ?>)">
                                    ปรับปรุง
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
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
