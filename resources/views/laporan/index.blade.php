@extends('layouts.admin')

@section('title', 'Laporan Operasional')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/laporan.css') }}">
@endpush

@section('content')
@php
    $activeTab = $filters['tab'] ?? 'produksi';
    $baseDateQuery = $filters['periode'] === 'all'
        ? ['periode' => 'all']
        : array_filter(['dari' => $filters['dari'], 'sampai' => $filters['sampai']]);

    $exportParams = array_filter([
        'tab' => $activeTab,
        'periode' => $filters['periode'] === 'all' ? 'all' : null,
        'dari' => $filters['periode'] === 'all' ? null : $filters['dari'],
        'sampai' => $filters['periode'] === 'all' ? null : $filters['sampai'],
        'q' => $filters['q'] !== '' ? $filters['q'] : null,
        'bagian' => $filters['bagian'] !== '' ? $filters['bagian'] : null,
        'status' => $filters['status'] !== '' ? $filters['status'] : null,
    ]);

    $exportExcelUrl = route('laporan.export-excel', $exportParams);
    $totals = $activeReport['totals'] ?? [];
    $rows = $activeReport['rows'] ?? [];

    $preset7Start = now()->subDays(6)->toDateString();
    $preset30Start = now()->subDays(29)->toDateString();
    $presetMonthStart = now()->startOfMonth()->toDateString();
    $presetMonthEnd = now()->endOfMonth()->toDateString();
    $todayStr = now()->toDateString();

    $isPreset7 = $filters['periode'] !== 'all' && $filters['dari'] === $preset7Start && $filters['sampai'] === $todayStr;
    $isPreset30 = $filters['periode'] !== 'all' && $filters['dari'] === $preset30Start && $filters['sampai'] === $todayStr;
    $isPresetMonth = $filters['periode'] !== 'all' && $filters['dari'] === $presetMonthStart && $filters['sampai'] === $presetMonthEnd;
    $isPresetAll = $filters['periode'] === 'all';
@endphp

