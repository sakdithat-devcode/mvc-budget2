<?php
if(session_status()===PHP_SESSION_NONE)session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../controllers/BudgetController.php';
require_once __DIR__.'/../../controllers/OperationsController.php';
Auth::requireRole(['plan','supply','finance','director','admin']);
$role=$_SESSION['role'];$ctrl=new OperationsController($conn);$budget=new BudgetController($conn);
$scope=(string)($_GET['scope']??'');if(!in_array($scope,['','actual','income'],true))$scope='';
$owner=(string)($_GET['owner']??($role==='supply'?'supply':($role==='finance'?'payable':'')));if(!in_array($owner,['','plan','supply','finance','payable'],true))$owner='';
$search=mb_substr(trim($_GET['search']??''),0,100);$page=max(0,(int)($_GET['page']??0));
$stage=(string)($_GET['stage']??'');if($stage!==''&&!isset(OperationsController::STAGES[$stage]))$stage='';
$requests=$ctrl->listing($scope,$owner,$search,$page,null,$stage);$summary=$ctrl->summary();$projects=$budget->getSpendingProjects();
$page_title=$role==='director'?'ภาพรวมงาน':'งานโครงการ';
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');$money=static fn($v)=>number_format((float)$v,2);
$closed=FiscalYear::isClosed($conn,Database::yearId());
$canCreate=$role==='plan'&&!$closed&&$stage!=='plan_cut';
$parentIds=array_flip(array_filter(array_column($projects,'parent_id')));
$availableProjects=array_filter($projects,static fn(array $p): bool =>
    !isset($parentIds[$p['id']]) && !empty($p['funding_source_id'])
    && !in_array($p['execution_status'],['completed','cancelled'],true)
    && (float)$p['allocated_amount']>(float)$p['actual_amount']
);
$queueTitle=$stage==='plan_cut'?'รอตัดงบ':($owner==='payable'?'รอโอนเงิน':($owner==='supply'?'คิวจัดซื้อ':'รายการงาน'));
$defaultOwner = $role === 'supply' ? 'supply' : ($role === 'finance' ? 'payable' : '');
$baseStage = in_array($stage, ['plan_cut', 'completed'], true) ? $stage : '';
$pageAction = $canCreate ? ['label'=>'สร้างรายการ','target'=>'#createOperationModal'] : null;
$pageDescription = 'สร้างและติดตามรายการจ่ายตรงและจัดซื้อจัดจ้างของโครงการ';
if (!$canCreate) $pageDescription = 'ติดตามรายการจ่ายตรงและจัดซื้อจัดจ้างของโครงการ';
if ($stage === 'plan_cut') {
    $page_title = 'ตัดงบประมาณ';
    $pageDescription = 'ตรวจยอดที่พัสดุส่งกลับมาและตัดงบก่อนส่งให้การเงินโอน';
    if ($role === 'plan') $pageAction = ['label'=>'ตัดงบรายการเดิม','href'=>'../plan/cut_budget.php'];
} elseif ($owner === 'payable') {
    $page_title = 'รอโอนเงิน';
    $pageDescription = 'ตรวจรายการที่พร้อมให้ฝ่ายการเงินโอน';
    if ($role === 'finance') $pageAction = ['label'=>'โอนเงินรายการเดิม','href'=>'../finance/transfer.php'];
} elseif ($owner === 'supply') {
    $page_title = 'คิวจัดซื้อ';
    $pageDescription = 'ติดตามรายการที่ส่งให้ฝ่ายพัสดุดำเนินการ';
} elseif ($stage === 'completed') {
    $page_title = 'รายการเสร็จสิ้น';
    $pageDescription = 'ตรวจรายการงานโครงการที่ดำเนินการเสร็จแล้ว';
}
$baseOwner = $baseStage === 'completed' && $role === 'supply' ? '' : $defaultOwner;
$resetParams = array_filter(['stage'=>$baseStage]);
if ($baseOwner !== $defaultOwner) $resetParams['owner'] = $baseOwner;
$resetUrl = '../shared/operations.php' . ($resetParams ? '?' . http_build_query($resetParams) : '');
$hasFilters=$scope!==''||($owner!==$baseOwner)||($stage!==$baseStage);
?>
<!doctype html><html lang="th"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= $e($page_title) ?></title><link rel="stylesheet" href="../../assets/css/bootstrap.min.css"><link rel="stylesheet" href="../../assets/css/style.css?v=work1"><link rel="stylesheet" href="../../assets/css/operations.css?v=workspace2"><link rel="stylesheet" href="../../assets/css/design-system.css?v=b1"><script src="../../assets/js/operations.js?v=workspace2" defer></script></head><body class="d-flex pilot-page">
<?php include __DIR__.'/../../layouts/sidebar.php'; ?><div class="flex-grow-1"><?php include __DIR__.'/../../layouts/navbar.php'; ?>
<main class="content-wrapper operations ds production-pilot" id="mainContent" <?= in_array($app_font??'',['prompt','kanit'],true)?'data-personal-font':'' ?>>
<?php include __DIR__ . '/../../layouts/components/pilot-header.php'; ?>
<?php foreach(['success'=>'success','error'=>'danger'] as $key=>$tone):if(isset($_SESSION[$key])): ?><div class="alert alert-<?= $tone ?>" role="<?= $key==='error'?'alert':'status' ?>"><?= $e($_SESSION[$key]) ?></div><?php unset($_SESSION[$key]);endif;endforeach; ?>
<p class="operations-freshness small text-muted" id="operationsFreshness" role="status" data-live-operations></p>
<?php if($closed): ?><p class="alert alert-warning">ปีนี้ปิดแล้ว แสดงข้อมูลอย่างเดียว</p><?php endif; ?>
<?php if($canCreate): ?>
<div class="modal fade" id="createOperationModal" tabindex="-1" aria-labelledby="createOperationTitle" aria-hidden="true">
<div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
<div class="modal-header"><h2 class="modal-title h5" id="createOperationTitle">สร้างรายการ</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="ปิด"></button></div>
<form action="../../actions/operations/save.php" method="POST" class="operation-create-form"><div class="modal-body"><div class="row g-3">
<?= CSRF::generateTokenField() ?><input type="hidden" name="action" value="create"><input type="hidden" name="command_token" value="<?= bin2hex(random_bytes(16)) ?>">
<div class="col-12"><label class="form-label" for="opProject">โครงการและชุดเงิน</label><select id="opProject" name="project_id" class="form-select" required><option value=""><?= $availableProjects?'เลือกโครงการที่มีวงเงิน':'ยังไม่มีโครงการที่มีวงเงิน' ?></option><?php foreach($availableProjects as $p): ?><option value="<?= (int)$p['id'] ?>"><?= $e(($p['budget_scope']==='income'?'[งบรายได้] ':'[งบประมาณ] ').$p['name'].' · คงเหลือ '.$money($p['allocated_amount']-$p['actual_amount'])) ?></option><?php endforeach; ?></select>
<?php if(!$availableProjects): ?><p class="form-text mb-0">จัดสรรวงเงินให้โครงการใน <a href="../plan/manage_actual.php">งบจริง</a> หรือ <a href="../plan/manage_income.php">งบรายได้</a> ก่อนสร้างรายการ</p><?php endif; ?></div>
<div class="col-md-4"><label for="opRoute" class="form-label">เส้นทางงาน</label><select id="opRoute" class="form-select" name="route" required><option value="">เลือกประเภท</option><option value="direct">จ่ายตรง → การเงิน (เช่น ค่าอาหาร ค่าพิธีกร)</option><option value="procurement">จัดซื้อจัดจ้าง → พัสดุ</option></select></div>
<div class="col-md-6"><label for="opTitle" class="form-label">รายการค่าใช้จ่าย</label><input class="form-control" name="title" id="opTitle" placeholder="เช่น ค่าอาหารประชุม" maxlength="255" required></div>
<div class="col-md-3"><label for="opAmount" class="form-label">วงเงิน (บาท)</label><input class="form-control" type="number" step="0.01" min="0.01" id="opAmount" placeholder="เช่น 1500.00" name="amount" required></div>
</div></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button><button class="btn btn-primary" <?= $availableProjects?'':'disabled' ?>>ส่งรายการ</button></div></form></div></div></div>
<?php endif; ?>
<section class="operations-panel pilot-panel" aria-labelledby="queueTitle">
<div class="pilot-panel-heading"><h2 id="queueTitle"><?= $e($queueTitle) ?></h2></div><?php
$searchId = 'opSearch';
$searchPlaceholder = 'ค้นหาชื่องานหรือโครงการ';
$filterFields = __DIR__ . '/../../layouts/components/operations-filter-fields.php';
include __DIR__ . '/../../layouts/components/pilot-toolbar.php';
?>
<?php if ($search !== '' || $hasFilters): ?>
<div class="pilot-filter-summary">
    <?php if ($search !== ''): ?><span>ค้นหา: <?= $e($search) ?></span><?php endif; ?>
    <?php if ($scope): ?><span><?= $scope === 'actual' ? 'งบประมาณจริง' : 'งบรายได้' ?></span><?php endif; ?>
    <?php if ($owner !== $baseOwner): ?><span><?= $e([''=>'ทุกฝ่าย','plan'=>'แผน','supply'=>'พัสดุ','finance'=>'การเงิน','payable'=>'รอโอนเงิน'][$owner]) ?></span><?php endif; ?>
    <?php if ($stage !== $baseStage): ?><span><?= $e(OperationsController::STAGES[$stage] ?? $stage) ?></span><?php endif; ?>
    <a class="ui-text-link" href="<?= $e($resetUrl) ?>">ล้างตัวกรอง</a>
