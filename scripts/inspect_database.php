<?php
if(PHP_SAPI!=='cli') {http_response_code(404);exit;}
require_once __DIR__.'/../config/db.php';
$table=$argv[1]??null;
$tables=array_column($conn->query('SHOW TABLES')->fetch_all(MYSQLI_NUM),0);
if($table===null) {echo implode(PHP_EOL,$tables).PHP_EOL;exit;}
if(!in_array($table,$tables,true)) {fwrite(STDERR,"Unknown table\n");exit(1);}
foreach($conn->query('DESCRIBE `'.$table.'`')->fetch_all(MYSQLI_ASSOC) as $row) echo json_encode($row,JSON_UNESCAPED_UNICODE).PHP_EOL;