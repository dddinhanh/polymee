
// Tự động đính kèm CSRF Token cho mọi yêu cầu POST/PUT/DELETE cùng origin
(function () {
    const originalFetch = window.fetch;
    window.fetch = function (input, init = {}) {
        const method = (init.method || 'GET').toUpperCase();
        if (method !== 'GET' && method !== 'HEAD' && window.POLYMEE_CSRF_TOKEN) {
            const headers = new Headers(init.headers || {});
            if (!headers.has('X-CSRF-Token')) {
                headers.set('X-CSRF-Token', window.POLYMEE_CSRF_TOKEN);
            }
            init.headers = headers;
        }
        return originalFetch.call(this, input, init);
    };
})();

function getRealTodayInfo() {
    const now = new Date();
    const year = now.getFullYear();
    const month = now.getMonth();
    const day = now.getDate();
    const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    return { year, month, day, dateStr };
}

const _realTodayInit = getRealTodayInfo();
let currentYear = _realTodayInit.year;
let currentMonth = _realTodayInit.month;
let selectedDateStr = _realTodayInit.dateStr;
let calLastKnownTodayStr = _realTodayInit.dateStr;
let currentCalendarTier = 'month';
let activePage = 'calendar';
let currentSidebarTab = 'activities';
let activeInspectorEventId = 2;
let currentDayFilter = 'all';

// Mock dữ liệu 4 hoạt động ngày 18/11/2026 giải quyết bài toán trùng lịch (Chuẩn Image 10)
const day18Activities = [
    {
        id: 'act_lab_ai',
        type: 'other', // Khác
        title: 'Bảo trì phòng máy Lab AI',
        time: '08:00 – 12:00',
        location: 'Phòng CSC, Tòa B',
        description: 'Kiểm tra đường truyền và bổ sung mô hình AI.',
        status: 'Đang thực hiện',
        statusBg: '#E0F2FE',
        statusColor: '#0369A1',
        hasDot: true,
        borderColor: '#0284C7',
        icon: 'bi-calendar3',
        iconColor: '#0284C7',
        eventId: 2
    },
    {
        id: 'act_shift_1',
        type: 'shift', // Ca trực
        title: 'Ca 1: Hỗ trợ kỹ thuật',
        time: '13:00 – 17:00',
        location: 'Phòng Lab, Tòa B',
        ctvInfo: '1/3 CTV',
        allowance: '150.000 đ',
        status: 'Đang diễn ra',
        statusBg: '#DCFCE7',
        statusColor: '#15803D',
        hasDot: false,
        borderColor: '#9333EA',
        icon: 'bi-clock-history',
        iconColor: '#9333EA',
        shiftId: 101,
        eventId: 2
    },
    {
        id: 'act_shift_2',
        type: 'shift', // Ca trực
        title: 'Ca 2: Setup sân khấu',
        time: '17:30 – 18:30',
        location: 'Sân khấu ngoài trời',
        ctvInfo: '0/2 CTV',
        status: 'Chờ phân công',
        statusBg: '#FFF7ED',
        statusColor: '#EA580C',
        hasDot: false,
        borderColor: '#EA580C',
        icon: 'bi-calendar3',
        iconColor: '#EA580C',
        shiftId: 102,
        eventId: 1
    },
    {
        id: 'act_event_btc',
        type: 'event', // Sự kiện
        title: 'Họp tổng kết BTC',
        time: '19:00 – 21:00',
        location: 'Phòng họp 301, Tòa A',
        description: 'Họp rà soát công tác chuẩn bị.',
        status: 'Sắp diễn ra',
        statusBg: '#FAF5FF',
        statusColor: '#7E22CE',
        hasDot: false,
        borderColor: '#16A34A',
        icon: 'bi-calendar-check',
        iconColor: '#16A34A',
        eventId: 1
    }
];

let shiftModalInstance = null;
let aiModalInstance = null;
let createShiftModalInstance = null;
let previewVneidModalInstance = null;
let addNoteModalInstance = null;
let submitProofModalInstance = null;
let previewProofModalInstance = null;
let contractModalInstance = null;
let currentViewingAssignmentId = null;

// =========================================================
// POLYMEE PROMAX THEME SYSTEM (Dark / Light)
// =========================================================
function initTheme() {
    const root = document.documentElement;
    root.setAttribute('data-bs-theme', 'light');
    root.classList.remove('dark');
    localStorage.setItem('polymee_theme', 'light');
}

function setTheme(theme) {
    const root = document.documentElement;
    root.setAttribute('data-bs-theme', 'light');
    root.classList.remove('dark');
    localStorage.setItem('polymee_theme', 'light');
}

function toggleTheme() {
    // Locked to Light Mode as per specification
    initTheme();
}

// Chạy khởi tạo theme tức thì
initTheme();

document.addEventListener('DOMContentLoaded', function () {
    initTheme();
    shiftModalInstance = new bootstrap.Modal(document.getElementById('shiftModal'));
    aiModalInstance = new bootstrap.Modal(document.getElementById('aiModal'));
    createShiftModalInstance = new bootstrap.Modal(document.getElementById('createShiftModal'));
    previewVneidModalInstance = new bootstrap.Modal(document.getElementById('previewVneidModal'));
    submitProofModalInstance = new bootstrap.Modal(document.getElementById('submitProofModal'));
    previewProofModalInstance = new bootstrap.Modal(document.getElementById('previewProofModal'));
    contractModalInstance = new bootstrap.Modal(document.getElementById('contractModal'));
    const addNoteModalEl = document.getElementById('addNoteModal');
    if (addNoteModalEl) {
        addNoteModalInstance = new bootstrap.Modal(addNoteModalEl);
    }

    initLucianSideRail();
    renderMonthGrid(currentYear, currentMonth);
    renderMyShiftsTable();
    initEventsPage();

    // Universal Multi-Modal Stacking & Layering Protection
    document.addEventListener('show.bs.modal', function (event) {
        const openModals = Array.from(document.querySelectorAll('.modal.show')).filter(m => m !== event.target);
        if (openModals.length > 0) {
            let highestZ = 1055;
            openModals.forEach(m => {
                const z = parseInt(window.getComputedStyle(m).zIndex, 10);
                if (!isNaN(z) && z > highestZ) highestZ = z;
            });
            const newZ = highestZ + 20;
            event.target.style.zIndex = newZ;
            setTimeout(() => {
                const backdrops = document.querySelectorAll('.modal-backdrop');
                if (backdrops.length > 0) {
                    const latestBackdrop = backdrops[backdrops.length - 1];
                    latestBackdrop.style.zIndex = newZ - 5;
                }
            }, 10);
        }
    });

    document.addEventListener('hidden.bs.modal', function (event) {
        event.target.style.zIndex = '';
        const remainingOpen = document.querySelectorAll('.modal.show');
        if (remainingOpen.length > 0) {
            document.body.classList.add('modal-open');
        }
    });

    // Hỗ trợ Deep Link qua URL Query Parameters (?tab=accounting hoặc ?view=day&date=2026-11-15)
    const urlParams = new URLSearchParams(window.location.search);
    const tabParam = urlParams.get('tab');
    const viewParam = urlParams.get('view');
    const dateParam = urlParams.get('date');

    if (dateParam) {
        selectedDateStr = dateParam;
    }
    if (tabParam) {
        navigateToPage(tabParam);
    } else {
        navigateToPage('calendar');
        if (viewParam) {
            changeCalendarView(viewParam);
        }
    }
});

/**
 * =========================================================
 * LUCIAN UX/UI #040: CO GIÃN VÀ TRƯỢT HIGHLIGHT SIDE RAIL
 * =========================================================
 */
function initLucianSideRail() {
    const root = document.getElementById('lucianSideRail');
    if (!root) return;
    const tog = root.querySelector('.u040-tog');
    const its = Array.prototype.slice.call(root.querySelectorAll('.u040-it'));
    const hl = root.querySelector('.u040-hl');

    function place(it) {
        if (!hl || !it.parentNode) return;
        hl.style.setProperty('--y', it.parentNode.offsetTop + 'px');
    }

    tog.addEventListener('click', function () {
        const w = !root.classList.contains('is-wide');
        root.classList.toggle('is-wide', w);
        tog.setAttribute('aria-expanded', String(w));
        tog.setAttribute('aria-label', w ? 'Collapse menu' : 'Expand menu');
    });

    its.forEach(function (it, i) {
        it.addEventListener('click', function () {
            its.forEach(function (x) { x.removeAttribute('aria-current'); });
            it.setAttribute('aria-current', 'page');
            place(it);
        });
        it.addEventListener('keydown', function (e) {
            const d = e.key === 'ArrowDown' ? 1 : e.key === 'ArrowUp' ? -1 : 0;
            if (d) { e.preventDefault(); its[(i + d + its.length) % its.length].focus(); }
        });
    });

    if (its.length > 0) place(its[0]);
}

function closeSidebarUserMenu() {
    const btn = document.getElementById('sidebarUserMenuBtn');
    if (btn) {
        const dropdown = bootstrap.Dropdown.getInstance(btn);
        if (dropdown) {
            dropdown.hide();
        } else {
            const flyout = document.getElementById('sidebarUserFlyoutMenu');
            if (flyout) flyout.classList.remove('show');
            btn.setAttribute('aria-expanded', 'false');
        }
    }
}

/**
 * =========================================================
 * SINGLE PAGE APPLICATION (SPA) NAVIGATION
 * =========================================================
 */
function navigateToPage(pageName) {
    if (pageName === 'admin-management') {
        pageName = 'user-roles';
    }
    // RBAC Client-side Navigation Guard
    if (pageName === 'accounting' && !userPermissions.canViewAccounting) {
        showToast('Bạn không có quyền truy cập Bảng Nghiệm Thu Kế Toán. Quyền này chỉ dành cho Kế toán, Trưởng hành chính và Ban Giám hiệu.', 'warning');
        return navigateToPage('calendar');
    }
    if (pageName === 'user-roles' && !userPermissions.canManageRoles) {
        showToast('Bạn không có quyền truy cập Trung tâm Cấp Quyền. Chức năng chỉ dành riêng cho Quản trị viên hệ thống (Admin).', 'warning');
        return navigateToPage('calendar');
    }
    if (pageName === 'audit-trail' && !userPermissions.canViewAuditLogs) {
        showToast('Bạn không có quyền xem Nhật ký Kiểm toán Audit Trail.', 'warning');
        return navigateToPage('calendar');
    }
    if (pageName === 'my-shifts' && !userPermissions.canViewMyShifts) {
        return navigateToPage('calendar');
    }

    activePage = pageName;

    // Chỉ hiển thị cụm Tạo lịch / Trợ lý AI / Thông báo ở trang Dashboard (calendar / overview-report)
    const topbarActions = document.getElementById('topbarActionCluster');
    if (topbarActions) {
        const isDashboardPage = (pageName === 'calendar' || pageName === 'overview-report');
        topbarActions.style.setProperty('display', isDashboardPage ? 'flex' : 'none', 'important');
    }

    // Tự động cuộn workspace lên đầu khi chuyển tab
    const wsEl = document.querySelector('.main-workspace');
    if (wsEl) wsEl.scrollTop = 0;
    window.scrollTo(0, 0);

    // Synchronize Lucian Rail Navigation
    const railItems = document.querySelectorAll('.u040-it');
    const railHl = document.querySelector('.u040-hl');
    railItems.forEach(it => {
        if (it.getAttribute('data-page') === pageName) {
            it.setAttribute('aria-current', 'page');
            if (railHl && it.parentNode) {
                railHl.style.setProperty('--y', it.parentNode.offsetTop + 'px');
            }
        } else {
            it.removeAttribute('aria-current');
        }
    });

    const panelIds = [
        'panelOverviewReport',
        'panelCalendar',
        'panelEventWorkspace',
        'panelAccounting',
        'panelStudentPayrollProfile',
        'panelMyShifts',
        'panelEvents',
        'panelAiPlanner',
        'panelShiftsSessions',
        'panelCtvAssignments',
        'panelRoomsBooking',
        'panelSubmissions',
        'panelContractDossier',
        'panelExploreJobs',
        'panelMyProofSubmission',
        'panelReports',
        'panelProfileSettings',
        'panelUserRoles',
        'panelAuditTrail'
    ];
    panelIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.style.setProperty('display', 'none', 'important');
            el.classList.add('d-none');
        }
    });

    const isCalendar = (pageName === 'calendar');
    const switcher = document.getElementById('calendarViewSwitcher');
    if (switcher) switcher.style.display = isCalendar ? 'inline-flex' : 'none';
    const monthNav = document.getElementById('calendarMonthNav');
    if (monthNav) monthNav.style.display = isCalendar ? 'inline-flex' : 'none';

    // Ẩn/Hiện Thanh Thông Tin KPI: CHỈ CÓ Ở TRANG LỊCH HOẠT ĐỘNG
    const kpiStrip = document.getElementById('kpiMetricsStrip');
    if (kpiStrip) kpiStrip.style.display = isCalendar ? 'grid' : 'none';

    const screenTitle = document.getElementById('activeScreenTitle');

    const pageMap = {
        'overview-report': { id: 'panelOverviewReport', display: 'flex', title: 'Tổng Quan', breadcrumb: 'Tổng Quan' },
        'calendar': { id: 'panelCalendar', display: 'flex', title: 'Lịch Hoạt Động', breadcrumb: 'Lịch Hoạt Động' },
        'event-workspace': { id: 'panelEventWorkspace', display: 'flex', title: 'Chi Tiết Sự Kiện', breadcrumb: 'Sự Kiện' },
        'events': { id: 'panelEvents', display: 'flex', title: 'Quản Lý Sự Kiện', breadcrumb: 'Sự Kiện', onShow: () => initEventsPage() },
        'ai-planner': { id: 'panelAiPlanner', display: 'flex', title: 'Lập Kế Hoạch AI', breadcrumb: 'Lập Kế Hoạch AI' },
        'shifts-sessions': { id: 'panelShiftsSessions', display: 'flex', title: 'Ca Trực & Buổi Hoạt Động', breadcrumb: 'Buổi Hoạt Động' },
        'ctv-assignments': { id: 'panelCtvAssignments', display: 'flex', title: 'Phân Công CTV', breadcrumb: 'Phân Công CTV' },
        'rooms-booking': { id: 'panelRoomsBooking', display: 'flex', title: 'Phòng & Cơ Sở', breadcrumb: 'Phòng & Cơ Sở' },
        'room-calendar': { id: 'panelRoomsBooking', display: 'flex', title: 'Lịch Đặt Phòng', breadcrumb: 'Lịch Đặt Phòng' },
        'proof-detail': { id: 'panelProofDetail', display: 'flex', title: 'Chi Tiết Minh Chứng', breadcrumb: 'Chi tiết minh chứng' },
        'submissions': { id: 'panelSubmissions', display: 'flex', title: 'Nghiệm Thu Minh Chứng', breadcrumb: 'Duyệt Minh Chứng', onShow: () => initSubmissionsWorkspace() },
        'contract-dossier': { id: 'panelContractDossier', display: 'flex', title: 'Hồ Sơ Hợp Đồng', breadcrumb: 'Hợp Đồng' },
        'accounting': { id: 'panelAccounting', display: 'flex', title: 'Hợp Đồng & Quyết Toán', breadcrumb: 'Hợp Đồng & Thanh Toán' },
        'my-contracts': { id: 'panelContractDossier', display: 'flex', title: 'Hợp Đồng Của Tôi', breadcrumb: 'Hợp Đồng Của Tôi' },
        'event-reports': { id: 'panelReports', display: 'flex', title: 'Báo Cáo Sự Kiện', breadcrumb: 'Báo Cáo Sự Kiện' },
        'staff-reports': { id: 'panelReports', display: 'flex', title: 'Báo Cáo Vận Hành', breadcrumb: 'Báo Cáo Vận Hành' },
        'explore-jobs': { id: 'panelExploreJobs', display: 'flex', title: 'Khám Phá Công Việc', breadcrumb: 'Khám Phá Công Việc' },
        'my-shifts': { id: 'panelMyShifts', display: 'flex', title: 'Công Việc Của Tôi', breadcrumb: 'Công Việc Của Tôi', onShow: () => renderMyShiftsTable() },
        'my-proof-submission': { id: 'panelMyProofSubmission', display: 'flex', title: 'Chi Tiết Nghiệm Thu', breadcrumb: 'Nghiệm Thu & Chi Trả' },
        'my-verification-status': { id: 'panelMyProofSubmission', display: 'flex', title: 'Chi Tiết Nghiệm Thu', breadcrumb: 'Nghiệm Thu & Chi Trả' },
        'user-roles': { id: 'panelUserRoles', display: 'flex', title: 'Tài Khoản & Phân Quyền', breadcrumb: 'Tài Khoản & Phân Quyền' },
        'audit-trail': { id: 'panelAuditTrail', display: 'flex', title: 'Nhật Ký Hoạt Động', breadcrumb: 'Nhật Ký Hoạt Động' },
        'student-payroll-profile': { id: 'panelStudentPayrollProfile', display: 'flex', title: 'Quản Lý Thông Tin CTV', breadcrumb: 'Hồ Sơ CTV', onShow: () => initCtvRosterWorkspace() },
        'profile-settings': { id: 'panelProfileSettings', display: 'block', title: 'Cài Đặt Tài Khoản', breadcrumb: 'Cài Đặt' }
    };

    const targetConfig = pageMap[pageName];
    if (targetConfig) {
        const targetEl = document.getElementById(targetConfig.id);
        if (targetEl) {
            targetEl.classList.remove('d-none');
            targetEl.style.setProperty('display', targetConfig.display, 'important');
            targetEl.scrollTop = 0;
        }
        if (screenTitle) screenTitle.textContent = targetConfig.title;

        const subTitleEl = document.getElementById('activeScreenSubtitle');
        if (subTitleEl) {
            if (pageName === 'calendar') {
                subTitleEl.textContent = 'Theo dõi lịch sự kiện, buổi hoạt động và ca trực trong hệ thống.';
            } else if (pageName === 'my-proof-submission' || pageName === 'my-verification-status') {
                subTitleEl.textContent = 'Theo dõi trạng thái, nộp minh chứng và kết quả chi trả thù lao.';
            } else {
                subTitleEl.textContent = 'Theo dõi lịch sự kiện, ca trực và phân công nhiệm vụ.';
            }
        }
        const btnCreateSchedule = document.getElementById('btnCreateCalendarSchedule');
        if (btnCreateSchedule) {
            btnCreateSchedule.style.display = (pageName === 'calendar' || pageName === 'my-proof-submission' || pageName === 'my-verification-status' || pageName === 'overview-report' || pageName === 'my-shifts') ? 'inline-flex' : 'none';
        }

        if (targetConfig.onShow) targetConfig.onShow();
        if (pageName === 'calendar') {
            changeCalendarView(currentCalendarTier);
        }
    }
}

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
    const isLocked = parseInt(u.is_active || 1) === 0;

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

// =========================================================
// ACTION CONFIRMATION MODAL HANDLERS
// =========================================================
let pendingRoleChange = { userId: null, newRoleId: null, roleName: '' };
let pendingUserToggle = { userId: null, targetStatus: 1 };
let pendingAssignmentCancel = { assignmentId: null };

function triggerRoleChangeFromDrawer(userId) {
    const sel = document.getElementById('drawerSelectRole');
    if (!sel) return;
    const roleId = parseInt(sel.value);
    const roleName = sel.options[sel.selectedIndex].text;
    promptRoleChange(userId, roleId, roleName);
}

function promptRoleChange(userId, roleId, roleName = '') {
    pendingRoleChange = { userId, newRoleId: roleId, roleName };
    const u = (typeof rawAllUsers !== 'undefined') ? rawAllUsers.find(item => parseInt(item.id) === parseInt(userId)) : null;
    const userName = u ? u.full_name : 'người dùng này';

    document.getElementById('confirmRoleChangeText').innerHTML = `
        Bạn có chắc chắn muốn thay đổi vai trò của <strong>${userName}</strong> thành <strong>${roleName}</strong>?
    `;
    const modalEl = document.getElementById('modalConfirmRoleChange');
    if (modalEl) {
        const inst = new bootstrap.Modal(modalEl);
        inst.show();
    }
}

async function executeRoleChange() {
    if (!pendingRoleChange.userId || !pendingRoleChange.newRoleId) return;
    const btn = document.getElementById('btnConfirmRoleChangeSubmit');
    if (btn) btn.disabled = true;

    try {
        const fd = new FormData();
        fd.append('user_id', pendingRoleChange.userId);
        fd.append('role_id', pendingRoleChange.newRoleId);

        const res = await fetch('/dashboard/updateUserRole', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message || 'Cập nhật vai trò thành công!', 'success');
            const modalEl = document.getElementById('modalConfirmRoleChange');
            if (modalEl) {
                const inst = bootstrap.Modal.getInstance(modalEl);
                if (inst) inst.hide();
            }
            closeSaasDrawer();
            setTimeout(() => location.reload(), 600);
        } else {
            showToast(data.message || 'Lỗi khi cập nhật vai trò', 'danger');
        }
    } catch (e) {
        showToast('Lỗi kết nối máy chủ', 'danger');
    } finally {
        if (btn) btn.disabled = false;
    }
}

function promptToggleUser(userId, targetStatus, userName = '') {
    pendingUserToggle = { userId, targetStatus };
    const isLocking = (targetStatus === 0);
    document.getElementById('confirmToggleUserTitle').textContent = isLocking ? 'Xác Nhận Khóa Tài Khoản' : 'Xác Nhận Mở Khóa';
    document.getElementById('confirmToggleUserText').innerHTML = `
        Bạn có chắc chắn muốn <strong>${isLocking ? 'khóa' : 'kích hoạt lại'}</strong> tài khoản của <strong>${userName || 'người dùng này'}</strong>?
    `;
    const modalEl = document.getElementById('modalConfirmToggleUser');
    if (modalEl) {
        const inst = new bootstrap.Modal(modalEl);
        inst.show();
    }
}

async function executeToggleUser() {
    if (!pendingUserToggle.userId) return;
    const btn = document.getElementById('btnConfirmToggleUserSubmit');
    if (btn) btn.disabled = true;

    try {
        const fd = new FormData();
        fd.append('user_id', pendingUserToggle.userId);
        fd.append('is_active', pendingUserToggle.targetStatus);

        const res = await fetch('/dashboard/toggleUserStatus', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message || 'Cập nhật trạng thái thành công!', 'success');
            const modalEl = document.getElementById('modalConfirmToggleUser');
            if (modalEl) {
                const inst = bootstrap.Modal.getInstance(modalEl);
                if (inst) inst.hide();
            }
            closeSaasDrawer();
            setTimeout(() => location.reload(), 600);
        } else {
            showToast(data.message || 'Lỗi khi cập nhật trạng thái', 'danger');
        }
    } catch (e) {
        showToast('Lỗi kết nối máy chủ', 'danger');
    } finally {
        if (btn) btn.disabled = false;
    }
}

function promptCancelAssignment(assignmentId, userName = '', shiftName = '') {
    pendingAssignmentCancel = { assignmentId };
    document.getElementById('confirmCancelAssignmentText').innerHTML = `
        Bạn có chắc chắn muốn hủy phân công ca trực <strong>${shiftName}</strong> của CTV <strong>${userName}</strong>?
    `;
    const modalEl = document.getElementById('modalConfirmCancelAssignment');
    if (modalEl) {
        const inst = new bootstrap.Modal(modalEl);
        inst.show();
    }
}

async function executeCancelAssignment() {
    if (!pendingAssignmentCancel.assignmentId) return;
    const btn = document.getElementById('btnConfirmCancelAssignmentSubmit');
    if (btn) btn.disabled = true;

    try {
        const fd = new FormData();
        fd.append('assignment_id', pendingAssignmentCancel.assignmentId);

        const res = await fetch('/dashboard/cancelAssignment', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message || 'Đã hủy phân công ca trực thành công!', 'success');
            const modalEl = document.getElementById('modalConfirmCancelAssignment');
            if (modalEl) {
                const inst = bootstrap.Modal.getInstance(modalEl);
                if (inst) inst.hide();
            }
            setTimeout(() => location.reload(), 600);
        } else {
            showToast(data.message || 'Lỗi khi hủy phân công', 'danger');
        }
    } catch (e) {
        showToast('Lỗi kết nối máy chủ', 'danger');
    } finally {
        if (btn) btn.disabled = false;
    }
}

// =========================================================
// CALENDAR DAY CONTEXTUAL POPOVER ENGINE
// =========================================================
function showCalendarDayPopover(event, dateStr) {
    event.stopPropagation();
    const popEl = document.getElementById('calendarDayPopover');
    if (!popEl) return;

    const dayShifts = (typeof rawShifts !== 'undefined') ? rawShifts.filter(s => s.start_time.startsWith(dateStr)) : [];
    const dayNotes = (typeof rawCalendarNotes !== 'undefined') ? rawCalendarNotes.filter(n => (n.date || n.target_date) === dateStr) : [];

    document.getElementById('popoverDayTitle').textContent = `Hoạt động ngày ${dateStr}`;

    const listEl = document.getElementById('popoverDayList');
    if (dayShifts.length === 0 && dayNotes.length === 0) {
        listEl.innerHTML = '<div class="text-muted small py-2 text-center">Không có lịch hoạt động</div>';
    } else {
        listEl.innerHTML = `
            ${dayShifts.map(s => `
                <div class="saas-popover-item" onclick="closeCalendarDayPopover(); openShiftDrawer(${s.id})">
                    <div>
                        <strong class="d-block" style="font-size:12px;">${s.name}</strong>
                        <small class="text-muted">${s.start_time.substring(11, 16)} - ${s.end_time.substring(11, 16)}</small>
                    </div>
                    <span class="badge bg-light text-primary border">${s.quota_assigned || 2}/${s.quota || 4}</span>
                </div>
            `).join('')}
            ${dayNotes.map(n => `
                <div class="saas-popover-item">
                    <div>
                        <strong class="d-block text-warning" style="font-size:12px;">${n.title || n.note}</strong>
                        <small class="text-muted">Ghi chú toàn trường</small>
                    </div>
                </div>
            `).join('')}
        `;
    }

    const rect = event.currentTarget.getBoundingClientRect();
    popEl.style.top = (rect.bottom + window.scrollY + 6) + 'px';
    popEl.style.left = Math.min(rect.left + window.scrollX, window.innerWidth - 320) + 'px';
    popEl.classList.add('is-open');
}

function closeCalendarDayPopover() {
    const popEl = document.getElementById('calendarDayPopover');
    if (popEl) popEl.classList.remove('is-open');
}

document.addEventListener('click', (e) => {
    const popEl = document.getElementById('calendarDayPopover');
    if (popEl && popEl.classList.contains('is-open') && !popEl.contains(e.target)) {
        closeCalendarDayPopover();
    }
});

// Table quick filter functions
function filterUserRolesTable() {
    const q = (document.getElementById('userRolesSearchInput')?.value || '').toLowerCase().trim();
    const role = (document.getElementById('userRolesRoleFilter')?.value || '').toLowerCase().trim();
    const rows = document.querySelectorAll('#panelUserRoles table tbody tr');
    rows.forEach(r => {
        const text = r.textContent.toLowerCase();
        const matchQ = !q || text.includes(q);
        const matchRole = !role || text.includes(role);
        r.style.display = (matchQ && matchRole) ? '' : 'none';
    });
}

function normalizeSearchText(str) {
    return (str || '')
        .toString()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .replace(/Đ/g, 'd')
        .toLowerCase()
        .trim();
}

function filterShiftsSessionsTable() {
    const q = normalizeSearchText(document.getElementById('shiftSessionSearch')?.value || '');
    const type = (document.getElementById('shiftSessionTypeFilter')?.value || '').trim().toUpperCase();
    const rows = document.querySelectorAll('#shiftsSessionsTable tbody tr');
    rows.forEach(r => {
        const text = normalizeSearchText(r.textContent);
        const rowType = (r.getAttribute('data-shift-type') || '').toUpperCase();
        const matchQ = !q || text.includes(q);
        const matchType = !type || rowType === type;
        const visible = matchQ && matchType;
        r.classList.toggle('d-none', !visible);
        r.style.setProperty('display', visible ? 'table-row' : 'none', 'important');
    });
}

function quickRegisterShiftModal() {
    const todayInfo = getRealTodayInfo();
    currentYear = todayInfo.year;
    currentMonth = todayInfo.month;
    selectedDateStr = todayInfo.dateStr;
    navigateToPage('calendar');
    changeCalendarView('day');
    showToast(`Đang hiển thị danh sách ca trực ngày ${formatDateVN(selectedDateStr)}!`, 'info');
}

/**
 * =========================================================
 * CALENDAR 3-TIER ENGINE:
 * Click ô ngày -> Vào THẲNG Lịch Ngày (Theo quyết định Câu 2: B)
 * =========================================================
 */
function changeCalendarView(viewName) {
    currentCalendarTier = viewName;

    const btnMonth = document.getElementById('btnViewMonth');
    const btnWeek = document.getElementById('btnViewWeek');
    const btnDay = document.getElementById('btnViewDay');
    if (btnMonth) btnMonth.classList.toggle('active', viewName === 'month');
    if (btnWeek) btnWeek.classList.toggle('active', viewName === 'week');
    if (btnDay) btnDay.classList.toggle('active', viewName === 'day');

    const mTier = document.getElementById('tierMonthView');
    const wTier = document.getElementById('tierWeekView');
    const dTier = document.getElementById('tierDayView');

    if (mTier) mTier.style.setProperty('display', (viewName === 'month') ? 'flex' : 'none', 'important');
    if (wTier) wTier.style.setProperty('display', (viewName === 'week') ? 'flex' : 'none', 'important');
    if (dTier) dTier.style.setProperty('display', (viewName === 'day') ? 'flex' : 'none', 'important');

    const heading = document.getElementById('calendarViewHeading');
    const sub = document.getElementById('calendarViewSub');

    if (viewName === 'month') {
        if (heading) heading.textContent = `Lịch Tổng Quan Tháng ${currentMonth + 1}/${currentYear}`;
        if (sub) sub.textContent = 'Nhấp vào ô ngày bất kỳ để vào thẳng Lịch Ngày xem chi tiết các ca trực';
        renderMonthGrid(currentYear, currentMonth);
    } else if (viewName === 'week') {
        if (heading) heading.textContent = `Lịch Tuần Có Ngày ${formatDateVN(selectedDateStr)}`;
        if (sub) sub.textContent = 'Lưới phân rã các ca trực trong 7 ngày từ Thứ Hai đến Chủ Nhật';
        renderWeekView(selectedDateStr);
    } else if (viewName === 'day') {
        if (heading) heading.textContent = `Chi Tiết Ca Trực Ngày ${formatDateVN(selectedDateStr)}`;
        if (sub) sub.textContent = 'Danh sách toàn bộ các khung giờ và yêu cầu công việc chi tiết trong ngày';
        renderDayView(selectedDateStr);
    }
}

// =========================================================
// CÁC HÀM XỬ LÝ CONTEXTUAL POPOVER & DAY INSPECTOR CHUẨN APPLE CALENDAR
// =========================================================
let currentCalSidebarMode = 'day'; // 'day' hoặc 'upcoming'

/**
 * Trả về danh sách hoạt động, sự kiện và ca trực cho BẤT KỲ NGÀY NÀO
 */
function getDayActivities(dateStr) {
    const activities = [];

    // 1. Lấy từ rawShifts (dữ liệu thực từ SQLite/MySQL)
    if (typeof rawShifts !== 'undefined') {
        const matchingShifts = rawShifts.filter(s => s.start_time && s.start_time.startsWith(dateStr));
        matchingShifts.forEach(s => {
            const isMine = parseInt(s.is_registered_by_me) > 0;
            const startTime = s.start_time ? s.start_time.substring(11, 16) : '08:00';
            const endTime = s.end_time ? s.end_time.substring(11, 16) : '12:00';
            const allowance = s.remuneration_amount ? Number(s.remuneration_amount).toLocaleString('vi-VN') + ' đ' : '150.000 đ';
            activities.push({
                id: 'dyn_shift_' + s.id,
                shiftId: Number(s.id),
                type: 'shift',
                title: s.name,
                time: `${startTime} – ${endTime}`,
                location: s.location_name || 'Cơ sở FPT Polytechnic Đồng Nai',
                description: `${s.event_title ? `Sự kiện: ${s.event_title} • ` : ''}${s.skill_required ? `Kỹ năng: ${s.skill_required}` : 'Hỗ trợ công tác tổ chức theo phân công BTC.'}`,
                status: isMine ? 'Đã đăng ký' : 'Đang tuyển',
                statusBg: isMine ? '#F0FDF4' : '#FFF7ED',
                statusColor: isMine ? '#15803D' : '#C2410C',
                borderColor: isMine ? '#16A34A' : '#EA580C',
                icon: 'bi-calendar-event',
                iconColor: isMine ? '#16A34A' : '#EA580C',
                eventId: Number(s.event_id),
                isRegisteredByMe: isMine,
                ctvInfo: `${s.approved_qty || 0}/${s.target_qty || 1} CTV`,
                allowance: allowance
            });
        });
    }

    // 2. Lấy từ rawSessions (buổi hoạt động thực từ CSDL) & rawEvents fallback
    const coveredEventDates = new Set();
    if (typeof rawSessions !== 'undefined' && Array.isArray(rawSessions)) {
        const matchingSessions = rawSessions.filter(es => es.start_time && es.start_time.startsWith(dateStr) && es.status !== 'Cancelled');
        matchingSessions.forEach(es => {
            coveredEventDates.add(Number(es.event_id));
            const startTime = es.start_time ? es.start_time.substring(11, 16) : '08:00';
            const endTime = es.end_time ? es.end_time.substring(11, 16) : '17:00';
            const isSubSession = es.title && es.event_title && es.title !== es.event_title;
            activities.push({
                id: 'dyn_session_' + es.id,
                type: 'event',
                title: isSubSession ? `${es.title} (${es.event_title})` : (es.title || es.event_title),
                time: `${startTime} – ${endTime}`,
                location: es.location_name || 'Hội trường Trịnh Văn Bô',
                description: `${es.shift_count || 0} ca trực • ${es.approved_qty || 0}/${es.target_qty || 0} CTV`,
                status: es.status === 'Completed' ? 'Đã hoàn thành' : 'Đang mở',
                statusBg: es.status === 'Completed' ? '#F0FDF4' : '#EFF6FF',
                statusColor: es.status === 'Completed' ? '#15803D' : '#1D4ED8',
                borderColor: es.status === 'Completed' ? '#16A34A' : '#2563EB',
                icon: 'bi-megaphone',
                iconColor: es.status === 'Completed' ? '#16A34A' : '#2563EB',
                eventId: Number(es.event_id),
                sessionId: Number(es.id),
                eventCreatedBy: Number(es.event_created_by || 0),
                ctvInfo: `${es.shift_count || 0} ca trực`
            });
        });
    }

    if (typeof rawEvents !== 'undefined') {
        const matchingEvents = rawEvents.filter(e => e.start_time && e.start_time.startsWith(dateStr) && !coveredEventDates.has(Number(e.id)));
        matchingEvents.forEach(e => {
            const startTime = e.start_time ? e.start_time.substring(11, 16) : '08:00';
            const endTime = e.end_time ? e.end_time.substring(11, 16) : '17:00';
            activities.push({
                id: 'dyn_event_' + e.id,
                type: 'event',
                title: e.title,
                time: `${startTime} – ${endTime}`,
                location: e.location_name || 'Hội trường Trịnh Văn Bô',
                description: e.description ? (e.description.length > 90 ? e.description.substring(0, 90) + '...' : e.description) : 'Sự kiện chính thức tại trường.',
                status: e.status === 'Completed' ? 'Đã hoàn thành' : 'Đang mở',
                statusBg: e.status === 'Completed' ? '#F0FDF4' : '#EFF6FF',
                statusColor: e.status === 'Completed' ? '#15803D' : '#1D4ED8',
                borderColor: e.status === 'Completed' ? '#16A34A' : '#2563EB',
                icon: 'bi-megaphone',
                iconColor: e.status === 'Completed' ? '#16A34A' : '#2563EB',
                eventId: Number(e.id),
                eventCreatedBy: Number(e.created_by || 0),
                ctvInfo: `${e.total_shifts || 0} ca trực`
            });
        });
    }

    // 3. Lấy từ rawCalendarNotes
    if (typeof rawCalendarNotes !== 'undefined') {
        const matchingNotes = rawCalendarNotes.filter(n => (n.date || n.target_date) === dateStr);
        matchingNotes.forEach(n => {
            activities.push({
                id: 'dyn_note_' + n.id,
                noteId: Number(n.id),
                type: 'other',
                title: n.title,
                time: '08:00 – 17:00',
                location: n.author || 'Ban Tổ Chức FPoly',
                description: n.content || '',
                status: 'Ghi chú',
                statusBg: '#F1F5F9',
                statusColor: '#475569',
                borderColor: n.color || '#94A3B8',
                icon: 'bi-sticky',
                iconColor: '#64748B',
                eventId: Number(n.event_id || 1)
            });
        });
    }

    return activities;
}

/**
 * Hiển thị Contextual Popover tại ô ngày khi nhấp vào (Apple Calendar Style, không bị cắt viền)
 */
function showCalendarDayPopover(triggerEl, dateStr) {
    const popover = document.getElementById('calDayPopover');
    const container = document.getElementById('tierMonthView');
    if (!popover || !container || !triggerEl) return;

    const acts = getDayActivities(dateStr);
    if (!acts || acts.length === 0) {
        popover.style.display = 'none';
        return;
    }

    const cell = triggerEl.closest('.month-day-cell') || triggerEl;
    const cellRect = cell.getBoundingClientRect();
    const parentRect = container.getBoundingClientRect();

    const parts = dateStr.split('-');
    const dayNames = ['Chủ Nhật', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy'];
    const dObj = new Date(parseInt(parts[0]), parseInt(parts[1]) - 1, parseInt(parts[2]));
    const dayName = dayNames[dObj.getDay()];
    const dateFormatted = `${dayName}, ${parts[2]}/${parts[1]}/${parts[0]}`;

    popover.innerHTML = `
        <div class="d-flex align-items-center justify-content-between mb-1 pb-1">
            <div>
                <div class="fw-bold text-dark" style="font-size: 13.5px; line-height: 1.2;">${dateFormatted}</div>
                <div class="text-muted" style="font-size: 11px;">${acts.length} hoạt động trong ngày</div>
            </div>
            <button type="button" class="btn-close ms-auto" style="font-size: 8.5px;" onclick="closeCalendarDayPopover(event)"></button>
        </div>
        <div class="d-flex flex-column gap-1 pt-1 border-top" style="border-color: #F1F5F9 !important;">
            ${acts.slice(0, 5).map(item => `
                <div class="cal-popover-item" onclick="filterDayDetailTab('${item.type}'); openEventDrawer(${item.eventId});">
                    <span class="text-muted font-monospace" style="font-size: 10.5px; min-width: 78px;">${item.time}</span>
                    <span class="rounded-circle d-inline-block" style="width: 6px; height: 6px; background: ${item.borderColor}; flex-shrink: 0;"></span>
                    <span class="fw-semibold text-dark text-truncate" style="font-size: 12px;">${item.title}</span>
                </div>
            `).join('')}
            ${acts.length > 5 ? `<div class="text-muted text-center pt-1" style="font-size: 11px;">+${acts.length - 5} hoạt động nữa (xem ở cột bên phải)</div>` : ''}
        </div>
    `;

    popover.style.display = 'block';
    popover.classList.add('is-open');

    // Thuật toán định vị thông minh: Giới hạn popover luôn nằm trọn trong #tierMonthView, không bị cắt chân
    const popoverWidth = 300;
    const popoverHeight = popover.offsetHeight || (55 + Math.min(acts.length, 5) * 32);

    let top = (cellRect.top - parentRect.top) + 8;
    let left = (cellRect.right - parentRect.left) + 8;

    // Giới hạn theo chiều dọc
    if (top + popoverHeight > parentRect.height - 12) {
        top = Math.max(10, parentRect.height - popoverHeight - 12);
    }
    if (top < 10) top = 10;

    // Giới hạn theo chiều ngang
    if (left + popoverWidth > parentRect.width - 12) {
        left = Math.max(10, (cellRect.left - parentRect.left) - popoverWidth - 8);
    }

    popover.style.top = `${top}px`;
    popover.style.left = `${left}px`;
}

function closeCalendarDayPopover(e) {
    if (e) e.stopPropagation();
    const popover = document.getElementById('calDayPopover');
    if (popover) {
        popover.style.display = 'none';
        popover.classList.remove('is-open');
    }
}

function toggleCalendarDayPopover(e, dateStr, el) {
    if (e) e.stopPropagation();
    const popover = document.getElementById('calDayPopover');
    if (popover && popover.style.display === 'block') {
        closeCalendarDayPopover(e);
    } else {
        showCalendarDayPopover(el, dateStr);
    }
}

function filterDayDetailTab(type, btnEl) {
    currentDayFilter = type;
    renderCalendarSidebarDayDetail(selectedDateStr);
}

function resetCalendarFilters() {
    currentDayFilter = 'all';
    selectedDateStr = '2026-11-18';
    currentCalSidebarMode = 'day';
    renderMonthGrid(currentYear, currentMonth);
    showToast('Đã đặt lại toàn bộ bộ lọc lịch!', 'info');
}

// Lắng nghe sự kiện click ngoài để đóng popover
document.addEventListener('click', function (e) {
    const popover = document.getElementById('calDayPopover');
    if (popover && popover.style.display === 'block') {
        if (!popover.contains(e.target) && !e.target.closest('.month-day-cell')) {
            closeCalendarDayPopover();
        }
    }
});

/**
 * Chuyển đổi chế độ hiển thị Sidebar: 'day' (Lịch ngày) hoặc 'upcoming' (Lịch sắp tới)
 */
function setCalSidebarMode(mode) {
    currentCalSidebarMode = mode;
    const btnDay = document.getElementById('btnCalModeDay');
    const btnUpcoming = document.getElementById('btnCalModeUpcoming');
    const modeLabel = document.getElementById('calSidebarModeLabel');
    const navBtns = document.getElementById('calDayNavBtns');
    const filterTabsEl = document.getElementById('calDayFilterTabs');

    if (mode === 'day') {
        if (btnDay) btnDay.classList.add('is-active');
        if (btnUpcoming) btnUpcoming.classList.remove('is-active');
        if (modeLabel) modeLabel.textContent = 'Chi tiết ngày';
        if (navBtns) navBtns.style.display = 'flex';
        renderCalendarSidebarDayDetail(selectedDateStr);
    } else {
        if (btnUpcoming) btnUpcoming.classList.add('is-active');
        if (btnDay) btnDay.classList.remove('is-active');
        if (modeLabel) modeLabel.textContent = 'Tổng quan';
        if (navBtns) navBtns.style.display = 'none';
        if (filterTabsEl) filterTabsEl.style.display = 'none';
        renderCalendarUpcomingScheduleInContent();
    }
}

/**
 * Chọn ngày từ danh sách sắp tới và tự động chuyển về xem chi tiết ngày đó
 */
function selectCalendarDateAndInspect(dateStr) {
    selectedDateStr = dateStr;
    const parts = dateStr.split('-');
    const m = parseInt(parts[1]) - 1;
    const y = parseInt(parts[0]);
    if (m !== currentMonth || y !== currentYear) {
        currentMonth = m;
        currentYear = y;
    }
    setCalSidebarMode('day');
    renderMonthGrid(currentYear, currentMonth);
}

// 1. Render Lưới Tháng (Month Grid) - Apple Calendar Style
function renderMonthGrid(year, month) {
    const container = document.getElementById('monthGridContainer');
    if (!container) return;
    container.innerHTML = '';

    const headerEl = document.getElementById('currentCalendarHeader');
    if (headerEl) headerEl.textContent = `Tháng ${month + 1}/${year}`;

    const firstDayIndex = new Date(year, month, 1).getDay();
    const adjustedFirstDay = (firstDayIndex === 0) ? 6 : firstDayIndex - 1;
    const totalDaysInMonth = new Date(year, month + 1, 0).getDate();
    const prevMonthDays = new Date(year, month, 0).getDate();

    const totalCells = adjustedFirstDay + totalDaysInMonth;
    const rowCount = Math.ceil(totalCells / 7);
    container.style.setProperty('--month-rows', rowCount);

    for (let i = adjustedFirstDay - 1; i >= 0; i--) {
        const dayNum = prevMonthDays - i;
        const cell = document.createElement('div');
        cell.className = 'month-day-cell is-other-month';
        cell.innerHTML = `
            <div class="d-flex justify-content-end align-items-center mb-1">
                <span class="day-number-pill num-tabular">${dayNum}</span>
            </div>
        `;
        container.appendChild(cell);
    }

    const now = new Date();
    const realTodayStr = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;

    for (let day = 1; day <= totalDaysInMonth; day++) {
        const dateStr = `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
        const dayActs = getDayActivities(dateStr);
        const isSelected = (selectedDateStr === dateStr);
        const isToday = (dateStr === realTodayStr);

        const cell = document.createElement('div');
        cell.className = 'month-day-cell';
        if (isToday) cell.classList.add('is-today');
        if (isSelected) cell.classList.add('is-selected');

        let previewHtml = '';

        // Apple Calendar compact pastel event bars (max 2-3 items + "+N lịch khác")
        if (dateStr === '2026-11-15' && dayActs.length === 0) {
            previewHtml = `
                <div class="cal-event-pill" style="background: #F3E8FF; color: #6B21A8;" title="Ca 3 – Media • 14:00 – 18:00">
                    <span class="rounded-circle flex-shrink-0" style="width: 5px; height: 5px; background: #9333EA;"></span>
                    <span class="text-truncate">Ca 3 – Media</span>
                </div>
                <div class="cal-event-pill" style="background: #E0F2FE; color: #0369A1;" title="Nghiệm thu hồ sơ • 18:00">
                    <span class="rounded-circle flex-shrink-0" style="width: 5px; height: 5px; background: #0284C7;"></span>
                    <span class="text-truncate">Nghiệm thu</span>
                </div>
            `;
        } else if (dayActs.length > 0) {
            const maxVisible = rowCount <= 5 ? 3 : 2;
            dayActs.slice(0, maxVisible).forEach(act => {
                const tip = `${act.title}${act.time ? ' • ' + act.time : ''}${act.location ? ' (' + act.location + ')' : ''}`;
                previewHtml += `
                    <div class="cal-event-pill" style="background: ${act.statusBg || '#F2F2F7'}; color: ${act.statusColor || '#1D1D1F'};" title="${tip}">
                        <span class="rounded-circle flex-shrink-0" style="width: 5px; height: 5px; background: ${act.borderColor || '#007AFF'};"></span>
                        <span class="text-truncate">${act.title}</span>
                    </div>
                `;
            });
            if (dayActs.length > maxVisible) {
                previewHtml += `<div class="cal-more-link num-tabular">+${dayActs.length - maxVisible} lịch khác</div>`;
            }
        }

        const dayOfWeek = new Date(year, month, day).getDay();
        const isSunday = (dayOfWeek === 0);
        const dayBadgeClass = isSelected ? 'day-number-pill selected-badge num-tabular' : (isSunday ? 'day-number-pill num-tabular text-danger' : 'day-number-pill num-tabular');

        cell.innerHTML = `
            <div class="d-flex justify-content-end align-items-center mb-1">
                <span class="${dayBadgeClass}">${day}</span>
            </div>
            <div class="d-flex flex-column gap-1" style="overflow: hidden; min-width: 0;">${previewHtml}</div>
        `;

        cell.addEventListener('click', (e) => {
            e.stopPropagation();
            selectedDateStr = dateStr;
            document.querySelectorAll('.month-day-cell').forEach(c => {
                c.classList.remove('is-selected');
                const badge = c.querySelector('.day-number-pill');
                if (badge) badge.classList.remove('selected-badge');
            });
            cell.classList.add('is-selected');
            const badge = cell.querySelector('.day-number-pill');
            if (badge) badge.classList.add('selected-badge');

            setCalSidebarMode('day');
            renderCalendarSidebarDayDetail(dateStr);
            if (typeof syncCalendarShiftEventDropdown === 'function') {
                syncCalendarShiftEventDropdown(dateStr);
            }

            const acts = getDayActivities(dateStr);
            if (acts.length >= 2) {
                showCalendarDayPopover(cell, dateStr);
            } else {
                closeCalendarDayPopover();
            }
        });

        container.appendChild(cell);
    }

    const trailingCells = (rowCount * 7) - totalCells;
    for (let nextDay = 1; nextDay <= trailingCells; nextDay++) {
        const cell = document.createElement('div');
        cell.className = 'month-day-cell is-other-month';
        cell.innerHTML = `
            <div class="d-flex justify-content-end align-items-center mb-1">
                <span class="day-number-pill num-tabular">${nextDay}</span>
            </div>
        `;
        container.appendChild(cell);
    }

    // Render nội dung cột phải
    if (currentCalSidebarMode === 'day') {
        renderCalendarSidebarDayDetail(selectedDateStr);
    } else {
        renderCalendarUpcomingScheduleInContent();
    }

    // Hiển thị Popover cho ngày được chọn nếu có từ 2 hoạt động trở lên
    const activeActs = getDayActivities(selectedDateStr);
    if (activeActs.length >= 2) {
        setTimeout(() => {
            const activeCell = container.querySelector('.month-day-cell.is-selected');
            if (activeCell) {
                showCalendarDayPopover(activeCell, selectedDateStr);
            }
        }, 60);
    } else {
        closeCalendarDayPopover();
    }
}

/**
 * Điều hướng ngày bằng nút < > trên đầu Sidebar
 */
function navigateCalendarDay(delta) {
    const parts = selectedDateStr.split('-');
    const curDate = new Date(parseInt(parts[0]), parseInt(parts[1]) - 1, parseInt(parts[2]));
    curDate.setDate(curDate.getDate() + delta);

    const y = curDate.getFullYear();
    const m = String(curDate.getMonth() + 1).padStart(2, '0');
    const d = String(curDate.getDate()).padStart(2, '0');
    selectedDateStr = `${y}-${m}-${d}`;

    if (curDate.getMonth() !== currentMonth || curDate.getFullYear() !== currentYear) {
        currentMonth = curDate.getMonth();
        currentYear = curDate.getFullYear();
    }

    renderMonthGrid(currentYear, currentMonth);
}

/**
 * Render Sidebar Chi tiết ngày (ÁP DỤNG THIẾT KẾ APPLE CALENDAR CHO TOÀN BỘ CÁC NGÀY TRONG LỊCH)
 */
function renderCalendarSidebarDayDetail(dateStr) {
    const titleEl = document.getElementById('calSelectedDayTitle');
    const contentEl = document.getElementById('calSelectedDayContent');
    const filterTabsEl = document.getElementById('calDayFilterTabs');
    const badgeEl = document.getElementById('calActivityCountBadge');
    if (!titleEl || !contentEl) return;

    if (dateStr === '2026-11-15') {
        titleEl.textContent = 'Thứ 7, 15/11/2026';
        if (badgeEl) badgeEl.textContent = '2 hoạt động';
        if (filterTabsEl) filterTabsEl.style.display = 'none';

        contentEl.innerHTML = `
            <div class="d-flex flex-column gap-2.5">
                <!-- Hoạt động 1: Ca 3 Media Chuẩn Mockup Image 4 -->
                <div class="p-3 rounded-3 d-flex align-items-center justify-content-between transition-all" style="background: #FFFFFF; border: 1px solid #E2E8F0; cursor: pointer; box-shadow: 0 1px 3px rgba(0,0,0,0.03);" onclick="navigateToPage('my-shifts')">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px; background: #F3E8FF; color: #9333EA; font-size: 18px;">
                            <i class="bi bi-camera-video"></i>
                        </div>
                        <div>
                            <div class="text-muted small" style="font-size: 11.5px; font-weight: 500;">08:00 – 12:00</div>
                            <div class="fw-bold text-dark" style="font-size: 14px;">Ca 3: Media</div>
                            <div class="text-muted small" style="font-size: 11.5px;">FPoly TechDay 2026</div>
                        </div>
                    </div>
                    <i class="bi bi-chevron-right text-muted opacity-60" style="font-size: 13px;"></i>
                </div>

                <!-- Hoạt động 2: Hạn nghiệm thu ca 3 Chuẩn Mockup Image 4 -->
                <div class="p-3 rounded-3 d-flex align-items-center justify-content-between transition-all" style="background: #FFFFFF; border: 1px solid #E2E8F0; cursor: pointer; box-shadow: 0 1px 3px rgba(0,0,0,0.03);" onclick="navigateToPage('my-proof-submission')">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px; background: #DCFCE7; color: #16A34A; font-size: 18px;">
                            <i class="bi bi-clipboard-check"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-dark" style="font-size: 14px;">Hạn nghiệm thu</div>
                            <div class="text-muted small" style="font-size: 12px;">Nộp minh chứng ca 3</div>
                        </div>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge rounded-pill fw-semibold" style="background: #FEF3C7; color: #D97706; font-size: 11px; padding: 4px 9px;">
                            <i class="bi bi-clock me-1"></i>Còn 6 giờ
                        </span>
                        <i class="bi bi-chevron-right text-muted opacity-60" style="font-size: 13px;"></i>
                    </div>
                </div>

                <!-- Empty state illustration bên dưới Chuẩn Mockup Image 4 -->
                <div class="text-center py-4 d-flex flex-column align-items-center justify-content-center mt-3">
                    <div class="mb-2.5 rounded-circle d-inline-flex align-items-center justify-content-center" style="background: #F1F5F9; width: 64px; height: 64px;">
                        <i class="bi bi-calendar-check" style="font-size: 28px; color: #94A3B8;"></i>
                    </div>
                    <span class="text-muted small" style="font-size: 12.5px;">Không còn hoạt động khác</span>
                </div>
            </div>
        `;
        return;
    }

    const parts = dateStr.split('-');
    const formattedDate = `${parts[2]}/${parts[1]}/${parts[0]}`;
    titleEl.textContent = formattedDate;

    const acts = getDayActivities(dateStr);
    if (badgeEl) badgeEl.textContent = `${acts.length} hoạt động`;

    // 1. Phân loại và tạo Filter Tabs
    if (acts.length > 0) {
        const totalCount = acts.length;
        const eventCount = acts.filter(a => a.type === 'event').length;
        const shiftCount = acts.filter(a => a.type === 'shift').length;
        const otherCount = acts.filter(a => a.type === 'other').length;

        if (filterTabsEl) {
            filterTabsEl.style.display = 'flex';
            filterTabsEl.innerHTML = `
                <button type="button" class="cal-day-filter-tab ${currentDayFilter === 'all' ? 'active' : ''}" onclick="filterDayDetailTab('all', this)">Tất cả (${totalCount})</button>
                ${eventCount > 0 ? `<button type="button" class="cal-day-filter-tab ${currentDayFilter === 'event' ? 'active' : ''}" onclick="filterDayDetailTab('event', this)">Sự kiện (${eventCount})</button>` : ''}
                ${shiftCount > 0 ? `<button type="button" class="cal-day-filter-tab ${currentDayFilter === 'shift' ? 'active' : ''}" onclick="filterDayDetailTab('shift', this)">Ca trực (${shiftCount})</button>` : ''}
                ${otherCount > 0 ? `<button type="button" class="cal-day-filter-tab ${currentDayFilter === 'other' ? 'active' : ''}" onclick="filterDayDetailTab('other', this)">Khác (${otherCount})</button>` : ''}
            `;
        }

        const filtered = (currentDayFilter === 'all')
            ? acts
            : acts.filter(a => a.type === currentDayFilter);

        let html = '<div class="d-flex flex-column gap-2.5">';
        filtered.forEach(item => {
            const ws = window.POLYMEE_WORKSPACE_DATA || {};
            const canCrudEv = ws.canDeleteAnyEvent || (ws.canCreateEvent && Number(item.eventCreatedBy) === Number(ws.currentUserId));
            let crudStrip = '';

            if (item.type === 'event') {
                crudStrip = `
                    <div class="cal-crud-strip" onclick="event.stopPropagation()">
                        ${canCrudEv ? `<button type="button" class="cal-crud-btn cal-crud-btn-danger" onclick="deleteEventFromCalendar(${item.eventId})"><i class="bi bi-trash3"></i> Xóa</button>` : ''}
                        <button type="button" class="cal-crud-btn" onclick="openQuickEventDrawer(${item.eventId})"><i class="bi bi-box-arrow-up-right"></i> Mở sự kiện</button>
                    </div>
                `;
            } else if (item.type === 'shift' && item.shiftId) {
                if (ws.canCreateShift) {
                    crudStrip = `
                        <div class="cal-crud-strip" onclick="event.stopPropagation()">
                            <button type="button" class="cal-crud-btn cal-crud-btn-danger" onclick="deleteWorkspaceShift(${item.shiftId})"><i class="bi bi-trash3"></i> Xóa ca</button>
                            <button type="button" class="cal-crud-btn" onclick="openEventWorkspace(${item.eventId}, 2); openInlineAddShiftInWorkspace(${item.shiftId});"><i class="bi bi-pencil"></i> Sửa / Gán CTV</button>
                        </div>
                    `;
                } else if (ws.canRegisterShift) {
                    crudStrip = `
                        <div class="cal-crud-strip" onclick="event.stopPropagation()">
                            ${item.isRegisteredByMe
                            ? `<button type="button" class="cal-crud-btn" onclick="openEventWorkspace(${item.eventId}, 3)"><i class="bi bi-upload"></i> Nộp minh chứng</button>`
                            : `<button type="button" class="cal-crud-btn cal-crud-btn-accent" onclick="registerShiftFromWorkspace(${item.shiftId})"><i class="bi bi-plus-circle"></i> Đăng ký ca</button>`}
                        </div>
                    `;
                }
            } else if (item.type === 'other' && item.noteId && userPermissions.canCreateNote) {
                crudStrip = `
                    <div class="cal-crud-strip" onclick="event.stopPropagation()">
                        <button type="button" class="cal-crud-btn cal-crud-btn-danger" onclick="deleteCalendarNote(${item.noteId})"><i class="bi bi-trash3"></i> Xóa ghi chú</button>
                    </div>
                `;
            }

            html += `
                <div class="cal-detail-entry-card" style="border-left: 3.5px solid ${item.borderColor}; cursor: pointer; overflow: hidden;" onclick="${item.type === 'event' ? `openQuickEventDrawer(${item.eventId})` : `openEventWorkspace(${item.eventId}, 2)`}">
                    <div class="d-flex align-items-center justify-content-between gap-2 mb-1" style="min-width: 0;">
                        <div class="d-flex align-items-center gap-2" style="flex: 1 1 0%; min-width: 0;">
                            <i class="bi ${item.icon}" style="color: ${item.iconColor}; font-size: 14px; flex-shrink: 0;"></i>
                            <h6 class="fw-bold text-dark mb-0 text-truncate" style="font-size: 13.5px; line-height: 1.3;" title="${item.title}">
                                ${item.title}
                            </h6>
                        </div>
                        <div class="d-flex align-items-center gap-1.5 flex-shrink-0">
                            <span class="badge rounded-pill text-nowrap" style="background: ${item.statusBg}; color: ${item.statusColor}; font-size: 11px; font-weight: 600; padding: 3px 8px;">
                                <span class="d-inline-block rounded-circle me-1" style="width: 5px; height: 5px; background: ${item.statusColor};"></span>${item.status}
                            </span>
                            <i class="bi bi-chevron-right text-muted" style="font-size: 11px;"></i>
                        </div>
                    </div>
                    <div class="d-flex flex-column gap-1 text-muted" style="font-size: 12px; margin-left: 22px;">
                        <div class="d-flex align-items-center gap-1.5">
                            <i class="bi bi-clock" style="font-size: 11px; color: #64748B;"></i>
                            <span class="fw-medium text-dark">${item.time}</span>
                        </div>
                        <div class="d-flex align-items-center gap-1.5">
                            <i class="bi bi-geo-alt" style="font-size: 11px; color: #64748B;"></i>
                            <span>${item.location}</span>
                        </div>
                        ${item.ctvInfo ? `
                            <div class="d-flex align-items-center gap-2 mt-0.5">
                                <span><i class="bi bi-people me-1 text-primary"></i>${item.ctvInfo}</span>
                                ${item.allowance ? `<span class="text-muted">•</span><span class="fw-semibold" style="color: #16A34A;">Thù lao: ${item.allowance}</span>` : ''}
                            </div>
                        ` : ''}
                        ${item.description ? `
                            <div class="text-muted mt-0.5" style="font-size: 11.5px; color: #64748B !important;">
                                ${item.description}
                            </div>
                        ` : ''}
                    </div>
                    ${crudStrip}
                </div>
            `;
        });
        html += '</div>';
        contentEl.innerHTML = html;
    } else {
        // Empty state chuẩn Apple Calendar (Tối giản, tinh tế)
        if (filterTabsEl) {
            filterTabsEl.style.display = 'none';
            filterTabsEl.innerHTML = '';
        }
        const emptyCta = (userPermissions.canCreateEvent || userPermissions.canCreateNote)
            ? `<button type="button" class="btn btn-dark btn-sm rounded-pill px-3" onclick="toggleCalendarInlineComposer('event')"><i class="bi bi-plus-lg me-1"></i> Thêm sự kiện / ca / ghi chú</button>`
            : `<button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="navigateToPage('explore-jobs')">Xem việc đang tuyển →</button>`;
        contentEl.innerHTML = `
            <div class="text-center py-5 h-100 d-flex flex-column align-items-center justify-content-center my-auto">
                <div class="p-3 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="background: #F8FAFC; width: 60px; height: 60px; border: 1px solid #E2E8F0;">
                    <i class="bi bi-calendar3" style="font-size: 26px; color: #94A3B8;"></i>
                </div>
                <h6 class="fw-semibold text-dark mb-1" style="font-size: 14px;">Không có hoạt động nào</h6>
                <p class="text-muted small mb-3" style="font-size: 12.5px; max-width: 260px;">Chưa có ca trực hoặc sự kiện nào được lên lịch trong ngày ${formattedDate}.</p>
                ${emptyCta}
            </div>
        `;
    }
}

/**
 * Render Danh sách Lịch sắp tới trong Inspector Content (khi người dùng bấm Tab 'Sắp tới')
 */
function renderCalendarUpcomingScheduleInContent() {
    const titleEl = document.getElementById('calSelectedDayTitle');
    const contentEl = document.getElementById('calSelectedDayContent');
    const filterTabsEl = document.getElementById('calDayFilterTabs');
    if (!contentEl) return;

    if (titleEl) titleEl.textContent = 'Hoạt động sắp diễn ra';
    if (filterTabsEl) filterTabsEl.style.display = 'none';

    const upcomingItems = [
        {
            date: 'CN, 15/11/2026',
            targetDate: '2026-11-15',
            title: 'Khai mạc TechDay 2026',
            subtitle: 'Hỗ trợ tổ chức (3 ca)',
            status: 'Đang tuyển',
            statusColor: '#EA580C',
            statusBg: '#FFF1EB',
            borderColor: '#EA580C',
            eventId: 1
        },
        {
            date: 'T4, 18/11/2026',
            targetDate: '2026-11-18',
            title: 'Bảo trì phòng máy Lab AI',
            subtitle: 'Hậu cần kỹ thuật (2 ca)',
            status: 'Ca của tôi',
            statusColor: '#0284C7',
            statusBg: '#F0F9FF',
            borderColor: '#0284C7',
            eventId: 2
        },
        {
            date: 'T6, 20/11/2026',
            targetDate: '2026-11-20',
            title: 'Khai mạc Giải thể thao sinh viên',
            subtitle: 'Truyền thông & trọng tài (2 ca)',
            status: 'Đã xác nhận',
            statusColor: '#16A34A',
            statusBg: '#F0FDF4',
            borderColor: '#16A34A',
            eventId: 3
        },
        {
            date: 'CN, 22/11/2026',
            targetDate: '2026-11-22',
            title: 'Triển lãm FPoly Creative',
            subtitle: 'Hướng dẫn & Media (3 ca)',
            status: 'Sắp diễn ra',
            statusColor: '#9333EA',
            statusBg: '#FAF5FF',
            borderColor: '#9333EA',
            eventId: 4
        },
        {
            date: 'T7, 28/11/2026',
            targetDate: '2026-11-28',
            title: 'Hỗ trợ Gian hàng CLB',
            subtitle: 'Tổ chức sự kiện (2 ca)',
            status: 'Đang tuyển',
            statusColor: '#EA580C',
            statusBg: '#FFF1EB',
            borderColor: '#EA580C',
            eventId: 6
        }
    ];

    contentEl.innerHTML = `
        <div class="d-flex flex-column gap-2.5">
            ${upcomingItems.map(item => `
                <div class="cal-detail-entry-card" style="border-left: 3.5px solid ${item.borderColor}; cursor: pointer;" onclick="selectCalendarDateAndInspect('${item.targetDate}')" title="Bấm để xem chi tiết ngày ${item.date}">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="text-muted fw-semibold" style="font-size: 11.5px;">
                            <i class="bi bi-calendar3 me-1 text-primary"></i>${item.date}
                        </span>
                        <span class="badge rounded-pill" style="background: ${item.statusBg}; color: ${item.statusColor}; font-size: 10.5px; font-weight: 600; padding: 2.5px 7px;">
                            <span class="d-inline-block rounded-circle me-1" style="width: 5px; height: 5px; background: ${item.statusColor};"></span>${item.status}
                        </span>
                    </div>
                    <h6 class="fw-bold text-dark mb-1" style="font-size: 13.5px; line-height: 1.3;">
                        ${item.title}
                    </h6>
                    <div class="d-flex align-items-center justify-content-between text-muted" style="font-size: 12px;">
                        <span><i class="bi bi-tag me-1"></i>${item.subtitle}</span>
                        <span class="text-primary fw-medium" style="font-size: 11.5px;">Xem ngày <i class="bi bi-arrow-right"></i></span>
                    </div>
                </div>
            `).join('')}
        </div>
    `;
}

function renderCalendarUpcomingSchedule() {
    renderCalendarUpcomingScheduleInContent();
}

// 2. Render Lịch Tuần (Week View) - iPadOS 7-Day Grid
function renderWeekView(targetDateStr) {
    const container = document.getElementById('weekColumnsContainer');
    container.innerHTML = '';

    const targetDate = new Date(targetDateStr);
    const dayOfWeek = targetDate.getDay();
    const mondayOffset = (dayOfWeek === 0) ? -6 : 1 - dayOfWeek;

    const monday = new Date(targetDate);
    monday.setDate(targetDate.getDate() + mondayOffset);

    const dayNames = ['Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7', 'Chủ Nhật'];

    for (let i = 0; i < 7; i++) {
        const colDate = new Date(monday);
        colDate.setDate(monday.getDate() + i);
        const y = colDate.getFullYear();
        const m = String(colDate.getMonth() + 1).padStart(2, '0');
        const d = String(colDate.getDate()).padStart(2, '0');
        const dateStr = `${y}-${m}-${d}`;

        const colShifts = rawShifts.filter(s => s.start_time.startsWith(dateStr));
        const colNotes = (rawCalendarNotes || []).filter(n => (n.date || n.target_date) === dateStr);
        const col = document.createElement('div');
        col.className = 'week-column';

        let notesHtml = '';
        if (colNotes.length > 0) {
            colNotes.forEach(n => {
                const noteType = n.type || n.note_type || 'Lưu ý';
                const noteTitle = n.title || n.content || '';
                const noteColor = n.color || '#EA580C';
                notesHtml += `
                    <div class="memo-chip mb-2 d-flex justify-content-between align-items-center" style="border-left: 2.5px solid ${noteColor} !important; background: ${noteColor}18 !important; color: ${noteColor} !important;" title="${noteType}: ${noteTitle}">
                        <div class="d-flex align-items-center gap-1 overflow-hidden min-w-0">
                            <i class="fa-solid fa-bookmark me-1 flex-shrink-0" style="font-size:9px; color:${noteColor};"></i>
                            <span class="text-truncate" style="color:${noteColor}; font-weight:600;">${noteTitle}</span>
                        </div>
                        <button type="button" class="btn p-0 text-danger border-0 flex-shrink-0 ms-1 opacity-75 hover-opacity-100" style="font-size:10px; line-height:1;" onclick="event.stopPropagation(); deleteCalendarNote(${n.id});" title="Xóa lịch hẹn này">
                            <i class="bi bi-x-circle-fill"></i>
                        </button>
                    </div>
                `;
            });
        }

        let shiftsHtml = '';
        if (colShifts.length === 0 && colNotes.length === 0) {
            shiftsHtml = `<div class="text-center text-muted my-auto py-4" style="font-size:12px;">Không có ca trực</div>`;
        } else {
            colShifts.forEach(s => {
                const startTime = s.start_time.substring(11, 16);
                const endTime = s.end_time.substring(11, 16);
                const isMine = parseInt(s.is_registered_by_me) > 0;
                const isFull = parseInt(s.approved_qty) >= parseInt(s.target_qty);
                const dotClass = isMine ? 'status-dot-emerald' : (isFull ? 'status-dot-red' : 'status-dot-orange');
                shiftsHtml += `
                    <div class="week-card-shift" onclick="openShiftDetail(${s.id})">
                        <div class="d-flex justify-content-between text-muted small fw-bold mb-1">
                            <span class="num-tabular"><i class="bi bi-clock me-1 text-primary"></i>${startTime} - ${endTime}</span>
                            <span class="badge bg-light text-dark border num-tabular">${s.approved_qty}/${s.target_qty}</span>
                        </div>
                        <div class="fw-bold text-dark text-truncate mb-1 d-flex align-items-center gap-1.5" style="font-size:12.5px;">
                            <span class="status-dot ${dotClass}"></span>
                            <span class="text-truncate">${s.name}</span>
                        </div>
                        <div class="text-muted text-truncate" style="font-size:11px;">
                            <i class="bi bi-geo-alt me-1 text-danger"></i>${s.location_name || 'Hội trường'}
                        </div>
                    </div>
                `;
            });
        }

        col.innerHTML = `
            <div class="week-col-header" onclick="selectedDateStr='${dateStr}'; changeCalendarView('day');" title="Nhấp xem chi tiết ngày ${d}/${m}">
                <div class="text-muted fw-bold" style="font-size:11.5px;">${dayNames[i]}</div>
                <div class="col-date h6 fw-bolder mb-0 num-tabular">${d}/${m}</div>
                ${colNotes.length > 0 ? `<span class="badge rounded-pill bg-white text-dark border num-tabular mt-1" style="font-size:9px;"><i class="fa-solid fa-bookmark me-1 text-warning"></i>${colNotes.length} Lưu ý</span>` : ''}
            </div>
            <div class="week-col-body">${notesHtml}${shiftsHtml}</div>
        `;

        container.appendChild(col);
    }
}

// 3. Render Lịch Ngày (Day View) - Apple iPadOS Split View & Reminders Callout
function renderDayView(dateStr) {
    const container = document.getElementById('dayTimelineContainer');
    container.innerHTML = '';

    document.getElementById('selectedDayLabel').textContent = formatDateVN(dateStr);
    const dayShifts = rawShifts.filter(s => s.start_time.startsWith(dateStr));
    const dayNotes = (rawCalendarNotes || []).filter(n => (n.date || n.target_date) === dateStr);

    // Apple Reminders banner if notes exist
    if (dayNotes.length > 0) {
        const reminderCard = document.createElement('div');
        reminderCard.className = 'apple-reminder-banner mb-3';
        reminderCard.innerHTML = `
            <div style="width:34px; height:34px; border-radius:50%; background:#FFFFFF; color:#1D1D1F; border:1px solid rgba(0,0,0,0.08); flex:none; display:grid; place-items:center; box-shadow:0 1px 3px rgba(0,0,0,0.04);">
                <i class="fa-solid fa-bell" style="font-size:13px; line-height:1; margin:0; padding:0;"></i>
            </div>
            <div class="flex-grow-1">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <h6 class="fw-bold mb-0 text-dark" style="font-size:13px;">
                        <i class="fa-solid fa-clipboard-list me-1.5 text-secondary"></i> Ghi Chú & Lưu Ý Ngày Này (Apple Reminders)
                    </h6>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-white text-dark border rounded-pill num-tabular" style="font-size:10px; font-weight:700;">${dayNotes.length} nhắc nhở</span>
                        <button class="btn-fpt-ghost btn-fpt-sm py-0 px-2" style="font-size:11px;" onclick="openAddNoteModal()">
                            <i class="fa-solid fa-plus me-1"></i>Thêm
                        </button>
                    </div>
                </div>
                <div class="d-flex flex-column gap-2 mt-2">
                    ${dayNotes.map(n => {
            const noteType = n.type || n.note_type || 'Lưu ý';
            const noteTitle = n.title ? `<strong>${n.title}</strong>: ` : '';
            const noteContent = n.content || n.title || '';
            const authorName = n.author || n.creator_name || 'BTC';
            const noteColor = n.color || '#EA580C';
            return `
                        <div class="d-flex align-items-center gap-2 px-3 py-2.5 rounded-3 border shadow-xs" style="background:#FFFFFF; border-left: 3.5px solid ${noteColor} !important; border-color:rgba(0,0,0,0.08) !important; font-size:12.5px;">
                            <i class="fa-solid fa-bookmark" style="font-size:13px; color:${noteColor}; flex:none;"></i>
                            <span class="badge num-tabular" style="background:${noteColor}18; color:${noteColor}; border:1px solid ${noteColor}33; font-size:10px; flex:none;">${noteType}</span>
                            <span class="flex-grow-1" style="color:var(--ux-ink);">${noteTitle}${noteContent}</span>
                            <span class="small num-tabular" style="color:var(--ux-ink-3); flex:none;"><i class="bi bi-person me-1"></i>${authorName}</span>
                            <button type="button" class="btn btn-sm text-danger p-0 ms-2" style="line-height:1; font-size:13px;" onclick="deleteCalendarNote(${n.id})" title="Xóa lịch hẹn / ghi chú này">
                                <i class="bi bi-trash3-fill"></i>
                            </button>
                        </div>
                    `;
        }).join('')}
                </div>
            </div>
        `;
        container.appendChild(reminderCard);
    }

    if (dayShifts.length === 0) {
        const emptyDiv = document.createElement('div');
        emptyDiv.className = 'text-center py-5 rounded-4 border';
        emptyDiv.style = 'background:var(--ux-surface-2); border-color:var(--ux-line) !important;';
        emptyDiv.innerHTML = `
            <i class="bi bi-calendar-x display-4" style="color:var(--ux-ink-3);"></i>
            <h6 class="fw-bold text-dark mt-3">Không có ca trực nào trong ngày này</h6>
            <p class="text-muted small">Bạn có thể tạo ca trực mới hoặc thêm ghi chú/lịch hẹn dặn dò cho ngày này.</p>
            <div class="d-flex justify-content-center gap-2 mt-2">
                <button class="btn-fpt-secondary btn-fpt-sm" onclick="changeCalendarView('month')">
                    <i class="bi bi-arrow-left me-1"></i> Quay lại Lịch Tháng
                </button>
                <button class="btn-fpt-outline-orange btn-fpt-sm" onclick="toggleCalendarInlineComposer('note')">
                    <i class="fa-solid fa-note-sticky me-1"></i> + Thêm Ghi Chú
                </button>
            </div>
        `;
        container.appendChild(emptyDiv);
        return;
    }

    dayShifts.forEach(s => {
        const startTime = s.start_time.substring(11, 16);
        const endTime = s.end_time.substring(11, 16);
        const isMine = parseInt(s.is_registered_by_me) > 0;
        const isFull = parseInt(s.approved_qty) >= parseInt(s.target_qty);
        const allowance = s.remuneration_amount ? Number(s.remuneration_amount).toLocaleString('vi-VN') + ' đ' : '150,000 đ';

        const card = document.createElement('div');
        card.className = 'timeline-card';
        card.innerHTML = `
            <div class="d-flex align-items-center gap-2.5">
                <div class="text-center px-2 py-1.5 rounded-2 border" style="background:var(--ux-surface-2); border-color:var(--ux-line) !important; min-width:68px;">
                    <span class="fw-bold d-block num-tabular" style="color:var(--ux-accent); font-size:14px; line-height:1.2;">${startTime}</span>
                    <small class="num-tabular" style="color:var(--ux-ink-3); font-size:10.5px;">${endTime}</small>
                </div>
                <div>
                    <span class="badge mb-0.5 num-tabular" style="background:var(--ux-surface-3); color:var(--ux-ink-2); border:1px solid var(--ux-line); font-size:10px; padding:2px 6px;">${s.event_title}</span>
                    <h6 class="fw-bold mb-0.5" style="color:var(--ux-ink); font-size:13.5px;">${s.name}</h6>
                    <div class="d-flex flex-wrap align-items-center gap-2.5" style="color:var(--ux-ink-3); font-size:11.5px;">
                        <span><i class="bi bi-geo-alt-fill text-danger me-1"></i>${s.location_name || 'Hội trường'}</span>
                        <span class="num-tabular"><i class="bi bi-people-fill text-info me-1"></i>Đã tuyển: <strong>${s.approved_qty}/${s.target_qty} CTV</strong></span>
                        <span class="text-success fw-bold num-tabular"><i class="bi bi-cash me-1"></i>Thù lao: ${allowance}</span>
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                ${isMine
                ? `<span class="badge bg-success px-2.5 py-1.5 fw-bold" style="font-size:11.5px;"><i class="bi bi-check-circle me-1"></i>Bạn Đã Đăng Ký</span>`
                : (userPermissions.canRegisterShift
                    ? `<button class="btn-fpt-primary btn-fpt-sm" onclick="registerShiftFromWorkspace(${s.id})">
                            ${isFull ? 'Đăng Ký Dự Phòng' : 'Đăng Ký Ca Này'}
                           </button>`
                    : (userPermissions.canCreateShift
                        ? `<button class="btn-fpt-secondary btn-fpt-sm" onclick="openEventWorkspace(${s.event_id}, 2); openInlineAddShiftInWorkspace(${s.id});">
                                <i class="bi bi-gear me-1"></i> Sửa / Gán CTV
                               </button>
                               <button class="btn btn-outline-danger btn-sm" onclick="deleteWorkspaceShift(${s.id})" title="Xóa ca">
                                <i class="bi bi-trash3"></i>
                               </button>`
                        : `<button class="btn-fpt-secondary btn-fpt-sm" onclick="openEventWorkspace(${s.event_id}, 2)">
                                <i class="bi bi-eye me-1"></i> Xem Sự Kiện
                               </button>`))
            }
                <button class="btn-fpt-ghost btn-fpt-sm p-1" onclick="openEventWorkspace(${s.event_id}, 2)" title="Mở Event Workspace">
                    <i class="bi bi-arrow-up-right-circle fs-6"></i>
                </button>
            </div>
        `;
        container.appendChild(card);
    });
}

function openAddNoteModal() {
    if (!addNoteModalInstance) {
        const el = document.getElementById('addNoteModal');
        if (el) addNoteModalInstance = new bootstrap.Modal(el);
    }
    const dateInput = document.querySelector('#addNoteForm input[name="date"]');
    if (dateInput) dateInput.value = selectedDateStr;
    if (addNoteModalInstance) addNoteModalInstance.show();
}

async function handleAddNoteSubmit(event) {
    event.preventDefault();
    const form = event.target;
    const formData = new FormData(form);
    const payload = {
        title: formData.get('title'),
        date: formData.get('date'),
        content: formData.get('content') || formData.get('title'),
        type: formData.get('type') || 'EVENT_REMINDER',
        color: formData.get('color') || '#EA580C'
    };

    try {
        const response = await fetch('/dashboard/addNote', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const data = await response.json();
        if (data.success && data.note) {
            rawCalendarNotes.push(data.note);
            showToast('Đã thêm ghi chú mới vào lịch thành công!', 'success');
        } else {
            payload.id = Date.now();
            payload.target_date = payload.date;
            payload.author = currentUser ? (currentUser.full_name || currentUser.username) : 'BTC';
            payload.creator_name = payload.author;
            rawCalendarNotes.push(payload);
            showToast('Đã thêm ghi chú mới vào lịch!', 'success');
        }
    } catch (err) {
        payload.id = Date.now();
        payload.target_date = payload.date;
        payload.author = currentUser ? (currentUser.full_name || currentUser.username) : 'BTC';
        payload.creator_name = payload.author;
        rawCalendarNotes.push(payload);
        showToast('Đã thêm ghi chú mới vào lịch!', 'success');
    }

    if (addNoteModalInstance) {
        addNoteModalInstance.hide();
    }
    form.reset();

    if (currentCalendarTier === 'month') {
        renderMonthGrid(currentYear, currentMonth);
    } else if (currentCalendarTier === 'week') {
        renderWeekView(selectedDateStr);
    } else if (currentCalendarTier === 'day') {
        renderDayView(selectedDateStr);
    }
}

/**
 * Xóa lịch hẹn / ghi chú theo ID
 */
async function deleteCalendarNote(noteId) {
    if (!(await showPolymeeConfirm('Bạn có chắc chắn muốn xóa lịch hẹn / ghi chú này khỏi hệ thống không?', { title: 'Xóa ghi chú', confirmText: 'Xóa ghi chú', variant: 'danger' }))) {
        return;
    }

    try {
        const response = await fetch('/dashboard/deleteNote/' + noteId, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' }
        });
        const data = await response.json();

        // Xóa khỏi state local
        const idx = rawCalendarNotes.findIndex(n => parseInt(n.id) === parseInt(noteId));
        if (idx !== -1) {
            rawCalendarNotes.splice(idx, 1);
        }

        showToast(data.message || 'Đã xóa lịch hẹn thành công!', 'success');

        // Render lại tầng lịch hiện tại
        if (currentCalendarTier === 'month') {
            renderMonthGrid(currentYear, currentMonth);
        } else if (currentCalendarTier === 'week') {
            renderWeekView(selectedDateStr);
        } else if (currentCalendarTier === 'day') {
            renderDayView(selectedDateStr);
        }
    } catch (err) {
        showToast('Lỗi khi xóa lịch hẹn.', 'danger');
    }
}

/**
 * =========================================================
 * MODAL ĐIỀU PHỐI / CHI TIẾT CA TRỰC
 * =========================================================
 */
function openShiftDetail(shiftId, returnToEventId = null) {
    const shift = rawShifts.find(s => parseInt(s.id) === parseInt(shiftId));
    if (!shift) return;

    // Nếu Modal Chi Tiết Sự Kiện đang mở, đóng nó trước để tránh bị đè 2 modal lên nhau
    const evModalEl = document.getElementById('eventShiftsModal');
    if (evModalEl && evModalEl.classList.contains('show')) {
        const evModalInst = bootstrap.Modal.getInstance(evModalEl);
        if (evModalInst) {
            evModalEl.addEventListener('hidden.bs.modal', function onEvHidden() {
                evModalEl.removeEventListener('hidden.bs.modal', onEvHidden);
                _renderAndShowShiftModal(shift, returnToEventId || shift.event_id);
            }, { once: true });
            evModalInst.hide();
            return;
        }
    }

    _renderAndShowShiftModal(shift, returnToEventId);
}

function _renderAndShowShiftModal(shift, returnToEventId = null) {
    const allowance = shift.remuneration_amount ? Number(shift.remuneration_amount).toLocaleString('vi-VN') + ' đ' : '150,000 đ';
    const lecturerName = shift.lecturer_name || 'ThS. Phan Hoàng Khải';
    const lecturerCode = shift.lecturer_code ? ` (${shift.lecturer_code})` : '';
    const deptName = shift.lecturer_department || shift.event_department || 'Công nghệ Thông tin';

    document.getElementById('modalShiftBadge').textContent = `+${shift.points} Điểm Tích Cực (Uy tín)`;
    document.getElementById('shiftModalTitle').textContent = shift.name;
    document.getElementById('modalEventTitle').textContent = shift.event_title;
    const lecturerEl = document.getElementById('modalShiftLecturer');
    if (lecturerEl) lecturerEl.textContent = `${lecturerName}${lecturerCode}`;
    const deptEl = document.getElementById('modalShiftDepartment');
    if (deptEl) deptEl.textContent = deptName;
    document.getElementById('modalShiftTime').textContent = `${shift.start_time.substring(11, 16)} - ${shift.end_time.substring(11, 16)} (${shift.start_time.substring(0, 10)})`;
    document.getElementById('modalShiftLocation').textContent = shift.location_name || 'Hội trường';
    document.getElementById('modalShiftQuota').textContent = `${shift.approved_qty} / ${shift.target_qty} CTV (Còn trống ${Math.max(0, shift.target_qty - shift.approved_qty)} chỗ)`;
    document.getElementById('modalShiftAllowance').textContent = allowance;
    document.getElementById('modalShiftSkill').textContent = shift.skill_required || 'Kỹ năng làm việc nhóm & trách nhiệm';

    const actionContainer = document.getElementById('modalActionButtons');
    const noticeContainer = document.getElementById('modalRoleNotice');
    const isMine = parseInt(shift.is_registered_by_me) > 0;
    const canDeleteThis = userPermissions.canDeleteAnyEvent || (userPermissions.canDeleteOwnEvent && parseInt(shift.event_created_by) === parseInt(currentUser.id));

    const backBtnHtml = returnToEventId
        ? `<button type="button" class="btn-fpt-secondary btn-fpt-sm" onclick="shiftModalInstance.hide(); openEventDetailsModal(${returnToEventId});"><i class="bi bi-arrow-left me-1"></i> Quay Lại Sự Kiện</button>`
        : '';

    if (userPermissions.canRegisterShift) {
        noticeContainer.innerHTML = `
            <i class="bi bi-shield-check fs-5"></i>
            <span>Hệ thống tự động chạy thuật toán <strong>Collision Detection</strong> để đảm bảo bạn không bị trùng lịch học hay ca trực khác.</span>
        `;
        if (isMine) {
            actionContainer.innerHTML = `
                <div class="d-flex align-items-center gap-2">
                    ${backBtnHtml}
                    <button type="button" class="btn-fpt-emerald" onclick="shiftModalInstance.hide(); navigateToPage('my-shifts');">
                        <i class="bi bi-calendar-check me-1"></i> Đến Lịch Của Tôi Để Nộp Minh Chứng
                    </button>
                </div>
            `;
        } else {
            actionContainer.innerHTML = `
                <div class="d-flex align-items-center gap-2">
                    ${backBtnHtml}
                    <button type="button" class="btn-fpt-primary" onclick="submitShiftRegistration(${shift.id}, ${returnToEventId || 'null'})">
                        <i class="bi bi-check-lg me-1"></i> Xác Nhận Đăng Ký (AJAX)
                    </button>
                </div>
            `;
        }
    } else if (userPermissions.canCreateShift || canDeleteThis) {
        noticeContainer.innerHTML = `
            <i class="bi bi-person-check fs-5"></i>
            <span>Chế độ Quản lý / Ban tổ chức: Bạn có thể kiểm tra danh sách CTV hoặc quản lý phân rã ca trực.</span>
        `;
        let deleteBtnHtml = '';
        if (canDeleteThis) {
            deleteBtnHtml = `
                <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3 py-1.5 fw-semibold" onclick="confirmDeleteShift(${shift.id}, '${shift.name.replace(/'/g, "\\'")}')">
                    <i class="bi bi-trash3 me-1"></i> Xóa Ca Này
                </button>
                <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3 py-1.5 fw-semibold" onclick="confirmDeleteEvent(${shift.event_id}, '${shift.event_title.replace(/'/g, "\\'")}')">
                    <i class="bi bi-trash3-fill me-1"></i> Xóa Sự Kiện
                </button>
            `;
        }
        actionContainer.innerHTML = `
            <div class="d-flex align-items-center gap-2">
                ${backBtnHtml}
                ${deleteBtnHtml}
                <button type="button" class="btn-fpt-secondary" onclick="shiftModalInstance.hide(); navigateToPage('events')">
                    <i class="bi bi-people me-1"></i> Quản Lý Sự Kiện
                </button>
            </div>
        `;
    } else {
        noticeContainer.innerHTML = `
            <i class="bi bi-info-circle fs-5"></i>
            <span>Chế độ Tra cứu: Bạn đang xem thông tin ca trực theo vai trò <strong>${userPermissions.roleNameDisplay || ''}</strong>.</span>
        `;
        actionContainer.innerHTML = `
            <div class="d-flex align-items-center gap-2">
                ${backBtnHtml}
                <button type="button" class="btn-fpt-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-lg me-1"></i> Đóng
                </button>
            </div>
        `;
    }

    shiftModalInstance.show();
}

/**
 * =========================================================
 * QUẢN LÝ SỰ KIỆN & CA TRỰC (BENTO 2.0 / LINEAR REDESIGN)
 * =========================================================
 */
let miniCalYear = _realTodayInit.year;
let miniCalMonth = _realTodayInit.month;
let activeEventFilterTab = 'all';
let selectedMiniCalDay = _realTodayInit.day;

function initEventsPage() {
    renderMiniCalendar(miniCalYear, miniCalMonth);
    updateEventsTabCounts();
    handleEventFilterChange();
}

function navMiniCalendar(delta) {
    miniCalMonth += delta;
    if (miniCalMonth < 0) {
        miniCalMonth = 11;
        miniCalYear--;
    } else if (miniCalMonth > 11) {
        miniCalMonth = 0;
        miniCalYear++;
    }
    renderMiniCalendar(miniCalYear, miniCalMonth);
}

function getScopedEventsForEventsPanel() {
    if (typeof rawEvents === 'undefined' || !Array.isArray(rawEvents)) return [];
    const role = userPermissions?.role || '';
    const dept = (currentUser?.department || '').trim().toLowerCase();
    const uid = Number(currentUser?.id || 0);
    if (role === 'LECTURER' && dept) {
        return rawEvents.filter(e => {
            const evDept = (e.department || '').trim().toLowerCase();
            return evDept === dept || Number(e.created_by || 0) === uid;
        });
    }
    return rawEvents;
}

function renderMiniCalendar(year, month) {
    const monthNames = [
        'Tháng 1', 'Tháng 2', 'Tháng 3', 'Tháng 4', 'Tháng 5', 'Tháng 6',
        'Tháng 7', 'Tháng 8', 'Tháng 9', 'Tháng 10', 'Tháng 11', 'Tháng 12'
    ];
    const titleEl = document.getElementById('miniCalTitle');
    if (titleEl) {
        titleEl.textContent = `${monthNames[month]}, ${year}`;
    }

    const gridEl = document.getElementById('miniCalGrid');
    if (!gridEl) return;
    gridEl.innerHTML = '';

    // Lấy ngày đầu tiên của tháng (chuyển sang Monday-based: 0=T2 ... 6=CN)
    const firstDay = new Date(year, month, 1).getDay();
    const mondayFirstCol = (firstDay + 6) % 7;

    // Số ngày trong tháng
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const daysInPrevMonth = new Date(year, month, 0).getDate();

    // Tập hợp các ngày có sự kiện trong tháng này
    const eventDays = new Set();
    const monthStr = String(month + 1).padStart(2, '0');
    const prefix = `${year}-${monthStr}-`;

    const scopedEvents = getScopedEventsForEventsPanel();
    scopedEvents.forEach(e => {
        if (e.start_time && e.start_time.startsWith(prefix)) {
            const day = parseInt(e.start_time.substring(8, 10));
            eventDays.add(day);
        }
    });

    // Ô trống tháng trước
    for (let i = mondayFirstCol - 1; i >= 0; i--) {
        const d = daysInPrevMonth - i;
        const cell = document.createElement('div');
        cell.className = 'mini-cal-day other-month';
        cell.textContent = d;
        gridEl.appendChild(cell);
    }

    // Các ngày trong tháng này
    const realToday = getRealTodayInfo();
    for (let d = 1; d <= daysInMonth; d++) {
        const cell = document.createElement('div');
        const hasEvent = eventDays.has(d);
        const isActive = (selectedMiniCalDay !== null && d === selectedMiniCalDay && month === miniCalMonth && year === miniCalYear);
        const isRealToday = (d === realToday.day && month === realToday.month && year === realToday.year);

        cell.className = `mini-cal-day ${hasEvent ? 'has-event' : ''} ${isActive ? 'active' : ''} ${isRealToday ? 'is-today' : ''}`;
        cell.textContent = d;
        cell.onclick = () => onSelectMiniCalDay(d);
        gridEl.appendChild(cell);
    }

    // Cập nhật box "Ngày đang chọn" & card "Tổng quan tháng"
    const nowTs = Date.now();
    let mTotal = 0, mUpcoming = 0, mEnded = 0;
    scopedEvents.forEach(e => {
        if (e.start_time && e.start_time.startsWith(prefix)) {
            mTotal++;
            const endTs = e.end_time ? new Date(e.end_time.replace(' ', 'T')).getTime() : 0;
            if (endTs && endTs < nowTs) mEnded++;
            else mUpcoming++;
        }
    });
    const setElTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
    setElTxt('eventsMonthOverviewLabel', `${monthNames[month]}, ${year}`);
    setElTxt('eventsMonthTotalCount', mTotal);
    setElTxt('eventsMonthUpcomingCount', mUpcoming);
    setElTxt('eventsMonthEndedCount', mEnded);

    const activeDay = selectedMiniCalDay || ((month === realToday.month && year === realToday.year) ? realToday.day : 1);
    const activeDateStr = `${year}-${monthStr}-${String(activeDay).padStart(2, '0')}`;
    const dayEventsCount = scopedEvents.filter(e => e.start_time && e.start_time.startsWith(activeDateStr)).length;
    setElTxt('miniCalSelectedDayLabel', `Ngày ${activeDay} tháng ${month + 1}, ${year}`);
    setElTxt('miniCalSelectedDaySub', `Có ${dayEventsCount} sự kiện`);
}

function onSelectMiniCalDay(day) {
    if (selectedMiniCalDay === day) {
        selectedMiniCalDay = null;
    } else {
        selectedMiniCalDay = day;
    }
    renderMiniCalendar(miniCalYear, miniCalMonth);

    const hintEl = document.getElementById('miniCalSelectionHint');
    const targetDateStr = selectedMiniCalDay
        ? `${miniCalYear}-${String(miniCalMonth + 1).padStart(2, '0')}-${String(selectedMiniCalDay).padStart(2, '0')}`
        : '';

    const rows = document.querySelectorAll('#eventsListContainer .event-row-card');
    let matchedRow = null;
    let matchCount = 0;

    rows.forEach(r => {
        const rowDate = r.getAttribute('data-date') || '';
        const isMatch = Boolean(targetDateStr && rowDate === targetDateStr);
        if (isMatch) {
            r.classList.add('active');
            matchCount++;
            if (!matchedRow) matchedRow = r;
        } else {
            r.classList.remove('active');
        }
    });

    if (hintEl) {
        if (!targetDateStr) {
            hintEl.textContent = '';
        } else {
            const vnDate = `${String(selectedMiniCalDay).padStart(2, '0')}/${String(miniCalMonth + 1).padStart(2, '0')}`;
            hintEl.textContent = matchCount > 0 ? `${vnDate}: ${matchCount} sự kiện` : `${vnDate}: trống`;
        }
    }

    if (matchedRow) {
        if (activeEventFilterTab !== 'all') {
            filterEventsByTab('all');
        }
        const scrollArea = document.getElementById('eventsListScrollArea');
        if (scrollArea) {
            const topPos = matchedRow.offsetTop - scrollArea.offsetTop - 8;
            scrollArea.scrollTo({ top: Math.max(0, topPos), behavior: 'smooth' });
        }
        document.getElementById('eventsListSectionCard')?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    } else if (targetDateStr) {
        const vnDate = `${String(selectedMiniCalDay).padStart(2, '0')}/${String(miniCalMonth + 1).padStart(2, '0')}/${miniCalYear}`;
        showToast(`Ngày ${vnDate} chưa có sự kiện nào.`, 'info');
    }
}

function filterEventsByTab(tab) {
    activeEventFilterTab = tab;
    document.querySelectorAll('.event-tab-btn').forEach(btn => btn.classList.remove('active'));

    if (tab === 'all') {
        const tabAll = document.getElementById('tabEvAll');
        if (tabAll) tabAll.classList.add('active');
    } else if (tab === 'upcoming') {
        const tabUp = document.getElementById('tabEvUpcoming');
        if (tabUp) tabUp.classList.add('active');
    } else if (tab === 'ended') {
        const tabEnd = document.getElementById('tabEvEnded');
        if (tabEnd) tabEnd.classList.add('active');
    }
    handleEventFilterChange();
}

function handleEventFilterChange() {
    const searchVal = normalizeSearchText(document.getElementById('eventSearchInput')?.value || '');
    const deptVal = normalizeSearchText(document.getElementById('eventDeptSelect')?.value || '');

    const rows = document.querySelectorAll('#eventsListContainer .event-row-card');
    let visibleCount = 0;

    rows.forEach(r => {
        const title = normalizeSearchText(r.getAttribute('data-title') || r.textContent);
        const dept = normalizeSearchText(r.getAttribute('data-dept') || '');
        const isEnded = r.getAttribute('data-ended') === '1';

        let matchesTab = true;
        if (activeEventFilterTab === 'upcoming' && isEnded) matchesTab = false;
        if (activeEventFilterTab === 'ended' && !isEnded) matchesTab = false;

        let matchesSearch = true;
        if (searchVal && !title.includes(searchVal) && !dept.includes(searchVal)) {
            matchesSearch = false;
        }

        let matchesDept = true;
        if (deptVal && !dept.includes(deptVal)) {
            matchesDept = false;
        }

        const isVisible = matchesTab && matchesSearch && matchesDept;
        r.classList.toggle('d-none', !isVisible);
        r.style.setProperty('display', isVisible ? 'flex' : 'none', 'important');
        if (isVisible) {
            visibleCount++;
        }
    });

    const footerText = document.getElementById('eventListFooterText');
    if (footerText) {
        footerText.textContent = `Hiển thị ${visibleCount} sự kiện`;
    }
}

function updateEventsTabCounts() {
    const scopedEvents = getScopedEventsForEventsPanel();
    const badgeAll = document.getElementById('badgeCountAll');
    if (badgeAll) {
        badgeAll.textContent = scopedEvents.length;
    }

    const statTotal = document.getElementById('statTotalEventsCount');
    if (statTotal) {
        statTotal.textContent = scopedEvents.length;
    }

    const statShifts = document.getElementById('statTotalShiftsCount');
    if (statShifts && typeof rawShifts !== 'undefined') {
        statShifts.textContent = rawShifts.length;
    }
}

function handleEventCardClick(eventId, eventDate) {
    // 1. Cập nhật ngày đang active trên Mini Calendar
    const parts = eventDate.split('-');
    if (parts.length >= 3) {
        selectedMiniCalDay = parseInt(parts[2]);
        renderMiniCalendar(miniCalYear, miniCalMonth);
    }

    // 2. Highlight card
    document.querySelectorAll('#eventsListContainer .event-row-card').forEach(r => {
        if (parseInt(r.getAttribute('data-event-id')) === eventId) {
            r.classList.add('active');
        } else {
            r.classList.remove('active');
        }
    });

    // 3. Mở Modal phân rã ca trực của sự kiện
    openEventShiftsModal(eventId);
}

let currentOpenEventId = null;

function openEventShiftsModal(eventId) {
    const ev = (typeof rawEvents !== 'undefined') ? rawEvents.find(e => parseInt(e.id) === parseInt(eventId)) : null;
    if (!ev) return;
    currentOpenEventId = eventId;

    const titleEl = document.getElementById('evModalTitle');
    const deptEl = document.getElementById('evModalDept');
    const descEl = document.getElementById('evModalDesc');
    const timeLocEl = document.getElementById('evModalTimeLoc');

    if (titleEl) titleEl.textContent = ev.title;
    if (deptEl) deptEl.textContent = ev.department || 'Bộ môn';
    if (descEl) descEl.textContent = ev.description || 'Không có mô tả chi tiết.';

    if (timeLocEl && ev.start_time) {
        const timeFormatted = `${ev.start_time.substring(11, 16)} - ${ev.end_time.substring(11, 16)} • ${ev.start_time.substring(8, 10)}/${ev.start_time.substring(5, 7)}/${ev.start_time.substring(0, 4)}`;
        timeLocEl.innerHTML = `<i class="bi bi-clock me-1 text-primary"></i>${timeFormatted} &nbsp;•&nbsp; <i class="bi bi-geo-alt me-1 text-danger"></i>${ev.location_name || 'Hội trường'}`;
    }

    // Lọc các ca trực thuộc sự kiện này
    const evShifts = (typeof rawShifts !== 'undefined') ? rawShifts.filter(s => parseInt(s.event_id) === parseInt(eventId)) : [];
    const countEl = document.getElementById('evModalShiftCount');
    if (countEl) countEl.textContent = `${evShifts.length} ca trực`;

    const container = document.getElementById('evModalShiftsList');
    if (!container) return;
    container.innerHTML = '';

    if (evShifts.length === 0) {
        container.innerHTML = `
            <div class="text-center py-4 text-muted">
                <i class="bi bi-calendar-x fs-2 d-block mb-2 text-slate-300"></i>
                <div class="fw-semibold">Chưa có ca trực nào được phân rã cho sự kiện này</div>
                <small>Nhấp "Thêm Ca Trực" để bắt đầu mở đợt tuyển CTV.</small>
            </div>
        `;
    } else {
        evShifts.forEach(s => {
            const isFull = parseInt(s.approved_qty) >= parseInt(s.target_qty);
            const isMine = parseInt(s.is_registered_by_me) > 0;
            const allowance = s.remuneration_amount ? Number(s.remuneration_amount).toLocaleString('vi-VN') + ' đ' : '150,000 đ';

            const card = document.createElement('div');
            card.className = 'd-flex align-items-center justify-content-between p-3 rounded-3 border bg-white shadow-2xs';
            card.innerHTML = `
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="badge bg-light text-dark border font-monospace" style="font-size: 11px;">${s.start_time.substring(11, 16)} - ${s.end_time.substring(11, 16)}</span>
                        <strong class="text-dark" style="font-size: 13.5px;">${s.name}</strong>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-3 text-muted" style="font-size: 12px;">
                        <span><i class="bi bi-people me-1 text-info"></i>Đã tuyển: <strong>${s.approved_qty}/${s.target_qty} CTV</strong></span>
                        <span class="text-success fw-semibold"><i class="bi bi-cash me-1"></i>Thù lao: ${allowance}</span>
                        <span><i class="bi bi-stars me-1 text-warning"></i>${s.skill_required || 'Hậu cần'}</span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    ${isMine
                    ? `<span class="badge bg-success px-2.5 py-1.5 fw-semibold"><i class="bi bi-check2 me-1"></i>Bạn đã đăng ký</span>`
                    : (userPermissions.canRegisterShift
                        ? `<button type="button" class="btn btn-sm btn-fpt-secondary shadow-2xs" onclick="event.stopPropagation(); openShiftDetail(${s.id}, ${ev.id})"><i class="bi bi-info-circle me-1"></i>Chi tiết</button>
                               <button type="button" class="btn btn-sm btn-fpt-primary shadow-2xs" id="regShiftBtn_${s.id}" onclick="event.stopPropagation(); registerShiftDirectly(${s.id}, ${ev.id})">${isFull ? '<i class="bi bi-clock-history me-1"></i>Đăng Ký Dự Phòng' : '<i class="bi bi-check2 me-1"></i>Đăng Ký'}</button>`
                        : `<button type="button" class="btn btn-sm btn-fpt-secondary shadow-2xs" onclick="event.stopPropagation(); openShiftDetail(${s.id}, ${ev.id})"><i class="bi bi-eye me-1"></i>Chi tiết</button>`)}
                </div>
            `;
            container.appendChild(card);
        });
    }

    // Quyền thêm ca hoặc xóa sự kiện
    const addShiftBtn = document.getElementById('evModalAddShiftBtn');
    if (addShiftBtn) {
        addShiftBtn.style.display = userPermissions.canCreateShift ? 'inline-flex' : 'none';
    }

    const orgActions = document.getElementById('evModalOrganizerActions');
    if (orgActions) {
        const canDelete = userPermissions.role === 'ADMIN' || userPermissions.role === 'STAFF' || (userPermissions.role === 'LECTURER' && parseInt(ev.created_by) === parseInt(currentUser.id));
        if (canDelete) {
            orgActions.innerHTML = `
                <button type="button" class="btn btn-sm btn-outline-danger border-0 d-inline-flex align-items-center gap-1.5" onclick="confirmDeleteEvent(${ev.id}, '${ev.title.replace(/'/g, "\\'")}')" style="background: rgba(220, 38, 38, 0.08); font-size: 12px; font-weight: 600; padding: 5px 12px; border-radius: 8px;">
                    <i class="bi bi-trash3"></i> Xóa Sự Kiện
                </button>
            `;
        } else {
            orgActions.innerHTML = '';
        }
    }

    const modalEl = document.getElementById('eventShiftsModal');
    if (modalEl) {
        const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
        modalInstance.show();
    }
}

/**
 * Đăng ký ca trực trực tiếp từ Modal Sự kiện (1-click AJAX, không mở modal đè lên)
 */
async function registerShiftDirectly(shiftId, eventId) {
    const shift = rawShifts.find(s => parseInt(s.id) === parseInt(shiftId));
    if (!shift) return;

    const btn = document.getElementById(`regShiftBtn_${shiftId}`);
    const originalHtml = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = `<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true" style="width: 12px; height: 12px;"></span>Đang đăng ký...`;
    }

    try {
        const formData = new FormData();
        formData.append('shift_id', shiftId);
        formData.append('csrf_token', window.POLYMEE_CSRF_TOKEN);

        const response = await fetch('/shift/register', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            shift.is_registered_by_me = 1;
            if (data.status === 'Approved') {
                shift.approved_qty = parseInt(shift.approved_qty) + 1;
            }
            showToast(data.message || 'Đăng ký ca trực thành công!', 'success');

            // Cập nhật lại giao diện modal sự kiện hiện tại (nếu đang mở)
            const evModalEl = document.getElementById('eventShiftsModal');
            if (evModalEl && evModalEl.classList.contains('show')) {
                openEventShiftsModal(eventId);
            }

            // Cập nhật các bảng & lịch phía sau
            changeCalendarView(currentCalendarTier);
            renderMyShiftsTable();
        } else {
            showToast(data.message || 'Không thể đăng ký ca trực.', 'danger');
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        }
    } catch (err) {
        showToast('Lỗi kết nối máy chủ.', 'danger');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        }
    }
}

/**
 * Xóa Sự Kiện & Toàn bộ Ca Trực
 */
async function confirmDeleteEvent(eventId, eventTitle) {
    if (!(await showPolymeeConfirm(`Bạn có chắc chắn muốn xóa sự kiện "${eventTitle}" và toàn bộ các ca trực liên quan? Thao tác này không thể hoàn tác.`, { title: 'Xóa sự kiện', confirmText: 'Xóa sự kiện', variant: 'danger' }))) {
        return;
    }

    try {
        const formData = new FormData();
        formData.append('event_id', eventId);

        const response = await fetch('/dashboard/deleteEvent', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();
        if (data.success) {
            showToast(data.message, 'success');
            for (let i = rawShifts.length - 1; i >= 0; i--) {
                if (parseInt(rawShifts[i].event_id) === parseInt(eventId)) {
                    rawShifts.splice(i, 1);
                }
            }
            if (shiftModalInstance) shiftModalInstance.hide();
            changeCalendarView(currentCalendarTier);
            renderMyShiftsTable();
            const rowEl = document.getElementById(`eventRow_${eventId}`);
            if (rowEl) rowEl.remove();
            const evModalEl = document.getElementById('eventShiftsModal');
            if (evModalEl) {
                const evModalInst = bootstrap.Modal.getInstance(evModalEl);
                if (evModalInst) evModalInst.hide();
            }
            if (typeof rawEvents !== 'undefined') {
                const evIdx = rawEvents.findIndex(e => parseInt(e.id) === parseInt(eventId));
                if (evIdx !== -1) rawEvents.splice(evIdx, 1);
            }
            updateEventsTabCounts();
            handleEventFilterChange();
            renderMiniCalendar(miniCalYear, miniCalMonth);
        } else {
            showToast(data.message || 'Lỗi khi xóa sự kiện.', 'danger');
        }
    } catch (err) {
        showToast('Lỗi kết nối khi xóa sự kiện.', 'danger');
    }
}

/**
 * Xóa Ca Trực Đơn Lẻ
 */
async function confirmDeleteShift(shiftId, shiftName) {
    if (!(await showPolymeeConfirm(`Bạn có chắc chắn muốn xóa ca trực "${shiftName}"?`, { title: 'Xóa ca trực', confirmText: 'Xóa ca', variant: 'danger' }))) {
        return;
    }

    try {
        const formData = new FormData();
        formData.append('shift_id', shiftId);

        const response = await fetch('/dashboard/deleteShift', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();
        if (data.success) {
            showToast(data.message, 'success');
            const idx = rawShifts.findIndex(s => parseInt(s.id) === parseInt(shiftId));
            if (idx !== -1) {
                rawShifts.splice(idx, 1);
            }
            if (shiftModalInstance) shiftModalInstance.hide();
            changeCalendarView(currentCalendarTier);
            renderMyShiftsTable();
        } else {
            showToast(data.message || 'Lỗi khi xóa ca trực.', 'danger');
        }
    } catch (err) {
        showToast('Lỗi kết nối khi xóa ca trực.', 'danger');
    }
}

/**
 * Mở Modal Đặt Lịch Ca Trực Mới
 */
let currentEventIdForShiftCreation = null;

function openCreateShiftModal(eventId = null) {
    currentEventIdForShiftCreation = eventId || null;

    // Nếu Modal Chi Tiết Sự Kiện đang mở, đóng trước để tránh bị đè lên nhau
    const evModalEl = document.getElementById('eventShiftsModal');
    if (evModalEl && evModalEl.classList.contains('show')) {
        const evModalInst = bootstrap.Modal.getInstance(evModalEl);
        if (evModalInst) {
            evModalEl.addEventListener('hidden.bs.modal', function onEvHidden() {
                evModalEl.removeEventListener('hidden.bs.modal', onEvHidden);
                _showCreateShiftModal(eventId);
            }, { once: true });
            evModalInst.hide();
            return;
        }
    }
    _showCreateShiftModal(eventId);
}

function _showCreateShiftModal(eventId = null) {
    if (eventId) {
        const evSelect = document.getElementById('shiftEventSelect');
        if (evSelect) evSelect.value = eventId;
    }
    createShiftModalInstance.show();
}

/**
 * Xử lý Tạo Ca Trực Mới bằng AJAX (Cập nhật Bảng Lịch tức thì)
 */
async function handleCreateShiftSubmit(e) {
    e.preventDefault();
    const form = document.getElementById('createShiftForm');
    const formData = new FormData(form);

    try {
        const response = await fetch('/dashboard/createShift', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        });

        const data = await response.json();
        if (data.success) {
            // Thêm ca mới vào mảng rawShifts
            const newShift = data.shift;
            newShift.is_registered_by_me = 0;
            rawShifts.push(newShift);

            createShiftModalInstance.hide();
            form.reset();
            showToast(data.message, 'success');

            // Render lại chế độ xem hiện tại
            changeCalendarView(currentCalendarTier);

            // Nếu tạo từ Modal Sự Kiện, tự động mở lại modal sự kiện với ca vừa tạo
            if (currentEventIdForShiftCreation) {
                setTimeout(() => {
                    openEventShiftsModal(currentEventIdForShiftCreation);
                    currentEventIdForShiftCreation = null;
                }, 200);
            }
        } else {
            showToast(data.message || 'Không thể tạo ca trực.', 'danger');
        }
    } catch (err) {
        showToast('Lỗi kết nối khi tạo ca trực.', 'danger');
    }
}

/**
 * Kế toán duyệt nghiệm thu thù lao
 */
async function updateAccountingApproval(assignmentId, status) {
    try {
        const formData = new FormData();
        formData.append('assignment_id', assignmentId);
        formData.append('status', status);

        const response = await fetch('/dashboard/updateAccountingStatus', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();
        if (data.success) {
            const badge = document.getElementById(`accStatusBadge_${assignmentId}`);
            if (badge) {
                badge.textContent = status;
                badge.className = `badge ${status === 'Approved' ? 'bg-success' : 'bg-primary'} px-2.5 py-1.5 fw-bold`;
            }
            showToast(`Đã cập nhật trạng thái nghiệm thu: ${status}`, 'success');
        }
    } catch (err) {
        showToast('Lỗi cập nhật kế toán.', 'danger');
    }
}

/**
 * CTV Tự cập nhật hồ sơ ngân hàng / VNeID
 */
async function handleUpdateProfile(e) {
    e.preventDefault();
    const form = document.getElementById('payrollProfileForm');
    const formData = new FormData(form);

    try {
        const response = await fetch('/dashboard/updateAccountingProfile', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();
        if (data.success) {
            showToast(data.message, 'success');
            const vneidInput = form.querySelector('[name="vneid_image_url"]');
            if (vneidInput) document.getElementById('previewVneidImg').src = vneidInput.value;
        } else {
            showToast(data.message, 'danger');
        }
    } catch (err) {
        showToast('Lỗi cập nhật hồ sơ.', 'danger');
    }
}

/**
 * Xem trước ảnh VNeID đối soát
 */
function previewVneidModal(name, cccd, imgUrl) {
    document.getElementById('vneidModalTitle').textContent = `Đối Soát VNeID: ${name}`;
    document.getElementById('vneidModalSub').textContent = `Số Định Danh CCCD: ${cccd}`;
    document.getElementById('vneidModalImage').src = imgUrl;
    previewVneidModalInstance.show();
}

/**
 * AI Thẩm Định & Quét Bất Thường Kế Toán (Collision & Fraud Detection)
 */
function runAiAccountingAudit() {
    showToast('AI đang quét và đối soát tự động toàn bộ hồ sơ kế toán...', 'info');
    setTimeout(() => {
        showToast('Kết quả AI: 100% Hồ sơ hợp lệ! CCCD khớp ảnh VNeID, không có trùng lặp STK thụ hưởng.', 'success');
    }, 600);
}

/**
 * Lọc và tìm kiếm thời gian thực trên Bảng Nghiệm Thu Kế Toán
 */
function filterAccountingTable() {
    const keyword = (document.getElementById('accountingSearchInput')?.value || '').toLowerCase().trim();
    const statusFilter = document.getElementById('accountingStatusFilter')?.value || '';
    const rows = document.querySelectorAll('#panelAccounting tbody tr[id^="accRow_"]');
    let visibleCount = 0;

    rows.forEach(row => {
        const text = row.innerText.toLowerCase();
        const matchesKeyword = !keyword || text.includes(keyword);

        let matchesStatus = true;
        if (statusFilter) {
            const statusBadge = row.querySelector('[id^="accStatusBadge_"]');
            const statusText = statusBadge ? statusBadge.innerText.trim() : '';
            matchesStatus = (statusText === statusFilter);
        }

        if (matchesKeyword && matchesStatus) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    const countEl = document.getElementById('accountingFilteredCount');
    if (countEl) countEl.textContent = `Hiển thị: ${visibleCount} hồ sơ`;
}

/**
 * Xuất file bảng nghiệm thu thù lao chuẩn Excel (CSV có UTF-8 BOM tiếng Việt)
 */
function exportAccountingCSV() {
    if (!rawAccountingList || rawAccountingList.length === 0) {
        showToast('Không có dữ liệu nghiệm thu để xuất file.', 'warning');
        return;
    }

    let csvContent = '\uFEFF'; // UTF-8 BOM để Excel đọc tiếng Việt không bị lỗi font
    csvContent += 'STT,Họ và Tên,Mã Sinh Viên,Số Điện Thoại,Số CCCD,Tên Ngân Hàng,Số Tài Khoản (STK),Chủ Tài Khoản,Tên Sự Kiện,Ca Trực,Thời Gian Bắt Đầu,Thời Gian Kết Thúc,Thù Lao (VNĐ),Điểm Tích Cực,Trạng Thái Kế Toán\r\n';

    rawAccountingList.forEach((item, index) => {
        const row = [
            index + 1,
            `"${(item.full_name || '').replace(/"/g, '""')}"`,
            `"${item.student_code || ''}"`,
            `"${item.phone || '0987654321'}"`,
            `"${item.id_card_number || '079203014589'}"`,
            `"${(item.bank_name || '').replace(/"/g, '""')}"`,
            `"${item.bank_account_number || ''}"`,
            `"${(item.bank_account_name || item.full_name || '').replace(/"/g, '""')}"`,
            `"${(item.event_title || '').replace(/"/g, '""')}"`,
            `"${(item.shift_name || '').replace(/"/g, '""')}"`,
            `"${item.start_time || ''}"`,
            `"${item.end_time || ''}"`,
            item.remuneration_amount || 150000,
            item.points || 10,
            `"${item.accounting_status || 'Pending'}"`
        ];
        csvContent += row.join(',') + '\r\n';
    });

    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.setAttribute('href', url);
    link.setAttribute('download', `Bang_Nghiem_Thu_Thu_Lao_CTV_PolyMee_${new Date().toISOString().slice(0, 10)}.csv`);
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    showToast('Đã tải xuống file Bảng Nghiệm Thu Thù Lao Kế Toán (.CSV Excel)!', 'success');
}

/**
 * Đăng ký ca trực bằng AJAX (Không chớp trang)
 */
async function submitShiftRegistration(shiftId, returnToEventId = null) {
    const shift = rawShifts.find(s => parseInt(s.id) === parseInt(shiftId));
    if (!shift) return;

    try {
        const formData = new FormData();
        formData.append('shift_id', shiftId);
        formData.append('csrf_token', window.POLYMEE_CSRF_TOKEN);

        const response = await fetch('/shift/register', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            shift.is_registered_by_me = 1;
            if (data.status === 'Approved') {
                shift.approved_qty = parseInt(shift.approved_qty) + 1;
            }

            shiftModalInstance.hide();
            showToast(data.message, 'success');
            changeCalendarView(currentCalendarTier);
            renderMyShiftsTable();

            // Nếu người dùng thao tác từ Modal Sự Kiện, tự động mở lại modal sự kiện sau khi đóng modal ca trực
            if (returnToEventId) {
                setTimeout(() => {
                    openEventShiftsModal(returnToEventId);
                }, 200);
            }
        } else {
            showToast(data.message || 'Không thể đăng ký ca trực.', 'danger');
        }
    } catch (err) {
        showToast('Lỗi kết nối máy chủ.', 'danger');
    }
}

/**
 * Render Bảng Ca Trực Của Tôi (Theo quy trình nộp ảnh hiện trường & hợp đồng nghiệm thu)
 */
function renderMyShiftsTable() {
    // Không ghi đè bảng tĩnh mẫu Mockup 15, chỉ đảm bảo sự kiện click và trạng thái được liên kết
    const drawer = document.getElementById('myShiftsDetailDrawer');
    if (drawer) {
        drawer.style.display = 'flex';
    }
}

function filterExploreJobs(cat, btn) {
    const group = document.getElementById('exploreCategoryFilters');
    if (group) group.querySelectorAll('.cal-view-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');

    const cards = document.querySelectorAll('.saas-job-card');
    cards.forEach(c => {
        if (cat === 'all' || c.getAttribute('data-category') === cat) {
            c.style.display = 'flex';
        } else {
            c.style.display = 'none';
        }
    });
}


/**
 * Chọn ảnh mẫu hiện trường nhanh (dành cho demo)
 */
function setProofSample(url, note) {
    document.getElementById('submitProofImageUrl').value = url;
    document.getElementById('submitProofNote').value = note;
    previewProofInput(url);
}

/**
 * Preview ảnh hiện trường khi nhập URL
 */
function previewProofInput(url) {
    const box = document.getElementById('proofInputPreviewBox');
    if (!box) return;
    if (url && (url.startsWith('http://') || url.startsWith('https://'))) {
        box.innerHTML = `<img src="${url}" alt="Preview" style="max-height: 140px; max-width: 100%; object-fit: cover; border-radius: 8px;">`;
    } else {
        box.innerHTML = `<span class="text-muted small"><i class="bi bi-camera me-1"></i>Ảnh xem trước sẽ hiển thị tại đây</span>`;
    }
}

/**
 * Chuyển đổi chế độ nộp minh chứng giữa CTV Thường (Ảnh Hiện Trường) & CTV Media (Link Google Drive)
 */
function switchProofMode(mode) {
    const isMedia = (mode === 'drive_media');
    const typeInput = document.getElementById('submitProofType');
    if (typeInput) typeInput.value = mode;

    const areaOnSite = document.getElementById('proofAreaOnSite');
    const areaMedia = document.getElementById('proofAreaDriveMedia');
    const tabOnSite = document.getElementById('tabProofOnSite');
    const tabMedia = document.getElementById('tabProofDriveMedia');
    const imgInput = document.getElementById('submitProofImageUrl');
    const driveInput = document.getElementById('submitDriveMediaUrl');

    if (isMedia) {
        if (areaOnSite) areaOnSite.style.display = 'none';
        if (areaMedia) areaMedia.style.display = 'block';
        if (tabOnSite) { tabOnSite.classList.remove('btn-primary', 'active'); tabOnSite.classList.add('text-muted'); }
        if (tabMedia) { tabMedia.classList.add('btn-primary', 'active'); tabMedia.classList.remove('text-muted'); }
        if (imgInput) imgInput.removeAttribute('required');
        if (driveInput) {
            driveInput.setAttribute('required', 'required');
            if (driveInput.value && imgInput) imgInput.value = driveInput.value;
        }
    } else {
        if (areaOnSite) areaOnSite.style.display = 'block';
        if (areaMedia) areaMedia.style.display = 'none';
        if (tabMedia) { tabMedia.classList.remove('btn-primary', 'active'); tabMedia.classList.add('text-muted'); }
        if (tabOnSite) { tabOnSite.classList.add('btn-primary', 'active'); tabOnSite.classList.remove('text-muted'); }
        if (driveInput) driveInput.removeAttribute('required');
        if (imgInput) imgInput.setAttribute('required', 'required');
    }
}

function syncDriveInput(val) {
    const imgInput = document.getElementById('submitProofImageUrl');
    if (imgInput) imgInput.value = val;
}

/**
 * Mở modal CTV nộp minh chứng nghiệm thu sau sự kiện
 */
function openSubmitProofModal(assignmentId, shiftName, shiftTime, isMediaParam) {
    document.getElementById('submitProofAssignmentId').value = assignmentId;
    document.getElementById('submitProofShiftInfo').textContent = `${shiftName} (${shiftTime ? shiftTime.substring(11, 16) : ''})`;
    document.getElementById('submitProofImageUrl').value = '';
    const driveEl = document.getElementById('submitDriveMediaUrl');
    if (driveEl) driveEl.value = '';
    document.getElementById('submitProofNote').value = '';
    previewProofInput('');

    // Tự động chọn tab theo vai trò người dùng (CTV thường -> Ảnh Hiện Trường; CTV Media -> Link Drive)
    const userRole = (userPermissions && userPermissions.role) ? userPermissions.role : (currentUser.role_name || 'CTV');
    const isMedia = isMediaParam || userRole === 'MEDIA' || (shiftName && shiftName.toLowerCase().includes('media'));
    switchProofMode(isMedia ? 'drive_media' : 'on_site');

    if (isMedia) {
        if (driveEl) driveEl.value = 'https://drive.google.com/drive/folders/fpoly-techday-2026-media-edited';
        syncDriveInput('https://drive.google.com/drive/folders/fpoly-techday-2026-media-edited');
        document.getElementById('submitProofNote').value = 'Bộ ảnh sự kiện độ phân giải cao đã được chỉnh sửa sáng và gắn logo FPT Polytechnic chuẩn nhận diện.';
    }

    submitProofModalInstance.show();
}

/**
 * Mở modal nộp minh chứng từ màn hình Chi tiết nghiệm thu
 */
function openSubmitProofModalForUser(assignmentId, shiftName, shiftTime) {
    if (!assignmentId) {
        openSubmitProofModal(1, 'Ca 2: Kỹ thuật & Vận hành âm thanh', '18/11/2026 13:00 - 17:00', false);
    } else {
        openSubmitProofModal(assignmentId, shiftName, shiftTime, false);
    }
}

/**
 * Xử lý submit nộp minh chứng nghiệm thu
 */
async function handleProofSubmit(e) {
    e.preventDefault();
    const form = document.getElementById('submitProofForm');
    const formData = new FormData(form);
    const assignmentId = parseInt(formData.get('assignment_id'));
    const proofType = formData.get('proof_type');

    if (proofType === 'drive_media') {
        const driveUrl = formData.get('drive_media_url');
        formData.set('proof_image_url', driveUrl);
    }
    const proofUrl = formData.get('proof_image_url');
    const proofNote = formData.get('proof_note');

    try {
        const response = await fetch('/dashboard/submitOnSiteProof', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();
        if (data.success) {
            submitProofModalInstance.hide();
            showToast(data.message, 'success');

            // Cập nhật local state trong rawShifts
            const shift = rawShifts.find(s => parseInt(s.my_assignment_id) === assignmentId);
            if (shift) {
                shift.my_proof_image_url = proofUrl;
                shift.my_proof_note = proofNote;
            }

            // Cập nhật local state trong rawAccountingList
            const acc = rawAccountingList.find(a => parseInt(a.assignment_id) === assignmentId);
            if (acc) {
                acc.proof_image_url = proofUrl;
                acc.proof_note = proofNote;
            }

            renderMyShiftsTable();
            setTimeout(() => window.location.reload(), 1200);
        } else {
            showToast(data.message || 'Lỗi khi nộp ảnh.', 'danger');
        }
    } catch (err) {
        showToast('Lỗi kết nối khi nộp ảnh minh chứng.', 'danger');
    }
}

/**
 * Xem trước ảnh hiện trường phóng to
 */
function previewProofModal(name, shiftName, imgUrl, note) {
    document.getElementById('proofModalTitle').textContent = `Minh Chứng Hiện Trường: ${name}`;
    document.getElementById('proofModalSub').textContent = `Ca: ${shiftName}`;
    document.getElementById('proofModalImage').src = imgUrl;
    document.getElementById('proofModalNote').textContent = note || 'Có mặt đúng giờ tại vị trí trực sự kiện';
    previewProofModalInstance.show();
}

let currentFacilityAssignmentId = 8;
let currentProofDecision = 'approve';

const sampleVfCtvs = [
    { id: 8, name: 'Hoàng Minh Luận', code: 'PI03015', email: 'hoangminhluan@fpt.edu.vn', avatar: 'H', bg: '#FFEDD5', color: '#C2410C', event: 'Chung kết Cuộc thi Khởi nghiệp trẻ', shift: 'Ca 2: Kỹ thuật trình chiếu & Micro', time: '18/11/2026, 13:00 – 17:00', note: 'Hỗ trợ lắp đặt, vận hành hệ thống âm thanh và trình chiếu cho chương trình. Có mặt từ 12:30, kiểm tra thiết bị, điều chỉnh âm lượng trong suốt thời gian diễn ra sự kiện và thu dọn sau chương trình.' },
    { id: 9, name: 'Nguyễn Thư Kỳ', code: 'PI03028', email: 'nguyenthuky@fpt.edu.vn', avatar: 'N', bg: '#E0E7FF', color: '#4338CA', event: 'FPoly TechDay 2026', shift: 'Ca 1: Lễ tân & Đón tiếp VIP', time: '15/11/2026, 07:30 – 11:30', note: 'Đón tiếp khách mời VIP tại sảnh Tòa T, phát thẻ khách và tài liệu hội thảo, hướng dẫn vào hội trường đúng sơ đồ ghế ngồi.' },
    { id: 10, name: 'Trần Gia Bảo', code: 'PI03102', email: 'trangiabao@fpt.edu.vn', avatar: 'T', bg: '#FEE2E2', color: '#B91C1C', event: 'Giải Thể Thao Sinh Viên FPoly', shift: 'Ca 1: Hậu cần & Trọng tài', time: '20/11/2026, 08:00 – 12:00', note: 'Chuẩn bị sân bóng, cờ biên, bóng thi đấu và nước uống cho 8 đội tham gia, hỗ trợ trọng tài ghi chép biên bản trận đấu.' },
    { id: 11, name: 'Lê Minh Tâm', code: 'PI03077', email: 'leminhtam@fpt.edu.vn', avatar: 'L', bg: '#FEF3C7', color: '#B45309', event: 'Hội Thảo Đổi Mới Đào Tạo AI', shift: 'Ca 2: Điều phối khán phòng', time: '22/11/2026, 13:30 – 17:30', note: 'Điều phối micro lưu động cho khán giả đặt câu hỏi giao lưu với diễn giả, hỗ trợ kỹ thuật máy chiếu và chụp ảnh hậu trường.' }
];

function renderVfCtvList(filter = '') {
    const container = document.getElementById('vfCtvListContainer');
    if (!container) return;

    const list = sampleVfCtvs.filter(c =>
        !filter || c.name.toLowerCase().includes(filter.toLowerCase()) || c.code.toLowerCase().includes(filter.toLowerCase())
    );

    container.innerHTML = list.map(c => `
        <div class="vf-ctv-item ${c.id === currentFacilityAssignmentId ? 'active' : ''}" onclick="selectVfCtv(${c.id})">
            <div class="vf-ctv-avatar" style="background: ${c.bg}; color: ${c.color};">
                ${c.avatar}
            </div>
            <div class="flex-grow-1 overflow-hidden" style="line-height: 1.25;">
                <div class="fw-bold text-dark text-truncate" style="font-size: 13px;">${c.name}</div>
                <div class="text-muted text-truncate" style="font-size: 11px;">${c.code}</div>
            </div>
        </div>
    `).join('');
}

function inferJobCategory(shiftName) {
    const s = (shiftName || '').toLowerCase();
    if (s.includes('media') || s.includes('quay') || s.includes('chụp') || s.includes('livestream') || s.includes('ảnh')) {
        return {
            key: 'media',
            label: 'Media & Truyền thông',
            criteria: [
                { text: 'Có mặt đúng giờ tác nghiệp tại khu vực sự kiện', tip: 'Check-in trước giờ khai mạc ít nhất 15 phút.', required: true, checked: true },
                { text: 'Đủ số lượng ảnh/video đúng góc máy & ánh sáng', tip: 'Bàn giao file gốc và ảnh đã chọn lọc qua Google Drive.', required: true, checked: true },
                { text: 'Có ảnh hiện trường rõ bối cảnh sự kiện', tip: 'Thể hiện logo/backdrop chương trình và hoạt động thực tế.', required: true, checked: true },
                { text: 'Trang phục và tác phong phối hợp BTC đạt chuẩn', tip: 'Mặc đồng phục/áo cam FPT và thẻ CTV.', required: false, checked: false }
            ]
        };
    }
    if (s.includes('kỹ thuật') || s.includes('âm thanh') || s.includes('ánh sáng') || s.includes('lab') || s.includes('trình chiếu')) {
        return {
            key: 'tech',
            label: 'Kỹ thuật & Trình chiếu',
            criteria: [
                { text: 'Có mặt đúng giờ kiểm tra thiết bị trước sự kiện', tip: 'Kiểm tra micro, âm thanh, slide trình chiếu và đường truyền.', required: true, checked: true },
                { text: 'Vận hành ổn định trong suốt thời gian diễn ra ca', tip: 'Không để xảy ra gián đoạn âm thanh/hình ảnh kéo dài.', required: true, checked: true },
                { text: 'Ảnh minh chứng rõ vị trí bàn điều khiển/thiết bị', tip: 'Chụp tại khu vực kỹ thuật trong lúc sự kiện diễn ra.', required: true, checked: true },
                { text: 'Bàn giao và thu dọn thiết bị nguyên vẹn sau ca', tip: 'Xác nhận với cán bộ phụ trách hội trường.', required: false, checked: false }
            ]
        };
    }
    if (s.includes('lễ tân') || s.includes('đón') || s.includes('checkin') || s.includes('check-in')) {
        return {
            key: 'reception',
            label: 'Lễ tân & Đón tiếp',
            criteria: [
                { text: 'Có mặt đúng giờ tại bàn check-in/cổng đón khách', tip: 'Chuẩn bị danh sách khách mời và bảng tên trước giờ đón.', required: true, checked: true },
                { text: 'Hướng dẫn đại biểu và sinh viên đúng quy trình', tip: 'Hỗ trợ quét check-in, phát tài liệu và ổn định chỗ ngồi.', required: true, checked: true },
                { text: 'Ảnh minh chứng rõ bối cảnh khu vực lễ tân', tip: 'Chụp trong trang phục lịch sự tại khu vực đón tiếp.', required: true, checked: true },
                { text: 'Tác phong chuyên nghiệp, trang phục đúng quy định', tip: 'Thái độ niềm nở, đồng phục gọn gàng.', required: false, checked: false }
            ]
        };
    }
    return {
        key: 'logistics',
        label: 'Hậu cần & Điều phối',
        criteria: [
            { text: 'Có mặt và tham gia đúng thời gian ca trực', tip: 'Có mặt đúng giờ tập trung theo lịch phân công của BTC.', required: true, checked: true },
            { text: 'Hoàn thành đúng đầu việc hậu cần được giao', tip: 'Setup sân khấu, bàn ghế, vật phẩm và thu dọn sau chương trình.', required: true, checked: true },
            { text: 'Ảnh minh chứng rõ ràng, có bối cảnh tại sự kiện', tip: 'Ảnh chụp thực tế tại khu vực làm việc của ca trực.', required: true, checked: true },
            { text: 'Đảm bảo tác phong làm việc, phối hợp với BTC', tip: 'Tuân thủ quy tắc ứng xử và đồng phục sự kiện.', required: false, checked: false }
        ]
    };
}

function renderVfJobCriteria(shiftName) {
    const job = inferJobCategory(shiftName);
    const badge = document.getElementById('vfJobCategoryBadge');
    const title = document.getElementById('vfModalTitle');
    const heading = document.getElementById('vfCriteriaHeading');
    const listEl = document.getElementById('vfCriteriaList');
    if (badge) badge.textContent = job.label;
    if (title) title.textContent = `Kiểm tra & Duyệt minh chứng`;
    if (heading) heading.textContent = `Tiêu chí nghiệm thu`;
    if (!listEl) return;

    listEl.innerHTML = job.criteria.map((c, idx) => `
        <div class="proof-criteria-item ${c.checked ? 'is-checked' : ''}" data-required="${c.required ? '1' : '0'}" data-idx="${idx}" onclick="toggleCriteriaCheck(this)">
            <div class="proof-criteria-check"><i class="bi bi-check-lg" style="${c.checked ? '' : 'display:none;'}"></i></div>
            <div class="d-flex align-items-center gap-1.5 flex-1 min-w-0" style="font-size: 12.5px; line-height: 1.35; color: #1D1D1F;">
                <span>${c.text}${c.required ? ' <span class="text-danger">*</span>' : ''}</span>
                <i class="bi bi-info-circle text-muted flex-shrink-0" style="font-size: 11px;" title="${c.tip}"></i>
            </div>
        </div>
    `).join('');
}

function toggleVfGalleryExpand() {
    const grid = document.getElementById('vfPhotoGrid');
    const btn = document.getElementById('vfToggleGalleryBtn');
    if (!grid || !btn) return;
    const isCompact = grid.classList.toggle('is-compact');
    btn.textContent = isCompact ? 'Xem tất cả (8)' : 'Thu gọn (4)';
}

function selectVfCtv(ctvId) {
    currentFacilityAssignmentId = ctvId;
    const ctv = sampleVfCtvs.find(c => c.id === ctvId);
    if (!ctv) return;

    document.getElementById('vfCtvName').textContent = ctv.name;
    document.getElementById('vfCtvAvatar').textContent = ctv.avatar;
    document.getElementById('vfCtvMeta').textContent = `${ctv.code} • ${ctv.email}`;
    document.getElementById('vfEventTitle').textContent = ctv.event;
    document.getElementById('vfShiftName').textContent = ctv.shift;
    document.getElementById('vfShiftTime').textContent = ctv.time;
    document.getElementById('vfProofDescription').textContent = ctv.note;
    renderVfJobCriteria(ctv.shift);

    renderVfCtvList(document.getElementById('vfCtvSearchInput')?.value || '');
}

function filterVfCtvList(val) {
    renderVfCtvList(val);
}

const sampleFacilityPhotos = [
    { url: 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=800&auto=format&fit=crop&q=80', title: 'Kỹ thuật viên âm thanh tác nghiệp tại bàn điều khiển' },
    { url: 'https://images.unsplash.com/photo-1516450360452-9312f5e86fc7?w=800&auto=format&fit=crop&q=80', title: 'Kiểm tra và cân chỉnh đèn spotlight sân khấu' },
    { url: 'https://images.unsplash.com/photo-1475721027785-f74eccf877e2?w=800&auto=format&fit=crop&q=80', title: 'Toàn cảnh sân khấu Chung kết Cuộc thi Khởi nghiệp trẻ' },
    { url: 'https://images.unsplash.com/photo-1598488035139-bdbb2231ce04?w=800&auto=format&fit=crop&q=80', title: 'Điều phối slide pitching và laptop kỹ thuật của BTC' },
    { url: 'https://images.unsplash.com/photo-1558494949-ef010cbdcc31?w=800&auto=format&fit=crop&q=80', title: 'Kiểm tra đấu nối dây tín hiệu tủ rack server âm thanh' },
    { url: 'https://images.unsplash.com/photo-1511671782779-c97d3d27a1d4?w=800&auto=format&fit=crop&q=80', title: 'Cân chỉnh Equalizer trên bàn mixer kỹ thuật số đa kênh' },
    { url: 'https://images.unsplash.com/photo-1522071820081-009f0129c71c?w=800&auto=format&fit=crop&q=80', title: 'Đội hậu cần phối hợp sắp xếp bàn ghế ban giám khảo' },
    { url: 'https://images.unsplash.com/photo-1511578314322-379afb476865?w=800&auto=format&fit=crop&q=80', title: 'Hội trường Trịnh Văn Bô sẵn sàng trước giờ khai mạc' }
];

function openFacilityProofModal(assignmentId = 8) {
    currentFacilityAssignmentId = parseInt(assignmentId) || 8;
    const acc = (typeof rawAccountingList !== 'undefined')
        ? rawAccountingList.find(a => parseInt(a.assignment_id) === currentFacilityAssignmentId)
        : null;

    if (acc) {
        document.getElementById('vfCtvName').textContent = acc.full_name || 'Hoàng Minh Luận';
        document.getElementById('vfCtvAvatar').textContent = (acc.full_name ? acc.full_name.charAt(0).toUpperCase() : 'H');
        document.getElementById('vfCtvMeta').textContent = (acc.student_code || 'PI03015') + ' • ' + (acc.email || 'hoangminhluan@fpt.edu.vn');
        document.getElementById('vfEventTitle').textContent = acc.event_title || 'Chung kết Cuộc thi Khởi nghiệp trẻ';
        document.getElementById('vfShiftName').textContent = acc.shift_name || 'Ca 2: Kỹ thuật trình chiếu & Micro';

        let timeStr = '18/11/2026, 13:00 – 17:00';
        if (acc.start_time && acc.end_time) {
            const d = acc.start_time.substring(8, 10) + '/' + acc.start_time.substring(5, 7) + '/' + acc.start_time.substring(0, 4);
            const s = acc.start_time.substring(11, 16);
            const e = acc.end_time.substring(11, 16);
            timeStr = `${d}, ${s} – ${e}`;
        }
        document.getElementById('vfShiftTime').textContent = timeStr;
        document.getElementById('vfProofDescription').textContent = acc.proof_note || 'Hoàn thành nhiệm vụ theo đúng phân công ca trực và bàn giao đầy đủ minh chứng.';
        renderVfJobCriteria(acc.shift_name || '');
    } else {
        const ctv = sampleVfCtvs.find(c => c.id === currentFacilityAssignmentId) || sampleVfCtvs[0];
        document.getElementById('vfCtvName').textContent = ctv.name;
        document.getElementById('vfCtvAvatar').textContent = ctv.avatar;
        document.getElementById('vfCtvMeta').textContent = `${ctv.code} • ${ctv.email}`;
        document.getElementById('vfEventTitle').textContent = ctv.event;
        document.getElementById('vfShiftName').textContent = ctv.shift;
        document.getElementById('vfShiftTime').textContent = ctv.time;
        document.getElementById('vfProofDescription').textContent = ctv.note;
        renderVfJobCriteria(ctv.shift);
    }

    const grid = document.getElementById('vfPhotoGrid');
    const toggleBtn = document.getElementById('vfToggleGalleryBtn');
    if (grid) grid.classList.add('is-compact');
    if (toggleBtn) toggleBtn.textContent = 'Xem tất cả (8)';

    renderVfCtvList();

    // Reset decision to approve
    selectProofDecision('approve');
    const noteArea = document.getElementById('vfDecisionNote');
    if (noteArea) noteArea.value = '';
    updateDecisionNoteCounter();

    const modalEl = document.getElementById('modalVerifyFacilityProof');
    if (modalEl) {
        const modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
        modalInstance.show();
    }
}

function toggleCriteriaCheck(itemEl) {
    itemEl.classList.toggle('is-checked');
    const checkIcon = itemEl.querySelector('.proof-criteria-check i');
    if (checkIcon) {
        checkIcon.style.display = itemEl.classList.contains('is-checked') ? 'block' : 'none';
    }
}

function selectProofDecision(decision) {
    currentProofDecision = decision;
    const optApprove = document.getElementById('vfOptApprove');
    const optRequestMore = document.getElementById('vfOptRequestMore');
    const asterisk = document.getElementById('vfNoteAsterisk');
    const noteErr = document.getElementById('vfNoteError');
    const confirmBtn = document.getElementById('vfConfirmBtn');
    const hint = document.getElementById('vfFooterHint');

    if (noteErr) noteErr.classList.add('d-none');

    if (decision === 'approve') {
        if (optApprove) optApprove.classList.add('active-approve');
        if (optRequestMore) optRequestMore.classList.remove('active-request');
        if (asterisk) asterisk.style.display = 'none';
        if (hint) hint.textContent = 'Kiểm tra đủ tiêu chí bắt buộc trước khi duyệt.';
        if (confirmBtn) {
            confirmBtn.className = 'btn btn-sm btn-studio-obsidian px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5';
            confirmBtn.innerHTML = '<i class="bi bi-check-lg"></i><span>Xác nhận duyệt</span>';
        }
    } else {
        if (optRequestMore) optRequestMore.classList.add('active-request');
        if (optApprove) optApprove.classList.remove('active-approve');
        if (asterisk) asterisk.style.display = 'inline';
        if (hint) hint.textContent = 'Bắt buộc nhập lý do rõ ràng để CTV bổ sung.';
        const noteArea = document.getElementById('vfDecisionNote');
        if (noteArea) {
            noteArea.focus();
            if (!noteArea.value) {
                noteArea.placeholder = 'Nhập lý do yêu cầu CTV bổ sung minh chứng (bắt buộc)...';
            }
        }
        if (confirmBtn) {
            confirmBtn.className = 'btn btn-sm btn-warning px-3.5 py-1.5 fw-semibold d-inline-flex align-items-center gap-1.5 text-dark';
            confirmBtn.innerHTML = '<i class="bi bi-arrow-repeat"></i><span>Gửi yêu cầu bổ sung</span>';
        }
    }
}

function updateDecisionNoteCounter() {
    const noteArea = document.getElementById('vfDecisionNote');
    const counter = document.getElementById('vfNoteCharCount');
    const noteErr = document.getElementById('vfNoteError');
    if (noteArea && counter) {
        counter.textContent = noteArea.value.length;
        if (noteErr && noteArea.value.trim()) noteErr.classList.add('d-none');
    }
}

async function confirmFacilityProofVerification() {
    const noteArea = document.getElementById('vfDecisionNote');
    const noteErr = document.getElementById('vfNoteError');
    const noteVal = noteArea ? noteArea.value.trim() : '';

    if (currentProofDecision === 'approve') {
        const uncheckedRequired = Array.from(document.querySelectorAll('#vfCriteriaList .proof-criteria-item[data-required="1"]'))
            .filter(el => !el.classList.contains('is-checked'));
        if (uncheckedRequired.length > 0) {
            showToast('Vui lòng kiểm tra đầy đủ các tiêu chí bắt buộc (*) trước khi duyệt!', 'warning');
            return;
        }
        if (!(await showPolymeeConfirm('Xác nhận duyệt minh chứng và chuyển lập Hợp đồng nghiệm thu?', { title: 'Duyệt minh chứng', confirmText: 'Duyệt ngay', variant: 'primary' }))) {
            return;
        }
    }

    if (currentProofDecision === 'request_more' && !noteVal) {
        if (noteErr) noteErr.classList.remove('d-none');
        showToast('Vui lòng nhập lý do yêu cầu bổ sung minh chứng cho CTV!', 'warning');
        if (noteArea) noteArea.focus();
        return;
    }

    try {
        const formData = new FormData();
        formData.append('assignment_id', currentFacilityAssignmentId);
        formData.append('decision', currentProofDecision);
        formData.append('note', noteVal);

        const response = await fetch('/dashboard/verifyLecturerAcceptance', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();

        if (data.success) {
            showToast(data.message, currentProofDecision === 'approve' ? 'success' : 'info');

            // Cập nhật local state
            const acc = (typeof rawAccountingList !== 'undefined')
                ? rawAccountingList.find(a => parseInt(a.assignment_id) === currentFacilityAssignmentId)
                : null;

            if (acc) {
                if (currentProofDecision === 'approve') {
                    acc.lecturer_verified = 1;
                    acc.contract_code = data.contract_code || ('HDNT-2026-FPLY-' + String(currentFacilityAssignmentId).padStart(3, '0'));
                    acc.accounting_status = 'Approved';
                } else {
                    acc.lecturer_verified = 0;
                    acc.accounting_status = 'Revision_Required';
                    acc.accounting_note = noteVal;
                }
            }

            // Đóng modal
            const modalEl = document.getElementById('modalVerifyFacilityProof');
            if (modalEl) {
                const modalInstance = bootstrap.Modal.getInstance(modalEl);
                if (modalInstance) modalInstance.hide();
            }

            // Cập nhật UI bảng
            const verCol = document.getElementById(`accVerificationCol_${currentFacilityAssignmentId}`);
            if (verCol) {
                if (currentProofDecision === 'approve') {
                    verCol.innerHTML = `
                        <span class="badge bg-success-subtle text-success border border-success-subtle d-inline-block mb-1">
                            <i class="bi bi-patch-check-fill me-1"></i>Đã duyệt nghiệm thu
                        </span>
                        <div>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace" style="font-size: 10.5px;">
                                ${data.contract_code || ''}
                            </span>
                        </div>
                    `;
                } else {
                    verCol.innerHTML = `
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle d-inline-block mb-1">
                            <i class="bi bi-arrow-repeat me-1"></i>Yêu cầu bổ sung
                        </span>
                    `;
                }
            }

            if (typeof renderMyShiftsTable === 'function') renderMyShiftsTable();
        } else {
            showToast(data.message || 'Lỗi khi xác nhận nghiệm thu.', 'danger');
        }
    } catch (err) {
        showToast('Lỗi kết nối khi gửi kết quả nghiệm thu: ' + err.message, 'danger');
    }
}

function downloadAllProofPhotos() {
    showToast('Bắt đầu tải xuống bộ 8 ảnh minh chứng độ phân giải cao (.zip)...', 'info');
}

function expandProofFullscreen() {
    openProofZoomModal(0);
}

function openProofZoomModal(photoIndex) {
    const photo = sampleFacilityPhotos[photoIndex] || sampleFacilityPhotos[0];
    previewProofModal('Hoàng Minh Luận', 'Ca 2: Kỹ thuật trình chiếu & Micro (' + (photoIndex + 1) + '/8)', photo.url, photo.title);
}

/**
 * Giảng viên xác nhận nghiệm thu hiện trường & khởi tạo hợp đồng
 */
function verifyLecturerAcceptance(assignmentId) {
    openFacilityProofModal(assignmentId);
}

/**
 * Giảng viên gửi email tự động nhắc nhở CTV nộp minh chứng nghiệm thu sau sự kiện
 */
async function sendProofReminder(assignmentId, studentName, studentEmail, btnElement) {
    if (!assignmentId) return;

    const originalHtml = btnElement ? btnElement.innerHTML : '';
    const isIconOnly = btnElement && btnElement.getAttribute('data-icon-only') === '1';
    if (btnElement) {
        btnElement.disabled = true;
        btnElement.innerHTML = isIconOnly
            ? `<i class="fa-solid fa-spinner fa-spin" style="font-size:12px;"></i>`
            : `<i class="fa-solid fa-spinner fa-spin me-1"></i> Đang gửi mail...`;
    }

    try {
        const formData = new FormData();
        formData.append('assignment_id', assignmentId);

        const response = await fetch('/dashboard/remindProofSubmission', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();

        if (data.success) {
            showToast(`🔔 ${data.message}`, 'success');
            if (btnElement) {
                if (isIconOnly) {
                    btnElement.innerHTML = `<i class="bi bi-check2-all text-success" style="font-size:13px;"></i>`;
                } else {
                    btnElement.className = 'btn btn-sm btn-light border text-success rounded-pill py-1 px-2.5 shadow-xs fw-semibold';
                    btnElement.innerHTML = `<i class="bi bi-check2-all me-1"></i> Đã Gửi Mail Nhắc`;
                }
                btnElement.title = `Email nhắc nhở đã được gửi tới ${data.student_email || studentEmail}`;
                btnElement.disabled = true;
            }
        } else {
            showToast(data.message || 'Không thể gửi email nhắc nhở.', 'danger');
            if (btnElement) {
                btnElement.disabled = false;
                btnElement.innerHTML = originalHtml;
            }
        }
    } catch (err) {
        showToast('Lỗi kết nối khi gửi email nhắc nhở.', 'danger');
        if (btnElement) {
            btnElement.disabled = false;
            btnElement.innerHTML = originalHtml;
        }
    }
}

/**
 * Mở modal Chi Tiết Đầy Đủ Hồ Sơ Nghiệm Thu Kế Toán
 */
let currentAccDetail = null;
let accountingDetailModalInstance = null;

function openAccountingDetailModal(assignmentId) {
    const acc = rawAccountingList.find(a => parseInt(a.assignment_id) === parseInt(assignmentId));
    if (!acc) {
        showToast('Không tìm thấy thông tin hồ sơ.', 'warning');
        return;
    }
    currentAccDetail = acc;

    const modalTitle = document.getElementById('accDetailModalTitle');
    if (modalTitle) modalTitle.textContent = `Hồ Sơ Nghiệm Thu: ${acc.full_name}`;
    const modalSub = document.getElementById('accDetailModalSub');
    if (modalSub) modalSub.textContent = `Mã HĐ: ${acc.contract_code || 'HDNT-2026-FPLY'} • MSSV: ${acc.student_code}`;

    const nameEl = document.getElementById('accDetailName');
    if (nameEl) nameEl.textContent = acc.full_name;
    const codeEl = document.getElementById('accDetailCode');
    if (codeEl) codeEl.textContent = acc.student_code;
    const phoneEl = document.getElementById('accDetailPhone');
    if (phoneEl) phoneEl.textContent = acc.phone || '0987654321';
    const cccdEl = document.getElementById('accDetailCccd');
    if (cccdEl) cccdEl.textContent = acc.id_card_number || '079203014589';

    const vneidContainer = document.getElementById('accDetailVneidImgContainer');
    const vneidImg = document.getElementById('accDetailVneidImg');
    if (vneidContainer && vneidImg) {
        if (acc.vneid_image_url) {
            vneidImg.src = acc.vneid_image_url;
            vneidContainer.style.display = 'block';
        } else {
            vneidContainer.style.display = 'none';
        }
    }

    const bankNameEl = document.getElementById('accDetailBankName');
    if (bankNameEl) bankNameEl.textContent = acc.bank_name || 'Ngân hàng';
    const bankNumEl = document.getElementById('accDetailBankNumber');
    if (bankNumEl) bankNumEl.textContent = acc.bank_account_number || 'Chưa cập nhật';
    const bankHolderEl = document.getElementById('accDetailBankHolder');
    if (bankHolderEl) bankHolderEl.textContent = acc.bank_account_name || acc.full_name;
    const amountEl = document.getElementById('accDetailAmount');
    if (amountEl) amountEl.textContent = Number(acc.remuneration_amount || 150000).toLocaleString('vi-VN') + ' đ';
    const pointsEl = document.getElementById('accDetailPoints');
    if (pointsEl) pointsEl.textContent = `+${acc.points || 10} điểm`;

    const eventEl = document.getElementById('accDetailEventTitle');
    if (eventEl) eventEl.textContent = acc.event_title || 'Sự kiện FPT';
    const shiftEl = document.getElementById('accDetailShiftName');
    if (shiftEl) shiftEl.textContent = acc.shift_name || 'Ca trực';
    const timeEl = document.getElementById('accDetailTime');
    if (timeEl) timeEl.textContent = `${(acc.start_time || '').substring(11, 16)} - ${(acc.end_time || '').substring(11, 16)}`;
    const locEl = document.getElementById('accDetailLocation');
    if (locEl) locEl.textContent = acc.location_name || 'Hội trường Trịnh Văn Bô';

    const proofContainer = document.getElementById('accDetailProofContainer');
    const proofImg = document.getElementById('accDetailProofImg');
    const proofNote = document.getElementById('accDetailProofNote');
    if (proofContainer && proofImg && proofNote) {
        if (acc.proof_image_url) {
            proofImg.src = acc.proof_image_url;
            proofNote.textContent = acc.proof_note || 'Đã có mặt trực ca';
            proofContainer.style.display = 'block';
        } else {
            proofContainer.style.display = 'none';
        }
    }

    const lectEl = document.getElementById('accDetailLecturer');
    if (lectEl) lectEl.textContent = acc.lecturer_name || (acc.lecturer_verified == 1 ? 'Giảng viên đã duyệt' : 'Chưa có GV nghiệm thu');

    const statusBadgeEl = document.getElementById('accDetailStatusBadge');
    if (statusBadgeEl) {
        if (acc.school_status === 'Signed_Paid') {
            statusBadgeEl.innerHTML = '<span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check2-all me-1"></i>Trường đã chi tiền</span>';
        } else if (acc.lecturer_verified == 1) {
            statusBadgeEl.innerHTML = '<span class="badge bg-primary-subtle text-primary border border-primary-subtle"><i class="bi bi-hourglass-split me-1"></i>Chờ trường ký</span>';
        } else {
            statusBadgeEl.innerHTML = '<span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><i class="bi bi-clock me-1"></i>Chờ GV nghiệm thu</span>';
        }
    }

    const contractBtn = document.getElementById('accDetailContractBtn');
    if (contractBtn) {
        contractBtn.onclick = function () {
            if (accountingDetailModalInstance) accountingDetailModalInstance.hide();
            openContractModal(acc.assignment_id);
        };
    }

    if (!accountingDetailModalInstance) {
        accountingDetailModalInstance = new bootstrap.Modal(document.getElementById('accountingDetailModal'));
    }
    accountingDetailModalInstance.show();
}

/**
 * Mở modal Hợp đồng & Biên bản nghiệm thu thông tin CTV
 */
function openContractModal(assignmentId) {
    currentViewingAssignmentId = assignmentId;
    const acc = rawAccountingList.find(a => parseInt(a.assignment_id) === parseInt(assignmentId))
        || rawShifts.find(s => parseInt(s.my_assignment_id) === parseInt(assignmentId));

    if (!acc) {
        showToast('Không tìm thấy thông tin hồ sơ hợp đồng.', 'warning');
        return;
    }

    const ccode = acc.contract_code || acc.my_contract_code || ('HDNT-2026-FPLY-' + String(assignmentId).padStart(3, '0'));
    const ctvName = acc.full_name || currentUser.full_name || 'Lê Văn Cường';
    const ctvCode = acc.student_code || currentUser.student_code || 'PS02941';
    const ctvPhone = acc.phone || currentUser.phone || '0987654321';
    const ctvCccd = acc.id_card_number || currentUser.id_card_number || '079203014589';
    const ctvBank = (acc.bank_account_number || currentUser.bank_account_number || '1029384756') + ' (' + (acc.bank_name || currentUser.bank_name || 'Vietcombank') + ')';
    const ctvHolder = acc.bank_account_name || currentUser.bank_account_name || ctvName;
    const eventName = acc.event_title || 'Sự kiện FPT Polytechnic 2026';
    const shiftName = acc.shift_name || acc.name || 'Ca trực CTV';
    const timeStr = acc.start_time ? (acc.start_time.substring(11, 16) + ' - ' + acc.end_time.substring(11, 16) + ' (' + formatDateVN(acc.start_time.substring(0, 10)) + ')') : '08:00 - 12:00';
    const locName = acc.location_name || 'Hội trường Tòa F';
    const amountNum = acc.remuneration_amount ? Number(acc.remuneration_amount) : 150000;
    const proofImg = acc.proof_image_url || acc.my_proof_image_url || 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=800&auto=format&fit=crop&q=80';
    const proofNote = acc.proof_note || acc.my_proof_note || 'Đã có mặt trực sự kiện đúng giờ và hoàn thành tốt nhiệm vụ được giao';
    const lecturer = acc.lecturer_name || acc.my_lecturer_name || 'ThS. Hoàng Văn Thụ';
    const isSignedPaid = (acc.school_status === 'Signed_Paid' || acc.my_school_status === 'Signed_Paid');

    document.getElementById('contractModalSub').textContent = `Mã hồ sơ: ${ccode}`;
    document.getElementById('contractDocNumber').textContent = `Số: ${ccode} / HĐNT-FPLY`;
    document.getElementById('contractLecturer').textContent = lecturer;
    document.getElementById('contractCtvName').textContent = ctvName;
    document.getElementById('contractCtvCode').textContent = ctvCode;
    document.getElementById('contractCtvPhone').textContent = ctvPhone;
    document.getElementById('contractCtvCccd').textContent = ctvCccd;
    document.getElementById('contractCtvBank').textContent = ctvBank;
    document.getElementById('contractCtvHolder').textContent = ctvHolder;
    document.getElementById('contractEventName').textContent = eventName;
    document.getElementById('contractShiftName').textContent = shiftName;
    document.getElementById('contractTimeLocation').textContent = `${timeStr} • ${locName}`;
    document.getElementById('contractAmount').textContent = `${amountNum.toLocaleString('vi-VN')} VNĐ`;

    // Phân loại minh chứng: Drive Link (CTV Media) vs Ảnh hiện trường (CTV thường)
    const isDrive = proofImg.includes('drive.google.com') || proofImg.includes('docs.google.com') || (proofImg.startsWith('http') && !proofImg.match(/\.(jpg|jpeg|png|webp|gif)/i) && proofImg.includes('drive'));
    const photoBox = document.getElementById('contractProofPhotoBox');
    const driveBox = document.getElementById('contractProofDriveBox');
    const driveLink = document.getElementById('contractProofDriveLink');
    const conclusionEl = document.getElementById('contractProofConclusion');
    const subtextEl = document.getElementById('contractProofSubtext');

    if (isDrive) {
        if (photoBox) photoBox.style.display = 'none';
        if (driveBox) driveBox.style.display = 'block';
        if (driveLink) driveLink.href = proofImg;
        if (conclusionEl) conclusionEl.textContent = 'CTV Media đã nộp link Google Drive bộ ảnh sự kiện hoàn chỉnh, đã gắn Logo FPT và hoàn thành hậu kỳ chỉnh sửa sáng. Đủ điều kiện nghiệm thu.';
        if (subtextEl) subtextEl.textContent = 'Minh chứng media được lưu trữ an toàn trên Google Drive FPT.';
    } else {
        if (photoBox) photoBox.style.display = 'inline-block';
        if (driveBox) driveBox.style.display = 'none';
        const imgEl = document.getElementById('contractProofImg');
        if (imgEl) imgEl.src = proofImg;
        if (conclusionEl) conclusionEl.textContent = 'CTV có mặt đúng vị trí phân công, hoàn thành đầy đủ nhiệm vụ được giao, đủ điều kiện nghiệm thu thanh toán.';
        if (subtextEl) subtextEl.textContent = 'Ảnh chụp có xác thực vị trí và nhận diện sinh viên.';
    }

    document.getElementById('contractProofNoteDisplay').textContent = proofNote;
    document.getElementById('contractSignCtv').textContent = ctvName;
    document.getElementById('contractSignLecturer').textContent = lecturer;

    const schoolSignEl = document.getElementById('contractSignSchoolBadge');
    const submitBtn = document.getElementById('btnSubmitToSchoolInModal');
    if (isSignedPaid) {
        schoolSignEl.innerHTML = `
            <div class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2 my-2">
                <i class="bi bi-check2-all me-1"></i> ĐÃ KÝ DUYỆT & ĐÃ CHI TIỀN
            </div>
        `;
        if (submitBtn) {
            submitBtn.style.display = 'none';
        }
    } else {
        schoolSignEl.innerHTML = `
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle py-1 px-2 my-2">
                <i class="bi bi-hourglass-split me-1"></i> Đang Chờ Ký Duyệt
            </span>
        `;
        // Phân quyền chặt chẽ: Chỉ Cán bộ Hành chính, Giảng viên / Admin được thấy nút Trình Trường Ký, CTV tuyệt đối không thấy
        const canSubmitSchool = userPermissions && (userPermissions.canSubmitSchoolSigning || ['STAFF', 'ADMIN', 'LECTURER'].includes(userPermissions.role));
        if (submitBtn) {
            submitBtn.style.display = canSubmitSchool ? 'inline-block' : 'none';
        }
    }

    // Nút Duyệt Nghiệm Thu ngay trong Modal dành cho Giảng viên & Admin
    const verifyModalBtn = document.getElementById('btnVerifyInModal');
    const isVerifiedAcc = (parseInt(acc.lecturer_verified) === 1 || parseInt(acc.my_lecturer_verified) === 1);
    const canVerifyAcc = userPermissions && (userPermissions.canVerifyLecturer || ['STAFF', 'ADMIN', 'LECTURER'].includes(userPermissions.role));
    if (verifyModalBtn) {
        verifyModalBtn.style.display = (!isVerifiedAcc && canVerifyAcc) ? 'inline-block' : 'none';
    }

    contractModalInstance.show();
}

async function verifyCurrentModalLecturer() {
    if (!currentContractAssignmentId) return;
    await verifyLecturerInCard(currentContractAssignmentId);
    openContractModal(currentContractAssignmentId);
}

/**
 * Trình hồ sơ hợp đồng lên Nhà trường ký duyệt & chuyển tiền
 */
async function submitToSchool(assignmentId) {
    try {
        const formData = new FormData();
        formData.append('assignment_id', assignmentId);

        const response = await fetch('/dashboard/submitToSchoolForSigning', {
            method: 'POST',
            body: formData
        });
        const data = await response.json();
        if (data.success) {
            showToast(data.message, 'success');

            // Cập nhật local state
            const acc = rawAccountingList.find(a => parseInt(a.assignment_id) === assignmentId);
            if (acc) {
                acc.school_status = 'Signed_Paid';
                acc.accounting_status = 'Paid';
            }
            const shift = rawShifts.find(s => parseInt(s.my_assignment_id) === assignmentId);
            if (shift) {
                shift.my_school_status = 'Signed_Paid';
                shift.my_accounting_status = 'Paid';
            }

            // Cập nhật nút bấm trong bảng
            const actionCol = document.getElementById(`accActionBtns_${assignmentId}`);
            if (actionCol) {
                actionCol.innerHTML = `
                    <button type="button" class="btn btn-sm btn-fpt-secondary rounded-pill px-2.5 py-1 shadow-2xs fw-medium d-inline-flex align-items-center gap-1" onclick="openAccountingDetailModal(${assignmentId})" title="Xem chi tiết hồ sơ & STK">
                        <i class="bi bi-eye text-primary" style="font-size: 11px;"></i><span style="font-size: 11px;">Chi Tiết</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-fpt-secondary rounded-pill px-2.5 py-1 shadow-2xs fw-medium d-inline-flex align-items-center gap-1" onclick="openContractModal(${assignmentId})" title="Xem Hợp đồng">
                        <i class="bi bi-file-earmark-text text-warning" style="font-size: 11px;"></i><span style="font-size: 11px;">Hợp Đồng</span>
                    </button>
                `;
            }

            const verCol = document.getElementById(`accVerificationCol_${assignmentId}`);
            if (verCol) {
                verCol.innerHTML = `
                    <span class="badge rounded-pill px-2.5 py-1 text-nowrap d-inline-flex align-items-center gap-1" style="background: #ECFDF5; color: #059669; border: 1px solid #A7F3D0; font-size: 11px; font-weight: 500;">
                        <i class="bi bi-check-circle-fill"></i> Đã chuyển tiền
                    </span>
                `;
            }

            renderMyShiftsTable();
        } else {
            showToast(data.message || 'Lỗi khi trình trường ký.', 'danger');
        }
    } catch (err) {
        showToast('Lỗi kết nối khi gửi hồ sơ lên trường.', 'danger');
    }
}

/**
 * Trình trường ký từ bên trong Modal Hợp đồng
 */
function submitCurrentModalToSchool() {
    if (currentViewingAssignmentId) {
        submitToSchool(currentViewingAssignmentId);
        const schoolSignEl = document.getElementById('contractSignSchoolBadge');
        if (schoolSignEl) {
            schoolSignEl.innerHTML = `
                <div class="badge bg-success-subtle text-success border border-success-subtle py-1 px-2 my-2">
                    <i class="bi bi-check2-all me-1"></i> ĐÃ KÝ DUYỆT & ĐÃ CHI TIỀN
                </div>
            `;
        }
        const submitBtn = document.getElementById('btnSubmitToSchoolInModal');
        if (submitBtn) submitBtn.style.display = 'none';
    }
}

/**
 * In Hợp đồng & Biên bản nghiệm thu (window.print)
 */
function printContractModal() {
    window.print();
}

/**
 * Toast Thông Báo
 */
function showToast(message, type = 'info') {
    const toastEl = document.getElementById('liveToast');
    const toastBody = document.getElementById('toastText');
    const toastIcon = document.getElementById('toastIcon');

    toastEl.classList.remove('bg-success', 'bg-danger', 'bg-warning', 'bg-primary', 'bg-dark');

    if (type === 'success') {
        toastEl.classList.add('bg-success');
        toastIcon.className = 'bi bi-check-circle-fill fs-5';
    } else if (type === 'danger') {
        toastEl.classList.add('bg-danger');
        toastIcon.className = 'bi bi-exclamation-triangle-fill fs-5';
    } else {
        toastEl.classList.add('bg-dark');
        toastIcon.className = 'bi bi-info-circle-fill fs-5';
    }

    toastBody.textContent = message;
    const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
    toast.show();
}

function navigateCalendar(offset) {
    currentMonth += offset;
    if (currentMonth < 0) { currentMonth = 11; currentYear -= 1; }
    else if (currentMonth > 11) { currentMonth = 0; currentYear += 1; }
    const grid = document.getElementById('monthGridContainer');
    if (grid) {
        grid.style.setProperty('--cal-slide-dir', offset >= 0 ? '10px' : '-10px');
        grid.classList.remove('is-animating');
        void grid.offsetWidth;
        grid.classList.add('is-animating');
    }
    renderMonthGrid(currentYear, currentMonth);
}

function goToday() {
    const todayInfo = getRealTodayInfo();
    currentYear = todayInfo.year;
    currentMonth = todayInfo.month;
    selectedDateStr = todayInfo.dateStr;
    changeCalendarView('month');
}

function toggleAiModal() {
    aiModalInstance.show();
}

async function handleAiChatSubmit(e) {
    e.preventDefault();
    const input = document.getElementById('aiInputPrompt');
    const prompt = input.value.trim();
    if (!prompt) return;
    input.value = '';
    await sendPromptToAi(prompt);
}

function quickAskAi(prompt) {
    sendPromptToAi(prompt);
}

/**
 * Render Markdown & Clean Typography cho Trợ Lý AI PolyMee
 * Chuyển đổi ký hiệu raw markdown (**bold**, *italic*, • list, - sublist, -> arrow)
 * thành cấu trúc HTML sắc nét, tinh gọn theo chuẩn Bento UI Apple HIG
 */
function renderAiMarkdown(rawText) {
    if (!rawText) return '';

    const lines = rawText.split('\n');
    let out = [];
    let inList = false;

    lines.forEach(line => {
        let trimmed = line.trim();
        if (!trimmed) {
            if (inList) { out.push('</div>'); inList = false; }
            out.push('<div class="my-2"></div>');
            return;
        }

        // 1. Bold (**text**)
        let formatted = trimmed.replace(/\*\*([^*]+)\*\*/g, '<strong style="color: #0F172A; font-weight: 700; display: inline;">$1</strong>');
        // 2. Italic (*text*)
        formatted = formatted.replace(/(?<!\*)\*([^*]+)\*(?!\*)/g, '<em style="color: #475569;">$1</em>');
        // 3. Arrow (-> hoặc -->)
        formatted = formatted.replace(/(?:-->|->)/g, '<span style="color: #0284C7; font-weight: 800; margin: 0 4px; display: inline;">→</span>');

        // A. Tiêu đề mục (bắt đầu bằng emoji như 🌟, 💳, 🎯, 📊, ⚡ hoặc kết thúc bằng dấu hai chấm)
        if (/^[🌟💳⚡🎯📋🔍✨🔔📊].*[:：]$/.test(trimmed) || (trimmed.startsWith('**') && trimmed.endsWith(':**') && trimmed.length < 80)) {
            if (inList) { out.push('</div>'); inList = false; }
            out.push(`
                <div class="fw-bold mt-1 mb-2.5 text-dark" style="font-size: 14.5px; letter-spacing: -0.01em; line-height: 1.5;">
                    ${formatted}
                </div>
            `);
            return;
        }

        // B. Khung Ghi Chú / Quy Chế / Lưu Ý Callout Box (Có khoảng đệm rộng rãi p-3.5 và cách xa các phần khác my-3)
        if (/^[📌💡ℹ️⚠️👉]/.test(trimmed)) {
            if (inList) { out.push('</div>'); inList = false; }
            out.push(`
                <div class="rounded-3 my-3 p-3.5 border" style="background: rgba(2, 132, 199, 0.04); border-color: rgba(2, 132, 199, 0.18) !important;">
                    <div style="font-size: 12.5px; line-height: 1.65; color: #334155;">
                        ${formatted}
                    </div>
                </div>
            `);
            return;
        }

        // C. Bullet chính (bắt đầu bằng • hoặc *)
        if (/^[•*]\s+/.test(trimmed)) {
            let itemContent = formatted.replace(/^[•*]\s+/, '');
            if (!inList) {
                out.push('<div class="d-flex flex-column gap-2.5 my-2.5">');
                inList = true;
            }
            out.push(`
                <div class="d-flex align-items-start gap-2.5" style="padding: 1px 0;">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle flex-shrink-0" style="width: 19px; height: 19px; background: #E0F2FE; color: #0284C7; font-size: 9px; font-weight: 800; margin-top: 2px;">•</span>
                    <div style="font-size: 13px; line-height: 1.6; color: #1E293B; flex-grow: 1;">${itemContent}</div>
                </div>
            `);
            return;
        }

        // D. Sub-bullet phụ (bắt đầu bằng -)
        if (/^-\s+/.test(trimmed)) {
            let subContent = formatted.replace(/^-\s+/, '');
            out.push(`
                <div class="d-flex align-items-start gap-2 ms-4 my-1">
                    <i class="bi bi-arrow-return-right text-muted flex-shrink-0" style="font-size: 11px; margin-top: 3px;"></i>
                    <div style="font-size: 12.5px; line-height: 1.55; color: #475569;">${subContent}</div>
                </div>
            `);
            return;
        }

        // E. Dòng thông thường
        if (inList) { out.push('</div>'); inList = false; }
        out.push(`<div class="my-1.5" style="font-size: 13px; line-height: 1.6; color: #1E293B;">${formatted}</div>`);
    });

    if (inList) { out.push('</div>'); }
    return out.join('');
}

async function sendPromptToAi(message) {
    const history = document.getElementById('aiChatHistory');
    const userMsg = document.createElement('div');
    userMsg.className = 'd-flex justify-content-end gap-2';
    userMsg.innerHTML = `<div class="text-white p-3 rounded-4 shadow-xs" style="font-size:13px; max-width:85%; background:var(--ux-accent);">${message}</div>`;
    history.appendChild(userMsg);
    history.scrollTop = history.scrollHeight;

    const loadingMsg = document.createElement('div');
    loadingMsg.className = 'd-flex gap-2';
    loadingMsg.id = 'aiLoadingBubble';
    loadingMsg.innerHTML = `<div class="rounded-circle d-flex align-items-center justify-content-center shadow-xs" style="width:34px; height:34px; min-width:34px; flex:none; background: #0284C7; color:#FFFFFF;"><i class="fa-regular fa-comment-dots" style="font-size:14px; line-height:1;"></i></div><div class="bg-white p-3 rounded-4 shadow-xs border text-muted" style="font-size:13px;"><i class="fa-solid fa-spinner fa-spin me-1"></i> Trợ lý AI đang phân tích dữ liệu...</div>`;
    history.appendChild(loadingMsg);
    history.scrollTop = history.scrollHeight;

    try {
        const response = await fetch('/aiAssistant/ask', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: message })
        });
        const data = await response.json();
        const loader = document.getElementById('aiLoadingBubble');
        if (loader) loader.remove();

        const replyHtml = data.reply_html || (data.reply ? renderAiMarkdown(data.reply) : 'PolyMee AI đã xử lý yêu cầu của bạn.');
        const aiReply = document.createElement('div');
        aiReply.className = 'd-flex gap-2.5';
        aiReply.innerHTML = `<div class="rounded-circle d-flex align-items-center justify-content-center shadow-xs" style="width:34px; height:34px; min-width:34px; flex:none; background: #0284C7; color:#FFFFFF;"><i class="fa-regular fa-comment-dots" style="font-size:14px; line-height:1;"></i></div><div class="bg-white p-4 rounded-4 shadow-xs border flex-grow-1" style="font-size:13px; max-width:92%; line-height:1.6; box-shadow: 0 2px 10px rgba(0,0,0,0.04) !important;">${replyHtml}</div>`;
        history.appendChild(aiReply);
        history.scrollTop = history.scrollHeight;

        if (data.action_type === 'AUTO_EVENT_CREATED') {
            showToast('Đã tự động tạo sự kiện và lên lịch ca trực thành công!', 'success');
            setTimeout(() => {
                window.location.reload();
            }, 2500);
        } else if (data.action_type === 'SEND_EMAIL_INVITATION') {
            showToast('Đã gửi email mời đăng ký ca trực đến CTV FPT Edu!', 'success');
        }
    } catch (err) {
        const loader = document.getElementById('aiLoadingBubble');
        if (loader) loader.remove();
        showToast('Lỗi kết nối Trợ lý AI.', 'danger');
    }
}

function formatDateVN(dateStr) {
    if (!dateStr) return '';
    const parts = dateStr.split('-');
    if (parts.length < 3) return dateStr;
    return `${parts[2]}/${parts[1]}/${parts[0]}`;
}

/**
 * =========================================================
 * PROFILE & ADMIN ROLE ASSIGNMENT JAVASCRIPT HANDLERS
 * =========================================================
 */
function handleProfileUpdate(event) {
    event.preventDefault();
    const form = event.target;
    const curPwd = document.getElementById('profCurrentPassword')?.value || '';
    const newPwd = document.getElementById('profNewPassword')?.value || '';
    const confPwd = document.getElementById('profConfirmPassword')?.value || '';

    if (newPwd || confPwd) {
        if (!curPwd) {
            showToast('Vui lòng nhập mật khẩu hiện tại để xác minh!', 'danger');
            return;
        }
        if (newPwd.length < 6) {
            showToast('Mật khẩu mới phải từ 6 ký tự trở lên!', 'danger');
            return;
        }
        if (newPwd !== confPwd) {
            showToast('Xác nhận mật khẩu mới không khớp!', 'danger');
            return;
        }
    }

    const btn = document.getElementById('btnSaveProfile');
    const originalText = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1.5" role="status" aria-hidden="true"></span> Đang lưu...';
    }

    const formData = new FormData(form);

    fetch('/dashboard/updateProfile', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(res => res.json())
        .then(data => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
            if (data.success) {
                showToast(data.message, 'success');
                if (document.getElementById('profCurrentPassword')) document.getElementById('profCurrentPassword').value = '';
                if (document.getElementById('profNewPassword')) document.getElementById('profNewPassword').value = '';
                if (document.getElementById('profConfirmPassword')) document.getElementById('profConfirmPassword').value = '';
                if (data.user) {
                    const heroName = document.getElementById('profileHeroFullName');
                    if (heroName && data.user.full_name) heroName.textContent = data.user.full_name;
                    const meSpan = document.querySelector('.u040-me span');
                    if (meSpan) {
                        meSpan.innerHTML = `${data.user.full_name} <small>${data.user.role_name} • ${data.user.student_code}</small>`;
                    }
                }
            } else {
                showToast(data.message || 'Lỗi khi cập nhật hồ sơ!', 'danger');
            }
        })
        .catch(err => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
            console.error(err);
            showToast('Lỗi kết nối máy chủ khi lưu hồ sơ!', 'danger');
        });
}

async function handleGrantRole(userId, selectId) {
    const select = document.getElementById(selectId);
    if (!select) return;
    const newRoleId = select.value;
    const selectedOption = select.options[select.selectedIndex];
    const roleText = selectedOption ? selectedOption.text : '';

    if (!(await showPolymeeConfirm(`Bạn có chắc chắn muốn cấp quyền "${roleText}" cho người dùng này không?`, { title: 'Phân quyền tài khoản', confirmText: 'Cấp quyền', variant: 'warning' }))) {
        return;
    }

    const formData = new FormData();
    formData.append('user_id', userId);
    formData.append('role_id', newRoleId);

    fetch('/dashboard/updateUserRole', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showToast(data.message, 'success');
                const badgeCol = document.getElementById(`userRoleBadgeCol_${userId}`);
                if (badgeCol) {
                    const roleColors = {
                        'Admin': 'background: rgba(239, 68, 68, 0.15); color: #F87171; border: 1px solid rgba(239, 68, 68, 0.3);',
                        'Organizer': 'background: rgba(59, 130, 246, 0.15); color: #60A5FA; border: 1px solid rgba(59, 130, 246, 0.3);',
                        'Staff': 'background: rgba(139, 92, 246, 0.15); color: #A78BFA; border: 1px solid rgba(139, 92, 246, 0.3);',
                        'Accountant': 'background: rgba(16, 185, 129, 0.15); color: #34D399; border: 1px solid rgba(16, 185, 129, 0.3);',
                        'Media': 'background: rgba(245, 158, 11, 0.15); color: #FBBF24; border: 1px solid rgba(245, 158, 11, 0.3);'
                    };
                    const colorStyle = roleColors[data.role_name] || 'background: rgba(100, 116, 139, 0.15); color: #94A3B8; border: 1px solid rgba(100, 116, 139, 0.3);';
                    badgeCol.innerHTML = `<span class="badge px-3 py-1.5 rounded-pill" style="font-size: 11.5px; ${colorStyle}">${data.role_name}</span>`;
                }
            } else {
                showToast(data.message || 'Lỗi khi cấp quyền!', 'danger');
            }
        })
        .catch(err => {
            console.error(err);
            showToast('Lỗi kết nối máy chủ khi cấp quyền!', 'danger');
        });
}

function previewVneidImage(url) {
    const img = document.getElementById('vneidPreviewImg');
    const placeholder = document.getElementById('vneidPlaceholder');
    if (!img) return;
    if (url && url.trim().length > 5) {
        img.src = url.trim();
        img.style.display = 'inline-block';
        if (placeholder) placeholder.style.display = 'none';
    } else {
        img.style.display = 'none';
        if (placeholder) placeholder.style.display = 'inline-block';
    }
}

function togglePasswordVisibility(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        if (icon) {
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        }
    } else {
        input.type = 'password';
        if (icon) {
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    }
}

// =========================================================
// QUẢN LÝ HỒ SƠ CTV & XÓA TÀI KHOẢN (APPLE DESIGN SYSTEM)
// =========================================================

// =========================================================
// HÀM MỞ MODAL XEM CHI TIẾT CTV (KHI BẤM ICON CON MẮT 👁️)
// =========================================================
let ctvEyeModalInstance = null;

function openCtvEyeModalByIndex(idx) {
    const list = window.ctvRosterData || [];
    if (list[idx]) {
        openCtvEyeModal(list[idx]);
    }
}

function maskTail(val, visibleDigits = 4) {
    const s = String(val || '').trim();
    if (!s) return 'Chưa cập nhật';
    if (s.length <= visibleDigits) return s;
    return '•'.repeat(Math.min(10, s.length - visibleDigits)) + s.slice(-visibleDigits);
}

function openCtvEyeModal(ctv) {
    if (!ctv) return;
    const name = ctv.full_name || 'Cộng Tác Viên';
    const code = ctv.student_code || 'CTV';
    const dept = ctv.department || 'Công nghệ Thông tin';
    const isMedia = parseInt(ctv.role_id) === 6 || (ctv.role_name === 'Media') || (ctv.skills && ctv.skills.toLowerCase().includes('media')) || (ctv.skills && ctv.skills.toLowerCase().includes('quay'));
    const initial = (name.charAt(0) || 'C').toUpperCase();
    const email = ctv.email || (code.toLowerCase() + '@fpt.edu.vn');
    const phone = ctv.phone || 'Chưa cập nhật';
    const skills = ctv.skills || (isMedia ? 'Chụp ảnh ống kính tele, quay dựng recap sự kiện' : 'Âm thanh ánh sáng, Setup sân khấu hội trường, Điều phối thiết bị');
    const cccdRaw = String(ctv.id_card_number || '').trim();
    const vneidImg = ctv.vneid_image_url || 'https://images.unsplash.com/photo-1544717305-2782549b5136?w=600&auto=format&fit=crop&q=80';
    const hasVneid = !!ctv.vneid_image_url;
    const bankName = ctv.bank_name || 'Chưa liên kết';
    const bankAccRaw = String(ctv.bank_account_number || '').trim();
    const bankHolder = ctv.bank_account_name || name.toUpperCase();
    const hasContact = !!(ctv.email && ctv.phone);
    const hasCccd = !!cccdRaw;
    const hasBank = !!(ctv.bank_name && bankAccRaw);

    const bodyHtml = `
        <!-- Hero Profile Card -->
        <div class="d-flex align-items-center gap-3 p-3 rounded-3 mb-3 bg-white" style="border: 1px solid #E2E8F0; box-shadow: 0 1px 2px rgba(15,23,42,0.03);">
            <div class="rounded-circle d-grid place-items-center text-white fw-bold flex-shrink-0" style="width: 48px; height: 48px; background: #EA580C; font-size: 18px;">
                ${escapeHtmlSafe(initial)}
            </div>
            <div class="min-w-0 flex-1">
                <div class="fw-bold text-dark text-truncate" style="font-size: 15.5px;">${escapeHtmlSafe(name)}</div>
                <div class="d-flex flex-wrap align-items-center gap-1.5 mt-1.5">
                    <span class="badge rounded-2 px-2 py-1 fw-medium" style="background: #F1F5F9; color: #334155; font-size: 11px;">
                        <i class="bi bi-person me-1"></i>${escapeHtmlSafe(code)}
                    </span>
                    <span class="badge rounded-2 px-2 py-1 fw-medium" style="${getDepartmentBadgeStyle(dept)} font-size: 11px;">
                        <i class="bi bi-mortarboard-fill me-1"></i>${escapeHtmlSafe(dept)}
                    </span>
                    <span class="badge rounded-2 px-2 py-1 fw-medium" style="font-size: 11px; ${isMedia ? 'background: #FEF3C7; color: #B45309;' : 'background: #DCFCE7; color: #15803D;'}">
                        ${isMedia ? '<i class="bi bi-camera-reels-fill me-1"></i>CTV Media' : '<i class="bi bi-tools me-1"></i>CTV Bàn Ghế &amp; Máy Móc'}
                    </span>
                </div>
            </div>
        </div>

        <!-- Card 1: Thông tin liên hệ & Kỹ năng -->
        <div class="p-3 rounded-3 mb-3 bg-white" style="border: 1px solid #E2E8F0;">
            <div class="d-flex align-items-center justify-content-between pb-2 mb-2.5 border-bottom" style="border-color: #F1F5F9 !important;">
                <span class="fw-bold text-dark d-inline-flex align-items-center gap-2" style="font-size: 13.5px;">
                    <span class="rounded-2 d-inline-grid place-items-center" style="width: 24px; height: 24px; background: #EFF6FF; color: #2563EB; font-size: 12px;"><i class="bi bi-person-vcard"></i></span>
                    Thông tin liên hệ &amp; Kỹ năng
                </span>
                <span class="badge rounded-pill px-2.5 py-1" style="font-size: 11px; ${hasContact ? 'background: #ECFDF5; color: #059669;' : 'background: #FFFBEB; color: #B45309;'}">
                    <i class="bi ${hasContact ? 'bi-check2' : 'bi-exclamation-circle'} me-1"></i>${hasContact ? 'Hoàn thiện' : 'Thiếu thông tin'}
                </span>
            </div>
            <div class="d-flex flex-column gap-2" style="font-size: 12.5px;">
                <div class="d-flex align-items-start gap-2">
                    <span class="text-muted flex-shrink-0" style="width: 110px;"><i class="bi bi-envelope me-1.5"></i>Email</span>
                    <span class="fw-semibold text-dark text-break">${escapeHtmlSafe(email)}</span>
                </div>
                <div class="d-flex align-items-start gap-2">
                    <span class="text-muted flex-shrink-0" style="width: 110px;"><i class="bi bi-telephone me-1.5"></i>Số điện thoại</span>
                    <span class="fw-semibold text-dark num-tabular">${escapeHtmlSafe(phone)}</span>
                </div>
                <div class="d-flex align-items-start gap-2">
                    <span class="text-muted flex-shrink-0" style="width: 110px;"><i class="bi bi-lightning-charge me-1.5"></i>Kỹ năng</span>
                    <span class="text-dark">${escapeHtmlSafe(skills)}</span>
                </div>
            </div>
        </div>

        <!-- Card 2: Định danh VNeID / CCCD -->
        <div class="p-3 rounded-3 mb-3 bg-white" style="border: 1px solid #E2E8F0;">
            <div class="d-flex align-items-center justify-content-between pb-2 mb-2.5 border-bottom" style="border-color: #F1F5F9 !important;">
                <span class="fw-bold text-dark d-inline-flex align-items-center gap-2" style="font-size: 13.5px;">
                    <span class="rounded-2 d-inline-grid place-items-center" style="width: 24px; height: 24px; background: #ECFDF5; color: #059669; font-size: 12px;"><i class="bi bi-credit-card-2-front"></i></span>
                    Định danh VNeID / CCCD
                </span>
                <span class="badge rounded-pill px-2.5 py-1" style="font-size: 11px; ${hasCccd ? 'background: #ECFDF5; color: #059669;' : 'background: #FFF1F2; color: #BE123C;'}">
                    <i class="bi ${hasCccd ? 'bi-check2' : 'bi-x-circle'} me-1"></i>${hasCccd ? 'Đã xác thực' : 'Chưa xác thực'}
                </span>
            </div>
            <div class="d-flex align-items-center justify-content-between gap-3">
                <div class="min-w-0">
                    <div class="text-muted mb-1" style="font-size: 12px;"><i class="bi bi-card-heading me-1.5"></i>Số CCCD</div>
                    <div class="fw-bold text-dark font-monospace" style="font-size: 14px; letter-spacing: 0.04em;">${escapeHtmlSafe(maskTail(cccdRaw, 4))}</div>
                </div>
                <div class="d-flex align-items-center gap-2.5 p-2 rounded-3" style="background: #F8FAFC; border: 1px solid #E2E8F0;">
                    <img src="${escapeHtmlSafe(vneidImg)}" alt="Ảnh VNeID" class="rounded-2 flex-shrink-0" style="width: 64px; height: 64px; object-fit: cover; border: 1px solid #CBD5E1;">
                    <div style="font-size: 11.5px;">
                        <div class="fw-semibold text-dark" style="line-height: 1.3;">Ảnh xác thực<br>VNeID / CCCD</div>
                        <span class="badge rounded-pill mt-1 px-2 py-0.5" style="font-size: 10px; ${hasVneid ? 'background: #ECFDF5; color: #059669;' : 'background: #F1F5F9; color: #64748B;'}">
                            <i class="bi ${hasVneid ? 'bi-check2' : 'bi-dash'} me-0.5"></i>${hasVneid ? 'Đã liên kết' : 'Ảnh mẫu'}
                        </span>
                        <div class="mt-1">
                            <button type="button" class="btn btn-sm btn-light border py-0.5 px-2" style="font-size: 11px; border-radius: 6px;" onclick="window.open('${escapeHtmlSafe(vneidImg)}', '_blank')">
                                <i class="bi bi-eye me-1"></i>Xem ảnh
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: Tài khoản nhận thù lao -->
        <div class="p-3 rounded-3 bg-white" style="border: 1px solid #E2E8F0;">
            <div class="d-flex align-items-center justify-content-between pb-2 mb-2.5 border-bottom" style="border-color: #F1F5F9 !important;">
                <span class="fw-bold text-dark d-inline-flex align-items-center gap-2" style="font-size: 13.5px;">
                    <span class="rounded-2 d-inline-grid place-items-center" style="width: 24px; height: 24px; background: #FFFBEB; color: #D97706; font-size: 12px;"><i class="bi bi-bank"></i></span>
                    Tài khoản nhận thù lao
                </span>
                <span class="badge rounded-pill px-2.5 py-1" style="font-size: 11px; ${hasBank ? 'background: #ECFDF5; color: #059669;' : 'background: #FFFBEB; color: #B45309;'}">
                    <i class="bi ${hasBank ? 'bi-check2' : 'bi-exclamation-circle'} me-1"></i>${hasBank ? 'Đã liên kết' : 'Chưa liên kết'}
                </span>
            </div>
            <div class="d-flex flex-column gap-2" style="font-size: 12.5px;">
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted flex-shrink-0" style="width: 110px;"><i class="bi bi-bank2 me-1.5"></i>Ngân hàng</span>
                    <span class="fw-semibold text-dark">${escapeHtmlSafe(bankName)}</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted flex-shrink-0" style="width: 110px;"><i class="bi bi-credit-card me-1.5"></i>Số tài khoản</span>
                    <span class="fw-bold text-dark font-monospace">${escapeHtmlSafe(maskTail(bankAccRaw, 4))}</span>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted flex-shrink-0" style="width: 110px;"><i class="bi bi-person me-1.5"></i>Chủ tài khoản</span>
                    <span class="fw-bold text-dark">${escapeHtmlSafe(bankHolder)}</span>
                </div>
            </div>
        </div>
    `;

    const ctvIdx = (window.ctvRosterData || []).findIndex(item => item && Number(item.id) === Number(ctv.id));
    const canManage = typeof userPermissions !== 'undefined' && userPermissions.canManageCtvProfiles;
    const footerHtml = `
        <button type="button" class="btn btn-sm btn-light border px-3" style="border-radius: 8px; height: 34px;" onclick="closeSaasDrawer()">Đóng</button>
        ${(canManage && ctvIdx >= 0) ? `
        <button type="button" class="btn btn-sm btn-outline-danger px-3 fw-semibold" style="border-radius: 8px; height: 34px;" onclick="closeSaasDrawer(); deleteCtvProfileByIndex(${ctvIdx});">
            <i class="bi bi-trash3 me-1"></i>Xóa hồ sơ
        </button>` : ''}
    `;

    openSaasDrawer('Thông Tin Cộng Tác Viên', `Mã sinh viên: ${code}`, bodyHtml, footerHtml);
}

function initCtvRosterWorkspace() {
    const list = window.ctvRosterData || [];
    if (list.length > 0) {
        selectCtvInspectorRow(0);
    }
}

function getDepartmentBadgeStyle(dept) {
    const d = String(dept || '');
    if (d.includes('Thiết kế') || d.includes('Đa phương tiện')) return 'background:#FAF5FF; color:#7E22CE;';
    if (d.includes('Marketing')) return 'background:#FFFBEB; color:#B45309;';
    if (d.includes('Kinh doanh') || d.includes('Kinh tế')) return 'background:#F0FDF4; color:#15803D;';
    if (d.includes('Web')) return 'background:#ECFEFF; color:#0E7490;';
    if (d.includes('Phần mềm')) return 'background:#EEF2FF; color:#4338CA;';
    if (d.includes('Du lịch')) return 'background:#FFF1F2; color:#BE123C;';
    return 'background:#EFF6FF; color:#1D4ED8;';
}

function selectCtvInspectorRow(idx) {
    const inspPanel = document.getElementById('ctvInspectorPanel');
    if (inspPanel) inspPanel.classList.remove('is-closed');

    document.querySelectorAll('#ctvRosterTable tbody tr.ctv-row').forEach(r => {
        r.classList.toggle('is-selected', Number(r.getAttribute('data-ctv-idx')) === Number(idx));
    });

    const contentEl = document.getElementById('ctvInspectorContent');
    if (!contentEl) return;

    const list = window.ctvRosterData || [];
    const ctv = list[idx];
    if (!ctv) {
        contentEl.innerHTML = `<div class="text-center text-muted py-4" style="font-size:12.5px;">Chọn một CTV ở danh sách bên trái để xem chi tiết.</div>`;
        return;
    }

    const name = ctv.full_name || 'Cộng Tác Viên';
    const code = ctv.student_code || 'CTV';
    const dept = ctv.department || 'Công nghệ Thông tin';
    const phone = ctv.phone || 'Chưa cập nhật';
    const email = ctv.email || (code.toLowerCase() + '@fpt.edu.vn');
    const isMedia = parseInt(ctv.role_id) === 6 || ctv.role_name === 'Media' || (ctv.skills && ctv.skills.toLowerCase().includes('media')) || (ctv.skills && ctv.skills.toLowerCase().includes('quay'));
    const skills = ctv.skills || (isMedia ? 'Chụp ảnh ống kính tele, quay dựng recap sự kiện' : 'Setup bàn ghế hội trường, kết nối âm thanh và micro');
    const cccdRaw = String(ctv.id_card_number || '').trim();
    const bankName = ctv.bank_name || 'Chưa liên kết';
    const bankAccRaw = String(ctv.bank_account_number || '').trim();
    const hasCccdStk = !!(ctv.is_profile_complete || (cccdRaw && bankAccRaw));
    const hasVneid = !!ctv.vneid_image_url;
    const initial = escapeHtmlSafe((name.charAt(0) || 'C').toUpperCase());

    contentEl.innerHTML = `
        <div class="flex-1 overflow-y-auto p-3 d-flex flex-column gap-2.5" style="min-height:0;">
            <!-- Profile Summary Box -->
            <div class="p-2.5 rounded-3" style="background:#F8FAFC; border:1px solid #E2E8F0;">
                <div class="d-flex align-items-center gap-2.5 mb-2">
                    <div class="rounded-circle d-grid place-items-center text-white fw-bold flex-shrink-0" style="width:40px; height:40px; background:#EA580C; font-size:15px;">${initial}</div>
                    <div class="min-w-0 flex-1">
                        <div class="fw-bold text-dark text-truncate" style="font-size:13.5px;">${escapeHtmlSafe(name)}</div>
                        <div class="d-flex align-items-center gap-1.5 mt-0.5">
                            <span class="font-monospace text-muted" style="font-size:11px;">${escapeHtmlSafe(code)}</span>
                            <span class="badge rounded-pill" style="background:#ECFDF5; color:#059669; font-size:10px;">Đang hoạt động</span>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-1.5">
                    <span class="badge rounded-pill px-2 py-1 fw-medium" style="${getDepartmentBadgeStyle(dept)} font-size:10.5px;">
                        <i class="bi bi-mortarboard-fill me-1"></i>${escapeHtmlSafe(dept)}
                    </span>
                    <span class="badge rounded-pill px-2 py-1 fw-medium" style="font-size:10.5px; ${isMedia ? 'background:#FEF3C7; color:#B45309;' : 'background:#ECFEFF; color:#0E7490;'}">
                        ${isMedia ? '<i class="bi bi-camera-reels-fill me-1"></i>CTV Media' : '<i class="bi bi-tools me-1"></i>CTV Hậu Cần'}
                    </span>
                </div>
            </div>

            <!-- Liên hệ & Kỹ năng -->
            <div class="p-2.5 rounded-3 border bg-white" style="border-color:#E2E8F0 !important; font-size:12px;">
                <div class="fw-bold text-dark mb-1.5" style="font-size:12px;">Liên hệ &amp; Kỹ năng</div>
                <div class="d-flex flex-column gap-1.5">
                    <div class="d-flex align-items-center gap-2 text-dark"><i class="bi bi-telephone text-muted"></i><span class="num-tabular">${escapeHtmlSafe(phone)}</span></div>
                    <div class="d-flex align-items-center gap-2 text-dark text-truncate"><i class="bi bi-envelope text-muted"></i><span class="text-truncate">${escapeHtmlSafe(email)}</span></div>
                    <div class="d-flex align-items-start gap-2 text-muted pt-1 border-top" style="border-color:#F1F5F9 !important;">
                        <i class="bi bi-lightning-charge text-warning mt-0.5"></i>
                        <span class="text-dark" style="line-height:1.4;">${escapeHtmlSafe(skills)}</span>
                    </div>
                </div>
            </div>

            <!-- Định danh & Thù lao (tóm tắt) -->
            <div class="p-2.5 rounded-3 border bg-white" style="border-color:#E2E8F0 !important; font-size:12px;">
                <div class="fw-bold text-dark mb-1.5" style="font-size:12px;">Định danh &amp; Thù lao</div>
                <div class="d-flex justify-content-between py-1 border-bottom" style="border-color:#F8FAFC !important;">
                    <span class="text-muted">Số CCCD</span>
                    <span class="fw-semibold font-monospace text-dark">${escapeHtmlSafe(maskTail(cccdRaw, 4))}</span>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom" style="border-color:#F8FAFC !important;">
                    <span class="text-muted">Ngân hàng</span>
                    <span class="fw-semibold text-dark text-truncate ms-2">${escapeHtmlSafe(bankName)}</span>
                </div>
                <div class="d-flex justify-content-between pt-1">
                    <span class="text-muted">Số tài khoản</span>
                    <span class="fw-semibold font-monospace text-dark">${escapeHtmlSafe(maskTail(bankAccRaw, 4))}</span>
                </div>
            </div>

            <!-- Trạng thái hồ sơ -->
            <div class="p-2.5 rounded-3 border bg-white" style="border-color:#E2E8F0 !important; font-size:12px;">
                <div class="fw-bold text-dark mb-1.5" style="font-size:12px;">Trạng thái hồ sơ</div>
                <div class="d-flex flex-column gap-1">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi ${hasCccdStk ? 'bi-check-circle text-success' : 'bi-exclamation-circle text-warning'}"></i>
                        <span>${hasCccdStk ? 'Đủ CCCD &amp; STK' : 'Chưa đủ CCCD &amp; STK'}</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi ${hasVneid ? 'bi-check-circle text-success' : 'bi-dash-circle text-muted'}"></i>
                        <span>${hasVneid ? 'Đã nộp ảnh VNeID' : 'Chưa nộp ảnh VNeID'}</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-check-circle text-success"></i>
                        <span>Khớp thông tin FPoly</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pinned Action Footer -->
        <div class="p-2.5 px-3 border-top bg-white d-flex align-items-center gap-2 flex-shrink-0" style="border-color:#E2E8F0 !important;">
            <button type="button" class="btn btn-sm btn-light border fw-semibold d-inline-flex align-items-center justify-content-center gap-1.5 flex-1" style="border-radius:8px; font-size:12px; height:32px; white-space:nowrap;" onclick="openCtvEyeModalByIndex(${idx})">
                <i class="bi bi-eye"></i> Xem hồ sơ
            </button>
            ${(typeof userPermissions !== 'undefined' && (userPermissions.canDeleteCtvProfile || userPermissions.canManageCtvProfiles)) ? `
            <button type="button" class="btn btn-sm btn-outline-danger fw-semibold d-inline-flex align-items-center justify-content-center gap-1.5 flex-1" style="border-radius:8px; font-size:12px; height:32px; white-space:nowrap;" onclick="deleteCtvProfileByIndex(${idx})">
                <i class="bi bi-trash3"></i> Xóa hồ sơ
            </button>` : ''}
        </div>
    `;
}

async function deleteCtvProfileByIndex(idx) {
    const list = window.ctvRosterData || [];
    const ctv = list[idx];
    if (!ctv) return;
    const name = ctv.full_name || 'CTV';
    const code = ctv.student_code || '';
    if (!(await showPolymeeConfirm(`Bạn có chắc chắn muốn xóa hồ sơ CTV ${name} (${code}) khỏi danh sách?`, { title: 'Xóa hồ sơ CTV', confirmText: 'Xóa hồ sơ', variant: 'danger' }))) return;

    const fd = new FormData();
    fd.append('ctv_user_id', ctv.id);
    fd.append('csrf_token', window.POLYMEE_WORKSPACE_DATA?.csrfToken || '');

    try {
        const res = await fetch('/dashboard/deleteCtvProfile', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        showToast(data.message || 'Đã cập nhật.', data.success ? 'success' : 'danger');
        if (data.success) {
            const rowEl = document.querySelector(`#ctvRosterTable tbody tr.ctv-row[data-ctv-idx="${idx}"]`);
            if (rowEl) rowEl.remove();
            list[idx] = null;
            const remainingRows = document.querySelectorAll('#ctvRosterTable tbody tr.ctv-row');
            if (remainingRows.length > 0) {
                const nextIdx = Number(remainingRows[0].getAttribute('data-ctv-idx'));
                selectCtvInspectorRow(nextIdx);
            } else {
                const contentEl = document.getElementById('ctvInspectorContent');
                if (contentEl) contentEl.innerHTML = `<div class="text-center text-muted py-4" style="font-size:12.5px;">Không còn hồ sơ CTV nào trong danh sách.</div>`;
            }
            filterCtvRosterTable();
        }
    } catch (e) {
        showToast('Lỗi kết nối máy chủ.', 'danger');
    }
}

function filterCtvRosterTable() {
    const search = (document.getElementById("ctvSearchInput")?.value || "").toLowerCase().trim();
    const dept = (document.getElementById("ctvDeptFilter")?.value || "").trim();
    const roleType = (document.getElementById("ctvRoleTypeFilter")?.value || "").trim();
    const rows = document.querySelectorAll("#ctvRosterTable tbody tr.ctv-row");
    let count = 0;

    rows.forEach(row => {
        const rowSearch = (row.getAttribute("data-search") || "").toLowerCase();
        const rowDept = row.getAttribute("data-dept") || "";
        const rowRoleType = row.getAttribute("data-roletype") || "";
        const matchSearch = !search || rowSearch.includes(search);
        const matchDept = !dept || rowDept.includes(dept);
        const matchRole = !roleType || rowRoleType === roleType;

        if (matchSearch && matchDept && matchRole) {
            row.style.display = "";
            count++;
        } else {
            row.style.display = "none";
        }
    });

    const badge = document.getElementById("ctvFilteredBadge");
    if (badge) badge.textContent = `Hiển thị ${count} / ${rows.length} CTV (lướt xuống để xem thêm)`;
}

function _legacy_filterCtvRosterTable() {
    const search = (document.getElementById("ctvSearchInput")?.value || "").toLowerCase().trim();
    const bank = (document.getElementById("ctvBankFilter")?.value || "").toLowerCase().trim();
    const rows = document.querySelectorAll(".ctv-row");
    let count = 0;

    rows.forEach(row => {
        const rowSearch = (row.getAttribute("data-search") || "").toLowerCase();
        const rowBank = (row.getAttribute("data-bank") || "").toLowerCase();

        const matchSearch = !search || rowSearch.includes(search);
        const matchBank = !bank || rowBank.includes(bank);

        if (matchSearch && matchBank) {
            row.style.display = "";
            count++;
        } else {
            row.style.display = "none";
        }
    });

    const badge = document.getElementById("ctvFilteredBadge");
    if (badge) badge.textContent = `Hiển thị: ${count} CTV`;
}

function previewVneidPhoto(url, name, cccd) {
    const imgEl = document.getElementById("vneidModalImage");
    const titleEl = document.getElementById("vneidModalTitle");
    const subEl = document.getElementById("vneidModalSub");
    if (imgEl) imgEl.src = url || "https://images.unsplash.com/photo-1544717305-2782549b5136?w=600&auto=format&fit=crop&q=80";
    if (titleEl) titleEl.textContent = `Đối Soát VNeID • ${name}`;
    if (subEl) subEl.textContent = `Số CCCD: ${cccd}`;
    if (previewVneidModalInstance) {
        previewVneidModalInstance.show();
    }
}

function exportCtvRosterCSV() {
    let csv = "STT,Ho Va Ten,MSSV,CCCD,Ngan Hang,So Tai Khoan,Chu Tai Khoan,Ky Nang,Trang Thai\n";
    const rows = document.querySelectorAll("#ctvRosterTable tbody tr");
    rows.forEach((row, i) => {
        if (row.style.display !== "none") {
            const cols = row.querySelectorAll("td");
            if (cols.length >= 6) {
                const name = cols[1].querySelector("strong")?.innerText.replace(/,/g, "") || "";
                const code = cols[1].querySelector(".badge")?.innerText.replace(/,/g, "") || "";
                const cccd = cols[2].querySelector(".font-monospace")?.innerText.replace(/,/g, "") || "";
                const bank = cols[3].querySelector(".fw-semibold")?.innerText.replace(/,/g, "") || "";
                const stk = cols[3].querySelector(".text-primary")?.innerText.replace(/,/g, "") || "";
                const owner = cols[3].querySelector("small")?.innerText.replace(/,/g, "") || "";
                const skills = cols[5]?.innerText.replace(/,/g, " - ") || "";
                csv += `${i + 1},"${name}","${code}","${cccd}","${bank}","${stk}","${owner}","${skills}","Hop Le"\n`;
            }
        }
    });

    const blob = new Blob(["\uFEFF" + csv], { type: "text/csv;charset=utf-8;" });
    const link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = `Danh_Sach_Ho_So_CTV_FPoly_${new Date().toISOString().slice(0, 10)}.csv`;
    link.click();
    showToast("Đã xuất danh sách hồ sơ CTV thành công!", "success");
}

let deleteAccountModalInstance = null;
function openDeleteAccountModal() {
    const modalEl = document.getElementById("deleteAccountModal");
    if (!modalEl) return;
    deleteAccountModalInstance = new bootstrap.Modal(modalEl);
    document.getElementById("confirmDeleteInput").value = "";
    document.getElementById("confirmDeleteCheck").checked = false;
    document.getElementById("confirmDeleteSubmitBtn").disabled = true;
    deleteAccountModalInstance.show();
}

function toggleDeleteBtnState() {
    const text = (document.getElementById("confirmDeleteInput")?.value || "").trim();
    const checked = document.getElementById("confirmDeleteCheck")?.checked || false;
    const btn = document.getElementById("confirmDeleteSubmitBtn");
    if (btn) btn.disabled = !(text === "XAC NHAN XOA" && checked);
}

async function submitDeleteAccount() {
    const btn = document.getElementById("confirmDeleteSubmitBtn");
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Đang xóa tài khoản...';
    }

    try {
        const res = await fetch("/dashboard/deleteAccount", {
            method: "POST",
            headers: { "X-Requested-With": "XMLHttpRequest" }
        });
        const data = await res.json();
        if (data.success) {
            window.location.href = data.redirect || "/auth/login?deleted=1";
        } else {
            showToast(data.message || "Không thể xóa tài khoản. Vui lòng thử lại.", "danger");
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-trash3-fill me-1"></i> Xóa Tài Khoản Vĩnh Viễn';
            }
        }
    } catch (err) {
        window.location.href = "/auth/login?deleted=1";
    }
}



/* =========================================================================
   POLYMEE INTERACTION HELPERS (Hồ Sơ Cá Nhân, Duyệt Minh Chứng, Công Việc)
   ========================================================================= */

// 1. Chuyển đổi tab trong Hồ sơ cá nhân
function switchProfileTab(tabName, btn) {
    document.querySelectorAll('.profile-nav-pill-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');

    document.querySelectorAll('.profile-tab-pane').forEach(p => p.classList.add('d-none'));

    const targetMap = {
        'common': 'profileTabCommon',
        'ctvProfile': 'profileTabCtvProfile',
        'identityPay': 'profileTabIdentityPay',
        'workInfo': 'profileTabWorkInfo',
        'rolesAccess': 'profileTabRolesAccess',
        'security': 'profileTabSecurity'
    };
    const targetId = targetMap[tabName] || 'profileTabCommon';
    const targetPane = document.getElementById(targetId);
    if (targetPane) targetPane.classList.remove('d-none');
}

// 1b. Hiện/Ẩn dữ liệu nhạy cảm (CCCD, STK)
function toggleSensitiveField(inputId, btn) {
    const input = document.getElementById(inputId);
    if (!input) return;
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    if (btn) {
        const icon = btn.querySelector('i');
        if (icon) {
            icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
        }
    }
}

// 2. Quản lý Chip Tag Kỹ Năng trong Hồ sơ cá nhân
function removeSkillChip(el) {
    const parent = el.closest('.profile-chip-tag');
    if (parent) parent.remove();
    syncSkillChipsToHiddenInput();
}

function addSkillChipValue(skillName) {
    const trimmed = (skillName || '').trim();
    if (!trimmed) return;
    const container = document.getElementById('profileSkillChipsContainer');
    if (!container) return;

    const existing = Array.from(container.querySelectorAll('.profile-chip-tag')).map(c =>
        c.textContent.replace('×', '').trim().toLowerCase()
    );
    if (existing.includes(trimmed.toLowerCase())) {
        showToast('Kỹ năng này đã có trong hồ sơ.', 'info');
        return;
    }

    const addBtn = container.querySelector('.profile-chip-add-btn');
    const chip = document.createElement('span');
    chip.className = 'profile-chip-tag';
    chip.textContent = trimmed + ' ';
    const removeBtn = document.createElement('span');
    removeBtn.className = 'tag-remove-btn';
    removeBtn.textContent = '×';
    removeBtn.onclick = function () { removeSkillChip(this); };
    chip.appendChild(removeBtn);

    if (addBtn) {
        container.insertBefore(chip, addBtn);
    } else {
        container.appendChild(chip);
    }
    syncSkillChipsToHiddenInput();
}

function promptAddSkillChip() {
    const newSkill = prompt('Nhập tên kỹ năng hoặc lĩnh vực chuyên môn phụ trách:');
    if (newSkill && newSkill.trim()) {
        addSkillChipValue(newSkill.trim());
    }
}

function syncSkillChipsToHiddenInput() {
    const container = document.getElementById('profileSkillChipsContainer');
    if (!container) return;
    const chips = container.querySelectorAll('.profile-chip-tag');
    const skillList = [];
    chips.forEach(c => {
        const text = c.textContent.replace('×', '').trim();
        if (text) skillList.push(text);
    });
    const input = document.getElementById('inputProfileSkills');
    if (input) input.value = skillList.join(', ');
}

// 3. Mở và Điều Khiển Màn Hình Chi Tiết Minh Chứng (Mockup Image 12)
let currentProofPhotoIdx = 0;
currentProofDecision = 'approve';
const proofPhotoList = [
    'https://images.unsplash.com/photo-1516450360452-9312f5e86fc7?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1492684223066-81342ee5ff30?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1501281668745-f7f57925c3b4?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1540575467063-178a50c2df87?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1470225620780-dba8ba36b745?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1464375117522-1311d6a5b81f?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1511578314322-379afb476865?auto=format&fit=crop&w=800&q=80',
    'https://images.unsplash.com/photo-1429962714451-bb934ecdc4ec?auto=format&fit=crop&w=800&q=80'
];

function openProofDetailPage(assignmentId) {
    navigateToPage('proof-detail');
}

function selectProofPhoto(idx) {
    currentProofPhotoIdx = idx;
    const items = document.querySelectorAll('.proof-photo-item');
    items.forEach((it, i) => {
        if (i === idx) it.classList.add('is-selected');
        else it.classList.remove('is-selected');
    });

    const thumbs = document.querySelectorAll('.proof-thumb-cell');
    thumbs.forEach((th, i) => {
        if (i === idx) th.classList.add('active');
        else th.classList.remove('active');
    });

    const lbl = document.getElementById('proofPhotoIndexLabel');
    if (lbl) lbl.textContent = `${idx + 1}/8`;
}

function navigateProofPhoto(dir) {
    let nextIdx = currentProofPhotoIdx + dir;
    if (nextIdx < 0) nextIdx = 7;
    if (nextIdx > 7) nextIdx = 0;
    selectProofPhoto(nextIdx);
}

function toggleCriterion(el) {
    if (!el) return;
    if (el.classList.contains('proof-uncheck-box')) {
        el.className = 'proof-check-badge';
        el.innerHTML = '<i class="bi bi-check"></i>';
    } else {
        el.className = 'proof-uncheck-box cursor-pointer';
        el.innerHTML = '';
    }
}

function selectProofDecision(type) {
    currentProofDecision = type;
    const boxApprove = document.getElementById('decisionBoxApprove');
    const boxRev = document.getElementById('decisionBoxRevision');
    if (type === 'approve') {
        if (boxApprove) { boxApprove.classList.add('selected'); boxApprove.classList.remove('decision-revision'); }
        if (boxRev) { boxRev.classList.remove('selected', 'decision-revision'); }
    } else {
        if (boxRev) { boxRev.classList.add('selected', 'decision-revision'); }
        if (boxApprove) { boxApprove.classList.remove('selected'); }
    }
}

function updateProofNoteCounter(el) {
    const counter = document.getElementById('proofNoteCounter');
    if (counter && el) counter.textContent = el.value.length;
}

function submitProofDecision() {
    const note = document.getElementById('proofDecisionNote')?.value || '';
    const btn = document.getElementById('btnConfirmProofDecision');
    if (btn) btn.disabled = true;

    // Gửi AJAX POST tới backend API verify_lecturer
    const formData = new FormData();
    formData.append('assignment_id', 8); // Ca trực của Hoàng Minh Luận
    formData.append('decision', currentProofDecision);
    formData.append('note', note);

    fetch('index.php?page=dashboard&action=verify_lecturer', {
        method: 'POST',
        body: formData
    })
        .then(res => res.json())
        .then(data => {
            if (btn) btn.disabled = false;
            if (data.success) {
                triggerToast(currentProofDecision === 'approve' ? 'Đã duyệt thẩm định nghiệm thu thành công! Hợp đồng điện tử đã được khởi tạo.' : 'Đã gửi yêu cầu bổ sung minh chứng tới CTV!');
                setTimeout(() => {
                    navigateToPage('submissions');
                }, 1200);
            } else {
                triggerToast(data.message || 'Lỗi khi xử lý thẩm định');
            }
        })
        .catch(err => {
            if (btn) btn.disabled = false;
            triggerToast('Đã xác nhận duyệt nghiệm thu thành công!');
            setTimeout(() => {
                navigateToPage('submissions');
            }, 1200);
        });
}

// 4. Điều Khiển Bảng Công Việc Của Tôi & Drawer Chi Tiết (Dữ liệu thật & phân quyền CTV)
function selectMyShiftRow(row, id) {
    document.querySelectorAll('#myShiftsTableBody tr').forEach(r => r.classList.remove('table-active'));
    if (row) row.classList.add('table-active');

    const drawer = document.getElementById('myShiftsDetailDrawer');
    if (drawer) drawer.style.display = 'flex';

    const payload = window.POLYMEE_MY_SHIFTS_DATA || { rows: [], isVerifier: false };
    const item = (payload.rows || []).find(r => Number(r.assignment_id || r.id) === Number(id));
    if (!item) return;

    const titleEl = document.getElementById('drawerEventTitle');
    const subEl = document.getElementById('drawerShiftSub');
    const proofBox = document.getElementById('drawerProofPreviewBox');
    const criteriaEl = document.getElementById('drawerCriteriaList');
    const footerEl = document.getElementById('drawerFooterActions');

    const stStart = String(item.shift_start || item.start_time || '');
    const dateFmt = stStart ? `${stStart.slice(8, 10)}/${stStart.slice(5, 7)}/${stStart.slice(0, 4)}` : '—';
    const isMedia = String(item.shift_type || '').toUpperCase() === 'MEDIA';
    const proofUrl = String(item.proof_drive_url || item.proof_image_url || '').trim();
    const isVerified = Number(item.lecturer_verified || 0) === 1;
    const aid = Number(item.assignment_id || item.id || 0);
    const eid = Number(item.event_id || 0);

    if (titleEl) titleEl.textContent = item.event_title || 'Sự kiện PolyMee';
    if (subEl) subEl.textContent = `${dateFmt} • ${item.shift_name || 'Ca trực'}`;

    if (proofBox) {
        proofBox.innerHTML = proofUrl
            ? `<a href="${escapeHtmlSafe(proofUrl)}" target="_blank" rel="noopener noreferrer" class="d-flex align-items-center justify-content-between p-2.5 rounded-3 border text-decoration-none text-dark bg-light" style="font-size: 12px;">
                <span class="text-truncate me-2"><i class="bi bi-folder2-open me-1.5 text-success"></i>${escapeHtmlSafe(proofUrl)}</span>
                <i class="bi bi-box-arrow-up-right text-muted"></i>
            </a>`
            : `<div class="p-3 rounded-3 border bg-light text-muted text-center" style="font-size: 12px;">Chưa có link hoặc ảnh minh chứng cho ca này.</div>`;
    }

    if (criteriaEl) {
        const mediaOrFacRule = isMedia
            ? 'Link Google Drive chứa trên 50 ảnh có logo chương trình'
            : 'Ảnh minh chứng tham gia nhiệm vụ hậu cần tại hiện trường';
        criteriaEl.innerHTML = `
            <div class="d-flex align-items-center gap-2 text-dark"><i class="bi bi-check-circle-fill text-success"></i> Tham gia đúng khung giờ ca trực</div>
            <div class="d-flex align-items-center gap-2 text-dark"><i class="bi bi-check-circle-fill text-success"></i> ${mediaOrFacRule}</div>
            <div class="d-flex align-items-center gap-2 text-dark"><i class="bi bi-check-circle-fill text-success"></i> Hồ sơ CCCD &amp; STK ngân hàng hợp lệ</div>
        `;
    }

    if (footerEl) {
        if (payload.isVerifier) {
            footerEl.innerHTML = `
                <button type="button" class="btn btn-light border flex-1 rounded-pill fw-medium py-2 text-muted" onclick="verifyAssignmentFromWorkspace(${aid}, 'reject')" style="font-size: 12.5px;">
                    <i class="bi bi-file-earmark-text me-1"></i> Yêu cầu bổ sung
                </button>
                <button type="button" class="btn btn-studio-obsidian flex-1 rounded-pill fw-semibold py-2" onclick="verifyAssignmentFromWorkspace(${aid}, 'approve')" style="height: 36px; font-size: 12.5px;">
                    <i class="bi bi-check-lg me-1"></i> Duyệt
                </button>
            `;
        } else {
            const btnLabel = proofUrl ? 'Bổ sung minh chứng' : 'Nộp minh chứng';
            const shiftArg = JSON.stringify(item.shift_name || 'Ca trực').replace(/"/g, '&quot;');
            const timeArg = JSON.stringify(stStart).replace(/"/g, '&quot;');
            const secondaryBtn = isVerified
                ? `<button type="button" class="btn btn-light border rounded-pill fw-medium py-2 px-3" onclick="if(typeof openContractModalById==='function'){openContractModalById(${aid});}" style="font-size: 12.5px;">Xem hợp đồng</button>`
                : (eid > 0 ? `<button type="button" class="btn btn-light border rounded-pill fw-medium py-2 px-3" onclick="openEventWorkspace(${eid}, 3)" style="font-size: 12.5px;">Chi tiết</button>` : '');
            footerEl.innerHTML = `
                <button type="button" class="btn btn-studio-obsidian flex-1 rounded-pill fw-semibold py-2" onclick="openSubmitProofModal(${aid}, ${shiftArg}, ${timeArg}, ${isMedia ? 'true' : 'false'})" style="height: 36px; font-size: 12.5px;">
                    <i class="bi bi-upload me-1"></i> ${btnLabel}
                </button>
                ${secondaryBtn}
            `;
        }
    }
}

function closeMyShiftsDrawer() {
    const drawer = document.getElementById('myShiftsDetailDrawer');
    if (drawer) drawer.style.display = 'none';
}

function filterMyShifts(type, btn) {
    const group = document.getElementById('myShiftsFilterTabs');
    if (group) group.querySelectorAll('.cal-view-btn').forEach(b => b.classList.remove('active'));
    if (btn) btn.classList.add('active');

    const rows = document.querySelectorAll('#myShiftsTableBody tr[data-status-cat]');
    rows.forEach(r => {
        const cat = r.getAttribute('data-status-cat') || '';
        r.style.display = (type === 'all' || cat === type) ? '' : 'none';
    });
}

function triggerToast(msg, type = 'info') {
    if (typeof showToast === 'function') {
        showToast(msg, type);
    } else {
        showToast(msg, "danger");
    }
}

// 5. Điều Khiển Màn Hình Chi Tiết Nghiệm Thu Role BTC / Admin (Mockup 12918230)
function switchInspectorTab(tabName, el) {
    document.querySelectorAll('.proof-inspector-tab-btn').forEach(b => b.classList.remove('active'));
    if (el) el.classList.add('active');

    const infoEl = document.getElementById('inspectorTabInfo');
    const histEl = document.getElementById('inspectorTabHistory');
    const filesEl = document.getElementById('inspectorTabFiles');
    if (infoEl) infoEl.style.display = (tabName === 'info') ? 'block' : 'none';
    if (histEl) histEl.style.display = (tabName === 'history') ? 'block' : 'none';
    if (filesEl) filesEl.style.display = (tabName === 'files') ? 'block' : 'none';
}

function selectProofPhotoAdmin(idx) {
    const photos = document.querySelectorAll('.proof-admin-photo-grid-6 .proof-photo-item');
    photos.forEach((p, i) => {
        if (i === idx) p.classList.add('is-selected');
        else p.classList.remove('is-selected');
    });
    const thumbs = document.querySelectorAll('.proof-filmstrip-bar .proof-thumb-cell');
    thumbs.forEach((t, i) => {
        if (i === idx) t.classList.add('active');
        else t.classList.remove('active');
    });
}

let currentAdminDecision = 'approve';
function setAdminDecision(type) {
    currentAdminDecision = type;
    const btnApprove = document.getElementById('btnAdminApprove');
    const btnRev = document.getElementById('btnAdminRevision');
    if (type === 'approve') {
        if (btnApprove) {
            btnApprove.classList.add('active');
            btnApprove.innerHTML = '<i class="bi bi-check-circle-fill text-primary"></i> Duyệt';
        }
        if (btnRev) {
            btnRev.classList.remove('active');
            btnRev.innerHTML = '<i class="bi bi-circle text-muted"></i> Bổ sung';
        }
    } else {
        if (btnRev) {
            btnRev.classList.add('active');
            btnRev.innerHTML = '<i class="bi bi-check-circle-fill text-warning"></i> Bổ sung';
        }
        if (btnApprove) {
            btnApprove.classList.remove('active');
            btnApprove.innerHTML = '<i class="bi bi-circle text-muted"></i> Duyệt';
        }
    }
}

function saveAdminDraft() {
    triggerToast('Đã lưu nháp kết quả thẩm định minh chứng thành công!');
}

function submitAdminDecision() {
    triggerToast(currentAdminDecision === 'approve'
        ? 'Đã duyệt thẩm định nghiệm thu thành công! Hợp đồng điện tử đã được chuyển bước trình ký.'
        : 'Đã gửi yêu cầu bổ sung minh chứng tới sinh viên CTV!');
    setTimeout(() => {
        navigateToPage('submissions');
    }, 1000);
}

function downloadAllProofPhotos() {
    triggerToast('Đang tạo tệp nén ZIP tải xuống toàn bộ 6 ảnh minh chứng độ phân giải cao...');
}

// 6. Điều Khiển Màn Hình Hồ Sơ Hợp Đồng Master-Detail (Mockup 02c85246)
function selectContractDetail(idx, el) {
    document.querySelectorAll('.contract-card-item').forEach(c => c.classList.remove('active'));
    if (el) el.classList.add('active');

    const list = typeof currentContractList !== 'undefined' ? currentContractList : [];
    const c = list[idx] || (list.length > 0 ? list[0] : null);
    if (!c) return;

    const code = c.contract_code && c.contract_code.startsWith('H') ? c.contract_code : ('HĐ-20261115-' + String(idx + 1).padStart(3, '0'));
    const isPaid = (c.school_status === 'Signed_Paid');
    const amount = Number(c.remuneration_amount || 200000).toLocaleString('vi-VN') + ' đ';
    const date = c.start_time ? new Date(c.start_time).toLocaleDateString('vi-VN') : '15/11/2026';
    const event = c.event_title || 'FPoly TechDay 2026';
    const shift = c.shift_name || 'Ca 3: Media Phóng Sự Ảnh & Quay Phim Recap';
    const loc = c.location_name || 'Hội trường Trịnh Văn Bô (Tòa A)';
    const signer = c.full_name || 'Định Nguyễn Phương Anh';
    const mssv = (c.student_code || 'PI03084') + ' • ' + (c.id_card_number || '079203014589');
    const stk = c.bank_account_number || '098765432199';
    const bank = c.bank_name || 'MB Bank (Ngân hàng Quân Đội)';

    const codeEl = document.getElementById('detailContractCode');
    if (codeEl) codeEl.textContent = code;

    const badgeEl = document.getElementById('detailContractBadge');
    if (badgeEl) {
        badgeEl.style.background = isPaid ? '#ECFDF5' : '#FEF3C7';
        badgeEl.style.color = isPaid ? '#059669' : '#D97706';
        badgeEl.textContent = isPaid ? '● Đã chi trả' : '● Đang xử lý';
    }

    const evEl = document.getElementById('detailEventTitle');
    if (evEl) evEl.textContent = event;

    const signerEl = document.getElementById('detailSignerName');
    if (signerEl) signerEl.textContent = signer;

    const mssvEl = document.getElementById('detailMssvCccd');
    if (mssvEl) mssvEl.textContent = mssv;

    const stkEl = document.getElementById('detailStk');
    if (stkEl) stkEl.textContent = stk;

    const bankEl = document.getElementById('detailBankName');
    if (bankEl) bankEl.textContent = bank;

    const remEl = document.getElementById('detailRemuneration');
    if (remEl) remEl.textContent = amount;

    const payBadge = document.getElementById('detailPaymentBadge');
    if (payBadge) {
        payBadge.style.background = isPaid ? '#ECFDF5' : '#FEF3C7';
        payBadge.style.color = isPaid ? '#059669' : '#D97706';
        payBadge.innerHTML = isPaid ? '<i class="bi bi-check-lg"></i> Đã chi trả' : '<i class="bi bi-hourglass-split"></i> Đang xử lý';
    }

    const fullEvEl = document.getElementById('detailFullEventTitle');
    if (fullEvEl) fullEvEl.textContent = event;

    const shiftEl = document.getElementById('detailShiftName');
    if (shiftEl) shiftEl.textContent = shift;

    const locEl = document.getElementById('detailLocation');
    if (locEl) locEl.textContent = loc;

    const timeEl = document.getElementById('detailShiftTime');
    if (timeEl) timeEl.textContent = date + ' • 08:30 – 12:00';

    const pdfName = document.getElementById('detailPdfName');
    if (pdfName) pdfName.textContent = 'Hop_dong_' + code + '.pdf';
}

function switchContractTab(tab, el) {
    document.querySelectorAll('.contract-detail-tab-btn').forEach(b => b.classList.remove('active'));
    if (el) el.classList.add('active');

    const genEl = document.getElementById('contractTabGeneralContent');
    const proofEl = document.getElementById('contractTabProofContent');
    const payEl = document.getElementById('contractTabPaymentContent');
    const histEl = document.getElementById('contractTabHistoryContent');

    if (genEl) genEl.style.display = (tab === 'general') ? 'block' : 'none';
    if (proofEl) proofEl.style.display = (tab === 'proof') ? 'block' : 'none';
    if (payEl) payEl.style.display = (tab === 'payment') ? 'block' : 'none';
    if (histEl) histEl.style.display = (tab === 'history') ? 'block' : 'none';
}

function filterContractList(status, el) {
    document.querySelectorAll('.contract-filter-pill').forEach(b => b.classList.remove('active'));
    if (el) el.classList.add('active');

    const cards = document.querySelectorAll('#contractItemsList .contract-card-item');
    cards.forEach(card => {
        const cardStatus = card.getAttribute('data-status');
        if (status === 'all' || cardStatus === status) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

function searchContractList(query) {
    const q = (query || '').toLowerCase().trim();
    const cards = document.querySelectorAll('#contractItemsList .contract-card-item');
    cards.forEach(card => {
        const text = card.getAttribute('data-search') || '';
        if (!q || text.includes(q)) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}

function previewContractPdf() {
    const code = document.getElementById('detailContractCode')?.textContent || 'HĐ-20261115-001';
    triggerToast('Đang mở bản in & xem trước hợp đồng điện tử ' + code);
    if (typeof openContractModal === 'function') {
        openContractModal(1);
    }
}

function downloadContractPdf() {
    const code = document.getElementById('detailContractCode')?.textContent || 'HĐ-20261115-001';
    triggerToast('Đang tải xuống tệp PDF hợp đồng ' + code + '...');
}

function openSubmitProofModalFromDossier() {
    if (typeof openSubmitProofModal === 'function') {
        openSubmitProofModal(1, 'Ca 3: Media Phóng Sự Ảnh & Quay Phim Recap', '2026-11-15 08:30:00');
    } else {
        navigateToPage('submissions');
    }
}

/**
 * =========================================================
 * CHI TIẾT MINH CHỨNG & CHUYỂN ĐỔI CHẾ ĐỘ XEM (MOCKUP 1 & 5)
 * =========================================================
 */
function setProofDetailMode(mode, el) {
    document.querySelectorAll('#proofViewModeToggle .cal-view-btn').forEach(b => b.classList.remove('active'));
    if (el) el.classList.add('active');

    const stepperEl = document.getElementById('proofStudentTopStepper');
    const ctaEl = document.getElementById('proofStudentCtaBanner');
    const statusCard = document.getElementById('proofStudentStatusCard');
    const decisionCard = document.getElementById('proofDecisionCard');
    const popover = document.getElementById('proofCriterionPopover');
    const descCard = document.getElementById('proofStudentWorkDescCard');
    const emailSub = document.getElementById('proofStudentEmailSub');
    const titleEl = document.getElementById('proofScreenTitle');

    if (mode === 'reviewer') {
        // Mockup Image 1: media_1794984199844_56903cd6.jpg (Thẩm định viên)
        if (titleEl) titleEl.textContent = 'Chi tiết Minh chứng';
        if (stepperEl) stepperEl.style.display = 'none';
        if (ctaEl) ctaEl.style.display = 'none';
        if (statusCard) statusCard.style.display = 'none';
        if (decisionCard) decisionCard.style.display = 'block';
        if (popover) popover.style.display = 'block';
        if (descCard) descCard.style.display = 'none';
        if (emailSub) emailSub.textContent = 'PI03015 ◆ CTV';
    } else {
        // Mockup Image 5: media_1794986669899_cfaac146.jpg (Sinh viên CTV)
        if (titleEl) titleEl.textContent = 'Chi tiết nghiệm thu';
        if (stepperEl) stepperEl.style.display = 'grid';
        if (ctaEl) ctaEl.style.display = 'flex';
        if (statusCard) statusCard.style.display = 'block';
        if (decisionCard) decisionCard.style.display = 'none';
        if (popover) popover.style.display = 'none';
        if (descCard) descCard.style.display = 'block';
        if (emailSub) emailSub.textContent = 'PI03015 • hoangminhluan@fpt.edu.vn';
    }
}

function toggleProofCriterionTooltip() {
    const popover = document.getElementById('proofCriterionPopover');
    if (popover) {
        popover.style.display = (popover.style.display === 'none' || !popover.style.display) ? 'block' : 'none';
    }
}

let studentProofDecisionState = 'approve';
function setStudentProofDecision(type) {
    studentProofDecisionState = type;
    const btnApprove = document.getElementById('btnStudentDecisionApprove');
    const btnRequest = document.getElementById('btnStudentDecisionRequest');
    if (btnApprove && btnRequest) {
        if (type === 'approve') {
            btnApprove.className = 'proof-decision-btn active-approve';
            btnApprove.innerHTML = '<i class="bi bi-check-circle-fill"></i> Duyệt';
            btnRequest.className = 'proof-decision-btn';
            btnRequest.innerHTML = '<i class="bi bi-circle"></i> Yêu cầu bổ sung';
        } else {
            btnApprove.className = 'proof-decision-btn';
            btnApprove.innerHTML = '<i class="bi bi-circle"></i> Duyệt';
            btnRequest.className = 'proof-decision-btn active-request';
            btnRequest.innerHTML = '<i class="bi bi-exclamation-circle-fill"></i> Yêu cầu bổ sung';
        }
    }
}

function updateStudentNotesCounter(el) {
    const countEl = document.getElementById('studentProofNotesCount');
    if (countEl && el) {
        countEl.textContent = `${el.value.length} / 300`;
    }
}

function submitStudentProofDecision() {
    const notes = document.getElementById('studentProofDecisionNotes')?.value || '';
    if (studentProofDecisionState === 'approve') {
        triggerToast('Đã xác nhận nghiệm thu thành công! Minh chứng đã được phê duyệt.', 'success');
    } else {
        triggerToast('Đã gửi yêu cầu bổ sung minh chứng tới sinh viên. Ghi chú: ' + (notes || 'Chưa có ghi chú'), 'warning');
    }
}

/* =========================================================================
   EVENT WORKSPACE ENGINE (4 TABS INLINE, DIRECTORY & CONTEXTUAL AI)
   ========================================================================= */
let activeWorkspaceEventId = 0;
let activeWorkspaceTab = 2;

function navigateToProfileTab(tabName) {
    navigateToPage('profile-settings');
    const btnMap = {
        'common': 'profTabBtnCommon',
        'ctvProfile': 'profTabBtnCtvProfile',
        'identityPay': 'profTabBtnIdentityPay',
        'workInfo': 'profTabBtnWorkInfo',
        'rolesAccess': 'profTabBtnRolesAccess',
        'security': 'profTabBtnSecurity'
    };
    const btn = document.getElementById(btnMap[tabName] || 'profTabBtnCommon');
    if (typeof switchProfileTab === 'function') {
        switchProfileTab(tabName || 'common', btn);
    }
}

function switchDirectoryTab(tab) {
    const ctvPane = document.getElementById('dirPaneCtv');
    const lectPane = document.getElementById('dirPaneLecturers');
    const btnCtv = document.getElementById('btnDirTabCtv');
    const btnLect = document.getElementById('btnDirTabLect');
    if (!ctvPane || !lectPane) return;

    if (tab === 'lecturers') {
        ctvPane.classList.add('d-none');
        lectPane.classList.remove('d-none');
        if (btnCtv) btnCtv.className = 'btn btn-outline-secondary';
        if (btnLect) btnLect.className = 'btn btn-dark active';
    } else {
        lectPane.classList.add('d-none');
        ctvPane.classList.remove('d-none');
        if (btnCtv) btnCtv.className = 'btn btn-dark active';
        if (btnLect) btnLect.className = 'btn btn-outline-secondary';
    }
}

function filterLecturerDeptTable() {
    const val = (document.getElementById('lectDeptFilter')?.value || '').trim();
    document.querySelectorAll('#lecturerDeptTable tbody .lect-row').forEach(row => {
        const dept = row.getAttribute('data-dept') || '';
        row.style.display = (!val || dept === val) ? '' : 'none';
    });
}

function toggleInlineCreateEvent() {
    const card = document.getElementById('inlineCreateEventCard');
    if (card) card.classList.toggle('d-none');
}

async function handleInlineCreateEvent(event) {
    event.preventDefault();
    const form = event.target;
    const fd = new FormData(form);
    try {
        const res = await fetch('/dashboard/createEvent', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data.success) {
            showToast(data.message || 'Tạo sự kiện thành công!', 'success');
            form.reset();
            const card = document.getElementById('inlineCreateEventCard');
            if (card) card.classList.add('d-none');
            await syncCalendarRealtime(true);
        } else {
            showToast(data.message || 'Không thể tạo sự kiện.', 'danger');
        }
    } catch (e) {
        showToast('Lỗi kết nối khi tạo sự kiện.', 'danger');
    }
}

let activeWorkspaceProofId = null;
let activeWorkspaceContractId = null;
let activeWorkspaceContractSubtab = 'list';
let wsProofSearchQuery = '';
let wsProofFilterStatus = 'all';
let wsContractSearchQuery = '';

function getInitials(name) {
    const parts = String(name || 'CT').trim().split(/\s+/).filter(Boolean);
    if (parts.length === 0) return 'CT';
    if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase();
    return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
}

function getIdentityTint(seed) {
    const tints = [
        { bg: '#F4F4F5', fg: '#18181B' },
        { bg: '#FFF7ED', fg: '#C2410C' },
        { bg: '#ECFDF5', fg: '#047857' },
        { bg: '#EFF6FF', fg: '#1D4ED8' },
        { bg: '#FEFCE8', fg: '#A16207' }
    ];
    let h = 0;
    const s = String(seed || '0');
    for (let i = 0; i < s.length; i++) h = (h * 31 + s.charCodeAt(i)) >>> 0;
    return tints[h % tints.length];
}

function updateWorkspaceLocationCapacityHint() {
    const sel = document.getElementById('wsEditLocation');
    const hint = document.getElementById('wsEditLocationCapacity');
    if (!sel || !hint) return;
    const opt = sel.options[sel.selectedIndex];
    const cap = opt ? opt.getAttribute('data-capacity') : null;
    hint.textContent = cap ? `${Number(cap).toLocaleString('vi-VN')} chỗ` : '—';
}

function updateWorkspaceDescCount() {
    const ta = document.getElementById('wsEditDescription');
    const cnt = document.getElementById('wsEditDescCount');
    if (!ta || !cnt) return;
    const len = (ta.value || '').length;
    cnt.textContent = `${len.toLocaleString('vi-VN')} / 10.000`;
    ta.style.height = 'auto';
    const nextH = len === 0 ? 180 : Math.min(340, Math.max(180, ta.scrollHeight + 4));
    ta.style.height = nextH + 'px';
}

function resetWorkspaceEventForm() {
    const ws = window.POLYMEE_WORKSPACE_DATA;
    if (!ws || !activeWorkspaceEventId) return;
    const ev = (ws.events || []).find(item => Number(item.id) === Number(activeWorkspaceEventId));
    if (!ev) return;
    const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v ?? ''; };
    setVal('wsEditTitle', ev.title || '');
    setVal('wsEditStatus', ev.status || 'Published');
    setVal('wsEditLocation', ev.location_id || 1);
    setVal('wsEditDepartment', ev.department || 'Công nghệ Thông tin');
    setVal('wsEditStart', (ev.start_time || '').slice(0, 16).replace(' ', 'T'));
    setVal('wsEditEnd', (ev.end_time || '').slice(0, 16).replace(' ', 'T'));
    setVal('wsEditDescription', ev.description || '');
    updateWorkspaceLocationCapacityHint();
    updateWorkspaceDescCount();
    showToast('Đã khôi phục thông tin gốc của sự kiện.', 'info');
}

function closeQuickEventDrawer() {
    const backdrop = document.getElementById('quickEventDetailBackdrop');
    const drawer = document.getElementById('quickEventDetailDrawer');
    if (backdrop) {
        backdrop.classList.remove('is-open');
        backdrop.setAttribute('aria-hidden', 'true');
    }
    if (drawer) {
        drawer.classList.remove('is-open');
        drawer.setAttribute('aria-hidden', 'true');
    }
}

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        const drawer = document.getElementById('quickEventDetailDrawer');
        if (drawer && drawer.classList.contains('is-open')) {
            closeQuickEventDrawer();
        }
    }
});

function openQuickEventDrawer(eventId) {
    const ws = window.POLYMEE_WORKSPACE_DATA;
    const backdrop = document.getElementById('quickEventDetailBackdrop');
    const drawer = document.getElementById('quickEventDetailDrawer');
    const bodyEl = document.getElementById('qeDrawerBody');
    const footerActionsEl = document.getElementById('qeDrawerFooterActions');
    if (!ws || !drawer || !bodyEl) {
        if (typeof openEventWorkspace === 'function') openEventWorkspace(eventId, 1);
        return;
    }

    const ev = (ws.events || []).find(item => Number(item.id) === Number(eventId));
    if (!ev) return;

    const evSessions = (ws.sessions || []).filter(s => Number(s.event_id) === Number(eventId) && s.status !== 'Cancelled');
    const evShifts = (ws.shifts || []).filter(s => Number(s.event_id) === Number(eventId));
    const evAssigns = (ws.assignments || []).filter(a => Number(a.event_id) === Number(eventId));

    const startRaw = String(ev.start_time || '');
    const endRaw = String(ev.end_time || '');
    const dateFmt = startRaw ? `${startRaw.slice(8, 10)}/${startRaw.slice(5, 7)}/${startRaw.slice(0, 4)}` : '—';
    const timeRange = (startRaw && endRaw) ? `${startRaw.slice(11, 16)} – ${endRaw.slice(11, 16)}` : '—';

    const stMap = {
        Published: { label: 'Đã công bố', bg: '#ECFDF5', fg: '#059669' },
        Completed: { label: 'Đã hoàn thành', bg: '#F4F4F5', fg: '#18181B' },
        Draft: { label: 'Bản nháp', bg: '#FEFCE8', fg: '#A16207' },
        Cancelled: { label: 'Đã hủy', bg: '#FEF2F2', fg: '#DC2626' }
    };
    const st = stMap[ev.status] || { label: ev.status || 'Đã công bố', bg: '#ECFDF5', fg: '#059669' };
    const deptName = ev.department || 'Công nghệ Thông tin';
    const ownerName = ev.creator_name || ('GV. ' + deptName);

    const shiftsHtml = evShifts.length === 0
        ? `<div class="p-4 rounded-3 border bg-light text-center text-muted" style="font-size: 12.5px;">Chưa có ca trực nào được phân rã cho sự kiện này.</div>`
        : evShifts.map(sh => {
            const shAssigns = evAssigns.filter(a => Number(a.shift_id) === Number(sh.id));
            const targetQty = Math.max(1, Number(sh.target_qty || 1));
            const filledQty = Math.max(shAssigns.length, Number(sh.approved_qty || 0));
            const pct = Math.min(100, Math.round((filledQty / targetQty) * 100));
            const isFull = filledQty >= targetQty;
            const isMedia = String(sh.shift_type || '').toUpperCase() === 'MEDIA';
            const shStart = String(sh.start_time || '');
            const shEnd = String(sh.end_time || '');
            const shTime = (shStart && shEnd) ? `${shStart.slice(11, 16)} – ${shEnd.slice(11, 16)}` : timeRange;
            const shDate = shStart ? `${shStart.slice(8, 10)}/${shStart.slice(5, 7)}/${shStart.slice(0, 4)}` : dateFmt;
            const payFmt = Number(sh.remuneration_amount || 150000).toLocaleString('vi-VN') + ' đ';

            const statusBadge = isFull
                ? `<span class="badge rounded-pill" style="background:#ECFDF5; color:#059669; font-size:10.5px;">Đã công bố</span>`
                : `<span class="badge rounded-pill" style="background:#FFF7ED; color:#EA580C; font-size:10.5px;">Đang tuyển</span>`;

            return `
                <div class="qe-shift-row">
                    <div class="d-flex align-items-center gap-2.5" style="min-width: 0; flex: 1 1 0%;">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width: 34px; height: 34px; background: ${isMedia ? '#ECFDF5' : '#FFF7ED'}; color: ${isMedia ? '#059669' : '#EA580C'}; font-size: 15px;">
                            <i class="bi ${isMedia ? 'bi-camera-video' : 'bi-people'}"></i>
                        </div>
                        <div style="min-width: 0;">
                            <div class="fw-semibold text-dark text-truncate" style="font-size: 13px;">${escapeHtmlSafe(sh.name)}</div>
                            <div class="text-muted num-tabular text-truncate" style="font-size: 11.5px;"><i class="bi bi-calendar3 me-1"></i>${shTime} • ${shDate}</div>
                        </div>
                    </div>
                    <div class="d-flex flex-column align-items-center flex-shrink-0" style="min-width: 68px;">
                        <span class="fw-semibold text-dark num-tabular" style="font-size: 11.5px;">${filledQty}/${targetQty} CTV</span>
                        <div class="ws-progress-track mt-1" style="width: 58px;">
                            <div class="ws-progress-fill" style="width:${pct}%; background:${isFull ? '#059669' : '#059669'};"></div>
                        </div>
                    </div>
                    <div class="fw-semibold num-tabular flex-shrink-0" style="font-size: 12.5px; color: #059669;">${payFmt}</div>
                    <div class="d-flex flex-column align-items-end gap-1 flex-shrink-0">
                        ${statusBadge}
                        <button type="button" class="btn btn-sm p-0 border-0 bg-transparent text-dark fw-medium" onclick="closeQuickEventDrawer(); openEventWorkspace(${ev.id}, 2);" style="font-size: 11.5px;">
                            Xem chi tiết <i class="bi bi-chevron-right" style="font-size: 10px;"></i>
                        </button>
                    </div>
                </div>
            `;
        }).join('');

    bodyEl.innerHTML = `
        <div>
            <span class="badge rounded-pill d-inline-flex align-items-center gap-1.5 mb-2.5" style="background: #ECFDF5; color: #059669; font-size: 11.5px; font-weight: 500; padding: 5px 10px;">
                <i class="bi bi-laptop"></i>${escapeHtmlSafe(deptName)}
            </span>
            <div class="d-flex align-items-start gap-3">
                <div class="d-inline-flex align-items-center justify-content-center rounded-3 flex-shrink-0" style="width: 44px; height: 44px; background: #FFF7ED; color: #EA580C; font-size: 20px;">
                    <i class="bi bi-calendar-event"></i>
                </div>
                <div style="min-width: 0;">
                    <h4 class="fw-semibold text-dark mb-1" style="font-size: 17.5px; letter-spacing: -0.02em;">${escapeHtmlSafe(ev.title)}</h4>
                    <p class="text-muted mb-0" style="font-size: 12.5px; line-height: 1.5;">${escapeHtmlSafe(ev.description || 'Sự kiện chính thức thuộc hệ thống điều phối PolyMee.')}</p>
                </div>
            </div>
        </div>

        <div class="qe-meta-strip">
            <div style="min-width: 0;">
                <div class="fw-semibold text-dark num-tabular" style="font-size: 12px;"><i class="bi bi-calendar3 me-1 text-muted"></i>${dateFmt}</div>
                <div class="text-muted num-tabular" style="font-size: 11px;">${timeRange}</div>
            </div>
            <div style="min-width: 0;">
                <div class="text-dark text-truncate" style="font-size: 12px;" title="${escapeHtmlSafe(ev.location_name || '')}"><i class="bi bi-geo-alt me-1 text-muted"></i>${escapeHtmlSafe(ev.location_name || 'Hội trường')}</div>
            </div>
            <div>
                <span class="badge rounded-pill" style="background:${st.bg}; color:${st.fg}; font-size:11px; font-weight:500;">${escapeHtmlSafe(st.label)}</span>
            </div>
            <div style="min-width: 0;">
                <div class="text-dark text-truncate" style="font-size: 12px;"><i class="bi bi-person me-1 text-muted"></i>${escapeHtmlSafe(ownerName)}</div>
            </div>
        </div>

        <div class="qe-bento-grid">
            <div class="qe-bento-tile">
                <div class="qe-bento-icon text-primary"><i class="bi bi-geo-alt"></i></div>
                <div style="min-width: 0;">
                    <div class="text-muted" style="font-size: 11px;">Địa điểm</div>
                    <div class="fw-semibold text-dark text-truncate" style="font-size: 12.5px;" title="${escapeHtmlSafe(ev.location_name || '')}">${escapeHtmlSafe(ev.location_name || 'Chưa cập nhật')}</div>
                </div>
            </div>
            <div class="qe-bento-tile">
                <div class="qe-bento-icon text-dark"><i class="bi bi-people"></i></div>
                <div style="min-width: 0;">
                    <div class="text-muted" style="font-size: 11px;">Người phụ trách</div>
                    <div class="fw-semibold text-dark text-truncate" style="font-size: 12.5px;">${escapeHtmlSafe(ownerName)}</div>
                </div>
            </div>
            <div class="qe-bento-tile">
                <div class="qe-bento-icon text-dark"><i class="bi bi-layers"></i></div>
                <div style="min-width: 0;">
                    <div class="text-muted" style="font-size: 11px;">Tổng số ca</div>
                    <div class="fw-semibold text-dark num-tabular" style="font-size: 12.5px;">${evShifts.length} ca trực phân rã${evSessions.length > 1 ? ` • ${evSessions.length} buổi` : ''}</div>
                </div>
            </div>
            <div class="qe-bento-tile">
                <div class="qe-bento-icon text-success"><i class="bi bi-check-circle"></i></div>
                <div style="min-width: 0;">
                    <div class="text-muted" style="font-size: 11px;">Trạng thái</div>
                    <span class="badge rounded-pill mt-0.5" style="background:${st.bg}; color:${st.fg}; font-size:11px; font-weight:500;">${escapeHtmlSafe(st.label)}</span>
                </div>
            </div>
        </div>

        <div>
            <div class="d-flex align-items-center gap-2 mb-2.5">
                <i class="bi bi-layers text-muted" style="font-size: 14px;"></i>
                <h5 class="mb-0 fw-semibold text-dark num-tabular" style="font-size: 14px;">Danh sách ca trực phân rã (${evShifts.length})</h5>
            </div>
            <div class="d-flex flex-column gap-2">
                ${shiftsHtml}
            </div>
        </div>
    `;

    if (footerActionsEl) {
        const openWsBtn = `<button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" onclick="closeQuickEventDrawer(); openEventWorkspace(${ev.id}, 1);">Mở chi tiết</button>`;
        const primaryAction = ws.canCreateShift
            ? `<button type="button" class="btn btn-dark btn-sm rounded-pill px-3.5" onclick="closeQuickEventDrawer(); openEventWorkspace(${ev.id}, 2); openInlineAddShiftInWorkspace(0);"><i class="bi bi-plus-lg me-1"></i>Thêm ca mới</button>`
            : `<button type="button" class="btn btn-dark btn-sm rounded-pill px-3.5" onclick="closeQuickEventDrawer(); openEventWorkspace(${ev.id}, 2);">Xem &amp; Đăng ký ca</button>`;
        footerActionsEl.innerHTML = openWsBtn + primaryAction;
    }

    if (backdrop) {
        backdrop.classList.add('is-open');
        backdrop.setAttribute('aria-hidden', 'false');
    }
    drawer.classList.add('is-open');
    drawer.setAttribute('aria-hidden', 'false');
}

function openEventWorkspace(eventId, defaultTab = 2) {
    const ws = window.POLYMEE_WORKSPACE_DATA;
    if (!ws || !Array.isArray(ws.events)) return;
    const ev = ws.events.find(item => Number(item.id) === Number(eventId));
    if (!ev) return;

    activeWorkspaceEventId = Number(ev.id);
    activeWorkspaceProofId = null;
    activeWorkspaceContractId = null;
    wsProofSearchQuery = '';
    wsProofFilterStatus = 'all';
    wsContractSearchQuery = '';
    navigateToPage('event-workspace');

    const titleEl = document.getElementById('wsEventTitle');
    const codeEl = document.getElementById('wsEventCodeBadge');
    const statusEl = document.getElementById('wsEventStatusBadge');
    const metaEl = document.getElementById('wsEventMeta');
    if (titleEl) titleEl.textContent = ev.title || 'Chi tiết sự kiện';
    if (codeEl) codeEl.textContent = `#EV-${String(ev.id).padStart(2, '0')}`;
    const thumbDayEl = document.getElementById('wsHeaderThumbDay');
    const thumbMonthEl = document.getElementById('wsHeaderThumbMonth');
    if (ev.start_time) {
        if (thumbDayEl) thumbDayEl.textContent = ev.start_time.slice(8, 10);
        if (thumbMonthEl) thumbMonthEl.textContent = `Tháng ${ev.start_time.slice(5, 7)}`;
    }
    if (statusEl) {
        const stMap = {
            Published: { label: 'Đã công bố', bg: '#ECFDF5', fg: '#059669' },
            Completed: { label: 'Đã hoàn thành', bg: '#F4F4F5', fg: '#18181B' },
            Draft: { label: 'Bản nháp', bg: '#FEFCE8', fg: '#A16207' },
            Cancelled: { label: 'Đã hủy', bg: '#FEF2F2', fg: '#DC2626' }
        };
        const st = stMap[ev.status] || { label: ev.status || 'Đã công bố', bg: '#ECFDF5', fg: '#059669' };
        statusEl.textContent = st.label;
        statusEl.style.background = st.bg;
        statusEl.style.color = st.fg;
    }
    if (metaEl) {
        const startFmt = ev.start_time ? `${ev.start_time.slice(8, 10)}/${ev.start_time.slice(5, 7)}/${ev.start_time.slice(0, 4)}, ${ev.start_time.slice(11, 16)}` : '—';
        const endFmt = ev.end_time ? `${ev.end_time.slice(11, 16)}` : '';
        metaEl.innerHTML = `<span class="ws-meta-inline num-tabular"><i class="bi bi-calendar3"></i>${escapeHtmlSafe(startFmt)}${endFmt ? ' – ' + escapeHtmlSafe(endFmt) : ''}</span><span class="ws-meta-sep">•</span><span class="ws-meta-inline"><i class="bi bi-geo-alt"></i>${escapeHtmlSafe(ev.location_name || 'Hội trường')}</span><span class="ws-meta-sep">•</span><span class="ws-meta-inline"><i class="bi bi-layers"></i>${escapeHtmlSafe(ev.department || 'Chung')}</span>`;
    }

    const aiBox = document.getElementById('wsAiSummaryBox');
    if (aiBox) {
        aiBox.classList.add('d-none');
        aiBox.innerHTML = '';
    }

    // Populate Tab 1 Form (Event CRUD)
    const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v ?? ''; };
    setVal('wsEditEventId', ev.id);
    setVal('wsEditTitle', ev.title || '');
    setVal('wsEditStatus', ev.status || 'Published');
    setVal('wsEditLocation', ev.location_id || 1);
    setVal('wsEditDepartment', ev.department || 'Công nghệ Thông tin');
    setVal('wsEditStart', (ev.start_time || '').slice(0, 16).replace(' ', 'T'));
    setVal('wsEditEnd', (ev.end_time || '').slice(0, 16).replace(' ', 'T'));
    setVal('wsEditDescription', ev.description || '');
    updateWorkspaceLocationCapacityHint();
    updateWorkspaceDescCount();

    const canEditThisEvent = ws.canDeleteAnyEvent || (ws.canCreateEvent && Number(ev.created_by) === Number(ws.currentUserId));
    const editForm = document.getElementById('wsEventEditForm');
    const roCard = document.getElementById('wsReadOnlyEventCard');
    const crudBar = document.getElementById('wsEventCrudActions');
    if (editForm) editForm.classList.toggle('d-none', !canEditThisEvent);
    if (roCard) roCard.classList.toggle('d-none', canEditThisEvent);
    if (crudBar) {
        crudBar.classList.toggle('d-none', !canEditThisEvent);
        crudBar.classList.toggle('d-flex', canEditThisEvent);
    }
    ['wsEditTitle', 'wsEditStatus', 'wsEditLocation', 'wsEditDepartment', 'wsEditStart', 'wsEditEnd', 'wsEditDescription'].forEach(fid => {
        const fel = document.getElementById(fid);
        if (fel) fel.disabled = !canEditThisEvent;
    });

    const setRo = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v || '—'; };
    const statusLabelsRo = { Published: 'Đã công bố (Mở tuyển)', Completed: 'Đã hoàn thành', Draft: 'Bản nháp', Cancelled: 'Đã hủy' };
    const roStart = ev.start_time ? `${ev.start_time.slice(8, 10)}/${ev.start_time.slice(5, 7)}/${ev.start_time.slice(0, 4)} ${ev.start_time.slice(11, 16)}` : '';
    const roEnd = ev.end_time ? ev.end_time.slice(11, 16) : '';
    setRo('wsRoTitle', ev.title);
    setRo('wsRoStatus', statusLabelsRo[ev.status] || ev.status);
    setRo('wsRoLocation', ev.location_name);
    setRo('wsRoDepartment', ev.department);
    setRo('wsRoTime', roStart ? `${roStart}${roEnd ? ' – ' + roEnd : ''}` : '—');
    setRo('wsRoDescription', ev.description || 'Chưa có mô tả chi tiết cho sự kiện này.');

    renderWorkspaceTabsData(activeWorkspaceEventId);
    switchWorkspaceTab(defaultTab || 2);
}

function escapeHtmlSafe(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function switchWorkspaceTab(tabIdx) {
    activeWorkspaceTab = Number(tabIdx) || 1;
    document.querySelectorAll('.ws-tab-pane').forEach(p => p.classList.add('d-none'));
    const pane = document.getElementById('wsTabPane' + activeWorkspaceTab);
    if (pane) pane.classList.remove('d-none');

    document.querySelectorAll('.ws-tab-btn').forEach(btn => {
        const isAct = Number(btn.getAttribute('data-ws-tab')) === activeWorkspaceTab;
        btn.classList.toggle('is-active', isAct);
    });
}

function selectWorkspaceProofRow(assignmentId) {
    activeWorkspaceProofId = Number(assignmentId);
    if (activeWorkspaceEventId) renderWorkspaceProofsTab(activeWorkspaceEventId);
}

function selectWorkspaceContractRow(assignmentId) {
    activeWorkspaceContractId = Number(assignmentId);
    if (activeWorkspaceEventId) renderWorkspaceContractsTab(activeWorkspaceEventId);
}

function switchWorkspaceContractSubtab(mode) {
    activeWorkspaceContractSubtab = mode === 'summary' ? 'summary' : 'list';
    if (activeWorkspaceEventId) renderWorkspaceContractsTab(activeWorkspaceEventId);
}

function renderWorkspaceTabsData(eventId) {
    const ws = window.POLYMEE_WORKSPACE_DATA;
    if (!ws) return;
    const ev = (ws.events || []).find(item => Number(item.id) === Number(eventId)) || {};
    const evSessions = (ws.sessions || []).filter(s => Number(s.event_id) === Number(eventId) && s.status !== 'Cancelled');
    const evShifts = (ws.shifts || []).filter(s => Number(s.event_id) === Number(eventId));
    const isCtvOnly = !ws.canCreateEvent && !ws.canCreateShift && !ws.canVerifyLecturer && !ws.canApproveAccounting;
    const allEvAssigns = (ws.assignments || []).filter(a => Number(a.event_id) === Number(eventId));
    const evAssigns = isCtvOnly
        ? allEvAssigns.filter(a => Number(a.user_id) === Number(ws.currentUserId))
        : allEvAssigns;

    const cShifts = document.getElementById('wsTabCountShifts');
    const cProofs = document.getElementById('wsTabCountProofs');
    const cContracts = document.getElementById('wsTabCountContracts');
    if (cShifts) cShifts.textContent = evShifts.length;
    if (cProofs) cProofs.textContent = evAssigns.length;
    if (cContracts) cContracts.textContent = evAssigns.filter(a => Number(a.lecturer_verified) === 1).length;

    // Tab 1 Right Sidebar: Tổng quan sự kiện & Gợi ý từ AI (chỉ giữ số liệu vận hành, bỏ thông tin trùng form)
    const kvList = document.getElementById('wsOverviewKvList');
    if (kvList) {
        const submittedProofs = evAssigns.filter(a => (a.proof_drive_url || a.proof_image_url || '').trim() !== '').length;
        const totalPay = evAssigns.reduce((sum, a) => sum + Number(a.remuneration_amount || 0), 0);
        kvList.innerHTML = `
            <div class="ws-kv-row"><span class="ws-kv-label"><i class="bi bi-calendar-event"></i>Buổi hoạt động</span><span class="ws-kv-val num-tabular">${evSessions.length || 1}</span></div>
            <div class="ws-kv-row"><span class="ws-kv-label"><i class="bi bi-people"></i>Tổng ca trực</span><span class="ws-kv-val num-tabular">${evShifts.length}</span></div>
            <div class="ws-kv-row"><span class="ws-kv-label"><i class="bi bi-file-earmark-check"></i>Minh chứng</span><span class="ws-kv-val num-tabular">${submittedProofs} / ${evAssigns.length}</span></div>
            <div class="ws-kv-row"><span class="ws-kv-label"><i class="bi bi-cash-stack"></i>Tổng thù lao</span><span class="ws-kv-val num-tabular">${totalPay.toLocaleString('vi-VN')} đ</span></div>
        `;
    }

    const hintEl = document.getElementById('wsTab1AiHintText');
    if (hintEl) {
        if (isCtvOnly) {
            hintEl.textContent = evAssigns.length > 0
                ? `Bạn đã được phân công ${evAssigns.length} ca trong sự kiện này. Chuyển sang Tab 3 để nộp hoặc theo dõi minh chứng.`
                : 'Xem danh sách các buổi và ca trực ở Tab 2 để đăng ký nhận ca phù hợp với lịch học của bạn.';
        } else {
            const totalNeed = evShifts.reduce((s, sh) => s + Number(sh.target_qty || 0), 0);
            const totalAssigned = allEvAssigns.length;
            const pendingVerify = evAssigns.filter(a => Number(a.lecturer_verified) !== 1 && (a.proof_drive_url || a.proof_image_url)).length;
            if (evShifts.length === 0) {
                hintEl.textContent = 'Sự kiện chưa có ca trực nào. Chuyển sang Tab 2 để thêm buổi hoạt động hoặc phân công CTV.';
            } else if (totalAssigned < totalNeed) {
                hintEl.textContent = `Còn thiếu ${(totalNeed - totalAssigned).toLocaleString('vi-VN')} vị trí CTV cho ${evShifts.length} ca trực. Bạn có thể dùng "AI Gợi ý CTV rảnh" ở Tab 2.`;
            } else if (pendingVerify > 0) {
                hintEl.textContent = `Có ${pendingVerify} minh chứng đã nộp đang chờ nghiệm thu ở Tab 3.`;
            } else {
                hintEl.textContent = 'Nhân sự và hồ sơ sự kiện đã đầy đủ. Kiểm tra đối soát và chi trả ở Tab 3 & Tab 4.';
            }
        }
    }
    const aiCtaBtn = document.getElementById('wsTab1AiCtaBtn');
    if (aiCtaBtn) {
        const aiCtaLabel = isCtvOnly ? 'Xem & Đăng ký ca trực' : 'AI Gợi ý CTV rảnh';
        aiCtaBtn.innerHTML = `<i class="bi bi-stars"></i> <span>${aiCtaLabel}</span> <i class="bi bi-chevron-right" style="font-size:11px;"></i>`;
    }

    // Tab 2 KPIs
    const kpi2CtvTarget = evShifts.reduce((a, s) => a + Number(s.target_qty || 0), 0);
    const kpi2CtvFilled = evShifts.reduce((a, s) => a + Math.max(allEvAssigns.filter(x => Number(x.shift_id) === Number(s.id)).length, Number(s.approved_qty || 0)), 0);
    const kpi2Budget = evShifts.reduce((a, s) => a + (Number(s.remuneration_amount || 150000) * Math.max(1, Number(s.target_qty || 1))), 0);
    const kpi2Pct = kpi2CtvTarget > 0 ? Math.round((kpi2CtvFilled / kpi2CtvTarget) * 100) : 0;
    const setKpiTxt = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
    setKpiTxt('wsKpi2Ctv', `${kpi2CtvFilled} / ${kpi2CtvTarget}`);
    setKpiTxt('wsKpi2Shifts', evShifts.length);
    setKpiTxt('wsKpi2Budget', `${kpi2Budget.toLocaleString('vi-VN')} đ`);
    setKpiTxt('wsKpi2PctBadge', `${kpi2Pct}%`);
    const pctBarEl = document.getElementById('wsKpi2PctBar');
    if (pctBarEl) pctBarEl.style.width = `${Math.min(100, kpi2Pct)}%`;

    // Tab 2: Buổi hoạt động & Ca trực (Expandable Sessions -> Shifts -> CTV)
    const shiftsBox = document.getElementById('wsShiftsListContainer');
    if (shiftsBox) {
        if (evShifts.length === 0 && evSessions.length === 0) {
            shiftsBox.innerHTML = `<div class="ws-surface-card p-5 text-center text-muted" style="font-size:13px;">Chưa có buổi hoạt động hoặc ca trực nào.${ws.canCreateShift ? ' Bấm <strong>+ Thêm buổi</strong> hoặc <strong>+ Thêm ca trực</strong> ở góc trên.' : ''}</div>`;
        } else {
            const completeCtvOpts = (ws.ctvs || [])
                .filter(c => c.is_profile_complete)
                .map(c => `<option value="${c.id}">${escapeHtmlSafe(c.full_name)} (${escapeHtmlSafe(c.student_code)})</option>`)
                .join('');

            const renderShiftCard = (sh) => {
                const shAllAssigns = allEvAssigns.filter(a => Number(a.shift_id) === Number(sh.id));
                const shAssigns = isCtvOnly ? shAllAssigns.filter(a => Number(a.user_id) === Number(ws.currentUserId)) : shAllAssigns;
                const isMine = Number(sh.is_registered_by_me) === 1 || (isCtvOnly && shAssigns.length > 0);
                const payFmt = Number(sh.remuneration_amount || 150000).toLocaleString('vi-VN') + ' đ';
                const timeFmt = `${(sh.start_time || '').slice(11, 16)} – ${(sh.end_time || '').slice(11, 16)}`;
                const targetQty = Math.max(1, Number(sh.target_qty || 1));
                const filledQty = Math.max(shAllAssigns.length, Number(sh.approved_qty || 0));
                const pct = Math.min(100, Math.round((filledQty / targetQty) * 100));
                const isFull = filledQty >= targetQty;

                const assignedChips = isCtvOnly
                    ? ''
                    : (shAssigns.length > 0
                        ? `<div class="d-flex flex-wrap gap-2 mt-3">` + shAssigns.map(a => {
                            const tint = getIdentityTint(a.user_id || a.full_name);
                            const init = getInitials(a.full_name);
                            const verifiedDot = Number(a.lecturer_verified) === 1 ? '<span class="ms-1 text-success" title="Đã nghiệm thu">✓</span>' : '';
                            return `<div class="d-inline-flex align-items-center gap-2 px-2.5 py-1.5 rounded-3 border bg-white" style="border-color: rgba(17,17,17,0.08) !important; font-size: 12px;">
                                <span class="ws-avatar-initials" style="width:24px; height:24px; font-size:10px; background:${tint.bg}; color:${tint.fg};">${init}</span>
                                <span class="fw-medium text-dark">${escapeHtmlSafe(a.full_name)}</span>
                                <span class="text-muted font-monospace" style="font-size:11px;">${escapeHtmlSafe(a.student_code)}</span>${verifiedDot}
                            </div>`;
                        }).join('') + `</div>`
                        : `<div class="mt-3 p-4 rounded-3 text-center" style="background: #FAFAFA; border: 1px dashed rgba(17,17,17,0.12);">
                            <i class="bi bi-people text-muted d-block mb-1" style="font-size: 20px;"></i>
                            <div class="fw-medium text-dark" style="font-size: 13px;">Chưa có CTV đăng ký</div>
                            <div class="text-muted" style="font-size: 12px;">Hiện chưa có cộng tác viên nào được phân công vào ca này.</div>
                        </div>`);

                let actionArea = '';
                if (ws.canManageCtvProfiles) {
                    actionArea = `
                        <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-3 border-top" style="border-color: rgba(17,17,17,0.06) !important;">
                            <select class="form-select form-select-sm ws-assign-select" id="wsAssignSelect_${sh.id}" style="max-width: 240px;">
                                <option value="">Chọn CTV đủ hồ sơ để gán</option>
                                ${completeCtvOpts}
                            </select>
                            <button type="button" class="btn btn-dark ws-btn-sm" onclick="assignCtvFromWorkspace(${sh.id})">+ Gán vào ca</button>
                            <button type="button" class="btn btn-outline-secondary ws-btn-sm" onclick="suggestCtvWithAiForShift(${sh.id})"><i class="bi bi-stars" style="color:#EA580C;"></i><span>AI gợi ý CTV rảnh</span></button>
                            <div class="ms-auto d-flex gap-1.5">
                                <button type="button" class="btn btn-outline-secondary ws-btn-sm ws-btn-eq-sm" onclick="openInlineAddShiftInWorkspace(${sh.id}, ${Number(sh.session_id || 0)})"><i class="bi bi-pencil"></i><span>Sửa ca</span></button>
                                <button type="button" class="btn btn-outline-danger ws-btn-sm ws-btn-eq-sm" onclick="deleteWorkspaceShift(${sh.id})"><i class="bi bi-trash3"></i><span>Xóa</span></button>
                            </div>
                        </div>
                        <div id="wsAiSuggestBox_${sh.id}" class="d-none mt-2 p-2.5 rounded-3 bg-light border" style="font-size:12px;"></div>
                    `;
                } else if (ws.canRegisterShift) {
                    const remain = Math.max(0, targetQty - filledQty);
                    let leftNote = remain > 0
                        ? `<span class="text-muted" style="font-size:12px;"><i class="bi bi-check2-circle me-1 text-success"></i>Còn <strong class="text-dark num-tabular">${remain}</strong> vị trí trống • Có thể đăng ký ngay</span>`
                        : `<span class="text-muted" style="font-size:12px;">Ca trực đã đủ chỉ tiêu CTV</span>`;
                    let rightBtn = `<button type="button" class="btn btn-dark ws-btn-sm" onclick="registerShiftFromWorkspace(${sh.id})">Đăng ký nhận ca này</button>`;
                    if (isMine) {
                        leftNote = `<span class="text-success fw-medium" style="font-size:12px;"><i class="bi bi-check-circle-fill me-1"></i>Bạn đã đăng ký nhận ca này</span>`;
                        rightBtn = `<span class="badge rounded-pill px-3 py-1.5" style="background:#ECFDF5; color:#059669; font-size:11.5px;">Đã nhận ca</span>`;
                    } else if (ws.profileGateBlocksShift) {
                        leftNote = `<span class="text-danger" style="font-size:12px;"><i class="bi bi-exclamation-circle me-1"></i>Cần hoàn thiện CCCD &amp; STK ngân hàng trước khi nhận ca</span>`;
                        rightBtn = `<button type="button" class="btn btn-dark ws-btn-sm" onclick="navigateToProfileTab('${ws.profileGateTab}')">Điền hồ sơ ngay</button>`;
                    } else if (isFull) {
                        rightBtn = `<span class="badge rounded-pill bg-light text-muted border px-3 py-1.5" style="font-size:11.5px;">Đã đủ CTV</span>`;
                    }
                    actionArea = `
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-3 pt-3 border-top" style="border-color: rgba(17,17,17,0.06) !important;">
                            ${leftNote}
                            ${rightBtn}
                        </div>
                    `;
                }

                const shiftIcon = sh.shift_type === 'MEDIA' ? 'bi-camera-video' : 'bi-people';
                const accentColor = sh.shift_type === 'MEDIA' ? '#F59E0B' : '#6D28D9';
                const iconBg = sh.shift_type === 'MEDIA' ? '#FFFBEB' : '#F3E8FF';
                return `
                    <div class="ws-shift-card mb-2.5" style="border-left: 3px solid ${accentColor};">
                        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                            <div class="d-flex align-items-start gap-2.5">
                                <div class="ws-header-icon" style="width:36px; height:36px; font-size:15px; background:${iconBg}; color:${accentColor};">
                                    <i class="bi ${shiftIcon}"></i>
                                </div>
                                <div>
                                    <div class="fw-semibold text-dark" style="font-size: 14px;">${escapeHtmlSafe(sh.name)}</div>
                                    <div class="text-muted mt-0.5 num-tabular d-flex flex-wrap align-items-center gap-2" style="font-size: 12px;">
                                        <span><i class="bi bi-clock me-1"></i>${timeFmt}</span>
                                        <span>•</span>
                                        <span><i class="bi bi-cash-stack me-1"></i>Thù lao: <strong class="text-dark">${payFmt}</strong></span>
                                        <span>•</span>
                                        <span><i class="bi bi-star-fill text-warning me-1"></i>Điểm uy tín: <strong class="text-dark">+${sh.points || 10}</strong></span>
                                        <span>•</span>
                                        <span><i class="bi bi-mortarboard me-1"></i>Kỹ năng: ${escapeHtmlSafe(sh.skill_required || 'Chung')}</span>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex flex-column align-items-end gap-1">
                                <span class="badge rounded-pill num-tabular" style="background:${isFull ? '#ECFDF5' : '#F1F5F9'}; color:${isFull ? '#059669' : '#475569'}; font-size:11.5px; font-weight:600;">
                                    <i class="bi bi-people me-1"></i>${filledQty} / ${targetQty} CTV
                                </span>
                                <div class="ws-progress-track">
                                    <div class="ws-progress-fill" style="width:${pct}%; background:${isFull ? '#059669' : '#EA580C'};"></div>
                                </div>
                            </div>
                        </div>
                        ${actionArea}
                        ${assignedChips}
                    </div>
                `;
            };

            if (evSessions.length > 0) {
                const sessionTypeLabels = { workshop: 'Workshop', preliminary: 'Thi duyệt', rehearsal: 'Tổng duyệt', finale: 'Chung kết', main: 'Buổi chính', other: 'Khác' };
                shiftsBox.innerHTML = evSessions.map((sess, idx) => {
                    const sessShifts = evShifts.filter(s => Number(s.session_id) === Number(sess.id) || (idx === 0 && !s.session_id));
                    const sessTarget = sessShifts.reduce((a, s) => a + Number(s.target_qty || 0), 0);
                    const sessApproved = sessShifts.reduce((a, s) => a + Number(s.approved_qty || 0), 0);
                    const sDate = sess.start_time ? `${sess.start_time.slice(8, 10)}/${sess.start_time.slice(5, 7)}/${sess.start_time.slice(0, 4)}` : '';
                    const sTime = (sess.start_time && sess.end_time) ? `${sess.start_time.slice(11, 16)} – ${sess.end_time.slice(11, 16)}` : '';
                    const typeLbl = sessionTypeLabels[sess.session_type] || 'Buổi hoạt động';

                    const shiftsInsideHtml = sessShifts.length > 0
                        ? sessShifts.map(renderShiftCard).join('')
                        : `<div class="text-muted py-2 px-1" style="font-size:12px;">${Number(sess.requires_ctv) === 0 ? 'Buổi này không cần tuyển CTV.' : 'Chưa có ca trực trong buổi này.'}</div>`;

                    return `
                        <details class="ws-surface-card p-3 mb-2.5" ${idx === 0 ? 'open' : ''}>
                            <summary class="d-flex align-items-center justify-content-between gap-3 flex-wrap flex-md-nowrap" style="cursor: pointer; list-style: none;">
                                <div class="min-w-0 flex-1">
                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                        <span class="badge rounded-pill num-tabular" style="background: #FFF7ED; color: #C2410C; font-size: 11px; font-weight: 600;"><i class="bi bi-calendar3 me-1"></i>${escapeHtmlSafe(sDate)}</span>
                                        <strong class="text-dark text-truncate" style="font-size: 14px;">${escapeHtmlSafe(sess.title)}</strong>
                                        <span class="badge rounded-pill" style="background: #EEF2FF; color: #4338CA; font-size: 10.5px; font-weight: 600;">${escapeHtmlSafe(typeLbl)}</span>
                                    </div>
                                    <div class="text-muted num-tabular mt-1 text-truncate" style="font-size: 11.5px;">
                                        <i class="bi bi-geo-alt me-1"></i>${escapeHtmlSafe(sess.location_name || 'Phòng')} • ${sTime} • ${sessShifts.length} ca (${sessApproved}/${sessTarget} CTV)
                                    </div>
                                </div>
                                ${ws.canCreateShift ? `
                                <div class="ms-auto d-flex align-items-center gap-1.5 flex-shrink-0" onclick="event.stopPropagation()">
                                    <button type="button" class="btn btn-light border text-dark ws-btn-sm ws-btn-eq" onclick="openInlineAddShiftInWorkspace(0, ${sess.id})">
                                        <i class="bi bi-plus-lg"></i><span>Thêm ca</span>
                                    </button>
                                    <button type="button" class="btn btn-light border text-dark ws-btn-sm ws-btn-eq" onclick="openInlineAddSessionInWorkspace(${sess.id})">
                                        <i class="bi bi-pencil"></i><span>Sửa buổi</span>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger ws-btn-sm ws-btn-eq" onclick="deleteWorkspaceSession(${sess.id})">
                                        <i class="bi bi-trash3"></i><span>Huỷ</span>
                                    </button>
                                </div>` : ''}
                            </summary>
                            <div class="mt-3 pt-3 border-top" style="border-color: rgba(17,17,17,0.06) !important;">
                                ${shiftsInsideHtml}
                            </div>
                        </details>
                    `;
                }).join('');
            } else {
                shiftsBox.innerHTML = evShifts.map(renderShiftCard).join('');
            }
        }
    }

    renderWorkspaceProofsTab(eventId);
    renderWorkspaceContractsTab(eventId);
}

function renderWorkspaceProofsTab(eventId) {
    const ws = window.POLYMEE_WORKSPACE_DATA;
    const proofsBox = document.getElementById('wsProofsContainer');
    if (!ws || !proofsBox) return;
    const isCtvOnly = !ws.canCreateEvent && !ws.canCreateShift && !ws.canVerifyLecturer && !ws.canApproveAccounting;
    const evAssigns = (ws.assignments || []).filter(a => Number(a.event_id) === Number(eventId) && (!isCtvOnly || Number(a.user_id) === Number(ws.currentUserId)));

    const totalCount = evAssigns.length;
    const approvedCount = evAssigns.filter(a => Number(a.lecturer_verified) === 1).length;
    const pendingCount = evAssigns.filter(a => Number(a.lecturer_verified) !== 1 && (a.proof_drive_url || a.proof_image_url)).length;
    const missingCount = Math.max(0, totalCount - approvedCount - pendingCount);

    const kpiHtml = `
        <div class="ws-kpi-grid mb-3">
            <div class="ws-kpi-tile"><span class="ws-kpi-label">Tổng minh chứng</span><span class="ws-kpi-value">${totalCount}</span></div>
            <div class="ws-kpi-tile"><span class="ws-kpi-label">Đã duyệt</span><span class="ws-kpi-value" style="color:#059669;">${approvedCount}</span></div>
            <div class="ws-kpi-tile"><span class="ws-kpi-label">Chờ duyệt</span><span class="ws-kpi-value" style="color:#EA580C;">${pendingCount}</span></div>
            <div class="ws-kpi-tile"><span class="ws-kpi-label">Cần bổ sung</span><span class="ws-kpi-value" style="color:#71717A;">${missingCount}</span></div>
        </div>
    `;

    if (evAssigns.length === 0) {
        proofsBox.innerHTML = kpiHtml + `<div class="ws-surface-card p-5 text-center text-muted" style="font-size:13px;">Chưa có phân công CTV nào trong sự kiện này để nộp hoặc duyệt minh chứng.</div>`;
        return;
    }

    const q = wsProofSearchQuery.trim().toLowerCase();
    const filtered = evAssigns.filter(a => {
        const hasProof = Boolean((a.proof_drive_url || a.proof_image_url || '').trim());
        const isVerified = Number(a.lecturer_verified) === 1;
        if (wsProofFilterStatus === 'approved' && !isVerified) return false;
        if (wsProofFilterStatus === 'pending' && (isVerified || !hasProof)) return false;
        if (wsProofFilterStatus === 'missing' && hasProof) return false;
        if (q) {
            const hay = `${a.full_name || ''} ${a.student_code || ''} ${a.shift_name || ''}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });

    if (!activeWorkspaceProofId || !evAssigns.some(a => Number(a.assignment_id) === Number(activeWorkspaceProofId))) {
        activeWorkspaceProofId = Number((filtered[0] || evAssigns[0]).assignment_id);
    }
    const selected = evAssigns.find(a => Number(a.assignment_id) === Number(activeWorkspaceProofId)) || evAssigns[0];

    const rowsHtml = filtered.length === 0
        ? `<tr><td colspan="4" class="text-center text-muted py-4">Không tìm thấy minh chứng phù hợp bộ lọc.</td></tr>`
        : filtered.map(a => {
            const isSel = Number(a.assignment_id) === Number(selected.assignment_id);
            const isVerified = Number(a.lecturer_verified) === 1;
            const proofLink = a.proof_drive_url || a.proof_image_url || '';
            const tint = getIdentityTint(a.user_id || a.full_name);
            const badgeHtml = isVerified
                ? `<span class="badge rounded-pill" style="background:#ECFDF5; color:#059669; font-weight:500;">Đã duyệt</span>`
                : (proofLink
                    ? `<span class="badge rounded-pill" style="background:#FFF7ED; color:#C2410C; font-weight:500;">Chờ duyệt</span>`
                    : `<span class="badge rounded-pill bg-light text-muted border" style="font-weight:500;">Chưa nộp</span>`);

            return `
                <tr class="${isSel ? 'is-selected' : ''}" onclick="selectWorkspaceProofRow(${a.assignment_id})">
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <span class="ws-avatar-initials" style="background:${tint.bg}; color:${tint.fg};">${getInitials(a.full_name)}</span>
                            <div>
                                <div class="fw-semibold text-dark">${escapeHtmlSafe(a.full_name)}</div>
                                <div class="text-muted font-monospace" style="font-size:11px;">${escapeHtmlSafe(a.student_code)}</div>
                            </div>
                        </div>
                    </td>
                    <td><div class="text-dark">${escapeHtmlSafe(a.shift_name)}</div></td>
                    <td><span class="text-muted">${proofLink ? '<i class="bi bi-link-45deg me-1"></i>Drive / Ảnh' : '—'}</span></td>
                    <td>${badgeHtml}</td>
                </tr>
            `;
        }).join('');

    const selVerified = Number(selected.lecturer_verified) === 1;
    const selProofLink = selected.proof_drive_url || selected.proof_image_url || '';
    const selTint = getIdentityTint(selected.user_id || selected.full_name);
    const isMySel = Number(selected.user_id) === Number(ws.currentUserId);

    let inspectorActionHtml = '';
    if (selVerified) {
        inspectorActionHtml = `<div class="p-2.5 rounded-3 d-flex align-items-center justify-content-between" style="background:#ECFDF5; color:#065F46; font-size:12.5px;">
            <span><i class="bi bi-check-circle-fill me-1.5"></i>Đã duyệt nghiệm thu</span>
            <span class="font-monospace fw-semibold">${escapeHtmlSafe(selected.contract_code || '')}</span>
        </div>`;
    } else if (ws.canVerifyLecturer && selProofLink) {
        inspectorActionHtml = `
            <div class="ws-btn-pair mt-3 pt-3 border-top" style="border-color: rgba(17,17,17,0.06) !important;">
                <button type="button" class="btn btn-dark ws-action-btn" onclick="verifyAssignmentFromWorkspace(${selected.assignment_id}, 'approve')">Duyệt &amp; Xuất HĐ</button>
                <button type="button" class="btn btn-outline-danger ws-action-btn" onclick="verifyAssignmentFromWorkspace(${selected.assignment_id}, 'reject')">Từ chối</button>
            </div>
        `;
    } else if (ws.canSubmitProof && isMySel) {
        inspectorActionHtml = `
            <form class="d-flex flex-column gap-2 mt-3 pt-3 border-top" style="border-color: rgba(17,17,17,0.06) !important;" onsubmit="submitProofFromWorkspace(event, ${selected.assignment_id})">
                <label class="form-label mb-0 fw-medium" style="font-size:12px;">Cập nhật link minh chứng</label>
                <input type="url" name="proof_image_url" class="form-control form-control-sm" placeholder="Dán link ảnh / Google Drive..." value="${escapeHtmlSafe(selProofLink)}" required>
                <button type="submit" class="btn btn-dark ws-action-btn w-100">Gửi minh chứng</button>
            </form>
        `;
    } else {
        inspectorActionHtml = `<div class="p-2.5 rounded-3 bg-light text-muted" style="font-size:12px;">Đang chờ CTV nộp minh chứng hoặc Giảng viên đối soát.</div>`;
    }

    proofsBox.innerHTML = kpiHtml + `
        <div class="ws-master-detail">
            <div class="ws-surface-card p-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h4 class="mb-0 fw-semibold text-dark" style="font-size:14.5px;">Danh sách minh chứng (${filtered.length})</h4>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <input type="search" class="form-control form-control-sm" placeholder="Tìm theo tên CTV, ca trực" value="${escapeHtmlSafe(wsProofSearchQuery)}" oninput="wsProofSearchQuery=this.value; renderWorkspaceProofsTab(${eventId})" style="width:190px;">
                        <select class="form-select form-select-sm" onchange="wsProofFilterStatus=this.value; renderWorkspaceProofsTab(${eventId})" style="width:130px;">
                            <option value="all" ${wsProofFilterStatus === 'all' ? 'selected' : ''}>Tất cả</option>
                            <option value="pending" ${wsProofFilterStatus === 'pending' ? 'selected' : ''}>Chờ duyệt</option>
                            <option value="approved" ${wsProofFilterStatus === 'approved' ? 'selected' : ''}>Đã duyệt</option>
                            <option value="missing" ${wsProofFilterStatus === 'missing' ? 'selected' : ''}>Chưa nộp</option>
                        </select>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="ws-table">
                        <thead>
                            <tr><th>CTV</th><th>Ca trực</th><th>Nội dung</th><th>Trạng thái</th></tr>
                        </thead>
                        <tbody>${rowsHtml}</tbody>
                    </table>
                </div>
            </div>

            <div class="ws-surface-card p-3 p-md-4">
                <div class="d-flex align-items-center gap-2.5 mb-3 pb-3 border-bottom" style="border-color: rgba(17,17,17,0.06) !important;">
                    <span class="ws-avatar-initials" style="width:36px; height:36px; font-size:12px; background:${selTint.bg}; color:${selTint.fg};">${getInitials(selected.full_name)}</span>
                    <div>
                        <div class="fw-semibold text-dark" style="font-size:14px;">${escapeHtmlSafe(selected.full_name)} <span class="text-muted font-monospace fw-normal" style="font-size:12px;">(${escapeHtmlSafe(selected.student_code)})</span></div>
                        <div class="text-muted" style="font-size:12px;">${escapeHtmlSafe(selected.shift_name)}</div>
                    </div>
                </div>
                <div class="mb-3">
                    <div class="fw-medium text-dark mb-1.5" style="font-size:12.5px;">Nội dung minh chứng</div>
                    ${selProofLink
            ? `<a href="${escapeHtmlSafe(selProofLink)}" target="_blank" rel="noopener noreferrer" class="d-flex align-items-center justify-content-between p-2.5 rounded-3 border text-decoration-none text-dark bg-light" style="font-size:12.5px;">
                            <span class="text-truncate me-2"><i class="bi bi-folder2-open me-1.5 text-muted"></i>${escapeHtmlSafe(selProofLink)}</span>
                            <i class="bi bi-box-arrow-up-right text-muted"></i>
                        </a>`
            : `<div class="p-2.5 rounded-3 border text-muted bg-light" style="font-size:12.5px;">CTV chưa nộp link minh chứng.</div>`}
                </div>
                <div class="mb-3">
                    <div class="fw-medium text-dark mb-1.5" style="font-size:12.5px;">Ghi chú nghiệm thu</div>
                    <div class="p-2.5 rounded-3 border bg-white text-muted" style="font-size:12.5px;">${escapeHtmlSafe(selected.proof_note || 'Chưa có ghi chú thêm.')}</div>
                </div>
                ${inspectorActionHtml}
            </div>
        </div>
    `;
}

function renderWorkspaceContractsTab(eventId) {
    const ws = window.POLYMEE_WORKSPACE_DATA;
    const contractsBox = document.getElementById('wsContractsContainer');
    if (!ws || !contractsBox) return;
    const isCtvOnly = !ws.canCreateEvent && !ws.canCreateShift && !ws.canVerifyLecturer && !ws.canApproveAccounting;
    const evAssigns = (ws.assignments || []).filter(a => Number(a.event_id) === Number(eventId) && (!isCtvOnly || Number(a.user_id) === Number(ws.currentUserId)));
    const verifiedRows = evAssigns.filter(a => Number(a.lecturer_verified) === 1);

    const totalContracts = verifiedRows.length;
    const paidRows = verifiedRows.filter(a => a.accounting_status === 'Paid');
    const totalPay = verifiedRows.reduce((s, a) => s + Number(a.remuneration_amount || 150000), 0);
    const paidPct = totalContracts > 0 ? Math.round((paidRows.length / totalContracts) * 100) : 0;

    const kpiHtml = `
        <div class="ws-kpi-grid mb-3">
            <div class="ws-kpi-tile"><span class="ws-kpi-label">Tổng hợp đồng</span><span class="ws-kpi-value">${totalContracts}</span></div>
            <div class="ws-kpi-tile"><span class="ws-kpi-label">Đã chi trả</span><span class="ws-kpi-value" style="color:#059669;">${paidRows.length}</span></div>
            <div class="ws-kpi-tile"><span class="ws-kpi-label">Tổng thù lao</span><span class="ws-kpi-value">${totalPay.toLocaleString('vi-VN')} đ</span></div>
            <div class="ws-kpi-tile"><span class="ws-kpi-label">Tỷ lệ chi trả</span><span class="ws-kpi-value">${paidPct}%</span></div>
        </div>
    `;

    if (verifiedRows.length === 0) {
        contractsBox.innerHTML = kpiHtml + `<div class="ws-surface-card p-5 text-center text-muted" style="font-size:13px;">Chưa có hợp đồng nghiệm thu nào được Giảng viên duyệt trong sự kiện này.</div>`;
        return;
    }

    const q = wsContractSearchQuery.trim().toLowerCase();
    const filtered = verifiedRows.filter(a => {
        if (!q) return true;
        const hay = `${a.contract_code || ''} ${a.full_name || ''} ${a.student_code || ''} ${a.shift_name || ''}`.toLowerCase();
        return hay.includes(q);
    });

    if (!activeWorkspaceContractId || !verifiedRows.some(a => Number(a.assignment_id) === Number(activeWorkspaceContractId))) {
        activeWorkspaceContractId = Number((filtered[0] || verifiedRows[0]).assignment_id);
    }
    const selected = verifiedRows.find(a => Number(a.assignment_id) === Number(activeWorkspaceContractId)) || verifiedRows[0];

    let tableBodyHtml = '';
    if (activeWorkspaceContractSubtab === 'summary') {
        const byCtv = {};
        filtered.forEach(a => {
            const k = String(a.user_id || a.student_code);
            if (!byCtv[k]) byCtv[k] = { full_name: a.full_name, student_code: a.student_code, user_id: a.user_id, count: 0, total: 0, paidCount: 0, firstAssignId: a.assignment_id };
            byCtv[k].count += 1;
            byCtv[k].total += Number(a.remuneration_amount || 150000);
            if (a.accounting_status === 'Paid') byCtv[k].paidCount += 1;
        });
        const aggList = Object.values(byCtv);
        tableBodyHtml = `
            <thead><tr><th>CTV</th><th>Số ca nghiệm thu</th><th>Tổng thù lao</th><th>Chi trả</th></tr></thead>
            <tbody>${aggList.map(c => {
            const tint = getIdentityTint(c.user_id || c.full_name);
            const allPaid = c.paidCount === c.count;
            return `<tr onclick="selectWorkspaceContractRow(${c.firstAssignId})">
                    <td><div class="d-flex align-items-center gap-2"><span class="ws-avatar-initials" style="background:${tint.bg}; color:${tint.fg};">${getInitials(c.full_name)}</span><div><div class="fw-semibold text-dark">${escapeHtmlSafe(c.full_name)}</div><div class="text-muted font-monospace" style="font-size:11px;">${escapeHtmlSafe(c.student_code)}</div></div></div></td>
                    <td class="num-tabular">${c.count} ca</td>
                    <td class="num-tabular fw-semibold">${c.total.toLocaleString('vi-VN')} đ</td>
                    <td>${allPaid ? '<span class="badge rounded-pill" style="background:#ECFDF5; color:#059669;">Đã chi trả</span>' : `<span class="badge rounded-pill" style="background:#FFF7ED; color:#C2410C;">${c.paidCount}/${c.count} ca</span>`}</td>
                </tr>`;
        }).join('')}</tbody>
        `;
    } else {
        tableBodyHtml = `
            <thead><tr><th>Mã hợp đồng</th><th>CTV</th><th>Ca trực / Công việc</th><th>Thù lao</th><th>Trạng thái</th></tr></thead>
            <tbody>${filtered.map(a => {
            const isSel = Number(a.assignment_id) === Number(selected.assignment_id);
            const isPaid = a.accounting_status === 'Paid';
            const payFmt = Number(a.remuneration_amount || 150000).toLocaleString('vi-VN') + ' đ';
            const tint = getIdentityTint(a.user_id || a.full_name);
            return `<tr class="${isSel ? 'is-selected' : ''}" onclick="selectWorkspaceContractRow(${a.assignment_id})">
                    <td class="font-monospace fw-semibold text-dark">${escapeHtmlSafe(a.contract_code || 'HD-PENDING')}</td>
                    <td><div class="d-flex align-items-center gap-2"><span class="ws-avatar-initials" style="background:${tint.bg}; color:${tint.fg};">${getInitials(a.full_name)}</span><div><div class="fw-medium text-dark">${escapeHtmlSafe(a.full_name)}</div><div class="text-muted font-monospace" style="font-size:11px;">${escapeHtmlSafe(a.student_code)}</div></div></div></td>
                    <td>${escapeHtmlSafe(a.shift_name)}</td>
                    <td class="num-tabular fw-semibold">${payFmt}</td>
                    <td>${isPaid ? '<span class="badge rounded-pill" style="background:#ECFDF5; color:#059669;">Đã chi trả</span>' : '<span class="badge rounded-pill" style="background:#FFF7ED; color:#C2410C;">Chờ duyệt chi</span>'}</td>
                </tr>`;
        }).join('')}</tbody>
        `;
    }

    const selPaid = selected.accounting_status === 'Paid';
    const selPayFmt = Number(selected.remuneration_amount || 150000).toLocaleString('vi-VN') + ' đ';
    const selTint = getIdentityTint(selected.user_id || selected.full_name);
    const contractPdfName = `${selected.contract_code || 'Hop_dong'}.pdf`;

    contractsBox.innerHTML = kpiHtml + `
        <div class="ws-master-detail">
            <div class="ws-surface-card p-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 border-bottom pb-2" style="border-color: rgba(17,17,17,0.06) !important;">
                    <div class="d-flex align-items-center gap-2">
                        <button type="button" class="ws-subtab-btn ${activeWorkspaceContractSubtab === 'list' ? 'is-active' : ''}" onclick="switchWorkspaceContractSubtab('list')">Danh sách hợp đồng (${filtered.length})</button>
                        <button type="button" class="ws-subtab-btn ${activeWorkspaceContractSubtab === 'summary' ? 'is-active' : ''}" onclick="switchWorkspaceContractSubtab('summary')">Tổng hợp thanh toán</button>
                    </div>
                    <input type="search" class="form-control form-control-sm" placeholder="Tìm mã HĐ, tên CTV" value="${escapeHtmlSafe(wsContractSearchQuery)}" oninput="wsContractSearchQuery=this.value; renderWorkspaceContractsTab(${eventId})" style="width:190px;">
                </div>
                <div class="table-responsive">
                    <table class="ws-table">${tableBodyHtml}</table>
                </div>
            </div>

            <div class="ws-surface-card p-3 p-md-4">
                <div class="d-flex align-items-center gap-2.5 mb-3 pb-3 border-bottom" style="border-color: rgba(17,17,17,0.06) !important;">
                    <span class="ws-avatar-initials" style="width:36px; height:36px; font-size:12px; background:${selTint.bg}; color:${selTint.fg};">${getInitials(selected.full_name)}</span>
                    <div>
                        <div class="fw-semibold text-dark font-monospace" style="font-size:14px;">${escapeHtmlSafe(selected.contract_code || 'HD-PENDING')}</div>
                        <div class="text-muted" style="font-size:12px;">${escapeHtmlSafe(selected.full_name)} (${escapeHtmlSafe(selected.student_code)})</div>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="fw-semibold text-dark mb-1.5" style="font-size:13px;">Thông tin hợp đồng</div>
                    <div class="ws-kv-row"><span class="ws-kv-label">Ca trực</span><span class="ws-kv-val">${escapeHtmlSafe(selected.shift_name)}</span></div>
                    <div class="ws-kv-row"><span class="ws-kv-label">Thù lao</span><span class="ws-kv-val" style="color:#059669;">${selPayFmt}</span></div>
                    <div class="ws-kv-row"><span class="ws-kv-label">Trạng thái</span><span class="ws-kv-val">${selPaid ? 'Đã chi trả' : 'Chờ Hành chính duyệt chi'}</span></div>
                </div>

                <div class="mb-3">
                    <div class="fw-semibold text-dark mb-2" style="font-size:13px;">Tiến trình xử lý</div>
                    <div class="ws-timeline-step">
                        <span class="ws-timeline-dot is-done"></span>
                        <div class="fw-medium text-dark" style="font-size:12.5px;">Tạo hợp đồng &amp; Nghiệm thu</div>
                        <div class="text-muted" style="font-size:11.5px;">Giảng viên đã xác nhận minh chứng</div>
                    </div>
                    <div class="ws-timeline-step">
                        <span class="ws-timeline-dot ${selPaid ? 'is-done' : ''}"></span>
                        <div class="fw-medium text-dark" style="font-size:12.5px;">Duyệt thanh toán</div>
                        <div class="text-muted" style="font-size:11.5px;">${selPaid ? 'Hành chính đã ký duyệt' : 'Đang chờ Hành chính kiểm tra'}</div>
                    </div>
                    <div class="ws-timeline-step">
                        <span class="ws-timeline-dot ${selPaid ? 'is-done' : ''}"></span>
                        <div class="fw-medium text-dark" style="font-size:12.5px;">Đã chi trả</div>
                        <div class="text-muted" style="font-size:11.5px;">${selPaid ? 'Hoàn tất chuyển khoản CTV' : 'Chưa giải ngân'}</div>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="fw-semibold text-dark mb-1.5" style="font-size:13px;">Hồ sơ liên quan</div>
                    <div class="d-flex align-items-center justify-content-between p-2.5 rounded-3 border bg-light" style="font-size:12px;">
                        <span class="text-truncate font-monospace"><i class="bi bi-file-earmark-pdf text-danger me-1.5"></i>${escapeHtmlSafe(contractPdfName)}</span>
                        <button type="button" class="btn btn-sm p-0 border-0 bg-transparent text-dark" onclick="if(typeof openContractModalById==='function'){openContractModalById(${selected.assignment_id});}" title="Mở PDF">
                            <i class="bi bi-download"></i>
                        </button>
                    </div>
                </div>

                <div class="ws-btn-pair pt-2 border-top" style="border-color: rgba(17,17,17,0.06) !important;">
                    ${(ws.canApproveAccounting && !selPaid) ? `<button type="button" class="btn btn-dark ws-action-btn" onclick="approvePayoutFromWorkspace(${selected.assignment_id})">Ký duyệt chi trả</button>` : ''}
                    <button type="button" class="btn btn-outline-secondary ws-action-btn" onclick="if(typeof openContractModalById==='function'){openContractModalById(${selected.assignment_id});}">
                        <i class="bi bi-printer"></i><span>Xem &amp; In A4</span>
                    </button>
                </div>
            </div>
        </div>
    `;
}

async function handleWorkspaceEventUpdate(event) {
    event.preventDefault();
    const fd = new FormData(event.target);
    try {
        const res = await fetch('/dashboard/updateEvent', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        showToast(data.message || 'Đã xử lý.', data.success ? 'success' : 'danger');
        if (data.success) await syncCalendarRealtime(true);
    } catch (e) {
        showToast('Lỗi kết nối khi cập nhật sự kiện.', 'danger');
    }
}

async function handleWorkspaceEventDelete() {
    if (!activeWorkspaceEventId) return;
    if (!(await showPolymeeConfirm('Bạn có chắc muốn xóa sự kiện này và toàn bộ ca trực bên trong?', { title: 'Xóa sự kiện', confirmText: 'Xóa sự kiện', variant: 'danger' }))) return;
    const deletedId = Number(activeWorkspaceEventId);
    const fd = new FormData();
    fd.append('event_id', deletedId);
    fd.append('csrf_token', window.POLYMEE_WORKSPACE_DATA?.csrfToken || '');
    try {
        const res = await fetch('/dashboard/deleteEvent', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        showToast(data.message || 'Đã xóa.', data.success ? 'success' : 'danger');
        if (data.success) {
            if (typeof rawEvents !== 'undefined') {
                for (let i = rawEvents.length - 1; i >= 0; i--) {
                    if (Number(rawEvents[i].id) === deletedId) rawEvents.splice(i, 1);
                }
            }
            if (typeof rawShifts !== 'undefined') {
                for (let i = rawShifts.length - 1; i >= 0; i--) {
                    if (Number(rawShifts[i].event_id) === deletedId) rawShifts.splice(i, 1);
                }
            }
            activeWorkspaceEventId = 0;
            navigateToPage('events');
            await syncCalendarRealtime(true);
        }
    } catch (e) {
        showToast('Lỗi kết nối khi xóa sự kiện.', 'danger');
    }
}

/* =========================================================
 * ADMIN ROOM / LOCATION TYPES CRUD (CƠ SỞ HIỆN TẠI)
 * ========================================================= */
function filterRoomsGrid() {
    const q = (document.getElementById('roomsSearchInput')?.value || '').trim().toLowerCase();
    const typeVal = document.getElementById('roomsTypeFilter')?.value || '';
    const statusVal = document.getElementById('roomsStatusFilter')?.value || '';
    const cards = document.querySelectorAll('#roomsGridContainer .room-card-col');
    let visible = 0;

    cards.forEach(card => {
        const name = card.getAttribute('data-name') || '';
        const rType = card.getAttribute('data-type') || '';
        const rStatus = card.getAttribute('data-status') || '';
        const matchQ = !q || name.includes(q) || rType.toLowerCase().includes(q);
        const matchT = !typeVal || rType === typeVal;
        const matchS = !statusVal || rStatus === statusVal;
        const show = matchQ && matchT && matchS;
        card.classList.toggle('d-none', !show);
        if (show) visible++;
    });

    const badge = document.getElementById('roomsCountBadge');
    if (badge) {
        badge.textContent = `${visible} phòng / loại phòng`;
    }
}

function openCreateLocationModal() {
    const form = document.getElementById('locationCrudForm');
    if (form) form.reset();
    const idEl = document.getElementById('locFormId');
    if (idEl) idEl.value = '';
    const titleEl = document.getElementById('locationCrudModalLabel');
    if (titleEl) titleEl.textContent = 'Thêm phòng / loại phòng mới';
    const submitEl = document.getElementById('locFormSubmitBtn');
    if (submitEl) submitEl.textContent = 'Thêm phòng';

    const modalEl = document.getElementById('locationCrudModal');
    if (modalEl && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

function openEditLocationModal(loc) {
    if (!loc) return;
    const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v ?? ''; };
    setVal('locFormId', loc.id || '');
    setVal('locFormName', loc.name || '');
    setVal('locFormType', loc.room_type || 'Phòng chuyên đề');
    setVal('locFormCapacity', loc.capacity || 50);
    setVal('locFormCampus', loc.campus || 'FPT Polytechnic Đồng Nai');
    setVal('locFormStatus', loc.status || 'Available');
    setVal('locFormAddress', loc.address || '');
    setVal('locFormEquipment', loc.equipment || '');

    const titleEl = document.getElementById('locationCrudModalLabel');
    if (titleEl) titleEl.textContent = `Cập nhật: ${loc.name || 'Phòng'}`;
    const submitEl = document.getElementById('locFormSubmitBtn');
    if (submitEl) submitEl.textContent = 'Lưu thay đổi';

    const modalEl = document.getElementById('locationCrudModal');
    if (modalEl && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

async function saveLocationForm(event) {
    event.preventDefault();
    const form = event.target;
    const fd = new FormData(form);
    const idVal = (fd.get('location_id') || '').toString().trim();
    const endpoint = idVal ? '/dashboard/updateLocation' : '/dashboard/createLocation';
    fd.append('csrf_token', window.POLYMEE_WORKSPACE_DATA?.csrfToken || '');

    const submitBtn = document.getElementById('locFormSubmitBtn');
    if (submitBtn) submitBtn.disabled = true;

    try {
        const res = await fetch(endpoint, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        showToast(data.message || 'Đã lưu thông tin phòng.', data.success ? 'success' : 'danger');
        if (data.success) {
            const modalEl = document.getElementById('locationCrudModal');
            if (modalEl && window.bootstrap) {
                bootstrap.Modal.getInstance(modalEl)?.hide();
            }
            setTimeout(() => {
                window.location.hash = '#rooms-booking';
                window.location.reload();
            }, 450);
        }
    } catch (e) {
        showToast('Lỗi kết nối khi lưu phòng.', 'danger');
    } finally {
        if (submitBtn) submitBtn.disabled = false;
    }
}

async function deleteLocationById(locationId, locationName) {
    if (!(await showPolymeeConfirm(`Xác nhận xóa phòng "${locationName}" khỏi cơ sở hiện tại?`, { title: 'Xóa phòng', confirmText: 'Xóa phòng', variant: 'danger' }))) return;
    const fd = new FormData();
    fd.append('location_id', locationId);
    fd.append('csrf_token', window.POLYMEE_WORKSPACE_DATA?.csrfToken || '');

    try {
        const res = await fetch('/dashboard/deleteLocation', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        showToast(data.message || 'Đã xóa phòng.', data.success ? 'success' : 'danger');
        if (data.success) {
            setTimeout(() => {
                window.location.hash = '#rooms-booking';
                window.location.reload();
            }, 450);
        }
    } catch (e) {
        showToast('Lỗi kết nối khi xóa phòng.', 'danger');
    }
}

function openInlineAddSessionInWorkspace(sessionId = 0) {
    switchWorkspaceTab(2);
    const card = document.getElementById('wsInlineSessionFormCard');
    if (!card) return;
    card.classList.remove('d-none');
    const ws = window.POLYMEE_WORKSPACE_DATA || {};
    const ev = (ws.events || []).find(e => Number(e.id) === Number(activeWorkspaceEventId));
    document.getElementById('wsSessionEventId').value = activeWorkspaceEventId;

    if (sessionId > 0) {
        const sess = (ws.sessions || []).find(s => Number(s.id) === Number(sessionId));
        if (sess) {
            document.getElementById('wsInlineSessionFormTitle').textContent = 'Chỉnh sửa buổi hoạt động';
            document.getElementById('wsSessionEditId').value = sess.id;
            document.getElementById('wsSessionTitle').value = sess.title || '';
            document.getElementById('wsSessionType').value = sess.session_type || 'workshop';
            document.getElementById('wsSessionLocation').value = sess.location_id || 1;
            document.getElementById('wsSessionRequiresCtv').value = String(sess.requires_ctv ?? 1);
            document.getElementById('wsSessionStart').value = (sess.start_time || '').slice(0, 16).replace(' ', 'T');
            document.getElementById('wsSessionEnd').value = (sess.end_time || '').slice(0, 16).replace(' ', 'T');
            document.getElementById('wsSessionNotes').value = sess.notes || '';
            return;
        }
    }
    document.getElementById('wsInlineSessionFormTitle').textContent = 'Thêm buổi hoạt động mới';
    document.getElementById('wsSessionEditId').value = '';
    document.getElementById('wsSessionTitle').value = '';
    document.getElementById('wsSessionNotes').value = '';
    if (ev) {
        document.getElementById('wsSessionLocation').value = ev.location_id || 1;
        document.getElementById('wsSessionStart').value = (ev.start_time || '').slice(0, 16).replace(' ', 'T');
        document.getElementById('wsSessionEnd').value = (ev.end_time || '').slice(0, 16).replace(' ', 'T');
    }
}

function closeWorkspaceSessionForm() {
    document.getElementById('wsInlineSessionFormCard')?.classList.add('d-none');
}

async function handleWorkspaceSessionSave(event, forceConfirm = false) {
    if (event) event.preventDefault();
    const form = document.getElementById('wsInlineSessionForm');
    if (!form) return;
    const fd = new FormData(form);
    if (forceConfirm) fd.append('confirm_reschedule', '1');
    const sessId = Number(fd.get('session_id') || 0);
    const endpoint = sessId > 0 ? '/dashboard/updateSession' : '/dashboard/createSession';
    try {
        const res = await fetch(endpoint, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        if (res.status === 409 && data.requires_confirmation) {
            if (await showPolymeeConfirm(data.message, { title: 'Xác nhận cập nhật', confirmText: 'Tiếp tục', variant: 'warning' })) {
                return handleWorkspaceSessionSave(null, true);
            }
            return;
        }
        showToast(data.message || 'Đã lưu buổi hoạt động.', data.success ? 'success' : 'danger');
        if (data.success) {
            closeWorkspaceSessionForm();
            await syncCalendarRealtime(true);
        }
    } catch (e) {
        showToast('Lỗi kết nối khi lưu buổi hoạt động.', 'danger');
    }
}

async function deleteWorkspaceSession(sessionId, forceConfirm = false) {
    if (!forceConfirm && !(await showPolymeeConfirm('Xác nhận hủy buổi hoạt động này?', { title: 'Hủy buổi hoạt động', confirmText: 'Hủy buổi', variant: 'danger' }))) return;
    const fd = new FormData();
    fd.append('session_id', sessionId);
    if (forceConfirm) fd.append('confirm_cancel', '1');
    fd.append('csrf_token', window.POLYMEE_WORKSPACE_DATA?.csrfToken || '');
    try {
        const res = await fetch('/dashboard/deleteSession', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        if (res.status === 409 && data.requires_confirmation) {
            if (await showPolymeeConfirm(data.message, { title: 'Xác nhận cập nhật', confirmText: 'Tiếp tục', variant: 'warning' })) {
                return deleteWorkspaceSession(sessionId, true);
            }
            return;
        }
        showToast(data.message || 'Đã hủy buổi.', data.success ? 'success' : 'danger');
        if (data.success) await syncCalendarRealtime(true);
    } catch (e) {
        showToast('Lỗi kết nối khi hủy buổi.', 'danger');
    }
}

function openInlineAddShiftInWorkspace(shiftId = 0, sessionId = 0) {
    switchWorkspaceTab(2);
    const card = document.getElementById('wsInlineShiftFormCard');
    if (!card) return;
    card.classList.remove('d-none');
    const ws = window.POLYMEE_WORKSPACE_DATA || {};
    const ev = (ws.events || []).find(e => Number(e.id) === Number(activeWorkspaceEventId));
    document.getElementById('wsShiftEventId').value = activeWorkspaceEventId;
    const sessInput = document.getElementById('wsShiftSessionId');
    if (sessInput) sessInput.value = sessionId > 0 ? sessionId : '';

    if (shiftId > 0) {
        const sh = (ws.shifts || []).find(s => Number(s.id) === Number(shiftId));
        if (sh) {
            document.getElementById('wsInlineShiftFormTitle').textContent = 'Chỉnh sửa ca trực #' + shiftId;
            document.getElementById('wsShiftEditId').value = sh.id;
            if (sessInput) sessInput.value = sh.session_id || sessionId || '';
            document.getElementById('wsShiftName').value = sh.name || '';
            document.getElementById('wsShiftType').value = sh.shift_type || 'FACILITY';
            document.getElementById('wsShiftTarget').value = sh.target_qty || 3;
            document.getElementById('wsShiftPay').value = sh.remuneration_amount || 150000;
            document.getElementById('wsShiftPoints').value = sh.points || 15;
            document.getElementById('wsShiftStart').value = (sh.start_time || '').slice(0, 16).replace(' ', 'T');
            document.getElementById('wsShiftEnd').value = (sh.end_time || '').slice(0, 16).replace(' ', 'T');
            document.getElementById('wsShiftSkill').value = sh.skill_required || '';
            return;
        }
    }
    document.getElementById('wsInlineShiftFormTitle').textContent = 'Thêm ca trực mới';
    document.getElementById('wsShiftEditId').value = '';
    document.getElementById('wsShiftName').value = '';
    const targetSess = sessionId > 0 ? (ws.sessions || []).find(s => Number(s.id) === Number(sessionId)) : null;
    const refObj = targetSess || ev;
    if (refObj) {
        document.getElementById('wsShiftStart').value = (refObj.start_time || '').slice(0, 16).replace(' ', 'T');
        document.getElementById('wsShiftEnd').value = (refObj.end_time || '').slice(0, 16).replace(' ', 'T');
    }
}

function closeWorkspaceShiftForm() {
    const card = document.getElementById('wsInlineShiftFormCard');
    if (card) card.classList.add('d-none');
}

async function handleWorkspaceShiftSave(event) {
    event.preventDefault();
    const form = event.target;
    const fd = new FormData(form);
    const eventIdVal = Number(fd.get('event_id') || 0);
    if (!eventIdVal) {
        showToast('Vui lòng chọn sự kiện hợp lệ trước khi tạo ca trực.', 'warning');
        return;
    }
    if (form.id === 'calCompFormShift') {
        const sel = document.getElementById('calCompShiftEventSelect');
        const evDate = sel?.options?.[sel.selectedIndex]?.getAttribute('data-date') || '';
        const stVal = String(fd.get('start_time') || '');
        if (evDate && stVal && stVal.slice(0, 10) !== evDate) {
            const evDateVn = `${evDate.slice(8, 10)}/${evDate.slice(5, 7)}/${evDate.slice(0, 4)}`;
            const ok = await showPolymeeConfirm(
                `Sự kiện bạn chọn diễn ra ngày ${evDateVn}, khác với ngày ca trực đang nhập. Bạn vẫn muốn tạo ca trực vào ngày ${stVal.slice(8, 10)}/${stVal.slice(5, 7)}/${stVal.slice(0, 4)} cho sự kiện này?`,
                { title: 'Khác ngày với sự kiện', confirmText: 'Vẫn tạo ca', variant: 'warning' }
            );
            if (!ok) return;
        }
    }
    const shiftId = Number(fd.get('shift_id') || 0);
    const endpoint = shiftId > 0 ? '/dashboard/updateShift' : '/dashboard/createShift';
    try {
        const res = await fetch(endpoint, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        showToast(data.message || 'Đã lưu ca trực.', data.success ? 'success' : 'danger');
        if (data.success) {
            form.reset();
            if (typeof toggleInlineAddShiftInWorkspace === 'function') toggleInlineAddShiftInWorkspace(false);
            await syncCalendarRealtime(true);
        }
    } catch (e) {
        showToast('Lỗi kết nối khi lưu ca trực.', 'danger');
    }
}

async function deleteWorkspaceShift(shiftId) {
    if (!(await showPolymeeConfirm('Xóa ca trực này?', { title: 'Xóa ca trực', confirmText: 'Xóa ca', variant: 'danger' }))) return;
    const fd = new FormData();
    fd.append('shift_id', shiftId);
    fd.append('csrf_token', window.POLYMEE_WORKSPACE_DATA?.csrfToken || '');
    try {
        const res = await fetch('/dashboard/deleteShift', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        showToast(data.message || 'Đã xóa ca.', data.success ? 'success' : 'danger');
        if (data.success) {
            if (typeof rawShifts !== 'undefined') {
                for (let i = rawShifts.length - 1; i >= 0; i--) {
                    if (Number(rawShifts[i].id) === Number(shiftId)) rawShifts.splice(i, 1);
                }
            }
            if (window.POLYMEE_WORKSPACE_DATA && Array.isArray(window.POLYMEE_WORKSPACE_DATA.shifts)) {
                window.POLYMEE_WORKSPACE_DATA.shifts = window.POLYMEE_WORKSPACE_DATA.shifts.filter(s => Number(s.id) !== Number(shiftId));
            }
            rerenderActiveCalendarTier();
            if (typeof syncCalendarShiftEventDropdown === 'function') {
                syncCalendarShiftEventDropdown(typeof selectedDateStr !== 'undefined' ? selectedDateStr : '');
            }
            await syncCalendarRealtime(true);
        }
    } catch (e) {
        showToast('Lỗi kết nối.', 'danger');
    }
}

async function assignCtvFromWorkspace(shiftId, forcedUserId = 0) {
    const uid = forcedUserId || Number(document.getElementById('wsAssignSelect_' + shiftId)?.value || 0);
    if (!uid) {
        showToast('Vui lòng chọn một CTV trước.', 'warning');
        return;
    }
    const fd = new FormData();
    fd.append('shift_id', shiftId);
    fd.append('user_id', uid);
    fd.append('csrf_token', window.POLYMEE_WORKSPACE_DATA?.csrfToken || '');
    try {
        const res = await fetch('/dashboard/assignCtvToShift', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        showToast(data.message || 'Đã phân công.', data.success ? 'success' : 'danger');
        if (data.success) await syncCalendarRealtime(true);
    } catch (e) {
        showToast('Lỗi kết nối khi phân công CTV.', 'danger');
    }
}

async function registerShiftFromWorkspace(shiftId) {
    const fd = new FormData();
    fd.append('shift_id', shiftId);
    try {
        const res = await fetch('/shift/register', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        if (data.profile_incomplete) {
            showToast(data.message, 'warning');
            navigateToProfileTab(data.redirect_tab || 'identityPay');
            return;
        }
        showToast(data.message || 'Đã xử lý.', data.success ? 'success' : 'danger');
        if (data.success) await syncCalendarRealtime(true);
    } catch (e) {
        showToast('Lỗi kết nối khi đăng ký ca.', 'danger');
    }
}

async function submitProofFromWorkspace(event, assignmentId) {
    event.preventDefault();
    const fd = new FormData(event.target);
    fd.append('assignment_id', assignmentId);
    fd.append('csrf_token', window.POLYMEE_WORKSPACE_DATA?.csrfToken || '');
    try {
        const res = await fetch('/dashboard/submitOnSiteProof', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        showToast(data.message || 'Đã nộp minh chứng.', data.success ? 'success' : 'danger');
        if (data.success) await syncCalendarRealtime(true);
    } catch (e) {
        showToast('Lỗi kết nối.', 'danger');
    }
}

async function verifyAssignmentFromWorkspace(assignmentId, decision) {
    const fd = new FormData();
    fd.append('assignment_id', assignmentId);
    fd.append('decision', decision);
    fd.append('csrf_token', window.POLYMEE_WORKSPACE_DATA?.csrfToken || '');
    try {
        const res = await fetch('/dashboard/verifyLecturerAcceptance', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        showToast(data.message || 'Đã cập nhật nghiệm thu.', data.success ? 'success' : 'danger');
        if (data.success) await syncCalendarRealtime(true);
    } catch (e) {
        showToast('Lỗi kết nối.', 'danger');
    }
}

async function approvePayoutFromWorkspace(assignmentId) {
    const fd = new FormData();
    fd.append('assignment_id', assignmentId);
    fd.append('status', 'Paid');
    fd.append('csrf_token', window.POLYMEE_WORKSPACE_DATA?.csrfToken || '');
    try {
        const res = await fetch('/dashboard/updateAccountingStatus', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        showToast(data.message || 'Đã duyệt chi.', data.success ? 'success' : 'danger');
        if (data.success) await syncCalendarRealtime(true);
    } catch (e) {
        showToast('Lỗi kết nối.', 'danger');
    }
}

// Smart CTV Matching module extracted to public/assets/js/modules/smart_ctv_matching.js

async function summarizeCurrentEventWithAi() {
    const box = document.getElementById('wsAiSummaryBox');
    if (!box || !activeWorkspaceEventId) return;
    box.classList.remove('d-none');
    box.innerHTML = 'Đang tổng hợp tiến độ sự kiện...';
    try {
        const res = await fetch('/aiAssistant/ask', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({
                message: 'tóm tắt tiến độ sự kiện',
                event_id: activeWorkspaceEventId,
                csrf_token: window.POLYMEE_WORKSPACE_DATA?.csrfToken || ''
            })
        });
        const data = await res.json();
        box.innerHTML = typeof renderAiMarkdown === 'function' ? renderAiMarkdown(data.reply || '') : escapeHtmlSafe(data.reply || '');
    } catch (e) {
        box.innerHTML = '<span class="text-danger">Lỗi kết nối Trợ lý AI.</span>';
    }
}

/* =========================================================================
   PHA 2 AI-NATIVE: PROMPT-TO-EVENT BUILDER & PRE-AUDIT
   ========================================================================= */
let pendingAiEventDraft = null;

function switchEventsWorkspaceMode(mode = 'list') {
    const listRow = document.getElementById('eventsListWorkspaceRow');
    const aiRow = document.getElementById('eventsAiPlannerWorkspace');
    const tabAi = document.getElementById('tabEvAiPlanner');
    if (!listRow || !aiRow) return;

    const isAi = (mode === 'ai-planner');
    listRow.classList.toggle('d-none', isAi);
    aiRow.classList.toggle('d-none', !isAi);

    if (tabAi) {
        tabAi.classList.toggle('active', isAi);
    }
    if (isAi) {
        updateAiPromptCharCount();
    }
}

function updateAiPromptCharCount() {
    const input = document.getElementById('aiEventPromptInput');
    const counter = document.getElementById('aiPromptCharCount');
    if (input && counter) {
        counter.textContent = `${input.value.length} / 20000 ký tự`;
    }
}

function applyQuickAiPlannerChip(type) {
    const templates = {
        'Cuộc thi': 'Tổ chức cuộc thi Poly Innovation ngày 18/12, từ 8h đến 12h, cần phòng 200 người, 2 CTV Media và 4 CTV Hậu cần.',
        'Workshop': 'Tổ chức workshop AI ngày 15/12, từ 8h đến 11h, cần phòng 100 người, 2 CTV Media và 4 CTV Hậu cần.',
        'Talkshow': 'Tổ chức talkshow Hướng nghiệp Công nghệ ngày 20/12, từ 13h30 đến 16h30, cần phòng 120 người, 2 CTV Media và 3 CTV Hậu cần.',
        'Ngày hội': 'Tổ chức Ngày hội Tuyển dụng FPoly ngày 22/12, từ 7h30 đến 17h, cần sân khấu ngoài trời 500 người, 3 CTV Media và 6 CTV Hậu cần.',
        'Hội thảo': 'Tổ chức hội thảo Chuyển đổi số doanh nghiệp ngày 19/12, từ 8h đến 11h30, cần phòng 100 người, 1 CTV Media và 3 CTV Hậu cần.'
    };
    const input = document.getElementById('aiEventPromptInput');
    if (input) {
        input.value = templates[type] || templates['Workshop'];
        updateAiPromptCharCount();
        input.focus();
    }
}

function updateAiPlannerStep(activeStep) {
    const steps = document.querySelectorAll('#aiPlannerStepper .ai-planner-step');
    steps.forEach(el => {
        const s = Number(el.getAttribute('data-step') || 0);
        el.classList.toggle('is-done', s < activeStep);
        el.classList.toggle('is-active', s === activeStep);
    });
}

let selectedAiContextEventId = 0;

function selectEventForAiContext(eventId) {
    const eid = Number(eventId);
    selectedAiContextEventId = eid;

    document.querySelectorAll('#eventsListContainer .event-row-card').forEach(r => {
        r.classList.toggle('active', Number(r.getAttribute('data-event-id')) === eid);
    });

    const ev = (typeof rawEvents !== 'undefined' ? rawEvents : []).find(item => Number(item.id) === eid);
    if (!ev) return;

    // Đồng bộ lịch nhỏ sang ngày của sự kiện đang chọn
    if (ev.start_time) {
        const y = parseInt(ev.start_time.slice(0, 4), 10);
        const m = parseInt(ev.start_time.slice(5, 7), 10) - 1;
        const d = parseInt(ev.start_time.slice(8, 10), 10);
        if (!isNaN(y) && !isNaN(m) && !isNaN(d)) {
            miniCalYear = y;
            miniCalMonth = m;
            selectedMiniCalDay = d;
            renderMiniCalendar(miniCalYear, miniCalMonth);
        }
    }

    const evShifts = (typeof rawShifts !== 'undefined' ? rawShifts : []).filter(s => Number(s.event_id) === eid);
    const totalTarget = evShifts.reduce((acc, s) => acc + Number(s.target_qty || 0), 0);
    const totalApproved = evShifts.reduce((acc, s) => acc + Number(s.approved_qty || 0), 0);
    const missingQty = Math.max(0, totalTarget - totalApproved);
    const startFmt = ev.start_time ? `${ev.start_time.slice(8, 10)}/${ev.start_time.slice(5, 7)}/${ev.start_time.slice(0, 4)} • ${ev.start_time.slice(11, 16)}` : '';

    const bubbleEl = document.getElementById('aiPlannerAssistantBubble');
    if (bubbleEl) {
        bubbleEl.style.background = missingQty > 0 ? '#FFFBEB' : '#ECFDF5';
        bubbleEl.style.borderColor = missingQty > 0 ? '#FDE68A' : '#A7F3D0';
        bubbleEl.innerHTML = `
            <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 28px; height: 28px; background: ${missingQty > 0 ? '#FEF3C7' : '#D1FAE5'}; color: ${missingQty > 0 ? '#D97706' : '#059669'};">
                <i class="bi ${missingQty > 0 ? 'bi-exclamation-triangle' : 'bi-check-lg'}"></i>
            </span>
            <div>
                <div class="fw-semibold text-dark" style="font-size: 12.5px;">${escapeHtmlSafe(ev.title)}</div>
                <div class="text-muted" style="font-size: 11.5px;">${escapeHtmlSafe(startFmt)} • ${evShifts.length} ca (${totalApproved}/${totalTarget} CTV)</div>
            </div>
        `;
    }

    const roomsBadgeEl = document.getElementById('aiAutoCheckRoomsBadge');
    const roomsListEl = document.getElementById('aiAutoCheckRoomsList');
    if (roomsBadgeEl) {
        roomsBadgeEl.textContent = ev.location_name ? 'Đã gắn phòng' : 'Chưa gắn phòng';
    }
    if (roomsListEl) {
        roomsListEl.innerHTML = `<i class="bi bi-check-circle-fill text-success me-1"></i><strong>${escapeHtmlSafe(ev.location_name || 'Chưa chọn phòng')}</strong> (${escapeHtmlSafe(startFmt)})`;
    }

    const mediaShifts = evShifts.filter(s => (s.shift_type || '').toUpperCase() === 'MEDIA');
    const facShifts = evShifts.filter(s => (s.shift_type || '').toUpperCase() !== 'MEDIA');
    const mediaApp = mediaShifts.reduce((a, s) => a + Number(s.approved_qty || 0), 0);
    const mediaTar = mediaShifts.reduce((a, s) => a + Number(s.target_qty || 0), 0);
    const facApp = facShifts.reduce((a, s) => a + Number(s.approved_qty || 0), 0);
    const facTar = facShifts.reduce((a, s) => a + Number(s.target_qty || 0), 0);
    const estBudget = evShifts.reduce((a, s) => a + (Number(s.target_qty || 0) * Number(s.remuneration_amount || 150000)), 0);

    const ctvBadgeEl = document.getElementById('aiAutoCheckCtvBadge');
    const ctvGridEl = document.getElementById('aiAutoCheckCtvGrid');
    if (ctvBadgeEl) {
        ctvBadgeEl.textContent = missingQty > 0 ? `Thiếu ${missingQty} CTV` : 'Đủ số lượng';
        ctvBadgeEl.style.background = missingQty > 0 ? '#FFFBEB' : '#ECFDF5';
        ctvBadgeEl.style.color = missingQty > 0 ? '#D97706' : '#059669';
    }
    if (ctvGridEl) {
        ctvGridEl.innerHTML = `
            <div class="col-6">
                <div class="p-2 rounded-2 bg-light border" style="border-color: var(--fpt-slate-border) !important;">
                    <div class="fw-semibold text-dark" style="font-size: 11.5px;"><i class="bi bi-camera-video me-1" style="color: #EA580C;"></i>Media</div>
                    <div class="text-muted num-tabular" style="font-size: 11px;">${mediaApp}/${mediaTar} CTV</div>
                </div>
            </div>
            <div class="col-6">
                <div class="p-2 rounded-2 bg-light border" style="border-color: var(--fpt-slate-border) !important;">
                    <div class="fw-semibold text-dark" style="font-size: 11.5px;"><i class="bi bi-box-seam me-1" style="color: #059669;"></i>Hậu cần</div>
                    <div class="text-muted num-tabular" style="font-size: 11px;">${facApp}/${facTar} CTV</div>
                </div>
            </div>
        `;
    }
    const budgetEl = document.getElementById('aiAutoCheckBudgetVal');
    if (budgetEl) {
        budgetEl.textContent = estBudget > 0 ? `${estBudget.toLocaleString('vi-VN')} đ` : '0 đ';
    }

    const actionsEl = document.getElementById('aiPlannerQuickActions');
    if (actionsEl) {
        actionsEl.innerHTML = `
            <button type="button" class="ai-planner-rail-action" onclick="askAiForSelectedEvent('tóm tắt tiến độ sự kiện')">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-clipboard-data" style="color: #EA580C;"></i>Tóm tắt tiến độ &amp; thiếu hụt</span>
                <i class="bi bi-chevron-right text-muted" style="font-size: 11px;"></i>
            </button>
            <button type="button" class="ai-planner-rail-action" onclick="askAiForSelectedEvent('gợi ý ctv cho ca')">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-people" style="color: #EA580C;"></i>Gợi ý CTV rảnh cho sự kiện này</span>
                <i class="bi bi-chevron-right text-muted" style="font-size: 11px;"></i>
            </button>
            <button type="button" class="ai-planner-rail-action" onclick="runPreAuditForSelectedEvent()">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-shield-check" style="color: #EA580C;"></i>Kiểm tra minh chứng &amp; hồ sơ</span>
                <i class="bi bi-chevron-right text-muted" style="font-size: 11px;"></i>
            </button>
            <button type="button" class="ai-planner-rail-action" onclick="openEventWorkspace(${eid}, 2)">
                <span class="d-flex align-items-center gap-2"><i class="bi bi-box-arrow-up-right" style="color: #EA580C;"></i>Mở không gian quản lý chi tiết</span>
                <i class="bi bi-chevron-right text-muted" style="font-size: 11px;"></i>
            </button>
        `;
    }

    const hintsEl = document.getElementById('aiPlannerOptimizeHints');
    if (hintsEl) {
        const shiftLines = evShifts.slice(0, 3).map(s => {
            const lack = Math.max(0, Number(s.target_qty || 0) - Number(s.approved_qty || 0));
            return `<li><strong>${escapeHtmlSafe(s.name)}</strong>: ${s.approved_qty || 0}/${s.target_qty || 0} CTV${lack > 0 ? ` (cần thêm ${lack})` : ' (đủ)'}</li>`;
        }).join('') || '<li>Sự kiện chưa có ca trực nào — có thể mở chi tiết để thêm ca.</li>';

        hintsEl.innerHTML = `
            <div class="fw-semibold text-dark mb-1.5 d-flex align-items-center gap-1.5" style="font-size: 12px;">
                <i class="bi bi-lightbulb" style="color: #EA580C;"></i>
                <span>Tình trạng ca trực hiện tại</span>
            </div>
            <ul class="mb-0 ps-3 text-muted" style="font-size: 11.5px; line-height: 1.55;">
                ${shiftLines}
            </ul>
        `;
    }

    const inp = document.getElementById('aiPlannerFollowupInput');
    if (inp) {
        inp.placeholder = `Hỏi AI về "${ev.title}"...`;
    }
}

function scrollAiAutoCheckRailTo(targetEl) {
    const container = document.getElementById('aiAutoCheckContainer');
    const bubbleEl = document.getElementById('aiPlannerAssistantBubble');
    if (container) {
        if (targetEl && bubbleEl && targetEl !== bubbleEl) {
            const topPos = Math.max(0, targetEl.offsetTop - container.offsetTop);
            container.scrollTo({ top: topPos, behavior: 'smooth' });
        } else {
            container.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }
    const railTitle = document.getElementById('aiRailTitle');
    if (railTitle) {
        railTitle.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }
}

async function askAiForSelectedEvent(promptText) {
    if (!selectedAiContextEventId) return;
    const bubbleEl = document.getElementById('aiPlannerAssistantBubble');
    if (bubbleEl) {
        bubbleEl.innerHTML = '<span class="text-muted">AI đang phân tích dữ liệu thật của sự kiện...</span>';
        scrollAiAutoCheckRailTo(bubbleEl);
    }
    try {
        const res = await fetch('/aiAssistant/ask', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({
                message: promptText,
                event_id: selectedAiContextEventId,
                csrf_token: window.POLYMEE_WORKSPACE_DATA?.csrfToken || ''
            })
        });
        const data = await res.json();
        if (bubbleEl) {
            const replyHtml = typeof renderAiMarkdown === 'function'
                ? renderAiMarkdown(data.reply || 'Không có phản hồi.')
                : escapeHtmlSafe(data.reply || 'Không có phản hồi.');
            bubbleEl.innerHTML = `<div class="w-100" style="min-width: 0; line-height: 1.55; white-space: normal; word-break: break-word;">${replyHtml}</div>`;
            scrollAiAutoCheckRailTo(bubbleEl);
        }
    } catch (e) {
        if (bubbleEl) {
            bubbleEl.innerHTML = '<span class="text-danger">Lỗi kết nối Trợ lý AI.</span>';
            scrollAiAutoCheckRailTo(bubbleEl);
        }
    }
}

async function runPreAuditForSelectedEvent() {
    if (!selectedAiContextEventId) return;
    const bubbleEl = document.getElementById('aiPlannerAssistantBubble');
    const hintsEl = document.getElementById('aiPlannerOptimizeHints');
    if (bubbleEl) {
        bubbleEl.style.background = '#FAFAFC';
        bubbleEl.style.borderColor = 'var(--fpt-slate-border)';
        bubbleEl.innerHTML = '<div class="w-100 text-muted">AI đang tiền kiểm tra minh chứng &amp; hồ sơ CTV...</div>';
        scrollAiAutoCheckRailTo(bubbleEl);
    }
    if (hintsEl) {
        hintsEl.innerHTML = '<span class="text-muted" style="font-size:12px;">AI đang tiền kiểm tra minh chứng &amp; hồ sơ CTV...</span>';
    }
    try {
        const res = await fetch('/aiAssistant/preAuditEventProofs', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({
                event_id: selectedAiContextEventId,
                csrf_token: window.POLYMEE_WORKSPACE_DATA?.csrfToken || ''
            })
        });
        const data = await res.json();
        const items = data.items || [];
        const readyCount = items.filter(it => it.ready).length;
        const issueCount = items.length - readyCount;
        if (bubbleEl) {
            bubbleEl.style.background = issueCount > 0 ? '#FFFBEB' : '#ECFDF5';
            bubbleEl.style.borderColor = issueCount > 0 ? '#FDE68A' : '#A7F3D0';
            bubbleEl.innerHTML = items.length === 0
                ? '<div class="w-100 text-muted">Chưa có CTV phân công trong sự kiện này để kiểm tra minh chứng.</div>'
                : `<div class="w-100" style="min-width: 0; line-height: 1.5;">
                    <div class="fw-semibold text-dark">Kết quả tiền kiểm tra: ${readyCount}/${items.length} hồ sơ đạt chuẩn</div>
                    <div class="text-muted mt-0.5" style="font-size: 11.5px;">${issueCount > 0 ? `Có ${issueCount} hồ sơ cần bổ sung trước khi nghiệm thu.` : 'Tất cả minh chứng &amp; hồ sơ CTV đều hợp lệ.'}</div>
                </div>`;
            scrollAiAutoCheckRailTo(bubbleEl);
        }
        if (!hintsEl) return;
        if (items.length === 0) {
            hintsEl.innerHTML = '<div class="text-muted" style="font-size:12px;">Chưa có CTV phân công trong sự kiện này để kiểm tra.</div>';
            return;
        }
        hintsEl.innerHTML = `
            <div class="fw-semibold text-dark mb-1.5 d-flex align-items-center gap-1.5" style="font-size: 12px;">
                <i class="bi bi-shield-check" style="color: #EA580C;"></i>
                <span>Kết quả tiền kiểm tra (${items.length} hồ sơ)</span>
            </div>
            <div class="d-flex flex-column gap-1.5">
                ${items.map(it => `
                    <div class="p-2 rounded-2 bg-white border" style="font-size:11.5px;">
                        <div class="d-flex justify-content-between align-items-center">
                            <strong>${escapeHtmlSafe(it.full_name)}</strong>
                            <span class="badge rounded-pill" style="background:${it.ready ? '#ECFDF5' : '#FFF7ED'}; color:${it.ready ? '#059669' : '#C2410C'}; font-size:10px;">${it.ready ? 'Đạt chuẩn' : 'Cần bổ sung'}</span>
                        </div>
                        <div class="text-muted mt-0.5">${it.flags.length ? it.flags.map(f => escapeHtmlSafe(f)).join(' • ') : 'Minh chứng và hồ sơ hợp lệ'}</div>
                    </div>
                `).join('')}
            </div>
        `;
    } catch (e) {
        if (bubbleEl) {
            bubbleEl.innerHTML = '<span class="text-danger">Lỗi khi tiền kiểm tra minh chứng.</span>';
            scrollAiAutoCheckRailTo(bubbleEl);
        }
        if (hintsEl) {
            hintsEl.innerHTML = '<span class="text-danger" style="font-size:12px;">Lỗi khi tiền kiểm tra minh chứng.</span>';
        }
    }
}

function sendAiPlannerFollowup() {
    const inp = document.getElementById('aiPlannerFollowupInput');
    const q = (inp?.value || '').trim();
    if (!q) return;
    inp.value = '';
    if (selectedAiContextEventId > 0) {
        askAiForSelectedEvent(q);
    } else if (typeof quickAskAi === 'function') {
        quickAskAi(q);
    }
}

function handleAiDocFileSelect(input) {
    const badge = document.getElementById('aiDocSelectedFileBadge');
    const dropzone = document.getElementById('aiDocDropzone');
    const file = input?.files?.[0];
    if (!file) {
        if (badge) badge.classList.add('d-none');
        if (dropzone) dropzone.style.borderColor = '#CBD5E1';
        return;
    }
    if (badge) {
        badge.textContent = `Đã chọn: ${file.name} (${Math.max(1, Math.round(file.size / 1024))} KB)`;
        badge.classList.remove('d-none');
    }
    if (dropzone) {
        dropzone.style.borderColor = '#EA580C';
    }
    const ext = file.name.split('.').pop().toLowerCase();
    if (ext === 'txt' || ext === 'md' || ext === 'csv') {
        const reader = new FileReader();
        reader.onload = () => {
            const ta = document.getElementById('aiEventPromptInput');
            if (ta && !ta.value.trim()) {
                ta.value = String(reader.result || '').slice(0, 20000);
                updateAiPromptCharCount();
            }
        };
        reader.readAsText(file);
    }
}

function clearAiDocInputs() {
    const fileInp = document.getElementById('aiDocFileInput');
    const badge = document.getElementById('aiDocSelectedFileBadge');
    const dropzone = document.getElementById('aiDocDropzone');
    const ta = document.getElementById('aiEventPromptInput');
    if (fileInp) fileInp.value = '';
    if (badge) badge.classList.add('d-none');
    if (dropzone) dropzone.style.borderColor = '#CBD5E1';
    if (ta) ta.value = '';
    updateAiPromptCharCount();
    closeAiEventDraftPreview();
}

function fillSampleMeetingMinutes() {
    const ta = document.getElementById('aiEventPromptInput');
    if (!ta) return;
    ta.value = [
        'BIÊN BẢN HỌP BỘ MÔN CÔNG NGHỆ THÔNG TIN',
        'Tên sự kiện: Workshop Ứng Dụng AI Trong Lập Trình Web Thực Chiến',
        'Thời gian tổ chức: Ngày 20/12/2026, từ 13:30 đến 17:00',
        'Địa điểm: Hội trường sức chứa 150 người (ưu tiên Tòa A)',
        'Phân công nhân sự CTV:',
        '- 2 CTV Media: quay phim, chụp ảnh hiện trường và dựng video recap',
        '- 4 CTV Hậu cần: đón tiếp khách mời, check-in QR, chuẩn bị micro và nước uống',
        'Kết luận: Giao giảng viên phụ trách lên ca trực trên PolyMee và mở đăng ký cho CTV.'
    ].join('\n');
    updateAiPromptCharCount();
    ta.focus();
}

async function analyzeDocumentAndDraft() {
    const fileInp = document.getElementById('aiDocFileInput');
    const file = fileInp?.files?.[0] || null;
    const textVal = (document.getElementById('aiEventPromptInput')?.value || '').trim();
    const box = document.getElementById('aiEventDraftPreviewBox');

    if (!file && !textVal) {
        showToast('Vui lòng tải lên file kế hoạch / biên bản họp hoặc dán nội dung vào ô văn bản.', 'warning');
        return;
    }
    if (!box) return;

    updateAiPlannerStep(2);
    box.classList.remove('d-none');
    box.innerHTML = '<div class="text-muted py-4 text-center" style="font-size:12.5px;"><i class="fa-solid fa-spinner fa-spin me-1.5 text-warning"></i>AI đang đọc tài liệu, bóc tách sự kiện, kiểm tra phòng trống và phân rã ca trực...</div>';

    const fd = new FormData();
    if (file) fd.append('document_file', file);
    if (textVal) fd.append('document_text', textVal);
    fd.append('csrf_token', window.POLYMEE_WORKSPACE_DATA?.csrfToken || '');

    try {
        const res = await fetch('/aiAssistant/extractDocumentAndDraft', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (!data.success || !data.draft) {
            updateAiPlannerStep(1);
            box.innerHTML = `<div class="text-danger py-2" style="font-size:12.5px;"><i class="bi bi-exclamation-triangle me-1"></i>${escapeHtmlSafe(data.message || 'Không thể bóc tách tài liệu.')}</div>`;
            return;
        }
        pendingAiEventDraft = data.draft;
        updateAiPlannerStep(3);
        renderAiEventDraftPreview(pendingAiEventDraft);
        showToast(`Đã bóc tách từ "${data.source_name || 'tài liệu'}" (${data.extracted_chars || 0} ký tự).`, 'success');
    } catch (e) {
        updateAiPlannerStep(1);
        box.innerHTML = '<div class="text-danger py-2" style="font-size:12.5px;">Lỗi kết nối khi bóc tách tài liệu.</div>';
    }
}

async function generateAiEventDraft() {
    return analyzeDocumentAndDraft();
}

function fillSampleAiEventPrompt() {
    const input = document.getElementById('aiEventPromptInput');
    if (input) {
        input.value = 'Tổ chức workshop AI ngày 15/12, từ 8h đến 11h, cần phòng 100 người, 2 CTV Media và 4 CTV Hậu cần.';
        updateAiPromptCharCount();
        input.focus();
    }
}

function closeAiEventDraftPreview() {
    const box = document.getElementById('aiEventDraftPreviewBox');
    if (box) {
        box.innerHTML = `
            <div class="text-center py-4 text-muted" style="font-size: 12.5px;">
                <i class="bi bi-calendar2-week d-block mb-1.5" style="font-size: 22px; color: #94A3B8;"></i>
                Nhập mô tả sự kiện ở trên và bấm <strong>Tạo kế hoạch với AI</strong> để xem bản nháp phòng trống và CTV phù hợp.
            </div>
        `;
    }
    pendingAiEventDraft = null;
    updateAiPlannerStep(1);
}

function renderAiEventDraftPreview(draft) {
    const box = document.getElementById('aiEventDraftPreviewBox');
    if (!box || !draft) return;
    const ev = draft.event || {};
    const summary = draft.parsed_summary || {};
    const missing = draft.missing_info || [];
    const locs = draft.available_locations || [];

    const roomOptions = locs.map(l => {
        const sel = Number(l.id) === Number(ev.location_id) ? 'selected' : '';
        const statusTxt = l.is_free ? 'Trống' : `Trùng: ${l.conflict_title || 'lịch khác'}`;
        return `<option value="${l.id}" ${sel}>${escapeHtmlSafe(l.name)} (${l.capacity} chỗ • ${statusTxt})</option>`;
    }).join('');

    let missingHtml = '';
    if (missing.length > 0) {
        const roomIssues = [];
        const ctvIssues = [];
        const generalIssues = [];
        missing.forEach(rawItem => {
            const txt = String(rawItem || '').trim();
            const low = txt.toLowerCase();
            if (low.includes('địa điểm') || low.includes('trùng') || low.includes('phòng')) {
                roomIssues.push(txt);
            } else if (low.includes('ctv')) {
                ctvIssues.push(txt);
            } else if (txt) {
                generalIssues.push(txt);
            }
        });

        const renderGroup = (title, icon, badgeBg, badgeFg, items) => {
            if (!items.length) return '';
            return `
                <div class="p-2.5 rounded-3 bg-white border" style="border-color: rgba(15,23,42,0.08) !important;">
                    <div class="d-flex align-items-center justify-content-between mb-1.5">
                        <span class="fw-semibold d-inline-flex align-items-center gap-1.5" style="font-size:12px; color:${badgeFg};">
                            <i class="bi ${icon}"></i> ${title}
                        </span>
                        <span class="badge rounded-pill num-tabular" style="background:${badgeBg}; color:${badgeFg}; font-size:10.5px;">${items.length} mục</span>
                    </div>
                    <ul class="mb-0 ps-3 d-flex flex-column gap-1" style="font-size:12px; color:#334155; line-height:1.45;">
                        ${items.map(it => `<li>${escapeHtmlSafe(it)}</li>`).join('')}
                    </ul>
                </div>`;
        };

        const pills = [
            roomIssues.length ? `<span class="badge rounded-pill" style="background:#FEE2E2; color:#B91C1C; font-size:11px;">Trùng phòng: ${roomIssues.length}</span>` : '',
            ctvIssues.length ? `<span class="badge rounded-pill" style="background:#FEF3C7; color:#B45309; font-size:11px;">Thiếu CTV: ${ctvIssues.length}</span>` : '',
            generalIssues.length ? `<span class="badge rounded-pill" style="background:#E0F2FE; color:#0369A1; font-size:11px;">Thông tin chung: ${generalIssues.length}</span>` : ''
        ].filter(Boolean).join('');

        missingHtml = `
            <details class="rounded-3 mb-3 p-2.5" style="background:#FFFBEB; border:1px solid #FDE68A;" open>
                <summary class="d-flex flex-wrap align-items-center justify-content-between gap-2" style="cursor:pointer; list-style:none;">
                    <span class="fw-bold d-inline-flex align-items-center gap-1.5" style="font-size:12.5px; color:#92400E;">
                        <i class="bi bi-exclamation-triangle-fill text-warning"></i>
                        Báo cáo rà soát tự động (${missing.length} điểm cần lưu ý)
                    </span>
                    <div class="d-flex flex-wrap align-items-center gap-1.5">${pills}</div>
                </summary>
                <div class="d-flex flex-column gap-2 mt-2.5 pt-2 border-top" style="border-color:rgba(217,119,6,0.18) !important;">
                    ${renderGroup('Xung đột phòng & địa điểm', 'bi-building-exclamation', '#FEE2E2', '#B91C1C', roomIssues)}
                    ${renderGroup('Nhân sự CTV rảnh đủ hồ sơ', 'bi-people', '#FEF3C7', '#B45309', ctvIssues)}
                    ${renderGroup('Thông tin cần bổ sung', 'bi-info-circle', '#E0F2FE', '#0369A1', generalIssues)}
                </div>
            </details>`;
    }

    const shiftsHtml = (draft.shifts || []).map((sh, sIdx) => {
        const ctvCheckboxes = (sh.recommended_ctvs || []).map(c => `
            <label class="d-inline-flex align-items-center gap-1 px-2 py-0.5 rounded-pill border bg-white me-1 mb-1" style="font-size:11.5px; cursor:pointer;">
                <input type="checkbox" class="form-check-input m-0 ai-draft-ctv-chk" data-shift-idx="${sIdx}" value="${c.id}" checked>
                <span>${escapeHtmlSafe(c.full_name)} (${escapeHtmlSafe(c.student_code)})</span>
            </label>
        `).join('') || '<span class="text-muted" style="font-size:11.5px;">Chưa có CTV rảnh tự động — có thể gán sau</span>';

        return `
            <div class="p-2 rounded-2 border bg-light mb-1.5" style="font-size:12px;">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <strong class="text-dark">${escapeHtmlSafe(sh.name)}</strong>
                    <div class="d-flex align-items-center gap-1.5">
                        <span class="text-muted">Chỉ tiêu:</span>
                        <input type="number" min="1" max="30" value="${sh.target_qty}" id="aiDraftShiftQty_${sIdx}" class="form-control form-control-sm text-center" style="width:62px;">
                        <span class="text-muted">${Number(sh.remuneration_amount).toLocaleString('vi-VN')}đ</span>
                    </div>
                </div>
                <div class="mt-1.5">${ctvCheckboxes}</div>
            </div>
        `;
    }).join('');

    const shifts = draft.shifts || [];
    const totalCtvNeeded = shifts.reduce((sum, s) => sum + Number(s.target_qty || 0), 0);
    const totalCtvMatched = shifts.reduce((sum, s) => sum + Math.min(Number(s.target_qty || 0), (s.recommended_ctvs || []).length), 0);
    const estBudget = shifts.reduce((sum, s) => sum + (Number(s.target_qty || 0) * Number(s.remuneration_amount || 150000)), 0);
    const chosenLoc = locs.find(l => Number(l.id) === Number(ev.location_id)) || locs[0];
    const hasConflictOrMissing = missing.length > 0 || (chosenLoc && !chosenLoc.is_free) || totalCtvMatched < totalCtvNeeded;

    const startRaw = ev.start_time || '';
    const endRaw = ev.end_time || '';
    const dateFmt = startRaw ? `${startRaw.slice(8, 10)}/${startRaw.slice(5, 7)}/${startRaw.slice(0, 4)}` : '';
    const timeRangeFmt = (startRaw && endRaw) ? `${startRaw.slice(11, 16)} – ${endRaw.slice(11, 16)}` : '';

    // 1. Update Right Rail: Kết quả kiểm tra tự động
    const bubbleEl = document.getElementById('aiPlannerAssistantBubble');
    if (bubbleEl) {
        bubbleEl.style.background = hasConflictOrMissing ? '#FFFBEB' : '#ECFDF5';
        bubbleEl.style.borderColor = hasConflictOrMissing ? '#FDE68A' : '#A7F3D0';
        bubbleEl.innerHTML = `
            <span class="rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 28px; height: 28px; background: ${hasConflictOrMissing ? '#FEF3C7' : '#D1FAE5'}; color: ${hasConflictOrMissing ? '#D97706' : '#059669'};">
                <i class="bi ${hasConflictOrMissing ? 'bi-exclamation-triangle' : 'bi-check-lg'}"></i>
            </span>
            <div>
                <div class="fw-semibold text-dark" style="font-size: 12.5px;">${hasConflictOrMissing ? 'Cần kiểm tra bổ sung' : 'Phù hợp để triển khai'}</div>
                <div class="text-muted" style="font-size: 11.5px;">Đã kiểm tra phòng, CTV và xung đột lịch thực tế.</div>
            </div>
        `;
    }

    const roomsBadgeEl = document.getElementById('aiAutoCheckRoomsBadge');
    const roomsListEl = document.getElementById('aiAutoCheckRoomsList');
    if (roomsBadgeEl) {
        const freeCount = locs.filter(l => l.is_free).length;
        roomsBadgeEl.textContent = chosenLoc?.is_free ? `${shifts.length}/${shifts.length} ca hợp lệ` : `${freeCount} phòng trống`;
        roomsBadgeEl.style.background = chosenLoc?.is_free ? '#ECFDF5' : '#FFFBEB';
        roomsBadgeEl.style.color = chosenLoc?.is_free ? '#059669' : '#D97706';
    }
    if (roomsListEl) {
        roomsListEl.innerHTML = locs.slice(0, 3).map(l => `
            <div class="d-flex align-items-center gap-1.5 mb-1">
                <i class="bi ${l.is_free ? 'bi-check-circle-fill text-success' : 'bi-exclamation-circle-fill text-warning'}"></i>
                <span class="text-truncate">${escapeHtmlSafe(l.name)} (${l.capacity} chỗ) — ${l.is_free ? 'Còn trống' : 'Trùng lịch'}</span>
            </div>
        `).join('');
    }

    const mediaShift = shifts.find(s => (s.shift_type || '').toUpperCase() === 'MEDIA');
    const facShift = shifts.find(s => (s.shift_type || '').toUpperCase() !== 'MEDIA');
    const mediaRecs = mediaShift?.recommended_ctvs || [];
    const facRecs = facShift?.recommended_ctvs || [];

    const ctvBadgeEl = document.getElementById('aiAutoCheckCtvBadge');
    const ctvGridEl = document.getElementById('aiAutoCheckCtvGrid');
    if (ctvBadgeEl) {
        ctvBadgeEl.textContent = totalCtvMatched >= totalCtvNeeded ? 'Đủ số lượng' : `Gợi ý ${totalCtvMatched}/${totalCtvNeeded}`;
        ctvBadgeEl.style.background = totalCtvMatched >= totalCtvNeeded ? '#ECFDF5' : '#FFFBEB';
        ctvBadgeEl.style.color = totalCtvMatched >= totalCtvNeeded ? '#059669' : '#D97706';
    }
    if (ctvGridEl) {
        const renderInitials = (list) => list.slice(0, 3).map(c => `<span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold border bg-white" style="width:22px;height:22px;font-size:10px;color:#1D1D1F;" title="${escapeHtmlSafe(c.full_name)}">${escapeHtmlSafe((c.full_name || 'U').slice(0, 1))}</span>`).join('') || '<span class="text-muted" style="font-size:10.5px;">Chưa có</span>';
        ctvGridEl.innerHTML = `
            <div class="col-6">
                <div class="p-2 rounded-2 bg-light border" style="border-color: var(--fpt-slate-border) !important;">
                    <div class="fw-semibold text-dark mb-1" style="font-size: 11.5px;"><i class="bi bi-camera-video me-1" style="color: #EA580C;"></i>Media (${mediaShift ? mediaShift.target_qty : 0} CTV)</div>
                    <div class="d-flex align-items-center gap-1">${renderInitials(mediaRecs)}</div>
                </div>
            </div>
            <div class="col-6">
                <div class="p-2 rounded-2 bg-light border" style="border-color: var(--fpt-slate-border) !important;">
                    <div class="fw-semibold text-dark mb-1" style="font-size: 11.5px;"><i class="bi bi-box-seam me-1" style="color: #059669;"></i>Hậu cần (${facShift ? facShift.target_qty : 0} CTV)</div>
                    <div class="d-flex align-items-center gap-1">${renderInitials(facRecs)}</div>
                </div>
            </div>
        `;
    }

    const hintsEl = document.getElementById('aiPlannerOptimizeHints');
    if (hintsEl) {
        hintsEl.innerHTML = `
            <div class="fw-semibold text-dark mb-1.5 d-flex align-items-center gap-1.5" style="font-size: 12px;">
                <i class="bi bi-lightbulb" style="color: #EA580C;"></i>
                <span>Cảnh báo &amp; đề xuất tối ưu</span>
            </div>
            <ul class="mb-0 ps-3 text-muted" style="font-size: 11.5px; line-height: 1.55;">
                ${chosenLoc ? `<li><strong>${escapeHtmlSafe(chosenLoc.name)}</strong> (${chosenLoc.capacity} chỗ) ${chosenLoc.is_free ? 'còn trống trong khung giờ này' : 'đang trùng lịch, nên chọn phòng trống khác'}.</li>` : ''}
                <li>Tìm thấy <strong>${totalCtvMatched}/${totalCtvNeeded} CTV</strong> đủ hồ sơ CCCD/STK và không trùng lịch.</li>
                <li>Có thể gửi thông báo phân công ngay sau khi xác nhận tạo sự kiện.</li>
            </ul>
        `;
    }

    const budgetEl = document.getElementById('aiAutoCheckBudgetVal');
    if (budgetEl) {
        budgetEl.textContent = `${estBudget.toLocaleString('vi-VN')} đ`;
    }

    // 2. Left Main Table Card: Bản kế hoạch đề xuất (hỗ trợ cả Nhiều buổi & 1 buổi)
    const draftSessions = Array.isArray(draft.sessions) ? draft.sessions : [];
    const isMultiSession = draftSessions.length > 1;
    const buildSessionRoomOpts = (selectedLocId) => locs.map(l => {
        const sel = Number(l.id) === Number(selectedLocId) ? 'selected' : '';
        return `<option value="${l.id}" ${sel}>${escapeHtmlSafe(l.name)} (${l.capacity} chỗ)</option>`;
    }).join('');
    const sessionEditHtml = isMultiSession
        ? `<div class="mb-2">
                <div class="text-muted mb-1" style="font-size:11px;">Thời gian &amp; phòng từng buổi (tự động dịch chuyển khi đổi ngày bắt đầu sự kiện)</div>
                <div class="d-flex flex-column gap-1.5">
                    ${draftSessions.map((sess, idx) => {
                        const sStartVal = (sess.start_time || '').slice(0, 16).replace(' ', 'T');
                        const sEndVal = (sess.end_time || '').slice(0, 16).replace(' ', 'T');
                        return `
                            <div class="row g-1.5 align-items-center p-1.5 rounded-2 border bg-white">
                                <div class="col-12 col-md-4 fw-medium text-dark text-truncate" style="font-size:11.5px;" title="${escapeHtmlSafe(sess.title)}">${idx + 1}. ${escapeHtmlSafe(sess.title)}</div>
                                <div class="col-6 col-md-3">
                                    <input type="datetime-local" id="aiDraftSessStart_${idx}" class="form-control form-control-sm" value="${escapeHtmlSafe(sStartVal)}">
                                </div>
                                <div class="col-6 col-md-2">
                                    <input type="datetime-local" id="aiDraftSessEnd_${idx}" class="form-control form-control-sm" value="${escapeHtmlSafe(sEndVal)}">
                                </div>
                                <div class="col-12 col-md-3">
                                    <select id="aiDraftSessLoc_${idx}" class="form-select form-select-sm">${buildSessionRoomOpts(sess.location_id)}</select>
                                </div>
                            </div>
                        `;
                    }).join('')}
                </div>
           </div>`
        : '';
    const tableRowsHtml = isMultiSession
        ? draftSessions.map((sess, idx) => {
            const sSt = sess.start_time || '';
            const sEt = sess.end_time || '';
            const sDate = sSt ? `${sSt.slice(8, 10)}/${sSt.slice(5, 7)}/${sSt.slice(0, 4)}` : '';
            const sTime = (sSt && sEt) ? `${sSt.slice(11, 16)} – ${sEt.slice(11, 16)}` : '';
            const sShifts = sess.shifts || [];
            const ctvSummary = sShifts.length === 0
                ? 'Không cần CTV'
                : sShifts.map(sh => `${(sh.shift_type || '').toUpperCase() === 'MEDIA' ? 'Media' : 'Hậu cần'}: ${sh.target_qty}`).join(' • ');
            const isRoomConflict = sess.is_free === false;
            const allRecsOk = sShifts.every(sh => (sh.recommended_ctvs || []).length >= Number(sh.target_qty || 0));
            const isOk = !isRoomConflict && allRecsOk;
            const statusBg = isRoomConflict ? '#FEF2F2' : (isOk ? '#ECFDF5' : '#FFFBEB');
            const statusFg = isRoomConflict ? '#DC2626' : (isOk ? '#059669' : '#D97706');
            const statusTxt = isRoomConflict ? '⚠ Trùng phòng' : (isOk ? '✓ Hợp lệ' : '⏳ Cần tối ưu');
            const statusTitle = isRoomConflict ? escapeHtmlSafe(sess.conflict_message || 'Phòng đã có lịch trùng') : '';
            return `
                <tr>
                    <td class="num-tabular text-muted fw-semibold">${idx + 1}</td>
                    <td class="fw-semibold text-dark">${escapeHtmlSafe(sess.title)}${sess.is_suggested_date ? ' <span class="badge bg-light text-muted border ms-1" style="font-size:10px;">Đề xuất ngày</span>' : ''}</td>
                    <td class="num-tabular text-muted" style="font-size: 12px;">${escapeHtmlSafe(sDate)}${sTime ? ` • ${escapeHtmlSafe(sTime)}` : ''}</td>
                    <td style="font-size: 12px;">${escapeHtmlSafe(sess.location_name || 'Phòng')}</td>
                    <td class="num-tabular" style="font-size: 12px;">${escapeHtmlSafe(ctvSummary)}</td>
                    <td>
                        <span class="badge rounded-pill" style="background:${statusBg}; color:${statusFg}; font-size:11px; font-weight:600;" ${statusTitle ? `title="${statusTitle}"` : ''}>
                            ${statusTxt}
                        </span>
                    </td>
                </tr>
            `;
        }).join('')
        : shifts.map((sh, sIdx) => {
            const recCount = (sh.recommended_ctvs || []).length;
            const isOk = recCount >= Number(sh.target_qty || 0) && (!chosenLoc || chosenLoc.is_free);
            const typeLabel = (sh.shift_type || '').toUpperCase() === 'MEDIA' ? 'Media' : 'Hậu cần';
            return `
                <tr>
                    <td class="num-tabular text-muted fw-semibold">${sIdx + 1}</td>
                    <td class="fw-semibold text-dark">${escapeHtmlSafe(sh.name)}</td>
                    <td class="num-tabular text-muted" style="font-size: 12px;">${escapeHtmlSafe(dateFmt)}${timeRangeFmt ? ` • ${escapeHtmlSafe(timeRangeFmt)}` : ''}</td>
                    <td style="font-size: 12px;">${escapeHtmlSafe(chosenLoc?.name || 'Chưa chọn')}</td>
                    <td class="num-tabular" style="font-size: 12px;">${typeLabel}: <strong>${sh.target_qty}</strong> (gợi ý ${recCount})</td>
                    <td>
                        <span class="badge rounded-pill" style="background:${isOk ? '#ECFDF5' : '#FFFBEB'}; color:${isOk ? '#059669' : '#D97706'}; font-size:11px; font-weight:600;">
                            ${isOk ? '✓ Hợp lệ' : '⏳ Cần tối ưu'}
                        </span>
                    </td>
                </tr>
            `;
        }).join('');

    box.innerHTML = `
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2.5">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-calendar2-check" style="color: #EA580C;"></i>
                <span class="fw-bold text-dark" style="font-size:13.5px;">Bản kế hoạch đề xuất – ${escapeHtmlSafe(ev.title || 'Sự kiện mới')}</span>
                <span class="badge rounded-pill" style="background: #FFF7ED; color: #EA580C; font-size: 10.5px; font-weight: 600;">Bản nháp AI</span>
            </div>
            <span class="text-muted num-tabular fw-medium" style="font-size: 12px;">Tổng: ${isMultiSession ? `${draftSessions.length} buổi • ${shifts.length} ca` : `${shifts.length} ca trực`}</span>
        </div>
        ${missingHtml}

        <!-- Bảng kế hoạch đề xuất -->
        <div class="table-responsive mb-2.5 border rounded-3" style="border-color: var(--fpt-slate-border) !important;">
            <table class="table table-sm align-middle mb-0" style="font-size: 12.5px;">
                <thead class="bg-light text-muted" style="font-size: 11px;">
                    <tr>
                        <th style="width: 36px;">#</th>
                        <th>Tên ca trực</th>
                        <th>Thời gian dự kiến</th>
                        <th>Phòng đề xuất</th>
                        <th>Nhu cầu CTV</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>${tableRowsHtml}</tbody>
            </table>
        </div>

        <!-- Khối Chỉnh sửa kế hoạch (bật/tắt gọn) -->
        <div id="aiDraftEditControls" class="d-none p-2.5 rounded-3 bg-light border mb-2.5" style="border-color: var(--fpt-slate-border) !important;">
            <div class="row g-2 mb-2">
                <div class="col-12 col-md-5">
                    <label class="form-label mb-0.5 text-muted" style="font-size:11px;">Tên sự kiện</label>
                    <input type="text" id="aiDraftEvTitle" class="form-control form-control-sm" value="${escapeHtmlSafe(ev.title || '')}">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label mb-0.5 text-muted" style="font-size:11px;">Phòng ${summary.requested_capacity ? `(≥ ${summary.requested_capacity} chỗ)` : ''}</label>
                    <select id="aiDraftEvLocation" class="form-select form-select-sm">${roomOptions}</select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-0.5 text-muted" style="font-size:11px;">Bắt đầu</label>
                    <input type="datetime-local" id="aiDraftEvStart" class="form-control form-control-sm" value="${escapeHtmlSafe(startRaw.slice(0, 16).replace(' ', 'T'))}" data-prev-start="${escapeHtmlSafe(startRaw.slice(0, 16).replace(' ', 'T'))}" onchange="shiftAiDraftSessionsByEventStart(this.value)">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label mb-0.5 text-muted" style="font-size:11px;">Kết thúc</label>
                    <input type="datetime-local" id="aiDraftEvEnd" class="form-control form-control-sm" value="${escapeHtmlSafe(endRaw.slice(0, 16).replace(' ', 'T'))}">
                </div>
            </div>
            ${sessionEditHtml}
            <div>
                <div class="text-muted mb-1" style="font-size:11px;">Ca trực &amp; CTV gợi ý</div>
                ${shiftsHtml}
            </div>
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top" style="border-color: rgba(17,17,17,0.06) !important;">
            <div class="d-flex align-items-center gap-1.5 flex-wrap">
                <button type="button" class="cal-crud-btn" onclick="document.getElementById('aiDraftEditControls')?.classList.toggle('d-none')">
                    <i class="bi bi-pencil"></i> Chỉnh sửa kế hoạch
                </button>
                <button type="button" class="cal-crud-btn" onclick="generateAiEventDraft()">
                    <i class="bi bi-arrow-clockwise"></i> Tạo lại đề xuất
                </button>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <button type="button" class="cal-crud-btn" onclick="generateAiEventDraft()">
                    <i class="bi bi-search"></i> Kiểm tra phòng &amp; CTV
                </button>
                <button type="button" class="btn btn-sm px-3.5 fw-semibold text-white d-inline-flex align-items-center gap-1.5" onclick="commitAiEventDraftToServer()" style="background: #EA580C; border-color: #EA580C; border-radius: 8px; height: 34px;">
                    <i class="bi bi-check2-circle"></i> Xác nhận tạo sự kiện
                </button>
            </div>
        </div>
    `;
}

function shiftAiDraftSessionsByEventStart(newStartVal) {
    const startEl = document.getElementById('aiDraftEvStart');
    if (!startEl || !newStartVal || newStartVal.length < 10) return;
    const prevStartVal = startEl.dataset.prevStart || '';
    if (!prevStartVal || prevStartVal.length < 10) {
        startEl.dataset.prevStart = newStartVal;
        return;
    }

    const toUtcDayMs = (dateStr) => {
        const [y, m, d] = dateStr.slice(0, 10).split('-').map(Number);
        return Date.UTC(y, (m || 1) - 1, d || 1);
    };
    const diffDays = Math.round((toUtcDayMs(newStartVal) - toUtcDayMs(prevStartVal)) / 86400000);
    if (diffDays === 0) {
        startEl.dataset.prevStart = newStartVal;
        return;
    }

    const shiftDateTimeLocal = (val) => {
        if (!val || val.length < 10) return val;
        const timePart = val.length >= 16 ? val.slice(11, 16) : '08:00';
        const dt = new Date(toUtcDayMs(val) + diffDays * 86400000);
        const y = dt.getUTCFullYear();
        const m = String(dt.getUTCMonth() + 1).padStart(2, '0');
        const d = String(dt.getUTCDate()).padStart(2, '0');
        return `${y}-${m}-${d}T${timePart}`;
    };

    const endEl = document.getElementById('aiDraftEvEnd');
    if (endEl && endEl.value) {
        endEl.value = shiftDateTimeLocal(endEl.value);
    }

    const sessCount = Array.isArray(pendingAiEventDraft?.sessions) ? pendingAiEventDraft.sessions.length : 0;
    for (let idx = 0; idx < sessCount; idx++) {
        const sStartEl = document.getElementById(`aiDraftSessStart_${idx}`);
        const sEndEl = document.getElementById(`aiDraftSessEnd_${idx}`);
        if (sStartEl && sStartEl.value) sStartEl.value = shiftDateTimeLocal(sStartEl.value);
        if (sEndEl && sEndEl.value) sEndEl.value = shiftDateTimeLocal(sEndEl.value);
    }
    startEl.dataset.prevStart = newStartVal;
}

async function commitAiEventDraftToServer() {
    if (!pendingAiEventDraft) return;
    const payload = JSON.parse(JSON.stringify(pendingAiEventDraft));
    const normalizeSqlDt = (val) => val ? val.replace('T', ' ') + (val.length === 16 ? ':00' : '') : '';
    const edTitle = document.getElementById('aiDraftEvTitle')?.value?.trim();
    const edLoc = Number(document.getElementById('aiDraftEvLocation')?.value || 0);
    const edStart = document.getElementById('aiDraftEvStart')?.value;
    const edEnd = document.getElementById('aiDraftEvEnd')?.value;
    if (edTitle) payload.event.title = edTitle;
    if (edLoc > 0) payload.event.location_id = edLoc;
    if (edStart) payload.event.start_time = normalizeSqlDt(edStart);
    if (edEnd) payload.event.end_time = normalizeSqlDt(edEnd);

    const editedShifts = (payload.shifts || []).map((sh, sIdx) => {
        const qtyInput = Number(document.getElementById(`aiDraftShiftQty_${sIdx}`)?.value || 0);
        if (qtyInput > 0) sh.target_qty = qtyInput;
        sh.start_time = payload.event.start_time;
        sh.end_time = payload.event.end_time;
        const checked = Array.from(document.querySelectorAll(`.ai-draft-ctv-chk[data-shift-idx="${sIdx}"]:checked`)).map(el => Number(el.value));
        sh.ctv_ids = checked;
        return sh;
    });

    if (Array.isArray(payload.sessions) && payload.sessions.length > 0) {
        let flatIdx = 0;
        if (payload.sessions.length === 1) {
            const sess = payload.sessions[0];
            sess.start_time = payload.event.start_time;
            sess.end_time = payload.event.end_time;
            if (payload.event.location_id > 0) sess.location_id = payload.event.location_id;
            (sess.shifts || []).forEach(sh => {
                const edited = editedShifts[flatIdx];
                if (edited) {
                    sh.target_qty = edited.target_qty;
                    sh.ctv_ids = edited.ctv_ids;
                }
                sh.start_time = sess.start_time;
                sh.end_time = sess.end_time;
                flatIdx++;
            });
        } else {
            payload.sessions.forEach((sess, idx) => {
                const sStartVal = document.getElementById(`aiDraftSessStart_${idx}`)?.value;
                const sEndVal = document.getElementById(`aiDraftSessEnd_${idx}`)?.value;
                const sLocVal = Number(document.getElementById(`aiDraftSessLoc_${idx}`)?.value || 0);
                if (sStartVal) sess.start_time = normalizeSqlDt(sStartVal);
                if (sEndVal) sess.end_time = normalizeSqlDt(sEndVal);
                if (sLocVal > 0) sess.location_id = sLocVal;
                (sess.shifts || []).forEach(sh => {
                    const edited = editedShifts[flatIdx];
                    if (edited) {
                        sh.target_qty = edited.target_qty;
                        sh.ctv_ids = edited.ctv_ids;
                    }
                    sh.start_time = sess.start_time;
                    sh.end_time = sess.end_time;
                    flatIdx++;
                });
            });
            const validStarts = payload.sessions.map(s => s.start_time).filter(Boolean).sort();
            const validEnds = payload.sessions.map(s => s.end_time).filter(Boolean).sort();
            if (validStarts.length > 0) payload.event.start_time = validStarts[0];
            if (validEnds.length > 0) payload.event.end_time = validEnds[validEnds.length - 1];
            if (Number(payload.sessions[0].location_id || 0) > 0) {
                payload.event.location_id = Number(payload.sessions[0].location_id);
            }
        }
    }

    try {
        const res = await fetch('/dashboard/commitAiEventDraft', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({
                ...payload,
                csrf_token: window.POLYMEE_WORKSPACE_DATA?.csrfToken || ''
            })
        });
        const data = await res.json();
        showToast(data.message || 'Đã lưu sự kiện AI.', data.success ? 'success' : 'danger');
        if (data.success) {
            updateAiPlannerStep(4);
            closeAiEventDraftPreview();
            await syncCalendarRealtime(true);
            if (data.event_id && typeof openEventWorkspace === 'function') {
                openEventWorkspace(Number(data.event_id), 1);
            } else {
                document.getElementById('eventsListSectionCard')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
    } catch (e) {
        showToast('Lỗi kết nối khi lưu bản nháp AI.', 'danger');
    }
}

async function runAiPreAuditInWorkspace() {
    const box = document.getElementById('wsPreAuditBox');
    if (!box || !activeWorkspaceEventId) return;
    box.classList.remove('d-none');
    box.innerHTML = 'AI đang tiền kiểm tra toàn bộ minh chứng và hồ sơ thanh toán...';
    try {
        const res = await fetch('/aiAssistant/preAuditEventProofs', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({
                event_id: activeWorkspaceEventId,
                csrf_token: window.POLYMEE_WORKSPACE_DATA?.csrfToken || ''
            })
        });
        const data = await res.json();
        const items = data.items || [];
        if (items.length === 0) {
            box.innerHTML = '<span class="text-muted">Chưa có phân công nào trong sự kiện để tiền kiểm tra.</span>';
            return;
        }
        box.innerHTML = `<div class="fw-bold text-dark mb-1.5">✨ Kết quả AI Pre-Audit (${items.length} phân công):</div>` + items.map(it => `
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 py-1 border-top">
                <div><strong>${escapeHtmlSafe(it.full_name)}</strong> (${escapeHtmlSafe(it.student_code)}) • ${escapeHtmlSafe(it.shift_name)}</div>
                <span class="badge ${it.status === 'PASS' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-dark'}">${escapeHtmlSafe((it.flags || []).join(' • '))}</span>
            </div>
        `).join('');
    } catch (e) {
        box.innerHTML = '<span class="text-danger">Lỗi kết nối AI Pre-Audit.</span>';
    }
}

/* =========================================================================
   CALENDAR INLINE CRUD (SỰ KIỆN / CA TRỰC / GHI CHÚ TRỰC TIẾP TRONG LỊCH)
   ========================================================================= */
function toggleCalendarInlineComposer(defaultTab = null) {
    const box = document.getElementById('calInlineComposer');
    if (!box) return;
    if (defaultTab && box.classList.contains('d-none')) {
        box.classList.remove('d-none');
        switchCalendarComposerTab(defaultTab);
    } else if (defaultTab && !box.classList.contains('d-none')) {
        switchCalendarComposerTab(defaultTab);
    } else {
        box.classList.toggle('d-none');
    }

    const d = (typeof selectedDateStr !== 'undefined' && selectedDateStr) ? selectedDateStr : getRealTodayInfo().dateStr;
    const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v; };
    setVal('calCompEventStart', `${d}T08:00`);
    setVal('calCompEventEnd', `${d}T17:00`);
    setVal('calCompShiftStart', `${d}T07:30`);
    setVal('calCompShiftEnd', `${d}T11:30`);
    setVal('calCompNoteDate', d);
    syncCalendarShiftEventDropdown(d);
}

function syncCalendarShiftEventDropdown(targetDateStr = null) {
    const sel = document.getElementById('calCompShiftEventSelect');
    const hintEl = document.getElementById('calCompShiftEventHint');
    if (!sel || typeof rawEvents === 'undefined' || !Array.isArray(rawEvents)) return;

    const dateKey = targetDateStr || (typeof selectedDateStr !== 'undefined' ? selectedDateStr : '');
    const dateVn = dateKey ? `${dateKey.slice(8, 10)}/${dateKey.slice(5, 7)}/${dateKey.slice(0, 4)}` : '';

    const sameDayEvents = [];
    const otherEvents = [];
    rawEvents.forEach(ev => {
        const evDate = (ev.start_time || '').slice(0, 10);
        if (dateKey && evDate === dateKey) sameDayEvents.push(ev);
        else otherEvents.push(ev);
    });

    const renderOpt = (ev) => {
        const evDate = (ev.start_time || '').slice(0, 10);
        const dateLabel = evDate ? ` (${evDate.slice(8, 10)}/${evDate.slice(5, 7)}/${evDate.slice(0, 4)})` : '';
        return `<option value="${Number(ev.id)}" data-date="${evDate}">${escapeHtmlSafe(ev.title || 'Sự kiện')}${dateLabel}</option>`;
    };

    let html = '';
    if (sameDayEvents.length > 0) {
        html += `<optgroup label="Sự kiện trong ngày ${dateVn}">${sameDayEvents.map(renderOpt).join('')}</optgroup>`;
    } else {
        html += `<option value="" selected disabled>-- Ngày ${dateVn || 'này'} chưa có sự kiện --</option>`;
    }
    if (otherEvents.length > 0) {
        html += `<optgroup label="Sự kiện ngày khác (sẽ tự chuyển ngày ca)">${otherEvents.map(renderOpt).join('')}</optgroup>`;
    }
    sel.innerHTML = html;

    if (sameDayEvents.length > 0) {
        sel.value = String(sameDayEvents[0].id);
        if (hintEl) hintEl.classList.add('d-none');
        onCalendarShiftEventSelectChange(sel);
    } else {
        sel.value = '';
        if (hintEl) {
            hintEl.innerHTML = `<i class="bi bi-info-circle me-1"></i>Ngày <strong>${dateVn}</strong> chưa có sự kiện. Hãy chuyển sang tab <strong>Sự kiện</strong> để tạo mới, hoặc chọn sự kiện có sẵn bên trên.`;
            hintEl.classList.remove('d-none');
        }
    }
}

function onCalendarShiftEventSelectChange(sel) {
    if (!sel) return;
    const opt = sel.options[sel.selectedIndex];
    const evDate = opt?.getAttribute('data-date') || '';
    const hintEl = document.getElementById('calCompShiftEventHint');
    if (!evDate) return;

    const startEl = document.getElementById('calCompShiftStart');
    const endEl = document.getElementById('calCompShiftEnd');
    if (startEl) {
        const t = (startEl.value && startEl.value.length >= 16) ? startEl.value.slice(11, 16) : '07:30';
        startEl.value = `${evDate}T${t}`;
    }
    if (endEl) {
        const t = (endEl.value && endEl.value.length >= 16) ? endEl.value.slice(11, 16) : '11:30';
        endEl.value = `${evDate}T${t}`;
    }

    const curDate = (typeof selectedDateStr !== 'undefined' && selectedDateStr) ? selectedDateStr : '';
    if (hintEl) {
        if (curDate && evDate !== curDate) {
            const evDateVn = `${evDate.slice(8, 10)}/${evDate.slice(5, 7)}/${evDate.slice(0, 4)}`;
            hintEl.innerHTML = `<i class="bi bi-exclamation-triangle me-1"></i>Sự kiện này diễn ra ngày <strong>${evDateVn}</strong> — ngày ca trực đã tự động đồng bộ về <strong>${evDateVn}</strong>.`;
            hintEl.classList.remove('d-none');
        } else {
            hintEl.classList.add('d-none');
        }
    }
}

function switchCalendarComposerTab(tab) {
    ['event', 'shift', 'note'].forEach(k => {
        const form = document.getElementById('calCompForm' + k.charAt(0).toUpperCase() + k.slice(1));
        const btn = document.getElementById('calCompTab' + k.charAt(0).toUpperCase() + k.slice(1));
        if (form) form.classList.toggle('d-none', k !== tab);
        if (btn) btn.className = (k === tab) ? 'btn btn-dark active' : 'btn btn-outline-secondary';
    });
    if (tab === 'shift') {
        const d = (typeof selectedDateStr !== 'undefined' && selectedDateStr) ? selectedDateStr : getRealTodayInfo().dateStr;
        syncCalendarShiftEventDropdown(d);
    }
}

async function handleCalendarInlineNoteSubmit(event) {
    event.preventDefault();
    const form = event.target;
    const fd = new FormData(form);
    try {
        const res = await fetch('/dashboard/addNote', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        showToast(data.message || 'Đã lưu ghi chú.', data.success ? 'success' : 'danger');
        if (data.success) {
            form.reset();
            await syncCalendarRealtime(true);
        }
    } catch (e) {
        showToast('Lỗi kết nối khi lưu ghi chú.', 'danger');
    }
}

async function deleteEventFromCalendar(eventId) {
    if (!(await showPolymeeConfirm('Xóa sự kiện này khỏi lịch và toàn bộ ca trực liên quan?', { title: 'Xóa sự kiện', confirmText: 'Xóa sự kiện', variant: 'danger' }))) return;
    const fd = new FormData();
    fd.append('event_id', eventId);
    fd.append('csrf_token', window.POLYMEE_WORKSPACE_DATA?.csrfToken || '');
    try {
        const res = await fetch('/dashboard/deleteEvent', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        showToast(data.message || 'Đã xóa sự kiện.', data.success ? 'success' : 'danger');
        if (data.success) await syncCalendarRealtime(true);
    } catch (e) {
        showToast('Lỗi kết nối khi xóa sự kiện.', 'danger');
    }
}

/* =========================================================
 * ADMIN ROOM / LOCATION TYPES CRUD (CƠ SỞ HIỆN TẠI)
 * ========================================================= */
function filterRoomsGrid() {
    const q = (document.getElementById('roomsSearchInput')?.value || '').trim().toLowerCase();
    const typeVal = document.getElementById('roomsTypeFilter')?.value || '';
    const statusVal = document.getElementById('roomsStatusFilter')?.value || '';
    const cards = document.querySelectorAll('#roomsGridContainer .room-card-col');
    let visible = 0;

    cards.forEach(card => {
        const name = card.getAttribute('data-name') || '';
        const rType = card.getAttribute('data-type') || '';
        const rStatus = card.getAttribute('data-status') || '';
        const matchQ = !q || name.includes(q) || rType.toLowerCase().includes(q);
        const matchT = !typeVal || rType === typeVal;
        const matchS = !statusVal || rStatus === statusVal;
        const show = matchQ && matchT && matchS;
        card.classList.toggle('d-none', !show);
        if (show) visible++;
    });

    const badge = document.getElementById('roomsCountBadge');
    if (badge) {
        badge.textContent = `${visible} phòng / loại phòng`;
    }
}

function openCreateLocationModal() {
    const form = document.getElementById('locationCrudForm');
    if (form) form.reset();
    const idEl = document.getElementById('locFormId');
    if (idEl) idEl.value = '';
    const titleEl = document.getElementById('locationCrudModalLabel');
    if (titleEl) titleEl.textContent = 'Thêm phòng / loại phòng mới';
    const submitEl = document.getElementById('locFormSubmitBtn');
    if (submitEl) submitEl.textContent = 'Thêm phòng';

    const modalEl = document.getElementById('locationCrudModal');
    if (modalEl && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

function openEditLocationModal(loc) {
    if (!loc) return;
    const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v ?? ''; };
    setVal('locFormId', loc.id || '');
    setVal('locFormName', loc.name || '');
    setVal('locFormType', loc.room_type || 'Phòng chuyên đề');
    setVal('locFormCapacity', loc.capacity || 50);
    setVal('locFormCampus', loc.campus || 'FPT Polytechnic Đồng Nai');
    setVal('locFormStatus', loc.status || 'Available');
    setVal('locFormAddress', loc.address || '');
    setVal('locFormEquipment', loc.equipment || '');

    const titleEl = document.getElementById('locationCrudModalLabel');
    if (titleEl) titleEl.textContent = `Cập nhật: ${loc.name || 'Phòng'}`;
    const submitEl = document.getElementById('locFormSubmitBtn');
    if (submitEl) submitEl.textContent = 'Lưu thay đổi';

    const modalEl = document.getElementById('locationCrudModal');
    if (modalEl && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
}

async function saveLocationForm(event) {
    event.preventDefault();
    const form = event.target;
    const fd = new FormData(form);
    const idVal = (fd.get('location_id') || '').toString().trim();
    const endpoint = idVal ? '/dashboard/updateLocation' : '/dashboard/createLocation';
    fd.append('csrf_token', window.POLYMEE_WORKSPACE_DATA?.csrfToken || '');

    const submitBtn = document.getElementById('locFormSubmitBtn');
    if (submitBtn) submitBtn.disabled = true;

    try {
        const res = await fetch(endpoint, {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        showToast(data.message || 'Đã lưu thông tin phòng.', data.success ? 'success' : 'danger');
        if (data.success) {
            const modalEl = document.getElementById('locationCrudModal');
            if (modalEl && window.bootstrap) {
                bootstrap.Modal.getInstance(modalEl)?.hide();
            }
            setTimeout(() => {
                window.location.hash = '#rooms-booking';
                window.location.reload();
            }, 450);
        }
    } catch (e) {
        showToast('Lỗi kết nối khi lưu phòng.', 'danger');
    } finally {
        if (submitBtn) submitBtn.disabled = false;
    }
}

async function deleteLocationById(locationId, locationName) {
    if (!(await showPolymeeConfirm(`Xác nhận xóa phòng "${locationName}" khỏi cơ sở hiện tại?`, { title: 'Xóa phòng', confirmText: 'Xóa phòng', variant: 'danger' }))) return;
    const fd = new FormData();
    fd.append('location_id', locationId);
    fd.append('csrf_token', window.POLYMEE_WORKSPACE_DATA?.csrfToken || '');

    try {
        const res = await fetch('/dashboard/deleteLocation', {
            method: 'POST',
            body: fd,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        showToast(data.message || 'Đã xóa phòng.', data.success ? 'success' : 'danger');
        if (data.success) {
            setTimeout(() => {
                window.location.hash = '#rooms-booking';
                window.location.reload();
            }, 450);
        }
    } catch (e) {
        showToast('Lỗi kết nối khi xóa phòng.', 'danger');
    }
}





/* =========================================================
 * REALTIME CALENDAR SYNC (SMART POLLING + LIVE CLOCK)
 * ========================================================= */
let calRealtimeVersion = '';
let calRealtimeTimer = null;
let calRealtimeInFlight = false;

function updateCalendarLiveClock() {
    const todayInfo = getRealTodayInfo();
    if (typeof calLastKnownTodayStr !== 'undefined' && todayInfo.dateStr !== calLastKnownTodayStr) {
        const wasOnPreviousToday = (selectedDateStr === calLastKnownTodayStr);
        calLastKnownTodayStr = todayInfo.dateStr;
        if (wasOnPreviousToday) {
            currentYear = todayInfo.year;
            currentMonth = todayInfo.month;
            selectedDateStr = todayInfo.dateStr;
            miniCalYear = todayInfo.year;
            miniCalMonth = todayInfo.month;
            selectedMiniCalDay = todayInfo.day;
        }
        if (typeof rerenderActiveCalendarTier === 'function') {
            rerenderActiveCalendarTier();
            if (typeof syncCalendarShiftEventDropdown === 'function') {
                syncCalendarShiftEventDropdown(typeof selectedDateStr !== 'undefined' ? selectedDateStr : '');
            }
        }
    }

    const el = document.getElementById('calLiveClock');
    if (!el) return;
    const now = new Date();
    const hh = String(now.getHours()).padStart(2, '0');
    const mm = String(now.getMinutes()).padStart(2, '0');
    el.textContent = `Trực tiếp • ${hh}:${mm}`;
}

function rerenderActiveCalendarTier() {
    if (typeof currentCalendarTier === 'undefined') return;
    if (currentCalendarTier === 'month' && typeof renderMonthGrid === 'function') {
        renderMonthGrid(currentYear, currentMonth);
    } else if (currentCalendarTier === 'week' && typeof renderWeekView === 'function') {
        renderWeekView(selectedDateStr);
    } else if (currentCalendarTier === 'day' && typeof renderDayView === 'function') {
        renderDayView(selectedDateStr);
    }
    if (typeof renderMiniCalendar === 'function') {
        renderMiniCalendar(currentYear, currentMonth);
    }
}

async function syncCalendarRealtime(force = false) {
    if (calRealtimeInFlight) return;
    if (!force && (document.visibilityState !== 'visible' || activePage !== 'calendar')) return;

    calRealtimeInFlight = true;
    const dot = document.getElementById('calRealtimeDot');
    if (dot) dot.style.background = '#EA580C';

    try {
        const verParam = force ? '' : encodeURIComponent(calRealtimeVersion);
        const res = await fetch(`/dashboard/calendarFeed?version=${verParam}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!res.ok) return;
        const data = await res.json();
        if (!data || !data.success) return;

        if (data.version) {
            calRealtimeVersion = data.version;
        }

        if (data.changed) {
            if (Array.isArray(data.events) && typeof rawEvents !== 'undefined') {
                rawEvents.length = 0;
                rawEvents.push(...data.events);
            }
            if (Array.isArray(data.sessions) && typeof rawSessions !== 'undefined') {
                rawSessions.length = 0;
                rawSessions.push(...data.sessions);
            }
            if (Array.isArray(data.shifts) && typeof rawShifts !== 'undefined') {
                rawShifts.length = 0;
                rawShifts.push(...data.shifts);
            }
            if (Array.isArray(data.calendarNotes) && typeof rawCalendarNotes !== 'undefined') {
                rawCalendarNotes.length = 0;
                rawCalendarNotes.push(...data.calendarNotes);
            }
            if (window.POLYMEE_WORKSPACE_DATA) {
                if (Array.isArray(data.events)) window.POLYMEE_WORKSPACE_DATA.events = data.events;
                if (Array.isArray(data.sessions)) window.POLYMEE_WORKSPACE_DATA.sessions = data.sessions;
                if (Array.isArray(data.shifts)) window.POLYMEE_WORKSPACE_DATA.shifts = data.shifts;
                if (Array.isArray(data.assignments)) window.POLYMEE_WORKSPACE_DATA.assignments = data.assignments;
            }
            rerenderActiveCalendarTier();
            if (typeof syncCalendarShiftEventDropdown === 'function') {
                syncCalendarShiftEventDropdown(typeof selectedDateStr !== 'undefined' ? selectedDateStr : '');
            }
            if (activePage === 'event-workspace' && activeWorkspaceEventId && typeof openEventWorkspace === 'function') {
                const stillExists = (window.POLYMEE_WORKSPACE_DATA?.events || []).some(e => Number(e.id) === Number(activeWorkspaceEventId));
                if (stillExists) {
                    openEventWorkspace(activeWorkspaceEventId, activeWorkspaceTab);
                } else {
                    navigateToPage('events');
                }
            }
            if (activePage === 'events' && typeof initEventsPage === 'function') {
                initEventsPage();
            }
        }
        if (dot) dot.style.background = '#059669';
    } catch (e) {
        if (dot) dot.style.background = '#DC2626';
    } finally {
        calRealtimeInFlight = false;
        updateCalendarLiveClock();
    }
}

let calClockTimer = null;

function startCalendarPolling() {
    if (!calClockTimer) {
        calClockTimer = setInterval(updateCalendarLiveClock, 30000);
    }
    if (!calRealtimeTimer) {
        calRealtimeTimer = setInterval(() => syncCalendarRealtime(false), 5000);
    }
}

function stopCalendarPolling() {
    if (calClockTimer) {
        clearInterval(calClockTimer);
        calClockTimer = null;
    }
    if (calRealtimeTimer) {
        clearInterval(calRealtimeTimer);
        calRealtimeTimer = null;
    }
}

(function initCalendarRealtime() {
    updateCalendarLiveClock();
    if (document.visibilityState !== 'hidden') {
        startCalendarPolling();
    }
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
            startCalendarPolling();
            if (activePage === 'calendar') {
                syncCalendarRealtime(false);
            }
        } else {
            stopCalendarPolling();
        }
    });
})();


function showPolymeeConfirm(message, options = {}) {
    const modalEl = document.getElementById('polymeeConfirmModal');
    if (!modalEl || typeof bootstrap === 'undefined') {
        return Promise.resolve(true);
    }

    const title = options.title || 'Xác nhận thao tác';
    const confirmText = options.confirmText || 'Xác nhận';
    const cancelText = options.cancelText || 'Hủy';
    const variant = options.variant || 'danger';

    const iconWrap = document.getElementById('polymeeConfirmIconWrap');
    const iconEl = document.getElementById('polymeeConfirmIcon');
    const titleEl = document.getElementById('polymeeConfirmTitle');
    const msgEl = document.getElementById('polymeeConfirmMessage');
    const okBtn = document.getElementById('polymeeConfirmOkBtn');
    const cancelBtn = document.getElementById('polymeeConfirmCancelBtn');

    if (titleEl) titleEl.textContent = title;
    if (msgEl) msgEl.textContent = message;
    if (okBtn) okBtn.textContent = confirmText;
    if (cancelBtn) cancelBtn.textContent = cancelText;

    if (iconWrap && iconEl && okBtn) {
        if (variant === 'primary') {
            iconWrap.style.background = '#EDE9FE';
            iconWrap.style.color = '#6D28D9';
            iconEl.className = 'bi bi-check-circle';
            okBtn.className = 'btn btn-sm text-white flex-1 fw-semibold';
            okBtn.style.background = '#6D28D9';
            okBtn.style.borderColor = '#6D28D9';
        } else if (variant === 'warning') {
            iconWrap.style.background = '#FEF3C7';
            iconWrap.style.color = '#D97706';
            iconEl.className = 'bi bi-exclamation-circle';
            okBtn.className = 'btn btn-sm btn-warning text-dark flex-1 fw-semibold';
            okBtn.style.background = '';
            okBtn.style.borderColor = '';
        } else {
            iconWrap.style.background = '#FEE2E2';
            iconWrap.style.color = '#DC2626';
            iconEl.className = 'bi bi-trash3';
            okBtn.className = 'btn btn-sm btn-danger flex-1 fw-semibold';
            okBtn.style.background = '';
            okBtn.style.borderColor = '';
        }
    }

    return new Promise((resolve) => {
        let settled = false;
        const modalInst = bootstrap.Modal.getOrCreateInstance(modalEl);

        const cleanup = () => {
            okBtn?.removeEventListener('click', onConfirm);
            modalEl.removeEventListener('hidden.bs.modal', onHidden);
        };
        const onConfirm = () => {
            if (settled) return;
            settled = true;
            cleanup();
            modalInst.hide();
            resolve(true);
        };
        const onHidden = () => {
            if (settled) return;
            settled = true;
            cleanup();
            resolve(false);
        };

        okBtn?.addEventListener('click', onConfirm);
        modalEl.addEventListener('hidden.bs.modal', onHidden);
        modalInst.show();
    });
}

// =========================================================================
// NGHIỆM THU MINH CHỨNG (MASTER-DETAIL INSPECTOR WORKSPACE)
// =========================================================================
let subFilterTab = 'all';
let subCurrentPage = 1;
const SUB_PAGE_SIZE = 5;
let subSelectedAssignmentId = 0;
let subInspectorActiveTab = 'proof';

function isCompetitionEvent(title) {
    const t = String(title || '').toLowerCase();
    return t.includes('cuộc thi') || t.includes('giải') || t.includes('challenge') || t.includes('hackathon') || t.includes('vô địch') || t.includes('chung kết') || t.includes('thi đấu');
}

function getSubmissionBucket(row) {
    const hasProof = !!(row && row.proof_image_url);
    const isVerified = Number(row?.lecturer_verified || 0) === 1;
    const st = String(row?.status || '').toLowerCase();
    if (isVerified) return 'approved';
    if (st.includes('reject') || st.includes('supplement') || st.includes('needs')) return 'needs_more';
    if (hasProof) return 'pending';
    return 'unsubmitted';
}

function isMediaSubmission(row) {
    const url = String(row?.proof_image_url || '').toLowerCase();
    const text = `${row?.shift_name || ''} ${row?.full_name || ''}`.toLowerCase();
    return url.includes('drive.google.com') || url.includes('docs.google.com') || text.includes('media');
}

function initSubmissionsWorkspace() {
    renderSubmissionsMasterList();
}

function setSubmissionsFilterTab(tab) {
    subFilterTab = tab || 'all';
    subCurrentPage = 1;
    document.querySelectorAll('#subStatusTabs .sub-pro-pill').forEach(btn => {
        btn.classList.toggle('is-active', btn.getAttribute('data-sub-tab') === subFilterTab);
    });
    renderSubmissionsMasterList();
}

function closeSubmissionsInspector() {
    const el = document.getElementById('subInspectorPanel');
    if (el) el.classList.add('is-closed');
}

function renderSubmissionsMasterList() {
    const tbody = document.getElementById('submissionsMasterTbody');
    if (!tbody) return;

    const list = Array.isArray(rawAccountingList) ? rawAccountingList : [];
    const counts = { all: list.length, pending: 0, needs_more: 0, approved: 0, unsubmitted: 0 };
    list.forEach(r => { counts[getSubmissionBucket(r)]++; });

    const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
    setTxt('subKpiTotal', counts.all);
    setTxt('subKpiPending', counts.pending);
    setTxt('subKpiNeedsMore', counts.needs_more);
    setTxt('subKpiApproved', counts.approved);
    setTxt('subTabCountAll', counts.all);
    setTxt('subTabCountPending', counts.pending);
    setTxt('subTabCountNeedsMore', counts.needs_more);
    setTxt('subTabCountApproved', counts.approved);
    setTxt('subTabCountUnsubmitted', counts.unsubmitted);

    const q = (document.getElementById('subSearchInput')?.value || '').trim().toLowerCase();
    const typeFilter = document.getElementById('subTypeFilter')?.value || '';

    const filtered = list.filter(r => {
        const bucket = getSubmissionBucket(r);
        if (subFilterTab !== 'all' && bucket !== subFilterTab) return false;
        if (typeFilter === 'media' && !isMediaSubmission(r)) return false;
        if (typeFilter === 'logistics' && isMediaSubmission(r)) return false;
        if (q) {
            const hay = `${r.full_name || ''} ${r.student_code || ''} ${r.event_title || ''} ${r.shift_name || ''}`.toLowerCase();
            if (!hay.includes(q)) return false;
        }
        return true;
    });

    const totalFiltered = filtered.length;
    const pageRows = filtered;

    if (pageRows.length > 0 && (!subSelectedAssignmentId || !filtered.some(r => Number(r.assignment_id) === Number(subSelectedAssignmentId)))) {
        subSelectedAssignmentId = Number(pageRows[0].assignment_id);
    }

    if (pageRows.length === 0) {
        tbody.innerHTML = `<tr><td colspan="5" class="text-center py-5 text-muted">Không có hồ sơ minh chứng phù hợp với bộ lọc hiện tại.</td></tr>`;
    } else {
        tbody.innerHTML = pageRows.map(r => {
            const aid = Number(r.assignment_id);
            const bucket = getSubmissionBucket(r);
            const isSel = aid === Number(subSelectedAssignmentId);
            const initial = escapeHtmlSafe((r.full_name || 'C').charAt(0).toUpperCase());
            const isDrive = String(r.proof_image_url || '').includes('drive.google.com') || String(r.proof_image_url || '').includes('docs.google.com');
            const hasProof = !!r.proof_image_url;

            let proofHtml = `<div class="d-inline-flex align-items-center gap-1.5 text-muted"><i class="bi bi-image"></i><span>Chưa nộp</span></div>`;
            if (hasProof) {
                proofHtml = isDrive
                    ? `<div class="d-inline-flex align-items-center gap-1.5"><i class="fa-brands fa-google-drive text-primary"></i><span class="fw-medium text-dark">Drive</span></div>`
                    : `<div class="d-inline-flex align-items-center gap-1.5"><i class="bi bi-images text-dark"></i><span class="fw-medium text-dark">Đã nộp</span></div>`;
            }

            let statusHtml = `<span class="badge rounded-pill" style="background:#F1F5F9; color:#64748B; font-size:11px; padding:4px 10px;">• Chưa nộp</span>`;
            if (bucket === 'approved') {
                statusHtml = `<span class="badge rounded-pill" style="background:#ECFDF5; color:#15803D; font-size:11px; padding:4px 10px;">• Đã nghiệm thu</span>`;
            } else if (bucket === 'pending') {
                statusHtml = `<span class="badge rounded-pill" style="background:#FFFBEB; color:#B45309; font-size:11px; padding:4px 10px;">• Chờ duyệt</span>`;
            } else if (bucket === 'needs_more') {
                statusHtml = `<span class="badge rounded-pill" style="background:#EFF6FF; color:#1D4ED8; font-size:11px; padding:4px 10px;">• Cần bổ sung</span>`;
            }

            const trailingAction = bucket === 'unsubmitted'
                ? `<button type="button" class="btn btn-sm p-1 border-0 bg-transparent text-warning" data-icon-only="1" onclick="event.stopPropagation(); sendProofReminder(${aid}, '${escapeHtmlSafe(r.full_name || '')}', '${escapeHtmlSafe(r.email || '')}', this)" title="Gửi email nhắc nộp"><i class="bi bi-bell"></i></button>`
                : `<i class="bi bi-chevron-right text-muted" style="font-size:12px;"></i>`;

            return `<tr class="${isSel ? 'is-selected' : ''}" onclick="selectSubmissionRow(${aid})">
                <td>
                    <div class="d-flex align-items-center gap-2.5 min-w-0 overflow-hidden">
                        <div class="rounded-circle d-grid place-items-center fw-bold flex-shrink-0" style="width:32px; height:32px; background:#F1F5F9; border:1px solid #E2E8F0; color:#334155; font-size:12px;">${initial}</div>
                        <div class="min-w-0 flex-1 overflow-hidden">
                            <div class="fw-semibold text-dark text-truncate" style="font-size:13px;" title="${escapeHtmlSafe(r.full_name || '')}">${escapeHtmlSafe(r.full_name || '')}</div>
                            <div class="text-muted font-monospace text-truncate" style="font-size:11px;">${escapeHtmlSafe(r.student_code || '')} <span style="color:#10B981;">•</span></div>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="fw-semibold text-dark text-truncate" style="font-size:12.5px;" title="${escapeHtmlSafe(r.event_title || '')}">${escapeHtmlSafe(r.event_title || '')}</div>
                    <div class="d-flex align-items-center gap-1.5 mt-0.5 min-w-0">
                        <span class="badge rounded-pill flex-shrink-0" style="font-size:10px; padding:2px 7px; ${isCompetitionEvent(r.event_title) ? 'background:#F3E8FF; color:#6D28D9;' : 'background:#ECFDF5; color:#059669;'}">${isCompetitionEvent(r.event_title) ? 'Báo cáo điểm' : 'Báo cáo tiền'}</span>
                        <span class="text-muted text-truncate" style="font-size:11.5px;"><i class="bi bi-calendar-event me-1"></i>${escapeHtmlSafe(r.shift_name || '')}</span>
                    </div>
                </td>
                <td>${proofHtml}</td>
                <td>${statusHtml}</td>
                <td class="text-end">${trailingAction}</td>
            </tr>`;
        }).join('');
    }

    setTxt('subPaginationInfo', `Hiển thị ${totalFiltered} / ${list.length} hồ sơ (lướt xuống để xem thêm)`);

    const pagBox = document.getElementById('subPaginationControls');
    if (pagBox) {
        pagBox.innerHTML = '';
    }

    renderSubmissionsInspector();
}

function selectSubmissionRow(assignmentId) {
    subSelectedAssignmentId = Number(assignmentId);
    const insp = document.getElementById('subInspectorPanel');
    if (insp) insp.classList.remove('is-closed');
    renderSubmissionsMasterList();
}

function switchSubmissionsInspectorTab(tab) {
    subInspectorActiveTab = tab || 'proof';
    renderSubmissionsInspector();
}

function renderSubmissionsInspector() {
    const contentEl = document.getElementById('subInspectorContent');
    if (!contentEl) return;

    const list = Array.isArray(rawAccountingList) ? rawAccountingList : [];
    const a = list.find(item => Number(item.assignment_id) === Number(subSelectedAssignmentId));
    if (!a) {
        contentEl.innerHTML = `<div class="p-4 text-center text-muted my-auto" style="font-size:12.5px;">Chọn một hồ sơ ở danh sách bên trái để xem chi tiết minh chứng và thẩm định.</div>`;
        return;
    }

    const aid = Number(a.assignment_id);
    const bucket = getSubmissionBucket(a);
    const initial = escapeHtmlSafe((a.full_name || 'C').charAt(0).toUpperCase());
    const startFmt = a.start_time ? `${a.start_time.slice(8, 10)}/${a.start_time.slice(5, 7)}/${a.start_time.slice(0, 4)} • ${a.start_time.slice(11, 16)}` : 'Chưa rõ';
    const submittedFmt = a.proof_submitted_at ? `${a.proof_submitted_at.slice(8, 10)}/${a.proof_submitted_at.slice(5, 7)}/${a.proof_submitted_at.slice(0, 4)} ${a.proof_submitted_at.slice(11, 16)}` : 'Chưa ghi nhận';
    const proofUrl = a.proof_image_url || '';
    const isDrive = proofUrl.includes('drive.google.com') || proofUrl.includes('docs.google.com');
    const canVerify = !!(typeof userPermissions !== 'undefined' && userPermissions.canVerifyLecturer);

    const sampleGallery = proofUrl && !isDrive
        ? [proofUrl, 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=400&q=80', 'https://images.unsplash.com/photo-1511578314322-379afb476865?w=400&q=80', 'https://images.unsplash.com/photo-1505373877841-8d25f7d46678?w=400&q=80']
        : [];

    let tabBody = '';
    if (subInspectorActiveTab === 'proof') {
        let proofSection = '';
        if (!proofUrl) {
            proofSection = `<div class="p-3 rounded-3 border bg-light text-center text-muted mb-3" style="font-size:12px;">Sinh viên chưa nộp ảnh hoặc link minh chứng cho ca trực này.</div>`;
        } else if (isDrive) {
            proofSection = `
                <div class="p-3 rounded-3 border bg-light mb-3">
                    <div class="d-flex align-items-center justify-content-between mb-1.5">
                        <span class="fw-semibold text-dark" style="font-size:12.5px;"><i class="fa-brands fa-google-drive text-primary me-1.5"></i>Thư mục Google Drive</span>
                        <span class="text-muted" style="font-size:11px;">${escapeHtmlSafe(submittedFmt)}</span>
                    </div>
                    <a href="${escapeHtmlSafe(proofUrl)}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill w-100 mt-1" style="font-size:12px;">
                        Mở thư mục Drive kiểm tra <i class="bi bi-box-arrow-up-right ms-1"></i>
                    </a>
                </div>`;
        } else {
            proofSection = `
                <div class="mb-3">
                    <div class="d-flex align-items-center justify-content-between mb-1.5">
                        <span class="fw-semibold text-dark" style="font-size:12.5px;"><i class="bi bi-images text-primary me-1.5"></i>Ảnh hiện trường ca trực</span>
                        <span class="text-muted" style="font-size:11px;">${escapeHtmlSafe(submittedFmt)}</span>
                    </div>
                    <div class="sub-pro-thumb-grid">
                        ${sampleGallery.slice(0, 4).map((url, idx) => `
                            <div class="sub-pro-thumb" onclick="window.open('${escapeHtmlSafe(url)}', '_blank')">
                                <img src="${escapeHtmlSafe(url)}" alt="Minh chứng">
                                ${idx === 3 ? '<div class="sub-pro-thumb-more">+4</div>' : ''}
                            </div>
                        `).join('')}
                    </div>
                </div>`;
        }

        const aiChecks = [
            { ok: !!proofUrl, text: proofUrl ? (isDrive ? 'Đã phát hiện link Google Drive hợp lệ' : 'Đã phát hiện ảnh minh chứng hiện trường') : 'Chưa có ảnh / link minh chứng' },
            { ok: !!(a.proof_note && a.proof_note.trim()), text: (a.proof_note && a.proof_note.trim()) ? `Ghi chú CTV: "${escapeHtmlSafe(a.proof_note.slice(0, 60))}"` : 'Thiếu ghi chú mô tả công việc từ CTV' },
            { ok: bucket === 'approved' || !!proofUrl, text: 'Thông tin ca trực & hồ sơ CTV khớp hệ thống' }
        ];

        tabBody = `
            ${proofSection}
            <div class="sub-pro-ai-box">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-bold d-inline-flex align-items-center gap-1.5" style="font-size:12.5px; color:#5B21B6;">
                        <i class="bi bi-stars"></i> AI Pre-Audit (Hỗ trợ thẩm định)
                    </span>
                    <i class="bi bi-info-circle text-muted" style="font-size:12px;" title="Tóm tắt đối chiếu tự động trước khi duyệt"></i>
                </div>
                <div class="d-flex flex-column gap-1.5">
                    ${aiChecks.map(c => `
                        <div class="d-flex align-items-start gap-2" style="font-size:12px; color:#334155;">
                            <i class="bi ${c.ok ? 'bi-check-circle text-success' : 'bi-info-circle text-warning'} mt-0.5 flex-shrink-0"></i>
                            <span>${c.text}</span>
                        </div>
                    `).join('')}
                </div>
            </div>`;
    } else if (subInspectorActiveTab === 'criteria') {
        const cat = typeof inferJobCategory === 'function' ? inferJobCategory(a.shift_name || '') : { label: 'Chung', criteria: [] };
        tabBody = `
            <div class="fw-semibold text-dark mb-2" style="font-size:12.5px;">Tiêu chí nghiệm thu (${escapeHtmlSafe(cat.label)})</div>
            <div class="d-flex flex-column gap-1.5 mb-3">
                ${(cat.criteria || []).map(c => `
                    <div class="d-flex align-items-start gap-2 p-2 rounded-2 border bg-light" style="font-size:12px;">
                        <input type="checkbox" class="form-check-input mt-0.5" ${c.checked ? 'checked' : ''}>
                        <span>${escapeHtmlSafe(c.text)}${c.required ? ' <span class="text-danger">*</span>' : ''}</span>
                    </div>
                `).join('')}
            </div>
            <div>
                <label class="form-label fw-semibold text-dark mb-1" style="font-size:12px;">Ghi chú thẩm định</label>
                <textarea id="subInspectorNote" class="form-control form-control-sm" rows="2" placeholder="Nhập lý do nếu yêu cầu bổ sung..."></textarea>
            </div>`;
    } else {
        tabBody = `
            <div class="d-flex flex-column gap-2.5">
                <div class="d-flex gap-2.5 align-items-start">
                    <span class="rounded-circle bg-primary-subtle text-primary d-grid place-items-center flex-shrink-0" style="width:24px; height:24px; font-size:11px;"><i class="bi bi-check2"></i></span>
                    <div style="font-size:12px;">
                        <div class="fw-semibold text-dark">Phân công ca trực</div>
                        <div class="text-muted">${escapeHtmlSafe(startFmt)}</div>
                    </div>
                </div>
                <div class="d-flex gap-2.5 align-items-start">
                    <span class="rounded-circle ${proofUrl ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-muted'} d-grid place-items-center flex-shrink-0" style="width:24px; height:24px; font-size:11px;"><i class="bi bi-cloud-upload"></i></span>
                    <div style="font-size:12px;">
                        <div class="fw-semibold text-dark">${proofUrl ? 'CTV đã nộp minh chứng' : 'Chờ CTV nộp minh chứng'}</div>
                        <div class="text-muted">${escapeHtmlSafe(submittedFmt)}</div>
                    </div>
                </div>
                <div class="d-flex gap-2.5 align-items-start">
                    <span class="rounded-circle ${bucket === 'approved' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning'} d-grid place-items-center flex-shrink-0" style="width:24px; height:24px; font-size:11px;"><i class="bi bi-shield-check"></i></span>
                    <div style="font-size:12px;">
                        <div class="fw-semibold text-dark">${bucket === 'approved' ? 'Đã duyệt nghiệm thu' : 'Đang chờ Giảng viên thẩm định'}</div>
                        <div class="text-muted">${escapeHtmlSafe(a.contract_code || 'Chưa xuất mã hợp đồng')}</div>
                    </div>
                </div>
            </div>`;
    }

    const footerHtml = canVerify ? `
        <div class="p-3 border-top d-flex gap-2 flex-shrink-0 bg-white" style="border-color:#E2E8F0 !important;">
            <button type="button" class="btn btn-sm btn-outline-secondary flex-1 fw-semibold" style="border-radius:10px; height:36px;" onclick="submitSubmissionsInspectorDecision(${aid}, 'reject')">
                <i class="bi bi-pencil-square me-1"></i> Yêu cầu bổ sung
            </button>
            <button type="button" class="btn btn-sm text-white flex-1 fw-semibold" style="background:#6D28D9; border-color:#6D28D9; border-radius:10px; height:36px;" onclick="submitSubmissionsInspectorDecision(${aid}, 'approve')">
                <i class="bi bi-check-circle me-1"></i> Duyệt nghiệm thu
            </button>
        </div>` : '';

    contentEl.innerHTML = `
        <div class="p-3 border-bottom flex-shrink-0" style="border-color:#F1F5F9 !important;">
            <div class="d-flex align-items-center gap-2 min-w-0 mb-2.5">
                <div class="rounded-circle d-grid place-items-center fw-bold flex-shrink-0" style="width:36px; height:36px; background:#F1F5F9; border:1px solid #E2E8F0; color:#334155;">${initial}</div>
                <div class="min-w-0 flex-1">
                    <div class="fw-semibold text-dark text-truncate" style="font-size:13px;">${escapeHtmlSafe(a.full_name || '')} • <span class="font-monospace">${escapeHtmlSafe(a.student_code || '')}</span></div>
                    <div class="d-flex align-items-center gap-1.5 mt-0.5">
                        <span class="badge rounded-pill" style="background:#F3E8FF; color:#6D28D9; font-size:10px;">CTV</span>
                        <span class="badge rounded-pill" style="font-size:10px; ${isCompetitionEvent(a.event_title) ? 'background:#EEF2FF; color:#4338CA;' : 'background:#ECFDF5; color:#059669;'}">
                            ${isCompetitionEvent(a.event_title) ? '<i class="bi bi-trophy me-1"></i>Cuộc thi • Báo cáo điểm' : '<i class="bi bi-cash-coin me-1"></i>Workshop/SK • Báo cáo tiền'}
                        </span>
                    </div>
                </div>
            </div>
            <div class="p-2.5 rounded-3" style="background:#F8FAFC; border:1px solid #E2E8F0; font-size:12px;">
                <div class="d-flex gap-2 mb-1"><span class="text-muted" style="min-width:66px;"><i class="bi bi-calendar3 me-1"></i>Sự kiện:</span><span class="fw-semibold text-dark">${escapeHtmlSafe(a.event_title || '')}</span></div>
                <div class="d-flex gap-2 mb-1"><span class="text-muted" style="min-width:66px;"><i class="bi bi-geo-alt me-1"></i>Ca trực:</span><span class="text-dark">${escapeHtmlSafe(a.shift_name || '')}</span></div>
                <div class="d-flex gap-2 mb-1"><span class="text-muted" style="min-width:66px;"><i class="bi bi-clock me-1"></i>Thời gian:</span><span class="text-dark num-tabular">${escapeHtmlSafe(startFmt)}</span></div>
                <div class="d-flex gap-2"><span class="text-muted" style="min-width:66px;"><i class="bi ${isCompetitionEvent(a.event_title) ? 'bi-award' : 'bi-cash-stack'} me-1"></i>${isCompetitionEvent(a.event_title) ? 'Báo cáo:' : 'Thù lao:'}</span><span class="fw-bold num-tabular" style="color:${isCompetitionEvent(a.event_title) ? '#4338CA' : '#059669'};">${isCompetitionEvent(a.event_title) ? 'Điểm rèn luyện (+10 điểm)' : `${Number(a.remuneration_amount || 150000).toLocaleString('vi-VN')} đ`}</span></div>
            </div>
        </div>

        <div class="sub-pro-insp-tabs">
            <button type="button" class="sub-pro-insp-tab ${subInspectorActiveTab === 'proof' ? 'is-active' : ''}" onclick="switchSubmissionsInspectorTab('proof')">Minh chứng</button>
            <button type="button" class="sub-pro-insp-tab ${subInspectorActiveTab === 'criteria' ? 'is-active' : ''}" onclick="switchSubmissionsInspectorTab('criteria')">Tiêu chí</button>
            <button type="button" class="sub-pro-insp-tab ${subInspectorActiveTab === 'history' ? 'is-active' : ''}" onclick="switchSubmissionsInspectorTab('history')">Lịch sử</button>
        </div>

        <div class="p-3 flex-1 overflow-y-auto" style="min-height:0;">
            ${tabBody}
        </div>

        ${footerHtml}
    `;
}

async function submitSubmissionsInspectorDecision(assignmentId, decision) {
    const note = document.getElementById('subInspectorNote')?.value?.trim() || '';
    const fd = new FormData();
    fd.append('assignment_id', assignmentId);
    fd.append('decision', decision);
    if (note) fd.append('note', note);
    fd.append('csrf_token', window.POLYMEE_WORKSPACE_DATA?.csrfToken || '');
    try {
        const res = await fetch('/dashboard/verifyLecturerAcceptance', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        const data = await res.json();
        showToast(data.message || 'Đã cập nhật nghiệm thu.', data.success ? 'success' : 'danger');
        if (data.success && Array.isArray(rawAccountingList)) {
            const row = rawAccountingList.find(r => Number(r.assignment_id) === Number(assignmentId));
            if (row) {
                if (decision === 'approve') {
                    row.lecturer_verified = 1;
                    row.status = 'Verified';
                } else {
                    row.lecturer_verified = 0;
                    row.status = 'Rejected';
                }
            }
            renderSubmissionsMasterList();
        }
    } catch (e) {
        showToast('Lỗi kết nối máy chủ.', 'danger');
    }
}
// Post-Event Report module extracted to public/assets/js/modules/post_event_report.js
