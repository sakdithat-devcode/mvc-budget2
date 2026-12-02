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

$concepts = ['a' => 'Premium Minimal', 'b' => 'Enterprise Finance', 'c' => 'Precision SaaS'];
$concept = $_GET['concept'] ?? 'a';
if (!is_string($concept) || !isset($concepts[$concept])) {
    http_response_code(404);
    exit;
}
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= htmlspecialchars($concepts[$concept], ENT_QUOTES, 'UTF-8') ?> · MVC Budget Prototype</title>
    <link rel="stylesheet" href="../assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="../assets/css/design-system.css?v=b1">
    <link rel="stylesheet" href="../assets/css/design/concepts.css?v=b1">
    <script src="../assets/js/bootstrap.bundle.min.js" defer></script>
    <script src="../assets/js/fintech-concepts.js" defer></script>
</head>
<body class="ds concept-<?= $concept ?>">
<a class="visually-hidden-focusable concept-skip" href="#workspace">ข้ามไปเนื้อหา</a>
<div class="concept-shell">
    <aside class="concept-sidebar offcanvas-md offcanvas-start" id="conceptSidebar" tabindex="-1" aria-label="เมนูต้นแบบ">
        <div class="concept-brand">
            <svg viewBox="0 0 32 32" width="32" height="32" aria-hidden="true"><rect width="32" height="32" rx="8" fill="currentColor"/><path d="M8 22V11h3l5 6 5-6h3v11h-3v-7l-5 6-5-6v7z" fill="white"/></svg>
            <span>MVC Budget</span><button type="button" class="btn-close d-md-none ms-auto" data-bs-dismiss="offcanvas" data-bs-target="#conceptSidebar" aria-label="ปิดเมนู"></button>
        </div>
        <nav class="concept-nav" aria-label="งาน">
            <button type="button" data-workspace="tracking" aria-current="page"><span>ติดตามรายการ</span></button>
            <button type="button" data-workspace="operations"><span>งานโครงการ</span></button>
            <button type="button" data-workspace="budget"><span>งบจริง</span></button>
        </nav>
        <div class="concept-versions" aria-label="แนวทางออกแบบ">
        <p>เปรียบเทียบแนวทาง</p>
        <?php foreach($concepts as $key => $label): ?>
            <a href="?concept=<?= $key ?>" <?= $key === $concept ? 'aria-current="page"' : '' ?>><span><?= strtoupper($key) ?></span> <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></a>
        <?php endforeach; ?>
        </div>
    </aside>
    <div class="concept-body">
        <header class="concept-topbar">
            <button class="btn btn-outline-secondary ds-icon-button d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#conceptSidebar" aria-controls="conceptSidebar" aria-label="เปิดเมนู">☰</button>
            <nav class="concept-breadcrumb" aria-label="ตำแหน่งหน้า"><span>MVC Budget</span><span aria-hidden="true">/</span><span aria-current="page" id="previewCrumb">ติดตามรายการ</span></nav>
            <span class="concept-demo-label">ข้อมูลทดสอบ</span>
        </header>
        <main id="workspace" class="concept-main">
            <header class="concept-heading">
                <div><h1 id="previewTitle" class="ds-page-title">ติดตามรายการ</h1><p id="previewSubtitle">ตรวจยอดและสถานะก่อนเปิดรายละเอียด</p></div>
                <button class="btn btn-primary" type="button" id="previewCreate">สร้างรายการ</button>
            </header>
            <section class="concept-finance" aria-label="สรุปยอดเงินตัวอย่าง">
                <div class="concept-hero">
                    <span>ยอดโครงการคงเหลือ</span><strong id="previewBalance" class="ds-money">—</strong>
                    <div class="concept-meter" aria-hidden="true"><span id="previewMeter"></span></div>
                    <small id="previewUtilization"></small>
                </div>
                <dl class="concept-kpis">
                    <div><dt>จัดสรรแล้ว</dt><dd id="previewAllocated" class="ds-money">—</dd></div>
                    <div><dt>ตัดงบแล้ว</dt><dd id="previewReserved" class="ds-money">—</dd></div>
                    <div><dt>จ่ายแล้ว</dt><dd id="previewPaid" class="ds-money">—</dd></div>
                </dl>
            </section>
            <div class="concept-workarea">
                <section class="concept-list" aria-labelledby="previewListTitle">
                    <div class="concept-list-heading"><h2 class="ds-section-title" id="previewListTitle">รายการเบิกจ่าย</h2><span id="previewCount" class="ds-caption" aria-live="polite"></span></div>
                    <form class="concept-filters" id="previewFilters" role="search">
                        <div><label for="previewSearch" class="visually-hidden">ค้นหารายการหรือโครงการ</label><input class="form-control" id="previewSearch" type="search" placeholder="ค้นหารายการหรือโครงการ"></div>
                        <div><label for="previewStatus" class="visually-hidden">สถานะ</label><select id="previewStatus" class="form-select"><option value="">ทุกสถานะ</option><option value="supply">รอพัสดุ</option><option value="plan">รอตัดงบ</option><option value="finance">รอโอน</option><option value="done">เสร็จสิ้น</option></select></div>
                        <button class="btn ds-ghost" type="reset">ล้างตัวกรอง</button>
                    </form>
                    <div class="concept-table-wrap">
                        <table class="table ds-table concept-table mb-0">
                            <thead><tr><th scope="col">รายการ</th><th scope="col">สถานะ</th><th scope="col" class="ds-numeric">ยอดรายการ</th><th scope="col"><span class="visually-hidden">คำสั่ง</span></th></tr></thead>
                            <tbody id="previewRecords"></tbody>
                        </table>
                    </div>
                    <div id="previewEmpty" class="ds-state" hidden><strong>ไม่พบรายการ</strong><p class="ds-caption mb-0">เปลี่ยนคำค้นหรือล้างตัวกรองเพื่อดูรายการทั้งหมด</p></div>
                    <nav class="concept-pagination" aria-label="หน้ารายการ">
                        <span id="previewPageLabel" class="ds-caption"></span>
                        <button class="btn btn-sm btn-outline-secondary" type="button" id="previewPrev">ก่อนหน้า</button>
                        <button class="btn btn-sm btn-outline-secondary" type="button" id="previewNext">ถัดไป</button>
                    </nav>
                </section>
                <aside class="concept-inspector" aria-labelledby="previewInspectorTitle">
                    <h2 id="previewInspectorTitle" class="ds-section-title">รายละเอียดรายการ</h2>
                    <div id="previewInspector" aria-live="polite"><p class="ds-caption">เลือกรายการเพื่อดูยอดและสถานะ</p></div>
                </aside>
            </div>
            <p class="ds-caption mt-3" id="previewFeedback" role="status"></p>
        </main>
    </div>
