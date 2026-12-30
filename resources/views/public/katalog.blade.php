@extends('layouts.public', ['footerVariant' => 'dark'])

@section('title', 'Katalog Produk & Material Kain — ' . ($company['name'] ?? 'CV Prasty Mandiri'))

@section('content')
@php
    $routeKontak = Route::has('public.kontak') ? route('public.kontak') : \App\Support\CompanyProfile::whatsappUrl();
    $kontakIsExternal = ! Route::has('public.kontak');
@endphp

<!-- ===== HERO KATALOG ===== -->
<section class="pub-page-hero">
    <div class="pub-container">
        <div class="pub-page-hero-top">
            <span class="pub-pill-eyebrow">&bull; KOLEKSI &amp; SPESIFIKASI TEKSTIL / STANDARD SPEC SHEET</span>
            <span class="pub-pill-eyebrow pub-pill-eyebrow--sage">GARANSI JAHITAN STANDAR INDUSTRI</span>
        </div>

        <div class="pub-page-hero-grid">
            <div>
                <p class="pub-section-kicker">INDUSTRIAL GARMENT CATALOG</p>
                <h1 class="pub-page-hero-title">
                    Katalog Produk &amp; <span class="pub-accent-indigo">Material Kain</span>
                </h1>
                <p class="pub-page-hero-desc">
                    Eksplorasi lini produksi garment pesanan khusus dan kurasi material tekstil berkualitas tinggi. Diformulasikan untuk kebutuhan operasional pabrik, instansi pemerintah, korporat, hingga utilitas lapangan.
                </p>
            </div>

            <div class="pub-stat-chip-card">
                <small>LAYANAN PENGADAAN B2B</small>
                <strong>Min. {{ $minOrderPcs ?? 12 }} Pcs</strong>
                <span>Made-to-Order &bull; QC 5 Divisi ({{ $company['address_short'] ?? 'Nanggulan, Kulon Progo' }})</span>
            </div>
        </div>

        <!-- Filter Kategori Dinamis dari KategoriProduk -->
        <div class="pub-filter-pills" role="navigation" aria-label="Filter kategori katalog">
            <a href="{{ route('public.katalog') }}" class="pub-filter-pill {{ ($selectedKategori ?? '') === '' ? 'is-active' : '' }}">
                Semua Seri
            </a>
            @foreach($kategoriList as $kat)
                <a
                    href="{{ route('public.katalog', ['kategori' => $kat->nama_kategori]) }}"
                    class="pub-filter-pill {{ ($selectedKategori ?? '') === $kat->nama_kategori ? 'is-active' : '' }}"
                >
                    {{ $kat->nama_kategori }}
                </a>
            @endforeach
            <a href="#material-kain" class="pub-filter-pill pub-filter-pill--indigo">
                Katalog Kain &darr;
            </a>
        </div>
    </div>
</section>

<!-- ===== TICKER ===== -->
<div class="pub-ticker" aria-hidden="true">
    <div class="pub-ticker-track">
        @for($loopIdx = 0; $loopIdx < 2; $loopIdx++)
            <div class="pub-ticker-item">
                <span>MADE-TO-ORDER B2B</span>
                <span class="pub-ticker-dot"></span>
                <span>DOUBLE STITCH JAHITAN RANTAI</span>
                <span class="pub-ticker-dot pub-ticker-dot--indigo"></span>
                <span>CUSTOM BORDIR KOMPUTER</span>
                <span class="pub-ticker-dot"></span>
                <span>MINIMAL ORDER {{ $minOrderPcs ?? 12 }} PCS</span>
                <span class="pub-ticker-dot pub-ticker-dot--indigo"></span>
            </div>
        @endfor
    </div>
</div>

