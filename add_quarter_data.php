<?php
require 'config/db.php';
$pdo = getDbConnection();

try {
    // Add quarterly budget data for category 1 (อุปกรณ์สำนักงาน)
    $quarters_cat1 = [
        ['category_id' => 1, 'quarter' => 'Q1', 'estimated' => 12500, 'spent' => 8500],
        ['category_id' => 1, 'quarter' => 'Q2', 'estimated' => 12500, 'spent' => 10000],
        ['category_id' => 1, 'quarter' => 'Q3', 'estimated' => 12500, 'spent' => 7500],
        ['category_id' => 1, 'quarter' => 'Q4', 'estimated' => 12500, 'spent' => 9500],
    ];

    // Add quarterly budget data for category 2 (บุคลากร)
    $quarters_cat2 = [
        ['category_id' => 2, 'quarter' => 'Q1', 'estimated' => 50000, 'spent' => 50000],
        ['category_id' => 2, 'quarter' => 'Q2', 'estimated' => 50000, 'spent' => 45000],
        ['category_id' => 2, 'quarter' => 'Q3', 'estimated' => 50000, 'spent' => 48000],
        ['category_id' => 2, 'quarter' => 'Q4', 'estimated' => 50000, 'spent' => 27000],
    ];

    $all_quarters = array_merge($quarters_cat1, $quarters_cat2);

    $stmt = $pdo->prepare('
        INSERT IGNORE INTO quarter_budgets 
        (category_id, quarter, estimated_budget, spent_budget)
        VALUES (:category_id, :quarter, :estimated, :spent)
    ');

    foreach ($all_quarters as $q) {
        $stmt->execute([
            'category_id' => $q['category_id'],
            'quarter' => $q['quarter'],
            'estimated' => $q['estimated'],
            'spent' => $q['spent'],
        ]);
    }

    echo "✅ Quarterly budget data added successfully!";
    echo "<br><br><a href='index.php?page=budget_plan'>View Budget Plan Page →</a>";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
