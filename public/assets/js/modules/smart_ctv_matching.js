/**
 * PolyMee Module: Smart CTV Matching & Bulk Assignment / Email Invite
 */
(function (global) {
    'use strict';

    const esc = (s) => (global.PolyMeeUtils ? global.PolyMeeUtils.escapeHtml(s) : String(s ?? ''));

    function getSelectedSmartMatchUserIds(shiftId) {
        return Array.from(document.querySelectorAll(`.ws-smart-ctv-chk[data-shift-id="${shiftId}"]:checked`))
            .map(el => Number(el.value))
            .filter(id => id > 0);
    }

    global.updateSmartMatchSelectionCount = function (shiftId) {
        const cnt = getSelectedSmartMatchUserIds(shiftId).length;
        const assignCntEl = document.getElementById(`wsSmartAssignCnt_${shiftId}`);
        const inviteCntEl = document.getElementById(`wsSmartInviteCnt_${shiftId}`);
        if (assignCntEl) assignCntEl.textContent = cnt;
        if (inviteCntEl) inviteCntEl.textContent = cnt;
    };

    global.suggestCtvWithAiForShift = async function (shiftId) {
        const box = document.getElementById('wsAiSuggestBox_' + shiftId);
        if (!box) return;
        box.classList.remove('d-none');
        box.innerHTML = '<div class="py-1 text-muted"><i class="fa-solid fa-spinner fa-spin me-1.5 text-warning"></i>AI đang quét DB: lọc trùng lịch, kiểm tra CCCD/STK, khớp kỹ năng &amp; lịch sử hoàn thành...</div>';

        try {
            const data = await global.PolyMeeUtils.apiPost('/aiAssistant/smartMatchCtvsForShift', { shift_id: shiftId });
            if (!data.success) {
                box.innerHTML = `<span class="text-danger">${esc(data.message || 'Không thể gợi ý CTV.')}</span>`;
                return;
            }
            const cands = data.candidates || [];
            const sum = data.summary || {};
            const filterStats = `Đã loại: ${Number(sum.conflict_count || 0)} trùng lịch • ${Number(sum.incomplete_profile_count || 0)} thiếu CCCD/STK`;

            if (cands.length === 0) {
                box.innerHTML = `
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <span class="text-muted">Không có CTV nào đáp ứng đủ điều kiện cho ca này (${esc(filterStats)}).</span>
                        <button type="button" class="btn btn-light border ws-btn-sm" onclick="document.getElementById('wsAiSuggestBox_${shiftId}')?.classList.add('d-none')">Đóng</button>
                    </div>`;
                return;
            }

            const initialCheckedCount = cands.filter(c => c.recommended_pick).length || Math.min(cands.length, Math.max(1, Number(sum.remaining_slots || 1)));
            const rowsHtml = cands.map((c, idx) => {
                const isChecked = c.recommended_pick || (idx === 0 && initialCheckedCount === 0);
                const scoreBg = c.match_score >= 80 ? '#ECFDF5' : '#FFF7ED';
                const scoreFg = c.match_score >= 80 ? '#059669' : '#C2410C';
                const reasonBadges = (c.reasons || []).map(r => `<span class="badge rounded-pill bg-white border text-muted fw-normal" style="font-size:10.5px;">${esc(r)}</span>`).join('');
                return `
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 border-top" style="border-color: rgba(17,17,17,0.06) !important;">
                        <label class="d-flex align-items-start gap-2 mb-0 flex-1 min-w-0" style="cursor:pointer;">
                            <input type="checkbox" class="form-check-input mt-1 flex-shrink-0 ws-smart-ctv-chk" data-shift-id="${shiftId}" value="${c.id}" ${isChecked ? 'checked' : ''} onchange="updateSmartMatchSelectionCount(${shiftId})">
                            <div class="min-w-0 flex-1">
                                <div class="d-flex flex-wrap align-items-center gap-1.5">
                                    <strong class="text-dark">${esc(c.full_name)}</strong>
                                    <span class="text-muted font-monospace" style="font-size:11px;">(${esc(c.student_code)})</span>
                                    <span class="badge rounded-pill num-tabular" style="background:${scoreBg}; color:${scoreFg}; font-size:10.5px; font-weight:600;">${c.match_score}% phù hợp</span>
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-1 mt-1">${reasonBadges}</div>
                            </div>
                        </label>
                        <button type="button" class="btn btn-dark ws-btn-sm flex-shrink-0" onclick="assignCtvFromWorkspace(${shiftId}, ${c.id})">Gán</button>
                    </div>
                `;
            }).join('');

            box.innerHTML = `
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1.5">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="fw-semibold text-dark"><i class="bi bi-stars me-1" style="color:#EA580C;"></i>Smart CTV Matching (${cands.length} ứng viên đạt chuẩn)</span>
                        <span class="text-muted" style="font-size:11px;">Còn thiếu ${Number(sum.remaining_slots || 0)} vị trí • ${esc(filterStats)}</span>
                    </div>
                    <button type="button" class="btn btn-light border ws-btn-sm" onclick="document.getElementById('wsAiSuggestBox_${shiftId}')?.classList.add('d-none')">Đóng</button>
                </div>
                <div>${rowsHtml}</div>
                <div class="d-flex flex-wrap align-items-center justify-content-end gap-2 mt-2 pt-2 border-top" style="border-color: rgba(17,17,17,0.08) !important;">
                    <button type="button" class="btn btn-outline-secondary ws-btn-sm" id="wsSmartInviteBtn_${shiftId}" onclick="bulkInviteSmartMatchedCtvs(${shiftId}, this)">
                        <i class="bi bi-envelope"></i><span>Gửi email mời hàng loạt (<span id="wsSmartInviteCnt_${shiftId}">${initialCheckedCount}</span>)</span>
                    </button>
                    <button type="button" class="btn text-white fw-medium ws-btn-sm" id="wsSmartAssignBtn_${shiftId}" onclick="bulkAssignSmartMatchedCtvs(${shiftId})" style="background:#EA580C; border-color:#EA580C;">
                        <i class="bi bi-check2-all"></i><span>Gán nhanh (<span id="wsSmartAssignCnt_${shiftId}">${initialCheckedCount}</span> CTV)</span>
                    </button>
                </div>
            `;
            global.updateSmartMatchSelectionCount(shiftId);
        } catch (e) {
            box.innerHTML = '<span class="text-danger">Không thể kết nối Trợ lý AI.</span>';
        }
    };

    global.bulkAssignSmartMatchedCtvs = async function (shiftId) {
        const userIds = getSelectedSmartMatchUserIds(shiftId);
        if (userIds.length === 0) {
            if (typeof global.showToast === 'function') global.showToast('Vui lòng tick chọn ít nhất 1 CTV để gán nhanh.', 'warning');
            return;
        }
        try {
            const data = await global.PolyMeeUtils.apiPost('/dashboard/bulkAssignCtvsToShift', {
                shift_id: shiftId,
                user_ids: userIds
            });
            if (typeof global.showToast === 'function') global.showToast(data.message || 'Đã xử lý gán nhanh CTV.', data.success ? 'success' : 'danger');
            if (data.success && typeof global.syncCalendarRealtime === 'function') {
                await global.syncCalendarRealtime(true);
            }
        } catch (e) {
            if (typeof global.showToast === 'function') global.showToast('Lỗi kết nối khi gán nhanh hàng loạt.', 'danger');
        }
    };

    global.bulkInviteSmartMatchedCtvs = async function (shiftId, btnEl) {
        const userIds = getSelectedSmartMatchUserIds(shiftId);
        if (userIds.length === 0) {
            if (typeof global.showToast === 'function') global.showToast('Vui lòng tick chọn ít nhất 1 CTV để gửi email mời.', 'warning');
            return;
        }
        const origHtml = btnEl ? btnEl.innerHTML : '';
        if (btnEl) {
            btnEl.disabled = true;
            btnEl.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Đang gửi email...</span>';
        }
        try {
            const data = await global.PolyMeeUtils.apiPost('/dashboard/bulkInviteCtvsToShift', {
                shift_id: shiftId,
                user_ids: userIds
            });
            if (typeof global.showToast === 'function') global.showToast(data.message || 'Đã gửi email mời nhận ca.', data.success ? 'success' : 'danger');
            if (data.success && btnEl) {
                btnEl.classList.remove('btn-outline-secondary');
                btnEl.classList.add('btn-outline-success');
                btnEl.innerHTML = `<i class="bi bi-check2-all"></i><span>Đã gửi ${Number(data.invited_count || userIds.length)} email</span>`;
            } else if (btnEl) {
                btnEl.disabled = false;
                btnEl.innerHTML = origHtml;
            }
        } catch (e) {
            if (typeof global.showToast === 'function') global.showToast('Lỗi kết nối khi gửi email mời hàng loạt.', 'danger');
            if (btnEl) {
                btnEl.disabled = false;
                btnEl.innerHTML = origHtml;
            }
        }
    };

    global.openSmartCtvMatchFromTab1 = function () {
        const ws = global.POLYMEE_WORKSPACE_DATA;
        if (typeof global.switchWorkspaceTab === 'function') global.switchWorkspaceTab(2);
        if (!ws || !global.activeWorkspaceEventId || !ws.canManageCtvProfiles) return;
        const evShifts = (ws.shifts || []).filter(s => Number(s.event_id) === Number(global.activeWorkspaceEventId));
        if (evShifts.length === 0) return;
        const allAssigns = (ws.assignments || []).filter(a => Number(a.event_id) === Number(global.activeWorkspaceEventId));
        const targetShift = evShifts.find(sh => {
            const filled = Math.max(allAssigns.filter(a => Number(a.shift_id) === Number(sh.id)).length, Number(sh.approved_qty || 0));
            return filled < Number(sh.target_qty || 1);
        }) || evShifts[0];
        if (targetShift) {
            const box = document.getElementById('wsAiSuggestBox_' + targetShift.id);
            const parentDetails = box?.closest('details');
            if (parentDetails) parentDetails.open = true;
            setTimeout(() => {
                global.suggestCtvWithAiForShift(targetShift.id);
                box?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }, 60);
        }
    };
})(window);
