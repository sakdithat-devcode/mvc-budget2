<?php
$emptyIcon = [
    'data' => 'inbox', 'search' => 'search', 'pending' => 'list-check',
    'restricted' => 'lock', 'loading' => 'hourglass-split', 'error' => 'exclamation-circle',
][$emptyState['type']] ?? 'inbox';
?>
<div class="pilot-empty" <?= $emptyState['type'] === 'loading' ? 'role="status" aria-busy="true"' : ($emptyState['type'] === 'error' ? 'role="alert"' : '') ?>>
    <span class="pilot-empty-icon"><i class="bi bi-<?= $emptyIcon ?>" aria-hidden="true"></i></span>
    <div>
        <strong><?= htmlspecialchars($emptyState['title'], ENT_QUOTES, 'UTF-8') ?></strong>
        <?php if (!empty($emptyState['description'])): ?>
            <p><?= htmlspecialchars($emptyState['description'], ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </div>
</div>
