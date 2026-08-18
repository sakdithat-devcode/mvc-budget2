<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$username = isset($_SESSION['username']) ? htmlspecialchars($_SESSION['username']) : 'Unknown';
?>
<nav class="navbar navbar-expand-lg navbar-dark" style="background-color: #2c3e50 !important;">
  <div class="container-fluid">
    <a class="navbar-brand" href="../../index.php">ระบบจัดการงบประมาณ</a>
    <div class="d-flex">
      <span class="text-white me-3">สวัสดี, <?php echo $username; ?></span>
      <a href="../../auth/logout.php" class="btn btn-outline-light btn-sm">ออกจากระบบ</a>
    </div>
  </div>
</nav>