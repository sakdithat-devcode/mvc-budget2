<?php
// ไฟล์: views/plan/manage_structure.php
// หน้าจัดการหมวดหมู่และโครงการ (รวมศูนย์ตามที่ผู้ใช้วาด Draft มา)
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('plan');

// ดึงหมวดหมู่
$sql_cat = "SELECT * FROM budget_categories ORDER BY id ASC";
$res_cat = $conn->query($sql_cat);
$categories = $res_cat ? $res_cat->fetch_all(MYSQLI_ASSOC) : [];

// ดึงโครงการ
$sql_proj = "SELECT p.*, fs.name as funding_source_name, et.name as expenditure_type_name 
             FROM projects p 
             LEFT JOIN funding_sources fs ON p.funding_source_id = fs.id 
             LEFT JOIN expenditure_types et ON p.expenditure_type_id = et.id 
             ORDER BY p.id DESC";
$res_proj = $conn->query($sql_proj);
$projects = $res_proj ? $res_proj->fetch_all(MYSQLI_ASSOC) : [];

// ดึง Funding Sources
$sql_fs = "SELECT * FROM funding_sources ORDER BY id ASC";
$res_fs = $conn->query($sql_fs);
$funding_sources = $res_fs ? $res_fs->fetch_all(MYSQLI_ASSOC) : [];

// ดึง Expenditure Types
$sql_et = "SELECT * FROM expenditure_types ORDER BY id ASC";
$res_et = $conn->query($sql_et);
$expenditure_types = $res_et ? $res_et->fetch_all(MYSQLI_ASSOC) : [];

