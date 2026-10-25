<?php
session_start();
require_once __DIR__.'/../../config/db.php';
require_once __DIR__.'/../../helpers/Auth.php';
require_once __DIR__.'/../../helpers/Database.php';
Auth::requireRole('plan');
$action=$_POST['action']??'';$id=(int)($_POST['category_id']??0);
if(!in_array($action,['up','down'],true)) throw new InvalidArgumentException('ทิศทางไม่ถูกต้อง');
Database::atomic($conn,function() use($conn,$id,$action) {
    $rows=Database::rows($conn,'SELECT id FROM budget_categories WHERE is_deleted=0 ORDER BY sort_order,id FOR UPDATE');
    $ids=array_map('intval',array_column($rows,'id'));$index=array_search($id,$ids,true);
    if($index===false) throw new RuntimeException('ไม่พบหมวดหมู่');
    $other=$index+($action==='up'?-1:1);
    if(isset($ids[$other])) {[$ids[$index],$ids[$other]]=[$ids[$other],$ids[$index]];foreach($ids as $i=>$category) Database::statement($conn,'UPDATE budget_categories SET sort_order=? WHERE id=?',[$i+1,$category]);}
});
header('Content-Type: application/json; charset=utf-8');echo json_encode(['status'=>'success']);