<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../views/auth/login.php');
    exit;
}

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../../config/db.php';

$totalBudget = 0.00;
$allocatedBudget = 0.00;
$remainingBudget = 0.00;
$recentProjects = [];

if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $totalStmt = $pdo->query('SELECT COALESCE(SUM(total_budget), 0) AS total_budget FROM categories');
        $totalBudget = (float) ($totalStmt->fetchColumn() ?: 0);

        $allocatedStmt = $pdo->query('SELECT COALESCE(SUM(allocated_budget), 0) AS allocated_budget FROM projects');
        $allocatedBudget = (float) ($allocatedStmt->fetchColumn() ?: 0);

        $projectStmt = $pdo->query(
            'SELECT p.id, p.project_code, p.name, p.allocated_budget, c.name AS category_name
             FROM projects p
             LEFT JOIN categories c ON c.id = p.category_id
             ORDER BY p.id DESC
             LIMIT 5'
        );
        $recentProjects = $projectStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $totalBudget = 0.00;
        $allocatedBudget = 0.00;
        $recentProjects = [];
    }
}

$remainingBudget = $totalBudget - $allocatedBudget;
$utilizationRate = $totalBudget > 0 ? ($allocatedBudget / $totalBudget) * 100 : 0;
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1d4ed8;
            --primary-soft: #e8f0ff;
            --success: #198754;
            --success-soft: #eafaf1;
            --warning: #f59e0b;
            --warning-soft: #fff7e8;
            --dark: #0f172a;
            --dark-2: #1e293b;
            --gray-50: #f8fafc;
            --gray-100: #f1f5f9;
            --gray-300: #dbe3ee;
            --gray-500: #64748b;
            --white: #ffffff;
            --shadow: 0 16px 35px rgba(15, 23, 42, 0.08);
        }

        body {
            font-family: 'Kanit', sans-serif;
            background: var(--gray-100);
            color: var(--dark);
        }

        .btn-light {
            background: #ffffff;
            color: #0f172a;
            border: none;
            font-weight: 500;
        }

        .btn-light:hover {
            background: #f1f5f9;
            color: #0f172a;
        }

        .app-shell {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, var(--dark) 0%, var(--dark-2) 100%);
            color: var(--white);
            padding: 24px 18px;
            box-shadow: 20px 0 40px rgba(15, 23, 42, 0.12);
        }

        .brand-box {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 12px 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            margin-bottom: 24px;
        }

        .brand-icon {
            width: 44px;
            height: 44px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.1);
            font-size: 1.4rem;
        }

        .brand-name {
            font-size: 1.15rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            margin: 0;
        }

        .sidebar-section {
            font-size: 0.72rem;
            letter-spacing: 0.1em;
            color: rgba(255, 255, 255, 0.55);
            text-transform: uppercase;
            padding: 0 12px 8px;
            margin-bottom: 12px;
        }

        .nav-menu {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            color: rgba(255, 255, 255, 0.75);
            text-decoration: none;
            padding: 12px 14px;
            border-radius: 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .nav-link:hover,
        .nav-link.active {
            background: rgba(255, 255, 255, 0.08);
            color: var(--white);
            transform: translateX(2px);
        }

        .nav-link i {
            font-size: 1.1rem;
            width: 18px;
            text-align: center;
        }

        .sidebar-footer {
            margin-top: auto;
            padding: 18px 12px 10px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        .mini-card {
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 16px;
            padding: 14px;
        }

        .main-content {
            flex: 1;
            padding: 32px 28px 40px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
        }

        .topbar h1 {
            font-size: clamp(1.8rem, 2vw, 2.4rem);
            font-weight: 700;
            margin: 0;
        }

        .page-subtitle {
            color: var(--gray-500);
            margin-top: 8px;
            font-size: 0.98rem;
        }

        .year-badge {
            background: var(--primary-soft);
            color: var(--primary);
            border: 1px solid rgba(29, 78, 216, 0.12);
            border-radius: 999px;
            padding: 10px 18px;
            font-weight: 600;
        }

        .metric-card {
            border: 0;
            border-radius: 22px;
            box-shadow: var(--shadow);
            overflow: hidden;
            background: var(--white);
            height: 100%;
        }

        .metric-card .card-body {
            padding: 22px 20px;
        }

        .metric-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 18px;
        }

        .metric-icon {
            width: 52px;
            height: 52px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .metric-label {
            color: var(--gray-500);
            font-size: 0.82rem;
            margin: 0;
        }

        .metric-value {
            font-size: clamp(1.5rem, 2vw, 2.1rem);
            font-weight: 700;
            margin: 0;
            letter-spacing: -0.02em;
        }

        .metric-card.total .metric-icon {
            background: var(--primary-soft);
            color: var(--primary);
        }

        .metric-card.allocated .metric-icon {
            background: var(--warning-soft);
            color: var(--warning);
        }

        .metric-card.remaining .metric-icon {
            background: var(--success-soft);
            color: var(--success);
        }

        .metric-card.total .metric-value {
            color: var(--primary);
        }

        .metric-card.remaining .metric-value {
            color: var(--success);
        }

        .progress-panel {
            margin-top: 22px;
            display: flex;
            align-items: center;
            gap: 14px;
            color: var(--gray-500);
            font-size: 0.82rem;
        }

        .progress {
            height: 10px;
            border-radius: 999px;
            background: #edf2f7;
            overflow: hidden;
        }

        .progress-bar {
            border-radius: 999px;
            background: linear-gradient(90deg, var(--primary), #5b8cff);
        }

        .card-panel {
            background: var(--white);
            border: 0;
            border-radius: 22px;
            box-shadow: var(--shadow);
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .panel-title {
            font-size: 1.15rem;
            font-weight: 700;
            margin: 0;
        }

        .table-card {
            padding: 22px 22px 10px;
        }

        .table {
            margin-bottom: 0;
            border-collapse: separate;
            border-spacing: 0;
            --bs-table-bg: transparent;
        }

        .table thead th {
            background: var(--gray-50);
            color: var(--gray-500);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            padding: 14px 16px;
            border-bottom: 0;
        }

        .table tbody td {
            padding: 16px;
            border-bottom: 1px solid #edf2f7;
            vertical-align: middle;
            color: var(--dark);
        }

        .table tbody tr:last-child td {
            border-bottom: 0;
        }

        .table-hover tbody tr:hover {
            background: rgba(29, 78, 216, 0.02);
        }

        .project-code {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 56px;
            height: 32px;
            border-radius: 10px;
            background: var(--primary-soft);
            color: var(--primary);
            font-size: 0.8rem;
            font-weight: 700;
        }

        .project-name {
            font-weight: 600;
            margin: 0;
        }

        .project-subtitle {
            margin: 4px 0 0;
            color: var(--gray-500);
            font-size: 0.79rem;
        }

        .currency {
            font-weight: 700;
            color: var(--dark);
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 12px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 600;
            background: var(--success-soft);
            color: var(--success);
        }

        @media (max-width: 991.98px) {
            .app-shell {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
            }

            .main-content {
                padding: 22px 18px 32px;
            }

            .topbar {
                flex-direction: column;
                align-items: flex-start;
                gap: 16px;
            }
        }
    </style>
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar d-flex flex-column">
            <div>
                <div class="brand-box">
                    <div class="brand-icon"><i class="bi bi-bank2"></i></div>
                    <div>
                        <p class="brand-name">MVC Budget</p>
                    </div>
                </div>

                <div class="sidebar-section">Navigation</div>
                <nav class="nav-menu">
                    <a class="nav-link active" href="/mvc-budget/index.php?page=dashboard"><i class="bi bi-grid"></i> ภาพรวม</a>
                    <a class="nav-link" href="/mvc-budget/index.php?page=manage_budget"><i class="bi bi-folder2-open"></i> จัดการงบประมาณ</a>
                </nav>
            </div>

            <div class="sidebar-footer">
                <div class="mini-card">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <div class="rounded-circle bg-white text-dark d-flex align-items-center justify-content-center" style="width:36px;height:36px;font-weight:700;font-size:0.9rem;">
                            <?php echo strtoupper(substr($_SESSION['full_name'] ?? 'P', 0, 1)); ?>
                        </div>
                        <div>
                            <small class="text-white fw-semibold" style="display:block;line-height:1.2;"><?php echo htmlspecialchars(substr($_SESSION['full_name'] ?? 'ผู้ใช้', 0, 20)); ?></small>
                            <small class="text-white-50" style="font-size:0.7rem;"><?php echo htmlspecialchars($_SESSION['department'] ?? 'ฝ่ายแผนงาน'); ?></small>
                        </div>
                    </div>
                    <a href="/mvc-budget/index.php?action=logout" class="btn btn-sm btn-light w-100 mt-2" style="font-size:0.85rem;"><i class="bi bi-box-arrow-right"></i> ออกจากระบบ</a>
                </div>
            </div>
        </aside>

        <main class="main-content">
            <div class="topbar">
                <div>
                    <h1>ภาพรวมงบประมาณ</h1>
                    <div class="page-subtitle">สรุปข้อมูลงบประมาณและโครงการที่มีความเคลื่อนไหวล่าสุด</div>
                </div>
                <div class="year-badge">ปีงบประมาณ 2569</div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-xl-4 col-md-6">
                    <div class="metric-card total">
                        <div class="card-body">
                            <div class="metric-head">
                                <div>
                                    <p class="metric-label">งบประมาณรวม</p>
                                </div>
                                <div class="metric-icon"><i class="bi bi-wallet2"></i></div>
                            </div>
                            <div class="metric-value">฿ <?php echo number_format($totalBudget, 2); ?></div>
                            <div class="progress-panel">
                                <div class="progress flex-grow-1">
                                    <div class="progress-bar" style="width: 100%"></div>
                                </div>
                                <span>100%</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4 col-md-6">
                    <div class="metric-card allocated">
                        <div class="card-body">
                            <div class="metric-head">
                                <div>
                                    <p class="metric-label">งบประมาณที่จัดสรร</p>
                                </div>
                                <div class="metric-icon"><i class="bi bi-coin"></i></div>
                            </div>
                            <div class="metric-value">฿ <?php echo number_format($allocatedBudget, 2); ?></div>
                            <div class="progress-panel">
                                <div class="progress flex-grow-1">
                                    <div class="progress-bar" style="width: <?php echo min(100, max(0, $utilizationRate)); ?>%"></div>
                                </div>
                                <span><?php echo number_format($utilizationRate, 1); ?>%</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4 col-md-12">
                    <div class="metric-card remaining">
                        <div class="card-body">
                            <div class="metric-head">
                                <div>
                                    <p class="metric-label">งบประมาณคงเหลือ</p>
                                </div>
                                <div class="metric-icon"><i class="bi bi-piggy-bank"></i></div>
                            </div>
                            <div class="metric-value">฿ <?php echo number_format($remainingBudget, 2); ?></div>
                            <div class="progress-panel">
                                <div class="progress flex-grow-1">
                                    <div class="progress-bar bg-success" style="width: <?php echo max(0, 100 - min(100, $utilizationRate)); ?>%"></div>
                                </div>
                                <span><?php echo number_format(max(0, 100 - min(100, $utilizationRate)), 1); ?>%</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card-panel table-card">
                <div class="panel-header">
                    <h2 class="panel-title">โครงการที่กำลังดำเนินการ</h2>
                    <span class="badge bg-light text-primary rounded-pill px-3 py-2">Top 5</span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover table-borderless align-middle">
                        <thead>
                            <tr>
                                <th>รหัส</th>
                                <th>ชื่องาน</th>
                                <th>หมวดหมู่</th>
                                <th>งบประมาณ</th>
                                <th>สถานะ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($recentProjects)): ?>
                                <?php foreach ($recentProjects as $project): ?>
                                    <?php
                                        $allocated = (float) ($project['allocated_budget'] ?? 0);
                                        $statusClass = $allocated >= 0 ? 'status-pill' : 'status-pill';
                                    ?>
                                    <tr>
                                        <td>
                                            <span class="project-code"><?php echo htmlspecialchars($project['project_code'] ?? 'N/A'); ?></span>
                                        </td>
                                        <td>
                                            <p class="project-name"><?php echo htmlspecialchars($project['name'] ?? 'ไม่ระบุชื่อโครงการ'); ?></p>
                                            <p class="project-subtitle">ID: <?php echo (int) ($project['id'] ?? 0); ?></p>
                                        </td>
                                        <td><?php echo htmlspecialchars($project['category_name'] ?? 'ไม่ระบุ'); ?></td>
                                        <td class="currency">฿ <?php echo number_format($allocated, 2); ?></td>
                                        <td><span class="status-pill"><i class="bi bi-check-circle-fill"></i> ดำเนินการ</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">ไม่มีข้อมูลโครงการในฐานข้อมูล</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
