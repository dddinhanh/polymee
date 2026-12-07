<?php
/**
 * Shared Component: Section Header
 * Props: title, icon, badge, badge_id, actions_html, class
 */
$title = (string)($props['title'] ?? '');
$icon = (string)($props['icon'] ?? '');
$badge = (string)($props['badge'] ?? '');
$badgeIdAttr = !empty($props['badge_id']) ? ' id="' . UiHelper::e($props['badge_id']) . '"' : '';
$actionsHtml = (string)($props['actions_html'] ?? '');
$extraClass = (string)($props['class'] ?? 'mb-2.5 pb-2');
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom ws-card-header <?= UiHelper::e($extraClass) ?>" style="border-color: rgba(17,17,17,0.06) !important;">
    <div class="d-flex align-items-center gap-2 min-w-0">
        <?php if ($icon !== ''): ?><i class="bi <?= UiHelper::e($icon) ?> text-muted ws-card-header-icon"></i><?php endif; ?>
        <h3 class="mb-0 fw-semibold text-dark ws-card-heading text-truncate"><?= UiHelper::e($title) ?></h3>
        <?php if ($badge !== '' || !empty($props['badge_id'])): ?>
        <span<?= $badgeIdAttr ?> class="badge rounded-pill bg-light text-dark border num-tabular" style="font-size: 11px;"><?= UiHelper::e($badge) ?></span>
        <?php endif; ?>
    </div>
    <?php if ($actionsHtml !== ''): ?>
    <div class="d-flex align-items-center gap-2 flex-shrink-0"><?= $actionsHtml ?></div>
    <?php endif; ?>
</div>
