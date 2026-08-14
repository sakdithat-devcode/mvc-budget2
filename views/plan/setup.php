<?php
$pageTitle = 'Setup';
require __DIR__ . '/../../layouts/header.php';
?>

<?php require __DIR__ . '/../../layouts/navbar.php'; ?>

<div class="container-fluid px-0">
    <div class="row g-0">
        <div class="col-lg-2">
            <?php require __DIR__ . '/../../layouts/sidebar.php'; ?>
        </div>
        <div class="col-lg-10 p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="page-title mb-1">ตั้งค่าโครงการและหมวดหมู่</h2>
                    <p class="text-muted mb-0">เพิ่มข้อมูลพื้นฐานของแผนงบประมาณ</p>
                </div>
            </div>

            <?php if (isset($_SESSION['setup_message'])): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['setup_message']); ?></div>
                <?php unset($_SESSION['setup_message']); ?>
            <?php endif; ?>

            <div class="card">
                <div class="card-body p-4">
                    <form method="POST" action="index.php">
                        <input type="hidden" name="action" value="save_setup">

                        <div class="mb-4">
                            <label class="form-label" for="project_name">ชื่อโครงการ</label>
                            <input type="text" class="form-control" id="project_name" name="project_name" placeholder="เช่น โครงการปรับปรุงระบบ ERP">
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">หมวดหมู่ค่าใช้จ่าย</h5>
                            <button type="button" class="btn btn-outline-primary" id="add-category-btn">+ เพิ่มหมวดหมู่</button>
                        </div>

                        <div id="category-list">
                            <div class="row g-2 align-items-end mb-3 category-row">
                                <div class="col-md-7">
                                    <label class="form-label">ชื่อหมวดหมู่</label>
                                    <input type="text" class="form-control" name="categories[][name]" value="บุคลากร" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">จำนวนเงิน</label>
                                    <input type="number" class="form-control" name="categories[][amount]" value="250000" min="0" step="0.01" required>
                                </div>
                                <div class="col-md-1 d-grid">
                                    <button type="button" class="btn btn-outline-danger remove-category-btn">ลบ</button>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end mt-4">
                            <button type="submit" class="btn btn-primary">บันทึกข้อมูล</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/../../layouts/footer.php'; ?>
