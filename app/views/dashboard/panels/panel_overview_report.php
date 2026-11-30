            <section id="panelOverviewReport" style="display:none !important; flex-direction: column;" class="spa-panel fade-in-up">
                
                <!-- 4 Bento KPI Cards Chuẩn Mockup Image 13 -->
                <div class="row g-2.5 mb-2 flex-shrink-0">
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="saas-card saas-kpi-card p-2.5 d-flex align-items-center gap-2.5">
                            <div class="saas-kpi-icon" style="background:#EFF6FF; color:#2563EB;">
                                <i class="bi bi-calendar3 fs-5"></i>
                            </div>
                            <div>
                                <div class="saas-kpi-val num-tabular">2</div>
                                <div class="saas-kpi-title">Ca sắp tới</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="saas-card saas-kpi-card p-2.5 d-flex align-items-center gap-2.5">
                            <div class="saas-kpi-icon" style="background:#F0FDF4; color:#16A34A;">
                                <i class="bi bi-layers fs-5"></i>
                            </div>
                            <div>
                                <div class="saas-kpi-val num-tabular">20</div>
                                <div class="saas-kpi-title">Công việc đang nhận</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="saas-card saas-kpi-card p-2.5 d-flex align-items-center gap-2.5">
                            <div class="saas-kpi-icon" style="background:#FEF3C7; color:#D97706;">
                                <i class="bi bi-clock-history fs-5"></i>
                            </div>
                            <div>
                                <div class="saas-kpi-val num-tabular">2</div>
                                <div class="saas-kpi-title">Minh chứng chờ duyệt</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="saas-card saas-kpi-card p-2.5 d-flex align-items-center gap-2.5">
                            <div class="saas-kpi-icon" style="background:#F3E8FF; color:#9333EA;">
                                <i class="bi bi-patch-check fs-5"></i>
                            </div>
                            <div>
                                <div class="saas-kpi-val num-tabular">87.5%</div>
                                <div class="saas-kpi-title">Tỷ lệ hoàn thành</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Thân Dashboard: 2 Cột Chuẩn Mockup Image 13 -->
                <div class="row g-2.5 mb-2 flex-1 min-h-0 overflow-hidden" id="overviewMainSplitRow">
                    
                    <!-- Cột Trái: Việc Cần Làm Hôm Nay ⓘ -->
                    <div class="col-12 col-lg-7 h-100 min-h-0 d-flex flex-column">
                        <div class="card rounded-3 shadow-xs h-100 p-3 d-flex flex-column overflow-hidden" style="border: 1px solid #E2E8F0 !important; background: #FFFFFF;">
                            <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom flex-shrink-0" style="border-color: #F1F5F9 !important;">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-check2-square text-primary" style="font-size: 16px;"></i>
                                    <h6 class="fw-bold mb-0 text-dark" style="font-size: 14.5px;">Việc cần làm hôm nay</h6>
                                    <i class="bi bi-info-circle text-muted" style="font-size: 12px;" title="Danh sách các việc ưu tiên cần bạn xử lý trong ngày"></i>
                                </div>
                            </div>

                            <div class="d-flex flex-column gap-2 overflow-y-auto flex-1 min-h-0 pe-1">
                                <!-- Todo Item 1 -->
                                <div class="dash-todo-card">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: #FFF7ED; color: #EA580C; font-size: 17px;">
                                            <i class="bi bi-upload"></i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0.5" style="font-size: 14px;">Nộp minh chứng hậu cần</h6>
                                            <div class="text-muted small" style="font-size: 12px;">Ca 2 • Chung kết KN trẻ</div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2.5">
                                        <span class="badge rounded-pill" style="background: #FFF7ED; color: #EA580C; font-size: 11px; padding: 4px 10px; font-weight: 600;">
                                            ● Cần thực hiện
                                        </span>
                                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 py-1.5 fw-bold" onclick="navigateToPage('submissions')" style="font-size: 12px; background: #2563EB;">
                                            Nộp ngay
                                        </button>
                                    </div>
                                </div>

                                <!-- Todo Item 2 -->
                                <div class="dash-todo-card">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: #EFF6FF; color: #2563EB; font-size: 17px;">
                                            <i class="bi bi-calendar-check"></i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0.5" style="font-size: 14px;">Ca trực hôm nay 13:00 – 17:00</h6>
                                            <div class="text-muted small" style="font-size: 12px;">Bảo trì phòng máy Lab AI</div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2.5">
                                        <span class="badge rounded-pill" style="background: #F0FDF4; color: #16A34A; font-size: 11px; padding: 4px 10px; font-weight: 600;">
                                            ● Đã phân công
                                        </span>
                                        <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 py-1.5 fw-medium text-dark" onclick="navigateToPage('calendar')" style="font-size: 12px;">
                                            Xem chi tiết
                                        </button>
                                    </div>
                                </div>

                                <!-- Todo Item 3 -->
                                <div class="dash-todo-card">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; background: #FAF5FF; color: #9333EA; font-size: 17px;">
                                            <i class="bi bi-file-earmark-text"></i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0.5" style="font-size: 14px;">Hợp đồng chờ xác nhận</h6>
                                            <div class="text-muted small" style="font-size: 12px;">Đợt quyết toán tháng 11</div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2.5">
                                        <span class="badge rounded-pill" style="background: #FEF3C7; color: #D97706; font-size: 11px; padding: 4px 10px; font-weight: 600;">
                                            ● Chờ xác nhận
                                        </span>
                                        <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 py-1.5 fw-medium text-dark" onclick="navigateToPage('contract-dossier')" style="font-size: 12px;">
                                            Xem hồ sơ
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cột Phải: Lịch Sắp Tới → (Timeline dọc) -->
                    <div class="col-12 col-lg-5 h-100 min-h-0 d-flex flex-column">
                        <div class="card rounded-3 shadow-xs h-100 p-3 d-flex flex-column overflow-hidden" style="border: 1px solid #E2E8F0 !important; background: #FFFFFF;">
                            <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom flex-shrink-0" style="border-color: #F1F5F9 !important;">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-calendar3 text-primary" style="font-size: 16px;"></i>
                                    <h6 class="fw-bold mb-0 text-dark" style="font-size: 14.5px;">Lịch sắp tới</h6>
                                </div>
                                <a href="javascript:void(0)" onclick="navigateToPage('calendar')" class="text-decoration-none text-muted" title="Xem tất cả lịch">
                                    <i class="bi bi-arrow-right"></i>
                                </a>
                            </div>

                            <!-- Timeline Dọc -->
                            <div class="d-flex flex-column gap-2.5 pt-1 overflow-y-auto flex-1 min-h-0 pe-1">
                                <!-- Timeline Item 1 -->
                                <div class="dash-timeline-item">
                                    <div class="dash-timeline-date">
                                        <div class="dash-timeline-day">T3</div>
                                        <div class="dash-timeline-num">19</div>
                                    </div>
                                    <div class="dash-timeline-line"></div>
                                    <div class="dash-timeline-dot" style="background: #2563EB;"></div>
                                    <div class="flex-1">
                                        <h6 class="fw-bold text-dark mb-0.5" style="font-size: 13.5px;">Hỗ trợ sự kiện</h6>
                                        <div class="text-muted small" style="font-size: 12px;">09:00 – 12:00</div>
                                    </div>
                                    <span class="badge rounded-pill" style="background: #F0FDF4; color: #16A34A; font-size: 11px; padding: 4px 10px;">
                                        Đã phân công
                                    </span>
                                </div>

                                <!-- Timeline Item 2 -->
                                <div class="dash-timeline-item">
                                    <div class="dash-timeline-date">
                                        <div class="dash-timeline-day">T4</div>
                                        <div class="dash-timeline-num">20</div>
                                    </div>
                                    <div class="dash-timeline-line"></div>
                                    <div class="dash-timeline-dot" style="background: #9333EA;"></div>
                                    <div class="flex-1">
                                        <h6 class="fw-bold text-dark mb-0.5" style="font-size: 13.5px;">Bảo trì Lab AI</h6>
                                        <div class="text-muted small" style="font-size: 12px;">13:00 – 17:00</div>
                                    </div>
                                    <span class="badge rounded-pill" style="background: #EFF6FF; color: #2563EB; font-size: 11px; padding: 4px 10px;">
                                        Sắp diễn ra
                                    </span>
                                </div>

                                <!-- Timeline Item 3 -->
                                <div class="dash-timeline-item">
                                    <div class="dash-timeline-date">
                                        <div class="dash-timeline-day">T6</div>
                                        <div class="dash-timeline-num">22</div>
                                    </div>
                                    <div class="dash-timeline-line"></div>
                                    <div class="dash-timeline-dot" style="background: #94A3B8;"></div>
                                    <div class="flex-1">
                                        <h6 class="fw-bold text-dark mb-0.5" style="font-size: 13.5px;">Hậu cần sự kiện</h6>
                                        <div class="text-muted small" style="font-size: 12px;">08:00 – 12:00</div>
                                    </div>
                                    <span class="badge rounded-pill" style="background: #F1F5F9; color: #64748B; font-size: 11px; padding: 4px 10px;">
                                        Dự kiến
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3 Thẻ Điều Hướng Nhanh Chân Trang (Quick Shortcuts) -->
                <div class="row g-2.5 flex-shrink-0">
                    <div class="col-12 col-md-4">
                        <div class="dash-quick-shortcut card border-0 rounded-3 shadow-xs p-2.5 cursor-pointer" onclick="navigateToPage('calendar')" style="transition: all 0.15s ease;">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2.5">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: #EFF6FF; color: #2563EB;">
                                        <i class="bi bi-calendar3"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0.5 text-dark" style="font-size: 13.5px;">Lịch trung tâm</h6>
                                        <div class="text-muted small" style="font-size: 11.5px;">Xem sự kiện và ca trực</div>
                                    </div>
                                </div>
                                <i class="bi bi-arrow-right text-muted"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="dash-quick-shortcut card border-0 rounded-3 shadow-xs p-2.5 cursor-pointer" onclick="navigateToPage('my-shifts')" style="transition: all 0.15s ease;">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2.5">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: #F0FDF4; color: #16A34A;">
                                        <i class="bi bi-briefcase"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0.5 text-dark" style="font-size: 13.5px;">Công việc của tôi</h6>
                                        <div class="text-muted small" style="font-size: 11.5px;">Theo dõi công việc đang nhận</div>
                                    </div>
                                </div>
                                <i class="bi bi-arrow-right text-muted"></i>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-md-4">
                        <div class="dash-quick-shortcut card border-0 rounded-3 shadow-xs p-2.5 cursor-pointer" onclick="navigateToPage('contract-dossier')" style="transition: all 0.15s ease;">
                            <div class="d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2.5">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 34px; height: 34px; background: #FAF5FF; color: #9333EA;">
                                        <i class="bi bi-file-earmark-check"></i>
                                    </div>
                                    <div>
                                        <h6 class="fw-bold mb-0.5 text-dark" style="font-size: 13.5px;">Nghiệm thu & Hợp đồng</h6>
                                        <div class="text-muted small" style="font-size: 11.5px;">Quản lý nghiệm thu và hồ sơ</div>
                                    </div>
                                </div>
                                <i class="bi bi-arrow-right text-muted"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- =========================================================
                 PANEL 12: BUỔI HOẠT ĐỘNG & CA TRỰC PHÂN RÃ (SHIFTS & SESSIONS)
                 ========================================================= -->
