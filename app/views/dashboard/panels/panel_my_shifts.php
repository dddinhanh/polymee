            <section class="spa-panel" id="panelMyShifts" style="display:none !important;">
                
                <!-- 4 Bento KPI Cards Chuẩn Mockup Image 15 -->
                <div class="row g-2.5 mb-2 flex-shrink-0">
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="saas-card saas-kpi-card p-2.5 d-flex align-items-center gap-2.5">
                            <div class="saas-kpi-icon" style="background:#EFF6FF; color:#2563EB;">
                                <i class="bi bi-calendar3 fs-5"></i>
                            </div>
                            <div>
                                <div class="saas-kpi-val num-tabular">3</div>
                                <div class="saas-kpi-title">Ca trực</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="saas-card saas-kpi-card p-2.5 d-flex align-items-center gap-2.5">
                            <div class="saas-kpi-icon" style="background:#FEF3C7; color:#D97706;">
                                <i class="bi bi-layers fs-5"></i>
                            </div>
                            <div>
                                <div class="saas-kpi-val num-tabular">2</div>
                                <div class="saas-kpi-title">Chờ nghiệm thu</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="saas-card saas-kpi-card p-2.5 d-flex align-items-center gap-2.5">
                            <div class="saas-kpi-icon" style="background:#F0FDF4; color:#16A34A;">
                                <i class="bi bi-check2-circle fs-5"></i>
                            </div>
                            <div>
                                <div class="saas-kpi-val num-tabular">5</div>
                                <div class="saas-kpi-title">Đã hoàn thành</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-xl-3">
                        <div class="saas-card saas-kpi-card p-2.5 d-flex align-items-center gap-2.5">
                            <div class="saas-kpi-icon" style="background:#FAF5FF; color:#9333EA;">
                                <i class="bi bi-wallet2 fs-5"></i>
                            </div>
                            <div>
                                <div class="saas-kpi-val num-tabular">1.200.000 đ</div>
                                <div class="saas-kpi-title">Thù lao</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bố Cục Split View: Bảng Danh Sách Công Việc + Drawer Chi Tiết Nghiệm Thu Bên Phải -->
                <div class="my-shifts-split-layout flex-1 min-h-0">
                    
                    <!-- Bảng Danh Sách Bên Trái -->
                    <div class="my-shifts-main-view">
                        <!-- Filter Tabs & Toolbar -->
                        <div class="d-flex align-items-center justify-content-between mb-2 flex-wrap gap-2">
                            <div class="cal-view-segmented" id="myShiftsFilterTabs">
                                <button type="button" class="cal-view-btn active" onclick="filterMyShifts('all', this)">Tất cả</button>
                                <button type="button" class="cal-view-btn" onclick="filterMyShifts('upcoming', this)">Sắp diễn ra</button>
                                <button type="button" class="cal-view-btn" onclick="filterMyShifts('pending', this)">
                                    Chờ nghiệm thu <span class="badge rounded-pill bg-warning text-dark ms-1" style="font-size: 10px;">2</span>
                                </button>
                                <button type="button" class="cal-view-btn" onclick="filterMyShifts('completed', this)">Đã hoàn thành</button>
                            </div>

                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-light border rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" title="Bộ lọc">
                                    <i class="bi bi-funnel"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-light border rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px;" title="Tìm kiếm">
                                    <i class="bi bi-search"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Bảng Công Việc -->
                        <div class="card rounded-3 shadow-xs flex-1 overflow-hidden d-flex flex-column" style="border: 1px solid #E2E8F0 !important;">
                            <div class="table-responsive flex-1 overflow-y-auto">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="sticky-th" style="background: #F8FAFC; border-bottom: 1px solid #E2E8F0;">
                                        <tr style="font-size: 12px; color: #475569;">
                                            <th style="padding: 7px 12px;">Thời gian</th>
                                            <th>Công việc</th>
                                            <th>Địa điểm</th>
                                            <th>Minh chứng</th>
                                            <th>Trạng thái</th>
                                            <th class="text-end" style="padding-right: 12px;"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="myShiftsTableBody">
                                        <!-- Hàng 1 (Active) -->
                                        <tr class="cursor-pointer table-active" onclick="selectMyShiftRow(this, 1)" style="border-bottom: 1px solid #F1F5F9;">
                                            <td style="padding: 7px 12px;">
                                                <div class="fw-bold text-dark" style="font-size: 13.5px;">08:00 – 12:00</div>
                                                <div class="text-muted small" style="font-size: 11px;">15/11/2026</div>
                                            </td>
                                            <td style="padding: 7px 12px;">
                                                <div class="d-flex align-items-center gap-2">
                                                    <img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=100&q=80" style="width: 40px; height: 30px; border-radius: 6px; object-fit: cover;">
                                                    <div>
                                                        <div class="fw-bold text-dark" style="font-size: 13.5px;">Ca 3: Media</div>
                                                        <div class="text-muted small" style="font-size: 11px;">FPoly TechDay 2026</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td style="padding: 7px 12px;">
                                                <div class="text-muted small" style="font-size: 12px;"><i class="bi bi-geo-alt me-1 text-primary"></i>Hội trường A</div>
                                            </td>
                                            <td style="padding: 7px 12px;">
                                                <div class="d-flex align-items-center gap-2">
                                                    <i class="bi bi-google-play text-success" title="Google Drive"></i>
                                                    <span class="badge bg-light text-dark border" style="font-size: 11px;"><i class="bi bi-images me-1"></i>56</span>
                                                </div>
                                            </td>
                                            <td style="padding: 7px 12px;">
                                                <span class="badge rounded-pill" style="background: #DCFCE7; color: #16A34A; font-size: 11px; padding: 3px 8px;">
                                                    <i class="bi bi-check me-1"></i>Đã nghiệm thu
                                                </span>
                                            </td>
                                            <td class="text-end" style="padding-right: 12px;">
                                                <button type="button" class="btn btn-sm btn-link text-muted p-0"><i class="bi bi-three-dots"></i></button>
                                            </td>
                                        </tr>

                                        <!-- Hàng 2 -->
                                        <tr class="cursor-pointer" onclick="selectMyShiftRow(this, 2)" style="border-bottom: 1px solid #F1F5F9;">
                                            <td style="padding: 7px 12px;">
                                                <div class="fw-bold text-dark" style="font-size: 13.5px;">13:00 – 17:00</div>
                                                <div class="text-muted small" style="font-size: 11px;">18/11/2026</div>
                                            </td>
                                            <td style="padding: 7px 12px;">
                                                <div class="d-flex align-items-center gap-2">
                                                    <img src="https://images.unsplash.com/photo-1516450360452-9312f5e86fc7?auto=format&fit=crop&w=100&q=80" style="width: 40px; height: 30px; border-radius: 6px; object-fit: cover;">
                                                    <div>
                                                        <div class="fw-bold text-dark" style="font-size: 13.5px;">Ca 2: Hậu cần</div>
                                                        <div class="text-muted small" style="font-size: 11px;">Chung kết Khởi nghiệp trẻ</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td style="padding: 7px 12px;">
                                                <div class="text-muted small" style="font-size: 12px;"><i class="bi bi-geo-alt me-1 text-primary"></i>Hội trường B</div>
                                            </td>
                                            <td style="padding: 7px 12px;">
                                                <span class="badge bg-light text-dark border" style="font-size: 11px;"><i class="bi bi-images me-1"></i>8</span>
                                            </td>
                                            <td style="padding: 7px 12px;">
                                                <span class="badge rounded-pill" style="background: #FEF3C7; color: #D97706; font-size: 11px; padding: 3px 8px;">
                                                    <i class="bi bi-clock me-1"></i>Chờ duyệt
                                                </span>
                                            </td>
                                            <td class="text-end" style="padding-right: 12px;">
                                                <button type="button" class="btn btn-sm btn-link text-muted p-0"><i class="bi bi-three-dots"></i></button>
                                            </td>
                                        </tr>

                                        <!-- Hàng 3 -->
                                        <tr class="cursor-pointer" onclick="selectMyShiftRow(this, 3)" style="border-bottom: 1px solid #F1F5F9;">
                                            <td style="padding: 7px 12px;">
                                                <div class="fw-bold text-dark" style="font-size: 13.5px;">17:30 – 18:30</div>
                                                <div class="text-muted small" style="font-size: 11px;">20/11/2026</div>
                                            </td>
                                            <td style="padding: 7px 12px;">
                                                <div class="d-flex align-items-center gap-2">
                                                    <img src="https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=100&q=80" style="width: 40px; height: 30px; border-radius: 6px; object-fit: cover;">
                                                    <div>
                                                        <div class="fw-bold text-dark" style="font-size: 13.5px;">Ca 3: Hậu cần</div>
                                                        <div class="text-muted small" style="font-size: 11px;">Workshop AI</div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td style="padding: 7px 12px;">
                                                <div class="text-muted small" style="font-size: 12px;"><i class="bi bi-geo-alt me-1 text-primary"></i>Phòng B201</div>
                                            </td>
                                            <td style="padding: 7px 12px;">
                                                <span class="badge bg-light text-dark border" style="font-size: 11px;"><i class="bi bi-images me-1"></i>4</span>
                                            </td>
                                            <td style="padding: 7px 12px;">
                                                <span class="badge rounded-pill" style="background: #FEF3C7; color: #D97706; font-size: 11px; padding: 3px 8px;">
                                                    <i class="bi bi-clock me-1"></i>Chờ duyệt
                                                </span>
                                            </td>
                                            <td class="text-end" style="padding-right: 12px;">
                                                <button type="button" class="btn btn-sm btn-link text-muted p-0"><i class="bi bi-three-dots"></i></button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination -->
                            <div class="d-flex align-items-center justify-content-center gap-2 p-2 border-top" style="border-color: #F1F5F9 !important;">
                                <button type="button" class="btn btn-sm btn-light border rounded-circle d-inline-flex align-items-center justify-content-center p-0" style="width: 26px; height: 26px;"><i class="bi bi-chevron-left" style="font-size: 11px;"></i></button>
                                <span class="badge bg-primary text-white" style="font-size: 11.5px; padding: 4px 9px; border-radius: 6px;">1</span>
                                <span class="badge bg-light text-dark border" style="font-size: 11.5px; padding: 4px 9px; border-radius: 6px; cursor: pointer;">2</span>
                                <button type="button" class="btn btn-sm btn-light border rounded-circle d-inline-flex align-items-center justify-content-center p-0" style="width: 26px; height: 26px;"><i class="bi bi-chevron-right" style="font-size: 11px;"></i></button>
                            </div>
                        </div>
                    </div>

                    <!-- Drawer Bên Phải: Chi Tiết Nghiệm Thu Chuẩn Mockup Image 15 -->
                    <div class="my-shifts-detail-drawer p-3" id="myShiftsDetailDrawer">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom" style="border-color: #F1F5F9 !important;">
                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 15px;">Chi tiết nghiệm thu</h6>
                            <button type="button" class="btn btn-sm btn-link text-muted p-0" onclick="closeMyShiftsDrawer()" title="Đóng">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>

                        <!-- Card Tóm Tắt Sự Kiện -->
                        <div class="d-flex align-items-center gap-3 mb-3 p-2.5 rounded-3" style="background: #F8FAFC; border: 1px solid #E2E8F0;">
                            <img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=120&q=80" style="width: 56px; height: 42px; border-radius: 6px; object-fit: cover;">
                            <div>
                                <h6 class="fw-bold text-dark mb-0.5" style="font-size: 13.5px;" id="drawerEventTitle">FPoly TechDay 2026</h6>
                                <div class="text-muted small" style="font-size: 12px;" id="drawerShiftSub">15/11/2026 • Ca 3: Media</div>
                            </div>
                        </div>

                        <!-- Sub-tabs: Minh chứng & Thông tin -->
                        <div class="d-flex align-items-center gap-3 mb-3 pb-2 border-bottom" style="border-color: #F1F5F9 !important; font-size: 13px;">
                            <span class="fw-bold text-primary pb-1" style="border-bottom: 2px solid #2563EB; cursor: pointer;">
                                <i class="bi bi-images me-1"></i>Minh chứng
                            </span>
                            <span class="text-muted pb-1 cursor-pointer" onclick="triggerToast('Thông tin chi tiết đã hiển thị đầy đủ')">
                                <i class="bi bi-info-circle me-1"></i>Thông tin
                            </span>
                        </div>

                        <!-- Lưới 6 Ảnh Thu Nhỏ Kèm Ô +51 -->
                        <div class="drawer-proof-grid-6 mb-3.5" id="drawerProofPhotosGrid">
                            <div class="drawer-proof-thumb"><img src="https://images.unsplash.com/photo-1516450360452-9312f5e86fc7?auto=format&fit=crop&w=200&q=80"></div>
                            <div class="drawer-proof-thumb"><img src="https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=200&q=80"></div>
                            <div class="drawer-proof-thumb"><img src="https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?auto=format&fit=crop&w=200&q=80"></div>
                            <div class="drawer-proof-thumb"><img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=200&q=80"></div>
                            <div class="drawer-proof-thumb"><img src="https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&w=200&q=80"></div>
                            <div class="drawer-proof-thumb">
                                <img src="https://images.unsplash.com/photo-1464375117522-1311d6a5b81f?auto=format&fit=crop&w=200&q=80">
                                <div class="drawer-proof-more-overlay">+51</div>
                            </div>
                        </div>

                        <!-- Tiêu Chí Nghiệm Thu -->
                        <div class="mb-auto">
                            <div class="d-flex align-items-center gap-2 mb-2 text-dark fw-bold" style="font-size: 13px;">
                                <i class="bi bi-check2-all text-primary"></i> Tiêu chí nghiệm thu
                            </div>
                            <div class="d-flex flex-column gap-2 text-muted" style="font-size: 12.5px;">
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="d-flex align-items-center gap-2 text-dark">
                                        <i class="bi bi-check-circle-fill text-success"></i> Tham gia đúng ca trực
                                    </span>
                                    <i class="bi bi-info-circle text-muted" style="font-size: 11px;"></i>
                                </div>
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="d-flex align-items-center gap-2 text-dark">
                                        <i class="bi bi-check-circle-fill text-success"></i> Hoàn thành đúng nhiệm vụ
                                    </span>
                                    <i class="bi bi-info-circle text-muted" style="font-size: 11px;"></i>
                                </div>
                                <div class="d-flex align-items-center justify-content-between">
                                    <span class="d-flex align-items-center gap-2 text-dark">
                                        <i class="bi bi-check-circle-fill text-success"></i> Ảnh rõ ràng, đúng bối cảnh
                                    </span>
                                    <i class="bi bi-info-circle text-muted" style="font-size: 11px;"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Footer Actions -->
                        <div class="d-flex align-items-center gap-2 pt-3 border-top mt-3" style="border-color: #F1F5F9 !important;">
                            <button type="button" class="btn btn-light border flex-1 rounded-pill fw-medium py-2 text-muted" onclick="triggerToast('Đã gửi phản hồi')" style="font-size: 12.5px;">
                                <i class="bi bi-file-earmark-text me-1"></i> Yêu cầu bổ sung
                            </button>
                            <button type="button" class="btn btn-primary flex-1 rounded-pill fw-bold py-2" onclick="triggerToast('Hồ sơ đã được nghiệm thu thành công!')" style="font-size: 12.5px; background: #2563EB;">
                                <i class="bi bi-check-lg me-1"></i> Duyệt
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            
            

            <!-- TAB 5: QUẢN LÝ SỰ KIỆN & CA TRỰC (Thiết kế chuẩn Linear / Bento 2.0 theo Mockup) -->
