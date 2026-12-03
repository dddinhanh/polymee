            <section class="spa-panel" id="panelEvents" style="display:none !important; flex-direction: column;">
                <!-- 2. 2-COLUMN MAIN CONTENT (LEFT: EVENT LIST, RIGHT: CALENDAR & OVERVIEW) -->
                <div class="row g-3 flex-1 overflow-hidden" style="min-height: 0;">
                    
                    <!-- CỘT TRÁI: DANH SÁCH SỰ KIỆN & BỘ LỌC -->
                    <div class="col-12 col-xl-8 col-lg-7 d-flex flex-column h-100 overflow-hidden">
                        
                        <!-- Toolbar Bộ lọc & Tìm kiếm -->
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2.5 pb-2.5 border-bottom mb-2.5 flex-shrink-0" style="border-color: rgba(0,0,0,0.06) !important;">
                            <!-- Tabs Lọc -->
                            <div class="d-flex align-items-center gap-3">
                                <button type="button" class="event-tab-btn active" id="tabEvAll" onclick="filterEventsByTab('all')">
                                    <span>Tất cả</span>
                                    <span class="tab-count-pill" id="badgeCountAll"><?= count($events) ?></span>
                                </button>
                                <button type="button" class="event-tab-btn" id="tabEvUpcoming" onclick="filterEventsByTab('upcoming')">
                                    <span>Sắp diễn ra</span>
                                </button>
                                <button type="button" class="event-tab-btn" id="tabEvEnded" onclick="filterEventsByTab('ended')">
                                    <span>Đã kết thúc</span>
                                </button>
                            </div>

                            <!-- Search & Dropdown Bộ môn -->
                            <div class="d-flex align-items-center gap-2">
                                <div class="input-group input-group-sm" style="width: 210px;">
                                    <span class="input-group-text bg-white border-end-0 text-muted" style="padding-left: 10px; padding-right: 6px;">
                                        <i class="bi bi-search" style="font-size: 11.5px;"></i>
                                    </span>
                                    <input type="text" class="form-control form-control-sm border-start-0 ps-1" id="eventSearchInput" placeholder="Tìm tên sự kiện..." oninput="handleEventFilterChange()" style="font-size: 12px;">
                                </div>
                                <select class="form-select form-select-sm" id="eventDeptSelect" onchange="handleEventFilterChange()" style="width: 140px; border-radius: 8px; font-size: 12px; cursor: pointer;">
                                    <option value="">Bộ môn</option>
                                    <option value="Công nghệ Thông tin">Công nghệ thông tin</option>
                                    <option value="Ứng dụng Phần mềm">Ứng dụng phần mềm</option>
                                    <option value="Công tác Sinh viên">Công tác sinh viên</option>
                                    <option value="Thiết kế Đồ họa">Thiết kế đồ họa</option>
                                    <option value="Kinh tế & Quản trị">Kinh tế & Quản trị</option>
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
                        <!-- Thanh Lập Kế Hoạch Sự Kiện AI-Native (Mức 2: Đề xuất & Chuẩn bị kế hoạch -> Người dùng sửa & xác nhận) -->
                        <div class="mb-2.5 p-2.5 rounded-3 bg-white border flex-shrink-0" style="border-color: #E5E7EB !important;">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="badge rounded-pill px-2.5 py-1" style="background: #F3F2EE; color: #111111; font-size: 11px; font-weight: 600;">
                                    <i class="bi bi-stars text-warning me-1"></i>Lập kế hoạch AI
                                </span>
                                <input type="text" id="aiEventPromptInput" class="form-control form-control-sm border-0 bg-light flex-grow-1" placeholder="VD: Tổ chức workshop AI ngày 15/12, từ 8h đến 11h, cần phòng 100 người, 2 CTV Media và 4 CTV Hậu cần..." style="min-width: 240px; font-size: 12.5px;" onkeydown="if(event.key==='Enter'){event.preventDefault();generateAiEventDraft();}">
                                <button type="button" class="btn btn-link btn-sm text-muted text-decoration-none px-1.5" onclick="fillSampleAiEventPrompt()" style="font-size: 11.5px;">Thử mẫu</button>
                                <button type="button" class="btn btn-dark btn-sm rounded-pill px-3 flex-shrink-0" onclick="generateAiEventDraft()" style="font-size: 12px;">
                                    Lập kế hoạch
                                </button>
                            </div>
                            <div id="aiEventDraftPreviewBox" class="d-none mt-2.5 pt-2.5 border-top" style="border-color: #E5E7EB !important;"></div>
                        </div>

                        <!-- Inline Form Tạo Sự Kiện Thủ Công -->
                        <div id="inlineCreateEventCard" class="d-none mb-2.5 p-3 rounded-3 bg-white border flex-shrink-0" style="border-color: #E5E7EB !important;">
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
                                        <input type="datetime-local" name="start_time" class="form-control form-control-sm" value="2026-11-29T08:00" required>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <input type="datetime-local" name="end_time" class="form-control form-control-sm" value="2026-11-29T17:00" required>
                                    </div>
                                    <div class="col-12 col-md-4 d-flex gap-1.5">
                                        <input type="text" name="description" class="form-control form-control-sm" placeholder="Mô tả ngắn...">
                                        <button type="submit" class="btn btn-dark btn-sm px-3 flex-shrink-0">Lưu</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <?php endif; ?>

                        <!-- Danh sách Event Cards dạng hàng Bento chuẩn Apple / Notion -->
                        <div class="flex-1 overflow-y-auto pe-1" id="eventsListScrollArea" style="min-height: 0;">
                            <div class="d-flex flex-column gap-2" id="eventsListContainer">
                                <?php foreach ($events as $e): ?>
                                <?php
                                $eventDate = substr($e['start_time'], 0, 10);
                                $dayNum = date('d', strtotime($e['start_time']));
                                $monthNum = date('m', strtotime($e['start_time']));
                                $dept = $e['department'] ?? 'Chung';
                                $demoRefTime = (time() > strtotime('2026-11-28 23:59:59')) ? strtotime('2026-11-21 00:00:00') : time();
                                $isEventEnded = strtotime($e['end_time']) < $demoRefTime;
                                
                                // Phân màu Bộ môn chuẩn FPoly
                                $deptColor = '#0284C7'; // Mặc định Sky
                                if (stripos($dept, 'Công nghệ') !== false || stripos($dept, 'CNTT') !== false) $deptColor = '#0284C7';
                                elseif (stripos($dept, 'Ứng dụng') !== false || stripos($dept, 'Phần mềm') !== false) $deptColor = '#7C3AED';
                                elseif (stripos($dept, 'Sinh viên') !== false) $deptColor = '#059669';
                                elseif (stripos($dept, 'Thiết kế') !== false || stripos($dept, 'Đồ họa') !== false) $deptColor = '#4F46E5';
                                elseif (stripos($dept, 'Kinh tế') !== false || stripos($dept, 'Quản trị') !== false) $deptColor = '#D97706';
                                elseif (stripos($dept, 'Du lịch') !== false || stripos($dept, 'Nhà hàng') !== false || stripos($dept, 'Khách sạn') !== false) $deptColor = '#E11D48';
                                
                                $isHighlighted = ($dayNum === '18'); // Ngày 18 được highlight sẵn như trong mockup
                                ?>
                                <div class="event-row-card d-flex align-items-center justify-content-between p-2.5 px-3 rounded-3 border bg-white shadow-2xs <?= $isHighlighted ? 'active' : '' ?>" 
                                     id="eventRow_<?= $e['id'] ?>" 
                                     data-event-id="<?= $e['id'] ?>"
                                     data-date="<?= $eventDate ?>"
                                     data-day="<?= (int)$dayNum ?>"
                                     data-dept="<?= htmlspecialchars($dept) ?>"
                                     data-title="<?= htmlspecialchars(mb_strtolower($e['title'])) ?>"
                                     data-ended="<?= $isEventEnded ? '1' : '0' ?>"
                                     onclick="openEventWorkspace(<?= (int)$e['id'] ?>, 2)">
                                    
                                    <!-- Cột Trái: Ô Ngày Tháng & Tên Sự Kiện -->
                                    <div class="d-flex align-items-center gap-3 min-w-0">
                                        <!-- Ô Ngày Tháng -->
                                        <div class="event-date-box text-center py-1 px-1.5" style="min-width: 48px;">
                                            <div class="event-date-day fw-bold num-tabular" style="font-size: 19px; line-height: 1;"><?= $dayNum ?></div>
                                            <div class="event-date-month fw-semibold text-muted" style="font-size: 10px; margin-top: 2px;">Tháng <?= $monthNum ?></div>
                                        </div>

                                        <!-- Đường kẻ dọc ngăn cách -->
                                        <div class="event-date-divider" style="width: 1px; height: 34px; background: #E2E8F0;"></div>

                                        <!-- Thông tin Bộ môn, Tiêu đề, Địa điểm -->
                                        <div class="event-info-box min-w-0">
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

                                    <!-- Cột Phải: Badge Đã công bố, Ca trực, Mũi tên -->
                                    <div class="d-flex align-items-center gap-2.5 flex-shrink-0 ms-2">
                                        <span class="badge-status-published">
                                            <i class="bi bi-check-circle-fill"></i> Đã công bố
                                        </span>

                                        <div style="width: 1px; height: 16px; background: #E2E8F0;"></div>

                                        <span class="event-shift-count fw-medium" style="font-size: 12px; color: #334155; white-space: nowrap;">
                                            <?= $e['total_shifts'] ?> ca trực
                                        </span>

                                        <i class="bi bi-chevron-right text-muted" style="font-size: 11px;"></i>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <!-- Footer đếm tổng số sự kiện hiển thị -->
                            <div class="text-muted small mt-2.5 px-1 num-tabular" id="eventListFooterText" style="font-size: 11.5px;">
                                Hiển thị <?= count($events) ?> sự kiện trong tháng 11
                            </div>
                        </div>

                    </div>

                    <!-- CỘT PHẢI: LỊCH MINI, TỔNG QUAN THÁNG, TRỢ LÝ AI -->
                    <div class="col-12 col-xl-4 col-lg-5 d-flex flex-column gap-2.5 h-100 overflow-y-auto pe-1">
                        
                        <!-- 1. Mini Calendar Widget -->
                        <div class="card border rounded-3 p-3 bg-white shadow-2xs" style="border-color: rgba(0,0,0,0.08) !important;">
                            <div class="d-flex align-items-center justify-content-between mb-2.5 px-1">
                                <button type="button" class="btn btn-sm btn-light border-0 p-1 d-flex align-items-center justify-content-center" onclick="navMiniCalendar(-1)" style="width: 24px; height: 24px; border-radius: 6px;" title="Tháng trước">
                                    <i class="bi bi-chevron-left" style="font-size: 11px;"></i>
                                </button>
                                <strong class="text-dark num-tabular" id="miniCalTitle" style="font-size: 13.5px; font-weight: 700;">Tháng 11, 2026</strong>
                                <button type="button" class="btn btn-sm btn-light border-0 p-1 d-flex align-items-center justify-content-center" onclick="navMiniCalendar(1)" style="width: 24px; height: 24px; border-radius: 6px;" title="Tháng sau">
                                    <i class="bi bi-chevron-right" style="font-size: 11px;"></i>
                                </button>
                            </div>
                            
                            <!-- Tiêu đề Thứ -->
                            <div class="d-grid text-center mb-1 text-muted fw-semibold" style="grid-template-columns: repeat(7, 1fr); font-size: 11px;">
                                <span>T2</span><span>T3</span><span>T4</span><span>T5</span><span>T6</span><span>T7</span><span>CN</span>
                            </div>

                            <!-- Lưới Ngày Trong Tháng -->
                            <div class="d-grid text-center" id="miniCalGrid" style="grid-template-columns: repeat(7, 1fr); gap: 2px;">
                                <!-- Rendered dynamically by JS -->
                            </div>
                        </div>

                        <!-- 2. Thẻ Tổng Quan Tháng -->
                        <div class="card border rounded-3 p-3 bg-white shadow-2xs" style="border-color: rgba(0,0,0,0.08) !important;">
                            <h6 class="fw-bold text-dark mb-2" style="font-size: 12.5px;">Tổng quan tháng</h6>
                            <div class="d-flex align-items-center justify-content-around py-1">
                                <div class="text-center flex-fill">
                                    <div class="fw-bold text-dark num-tabular" style="font-size: 24px; line-height: 1.1;" id="statTotalEventsCount"><?= count($events) ?></div>
                                    <div class="text-muted fw-medium" style="font-size: 11px; margin-top: 3px;">Sự kiện</div>
                                </div>
                                <div style="width: 1px; height: 32px; background: #E2E8F0;"></div>
                                <div class="text-center flex-fill">
                                    <?php 
                                    $totalShiftsSum = array_sum(array_column($events, 'total_shifts'));
                                    if ($totalShiftsSum === 0) $totalShiftsSum = count($shifts);
                                    ?>
                                    <div class="fw-bold num-tabular" style="font-size: 24px; line-height: 1.1; color: #EA580C;" id="statTotalShiftsCount"><?= $totalShiftsSum ?></div>
                                    <div class="text-muted fw-medium" style="font-size: 11px; margin-top: 3px;">Ca trực</div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Thẻ Trợ Lý PolyMee (AI Bento) -->
                        <div class="card border rounded-3 p-3 shadow-2xs" style="background: #FAFAFC; border: 1px solid var(--ux-line) !important;">
                            <div class="d-flex align-items-center gap-1.5 mb-1">
                                <i class="fa-regular fa-comment-dots text-primary" style="font-size: 14px;"></i>
                                <strong class="text-dark" style="font-size: 13px; font-weight: 700;">Trợ lý PolyMee</strong>
                            </div>
                            <p class="text-muted mb-2.5" style="font-size: 11.5px; line-height: 1.45;">
                                Hỗ trợ tìm sự kiện và sắp xếp ca trực.
                            </p>
                            <div>
                                <button type="button" class="btn btn-sm bg-white border fw-semibold d-inline-flex align-items-center gap-1.5 shadow-2xs" onclick="quickAskAi('Hỗ trợ tìm sự kiện và sắp xếp ca trực')" style="padding: 4.5px 13px; border-radius: 999px; font-size: 11.5px; color: #1E293B; border-color: rgba(0,0,0,0.1) !important;">
                                    <span>Mở trợ lý</span>
                                    <i class="bi bi-arrow-right" style="font-size: 10.5px;"></i>
                                </button>
                            </div>
                        </div>

                    </div>

                </div>
            </section>

            
            

            <!-- TAB 6: MINH CHỨNG ĐỂ NGHIỆM THU SAU MỖI SỰ KIỆN HOÀN THÀNH -->
