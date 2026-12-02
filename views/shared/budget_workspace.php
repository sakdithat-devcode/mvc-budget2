<?php
if(session_status()===PHP_SESSION_NONE)session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../controllers/BudgetController.php';
$budgetScope=Database::scope($budgetScope??'actual');$workspaceReadOnly=$workspaceReadOnly??false;
Auth::requireRole($workspaceReadOnly?['admin','director','plan','finance','supply']:'plan');
$ctrl=new BudgetController($conn);$categories=$ctrl->getAllCategories($budgetScope);
$projects=$ctrl->getProjectHierarchy(null,$budgetScope);$sources=array_values(array_filter($ctrl->getFundingSources(),fn($f)=>$budgetScope==='income'?(int)$f['id']===2:(int)$f['id']!==2));
$flat=$ctrl->getAllProjects(null,$budgetScope);$parentOptions=array_filter($flat,fn($p)=>!$p['parent_id']&&(float)$p['estimated_amount']==0&&(float)$p['allocated_amount']==0);
$isIncome=$budgetScope==='income';$isEstimated=$budgetScope==='estimated';$field=$isEstimated?'estimated_amount':'allocated_amount';
$premiumBudget=!$workspaceReadOnly&&!$isEstimated;
$page_title=$isIncome?'งบรายได้':($isEstimated?'งบประมาณการ':'งบจริง');$canManage=!$workspaceReadOnly&&!FiscalYear::isClosed($conn,Database::yearId());
$byCategory=[];$total=0;$spent=0;$count=0;
foreach($projects as $p){$byCategory[$p['category_id']][]=$p;$total+=(float)$p[$field];$spent+=(float)$p['actual_amount'];$count+=count($p['sub_projects'])?:1;}
$summary=$ctrl->getCentralFundSummary(Database::yearId())[$budgetScope];
$funds=[];foreach($sources as $source)$funds[$source['id']]=$ctrl->getCentralFundSummary(Database::yearId(),(int)$source['id'])[$budgetScope];
$e=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');$money=static fn($v)=>number_format((float)$v,2);
?>
<!DOCTYPE html><html lang="th"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title><?= $e($page_title) ?> | MVC Budget</title>
<link href="../../assets/css/bootstrap.min.css" rel="stylesheet"><link href="../../assets/css/style.css?v=scope1" rel="stylesheet"><link href="../../assets/css/budget-workspace.css?v=workspace2" rel="stylesheet"><link rel="stylesheet" href="../../assets/css/design-system.css?v=b1"><script src="../../assets/js/budget-workspace.js" defer></script>
</head><body class="d-flex">
<?php include __DIR__.'/../../layouts/sidebar.php'; ?><div class="flex-grow-1"><?php include __DIR__.'/../../layouts/navbar.php'; ?>
<?php $personalFont=in_array($app_font??'',['prompt','kanit'],true)?'data-personal-font':''; ?>
<main class="content-wrapper budget-workspace ds<?= $premiumBudget ? ' production-pilot premium-budget' : '' ?>" id="mainContent" data-budget-scope="<?= $e($budgetScope) ?>" <?= $personalFont ?>>
<div class="workspace-heading ds-pilot-header"><div><h1 class="page-title"><?= $e($page_title) ?></h1><?php if($workspaceReadOnly || $premiumBudget): ?><p class="text-muted mb-0"><?= $isIncome ? 'จัดสรรเงินรายได้และติดตามงบโครงการ' : ($premiumBudget ? 'จัดสรรงบจริงและติดตามยอดตัดงบของโครงการ' : 'ภาพรวมโครงการ') ?></p><?php endif; ?></div>
<?php if($canManage): ?><div class="workspace-heading-actions"><button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#categoryModal"><i class="bi bi-folder-plus" aria-hidden="true"></i> เพิ่มหมวดหมู่</button><button class="btn btn-primary" type="button" data-create-project data-bs-toggle="modal" data-bs-target="#projectModal"><i class="bi bi-plus-lg" aria-hidden="true"></i> เพิ่มโครงการ</button></div><?php endif; ?></div>
<nav class="workspace-tabs" aria-label="ชุดงบ">
<?php
$budgetPages=$workspaceReadOnly
    ?['actual'=>'projects.php','income'=>'income_projects.php','estimated'=>'estimated_projects.php']
    :['actual'=>'manage_actual.php','income'=>'manage_income.php','estimated'=>'manage_estimated.php'];
