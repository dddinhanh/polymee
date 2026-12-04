        <header class="dashboard-topbar">
            <!-- Left: [Logo FPT Polytechnic] | [Tên trang] -->
            <div class="d-flex align-items-center gap-3 min-w-0">
                <a href="/dashboard" class="d-flex align-items-center text-decoration-none flex-shrink-0" style="border: none !important; box-shadow: none !important; background: transparent;" title="PolyMee • FPT Polytechnic">
                    <img src="/assets/images/fpt_polytechnic_logo.png" alt="FPT Polytechnic" style="height: 30px; width: auto; object-fit: contain; border: none !important;">
                </a>
                <div class="header-divider flex-shrink-0"></div>
                <h1 class="fw-bold mb-0 text-truncate header-screen-title" id="activeScreenTitle">Lịch hoạt động</h1>
            </div>

            <!-- Right: Apple-inspired Minimal Action Cluster (4 clean controls) -->
            <div class="d-flex align-items-center gap-2 ms-auto flex-nowrap flex-shrink-0" id="topbarActionCluster">

                <!-- 1. Unified Primary Action: Tạo lịch (+ Dropdown cho Đặt Lịch Ca / Ghi Chú theo role) -->
                <?php if (!empty($perms['canCreateShift']) || !empty($perms['canCreateNote'])): ?>
                <div class="dropdown">
                    <button type="button" class="btn btn-studio-obsidian d-inline-flex align-items-center gap-1.5 dropdown-toggle" id="btnCreateCalendarSchedule" data-bs-toggle="dropdown" aria-expanded="false" style="height: 36px; padding: 0 14px !important; font-size: 12.5px !important;">
                        <i class="bi bi-plus-lg"></i>
                        <span>Tạo lịch</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm p-1.5" aria-labelledby="btnCreateCalendarSchedule" style="min-width: 210px; border-radius: 12px; border: 1px solid rgba(15, 23, 42, 0.08); font-size: 12.5px; z-index: 1060;">
                        <li>
                            <button type="button" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" onclick="showAddNoteModal()">
                                <i class="bi bi-calendar-plus text-dark"></i>
                                <span>Tạo lịch / Ghi chú nhanh</span>
                            </button>
                        </li>
                        <?php if (!empty($perms['canCreateShift'])): ?>
                        <li>
                            <button type="button" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" onclick="openCreateShiftModal()">
                                <i class="bi bi-clock-history text-dark"></i>
                                <span>Đặt lịch ca trực mới</span>
                            </button>
                        </li>
                        <?php endif; ?>
                        <?php if (!empty($perms['canCreateNote'])): ?>
                        <li>
                            <button type="button" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" onclick="openAddNoteModal()">
                                <i class="bi bi-sticky text-dark"></i>
                                <span>Ghi chú toàn trường</span>
                            </button>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
                <?php endif; ?>

                <!-- 2. Trợ lý AI (Quiet Minimal Pill) -->
                <button type="button" class="btn btn-topbar-ai d-inline-flex align-items-center gap-1.5 flex-shrink-0" onclick="toggleAiModal()" title="Trợ lý AI PolyMee" style="height: 36px; padding: 0 12px; border-radius: 999px; background: #FFFFFF; border: 1px solid rgba(15, 23, 42, 0.1); color: #1D1D1F; font-size: 12.5px; font-weight: 600;">
                    <i class="fa-regular fa-comment-dots" style="font-size: 13px;"></i>
                    <span class="d-none d-sm-inline">Trợ lý AI</span>
                </button>

                <!-- 3. Thông báo Hệ thống -->
                <?php
                $isCtvPortalUser = empty($perms['canCreateEvent']) && empty($perms['canVerifyLecturer']) && empty($perms['canApproveAccounting']);
                $topbarNotifItems = [];
                if ($isCtvPortalUser) {
                    $myUidTopbar = (int)($currentUser['id'] ?? 0);
                    foreach (($accountingList ?? []) as $ac) {
                        if ((int)($ac['user_id'] ?? 0) !== $myUidTopbar) continue;
                        $acEventId = (int)($ac['event_id'] ?? 0);
                        if ((int)($ac['lecturer_verified'] ?? 0) === 1) {
                            $topbarNotifItems[] = [
                                'title' => 'Minh chứng đã được Giảng viên nghiệm thu',
                                'desc' => ($ac['shift_name'] ?? 'Ca trực') . ' • ' . ($ac['event_title'] ?? ''),
                                'time' => !empty($ac['contract_code']) ? ('HĐ: ' . $ac['contract_code']) : 'Đã duyệt',
                                'icon' => 'bi-patch-check-fill text-success',
                                'onclick' => "openEventWorkspace({$acEventId}, 4)",
                            ];
                        } else {
                            $topbarNotifItems[] = [
                                'title' => 'Bạn có phân công ca trực mới',
                                'desc' => ($ac['shift_name'] ?? 'Ca trực') . ' • ' . ($ac['event_title'] ?? ''),
                                'time' => 'Bấm để xem ca & nộp minh chứng',
                                'icon' => 'bi-calendar-check text-primary',
                                'onclick' => "openEventWorkspace({$acEventId}, 2)",
                            ];
                        }
                    }
                    foreach (array_slice($events ?? [], 0, 4) as $evNotif) {
                        if (($evNotif['status'] ?? '') !== 'Published') continue;
                        $evNId = (int)($evNotif['id'] ?? 0);
                        $topbarNotifItems[] = [
                            'title' => 'Sự kiện mới mở tuyển: ' . ($evNotif['title'] ?? ''),
                            'desc' => ($evNotif['location_name'] ?? 'Cơ sở FPoly') . ' • Bấm để đăng ký ca',
                            'time' => !empty($evNotif['start_time']) ? date('d/m/Y H:i', strtotime((string)$evNotif['start_time'])) : '',
                            'icon' => 'bi-megaphone text-warning',
                            'onclick' => "openEventWorkspace({$evNId}, 2)",
                        ];
                    }
                    $topbarNotifItems = array_slice($topbarNotifItems, 0, 6);
                } else {
                    foreach (array_slice($activityLogs ?? [], 0, 5) as $notif) {
                        $topbarNotifItems[] = [
                            'title' => $notif['action'] ?? 'Hoạt động',
                            'desc' => $notif['description'] ?? 'Ghi nhận hệ thống',
                            'time' => $notif['created_at'] ?? 'Vừa xong',
                            'icon' => 'bi-dot',
                            'onclick' => '',
                        ];
                    }
                }
                $topbarNotifCount = $isCtvPortalUser ? count($topbarNotifItems) : count($accountingList ?? []);
                ?>
                <div class="dropdown">
                    <button class="btn-topbar-bell position-relative d-inline-flex align-items-center justify-content-center" type="button" id="topbarNotificationBtn" data-bs-toggle="dropdown" aria-expanded="false" title="Thông báo hệ thống" style="width: 36px; height: 36px; border-radius: 10px; background: #FFFFFF; border: 1px solid rgba(15, 23, 42, 0.1); color: #1D1D1F;">
                        <i class="bi bi-bell" style="font-size: 15px;"></i>
                        <span class="topbar-bell-badge">
                            <?= $topbarNotifCount ?>
                        </span>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end shadow-sm p-2" aria-labelledby="topbarNotificationBtn" style="min-width: 320px; border-radius: 14px; background: var(--ux-surface); border: 1px solid rgba(15, 23, 42, 0.08); z-index: 1060;">
                        <div class="px-2.5 py-1.5 border-bottom d-flex align-items-center justify-content-between mb-1" style="border-color: rgba(15, 23, 42, 0.06) !important;">
                            <div class="fw-semibold d-flex align-items-center gap-1.5" style="font-size: 12.5px; color: var(--ux-ink);">
                                <i class="bi bi-bell"></i> Thông báo
                            </div>
                            <span class="text-muted num-tabular" style="font-size: 11px;">
                                <?= $topbarNotifCount ?> mục
                            </span>
                        </div>
                        <div class="d-flex flex-column gap-1 py-1" style="max-height: 280px; overflow-y: auto;">
                            <?php if (!empty($topbarNotifItems)): ?>
                                <?php foreach ($topbarNotifItems as $notif): ?>
                                <div class="p-2 rounded-2 d-flex align-items-start gap-2 <?= !empty($notif['onclick']) ? 'cursor-pointer' : '' ?>" <?= !empty($notif['onclick']) ? 'onclick="' . htmlspecialchars($notif['onclick']) . '"' : '' ?> style="font-size: 11.5px; background: rgba(15, 23, 42, 0.025);">
                                    <div class="rounded-circle d-flex align-items-center justify-content-center flex-shrink-0 mt-0.5" style="width: 24px; height: 24px; background: rgba(15, 23, 42, 0.06); color: #1D1D1F; font-size: 11px;">
                                        <i class="bi <?= htmlspecialchars($notif['icon']) ?>"></i>
                                    </div>
                                    <div class="flex-grow-1 overflow-hidden">
                                        <div class="fw-semibold text-truncate" style="color: var(--ux-ink); font-size: 11.5px;"><?= htmlspecialchars($notif['title']) ?></div>
                                        <div class="text-muted text-truncate" style="font-size: 10.5px;"><?= htmlspecialchars($notif['desc']) ?></div>
                                        <small class="text-secondary" style="font-size: 9.5px;"><?= htmlspecialchars($notif['time']) ?></small>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="p-3 text-center text-muted" style="font-size: 11.5px;">Không có thông báo mới</div>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($perms['canViewAuditLogs'])): ?>
                        <div class="pt-1.5 border-top text-center" style="border-color: rgba(15, 23, 42, 0.06) !important;">
                            <a href="javascript:void(0)" onclick="navigateToPage('audit-trail')" class="text-decoration-none fw-semibold text-dark" style="font-size: 11px;">
                                Xem nhật ký kiểm toán <i class="bi bi-chevron-right" style="font-size: 10px;"></i>
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </header>
