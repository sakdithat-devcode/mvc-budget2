<?php
$source = __DIR__ . '/views/plan/tracking.php';
$content = file_get_contents($source);

$roles = [
    'supply' => 'พัสดุ',
    'finance' => 'การเงิน',
    'director' => 'ผู้บริหาร'
];

foreach ($roles as $role => $role_name) {
    $dir = __DIR__ . "/views/$role";
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    
    $new_content = str_replace(
        ["Auth::requireRole('plan');", "<title>ติดตามสถานะ | งานแผน</title>"],
        ["Auth::requireRole('$role');", "<title>ติดตามสถานะ | งาน$role_name</title>"],
        $content
    );
    // Replace comment
    $new_content = str_replace("// ไฟล์: views/plan/tracking.php", "// ไฟล์: views/$role/tracking.php", $new_content);
    
    file_put_contents("$dir/tracking.php", $new_content);
    echo "Created tracking.php for $role\n";
}
?>
