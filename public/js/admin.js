document.addEventListener('DOMContentLoaded', function () {
    const body = document.body;
    const sidebar = document.getElementById('adminSidebar');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const backdrop = document.getElementById('sidebarBackdrop');
    const storageKey = 'pm_sidebar_collapsed';
    const mobileQuery = window.matchMedia('(max-width: 860px)');

    // Pulihkan status collapse sidebar khusus layar desktop
    if (!mobileQuery.matches && localStorage.getItem(storageKey) === '1') {
        body.classList.add('sidebar-collapsed');
    }

    function closeMobileSidebar() {
        if (sidebar) sidebar.classList.remove('is-open');
        if (backdrop) backdrop.classList.remove('is-visible');
    }

    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function () {
            if (mobileQuery.matches) {
                sidebar.classList.toggle('is-open');
                if (backdrop) backdrop.classList.toggle('is-visible');
            } else {
                const isCollapsed = body.classList.toggle('sidebar-collapsed');
                localStorage.setItem(storageKey, isCollapsed ? '1' : '0');
            }
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', closeMobileSidebar);
    }

    mobileQuery.addEventListener('change', function (event) {
        if (!event.matches) {
            closeMobileSidebar();
        }
    });

    // Dropdown Submenu Sidebar (Katalog Produk -> Daftar Produk / Daftar Kategori)
    document.querySelectorAll('[data-sidebar-dropdown-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const group = btn.closest('[data-sidebar-dropdown]');
            if (!group) return;
            const isOpen = group.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    });

    // Auto-submit filter tanggal & divisi produksi di Dashboard
    const dashboardFilterForm = document.getElementById('dashboardProdFilterForm');
    if (dashboardFilterForm) {
        dashboardFilterForm.querySelectorAll('.js-dash-auto-submit').forEach(function (el) {
            el.addEventListener('change', function () {
                dashboardFilterForm.submit();
            });
        });
    }

    // Popover Navbar (Notifikasi Operasional & Panduan Alur Kerja)
    const popoverToggles = Array.from(document.querySelectorAll('[data-popover-toggle]'));

    function closeAllPopovers(exceptId) {
        popoverToggles.forEach(function (btn) {
            const targetId = btn.getAttribute('data-popover-toggle');
            const panel = targetId ? document.getElementById(targetId) : null;
            if (!panel || targetId === exceptId) return;
            panel.classList.remove('is-open');
            btn.setAttribute('aria-expanded', 'false');
        });
    }

    popoverToggles.forEach(function (btn) {
        btn.addEventListener('click', function (event) {
            event.stopPropagation();
            const targetId = btn.getAttribute('data-popover-toggle');
            const panel = targetId ? document.getElementById(targetId) : null;
            if (!panel) return;

            const willOpen = !panel.classList.contains('is-open');
            closeAllPopovers(willOpen ? targetId : null);
            panel.classList.toggle('is-open', willOpen);
            btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
        });
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('[data-navbar-popover]')) {
            closeAllPopovers(null);
        }
    });

    // Modal Informasi Akun & Sistem
    const accountModal = document.getElementById('modalAccountInfo');

    function openAccountModal() {
        if (!accountModal) return;
        closeAllPopovers(null);
        accountModal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    function closeAccountModal() {
        if (!accountModal) return;
        accountModal.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('[data-open-account-modal]').forEach(function (btn) {
        btn.addEventListener('click', openAccountModal);
    });

    document.querySelectorAll('[data-close-account-modal]').forEach(function (btn) {
        btn.addEventListener('click', closeAccountModal);
    });

    if (accountModal) {
        accountModal.addEventListener('click', function (event) {
            if (event.target === accountModal) {
                closeAccountModal();
            }
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeAllPopovers(null);
            closeAccountModal();
            closeAllCalendars(null);
        }
    });

    // ===== Komponen Kalender Interaktif (Dashboard & Produksi) =====
    const calendarWraps = Array.from(document.querySelectorAll('[data-pm-calendar]'));
    const monthNamesId = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    function pad2(num) {
        return String(num).padStart(2, '0');
    }

    function toIsoDate(year, monthIndex, day) {
        return year + '-' + pad2(monthIndex + 1) + '-' + pad2(day);
    }

    function parseIsoDate(str) {
        if (!str || !/^\d{4}-\d{2}-\d{2}$/.test(str)) return null;
        const parts = str.split('-').map(Number);
        return { year: parts[0], month: parts[1] - 1, day: parts[2] };
    }

    function closeAllCalendars(exceptWrap) {
        calendarWraps.forEach(function (wrap) {
            if (wrap === exceptWrap) return;
            wrap.classList.remove('is-open');
            const trigger = wrap.querySelector('[data-cal-trigger]');
            if (trigger) trigger.setAttribute('aria-expanded', 'false');
        });
    }

    calendarWraps.forEach(function (wrap) {
        const trigger = wrap.querySelector('[data-cal-trigger]');
        const popover = wrap.querySelector('[data-cal-popover]');
        const gridEl = wrap.querySelector('[data-cal-grid]');
        const monthSel = wrap.querySelector('[data-cal-month-select]');
        const yearSel = wrap.querySelector('[data-cal-year-select]');
        const prevMonthBtn = wrap.querySelector('[data-cal-prev-month]');
        const nextMonthBtn = wrap.querySelector('[data-cal-next-month]');
        const formId = wrap.getAttribute('data-form-id') || '';
        const inputId = wrap.getAttribute('data-input-id') || '';
        const selectedDateStr = wrap.getAttribute('data-selected-date') || '';
        const todayStr = wrap.getAttribute('data-today-date') || '';

        let activeDateSet = new Set();
        try {
            const parsedDates = JSON.parse(wrap.getAttribute('data-active-dates') || '[]');
            if (Array.isArray(parsedDates)) {
                activeDateSet = new Set(parsedDates);
            }
        } catch (err) {}

        const initial = parseIsoDate(selectedDateStr) || parseIsoDate(todayStr) || {
            year: new Date().getFullYear(),
            month: new Date().getMonth(),
            day: new Date().getDate(),
        };

        let viewYear = initial.year;
        let viewMonth = initial.month;

        if (monthSel) {
            monthSel.innerHTML = '';
            monthNamesId.forEach(function (name, idx) {
                const opt = document.createElement('option');
                opt.value = String(idx);
                opt.textContent = name;
                monthSel.appendChild(opt);
            });
        }

        if (yearSel) {
            const baseYear = initial.year;
            yearSel.innerHTML = '';
            for (let y = baseYear - 3; y <= baseYear + 2; y++) {
                const opt = document.createElement('option');
                opt.value = String(y);
                opt.textContent = String(y);
                yearSel.appendChild(opt);
            }
        }

        function selectAndSubmitDate(isoDate) {
            const inputEl = inputId ? document.getElementById(inputId) : null;
            const formEl = formId ? document.getElementById(formId) : null;
            if (inputEl && formEl) {
                inputEl.value = isoDate;
                formEl.submit();
            }
        }

        function renderGrid() {
            if (!gridEl) return;
            if (monthSel) monthSel.value = String(viewMonth);
            if (yearSel) {
                const hasYear = Array.from(yearSel.options).some(function (o) { return Number(o.value) === viewYear; });
                if (!hasYear) {
                    const opt = document.createElement('option');
                    opt.value = String(viewYear);
                    opt.textContent = String(viewYear);
                    yearSel.appendChild(opt);
                }
                yearSel.value = String(viewYear);
            }

            gridEl.innerHTML = '';

            // Minggu dimulai dari Senin (0 = Sen ... 6 = Min)
            const firstOfMonth = new Date(viewYear, viewMonth, 1);
            const startOffset = (firstOfMonth.getDay() + 6) % 7;
            const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
            const daysInPrevMonth = new Date(viewYear, viewMonth, 0).getDate();

            const totalCells = Math.ceil((startOffset + daysInMonth) / 7) * 7;

            for (let i = 0; i < totalCells; i++) {
                let cellYear = viewYear;
                let cellMonth = viewMonth;
                let cellDay = 0;
                let isOutside = false;

                if (i < startOffset) {
                    isOutside = true;
                    cellDay = daysInPrevMonth - startOffset + i + 1;
                    cellMonth = viewMonth - 1;
                    if (cellMonth < 0) {
                        cellMonth = 11;
                        cellYear -= 1;
                    }
                } else if (i >= startOffset + daysInMonth) {
                    isOutside = true;
                    cellDay = i - (startOffset + daysInMonth) + 1;
                    cellMonth = viewMonth + 1;
                    if (cellMonth > 11) {
                        cellMonth = 0;
                        cellYear += 1;
                    }
                } else {
                    cellDay = i - startOffset + 1;
                }

                const iso = toIsoDate(cellYear, cellMonth, cellDay);
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'pm-cal-day';
                if (isOutside) btn.classList.add('is-outside');
                if (iso === todayStr) btn.classList.add('is-today');
                if (iso === selectedDateStr) btn.classList.add('is-selected');

                const numSpan = document.createElement('span');
                numSpan.textContent = String(cellDay);
                btn.appendChild(numSpan);

                if (activeDateSet.has(iso)) {
                    const dot = document.createElement('span');
                    dot.className = 'pm-cal-day-dot';
                    btn.appendChild(dot);
                    btn.title = 'Ada catatan produksi pada ' + cellDay + ' ' + monthNamesId[cellMonth] + ' ' + cellYear;
                }

                btn.addEventListener('click', function () {
                    selectAndSubmitDate(iso);
                });

                gridEl.appendChild(btn);
            }
        }

        if (trigger) {
            trigger.addEventListener('click', function (event) {
                event.stopPropagation();
                closeAllPopovers(null);
                const willOpen = !wrap.classList.contains('is-open');
                closeAllCalendars(willOpen ? wrap : null);
                if (willOpen) {
                    renderGrid();
                }
                wrap.classList.toggle('is-open', willOpen);
                trigger.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            });
        }

        if (popover) {
            popover.addEventListener('click', function (event) {
                event.stopPropagation();
            });
        }

        if (prevMonthBtn) {
            prevMonthBtn.addEventListener('click', function () {
                viewMonth -= 1;
                if (viewMonth < 0) {
                    viewMonth = 11;
                    viewYear -= 1;
                }
                renderGrid();
            });
        }

        if (nextMonthBtn) {
            nextMonthBtn.addEventListener('click', function () {
                viewMonth += 1;
                if (viewMonth > 11) {
                    viewMonth = 0;
                    viewYear += 1;
                }
                renderGrid();
            });
        }

        if (monthSel) {
            monthSel.addEventListener('change', function () {
                viewMonth = parseInt(monthSel.value, 10) || 0;
                renderGrid();
            });
        }

        if (yearSel) {
            yearSel.addEventListener('change', function () {
                viewYear = parseInt(yearSel.value, 10) || viewYear;
                renderGrid();
            });
        }

        wrap.querySelectorAll('[data-cal-quick-date]').forEach(function (qBtn) {
            qBtn.addEventListener('click', function () {
                const targetIso = qBtn.getAttribute('data-cal-quick-date');
                if (targetIso) selectAndSubmitDate(targetIso);
            });
        });
    });

    document.addEventListener('click', function (event) {
        if (!event.target.closest('[data-pm-calendar]')) {
            closeAllCalendars(null);
        }
    });

    // Global auto-submit untuk dropdown filter berkelas .js-auto-submit
    document.querySelectorAll('.js-auto-submit').forEach(function (el) {
        if (el.dataset.autoSubmitBound === '1') return;
        el.dataset.autoSubmitBound = '1';
        el.addEventListener('change', function () {
            const form = el.closest('form');
            if (form) form.submit();
        });
    });
});
