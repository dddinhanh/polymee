            <section class="spa-panel fade-in-up" id="panelContractDossier" style="display:none !important; flex-direction: column;">
                <?php
                // Chuẩn bị dữ liệu danh sách hợp đồng
                $contractListSource = !empty($accountingList) ? $accountingList : [];
                // Nếu rỗng, tạo mẫu hợp đồng chuẩn bám sát Mockup 02c85246
                if (empty($contractListSource)) {
                    $contractListSource = [
                        [
                            'assignment_id' => 1,
                            'contract_code' => 'HĐ-20261115-001',
                            'full_name' => $currentUser['full_name'] ?? 'Định Nguyễn Phương Anh',
                            'student_code' => $currentUser['student_code'] ?? 'PI03084',
                            'id_card_number' => $currentUser['id_card_number'] ?? '079203014589',
                            'bank_name' => $currentUser['bank_name'] ?? 'MB Bank (Ngân hàng Quân Đội)',
                            'bank_account_number' => $currentUser['bank_account_number'] ?? '098765432199',
                            'bank_account_name' => $currentUser['bank_account_name'] ?? 'ĐINH NGUYEN PHUONG ANH',
                            'event_title' => 'FPoly TechDay 2026: Trí Tuệ Nhân Tạo & Chuyển Đổi Số',
                            'shift_name' => 'Ca 3: Media Phóng Sự Ảnh & Quay Phim Recap',
                            'location_name' => 'Hội trường Trịnh Văn Bô (Tòa A)',
                            'start_time' => '2026-11-15 08:30:00',
                            'end_time' => '2026-11-15 12:00:00',
                            'remuneration_amount' => 200000,
                            'school_status' => 'Signed_Paid',
                            'payment_date' => '22/11/2026',
                            'lecturer_verified' => 1,
                            'tag' => 'Media',
                            'pdf_file' => 'Hop_dong_HD-20261115-001.pdf',
                            'pdf_size' => '1.2 MB'
                        ]
                    ];
                }

                $totalContractsCount = count($contractListSource);
                $verifiedContractsCount = count(array_filter($contractListSource, fn($c) => !empty($c['lecturer_verified']) && (int)$c['lecturer_verified'] === 1));
                $paidContractsCount = count(array_filter($contractListSource, fn($c) => ($c['school_status'] ?? '') === 'Signed_Paid'));
                $pendingContractsCount = $totalContractsCount - $verifiedContractsCount;
                if ($pendingContractsCount < 0) $pendingContractsCount = 0;
                ?>

                <!-- 4 Bento KPI Metric Cards -->
                <div class="contract-bento-grid">
                    <div class="contract-bento-card">
                        <div class="contract-bento-icon" style="background: #EFF6FF; color: #2563EB;">
                            <i class="bi bi-file-earmark-text"></i>
                        </div>
                        <div>
                            <div class="contract-bento-title">Tổng hồ sơ hợp đồng</div>
                            <div class="contract-bento-num" id="kpiTotalContracts"><?= $totalContractsCount ?></div>
                        </div>
                    </div>

                    <div class="contract-bento-card">
                        <div class="contract-bento-icon" style="background: #ECFDF5; color: #059669;">
                            <i class="bi bi-check-circle"></i>
                        </div>
                        <div>
                            <div class="contract-bento-title">Đã nghiệm thu</div>
                            <div class="contract-bento-num text-success" id="kpiVerifiedContracts"><?= $verifiedContractsCount ?></div>
                        </div>
                    </div>

                    <div class="contract-bento-card">
                        <div class="contract-bento-icon" style="background: #FFFBEB; color: #D97706;">
                            <i class="bi bi-wallet2"></i>
                        </div>
                        <div>
                            <div class="contract-bento-title">Đã chi trả</div>
                            <div class="contract-bento-num text-warning" id="kpiPaidContracts"><?= $paidContractsCount ?></div>
                        </div>
                    </div>

                    <div class="contract-bento-card">
                        <div class="contract-bento-icon" style="background: #FFF7ED; color: #EA580C;">
                            <i class="bi bi-clock"></i>
                        </div>
                        <div>
                            <div class="contract-bento-title">Chờ xử lý</div>
                            <div class="contract-bento-num text-secondary" id="kpiPendingContracts"><?= $pendingContractsCount ?></div>
                        </div>
                    </div>
                </div>

                <!-- BỐ CỤC MASTER-DETAIL 2 CỘT -->
                <div class="contract-master-layout">
                    
                    <!-- CỘT TRÁI: DANH SÁCH HỢP ĐỒNG (MASTER) -->
                    <div class="d-flex flex-column">
                        <!-- 3 Tab Lọc Pills -->
                        <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
                            <button type="button" class="contract-filter-pill active" onclick="filterContractList('all', this)">
                                Tất cả (<?= $totalContractsCount ?>)
                            </button>
                            <button type="button" class="contract-filter-pill" onclick="filterContractList('pending', this)">
                                Đang xử lý (<?= $pendingContractsCount ?>)
                            </button>
                            <button type="button" class="contract-filter-pill" onclick="filterContractList('completed', this)">
                                Đã hoàn thành (<?= $paidContractsCount ?>)
                            </button>
                        </div>

                        <!-- Ô Tìm Kiếm Mã HĐ & Nút Lọc -->
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <div class="position-relative flex-grow-1">
                                <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted" style="font-size: 13px;"></i>
                                <input type="text" class="form-control form-control-sm ps-5 rounded-3" id="contractSearchInput" placeholder="Tìm theo mã HĐ, sự kiện..." oninput="searchContractList(this.value)" style="border-color: #E2E8F0; font-size: 13px; height: 38px;">
                            </div>
                            <button type="button" class="btn btn-light border rounded-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px; color: #64748B;" title="Bộ lọc nâng cao" onclick="triggerToast('Đang áp dụng bộ lọc theo đợt thanh toán tháng 11/2026')">
                                <i class="bi bi-funnel"></i>
                            </button>
                        </div>

                        <!-- Danh Sách Các Thẻ Hợp Đồng Item -->
                        <div class="d-flex flex-column" id="contractItemsList">
                            <?php foreach ($contractListSource as $idx => $c): ?>
                            <?php
                            $cCode = !empty($c['contract_code']) && str_starts_with($c['contract_code'], 'H') ? $c['contract_code'] : ('HĐ-20261115-' . str_pad((string)($idx + 1), 3, '0', STR_PAD_LEFT));
                            $cPaid = ($c['school_status'] ?? '') === 'Signed_Paid';
                            $cDate = !empty($c['start_time']) ? date('d/m/Y', strtotime($c['start_time'])) : '15/11/2026';
                            $cAmount = !empty($c['remuneration_amount']) ? (int)$c['remuneration_amount'] : 200000;
                            $cLocation = $c['location_name'] ?? 'Hội trường Trịnh Văn Bô (Tòa A)';
                            $cEvent = $c['event_title'] ?? 'FPoly TechDay 2026';
                            $cTag = !empty($c['tag']) ? $c['tag'] : (!empty($c['shift_type']) ? $c['shift_type'] : 'Media');
                            ?>
                            <div class="contract-card-item <?= $idx === 0 ? 'active' : '' ?>" onclick="selectContractDetail(<?= $idx ?>, this)" data-idx="<?= $idx ?>" data-status="<?= $cPaid ? 'completed' : 'pending' ?>" data-search="<?= strtolower(htmlspecialchars($cCode . ' ' . $cEvent . ' ' . $cLocation)) ?>">
                                <div class="d-flex align-items-center justify-content-between mb-1.5">
                                    <div class="d-flex align-items-center gap-2">
                                        <div style="width: 28px; height: 28px; border-radius: 6px; background: #EFF6FF; color: #2563EB; display: grid; place-items: center; font-size: 13px;">
                                            <i class="bi bi-file-earmark-text"></i>
                                        </div>
                                        <span class="fw-bold text-dark font-monospace" style="font-size: 13px;"><?= htmlspecialchars($cCode) ?></span>
                                        <span class="badge rounded-pill" style="background: #E0F2FE; color: #0284C7; font-size: 10px; padding: 2px 7px;"><?= htmlspecialchars($cTag) ?></span>
                                    </div>
                                    <span class="badge rounded-pill" style="background: <?= $cPaid ? '#ECFDF5' : '#FEF3C7' ?>; color: <?= $cPaid ? '#059669' : '#D97706' ?>; font-size: 11px; font-weight: 600; padding: 2px 8px;">
                                        ● <?= $cPaid ? 'Đã chi trả' : 'Đang xử lý' ?>
                                    </span>
                                </div>
                                <div class="fw-semibold text-dark mb-1 text-truncate" style="font-size: 13px;"><?= htmlspecialchars($cEvent) ?></div>
                                <div class="d-flex align-items-center justify-content-between text-muted" style="font-size: 11.5px;">
                                    <div><i class="bi bi-calendar3 me-1"></i><?= htmlspecialchars($cDate) ?></div>
                                    <div class="fw-bold text-success" style="font-size: 13.5px;"><?= number_format($cAmount) ?> đ</div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between text-muted mt-1" style="font-size: 11.5px;">
                                    <div class="text-truncate" style="max-width: 90%;"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($cLocation) ?></div>
                                    <i class="bi bi-chevron-right text-muted opacity-50" style="font-size: 11px;"></i>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- CỘT PHẢI: CHI TIẾT HỢP ĐỒNG (DETAIL) -->
                    <div class="card rounded-4 shadow-xs p-4 bg-white" style="border: 1px solid #E2E8F0 !important;">
                        
                        <!-- Header Chi Tiết Hợp Đồng Đang Chọn -->
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
                            <div class="d-flex align-items-center gap-3">
                                <div style="width: 44px; height: 44px; border-radius: 10px; background: #EFF6FF; color: #2563EB; display: grid; place-items: center; font-size: 20px;">
                                    <i class="bi bi-file-earmark-text"></i>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-0.5">
                                        <h5 class="fw-bold text-dark mb-0 font-monospace" style="font-size: 17px;" id="detailContractCode">HĐ-20261115-001</h5>
                                        <span class="badge rounded-pill" id="detailContractBadge" style="background: #ECFDF5; color: #059669; font-size: 11.5px; font-weight: 600; padding: 3px 9px;">
                                            ● Đã chi trả
                                        </span>
                                    </div>
                                    <div class="text-muted small" id="detailEventTitle" style="font-size: 13px;">FPoly TechDay 2026</div>
                                </div>
                            </div>

                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-light border rounded-3 px-3 py-2 fw-medium text-dark d-flex align-items-center gap-1.5" onclick="previewContractPdf()" style="font-size: 13px;">
                                    <i class="bi bi-download"></i> In / Xem HĐ
                                </button>
                                <button type="button" class="btn btn-sm btn-primary rounded-3 px-3 py-2 fw-semibold d-flex align-items-center gap-1.5" onclick="openSubmitProofModalFromDossier()" style="background: #2563EB; font-size: 13px;">
                                    <i class="bi bi-cloud-arrow-up"></i> Đổi minh chứng
                                </button>
                            </div>
                        </div>

                        <!-- 4 Tabs Chi Tiết -->
                        <div class="contract-detail-tabs">
                            <button type="button" class="contract-detail-tab-btn active" id="cTabBtnGeneral" onclick="switchContractTab('general', this)">Thông tin chung</button>
                            <button type="button" class="contract-detail-tab-btn" id="cTabBtnProof" onclick="switchContractTab('proof', this)">Minh chứng</button>
                            <button type="button" class="contract-detail-tab-btn" id="cTabBtnPayment" onclick="switchContractTab('payment', this)">Thanh toán</button>
                            <button type="button" class="contract-detail-tab-btn" id="cTabBtnHistory" onclick="switchContractTab('history', this)">Lịch sử xử lý</button>
                        </div>

                        <!-- TAB 1: THÔNG TIN CHUNG (MOCKUP 02c85246) -->
                        <div id="contractTabGeneralContent">
                            <div class="d-flex flex-column gap-3">
                                
                                <!-- Hàng 1: 2 Cards (Thông tin hợp đồng & Thù lao) -->
                                <div class="row g-3">
                                    <!-- Card Thông Tin Hợp Đồng (~65%) -->
                                    <div class="col-12 col-lg-8">
                                        <div class="contract-sub-card h-100">
                                            <div class="d-flex align-items-center gap-2 mb-3 fw-bold text-dark" style="font-size: 14px;">
                                                <i class="bi bi-file-earmark-person text-primary"></i> Thông tin hợp đồng
                                            </div>
                                            <div class="contract-kv-row">
                                                <span class="contract-kv-label">Người ký hợp đồng</span>
                                                <span class="contract-kv-val" id="detailSignerName">Định Nguyễn Phương Anh</span>
                                            </div>
                                            <div class="contract-kv-row">
                                                <span class="contract-kv-label">Mã sinh viên / CCCD</span>
                                                <span class="contract-kv-val" id="detailMssvCccd">PI03084 • 079203014589</span>
                                            </div>
                                            <div class="contract-kv-row">
                                                <span class="contract-kv-label">Số tài khoản (STK)</span>
                                                <span class="contract-kv-val font-monospace" id="detailStk">098765432199</span>
                                            </div>
                                            <div class="contract-kv-row">
                                                <span class="contract-kv-label">Ngân hàng</span>
                                                <span class="contract-kv-val" id="detailBankName">MB Bank (Ngân hàng Quân Đội)</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Card Thù Lao (~35%) -->
                                    <div class="col-12 col-lg-4">
                                        <div class="contract-sub-card h-100 d-flex flex-column justify-content-between">
                                            <div>
                                                <div class="d-flex align-items-center gap-2 mb-2 fw-bold text-dark" style="font-size: 14px;">
                                                    <i class="bi bi-database text-primary"></i> Thù lao
                                                </div>
                                                <div class="fw-bold text-primary mb-1.5" style="font-size: 24px;" id="detailRemuneration">200,000 đ</div>
                                                <div class="d-inline-flex align-items-center gap-1 rounded-pill mb-2 px-2.5 py-1" id="detailPaymentBadge" style="background: #ECFDF5; color: #059669; font-weight: 600; font-size: 11.5px;">
                                                    <i class="bi bi-check-lg"></i> Đã chi trả
                                                </div>
                                            </div>
                                            <div class="text-muted small pt-2 border-top" style="font-size: 12px;" id="detailPaymentDate">
                                                Ngày chi trả: 22/11/2026
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Hàng 2: Card Công Việc & Sự Kiện -->
                                <div class="contract-sub-card">
                                    <div class="d-flex align-items-center gap-2 mb-3 fw-bold text-dark" style="font-size: 14px;">
                                        <i class="bi bi-calendar-event text-primary"></i> Công việc & sự kiện
                                    </div>
                                    <div class="contract-kv-row">
                                        <span class="contract-kv-label">Sự kiện</span>
                                        <span class="contract-kv-val fw-semibold" id="detailFullEventTitle">FPoly TechDay 2026: Trí Tuệ Nhân Tạo & Chuyển Đổi Số</span>
                                    </div>
                                    <div class="contract-kv-row">
                                        <span class="contract-kv-label">Ca trực</span>
                                        <span class="contract-kv-val" id="detailShiftName">Ca 3: Media Phóng Sự Ảnh & Quay Phim Recap</span>
                                    </div>
                                    <div class="contract-kv-row">
                                        <span class="contract-kv-label">Địa điểm</span>
                                        <span class="contract-kv-val" id="detailLocation">Hội trường Trịnh Văn Bô (Tòa A)</span>
                                    </div>
                                    <div class="contract-kv-row">
                                        <span class="contract-kv-label">Thời gian</span>
                                        <span class="contract-kv-val" id="detailShiftTime">15/11/2026 • 08:30 – 12:00</span>
                                    </div>
                                </div>

                                <!-- Hàng 3: Card Tệp Đính Kèm -->
                                <div class="contract-sub-card">
                                    <div class="d-flex align-items-center gap-2 mb-2.5 fw-bold text-dark" style="font-size: 14px;">
                                        <i class="bi bi-paperclip text-primary"></i> Tệp đính kèm
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between p-2.5 rounded-3 bg-light border" style="border-color: #E2E8F0 !important;">
                                        <div class="d-flex align-items-center gap-2.5 overflow-hidden">
                                            <div style="width: 32px; height: 38px; border-radius: 4px; background: #EF4444; color: #FFFFFF; display: grid; place-items: center; font-weight: 700; font-size: 10px; flex-shrink: 0;">
                                                PDF
                                            </div>
                                            <div class="overflow-hidden">
                                                <div class="fw-semibold text-dark text-truncate" style="font-size: 13px;" id="detailPdfName">Hop_dong_HD-20261115-001.pdf</div>
                                                <div class="text-muted small" style="font-size: 11.5px;" id="detailPdfSize">1.2 MB</div>
                                            </div>
                                        </div>
                                        <div class="d-flex align-items-center gap-1.5 flex-shrink-0">
                                            <button type="button" class="btn btn-sm btn-light border p-1.5 text-muted rounded-2" title="Xem trước tài liệu" onclick="previewContractPdf()">
                                                <i class="bi bi-eye fs-6"></i>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-light border p-1.5 text-muted rounded-2" title="Tải xuống tệp PDF" onclick="downloadContractPdf()">
                                                <i class="bi bi-download fs-6"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- TAB 2: MINH CHỨNG -->
                        <div id="contractTabProofContent" style="display: none;">
                            <div class="contract-sub-card mb-3">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div class="fw-bold text-dark" style="font-size: 14px;"><i class="bi bi-camera me-1.5 text-primary"></i> Bộ ảnh hiện trường đã nghiệm thu (6 ảnh)</div>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1">Đã GV duyệt</span>
                                </div>
                                <div class="row g-2 mb-3">
                                    <div class="col-4"><img src="https://images.unsplash.com/photo-1516450360452-9312f5e86fc7?auto=format&fit=crop&w=400&q=80" class="rounded-3 w-100" style="height: 110px; object-fit: cover;" alt="MC 1"></div>
                                    <div class="col-4"><img src="https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=400&q=80" class="rounded-3 w-100" style="height: 110px; object-fit: cover;" alt="MC 2"></div>
                                    <div class="col-4"><img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=400&q=80" class="rounded-3 w-100" style="height: 110px; object-fit: cover;" alt="MC 3"></div>
                                    <div class="col-4"><img src="https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?auto=format&fit=crop&w=400&q=80" class="rounded-3 w-100" style="height: 110px; object-fit: cover;" alt="MC 4"></div>
                                    <div class="col-4"><img src="https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=400&q=80" class="rounded-3 w-100" style="height: 110px; object-fit: cover;" alt="MC 5"></div>
                                    <div class="col-4"><img src="https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&w=400&q=80" class="rounded-3 w-100" style="height: 110px; object-fit: cover;" alt="MC 6"></div>
                                </div>
                                <div class="p-2.5 rounded-3 bg-light border small text-muted">
                                    <i class="bi bi-info-circle me-1 text-primary"></i> Ghi chú nghiệm thu của Giảng viên phụ trách: <em>"Sinh viên có mặt đúng giờ, hỗ trợ chụp phóng sự ảnh và quay recap sự kiện rất nhiệt tình, chất lượng hình ảnh sắc nét đạt yêu cầu nghiệm thu."</em>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 3: THANH TOÁN -->
                        <div id="contractTabPaymentContent" style="display: none;">
                            <div class="contract-sub-card">
                                <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                                    <div class="fw-bold text-dark" style="font-size: 14px;"><i class="bi bi-credit-card-2-front me-1.5 text-primary"></i> Lệnh chuyển khoản thù lao</div>
                                    <span class="badge bg-success text-white px-2.5 py-1">Giao dịch thành công</span>
                                </div>
                                <div class="contract-kv-row">
                                    <span class="contract-kv-label">Mã giao dịch ngân hàng</span>
                                    <span class="contract-kv-val font-monospace">FT26322998492001</span>
                                </div>
                                <div class="contract-kv-row">
                                    <span class="contract-kv-label">Số tiền thực nhận</span>
                                    <span class="contract-kv-val text-success fw-bold">200,000 đ</span>
                                </div>
                                <div class="contract-kv-row">
                                    <span class="contract-kv-label">Thời gian chuyển khoản</span>
                                    <span class="contract-kv-val">10:30:15 - 22/11/2026</span>
                                </div>
                                <div class="contract-kv-row">
                                    <span class="contract-kv-label">Nội dung chuyển khoản</span>
                                    <span class="contract-kv-val font-monospace">FPT POLY CHUYEN THU LAO CTV HDNT-20261115-001</span>
                                </div>
                                <div class="contract-kv-row">
                                    <span class="contract-kv-label">Đơn vị chi trả</span>
                                    <span class="contract-kv-val">Phòng Kế hoạch - Tài chính FPT Polytechnic</span>
                                </div>
                            </div>
                        </div>

                        <!-- TAB 4: LỊCH SỬ XỬ LÝ -->
                        <div id="contractTabHistoryContent" style="display: none;">
                            <div class="contract-sub-card">
                                <div class="fw-bold text-dark mb-3" style="font-size: 14px;"><i class="bi bi-clock-history me-1.5 text-primary"></i> Tiến trình xử lý hồ sơ hợp đồng</div>
                                <div class="position-relative ps-4 border-start ms-2" style="border-color: #CBD5E1 !important;">
                                    <div class="mb-3 position-relative">
                                        <div class="position-absolute rounded-circle bg-success" style="width: 10px; height: 10px; left: -21px; top: 5px;"></div>
                                        <div class="fw-bold text-dark" style="font-size: 13px;">Phòng Kế hoạch - Tài chính chi trả thù lao</div>
                                        <div class="text-muted small">22/11/2026 10:30 • Hoàn tất chuyển khoản 200,000 đ qua MB Bank</div>
                                    </div>
                                    <div class="mb-3 position-relative">
                                        <div class="position-absolute rounded-circle bg-success" style="width: 10px; height: 10px; left: -21px; top: 5px;"></div>
                                        <div class="fw-bold text-dark" style="font-size: 13px;">Nhà trường ký duyệt hợp đồng điện tử</div>
                                        <div class="text-muted small">18/11/2026 15:45 • Ban Giám Hiệu phê duyệt tờ trình thanh toán</div>
                                    </div>
                                    <div class="mb-3 position-relative">
                                        <div class="position-absolute rounded-circle bg-success" style="width: 10px; height: 10px; left: -21px; top: 5px;"></div>
                                        <div class="fw-bold text-dark" style="font-size: 13px;">Giảng viên nghiệm thu đạt chuẩn</div>
                                        <div class="text-muted small">16/11/2026 09:20 • Giảng viên kiểm tra 6 ảnh minh chứng & duyệt 4/4 tiêu chí</div>
                                    </div>
                                    <div class="mb-3 position-relative">
                                        <div class="position-absolute rounded-circle bg-primary" style="width: 10px; height: 10px; left: -21px; top: 5px;"></div>
                                        <div class="fw-bold text-dark" style="font-size: 13px;">Sinh viên nộp minh chứng hiện trường</div>
                                        <div class="text-muted small">15/11/2026 12:15 • Định Nguyễn Phương Anh tải lên 6 ảnh minh chứng ca trực</div>
                                    </div>
                                    <div class="position-relative">
                                        <div class="position-absolute rounded-circle bg-secondary" style="width: 10px; height: 10px; left: -21px; top: 5px;"></div>
                                        <div class="fw-bold text-dark" style="font-size: 13px;">Đăng ký ca trực thành công</div>
                                        <div class="text-muted small">08/11/2026 14:00 • Hệ thống phân công ca trực Ca 3 Media TechDay</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                <!-- Export Data Script cho Master-Detail Contracts -->
                <script>
                const currentContractList = <?= json_encode($contractListSource, JSON_UNESCAPED_UNICODE) ?>;
                </script>
            </section>

<!-- =========================================================
                 PANEL 8: CÀI ĐẶT TÀI KHOẢN CÁ NHÂN (PROFILE & SETTINGS)
                 ========================================================= -->
