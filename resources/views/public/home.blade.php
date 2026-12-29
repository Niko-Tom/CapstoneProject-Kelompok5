@extends('layouts.public', ['footerVariant' => 'light'])

@section('title', ($company['name'] ?? 'CV Prasty Mandiri') . ' — Manufaktur Seragam & Garment B2B')

@section('content')
@php
    $routeLacak = Route::has('public.lacak') ? route('public.lacak') : route('public.home') . '#lacak-order';
    $routeKontak = Route::has('public.kontak') ? route('public.kontak') : \App\Support\CompanyProfile::whatsappUrl();
    $kontakIsExternal = ! Route::has('public.kontak');
    $waSalesUrl = \App\Support\CompanyProfile::whatsappUrl('Halo Tim Sales CV Prasty Mandiri, saya ingin berkonsultasi dan meminta estimasi harga produksi seragam B2B.');
@endphp

<!-- ===== HERO SECTION ===== -->
<section class="pub-hero">
    <div class="pub-container pub-hero-grid">
        <div>
            <span class="pub-pill-eyebrow">
                &bull; PABRIK KONVEKSI &amp; GARMENT B2B
            </span>

            <h1 class="pub-hero-title">
                Clothing Manufacturer
                <span>For Your Brand</span>
            </h1>

            <p class="pub-hero-desc">
                Solusi manufaktur pakaian kerja, seragam pabrik, kemeja korporat, wearpack K3, dan busana custom presisi tinggi. Didukung 5 lini produksi terstandar dan tim berpengalaman di Kulon Progo, D.I. Yogyakarta.
            </p>

            <div class="pub-hero-cta">
                <a href="{{ $waSalesUrl }}" target="_blank" rel="noopener" class="pub-btn pub-btn--dark">
                    KONSULTASI SEKARANG
                </a>
                <a href="{{ route('public.katalog') }}" class="pub-btn pub-btn--white">
                    LIHAT KATALOG
                </a>
            </div>

            <div class="pub-hero-stats">
                <div class="pub-hero-stat">
                    <strong>Min. {{ $minOrderPcs ?? 12 }} Pcs</strong>
                    <span>Fleksibel B2B mulai 1 lusin per item</span>
                </div>
                <div class="pub-hero-stat">
                    <strong>5 Divisi QC</strong>
                    <span>Cutting, Bordir, Jahit, Finishing &amp; Press</span>
                </div>
                <div class="pub-hero-stat">
                    <strong>B2B &amp; B2G</strong>
                    <span>Mitra pengadaan instansi &amp; korporat</span>
                </div>
            </div>
        </div>

        <div class="pub-hero-visual">
            <a href="{{ route('public.portofolio') }}" class="pub-hero-badge-circle" aria-label="Lihat Portofolio Kami">
                <span>SEE OUR<br>PORTFOLIO<br>&nearr;</span>
            </a>

            <div class="pub-arch-frame">
                <img src="{{ asset('images/public/hero-embroidery.jpg') }}" alt="Mesin bordir komputer industri CV Prasty Mandiri">
            </div>

            <div class="pub-hero-floating-card">
                <img src="{{ asset('images/public/portfolio-kemeja.jpg') }}" alt="Detail jahitan presisi kemeja korporat">
                <div class="pub-hero-floating-caption">CUSTOM PRECISION CUT</div>
            </div>
        </div>
    </div>
</section>

<!-- ===== MARQUEE TICKER ===== -->
<div class="pub-ticker" aria-hidden="true">
    <div class="pub-ticker-track">
        @for($loopIdx = 0; $loopIdx < 2; $loopIdx++)
            <div class="pub-ticker-item">
                <span>CLOTHING MANUFACTURER</span>
                <span class="pub-ticker-dot"></span>
                <span>CUSTOM PRODUCTION</span>
                <span class="pub-ticker-dot pub-ticker-dot--indigo"></span>
                <span>STRICT QUALITY CONTROL</span>
                <span class="pub-ticker-dot"></span>
                <span>GARMENT PRODUCTION</span>
                <span class="pub-ticker-dot pub-ticker-dot--indigo"></span>
                <span>B2B &amp; INSTANSI PARTNER</span>
                <span class="pub-ticker-dot"></span>
            </div>
        @endfor
    </div>
