            <!-- =========================================================
                 PANEL: AI COMMAND CENTER & GOVERNANCE (AI-NATIVE)
                 ========================================================= -->
            <?php if (!empty($perms['canCreateEvent']) || !empty($perms['canViewAuditLogs']) || !empty($perms['canVerifyLecturer'])): ?>
            <?php
            $aiCfg = $aiNativeState['settings'] ?? ['policy_mode' => 'balanced', 'kill_switch' => false, 'offline_mode' => false];
            $aiAlerts = $aiNativeState['alerts'] ?? [];
            $aiApprovals = $aiNativeState['approvals'] ?? [];
            $aiTools = $aiNativeState['tools'] ?? [];
            $aiWorkflows = $aiNativeState['workflows'] ?? [];
            $openAlertsCount = count(array_filter($aiAlerts, static fn($a) => ($a['status'] ?? 'open') === 'open'));
            $pendingApprovalsCount = count(array_filter($aiApprovals, static fn($a) => ($a['status'] ?? '') === 'pending'));
            $permittedToolsCount = count(array_filter($aiTools, static fn($t) => !empty($t['permitted'])));
            $canConfigurePolicy = !empty($perms['canManageRoles']) || !empty($perms['canApproveAccounting']);
            ?>
            <section id="panelAiGovernance" style="display:none !important; flex-direction: column;" class="spa-panel fade-in-up">
                <div class="d-flex flex-column gap-3 h-100 min-h-0">

                    <!-- 1. Governance Top Strip: Policy Mode + Kill Switch + KPIs -->
                    <div class="card rounded-4 p-3 bg-white flex-shrink-0" style="border: 1px solid var(--color-border) !important;">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <div class="d-flex flex-wrap align-items-center gap-3">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="pm-icon-tile is-orange"><i class="bi bi-cpu"></i></span>
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size: 14px;">AI-Native Command Center</div>
                                        <div class="text-muted" style="font-size: 11.5px;">Tool Gateway · Text-to-SQL · Approval Center · Proactive Event Bus</div>
                                    </div>
                                </div>
                                <div class="d-flex align-items-center gap-2 ms-md-2">
                                    <span class="pm-chip num-tabular"><i class="bi bi-tools text-primary"></i><span id="aiGovToolCount"><?= $permittedToolsCount ?></span> tools</span>
                                    <span class="pm-chip num-tabular"><i class="bi bi-hourglass-split text-warning"></i><span id="aiGovPendingCount"><?= $pendingApprovalsCount ?></span> chờ duyệt</span>
                                    <span class="pm-chip num-tabular"><i class="bi bi-bell-fill text-danger"></i><span id="aiGovAlertCount"><?= $openAlertsCount ?></span> cảnh báo</span>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <div class="input-group input-group-sm" style="width: auto;">
                                    <span class="input-group-text bg-light fw-semibold" style="font-size: 11.5px;">Model</span>
                                    <select id="aiActiveModelSelect" class="form-select form-select-sm" style="font-size: 12px;" <?= $canConfigurePolicy ? '' : 'disabled' ?> onchange="PolyMeeAiNative.updateSetting('active_model', this.value)">
                                        <option value="deepseek-flash" <?= ($aiCfg['active_model'] ?? 'deepseek-flash') === 'deepseek-flash' ? 'selected' : '' ?>>deepseek-flash</option>
                                        <option value="deepseek-v4-pro" <?= ($aiCfg['active_model'] ?? '') === 'deepseek-v4-pro' ? 'selected' : '' ?>>deepseek-v4-pro</option>
                                        <option value="deepseek-chat" <?= ($aiCfg['active_model'] ?? '') === 'deepseek-chat' ? 'selected' : '' ?>>deepseek-chat</option>
                                    </select>
                                </div>

                                <div class="input-group input-group-sm" style="width: auto;">
                                    <span class="input-group-text bg-light fw-semibold" style="font-size: 11.5px;">Policy</span>
                                    <select id="aiPolicyModeSelect" class="form-select form-select-sm" style="font-size: 12px;" <?= $canConfigurePolicy ? '' : 'disabled' ?> onchange="PolyMeeAiNative.updateSetting('policy_mode', this.value)">
                                        <option value="safe" <?= ($aiCfg['policy_mode'] ?? '') === 'safe' ? 'selected' : '' ?>>Safe (Duyệt mọi ghi)</option>
                                        <option value="balanced" <?= ($aiCfg['policy_mode'] ?? '') === 'balanced' ? 'selected' : '' ?>>Balanced (Duyệt rủi ro cao)</option>
                                        <option value="advanced" <?= ($aiCfg['policy_mode'] ?? '') === 'advanced' ? 'selected' : '' ?>>Advanced (Tự động theo RBAC)</option>
                                    </select>
                                </div>

                                <button type="button" id="aiOfflineModeBtn" class="btn btn-sm rounded-pill px-3 fw-semibold <?= !empty($aiCfg['offline_mode']) ? 'btn-dark' : 'btn-outline-secondary' ?>" <?= $canConfigurePolicy ? '' : 'disabled' ?> onclick="PolyMeeAiNative.toggleSettingFlag('offline_mode')">
                                    <i class="bi bi-wifi-off me-1"></i>Offline Fallback: <span id="aiOfflineModeLabel"><?= !empty($aiCfg['offline_mode']) ? 'ON' : 'OFF' ?></span>
                                </button>

                                <button type="button" id="aiKillSwitchBtn" class="btn btn-sm rounded-pill px-3 fw-semibold <?= !empty($aiCfg['kill_switch']) ? 'btn-danger' : 'btn-outline-danger' ?>" <?= $canConfigurePolicy ? '' : 'disabled' ?> onclick="PolyMeeAiNative.toggleSettingFlag('kill_switch')">
                                    <i class="bi bi-shield-slash me-1"></i>Kill Switch: <span id="aiKillSwitchLabel"><?= !empty($aiCfg['kill_switch']) ? 'ĐANG KHÓA' : 'TẮT' ?></span>
                                </button>

                                <button type="button" class="btn btn-sm btn-dark rounded-pill px-3 fw-semibold" onclick="PolyMeeAiNative.openCommandBar()">
                                    <i class="bi bi-command me-1"></i>⌘K
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Navigation Pills inside AI Command Center -->
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 flex-shrink-0">
                        <ul class="nav nav-pills gap-1.5" id="aiGovTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 12.5px;" data-bs-toggle="pill" data-bs-target="#aiGovTabSql" type="button" role="tab">
                                    <i class="bi bi-database-check me-1"></i>Text-to-SQL
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 12.5px;" data-bs-toggle="pill" data-bs-target="#aiGovTabApprovals" type="button" role="tab">
                                    <i class="bi bi-check2-circle me-1"></i>Approval Center (<span id="aiGovTabPendingBadge"><?= $pendingApprovalsCount ?></span>)
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 12.5px;" data-bs-toggle="pill" data-bs-target="#aiGovTabAlerts" type="button" role="tab">
                                    <i class="bi bi-lightning-charge me-1"></i>Proactive Alerts &amp; Workflows
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 12.5px;" data-bs-toggle="pill" data-bs-target="#aiGovTabAudit" type="button" role="tab">
                                    <i class="bi bi-shield-lock me-1"></i>Tool Registry &amp; AI Audit
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link rounded-pill px-3 py-1.5 fw-semibold" style="font-size: 12.5px;" data-bs-toggle="pill" data-bs-target="#aiGovTabKnowledge" type="button" role="tab">
                                    <i class="bi bi-book me-1"></i>RAG Quy Chế &amp; Memory
                                </button>
                            </li>
                        </ul>

                        <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-semibold" onclick="PolyMeeAiNative.refreshGovernance(true)">
                            <i class="bi bi-arrow-clockwise me-1"></i>Làm mới dữ liệu
                        </button>
                    </div>

                    <!-- 3. Tab Panels -->
                    <div class="tab-content flex-1 min-h-0 overflow-hidden d-flex flex-column">

                        <!-- TAB A: TEXT-TO-SQL LIVE CONSOLE -->
                        <div class="tab-pane fade show active h-100 overflow-y-auto" id="aiGovTabSql" role="tabpanel">
                            <div class="card rounded-4 p-3.5 bg-white" style="border: 1px solid var(--color-border) !important;">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2.5">
                                    <div>
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 14px;">Truy vấn dữ liệu bằng tiếng Việt (Read-Only Text-to-SQL)</h6>
                                        <div class="text-muted" style="font-size: 12px;">Chỉ cho phép lệnh <code>SELECT / WITH</code>, tự động chặn truy vấn ghi và bảo vệ cột PII.</div>
                                    </div>
                                </div>

                                <form onsubmit="event.preventDefault(); PolyMeeAiNative.runSqlConsole();" class="d-flex flex-wrap gap-2 mb-2.5">
                                    <input type="text" id="aiSqlQuestionInput" class="form-control flex-1" style="min-width: 240px; font-size: 13px; border-radius: var(--radius-sm);" placeholder="Ví dụ: Thống kê các ca trực đang thiếu CTV hoặc tổng hợp ngân sách thù lao từng sự kiện...">
                                    <button type="submit" class="btn btn-dark px-3.5 fw-semibold" style="border-radius: var(--radius-sm); font-size: 12.5px;">
                                        <i class="bi bi-play-fill me-1"></i>Chạy truy vấn
                                    </button>
                                </form>

                                <div class="d-flex flex-wrap gap-1.5 mb-3">
                                    <button type="button" class="btn btn-light btn-sm border rounded-pill" style="font-size: 11.5px;" onclick="PolyMeeAiNative.runSqlPreset('Thống kê các ca trực hiện đang thiếu CTV')">Ca trực thiếu CTV</button>
                                    <button type="button" class="btn btn-light btn-sm border rounded-pill" style="font-size: 11.5px;" onclick="PolyMeeAiNative.runSqlPreset('Tổng hợp tình hình nghiệm thu và thù lao theo từng sự kiện')">Ngân sách &amp; thù lao</button>
                                    <button type="button" class="btn btn-light btn-sm border rounded-pill" style="font-size: 11.5px;" onclick="PolyMeeAiNative.runSqlPreset('Thống kê hoạt động và điểm tích cực của sinh viên CTV')">Điểm tích cực CTV</button>
                                    <button type="button" class="btn btn-light btn-sm border rounded-pill" style="font-size: 11.5px;" onclick="PolyMeeAiNative.runSqlPreset('Thống kê danh sách phòng và tần suất tổ chức sự kiện')">Tần suất sử dụng phòng</button>
                                </div>

                                <div id="aiSqlResultBox" class="border rounded-3 p-3 bg-light" style="min-height: 180px;">
                                    <div class="text-muted text-center py-4" style="font-size: 12.5px;">
                                        Nhập câu hỏi tiếng Việt hoặc chọn gợi ý phía trên để AI sinh câu SQL an toàn và hiển thị bảng dữ liệu thực tế.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB B: APPROVAL CENTER (HUMAN-IN-THE-LOOP) -->
                        <div class="tab-pane fade h-100 overflow-y-auto" id="aiGovTabApprovals" role="tabpanel">
                            <div class="card rounded-4 p-3.5 bg-white" style="border: 1px solid var(--color-border) !important;">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <div>
                                        <h6 class="fw-bold mb-0 text-dark" style="font-size: 14px;">Human-in-the-Loop Approval Center</h6>
                                        <div class="text-muted" style="font-size: 12px;">Các thao tác rủi ro cao hoặc chạy dưới Policy <code>Safe</code> sẽ tạm giữ tại đây trước khi ghi vào CSDL.</div>
                                    </div>
                                </div>
                                <div id="aiApprovalsListContainer" class="d-flex flex-column gap-2.5">
                                    <div class="text-muted text-center py-4" style="font-size: 12.5px;">Đang tải danh sách yêu cầu phê duyệt...</div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB C: PROACTIVE ALERTS & WORKFLOWS -->
                        <div class="tab-pane fade h-100 overflow-y-auto" id="aiGovTabAlerts" role="tabpanel">
                            <div class="row g-3">
                                <div class="col-12 col-lg-7">
                                    <div class="card rounded-4 p-3.5 bg-white h-100" style="border: 1px solid var(--color-border) !important;">
                                        <div class="d-flex align-items-center justify-content-between mb-3">
                                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 14px;">Cảnh báo chủ động (Proactive Alerts)</h6>
                                            <button type="button" class="btn btn-sm btn-warning fw-semibold rounded-pill px-3" onclick="PolyMeeAiNative.scanAnomalies()">
                                                <i class="bi bi-radar me-1"></i>Quét bất thường ngay
                                            </button>
                                        </div>
                                        <div id="aiAlertsListContainer" class="d-flex flex-column gap-2"></div>
                                    </div>
                                </div>
                                <div class="col-12 col-lg-5">
                                    <div class="card rounded-4 p-3.5 bg-white h-100" style="border: 1px solid var(--color-border) !important;">
                                        <h6 class="fw-bold mb-2 text-dark" style="font-size: 14px;">Event-Driven Workflows</h6>
                                        <?php if ($canConfigurePolicy): ?>
                                        <form onsubmit="event.preventDefault(); PolyMeeAiNative.createWorkflowFromPrompt();" class="d-flex gap-1.5 mb-3">
                                            <input type="text" id="aiWorkflowPromptInput" class="form-control form-control-sm" style="font-size: 12px;" placeholder="Mô tả workflow mới bằng tiếng Việt...">
                                            <button type="submit" class="btn btn-sm btn-dark px-2.5 flex-shrink-0" style="font-size: 11.5px;">Tạo</button>
                                        </form>
                                        <?php endif; ?>
                                        <div id="aiWorkflowsListContainer" class="d-flex flex-column gap-2"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB D: TOOL REGISTRY & AI AUDIT LOGS -->
                        <div class="tab-pane fade h-100 overflow-y-auto" id="aiGovTabAudit" role="tabpanel">
                            <div class="row g-3">
                                <div class="col-12 col-xl-5">
                                    <div class="card rounded-4 p-3.5 bg-white" style="border: 1px solid var(--color-border) !important;">
                                        <h6 class="fw-bold mb-2.5 text-dark" style="font-size: 14px;">Tool Registry (RBAC-Scoped)</h6>
                                        <div id="aiToolRegistryContainer" class="d-flex flex-column gap-2"></div>
                                    </div>
                                </div>
                                <div class="col-12 col-xl-7">
                                    <div class="card rounded-4 p-3.5 bg-white" style="border: 1px solid var(--color-border) !important;">
                                        <h6 class="fw-bold mb-2.5 text-dark" style="font-size: 14px;">AI Audit Trail &amp; Rollback</h6>
                                        <div class="table-responsive">
                                            <table class="table table-sm align-middle mb-0" style="font-size: 12px;">
                                                <thead>
                                                    <tr class="text-muted text-uppercase" style="font-size: 11px;">
                                                        <th>Thời gian</th>
                                                        <th>Tác nhân</th>
                                                        <th>Tool</th>
                                                        <th>Policy</th>
                                                        <th>Kết quả</th>
                                                        <th class="text-end">Thao tác</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="aiAuditLogsTableBody"></tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- TAB E: RAG KNOWLEDGE & PERSISTENT MEMORY -->
                        <div class="tab-pane fade h-100 overflow-y-auto" id="aiGovTabKnowledge" role="tabpanel">
                            <div class="row g-3">
                                <div class="col-12 col-lg-7">
                                    <div class="card rounded-4 p-3.5 bg-white" style="border: 1px solid var(--color-border) !important;">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 14px;">Kho Quy Chế FPT Polytechnic (RAG Hybrid Search)</h6>
                                        </div>
                                        <form onsubmit="event.preventDefault(); PolyMeeAiNative.searchKnowledge();" class="d-flex gap-2 mb-3">
                                            <input type="text" id="aiRagSearchInput" class="form-control form-control-sm" style="font-size: 12.5px;" placeholder="Tìm thử: quy chuẩn link drive media, điểm tích cực, VNeID...">
                                            <button type="submit" class="btn btn-sm btn-dark px-3 flex-shrink-0">Tìm RAG</button>
                                        </form>
                                        <div id="aiKnowledgeDocsContainer" class="d-flex flex-column gap-2 mb-3"></div>
                                        <?php if ($canConfigurePolicy): ?>
                                        <form onsubmit="event.preventDefault(); PolyMeeAiNative.addKnowledgeDoc();" class="border-top pt-2.5 d-flex flex-column gap-2">
                                            <div class="fw-semibold text-dark" style="font-size: 12px;">+ Thêm tài liệu quy chế mới</div>
                                            <input type="text" id="aiRagNewTitle" class="form-control form-control-sm" placeholder="Tiêu đề quy chế...">
                                            <textarea id="aiRagNewContent" rows="2" class="form-control form-control-sm" placeholder="Nội dung quy chế..."></textarea>
                                            <div class="d-flex gap-2">
                                                <input type="text" id="aiRagNewTags" class="form-control form-control-sm" placeholder="Tags cách nhau dấu phẩy (VD: media, drive)">
                                                <button type="submit" class="btn btn-sm btn-outline-dark px-3 flex-shrink-0">Lưu tài liệu</button>
                                            </div>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-12 col-lg-5">
                                    <div class="card rounded-4 p-3.5 bg-white" style="border: 1px solid var(--color-border) !important;">
                                        <h6 class="fw-bold mb-2 text-dark" style="font-size: 14px;">Persistent Memory (Ngữ cảnh dài hạn)</h6>
                                        <form onsubmit="event.preventDefault(); PolyMeeAiNative.saveMemory();" class="d-flex flex-column gap-1.5 mb-3">
                                            <div class="d-flex gap-1.5">
                                                <select id="aiMemScopeSelect" class="form-select form-select-sm" style="width: 120px;">
                                                    <option value="user">Cá nhân</option>
                                                    <option value="department">Bộ môn</option>
                                                    <option value="global">Toàn trường</option>
                                                </select>
                                                <input type="text" id="aiMemKeyInput" class="form-control form-control-sm" placeholder="Khóa (VD: room_pref)">
                                            </div>
                                            <div class="d-flex gap-1.5">
                                                <input type="text" id="aiMemValInput" class="form-control form-control-sm" placeholder="Ghi nhớ (VD: Ưu tiên Hội trường lớn)">
                                                <button type="submit" class="btn btn-sm btn-dark px-3 flex-shrink-0">Lưu</button>
                                            </div>
                                        </form>
                                        <div id="aiMemoriesContainer" class="d-flex flex-column gap-2"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </section>
            <?php endif; ?>
