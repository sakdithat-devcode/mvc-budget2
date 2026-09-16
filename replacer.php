<?php
$file = 'c:\xampp\htdocs\mvc-budget\views\shared\projects.php';
$content = file_get_contents($file);

// Replace 1
$content = preg_replace(
    '/\$sql_income_used = "SELECT SUM\(IFNULL\(t\.actual_amount, t\.amount\)\) as total_used FROM transactions t LEFT JOIN projects p ON t\.project_id = p\.id WHERE t\.actual_funding_source_id = 2 AND \(p\.funding_source_id = 2 OR t\.project_id IS NULL\) AND t\.status NOT IN \(\'pending_supply\', \'pending_plan\', \'rejected\'\) AND t\.is_deleted = 0 AND t\.fiscal_year_id = \$current_fy";/s',
    '$sql_income_used = "SELECT SUM(IFNULL(actual_amount, amount)) as total_used FROM transactions WHERE actual_funding_source_id = 2 AND status NOT IN (\'pending_supply\', \'pending_plan\', \'rejected\') AND is_deleted = 0 AND fiscal_year_id = $current_fy";',
    $content
);

// Replace 2
$content = preg_replace(
    '/if\(\$income_wait_transfer > 0 \|\| \$income_borrow_unsettled > 0 \|\| \$budget_cross_amt > 0\)/s',
    'if($income_wait_transfer > 0 || $income_borrow_unsettled > 0)',
    $content
);

// Replace 3
$content = preg_replace(
    '/<\?php if\(\$budget_cross_amt > 0\): \?>\s*<div style="font-size: 0\.75rem;"><i class="bi bi-arrow-right-circle me-1"><\/i>.*?<\/span><\/div>\s*<\?php endif; \?>/s',
    '',
    $content
);

file_put_contents($file, $content);
echo "DONE";