</div>

<!-- ===== WHAT WE PROVIDE (DINAMIS DARI KATALOG PRODUK) ===== -->
<section class="pub-section">
    <div class="pub-container">
        <div class="pub-center-head">
            <span class="pub-pill-eyebrow pub-pill-eyebrow--sage">SPESIALISASI PRODUKSI</span>
            <h2 class="pub-section-title">What We Provide</h2>
            <p class="pub-section-sub">
                Kami memproduksi beragam kategori busana kerja, seragam instansi, dan pakaian teknis berstandar jahitan rapi dengan fleksibilitas material kain.
            </p>
        </div>

        <div class="pub-oval-grid">
            @foreach($produkUnggulan as $item)
                @php
                    $imgUrl = $item->foto_url ?: ($fallbackImages[$item->kode_produk] ?? $fallbackImages['default_produk']);
                @endphp
                <a href="{{ route('public.katalog', ['kategori' => $item->kategori]) }}" class="pub-oval-card">
                    <img src="{{ $imgUrl }}" alt="{{ $item->nama_produk }}" loading="lazy">
                    <div class="pub-oval-card-label">
                        <strong>{{ $item->kategori ?: $item->nama_produk }}</strong>
                        <small>Mulai {{ $item->harga_formatted }} &bull; Min. {{ $item->min_order_pcs }} pcs</small>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="pub-section-more">
            <a href="{{ route('public.katalog') }}#material-kain" class="pub-underline-link">
                LIHAT RAGAM SPESIFIKASI MATERIAL KAIN &rarr;
            </a>
        </div>
    </div>
</section>

<!-- ===== WHY CHOOSE US (DARK) ===== -->
<section class="pub-section pub-section--dark">
    <div class="pub-container pub-why-grid">
        <div>
            <p class="pub-section-kicker pub-section-kicker--coral">KEUNGGULAN UTAMA</p>
            <h2 class="pub-section-title">Why Choose Us</h2>
            <p class="pub-why-intro">
                Dedikasi penuh dari hulu ke hilir untuk memastikan pesanan seragam instansi Anda selesai tepat waktu, presisi pola ukuran, serta jahitan rapi bergaransi.
            </p>

            <div class="pub-why-list">
                <div class="pub-why-row">
                    <span class="pub-why-num">01</span>
                    <div>
                        <strong>Custom Production &amp; Antropometri</strong>
                        <p>Mendukung distribusi size matrix (S–XXL) maupun pengukuran tubuh individu 5 parameter agar fitting seragam pas di setiap pemakai.</p>
                    </div>
                    <span class="pub-why-arrow">&nearr;</span>
                </div>
                <div class="pub-why-row">
                    <span class="pub-why-num">02</span>
                    <div>
                        <strong>Made for Company &amp; Institution Needs</strong>
                        <p>Berpengalaman melayani pengadaan dinas pemerintah, rumah sakit, kampus vokasi, perbankan, hingga perusahaan konstruksi &amp; manufaktur.</p>
                    </div>
                    <span class="pub-why-arrow">&nearr;</span>
                </div>
                <div class="pub-why-row">
                    <span class="pub-why-num">03</span>
                    <div>
                        <strong>Strict 5-Stage Quality Control</strong>
                        <p>Alur estafet terverifikasi mulai dari Cutting, Bordir Komputer, Penjahit, Finishing QC, hingga Tukang Press &amp; pengemasan rapi.</p>
                    </div>
                    <span class="pub-why-arrow">&nearr;</span>
                </div>
                <div class="pub-why-row">
                    <span class="pub-why-num">04</span>
                    <div>
                        <strong>Real-Time SPK Tracking</strong>
                        <p>Setiap pesanan memiliki nomor SPK unik sehingga klien dapat memantau progres produksi secara transparan kapan saja.</p>
                    </div>
                    <span class="pub-why-arrow">&nearr;</span>
                </div>
                <div class="pub-why-row">
                    <span class="pub-why-num">05</span>
                    <div>
                        <strong>Free Consultation &amp; Material Swatch</strong>
                        <p>Bantuan konsultasi spesifikasi teknis, pemilihan gramasi kain sesuai iklim lapangan, serta diskusi sampel bordir sebelum produksi massal.</p>
                    </div>
                    <span class="pub-why-arrow">&nearr;</span>
                </div>
                <div class="pub-why-row">
                    <span class="pub-why-num">06</span>
                    <div>
                        <strong>Nationwide Delivery Support</strong>
                        <p>Pengambilan langsung di workshop Kulon Progo atau pengiriman ekspedisi kargo aman ke seluruh wilayah Indonesia.</p>
                    </div>
                    <span class="pub-why-arrow">&nearr;</span>
                </div>
            </div>
        </div>

        <div class="pub-why-arch">
            <img src="{{ asset('images/public/factory-qc.jpg') }}" alt="Lini produksi standar industri CV Prasty Mandiri" loading="lazy">
            <div class="pub-why-arch-caption">
                <span>FASILITAS STANDAR INDUSTRI</span>
                <p>Lini jahit, bordir komputer, dan stasiun finishing terorganisir di Kulon Progo siap menjaga ketepatan tenggat SPK Anda.</p>
            </div>
        </div>
    </div>