</div>
<?php endif; ?>
<div id="operationsTable">
<p class="pilot-count"><?= count($requests) ?> รายการในหน้านี้</p>
<?php if($requests): ?>
<div class="pilot-worklist-labels" aria-hidden="true"><span>รายการ / โครงการ</span><span>สถานะ</span><span>ยอดเงิน</span></div><ul class="operations-worklist">
<?php foreach($requests as $r):
    $status=in_array($r['stage'],OperationsController::HISTORICAL_PROCUREMENT_STAGES,true)?'received':$r['stage'];
    $amount=(float)$r['accepted_amount']>0?$r['accepted_amount']:$r['amount'];
    if($owner==='payable')$amount=(float)$r['accepted_amount']-(float)$r['paid_amount'];
?>
<li>
  <a class="operations-row" href="../../views/shared/operation_detail.php?id=<?= (int)$r['id'] ?>">
    <span class="operations-row-name"><strong><?= $e($r['title']) ?></strong><small><?= $e($r['project_name']) ?> · <?= $r['budget_scope']==='income'?'งบรายได้':'งบจริง' ?></small></span>
    <span class="operation-state ds-status" data-state="<?= $e($status) ?>"><?= $e(OperationsController::STAGES[$status]??$status) ?></span>
    <span class="operations-row-amount ds-numeric">฿<?= $money($amount) ?></span>
    <i class="bi bi-chevron-right operations-row-arrow" aria-hidden="true"></i>
  </a>
