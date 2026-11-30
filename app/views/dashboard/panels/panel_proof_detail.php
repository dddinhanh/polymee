            <section class="spa-panel fade-in-up" id="panelProofDetail" style="display:none !important; flex-direction: column;">
                
                <!-- Thanh Tiêu Đề Điều Hướng Quay Lại -->
                <div class="mb-3">
                    <div class="d-flex align-items-center gap-2 mb-0.5">
                        <button type="button" class="btn btn-sm btn-link p-0 text-dark text-decoration-none" onclick="navigateToPage('submissions')" title="Quay lại danh sách nghiệm thu">
                            <i class="bi bi-arrow-left fs-5"></i>
                        </button>
                        <h4 class="fw-bold mb-0 text-dark" style="font-size: 19px; letter-spacing: -0.2px;">Chi tiết nghiệm thu</h4>
                    </div>
                    <div class="text-muted small ms-4" style="font-size: 13px;">Xem và xét duyệt</div>
                </div>

                <!-- Thẻ Tóm Tắt CTV & Ca Trực Sự Kiện -->
                <div class="card rounded-3 shadow-xs p-3 mb-3" style="border: 1px solid #E2E8F0 !important; background: #FFFFFF;">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <!-- CTV Info -->
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle fw-bold d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; background: #E0E7FF; color: #3730A3; font-size: 15px;">
                                HL
                            </div>
                            <div>
                                <h6 class="fw-bold mb-0 text-dark" style="font-size: 14.5px;" id="proofAdminCtvName">Hoàng Minh Luân</h6>
                                <span class="badge rounded-pill mt-0.5" style="background: #F4F4F5; color: #52525B; font-size: 11px; padding: 2px 8px; font-weight: 600;">Hậu cần</span>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-3 text-muted small" style="font-size: 12.5px;">
                            <span><i class="bi bi-calendar-event me-1.5 text-muted"></i><span id="proofAdminEventTitle">Ngày hội Sinh viên FP...</span></span>
                            <span class="opacity-40">|</span>
                            <span><i class="bi bi-layers me-1.5 text-muted"></i><span id="proofAdminShiftName">Ca 2</span></span>
                            <span class="opacity-40">|</span>
                            <span><i class="bi bi-clock me-1.5 text-muted"></i><span id="proofAdminShiftTime">13:00 – 17:00</span></span>
                        </div>

                        <span class="badge rounded-pill" style="background: #FEF3C7; color: #D97706; font-size: 11.5px; padding: 5px 12px; font-weight: 600;">
                            <i class="bi bi-clock-history me-1"></i>Chờ duyệt
                        </span>
                    </div>
                </div>

                <!-- BỐ CỤC 2 CỘT: NỘI DUNG XÉT DUYỆT (~70%) & CHI TIẾT DRAWER (~30%) -->
                <div class="proof-admin-split-layout">
                    
                    <!-- LEFT MAIN CONTENT (~70%) -->
                    <div class="d-flex flex-column gap-3">
                        <div class="proof-admin-main-grid">
                            
                            <!-- CỘT 1 TRONG MAIN: LƯỚI 6 ẢNH MINH CHỨNG -->
                            <div class="card rounded-3 shadow-xs p-3.5" style="border: 1px solid #E2E8F0 !important; background: #FFFFFF;">
                                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #F1F5F9 !important;">
                                    <h6 class="fw-bold mb-0 text-dark" style="font-size: 14.5px;">Minh chứng (6 ảnh)</h6>
                                    <div class="d-flex align-items-center gap-2">
                                        <button type="button" class="btn btn-sm btn-light border px-2 py-1 text-muted" title="Xem toàn màn hình" onclick="openLightbox(0)">
                                            <i class="bi bi-arrows-angle-expand" style="font-size: 12px;"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-light border px-2 py-1 text-muted" title="Tải xuống tất cả ảnh" onclick="downloadAllProofPhotos()">
                                            <i class="bi bi-download" style="font-size: 12px;"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Lưới 6 Ảnh Minh Chứng (3 Cột x 2 Hàng) -->
                                <div class="proof-admin-photo-grid-6 mb-3">
                                    <div class="proof-photo-item is-selected" onclick="selectProofPhotoAdmin(0)">
                                        <img src="https://images.unsplash.com/photo-1516450360452-9312f5e86fc7?auto=format&fit=crop&w=600&q=80" alt="Minh chứng 1">
                                        <div class="proof-photo-zoom-btn" onclick="openLightbox(0); event.stopPropagation();"><i class="bi bi-arrows-angle-expand"></i></div>
                                    </div>
                                    <div class="proof-photo-item" onclick="selectProofPhotoAdmin(1)">
                                        <img src="https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=600&q=80" alt="Minh chứng 2">
                                        <div class="proof-photo-zoom-btn" onclick="openLightbox(1); event.stopPropagation();"><i class="bi bi-arrows-angle-expand"></i></div>
                                    </div>
                                    <div class="proof-photo-item" onclick="selectProofPhotoAdmin(2)">
                                        <img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=600&q=80" alt="Minh chứng 3">
                                        <div class="proof-photo-zoom-btn" onclick="openLightbox(2); event.stopPropagation();"><i class="bi bi-arrows-angle-expand"></i></div>
                                    </div>
                                    <div class="proof-photo-item" onclick="selectProofPhotoAdmin(3)">
                                        <img src="https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?auto=format&fit=crop&w=600&q=80" alt="Minh chứng 4">
                                        <div class="proof-photo-zoom-btn" onclick="openLightbox(3); event.stopPropagation();"><i class="bi bi-arrows-angle-expand"></i></div>
                                    </div>
                                    <div class="proof-photo-item" onclick="selectProofPhotoAdmin(4)">
                                        <img src="https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=600&q=80" alt="Minh chứng 5">
                                        <div class="proof-photo-zoom-btn" onclick="openLightbox(4); event.stopPropagation();"><i class="bi bi-arrows-angle-expand"></i></div>
                                    </div>
                                    <div class="proof-photo-item" onclick="selectProofPhotoAdmin(5)">
                                        <img src="https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&w=600&q=80" alt="Minh chứng 6">
                                        <div class="proof-photo-zoom-btn" onclick="openLightbox(5); event.stopPropagation();"><i class="bi bi-arrows-angle-expand"></i></div>
                                    </div>
                                </div>

                                <!-- Carousel Dải Thumbnail Filmstrip -->
                                <div class="proof-filmstrip-bar border-top pt-2" style="border-color: #F1F5F9 !important;">
                                    <div class="proof-thumb-strip">
                                        <div class="proof-thumb-cell active" onclick="selectProofPhotoAdmin(0)"><img src="https://images.unsplash.com/photo-1516450360452-9312f5e86fc7?auto=format&fit=crop&w=150&q=80" alt="T1"></div>
                                        <div class="proof-thumb-cell" onclick="selectProofPhotoAdmin(1)"><img src="https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=150&q=80" alt="T2"></div>
                                        <div class="proof-thumb-cell" onclick="selectProofPhotoAdmin(2)"><img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=150&q=80" alt="T3"></div>
                                        <div class="proof-thumb-cell" onclick="selectProofPhotoAdmin(3)"><img src="https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?auto=format&fit=crop&w=150&q=80" alt="T4"></div>
                                        <div class="proof-thumb-cell" onclick="selectProofPhotoAdmin(4)"><img src="https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=150&q=80" alt="T5"></div>
                                        <div class="proof-thumb-cell" onclick="selectProofPhotoAdmin(5)"><img src="https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&w=150&q=80" alt="T6"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- CỘT 2 TRONG MAIN: TIÊU CHÍ & QUYẾT ĐỊNH -->
                            <div class="d-flex flex-column gap-3">
                                
                                <!-- Card Tiêu chí -->
                                <div class="card rounded-3 shadow-xs p-3.5" style="border: 1px solid #E2E8F0 !important; background: #FFFFFF;">
                                    <h6 class="fw-bold mb-3 pb-2 border-bottom text-dark" style="font-size: 14.5px; border-color: #F1F5F9 !important;">Tiêu chí</h6>

                                    <div class="d-flex flex-column gap-2.5">
                                        <div class="d-flex align-items-center gap-2">
                                            <input class="form-check-input mt-0" type="checkbox" checked id="tcCheck1" style="width: 17px; height: 17px;">
                                            <label class="form-check-label text-dark fw-medium cursor-pointer" for="tcCheck1" style="font-size: 13px;">Có mặt đúng ca</label>
                                        </div>
                                        <div class="d-flex align-items-center gap-2 position-relative">
                                            <input class="form-check-input mt-0" type="checkbox" checked id="tcCheck2" style="width: 17px; height: 17px;">
                                            <label class="form-check-label text-dark fw-medium d-inline-flex align-items-center gap-1 cursor-pointer" for="tcCheck2" style="font-size: 13px;">
                                                <span>Hoàn thành nhiệm vụ</span>
                                                <i class="bi bi-info-circle text-muted" data-bs-toggle="tooltip" data-bs-placement="top" title="Đảm bảo các đầu việc được giao trong ca đã hoàn tất." style="font-size: 12px; cursor: pointer;"></i>
                                            </label>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <input class="form-check-input mt-0" type="checkbox" id="tcCheck3" style="width: 17px; height: 17px;">
                                            <label class="form-check-label text-dark fw-medium d-inline-flex align-items-center gap-1 cursor-pointer" for="tcCheck3" style="font-size: 13px;">
                                                <span>Phối hợp tốt</span>
                                                <i class="bi bi-info-circle text-muted" data-bs-toggle="tooltip" data-bs-placement="top" title="Chủ động hỗ trợ và hợp tác tích cực với BTC." style="font-size: 12px; cursor: pointer;"></i>
                                            </label>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <input class="form-check-input mt-0" type="checkbox" id="tcCheck4" style="width: 17px; height: 17px;">
                                            <label class="form-check-label text-dark fw-medium cursor-pointer" for="tcCheck4" style="font-size: 13px;">Minh chứng hợp lệ</label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Card Quyết định -->
                                <div class="card rounded-3 shadow-xs p-3.5" style="border: 1px solid #E2E8F0 !important; background: #FFFFFF;">
                                    <h6 class="fw-bold mb-3 pb-2 border-bottom text-dark" style="font-size: 14.5px; border-color: #F1F5F9 !important;">Quyết định</h6>

                                    <!-- 2 Nút Toggle: Duyệt / Bổ sung -->
                                    <div class="proof-decision-toggle-group mb-3">
                                        <button type="button" class="proof-decision-btn active btn-approve" id="btnAdminApprove" onclick="setAdminDecision('approve')">
                                            <i class="bi bi-check-circle-fill text-primary"></i> Duyệt
                                        </button>
                                        <button type="button" class="proof-decision-btn btn-revision" id="btnAdminRevision" onclick="setAdminDecision('revision')">
                                            <i class="bi bi-circle text-muted"></i> Bổ sung
                                        </button>
                                    </div>

                                    <!-- Textarea Ghi Chú -->
                                    <div class="mb-3">
                                        <textarea class="form-control" rows="3" id="adminProofNote" placeholder="Ghi chú (tùy chọn)..." style="font-size: 13px; resize: none; border-color: #E2E8F0;"></textarea>
                                    </div>

                                    <!-- 3 Nút Thao Tác: Hủy / Lưu nháp / Xác nhận -->
                                    <div class="d-flex align-items-center justify-content-between pt-2 border-top" style="border-color: #F1F5F9 !important;">
                                        <button type="button" class="btn btn-link text-muted p-0 text-decoration-none" onclick="navigateToPage('submissions')" style="font-size: 13px;">Hủy</button>
                                        <div class="d-flex align-items-center gap-2">
                                            <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 py-1.5 fw-medium" onclick="saveAdminDraft()" style="font-size: 12.5px;">Lưu nháp</button>
                                            <button type="button" class="btn btn-sm btn-studio-obsidian rounded-pill px-3.5 py-1.5 fw-semibold" onclick="submitAdminDecision()" style="height: 32px; font-size: 12.5px;">Xác nhận</button>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>

                    <!-- RIGHT DRAWER: CHI TIẾT (~30%) -->
                    <div class="card rounded-3 shadow-xs p-3.5" style="border: 1px solid #E2E8F0 !important; background: #FFFFFF; height: fit-content;">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 15px;">Chi tiết</h6>
                            <button type="button" class="btn btn-sm btn-link text-muted p-0" onclick="navigateToPage('submissions')"><i class="bi bi-x-lg"></i></button>
                        </div>

                        <!-- 3 Tabs: Thông tin / Lịch sử / Tệp -->
                        <div class="proof-inspector-tabs">
                            <button type="button" class="proof-inspector-tab-btn active" id="tabAdminInfo" onclick="switchInspectorTab('info', this)">Thông tin</button>
                            <button type="button" class="proof-inspector-tab-btn" id="tabAdminHistory" onclick="switchInspectorTab('history', this)">Lịch sử</button>
                            <button type="button" class="proof-inspector-tab-btn" id="tabAdminFiles" onclick="switchInspectorTab('files', this)">Tệp</button>
                        </div>

                        <div id="inspectorTabInfo">
                            <!-- Thông tin sự kiện -->
                            <div class="d-flex flex-column gap-3 mb-3 pb-3 border-bottom" style="border-color: #F1F5F9 !important;">
                                <div class="d-flex align-items-start gap-2.5">
                                    <i class="bi bi-calendar3 text-muted mt-0.5" style="font-size: 14px;"></i>
                                    <div>
                                        <div class="text-muted small" style="font-size: 11px;">Sự kiện</div>
                                        <div class="fw-semibold text-dark" style="font-size: 13px;" id="inspectorEventTitle">Ngày hội Sinh viên FPT Polytechnic 2024</div>
                                    </div>
                                </div>

                                <div class="d-flex align-items-start gap-2.5">
                                    <i class="bi bi-geo-alt text-muted mt-0.5" style="font-size: 14px;"></i>
                                    <div>
                                        <div class="text-muted small" style="font-size: 11px;">Địa điểm</div>
                                        <div class="fw-medium text-dark" style="font-size: 13px;" id="inspectorLocation">Sân trường FPT Polytechnic Hà Nội</div>
                                    </div>
                                </div>

                                <div class="d-flex align-items-start gap-2.5">
                                    <i class="bi bi-list-task text-muted mt-0.5" style="font-size: 14px;"></i>
                                    <div>
                                        <div class="text-muted small" style="font-size: 11px;">Mô tả công việc</div>
                                        <div class="text-dark" style="font-size: 12.5px; line-height: 1.5;" id="inspectorWorkDesc">Hỗ trợ setup, vận hành thiết bị, hậu trường.</div>
                                    </div>
                                </div>
                            </div>

                            <!-- File Section -->
                            <div class="mb-3 pb-3 border-bottom" style="border-color: #F1F5F9 !important;">
                                <div class="text-muted small fw-bold mb-2" style="font-size: 11.5px; text-transform: uppercase;">File</div>
                                <div class="d-flex align-items-center justify-content-between p-2 rounded-2" style="background: #F8FAFC; border: 1px solid #E2E8F0;">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="bi bi-file-earmark-image text-primary fs-5"></i>
                                        <span class="fw-medium text-dark" style="font-size: 12.5px;">6 ảnh • 12,4 MB</span>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-link text-muted p-0" onclick="downloadAllProofPhotos()"><i class="bi bi-download"></i></button>
                                </div>
                            </div>

                            <!-- Thông tin file Section -->
                            <div>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <span class="text-muted small fw-bold" style="font-size: 11.5px; text-transform: uppercase;">Thông tin file</span>
                                    <i class="bi bi-info-circle text-muted" style="font-size: 11.5px;"></i>
                                </div>
                                <div class="d-flex flex-column gap-1.5 text-muted small" style="font-size: 12px;">
                                    <div class="d-flex justify-content-between">
                                        <span>Người gửi</span>
                                        <span class="text-dark fw-medium" id="inspectorSender">Hoàng Minh Luân</span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span>Thời gian gửi</span>
                                        <span class="text-dark font-monospace" id="inspectorSendTime">14:23, 20/04/2024</span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span>Định dạng</span>
                                        <span class="text-dark fw-medium">JPG</span>
                                    </div>
                                    <div class="d-flex justify-content-between">
                                        <span>Dung lượng</span>
                                        <span class="text-dark fw-medium">12,4 MB</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tab Lịch Sử -->
                        <div id="inspectorTabHistory" style="display: none;">
                            <div class="d-flex flex-column gap-2 text-muted small" style="font-size: 12px;">
                                <div class="p-2 rounded bg-light border">
                                    <div class="fw-bold text-dark">14:23, 20/04/2024</div>
                                    <div>Sinh viên Hoàng Minh Luân đã nộp 6 ảnh minh chứng.</div>
                                </div>
                                <div class="p-2 rounded bg-light border">
                                    <div class="fw-bold text-dark">13:00, 20/04/2024</div>
                                    <div>Check-in bắt đầu ca trực kỹ thuật.</div>
                                </div>
                            </div>
                        </div>

                        <!-- Tab Tệp -->
                        <div id="inspectorTabFiles" style="display: none;">
                            <div class="d-flex flex-column gap-2">
                                <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light border" style="font-size: 12px;">
                                    <span class="text-truncate">photo_stage_setup_01.jpg</span>
                                    <span class="text-muted">2.1 MB</span>
                                </div>
                                <div class="d-flex align-items-center justify-content-between p-2 rounded bg-light border" style="font-size: 12px;">
                                    <span class="text-truncate">photo_stage_setup_02.jpg</span>
                                    <span class="text-muted">1.8 MB</span>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </section>

            <!-- =========================================================
                 PANEL 7: HỒ SƠ HỢP ĐỒNG (MASTER-DETAIL)
                 Theo thiết kế chuẩn pixel-perfect Mockup media_1794988361234_02c85246.jpg
                 ========================================================= -->
