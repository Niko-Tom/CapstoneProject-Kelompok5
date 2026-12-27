<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') - CV Prasty Mandiri</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    @stack('styles')
</head>
<body class="admin-body">

    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    @include('partials.sidebar')

    <div class="admin-main">
        @include('partials.navbar')

        <main class="admin-content">
            @if(session('success'))
                <div class="alert-banner alert-banner--success">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="alert-banner alert-banner--error">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <!-- Modal Informasi Akun & Sistem -->
    <div class="admin-modal-overlay" id="modalAccountInfo" role="dialog" aria-modal="true" aria-labelledby="accountInfoTitle">
        <div class="admin-modal-dialog">
            <div class="admin-modal-header">
                <div>
                    <h2 class="admin-modal-title" id="accountInfoTitle">Informasi Akun &amp; Sistem</h2>
                    <p class="admin-modal-subtitle">Detail sesi aktif pada SIM CV Prasty Mandiri</p>
                </div>
                <button type="button" class="admin-modal-close" data-close-account-modal aria-label="Tutup modal">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            <div class="admin-modal-body">
                <div class="account-info-grid">
                    <div class="account-info-item">
                        <span class="account-info-label">Nama Lengkap</span>
                        <strong class="account-info-val">{{ Auth::user()->name ?? '-' }}</strong>
                    </div>
                    <div class="account-info-item">
                        <span class="account-info-label">Nama Pengguna</span>
                        <strong class="account-info-val">{{ Auth::user()->username ?? '-' }}</strong>
                    </div>
                    <div class="account-info-item">
                        <span class="account-info-label">Email Terdaftar</span>
                        <strong class="account-info-val">{{ Auth::user()->email ?? '-' }}</strong>
                    </div>
                    <div class="account-info-item">
                        <span class="account-info-label">Peran Akses</span>
                        <strong class="account-info-val">{{ ucfirst(Auth::user()->role ?? 'admin') }}</strong>
                    </div>
                    <div class="account-info-item">
                        <span class="account-info-label">Zona Waktu</span>
                        <strong class="account-info-val">{{ config('app.timezone', 'Asia/Jakarta') }} (WIB)</strong>
                    </div>
                    <div class="account-info-item">
                        <span class="account-info-label">Tanggal Sistem</span>
                        <strong class="account-info-val">{{ now()->translatedFormat('l, d F Y') }}</strong>
                    </div>
                </div>
            </div>
            <div class="admin-modal-footer">
                <button type="button" class="admin-modal-btn-close" data-close-account-modal>Tutup</button>
            </div>
        </div>
    </div>

    <script src="{{ asset('js/admin.js') }}"></script>
    @stack('scripts')
</body>
</html>
