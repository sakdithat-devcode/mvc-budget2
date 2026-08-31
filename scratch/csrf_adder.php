<?php
$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . "/../actions"));
foreach ($files as $file) {
    if ($file->getExtension() === "php") {
        $content = file_get_contents($file->getPathname());
        
        if (strpos($content, "CSRF::validateToken()") !== false) continue;
        
        $rel_path = str_replace(str_replace("\\", "/", __DIR__ . "/../actions/"), "", str_replace("\\", "/", $file->getPathname()));
        $depth = substr_count($rel_path, "/");
        $prefix = str_repeat("../", $depth + 1);
        $csrf_code = "\n    require_once __DIR__ . '/../" . $prefix . "helpers/CSRF.php';\n    CSRF::validateToken();\n";
        
        $pattern = "/if\s*\(\s*\\$_SERVER\['REQUEST_METHOD'\]\s*===?\s*'POST'.*?\)\s*\{/";
        if (preg_match($pattern, $content, $matches)) {
            $matched_string = $matches[0];
            $replacement = $matched_string . $csrf_code;
            $new_content = str_replace($matched_string, $replacement, $content);
            file_put_contents($file->getPathname(), $new_content);
            echo "Updated " . $file->getPathname() . "\n";
        }
    }
}
echo "Done\n";
