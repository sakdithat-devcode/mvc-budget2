<?php
$escapeUi = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<header class="pilot-heading">
    <div>
        <h1><?= $escapeUi($page_title) ?></h1>
        <p><?= $escapeUi($pageDescription) ?></p>
    </div>
    <?php if (!empty($pageAction)): ?>
        <?php if (isset($pageAction['href'])): ?>
            <a class="ui-action" href="<?= $escapeUi($pageAction['href']) ?>"><i class="bi bi-clock-history" aria-hidden="true"></i><?= $escapeUi($pageAction['label']) ?></a>
        <?php else: ?>
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="<?= $escapeUi($pageAction['target']) ?>"><i class="bi bi-plus-lg" aria-hidden="true"></i> <?= $escapeUi($pageAction['label']) ?></button>
        <?php endif; ?>
    <?php endif; ?>
</header>
