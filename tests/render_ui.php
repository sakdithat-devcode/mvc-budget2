<?php
// Render existing test accounts in a read-only transaction. Never seed or mutate data.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$root = dirname(__DIR__);
$target = $argv[1] ?? '';
$role = $argv[2] ?? 'plan';
if (!preg_match('~^(views/[a-z_]+/[a-z_]+|auth/login)\.php$~D', $target)) throw new RuntimeException('Invalid preview target');
putenv('DB_NAME=mvc_budget_test');
session_start();
require $root.'/config/db.php';
$conn->begin_transaction(MYSQLI_TRANS_START_READ_ONLY);
if ($target !== 'auth/login.php') {
    $stmt = $conn->prepare('SELECT id,username,role FROM user WHERE username=? AND is_deleted=0');
    $name = 'test_'.$role; $stmt->bind_param('s',$name); $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if (!$user) throw new RuntimeException('Existing test account required');
    $settings = $conn->query('SELECT user_id FROM user_settings WHERE user_id='.(int)$user['id'])->fetch_assoc();
    if (!$settings) throw new RuntimeException('Settings must already exist; preview will not create them');
    $_SESSION['user_id']=(int)$user['id']; $_SESSION['username']=$user['username']; $_SESSION['role']=$user['role'];
    FiscalYear::syncSession($conn);
}
$_SERVER['REQUEST_METHOD']='GET'; $_SERVER['SCRIPT_NAME']='/'.$target; $_SERVER['HTTP_HOST']='127.0.0.1:8098';
$_GET['category_id']=1;
$_GET['budget_scope']=($argv[3]??'actual')==='estimated'?'estimated':'actual';
$first = Database::row($conn,'SELECT id FROM projects WHERE budget_scope=? AND is_deleted=0 AND fiscal_year_id=? ORDER BY id LIMIT 1',[$_GET['budget_scope'],(int)($_SESSION['fiscal_year_id']??0)]);
$_GET['id']=$first['id']??1;
if($target==='views/shared/operation_detail.php'){$_GET['id']=(int)(Database::row($conn,'SELECT id FROM operation_requests WHERE fiscal_year_id=? ORDER BY id LIMIT 1',[(int)($_SESSION['fiscal_year_id']??0)])['id']??0);}
chdir(dirname($root.'/'.$target));
ob_start(); require basename($target); $html=ob_get_clean();
$conn->rollback();
libxml_use_internal_errors(true);
$dom=new DOMDocument(); $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
$xpath=new DOMXPath($dom);
$errors=[];
foreach($xpath->query('//form[translate(@method,"post","POST")="POST"]') as $form) {
    if (!$xpath->query('.//input[@name="csrf_token"]',$form)->length) $errors[]='POST form missing CSRF: '.$form->getAttribute('action');
    if(str_contains($form->getAttribute('onsubmit'),'<input')) $errors[]='Markup inside onsubmit';
}
foreach($xpath->query('//*[@id]') as $el) {
    $id=$el->getAttribute('id');
    if(isset($ids[$id])) $errors[]='Duplicate id: '.$id;
    $ids[$id]=true;
}
$scripts=[];foreach($xpath->query('//script[not(@src)]') as $script)$scripts[]=$script->textContent;
echo json_encode(['html'=>base64_encode($html),'scripts'=>$scripts,'errors'=>$errors],JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
