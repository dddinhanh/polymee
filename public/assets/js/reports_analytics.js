/**
 * PolyMee Analytics & Reports Engine (Apple-inspired Minimal Analytics)
 * 100% Real Data from rawEvents, rawShifts, rawAccountingList, userPermissions
 */
(function () {
    let reportTimePreset = 'all';
    let reportSortKey = 'date';
    let reportSortDir = 'asc';
    let lastFilteredReportData = { events: [], shifts: [], accounting: [], rows: [] };

    function normText(str) {
        return (str || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[đĐ]/g, 'd').toLowerCase().trim();
    }

    function fmtMoney(num) {
        return window.PolyMeeUtils ? window.PolyMeeUtils.formatMoney(num) : (Math.round(Number(num) || 0).toLocaleString('vi-VN') + ' đ');
    }

    function escapeHtml(str) {
        return window.PolyMeeUtils
            ? window.PolyMeeUtils.escapeHtml(str)
            : String(str ?? '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
    }

    function populateReportDeptOptions() {
        const sel = document.getElementById('reportDeptFilter');
        if (!sel || sel.options.length > 1 || typeof rawEvents === 'undefined') return;
        const depts = Array.from(new Set(rawEvents.map(e => (e.department || '').trim()).filter(Boolean))).sort();
        depts.forEach(d => {
            const opt = document.createElement('option');
            opt.value = d;
            opt.textContent = d;
            sel.appendChild(opt);
        });
    }

    function getDateBounds() {
        if (reportTimePreset === 'all') return { from: null, to: null };
        if (reportTimePreset === 'month') {
            const ym = document.getElementById('reportMonthPicker')?.value || '2026-11';
            const [y, m] = ym.split('-').map(Number);
            if (!y || !m) return { from: null, to: null };
            const lastDay = new Date(y, m, 0).getDate();
            return {
                from: `${y}-${String(m).padStart(2, '0')}-01`,
                to: `${y}-${String(m).padStart(2, '0')}-${String(lastDay).padStart(2, '0')}`
            };
        }
        if (reportTimePreset === 'semester') {
            const sem = document.getElementById('reportSemesterSelect')?.value || 'fall';
            const yr = document.getElementById('reportSemesterYear')?.value || '2026';
            if (sem === 'spring') return { from: `${yr}-01-01`, to: `${yr}-04-30` };
            if (sem === 'summer') return { from: `${yr}-05-01`, to: `${yr}-08-31` };
            return { from: `${yr}-09-01`, to: `${yr}-12-31` };
        }
        const from = document.getElementById('reportDateFrom')?.value || null;
        const to = document.getElementById('reportDateTo')?.value || null;
        return { from, to };
    }

    function getFilteredData() {
        const allEvents = typeof rawEvents !== 'undefined' ? rawEvents : [];
        const allShifts = typeof rawShifts !== 'undefined' ? rawShifts : [];
        const allAcc = typeof rawAccountingList !== 'undefined' ? rawAccountingList : [];
        const deptFilter = document.getElementById('reportDeptFilter')?.value || '';
        const typeFilter = (document.getElementById('reportTypeFilter')?.value || '').toUpperCase();
        const { from, to } = getDateBounds();

        const inDateRange = (dtStr) => {
            const d = (dtStr || '').substring(0, 10);
            if (!d) return true;
            if (from && d < from) return false;
            if (to && d > to) return false;
            return true;
        };

        // Role scoping: if user cannot view all accounting or manage shifts, scope to own department if applicable
        const canViewAll = Boolean(userPermissions?.canViewAllAccounting || userPermissions?.canCreateShift);
        const userDept = (!canViewAll && currentUser?.department) ? currentUser.department : '';

        const filteredEvents = allEvents.filter(e => {
            if (!inDateRange(e.start_time)) return false;
            if (deptFilter && (e.department || '') !== deptFilter) return false;
            if (userDept && e.department && e.department !== userDept && userPermissions?.role === 'ORGANIZER') return false;
            return true;
        });
        const eventIdSet = new Set(filteredEvents.map(e => Number(e.id)));

        const filteredShifts = allShifts.filter(s => {
            if (!eventIdSet.has(Number(s.event_id))) return false;
            if (typeFilter && (s.shift_type || 'FACILITY').toUpperCase() !== typeFilter) return false;
            return true;
        });
        const shiftIdSet = new Set(filteredShifts.map(s => Number(s.id)));

        const filteredAcc = allAcc.filter(a => {
            if (a.event_id && !eventIdSet.has(Number(a.event_id))) return false;
            if (a.shift_id && shiftIdSet.size > 0 && typeFilter && !shiftIdSet.has(Number(a.shift_id))) return false;
            if (!canViewAll && userPermissions?.role !== 'ADMIN' && userPermissions?.role !== 'STAFF' && currentUser?.id) {
                if (Number(a.user_id) && Number(a.user_id) !== Number(currentUser.id)) return false;
            }
            return true;
        });

        // Build per-event rows
        const refDate = '2026-11-21';
        const rows = filteredEvents.map(e => {
            const evShifts = filteredShifts.filter(s => Number(s.event_id) === Number(e.id));
            const evAcc = filteredAcc.filter(a => Number(a.event_id) === Number(e.id));
            const target = evShifts.reduce((acc, s) => acc + Number(s.quota ?? s.target_qty ?? 0), 0);
            const assigned = evShifts.reduce((acc, s) => acc + Number(s.quota_assigned ?? 0), 0);
            const fillPct = target > 0 ? Math.min(100, Math.round((assigned / target) * 100)) : null;
            const approvedAcc = evAcc.filter(a => Number(a.lecturer_verified) === 1 || ['Approved', 'Signed_Paid', 'Paid'].includes(a.accounting_status)).length;
            const paidAmount = evAcc
                .filter(a => ['Signed_Paid', 'Paid'].includes(a.accounting_status))
                .reduce((sum, a) => sum + Number(a.remuneration_amount || 0), 0);
            const dateStr = (e.start_time || '').substring(0, 10);
            const isEnded = dateStr < refDate;

            return {
                id: Number(e.id),
                title: e.title || 'Sự kiện',
                department: e.department || 'Chung',
                location: e.location_name || 'FPT Polytechnic',
                date: dateStr,
                shiftCount: evShifts.length,
                target,
                assigned,
                fillPct,
                totalAcc: evAcc.length,
                approvedAcc,
                paidAmount,
                isEnded,
                shifts: evShifts,
                accounting: evAcc,
            };
        });

        return { events: filteredEvents, shifts: filteredShifts, accounting: filteredAcc, rows };
    }

    function renderKpis(data) {
        const { events, shifts, accounting } = data;
        const totalTarget = shifts.reduce((s, x) => s + Number(x.quota ?? x.target_qty ?? 0), 0);
        const totalAssigned = shifts.reduce((s, x) => s + Number(x.quota_assigned ?? 0), 0);
        const fillRate = totalTarget > 0 ? ((totalAssigned / totalTarget) * 100).toFixed(1) + '%' : '—';

        const acceptedCount = accounting.filter(a => Number(a.lecturer_verified) === 1 || ['Approved', 'Signed_Paid', 'Paid'].includes(a.accounting_status)).length;
        const pendingCount = accounting.filter(a => Number(a.lecturer_verified) !== 1 && a.accounting_status !== 'Revision_Required').length;

        const paidSum = accounting.filter(a => ['Signed_Paid', 'Paid'].includes(a.accounting_status)).reduce((s, a) => s + Number(a.remuneration_amount || 0), 0);
        const pendingPaySum = accounting.filter(a => (Number(a.lecturer_verified) === 1 || a.accounting_status === 'Approved') && !['Signed_Paid', 'Paid'].includes(a.accounting_status)).reduce((s, a) => s + Number(a.remuneration_amount || 0), 0);

        document.getElementById('repKpiEvents').textContent = events.length;
        document.getElementById('repKpiEventsSub').textContent = `${shifts.length} buổi / ca trực`;
        document.getElementById('repKpiFillRate').textContent = fillRate;
        document.getElementById('repKpiFillSub').textContent = `${totalAssigned} / ${totalTarget} vị trí`;
        document.getElementById('repKpiAccepted').textContent = `${acceptedCount}/${accounting.length}`;
        document.getElementById('repKpiAcceptedSub').textContent = `${pendingCount} hồ sơ chờ duyệt`;
        document.getElementById('repKpiPaid').textContent = fmtMoney(paidSum);
        document.getElementById('repKpiPaidSub').textContent = `${fmtMoney(pendingPaySum)} chờ chi trả`;
    }

    function renderTrendChart(data) {
        const container = document.getElementById('repTrendChartContainer');
        if (!container) return;

        const map = {};
        data.events.forEach(e => {
            const d = (e.start_time || '').substring(0, 10);
            if (!d) return;
            if (!map[d]) map[d] = { date: d, events: 0, shifts: 0 };
            map[d].events++;
        });
        data.shifts.forEach(s => {
            const d = (s.start_time || '').substring(0, 10);
            if (!d) return;
            if (!map[d]) map[d] = { date: d, events: 0, shifts: 0 };
            map[d].shifts++;
        });

        const series = Object.values(map).sort((a, b) => a.date.localeCompare(b.date));
        if (series.length === 0) {
            container.innerHTML = `
                <div class="d-flex flex-column align-items-center justify-content-center h-100 py-5 text-muted">
                    <i class="bi bi-bar-chart mb-2" style="font-size: 24px; opacity: 0.4;"></i>
                    <div style="font-size: 13px;">Không có dữ liệu xu hướng trong khoảng lọc này</div>
                </div>`;
            return;
        }

        const W = 560, H = 200, padL = 32, padR = 12, padT = 14, padB = 28;
        const plotW = W - padL - padR, plotH = H - padT - padB;
        const maxVal = Math.max(2, ...series.map(d => Math.max(d.events, d.shifts)));
        const stepW = plotW / series.length;
        const barW = Math.min(14, Math.max(5, stepW * 0.3));

        const gridLines = [0, 0.25, 0.5, 0.75, 1].map(r => {
            const y = padT + plotH * (1 - r);
            const label = Math.round(maxVal * r);
            return `<line x1="${padL}" y1="${y}" x2="${W - padR}" y2="${y}" stroke="rgba(17,17,17,0.06)" stroke-width="1"/>
                    <text x="${padL - 6}" y="${y + 3}" text-anchor="end" fill="#8E8E93" font-size="10">${label}</text>`;
        }).join('');

        const bars = series.map((d, i) => {
            const cx = padL + i * stepW + stepW / 2;
            const hEv = (d.events / maxVal) * plotH;
            const hSh = (d.shifts / maxVal) * plotH;
            const label = d.date.substring(8, 10) + '/' + d.date.substring(5, 7);
            return `
                <g class="rep-bar-group" data-date="${label}" data-ev="${d.events}" data-sh="${d.shifts}">
                    <rect x="${cx - barW - 1.5}" y="${padT + plotH - hEv}" width="${barW}" height="${Math.max(2, hEv)}" rx="3" fill="#111111"/>
                    <rect x="${cx + 1.5}" y="${padT + plotH - hSh}" width="${barW}" height="${Math.max(2, hSh)}" rx="3" fill="#EA580C"/>
                    <text x="${cx}" y="${H - 8}" text-anchor="middle" fill="#6E6E73" font-size="10">${label}</text>
                </g>`;
        }).join('');

        container.innerHTML = `
            <svg viewBox="0 0 ${W} ${H}" class="w-100 h-100" style="max-height: 220px; overflow: visible;">
                ${gridLines}
                ${bars}
            </svg>
            <div id="repChartTooltip" class="position-absolute px-2.5 py-1.5 rounded-2 bg-dark text-white d-none" style="font-size: 11px; pointer-events: none; z-index: 10; white-space: nowrap;"></div>
        `;

        const tip = document.getElementById('repChartTooltip');
        container.querySelectorAll('.rep-bar-group').forEach(g => {
            g.style.cursor = 'pointer';
            g.addEventListener('mouseenter', e => {
                if (!tip) return;
                tip.innerHTML = `<strong>${g.dataset.date}</strong> • ${g.dataset.ev} sự kiện • ${g.dataset.sh} ca trực`;
                tip.classList.remove('d-none');
                const rect = container.getBoundingClientRect();
                tip.style.left = Math.min(rect.width - 180, Math.max(8, e.clientX - rect.left - 40)) + 'px';
                tip.style.top = '4px';
            });
            g.addEventListener('mouseleave', () => tip && tip.classList.add('d-none'));
        });
    }

    function renderBreakdowns(data) {
        const recEl = document.getElementById('repRecruitmentStats');
        const accEl = document.getElementById('repAcceptancePaymentStats');
        if (recEl) {
            const mediaShifts = data.shifts.filter(s => (s.shift_type || '').toUpperCase() === 'MEDIA');
            const facShifts = data.shifts.filter(s => (s.shift_type || 'FACILITY').toUpperCase() === 'FACILITY');
            if (mediaShifts.length + facShifts.length === 0) {
                recEl.innerHTML = `<div class="text-muted small py-2">Chưa có ca trực nào trong bộ lọc này.</div>`;
            } else {
                const calc = (arr) => {
                    const t = arr.reduce((a, s) => a + Number(s.quota ?? s.target_qty ?? 0), 0);
                    const g = arr.reduce((a, s) => a + Number(s.quota_assigned ?? 0), 0);
                    return { count: arr.length, target: t, assigned: g, pct: t > 0 ? Math.min(100, Math.round((g / t) * 100)) : 0 };
                };
                const m = calc(mediaShifts), f = calc(facShifts);
                recEl.innerHTML = `
                    <div>
                        <div class="d-flex justify-content-between mb-1" style="font-size: 12px;">
                            <span class="fw-medium text-dark">Media &amp; Truyền thông (${m.count} ca)</span>
                            <span class="text-muted num-tabular">${m.assigned}/${m.target} (${m.pct}%)</span>
                        </div>
                        <div class="progress" style="height: 6px; background: #F4F4F5;"><div class="progress-bar" style="width:${m.pct}%; background:#EA580C;"></div></div>
                    </div>
                    <div>
                        <div class="d-flex justify-content-between mb-1" style="font-size: 12px;">
                            <span class="fw-medium text-dark">Hậu cần &amp; Kỹ thuật (${f.count} ca)</span>
                            <span class="text-muted num-tabular">${f.assigned}/${f.target} (${f.pct}%)</span>
                        </div>
                        <div class="progress" style="height: 6px; background: #F4F4F5;"><div class="progress-bar" style="width:${f.pct}%; background:#111111;"></div></div>
                    </div>`;
            }
        }

        if (accEl) {
            const acc = data.accounting;
            if (acc.length === 0) {
                accEl.innerHTML = `<div class="text-muted small py-2">Chưa có hồ sơ nghiệm thu / thù lao nào.</div>`;
            } else {
                const paid = acc.filter(a => ['Signed_Paid', 'Paid'].includes(a.accounting_status));
                const approvedOnly = acc.filter(a => (Number(a.lecturer_verified) === 1 || a.accounting_status === 'Approved') && !['Signed_Paid', 'Paid'].includes(a.accounting_status));
                const revision = acc.filter(a => a.accounting_status === 'Revision_Required');
                const pending = acc.filter(a => Number(a.lecturer_verified) !== 1 && !['Approved', 'Signed_Paid', 'Paid', 'Revision_Required'].includes(a.accounting_status));
                const total = acc.length;
                const pct = n => Math.round((n / total) * 100);
                accEl.innerHTML = `
                    <div class="progress" style="height: 8px; background: #F4F4F5; border-radius: 999px; overflow: hidden;">
                        <div class="progress-bar" style="width:${pct(paid.length)}%; background:#059669;" title="Đã chi trả: ${paid.length}"></div>
                        <div class="progress-bar" style="width:${pct(approvedOnly.length)}%; background:#111111;" title="Đã duyệt chờ chi: ${approvedOnly.length}"></div>
                        <div class="progress-bar" style="width:${pct(pending.length)}%; background:#D97706;" title="Chờ duyệt: ${pending.length}"></div>
                        <div class="progress-bar" style="width:${pct(revision.length)}%; background:#DC2626;" title="Cần bổ sung: ${revision.length}"></div>
                    </div>
                    <div class="d-flex flex-wrap gap-3 pt-1" style="font-size: 11.5px;">
                        <span class="text-muted"><span style="color:#059669;">●</span> Đã chi (${paid.length})</span>
                        <span class="text-muted"><span style="color:#111111;">●</span> Chờ chi (${approvedOnly.length})</span>
                        <span class="text-muted"><span style="color:#D97706;">●</span> Chờ duyệt (${pending.length})</span>
                        <span class="text-muted"><span style="color:#DC2626;">●</span> Bổ sung (${revision.length})</span>
                    </div>`;
            }
        }
    }

    function getDisplayRows() {
        const q = normText(document.getElementById('repTableSearch')?.value || '');
        const statusFilter = document.getElementById('repTableStatusFilter')?.value || '';
        let rows = lastFilteredReportData.rows.filter(r => {
            if (q && !normText(r.title + ' ' + r.department + ' ' + r.location).includes(q)) return false;
            if (statusFilter === 'upcoming' && r.isEnded) return false;
            if (statusFilter === 'ended' && !r.isEnded) return false;
            return true;
        });

        rows.sort((a, b) => {
            let cmp = 0;
            if (reportSortKey === 'title') cmp = a.title.localeCompare(b.title);
            else if (reportSortKey === 'shifts') cmp = a.shiftCount - b.shiftCount;
            else if (reportSortKey === 'fill') cmp = (a.fillPct ?? -1) - (b.fillPct ?? -1);
            else if (reportSortKey === 'paid') cmp = a.paidAmount - b.paidAmount;
            else cmp = a.date.localeCompare(b.date);
            return reportSortDir === 'asc' ? cmp : -cmp;
        });
        return rows;
    }

    window.renderReportsTableOnly = function () {
        const tbody = document.getElementById('reportsEventTableBody');
        const badge = document.getElementById('repTableCountBadge');
        if (!tbody) return;
        const rows = getDisplayRows();
        if (badge) badge.textContent = `${rows.length} sự kiện`;

        if (rows.length === 0) {
            tbody.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-muted">Không có sự kiện nào khớp với điều kiện lọc hiện tại.</td></tr>`;
            return;
        }

        tbody.innerHTML = rows.map(r => `
            <tr style="cursor:pointer;" onclick="openReportEventDrawer(${r.id})">
                <td>
                    <div class="fw-semibold text-dark">${escapeHtml(r.title)}</div>
                    <div class="text-muted" style="font-size: 11.5px;">${escapeHtml(r.department)} • ${escapeHtml(r.location)}</div>
                </td>
                <td class="num-tabular text-muted">${escapeHtml(r.date)}</td>
                <td class="text-end num-tabular fw-medium">${r.shiftCount}</td>
                <td class="text-end num-tabular">${r.fillPct !== null ? `${r.assigned}/${r.target} (${r.fillPct}%)` : '—'}</td>
                <td class="text-end num-tabular">${r.totalAcc > 0 ? `${r.approvedAcc}/${r.totalAcc} đã duyệt` : '—'}</td>
                <td class="text-end num-tabular fw-semibold text-dark">${fmtMoney(r.paidAmount)}</td>
                <td class="text-end text-nowrap">
                    <button type="button" class="btn-row-action me-1" title="AI Tổng hợp Báo cáo sau sự kiện" onclick="event.stopPropagation(); openPostEventAiReportModal(${r.id})">
                        <i class="bi bi-stars" style="color: #EA580C;"></i><span>AI Báo cáo</span>
                    </button>
                    <button type="button" class="btn-row-action" onclick="event.stopPropagation(); openReportEventDrawer(${r.id})">
                        <i class="bi bi-chevron-right"></i>
                    </button>
                </td>
            </tr>
        `).join('');
    };

    window.renderReportsAnalytics = function () {
        populateReportDeptOptions();
        lastFilteredReportData = getFilteredData();
        renderKpis(lastFilteredReportData);
        renderTrendChart(lastFilteredReportData);
        renderBreakdowns(lastFilteredReportData);
        renderReportsTableOnly();
    };

    window.setReportTimePreset = function (preset, btn) {
        reportTimePreset = preset;
        document.querySelectorAll('#reportTimePresetGroup .cal-view-btn').forEach(b => b.classList.remove('active'));
        if (btn) btn.classList.add('active');
        const toggleWrap = (id, show) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.toggle('d-none', !show);
            el.classList.toggle('d-flex', show);
        };
        toggleWrap('reportMonthWrap', preset === 'month');
        toggleWrap('reportSemesterWrap', preset === 'semester');
        toggleWrap('reportCustomDateWrap', preset === 'custom');
        renderReportsAnalytics();
    };

    window.resetReportFilters = function () {
        reportTimePreset = 'all';
        document.querySelectorAll('#reportTimePresetGroup .cal-view-btn').forEach((b, i) => b.classList.toggle('active', i === 0));
        ['reportMonthWrap', 'reportSemesterWrap', 'reportCustomDateWrap'].forEach(id => {
            const el = document.getElementById(id);
            if (el) { el.classList.add('d-none'); el.classList.remove('d-flex'); }
        });
        ['reportDeptFilter', 'reportTypeFilter', 'repTableSearch', 'repTableStatusFilter'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.value = '';
        });
        renderReportsAnalytics();
    };

    window.sortReportsTable = function (key) {
        if (reportSortKey === key) reportSortDir = reportSortDir === 'asc' ? 'desc' : 'asc';
        else { reportSortKey = key; reportSortDir = 'asc'; }
        renderReportsTableOnly();
    };

    window.openReportEventDrawer = function (eventId) {
        const row = lastFilteredReportData.rows.find(r => r.id === Number(eventId));
        if (!row || typeof openSaasDrawer !== 'function') return;

        const shiftsHtml = row.shifts.length === 0
            ? `<div class="text-muted small py-2">Sự kiện này chưa phân rã ca trực.</div>`
            : row.shifts.map(s => `
                <div class="p-2.5 border rounded-3 mb-2 d-flex align-items-center justify-content-between" style="border-color: var(--fpt-slate-border) !important;">
                    <div>
                        <div class="fw-semibold text-dark" style="font-size: 13px;">${escapeHtml(s.name)}</div>
                        <div class="text-muted num-tabular" style="font-size: 11.5px;">${(s.start_time || '').substring(11, 16)}–${(s.end_time || '').substring(11, 16)} • ${Number(s.quota_assigned ?? 0)}/${Number(s.quota ?? s.target_qty ?? 0)} CTV</div>
                    </div>
                    <span class="num-tabular fw-semibold text-dark" style="font-size: 12.5px;">${/cuộc thi|giải|challenge|hackathon|vô địch|chung kết|thi đấu/i.test(row.title) ? 'Báo cáo điểm' : fmtMoney(s.remuneration_amount)}</span>
                </div>
            `).join('');

        const bodyHtml = `
            <div class="d-flex flex-column gap-3">
                <div class="saas-kv-grid">
                    <div class="saas-kv-item"><span class="saas-kv-label">Bộ môn</span><span class="saas-kv-val">${escapeHtml(row.department)}</span></div>
                    <div class="saas-kv-item"><span class="saas-kv-label">Ngày tổ chức</span><span class="saas-kv-val num-tabular">${escapeHtml(row.date)}</span></div>
                    <div class="saas-kv-item"><span class="saas-kv-label">Lấp đầy CTV</span><span class="saas-kv-val num-tabular">${row.fillPct !== null ? `${row.assigned}/${row.target} (${row.fillPct}%)` : '—'}</span></div>
                    <div class="saas-kv-item"><span class="saas-kv-label">Đã giải ngân</span><span class="saas-kv-val num-tabular">${fmtMoney(row.paidAmount)}</span></div>
                </div>
                <div>
                    <h6 class="fw-semibold text-dark mb-2" style="font-size: 13px;">Danh sách ca trực (${row.shiftCount})</h6>
                    ${shiftsHtml}
                </div>
            </div>`;
        const footerHtml = `
            <button type="button" class="btn btn-sm btn-light border rounded-pill px-3" onclick="closeSaasDrawer()">Đóng</button>
            <button type="button" class="btn btn-sm btn-dark rounded-pill px-3 ms-auto d-inline-flex align-items-center gap-1.5" onclick="closeSaasDrawer(); openPostEventAiReportModal(${row.id})">
                <i class="bi bi-stars" style="color: #FDBA74;"></i><span>AI Báo cáo tổng kết</span>
            </button>`;
        openSaasDrawer(row.title, `${row.department} • ${row.location}`, bodyHtml, footerHtml);
    };

    window.exportFilteredReportCsv = function () {
        const rows = getDisplayRows();
        if (rows.length === 0) {
            if (typeof showToast === 'function') showToast('Không có dữ liệu để xuất CSV theo bộ lọc hiện tại.', 'warning');
            return;
        }
        const headers = ['Sự kiện', 'Bộ môn', 'Địa điểm', 'Ngày', 'Số ca', 'CTV đã phân công', 'Chỉ tiêu CTV', 'Tỷ lệ lấp đầy (%)', 'Hồ sơ đã duyệt', 'Tổng hồ sơ', 'Đã giải ngân (VNĐ)'];
        const csvLines = [headers.join(',')].concat(rows.map(r => [
            `"${r.title.replace(/"/g, '""')}"`,
            `"${r.department.replace(/"/g, '""')}"`,
            `"${r.location.replace(/"/g, '""')}"`,
            r.date,
            r.shiftCount,
            r.assigned,
            r.target,
            r.fillPct !== null ? r.fillPct : '',
            r.approvedAcc,
            r.totalAcc,
            r.paidAmount
        ].join(',')));

        const blob = new Blob(['\uFEFF' + csvLines.join('\n')], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `polymee-bao-cao-${new Date().toISOString().substring(0, 10)}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
        if (typeof showToast === 'function') showToast(`Đã xuất ${rows.length} sự kiện ra file CSV.`, 'success');
    };

    window.printFilteredReport = function () {
        window.print();
    };

    document.addEventListener('DOMContentLoaded', () => {
        setTimeout(renderReportsAnalytics, 80);
    });
})();
