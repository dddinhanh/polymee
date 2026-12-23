/**
 * PolyMee Module: Universal SaaS Drawer & Progressive Disclosure Engine
 * Tách từ dashboard.js — giữ nguyên toàn bộ API, payload, CSRF và global hooks.
 */
(function (global) {
    'use strict';

// =========================================================
// UNIVERSAL SAAS DRAWER & PROGRESSIVE DISCLOSURE ENGINE
// =========================================================
let currentDrawerType = null;
let currentDrawerEntityId = null;

function openSaasDrawer(title, subtitle, bodyHtml, footerHtml = '', tabs = null) {
    const drawerEl = document.getElementById('saasDrawer');
    const backdropEl = document.getElementById('saasDrawerBackdrop');
    if (!drawerEl || !backdropEl) return;

    document.getElementById('saasDrawerTitle').textContent = title;
    document.getElementById('saasDrawerSubtitle').textContent = subtitle;
    document.getElementById('saasDrawerBody').innerHTML = bodyHtml;

    const footerEl = document.getElementById('saasDrawerFooter');
    if (footerHtml) {
        footerEl.innerHTML = footerHtml;
        footerEl.style.display = 'flex';
    } else {
        footerEl.innerHTML = '<button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="closeSaasDrawer()">Đóng</button>';
        footerEl.style.display = 'flex';
    }

    const tabsEl = document.getElementById('saasDrawerTabs');
    if (tabs && tabs.length > 0) {
        tabsEl.innerHTML = tabs.map((t, idx) => `
            <button type="button" class="saas-drawer-tab-btn ${idx === 0 ? 'is-active' : ''}" onclick="switchSaasDrawerTab('${t.id}', this)">
                ${t.label}
            </button>
        `).join('');
        tabsEl.style.display = 'flex';
    } else {
        tabsEl.style.display = 'none';
    }

    drawerEl.classList.add('is-open');
    backdropEl.classList.add('is-open');
}

function closeSaasDrawer() {
    const drawerEl = document.getElementById('saasDrawer');
    const backdropEl = document.getElementById('saasDrawerBackdrop');
    if (drawerEl) drawerEl.classList.remove('is-open');
    if (backdropEl) backdropEl.classList.remove('is-open');
}

// 1. Chi tiết Sự Kiện Drawer
function openEventDrawer(eventId) {
    const ev = (typeof rawEvents !== 'undefined') ? rawEvents.find(e => parseInt(e.id) === parseInt(eventId)) : null;
    if (!ev) return;

    const evShifts = (typeof rawShifts !== 'undefined') ? rawShifts.filter(s => parseInt(s.event_id) === parseInt(eventId)) : [];

    const bodyHtml = `
        <div class="mb-3">
            <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 mb-2">
                ${ev.department || 'Bộ môn CNTT'}
            </span>
            <h4 class="fw-bold text-dark mb-1">${ev.title}</h4>
            <p class="text-muted small">${ev.description || 'Chương trình tọa đàm chuyên môn và hoạt động ngoại khóa dành cho sinh viên FPT Poly.'}</p>
        </div>

        <div class="saas-kv-grid mb-3">
            <div class="saas-kv-item">
                <span class="saas-kv-label">Địa Điểm</span>
                <span class="saas-kv-val">${ev.location_name || 'Hội trường Trịnh Văn Bô'}</span>
            </div>
            <div class="saas-kv-item">
                <span class="saas-kv-label">Người Phụ Trách</span>
                <span class="saas-kv-val">${ev.lecturer_name || 'GV. Trưởng Bộ Môn'}</span>
            </div>
            <div class="saas-kv-item">
                <span class="saas-kv-label">Tổng Số Ca</span>
                <span class="saas-kv-val">${evShifts.length} Ca trực phân rã</span>
            </div>
            <div class="saas-kv-item">
                <span class="saas-kv-label">Trạng Thái</span>
                <span class="saas-kv-val text-success">Đã Công Bố</span>
            </div>
        </div>

        <h5 class="fw-bold text-dark mb-2 pb-1 border-bottom" style="font-size:14px;">Danh Sách Ca Trực Phân Rã (${evShifts.length})</h5>
        <div class="d-flex flex-column gap-2">
            ${evShifts.map(s => `
                <div class="saas-card p-2.5 border rounded-3 d-flex align-items-center justify-content-between" style="cursor:pointer;" onclick="openShiftDrawer(${s.id})">
                    <div>
                        <strong class="text-dark d-block" style="font-size:13px;">${s.name}</strong>
                        <small class="text-muted">${s.start_time.substring(11, 16)} - ${s.end_time.substring(11, 16)} • ${s.start_time.substring(0, 10)}</small>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-light text-dark border font-monospace" style="font-size:11px;">${s.quota_assigned || 2}/${s.quota || 4} CTV</span>
                        <div class="text-success font-monospace small fw-bold">${parseInt(s.remuneration_amount || 150000).toLocaleString('vi-VN')} đ</div>
                    </div>
                </div>
            `).join('')}
        </div>
    `;

    const footerHtml = `
        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="closeSaasDrawer()">Đóng</button>
        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" onclick="openCreateShiftModal(${ev.id})">
            <i class="bi bi-plus-lg me-1"></i> Thêm Ca Mới
        </button>
    `;

    openSaasDrawer('Chi Tiết Sự Kiện', ev.title, bodyHtml, footerHtml);
}

// 2. Chi tiết Ca Trực Drawer
function openShiftDrawer(shiftId) {
    const s = (typeof rawShifts !== 'undefined') ? rawShifts.find(item => parseInt(item.id) === parseInt(shiftId)) : null;
    if (!s) return;

    const isRegistered = Boolean(s.is_registered_by_me);
    const canManage = Boolean(window.POLYMEE_CAN_MANAGE_SHIFTS);
    const quota = parseInt(s.quota ?? s.target_qty ?? 4);
    const assigned = parseInt(s.quota_assigned ?? 0);
    const isMedia = s.shift_type === 'MEDIA';
    const typeLabel = s.shift_type === 'NONE' ? 'Không cần CTV' : (isMedia ? 'Media / Truyền thông' : 'Hậu cần / Kỹ thuật');
    const startIso = (s.start_time || '').replace(' ', 'T').substring(0, 16);
    const endIso = (s.end_time || '').replace(' ', 'T').substring(0, 16);

    const bodyHtml = `
        <div id="shiftDrawerViewMode">
            <div class="mb-3">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge rounded-pill ${isMedia ? 'bg-warning-subtle text-warning border border-warning-subtle' : 'bg-light text-dark border'} px-2.5 py-1">
                        ${typeLabel}
                    </span>
                    <span class="badge rounded-pill bg-light text-dark border px-2.5 py-1 font-monospace">
                        ${assigned}/${quota} Đã tuyển
                    </span>
                </div>
                <h4 class="fw-bold text-dark mb-1">${s.name}</h4>
                <div class="text-muted small">${s.event_title || 'Sự kiện FPT Polytechnic'}</div>
            </div>

            <div class="saas-kv-grid mb-3">
                <div class="saas-kv-item">
                    <span class="saas-kv-label">Thời Gian Trực</span>
                    <span class="saas-kv-val font-monospace">${(s.start_time || '').substring(11, 16)} - ${(s.end_time || '').substring(11, 16)}</span>
                </div>
                <div class="saas-kv-item">
                    <span class="saas-kv-label">Ngày Tổ Chức</span>
                    <span class="saas-kv-val font-monospace">${(s.start_time || '').substring(0, 10)}</span>
                </div>
                <div class="saas-kv-item">
                    <span class="saas-kv-label">Địa Điểm / Phòng</span>
                    <span class="saas-kv-val">${s.location_name || 'Hội trường Trịnh Văn Bô'}</span>
                </div>
                <div class="saas-kv-item">
                    <span class="saas-kv-label">Mức Thù Lao</span>
                    <span class="saas-kv-val text-success font-monospace">${parseInt(s.remuneration_amount || 0).toLocaleString('vi-VN')} đ</span>
                </div>
                <div class="saas-kv-item">
                    <span class="saas-kv-label">Điểm Tích Lũy</span>
                    <span class="saas-kv-val text-dark">+${s.points || 10} Điểm uy tín</span>
                </div>
                <div class="saas-kv-item">
                    <span class="saas-kv-label">Yêu Cầu Minh Chứng</span>
                    <span class="saas-kv-val" style="font-size:12px;">${isMedia ? 'Drive folder + logo FPT' : 'Ảnh hiện trường tại ca'}</span>
                </div>
            </div>

            <div class="p-3 border rounded-3 bg-light mb-2">
                <strong class="text-dark d-block mb-1" style="font-size:12.5px;">Mô Tả & Yêu Cầu Nhiệm Vụ</strong>
                <p class="text-muted small mb-0">${s.skill_required || s.notes || 'Hỗ trợ ban tổ chức vận hành và điều phối theo phân công ca trực.'}</p>
            </div>
        </div>

        ${canManage ? `
        <form id="shiftDrawerEditForm" style="display:none;" onsubmit="saveShiftFromDrawer(event, ${s.id})">
            <div class="d-flex flex-column gap-2.5">
                <div>
                    <label class="form-label small fw-semibold mb-1">Tên ca trực <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="editShiftName" value="${String(s.name || '').replace(/"/g, '&quot;')}" required>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Loại hình</label>
                        <select class="form-select" id="editShiftType">
                            <option value="FACILITY" ${s.shift_type === 'FACILITY' ? 'selected' : ''}>Hậu cần / Kỹ thuật</option>
                            <option value="MEDIA" ${s.shift_type === 'MEDIA' ? 'selected' : ''}>Media / Truyền thông</option>
                            <option value="NONE" ${s.shift_type === 'NONE' ? 'selected' : ''}>Không cần CTV</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Chỉ tiêu CTV</label>
                        <input type="number" class="form-control" id="editShiftQty" min="0" max="100" value="${quota}">
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Bắt đầu <span class="text-danger">*</span></label>
                        <input type="datetime-local" class="form-control" id="editShiftStart" value="${startIso}" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Kết thúc <span class="text-danger">*</span></label>
                        <input type="datetime-local" class="form-control" id="editShiftEnd" value="${endIso}" required>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Thù lao (VNĐ)</label>
                        <input type="number" class="form-control" id="editShiftRemun" min="0" step="10000" value="${parseInt(s.remuneration_amount || 0)}">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Điểm uy tín</label>
                        <input type="number" class="form-control" id="editShiftPoints" min="0" max="100" value="${parseInt(s.points || 10)}">
                    </div>
                </div>
                <div>
                    <label class="form-label small fw-semibold mb-1">Yêu cầu kỹ năng / Ghi chú</label>
                    <textarea class="form-control" id="editShiftSkill" rows="2">${String(s.skill_required || s.notes || '')}</textarea>
                </div>
            </div>
        </form>
        ` : ''}
    `;

    let footerHtml = `
        <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" onclick="closeSaasDrawer()">Đóng</button>
    `;

    if (canManage) {
        footerHtml += `
            <button type="button" class="btn btn-sm btn-studio-obsidian rounded-pill px-3.5" id="btnToggleShiftEdit" onclick="toggleShiftDrawerEdit(true)">
                <i class="bi bi-pencil me-1"></i> Chỉnh sửa ca
            </button>
            <button type="button" class="btn btn-sm btn-studio-obsidian rounded-pill px-3.5" id="btnSaveShiftEdit" style="display:none;" onclick="saveShiftFromDrawer(null, ${s.id})">
                <i class="bi bi-check-lg me-1"></i> Lưu thay đổi
            </button>
        `;
    } else if (isRegistered) {
        footerHtml += `
            <button type="button" class="btn btn-sm btn-success rounded-pill px-3" disabled>
                <i class="bi bi-check-lg me-1"></i> Bạn Đã Đăng Ký Ca Này
            </button>
        `;
    } else if (assigned >= quota) {
        footerHtml += `
            <button type="button" class="btn btn-sm btn-secondary rounded-pill px-3" disabled>
                Ca Đã Đầy
            </button>
        `;
    } else {
        footerHtml += `
            <button type="button" class="btn btn-sm btn-studio-obsidian rounded-pill px-4" onclick="confirmRegisterShift(${s.id})">
                <i class="bi bi-send-check me-1"></i> Đăng Ký Ca Ngay
            </button>
        `;
    }

    openSaasDrawer('Chi Tiết Ca Trực', s.name, bodyHtml, footerHtml);
}

