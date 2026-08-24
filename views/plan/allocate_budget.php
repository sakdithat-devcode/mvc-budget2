<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';

Auth::requireRole('plan');

// Get funding sources
$sql_fs = "SELECT * FROM funding_sources ORDER BY id ASC";
$res_fs = $conn->query($sql_fs);
$funding_sources = $res_fs ? $res_fs->fetch_all(MYSQLI_ASSOC) : [];

// Get central incomes total per funding source
$incomes = [];
$res_inc = $conn->query("SELECT funding_source_id, SUM(amount) as total FROM incomes GROUP BY funding_source_id");
if ($res_inc) {
    while ($row = $res_inc->fetch_assoc()) {
        $incomes[$row['funding_source_id']] = (float)$row['total'];
    }
}

// Get allocated total per funding source
$allocated = [];
$res_alloc = $conn->query("SELECT funding_source_id, SUM(allocated_amount) as total FROM projects WHERE status = 'active' GROUP BY funding_source_id");
if ($res_alloc) {
    while ($row = $res_alloc->fetch_assoc()) {
        $allocated[$row['funding_source_id']] = (float)$row['total'];
    }
}

// Get projects
$fiscal_year_id = $_SESSION['fiscal_year_id'] ?? null;
$sql_proj = "SELECT p.*, fs.name as funding_source_name, bc.name as category_name
             FROM projects p 
             LEFT JOIN funding_sources fs ON p.funding_source_id = fs.id 
             LEFT JOIN budget_categories bc ON p.category_id = bc.id
             WHERE p.status = 'active'";
if ($fiscal_year_id) {
    $sql_proj .= " AND p.fiscal_year_id = $fiscal_year_id ";
}
$sql_proj .= " ORDER BY p.funding_source_id ASC, p.id DESC";
$res_proj = $conn->query($sql_proj);
$projects = $res_proj ? $res_proj->fetch_all(MYSQLI_ASSOC) : [];

$message = '';
$messageType = 'info';
if (isset($_SESSION['success'])) {
    $message = $_SESSION['success'];
    $messageType = 'success';
    unset($_SESSION['success']);
} elseif (isset($_SESSION['error'])) {
    $message = $_SESSION['error'];
    $messageType = 'error';
    unset($_SESSION['error']);
}

$page_title = 'จัดสรรงบประมาณจริงลงโครงการ';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดสรรงบประมาณจริง | งานแผน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        .fs-card {
            border-radius: 12px;
            border: none;
            transition: transform 0.2s;
            background: #fff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }
        .progress-slim {
            height: 8px;
            border-radius: 4px;
            background-color: #e9ecef;
        }
        .table-allocate input[type="number"] {
            width: 150px;
            text-align: right;
            font-weight: bold;
            color: #0d6efd;
            border: 2px solid #e9ecef;
            border-radius: 8px;
        }
        .table-allocate input[type="number"]:focus {
            border-color: #0d6efd;
            box-shadow: none;
        }
    </style>
</head>
<body class="d-flex bg-light">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper p-4">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="mb-1 fw-bold theme-text">
                        <i class="bi bi-diagram-3 icon-gradient-primary me-2"></i> จัดสรรงบประมาณจริงลงโครงการ
                    </h4>
                    <p class="text-muted mb-0">ดึงเงินจากกองกลาง (งวดเงิน) มาเติมเข้าสู่โครงการที่ได้รับอนุมัติงบฝันไว้</p>
                </div>
            </div>

            <?php if($message): ?>
                <div class="alert alert-<?=$messageType === 'success' ? 'success' : 'danger'?> alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-triangle' ?>-fill fs-4 me-3"></i>
                        <div><?= htmlspecialchars($message) ?></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Central Pool Status -->
            <h5 class="fw-bold mb-3">สถานะเงินกองกลางตามแหล่งเงิน</h5>
            <div class="row mb-4">
                <?php foreach ($funding_sources as $fs): 
                    $inc = $incomes[$fs['id']] ?? 0;
                    $allc = $allocated[$fs['id']] ?? 0;
                    $rem = $inc - $allc;
                    $pct = $inc > 0 ? ($allc / $inc) * 100 : 0;
                ?>
                <div class="col-md-6 mb-3">
                    <div class="fs-card p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div>
                                <h5 class="fw-bold text-dark mb-1"><?= htmlspecialchars($fs['name']) ?></h5>
                                <span class="badge bg-primary-subtle text-primary rounded-pill">รับเข้ากองกลางรวม: <?= number_format($inc, 2) ?> บาท</span>
                            </div>
                            <div class="text-end">
                                <h4 class="fw-bold text-success mb-0"><?= number_format($rem, 2) ?></h4>
                                <small class="text-muted">คงเหลือรอจัดสรร (บาท)</small>
                            </div>
                        </div>
                        <div class="progress progress-slim mb-2">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: <?= $pct ?>%"></div>
                        </div>
                        <div class="d-flex justify-content-between text-muted small">
                            <span>จัดสรรลงโครงการแล้ว: <strong class="text-dark"><?= number_format($allc, 2) ?></strong></span>
                            <span><?= number_format($pct, 1) ?>%</span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Allocation Form -->
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-0">
                    <form action="../../actions/plan/save_allocation.php" method="POST">
                        <div class="table-responsive">
                            <table class="table table-hover table-allocate mb-0 align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-4">โครงการ</th>
                                        <th>แหล่งเงิน</th>
                                        <th class="text-end">งบตามแผน (ฝัน)</th>
                                        <th class="text-end">ยอดจ่ายจริง (Actual)</th>
                                        <th class="text-end pe-4" style="width: 250px;">งบที่ได้รับจัดสรรจริง (Allocated)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($projects)): ?>
                                        <tr><td colspan="5" class="text-center py-4 text-muted">ไม่มีโครงการที่เปิดใช้งาน</td></tr>
                                    <?php endif; ?>
                                    
                                    <?php 
                                    $current_fs = null;
                                    foreach ($projects as $p): 
                                        if ($current_fs !== $p['funding_source_id']):
                                            $current_fs = $p['funding_source_id'];
                                    ?>
                                        <tr class="table-secondary">
                                            <td colspan="5" class="ps-4 fw-bold">แหล่งเงิน: <?= htmlspecialchars($p['funding_source_name']) ?></td>
                                        </tr>
                                    <?php endif; ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-dark"><?= htmlspecialchars($p['name']) ?></div>
                                            <div class="small text-muted"><i class="bi bi-tag"></i> <?= htmlspecialchars($p['category_name']) ?></div>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($p['funding_source_name']) ?></span></td>
                                        <td class="text-end text-muted"><?= number_format($p['estimated_amount'], 2) ?></td>
                                        <td class="text-end <?= $p['actual_amount'] > 0 ? 'text-danger' : 'text-muted' ?>"><?= number_format($p['actual_amount'], 2) ?></td>
                                        <td class="text-end pe-4">
                                            <input type="hidden" name="project_ids[]" value="<?= $p['id'] ?>">
                                            <input type="number" name="allocated_amounts[<?= $p['id'] ?>]" class="form-control d-inline-block" step="0.01" min="<?= $p['actual_amount'] ?>" value="<?= $p['allocated_amount'] ?>">
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="card-footer bg-white border-top p-4 text-end rounded-bottom-4">
                            <button type="submit" class="btn btn-primary px-4 py-2 fw-bold rounded-3">
                                <i class="bi bi-save me-2"></i> บันทึกการจัดสรรงบประมาณ
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
</body>
</html>
