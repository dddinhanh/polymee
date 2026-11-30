            <section id="panelShiftsSessions" style="display:none !important; flex-direction: column;" class="spa-panel fade-in-up">
                <div class="saas-card flex-1 overflow-hidden d-flex flex-column h-100">
                    <div class="saas-card-header flex-shrink-0 d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 border-bottom">
                        <div>
                            <h3 class="fw-bold mb-0 text-dark" style="font-size: 16px;">Buổi Hoạt Động & Ca Trực Phân Rã</h3>
                            <small class="text-muted">Quản lý nhu cầu CTV, thời gian và phân công từng buổi hoạt động</small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" onclick="openCreateShiftModal()">
                                <i class="bi bi-plus-lg me-1"></i> Tạo Ca Mới
                            </button>
                        </div>
                    </div>
                    <div class="p-3 border-bottom bg-light flex-shrink-0 d-flex flex-wrap gap-2 align-items-center">
                        <div class="flex-grow-1" style="min-width: 200px;">
                            <input type="text" id="shiftSessionSearch" class="form-control form-control-sm" placeholder="Tìm theo tên ca, sự kiện, địa điểm..." oninput="filterShiftsSessionsTable()">
                        </div>
                        <select id="shiftSessionTypeFilter" class="form-select form-select-sm" style="width: 180px;" onchange="filterShiftsSessionsTable()">
                            <option value="">Tất cả loại ca</option>
                            <option value="FACILITY">Hậu cần / Cơ sở vật chất</option>
                            <option value="MEDIA">Media / Truyền thông</option>
                            <option value="NONE">Không cần CTV</option>
                        </select>
                    </div>
                    <div class="table-responsive flex-1 overflow-y-auto">
                        <table class="saas-table" id="shiftsSessionsTable">
                            <thead>
                                <tr>
                                    <th>Ca Trực</th>
                                    <th>Sự Kiện & Địa Điểm</th>
                                    <th>Thời Gian</th>
                                    <th>Loại Hình</th>
                                    <th>Nhu Cầu CTV</th>
                                    <th>Thù Lao</th>
                                    <th class="text-end">Chi Tiết</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($shifts as $s): ?>
                                <?php 
                                $sType = $s['shift_type'] ?? 'FACILITY';
                                $typeBadge = match($sType) {
                                    'MEDIA' => '<span class="badge rounded-pill bg-warning-subtle text-warning border border-warning-subtle">Media / Ảnh</span>',
                                    'NONE' => '<span class="badge rounded-pill bg-secondary-subtle text-secondary border border-secondary-subtle">Không cần CTV</span>',
                                    default => '<span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle">Hậu cần / Kỹ thuật</span>'
                                };
                                $quota = (int)($s['quota'] ?? 4);
                                $assigned = (int)($s['quota_assigned'] ?? 2);
                                ?>
                                <tr onclick="openShiftDrawer(<?= $s['id'] ?>)">
                                    <td>
                                        <strong class="text-dark d-block"><?= htmlspecialchars($s['name']) ?></strong>
                                        <small class="text-muted"><?= htmlspecialchars($s['notes'] ?? 'Phục vụ chương trình') ?></small>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($s['event_title']) ?></div>
                                        <small class="text-muted"><i class="bi bi-geo-alt me-1 text-danger"></i><?= htmlspecialchars($s['location_name'] ?? 'Hội trường') ?></small>
                                    </td>
                                    <td>
                                        <span class="font-monospace text-dark small"><?= date('H:i', strtotime($s['start_time'])) ?> - <?= date('H:i', strtotime($s['end_time'])) ?></span>
                                        <div class="small text-muted"><?= date('d/m/Y', strtotime($s['start_time'])) ?></div>
                                    </td>
                                    <td><?= $typeBadge ?></td>
                                    <td>
                                        <span class="badge rounded-pill bg-light text-dark border px-2.5 py-1 font-monospace">
                                            <?= $assigned ?> / <?= $quota ?> CTV
                                        </span>
                                    </td>
                                    <td>
                                        <strong class="text-success font-monospace"><?= number_format($s['remuneration_amount'] ?? 150000) ?> đ</strong>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5 py-1" onclick="event.stopPropagation(); openShiftDrawer(<?= $s['id'] ?>)">
                                            <i class="bi bi-chevron-right"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- =========================================================
                 PANEL 13: CỘNG TÁC VIÊN & PHÂN CÔNG (CTV & ASSIGNMENTS)
                 ========================================================= -->
