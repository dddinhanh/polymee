            <?php
            $ovEvents = $events ?? [];
            $ovShifts = $shifts ?? [];
            $ovAcc = $accountingList ?? [];
            $ovLocations = $locations ?? [];
            $ovRole = $perms['role'] ?? 'CTV';

            $pendingVerifyCount = 0;
            $pendingSchoolSignCount = 0;
            $pendingAccountingCount = 0;
            $myMissingProofCount = 0;
            $curUid = (int)($currentUser['id'] ?? 0);

            foreach ($ovAcc as $accItem) {
                $hasProofItem = !empty($accItem['proof_image_url']) || !empty($accItem['proof_drive_url']);
                $isVerifiedItem = (int)($accItem['lecturer_verified'] ?? 0) === 1;
                $schoolSt = (string)($accItem['school_status'] ?? 'Pending');
                $accSt = (string)($accItem['accounting_status'] ?? 'Pending');

                if ($hasProofItem && !$isVerifiedItem) {
                    $pendingVerifyCount++;
                }
                if ($isVerifiedItem && $schoolSt === 'Pending') {
                    $pendingSchoolSignCount++;
                }
                if ($isVerifiedItem && $accSt === 'Pending') {
                    $pendingAccountingCount++;
                }
                if ((int)($accItem['user_id'] ?? 0) === $curUid && !$hasProofItem) {
                    $myMissingProofCount++;
                }
            }

            $featuredEvents = array_slice($ovEvents, 0, 3);
            $upcomingEvents = array_slice($ovEvents, 0, 4);
            ?>
            <section id="panelOverviewReport" style="display:none !important; flex-direction: column;" class="spa-panel fade-in-up">

                <!-- 1. Studio Odometer KPI Strip (Real DB Counts) -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3 flex-shrink-0 px-1">
                    <div class="d-flex flex-wrap align-items-center gap-4">
                        <div class="d-flex align-items-baseline gap-2">
                            <span class="fw-bold text-dark num-tabular studio-odometer" data-target="<?= count($ovEvents) ?>" style="font-size: 28px; line-height: 1; letter-spacing: -0.03em;"><?= count($ovEvents) ?></span>
                            <span class="text-muted fw-medium" style="font-size: 13px;">Sự kiện</span>
                        </div>
                        <div class="vr opacity-25" style="height: 22px;"></div>
                        <div class="d-flex align-items-baseline gap-2">
                            <span class="fw-bold text-dark num-tabular studio-odometer" data-target="<?= count($ovShifts) ?>" style="font-size: 28px; line-height: 1; letter-spacing: -0.03em;"><?= count($ovShifts) ?></span>
                            <span class="text-muted fw-medium" style="font-size: 13px;">Ca trực</span>
                        </div>
                        <div class="vr opacity-25" style="height: 22px;"></div>
                        <div class="d-flex align-items-baseline gap-2">
                            <span class="fw-bold num-tabular studio-odometer" data-target="<?= count($ovAcc) ?>" style="font-size: 28px; line-height: 1; letter-spacing: -0.03em; color: #EA580C;"><?= count($ovAcc) ?></span>
                            <span class="text-muted fw-medium" style="font-size: 13px;">Hồ sơ nghiệm thu</span>
                        </div>
                    </div>

                    <div class="d-flex flex-wrap align-items-center gap-1.5">
                        <button type="button" class="studio-filter-pill is-active" onclick="filterStudioSessions('all', this)">Tất cả</button>
                        <button type="button" class="studio-filter-pill" onclick="filterStudioSessions('in_progress', this)">Đang mở</button>
                        <button type="button" class="studio-filter-pill" onclick="filterStudioSessions('scheduled', this)">Đã xếp lịch</button>
                    </div>
                </div>

                <!-- 2. Main 2-Column Studio Workspace -->
                <div class="row g-3 flex-1 min-h-0 overflow-hidden" id="overviewMainSplitRow">

                    <!-- Left-Center Column: Real DB Event Cards + Việc cần làm hôm nay -->
                    <div class="col-12 col-lg-8 h-100 min-h-0 d-flex flex-column gap-3 overflow-y-auto pe-1">

                        <!-- Interactive Studio Event Cards Grid (Real DB Events) -->
                        <div class="row g-2.5 flex-shrink-0" id="studioSessionsGrid">
                            <?php if (empty($featuredEvents)): ?>
                            <div class="col-12">
                                <div class="saas-card p-3 bg-white text-muted small">Chưa có sự kiện nào trong cơ sở dữ liệu.</div>
                            </div>
                            <?php else: ?>
                                <?php foreach ($featuredEvents as $idx => $fe): ?>
                                <?php
                                $isFirst = ($idx === 0);
                                $feStatus = $isFirst ? 'in_progress' : 'scheduled';
                                $feStatusLabel = $isFirst ? 'Đang hoạt động' : 'Đã xếp lịch';
                                $feTimeStr = !empty($fe['start_time']) ? date('d/m • H:i', strtotime($fe['start_time'])) : 'Chưa rõ lịch';
                                ?>
                                <div class="col-12 col-md-4">
                                    <div class="studio-session-card <?= $isFirst ? 'is-active-orange' : '' ?> studio-stagger-in" style="--stagger-delay: <?= $idx * 90 ?>ms;" data-status="<?= $feStatus ?>" onclick="openEventWorkspace(<?= (int)$fe['id'] ?>, 1)">
                                        <div class="d-flex align-items-start justify-content-between gap-2" style="min-width: 0;">
                                            <div class="flex-grow-1" style="min-width: 0;">
                                                <div class="studio-session-title" title="<?= htmlspecialchars($fe['title']) ?>"><?= htmlspecialchars($fe['title']) ?></div>
                                                <div class="studio-session-sub text-truncate" style="font-size: 11.5px; margin-top: 3px;"><?= htmlspecialchars($fe['location_name'] ?? 'FPT Polytechnic Đồng Nai') ?></div>
                                            </div>
                                            <span class="studio-arrow-btn flex-shrink-0"><i class="bi bi-arrow-right"></i></span>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between gap-2 pt-2">
                                            <span class="studio-session-meta num-tabular" style="font-size: 11px;"><?= htmlspecialchars($feTimeStr) ?></span>
                                            <button type="button" class="studio-status-pill flex-shrink-0" onclick="toggleStudioSessionActive(event, this.closest('.studio-session-card'), '<?= htmlspecialchars(addslashes($fe['title'])) ?>')">
                                                <span class="studio-status-label"><?= $feStatusLabel ?></span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- Việc cần làm hôm nay (Role-Specific & Real DB Counts) -->
                        <div class="card rounded-3 p-3 d-flex flex-column flex-1 min-h-0 overflow-hidden bg-white" style="border: 1px solid rgba(17, 17, 17, 0.07);">
                            <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom flex-shrink-0" style="border-color: rgba(17, 17, 17, 0.06) !important;">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-check2-square text-dark" style="font-size: 15px;"></i>
                                    <h6 class="fw-bold mb-0 text-dark" style="font-size: 14px;">Việc cần làm hôm nay</h6>
                                </div>
                                <span class="text-muted small" style="font-size: 11.5px;"><?= htmlspecialchars($perms['roleNameDisplay'] ?? '') ?></span>
                            </div>

                            <div class="d-flex flex-column gap-2 overflow-y-auto flex-1 min-h-0 pe-1">
                                <?php if (!empty($perms['canSubmitProof'])): ?>
                                <div class="dash-todo-card">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background: #FFF7ED; color: #EA580C; font-size: 16px;">
                                            <i class="bi bi-upload"></i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0.5" style="font-size: 13.5px;">Nộp minh chứng ca trực</h6>
                                            <div class="text-muted small" style="font-size: 11.5px;"><?= $myMissingProofCount ?> ca trực chưa nộp minh chứng</div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-studio-obsidian btn-sm" style="height: 32px; padding: 0 14px !important; font-size: 11.5px !important;" onclick="navigateToPage('my-shifts')">Xem ca trực</button>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($perms['canVerifyLecturer'])): ?>
                                <div class="dash-todo-card">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background: #FFF7ED; color: #EA580C; font-size: 16px;">
                                            <i class="bi bi-shield-check"></i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0.5" style="font-size: 13.5px;">Duyệt minh chứng CTV</h6>
                                            <div class="text-muted small" style="font-size: 11.5px;"><?= $pendingVerifyCount ?> hồ sơ đã nộp đang chờ xác nhận nghiệm thu</div>
                                        </div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge rounded-pill num-tabular" style="background: #FFF7ED; color: #EA580C; font-size: 11px; padding: 4px 10px; font-weight: 600;"><?= $pendingVerifyCount ?> chờ duyệt</span>
                                        <button type="button" class="btn btn-studio-obsidian btn-sm" style="height: 32px; padding: 0 14px !important; font-size: 11.5px !important;" onclick="navigateToPage('submissions')">Kiểm tra</button>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($perms['canApproveAccounting']) || !empty($perms['canSubmitSchoolSigning'])): ?>
                                <div class="dash-todo-card">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background: #F4F4F5; color: #18181B; font-size: 16px;">
                                            <i class="bi bi-file-earmark-text"></i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0.5" style="font-size: 13.5px;">Ký hợp đồng &amp; Quyết toán thù lao</h6>
                                            <div class="text-muted small" style="font-size: 11.5px;"><?= $pendingSchoolSignCount ?> chờ ký trường • <?= $pendingAccountingCount ?> chờ duyệt chi</div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" style="font-size: 11.5px;" onclick="navigateToPage('accounting')">Mở quyết toán</button>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($perms['canManageRooms'])): ?>
                                <div class="dash-todo-card">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width: 36px; height: 36px; background: #ECFDF5; color: #059669; font-size: 16px;">
                                            <i class="bi bi-building"></i>
                                        </div>
                                        <div>
                                            <h6 class="fw-bold text-dark mb-0.5" style="font-size: 13.5px;">Quản lý phòng &amp; cơ sở vật chất</h6>
                                            <div class="text-muted small" style="font-size: 11.5px;"><?= count($ovLocations) ?> phòng / loại phòng đang vận hành tại cơ sở</div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" style="font-size: 11.5px;" onclick="navigateToPage('rooms-booking')">Quản lý phòng</button>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Upcoming Real Events Timeline -->
                    <div class="col-12 col-lg-4 h-100 min-h-0">
                        <div class="studio-dark-panel">
                            <div class="d-flex align-items-center justify-content-between mb-3 pb-2" style="border-bottom: 1px solid rgba(17, 17, 17, 0.07);">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="bi bi-soundwave" style="color: #EA580C; font-size: 16px;"></i>
                                    <h6 class="fw-bold mb-0 text-dark" style="font-size: 14.5px;">Lịch sắp tới</h6>
                                </div>
                                <button type="button" class="btn btn-sm rounded-circle text-dark d-inline-flex align-items-center justify-content-center" style="width: 28px; height: 28px; background: #F4F4F5; border: 1px solid rgba(17, 17, 17, 0.07);" onclick="navigateToPage('calendar')" title="Mở lịch đầy đủ">
                                    <i class="bi bi-arrow-up-right" style="font-size: 12px;"></i>
                                </button>
                            </div>

                            <div class="d-flex flex-column gap-3 overflow-y-auto flex-1 min-h-0 pe-1">
                                <?php if (empty($upcomingEvents)): ?>
                                <div class="text-muted small">Chưa có lịch sự kiện sắp tới.</div>
                                <?php else: ?>
                                    <?php foreach ($upcomingEvents as $ue): ?>
                                    <div class="studio-dark-timeline-item">
                                        <div class="text-muted num-tabular mb-1" style="font-size: 11px;">
                                            <?= !empty($ue['start_time']) ? date('H:i • d/m/Y', strtotime($ue['start_time'])) : 'Chưa rõ thời gian' ?>
                                        </div>
                                        <div class="studio-dark-card" onclick="openEventWorkspace(<?= (int)$ue['id'] ?>, 1)">
                                            <div class="fw-semibold text-dark text-truncate" style="font-size: 13px;" title="<?= htmlspecialchars($ue['title']) ?>"><?= htmlspecialchars($ue['title']) ?></div>
                                            <div class="text-muted mt-0.5 text-truncate" style="font-size: 11.5px;">
                                                <?= htmlspecialchars($ue['location_name'] ?? 'FPT Polytechnic Đồng Nai') ?> • <?= (int)($ue['total_shifts'] ?? 0) ?> ca trực
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
