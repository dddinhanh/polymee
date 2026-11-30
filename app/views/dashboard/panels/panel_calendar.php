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
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border p-1" style="border-radius: 10px; font-size: 12.5px; border-color: var(--fpt-slate-border) !important;">
                                        <li><a class="dropdown-item rounded-2 py-1.5" href="javascript:void(0)" onclick="filterDayDetailTab('all')">Tất cả hoạt động</a></li>
                                        <li><a class="dropdown-item rounded-2 py-1.5" href="javascript:void(0)" onclick="filterDayDetailTab('shift')">Chỉ ca trực CTV</a></li>
                                        <li><a class="dropdown-item rounded-2 py-1.5" href="javascript:void(0)" onclick="filterDayDetailTab('event')">Chỉ sự kiện BTC</a></li>
                                        <li><a class="dropdown-item rounded-2 py-1.5" href="javascript:void(0)" onclick="filterDayDetailTab('other')">Bảo trì &amp; Khác</a></li>
                                    </ul>
                                </div>
                                <div class="dropdown">
                                    <button type="button" class="cal-nav-btn" data-bs-toggle="dropdown" aria-expanded="false" title="Tùy chọn khác">
                                        <i class="bi bi-three-dots"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border p-1" style="border-radius: 10px; font-size: 12.5px; border-color: var(--fpt-slate-border) !important;">
                                        <li><a class="dropdown-item rounded-2 py-1.5" href="javascript:void(0)" onclick="goToday()"><i class="bi bi-calendar-check me-1.5"></i>Về ngày hôm nay</a></li>
                                        <li><a class="dropdown-item rounded-2 py-1.5" href="javascript:void(0)" onclick="showAddNoteModal()"><i class="bi bi-plus-lg me-1.5"></i>Tạo lịch / Ghi chú</a></li>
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

                        <!-- TIER 2: LỊCH TUẦN (7 CỘT THỨ 2 -> CN) -->
                        <div id="tierWeekView" style="display:none;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <button class="btn-fpt-secondary btn-fpt-sm" onclick="changeCalendarView('month')">
                                    <i class="bi bi-arrow-left me-1"></i> Quay lại Lịch Tháng
                                </button>
                                <span class="badge bg-light text-dark border px-3 py-2 fw-bold" id="weekRangeLabel">Tuần 46 • Tháng 11/2026</span>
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

                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge rounded-pill fw-semibold" id="calActivityCountBadge" style="background: #F4F4F5; color: #1D1D1F; font-size: 11.5px; padding: 5px 10px;">
                                        2 hoạt động
                                    </span>
                                </div>
                            </div>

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
