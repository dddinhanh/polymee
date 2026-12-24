<?php
$myUid = (int)($currentUser['id'] ?? 0);
$isVerifier = !empty($perms['canVerifyLecturer']);
$allRows = $accountingList ?? [];
$myShiftRows = $isVerifier
    ? $allRows
    : array_values(array_filter($allRows, static fn($r) => (int)($r['user_id'] ?? 0) === $myUid));

$kpiTotal = count($myShiftRows);
$kpiVerified = 0;
$kpiWaitingReview = 0;
$kpiUnsubmitted = 0;
foreach ($myShiftRows as $r) {
    $rProof = trim((string)(($r['proof_drive_url'] ?? '') ?: ($r['proof_image_url'] ?? '')));
    if ((int)($r['lecturer_verified'] ?? 0) === 1) {
        $kpiVerified++;
    } elseif ($rProof !== '') {
        $kpiWaitingReview++;
    } else {
        $kpiUnsubmitted++;
    }
}
$kpiTotalPay = array_reduce($myShiftRows, static fn($sum, $r) => $sum + (int)($r['remuneration_amount'] ?? 150000), 0);
$firstRow = $myShiftRows[0] ?? null;
?>
            <section class="spa-panel" id="panelMyShifts" style="display:none !important;">
                <script>
                    window.POLYMEE_MY_SHIFTS_DATA = <?= json_encode([
                        'rows' => $myShiftRows,
                        'isVerifier' => $isVerifier,
                    ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                </script>

                <!-- 4 Bento KPI Cards từ dữ liệu thực tế -->
                <div class="row g-2.5 mb-2 flex-shrink-0">
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="saas-card saas-kpi-card p-2.5 d-flex align-items-center gap-2.5">
                            <div class="saas-kpi-icon" style="background:#F4F4F5; color:#1D1D1F;">
                                <i class="bi bi-calendar3 fs-5"></i>
                            </div>
                            <div>
                                <div class="saas-kpi-val num-tabular"><?= $kpiTotal ?></div>
                                <div class="saas-kpi-title">Ca trực</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="saas-card saas-kpi-card p-2.5 d-flex align-items-center gap-2.5">
                            <div class="saas-kpi-icon">
                                <i class="bi bi-layers fs-5"></i>
                            </div>
                            <div>
                                <div class="saas-kpi-val num-tabular"><?= $kpiWaitingReview ?></div>
                                <div class="saas-kpi-title">Chờ nghiệm thu</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="saas-card saas-kpi-card p-2.5 d-flex align-items-center gap-2.5">
                            <div class="saas-kpi-icon">
                                <i class="bi bi-check2-circle fs-5"></i>
                            </div>
                            <div>
                                <div class="saas-kpi-val num-tabular"><?= $kpiVerified ?></div>
                                <div class="saas-kpi-title">Đã hoàn thành</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="saas-card saas-kpi-card p-2.5 d-flex align-items-center gap-2.5">
                            <div class="saas-kpi-icon">
                                <i class="bi bi-wallet2 fs-5"></i>
                            </div>
                            <div>
                                <div class="saas-kpi-val num-tabular"><?= number_format($kpiTotalPay, 0, ',', '.') ?> đ</div>
                                <div class="saas-kpi-title">Thù lao</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bố Cục Split View: Bảng Danh Sách Công Việc + Drawer Chi Tiết Nghiệm Thu Bên Phải -->
                <div class="my-shifts-split-layout flex-1 min-h-0">

                    <!-- Bảng Danh Sách Bên Trái -->
                    <div class="my-shifts-main-view">
                        <!-- Filter Tabs & Toolbar -->
                        <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-2">
                            <div class="pm-underline-filter-bar" id="myShiftsFilterTabs">
                                <button type="button" class="cal-view-btn active" onclick="filterMyShifts('all', this)">
                                    <span>Tất cả</span><span class="pm-tab-count num-tabular"><?= $kpiTotal ?></span>
                                </button>
                                <button type="button" class="cal-view-btn" onclick="filterMyShifts('upcoming', this)">
                                    <span>Chưa nộp</span><span class="pm-tab-count num-tabular"><?= $kpiUnsubmitted ?></span>
                                </button>
                                <button type="button" class="cal-view-btn" onclick="filterMyShifts('pending', this)">
                                    <span>Chờ nghiệm thu</span><span class="badge rounded-pill bg-warning text-dark ms-1 num-tabular" style="font-size: 10px;"><?= $kpiWaitingReview ?></span>
                                </button>
                                <button type="button" class="cal-view-btn" onclick="filterMyShifts('completed', this)">
                                    <span>Đã hoàn thành</span><span class="pm-tab-count num-tabular"><?= $kpiVerified ?></span>
                                </button>
                            </div>
                        </div>

                        <!-- Bảng Công Việc -->
                        <div class="card rounded-3 shadow-xs flex-1 overflow-hidden d-flex flex-column" style="border: 1px solid #E2E8F0 !important;">
                            <div class="table-responsive flex-1 overflow-y-auto">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="sticky-th" style="background: #F8FAFC; border-bottom: 1px solid #E2E8F0;">
                                        <tr style="font-size: 12px; color: #475569;">
                                            <th style="padding: 8px 12px;">Thời gian</th>
                                            <th>Công việc</th>
                                            <th>Địa điểm</th>
                                            <th>Minh chứng</th>
                                            <th>Trạng thái</th>
                                        </tr>
                                    </thead>
                                    <tbody id="myShiftsTableBody">
                                        <?php if (empty($myShiftRows)): ?>
                                        <tr>
                                            <td colspan="5" class="text-center text-muted py-5" style="font-size: 13px;">
                                                Chưa có ca trực nào được phân công. Hãy vào mục <strong>Sự kiện &amp; Việc mới</strong> để đăng ký ca phù hợp.
                                            </td>
                                        </tr>
                                        <?php else: ?>
                                        <?php foreach ($myShiftRows as $idx => $row):
                                            $aid = (int)($row['assignment_id'] ?? $row['id'] ?? 0);
                                            $stStart = (string)($row['shift_start'] ?? $row['start_time'] ?? '');
                                            $stEnd = (string)($row['shift_end'] ?? $row['end_time'] ?? '');
                                            $timeRange = ($stStart && $stEnd) ? (substr($stStart, 11, 5) . ' – ' . substr($stEnd, 11, 5)) : '—';
                                            $dateStr = $stStart ? date('d/m/Y', strtotime($stStart)) : '—';
                                            $proofUrl = trim((string)($row['proof_drive_url'] ?: ($row['proof_image_url'] ?? '')));
                                            $isVerified = (int)($row['lecturer_verified'] ?? 0) === 1;
                                            $rowStatusCat = $isVerified ? 'completed' : ($proofUrl !== '' ? 'pending' : 'upcoming');
                                            $isMedia = strtoupper((string)($row['shift_type'] ?? '')) === 'MEDIA';
                                        ?>
                                        <tr class="cursor-pointer <?= $idx === 0 ? 'table-active' : '' ?>" data-status-cat="<?= $rowStatusCat ?>" onclick="selectMyShiftRow(this, <?= $aid ?>)" style="border-bottom: 1px solid #F1F5F9;">
                                            <td style="padding: 8px 12px;">
                                                <div class="fw-semibold text-dark num-tabular" style="font-size: 13px;"><?= htmlspecialchars($timeRange) ?></div>
                                                <div class="text-muted small num-tabular" style="font-size: 11px;"><?= htmlspecialchars($dateStr) ?></div>
                                            </td>
                                            <td style="padding: 8px 12px;">
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="d-inline-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width:32px; height:32px; background:#F4F4F5; color:#18181B;">
                                                        <i class="bi <?= $isMedia ? 'bi-camera-video' : 'bi-tools' ?>"></i>
                                                    </span>
                                                    <div style="min-width: 0;">
                                                        <div class="fw-semibold text-dark text-truncate" style="font-size: 13px; max-width: 240px;"><?= htmlspecialchars((string)($row['shift_name'] ?? 'Ca trực')) ?></div>
                                                        <div class="text-muted small text-truncate" style="font-size: 11px; max-width: 240px;"><?= htmlspecialchars((string)($row['event_title'] ?? 'Sự kiện PolyMee')) ?></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td style="padding: 8px 12px;">
                                                <div class="text-muted small" style="font-size: 12px;"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars((string)($row['location_name'] ?? 'Cơ sở FPoly')) ?></div>
                                            </td>
                                            <td style="padding: 8px 12px;">
                                                <?php if ($proofUrl !== ''): ?>
                                                    <span class="badge bg-light text-dark border" style="font-size: 11px;"><i class="bi bi-link-45deg me-1"></i>Đã gửi link</span>
                                                <?php else: ?>
                                                    <span class="text-muted" style="font-size: 11.5px;">Chưa nộp</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding: 8px 12px;">
                                                <?php if ($isVerified): ?>
                                                    <span class="badge rounded-pill" style="background: #ECFDF5; color: #059669; font-size: 11px; padding: 4px 9px;">
                                                        <i class="bi bi-check2 me-1"></i>Đã nghiệm thu
                                                    </span>
                                                <?php elseif ($proofUrl !== ''): ?>
                                                    <span class="badge rounded-pill" style="background: #FFF7ED; color: #C2410C; font-size: 11px; padding: 4px 9px;">
                                                        <i class="bi bi-clock me-1"></i>Chờ duyệt
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge rounded-pill bg-light text-muted border" style="font-size: 11px; padding: 4px 9px;">
                                                        Chờ nộp minh chứng
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Drawer Bên Phải: Chi Tiết Nghiệm Thu (Phân quyền rõ CTV vs Giảng viên) -->
                    <div class="my-shifts-detail-drawer p-3" id="myShiftsDetailDrawer">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #F1F5F9 !important;">
                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 15px;">Chi tiết nghiệm thu</h6>
                            <button type="button" class="btn btn-sm btn-link text-muted p-0" onclick="closeMyShiftsDrawer()" title="Đóng">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>

                        <?php
                            $fTitle = (string)($firstRow['event_title'] ?? 'Chưa có sự kiện');
                            $fShift = (string)($firstRow['shift_name'] ?? 'Chưa có ca trực');
                            $fStartRaw = (string)($firstRow['shift_start'] ?? $firstRow['start_time'] ?? '');
                            $fDate = $fStartRaw !== '' ? date('d/m/Y', strtotime($fStartRaw)) : '—';
                            $fProof = trim((string)(($firstRow['proof_drive_url'] ?? '') ?: ($firstRow['proof_image_url'] ?? '')));
                            $fVerified = (int)($firstRow['lecturer_verified'] ?? 0) === 1;
                            $fAid = (int)($firstRow['assignment_id'] ?? $firstRow['id'] ?? 0);
                            $fEventId = (int)($firstRow['event_id'] ?? 0);
                            $fIsMedia = strtoupper((string)($firstRow['shift_type'] ?? '')) === 'MEDIA';
                            $fTime = $fStartRaw;
                        ?>

                        <!-- Card Tóm Tắt Sự Kiện -->
                        <div class="d-flex align-items-center gap-3 mb-3 p-2.5 rounded-3" style="background: #FAFAFA; border: 1px solid rgba(17,17,17,0.08);">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-2 flex-shrink-0" style="width: 42px; height: 42px; background: #FFF7ED; color: #EA580C; font-size: 18px;">
                                <i class="bi <?= $fIsMedia ? 'bi-camera-video' : 'bi-tools' ?>"></i>
                            </div>
                            <div style="min-width: 0;">
                                <h6 class="fw-semibold text-dark mb-0.5 text-truncate" style="font-size: 13.5px;" id="drawerEventTitle"><?= htmlspecialchars($fTitle) ?></h6>
                                <div class="text-muted small text-truncate num-tabular" style="font-size: 12px;" id="drawerShiftSub"><?= htmlspecialchars($fDate . ' • ' . $fShift) ?></div>
                            </div>
                        </div>

                        <!-- Minh chứng đã nộp -->
                        <div class="mb-3" id="drawerProofSection">
                            <div class="fw-semibold text-dark mb-1.5" style="font-size: 12.5px;">Minh chứng công việc</div>
                            <div id="drawerProofPreviewBox">
                                <?php if ($fProof !== ''): ?>
                                <a href="<?= htmlspecialchars($fProof) ?>" target="_blank" rel="noopener noreferrer" class="d-flex align-items-center justify-content-between p-2.5 rounded-3 border text-decoration-none text-dark bg-light" style="font-size: 12px;">
                                    <span class="text-truncate me-2"><i class="bi bi-folder2-open me-1.5 text-success"></i><?= htmlspecialchars($fProof) ?></span>
                                    <i class="bi bi-box-arrow-up-right text-muted"></i>
                                </a>
                                <?php else: ?>
                                <div class="p-3 rounded-3 border bg-light text-muted text-center" style="font-size: 12px;">
                                    Chưa có link hoặc ảnh minh chứng cho ca này.
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Tiêu Chí Nghiệm Thu theo loại Job -->
                        <div class="mb-auto">
                            <div class="d-flex align-items-center gap-2 mb-2 text-dark fw-semibold" style="font-size: 13px;">
                                <i class="bi bi-check2-all text-dark"></i> Tiêu chí nghiệm thu
                            </div>
                            <div class="d-flex flex-column gap-2 text-muted" id="drawerCriteriaList" style="font-size: 12.5px;">
                                <div class="d-flex align-items-center gap-2 text-dark">
                                    <i class="bi bi-check-circle-fill text-success"></i> Tham gia đúng khung giờ ca trực
                                </div>
                                <div class="d-flex align-items-center gap-2 text-dark">
                                    <i class="bi bi-check-circle-fill text-success"></i> <?= $fIsMedia ? 'Link Google Drive chứa trên 50 ảnh có logo chương trình' : 'Ảnh minh chứng tham gia nhiệm vụ hậu cần tại hiện trường' ?>
                                </div>
                                <div class="d-flex align-items-center gap-2 text-dark">
                                    <i class="bi bi-check-circle-fill text-success"></i> Hồ sơ CCCD &amp; STK ngân hàng hợp lệ
                                </div>
                            </div>
                        </div>

                        <!-- Footer Actions: CTV chỉ được Nộp / Bổ sung minh chứng, KHÔNG có nút Duyệt -->
                        <div class="d-flex align-items-center gap-2 pt-3 border-top mt-3" id="drawerFooterActions" style="border-color: #F1F5F9 !important;">
                            <?php if ($firstRow): ?>
                                <?php if ($isVerifier): ?>
                                    <button type="button" class="btn btn-light border flex-1 rounded-pill fw-medium py-2 text-muted" onclick="verifyAssignmentFromWorkspace(<?= $fAid ?>, 'request_more')" style="font-size: 12.5px;">
                                        <i class="bi bi-file-earmark-text me-1"></i> Yêu cầu bổ sung
                                    </button>
                                    <button type="button" class="btn btn-studio-obsidian flex-1 rounded-pill fw-semibold py-2" onclick="verifyAssignmentFromWorkspace(<?= $fAid ?>, 'approve')" style="height: 36px; font-size: 12.5px;">
                                        <i class="bi bi-check-lg me-1"></i> Duyệt
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="btn btn-studio-obsidian flex-1 rounded-pill fw-semibold py-2" onclick="openSubmitProofModal(<?= $fAid ?>, <?= json_encode($fShift) ?>, <?= json_encode($fTime) ?>, <?= $fIsMedia ? 'true' : 'false' ?>)" style="height: 36px; font-size: 12.5px;">
                                        <i class="bi bi-upload me-1"></i> <?= $fProof !== '' ? 'Bổ sung minh chứng' : 'Nộp minh chứng' ?>
                                    </button>
                                    <?php if ($fVerified): ?>
                                    <button type="button" class="btn btn-light border rounded-pill fw-medium py-2 px-3" onclick="openContractModal(<?= $fAid ?>)" style="font-size: 12.5px;">
                                        Xem hợp đồng
                                    </button>
                                    <?php elseif ($fEventId > 0): ?>
                                    <button type="button" class="btn btn-light border rounded-pill fw-medium py-2 px-3" onclick="openEventWorkspace(<?= $fEventId ?>, 3)" style="font-size: 12.5px;">
                                        Chi tiết
                                    </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>
