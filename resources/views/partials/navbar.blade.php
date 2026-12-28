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
            <span>{{ now()->translatedFormat('l, d M Y') }}</span>
        </div>

        <!-- Dropdown Notifikasi Operasional -->
        <div class="navbar-popover-wrap" data-navbar-popover>
            <button
                type="button"
                class="navbar-icon-btn"
                id="btnNavbarNotif"
                title="Notifikasi Operasional"
                aria-label="Notifikasi Operasional"
                aria-expanded="false"
                data-popover-toggle="navbarNotifDropdown"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                </svg>
                @if(($navbarNotifCount ?? 0) > 0)
                    <span class="notif-count-badge">{{ $navbarNotifCount > 9 ? '9+' : $navbarNotifCount }}</span>
                @endif
            </button>

            <div class="navbar-popover" id="navbarNotifDropdown" role="region" aria-label="Daftar notifikasi">
                <div class="popover-head">
                    <div>
                        <h3 class="popover-title">Notifikasi Operasional</h3>
                        <p class="popover-sub">Tenggat SPK &amp; target produksi berjalan</p>
                    </div>
                    <span class="popover-pill">{{ $navbarNotifCount ?? 0 }}</span>
                </div>

                @if(! empty($navbarNotifications))
                    <div class="popover-list">
                        @foreach($navbarNotifications as $notif)
                            <a href="{{ $notif['url'] }}" class="popover-item">
                                <span class="popover-tone-dot popover-tone-dot--{{ $notif['tone'] }}"></span>
                                <div class="popover-item-body">
                                    <p class="popover-item-title">{{ $notif['title'] }}</p>
                                    <p class="popover-item-sub">{{ $notif['subtitle'] }}</p>
                                </div>
                                <span class="popover-item-badge popover-item-badge--{{ $notif['tone'] }}">{{ $notif['badge'] }}</span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="popover-empty">
                        Semua operasional aman. Tidak ada tenggat mendesak atau target tertunda hari ini.
                    </div>
                @endif
            </div>
        </div>

        <!-- Dropdown Bantuan Alur Kerja -->
        <div class="navbar-popover-wrap" data-navbar-popover>
            <button
                type="button"
                class="navbar-icon-btn"
                id="btnNavbarHelp"
                title="Panduan Singkat Sistem"
                aria-label="Panduan Singkat Sistem"
                aria-expanded="false"
                data-popover-toggle="navbarHelpDropdown"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </button>

            <div class="navbar-popover navbar-popover--help" id="navbarHelpDropdown" role="region" aria-label="Panduan alur kerja">
                <div class="popover-head">
                    <div>
                        <h3 class="popover-title">Panduan Alur Kerja SIM</h3>
                        <p class="popover-sub">Urutan operasional konveksi CV Prasty Mandiri</p>
                    </div>
                </div>

                <div class="help-step-list">
                    <a href="{{ route('pelanggan.index') }}" class="help-step-item">
                        <span class="help-step-num">1</span>
                        <div>
                            <strong>Pelanggan / Instansi</strong>
                            <p>Daftarkan instansi pemesan &amp; kontak PIC.</p>
                        </div>
                    </a>
                    <a href="{{ route('kategori-produk.index') }}" class="help-step-item">
                        <span class="help-step-num">2</span>
                        <div>
                            <strong>Kategori &amp; Katalog Produk</strong>
                            <p>Atur kategori dinamis serta katalog busana/kain.</p>
                        </div>
                    </a>
                    <a href="{{ route('pesanan.index') }}" class="help-step-item">
                        <span class="help-step-num">3</span>
                        <div>
                            <strong>Pesanan B2B Multi-Item</strong>
                            <p>Buat pesanan instansi (min. 12 pcs) &amp; tarif borongan.</p>
                        </div>
                    </a>
                    <a href="{{ route('pengukuran.index') }}" class="help-step-item">
                        <span class="help-step-num">4</span>
                        <div>
                            <strong>Data Pengukuran Tubuh</strong>
                            <p>Input atau import Excel 5 parameter ukuran pemakai.</p>
                        </div>
                    </a>
                    <a href="{{ route('target-produksi.index') }}" class="help-step-item">
                        <span class="help-step-num">5</span>
                        <div>
                            <strong>Target &amp; Hasil Produksi Harian</strong>
                            <p>Bagikan target per divisi &amp; catat realisasi harian.</p>
                        </div>
                    </a>
                    <a href="{{ route('penggajian.index') }}" class="help-step-item">
                        <span class="help-step-num">6</span>
                        <div>
                            <strong>Penggajian &amp; Slip Gaji Borongan</strong>
                            <p>Hitung upah pokok + bonus lembur &amp; cetak slip PDF.</p>
                        </div>
                    </a>
                    <a href="{{ route('laporan.index') }}" class="help-step-item">
                        <span class="help-step-num">7</span>
                        <div>
                            <strong>Laporan Operasional &amp; Ekspor</strong>
                            <p>Rekap produksi, SPK, gaji &amp; unduh Excel (.xlsx) / PDF.</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        <button
            type="button"
            class="navbar-user-chip"
            title="Informasi Akun ({{ Auth::user()->name ?? 'Pengguna' }})"
            aria-label="Informasi Akun"
            data-open-account-modal
        >
            <div class="navbar-avatar">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            </div>
        </button>
    </div>
</header>
