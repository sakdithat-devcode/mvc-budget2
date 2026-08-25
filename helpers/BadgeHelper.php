<?php
// ไฟล์: helpers/BadgeHelper.php

class BadgeHelper {
    /**
     * คืนค่า Badge แสดงประเภทรายการ: จัดซื้อจัดจ้าง (ปกติ) vs เงินยืมไปราชการ vs เงินยืมโครงการ
     */
    public static function getTypeBadge(?string $type, bool $isPill = true): string {
        $pillClass = $isPill ? 'rounded-pill' : 'rounded-2';
        
        switch ($type) {
            case 'purchase':
                return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle ' . $pillClass . ' px-2.5 py-1 fw-semibold"><i class="bi bi-bag-check-fill me-1"></i>จัดซื้อจัดจ้าง (ปกติ)</span>';
            
            case 'borrow_trip':
                return '<span class="badge bg-warning-subtle text-dark border border-warning-subtle ' . $pillClass . ' px-2.5 py-1 fw-semibold"><i class="bi bi-airplane-fill text-warning me-1"></i>ยืมเงินไปราชการ</span>';
            
            case 'borrow_project':
                return '<span class="badge ' . $pillClass . ' px-2.5 py-1 fw-semibold" style="background-color: #f3e8ff; color: #7e22ce; border: 1px solid #d8b4fe;"><i class="bi bi-wallet2 me-1"></i>ยืมเงินโครงการ</span>';
            
            case 'borrow':
                return '<span class="badge bg-info-subtle text-dark border border-info-subtle ' . $pillClass . ' px-2.5 py-1 fw-semibold"><i class="bi bi-cash-stack me-1"></i>เงินยืม</span>';
                
            default:
                return '<span class="badge bg-light text-dark border ' . $pillClass . ' px-2 py-1">' . htmlspecialchars($type ?? '-') . '</span>';
        }
    }

    /**
     * คืนค่า Badge แสดงแหล่งเงิน: เงินรายได้สถานศึกษา vs เงินอุดหนุน
     */
    public static function getFundingSourceBadge(?string $fs_name, ?int $fs_id = null): string {
        if (empty($fs_name) && empty($fs_id)) {
            return '<span class="text-muted small">-</span>';
        }
        
        if ($fs_id == 2 || (is_string($fs_name) && strpos($fs_name, 'รายได้') !== false)) {
            return '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1 fw-semibold"><i class="bi bi-cash-coin me-1"></i>' . htmlspecialchars($fs_name ?? 'เงินรายได้สถานศึกษา') . '</span>';
        }
        
        return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2.5 py-1 fw-semibold"><i class="bi bi-bank me-1"></i>' . htmlspecialchars($fs_name ?? 'เงินอุดหนุน') . '</span>';
    }

    /**
     * คืนค่า Badge สถานะขั้นตอนการทำงาน
     */
    public static function getStatusBadge(?string $status): string {
        switch ($status) {
            case 'pending_supply':
                return '<span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3 py-1 fw-semibold"><i class="bi bi-box-seam me-1"></i>รอพัสดุดำเนินการ/เคลียร์บิล</span>';
            
            case 'pending_plan':
                return '<span class="badge bg-warning-subtle text-dark border border-warning-subtle rounded-pill px-3 py-1 fw-semibold"><i class="bi bi-calculator me-1"></i>รองานแผนอนุมัติ/ตัดงบ</span>';
            
            case 'pending_plan_clear':
                return '<span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1 fw-semibold"><i class="bi bi-hourglass-split me-1"></i>รอแผนเคลียร์เงินยืม</span>';
            
            case 'pending_finance':
                return '<span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 fw-semibold"><i class="bi bi-cash-stack me-1"></i>รอการเงินโอนเบิกจ่าย</span>';
            
            case 'completed':
                return '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>เสร็จสิ้น (สมบูรณ์)</span>';
            
            case 'rejected':
                return '<span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1 fw-semibold"><i class="bi bi-x-circle-fill me-1"></i>ตีกลับ/ยกเลิก</span>';
            
            default:
                return '<span class="badge bg-secondary rounded-pill px-3 py-1">' . htmlspecialchars(ucfirst($status ?? '-')) . '</span>';
        }
    }
}
