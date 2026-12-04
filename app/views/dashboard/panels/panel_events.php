            <?php
            $panelEventsList = $events ?? [];
            $isLecturerScoped = (($perms['role'] ?? '') === 'LECTURER');
            $lecturerDeptName = trim((string)($userProfile['department'] ?? $currentUser['department'] ?? ''));
            if ($isLecturerScoped && $lecturerDeptName !== '') {
                $lectDeptLower = mb_strtolower($lecturerDeptName);
                $curLectUid = (int)($currentUser['id'] ?? 0);
                $panelEventsList = array_values(array_filter($panelEventsList, function ($evRow) use ($lectDeptLower, $curLectUid) {
                    $evDept = mb_strtolower(trim((string)($evRow['department'] ?? '')));
                    return $evDept === $lectDeptLower || (int)($evRow['created_by'] ?? 0) === $curLectUid;
                }));
            }
            ?>
            <section class="spa-panel" id="panelEvents" style="display:none !important; flex-direction: column;">
                <!-- UNIFIED 8/4 WORKSPACE: AI EVENT PLANNER + DANH SÁCH SỰ KIỆN (TRÁI) & TRỢ LÝ AI POLYMEE (PHẢI) -->
                <div class="row g-3 flex-1 overflow-hidden" style="min-height: 0;">

                    <!-- CỘT CHÍNH (8 CỘT): AI EVENT PLANNER + DANH SÁCH SỰ KIỆN PHÍA DƯỚI -->
                    <div class="col-12 col-lg-8 d-flex flex-column gap-3 h-100 overflow-y-auto pe-1">

                        <?php if (!empty($perms['canCreateEvent'])): ?>
                        <!-- 1. AI EVENT PLANNER -->
                        <div class="d-flex flex-column gap-2.5 flex-shrink-0" id="eventsAiPlannerWorkspace">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div>
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-stars" style="color: #EA580C; font-size: 16px;"></i>
                                        <h5 class="fw-bold text-dark mb-0" style="font-size: 16px;">AI Event Planner</h5>
                                        <span class="badge rounded-pill px-2 py-0.5" style="background: #FFF7ED; color: #EA580C; border: 1px solid rgba(234, 88, 12, 0.22); font-size: 10.5px; font-weight: 600;">AI Native</span>
                                    </div>
                                    <div class="text-muted" style="font-size: 12px;">Lập kế hoạch sự kiện hoàn chỉnh, kiểm tra nguồn lực và tối ưu tổ chức cùng AI</div>
                                </div>
                            </div>

                            <!-- Stepper 4 bước -->
                            <div class="ai-planner-stepper flex-shrink-0" id="aiPlannerStepper">
                                <div class="ai-planner-step is-active" data-step="1">
                                    <span class="ai-planner-step-num">1</span>
                                    <span class="ai-planner-step-title">Mô tả yêu cầu</span>
                                    <span class="ai-planner-step-sub">Bạn mô tả sự kiện</span>
                                </div>
                                <div class="ai-planner-step" data-step="2">
                                    <span class="ai-planner-step-num">2</span>
                                    <span class="ai-planner-step-title">AI tạo kế hoạch</span>
                                    <span class="ai-planner-step-sub">Đề xuất buổi, phòng, CTV</span>
                                </div>
                                <div class="ai-planner-step" data-step="3">
                                    <span class="ai-planner-step-num">3</span>
                                    <span class="ai-planner-step-title">Kiểm tra &amp; tối ưu</span>
                                    <span class="ai-planner-step-sub">Đối chiếu dữ liệu thực tế</span>
                                </div>
                                <div class="ai-planner-step" data-step="4">
                                    <span class="ai-planner-step-num">4</span>
                                    <span class="ai-planner-step-title">Xác nhận &amp; tạo sự kiện</span>
                                    <span class="ai-planner-step-sub">Lưu vào hệ thống</span>
                                </div>
                            </div>

                            <!-- Card 1: Hội thoại & Mô tả yêu cầu -->
                            <div class="card border rounded-3 p-3.5 bg-white shadow-2xs" style="border-color: var(--fpt-slate-border) !important;">
                                <!-- Luồng hội thoại AI-Native -->
                                <div class="d-flex flex-column gap-2 mb-3" id="aiPlannerChatThread">
                                    <div class="d-flex align-items-start gap-2">
                                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 26px; height: 26px; background: #FFF7ED; color: #EA580C; font-size: 12px;">
                                            <i class="bi bi-stars"></i>
                                        </span>
                                        <div class="p-2.5 rounded-3" style="background: #FAFAFC; border: 1px solid var(--fpt-slate-border); font-size: 12.5px; color: #1D1D1F; line-height: 1.5; max-width: 92%;">
                                            Bạn muốn tổ chức sự kiện như thế nào? Hãy mô tả rõ tên sự kiện, thời gian dự kiến, sức chứa phòng, nhu cầu CTV (Media / Hậu cần) hoặc các yêu cầu đặc biệt nhé.
                                        </div>
                                    </div>
                                </div>

                                <div class="d-flex align-items-center justify-content-between mb-1.5">
                                    <span class="text-muted fw-medium" style="font-size: 11.5px;"><i class="bi bi-pencil-square me-1" style="color: #EA580C;"></i>Nhập yêu cầu tổ chức sự kiện</span>
                                    <button type="button" class="btn btn-link btn-sm text-muted text-decoration-none p-0" onclick="fillSampleAiEventPrompt()" style="font-size: 11.5px;">Điền mẫu</button>
                                </div>
                                <textarea id="aiEventPromptInput" class="form-control bg-light mb-1.5" rows="2" maxlength="500" placeholder="VD: Tổ chức workshop AI ngày 15/12, từ 8h đến 11h, cần phòng 100 người, 2 CTV Media và 4 CTV Hậu cần..." style="font-size: 12.5px; border-color: var(--fpt-border-divider); resize: none;" oninput="updateAiPromptCharCount()" onkeydown="if(event.key==='Enter' && !event.shiftKey){event.preventDefault();generateAiEventDraft();}"></textarea>
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
                                    <div class="d-flex flex-wrap align-items-center gap-1.5">
                                        <span class="text-muted me-1" style="font-size: 11.5px;">Gợi ý nhanh:</span>
                                        <button type="button" class="ai-planner-chip" onclick="applyQuickAiPlannerChip('Cuộc thi')">Cuộc thi</button>
                                        <button type="button" class="ai-planner-chip" onclick="applyQuickAiPlannerChip('Workshop')">Workshop</button>
                                        <button type="button" class="ai-planner-chip" onclick="applyQuickAiPlannerChip('Talkshow')">Talkshow</button>
                                        <button type="button" class="ai-planner-chip" onclick="applyQuickAiPlannerChip('Ngày hội')">Ngày hội</button>
                                        <button type="button" class="ai-planner-chip" onclick="applyQuickAiPlannerChip('Hội thảo')">Hội thảo</button>
                                        <span class="text-muted num-tabular ms-1" id="aiPromptCharCount" style="font-size: 11px;">0 / 500</span>
                                    </div>
                                    <button type="button" class="btn btn-sm px-3.5 fw-semibold text-white d-inline-flex align-items-center gap-1.5" onclick="generateAiEventDraft()" style="background: #EA580C; border-color: #EA580C; border-radius: 8px; height: 34px; font-size: 12.5px;">
                                        <i class="bi bi-stars"></i>
                                        <span>Tạo kế hoạch với AI</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Card 2: Bản kế hoạch đề xuất -->
                            <div class="card border rounded-3 p-3.5 bg-white shadow-2xs" style="border-color: var(--fpt-slate-border) !important;">
                                <div id="aiEventDraftPreviewBox">
                                    <div class="text-center py-3 text-muted" style="font-size: 12.5px;">
                                        <i class="bi bi-calendar2-week d-block mb-1" style="font-size: 20px; color: #94A3B8;"></i>
                                        Nhập mô tả sự kiện ở trên và bấm <strong>Tạo kế hoạch với AI</strong> để AI lập bảng phân rã ca trực, kiểm tra phòng trống và gợi ý CTV phù hợp.
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- 2. DANH SÁCH SỰ KIỆN & CA TRỰC (TIÊU ĐỀ ĐỨNG IM, CHỈ CUỘN DANH SÁCH) -->
                        <div class="card border rounded-3 p-3.5 bg-white shadow-2xs flex-shrink-0 d-flex flex-column overflow-hidden" style="border-color: var(--fpt-slate-border) !important; max-height: min(480px, 68vh);" id="eventsListSectionCard">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2.5 border-bottom mb-2.5 flex-shrink-0" style="border-color: rgba(0,0,0,0.06) !important;">
                                <div class="d-flex align-items-center gap-3 flex-wrap">
                                    <button type="button" class="event-tab-btn active" id="tabEvAll" onclick="filterEventsByTab('all')">
                                        <span>Tất cả</span>
                                        <span class="tab-count-pill" id="badgeCountAll"><?= count($panelEventsList) ?></span>
                                    </button>
                                    <button type="button" class="event-tab-btn" id="tabEvUpcoming" onclick="filterEventsByTab('upcoming')">
                                        <span>Sắp diễn ra</span>
                                    </button>
                                    <button type="button" class="event-tab-btn" id="tabEvEnded" onclick="filterEventsByTab('ended')">
                                        <span>Đã kết thúc</span>
                                    </button>
                                </div>

                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <div class="input-group input-group-sm" style="width: 190px;">
                                        <span class="input-group-text bg-white border-end-0 text-muted" style="padding-left: 10px; padding-right: 6px;">
                                            <i class="bi bi-search" style="font-size: 11.5px;"></i>
                                        </span>
                                        <input type="text" class="form-control form-control-sm border-start-0 ps-1" id="eventSearchInput" placeholder="Tìm tên sự kiện..." oninput="handleEventFilterChange()" style="font-size: 12px;">
                                    </div>
                                    <select class="form-select form-select-sm" id="eventDeptSelect" onchange="handleEventFilterChange()" style="width: 135px; border-radius: 8px; font-size: 12px; cursor: pointer;">
                                        <option value="">Bộ môn</option>
                                        <option value="Công nghệ Thông tin">Công nghệ thông tin</option>
                                        <option value="Ứng dụng Phần mềm">Ứng dụng phần mềm</option>
                                        <option value="Công tác Sinh viên">Công tác sinh viên</option>
                                        <option value="Thiết kế Đồ họa">Thiết kế đồ họa</option>
                                        <option value="Kinh tế & Quản trị">Kinh tế &amp; Quản trị</option>
                                        <option value="Du lịch - Nhà hàng">Du lịch &amp; Nhà hàng</option>
                                    </select>
                                    <?php if (!empty($perms['canCreateEvent'])): ?>
                                    <button type="button" class="btn btn-dark btn-sm rounded-pill px-3" onclick="toggleInlineCreateEvent()" style="white-space: nowrap;">
                                        <i class="bi bi-plus-lg me-1"></i> Tạo sự kiện
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if (!empty($perms['canCreateEvent'])): ?>
                            <!-- Inline Form Tạo Sự Kiện Thủ Công -->
                            <div id="inlineCreateEventCard" class="d-none mb-2.5 p-3 rounded-3 bg-light border flex-shrink-0" style="border-color: #E5E7EB !important;">
                                <div class="d-flex align-items-center justify-content-between mb-2 pb-1.5 border-bottom">
                                    <span class="fw-bold text-dark" style="font-size: 13.5px;"><i class="bi bi-calendar-plus me-1.5"></i>Tạo Sự Kiện Thủ Công</span>
                                    <button type="button" class="btn btn-sm btn-light py-0 px-2" onclick="toggleInlineCreateEvent()">Đóng</button>
                                </div>

                                <form id="inlineCreateEventForm" onsubmit="handleInlineCreateEvent(event)">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                                    <div class="row g-2">
                                        <div class="col-12 col-md-6">
                                            <input type="text" name="title" class="form-control form-control-sm" placeholder="Tên sự kiện *" required>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <select name="location_id" class="form-select form-select-sm" required>
                                                <?php foreach ($locations ?? [] as $loc): ?>
                                                <option value="<?= (int)$loc['id'] ?>"><?= htmlspecialchars($loc['name']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <input type="text" name="department" class="form-control form-control-sm" value="<?= htmlspecialchars($userProfile['department'] ?? 'Công nghệ Thông tin') ?>" placeholder="Bộ môn">
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <input type="datetime-local" name="start_time" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>T08:00" required>
                                        </div>
                                        <div class="col-6 col-md-4">
                                            <input type="datetime-local" name="end_time" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>T17:00" required>
                                        </div>
                                        <div class="col-12 col-md-4 d-flex gap-1.5">
                                            <input type="text" name="description" class="form-control form-control-sm" placeholder="Mô tả ngắn...">
                                            <button type="submit" class="btn btn-dark btn-sm px-3 flex-shrink-0">Lưu</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                            <?php endif; ?>

                            <!-- Danh sách Event Cards (Cuộn độc lập bên trong) -->
                            <div class="flex-1 overflow-y-auto pe-1" id="eventsListScrollArea" style="min-height: 0;">
                                <div class="d-flex flex-column gap-2" id="eventsListContainer">
                                <?php foreach ($panelEventsList as $e): ?>
                                <?php
                                $eventDate = substr($e['start_time'], 0, 10);
                                $dayNum = date('d', strtotime($e['start_time']));
                                $monthNum = date('m', strtotime($e['start_time']));
                                $dept = $e['department'] ?? 'Chung';
                                $isEventEnded = strtotime($e['end_time']) < time();

                                $deptColor = '#0284C7';
                                if (stripos($dept, 'Công nghệ') !== false || stripos($dept, 'CNTT') !== false) $deptColor = '#0284C7';
                                elseif (stripos($dept, 'Ứng dụng') !== false || stripos($dept, 'Phần mềm') !== false) $deptColor = '#7C3AED';
                                elseif (stripos($dept, 'Sinh viên') !== false) $deptColor = '#059669';
                                elseif (stripos($dept, 'Thiết kế') !== false || stripos($dept, 'Đồ họa') !== false) $deptColor = '#4F46E5';
                                elseif (stripos($dept, 'Kinh tế') !== false || stripos($dept, 'Quản trị') !== false) $deptColor = '#D97706';
                                elseif (stripos($dept, 'Du lịch') !== false || stripos($dept, 'Nhà hàng') !== false || stripos($dept, 'Khách sạn') !== false) $deptColor = '#E11D48';
                                ?>
                                <div class="event-row-card d-flex align-items-center justify-content-between p-2.5 px-3 rounded-3 border bg-white shadow-2xs"
                                     id="eventRow_<?= $e['id'] ?>"
                                     data-event-id="<?= $e['id'] ?>"
                                     data-date="<?= $eventDate ?>"
                                     data-day="<?= (int)$dayNum ?>"
                                     data-dept="<?= htmlspecialchars($dept) ?>"
                                     data-title="<?= htmlspecialchars(mb_strtolower($e['title'])) ?>"
                                     data-ended="<?= $isEventEnded ? '1' : '0' ?>"
                                     onclick="selectEventForAiContext(<?= (int)$e['id'] ?>)"
                                     ondblclick="openEventWorkspace(<?= (int)$e['id'] ?>, 2)">

                                    <div class="d-flex align-items-center gap-3" style="flex: 1 1 0%; min-width: 0;">
                                        <div class="event-date-box text-center py-1 px-1.5 flex-shrink-0" style="min-width: 48px;">
                                            <div class="event-date-day fw-bold num-tabular" style="font-size: 19px; line-height: 1;"><?= $dayNum ?></div>
                                            <div class="event-date-month fw-semibold text-muted" style="font-size: 10px; margin-top: 2px;">Tháng <?= $monthNum ?></div>
                                        </div>

                                        <div class="event-date-divider flex-shrink-0" style="width: 1px; height: 34px; background: #E2E8F0;"></div>

                                        <div class="event-info-box" style="flex: 1 1 0%; min-width: 0;">
                                            <div class="event-dept-tag fw-semibold text-truncate" style="font-size: 11px; color: <?= $deptColor ?>; line-height: 1.2;">
                                                <?= htmlspecialchars($dept) ?>
                                            </div>
                                            <h6 class="event-title-text fw-bold text-dark mb-0.5 text-truncate" style="font-size: 13.5px; line-height: 1.3;">
                                                <?= htmlspecialchars($e['title']) ?>
                                            </h6>
                                            <div class="event-loc-text text-muted text-truncate" style="font-size: 11.5px; line-height: 1.2;">
                                                <i class="bi bi-geo-alt me-1 text-danger"></i><?= htmlspecialchars($e['location_name'] ?? 'Hội trường') ?>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center gap-2.5 flex-shrink-0 ms-2">
                                        <span class="badge-status-published">
                                            <i class="bi bi-check-circle-fill"></i> Đã công bố
                                        </span>
                                        <div style="width: 1px; height: 16px; background: #E2E8F0;"></div>
                                        <span class="event-shift-count fw-medium num-tabular" style="font-size: 12px; color: #334155; white-space: nowrap;">
                                            <?= (int)($e['total_sessions'] ?? 1) ?> buổi • <?= (int)($e['total_shifts'] ?? 0) ?> ca • <?= (int)($e['total_ctv_approved'] ?? 0) ?>/<?= (int)($e['total_ctv_target'] ?? 0) ?> CTV
                                        </span>
                                        <button type="button" class="cal-crud-btn py-1 px-2" onclick="event.stopPropagation(); openEventWorkspace(<?= (int)$e['id'] ?>, 2)" title="Mở không gian quản lý chi tiết">
                                            Mở <i class="bi bi-chevron-right" style="font-size: 10px;"></i>
                                        </button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                                </div>
                            </div>

                            <div class="text-muted small mt-2.5 pt-2 border-top px-1 num-tabular flex-shrink-0" id="eventListFooterText" style="font-size: 11.5px; border-color: rgba(0,0,0,0.05) !important;">
                                Hiển thị <?= count($panelEventsList) ?> sự kiện<?= ($isLecturerScoped && $lecturerDeptName !== '') ? ' • Bộ môn ' . htmlspecialchars($lecturerDeptName) : ' trong hệ thống' ?>
                            </div>
                        </div>

                    </div>

                    <!-- CỘT PHẢI (4 CỘT): LỊCH NHỎ TƯƠNG TÁC + TRỢ LÝ AI POLYMEE -->
                    <div class="col-12 col-lg-4 d-flex flex-column gap-2.5 h-100 overflow-y-auto pe-1">
                        <!-- 1. Lịch Nhỏ Tương Tác (Chấm cam ngày có sự kiện, ấn để trỏ tới danh sách bên trái) -->
                        <div class="card border rounded-3 p-3 bg-white shadow-2xs flex-shrink-0" style="border-color: var(--fpt-slate-border) !important;">
                            <div class="d-flex align-items-center justify-content-between mb-2 px-1">
                                <button type="button" class="btn btn-sm btn-light border-0 p-1 d-flex align-items-center justify-content-center" onclick="navMiniCalendar(-1)" style="width: 24px; height: 24px; border-radius: 6px;" title="Tháng trước">
                                    <i class="bi bi-chevron-left" style="font-size: 11px;"></i>
                                </button>
                                <strong class="text-dark num-tabular" id="miniCalTitle" style="font-size: 13px; font-weight: 700;">Tháng <?= date('n, Y') ?></strong>
                                <button type="button" class="btn btn-sm btn-light border-0 p-1 d-flex align-items-center justify-content-center" onclick="navMiniCalendar(1)" style="width: 24px; height: 24px; border-radius: 6px;" title="Tháng sau">
                                    <i class="bi bi-chevron-right" style="font-size: 11px;"></i>
                                </button>
                            </div>

                            <div class="d-grid text-center mb-1 text-muted fw-semibold" style="grid-template-columns: repeat(7, 1fr); font-size: 10.5px;">
                                <span>T2</span><span>T3</span><span>T4</span><span>T5</span><span>T6</span><span>T7</span><span>CN</span>
                            </div>

                            <div class="d-grid text-center" id="miniCalGrid" style="grid-template-columns: repeat(7, 1fr); gap: 2px;">
                                <!-- Rendered dynamically by JS -->
                            </div>
                        </div>

                        <!-- 2. Kết quả kiểm tra tự động (Đối chiếu từ dữ liệu thực tế trong PolyMee) -->
                        <div class="card border rounded-3 p-3.5 bg-white shadow-2xs flex-1 d-flex flex-column" style="border-color: var(--fpt-slate-border) !important; min-height: 400px;">
                            <div class="d-flex align-items-center justify-content-between pb-2.5 mb-2.5 border-bottom flex-shrink-0" style="border-color: rgba(17,17,17,0.06) !important;">
                                <div>
                                    <div class="d-flex align-items-center gap-1.5">
                                        <i class="bi bi-stars" style="color: #EA580C; font-size: 14px;"></i>
                                        <strong class="text-dark" style="font-size: 13.5px;" id="aiRailTitle">Kết quả kiểm tra tự động</strong>
                                    </div>
                                    <div class="text-muted mt-0.5" style="font-size: 11px;" id="aiRailSubtitle">Đối chiếu từ dữ liệu thực tế trong PolyMee</div>
                                </div>
                                <span class="text-muted num-tabular" style="font-size: 11px;">
                                    <?= count($panelEventsList) ?> sự kiện • <?= count($shifts) ?> ca
                                </span>
                            </div>

                            <div class="flex-1 overflow-y-auto d-flex flex-column gap-2.5 pe-1" style="min-height: 0;" id="aiAutoCheckContainer">
                                <!-- 1. Readiness Status Banner -->
                                <div class="p-2.5 rounded-3 d-flex align-items-start gap-2.5 flex-shrink-0" id="aiPlannerAssistantBubble" style="background: #FAFAFC; border: 1px solid var(--fpt-slate-border); font-size: 12.5px; color: #1D1D1F; overflow-wrap: anywhere;">
                                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 28px; height: 28px; background: #FFF7ED; color: #EA580C;">
                                        <i class="bi bi-shield-check"></i>
                                    </span>
                                    <div>
                                        <div class="fw-semibold text-dark" style="font-size: 12.5px;">Sẵn sàng đối chiếu dữ liệu</div>
                                        <div class="text-muted" style="font-size: 11.5px;">Tạo kế hoạch hoặc chọn một sự kiện bên trái để kiểm tra phòng, CTV và ngân sách.</div>
                                    </div>
                                </div>

                                <!-- 2. Phòng & Cơ sở vật chất -->
                                <div class="p-2.5 rounded-3 border bg-white" style="border-color: var(--fpt-slate-border) !important;" id="aiAutoCheckRoomsBox">
                                    <div class="d-flex align-items-center justify-content-between mb-1.5">
                                        <span class="fw-semibold text-dark d-flex align-items-center gap-1.5" style="font-size: 12.5px;">
                                            <i class="bi bi-building" style="color: #EA580C;"></i> Phòng &amp; cơ sở vật chất
                                        </span>
                                        <span class="badge rounded-pill" style="background: #ECFDF5; color: #059669; font-size: 10.5px; font-weight: 600;" id="aiAutoCheckRoomsBadge"><?= count($locations ?? []) ?> phòng sẵn sàng</span>
                                    </div>
                                    <div class="text-muted" style="font-size: 11.5px; line-height: 1.5;" id="aiAutoCheckRoomsList">
                                        Cơ sở FPT Polytechnic Đồng Nai hiện có <?= count($locations ?? []) ?> phòng có thể điều phối tự động.
                                    </div>
                                </div>

                                <!-- 3. CTV gợi ý phân công -->
                                <div class="p-2.5 rounded-3 border bg-white" style="border-color: var(--fpt-slate-border) !important;" id="aiAutoCheckCtvBox">
                                    <div class="d-flex align-items-center justify-content-between mb-1.5">
                                        <span class="fw-semibold text-dark d-flex align-items-center gap-1.5" style="font-size: 12.5px;">
                                            <i class="bi bi-people" style="color: #EA580C;"></i> CTV gợi ý phân công
                                        </span>
                                        <span class="badge rounded-pill" style="background: #F4F4F5; color: #1D1D1F; font-size: 10.5px; font-weight: 600;" id="aiAutoCheckCtvBadge">Theo kỹ năng &amp; lịch rảnh</span>
                                    </div>
                                    <div class="row g-2" id="aiAutoCheckCtvGrid">
                                        <div class="col-6">
                                            <div class="p-2 rounded-2 bg-light border" style="border-color: var(--fpt-slate-border) !important;">
                                                <div class="fw-semibold text-dark" style="font-size: 11.5px;"><i class="bi bi-camera-video me-1" style="color: #EA580C;"></i>Media</div>
                                                <div class="text-muted num-tabular" style="font-size: 11px;">Sẵn sàng lọc</div>
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-2 rounded-2 bg-light border" style="border-color: var(--fpt-slate-border) !important;">
                                                <div class="fw-semibold text-dark" style="font-size: 11.5px;"><i class="bi bi-box-seam me-1" style="color: #059669;"></i>Hậu cần</div>
                                                <div class="text-muted num-tabular" style="font-size: 11px;">Sẵn sàng lọc</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 4. Cảnh báo & đề xuất tối ưu -->
                                <div class="p-2.5 rounded-3" id="aiPlannerOptimizeHints" style="background: #F8FAFC; border: 1px solid var(--fpt-slate-border);">
                                    <div class="fw-semibold text-dark mb-1.5 d-flex align-items-center gap-1.5" style="font-size: 12px;">
                                        <i class="bi bi-lightbulb" style="color: #EA580C;"></i>
                                        <span>Cảnh báo &amp; đề xuất tối ưu</span>
                                    </div>
                                    <ul class="mb-0 ps-3 text-muted" style="font-size: 11.5px; line-height: 1.55;">
                                        <li>Ghi rõ thời gian và sức chứa để kiểm tra trùng lịch phòng chính xác.</li>
                                        <li>Hệ thống chỉ gợi ý CTV đã hoàn thiện hồ sơ CCCD/STK và không trùng ca trực khác.</li>
                                    </ul>
                                </div>

                                <!-- 5. Ngân sách ước tính -->
                                <div class="p-2.5 rounded-3 border bg-white d-flex align-items-center justify-content-between" style="border-color: var(--fpt-slate-border) !important;" id="aiAutoCheckBudgetBox">
                                    <span class="fw-semibold text-dark d-flex align-items-center gap-1.5" style="font-size: 12px;">
                                        <i class="bi bi-cash-stack" style="color: #EA580C;"></i> Ngân sách ước tính
                                    </span>
                                    <span class="fw-bold text-dark num-tabular" style="font-size: 12.5px;" id="aiAutoCheckBudgetVal">Chưa tính</span>
                                </div>

                                <!-- Tác vụ nhanh theo ngữ cảnh -->
                                <div class="d-flex flex-column gap-1.5" id="aiPlannerQuickActions"></div>
                            </div>

                            <div class="pt-2.5 mt-2 border-top flex-shrink-0" style="border-color: rgba(17,17,17,0.06) !important;">
                                <div class="input-group input-group-sm">
                                    <input type="text" id="aiPlannerFollowupInput" class="form-control bg-light" placeholder="Hỏi thêm hoặc điều chỉnh kế hoạch..." style="font-size: 12px; border-color: var(--fpt-border-divider);" onkeydown="if(event.key==='Enter'){event.preventDefault();sendAiPlannerFollowup();}">
                                    <button type="button" class="btn btn-studio-obsidian px-2.5" onclick="sendAiPlannerFollowup()" title="Gửi yêu cầu">
                                        <i class="bi bi-send"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </section>
