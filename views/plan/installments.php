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
    <link href="../../assets/css/style.css?v=ui2" rel="stylesheet">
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
                <div>
                    <h1 class="mb-1 fw-bold text-dark page-title">
                        <i class="bi bi-table text-primary me-2"></i> แผนงบประมาณรายงวด (Installment Matrix)
                    </h1>
                    <p class="text-muted mb-0">รายงานแสดงการแจกแจงงบประมาณในแต่ละงวด (Read-only)</p>
                </div>
            </div>

            <div class="card card-modern shadow-sm border-0">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered mb-0 table-matrix" id="matrixTable">
                                <thead>
                                    <tr>
                                        <th style="min-width: 300px; text-align: left;">รายการ / โครงการ</th>
                                        <?php foreach ($periods as $period): ?>
                                        <th>
                                            <div class="text-center">
                                                <span><?php echo htmlspecialchars($period['name']); ?></span>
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
                                        <h2 class="text-muted h5">ยังไม่มีข้อมูลโครงการ</h2>
                                        <a href="manage_estimated.php" class="btn btn-primary mt-2">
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
                                                    <td class="text-end"></td>
                                                <?php endforeach; ?>
                                                <td class="text-end"></td>
                                            </tr>
                                            <?php foreach ($catData['projects'] as $projId => $projData): 
                                                $rowTotal = 0;
                                            ?>
                                            <tr class="project-row" data-category-id="<?php echo $catId; ?>">
                                                <td class="ps-4 text-muted">
                                                    <?php echo htmlspecialchars($projData['project_name']); ?>
                                                </td>
                                                <?php foreach ($periods as $period): 
                                                    $amt = $projData['installments'][$period['id']]['amount'] ?? 0;
                                                    $rowTotal += $amt;
                                                ?>
                                                <td class="text-end">
                                                    <span class="amount-val" data-period="<?php echo $period['id']; ?>"><?php echo number_format($amt, 2); ?></span>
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
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            calculateTotals();
        });

        function calculateTotals() {
            let grandTotalAll = 0;
            const categoryTotals = {};
            const periodTotals = {};

            document.querySelectorAll('.amount-val').forEach(span => {
                const tr = span.closest('tr.project-row');
                const catId = tr.dataset.categoryId;
                const periodId = span.dataset.period;
                const val = parseFloat(span.innerText.replace(/,/g, '')) || 0;

                if (!categoryTotals[catId]) categoryTotals[catId] = {};
                if (!categoryTotals[catId][periodId]) categoryTotals[catId][periodId] = 0;
                categoryTotals[catId][periodId] += val;

                if (!periodTotals[periodId]) periodTotals[periodId] = 0;
                periodTotals[periodId] += val;
                
                grandTotalAll += val;
            });

            // Remove category totals (no longer displayed as per user request)

            // Update grand totals
            Object.keys(periodTotals).forEach(periodId => {
                const cell = document.getElementById('col-total-' + periodId);
                if (cell) cell.innerText = periodTotals[periodId].toLocaleString('en-US', {minimumFractionDigits: 0, maximumFractionDigits: 2});
            });
            
            const grandCell = document.getElementById('grand-total');
            if (grandCell) grandCell.innerText = grandTotalAll.toLocaleString('en-US', {minimumFractionDigits: 0, maximumFractionDigits: 2});
        }

        // Toasts
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
        });

        <?php if (isset($_SESSION['success'])): ?>
            Toast.fire({ icon: 'success', title: <?php echo json_encode($_SESSION['success'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?> });
            <?php unset($_SESSION['success']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            Toast.fire({ icon: 'error', title: <?php echo json_encode($_SESSION['error'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?> });
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
    </script>
</body>
</html>