// จัดกลุ่มโครงการตามหมวดหมู่
$cat_projects = [];
foreach ($projects as $p) {
    $cat_projects[$p['category_id']][] = $p;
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

$page_title = 'จัดการโครงการและหมวดหมู่';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการโครงการและหมวดหมู่ | งานแผน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css" rel="stylesheet">
    <style>
        .category-row {
            background-color: #f8f9fa;
        }
        .project-row td {
            vertical-align: middle;
        }
        .indent-project {
            padding-left: 2.5rem !important;
            position: relative;
        }
        .indent-project::before {
            content: "";
            position: absolute;
            left: 1rem;
            top: 50%;
            width: 1rem;
            height: 1px;
            background-color: #dee2e6;
        }
        .indent-project::after {
            content: "";
            position: absolute;
            left: 1rem;
            top: 0;
            width: 1px;
            height: 50%;
            background-color: #dee2e6;
        }
    </style>
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h4 class="mb-1 fw-bold text-dark">
                        <i class="bi bi-folder-plus icon-gradient-primary me-2"></i> จัดการโครงการและหมวดหมู่
                    </h4>
                    <p class="text-muted mb-0">รวมศูนย์การจัดการหมวดหมู่และโครงการไว้ในที่เดียว</p>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-primary px-3 py-2 rounded-3" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                        <i class="bi bi-folder-plus me-1"></i> เพิ่มหมวดหมู่
                    </button>
                    <button class="btn btn-primary px-3 py-2 rounded-3" data-bs-toggle="modal" data-bs-target="#addProjectModal">
                        <i class="bi bi-plus-lg me-1"></i> เพิ่มโครงการ
                    </button>
                </div>
            </div>

            <div class="card card-enterprise border-0 shadow-sm">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">หมวดหมู่ / ชื่อโครงการ</th>
                                    <th class="text-end">งบประมาณตั้งไว้ (฿)</th>
                                    <th class="text-end">ใช้จ่ายจริง (฿)</th>
                                    <th class="text-end">คงเหลือ (฿)</th>
                                    <th class="text-center" style="width: 180px;">การทำงาน</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $modals_html = '';
                                
                                if (empty($categories)): ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-muted">
                                        <i class="bi bi-folder-x display-4 mb-3 d-block text-black-50"></i>
                                        ยังไม่มีหมวดหมู่งบประมาณ กรุณาเพิ่มหมวดหมู่ก่อน
                                    </td>
                                </tr>
                                <?php endif; ?>
                                
                                <?php foreach ($categories as $cat): ?>
                                <!-- Category Row -->
                                <tr class="category-row">
                                    <td colspan="4" class="ps-4 fw-bold text-dark border-bottom">
                                        <i class="bi bi-folder2-open text-primary me-2"></i>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                        <span class="badge bg-secondary ms-2 rounded-pill" style="font-size: 0.7rem;">
                                            <?php echo isset($cat_projects[$cat['id']]) ? count($cat_projects[$cat['id']]) : 0; ?> โครงการ
                                        </span>
                                    </td>
                                    <td class="text-center border-bottom">
                                        <a href="../../actions/plan/delete_category.php?id=<?php echo $cat['id']; ?>" 
                                           class="btn btn-sm btn-link text-danger p-0" 
                                           onclick="return confirm('ยืนยันการลบหมวดหมู่? (ลบได้เฉพาะหมวดหมู่ที่ไม่มีโครงการ)');"
                                           title="ลบหมวดหมู่">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </td>
                                </tr>
                                
                                    <?php 
                                    if (isset($cat_projects[$cat['id']]) && count($cat_projects[$cat['id']]) > 0):
                                        foreach ($cat_projects[$cat['id']] as $p):
                                            $p_rem = $p['estimated_amount'] - $p['actual_amount'];
                                            
                                            // สร้าง Modal ขอจัดซื้อ
                                            if ($p['status'] === 'active' && $p_rem > 0) {
                                                $modals_html .= '
                                                <div class="modal fade" id="reqPurchase'.$p['id'].'" tabindex="-1">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;">
                                                            <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                                                                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-cart-plus text-primary me-2"></i> ขอจัดซื้อ/จองงบ</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <form action="../../actions/plan/create_transaction.php" method="POST">
                                                                <input type="hidden" name="project_id" value="'.$p['id'].'">
                                                                <div class="modal-body p-4">
                                                                    <p class="mb-3">โครงการ: <strong>'.htmlspecialchars($p['name']).'</strong><br>
                                                                    คงเหลือ: <strong class="text-success">'.number_format($p_rem, 2).' บาท</strong></p>
                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-bold">ยอดเงิน (บาท)</label>
                                                                        <input type="number" name="amount" class="form-control" max="'.$p_rem.'" step="0.01" min="0.01" required>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-bold">หมายเหตุ</label>
                                                                        <input type="text" name="remark" class="form-control" required>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer border-0 p-4 pt-0">
                                                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                                                                    <button type="submit" class="btn btn-primary">ส่งเรื่องให้พัสดุ</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>';
                                            }

                                            // สร้าง Modal แก้ไขโครงการ
                                            $cat_options = '';
                                            foreach ($categories as $c) {
                                                $selected = ($c['id'] == $p['category_id']) ? 'selected' : '';
                                                $cat_options .= '<option value="'.$c['id'].'" '.$selected.'>'.htmlspecialchars($c['name']).'</option>';
                                            }
                                            
                                            $fs_options = '<option value="">-- เลือกแหล่งเงิน --</option>';
                                            foreach ($funding_sources as $fs) {
                                                $selected = ($fs['id'] == $p['funding_source_id']) ? 'selected' : '';
                                                $fs_options .= '<option value="'.$fs['id'].'" '.$selected.'>'.htmlspecialchars($fs['name']).'</option>';
                                            }
                                            
                                            $et_options = '<option value="">-- เลือกหมวดรายจ่าย --</option>';
                                            foreach ($expenditure_types as $et) {
                                                $selected = ($et['id'] == $p['expenditure_type_id']) ? 'selected' : '';
                                                $et_options .= '<option value="'.$et['id'].'" '.$selected.'>'.htmlspecialchars($et['name']).'</option>';
                                            }
                                            
                                            $showOtherFS = ($p['funding_source_name'] === 'อื่นๆ') ? 'block' : 'none';

                                            $modals_html .= '
                                            <div class="modal fade" id="editProjectModal'.$p['id'].'" tabindex="-1">
                                                <div class="modal-dialog modal-dialog-centered">
                                                    <div class="modal-content border-0 shadow-lg" style="border-radius:16px;">
                                                        <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                                                            <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square text-primary me-2"></i> แก้ไขโครงการ</h5>
                                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                        </div>
                                                        <form action="../../actions/plan/edit_project.php" method="POST">
                                                            <input type="hidden" name="project_id" value="'.$p['id'].'">
                                                            <div class="modal-body p-4">
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-bold">หมวดหมู่งบประมาณ</label>
                                                                    <select name="category_id" class="form-select" required>
                                                                        '.$cat_options.'
                                                                    </select>
                                                                </div>
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-bold">ชื่อโครงการ</label>
                                                                    <input type="text" name="name" class="form-control" value="'.htmlspecialchars($p['name']).'" required>
                                                                </div>
                                                                
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-bold">แหล่งเงิน (Funding Source)</label>
                                                                    <select name="funding_source_id" class="form-select" id="editFundingSourceSelect'.$p['id'].'" onchange="toggleEditOtherFundingSource('.$p['id'].')" required>
                                                                        '.$fs_options.'
                                                                    </select>
                                                                </div>
                                                                <div class="mb-3" id="editOtherFundingSourceDiv'.$p['id'].'" style="display: '.$showOtherFS.';">
                                                                    <label class="form-label fw-bold">ระบุแหล่งเงินอื่น</label>
                                                                    <input type="text" name="other_funding_source" id="editOtherFundingSourceInput'.$p['id'].'" class="form-control" value="'.htmlspecialchars($p['other_funding_source'] ?? '').'">
                                                                </div>

                                                                <div class="mb-3">
                                                                    <label class="form-label fw-bold">หมวดรายจ่าย</label>
                                                                    <select name="expenditure_type_id" class="form-select" required>
                                                                        '.$et_options.'
                                                                    </select>
                                                                </div>
                                                                
                                                                <div class="mb-3">
                                                                    <label class="form-label fw-bold">งบประมาณตั้งไว้ (บาท)</label>
                                                                    <input type="number" name="amount" class="form-control" value="'.$p['estimated_amount'].'" step="0.01" required>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer border-0 p-4 pt-0">
                                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                                                                <button type="submit" class="btn btn-primary">บันทึกการแก้ไข</button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>';
                                    ?>
                                    <!-- Project Row -->
                                    <tr class="project-row">
                                        <td class="indent-project text-dark">
                                            <?php echo htmlspecialchars($p['name']); ?>
                                            <?php if ($p['status'] !== 'active'): ?>
                                                <span class="badge bg-secondary ms-1">ปิด/ระงับ</span>
                                            <?php endif; ?>
                                            <div class="small text-muted mt-1">
                                                <?php 
                                                $fs_text = $p['funding_source_name'] ?? '-';
                                                if ($fs_text === 'อื่นๆ' && !empty($p['other_funding_source'])) {
                                                    $fs_text .= ' (' . $p['other_funding_source'] . ')';
                                                }
                                                echo '<span class="badge bg-light text-dark border me-1" title="แหล่งเงิน"><i class="bi bi-wallet2"></i> ' . htmlspecialchars($fs_text) . '</span>';
                                                
                                                if (!empty($p['expenditure_type_name'])) {
                                                    echo '<span class="badge bg-light text-dark border me-1" title="หมวดรายจ่าย"><i class="bi bi-tags"></i> ' . htmlspecialchars($p['expenditure_type_name']) . '</span>';
                                                }
                                                ?>
                                            </div>
                                        </td>
                                        <td class="text-end fw-semibold">
                                            <?php echo number_format($p['estimated_amount'], 2); ?>
                                        </td>
                                        <td class="text-end fw-semibold text-danger">
                                            <?php echo number_format($p['actual_amount'], 2); ?>
                                        </td>
                                        <td class="text-end fw-bold text-success">
                                            <?php echo number_format($p_rem, 2); ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex justify-content-center gap-1">
                                                <?php if ($p['status'] === 'active' && $p_rem > 0): ?>
                                                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#reqPurchase<?php echo $p['id']; ?>" title="ขอจัดซื้อ">
                                                    <i class="bi bi-cart-plus"></i>
                                                </button>
                                                <?php else: ?>
                                                <button class="btn btn-sm btn-light text-muted" disabled title="งบหมด หรือ ปิดโครงการแล้ว">
                                                    <i class="bi bi-cart-x"></i>
                                                </button>
                                                <?php endif; ?>
                                                <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editProjectModal<?php echo $p['id']; ?>" title="แก้ไขโครงการ">
                                                    <i class="bi bi-pencil"></i>
                                                </button>
                                                <a href="../../actions/plan/delete_project.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('ยืนยันการลบโครงการนี้?');" title="ลบโครงการ">
                                                    <i class="bi bi-trash"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; 
                                    else: ?>
                                    <!-- No Project -->
                                    <tr>
                                        <td colspan="5" class="indent-project text-muted fst-italic small py-2">
                                            - ไม่มีโครงการในหมวดหมู่นี้ -
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                    
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
        </div>
    </div>
    
    <!-- Modal: Add Category -->
    <div class="modal fade" id="addCategoryModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-folder-plus text-primary me-2"></i> เพิ่มหมวดหมู่ใหม่</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/plan/add_category.php" method="POST">
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label-enterprise">ชื่อหมวดหมู่</label>
                            <input type="text" name="name" class="form-control form-control-enterprise" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary">บันทึกหมวดหมู่</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Add Project -->
    <div class="modal fade" id="addProjectModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
                <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-plus-lg text-primary me-2"></i> สร้างโครงการใหม่</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/plan/add_project.php" method="POST">
                    <!-- จำเป็นต้องส่งมาจากหน้า manage_structure.php เพื่อให้ redirect กลับมาถูก (จะไปแก้ add_project.php ให้รองรับ HTTP_REFERER ทีหลัง หรือปล่อยให้กลับมาหน้าหลักตามค่าปริยาย) -->
                    <input type="hidden" name="source" value="manage_structure">
                    
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label class="form-label-enterprise">หมวดหมู่งบประมาณ</label>
                            <select name="category_id" class="form-select form-control-enterprise" required>
                                <option value="">-- เลือกหมวดหมู่ --</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label-enterprise">ชื่อโครงการ</label>
                            <input type="text" name="name" class="form-control form-control-enterprise" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label-enterprise">แหล่งเงิน (Funding Source)</label>
                            <select name="funding_source_id" class="form-select form-control-enterprise" id="fundingSourceSelect" onchange="toggleOtherFundingSource()" required>
                                <option value="">-- เลือกแหล่งเงิน --</option>
                                <?php foreach ($funding_sources as $fs): ?>
                                <option value="<?php echo $fs['id']; ?>"><?php echo htmlspecialchars($fs['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3" id="otherFundingSourceDiv" style="display: none;">
                            <label class="form-label-enterprise">ระบุแหล่งเงินอื่น</label>
                            <input type="text" name="other_funding_source" id="otherFundingSourceInput" class="form-control form-control-enterprise">
                        </div>

                        <div class="mb-3">
                            <label class="form-label-enterprise">หมวดรายจ่าย</label>
                            <select name="expenditure_type_id" class="form-select form-control-enterprise" required>
                                <option value="">-- เลือกหมวดรายจ่าย --</option>
                                <?php foreach ($expenditure_types as $et): ?>
                                <option value="<?php echo $et['id']; ?>"><?php echo htmlspecialchars($et['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label-enterprise">งบประมาณตั้งไว้ (บาท)</label>
                            <input type="number" name="amount" class="form-control form-control-enterprise" step="0.01" required>
                        </div>
                    </div>
                    <div class="modal-footer border-0 p-4 pt-0">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary">บันทึกโครงการ</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modals for Request Purchase -->
    <?php echo $modals_html; ?>
    
    <script>
        function toggleOtherFundingSource() {
            var select = document.getElementById('fundingSourceSelect');
            var otherDiv = document.getElementById('otherFundingSourceDiv');
            var otherInput = document.getElementById('otherFundingSourceInput');
            var selectedText = select.options[select.selectedIndex].text;
            if (selectedText === 'อื่นๆ') {
                otherDiv.style.display = 'block';
                otherInput.setAttribute('required', 'required');
            } else {
                otherDiv.style.display = 'none';
                otherInput.removeAttribute('required');
                otherInput.value = '';
            }
        }
        
        function toggleEditOtherFundingSource(projectId) {
            var select = document.getElementById('editFundingSourceSelect' + projectId);
            var otherDiv = document.getElementById('editOtherFundingSourceDiv' + projectId);
            var otherInput = document.getElementById('editOtherFundingSourceInput' + projectId);
            if(select.selectedIndex === -1) return;
            var selectedText = select.options[select.selectedIndex].text;
            if (selectedText === 'อื่นๆ') {
                otherDiv.style.display = 'block';
                otherInput.setAttribute('required', 'required');
            } else {
                otherDiv.style.display = 'none';
                otherInput.removeAttribute('required');
                otherInput.value = '';
            }
        }
    </script>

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
