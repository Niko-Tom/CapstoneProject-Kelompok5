@extends('layouts.public', [
    'title' => 'Lacak Status Pesanan & SPK — ' . ($company['name'] ?? 'CV Prasty Mandiri'),
    'metaDescription' => 'Pantau status produksi seragam dan Surat Perintah Kerja (SPK) CV Prasty Mandiri secara real-time mulai dari pemotongan kain, bordir, jahit, finishing QC, hingga pengiriman.',
    'footerVariant' => 'dark',
])

@section('content')
@php
    $routeKontak = Route::has('public.kontak') ? route('public.kontak') : \App\Support\CompanyProfile::whatsappUrl();
    $kontakIsExternal = ! Route::has('public.kontak');
    $waSupportUrl = $tracking['wa_url'] ?? \App\Support\CompanyProfile::whatsappUrl('Halo CV Prasty Mandiri, saya membutuhkan bantuan terkait status pesanan / SPK.');
@endphp

<!-- ===== TOP TICKER BAR ===== -->
<div class="pub-ticker" aria-hidden="true">
    <div class="pub-ticker-track">
        <span>CV PRASTY MANDIRI</span><span class="pub-ticker-sep">&#9646;</span>
        <span>SISTEM MONITORING PRODUKSI REAL-TIME</span><span class="pub-ticker-sep">&#9646;</span>
        <span>TRANSPARANSI PROGRES SPK</span><span class="pub-ticker-sep">&#9646;</span>
        <span>STANDAR QC 5 DIVISI WORKSHOP</span><span class="pub-ticker-sep">&#9646;</span>
        <span>CV PRASTY MANDIRI</span><span class="pub-ticker-sep">&#9646;</span>
        <span>SISTEM MONITORING PRODUKSI REAL-TIME</span><span class="pub-ticker-sep">&#9646;</span>
        <span>TRANSPARANSI PROGRES SPK</span><span class="pub-ticker-sep">&#9646;</span>
        <span>STANDAR QC 5 DIVISI WORKSHOP</span><span class="pub-ticker-sep">&#9646;</span>
    </div>
</div>

