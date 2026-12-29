@extends('layouts.public', ['footerVariant' => 'light'])

@section('title', 'Portofolio Proyek B2B — ' . ($company['name'] ?? 'CV Prasty Mandiri'))

@section('content')
@php
    $routeKontak = Route::has('public.kontak') ? route('public.kontak') : \App\Support\CompanyProfile::whatsappUrl();
    $kontakIsExternal = ! Route::has('public.kontak');
    $waUrl = \App\Support\CompanyProfile::whatsappUrl('Halo Tim CV Prasty Mandiri, saya tertarik dengan portofolio produksi Anda dan ingin berkonsultasi untuk kebutuhan seragam instansi kami.');
@endphp

<!-- ===== HERO PORTOFOLIO ===== -->
<section class="pub-page-hero">
    <div class="pub-container">
        <div class="pub-page-hero-top">
            <span class="pub-pill-eyebrow">&bull; REKAM JEJAK PRODUKSI &amp; FABRIKASI GARMENT</span>
            <span class="pub-pill-eyebrow pub-pill-eyebrow--coral">&bull; STANDAR FABRIKASI TERSTANDARISASI</span>
        </div>

        <div class="pub-page-hero-grid">
            <div>
                <h1 class="pub-page-hero-title">
                    Portofolio Proyek <span class="pub-accent-indigo">Produksi Presisi</span> B2B.
                </h1>
                <p class="pub-page-hero-desc">
                    Dokumentasi hasil pengerjaan garment, seragam operasional industri, pakaian kerja teknis K3, dan kemeja korporat yang telah dipercayakan kepada {{ $company['name'] ?? 'CV Prasty Mandiri' }}.
                </p>
            </div>

            <div class="pub-stat-chip-card">
                <small>STANDAR PENGERJAAN</small>
                <strong>QC 5 Tahap Divisi</strong>
                <span>Cutting, Bordir, Jahit, Finishing &amp; Press terpantau</span>
            </div>
        </div>

        <div class="pub-pillar-3grid">
            <div class="pub-pillar-card">
                <strong>Standar Jahit Rantai &amp; Bar-Tack</strong>
                <p>Penguatan jahitan presisi pada titik regangan kritis seragam kerja dan saku lapangan.</p>
            </div>
            <div class="pub-pillar-card">
                <strong>Spesifikasi Material Teruji</strong>
                <p>Karakteristik kain disesuaikan dengan kondisi suhu &amp; medan operasional lapangan.</p>
            </div>
            <div class="pub-pillar-card">
                <strong>Akurasi Pola &amp; Pengukuran</strong>
                <p>Mendukung grading ukuran S hingga XXL maupun pengukuran tubuh individu 5 parameter.</p>
            </div>
        </div>

        <!-- Filter Kategori Portofolio -->
        <div class="pub-filter-pills" role="navigation" aria-label="Filter kategori portofolio">
            @foreach($categories as $key => $label)
                <a
                    href="{{ route('public.portofolio', $key === 'semua' ? [] : ['kategori' => $key]) }}"
                    class="pub-filter-pill {{ ($selectedFilter ?? 'semua') === $key ? 'is-active' : '' }}"
                >
                    {{ strtoupper($label) }}
                </a>
            @endforeach
        </div>
    </div>
</section>

