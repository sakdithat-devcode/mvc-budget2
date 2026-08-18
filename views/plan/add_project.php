<?php
// ไฟล์: views/plan/add_project.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('plan');

$categories = [];
$sql = "SELECT id, name FROM budget_categories ORDER BY name ASC";
$result = $conn->query($sql);
$categories = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เพิ่มโครงการใหม่ | งานแผน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0 fw-bold" style="color: var(--brand-dark);"><i class="bi bi-folder-plus text-primary me-2"></i> เพิ่มโครงการใหม่</h4>
            </div>
            
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card card-modern border-0">
                        <div class="card-body p-4 p-md-5">
                            <form action="../../actions/plan/add_project.php" method="POST">
                                <div class="mb-4">
                                    <label class="form-label text-muted fw-semibold">ชื่อโครงการ</label>
                                    <input type="text" name="name" class="form-control form-control-lg bg-light border-0" 
                                           placeholder="ระบุชื่อโครงการ" required>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label text-muted fw-semibold">หมวดหมู่</label>
                                    <select name="category_id" class="form-select form-select-lg bg-light border-0" required>
                                        <option value="">-- เลือกหมวดหมู่ --</option>
                                        <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>">
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label text-muted fw-semibold">งบประมาณตั้งไว้ (บาท)</label>
                                    <input type="number" name="amount" class="form-control form-control-lg bg-light border-0" 
                                           step="0.01" placeholder="0.00" required>
                                    <small class="text-muted mt-2 d-block">จำนวนเงินที่คาดการณ์จะใช้ในโครงการนี้</small>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="form-label text-muted fw-semibold">คำอธิบาย</label>
                                    <textarea name="description" class="form-control bg-light border-0" rows="3" 
                                              placeholder="ระบุรายละเอียดโครงการ..."></textarea>
                                </div>
                                
                                <div class="row g-3 mt-2">
                                    <div class="col-md-6">
                                        <button type="submit" class="btn btn-primary btn-lg w-100 rounded-3">
                                            <i class="bi bi-check2 me-2"></i> เพิ่มโครงการ
                                        </button>
                                    </div>
                                    <div class="col-md-6">
                                        <a href="index_plan.php" class="btn btn-light btn-lg w-100 rounded-3 text-muted">
                                            <i class="bi bi-arrow-left me-2"></i> ยกเลิก
                                        </a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <div class="card border-0 bg-info-subtle text-info-emphasis rounded-4 mt-4">
                        <div class="card-body p-4">
                            <h6 class="fw-bold mb-3"><i class="bi bi-lightbulb-fill text-warning me-2"></i> ข้อมูลเพิ่มเติม</h6>
                            <ul class="mb-0 text-muted ps-3" style="font-size: 0.9rem;">
                                <li class="mb-1">ระบุชื่อโครงการให้ชัดเจน</li>
                                <li class="mb-1">เลือกหมวดหมู่ที่เกี่ยวข้อง</li>
                                <li class="mb-1">ประมาณการงบประมาณให้สมเหตุสมผล</li>
                                <li>ระบุคำอธิบายเพื่อให้ชัดเจน</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
