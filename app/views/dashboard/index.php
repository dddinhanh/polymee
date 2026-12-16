<?php
/**
 * PolyMee - Dashboard Single Page Application
 * Áp dụng phân quyền chuẩn RBAC theo BA Report v1.0 & Usecase specifications
 */
require_once APP_ROOT . '/app/helpers/RolePermissionHelper.php';
require_once APP_ROOT . '/app/helpers/UiHelper.php';
$perms = $permissions ?? RolePermissionHelper::getPermissions($currentUser ?? null);
$userRole = $perms['role'];
$ctvRoster = array_values(array_filter($allUsers ?? [], fn($u) => (int)($u['is_active'] ?? 1) === 1 && (in_array((int)($u['role_id'] ?? 0), [4, 6], true) || in_array($u['role_name'] ?? '', ['Student', 'Media'], true))));
?>
<!-- Lucian UX/UI Prompt #040 · MIT License (c) 2026 Seokwoooo · https://lucianlabs.dev/uxui-prompt/#040 -->
<!DOCTYPE html>
<html lang="vi" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="dark light">
    <title><?= htmlspecialchars($pageTitle ?? 'PolyMee Operations & Accounting Hub - FPT Polytechnic') ?></title>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- FontAwesome 6 Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- PolyMee Design-Engineered Stylesheet (design-taste-frontend-v1) -->
    <?php $pubDir = realpath(__DIR__ . '/../../../public') ?: (__DIR__ . '/../../../public'); ?>
    <link rel="stylesheet" href="/assets/css/tokens.css?v=<?= @filemtime($pubDir . '/assets/css/tokens.css') ?: 1 ?>">
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= @filemtime($pubDir . '/assets/css/style.css') ?: 1 ?>">
    <link rel="stylesheet" href="/assets/css/dashboard.css?v=<?= @filemtime($pubDir . '/assets/css/dashboard.css') ?: 1 ?>">
    <link rel="stylesheet" href="/assets/css/studio_theme.css?v=<?= @filemtime($pubDir . '/assets/css/studio_theme.css') ?: 1 ?>">
</head>
<body>

<div class="app-shell">
    <?php require __DIR__ . '/partials/sidebar.php'; ?>

    <main class="main-workspace">
        <?php require __DIR__ . '/partials/topbar.php'; ?>

        <div id="spaBodyContent">
            <?php if (!empty($profileStatus) && empty($profileStatus['isComplete'])): ?>
            <div class="mb-3 px-3 py-2.5 rounded-3 d-flex flex-wrap align-items-center justify-content-between gap-2" style="background: <?= !empty($profileStatus['gateBlocksShift']) ? '#FFF7ED' : '#F8FAFC' ?>; border: 1px solid <?= !empty($profileStatus['gateBlocksShift']) ? '#FED7AA' : '#E2E8F0' ?>;">
                <div class="d-flex align-items-center gap-2" style="min-width: 0;">
                    <i class="bi <?= !empty($profileStatus['gateBlocksShift']) ? 'bi-exclamation-triangle-fill text-warning' : 'bi-info-circle text-muted' ?>"></i>
                    <span style="font-size: 13px; color: #111827;">
                        <strong><?= !empty($profileStatus['gateBlocksShift']) ? 'Hồ sơ CTV chưa đầy đủ:' : 'Nhắc bổ sung thông tin Giảng viên:' ?></strong>
                        <?= htmlspecialchars($profileStatus['message']) ?>
                    </span>
                </div>
                <button type="button" class="btn btn-dark btn-sm rounded-pill px-3" onclick="navigateToProfileTab('<?= htmlspecialchars($profileStatus['targetTab'] ?? 'common') ?>')">
                    Hoàn thiện hồ sơ ngay <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </div>
            <?php endif; ?>

            <?php require __DIR__ . '/panels/panel_calendar.php'; ?>
            <?php require __DIR__ . '/panels/panel_event_workspace.php'; ?>
            <?php require __DIR__ . '/panels/panel_accounting.php'; ?>
            <?php require __DIR__ . '/panels/panel_student_payroll_profile.php'; ?>
            <?php require __DIR__ . '/panels/panel_my_shifts.php'; ?>
            <?php require __DIR__ . '/panels/panel_events.php'; ?>
            <?php require __DIR__ . '/panels/panel_ai_planner.php'; ?>
            <?php require __DIR__ . '/panels/panel_ai_governance.php'; ?>
            <?php require __DIR__ . '/panels/panel_submissions.php'; ?>
            <?php require __DIR__ . '/panels/panel_proof_detail.php'; ?>
            <?php require __DIR__ . '/panels/panel_contract_dossier.php'; ?>
            <?php require __DIR__ . '/panels/panel_profile_settings.php'; ?>
            <?php require __DIR__ . '/panels/panel_user_roles.php'; ?>
            <?php require __DIR__ . '/panels/panel_audit_trail.php'; ?>
            <?php require __DIR__ . '/panels/panel_overview_report.php'; ?>
            <?php require __DIR__ . '/panels/panel_shifts_sessions.php'; ?>
            <?php require __DIR__ . '/panels/panel_ctv_assignments.php'; ?>
            <?php require __DIR__ . '/panels/panel_rooms_booking.php'; ?>
            <?php require __DIR__ . '/panels/panel_explore_jobs.php'; ?>
            <?php require __DIR__ . '/panels/panel_my_proof_submission.php'; ?>
            <?php require __DIR__ . '/panels/panel_reports.php'; ?>
        </div> <!-- #spaBodyContent -->
    </main>
    <?php require __DIR__ . '/partials/mobile_nav.php'; ?>
