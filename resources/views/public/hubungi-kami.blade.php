@extends('layouts.public', [
    'title' => 'Hubungi Kami & Konsultasi Produksi — ' . ($company['name'] ?? 'CV Prasty Mandiri'),
    'metaDescription' => 'Hubungi CV Prasty Mandiri di Nanggulan, Kulon Progo, D.I. Yogyakarta via WhatsApp, Email RFQ, atau Formulir Konsultasi Produksi untuk pengadaan seragam instansi dan korporat.',
    'footerVariant' => 'dark',
])

@section('content')
@php
    $lat = (float) ($company['maps_lat'] ?? -7.7524);
    $lng = (float) ($company['maps_lng'] ?? 110.2058);
    $bboxLeft = number_format($lng - 0.035, 4, '.', '');
    $bboxRight = number_format($lng + 0.035, 4, '.', '');
    $bboxBottom = number_format($lat - 0.025, 4, '.', '');
    $bboxTop = number_format($lat + 0.025, 4, '.', '');
    $osmEmbedUrl = "https://www.openstreetmap.org/export/embed.html?bbox={$bboxLeft}%2C{$bboxBottom}%2C{$bboxRight}%2C{$bboxTop}&layer=mapnik&marker={$lat}%2C{$lng}";

    $selectedKategori = old('kategori_produk', $prefillKategori);
    $konsultasiSuccess = session('konsultasi_success');
@endphp

<!-- ===== HERO & 2 FAST CHANNEL CARDS ===== -->
<section class="pub-section pub-section--contact-hero">
    <div class="pub-container">
        <div class="pub-contact-eyebrow-row">
            <span class="pub-track-portal-pill">KONTAK &amp; KONSULTASI</span>
            <span class="pub-contact-slash">/ ESTIMASI HARGA &amp; SAMPLE</span>
        </div>

        <div class="pub-contact-hero-grid">
            <h1 class="pub-contact-title">
                Let&rsquo;s Make Something<br>
                <span class="pub-contact-star" aria-hidden="true">&#10022;</span> Together.
            </h1>

            <p class="pub-contact-lead">
                Diskusikan kebutuhan seragam instansi, pakaian kerja lapangan, atau pengadaan garmen B2B Anda bersama tim {{ $company['name'] ?? 'CV Prasty Mandiri' }}. Kami siap mendampingi dari konsultasi material kain hingga produksi selesai.
            </p>
        </div>

        <!-- 2 Kartu Kanal Cepat (Putih WA & Hitam Email) -->
        <div class="pub-channel-grid">
            <article class="pub-channel-card pub-channel-card--light">
                <span class="pub-channel-glow pub-channel-glow--mint" aria-hidden="true"></span>
                <div class="pub-channel-icon pub-channel-icon--mint" aria-hidden="true">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                    </svg>
                </div>

                <span class="pub-channel-kicker">
                    <span class="pub-dot-green"></span>
                    FAST RESPONSE PROCUREMENT
                </span>
                <h2>Chat via WhatsApp</h2>
                <p>
                    Konsultasikan kebutuhan produksi Anda secara langsung dan cepat bersama staf kami. Estimasi awal, ketersediaan kain, serta jadwal pengerjaan dapat dicek langsung.
                </p>

                <a href="{{ $waDirectUrl }}" target="_blank" rel="noopener" class="pub-channel-btn pub-channel-btn--dark">
                    <span>Buka WhatsApp Chat</span>
                    <span aria-hidden="true">&#8599;</span>
                </a>
                <small class="pub-channel-foot">
                    {{ $company['whatsapp_display'] ?? '+62 812-2700-1945' }} &bull; Aktif {{ $company['hours_summary'] ?? 'Senin – Sabtu (08.00 – 17.00 WIB)' }}
                </small>
            </article>

            <article class="pub-channel-card pub-channel-card--dark">
                <span class="pub-channel-glow pub-channel-glow--indigo" aria-hidden="true"></span>
                <div class="pub-channel-icon pub-channel-icon--dark" aria-hidden="true">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                </div>

                <span class="pub-channel-kicker pub-channel-kicker--dark">
                    <span class="pub-dot-light"></span>
                    FORMAL RFQ &amp; TECHNICAL PACKS
                </span>
                <h2>Send Us an Email</h2>
                <p>
                    Kirimkan berkas rancangan desain, rincian ukuran, atau surat permintaan penawaran resmi (RFQ). Tim kami akan menyiapkan rekomendasi material dan rincian jadwal produksi.
                </p>

                <a href="{{ $emailRfqUrl }}" class="pub-channel-btn pub-channel-btn--light">
                    <span>Kirim Email Penawaran</span>
                    <span aria-hidden="true">&#8599;</span>
                </a>
                <small class="pub-channel-foot pub-channel-foot--dark">
                    {{ $company['email'] ?? 'kontak@prastymandiri.com' }} &bull; Respons balasan resmi 1 &times; 24 jam kerja
                </small>
            </article>
        </div>
    </div>
