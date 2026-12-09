            <section id="panelMyProofSubmission" style="display:none !important; flex-direction: column;" class="spa-panel fade-in-up">
                
                <!-- Sub-header & Breadcrumb Navigation -->
                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom flex-wrap gap-2" style="border-color: #E2E8F0 !important;">
                    <div class="d-flex align-items-center gap-3">
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px; border-color: #CBD5E1; color: #475569;" onclick="navigateToPage('my-shifts')" title="Quay lại công việc của tôi">
                            <i class="bi bi-arrow-left" style="font-size: 15px;"></i>
                        </button>
                        <div class="d-flex align-items-center gap-2.5">
                            <h4 class="fw-bold mb-0 text-dark" style="font-size: 18px; letter-spacing: -0.3px;" id="proofScreenTitle">Chi tiết nghiệm thu</h4>
                            <span class="badge rounded-pill" style="background: #F4F4F5; color: #52525B; font-size: 12px; font-weight: 600; padding: 4px 10px;">
                                <i class="bi bi-gear-fill me-1"></i>Hậu cần
                            </span>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <!-- Mode Switcher: Sinh viên (Mockup 5) vs Thẩm định viên (Mockup 1) -->
                        <div class="pm-underline-filter-bar" id="proofViewModeToggle" style="font-size: 12px;">
                            <button type="button" class="cal-view-btn active" id="btnProofModeStudent" onclick="setProofDetailMode('student', this)" title="Giao diện sinh viên nộp minh chứng & theo dõi tiến trình (Mockup 5)">
                                <i class="bi bi-person me-1"></i>Sinh viên (Mockup 5)
                            </button>
                            <button type="button" class="cal-view-btn" id="btnProofModeReviewer" onclick="setProofDetailMode('reviewer', this)" title="Giao diện Ban tổ chức / Giảng viên duyệt thẩm định (Mockup 1)">
                                <i class="bi bi-shield-check me-1"></i>Thẩm định viên (Mockup 1)
                            </button>
                        </div>
                        <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 py-1.5 fw-medium text-muted d-inline-flex align-items-center gap-1.5" onclick="openSubmitProofModalForUser()" title="Nộp thêm ảnh hoặc dán link Drive" style="font-size: 12px;">
                            <i class="bi bi-cloud-arrow-up text-primary"></i> Nộp thêm ảnh / Drive
                        </button>
                    </div>
                </div>

                <!-- HÀNG 1: THẺ THÔNG TIN CTV & STEPPER 5 BƯỚC TIẾN TRÌNH NGHIỆM THU -->
                <div class="proof-top-info-grid mb-3" id="proofStudentTopStepper">
                    
                    <!-- Card Trái: Thông tin CTV & Sự kiện -->
                    <div class="card rounded-3 shadow-xs p-3.5" style="border: 1px solid #E2E8F0 !important; background: #FFFFFF;">
                        <div class="d-flex align-items-center gap-3 mb-2.5">
                            <div class="rounded-circle fw-bold d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; background: #F4F4F5; color: #1D1D1F; border: 1px solid rgba(17,17,17,0.08); font-size: 18px; flex-shrink: 0;">
                                H
                            </div>
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <h6 class="fw-bold mb-0 text-dark" style="font-size: 15px;">Hoàng Minh Luân</h6>
                                    <span class="badge rounded-pill" style="background: var(--color-primary-soft); color: var(--color-primary); font-size: 11px; padding: 3px 8px;"><i class="bi bi-person-badge me-1"></i>CTV</span>
                                </div>
                                <div class="text-muted small mt-0.5" style="font-size: 12px;">PI03015 • hoangminhluan@fpt.edu.vn</div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top" style="border-color: #F1F5F9 !important;">
                            <div class="d-flex flex-wrap align-items-center gap-3 text-muted small" style="font-size: 12px;">
                                <span class="text-dark fw-medium"><i class="bi bi-calendar-event text-primary me-1"></i>Chung kết Cuộc thi Khởi nghiệp trẻ</span>
                                <span><i class="bi bi-layers me-1 text-muted"></i>Ca 2: Kỹ thuật</span>
                                <span><i class="bi bi-clock me-1 text-muted"></i>18/11/2026 • 13:00 – 17:00</span>
                            </div>
                            <span class="badge rounded-pill" style="background: #FEF3C7; color: #D97706; font-size: 11.5px; padding: 4px 10px; font-weight: 600;">
                                <i class="bi bi-clock-history me-1"></i>Chờ duyệt
                            </span>
                        </div>
                    </div>

                    <!-- Card Phải: Stepper 5 Bước Tiến Trình Nghiệm Thu & Chi Trả -->
                    <div class="proof-stepper-card shadow-xs">
                        <div class="proof-stepper-track">
                            <!-- Step 1: Chưa nộp -->
                            <div class="proof-step-item">
                                <div class="proof-step-circle completed">
                                    <i class="bi bi-check-lg"></i>
                                </div>
                                <span class="proof-step-label">Chưa nộp</span>
                            </div>
                            <div class="proof-step-line completed"></div>

                            <!-- Step 2: Chờ duyệt (Active) -->
                            <div class="proof-step-item active">
                                <div class="proof-step-circle active"></div>
                                <span class="proof-step-label">Chờ duyệt</span>
                            </div>
                            <div class="proof-step-line"></div>

                            <!-- Step 3: Cần bổ sung -->
                            <div class="proof-step-item">
                                <div class="proof-step-circle">
                                    <i class="bi bi-exclamation" style="font-size: 16px;"></i>
                                </div>
                                <span class="proof-step-label">Cần bổ sung</span>
                            </div>
                            <div class="proof-step-line"></div>

                            <!-- Step 4: Đã nghiệm thu -->
                            <div class="proof-step-item">
                                <div class="proof-step-circle">
                                    <i class="bi bi-check-lg"></i>
                                </div>
                                <span class="proof-step-label">Đã nghiệm thu</span>
                            </div>
                            <div class="proof-step-line"></div>

                            <!-- Step 5: Đã chi trả -->
                            <div class="proof-step-item">
                                <div class="proof-step-circle">
                                    <i class="bi bi-wallet2" style="font-size: 13px;"></i>
                                </div>
                                <span class="proof-step-label">Đã chi trả</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- HÀNG 2: THẺ CALL TO ACTION "NỘP MINH CHỨNG" NỔI BẬT -->
                <div class="proof-cta-box mb-3 shadow-xs" id="proofStudentCtaBanner">
                    <div class="d-flex align-items-center gap-3">
                        <div class="proof-cta-icon">
                            <i class="bi bi-cloud-arrow-up"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 15px;">Nộp minh chứng</h6>
                            <div class="text-muted small" style="font-size: 12.5px;">Bấm để tải ảnh minh chứng hoặc dán link Drive</div>
                        </div>
                    </div>
                    <button type="button" class="proof-cta-btn" onclick="openSubmitProofModalForUser()">
                        <i class="bi bi-cloud-arrow-up-fill"></i> Nộp minh chứng
                    </button>
                </div>

                <!-- HÀNG 3: BỐ CỤC 2 CỘT CHUẨN MOCKUP IMAGE (62% - 38%) -->
                <div class="proof-detail-grid">
                    
                    <!-- CỘT TRÁI (~62%): LƯỚI 8 ẢNH MINH CHỨNG & MÔ TẢ CÔNG VIỆC -->
                    <div class="d-flex flex-column gap-3">
                        
                        <!-- Khối Minh Chứng 8 Ảnh Sắc Nét -->
                        <div class="card rounded-3 shadow-xs p-3.5" style="border: 1px solid #E2E8F0 !important; background: #FFFFFF;">
                            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #F1F5F9 !important;">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-images text-primary" style="font-size: 16px;"></i>
                                    <h6 class="fw-bold mb-0 text-dark" style="font-size: 14.5px;">Minh chứng (8)</h6>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-sm btn-light border px-2.5 py-1 text-muted" title="Đổi chế độ xem">
                                        <i class="bi bi-grid-fill"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-light border px-2.5 py-1 text-muted" title="Tải xuống tất cả ảnh" onclick="downloadAllProofPhotos()">
                                        <i class="bi bi-download"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Lưới 8 Ảnh Minh Chứng (4 Cột x 2 Hàng) -->
                            <div class="proof-photo-matrix mb-3">
                                <div class="proof-photo-item is-selected" onclick="selectProofPhoto(0)">
                                    <img src="https://images.unsplash.com/photo-1516450360452-9312f5e86fc7?auto=format&fit=crop&w=600&q=80" alt="Minh chứng 1">
                                    <div class="proof-photo-zoom-btn" onclick="openLightbox(0); event.stopPropagation();"><i class="bi bi-arrows-angle-expand"></i></div>
                                </div>
                                <div class="proof-photo-item" onclick="selectProofPhoto(1)">
                                    <img src="https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=600&q=80" alt="Minh chứng 2">
                                    <div class="proof-photo-zoom-btn" onclick="openLightbox(1); event.stopPropagation();"><i class="bi bi-arrows-angle-expand"></i></div>
                                </div>
                                <div class="proof-photo-item" onclick="selectProofPhoto(2)">
                                    <img src="https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?auto=format&fit=crop&w=600&q=80" alt="Minh chứng 3">
                                    <div class="proof-photo-zoom-btn" onclick="openLightbox(2); event.stopPropagation();"><i class="bi bi-arrows-angle-expand"></i></div>
                                </div>
                                <div class="proof-photo-item" onclick="selectProofPhoto(3)">
                                    <img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=600&q=80" alt="Minh chứng 4">
                                    <div class="proof-photo-zoom-btn" onclick="openLightbox(3); event.stopPropagation();"><i class="bi bi-arrows-angle-expand"></i></div>
                                </div>
                                <div class="proof-photo-item" onclick="selectProofPhoto(4)">
                                    <img src="https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&w=600&q=80" alt="Minh chứng 5">
                                    <div class="proof-photo-zoom-btn" onclick="openLightbox(4); event.stopPropagation();"><i class="bi bi-arrows-angle-expand"></i></div>
                                </div>
                                <div class="proof-photo-item" onclick="selectProofPhoto(5)">
                                    <img src="https://images.unsplash.com/photo-1464375117522-1311d6a5b81f?auto=format&fit=crop&w=600&q=80" alt="Minh chứng 6">
                                    <div class="proof-photo-zoom-btn" onclick="openLightbox(5); event.stopPropagation();"><i class="bi bi-arrows-angle-expand"></i></div>
                                </div>
                                <div class="proof-photo-item" onclick="selectProofPhoto(6)">
                                    <img src="https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=600&q=80" alt="Minh chứng 7">
                                    <div class="proof-photo-zoom-btn" onclick="openLightbox(6); event.stopPropagation();"><i class="bi bi-arrows-angle-expand"></i></div>
                                </div>
                                <div class="proof-photo-item" onclick="selectProofPhoto(7)">
                                    <img src="https://images.unsplash.com/photo-1429962714451-bb934ecdc4ec?auto=format&fit=crop&w=600&q=80" alt="Minh chứng 8">
                                    <div class="proof-photo-zoom-btn" onclick="openLightbox(7); event.stopPropagation();"><i class="bi bi-arrows-angle-expand"></i></div>
                                </div>
                            </div>

                            <!-- Carousel Dải Thumbnail Filmstrip -->
                            <div class="proof-filmstrip-bar border-top pt-2" style="border-color: #F1F5F9 !important;">
                                <div class="d-flex align-items-center gap-1.5 text-muted small" style="font-size: 11.5px; font-weight: 500;">
                                    <button type="button" class="btn btn-sm btn-link p-0 text-muted" onclick="navigateProofPhoto(-1)"><i class="bi bi-chevron-left"></i></button>
                                    <span id="proofCarouselIndex">1/8</span>
                                    <button type="button" class="btn btn-sm btn-link p-0 text-muted" onclick="navigateProofPhoto(1)"><i class="bi bi-chevron-right"></i></button>
                                </div>
                                <div class="proof-thumb-strip">
                                    <div class="proof-thumb-cell active" onclick="selectProofPhoto(0)"><img src="https://images.unsplash.com/photo-1516450360452-9312f5e86fc7?auto=format&fit=crop&w=150&q=80" alt="Thumb 1"></div>
                                    <div class="proof-thumb-cell" onclick="selectProofPhoto(1)"><img src="https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=150&q=80" alt="Thumb 2"></div>
                                    <div class="proof-thumb-cell" onclick="selectProofPhoto(2)"><img src="https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?auto=format&fit=crop&w=150&q=80" alt="Thumb 3"></div>
                                    <div class="proof-thumb-cell" onclick="selectProofPhoto(3)"><img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=150&q=80" alt="Thumb 4"></div>
                                    <div class="proof-thumb-cell" onclick="selectProofPhoto(4)"><img src="https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&w=150&q=80" alt="Thumb 5"></div>
                                    <div class="proof-thumb-cell" onclick="selectProofPhoto(5)"><img src="https://images.unsplash.com/photo-1464375117522-1311d6a5b81f?auto=format&fit=crop&w=150&q=80" alt="Thumb 6"></div>
                                    <div class="proof-thumb-cell" onclick="selectProofPhoto(6)"><img src="https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=150&q=80" alt="Thumb 7"></div>
                                    <div class="proof-thumb-cell" onclick="selectProofPhoto(7)"><img src="https://images.unsplash.com/photo-1429962714451-bb934ecdc4ec?auto=format&fit=crop&w=150&q=80" alt="Thumb 8"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Tóm Tắt Nhiệm Vụ (Icon Chips) -->
                        <div class="pm-box p-3" id="proofStudentWorkDescCard">
                            <div class="d-flex align-items-center gap-2 mb-2 text-dark fw-bold" style="font-size: 13px;">
                                <span class="pm-icon-tile" style="width: 26px; height: 26px; font-size: 12.5px;"><i class="bi bi-list-check"></i></span>
                                <span>Nhiệm vụ ca trực</span>
                            </div>
                            <div class="d-flex flex-wrap gap-1.5">
                                <span class="pm-chip"><i class="bi bi-speaker"></i>Âm thanh &amp; Trình chiếu</span>
                                <span class="pm-chip"><i class="bi bi-clock"></i>Check-in 12:30</span>
                                <span class="pm-chip"><i class="bi bi-sliders"></i>Trực kỹ thuật suốt sự kiện</span>
                            </div>
                        </div>
                    </div>

                    <!-- CỘT PHẢI (~38%): TIÊU CHÍ NGHIỆM THU & TRẠNG THÁI XỬ LÝ / QUYẾT ĐỊNH -->
                    <div class="d-flex flex-column gap-3">
                        
                        <!-- Card Tiêu Chí Nghiệm Thu (Chuẩn cả Mockup Image 1 & Mockup Image 5) -->
                        <div class="proof-criteria-card shadow-xs">
                            <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #F1F5F9 !important;">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-clipboard-check text-primary" style="font-size: 16px;"></i>
                                    <h6 class="fw-bold mb-0 text-dark" style="font-size: 14.5px;">Tiêu chí nghiệm thu</h6>
                                </div>
                                <i class="bi bi-info-circle text-muted cursor-pointer" onclick="toggleProofCriterionTooltip()" title="Tiêu chí đánh giá chất lượng ca trực"></i>
                            </div>

                            <div class="d-flex flex-column gap-2">
                                <div class="d-flex align-items-center justify-content-between py-1.5 border-bottom" style="border-color: #F8FAFC !important;">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="proof-check-badge"><i class="bi bi-check-lg"></i></div>
                                        <span class="text-dark fw-medium" style="font-size: 13px;">Có mặt & tham gia đúng ca trực</span>
                                    </div>
                                    <i class="bi bi-info-circle text-muted" style="font-size: 13px;" title="Check-in và tham gia xuyên suốt ca trực"></i>
                                </div>
                                <div class="d-flex align-items-center justify-content-between py-1.5 border-bottom" style="border-color: #F8FAFC !important;">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="proof-check-badge"><i class="bi bi-check-lg"></i></div>
                                        <span class="text-dark fw-medium" style="font-size: 13px;">Thực hiện đúng nhiệm vụ được phân công</span>
                                    </div>
                                    <i class="bi bi-info-circle text-muted" style="font-size: 13px;" title="Hoàn thành đầy đủ các đầu việc được giao"></i>
                                </div>
                                <div class="d-flex align-items-center justify-content-between py-1.5 border-bottom" style="border-color: #F8FAFC !important;">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="proof-check-badge"><i class="bi bi-check-lg"></i></div>
                                        <span class="text-dark fw-medium" style="font-size: 13px;">Ảnh rõ ràng, đúng bối cảnh sự kiện</span>
                                    </div>
                                    <i class="bi bi-info-circle text-muted" style="font-size: 13px;" title="Ảnh minh chứng sắc nét, thấy rõ vị trí làm việc"></i>
                                </div>
                                <div class="d-flex align-items-center justify-content-between py-1.5 position-relative">
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="proof-uncheck-box cursor-pointer" onclick="toggleCriterion(this)"></div>
                                        <span class="text-dark fw-medium cursor-pointer" style="font-size: 13px;" onclick="toggleCriterion(this.previousElementSibling)">Phối hợp tốt với BTC</span>
                                    </div>
                                    <div class="position-relative">
                                        <i class="bi bi-info-circle text-muted cursor-pointer" id="btnCriterionTooltip" onclick="toggleProofCriterionTooltip()" style="font-size: 13px;" title="Bấm để xem giải thích tiêu chí"></i>
                                        <!-- Tooltip Popover Chuẩn Mockup Image 1 -->
                                        <div class="proof-popover-bubble shadow-sm" id="proofCriterionPopover" style="display: none;">
                                            <div class="fw-bold text-dark mb-0.5" style="font-size: 12px;">Phối hợp tốt với BTC</div>
                                            <div class="text-muted" style="font-size: 11px; line-height: 1.4;">Chủ động hỗ trợ, tuân thủ phân công và đảm bảo tiến độ.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Trạng Thái Xử Lý (Dành Cho Sinh Viên - Chuẩn Mockup Image 5) -->
                        <div class="proof-status-card shadow-xs" id="proofStudentStatusCard">
                            <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom" style="border-color: #F1F5F9 !important;">
                                <i class="bi bi-layers text-primary" style="font-size: 16px;"></i>
                                <h6 class="fw-bold mb-0 text-dark" style="font-size: 14.5px;">Trạng thái xử lý</h6>
                            </div>

                            <div class="proof-status-box">
                                <div class="proof-status-icon">
                                    <i class="bi bi-clock-history"></i>
                                </div>
                                <div>
                                    <div class="fw-bold" style="font-size: 14.5px; color: #92400E;">Chờ duyệt</div>
                                    <div class="small mt-0.5" style="font-size: 12.5px; color: #B45309;">Đang chờ GV/Organizer kiểm tra minh chứng.</div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Quyết Định Nghiệm Thu (Dành Cho Thẩm Định Viên - Chuẩn Mockup Image 1) -->
                        <div class="card rounded-3 shadow-xs p-3.5" id="proofDecisionCard" style="border: 1px solid #E2E8F0 !important; background: #FFFFFF; display: none;">
                            <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom" style="border-color: #F1F5F9 !important;">
                                <i class="bi bi-patch-check text-primary" style="font-size: 16px;"></i>
                                <h6 class="fw-bold mb-0 text-dark" style="font-size: 14.5px;">Quyết định nghiệm thu</h6>
                            </div>

                            <!-- 2 Lựa Chọn: Duyệt vs Yêu cầu bổ sung -->
                            <div class="d-flex gap-2.5 mb-3">
                                <button type="button" class="proof-decision-btn active-approve" id="btnStudentDecisionApprove" onclick="setStudentProofDecision('approve')">
                                    <i class="bi bi-check-circle-fill"></i> Duyệt
                                </button>
                                <button type="button" class="proof-decision-btn" id="btnStudentDecisionRequest" onclick="setStudentProofDecision('request')">
                                    <i class="bi bi-circle"></i> Yêu cầu bổ sung
                                </button>
                            </div>

                            <!-- Ô Ghi Chú Tùy Chọn Kèm Biểu Tượng Bút & Đếm Ký Tự 0 / 300 -->
                            <div class="position-relative mb-3">
                                <i class="bi bi-pencil position-absolute text-muted" style="top: 10px; left: 12px; font-size: 13px;"></i>
                                <textarea class="form-control rounded-3 ps-5 pe-3 py-2 text-dark" id="studentProofDecisionNotes" rows="3" placeholder="Ghi chú (tùy chọn)" maxlength="300" oninput="updateStudentNotesCounter(this)" style="font-size: 12.5px; border-color: #E2E8F0; resize: none;"></textarea>
                                <div class="text-end text-muted small mt-1 pe-1 font-monospace" style="font-size: 11px;" id="studentProofNotesCount">0 / 300</div>
                            </div>

                            <!-- Hai Nút Thao Tác Chân Trang: Hủy & Xác Nhận -->
                            <div class="d-flex align-items-center justify-content-end gap-2 pt-2 border-top" style="border-color: #F1F5F9 !important;">
                                <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 py-1.5 fw-medium text-dark" onclick="navigateToPage('my-shifts')" style="font-size: 12.5px;">
                                    Hủy
                                </button>
                                <button type="button" class="btn btn-sm btn-studio-obsidian rounded-pill px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5" onclick="submitStudentProofDecision()" style="height: 34px; font-size: 12.5px;">
                                    <i class="bi bi-check-lg"></i> Xác nhận
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
            </section>

            <!-- =========================================================
                 PANEL 17: BÁO CÁO TỔNG HỢP (REPORTS - EVENT & OPERATIONS)
                 ========================================================= -->
