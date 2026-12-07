<?php
/**
 * Shared Component: Status Badge
 * Props: status (string), label (?string), icon (?string), id (?string), class (?string)
 */
$meta = UiHelper::statusMeta((string)($props['status'] ?? ''));
$label = $props['label'] ?? $meta['label'];
$icon = $props['icon'] ?? '';
$idAttr = !empty($props['id']) ? ' id="' . UiHelper::e($props['id']) . '"' : '';
$extraClass = !empty($props['class']) ? ' ' . UiHelper::e($props['class']) : '';
?>
<span<?= $idAttr ?> class="badge rounded-pill d-inline-flex align-items-center gap-1<?= $extraClass ?>" style="background: <?= UiHelper::e($meta['bg']) ?>; color: <?= UiHelper::e($meta['fg']) ?>; font-size: 11px; font-weight: 600; padding: 4px 10px;">
    <?php if ($icon !== ''): ?><i class="bi <?= UiHelper::e($icon) ?>"></i><?php endif; ?>
    <span><?= UiHelper::e($label) ?></span>
</span>
