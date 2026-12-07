<?php
/**
 * Shared Component: KPI Card
 * Props:
 * - variant: 'saas' (default, clean typography card) | 'pro' (with tinted icon box, .sub-pro-kpi-card)
 * - label, value, sub, id, sub_id, tooltip, icon, icon_bg, icon_color, col_class
 */
$variant = (string)($props['variant'] ?? 'saas');
$label = (string)($props['label'] ?? '');
$value = (string)($props['value'] ?? '0');
$sub = (string)($props['sub'] ?? '');
$idAttr = !empty($props['id']) ? ' id="' . UiHelper::e($props['id']) . '"' : '';
$subIdAttr = !empty($props['sub_id']) ? ' id="' . UiHelper::e($props['sub_id']) . '"' : '';
$colClass = (string)($props['col_class'] ?? '');

if ($variant === 'pro'):
    $icon = (string)($props['icon'] ?? 'bi-bar-chart');
    $iconBg = (string)($props['icon_bg'] ?? '#FFF7ED');
    $iconColor = (string)($props['icon_color'] ?? '#EA580C');
?>
<div class="sub-pro-kpi-card">
    <div class="sub-pro-kpi-icon" style="background: <?= UiHelper::e($iconBg) ?>; color: <?= UiHelper::e($iconColor) ?>;">
        <i class="bi <?= UiHelper::e($icon) ?>"></i>
    </div>
    <div>
        <div class="sub-pro-kpi-lbl"><?= UiHelper::e($label) ?></div>
        <div class="sub-pro-kpi-val num-tabular"<?= $idAttr ?>><?= UiHelper::e($value) ?></div>
        <?php if ($sub !== '' || !empty($props['sub_id'])): ?>
        <div class="text-muted num-tabular"<?= $subIdAttr ?> style="font-size: 11px;"><?= UiHelper::e($sub) ?></div>
        <?php endif; ?>
    </div>
</div>
<?php else:
    $tooltip = (string)($props['tooltip'] ?? '');
    $cardHtml = '<div class="saas-card p-3 h-100">'
        . '<div class="d-flex align-items-center justify-content-between mb-1">'
        . '<span class="text-muted fw-medium" style="font-size: 12px;">' . UiHelper::e($label) . '</span>'
        . ($tooltip !== '' ? '<i class="bi bi-info-circle text-muted" style="font-size: 11.5px;" title="' . UiHelper::e($tooltip) . '"></i>' : '')
        . '</div>'
        . '<div class="fw-bold text-dark num-tabular"' . $idAttr . ' style="font-size: 24px; letter-spacing: -0.02em;">' . UiHelper::e($value) . '</div>'
        . (($sub !== '' || !empty($props['sub_id'])) ? '<div class="text-muted mt-0.5 num-tabular"' . $subIdAttr . ' style="font-size: 11.5px;">' . UiHelper::e($sub) . '</div>' : '')
        . '</div>';
    if ($colClass !== '') {
        echo '<div class="' . UiHelper::e($colClass) . '">' . $cardHtml . '</div>';
    } else {
        echo $cardHtml;
    }
endif;
?>