foreach(['actual'=>'งบจริง','income'=>'งบรายได้','estimated'=>'งบประมาณการ'] as $scopeKey=>$scopeLabel):
?>
<a href="<?= $e($budgetPages[$scopeKey]) ?>" <?= $scopeKey===$budgetScope?'aria-current="page"':'' ?>><?= $e($scopeLabel) ?></a>
<?php endforeach; ?>
</nav>
<?php foreach(['success'=>'success','error'=>'danger'] as $key=>$tone):if(isset($_SESSION[$key])): ?><div class="alert alert-<?= $tone ?>" role="<?= $key==='error'?'alert':'status' ?>"><?= $e($_SESSION[$key]) ?></div><?php unset($_SESSION[$key]);endif;endforeach; ?>
<?php if(!$canManage&&!$workspaceReadOnly): ?><div class="alert alert-warning" role="status">ปีงบประมาณนี้ปิดแล้ว สามารถดูข้อมูลได้ แต่แก้ไขไม่ได้</div><?php endif; ?>
<dl class="workspace-totals">
<?php if(!$isEstimated): ?><div class="ds-kpi workspace-primary-metric"><dt><?php if($premiumBudget): ?><i class="bi bi-wallet2" aria-hidden="true"></i><?php endif; ?> กองกลางพร้อมจัดสรร</dt><dd class="ds-money">฿<?= $money($summary['remaining']) ?></dd></div><?php endif; ?>
<div class="ds-kpi"><dt><?= $isEstimated?'งบประมาณการรวม':'งบที่จัดสรร' ?></dt><dd class="ds-money">฿<?= $money($total) ?></dd></div>
<div class="ds-kpi"><dt><?= $isEstimated?'กองกลางประมาณการคงเหลือ':'ตัดงบแล้ว' ?></dt><dd class="ds-money">฿<?= $money($isEstimated?$summary['remaining']:$spent) ?></dd></div>
<div class="ds-kpi"><dt><?= $isEstimated?'จำนวนโครงการ':'งบโครงการคงเหลือ' ?></dt><dd class="ds-money"><?= $isEstimated?$count.' โครงการ':'฿'.$money($total-$spent) ?></dd></div>
</dl>
<?php if(!$workspaceReadOnly): ?>
<?php if($isIncome&&!$premiumBudget): ?><p class="small text-muted">ยอดจากรายรับที่การเงินบันทึก</p><?php endif; ?><section class="workspace-funds" aria-label="<?= $e('กองกลาง'.$page_title) ?>"><div class="funds-heading"><div><h2 class="h6 mb-0">กองกลาง<?= $e($page_title) ?></h2><?php if($isIncome&&$premiumBudget): ?><p class="small text-muted mb-0">ยอดจากรายรับที่การเงินบันทึก</p><?php endif; ?></div><div class="d-flex gap-2"><button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#fundHistoryModal">ดูประวัติ</button><?php if($canManage&&!$isIncome): ?><button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#fundModal"><i class="bi bi-plus" aria-hidden="true"></i> เพิ่มเงินกองกลาง</button><?php endif; ?></div></div><div class="fund-balances"><?php foreach($sources as $source): ?><div><span><?= $e($source['name']) ?></span><strong>฿<?= $money($funds[$source['id']]['remaining']) ?></strong></div><?php endforeach; ?></div></section>
<?php endif; ?>
<?php if($premiumBudget): ?><section class="pilot-panel premium-projects" aria-labelledby="budgetProjectsTitle"><div class="pilot-panel-heading"><h2 id="budgetProjectsTitle">โครงการ</h2><span class="pilot-count"><?= $count ?> โครงการ</span></div><?php endif; ?>
<div class="workspace-filters" role="search" aria-label="ค้นหาโครงการ">
<div><label for="budgetSearch" class="form-label">ค้นหาโครงการ</label><div class="pilot-search"><?php if($premiumBudget): ?><i class="bi bi-search" aria-hidden="true"></i><?php endif; ?><input id="budgetSearch" class="form-control" type="search" placeholder="ชื่อโครงการหรือแหล่งเงิน" autocomplete="off"></div></div>
<div><label for="budgetCategoryFilter" class="form-label">หมวดหมู่</label><select id="budgetCategoryFilter" class="form-select"><option value="">ทุกหมวดหมู่</option><?php foreach($categories as $category): ?><option value="<?= (int)$category['id'] ?>"><?= $e($category['name']) ?></option><?php endforeach; ?></select></div>
<?php if($isEstimated&&!$workspaceReadOnly): ?><a href="installments.php" class="btn btn-outline-secondary align-self-end"><i class="bi bi-calendar3" aria-hidden="true"></i> แจกแจงงบประมาณการรายงวด</a><?php endif; ?>
</div><p class="small text-muted" id="budgetFilterStatus" role="status" aria-live="polite"></p>
<?php if(!$projects && $premiumBudget): ?><?php $emptyState = ['type'=>'data','title'=>'ยังไม่มีโครงการ','description'=>$canManage ? 'ใช้ปุ่มเพิ่มโครงการด้านบนเพื่อเริ่มจัดสรรงบ' : 'โครงการจะแสดงที่นี่เมื่อมีข้อมูลในปีงบประมาณนี้']; include __DIR__ . '/../../layouts/components/pilot-empty.php'; ?><?php elseif(!$projects): ?><div class="workspace-empty ds-state"><i class="bi bi-folder2-open" aria-hidden="true"></i><h2 class="h5">ยังไม่มีโครงการ</h2><?php if($canManage): ?><button class="btn btn-outline-primary" type="button" data-create-project data-bs-toggle="modal" data-bs-target="#projectModal">เพิ่มโครงการ</button><?php endif; ?></div><?php endif; ?>
<?php
$emptyCategories=array_filter($categories,fn($category)=>empty($byCategory[$category['id']]));
foreach([false,true] as $emptyOnly):
if($emptyOnly&&(!$canManage||!$emptyCategories))continue;
?>
<?php if($emptyOnly): ?><details class="workspace-empty-categories" id="budgetEmptyCategories"><summary>หมวดที่ยังไม่มีโครงการ <span><?= count($emptyCategories) ?></span></summary><?php endif; ?>
<?php foreach($categories as $category):
if(empty($byCategory[$category['id']])!==$emptyOnly)continue;
$group=$byCategory[$category['id']]??[];$groupTotal=0;$groupSpent=0;$groupCount=0;
foreach($group as $p){$groupTotal+=(float)$p[$field];$groupSpent+=(float)$p['actual_amount'];$groupCount+=count($p['sub_projects'])?:1;}
?>
<section class="budget-group" data-category-id="<?= (int)$category['id'] ?>">
<header class="budget-group-heading"><h2><?= $e($category['name']) ?> <span>(<?= $groupCount ?> โครงการ)</span></h2>
<?php if($canManage): ?><div class="group-actions">
<?php foreach(['up'=>'เลื่อนหมวดขึ้น','down'=>'เลื่อนหมวดลง'] as $direction=>$label): ?>
<form action="../../actions/plan/budget_workspace.php" method="POST"><?= CSRF::generateTokenField() ?><input type="hidden" name="budget_scope" value="<?= $e($budgetScope) ?>"><input type="hidden" name="action" value="category_move"><input type="hidden" name="category_id" value="<?= (int)$category['id'] ?>"><input type="hidden" name="direction" value="<?= $direction ?>"><button class="btn btn-sm btn-outline-secondary" aria-label="<?= $label ?>" title="<?= $label ?>"><i class="bi bi-arrow-<?= $direction ?>" aria-hidden="true"></i></button></form>
<?php endforeach; ?>
<button class="btn btn-sm btn-outline-primary" type="button" data-create-project data-category="<?= (int)$category['id'] ?>" data-bs-toggle="modal" data-bs-target="#projectModal" title="เพิ่มโครงการในหมวดนี้" aria-label="เพิ่มโครงการในหมวดนี้"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
<?php if(!$group): ?><form action="../../actions/plan/budget_workspace.php" method="POST" data-confirm="ยืนยันลบหมวดหมู่ของชุดงบนี้?"><?= CSRF::generateTokenField() ?><input type="hidden" name="budget_scope" value="<?= $e($budgetScope) ?>"><input type="hidden" name="action" value="category_delete"><input type="hidden" name="category_id" value="<?= (int)$category['id'] ?>"><button class="btn btn-sm btn-outline-danger" aria-label="ลบหมวดหมู่" title="ลบหมวดหมู่"><i class="bi bi-trash" aria-hidden="true"></i></button></form><?php endif; ?>
</div><?php endif; ?></header>
<?php if($group): ?><div class="table-responsive"><table class="table budget-project-table ds-table"><caption class="visually-hidden"><?= $e($category['name'].' — '.$page_title) ?></caption>
<thead><tr><th scope="col" class="project-name-column">ชื่อโครงการ</th><th scope="col">แหล่งเงิน</th><th scope="col" class="text-end"><?= $isEstimated?'งบประมาณการ':'งบจัดสรร' ?></th><?php if(!$isEstimated): ?><th scope="col" class="text-end">ตัดงบแล้ว</th><th scope="col" class="text-end">คงเหลือ</th><?php endif; ?><?php if($canManage): ?><th scope="col" class="text-center">จัดการ</th><?php endif; ?></tr></thead>
<tbody>

