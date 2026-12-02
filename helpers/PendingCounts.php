<?php
require_once __DIR__.'/Database.php';
final class PendingCounts {
    public static function get(mysqli $conn,string $role): array {
        $counts=array_fill_keys(['plan_cut_budget','plan_borrow_trip','plan_clear_borrow','supply_purchase','supply_borrow','finance_transfer','finance_active_loans'],0);
        $rows=Database::rows($conn,"SELECT status,transaction_type,current_assignee,COUNT(*) count,SUM(COALESCE(actual_amount,amount)) amount FROM transactions WHERE fiscal_year_id=? AND is_deleted=0 AND status NOT IN('completed','rejected') GROUP BY status,transaction_type,current_assignee",[Database::yearId()]);
        if($role==='director') {$counts['director_dashboard']=0;$counts['director_dashboard_amount']=0;}
        foreach($rows as $r) {
            $n=(int)$r['count'];$status=$r['status'];$type=$r['transaction_type'];
            if($role==='plan') {
                if($status==='pending_plan' && $type==='purchase') $counts['plan_cut_budget']+=$n;
                elseif($status==='pending_plan' && $type==='borrow_trip') $counts['plan_borrow_trip']+=$n;
                elseif($status==='pending_plan_clear' || ($status==='pending_plan' && in_array($type,['borrow','borrow_project'],true))) $counts['plan_clear_borrow']+=$n;
            } elseif($role==='supply' && $r['current_assignee']==='supply') $counts[$type==='purchase'?'supply_purchase':'supply_borrow']+=$n;
            elseif($role==='finance' && $status==='pending_finance') $counts['finance_transfer']+=$n;
            elseif($role==='director') {$counts['director_dashboard']+=$n;$counts['director_dashboard_amount']+=(float)$r['amount'];}
        }
        $ops=Database::rows($conn,"SELECT owner_role,COUNT(*) n FROM operation_requests WHERE fiscal_year_id=? AND stage NOT IN('completed','cancelled') GROUP BY owner_role",[Database::yearId()]);
        foreach($ops as $op){if($role==='supply'&&$op['owner_role']==='supply')$counts['supply_purchase']+=(int)$op['n'];}
        if($role==='plan')$counts['plan_cut_budget']+=(int)Database::row($conn,"SELECT COUNT(*) n FROM operation_requests WHERE fiscal_year_id=? AND stage='plan_cut' AND owner_role='plan'",[Database::yearId()])['n'];
        if($role==='finance'){
            $counts['finance_transfer']+=(int)Database::row($conn,"SELECT COUNT(*) n FROM operation_requests o LEFT JOIN (SELECT request_id,SUM(amount) paid FROM operation_payments GROUP BY request_id) x ON x.request_id=o.id WHERE o.fiscal_year_id=? AND o.stage='finance' AND o.owner_role='finance' AND o.accepted_amount>COALESCE(x.paid,0)",[Database::yearId()])['n'];
            $counts['finance_active_loans']=(int)Database::row($conn,"SELECT COUNT(*) n FROM transactions WHERE fiscal_year_id=? AND is_deleted=0 AND transaction_type<>'purchase' AND is_finance_paid=1 AND status NOT IN('completed','rejected')",[Database::yearId()])['n'];
        }
        return $counts;
    }
}
