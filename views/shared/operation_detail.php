<?php
if(session_status()===PHP_SESSION_NONE)session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../controllers/BudgetController.php';
require_once __DIR__.'/../../controllers/OperationsController.php';
Auth::requireRole(['plan','supply','finance','director','admin']);
$ctrl=new OperationsController($conn);$r=$ctrl->get((int)($_GET['id']??0));
if(!$r){http_response_code(404);exit('ไม่พบงานในปีงบประมาณที่เลือก');}
$events=$ctrl->events((int)$r['id']);$payments=$ctrl->payments((int)$r['id']);$role=$_SESSION['role'];
$closed=FiscalYear::isClosed($conn,Database::yearId())||in_array($r['stage'],['completed','cancelled'],true);
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');$money=static fn($v)=>number_format((float)$v,2);
$page_title='งาน #'.$r['id'].' '.$r['title'];$forms=[];
$payable=$r['stage']==='finance'&&$r['owner_role']==='finance'?max(0,(float)$r['accepted_amount']-(float)$r['paid_amount']):0;
$amounts=['วงเงินที่ขอ'=>$r['amount']];
if($r['route']==='procurement'&&(float)$r['accepted_amount']>0)$amounts['ยอดจัดซื้อจริง']=$r['accepted_amount'];
if((float)$r['reserved_amount']>0)$amounts['ตัดงบแล้ว']=$r['reserved_amount'];
if((float)$r['paid_amount']>0)$amounts['จ่ายแล้ว']=$r['paid_amount'];
if($payable>0)$amounts['รอโอน']=$payable;
if(!$closed){
 if($role==='supply'&&$r['route']==='procurement'&&$r['owner_role']==='supply'&&in_array($r['stage'],OperationsController::RECEIVABLE_STAGES,true))$forms['receive']=['ส่งยอดจัดซื้อให้แผน',['amount']];
 if($role==='plan'&&$r['stage']==='plan_cut'&&$r['owner_role']==='plan')$forms['cut_budget']=['ตัดงบและส่งให้การเงิน',[]];
 if($role==='finance'&&$payable>0)$forms['pay']=['บันทึกโอนเงิน',['amount','reference_no','paid_date']];
 if($role==='finance'&&$r['stage']==='finance')$forms['send_back']=['ส่งกลับให้แก้ไข',['note']];
 if(in_array($role,['plan','supply'],true)&&$r['stage']==='returned'&&$r['owner_role']===$role)$forms['resubmit']=['ส่งรายการให้การเงินอีกครั้ง',['note']];
 if($role==='plan'&&(float)$r['paid_amount']==0&&($r['route']==='direct'||(float)$r['accepted_amount']==0)){
  $forms['revise']=['ปรับวงเงินโดยแผน',['amount','note']];$forms['cancel']=['ยกเลิกและคืนวงเงิน',['note']];
 }
 if($role==='plan'||$role===$r['owner_role'])$forms['note']=['บันทึกความคืบหน้าหรือปัญหา',['note']];
}
?>
<!doctype html><html lang="th"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $e($page_title) ?></title><link rel="stylesheet" href="../../assets/css/bootstrap.min.css"><link rel="stylesheet" href="../../assets/css/style.css?v=work1"><link rel="stylesheet" href="../../assets/css/operations.css?v=workspace2"></head><body class="d-flex">
<?php include __DIR__.'/../../layouts/sidebar.php'; ?><div class="flex-grow-1"><?php include __DIR__.'/../../layouts/navbar.php'; ?><main class="content-wrapper operations" id="mainContent">
<a href="../../views/shared/operations.php" class="btn btn-outline-secondary mb-3">กลับรายการงาน</a><h1 class="page-title"><?= $e($page_title) ?></h1>
<p class="text-muted"><?= $e($r['project_name']) ?> · <?= $r['budget_scope']==='income'?'งบรายได้':'งบประมาณ' ?> · <?= $r['route']==='direct'?'เบิกจ่ายตรง':'จัดซื้อจัดจ้าง' ?></p>
<?php foreach(['success'=>'success','error'=>'danger'] as $key=>$tone):if(isset($_SESSION[$key])): ?><div class="alert alert-<?= $tone ?>" role="<?= $key==='error'?'alert':'status' ?>"><?= $e($_SESSION[$key]) ?></div><?php unset($_SESSION[$key]);endif;endforeach; ?>
<dl class="operation-summary"><div><dt>สถานะงาน</dt><dd><?= $e(in_array($r['stage'],OperationsController::HISTORICAL_PROCUREMENT_STAGES,true)?OperationsController::STAGES['received']:(OperationsController::STAGES[$r['stage']]??$r['stage'])) ?></dd></div><div><dt>ฝ่ายรับผิดชอบ</dt><dd><?= $e(['plan'=>'แผน','supply'=>'พัสดุ','finance'=>'การเงิน'][$r['owner_role']]??'ปิดรายการ') ?></dd></div></dl>
<dl class="operation-summary operation-amounts" aria-label="ยอดเงิน (บาท)">
<?php foreach($amounts as $label=>$value): ?>
<div><dt><?= $e($label) ?></dt><dd><?= $money($value) ?> บาท</dd></div>
<?php endforeach; ?>
</dl>
<?php if($role==='director'||$role==='admin'): ?><p class="text-muted">หน้านี้เป็นข้อมูลอ่านอย่างเดียวสำหรับบทบาทของคุณ</p><?php endif; ?>
<?php foreach($forms as $action=>[$label,$fields]): ?><details class="operation-form-section mb-3" <?= in_array($action,['receive','cut_budget','pay'],true)?'open':'' ?>><summary><?= $e($label) ?></summary><form method="POST" action="../../actions/operations/save.php" class="row g-3 mt-1" <?= $action==='cancel'?'data-confirm="ยืนยันยกเลิกงานและคืนวงเงินโครงการ?"':'' ?>>
<?= CSRF::generateTokenField() ?><input type="hidden" name="action" value="<?= $action ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="version" value="<?= (int)$r['version'] ?>"><?php if($action==='pay'): ?><input type="hidden" name="command_token" value="<?= bin2hex(random_bytes(16)) ?>"><?php endif; ?><?php if($action==='receive'): ?><input type="hidden" name="delivery_final" value="1"><?php endif; ?><?php if($action==='cut_budget'): ?><p class="mb-0">ยอดที่จะตัดงบ <strong><?= $money($r['accepted_amount']) ?> บาท</strong></p><?php endif; ?>
<?php foreach($fields as $field):$fid=$action.'_'.$field; ?>
<?php if($field==='amount'): ?><div class="col-md-6"><label class="form-label" for="<?= $fid ?>"><?= $action==='receive'?((float)$r['accepted_amount']>0?'ยอดจัดซื้อเพิ่มเติม (บาท)':'ยอดจัดซื้อจริง (บาท)'):($action==='revise'?'วงเงินอนุมัติใหม่':'จำนวนเงินจ่ายครั้งนี้') ?></label><input class="form-control" type="number" id="<?= $fid ?>" name="amount" placeholder="เช่น 1500.00" min="<?= $action==='receive'&&(float)$r['accepted_amount']>0?'0':'0.01' ?>" step="0.01" <?= $action==='receive'?'max="'.$e(number_format((float)$r['amount']-(float)$r['accepted_amount'],2,'.','')).'"':($action==='pay'?'max="'.$e(number_format($payable,2,'.','')).'"':'') ?> value="<?= $action==='revise'?$e($r['amount']):($action==='pay'?$e(number_format($payable,2,'.','')):'') ?>" required><?php if($action==='receive'): ?><p class="form-text">กรอกยอดที่จะส่งให้แผนตัดงบ</p><?php endif; ?></div>
<?php elseif($field==='reference_no'): ?><div class="col-md-6"><label class="form-label" for="<?= $fid ?>">เลขอ้างอิงการโอน</label><input id="<?= $fid ?>" name="reference_no" class="form-control" placeholder="เช่น TRF-2570-001" maxlength="100" required></div>
<?php elseif($field==='paid_date'): ?><div class="col-md-6"><label class="form-label" for="<?= $fid ?>">วันที่จ่ายเงินจริง</label><input class="form-control" type="date" id="<?= $fid ?>" name="paid_date" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></div>
<?php else: ?><div class="col-12"><label for="<?= $fid ?>" class="form-label">รายละเอียด ความคืบหน้า หรือเหตุผล</label><textarea class="form-control" id="<?= $fid ?>" name="note" placeholder="ระบุรายละเอียดสั้น ๆ" maxlength="2000" required rows="3"></textarea></div><?php endif; ?>
<?php endforeach; ?><div><button class="btn <?= $action==='cancel'?'btn-outline-danger':'btn-primary' ?>"><?= $e($label) ?></button></div></form></details><?php endforeach; ?>
<section class="mt-4"><h2 class="h5">ประวัติการจ่ายเงิน</h2><div class="table-responsive"><table class="table table-bordered"><thead><tr><th>วันที่จ่าย</th><th>เลขอ้างอิง</th><th class="text-end">จำนวนเงิน</th><th>ผู้บันทึก</th></tr></thead><tbody><?php foreach($payments as $p): ?><tr><td><?= $e($p['paid_date']) ?></td><td><?= $e($p['reference_no']) ?></td><td class="text-end"><?= $money($p['amount']) ?></td><td><?= $e($p['username']) ?></td></tr><?php endforeach; ?><?php if(!$payments): ?><tr><td colspan="4">ยังไม่มีการจ่ายเงิน</td></tr><?php endif; ?></tbody></table></div></section>
<section class="mt-4"><h2 class="h5">ประวัติขั้นตอนและปัญหาที่บันทึก</h2><ol class="operation-history"><?php foreach($events as $event): ?><li><p class="mb-1"><strong><?= $e(OperationsController::STAGES[$event['stage']]??$event['stage']) ?></strong> · <?= $e($event['username']) ?> · <?= $e($event['created_at']) ?></p><p class="operation-note mb-1"><?= $e($event['message']) ?></p><?php if($event['reference_no']): ?><p class="small text-muted mb-1">เอกสารอ้างอิง <?= $e($event['reference_no']) ?></p><?php endif; ?><?php if($event['attachment_file']): ?><a href="../../public/uploads/projects/<?= $e(rawurlencode($event['attachment_file'])) ?>" target="_blank" rel="noopener">เปิดหลักฐานแนบ</a><?php endif; ?></li><?php endforeach; ?></ol></section>
</main></div><script src="../../assets/js/bootstrap.bundle.min.js"></script><script>document.querySelectorAll('form[data-confirm]').forEach(f=>f.addEventListener('submit',e=>{if(!confirm(f.dataset.confirm))e.preventDefault();}));</script></body></html>
