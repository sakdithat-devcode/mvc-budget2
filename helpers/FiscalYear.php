<?php
final class FiscalYear {
    public static function isClosed(mysqli $conn, int $year_id): bool {
        if ($year_id <= 0) return true;
        $stmt = $conn->prepare('SELECT is_closed FROM fiscal_years WHERE id = ?');
        $stmt->bind_param('i', $year_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return !$row || (bool)$row['is_closed'];
    }
    public static function syncSession(mysqli $conn): void {
        if (!empty($_SESSION['fiscal_year_override'])) {
            $id = (int)($_SESSION['fiscal_year_id'] ?? 0);
            $stmt = $conn->prepare('SELECT id, year_name FROM fiscal_years WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            if ($row) {
                $_SESSION['fiscal_year_name'] = $row['year_name'];
                return;
            }
            unset($_SESSION['fiscal_year_override']);
        }
        $row = $conn->query('SELECT id, year_name FROM fiscal_years WHERE is_active = 1 ORDER BY id DESC LIMIT 1')->fetch_assoc();
        if ($row) {
            $_SESSION['fiscal_year_id'] = (int)$row['id'];
            $_SESSION['fiscal_year_name'] = $row['year_name'];
        } else {
            unset($_SESSION['fiscal_year_id'], $_SESSION['fiscal_year_name']);
        }
    }
}