</div>
<div class="modal fade" id="previewModal" tabindex="-1" aria-labelledby="previewModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
        <div class="modal-header"><h2 id="previewModalTitle" class="modal-title ds-section-title">สร้างรายการ</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="ปิด"></button></div>
        <form id="previewForm" class="concept-dialog-form">
            <div class="modal-body ds-flow">
                <div><label class="form-label" for="previewName">ชื่อรายการ</label><input class="form-control" id="previewName" required maxlength="80" placeholder="เช่น วัสดุสำนักงาน"></div>
                <div><label class="form-label" for="previewProject">โครงการ</label><select class="form-select" id="previewProject" required><option value="">เลือกโครงการ</option><option>พัฒนาห้องปฏิบัติการ</option><option>บริการวิชาการ</option><option>กิจกรรมนักศึกษา</option></select></div>
                <div><label class="form-label" for="previewAmount">วงเงิน (บาท)</label><input class="form-control" type="number" id="previewAmount" step=".01" min=".01" max="999999999" required placeholder="เช่น 1200.00"></div>
                <div><label class="form-label" for="previewRoute">ประเภท</label><select class="form-select" id="previewRoute" required><option value="procurement">จัดซื้อ</option><option value="direct">จ่ายตรง</option></select></div>
                <p class="ds-caption mb-0">บันทึกเฉพาะในหน้าต้นแบบ ค่าจะกลับเป็นตัวอย่างเดิมเมื่อโหลดหน้าใหม่</p>
            </div>
            <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">ยกเลิก</button><button class="btn btn-primary" type="submit">บันทึกตัวอย่าง</button></div>
        </form>
    </div></div>
</div>
<div class="modal fade" id="previewDetails" tabindex="-1" aria-labelledby="previewDetailsTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 id="previewDetailsTitle" class="modal-title ds-section-title">รายละเอียดรายการ</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="ปิด"></button></div>
        <div id="previewDetailsBody" class="modal-body"></div>
    </div></div>
</div>
</body>
</html>
