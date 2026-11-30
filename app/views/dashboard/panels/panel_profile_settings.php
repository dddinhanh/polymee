            <section id="panelProfileSettings" style="display:none !important;" class="spa-panel fade-in-up">
                <?php 
                $profRoleId = (int)($userProfile['role_id'] ?? 4);
                $profRoleName = $userProfile['role_name'] ?? 'Student';
                $profPerms = RolePermissionHelper::getPermissions($userProfile);
                $profRoleDisplay = $profPerms['roleNameDisplay'] ?? $profRoleName;
                $isCtv = in_array($profRoleId, [4, 6], true) || in_array($profRoleName, ['Student', 'Media', 'CTV', 'Sinh viên'], true);
                ?>
                <!-- BỐ CỤC 2 CỘT PROFILE SAAS CHUẨN MOCKUP IMAGE 11 -->
                <div class="profile-saas-layout">
                    <!-- Cột Trái: Sidebar Menu Tabs Dạng Pill Vertical -->
                    <div class="profile-saas-nav" id="profileSettingsNav">
                        <button type="button" class="profile-nav-pill-btn active" id="profTabBtnCommon" onclick="switchProfileTab('common', this)">
                            <span><i class="bi bi-person nav-icon"></i> Thông tin chung</span>
                        </button>
                        <button type="button" class="profile-nav-pill-btn" id="profTabBtnIdCard" onclick="switchProfileTab('idCard', this)">
                            <span><i class="bi bi-person-vcard nav-icon"></i> Định danh (CCCD)</span>
                            <span class="nav-badge-check"><i class="bi bi-check"></i></span>
                        </button>
                        <button type="button" class="profile-nav-pill-btn" id="profTabBtnBank" onclick="switchProfileTab('bank', this)">
                            <span><i class="bi bi-bank nav-icon"></i> Tài khoản ngân hàng</span>
                            <span class="nav-badge-check"><i class="bi bi-check"></i></span>
                        </button>
                        <button type="button" class="profile-nav-pill-btn" id="profTabBtnSkills" onclick="switchProfileTab('skills', this)">
                            <span><i class="bi bi-stack nav-icon"></i> Kỹ năng & lĩnh vực</span>
                        </button>
                        <button type="button" class="profile-nav-pill-btn" id="profTabBtnSecurity" onclick="switchProfileTab('security', this)">
                            <span><i class="bi bi-lock nav-icon"></i> Bảo mật tài khoản</span>
                        </button>
                    </div>

                    <!-- Cột Phải: Form & Nội Dung Tab -->
                    <div class="flex-1" style="min-width: 0;">
                        <form id="profileSettingsForm" onsubmit="handleProfileUpdate(event)">
                            
                            <!-- TAB PANE 1: THÔNG TIN CHUNG (Chuẩn Mockup Image 11) -->
                            <div class="profile-tab-pane" id="profileTabCommon">
                                
                                <!-- Hero Banner Card Mềm Mại -->
                                <div class="profile-hero-banner mb-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                                    <div class="d-flex align-items-center gap-3.5">
                                        <div class="profile-avatar-wrap">
                                            <img src="https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=300&q=80" alt="Avatar" class="profile-avatar-img" id="profileDisplayAvatar">
                                            <div class="profile-avatar-cam-btn" onclick="openAvatarChangeModal()" title="Đổi ảnh đại diện">
                                                <i class="bi bi-camera-fill"></i>
                                            </div>
                                        </div>
                                        <div>
                                            <h4 class="fw-bold mb-1.5 text-dark" style="font-size: 19px; letter-spacing: -0.3px;" id="profileHeroFullName">
                                                <?= htmlspecialchars($userProfile['full_name'] ?? 'Định Nguyễn Phương Anh') ?>
                                            </h4>
                                            <div class="mb-2">
                                                <span class="profile-role-tag">
                                                    <i class="bi bi-camera-video-fill"></i> CTV Media / Truyền thông
                                                </span>
                                            </div>
                                            <div class="d-flex align-items-center gap-3 text-muted" style="font-size: 12.5px;">
                                                <span>Mã: <strong class="text-dark font-monospace"><?= htmlspecialchars($userProfile['student_code'] ?? 'PI03084') ?></strong></span>
                                                <span style="opacity: 0.4;">|</span>
                                                <span>Email: <span class="text-dark"><?= htmlspecialchars($userProfile['email'] ?? 'phuonganh.pi03084@fpt.edu.vn') ?></span></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div>
                                        <button type="button" class="profile-btn-edit-cover" onclick="triggerToast('Tính năng cập nhật ảnh bìa đang được bật!')">
                                            <i class="bi bi-pencil"></i> Chỉnh sửa ảnh bìa
                                        </button>
                                    </div>
                                </div>

                                <!-- Card Thông Tin Cơ Bản -->
                                <div class="card rounded-3 shadow-xs mb-3" style="border: 1px solid #E2E8F0 !important; background: #FFFFFF;">
                                    <div class="card-body p-3 p-md-4">
                                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #F1F5F9 !important;">
                                            <div class="d-flex align-items-center gap-2">
                                                <i class="bi bi-person text-primary" style="font-size: 17px;"></i>
                                                <h6 class="fw-bold mb-0 text-dark" style="font-size: 14.5px;">Thông tin cơ bản</h6>
                                            </div>
                                            <button type="submit" class="profile-btn-edit-cover" id="btnSaveProfileHeader">
                                                <i class="bi bi-pencil"></i> Chỉnh sửa
                                            </button>
                                        </div>

                                        <div class="row g-3">
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" style="font-size: 12.5px; font-weight: 500; color: #475569;">Họ và tên <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-person"></i></span>
                                                    <input type="text" name="full_name" class="form-control border-start-0" value="<?= htmlspecialchars($userProfile['full_name'] ?? 'Định Nguyễn Phương Anh') ?>" required style="font-size: 13.5px;">
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label d-flex align-items-center justify-content-between" style="font-size: 12.5px; font-weight: 500; color: #475569;">
                                                    <span>Mã định danh / MSSV</span>
                                                    <span class="text-muted" style="font-size: 11px;"><i class="bi bi-lock-fill me-1"></i>Cố định</span>
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-fingerprint"></i></span>
                                                    <input type="text" class="form-control border-start-0 bg-light font-monospace" value="<?= htmlspecialchars($userProfile['student_code'] ?? 'PI03084') ?>" readonly style="font-size: 13.5px;">
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label d-flex align-items-center justify-content-between" style="font-size: 12.5px; font-weight: 500; color: #475569;">
                                                    <span>Email FPT Education</span>
                                                    <span class="text-muted" style="font-size: 11px;"><i class="bi bi-lock-fill me-1"></i>Cố định</span>
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                                                    <input type="email" class="form-control border-start-0 bg-light" value="<?= htmlspecialchars($userProfile['email'] ?? 'phuonganh.pi03084@fpt.edu.vn') ?>" readonly style="font-size: 13.5px;">
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <label class="form-label" style="font-size: 12.5px; font-weight: 500; color: #475569;">Số điện thoại liên hệ <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-telephone"></i></span>
                                                    <input type="tel" name="phone" class="form-control border-start-0 font-monospace" value="<?= htmlspecialchars($userProfile['phone'] ?? '0923456789') ?>" required style="font-size: 13.5px;">
                                                </div>
                                            </div>

                                            <!-- Chip tags Kỹ năng & Lĩnh vực -->
                                            <div class="col-12 mt-3">
                                                <label class="form-label mb-2" style="font-size: 12.5px; font-weight: 500; color: #475569;">Kỹ năng & lĩnh vực phụ trách</label>
                                                <div class="d-flex flex-wrap align-items-center gap-2 mb-1.5" id="profileSkillChipsContainer">
                                                    <span class="profile-chip-tag">
                                                        <i class="bi bi-tag text-muted"></i> Media phóng sự
                                                        <span class="tag-remove-btn" onclick="removeSkillChip(this, 'Media phóng sự')">×</span>
                                                    </span>
                                                    <span class="profile-chip-tag">
                                                        Chụp ảnh sự kiện
                                                        <span class="tag-remove-btn" onclick="removeSkillChip(this, 'Chụp ảnh sự kiện')">×</span>
                                                    </span>
                                                    <span class="profile-chip-tag">
                                                        Hậu kỳ Premiere/Lightroom
                                                        <span class="tag-remove-btn" onclick="removeSkillChip(this, 'Hậu kỳ Premiere/Lightroom')">×</span>
                                                    </span>
                                                    <button type="button" class="profile-chip-add-btn" onclick="promptAddSkillChip()">
                                                        <i class="bi bi-plus"></i> Thêm
                                                    </button>
                                                </div>
                                                <input type="hidden" name="skills" id="inputProfileSkills" value="<?= htmlspecialchars($userProfile['skills'] ?? 'Media phóng sự, Chụp ảnh sự kiện, Hậu kỳ Premiere/Lightroom') ?>">
                                                <div class="text-muted small" style="font-size: 11.5px;">Dùng để gợi ý và phân công công việc phù hợp.</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 3 Thẻ Trạng Thái Chân Trang (Bento 3-Card Footer) -->
                                <div class="row g-3">
                                    <div class="col-12 col-md-4">
                                        <div class="profile-kpi-status-card">
                                            <div class="profile-kpi-icon-wrap" style="background: #DCFCE7; color: #16A34A;">
                                                <i class="bi bi-check-lg"></i>
                                            </div>
                                            <div>
                                                <div class="text-muted" style="font-size: 11.5px; font-weight: 500;">Định danh CCCD</div>
                                                <div class="fw-bold" style="font-size: 13.5px; color: #16A34A;">Đã xác thực</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <div class="profile-kpi-status-card">
                                            <div class="profile-kpi-icon-wrap" style="background: #E0F2FE; color: #0284C7;">
                                                <i class="bi bi-bank"></i>
                                            </div>
                                            <div>
                                                <div class="text-muted" style="font-size: 11.5px; font-weight: 500;">Tài khoản ngân hàng</div>
                                                <div class="fw-bold" style="font-size: 13.5px; color: #0284C7;">Đã liên kết</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <div class="profile-kpi-status-card">
                                            <div class="profile-kpi-icon-wrap" style="background: #EFF6FF; color: #2563EB;">
                                                <i class="bi bi-pie-chart-fill"></i>
                                            </div>
                                            <div>
                                                <div class="text-muted" style="font-size: 11.5px; font-weight: 500;">Hồ sơ hoàn thiện</div>
                                                <div class="fw-bold" style="font-size: 14.5px; color: #2563EB;">100%</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB PANE 2: ĐỊNH DANH CCCD -->
                            <div class="profile-tab-pane d-none" id="profileTabIdCard">
                                <div class="card rounded-3 shadow-xs p-3 p-md-4" style="border: 1px solid #E2E8F0 !important;">
                                    <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-person-vcard text-primary me-2"></i>Định danh Căn Cước Công Dân (CCCD / VNeID)</h6>
                                    <div class="row g-3">
                                        <div class="col-12 col-md-6">
                                            <label class="form-label" style="font-size: 12.5px;">Số CCCD (12 số) <span class="text-danger">*</span></label>
                                            <input type="text" name="id_card_number" class="form-control font-monospace" value="<?= htmlspecialchars($userProfile['id_card_number'] ?? '079203004812') ?>" required>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label" style="font-size: 12.5px;">Ảnh Chụp VNeID Mức 2</label>
                                            <input type="url" name="vneid_image_url" class="form-control" value="<?= htmlspecialchars($userProfile['vneid_image_url'] ?? '') ?>" placeholder="https://...">
                                        </div>
                                        <div class="col-12 text-end pt-2">
                                            <button type="submit" class="btn btn-primary rounded-pill px-4">Lưu thông tin CCCD</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB PANE 3: TÀI KHOẢN NGÂN HÀNG -->
                            <div class="profile-tab-pane d-none" id="profileTabBank">
                                <div class="card rounded-3 shadow-xs p-3 p-md-4" style="border: 1px solid #E2E8F0 !important;">
                                    <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-bank text-primary me-2"></i>Tài khoản ngân hàng nhận thù lao ca trực</h6>
                                    <div class="row g-3">
                                        <div class="col-12 col-md-6">
                                            <label class="form-label" style="font-size: 12.5px;">Ngân hàng thụ hưởng <span class="text-danger">*</span></label>
                                            <input type="text" name="bank_name" class="form-control" value="<?= htmlspecialchars($userProfile['bank_name'] ?? 'MB Bank') ?>" required>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label" style="font-size: 12.5px;">Số tài khoản (STK) <span class="text-danger">*</span></label>
                                            <input type="text" name="bank_account_number" class="form-control font-monospace" value="<?= htmlspecialchars($userProfile['bank_account_number'] ?? '0923456789') ?>" required>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label" style="font-size: 12.5px;">Tên chủ tài khoản (In hoa) <span class="text-danger">*</span></label>
                                            <input type="text" name="bank_account_name" class="form-control text-uppercase font-monospace" value="<?= htmlspecialchars($userProfile['bank_account_name'] ?? 'DINH NGUYEN PHUONG ANH') ?>" required>
                                        </div>
                                        <div class="col-12 text-end pt-2">
                                            <button type="submit" class="btn btn-primary rounded-pill px-4">Lưu thông tin ngân hàng</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB PANE 4: KỸ NĂNG & LĨNH VỰC -->
                            <div class="profile-tab-pane d-none" id="profileTabSkills">
                                <div class="card rounded-3 shadow-xs p-3 p-md-4" style="border: 1px solid #E2E8F0 !important;">
                                    <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-stack text-primary me-2"></i>Kỹ năng chuyên môn & Lĩnh vực phụ trách</h6>
                                    <p class="text-muted small">Trợ lý AI PolyMee sẽ tự động quét các kỹ năng này để ưu tiên đề xuất bạn vào các ca trực sự kiện thích hợp nhất.</p>
                                    <textarea class="form-control" rows="4" placeholder="Nhập các kỹ năng phân cách bằng dấu phẩy..."><?= htmlspecialchars($userProfile['skills'] ?? 'Media phóng sự, Chụp ảnh sự kiện, Hậu kỳ Premiere/Lightroom') ?></textarea>
                                    <div class="text-end pt-3">
                                        <button type="submit" class="btn btn-primary rounded-pill px-4">Lưu kỹ năng</button>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB PANE 5: BẢO MẬT TÀI KHOẢN -->
                            <div class="profile-tab-pane d-none" id="profileTabSecurity">
                                <div class="card rounded-3 shadow-xs p-3 p-md-4" style="border: 1px solid #E2E8F0 !important;">
                                    <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-shield-lock text-primary me-2"></i>Bảo mật tài khoản & Đổi mật khẩu</h6>
                                    <div class="row g-3" style="max-width: 500px;">
                                        <div class="col-12">
                                            <label class="form-label" style="font-size: 12.5px;">Mật khẩu mới</label>
                                            <input type="password" name="new_password" class="form-control" placeholder="Nhập mật khẩu mới (bỏ trống nếu giữ nguyên)...">
                                        </div>
                                        <div class="col-12 text-end pt-2">
                                            <button type="submit" class="btn btn-primary rounded-pill px-4">Cập nhật mật khẩu</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </section>
