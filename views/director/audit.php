<?php
// ไฟล์: views/director/audit.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('director');

$logs = [];
$sql = "SELECT * FROM audit_logs ORDER BY id DESC LIMIT 50";
$result = $conn->query($sql);
$logs = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
$page_title = 'บันทึกการทำงาน';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>บันทึกการทำงาน (Audit Trail) | ผู้บริหาร</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css?v=ui2" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper p-4">
            <h1 class="mb-4 page-title">บันทึกการทำงาน (Audit Trail)</h1>
            
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="text-center">
                                <h2 class="h5">การกระทำทั้งหมด</h2>
                                <p class="text-primary h3 financial-number"><?php echo count($logs); ?></p>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <label class="form-label">ค้นหาตามผู้ใช้</label>
                            <input type="text" class="form-control" placeholder="ค้นหา..." id="searchInput">
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="timeline">
                <?php foreach ($logs as $log): ?>
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-2">
                                <small class="text-muted">
                                    <?php echo isset($log['created_at']) ? date('d/m/Y H:i', strtotime($log['created_at'])) : '-'; ?>
                                </small>
                            </div>
                            <div class="col-md-4">
                                <strong>👤 <?php echo isset($log['user_id']) ? 'ผู้ใช้ ID: ' . $log['user_id'] : '-'; ?></strong>
                            </div>
                            <div class="col-md-6">
                                <p class="mb-0">
                                    📋 <?php echo isset($log['action']) ? htmlspecialchars($log['action']) : '-'; ?>
                                </p>
                                <?php if (!empty($log['description'])): ?>
                                    <small class="text-muted"><?php echo htmlspecialchars($log['description']); ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // ค้นหาผู้ใช้
        document.getElementById('searchInput').addEventListener('keyup', function(e) {
            const filter = e.target.value.toLowerCase();
            document.querySelectorAll('.timeline .card').forEach(card => {
                const text = card.textContent.toLowerCase();
                card.style.display = text.includes(filter) ? 'block' : 'none';
            });
        });
    </script>
</body>
</html>