</section>

<!-- ===== TRUST STRIP ===== -->
<div class="pub-trust-strip">
    <div class="pub-container">
        <p class="pub-trust-label">DIPERCAYA OLEH INSTANSI PEMERINTAH, KORPORAT &amp; INSTITUSI PENDIDIKAN</p>
        <div class="pub-trust-items">
            <span>MITRA PENGADAAN INSTANSI</span>
            <span>&bull;</span>
            <span>KLIEN KORPORAT &amp; PERBANKAN</span>
            <span>&bull;</span>
            <span>SEKTOR KONSTRUKSI &amp; KESEHATAN</span>
        </div>
    </div>
</div>

<!-- ===== TENTANG CV PRASTY MANDIRI ===== -->
<section class="pub-section pub-section--warm">
    <div class="pub-container pub-about-grid">
        <div class="pub-about-copy">
            <span class="pub-pill-eyebrow">TENTANG {{ strtoupper($company['name'] ?? 'CV PRASTY MANDIRI') }}</span>
            <h2 class="pub-section-title">Presisi Dalam Setiap Jahitan, Konsisten Dalam Setiap Pesanan.</h2>
            <p>
                Berdiri dengan komitmen menjadi mitra konveksi B2B terpercaya di Kulon Progo, D.I. Yogyakarta, <strong>{{ $company['name'] ?? 'CV Prasty Mandiri' }}</strong> memadukan keterampilan pengrajin jahit berpengalaman dengan sistem manajemen produksi digital yang transparan.
            </p>
            <p>
                Kami melayani pengadaan seragam dinas, pakaian kerja lapangan berstandar K3, kemeja korporat, hingga seragam institusi pendidikan dengan jaminan keaslian bahan serta ketepatan jadwal distribusi.
            </p>

            <div class="pub-about-metrics">
                <div class="pub-about-metric">
                    <strong>100%</strong>
                    <span>Garansi Revisi &amp; Mutu Jahitan</span>
                </div>
                <div class="pub-about-metric">
                    <strong>B2B &amp; B2G</strong>
                    <span>SPK Resmi &amp; Transparansi Progres</span>
                </div>
            </div>

            <a href="#alur-kerja" class="pub-btn pub-btn--dark">
                PELAJARI ALUR KERJA
            </a>
        </div>

        <div class="pub-workshop-card">
            <img src="{{ asset('images/public/workshop-floor.jpg') }}" alt="Lantai produksi workshop CV Prasty Mandiri" loading="lazy">
            <div class="pub-workshop-bar">
                <div>
                    <strong>WORKSHOP PRODUKSI GARMENT</strong>
                    <small>{{ $company['address_short'] ?? 'Nanggulan, Kulon Progo, D.I. Yogyakarta' }}</small>
                </div>
                <div class="pub-qc-stamp">
                    CV PM<br>STANDARD QC
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== HOW DOES IT WORK (6 TAHAP) ===== -->
<section class="pub-section" id="alur-kerja">
    <div class="pub-container">
        <div class="pub-split-head">
            <div>
                <span class="pub-pill-eyebrow pub-pill-eyebrow--sage">TAHAPAN PROFESIONAL</span>
                <h2 class="pub-section-title">How Does It Work</h2>
            </div>
            <p class="pub-split-head-note">
                Alur kerja transparan dan sistematis untuk menjamin akurasi ukuran, keaslian bahan, dan ketepatan jadwal kirim tanpa kompromi mutu.
            </p>
        </div>

        <div class="pub-steps-grid">
            <div class="pub-steps-arch">
                <img src="{{ asset('images/public/fabric-swatches.jpg') }}" alt="Seleksi bahan kain seragam CV Prasty Mandiri" loading="lazy">
            </div>

            <div class="pub-step-list">
                <div class="pub-step-item">
                    <span class="pub-step-num">01</span>
                    <div>
                        <strong>Project Planning &amp; Consultation</strong>
                        <p>Diskusi spesifikasi model, jumlah pesanan (min. {{ $minOrderPcs ?? 12 }} pcs), target anggaran, serta penentuan jadwal tenggat produksi.</p>
                    </div>
                </div>
                <div class="pub-step-item">
                    <span class="pub-step-num">02</span>
                    <div>
                        <strong>Product &amp; Pattern Design</strong>
                        <p>Penyesuaian detail saku, kerah, reflektor K3, penempatan bordir logo instansi, serta penerbitan nomor SPK resmi.</p>
                    </div>
                </div>
                <div class="pub-step-item">
                    <span class="pub-step-num">03</span>
                    <div>
                        <strong>Material Sourcing &amp; Sizing</strong>
                        <p>Pemilihan kain grade A (Drill, Tropical, Lacoste, Taslan) dan pendataan ukuran (size matrix S–XXL atau pengukuran individu 5 parameter).</p>
                    </div>
                </div>
                <div class="pub-step-item">
                    <span class="pub-step-num">04</span>
                    <div>
                        <strong>Cutting &amp; Computer Embroidery</strong>
                        <p>Pemotongan pola presisi per ukuran dilanjutkan bordir komputer logo dan identitas instansi dengan kerapatan benang rapi.</p>
                    </div>
                </div>
                <div class="pub-step-item">
                    <span class="pub-step-num">05</span>
                    <div>
                        <strong>Mass Sewing &amp; Assembly</strong>
                        <p>Perakitan jahit utama oleh tim penjahit berpengalaman dengan pencatatan target dan realisasi harian yang terpantau di sistem.</p>
                    </div>
                </div>
                <div class="pub-step-item">
                    <span class="pub-step-num">06</span>
                    <div>
                        <strong>Quality Control, Pressing &amp; Delivery</strong>
                        <p>Pembersihan sisa benang, inspeksi mutu, setrika uap, sortir ukuran, pengemasan rapi, dan serah terima tepat waktu.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== PILIHAN KAIN UNGGULAN (DINAMIS DARI MATERIAL KAIN) ===== -->