<?php foreach($group as $parent):foreach([$parent,...$parent['sub_projects']] as $p):
$isParent=!$p['parent_id']&&!empty($p['sub_projects']);$budget=(float)$p[$field];$used=(float)$p['actual_amount'];$remaining=$budget-$used;
$payload=['id'=>(int)$p['id'],'name'=>$p['name'],'category_id'=>(int)$p['category_id'],'funding_source_id'=>$p['funding_source_id'],'other_funding_source'=>$p['other_funding_source'],'parent_id'=>$p['parent_id'],'start_date'=>$p['start_date'],'end_date'=>$p['end_date'],'budget_amount'=>$isParent?0:$budget,'return_max'=>$isEstimated?$budget:$remaining,'is_parent'=>$isParent];
?>
<tr class="budget-project-row <?= $isParent?'budget-parent-row':'' ?>" data-search="<?= $e(mb_strtolower($p['name'].' '.($p['funding_source_name']??''),'UTF-8')) ?>" data-family="<?= (int)$parent['id'] ?>">

<td class="project-name-column"><a class="<?= $p['parent_id']?'project-child-link':'' ?>" href="../../views/plan/budget_project.php?budget_scope=<?= $e($budgetScope) ?>&amp;id=<?= (int)$p['id'] ?>"><?= $e($p['name']) ?></a><?php if($isParent): ?><span class="project-note">รวม <?= count($p['sub_projects']) ?> โครงการย่อย</span><?php endif; ?><?php if($p['status']!=='active'): ?><span class="ds-status">ปิดโครงการ</span><?php endif; ?></td>
<td><?= $e($p['funding_source_name']??'ยังไม่ระบุ') ?></td><td class="text-end"><?= $money($budget) ?></td>
<?php if(!$isEstimated): ?><td class="text-end"><?= $money($used) ?></td><td class="text-end"><?= $money($remaining) ?></td><?php endif; ?>
<?php if($canManage): ?><td><div class="project-actions"><button class="btn btn-sm btn-outline-secondary" type="button" data-edit-project="<?= $e(json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG)) ?>" data-bs-toggle="modal" data-bs-target="#projectModal">แก้ไข</button>
<?php if(!$isParent&&$budget>0): ?><button class="btn btn-sm btn-outline-secondary" type="button" data-return-project="<?= $e(json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_HEX_TAG)) ?>" data-bs-toggle="modal" data-bs-target="#returnModal">คืนงบ</button><?php endif; ?>
<?php if(!$isParent&&$used<=0): ?><form action="../../actions/plan/budget_workspace.php" method="POST" data-confirm="ยืนยันลบโครงการของชุดงบนี้? งบที่ยังไม่ใช้จะคืนกองกลางเฉพาะชุดนี้"><?= CSRF::generateTokenField() ?><input type="hidden" name="budget_scope" value="<?= $e($budgetScope) ?>"><input type="hidden" name="action" value="project_delete"><input type="hidden" name="project_id" value="<?= (int)$p['id'] ?>"><button class="btn btn-sm btn-outline-danger" aria-label="ลบโครงการ" title="ลบโครงการ"><i class="bi bi-trash" aria-hidden="true"></i></button></form><?php endif; ?>
</div></td><?php endif; ?></tr>
<?php endforeach;endforeach; ?>
</tbody><tfoot><tr><th colspan="2" scope="row">รวม<?= $e($category['name']) ?></th><td class="text-end"><?= $money($groupTotal) ?></td><?php if(!$isEstimated): ?><td class="text-end"><?= $money($groupSpent) ?></td><td class="text-end"><?= $money($groupTotal-$groupSpent) ?></td><?php endif; ?><?php if($canManage): ?><td></td><?php endif; ?></tr></tfoot>
</table></div><?php endif; ?></section>
<?php endforeach; ?>
<?php if($emptyOnly): ?></details><?php endif; ?>
<?php endforeach; ?>
<?php if(!$categories): ?><div class="empty-state"><h2 class="h5">ยังไม่มีหมวดหมู่ใน<?= $e($page_title) ?></h2><p class="text-muted">เริ่มจากเพิ่มหมวดหมู่ แล้วสร้างโครงการของชุดงบนี้</p></div><?php endif; ?>
<div class="empty-state" id="budgetNoResults" hidden><h2 class="h5">ไม่พบโครงการที่ค้นหา</h2><p class="text-muted">ลองเปลี่ยนคำค้นหรือเลือกหมวดหมู่อื่น</p></div>

