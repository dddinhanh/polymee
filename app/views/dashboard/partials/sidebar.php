    <aside class="u040-wrapper">
        <div class="ux u040 is-wide" id="lucianSideRail">
            <nav class="u040-rail" aria-label="Main menu">
                <!-- Top Brand (With Official School Logo) -->
                <div class="u040-top">
                    <div class="u040-school-box" title="FPT Polytechnic">
                        <img src="/assets/images/fpt_polytechnic_logo.png" alt="FPT Polytechnic" style="height: 20px; width: auto; max-width: 100%; object-fit: contain;">
                    </div>
                    <span class="u040-name">Poly<strong style="color:var(--ux-accent);">Mee</strong></span>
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
                    <!-- ================= ROLE ADMIN ================= -->
                    <li class="u040-section-label"><span>Tổng quan</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="overview-report" onclick="navigateToPage('overview-report')" title="Dashboard báo cáo hệ thống">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                            <span>Dashboard Báo Cáo</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" aria-current="page" data-page="calendar" onclick="navigateToPage('calendar')" title="Lịch hoạt động & phân rã ca trực">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5.5" width="16" height="14.5" rx="3"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/></svg>
                            <span>Lịch Hoạt Động</span>
                        </button>
                    </li>

                    <li class="u040-section-label"><span>Quản lý</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="user-roles" onclick="navigateToPage('user-roles')" title="Quản lý tài khoản & phân quyền">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><circle cx="12" cy="11" r="3"/></svg>
                            <span>Tài Khoản & Phân Quyền</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="audit-trail" onclick="navigateToPage('audit-trail')" title="Nhật ký hoạt động hệ thống (Audit Trail)">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>
                            <span>Nhật Ký Hoạt Động</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="events" onclick="navigateToPage('events')" title="Quản lý sự kiện">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="2"/><rect x="13" y="4" width="7" height="7" rx="2"/><rect x="4" y="13" width="7" height="7" rx="2"/><rect x="13" y="13" width="7" height="7" rx="2"/></svg>
                            <span>Sự Kiện</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="student-payroll-profile" onclick="navigateToPage('student-payroll-profile')" title="Cộng tác viên & Hồ sơ định danh">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            <span>Cộng Tác Viên</span>
                        </button>
                    </li>

                    <li class="u040-section-label"><span>Vận hành</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="rooms-booking" onclick="navigateToPage('rooms-booking')" title="Phòng & Đặt lịch">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10M7 12h10M7 16h6"/></svg>
                            <span>Phòng & Đặt Lịch</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="submissions" onclick="navigateToPage('submissions')" title="Thẩm định nghiệm thu minh chứng">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19.5V13M5 9V4.5M12 19.5V11M12 7V4.5M19 19.5V15M19 11V4.5M3 13h4M10 7h4M17 15h4"/></svg>
                            <span>Nghiệm Thu</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="accounting" onclick="navigateToPage('accounting')" title="Hợp đồng & Thanh toán quyết toán">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 7h6M9 11h6M9 15h4M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/></svg>
                            <span>Hợp Đồng & Thanh Toán</span>
                        </button>
                    </li>

                    <li class="u040-section-label"><span>Hệ thống</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="profile-settings" onclick="navigateToPage('profile-settings')" title="Cài đặt hệ thống">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                            <span>Cài Đặt</span>
                        </button>
                    </li>

                    <?php elseif ($roleCode === 'LECTURER'): ?>
                    <!-- ================= ROLE ORGANIZER (GIẢNG VIÊN / BTC) ================= -->
                    <li class="u040-section-label"><span>Tổng quan</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="overview-report" onclick="navigateToPage('overview-report')" title="Dashboard báo cáo tổ chức">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                            <span>Dashboard Báo Cáo</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" aria-current="page" data-page="calendar" onclick="navigateToPage('calendar')" title="Lịch hoạt động & phân rã ca trực">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5.5" width="16" height="14.5" rx="3"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/></svg>
                            <span>Lịch Hoạt Động</span>
                        </button>
                    </li>

                    <li class="u040-section-label"><span>Tổ chức sự kiện</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="events" onclick="navigateToPage('events')" title="Quản lý sự kiện">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="4" width="7" height="7" rx="2"/><rect x="13" y="4" width="7" height="7" rx="2"/><rect x="4" y="13" width="7" height="7" rx="2"/><rect x="13" y="13" width="7" height="7" rx="2"/></svg>
                            <span>Quản Lý Sự Kiện</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="shifts-sessions" onclick="navigateToPage('shifts-sessions')" title="Buổi hoạt động & ca trực">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                            <span>Buổi Hoạt Động & Ca Trực</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="ctv-assignments" onclick="navigateToPage('ctv-assignments')" title="Cộng tác viên & Phân công nhiệm vụ">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            <span>CTV & Phân Công</span>
                        </button>
                    </li>

                    <li class="u040-section-label"><span>Nghiệm thu</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="submissions" onclick="navigateToPage('submissions')" title="Duyệt minh chứng ảnh hiện trường & Google Drive">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 19.5V13M5 9V4.5M12 19.5V11M12 7V4.5M19 19.5V15M19 11V4.5M3 13h4M10 7h4M17 15h4"/></svg>
                            <span>Duyệt Minh Chứng</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="contract-dossier" onclick="navigateToPage('contract-dossier')" title="Hợp đồng nghiệm thu điện tử">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zM14 9V3.5L18.5 8H14zM8 13h8M8 17h5"/></svg>
                            <span>Hợp Đồng Nghiệm Thu</span>
                        </button>
                    </li>

                    <li class="u040-section-label"><span>Thống kê</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="event-reports" onclick="navigateToPage('event-reports')" title="Báo cáo hiệu quả sự kiện">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                            <span>Báo Cáo Sự Kiện</span>
                        </button>
                    </li>

                    <?php elseif ($roleCode === 'STAFF'): ?>
                    <!-- ================= ROLE STAFF (HÀNH CHÍNH / CSVC) ================= -->
                    <li class="u040-section-label"><span>Tổng quan</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="overview-report" onclick="navigateToPage('overview-report')" title="Dashboard báo cáo vận hành">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                            <span>Dashboard Báo Cáo</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" aria-current="page" data-page="calendar" onclick="navigateToPage('calendar')" title="Lịch hoạt động & CSVC">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5.5" width="16" height="14.5" rx="3"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/></svg>
                            <span>Lịch Hoạt Động</span>
                        </button>
                    </li>

                    <li class="u040-section-label"><span>Vận hành</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="rooms-booking" onclick="navigateToPage('rooms-booking')" title="Phòng & Thiết bị">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10M7 12h10M7 16h6"/></svg>
                            <span>Phòng & Thiết Bị</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="room-calendar" onclick="navigateToPage('room-calendar')" title="Lịch đặt phòng">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/></svg>
                            <span>Lịch Đặt Phòng</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="student-payroll-profile" onclick="navigateToPage('student-payroll-profile')" title="Hồ sơ CTV & CCCD / STK">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                            <span>Hồ Sơ CTV</span>
                        </button>
                    </li>

                    <li class="u040-section-label"><span>Tài chính</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="contract-dossier" onclick="navigateToPage('contract-dossier')" title="Hợp đồng & Trình ký chữ ký số">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zM14 9V3.5L18.5 8H14zM8 13h8M8 17h5"/></svg>
                            <span>Hợp Đồng & Trình Ký</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="accounting" onclick="navigateToPage('accounting')" title="Thanh toán & Quyết toán thù lao">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 7h6M9 11h6M9 15h4M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/></svg>
                            <span>Thanh Toán & Quyết Toán</span>
                        </button>
                    </li>

                    <li class="u040-section-label"><span>Theo dõi</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="staff-reports" onclick="navigateToPage('staff-reports')" title="Báo cáo vận hành">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                            <span>Báo Cáo</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="audit-trail" onclick="navigateToPage('audit-trail')" title="Nhật ký hoạt động kiểm toán">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg>
                            <span>Nhật Ký Hoạt Động</span>
                        </button>
                    </li>

                    <?php else: ?>
                    <!-- ================= ROLE STUDENT / MEDIA (CTV) ================= -->
                    <li class="u040-section-label"><span>Tổng quan</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="overview-report" onclick="navigateToPage('overview-report')" title="Dashboard của tôi">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>
                            <span>Dashboard Của Tôi</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" aria-current="page" data-page="calendar" onclick="navigateToPage('calendar')" title="Lịch hoạt động & đăng ký ca">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5.5" width="16" height="14.5" rx="3"/><path d="M4 10h16M8.5 3.5v4M15.5 3.5v4"/></svg>
                            <span>Lịch Hoạt Động</span>
                        </button>
                    </li>

                    <li class="u040-section-label"><span>Công việc</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="explore-jobs" onclick="navigateToPage('explore-jobs')" title="Khám phá cơ hội nhận ca trực">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                            <span>Khám Phá Công Việc</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="my-shifts" onclick="navigateToPage('my-shifts')" title="Công việc của tôi đã đăng ký">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 11l8-6.5 8 6.5V19a1 1 0 0 1-1 1h-4.5v-5h-5v5H5a1 1 0 0 1-1-1z"/></svg>
                            <span>Công Việc Của Tôi</span>
                        </button>
                    </li>
                    <li>
                        <button class="u040-it" type="button" data-page="my-proof-submission" onclick="navigateToPage('my-proof-submission')" title="Nghiệm thu, nộp minh chứng & kết quả chi trả thù lao">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                            <span>Nghiệm Thu & Minh Chứng</span>
                        </button>
                    </li>

                    <li class="u040-section-label"><span>Tài chính</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="my-contracts" onclick="navigateToPage('my-contracts')" title="Hợp đồng điện tử & Thù lao nhận được">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                            <span>Hợp Đồng & Thù Lao</span>
                        </button>
                    </li>

                    <li class="u040-section-label"><span>Cá nhân</span></li>
                    <li>
                        <button class="u040-it" type="button" data-page="profile-settings" onclick="navigateToPage('profile-settings')" title="Hồ sơ cá nhân & CCCD / STK">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <span>Hồ Sơ Cá Nhân</span>
                        </button>
                    </li>
                    <?php endif; ?>
                </ul>

                <!-- Profile Footer With Side Account Flyout (Never Covers Navigation) -->
                <?php
                $isLoggedIn = !empty($currentUser['id']) && (int)$currentUser['id'] > 0 && ($currentUser['role_name'] ?? '') !== 'Guest';
                ?>
                <div class="u040-user-menu-wrapper w-100 position-relative" style="margin-top: auto; z-index: 1080;">
                    <?php if ($isLoggedIn): ?>
                    <button class="u040-me w-100 border-0 text-start d-flex align-items-center" type="button" id="sidebarUserMenuBtn" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" title="Tài khoản cá nhân & Đăng xuất">
                        <i aria-hidden="true"><?= mb_substr($currentUser['full_name'] ?? 'U', 0, 1) ?></i>
                        <span class="flex-grow-1 overflow-hidden text-truncate">
                            <?= htmlspecialchars($currentUser['full_name'] ?? 'User') ?>
                            <small><?= htmlspecialchars($currentUser['role_name'] ?? 'Sinh viên') ?> • <?= htmlspecialchars($currentUser['student_code'] ?? 'CTV') ?></small>
                        </span>
                        <svg class="u040-chevron d-none d-md-block flex-shrink-0 ms-auto me-1" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="opacity: 0.45; transition: transform 0.2s;"><polyline points="9 18 15 12 9 6"></polyline></svg>
                    </button>

                    <div class="dropdown-menu sidebar-account-flyout p-0 border-0" id="sidebarUserFlyoutMenu" aria-labelledby="sidebarUserMenuBtn">
                        <!-- Current User Header Card -->
                        <div class="p-3 border-bottom" style="background: #FAFAFC; border-color: rgba(0,0,0,0.06) !important; border-top-left-radius: 20px; border-top-right-radius: 20px;">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="rounded-circle d-grid place-items-center text-white fw-bold shadow-xs flex-shrink-0" style="width: 38px; height: 38px; background: #EA580C; font-size: 14px;">
                                    <?= mb_substr($currentUser['full_name'] ?? 'U', 0, 1) ?>
                                </div>
                                <div class="overflow-hidden">
                                    <strong class="d-block text-truncate" style="color: #1D1D1F; font-size: 13.5px;"><?= htmlspecialchars($currentUser['full_name'] ?? 'User') ?></strong>
                                    <span class="badge px-2 py-0.5 rounded-pill font-monospace" style="font-size: 10px; background: #F4F4F6; color: #1D1D1F; border: 1px solid rgba(0,0,0,0.08);"><?= htmlspecialchars($currentUser['role_name'] ?? 'Sinh viên') ?> • <?= htmlspecialchars($currentUser['student_code'] ?? 'CTV') ?></span>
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
                                <div class="d-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width: 36px; height: 36px; background: #F0F9FF; border: 1px solid rgba(2, 132, 199, 0.18); color: #0284C7; font-size: 16px;">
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
                    <button class="u040-me w-100 border-0 text-start d-flex align-items-center" type="button" id="sidebarUserMenuBtn" data-bs-toggle="dropdown" data-bs-display="static" aria-expanded="false" title="Đăng nhập / Đăng ký">
                        <i aria-hidden="true" style="background:#E5E5EA; color:#48484A;"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></i>
                        <span class="flex-grow-1 overflow-hidden text-truncate">
                            Khách Vãng Lai
                            <small>Chưa đăng nhập • Nhấp để vào</small>
                        </span>
                        <svg class="u040-chevron d-none d-md-block flex-shrink-0 ms-auto me-1" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="opacity: 0.45; transition: transform 0.2s;"><polyline points="9 18 15 12 9 6"></polyline></svg>
                    </button>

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
