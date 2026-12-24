            <section class="spa-panel" id="panelAccounting" style="display:none !important;">
                <!-- 1. VÙNG CỐ ĐỊNH: Tiêu đề, Widget AI & Bộ Lọc Trạng Thái (Non-scrollable Top Section) -->
                <div class="flex-shrink-0">
                    <div class="d-flex flex-wrap justify-content-between align-items-center pb-2.5 border-bottom mb-2.5 gap-2" style="border-color: var(--color-border) !important;">
                        <div class="d-flex align-items-center gap-2">
                            <span class="pm-icon-tile"><i class="bi bi-receipt"></i></span>
                            <h2 class="fw-bold mb-0 text-dark" style="font-size: 16px; letter-spacing: -0.015em;">Quyết Toán Thù Lao CTV</h2>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="pm-btn-icon" onclick="window.print()" title="In bảng quyết toán">
                                <i class="bi bi-printer"></i><span>In</span>
                            </button>
                            <button type="button" class="pm-btn-icon is-obsidian" onclick="exportAccountingCSV()" title="Xuất Excel (CSV)">
                                <i class="bi bi-file-earmark-excel"></i><span>Xuất CSV</span>
                            </button>
                        </div>
                    </div>

                    <!-- AI Accounting Auditor Compact Box -->
                    <div class="ai-audit-banner pm-box-muted mb-2.5 d-flex flex-wrap align-items-center justify-content-between gap-2 p-2.5">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <span class="pm-icon-tile is-success"><i class="bi bi-shield-check"></i></span>
                            <span class="pm-chip"><i class="bi bi-files"></i><?= count($accountingList) ?> hồ sơ</span>
                            <span class="pm-chip is-accent"><i class="bi bi-wallet2"></i><?= number_format(count($accountingList) * 150000) ?> đ</span>
                            <span class="pm-chip"><i class="bi bi-person-vcard"></i>Khớp VNeID</span>
                        </div>
                        <button type="button" class="pm-btn-icon" onclick="runAiAccountingAudit()" title="AI quét bất thường hồ sơ">
                            <i class="bi bi-stars" style="color: var(--color-primary);"></i><span>Quét bất thường</span>
                        </button>
                    </div>

                    <!-- Thanh Tìm Kiếm & Lọc Nhanh -->
                    <div class="pm-box p-2 mb-2.5 d-flex flex-wrap align-items-center gap-2">
                        <div class="input-group input-group-sm flex-1" style="min-width: 220px;">
                            <span class="input-group-text bg-transparent border-0"><i class="bi bi-search text-muted"></i></span>
                            <input type="text" id="accountingSearchInput" class="form-control border-0 bg-transparent" placeholder="Tìm CTV, MSSV, CCCD, sự kiện..." oninput="filterAccountingTable()">
                        </div>
                        <select id="accountingStatusFilter" class="form-select form-select-sm" style="width: 210px; border-color: var(--color-border);" onchange="filterAccountingTable()">
                            <option value="">Tất cả trạng thái</option>
                            <option value="Pending">Chờ GV Nghiệm Thu</option>
                            <option value="Approved">Chờ Trường Ký Duyệt</option>
                            <option value="Paid">Đã Chi Trả</option>
                        </select>
                        <span class="pm-chip num-tabular" id="accountingFilteredCount"><i class="bi bi-list-check"></i><?= count($accountingList) ?> hồ sơ</span>
                    </div>
                </div>

                <!-- 2. VÙNG BẢNG DỮ LIỆU: Container Cuộn Độc Lập (Scrollable Body) & Sticky Header -->
                <div class="card rounded-3 shadow-xs flex-1 overflow-hidden d-flex flex-column" style="border: 1px solid var(--ux-line) !important;">
                    <div class="table-responsive flex-1 overflow-y-auto" style="height: 100%;">
                                                <table class="table table-hover align-middle mb-0" style="font-size: 12.5px;">
                            <thead class="sticky-th">
                                <tr>
                                    <th style="width: 42px;" class="ps-3 text-center">#</th>
                                    <th style="min-width: 190px;">Cộng Tác Viên</th>
                                    <th style="min-width: 280px;">Ca Trực & Sự Kiện</th>
                                    <th style="width: 140px;">Thù Lao</th>
                                    <th style="width: 160px;">Trạng Thái</th>
                                    <th class="text-end pe-3" style="width: 180px;">Thao Tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($accountingList)): ?>
                                <tr>
                                    <td colspan="6" class="text-center py-4 text-muted">Chưa có hồ sơ nghiệm thu nào trong kỳ.</td>
                                </tr>
                                <?php else: ?>
                                <?php foreach ($accountingList as $idx => $acc): ?>
                                <?php
                                $accCtvType = $acc['ctv_type'] ?? 'FACILITY';
                                $isMedia = ($accCtvType === 'MEDIA') || !empty($acc['proof_drive_url']) || stripos($acc['shift_name'], 'media') !== false;
                                ?>
                                <tr id="accRow_<?= $acc['assignment_id'] ?>" data-search="<?= strtolower(htmlspecialchars($acc['full_name'] . ' ' . $acc['student_code'] . ' ' . ($acc['id_card_number'] ?? '') . ' ' . ($acc['bank_account_number'] ?? '') . ' ' . $acc['shift_name'] . ' ' . $acc['event_title'])) ?>">
                                    <td class="text-muted fw-semibold num-tabular ps-3 text-center" style="font-size: 11px;"><?= $idx + 1 ?></td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2.5">
                                            <div class="rounded-circle d-grid place-items-center text-white fw-bold shadow-2xs flex-shrink-0" style="width: 32px; height: 32px; background: #EA580C; font-size: 12px;">
                                                <?= mb_strtoupper(mb_substr($acc['full_name'], 0, 1)) ?>
                                            </div>
                                            <div class="text-nowrap overflow-hidden">
                                                <strong class="text-dark d-block text-truncate" style="font-size: 13px; font-weight: 600; max-width: 160px;" title="<?= htmlspecialchars($acc['full_name']) ?>"><?= htmlspecialchars($acc['full_name']) ?></strong>
                                                <div class="d-flex align-items-center gap-1.5 mt-0.5 text-muted" style="font-size: 11px;">
                                                    <span class="badge bg-light text-secondary border font-monospace px-1.5 py-0.5" style="font-size: 9.5px;"><?= htmlspecialchars($acc['student_code']) ?></span>
                                                    <span class="text-truncate" style="max-width: 100px;"><?= htmlspecialchars($acc['user_department'] ?? 'CNTT') ?></span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1.5 mb-0.5 flex-wrap">
                                            <span class="fw-semibold text-dark text-truncate" style="font-size: 13px; max-width: 250px;" title="<?= htmlspecialchars($acc['shift_name']) ?>"><?= htmlspecialchars($acc['shift_name']) ?></span>
                                            <?php if ($isMedia): ?>
                                            <span class="badge rounded-pill px-2 py-0.5" style="background: #FEF3C7; color: #D97706; border: 1px solid #FDE68A; font-size: 10px; font-weight: 600;">Media</span>
                                            <?php else: ?>
                                            <span class="badge rounded-pill px-2 py-0.5" style="background: #E0F2FE; color: #0284C7; border: 1px solid #BAE6FD; font-size: 10px; font-weight: 600;">Kỹ thuật</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-muted d-flex align-items-center gap-1.5" style="font-size: 11.5px;">
                                            <span class="num-tabular fw-medium" style="color: #64748B;"><i class="bi bi-clock me-1" style="font-size: 10.5px;"></i><?= substr($acc['start_time'], 11, 5) ?> - <?= substr($acc['end_time'], 11, 5) ?></span>
                                            <span style="opacity: 0.5;">•</span>
                                            <span class="text-truncate text-secondary" style="max-width: 230px;" title="<?= htmlspecialchars($acc['event_title']) ?>"><?= htmlspecialchars($acc['event_title']) ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-dark num-tabular" style="font-size: 14px; letter-spacing: -0.01em;">
                                            <?= number_format((int)$acc['remuneration_amount']) ?> đ
                                        </div>
                                        <small class="text-muted text-nowrap d-block" style="font-size: 11px;">+<?= $acc['points'] ?> điểm rèn luyện</small>
                                    </td>
                                    <td>
                                        <div id="accVerificationCol_<?= $acc['assignment_id'] ?>">
                                            <?php if (!empty($acc['lecturer_verified']) && $acc['lecturer_verified'] == 1): ?>
                                                <?php if (($acc['school_status'] ?? '') === 'Signed_Paid'): ?>
                                                    <span class="badge rounded-pill px-2.5 py-1 text-nowrap d-inline-flex align-items-center gap-1" style="background: #ECFDF5; color: #059669; border: 1px solid #A7F3D0; font-size: 11px; font-weight: 500;">
                                                        <i class="bi bi-check-circle-fill"></i> Đã chuyển tiền
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge rounded-pill px-2.5 py-1 text-nowrap d-inline-flex align-items-center gap-1" style="background: #EFF6FF; color: #2563EB; border: 1px solid #BFDBFE; font-size: 11px; font-weight: 500;">
                                                        <i class="bi bi-hourglass-split"></i> Chờ ký duyệt
                                                    </span>
                                                <?php endif; ?>
                                                <?php if (!empty($acc['lecturer_name'])): ?>
                                                    <div class="text-muted text-truncate mt-0.5" style="font-size: 10.5px; max-width: 155px;" title="Người duyệt: <?= htmlspecialchars($acc['lecturer_name']) ?>">
                                                        Duyệt: <?= htmlspecialchars($acc['lecturer_name']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            <?php elseif (($acc['accounting_status'] ?? '') === 'Revision_Required'): ?>
                                                <span class="badge rounded-pill px-2.5 py-1 text-nowrap d-inline-flex align-items-center gap-1" style="background: #EFF6FF; color: #1D4ED8; border: 1px solid #BFDBFE; font-size: 11px; font-weight: 500;">
                                                    <i class="bi bi-arrow-repeat"></i> Cần bổ sung
                                                </span>
                                            <?php else: ?>
                                                <span class="badge rounded-pill px-2.5 py-1 text-nowrap d-inline-flex align-items-center gap-1" style="background: #FFFBEB; color: #D97706; border: 1px solid #FDE68A; font-size: 11px; font-weight: 500;">
                                                    <i class="bi bi-clock"></i> Chờ duyệt
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <span id="accStatusBadge_<?= $acc['assignment_id'] ?>" style="display:none;"><?= htmlspecialchars($acc['accounting_status'] ?? 'Pending') ?></span>
                                    </td>
                                    <td class="text-end pe-3">
                                        <div class="d-flex align-items-center justify-content-end gap-1.5 flex-nowrap" id="accActionBtns_<?= $acc['assignment_id'] ?>">
                                            <button type="button" class="btn btn-sm btn-fpt-secondary rounded-pill px-2.5 py-1 shadow-2xs fw-medium d-inline-flex align-items-center gap-1" onclick="openAccountingDetailModal(<?= $acc['assignment_id'] ?>)" title="Xem chi tiết hồ sơ & STK">
                                                <i class="bi bi-eye text-primary" style="font-size: 11px;"></i>
                                                <span style="font-size: 11px;">Chi Tiết</span>
                                            </button>
                                            <button type="button" class="btn btn-sm btn-fpt-secondary rounded-pill px-2.5 py-1 shadow-2xs fw-medium d-inline-flex align-items-center gap-1" onclick="openContractModal(<?= $acc['assignment_id'] ?>)" title="Xem Hợp đồng điện tử">
                                                <i class="bi bi-file-earmark-text text-warning" style="font-size: 11px;"></i>
                                                <span style="font-size: 11px;">Hợp Đồng</span>
                                            </button>
                                            <?php if ((empty($acc['lecturer_verified']) || $acc['lecturer_verified'] == 0) && $perms['canVerifyLecturer']): ?>
                                            <button type="button" class="btn btn-sm btn-fpt-emerald rounded-pill px-2.5 py-1 shadow-xs fw-semibold d-inline-flex align-items-center gap-1 text-white" onclick="openFacilityProofModal(<?= $acc['assignment_id'] ?>)" title="Giảng viên duyệt nghiệm thu">
                                                <i class="bi bi-check-lg" style="font-size: 11px;"></i>
                                                <span style="font-size: 11px;">Duyệt</span>
                                            </button>
                                            <?php elseif (!empty($acc['lecturer_verified']) && $acc['lecturer_verified'] == 1 && ($acc['school_status'] ?? '') !== 'Signed_Paid' && ($perms['canSubmitSchoolSigning'] || $perms['canApproveAccounting'])): ?>
                                            <button type="button" class="btn btn-sm btn-fpt-primary rounded-pill px-2.5 py-1 shadow-xs fw-semibold d-inline-flex align-items-center gap-1 text-white" onclick="submitToSchool(<?= $acc['assignment_id'] ?>)" title="Trình Nhà trường ký duyệt">
                                                <i class="bi bi-send" style="font-size: 11px;"></i>
                                                <span style="font-size: 11px;">Trình Ký</span>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            
            

            <!-- TAB 3: QUẢN LÝ HỒ SƠ CTV (RÚT GỌN CHỈ HIỆN TÊN + BỘ MÔN, XEM CHI TIẾT QUA ICON CON MẮT) -->
            <?php
            $ctvRoster = array_values(array_filter($allUsers, function($u) {
                return ($u['role_name'] ?? '') === 'Student' || (int)($u['role_id'] ?? 0) === 4 || (int)($u['role_id'] ?? 0) === 6 || ($u['role_name'] ?? '') === 'Media';
            }));
            if (empty($ctvRoster)) { $ctvRoster = $allUsers; }
            $completeDossierCount = count(array_filter($ctvRoster, fn($c) => !empty($c['id_card_number']) && !empty($c['bank_account_number'])));
            $hasVneidPhotoCount = count(array_filter($ctvRoster, fn($c) => !empty($c['vneid_image_url'])));
            ?>
