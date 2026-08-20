<?php
// ไฟล์: views/director/index_director.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('director');
$page_title = 'ภาพรวมผู้บริหาร';

$budgetCtrl = new BudgetController($conn);
$dashboardData = [];
$detail = null;
$message = '';
$selectedCategoryId = $_GET['category_id'] ?? null;

try {
    $dashboardData = $budgetCtrl->getDashboardSummary() ?? ['categories' => [], 'funding_sources' => [], 'top_projects' => []];
    
    if ($selectedCategoryId) {
        $detail = $budgetCtrl->getProjectsByCategory((int)$selectedCategoryId);
    }
} catch (Exception $e) {
    $message = 'เกิดข้อผิดพลาด: ' . htmlspecialchars($e->getMessage());
}

$categories = $dashboardData['categories'] ?? [];
$funding_sources = $dashboardData['funding_sources'] ?? [];
$top_projects = $dashboardData['top_projects'] ?? [];

$totalEstimated = 0;
$totalActual = 0;
$catNames = [];
$catEstimated = [];
$catActual = [];

foreach ($categories as $cat) {
    $totalEstimated += $cat['total_estimated'] ?? 0;
    $totalActual += $cat['total_actual'] ?? 0;
    
    $catNames[] = $cat['name'];
    $catEstimated[] = $cat['total_estimated'];
    $catActual[] = $cat['total_actual'];
}