<!-- ===== GRID 6 PROYEK UNGGULAN ===== -->
<section class="pub-section">
    <div class="pub-container">
        <p class="pub-section-kicker pub-mb-md">
            CONTOH SPESIFIKASI B2B &mdash; MENAMPILKAN {{ count($projects) }} PROYEK PILIHAN
        </p>

        <div class="pub-portfolio-grid">
            @foreach($projects as $prj)
                @php
                    $prjWaUrl = \App\Support\CompanyProfile::whatsappUrl(
                        "Halo Tim CV Prasty Mandiri, saya tertarik dengan portofolio \"{$prj['title']}\" berbahan {$prj['bahan']}."
                    );
                @endphp
                <article class="pub-portfolio-card">
                    <div class="pub-portfolio-media">
                        <img src="{{ $prj['image'] }}" alt="{{ $prj['title'] }}" loading="lazy">
                        <div class="pub-portfolio-badges">
                            <span class="pub-pbadge pub-pbadge--dark">{{ $prj['badge_top'] }}</span>
                            <span class="pub-pbadge pub-pbadge--{{ $prj['sector_tone'] }}">{{ $prj['badge_sector'] }}</span>
                        </div>
                    </div>

                    <div class="pub-portfolio-body">
                        <h3>{{ $prj['title'] }}</h3>
                        <div class="pub-portfolio-material">
                            Bahan: {{ $prj['bahan'] }}
                        </div>
                        <p class="pub-portfolio-copy">
                            <strong>Kebutuhan:</strong> {{ $prj['kebutuhan'] }}
                        </p>
                        <p class="pub-portfolio-copy">
                            <strong>Hasil:</strong> {{ $prj['hasil'] }}
                        </p>

                        <div class="pub-tag-row">
                            @foreach($prj['tags'] as $tag)
                                <span class="pub-tech-tag">{{ $tag }}</span>
                            @endforeach
                        </div>

                        <div class="pub-portfolio-foot">
                            <button
                                type="button"
                                class="pub-btn pub-btn--dark pub-btn--sm js-open-portfolio-modal"
                                data-title="{{ $prj['title'] }}"
                                data-image="{{ $prj['image'] }}"
                                data-sector="{{ $prj['badge_sector'] }}"
                                data-material="{{ $prj['bahan'] }}"
                                data-need="{{ $prj['kebutuhan'] }}"
                                data-result="{{ $prj['hasil'] }}"
                                data-wa-url="{{ $prjWaUrl }}"
                            >
                                LIHAT DETAIL PROYEK
                            </button>
                            <a href="{{ route('public.katalog') }}{{ $prj['kain_anchor'] }}" class="pub-text-link">
                                LIHAT BAHAN TERKAIT
                            </a>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>

<!-- ===== REKAM JEJAK PENGADAAN SELESAI (DINAMIS DARI DATABASE PESANAN) ===== -->
@if(! empty($completedOrders))
    <section class="pub-section pub-section--warm">
        <div class="pub-container">
            <div class="pub-split-head">
                <div>
                    <p class="pub-section-kicker">DATA TERVERIFIKASI SISTEM</p>
                    <h2 class="pub-section-title">Rekam Jejak Pengadaan Selesai</h2>
                </div>
                <p class="pub-split-head-note">
                    Ringkasan pengadaan seragam B2B yang telah rampung diproduksi dan diserahterimakan (identitas privat klien tetap dijaga kerahasiaannya).
                </p>
            </div>

            <div class="pub-trackrecord-grid">
                @foreach($completedOrders as $rec)
                    <article class="pub-trackrecord-card">
                        <div class="pub-trackrecord-top">
                            <span class="pub-trackrecord-sector">{{ $rec['sektor'] }}</span>
                            <span class="pub-trackrecord-status">{{ $rec['status_label'] }}</span>
                        </div>
                        <h4>{{ $rec['item_utama'] }}</h4>
                        <p class="pub-trackrecord-meta">Material: {{ $rec['bahan'] }} &bull; Wilayah {{ $rec['wilayah'] }}</p>
                        <div class="pub-trackrecord-foot">
                            <strong>{{ number_format($rec['total_qty'], 0, ',', '.') }} Pcs</strong>
                            <span>Periode {{ $rec['periode_selesai'] }}</span>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif

