<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../views/auth/login.php');
    exit;
}

require_once __DIR__ . '/../../config/db.php';
$pdo = getDbConnection();

// Get all categories with quarterly budgets
$categoriesStmt = $pdo->query('
    SELECT c.*, 
        COALESCE(SUM(CASE WHEN qb.quarter = "Q1" THEN qb.estimated_budget ELSE 0 END), 0) as q1_estimated,
        COALESCE(SUM(CASE WHEN qb.quarter = "Q1" THEN qb.spent_budget ELSE 0 END), 0) as q1_spent,
        COALESCE(SUM(CASE WHEN qb.quarter = "Q2" THEN qb.estimated_budget ELSE 0 END), 0) as q2_estimated,
        COALESCE(SUM(CASE WHEN qb.quarter = "Q2" THEN qb.spent_budget ELSE 0 END), 0) as q2_spent,
        COALESCE(SUM(CASE WHEN qb.quarter = "Q3" THEN qb.estimated_budget ELSE 0 END), 0) as q3_estimated,
        COALESCE(SUM(CASE WHEN qb.quarter = "Q3" THEN qb.spent_budget ELSE 0 END), 0) as q3_spent,
        COALESCE(SUM(CASE WHEN qb.quarter = "Q4" THEN qb.estimated_budget ELSE 0 END), 0) as q4_estimated,
        COALESCE(SUM(CASE WHEN qb.quarter = "Q4" THEN qb.spent_budget ELSE 0 END), 0) as q4_spent
    FROM categories c
    LEFT JOIN quarter_budgets qb ON c.id = qb.category_id
    GROUP BY c.id
    ORDER BY c.id DESC
');
$categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);

