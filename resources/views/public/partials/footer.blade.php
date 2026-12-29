@php
    $isDark = ($footerVariant ?? 'light') === 'dark';
    $routeLacak = Route::has('public.lacak') ? route('public.lacak') : route('public.home') . '#lacak-order';
    $routeKontak = Route::has('public.kontak') ? route('public.kontak') : \App\Support\CompanyProfile::whatsappUrl();
    $kontakIsExternal = ! Route::has('public.kontak');
@endphp

<footer class="pub-footer {{ $isDark ? 'pub-footer--dark' : 'pub-footer--light' }}">
    <div class="pub-container">
        <div class="pub-footer-grid">
            <div class="pub-footer-brand-col">
                <a href="{{ route('public.home') }}" class="pub-brand">
                    <span class="pub-brand-oval {{ $isDark ? 'pub-brand-oval--light' : '' }}">PM</span>
                    <span class="pub-brand-text">
                        <strong>{{ strtoupper($company['name'] ?? 'CV PRASTY MANDIRI') }}</strong>
                        <small>{{ $company['tagline'] ?? 'TEXTILE & GARMENT MFG' }}</small>
                    </span>
                </a>
                <p class="pub-footer-desc">
                    {{ $company['description'] ?? 'Mitra manufaktur pakaian kerja, kemeja korporat, seragam pabrik, dan bordir komputer terstandarisasi untuk instansi pemerintah & perusahaan swasta.' }}
                </p>
                <p class="pub-footer-hours">
                    <span class="pub-dot-green"></span>
                    <span>Workshop Aktif: {{ $company['hours_summary'] ?? 'Senin – Sabtu (08.00 – 17.00 WIB)' }}</span>
                </p>
            </div>

            <div class="pub-footer-col">
                <h3 class="pub-footer-heading">LAYANAN GARMENT</h3>
                <ul class="pub-footer-list">
                    <li><a href="{{ route('public.katalog') }}">Seragam Pabrik &amp; Industri</a></li>
                    <li><a href="{{ route('public.katalog') }}">Kemeja Korporat &amp; PDH</a></li>
                    <li><a href="{{ route('public.katalog') }}">Wearpack &amp; Coverall Safety</a></li>
                    <li><a href="{{ route('public.katalog') }}">Jaket Bomber, Parka &amp; Rompi</a></li>
                    <li><a href="{{ route('public.katalog') }}">Polo Shirt &amp; Kaos Event</a></li>
                    <li><a href="{{ route('public.katalog') }}#material-kain">Direktori Material Kain</a></li>
                </ul>
            </div>

            <div class="pub-footer-col">
                <h3 class="pub-footer-heading">NAVIGASI</h3>
                <ul class="pub-footer-list">
                    <li><a href="{{ route('public.home') }}">Beranda</a></li>
                    <li><a href="{{ route('public.home') }}#alur-kerja">Alur Pemesanan</a></li>
                    <li><a href="{{ route('public.katalog') }}">Katalog Produk &amp; Bahan</a></li>
                    <li><a href="{{ route('public.portofolio') }}">Portofolio Hasil Produksi</a></li>
                    <li><a href="{{ $routeLacak }}">Lacak Status Pesanan</a></li>
                    <li><a href="{{ $routeKontak }}" @if($kontakIsExternal) target="_blank" rel="noopener" @endif>Hubungi Kami</a></li>
                </ul>
            </div>

            <div class="pub-footer-col">
                <h3 class="pub-footer-heading">KANTOR &amp; WORKSHOP</h3>
                <p class="pub-footer-address">
                    {{ $company['address_short'] ?? 'Nanggulan, Kulon Progo, D.I. Yogyakarta' }}
                </p>
                <div class="pub-footer-contacts">
                    <p>
                        <span>WhatsApp:</span>
                        <a href="{{ \App\Support\CompanyProfile::whatsappUrl() }}" target="_blank" rel="noopener">{{ $company['whatsapp_display'] ?? '+62 812-2700-1945' }}</a>
                    </p>
                    <p>
                        <span>Email:</span>
                        <a href="{{ \App\Support\CompanyProfile::mailtoUrl('Permintaan Penawaran Produksi Garment') }}">{{ $company['email'] ?? 'kontak@prastymandiri.com' }}</a>
                    </p>
                </div>
                <a href="{{ $routeKontak }}" class="pub-footer-rfq-btn" @if($kontakIsExternal) target="_blank" rel="noopener" @endif>
                    Minta Penawaran Formal &rarr;
                </a>
            </div>
        </div>

        <div class="pub-footer-bottom">
            <p>&copy; {{ date('Y') }} {{ $company['name'] ?? 'CV Prasty Mandiri' }} ({{ $company['tagline'] ?? 'Textile & Garment Mfg' }}). Hak cipta dilindungi.</p>
            <div class="pub-footer-bottom-links">
                <a href="{{ route('public.home') }}#alur-kerja">Standar Mutu QC</a>
                <a href="{{ route('public.katalog') }}">Min. Order 12 Pcs</a>
                <a href="{{ Auth::check() ? route('dashboard') : route('login') }}">{{ Auth::check() ? 'Dashboard Internal' : 'Portal Internal' }}</a>
            </div>
        </div>
    </div>
</footer>