</section>

<!-- ===== 01 / FORMULIR KONSULTASI PRODUKSI ===== -->
<section class="pub-section pub-section--contact-form" id="formulir-konsultasi">
    <div class="pub-container pub-form-layout">
        <!-- Kolom Kiri: Penjelasan & Jaminan -->
        <div class="pub-form-aside">
            <p class="pub-contact-step-kicker">01 / FORMULIR RESMI</p>
            <h2 class="pub-form-heading">Formulir Konsultasi Produksi</h2>
            <p class="pub-form-intro">
                Lengkapi rincian awal rencana pesanan Anda. Spesifikasi yang jelas membantu tim teknis kami memberikan rekomendasi jenis kain, opsi bordir, dan estimasi waktu paling efisien.
            </p>

            <div class="pub-form-trust-list">
                <div class="pub-form-trust-item">
                    <span class="pub-form-trust-icon pub-form-trust-icon--indigo" aria-hidden="true">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" />
                        </svg>
                    </span>
                    <div>
                        <strong>Uji Sampel &amp; Prototipe</strong>
                        <p>Pembuatan sampel awal (approval sample) untuk memastikan kesesuaian kain dan potongan sebelum produksi massal.</p>
                    </div>
                </div>

                <div class="pub-form-trust-item">
                    <span class="pub-form-trust-icon pub-form-trust-icon--coral" aria-hidden="true">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <div>
                        <strong>SPK Resmi &amp; Progres Transparan</strong>
                        <p>Setiap pesanan dilengkapi Nomor SPK resmi yang progres 5 divisinya dapat dipantau langsung melalui portal Lacak Pesanan.</p>
                    </div>
                </div>
            </div>

            <div class="pub-form-dark-stat">
                <div class="pub-form-dark-stat-top">
                    <span>STANDAR PENGADAAN B2B</span>
                    <span class="pub-dot-lime" aria-hidden="true"></span>
                </div>
                <strong>Min. {{ $minOrderPcs }} Pcs</strong>
                <p>Minimum pemesanan 1 lusin per model untuk instansi pemerintah, perusahaan swasta, dan lembaga pendidikan.</p>
            </div>
        </div>

        <!-- Kolom Kanan: Kartu Form -->
        <div class="pub-form-card">
            @if($konsultasiSuccess)
                <div class="pub-form-success" role="status">
                    <div class="pub-form-success-head">
                        <span class="pub-form-success-icon" aria-hidden="true">&#10003;</span>
                        <div>
                            <h3>Permintaan Konsultasi Terkirim!</h3>
                            <p>
                                Terima kasih, <strong>{{ $konsultasiSuccess['nama'] }}</strong> ({{ $konsultasiSuccess['instansi'] }}).
                                Pesan Anda tercatat dengan kode referensi <code>{{ $konsultasiSuccess['kode'] }}</code>.
                            </p>
                        </div>
                    </div>
                    <div class="pub-form-success-actions">
                        <a href="{{ $konsultasiSuccess['wa_url'] }}" target="_blank" rel="noopener" class="pub-btn pub-btn--dark">
                            Lanjutkan via WhatsApp Sekarang &#8599;
                        </a>
                        <a href="{{ route('public.katalog') }}" class="pub-btn pub-btn--outline">
                            Lihat Katalog Bahan
                        </a>
                    </div>
                </div>
            @endif

            @if($errors->any())
                <div class="pub-form-error-box" role="alert">
                    <strong>Mohon periksa kembali isian formulir Anda:</strong>
                    <ul>
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form action="{{ route('public.kontak.store') }}" method="POST" class="pub-consult-form" novalidate>
                @csrf

                <div class="pub-form-row-2">
                    <div class="pub-form-group">
                        <label for="nama_lengkap">NAMA LENGKAP <span class="pub-req">*</span></label>
                        <input
                            type="text"
                            id="nama_lengkap"
                            name="nama_lengkap"
                            value="{{ old('nama_lengkap') }}"
                            placeholder="Nama Anda"
                            maxlength="100"
                            required
                            class="@error('nama_lengkap') is-invalid @enderror"
                        >
                        @error('nama_lengkap')
                            <span class="pub-field-err">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pub-form-group">
                        <label for="nama_instansi">PERUSAHAAN / INSTANSI <span class="pub-req">*</span></label>
                        <input
                            type="text"
                            id="nama_instansi"
                            name="nama_instansi"
                            value="{{ old('nama_instansi') }}"
                            placeholder="Nama PT, Dinas, Sekolah, atau Komunitas"
                            maxlength="150"
                            required
                            class="@error('nama_instansi') is-invalid @enderror"
                        >
                        @error('nama_instansi')
                            <span class="pub-field-err">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="pub-form-row-2">
                    <div class="pub-form-group">
                        <label for="no_whatsapp">NOMOR WHATSAPP <span class="pub-req">*</span></label>
                        <input
                            type="tel"
                            id="no_whatsapp"
                            name="no_whatsapp"
                            value="{{ old('no_whatsapp') }}"
                            placeholder="081234567890 (11–13 digit)"
                            inputmode="numeric"
                            maxlength="15"
                            required
                            class="js-digits-only @error('no_whatsapp') is-invalid @enderror"
                        >
                        @error('no_whatsapp')
                            <span class="pub-field-err">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pub-form-group">
                        <label for="email">ALAMAT EMAIL <span class="pub-req">*</span></label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="{{ old('email') }}"
                            placeholder="nama@instansi.go.id"
                            maxlength="120"
                            required
                            class="@error('email') is-invalid @enderror"
                        >
                        @error('email')
                            <span class="pub-field-err">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="pub-form-row-2">
                    <div class="pub-form-group">
                        <label for="kategori_produk">JENIS KEBUTUHAN GARMEN <span class="pub-req">*</span></label>
                        <select
                            id="kategori_produk"
                            name="kategori_produk"
                            required
                            class="@error('kategori_produk') is-invalid @enderror"
                        >
                            <option value="">Pilih Kategori Produk</option>
                            @foreach($kategoriList as $namaKategori)
                                <option value="{{ $namaKategori }}" {{ $selectedKategori === $namaKategori ? 'selected' : '' }}>
                                    {{ $namaKategori }}
                                </option>
                            @endforeach
                            <option value="Lainnya / Custom Model" {{ $selectedKategori === 'Lainnya / Custom Model' ? 'selected' : '' }}>
                                Lainnya / Custom Model
                            </option>
                        </select>
                        @error('kategori_produk')
                            <span class="pub-field-err">{{ $message }}</span>
                        @enderror
                    </div>

                    <div class="pub-form-group">
                        <label for="estimasi_jumlah">ESTIMASI JUMLAH (MIN. {{ $minOrderPcs }} PCS) <span class="pub-req">*</span></label>
                        <input
                            type="number"
                            id="estimasi_jumlah"
                            name="estimasi_jumlah"
                            value="{{ old('estimasi_jumlah') }}"
                            placeholder="Contoh: 50"
                            min="{{ $minOrderPcs }}"
                            max="100000"
                            step="1"
                            required
                            class="@error('estimasi_jumlah') is-invalid @enderror"
                        >
                        @error('estimasi_jumlah')
                            <span class="pub-field-err">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="pub-form-group">
                    <div class="pub-form-label-split">
                        <label for="pesan_spesifikasi">PESAN &amp; RINCIAN SPESIFIKASI <span class="pub-req">*</span></label>
                        <span class="pub-form-sublabel">Format rancangan bebas</span>
                    </div>
                    <textarea
                        id="pesan_spesifikasi"
                        name="pesan_spesifikasi"
                        rows="5"
                        maxlength="2000"
                        placeholder="Deskripsikan detail model, jenis kain yang diinginkan (misal: American Drill, Taipan Tropical, Lacoste, Taslan), kebutuhan bordir logo, serta target jadwal selesai..."
                        required
                        class="@error('pesan_spesifikasi') is-invalid @enderror"
                    >{{ old('pesan_spesifikasi', $prefillPesan) }}</textarea>
                    @error('pesan_spesifikasi')
                        <span class="pub-field-err">{{ $message }}</span>
                    @enderror
                </div>

                <button type="submit" class="pub-btn pub-btn--dark pub-btn--full pub-consult-submit">
                    Kirim Pesan Konsultasi &#8599;
                </button>

                <p class="pub-form-privacy">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                    <span>Data Anda aman dan hanya digunakan untuk keperluan koordinasi penawaran serta produksi internal {{ $company['name'] ?? 'CV Prasty Mandiri' }}.</span>
                </p>
            </form>
        </div>
    </div>