// Get all projects
$projectsStmt = $pdo->query('
    SELECT p.*, c.name as category_name
    FROM projects p
    LEFT JOIN categories c ON p.category_id = c.id
    ORDER BY p.id DESC
');
$projects = $projectsStmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'วางแผนงบประมาณ';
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
            --danger: #dc2626;
            --info: #0ea5e9;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Kanit', sans-serif;
            background: var(--gray-100);
            color: var(--dark);
            margin: 0;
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
            display: flex;
            flex-direction: column;
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            overflow-y: auto;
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

        .nav-menu {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-bottom: 20px;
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
            margin-left: 260px;
        }

        .page-header {
            margin-bottom: 32px;
        }

        .page-header h1 {
            font-size: 2rem;
            font-weight: 700;
            margin: 0 0 8px 0;
        }

        .page-subtitle {
            color: var(--gray-500);
            font-size: 0.98rem;
        }

        .section-title {
            font-size: 1.3rem;
            font-weight: 700;
            margin: 32px 0 18px 0;
            color: var(--dark);
            padding-bottom: 12px;
            border-bottom: 2px solid var(--primary);
        }

        .category-card {
            background: var(--white);
            border: 1px solid var(--gray-300);
            border-radius: 16px;
            padding: 20px;
            margin-bottom: 16px;
            box-shadow: var(--shadow);
            transition: all 0.2s ease;
        }

        .category-card:hover {
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.12);
            transform: translateY(-2px);
        }

        .category-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .category-name {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--dark);
            margin: 0;
        }

        .category-actions {
            display: flex;
            gap: 8px;
        }

        .btn-sm {
            padding: 6px 12px;
            font-size: 0.85rem;
            border-radius: 10px;
            transition: all 0.2s ease;
        }

        .btn-edit {
            background: var(--info);
            color: white;
            border: none;
        }

        .btn-delete {
            background: var(--danger);
            color: white;
            border: none;
        }

        .btn-edit:hover {
            background: #0284c7;
        }

        .btn-delete:hover {
            background: #b91c1c;
        }

        .quarter-row {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 16px;
        }

        .quarter-item {
            background: var(--gray-50);
            border: 1px solid var(--gray-300);
            border-radius: 12px;
            padding: 12px;
            text-align: center;
        }

        .quarter-label {
            font-size: 0.75rem;
            color: var(--gray-500);
            text-transform: uppercase;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .quarter-budget {
            font-size: 0.9rem;
            color: var(--dark);
            font-weight: 600;
            margin-bottom: 4px;
        }

        .quarter-spent {
            font-size: 0.85rem;
            color: var(--warning);
            font-weight: 500;
        }

        .budget-bar {
            width: 100%;
            height: 6px;
            background: #eee;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 8px;
        }

        .budget-progress {
            height: 100%;
            background: linear-gradient(90deg, var(--primary), var(--info));
            border-radius: 3px;
        }

        .btn-light {
            background: #ffffff;
            color: var(--dark);
            border: none;
            font-weight: 500;
            border-radius: 12px;
        }

        .btn-light:hover {
            background: var(--gray-100);
            color: var(--dark);
        }

        .btn-primary {
            background: var(--dark);
            border-color: var(--dark);
            font-weight: 600;
            border-radius: 12px;
        }

        .btn-primary:hover {
            background: var(--dark-2);
            border-color: var(--dark-2);
        }

        .table-card {
            background: var(--white);
            border-radius: 16px;
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 24px;
        }

        .table {
            margin-bottom: 0;
            border-collapse: separate;
            border-spacing: 0;
        }

        .table thead th {
            background: var(--gray-50);
            color: var(--gray-500);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            padding: 14px 16px;
            border-bottom: 1px solid var(--gray-300);
            font-weight: 600;
        }

        .table tbody td {
            padding: 14px 16px;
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

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .status-planning {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-approved {
            background: #bfdbfe;
            color: #1e40af;
        }

        .status-executing {
            background: #fef3c7;
            color: #92400e;
        }

        .status-completed {
            background: #dcfce7;
            color: #166534;
        }

        @media (max-width: 991.98px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main-content {
                margin-left: 0;
            }

            .quarter-row {
                grid-template-columns: repeat(2, 1fr);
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

                <nav class="nav-menu">
                    <a class="nav-link" href="/mvc-budget/index.php?page=dashboard"><i class="bi bi-grid"></i> ภาพรวม</a>
                    <a class="nav-link" href="/mvc-budget/index.php?page=manage_budget"><i class="bi bi-folder2-open"></i> จัดการ</a>
                    <a class="nav-link active" href="/mvc-budget/index.php?page=budget_plan"><i class="bi bi-calendar-event"></i> วางแผน</a>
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
                    <a href="/mvc-budget/index.php?action=logout" class="btn btn-sm btn-light w-100 mt-2"><i class="bi bi-box-arrow-right"></i> ออกจากระบบ</a>
                </div>
            </div>
        </aside>

        <main class="main-content">
            <div class="page-header">
                <h1><i class="bi bi-calendar-event"></i> วางแผนงบประมาณ</h1>
                <p class="page-subtitle">ตั้งแผนและติดตามงบประมาณแยกตามงวด (Q1-Q4) สำหรับฝ่ายแผนงาน</p>
            </div>

            <h2 class="section-title"><i class="bi bi-tags"></i> หมวดหมู่ค่าใช้จ่าย</h2>

            <?php if (count($categories) > 0): ?>
                <div class="row">
                    <?php foreach ($categories as $cat): ?>
                        <div class="col-lg-6">
                            <div class="category-card">
                                <div class="category-header">
                                    <h4 class="category-name"><?php echo htmlspecialchars($cat['name']); ?></h4>
                                    <div class="category-actions">
                                        <button class="btn btn-sm btn-edit"><i class="bi bi-pencil"></i> แก้ไข</button>
                                        <button class="btn btn-sm btn-delete"><i class="bi bi-trash"></i> ลบ</button>
                                    </div>
                                </div>

                                <div class="quarter-row">
                                    <!-- Q1 -->
                                    <div class="quarter-item">
                                        <div class="quarter-label">Q1</div>
                                        <div class="quarter-budget">฿ <?php echo number_format($cat['q1_estimated'], 0); ?></div>
                                        <div class="quarter-spent">ใช้: ฿ <?php echo number_format($cat['q1_spent'], 0); ?></div>
                                        <div class="budget-bar">
                                            <div class="budget-progress" style="width: <?php echo ($cat['q1_estimated'] > 0) ? min(100, ($cat['q1_spent'] / $cat['q1_estimated']) * 100) : 0; ?>%"></div>
                                        </div>
                                    </div>

                                    <!-- Q2 -->
                                    <div class="quarter-item">
                                        <div class="quarter-label">Q2</div>
                                        <div class="quarter-budget">฿ <?php echo number_format($cat['q2_estimated'], 0); ?></div>
                                        <div class="quarter-spent">ใช้: ฿ <?php echo number_format($cat['q2_spent'], 0); ?></div>
                                        <div class="budget-bar">
                                            <div class="budget-progress" style="width: <?php echo ($cat['q2_estimated'] > 0) ? min(100, ($cat['q2_spent'] / $cat['q2_estimated']) * 100) : 0; ?>%"></div>
                                        </div>
                                    </div>

                                    <!-- Q3 -->
                                    <div class="quarter-item">
                                        <div class="quarter-label">Q3</div>
                                        <div class="quarter-budget">฿ <?php echo number_format($cat['q3_estimated'], 0); ?></div>
                                        <div class="quarter-spent">ใช้: ฿ <?php echo number_format($cat['q3_spent'], 0); ?></div>
                                        <div class="budget-bar">
                                            <div class="budget-progress" style="width: <?php echo ($cat['q3_estimated'] > 0) ? min(100, ($cat['q3_spent'] / $cat['q3_estimated']) * 100) : 0; ?>%"></div>
                                        </div>
                                    </div>

                                    <!-- Q4 -->
                                    <div class="quarter-item">
                                        <div class="quarter-label">Q4</div>
                                        <div class="quarter-budget">฿ <?php echo number_format($cat['q4_estimated'], 0); ?></div>
                                        <div class="quarter-spent">ใช้: ฿ <?php echo number_format($cat['q4_spent'], 0); ?></div>
                                        <div class="budget-bar">
                                            <div class="budget-progress" style="width: <?php echo ($cat['q4_estimated'] > 0) ? min(100, ($cat['q4_spent'] / $cat['q4_estimated']) * 100) : 0; ?>%"></div>
                                        </div>
                                    </div>
                                </div>

                                <div style="font-size: 0.9rem; margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--gray-300); display: flex; justify-content: space-between;">
                                    <span>รวมทั้งปี: <strong>฿ <?php echo number_format($cat['q1_estimated'] + $cat['q2_estimated'] + $cat['q3_estimated'] + $cat['q4_estimated'], 0); ?></strong></span>
                                    <span>ใช้ไปแล้ว: <strong style="color: var(--warning);">฿ <?php echo number_format($cat['q1_spent'] + $cat['q2_spent'] + $cat['q3_spent'] + $cat['q4_spent'], 0); ?></strong></span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> ยังไม่มีหมวดหมู่ ให้ไปเพิ่มในหน้าจัดการก่อน
                </div>
            <?php endif; ?>

            <h2 class="section-title"><i class="bi bi-folder-check"></i> โครงการ</h2>

            <?php if (count($projects) > 0): ?>
                <div class="table-card">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>รหัสโครงการ</th>
                                <th>ชื่อโครงการ</th>
                                <th>หมวดหมู่</th>
                                <th>งบประมาณ</th>
                                <th>สถานะ</th>
                                <th>จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($projects as $proj): ?>
                                <tr>
                                    <td><span class="badge bg-light text-dark"><?php echo htmlspecialchars($proj['project_code']); ?></span></td>
                                    <td><strong><?php echo htmlspecialchars($proj['name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($proj['category_name'] ?? '-'); ?></td>
                                    <td><strong style="color: var(--primary);">฿ <?php echo number_format($proj['allocated_budget'], 2); ?></strong></td>
                                    <td><span class="status-badge status-<?php echo $proj['status'] ?? 'planning'; ?>">
                                        <?php 
                                        $statuses = [
                                            'planning' => 'วางแผน',
                                            'approved' => 'อนุมัติแล้ว',
                                            'executing' => 'ดำเนินการ',
                                            'completed' => 'เสร็จสิ้น',
                                            'closed' => 'ปิด'
                                        ];
                                        echo $statuses[$proj['status'] ?? 'planning'];
                                        ?>
                                    </span></td>
                                    <td>
                                        <button class="btn btn-sm btn-edit"><i class="bi bi-pencil"></i></button>
                                        <button class="btn btn-sm btn-delete"><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">
                    <i class="bi bi-info-circle"></i> ยังไม่มีโครงการ ให้ไปเพิ่มในหน้าจัดการก่อน
                </div>
            <?php endif; ?>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