function toggleShiftDrawerEdit(isEdit) {
    const viewEl = document.getElementById('shiftDrawerViewMode');
    const formEl = document.getElementById('shiftDrawerEditForm');
    const btnEdit = document.getElementById('btnToggleShiftEdit');
    const btnSave = document.getElementById('btnSaveShiftEdit');
    if (viewEl) viewEl.style.display = isEdit ? 'none' : 'block';
    if (formEl) formEl.style.display = isEdit ? 'block' : 'none';
    if (btnEdit) btnEdit.style.display = isEdit ? 'none' : 'inline-flex';
    if (btnSave) btnSave.style.display = isEdit ? 'inline-flex' : 'none';
}

async function saveShiftFromDrawer(e, shiftId) {
    if (e) e.preventDefault();
    const btnSave = document.getElementById('btnSaveShiftEdit');
    if (btnSave) {
        btnSave.disabled = true;
        btnSave.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Đang lưu...';
    }
    try {
        const fd = new FormData();
        fd.append('shift_id', shiftId);
        fd.append('name', document.getElementById('editShiftName')?.value || '');
        fd.append('shift_type', document.getElementById('editShiftType')?.value || 'FACILITY');
        fd.append('target_qty', document.getElementById('editShiftQty')?.value || '4');
        fd.append('start_time', document.getElementById('editShiftStart')?.value || '');
        fd.append('end_time', document.getElementById('editShiftEnd')?.value || '');
        fd.append('remuneration_amount', document.getElementById('editShiftRemun')?.value || '150000');
        fd.append('points', document.getElementById('editShiftPoints')?.value || '10');
        fd.append('skill_required', document.getElementById('editShiftSkill')?.value || '');

        const res = await fetch('/dashboard/updateShift', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
            const idx = rawShifts.findIndex(item => parseInt(item.id) === parseInt(shiftId));
            if (idx !== -1 && data.shift) {
                rawShifts[idx] = { ...rawShifts[idx], ...data.shift };
            }
            showToast(data.message || 'Đã cập nhật ca trực!', 'success');
            openShiftDrawer(shiftId);
            setTimeout(() => window.location.reload(), 650);
        } else {
            showToast(data.message || 'Không thể cập nhật ca trực.', 'danger');
            if (btnSave) {
                btnSave.disabled = false;
                btnSave.innerHTML = '<i class="bi bi-check-lg me-1"></i> Lưu thay đổi';
            }
        }
    } catch (err) {
        showToast('Lỗi kết nối khi lưu ca trực.', 'danger');
        if (btnSave) {
            btnSave.disabled = false;
            btnSave.innerHTML = '<i class="bi bi-check-lg me-1"></i> Lưu thay đổi';
        }
    }
}

