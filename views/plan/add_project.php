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
        <div class="p-4">
            <h2 class="mb-4">➕ เพิ่มโครงการใหม่</h2>
            
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card shadow">
                        <div class="card-body p-4">
                            <form action="../../actions/plan/add_project.php" method="POST">
                                <div class="mb-3">
                                    <label class="form-label">
                                        <strong>ชื่อโครงการ</strong>
                                    </label>
                                    <input type="text" name="name" class="form-control form-control-lg" 
                                           placeholder="ระบุชื่อโครงการ" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">
                                        <strong>หมวดหมู่</strong>
                                    </label>
                                    <select name="category_id" class="form-select form-select-lg" required>
                                        <option value="">-- เลือกหมวดหมู่ --</option>
                                        <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>">
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">
                                        <strong>งบประมาณตั้งไว้ (บาท)</strong>
                                    </label>
                                    <input type="number" name="amount" class="form-control form-control-lg" 
                                           step="0.01" placeholder="0.00" required>
                                    <small class="text-muted">จำนวนเงินที่คาดการณ์จะใช้ในโครงการนี้</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">
                                        <strong>คำอธิบาย</strong>
                                    </label>
                                    <textarea name="description" class="form-control" rows="3" 
                                              placeholder="ระบุรายละเอียดโครงการ..."></textarea>
                                </div>
                                
                                <div class="row">
                                    <div class="col-md-6">
                                        <button type="submit" class="btn btn-success btn-lg w-100">
                                            ✓ เพิ่มโครงการ
                                        </button>
                                    </div>
                                    <div class="col-md-6">
                                        <a href="index.php" class="btn btn-secondary btn-lg w-100">
                                            ← ยกเลิก
                                        </a>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                    
                    <div class="alert alert-info mt-4">
                        <h6>💡 ข้อมูลเพิ่มเติม</h6>
                        <ul class="mb-0">
                            <li>ระบุชื่อโครงการให้ชัดเจน</li>
                            <li>เลือกหมวดหมู่ที่เกี่ยวข้อง</li>
                            <li>ประมาณการงบประมาณให้สมเหตุสมผล</li>
                            <li>ระบุคำอธิบายเพื่อให้ชัดเจน</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