$totalRemaining = $totalEstimated - $totalActual;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ผู้บริหาร | ระบบบริหารจัดการงบประมาณ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="d-flex bg-light">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1 d-flex flex-column" style="min-width: 0;">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper p-4 flex-grow-1 overflow-auto">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0 fw-bold" style="color: var(--brand-dark);">Dashboard ผู้บริหาร - ภาพรวมงบประมาณ</h4>
            </div>
            
            <!-- Alerts handled by SweetAlert2 -->
            
            <!-- Summary Cards -->
            <div class="row mb-4 g-4">
                <div class="col-md-3">
                    <div class="card card-modern h-100 border-start border-4 border-primary p-2">
                        <div class="card-body">
                            <h6 class="card-title text-muted fw-semibold">งบประมาณทั้งหมด</h6>
                            <h3 class="text-primary fw-bold mb-0">฿<?php echo number_format($totalEstimated, 2); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-modern h-100 border-start border-4 border-warning p-2">
                        <div class="card-body">
                            <h6 class="card-title text-muted fw-semibold">ใช้จ่ายไปแล้ว</h6>
                            <h3 class="text-warning fw-bold mb-0">฿<?php echo number_format($totalActual, 2); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-modern h-100 border-start border-4 border-success p-2">
                        <div class="card-body">
                            <h6 class="card-title text-muted fw-semibold">คงเหลือ</h6>
                            <h3 class="text-success fw-bold mb-0">฿<?php echo number_format($totalRemaining, 2); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card card-modern h-100 border-start border-4 border-info p-2">
                        <div class="card-body">
                            <h6 class="card-title text-muted fw-semibold">ร้อยละการเบิกจ่าย</h6>
                            <h3 class="text-info fw-bold mb-0"><?php echo $totalEstimated > 0 ? round(($totalActual / $totalEstimated) * 100) : 0; ?>%</h3>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Row -->
            <div class="row mb-4 g-4">
                <!-- Donut Chart -->
                <div class="col-lg-4">
                    <div class="card card-modern h-100 shadow-sm border-0">
                        <div class="card-body p-4 text-center">
                            <h5 class="fw-semibold mb-4" style="color: var(--text-dark);">สัดส่วนงบประมาณ</h5>
                            <div style="position: relative; height:250px; width:100%">
                                <canvas id="budgetDonutChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Bar Chart -->
                <div class="col-lg-8">
                    <div class="card card-modern h-100 shadow-sm border-0">
                        <div class="card-body p-4">
                            <h5 class="fw-semibold mb-4" style="color: var(--text-dark);">การเบิกจ่ายแยกตามหมวดหมู่</h5>
                            <div style="position: relative; height:250px; width:100%">
                                <canvas id="categoryBarChart"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Bottom Row: Top 5 Projects & Funding Sources -->
            <div class="row g-4 mb-4">
                <!-- Funding Sources -->
                <div class="col-lg-5">
                    <div class="card card-modern shadow-sm border-0 h-100">
                        <div class="card-body p-4">
                            <h5 class="fw-semibold mb-4 text-dark"><i class="bi bi-wallet2 text-success me-2"></i> สรุปตามแหล่งเงิน (Funding Sources)</h5>
                            <?php if (empty($funding_sources)): ?>
                                <p class="text-muted">ยังไม่มีข้อมูลแหล่งเงิน</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle">
                                        <thead class="table-light">
                                            <tr>
                                                <th>แหล่งเงิน</th>
                                                <th class="text-end">งบทั้งหมด</th>
                                                <th class="text-end">คงเหลือ</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($funding_sources as $fs): ?>
                                            <?php 
                                                $fsName = !empty($fs['name']) ? $fs['name'] : 'ไม่ระบุ';
                                                $fsEst = $fs['total_estimated'] ?? 0;
                                                $fsAct = $fs['total_actual'] ?? 0;
                                                $fsRem = $fsEst - $fsAct;
                                            ?>
                                            <tr>
                                                <td class="fw-medium text-dark"><?php echo htmlspecialchars($fsName); ?></td>
                                                <td class="text-end text-muted">฿<?php echo number_format($fsEst, 2); ?></td>
                                                <td class="text-end text-success fw-bold">฿<?php echo number_format($fsRem, 2); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Top 5 Projects -->
                <div class="col-lg-7">
                    <div class="card card-modern shadow-sm border-0 h-100">
                        <div class="card-body p-4">
                            <h5 class="fw-semibold mb-4 text-danger"><i class="bi bi-fire me-2"></i> Top 5 โครงการเบิกจ่ายสูงสุด</h5>
                            <?php if (empty($top_projects)): ?>
                                <p class="text-muted">ยังไม่มีข้อมูลโครงการ</p>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover align-middle border-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th>ชื่อโครงการ</th>
                                                <th>หมวดหมู่</th>
                                                <th class="text-end">เบิกจ่ายไปแล้ว</th>
                                                <th class="text-end">งบตั้งไว้</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($top_projects as $tp): ?>
                                            <tr>
                                                <td class="fw-bold text-dark"><?php echo htmlspecialchars($tp['name']); ?></td>
                                                <td class="text-muted small"><?php echo htmlspecialchars($tp['category_name'] ?? 'ไม่ระบุ'); ?></td>
                                                <td class="text-end text-danger fw-semibold">฿<?php echo number_format($tp['actual_amount'], 2); ?></td>
                                                <td class="text-end text-muted">฿<?php echo number_format($tp['estimated_amount'], 2); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Detail Drill-Down (Optional, old table) -->
            <?php if (!empty($detail)): ?>
            <div class="card card-modern border-0 mt-4 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-semibold mb-4 text-primary"><i class="bi bi-pin-angle me-2"></i> รายละเอียดโครงการในหมวดหมู่ที่เลือก</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle border">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-muted fw-semibold">รหัส</th>
                                    <th class="text-muted fw-semibold">ชื่อโครงการ</th>
                                    <th class="text-muted fw-semibold text-end">งบประมาณตั้งไว้</th>
                                    <th class="text-muted fw-semibold text-end">ใช้จ่ายจริง</th>
                                    <th class="text-muted fw-semibold text-end">คงเหลือ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($detail as $proj): ?>
                                <tr>
                                    <td><span class="text-muted">#<?php echo $proj['id']; ?></span></td>
                                    <td class="fw-medium text-dark"><?php echo htmlspecialchars($proj['name']); ?></td>
                                    <td class="text-end">฿<?php echo number_format($proj['estimated_amount'], 2); ?></td>
                                    <td class="text-end text-danger">฿<?php echo number_format($proj['actual_amount'], 2); ?></td>
                                    <td class="text-end text-success fw-semibold">฿<?php echo number_format($proj['estimated_amount'] - $proj['actual_amount'], 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // Chart.js Configuration
        const totalActual = <?php echo $totalActual; ?>;
        const totalRemaining = <?php echo $totalRemaining > 0 ? $totalRemaining : 0; ?>;
        
        // Donut Chart: Budget Usage
        const ctxDonut = document.getElementById('budgetDonutChart').getContext('2d');
        
        const gradWarning = ctxDonut.createLinearGradient(0, 0, 0, 250);
        gradWarning.addColorStop(0, '#f59e0b');
        gradWarning.addColorStop(1, '#d97706');
        
        const gradSuccess = ctxDonut.createLinearGradient(0, 0, 0, 250);
        gradSuccess.addColorStop(0, '#10b981');
        gradSuccess.addColorStop(1, '#059669');

        new Chart(ctxDonut, {
            type: 'doughnut',
            data: {
                labels: ['ใช้จ่ายไปแล้ว', 'งบประมาณคงเหลือ'],
                datasets: [{
                    data: [totalActual, totalRemaining],
                    backgroundColor: [gradWarning, gradSuccess],
                    borderWidth: 0,
                    hoverOffset: 6,
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { font: { family: "'Sarabun', sans-serif" } }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.9)',
                        titleFont: { size: 14, family: "'Sarabun', sans-serif" },
                        bodyFont: { size: 13, family: "'Sarabun', sans-serif" },
                        padding: 12,
                        cornerRadius: 8
                    }
                },
                cutout: '75%'
            }
        });

        // Bar Chart: Category Expenses
        const catNames = <?php echo json_encode($catNames); ?>;
        const catEstimated = <?php echo json_encode($catEstimated); ?>;
        const catActual = <?php echo json_encode($catActual); ?>;
        
        const ctxBar = document.getElementById('categoryBarChart').getContext('2d');
        
        const gradDanger = ctxBar.createLinearGradient(0, 0, 0, 300);
        gradDanger.addColorStop(0, '#ef4444');
        gradDanger.addColorStop(1, '#dc2626');

        const gradPrimary = ctxBar.createLinearGradient(0, 0, 0, 300);
        gradPrimary.addColorStop(0, '#3b82f6');
        gradPrimary.addColorStop(1, '#2563eb');

        new Chart(ctxBar, {
            type: 'bar',
            data: {
                labels: catNames,
                datasets: [
                    {
                        label: 'ใช้จ่ายจริง',
                        data: catActual,
                        backgroundColor: gradDanger,
                        borderRadius: 6,
                        borderSkipped: false
                    },
                    {
                        label: 'งบตั้งไว้',
                        data: catEstimated,
                        backgroundColor: gradPrimary,
                        borderRadius: 6,
                        borderSkipped: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: "'Sarabun', sans-serif" } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { borderDash: [4, 4] },
                        ticks: { font: { family: "'Sarabun', sans-serif" } }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { font: { family: "'Sarabun', sans-serif" } }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.9)',
                        titleFont: { size: 14, family: "'Sarabun', sans-serif" },
                        bodyFont: { size: 13, family: "'Sarabun', sans-serif" },
                        padding: 12,
                        cornerRadius: 8
                    }
                }
            }
        });

        // SweetAlert2 Toast for Error Messages
        <?php if ($message): ?>
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer)
                toast.addEventListener('mouseleave', Swal.resumeTimer)
            }
        });
        Toast.fire({
            icon: 'error',
            title: '<?php echo addslashes($message); ?>'
        });
        <?php endif; ?>
    </script>
</body>
</html>
