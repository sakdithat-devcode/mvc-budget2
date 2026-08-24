<?php
$file = __DIR__ . '/../views/plan/manage_estimated.php';
$content = file_get_contents($file);

// 1. Remove dead code (fs_options, et_options)
$content = preg_replace('/\$fs_options\s*=\s*.*?\$showOtherFS\s*=\s*.*?;/s', '', $content);

// 2. We want to extract the modal rendering and row rendering to handle $p and $sub.
// It's much easier to just use an anonymous function.
// Let's replace the whole foreach ($cat_projects[$cat['id']] as $p): block.
