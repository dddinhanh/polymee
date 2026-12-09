            <section id="panelProfileSettings" style="display:none !important;" class="spa-panel fade-in-up">
                <?php
                $profPerms = RolePermissionHelper::getPermissions($userProfile);
                $profRole = $profPerms['role'] ?? 'CTV';
                $profRoleDisplay = $profPerms['roleNameDisplay'] ?? ($userProfile['role_name'] ?? 'Cộng tác viên (CTV)');
                $profRoleDesc = $profPerms['roleDesc'] ?? '';

                // Xác định tab theo quyền & nghiệp vụ thực tế (hỗ trợ cả tài khoản nhiều role)
                $hasCtvProfile = !empty($profPerms['canSubmitProof']) || !empty($profPerms['canViewMyProfile']) || !empty($profPerms['canViewMyShifts']);
                $hasAdminRolesTab = !empty($profPerms['canManageRoles']);
                $hasWorkInfo = (!$hasAdminRolesTab) && (!empty($profPerms['canCreateShift']) || !empty($profPerms['canApproveAccounting']) || !empty($profPerms['canVerifyLecturer']));

                // Dữ liệu thực tế từ CSDL
                $profFullName = trim((string)($userProfile['full_name'] ?? 'Định Nguyễn Phương Anh')) ?: 'Định Nguyễn Phương Anh';
                $profStudentCode = trim((string)($userProfile['student_code'] ?? ''));
                $profEmail = trim((string)($userProfile['email'] ?? ''));
                $profPhone = trim((string)($userProfile['phone'] ?? ''));
                $profDepartment = trim((string)($userProfile['department'] ?? ''));
                $profIdCard = trim((string)($userProfile['id_card_number'] ?? ''));
                $profVneidUrl = trim((string)($userProfile['vneid_image_url'] ?? ''));
                $profBankName = trim((string)($userProfile['bank_name'] ?? ''));
                $profBankNumber = trim((string)($userProfile['bank_account_number'] ?? ''));
                $profBankAccountName = trim((string)($userProfile['bank_account_name'] ?? ''));
                $profSkillsRaw = trim((string)($userProfile['skills'] ?? ''));
                $profSkillsArr = array_values(array_filter(array_map('trim', explode(',', $profSkillsRaw)), static fn($v) => $v !== ''));

                // Avatar initials
                $nameParts = preg_split('/\s+/', $profFullName) ?: [];
                $initials = '';
                if (count($nameParts) >= 2) {
                    $initials = mb_strtoupper(mb_substr($nameParts[0], 0, 1) . mb_substr(end($nameParts), 0, 1));
                } elseif (count($nameParts) === 1 && $nameParts[0] !== '') {
                    $initials = mb_strtoupper(mb_substr($nameParts[0], 0, 2));
                } else {
                    $initials = 'PM';
                }

                // Mask dữ liệu nhạy cảm
                $maskSensitive = static function (string $val): string {
                    $len = strlen($val);
                    if ($len === 0) return 'Chưa cập nhật';
                    if ($len <= 4) return str_repeat('•', $len);
                    return str_repeat('•', max(4, $len - 4)) . substr($val, -4);
                };
                $maskedIdCard = $maskSensitive($profIdCard);
                $maskedBankNo = $maskSensitive($profBankNumber);

                // Tính độ hoàn thiện thực tế
                if ($hasCtvProfile) {
                    $ctvChecks = [
                        $profFullName !== '',
                        $profPhone !== '',
                        !empty($profSkillsArr),
                        $profIdCard !== '',
                        $profBankName !== '' && $profBankNumber !== '' && $profBankAccountName !== ''
                    ];
                    $completionPct = (int)round((count(array_filter($ctvChecks)) / count($ctvChecks)) * 100);
                } else {
                    $staffChecks = [$profFullName !== '', $profPhone !== '', $profDepartment !== ''];
                    $completionPct = (int)round((count(array_filter($staffChecks)) / count($staffChecks)) * 100);
                }

                // Phiên đăng nhập PHP hiện tại (dữ liệu thực từ server)
                $curSessId = session_id();
                $maskedSessId = $curSessId !== '' ? (substr($curSessId, 0, 6) . '••••' . substr($curSessId, -4)) : 'Phiên hiện tại';
                $curIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
                $curUa = $_SERVER['HTTP_USER_AGENT'] ?? 'Trình duyệt hiện tại';
                $browserLabel = 'Trình duyệt Web';
                if (stripos($curUa, 'Edg') !== false) $browserLabel = 'Microsoft Edge';
                elseif (stripos($curUa, 'Chrome') !== false) $browserLabel = 'Google Chrome';
                elseif (stripos($curUa, 'Firefox') !== false) $browserLabel = 'Mozilla Firefox';
                elseif (stripos($curUa, 'Safari') !== false) $browserLabel = 'Apple Safari';
                $osLabel = 'Desktop';
                if (stripos($curUa, 'Mac') !== false) $osLabel = 'macOS';
                elseif (stripos($curUa, 'Windows') !== false) $osLabel = 'Windows';
                elseif (stripos($curUa, 'iPhone') !== false || stripos($curUa, 'Android') !== false) $osLabel = 'Mobile';
                ?>

                <div class="profile-saas-layout">
                    <!-- CỘT TRÁI: SIDEBAR MENU CHUẨN HÓA THEO QUYỀN & NGHIỆP VỤ -->
                    <nav class="profile-saas-nav" id="profileSettingsNav" aria-label="Điều hướng cài đặt tài khoản">
                        <button type="button" class="profile-nav-pill-btn active" id="profTabBtnCommon" onclick="switchProfileTab('common', this)">
                            <span><i class="bi bi-person nav-icon"></i> Thông tin cá nhân</span>
                        </button>

                        <?php if ($hasCtvProfile): ?>
                        <button type="button" class="profile-nav-pill-btn" id="profTabBtnCtvProfile" onclick="switchProfileTab('ctvProfile', this)">
                            <span><i class="bi bi-stack nav-icon"></i> Hồ sơ CTV</span>
                        </button>
                        <button type="button" class="profile-nav-pill-btn" id="profTabBtnIdentityPay" onclick="switchProfileTab('identityPay', this)">
                            <span><i class="bi bi-credit-card-2-front nav-icon"></i> Định danh &amp; Thanh toán</span>
                            <?php if ($profIdCard !== '' && $profBankNumber !== ''): ?>
                                <span class="nav-badge-check" title="Đã cập nhật đủ"><i class="bi bi-check"></i></span>
                            <?php endif; ?>
                        </button>
                        <?php endif; ?>

                        <?php if ($hasWorkInfo): ?>
                        <button type="button" class="profile-nav-pill-btn" id="profTabBtnWorkInfo" onclick="switchProfileTab('workInfo', this)">
                            <span><i class="bi bi-briefcase nav-icon"></i> Thông tin công tác</span>
                        </button>
                        <?php endif; ?>

                        <?php if ($hasAdminRolesTab): ?>
                        <button type="button" class="profile-nav-pill-btn" id="profTabBtnRolesAccess" onclick="switchProfileTab('rolesAccess', this)">
                            <span><i class="bi bi-key nav-icon"></i> Vai trò &amp; Quyền truy cập</span>
                        </button>
                        <?php endif; ?>

                        <button type="button" class="profile-nav-pill-btn" id="profTabBtnSecurity" onclick="switchProfileTab('security', this)">
                            <span><i class="bi bi-shield-lock nav-icon"></i> Bảo mật tài khoản</span>
                        </button>
                    </nav>

                    <!-- CỘT PHẢI: NỘI DUNG CHI TIẾT -->
                    <div class="flex-grow-1" style="min-width: 0; width: 100%;">
                        <form id="profileSettingsForm" onsubmit="handleProfileUpdate(event)">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(SessionHelper::getCsrfToken()) ?>">

                            <!-- TAB 1: THÔNG TIN CÁ NHÂN -->
                            <div class="profile-tab-pane" id="profileTabCommon">
                                <!-- Hero Summary -->
                                <div class="profile-hero-banner mb-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="profile-avatar-wrap">
                                            <div class="profile-avatar-initials" aria-hidden="true"><?= htmlspecialchars($initials) ?></div>
                                        </div>
                                        <div>
                                            <h4 class="fw-bold mb-1 text-dark" style="font-size: 18px; letter-spacing: -0.02em;" id="profileHeroFullName">
                                                <?= htmlspecialchars($profFullName) ?>
                                            </h4>
                                            <div class="mb-1.5">
                                                <span class="profile-role-tag">
                                                    <i class="bi bi-person-badge"></i> <?= htmlspecialchars($profRoleDisplay) ?>
                                                </span>
                                            </div>
                                            <div class="d-flex flex-wrap align-items-center gap-2 text-muted" style="font-size: 12.5px;">
                                                <?php if ($profStudentCode !== ''): ?>
                                                <span>Mã: <strong class="text-dark font-monospace"><?= htmlspecialchars($profStudentCode) ?></strong></span>
                                                <span style="opacity: 0.4;">|</span>
                                                <?php endif; ?>
                                                <span>Email: <span class="text-dark"><?= htmlspecialchars($profEmail) ?></span></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-md-end">
                                        <span class="badge rounded-pill px-2.5 py-1.5" style="background: #ECFDF5; color: #059669; font-weight: 600; font-size: 12px;">
                                            <i class="bi bi-circle-fill me-1" style="font-size: 7px;"></i> Đang hoạt động
                                        </span>
                                    </div>
                                </div>

                                <!-- Form Thông tin cơ bản -->
                                <div class="profile-surface-card mb-3">
                                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #F1F5F9 !important;">
                                        <div class="d-flex align-items-center gap-2">
                                            <i class="bi bi-person text-dark" style="font-size: 16px;"></i>
                                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 14px;">Thông tin cơ bản</h6>
                                        </div>
                                        <button type="submit" class="btn btn-dark btn-sm rounded-pill px-3" id="btnSaveProfile">
                                            <i class="bi bi-check2 me-1"></i> Lưu thay đổi
                                        </button>
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-12 col-md-6">
                                            <label class="form-label" style="font-size: 12.5px; font-weight: 500; color: #475569;">Họ và tên <span class="text-danger">*</span></label>
                                            <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($profFullName) ?>" required style="font-size: 13.5px;">
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label d-flex align-items-center justify-content-between" style="font-size: 12.5px; font-weight: 500; color: #475569;">
                                                <span>Mã định danh / MSSV</span>
                                                <span class="text-muted" style="font-size: 11px;"><i class="bi bi-lock-fill me-1"></i>Cố định</span>
                                            </label>
                                            <input type="text" class="form-control bg-light font-monospace" value="<?= htmlspecialchars($profStudentCode) ?>" readonly style="font-size: 13.5px;">
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label d-flex align-items-center justify-content-between" style="font-size: 12.5px; font-weight: 500; color: #475569;">
                                                <span>Email FPT Education</span>
                                                <span class="text-muted" style="font-size: 11px;"><i class="bi bi-lock-fill me-1"></i>Cố định</span>
                                            </label>
                                            <input type="email" class="form-control bg-light" value="<?= htmlspecialchars($profEmail) ?>" readonly style="font-size: 13.5px;">
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label" style="font-size: 12.5px; font-weight: 500; color: #475569;">Số điện thoại liên hệ</label>
                                            <input type="tel" name="phone" class="form-control font-monospace" value="<?= htmlspecialchars($profPhone) ?>" placeholder="09xx xxx xxx" style="font-size: 13.5px;">
                                        </div>
                                    </div>
                                </div>

                                <!-- Dải trạng thái tóm tắt thực tế -->
                                <div class="row g-2.5">
                                    <?php if ($hasCtvProfile): ?>
                                    <div class="col-12 col-md-4">
                                        <div class="profile-kpi-status-card">
                                            <div class="profile-kpi-icon-wrap"><i class="bi bi-person-vcard"></i></div>
                                            <div>
                                                <div class="text-muted" style="font-size: 11.5px;">Định danh CCCD</div>
                                                <div class="fw-bold" style="font-size: 13px; color: <?= $profIdCard !== '' ? '#16A34A' : '#D97706' ?>;">
                                                    <?= $profIdCard !== '' ? 'Đã cập nhật' : 'Chưa cập nhật' ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <div class="profile-kpi-status-card">
                                            <div class="profile-kpi-icon-wrap"><i class="bi bi-bank"></i></div>
                                            <div>
                                                <div class="text-muted" style="font-size: 11.5px;">Tài khoản ngân hàng</div>
                                                <div class="fw-bold" style="font-size: 13px; color: <?= $profBankNumber !== '' ? '#16A34A' : '#D97706' ?>;">
                                                    <?= $profBankNumber !== '' ? 'Đã liên kết' : 'Chưa liên kết' ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <div class="profile-kpi-status-card">
                                            <div class="profile-kpi-icon-wrap"><i class="bi bi-pie-chart"></i></div>
                                            <div>
                                                <div class="text-muted" style="font-size: 11.5px;">Hồ sơ hoàn thiện</div>
                                                <div class="fw-bold text-dark num-tabular" style="font-size: 14px;"><?= $completionPct ?>%</div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php else: ?>
                                    <div class="col-12 col-md-4">
                                        <div class="profile-kpi-status-card">
                                            <div class="profile-kpi-icon-wrap"><i class="bi bi-building"></i></div>
                                            <div>
                                                <div class="text-muted" style="font-size: 11.5px;">Đơn vị / Bộ môn</div>
                                                <div class="fw-bold text-dark text-truncate" style="font-size: 13px; max-width: 170px;">
                                                    <?= htmlspecialchars($profDepartment !== '' ? $profDepartment : 'Chưa cập nhật') ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <div class="profile-kpi-status-card">
                                            <div class="profile-kpi-icon-wrap"><i class="bi bi-shield-check"></i></div>
                                            <div>
                                                <div class="text-muted" style="font-size: 11.5px;">Phạm vi quyền</div>
                                                <div class="fw-bold text-dark" style="font-size: 13px;"><?= htmlspecialchars($profRoleDisplay) ?></div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <div class="profile-kpi-status-card">
                                            <div class="profile-kpi-icon-wrap"><i class="bi bi-check2-circle"></i></div>
                                            <div>
                                                <div class="text-muted" style="font-size: 11.5px;">Hồ sơ cơ bản</div>
                                                <div class="fw-bold text-dark num-tabular" style="font-size: 14px;"><?= $completionPct ?>%</div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- TAB 2 (CTV / MEDIA): HỒ SƠ CTV (KỸ NĂNG & LĨNH VỰC MEDIA + HẬU CẦN) -->
                            <?php if ($hasCtvProfile): ?>
                            <div class="profile-tab-pane d-none" id="profileTabCtvProfile">
                                <div class="profile-surface-card">
                                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #F1F5F9 !important;">
                                        <div>
                                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 14px;"><i class="bi bi-stack me-2"></i>Kỹ năng &amp; Lĩnh vực CTV</h6>
                                            <div class="text-muted" style="font-size: 12px;">Hỗ trợ phân công ca trực cho cả khối Media và Hậu cần sự kiện.</div>
                                        </div>
                                        <button type="submit" class="btn btn-dark btn-sm rounded-pill px-3">
                                            <i class="bi bi-check2 me-1"></i> Lưu hồ sơ CTV
                                        </button>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label mb-2" style="font-size: 12.5px; font-weight: 500; color: #475569;">Kỹ năng đã chọn</label>
                                        <div class="d-flex flex-wrap align-items-center gap-2" id="profileSkillChipsContainer">
                                            <?php foreach ($profSkillsArr as $sk): ?>
                                            <span class="profile-chip-tag">
                                                <?= htmlspecialchars($sk) ?>
                                                <span class="tag-remove-btn" onclick="removeSkillChip(this)">×</span>
                                            </span>
                                            <?php endforeach; ?>
                                            <button type="button" class="profile-chip-add-btn" onclick="promptAddSkillChip()">
                                                <i class="bi bi-plus"></i> Thêm tùy chỉnh
                                            </button>
                                        </div>
                                        <input type="hidden" name="skills" id="inputProfileSkills" value="<?= htmlspecialchars($profSkillsRaw) ?>">
                                    </div>

                                    <div class="row g-3 pt-2 border-top" style="border-color: #F1F5F9 !important;">
                                        <div class="col-12 col-md-6">
                                            <div class="text-muted fw-semibold mb-2" style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.04em;">Gợi ý nhóm Media</div>
                                            <div class="d-flex flex-wrap gap-1.5">
                                                <?php foreach (['Media phóng sự', 'Chụp ảnh sự kiện', 'Quay recap', 'Hậu kỳ Premiere/Lightroom', 'Thiết kế ấn phẩm'] as $presetMedia): ?>
                                                <button type="button" class="profile-preset-chip" onclick="addSkillChipValue('<?= htmlspecialchars($presetMedia, ENT_QUOTES) ?>')">
                                                    <i class="bi bi-plus"></i> <?= htmlspecialchars($presetMedia) ?>
                                                </button>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <div class="text-muted fw-semibold mb-2" style="font-size: 11.5px; text-transform: uppercase; letter-spacing: 0.04em;">Gợi ý nhóm Hậu cần</div>
                                            <div class="d-flex flex-wrap gap-1.5">
                                                <?php foreach (['Hậu cần sự kiện', 'Setup sân khấu', 'Âm thanh - Ánh sáng', 'Lễ tân - Check-in', 'Điều phối hiện trường'] as $presetOps): ?>
                                                <button type="button" class="profile-preset-chip" onclick="addSkillChipValue('<?= htmlspecialchars($presetOps, ENT_QUOTES) ?>')">
                                                    <i class="bi bi-plus"></i> <?= htmlspecialchars($presetOps) ?>
                                                </button>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 3 (CTV / MEDIA): ĐỊNH DANH & THANH TOÁN (GỘP CCCD/VNEID + NGÂN HÀNG + CHE DỮ LIỆU) -->
                            <div class="profile-tab-pane d-none" id="profileTabIdentityPay">
                                <div class="profile-surface-card">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom" style="border-color: #F1F5F9 !important;">
                                        <div>
                                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 14px;"><i class="bi bi-credit-card-2-front me-2"></i>Định danh &amp; Thanh toán thù lao</h6>
                                            <div class="text-muted" style="font-size: 12px;">Áp dụng cho tài khoản có nghiệp vụ nhận thù lao CTV. Dữ liệu nhạy cảm được che mặc định.</div>
                                        </div>
                                        <button type="submit" class="btn btn-dark btn-sm rounded-pill px-3">
                                            <i class="bi bi-check2 me-1"></i> Lưu định danh &amp; STK
                                        </button>
                                    </div>

                                    <div class="row g-3">
                                        <div class="col-12 col-md-6">
                                            <label class="form-label d-flex align-items-center justify-content-between" style="font-size: 12.5px; font-weight: 500; color: #475569;">
                                                <span>Số CCCD (12 số)</span>
                                                <span class="font-monospace text-muted" style="font-size: 11px;"><?= htmlspecialchars($maskedIdCard) ?></span>
                                            </label>
                                            <div class="input-group">
                                                <input type="password" id="inputIdCardNumber" name="id_card_number" class="form-control font-monospace" value="<?= htmlspecialchars($profIdCard) ?>" placeholder="Nhập 12 số CCCD" autocomplete="off" style="font-size: 13.5px;">
                                                <button type="button" class="btn btn-outline-secondary" onclick="toggleSensitiveField('inputIdCardNumber', this)" title="Hiện/Ẩn số CCCD">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label" style="font-size: 12.5px; font-weight: 500; color: #475569;">Liên kết ảnh VNeID Mức 2</label>
                                            <input type="url" name="vneid_image_url" class="form-control" value="<?= htmlspecialchars($profVneidUrl) ?>" placeholder="https://drive.google.com/..." style="font-size: 13.5px;">
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label class="form-label" style="font-size: 12.5px; font-weight: 500; color: #475569;">Ngân hàng thụ hưởng</label>
                                            <input type="text" name="bank_name" class="form-control" value="<?= htmlspecialchars($profBankName) ?>" placeholder="VD: MB Bank, Vietcombank" style="font-size: 13.5px;">
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label class="form-label d-flex align-items-center justify-content-between" style="font-size: 12.5px; font-weight: 500; color: #475569;">
                                                <span>Số tài khoản (STK)</span>
                                                <span class="font-monospace text-muted" style="font-size: 11px;"><?= htmlspecialchars($maskedBankNo) ?></span>
                                            </label>
                                            <div class="input-group">
                                                <input type="password" id="inputBankAccountNumber" name="bank_account_number" class="form-control font-monospace" value="<?= htmlspecialchars($profBankNumber) ?>" placeholder="Nhập số tài khoản" autocomplete="off" style="font-size: 13.5px;">
                                                <button type="button" class="btn btn-outline-secondary" onclick="toggleSensitiveField('inputBankAccountNumber', this)" title="Hiện/Ẩn số tài khoản">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <label class="form-label" style="font-size: 12.5px; font-weight: 500; color: #475569;">Tên chủ tài khoản (In hoa)</label>
                                            <input type="text" name="bank_account_name" class="form-control text-uppercase font-monospace" value="<?= htmlspecialchars($profBankAccountName) ?>" placeholder="NGUYEN VAN A" style="font-size: 13.5px;">
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- TAB (GIẢNG VIÊN / ORGANIZER / STAFF): THÔNG TIN CÔNG TÁC -->
                            <?php if ($hasWorkInfo): ?>
                            <div class="profile-tab-pane d-none" id="profileTabWorkInfo">
                                <div class="profile-surface-card">
                                    <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #F1F5F9 !important;">
                                        <div>
                                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 14px;"><i class="bi bi-briefcase me-2"></i>Thông tin công tác &amp; Đơn vị</h6>
                                            <div class="text-muted" style="font-size: 12px;">Không yêu cầu khai báo CCCD hay tài khoản ngân hàng cá nhân cho vai trò này.</div>
                                        </div>
                                        <button type="submit" class="btn btn-dark btn-sm rounded-pill px-3">
                                            <i class="bi bi-check2 me-1"></i> Lưu đơn vị
                                        </button>
                                    </div>

                                    <div class="row g-3 mb-3">
                                        <div class="col-12 col-md-6">
                                            <label class="form-label" style="font-size: 12.5px; font-weight: 500; color: #475569;">Phòng ban / Bộ môn công tác</label>
                                            <input type="text" name="department" class="form-control" value="<?= htmlspecialchars($profDepartment) ?>" placeholder="VD: Phòng CTSV, Bộ môn Thiết kế đồ họa..." style="font-size: 13.5px;">
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label" style="font-size: 12.5px; font-weight: 500; color: #475569;">Vai trò nghiệp vụ</label>
                                            <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($profRoleDisplay) ?>" readonly style="font-size: 13.5px;">
                                        </div>
                                    </div>

                                    <div class="p-3 rounded-3" style="background: #F9FAFB; border: 1px solid #E5E7EB;">
                                        <div class="fw-semibold text-dark mb-1.5" style="font-size: 12.5px;">Phạm vi nghiệp vụ được cấp</div>
                                        <div class="text-muted mb-2" style="font-size: 12px;"><?= htmlspecialchars($profRoleDesc) ?></div>
                                        <div class="d-flex flex-wrap gap-2">
                                            <?php if (!empty($profPerms['canCreateEvent'])): ?>
                                                <span class="profile-chip-tag"><i class="bi bi-calendar-plus"></i> Tạo sự kiện &amp; ca trực</span>
                                            <?php endif; ?>
                                            <?php if (!empty($profPerms['canVerifyLecturer'])): ?>
                                                <span class="profile-chip-tag"><i class="bi bi-check2-square"></i> Duyệt nghiệm thu</span>
                                            <?php endif; ?>
                                            <?php if (!empty($profPerms['canSubmitSchoolSigning'])): ?>
                                                <span class="profile-chip-tag"><i class="bi bi-pen"></i> Ký duyệt hợp đồng</span>
                                            <?php endif; ?>
                                            <?php if (!empty($profPerms['canApproveAccounting'])): ?>
                                                <span class="profile-chip-tag"><i class="bi bi-cash-coin"></i> Quyết toán thù lao</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- TAB (ADMIN): VAI TRÒ & QUYỀN TRUY CẬP -->
                            <?php if ($hasAdminRolesTab): ?>
                            <div class="profile-tab-pane d-none" id="profileTabRolesAccess">
                                <div class="profile-surface-card">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom" style="border-color: #F1F5F9 !important;">
                                        <div>
                                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 14px;"><i class="bi bi-key me-2"></i>Vai trò &amp; Quyền truy cập hệ thống</h6>
                                            <div class="text-muted" style="font-size: 12px;"><?= htmlspecialchars($profRoleDesc) ?></div>
                                        </div>
                                        <?php if (!empty($profPerms['canViewAdminManagement'])): ?>
                                        <button type="button" class="btn btn-dark btn-sm rounded-pill px-3" onclick="if(typeof switchView==='function'){switchView('adminUsers');}">
                                            <i class="bi bi-people me-1"></i> Mở quản lý phân quyền
                                        </button>
                                        <?php endif; ?>
                                    </div>

                                    <div class="row g-2.5">
                                        <?php
                                        $adminCaps = [
                                            ['Quản trị tài khoản & phân quyền', !empty($profPerms['canManageRoles'])],
                                            ['Xem nhật ký kiểm toán (Audit Logs)', !empty($profPerms['canViewAuditLogs'])],
                                            ['Phê duyệt ký số & quyết toán', !empty($profPerms['canApproveAccounting'])],
                                            ['Tạo & điều phối sự kiện toàn trường', !empty($profPerms['canCreateEvent'])],
                                        ];
                                        foreach ($adminCaps as [$capLabel, $capEnabled]):
                                        ?>
                                        <div class="col-12 col-md-6">
                                            <div class="profile-kpi-status-card justify-content-between">
                                                <span class="fw-medium text-dark" style="font-size: 13px;"><?= htmlspecialchars($capLabel) ?></span>
                                                <span class="badge rounded-pill" style="background: <?= $capEnabled ? '#ECFDF5' : '#F3F4F6' ?>; color: <?= $capEnabled ? '#059669' : '#6B7280' ?>;">
                                                    <?= $capEnabled ? 'Được cấp' : 'Không' ?>
                                                </span>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>

                            <!-- TAB CUỐI (MỌI ROLE): BẢO MẬT TÀI KHOẢN -->
                            <div class="profile-tab-pane d-none" id="profileTabSecurity">
                                <div class="d-flex flex-column gap-3">
                                    <!-- Đổi mật khẩu có xác minh -->
                                    <div class="profile-surface-card">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                            <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 14px;"><i class="bi bi-shield-lock"></i><span>Đổi mật khẩu</span></h6>
                                            <span class="pm-chip"><i class="bi bi-key"></i>Tối thiểu 6 ký tự</span>
                                        </div>
                                        <div class="row g-3" style="max-width: 640px;">
                                            <div class="col-12 col-md-4">
                                                <label class="form-label" style="font-size: 12.5px; font-weight: 500;">Mật khẩu hiện tại</label>
                                                <input type="password" name="current_password" id="profCurrentPassword" class="form-control" placeholder="••••••••" autocomplete="current-password" style="font-size: 13.5px;">
                                            </div>
                                            <div class="col-12 col-md-4">
                                                <label class="form-label" style="font-size: 12.5px; font-weight: 500;">Mật khẩu mới</label>
                                                <input type="password" name="new_password" id="profNewPassword" class="form-control" placeholder="Tối thiểu 6 ký tự" autocomplete="new-password" style="font-size: 13.5px;">
                                            </div>
                                            <div class="col-12 col-md-4">
                                                <label class="form-label" style="font-size: 12.5px; font-weight: 500;">Xác nhận mật khẩu mới</label>
                                                <input type="password" name="confirm_password" id="profConfirmPassword" class="form-control" placeholder="Nhập lại mật khẩu" autocomplete="new-password" style="font-size: 13.5px;">
                                            </div>
                                            <div class="col-12">
                                                <button type="submit" class="btn btn-dark btn-sm rounded-pill px-4">Cập nhật mật khẩu</button>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Phiên đăng nhập hiện tại (chỉ hiển thị trạng thái thực tế từ PHP Session) -->
                                    <div class="profile-surface-card">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                            <div>
                                                <h6 class="fw-bold mb-0 text-dark" style="font-size: 14px;"><i class="bi bi-laptop me-2"></i>Phiên đăng nhập hiện tại</h6>
                                                <div class="text-muted" style="font-size: 12px;">Hệ thống dùng phiên PHP đơn lẻ cho trình duyệt này; chưa lưu danh sách thiết bị từ xa trong CSDL.</div>
                                            </div>
                                            <a href="/auth/logout" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                                                <i class="bi bi-box-arrow-right me-1"></i> Đăng xuất phiên này
                                            </a>
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2.5 rounded-3" style="background: #F9FAFB; border: 1px solid #E5E7EB;">
                                            <div class="d-flex align-items-center gap-2.5">
                                                <i class="bi bi-display text-dark" style="font-size: 18px;"></i>
                                                <div>
                                                    <div class="fw-semibold text-dark" style="font-size: 13px;"><?= htmlspecialchars($browserLabel . ' • ' . $osLabel) ?></div>
                                                    <div class="text-muted font-monospace" style="font-size: 11.5px;">IP: <?= htmlspecialchars($curIp) ?> • Session: <?= htmlspecialchars($maskedSessId) ?></div>
                                                </div>
                                            </div>
                                            <span class="badge rounded-pill" style="background: #ECFDF5; color: #059669;">Đang hoạt động</span>
                                        </div>
                                    </div>

                                    <!-- Vô hiệu hóa / Xóa tài khoản có xác nhận an toàn -->
                                    <div class="profile-surface-card" style="border-color: #FECACA !important;">
                                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                                            <div>
                                                <h6 class="fw-bold mb-1 text-danger" style="font-size: 14px;"><i class="bi bi-exclamation-triangle me-2"></i>Vô hiệu hóa / Xóa tài khoản</h6>
                                                <div class="text-muted" style="font-size: 12px;">Khóa vĩnh viễn quyền truy cập tài khoản và giữ nguyên dữ liệu đối soát kế toán. Yêu cầu nhập mã xác nhận an toàn.</div>
                                            </div>
                                            <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3" onclick="openDeleteAccountModal()">
                                                <i class="bi bi-trash3 me-1"></i> Yêu cầu xóa tài khoản
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </form>
                    </div>
                </div>
            </section>
