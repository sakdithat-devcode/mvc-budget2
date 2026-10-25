<?php
final class Database {
    public static function statement(mysqli $conn, string $sql, array $params = []): mysqli_stmt {
        $stmt = $conn->prepare($sql);
        if ($params) {
            $types = '';
            foreach ($params as $value) {
                $types .= is_int($value) ? 'i' : (is_float($value) ? 'd' : 's');
            }
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt;
    }
    public static function rows(mysqli $conn, string $sql, array $params = []): array {
        return self::statement($conn, $sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
    }
    public static function row(mysqli $conn, string $sql, array $params = []): ?array {
        return self::statement($conn, $sql, $params)->get_result()->fetch_assoc();
    }
    public static function amount(mixed $value, bool $allowZero = true): float {
        $text = str_replace(',', '', trim((string)$value));
        if (!preg_match('/^\d{1,12}(?:\.\d{1,2})?$/D', $text)) {
            throw new InvalidArgumentException('จำนวนเงินไม่ถูกต้อง รองรับทศนิยมไม่เกิน 2 ตำแหน่ง');
        }
        $amount = round((float)$text, 2);
        if (!$allowZero && $amount <= 0) {
            throw new InvalidArgumentException('จำนวนเงินต้องมากกว่า 0');
        }
        return $amount;
    }
    public static function date(?string $value): ?string {
        if ($value === null || $value === '') return null;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$date || $date->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('วันที่ไม่ถูกต้อง');
        }
        return $value;
    }
    public static function yearId(): int {
        $id = (int)($_SESSION['fiscal_year_id'] ?? 0);
        if ($id <= 0) throw new RuntimeException('กรุณาเลือกปีงบประมาณ');
        return $id;
    }
    // ล็อกปีเป็นลำดับแรกเพื่อป้องกันตัดงบ/โอนเงิน/ปิดปีพร้อมกัน
    public static function atomic(mysqli $conn, callable $operation): mixed {
        $conn->begin_transaction();
        try {
            $year = self::row($conn, 'SELECT id, is_closed FROM fiscal_years WHERE id = ? FOR UPDATE', [self::yearId()]);
            if (!$year || $year['is_closed']) throw new RuntimeException('ปีงบประมาณถูกปิดแล้วหรือไม่พบปีงบประมาณ');
            $result = $operation();
            $conn->commit();
            return $result;
        } catch (Throwable $e) {
            $conn->rollback();
            if ($e instanceof mysqli_sql_exception) {
                if((int)$e->getCode()===1062)throw new RuntimeException('เลขอ้างอิงหรือคำขอนี้ถูกบันทึกแล้ว กรุณาตรวจประวัติและเปิดหน้าใหม่',0,$e);
                error_log($e->getMessage());
                throw new RuntimeException('ไม่สามารถบันทึกข้อมูลได้ กรุณาตรวจบันทึกข้อผิดพลาด', 0, $e);
            }
            throw $e;
        }
    }
    public static function scope(string $scope): string {
        if (!in_array($scope, ['estimated','actual','income'], true)) throw new InvalidArgumentException('Invalid budget scope');
        return $scope;
    }
    public static function project(mysqli $conn, int $id, bool $lock = true, string $scope = 'actual'): array {
        $row = self::row($conn, 'SELECT * FROM projects WHERE id = ? AND fiscal_year_id = ? AND is_deleted = 0 AND budget_scope = ?' . ($lock ? ' FOR UPDATE' : ''), [$id, self::yearId(), self::scope($scope)]);
        if (!$row) throw new RuntimeException('ไม่พบโครงการในปีงบประมาณที่เลือก');
        return $row;
    }
    public static function spendingProject(mysqli $conn,int $id,bool $lock=true): array {
        $r=self::row($conn,"SELECT * FROM projects WHERE id=? AND fiscal_year_id=? AND is_deleted=0 AND budget_scope IN('actual','income')".($lock?' FOR UPDATE':''),[$id,self::yearId()]);
        if(!$r)throw new RuntimeException('ไม่พบโครงการงบจริงหรืองบรายได้ในปีที่เลือก');return $r;
    }
    public static function cashBalance(mysqli $conn, int $source): float {
        $year = self::yearId();
        if ($source === 1) {
            $received = self::row($conn, "SELECT COALESCE(SUM(allocated_amount),0) total FROM projects WHERE budget_scope = 'actual' AND fiscal_year_id = ? AND funding_source_id = ? AND is_deleted = 0", [$year, $source]);
        } else {
            $received = self::row($conn, 'SELECT COALESCE(SUM(amount),0) total FROM incomes WHERE fiscal_year_id = ? AND funding_source_id = ?', [$year, $source]);
        }
        // เงินยืมยังไม่เคลียร์ต้องกันไว้เต็มยอดที่จ่ายแล้ว
        $paid = self::row($conn, "SELECT COALESCE(SUM(CASE WHEN transaction_type <> 'purchase' AND status <> 'completed' THEN amount ELSE COALESCE(actual_amount,amount) END),0) total FROM transactions WHERE fiscal_year_id = ? AND actual_funding_source_id = ? AND is_finance_paid = 1 AND is_deleted = 0 AND status <> 'rejected'", [$year, $source]);
        $operations=self::row($conn,"SELECT COALESCE(SUM(a.amount),0) total FROM operation_payments a JOIN operation_requests o ON o.id=a.request_id JOIN projects p ON p.id=o.project_id WHERE o.fiscal_year_id=? AND p.funding_source_id=?",[$year,$source]);
        return round((float)$received['total']-(float)$paid['total']-(float)$operations['total'],2);
    }
}