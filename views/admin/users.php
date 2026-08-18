<?php
// ไฟล์: views/admin/users.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';
Auth::requireRole('admin');

$users = [];
$sql = "SELECT id, username, role, status, created_at FROM user ORDER BY created_at DESC";
$result = $conn->query($sql);
$users = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการผู้ใช้ | Admin</title>
    <link href="../../assets/css/bootstrap.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex">
    <?php include '../../layouts/sidebar.php'; ?>
    <div class="flex-grow-1">
        <?php include '../../layouts/navbar.php'; ?>
        <div class="p-4">
            <div class="row mb-4">
                <div class="col-md-8">
                    <h2>จัดการผู้ใช้</h2>
                </div>
                <div class="col-md-4 text-end">
                    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addUserModal">
                        สร้างผู้ใช้ใหม่
                    </button>
                </div>
            </div>
            
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <h6>จำนวนผู้ใช้ทั้งหมด</h6>
                            <h3><?php echo count($users); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h6>ผู้ใช้ทำงาน</h6>
                            <h3><?php echo count(array_filter($users, fn($u) => $u['status'] == 1)); ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <h6>ปิดใช้งาน</h6>
                            <h3><?php echo count(array_filter($users, fn($u) => $u['status'] == 0)); ?></h3>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead class="table-primary">
                        <tr>
                            <th>ID</th>
                            <th>ชื่อผู้ใช้</th>
                            <th>บทบาท</th>
                            <th>สถานะ</th>
                            <th>วันที่สร้าง</th>
                            <th>การกระทำ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?php echo $u['id']; ?></td>
                            <td><?php echo htmlspecialchars($u['username']); ?></td>
                            <td>
                                <?php
                                $role_badges = [
                                    'director' => '👔',
                                    'plan' => '🎯',
                                    'supply' => '📦',
                                    'finance' => '💰',
                                    'admin' => '⚙️'
                                ];
                                $badge = $role_badges[$u['role']] ?? '?';
                                echo $badge . ' ' . htmlspecialchars($u['role']);
                                ?>
                            </td>
                            <td>
                                <?php if ($u['status'] == 1): ?>
                                    <span class="badge bg-success">ใช้งาน</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">ปิดใช้งาน</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo isset($u['created_at']) ? date('d/m/Y', strtotime($u['created_at'])) : '-'; ?></td>
                            <td>
                                <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#editUserModal">
                                    ✏️ แก้ไข
                                </button>
                                <button class="btn btn-sm btn-danger">🗑️ ลบ</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Modal สร้างผู้ใช้ -->
    <div class="modal fade" id="addUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">สร้างผู้ใช้ใหม่</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">ชื่อผู้ใช้</label>
                            <input type="text" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">รหัสผ่าน</label>
                            <input type="password" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">บทบาท</label>
                            <select class="form-select" required>
                                <option>เลือกบทบาท</option>
                                <option value="director">👔 ผู้บริหาร</option>
                                <option value="plan">🎯 งานแผน</option>
                                <option value="supply">📦 งานพัสดุ</option>
                                <option value="finance">💰 งานการเงิน</option>
                                <option value="admin">⚙️ Admin</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">สถานะ</label>
                            <select class="form-select" required>
                                <option value="1" selected>ใช้งาน</option>
                                <option value="0">ปิดใช้งาน</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary">สร้าง</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Modal แก้ไขผู้ใช้ -->
    <div class="modal fade" id="editUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">แก้ไขผู้ใช้</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">ชื่อผู้ใช้</label>
                            <input type="text" class="form-control" disabled>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">บทบาท</label>
                            <select class="form-select" required>
                                <option value="director">👔 ผู้บริหาร</option>
                                <option value="plan">🎯 งานแผน</option>
                                <option value="supply">📦 งานพัสดุ</option>
                                <option value="finance">💰 งานการเงิน</option>
                                <option value="admin">⚙️ Admin</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">สถานะ</label>
                            <select class="form-select" required>
                                <option value="1">ใช้งาน</option>
                                <option value="0">ปิดใช้งาน</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="submit" class="btn btn-primary">บันทึก</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
