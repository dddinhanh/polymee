            <section class="spa-panel fade-in-up" id="panelStudentPayrollProfile" style="display:none !important; flex-direction: column;">
                <?php if ($perms['canViewCtvProfiles']): ?>
                <!-- Top Header Bar -->
                <div class="d-flex flex-wrap justify-content-between align-items-center pb-2.5 mb-2.5 border-bottom gap-2 flex-shrink-0" style="border-color: rgba(0,0,0,0.06) !important;">
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <h2 class="fw-bold mb-0 text-dark" style="font-size: 16px; letter-spacing: -0.015em;">
                            <?= !empty($perms['canViewLecturersByDept']) ? 'Nhân Sự (CTV &amp; Giảng Viên Theo Bộ Môn)' : 'Quản Lý Danh Sách Cộng Tác Viên (CTV)' ?>
                        </h2>
                        <?php if (!empty($perms['canViewLecturersByDept'])): ?>
                        <div class="btn-group btn-group-sm" role="tablist" aria-label="Chuyển danh bạ nhân sự">
                            <button type="button" class="btn btn-dark active" id="btnDirTabCtv" onclick="switchDirectoryTab('ctv')">
                                Cộng tác viên (<?= count($ctvRoster) ?>)
                            </button>
                            <button type="button" class="btn btn-outline-secondary" id="btnDirTabLect" onclick="switchDirectoryTab('lecturers')">
                                Giảng viên theo Bộ môn (<?= count($lecturersByDept ?? []) ?>)
                            </button>
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-light border d-inline-flex align-items-center gap-1.5" onclick="window.print()" style="border-radius: 8px; font-size: 12.5px;">
                            <i class="bi bi-printer"></i> In danh sách
                        </button>
                        <button type="button" class="btn btn-sm text-white d-inline-flex align-items-center gap-1.5 fw-semibold" onclick="exportCtvRosterCSV()" style="background: #6D28D9; border-color: #6D28D9; border-radius: 8px; font-size: 12.5px;">
                            <i class="bi bi-download"></i> Xuất Excel (CSV)
                        </button>
                    </div>
                </div>

                <!-- TAB 1: DANH SÁCH CTV (MASTER-DETAIL LƯỚT DỌC) -->
                <div id="dirPaneCtv" class="sub-pro-shell">
                    <!-- CỘT TRÁI: 4 KPI CARDS + BỘ LỌC + DANH SÁCH LƯỚT -->
                    <div class="sub-pro-left">
                        <div class="sub-pro-kpi-grid">
                            <div class="sub-pro-kpi-card">
                                <div class="sub-pro-kpi-icon" style="background: #F3E8FF; color: #6D28D9;">
                                    <i class="bi bi-person"></i>
                                </div>
                                <div>
                                    <div class="sub-pro-kpi-val num-tabular"><?= count($ctvRoster) ?></div>
                                    <div class="sub-pro-kpi-lbl">Tổng CTV đăng ký</div>
                                </div>
                            </div>
                            <div class="sub-pro-kpi-card">
                                <div class="sub-pro-kpi-icon" style="background: #DCFCE7; color: #16A34A;">
                                    <i class="bi bi-check-circle"></i>
                                </div>
                                <div>
                                    <div class="sub-pro-kpi-val num-tabular"><?= $completeDossierCount ?></div>
                                    <div class="sub-pro-kpi-lbl">Đủ CCCD &amp; STK (<?= round($completeDossierCount / max(1, count($ctvRoster)) * 100) ?>%)</div>
                                </div>
                            </div>
                            <div class="sub-pro-kpi-card">
                                <div class="sub-pro-kpi-icon" style="background: #DBEAFE; color: #2563EB;">
                                    <i class="bi bi-person-vcard"></i>
                                </div>
                                <div>
                                    <div class="sub-pro-kpi-val num-tabular"><?= $hasVneidPhotoCount ?></div>
                                    <div class="sub-pro-kpi-lbl">Đã nộp ảnh VNeID</div>
                                </div>
                            </div>
                            <div class="sub-pro-kpi-card">
                                <div class="sub-pro-kpi-icon" style="background: #E0E7FF; color: #4338CA;">
                                    <i class="bi bi-shield-check"></i>
                                </div>
                                <div>
                                    <div class="sub-pro-kpi-val num-tabular">100%</div>
                                    <div class="sub-pro-kpi-lbl">Khớp FPoly</div>
                                </div>
                            </div>
                        </div>

                        <!-- Card Danh Sách CTV Lướt Dọc -->
                        <div class="sub-pro-table-card">
                            <div class="row g-2 mb-2.5 flex-shrink-0 align-items-center">
                                <div class="col-12 col-md-5">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                        <input type="text" id="ctvSearchInput" class="form-control form-control-sm border-start-0 ps-0" placeholder="Tìm theo tên CTV, mã sinh viên..." oninput="filterCtvRosterTable()">
                                    </div>
                                </div>
                                <div class="col-6 col-md-4">
                                    <select id="ctvDeptFilter" class="form-select form-select-sm" onchange="filterCtvRosterTable()">
                                        <option value="">Tất cả bộ môn</option>
                                        <option value="Công nghệ Thông tin">Công nghệ Thông tin</option>
                                        <option value="Ứng dụng Phần mềm">Ứng dụng Phần mềm</option>
                                        <option value="Lập trình Web">Lập trình Web</option>
                                        <option value="Thiết kế Đồ họa">Thiết kế Đồ họa</option>
                                        <option value="Digital Marketing">Digital Marketing</option>
                                        <option value="Truyền thông & Đa phương tiện">Truyền thông &amp; Đa phương tiện</option>
                                        <option value="Quản trị Kinh doanh">Quản trị Kinh doanh</option>
                                    </select>
                                </div>
                                <div class="col-6 col-md-3">
                                    <select id="ctvRoleTypeFilter" class="form-select form-select-sm" onchange="filterCtvRosterTable()">
                                        <option value="">Tất cả phân loại</option>
                                        <option value="media">CTV Media</option>
                                        <option value="logistics">CTV Hậu Cần</option>
                                    </select>
                                </div>
                            </div>

                            <div class="table-responsive flex-1 overflow-y-auto overflow-x-hidden" style="min-height: 0;">
                                <table class="sub-pro-table align-middle" id="ctvRosterTable">
                                    <thead class="sticky-th">
                                        <tr>
                                            <th style="width: 42px;">#</th>
                                            <th style="width: 31%;">Cộng tác viên (CTV)</th>
                                            <th style="width: 24%;">Thuộc bộ môn</th>
                                            <th style="width: 19%;">Phân loại CTV</th>
                                            <th style="width: 15%;">Hồ sơ</th>
                                            <th class="text-end" style="width: 48px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($ctvRoster as $idx => $ctv): ?>
                                        <?php
                                        $cInitial = mb_strtoupper(mb_substr($ctv['full_name'] ?? 'C', 0, 1));
                                        $cDept = !empty($ctv['department']) ? $ctv['department'] : 'Công nghệ Thông tin';
                                        $isMediaRole = (int)($ctv['role_id'] ?? 0) === 6 || ($ctv['role_name'] ?? '') === 'Media' || stripos($ctv['skills'] ?? '', 'media') !== false || stripos($ctv['skills'] ?? '', 'quay') !== false;
                                        $isComplete = !empty($ctv['is_profile_complete']);
                                        $deptStyle = match(true) {
                                            str_contains($cDept, 'Thiết kế') || str_contains($cDept, 'Đa phương tiện') => 'background: #FAF5FF; color: #7E22CE;',
                                            str_contains($cDept, 'Marketing') => 'background: #FFFBEB; color: #B45309;',
                                            str_contains($cDept, 'Kinh doanh') || str_contains($cDept, 'Kinh tế') => 'background: #F0FDF4; color: #15803D;',
                                            str_contains($cDept, 'Web') => 'background: #ECFEFF; color: #0E7490;',
                                            str_contains($cDept, 'Phần mềm') => 'background: #EEF2FF; color: #4338CA;',
                                            str_contains($cDept, 'Du lịch') => 'background: #FFF1F2; color: #BE123C;',
                                            default => 'background: #EFF6FF; color: #1D4ED8;'
                                        };
                                        ?>
                                        <tr class="ctv-row <?= $idx === 0 ? 'is-selected' : '' ?>"
                                            data-ctv-idx="<?= $idx ?>"
                                            data-search="<?= strtolower(htmlspecialchars(($ctv['full_name'] ?? '') . ' ' . ($ctv['student_code'] ?? '') . ' ' . $cDept)) ?>"
                                            data-dept="<?= htmlspecialchars($cDept) ?>"
                                            data-roletype="<?= $isMediaRole ? 'media' : 'logistics' ?>"
                                            onclick="selectCtvInspectorRow(<?= $idx ?>)">
                                            <td class="text-muted fw-semibold num-tabular"><?= $idx + 1 ?></td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2.5 min-w-0 overflow-hidden">
                                                    <div class="rounded-circle d-grid place-items-center fw-bold flex-shrink-0" style="width: 32px; height: 32px; background: #F1F5F9; border: 1px solid #E2E8F0; color: #334155; font-size: 12px;">
                                                        <?= $cInitial ?>
                                                    </div>
                                                    <div class="min-w-0 flex-1 overflow-hidden">
                                                        <div class="fw-semibold text-dark text-truncate" style="font-size: 13px;" title="<?= htmlspecialchars($ctv['full_name'] ?? '') ?>"><?= htmlspecialchars($ctv['full_name'] ?? '') ?></div>
                                                        <div class="text-muted font-monospace text-truncate" style="font-size: 11px;">
                                                            <?= htmlspecialchars($ctv['student_code'] ?? '') ?> • <?= htmlspecialchars(($ctv['phone'] ?? '') ?: ($ctv['email'] ?? '')) ?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge rounded-pill px-2.5 py-1 fw-medium text-truncate d-inline-block" style="max-width: 100%; font-size: 11px; <?= $deptStyle ?>">
                                                    <i class="bi bi-mortarboard-fill me-1"></i><?= htmlspecialchars($cDept) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php if ($isMediaRole): ?>
                                                <span class="badge rounded-pill px-2.5 py-1 fw-medium" style="font-size: 11px; background: #FEF3C7; color: #B45309;">
                                                    <i class="bi bi-camera-reels-fill me-1"></i>CTV Media
                                                </span>
                                                <?php else: ?>
                                                <span class="badge rounded-pill px-2.5 py-1 fw-medium" style="font-size: 11px; background: #ECFEFF; color: #0E7490;">
                                                    <i class="bi bi-tools me-1"></i>CTV Hậu Cần
                                                </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($isComplete): ?>
                                                <span class="badge rounded-pill px-2 py-1" style="font-size: 11px; background: #ECFDF5; color: #059669;">
                                                    <i class="bi bi-check-circle me-1"></i>Đầy đủ
                                                </span>
                                                <?php else: ?>
                                                <span class="badge rounded-pill px-2 py-1" style="font-size: 11px; background: #FFF1F2; color: #BE123C;">
                                                    <i class="bi bi-exclamation-circle me-1"></i>Thiếu hồ sơ
                                                </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end">
                                                <button type="button" class="btn btn-sm p-1 border-0 bg-transparent text-muted" onclick="event.stopPropagation(); openCtvEyeModalByIndex(<?= $idx ?>)" title="Xem đầy đủ hồ sơ & VNeID">
                                                    <i class="bi bi-three-dots"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="pt-2 mt-2 border-top d-flex align-items-center justify-content-between flex-shrink-0" style="border-color: #F1F5F9 !important;">
                                <span class="text-muted num-tabular" id="ctvFilteredBadge" style="font-size: 12px;">Hiển thị <?= count($ctvRoster) ?> / <?= count($ctvRoster) ?> CTV (lướt xuống để xem thêm)</span>
                            </div>
                        </div>
                    </div>

                    <!-- CỘT PHẢI: CHI TIẾT CTV INSPECTOR -->
                    <aside class="sub-pro-inspector" id="ctvInspectorPanel">
                        <div class="d-flex align-items-center justify-content-between px-3.5 py-2.5 border-bottom flex-shrink-0" style="border-color: #E2E8F0 !important;">
                            <h6 class="fw-bold text-dark mb-0" style="font-size: 14.5px;">Chi tiết CTV</h6>
                            <button type="button" class="btn btn-sm btn-light border-0 p-1 rounded-2 text-muted" onclick="document.getElementById('ctvInspectorPanel')?.classList.add('is-closed')" title="Thu gọn">
                                <i class="bi bi-x-lg" style="font-size: 12px;"></i>
                            </button>
                        </div>
                        <div class="flex-1 overflow-y-auto p-3.5" id="ctvInspectorContent" style="min-height: 0;">
                            <!-- Rendered dynamically by selectCtvInspectorRow() -->
                        </div>
                    </aside>
                </div><!-- /#dirPaneCtv -->

                    <?php if (!empty($perms['canViewLecturersByDept'])): ?>
                    <!-- TAB 2: DANH BẠ GIẢNG VIÊN THEO BỘ MÔN (CHỈ STAFF & ADMIN) -->
                    <div id="dirPaneLecturers" class="d-none flex-1 overflow-hidden d-flex flex-column" style="min-height: 0;">
                        <div class="card rounded-3 shadow-xs overflow-hidden flex-1 d-flex flex-column" style="border: 1px solid var(--ux-line) !important; min-height: 0;">
                            <div class="p-3 bg-light border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2 flex-shrink-0">
                                <div class="fw-semibold text-dark" style="font-size: 13px;">Danh bạ Giảng viên phân theo Bộ môn công tác</div>
                                <select id="lectDeptFilter" class="form-select form-select-sm" style="max-width: 240px;" onchange="filterLecturerDeptTable()">
                                    <option value="">-- Tất cả Bộ môn --</option>
                                    <?php
                                    $deptOptions = array_unique(array_map(static fn($l) => $l['department'] ?? 'Chưa phân bộ môn', $lecturersByDept ?? []));
                                    foreach ($deptOptions as $dOpt):
                                    ?>
                                    <option value="<?= htmlspecialchars($dOpt) ?>"><?= htmlspecialchars($dOpt) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="table-responsive flex-1 overflow-y-auto" style="min-height: 0;">
                                <table class="table table-hover align-middle mb-0" id="lecturerDeptTable">
                                    <thead>
                                        <tr>
                                            <th class="ps-3">Mã GV</th>
                                            <th>Giảng viên</th>
                                            <th>Bộ môn công tác</th>
                                            <th>Liên hệ</th>
                                            <th class="text-end pe-3">Sự kiện phụ trách</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($lecturersByDept ?? [] as $lect): ?>
                                        <tr class="lect-row" data-dept="<?= htmlspecialchars($lect['department'] ?? '') ?>">
                                            <td class="ps-3 font-monospace fw-semibold" style="font-size: 12px;"><?= htmlspecialchars($lect['student_code'] ?? '') ?></td>
                                            <td>
                                                <div class="fw-semibold text-dark" style="font-size: 13px;"><?= htmlspecialchars($lect['full_name'] ?? '') ?></div>
                                                <div class="text-muted" style="font-size: 11.5px;"><?= htmlspecialchars($lect['skills'] ?? '') ?></div>
                                            </td>
                                            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($lect['department'] ?? '') ?></span></td>
                                            <td style="font-size: 12.5px;">
                                                <div><?= htmlspecialchars($lect['phone'] ?? 'Chưa cập nhật') ?></div>
                                                <div class="text-muted" style="font-size: 11px;"><?= htmlspecialchars($lect['email'] ?? '') ?></div>
                                            </td>
                                            <td class="text-end pe-3 num-tabular fw-bold"><?= (int)($lect['event_count'] ?? 0) ?> sự kiện</td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                <?php endif; ?>
            </section>
