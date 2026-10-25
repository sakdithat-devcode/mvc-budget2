<?php
session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../helpers/Database.php';
Auth::requireRole('admin');
$users=Database::rows($conn,'SELECT id,username,role,status,created_at FROM `user` WHERE is_deleted=0 ORDER BY id');
$edit=null;
foreach($users as $u) if((int)$u['id']===(int)($_GET['edit']??0)) $edit=$u;
$roles=['admin'=>'ผู้ดูแลระบบ','director'=>'ผู้บริหาร','plan'=>'งานแผน','supply'=>'งานพัสดุ','finance'=>'งานการเงิน'];
$page_title='จัดการผู้ใช้';
?>
<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>จัดการผู้ใช้</title><link href="../../assets/css/bootstrap.min.css" rel="stylesheet"><link href="../../assets/css/style.css?v=ui2" rel="stylesheet"></head>
<body class="d-flex">
<?php include __DIR__.'/../../layouts/sidebar.php'; ?>
<div class="flex-grow-1" style="min-width:0">
<?php include __DIR__.'/../../layouts/navbar.php'; ?>
<main class="content-wrapper p-4">
<h1 class="page-title">จัดการผู้ใช้</h1>
<?php foreach(['success'=>'success','error'=>'danger'] as $key=>$class): if(isset($_SESSION[$key])): ?>
<div class="alert alert-<?= $class ?>"><?= htmlspecialchars($_SESSION[$key],ENT_QUOTES,'UTF-8') ?></div>
<?php unset($_SESSION[$key]); endif; endforeach; ?>
<p>ผู้ใช้ทั้งหมด <?= count($users) ?> คน · ใช้งาน <?= count(array_filter($users,fn($u)=>$u['status']==='active')) ?> คน</p>
<section class="card mb-4"><div class="card-body">
<h2 class="h5 h3"><?= $edit?'แก้ไขผู้ใช้: '.htmlspecialchars($edit['username']):'สร้างผู้ใช้ใหม่' ?></h2>
<form action="../../actions/admin/save_user.php" method="POST" class="row g-3">
<?= CSRF::generateTokenField() ?>
<input type="hidden" name="action" value="<?= $edit?'edit':'add' ?>"><input type="hidden" name="id" value="<?= (int)($edit['id']??0) ?>">
<?php if(!$edit): ?><div class="col-md-3"><label class="form-label" for="username">ชื่อผู้ใช้</label><input id="username" name="username" class="form-control" required pattern="[a-zA-Z0-9_.-]{3,100}" maxlength="100" autocomplete="off"></div><?php endif; ?>
<div class="col-md-3"><label class="form-label" for="password"><?= $edit?'รหัสผ่านใหม่ (เว้นว่างเพื่อคงเดิม)':'รหัสผ่าน' ?></label><input id="password" name="password" type="password" class="form-control" minlength="12" autocomplete="new-password" <?= $edit?'':'required' ?>></div>
<div class="col-md-3"><label class="form-label" for="role">บทบาท</label><select id="role" name="role" class="form-select" required><?php foreach($roles as $value=>$label): ?><option value="<?= $value ?>" <?= ($edit['role']??'plan')===$value?'selected':'' ?>><?= $label ?></option><?php endforeach; ?></select></div>
<div class="col-md-2"><label class="form-label" for="status">สถานะ</label><select id="status" name="status" class="form-select"><option value="active" <?= ($edit['status']??'active')==='active'?'selected':'' ?>>ใช้งาน</option><option value="inactive" <?= ($edit['status']??'')==='inactive'?'selected':'' ?>>ปิดใช้งาน</option></select></div>
<div class="col-12"><button class="btn btn-primary">บันทึก</button> <a class="btn btn-outline-secondary" href="users.php">ยกเลิก</a></div>
</form></div></section>
<div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>ID</th><th>ชื่อผู้ใช้</th><th>บทบาท</th><th>สถานะ</th><th>จัดการ</th></tr></thead><tbody>
<?php foreach($users as $u): ?><tr><td><?= (int)$u['id'] ?></td><td><?= htmlspecialchars($u['username']) ?></td><td><?= $roles[$u['role']]??htmlspecialchars($u['role']) ?></td><td><?= $u['status']==='active'?'ใช้งาน':'ปิดใช้งาน' ?></td><td>
<a href="users.php?edit=<?= (int)$u['id'] ?>" class="btn btn-sm btn-outline-primary">แก้ไข</a>
<?php if((int)$u['id']!==(int)$_SESSION['user_id']): ?><form method="POST" action="../../actions/admin/save_user.php" class="d-inline" onsubmit="return confirm('ยืนยันลบผู้ใช้? ประวัติเดิมจะยังคงอยู่');"><?= CSRF::generateTokenField() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger">ลบ</button></form><?php endif; ?>
</td></tr><?php endforeach; ?></tbody></table></div>
</main></div><script src="../../assets/js/bootstrap.bundle.min.js"></script></body></html>