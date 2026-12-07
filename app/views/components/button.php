<?php
/**
 * Shared Component: Button
 * Props: label, variant ('primary'|'dark'|'outline'|'danger'|'light'), size ('md'|'sm'),
 *        type ('button'|'submit'), icon, disabled, loading, id, class, attrs (array)
 */
$label = (string)($props['label'] ?? '');
$variant = (string)($props['variant'] ?? 'outline');
$size = (string)($props['size'] ?? 'md');
$type = (string)($props['type'] ?? 'button');
$icon = (string)($props['icon'] ?? '');
$disabled = !empty($props['disabled']) || !empty($props['loading']);
$loading = !empty($props['loading']);
$extraClass = trim((string)($props['class'] ?? ''));

$sizeClass = $size === 'sm' ? 'ws-btn-sm' : 'ws-action-btn';
$variantClass = match ($variant) {
    'primary' => 'text-white fw-medium',
    'dark' => 'btn-dark',
    'danger' => 'btn-outline-danger',
    'light' => 'btn-light border text-dark',
    default => 'btn-outline-secondary',
};
$inlineStyle = $variant === 'primary' ? 'background: var(--color-primary, #EA580C); border-color: var(--color-primary, #EA580C);' : '';

$attrs = is_array($props['attrs'] ?? null) ? $props['attrs'] : [];
if (!empty($props['id'])) {
    $attrs['id'] = (string)$props['id'];
}
if ($disabled) {
    $attrs['disabled'] = true;
}
if ($inlineStyle !== '' && empty($attrs['style'])) {
    $attrs['style'] = $inlineStyle;
}
$classes = trim("btn {$variantClass} {$sizeClass} {$extraClass}");
?>
<button type="<?= UiHelper::e($type) ?>" class="<?= UiHelper::e($classes) ?>" <?= UiHelper::attrs($attrs) ?>>
    <?php if ($loading): ?>
        <i class="fa-solid fa-spinner fa-spin"></i>
    <?php elseif ($icon !== ''): ?>
        <i class="bi <?= UiHelper::e($icon) ?>"></i>
    <?php endif; ?>
    <?php if ($label !== ''): ?><span><?= UiHelper::e($label) ?></span><?php endif; ?>
</button>
