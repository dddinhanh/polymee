<div class="modal fade" id="createShiftModal" tabindex="-1" aria-labelledby="createShiftModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius:22px; overflow:hidden;">
            <div class="modal-header bg-white border-bottom d-flex align-items-center justify-content-between gap-3" style="border-color: #F1F5F9 !important; padding: 16px 22px !important;">
                <div class="d-flex align-items-center gap-3" style="min-width: 0;">
                    <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px; border-radius: 12px; background: #FFF1EB; color: #EA580C;">
                        <i class="bi bi-calendar-plus fs-5"></i>
                    </div>
                    <div style="min-width: 0;">
                        <h5 class="modal-title fw-bold mb-0 text-dark" id="createShiftModalTitle" style="font-size: 16.5px; letter-spacing: -0.01em;">Đặt Lịch Ca Trực Sự Kiện Mới</h5>
                        <div class="text-muted text-truncate" style="font-size: 12.5px;">Tạo ca trực trực tiếp lên bảng lịch và thiết lập mức thù lao.</div>
                    </div>
                </div>
                <button type="button" class="polymee-modal-close" data-bs-dismiss="modal" aria-label="Đóng">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <form id="createShiftForm" onsubmit="handleCreateShiftSubmit(event)">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-8">
                            <label class="form-label fw-bold text-dark small">Thuộc Sự Kiện <span class="text-danger">*</span></label>
                            <select name="event_id" class="form-select" required>
                                <?php foreach ($events as $ev): ?>
                                <option value="<?= $ev['id'] ?>"><?= htmlspecialchars($ev['title']) ?> (Bắt đầu: <?= substr($ev['start_time'], 0, 10) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label fw-bold text-dark small">Chỉ Tiêu Tuyển CTV <span class="text-danger">*</span></label>
                            <input type="number" name="target_qty" class="form-control" value="5" min="1" max="50" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold text-dark small">Tên Ca Trực & Nhiệm Vụ <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="Ví dụ: Ca 1: Lễ Tân Đón Khách & Check-in Doanh Nghiệp" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold text-dark small">Thời Gian Bắt Đầu <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="start_time" class="form-control num-tabular" value="2026-11-15T07:30" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold text-dark small">Thời Gian Kết Thúc <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="end_time" class="form-control num-tabular" value="2026-11-15T11:30" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold text-dark small">Định Mức Thù Lao Quyết Toán (VNĐ/ca)</label>
                            <div class="input-group">
                                <input type="number" name="remuneration_amount" class="form-control num-tabular" value="200000" step="10000" required>
                                <span class="input-group-text">VNĐ</span>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label fw-bold text-dark small">Điểm Tích Cực (Uy Tín CTV)</label>
                            <div class="input-group">
                                <input type="number" name="points" class="form-control num-tabular" value="10" min="1" max="50" required>
                                <span class="input-group-text">Điểm</span>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold text-dark small">Yêu Cầu Kỹ Năng / Trang Phục</label>
                            <input type="text" name="skill_required" class="form-control" value="Trang phục áo cam FPoly, tác phong chuyên nghiệp, năng động">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3 border-0 d-flex justify-content-between">
                    <button type="button" class="btn-fpt-secondary" data-bs-dismiss="modal">Hủy Bỏ</button>
                    <button type="submit" class="btn-fpt-primary">
                        <i class="bi bi-check-lg me-1"></i> Lưu & Đặt Lên Bảng Lịch
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =========================================================
     MODAL TẠO GHI CHÚ / LỊCH HẸN TOÀN TRƯỜNG (APPLE STYLE)
     ========================================================= -->
<div class="modal fade" id="addNoteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius:24px; overflow:hidden;">
            <div class="modal-header border-bottom" style="background:#FAFAFC; padding:18px 24px; color:#1D1D1F;">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-solid fa-note-sticky text-warning fs-5"></i>
                    <div>
                        <h6 class="modal-title fw-bold mb-0" style="color:#1D1D1F;">Thêm Ghi Chú / Lịch Hẹn Toàn Trường</h6>
                        <small class="text-muted">Lưu ý, hạn chót hoặc dặn dò cho CTV và Ban tổ chức</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="addNoteForm" onsubmit="handleAddNoteSubmit(event)">
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">Tiêu Đề Ghi Chú / Lịch Hẹn <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" placeholder="Ví dụ: Họp điều phối trang phục hoặc Nhắc nhở mang thẻ CTV" required>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-bold text-dark small">Ngày Áp Dụng <span class="text-danger">*</span></label>
                            <input type="date" name="date" class="form-control num-tabular" value="2026-11-15" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold text-dark small">Loại Nhắc Nhở</label>
                            <select name="type" class="form-select">
                                <option value="EVENT_REMINDER">Lưu Ý Sự Kiện</option>
                                <option value="DEADLINE">Hạn Chót / Deadline</option>
                                <option value="FACILITY_NOTE">Cơ Sở Vật Chất</option>
                                <option value="MEETING">Lịch Họp / Điều Phối</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small d-block mb-2">Màu Sắc Đánh Dấu Trên Lịch</label>
                        <div class="d-flex align-items-center gap-2 flex-wrap" id="noteColorPickerGroup">
                            <div>
                                <input type="radio" class="btn-check color-choice-input" name="color" id="noteColor_orange" value="#EA580C" checked>
                                <label class="btn btn-sm rounded-pill px-3 py-1.5 border d-inline-flex align-items-center gap-2 color-choice-label shadow-xs" for="noteColor_orange" style="--choice-color: #EA580C;">
                                    <span class="rounded-circle" style="width: 14px; height: 14px; background: #EA580C; box-shadow: 0 1px 3px rgba(0,0,0,0.2);"></span>
                                    <span class="small fw-semibold text-dark" style="font-size: 12px;">Cam FPT</span>
                                </label>
                            </div>
                            <div>
                                <input type="radio" class="btn-check color-choice-input" name="color" id="noteColor_blue" value="#0284C7">
                                <label class="btn btn-sm rounded-pill px-3 py-1.5 border d-inline-flex align-items-center gap-2 color-choice-label shadow-xs" for="noteColor_blue" style="--choice-color: #0284C7;">
                                    <span class="rounded-circle" style="width: 14px; height: 14px; background: #0284C7; box-shadow: 0 1px 3px rgba(0,0,0,0.2);"></span>
                                    <span class="small fw-semibold text-dark" style="font-size: 12px;">Xanh Dương</span>
                                </label>
                            </div>
                            <div>
                                <input type="radio" class="btn-check color-choice-input" name="color" id="noteColor_purple" value="#7C3AED">
                                <label class="btn btn-sm rounded-pill px-3 py-1.5 border d-inline-flex align-items-center gap-2 color-choice-label shadow-xs" for="noteColor_purple" style="--choice-color: #7C3AED;">
                                    <span class="rounded-circle" style="width: 14px; height: 14px; background: #7C3AED; box-shadow: 0 1px 3px rgba(0,0,0,0.2);"></span>
                                    <span class="small fw-semibold text-dark" style="font-size: 12px;">Tím</span>
                                </label>
                            </div>
                            <div>
                                <input type="radio" class="btn-check color-choice-input" name="color" id="noteColor_green" value="#059669">
                                <label class="btn btn-sm rounded-pill px-3 py-1.5 border d-inline-flex align-items-center gap-2 color-choice-label shadow-xs" for="noteColor_green" style="--choice-color: #059669;">
                                    <span class="rounded-circle" style="width: 14px; height: 14px; background: #059669; box-shadow: 0 1px 3px rgba(0,0,0,0.2);"></span>
                                    <span class="small fw-semibold text-dark" style="font-size: 12px;">Xanh Lá</span>
                                </label>
                            </div>
                            <div>
                                <input type="radio" class="btn-check color-choice-input" name="color" id="noteColor_red" value="#DC2626">
                                <label class="btn btn-sm rounded-pill px-3 py-1.5 border d-inline-flex align-items-center gap-2 color-choice-label shadow-xs" for="noteColor_red" style="--choice-color: #DC2626;">
                                    <span class="rounded-circle" style="width: 14px; height: 14px; background: #DC2626; box-shadow: 0 1px 3px rgba(0,0,0,0.2);"></span>
                                    <span class="small fw-semibold text-dark" style="font-size: 12px;">Đỏ</span>
                                </label>
                            </div>
                            <div>
                                <input type="radio" class="btn-check color-choice-input" name="color" id="noteColor_amber" value="#D97706">
                                <label class="btn btn-sm rounded-pill px-3 py-1.5 border d-inline-flex align-items-center gap-2 color-choice-label shadow-xs" for="noteColor_amber" style="--choice-color: #D97706;">
                                    <span class="rounded-circle" style="width: 14px; height: 14px; background: #D97706; box-shadow: 0 1px 3px rgba(0,0,0,0.2);"></span>
                                    <span class="small fw-semibold text-dark" style="font-size: 12px;">Hổ Phách</span>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">Nội Dung Chi Tiết</label>
                        <textarea name="content" class="form-control" rows="3" placeholder="Chi tiết dặn dò, địa điểm tập trung hoặc yêu cầu thiết bị..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3 border-0 d-flex justify-content-between">
                    <button type="button" class="btn-fpt-secondary" data-bs-dismiss="modal">Hủy Bỏ</button>
                    <button type="submit" class="btn-fpt-primary">
                        <i class="bi bi-check-lg me-1"></i> Lưu Lên Lịch
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =========================================================
     MODAL XEM TRƯỚC ẢNH VNEID / CCCD (CHO KẾ TOÁN ĐỐI SOÁT)
     ========================================================= -->
<div class="modal fade" id="previewVneidModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius:20px; overflow:hidden;">
            <div class="modal-header border-bottom" style="background:#FAFAFC; padding:16px 20px; color:#1D1D1F;">
                <div>
                    <h6 class="modal-title fw-bold mb-0" id="vneidModalTitle" style="color:#1D1D1F;">Đối Soát Ảnh Chụp Màn Hình VNeID</h6>
                    <small class="text-muted" id="vneidModalSub">Số CCCD: 079203014589</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 text-center bg-light">
                <img id="vneidModalImage" src="" alt="VNeID Screenshot" class="img-fluid rounded-3 shadow-xs" style="max-height: 380px;">
                <div class="alert alert-success mt-3 py-2 small mb-0">
                    <i class="bi bi-patch-check-fill me-1"></i> Thông tin số CCCD đã khớp với ảnh chụp màn hình ứng dụng VNeID định danh điện tử Mức 2.
                </div>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================
     MODAL DUYỆT MINH CHỨNG – HẬU CẦN (PIXEL-PERFECT THEO MOCKUP IMAGE 9)
     ========================================================= -->
<div class="modal fade" id="modalVerifyFacilityProof" tabindex="-1" aria-hidden="true" style="z-index: 1090;">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl" style="max-width: 1180px;">
        <div class="modal-content">
            
            <!-- Modal Header -->
            <div class="modal-header px-4 py-3 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2.5 min-w-0">
                    <h5 class="fw-bold mb-0 text-dark text-truncate" id="vfModalTitle" style="font-size: 16px; letter-spacing: -0.01em;">Kiểm tra & Duyệt minh chứng</h5>
                    <span class="badge rounded-pill fw-medium" id="vfJobCategoryBadge" style="background: #F4F4F5; color: #52525B; font-size: 11.5px; padding: 4px 10px;">Hậu cần</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>

            <!-- Modal Body -->
            <div class="modal-body p-0">
                <div class="row g-0">
                    
                    <!-- CỘT 1: DANH SÁCH CTV NGHIỆM THU -->
                    <div class="col-12 col-lg-3 border-end p-3 d-flex flex-column" id="vfCtvSidebarCol" style="border-color: var(--fpt-slate-border) !important;">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="fw-semibold text-dark" style="font-size: 13px;">Danh sách CTV</span>
                        </div>
                        <div class="input-group input-group-sm mb-2.5">
                            <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search" style="font-size: 11px;"></i></span>
                            <input type="text" class="form-control border-start-0 ps-1" placeholder="Tìm CTV..." id="vfCtvSearchInput" oninput="filterVfCtvList(this.value)" style="font-size: 12px;">
                        </div>
                        <div class="d-flex flex-column gap-1 overflow-y-auto" style="max-height: 400px;" id="vfCtvListContainer">
                            <!-- Nạp động qua JS -->
                        </div>
                    </div>

                    <!-- CỘT 2: THÔNG TIN, GALLERY GỌN & MÔ TẢ -->
                    <div class="col-12 col-lg-5 p-3.5 border-end d-flex flex-column gap-3" style="border-color: var(--fpt-slate-border) !important;">
                        <!-- Thông tin CTV & Sự kiện (Flat hairline, không lồng card) -->
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2.5 border-bottom" style="border-color: var(--fpt-slate-border) !important;">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold flex-shrink-0" id="vfCtvAvatar" style="width: 36px; height: 36px; background: #F4F4F5; color: #111111; font-size: 14px;">
                                    H
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-1.5">
                                        <span class="fw-semibold text-dark" id="vfCtvName" style="font-size: 13.5px;">Hoàng Minh Luận</span>
                                        <span class="badge rounded-pill" style="background: #F4F4F5; color: #52525B; font-size: 10.5px; font-weight: 500;">CTV</span>
                                    </div>
                                    <div class="text-muted" id="vfCtvMeta" style="font-size: 11.5px;">
                                        PI03015 • hoangminhluan@fpt.edu.vn
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex flex-column gap-0.5 text-end" style="font-size: 11.5px;">
                                <div class="text-dark fw-semibold text-truncate" id="vfEventTitle" style="max-width: 190px;">Chung kết Khởi nghiệp</div>
                                <div class="text-muted text-truncate" id="vfShiftName" style="max-width: 190px;">Ca 2: Kỹ thuật</div>
                                <div class="text-muted num-tabular" id="vfShiftTime">18/11/2026, 13:00–17:00</div>
                            </div>
                        </div>

                        <!-- Gallery Ảnh minh chứng (Gọn: 4 ảnh mặc định + nút xem thêm) -->
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-semibold text-dark" style="font-size: 13px;">Ảnh minh chứng (<span id="vfPhotoCount">8</span>)</span>
                                <div class="d-flex align-items-center gap-1.5">
                                    <button type="button" class="btn btn-sm btn-light border px-2 py-1" id="vfToggleGalleryBtn" onclick="toggleVfGalleryExpand()" style="font-size: 11.5px; border-radius: 7px;">
                                        Xem tất cả (8)
                                    </button>
                                    <button type="button" class="btn btn-sm btn-light border px-2 py-1" onclick="downloadAllProofPhotos()" title="Tải xuống tất cả" style="font-size: 11.5px; border-radius: 7px;">
                                        <i class="bi bi-download"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-light border px-2 py-1" onclick="expandProofFullscreen()" title="Xem toàn màn hình" style="font-size: 11.5px; border-radius: 7px;">
                                        <i class="bi bi-arrows-fullscreen"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="proof-photo-grid is-compact" id="vfPhotoGrid">
                                <div class="proof-photo-item" onclick="openProofZoomModal(0)"><img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=600&auto=format&fit=crop&q=80" alt="Kỹ thuật âm thanh"></div>
                                <div class="proof-photo-item" onclick="openProofZoomModal(1)"><img src="https://images.unsplash.com/photo-1516450360452-9312f5e86fc7?w=600&auto=format&fit=crop&q=80" alt="Đèn spotlight"></div>
                                <div class="proof-photo-item" onclick="openProofZoomModal(2)"><img src="https://images.unsplash.com/photo-1475721027785-f74eccf877e2?w=600&auto=format&fit=crop&q=80" alt="Sân khấu Chung kết"></div>
                                <div class="proof-photo-item" onclick="openProofZoomModal(3)"><img src="https://images.unsplash.com/photo-1598488035139-bdbb2231ce04?w=600&auto=format&fit=crop&q=80" alt="Laptop điều khiển"></div>
                                <div class="proof-photo-item" onclick="openProofZoomModal(4)"><img src="https://images.unsplash.com/photo-1558494949-ef010cbdcc31?w=600&auto=format&fit=crop&q=80" alt="Server rack"></div>
                                <div class="proof-photo-item" onclick="openProofZoomModal(5)"><img src="https://images.unsplash.com/photo-1511671782779-c97d3d27a1d4?w=600&auto=format&fit=crop&q=80" alt="Bàn mixer âm thanh"></div>
                                <div class="proof-photo-item" onclick="openProofZoomModal(6)"><img src="https://images.unsplash.com/photo-1522071820081-009f0129c71c?w=600&auto=format&fit=crop&q=80" alt="Setup hội trường"></div>
                                <div class="proof-photo-item" onclick="openProofZoomModal(7)"><img src="https://images.unsplash.com/photo-1511578314322-379afb476865?w=600&auto=format&fit=crop&q=80" alt="Khán phòng"></div>
                            </div>
                        </div>

                        <!-- Mô tả công việc gọn (Neutral hairline surface, không nền xanh) -->
                        <div class="pt-2.5 border-top" style="border-color: var(--fpt-slate-border) !important;">
                            <div class="fw-semibold text-muted mb-1" style="font-size: 11.5px;">Mô tả công việc từ CTV</div>
                            <p class="mb-0 text-dark" id="vfProofDescription" style="font-size: 12.5px; line-height: 1.45; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                                Hỗ trợ lắp đặt, vận hành hệ thống âm thanh và trình chiếu cho chương trình. Có mặt từ 12:30, kiểm tra thiết bị, điều chỉnh âm lượng trong suốt thời gian diễn ra sự kiện và thu dọn sau chương trình.
                            </p>
                        </div>
                    </div>

                    <!-- CỘT 3: TIÊU CHÍ NGHIỆM THU & QUYẾT ĐỊNH -->
                    <div class="col-12 col-lg-4 p-3.5 d-flex flex-column gap-3">
                        <!-- Checklist tiêu chí (Không nền xanh, tiêu chí ngắn gọn, hướng dẫn dài vào tooltip) -->
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-semibold text-dark" id="vfCriteriaHeading" style="font-size: 13px;">Tiêu chí nghiệm thu</span>
                                <span class="text-muted" style="font-size: 11px;"><span class="text-danger">*</span> Bắt buộc khi duyệt</span>
                            </div>
                            <div class="d-flex flex-column gap-1" id="vfCriteriaList">
                                <!-- Render động theo job thực tế qua JS -->
                            </div>
                        </div>

                        <!-- Quyết định nghiệm thu (Tách rõ Duyệt và Yêu cầu bổ sung) -->
                        <div class="pt-2.5 border-top" style="border-color: var(--fpt-slate-border) !important;">
                            <div class="fw-semibold text-dark mb-2" style="font-size: 13px;">Quyết định nghiệm thu</div>

                            <div class="d-flex gap-2 mb-2.5">
                                <button type="button" class="proof-decision-btn active-approve" id="vfOptApprove" onclick="selectProofDecision('approve')">
                                    <i class="bi bi-check-circle-fill"></i>
                                    <span>Duyệt nghiệm thu</span>
                                </button>
                                <button type="button" class="proof-decision-btn" id="vfOptRequestMore" onclick="selectProofDecision('request_more')">
                                    <i class="bi bi-arrow-repeat"></i>
                                    <span>Yêu cầu bổ sung</span>
                                </button>
                            </div>

                            <div>
                                <label class="form-label mb-1 text-dark fw-semibold" for="vfDecisionNote" style="font-size: 12px;">
                                    Lý do / Ghi chú <span class="text-danger" id="vfNoteAsterisk" style="display:none;">*</span>
                                </label>
                                <textarea class="form-control" id="vfDecisionNote" rows="2" placeholder="Nhập ghi chú cho CTV (nếu có)..." maxlength="500" oninput="updateDecisionNoteCounter()" style="font-size: 12px; resize: none;"></textarea>
                                <div class="d-flex justify-content-between align-items-center mt-1" style="font-size: 11px;">
                                    <span class="text-danger d-none" id="vfNoteError">Vui lòng nhập lý do yêu cầu bổ sung.</span>
                                    <span class="text-muted ms-auto"><span id="vfNoteCharCount">0</span> / 500</span>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Fixed Modal Footer -->
            <div class="modal-footer px-4 py-2.5 d-flex align-items-center justify-content-between">
                <span class="text-muted" style="font-size: 12px;" id="vfFooterHint">Kiểm tra đủ tiêu chí bắt buộc trước khi duyệt.</span>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-light border px-3 py-1.5 fw-medium" data-bs-dismiss="modal" style="font-size: 12.5px; border-radius: 8px;">
                        Hủy
                    </button>
                    <button type="button" class="btn btn-sm btn-studio-obsidian px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5" id="vfConfirmBtn" onclick="confirmFacilityProofVerification()" style="height: 34px; font-size: 12.5px;">
                        <i class="bi bi-check-lg"></i>
                        <span>Xác nhận duyệt</span>
                    </button>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- =========================================================
     MODAL XEM TRƯỚC ẢNH CHỤP HIỆN TRƯỜNG MINH CHỨNG CÓ MẶT
     ========================================================= -->
<div class="modal fade" id="previewProofModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius:20px; overflow:hidden;">
            <div class="modal-header border-bottom" style="background:#FAFAFC; padding:16px 20px; color:#1D1D1F;">
                <div>
                    <h6 class="modal-title fw-bold mb-0" id="proofModalTitle" style="color:#1D1D1F;">Minh Chứng Hiện Trường Có Mặt</h6>
                    <small class="text-muted" id="proofModalSub">Sự kiện: FPoly TechDay 2026</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3 text-center bg-light">
                <div class="position-relative d-inline-block rounded-3 overflow-hidden shadow-xs mb-2">
                    <img id="proofModalImage" src="" alt="Ảnh Hiện Trường" class="img-fluid" style="max-height: 380px; display: block; border-radius: 12px;">
                </div>
                <div class="alert alert-info py-2 px-3 small mb-0 text-start">
                    <strong class="d-block text-dark"><i class="bi bi-chat-left-quote me-1"></i>Ghi chú của CTV:</strong>
                    <span id="proofModalNote" class="text-muted">Có mặt đúng giờ tại địa điểm trực sự kiện</span>
                </div>
            </div>
            <div class="modal-footer bg-light px-3 py-2 border-0">
                <button type="button" class="btn-fpt-secondary btn-fpt-sm" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================
     MODAL NỘP MINH CHỨNG ĐỂ NGHIỆM THU SAU MỖI SỰ KIỆN HOÀN THÀNH
     ========================================================= -->
<div class="modal fade" id="submitProofModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius:22px; overflow:hidden;">
            <div class="modal-header bg-white border-bottom d-flex align-items-center justify-content-between gap-3" style="border-color: #F1F5F9 !important; padding: 16px 22px !important;">
                <div class="d-flex align-items-center gap-3" style="min-width: 0;">
                    <div class="d-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px; border-radius: 12px; background: #FFF1EB; color: #EA580C;">
                        <i class="bi bi-patch-check fs-5" id="submitProofModalIcon"></i>
                    </div>
                    <div style="min-width: 0;">
                        <h6 class="modal-title fw-bold mb-0 text-dark" id="submitProofModalTitle" style="font-size: 16px;">Nộp Minh Chứng Nghiệm Thu Sau Sự Kiện</h6>
                        <div class="text-muted text-truncate" style="font-size: 12.5px;" id="submitProofShiftInfo">Ca trực sự kiện</div>
                    </div>
                </div>
                <button type="button" class="polymee-modal-close" data-bs-dismiss="modal" aria-label="Đóng">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>
            <form id="submitProofForm" onsubmit="handleProofSubmit(event)">
                <input type="hidden" name="assignment_id" id="submitProofAssignmentId" value="">
                <input type="hidden" name="proof_type" id="submitProofType" value="on_site">
                
                <div class="modal-body p-4">
                    <!-- Tab chuyển đổi Vai Trò: CTV Thường vs CTV Media -->
                    <div class="d-flex p-1 rounded-3 bg-light border mb-3">
                        <button type="button" class="btn btn-sm flex-fill fw-bold rounded-2 btn-primary" id="tabProofOnSite" onclick="switchProofMode('on_site')">
                            <i class="bi bi-camera me-1"></i> Role CTV: Ảnh Hiện Trường
                        </button>
                        <button type="button" class="btn btn-sm flex-fill fw-bold rounded-2 text-muted" id="tabProofDriveMedia" onclick="switchProofMode('drive_media')">
                            <i class="fa-brands fa-google-drive me-1 text-primary"></i> Role CTV Media: Link Drive
                        </button>
                    </div>

                    <!-- Khu Vực 1: Role CTV Thường - Ảnh Hiện Trường -->
                    <div id="proofAreaOnSite">
                        <div class="alert alert-info py-2 px-3 small mb-3 border-0 rounded-3">
                            <i class="bi bi-info-circle-fill me-1"></i> <strong>Quy chế CTV:</strong> CTV có nhiệm vụ chụp <strong>ảnh hiện trường</strong> có mặt làm nhiệm vụ thực tế (áo cam FPoly) để Giảng viên nghiệm thu.
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark small">Chọn Ảnh Mẫu Hiện Trường Nhanh (Dành cho Demo)</label>
                            <div class="d-flex flex-wrap gap-1.5 mb-2">
                                <button type="button" class="btn-fpt-secondary btn-fpt-sm" onclick="setProofSample('https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=800&auto=format&fit=crop&q=80', 'Có mặt tại sảnh Hội trường A đón tiếp khách VIP và sinh viên')">
                                    <i class="bi bi-image me-1"></i> Sảnh Hội Trường
                                </button>
                                <button type="button" class="btn-fpt-secondary btn-fpt-sm" onclick="setProofSample('https://images.unsplash.com/photo-1511578314322-379afb476865?w=800&auto=format&fit=crop&q=80', 'Có mặt tại Sân khấu chính điều phối âm thanh ánh sáng')">
                                    <i class="bi bi-image me-1"></i> Sân Khấu
                                </button>
                                <button type="button" class="btn-fpt-secondary btn-fpt-sm" onclick="setProofSample('https://images.unsplash.com/photo-1528605248644-14dd04022da1?w=800&auto=format&fit=crop&q=80', 'Hoàn tất bàn lễ tân hướng dẫn đăng ký tham dự')">
                                    <i class="bi bi-image me-1"></i> Bàn Tiếp Đón
                                </button>
                            </div>
                            <label class="form-label fw-bold text-dark small mt-2">Hoặc Nhập URL Ảnh Hiện Trường Thực Tế <span class="text-danger">*</span></label>
                            <input type="url" name="proof_image_url" id="submitProofImageUrl" class="form-control" placeholder="https://..." oninput="previewProofInput(this.value)">
                        </div>

                        <div class="text-center mb-3">
                            <div id="proofInputPreviewBox" style="height: 140px; border-radius: 12px; background: #f8fafc; border: 1px dashed #cbd5e1; display: grid; place-items: center; overflow: hidden;">
                                <span class="text-muted small"><i class="bi bi-camera me-1"></i>Ảnh xem trước sẽ hiển thị tại đây</span>
                            </div>
                        </div>
                    </div>

                    <!-- Khu Vực 2: Role CTV Media - Link Google Drive -->
                    <div id="proofAreaDriveMedia" style="display:none;">
                        <div class="alert alert-warning py-2 px-3 small mb-3 border-0 rounded-3">
                            <i class="bi bi-camera-reels-fill me-1"></i> <strong>Quy chế CTV Media:</strong> CTV Media cần nộp <strong>Link Google Drive</strong> chứa bộ ảnh sự kiện đã được <strong>chỉnh sửa sáng và gắn kèm logo FPT Polytechnic</strong> chuẩn nhận diện.
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark small">Đường Dẫn Thư Mục Google Drive (Bộ Ảnh Đã Chỉnh Sáng & Gắn Logo) <span class="text-danger">*</span></label>
                            <input type="url" name="drive_media_url" id="submitDriveMediaUrl" class="form-control" placeholder="https://drive.google.com/drive/folders/..." oninput="syncDriveInput(this.value)">
                            <div class="form-text small text-muted">Dán link Google Drive chia sẻ quyền xem/tải của bộ phận truyền thông.</div>
                        </div>

                        <div class="p-3 rounded-3 border bg-light mb-3" style="font-size:13px;">
                            <div class="form-check mb-2 d-flex align-items-center">
                                <input class="form-check-input mt-0 me-2 cursor-pointer flex-shrink-0" type="checkbox" id="checkLogo" checked required style="width: 17px; height: 17px;">
                                <label class="form-check-label fw-semibold text-dark cursor-pointer user-select-none" for="checkLogo">
                                    Đã gắn Watermark / Logo FPT Polytechnic
                                </label>
                            </div>
                            <div class="form-check mb-0 d-flex align-items-center">
                                <input class="form-check-input mt-0 me-2 cursor-pointer flex-shrink-0" type="checkbox" id="checkBrightness" checked required style="width: 17px; height: 17px;">
                                <label class="form-check-label fw-semibold text-dark cursor-pointer user-select-none" for="checkBrightness">
                                    Đã hậu kỳ, cân bằng ánh sáng và chỉnh sáng sắc nét
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">Ghi Chú Nghiệm Thu Công Việc</label>
                        <textarea name="proof_note" id="submitProofNote" class="form-control" rows="2" placeholder="Ví dụ: Đã có mặt đúng giờ, hoàn thành nhiệm vụ..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light px-4 py-3 border-0 d-flex justify-content-between">
                    <button type="button" class="btn-fpt-secondary" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn-fpt-primary">
                        <i class="bi bi-cloud-arrow-up-fill me-1"></i> Nộp Minh Chứng Nghiệm Thu
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =========================================================
     MODAL CHI TIẾT HỒ SƠ NGHIỆM THU & QUYẾT TOÁN THÙ LAO CTV
     ========================================================= -->
<div class="modal fade" id="accountingDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius:24px; overflow:hidden;">
            <div class="modal-header border-bottom" style="background:#FAFAFC; padding:18px 24px;">
                <div class="d-flex align-items-center gap-2.5">
                    <div class="rounded-circle d-grid place-items-center bg-white border text-dark" style="width:38px; height:38px; font-size:16px;">
                        <i class="bi bi-person-lines-fill"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-0 text-dark" id="accDetailModalTitle">Chi Tiết Hồ Sơ Nghiệm Thu</h5>
                        <small class="text-muted" id="accDetailModalSub">Mã hồ sơ: HDNT-2026</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" style="background:#FFFFFF;">
                <div class="row g-3">
                    <!-- Column 1: CTV & Định Danh VNeID -->
                    <div class="col-12 col-md-6">
                        <div class="p-3 rounded-4 border h-100" style="background:#FAFAFC; border-color:rgba(0,0,0,0.08) !important;">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <i class="bi bi-person-badge text-primary fs-5"></i>
                                <strong class="text-dark" style="font-size:13.5px;">Cộng Tác Viên & VNeID</strong>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Họ và tên:</span>
                                <strong class="text-dark" id="accDetailName">-</strong>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <span class="text-muted small d-block">Mã SV:</span>
                                    <span class="badge bg-white text-dark border font-monospace" id="accDetailCode">-</span>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted small d-block">Điện thoại:</span>
                                    <span class="text-dark num-tabular" id="accDetailPhone">-</span>
                                </div>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Số CCCD định danh:</span>
                                <div class="d-flex align-items-center gap-2 mt-0.5">
                                    <strong class="font-monospace text-dark" id="accDetailCccd">-</strong>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:10px;"><i class="bi bi-check-circle-fill me-1"></i>Đã khớp VNeID</span>
                                </div>
                            </div>
                            <div class="mt-2" id="accDetailVneidImgContainer">
                                <span class="text-muted small d-block mb-1">Ảnh thẻ VNeID:</span>
                                <img id="accDetailVneidImg" src="" alt="VNeID" class="rounded-3 border" style="max-height:90px; width:auto; cursor:pointer;" onclick="previewVneidModal(currentAccDetail?.full_name, currentAccDetail?.id_card_number, this.src)" title="Nhấp để xem ảnh phóng to">
                            </div>
                        </div>
                    </div>

                    <!-- Column 2: Tài Khoản Thụ Hưởng & Thù Lao -->
                    <div class="col-12 col-md-6">
                        <div class="p-3 rounded-4 border h-100" style="background:#FAFAFC; border-color:rgba(0,0,0,0.08) !important;">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <i class="bi bi-bank text-success fs-5"></i>
                                <strong class="text-dark" style="font-size:13.5px;">Tài Khoản Thụ Hưởng & Thù Lao</strong>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Ngân hàng:</span>
                                <strong class="text-dark" id="accDetailBankName">-</strong>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Số tài khoản (STK):</span>
                                <span class="badge bg-white text-primary border font-monospace fs-6 py-1 px-2.5" id="accDetailBankNumber">-</span>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Chủ tài khoản:</span>
                                <strong class="text-dark text-uppercase" id="accDetailBankHolder">-</strong>
                            </div>
                            <hr class="my-2" style="opacity:0.1;">
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <div>
                                    <span class="text-muted small d-block">Mức thù lao ca:</span>
                                    <span class="badge bg-success text-white fs-6 py-1 px-3" id="accDetailAmount">0 đ</span>
                                </div>
                                <div class="text-end">
                                    <span class="text-muted small d-block">Điểm tích cực:</span>
                                    <span class="badge bg-light text-dark border" id="accDetailPoints">+0 điểm</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Column 3: Thông Tin Ca Trực & Địa Điểm -->
                    <div class="col-12 col-md-6">
                        <div class="p-3 rounded-4 border h-100" style="background:#FAFAFC; border-color:rgba(0,0,0,0.08) !important;">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i class="bi bi-calendar-event text-warning fs-5"></i>
                                <strong class="text-dark" style="font-size:13.5px;">Ca Trực & Sự Kiện</strong>
                            </div>
                            <div class="mb-1.5">
                                <span class="text-muted small d-block">Sự kiện:</span>
                                <strong class="text-dark" id="accDetailEventTitle">-</strong>
                            </div>
                            <div class="mb-1.5">
                                <span class="text-muted small d-block">Ca trực:</span>
                                <span class="badge bg-white text-dark border" id="accDetailShiftName">-</span>
                            </div>
                            <div class="mb-1.5">
                                <span class="text-muted small d-block">Thời gian:</span>
                                <span class="num-tabular text-dark" id="accDetailTime">-</span>
                            </div>
                            <div>
                                <span class="text-muted small d-block">Địa điểm:</span>
                                <span class="text-dark" id="accDetailLocation">-</span>
                            </div>
                        </div>
                    </div>

                    <!-- Column 4: Minh Chứng Hiện Trường & Trạng Thái Nghiệm Thu -->
                    <div class="col-12 col-md-6">
                        <div class="p-3 rounded-4 border h-100" style="background:#FAFAFC; border-color:rgba(0,0,0,0.08) !important;">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <i class="bi bi-camera text-info fs-5"></i>
                                <strong class="text-dark" style="font-size:13.5px;">Minh Chứng & Nghiệm Thu</strong>
                            </div>
                            <div class="mb-2" id="accDetailProofContainer">
                                <span class="text-muted small d-block mb-1">Ảnh check-in hiện trường:</span>
                                <div class="d-flex align-items-center gap-2">
                                    <img id="accDetailProofImg" src="" alt="Proof" class="rounded-3 border" style="width:56px; height:42px; object-fit:cover; cursor:pointer;" onclick="previewProofModal(currentAccDetail?.full_name, currentAccDetail?.shift_name, this.src, currentAccDetail?.proof_note)" title="Nhấp xem phóng to">
                                    <small class="text-muted" id="accDetailProofNote">-</small>
                                </div>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Giảng viên phụ trách:</span>
                                <strong class="text-dark" id="accDetailLecturer">-</strong>
                            </div>
                            <div>
                                <span class="text-muted small d-block">Trạng thái giải ngân:</span>
                                <div id="accDetailStatusBadge">-</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top d-flex justify-content-between" style="background:#FAFAFC; padding:14px 24px;">
                <button type="button" class="btn btn-fpt-secondary btn-fpt-sm" data-bs-dismiss="modal">
                    Đóng
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-fpt-primary btn-fpt-sm" id="accDetailContractBtn">
                        <i class="bi bi-file-earmark-text me-1"></i> Xem Hợp Đồng Nghiệm Thu
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================
     MODAL CHI TIẾT HỒ SƠ CTV (KÍCH HOẠT KHI NHẤP ICON CON MẮT 👁️)
     ========================================================= -->
<div class="modal fade" id="ctvEyeDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius:22px; overflow:hidden;">
            <!-- Modal Header -->
            <div class="modal-header border-bottom px-4 py-3" style="background: #FAFAFC;">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle d-grid place-items-center text-white fw-bold shadow-xs flex-shrink-0" id="ctvEyeAvatar" style="width: 44px; height: 44px; background: #EA580C; font-size: 16px;">
                        C
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2">
                            <h5 class="fw-bold mb-0 text-dark" id="ctvEyeName">Họ và tên CTV</h5>
                            <span class="badge bg-light text-dark border font-monospace" id="ctvEyeCode">MSSV</span>
                        </div>
                        <div class="d-flex align-items-center gap-2 mt-1">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle" id="ctvEyeDept"><i class="bi bi-mortarboard-fill me-1"></i>Bộ Môn</span>
                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" id="ctvEyeType"><i class="bi bi-tools me-1"></i>Loại CTV</span>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <!-- Modal Body -->
            <div class="modal-body p-4">
                <div class="row g-3">
                    <!-- Khối 1: Thông Tin Liên Hệ -->
                    <div class="col-12 col-md-6">
                        <div class="p-3 rounded-3 border h-100" style="background:#FAFAFC; border-color:rgba(0,0,0,0.06) !important;">
                            <div class="d-flex align-items-center gap-2 mb-2.5 pb-2 border-bottom">
                                <i class="bi bi-person-lines-fill text-primary"></i>
                                <strong class="text-dark" style="font-size:13.5px;">Thông Tin Cá Nhân & Liên Hệ</strong>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Email trường FPT:</span>
                                <strong class="text-dark" id="ctvEyeEmail" style="font-size:12.5px;">-</strong>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Số điện thoại liên hệ:</span>
                                <strong class="text-dark" id="ctvEyePhone" style="font-size:12.5px;">-</strong>
                            </div>
                            <div>
                                <span class="text-muted small d-block">Kỹ năng chuyên môn & Sở trường:</span>
                                <span class="badge bg-white text-dark border mt-1" id="ctvEyeSkills" style="font-size:11.5px; font-weight:normal; line-height: 1.4;">-</span>
                            </div>
                        </div>
                    </div>

                    <!-- Khối 2: Thông Tin Định Danh CCCD & VNeID -->
                    <div class="col-12 col-md-6">
                        <div class="p-3 rounded-3 border h-100" style="background:#FAFAFC; border-color:rgba(0,0,0,0.06) !important;">
                            <div class="d-flex align-items-center gap-2 mb-2.5 pb-2 border-bottom">
                                <i class="bi bi-shield-lock-fill text-success"></i>
                                <strong class="text-dark" style="font-size:13.5px;">Định Danh Cá Nhân (VNeID)</strong>
                            </div>
                            <div class="mb-2">
                                <span class="text-muted small d-block">Số Căn Cước Công Dân (CCCD):</span>
                                <div class="d-flex align-items-center gap-2">
                                    <strong class="font-monospace text-dark fs-6" id="ctvEyeCccd">-</strong>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size:10px;"><i class="bi bi-check2-circle me-1"></i>Khớp FPoly</span>
                                </div>
                            </div>
                            <div>
                                <span class="text-muted small d-block mb-1">Ảnh định danh thẻ VNeID:</span>
                                <div class="d-flex align-items-center gap-2">
                                    <img id="ctvEyeVneidImg" src="" alt="VNeID" class="rounded-2 border shadow-xs" style="width: 72px; height: 50px; object-fit: cover; cursor: pointer;" onclick="previewVneidPhoto(this.src, document.getElementById('ctvEyeName').innerText, document.getElementById('ctvEyeCccd').innerText)" title="Nhấp để xem phóng to ảnh">
                                    <small class="text-muted" style="font-size:11px;">Nhấp vào ảnh để phóng to đối soát thông tin khuôn mặt & số CCCD.</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Khối 3: Tài Khoản Ngân Hàng Nhận Thù Lao -->
                    <div class="col-12">
                        <div class="p-3 rounded-3 border" style="background:#F0FDF4; border-color:rgba(22, 163, 74, 0.2) !important;">
                            <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom border-success-subtle">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-bank2 text-success"></i>
                                    <strong class="text-success-emphasis" style="font-size:13.5px;">Tài Khoản Quyết Toán Thù Lao CTV</strong>
                                </div>
                                <span class="badge bg-success text-white" style="font-size:10.5px;"><i class="bi bi-patch-check-fill me-1"></i>Sẵn Sàng Chuyển Khoản</span>
                            </div>
                            <div class="row g-2">
                                <div class="col-12 col-md-4">
                                    <span class="text-muted small d-block">Ngân hàng thụ hưởng:</span>
                                    <strong class="text-dark" id="ctvEyeBankName" style="font-size:13px;">-</strong>
                                </div>
                                <div class="col-12 col-md-4">
                                    <span class="text-muted small d-block">Số tài khoản (STK):</span>
                                    <strong class="font-monospace text-primary fs-6" id="ctvEyeBankAcc">-</strong>
                                </div>
                                <div class="col-12 col-md-4">
                                    <span class="text-muted small d-block">Chủ tài khoản:</span>
                                    <strong class="text-uppercase text-dark" id="ctvEyeBankHolder" style="font-size:13px;">-</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="modal-footer px-4 py-2.5 border-top d-flex justify-content-between" style="background:#FAFAFC;">
                <span class="text-muted small"><i class="bi bi-shield-check me-1 text-success"></i>Hồ sơ được thẩm định và quản lý bởi Nhà trường</span>
                <button type="button" class="btn btn-fpt-secondary btn-fpt-sm" data-bs-dismiss="modal">
                    Đóng
                </button>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================
     MODAL HỢP ĐỒNG & BIÊN BẢN NGHIỆM THU THÔNG TIN CTV
     (CHUẨN VĂN BẢN TRƯỜNG CAO ĐẲNG FPT POLYTECHNIC)
     ========================================================= -->
<div class="modal fade" id="contractModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius:24px; overflow:hidden;">
            <div class="modal-header border-bottom" style="background:#FAFAFC; padding:18px 24px; color:#1D1D1F;">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-file-earmark-check-fill text-warning fs-5"></i>
                    <div>
                        <h6 class="modal-title fw-bold mb-0" style="color:#1D1D1F;">Hợp Đồng & Biên Bản Nghiệm Thu Thông Tin CTV</h6>
                        <small class="text-muted" id="contractModalSub">Mã hồ sơ: HDNT-2026-FPLY-001</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 p-md-5 bg-white" id="contractPrintArea" style="font-family: 'Times New Roman', Times, serif; font-size: 14.5px; line-height: 1.6; color: #111827;">
                <!-- Header Quốc Hiệu / Đơn Vị -->
                <div class="row g-2 pb-3 border-bottom mb-4 align-items-center">
                    <div class="col-7 text-start d-flex align-items-center gap-3">
                        <img src="/assets/images/fpt_polytechnic_logo.png" alt="FPT Polytechnic" style="height: 48px; width: auto; object-fit: contain;" class="flex-shrink-0">
                        <div>
                            <strong style="font-size: 13px;" class="text-uppercase d-block">TRƯỜNG CAO ĐẲNG FPT POLYTECHNIC</strong>
                            <span style="font-size: 12px;" class="d-block text-secondary">PHÒNG CÔNG TÁC SINH VIÊN & KẾ TOÁN</span>
                            <div class="font-monospace text-primary fw-bold mt-0.5" style="font-size: 11.5px;" id="contractDocNumber">Số: HDNT-2026-FPLY-001 / HĐNT-FPLY</div>
                        </div>
                    </div>
                    <div class="col-5 text-end">
                        <strong style="font-size: 12.5px;" class="text-uppercase d-block">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</strong>
                        <span style="font-size: 12px;" class="fw-bold d-block text-decoration-underline">Độc lập - Tự do - Hạnh phúc</span>
                        <small class="text-muted fst-italic d-block mt-1" style="font-size: 11px;">TP. Hồ Chí Minh, ngày 15 tháng 11 năm 2026</small>
                    </div>
                </div>

                <!-- Tiêu Đề Văn Bản -->
                <div class="text-center my-3">
                    <h5 class="fw-bold text-uppercase mb-1" style="letter-spacing: 0.5px;">HỢP ĐỒNG & BIÊN BẢN NGHIỆM THU CÔNG VIỆC</h5>
                    <p class="fst-italic text-muted mb-0" style="font-size: 13.5px;">(V/v: Hoàn thành nhiệm vụ Cộng tác viên phục vụ sự kiện & Đề nghị chi trả thù lao)</p>
                </div>

                <div class="mb-3 small">
                    <p class="mb-1">- Căn cứ Kế hoạch tổ chức sự kiện và Điều phối Cộng tác viên của Trường Cao đẳng FPT Polytechnic;</p>
                    <p class="mb-1">- Căn cứ kết quả thực hiện và ảnh chụp hiện trường có mặt trực tiếp của Cộng tác viên.</p>
                </div>

                <!-- Bên A & Bên B -->
                <div class="bg-light p-3 rounded-3 mb-3" style="font-family: system-ui, -apple-system, sans-serif; font-size: 13px;">
                    <div class="row g-2">
                        <div class="col-12 col-md-6 border-end">
                            <strong class="text-primary text-uppercase d-block mb-1">BÊN A: ĐẠI DIỆN ĐƠN VỊ TỔ CHỨC / GIẢNG VIÊN</strong>
                            <div>Họ và tên: <strong class="text-dark" id="contractLecturer">ThS. Nguyễn Văn A</strong></div>
                            <div>Chức vụ: <span>Giảng viên Giám sát Hoạt động CTV</span></div>
                            <div>Đơn vị: <span>Trường Cao đẳng FPT Polytechnic</span></div>
                        </div>
                        <div class="col-12 col-md-6 ps-md-3">
                            <strong class="text-primary text-uppercase d-block mb-1">BÊN B: CỘNG TÁC VIÊN THỰC HIỆN (CTV)</strong>
                            <div>Họ và tên: <strong class="text-dark" id="contractCtvName">Lê Văn Cường</strong></div>
                            <div>Mã sinh viên: <span class="fw-bold" id="contractCtvCode">PS02941</span> • SĐT: <span id="contractCtvPhone">0987654321</span></div>
                            <div>Số CCCD: <span class="fw-bold font-monospace" id="contractCtvCccd">079203014589</span> <span class="badge bg-success-subtle text-success py-0" style="font-size:10px;">Đã khớp VNeID</span></div>
                            <div>Tài khoản nhận: <strong class="text-primary font-monospace" id="contractCtvBank">1029384756 (Vietcombank)</strong></div>
                            <div>Chủ tài khoản: <strong class="text-dark text-uppercase" id="contractCtvHolder">LE VAN CUONG</strong></div>
                        </div>
                    </div>
                </div>

                <!-- Nội Dung Công Việc & Thù Lao -->
                <div class="mb-3">
                    <strong class="d-block mb-1">ĐIỀU 1: NỘI DUNG VÀ KHỐI LƯỢNG CÔNG VIỆC THỰC HIỆN</strong>
                    <table class="table table-bordered mb-2" style="font-size: 13px;">
                        <tbody>
                            <tr>
                                <td style="width: 25%; font-weight: 600; background: #f8fafc;">Tên Sự Kiện:</td>
                                <td id="contractEventName">FPoly TechDay 2026</td>
                            </tr>
                            <tr>
                                <td style="font-weight: 600; background: #f8fafc;">Ca Phân Công:</td>
                                <td id="contractShiftName">Ca 2: Điều Phối & Đón Tiếp Khách Mời</td>
                            </tr>
                            <tr>
                                <td style="font-weight: 600; background: #f8fafc;">Thời Gian & Địa Điểm:</td>
                                <td id="contractTimeLocation">09:30 - 13:00 (15/11/2026) • Hội trường Tòa F</td>
                            </tr>
                            <tr>
                                <td style="font-weight: 600; background: #f8fafc;">Mức Thù Lao Quyết Toán:</td>
                                <td>
                                    <strong class="text-success fs-6" id="contractAmount">150,000 VNĐ</strong>
                                    <span class="text-muted fst-italic ms-2" id="contractAmountWords">(Một trăm năm mươi nghìn đồng chẵn)</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Minh Chứng Nghiệm Thu -->
                <div class="mb-4">
                    <strong class="d-block mb-1" id="contractProofTitle">ĐIỀU 2: MINH CHỨNG CÔNG VIỆC ĐỂ NGHIỆM THU</strong>
                    <div class="p-3 bg-light rounded-3 border">
                        <div class="row g-3 align-items-center">
                            <div class="col-12 col-md-5 text-center" id="contractProofContainer">
                                <div id="contractProofPhotoBox" style="max-height: 200px; overflow: hidden; border-radius: 12px; border: 2px solid #e2e8f0; display: inline-block;">
                                    <img id="contractProofImg" src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=800&auto=format&fit=crop&q=80" alt="Ảnh Hiện Trường Nghiệm Thu" style="max-height: 200px; max-width: 100%; object-fit: cover; display: block;">
                                </div>
                                <div id="contractProofDriveBox" style="display: none; padding: 18px; border-radius: 12px; border: 1.5px dashed #0284C7; background: #F0F9FF;">
                                    <i class="fa-brands fa-google-drive text-primary" style="font-size: 38px;"></i>
                                    <h6 class="fw-bold text-dark mt-2 mb-1" style="font-size: 13px;">Bộ Ảnh Media Sự Kiện</h6>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle mb-2" style="font-size: 10px;">
                                        <i class="bi bi-patch-check-fill me-1"></i>Đã kèm Logo & Chỉnh Sáng
                                    </span>
                                    <div>
                                        <a id="contractProofDriveLink" href="#" target="_blank" class="btn btn-sm btn-fpt-primary rounded-pill py-1 px-3" style="font-size: 11.5px;">
                                            <i class="bi bi-box-arrow-up-right me-1"></i> Mở Thư Mục Drive
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-7" style="font-size: 13px;">
                                <div class="badge bg-success mb-2 px-2.5 py-1" id="contractProofStatusBadge">
                                    <i class="bi bi-shield-fill-check me-1"></i> MINH CHỨNG ĐÃ ĐƯỢC GIẢNG VIÊN THẨM ĐỊNH
                                </div>
                                <p class="mb-1"><strong>Ghi chú CTV:</strong> <span id="contractProofNoteDisplay" class="fst-italic text-dark">Có mặt đúng giờ, hỗ trợ đón khách tại sảnh</span></p>
                                <p class="mb-1"><strong>Kết luận Giảng viên:</strong> <span class="text-success fw-bold" id="contractProofConclusion">CTV có mặt đúng vị trí phân công, hoàn thành đầy đủ nhiệm vụ được giao, đủ điều kiện nghiệm thu thanh toán.</span></p>
                                <p class="mb-0 text-muted small" id="contractProofSubtext">Ảnh chụp có xác thực vị trí và nhận diện sinh viên.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ĐIỀU 3 & CHỮ KÝ 3 BÊN -->
                <div class="mb-3">
                    <strong class="d-block mb-3">ĐIỀU 3: KÝ DUYỆT & ĐỀ NGHỊ NHÀ TRƯỜNG CHUYỂN TIỀN</strong>
                    <div class="row g-2 text-center" style="font-size: 13px;">
                        <div class="col-4">
                            <strong class="text-uppercase d-block mb-1">CỘNG TÁC VIÊN</strong>
                            <span class="fst-italic text-muted small d-block mb-4">(Ký, ghi rõ họ tên)</span>
                            <div class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2 my-2">
                                <i class="bi bi-fingerprint me-1"></i> Đã Ký Điện Tử (VNeID)
                            </div>
                            <strong class="d-block mt-1 text-dark" id="contractSignCtv">Lê Văn Cường</strong>
                        </div>
                        <div class="col-4 border-start border-end">
                            <strong class="text-uppercase d-block mb-1">GIẢNG VIÊN NGHIỆM THU</strong>
                            <span class="fst-italic text-muted small d-block mb-4">(Ký xác nhận hiện trường)</span>
                            <div class="badge bg-primary-subtle text-primary border border-primary-subtle py-1 px-2 my-2" id="contractSignLecturerBadge">
                                <i class="bi bi-patch-check-fill me-1"></i> Đã Xác Nhận Hiện Trường
                            </div>
                            <strong class="d-block mt-1 text-dark" id="contractSignLecturer">ThS. Nguyễn Văn A</strong>
                        </div>
                        <div class="col-4">
                            <strong class="text-uppercase d-block mb-1">BAN GIÁM HIỆU / KẾ TOÁN</strong>
                            <span class="fst-italic text-muted small d-block mb-4">(Ký duyệt chi tiền)</span>
                            <div id="contractSignSchoolBadge">
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-1 px-2 my-2">
                                    <i class="bi bi-hourglass-split me-1"></i> Đang Chờ Ký Duyệt
                                </span>
                            </div>
                            <strong class="d-block mt-1 text-dark">Phòng Kế Toán FPoly</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light px-4 py-3 border-0 d-flex justify-content-between">
                <button type="button" class="btn-fpt-secondary" data-bs-dismiss="modal">Đóng</button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn-fpt-secondary" onclick="printContractModal()">
                        <i class="bi bi-printer me-1"></i> In Hợp Đồng (PDF)
                    </button>
                    <button type="button" class="btn-fpt-emerald" id="btnVerifyInModal" onclick="verifyCurrentModalLecturer()" style="display:none;">
                        <i class="bi bi-patch-check-fill me-1"></i> Duyệt Nghiệm Thu
                    </button>
                    <button type="button" class="btn-fpt-primary" id="btnSubmitToSchoolInModal" onclick="submitCurrentModalToSchool()">
                        <i class="bi bi-send-check-fill me-1"></i> Trình Trường Ký Xác Nhận Chuyển Tiền
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================
     MODAL ĐIỀU PHỐI / CHI TIẾT CA TRỰC (ROLE-ADAPTIVE)
     ========================================================= -->
<div class="modal fade" id="shiftModal" tabindex="-1" aria-labelledby="shiftModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius:22px; overflow:hidden;">
            <div class="modal-header border-bottom" style="background:#FAFAFC; padding:20px 24px; color:#1D1D1F;">
                <div>
                    <span class="badge bg-warning text-dark font-monospace mb-1" id="modalShiftBadge">+10 Điểm Tích Cực</span>
                    <h5 class="modal-title fw-bold" id="shiftModalTitle" style="color:#1D1D1F;">Chi Tiết Ca Trực</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <p class="text-muted small mb-1 fw-semibold">Thuộc sự kiện & bộ môn:</p>
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <h6 class="fw-bold text-dark mb-0" id="modalEventTitle">FPoly TechDay 2026</h6>
                        <span class="badge rounded-pill" id="modalShiftDepartmentBadge" style="background: rgba(2, 132, 199, 0.12); color: #0284C7; border: 1px solid rgba(2, 132, 199, 0.25); font-size: 11.5px; font-weight: 600;">
                            <i class="bi bi-palette2 me-1"></i> <span id="modalShiftDepartment">Công nghệ Thông tin</span>
                        </span>
                    </div>
                </div>
                
                <div class="row g-2 mb-3 bg-light p-3 rounded-3" style="font-size:13px;">
                    <div class="col-12 mb-1 pb-1 border-bottom">
                        <span class="text-muted d-block small">Giảng Viên Phụ Trách:</span>
                        <strong class="text-dark" id="modalShiftLecturer">Thầy/Cô Giảng viên (GV0102)</strong>
                    </div>
                    <div class="col-6">
                        <span class="text-muted d-block">Khung Giờ:</span>
                        <strong class="text-dark num-tabular" id="modalShiftTime">06:30 - 09:30</strong>
                    </div>
                    <div class="col-6">
                        <span class="text-muted d-block">Địa Điểm:</span>
                        <strong class="text-dark" id="modalShiftLocation">Hội trường T</strong>
                    </div>
                    <div class="col-6 mt-2">
                        <span class="text-muted d-block">Chỉ Tiêu CTV:</span>
                        <strong class="text-dark num-tabular" id="modalShiftQuota">3 / 4 Đã tuyển</strong>
                    </div>
                    <div class="col-6 mt-2">
                        <span class="text-muted d-block">Thù Lao Dự Kiến:</span>
                        <strong class="text-success num-tabular" id="modalShiftAllowance">200,000 đ</strong>
                    </div>
                    <div class="col-12 mt-2">
                        <span class="text-muted d-block">Yêu Cầu Kỹ Năng:</span>
                        <strong class="text-primary" id="modalShiftSkill">Setup & Kỹ thuật</strong>
                    </div>
                </div>

                <div id="modalRoleNotice" class="alert alert-info py-2 px-3 small border-0 d-flex align-items-center gap-2">
                    <i class="bi bi-shield-check fs-5"></i>
                    <span>Thuật toán <strong>Interval Collision Detection</strong> tự động rà soát lịch để ngăn ngừa trùng giờ.</span>
                </div>
            </div>
            <div class="modal-footer bg-light px-4 py-3 border-0 d-flex justify-content-between">
                <button type="button" class="btn-fpt-secondary" data-bs-dismiss="modal">Đóng</button>
                <div id="modalActionButtons">
                    <!-- Nút render động theo Role: Sinh viên (Đăng ký) | Admin/GV (Quản lý ca trực) -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================
     MODAL TRỢ LÝ AI POLYMEE (FUNCTION CALLING)
     ========================================================= -->
<div class="modal fade" id="aiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg" style="border-radius:22px; overflow:hidden;">
            <div class="modal-header border-bottom" style="background:#FAFAFC; padding:16px 24px; color:#1D1D1F;">
                <div class="d-flex align-items-center gap-2">
                    <i class="fa-regular fa-comment-dots fs-5 text-dark"></i>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" style="color:#1D1D1F;">Trợ Lý AI PolyMee</h5>
                        <small class="text-muted" style="color:#86868B;">Function Calling • Hỗ trợ tìm ca & Phân tích xung đột</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" style="background:var(--ux-surface-2);">
                <div id="aiChatHistory" class="d-flex flex-column gap-3 mb-3" style="max-height: 320px; overflow-y: auto; padding-right: 6px;">
                    <div class="d-flex gap-2">
                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:34px; height:34px; min-width:34px; flex:none; background:#1E293B; color:#FFFFFF;">
                            <i class="fa-regular fa-comment-dots" style="font-size:15px; line-height:1;"></i>
                        </div>
                        <div class="bg-white p-3 rounded-4 shadow-xs border" style="font-size:13.5px; max-width:85%;">
                            Xin chào <strong><?= htmlspecialchars($currentUser['full_name'] ?? 'bạn') ?></strong> (<?= htmlspecialchars($perms['roleNameDisplay'] ?? 'Thành viên') ?>)! Tôi là trợ lý ảo PolyMee. Bạn có thể chọn nhanh các nghiệp vụ được phân quyền hoặc nhập câu hỏi bên dưới nhé!
                        </div>
                    </div>
                </div>

                <!-- Các Câu Hỏi Gợi Ý AI Được Phân Quyền Theo Role -->
                <div class="d-flex flex-wrap gap-1.5 mb-3">
                    <?php if (in_array($perms['role'], ['STAFF', 'ADMIN'], true)): ?>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Phòng nào đang trống?')">
                        <i class="bi bi-building-check me-1 text-success"></i> Phòng trống?
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('CTV nào đang trống?')">
                        <i class="bi bi-people-fill me-1 text-warning"></i> CTV nào đang trống?
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Bạn gửi mail cho CTV đăng ký lịch ca trực')">
                        <i class="bi bi-envelope-fill me-1 text-primary"></i> Gửi mail mời CTV
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Đặt giúp lịch sự kiện Hội Thảo AI ngày 22/11, khách mời gồm: Thầy Hiệu Trưởng, Ban Giám Hiệu, Đại Diện FPT Telecom')">
                        <i class="bi bi-calendar-plus-fill me-1 text-danger"></i> Đặt lịch sự kiện VIPs
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Báo cáo xung đột lịch và audit trail')">
                        <i class="bi bi-shield-check me-1 text-secondary"></i> Báo cáo xung đột & Audit
                    </button>
                    <?php elseif (in_array($perms['role'], ['LECTURER', 'STAFF'], true)): ?>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Phòng nào đang trống?')">
                        <i class="bi bi-building-check me-1 text-success"></i> Phòng trống?
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Tìm CTV có kỹ năng Media quay chụp')">
                        <i class="bi bi-people-fill me-1 text-warning"></i> CTV kỹ năng Media?
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Đặt giúp lịch sự kiện Workshop Bộ Môn CNTT ngày 22/11, khách mời gồm: Thầy Trưởng Bộ Môn')">
                        <i class="bi bi-calendar-plus-fill me-1 text-primary"></i> Đặt lịch Workshop bộ môn
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Quy trình duyệt nghiệm thu minh chứng và xuất hợp đồng thù lao')">
                        <i class="bi bi-patch-check-fill me-1 text-success"></i> Duyệt nghiệm thu minh chứng
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Hồ sơ CTV của bộ môn tôi')">
                        <i class="bi bi-folder-check me-1 text-secondary"></i> Hồ sơ CTV bộ môn
                    </button>
                    <?php elseif ($perms['role'] === 'ACCOUNTANT'): ?>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Tổng hợp quyết toán thù lao đợt này')">
                        <i class="bi bi-cash-stack me-1 text-success"></i> Tổng hợp quyết toán
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Hồ sơ CTV nào chưa có số CCCD hoặc chưa có ảnh chụp màn hình VNeID?')">
                        <i class="bi bi-person-exclamation me-1 text-warning"></i> Đối soát CCCD & VNeID
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Phòng nào đang tổ chức sự kiện hôm nay?')">
                        <i class="bi bi-building me-1 text-info"></i> Phòng sự kiện
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Quy trình giải ngân chuyển khoản thù lao cho sinh viên')">
                        <i class="bi bi-bank me-1 text-primary"></i> Quy trình giải ngân
                    </button>
                    <?php elseif ($perms['role'] === 'MEDIA'): ?>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Tôi có ca trực Media nào sắp tới không?')">
                        <i class="bi bi-camera-reels me-1 text-primary"></i> Ca trực Media của tôi?
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Điểm tích cực và đánh giá uy tín của tôi là bao nhiêu?')">
                        <i class="bi bi-star-fill me-1 text-warning"></i> Điểm tích cực & Uy tín
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Quy chuẩn nộp link Google Drive ảnh đã chỉnh sửa sáng và gắn logo FPT')">
                        <i class="bi bi-file-earmark-image me-1 text-success"></i> Quy chuẩn Drive Media
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Hồ sơ số CCCD và ảnh chụp màn hình VNeID của tôi đã hợp lệ chưa?')">
                        <i class="bi bi-shield-check me-1 text-info"></i> Kiểm tra CCCD & VNeID
                    </button>
                    <?php else: /* CTV */ ?>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Tôi có ca trực nào sắp tới không?')">
                        <i class="bi bi-clock-history me-1 text-primary"></i> Ca trực của tôi?
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Điểm tích cực và đánh giá uy tín của tôi là bao nhiêu?')">
                        <i class="bi bi-star-fill me-1 text-warning"></i> Điểm tích cực & Uy tín
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Hướng dẫn chụp ảnh hiện trường minh chứng để được nghiệm thu')">
                        <i class="bi bi-camera-fill me-1 text-success"></i> Chụp ảnh hiện trường
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Hồ sơ số CCCD và ảnh chụp màn hình VNeID của tôi đã hợp lệ chưa?')">
                        <i class="bi bi-shield-check me-1 text-info"></i> Kiểm tra CCCD & VNeID
                    </button>
                    <button class="btn-fpt-ghost btn-fpt-sm" onclick="quickAskAi('Bao giờ tôi được nhận tiền thù lao sự kiện?')">
                        <i class="bi bi-wallet2 me-1 text-secondary"></i> Thời gian nhận thù lao?
                    </button>
                    <?php endif; ?>
                </div>

                <form id="aiChatForm" onsubmit="handleAiChatSubmit(event)" class="d-flex gap-2">
                    <input type="text" id="aiInputPrompt" class="form-control rounded-pill px-3.5 py-2 shadow-xs border-0" placeholder="Nhập câu hỏi cho trợ lý AI..." required>
                    <button type="submit" class="btn-fpt-primary rounded-pill px-4">
                        <i class="bi bi-send-fill"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================
     MODAL XÁC NHẬN XÓA TÀI KHOẢN CÁ NHÂN (DANGER ZONE)
     ========================================================= -->
<div class="modal fade" id="deleteAccountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-bottom bg-danger-subtle text-danger px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-exclamation-octagon-fill fs-5"></i>
                    <h6 class="modal-title fw-bold mb-0">Xác Nhận Xóa Tài Khoản Cá Nhân</h6>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-danger py-2.5 px-3 small rounded-3 mb-3">
                    <strong>Cảnh báo:</strong> Thao tác này sẽ vô hiệu hóa tài khoản của bạn ngay lập tức. Toàn bộ lịch trực chưa hoàn thành sẽ bị hủy.
                </div>
                <p class="small text-muted mb-2">
                    Để xác nhận xóa, vui lòng nhập chính xác cụm từ <strong class="text-danger">XAC NHAN XOA</strong> vào ô bên dưới:
                </p>
                <input type="text" id="confirmDeleteInput" class="form-control form-control-sm mb-3" placeholder="Nhập: XAC NHAN XOA" oninput="toggleDeleteBtnState()">
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="confirmDeleteCheck" onchange="toggleDeleteBtnState()">
                    <label class="form-check-label small text-muted" for="confirmDeleteCheck">
                        Tôi hiểu rõ các hậu quả khi hủy bỏ tài khoản sinh viên CTV này.
                    </label>
                </div>
            </div>
            <div class="modal-footer bg-light px-4 py-2.5 border-top d-flex justify-content-between">
                <button type="button" class="btn-fpt-secondary btn-fpt-sm" data-bs-dismiss="modal">Hủy Bỏ</button>
                <button type="button" class="btn btn-danger btn-sm rounded-pill px-3" id="confirmDeleteSubmitBtn" onclick="submitDeleteAccount()" disabled>
                    <i class="bi bi-trash3-fill me-1"></i> Xóa Tài Khoản Vĩnh Viễn
                </button>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================
     MODAL CHI TIẾT SỰ KIỆN & PHÂN RÃ CA TRỰC CTV
     ========================================================= -->
<div class="modal fade" id="eventShiftsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-bottom p-3.5 px-4" style="background: #FAFAFC;">
                <div class="d-flex align-items-center gap-3">
                    <div class="p-2.5 rounded-3 text-white" style="background: #EA580C;">
                        <i class="bi bi-calendar-event fs-5"></i>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-0.5">
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle fw-semibold" id="evModalDept">Bộ môn</span>
                            <span class="badge-status-published"><i class="bi bi-check-circle-fill"></i> Đã công bố</span>
                        </div>
                        <h5 class="fw-bold mb-0 text-dark" id="evModalTitle">Chi Tiết Sự Kiện</h5>
                        <small class="text-muted num-tabular" id="evModalTimeLoc"><i class="bi bi-clock me-1"></i>08:00 - 17:00 • <i class="bi bi-geo-alt me-1 text-danger"></i>Hội trường</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="text-muted small mb-3" id="evModalDesc" style="line-height: 1.5;"></p>
                <div class="d-flex align-items-center justify-content-between mb-2.5 pb-2 border-bottom">
                    <h6 class="fw-bold text-dark mb-0"><i class="bi bi-list-task me-1.5 text-primary"></i>Danh Sách Phân Rã Ca Trực CTV</h6>
                    <span class="badge bg-light text-dark border num-tabular" id="evModalShiftCount">0 ca trực</span>
                </div>
                <div class="d-flex flex-column gap-2" id="evModalShiftsList">
                    <!-- Dynamic Shifts List -->
                </div>
            </div>
            <div class="modal-footer border-top p-3 px-4 bg-light d-flex justify-content-between align-items-center">
                <div id="evModalOrganizerActions">
                    <!-- Delete event button if authorized -->
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn-fpt-secondary btn-fpt-sm" data-bs-dismiss="modal">Đóng</button>
                    <button type="button" class="btn-fpt-primary btn-fpt-sm" id="evModalAddShiftBtn" onclick="openCreateShiftModal(currentOpenEventId)" style="display:none;">
                        <i class="bi bi-plus-lg me-1"></i> Thêm Ca Trực
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================
     UNIVERSAL SAAS DRAWER (OFFCANVAS SIDE SHEET)
     Progressive Disclosure on Row/Record Click
     ========================================================= -->
<div class="saas-drawer-backdrop" id="saasDrawerBackdrop" onclick="closeSaasDrawer()"></div>
<div class="saas-drawer" id="saasDrawer" aria-hidden="true">
    <div class="saas-drawer-header">
        <div class="saas-drawer-title-group">
            <h3 class="saas-drawer-title" id="saasDrawerTitle">Chi Tiết Bản Ghi</h3>
            <span class="saas-drawer-subtitle" id="saasDrawerSubtitle">Thông tin chi tiết</span>
        </div>
        <button type="button" class="saas-drawer-close" onclick="closeSaasDrawer()" aria-label="Đóng"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="saas-drawer-tabs" id="saasDrawerTabs" style="display:none;"></div>
    <div class="saas-drawer-body" id="saasDrawerBody"></div>
    <div class="saas-drawer-footer" id="saasDrawerFooter">
        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="closeSaasDrawer()">Đóng</button>
    </div>
</div>

<!-- =========================================================
     CALENDAR DAY CONTEXTUAL POPOVER (+N LỊCH KHÁC)
     ========================================================= -->
<div class="saas-popover-box" id="calendarDayPopover">
    <div class="d-flex align-items-center justify-content-between mb-2 pb-1 border-bottom">
        <strong class="text-dark small" id="popoverDayTitle">Danh sách hoạt động</strong>
        <button type="button" class="btn-close" style="font-size:10px;" onclick="closeCalendarDayPopover()"></button>
    </div>
    <div class="d-flex flex-column gap-1.5" id="popoverDayList"></div>
</div>

<!-- =========================================================
     CONFIRMATION MODALS (FOR HIGH-STAKES ACTIONS)
     ========================================================= -->
<!-- 1. Modal Xác Nhận Đổi Phân Quyền -->
<div class="modal fade" id="modalConfirmRoleChange" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-bottom bg-warning-subtle text-dark px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-shield-exclamation text-warning fs-5"></i>
                    <h6 class="modal-title fw-bold mb-0">Xác Nhận Thay Đổi Phân Quyền</h6>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-2" id="confirmRoleChangeText">
                    Bạn có chắc chắn muốn thay đổi vai trò của người dùng này?
                </p>
                <div class="alert alert-warning py-2.5 px-3 small rounded-3 mb-0">
                    <i class="bi bi-info-circle me-1"></i>
                    Quyền truy cập dữ liệu và các hành động trong hệ thống của người dùng sẽ thay đổi ngay lập tức.
                </div>
            </div>
            <div class="modal-footer bg-light px-4 py-2.5 border-top d-flex justify-content-between">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" id="btnConfirmRoleChangeSubmit" onclick="executeRoleChange()">
                    Xác Nhận Đổi Quyền
                </button>
            </div>
        </div>
    </div>
</div>

<!-- 2. Modal Xác Nhận Khóa / Kích Hoạt Tài Khoản -->
<div class="modal fade" id="modalConfirmToggleUser" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-bottom px-4 py-3" id="confirmToggleUserHeader">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-person-slash fs-5"></i>
                    <h6 class="modal-title fw-bold mb-0" id="confirmToggleUserTitle">Xác Nhận Khóa Tài Khoản</h6>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-0" id="confirmToggleUserText">
                    Bạn có chắc chắn muốn khóa tài khoản này?
                </p>
            </div>
            <div class="modal-footer bg-light px-4 py-2.5 border-top d-flex justify-content-between">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Hủy</button>
                <button type="button" class="btn btn-sm btn-danger rounded-pill px-3" id="btnConfirmToggleUserSubmit" onclick="executeToggleUser()">
                    Xác Nhận
                </button>
            </div>
        </div>
    </div>
</div>

<!-- 3. Modal Xác Nhận Hủy Phân Công Ca Trực -->
<div class="modal fade" id="modalConfirmCancelAssignment" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-bottom bg-danger-subtle text-danger px-4 py-3">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-x-octagon-fill fs-5"></i>
                    <h6 class="modal-title fw-bold mb-0">Xác Nhận Hủy Phân Công</h6>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <p class="mb-0" id="confirmCancelAssignmentText">
                    Bạn có chắc chắn muốn hủy phân công ca trực này của CTV?
                </p>
            </div>
            <div class="modal-footer bg-light px-4 py-2.5 border-top d-flex justify-content-between">
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-sm btn-danger rounded-pill px-3" id="btnConfirmCancelAssignmentSubmit" onclick="executeCancelAssignment()">
                    Hủy Phân Công
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
    <div id="liveToast" class="toast align-items-center text-white border-0 shadow-lg rounded-4" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body d-flex align-items-center gap-2" id="toastMessage">
                <i class="bi bi-info-circle fs-5" id="toastIcon"></i>
                <span id="toastText">Nội dung thông báo</span>
            </div>
            <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>


<!-- Universal In-App Confirmation Dialog (Thay thế hoàn toàn window.confirm) -->
<div class="modal fade" id="polymeeConfirmModal" tabindex="-1" aria-hidden="true" style="z-index: 1085;">
    <div class="modal-dialog modal-dialog-centered" style="max-width: 410px;">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 18px; overflow: hidden;">
            <div class="modal-body p-4 text-center">
                <div id="polymeeConfirmIconWrap" class="mx-auto mb-3 rounded-circle d-grid place-items-center" style="width: 48px; height: 48px; background: #FEE2E2; color: #DC2626; font-size: 20px;">
                    <i class="bi bi-exclamation-triangle" id="polymeeConfirmIcon"></i>
                </div>
                <h5 class="fw-bold text-dark mb-1.5" id="polymeeConfirmTitle" style="font-size: 16px;">Xác nhận thao tác</h5>
                <p class="text-muted mb-0" id="polymeeConfirmMessage" style="font-size: 13px; line-height: 1.5;">Bạn có chắc chắn muốn thực hiện thao tác này?</p>
            </div>
            <div class="modal-footer border-top-0 px-4 pb-4 pt-0 d-flex gap-2 justify-content-center">
                <button type="button" class="btn btn-sm btn-light border flex-1 fw-semibold" id="polymeeConfirmCancelBtn" data-bs-dismiss="modal" style="border-radius: 10px; height: 36px; font-size: 13px;">Hủy</button>
                <button type="button" class="btn btn-sm btn-danger flex-1 fw-semibold" id="polymeeConfirmOkBtn" style="border-radius: 10px; height: 36px; font-size: 13px;">Xác nhận</button>
            </div>
        </div>
    </div>
</div>

<!-- Quick Event Detail Slide-Over Drawer (Mở nhanh từ Lịch Hoạt Động) -->
<div class="qe-drawer-backdrop" id="quickEventDetailBackdrop" onclick="closeQuickEventDrawer()" aria-hidden="true"></div>
<aside class="qe-drawer-panel" id="quickEventDetailDrawer" role="dialog" aria-modal="true" aria-labelledby="qeDrawerHeaderTitle" aria-hidden="true">
    <div class="qe-drawer-header">
        <div>
            <h3 class="mb-0 fw-semibold text-dark" id="qeDrawerHeaderTitle" style="font-size: 18px; letter-spacing: -0.02em;">Chi tiết sự kiện</h3>
            <p class="mb-0 text-muted mt-0.5" style="font-size: 12px;">Xem nhanh thông tin và các ca trực thuộc sự kiện</p>
        </div>
        <button type="button" class="btn btn-sm btn-light border rounded-3 d-inline-flex align-items-center justify-content-center" onclick="closeQuickEventDrawer()" aria-label="Đóng" style="width: 32px; height: 32px;">
            <i class="bi bi-x-lg" style="font-size: 13px;"></i>
        </button>
    </div>

    <div class="qe-drawer-body" id="qeDrawerBody">
        <!-- Populated dynamically by openQuickEventDrawer(eventId) -->
    </div>

    <div class="qe-drawer-footer" id="qeDrawerFooter">
        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3.5" onclick="closeQuickEventDrawer()">Đóng</button>
        <div class="d-flex align-items-center gap-2 ms-auto" id="qeDrawerFooterActions"></div>
    </div>
</aside>

<!-- Modal AI Tổng hợp Báo cáo Sau Sự kiện (1-Click Post-Event Report) -->
<div class="modal fade" id="postEventAiReportModal" tabindex="-1" aria-labelledby="postEventAiReportModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <div class="modal-header bg-white border-bottom py-2.5 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2" style="border-color: rgba(17,17,17,0.08) !important;">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px; background: #FFF7ED; color: #EA580C;">
                        <i class="bi bi-stars"></i>
                    </span>
                    <div class="min-w-0">
                        <h5 class="modal-title fw-semibold text-dark mb-0 text-truncate" id="postEventAiReportModalTitle" style="font-size: 15px;">AI Tổng hợp Báo cáo Sau Sự kiện</h5>
                        <div class="text-muted text-truncate" id="postEventReportSubtitle" style="font-size: 11.5px;">Chuẩn văn bản hành chính nộp Bộ môn / Phòng CTSV</div>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2 ms-auto">
                    <select class="form-select form-select-sm" id="postReportRecipientSelect" onchange="onPostEventReportRecipientChange()" style="width: 215px; height: 34px; font-size: 12px; border-radius: 999px;">
                        <option value="both">Gửi Bộ môn &amp; Phòng CTSV</option>
                        <option value="bomon">Gửi Ban Chủ nhiệm Bộ môn</option>
                        <option value="ctsv">Gửi Phòng CTSV</option>
                    </select>
                    <button type="button" class="btn btn-outline-secondary ws-btn-sm" id="postReportEditToggle" onclick="togglePostEventReportEditable()">
                        <i class="bi bi-pencil-square"></i><span>Chỉnh sửa câu chữ</span>
                    </button>
                    <button type="button" class="btn btn-outline-primary ws-btn-sm" onclick="exportPostEventReportWord()">
                        <i class="bi bi-file-earmark-word"></i><span>Xuất Word (.doc)</span>
                    </button>
                    <button type="button" class="btn btn-dark ws-btn-sm" onclick="exportPostEventReportPdf()">
                        <i class="bi bi-file-earmark-pdf"></i><span>Xuất PDF / In A4</span>
                    </button>
                    <button type="button" class="btn-close ms-1" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
            </div>
            <div class="modal-body p-3 p-md-4" style="background: #F4F5F7;">
                <div id="postEventReportKpiStrip" class="row g-2.5 mb-3"></div>
                <div id="postEventReportPaper" class="bg-white mx-auto shadow-sm border" style="max-width: 820px; border-radius: 10px; border-color: rgba(17,17,17,0.08) !important;">
                    <div class="p-5 text-center text-muted" style="font-size: 13px;">Đang tổng hợp số liệu...</div>
                </div>
            </div>
        </div>
    </div>
</div>


