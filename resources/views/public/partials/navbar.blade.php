@php
    $routeLacak = Route::has('public.lacak') ? route('public.lacak') : route('public.home') . '#lacak-order';
    $routeKontak = Route::has('public.kontak') ? route('public.kontak') : \App\Support\CompanyProfile::whatsappUrl();
    $kontakIsExternal = ! Route::has('public.kontak');
    $portalUrl = Auth::check() ? route('dashboard') : route('login');
    $portalLabel = Auth::check() ? 'Buka Dashboard Internal' : 'Masuk Portal Admin';
@endphp

<header class="pub-header" id="pubHeader">
    <div class="pub-container pub-nav-wrap">
        <a href="{{ route('public.home') }}" class="pub-brand" aria-label="{{ $company['name'] ?? 'CV Prasty Mandiri' }} — Beranda">
            <span class="pub-brand-oval">PM</span>
            <span class="pub-brand-text">
                <strong>{{ strtoupper($company['name'] ?? 'CV PRASTY MANDIRI') }}</strong>
                <small>{{ $company['tagline'] ?? 'TEXTILE & GARMENT MFG' }}</small>
            </span>
        </a>

        <nav class="pub-nav-links" aria-label="Navigasi utama">
            <a href="{{ route('public.home') }}" class="pub-nav-link {{ request()->routeIs('public.home') ? 'is-active' : '' }}">Beranda</a>
            <a href="{{ route('public.katalog') }}" class="pub-nav-link {{ request()->routeIs('public.katalog') ? 'is-active' : '' }}">Katalog</a>
            <a href="{{ route('public.portofolio') }}" class="pub-nav-link {{ request()->routeIs('public.portofolio') ? 'is-active' : '' }}">Portofolio</a>
            <a href="{{ $routeLacak }}" class="pub-nav-link {{ request()->routeIs('public.lacak') ? 'is-active' : '' }}">Lacak Pesanan</a>
        </nav>

        <div class="pub-nav-actions">
            <a
                href="{{ $routeKontak }}"
                class="pub-btn-nav-cta {{ request()->routeIs('public.kontak') ? 'is-outline-active' : '' }}"
                @if($kontakIsExternal) target="_blank" rel="noopener" @endif
            >
                HUBUNGI KAMI
            </a>

            <a href="{{ $portalUrl }}" class="pub-user-btn" title="{{ $portalLabel }}" aria-label="{{ $portalLabel }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                </svg>
            </a>

            <button
                type="button"
                class="pub-mobile-toggle"
                id="pubMobileMenuBtn"
                aria-label="Buka menu navigasi"
                aria-expanded="false"
                aria-controls="pubMobileDrawer"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
        </div>
    </div>

    <!-- Drawer Navigasi Mobile -->
    <div class="pub-mobile-backdrop" id="pubMobileBackdrop"></div>
    <div class="pub-mobile-drawer" id="pubMobileDrawer" aria-hidden="true">
        <div class="pub-mobile-drawer-head">
            <span class="pub-brand-oval">PM</span>
            <strong>{{ $company['name'] ?? 'CV Prasty Mandiri' }}</strong>
            <button type="button" class="pub-mobile-close" id="pubMobileCloseBtn" aria-label="Tutup menu">&times;</button>
        </div>
        <nav class="pub-mobile-nav">
            <a href="{{ route('public.home') }}" class="pub-mobile-link {{ request()->routeIs('public.home') ? 'is-active' : '' }}">Beranda</a>
            <a href="{{ route('public.katalog') }}" class="pub-mobile-link {{ request()->routeIs('public.katalog') ? 'is-active' : '' }}">Katalog Produk &amp; Kain</a>
            <a href="{{ route('public.portofolio') }}" class="pub-mobile-link {{ request()->routeIs('public.portofolio') ? 'is-active' : '' }}">Portofolio Proyek B2B</a>
            <a href="{{ $routeLacak }}" class="pub-mobile-link {{ request()->routeIs('public.lacak') ? 'is-active' : '' }}">Lacak Status Pesanan</a>
            <a href="{{ $routeKontak }}" class="pub-mobile-link {{ request()->routeIs('public.kontak') ? 'is-active' : '' }}" @if($kontakIsExternal) target="_blank" rel="noopener" @endif>Hubungi Kami</a>
        </nav>
        <div class="pub-mobile-drawer-foot">
            <a href="{{ $portalUrl }}" class="pub-btn pub-btn--indigo pub-btn--full">{{ $portalLabel }}</a>
        </div>
    </div>
</header>
