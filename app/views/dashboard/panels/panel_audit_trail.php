            <!-- =========================================================
                 PANEL 10: NHẬT KÝ THAO TÁC HỆ THỐNG - AUDIT TRAIL (TRANG RIÊNG BIỆT)
                 ========================================================= -->
            <?php if (!empty($perms['canViewAuditLogs'])): ?>
            <section id="panelAuditTrail" style="display:none !important;" class="spa-panel fade-in-up">
                <div class="card rounded-4 shadow-sm flex-1 overflow-hidden d-flex flex-column" style="background: var(--ux-surface); border: 1px solid var(--ux-line) !important; height: 100%;">
                    <!-- 1. VÙNG CỐ ĐỊNH: Tiêu đề trang & Thống kê số lượng bản ghi (Non-scrollable Top) -->
                    <div class="card-header bg-transparent px-4 py-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3 flex-shrink-0" style="border-color: rgba(0,0,0,0.06) !important;">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-1">
                                <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-2.5 py-1 fw-bold" style="font-size: 11px;">KIỂM TOÁN HỆ THỐNG</span>
                                <h2 class="fw-bold mb-0 text-dark" style="font-size: 17.5px; letter-spacing: -0.015em;">Nhật Ký Lịch Sử Thao Tác Hệ Thống (Audit Trail)</h2>
                            </div>
                            <p class="text-muted mb-0" style="font-size: 12.5px; margin-top: 2px;">Ghi lại toàn bộ hành vi phân quyền, duyệt ca, ký biên bản và thao tác tự động của AI</p>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge px-3 py-1.5 rounded-pill font-monospace" style="background: var(--ux-surface-2); color: var(--ux-ink-2); border: 1px solid var(--ux-line); font-size: 11.5px;">
                                <i class="bi bi-activity me-1 text-success"></i> <?= count($activityLogs) ?> bản ghi gần nhất
                            </span>
                        </div>
                    </div>

                    <!-- 2. VÙNG BẢNG DỮ LIỆU: Scrollable Body & Sticky Header -->
                    <div class="card-body p-0 flex-1 overflow-hidden d-flex flex-column">
                        <div class="table-responsive flex-1 overflow-y-auto" style="height: 100%;">
                            <table class="table align-middle mb-0" style="color: var(--ux-ink);">
                                <thead class="sticky-th">
                                    <tr style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.05em; color: var(--ux-ink-3);">
                                        <th class="ps-4 py-3" style="width: 170px;">Thời Gian</th>
                                        <th class="py-3" style="width: 200px;">Người Thực Hiện</th>
                                        <th class="py-3" style="width: 150px;">Hành Động</th>
                                        <th class="py-3">Chi Tiết Thao Tác</th>
                                        <th class="pe-4 py-3 text-end" style="width: 120px;">Địa Chỉ IP</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($activityLogs)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-5" style="color: var(--ux-ink-3);">
                                            <i class="bi bi-clipboard-x fs-2 d-block mb-2"></i> Chưa có bản ghi nhật ký thao tác nào
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                    <?php foreach ($activityLogs as $log): ?>
                                    <?php 
                                    $actionBadge = match($log['action']) {
                                        'GRANT_ROLE' => '<span class="badge px-2.5 py-1 rounded-pill" style="background: rgba(239, 68, 68, 0.15); color: #F87171; border: 1px solid rgba(239, 68, 68, 0.3); font-size: 11px;"><i class="bi bi-shield-fill me-1"></i>Cấp Quyền</span>',
                                        'UPDATE_PROFILE' => '<span class="badge px-2.5 py-1 rounded-pill" style="background: rgba(59, 130, 246, 0.15); color: #60A5FA; border: 1px solid rgba(59, 130, 246, 0.3); font-size: 11px;"><i class="bi bi-person-fill-gear me-1"></i>Sửa Hồ Sơ</span>',
                                        'APPROVE_PAYMENT' => '<span class="badge px-2.5 py-1 rounded-pill" style="background: rgba(16, 185, 129, 0.15); color: #34D399; border: 1px solid rgba(16, 185, 129, 0.3); font-size: 11px;"><i class="bi bi-check2-circle me-1"></i>Duyệt Tiền</span>',
                                        'VERIFY_PROOF' => '<span class="badge px-2.5 py-1 rounded-pill" style="background: rgba(245, 158, 11, 0.15); color: #FBBF24; border: 1px solid rgba(245, 158, 11, 0.3); font-size: 11px;"><i class="bi bi-patch-check-fill me-1"></i>Nghiệm Thu</span>',
                                        'DELETE_EVENT' => '<span class="badge px-2.5 py-1 rounded-pill" style="background: rgba(239, 68, 68, 0.15); color: #DC2626; border: 1px solid rgba(239, 68, 68, 0.3); font-size: 11px;"><i class="bi bi-trash3-fill me-1"></i>Xóa Sự Kiện</span>',
                                        'DELETE_SHIFT' => '<span class="badge px-2.5 py-1 rounded-pill" style="background: rgba(239, 68, 68, 0.15); color: #DC2626; border: 1px solid rgba(239, 68, 68, 0.3); font-size: 11px;"><i class="bi bi-trash-fill me-1"></i>Xóa Ca</span>',
                                        'CREATE_NOTE' => '<span class="badge px-2.5 py-1 rounded-pill" style="background: rgba(139, 92, 246, 0.15); color: #A78BFA; border: 1px solid rgba(139, 92, 246, 0.3); font-size: 11px;"><i class="bi bi-calendar-event me-1"></i>Lịch Hẹn</span>',
                                        default => '<span class="badge px-2.5 py-1 rounded-pill font-monospace" style="background: var(--ux-surface-2); color: var(--ux-ink-2); border: 1px solid var(--ux-line); font-size: 11px;">' . htmlspecialchars($log['action']) . '</span>'
                                    };
                                    ?>
                                    <tr style="border-bottom: 1px solid var(--ux-line);">
                                        <!-- Timestamp -->
                                        <td class="ps-4 py-3 font-monospace small" style="color: var(--ux-ink-3); font-size: 12px;">
                                            <?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?>
                                        </td>

                                        <!-- User + Role -->
                                        <td class="py-3">
                                            <div class="fw-bold mb-0" style="font-size: 13.5px; color: var(--ux-ink);"><?= htmlspecialchars($log['user_name']) ?></div>
                                            <span class="badge rounded-pill font-monospace" style="font-size: 10px; background: var(--ux-surface-3); color: var(--ux-ink-2);">
                                                <?= htmlspecialchars($log['user_role'] ?? 'User') ?>
                                            </span>
                                        </td>

                                        <!-- Action badge -->
                                        <td class="py-3">
                                            <?= $actionBadge ?>
                                        </td>

                                        <!-- Details -->
                                        <td class="py-3">
                                            <div class="small" style="color: var(--ux-ink-2); line-height: 1.5; font-size: 12.5px;">
                                                <?= htmlspecialchars($log['details']) ?>
                                            </div>
                                        </td>

                                        <!-- IP Address -->
                                        <td class="pe-4 py-3 text-end font-monospace small" style="color: var(--ux-ink-3); font-size: 11px;">
                                            <?= htmlspecialchars($log['ip_address'] ?? '127.0.0.1') ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
            <?php endif; ?>
