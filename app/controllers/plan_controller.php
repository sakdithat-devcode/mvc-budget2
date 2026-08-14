<?php

function getDashboardData(): array
{
    $mockData = [
        'totalBudget' => 1250000,
        'usedBudget' => 870000,
        'remainingBudget' => 380000,
        'projects' => [
            ['name' => 'ปรับปรุงระบบ MIS', 'budget' => 450000, 'used' => 310000],
            ['name' => 'โครงการบำรุงรักษา', 'budget' => 320000, 'used' => 180000],
            ['name' => 'งาน IT Security', 'budget' => 280000, 'used' => 220000],
        ],
        'categories' => [
            ['name' => 'บุคลากร', 'amount' => 420000],
            ['name' => 'คอมพิวเตอร์', 'amount' => 260000],
            ['name' => 'สื่อสาร', 'amount' => 190000],
            ['name' => 'อื่นๆ', 'amount' => 150000],
        ],
    ];

    try {
        $pdo = getDbConnection();
        $stmt = $pdo->query('SELECT * FROM projects ORDER BY id DESC LIMIT 5');
        $projects = $stmt->fetchAll();

        if (!empty($projects)) {
            $mockData['projects'] = $projects;
        }
    } catch (Throwable $e) {
        // Use mock data when DB tables are not created yet.
    }

    return $mockData;
}

function saveSetupData(array $payload): bool
{
    $projectName = trim((string) ($payload['project_name'] ?? ''));
    $categories = $payload['categories'] ?? [];

    if ($projectName === '' && empty($categories)) {
        return false;
    }

    $_SESSION['setup_message'] = 'บันทึกข้อมูลสำเร็จ';

    try {
        $pdo = getDbConnection();

        if ($projectName !== '') {
            $stmt = $pdo->prepare('INSERT INTO projects (name, created_at) VALUES (:name, NOW())');
            $stmt->execute(['name' => $projectName]);
        }

        foreach ($categories as $category) {
            $categoryName = trim((string) $category['name'] ?? '');
            $amount = (float) ($category['amount'] ?? 0);

            if ($categoryName !== '') {
                $stmt = $pdo->prepare('INSERT INTO categories (name, amount, created_at) VALUES (:name, :amount, NOW())');
                $stmt->execute(['name' => $categoryName, 'amount' => $amount]);
            }
        }
    } catch (Throwable $e) {
        $_SESSION['setup_message'] = 'บันทึกข้อมูลสำเร็จ (ข้อมูลถูกจัดเก็บใน session เพื่อใช้กับโหมด mock)';
        $_SESSION['setup_payload'] = [
            'project_name' => $projectName,
            'categories' => $categories,
        ];
    }

    return true;
}
