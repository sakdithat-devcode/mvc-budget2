<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../helpers/Auth.php';

// อนุญาตให้ admin หรือ plan หรือผู้ที่เกี่ยวข้องเข้าดูได้
require_once __DIR__.'/../../config/db.php';
Auth::requireRole('admin');

require_once __DIR__.'/../../helpers/SystemLog.php';
$logFile = SystemLog::path();
$lines = SystemLog::recent(500);
$page_title = 'ดูข้อผิดพลาดของระบบ (Error Log)';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> - ระบบงบประมาณ</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css?v=ui2" rel="stylesheet">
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
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
    <main class="content-wrapper">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="mb-0 text-danger page-title"><i class="bi bi-bug-fill me-2"></i>บันทึกข้อผิดพลาด (System Error Log)</h1>
            <div>
                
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
    </main>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
