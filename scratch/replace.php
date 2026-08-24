<?php
$files = glob(__DIR__ . '/../actions/plan/*.php');
foreach ($files as $f) {
    $c = file_get_contents($f);
    if (strpos($c, 'manage_structure.php') !== false) {
        file_put_contents($f, str_replace('manage_structure.php', 'manage_estimated.php', $c));
        echo "Updated " . basename($f) . "\n";
    }
}
echo "Done.\n";