</div>

<?php require __DIR__ . '/partials/modals.php'; ?>
<?php require __DIR__ . '/partials/ai_copilot_shell.php'; ?>

<div id="studioPillToast" class="studio-pill-toast" role="status" aria-live="polite"></div>

<!-- Bootstrap 5.3.3 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    window.POLYMEE_CSRF_TOKEN = <?= json_encode($csrfToken ?? '', JSON_UNESCAPED_UNICODE) ?>;
    window.POLYMEE_CAN_MANAGE_SHIFTS = <?= !empty($perms['canCreateShift']) ? 'true' : 'false' ?>;
    let rawShifts = <?= json_encode($shifts, JSON_UNESCAPED_UNICODE) ?>;
    let rawEvents = <?= json_encode($events, JSON_UNESCAPED_UNICODE) ?>;
    let rawSessions = <?= json_encode($sessions ?? [], JSON_UNESCAPED_UNICODE) ?>;
    const rawAccountingList = <?= json_encode($accountingList, JSON_UNESCAPED_UNICODE) ?>;
    window.ctvRosterData = <?= json_encode(array_values($ctvRoster ?? []), JSON_UNESCAPED_UNICODE) ?>;
    let rawCalendarNotes = <?= json_encode($calendarNotes ?? [], JSON_UNESCAPED_UNICODE) ?>;
    const rawAllUsers = <?= json_encode($allUsers ?? [], JSON_UNESCAPED_UNICODE) ?>;
    const rawRoles = <?= json_encode($roles ?? [], JSON_UNESCAPED_UNICODE) ?>;
    const rawActivityLogs = <?= json_encode($activityLogs ?? [], JSON_UNESCAPED_UNICODE) ?>;
    const currentUser = <?= json_encode($currentUser, JSON_UNESCAPED_UNICODE) ?>;
    const userPermissions = <?= json_encode($perms, JSON_UNESCAPED_UNICODE) ?>;
    window.currentUser = currentUser;
    window.userPermissions = userPermissions;
    window.POLYMEE_AI_NATIVE_STATE = <?= json_encode($aiNativeState ?? [], JSON_UNESCAPED_UNICODE) ?>;
</script>
<script src="/assets/js/modules/core_utils.js?v=<?= @filemtime($pubDir . '/assets/js/modules/core_utils.js') ?: 1 ?>"></script>
<script src="/assets/js/modules/ai_native_engine.js?v=<?= @filemtime($pubDir . '/assets/js/modules/ai_native_engine.js') ?: 1 ?>"></script>
<script src="/assets/js/modules/smart_ctv_matching.js?v=<?= @filemtime($pubDir . '/assets/js/modules/smart_ctv_matching.js') ?: 1 ?>"></script>
<script src="/assets/js/modules/post_event_report.js?v=<?= @filemtime($pubDir . '/assets/js/modules/post_event_report.js') ?: 1 ?>"></script>
<script src="/assets/js/modules/saas_drawer.js?v=<?= @filemtime($pubDir . '/assets/js/modules/saas_drawer.js') ?: 1 ?>"></script>
<script src="/assets/js/dashboard.js?v=<?= @filemtime($pubDir . '/assets/js/dashboard.js') ?: 1 ?>"></script>
<script src="/assets/js/reports_analytics.js?v=<?= @filemtime($pubDir . '/assets/js/reports_analytics.js') ?: 1 ?>"></script>
<script src="/assets/js/studio_motion.js?v=<?= @filemtime($pubDir . '/assets/js/studio_motion.js') ?: 1 ?>"></script>
</body>
</html>