<!-- ===== METODOLOGI FABRIKASI (DARK 4 KOLOM) ===== -->
<section class="pub-section pub-section--dark">
    <div class="pub-container">
        <div class="pub-split-head">
            <div>
                <p class="pub-section-kicker pub-section-kicker--coral">&bull; METODOLOGI FABRIKASI GARMENT</p>
                <h2 class="pub-section-title">Dari Pola Presisi hingga Steam Pressing.</h2>
            </div>
            <p class="pub-why-intro">
                Setiap proyek portofolio melalui rangkaian verifikasi teknis ketat untuk menjamin konsistensi jahitan, daya tahan material, dan kesesuaian fitting.
            </p>
        </div>

        <div class="pub-method-4grid">
            <article class="pub-method-card">
                <span class="pub-method-num">01</span>
                <h3>Grading Pola &amp; Ukuran</h3>
                <p>Perancangan pola terstandar untuk size matrix S–XXL maupun pengukuran individu 5 parameter antropometri.</p>
                <div class="pub-method-foot">TAHAP DESAIN &amp; POLA</div>
            </article>
            <article class="pub-method-card">
                <span class="pub-method-num">02</span>
                <h3>Pemotongan &amp; Bordir</h3>
                <p>Penebaran kain berlapis sesuai arah serat dan aplikasi bordir komputer presisi tinggi pada logo serta identitas.</p>
                <div class="pub-method-foot">CUTTING &amp; EMBROIDERY</div>
            </article>
            <article class="pub-method-card">
                <span class="pub-method-num">03</span>
                <h3>Perakitan Jahit Spesialis</h3>
                <p>Dikerjakan penjahit berpengalaman dengan jahitan rantai ganda, obras rapi, dan bar-tack pengunci di titik beban.</p>
                <div class="pub-method-foot">ASSEMBLY &amp; SEWING</div>
            </article>
            <article class="pub-method-card">
                <span class="pub-method-num">04</span>
                <h3>Inspeksi Akhir (QC 100%)</h3>
                <p>Pembersihan benang, setrika uap, sortir ukuran per divisi/kelas, dan pengemasan higienis siap kirim.</p>
                <div class="pub-method-foot">FINAL QC &amp; DISPATCH</div>
            </article>
        </div>
    </div>
</section>

<!-- ===== LIGHT CTA CARD ===== -->
<section class="pub-section pub-section--warm">
    <div class="pub-container">
        <div class="pub-light-cta-card">
            <div>
                <p class="pub-section-kicker">PERMINTAAN SAMPEL &amp; PRODUKSI MASSAL</p>
                <h2 class="pub-section-title">Punya Kebutuhan Spesifik untuk Seragam Instansi Anda?</h2>
                <p class="pub-page-hero-desc">
                    Diskusikan model, pilihan material kain, kebutuhan bordir logo, dan estimasi waktu pengerjaan langsung bersama tim {{ $company['name'] ?? 'CV Prasty Mandiri' }}.
                </p>
            </div>

            <div class="pub-light-cta-actions">
                <a href="{{ $waUrl }}" target="_blank" rel="noopener" class="pub-btn pub-btn--dark pub-btn--full">
                    KONSULTASI VIA WHATSAPP
                </a>
                <a href="{{ $routeKontak }}" class="pub-btn pub-btn--white pub-btn--full" @if($kontakIsExternal) target="_blank" rel="noopener" @endif>
                    MINTA PENAWARAN RESMI (RFQ)
                </a>
            </div>
        </div>
    </div>
</section>

<!-- ===== MODAL DETAIL PROYEK PORTOFOLIO ===== -->
<div class="pub-modal-overlay" id="pubPortfolioModal" role="dialog" aria-modal="true" aria-labelledby="pubModalTitle">
    <div class="pub-modal-dialog">
        <div class="pub-modal-head">
            <h3 id="pubModalTitle">Detail Proyek</h3>
            <button type="button" class="pub-modal-close" data-close-pub-modal aria-label="Tutup detail">&times;</button>
        </div>
        <div class="pub-modal-body">
            <img src="" alt="" class="pub-modal-img" id="pubModalImg">
            <span class="pub-pill-eyebrow" id="pubModalSector">SEKTOR</span>
            <div class="pub-portfolio-material" id="pubModalMaterial">Bahan: -</div>
            <p class="pub-portfolio-copy"><strong>Kebutuhan Klien:</strong> <span id="pubModalNeed"></span></p>
            <p class="pub-portfolio-copy"><strong>Hasil Produksi:</strong> <span id="pubModalResult"></span></p>
        </div>
        <div class="pub-modal-foot">
            <button type="button" class="pub-btn pub-btn--white pub-btn--sm" data-close-pub-modal>Tutup</button>
            <a href="#" target="_blank" rel="noopener" class="pub-btn pub-btn--indigo pub-btn--sm" id="pubModalWaLink">
                Tanyakan Model Serupa via WA &nearr;
            </a>
        </div>
    </div>
</div>
@endsection
