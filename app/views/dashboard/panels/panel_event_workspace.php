<?php
/**
 * PolyMee - Event Workspace Panel (Trung tâm Chi tiết Sự kiện 4 Tab)
 * Gom toàn bộ vòng đời 1 Sự kiện: Thông tin & Phòng -> Ca trực & CTV -> Minh chứng & Nghiệm thu -> Hợp đồng & Thù lao
 */
$wsEvents = $events ?? [];
$wsSessions = $sessions ?? [];
$wsShifts = $shifts ?? [];
$wsAccounting = $accountingList ?? [];
$wsLocations = $locations ?? [];
$wsCtvs = $ctvRoster ?? array_values(array_filter($allUsers ?? [], static fn($u) => in_array((int)($u['role_id'] ?? 0), [4, 6], true)));
$wsPayload = [
    'events' => $wsEvents,
    'sessions' => $wsSessions,
    'shifts' => $wsShifts,
    'assignments' => $wsAccounting,
    'locations' => $wsLocations,
    'ctvs' => $wsCtvs,
    'currentUserId' => (int)($currentUser['id'] ?? 0),
    'role' => $perms['role'] ?? 'CTV',
    'canCreateEvent' => !empty($perms['canCreateEvent']),
    'canDeleteAnyEvent' => !empty($perms['canDeleteAnyEvent']),
    'canCreateShift' => !empty($perms['canCreateShift']),
    'canManageCtvProfiles' => !empty($perms['canManageCtvProfiles']),
    'canVerifyLecturer' => !empty($perms['canVerifyLecturer']),
    'canApproveAccounting' => !empty($perms['canApproveAccounting']),
    'canRegisterShift' => !empty($perms['canRegisterShift']),
    'canSubmitProof' => !empty($perms['canSubmitProof']),
    'profileGateBlocksShift' => !empty($profileStatus['gateBlocksShift']),
    'profileGateTab' => $profileStatus['targetTab'] ?? 'identityPay',
    'csrfToken' => $csrfToken ?? ''
];
?>
<section class="spa-panel fade-in-up ws-workspace-panel" id="panelEventWorkspace" style="display:none !important; flex-direction: column;">
    <script>
        window.POLYMEE_WORKSPACE_DATA = <?= json_encode($wsPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>

    <!-- Header cố định gọn của Event Workspace -->
    <div class="ws-surface-card ws-compact-header flex-shrink-0">
        <div class="d-flex align-items-center justify-content-between gap-3 ws-header-top">
            <div class="d-flex align-items-center gap-2 ws-header-info" style="min-width: 0; flex: 1 1 0%;">
                <button type="button" class="btn btn-light border ws-btn-sm ws-back-btn flex-shrink-0" onclick="navigateToPage('events')">
                    <i class="bi bi-arrow-left"></i><span>Quay lại</span>
                </button>
                <span class="text-muted font-monospace flex-shrink-0" id="wsEventCodeBadge" style="font-size: 11.5px;">#EV-01</span>
                <h2 class="fw-semibold text-dark mb-0 text-truncate ws-event-title" id="wsEventTitle" style="letter-spacing: -0.02em;">Chi tiết sự kiện</h2>
                <span class="badge rounded-pill flex-shrink-0" id="wsEventStatusBadge" style="background: #ECFDF5; color: #059669; font-size: 11px; font-weight: 500; padding: 4px 10px;">Đang mở</span>
            </div>
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <div class="d-none d-lg-flex align-items-center gap-2 text-muted flex-shrink-0 ws-header-meta" id="wsEventMeta"></div>
                <?php if (!empty($perms['canCreateEvent']) || !empty($perms['canVerifyLecturer']) || !empty($perms['canViewAllAccounting'])): ?>
                <button type="button" class="btn btn-outline-secondary ws-btn-sm flex-shrink-0" id="wsBtnPostEventReport" onclick="openPostEventAiReportModal(activeWorkspaceEventId)" title="AI tổng hợp số liệu thật và xuất báo cáo chuẩn Bộ môn / CTSV">
                    <i class="bi bi-stars" style="color: #EA580C;"></i><span>AI Báo cáo tổng kết</span>
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- 4 Tabs dạng underline tinh tế -->
        <div class="d-flex gap-3 ws-compact-tabs ws-underline-tabs" role="tablist">
            <button type="button" class="ws-tab-underline ws-tab-btn" data-ws-tab="1" onclick="switchWorkspaceTab(1)">
                <i class="bi bi-info-circle"></i> 1. Thông tin &amp; Địa điểm
            </button>
            <button type="button" class="ws-tab-underline ws-tab-btn" data-ws-tab="2" onclick="switchWorkspaceTab(2)">
                <i class="bi bi-people"></i> 2. Ca trực &amp; CTV <span class="ws-tab-count" id="wsTabCountShifts">0</span>
            </button>
            <button type="button" class="ws-tab-underline ws-tab-btn" data-ws-tab="3" onclick="switchWorkspaceTab(3)">
                <i class="bi bi-file-earmark-check"></i> 3. Minh chứng &amp; Nghiệm thu <span class="ws-tab-count" id="wsTabCountProofs">0</span>
            </button>
            <button type="button" class="ws-tab-underline ws-tab-btn" data-ws-tab="4" onclick="switchWorkspaceTab(4)">
                <i class="bi bi-receipt"></i> 4. Hợp đồng &amp; Thù lao <span class="ws-tab-count" id="wsTabCountContracts">0</span>
            </button>
        </div>
    </div>

    <!-- Nội dung Fit-to-Viewport theo từng Tab -->
    <div class="ws-body-scroll flex-1" style="min-height: 0;">
        <!-- TAB 1: THÔNG TIN & ĐỊA ĐIỂM (CSS Grid 2 CỘT: FORM + TỔNG QUAN & AI) -->
        <div id="wsTabPane1" class="ws-tab-pane d-none">
            <div class="ws-tab1-grid">
                <div class="ws-surface-card ws-form-card">
                    <?php UiHelper::render('section_header', ['title' => 'Thông tin sự kiện', 'icon' => 'bi-info-circle']); ?>
                    <!-- Chế độ chỉ xem cho CTV / người không có quyền sửa -->
                    <div id="wsReadOnlyEventCard" class="d-none">
                        <div class="row g-2.5 mb-2.5">
                            <div class="col-12 col-md-8">
                                <div class="text-muted" style="font-size: 11.5px;">Tên sự kiện</div>
                                <div class="fw-semibold text-dark mt-0.5" id="wsRoTitle" style="font-size: 14.5px;">—</div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="text-muted" style="font-size: 11.5px;">Trạng thái</div>
                                <div class="fw-medium text-dark mt-0.5" id="wsRoStatus" style="font-size: 13px;">—</div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="text-muted" style="font-size: 11.5px;">Phòng / Hội trường</div>
                                <div class="fw-medium text-dark mt-0.5" id="wsRoLocation" style="font-size: 13px;">—</div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="text-muted" style="font-size: 11.5px;">Bộ môn phụ trách</div>
                                <div class="fw-medium text-dark mt-0.5" id="wsRoDepartment" style="font-size: 13px;">—</div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="text-muted" style="font-size: 11.5px;">Thời gian tổ chức</div>
                                <div class="fw-medium text-dark mt-0.5 num-tabular" id="wsRoTime" style="font-size: 13px;">—</div>
                            </div>
                            <div class="col-12">
                                <div class="text-muted mb-1" style="font-size: 11.5px;">Mô tả sự kiện</div>
                                <div class="p-2.5 rounded-3 bg-light border text-dark" id="wsRoDescription" style="font-size: 12.5px; line-height: 1.45;">—</div>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end pt-2.5 border-top" style="border-color: rgba(17,17,17,0.06) !important;">
                            <button type="button" class="btn btn-dark ws-action-btn" onclick="switchWorkspaceTab(2)">
                                <span>Xem &amp; Đăng ký ca trực</span> <i class="bi bi-arrow-right"></i>
                            </button>
                        </div>
                    </div>

                    <form id="wsEventEditForm" class="ws-edit-form" onsubmit="handleWorkspaceEventUpdate(event)">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                        <input type="hidden" name="event_id" id="wsEditEventId" value="">
                        <div class="row g-2 ws-form-fields-row">
                            <div class="col-12 col-md-8">
                                <label class="form-label fw-medium text-dark mb-1 ws-field-label">Tên sự kiện <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="wsEditTitle" class="form-control ws-field-control" required>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-medium text-dark mb-1 ws-field-label">Trạng thái</label>
                                <select name="status" id="wsEditStatus" class="form-select ws-field-control">
                                    <option value="Published">Đã công bố (Mở tuyển)</option>
                                    <option value="Completed">Đã hoàn thành</option>
                                    <option value="Draft">Bản nháp</option>
                                    <option value="Cancelled">Đã hủy</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-1" style="min-width: 0;">
                                    <label class="form-label fw-medium text-dark mb-0 text-truncate ws-field-label">Phòng / Hội trường <span class="text-danger">*</span></label>
                                    <span class="text-muted num-tabular text-nowrap flex-shrink-0 ws-field-hint" id="wsEditLocationCapacity">—</span>
                                </div>
                                <select name="location_id" id="wsEditLocation" class="form-select ws-field-control" onchange="updateWorkspaceLocationCapacityHint()">
                                    <?php foreach ($wsLocations as $loc): ?>
                                    <option value="<?= (int)$loc['id'] ?>" data-capacity="<?= (int)$loc['capacity'] ?>"><?= htmlspecialchars($loc['name']) ?> (<?= (int)$loc['capacity'] ?> chỗ)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label fw-medium text-dark mb-1 ws-field-label">Bộ môn phụ trách <span class="text-danger">*</span></label>
                                <input type="text" name="department" id="wsEditDepartment" class="form-control ws-field-control">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-medium text-dark mb-1 ws-field-label">Bắt đầu <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="start_time" id="wsEditStart" class="form-control ws-field-control">
                            </div>
                            <div class="col-12 col-sm-6">
                                <label class="form-label fw-medium text-dark mb-1 ws-field-label">Kết thúc <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="end_time" id="wsEditEnd" class="form-control ws-field-control">
                            </div>
                            <div class="col-12 ws-form-desc-col">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label class="form-label fw-medium text-dark mb-0 ws-field-label">Mô tả sự kiện</label>
                                    <span class="text-muted num-tabular ws-field-hint" id="wsEditDescCount">0 / 10.000</span>
                                </div>
                                <textarea name="description" id="wsEditDescription" class="form-control ws-field-control ws-compact-textarea" rows="7" maxlength="10000" oninput="updateWorkspaceDescCount()"></textarea>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap flex-md-nowrap justify-content-between align-items-center gap-2 mt-2.5 pt-2.5 border-top ws-crud-actions" style="border-color: rgba(17,17,17,0.06) !important;" id="wsEventCrudActions">
                            <button type="button" class="btn btn-outline-danger ws-action-btn" id="wsBtnDeleteEvent" onclick="handleWorkspaceEventDelete()">
                                <i class="bi bi-trash3"></i><span>Xóa sự kiện</span>
                            </button>
                            <div class="d-flex align-items-center gap-2 flex-shrink-0 ws-crud-actions-right">
                                <button type="button" class="btn btn-outline-secondary ws-action-btn" onclick="resetWorkspaceEventForm()">
                                    <i class="bi bi-arrow-counterclockwise"></i><span>Khôi phục</span>
                                </button>
                                <button type="submit" class="btn text-white fw-medium ws-action-btn" id="wsBtnSaveEvent" style="background: #EA580C; border-color: #EA580C;">
                                    <i class="bi bi-check2"></i><span>Lưu thay đổi</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="ws-overview-col">
                    <div class="ws-surface-card ws-overview-card">
                        <?php UiHelper::render('section_header', ['title' => 'Tổng quan sự kiện', 'icon' => 'bi-bar-chart', 'class' => 'mb-2 pb-2']); ?>
                        <div id="wsOverviewKvList"></div>
                    </div>

                    <div class="ws-ai-hint-card" id="wsTab1AiHintCard">
                        <div class="d-flex align-items-center justify-content-between mb-1.5">
                            <span class="fw-semibold text-dark" style="font-size: 13px;"><i class="bi bi-stars me-1" style="color: #EA580C;"></i>Gợi ý từ AI</span>
                        </div>
                        <p class="mb-2.5 text-muted" id="wsTab1AiHintText" style="font-size: 12px; line-height: 1.45;"></p>
                        <button type="button" class="btn w-100 fw-medium ws-action-btn" id="wsTab1AiCtaBtn" onclick="openSmartCtvMatchFromTab1()" style="background: #FFFFFF; border: 1px solid rgba(234,88,12,0.35); color: #EA580C;">
                            <i class="bi bi-stars"></i><span>AI Gợi ý CTV rảnh</span><i class="bi bi-chevron-right" style="font-size: 11px;"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 2: BUỔI HOẠT ĐỘNG & CA TRỰC CTV -->
        <div id="wsTabPane2" class="ws-tab-pane d-none">
            <!-- 4 KPI Cards Chuẩn Mockup (Tổng CTV, Số ca trực, Tổng thù lao dự kiến, Tiến độ phân công) -->
            <div class="sub-pro-kpi-grid mb-3" id="wsTab2KpiStrip">
                <?php
                UiHelper::render('kpi_card', ['variant' => 'pro', 'label' => 'Tổng CTV', 'value' => '0 / 0', 'id' => 'wsKpi2Ctv', 'icon' => 'bi-people', 'icon_bg' => '#FFF7ED', 'icon_color' => '#EA580C']);
                UiHelper::render('kpi_card', ['variant' => 'pro', 'label' => 'Số ca trực', 'value' => '0', 'id' => 'wsKpi2Shifts', 'icon' => 'bi-layers', 'icon_bg' => '#EEF2FF', 'icon_color' => '#4F46E5']);
                UiHelper::render('kpi_card', ['variant' => 'pro', 'label' => 'Tổng thù lao dự kiến', 'value' => '0 đ', 'id' => 'wsKpi2Budget', 'icon' => 'bi-coin', 'icon_bg' => '#FEF3C7', 'icon_color' => '#D97706']);
                ?>
                <div class="sub-pro-kpi-card flex-column align-items-stretch justify-content-center gap-1.5">
                    <div class="d-flex align-items-center justify-content-between">
                        <span class="sub-pro-kpi-lbl m-0">Tiến độ phân công</span>
                        <span class="badge rounded-pill num-tabular" id="wsKpi2PctBadge" style="background: #ECFDF5; color: #059669; font-size: 11px;">0%</span>
                    </div>
                    <div class="w-100 rounded-pill overflow-hidden" style="height: 7px; background: #E2E8F0;">
                        <div id="wsKpi2PctBar" style="width: 0%; height: 100%; background: #10B981; border-radius: 999px; transition: width 0.25s ease;"></div>
                    </div>
                </div>
            </div>
            <!-- Inline Form Tạo/Sửa Buổi Hoạt Động -->
            <div id="wsInlineSessionFormCard" class="d-none bg-white border rounded-3 p-3 mb-3" style="border-color: #E5E7EB !important;">
                <div class="d-flex align-items-center justify-content-between mb-2 pb-1.5 border-bottom">
                    <span class="fw-bold text-dark" id="wsInlineSessionFormTitle" style="font-size: 13.5px;">Thêm buổi hoạt động mới</span>
                    <button type="button" class="btn btn-sm btn-light py-0 px-2" onclick="closeWorkspaceSessionForm()">Đóng</button>
                </div>
                <form id="wsInlineSessionForm" onsubmit="handleWorkspaceSessionSave(event)">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                    <input type="hidden" name="event_id" id="wsSessionEventId" value="">
                    <input type="hidden" name="session_id" id="wsSessionEditId" value="">
                    <div class="row g-2">
                        <div class="col-12 col-md-4">
                            <label class="form-label mb-1" style="font-size: 11.5px;">Tên buổi hoạt động *</label>
                            <input type="text" name="title" id="wsSessionTitle" class="form-control form-control-sm" placeholder="VD: Workshop 1 hoặc Chung kết" required>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label mb-1" style="font-size: 11.5px;">Loại buổi</label>
                            <select name="session_type" id="wsSessionType" class="form-select form-select-sm">
                                <option value="workshop">Workshop</option>
                                <option value="preliminary">Thi duyệt / Sơ khảo</option>
                                <option value="rehearsal">Tổng duyệt</option>
                                <option value="finale">Chung kết / Trao giải</option>
                                <option value="main">Sự kiện chính</option>
                                <option value="other">Khác</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label mb-1" style="font-size: 11.5px;">Phòng / Địa điểm *</label>
                            <select name="location_id" id="wsSessionLocation" class="form-select form-select-sm" required>
                                <?php foreach ($wsLocations as $loc): ?>
                                <option value="<?= (int)$loc['id'] ?>"><?= htmlspecialchars($loc['name']) ?> (<?= (int)$loc['capacity'] ?> chỗ)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-3">
                            <label class="form-label mb-1" style="font-size: 11.5px;">Tuyển CTV?</label>
                            <select name="requires_ctv" id="wsSessionRequiresCtv" class="form-select form-select-sm">
                                <option value="1">Có tuyển / phân công CTV</option>
                                <option value="0">Không cần CTV</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label mb-1" style="font-size: 11.5px;">Bắt đầu *</label>
                            <input type="datetime-local" name="start_time" id="wsSessionStart" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label mb-1" style="font-size: 11.5px;">Kết thúc *</label>
                            <input type="datetime-local" name="end_time" id="wsSessionEnd" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label mb-1" style="font-size: 11.5px;">Ghi chú / Thiết bị</label>
                            <input type="text" name="notes" id="wsSessionNotes" class="form-control form-control-sm" placeholder="VD: Cần 2 micro không dây, máy chiếu...">
                        </div>
                        <div class="col-12 col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-dark btn-sm w-100">Lưu buổi</button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Inline Form Tạo/Sửa Ca Trực -->
            <div id="wsInlineShiftFormCard" class="d-none bg-white border rounded-3 p-3 mb-3" style="border-color: #E5E7EB !important;">
                <div class="d-flex align-items-center justify-content-between mb-2 pb-1.5 border-bottom">
                    <span class="fw-bold text-dark" id="wsInlineShiftFormTitle" style="font-size: 13.5px;">Thêm ca trực mới</span>
                    <button type="button" class="btn btn-sm btn-light py-0 px-2" onclick="closeWorkspaceShiftForm()">Đóng</button>
                </div>
                <form id="wsInlineShiftForm" onsubmit="handleWorkspaceShiftSave(event)">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                    <input type="hidden" name="event_id" id="wsShiftEventId" value="">
                    <input type="hidden" name="session_id" id="wsShiftSessionId" value="">
                    <input type="hidden" name="shift_id" id="wsShiftEditId" value="">
                    <div class="row g-2">
                        <div class="col-12 col-md-4">
                            <label class="form-label mb-1" style="font-size: 11.5px;">Tên ca trực *</label>
                            <input type="text" name="name" id="wsShiftName" class="form-control form-control-sm" placeholder="VD: Ca 1: Đón khách VIP" required>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label mb-1" style="font-size: 11.5px;">Loại ca</label>
                            <select name="shift_type" id="wsShiftType" class="form-select form-select-sm">
                                <option value="FACILITY">Hậu cần / CSVC</option>
                                <option value="MEDIA">Media (Quay/Chụp)</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label mb-1" style="font-size: 11.5px;">Chỉ tiêu CTV</label>
                            <input type="number" name="target_qty" id="wsShiftTarget" class="form-control form-control-sm" value="3" min="1" max="50" required>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label mb-1" style="font-size: 11.5px;">Thù lao (VNĐ)</label>
                            <input type="number" name="remuneration_amount" id="wsShiftPay" class="form-control form-control-sm" value="150000" min="0" step="10000" required>
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label mb-1" style="font-size: 11.5px;">Điểm uy tín</label>
                            <input type="number" name="points" id="wsShiftPoints" class="form-control form-control-sm" value="15" min="5" max="100" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label mb-1" style="font-size: 11.5px;">Bắt đầu *</label>
                            <input type="datetime-local" name="start_time" id="wsShiftStart" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label mb-1" style="font-size: 11.5px;">Kết thúc *</label>
                            <input type="datetime-local" name="end_time" id="wsShiftEnd" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label mb-1" style="font-size: 11.5px;">Yêu cầu kỹ năng</label>
                            <input type="text" name="skill_required" id="wsShiftSkill" class="form-control form-control-sm" placeholder="VD: Media, Giao tiếp...">
                        </div>
                        <div class="col-12 col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-dark btn-sm w-100">Lưu ca trực</button>
                        </div>
                    </div>
                </form>
            </div>

            <div id="wsShiftsListContainer" class="d-flex flex-column gap-2.5"></div>
        </div>

        <!-- TAB 3: MINH CHỨNG & NGHIỆM THU (NỘP INLINE & ĐỐI SOÁT 2 CỘT INLINE) -->
        <div id="wsTabPane3" class="ws-tab-pane d-none">
            <?php if (!empty($perms['canVerifyLecturer'])): ?>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2.5 bg-white border rounded-3 p-2.5" style="border-color: #E5E7EB !important;">
                <span class="text-muted" style="font-size: 12.5px;"><i class="bi bi-shield-check me-1 text-dark"></i>AI Pre-Audit đối chiếu thời gian nộp, link Drive và điều kiện hồ sơ CCCD/STK trước khi duyệt.</span>
                <button type="button" class="btn btn-outline-secondary ws-btn-sm" onclick="runAiPreAuditInWorkspace()">
                    <i class="bi bi-stars text-warning"></i><span>AI Kiểm tra sơ bộ minh chứng</span>
                </button>
            </div>
            <div id="wsPreAuditBox" class="d-none mb-2.5 p-3 rounded-3 border bg-white" style="border-color: #FED7AA !important; font-size: 12.5px;"></div>
            <?php endif; ?>
            <div id="wsProofsContainer" class="d-flex flex-column gap-2.5"></div>
        </div>

        <!-- TAB 4: HỢP ĐỒNG & THÙ LAO (XÁC NHẬN CHI TRẢ & IN A4) -->
        <div id="wsTabPane4" class="ws-tab-pane d-none">
            <div id="wsContractsContainer" class="d-flex flex-column gap-2.5"></div>
        </div>
    </div>
</section>
