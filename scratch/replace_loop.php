<?php
$file_path = __DIR__ . '/../views/plan/manage_estimated.php';
$content = file_get_contents($file_path);

// The block we want to replace starts with:
// foreach ($cat_projects[$cat['id']] as $p):
// and ends with:
// <?php endforeach; 
// else: ?>
// We will replace this entire section with our new logic.

$new_loop = <<<'HTML'
                                            <?php
                                            // Define a closure to render a project row and modal
                                            $renderProject = function($p, $isSub, $cat_id) use (&$modals_html, $categories, $matrix) {
                                                $p_rem = $p['allocated_amount'] - $p['actual_amount'];
                                                $pct = $p['allocated_amount'] > 0 ? min(100, ($p['actual_amount'] / $p['allocated_amount']) * 100) : 0;
                                                
                                                $period_data = isset($matrix[$cat_id]['projects'][$p['id']]['installments']) 
                                                    ? $matrix[$cat_id]['projects'][$p['id']]['installments'] 
                                                    : [];
                                                    
                                                $cat_options = '';
                                                foreach ($categories as $c) {
                                                    $selected = ($c['id'] == $p['category_id']) ? 'selected' : '';
                                                    $cat_options .= '<option value="'.$c['id'].'" '.$selected.'>'.htmlspecialchars($c['name']).'</option>';
                                                }
                                                
                                                $modals_html .= '
                                                <div class="modal fade" id="editProjectModal'.$p['id'].'" tabindex="-1">
                                                    <div class="modal-dialog modal-dialog-centered">
                                                        <div class="modal-content border-0 shadow-lg" style="border-radius:16px;">
                                                            <div class="modal-header border-0 bg-light rounded-top-4 p-4">
                                                                <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square text-primary me-2"></i> แก้ไขโครงการ</h5>
                                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <form action="../../actions/plan/edit_project.php" method="POST">
                                                                <input type="hidden" name="project_id" value="'.$p['id'].'">
                                                                <input type="hidden" name="parent_id" value="'.($p['parent_id'] ?? '').'">
                                                                <div class="modal-body p-4">
                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-bold">หมวดหมู่งบประมาณ</label>
                                                                        <select name="category_id" class="form-select" required>
                                                                            '.$cat_options.'
                                                                        </select>
                                                                    </div>
                                                                    <div class="mb-3">
                                                                        <label class="form-label fw-bold">ชื่อโครงการ</label>
                                                                        <input type="text" name="name" class="form-control" value="'.htmlspecialchars($p['name']).'" required>
                                                                    </div>
                                                                    
                                                                    <div class="row mb-3">
                                                                        <div class="col-md-6">
                                                                            <label class="form-label fw-bold">งบตามแผน (งบขอตั้ง)</label>
                                                                            <div class="input-group">
                                                                                <span class="input-group-text">฿</span>
                                                                                <input type="number" name="amount" class="form-control" value="'.$p['estimated_amount'].'" step="0.01" min="0" required '. (empty($p['sub_projects']) ? '' : 'readonly title="คำนวณจากโครงการย่อยอัตโนมัติ"').'>
                                                                            </div>
                                                                        </div>
                                                                        <div class="col-md-6">
                                                                            <label class="form-label fw-bold text-primary">งบจัดสรรจริง (งบที่อนุมัติแล้ว)</label>
                                                                            <div class="input-group">
                                                                                <span class="input-group-text bg-light text-primary border-primary-subtle">฿</span>
                                                                                <input type="number" name="allocated_amount" class="form-control border-primary-subtle" value="'.$p['allocated_amount'].'" step="0.01" min="0" '. (empty($p['sub_projects']) ? '' : 'readonly title="คำนวณจากโครงการย่อยอัตโนมัติ"').'>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                                <div class="modal-footer border-0 p-4 pt-0">
                                                                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">ยกเลิก</button>
                                                                    <button type="submit" class="btn btn-primary">บันทึกการแก้ไข</button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>';
                                                
                                                $indent_class = $isSub ? 'ps-5' : 'indent-project';
                                                $icon = $isSub ? '<i class="bi bi-arrow-return-right text-muted me-2"></i>' : '';
                                                
                                                ?>
                                                <tr class="project-row <?php echo $isSub ? 'bg-light bg-opacity-50' : ''; ?>" data-project-id="<?php echo $p['id']; ?>" data-estimated="<?php echo number_format($p['estimated_amount'], 2); ?>" data-periods='<?php echo json_encode($period_data); ?>'>
                                                    <td class="<?php echo $indent_class; ?> text-dark">
                                                        <?php echo $icon . htmlspecialchars($p['name']); ?>
                                                        <?php if ($p['status'] !== 'active'): ?>
                                                            <span class="badge bg-secondary ms-1">ปิด/ระงับ</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    
                                                    <td class="text-end fw-semibold text-muted cell-amount">
                                                        <?php echo number_format($p['estimated_amount'], 2); ?>
                                                    </td>

                                                    <td class="text-center cell-action">
                                                        <div class="d-flex justify-content-center gap-1">
                                                            <?php if (!$isSub): ?>
                                                            <button type="button" class="btn btn-sm btn-outline-primary" title="เพิ่มโครงการย่อย" onclick="openAddSubProject(<?php echo $p['id']; ?>, <?php echo $p['category_id']; ?>)">
                                                                <i class="bi bi-plus-circle"></i>
                                                            </button>
                                                            <?php endif; ?>
                                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editProjectModal<?php echo $p['id']; ?>">
                                                                <i class="bi bi-pencil"></i>
                                                            </button>
                                                            <a href="../../actions/plan/delete_project.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('ยืนยันลบ?');">
                                                                <i class="bi bi-trash"></i>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php
                                            };
                                            
                                            foreach ($cat_projects[$cat['id']] as $p) {
                                                $renderProject($p, false, $cat['id']);
                                                if (!empty($p['sub_projects'])) {
                                                    foreach ($p['sub_projects'] as $sub) {
                                                        $renderProject($sub, true, $cat['id']);
                                                    }
                                                }
                                            }
                                            ?>
HTML;

// regex to find the block
$pattern = '/foreach\s*\(\$cat_projects\[\$cat\[\'id\'\]\]\s*as\s*\$p\):\s*\$p_rem.*?(<\?php\s*endforeach;\s*else:.*?\?>)/s';
if (preg_match($pattern, $content, $matches)) {
    // we need to keep the else block
    $else_block = "\n" . '                                        <?php else: ?>' . "\n";
    $else_block .= '                                        <tr>
                                            <td colspan="6" class="indent-project text-muted fst-italic small py-2">
                                                - ไม่มีโครงการในหมวดหมู่นี้ -
                                            </td>
                                        </tr>' . "\n";
    $else_block .= '                                        <?php endif; ?>';
    
    $replacement = $new_loop . $else_block;
    $new_content = preg_replace($pattern, $replacement, $content);
    file_put_contents($file_path, $new_content);
    echo "Replaced successfully!\n";
} else {
    echo "Pattern not found.\n";
}
