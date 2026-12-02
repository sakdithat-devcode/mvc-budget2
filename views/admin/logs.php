<?php
// ไฟล์: views/admin/logs.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('admin');

$logs = [];
$sql = "SELECT * FROM audit_logs ORDER BY id DESC LIMIT 100";
$result = $conn->query($sql);
$logs = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
$page_title = 'บันทึกระบบและการกระทำของผู้ใช้';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>บันทึกระบบ | Admin</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css?v=ui2" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="content-wrapper p-4">
            <h1 class="mb-4 page-title">บันทึกระบบและการกระทำของผู้ใช้</h1>
            
            <div class="card mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-4">
                            <label class="form-label">ค้นหาตามผู้ใช้</label>
                            <input type="text" class="form-control" placeholder="ชื่อผู้ใช้..." id="userFilter">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">ค้นหาตามการกระทำ</label>
                            <input type="text" class="form-control" placeholder="การกระทำ..." id="actionFilter">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">ช่วงวันที่</label>
                            <input type="date" class="form-control" id="dateFilter">
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-striped" id="logsTable">
                    <thead class="table-dark">
                        <tr>
                            <th>วันเวลา</th>
                            <th>ผู้ใช้ ID</th>
                            <th>การกระทำ</th>
                            <th>รายละเอียด</th>
                            <th>ธุรกรรม ID</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td>
                                <small><?php echo isset($log['created_at']) ? date('d/m/Y H:i:s', strtotime($log['created_at'])) : '-'; ?></small>
                            </td>
                            <td><?php echo $log['user_id'] ?? '-'; ?></td>
                            <td>
                                <span class="badge bg-primary">
                                    <?php echo isset($log['action']) ? htmlspecialchars($log['action']) : '-'; ?>
                                </span>
                            </td>
                            <td>
                                <small><?php echo isset($log['description']) ? htmlspecialchars($log['description']) : '-'; ?></small>
                            </td>
                            <td><?php echo $log['transaction_id'] ?? '-'; ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
    <script>
        // ค้นหาตามผู้ใช้
        document.getElementById('userFilter').addEventListener('keyup', filterTable);
        document.getElementById('actionFilter').addEventListener('keyup', filterTable);
        
        function filterTable() {
            const userFilter = document.getElementById('userFilter').value.toLowerCase();
            const actionFilter = document.getElementById('actionFilter').value.toLowerCase();
            const table = document.getElementById('logsTable');
            const rows = table.querySelectorAll('tbody tr');
            
            rows.forEach(row => {
                const userId = row.cells[1].textContent.toLowerCase();
                const action = row.cells[2].textContent.toLowerCase();
                
                const userMatch = userId.includes(userFilter) || userFilter === '';
                const actionMatch = action.includes(actionFilter) || actionFilter === '';
                
                row.style.display = (userMatch && actionMatch) ? 'table-row' : 'none';
            });
        }
    </script>
</body>
</html>