// 3. Chi tiết Tài Khoản & Phân Quyền Drawer
function openUserDrawer(userId) {
    const u = (typeof rawAllUsers !== 'undefined') ? rawAllUsers.find(item => parseInt(item.id) === parseInt(userId)) : null;
    if (!u) return;

    currentDrawerEntityId = userId;
    const isLocked = parseInt(u.is_active ?? 1, 10) === 0;

    const rolesList = (typeof rawRoles !== 'undefined') ? rawRoles : [
        { id: 1, name: 'Admin', description: 'Quản trị viên toàn hệ thống' },
        { id: 2, name: 'Organizer', description: 'Giảng viên / Ban tổ chức sự kiện' },
        { id: 3, name: 'Staff', description: 'Cán bộ Hành chính / CSVC' },
        { id: 4, name: 'Student', description: 'Sinh viên CTV Hậu Cần' },
        { id: 5, name: 'Media', description: 'Cộng tác viên Truyền thông & Báo chí' }
    ];

    const bodyHtml = `
        <div class="d-flex align-items-center gap-3 mb-3 p-3 bg-light rounded-3 border">
            <div class="rounded-circle text-white fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px; height:48px; background:#2563EB; font-size:18px;">
                ${u.full_name ? u.full_name.charAt(0).toUpperCase() : 'U'}
            </div>
            <div>
                <h4 class="fw-bold text-dark mb-0.5" style="font-size:16px;">${u.full_name}</h4>
                <div class="d-flex align-items-center gap-2">
                    <span class="badge font-monospace bg-white text-dark border px-2 py-0.5">${u.student_code}</span>
                    <span class="badge ${isLocked ? 'bg-danger text-white' : 'bg-success text-white'} px-2 py-0.5">
                        ${isLocked ? 'Đã Khóa' : 'Hoạt Động'}
                    </span>
                </div>
            </div>
        </div>

        <div class="saas-kv-grid mb-3">
            <div class="saas-kv-item">
                <span class="saas-kv-label">Email FPT Poly</span>
                <span class="saas-kv-val" style="font-size:12.5px;">${u.email}</span>
            </div>
            <div class="saas-kv-item">
                <span class="saas-kv-label">Số Điện Thoại</span>
                <span class="saas-kv-val font-monospace">${u.phone || 'Chưa cập nhật'}</span>
            </div>
            <div class="saas-kv-item">
                <span class="saas-kv-label">Khoa / Bộ Môn</span>
                <span class="saas-kv-val">${u.department || 'Công nghệ Thông tin'}</span>
            </div>
            <div class="saas-kv-item">
                <span class="saas-kv-label">Vai Trò Hiện Tại</span>
                <span class="saas-kv-val text-primary">${u.role_name}</span>
            </div>
        </div>

        <div class="saas-card p-3 border mb-3">
            <label class="form-label fw-bold text-dark small mb-1">Gán / Chuyển Đổi Vai Trò Hệ Thống</label>
            <p class="text-muted small mb-2">Chọn vai trò mới bên dưới để cập nhật quyền truy cập tương ứng cho người dùng</p>
            <select class="form-select form-select-sm mb-2" id="drawerSelectRole">
                ${rolesList.map(r => `
                    <option value="${r.id}" ${parseInt(r.id) === parseInt(u.role_id) ? 'selected' : ''}>
                        ${r.name} - ${r.description}
                    </option>
                `).join('')}
            </select>
            <button type="button" class="btn btn-sm btn-primary rounded-pill px-3 w-100" onclick="triggerRoleChangeFromDrawer(${u.id})">
                <i class="bi bi-shield-check me-1"></i> Lưu Quyền Hạn Mới
            </button>
        </div>

        <div class="saas-card p-3 border ${isLocked ? 'border-success-subtle bg-success-subtle' : 'border-danger-subtle bg-danger-subtle'}">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <strong class="text-dark d-block small">${isLocked ? 'Kích hoạt lại tài khoản' : 'Khóa tài khoản người dùng'}</strong>
                    <small class="text-muted">${isLocked ? 'Cho phép người dùng đăng nhập trở lại' : 'Ngăn người dùng đăng nhập và nhận ca'}</small>
                </div>
                <button type="button" class="btn btn-sm ${isLocked ? 'btn-success' : 'btn-danger'} rounded-pill px-3" onclick="promptToggleUser(${u.id}, ${isLocked ? 0 : 1}, '${u.full_name}')">
                    ${isLocked ? 'Mở Khóa' : 'Khóa Tài Khoản'}
                </button>
            </div>
        </div>
    `;

    const footerHtml = `
        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="closeSaasDrawer()">Đóng</button>
    `;

    openSaasDrawer('Hồ Sơ & Phân Quyền', u.full_name, bodyHtml, footerHtml);
}

