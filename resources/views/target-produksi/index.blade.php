@extends('layouts.admin')

@section('title', 'Produksi & Target Harian')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/target-produksi.css') }}">
@endpush

@section('content')
@php
    $routeIndex = Route::has('target-produksi.index') ? route('target-produksi.index') : '#';
    $routeBulk = Route::has('target-produksi.bulk-action') ? route('target-produksi.bulk-action') : '#';
    $routeExport = Route::has('target-produksi.export') ? route('target-produksi.export', array_filter($filters ?? [])) : '#';
    $selectedTanggal = $filters['tanggal'] ?? now()->toDateString();
    $isAllDates = $selectedTanggal === '';
    $activeDateObj = ! $isAllDates ? \Carbon\Carbon::parse($selectedTanggal) : null;
    $prevDate = $activeDateObj ? $activeDateObj->copy()->subDay()->toDateString() : now()->subDay()->toDateString();
    $nextDate = $activeDateObj ? $activeDateObj->copy()->addDay()->toDateString() : now()->addDay()->toDateString();
    $dateDisplayLabel = $activeDateObj
        ? ($activeDateObj->isToday() ? 'Hari ini • ' . $activeDateObj->translatedFormat('l, d M Y') : $activeDateObj->translatedFormat('l, d M Y'))
        : 'Semua Tanggal';
@endphp

<div
    class="produksi-page"
    id="produksiPageRoot"
    data-open-modal="{{ $errors->any() ? old('_form_type', 'create') : '' }}"
    data-index-url="{{ $routeIndex }}"
