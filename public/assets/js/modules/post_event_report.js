/**
 * PolyMee Module: Post-Event AI Report (1-Click A4 Report, Inline Edit, Word & PDF Export)
 * Includes guarded Bootstrap modal lifecycle cleanup so repeated opens never stack listeners.
 */
(function (global) {
    'use strict';

    let activePostEventReport = null;
    let isPostEventReportEditable = false;
    let lifecycleBound = false;

    const esc = (s) => (global.PolyMeeUtils ? global.PolyMeeUtils.escapeHtml(s) : String(s ?? ''));

    function resetReportState() {
        activePostEventReport = null;
        isPostEventReportEditable = false;
        const editBtn = document.getElementById('postReportEditToggle');
        if (editBtn) {
            editBtn.classList.remove('btn-dark', 'text-white');
            editBtn.classList.add('btn-outline-secondary');
            editBtn.innerHTML = '<i class="bi bi-pencil-square"></i><span>Chỉnh sửa câu chữ</span>';
        }
    }

    function bindLifecycleOnce(modalEl) {
        if (lifecycleBound || !modalEl) return;
        modalEl.addEventListener('hidden.bs.modal', resetReportState);
        lifecycleBound = true;
    }

    global.openPostEventAiReportModal = async function (eventId) {
        const eid = Number(eventId || global.activeWorkspaceEventId || 0);
        if (!eid) {
            if (typeof global.showToast === 'function') global.showToast('Vui lòng chọn một sự kiện hợp lệ để tổng hợp báo cáo.', 'warning');
            return;
        }

        const modalEl = document.getElementById('postEventAiReportModal');
        const kpiEl = document.getElementById('postEventReportKpiStrip');
        const paperEl = document.getElementById('postEventReportPaper');
        const subEl = document.getElementById('postEventReportSubtitle');
        const recipientSel = document.getElementById('postReportRecipientSelect');
        if (!modalEl || !paperEl) return;

        bindLifecycleOnce(modalEl);
        resetReportState();

        if (kpiEl) kpiEl.innerHTML = '';
        if (subEl) subEl.textContent = 'Đang kết nối hệ thống và tổng hợp số liệu thực tế...';
        paperEl.innerHTML = '<div class="p-5 text-center text-muted" style="font-size:13px;"><i class="fa-solid fa-spinner fa-spin me-2 text-warning"></i>AI đang tổng hợp ca trực, tỷ lệ CTV tham gia, danh sách nghiệm thu &amp; chi phí thù lao...</div>';

        if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }

        const recipient = recipientSel?.value || 'both';
        try {
            const data = await global.PolyMeeUtils.apiPost('/aiAssistant/generatePostEventReport', {
                event_id: eid,
                recipient
            });
            if (!data.success || !data.report) {
                if (subEl) subEl.textContent = 'Không thể tổng hợp báo cáo';
                paperEl.innerHTML = `<div class="p-4 text-center text-danger" style="font-size:13px;">${esc(data.message || 'Lỗi khi tổng hợp báo cáo.')}</div>`;
                return;
            }

            activePostEventReport = data.report;
            if (subEl) {
                subEl.textContent = `${activePostEventReport.event.code} • ${activePostEventReport.event.title} • Tổng hợp lúc ${activePostEventReport.meta.generated_at}`;
            }
            renderPostEventReportPreview();
        } catch (e) {
            if (subEl) subEl.textContent = 'Lỗi kết nối máy chủ';
            paperEl.innerHTML = '<div class="p-4 text-center text-danger" style="font-size:13px;">Không thể kết nối tới máy chủ để tổng hợp báo cáo.</div>';
        }
    };

    global.onPostEventReportRecipientChange = function () {
        if (!activePostEventReport) return;
        const recipient = document.getElementById('postReportRecipientSelect')?.value || 'both';
        const labels = activePostEventReport.meta?.recipient_labels || {};
        activePostEventReport.meta.recipient = recipient;
        activePostEventReport.meta.recipient_label = labels[recipient] || activePostEventReport.meta.recipient_label;
        renderPostEventReportPreview();
    };

    global.togglePostEventReportEditable = function () {
        isPostEventReportEditable = !isPostEventReportEditable;
        const editBtn = document.getElementById('postReportEditToggle');
        if (editBtn) {
            editBtn.classList.toggle('btn-dark', isPostEventReportEditable);
            editBtn.classList.toggle('text-white', isPostEventReportEditable);
            editBtn.classList.toggle('btn-outline-secondary', !isPostEventReportEditable);
            editBtn.innerHTML = isPostEventReportEditable
                ? '<i class="bi bi-check2"></i><span>Xong chỉnh sửa</span>'
                : '<i class="bi bi-pencil-square"></i><span>Chỉnh sửa câu chữ</span>';
        }
        document.querySelectorAll('#postEventReportPaper .post-report-editable').forEach(el => {
            el.setAttribute('contenteditable', isPostEventReportEditable ? 'true' : 'false');
            el.style.outline = isPostEventReportEditable ? '1.5px dashed #EA580C' : 'none';
            el.style.background = isPostEventReportEditable ? '#FFFBF7' : 'transparent';
            el.style.padding = isPostEventReportEditable ? '4px 6px' : '0';
            el.style.borderRadius = isPostEventReportEditable ? '6px' : '0';
        });
        if (isPostEventReportEditable && typeof global.showToast === 'function') {
            global.showToast('Bạn có thể nhấp trực tiếp vào các đoạn văn bản trong báo cáo để chỉnh sửa trước khi xuất Word/PDF.', 'info');
        }
    };

    function renderPostEventReportPreview() {
        const report = activePostEventReport;
        const kpiEl = document.getElementById('postEventReportKpiStrip');
        const paperEl = document.getElementById('postEventReportPaper');
        if (!report || !paperEl) return;

        const m = report.metrics || {};
        if (kpiEl) {
            kpiEl.innerHTML = `
                <div class="col-6 col-md-3">
                    <div class="bg-white border rounded-3 p-2.5 h-100" style="border-color: rgba(17,17,17,0.08) !important;">
                        <div class="text-muted" style="font-size:11px;">Tổng buổi / ca trực</div>
                        <div class="fw-bold text-dark num-tabular mt-0.5" style="font-size:18px;">${m.total_sessions} buổi • ${m.total_shifts} ca</div>
                        <div class="text-muted num-tabular" style="font-size:11px;">${m.facility_shifts} Hậu cần • ${m.media_shifts} Media</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="bg-white border rounded-3 p-2.5 h-100" style="border-color: rgba(17,17,17,0.08) !important;">
                        <div class="text-muted" style="font-size:11px;">Tỷ lệ CTV tham gia</div>
                        <div class="fw-bold text-dark num-tabular mt-0.5" style="font-size:18px;">${m.participation_rate_pct}%</div>
                        <div class="text-muted num-tabular" style="font-size:11px;">${m.total_assigned}/${m.total_target_qty} vị trí (${m.unique_ctv_count} CTV)</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="bg-white border rounded-3 p-2.5 h-100" style="border-color: rgba(17,17,17,0.08) !important;">
                        <div class="text-muted" style="font-size:11px;">Nghiệm thu đạt</div>
                        <div class="fw-bold num-tabular mt-0.5" style="font-size:18px; color:#059669;">${m.lecturer_verified_count} / ${m.total_assigned}</div>
                        <div class="text-muted num-tabular" style="font-size:11px;">Đã nộp minh chứng: ${m.proof_submitted_count} (${m.verification_rate_pct}%)</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="bg-white border rounded-3 p-2.5 h-100" style="border-color: rgba(17,17,17,0.08) !important;">
                        <div class="text-muted" style="font-size:11px;">Tổng chi phí thù lao</div>
                        <div class="fw-bold num-tabular mt-0.5" style="font-size:18px; color:#EA580C;">${Number(m.total_actual_cost || 0).toLocaleString('vi-VN')} đ</div>
                        <div class="text-muted num-tabular" style="font-size:11px;">Đã chi: ${Number(m.paid_cost || 0).toLocaleString('vi-VN')} đ</div>
                    </div>
                </div>
            `;
        }

        const ev = report.event || {};
        const meta = report.meta || {};
        const sec = report.sections || {};
        const sessions = report.sessions || [];
        const acceptanceList = report.acceptance_list || [];

        const sessionRowsHtml = sessions.length > 0
            ? sessions.map((s, idx) => {
                const sDt = s.start_time ? `${s.start_time.slice(8, 10)}/${s.start_time.slice(5, 7)}/${s.start_time.slice(0, 4)} ${s.start_time.slice(11, 16)}` : '—';
                const eTm = s.end_time ? s.end_time.slice(11, 16) : '';
                return `
                    <tr>
                        <td style="text-align:center;">${idx + 1}</td>
                        <td>${esc(s.title)}</td>
                        <td>${esc(s.location_name)}</td>
                        <td style="white-space:nowrap;">${esc(sDt)}${eTm ? ' – ' + esc(eTm) : ''}</td>
                        <td style="text-align:center;">${s.shift_count}</td>
                        <td style="text-align:center;">${s.assigned_qty}/${s.target_qty}</td>
                        <td style="text-align:right;">${Number(s.cost || 0).toLocaleString('vi-VN')} đ</td>
                    </tr>
                `;
            }).join('')
            : '<tr><td colspan="7" style="text-align:center; color:#64748B;">Chưa có dữ liệu buổi hoạt động.</td></tr>';

        const acceptanceRowsHtml = acceptanceList.length > 0
            ? acceptanceList.map(row => {
                const verifyTxt = row.lecturer_verified ? 'Đã nghiệm thu' : (row.has_proof ? 'Chờ duyệt' : 'Chưa nộp MC');
                const payTxt = row.accounting_status === 'Paid' ? 'Đã chi trả' : (row.lecturer_verified ? 'Chờ chi trả' : 'Chưa quyết toán');
                return `
                    <tr>
                        <td style="text-align:center;">${row.stt}</td>
                        <td><strong>${esc(row.full_name)}</strong></td>
                        <td style="text-align:center;">${esc(row.student_code)}</td>
                        <td>${esc(row.shift_name)}</td>
                        <td style="text-align:center;">${row.shift_type === 'MEDIA' ? 'Media' : 'Hậu cần'}</td>
                        <td style="text-align:center;">${esc(row.contract_code || '—')}</td>
                        <td style="text-align:center;">${verifyTxt}</td>
                        <td style="text-align:right;">${Number(row.remuneration_amount || 0).toLocaleString('vi-VN')} đ</td>
                        <td style="text-align:center;">${payTxt}</td>
                    </tr>
                `;
            }).join('')
            : '<tr><td colspan="9" style="text-align:center; color:#64748B;">Sự kiện chưa có lượt phân công CTV nào.</td></tr>';

        const highlightsHtml = (sec.highlights || []).map(h => `<li>${esc(h)}</li>`).join('');
        const recommendationsHtml = (sec.recommendations || []).map(r => `<li>${esc(r)}</li>`).join('');

        paperEl.innerHTML = `
            <div class="post-report-a4-sheet" style="font-family: 'Times New Roman', Times, serif; color: #111827; padding: 34px 40px; font-size: 14px; line-height: 1.55;">
                <table style="width:100%; border-collapse:collapse; margin-bottom:14px;">
                    <tr>
                        <td style="width:46%; text-align:center; vertical-align:top; font-size:13px;">
                            <div style="font-weight:700; text-transform:uppercase;">TRƯỜNG CAO ĐẲNG FPT POLYTECHNIC</div>
                            <div style="font-weight:700; text-transform:uppercase;">BỘ MÔN ${esc(ev.department)}</div>
                            <div style="width:120px; height:1px; background:#111827; margin:4px auto 6px;"></div>
                            <div style="font-size:12.5px;">Số: ${esc(meta.doc_number)}</div>
                        </td>
                        <td style="width:54%; text-align:center; vertical-align:top; font-size:13px;">
                            <div style="font-weight:700; text-transform:uppercase;">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
                            <div style="font-weight:700;">Độc lập - Tự do - Hạnh phúc</div>
                            <div style="width:155px; height:1px; background:#111827; margin:4px auto 6px;"></div>
                            <div style="font-style:italic; font-size:12.5px;">${esc(meta.report_date_line)}</div>
                        </td>
                    </tr>
                </table>

                <div style="text-align:center; margin:14px 0 12px;">
                    <div style="font-weight:700; font-size:16px; text-transform:uppercase; letter-spacing:0.02em;">BÁO CÁO TỔNG KẾT SAU SỰ KIỆN</div>
                    <div style="font-weight:700; font-size:14.5px; margin-top:4px;">${esc(ev.title)}</div>
                </div>

                <div style="margin-bottom:14px;">
                    <strong>Kính gửi:</strong> ${esc(meta.recipient_label)}
                </div>

                <div style="margin-bottom:12px;">
                    <div style="font-weight:700; margin-bottom:4px;">I. THÔNG TIN CHUNG &amp; TỔNG QUAN TRIỂN KHAI</div>
                    <div class="post-report-editable" data-section-key="executive_summary" style="text-align:justify;">${esc(sec.executive_summary || '')}</div>
                    <ul style="margin:6px 0 0 18px; padding:0;">
                        <li><strong>Mã sự kiện:</strong> ${esc(ev.code)} • <strong>Thời gian:</strong> ${esc(ev.start_fmt)} – ${esc(ev.end_fmt)}</li>
                        <li><strong>Địa điểm:</strong> ${esc(ev.location_name)} • <strong>Đơn vị chủ trì:</strong> Bộ môn ${esc(ev.department)}</li>
                    </ul>
                </div>

                <div style="margin-bottom:12px;">
                    <div style="font-weight:700; margin-bottom:4px;">II. TÌNH HÌNH TỔ CHỨC CA TRỰC &amp; TỶ LỆ CTV THAM GIA</div>
                    <div class="post-report-editable" data-section-key="staffing_analysis" style="text-align:justify; margin-bottom:8px;">${esc(sec.staffing_analysis || '')}</div>
                    <table class="post-report-table" style="width:100%; border-collapse:collapse; font-size:12.5px;">
                        <thead>
                            <tr style="background:#F3F4F6;">
                                <th style="border:1px solid #9CA3AF; padding:5px 6px; text-align:center; width:36px;">STT</th>
                                <th style="border:1px solid #9CA3AF; padding:5px 6px;">Buổi hoạt động</th>
                                <th style="border:1px solid #9CA3AF; padding:5px 6px;">Địa điểm</th>
                                <th style="border:1px solid #9CA3AF; padding:5px 6px;">Thời gian</th>
                                <th style="border:1px solid #9CA3AF; padding:5px 6px; text-align:center;">Số ca</th>
                                <th style="border:1px solid #9CA3AF; padding:5px 6px; text-align:center;">CTV (Đạt/Chỉ tiêu)</th>
                                <th style="border:1px solid #9CA3AF; padding:5px 6px; text-align:right;">Chi phí dự kiến</th>
                            </tr>
                        </thead>
                        <tbody>${sessionRowsHtml}</tbody>
                    </table>
                </div>

                <div style="margin-bottom:12px;">
                    <div style="font-weight:700; margin-bottom:4px;">III. DANH SÁCH NGHIỆM THU &amp; QUYẾT TOÁN CHI PHÍ THÙ LAO</div>
                    <div class="post-report-editable" data-section-key="acceptance_and_cost_analysis" style="text-align:justify; margin-bottom:8px;">${esc(sec.acceptance_and_cost_analysis || '')}</div>
                    <table class="post-report-table" style="width:100%; border-collapse:collapse; font-size:12px;">
                        <thead>
                            <tr style="background:#F3F4F6;">
                                <th style="border:1px solid #9CA3AF; padding:5px; text-align:center; width:34px;">STT</th>
                                <th style="border:1px solid #9CA3AF; padding:5px;">Họ và tên CTV</th>
                                <th style="border:1px solid #9CA3AF; padding:5px; text-align:center;">MSSV</th>
                                <th style="border:1px solid #9CA3AF; padding:5px;">Ca trực</th>
                                <th style="border:1px solid #9CA3AF; padding:5px; text-align:center;">Mảng</th>
                                <th style="border:1px solid #9CA3AF; padding:5px; text-align:center;">Mã HĐ</th>
                                <th style="border:1px solid #9CA3AF; padding:5px; text-align:center;">Nghiệm thu</th>
                                <th style="border:1px solid #9CA3AF; padding:5px; text-align:right;">Thù lao</th>
                                <th style="border:1px solid #9CA3AF; padding:5px; text-align:center;">Thanh toán</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${acceptanceRowsHtml}
                            <tr style="font-weight:700; background:#F9FAFB;">
                                <td colspan="7" style="border:1px solid #9CA3AF; padding:5px 6px; text-align:right;">Tổng chi phí thù lao thực tế (${m.lecturer_verified_count}/${m.total_assigned} hồ sơ đã nghiệm thu):</td>
                                <td style="border:1px solid #9CA3AF; padding:5px 6px; text-align:right;">${Number(m.total_actual_cost || 0).toLocaleString('vi-VN')} đ</td>
                                <td style="border:1px solid #9CA3AF; padding:5px 6px; text-align:center;">Đã chi: ${Number(m.paid_cost || 0).toLocaleString('vi-VN')} đ</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div style="margin-bottom:16px;">
                    <div style="font-weight:700; margin-bottom:4px;">IV. ĐÁNH GIÁ KẾT QUẢ &amp; KIẾN NGHỊ ĐỀ XUẤT</div>
                    <div style="font-weight:700; font-size:13.5px; margin-top:4px;">1. Kết quả đạt được:</div>
                    <ul class="post-report-editable" data-section-key="highlights" style="margin:2px 0 6px 20px; padding:0;">${highlightsHtml}</ul>
                    <div style="font-weight:700; font-size:13.5px;">2. Kiến nghị với Bộ môn &amp; Phòng CTSV:</div>
                    <ul class="post-report-editable" data-section-key="recommendations" style="margin:2px 0 0 20px; padding:0;">${recommendationsHtml}</ul>
                </div>

                <table style="width:100%; border-collapse:collapse; margin-top:22px; font-size:13.5px;">
                    <tr>
                        <td style="width:50%; text-align:center; vertical-align:top;">
                            <div style="font-weight:700; text-transform:uppercase;">XÁC NHẬN CỦA ${meta.recipient === 'ctsv' ? 'PHÒNG CTSV' : 'CHỦ NHIỆM BỘ MÔN'}</div>
                            <div style="font-style:italic; font-size:12px;">(Ký, ghi rõ họ tên)</div>
                            <div style="height:64px;"></div>
                        </td>
                        <td style="width:50%; text-align:center; vertical-align:top;">
                            <div style="font-weight:700; text-transform:uppercase;">NGƯỜI LẬP BÁO CÁO</div>
                            <div style="font-style:italic; font-size:12px;">(Ký, ghi rõ họ tên)</div>
                            <div style="height:64px;"></div>
                            <div style="font-weight:700;">${esc(meta.reporter_name)}</div>
                        </td>
                    </tr>
                </table>
            </div>
        `;

        paperEl.querySelectorAll('.post-report-table td, .post-report-table th').forEach(cell => {
            if (!cell.style.border) cell.style.border = '1px solid #9CA3AF';
            if (!cell.style.padding) cell.style.padding = '5px 6px';
        });
    }

    function buildPostEventReportDocumentHtml(report, forWord = false) {
        const paperEl = document.getElementById('postEventReportPaper');
        const sheetEl = paperEl?.querySelector('.post-report-a4-sheet');
        if (!sheetEl) return '';

        const clone = sheetEl.cloneNode(true);
        clone.querySelectorAll('.post-report-editable').forEach(el => {
            el.removeAttribute('contenteditable');
            el.style.outline = 'none';
            el.style.background = 'transparent';
            el.style.padding = '0';
        });
        const title = esc(report?.event?.title || 'Báo cáo tổng kết sau sự kiện');
        const wordAttrs = forWord
            ? ' xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40"'
            : '';
        return `<!DOCTYPE html><html lang="vi"${wordAttrs}><head><meta charset="utf-8"><title>Báo cáo tổng kết - ${title}</title>
            <style>
                @page { size: A4; margin: 18mm 20mm; }
                body { font-family: "Times New Roman", Times, serif; color: #111827; margin: 0; padding: 0; font-size: 13.5pt; line-height: 1.5; }
                .post-report-a4-sheet { padding: 0 !important; max-width: none !important; }
                table { border-collapse: collapse; }
                .post-report-table th, .post-report-table td { border: 1px solid #4B5563 !important; padding: 5px 6px !important; }
            </style>
        </head><body>${clone.outerHTML}</body></html>`;
    }

    global.exportPostEventReportWord = function () {
        if (!activePostEventReport) {
            if (typeof global.showToast === 'function') global.showToast('Chưa có dữ liệu báo cáo để xuất Word.', 'warning');
            return;
        }
        const htmlDoc = buildPostEventReportDocumentHtml(activePostEventReport, true);
        if (!htmlDoc) return;
        const blob = new Blob(['\ufeff', htmlDoc], { type: 'application/msword;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        const evCode = (activePostEventReport.event?.code || 'EV').replace('#', '');
        link.href = url;
        link.download = `Bao_cao_tong_ket_${evCode}.doc`;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
        if (typeof global.showToast === 'function') global.showToast(`Đã xuất file Word (${link.download}).`, 'success');
    };

    global.exportPostEventReportPdf = function () {
        if (!activePostEventReport) {
            if (typeof global.showToast === 'function') global.showToast('Chưa có dữ liệu báo cáo để xuất PDF.', 'warning');
            return;
        }
        const htmlDoc = buildPostEventReportDocumentHtml(activePostEventReport, false);
        if (!htmlDoc) return;
        const printWin = global.open('', '_blank', 'width=960,height=780');
        if (!printWin) {
            if (typeof global.showToast === 'function') global.showToast('Trình duyệt đang chặn cửa sổ popup in PDF. Vui lòng cho phép popup để xuất PDF.', 'warning');
            return;
        }
        printWin.document.open();
        printWin.document.write(htmlDoc + '<script>window.addEventListener("load", function(){ setTimeout(function(){ window.focus(); window.print(); }, 250); });<\/script>');
        printWin.document.close();
    };
})(window);
