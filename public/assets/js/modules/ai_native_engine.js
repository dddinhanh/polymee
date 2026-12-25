/**
 * PolyMee AI-Native Frontend Engine
 * - Page Context Collector (Every Page is a Context)
 * - Schema-driven Generative UI Renderer (zero eval, strict escapeHtml)
 * - Contextual AI Copilot Drawer (expandable, sessionStorage, Web Speech API vi-VN)
 * - Global ⌘K Command Bar
 * - AI Command Center & Governance Controller (Policy, Kill Switch, Approvals, Text-to-SQL, Proactive Alerts, Audit Rollback)
 */
(function (global) {
    'use strict';

    const CHAT_STORAGE_PREFIX = 'polymee_ai_copilot_history_v5';
    const TURNS_STORAGE_PREFIX = 'polymee_ai_copilot_turns_v4';

    function getStorageScope() {
        const uid = (global.currentUser && global.currentUser.id) ? String(global.currentUser.id) : 'guest';
        const role = (global.userPermissions && global.userPermissions.role)
            ? String(global.userPermissions.role).toUpperCase()
            : ((global.currentUser && global.currentUser.role_id) ? 'R' + String(global.currentUser.role_id) : 'UNKNOWN');
        return `${uid}_${role}`;
    }

    function getChatStorageKey() {
        return `${CHAT_STORAGE_PREFIX}:${getStorageScope()}`;
    }

    function getTurnsStorageKey() {
        return `${TURNS_STORAGE_PREFIX}:${getStorageScope()}`;
    }

    function esc(str) {
        if (global.PolyMeeUtils && typeof global.PolyMeeUtils.escapeHtml === 'function') {
            return global.PolyMeeUtils.escapeHtml(str);
        }
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    async function apiGet(url) {
        const res = await fetch(url, { headers: { Accept: 'application/json' } });
        const rawText = await res.text();
        let json;
        try {
            json = JSON.parse(rawText);
        } catch (e) {
            throw new Error('Máy chủ trả về dữ liệu không hợp lệ (HTTP ' + res.status + ').');
        }
        if (!res.ok && json && json.message) {
            throw new Error(json.message);
        }
        return json;
    }

    async function apiPost(url, payload) {
        if (global.PolyMeeUtils && typeof global.PolyMeeUtils.apiPost === 'function') {
            return global.PolyMeeUtils.apiPost(url, payload);
        }
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': global.POLYMEE_CSRF_TOKEN || ''
            },
            body: JSON.stringify(payload || {})
        });
        const raw = await res.text();
        try {
            return JSON.parse(raw);
        } catch (e) {
            return { success: false, message: 'Phản hồi máy chủ không phải JSON hợp lệ (HTTP ' + res.status + ').' };
        }
    }

    const PAGE_LABELS = {
        'overview-report': 'Tổng Quan',
        'calendar': 'Lịch Hoạt Động',
        'event-workspace': 'Chi Tiết Sự Kiện',
        'events': 'Quản Lý Sự Kiện',
        'ai-planner': 'Lập Kế Hoạch AI',
        'rooms-booking': 'Phòng & Cơ Sở',
        'submissions': 'Nghiệm Thu Minh Chứng',
        'accounting': 'Hợp Đồng & Quyết Toán',
        'my-shifts': 'Việc Của Tôi',
        'explore-jobs': 'Sự Kiện & Việc Mới',
        'student-payroll-profile': 'Nhân Sự & CTV',
        'audit-trail': 'Nhật Ký Hệ Thống',
        'user-roles': 'Phân Quyền'
    };

    const PolyMeeAiNative = {
        state: null,
        copilotDrawer: null,
        cmdModal: null,
        expanded: false,
        conversationHistory: [],
        _shortcutsBound: false,
        _copilotBusy: false,
        _commandBarBusy: false,
        _isComposing: false,
        _lastSentGoal: '',
        _lastSentAt: 0,

        init() {
            this.state = global.POLYMEE_AI_NATIVE_STATE || {
                settings: { policy_mode: 'balanced', kill_switch: false, offline_mode: false },
                tools: [],
                alerts: [],
                approvals: [],
                workflows: []
            };

            const drawerEl = document.getElementById('aiCopilotDrawer');
            if (drawerEl && global.bootstrap) {
                this.copilotDrawer = new global.bootstrap.Offcanvas(drawerEl);
            }
            const cmdEl = document.getElementById('aiCommandBarModal');
            if (cmdEl && global.bootstrap) {
                this.cmdModal = new global.bootstrap.Modal(cmdEl);
            }

            this.restoreCopilotHistory();
            this.onPageChange(typeof global.activePage === 'string' ? global.activePage : 'calendar');
            this.bindKeyboardShortcuts();
        },

        bindKeyboardShortcuts() {
            if (this._shortcutsBound) return;
            this._shortcutsBound = true;

            document.addEventListener('keydown', (e) => {
                if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                    e.preventDefault();
                    this.openCommandBar();
                }
            });

            const bindEnterSubmit = (el, onSubmit) => {
                if (!el) return;
                el.addEventListener('compositionstart', () => {
                    this._isComposing = true;
                });
                el.addEventListener('compositionend', () => {
                    this._isComposing = false;
                });
                el.addEventListener('keydown', (e) => {
                    if (e.key !== 'Enter' || e.shiftKey) return;
                    if (e.isComposing || e.keyCode === 229 || this._isComposing || e.repeat) {
                        return;
                    }
                    e.preventDefault();
                    e.stopPropagation();
                    onSubmit();
                });
            };

            bindEnterSubmit(document.getElementById('aiCopilotInput'), () => this.submitCopilot());
            bindEnterSubmit(document.getElementById('aiCommandBarInput'), () => this.submitCommandBar());
        },

        collectContext() {
            const page = typeof global.activePage === 'string' ? global.activePage : 'calendar';
            const eventId = typeof global.activeInspectorEventId === 'number' ? global.activeInspectorEventId : 0;
            const selectedDate = typeof global.selectedDateStr === 'string' ? global.selectedDateStr : '';
            const role = (global.userPermissions && global.userPermissions.role) ? global.userPermissions.role : 'CTV';
            const selectedRecords = Array.from(document.querySelectorAll('input[type="checkbox"][data-ai-entity]:checked, #spaBodyContent table tbody input[type="checkbox"]:checked'))
                .slice(0, 20)
                .map((el) => ({
                    entity: el.getAttribute('data-ai-entity') || page,
                    id: el.value || el.getAttribute('data-id') || ''
                }))
                .filter((r) => r.id !== '');

            const selBadge = document.getElementById('aiCopilotSelectionBadge');
            if (selBadge) {
                if (selectedRecords.length > 0) {
                    selBadge.textContent = `Đã chọn: ${selectedRecords.length} bản ghi`;
                    selBadge.classList.remove('d-none');
                } else {
                    selBadge.classList.add('d-none');
                }
            }

            return {
                current_page: page,
                page_label: PAGE_LABELS[page] || page,
                event_id: eventId,
                selected_date: selectedDate,
                selected_records: selectedRecords,
                role: role
            };
        },

        onPageChange(pageName) {
            const badge = document.getElementById('aiCopilotContextBadge');
            if (badge) {
                badge.textContent = PAGE_LABELS[pageName] || pageName;
            }
            this.renderQuickPrompts(pageName);
        },

        getContextPrompts(pageName) {
            const role = (global.userPermissions && global.userPermissions.role) ? global.userPermissions.role : 'CTV';
            if (role === 'CTV' || role === 'MEDIA') {
                return [
                    'Tôi có ca trực nào sắp tới?',
                    'Điểm tích cực của tôi là bao nhiêu?',
                    'https://drive.google.com/drive/folders/1BxiMVs0XRA5nFMdKvBdBZjgmUUqptlbs'
                ];
            }
            const byPage = {
                'calendar': [
                    'Phòng nào đang trống?',
                    'Thống kê các ca trực đang thiếu CTV',
                    'Đặt lịch sự kiện Workshop AI ngày 25/12'
                ],
                'event-workspace': [
                    'Gợi ý CTV phù hợp cho ca trực',
                    'Pre-audit minh chứng của sự kiện này',
                    'Tổng hợp báo cáo sau sự kiện'
                ],
                'submissions': [
                    'Pre-audit minh chứng sự kiện gần nhất',
                    'Thống kê tình hình nghiệm thu và thù lao theo từng sự kiện'
                ],
                'accounting': [
                    'Tổng hợp tình hình nghiệm thu và thù lao theo từng sự kiện',
                    'Thống kê hoạt động và điểm tích cực của sinh viên CTV'
                ]
            };
            return byPage[pageName] || [
                'Thống kê tổng quan sự kiện và tiến độ CTV',
                'Phòng nào đang trống?',
                'CTV nào đang rảnh?'
            ];
        },

        renderQuickPrompts(pageName) {
            const prompts = this.getContextPrompts(pageName);
            const container = document.getElementById('aiCopilotQuickPrompts');
            if (container) {
                container.innerHTML = prompts.map((p) => {
                    const label = p.length > 44 ? p.slice(0, 42) + '…' : p;
                    return `<button type="button" class="btn btn-light btn-sm border rounded-pill px-2.5 py-1" style="font-size: 11px;" data-ai-prompt="${esc(p)}" onclick="PolyMeeAiNative.askCopilot(this.getAttribute('data-ai-prompt'))">${esc(label)}</button>`;
                }).join('');
            }
            const cmdPresets = document.getElementById('aiCommandBarPresets');
            if (cmdPresets) {
                cmdPresets.innerHTML = prompts.map((p) =>
                    `<button type="button" class="btn btn-white btn-sm border rounded-pill px-2.5 py-1 bg-white" style="font-size: 11.5px;" data-ai-prompt="${esc(p)}" onclick="PolyMeeAiNative.runCommandPreset(this.getAttribute('data-ai-prompt'))">${esc(p)}</button>`
                ).join('');
            }
        },

        openCopilot() {
            this.onPageChange(typeof global.activePage === 'string' ? global.activePage : 'calendar');
            if (this.copilotDrawer) {
                this.copilotDrawer.show();
                setTimeout(() => document.getElementById('aiCopilotInput')?.focus(), 220);
            } else if (global.aiModalInstance) {
                global.aiModalInstance.show();
            }
        },

        openCommandBar() {
            this.renderQuickPrompts(typeof global.activePage === 'string' ? global.activePage : 'calendar');
            if (this.cmdModal) {
                this.cmdModal.show();
                setTimeout(() => document.getElementById('aiCommandBarInput')?.focus(), 220);
            } else {
                this.openCopilot();
            }
        },

        toggleCopilotWidth() {
            const drawerEl = document.getElementById('aiCopilotDrawer');
            const btn = document.getElementById('aiCopilotExpandBtn');
            if (!drawerEl) return;
            this.expanded = !this.expanded;
            drawerEl.classList.toggle('is-expanded', this.expanded);
            if (btn) {
                btn.textContent = this.expanded ? '⤡ Thu gọn' : '⤢ Mở rộng';
            }
        },

        autoResizeInput(el) {
            if (!el) return;
            el.style.height = 'auto';
            el.style.height = Math.min(el.scrollHeight, 120) + 'px';
        },

        copyCodeBlock(btn) {
            const pre = btn?.closest('.pm-ai-code-block')?.querySelector('pre code');
            if (!pre || !navigator.clipboard) return;
            navigator.clipboard.writeText(pre.textContent || '').then(() => {
                const orig = btn.textContent;
                btn.textContent = 'Đã chép';
                setTimeout(() => { btn.textContent = orig; }, 1400);
            }).catch(() => {});
        },

        copyReplyText(btn) {
            const card = btn?.closest('.pm-ai-card');
            const md = card?.querySelector('.pm-ai-md');
            const text = (md ? md.innerText : card?.innerText) || '';
            if (!text || !navigator.clipboard) return;
            navigator.clipboard.writeText(text.trim()).then(() => {
                btn.innerHTML = '<i class="bi bi-check2 text-success"></i>';
                setTimeout(() => { btn.innerHTML = '<i class="bi bi-clipboard"></i>'; }, 1400);
            }).catch(() => {});
        },

        restoreCopilotHistory() {
            const box = document.getElementById('aiCopilotMessages');
            if (!box) return;
            this.conversationHistory = [];
            try {
                // Dọn các key cũ không tách theo tài khoản/vai trò để tránh lộ lịch sử chéo
                sessionStorage.removeItem('polymee_ai_copilot_history_v1');
                sessionStorage.removeItem('polymee_ai_copilot_history_v2');
                sessionStorage.removeItem('polymee_ai_copilot_history_v3');
                sessionStorage.removeItem('polymee_ai_copilot_history_v4');
                sessionStorage.removeItem('polymee_ai_copilot_turns_v3');
                const savedTurns = sessionStorage.getItem(getTurnsStorageKey());
                if (savedTurns) {
                    const parsed = JSON.parse(savedTurns);
                    if (Array.isArray(parsed)) this.conversationHistory = parsed.slice(-6);
                }
                const saved = sessionStorage.getItem(getChatStorageKey());
                if (saved) {
                    box.innerHTML = saved;
                    box.scrollTop = box.scrollHeight;
                    return;
                }
            } catch (_) { /* ignore storage restrictions */ }

            this.renderCopilotWelcome(box);
        },

        renderCopilotWelcome(box) {
            const userName = (global.currentUser && global.currentUser.full_name) ? global.currentUser.full_name : 'Bạn';
            const roleName = (global.userPermissions && global.userPermissions.roleNameDisplay) ? global.userPermissions.roleNameDisplay : 'Thành viên';
            box.innerHTML = `
                <div class="bg-white rounded-3 p-3 border shadow-2xs" style="font-size: 12.5px;">
                    <div class="d-flex align-items-center justify-content-between mb-1.5">
                        <strong class="text-dark">Xin chào ${esc(userName)}</strong>
                        <span class="badge rounded-pill bg-light text-dark border" style="font-size: 10px;">${esc(roleName)}</span>
                    </div>
                    <p class="text-muted mb-1.5" style="font-size: 12px;">Tôi là <strong>AI-Native Copilot</strong>, tự động nhận biết trang bạn đang mở và thực thi nghiệp vụ qua <strong>Tool Gateway</strong> có kiểm soát RBAC.</p>
                    <div class="text-muted" style="font-size: 11px;">Nhấn <kbd>⌘K</kbd> bất cứ lúc nào để ra lệnh nhanh.</div>
                </div>
            `;
        },

        clearCopilotHistory() {
            const box = document.getElementById('aiCopilotMessages');
            if (!box) return;
            this.conversationHistory = [];
            try {
                sessionStorage.removeItem(getChatStorageKey());
                sessionStorage.removeItem(getTurnsStorageKey());
            } catch (_) {}
            this.renderCopilotWelcome(box);
        },

        saveCopilotHistory() {
            const box = document.getElementById('aiCopilotMessages');
            if (!box) return;
            try {
                sessionStorage.setItem(getChatStorageKey(), box.innerHTML);
                sessionStorage.setItem(getTurnsStorageKey(), JSON.stringify(this.conversationHistory.slice(-6)));
            } catch (_) {}
        },

        submitCopilot() {
            if (this._copilotBusy) return;
            const input = document.getElementById('aiCopilotInput');
            if (!input) return;
            const goal = input.value.trim();
            if (!goal) return;
            if (goal === this._lastSentGoal && (Date.now() - this._lastSentAt) < 800) {
                return;
            }
            input.value = '';
            this.autoResizeInput(input);
            this.askCopilot(goal);
        },

        async askCopilot(goal) {
            const box = document.getElementById('aiCopilotMessages');
            if (!box || !goal || this._copilotBusy) return;

            this._copilotBusy = true;
            this._lastSentGoal = goal;
            this._lastSentAt = Date.now();
            const sendBtn = document.getElementById('aiCopilotSendBtn');
            if (sendBtn) sendBtn.disabled = true;

            const userBubble = document.createElement('div');
            userBubble.className = 'd-flex justify-content-end';
            userBubble.innerHTML = `<div class="pm-ai-user-bubble">${esc(goal)}</div>`;
            box.appendChild(userBubble);

            const loadingBubble = document.createElement('div');
            loadingBubble.className = 'pm-ai-card text-muted';
            loadingBubble.style.fontSize = '12px';
            loadingBubble.innerHTML = '<div class="d-flex align-items-center gap-2"><span class="pm-ai-typing-dots"><span></span><span></span><span></span></span><span>AI Orchestrator đang phân tích &amp; tra cứu dữ liệu...</span></div>';
            box.appendChild(loadingBubble);
            box.scrollTop = box.scrollHeight;

            try {
                const ctx = this.collectContext();
                const res = await apiPost('/aiAssistant/task', {
                    goal: goal,
                    message: goal,
                    context: ctx,
                    history: this.conversationHistory.slice(-6),
                    source: 'copilot_drawer'
                });
                loadingBubble.remove();

                this.conversationHistory.push({ role: 'user', content: goal });
                this.conversationHistory.push({ role: 'assistant', content: String(res.reply || res.message || '') });
                if (this.conversationHistory.length > 6) {
                    this.conversationHistory = this.conversationHistory.slice(-6);
                }

                const replyEl = document.createElement('div');
                replyEl.className = 'pm-ai-card';
                replyEl.innerHTML = this.renderTaskEnvelope(res);
                box.appendChild(replyEl);
                box.scrollTop = box.scrollHeight;
                this.saveCopilotHistory();

                if (res.policy_settings) {
                    this.syncSettingsBadges(res.policy_settings);
                }
            } catch (err) {
                loadingBubble.remove();
                const errEl = document.createElement('div');
                errEl.className = 'alert alert-danger py-2 px-3 mb-0';
                errEl.style.fontSize = '12px';
                errEl.textContent = err.message || 'Lỗi kết nối AI Orchestrator.';
                box.appendChild(errEl);
            } finally {
                this._copilotBusy = false;
                if (sendBtn) sendBtn.disabled = false;
            }
        },

        runCommandPreset(prompt) {
            const input = document.getElementById('aiCommandBarInput');
            if (input) {
                input.value = prompt;
            }
            this.submitCommandBar();
        },

        async submitCommandBar() {
            if (this._commandBarBusy) return;
            const input = document.getElementById('aiCommandBarInput');
            const outBox = document.getElementById('aiCommandBarResult');
            if (!input || !outBox) return;
            const goal = input.value.trim();
            if (!goal) return;

            this._commandBarBusy = true;
            outBox.innerHTML = '<div class="pm-ai-card p-3 text-muted d-flex align-items-center gap-2" style="font-size: 12.5px;"><div class="pm-ai-typing-dots"><span></span><span></span><span></span></div><span>Đang thực thi qua Tool Gateway...</span></div>';
            try {
                const res = await apiPost('/aiAssistant/task', {
                    goal: goal,
                    message: goal,
                    context: this.collectContext(),
                    source: 'command_bar_k'
                });
                outBox.innerHTML = `<div class="pm-ai-card p-3 d-flex flex-column gap-2">${this.renderTaskEnvelope(res)}</div>`;
                if (res.policy_settings) {
                    this.syncSettingsBadges(res.policy_settings);
                }
            } catch (err) {
                outBox.innerHTML = `<div class="alert alert-danger py-2 px-3 mb-0" style="font-size: 12.5px;">${esc(err.message || 'Lỗi thực thi lệnh')}</div>`;
            } finally {
                this._commandBarBusy = false;
            }
        },

        /**
         * Schema-driven Generative UI Renderer (zero eval)
         */
        renderTaskEnvelope(res) {
            const state = String(res.state || 'COMPLETED');
            const badgeClass = state === 'COMPLETED' ? 'bg-success-subtle text-success'
                : (state === 'AWAITING_APPROVAL' ? 'bg-warning-subtle text-dark' : 'bg-danger-subtle text-danger');

            const headerHtml = `
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 pb-1.5 border-bottom" style="font-size: 11px;">
                    <div class="d-flex align-items-center gap-1.5">
                        <span class="badge rounded-pill ${badgeClass}">${esc(state)}</span>
                        ${res.tool_used ? `<span class="font-monospace text-muted">${esc(res.tool_used)}</span>` : ''}
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted font-monospace">${esc(res.task_id || '')}${res.duration_ms ? ` · ${Number(res.duration_ms)}ms` : ''}</span>
                        <button type="button" class="btn btn-link btn-sm p-0 text-muted" style="font-size: 12px;" onclick="PolyMeeAiNative.copyReplyText(this)" title="Sao chép nội dung"><i class="bi bi-clipboard"></i></button>
                    </div>
                </div>
            `;

            const outputs = Array.isArray(res.outputs) && res.outputs.length > 0
                ? res.outputs
                : (state === 'FAILED' || res.success === false
                    ? [{ type: 'alert', severity: 'critical', title: 'Không thể xử lý yêu cầu', message: res.message || res.reply || 'Yêu cầu thất bại.' }]
                    : [{ type: 'text', content: res.reply || res.message || 'Hoàn tất xử lý.' }]);

            const bodyHtml = outputs.map((block) => this.renderOutputBlock(block)).join('');
            const trace = res.xray_trace || (res.data && res.data.xray_trace) || null;
            const traceId = 'xray_' + String(res.task_id || Math.random()).replace(/[^a-zA-Z0-9_]/g, '');
            const traceHtml = trace ? `
                <div class="mt-1 pt-1.5 border-top">
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-muted" style="font-size: 11px;" onclick="document.getElementById('${esc(traceId)}')?.classList.toggle('d-none')">
                        <i class="bi bi-bug me-1"></i>Xem X-Ray Trace (${esc(trace.llm_mode || 'local')} · ${esc(trace.llm_model || '')})
                    </button>
                    <pre id="${esc(traceId)}" class="d-none bg-light border rounded-2 p-2 mt-1 mb-0" style="font-size: 10.5px; max-height: 180px; overflow: auto;">${esc(JSON.stringify(trace, null, 2))}</pre>
                </div>
            ` : '';
            return headerHtml + bodyHtml + traceHtml;
        },

        formatInlineMd(text) {
            const safe = esc(text);
            return safe
                .replace(/`([^`]+)`/g, '<code>$1</code>')
                .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
                .replace(/~~([^~]+)~~/g, '<del>$1</del>')
                .replace(/(^|[^*])\*([^*]+)\*(?!\*)/g, '$1<em>$2</em>')
                .replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
        },

        renderMarkdown(raw) {
            if (!raw) return '';
            const codeBlocks = [];
            const normalized = String(raw).replace(/\r\n/g, '\n');
            const withPlaceholders = normalized.replace(/```([a-zA-Z0-9_-]*)\n([\s\S]*?)```/g, (_, lang, code) => {
                const idx = codeBlocks.length;
                const safeLang = esc(lang || 'text');
                const safeCode = esc(String(code || '').replace(/\n$/, ''));
                codeBlocks.push(
                    `<div class="pm-ai-code-block">` +
                    `<div class="pm-ai-code-head"><span>${safeLang}</span><button type="button" class="btn btn-link btn-sm p-0 text-decoration-none text-white-50" style="font-size:10.5px;" onclick="PolyMeeAiNative.copyCodeBlock(this)">Sao chép</button></div>` +
                    `<pre><code>${safeCode}</code></pre></div>`
                );
                return `\n@@PM_CODE_${idx}@@\n`;
            });

            const lines = withPlaceholders.split('\n');
            const out = [];
            let i = 0;

            const isTableRow = (ln) => /^\s*\|.+\|\s*$/.test(ln);
            const isTableSep = (ln) => /^\s*\|(?:\s*:?-{2,}:?\s*\|)+\s*$/.test(ln);
            const splitCells = (ln) => ln.trim().replace(/^\|/, '').replace(/\|$/, '').split('|').map((c) => c.trim());

            while (i < lines.length) {
                const line = lines[i];
                const trimmed = line.trim();

                if (trimmed === '') {
                    i++;
                    continue;
                }

                const codeMatch = /^@@PM_CODE_(\d+)@@$/.exec(trimmed);
                if (codeMatch) {
                    out.push(codeBlocks[Number(codeMatch[1])] || '');
                    i++;
                    continue;
                }

                // GFM Table
                if (i + 1 < lines.length && isTableRow(line) && isTableSep(lines[i + 1])) {
                    const headers = splitCells(line);
                    i += 2;
                    const bodyRows = [];
                    while (i < lines.length && isTableRow(lines[i])) {
                        bodyRows.push(splitCells(lines[i]));
                        i++;
                    }
                    const ths = headers.map((h) => `<th>${this.formatInlineMd(h)}</th>`).join('');
                    const trs = bodyRows.map((row) => {
                        const tds = headers.map((_, idx) => `<td>${this.formatInlineMd(row[idx] ?? '')}</td>`).join('');
                        return `<tr>${tds}</tr>`;
                    }).join('');
                    out.push(`<div class="pm-ai-md-table-wrap"><table class="pm-ai-md-table"><thead><tr>${ths}</tr></thead><tbody>${trs}</tbody></table></div>`);
                    continue;
                }

                // Headings
                const hMatch = /^(#{1,4})\s+(.+)$/.exec(trimmed);
                if (hMatch) {
                    const lvl = hMatch[1].length;
                    out.push(`<h${lvl}>${this.formatInlineMd(hMatch[2])}</h${lvl}>`);
                    i++;
                    continue;
                }

                // Horizontal rule
                if (/^(?:-{3,}|\*{3,}|_{3,})$/.test(trimmed)) {
                    out.push('<hr>');
                    i++;
                    continue;
                }

                // Blockquote
                if (/^>\s?/.test(trimmed)) {
                    const qLines = [];
                    while (i < lines.length && /^>\s?/.test(lines[i].trim())) {
                        qLines.push(this.formatInlineMd(lines[i].trim().replace(/^>\s?/, '')));
                        i++;
                    }
                    out.push(`<blockquote>${qLines.join('<br>')}</blockquote>`);
                    continue;
                }

                // Unordered list
                if (/^(?:[-*•])\s+/.test(trimmed)) {
                    const items = [];
                    while (i < lines.length && /^(?:[-*•])\s+/.test(lines[i].trim())) {
                        items.push(`<li>${this.formatInlineMd(lines[i].trim().replace(/^(?:[-*•])\s+/, ''))}</li>`);
                        i++;
                    }
                    out.push(`<ul>${items.join('')}</ul>`);
                    continue;
                }

                // Ordered list
                if (/^\d+[.)]\s+/.test(trimmed)) {
                    const items = [];
                    while (i < lines.length && /^\d+[.)]\s+/.test(lines[i].trim())) {
                        items.push(`<li>${this.formatInlineMd(lines[i].trim().replace(/^\d+[.)]\s+/, ''))}</li>`);
                        i++;
                    }
                    out.push(`<ol>${items.join('')}</ol>`);
                    continue;
                }

                // Paragraph (merge consecutive plain lines)
                const pLines = [];
                while (
                    i < lines.length &&
                    lines[i].trim() !== '' &&
                    !/^(?:#{1,4}\s+|>\s?|[-*•]\s+|\d+[.)]\s+|@@PM_CODE_\d+@@|(?:-{3,}|\*{3,}|_{3,})$)/.test(lines[i].trim()) &&
                    !(i + 1 < lines.length && isTableRow(lines[i]) && isTableSep(lines[i + 1]))
                ) {
                    pLines.push(this.formatInlineMd(lines[i].trim()));
                    i++;
                }
                out.push(`<p>${pLines.join('<br>')}</p>`);
            }

            return out.join('');
        },

        renderOutputBlock(block) {
            if (!block || typeof block !== 'object') return '';
            const type = block.type || 'text';

            if (type === 'text') {
                return `<div class="pm-ai-md">${this.renderMarkdown(String(block.content || ''))}</div>`;
            }

            if (type === 'kpi_grid' && Array.isArray(block.items)) {
                const cols = block.items.map((it) => `
                    <div class="col">
                        <div class="p-2 rounded-3 bg-light border text-center">
                            <div class="text-muted" style="font-size: 10.5px;">${esc(it.label)}</div>
                            <div class="fw-bold text-dark num-tabular" style="font-size: 15px;">${esc(it.value)}</div>
                        </div>
                    </div>
                `).join('');
                return `<div class="row g-2">${cols}</div>`;
            }

            if (type === 'table' && Array.isArray(block.rows)) {
                const cols = Array.isArray(block.columns) ? block.columns : (block.rows[0] ? Object.keys(block.rows[0]) : []);
                if (cols.length === 0) {
                    return `<div class="text-muted small py-1">Không có dòng dữ liệu nào.</div>`;
                }
                const ths = cols.map((c) => `<th class="py-1.5 px-2 text-nowrap">${esc(c)}</th>`).join('');
                const trs = block.rows.slice(0, 25).map((r) => {
                    const tds = cols.map((c) => `<td class="py-1.5 px-2">${esc(r[c] ?? '')}</td>`).join('');
                    return `<tr>${tds}</tr>`;
                }).join('');
                return `
                    <div class="border rounded-3 overflow-hidden bg-white">
                        ${block.title ? `<div class="px-2.5 py-1.5 bg-light border-bottom fw-semibold" style="font-size: 11.5px;">${esc(block.title)} (${block.rows.length})</div>` : ''}
                        <div class="table-responsive" style="max-height: 240px;">
                            <table class="table table-sm table-hover mb-0" style="font-size: 11.5px;">
                                <thead class="table-light"><tr>${ths}</tr></thead>
                                <tbody>${trs}</tbody>
                            </table>
                        </div>
                    </div>
                `;
            }

            if (type === 'approval' && block.approval) {
                const apr = block.approval;
                const actionButtons = block.can_decide ? `
                    <div class="d-flex gap-2 mt-2">
                        <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-apr-id="${esc(apr.id)}" onclick="PolyMeeAiNative.decideApproval(this.getAttribute('data-apr-id'), 'approve', this)">
                            <i class="bi bi-check2 me-1"></i>Phê duyệt &amp; Thực thi
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-apr-id="${esc(apr.id)}" onclick="PolyMeeAiNative.decideApproval(this.getAttribute('data-apr-id'), 'reject', this)">
                            Từ chối
                        </button>
                    </div>
                ` : `<div class="text-muted mt-1" style="font-size: 11px;">Vui lòng chờ Quản trị viên / Hành chính phê duyệt tại Approval Center.</div>`;

                return `
                    <div class="rounded-3 p-2.5 border" style="background: #FFFBEB; border-color: #FDE68A !important;">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <span class="fw-bold text-dark" style="font-size: 12px;"><i class="bi bi-shield-exclamation text-warning me-1"></i>Yêu cầu phê duyệt: ${esc(apr.tool_name)}</span>
                            <span class="badge bg-warning text-dark">${esc(apr.id)}</span>
                        </div>
                        <div class="text-muted" style="font-size: 11.5px;">${esc(block.reason || apr.reason)}</div>
                        <pre class="bg-white border rounded-2 p-2 mt-1.5 mb-0" style="font-size: 10.5px; max-height: 110px; overflow: auto;">${esc(JSON.stringify(apr.arguments || {}, null, 2))}</pre>
                        ${actionButtons}
                    </div>
                `;
            }

            if (type === 'alert') {
                const sev = block.severity || 'info';
                const cls = sev === 'critical' ? 'alert-danger' : (sev === 'warning' ? 'alert-warning' : (sev === 'success' ? 'alert-success' : 'alert-info'));
                return `
                    <div class="alert ${cls} py-2 px-2.5 mb-0" style="font-size: 12px;">
                        ${block.title ? `<div class="fw-bold">${esc(block.title)}</div>` : ''}
                        <div>${esc(block.message || '')}</div>
                    </div>
                `;
            }

            if (type === 'chart' && block.spec && Array.isArray(block.spec.items)) {
                const items = block.spec.items;
                const maxVal = Math.max(1, ...items.map((i) => Number(i.value || 0)));
                const bars = items.map((i) => {
                    const pct = Math.max(4, Math.round((Number(i.value || 0) / maxVal) * 100));
                    return `
                        <div class="mb-1.5">
                            <div class="d-flex justify-content-between" style="font-size: 11px;">
                                <span class="text-truncate me-2">${esc(i.label)}</span>
                                <strong class="num-tabular">${esc(Number(i.value || 0).toLocaleString('vi-VN'))}</strong>
                            </div>
                            <div class="progress" style="height: 6px; background: #E2E8F0;">
                                <div class="progress-bar" style="width: ${pct}%; background: var(--color-primary, #EA580C);"></div>
                            </div>
                        </div>
                    `;
                }).join('');
                return `<div class="border rounded-3 p-2.5 bg-light"><div class="fw-semibold mb-2" style="font-size: 11.5px;">${esc(block.title || 'Biểu đồ')}</div>${bars}</div>`;
            }

            if (type === 'select_drive_shift' && Array.isArray(block.assignments)) {
                const url = String(block.drive_url || '');
                const suggestedId = Number(block.suggested_assignment_id || 0);
                const placeholderOpt = `<option value=""${suggestedId === 0 ? ' selected' : ''}>-- Chọn ngày, tên sự kiện &amp; ca trực --</option>`;
                const opts = placeholderOpt + block.assignments.map((a) => {
                    const sel = (suggestedId > 0 && Number(a.assignment_id) === suggestedId) ? ' selected' : '';
                    const dateVn = String(a.date_vn || String(a.start_time || '').slice(0, 10));
                    const dateIso = String(a.date_iso || String(a.start_time || '').slice(0, 10));
                    const timeRange = String(a.time_range || String(a.start_time || '').slice(11, 16));
                    const statusTag = a.lecturer_verified ? 'Đã duyệt' : (a.has_proof ? 'Đã nộp, ghi đè' : 'Chưa nộp');
                    const label = `[${dateVn}${timeRange ? ' · ' + timeRange : ''}] ${a.event_title} — ${a.shift_name} (${statusTag})`;
                    const searchKey = `${dateVn} ${dateIso} ${a.event_title || ''} ${a.shift_name || ''}`.toLowerCase();
                    return `<option value="${esc(a.assignment_id)}" data-date="${esc(dateIso)}" data-search="${esc(searchKey)}"${sel}>${esc(label)}</option>`;
                }).join('');

                const filterRow = block.assignments.length > 1 ? `
                            <div class="row g-1.5">
                                <div class="col-7">
                                    <label class="form-label mb-0.5 fw-semibold text-muted" style="font-size: 10.5px;">Tìm nhanh tên sự kiện</label>
                                    <input type="text" class="form-control form-control-sm pm-drive-filter-text" placeholder="Nhập tên sự kiện..." oninput="PolyMeeAiNative.filterDriveShiftOptions(this)">
                                </div>
                                <div class="col-5">
                                    <label class="form-label mb-0.5 fw-semibold text-muted" style="font-size: 10.5px;">Lọc theo ngày</label>
                                    <input type="date" class="form-control form-control-sm pm-drive-filter-date" onchange="PolyMeeAiNative.filterDriveShiftOptions(this)">
                                </div>
                            </div>` : '';

                return `
                    <form class="pm-ai-drive-form rounded-3 p-3 border mt-1" style="background: #F0F9FF; border-color: #BAE6FD !important;" onsubmit="event.preventDefault(); PolyMeeAiNative.confirmDriveSubmission(this);">
                        <input type="hidden" name="drive_url" value="${esc(url)}">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1.5">
                            <span class="fw-bold text-dark" style="font-size: 12.5px;"><i class="bi bi-cloud-upload text-primary me-1.5"></i>Chọn ngày, sự kiện &amp; ca trực nộp Google Drive</span>
                        </div>
                        <div class="bg-white rounded-2 p-2.5 border mb-2 d-flex flex-column gap-2" style="font-size: 12px;">
                            <div class="text-truncate text-muted" style="font-size: 11px;" title="${esc(url)}">
                                <i class="bi bi-link-45deg me-1 text-primary"></i><a href="${esc(url)}" target="_blank" rel="noopener noreferrer">${esc(url)}</a>
                            </div>
                            ${filterRow}
                            <div>
                                <label class="form-label mb-0.5 fw-semibold text-muted" style="font-size: 11px;">Sự kiện &amp; ca trực cần nộp *</label>
                                <select name="assignment_id" class="form-select form-select-sm pm-drive-shift-select" required>${opts}</select>
                            </div>
                            <div>
                                <label class="form-label mb-0.5 fw-semibold text-muted" style="font-size: 11px;">Ghi chú bàn giao (tùy chọn)</label>
                                <input type="text" name="summary" class="form-control form-control-sm" value="${esc(block.summary || '')}" placeholder="VD: Đã chọn lọc ảnh sáng rõ và gắn logo FPT">
                            </div>
                        </div>
                        <div class="pm-ai-drive-actions d-flex align-items-center gap-2">
                            <button type="submit" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold" style="font-size: 11.5px;">
                                <i class="bi bi-check2-circle me-1"></i>Xác nhận nộp minh chứng
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" style="font-size: 11.5px;" onclick="PolyMeeAiNative.cancelDriveSubmission(this)">
                                Hủy
                            </button>
                        </div>
                    </form>
                `;
            }

            if (type === 'confirm_shift_register' && block.shift) {
                const sh = block.shift;
                const typeLabel = (String(sh.shift_type || '').toUpperCase() === 'MEDIA') ? 'CTV Media' : 'CTV Hậu cần';
                const remText = Number(sh.remuneration_amount || 0).toLocaleString('vi-VN') + 'đ';
                return `
                    <div class="pm-ai-confirm-shift rounded-3 p-3 border mt-1" style="background: #FFFBEB; border-color: #FDE68A !important;">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-1.5">
                            <span class="fw-bold text-dark" style="font-size: 12.5px;"><i class="bi bi-calendar-check text-warning me-1.5"></i>Xác nhận đăng ký ca trực</span>
                            <span class="badge rounded-pill bg-white text-dark border" style="font-size: 10.5px;">${esc(typeLabel)}</span>
                        </div>
                        <div class="bg-white rounded-2 p-2.5 border mb-2" style="font-size: 12px;">
                            <div class="fw-bold text-dark mb-1">${esc(sh.event_title || '')}</div>
                            <div class="text-muted mb-0.5"><i class="bi bi-briefcase me-1"></i><strong>${esc(sh.name || '')}</strong></div>
                            <div class="text-muted mb-0.5"><i class="bi bi-clock me-1"></i>${esc(sh.start_time || '')} → ${esc(sh.end_time || '')}</div>
                            <div class="text-muted mb-0.5"><i class="bi bi-geo-alt me-1"></i>${esc(sh.location_name || '')}</div>
                            <div class="d-flex flex-wrap gap-2 mt-1.5">
                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 10.5px;">Còn ${esc(sh.open_slots)}/${esc(sh.target_qty)} slot</span>
                                <span class="badge bg-light text-dark border" style="font-size: 10.5px;">Thù lao: ${esc(remText)}</span>
                                <span class="badge bg-light text-dark border" style="font-size: 10.5px;">+${esc(sh.points || 10)} điểm tích cực</span>
                            </div>
                        </div>
                        <div class="pm-ai-confirm-actions d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" style="font-size: 11.5px;" data-shift-id="${esc(sh.shift_id)}" onclick="PolyMeeAiNative.confirmShiftRegister(this.getAttribute('data-shift-id'), this)">
                                <i class="bi bi-check2-circle me-1"></i>Xác nhận đăng ký
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" style="font-size: 11.5px;" onclick="PolyMeeAiNative.cancelShiftRegister(this)">
                                Hủy
                            </button>
                        </div>
                    </div>
                `;
            }

            if (type === 'create_event_form') {
                const defs = block.defaults || {};
                const locs = Array.isArray(block.locations) ? block.locations : [];
                const locOpts = locs.map((l) => {
                    const sel = Number(l.id) === Number(defs.location_id) ? ' selected' : '';
                    return `<option value="${esc(l.id)}"${sel}>${esc(l.name)}${l.capacity ? ' (' + esc(l.capacity) + ' chỗ)' : ''}</option>`;
                }).join('');
                const startH = defs.start_hour || '08:00';
                const endH = defs.end_hour || '11:30';
                const defaultShifts = [
                    { name: 'Ca 1: Đón tiếp & Hậu cần', shift_type: 'FACILITY', start_hour: startH, end_hour: endH, target_qty: 3, remuneration_amount: 150000 },
                    { name: 'Ca 2: Media Chụp ảnh & Recap', shift_type: 'MEDIA', start_hour: startH, end_hour: endH, target_qty: 2, remuneration_amount: 200000 }
                ];
                const shiftRowsHtml = defaultShifts.map((s) => this.buildShiftFormRowHtml(s)).join('');

                return `
                    <form class="pm-ai-event-form border rounded-3 p-3 bg-white mt-1" onsubmit="event.preventDefault(); PolyMeeAiNative.submitCreateEventForm(this);">
                        <div class="d-flex align-items-center justify-content-between mb-2 pb-1.5 border-bottom">
                            <span class="fw-bold text-dark" style="font-size: 12.5px;"><i class="bi bi-calendar-plus text-warning me-1.5"></i>Biểu mẫu tạo Sự kiện &amp; Ca trực</span>
                            <span class="badge bg-light text-muted border" style="font-size: 10px;">Điền nhanh</span>
                        </div>
                        <div class="d-flex flex-column gap-2">
                            <div>
                                <label class="form-label mb-0.5 fw-semibold text-muted" style="font-size: 11px;">Tên sự kiện *</label>
                                <input type="text" name="title" class="form-control form-control-sm" value="${esc(defs.title || '')}" placeholder="VD: Workshop AI &amp; Ứng dụng thực tế" required>
                            </div>
                            <div class="row g-1.5">
                                <div class="col-5">
                                    <label class="form-label mb-0.5 fw-semibold text-muted" style="font-size: 11px;">Ngày diễn ra *</label>
                                    <input type="date" name="date" class="form-control form-control-sm" value="${esc(defs.date || '')}" required>
                                </div>
                                <div class="col-3">
                                    <label class="form-label mb-0.5 fw-semibold text-muted" style="font-size: 11px;">Bắt đầu</label>
                                    <input type="time" name="start_hour" class="form-control form-control-sm" value="${esc(startH)}" required>
                                </div>
                                <div class="col-4">
                                    <label class="form-label mb-0.5 fw-semibold text-muted" style="font-size: 11px;">Kết thúc</label>
                                    <input type="time" name="end_hour" class="form-control form-control-sm" value="${esc(endH)}" required>
                                </div>
                            </div>
                            <div class="row g-1.5">
                                <div class="col-7">
                                    <label class="form-label mb-0.5 fw-semibold text-muted" style="font-size: 11px;">Địa điểm / Phòng *</label>
                                    <select name="location_id" class="form-select form-select-sm" required>${locOpts}</select>
                                </div>
                                <div class="col-5">
                                    <label class="form-label mb-0.5 fw-semibold text-muted" style="font-size: 11px;">Bộ môn / Khoa</label>
                                    <input type="text" name="department" class="form-control form-control-sm" value="${esc(defs.department || 'Công nghệ Thông tin')}">
                                </div>
                            </div>
                            <div>
                                <label class="form-label mb-0.5 fw-semibold text-muted" style="font-size: 11px;">Mô tả sự kiện</label>
                                <textarea name="description" rows="2" class="form-control form-control-sm" placeholder="Mục tiêu, đối tượng sinh viên tham gia...">${esc(defs.description || '')}</textarea>
                            </div>

                            <div class="pt-1.5 border-top">
                                <div class="d-flex align-items-center justify-content-between mb-1.5">
                                    <span class="fw-semibold text-dark" style="font-size: 11.5px;"><i class="bi bi-people me-1 text-primary"></i>Danh sách ca trực</span>
                                    <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 rounded-pill" style="font-size: 10.5px;" onclick="PolyMeeAiNative.addEventFormShiftRow(this)">+ Thêm ca trực</button>
                                </div>
                                <div class="pm-ai-shift-rows d-flex flex-column gap-1.5">${shiftRowsHtml}</div>
                            </div>

                            <div class="pm-ai-form-feedback d-none"></div>

                            <div class="d-flex justify-content-end gap-2 pt-1">
                                <button type="submit" class="btn btn-dark btn-sm rounded-pill px-3.5 fw-semibold" style="font-size: 11.5px;">
                                    <i class="bi bi-check2-circle me-1"></i>Tạo sự kiện &amp; Ca trực
                                </button>
                            </div>
                        </div>
                    </form>
                `;
            }

            if (type === 'navigation' && block.page) {
                return `
                    <div>
                        <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-semibold" style="font-size: 11.5px;" data-nav-page="${esc(block.page)}" onclick="PolyMeeAiNative.navigateFromAi(this.getAttribute('data-nav-page'))">
                            <i class="bi bi-arrow-right-circle me-1"></i>${esc(block.label || 'Mở trang')}
                        </button>
                    </div>
                `;
            }

            return '';
        },

        filterDriveShiftOptions(el) {
            const form = el?.closest('.pm-ai-drive-form');
            if (!form) return;
            const kw = (form.querySelector('.pm-drive-filter-text')?.value || '').trim().toLowerCase();
            const dt = (form.querySelector('.pm-drive-filter-date')?.value || '').trim();
            const select = form.querySelector('.pm-drive-shift-select');
            if (!select) return;
            let visibleCount = 0;
            Array.from(select.options).forEach((opt) => {
                if (!opt.value) {
                    opt.hidden = false;
                    return;
                }
                const search = (opt.getAttribute('data-search') || '').toLowerCase();
                const optDate = opt.getAttribute('data-date') || '';
                const okKw = !kw || search.includes(kw);
                const okDt = !dt || optDate === dt;
                const match = okKw && okDt;
                opt.hidden = !match;
                if (match) visibleCount++;
            });
            if (select.selectedOptions[0]?.hidden) {
                select.value = '';
            }
            if (visibleCount === 1 && (kw || dt)) {
                const onlyOpt = Array.from(select.options).find((o) => o.value && !o.hidden);
                if (onlyOpt) select.value = onlyOpt.value;
            }
        },

        cancelDriveSubmission(btn) {
            const form = btn?.closest('.pm-ai-drive-form');
            const actions = form?.querySelector('.pm-ai-drive-actions');
            if (form) form.querySelectorAll('select, input').forEach((el) => { el.disabled = true; });
            if (actions) {
                actions.innerHTML = '<span class="text-muted" style="font-size: 11.5px;"><i class="bi bi-x-circle me-1"></i>Đã hủy nộp link Google Drive.</span>';
            }
            this.saveCopilotHistory();
        },

        async confirmDriveSubmission(formEl) {
            if (!formEl) return;
            const actions = formEl.querySelector('.pm-ai-drive-actions');
            const submitBtn = formEl.querySelector('button[type="submit"]');
            const box = document.getElementById('aiCopilotMessages');
            const payload = {
                assignment_id: Number(formEl.querySelector('[name="assignment_id"]')?.value || 0),
                drive_url: formEl.querySelector('[name="drive_url"]')?.value || '',
                summary: formEl.querySelector('[name="summary"]')?.value?.trim() || ''
            };

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Đang nộp...';
            }

            try {
                const res = await apiPost('/aiAssistant/confirmDriveSubmission', payload);
                if (res && res.success) {
                    formEl.querySelectorAll('select, input').forEach((el) => { el.disabled = true; });
                    if (actions) {
                        actions.innerHTML = '<span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5" style="font-size: 11px;"><i class="bi bi-check-circle-fill me-1"></i>Đã nộp minh chứng thành công</span>';
                    }
                    if (box) {
                        const a = res.assignment || {};
                        const replyCard = document.createElement('div');
                        replyCard.className = 'pm-ai-card';
                        replyCard.innerHTML = `
                            <div class="pm-ai-md">
                                <p><strong>Nộp minh chứng thành công!</strong> ${esc(res.message || '')}</p>
                                ${a.start_time ? `<p class="text-muted mb-1" style="font-size: 11.5px;"><i class="bi bi-clock me-1"></i>${esc(a.start_time)} → ${esc(a.end_time || '')}</p>` : ''}
                            </div>
                            <div class="d-flex gap-2 mt-1">
                                <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-semibold" style="font-size: 11.5px;" onclick="PolyMeeAiNative.navigateFromAi('my-shifts', true)"><i class="bi bi-arrow-right-circle me-1"></i>Mở Việc Của Tôi</button>
                            </div>
                        `;
                        box.appendChild(replyCard);
                        box.scrollTop = box.scrollHeight;
                    }
                    this.conversationHistory.push({ role: 'assistant', content: String(res.message || 'Đã nộp link Google Drive thành công.') });
                    this.saveCopilotHistory();
                    if (typeof global.showToast === 'function') {
                        global.showToast(res.message || 'Đã nộp minh chứng thành công!', 'success');
                    }
                } else {
                    if (actions) {
                        actions.innerHTML = `<div class="alert alert-danger py-1.5 px-2.5 mb-0 w-100" style="font-size: 11.5px;">${esc((res && res.message) || 'Không thể nộp minh chứng.')}</div>`;
                    }
                }
            } catch (err) {
                if (actions) {
                    actions.innerHTML = `<div class="alert alert-danger py-1.5 px-2.5 mb-0 w-100" style="font-size: 11.5px;">${esc(err.message || 'Lỗi kết nối khi nộp minh chứng.')}</div>`;
                }
            }
        },

        cancelShiftRegister(btn) {
            const card = btn?.closest('.pm-ai-confirm-shift');
            const actions = card?.querySelector('.pm-ai-confirm-actions');
            if (actions) {
                actions.innerHTML = '<span class="text-muted" style="font-size: 11.5px;"><i class="bi bi-x-circle me-1"></i>Đã hủy yêu cầu đăng ký.</span>';
            }
            this.saveCopilotHistory();
        },

        async confirmShiftRegister(shiftId, btn) {
            const card = btn?.closest('.pm-ai-confirm-shift');
            const actions = card?.querySelector('.pm-ai-confirm-actions');
            const box = document.getElementById('aiCopilotMessages');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Đang đăng ký...';
            }

            try {
                const res = await apiPost('/aiAssistant/confirmShiftRegistration', { shift_id: Number(shiftId) });
                if (res && res.success) {
                    if (actions) {
                        actions.innerHTML = '<span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5" style="font-size: 11px;"><i class="bi bi-check-circle-fill me-1"></i>Đã xác nhận &amp; đăng ký thành công</span>';
                    }
                    if (box) {
                        const sh = res.shift || {};
                        const replyCard = document.createElement('div');
                        replyCard.className = 'pm-ai-card';
                        replyCard.innerHTML = `
                            <div class="pm-ai-md">
                                <p><strong>Đăng ký thành công!</strong> ${esc(res.message || 'Bạn đã đăng ký ca trực thành công.')}</p>
                                ${sh.start_time ? `<p class="text-muted mb-1" style="font-size: 11.5px;"><i class="bi bi-clock me-1"></i>${esc(sh.start_time)} → ${esc(sh.end_time || '')} · ${esc(sh.location_name || '')}</p>` : ''}
                            </div>
                            <div class="d-flex gap-2 mt-1">
                                <button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-3 fw-semibold" style="font-size: 11.5px;" onclick="PolyMeeAiNative.navigateFromAi('my-shifts', true)"><i class="bi bi-arrow-right-circle me-1"></i>Mở Việc Của Tôi</button>
                                <button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5" style="font-size: 11.5px;" onclick="window.location.reload()">Tải lại lịch</button>
                            </div>
                        `;
                        box.appendChild(replyCard);
                        box.scrollTop = box.scrollHeight;
                    }
                    this.conversationHistory.push({ role: 'assistant', content: String(res.message || 'Đã đăng ký ca trực thành công.') });
                    this.saveCopilotHistory();
                    if (typeof global.showToast === 'function') {
                        global.showToast(res.message || 'Đăng ký ca trực thành công!', 'success');
                    }
                } else {
                    if (actions) {
                        actions.innerHTML = `<div class="alert alert-danger py-1.5 px-2.5 mb-0 w-100" style="font-size: 11.5px;">${esc((res && res.message) || 'Không thể đăng ký ca trực.')}</div>`;
                    }
                    this.saveCopilotHistory();
                }
            } catch (err) {
                if (actions) {
                    actions.innerHTML = `<div class="alert alert-danger py-1.5 px-2.5 mb-0 w-100" style="font-size: 11.5px;">${esc(err.message || 'Lỗi kết nối khi đăng ký ca trực.')}</div>`;
                }
            }
        },

        buildShiftFormRowHtml(sh = {}) {
            const sType = (sh.shift_type || 'FACILITY').toUpperCase();
            return `
                <div class="pm-ai-shift-row p-2 rounded-2 bg-light border">
                    <div class="d-flex align-items-center gap-1.5 mb-1.5">
                        <input type="text" data-sf="name" class="form-control form-control-sm flex-grow-1" value="${esc(sh.name || '')}" placeholder="Tên ca trực *" required>
                        <select data-sf="shift_type" class="form-select form-select-sm" style="width: 102px;">
                            <option value="FACILITY"${sType === 'FACILITY' ? ' selected' : ''}>Hậu cần</option>
                            <option value="MEDIA"${sType === 'MEDIA' ? ' selected' : ''}>Media</option>
                        </select>
                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1.5 border-0" onclick="PolyMeeAiNative.removeEventFormShiftRow(this)" title="Xóa ca">×</button>
                    </div>
                    <div class="row g-1.5">
                        <div class="col-4">
                            <input type="time" data-sf="start_hour" class="form-control form-control-sm" value="${esc(sh.start_hour || '08:00')}" title="Giờ bắt đầu ca">
                        </div>
                        <div class="col-4">
                            <input type="time" data-sf="end_hour" class="form-control form-control-sm" value="${esc(sh.end_hour || '11:30')}" title="Giờ kết thúc ca">
                        </div>
                        <div class="col-2">
                            <input type="number" data-sf="target_qty" class="form-control form-control-sm px-1.5" value="${esc(sh.target_qty ?? 3)}" min="1" max="50" title="Số lượng CTV">
                        </div>
                        <div class="col-2">
                            <input type="number" data-sf="remuneration_amount" class="form-control form-control-sm px-1" value="${esc(sh.remuneration_amount ?? 150000)}" step="10000" min="0" title="Thù lao (VNĐ)">
                        </div>
                    </div>
                </div>
            `;
        },

        addEventFormShiftRow(btn) {
            const form = btn?.closest('form');
            const list = form?.querySelector('.pm-ai-shift-rows');
            if (!list) return;
            const startH = form.querySelector('input[name="start_hour"]')?.value || '08:00';
            const endH = form.querySelector('input[name="end_hour"]')?.value || '11:30';
            const count = list.querySelectorAll('.pm-ai-shift-row').length + 1;
            const wrapper = document.createElement('div');
            wrapper.innerHTML = this.buildShiftFormRowHtml({
                name: `Ca ${count}: Hỗ trợ sự kiện`,
                shift_type: 'FACILITY',
                start_hour: startH,
                end_hour: endH,
                target_qty: 2,
                remuneration_amount: 150000
            });
            if (wrapper.firstElementChild) {
                list.appendChild(wrapper.firstElementChild);
            }
        },

        removeEventFormShiftRow(btn) {
            const row = btn?.closest('.pm-ai-shift-row');
            if (row) row.remove();
        },

        async submitCreateEventForm(formEl) {
            if (!formEl) return;
            const submitBtn = formEl.querySelector('button[type="submit"]');
            const feedback = formEl.querySelector('.pm-ai-form-feedback');
            const shifts = Array.from(formEl.querySelectorAll('.pm-ai-shift-row')).map((row) => ({
                name: row.querySelector('[data-sf="name"]')?.value?.trim() || '',
                shift_type: row.querySelector('[data-sf="shift_type"]')?.value || 'FACILITY',
                start_hour: row.querySelector('[data-sf="start_hour"]')?.value || '',
                end_hour: row.querySelector('[data-sf="end_hour"]')?.value || '',
                target_qty: Number(row.querySelector('[data-sf="target_qty"]')?.value || 3),
                remuneration_amount: Number(row.querySelector('[data-sf="remuneration_amount"]')?.value || 150000)
            })).filter((s) => s.name !== '');

            const payload = {
                title: formEl.querySelector('[name="title"]')?.value?.trim() || '',
                date: formEl.querySelector('[name="date"]')?.value || '',
                start_hour: formEl.querySelector('[name="start_hour"]')?.value || '08:00',
                end_hour: formEl.querySelector('[name="end_hour"]')?.value || '11:30',
                location_id: Number(formEl.querySelector('[name="location_id"]')?.value || 0),
                department: formEl.querySelector('[name="department"]')?.value?.trim() || '',
                description: formEl.querySelector('[name="description"]')?.value?.trim() || '',
                shifts: shifts
            };

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Đang tạo...';
            }
            if (feedback) {
                feedback.className = 'pm-ai-form-feedback d-none';
                feedback.innerHTML = '';
            }

            try {
                const res = await apiPost('/aiAssistant/createEventFromForm', payload);
                if (res && res.success) {
                    if (feedback) {
                        feedback.className = 'pm-ai-form-feedback alert alert-success py-2 px-2.5 mb-0 d-flex align-items-center justify-content-between gap-2';
                        feedback.style.fontSize = '11.5px';
                        feedback.innerHTML = `<span><i class="bi bi-check-circle-fill me-1"></i>${esc(res.message || 'Tạo sự kiện thành công!')}</span><button type="button" class="btn btn-sm btn-success rounded-pill px-2.5 py-0" style="font-size:11px;" onclick="window.location.reload()">Tải lại lịch</button>`;
                    }
                    formEl.querySelectorAll('input, select, textarea, button[type="submit"]').forEach((el) => { el.disabled = true; });
                    if (submitBtn) submitBtn.innerHTML = '<i class="bi bi-check2-all me-1"></i>Đã tạo thành công';
                    this.saveCopilotHistory();
                    if (typeof global.showToast === 'function') {
                        global.showToast(res.message || 'Đã tạo sự kiện & ca trực thành công!', 'success');
                    }
                } else {
                    if (feedback) {
                        feedback.className = 'pm-ai-form-feedback alert alert-danger py-2 px-2.5 mb-0';
                        feedback.style.fontSize = '11.5px';
                        feedback.textContent = (res && res.message) ? res.message : 'Không thể tạo sự kiện.';
                    }
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Tạo sự kiện &amp; Ca trực';
                    }
                }
            } catch (err) {
                if (feedback) {
                    feedback.className = 'pm-ai-form-feedback alert alert-danger py-2 px-2.5 mb-0';
                    feedback.style.fontSize = '11.5px';
                    feedback.textContent = err.message || 'Lỗi kết nối khi tạo sự kiện.';
                }
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Tạo sự kiện &amp; Ca trực';
                }
            }
        },

        navigateFromAi(page, forceReload = false) {
            if (this.cmdModal) this.cmdModal.hide();
            if (this.copilotDrawer) this.copilotDrawer.hide();
            if (forceReload) {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', page);
                url.searchParams.set('_r', String(Date.now()));
                window.location.href = url.toString();
                return;
            }
            if (typeof global.navigateToPage === 'function') {
                global.navigateToPage(page);
            }
        },

        startVoiceInput() {
            const SpeechRec = global.SpeechRecognition || global.webkitSpeechRecognition;
            if (!SpeechRec) {
                if (typeof global.showToast === 'function') {
                    global.showToast('Trình duyệt hiện tại chưa hỗ trợ Web Speech API.', 'warning');
                }
                return;
            }
            const btn = document.getElementById('aiCopilotVoiceBtn');
            const rec = new SpeechRec();
            rec.lang = 'vi-VN';
            rec.interimResults = false;
            if (btn) btn.classList.add('btn-warning');
            rec.onresult = (event) => {
                const transcript = event.results?.[0]?.[0]?.transcript || '';
                const input = document.getElementById('aiCopilotInput');
                if (input && transcript) {
                    input.value = transcript;
                    this.submitCopilot();
                }
            };
            rec.onerror = () => { if (btn) btn.classList.remove('btn-warning'); };
            rec.onend = () => { if (btn) btn.classList.remove('btn-warning'); };
            rec.start();
        },

        // =========================================================
        // AI COMMAND CENTER & GOVERNANCE CONTROLLER
        // =========================================================
        async refreshGovernance(showFeedback = false) {
            try {
                const res = await apiGet('/aiAssistant/governance');
                if (!res.success) return;
                this.state = res;
                this.syncSettingsBadges(res.settings);
                this.renderApprovals(res.approvals || []);
                this.renderAlerts(res.alerts || []);
                this.renderWorkflows(res.workflows || []);
                this.renderToolRegistry(res.tools || []);
                this.renderAuditLogs(res.audit_logs || []);
                this.renderKnowledgeDocs(res.knowledge_docs || []);
                this.renderMemories(res.memories || []);
                if (showFeedback && typeof global.showToast === 'function') {
                    global.showToast('Đã đồng bộ dữ liệu AI Command Center.', 'success');
                }
            } catch (err) {
                if (showFeedback && typeof global.showToast === 'function') {
                    global.showToast(err.message || 'Không thể tải AI Command Center.', 'danger');
                }
            }
        },

        syncSettingsBadges(settings) {
            if (!settings) return;
            this.state.settings = settings;
            const sel = document.getElementById('aiPolicyModeSelect');
            if (sel) sel.value = settings.policy_mode || 'balanced';

            const modelSel = document.getElementById('aiActiveModelSelect');
            if (modelSel && settings.active_model) modelSel.value = settings.active_model;

            const copilotModel = document.getElementById('aiCopilotModelText');
            if (copilotModel && settings.active_model) copilotModel.textContent = settings.active_model;

            const copilotPolicy = document.getElementById('aiCopilotPolicyText');
            if (copilotPolicy) copilotPolicy.textContent = String(settings.policy_mode || 'balanced').toUpperCase();

            const ksBtn = document.getElementById('aiKillSwitchBtn');
            const ksLabel = document.getElementById('aiKillSwitchLabel');
            if (ksBtn && ksLabel) {
                ksBtn.className = `btn btn-sm rounded-pill px-3 fw-semibold ${settings.kill_switch ? 'btn-danger' : 'btn-outline-danger'}`;
                ksLabel.textContent = settings.kill_switch ? 'ĐANG KHÓA' : 'TẮT';
            }

            const offBtn = document.getElementById('aiOfflineModeBtn');
            const offLabel = document.getElementById('aiOfflineModeLabel');
            if (offBtn && offLabel) {
                offBtn.className = `btn btn-sm rounded-pill px-3 fw-semibold ${settings.offline_mode ? 'btn-dark' : 'btn-outline-secondary'}`;
                offLabel.textContent = settings.offline_mode ? 'ON' : 'OFF';
            }

            const copilotKs = document.getElementById('aiCopilotKillIndicator');
            if (copilotKs) {
                copilotKs.textContent = settings.kill_switch ? 'Kill Switch: ON' : 'Tool Gateway Ready';
            }
        },

        async updateSetting(key, value) {
            try {
                const res = await apiPost('/aiAssistant/updateSettings', { [key]: value });
                if (res.success && res.settings) {
                    this.syncSettingsBadges(res.settings);
                    this.refreshGovernance(false);
                    if (typeof global.showToast === 'function') {
                        global.showToast('Đã cập nhật cấu hình AI Policy.', 'success');
                    }
                } else if (typeof global.showToast === 'function') {
                    global.showToast(res.message || 'Không thể cập nhật cấu hình.', 'warning');
                }
            } catch (err) {
                if (typeof global.showToast === 'function') {
                    global.showToast(err.message || 'Lỗi cập nhật cấu hình AI.', 'danger');
                }
            }
        },

        toggleSettingFlag(key) {
            const cur = !!(this.state && this.state.settings && this.state.settings[key]);
            this.updateSetting(key, !cur);
        },

        async runSqlPreset(q) {
            const input = document.getElementById('aiSqlQuestionInput');
            if (input) input.value = q;
            await this.runSqlConsole();
        },

        async runSqlConsole() {
            const input = document.getElementById('aiSqlQuestionInput');
            const box = document.getElementById('aiSqlResultBox');
            if (!input || !box) return;
            const question = input.value.trim();
            if (!question) return;

            box.innerHTML = '<div class="text-muted text-center py-4" style="font-size: 12.5px;"><i class="bi bi-hourglass-split me-1"></i>Đang sinh truy vấn Read-Only SQL...</div>';
            try {
                const res = await apiPost('/aiAssistant/textToSql', { question: question });
                if (!res.success || !res.result) {
                    box.innerHTML = `<div class="alert alert-danger mb-0 py-2 px-3" style="font-size: 12.5px;">${esc(res.message || 'Truy vấn thất bại')}</div>`;
                    return;
                }
                const r = res.result;
                const chartHtml = (r.chart_spec && Array.isArray(r.chart_spec.labels) && r.chart_spec.labels.length && Array.isArray(r.chart_spec.values))
                    ? this.renderOutputBlock({
                        type: 'chart',
                        title: r.chart_spec.title || 'Biểu đồ trực quan',
                        labels: r.chart_spec.labels,
                        values: r.chart_spec.values
                    })
                    : '';
                const tableHtml = this.renderOutputBlock({
                    type: 'table',
                    title: `${r.explanation} (${r.mode})`,
                    columns: r.columns,
                    rows: r.rows
                });
                box.innerHTML = `
                    <div class="mb-2 p-2 rounded-2 bg-white border font-monospace" style="font-size: 11.5px; color: #0F172A;">${esc(r.sql)}</div>
                    ${chartHtml}
                    ${tableHtml}
                `;
            } catch (err) {
                box.innerHTML = `<div class="alert alert-danger mb-0 py-2 px-3" style="font-size: 12.5px;">${esc(err.message || 'Lỗi Text-to-SQL')}</div>`;
            }
        },

        renderApprovals(approvals) {
            const container = document.getElementById('aiApprovalsListContainer');
            const pendingCount = approvals.filter((a) => a.status === 'pending').length;
            const b1 = document.getElementById('aiGovPendingCount');
            const b2 = document.getElementById('aiGovTabPendingBadge');
            if (b1) b1.textContent = String(pendingCount);
            if (b2) b2.textContent = String(pendingCount);
            if (!container) return;

            if (approvals.length === 0) {
                container.innerHTML = '<div class="text-muted text-center py-4" style="font-size: 12.5px;">Chưa có yêu cầu phê duyệt nào. Chuyển Policy sang <code>Safe</code> hoặc gọi thao tác rủi ro cao để kiểm thử Approval Center.</div>';
                return;
            }

            container.innerHTML = approvals.map((apr) => {
                const isPending = apr.status === 'pending';
                const statusBadge = isPending
                    ? '<span class="badge bg-warning text-dark">Chờ duyệt</span>'
                    : (apr.status === 'approved' ? '<span class="badge bg-success">Đã duyệt</span>' : '<span class="badge bg-secondary">Đã từ chối</span>');
                return `
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                            <div class="fw-bold text-dark" style="font-size: 13px;">${esc(apr.tool_name)} <span class="text-muted fw-normal">· ${esc(apr.actor_name)} (${esc(apr.actor_role)})</span></div>
                            <div class="d-flex align-items-center gap-2">${statusBadge}<span class="font-monospace text-muted" style="font-size: 11px;">${esc(apr.id)}</span></div>
                        </div>
                        <div class="text-muted mb-2" style="font-size: 12px;">${esc(apr.reason)}</div>
                        <pre class="bg-white border rounded-2 p-2 mb-2" style="font-size: 11px; max-height: 100px; overflow: auto;">${esc(JSON.stringify(apr.arguments || {}, null, 2))}</pre>
                        ${isPending ? `
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold" data-apr-id="${esc(apr.id)}" onclick="PolyMeeAiNative.decideApproval(this.getAttribute('data-apr-id'), 'approve', this)">Phê duyệt &amp; Thực thi</button>
                                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-apr-id="${esc(apr.id)}" onclick="PolyMeeAiNative.decideApproval(this.getAttribute('data-apr-id'), 'reject', this)">Từ chối</button>
                            </div>
                        ` : ''}
                    </div>
                `;
            }).join('');
        },

        async decideApproval(id, decision, btnEl) {
            if (btnEl) btnEl.disabled = true;
            try {
                const res = await apiPost('/aiAssistant/decideApproval', { id: id, decision: decision });
                if (res.success) {
                    if (typeof global.showToast === 'function') {
                        global.showToast(decision === 'approve' ? 'Đã phê duyệt và thực thi tác vụ AI!' : 'Đã từ chối yêu cầu AI.', 'success');
                    }
                    this.refreshGovernance(false);
                } else {
                    if (typeof global.showToast === 'function') global.showToast(res.message || 'Không thể xử lý phê duyệt.', 'warning');
                    if (btnEl) btnEl.disabled = false;
                }
            } catch (err) {
                if (typeof global.showToast === 'function') global.showToast(err.message || 'Lỗi xử lý phê duyệt.', 'danger');
                if (btnEl) btnEl.disabled = false;
            }
        },

        async scanAnomalies() {
            try {
                const res = await apiPost('/aiAssistant/scanAnomalies', {});
                if (res.success) {
                    this.renderAlerts(res.alerts || []);
                    if (typeof global.showToast === 'function') {
                        global.showToast(`Đã quét xong CSDL: phát hiện ${Number(res.created_count || 0)} cảnh báo mới.`, 'success');
                    }
                }
            } catch (err) {
                if (typeof global.showToast === 'function') global.showToast(err.message || 'Không thể quét bất thường.', 'danger');
            }
        },

        async resolveAlert(id) {
            try {
                const res = await apiPost('/aiAssistant/resolveAlert', { id: id });
                if (res.success) {
                    this.refreshGovernance(false);
                }
            } catch (_) {}
        },

        renderAlerts(alerts) {
            const container = document.getElementById('aiAlertsListContainer');
            const openCount = alerts.filter((a) => (a.status || 'open') === 'open').length;
            const badge = document.getElementById('aiGovAlertCount');
            if (badge) badge.textContent = String(openCount);
            if (!container) return;

            if (alerts.length === 0) {
                container.innerHTML = '<div class="text-muted text-center py-4" style="font-size: 12.5px;">Chưa có cảnh báo chủ động. Bấm <strong>Quét bất thường ngay</strong> để kiểm tra ca thiếu CTV hoặc hồ sơ thiếu CCCD/VNeID.</div>';
                return;
            }

            container.innerHTML = alerts.map((a) => {
                const isOpen = (a.status || 'open') === 'open';
                const sevColor = a.severity === 'critical' ? 'border-danger' : (a.severity === 'warning' ? 'border-warning' : 'border-info');
                return `
                    <div class="border ${sevColor} rounded-3 p-2.5 ${isOpen ? 'bg-white' : 'bg-light opacity-75'}">
                        <div class="d-flex align-items-start justify-content-between gap-2">
                            <div class="fw-bold text-dark" style="font-size: 12.5px;">${esc(a.title)}</div>
                            <span class="badge ${isOpen ? 'bg-danger-subtle text-danger' : 'bg-secondary-subtle text-secondary'}">${isOpen ? 'Đang mở' : 'Đã xử lý'}</span>
                        </div>
                        <div class="text-muted mt-1" style="font-size: 12px;">${esc(a.analysis)}</div>
                        <div class="mt-1 text-primary" style="font-size: 11.5px;"><strong>Khuyến nghị:</strong> ${esc(a.recommended_action)}</div>
                        <div class="d-flex gap-2 mt-2">
                            ${a.target_page ? `<button type="button" class="btn btn-sm btn-outline-dark rounded-pill px-2.5" style="font-size: 11px;" data-nav-page="${esc(a.target_page)}" onclick="PolyMeeAiNative.navigateFromAi(this.getAttribute('data-nav-page'))">Mở màn hình xử lý</button>` : ''}
                            ${isOpen ? `<button type="button" class="btn btn-sm btn-light border rounded-pill px-2.5" style="font-size: 11px;" data-alt-id="${esc(a.id)}" onclick="PolyMeeAiNative.resolveAlert(this.getAttribute('data-alt-id'))">Đánh dấu đã xử lý</button>` : ''}
                        </div>
                    </div>
                `;
            }).join('');
        },

        renderWorkflows(workflows) {
            const container = document.getElementById('aiWorkflowsListContainer');
            if (!container) return;
            container.innerHTML = workflows.map((wf) => `
                <div class="border rounded-3 p-2.5 bg-light">
                    <div class="d-flex align-items-center justify-content-between gap-2">
                        <span class="fw-bold text-dark" style="font-size: 12.5px;">${esc(wf.name)}</span>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" ${Number(wf.is_enabled) === 1 ? 'checked' : ''} data-wf-id="${esc(wf.id)}" onchange="PolyMeeAiNative.toggleWorkflow(this.getAttribute('data-wf-id'), this.checked)">
                        </div>
                    </div>
                    <div class="font-monospace text-muted" style="font-size: 10.5px;">Trigger: ${esc(wf.trigger_type)}</div>
                    <div class="text-muted mt-1" style="font-size: 11.5px;">${esc(wf.action_summary)}</div>
                </div>
            `).join('');
        },

        async toggleWorkflow(id, enabled) {
            try {
                const res = await apiPost('/aiAssistant/toggleWorkflow', { id: id, is_enabled: enabled });
                if (res.success && res.workflows) {
                    this.renderWorkflows(res.workflows);
                }
            } catch (_) {}
        },

        renderToolRegistry(tools) {
            const container = document.getElementById('aiToolRegistryContainer');
            const badge = document.getElementById('aiGovToolCount');
            if (badge) badge.textContent = String(tools.filter((t) => t.permitted).length);
            if (!container) return;
            container.innerHTML = tools.map((t) => `
                <div class="border rounded-3 p-2 bg-light d-flex align-items-start justify-content-between gap-2">
                    <div>
                        <div class="fw-bold font-monospace text-dark" style="font-size: 12px;">${esc(t.name)}</div>
                        <div class="text-muted" style="font-size: 11px;">${esc(t.description)}</div>
                    </div>
                    <div class="d-flex flex-column align-items-end gap-1 flex-shrink-0">
                        <span class="badge ${t.permitted ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary'}" style="font-size: 10px;">${t.permitted ? 'RBAC OK' : 'Bị ẩn'}</span>
                        <span class="badge bg-white text-dark border" style="font-size: 10px;">Risk: ${esc(t.risk_level)}</span>
                    </div>
                </div>
            `).join('');
        },

        renderAuditLogs(logs) {
            const tbody = document.getElementById('aiAuditLogsTableBody');
            if (!tbody) return;
            if (logs.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-3">Chưa có nhật ký AI Audit nào.</td></tr>';
                return;
            }
            tbody.innerHTML = logs.map((l) => {
                const canRollback = l.rollback_status === 'available';
                const rolledBack = l.rollback_status === 'rolled_back';
                return `
                    <tr>
                        <td class="font-monospace text-muted" style="font-size: 11px;">${esc(l.created_at)}</td>
                        <td><div class="fw-semibold">${esc(l.actor_name)}</div><div class="text-muted" style="font-size: 10.5px;">${esc(l.actor_role)}</div></td>
                        <td class="font-monospace">${esc(l.tool_name)}</td>
                        <td><span class="badge bg-light text-dark border">${esc(l.policy_decision)}</span></td>
                        <td style="max-width: 220px;" class="text-truncate" title="${esc(l.result_summary || '')}">${esc(l.result_summary || '')}</td>
                        <td class="text-end">
                            ${canRollback ? `<button type="button" class="btn btn-sm btn-outline-warning rounded-pill px-2 py-0.5" style="font-size: 11px;" data-aud-id="${esc(l.id)}" onclick="PolyMeeAiNative.rollbackAudit(this.getAttribute('data-aud-id'))">Hoàn tác</button>` : (rolledBack ? '<span class="badge bg-secondary">Đã hoàn tác</span>' : '<span class="text-muted">-</span>')}
                        </td>
                    </tr>
                `;
            }).join('');
        },

        async rollbackAudit(auditId) {
            try {
                const res = await apiPost('/aiAssistant/rollbackAudit', { audit_id: auditId });
                if (res.success) {
                    if (typeof global.showToast === 'function') {
                        global.showToast(res.result?.message || 'Đã hoàn tác thao tác AI.', 'success');
                    }
                    this.refreshGovernance(false);
                } else if (typeof global.showToast === 'function') {
                    global.showToast(res.message || 'Không thể hoàn tác.', 'warning');
                }
            } catch (err) {
                if (typeof global.showToast === 'function') global.showToast(err.message || 'Lỗi hoàn tác.', 'danger');
            }
        },

        async createWorkflowFromPrompt() {
            const input = document.getElementById('aiWorkflowPromptInput');
            if (!input || !input.value.trim()) return;
            try {
                const res = await apiPost('/aiAssistant/createWorkflow', { prompt: input.value.trim() });
                if (res.success && res.workflows) {
                    input.value = '';
                    this.renderWorkflows(res.workflows);
                    if (typeof global.showToast === 'function') global.showToast('Đã biên dịch và lưu AI Workflow mới.', 'success');
                }
            } catch (err) {
                if (typeof global.showToast === 'function') global.showToast(err.message || 'Lỗi tạo workflow.', 'danger');
            }
        },

        renderKnowledgeDocs(docs) {
            const box = document.getElementById('aiKnowledgeDocsContainer');
            if (!box) return;
            if (!docs.length) {
                box.innerHTML = '<div class="text-muted small py-2">Không tìm thấy tài liệu quy chế phù hợp.</div>';
                return;
            }
            box.innerHTML = docs.map((d) => `
                <div class="border rounded-3 p-2.5 bg-light">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <strong class="text-dark" style="font-size: 12.5px;">${esc(d.title)}</strong>
                        <div class="d-flex align-items-center gap-1.5 flex-shrink-0">
                            ${d.score !== undefined ? `<span class="badge bg-dark-subtle text-dark" style="font-size: 10px;">Score ${esc(d.score)}</span>` : ''}
                            <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0" style="font-size: 11px;" title="Xóa tài liệu quy chế" onclick="PolyMeeAiNative.deleteKnowledgeDoc(${Number(d.id)})"><i class="bi bi-trash"></i></button>
                        </div>
                    </div>
                    <div class="text-muted mt-1" style="font-size: 12px;">${esc(d.content)}</div>
                </div>
            `).join('');
        },

        async deleteKnowledgeDoc(id) {
            if (!id) return;
            if (!global.confirm('Bạn có chắc muốn xóa tài liệu quy chế này khỏi RAG?')) return;
            try {
                const res = await apiPost('/aiAssistant/knowledge', { action: 'delete', id: Number(id) });
                if (res.success) {
                    this.renderKnowledgeDocs(res.docs || []);
                    if (typeof global.showToast === 'function') global.showToast('Đã xóa tài liệu quy chế.', 'success');
                } else {
                    if (typeof global.showToast === 'function') global.showToast(res.message || 'Không thể xóa tài liệu.', 'warning');
                }
            } catch (err) {
                if (typeof global.showToast === 'function') global.showToast(err.message || 'Lỗi xóa tài liệu quy chế.', 'danger');
            }
        },

        async searchKnowledge() {
            const q = document.getElementById('aiRagSearchInput')?.value?.trim() || '';
            try {
                const res = await apiGet('/aiAssistant/knowledge?q=' + encodeURIComponent(q));
                if (res.success) this.renderKnowledgeDocs(res.docs || []);
            } catch (_) {}
        },

        async addKnowledgeDoc() {
            const title = document.getElementById('aiRagNewTitle')?.value?.trim() || '';
            const content = document.getElementById('aiRagNewContent')?.value?.trim() || '';
            const tags = document.getElementById('aiRagNewTags')?.value?.trim() || '';
            if (!title || !content) return;
            try {
                const res = await apiPost('/aiAssistant/knowledge', { action: 'add', title, content, tags });
                if (res.success) {
                    document.getElementById('aiRagNewTitle').value = '';
                    document.getElementById('aiRagNewContent').value = '';
                    document.getElementById('aiRagNewTags').value = '';
                    this.renderKnowledgeDocs(res.docs || []);
                    if (typeof global.showToast === 'function') global.showToast('Đã thêm tài liệu quy chế vào RAG.', 'success');
                }
            } catch (_) {}
        },

        renderMemories(memories) {
            const box = document.getElementById('aiMemoriesContainer');
            if (!box) return;
            if (!memories.length) {
                box.innerHTML = '<div class="text-muted small py-2">Chưa có ghi nhớ dài hạn nào.</div>';
                return;
            }
            box.innerHTML = memories.map((m) => `
                <div class="border rounded-3 p-2 bg-light d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <div class="font-monospace text-dark" style="font-size: 11px;">[${esc(m.scope_type)}] ${esc(m.mem_key)}</div>
                        <div class="text-muted" style="font-size: 12px;">${esc(m.mem_value)}</div>
                    </div>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0" data-mem-id="${esc(m.id)}" onclick="PolyMeeAiNative.deleteMemory(this.getAttribute('data-mem-id'))" title="Xóa ghi nhớ"><i class="bi bi-trash"></i></button>
                </div>
            `).join('');
        },

        async saveMemory() {
            const scope_type = document.getElementById('aiMemScopeSelect')?.value || 'user';
            const mem_key = document.getElementById('aiMemKeyInput')?.value?.trim() || '';
            const mem_value = document.getElementById('aiMemValInput')?.value?.trim() || '';
            if (!mem_key || !mem_value) return;
            try {
                const res = await apiPost('/aiAssistant/memory', { scope_type, mem_key, mem_value });
                if (res.success) {
                    document.getElementById('aiMemKeyInput').value = '';
                    document.getElementById('aiMemValInput').value = '';
                    this.renderMemories(res.memories || []);
                    if (typeof global.showToast === 'function') global.showToast('Đã lưu Persistent Memory.', 'success');
                }
            } catch (_) {}
        },

        async deleteMemory(id) {
            try {
                const res = await apiPost('/aiAssistant/memory', { action: 'delete', id });
                if (res.success) this.renderMemories(res.memories || []);
            } catch (_) {}
        }
    };

    global.PolyMeeAiNative = PolyMeeAiNative;
    document.addEventListener('DOMContentLoaded', () => PolyMeeAiNative.init());
})(window);
