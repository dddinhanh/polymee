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
                <!-- WORKSPACE SỰ KIỆN: DANH SÁCH TỔNG SỰ KIỆN (TRÁI) & LỊCH NHỎ TƯƠNG TÁC (PHẢI) -->
                <div class="row g-3 flex-1 overflow-hidden" style="min-height: 0;">

                    <!-- CỘT CHÍNH (8 CỘT): DANH SÁCH TỔNG CÁC SỰ KIỆN -->
                    <div class="col-12 col-lg-8 d-flex flex-column h-100 min-h-0">

                        <!-- DANH SÁCH SỰ KIỆN & CA TRỰC (TIÊU ĐỀ ĐỨNG IM, CHỈ CUỘN DANH SÁCH) -->
                        <div class="card border rounded-3 p-3.5 bg-white shadow-2xs flex-1 d-flex flex-column overflow-hidden" style="border-color: var(--fpt-slate-border) !important; min-height: 0;" id="eventsListSectionCard">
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
                                    <div class="input-group input-group-sm" style="width: 210px;">
                                        <span class="input-group-text bg-white border-end-0 text-muted" style="padding-left: 10px; padding-right: 6px;">
                                            <i class="bi bi-search" style="font-size: 11.5px;"></i>
                                        </span>
                                        <input type="text" class="form-control form-control-sm border-start-0 ps-1" id="eventSearchInput" placeholder="Tìm tên sự kiện..." oninput="handleEventFilterChange()" style="font-size: 12px;">
                                    </div>
                                    <select class="form-select form-select-sm" id="eventDeptSelect" onchange="handleEventFilterChange()" style="width: 145px; border-radius: 8px; font-size: 12px; cursor: pointer;">
                                        <option value="">Bộ môn</option>
                                        <option value="Công nghệ Thông tin">Công nghệ thông tin</option>
                                        <option value="Ứng dụng Phần mềm">Ứng dụng phần mềm</option>
                                        <option value="Công tác Sinh viên">Công tác sinh viên</option>
                                        <option value="Thiết kế Đồ họa">Thiết kế đồ họa</option>
                                        <option value="Kinh tế & Quản trị">Kinh tế &amp; Quản trị</option>
                                        <option value="Du lịch - Nhà hàng">Du lịch &amp; Nhà hàng</option>
                                    </select>
                                    <?php if (!empty($perms['canCreateEvent'])): ?>
                                    <button type="button" class="btn btn-primary btn-sm px-3 fw-semibold d-inline-flex align-items-center gap-1" onclick="toggleInlineCreateEvent()" style="background: #2563EB; border-color: #2563EB; border-radius: 8px; white-space: nowrap;">
                                        <i class="bi bi-plus-lg"></i> Tạo sự kiện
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

                                $deptBadgeStyle = match(true) {
                                    stripos($dept, 'Sinh viên') !== false => 'background: #ECFDF5; color: #059669;',
                                    stripos($dept, 'Ứng dụng') !== false || stripos($dept, 'Phần mềm') !== false => 'background: #F3E8FF; color: #7C3AED;',
                                    stripos($dept, 'Thiết kế') !== false || stripos($dept, 'Đồ họa') !== false => 'background: #EEF2FF; color: #4F46E5;',
                                    stripos($dept, 'Kinh tế') !== false || stripos($dept, 'Quản trị') !== false => 'background: #FFFBEB; color: #D97706;',
                                    stripos($dept, 'Du lịch') !== false || stripos($dept, 'Nhà hàng') !== false || stripos($dept, 'Khách sạn') !== false => 'background: #FFF1F2; color: #E11D48;',
                                    default => 'background: #EFF6FF; color: #0284C7;',
                                };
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
                                        <div class="event-date-box text-center py-1.5 px-2 rounded-3 flex-shrink-0" style="min-width: 54px; background: #F8FAFC; border: 1px solid #F1F5F9;">
                                            <div class="event-date-day fw-bold num-tabular text-dark" style="font-size: 18px; line-height: 1;"><?= $dayNum ?></div>
                                            <div class="event-date-month fw-medium text-muted" style="font-size: 10px; margin-top: 3px;">Tháng <?= $monthNum ?></div>
                                        </div>

                                        <div class="event-info-box" style="flex: 1 1 0%; min-width: 0;">
                                            <span class="badge rounded-pill px-2 py-0.5 fw-semibold mb-1 d-inline-block" style="font-size: 10.5px; <?= $deptBadgeStyle ?>">
                                                <?= htmlspecialchars($dept) ?>
                                            </span>
                                            <h6 class="event-title-text fw-bold text-dark mb-0.5 text-truncate" style="font-size: 13.5px; line-height: 1.3;">
                                                <?= htmlspecialchars($e['title']) ?>
                                            </h6>
                                            <div class="event-loc-text text-muted text-truncate" style="font-size: 11.5px; line-height: 1.2;">
                                                <i class="bi bi-geo-alt me-1 text-danger"></i><?= htmlspecialchars($e['location_name'] ?? 'Hội trường') ?>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center gap-2.5 flex-shrink-0 ms-2">
                                        <span class="badge rounded-pill px-2.5 py-1 fw-semibold" style="background: #ECFDF5; color: #059669; font-size: 11px;">
                                            <i class="bi bi-check-circle-fill me-1"></i>Đã công bố
                                        </span>
                                        <div class="d-none d-xl-flex align-items-center gap-2.5 text-muted num-tabular" style="font-size: 11.5px; white-space: nowrap;">
                                            <span><i class="bi bi-calendar3 me-1"></i><?= (int)($e['total_sessions'] ?? 1) ?> buổi</span>
                                            <span><i class="bi bi-layers me-1"></i><?= (int)($e['total_shifts'] ?? 0) ?> ca</span>
                                            <span><i class="bi bi-people me-1"></i><?= (int)($e['total_ctv_approved'] ?? 0) ?>/<?= (int)($e['total_ctv_target'] ?? 0) ?> CTV</span>
                                        </div>
                                        <button type="button" class="btn btn-sm px-2.5 py-1 fw-semibold d-inline-flex align-items-center gap-1" onclick="event.stopPropagation(); openEventWorkspace(<?= (int)$e['id'] ?>, 2)" style="background: #EFF6FF; color: #2563EB; border: 1px solid #BFDBFE; border-radius: 8px; font-size: 12px;" title="Mở không gian quản lý chi tiết">
                                            Mở <i class="bi bi-box-arrow-up-right" style="font-size: 10.5px;"></i>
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

                    <!-- CỘT PHẢI (4 CỘT): LỊCH NHỎ TƯƠNG TÁC -->
                    <div class="col-12 col-lg-4 d-flex flex-column gap-2.5 h-100 overflow-y-auto pe-1">
                        <!-- Lịch Nhỏ Tương Tác (Chấm cam ngày có sự kiện, ấn để trỏ tới danh sách bên trái) -->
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

                            <!-- Ngày đang chọn -->
                            <div class="mt-3 pt-2.5 border-top d-flex align-items-center gap-2.5" style="border-color: #F1F5F9 !important;">
                                <span class="rounded-3 d-inline-grid place-items-center flex-shrink-0" style="width: 34px; height: 34px; background: #FFF7ED; color: #EA580C; font-size: 14px;">
                                    <i class="bi bi-calendar-event"></i>
                                </span>
                                <div class="min-w-0">
                                    <div class="fw-bold text-dark" id="miniCalSelectedDayLabel" style="font-size: 12.5px;">Ngày <?= date('j') ?> tháng <?= date('n, Y') ?></div>
                                    <div class="text-muted" id="miniCalSelectedDaySub" style="font-size: 11.5px;">Có 0 sự kiện</div>
                                </div>
                            </div>
                        </div>

                        <!-- Tổng quan tháng -->
                        <div class="card border rounded-3 p-3 bg-white shadow-2xs flex-shrink-0" style="border-color: var(--fpt-slate-border) !important;">
                            <div class="d-flex align-items-center justify-content-between mb-2.5">
                                <h6 class="fw-bold text-dark mb-0" style="font-size: 13.5px;">Tổng quan tháng</h6>
                                <span class="text-muted num-tabular" id="eventsMonthOverviewLabel" style="font-size: 11.5px;">Tháng <?= date('n, Y') ?></span>
                            </div>
                            <div class="row g-2">
                                <div class="col-4">
                                    <div class="p-2.5 rounded-3 h-100" style="background: #EFF6FF;">
                                        <span class="d-inline-grid place-items-center rounded-2 mb-1.5" style="width: 24px; height: 24px; background: #DBEAFE; color: #2563EB; font-size: 12px;">
                                            <i class="bi bi-calendar3"></i>
                                        </span>
                                        <div class="fw-bold text-dark num-tabular" id="eventsMonthTotalCount" style="font-size: 18px; line-height: 1.1;">0</div>
                                        <div class="text-muted mt-0.5" style="font-size: 11px;">Sự kiện</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-2.5 rounded-3 h-100" style="background: #ECFDF5;">
                                        <span class="d-inline-grid place-items-center rounded-2 mb-1.5" style="width: 24px; height: 24px; background: #D1FAE5; color: #059669; font-size: 12px;">
                                            <i class="bi bi-play"></i>
                                        </span>
                                        <div class="fw-bold text-dark num-tabular" id="eventsMonthUpcomingCount" style="font-size: 18px; line-height: 1.1;">0</div>
                                        <div class="text-muted mt-0.5" style="font-size: 11px;">Sắp diễn ra</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="p-2.5 rounded-3 h-100" style="background: #F8FAFC; border: 1px solid #F1F5F9;">
                                        <span class="d-inline-grid place-items-center rounded-2 mb-1.5" style="width: 24px; height: 24px; background: #E2E8F0; color: #475569; font-size: 12px;">
                                            <i class="bi bi-check-circle"></i>
                                        </span>
                                        <div class="fw-bold text-dark num-tabular" id="eventsMonthEndedCount" style="font-size: 18px; line-height: 1.1;">0</div>
                                        <div class="text-muted mt-0.5" style="font-size: 11px;">Đã kết thúc</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </section>
