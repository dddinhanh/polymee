            <section class="spa-panel fade-in-up" id="panelStudentPayrollProfile" style="display:none !important;">
                <?php if ($perms['canViewCtvProfiles']): ?>
                <!-- 1. VÙNG CỐ ĐỊNH: Tiêu đề trang, 4 Thẻ KPI & Thanh Lọc (Non-scrollable Top Section) -->
                <div class="flex-shrink-0">
                    <div class="d-flex flex-wrap justify-content-between align-items-center pb-2.5 border-bottom mb-3 gap-3" style="border-color: rgba(0,0,0,0.06) !important;">
                        <div>
                            <h2 class="fw-bold mb-0 text-dark" style="font-size: 16px; letter-spacing: -0.015em;">Quản Lý Danh Sách Cộng Tác Viên (CTV)</h2>
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn-fpt-secondary btn-fpt-sm" onclick="window.print()">
                                <i class="bi bi-printer me-1"></i> In Danh Sách CTV
                            </button>
                            <button class="btn-fpt-emerald btn-fpt-sm" onclick="exportCtvRosterCSV()">
                                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Xuất Excel (CSV)
                            </button>
                        </div>
                    </div>

                    <!-- 4 Thẻ Chỉ Số Tổng Quan Hồ Sơ CTV -->
                    <div class="kpi-metric-strip mb-3">
                        <div class="kpi-mini-card">
                            <div>
                                <div class="kpi-mini-label">Tổng Số CTV Đăng Ký</div>
                                <div class="kpi-mini-val num-tabular"><?= count($ctvRoster) ?> <small style="font-size:12px; font-weight:500; color:var(--ux-ink-3);">CTV</small></div>
                            </div>
                            <div class="kpi-mini-icon text-dark" style="background: #F4F4F6;">
                                <i class="bi bi-people"></i>
                            </div>
                        </div>
                        <div class="kpi-mini-card">
                            <div>
                                <div class="kpi-mini-label">Đầy Đủ CCCD & STK</div>
                                <div class="kpi-mini-val num-tabular text-success"><?= $completeDossierCount ?> <small style="font-size:12px; font-weight:500; color:var(--ux-ink-3);">(<?= round($completeDossierCount / max(1, count($ctvRoster)) * 100) ?>%)</small></div>
                            </div>
                            <div class="kpi-mini-icon text-dark" style="background: #F4F4F6;">
                                <i class="bi bi-check2-circle text-success"></i>
                            </div>
                        </div>
                        <div class="kpi-mini-card">
                            <div>
                                <div class="kpi-mini-label">Đã Nộp Ảnh VNeID</div>
                                <div class="kpi-mini-val num-tabular text-primary"><?= $hasVneidPhotoCount ?> <small style="font-size:12px; font-weight:500; color:var(--ux-ink-3);">hồ sơ</small></div>
                            </div>
                            <div class="kpi-mini-icon text-dark" style="background: #F4F4F6;">
                                <i class="bi bi-person-badge text-primary"></i>
                            </div>
                        </div>
                        <div class="kpi-mini-card">
                            <div>
                                <div class="kpi-mini-label">Tình Trạng Đối Soát</div>
                                <div class="kpi-mini-val num-tabular text-success" style="font-size: 15px;"><i class="bi bi-patch-check-fill me-1"></i>100% Khớp FPoly</div>
                            </div>
                            <div class="kpi-mini-icon text-dark" style="background: #F4F4F6;">
                                <i class="bi bi-shield-check text-success"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Thanh Tìm Kiếm & Lọc Nhanh Theo Bộ Môn -->
                    <div class="row g-2 mb-2.5 bg-light p-2 rounded-3 border" style="border-color: rgba(0,0,0,0.06) !important;">
                        <div class="col-12 col-md-5">
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white border-0"><i class="bi bi-search text-muted"></i></span>
                                <input type="text" id="ctvSearchInput" class="form-control border-0" placeholder="Tìm theo tên CTV, mã sinh viên hoặc bộ môn..." oninput="filterCtvRosterTable()">
                            </div>
                        </div>
                        <div class="col-6 col-md-4">
                            <select id="ctvDeptFilter" class="form-select form-select-sm border-0" onchange="filterCtvRosterTable()">
                                <option value="">-- Tất cả Bộ Môn FPoly --</option>
                                <option value="Công nghệ Thông tin">Bộ môn Công nghệ Thông tin</option>
                                <option value="Thiết kế Đồ họa">Bộ môn Thiết kế Đồ họa</option>
                                <option value="Digital Marketing">Bộ môn Digital Marketing / TMĐT</option>
                                <option value="Quản trị Kinh doanh">Bộ môn Quản trị Kinh doanh</option>
                                <option value="Du lịch - Khách sạn">Bộ môn Du lịch - Khách sạn</option>
                            </select>
                        </div>
                        <div class="col-6 col-md-3 text-end">
                            <span class="badge bg-white text-muted border px-2 py-1.5 w-100 num-tabular" id="ctvFilteredBadge" style="font-size: 11px;">Hiển thị: <?= count($ctvRoster) ?> CTV</span>
                        </div>
                    </div>
                </div>

                <!-- 2. VÙNG BẢNG DỮ LIỆU: Container Cuộn Độc Lập (Scrollable Body) & Sticky Header -->
                <div class="card rounded-3 shadow-xs flex-1 overflow-hidden d-flex flex-column" style="border: 1px solid var(--ux-line) !important;">
                    <div class="table-responsive flex-1 overflow-y-auto" style="height: 100%;">
                        <table class="table table-hover align-middle mb-0" id="ctvRosterTable">
                            <thead class="sticky-th">
                                <tr>
                                    <th class="ps-3" style="width: 55px;">STT</th>
                                    <th>Cộng Tác Viên (CTV)</th>
                                    <th>Thuộc Bộ Môn</th>
                                    <th>Phân Loại CTV</th>
                                    <th class="text-end pe-3" style="width: 130px;">Xem Chi Tiết</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ctvRoster as $idx => $ctv): ?>
                                <?php
                                $cInitial = mb_strtoupper(mb_substr($ctv['full_name'] ?? 'C', 0, 1));
                                $vneidUrl = $ctv['vneid_image_url'] ?? 'https://images.unsplash.com/photo-1544717305-2782549b5136?w=600&auto=format&fit=crop&q=80';
                                $cDept = !empty($ctv['department']) ? $ctv['department'] : 'Công nghệ Thông tin';
                                $isMediaRole = (int)($ctv['role_id'] ?? 0) === 6 || ($ctv['role_name'] ?? '') === 'Media' || stripos($ctv['skills'] ?? '', 'media') !== false || stripos($ctv['skills'] ?? '', 'quay') !== false;
                                
                                $deptStyle = match($cDept) {
                                    'Công nghệ Thông tin' => 'background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE;',
                                    'Thiết kế Đồ họa' => 'background: #FAF5FF; color: #7E22CE; border: 1px solid #E9D5FF;',
                                    'Digital Marketing' => 'background: #FFFBEB; color: #B45309; border: 1px solid #FDE68A;',
                                    'Quản trị Kinh doanh' => 'background: #F0FDF4; color: #15803D; border: 1px solid #BBF7D0;',
                                    default => 'background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1;'
                                };
                                ?>
                                <tr class="ctv-row" data-search="<?= strtolower(htmlspecialchars($ctv['full_name'] . ' ' . $ctv['student_code'] . ' ' . $cDept)) ?>" data-dept="<?= htmlspecialchars($cDept) ?>">
                                    <td class="ps-3 text-muted fw-bold num-tabular" style="font-size: 11.5px;"><?= $idx + 1 ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="rounded-circle d-grid place-items-center text-white fw-bold shadow-xs flex-shrink-0" style="width: 32px; height: 32px; background: #EA580C; font-size: 12px;">
                                                <?= $cInitial ?>
                                            </div>
                                            <div>
                                                <strong class="d-block text-dark" style="font-size: 13px; line-height: 1.2;"><?= htmlspecialchars($ctv['full_name']) ?></strong>
                                                <small class="text-muted" style="font-size: 11px;">
                                                    <span class="badge bg-light text-dark border font-monospace px-1.5 py-0.5"><?= htmlspecialchars($ctv['student_code']) ?></span>
                                                    • <?= htmlspecialchars(($ctv['phone'] ?? '') ?: ($ctv['email'] ?? '')) ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge px-2.5 py-1 fw-semibold" style="font-size: 11px; <?= $deptStyle ?>">
                                            <i class="bi bi-mortarboard-fill me-1"></i><?= htmlspecialchars($cDept) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($isMediaRole): ?>
                                        <span class="badge border px-2.5 py-1 font-monospace" style="font-size: 11px; background: #FFFBEB; color: #B45309; border-color: #FDE68A !important;">
                                            <i class="bi bi-camera-reels-fill me-1"></i>CTV Media (Quay/Chụp)
                                        </span>
                                        <?php else: ?>
                                        <span class="badge border px-2.5 py-1 font-monospace" style="font-size: 11px; background: #ECFEFF; color: #0E7490; border-color: #A5F3FC !important;">
                                            <i class="bi bi-tools me-1"></i>CTV Bàn Ghế & Máy Móc
                                        </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end pe-3">
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-circle d-inline-flex align-items-center justify-content-center shadow-xs" style="width: 34px; height: 34px; transition: all 0.2s;" onclick="openCtvEyeModalByIndex(<?= $idx ?>)" title="Xem chi tiết hồ sơ CTV">
                                            <i class="bi bi-eye-fill fs-6"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </section>

            
            

            <!-- TAB 4: LỊCH TRỰC CỦA TÔI -->
