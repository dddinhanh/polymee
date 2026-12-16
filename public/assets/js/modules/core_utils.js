/**
 * PolyMee Core Frontend Utilities (SSOT)
 * Shared XSS escaping, formatting, CSRF resolution, and JSON POST client
 */
(function (global) {
    'use strict';

    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, function (m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
        });
    }

    function formatMoney(num) {
        return Math.round(Number(num) || 0).toLocaleString('vi-VN') + ' đ';
    }

    function getCsrfToken() {
        return global.POLYMEE_CSRF_TOKEN || global.POLYMEE_WORKSPACE_DATA?.csrfToken || '';
    }

    async function apiPost(url, payload = {}) {
        const csrfToken = getCsrfToken();
        const bodyObj = (payload && typeof payload === 'object' && !(payload instanceof FormData))
            ? Object.assign({ csrf_token: csrfToken }, payload)
            : payload;

        const isFormData = bodyObj instanceof FormData;
        if (isFormData && !bodyObj.has('csrf_token') && csrfToken) {
            bodyObj.append('csrf_token', csrfToken);
        }

        const headers = {
            'X-Requested-With': 'XMLHttpRequest',
            ...(csrfToken ? { 'X-CSRF-Token': csrfToken } : {}),
            ...(!isFormData ? { 'Content-Type': 'application/json' } : {})
        };

        const res = await fetch(url, {
            method: 'POST',
            headers,
            body: isFormData ? bodyObj : JSON.stringify(bodyObj)
        });
        const rawText = await res.text();
        try {
            return JSON.parse(rawText);
        } catch (e) {
            return {
                success: false,
                message: 'Máy chủ trả về dữ liệu không phải JSON (HTTP ' + res.status + ').'
            };
        }
    }

    global.PolyMeeUtils = {
        escapeHtml,
        formatMoney,
        getCsrfToken,
        apiPost
    };

    if (typeof global.escapeHtmlSafe !== 'function') {
        global.escapeHtmlSafe = escapeHtml;
    }
})(window);
