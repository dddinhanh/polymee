<?php
/**
 * Shared Component: Search & Filter Bar
 * Props: search_id, search_placeholder, search_oninput, search_width, filters_html, actions_html, class
 */
$searchId = (string)($props['search_id'] ?? '');
$searchPlaceholder = (string)($props['search_placeholder'] ?? 'Tìm kiếm...');
$searchOninput = (string)($props['search_oninput'] ?? '');
$searchWidth = (string)($props['search_width'] ?? '220px');
$filtersHtml = (string)($props['filters_html'] ?? '');
$actionsHtml = (string)($props['actions_html'] ?? '');
$extraClass = (string)($props['class'] ?? '');
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 <?= UiHelper::e($extraClass) ?>">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if ($searchId !== ''): ?>
        <div class="input-group input-group-sm" style="width: <?= UiHelper::e($searchWidth) ?>;">
            <span class="input-group-text border-end-0"><i class="bi bi-search" style="font-size: 11.5px;"></i></span>
            <input type="search" class="form-control form-control-sm border-start-0 ps-1" id="<?= UiHelper::e($searchId) ?>" placeholder="<?= UiHelper::e($searchPlaceholder) ?>"<?= $searchOninput !== '' ? ' oninput="' . UiHelper::e($searchOninput) . '"' : '' ?>>
        </div>
        <?php endif; ?>
        <?= $filtersHtml ?>
    </div>
    <?php if ($actionsHtml !== ''): ?>
    <div class="d-flex flex-wrap align-items-center gap-2"><?= $actionsHtml ?></div>
    <?php endif; ?>
</div>