<?php if($premiumBudget): ?></section><?php endif; ?>
</main></div>
<?php if($canManage): ?>
<div class="modal fade budget-workspace-dialog ds" <?= $personalFont ?> id="projectModal" tabindex="-1" aria-labelledby="projectModalTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
<form action="../../actions/plan/budget_workspace.php" method="POST" enctype="multipart/form-data" id="workspaceProjectForm">
<?= CSRF::generateTokenField() ?><input type="hidden" name="budget_scope" value="<?= $e($budgetScope) ?>"><input type="hidden" name="action" value="project_create"><input type="hidden" name="project_id" value="">
<div class="modal-header"><h2 class="modal-title" id="projectModalTitle">เพิ่มโครงการ<?= $e($page_title) ?></h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button></div>
<div class="modal-body"><div class="row g-3">
<div class="col-12"><label for="workspaceName" class="form-label">ชื่อโครงการ <span class="text-danger">*</span></label><input id="workspaceName" placeholder="เช่น พัฒนาห้องปฏิบัติการ" name="name" class="form-control" required maxlength="255"></div>
<div class="col-md-6"><label for="workspaceCategory" class="form-label">หมวดหมู่ <span class="text-danger">*</span></label><select id="workspaceCategory" name="category_id" class="form-select" required><option value="">เลือกหมวดหมู่</option><?php foreach($categories as $category): ?><option value="<?= (int)$category['id'] ?>"><?= $e($category['name']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-6"><label for="workspaceParent" class="form-label">โครงการแม่</label><select id="workspaceParent" name="parent_id" class="form-select"><option value="">เป็นโครงการหลัก</option><?php foreach($parentOptions as $p): ?><option value="<?= (int)$p['id'] ?>" data-category="<?= (int)$p['category_id'] ?>" data-source="<?= (int)$p['funding_source_id'] ?>"><?= $e($p['name']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-6"><label for="workspaceSource" class="form-label">แหล่งเงิน</label><select id="workspaceSource" name="funding_source_id" class="form-select"><option value="">ยังไม่ระบุ — ยังไม่ตัดกองกลาง</option><?php foreach($sources as $source): ?><option value="<?= (int)$source['id'] ?>"><?= $e($source['name']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-6"><label for="workspaceAmount" class="form-label"><?= $isEstimated?'งบประมาณการ':'งบจัดสรร' ?> (บาท) <span class="text-danger">*</span></label><input id="workspaceAmount" placeholder="เช่น 25,000.00" name="budget_amount" class="form-control currency-input" inputmode="decimal" value="0.00" required aria-describedby="workspaceAmountHint"><div class="form-text" id="workspaceAmountHint">บันทึกเฉพาะ<?= $e($page_title) ?>ของโครงการนี้</div></div>
<div class="col-12"><label for="workspaceOther" class="form-label">รายละเอียดแหล่งเงินเพิ่มเติม</label><input id="workspaceOther" placeholder="เช่น เงินสนับสนุนจากหน่วยงาน" name="other_funding_source" class="form-control" maxlength="255"></div>
<div class="col-md-6"><label for="workspaceStart" class="form-label">วันที่เริ่มต้น</label><input id="workspaceStart" type="date" name="start_date" class="form-control"></div>
<div class="col-md-6"><label for="workspaceEnd" class="form-label">วันที่สิ้นสุด</label><input id="workspaceEnd" type="date" name="end_date" class="form-control"></div>
<div class="col-12"><label for="workspaceAttachment" class="form-label">เอกสารแนบ</label><input id="workspaceAttachment" type="file" name="attachment_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.gif"><div class="form-text">PDF หรือรูปภาพ ไม่เกิน 5 MB เว้นว่างเพื่อเก็บไฟล์เดิม</div></div>
</div></div><div class="modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">ยกเลิก</button><button class="btn btn-primary" type="submit">บันทึกโครงการ</button></div>
</form></div></div></div>
<div class="modal fade budget-workspace-dialog ds" <?= $personalFont ?> id="returnModal" tabindex="-1" aria-labelledby="returnModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form action="../../actions/plan/budget_workspace.php" method="POST" id="workspaceReturnForm">
<?= CSRF::generateTokenField() ?><input type="hidden" name="budget_scope" value="<?= $e($budgetScope) ?>"><input type="hidden" name="action" value="budget_return"><input type="hidden" name="project_id" value="">
<div class="modal-header"><h2 class="modal-title" id="returnModalTitle">คืน<?= $e($page_title) ?>เข้ากองกลาง</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button></div>
<div class="modal-body"><p id="returnProjectName" class="fw-semibold"></p><p class="text-muted">คืนได้ไม่เกิน <strong id="returnProjectMax"></strong> บาท</p><label class="form-label" for="workspaceReturnAmount">ยอดคืน (บาท)</label><input id="workspaceReturnAmount" placeholder="เช่น 500.00" name="return_amount" class="form-control currency-input" required inputmode="decimal"><label class="form-label mt-3" for="workspaceReturnReason">เหตุผล</label><textarea id="workspaceReturnReason" placeholder="เช่น วงเงินส่วนที่เหลือ" name="reason" class="form-control" rows="2"></textarea></div>
<div class="modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">ยกเลิก</button><button class="btn btn-primary" type="submit">ยืนยันคืนงบ</button></div>
</form></div></div></div>
<div class="modal fade budget-workspace-dialog ds" <?= $personalFont ?> id="categoryModal" tabindex="-1" aria-labelledby="categoryModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form action="../../actions/plan/budget_workspace.php" method="POST">
<?= CSRF::generateTokenField() ?><input type="hidden" name="budget_scope" value="<?= $e($budgetScope) ?>"><input type="hidden" name="action" value="category_add">
<div class="modal-header"><h2 class="modal-title" id="categoryModalTitle">เพิ่มหมวดหมู่<?= $e($page_title) ?></h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button></div>
<div class="modal-body"><label class="form-label" for="workspaceCategoryName">ชื่อหมวดหมู่</label><input class="form-control" id="workspaceCategoryName" placeholder="เช่น งบกิจกรรมนักศึกษา" name="name" maxlength="255" required><p class="form-text">หมวดนี้อยู่ในชุด<?= $e($page_title) ?>เท่านั้น</p></div>
<div class="modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">ยกเลิก</button><button class="btn btn-primary" type="submit">เพิ่มหมวดหมู่</button></div>
</form></div></div></div>
<div class="modal fade budget-workspace-dialog ds" <?= $personalFont ?> id="fundModal" tabindex="-1" aria-labelledby="fundModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form action="../../actions/plan/budget_workspace.php" method="POST">
<?= CSRF::generateTokenField() ?><input type="hidden" name="budget_scope" value="<?= $e($budgetScope) ?>"><input type="hidden" name="action" value="fund_add">
<div class="modal-header"><h2 class="modal-title" id="fundModalTitle">เพิ่มกองกลาง<?= $e($page_title) ?></h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button></div><div class="modal-body">
<label class="form-label" for="workspaceFundSource">แหล่งเงิน</label><select class="form-select" id="workspaceFundSource" name="funding_source_id" required><?php foreach($sources as $source): ?><option value="<?= (int)$source['id'] ?>"><?= $e($source['name']) ?></option><?php endforeach; ?></select>
<label class="form-label mt-3" for="workspaceFundAmount">จำนวนเงิน (บาท)</label><input class="form-control currency-input" id="workspaceFundAmount" placeholder="เช่น 50,000.00" name="fund_amount" required inputmode="decimal">
<label class="form-label mt-3" for="workspaceFundDescription">รายละเอียด</label><input class="form-control" id="workspaceFundDescription" placeholder="เช่น จัดสรรรอบแรก" name="description" maxlength="255" required></div>
<div class="modal-footer"><button class="btn btn-light" type="button" data-bs-dismiss="modal">ยกเลิก</button><button class="btn btn-primary" type="submit">เพิ่มเงินกองกลาง</button></div>
</form></div></div></div>
<?php endif; ?>
<?php if(!$workspaceReadOnly): ?>
<div class="modal fade budget-workspace-dialog ds" <?= $personalFont ?> id="fundHistoryModal" tabindex="-1" aria-labelledby="fundHistoryTitle" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
<div class="modal-header"><h2 class="modal-title" id="fundHistoryTitle">ประวัติกองกลาง<?= $e($page_title) ?></h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="ปิดหน้าต่าง"></button></div>
<div class="modal-body"><p id="workspaceHistoryStatus" role="status"></p><div class="table-responsive"><table class="table"><thead><tr><th>วันที่</th><th>รายการ</th><th>แหล่งเงิน</th><th class="text-end">จำนวนเงิน</th><th>จัดการ</th></tr></thead><tbody id="workspaceHistoryBody"></tbody></table></div></div>
</div></div></div>
<?php endif; ?>
<script src="../../assets/js/bootstrap.bundle.min.js"></script><script src="../../assets/js/currency-formatter.js"></script>
</body></html>