// 4. Chi tiết Hồ Sơ CTV Drawer
function openCtvProfileDrawer(userId) {
    const u = (typeof rawAllUsers !== 'undefined') ? rawAllUsers.find(item => parseInt(item.id) === parseInt(userId)) : null;
    if (!u) return;

    const bodyHtml = `
        <div class="d-flex align-items-center gap-3 mb-3 p-3 bg-light rounded-3 border">
            <div class="rounded-circle text-white fw-bold d-flex align-items-center justify-content-center flex-shrink-0" style="width:48px; height:48px; background:#EA580C; font-size:18px;">
                ${u.full_name ? u.full_name.charAt(0).toUpperCase() : 'C'}
            </div>
            <div>
                <h4 class="fw-bold text-dark mb-0.5" style="font-size:16px;">${u.full_name}</h4>
                <span class="badge font-monospace bg-white text-dark border px-2 py-0.5">${u.student_code}</span>
            </div>
        </div>

        <div class="saas-kv-grid mb-3">
            <div class="saas-kv-item">
                <span class="saas-kv-label">Số CCCD / VNeID</span>
                <span class="saas-kv-val font-monospace">${u.id_card_number || '079204018294'}</span>
            </div>
            <div class="saas-kv-item">
                <span class="saas-kv-label">Tài Khoản Ngân Hàng</span>
                <span class="saas-kv-val font-monospace">${u.bank_account_number || '1029384756'}</span>
            </div>
            <div class="saas-kv-item">
                <span class="saas-kv-label">Ngân Hàng Thụ Hưởng</span>
                <span class="saas-kv-val">${u.bank_name || 'MB Bank (Chi nhánh Đồng Nai)'}</span>
            </div>
            <div class="saas-kv-item">
                <span class="saas-kv-label">Kỹ Năng Nổi Bật</span>
                <span class="saas-kv-val">${u.skills || 'Setup âm thanh, Máy chiếu, Chụp ảnh'}</span>
            </div>
        </div>

        <div class="saas-card p-3 border mb-3">
            <strong class="text-dark d-block mb-2 small">Định Danh Điện Tử VNeID Mức 2</strong>
            <div class="d-flex align-items-center gap-2 text-success small">
                <i class="bi bi-shield-check fs-5"></i>
                <span>Đã xác minh định danh CCCD gắn chip & STK chính chủ FPT Poly</span>
            </div>
        </div>
    `;

    openSaasDrawer('Hồ Sơ Cộng Tác Viên', u.full_name, bodyHtml);
}

// 5. Chi tiết Minh Chứng & Duyệt Nghiệm Thu Drawer (Enterprise SaaS)
let currentReviewAssignmentId = null;
let currentReviewDecision = 'approve';

