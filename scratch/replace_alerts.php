<?php
$viewsDir = 'c:/xampp/htdocs/mvc-budget/views';
$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsDir));
$count = 0;

foreach ($iterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $content = file_get_contents($file->getPathname());
        
        if (strpos($content, 'isset($_SESSION[\'success\'])') !== false || strpos($content, 'isset($_SESSION["success"])') !== false) {
            
            // 1. Remove SweetAlert JS code
            $patternJS = '/<\?php\s+if\s*\(\$message\):\s*\?>\s*const\s+Toast\s*=\s*Swal\.mixin\(\{[\s\S]*?\}\);\s*Toast\.fire\(\{[\s\S]*?\}\);\s*<\?php\s+endif;\s*\?>/m';
            
            if (preg_match($patternJS, $content)) {
                $content = preg_replace($patternJS, '', $content);
                
                // 2. Insert Bootstrap Alert after <div class="content-wrapper">
                // Find <div class="content-wrapper"> or <div class="content-wrapper.*">
                $replacement = <<<'EOD'
<div class="content-wrapper">
            <?php if (!empty($message)): ?>
                <div class="alert alert-<?= $messageType === 'error' ? 'danger' : ($messageType === 'success' ? 'success' : 'info') ?> alert-dismissible fade show shadow-sm mb-4" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-<?= $messageType === 'error' ? 'exclamation-triangle-fill' : 'check-circle-fill' ?> fs-4 me-3"></i>
                        <div>
                            <h6 class="fw-bold mb-1"><?= $messageType === 'error' ? 'เกิดข้อผิดพลาด' : 'สำเร็จ' ?></h6>
                            <span><?= htmlspecialchars($message) ?></span>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
EOD;
                $content = preg_replace('/<div\s+class="content-wrapper"\s*>/i', $replacement, $content);
                
                // Save the file
                file_put_contents($file->getPathname(), $content);
                echo "Updated: " . $file->getPathname() . "\n";
                $count++;
            }
        }
    }
}
echo "Total updated: $count\n";