<section class="pub-section pub-section--warm">
    <div class="pub-container">
        <div class="pub-center-head">
            <p class="pub-section-kicker pub-section-kicker--coral">SPESIFIKASI BAKU</p>
            <h2 class="pub-section-title">Pilihan Kain Unggulan</h2>
            <p class="pub-section-sub">
                Kami menyediakan berbagai gramasi dan karakter material kain untuk memastikan ketahanan serta kenyamanan pemakai saat bertugas.
            </p>
        </div>

        <div class="pub-fabric-5grid">
            @foreach($kainUnggulan as $kain)
                @php
                    $words = preg_split('/\s+/', trim($kain->nama_produk)) ?: ['KN'];
                    $initials = strtoupper(substr($words[0] ?? 'K', 0, 1) . substr($words[1] ?? ($words[0] ?? 'N'), 0, 1));
                @endphp
                <article class="pub-fabric-mini">
                    <span class="pub-fabric-code-dot">{{ $initials }}</span>
                    <h3>{{ $kain->nama_produk }}</h3>
                    <p>{{ \Illuminate\Support\Str::limit($kain->deskripsi_spesifikasi, 110) }}</p>
                    <span class="pub-fabric-tag">{{ $kain->badge_unggulan ?: ($kain->label_seri ?: 'Material Grade A') }}</span>
                </article>
            @endforeach
        </div>
    </div>
