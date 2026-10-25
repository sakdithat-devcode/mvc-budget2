<?php
session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../controllers/FiscalYearController.php';
Auth::requireRole(['plan','admin']);
(new FiscalYearController($conn))->change('activate',(int)($_POST['fiscal_year_id']??0),(int)$_SESSION['user_id']);
$_SESSION['success']='บันทึกปีงบประมาณเรียบร้อยแล้ว';
header('Location: '.Request::back('../../index.php'));exit;