</section>

<!-- ===== 02 / WORKSHOP & LOGISTIK (WHERE TO FIND US) ===== -->
<section class="pub-section pub-section--workshop-map">
    <div class="pub-container">
        <div class="pub-map-head">
            <div>
                <p class="pub-contact-step-kicker">02 / WORKSHOP &amp; LOGISTIK</p>
                <h2 class="pub-map-title">Where to Find Us &mdash; Workshop &amp;<br>Production Office</h2>
            </div>
            <p class="pub-map-note">
                Berlokasi di {{ $company['address_short'] ?? 'Nanggulan, Kulon Progo, D.I. Yogyakarta' }} &mdash; siap melayani pengadaan seragam wilayah DIY, Jawa Tengah, dan pengiriman ke seluruh Indonesia.
            </p>
        </div>

        <div class="pub-map-grid">
            <!-- Kartu Alamat & Jam Operasional -->
            <div class="pub-location-card">
                <span class="pub-location-kicker">FASILITAS PRODUKSI &amp; WORKSHOP</span>
                <h3>{{ $company['address_title'] ?? 'Workshop & Kantor Produksi' }}</h3>
                <p class="pub-location-sub">{{ $company['address_full'] ?? 'Kec. Nanggulan, Kabupaten Kulon Progo, Daerah Istimewa Yogyakarta' }}</p>
                <p class="pub-location-desc">
                    Pusat penggelaran pola, pemotongan kain presisi, perakitan jahit, bordir komputer, hingga ruang finishing &amp; setrika uap terstandarisasi untuk pesanan instansi B2B.
                </p>

                <div class="pub-location-divider"></div>

                <span class="pub-location-kicker pub-location-kicker--coral">JAM OPERASIONAL WORKSHOP</span>
                <div class="pub-hours-grid">
                    <div class="pub-hours-box">
                        <strong>Senin &ndash; Jumat</strong>
                        <span>{{ $company['hours_weekday'] ?? '08.00 – 17.00 WIB' }}</span>
                    </div>
                    <div class="pub-hours-box">
                        <strong>Sabtu</strong>
                        <span>{{ $company['hours_saturday'] ?? '08.00 – 14.00 WIB' }}</span>
                    </div>
                </div>

                <div class="pub-location-divider"></div>

                <span class="pub-location-kicker">KUNJUNGAN &amp; INSPEKSI BAHAN</span>
                <p class="pub-location-desc">
                    Melayani temu konsultasi langsung, pengukuran tubuh di tempat, dan inspeksi sampel material kain dengan membuat janji temu terlebih dahulu bersama tim kami.
                </p>

                <a href="{{ $company['maps_url'] }}" target="_blank" rel="noopener" class="pub-maps-btn">
                    <span>Buka Petunjuk Arah Google Maps</span>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8" />
                    </svg>
                </a>
            </div>

            <!-- Kartu Peta Workshop -->
            <div class="pub-map-frame-card">
                <div class="pub-map-topbar">
                    <span class="pub-map-topbar-title">
                        <span class="pub-dot-lime"></span>
                        LOKASI WORKSHOP {{ strtoupper($company['name'] ?? 'CV PRASTY MANDIRI') }}
                    </span>
                    <span class="pub-map-coords">
                        LAT: {{ $company['maps_lat'] }}&deg; &nbsp; LON: {{ $company['maps_lng'] }}&deg;
                    </span>
                </div>

                <div class="pub-map-canvas">
                    <iframe
                        src="{{ $osmEmbedUrl }}"
                        title="Peta Lokasi Workshop {{ $company['name'] ?? 'CV Prasty Mandiri' }} — {{ $company['address_short'] }}"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                    ></iframe>

                    <span class="pub-map-status-pill">
                        <span class="pub-dot-green"></span>
                        Workshop Aktif &amp; Konsultasi
                    </span>

                    <div class="pub-map-pin-card">
                        <span class="pub-map-pin-icon" aria-hidden="true">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                        </span>
                        <strong>{{ strtoupper($company['name'] ?? 'CV PRASTY MANDIRI') }}</strong>
                        <p>{{ $company['address_short'] ?? 'Nanggulan, Kulon Progo, D.I. Yogyakarta' }}</p>
                        <div class="pub-map-pin-tags">
                            <span>Kunjungan Sampel</span>
                            <span>Pengukuran B2B</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ===== DARK 3-COLUMN TRUST STRIP (ABOVE DARK FOOTER) ===== -->
