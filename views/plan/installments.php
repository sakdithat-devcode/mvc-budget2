<?php
// ไฟล์: views/plan/installments.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
require_once __DIR__ . '/../../controllers/BudgetController.php';

Auth::requireRole('plan');

$budgetCtrl = new BudgetController($conn);
$periods = $budgetCtrl->getActivePeriods();
$matrix = $budgetCtrl->getInstallmentMatrix();

$page_title = 'จัดการงบตามงวด';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการงบตามงวด | งานแผน</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .table-matrix th { background-color: var(--brand-dark); color: white; white-space: nowrap; text-align: center; vertical-align: middle; }
        .table-matrix td { vertical-align: middle; }
        .category-row { background-color: #e2e8f0; font-weight: bold; border-top: 2px solid #cbd5e1; }
        .category-row td { padding-top: 12px; padding-bottom: 12px; }
        .amount-input { text-align: right; border: 1px solid #dee2e6; border-radius: 4px; padding: 4px 8px; width: 100%; min-width: 120px; transition: border-color 0.2s; }
        .amount-input:focus { border-color: var(--brand-primary); outline: none; box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25); }
        .total-cell { text-align: right; font-weight: bold; color: var(--brand-dark); background-color: #f8f9fa; }
        .grand-total-row { background-color: var(--brand-dark); color: white; font-weight: bold; border-top: 3px solid #1e293b; }
        .grand-total-row td { background-color: var(--brand-dark); color: white; padding-top: 14px; padding-bottom: 14px; }
    </style>
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h4 class="mb-0 fw-bold" style="color: var(--brand-dark);">
                    <i class="bi bi-table text-primary me-2"></i> จัดการงบตามงวด (Installment Matrix)
                </h4>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addPeriodModal">
                        <i class="bi bi-plus-circle me-1"></i> เพิ่มงวดใหม่
                    </button>
                    <button class="btn btn-primary shadow-sm" onclick="document.getElementById('matrixForm').submit();">
                        <i class="bi bi-save me-1"></i> บันทึกข้อมูล
                    </button>
                </div>
            </div>

            <div class="card card-modern shadow-sm border-0">
                <div class="card-body p-0">
                    <form id="matrixForm" action="../../actions/plan/save_installments.php" method="POST">
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0 table-matrix" id="matrixTable">
                                <thead>
                                    <tr>
                                        <th style="min-width: 300px; text-align: left;">รายการ / โครงการ</th>
                                        <?php foreach ($periods as $period): ?>
                                        <th>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <span><?php echo htmlspecialchars($period['name']); ?></span>
                                                <a href="../../actions/plan/delete_period.php?id=<?php echo $period['id']; ?>" class="text-white opacity-50 ms-2" title="ลบงวดนี้" onclick="return confirm('ยืนยันการลบงวดนี้? ข้อมูลเงินในงวดนี้จะหายไปทั้งหมด');">
                                                    <i class="bi bi-x-circle-fill"></i>
                                                </a>
                                            </div>
                                        </th>
                                        <?php endforeach; ?>
                                        <th style="min-width: 150px; text-align: right;">รวมทั้งสิ้น</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $grandTotalPeriods = array_fill_keys(array_column($periods, 'id'), 0);
                                    $grandTotalAll = 0;
                                    
                                    if (empty($matrix)): ?>
                                    <tr><td colspan="<?php echo count($periods) + 2; ?>" class="text-center py-5">
                                        <i class="bi bi-folder-x fs-1 text-muted d-block mb-3"></i>
                                        <h5 class="text-muted">ยังไม่มีข้อมูลโครงการ</h5>
                                        <a href="add_project.php" class="btn btn-primary mt-2">
                                            <i class="bi bi-plus-circle me-1"></i> เพิ่มโครงการใหม่
                                        </a>
                                    </td></tr>
                                    <?php else: 
                                        foreach ($matrix as $catId => $catData): ?>
                                            <tr class="category-row" data-category-id="<?php echo $catId; ?>">
                                                <td>
                                                    <i class="bi bi-folder2-open me-2 text-primary"></i> 
                                                    <?php echo htmlspecialchars($catData['category_name']); ?>
                                                </td>
                                                <?php foreach ($periods as $period): ?>
                                                    <td class="text-end category-total-<?php echo $period['id']; ?>">0.00</td>
                                                <?php endforeach; ?>
                                                <td class="text-end category-total-all">0.00</td>
                                            </tr>
                                            <?php foreach ($catData['projects'] as $projId => $projData): 
                                                $rowTotal = 0;
                                            ?>
                                            <tr class="project-row" data-category-id="<?php echo $catId; ?>">
                                                <td class="ps-4 text-muted">
                                                    <?php echo htmlspecialchars($projData['project_name']); ?>
                                                </td>
                                                <?php foreach ($periods as $period): 
                                                    $amt = $projData['installments'][$period['id']] ?? 0;
                                                    $rowTotal += $amt;
                                                ?>
                                                <td>
                                                    <input type="text" class="amount-input format-number" 
                                                           name="installments[<?php echo $projId; ?>][<?php echo $period['id']; ?>]" 
                                                           value="<?php echo number_format($amt, 2); ?>"
                                                           data-period="<?php echo $period['id']; ?>">
                                                </td>
                                                <?php endforeach; ?>
                                                <td class="total-cell row-total">
                                                    <?php echo number_format($rowTotal, 2); ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endforeach; 
                                    endif; ?>
                                </tbody>
                                <tfoot>
                                    <tr class="grand-total-row">
                                        <td class="text-end">รวมงบประมาณทั้งสิ้น</td>
                                        <?php foreach ($periods as $period): ?>
                                        <td class="text-end" id="col-total-<?php echo $period['id']; ?>">0.00</td>
                                        <?php endforeach; ?>
                                        <td class="text-end" id="grand-total">0.00</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Add Period -->
    <div class="modal fade" id="addPeriodModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">เพิ่มงวดใหม่</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form action="../../actions/plan/add_period.php" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">ชื่องวด (เช่น งวดที่ 5)</label>
                            <input type="text" name="name" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary">เพิ่มงวด</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        function formatNumber(num) {
            return num.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }
        
        function parseNumber(str) {
            let val = parseFloat(str.toString().replace(/,/g, ''));
            return isNaN(val) ? 0 : val;
        }

        document.querySelectorAll('.format-number').forEach(input => {
            input.addEventListener('input', function(e) {
                let val = this.value.replace(/[^0-9.]/g, '');
                let parts = val.split('.');
                if(parts.length > 2) {
                    parts.pop();
                    val = parts.join('.');
                }
                this.value = val;
                calculateTotals();
            });

            input.addEventListener('blur', function(e) {
                let val = parseNumber(this.value);
                this.value = formatNumber(val);
                calculateTotals();
            });
        });

        function calculateTotals() {
            let grandTotalAll = 0;
            let colTotals = {};
            let categoryTotals = {}; // category_id -> { period_id -> amount, all -> amount }
            
            // Initialize category totals
            document.querySelectorAll('.category-row').forEach(row => {
                const catId = row.getAttribute('data-category-id');
                categoryTotals[catId] = { all: 0 };
            });
            
            // Calculate Row Totals and collect column sums
            document.querySelectorAll('.project-row').forEach(row => {
                let rowTotal = 0;
                let catId = row.getAttribute('data-category-id');
                
                row.querySelectorAll('.amount-input').forEach(input => {
                    let val = parseNumber(input.value);
                    let periodId = input.getAttribute('data-period');
                    
                    rowTotal += val;
                    colTotals[periodId] = (colTotals[periodId] || 0) + val;
                    
                    if (!categoryTotals[catId][periodId]) categoryTotals[catId][periodId] = 0;
                    categoryTotals[catId][periodId] += val;
                });
                
                row.querySelector('.row-total').textContent = formatNumber(rowTotal);
                categoryTotals[catId].all += rowTotal;
                grandTotalAll += rowTotal;
            });
            
            // Update Category Row Totals
            document.querySelectorAll('.category-row').forEach(row => {
                let catId = row.getAttribute('data-category-id');
                let catData = categoryTotals[catId];
                
                for (let periodId in catData) {
                    if (periodId === 'all') continue;
                    let cell = row.querySelector('.category-total-' + periodId);
                    if (cell) cell.textContent = formatNumber(catData[periodId] || 0);
                }
                
                let allCell = row.querySelector('.category-total-all');
                if (allCell) allCell.textContent = formatNumber(catData.all);
            });
            
            // Update Column Totals
            for (let periodId in colTotals) {
                let cell = document.getElementById('col-total-' + periodId);
                if(cell) cell.textContent = formatNumber(colTotals[periodId]);
            }
            
            // Update Grand Total
            let gtCell = document.getElementById('grand-total');
            if(gtCell) gtCell.textContent = formatNumber(grandTotalAll);
        }

        // Autosave Functionality
        let autosaveTimeout;
        const ToastAlert = Swal.mixin({
            toast: true,
            position: 'bottom-end',
            showConfirmButton: false,
            timer: 2000,
            timerProgressBar: true,
        });

        function triggerAutosave() {
            clearTimeout(autosaveTimeout);
            autosaveTimeout = setTimeout(() => {
                // Collect form data manually to avoid full page reload
                const formData = new FormData(document.getElementById('matrixForm'));
                
                fetch('../../actions/plan/autosave_installments.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        ToastAlert.fire({ icon: 'success', title: 'บันทึกข้อมูลอัตโนมัติแล้ว' });
                    } else {
                        ToastAlert.fire({ icon: 'error', title: 'ไม่สามารถบันทึกข้อมูลอัตโนมัติได้' });
                    }
                })
                .catch(error => {
                    console.error('Autosave Error:', error);
                });
            }, 1000); // 1 second debounce
        }

        // Attach autosave trigger to input blur events
        document.querySelectorAll('.amount-input').forEach(input => {
            input.addEventListener('blur', triggerAutosave);
        });

        // Run once on load
        calculateTotals();

        // Toasts
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
        });

        <?php if (isset($_SESSION['success'])): ?>
            Toast.fire({ icon: 'success', title: '<?php echo $_SESSION['success']; ?>' });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            Toast.fire({ icon: 'error', title: '<?php echo $_SESSION['error']; ?>' });
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
    </script>
</body>
</html>