</section>

<!-- ===== WIDGET LACAK STATUS ORDER ===== -->
<section class="pub-section" id="lacak-order">
    <div class="pub-container">
        <div class="pub-track-box">
            <p class="pub-section-kicker">FITUR TRANSPARANSI PELANGGAN</p>
            <h2 class="pub-section-title">Lacak Status Order Produksi Anda</h2>
            <p class="pub-section-sub">
                Masukkan Nomor SPK (Surat Perintah Kerja) untuk memantau tahapan pemotongan kain, bordir, penjahitan, finishing, hingga siap kirim secara real-time.
            </p>

            <form action="{{ $routeLacak }}" method="GET" class="pub-track-form">
                <input
                    type="text"
                    name="kode"
                    class="pub-track-input"
                    placeholder="Contoh: SPK-2026-0001"
                    aria-label="Nomor SPK pesanan"
                    required
                >
                <button type="submit" class="pub-btn pub-btn--indigo">
                    CEK STATUS
                </button>
            </form>
        </div>
    </div>
</section>

<!-- ===== PHOTO WALL ===== -->
<section class="pub-section pub-section--warm">
    <div class="pub-container">
        <div class="pub-center-head">
            <p class="pub-section-kicker">DOKUMENTASI PRODUKSI</p>
            <h2 class="pub-section-title">Photo Wall</h2>
            <p class="pub-section-sub">
                Potret dedikasi teknis tim garment {{ $company['name'] ?? 'CV Prasty Mandiri' }} dari pemilihan kain, proses bordir, hingga inspeksi akhir.
            </p>
        </div>

        <div class="pub-photowall-grid">
            @foreach($photoWall as $photo)
                <figure class="pub-photowall-card">
                    <img src="{{ $photo['src'] }}" alt="{{ $photo['alt'] }}" loading="lazy">
                    <figcaption class="pub-photowall-cap">{{ $photo['caption'] }}</figcaption>
                </figure>
            @endforeach
        </div>

        <div class="pub-section-more">
            <a href="{{ route('public.portofolio') }}" class="pub-btn pub-btn--dark">
                LIHAT SEMUA PORTOFOLIO &rarr;
            </a>
        </div>
    </div>
</section>

