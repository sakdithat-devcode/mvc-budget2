<?php
// ไฟล์: views/plan/add_project.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('plan');

$page_title = 'เพิ่มโครงการใหม่';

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
                <div>
                    <h4 class="mb-1 fw-bold text-dark">
                        <i class="bi bi-folder-plus icon-gradient-primary me-2"></i> สร้างโครงการใหม่
                    </h4>
                    <p class="text-muted mb-0">กำหนดงบประมาณตั้งต้นสำหรับโครงการ</p>
                </div>
            </div>
            
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card card-enterprise">
                        <div class="card-body p-5">
                            <form action="../../actions/plan/add_project.php" method="POST">
                                <div class="mb-4">
                                    <label class="form-label-enterprise">ชื่อโครงการ</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-fonts"></i></span>
                                        <input type="text" name="name" class="form-control form-control-enterprise border-start-0 ps-0" 
                                               placeholder="ระบุชื่อโครงการ..." required>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6 mb-4">
                                        <label class="form-label-enterprise">หมวดหมู่งบประมาณ</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-collection"></i></span>
                                            <select name="category_id" class="form-select form-control-enterprise border-start-0 ps-0" required>
                                                <option value="">-- เลือกหมวดหมู่ --</option>
                                                <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo $cat['id']; ?>">
                                                    <?php echo htmlspecialchars($cat['name']); ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-4">
                                        <label class="form-label-enterprise">งบประมาณตั้งไว้ (Estimated Budget)</label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light border-end-0 text-muted">฿</span>
                                            <input type="number" name="amount" class="form-control form-control-enterprise border-start-0 ps-0" 
                                                   step="0.01" placeholder="0.00" required>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mb-5">
                                    <label class="form-label-enterprise">คำอธิบายเพิ่มเติม</label>
                                    <textarea name="description" class="form-control form-control-enterprise" rows="3" 
                                              placeholder="ระบุรายละเอียดโครงการ เพื่อความชัดเจนในการอนุมัติงบ..."></textarea>
                                </div>
                                
                                <div class="d-flex justify-content-end gap-3 pt-3 border-top">
                                    <a href="index_plan.php" class="btn btn-light px-4 py-2" style="border-radius: 8px;">
                                        ยกเลิก
                                    </a>
                                    <button type="submit" class="btn btn-primary px-5 py-2" style="border-radius: 8px;">
                                        <i class="bi bi-save me-2"></i> บันทึกโครงการ
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
