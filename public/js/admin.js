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

    // Dropdown Submenu Sidebar (misal Katalog Produk -> Daftar Produk / Daftar Kategori)
    document.querySelectorAll('[data-sidebar-dropdown-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const group = btn.closest('[data-sidebar-dropdown]');
            if (!group) return;
            const isOpen = group.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    });
});
