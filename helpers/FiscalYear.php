<?php
class FiscalYear {
    /**
     * Check if a fiscal year is closed.
     *
     * @param mysqli $conn Database connection
     * @param int $year_id Fiscal year ID
     * @return bool True if closed, false otherwise
     */
    public static function isClosed($conn, $year_id) {
        if (!$year_id) return false;
        
        $stmt = $conn->prepare("SELECT is_closed FROM fiscal_years WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $year_id);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($row = $result->fetch_assoc()) {
                return (bool)$row['is_closed'];
            }
            $stmt->close();
        }
        return false;
    }
}
