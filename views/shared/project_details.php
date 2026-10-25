<?php
if(session_status()===PHP_SESSION_NONE)session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
Auth::requireRole(['admin','director','plan','supply','finance']);
$p=Database::row($conn,"SELECT budget_scope FROM projects WHERE id=? AND fiscal_year_id=? AND is_deleted=0 AND budget_scope IN('actual','income')",[(int)($_GET['id']??0),Database::yearId()]);
if(!$p){http_response_code(404);exit('ไม่พบโครงการในปีที่เลือก');}
$_GET['budget_scope']=$p['budget_scope'];
require __DIR__.'/../plan/budget_project.php';
