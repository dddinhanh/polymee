            <!-- =========================================================
                 PANEL: AI DOCUMENT-TO-EVENT (NHẬP KẾ HOẠCH / BIÊN BẢN HỌP -> TỰ LÊN CA TRỰC)
                 ========================================================= -->
            <section class="spa-panel fade-in-up" id="panelAiPlanner" style="display:none !important; flex-direction: column;">
                <div class="panel-scroll-body d-flex flex-column gap-3 flex-1 overflow-y-auto pe-1" id="eventsAiPlannerWorkspace" style="min-height: 0;">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 flex-shrink-0">
                        <div>
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi bi-file-earmark-richtext" style="color: #EA580C; font-size: 16px;"></i>
                                <h5 class="fw-bold text-dark mb-0" style="font-size: 16px;">Nhập Kế Hoạch / Biên Bản Họp → Tự Lên Ca Trực</h5>
                                <span class="badge rounded-pill px-2 py-0.5" style="background: #FFF7ED; color: #EA580C; border: 1px solid rgba(234, 88, 12, 0.22); font-size: 10.5px; font-weight: 600;">Document-to-Event</span>
                            </div>
                            <div class="text-muted" style="font-size: 12px;">Tải lên file Word/PDF/TXT hoặc dán nội dung Biên bản họp, Tờ trình bộ môn để AI bóc tách thành Sự kiện &amp; Ca trực</div>
                        </div>
                        <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" onclick="navigateToPage('events')" style="font-size: 12px;">
                            <i class="bi bi-arrow-left me-1"></i> Về danh sách sự kiện
                        </button>
                    </div>

                    <!-- Stepper 4 bước -->
                    <div class="ai-planner-stepper flex-shrink-0" id="aiPlannerStepper">
                        <div class="ai-planner-step is-active" data-step="1">
                            <span class="ai-planner-step-num">1</span>
                            <span class="ai-planner-step-title">Tải / Dán tài liệu</span>
                            <span class="ai-planner-step-sub">Biên bản họp / Tờ trình</span>
                        </div>
                        <div class="ai-planner-step" data-step="2">
                            <span class="ai-planner-step-num">2</span>
                            <span class="ai-planner-step-title">AI bóc tách dữ liệu</span>
                            <span class="ai-planner-step-sub">Sự kiện, phòng &amp; ca trực</span>
                        </div>
                        <div class="ai-planner-step" data-step="3">
                            <span class="ai-planner-step-num">3</span>
                            <span class="ai-planner-step-title">Rà soát &amp; chỉnh sửa</span>
                            <span class="ai-planner-step-sub">Đối chiếu lịch phòng &amp; CTV</span>
                        </div>
                        <div class="ai-planner-step" data-step="4">
                            <span class="ai-planner-step-num">4</span>
                            <span class="ai-planner-step-title">Lưu vào hệ thống</span>
                            <span class="ai-planner-step-sub">Tạo sự kiện &amp; phân ca</span>
                        </div>
                    </div>

                    <!-- Card 1: Upload File hoặc Dán Biên bản họp -->
                    <div class="card border rounded-3 p-3.5 bg-white shadow-2xs flex-shrink-0" style="border-color: var(--fpt-slate-border) !important;">
                        <div class="row g-3">
                            <!-- Cột Upload File -->
                            <div class="col-12 col-lg-4">
                                <label for="aiDocFileInput" class="d-flex flex-column align-items-center justify-content-center text-center p-3 rounded-3 h-100 cursor-pointer" style="border: 1.5px dashed #CBD5E1; background: #F8FAFC; min-height: 150px; transition: all 0.15s;" id="aiDocDropzone">
                                    <span class="rounded-circle d-inline-grid place-items-center mb-2" style="width: 40px; height: 40px; background: #FFF7ED; color: #EA580C; font-size: 18px;">
                                        <i class="bi bi-cloud-arrow-up"></i>
                                    </span>
                                    <div class="fw-semibold text-dark" style="font-size: 13px;">Tải file Kế hoạch / Biên bản</div>
                                    <div class="text-muted mt-1" style="font-size: 11.5px;">Hỗ trợ <strong>.docx</strong>, <strong>.txt</strong>, <strong>.md</strong>, <strong>.pdf</strong></div>
                                    <input type="file" id="aiDocFileInput" class="d-none" accept=".docx,.txt,.md,.csv,.pdf" onchange="handleAiDocFileSelect(this)">
                                    <div id="aiDocSelectedFileBadge" class="d-none mt-2 badge rounded-pill bg-white text-dark border px-2.5 py-1" style="font-size: 11px;"></div>
                                </label>
                            </div>

                            <!-- Cột Dán văn bản trực tiếp -->
                            <div class="col-12 col-lg-8 d-flex flex-column">
                                <div class="d-flex align-items-center justify-content-between mb-1.5">
                                    <span class="text-dark fw-semibold" style="font-size: 12.5px;"><i class="bi bi-clipboard-check me-1" style="color: #EA580C;"></i>Hoặc dán nội dung Biên bản họp / Tờ trình / Email kế hoạch</span>
                                    <div class="d-flex align-items-center gap-2">
                                        <button type="button" class="btn btn-link btn-sm text-primary text-decoration-none p-0" onclick="fillSampleMeetingMinutes()" style="font-size: 11.5px;">Điền mẫu biên bản họp</button>
                                        <button type="button" class="btn btn-link btn-sm text-muted text-decoration-none p-0" onclick="clearAiDocInputs()" style="font-size: 11.5px;">Xóa</button>
                                    </div>
                                </div>
                                <textarea id="aiEventPromptInput" class="form-control bg-light flex-1" rows="5" maxlength="20000" placeholder="Dán toàn bộ nội dung biên bản họp bộ môn, tờ trình xin phép tổ chức, hoặc email chốt kế hoạch (tên sự kiện, thời gian, địa điểm/sức chứa, số lượng CTV Media/Hậu cần)..." style="font-size: 12.5px; border-color: var(--fpt-border-divider); resize: vertical;" oninput="updateAiPromptCharCount()"></textarea>
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
                                    <span class="text-muted num-tabular" id="aiPromptCharCount" style="font-size: 11px;">0 / 20000 ký tự</span>
                                    <button type="button" class="btn btn-sm px-3.5 fw-semibold text-white d-inline-flex align-items-center gap-1.5" onclick="analyzeDocumentAndDraft()" style="background: #EA580C; border-color: #EA580C; border-radius: 8px; height: 34px; font-size: 12.5px;">
                                        <i class="bi bi-magic"></i>
                                        <span>Bóc tách &amp; Lên Ca Trực</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Card 2: Bản kế hoạch đề xuất sau khi AI bóc tách -->
                    <div class="card border rounded-3 p-3.5 bg-white shadow-2xs flex-shrink-0" style="border-color: var(--fpt-slate-border) !important;">
                        <div id="aiEventDraftPreviewBox">
                            <div class="text-center py-4 text-muted" style="font-size: 12.5px;">
                                <i class="bi bi-file-earmark-check d-block mb-1" style="font-size: 22px; color: #94A3B8;"></i>
                                Tải lên file <strong>.docx / .txt</strong> hoặc dán biên bản họp ở trên rồi bấm <strong>Bóc tách &amp; Lên Ca Trực</strong> để AI tự động điền thông tin sự kiện, kiểm tra phòng trống và phân rã ca trực.
                            </div>
                        </div>
                    </div>
                </div>
            </section>
