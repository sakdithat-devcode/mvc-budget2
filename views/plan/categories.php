<?php
// ไฟล์: views/plan/categories.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('plan');

$sql = "SELECT * FROM budget_categories ORDER BY id DESC";
$result = $conn->query($sql);
$categories = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

$sql_proj = "SELECT * FROM projects";
$res_proj = $conn->query($sql_proj);
$projects = $res_proj ? $res_proj->fetch_all(MYSQLI_ASSOC) : [];

$cat_projects = [];
foreach ($projects as $p) {
    if ($p['category_id']) {
        $cat_projects[$p['category_id']][] = $p;
    }
}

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

$page_title = 'จัดการโครงสร้างงบ';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>หมวดหมู่งบตายตัว | งานแผน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="mb-1 fw-bold text-dark">
                        <i class="bi bi-grid-fill icon-gradient-primary me-2"></i> จัดการโครงสร้างงบ (หมวดหมู่)
                    </h4>
                    <p class="text-muted mb-0">กำหนดหมวดหมู่หลักเพื่อใช้ในการจัดกลุ่มโครงการและงบประมาณ</p>
                </div>
                <button class="btn btn-primary px-4 py-2" style="border-radius: 8px;" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                    <i class="bi bi-plus-lg me-2"></i> เพิ่มหมวดหมู่ใหม่
                </button>
            </div>
            
            <div class="row g-4">
                <?php foreach ($categories as $cat): ?>
                <div class="col-md-4">
                    <div class="card card-enterprise h-100 p-4">
                        <div class="d-flex justify-content-between align-items-start mb-3">
                            <div class="bg-primary bg-opacity-10 text-primary rounded d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                <i class="bi bi-folder2-open fs-5"></i>
                            </div>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light border-0 rounded-circle" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="width: 32px; height: 32px;">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="border-radius: 12px;">
                                    <li>
                                        <a class="dropdown-item text-danger py-2" href="../../actions/plan/delete_category.php?id=<?php echo $cat['id']; ?>" onclick="return confirm('ยืนยันการลบหมวดหมู่นี้หรือไม่?');">
                                            <i class="bi bi-trash me-2"></i> ลบหมวดหมู่
                                        </a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        
                        <h5 class="fw-bold text-dark mb-2">
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </h5>
                        
                        <?php if (!empty($cat['description'])): ?>
                        <p class="text-muted small mb-3">
                            <?php echo htmlspecialchars($cat['description']); ?>
                        </p>
                        <?php else: ?>
                        <p class="text-muted small mb-3 opacity-50">ไม่มีคำอธิบายเพิ่มเติม</p>
                        <?php endif; ?>

                        <!-- แสดงโครงการในหมวดหมู่นี้ -->
                        <div class="mb-3">
                            <h6 class="fw-bold text-muted" style="font-size: 0.85rem;">โครงการในหมวดหมู่นี้:</h6>
                            <?php if (isset($cat_projects[$cat['id']]) && count($cat_projects[$cat['id']]) > 0): ?>
                                <ul class="list-unstyled mb-0">
                                <?php 
                                    $proj_list = $cat_projects[$cat['id']];
                                    $show_limit = 3;
                                    $total_in_cat = count($proj_list);
                                    for ($i = 0; $i < min($show_limit, $total_in_cat); $i++): 
                                        $proj = $proj_list[$i];
                                ?>
                                    <li class="small mb-1 text-truncate" title="<?php echo htmlspecialchars($proj['name']); ?>">
                                        <i class="bi bi-record-circle-fill me-1 <?php echo $proj['status'] === 'active' ? 'text-success' : 'text-secondary'; ?>" style="font-size: 0.5rem;"></i> 
                                        <?php echo htmlspecialchars($proj['name']); ?>
                                    </li>
                                <?php endfor; ?>
                                <?php if ($total_in_cat > $show_limit): ?>
                                    <li class="small text-muted fst-italic">และอีก <?php echo $total_in_cat - $show_limit; ?> โครงการ...</li>
                                <?php endif; ?>
                                </ul>
                            <?php else: ?>
                                <span class="small text-muted fst-italic">- ไม่มีโครงการ -</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mt-auto pt-3 border-top border-light d-flex justify-content-between align-items-center">
                            <span class="badge bg-light text-secondary border px-2 py-1">
                                <i class="bi bi-hash"></i> CAT-<?php echo str_pad($cat['id'], 3, '0', STR_PAD_LEFT); ?>
                            </span>
                            <span class="small text-muted">
                                <i class="bi bi-journals me-1"></i> <?php echo isset($cat_projects[$cat['id']]) ? count($cat_projects[$cat['id']]) : 0; ?>
                            </span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                
                <?php if (empty($categories)): ?>
                <div class="col-12 text-center text-muted py-5">
                    <div class="bg-white p-5 rounded-4 shadow-sm border border-light d-inline-block">
                        <i class="bi bi-folder-x display-4 d-block mb-3 text-secondary opacity-50"></i>
                        <h6 class="fw-bold text-dark mb-1">ยังไม่มีหมวดหมู่งบประมาณ</h6>
                        <p class="small mb-4">ระบบต้องการหมวดหมู่หลักเพื่อจัดกลุ่มโครงการ</p>
                        <button class="btn btn-primary px-4" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                            สร้างหมวดหมู่แรก
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Enterprise Modal -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark">
                        <i class="bi bi-folder-plus text-primary me-2"></i> เพิ่มหมวดหมู่ใหม่
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/plan/add_category.php" method="POST">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label-enterprise">ชื่อหมวดหมู่</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted border-end-0"><i class="bi bi-tags"></i></span>
                                <input type="text" name="name" class="form-control form-control-enterprise border-start-0 ps-0" placeholder="เช่น หมวดค่าตอบแทน, หมวดค่าใช้สอย..." required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0 bg-white rounded-bottom-4">
                        <button type="button" class="btn btn-light px-4" style="border-radius: 8px;" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary px-4" style="border-radius: 8px;">บันทึกหมวดหมู่</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.all.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($message): ?>
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
            });
            Toast.fire({
                icon: '<?php echo $messageType; ?>',
                title: '<?php echo addslashes($message); ?>'
            });
            <?php endif; ?>
        });
    </script>
</body>
</html>