<section class="pub-contact-trust-band">
    <div class="pub-container pub-contact-trust-grid">
        <article class="pub-contact-trust-item">
            <span class="pub-contact-trust-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                </svg>
            </span>
            <div>
                <h3>Free Material Consultation</h3>
                <p>Konsultasi kecocokan serat kain (Drill, Tropical, Lacoste, Taslan) tanpa biaya untuk memastikan ketahanan dan kenyamanan seragam Anda.</p>
            </div>
        </article>

        <article class="pub-contact-trust-item">
            <span class="pub-contact-trust-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
            </span>
            <div>
                <h3>Production Quality Guarantee</h3>
                <p>Inspeksi mutu pada sambungan jahitan, akurasi bordir, dan kesesuaian ukuran terhadap rincian SPK yang telah disetujui.</p>
            </div>
        </article>

        <article class="pub-contact-trust-item">
            <span class="pub-contact-trust-icon" aria-hidden="true">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1" />
                </svg>
            </span>
            <div>
                <h3>Flexible B2B Delivery</h3>
                <p>Mendukung pengambilan langsung di workshop {{ $company['address_short'] ?? 'Nanggulan, Kulon Progo' }} maupun pengiriman kargo terpercaya ke seluruh Indonesia.</p>
            </div>
        </article>
    </div>
</section>
@endsection