<!-- ===== KATEGORI 01: DAFTAR LINI GARMENT (DINAMIS DARI DB) ===== -->
<section class="pub-section">
    <div class="pub-container">
        <div class="pub-split-head">
            <div>
                <p class="pub-section-kicker">KATEGORI 01 / PRODUK MANUFAKTUR</p>
                <h2 class="pub-section-title">Daftar Lini Garment</h2>
            </div>
            <p class="pub-split-head-note">
                Setiap produk diproduksi berdasarkan pesanan (made-to-order) menggunakan pola presisi tinggi demi mobilitas nyaman dan durabilitas jangka panjang.
            </p>
        </div>

        @if($produks->isEmpty())
            <div class="pub-empty-box">
                Belum ada produk publik pada kategori <strong>{{ $selectedKategori }}</strong>.
                <a href="{{ route('public.katalog') }}" class="pub-text-link">Tampilkan Semua Seri &rarr;</a>
            </div>
        @else
            <div class="pub-catalog-list">
                @foreach($produks as $idx => $item)
                    @php
                        $imgUrl = $item->foto_url ?: ($fallbackImages[$item->kode_produk] ?? $fallbackImages['default_produk']);
                        $waProdukUrl = \App\Support\CompanyProfile::whatsappUrl(
                            "Halo Tim CV Prasty Mandiri, saya ingin berkonsultasi mengenai produk {$item->nama_produk} ({$item->kode_produk}) untuk kebutuhan instansi/perusahaan kami."
                        );
                    @endphp
                    <article class="pub-catalog-row {{ $idx % 2 === 1 ? 'is-reversed' : '' }}">
                        <div class="pub-catalog-media">
                            <img src="{{ $imgUrl }}" alt="{{ $item->nama_produk }}" loading="lazy">
                            <div class="pub-catalog-media-bar">
                                <div>
                                    <small>{{ $item->kategori }}</small>
                                    <strong>{{ $item->label_seri ?: $item->nama_produk }}</strong>
                                </div>
                                @if($item->badge_unggulan)
                                    <span class="pub-catalog-badge">{{ $item->badge_unggulan }}</span>
                                @endif
                            </div>
                        </div>

                        <div>
                            <p class="pub-catalog-series">{{ $item->nomor_seri }} &mdash; {{ strtoupper($item->kategori) }}</p>
                            <h3 class="pub-catalog-name">{{ $item->nama_produk }}</h3>
                            <p class="pub-catalog-desc">{{ $item->deskripsi_spesifikasi }}</p>

                            <div class="pub-spec-list">
                                @if($item->rekomendasi_bahan)
                                    <div class="pub-spec-item">
                                        <span class="pub-spec-dot"></span>
                                        <div><strong>Rekomendasi Bahan:</strong> {{ $item->rekomendasi_bahan }}</div>
                                    </div>
                                @endif
                                @if($item->karakteristik_fisik)
                                    <div class="pub-spec-item">
                                        <span class="pub-spec-dot"></span>
                                        <div><strong>Karakteristik Fisik:</strong> {{ $item->karakteristik_fisik }}</div>
                                    </div>
                                @endif
                                @if($item->cocok_untuk)
                                    <div class="pub-spec-item">
                                        <span class="pub-spec-dot"></span>
                                        <div><strong>Aplikasi Lapangan:</strong> {{ $item->cocok_untuk }}</div>
                                    </div>
                                @endif
                                @if($item->opsi_kustomisasi)
                                    <div class="pub-spec-item">
                                        <span class="pub-spec-dot"></span>
                                        <div><strong>Opsi Kustomisasi:</strong> {{ $item->opsi_kustomisasi }}</div>
                                    </div>
                                @endif
                            </div>

                            <div class="pub-catalog-price-row">
                                <span>Estimasi Mulai: <strong>{{ $item->harga_formatted }}</strong> / pcs</span>
                                <span>&bull;</span>
                                <span>Min. Order: <strong>{{ $item->min_order_pcs }} pcs</strong></span>
                            </div>

                            <div class="pub-catalog-actions">
                                <a
                                    href="{{ route('public.kontak', ['kategori' => $item->kategori, 'produk' => $item->nama_produk]) }}#formulir-konsultasi"
                                    class="pub-btn pub-btn--dark pub-btn--sm"
                                >
                                    Minta Penawaran Model Ini &nearr;
                                </a>
                                <a href="{{ $waProdukUrl }}" target="_blank" rel="noopener" class="pub-btn pub-btn--white pub-btn--sm">
                                    Tanya via WhatsApp
                                </a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>

