<?php
/**
 * PolyMee - Event Workspace Panel (Trung tâm Chi tiết Sự kiện 4 Tab)
 * Gom toàn bộ vòng đời 1 Sự kiện: Thông tin & Phòng -> Ca trực & CTV -> Minh chứng & Nghiệm thu -> Hợp đồng & Thù lao
 */
$wsEvents = $events ?? [];
$wsShifts = $shifts ?? [];
$wsAccounting = $accountingList ?? [];
$wsLocations = $locations ?? [];
$wsCtvs = array_values(array_filter($allUsers ?? [], static fn($u) => in_array((int)($u['role_id'] ?? 0), [4, 6], true)));
$wsPayload = [
    'events' => $wsEvents,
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
<section class="spa-panel fade-in-up" id="panelEventWorkspace" style="display:none !important; flex-direction: column;">
    <script>
        window.POLYMEE_WORKSPACE_DATA = <?= json_encode($wsPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>

    <!-- Header cố định của Event Workspace -->
    <div class="bg-white border rounded-3 p-3 p-md-3.5 mb-3 flex-shrink-0" style="border-color: #E5E7EB !important;">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
            <div style="min-width: 0;">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5 py-0.5" onclick="navigateToPage('events')" style="font-size: 12px;">
                        <i class="bi bi-arrow-left me-1"></i> Sự kiện
                    </button>
                    <span class="text-muted font-monospace" id="wsEventCodeBadge" style="font-size: 11.5px;">#EV-01</span>
                    <span class="badge rounded-pill" id="wsEventStatusBadge" style="background: #ECFDF5; color: #059669; font-size: 11px;">Đang mở</span>
                </div>
                <h2 class="fw-bold text-dark mb-1 text-truncate" id="wsEventTitle" style="font-size: 18px; letter-spacing: -0.02em;">Chi tiết sự kiện</h2>
                <div class="d-flex flex-wrap align-items-center gap-2 text-muted" id="wsEventMeta" style="font-size: 12.5px;"></div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="summarizeCurrentEventWithAi()">
                    <i class="bi bi-stars me-1 text-warning"></i> AI Tóm tắt tiến độ
                </button>
                <?php if (!empty($perms['canCreateShift'])): ?>
                <button type="button" class="btn btn-dark btn-sm rounded-pill px-3" onclick="openInlineAddShiftInWorkspace()">
                    <i class="bi bi-plus-lg me-1"></i> Thêm ca trực
                </button>
                <?php endif; ?>
            </div>
        </div>

        <!-- Khung hiển thị tóm tắt AI inline (ẩn cho tới khi bấm nút AI Tóm tắt) -->
        <div id="wsAiSummaryBox" class="d-none mt-2.5 p-2.5 rounded-3 border" style="background: #FFFBF5; border-color: #FED7AA !important; font-size: 12.5px;"></div>

        <!-- 4 Tabs theo đúng trình tự nghiệp vụ -->
        <div class="d-flex flex-wrap gap-2 mt-3 pt-2.5 border-top" style="border-color: #F1F5F9 !important;" role="tablist">
            <button type="button" class="btn btn-sm rounded-pill px-3 ws-tab-btn" data-ws-tab="1" onclick="switchWorkspaceTab(1)">
                1. Thông tin &amp; Địa điểm
            </button>
            <button type="button" class="btn btn-sm rounded-pill px-3 ws-tab-btn" data-ws-tab="2" onclick="switchWorkspaceTab(2)">
                2. Ca trực &amp; CTV <span class="badge bg-light text-dark ms-1" id="wsTabCountShifts">0</span>
            </button>
            <button type="button" class="btn btn-sm rounded-pill px-3 ws-tab-btn" data-ws-tab="3" onclick="switchWorkspaceTab(3)">
                3. Minh chứng &amp; Nghiệm thu <span class="badge bg-light text-dark ms-1" id="wsTabCountProofs">0</span>
            </button>
            <button type="button" class="btn btn-sm rounded-pill px-3 ws-tab-btn" data-ws-tab="4" onclick="switchWorkspaceTab(4)">
                4. Hợp đồng &amp; Thù lao <span class="badge bg-light text-dark ms-1" id="wsTabCountContracts">0</span>
            </button>
        </div>
    </div>

    <!-- Nội dung cuộn gọn theo từng Tab -->
    <div class="flex-1 overflow-y-auto" style="min-height: 0;">
        <!-- TAB 1: THÔNG TIN & ĐỊA ĐIỂM (CRUD SỰ KIỆN INLINE) -->
        <div id="wsTabPane1" class="ws-tab-pane d-none">
            <div class="bg-white border rounded-3 p-3 p-md-4" style="border-color: #E5E7EB !important;">
                <form id="wsEventEditForm" onsubmit="handleWorkspaceEventUpdate(event)">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                    <input type="hidden" name="event_id" id="wsEditEventId" value="">
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label class="form-label fw-semibold" style="font-size: 12.5px;">Tên sự kiện</label>
                            <input type="text" name="title" id="wsEditTitle" class="form-control" required>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold" style="font-size: 12.5px;">Trạng thái</label>
                            <select name="status" id="wsEditStatus" class="form-select">
                                <option value="Published">Đã công bố (Mở tuyển)</option>
                                <option value="Completed">Đã hoàn thành</option>
                                <option value="Draft">Bản nháp</option>
                                <option value="Cancelled">Đã hủy</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold" style="font-size: 12.5px;">Phòng / Hội trường</label>
                            <select name="location_id" id="wsEditLocation" class="form-select">
                                <?php foreach ($wsLocations as $loc): ?>
                                <option value="<?= (int)$loc['id'] ?>"><?= htmlspecialchars($loc['name']) ?> (<?= (int)$loc['capacity'] ?> chỗ)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-semibold" style="font-size: 12.5px;">Bộ môn phụ trách</label>
                            <input type="text" name="department" id="wsEditDepartment" class="form-control">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label fw-semibold" style="font-size: 12.5px;">Bắt đầu</label>
                            <input type="datetime-local" name="start_time" id="wsEditStart" class="form-control">
                        </div>
                        <div class="col-6 col-md-2">
                            <label class="form-label fw-semibold" style="font-size: 12.5px;">Kết thúc</label>
                            <input type="datetime-local" name="end_time" id="wsEditEnd" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" style="font-size: 12.5px;">Mô tả sự kiện</label>
                            <textarea name="description" id="wsEditDescription" class="form-control" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top" id="wsEventCrudActions">
                        <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3" id="wsBtnDeleteEvent" onclick="handleWorkspaceEventDelete()">
                            <i class="bi bi-trash3 me-1"></i> Xóa sự kiện
                        </button>
                        <button type="submit" class="btn btn-dark btn-sm rounded-pill px-4" id="wsBtnSaveEvent">
                            <i class="bi bi-check2 me-1"></i> Lưu thay đổi sự kiện
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- TAB 2: CA TRỰC & CTV (THÊM/SỬA/XÓA CA INLINE + ĐĂNG KÝ / PHÂN CÔNG + AI GỢI Ý) -->
        <div id="wsTabPane2" class="ws-tab-pane d-none">
            <!-- Inline Form Tạo/Sửa Ca Trực -->
            <div id="wsInlineShiftFormCard" class="d-none bg-white border rounded-3 p-3 mb-3" style="border-color: #E5E7EB !important;">
                <div class="d-flex align-items-center justify-content-between mb-2 pb-1.5 border-bottom">
                    <span class="fw-bold text-dark" id="wsInlineShiftFormTitle" style="font-size: 13.5px;">Thêm ca trực mới</span>
                    <button type="button" class="btn btn-sm btn-light py-0 px-2" onclick="closeWorkspaceShiftForm()">Đóng</button>
                </div>
                <form id="wsInlineShiftForm" onsubmit="handleWorkspaceShiftSave(event)">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                    <input type="hidden" name="event_id" id="wsShiftEventId" value="">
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
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="runAiPreAuditInWorkspace()">
                    <i class="bi bi-stars text-warning me-1"></i> AI Kiểm tra sơ bộ minh chứng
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
