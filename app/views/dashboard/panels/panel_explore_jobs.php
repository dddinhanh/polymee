            <?php
            $nowTsExplore = time();
            $upcomingExploreShifts = array_values(array_filter($shifts ?? [], function ($s) use ($nowTsExplore) {
                $startRaw = (string)($s['start_time'] ?? '');
                if ($startRaw === '') return false;
                $startTs = strtotime($startRaw);
                if ($startTs === false || $startTs < $nowTsExplore) return false;
                $shiftType = strtoupper((string)($s['shift_type'] ?? 'FACILITY'));
                if ($shiftType === 'NONE') return false;
                $evStatus = (string)($s['event_status'] ?? '');
                if (in_array($evStatus, ['Cancelled', 'Completed'], true)) return false;
                return true;
            }));
            usort($upcomingExploreShifts, fn($a, $b) => strcmp((string)($a['start_time'] ?? ''), (string)($b['start_time'] ?? '')));

            $classifyExploreShift = function (array $s): array {
                $shiftType = strtoupper((string)($s['shift_type'] ?? 'FACILITY'));
                $haystack = mb_strtolower((string)($s['name'] ?? '') . ' ' . (string)($s['skill_required'] ?? '') . ' ' . (string)($s['event_title'] ?? ''));
                if ($shiftType === 'MEDIA' || preg_match('/media|quay|chụp|ảnh|phim|truyền thông|recap|livestream/u', $haystack)) {
                    return ['cat' => 'media', 'label' => 'Media / Truyền thông', 'bg' => '#F3E8FF', 'color' => '#9333EA'];
                }
                if (preg_match('/kỹ thuật|âm thanh|ánh sáng|lab|trình chiếu|micro|\bit\b|mạng|máy chiếu|pitching/u', $haystack)) {
                    return ['cat' => 'tech', 'label' => 'Kỹ thuật / CSVC', 'bg' => '#EFF6FF', 'color' => '#2563EB'];
                }
                if (preg_match('/lễ tân|đón tiếp|đón khách|hướng dẫn|check-in|checkin|khách mời|ngoại giao/u', $haystack)) {
                    return ['cat' => 'reception', 'label' => 'Lễ tân & Đón tiếp', 'bg' => '#DCFCE7', 'color' => '#15803D'];
                }
                return ['cat' => 'logistics', 'label' => 'Hậu cần sự kiện', 'bg' => '#FFF7ED', 'color' => '#C2410C'];
            };
            ?>
            <section id="panelExploreJobs" style="display:none !important; flex-direction: column;" class="spa-panel fade-in-up">

                <!-- Category Filter Pills & Status -->
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2.5 mb-3.5">
                    <div class="pm-underline-filter-bar" id="exploreCategoryFilters">
                        <button type="button" class="cal-view-btn active" data-cat="all" onclick="filterExploreJobs('all', this)">Tất cả công việc</button>
                        <button type="button" class="cal-view-btn" data-cat="media" onclick="filterExploreJobs('media', this)"><i class="bi bi-camera-video me-1"></i>Media &amp; Quay chụp</button>
                        <button type="button" class="cal-view-btn" data-cat="tech" onclick="filterExploreJobs('tech', this)"><i class="bi bi-tools me-1"></i>Kỹ thuật &amp; Âm thanh</button>
                        <button type="button" class="cal-view-btn" data-cat="reception" onclick="filterExploreJobs('reception', this)"><i class="bi bi-people me-1"></i>Lễ tân &amp; Đón tiếp</button>
                        <button type="button" class="cal-view-btn" data-cat="logistics" onclick="filterExploreJobs('logistics', this)"><i class="bi bi-box-seam me-1"></i>Hậu cần &amp; Setup</button>
                    </div>
                    <span class="badge rounded-pill fw-semibold px-3 py-1.5" id="exploreJobsCountBadge" style="background: #F4F4F5; color: #1D1D1F; font-size: 12px; border: 1px solid rgba(17,17,17,0.07);">
                        <i class="bi bi-briefcase-fill me-1"></i><?= count($upcomingExploreShifts) ?> ca trực sắp tới
                    </span>
                </div>

                <!-- Lưới Thẻ Công Việc (Job Cards Grid - 3 Cột, nạp dữ liệu thực từ CSDL & đồng bộ realtime) -->
                <div class="job-card-grid" id="exploreJobCardsContainer">
                    <?php if (empty($upcomingExploreShifts)): ?>
                    <div class="saas-job-card w-100 text-center py-5" style="grid-column: 1 / -1; align-items: center; justify-content: center;">
                        <i class="bi bi-calendar-check text-muted mb-2" style="font-size: 28px;"></i>
                        <div class="fw-bold text-dark mb-1">Chưa có ca trực sắp diễn ra</div>
                        <div class="text-muted small">Các sự kiện và ca trực mới tạo chưa diễn ra sẽ tự động hiển thị tại đây.</div>
                    </div>
                    <?php else: ?>
                    <?php foreach ($upcomingExploreShifts as $s): ?>
                    <?php
                        $meta = $classifyExploreShift($s);
                        $shiftId = (int)$s['id'];
                        $approvedQty = (int)($s['approved_qty'] ?? 0);
                        $targetQty = max(1, (int)($s['target_qty'] ?? 1));
                        $pct = min(100, (int)round(($approvedQty / $targetQty) * 100));
                        $isFull = $approvedQty >= $targetQty;
                        $isMine = !empty($s['is_registered_by_me']);
                        $remunVal = (int)($s['remuneration_amount'] ?? 150000);
                        $startTs = strtotime((string)$s['start_time']);
                        $endTs = !empty($s['end_time']) ? strtotime((string)$s['end_time']) : false;
                        $dateLabel = $startTs ? date('d/m/Y', $startTs) : '';
                        $timeLabel = ($startTs ? date('H:i', $startTs) : '08:00') . ' – ' . ($endTs ? date('H:i', $endTs) : '12:00');
                        $locLabel = (string)($s['session_location_name'] ?? $s['location_name'] ?? 'Cơ sở FPT Polytechnic');
                        $progressText = $approvedQty === 0
                            ? "0/{$targetQty} CTV (Đang tuyển gấp)"
                            : ($isFull ? "Đã đủ {$approvedQty}/{$targetQty} CTV" : "Đã duyệt {$approvedQty}/{$targetQty} CTV");
                        $barClass = $approvedQty === 0 ? 'bg-warning' : ($isFull ? 'bg-success' : 'bg-primary');
                        $barWidth = $approvedQty === 0 ? 12 : $pct;
                    ?>
                    <div class="saas-job-card" data-category="<?= htmlspecialchars($meta['cat'], ENT_QUOTES, 'UTF-8') ?>" data-shift-id="<?= $shiftId ?>">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2 gap-2">
                                <span class="job-card-tag" style="background: <?= $meta['bg'] ?>; color: <?= $meta['color'] ?>;"><?= htmlspecialchars($meta['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="job-card-remun"><?= number_format($remunVal, 0, ',', '.') ?> đ/ca</span>
                            </div>
                            <h6 class="fw-bold text-dark mb-1" style="font-size: 14.5px;"><?= htmlspecialchars((string)($s['name'] ?? 'Ca trực'), ENT_QUOTES, 'UTF-8') ?></h6>
                            <div class="text-primary small fw-semibold mb-2" style="font-size: 12px;"><i class="bi bi-calendar-event me-1"></i><?= htmlspecialchars((string)($s['event_title'] ?? 'Sự kiện FPT Polytechnic'), ENT_QUOTES, 'UTF-8') ?></div>

                            <div class="d-flex flex-column gap-1 text-muted small mb-3" style="font-size: 12px;">
                                <div><i class="bi bi-clock me-1.5 text-muted"></i><?= htmlspecialchars($dateLabel . ' • ' . $timeLabel, ENT_QUOTES, 'UTF-8') ?></div>
                                <div><i class="bi bi-geo-alt me-1.5 text-muted"></i><?= htmlspecialchars($locLabel, ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                        </div>

                        <div>
                            <div class="d-flex align-items-center justify-content-between text-muted small mb-1.5" style="font-size: 11px;">
                                <span>Tiến độ nhận ca:</span>
                                <span class="fw-bold text-dark"><?= htmlspecialchars($progressText, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="progress mb-3" style="height: 5px; border-radius: 4px;">
                                <div class="progress-bar <?= $barClass ?>" role="progressbar" style="width: <?= $barWidth ?>%;"></div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-light border rounded-pill flex-1 fw-medium" onclick="openShiftDrawer(<?= $shiftId ?>)" style="font-size: 12px;">Chi tiết</button>
                                <?php if ($isMine): ?>
                                <button type="button" class="btn btn-sm btn-success rounded-pill flex-1 fw-semibold" onclick="navigateToPage('my-shifts')" style="height: 32px; font-size: 12px;"><i class="bi bi-check2 me-1"></i>Đã đăng ký</button>
                                <?php else: ?>
                                <?php if ($isFull): ?>
                                <button type="button" class="btn btn-sm btn-light border rounded-pill flex-1 fw-semibold text-muted" disabled style="height: 32px; font-size: 12px;">Đã đủ CTV</button>
                                <?php else: ?>
                                <button type="button" class="btn btn-sm btn-studio-obsidian rounded-pill flex-1 fw-semibold" onclick="registerShiftFromWorkspace(<?= $shiftId ?>)" style="height: 32px; font-size: 12px;">Đăng ký ca</button>
                                <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