</li>
<?php endforeach; ?>
</ul>
<?php else: ?>
<?php
$emptyState = match (true) {
    $search !== '' || $hasFilters => ['type'=>'search','title'=>'ไม่พบรายการตามตัวกรอง','description'=>'ลองเปลี่ยนคำค้นหาหรือล้างตัวกรอง'],
    $stage === 'plan_cut' => ['type'=>'pending','title'=>'ไม่มีรายการรอตัดงบ','description'=>'ขณะนี้ไม่มีรายการที่ต้องดำเนินการ'],
    $owner === 'payable' => ['type'=>'pending','title'=>'ไม่มีรายการรอโอนเงิน'],
    $owner === 'supply' => ['type'=>'pending','title'=>'ไม่มีรายการในคิวจัดซื้อ'],
    default => ['type'=>'data','title'=>'ยังไม่มีรายการงาน','description'=>$canCreate ? 'เริ่มจากสร้างรายการจ่ายตรงหรือจัดซื้อจัดจ้าง' : 'รายการจะปรากฏเมื่อมีงานโครงการในปีงบประมาณนี้'],
};
include __DIR__ . '/../../layouts/components/pilot-empty.php';
?>
<?php endif; ?>
<nav class="pilot-pagination" aria-label="หน้ารายการงาน"><?php if($page>0): ?><a class="btn btn-outline-secondary" href="?<?= $e(http_build_query(['scope'=>$scope,'owner'=>$owner,'search'=>$search,'stage'=>$stage,'page'=>$page-1])) ?>">หน้าก่อน</a><?php endif; ?><?php if(count($requests)===100): ?><a class="btn btn-outline-secondary" href="?<?= $e(http_build_query(['scope'=>$scope,'owner'=>$owner,'search'=>$search,'stage'=>$stage,'page'=>$page+1])) ?>">หน้าถัดไป</a><?php endif; ?></nav></div></section>
<details class="operation-form-section pilot-disclosure mt-4"><summary>ภาพรวมยอดเงิน</summary><section id="operationsFinance" class="operations-balance-grid" aria-label="ยอดแยกตามชุดงบ">
<?php foreach($summary as $kind=>$totals): ?>
<div class="operations-balance ds-kpi">
  <h2 class="h6"><?= $kind==='income'?'งบรายได้':'งบจริง' ?></h2>
  <dl>
    <?php foreach(['central'=>'กองกลาง','free'=>'งบโครงการคงเหลือ','unpaid'=>'รอจ่าย','paid'=>'จ่ายสุทธิรวมเงินยืมค้าง','cash'=>'ยอดจ่ายได้ในระบบ'] as $field=>$label): ?>
    <div><dt><?= $e($label) ?></dt><dd>฿<?= $money($totals[$field]) ?></dd></div>
    <?php endforeach; ?>
  </dl>