<!-- ===== MAIN TRACKING SECTION ===== -->
<section class="pub-section pub-section--track">
    <div class="pub-container pub-track-shell">

        <!-- Baris Meta Atas -->
        <div class="pub-track-meta-bar">
            <span class="pub-track-portal-pill">
                <span class="pub-dot-indigo"></span>
                PORTAL LACAK MANDIRI &mdash; KLIEN
            </span>
            <span class="pub-track-privacy-note">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
                Privasi Klien Terjaga &bull; Tanpa Membuka Data Internal Workshop
            </span>
        </div>

        <!-- Hero Judul & Box Standar -->
        <div class="pub-track-hero">
            <div class="pub-track-hero-copy">
                <p class="pub-track-step-kicker">01 / STATUS PESANAN</p>
                <h1 class="pub-track-title">
                    Lacak Status <span class="pub-text-indigo">Pesanan &amp; SPK</span>
                </h1>
                <p class="pub-track-lead">
                    Pantau tahapan fabrikasi seragam instansi Anda secara langsung. Mulai dari pemotongan kain presisi, bordir komputer, perakitan jahit, inspeksi finishing &amp; press, hingga kesiapan pengiriman.
                </p>
            </div>

            <div class="pub-track-kpi-card">
                <div class="pub-track-kpi-text">
                    <span class="pub-track-kpi-label">ALUR TERPANTAU REAL-TIME</span>
                    <strong>5 Divisi</strong>
                    <small>Cutting &bull; Bordir &bull; Jahit &bull; Finishing &bull; Press</small>
                </div>
                <span class="pub-track-kpi-icon" aria-hidden="true">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </span>
            </div>
        </div>

        <!-- Kartu Formulir Pencarian SPK -->
        <div class="pub-track-search-card">
            <div class="pub-track-search-head">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <h2>Pencarian Surat Perintah Kerja (SPK)</h2>
            </div>

            <form action="{{ route('public.lacak') }}" method="GET" class="pub-track-search-form">
                <div class="pub-track-field">
                    <label for="inputKodeSpk">NOMOR PESANAN / SPK <span class="pub-req">*</span></label>
                    <div class="pub-input-icon-wrap">
                        <span class="pub-input-prefix" aria-hidden="true">#</span>
                        <input
                            type="text"
                            id="inputKodeSpk"
                            name="kode"
                            value="{{ $queryKode }}"
                            placeholder="SPK-2026-0001"
                            autocomplete="off"
                            required
                        >
                    </div>
                </div>

                <div class="pub-track-field">
                    <label for="inputKontakPic">WHATSAPP PEMESAN / EMAIL PIC <span class="pub-opt">(OPSIONAL)</span></label>
                    <div class="pub-input-icon-wrap">
                        <span class="pub-input-prefix" aria-hidden="true">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </span>
                        <input
                            type="text"
                            id="inputKontakPic"
                            name="kontak"
                            value="{{ $queryKontak }}"
                            placeholder="0812xxxxxxxx atau email@instansi.go.id"
                            autocomplete="off"
                        >
                    </div>
                </div>

                <button type="submit" class="pub-btn pub-btn--dark pub-track-submit">
                    Lacak Pesanan &rarr;
                </button>
            </form>

            <p class="pub-track-search-hint">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>
                    Cukup masukkan <strong>Nomor SPK</strong> untuk memantau progres produksi secara langsung. Isi WhatsApp atau Email PIC terdaftar untuk verifikasi tambahan &amp; melihat rincian metode serah terima.
                </span>
            </p>
        </div>

        @if(! $hasSearched)
            <!-- Panduan Awal Sebelum Pencarian -->
            <div class="pub-track-guide-card">
                <div class="pub-track-guide-icon" aria-hidden="true">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                    </svg>
                </div>
                <div class="pub-track-guide-body">
                    <h3>Di Mana Menemukan Nomor SPK Anda?</h3>
                    <p>
                        Nomor SPK berformat <code>SPK-YYYY-xxxx</code> (misalnya <code>SPK-2026-0001</code>) tertera pada bagian atas dokumen Surat Perintah Kerja resmi atau pesan konfirmasi WhatsApp dari admin {{ $company['name'] ?? 'CV Prasty Mandiri' }} setelah pesanan disetujui.
                    </p>
                </div>
                <a href="{{ $waSupportUrl }}" target="_blank" rel="noopener" class="pub-btn pub-btn--outline pub-track-guide-btn">
                    Lupa Nomor SPK? Hubungi Admin
                </a>
            </div>
        @elseif($notFound)
            <!-- Pesan SPK Tidak Ditemukan -->
            <div class="pub-track-notfound" role="alert">
                <div class="pub-track-notfound-icon" aria-hidden="true">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                </div>
                <div class="pub-track-notfound-body">
                    <h3>Nomor SPK &ldquo;{{ $queryKode }}&rdquo; Tidak Ditemukan</h3>
                    <p>
                        Pastikan penulisan kode SPK sudah benar sesuai format resmi (contoh: <code>SPK-2026-0001</code>) tanpa spasi tambahan. Jika pesanan baru saja dibuat, silakan tunggu konfirmasi admin atau hubungi tim kami.
                    </p>
                    <div class="pub-track-notfound-actions">
                        <a href="{{ route('public.lacak') }}" class="pub-btn pub-btn--outline">Coba Cari Lagi</a>
                        <a href="{{ \App\Support\CompanyProfile::whatsappUrl('Halo CV Prasty Mandiri, saya kesulitan melacak Nomor SPK: ' . $queryKode) }}" target="_blank" rel="noopener" class="pub-btn pub-btn--dark">
                            Konfirmasi via WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        @elseif($tracking)
            <!-- Peringatan Jika Verifikasi PIC Opsional Tidak Cocok -->
            @if($tracking['pic_verification']['status'] === 'mismatch')
                <div class="pub-track-alert pub-track-alert--amber" role="status">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <span>{{ $tracking['pic_verification']['note'] }}</span>
                </div>
            @endif

            <!-- ===== KARTU RINGKASAN SPK GELAP ===== -->
            <div class="pub-track-summary-card">
                <div class="pub-track-summary-top">
                    <div class="pub-track-summary-id">
                        <div class="pub-track-badges">
                            <span class="pub-track-status-label">STATUS PESANAN</span>
                            <span class="pub-track-status-pill pub-track-status-pill--{{ $tracking['status_tone'] }}">
                                <span class="pub-status-dot"></span>
                                {{ $tracking['status_label'] }}
                            </span>
                            @if($tracking['pic_verification']['status'] === 'verified')
                                <span class="pub-track-status-pill pub-track-status-pill--verified">
                                    &#10003; {{ $tracking['pic_verification']['label'] }}
                                </span>
                            @endif
                        </div>

                        <h2 class="pub-track-spk-code">#{{ $tracking['kode_pesanan'] }}</h2>
                        <p class="pub-track-client">
                            Klien Resmi: <strong>{{ $tracking['nama_instansi'] }}</strong>
                            <span class="pub-track-sector-tag">{{ $tracking['sektor_instansi'] }}</span>
                        </p>
                    </div>

                    <div class="pub-track-ring-box">
                        <div class="pub-ring-wrap" aria-label="Progres produksi {{ $tracking['progres_persen'] }} persen">
                            <svg class="pub-ring-svg" viewBox="0 0 88 88">
                                <circle class="pub-ring-bg" cx="44" cy="44" r="36"></circle>
                                <circle
                                    class="pub-ring-fill js-track-ring-fill pub-ring-fill--{{ $tracking['status_tone'] }}"
                                    cx="44"
                                    cy="44"
                                    r="36"
                                    data-progress="{{ $tracking['progres_persen'] }}"
                                ></circle>
                            </svg>
                            <span class="pub-ring-value">{{ $tracking['progres_persen'] }}%</span>
                        </div>
                        <div class="pub-ring-meta">
                            <span class="pub-ring-kicker">PROGRES KESELURUHAN</span>
                            <strong>{{ $tracking['tahap_label'] }}</strong>
                            <small class="pub-ring-schedule pub-ring-schedule--{{ $tracking['schedule_tone'] }}">
                                {{ $tracking['schedule_note'] }}
                            </small>
                        </div>
                    </div>
                </div>

                <!-- 4 Kolom Metadata Utama -->
                <div class="pub-track-meta-grid">
                    <div>
                        <span class="pub-track-meta-label">MODEL / ITEM PESANAN</span>
                        <strong>{{ $tracking['ringkasan_item'] }}</strong>
                    </div>
                    <div>
                        <span class="pub-track-meta-label">VOLUME PESANAN</span>
                        <strong>{{ number_format($tracking['total_qty'], 0, ',', '.') }} Pcs ({{ $tracking['total_model'] }} Model)</strong>
                    </div>
                    <div>
                        <span class="pub-track-meta-label">TANGGAL PESAN</span>
                        <strong>{{ $tracking['tanggal_pesanan'] }}</strong>
                    </div>
                    <div>
                        <span class="pub-track-meta-label">TARGET SERAH TERIMA</span>
                        <strong>{{ $tracking['deadline_produksi'] }}</strong>
                    </div>
                </div>

                <!-- Rincian Multi-Item Aman Publik (Tanpa Tarif/Upah) -->
                @if(count($tracking['items']) > 0)
                    <div class="pub-track-items-strip">
                        @foreach($tracking['items'] as $item)
                            <div class="pub-track-item-chip">
                                <strong>{{ $item['nama_item'] }}</strong>
                                <span>{{ $item['bahan_kain'] }} &bull; {{ number_format($item['jumlah_pesanan'], 0, ',', '.') }} pcs ({{ $item['metode_label'] }})</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- ===== 02 / MILESTONE HORIZONTAL ===== -->
            <div class="pub-track-panel">
                <div class="pub-track-panel-head">
                    <div>
                        <p class="pub-track-step-kicker">02 / MILESTONE</p>
                        <h3 class="pub-track-panel-title">Alur Verifikasi Tahapan Produksi</h3>
                    </div>
                    <span class="pub-track-updated">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Pembaruan terakhir: {{ $tracking['last_updated_label'] }}
                    </span>
                </div>

                <div class="pub-milestone-track">
                    @foreach($tracking['milestones'] as $phase)
                        <div class="pub-milestone-step is-{{ $phase['state'] }}">
                            <div class="pub-milestone-node">
                                @if($phase['state'] === 'done')
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.4" d="M5 13l4 4L19 7" />
                                    </svg>
                                @elseif($phase['state'] === 'active')
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                    </svg>
                                @elseif($phase['state'] === 'cancelled')
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                @else
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                @endif
                            </div>

                            <span class="pub-milestone-code">
                                {{ $phase['kode'] }}
                                @if($phase['state'] === 'active')
                                    (AKTIF)
                                @endif
                            </span>
                            <h4 class="pub-milestone-title">{{ $phase['judul'] }}</h4>
                            <p class="pub-milestone-desc">{{ $phase['deskripsi'] }}</p>
                            <span class="pub-milestone-foot">{{ $phase['foot'] }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <!-- ===== 03 / LOG PRODUKSI RESMI (5 DIVISI) + KARTU DOKUMENTASI ===== -->
            <div class="pub-track-detail-grid">
                <div class="pub-track-panel pub-track-panel--logs">
                    <div class="pub-track-panel-head">
                        <div>
                            <p class="pub-track-step-kicker">03 / LOG PRODUKSI RESMI</p>
                            <h3 class="pub-track-panel-title">Rincian Kemajuan Fabrikasi (5 Divisi)</h3>
                        </div>
                        <span class="pub-track-log-icon" aria-hidden="true">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                            </svg>
                        </span>
                    </div>

                    @if($tracking['is_cancelled'])
                        <div class="pub-empty-box">
                            Pesanan ini berstatus <strong>Dibatalkan</strong>. Pencatatan kemajuan fabrikasi 5 divisi dihentikan.
                        </div>
                    @else
                        <div class="pub-divlog-list">
                            @foreach($tracking['divisions'] as $div)
                                <div class="pub-divlog-row is-{{ $div['state'] }}">
                                    <div class="pub-divlog-icon" aria-hidden="true">
                                        @if($div['icon'] === 'scissors')
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M14.121 14.121L19 19m-7-7l7-7m-7 7l-2.879 2.879M12 12L9.121 9.121m0 5.758a3 3 0 10-4.243 4.243 3 3 0 004.243-4.243zm0-5.758a3 3 0 10-4.243-4.243 3 3 0 004.243 4.243z" />
                                            </svg>
                                        @elseif($div['icon'] === 'sparkles')
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                                            </svg>
                                        @elseif($div['icon'] === 'layers')
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 3l9 4.5-9 4.5-9-4.5L12 3zm0 9l9 4.5-9 4.5-9-4.5L12 12z" />
                                            </svg>
                                        @elseif($div['icon'] === 'check-badge')
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                        @else
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                            </svg>
                                        @endif
                                    </div>

                                    <div class="pub-divlog-main">
                                        <div class="pub-divlog-title-line">
                                            <h4>{{ $div['judul'] }}</h4>
                                            @if($div['state'] === 'active')
                                                <span class="pub-live-dot" aria-hidden="true"></span>
                                            @endif
                                        </div>
                                        <p>{{ $div['deskripsi'] }}</p>

                                        <div class="pub-divlog-progress-wrap">
                                            <div class="pub-divlog-bar">
                                                <span
                                                    class="pub-divlog-bar-fill js-track-bar-fill is-{{ $div['state'] }}"
                                                    data-bar-width="{{ $div['persen'] }}"
                                                ></span>
                                            </div>
                                            <span class="pub-divlog-qty">
                                                {{ number_format($div['done_pcs'], 0, ',', '.') }} / {{ number_format($div['total_qty'], 0, ',', '.') }} pcs
                                            </span>
                                        </div>
                                    </div>

                                    <div class="pub-divlog-status">
                                        <span class="pub-divlog-badge is-{{ $div['state'] }}">{{ $div['badge_text'] }}</span>
                                        <small>{{ $div['sub_text'] }}</small>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Kolom Samping: Dokumentasi & Standar Mutu + Info PIC Terverifikasi -->
                <aside class="pub-track-side">
                    <div class="pub-track-photo-card">
                        <img src="{{ asset('images/public/factory-qc.jpg') }}" alt="Dokumentasi lini produksi dan inspeksi jahitan CV Prasty Mandiri" loading="lazy">
                        <div class="pub-track-photo-overlay">
                            <span>DOKUMENTASI LANTAI PRODUKSI</span>
                            <h4>Jaminan Kualitas Seam &amp; Konstruksi Kuat</h4>
                            <p>Seluruh seragam diproduksi dengan benang pilihan tahan gesek dan kontrol ukuran yang presisi.</p>
                        </div>
                    </div>

                    <div class="pub-track-qc-card">
                        <span class="pub-track-qc-icon" aria-hidden="true">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </span>
                        <div>
                            <h4>Standar Mutu Jahitan Prasty Mandiri</h4>
                            <p>Setiap potong pakaian melewati pengecekan berjenjang: cutting check, in-line sewing check, dan final visual audit sebelum pengemasan.</p>
                        </div>
                    </div>

                    @if($tracking['verified_delivery'])
                        <div class="pub-track-verified-card">
                            <span class="pub-track-verified-eyebrow">&#10003; TERVERIFIKASI PIC</span>
                            <h4>Detail Penyerahan Pesanan</h4>
                            <dl class="pub-track-verified-list">
                                <div>
                                    <dt>Kontak PIC</dt>
                                    <dd>{{ $tracking['verified_delivery']['nama_pic'] }}</dd>
                                </div>
                                <div>
                                    <dt>Metode Penyerahan</dt>
                                    <dd>{{ $tracking['verified_delivery']['metode_penyerahan'] }}</dd>
                                </div>
                                <div>
                                    <dt>Wilayah Tujuan</dt>
                                    <dd>{{ $tracking['verified_delivery']['wilayah'] }}</dd>
                                </div>
                            </dl>
                        </div>
                    @endif
                </aside>
            </div>
        @endif

        <!-- ===== CTA LOGISTIK & KOORDINASI ===== -->
        <div class="pub-track-cta-card">
            <div class="pub-track-cta-copy">
                <span class="pub-track-cta-kicker">BANTUAN &amp; LOGISTIK KHUSUS</span>
                <h3>Perlu Penyesuaian Alamat Kirim atau Koordinasi Pengambilan?</h3>
                <p>
                    Jika instansi Anda memerlukan pengaturan pengiriman parsial, penyesuaian jadwal pengambilan di workshop, atau koordinasi dokumen serah terima sebelum barang diberangkatkan, tim kami siap membantu.
                </p>
            </div>

            <div class="pub-track-cta-actions">
                <a
                    href="{{ $routeKontak }}"
                    class="pub-btn pub-btn--indigo"
                    @if($kontakIsExternal) target="_blank" rel="noopener" @endif
                >
                    Hubungi Dukungan Produksi &#8599;
                </a>
                <a href="{{ $waSupportUrl }}" target="_blank" rel="noopener" class="pub-btn pub-btn--dark-outline">
                    WhatsApp Admin Produksi
                </a>
            </div>
        </div>

        <!-- ===== 3 KARTU KEPERCAYAAN ===== -->
        <div class="pub-track-trust-grid">
            <article class="pub-track-trust-card">
                <div class="pub-track-trust-head">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    <h4>Privasi Terjaga</h4>
                </div>
                <p>Data rincian ukuran individu, dokumen internal, dan kontak resmi klien tidak ditampilkan ke publik.</p>
            </article>

            <article class="pub-track-trust-card">
                <div class="pub-track-trust-head">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <h4>Transparansi Real-Time</h4>
                </div>
                <p>Persentase progres setiap divisi terhubung langsung dengan laporan produksi harian di workshop kami.</p>
            </article>

            <article class="pub-track-trust-card">
                <div class="pub-track-trust-head">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1" />
                    </svg>
                    <h4>Pengiriman Fleksibel</h4>
                </div>
                <p>Mendukung pengiriman langsung ke alamat instansi maupun pengambilan mandiri di workshop {{ $company['address_short'] ?? 'Nanggulan, Kulon Progo' }}.</p>
            </article>
        </div>

    </div>
</section>
@endsection