function openProofVerificationDrawer(assignmentId) {
    currentReviewAssignmentId = parseInt(assignmentId);
    currentReviewDecision = 'approve';

    const a = (typeof rawAccountingList !== 'undefined')
        ? rawAccountingList.find(item => parseInt(item.assignment_id) === currentReviewAssignmentId)
        : null;

    if (!a) {
        showToast('Không tìm thấy thông tin ca trực nghiệm thu!', 'warning');
        return;
    }

    const isMedia = (a.ctv_type === 'MEDIA') || (a.proof_image_url && (a.proof_image_url.includes('drive.google.com') || a.proof_image_url.includes('docs.google.com')));
    const isVerified = (parseInt(a.lecturer_verified) === 1);
    const amountStr = parseInt(a.remuneration_amount || 150000).toLocaleString('vi-VN') + ' đ';

    let timeStr = '18/11/2026, 13:00 – 17:00';
    if (a.start_time && a.end_time) {
        const d = a.start_time.substring(8, 10) + '/' + a.start_time.substring(5, 7) + '/' + a.start_time.substring(0, 4);
        const s = a.start_time.substring(11, 16);
        const e = a.end_time.substring(11, 16);
        timeStr = `${d}, ${s} – ${e}`;
    }

    const sampleProofImages = [
        'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=800&auto=format&fit=crop&q=80',
        'https://images.unsplash.com/photo-1511578314322-379afb476865?w=800&auto=format&fit=crop&q=80',
        'https://images.unsplash.com/photo-1475721027785-f74eccf877e2?w=800&auto=format&fit=crop&q=80',
        'https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?w=800&auto=format&fit=crop&q=80',
        'https://images.unsplash.com/photo-1531482615713-2afd69097998?w=800&auto=format&fit=crop&q=80',
        'https://images.unsplash.com/photo-1511671782779-c97d3d27a1d4?w=800&auto=format&fit=crop&q=80'
    ];

    const bodyHtml = `
        <div class="d-flex flex-column" style="gap: 18px;">
            <!-- Thẻ hồ sơ CTV & Ca trực -->
            <div class="p-3 bg-white" style="border: 1px solid rgba(17, 17, 17, 0.08); border-radius: 12px;">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="d-flex align-items-center gap-2.5">
                        <div class="rounded-circle d-flex align-items-center justify-content-center text-dark fw-bold" style="width: 38px; height: 38px; background: #F4F4F5; border: 1px solid rgba(17, 17, 17, 0.08); font-size: 14px;">
                            ${(a.full_name || 'H').charAt(0).toUpperCase()}
                        </div>
                        <div>
                            <div class="fw-bold text-dark" style="font-size: 14.5px;">${a.full_name || 'Cộng tác viên'}</div>
                            <div class="text-muted" style="font-size: 12px;">
                                <span class="font-monospace">${a.student_code || 'PI03015'}</span> • ${a.email || 'ctv@fpt.edu.vn'}
                            </div>
                        </div>
                    </div>
                    <span class="badge rounded-pill ${isMedia ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800'}" style="font-size: 11px; padding: 4px 10px;">
                        ${isMedia ? 'Job Media' : 'Job Hậu cần'}
                    </span>
                </div>

                <div class="saas-kv-grid mt-3 pt-3" style="border-top: 1px solid rgba(15, 23, 42, 0.06);">
                    <div class="saas-kv-item">
                        <span class="saas-kv-label">Sự Kiện</span>
                        <span class="saas-kv-val text-truncate" title="${a.event_title}">${a.event_title}</span>
                    </div>
                    <div class="saas-kv-item">
                        <span class="saas-kv-label">Ca Trực</span>
                        <span class="saas-kv-val text-truncate" title="${a.shift_name}">${a.shift_name}</span>
                    </div>
                    <div class="saas-kv-item">
                        <span class="saas-kv-label">Thời Gian</span>
                        <span class="saas-kv-val font-monospace">${timeStr}</span>
                    </div>
                    <div class="saas-kv-item">
                        <span class="saas-kv-label">Mức Thù Lao</span>
                        <span class="saas-kv-val text-success font-monospace">${amountStr}</span>
                    </div>
                </div>
            </div>

            <!-- Khối minh chứng -->
            <div>
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h6 class="fw-bold text-dark mb-0" style="font-size: 13.5px;">
                        <i class="bi bi-images me-1 text-primary"></i> Minh chứng đã nộp
                    </h6>
                    ${isMedia ? `
                        <a href="${a.proof_drive_url || a.proof_image_url || 'https://drive.google.com'}" target="_blank" class="btn-action-secondary py-1 px-2" style="font-size: 11.5px;">
                            <i class="fa-brands fa-google-drive text-primary"></i> Mở Drive gốc <i class="bi bi-arrow-up-right" style="font-size: 9px;"></i>
                        </a>
                    ` : ''}
                </div>

                ${isMedia ? `
                    <div class="p-3 bg-white mb-2" style="border: 1px solid rgba(17, 17, 17, 0.07); border-radius: 12px;">
                        <div class="d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2.5">
                                <i class="fa-brands fa-google-drive text-dark" style="font-size: 22px;"></i>
                                <div>
                                    <div class="fw-semibold text-dark" style="font-size: 13px;">Thư mục Google Drive Media</div>
                                    <div class="text-muted" style="font-size: 11.5px;">Đã kiểm tra gắn Logo FPT và chỉnh tone màu</div>
                                </div>
                            </div>
                            <span class="badge bg-success-subtle text-success" style="font-size: 11px; border: 1px solid rgba(22, 163, 74, 0.2);">
                                <i class="bi bi-check-circle me-1"></i>Đạt chuẩn
                            </span>
                        </div>
                    </div>
                ` : `
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted fw-medium" style="font-size: 12px;">Ảnh hiện trường (${sampleProofImages.length})</span>
                        <button type="button" class="btn btn-sm btn-light border px-2 py-1" id="drawerGalleryToggleBtn" onclick="toggleDrawerProofGallery()" style="font-size: 11.5px; border-radius: 7px;">Xem tất cả (${sampleProofImages.length})</button>
                    </div>
                    <div class="drawer-proof-grid is-compact mb-3" id="drawerProofGrid">
                        ${sampleProofImages.map(imgUrl => `
                            <img src="${imgUrl}" alt="Minh chứng" class="drawer-proof-img" onclick="window.open('${imgUrl}', '_blank')" title="Bấm để xem ảnh phóng to">
                        `).join('')}
                    </div>
                `}

                <div class="pt-2 border-top" style="border-color: rgba(17, 17, 17, 0.06) !important;">
                    <div class="fw-semibold text-muted mb-1" style="font-size: 11.5px;">Mô tả công việc từ CTV</div>
                    <div class="text-dark" style="font-size: 12.5px; line-height: 1.45; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;">
                        ${a.proof_note || 'Hoàn thành nhiệm vụ theo đúng phân công ca trực và bàn giao đầy đủ minh chứng.'}
                    </div>
                </div>
            </div>

            <!-- Tiêu chí nghiệm thu (Checklist động theo job, không nền xanh) -->
            <div>
                <div class="d-flex align-items-center justify-content-between mb-1.5">
                    <h6 class="fw-bold text-dark mb-0" style="font-size: 13px;">
                        Tiêu chí nghiệm thu (${inferJobCategory(a.shift_name).label})
                    </h6>
                    <span class="text-muted" style="font-size: 11px;"><span class="text-danger">*</span> Bắt buộc</span>
                </div>
                <div class="d-flex flex-column" id="drawerCriteriaList">
                    ${inferJobCategory(a.shift_name).criteria.map(c => `
                        <div class="proof-criterion-row ${c.checked ? 'is-checked' : ''}" data-required="${c.required ? '1' : '0'}" onclick="toggleDrawerCriterion(this)">
                            <div class="proof-criterion-checkbox"><i class="bi bi-check"></i></div>
                            <div class="d-flex align-items-center gap-1.5 flex-1 min-w-0" style="font-size: 12.5px; color: #1D1D1F; line-height: 1.35;">
                                <span>${c.text}${c.required ? ' <span class="text-danger">*</span>' : ''}</span>
                                <i class="bi bi-info-circle text-muted flex-shrink-0" style="font-size: 11px;" title="${c.tip}"></i>
                            </div>
                        </div>
                    `).join('')}
                </div>
            </div>

            <!-- Quyết định nghiệm thu (Tách rõ Duyệt vs Yêu cầu bổ sung) -->
            <div class="pt-2 border-top" style="border-color: rgba(17, 17, 17, 0.06) !important;">
                <h6 class="fw-bold text-dark mb-2" style="font-size: 13px;">Quyết định nghiệm thu</h6>
                <div class="d-flex gap-2 mb-2.5">
                    <button type="button" class="proof-decision-btn active-approve" id="btnDrawerOptApprove" onclick="handleDrawerDecisionChange('approve')">
                        <i class="bi bi-check-circle-fill"></i>
                        <span>Duyệt</span>
                    </button>
                    <button type="button" class="proof-decision-btn" id="btnDrawerOptRequestMore" onclick="handleDrawerDecisionChange('request_more')">
                        <i class="bi bi-arrow-repeat"></i>
                        <span>Yêu cầu bổ sung</span>
                    </button>
                </div>

                <div>
                    <label class="form-label text-dark fw-semibold mb-1" for="drawerDecisionNote" style="font-size: 12px;">
                        Ghi chú / Lý do <span id="drawerAsterisk" style="display: none; color: #DC2626;">*</span>
                    </label>
                    <textarea class="form-control" id="drawerDecisionNote" rows="2" placeholder="Nhập ghi chú cho CTV (nếu có)..." style="font-size: 12.5px; resize: none;"></textarea>
                </div>
            </div>
        </div>
    `;

    const footerHtml = `
        <button type="button" class="btn btn-sm btn-light border rounded-2 px-3" onclick="closeSaasDrawer()">Hủy</button>
        <button type="button" class="btn btn-sm btn-studio-obsidian px-3.5 d-inline-flex align-items-center gap-1.5" id="btnSubmitDrawerDecision" style="height: 34px;" onclick="submitProofVerificationFromDrawer(${a.assignment_id})">
            <i class="bi bi-check-lg"></i>
            <span>Xác nhận duyệt</span>
        </button>
    `;

    openSaasDrawer('Kiểm Tra & Duyệt Minh Chứng', `${a.full_name} (${a.student_code})`, bodyHtml, footerHtml);
}

