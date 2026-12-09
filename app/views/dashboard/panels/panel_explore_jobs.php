            <section id="panelExploreJobs" style="display:none !important; flex-direction: column;" class="spa-panel fade-in-up">
                
                <!-- Category Filter Pills & Status -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2.5 mb-3.5">
                    <div class="pm-underline-filter-bar" id="exploreCategoryFilters">
                        <button type="button" class="cal-view-btn active" onclick="filterExploreJobs('all', this)">Tất cả công việc</button>
                        <button type="button" class="cal-view-btn" onclick="filterExploreJobs('media', this)"><i class="bi bi-camera-video me-1"></i>Media & Quay chụp</button>
                        <button type="button" class="cal-view-btn" onclick="filterExploreJobs('tech', this)"><i class="bi bi-tools me-1"></i>Kỹ thuật & Âm thanh</button>
                        <button type="button" class="cal-view-btn" onclick="filterExploreJobs('reception', this)"><i class="bi bi-people me-1"></i>Lễ tân & Đón tiếp</button>
                        <button type="button" class="cal-view-btn" onclick="filterExploreJobs('logistics', this)"><i class="bi bi-box-seam me-1"></i>Hậu cần & Setup</button>
                    </div>
                    <span class="badge rounded-pill fw-semibold px-3 py-1.5" style="background: #F4F4F5; color: #1D1D1F; font-size: 12px; border: 1px solid rgba(17,17,17,0.07);">
                        <i class="bi bi-briefcase-fill me-1"></i><?= count($shifts ?? []) ?> ca trực sẵn sàng
                    </span>
                </div>

                <!-- Lưới Thẻ Công Việc (Job Cards Grid - 3 Cột) -->
                <div class="job-card-grid" id="exploreJobCardsContainer">
                    
                    <!-- Job Card 1: Media TechDay -->
                    <div class="saas-job-card" data-category="media">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="job-card-tag" style="background: #F3E8FF; color: #9333EA;">Media / Truyền thông</span>
                                <span class="job-card-remun">200.000 đ/ca</span>
                            </div>
                            <h6 class="fw-bold text-dark mb-1" style="font-size: 14.5px;">Ca 3: Media Phóng Sự Ảnh & Recap</h6>
                            <div class="text-primary small fw-semibold mb-2" style="font-size: 12px;"><i class="bi bi-calendar-event me-1"></i>FPoly TechDay 2026</div>
                            
                            <div class="d-flex flex-column gap-1 text-muted small mb-3" style="font-size: 12px;">
                                <div><i class="bi bi-clock me-1.5 text-muted"></i>15/11/2026 • 08:00 – 12:00</div>
                                <div><i class="bi bi-geo-alt me-1.5 text-muted"></i>Hội trường lớn A, Tòa Innovation</div>
                            </div>
                        </div>

                        <div>
                            <div class="d-flex align-items-center justify-content-between text-muted small mb-1.5" style="font-size: 11px;">
                                <span>Tiến độ nhận ca:</span>
                                <span class="fw-bold text-dark">Đã duyệt 2/3 CTV</span>
                            </div>
                            <div class="progress mb-3" style="height: 5px; border-radius: 4px;">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: 66%;"></div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-light border rounded-pill flex-1 fw-medium" onclick="openShiftDrawer(3)" style="font-size: 12px;">Chi tiết</button>
                                <button type="button" class="btn btn-sm btn-studio-obsidian rounded-pill flex-1 fw-semibold" onclick="registerShift(3, 1)" style="height: 32px; font-size: 12px;">Đăng ký ca</button>
                            </div>
                        </div>
                    </div>

                    <!-- Job Card 2: Kỹ Thuật Khởi Nghiệp Trẻ -->
                    <div class="saas-job-card" data-category="tech">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="job-card-tag" style="background: #EFF6FF; color: #2563EB;">Kỹ thuật / CSVC</span>
                                <span class="job-card-remun">180.000 đ/ca</span>
                            </div>
                            <h6 class="fw-bold text-dark mb-1" style="font-size: 14.5px;">Ca 2: Kỹ Thuật Trình Chiếu Pitching & Micro</h6>
                            <div class="text-primary small fw-semibold mb-2" style="font-size: 12px;"><i class="bi bi-calendar-event me-1"></i>Chung Kết Khởi Nghiệp Trẻ FPoly Biz</div>
                            
                            <div class="d-flex flex-column gap-1 text-muted small mb-3" style="font-size: 12px;">
                                <div><i class="bi bi-clock me-1.5 text-muted"></i>18/11/2026 • 13:00 – 17:00</div>
                                <div><i class="bi bi-geo-alt me-1.5 text-muted"></i>Hội trường B, Tòa nhà Beta</div>
                            </div>
                        </div>

                        <div>
                            <div class="d-flex align-items-center justify-content-between text-muted small mb-1.5" style="font-size: 11px;">
                                <span>Tiến độ nhận ca:</span>
                                <span class="fw-bold text-dark">Đã duyệt 1/3 CTV</span>
                            </div>
                            <div class="progress mb-3" style="height: 5px; border-radius: 4px;">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: 33%;"></div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-light border rounded-pill flex-1 fw-medium" onclick="openShiftDrawer(12)" style="font-size: 12px;">Chi tiết</button>
                                <button type="button" class="btn btn-sm btn-studio-obsidian rounded-pill flex-1 fw-semibold" onclick="registerShift(12, 5)" style="height: 32px; font-size: 12px;">Đăng ký ca</button>
                            </div>
                        </div>
                    </div>

                    <!-- Job Card 3: Lab AI -->
                    <div class="saas-job-card" data-category="tech">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="job-card-tag" style="background: #EFF6FF; color: #2563EB;">Kỹ thuật Lab</span>
                                <span class="job-card-remun">150.000 đ/ca</span>
                            </div>
                            <h6 class="fw-bold text-dark mb-1" style="font-size: 14.5px;">Ca 1: Đón Tiếp Khách Mời & Hỗ Trợ Kỹ Thuật Lab</h6>
                            <div class="text-primary small fw-semibold mb-2" style="font-size: 12px;"><i class="bi bi-calendar-event me-1"></i>Workshop: Kỷ Nguyên AI Vibe Coding</div>
                            
                            <div class="d-flex flex-column gap-1 text-muted small mb-3" style="font-size: 12px;">
                                <div><i class="bi bi-clock me-1.5 text-muted"></i>18/11/2026 • 13:00 – 17:00</div>
                                <div><i class="bi bi-geo-alt me-1.5 text-muted"></i>Phòng Lab AI, Tòa B</div>
                            </div>
                        </div>

                        <div>
                            <div class="d-flex align-items-center justify-content-between text-muted small mb-1.5" style="font-size: 11px;">
                                <span>Tiến độ nhận ca:</span>
                                <span class="fw-bold text-dark">Đã duyệt 1/3 CTV</span>
                            </div>
                            <div class="progress mb-3" style="height: 5px; border-radius: 4px;">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: 33%;"></div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-light border rounded-pill flex-1 fw-medium" onclick="openShiftDrawer(5)" style="font-size: 12px;">Chi tiết</button>
                                <button type="button" class="btn btn-sm btn-studio-obsidian rounded-pill flex-1 fw-semibold" onclick="registerShift(5, 2)" style="height: 32px; font-size: 12px;">Đăng ký ca</button>
                            </div>
                        </div>
                    </div>

                    <!-- Job Card 4: Media Giải Thể Thao -->
                    <div class="saas-job-card" data-category="media">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="job-card-tag" style="background: #F3E8FF; color: #9333EA;">Media Thể Thao</span>
                                <span class="job-card-remun">180.000 đ/ca</span>
                            </div>
                            <h6 class="fw-bold text-dark mb-1" style="font-size: 14.5px;">Ca 2: Media Thể Thao & Quay Phim Khoảnh Khắc</h6>
                            <div class="text-primary small fw-semibold mb-2" style="font-size: 12px;"><i class="bi bi-calendar-event me-1"></i>Giải Thể Thao FPoly Vô Địch 2026</div>
                            
                            <div class="d-flex flex-column gap-1 text-muted small mb-3" style="font-size: 12px;">
                                <div><i class="bi bi-clock me-1.5 text-muted"></i>20/11/2026 • 07:30 – 11:30</div>
                                <div><i class="bi bi-geo-alt me-1.5 text-muted"></i>Sân Vận Động Đa Năng</div>
                            </div>
                        </div>

                        <div>
                            <div class="d-flex align-items-center justify-content-between text-muted small mb-1.5" style="font-size: 11px;">
                                <span>Tiến độ nhận ca:</span>
                                <span class="fw-bold text-dark">0/2 CTV (Đang tuyển gấp)</span>
                            </div>
                            <div class="progress mb-3" style="height: 5px; border-radius: 4px;">
                                <div class="progress-bar bg-warning" role="progressbar" style="width: 15%;"></div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-light border rounded-pill flex-1 fw-medium" onclick="openShiftDrawer(7)" style="font-size: 12px;">Chi tiết</button>
                                <button type="button" class="btn btn-sm btn-studio-obsidian rounded-pill flex-1 fw-semibold" onclick="registerShift(7, 3)" style="height: 32px; font-size: 12px;">Đăng ký ca</button>
                            </div>
                        </div>
                    </div>

                    <!-- Job Card 5: Lễ Tân Triển Lãm -->
                    <div class="saas-job-card" data-category="reception">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="job-card-tag" style="background: #DCFCE7; color: #15803D;">Lễ tân ngoại giao</span>
                                <span class="job-card-remun">150.000 đ/ca</span>
                            </div>
                            <h6 class="fw-bold text-dark mb-1" style="font-size: 14.5px;">Ca 1: Hướng Dẫn Khách Tham Quan Gian Hàng</h6>
                            <div class="text-primary small fw-semibold mb-2" style="font-size: 12px;"><i class="bi bi-calendar-event me-1"></i>Triển Lãm Đồ Họa FPoly Creative</div>
                            
                            <div class="d-flex flex-column gap-1 text-muted small mb-3" style="font-size: 12px;">
                                <div><i class="bi bi-clock me-1.5 text-muted"></i>22/11/2026 • 07:30 – 12:00</div>
                                <div><i class="bi bi-geo-alt me-1.5 text-muted"></i>Sảnh Tòa Nhà A, FPoly Đồng Nai</div>
                            </div>
                        </div>

                        <div>
                            <div class="d-flex align-items-center justify-content-between text-muted small mb-1.5" style="font-size: 11px;">
                                <span>Tiến độ nhận ca:</span>
                                <span class="fw-bold text-dark">Đã duyệt 2/4 CTV</span>
                            </div>
                            <div class="progress mb-3" style="height: 5px; border-radius: 4px;">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: 50%;"></div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-light border rounded-pill flex-1 fw-medium" onclick="openShiftDrawer(8)" style="font-size: 12px;">Chi tiết</button>
                                <button type="button" class="btn btn-sm btn-studio-obsidian rounded-pill flex-1 fw-semibold" onclick="registerShift(8, 4)" style="height: 32px; font-size: 12px;">Đăng ký ca</button>
                            </div>
                        </div>
                    </div>

                    <!-- Job Card 6: Hậu Cần Setup -->
                    <div class="saas-job-card" data-category="logistics">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="job-card-tag" style="background: #FFF7ED; color: #C2410C;">Hậu cần sự kiện</span>
                                <span class="job-card-remun">150.000 đ/ca</span>
                            </div>
                            <h6 class="fw-bold text-dark mb-1" style="font-size: 14.5px;">Ca 1: Setup Hội Trường & Hệ Thống Trình Chiếu</h6>
                            <div class="text-primary small fw-semibold mb-2" style="font-size: 12px;"><i class="bi bi-calendar-event me-1"></i>Workshop Bộ môn CNTT Đổi Mới Đào Tạo</div>
                            
                            <div class="d-flex flex-column gap-1 text-muted small mb-3" style="font-size: 12px;">
                                <div><i class="bi bi-clock me-1.5 text-muted"></i>22/11/2026 • 13:00 – 15:30</div>
                                <div><i class="bi bi-geo-alt me-1.5 text-muted"></i>Phòng Họp 301, Tòa A</div>
                            </div>
                        </div>

                        <div>
                            <div class="d-flex align-items-center justify-content-between text-muted small mb-1.5" style="font-size: 11px;">
                                <span>Tiến độ nhận ca:</span>
                                <span class="fw-bold text-dark">Đã duyệt 1/2 CTV</span>
                            </div>
                            <div class="progress mb-3" style="height: 5px; border-radius: 4px;">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: 50%;"></div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-light border rounded-pill flex-1 fw-medium" onclick="openShiftDrawer(15)" style="font-size: 12px;">Chi tiết</button>
                                <button type="button" class="btn btn-sm btn-studio-obsidian rounded-pill flex-1 fw-semibold" onclick="registerShift(15, 7)" style="height: 32px; font-size: 12px;">Đăng ký ca</button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- =========================================================
                 PANEL 16: CHI TIẾT NGHIỆM THU (GỘP NỘP MINH CHỨNG & TRẠNG THÁI NGHIỆM THU)
                 Theo thiết kế chuẩn pixel-perfect Mockup media_1794986669899_cfaac146.jpg
                 ========================================================= -->
