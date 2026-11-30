            <section id="panelOverviewReport" style="display:none !important; flex-direction: column;" class="spa-panel fade-in-up">

                <!-- 1. Studio Odometer KPI Strip -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 flex-shrink-0 px-1">
                    <div class="d-flex flex-wrap align-items-center gap-4">
                        <div class="d-flex align-items-baseline gap-2">
                            <span class="fw-bold text-dark num-tabular studio-odometer" data-target="<?= count($events ?? []) ?>" style="font-size: 28px; line-height: 1; letter-spacing: -0.03em;"><?= count($events ?? []) ?></span>
                            <span class="text-muted fw-medium" style="font-size: 13px;">Sự kiện</span>
                        </div>
                        <div class="vr opacity-25" style="height: 22px;"></div>
                        <div class="d-flex align-items-baseline gap-2">
                            <span class="fw-bold text-dark num-tabular studio-odometer" data-target="<?= count($shifts ?? []) ?>" style="font-size: 28px; line-height: 1; letter-spacing: -0.03em;"><?= count($shifts ?? []) ?></span>
                            <span class="text-muted fw-medium" style="font-size: 13px;">Ca trực</span>
                        </div>
                        <div class="vr opacity-25" style="height: 22px;"></div>
                        <div class="d-flex align-items-baseline gap-2">
                            <span class="fw-bold num-tabular studio-odometer" data-target="<?= count($accountingList ?? []) ?>" style="font-size: 28px; line-height: 1; letter-spacing: -0.03em; color: #EA580C;"><?= count($accountingList ?? []) ?></span>
                            <span class="text-muted fw-medium" style="font-size: 13px;">Hồ sơ nghiệm thu</span>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-1.5">
                        <button type="button" class="studio-filter-pill is-active" onclick="filterStudioSessions('all', this)">Tất cả</button>
                        <button type="button" class="studio-filter-pill" onclick="filterStudioSessions('in_progress', this)">Đang diễn ra</button>
                        <button type="button" class="studio-filter-pill" onclick="filterStudioSessions('scheduled', this)">Đã xếp lịch</button>
                    </div>
                </div>

                <!-- 2. Main 2-Column Studio Workspace -->
                <div class="row g-3 flex-1 min-h-0 overflow-hidden" id="overviewMainSplitRow">

                    <!-- Left-Center Column: Interactive Session Cards + Việc cần làm hôm nay -->
                    <div class="col-12 col-lg-8 h-100 min-h-0 d-flex flex-column gap-3 overflow-y-auto pe-1">

                        <!-- Interactive Studio Session Cards Grid -->
                        <div class="row g-2.5 flex-shrink-0" id="studioSessionsGrid">
                            <div class="col-12 col-md-4">
                                <div class="studio-session-card is-active-orange studio-stagger-in" style="--stagger-delay: 0ms;" data-status="in_progress" onclick="navigateToPage('my-shifts')">
                                    <div class="d-flex align-items-start justify-content-between gap-2">
                                        <div>
                                            <div class="fw-bold" style="font-size: 14px; line-height: 1.3;">Ca 2: Điều phối sân khấu</div>
                                            <div class="studio-session-sub" style="font-size: 11.5px; margin-top: 2px;">FPoly TechDay 2026</div>
                                        </div>
                                        <span class="studio-arrow-btn"><i class="bi bi-arrow-right"></i></span>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between pt-2">
                                        <span class="studio-session-meta num-tabular" style="font-size: 11px;">13:30 – 17:30</span>
                                        <button type="button" class="studio-status-pill" onclick="toggleStudioSessionActive(event, this.closest('.studio-session-card'), 'Ca 2: Điều phối sân khấu')">
                                            <span class="studio-status-label">Đang diễn ra</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 col-md-4">
                                <div class="studio-session-card studio-stagger-in" style="--stagger-delay: 90ms;" data-status="scheduled" onclick="navigateToPage('contract-dossier')">
                                    <div class="d-flex align-items-start justify-content-between gap-2">
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 14px; line-height: 1.3;">Ký duyệt hợp đồng HDNT</div>
                                            <div class="studio-session-sub text-muted" style="font-size: 11.5px; margin-top: 2px;">Nghiệm thu thù lao CTV</div>
                                        </div>
                                        <span class="studio-arrow-btn"><i class="bi bi-arrow-right"></i></span>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between pt-2">
                                        <span class="studio-session-meta text-muted num-tabular" style="font-size: 11px;">Hôm nay • 15:00</span>
                                        <button type="button" class="studio-status-pill" onclick="toggleStudioSessionActive(event, this.closest('.studio-session-card'), 'Ký duyệt hợp đồng HDNT')">
                                            <span class="studio-status-label">Đã xếp lịch</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 col-md-4">
                                <div class="studio-session-card studio-stagger-in" style="--stagger-delay: 180ms;" data-status="scheduled" onclick="navigateToPage('submissions')">
                                    <div class="d-flex align-items-start justify-content-between gap-2">
                                        <div>
                                            <div class="fw-bold text-dark" style="font-size: 14px; line-height: 1.3;">Thẩm định ảnh Media</div>
                                            <div class="studio-session-sub text-muted" style="font-size: 11.5px; margin-top: 2px;">Google Drive &amp; Hiện trường</div>
                                        </div>
                                        <span class="studio-arrow-btn"><i class="bi bi-arrow-right"></i></span>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between pt-2">
                                        <span class="studio-session-meta text-muted num-tabular" style="font-size: 11px;">Chờ duyệt • 16:30</span>
                                        <button type="button" class="studio-status-pill" onclick="toggleStudioSessionActive(event, this.closest('.studio-session-card'), 'Thẩm định ảnh Media')">
                                            <span class="studio-status-label">Đã xếp lịch</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Việc cần làm hôm nay -->
                        <div class="card rounded-3 p-3 d-flex flex-column flex-1 min-h-0 overflow-hidden bg-white" style="border: 1px solid rgba(17, 17, 17, 0.07);">
                            <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom flex-shrink-0" style="border-color: rgba(17, 17, 17, 0.06) !important;">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-check2-square text-dark" style="font-size: 15px;"></i>
                                    <h6 class="fw-bold mb-0 text-dark" style="font-size: 14px;">Việc cần làm hôm nay</h6>
                                </div>
                            </div>

                            <div class="d-flex flex-column gap-2 overflow-y-auto flex-1 min-h-0 pe-1">
                                <div class="dash-todo-card">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background: #FFF7ED; color: #EA580C; font-size: 16px;">
                                            <i class="bi bi-upload"></i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0.5" style="font-size: 13.5px;">Nộp minh chứng hậu cần</h6>
                                            <div class="text-muted small" style="font-size: 11.5px;">Ca 2 • Chung kết KN trẻ</div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge rounded-pill" style="background: #FFF7ED; color: #EA580C; font-size: 11px; padding: 4px 10px; font-weight: 600;">Cần thực hiện</span>
                                        <button type="button" class="btn btn-studio-obsidian btn-sm" style="height: 32px; padding: 0 14px !important; font-size: 11.5px !important;" onclick="navigateToPage('submissions')">Nộp ngay</button>
                                    </div>
                                </div>

                                <div class="dash-todo-card">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background: #F4F4F5; color: #18181B; font-size: 16px;">
                                            <i class="bi bi-file-earmark-text"></i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0.5" style="font-size: 13.5px;">Đối soát hồ sơ hợp đồng điện tử</h6>
                                            <div class="text-muted small" style="font-size: 11.5px;">Kiểm tra VNeID &amp; STK nhận thù lao</div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" style="font-size: 11.5px;" onclick="navigateToPage('contract-dossier')">Xem hồ sơ</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Dark Obsidian Context Rail (#18181B) -->
                    <div class="col-12 col-lg-4 h-100 min-h-0">
                        <div class="studio-dark-panel">
                            <div class="d-flex align-items-center justify-content-between mb-3 pb-2" style="border-bottom: 1px solid rgba(17, 17, 17, 0.07);">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-soundwave" style="color: #EA580C; font-size: 16px;"></i>
                                    <h6 class="fw-bold mb-0 text-dark" style="font-size: 14.5px;">Lịch sắp tới</h6>
                                </div>
                                <button type="button" class="btn btn-sm rounded-circle text-dark d-inline-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #F4F4F5; border: 1px solid rgba(17, 17, 17, 0.07);" onclick="navigateToPage('calendar')" title="Mở lịch đầy đủ">
                                    <i class="bi bi-arrow-up-right" style="font-size: 12px;"></i>
                                </button>
                            </div>

                            <div class="d-flex flex-column gap-3 overflow-y-auto flex-1 min-h-0 pe-1">
                                <div class="studio-dark-timeline-item">
                                    <div class="text-muted num-tabular mb-1" style="font-size: 11px;">08:00 • Hôm nay</div>
                                    <div class="studio-dark-card" onclick="navigateToPage('calendar')">
                                        <div class="fw-semibold text-dark" style="font-size: 13px;">FPoly TechDay 2026</div>
                                        <div class="text-muted mt-0.5" style="font-size: 11.5px;">Hội trường Trịnh Văn Bô • Đã phân công</div>
                                    </div>
                                </div>

                                <div class="studio-dark-timeline-item">
                                    <div class="text-muted num-tabular mb-1" style="font-size: 11px;">13:00 • Thứ 4</div>
                                    <div class="studio-dark-card" onclick="navigateToPage('my-shifts')">
                                        <div class="fw-semibold text-dark" style="font-size: 13px;">Workshop AI &amp; Bảo trì Lab</div>
                                        <div class="text-muted mt-0.5" style="font-size: 11.5px;">Phòng CSC • Sắp diễn ra</div>
                                    </div>
                                </div>

                                <div class="studio-dark-timeline-item">
                                    <div class="text-muted num-tabular mb-1" style="font-size: 11px;">16:00 • Thứ 6</div>
                                    <div class="studio-dark-card" onclick="navigateToPage('contract-dossier')">
                                        <div class="fw-semibold text-dark" style="font-size: 13px;">Quyết toán thù lao đợt 1</div>
                                        <div class="text-muted mt-0.5" style="font-size: 11.5px;">Phòng Hành chính • Dự kiến</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
