    <aside class="u040-wrapper">
        <div class="ux u040 is-wide" id="lucianSideRail">
            <nav class="u040-rail" aria-label="Main menu">
                <!-- Top Brand (PolyMee Bee Logo) -->
                <div class="u040-top">
                    <div class="u040-school-box" title="PolyMee">
                        <img src="/assets/images/polymee_logo.png" alt="PolyMee" style="height: 32px; width: auto; max-width: 100%; object-fit: contain;">
                    </div>
                </div>

                <!-- Expand/Collapse Button (Bezier Spring Curve) -->
                <button class="u040-tog" type="button" id="railToggleBtn" aria-expanded="true" aria-label="Collapse menu">
                    <svg viewBox="0 0 16 16"><path d="M6 3.5L10.5 8 6 12.5"/></svg>
                </button>

                <!-- Navigation List (Menu Chính Hệ Thống Phân Quyền Theo Chuẩn BA PolyMee) -->
                <ul class="u040-nav" id="railNav">
                    <li class="u040-hl" role="presentation"></li>

                    <?php 
                    $roleCode = $perms['role'] ?? 'CTV';
                    ?>

                    <?php if ($roleCode === 'ADMIN'): ?>
                    <!-- ================= ROLE ADMIN (5 MỤC TINH GỌN) ================= -->
                    <li class="u040-section-label"><span>Điều hành</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="overview-report" onclick="navigateToPage('overview-report')" title="Tổng quan & Báo cáo hệ thống">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                            <span>Tổng Quan</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" aria-current="page" data-page="calendar" onclick="navigateToPage('calendar')" title="Lịch hoạt động toàn trường">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5.5" width="16" height="14.5" rx="3"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/></svg>
                            <span>Lịch Hoạt Động</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="events" onclick="navigateToPage('events')" title="Quản lý & Kiểm soát Sự kiện (Event Workspace)">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="2"/><rect x="13" y="4" width="7" height="7" rx="2"/><rect x="4" y="13" width="7" height="7" rx="2"/><rect x="13" y="13" width="7" height="7" rx="2"/></svg>
                            <span>Sự Kiện</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="ai-planner" onclick="navigateToPage('ai-planner')" title="Lập kế hoạch sự kiện bằng AI">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/><path d="M19 16l.9 2.1L22 19l-2.1.9L19 22l-.9-2.1L16 19l2.1-.9L19 16z"/></svg>
                            <span>Lập Kế Hoạch AI</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="rooms-booking" onclick="navigateToPage('rooms-booking')" title="Quản lý loại phòng & cơ sở vật chất hiện tại">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/></svg>
                            <span>Phòng &amp; Cơ Sở</span>
                        </button>
                    </li>

                    <li class="u040-section-label"><span>Nhân sự &amp; Hệ thống</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="student-payroll-profile" onclick="navigateToPage('student-payroll-profile')" title="Quản lý CTV & Giảng viên theo Bộ môn">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            <span>Nhân Sự</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="user-roles" onclick="navigateToPage('user-roles')" title="Phân quyền tài khoản hệ thống">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><circle cx="12" cy="11" r="3"/></svg>
                            <span>Phân Quyền</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="audit-trail" onclick="navigateToPage('audit-trail')" title="Nhật ký kiểm toán & lịch sử thao tác hệ thống">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 8v4l3 3"/><circle cx="12" cy="12" r="9"/></svg>
                            <span>Nhật Ký Hệ Thống</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="ai-governance" onclick="navigateToPage('ai-governance')" title="AI Command Center, Text-to-SQL & Phê duyệt AI">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M9 9h6v6H9z"/><path d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/></svg>
                            <span>AI Command Center</span>
                        </button>
                    </li>

                    <?php elseif ($roleCode === 'LECTURER'): ?>
                    <!-- ================= ROLE ORGANIZER / GIẢNG VIÊN (6 MỤC TINH GỌN) ================= -->
                    <li class="u040-section-label"><span>Điều phối</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="overview-report" onclick="navigateToPage('overview-report')" title="Việc cần xử lý hôm nay">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                            <span>Tổng Quan</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" aria-current="page" data-page="calendar" onclick="navigateToPage('calendar')" title="Lịch hoạt động & Tạo sự kiện">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5.5" width="16" height="14.5" rx="3"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/></svg>
                            <span>Lịch Hoạt Động</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="events" onclick="navigateToPage('events')" title="Quản lý & CRUD Sự kiện (Event Workspace)">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="2"/><rect x="13" y="4" width="7" height="7" rx="2"/><rect x="4" y="13" width="7" height="7" rx="2"/><rect x="13" y="13" width="7" height="7" rx="2"/></svg>
                            <span>Sự Kiện</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="ai-planner" onclick="navigateToPage('ai-planner')" title="Lập kế hoạch sự kiện bằng AI">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3z"/><path d="M19 16l.9 2.1L22 19l-2.1.9L19 22l-.9-2.1L16 19l2.1-.9L19 16z"/></svg>
                            <span>Lập Kế Hoạch AI</span>
                        </button>
                    </li>

                    <li class="u040-section-label"><span>Nghiệm thu &amp; CTV</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="submissions" onclick="navigateToPage('submissions')" title="Nghiệm thu minh chứng & Gửi hợp đồng">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                            <span>Chờ Tôi Duyệt</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="student-payroll-profile" onclick="navigateToPage('student-payroll-profile')" title="Quản lý danh sách CTV hiện tại">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            <span>Danh Sách CTV</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="event-reports" onclick="navigateToPage('event-reports')" title="Báo Cáo Hiệu Quả & Thống Kê Sự Kiện">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                            <span>Báo Cáo Sự Kiện</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="ai-governance" onclick="navigateToPage('ai-governance')" title="AI Command Center, Text-to-SQL & Cảnh báo">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M9 9h6v6H9z"/><path d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/></svg>
                            <span>AI Command Center</span>
                        </button>
                    </li>

                    <?php elseif ($roleCode === 'STAFF'): ?>
                    <!-- ================= ROLE STAFF / HÀNH CHÍNH (5 MỤC TINH GỌN) ================= -->
                    <li class="u040-section-label"><span>Vận hành</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="overview-report" onclick="navigateToPage('overview-report')" title="Tổng quan & Báo cáo vận hành">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                            <span>Tổng Quan</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" aria-current="page" data-page="rooms-booking" onclick="navigateToPage('rooms-booking')" title="Lịch & Đặt phòng hội trường">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5.5" width="16" height="14.5" rx="3"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/></svg>
                            <span>Lịch &amp; Đặt Phòng</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="events" onclick="navigateToPage('events')" title="Kiểm soát & CRUD Sự kiện toàn trường">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="2"/><rect x="13" y="4" width="7" height="7" rx="2"/><rect x="4" y="13" width="7" height="7" rx="2"/><rect x="13" y="13" width="7" height="7" rx="2"/></svg>
                            <span>Sự Kiện</span>
                        </button>
                    </li>

                    <li class="u040-section-label"><span>Nhân sự &amp; Quyết toán</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="student-payroll-profile" onclick="navigateToPage('student-payroll-profile')" title="Quản lý CTV & Giảng viên theo Bộ môn">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            <span>Nhân Sự</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="accounting" onclick="navigateToPage('accounting')" title="Hợp đồng nghiệm thu & Quyết toán chi trả">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 7h6M9 11h6M9 15h4M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/></svg>
                            <span>Hợp Đồng &amp; Quyết Toán</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="ai-governance" onclick="navigateToPage('ai-governance')" title="AI Command Center, Text-to-SQL & Phê duyệt AI">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M9 9h6v6H9z"/><path d="M9 1v3M15 1v3M9 20v3M15 20v3M20 9h3M20 14h3M1 9h3M1 14h3"/></svg>
                            <span>AI Command Center</span>
                        </button>
                    </li>

                    <?php else: ?>
                    <!-- ================= ROLE STUDENT / MEDIA (4 MỤC TINH GỌN) ================= -->
                    <li class="u040-section-label"><span>Hoạt động</span></li>
                    <li>
                        <button class="u040-it" type="button" aria-current="page" data-page="calendar" onclick="navigateToPage('calendar')" title="Lịch hoạt động & Sự kiện">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5.5" width="16" height="14.5" rx="3"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/></svg>
                            <span>Lịch Hoạt Động</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="explore-jobs" onclick="navigateToPage('explore-jobs')" title="Khám phá sự kiện & nhận ca trực">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            <span>Sự Kiện &amp; Việc Mới</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="my-shifts" onclick="navigateToPage('my-shifts')" title="Ca đã nhận, nộp minh chứng & thù lao">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                            <span>Việc Của Tôi</span>
                        </button>
                    </li>

                    <li class="u040-section-label"><span>Tài khoản</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="profile-settings" onclick="navigateToPage('profile-settings')" title="Hồ sơ cá nhân, CCCD & Ngân hàng">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <span>Hồ Sơ &amp; Thanh Toán</span>
                        </button>
                    </li>
                    <?php endif; ?>
                </ul>

                <!-- Profile Footer With Nature Illustration & Side Account Flyout -->
                <?php
                $isLoggedIn = !empty($currentUser['id']) && (int)$currentUser['id'] > 0 && ($currentUser['role_name'] ?? '') !== 'Guest';
                ?>
                <div class="u040-user-menu-wrapper snp-card-shell w-100 position-relative" style="margin-top: auto; z-index: 1080;">
                    <?php include __DIR__ . '/sidebar_nature_profile_card.php'; ?>

                    <?php if ($isLoggedIn): ?>

                    <div class="dropdown-menu sidebar-account-flyout p-0 border-0" id="sidebarUserFlyoutMenu" aria-labelledby="sidebarUserMenuBtn">
                        <!-- Current User Header Card -->
                        <div class="p-3 border-bottom" style="background: #FAFAFC; border-color: rgba(0,0,0,0.06) !important; border-top-left-radius: 20px; border-top-right-radius: 20px;">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-circle d-grid place-items-center text-white fw-bold shadow-xs flex-shrink-0" style="width: 38px; height: 38px; background: #EA580C; font-size: 14px;">
                                    <?= mb_substr($currentUser['full_name'] ?? 'U', 0, 1) ?>
                                </div>
                                <div class="overflow-hidden">
                                    <strong class="d-block text-truncate" style="color: #1D1D1F; font-size: 13.5px;"><?= htmlspecialchars($currentUser['full_name'] ?? 'User') ?></strong>
                                    <span class="badge px-2 py-0.5 rounded-pill font-monospace" style="font-size: 10px; background: #F4F4F6; color: #1D1D1F; border: 1px solid rgba(0,0,0,0.08);"><?= htmlspecialchars($snpRoleLabel ?? ($currentUser['role_name'] ?? 'Cộng tác viên')) ?> • <?= htmlspecialchars($currentUser['student_code'] ?? 'CTV') ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Quick Navigation Actions -->
                        <div class="border-bottom d-flex flex-column gap-1" style="padding: 8px 10px; border-color: rgba(0,0,0,0.06) !important;">
                            <a class="dropdown-item rounded-3 d-flex align-items-center gap-3" href="javascript:void(0)" onclick="navigateToPage('profile-settings'); closeSidebarUserMenu();" style="padding: 8px 12px; border: 1px solid transparent; transition: background-color 0.15s ease;">
                                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width: 36px; height: 36px; background: #F8FAFC; border: 1px solid rgba(15, 23, 42, 0.08); color: #334155; font-size: 16px;">
                                    <i class="bi bi-person-gear"></i>
                                </div>
                                <div class="d-flex flex-column justify-content-center overflow-hidden" style="line-height: 1.25;">
                                    <span class="fw-bold text-dark d-block text-truncate" style="font-size: 13px;">Cài Đặt Tài Khoản Cá Nhân</span>
                                    <small class="text-muted d-block text-truncate mt-0.5" style="font-size: 11px;">Hồ sơ, mật khẩu & xóa tài khoản</small>
                                </div>
                            </a>

                            <?php if (($currentUser['role_name'] ?? '') === 'Admin' || (int)($currentUser['role_id'] ?? 0) === 1): ?>
                            <a class="dropdown-item rounded-3 d-flex align-items-center gap-3" href="javascript:void(0)" onclick="navigateToPage('admin-management'); closeSidebarUserMenu();" style="padding: 8px 12px; border: 1px solid transparent; transition: background-color 0.15s ease;">
                                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width: 36px; height: 36px; background: #F4F4F5; border: 1px solid rgba(17, 17, 17, 0.08); color: #1D1D1F; font-size: 16px;">
                                    <i class="bi bi-shield-lock-fill"></i>
                                </div>
                                <div class="d-flex flex-column justify-content-center overflow-hidden" style="line-height: 1.25;">
                                    <span class="fw-bold text-dark d-block text-truncate" style="font-size: 13px;">Cấp Quyền & Nhật Ký Kiểm Toán</span>
                                    <small class="text-muted d-block text-truncate mt-0.5" style="font-size: 11px;">Phân quyền Admin & Audit Trail</small>
                                </div>
                            </a>
                            <?php endif; ?>
                        </div>

                        <!-- Logout Action Only -->
                        <div class="p-2">
                            <a class="dropdown-item py-2 px-2.5 rounded-2 text-danger fw-bold d-flex align-items-center gap-2" href="/auth/logout" style="font-size: 12px;">
                                <i class="bi bi-box-arrow-right fs-6"></i>
                                <span>Đăng Xuất</span>
                            </a>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="dropdown-menu sidebar-account-flyout p-0 border-0" id="sidebarUserFlyoutMenu" aria-labelledby="sidebarUserMenuBtn">
                        <!-- Guest Header Card -->
                        <div class="p-3 border-bottom" style="background: #FAFAFC; border-color: rgba(0,0,0,0.06) !important; border-top-left-radius: 20px; border-top-right-radius: 20px;">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-circle d-grid place-items-center text-secondary fw-bold flex-shrink-0" style="width: 38px; height: 38px; background: #E5E5EA; font-size: 16px;">
                                    <i class="bi bi-person"></i>
                                </div>
                                <div class="overflow-hidden">
                                    <strong class="d-block text-truncate" style="color: #1D1D1F; font-size: 13.5px;">Khách Vãng Lai</strong>
                                    <span class="badge px-2 py-0.5 rounded-pill font-monospace" style="font-size: 10px; background: #F4F4F6; color: #86868B; border: 1px solid rgba(0,0,0,0.08);">Chưa Đăng Nhập</span>
                                </div>
                            </div>
                        </div>

                        <!-- Guest Auth Actions: Login & Register -->
                        <div class="p-2">
                            <a class="dropdown-item py-2 px-2.5 rounded-2 text-dark fw-bold d-flex align-items-center gap-2" href="/auth/login" style="font-size: 12.5px;">
                                <i class="bi bi-box-arrow-in-right fs-6 text-primary"></i>
                                <span>Đăng Nhập Hệ Thống</span>
                            </a>
                            <a class="dropdown-item py-2 px-2.5 rounded-2 text-secondary d-flex align-items-center gap-2 mt-0.5" href="/auth/register" style="font-size: 12.5px;">
                                <i class="bi bi-person-plus fs-6 text-secondary"></i>
                                <span>Đăng Ký Tài Khoản CTV</span>
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </aside>
