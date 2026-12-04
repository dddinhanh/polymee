            <section class="spa-panel" id="panelSubmissions" style="display:none !important;">
                <!-- Thanh Tiêu Đề & Công Cụ Tối Giản (Clean & Compact Bar) -->
                <div class="d-flex justify-content-between align-items-center pb-2 mb-2 flex-shrink-0">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-light text-dark border px-2.5 py-1.5 fw-semibold num-tabular" style="font-size: 11.5px;">
                            <i class="bi bi-collection-play me-1 text-primary"></i> <?= count($accountingList) ?> Minh Chứng Nghiệm Thu
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="btn-fpt-secondary btn-fpt-sm" onclick="exportAccountingCSV()">
                            <i class="bi bi-file-earmark-excel me-1 text-success"></i> Xuất Excel (CSV)
                        </button>
                    </div>
                </div>
                <!-- 2. VÙNG BẢNG DỮ LIỆU: Chuẩn Enterprise SaaS (Linear / Stripe Standard) -->
                <div class="submissions-table-card flex-1 overflow-hidden d-flex flex-column">
                    <div class="table-responsive flex-1 overflow-y-auto" style="height: 100%;">
                    <table class="submissions-table align-middle">
                        <thead>
                            <tr>
                                <th style="width: 22%;">Sinh viên CTV</th>
                                <th style="width: 30%;">Sự kiện & Ca trực</th>
                                <th style="width: 16%;">Minh chứng đã nộp</th>
                                <th style="width: 16%;">Ghi chú nghiệm thu</th>
                                <th style="width: 12%;">Trạng thái</th>
                                <th class="text-end" style="width: 14%;">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($accountingList as $subItem): ?>
                            <?php
                            $subAssId = (int)$subItem['assignment_id'];
                            $subProofUrl = $subItem['proof_image_url'] ?? '';
                            $isDriveLink = str_contains($subProofUrl, 'drive.google.com') || str_contains($subProofUrl, 'docs.google.com') || str_contains(strtolower($subItem['shift_name'] . ' ' . $subItem['full_name']), 'media');
                            $hasProof = !empty($subProofUrl);
                            $isVerified = (int)($subItem['lecturer_verified'] ?? 0) === 1;
                            $firstLetter = mb_strtoupper(mb_substr($subItem['full_name'], 0, 1));
                            ?>
                            <tr id="subRow_<?= $subAssId ?>">
                                <!-- 1. Sinh viên CTV -->
                                <td>
                                    <div class="d-flex align-items-center gap-2.5">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center text-dark fw-bold flex-shrink-0" style="width: 34px; height: 34px; background: #F1F5F9; border: 1px solid #E2E8F0; font-size: 13px;">
                                            <?= $firstLetter ?>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="fw-medium text-dark text-truncate" style="font-size: 14px; line-height: 1.3;" title="<?= htmlspecialchars($subItem['full_name']) ?>">
                                                <?= htmlspecialchars($subItem['full_name']) ?>
                                            </div>
                                            <div class="text-sub mt-0.5 d-flex align-items-center gap-1.5">
                                                <span class="font-monospace text-muted"><?= htmlspecialchars($subItem['student_code']) ?></span>
                                                <span class="text-muted">•</span>
                                                <span class="badge rounded-pill <?= $isDriveLink ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-700' ?>" style="font-size: 10.5px; padding: 2px 7px; font-weight: 500;">
                                                    <?= $isDriveLink ? 'Media' : 'Hậu cần' ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- 2. Sự kiện & Ca trực (Ưu tiên rộng nhất 30%) -->
                                <td>
                                    <div class="event-title-clamp" title="<?= htmlspecialchars($subItem['event_title']) ?>">
                                        <?= htmlspecialchars($subItem['event_title']) ?>
                                    </div>
                                    <div class="text-sub mt-1 text-truncate" title="<?= htmlspecialchars($subItem['shift_name']) ?>">
                                        <i class="bi bi-calendar-event me-1 text-muted" style="font-size: 11px;"></i><?= htmlspecialchars($subItem['shift_name']) ?>
                                    </div>
                                </td>

                                <!-- 3. Minh chứng đã nộp -->
                                <td>
                                    <?php if ($hasProof): ?>
                                        <?php if ($isDriveLink): ?>
                                        <div>
                                            <a href="<?= htmlspecialchars($subProofUrl) ?>" target="_blank" class="btn-action-secondary py-1 px-2.5" style="font-size: 12px;" title="Mở thư mục Google Drive">
                                                <i class="fa-brands fa-google-drive text-primary"></i>
                                                <span>Drive Media</span>
                                                <i class="bi bi-arrow-up-right text-muted" style="font-size: 10px;"></i>
                                            </a>
                                            <div class="text-sub mt-1" style="font-size: 11.5px;">
                                                <i class="bi bi-check2 text-success me-1"></i><?= !empty($subItem['proof_submitted_at']) ? 'Nộp lúc ' . date('d/m H:i', strtotime($subItem['proof_submitted_at'])) : 'Link Drive đã nộp' ?>
                                            </div>
                                        </div>
                                        <?php else: ?>
                                        <div>
                                            <button type="button" class="btn-action-secondary py-1 px-2.5" style="font-size: 12px;" onclick="openProofVerificationDrawer(<?= $subAssId ?>)">
                                                <i class="bi bi-images text-primary"></i>
                                                <span>Xem minh chứng</span>
                                            </button>
                                            <div class="text-sub mt-1" style="font-size: 11.5px;">
                                                <i class="bi bi-check2 text-success me-1"></i>Ảnh hiện trường ca trực
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-sub text-muted d-inline-flex align-items-center gap-1">
                                            <i class="bi bi-clock-history"></i> Chưa nộp minh chứng
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <!-- 4. Ghi chú nghiệm thu (Thu gọn 2 dòng, tooltip xem đầy đủ) -->
                                <td>
                                    <?php
                                    $proofNote = trim((string)($subItem['proof_note'] ?? '')) !== '' ? $subItem['proof_note'] : 'Chưa có ghi chú';
                                    ?>
                                    <div class="note-clamp" title="<?= htmlspecialchars($proofNote) ?>">
                                        <?= htmlspecialchars($proofNote) ?>
                                    </div>
                                </td>

                                <!-- 5. Trạng thái -->
                                <td>
                                    <?php if ($isVerified): ?>
                                    <span class="badge-saas" style="background: #ECFDF5; color: #15803D; border: 1px solid #BBF7D0;">
                                        <span class="rounded-circle d-inline-block" style="width: 6px; height: 6px; background: #16A34A;"></span>
                                        Đã nghiệm thu
                                    </span>
                                    <div class="text-sub font-monospace mt-1" style="font-size: 11px;">
                                        <?= htmlspecialchars($subItem['contract_code'] ?? '') ?>
                                    </div>
                                    <?php elseif ($hasProof): ?>
                                    <span class="badge-saas" style="background: #FFFBEB; color: #B45309; border: 1px solid #FDE68A;">
                                        <span class="rounded-circle d-inline-block" style="width: 6px; height: 6px; background: #D97706;"></span>
                                        Chờ GV duyệt
                                    </span>
                                    <?php else: ?>
                                    <span class="badge-saas" style="background: #F8FAFC; color: #64748B; border: 1px solid #E2E8F0;">
                                        <span class="rounded-circle d-inline-block" style="width: 6px; height: 6px; background: #94A3B8;"></span>
                                        Chưa nộp
                                    </span>
                                    <?php endif; ?>
                                </td>

                                <!-- 6. Thao tác nghiệm thu -->
                                <td class="text-end">
                                    <div class="d-flex align-items-center justify-content-end gap-1.5">
                                        <?php if (!empty($perms['canSubmitProof']) && (int)$subItem['user_id'] === (int)($currentUser['id'] ?? 0)): ?>
                                        <button type="button" class="btn-action-review" onclick="openSubmitProofModal(<?= $subAssId ?>, '<?= htmlspecialchars(addslashes($subItem['shift_name'])) ?>', '<?= htmlspecialchars(addslashes($subItem['start_time'])) ?>')">
                                            <i class="bi bi-cloud-arrow-up"></i> <?= $hasProof ? 'Cập nhật' : 'Nộp minh chứng' ?>
                                        </button>
                                        <?php endif; ?>

                                        <?php if (!empty($perms['canVerifyLecturer'])): ?>
                                            <?php if ($isVerified): ?>
                                            <button type="button" class="btn-action-secondary" onclick="openProofVerificationDrawer(<?= $subAssId ?>)" title="Xem lại chi tiết hồ sơ nghiệm thu">
                                                <i class="bi bi-check-circle text-success"></i> Xem lại
                                            </button>
                                            <?php elseif ($hasProof): ?>
                                            <button type="button" class="btn-action-review" onclick="openProofVerificationDrawer(<?= $subAssId ?>)" title="Kiểm tra minh chứng và ra quyết định nghiệm thu">
                                                <i class="bi bi-shield-check"></i> Xem & duyệt
                                            </button>
                                            <?php else: ?>
                                            <button type="button" class="btn-action-secondary" onclick="sendProofReminder(<?= $subAssId ?>, '<?= htmlspecialchars(addslashes($subItem['full_name'])) ?>', '<?= htmlspecialchars(addslashes($subItem['email'] ?? '')) ?>', this)" title="Tự động gửi email thông báo nhắc sinh viên nộp minh chứng">
                                                <i class="bi bi-bell text-warning"></i> Nhắc nhở
                                            </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    </div>
                </div>
            </section>

            <!-- =========================================================
                 PANEL 6B: CHI TIẾT NGHIỆM THU (ROLE BTC & ADMIN)
                 Theo thiết kế chuẩn pixel-perfect Mockup media_1794988195961_12918230.jpg
                 ========================================================= -->