>
    <!-- Header Halaman -->
    <header class="page-header">
        <div>
            <p class="page-eyebrow">OPERASIONAL / PRODUKSI</p>
            <h1 class="page-title">Produksi</h1>
            <p class="page-subtitle">
                Pencatatan dan pemantauan target produksi harian karyawan konveksi, hasil jahit normal, serta capaian ekstra untuk dasar perhitungan bonus.
            </p>
        </div>

        <div class="page-actions">
            <!-- Kalender Interaktif (Tetap mendukung tombol mundur/maju 1 hari) -->
            @include('partials.calendar-picker', [
                'pickerId' => 'produksiCalendarPicker',
                'formId' => 'produksiFilterForm',
                'inputId' => 'filterTanggalHidden',
                'selectedDate' => $selectedTanggal,
                'displayLabel' => $dateDisplayLabel,
                'prevUrl' => Route::has('target-produksi.index') ? route('target-produksi.index', array_filter(array_merge($filters ?? [], ['tanggal' => $prevDate]))) : '#',
                'nextUrl' => Route::has('target-produksi.index') ? route('target-produksi.index', array_filter(array_merge($filters ?? [], ['tanggal' => $nextDate]))) : '#',
                'allDatesUrl' => Route::has('target-produksi.index') ? route('target-produksi.index', array_filter(array_merge($filters ?? [], ['tanggal' => 'all']))) : null,
                'activeDates' => $activeProductionDates ?? [],
                'size' => 'md',
            ])

            <button type="button" id="btnOpenCreateProduksi" class="btn btn-primary">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Catat Produksi</span>
            </button>
        </div>
    </header>

    <!-- 3 Kartu KPI Ringkasan (Kontekstual sesuai Filter SPK / Divisi / Harian) -->
    @php
        $modeKpi = $kpiMode ?? 'daily';
        $spkOrder = $selectedPesananHistory['pesanan'] ?? null;
        $spkQty = (int) ($spkOrder?->total_qty ?? 0);
        $spkFinishedPcs = (int) ($selectedPesananHistory['finished_pcs'] ?? 0);
        $spkOverallPct = (float) ($selectedPesananHistory['overall_progress_pct'] ?? 0);
        $karyawanCountInScope = (int) ($stats['karyawan_aktif_count'] ?? 0);
    @endphp
    <section class="produksi-metrics">
        @if($modeKpi === 'spk_overview' && $spkOrder)
            <article class="kpi-card">
                <div class="kpi-head">
                    <span class="kpi-label">KUOTA PESANAN (SPK)</span>
                    <div class="kpi-icon kpi-icon--slate">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9" />
                        </svg>
                    </div>
                </div>
                <div class="kpi-value-row">
                    <p class="kpi-value">{{ number_format($spkQty, 0, ',', '.') }}</p>
                    <span class="kpi-unit">Pcs</span>
                </div>
                <p class="kpi-caption">Total kuantitas pesanan {{ $spkOrder->kode_pesanan }} ({{ $spkOrder->pelanggan?->nama_instansi ?? '-' }})</p>
            </article>

            <article class="kpi-card">
                <div class="kpi-head">
                    <span class="kpi-label">PROGRES PENYELESAIAN PESANAN</span>
                    <div class="kpi-icon kpi-icon--emerald">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div class="kpi-value-row">
                    <p class="kpi-value">{{ $spkOverallPct }}%</p>
                    <span class="kpi-unit">Selesai</span>
                    <span class="kpi-pill kpi-pill--emerald">{{ number_format($spkFinishedPcs, 0, ',', '.') }} / {{ number_format($spkQty, 0, ',', '.') }} Pcs siap</span>
                </div>
                <p class="kpi-caption">
                    Rata-rata progres 5 tahap divisi ({{ number_format($stats['total_hasil'] ?? 0, 0, ',', '.') }} total proses pengerjaan)
                </p>
            </article>
        @elseif($modeKpi === 'spk_division' && $spkOrder)
            @php
                $divKuotaPct = $spkQty > 0 ? min(100, round((($stats['total_hasil'] ?? 0) / $spkQty) * 100, 1)) : 0;
            @endphp
            <article class="kpi-card">
                <div class="kpi-head">
                    <span class="kpi-label">TARGET DIVISI {{ strtoupper($filters['bagian']) }}</span>
                    <div class="kpi-icon kpi-icon--slate">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9" />
                        </svg>
                    </div>
                </div>
                <div class="kpi-value-row">
                    <p class="kpi-value">{{ number_format($stats['total_target'] ?? 0, 0, ',', '.') }}</p>
                    <span class="kpi-unit">Pcs</span>
                </div>
                <p class="kpi-caption">Dari kuota {{ number_format($spkQty, 0, ',', '.') }} Pcs pada {{ $spkOrder->kode_pesanan }}</p>
            </article>

            <article class="kpi-card">
                <div class="kpi-head">
                    <span class="kpi-label">HASIL DIVISI {{ strtoupper($filters['bagian']) }}</span>
                    <div class="kpi-icon kpi-icon--emerald">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div class="kpi-value-row">
                    <p class="kpi-value">{{ number_format($stats['total_hasil'] ?? 0, 0, ',', '.') }}</p>
                    <span class="kpi-unit">/ {{ number_format($spkQty, 0, ',', '.') }} Pcs</span>
                    <span class="kpi-pill kpi-pill--emerald">{{ $divKuotaPct }}% kuota</span>
                </div>
                <p class="kpi-caption">
                    Realisasi divisi {{ $filters['bagian'] }} pada {{ $isAllDates ? 'keseluruhan SPK' : 'tanggal terpilih' }}
                </p>
            </article>
        @else
            <article class="kpi-card">
                <div class="kpi-head">
                    <span class="kpi-label">{{ $isAllDates ? 'AKUMULASI TARGET KERJA' : 'TARGET KERJA HARIAN' }}</span>
                    <div class="kpi-icon kpi-icon--slate">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9" />
                        </svg>
                    </div>
                </div>
                <div class="kpi-value-row">
                    <p class="kpi-value">{{ number_format($stats['total_target'] ?? 0, 0, ',', '.') }}</p>
                    <span class="kpi-unit">Pcs</span>
                </div>
                <p class="kpi-caption">
                    Target kerja {{ $karyawanCountInScope }} karyawan aktif pada periode terpilih
                </p>
            </article>

            <article class="kpi-card">
                <div class="kpi-head">
                    <span class="kpi-label">{{ $isAllDates ? 'AKUMULASI OUTPUT PROSES' : 'OUTPUT KERJA HARIAN' }}</span>
                    <div class="kpi-icon kpi-icon--emerald">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div class="kpi-value-row">
                    <p class="kpi-value">{{ number_format($stats['total_hasil'] ?? 0, 0, ',', '.') }}</p>
                    <span class="kpi-unit">Pcs</span>
                    <span class="kpi-pill kpi-pill--emerald">{{ $stats['persen_capaian'] ?? 0 }}% tercapai</span>
                </div>
                <p class="kpi-caption">
                    @if(! empty($filters['bagian']))
                        Akumulasi output divisi {{ $filters['bagian'] }} pada periode terpilih
                    @else
                        Akumulasi output {{ $karyawanCountInScope }} karyawan lintas divisi pada periode terpilih
                    @endif
                </p>
            </article>
        @endif

        <article class="kpi-card">
            <div class="kpi-head">
                <span class="kpi-label">TOTAL HASIL EKSTRA</span>
                <div class="kpi-icon kpi-icon--indigo">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="kpi-value-row">
                <p class="kpi-value">
                    {{ ($stats['total_ekstra'] ?? 0) > 0 ? '+' : '' }}{{ number_format($stats['total_ekstra'] ?? 0, 0, ',', '.') }}
                </p>
                <span class="kpi-unit">Pcs</span>
                @if(($stats['total_ekstra'] ?? 0) > 0)
                    <span class="kpi-pill kpi-pill--indigo">Di atas target</span>
                @else
                    <span class="kpi-pill kpi-pill--slate">Standar shift</span>
                @endif
            </div>
            <p class="kpi-caption">
                Estimasi bonus lembur: <strong>Rp {{ number_format($stats['total_bonus'] ?? 0, 0, ',', '.') }}</strong>
            </p>
        </article>
    </section>

    <!-- Panel Riwayat Pengerjaan Pesanan (Tampil saat memfilter 1 SPK/Instansi tertentu) -->
    @if(! empty($selectedPesananHistory))
        @php
            $histOrder = $selectedPesananHistory['pesanan'];
            $histFirst = $selectedPesananHistory['first_date'];
            $histLast = $selectedPesananHistory['last_date'];
            $histDivisi = $selectedPesananHistory['divisi_progress'] ?? [];
            $histItems = $selectedPesananHistory['item_breakdown'] ?? [];
            $histKaryawans = $selectedPesananHistory['karyawan_list'] ?? [];
        @endphp
        <section class="spk-history-card" aria-label="Ringkasan riwayat pengerjaan pesanan">
            <div class="spk-history-head">
                <div>
                    <div class="spk-history-title-row">
                        <span class="spk-history-eyebrow">RIWAYAT PENGERJAAN PESANAN</span>
                        <span class="spk-history-status spk-history-status--{{ $histOrder->status_pesanan }}">
                            {{ $histOrder->status_label }}
                        </span>
                    </div>
                    <h2 class="spk-history-title">
                        {{ $histOrder->kode_pesanan }} &mdash; {{ $histOrder->pelanggan?->nama_instansi ?? '-' }}
                    </h2>
                    <p class="spk-history-meta">
                        Tgl Pesan: <strong>{{ $histOrder->tanggal_pesanan?->translatedFormat('d M Y') ?? '-' }}</strong>
                        &bull; Tenggat: <strong>{{ $histOrder->deadline_produksi?->translatedFormat('d M Y') ?? '-' }}</strong>
                        &bull; Total Pesanan: <strong>{{ number_format($histOrder->total_qty, 0, ',', '.') }} Pcs</strong>
                        @if($histFirst && $histLast)
                            &bull; Rentang Produksi:
                            <strong>{{ $histFirst->translatedFormat('d M Y') }}</strong>
                            @if(! $histFirst->isSameDay($histLast))
                                s/d <strong>{{ $histLast->translatedFormat('d M Y') }}</strong>
                            @endif
                            ({{ $selectedPesananHistory['total_hari'] }} hari kerja &bull; {{ $selectedPesananHistory['total_catatan'] }} catatan)
                        @endif
                    </p>
                </div>

                <div class="spk-history-actions">
                    @if(! $isAllDates)
                        <a
                            href="{{ route('target-produksi.index', ['tanggal' => 'all', 'pesanan_id' => $histOrder->id]) }}"
                            class="btn btn-primary btn-sm"
                        >
                            Tampilkan Semua Hari Pengerjaan
                        </a>
                    @endif
                    <a
                        href="{{ route('target-produksi.index', $isAllDates ? ['tanggal' => 'all'] : ['tanggal' => $selectedTanggal]) }}"
                        class="btn btn-outline btn-sm"
                    >
                        Tutup Filter SPK
                    </a>
                </div>
            </div>

            <div class="spk-history-divisi-grid">
                @foreach($histDivisi as $divName => $divInfo)
                    <div class="spk-div-card">
                        <div class="spk-div-top">
                            <span class="spk-div-name">{{ $divName }}</span>
                            <span class="spk-div-pct">{{ $divInfo['percent'] }}%</span>
                        </div>
                        <div class="spk-div-bar">
                            <span class="spk-div-bar-fill {{ $divInfo['percent'] >= 100 ? 'is-complete' : '' }}" data-progress-pct="{{ $divInfo['percent'] }}"></span>
                        </div>
                        <span class="spk-div-qty">
                            {{ number_format($divInfo['done'], 0, ',', '.') }} / {{ number_format($divInfo['quota'], 0, ',', '.') }} Pcs
                        </span>
                    </div>
                @endforeach
            </div>

            @if(count($histItems) > 1)
                <div class="spk-item-breakdown">
                    <span class="spk-history-team-label">Rincian Progres per Model Pakaian ({{ count($histItems) }} Item):</span>
                    <div class="spk-item-table-wrap">
                        <table class="spk-item-table">
                            <thead>
                                <tr>
                                    <th>Model Pakaian</th>
                                    <th class="col-num">Kuota</th>
                                    @foreach(array_keys($histDivisi) as $divHeader)
                                        <th class="col-num">{{ $divHeader }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($histItems as $itemRow)
                                    <tr>
                                        <td class="spk-item-name">{{ $itemRow['nama_item'] }}</td>
                                        <td class="col-num"><strong>{{ number_format($itemRow['kuota'], 0, ',', '.') }} Pcs</strong></td>
                                        @foreach(array_keys($histDivisi) as $divCol)
                                            @php
                                                $doneItem = (int) ($itemRow['divisi'][$divCol] ?? 0);
                                                $isItemFull = $itemRow['kuota'] > 0 && $doneItem >= $itemRow['kuota'];
                                            @endphp
                                            <td class="col-num">
                                                <span class="spk-item-qty-pill {{ $isItemFull ? 'is-complete' : '' }}">
                                                    {{ number_format($doneItem, 0, ',', '.') }}/{{ number_format($itemRow['kuota'], 0, ',', '.') }}
                                                </span>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if(! empty($histKaryawans))
                <div class="spk-history-team">
                    <span class="spk-history-team-label">Karyawan Terlibat ({{ count($histKaryawans) }} Orang):</span>
                    <div class="spk-history-chips">
                        @foreach($histKaryawans as $member)
                            <span class="spk-member-chip">
                                <strong>{{ $member['nama'] }}</strong>
                                <span>({{ $member['bagian'] }} &bull; {{ number_format($member['total_pcs'], 0, ',', '.') }} Pcs &bull; {{ $member['hari_kerja'] }} hr)</span>
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>
    @endif

    <!-- Panel Daftar Target & Hasil Produksi Harian -->
    <section class="table-card">
        <div class="table-card-header">
            <div class="table-card-title-group">
                <h2 class="table-card-title">Daftar Target &amp; Hasil Produksi Harian</h2>
                <span class="count-pill">{{ $stats['total_catatan'] ?? 0 }} Catatan Tercatat</span>
            </div>

            <form action="{{ $routeIndex }}" method="GET" class="table-toolbar-form" id="produksiFilterForm">
                <input type="hidden" name="tanggal" id="filterTanggalHidden" value="{{ $selectedTanggal }}">

                <div class="search-box">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input
                        type="text"
                        name="q"
                        value="{{ $filters['q'] ?? '' }}"
                        placeholder="Cari nama karyawan atau SPK..."
                        class="search-input"
                    >
                </div>

                <select name="pesanan_id" class="filter-select filter-select--spk js-auto-submit" aria-label="Filter SPK">
                    <option value="">Semua SPK</option>
                    @foreach($pesanans ?? [] as $spk)
                        <option value="{{ $spk->id }}" {{ (string) ($filters['pesanan_id'] ?? '') === (string) $spk->id ? 'selected' : '' }}>
                            {{ $spk->kode_pesanan }} &mdash; {{ \Illuminate\Support\Str::limit($spk->pelanggan?->nama_instansi ?? '-', 18) }} ({{ $spk->status_label }})
                        </option>
                    @endforeach
                </select>

                <select name="bagian" class="filter-select js-auto-submit" aria-label="Filter divisi kerja">
                    <option value="">Semua Bagian</option>
                    @foreach($bagianOptions ?? \App\Models\Karyawan::BAGIAN_OPTIONS as $bagKey => $bagDesc)
                        <option value="{{ $bagKey }}" {{ ($filters['bagian'] ?? '') === $bagKey ? 'selected' : '' }}>
                            {{ $bagKey }}
                        </option>
                    @endforeach
                </select>

                <select name="status" class="filter-select js-auto-submit" aria-label="Filter status capaian">
                    <option value="">Semua Capaian</option>
                    @foreach($statusOptions ?? \App\Models\TargetProduksi::STATUS_OPTIONS as $stKey => $stLabel)
                        <option value="{{ $stKey }}" {{ ($filters['status'] ?? '') === $stKey ? 'selected' : '' }}>
                            {{ $stLabel }}
                        </option>
                    @endforeach
                </select>

                @if(! $isAllDates)
                    <a
                        href="{{ Route::has('target-produksi.index') ? route('target-produksi.index', ['tanggal' => 'all']) : '#' }}"
                        class="btn btn-outline btn-sm"
                        title="Tampilkan seluruh tanggal"
                    >
                        Semua Tanggal
                    </a>
                @else
                    <a
                        href="{{ $routeIndex }}"
                        class="btn btn-outline btn-sm"
                        title="Kembali ke hari ini"
                    >
                        Hari Ini
                    </a>
                @endif

                <a href="{{ $routeExport }}" class="btn btn-outline btn-sm">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>Ekspor</span>
                </a>
            </form>
        </div>

        <!-- Toolbar Aksi Massal -->
        <form id="bulkActionForm" action="{{ $routeBulk }}" method="POST" class="bulk-action-bar">
            @csrf
            <input type="hidden" name="action" id="bulkActionInput" value="">
            <div id="bulkHiddenIds"></div>

            <div class="bulk-action-info">
                <span class="bulk-count-pill" id="bulkSelectedCount">0</span>
                <span>catatan produksi dipilih</span>
            </div>

            <div class="bulk-action-buttons">
                <button type="button" class="btn btn-sm btn-outline js-bulk-trigger" data-bulk-action="cancel">
                    Batalkan Terpilih
                </button>
                <button type="button" class="btn btn-sm btn-danger-outline js-bulk-trigger" data-bulk-action="delete">
                    Hapus Terpilih
                </button>
                <button type="button" class="btn btn-sm btn-outline" id="btnClearBulkSelection">
                    Batal Pilih
                </button>
            </div>
        </form>

        <!-- Tabel Catatan Produksi -->
        <div class="table-responsive">
            <table class="produksi-table">
                <thead>
                    <tr>
                        <th class="col-check">
                            <input type="checkbox" id="selectAllProduksi" aria-label="Pilih semua catatan produksi">
                        </th>
                        <th>NO.</th>
                        <th>HARI / TANGGAL</th>
                        <th>KARYAWAN</th>
                        <th>SPK / MODEL PAKAIAN</th>
                        <th class="col-num">TARGET</th>
                        <th class="col-num">NORMAL</th>
                        <th class="col-num">HASIL EKSTRA</th>
                        <th class="col-num">TOTAL</th>
                        <th>STATUS CAPAIAN</th>
                        <th class="col-actions">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($targets ?? [] as $idx => $target)
                        @php
                            $detail = $target->detailPesanan;
                            $pesanan = $detail?->pesanan;
                            $karyawan = $target->karyawan;
                            $statusBadgeClass = match ($target->status_target) {
                                'melebihi_target' => 'status-pill--exceed',
                                'tercapai' => 'status-pill--achieved',
                                'kurang_dari_target' => 'status-pill--below',
                                'dibatalkan' => 'status-pill--cancelled',
                                default => 'status-pill--pending',
                            };
                            $updateUrl = Route::has('target-produksi.update') ? route('target-produksi.update', $target) : '#';
                            $deleteUrl = Route::has('target-produksi.destroy') ? route('target-produksi.destroy', $target) : '#';
                        @endphp
                        <tr
                            data-id="{{ $target->id }}"
                            data-kode="{{ $target->kode_produksi }}"
                            data-karyawan-id="{{ $target->karyawan_id }}"
                            data-karyawan-nama="{{ $karyawan?->nama_lengkap ?? '-' }}"
                            data-detail-id="{{ $target->detail_pesanan_id }}"
                            data-tanggal="{{ $target->tanggal_produksi ? $target->tanggal_produksi->format('Y-m-d') : '' }}"
                            data-target-pcs="{{ $target->target_pcs }}"
                            data-normal-pcs="{{ $target->realisasi_target_pcs }}"
                            data-lembur-pcs="{{ $target->pcs_tambahan_lembur }}"
                            data-status="{{ $target->status_target }}"
                            data-catatan="{{ $target->catatan ?? '' }}"
                            data-tarif-pokok="{{ (float) ($detail?->tarif_borongan_pokok ?? 0) }}"
                            data-tarif-bonus="{{ (float) ($detail?->tarif_bonus_lembur ?? 0) }}"
                            data-update-url="{{ $updateUrl }}"
                            data-delete-url="{{ $deleteUrl }}"
                        >
                            <td class="col-check">
                                <input type="checkbox" class="js-row-checkbox" value="{{ $target->id }}" aria-label="Pilih catatan {{ $target->kode_produksi }}">
                            </td>
                            <td class="col-no">
                                {{ method_exists($targets, 'firstItem') && $targets->firstItem() !== null ? $targets->firstItem() + $idx : $idx + 1 }}
                            </td>
                            <td class="col-date">
                                <p class="prod-date-day">{{ $target->tanggal_produksi ? $target->tanggal_produksi->translatedFormat('l, d M Y') : '-' }}</p>
                                <span class="prod-date-code">{{ $target->kode_produksi }}</span>
                            </td>
                            <td>
                                @php
                                    $bagianName = $karyawan?->bagian ?? '-';
                                    $bagianBadgeClass = match ($bagianName) {
                                        'Cutting' => 'bagian-badge--cutting',
                                        'Penjahit' => 'bagian-badge--penjahit',
                                        'Bordir' => 'bagian-badge--bordir',
                                        'Finishing' => 'bagian-badge--finishing',
                                        'Tukang Press' => 'bagian-badge--press',
                                        default => 'bagian-badge--default',
                                    };
                                @endphp
                                <p class="emp-name">{{ $karyawan?->nama_lengkap ?? '-' }}</p>
                                <div class="emp-meta-row">
                                    <span class="emp-code">{{ $karyawan?->nomor_identitas ?? '-' }}</span>
                                    <span class="bagian-badge {{ $bagianBadgeClass }}">{{ $bagianName }}</span>
                                </div>
                            </td>
                            <td>
                                <p class="spk-code">
                                    {{ $pesanan?->kode_pesanan ?? '-' }}
                                </p>
                                <p class="spk-item">
                                    {{ $detail?->nama_item ?? '-' }}
                                    @if($pesanan?->pelanggan)
                                        &bull; {{ $pesanan->pelanggan->nama_instansi }}
                                    @endif
                                </p>
                            </td>
                            <td class="col-num">{{ number_format($target->target_pcs, 0, ',', '.') }} Pcs</td>
                            <td class="col-num">{{ number_format($target->realisasi_target_pcs, 0, ',', '.') }} Pcs</td>
                            <td class="col-num">
                                @if($target->pcs_tambahan_lembur > 0)
                                    <span class="extra-pill">+{{ number_format($target->pcs_tambahan_lembur, 0, ',', '.') }} Pcs</span>
                                @else
                                    <span class="extra-zero">0 Pcs</span>
                                @endif
                            </td>
                            <td class="col-num">
                                <span class="total-pcs-val">{{ number_format($target->total_hasil_pcs, 0, ',', '.') }}</span>
                                <span class="total-pcs-unit">Pcs</span>
                            </td>
                            <td>
                                <span class="status-pill {{ $statusBadgeClass }}">
                                    {{ $target->status_label }}
                                </span>
                                @if($target->penggajianDetail?->penggajian)
                                    <a
                                        href="{{ route('penggajian.show', $target->penggajianDetail->penggajian) }}"
                                        class="prod-paid-link"
                                        title="Lihat slip gaji {{ $target->penggajianDetail->penggajian->kode_slip }}"
                                    >
                                        {{ $target->penggajianDetail->penggajian->kode_slip }}
                                    </a>
                                @endif
                            </td>
                            <td class="col-actions">
                                <div class="action-group">
                                    <button
                                        type="button"
                                        class="btn-row-action btn-row-action--edit js-edit-produksi"
                                        title="Edit catatan {{ $target->kode_produksi }}"
                                        aria-label="Edit catatan {{ $target->kode_produksi }}"
                                    >
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                        </svg>
                                    </button>

                                    <form
                                        action="{{ $deleteUrl }}"
                                        method="POST"
                                        class="js-delete-form"
                                        data-nama="{{ $karyawan?->nama_lengkap ?? $target->kode_produksi }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="btn-row-action btn-row-action--delete"
                                            title="Hapus catatan {{ $target->kode_produksi }}"
                                            aria-label="Hapus catatan {{ $target->kode_produksi }}"
                                        >
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11">
                                <div class="empty-state">
                                    Belum ada catatan target atau hasil produksi pada tanggal / filter yang dipilih.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Footer Pagination -->
        <div class="table-footer">
            <span>
                @if(isset($targets) && method_exists($targets, 'total') && $targets->total() > 0)
                    Menampilkan <strong>{{ $targets->firstItem() }}–{{ $targets->lastItem() }}</strong> dari <strong>{{ $targets->total() }}</strong> catatan produksi
                @else
                    Menampilkan 0 catatan produksi
                @endif
            </span>

            @if(isset($targets) && method_exists($targets, 'lastPage'))
                <div class="pagination-controls">
                    <a href="{{ $targets->previousPageUrl() ?? '#' }}" class="page-btn {{ $targets->onFirstPage() ? 'is-disabled' : '' }}">
                        Sebelumnya
                    </a>

                    @for($page = 1; $page <= max(1, $targets->lastPage()); $page++)
                        <a href="{{ $targets->url($page) }}" class="page-btn {{ $page === $targets->currentPage() ? 'is-current' : '' }}">
                            {{ $page }}
                        </a>
                    @endfor

                    <a href="{{ $targets->nextPageUrl() ?? '#' }}" class="page-btn {{ !$targets->hasMorePages() ? 'is-disabled' : '' }}">
                        Selanjutnya
                    </a>
                </div>
            @endif
        </div>
    </section>
</div>

@include('target-produksi.partials.modal-create')
@include('target-produksi.partials.modal-edit')
@endsection

@push('scripts')
    <script src="{{ asset('js/target-produksi.js') }}"></script>
@endpush