function toggleDrawerProofGallery() {
    const grid = document.getElementById('drawerProofGrid');
    const btn = document.getElementById('drawerGalleryToggleBtn');
    if (!grid || !btn) return;
    const isCompact = grid.classList.toggle('is-compact');
    btn.textContent = isCompact ? `Xem tất cả (${grid.querySelectorAll('.drawer-proof-img').length})` : 'Thu gọn';
}

function openProofDrawer(assignmentId) {
    openProofVerificationDrawer(assignmentId);
}

function toggleDrawerCriterion(rowEl) {
    rowEl.classList.toggle('is-checked');
}

function handleDrawerDecisionChange(decision) {
    currentReviewDecision = decision;
    const optApprove = document.getElementById('btnDrawerOptApprove');
    const optReq = document.getElementById('btnDrawerOptRequestMore');
    const asterisk = document.getElementById('drawerAsterisk');
    const submitBtn = document.getElementById('btnSubmitDrawerDecision');
    const noteArea = document.getElementById('drawerDecisionNote');

    if (decision === 'approve') {
        if (optApprove) optApprove.classList.add('active-approve');
        if (optReq) optReq.classList.remove('active-request');
        if (asterisk) asterisk.style.display = 'none';
        if (submitBtn) {
            submitBtn.className = 'btn btn-sm btn-studio-obsidian px-3.5 d-inline-flex align-items-center gap-1.5';
            submitBtn.innerHTML = '<i class="bi bi-check-lg"></i><span>Xác nhận duyệt</span>';
        }
    } else {
        if (optReq) optReq.classList.add('active-request');
        if (optApprove) optApprove.classList.remove('active-approve');
        if (asterisk) asterisk.style.display = 'inline';
        if (noteArea) {
            noteArea.focus();
            if (!noteArea.value) noteArea.placeholder = 'Nhập lý do yêu cầu CTV bổ sung minh chứng (bắt buộc)...';
        }
        if (submitBtn) {
            submitBtn.className = 'btn btn-sm btn-warning rounded-2 px-3.5 d-inline-flex align-items-center gap-1.5 text-dark fw-semibold';
            submitBtn.innerHTML = '<i class="bi bi-arrow-repeat"></i><span>Gửi yêu cầu bổ sung</span>';
        }
    }
}