<div class="laporan-page" id="laporanPageRoot">
    <!-- Header Halaman -->
    <header class="page-header">
        <div>
            <p class="page-eyebrow">OPERASIONAL / LAPORAN</p>
            <h1 class="page-title">Laporan Operasional</h1>
            <p class="page-subtitle">
                Rekapitulasi produksi, pesanan, dan penggajian dengan ekspor Excel dan PDF.
            </p>
        </div>

        <div class="page-actions">
            <button type="button" class="btn btn-outline" id="btnOpenPrintModal">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Cetak Dokumen</span>
            </button>

            <a href="{{ $exportExcelUrl }}" class="btn btn-primary">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Ekspor Excel (.xlsx)</span>
            </a>
        </div>
    </header>

    <!-- Navigasi 3 Tab Laporan -->
    <nav class="laporan-tabs" aria-label="Jenis Laporan Operasional">
        <a
            href="{{ route('laporan.index', array_merge(['tab' => 'produksi'], $baseDateQuery)) }}"
            class="laporan-tab {{ $activeTab === 'produksi' ? 'is-active' : '' }}"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Rekap Produksi Karyawan</span>
            <span class="tab-count-pill">{{ number_format($tabCounts['produksi'] ?? 0, 0, ',', '.') }}</span>
        </a>

        <a
            href="{{ route('laporan.index', array_merge(['tab' => 'pesanan'], $baseDateQuery)) }}"
            class="laporan-tab {{ $activeTab === 'pesanan' ? 'is-active' : '' }}"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
            </svg>
            <span>Ringkasan Pesanan &amp; SPK</span>
            <span class="tab-count-pill">{{ number_format($tabCounts['pesanan'] ?? 0, 0, ',', '.') }}</span>
        </a>

        <a
            href="{{ route('laporan.index', array_merge(['tab' => 'penggajian'], $baseDateQuery)) }}"
            class="laporan-tab {{ $activeTab === 'penggajian' ? 'is-active' : '' }}"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
            <span>Rekapitulasi Penggajian</span>
            <span class="tab-count-pill">{{ number_format($tabCounts['penggajian'] ?? 0, 0, ',', '.') }}</span>
        </a>
    </nav>

    <!-- 3 Kartu Ringkasan KPI Kontekstual per Tab -->
    <section class="laporan-kpi-grid">
        @if($activeTab === 'produksi')
            <article class="kpi-card">
                <span class="kpi-label">KARYAWAN BERKONTRIBUSI</span>
                <div class="kpi-value-row">
                    <p class="kpi-value">{{ number_format($totals['total_karyawan'] ?? 0, 0, ',', '.') }}</p>
                    <span class="kpi-unit">dari {{ number_format($totals['total_karyawan_aktif'] ?? 0, 0, ',', '.') }} Aktif</span>
                </div>
                <p class="kpi-sub">{{ number_format($totals['total_catatan'] ?? 0, 0, ',', '.') }} catatan kerja &bull; {{ number_format($totals['active_days'] ?? 0, 0, ',', '.') }} hari produksi</p>
            </article>

            <article class="kpi-card">
                <span class="kpi-label">TOTAL OUTPUT PRODUKSI</span>
                <div class="kpi-value-row">
                    <p class="kpi-value">{{ number_format($totals['total_output'] ?? 0, 0, ',', '.') }}</p>
                    <span class="kpi-unit">Pcs</span>
                </div>
                <p class="kpi-sub">
                    Lintas 5 divisi &bull; <strong>{{ number_format($totals['total_normal'] ?? 0, 0, ',', '.') }}</strong> Normal &bull;
                    <strong class="text-indigo">+{{ number_format($totals['total_ekstra'] ?? 0, 0, ',', '.') }}</strong> Ekstra ({{ number_format((float) ($totals['persentase'] ?? 0), 1, ',', '.') }}%)
                </p>
            </article>

            <article class="kpi-card">
                <span class="kpi-label">ESTIMASI NILAI UPAH BORONGAN</span>
                <div class="kpi-value-row">
                    <p class="kpi-value kpi-value--money">Rp {{ number_format((float) ($totals['total_estimasi_upah'] ?? 0), 0, ',', '.') }}</p>
                </div>
                <p class="kpi-sub">
                    Rata-rata <strong>Rp {{ number_format((float) ($totals['avg_upah_per_karyawan'] ?? 0), 0, ',', '.') }}/karyawan</strong> &bull;
                    <strong>{{ number_format($totals['avg_per_day'] ?? 0, 0, ',', '.') }} Pcs/hari</strong>
                </p>
            </article>
        @elseif($activeTab === 'pesanan')
            <article class="kpi-card">
                <span class="kpi-label">TOTAL PESANAN B2B (SPK)</span>
                <div class="kpi-value-row">
                    <p class="kpi-value">{{ number_format($totals['total_pesanan'] ?? 0, 0, ',', '.') }}</p>
                    <span class="kpi-unit">SPK</span>
                </div>
                <p class="kpi-sub">
                    {{ number_format($totals['count_aktif'] ?? 0, 0, ',', '.') }} berjalan &bull; {{ number_format($totals['count_selesai'] ?? 0, 0, ',', '.') }} selesai / dikirim
                </p>
            </article>

            <article class="kpi-card">
                <span class="kpi-label">TOTAL VOLUME PESANAN</span>
                <div class="kpi-value-row">
                    <p class="kpi-value">{{ number_format($totals['total_qty'] ?? 0, 0, ',', '.') }}</p>
                    <span class="kpi-unit">Pcs</span>
                </div>
                <p class="kpi-sub">
                    Rata-rata progres <strong>{{ number_format((float) ($totals['avg_progres'] ?? 0), 1, ',', '.') }}%</strong> &bull; {{ number_format($totals['total_pengukuran'] ?? 0, 0, ',', '.') }} profil ukuran terdata
                </p>
            </article>

            <article class="kpi-card">
                <span class="kpi-label">ESTIMASI BIAYA BORONGAN</span>
                <div class="kpi-value-row">
                    <p class="kpi-value kpi-value--money">Rp {{ number_format((float) ($totals['total_estimasi_borongan'] ?? 0), 0, ',', '.') }}</p>
                </div>
                <p class="kpi-sub">
                    Est. omzet katalog <strong>Rp {{ number_format((float) ($totals['total_estimasi_omzet'] ?? 0), 0, ',', '.') }}</strong> (porsi upah {{ number_format((float) ($totals['porsi_upah_persen'] ?? 0), 1, ',', '.') }}%)
                </p>
            </article>
        @else
            <article class="kpi-card">
                <span class="kpi-label">TOTAL SLIP GAJI TERCATAT</span>
                <div class="kpi-value-row">
                    <p class="kpi-value">{{ number_format($totals['total_slip'] ?? 0, 0, ',', '.') }}</p>
                    <span class="kpi-unit">Slip ({{ number_format($totals['total_karyawan'] ?? 0, 0, ',', '.') }} Karyawan)</span>
                </div>
                <p class="kpi-sub">
                    {{ number_format($totals['count_dibayar'] ?? 0, 0, ',', '.') }} sudah dibayar &bull; {{ number_format($totals['count_pending'] ?? 0, 0, ',', '.') }} menunggu
                </p>
            </article>

            <article class="kpi-card">
                <span class="kpi-label">TOTAL OUTPUT TERGAJI</span>
                <div class="kpi-value-row">
                    <p class="kpi-value">{{ number_format($totals['total_pcs'] ?? 0, 0, ',', '.') }}</p>
                    <span class="kpi-unit">Pcs</span>
                </div>
                <p class="kpi-sub">
                    <strong>{{ number_format($totals['total_normal'] ?? 0, 0, ',', '.') }}</strong> Normal &bull;
                    <strong class="text-indigo">+{{ number_format($totals['total_lembur'] ?? 0, 0, ',', '.') }}</strong> Ekstra / Lembur
                </p>
            </article>

            <article class="kpi-card">
                <span class="kpi-label">TOTAL PENGELUARAN GAJI BERSIH</span>
                <div class="kpi-value-row">
                    <p class="kpi-value kpi-value--money">Rp {{ number_format((float) ($totals['total_penghasilan'] ?? 0), 0, ',', '.') }}</p>
                </div>
                <p class="kpi-sub">
                    Rata-rata <strong>Rp {{ number_format((float) ($totals['avg_per_karyawan'] ?? 0), 0, ',', '.') }}/karyawan</strong> &bull;
                    Bonus <strong>Rp {{ number_format((float) ($totals['total_bonus'] ?? 0), 0, ',', '.') }}</strong>
                </p>
            </article>
        @endif
    </section>

    <!-- Panel Filter & Rentang Tanggal -->
    <section class="filter-bar-card">
        <form action="{{ route('laporan.index') }}" method="GET" class="laporan-filter-form" id="laporanFilterForm">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <input type="hidden" name="periode" id="laporanPeriodeMode" value="{{ $filters['periode'] }}">

            <div class="filter-top-row">
                <div class="search-box">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input
                        type="text"
                        name="q"
                        value="{{ $filters['q'] ?? '' }}"
                        placeholder="{{ $activeTab === 'pesanan' ? 'Cari kode SPK, instansi, atau item...' : ($activeTab === 'penggajian' ? 'Cari karyawan, ID, atau kode slip...' : 'Cari nama karyawan, ID, atau SPK...') }}"
                        class="search-input"
                    >
                </div>

                <div class="date-range-group">
                    <input
                        type="date"
                        name="dari"
                        id="filterDari"
                        value="{{ $filters['dari'] ?? '' }}"
                        class="date-input"
                        aria-label="Tanggal mulai"
                    >
                    <span class="date-sep">s/d</span>
                    <input
                        type="date"
                        name="sampai"
                        id="filterSampai"
                        value="{{ $filters['sampai'] ?? '' }}"
                        class="date-input"
                        aria-label="Tanggal selesai"
                    >
                </div>

                @if($activeTab === 'produksi' || $activeTab === 'penggajian')
                    <select name="bagian" class="filter-select js-auto-submit" aria-label="Filter divisi kerja">
                        <option value="">Semua Divisi</option>
                        @foreach($bagianOptions ?? [] as $bagKey => $bagDesc)
                            <option value="{{ $bagKey }}" {{ ($filters['bagian'] ?? '') === $bagKey ? 'selected' : '' }}>
                                {{ $bagKey }}
                            </option>
                        @endforeach
                    </select>
                @endif

                @if($activeTab === 'pesanan')
                    <select name="status" class="filter-select js-auto-submit" aria-label="Filter status pesanan">
                        <option value="">Semua Status</option>
                        @foreach($pesananStatusOptions ?? [] as $stKey => $stLabel)
                            <option value="{{ $stKey }}" {{ ($filters['status'] ?? '') === $stKey ? 'selected' : '' }}>
                                {{ $stLabel }}
                            </option>
                        @endforeach
                    </select>
                @elseif($activeTab === 'penggajian')
                    <select name="status" class="filter-select js-auto-submit" aria-label="Filter status pembayaran">
                        <option value="">Semua Status</option>
                        @foreach($penggajianStatusOptions ?? [] as $stKey => $stLabel)
                            <option value="{{ $stKey }}" {{ ($filters['status'] ?? '') === $stKey ? 'selected' : '' }}>
                                {{ $stLabel }}
                            </option>
                        @endforeach
                    </select>
                @endif

                <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
            </div>

            <div class="filter-presets-row">
                <span class="presets-label">Pintasan Periode:</span>
                <div class="presets-group">
                    <a
                        href="{{ route('laporan.index', array_filter(['tab' => $activeTab, 'dari' => $preset7Start, 'sampai' => $todayStr, 'bagian' => $filters['bagian'], 'status' => $filters['status'], 'q' => $filters['q']])) }}"
                        class="preset-pill {{ $isPreset7 ? 'is-active' : '' }}"
                    >7 Hari Terakhir</a>

                    <a
                        href="{{ route('laporan.index', array_filter(['tab' => $activeTab, 'dari' => $preset30Start, 'sampai' => $todayStr, 'bagian' => $filters['bagian'], 'status' => $filters['status'], 'q' => $filters['q']])) }}"
                        class="preset-pill {{ $isPreset30 ? 'is-active' : '' }}"
                    >30 Hari Terakhir</a>

                    <a
                        href="{{ route('laporan.index', array_filter(['tab' => $activeTab, 'dari' => $presetMonthStart, 'sampai' => $presetMonthEnd, 'bagian' => $filters['bagian'], 'status' => $filters['status'], 'q' => $filters['q']])) }}"
                        class="preset-pill {{ $isPresetMonth ? 'is-active' : '' }}"
                    >Bulan Ini</a>

                    <a
                        href="{{ route('laporan.index', array_filter(['tab' => $activeTab, 'periode' => 'all', 'bagian' => $filters['bagian'], 'status' => $filters['status'], 'q' => $filters['q']])) }}"
                        class="preset-pill {{ $isPresetAll ? 'is-active' : '' }}"
                    >Semua Periode</a>
                </div>

                @if($filters['q'] !== '' || $filters['bagian'] !== '' || $filters['status'] !== '')
                    <a href="{{ route('laporan.index', array_merge(['tab' => $activeTab], $baseDateQuery)) }}" class="reset-filter-link">Reset Filter</a>
                @endif
            </div>
        </form>
    </section>

    <!-- Kartu Tabel Rekapitulasi Utama -->
    <section class="table-card">
        <div class="table-card-head">
            <div class="table-card-title-wrap">
                <h2 class="table-card-title">{{ $activeReport['title'] }}</h2>
                <span class="table-card-period">&bull; Periode {{ $filters['periode_label'] }}</span>
            </div>
            <div class="table-card-meta">
                <span class="live-sync-pill">Data Riil Basis Data</span>
                <span class="sync-time-text">Sinkron {{ $generatedAt }}</span>
            </div>
        </div>

        <div class="table-responsive">
            @if($activeTab === 'produksi')
                <table class="laporan-table">
                    <thead>
                        <tr>
                            <th class="col-no">NO</th>
                            <th>KARYAWAN</th>
                            <th>DIVISI</th>
                            <th>SPK TERKAIT</th>
                            <th class="col-num">TARGET</th>
                            <th class="col-num">NORMAL</th>
                            <th class="col-num">LEMBUR</th>
                            <th class="col-num">TOTAL OUTPUT</th>
                            <th class="col-num">CAPAIAN</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $idx => $item)
                            <tr>
                                <td class="col-no">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</td>
                                <td>
                                    <a href="{{ route('target-produksi.index', ['tanggal' => 'all', 'q' => $item['nomor_identitas']]) }}" class="cell-link" title="Lihat riwayat produksi {{ $item['nama_karyawan'] }}">
                                        {{ $item['nama_karyawan'] }}
                                    </a>
                                    <p class="cell-sub">{{ $item['nomor_identitas'] }} &bull; {{ $item['hari_kerja'] }} hari kerja</p>
                                </td>
                                <td>
                                    <span class="divisi-pill">{{ $item['bagian'] }}</span>
                                </td>
                                <td class="cell-spk">{{ $item['spk_summary'] }}</td>
                                <td class="col-num">{{ number_format($item['target_pcs'], 0, ',', '.') }} Pcs</td>
                                <td class="col-num">{{ number_format($item['normal_pcs'], 0, ',', '.') }} Pcs</td>
                                <td class="col-num">
                                    @if($item['ekstra_pcs'] > 0)
                                        <span class="text-indigo-bold">+{{ number_format($item['ekstra_pcs'], 0, ',', '.') }} Pcs</span>
                                    @else
                                        <span class="text-muted-zero">0 Pcs</span>
                                    @endif
                                </td>
                                <td class="col-num"><strong>{{ number_format($item['total_output'], 0, ',', '.') }} Pcs</strong></td>
                                <td class="col-num">
                                    <span class="pct-pill {{ $item['persentase'] >= 100 ? 'pct-pill--good' : 'pct-pill--warn' }}">
                                        {{ number_format($item['persentase'], 1, ',', '.') }}%
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9">
                                    <div class="empty-state">Tidak ada catatan produksi pada periode dan filter yang dipilih.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(! empty($rows))
                        <tfoot>
                            <tr class="total-row">
                                <td colspan="4">Total Akumulasi Produksi ({{ number_format($totals['total_karyawan'] ?? 0, 0, ',', '.') }} Karyawan Terpilih)</td>
                                <td class="col-num">{{ number_format($totals['total_target'] ?? 0, 0, ',', '.') }} Pcs</td>
                                <td class="col-num">{{ number_format($totals['total_normal'] ?? 0, 0, ',', '.') }} Pcs</td>
                                <td class="col-num text-indigo-bold">+{{ number_format($totals['total_ekstra'] ?? 0, 0, ',', '.') }} Pcs</td>
                                <td class="col-num text-navy-bold">{{ number_format($totals['total_output'] ?? 0, 0, ',', '.') }} Pcs</td>
                                <td class="col-num">
                                    <span class="pct-pill {{ ($totals['persentase'] ?? 0) >= 100 ? 'pct-pill--good' : 'pct-pill--warn' }}">
                                        {{ number_format($totals['persentase'] ?? 0, 1, ',', '.') }}%
                                    </span>
                                </td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            @elseif($activeTab === 'pesanan')
                <table class="laporan-table">
                    <thead>
                        <tr>
                            <th class="col-no">NO</th>
                            <th>KODE SPK</th>
                            <th>INSTANSI / PELANGGAN</th>
                            <th>ITEM &amp; KUANTITAS</th>
                            <th class="col-num">UKURAN</th>
                            <th class="col-num">PROGRES</th>
                            <th class="col-num">EST. BORONGAN</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $idx => $item)
                            <tr>
                                <td class="col-no">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</td>
                                <td>
                                    <a href="{{ route('pesanan.index', ['q' => $item['kode_pesanan']]) }}" class="cell-link">{{ $item['kode_pesanan'] }}</a>
                                    <p class="cell-sub">Tenggat: {{ $item['deadline_label'] }}</p>
                                </td>
                                <td>
                                    <p class="cell-primary">{{ $item['nama_instansi'] }}</p>
                                    <p class="cell-sub">{{ $item['kategori_instansi'] }} &bull; Masuk {{ $item['tanggal_pesanan_label'] }}</p>
                                </td>
                                <td>
                                    <p class="cell-primary">{{ number_format($item['total_qty'], 0, ',', '.') }} Pcs ({{ $item['jumlah_item'] }} model)</p>
                                    <p class="cell-sub">{{ $item['ringkasan_item'] }}</p>
                                </td>
                                <td class="col-num">{{ number_format($item['jumlah_pengukuran'], 0, ',', '.') }} org</td>
                                <td class="col-num">
                                    <span class="pct-pill {{ $item['progres_persen'] >= 100 ? 'pct-pill--good' : 'pct-pill--info' }}">
                                        {{ $item['progres_persen'] }}%
                                    </span>
                                </td>
                                <td class="col-num"><strong>Rp {{ number_format($item['estimasi_borongan'], 0, ',', '.') }}</strong></td>
                                <td>
                                    @php
                                        $orderStatusClass = $item['status_pesanan'] === 'pending'
                                            ? 'status-pill--order-pending'
                                            : 'status-pill--' . $item['status_pesanan'];
                                    @endphp
                                    <span class="status-pill {{ $orderStatusClass }}">{{ $item['status_label'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">Tidak ada pesanan B2B pada periode dan filter yang dipilih.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(! empty($rows))
                        <tfoot>
                            <tr class="total-row">
                                <td colspan="3">Total Akumulasi ({{ number_format($totals['total_pesanan'] ?? 0, 0, ',', '.') }} Pesanan Terpilih)</td>
                                <td><strong>{{ number_format($totals['total_qty'] ?? 0, 0, ',', '.') }} Pcs</strong></td>
                                <td class="col-num">{{ number_format($totals['total_pengukuran'] ?? 0, 0, ',', '.') }} org</td>
                                <td class="col-num">Rata-rata {{ number_format($totals['avg_progres'] ?? 0, 1, ',', '.') }}%</td>
                                <td class="col-num text-navy-bold">Rp {{ number_format((float) ($totals['total_estimasi_borongan'] ?? 0), 0, ',', '.') }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            @else
                <table class="laporan-table">
                    <thead>
                        <tr>
                            <th class="col-no">NO</th>
                            <th>KARYAWAN &amp; SLIP</th>
                            <th>DIVISI &amp; PERIODE</th>
                            <th class="col-num">OUTPUT</th>
                            <th class="col-num">GAJI POKOK</th>
                            <th class="col-num">BONUS EKSTRA</th>
                            <th class="col-num">TOTAL DITERIMA</th>
                            <th>STATUS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $idx => $item)
                            <tr>
                                <td class="col-no">{{ str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT) }}</td>
                                <td>
                                    <a href="{{ route('penggajian.show', $item['penggajian_id']) }}" class="cell-link">{{ $item['nama_karyawan'] }}</a>
                                    <p class="cell-sub">{{ $item['nomor_identitas'] }} &bull; {{ $item['kode_slip'] }}</p>
                                </td>
                                <td>
                                    <span class="divisi-pill">{{ $item['bagian'] }} ({{ $item['bobot_label'] }}%)</span>
                                    <p class="cell-sub">{{ $item['periode_label'] }}</p>
                                </td>
                                <td class="col-num">
                                    <strong>{{ number_format($item['total_pcs'], 0, ',', '.') }} Pcs</strong>
                                    <p class="cell-sub">{{ number_format($item['pcs_normal'], 0, ',', '.') }} + {{ number_format($item['pcs_lembur'], 0, ',', '.') }} ekstra</p>
                                </td>
                                <td class="col-num">Rp {{ number_format($item['gaji_pokok'], 0, ',', '.') }}</td>
                                <td class="col-num">
                                    @if($item['bonus_lembur'] > 0)
                                        <span class="text-emerald-bold">+Rp {{ number_format($item['bonus_lembur'], 0, ',', '.') }}</span>
                                    @else
                                        <span class="text-muted-zero">Rp 0</span>
                                    @endif
                                </td>
                                <td class="col-num">
                                    <strong>Rp {{ number_format($item['total_penghasilan'], 0, ',', '.') }}</strong>
                                    @if($item['potongan'] > 0)
                                        <p class="cell-sub text-crimson">Pot: -Rp {{ number_format($item['potongan'], 0, ',', '.') }}</p>
                                    @endif
                                </td>
                                <td>
                                    <span class="status-pill {{ $item['status_pembayaran'] === 'dibayar' ? 'status-pill--paid' : 'status-pill--pending' }}">
                                        {{ $item['status_label'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <div class="empty-state">Tidak ada slip penggajian pada periode dan filter yang dipilih.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if(! empty($rows))
                        <tfoot>
                            <tr class="total-row">
                                <td colspan="3">Total Akumulasi Penggajian ({{ number_format($totals['total_slip'] ?? 0, 0, ',', '.') }} Slip Terpilih)</td>
                                <td class="col-num">{{ number_format($totals['total_pcs'] ?? 0, 0, ',', '.') }} Pcs</td>
                                <td class="col-num">Rp {{ number_format((float) ($totals['total_gaji_pokok'] ?? 0), 0, ',', '.') }}</td>
                                <td class="col-num text-emerald-bold">+Rp {{ number_format((float) ($totals['total_bonus'] ?? 0), 0, ',', '.') }}</td>
                                <td class="col-num text-navy-bold">Rp {{ number_format((float) ($totals['total_penghasilan'] ?? 0), 0, ',', '.') }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            @endif
        </div>

        <div class="table-card-footer">
            @if($activeTab === 'produksi')
                <span>
                    Menampilkan <strong>{{ number_format($totals['total_karyawan'] ?? 0, 0, ',', '.') }}</strong> karyawan berkontribusi &bull;
                    Rata-rata <strong>{{ number_format($totals['avg_per_day'] ?? 0, 0, ',', '.') }} Pcs/hari</strong> produksi aktif
                </span>
            @elseif($activeTab === 'pesanan')
                <span>
                    Menampilkan <strong>{{ number_format($totals['total_pesanan'] ?? 0, 0, ',', '.') }}</strong> pesanan B2B &bull;
                    Total kuantitas <strong>{{ number_format($totals['total_qty'] ?? 0, 0, ',', '.') }} Pcs</strong>
                </span>
            @else
                <span>
                    Menampilkan <strong>{{ number_format($totals['total_slip'] ?? 0, 0, ',', '.') }}</strong> slip gaji ({{ number_format($totals['total_karyawan'] ?? 0, 0, ',', '.') }} karyawan) &bull;
                    {{ number_format($totals['count_dibayar'] ?? 0, 0, ',', '.') }} sudah dibayar
                </span>
            @endif
            <span>Periode: <strong>{{ $filters['periode_label'] }}</strong></span>
        </div>
    </section>

    <!-- Banner Informasi Ekspor & Pintasan Modul Terkait -->
    <section class="export-info-banner">
        <div class="export-info-left">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <p>
                @if($activeTab === 'produksi')
                    Format ekspor <strong>.xlsx</strong> menyertakan daftar SPK terkait, hari kerja aktif, capaian normal, lembur, persentase target, serta estimasi upah borongan sesuai bobot divisi aktif.
                @elseif($activeTab === 'pesanan')
                    Format ekspor <strong>.xlsx</strong> menyertakan seluruh kode SPK, instansi pemesan, rincian item busana, progres pengerjaan 5 divisi, dan estimasi nilai borongan.
                @else
                    Format ekspor <strong>.xlsx</strong> menyertakan kode slip, periode kerja, rincian gaji pokok, bonus lembur, potongan, metode pembayaran, dan status pencairan gaji.
                @endif
            </p>
        </div>

        @if($activeTab === 'produksi')
            <a href="{{ route('target-produksi.index') }}" class="export-info-link">Kelola di Produksi &rarr;</a>
        @elseif($activeTab === 'pesanan')
            <a href="{{ route('pesanan.index') }}" class="export-info-link">Kelola di Pesanan &rarr;</a>
        @else
            <a href="{{ route('penggajian.index') }}" class="export-info-link">Kelola di Penggajian &rarr;</a>
        @endif
    </section>
</div>

@include('laporan.partials.modal-print')
@endsection

@push('scripts')
    <script src="{{ asset('js/laporan.js') }}"></script>
@endpush
