<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../helpers/Auth.php';

Auth::requireRole('plan');

if (isset($_GET['action']) && isset($_GET['category_id'])) {
    $action = $_GET['action'];
    $category_id = intval($_GET['category_id']);

    // Get current category
    $stmt = $conn->prepare("SELECT id, sort_order FROM budget_categories WHERE id = ?");
    $stmt->bind_param("i", $category_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $cat = $res->fetch_assoc();

    if ($cat) {
        if ($action === 'up') {
            // Find the category just above it
            $stmt2 = $conn->prepare("SELECT id, sort_order FROM budget_categories WHERE sort_order < ? ORDER BY sort_order DESC LIMIT 1");
            $stmt2->bind_param("i", $cat['sort_order']);
        } else if ($action === 'down') {
            // Find the category just below it
            $stmt2 = $conn->prepare("SELECT id, sort_order FROM budget_categories WHERE sort_order > ? ORDER BY sort_order ASC LIMIT 1");
            $stmt2->bind_param("i", $cat['sort_order']);
        }
        
        if (isset($stmt2)) {
            $stmt2->execute();
            $res2 = $stmt2->get_result();
            $swap_cat = $res2->fetch_assoc();

            if ($swap_cat) {
                // Swap sort_orders
                $upd1 = $conn->prepare("UPDATE budget_categories SET sort_order = ? WHERE id = ?");
                $upd1->bind_param("ii", $swap_cat['sort_order'], $cat['id']);
                $upd1->execute();

                $upd2 = $conn->prepare("UPDATE budget_categories SET sort_order = ? WHERE id = ?");
                $upd2->bind_param("ii", $cat['sort_order'], $swap_cat['id']);
                $upd2->execute();
                
                $_SESSION['success'] = "อัปเดตลำดับหมวดหมู่แล้ว";
            }
        }
    }
}

header("Location: ../../views/plan/manage_estimated.php");
exit();
?>