</div>
<?php endforeach; ?>
</section>
</details>
<details class="operation-form-section pilot-disclosure mt-3"><summary>ความก้าวหน้าโครงการ</summary><section id="operationsProjects"><div class="table-responsive"><table class="table pilot-table"><thead><tr><th>โครงการ</th><th>ชุดเงิน</th><th>สถานะงาน</th><th class="text-end">ความก้าวหน้า</th><th>อัปเดตล่าสุด / รายละเอียด</th></tr></thead><tbody><?php foreach($projects as $p):if($scope&&$p['budget_scope']!==$scope)continue; ?><tr><td><a href="../../views/plan/budget_project.php?budget_scope=<?= $e($p['budget_scope']) ?>&amp;id=<?= (int)$p['id'] ?>"><?= $e($p['name']) ?></a></td><td><?= $p['budget_scope']==='income'?'งบรายได้':'งบประมาณ' ?></td><td><?= $e(['not_started'=>'ยังไม่เริ่ม','in_progress'=>'กำลังดำเนินการ','completed'=>'เสร็จสิ้น','cancelled'=>'ยกเลิก'][$p['execution_status']]) ?></td><td class="text-end"><?= (int)$p['execution_percent'] ?>%</td><td><?= $e($p['execution_updated_at']??'ยังไม่บันทึก') ?><br><?= $e($p['execution_note']??'') ?></td></tr><?php endforeach; ?><?php if(!$projects): ?><tr><td colspan="5">ยังไม่มีโครงการ</td></tr><?php endif; ?></tbody></table></div></section>
<?php if($role==='plan'&&!$closed): ?><details class="operation-form-section pilot-disclosure mt-3"><summary>บันทึกความก้าวหน้าโครงการ</summary><form method="POST" action="../../actions/operations/save.php" class="row g-3 mt-1"><?= CSRF::generateTokenField() ?><input type="hidden" name="action" value="project_progress"><div class="col-md-6"><label class="form-label" for="progressProject">โครงการ</label><select class="form-select" id="progressProject" name="project_id" required><?php foreach($projects as $p): ?><option value="<?= (int)$p['id'] ?>"><?= $e($p['name']) ?></option><?php endforeach; ?></select></div><div class="col-md-4"><label class="form-label" for="progressStatus">สถานะ</label><select class="form-select" id="progressStatus" name="execution_status"><option value="not_started">ยังไม่เริ่ม</option><option value="in_progress">กำลังดำเนินการ</option><option value="completed">เสร็จสิ้น</option><option value="cancelled">ยกเลิก</option></select></div><div class="col-md-2"><label class="form-label" for="progressPercent">เปอร์เซ็นต์</label><input class="form-control" id="progressPercent" placeholder="เช่น 50" name="execution_percent" type="number" min="0" max="100" value="0" required></div><div class="col-12"><label class="form-label" for="progressNote">รายละเอียดผลงานและเหตุผล</label><textarea class="form-control" id="progressNote" placeholder="เช่น ดำเนินกิจกรรมเสร็จแล้ว 2 จาก 4 ครั้ง" name="note" required maxlength="2000"></textarea></div><div><button class="btn btn-primary">บันทึกความก้าวหน้า</button></div></form></details><?php endif; ?></details>
<section class="mt-4 d-flex flex-wrap gap-3"><a class="ui-navigation-row" href="../../views/shared/tracking.php"><i class="bi bi-clock-history" aria-hidden="true"></i><span>ติดตามเงินยืมและรายการเดิม</span><i class="bi bi-chevron-right" aria-hidden="true"></i></a><?php if($role==='supply'): ?> <a class="ui-navigation-row" href="../../views/supply/legacy_purchases.php"><i class="bi bi-clock-history" aria-hidden="true"></i><span>รายการจัดซื้อเดิม</span><i class="bi bi-chevron-right" aria-hidden="true"></i></a><?php endif; ?></section>
</main></div><script src="../../assets/js/bootstrap.bundle.min.js"></script></body></html>
