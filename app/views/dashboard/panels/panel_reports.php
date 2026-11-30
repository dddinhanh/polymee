            <section id="panelReports" style="display:none !important; flex-direction: column;" class="spa-panel fade-in-up">
                <div class="saas-card flex-1 overflow-hidden d-flex flex-column h-100">
                    <div class="saas-card-header flex-shrink-0 d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 border-bottom">
                        <div>
                            <h3 class="fw-bold mb-0 text-dark" style="font-size: 16px;">Báo Cáo Hiệu Quả & Thống Kê Hoạt Động</h3>
                            <small class="text-muted">Tổng hợp số liệu điều phối nhân sự, nghiệm thu và ngân sách thù lao</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="window.print()">
                            <i class="bi bi-printer me-1"></i> In Báo Cáo
                        </button>
                    </div>
                    <div class="p-3 overflow-y-auto flex-1">
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-3">
                                <div class="saas-card p-3 border text-center">
                                    <div class="saas-kpi-val text-primary"><?= count($events) ?></div>
                                    <small class="saas-kpi-title">Sự kiện tổ chức</small>
                                </div>
                            </div>
                            <div class="col-12 col-md-3">
                                <div class="saas-card p-3 border text-center">
                                    <div class="saas-kpi-val text-success">87.5%</div>
                                    <small class="saas-kpi-title">Tỷ lệ lấp đầy ca trực</small>
                                </div>
                            </div>
                            <div class="col-12 col-md-3">
                                <div class="saas-card p-3 border text-center">
                                    <div class="saas-kpi-val text-warning"><?= count($accountingList) ?></div>
                                    <small class="saas-kpi-title">Hồ sơ đã nghiệm thu</small>
                                </div>
                            </div>
                            <div class="col-12 col-md-3">
                                <div class="saas-card p-3 border text-center">
                                    <div class="saas-kpi-val text-dark"><?= number_format(count($accountingList) * 150000) ?> đ</div>
                                    <small class="saas-kpi-title">Tổng thù lao giải ngân</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

