            <section id="panelCtvAssignments" style="display:none !important; flex-direction: column;" class="spa-panel fade-in-up">
                <div class="saas-card flex-1 overflow-hidden d-flex flex-column h-100">
                    <div class="saas-card-header flex-shrink-0 d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 border-bottom">
                        <div>
                            <h3 class="fw-bold mb-0 text-dark" style="font-size: 16px;">CTV & Phân Công Nhiệm Vụ</h3>
                            <small class="text-muted">Theo dõi danh sách cộng tác viên đã được gán vào từng ca trực sự kiện</small>
                        </div>
                        <span class="badge bg-light text-dark border px-3 py-1.5 rounded-pill font-monospace">
                            Tổng phân công: <?= count($accountingList ?? []) ?> ca
                        </span>
                    </div>
                    <div class="table-responsive flex-1 overflow-y-auto">
                        <table class="saas-table">
                            <thead>
                                <tr>
                                    <th>Cộng Tác Viên</th>
                                    <th>Mã SV & Liên Hệ</th>
                                    <th>Ca Trực Được Gán</th>
                                    <th>Thời Gian Ca</th>
                                    <th>Nghiệm Thu</th>
                                    <th class="text-end">Hành Động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($accountingList as $a): ?>
                                <tr>
                                    <td onclick="openCtvProfileDrawer(<?= $a['user_id'] ?>)">
                                        <div class="d-flex align-items-center gap-2.5">
                                            <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold shadow-2xs" style="width:34px; height:34px; background: #EA580C; font-size:13px;">
                                                <?= mb_substr($a['full_name'], 0, 1) ?>
                                            </div>
                                            <div>
                                                <strong class="text-dark d-block"><?= htmlspecialchars($a['full_name']) ?></strong>
                                                <small class="text-muted"><?= htmlspecialchars($a['ctv_type'] === 'MEDIA' ? 'CTV Media' : 'CTV Hậu Cần') ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge font-monospace bg-light text-dark border px-2 py-0.5 rounded-pill"><?= htmlspecialchars($a['student_code']) ?></span>
                                        <div class="small text-muted mt-0.5"><?= htmlspecialchars($a['phone'] ?: $a['email']) ?></div>
                                    </td>
                                    <td>
                                        <strong class="text-dark d-block"><?= htmlspecialchars($a['shift_name']) ?></strong>
                                        <small class="text-muted"><?= htmlspecialchars($a['event_title']) ?></small>
                                    </td>
                                    <td>
                                        <span class="font-monospace text-dark small"><?= date('H:i', strtotime($a['start_time'])) ?> - <?= date('H:i', strtotime($a['end_time'])) ?></span>
                                        <div class="small text-muted"><?= date('d/m/Y', strtotime($a['start_time'])) ?></div>
                                    </td>
                                    <td>
                                        <?php if (!empty($a['lecturer_verified'])): ?>
                                            <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check2-circle me-1"></i>Đã duyệt</span>
                                        <?php else: ?>
                                            <span class="badge rounded-pill bg-warning-subtle text-warning border border-warning-subtle"><i class="bi bi-clock me-1"></i>Chờ duyệt</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1.5">
                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1" onclick="openProofDrawer(<?= $a['assignment_id'] ?>)">
                                                Minh chứng
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1" onclick="promptCancelAssignment(<?= $a['assignment_id'] ?>, '<?= htmlspecialchars($a['full_name']) ?>', '<?= htmlspecialchars($a['shift_name']) ?>')">
                                                Hủy
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- =========================================================
                 PANEL 14: PHÒNG ỐC, THIẾT BỊ & ĐẶT LỊCH (ROOMS & FACILITIES)
                 ========================================================= -->
