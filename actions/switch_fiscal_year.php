<?php
session_start();
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../helpers/Auth.php';
Auth::requireRole(['admin','director','plan','supply','finance']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once __DIR__ . '/../helpers/CSRF.php';
    CSRF::validateToken();

    $fiscal_year_id = isset($_POST['fiscal_year_id']) ? (int)$_POST['fiscal_year_id'] : 0;
    
    if ($fiscal_year_id > 0) {
        $stmt = $conn->prepare("SELECT year_name FROM fiscal_years WHERE id = ?");
        $stmt->bind_param("i", $fiscal_year_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $_SESSION['fiscal_year_id'] = $fiscal_year_id;
            $_SESSION['fiscal_year_name'] = $row['year_name'];
            $_SESSION['fiscal_year_override'] = true;
            $_SESSION['success'] = "เปลี่ยนปีงบประมาณเป็น " . $row['year_name'] . " เรียบร้อยแล้ว";
        } else {
            $_SESSION['error'] = "ไม่พบปีงบประมาณที่เลือก";
        }
    }
}

// Redirect back to the referring page or fallback to index
$redirect = Request::back('../../index.php');
header("Location: $redirect");
exit;
?>
