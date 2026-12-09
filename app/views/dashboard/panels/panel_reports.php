            <section id="panelReports" style="display:none !important; flex-direction: column;" class="spa-panel fade-in-up">
                <div class="d-flex flex-column gap-3 pb-3" id="reportsAnalyticsRoot">

                    <!-- 1. Filter & Export Bar -->
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 border-bottom" style="border-color: var(--fpt-slate-border) !important; padding-bottom: 16px; padding-right: 6px; margin-bottom: 4px;">
                        <div class="d-flex flex-wrap align-items-center gap-3">
                            <div class="pm-underline-filter-bar" id="reportTimePresetGroup" role="group" aria-label="Bộ lọc thời gian">
                                <button type="button" class="cal-view-btn active" data-preset="all" onclick="setReportTimePreset('all', this)">Tất cả</button>
                                <button type="button" class="cal-view-btn" data-preset="month" onclick="setReportTimePreset('month', this)">Theo tháng</button>
                                <button type="button" class="cal-view-btn" data-preset="semester" onclick="setReportTimePreset('semester', this)">Theo kỳ</button>
                                <button type="button" class="cal-view-btn" data-preset="custom" onclick="setReportTimePreset('custom', this)">Tùy chọn</button>
                            </div>

                            <div class="d-none align-items-center gap-1.5" id="reportMonthWrap">
                                <input type="month" class="form-control form-control-sm" id="reportMonthPicker" value="2026-11" onchange="renderReportsAnalytics()" style="width: 145px;">
                            </div>

                            <div class="d-none align-items-center gap-1.5" id="reportSemesterWrap">
                                <select class="form-select form-select-sm" id="reportSemesterSelect" onchange="renderReportsAnalytics()" style="width: 155px;">
                                    <option value="spring">Spring (Tháng 1–4)</option>
                                    <option value="summer">Summer (Tháng 5–8)</option>
                                    <option value="fall" selected>Fall (Tháng 9–12)</option>
                                </select>
                                <select class="form-select form-select-sm" id="reportSemesterYear" onchange="renderReportsAnalytics()" style="width: 88px;">
                                    <option value="2026" selected>2026</option>
                                    <option value="2025">2025</option>
                                </select>
                            </div>

                            <div class="d-none align-items-center gap-1.5" id="reportCustomDateWrap">
                                <input type="date" class="form-control form-control-sm" id="reportDateFrom" onchange="renderReportsAnalytics()" style="width: 132px;">
                                <span class="text-muted small">–</span>
                                <input type="date" class="form-control form-control-sm" id="reportDateTo" onchange="renderReportsAnalytics()" style="width: 132px;">
                            </div>

                            <?php if (!empty($perms['canViewAllAccounting']) || !empty($perms['canCreateShift'])): ?>
                            <select class="form-select form-select-sm" id="reportDeptFilter" onchange="renderReportsAnalytics()" style="width: 165px;">
                                <option value="">Tất cả bộ môn</option>
                            </select>
                            <?php endif; ?>

                            <select class="form-select form-select-sm" id="reportTypeFilter" onchange="renderReportsAnalytics()" style="width: 150px;">
                                <option value="">Tất cả loại ca</option>
                                <option value="FACILITY">Hậu cần / Kỹ thuật</option>
                                <option value="MEDIA">Media / Truyền thông</option>
                            </select>

                            <button type="button" class="btn btn-sm btn-light border px-2.5" onclick="resetReportFilters()" title="Đặt lại bộ lọc" style="height: 31px; border-radius: 8px; font-size: 12px;">
                                <i class="bi bi-arrow-counterclockwise"></i>
                            </button>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn-row-action" onclick="exportFilteredReportCsv()" style="height: 32px; padding: 0 12px;">
                                <i class="bi bi-filetype-csv"></i>
                                <span>Xuất CSV</span>
                            </button>
                            <button type="button" class="btn btn-sm btn-studio-obsidian px-3 d-inline-flex align-items-center gap-1.5" onclick="printFilteredReport()" style="height: 32px; font-size: 12px;">
                                <i class="bi bi-printer"></i>
                                <span>In / PDF</span>
                            </button>
                        </div>
                    </div>

                    <!-- 2. 4 KPI Cards (Shared UiHelper kpi_card) -->
                    <div class="row g-2.5" id="reportKpiRow">
                        <?php
                        UiHelper::render('kpi_card', [
                            'variant' => 'saas', 'col_class' => 'col-6 col-xl-3',
                            'label' => 'Sự kiện tổ chức', 'value' => '0', 'id' => 'repKpiEvents',
                            'sub' => '0 buổi / ca trực', 'sub_id' => 'repKpiEventsSub',
                            'tooltip' => 'Tổng số sự kiện trong phạm vi bộ lọc và quyền truy cập hiện tại.'
                        ]);
                        UiHelper::render('kpi_card', [
                            'variant' => 'saas', 'col_class' => 'col-6 col-xl-3',
                            'label' => 'Tỷ lệ lấp đầy ca', 'value' => '—', 'id' => 'repKpiFillRate',
                            'sub' => '0 / 0 vị trí', 'sub_id' => 'repKpiFillSub',
                            'tooltip' => 'Tính bằng tổng CTV đã phân công chia cho tổng chỉ tiêu cần tuyển của các ca.'
                        ]);
                        UiHelper::render('kpi_card', [
                            'variant' => 'saas', 'col_class' => 'col-6 col-xl-3',
                            'label' => 'Hồ sơ nghiệm thu', 'value' => '0', 'id' => 'repKpiAccepted',
                            'sub' => '0 chờ duyệt', 'sub_id' => 'repKpiAcceptedSub',
                            'tooltip' => 'Số hồ sơ đã được Giảng viên/BTC duyệt trên tổng số hồ sơ minh chứng.'
                        ]);
                        UiHelper::render('kpi_card', [
                            'variant' => 'saas', 'col_class' => 'col-6 col-xl-3',
                            'label' => 'Thù lao đã giải ngân', 'value' => '0 đ', 'id' => 'repKpiPaid',
                            'sub' => '0 đ chờ chi trả', 'sub_id' => 'repKpiPaidSub',
                            'tooltip' => 'Tổng thù lao của các hợp đồng đã ký duyệt & chi trả (Signed_Paid / Paid).'
                        ]);
                        ?>
                    </div>

                    <!-- 3. Analytics Row: Trend Chart + Breakdowns -->
                    <div class="row g-2.5">
                        <!-- Biểu đồ xu hướng sự kiện & ca trực theo thời gian -->
                        <div class="col-12 col-lg-7">
                            <div class="saas-card p-3.5 h-100 d-flex flex-column">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                    <div>
                                        <h6 class="fw-semibold text-dark mb-0" style="font-size: 14px;">Xu hướng sự kiện &amp; ca trực</h6>
                                        <span class="text-muted" style="font-size: 11.5px;" id="repTrendSubtitle">Phân bổ theo ngày tổ chức</span>
                                    </div>
                                    <div class="d-flex align-items-center gap-3" style="font-size: 11.5px;">
                                        <span class="d-inline-flex align-items-center gap-1.5 text-muted">
                                            <span style="width: 8px; height: 8px; border-radius: 2px; background: #111111; display: inline-block;"></span>Sự kiện
                                        </span>
                                        <span class="d-inline-flex align-items-center gap-1.5 text-muted">
                                            <span style="width: 8px; height: 8px; border-radius: 2px; background: #EA580C; display: inline-block;"></span>Buổi / Ca
                                        </span>
                                    </div>
                                </div>
                                <div id="repTrendChartContainer" class="position-relative flex-1" style="min-height: 210px;">
                                    <!-- SVG Chart rendered by JS -->
                                </div>
                            </div>
                        </div>

                        <!-- Hiệu quả tuyển Media/Hậu cần & Nghiệm thu/Thanh toán -->
                        <div class="col-12 col-lg-5">
                            <div class="saas-card p-3.5 h-100 d-flex flex-column justify-content-between gap-3">
                                <!-- Block A: Tuyển & Phân công CTV (Media vs Hậu cần) -->
                                <div>
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <h6 class="fw-semibold text-dark mb-0" style="font-size: 14px;">Phân công Media &amp; Hậu cần</h6>
                                        <i class="bi bi-info-circle text-muted" style="font-size: 11.5px;" title="So sánh tỷ lệ lấp đầy CTV giữa mảng Truyền thông (Media) và Hậu cần / Kỹ thuật."></i>
                                    </div>
                                    <div id="repRecruitmentStats" class="d-flex flex-column gap-2.5"></div>
                                </div>

                                <div class="border-top pt-3" style="border-color: var(--fpt-slate-border) !important;">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <h6 class="fw-semibold text-dark mb-0" style="font-size: 14px;">Nghiệm thu &amp; Thanh toán</h6>
                                        <i class="bi bi-info-circle text-muted" style="font-size: 11.5px;" title="Tỷ trọng hồ sơ theo trạng thái thẩm định và giải ngân thực tế."></i>
                                    </div>
                                    <div id="repAcceptancePaymentStats" class="d-flex flex-column gap-2.5"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 4. Bảng báo cáo theo từng sự kiện (Sticky Section + Internal Scroll) -->
                    <div class="saas-card report-detail-sticky-section">
                        <div class="report-detail-header p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="border-color: var(--fpt-slate-border) !important;">
                            <div class="d-flex align-items-center gap-2">
                                <h6 class="fw-semibold text-dark mb-0" style="font-size: 14px;">Báo cáo chi tiết theo sự kiện</h6>
                                <span class="badge rounded-pill bg-light text-dark border num-tabular" id="repTableCountBadge" style="font-size: 11px;">0 sự kiện</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <div class="input-group input-group-sm" style="width: 220px;">
                                    <span class="input-group-text border-end-0"><i class="bi bi-search" style="font-size: 11.5px;"></i></span>
                                    <input type="text" class="form-control form-control-sm border-start-0 ps-1" id="repTableSearch" placeholder="Tìm sự kiện, địa điểm..." oninput="renderReportsTableOnly()">
                                </div>
                                <select class="form-select form-select-sm" id="repTableStatusFilter" onchange="renderReportsTableOnly()" style="width: 145px;">
                                    <option value="">Tất cả trạng thái</option>
                                    <option value="upcoming">Sắp diễn ra</option>
                                    <option value="ended">Đã kết thúc</option>
                                </select>
                            </div>
                        </div>

                        <div class="table-responsive report-table-scroll">
                            <table class="table table-hover mb-0" id="reportsEventTable">
                                <thead>
                                    <tr>
                                        <th style="cursor:pointer;" onclick="sortReportsTable('title')">Sự kiện <i class="bi bi-arrow-down-up ms-1 opacity-50" style="font-size:10px;"></i></th>
                                        <th style="cursor:pointer;" onclick="sortReportsTable('date')">Thời gian <i class="bi bi-arrow-down-up ms-1 opacity-50" style="font-size:10px;"></i></th>
                                        <th class="text-end" style="cursor:pointer;" onclick="sortReportsTable('shifts')">Số ca <i class="bi bi-arrow-down-up ms-1 opacity-50" style="font-size:10px;"></i></th>
                                        <th class="text-end" style="cursor:pointer;" onclick="sortReportsTable('fill')">Lấp đầy CTV <i class="bi bi-arrow-down-up ms-1 opacity-50" style="font-size:10px;"></i></th>
                                        <th class="text-end">Nghiệm thu</th>
                                        <th class="text-end" style="cursor:pointer;" onclick="sortReportsTable('paid')">Đã giải ngân <i class="bi bi-arrow-down-up ms-1 opacity-50" style="font-size:10px;"></i></th>
                                        <th class="text-end">Chi tiết</th>
                                    </tr>
                                </thead>
                                <tbody id="reportsEventTableBody"></tbody>
                            </table>
                        </div>
                    </div>

                </div>
            </section>