async function submitProofVerificationFromDrawer(assignmentId) {
    const submitBtn = document.getElementById('btnSubmitDrawerDecision');
    const noteArea = document.getElementById('drawerDecisionNote');
    const noteVal = noteArea ? noteArea.value.trim() : '';

    if (currentReviewDecision === 'approve') {
        const uncheckedRequired = Array.from(document.querySelectorAll('#drawerCriteriaList .proof-criterion-row[data-required="1"]'))
            .filter(el => !el.classList.contains('is-checked'));
        if (uncheckedRequired.length > 0) {
            showToast('Vui lòng kiểm tra đầy đủ các tiêu chí bắt buộc (*) trước khi duyệt!', 'warning');
            return;
        }
        if (!(await showPolymeeConfirm('Xác nhận duyệt minh chứng và chuyển lập Hợp đồng nghiệm thu?', { title: 'Duyệt minh chứng', confirmText: 'Duyệt ngay', variant: 'primary' }))) {
            return;
        }
    }

    if (currentReviewDecision === 'request_more' && !noteVal) {
        showToast('Vui lòng nhập lý do yêu cầu CTV bổ sung minh chứng!', 'warning');
        if (noteArea) noteArea.focus();
        return;
    }

    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Đang xử lý...';
    }

    try {
        const formData = new FormData();
        formData.append('assignment_id', assignmentId);
        formData.append('decision', currentReviewDecision);
        formData.append('note', noteVal);

        const res = await fetch('index.php?page=dashboard&action=verify_lecturer', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();

        if (data.success) {
            showToast(data.message || (currentReviewDecision === 'approve' ? 'Đã duyệt nghiệm thu thành công!' : 'Đã gửi yêu cầu bổ sung minh chứng!'), 'success');

            // Cập nhật trạng thái trong rawAccountingList
            if (typeof rawAccountingList !== 'undefined') {
                const acc = rawAccountingList.find(a => parseInt(a.assignment_id) === assignmentId);
                if (acc) {
                    if (currentReviewDecision === 'approve') {
                        acc.lecturer_verified = 1;
                        acc.contract_code = 'HDNT-2026-FPLY-' + String(assignmentId).padStart(3, '0');
                        acc.accounting_status = 'Approved';
                    } else {
                        acc.lecturer_verified = 0;
                        acc.accounting_status = 'Revision_Required';
                    }
                    if (noteVal) acc.proof_note = noteVal;
                }
            }

            // Cập nhật dòng bảng nghiệm thu
            const row = document.getElementById(`subRow_${assignmentId}`);
            if (row) {
                const statusCell = row.children[4];
                const actionCell = row.children[5];
                if (currentReviewDecision === 'approve') {
                    if (statusCell) {
                        statusCell.innerHTML = `
                            <span class="badge-saas" style="background: #ECFDF5; color: #15803D; border: 1px solid #BBF7D0;">
                                <span class="rounded-circle d-inline-block" style="width: 6px; height: 6px; background: #16A34A;"></span>
                                Đã nghiệm thu
                            </span>
                            <div class="text-sub font-monospace mt-1" style="font-size: 11px;">
                                HDNT-2026-FPLY-${String(assignmentId).padStart(3, '0')}
                            </div>
                        `;
                    }
                    if (actionCell) {
                        actionCell.innerHTML = `
                            <div class="d-flex align-items-center justify-content-end gap-1.5">
                                <button type="button" class="btn-action-secondary" onclick="openProofVerificationDrawer(${assignmentId})" title="Xem lại chi tiết hồ sơ nghiệm thu">
                                    <i class="bi bi-check-circle text-success"></i> Xem lại
                                </button>
                            </div>
                        `;
                    }
                } else {
                    if (statusCell) {
                        statusCell.innerHTML = `
                            <span class="badge-saas" style="background: #FFF7ED; color: #C2410C; border: 1px solid #FFEDD5;">
                                <span class="rounded-circle d-inline-block" style="width: 6px; height: 6px; background: #EA580C;"></span>
                                Cần bổ sung
                            </span>
                        `;
                    }
                }
            }

            closeSaasDrawer();
        } else {
            showToast(data.message || 'Lỗi khi xử lý duyệt nghiệm thu.', 'danger');
        }
    } catch (e) {
        showToast('Lỗi kết nối máy chủ.', 'danger');
    } finally {
        if (submitBtn) submitBtn.disabled = false;
    }
}

