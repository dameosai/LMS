/* DameosAI LMS - Application JavaScript */
(function () {
    'use strict';

    // Mobile sidebar toggle
    const sidebar = document.querySelector('[data-sidebar]');
    const backdrop = document.querySelector('[data-sidebar-backdrop]');
    const toggleBtn = document.querySelector('[data-sidebar-toggle]');

    function setSidebar(open) {
        if (!sidebar || !backdrop) return;
        sidebar.classList.toggle('open', open);
        backdrop.classList.toggle('open', open);
        if (toggleBtn) toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            setSidebar(!sidebar.classList.contains('open'));
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', function () {
            setSidebar(false);
        });
    }

    // Dropdown menus
    document.querySelectorAll('[data-dropdown-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            const parent = btn.closest('.dropdown');
            document.querySelectorAll('.dropdown.open').forEach(function (d) {
                if (d !== parent) d.classList.remove('open');
            });
            if (parent) parent.classList.toggle('open');
        });
    });

    document.addEventListener('click', function () {
        document.querySelectorAll('.dropdown.open').forEach(function (d) {
            d.classList.remove('open');
        });
    });

    // Confirmation prompts for destructive forms/buttons
    document.querySelectorAll('[data-confirm]').forEach(function (el) {
        el.addEventListener('click', function (e) {
            const msg = el.getAttribute('data-confirm') || 'Are you sure you want to continue?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    // Quiz countdown timer
    document.querySelectorAll('[data-quiz-timer]').forEach(function (timerEl) {
        let seconds = parseInt(timerEl.getAttribute('data-quiz-timer'), 10);
        if (isNaN(seconds) || seconds <= 0) return;
        const form = timerEl.closest('form');

        function render() {
            const m = Math.floor(seconds / 60);
            const s = seconds % 60;
            timerEl.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        }
        render();

        const interval = window.setInterval(function () {
            seconds -= 1;
            if (seconds <= 0) {
                window.clearInterval(interval);
                timerEl.textContent = '00:00';
                if (form) form.submit();
                return;
            }
            render();
        }, 1000);
    });
})();
