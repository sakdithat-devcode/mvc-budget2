<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$role = $_SESSION['role'] ?? 'unknown';
$username = $_SESSION['username'] ?? 'Guest';
?>
<div class="d-flex flex-column p-3 text-white bg-primary" style="width: 100%; min-height: 100vh;">
    <h5 class="text-white mb-4">ระบบบริหารจัดการ<br>งบประมาณ</h5>
    <hr class="text-white">
    
    <nav class="nav flex-column">
        <?php if ($role == 'director') : ?>
            <a class="nav-link text-white" href="../../views/director/index.php">📊 Dashboard</a>
        <?php elseif ($role == 'plan') : ?>
            <a class="nav-link text-white" href="../../views/plan/index.php">🎯 งานแผน</a>
        <?php elseif ($role == 'supply') : ?>
            <a class="nav-link text-white" href="../../views/supply/index.php">📦 งานพัสดุ</a>
        <?php elseif ($role == 'finance') : ?>
            <a class="nav-link text-white" href="../../views/finance/index.php">💰 งานการเงิน</a>
        <?php endif; ?>
    </nav>
    
    <hr class="text-white">
    
    <div class="small text-white-50 mb-3">
        <p><strong>ผู้ใช้:</strong> <?php echo htmlspecialchars($username); ?></p>
        <p><strong>บทบาท:</strong> 
            <?php 
            $role_text = [
                'director' => 'ผู้บริหาร',
                'plan' => 'งานแผน',
                'supply' => 'งานพัสดุ',
                'finance' => 'งานการเงิน'
            ];
            echo $role_text[$role] ?? $role;
            ?>
        </p>
    </div>
    
    <hr class="text-white">
    <a class="nav-link text-warning" href="../../auth/logout.php">🚪 ออกจากระบบ</a>
</div>