<!-- ===== MATRIKS KESESUAIAN PRODUK <-> MATERIAL KAIN (DINAMIS DARI DB) ===== -->
@if(! empty($matriksKesesuaian))
<section class="pub-section pub-section--dark">
    <div class="pub-container">
        <div class="pub-split-head">
            <div>
                <p class="pub-section-kicker pub-section-kicker--coral">&diams; PANDUAN REKOMENDASI BAHAN</p>
                <h2 class="pub-section-title">Matriks Kesesuaian Produk &harr; Material Kain</h2>
                <p class="pub-why-intro">
                    Ringkasan rekomendasi kain dari katalog aktif untuk membantu memilih material yang paling sesuai dengan kebutuhan operasional instansi Anda.
                </p>
            </div>
        </div>

        <div class="pub-matrix-grid">
            @foreach($matriksKesesuaian as $card)
                <article class="pub-matrix-card">
                    <div>
                        <span class="pub-matrix-kicker">{{ $card['kicker'] ?? 'GARMENT TARGET' }}</span>
                        <h3>{{ $card['target'] }}</h3>
                    </div>
                    <p>{{ $card['desc'] }}</p>
                    <div class="pub-matrix-rows">
                        @foreach($card['rows'] as $row)
                            <div class="pub-matrix-row">
                                <span>{{ $row['kain'] }}</span>
                                <span class="pub-matrix-tag pub-matrix-tag--{{ $row['tone'] }}">{{ $row['tag'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </article>
            @endforeach
        </div>

        <div class="pub-matrix-banner">
            <div>
                <strong class="pub-matrix-banner-title">Memiliki standar spesifikasi kain tersendiri?</strong>
                <span class="pub-matrix-banner-sub">Kami menerima permintaan kain khusus sesuai dokumen spesifikasi tender atau warna identitas instansi Anda.</span>
            </div>
            <a href="{{ $routeKontak }}" class="pub-btn pub-btn--white pub-btn--sm" @if($kontakIsExternal) target="_blank" rel="noopener" @endif>
                Kirim Spesifikasi Kain &rarr;
            </a>
        </div>
    </div>
</section>
@endif

<!-- ===== KATEGORI 02: RAGAM MATERIAL KAIN UNGGULAN (DINAMIS DARI DB) ===== -->
<section class="pub-section pub-section--warm" id="material-kain">
    <div class="pub-container">
        <div class="pub-split-head">
            <div>
                <p class="pub-section-kicker">KATEGORI 02 / DIREKTORI KAIN</p>
                <h2 class="pub-section-title">Ragam Material Kain Unggulan</h2>
            </div>
            <p class="pub-split-head-note">
                Setiap roll kain didatangkan dari pemasok tekstil resmi berstandar nasional dan diperiksa mutu seratnya sebelum masuk meja potong.
            </p>
        </div>

        <div class="pub-material-grid">
            @foreach($materials as $mat)
                @php
                    $matImg = $mat->foto_url ?: $fallbackImages['default_kain'];
                    $waSwatchUrl = \App\Support\CompanyProfile::whatsappUrl(
                        "Halo Tim CV Prasty Mandiri, saya ingin meminta referensi swatch bahan {$mat->nama_produk} ({$mat->kode_produk})."
                    );
                @endphp
                <article class="pub-material-card">
                    <div class="pub-swatch-circle">
                        <img src="{{ $matImg }}" alt="{{ $mat->nama_produk }}" loading="lazy">
                    </div>

                    <div class="pub-material-meta">
                        <span>{{ $mat->label_seri ?: 'MATERIAL GRADE A' }}</span>
                        <span>{{ $mat->badge_unggulan ?: $mat->kode_produk }}</span>
                    </div>

                    <h3>{{ $mat->nama_produk }}</h3>
                    <p class="pub-material-desc">{{ $mat->deskripsi_spesifikasi }}</p>

                    <div class="pub-material-specs">
                        @if($mat->cocok_untuk)
                            <div class="pub-material-spec-row">
                                <span>Rekomendasi Produk</span>
                                <strong>{{ \Illuminate\Support\Str::limit($mat->cocok_untuk, 36) }}</strong>
                            </div>
                        @endif
                        @if($mat->karakteristik_fisik)
                            <div class="pub-material-spec-row">
                                <span>Karakteristik</span>
                                <strong>{{ \Illuminate\Support\Str::limit($mat->karakteristik_fisik, 36) }}</strong>
                            </div>
                        @endif
                        <div class="pub-material-spec-row">
                            <span>Minimal Order</span>
                            <strong>{{ $mat->min_order_pcs }} Pcs</strong>
                        </div>
                    </div>

                    <a href="{{ $waSwatchUrl }}" target="_blank" rel="noopener" class="pub-btn pub-btn--white pub-btn--sm pub-btn--full">
                        Minta Swatch Bahan
                    </a>
                </article>
            @endforeach
        </div>
    </div>
</section>

<!-- ===== 4 STANDAR LAYANAN NYATA + DARK CTA ===== -->
<section class="pub-section">
    <div class="pub-container">
        <div class="pub-quality-4grid">
            <div class="pub-quality-item">
                <strong>Min. {{ $minOrderPcs ?? 12 }} Pcs</strong>
                <span>Minimal Order B2B</span>
                <small>Fleksibel mulai 1 lusin per model pakaian</small>
            </div>
            <div class="pub-quality-item">
                <strong>5 Divisi</strong>
                <span>Kontrol Produksi</span>
                <small>Cutting, Bordir, Jahit, Finishing &amp; Press</small>
            </div>
            <div class="pub-quality-item">
                <strong>5 Parameter</strong>
                <span>Ukur Antropometri</span>
                <small>Mendukung size matrix &amp; ukuran individu</small>
            </div>
            <div class="pub-quality-item">
                <strong>Real-Time</strong>
                <span>Lacak Status SPK</span>
                <small>Progres produksi dapat dipantau mandiri</small>
            </div>
        </div>

        <div class="pub-dark-cta-card pub-mt-lg">
            <div>
                <span class="pub-pill-eyebrow">PHYSICAL FABRIC SWATCH AVAILABLE</span>
                <h2 class="pub-dark-cta-title">Butuh Sampel Bahan Fisik atau Diskusi Pola Custom?</h2>
                <p class="pub-dark-cta-desc">
                    Tim kami siap membantu konsultasi swatch kain dan contoh jahitan presisi untuk persetujuan pengadaan instansi maupun perusahaan Anda.
                </p>
            </div>
            <div class="pub-light-cta-actions">
                <a href="{{ \App\Support\CompanyProfile::whatsappUrl('Halo Tim CV Prasty Mandiri, saya ingin meminta buku sampel / swatch kain fisik.') }}" target="_blank" rel="noopener" class="pub-btn pub-btn--indigo pub-btn--full">
                    MINTA BUKU SAMPEL KAIN &rarr;
                </a>
                <a href="{{ $routeKontak }}" class="pub-btn pub-btn--outline-dark pub-btn--full" @if($kontakIsExternal) target="_blank" rel="noopener" @endif>
                    Konsultasi Teknis
                </a>
            </div>
        </div>
    </div>
</section>
@endsection
