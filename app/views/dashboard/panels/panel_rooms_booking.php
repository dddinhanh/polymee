            <?php
            $roomList = $locations ?? [];
            $canManageRooms = !empty($perms['canManageRooms']);
            $canBookRoom = !empty($perms['canCreateEvent']) || !empty($perms['canCreateShift']);
            $roomTypes = array_values(array_unique(array_filter(array_map(fn($l) => trim((string)($l['room_type'] ?? 'Phòng chuyên đề')), $roomList))));
            sort($roomTypes);
            $currentCampus = 'FPT Polytechnic Đồng Nai';
            if (!empty($roomList[0]['campus'])) {
                $currentCampus = $roomList[0]['campus'];
            }
            ?>
            <section id="panelRoomsBooking" style="display:none !important; flex-direction: column;" class="spa-panel fade-in-up">
                <div class="saas-card flex-1 overflow-hidden d-flex flex-column h-100">
                    <!-- Header & Filter Bar -->
                    <div class="p-3 border-bottom bg-white flex-shrink-0 d-flex flex-wrap align-items-center justify-content-between gap-2.5" style="border-color: var(--fpt-slate-border) !important;">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge rounded-pill d-inline-flex align-items-center gap-1.5 px-2.5 py-1.5 fw-semibold" style="background: #FFF7ED; color: #EA580C; border: 1px solid rgba(234, 88, 12, 0.22); font-size: 11.5px;">
                                <i class="bi bi-geo-alt-fill"></i>
                                <span>Cơ sở: <?= htmlspecialchars($currentCampus) ?></span>
                            </span>
                            <span class="badge bg-light text-dark border px-2.5 py-1.5 fw-semibold num-tabular" id="roomsCountBadge" style="font-size: 11.5px;">
                                <?= count($roomList) ?> phòng / loại phòng
                            </span>
                        </div>

                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <input type="text" id="roomsSearchInput" class="form-control form-control-sm" placeholder="Tìm tên phòng, thiết bị..." oninput="filterRoomsGrid()" style="width: 190px; border-radius: 8px;">
                            <select id="roomsTypeFilter" class="form-select form-select-sm" onchange="filterRoomsGrid()" style="width: 170px; border-radius: 8px;">
                                <option value="">Tất cả loại phòng</option>
                                <?php foreach ($roomTypes as $rt): ?>
                                <option value="<?= htmlspecialchars($rt) ?>"><?= htmlspecialchars($rt) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <select id="roomsStatusFilter" class="form-select form-select-sm" onchange="filterRoomsGrid()" style="width: 145px; border-radius: 8px;">
                                <option value="">Mọi trạng thái</option>
                                <option value="Available">Sẵn sàng</option>
                                <option value="Occupied">Đang sử dụng</option>
                                <option value="Maintenance">Bảo trì</option>
                            </select>
                            <?php if ($canManageRooms): ?>
                            <button type="button" class="btn btn-sm btn-studio-obsidian px-3 d-inline-flex align-items-center gap-1.5" onclick="openCreateLocationModal()" style="height: 32px; font-size: 12px;">
                                <i class="bi bi-plus-lg"></i>
                                <span>Thêm phòng / loại phòng</span>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Real Locations Grid -->
                    <div class="p-3 overflow-y-auto flex-1" style="background: var(--fpt-slate-bg);">
                        <?php if (empty($roomList)): ?>
                        <div class="text-center py-5 bg-white rounded-3 border" style="border-color: var(--fpt-slate-border) !important;">
                            <i class="bi bi-building text-muted" style="font-size: 32px;"></i>
                            <h6 class="fw-bold text-dark mt-2 mb-1">Chưa có phòng nào tại cơ sở này</h6>
                            <p class="text-muted small mb-3">Quản trị viên có thể thêm các loại phòng để phục vụ đặt lịch sự kiện.</p>
                            <?php if ($canManageRooms): ?>
                            <button type="button" class="btn btn-sm btn-studio-obsidian px-3" onclick="openCreateLocationModal()">
                                <i class="bi bi-plus-lg me-1"></i> Thêm phòng đầu tiên
                            </button>
                            <?php endif; ?>
                        </div>
                        <?php else: ?>
                        <div class="row g-3" id="roomsGridContainer">
                            <?php foreach ($roomList as $loc): ?>
                            <?php
                            $locId = (int)$loc['id'];
                            $locName = (string)($loc['name'] ?? '');
                            $locType = trim((string)($loc['room_type'] ?? 'Phòng chuyên đề'));
                            $locCampus = trim((string)($loc['campus'] ?? $currentCampus));
                            $locAddr = trim((string)($loc['address'] ?? $locCampus));
                            $locCap = (int)($loc['capacity'] ?? 50);
                            $locEquip = trim((string)($loc['equipment'] ?? 'Chưa cập nhật thiết bị'));
                            $locStatus = (string)($loc['status'] ?? 'Available');
                            $locEvents = (int)($loc['event_count'] ?? 0);

                            $statusMeta = match($locStatus) {
                                'Maintenance' => ['label' => 'Bảo trì', 'bg' => '#FFFBEB', 'color' => '#D97706', 'border' => '#FDE68A', 'dot' => '#D97706'],
                                'Occupied' => ['label' => 'Đang sử dụng', 'bg' => '#F0F9FF', 'color' => '#0284C7', 'border' => '#BAE6FD', 'dot' => '#0284C7'],
                                default => ['label' => 'Sẵn sàng', 'bg' => '#ECFDF5', 'color' => '#059669', 'border' => '#A7F3D0', 'dot' => '#059669']
                            };

                            $locPayload = htmlspecialchars(json_encode([
                                'id' => $locId,
                                'name' => $locName,
                                'room_type' => $locType,
                                'campus' => $locCampus,
                                'address' => $locAddr,
                                'capacity' => $locCap,
                                'equipment' => $locEquip,
                                'status' => $locStatus
                            ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                            ?>
                            <div class="col-12 col-md-6 col-xl-4 room-card-col"
                                 data-name="<?= htmlspecialchars(mb_strtolower($locName . ' ' . $locEquip . ' ' . $locAddr)) ?>"
                                 data-type="<?= htmlspecialchars($locType) ?>"
                                 data-status="<?= htmlspecialchars($locStatus) ?>">
                                <div class="saas-card p-3.5 h-100 d-flex flex-column justify-content-between bg-white">
                                    <div>
                                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                                                <span class="badge rounded-pill px-2.5 py-1 fw-semibold" style="background: <?= $statusMeta['bg'] ?>; color: <?= $statusMeta['color'] ?>; border: 1px solid <?= $statusMeta['border'] ?>; font-size: 11px;">
                                                    <span class="rounded-circle d-inline-block me-1" style="width: 6px; height: 6px; background: <?= $statusMeta['dot'] ?>;"></span>
                                                    <?= $statusMeta['label'] ?>
                                                </span>
                                                <span class="badge rounded-pill px-2.5 py-1 fw-medium" style="background: #F4F4F5; color: #1D1D1F; border: 1px solid rgba(17,17,17,0.08); font-size: 11px;">
                                                    <?= htmlspecialchars($locType) ?>
                                                </span>
                                            </div>
                                            <span class="text-muted small num-tabular fw-medium flex-shrink-0">Sức chứa: <?= $locCap ?></span>
                                        </div>

                                        <h5 class="fw-bold text-dark mb-1" style="font-size: 15px; line-height: 1.35;"><?= htmlspecialchars($locName) ?></h5>
                                        <small class="text-muted d-block mb-3" style="font-size: 12px;"><?= htmlspecialchars($locAddr) ?></small>

                                        <div class="saas-kv-grid is-single mb-3">
                                            <div class="saas-kv-item">
                                                <span class="saas-kv-label">Thiết Bị &amp; Tiện Ích</span>
                                                <span class="saas-kv-val" style="font-size: 12.5px;"><?= htmlspecialchars($locEquip !== '' ? $locEquip : 'Tiêu chuẩn cơ sở') ?></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between align-items-center gap-2 pt-2.5 border-top" style="border-color: #F1F5F9 !important;">
                                        <small class="text-muted num-tabular" style="font-size: 11.5px;">
                                            <i class="bi bi-calendar-check me-1"></i><?= $locEvents ?> sự kiện đã gắn
                                        </small>
                                        <div class="d-flex align-items-center gap-1.5">
                                            <?php if ($canManageRooms): ?>
                                            <button type="button" class="cal-crud-btn" onclick="openEditLocationModal(<?= $locPayload ?>)" title="Chỉnh sửa thông tin phòng & loại phòng">
                                                <i class="bi bi-pencil"></i> Sửa
                                            </button>
                                            <button type="button" class="cal-crud-btn cal-crud-btn-danger" onclick="deleteLocationById(<?= $locId ?>, '<?= htmlspecialchars(addslashes($locName)) ?>')" title="Xóa phòng khỏi cơ sở">
                                                <i class="bi bi-trash3"></i> Xóa
                                            </button>
                                            <?php elseif ($canBookRoom): ?>
                                            <button type="button" class="cal-crud-btn" onclick="navigateToPage('calendar')" title="Xem lịch phòng">
                                                <i class="bi bi-calendar3"></i> Xem lịch
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <?php if ($canManageRooms): ?>
            <!-- Modal CRUD Phòng / Loại phòng (Admin Only) -->
            <div class="modal fade" id="locationCrudModal" tabindex="-1" aria-labelledby="locationCrudModalLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow-lg rounded-4">
                        <div class="modal-header border-bottom px-4 py-3">
                            <div>
                                <h5 class="modal-title fw-bold text-dark mb-0" id="locationCrudModalLabel" style="font-size: 16px;">Thêm phòng / loại phòng</h5>
                                <small class="text-muted" style="font-size: 12px;">Cơ sở hiện tại: <?= htmlspecialchars($currentCampus) ?></small>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                        </div>
                        <form id="locationCrudForm" onsubmit="saveLocationForm(event)">
                            <input type="hidden" id="locFormId" name="location_id" value="">
                            <div class="modal-body px-4 py-3 d-flex flex-column gap-3">
                                <div>
                                    <label class="form-label fw-semibold small text-dark mb-1" for="locFormName">Tên phòng / Địa điểm <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" id="locFormName" name="name" required placeholder="VD: Hội trường Tòa C hoặc Phòng 302">
                                </div>
                                <div class="row g-2.5">
                                    <div class="col-7">
                                        <label class="form-label fw-semibold small text-dark mb-1" for="locFormType">Loại phòng <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control form-control-sm" id="locFormType" name="room_type" list="roomTypePresets" required placeholder="VD: Hội trường, Phòng Lab...">
                                        <datalist id="roomTypePresets">
                                            <option value="Hội trường">
                                            <option value="Phòng Hội thảo">
                                            <option value="Sân khấu ngoài trời">
                                            <option value="Phòng Lab">
                                            <option value="Studio Media">
                                            <option value="Phòng học / Seminar">
                                        </datalist>
                                    </div>
                                    <div class="col-5">
                                        <label class="form-label fw-semibold small text-dark mb-1" for="locFormCapacity">Sức chứa <span class="text-danger">*</span></label>
                                        <input type="number" class="form-control form-control-sm num-tabular" id="locFormCapacity" name="capacity" min="1" max="10000" value="60" required>
                                    </div>
                                </div>
                                <div class="row g-2.5">
                                    <div class="col-7">
                                        <label class="form-label fw-semibold small text-dark mb-1" for="locFormCampus">Cơ sở hiện tại</label>
                                        <input type="text" class="form-control form-control-sm bg-light" id="locFormCampus" name="campus" value="<?= htmlspecialchars($currentCampus) ?>" readonly>
                                    </div>
                                    <div class="col-5">
                                        <label class="form-label fw-semibold small text-dark mb-1" for="locFormStatus">Trạng thái</label>
                                        <select class="form-select form-select-sm" id="locFormStatus" name="status">
                                            <option value="Available">Sẵn sàng</option>
                                            <option value="Occupied">Đang sử dụng</option>
                                            <option value="Maintenance">Bảo trì</option>
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label class="form-label fw-semibold small text-dark mb-1" for="locFormAddress">Vị trí chi tiết (Tòa / Tầng)</label>
                                    <input type="text" class="form-control form-control-sm" id="locFormAddress" name="address" placeholder="VD: Tầng 3, Tòa A, FPT Polytechnic Đồng Nai">
                                </div>
                                <div>
                                    <label class="form-label fw-semibold small text-dark mb-1" for="locFormEquipment">Thiết bị &amp; tiện ích sẵn có</label>
                                    <textarea class="form-control form-control-sm" id="locFormEquipment" name="equipment" rows="2" placeholder="VD: Máy chiếu 4K, Âm thanh, 2 Micro không dây..."></textarea>
                                </div>
                            </div>
                            <div class="modal-footer border-top px-4 py-2.5 d-flex justify-content-end gap-2">
                                <button type="button" class="cal-crud-btn" data-bs-dismiss="modal">Hủy</button>
                                <button type="submit" class="btn btn-sm btn-studio-obsidian px-3" id="locFormSubmitBtn">Lưu thông tin</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endif; ?>