// 6. Chi tiết Hợp Đồng & Thanh Toán Drawer
function openContractDrawer(assignmentId) {
    const a = (typeof rawAccountingList !== 'undefined') ? rawAccountingList.find(item => parseInt(item.assignment_id) === parseInt(assignmentId)) : null;
    if (!a) return;

    const contractCode = a.contract_code || `HDNT-2026-FPLY-${String(a.assignment_id).padStart(3, '0')}`;
    const amount = parseInt(a.remuneration_amount || 150000);

    const bodyHtml = `
        <div class="mb-3">
            <span class="badge bg-light text-dark border font-monospace px-2.5 py-1 mb-2">
                ${contractCode}
            </span>
            <h4 class="fw-bold text-dark mb-1">Hợp Đồng Nghiệm Thu & Đề Nghị Chi Tiền</h4>
            <div class="text-muted small">${a.event_title} • ${a.shift_name}</div>
        </div>

        <div class="saas-kv-grid mb-3">
            <div class="saas-kv-item">
                <span class="saas-kv-label">Cộng Tác Viên</span>
                <span class="saas-kv-val">${a.full_name} (${a.student_code})</span>
            </div>
            <div class="saas-kv-item">
                <span class="saas-kv-label">Số Tiền Quyết Toán</span>
                <span class="saas-kv-val text-success font-monospace" style="font-size:15px;">${amount.toLocaleString('vi-VN')} đ</span>
            </div>
            <div class="saas-kv-item">
                <span class="saas-kv-label">Tài Khoản Nhận</span>
                <span class="saas-kv-val font-monospace">${a.bank_account_number || '1029384756'} (${a.bank_name || 'MB Bank'})</span>
            </div>
            <div class="saas-kv-item">
                <span class="saas-kv-label">Trạng Thái Hồ Sơ</span>
                <span class="saas-kv-val text-primary">${a.accounting_status || 'Đã đối soát'}</span>
            </div>
        </div>

        <div class="saas-card p-3 border mb-3">
            <strong class="text-dark d-block mb-2 small">Tiến Trình Chữ Ký Số Pháp Lý</strong>
            <div class="d-flex flex-column gap-2">
                <div class="d-flex align-items-center justify-content-between small">
                    <span>1. Giảng viên nghiệm thu chuyên môn:</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Đã xác nhận</span>
                </div>
                <div class="d-flex align-items-center justify-content-between small">
                    <span>2. Ban Hành chính - CSVC đối soát:</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Hợp lệ</span>
                </div>
                <div class="d-flex align-items-center justify-content-between small">
                    <span>3. Ban Giám Hiệu ký duyệt điện tử:</span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">Sẵn sàng chi trả</span>
                </div>
            </div>
        </div>
    `;

    const footerHtml = `
        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="closeSaasDrawer()">Đóng</button>
        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> In Hồ Sơ
        </button>
    `;

    openSaasDrawer('Hồ Sơ Hợp Đồng', contractCode, bodyHtml, footerHtml);
}

// 7. Chi tiết Nhật Ký Hoạt Động Drawer
function openAuditLogDrawer(logId) {
    const log = (typeof rawActivityLogs !== 'undefined') ? rawActivityLogs.find(item => parseInt(item.id) === parseInt(logId)) : null;
    if (!log) return;

    const bodyHtml = `
        <div class="mb-3">
            <span class="badge rounded-pill bg-info-subtle text-info border border-info-subtle px-2.5 py-1 mb-2 font-monospace">
                ${log.action}
            </span>
            <h4 class="fw-bold text-dark mb-1">Ghi Vết Kiểm Toán Hệ Thống</h4>
            <div class="text-muted small">Mã bản ghi: #${log.id}</div>
        </div>

        <div class="saas-kv-grid mb-3">
            <div class="saas-kv-item">
                <span class="saas-kv-label">Người Thực Hiện</span>
                <span class="saas-kv-val">${log.user_name} (${log.user_role || 'User'})</span>
            </div>
            <div class="saas-kv-item">
                <span class="saas-kv-label">Thời Điểm Ghi Nhận</span>
                <span class="saas-kv-val font-monospace">${log.created_at}</span>
            </div>
            <div class="saas-kv-item">
                <span class="saas-kv-label">Địa Chỉ IP</span>
                <span class="saas-kv-val font-monospace">${log.ip_address || '127.0.0.1'}</span>
            </div>
            <div class="saas-kv-item">
                <span class="saas-kv-label">Đối Tượng Tác Động</span>
                <span class="saas-kv-val font-monospace">${log.target_type || 'SYSTEM'} #${log.target_id || ''}</span>
            </div>
        </div>

        <div class="saas-card p-3 border bg-light">
            <strong class="text-dark d-block mb-1 small">Chi Tiết Thao Tác (Audit Payload)</strong>
            <pre class="mb-0 text-muted small" style="white-space:pre-wrap; word-break:break-all;">${log.details}</pre>
        </div>
    `;

    openSaasDrawer('Chi Tiết Kiểm Toán', `Bản ghi #${log.id}`, bodyHtml);
}


    // Giữ nguyên global hooks cho inline HTML handlers & các module khác
    global.openSaasDrawer = openSaasDrawer;
    global.closeSaasDrawer = closeSaasDrawer;
    global.openEventDrawer = openEventDrawer;
    global.openShiftDrawer = openShiftDrawer;
    global.toggleShiftDrawerEdit = toggleShiftDrawerEdit;
    global.saveShiftFromDrawer = saveShiftFromDrawer;
    global.openUserDrawer = openUserDrawer;
    global.openCtvProfileDrawer = openCtvProfileDrawer;
    global.openProofVerificationDrawer = openProofVerificationDrawer;
    global.toggleDrawerProofGallery = toggleDrawerProofGallery;
    global.openProofDrawer = openProofDrawer;
    global.toggleDrawerCriterion = toggleDrawerCriterion;
    global.handleDrawerDecisionChange = handleDrawerDecisionChange;
    global.submitProofVerificationFromDrawer = submitProofVerificationFromDrawer;
    global.openContractDrawer = openContractDrawer;
    global.openAuditLogDrawer = openAuditLogDrawer;

    global.PolyMeeSaasDrawer = {
        init() {},
        render() {},
        destroy() {
            closeSaasDrawer();
        },
        openSaasDrawer,
        closeSaasDrawer,
        openEventDrawer,
        openShiftDrawer,
        openUserDrawer,
        openCtvProfileDrawer,
        openProofVerificationDrawer,
        openProofDrawer,
        openContractDrawer,
        openAuditLogDrawer,
    };
})(window);
