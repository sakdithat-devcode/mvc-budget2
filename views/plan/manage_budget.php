<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../views/auth/login.php');
    exit;
}

$pdo = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'add_category':
            $name = trim($_POST['name'] ?? '');
            $totalBudget = (float) str_replace(',', '', $_POST['total_budget'] ?? '0');
            if ($name !== '') {
                $stmt = $pdo->prepare('INSERT INTO categories (year_id, name, total_budget) VALUES (:year_id, :name, :total_budget)');
                $stmt->execute([
                    'year_id' => 1,
                    'name' => $name,
                    'total_budget' => $totalBudget,
                ]);
            }
            header('Location: ../../index.php?page=manage_budget&success=category_added');
            exit;

        case 'delete_category':
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare('DELETE FROM categories WHERE id = :id');
                $stmt->execute(['id' => $id]);
            }
            header('Location: ../../index.php?page=manage_budget&success=category_deleted');
            exit;

        case 'add_project':
            $categoryId = (int) ($_POST['category_id'] ?? 0);
            $projectCode = trim($_POST['project_code'] ?? '');
            $name = trim($_POST['name'] ?? '');
            $allocatedBudget = (float) str_replace(',', '', $_POST['allocated_budget'] ?? '0');
            if ($categoryId > 0 && $projectCode !== '' && $name !== '') {
                $stmt = $pdo->prepare('INSERT INTO projects (category_id, project_code, name, allocated_budget) VALUES (:category_id, :project_code, :name, :allocated_budget)');
                $stmt->execute([
                    'category_id' => $categoryId,
                    'project_code' => $projectCode,
                    'name' => $name,
                    'allocated_budget' => $allocatedBudget,
                ]);
            }
            header('Location: ../../index.php?page=manage_budget&success=project_added');
            exit;

        case 'delete_project':
            $id = (int) ($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare('DELETE FROM projects WHERE id = :id');
                $stmt->execute(['id' => $id]);
            }
            header('Location: ../../index.php?page=manage_budget&success=project_deleted');
            exit;
    }
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
$projects = $pdo->query('SELECT p.*, c.name AS category_name FROM projects p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.id DESC')->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'จัดการงบประมาณ';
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

        .card-panel {
            background: var(--white);
            border: 0;
            border-radius: 22px;
            box-shadow: var(--shadow);
            padding: 22px;
            margin-bottom: 24px;
        }

        .card-panel h3 {
            font-size: 1.15rem;
            font-weight: 700;
            margin: 0 0 18px 0;
            color: var(--dark);
        }

        .form-label {
            font-weight: 500;
            color: var(--dark);
            font-size: 0.95rem;
            margin-bottom: 8px;
        }

        .form-control,
        .form-select {
            border: 1px solid var(--gray-300);
            border-radius: 12px;
            padding: 10px 12px;
            font-family: 'Kanit', sans-serif;
            font-size: 0.95rem;
            height: 44px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.15rem var(--primary-soft);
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
            font-weight: 600;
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

        .money {
            font-weight: 700;
            color: var(--primary);
        }

        .btn-primary {
            background: var(--dark);
            border-color: var(--dark);
            font-weight: 600;
            border-radius: 12px;
            height: 44px;
            transition: all 0.2s ease;
        }

        .btn-primary:hover {
            background: var(--dark-2);
            border-color: var(--dark-2);
        }

        .btn-danger {
            background: var(--danger);
            border-color: var(--danger);
            font-weight: 600;
            border-radius: 10px;
            transition: all 0.2s ease;
            padding: 6px 12px;
            font-size: 0.85rem;
        }

        .btn-danger:hover {
            background: #b91c1c;
            border-color: #b91c1c;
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

        .alert-success {
            background: var(--success-soft);
            border: 1px solid var(--success);
            color: var(--success);
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 20px;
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
                    <a class="nav-link" href="/mvc-budget/index.php?page=dashboard"><i class="bi bi-grid"></i> ภาพรวม</a>
                    <a class="nav-link active" href="/mvc-budget/index.php?page=manage_budget"><i class="bi bi-folder2-open"></i> จัดการงบประมาณ</a>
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
                <h1>จัดการงบประมาณ</h1>
                <div class="page-subtitle">จัดการหมวดหมู่ค่าใช้จ่าย และโครงการสำหรับฝ่ายแผนงาน</div>
            </div>

            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <i class="bi bi-check-circle"></i> 
                    <?php 
                    $success_messages = [
                        'category_added' => 'เพิ่มหมวดหมู่เรียบร้อยแล้ว',
                        'category_deleted' => 'ลบหมวดหมู่เรียบร้อยแล้ว',
                        'project_added' => 'เพิ่มโครงการเรียบร้อยแล้ว',
                        'project_deleted' => 'ลบโครงการเรียบร้อยแล้ว',
                    ];
                    echo $success_messages[$_GET['success']] ?? 'บันทึกเรียบร้อยแล้ว';
                    ?>
                </div>
            <?php endif; ?>

            <div class="card-panel">
                <h3><i class="bi bi-tags"></i> หมวดหมู่ค่าใช้จ่าย</h3>
                <form method="POST" action="../../index.php?page=manage_budget">
                    <input type="hidden" name="action" value="add_category">
                    <div class="row g-3 align-items-end mb-4">
                        <div class="col-md-6">
                            <label class="form-label">ชื่อหมวดหมู่</label>
                            <input type="text" class="form-control" name="name" placeholder="เช่น บุคลากร" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">งบประมาณรวม (฿)</label>
                            <input type="text" class="form-control money-input" name="total_budget" placeholder="0.00" required>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-primary w-100" type="submit"><i class="bi bi-plus-lg"></i> เพิ่ม</button>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>ชื่อหมวดหมู่</th>
                                <th>งบประมาณรวม</th>
                                <th style="width:100px;">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($categories) > 0): ?>
                                <?php foreach ($categories as $category): ?>
                                    <tr>
                                        <td><?php echo (int)$category['id']; ?></td>
                                        <td><?php echo htmlspecialchars($category['name']); ?></td>
                                        <td class="money">฿ <?php echo number_format((float)$category['total_budget'], 2); ?></td>
                                        <td>
                                            <form method="POST" action="../../index.php?page=manage_budget" class="d-inline">
                                                <input type="hidden" name="action" value="delete_category">
                                                <input type="hidden" name="id" value="<?php echo (int)$category['id']; ?>">
                                                <button class="btn btn-sm btn-danger" type="submit" onclick="return confirm('ยืนยันลบหมวดหมู่นี้?')"><i class="bi bi-trash"></i> ลบ</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">ยังไม่มีหมวดหมู่</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-panel">
                <h3><i class="bi bi-folder-check"></i> โครงการ</h3>
                <form method="POST" action="../../index.php?page=manage_budget">
                    <input type="hidden" name="action" value="add_project">
                    <div class="row g-3 align-items-end mb-4">
                        <div class="col-md-3">
                            <label class="form-label">รหัสโครงการ</label>
                            <input type="text" class="form-control" name="project_code" placeholder="PRJ001" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">ชื่อโครงการ</label>
                            <input type="text" class="form-control" name="name" placeholder="ชื่อโครงการ" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">หมวดหมู่</label>
                            <select class="form-select" name="category_id" required>
                                <option value="">-- เลือกหมวดหมู่ --</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo (int)$category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">งบประมาณ (฿)</label>
                            <input type="text" class="form-control money-input" name="allocated_budget" placeholder="0.00" required>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-primary w-100" type="submit"><i class="bi bi-plus-lg"></i> เพิ่ม</button>
                        </div>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>รหัส</th>
                                <th>ชื่อโครงการ</th>
                                <th>หมวดหมู่</th>
                                <th>งบประมาณ</th>
                                <th style="width:100px;">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($projects) > 0): ?>
                                <?php foreach ($projects as $project): ?>
                                    <tr>
                                        <td><span class="badge bg-light text-dark"><?php echo htmlspecialchars($project['project_code']); ?></span></td>
                                        <td><?php echo htmlspecialchars($project['name']); ?></td>
                                        <td><?php echo htmlspecialchars($project['category_name'] ?? '-'); ?></td>
                                        <td class="money">฿ <?php echo number_format((float)$project['allocated_budget'], 2); ?></td>
                                        <td>
                                            <form method="POST" action="../../index.php?page=manage_budget" class="d-inline">
                                                <input type="hidden" name="action" value="delete_project">
                                                <input type="hidden" name="id" value="<?php echo (int)$project['id']; ?>">
                                                <button class="btn btn-sm btn-danger" type="submit" onclick="return confirm('ยืนยันลบโครงการนี้?')"><i class="bi bi-trash"></i> ลบ</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">ยังไม่มีโครงการ</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.querySelectorAll('.money-input').forEach(function (input) {
            input.addEventListener('input', function () {
                let value = this.value.replace(/[^\d.]/g, '');
                if (value.indexOf('.') !== -1) {
                    const parts = value.split('.');
                    value = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',') + '.' + parts.slice(1).join('');
                } else {
                    value = value.replace(/\B(?=(\d{3})+(?!\d))/g, ',');
                }
                this.value = value;
            });
        });
    </script>
</body>
</html>
