@extends('layouts.admin')

@section('title', 'Dashboard Operasional')
@section('page_title', 'Dashboard Operasional & Ringkasan Produksi')

@section('content')
@php
    $activeDate = $selectedDate ?? now()->startOfDay();
    $selectedTanggalVal = $selectedTanggal ?? $activeDate->toDateString();
    $prevDate = $activeDate->copy()->subDay()->toDateString();
    $nextDate = $activeDate->copy()->addDay()->toDateString();
    $isToday = $activeDate->isToday();
    $dateLabel = $isToday
        ? 'Hari ini • ' . $activeDate->translatedFormat('l, d M Y')
        : $activeDate->translatedFormat('l, d M Y');
    $bagianQuery = ($bagianFilter ?? '') !== '' ? ['bagian' => $bagianFilter] : [];
@endphp

<div class="dashboard-stack">

    <section class="welcome-banner">
        <div>
            <div class="welcome-pill">
                <span class="welcome-pill-dot"></span>
                <span>Portal Operasional Internal</span>
            </div>
            <h1 class="welcome-title">Selamat Datang, {{ $user->name }}!</h1>
            <p class="welcome-subtitle">
                Anda masuk sebagai <strong>{{ ucfirst($user->role) }}</strong> pada Sistem Informasi Manajemen CV Prasty Mandiri.
            </p>
        </div>
        <div class="welcome-actions">
            <span class="status-badge">
                <span class="status-badge-dot"></span>
                <span>{{ now()->translatedFormat('l, d M Y') }} &bull; WIB</span>
            </span>
            <a href="{{ route('laporan.index') }}" class="welcome-report-btn">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Buka Laporan &amp; Ekspor</span>
            </a>
        </div>
    </section>

    <section class="metrics-grid">
        <a href="{{ route('pesanan.index') }}" class="metric-card metric-card--link">
            <div class="metric-header">
                <span class="metric-label">Pesanan B2B (SPK)</span>
                <div class="metric-icon metric-icon--blue">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
            </div>
            <div class="metric-value-row">
                <span class="metric-value">{{ number_format($pesananAktif ?? 0, 0, ',', '.') }}</span>
                <span class="metric-unit">SPK Aktif</span>
            </div>
            <p class="metric-note">Dari total {{ number_format($totalPesanan ?? 0, 0, ',', '.') }} pesanan terdaftar</p>
        </a>

        <a href="{{ route('karyawan.index') }}" class="metric-card metric-card--link">
            <div class="metric-header">
                <span class="metric-label">Karyawan Aktif</span>
                <div class="metric-icon metric-icon--emerald">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
            </div>
            <div class="metric-value-row">
                <span class="metric-value">{{ number_format($karyawanAktif ?? 0, 0, ',', '.') }}</span>
                <span class="metric-unit">Orang</span>
            </div>
            <p class="metric-note">Dari total {{ number_format($totalKaryawan ?? 0, 0, ',', '.') }} tenaga kerja terdaftar</p>
        </a>

        <a href="{{ route('pelanggan.index') }}" class="metric-card metric-card--link">
            <div class="metric-header">
                <span class="metric-label">Pelanggan &amp; Instansi</span>
                <div class="metric-icon metric-icon--amber">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
            </div>
            <div class="metric-value-row">
                <span class="metric-value">{{ number_format($pelangganAktif ?? 0, 0, ',', '.') }}</span>
                <span class="metric-unit">Mitra Aktif</span>
            </div>
            <p class="metric-note">Dari total {{ number_format($totalPelanggan ?? 0, 0, ',', '.') }} instansi terdaftar</p>
        </a>

        <a href="{{ route('pengukuran.index') }}" class="metric-card metric-card--link">
            <div class="metric-header">
                <span class="metric-label">Data Pengukuran</span>
                <div class="metric-icon metric-icon--purple">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7h18M3 17h18M6 7v4m4-4v3m4-3v4m4-4v3" />
                    </svg>
                </div>
            </div>
            <div class="metric-value-row">
                <span class="metric-value">{{ number_format($totalPengukuran ?? 0, 0, ',', '.') }}</span>
                <span class="metric-unit">Individu</span>
            </div>
            <p class="metric-note">{{ number_format($pengukuranCustom ?? 0, 0, ',', '.') }} profil ukuran khusus / custom</p>
        </a>
    </section>

    <!-- Visualisasi Operasional & Ringkasan Penggajian -->
    <section class="dash-analytics-grid">
        @php
            $trendRows = $productionTrend ?? [];
            $trendMax = max(1, (int) ($maxTrendPcs ?? 0));
            $trendTotal7 = (int) collect($trendRows)->sum('total_pcs');
            $trendEkstra7 = (int) collect($trendRows)->sum('ekstra_pcs');
        @endphp
        <article class="panel-card">
            <div class="panel-header-row">
                <div>
                    <h2 class="panel-title">Tren Output Produksi 7 Hari</h2>
                    <p class="panel-subtitle">
                        Akumulasi hasil kerja seluruh divisi hingga <strong>{{ $activeDate->translatedFormat('d M Y') }}</strong> ({{ number_format($trendTotal7, 0, ',', '.') }} Pcs).
                    </p>
                </div>
                <a href="{{ route('laporan.index', ['tab' => 'produksi']) }}" class="panel-action-link">
                    <span>Lihat Laporan</span>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>

            <div class="dash-chart-box">
                <svg class="dash-trend-svg" viewBox="0 0 560 190" role="img" aria-label="Grafik tren output produksi 7 hari terakhir">
                    <!-- Garis panduan horizontal -->
                    <line x1="20" y1="24" x2="544" y2="24" class="chart-grid-line" />
                    <line x1="20" y1="68" x2="544" y2="68" class="chart-grid-line" />
                    <line x1="20" y1="112" x2="544" y2="112" class="chart-grid-line" />
                    <line x1="20" y1="152" x2="544" y2="152" class="chart-base-line" />

                    @foreach($trendRows as $idx => $pt)
                        @php
                            $slotX = 34 + ($idx * 74);
                            $barW = 36;
                            $maxH = 122;
                            $totalH = $pt['total_pcs'] > 0 ? max(6, (int) round(($pt['total_pcs'] / $trendMax) * $maxH)) : 0;
                            $ekstraH = ($pt['ekstra_pcs'] > 0 && $totalH > 0)
                                ? max(3, (int) round(($pt['ekstra_pcs'] / max(1, $pt['total_pcs'])) * $totalH))
                                : 0;
                            $normalH = max(0, $totalH - $ekstraH);
                            $normalY = 152 - $normalH;
                            $ekstraY = $normalY - $ekstraH;
                            $labelY = $totalH > 0 ? max(16, $ekstraY - 6) : 144;
                        @endphp
                        <g class="{{ $pt['is_selected'] ? 'chart-col-selected' : '' }}">
                            @if($pt['is_selected'])
                                <rect x="{{ $slotX - 8 }}" y="16" width="{{ $barW + 16 }}" height="136" rx="8" class="chart-col-highlight" />
                            @endif

                            @if($normalH > 0)
                                <rect
                                    x="{{ $slotX }}"
                                    y="{{ $normalY }}"
                                    width="{{ $barW }}"
                                    height="{{ $normalH }}"
                                    rx="{{ $ekstraH > 0 ? 0 : 6 }}"
                                    class="chart-bar-normal"
                                >
                                    <title>{{ $pt['date_short'] }}: {{ $pt['normal_pcs'] }} Pcs Normal, +{{ $pt['ekstra_pcs'] }} Pcs Ekstra</title>
                                </rect>
                            @endif

                            @if($ekstraH > 0)
                                <rect
                                    x="{{ $slotX }}"
                                    y="{{ $ekstraY }}"
                                    width="{{ $barW }}"
                                    height="{{ $ekstraH }}"
                                    rx="4"
                                    class="chart-bar-ekstra"
                                >
                                    <title>{{ $pt['date_short'] }}: +{{ $pt['ekstra_pcs'] }} Pcs Ekstra/Lembur</title>
                                </rect>
                            @endif

                            <text x="{{ $slotX + 18 }}" y="{{ $labelY }}" text-anchor="middle" class="chart-val-label">
                                {{ $pt['total_pcs'] > 0 ? $pt['total_pcs'] : '0' }}
                            </text>
                            <text x="{{ $slotX + 18 }}" y="169" text-anchor="middle" class="chart-day-label">
                                {{ $pt['day_short'] }}
                            </text>
                            <text x="{{ $slotX + 18 }}" y="182" text-anchor="middle" class="chart-date-label">
                                {{ $pt['date_short'] }}
                            </text>
                        </g>
                    @endforeach
                </svg>

                <div class="dash-chart-legend">
                    <div class="legend-items">
                        <span class="legend-item"><span class="legend-dot legend-dot--normal"></span>Hasil Normal</span>
                        <span class="legend-item"><span class="legend-dot legend-dot--ekstra"></span>Hasil Ekstra / Lembur (+{{ number_format($trendEkstra7, 0, ',', '.') }} Pcs)</span>
                    </div>
                    <span class="legend-note">Kolom sorotan = tanggal aktif</span>
                </div>
            </div>
        </article>

        <article class="panel-card">
            <div class="panel-header-row">
                <div>
                    <h2 class="panel-title">Beban &amp; Output 5 Divisi (30 Hari)</h2>
                    <p class="panel-subtitle">Perbandingan capaian tiap tahapan produksi konveksi beserta status penggajian.</p>
                </div>
                <a href="{{ route('laporan.index', ['tab' => 'penggajian']) }}" class="panel-action-link">
                    <span>Rekap Gaji</span>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>

            @php
                $divMax = max(1, (int) ($maxDivisionOutput ?? 0));
                $paySum = $penggajianSummary ?? [];
            @endphp
            <div class="dash-div-list">
                @foreach($divisionStats ?? [] as $dRow)
                    @php
                        $barLen = $dRow['total_output'] > 0 ? max(4, (int) round(($dRow['total_output'] / $divMax) * 100)) : 0;
                        $isDonePct = $dRow['persen_capaian'] >= 100;
                    @endphp
                    <div class="dash-div-row">
                        <div class="dash-div-head">
                            <span class="dash-div-name">
                                {{ $dRow['bagian'] }}
                                <span class="dash-div-emp">({{ $dRow['karyawan_aktif'] }} aktif)</span>
                            </span>
                            <span class="dash-div-nums">
                                <strong>{{ number_format($dRow['total_output'], 0, ',', '.') }} Pcs</strong>
                                <span class="dash-div-pct {{ $isDonePct ? 'is-good' : '' }}">{{ number_format((float) $dRow['persen_capaian'], 1, ',', '.') }}%</span>
                            </span>
                        </div>
                        <svg class="dash-div-bar-svg" viewBox="0 0 100 6" preserveAspectRatio="none" aria-hidden="true">
                            <rect x="0" y="0" width="100" height="6" rx="3" class="div-bar-track" />
                            @if($barLen > 0)
                                <rect x="0" y="0" width="{{ $barLen }}" height="6" rx="3" class="{{ $isDonePct ? 'div-bar-fill--emerald' : 'div-bar-fill--royal' }}" />
                            @endif
                        </svg>
                    </div>
                @endforeach
            </div>

            <div class="dash-payroll-strip">
                <div class="dash-payroll-item">
                    <span class="dash-payroll-label">Total Gaji Dibayar</span>
                    <strong class="dash-payroll-val">Rp {{ number_format((float) ($paySum['total_dibayar'] ?? 0), 0, ',', '.') }}</strong>
                    <span class="dash-payroll-sub">{{ number_format((int) ($paySum['paid_count'] ?? 0), 0, ',', '.') }} slip selesai</span>
                </div>
                <div class="dash-payroll-item">
                    <span class="dash-payroll-label">Menunggu / Siap Digaji</span>
                    <strong class="dash-payroll-val dash-payroll-val--amber">
                        {{ number_format((int) ($paySum['pending_count'] ?? 0), 0, ',', '.') }} Slip &bull; {{ number_format((int) ($paySum['siap_digaji_count'] ?? 0), 0, ',', '.') }} Log
                    </strong>
                    <a href="{{ route('penggajian.index') }}" class="dash-payroll-link">Kelola Penggajian &rarr;</a>
                </div>
            </div>
        </article>
    </section>

    <!-- Panel 1: Ringkasan Aktivitas Produksi Harian Karyawan (Dinamis + Pilih Tanggal) -->
    <section class="panel-card">
        <div class="panel-header-row">
            <div>
                <h2 class="panel-title">Aktivitas Produksi Harian Karyawan</h2>
                <p class="panel-subtitle">
                    Pantau siapa saja karyawan yang bertugas, target harian, dan hasil kerja pada <strong>{{ $activeDate->translatedFormat('l, d F Y') }}</strong>.
                </p>
            </div>

            <div class="dash-prod-controls">
                <form action="{{ route('dashboard') }}" method="GET" class="dash-prod-filter-form" id="dashboardProdFilterForm">
                    <input type="hidden" name="tanggal" id="dashboardTanggalHidden" value="{{ $selectedTanggalVal }}">

                    @include('partials.calendar-picker', [
                        'pickerId' => 'dashboardCalendarPicker',
                        'formId' => 'dashboardProdFilterForm',
                        'inputId' => 'dashboardTanggalHidden',
                        'selectedDate' => $selectedTanggalVal,
                        'displayLabel' => $dateLabel,
                        'prevUrl' => route('dashboard', array_merge(['tanggal' => $prevDate], $bagianQuery)),
                        'nextUrl' => route('dashboard', array_merge(['tanggal' => $nextDate], $bagianQuery)),
                        'activeDates' => $activeProductionDates ?? [],
                        'size' => 'sm',
                    ])

                    <select name="bagian" class="dash-filter-select js-dash-auto-submit" aria-label="Filter bagian karyawan">
                        <option value="">Semua Bagian</option>
                        @foreach($bagianOptions ?? \App\Models\Karyawan::BAGIAN_OPTIONS as $bagKey => $bagDesc)
                            <option value="{{ $bagKey }}" {{ ($bagianFilter ?? '') === $bagKey ? 'selected' : '' }}>
                                {{ $bagKey }}
                            </option>
                        @endforeach
                    </select>
                </form>

                @if(! $isToday)
                    <a href="{{ route('dashboard', $bagianQuery) }}" class="panel-action-link panel-action-link--muted">
                        <span>Hari Ini</span>
                    </a>
                @endif

                <a href="{{ route('target-produksi.index', array_merge(['tanggal' => $selectedTanggalVal], $bagianQuery)) }}" class="panel-action-link">
                    <span>Kelola di Produksi</span>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>
        </div>

        <div class="dash-prod-summary-grid">
            <div class="dash-mini-stat">
                <span class="dash-mini-label">Karyawan Bertugas</span>
                <p class="dash-mini-value">{{ number_format($produksiStats['karyawan_bertugas'] ?? 0, 0, ',', '.') }} <span>Orang</span></p>
                <span class="dash-mini-sub">{{ number_format($produksiStats['total_catatan'] ?? 0, 0, ',', '.') }} catatan penugasan</span>
            </div>

            <div class="dash-mini-stat">
                <span class="dash-mini-label">Target Harian</span>
                <p class="dash-mini-value">{{ number_format($produksiStats['total_target'] ?? 0, 0, ',', '.') }} <span>Pcs</span></p>
                <span class="dash-mini-sub">{{ ($bagianFilter ?? '') !== '' ? 'Khusus divisi ' . $bagianFilter : 'Seluruh divisi kerja' }}</span>
            </div>

            <div class="dash-mini-stat">
                <span class="dash-mini-label">Realisasi Hasil</span>
                <p class="dash-mini-value dash-mini-value--emerald">
                    {{ number_format($produksiStats['total_hasil'] ?? 0, 0, ',', '.') }} <span>Pcs</span>
                </p>
                <span class="dash-mini-sub">{{ number_format((float) ($produksiStats['persen_capaian'] ?? 0), 1, ',', '.') }}% dari target harian</span>
            </div>

            <div class="dash-mini-stat">
                <span class="dash-mini-label">Hasil Ekstra &amp; Status</span>
                <p class="dash-mini-value dash-mini-value--indigo">
                    {{ ($produksiStats['total_ekstra'] ?? 0) > 0 ? '+' : '' }}{{ number_format($produksiStats['total_ekstra'] ?? 0, 0, ',', '.') }} <span>Pcs</span>
                </p>
                <span class="dash-mini-sub">
                    {{ number_format($produksiStats['jumlah_tercapai'] ?? 0, 0, ',', '.') }} tercapai &bull; {{ number_format($produksiStats['jumlah_menunggu'] ?? 0, 0, ',', '.') }} menunggu
                </span>
            </div>
        </div>

        @if(isset($produksiRecords) && $produksiRecords->isNotEmpty())
            <div class="dash-table-wrap">
                <table class="dash-orders-table">
                    <thead>
                        <tr>
                            <th>Karyawan &amp; Bagian</th>
                            <th>SPK / Instansi</th>
                            <th>Model Pakaian</th>
                            <th>Target</th>
                            <th>Normal</th>
                            <th>Ekstra</th>
                            <th>Total</th>
                            <th>Status Capaian</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($produksiRecords as $rec)
                            @php
                                $recDetail = $rec->detailPesanan;
                                $recPesanan = $recDetail?->pesanan;
                                $recKry = $rec->karyawan;
                                $recStatusClass = match ($rec->status_target) {
                                    'melebihi_target' => 'dash-prod-pill--exceed',
                                    'tercapai' => 'dash-prod-pill--achieved',
                                    'kurang_dari_target' => 'dash-prod-pill--below',
                                    'dibatalkan' => 'dash-prod-pill--cancelled',
                                    default => 'dash-prod-pill--pending',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <p class="dash-instansi-name">{{ $recKry?->nama_lengkap ?? '-' }}</p>
                                    <p class="dash-instansi-sub">
                                        {{ $recKry?->nomor_identitas ?? '-' }} &bull; <strong>{{ $recKry?->bagian ?? '-' }}</strong>
                                    </p>
                                </td>
                                <td>
                                    @if($recPesanan)
                                        <a href="{{ route('target-produksi.index', ['tanggal' => $selectedTanggalVal, 'pesanan_id' => $recPesanan->id]) }}" class="dash-spk-link">
                                            {{ $recPesanan->kode_pesanan }}
                                        </a>
                                    @else
                                        <span>-</span>
                                    @endif
                                    <p class="dash-instansi-sub">{{ $recPesanan?->pelanggan?->nama_instansi ?? '-' }}</p>
                                </td>
                                <td class="dash-items-cell">{{ $recDetail?->nama_item ?? '-' }}</td>
                                <td class="dash-qty-cell">{{ number_format($rec->target_pcs, 0, ',', '.') }} Pcs</td>
                                <td class="dash-qty-cell">{{ number_format($rec->realisasi_target_pcs, 0, ',', '.') }} Pcs</td>
                                <td class="dash-qty-cell">
                                    @if($rec->pcs_tambahan_lembur > 0)
                                        <span class="dash-extra-pill">+{{ number_format($rec->pcs_tambahan_lembur, 0, ',', '.') }} Pcs</span>
                                    @else
                                        <span class="dash-muted-zero">0 Pcs</span>
                                    @endif
                                </td>
                                <td class="dash-qty-cell">{{ number_format($rec->total_hasil_pcs, 0, ',', '.') }} Pcs</td>
                                <td>
                                    <span class="dash-status-pill {{ $recStatusClass }}">
                                        {{ $rec->status_label }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty-state empty-state--with-action">
                <p>Belum ada catatan produksi karyawan pada <strong>{{ $activeDate->translatedFormat('l, d F Y') }}</strong>{{ ($bagianFilter ?? '') !== '' ? ' untuk bagian ' . $bagianFilter : '' }}.</p>
                <a href="{{ route('target-produksi.index', ['tanggal' => $selectedTanggalVal]) }}" class="panel-action-link">
                    <span>Catat Produksi untuk Tanggal Ini</span>
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>
        @endif
    </section>

    <!-- Panel 2: Pantauan Pesanan B2B Terbaru (SPK) -->
    <section class="panel-card">
        <div class="panel-header-row">
            <div>
                <h2 class="panel-title">Pantauan Pesanan B2B Terbaru (SPK)</h2>
                <p class="panel-subtitle">Ringkasan 5 pesanan instansi terbaru beserta keterhubungan data pengukuran dan catatan produksi.</p>
            </div>
            <a href="{{ route('pesanan.index') }}" class="panel-action-link">
                <span>Kelola Semua Pesanan</span>
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>
        </div>

        @if(isset($recentPesanans) && $recentPesanans->isNotEmpty())
            <div class="dash-table-wrap">
                <table class="dash-orders-table">
                    <thead>
                        <tr>
                            <th>Kode SPK</th>
                            <th>Instansi Pemesan</th>
                            <th>Rincian Busana</th>
                            <th>Total Qty</th>
                            <th>Data Ukuran</th>
                            <th>Produksi</th>
                            <th>Tenggat</th>
                            <th>Status Pesanan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($recentPesanans as $pesanan)
                            @php
                                $itemNames = $pesanan->detailPesanans->pluck('nama_item')->filter()->take(2)->implode(', ');
                                if ($pesanan->detailPesanans->count() > 2) {
                                    $itemNames .= ' (+' . ($pesanan->detailPesanans->count() - 2) . ')';
                                }
                                $measuredCount = (int) $pesanan->detailPesanans->sum('data_pengukurans_count');
                                $prodCount = (int) $pesanan->detailPesanans->sum('produksi_aktif_count');
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('pesanan.index', ['q' => $pesanan->kode_pesanan]) }}" class="dash-spk-link">
                                        {{ $pesanan->kode_pesanan }}
                                    </a>
                                </td>
                                <td>
                                    <p class="dash-instansi-name">{{ $pesanan->pelanggan?->nama_instansi ?? '-' }}</p>
                                    <p class="dash-instansi-sub">{{ $pesanan->pelanggan?->nama_kontak_person ?? '' }}</p>
                                </td>
                                <td class="dash-items-cell">{{ $itemNames !== '' ? $itemNames : '-' }}</td>
                                <td class="dash-qty-cell">{{ number_format($pesanan->total_qty, 0, ',', '.') }} Pcs</td>
                                <td>
                                    <a href="{{ route('pengukuran.index', ['pesanan_id' => $pesanan->id]) }}" class="dash-measure-link">
                                        {{ number_format($measuredCount, 0, ',', '.') }} Terukur
                                    </a>
                                </td>
                                <td>
                                    <a href="{{ route('target-produksi.index', ['tanggal' => 'all', 'pesanan_id' => $pesanan->id]) }}" class="dash-prod-link" title="Lihat seluruh riwayat produksi {{ $pesanan->kode_pesanan }}">
                                        Riwayat ({{ number_format($prodCount, 0, ',', '.') }}) &rarr;
                                    </a>
                                </td>
                                <td class="dash-date-cell">{{ $pesanan->deadline_produksi ? $pesanan->deadline_produksi->translatedFormat('d M Y') : '-' }}</td>
                                <td>
                                    <span class="dash-status-pill dash-status-pill--{{ $pesanan->status_pesanan }}">
                                        {{ $pesanan->status_label }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty-state">
                Belum ada data pesanan yang tercatat saat ini.
            </div>
        @endif
    </section>

</div>
@endsection
