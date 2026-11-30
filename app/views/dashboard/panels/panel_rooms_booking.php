            <section id="panelRoomsBooking" style="display:none !important; flex-direction: column;" class="spa-panel fade-in-up">
                <div class="saas-card flex-1 overflow-hidden d-flex flex-column h-100">
                    <div class="saas-card-header flex-shrink-0 d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 border-bottom">
                        <div>
                            <h3 class="fw-bold mb-0 text-dark" style="font-size: 16px;">Phòng Ốc, Thiết Bị & Lịch Đặt Phòng</h3>
                            <small class="text-muted">Quản lý cơ sở vật chất, tình trạng sử dụng và phê duyệt yêu cầu đặt phòng</small>
                        </div>
                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" onclick="openCreateShiftModal()">
                            <i class="bi bi-plus-lg me-1"></i> Đặt Phòng Mới
                        </button>
                    </div>
                    <div class="p-3 overflow-y-auto flex-1">
                        <!-- BANNER HẬU SỰ KIỆN: MINH CHỨNG NGHIỆM THU (MOCKUP IMAGE 1) -->
                        <div class="p-3 mb-3 rounded-3 border bg-white shadow-2xs">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2.5">
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <span class="badge rounded-pill fw-bold" style="background: #F59E0B; color: #FFFFFF; font-size: 10px; padding: 4px 8px; letter-spacing: 0.5px;">HẬU SỰ KIỆN</span>
                                        <h5 class="fw-bold text-dark mb-0" style="font-size: 15px; letter-spacing: -0.2px;">Minh Chứng Nghiệm Thu Sau Mỗi Sự Kiện Hoàn Thành</h5>
                                    </div>
                                    <p class="text-muted mb-0" style="font-size: 12px;">
                                        Role CTV: Up ảnh hiện trường &bull; Role CTV Media: Up link Google Drive kèm logo & chỉnh sửa sáng &bull; Giảng Viên: Duyệt đã đầy đủ minh chứng để nghiệm thu
                                    </p>
                                </div>
                                <div class="badge d-inline-flex align-items-center gap-1.5 py-1.5 px-3 rounded-pill fw-bold" style="background: #E0F2FE; color: #0284C7; border: 1px solid #BAE6FD; font-size: 11.5px;">
                                    <i class="bi bi-shield-check"></i>
                                    <span>Zero–Fraud Acceptance</span>
                                </div>
                            </div>
                            <div class="row g-2.5">
                                <div class="col-12 col-md-4">
                                    <div class="p-2.5 rounded-3 border h-100" style="background: #FAFAFC;">
                                        <div class="d-flex align-items-center gap-1.5 mb-1">
                                            <span class="badge rounded-pill" style="background: #2563EB; color: #FFFFFF; font-size: 9.5px; font-weight: 600;">Role CTV Thường</span>
                                            <strong class="text-dark" style="font-size: 12.5px;">Ảnh Hiện Trường Có Mặt</strong>
                                        </div>
                                        <p class="text-muted mb-0" style="font-size: 11.5px; line-height: 1.4;">
                                            CTV có nhiệm vụ chụp ảnh có mặt thực tế tại vị trí trực (áo cam FPoly) để chứng minh có mặt nghiệm thu.
                                        </p>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <div class="p-2.5 rounded-3 border h-100" style="background: #FAFAFC;">
                                        <div class="d-flex align-items-center gap-1.5 mb-1">
                                            <span class="badge rounded-pill" style="background: #F59E0B; color: #FFFFFF; font-size: 9.5px; font-weight: 600;">Role CTV Media</span>
                                            <strong class="text-dark" style="font-size: 12.5px;">Link Drive Đã Chỉnh Sáng & Logo</strong>
                                        </div>
                                        <p class="text-muted mb-0" style="font-size: 11.5px; line-height: 1.4;">
                                            CTV Media tải link Google Drive bộ ảnh sự kiện đã được <strong>gắn logo FPT Poly</strong> và <strong>hậu kỳ chỉnh sáng</strong>.
                                        </p>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <div class="p-2.5 rounded-3 border h-100" style="background: #FAFAFC;">
                                        <div class="d-flex align-items-center gap-1.5 mb-1">
                                            <span class="badge rounded-pill" style="background: #16A34A; color: #FFFFFF; font-size: 9.5px; font-weight: 600;">Role Giảng Viên</span>
                                            <strong class="text-dark" style="font-size: 12.5px;">Duyệt / Nhắc Nhở Qua Email</strong>
                                        </div>
                                        <p class="text-muted mb-0" style="font-size: 11.5px; line-height: 1.4;">
                                            Giảng viên kiểm tra minh chứng duyệt nghiệm thu, hoặc <strong>gửi email nhắc nhở</strong> nếu CTV chưa nộp ảnh.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <!-- Room 1 -->
                            <div class="col-12 col-md-6 col-xl-4">
                                <div class="saas-card p-3.5 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2.5 py-1">
                                                <i class="bi bi-circle-fill me-1" style="font-size:6px;"></i> Sẵn sàng
                                            </span>
                                            <span class="text-muted small num-tabular">Sức chứa: 500</span>
                                        </div>
                                        <h5 class="fw-bold text-dark mb-1">Hội trường Trịnh Văn Bô</h5>
                                        <small class="text-muted d-block mb-3">Tòa nhà Innovation • Hội trường trung tâm</small>
                                        <div class="saas-kv-grid is-single mb-3">
                                            <div class="saas-kv-item">
                                                <span class="saas-kv-label">Thiết Bị Sẵn Có</span>
                                                <span class="saas-kv-val" style="font-size:12.5px;">Âm thanh sân khấu, Máy chiếu 4K, 4 Micro không dây, Điều hòa trung tâm</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                        <small class="text-muted">Đã đặt 3 sự kiện tháng này</small>
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="openCreateShiftModal()">Đặt phòng</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Room 2 -->
                            <div class="col-12 col-md-6 col-xl-4">
                                <div class="saas-card p-3.5 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1">
                                                <i class="bi bi-clock-fill me-1" style="font-size:6px;"></i> Đang sử dụng
                                            </span>
                                            <span class="text-muted small num-tabular">Sức chứa: 45</span>
                                        </div>
                                        <h5 class="fw-bold text-dark mb-1">Phòng Lab AI - 405</h5>
                                        <small class="text-muted d-block mb-3">Tòa B, Tầng 4 • Phòng máy chuyên dụng</small>
                                        <div class="saas-kv-grid is-single mb-3">
                                            <div class="saas-kv-item">
                                                <span class="saas-kv-label">Thiết Bị Sẵn Có</span>
                                                <span class="saas-kv-val" style="font-size:12.5px;">40 Máy trạm AI GPU, Máy chiếu tương tác, Đường truyền 1Gbps</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                        <small class="text-muted">Lịch trực: 13:00 - 17:00 hôm nay</small>
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="navigateToPage('calendar')">Xem ca trực</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Room 3 -->
                            <div class="col-12 col-md-6 col-xl-4">
                                <div class="saas-card p-3.5 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2.5 py-1">
                                                <i class="bi bi-circle-fill me-1" style="font-size:6px;"></i> Sẵn sàng
                                            </span>
                                            <span class="text-muted small num-tabular">Sức chứa: 80</span>
                                        </div>
                                        <h5 class="fw-bold text-dark mb-1">Phòng Hội Thảo 301</h5>
                                        <small class="text-muted d-block mb-3">Tòa C, Tầng 3 • Bàn tròn chuyên đề</small>
                                        <div class="saas-kv-grid is-single mb-3">
                                            <div class="saas-kv-item">
                                                <span class="saas-kv-label">Thiết Bị Sẵn Có</span>
                                                <span class="saas-kv-val" style="font-size:12.5px;">Màn hình LED 120 inch, Micro cổ ngỗng, Hệ thống họp trực tuyến</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                        <small class="text-muted">Triển lãm FPoly Creative</small>
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="openCreateShiftModal()">Đặt phòng</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Room 4 -->
                            <div class="col-12 col-md-6 col-xl-4">
                                <div class="saas-card p-3.5 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2.5 py-1">
                                                <i class="bi bi-circle-fill me-1" style="font-size:6px;"></i> Sẵn sàng
                                            </span>
                                            <span class="text-muted small num-tabular">Sức chứa: 1000</span>
                                        </div>
                                        <h5 class="fw-bold text-dark mb-1">Central Yard (Sân Trung Tâm)</h5>
                                        <small class="text-muted d-block mb-3">Khuôn viên ngoài trời • Sân khấu lớn</small>
                                        <div class="saas-kv-grid is-single mb-3">
                                            <div class="saas-kv-item">
                                                <span class="saas-kv-label">Thiết Bị Sẵn Có</span>
                                                <span class="saas-kv-val" style="font-size:12.5px;">Sân khấu khung thép, Hệ thống đèn Beam, Dù che cánh buồm</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                        <small class="text-muted">Giải thể thao FPoly 2026</small>
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="openCreateShiftModal()">Đặt phòng</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Room 5 -->
                            <div class="col-12 col-md-6 col-xl-4">
                                <div class="saas-card p-3.5 h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-2.5 py-1">
                                                <i class="bi bi-circle-fill me-1" style="font-size:6px;"></i> Sẵn sàng
                                            </span>
                                            <span class="text-muted small num-tabular">Sức chứa: 40</span>
                                        </div>
                                        <h5 class="fw-bold text-dark mb-1">Phòng Lab IoT - 406</h5>
                                        <small class="text-muted d-block mb-3">Tòa B, Tầng 4 • Thiết bị nhúng & Mạng</small>
                                        <div class="saas-kv-grid is-single mb-3">
                                            <div class="saas-kv-item">
                                                <span class="saas-kv-label">Thiết Bị Sẵn Có</span>
                                                <span class="saas-kv-val" style="font-size:12.5px;">Kit vi điều khiển ESP32/Raspberry Pi, Máy hiện sóng, Mạng nội bộ</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                        <small class="text-muted">Phục vụ Workshop AI</small>
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="openCreateShiftModal()">Đặt phòng</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- =========================================================
                 PANEL 15: KHÁM PHÁ CÔNG VIỆC (EXPLORE JOBS - FOR CTV)
                 ========================================================= -->