<!-- ===== WHAT OUR CLIENTS SAY ===== -->
<section class="pub-section">
    <div class="pub-container">
        <div class="pub-center-head">
            <p class="pub-section-kicker">ULASAN KEMITRAAN</p>
            <h2 class="pub-section-title">What Our Clients Say</h2>
            <p class="pub-section-sub">
                Komitmen ketepatan jadwal dan kerapian jahitan bagi mitra instansi, perusahaan, dan pendidikan.
            </p>
        </div>

        <div class="pub-review-grid">
            <article class="pub-review-card">
                <div class="pub-stars" aria-label="Rating 5 dari 5">&starf;&starf;&starf;&starf;&starf;</div>
                <p class="pub-review-quote">
                    &ldquo;Pengadaan wearpack lapangan tim proyek kami selesai tepat waktu sebelum jadwal SPK. Bahan American Drill tebal, reflektor rapi, dan jahitan di titik beban sangat kuat.&rdquo;
                </p>
                <div class="pub-review-author">
                    <span class="pub-review-avatar">BS</span>
                    <div>
                        <strong>Bambang S.</strong>
                        <small>Procurement Manager &mdash; Konstruksi &amp; Proyek</small>
                    </div>
                </div>
            </article>

            <article class="pub-review-card">
                <div class="pub-stars" aria-label="Rating 5 dari 5">&starf;&starf;&starf;&starf;&starf;</div>
                <p class="pub-review-quote">
                    &ldquo;Kemeja PDH bordir untuk staf kantor kami sangat rapi. Pola fitting pas di badan, bahan Taipan Tropical sejuk dipakai seharian, dan progres SPK mudah dipantau.&rdquo;
                </p>
                <div class="pub-review-author">
                    <span class="pub-review-avatar pub-review-avatar--indigo">AN</span>
                    <div>
                        <strong>Anggraini N.</strong>
                        <small>HR &amp; GA &mdash; Instansi &amp; Perbankan Daerah</small>
                    </div>
                </div>
            </article>

            <article class="pub-review-card">
                <div class="pub-stars" aria-label="Rating 5 dari 5">&starf;&starf;&starf;&starf;&starf;</div>
                <p class="pub-review-quote">
                    &ldquo;Bantuan konsultasi bahan serta pendataan ukuran lengkap untuk mahasiswa praktek bengkel sangat membantu panitia. Pengemasan rapi per ukuran siap langsung dibagikan.&rdquo;
                </p>
                <div class="pub-review-author">
                    <span class="pub-review-avatar pub-review-avatar--coral">RH</span>
                    <div>
                        <strong>Rendra H.</strong>
                        <small>Koordinator Pengadaan &mdash; Institusi Vokasi</small>
                    </div>
                </div>
            </article>
        </div>
    </div>
</section>

<!-- ===== DARK CTA BANNER ===== -->
<section class="pub-section pub-section--warm">
    <div class="pub-container">
        <div class="pub-dark-cta-card">
            <div>
                <p class="pub-section-kicker pub-section-kicker--coral">MULAI KEMITRAAN ANDA</p>
                <h2 class="pub-dark-cta-title">Let&rsquo;s Make Great Product Together</h2>
                <p class="pub-dark-cta-desc">
                    Diskusikan kebutuhan seragam dinas, wearpack K3, atau pakaian korporat bersama tim produksi {{ $company['name'] ?? 'CV Prasty Mandiri' }}. Dapatkan estimasi harga transparan dan rekomendasi material terbaik.
                </p>
                <div class="pub-dark-cta-actions">
                    <a href="{{ $waSalesUrl }}" target="_blank" rel="noopener" class="pub-btn pub-btn--white">
                        CHAT WHATSAPP TIM SALES
                    </a>
                    <a href="{{ $routeKontak }}" class="pub-btn pub-btn--outline-dark" @if($kontakIsExternal) target="_blank" rel="noopener" @endif>
                        KIRIM PERMINTAAN PENAWARAN (RFQ)
                    </a>
                </div>
            </div>

            <div class="pub-dark-cta-arch">
                <img src="{{ asset('images/public/portfolio-kemeja.jpg') }}" alt="Produk garment siap kemas CV Prasty Mandiri" loading="lazy">
            </div>
        </div>
    </div>
</section>
@endsection
