            <!-- =========================================================
                 PANEL 9: TRUNG TÂM CẤP QUYỀN NGƯỜI DÙNG (ADMIN ONLY)
                 ========================================================= -->
            <?php if (!empty($perms['canManageRoles'])): ?>
            <section id="panelUserRoles" style="display:none !important;" class="spa-panel fade-in-up">
                <div class="saas-card flex-1 overflow-hidden d-flex flex-column h-100">
                    <!-- 1. Toolbar: Tiêu đề & Bộ lọc tìm kiếm nhanh -->
                    <div class="saas-card-header flex-shrink-0 d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 border-bottom">
                        <div>
                            <h3 class="fw-bold mb-0 text-dark" style="font-size: 16px;">Tài Khoản & Phân Quyền Hệ Thống</h3>
                            <small class="text-muted">Quản trị danh sách người dùng, chuyển đổi vai trò và kiểm soát trạng thái truy cập</small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge bg-light text-dark border px-3 py-1.5 rounded-pill font-monospace">
                                Tổng cộng: <?= count($allUsers) ?> tài khoản
                            </span>
                        </div>
                    </div>

                    <div class="p-3 border-bottom bg-light flex-shrink-0 d-flex flex-wrap gap-2 align-items-center">
                        <div class="flex-grow-1" style="min-width: 220px;">
                            <input type="text" id="userRolesSearchInput" class="form-control form-control-sm" placeholder="Tìm theo tên, mã sinh viên, email..." oninput="filterUserRolesTable()">
                        </div>
                        <select id="userRolesRoleFilter" class="form-select form-select-sm" style="width: 170px;" onchange="filterUserRolesTable()">
                            <option value="">Tất cả vai trò</option>
                            <option value="Admin">Admin (Quản trị)</option>
                            <option value="Organizer">Organizer (Ban tổ chức)</option>
                            <option value="Staff">Staff (Hành chính)</option>
                            <option value="Student">Student (CTV Hậu cần)</option>
                            <option value="Media">Media (CTV Truyền thông)</option>
                        </select>
                    </div>

                    <!-- 2. Bảng Dữ Liệu Sạch (Minimal Table Standards: 14px, row 56-72px, click opens Drawer) -->
                    <div class="table-responsive flex-1 overflow-y-auto">
                        <table class="saas-table">
                            <thead>
                                <tr>
                                    <th class="ps-3" style="width: 260px;">Thành Viên</th>
                                    <th style="width: 130px;">Mã / MSSV</th>
                                    <th>Email & Liên Hệ</th>
                                    <th style="width: 160px;">Vai Trò</th>
                                    <th style="width: 130px;">Trạng Thái</th>
                                    <th class="pe-3 text-end" style="width: 160px;">Thao Tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($allUsers as $u): ?>
                                <?php 
                                $uInitial = mb_strtoupper(mb_substr($u['full_name'], 0, 1));
                                $roleBadgeColor = match($u['role_name']) {
                                    'Admin' => 'background: #FEE2E2; color: #DC2626; border: 1px solid #FECACA;',
                                    'Organizer' => 'background: #DBEAFE; color: #2563EB; border: 1px solid #BFDBFE;',
                                    'Staff' => 'background: #E0F2FE; color: #0284C7; border: 1px solid #BAE6FD;',
                                    'Media' => 'background: #FEF3C7; color: #D97706; border: 1px solid #FDE68A;',
                                    default => 'background: #DCFCE7; color: #16A34A; border: 1px solid #BBF7D0;'
                                };
                                $isLocked = (int)($u['is_active'] ?? 1) === 0;
                                ?>
                                <tr onclick="openUserDrawer(<?= $u['id'] ?>)">
                                    <td class="ps-3">
                                        <div class="d-flex align-items-center gap-2.5">
                                            <div class="rounded-circle text-white fw-bold d-flex align-items-center justify-content-center flex-shrink-0 shadow-2xs" style="width: 36px; height: 36px; background: #2563EB; font-size: 13.5px;">
                                                <?= htmlspecialchars($uInitial) ?>
                                            </div>
                                            <div class="overflow-hidden">
                                                <strong class="text-dark d-block text-truncate" style="font-size: 13.5px;"><?= htmlspecialchars($u['full_name']) ?></strong>
                                                <small class="text-muted text-truncate d-block" style="font-size: 11.5px;"><?= htmlspecialchars($u['department'] ?? 'Công nghệ Thông tin') ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge font-monospace bg-light text-dark border px-2 py-0.5 rounded-pill" style="font-size: 11px;">
                                            <?= htmlspecialchars($u['student_code']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="text-dark small"><?= htmlspecialchars($u['email']) ?></div>
                                        <small class="text-muted font-monospace"><?= htmlspecialchars($u['phone'] ?: 'Chưa cập nhật SĐT') ?></small>
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill px-2.5 py-1" style="font-size: 11px; <?= $roleBadgeColor ?>">
                                            <?= htmlspecialchars($u['role_name']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($isLocked): ?>
                                            <span class="badge rounded-pill bg-danger-subtle text-danger border border-danger-subtle" style="font-size: 11px;">
                                                <i class="bi bi-lock-fill me-1"></i>Đã Khóa
                                            </span>
                                        <?php else: ?>
                                            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle" style="font-size: 11px;">
                                                <i class="bi bi-check-circle-fill me-1"></i>Hoạt Động
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="pe-3 text-end">
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="event.stopPropagation(); openUserDrawer(<?= $u['id'] ?>)">
                                            Chi Tiết & Đổi Quyền
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
            <?php endif; ?>
