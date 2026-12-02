<header class="admin-navbar">
    <div class="navbar-left">
        <button type="button" class="navbar-menu-toggle" id="sidebarToggleBtn" aria-label="Buka menu navigasi">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
        </button>

        <div class="navbar-brand-crumb">
            <span class="brand-oval-badge brand-oval-badge--sm">PM</span>
            <span class="crumb-muted">Portal Internal</span>
            <span class="crumb-sep">/</span>
            <span class="crumb-strong">CV Prasty Mandiri</span>
        </div>
    </div>

    <div class="navbar-right">
        <div class="navbar-status-pill">
            <span class="status-dot-green"></span>
            <span>Hari ini: Operasional Aktif</span>
        </div>

        <button type="button" class="navbar-icon-btn" title="Notifikasi" aria-label="Notifikasi">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
            </svg>
            <span class="notif-dot"></span>
        </button>

        <button type="button" class="navbar-icon-btn" title="Bantuan" aria-label="Bantuan">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </button>

        <div class="navbar-user-chip" title="{{ Auth::user()->name ?? 'Pengguna' }} ({{ ucfirst(Auth::user()->role ?? 'admin') }})">
            <div class="navbar-avatar">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            </div>
        </div>
    </div>
</header>
