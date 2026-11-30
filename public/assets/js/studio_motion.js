/**
 * PolyMee Studio Motion Engine
 * Odometer KPI roll, Studio Session Status Morph, Filter Transitions & Pill Toast
 */
(function () {
    const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    let toastTimer = null;

    window.showStudioPillToast = function (message) {
        const toast = document.getElementById('studioPillToast');
        if (!toast) return;
        toast.innerHTML = `<span class="studio-pill-toast-icon"><i class="bi bi-check-lg"></i></span><span>${message}</span>`;
        toast.classList.add('is-visible');
        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toast.classList.remove('is-visible');
        }, 2600);
    };

    window.animateStudioOdometers = function (scopeEl) {
        const root = scopeEl || document;
        const nodes = root.querySelectorAll('.studio-odometer');
        nodes.forEach((el) => {
            const rawTarget = (el.getAttribute('data-target') || el.textContent || '').trim();
            const match = rawTarget.match(/^([0-9]+(?:\.[0-9]+)?)(.*)$/);
            if (!match || prefersReduced) {
                el.textContent = rawTarget;
                return;
            }
            const endVal = parseFloat(match[1]);
            const suffix = match[2] || '';
            const isDecimal = match[1].includes('.');
            const duration = 680;
            const start = performance.now();

            function tick(now) {
                const p = Math.min(1, (now - start) / duration);
                const eased = 1 - Math.pow(1 - p, 3);
                const cur = endVal * eased;
                el.textContent = (isDecimal ? cur.toFixed(1) : Math.round(cur)) + suffix;
                if (p < 1) {
                    requestAnimationFrame(tick);
                } else {
                    el.textContent = rawTarget;
                }
            }
            requestAnimationFrame(tick);
        });
    };

    window.filterStudioSessions = function (statusFilter, btnEl) {
        document.querySelectorAll('.studio-filter-pill').forEach((b) => b.classList.remove('is-active'));
        if (btnEl) btnEl.classList.add('is-active');

        const cards = document.querySelectorAll('#studioSessionsGrid .studio-session-card');
        let visibleIdx = 0;
        cards.forEach((card) => {
            const st = card.getAttribute('data-status') || '';
            const match = statusFilter === 'all' || st === statusFilter;
            if (match) {
                card.style.display = 'flex';
                card.style.setProperty('--stagger-delay', (visibleIdx * 70) + 'ms');
                card.classList.remove('studio-stagger-in');
                void card.offsetWidth;
                card.classList.add('studio-stagger-in');
                visibleIdx++;
            } else {
                card.style.display = 'none';
            }
        });
    };

    window.toggleStudioSessionActive = function (event, cardEl, titleText) {
        event.stopPropagation();
        if (!cardEl) return;
        const isNowActive = !cardEl.classList.contains('is-active-orange');
        cardEl.classList.toggle('is-active-orange', isNowActive);
        cardEl.setAttribute('data-status', isNowActive ? 'in_progress' : 'scheduled');
        const label = cardEl.querySelector('.studio-status-label');
        if (label) {
            label.textContent = isNowActive ? 'Đang diễn ra' : 'Đã xếp lịch';
        }
        window.showStudioPillToast(`${titleText} → ${isNowActive ? 'Đang diễn ra' : 'Đã xếp lịch'}`);
    };

    document.addEventListener('DOMContentLoaded', function () {
        window.animateStudioOdometers(document);

        if (typeof window.navigateToPage === 'function') {
            const origNav = window.navigateToPage;
            window.navigateToPage = function (pageName) {
                const res = origNav.apply(this, arguments);
                if (pageName === 'overview-report') {
                    const panel = document.getElementById('panelOverviewReport');
                    if (panel) window.animateStudioOdometers(panel);
                }
                return res;
            };
        }
    });
})();
