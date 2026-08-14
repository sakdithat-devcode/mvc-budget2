<aside class="sidebar p-3">
    <div class="d-flex align-items-center gap-3 mb-4 border-bottom border-secondary pb-3">
        <div class="rounded-circle bg-white text-dark d-flex align-items-center justify-content-center" style="width:42px;height:42px;font-weight:700;">
            <?php echo strtoupper(substr($_SESSION['full_name'] ?? 'P', 0, 1)); ?>
        </div>
        <div class="text-white">
            <div class="fw-bold"><?php echo htmlspecialchars($_SESSION['full_name'] ?? 'ผู้ใช้งาน'); ?></div>
            <small class="text-light"><?php echo htmlspecialchars($_SESSION['department'] ?? 'ฝ่ายแผนงาน'); ?></small>
        </div>
    </div>

    <div class="d-flex flex-column gap-2">
        <a href="index.php?page=dashboard" class="btn btn-outline-light text-start">ภาพรวมงบประมาณ</a>
        <a href="index.php?page=manage_budget" class="btn btn-outline-light text-start">จัดการงบประมาณ</a>
        <a href="index.php?action=logout" class="btn btn-light text-start mt-3">ออกจากระบบ</a>
    </div>
</aside>
