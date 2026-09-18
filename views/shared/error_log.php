<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../helpers/Auth.php';

// อนุญาตให้ admin หรือ plan หรือผู้ที่เกี่ยวข้องเข้าดูได้
Auth::requireRole(['admin', 'plan', 'director']);

$logFile = 'C:\\xampp\\apache\\logs\\error.log';

if (isset($_GET['clear']) && $_GET['clear'] === '1') {
    // Attempt to clear the log file
    file_put_contents($logFile, '');
    header('Location: error_log.php');
    exit;
}

$lines = [];
if (file_exists($logFile)) {
    $file = file($logFile);
    if ($file) {
        $lines = array_slice($file, -500); // ดึงมาแค่ 500 บรรทัดล่าสุด
        $lines = array_reverse($lines); // เอาล่าสุดขึ้นก่อน
    }
}

$page_title = 'ดูข้อผิดพลาดของระบบ (Error Log)';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - ระบบงบประมาณ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .log-container {
            max-height: 75vh;
            overflow-y: auto;
            background: #1e1e1e;
            color: #d4d4d4;
            padding: 15px;
            font-family: 'Consolas', 'Courier New', monospace;
            border-radius: 5px;
            font-size: 14px;
            line-height: 1.5;
        }
        .log-entry {
            margin-bottom: 4px;
            padding-bottom: 4px;
            border-bottom: 1px solid #333;
            word-wrap: break-word;
        }
        .log-error { color: #ff6b6b; font-weight: bold; }
        .log-warn { color: #feca57; }
        .log-notice { color: #1dd1a1; }
        .log-stack { color: #c8d6e5; margin-left: 20px; font-size: 13px; }
    </style>
</head>
<body class="bg-light">
    <?php include '../../layouts/navbar.php'; ?>
    
    <div class="container-fluid mt-4 px-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h3 class="mb-0 text-danger"><i class="bi bi-bug-fill me-2"></i>บันทึกข้อผิดพลาด (System Error Log)</h3>
            <div>
                <a href="error_log.php?clear=1" class="btn btn-outline-danger shadow-sm me-2" onclick="return confirm('คุณต้องการล้างข้อมูล Error Log ทั้งหมดใช่หรือไม่?');"><i class="bi bi-trash-fill me-1"></i> ล้างข้อมูล (Clear Log)</a>
                <a href="error_log.php" class="btn btn-primary shadow-sm"><i class="bi bi-arrow-clockwise me-1"></i> รีเฟรชข้อมูล</a>
            </div>
        </div>
        
        <div class="card shadow-sm border-0">
            <div class="card-body p-0">
                <?php if (empty($lines)): ?>
                    <div class="alert alert-success m-3">ไม่พบไฟล์ Log หรือไฟล์ว่างเปล่า (<?= htmlspecialchars($logFile) ?>)</div>
                <?php else: ?>
                    <div class="log-container m-3">
                        <?php foreach ($lines as $line): 
                            $class = 'log-entry';
                            $contentClass = '';
                            
                            // Check error level
                            if (stripos($line, 'error') !== false || stripos($line, 'fatal') !== false || stripos($line, 'parse') !== false) {
                                $contentClass = 'log-error';
                            } elseif (stripos($line, 'warn') !== false) {
                                $contentClass = 'log-warn';
                            } elseif (stripos($line, 'notice') !== false) {
                                $contentClass = 'log-notice';
                            }
                            
                            // Check if it is a stack trace line
                            if (preg_match('/^#\d+/', trim($line)) || stripos(trim($line), 'Stack trace:') === 0 || stripos(trim($line), 'thrown in') === 0) {
                                $contentClass = 'log-stack';
                            }
                        ?>
                            <div class="<?= $class ?>">
                                <span class="<?= $contentClass ?>"><?= htmlspecialchars(trim($line)) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
