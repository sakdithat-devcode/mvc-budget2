<?php
$previewConfig = require __DIR__ . '/../config/database.php';
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
    || $previewConfig['database'] !== 'mvc_budget_test') {
    http_response_code(404);
    exit;
}
unset($previewConfig);
session_start();
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/Auth.php';
Auth::requireRole('admin');
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Design System | MVC Budget</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/design-system.css?v=b1">
    <link rel="stylesheet" href="../assets/css/design/showcase.css?v=b1">
    <script src="../assets/js/bootstrap.bundle.min.js" defer></script>
    <script src="../assets/js/currency-formatter.js" defer></script>
    <script src="../assets/js/design-showcase.js" defer></script>
</head>
<body class="ds">
<main class="ds-showcase ds-flow">
    <header class="ds-showcase-header">
        <div><h1 class="ds-page-title mb-2">MVC Budget Design System</h1><p class="ds-caption mb-0">พื้นที่พัฒนา · ยอดและรายการในหน้านี้เป็นข้อมูลทดสอบ</p></div>
        <button class="btn btn-outline-secondary" id="previewTheme" type="button" aria-pressed="false">โหมดมืด</button>
    </header>
    <nav class="ds-actions ds-showcase-nav" aria-label="หัวข้อ">
        <a href="#foundations">สีและตัวอักษร</a><a href="#controls">ปุ่มและฟอร์ม</a><a href="#data">รายการและยอดเงิน</a><a href="#feedback">ข้อความและสถานะ</a>
    </nav>

    <section id="foundations" class="ds-panel ds-flow" aria-labelledby="foundations-title">
        <h2 class="ds-section-title" id="foundations-title">สีและตัวอักษร</h2>
        <ul class="ds-palette">
        <?php foreach(['navy'=>'Navy','indigo'=>'Indigo','indigo-hover'=>'Accent hover','background'=>'Background','surface'=>'Surface','border'=>'Border','text'=>'Text','secondary'=>'Secondary','success'=>'Success','warning'=>'Warning','danger'=>'Danger','info'=>'Information'] as $color=>$label): ?>
            <li><span aria-hidden="true" style="--swatch:var(--ds-<?= $color ?>)"></span><small><?= $label ?></small></li>
        <?php endforeach; ?>
        </ul>
        <div class="ds-type-samples">
            <p class="ds-page-title mb-0">งบประมาณประจำปี</p><p class="ds-section-title mb-0">Financial overview</p>
            <p class="mb-0">IBM Plex Sans Thai และ Inter</p><p class="ds-caption mb-0">ข้อมูลอ้างอิงสำหรับเจ้าหน้าที่</p>
            <p class="ds-money mb-0">฿123,456,789.00</p>
        </div>
    </section>

    <section id="controls" class="ds-panel ds-flow" aria-labelledby="controls-title">
        <h2 class="ds-section-title" id="controls-title">ปุ่มและฟอร์ม</h2>
        <div class="ds-actions">
            <button type="button" class="btn btn-primary" data-preview-message="เลือกปุ่มหลัก">ปุ่มหลัก</button>
            <button type="button" class="btn btn-secondary" data-preview-message="เลือกปุ่มรอง">ปุ่มรอง</button>
            <button type="button" class="btn btn-outline-secondary" data-preview-message="เลือกปุ่มเส้นขอบ">เส้นขอบ</button>
            <button type="button" class="btn ds-ghost" data-preview-message="เลือกปุ่มข้อความ">ข้อความ</button>
            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#previewConfirm">ยืนยันการลบ</button>
            <button type="button" class="btn btn-outline-secondary ds-icon-button" aria-label="ดูข้อความตัวอย่าง" data-preview-message="กดปุ่มไอคอน">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8v1"/></svg>
            </button>
            <button type="button" class="btn btn-secondary" disabled>ปิดใช้งาน</button>
            <button type="button" class="btn btn-secondary" disabled aria-busy="true"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span> กำลังบันทึก</button>
        </div>
        <form id="previewForm" class="ds-flow">
            <div class="ds-grid">
                <div><label class="form-label" for="previewName">ชื่อรายการ <span class="ds-required" aria-hidden="true">*</span></label><input id="previewName" class="form-control" required placeholder="เช่น อุปกรณ์สำนักงาน" aria-describedby="previewNameError"><div class="invalid-feedback" id="previewNameError">กรุณากรอกชื่อรายการ</div></div>
                <div><label class="form-label" for="previewNumber">จำนวน</label><input id="previewNumber" class="form-control" type="number" min="1" placeholder="เช่น 12"></div>
                <div><label class="form-label" for="previewCurrency">วงเงิน (บาท)</label><input id="previewCurrency" class="form-control currency-input" inputmode="decimal" placeholder="เช่น 1,500.00" aria-describedby="previewCurrencyHelp"><div class="form-text" id="previewCurrencyHelp">ระบุได้ถึง 2 ตำแหน่งทศนิยม</div></div>
                <div><label class="form-label" for="previewSelect">ชุดงบ</label><select id="previewSelect" class="form-select"><option value="">เลือกชุดงบ</option><option>งบจริง</option><option>งบรายได้</option></select></div>
                <div><label class="form-label" for="previewDate">วันที่</label><input id="previewDate" class="form-control" type="date"></div>
                <div><label class="form-label" for="previewNotes">หมายเหตุ</label><textarea id="previewNotes" class="form-control" rows="2" placeholder="ระบุรายละเอียดเพิ่มเติม"></textarea></div>
            </div>
            <fieldset class="ds-actions"><legend class="ds-caption">ตัวเลือก</legend>
                <div class="form-check"><input class="form-check-input" id="previewCheck" type="checkbox"><label class="form-check-label" for="previewCheck">รวมรายการที่ปิดแล้ว</label></div>
                <div class="form-check"><input class="form-check-input" id="previewRadio" type="radio" name="previewRoute"><label class="form-check-label" for="previewRadio">จัดซื้อ</label></div>
                <div class="form-check"><input class="form-check-input" id="previewRadio2" type="radio" name="previewRoute"><label class="form-check-label" for="previewRadio2">จ่ายตรง</label></div>
                <div class="form-check form-switch"><input class="form-check-input" id="previewSwitch" type="checkbox" role="switch"><label class="form-check-label" for="previewSwitch">แจ้งเตือน</label></div>
            </fieldset>
            <button type="submit" class="btn btn-primary">ทดสอบการตรวจฟอร์ม</button>
        </form>
    </section>

    <section id="data" class="ds-panel ds-flow" aria-labelledby="data-title">
        <h2 class="ds-section-title" id="data-title">รายการและยอดเงิน</h2>
        <dl class="ds-grid">
            <div class="ds-kpi"><dt>วงเงินที่ขอ</dt><dd class="ds-money">฿45,000.00</dd></div>
            <div class="ds-kpi"><dt>ตัดงบแล้ว</dt><dd class="ds-money">฿18,750.50</dd></div>
            <div class="ds-kpi"><dt>รอโอน</dt><dd class="ds-money">฿6,440.00</dd></div>
        </dl>
        <div class="ds-actions" aria-label="ตัวอย่างสถานะ">
            <span class="ds-status" data-tone="warning">รอตัดงบ</span><span class="ds-status" data-tone="info">รอโอน</span>
            <span class="ds-status" data-tone="success">เสร็จสิ้น</span><span class="ds-status" data-tone="danger">ยกเลิก</span>
        </div>
        <p class="ds-caption mb-2">ความก้าวหน้าโครงการ 60%</p>
        <div class="progress" role="progressbar" aria-label="ความก้าวหน้าโครงการตัวอย่าง" aria-valuenow="60" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:60%"></div></div>
        <div class="ds-filter">
            <div><label class="form-label" for="previewSearch">ค้นหา</label><input class="form-control" type="search" id="previewSearch" placeholder="ค้นหาชื่อรายการ"></div>
            <div><label class="form-label" for="previewStatus">สถานะ</label><select class="form-select" id="previewStatus"><option value="">ทุกสถานะ</option><option value="warning">รอตัดงบ</option><option value="success">เสร็จสิ้น</option></select></div>
        </div>
        <div class="table-responsive" tabindex="0" role="region" aria-label="ตารางรายการทดสอบ">
            <table class="table ds-table align-middle mb-0">
                <thead><tr><th scope="col">รายการ</th><th scope="col">สถานะ</th><th scope="col" class="ds-numeric">ยอด (บาท)</th><th scope="col">คำสั่ง</th></tr></thead>
                <tbody id="previewRows">
                <?php foreach([['วัสดุสำนักงาน','warning','รอตัดงบ','12,500.00'],['ค่าอาหารประชุม','success','เสร็จสิ้น','2,650.50'],['อุปกรณ์โครงการ','warning','รอตัดงบ','6,440.00'],['ค่าตอบแทนวิทยากร','success','เสร็จสิ้น','8,250.00']] as [$name,$tone,$status,$amount]): ?>
                    <tr data-tone="<?= $tone ?>"><th scope="row"><?= $name ?></th><td><span class="ds-status" data-tone="<?= $tone ?>"><?= $status ?></span></td><td class="ds-numeric"><?= $amount ?></td><td><div class="dropdown"><button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-label="คำสั่งสำหรับ <?= $name ?>">คำสั่ง</button><ul class="dropdown-menu"><li><button class="dropdown-item" type="button" data-preview-message="<?= $name ?> · ฿<?= $amount ?>">ดูยอดทดสอบ</button></li></ul></div></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p id="previewNoRows" class="ds-state" hidden>ไม่พบรายการที่ตรงกับตัวกรอง</p>
        <nav aria-label="หน้ารายการตัวอย่าง">
            <ul class="pagination ds-pagination mb-0">
                <li class="page-item"><button class="page-link" type="button" data-preview-page="1">1</button></li>
                <li class="page-item"><button class="page-link" type="button" data-preview-page="2">2</button></li>
            </ul>
        </nav>
    </section>

    <section id="feedback" class="ds-panel ds-flow" aria-labelledby="feedback-title">
        <h2 class="ds-section-title" id="feedback-title">ข้อความและสถานะ</h2>
        <div class="ds-actions">
            <button type="button" class="btn btn-primary" data-preview-message="บันทึกข้อมูลทดสอบสำเร็จ">แสดง Toast</button>
            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="tooltip" data-bs-custom-class="ds-tooltip" data-bs-title="คำอธิบายสำหรับการทดสอบ">ดู Tooltip</button>
        </div>
        <div class="alert alert-info" role="status">ข้อมูลตัวอย่างสำหรับตรวจการแสดงผล</div>
        <div class="ds-grid">
            <div class="ds-state border"><p class="mb-0">ยังไม่มีรายการ</p></div>
            <div class="ds-state border" aria-busy="true"><span class="ds-caption">กำลังโหลดตัวอย่าง</span><span class="ds-skeleton mt-2" aria-hidden="true"></span></div>
            <div class="ds-state alert-danger"><p class="mb-0">โหลดรายการตัวอย่างไม่สำเร็จ</p></div>
        </div>
    </section>
</main>
<div class="modal fade" id="previewConfirm" tabindex="-1" aria-labelledby="previewConfirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title ds-section-title" id="previewConfirmTitle">ยืนยันการลบตัวอย่าง</h2><button class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button></div>
        <div class="modal-body">การยืนยันนี้จะแสดงข้อความในหน้า Preview เท่านั้น</div>
        <div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button><button class="btn btn-danger" data-bs-dismiss="modal" data-preview-message="ยืนยันการลบตัวอย่างแล้ว">ยืนยัน</button></div>
    </div></div>
</div>
<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div class="toast" data-bs-delay="3500" role="status" aria-live="polite" aria-atomic="true">
        <div class="toast-header"><strong class="me-auto">ผลการทดสอบ</strong><button class="btn-close" data-bs-dismiss="toast" aria-label="ปิด"></button></div>
        <div class="toast-body" id="previewMessage"></div>
    </div>
</div>
</body>
</html>
