<?php
session_start();
require_once '../../config/db.php';
require_once '../../helpers/Auth.php';
require_once '../../controllers/BudgetController.php';
require_once '../../controllers/TransactionController.php';

// ตรวจสอบสิทธิ์
Auth::requireRole('plan');

$user = Auth::user();
$budgetCtrl = new BudgetController($conn);
$transactionCtrl = new TransactionController($conn);

// ดึงข้อมูล
$projects = $budgetCtrl->getAllProjects();
$transactions = $transactionCtrl->getAllTransactions(null, 'plan');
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
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 bg-light p-4">
                <?php include '../../layouts/sidebar.php'; ?>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 p-4">
                <h1 class="mb-4">🎯 งานแผน</h1>
                <p class="text-muted">ยินดีต้อนรับ, <strong><?php echo $user['username']; ?></strong></p>
                
                <!-- Nav Tabs -->
                <ul class="nav nav-tabs mb-4" role="tablist">
                    <li class="nav-item">
                        <a class="nav-link active" href="#projects" data-bs-toggle="tab">โครงการ</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#transactions" data-bs-toggle="tab">รายการที่รอการทำงาน</a>
                    </li>
                </ul>
                
                <div class="tab-content">
                    <!-- Tab: Projects -->
                    <div class="tab-pane fade show active" id="projects">
                        <div class="row mb-3">
                            <div class="col-12">
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                                    + เพิ่มโครงการใหม่
                                </button>
                            </div>
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>รหัส</th>
                                        <th>ชื่อโครงการ</th>
                                        <th>หมวดหมู่</th>
                                        <th>งบประมาณการ</th>
                                        <th>งบจริง</th>
                                        <th>คงเหลือ</th>
                                        <th>สถานะ</th>
                                        <th>การกระทำ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($projects as $project) : ?>
                                    <tr>
                                        <td>#<?php echo $project['id']; ?></td>
                                        <td><?php echo $project['name']; ?></td>
                                        <td><span class="badge bg-info"><?php echo $project['category_name']; ?></span></td>
                                        <td><?php echo number_format($project['estimated_amount'], 2); ?></td>
                                        <td><?php echo number_format($project['actual_amount'], 2); ?></td>
                                        <td><?php echo number_format($project['estimated_amount'] - $project['actual_amount'], 2); ?></td>
                                        <td>
                                            <?php if ($project['status'] == 'active') : ?>
                                            <span class="badge bg-success">ใช้งาน</span>
                                            <?php else : ?>
                                            <span class="badge bg-secondary">ไม่ใช้งาน</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-info" onclick="viewDetail(<?php echo $project['id']; ?>)">ดู</button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Tab: Transactions -->
                    <div class="tab-pane fade" id="transactions">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>รหัส</th>
                                        <th>โครงการ</th>
                                        <th>ประเภท</th>
                                        <th>จำนวนเงิน</th>
                                        <th>สถานะ</th>
                                        <th>การกระทำ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transactions as $trans) : ?>
                                    <tr>
                                        <td>#<?php echo $trans['id']; ?></td>
                                        <td><?php echo $trans['project_name']; ?></td>
                                        <td>
                                            <?php if ($trans['transaction_type'] == 'purchase') : ?>
                                            <span class="badge bg-primary">เบิกจ่าย</span>
                                            <?php else : ?>
                                            <span class="badge bg-warning">เงินยืม</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo number_format($trans['amount'], 2); ?> บาท</td>
                                        <td>
                                            <span class="badge bg-secondary">รอการตัดงบ</span>
                                        </td>
                                        <td>
                                            <button class="btn btn-sm btn-success" onclick="cutBudget(<?php echo $trans['id']; ?>)">
                                                ตัดงบ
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
    </div>
    
    <!-- Modal: Add Project -->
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
                            <label for="category" class="form-label">หมวดหมู่</label>
                            <select class="form-control" id="category" name="category_id" required>
                                <option value="">-- เลือกหมวดหมู่ --</option>
                                <option value="1">เงินเดือนและค่าตอบแทน</option>
                                <option value="2">สิ่งก่อสร้างและปรับปรุง</option>
                                <option value="3">ครุภัณฑ์และอุปกรณ์</option>
                                <option value="4">บริการและการประกอบการ</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="project_name" class="form-label">ชื่อโครงการ</label>
                            <input type="text" class="form-control" id="project_name" name="project_name" required>
                        </div>
                        <div class="mb-3">
                            <label for="amount" class="form-label">งบประมาณการ (บาท)</label>
                            <input type="number" class="form-control" id="amount" name="amount" step="0.01" required>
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
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function viewDetail(projectId) {
            window.location.href = `project_detail.php?id=${projectId}`;
        }
        
        function cutBudget(transactionId) {
            if (confirm('ยืนยันการตัดงบหรือไม่?')) {
                window.location.href = `../../actions/plan/cut_budget.php?id=${transactionId}`;
            }
        }
    </script>
</body>
</html>
