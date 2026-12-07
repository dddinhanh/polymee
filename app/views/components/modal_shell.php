<?php
/**
 * Shared Component: Modal Shell
 * Props: id, title, title_id, subtitle, subtitle_id, icon, size ('modal-lg'|'modal-xl'|''),
 *        header_actions_html, body_html, footer_html
 */
$id = (string)($props['id'] ?? 'polymeeSharedModal');
$title = (string)($props['title'] ?? '');
$titleId = (string)($props['title_id'] ?? ($id . 'Title'));
$subtitle = (string)($props['subtitle'] ?? '');
$subtitleId = (string)($props['subtitle_id'] ?? '');
$icon = (string)($props['icon'] ?? '');
$size = (string)($props['size'] ?? 'modal-lg');
$headerActionsHtml = (string)($props['header_actions_html'] ?? '');
$bodyHtml = (string)($props['body_html'] ?? '');
$footerHtml = (string)($props['footer_html'] ?? '');
?>
<div class="modal fade" id="<?= UiHelper::e($id) ?>" tabindex="-1" aria-labelledby="<?= UiHelper::e($titleId) ?>" aria-hidden="true">
    <div class="modal-dialog <?= UiHelper::e($size) ?> modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-white border-bottom py-2.5 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2" style="border-color: rgba(17,17,17,0.08) !important;">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <?php if ($icon !== ''): ?>
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px; background: #FFF7ED; color: #EA580C;">
                        <i class="bi <?= UiHelper::e($icon) ?>"></i>
                    </span>
                    <?php endif; ?>
                    <div class="min-w-0">
                        <h5 class="modal-title fw-semibold text-dark mb-0 text-truncate" id="<?= UiHelper::e($titleId) ?>" style="font-size: 15px;"><?= UiHelper::e($title) ?></h5>
                        <?php if ($subtitle !== '' || $subtitleId !== ''): ?>
                        <div class="text-muted text-truncate"<?= $subtitleId !== '' ? ' id="' . UiHelper::e($subtitleId) . '"' : '' ?> style="font-size: 11.5px;"><?= UiHelper::e($subtitle) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
                    <?= $headerActionsHtml ?>
                    <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
            </div>
            <div class="modal-body p-3 p-md-4">
                <?= $bodyHtml ?>
            </div>
            <?php if ($footerHtml !== ''): ?>
            <div class="modal-footer bg-white border-top py-2.5 px-3 px-md-4" style="border-color: rgba(17,17,17,0.08) !important;">
                <?= $footerHtml ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
