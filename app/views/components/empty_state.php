<?php
/**
 * Shared Component: Empty State
 * Props: title, description, icon, action_html (trusted HTML from caller), class
 */
$title = (string)($props['title'] ?? 'Chưa có dữ liệu');
$description = (string)($props['description'] ?? '');
$icon = (string)($props['icon'] ?? 'bi-inbox');
$actionHtml = (string)($props['action_html'] ?? '');
$extraClass = (string)($props['class'] ?? '');
?>
<div class="p-4 rounded-3 text-center <?= UiHelper::e($extraClass) ?>" style="background: #FAFAFA; border: 1px dashed rgba(17,17,17,0.12);">
    <i class="bi <?= UiHelper::e($icon) ?> text-muted d-block mb-1" style="font-size: 22px;"></i>
    <div class="fw-medium text-dark" style="font-size: 13px;"><?= UiHelper::e($title) ?></div>
    <?php if ($description !== ''): ?>
    <div class="text-muted mt-0.5" style="font-size: 12px;"><?= UiHelper::e($description) ?></div>
    <?php endif; ?>
    <?php if ($actionHtml !== ''): ?>
    <div class="mt-2.5"><?= $actionHtml ?></div>
    <?php endif; ?>
</div>
