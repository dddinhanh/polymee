            <section class="calendar-container" id="panelCalendar">

                <!-- BỐ CỤC 2 CỘT: Cột trái Bảng Lịch (gồm Toolbar bên trong card) - Cột phải Chi tiết ngày & Phân công -->
                <div class="calendar-layout-grid">
                    
                    <!-- CỘT TRÁI: BẢNG LỊCH CHÍNH -->
                    <div class="calendar-main-box">

                        <!-- TOOLBAR ĐIỀU HƯỚNG & BỘ LỌC NẰM TRONG CARD CALENDAR -->
                        <div class="cal-toolbar-container mb-3" id="calToolbarStrip">
                            <!-- Segmented View Mode: Tháng, Tuần, Danh sách -->
                            <div class="cal-view-segmented" id="calendarViewSwitcher">
                                <button type="button" class="cal-view-btn active" id="btnViewMonth" onclick="changeCalendarView('month')">
                                    <i class="bi bi-calendar3"></i> Tháng
                                </button>
                                <button type="button" class="cal-view-btn" id="btnViewWeek" onclick="changeCalendarView('week')">
                                    <i class="bi bi-calendar-week"></i> Tuần
                                </button>
                                <button type="button" class="cal-view-btn" id="btnViewDay" onclick="changeCalendarView('day')">
                                    <i class="bi bi-list-task"></i> Danh sách
                                </button>
                            </div>

                            <!-- Month Navigation: <  [Tháng 11, 2026]  > -->
                            <div class="cal-nav-pill-group">
                                <button type="button" class="cal-nav-btn" onclick="navigateCalendar(-1)" title="Tháng trước">
                                    <i class="bi bi-chevron-left"></i>
                                </button>
                                <div class="cal-month-pill" id="currentCalendarHeader" onclick="goToday()" style="cursor: pointer;" title="Về hôm nay">
                                    <i class="bi bi-calendar3 text-muted"></i> <span>Tháng 11, 2026</span>
                                </div>
                                <button type="button" class="cal-nav-btn" onclick="navigateCalendar(1)" title="Tháng sau">
                                    <i class="bi bi-chevron-right"></i>
                                </button>
                            </div>

                            <!-- Actions: Bộ lọc, Tùy chọn -->
                            <div class="d-flex align-items-center gap-2">
                                <div class="dropdown">
                                    <button type="button" class="cal-btn-filter dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Lọc hoạt động">
                                        <i class="bi bi-funnel"></i> Bộ lọc
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border p-1" style="border-radius: 10px; font-size: 12.5px; border-color: var(--color-border) !important;">
                                        <li><a class="dropdown-item rounded-2 py-1.5 d-flex align-items-center gap-2" href="javascript:void(0)" onclick="filterDayDetailTab('all')"><i class="bi bi-grid text-muted"></i><span>Tất cả</span></a></li>
                                        <li><a class="dropdown-item rounded-2 py-1.5 d-flex align-items-center gap-2" href="javascript:void(0)" onclick="filterDayDetailTab('shift')"><i class="bi bi-people text-warning"></i><span>Ca trực CTV</span></a></li>
                                        <li><a class="dropdown-item rounded-2 py-1.5 d-flex align-items-center gap-2" href="javascript:void(0)" onclick="filterDayDetailTab('event')"><i class="bi bi-calendar-event text-primary"></i><span>Sự kiện</span></a></li>
                                        <li><a class="dropdown-item rounded-2 py-1.5 d-flex align-items-center gap-2" href="javascript:void(0)" onclick="filterDayDetailTab('other')"><i class="bi bi-sticky text-secondary"></i><span>Ghi chú &amp; Khác</span></a></li>
                                    </ul>
                                </div>
                                <div class="dropdown">
                                    <button type="button" class="cal-nav-btn" data-bs-toggle="dropdown" aria-expanded="false" title="Tùy chọn khác">
                                        <i class="bi bi-three-dots"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border p-1" style="border-radius: 10px; font-size: 12.5px; border-color: var(--fpt-slate-border) !important;">
                                        <li><a class="dropdown-item rounded-2 py-1.5" href="javascript:void(0)" onclick="goToday()"><i class="bi bi-calendar-check me-1.5"></i>Về ngày hôm nay</a></li>
                                        <?php if (!empty($perms['canCreateEvent']) || !empty($perms['canCreateNote'])): ?>
                                        <li><a class="dropdown-item rounded-2 py-1.5" href="javascript:void(0)" onclick="toggleCalendarInlineComposer('event')"><i class="bi bi-plus-lg me-1.5"></i>Thêm sự kiện / ca / ghi chú</a></li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <!-- TIER 1: LỊCH THÁNG (Ô VUÔNG) -->
                        <div id="tierMonthView" style="position: relative;">
                            <div class="month-header-grid">
                                <div class="day-label">T2</div>
                                <div class="day-label">T3</div>
                                <div class="day-label">T4</div>
                                <div class="day-label">T5</div>
                                <div class="day-label">T6</div>
                                <div class="day-label">T7</div>
                                <div class="day-label" style="color: #DC2626; font-weight: 600;">CN</div>
                            </div>
                            <div class="month-days-grid" id="monthGridContainer">
                                <!-- Nạp động bằng JavaScript -->
                            </div>

                            <!-- CONTEXTUAL POPOVER KHI CÓ NHIỀU LỊCH TRÙNG (Chuẩn Image 10) -->
                            <div class="calendar-context-popover" id="calDayPopover" style="display: none;"></div>
                        </div>

                        <!-- TIER 2: LỊCH TUẦN (7 HÀNG NGANG THỨ 2 -> CN, CUỘN NGANG CA TRỰC) -->
                        <div id="tierWeekView" style="display:none;">
                            <div class="d-flex justify-content-between align-items-center px-3 pt-3 pb-2 border-bottom flex-shrink-0" style="border-color: rgba(17, 17, 17, 0.06) !important;">
                                <button class="btn-fpt-secondary btn-fpt-sm" onclick="changeCalendarView('month')">
                                    <i class="bi bi-arrow-left me-1"></i> Quay lại Lịch Tháng
                                </button>
                                <span class="badge bg-light text-dark border px-3 py-2 fw-bold num-tabular" id="weekRangeLabel">Tuần này</span>
                            </div>
                            <div class="week-columns-grid" id="weekColumnsContainer">
                                <!-- Nạp động -->
                            </div>
                        </div>

                        <!-- TIER 3: LỊCH DANH SÁCH (THEO MOCKUP IMAGE 14) -->
                        <div id="tierDayView" style="display:none;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <button class="btn-fpt-secondary btn-fpt-sm" onclick="changeCalendarView('month')">
                                    <i class="bi bi-arrow-left me-1"></i> Quay lại Lịch Tháng
                                </button>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge text-white px-3 py-2 fw-semibold rounded-pill" style="background:#111111;" id="selectedDayLabel">
                                        Thứ Bảy, 15/11/2026
                                    </span>
                                </div>
                            </div>
                            <div class="d-flex flex-column gap-3" id="dayTimelineContainer">
                                <!-- Nạp động -->
                            </div>
                        </div>
                    </div>

                    <!-- CỘT PHẢI: CHI TIẾT NGÀY CHUẨN MOCKUP IMAGE 14 (100% CHIỀU CAO, KHÔNG BỊ CO ÉP) -->
                    <div class="calendar-sidebar-col" id="calendarRightSidebar" style="height: 100%; display: flex; flex-direction: column;">
                        
                        <div class="cal-sidebar-card cal-day-detail-card flex-1 d-flex flex-column overflow-hidden h-100" id="calDayDetailCard">
                            <!-- Header cố định (shrink-0) -->
                            <div class="d-flex align-items-center justify-content-between mb-3 pb-2.5 border-bottom shrink-0" style="border-color: rgba(17, 17, 17, 0.06) !important;">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-calendar3 text-secondary" style="font-size: 15px;"></i>
                                    <h5 class="fw-bold mb-0 text-dark" style="font-size: 15px; letter-spacing: -0.2px;" id="calSelectedDayTitle">
                                        Thứ 7, 15/11/2026
                                    </h5>
                                </div>

                                <div class="d-flex align-items-center gap-1.5">
                                    <span class="badge rounded-pill fw-semibold" id="calActivityCountBadge" style="background: #F4F4F5; color: #1D1D1F; font-size: 11.5px; padding: 5px 10px;">
                                        2 hoạt động
                                    </span>
                                    <?php if (!empty($perms['canCreateEvent']) || !empty($perms['canCreateNote'])): ?>
                                    <button type="button" class="btn btn-dark btn-sm rounded-pill px-2.5 py-1" onclick="toggleCalendarInlineComposer('event')" title="Thêm nhanh sự kiện, ca trực hoặc ghi chú vào ngày này" style="font-size: 11.5px;">
                                        <i class="bi bi-plus-lg"></i> Thêm
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if (!empty($perms['canCreateEvent']) || !empty($perms['canCreateNote'])): ?>
                            <!-- Inline CRUD Composer ngay trong Lịch (Không bật Popup) -->
                            <div id="calInlineComposer" class="d-none mb-2.5 p-2.5 pm-box-muted shrink-0">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <div class="btn-group btn-group-sm" role="group">
                                        <button type="button" class="btn btn-dark active d-inline-flex align-items-center gap-1" id="calCompTabEvent" onclick="switchCalendarComposerTab('event')"><i class="bi bi-calendar-event"></i><span>Sự kiện</span></button>
                                        <button type="button" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1" id="calCompTabShift" onclick="switchCalendarComposerTab('shift')"><i class="bi bi-clock"></i><span>Ca trực</span></button>
                                        <button type="button" class="btn btn-outline-secondary d-inline-flex align-items-center gap-1" id="calCompTabNote" onclick="switchCalendarComposerTab('note')"><i class="bi bi-sticky"></i><span>Ghi chú</span></button>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-light py-0 px-2" onclick="toggleCalendarInlineComposer()" title="Đóng" aria-label="Đóng"><i class="bi bi-x-lg"></i></button>
                                </div>

                                <!-- Form 1: Tạo Sự kiện ngay trên ngày đang chọn -->
                                <form id="calCompFormEvent" onsubmit="handleInlineCreateEvent(event)">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                                    <input type="hidden" name="department" value="<?= htmlspecialchars($userProfile['department'] ?? 'Công nghệ Thông tin') ?>">
                                    <div class="d-flex flex-column gap-1.5">
                                        <input type="text" name="title" class="form-control form-control-sm" placeholder="Tên sự kiện mới *" required>
                                        <select name="location_id" class="form-select form-select-sm" required>
                                            <?php foreach ($locations ?? [] as $loc): ?>
                                            <option value="<?= (int)$loc['id'] ?>"><?= htmlspecialchars($loc['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="row g-1.5">
                                            <div class="col-6">
                                                <input type="datetime-local" name="start_time" id="calCompEventStart" class="form-control form-control-sm" required>
                                            </div>
                                            <div class="col-6">
                                                <input type="datetime-local" name="end_time" id="calCompEventEnd" class="form-control form-control-sm" required>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-dark btn-sm w-100">Tạo sự kiện vào lịch</button>
                                    </div>
                                </form>

                                <!-- Form 2: Tạo Ca trực ngay trên ngày đang chọn -->
                                <form id="calCompFormShift" class="d-none" onsubmit="handleWorkspaceShiftSave(event)">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                                    <div class="d-flex flex-column gap-1.5">
                                        <select name="event_id" id="calCompShiftEventSelect" class="form-select form-select-sm" onchange="onCalendarShiftEventSelectChange(this)" required>
                                            <?php foreach ($events ?? [] as $ev): ?>
                                            <?php $evDateAttr = substr((string)($ev['start_time'] ?? ''), 0, 10); ?>
                                            <option value="<?= (int)$ev['id'] ?>" data-date="<?= htmlspecialchars($evDateAttr) ?>">
                                                <?= htmlspecialchars($ev['title']) ?><?= $evDateAttr ? ' (' . date('d/m/Y', strtotime($evDateAttr)) . ')' : '' ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div id="calCompShiftEventHint" class="d-none rounded-2 px-2 py-1" style="font-size: 11px; background: #FFFBEB; color: #B45309; border: 1px solid #FDE68A;"></div>
                                        <input type="text" name="name" class="form-control form-control-sm" placeholder="Tên ca trực (VD: Ca 1: Đón khách) *" required>
                                        <div class="row g-1.5">
                                            <div class="col-6">
                                                <select name="shift_type" class="form-select form-select-sm">
                                                    <option value="FACILITY">Hậu cần</option>
                                                    <option value="MEDIA">Media</option>
                                                </select>
                                            </div>
                                            <div class="col-3">
                                                <input type="number" name="target_qty" class="form-control form-control-sm" value="3" min="1" title="Chỉ tiêu">
                                            </div>
                                            <div class="col-3">
                                                <input type="number" name="remuneration_amount" class="form-control form-control-sm" value="150000" step="10000" title="Thù lao">
                                            </div>
                                        </div>
                                        <div class="row g-1.5">
                                            <div class="col-6">
                                                <input type="datetime-local" name="start_time" id="calCompShiftStart" class="form-control form-control-sm" required>
                                            </div>
                                            <div class="col-6">
                                                <input type="datetime-local" name="end_time" id="calCompShiftEnd" class="form-control form-control-sm" required>
                                            </div>
                                        </div>
                                        <button type="submit" class="btn btn-dark btn-sm w-100">Thêm ca trực vào lịch</button>
                                    </div>
                                </form>

                                <!-- Form 3: Tạo Ghi chú lịch ngay trên ngày đang chọn -->
                                <form id="calCompFormNote" class="d-none" onsubmit="handleCalendarInlineNoteSubmit(event)">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? '') ?>">
                                    <input type="hidden" name="date" id="calCompNoteDate" value="">
                                    <div class="d-flex flex-column gap-1.5">
                                        <input type="text" name="title" class="form-control form-control-sm" placeholder="Tiêu đề ghi chú / nhắc lịch *" required>
                                        <textarea name="content" class="form-control form-control-sm" rows="2" placeholder="Nội dung ghi chú..."></textarea>
                                        <button type="submit" class="btn btn-dark btn-sm w-100">Lưu ghi chú</button>
                                    </div>
                                </form>
                            </div>
                            <?php endif; ?>

                            <!-- Tabs phân loại nhanh chi tiết ngày (ẩn) -->
                            <div class="cal-day-filter-tabs d-flex align-items-center gap-1.5 mb-2.5 pb-1 overflow-x-auto shrink-0" id="calDayFilterTabs" style="display: none;"></div>

                            <!-- Danh sách cuộn nội bộ (flex-1 overflow-y-auto min-h-0) -->
                            <div class="cal-scrollable-list flex-1 overflow-y-auto min-h-0 pe-1" id="calSelectedDayContent">
                                <!-- Nạp động qua JS chuẩn Mockup Image 14 -->
                            </div>
                        </div>

                    </div>

                </div>
            </section>

            
            

            <!-- TAB 2: BẢNG NGHIỆM THU KẾ TOÁN & KIỂM DUYỆT THÙ LAO (ADMIN / ORGANIZER / STAFF) -->
