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
$roles = ['admin'=>'ผู้ดูแลระบบ','director'=>'ผู้บริหาร','plan'=>'งานแผน','finance'=>'การเงิน','supply'=>'พัสดุ'];
Auth::requireRole(array_keys($roles));
$role = $_SESSION['role'];
$name = (string)($_SESSION['username'] ?? $role);
$escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$roleLinks = [
    'admin'=>[['users','ผู้ใช้','admin/users.php'],['settings','ตั้งค่าระบบ','admin/settings.php']],
    'director'=>[['chart','แดชบอร์ด','director/index_director.php'],['history','บันทึกการทำงาน','director/audit_log.php']],
    'plan'=>[['cut','ตัดงบประมาณ','shared/operations.php?stage=plan_cut'],['wallet','งบจริง','plan/manage_actual.php'],['bank','งบรายได้','plan/manage_income.php']],
    'finance'=>[['bank','รายการรอโอน','shared/operations.php?owner=payable'],['wallet','จัดการรายรับ','finance/manage_incomes.php']],
    'supply'=>[['box','คิวจัดซื้อ','supply/purchases.php'],['history','เคลียร์เงินยืม','supply/borrows_clear.php']]
];
$icons = [
    'rail'=>'<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16"/>',
    'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>',
    'ledger'=>'<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 8h6m-6 4h6m-6 4h3"/>',
    'projects'=>'<path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/>',
    'wallet'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M15 10h6m-5 4h1"/>',
    'bank'=>'<path d="m3 9 9-5 9 5M4 20h16M6 11v6m6-6v6m6-6v6"/>',
    'users'=>'<circle cx="9" cy="8" r="3"/><path d="M3 19a6 6 0 0 1 12 0m1-14a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5"/>',
    'settings'=>'<path d="M5 7h14M5 12h14M5 17h14"/><circle cx="9" cy="7" r="2" fill="currentColor"/><circle cx="15" cy="12" r="2" fill="currentColor"/><circle cx="10" cy="17" r="2" fill="currentColor"/>',
    'chart'=>'<path d="M4 4v16h16M8 16v-5m4 5V7m4 9v-7"/>',
    'history'=>'<circle cx="12" cy="12" r="8"/><path d="M12 8v5l3 2"/>',
    'cut'=>'<circle cx="6" cy="7" r="3"/><circle cx="6" cy="17" r="3"/><path d="m8.5 8.5 11 9m-11-2 11-9"/>',
    'box'=>'<path d="m3 8 9-4 9 4v9l-9 4-9-4Zm0 0 9 4 9-4m-9 4v9"/>',
    'search'=>'<circle cx="10.5" cy="10.5" r="5.5"/><path d="m15 15 4 4"/>',
    'left'=>'<path d="m14 6-6 6 6 6"/>',
    'right'=>'<path d="m10 6 6 6-6 6"/>',
    'close'=>'<path d="m6 6 12 12M18 6 6 18"/>',
    'moon'=>'<path d="M20 15a8 8 0 0 1-11-11 8 8 0 1 0 11 11Z"/>',
    'dots'=>'<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>'
];
$icon = static fn (string $key): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.$icons[$key].'</svg>';
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ติดตามรายการ · Concept D · MVC Budget</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/design-system.css">
    <link rel="stylesheet" href="../assets/css/design/tracking-d.css?v=b2">
    <script src="../assets/js/bootstrap.bundle.min.js" defer></script>
    <script src="../assets/js/tracking-d.js?v=b2" defer></script>
</head>
<body class="ds ledger">
<a class="visually-hidden-focusable ledger-skip" href="#ledger-main">ข้ามไปเนื้อหา</a>
<div class="ledger-dev" aria-label="เครื่องมือสำหรับตรวจต้นแบบ">
    <strong>Concept D</strong><span class="ledger-dev-demo">ข้อมูลทดสอบ</span>
    <?php if($role==='admin'): ?><nav aria-label="ดูแนวทางก่อนหน้า">
        <a href="fintech-concepts.php?concept=a">A</a><a href="fintech-concepts.php?concept=b">B</a><a href="fintech-concepts.php?concept=c">C</a>
    </nav><?php endif; ?>
