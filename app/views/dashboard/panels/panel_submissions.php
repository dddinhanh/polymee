            <?php
            $subAllRows = $accountingList ?? [];
            $subTotalCount = count($subAllRows);
            $subPendingCount = 0;
            $subNeedsMoreCount = 0;
            $subApprovedCount = 0;
            $subUnsubmittedCount = 0;
            foreach ($subAllRows as $r) {
                $hasPr = !empty($r['proof_image_url']);
                $isVer = (int)($r['lecturer_verified'] ?? 0) === 1;
                $st = strtolower((string)($r['status'] ?? ''));
                if ($isVer) {
                    $subApprovedCount++;
                } elseif (str_contains($st, 'reject') || str_contains($st, 'supplement') || str_contains($st, 'needs')) {
                    $subNeedsMoreCount++;
                } elseif ($hasPr) {
                    $subPendingCount++;
                } else {
                    $subUnsubmittedCount++;
                }
            }
            ?>
            <section class="spa-panel" id="panelSubmissions" style="display:none !important; flex-direction: column;">
                <div class="sub-pro-shell">

                    <!-- CỘT TRÁI: 4 KPI CARDS + BỘ LỌC + BẢNG HỒ SƠ + PHÂN TRANG -->
                    <div class="sub-pro-left">

                        <!-- 4 KPI Summary Cards -->
                        <div class="sub-pro-kpi-grid">
                            <div class="sub-pro-kpi-card">
                                <div class="sub-pro-kpi-icon" style="background: #F3E8FF; color: #6D28D9;">
                                    <i class="bi bi-folder2-open"></i>
                                </div>
                                <div>
                                    <div class="sub-pro-kpi-val num-tabular" id="subKpiTotal"><?= $subTotalCount ?></div>
                                    <div class="sub-pro-kpi-lbl">Tổng hồ sơ</div>
                                </div>
                            </div>
                            <div class="sub-pro-kpi-card">
                                <div class="sub-pro-kpi-icon" style="background: #FEF3C7; color: #D97706;">
                                    <i class="bi bi-clock"></i>
                                </div>
                                <div>
                                    <div class="sub-pro-kpi-val num-tabular" id="subKpiPending"><?= $subPendingCount ?></div>
                                    <div class="sub-pro-kpi-lbl">Chờ duyệt</div>
                                </div>
                            </div>
                            <div class="sub-pro-kpi-card">
                                <div class="sub-pro-kpi-icon" style="background: #DBEAFE; color: #2563EB;">
                                    <i class="bi bi-file-earmark-text"></i>
                                </div>
                                <div>
                                    <div class="sub-pro-kpi-val num-tabular" id="subKpiNeedsMore"><?= $subNeedsMoreCount ?></div>
                                    <div class="sub-pro-kpi-lbl">Cần bổ sung</div>
                                </div>
                            </div>
                            <div class="sub-pro-kpi-card">
                                <div class="sub-pro-kpi-icon" style="background: #DCFCE7; color: #16A34A;">
                                    <i class="bi bi-check-circle"></i>
                                </div>
                                <div>
                                    <div class="sub-pro-kpi-val num-tabular" id="subKpiApproved"><?= $subApprovedCount ?></div>
                                    <div class="sub-pro-kpi-lbl">Đã duyệt</div>
                                </div>
                            </div>
                        </div>

                        <!-- Bảng Danh Sách Minh Chứng -->
                        <div class="sub-pro-table-card">
                            <!-- Status Filter Pills -->
                            <div class="sub-pro-pill-tabs" id="subStatusTabs">
                                <button type="button" class="sub-pro-pill is-active" data-sub-tab="all" onclick="setSubmissionsFilterTab('all')">
                                    Tất cả (<span id="subTabCountAll"><?= $subTotalCount ?></span>)
                                </button>
                                <button type="button" class="sub-pro-pill" data-sub-tab="pending" onclick="setSubmissionsFilterTab('pending')">
                                    Chờ duyệt (<span id="subTabCountPending"><?= $subPendingCount ?></span>)
                                </button>
                                <button type="button" class="sub-pro-pill" data-sub-tab="needs_more" onclick="setSubmissionsFilterTab('needs_more')">
                                    Cần bổ sung (<span id="subTabCountNeedsMore"><?= $subNeedsMoreCount ?></span>)
                                </button>
                                <button type="button" class="sub-pro-pill" data-sub-tab="approved" onclick="setSubmissionsFilterTab('approved')">
                                    Đã duyệt (<span id="subTabCountApproved"><?= $subApprovedCount ?></span>)
                                </button>
                                <button type="button" class="sub-pro-pill" data-sub-tab="unsubmitted" onclick="setSubmissionsFilterTab('unsubmitted')">
                                    Chưa nộp (<span id="subTabCountUnsubmitted"><?= $subUnsubmittedCount ?></span>)
                                </button>
                            </div>

                            <!-- Search, Filter & Export Toolbar -->
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2.5 flex-shrink-0">
                                <div class="input-group input-group-sm flex-1" style="min-width: 200px;">
                                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                                    <input type="text" class="form-control form-control-sm border-start-0 ps-0" id="subSearchInput" placeholder="Tìm CTV, sự kiện, ca trực..." oninput="subCurrentPage=1; renderSubmissionsMasterList()">
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                    <select class="form-select form-select-sm" id="subTypeFilter" onchange="subCurrentPage=1; renderSubmissionsMasterList()" style="width: 145px;">
                                        <option value="">Bộ lọc: Tất cả</option>
                                        <option value="media">CTV Media / Drive</option>
                                        <option value="logistics">CTV Hậu cần</option>
                                    </select>
                                    <button type="button" class="btn btn-sm btn-light border d-inline-flex align-items-center gap-1.5" onclick="exportAccountingCSV()" style="font-size: 12px; border-radius: 8px; height: 31px;">
                                        <i class="bi bi-download"></i>
                                        <span>Xuất CSV</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Data Table -->
                            <div class="table-responsive flex-1 overflow-y-auto overflow-x-hidden" style="min-height: 0;">
                                <table class="sub-pro-table align-middle" id="submissionsMasterTable">
                                    <thead class="sticky-th">
                                        <tr>
                                            <th style="width: 28%;">CTV</th>
                                            <th style="width: 35%;">Sự kiện &amp; Ca trực</th>
                                            <th style="width: 16%;">Minh chứng</th>
                                            <th style="width: 16%;">Trạng thái</th>
                                            <th style="width: 36px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="submissionsMasterTbody">
                                        <!-- Rendered dynamically by renderSubmissionsMasterList() -->
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination Footer -->
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2.5 mt-2 border-top flex-shrink-0" style="border-color: #F1F5F9 !important;">
                                <div class="text-muted num-tabular" id="subPaginationInfo" style="font-size: 12px;">
                                    Hiển thị 0 / 0 hồ sơ
                                </div>
                                <div class="d-flex align-items-center gap-1" id="subPaginationControls"></div>
                            </div>
                        </div>
                    </div>

                    <!-- CỘT PHẢI: CHI TIẾT MINH CHỨNG INSPECTOR -->
                    <aside class="sub-pro-inspector" id="subInspectorPanel">
                        <div class="d-flex align-items-center justify-content-between px-3.5 py-2.5 border-bottom flex-shrink-0" style="border-color: #E2E8F0 !important;">
                            <h6 class="fw-bold text-dark mb-0" style="font-size: 14.5px;">Chi tiết minh chứng</h6>
                            <button type="button" class="btn btn-sm btn-light border-0 p-1 rounded-2 text-muted" onclick="closeSubmissionsInspector()" title="Thu gọn bảng chi tiết">
                                <i class="bi bi-x-lg" style="font-size: 12px;"></i>
                            </button>
                        </div>

                        <!-- Inspector Body (Dynamic) -->
                        <div class="flex-1 d-flex flex-column overflow-hidden" style="min-height: 0;" id="subInspectorContent">
                            <div class="p-4 text-center text-muted my-auto" style="font-size: 12.5px;">
                                <i class="bi bi-inbox d-block mb-2" style="font-size: 26px; color: #94A3B8;"></i>
                                Chọn một hồ sơ ở danh sách bên trái để xem chi tiết minh chứng và thẩm định.
                            </div>
                        </div>
                    </aside>

                </div>
            </section>
