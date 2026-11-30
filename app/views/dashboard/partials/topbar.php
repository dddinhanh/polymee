        <header class="dashboard-topbar">
            <!-- Left: [Logo FPT Polytechnic] | [Tên trang] -->
            <div class="d-flex align-items-center gap-3 min-w-0">
                <a href="/dashboard" class="d-flex align-items-center text-decoration-none flex-shrink-0" style="border: none !important; box-shadow: none !important; background: transparent;" title="FPT Polytechnic">
                    <img src="/assets/images/fpt_polytechnic_logo.png" alt="FPT Polytechnic" style="height: 32px; width: auto; object-fit: contain; border: none !important;">
                </a>
                <div class="header-divider flex-shrink-0"></div>
                <h1 class="fw-bold mb-0 text-truncate header-screen-title" id="activeScreenTitle">Lịch hoạt động</h1>
            </div>

            <!-- Right: Action Controls (Tạo lịch, Tài khoản, Thông báo, Trợ lý AI) -->
            <div class="d-flex align-items-center gap-2.5 ms-auto flex-nowrap flex-shrink-0">
                <!-- NÚT TẠO LỊCH -->
                <button type="button" class="btn btn-primary d-inline-flex align-items-center gap-1.5 fw-semibold shadow-xs" id="btnCreateCalendarSchedule" onclick="showAddNoteModal()" style="border-radius: 8px; background: #2563EB; border: none; font-size: 13px; height: 38px; padding: 0 16px;">
                    <i class="bi bi-plus-lg"></i>
                    <span>Tạo lịch</span>
                </button>

                <!-- USER AVATAR / TÀI KHOẢN -->
                <button type="button" class="btn p-0 rounded-circle border-0 shadow-2xs overflow-hidden flex-shrink-0" onclick="navigateToPage('profile-settings')" title="Hồ sơ cá nhân: <?= htmlspecialchars($currentUser['full_name'] ?? 'Người dùng') ?>" style="width: 36px; height: 36px;">
                    <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=100&q=80" alt="Avatar" style="width: 36px; height: 36px; object-fit: cover; border-radius: 50%;">
                </button>

                <!-- NÚT THÔNG BÁO HỆ THỐNG -->
                <div class="dropdown">
                    <button class="btn-topbar-bell position-relative d-inline-flex align-items-center justify-content-center shadow-2xs" type="button" id="topbarNotificationBtn" data-bs-toggle="dropdown" aria-expanded="false" title="Trung tâm thông báo hệ thống" style="width: 38px; height: 38px; border-radius: 10px;">
                        <i class="bi bi-bell-fill" style="font-size: 15px;"></i>
                        <span class="topbar-bell-badge">
                            <?= count($accountingList ?? []) ?>
                        </span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow-sm border-0 p-2" aria-labelledby="topbarNotificationBtn" style="min-width: 320px; border-radius: 16px; background: var(--ux-surface); border: 1px solid var(--ux-line) !important; z-index: 1060;">
                        <div class="px-2.5 py-1.5 border-bottom d-flex align-items-center justify-content-between mb-1" style="border-color: var(--ux-line) !important;">
                            <div class="fw-bold d-flex align-items-center gap-1.5" style="font-size: 12px; color: var(--ux-ink);">
                                <i class="bi bi-bell-fill" style="color: #0284C7;"></i> Trung Tâm Thông Báo
                            </div>
                            <span class="badge rounded-pill" style="background: rgba(2, 132, 199, 0.12); color: #0284C7; font-size: 10px;">
                                <?= count($accountingList ?? []) ?> thông báo
                            </span>
                        </div>
                        <div class="d-flex flex-column gap-1 py-1" style="max-height: 270px; overflow-y: auto;">
                            <?php 
                            $recentNotifications = array_slice($activityLogs ?? [], 0, 4);
                            if (!empty($recentNotifications)):
                                foreach ($recentNotifications as $notif): 
                            ?>
                            <div class="p-2 rounded-2 d-flex align-items-start gap-2" style="font-size: 11.5px; background: rgba(0,0,0,0.02); transition: background-color 0.15s ease;">
                                <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-0.5" style="width: 24px; height: 24px; background: rgba(2, 132, 199, 0.12); color: #0284C7; font-size: 11px;">
                                    <i class="bi bi-info-circle-fill"></i>
                                </div>
                                <div class="flex-grow-1 overflow-hidden">
                                    <div class="fw-semibold text-truncate" style="color: var(--ux-ink); font-size: 11.5px;"><?= htmlspecialchars($notif['action'] ?? 'Hoạt động') ?></div>
                                    <div class="text-muted text-truncate" style="font-size: 10.5px;"><?= htmlspecialchars($notif['description'] ?? 'Ghi nhận kiểm toán hệ thống') ?></div>
                                    <small class="text-secondary opacity-75" style="font-size: 9px;"><?= htmlspecialchars($notif['created_at'] ?? 'Vừa xong') ?></small>
                                </div>
                            </div>
                            <?php 
                                endforeach;
                            else: 
                            ?>
                            <div class="p-3 text-center text-muted" style="font-size: 11.5px;">Không có thông báo mới nào</div>
                            <?php endif; ?>
                        </div>
                        <div class="pt-1.5 border-top text-center" style="border-color: var(--ux-line) !important;">
                            <a href="javascript:void(0)" onclick="navigateToPage('audit-trail')" class="text-decoration-none fw-semibold" style="font-size: 11px; color: #0284C7;">
                                Xem tất cả nhật ký kiểm toán <i class="bi bi-chevron-right" style="font-size: 10px;"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- TRỢ LÝ AI -->
                <button type="button" class="btn-topbar-ai d-inline-flex align-items-center gap-1.5 shadow-2xs" onclick="toggleAiModal()" title="Trợ lý AI PolyMee (Khảo sát, tra cứu & tạo ca tự động)" style="height: 38px;">
                    <i class="fa-regular fa-comment-dots"></i>
                    <span>Trợ lý AI</span>
                </button>

                <?php if (!empty($perms['canCreateShift'])): ?>
                <button type="button" class="btn-fpt-primary btn-fpt-sm d-inline-flex align-items-center gap-1.5 shadow-xs" onclick="openCreateShiftModal()" style="white-space: nowrap; height: 38px;">
                    <i class="bi bi-calendar-plus-fill"></i>
                    <span class="d-none d-sm-inline">Đặt Lịch Ca</span>
                </button>
                <?php endif; ?>

                <?php if (!empty($perms['canCreateNote'])): ?>
                <button type="button" class="btn-fpt-secondary btn-fpt-sm d-inline-flex align-items-center gap-1.5" onclick="openAddNoteModal()" title="Thêm ghi chú / lịch hẹn toàn trường" style="white-space: nowrap; height: 38px;">
                    <i class="fa-solid fa-note-sticky text-warning"></i>
                    <span class="d-none d-sm-inline">Ghi Chú</span>
                </button>
                <?php endif; ?>
            </div>
        </header>