</div>
<div class="ledger-shell">
    <aside class="ledger-sidebar offcanvas-md offcanvas-start" id="ledgerSidebar" tabindex="-1" aria-label="เมนูหลัก">
        <div class="ledger-brand">
            <span class="ledger-symbol" aria-hidden="true"><svg viewBox="0 0 32 32" fill="none"><path fill="currentColor" d="M8 5h15l4 4v18H8z"/><path d="M12 23v-8l4 4 6-8v12M23 5v5h4" stroke="var(--ledger-logo)" stroke-width="1.7" stroke-linejoin="round"/></svg></span>
            <span class="ledger-sidebar-label"><strong>MVC Budget</strong><small>ระบบบริหารงบประมาณ</small></span>
            <button type="button" class="ledger-icon ledger-drawer-close d-md-none" data-bs-dismiss="offcanvas" data-bs-target="#ledgerSidebar" aria-label="ปิดเมนู"><?= $icon('close') ?></button>
        </div>
        <nav class="ledger-nav" aria-label="งานของฉัน">
            <span class="ledger-nav-heading">งานของฉัน</span>
            <a href="tracking-d.php" aria-current="page" aria-label="ติดตามรายการ" title="ติดตามรายการ"><?= $icon('ledger') ?><span class="ledger-sidebar-label">ติดตามรายการ</span></a>
            <a href="../views/shared/operations.php" aria-label="งานโครงการ" title="งานโครงการ"><?= $icon('projects') ?><span class="ledger-sidebar-label">งานโครงการ</span></a>
            <span class="ledger-nav-heading ledger-role-group"><?= $escape($roles[$role]) ?></span>
            <?php foreach($roleLinks[$role] as [$glyph,$label,$href]): ?>
            <a href="../views/<?= $escape($href) ?>" aria-label="<?= $escape($label) ?>" title="<?= $escape($label) ?>"><?= $icon($glyph) ?><span class="ledger-sidebar-label"><?= $escape($label) ?></span></a>
            <?php endforeach; ?>
        </nav>
        <a class="ledger-profile" href="../views/settings/index_setting.php" aria-label="ตั้งค่าส่วนตัว" title="ตั้งค่าส่วนตัว">
            <span class="ledger-avatar" aria-hidden="true"><?= $escape(mb_strtoupper(mb_substr($name,0,1))) ?></span>
            <span class="ledger-sidebar-label"><strong><?= $escape($name) ?></strong><small><?= $escape($roles[$role]) ?></small></span>
        </a>
    </aside>
    <div class="ledger-body">
        <header class="ledger-top">
            <button class="ledger-icon d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#ledgerSidebar" aria-label="เปิดเมนู"><?= $icon('menu') ?></button>
            <button class="ledger-icon d-none d-md-inline-grid" id="ledgerCollapse" type="button" aria-controls="ledgerSidebar" aria-expanded="true" aria-label="ย่อเมนู" title="ย่อเมนู"><?= $icon('rail') ?></button>
            <nav class="ledger-crumb" aria-label="ตำแหน่งหน้า"><span>การเบิกจ่าย</span><span aria-hidden="true"><?= $icon('right') ?></span><span aria-current="page">ติดตามรายการ</span></nav>
            <button class="ledger-icon ledger-theme" type="button" id="ledgerTheme" aria-label="โหมดมืด" title="โหมดมืด" aria-pressed="false"><?= $icon('moon') ?></button>
        </header>
        <main id="ledger-main" class="ledger-main" tabindex="-1">
            <header class="ledger-heading">
                <h1>ติดตามรายการ</h1>
                <span>ปีงบประมาณ 2570</span>
            </header>
            <section class="ledger-summary" aria-label="สรุปงบจริงตัวอย่าง">
                <div class="ledger-balance">
                    <span>งบโครงการคงเหลือ</span>
                    <strong data-metric="balance" class="ledger-money"></strong>
                </div>
                <dl class="ledger-metrics">
                    <div><dt>จัดสรรแล้ว</dt><dd data-metric="allocated" class="ledger-money"></dd></div>
                    <div><dt>ตัดงบแล้ว</dt><dd data-metric="reserved" class="ledger-money"></dd></div>
                    <div><dt>จ่ายแล้ว</dt><dd data-metric="paid" class="ledger-money"></dd></div>
                </dl>
                <div class="ledger-utilization">
                    <div id="ledgerTrack" class="ledger-track" role="progressbar" aria-label="สัดส่วนวงเงินที่ตัดจากยอดจัดสรร" aria-valuemin="0" aria-valuemax="100"><span></span></div>
                    <p><span id="ledgerUsage"></span><span class="ledger-track-key">ของยอดจัดสรร</span></p>
                </div>
            </section>
            <section class="ledger-register" aria-labelledby="ledger-register-title">
                <div class="ledger-register-head"><h2 id="ledger-register-title">รายการเบิกจ่าย</h2><span id="ledgerTotal" aria-live="polite"></span></div>
                <nav class="ledger-tabs" aria-label="กรองตามสถานะ เลื่อนเพื่อดูตัวเลือกทั้งหมด" id="ledgerTabs"></nav>
                <div class="ledger-filters">
                    <label class="ledger-search"><?= $icon('search') ?><span class="visually-hidden">ค้นหารายการ</span><input id="ledgerSearch" type="search" placeholder="ค้นหาชื่อ โครงการ หรือรหัสรายการ"></label>
                    <label class="ledger-select"><span class="visually-hidden">ประเภทรายการ</span><select id="ledgerType"><option value="">ทุกประเภท</option><option value="purchase">จัดซื้อ</option><option value="borrow">เงินยืม</option><option value="borrow_trip">เงินยืมไปราชการ</option><option value="borrow_project">เงินยืมโครงการ</option></select></label>
                </div>
                <table class="ledger-table">
                    <thead><tr><th scope="col">รายการ / โครงการ</th><th scope="col">สถานะ</th><th scope="col">อัปเดตล่าสุด</th><th scope="col" class="ledger-amount">ยอดรายการ</th><th scope="col"><span class="visually-hidden">คำสั่ง</span></th></tr></thead>
                    <tbody id="ledgerRows"></tbody>
                </table>
                <div class="ledger-empty" id="ledgerEmpty" hidden><strong>ไม่พบรายการ</strong><p>เปลี่ยนคำค้นหาหรือล้างตัวกรอง</p><button type="button" class="ledger-button" id="ledgerClear">ล้างตัวกรอง</button></div>
                <nav class="ledger-pager" aria-label="หน้ารายการ"><span id="ledgerRange" aria-live="polite"></span><div class="ledger-page-controls"><button class="ledger-icon" type="button" id="ledgerPrev" aria-label="หน้าก่อนหน้า"><?= $icon('left') ?></button><span id="ledgerPage"></span><button class="ledger-icon" type="button" id="ledgerNext" aria-label="หน้าถัดไป"><?= $icon('right') ?></button></div></nav>
            </section>
        </main>
    </div>
</div>
<template id="ledgerDots"><?= $icon('dots') ?></template>
<dialog class="ledger-detail" id="ledgerDetail" aria-labelledby="ledger-detail-title">
    <div class="ledger-detail-top"><span id="ledgerDetailRef"></span><button class="ledger-icon" type="button" id="ledgerClose" aria-label="ปิดรายละเอียด" title="ปิดรายละเอียด" autofocus><?= $icon('close') ?></button></div>
    <div class="ledger-detail-body">
        <h2 id="ledger-detail-title"></h2>
        <div id="ledgerDetailStatus"></div>
        <section class="ledger-detail-amount"><span>ยอดรายการ</span><strong class="ledger-money" id="ledgerDetailAmount"></strong></section>
        <section class="ledger-detail-group"><h3>ข้อมูลรายการ</h3><dl id="ledgerDetailFields"></dl></section>
        <section class="ledger-detail-group"><h3>ข้อมูลโครงการ</h3><dl id="ledgerDetailProject"></dl></section>
    </div>
</dialog>
</body>
</html>
