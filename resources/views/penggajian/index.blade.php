@extends('layouts.admin')

@section('title', 'Penggajian Karyawan Borongan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/penggajian.css') }}">
@endpush

@section('content')
@php
    $exportUrl = route('penggajian.export', array_filter($filters ?? []));
    $openModalKey = '';
    if ($errors->any()) {
        if (old('_form_type') === 'generate') {
            $openModalKey = 'generate';
        } elseif (old('_form_type') === 'bobot') {
            $openModalKey = 'bobot';
        }
    }
@endphp

<div
    class="penggajian-page"
    id="penggajianPageRoot"
    data-open-modal="{{ $openModalKey }}"
>
    <!-- Header Halaman (Sesuai Mockup 1) -->
    <header class="page-header">
        <div>
            <p class="page-eyebrow">OPERASIONAL / PENGGAJIAN</p>
            <h1 class="page-title">Penggajian</h1>
            <p class="page-subtitle">
                Hitung upah borongan, bonus lembur, bobot divisi, dan cetak slip gaji.
            </p>
        </div>

        <div class="page-actions">
            <form action="{{ route('penggajian.index') }}" method="GET" class="header-month-form" id="headerMonthForm">
                <input type="hidden" name="q" value="{{ $filters['q'] ?? '' }}">
                <input type="hidden" name="bagian" value="{{ $filters['bagian'] ?? '' }}">
                <input type="hidden" name="status" value="{{ $filters['status'] ?? '' }}">
                <select name="periode" class="month-select js-auto-submit" aria-label="Pilih periode penggajian">
                    @foreach($availablePeriods ?? [] as $pKey => $pLabel)
                        <option value="{{ $pKey }}" {{ ($filters['periode'] ?? '') === $pKey ? 'selected' : '' }}>
                            Periode: {{ $pLabel }}
                        </option>
                    @endforeach
                    <option value="all" {{ ($filters['periode'] ?? 'all') === 'all' ? 'selected' : '' }}>
                        Semua Periode
                    </option>
                </select>
            </form>

            <a href="{{ $exportUrl }}" class="btn btn-outline">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Ekspor Rekap (CSV)</span>
            </a>

            <button type="button" class="btn btn-primary" id="btnOpenGenerateModal">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                </svg>
                <span>Hitung &amp; Buat Slip Gaji</span>
                @if(($unpaidInfo['count'] ?? 0) > 0)
                    <span class="btn-badge">{{ $unpaidInfo['count'] }}</span>
                @endif
            </button>
        </div>
    </header>

    <!-- 3 Kartu KPI Ringkasan (Sesuai Mockup 1) -->
    <section class="gaji-metrics">
        <article class="kpi-card">
            <div class="kpi-head">
                <span class="kpi-label">TOTAL KARYAWAN TERHITUNG</span>
                <div class="kpi-icon kpi-icon--indigo">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
            </div>
            <div class="kpi-value-row">
                <p class="kpi-value">{{ number_format($stats['total_karyawan'] ?? 0, 0, ',', '.') }}</p>
                <span class="kpi-unit">Karyawan ({{ number_format($stats['total_slip'] ?? 0, 0, ',', '.') }} Slip)</span>
            </div>
            <p class="kpi-caption kpi-caption--emerald">
                {{ number_format($stats['count_dibayar'] ?? 0, 0, ',', '.') }} sudah dibayar &bull; {{ number_format($stats['count_pending'] ?? 0, 0, ',', '.') }} menunggu pembayaran
            </p>
        </article>

        <article class="kpi-card">
            <div class="kpi-head">
                <span class="kpi-label">TOTAL HASIL PRODUKSI</span>
                <div class="kpi-icon kpi-icon--slate">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </div>
            </div>
            <div class="kpi-value-row">
                <p class="kpi-value">{{ number_format($stats['total_pcs'] ?? 0, 0, ',', '.') }}</p>
                <span class="kpi-unit">Pcs</span>
            </div>
            <p class="kpi-caption">
                <strong>{{ number_format($stats['total_normal'] ?? 0, 0, ',', '.') }}</strong> Normal &bull;
                <strong class="text-indigo">{{ number_format($stats['total_lembur'] ?? 0, 0, ',', '.') }}</strong> Ekstra / Lembur
            </p>
        </article>

        <article class="kpi-card">
            <div class="kpi-head">
                <span class="kpi-label">TOTAL PENGGAJIAN PERIODE</span>
                <div class="kpi-icon kpi-icon--emerald">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
            </div>
            <div class="kpi-value-row">
                <p class="kpi-value kpi-value--money">Rp {{ number_format($stats['total_penghasilan'] ?? 0, 0, ',', '.') }}</p>
            </div>
            <p class="kpi-caption">
                Termasuk total bonus ekstra <strong>Rp {{ number_format($stats['total_bonus'] ?? 0, 0, ',', '.') }}</strong>
            </p>
        </article>
    </section>

    <!-- Banner Aturan Resmi & Info Catatan Produksi Belum Digaji -->
    <section class="rule-banner">
        <div class="rule-banner-left">
            <div class="rule-banner-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div>
                <p class="rule-banner-text">
                    <strong>Skema Upah Borongan Proporsional (100% Tarif SPK):</strong>
                    @foreach($bobotDivisiRows ?? [] as $bRow)
                        {{ $bRow->bagian }} <strong>{{ $bRow->persentase_label }}%</strong>@if(! $loop->last) &bull; @endif
                    @endforeach
                    &mdash;
                    @if(! empty($selectedPeriodMeta) && ($selectedPeriodMeta['missing_record_count'] ?? 0) > 0)
                        Tersedia <strong>{{ $selectedPeriodMeta['missing_record_count'] }} catatan produksi</strong> ({{ $selectedPeriodMeta['missing_karyawan_count'] }} karyawan) yang belum masuk slip pada periode <strong>{{ $selectedPeriodMeta['label'] }}</strong>.
                    @elseif(($unpaidInfo['count'] ?? 0) > 0)
                        Tersedia <strong>{{ $unpaidInfo['count'] }} catatan produksi</strong> ({{ $unpaidInfo['karyawan_count'] }} karyawan) yang siap dihitung ke slip gaji periode berikutnya.
                    @else
                        Seluruh catatan produksi yang selesai sudah terhitung dalam slip gaji.
                    @endif
                </p>
            </div>
        </div>
        <div class="rule-banner-actions">
            <span class="rule-formula-pill">Periode aktif: {{ $selectedPeriodeLabel ?? 'Semua Periode' }}</span>
            <button type="button" class="btn-bobot-trigger" id="btnOpenBobotModal">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                </svg>
                <span>Atur Bobot Divisi</span>
            </button>
        </div>
    </section>

    <!-- Panel Daftar Slip Penggajian -->
    <section class="table-card">
        <form action="{{ route('penggajian.index') }}" method="GET" class="table-toolbar" id="penggajianFilterForm">
            <input type="hidden" name="periode" value="{{ $filters['periode'] ?? '' }}">

            <div class="search-box">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] ?? '' }}"
                    placeholder="Cari nama karyawan, ID, kode slip, atau SPK..."
                    class="search-input"
                >
            </div>

            <div class="filter-group">
                <select name="bagian" class="filter-select js-auto-submit" aria-label="Filter bagian">
                    <option value="">Bagian: Semua Bagian</option>
                    @foreach($bagianOptions ?? \App\Models\Karyawan::BAGIAN_OPTIONS as $bagKey => $bagDesc)
                        <option value="{{ $bagKey }}" {{ ($filters['bagian'] ?? '') === $bagKey ? 'selected' : '' }}>
                            Bagian: {{ $bagKey }}
                        </option>
                    @endforeach
                </select>

                <select name="status" class="filter-select js-auto-submit" aria-label="Filter status pembayaran">
                    <option value="">Status: Semua Status</option>
                    @foreach($statusOptions ?? \App\Models\Penggajian::STATUS_OPTIONS as $stKey => $stLabel)
                        <option value="{{ $stKey }}" {{ ($filters['status'] ?? '') === $stKey ? 'selected' : '' }}>
                            Status: {{ $stLabel }}
                        </option>
                    @endforeach
                </select>

                @if(($filters['q'] ?? '') !== '' || ($filters['bagian'] ?? '') !== '' || ($filters['status'] ?? '') !== '')
                    <a href="{{ route('penggajian.index', ['periode' => $filters['periode'] ?? '']) }}" class="btn btn-outline btn-sm">Reset</a>
                @endif

                @if(! empty($selectedPeriodMeta))
                    <button
                        type="button"
                        class="btn btn-sm btn-add-period-emp"
                        id="btnOpenAddToPeriodModal"
                        data-period-start="{{ $selectedPeriodMeta['start'] }}"
                        data-period-end="{{ $selectedPeriodMeta['end'] }}"
                        data-period-pay-date="{{ $selectedPeriodMeta['pay_date'] }}"
                        data-period-label="{{ $selectedPeriodMeta['label'] }}"
                        {{ ! ($selectedPeriodMeta['can_add_karyawan'] ?? false) ? 'disabled' : '' }}
                        title="{{ ($selectedPeriodMeta['can_add_karyawan'] ?? false) ? 'Tambahkan karyawan yang belum terdaftar pada periode ' . $selectedPeriodMeta['label'] : 'Seluruh karyawan yang memiliki catatan produksi pada periode ini sudah terdaftar dalam slip gaji.' }}"
                    >
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                        </svg>
                        <span>Tambah Karyawan</span>
                        @if(($selectedPeriodMeta['missing_karyawan_count'] ?? 0) > 0)
                            <span class="btn-mini-badge">{{ $selectedPeriodMeta['missing_karyawan_count'] }}</span>
                        @endif
                    </button>
                @endif
            </div>
        </form>

        <!-- Toolbar Aksi Massal -->
        <form id="bulkPenggajianForm" action="{{ route('penggajian.bulk-action') }}" method="POST" class="bulk-action-bar">
            @csrf
            <input type="hidden" name="action" id="bulkPenggajianAction" value="">
            <div id="bulkPenggajianHiddenIds"></div>

            <div class="bulk-action-info">
                <span class="bulk-count-pill" id="bulkSelectedCount">0</span>
                <span>slip gaji dipilih</span>
            </div>

            <div class="bulk-action-buttons">
                <button type="button" class="btn btn-sm btn-emerald-outline js-bulk-trigger" data-bulk-action="mark_paid">
                    Tandai Sudah Dibayar
                </button>
                <button type="button" class="btn btn-sm btn-danger-outline js-bulk-trigger" data-bulk-action="delete">
                    Hapus Slip Menunggu
                </button>
                <button type="button" class="btn btn-sm btn-outline" id="btnClearBulkSelection">
                    Batal Pilih
                </button>
            </div>
        </form>

        <!-- Tabel Penggajian Ringkas (Bebas Scroll Horizontal di Desktop) -->
        <div class="table-responsive">
            <table class="gaji-table">
                <thead>
                    <tr>
                        <th class="col-check">
                            <input type="checkbox" id="selectAllPenggajian" aria-label="Pilih semua slip gaji">
                        </th>
                        <th>KARYAWAN</th>
                        <th>BAGIAN</th>
                        <th class="col-num">HASIL PRODUKSI</th>
                        <th class="col-num">RINCIAN UPAH</th>
                        <th class="col-num">TOTAL DITERIMA</th>
                        <th>STATUS</th>
                        <th class="col-actions">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($penggajians as $slip)
                        @php
                            $kry = $slip->karyawan;
                            $bagianName = $kry?->bagian ?? '-';
                            $bobotPct = \App\Models\Penggajian::persenBobotLabel($bagianName);
                            $statusClass = $slip->status_pembayaran === 'dibayar'
                                ? 'status-pill--paid'
                                : 'status-pill--pending';
                        @endphp
                        <tr>
                            <td class="col-check">
                                <input type="checkbox" class="js-row-checkbox" value="{{ $slip->id }}" aria-label="Pilih {{ $slip->kode_slip }}">
                            </td>
                            <td>
                                <div class="emp-cell">
                                    <div class="emp-avatar">{{ $kry?->inisial ?? 'KR' }}</div>
                                    <div class="emp-text-col">
                                        <p class="emp-name">{{ $kry?->nama_lengkap ?? '-' }}</p>
                                        <p class="emp-code">{{ $kry?->nomor_identitas ?? '-' }} &bull; {{ $slip->kode_slip }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="bagian-pill">{{ $bagianName }} ({{ $bobotPct }}%)</span>
                                @if(($filters['periode'] ?? '') === 'all')
                                    <p class="periode-meta">{{ $slip->periode_label }}</p>
                                @else
                                    <p class="periode-meta">{{ $slip->details_count ?? 0 }} catatan kerja</p>
                                @endif
                            </td>
                            <td class="col-num">
                                <strong class="prod-total-val">{{ number_format($slip->total_pcs_dikerjakan, 0, ',', '.') }} Pcs</strong>
                                <span class="cell-sub-meta">
                                    {{ number_format($slip->jumlah_pcs_target_selesai, 0, ',', '.') }} Normal
                                    @if($slip->jumlah_pcs_lembur > 0)
                                        &bull; <span class="extra-pcs-text">+{{ number_format($slip->jumlah_pcs_lembur, 0, ',', '.') }} Ekstra</span>
                                    @endif
                                </span>
                            </td>
                            <td class="col-num">
                                <span class="wage-pokok-line">{{ $slip->gaji_pokok_formatted }}</span>
                                <span class="cell-sub-meta">
                                    @if((float) $slip->bonus_lembur > 0)
                                        Bonus: <span class="bonus-money-text">+{{ $slip->bonus_lembur_formatted }}</span>
                                    @else
                                        Bonus: Rp 0
                                    @endif
                                </span>
                            </td>
                            <td class="col-num">
                                <strong class="total-money-text">{{ $slip->total_penghasilan_formatted }}</strong>
                                @if((float) $slip->potongan > 0)
                                    <span class="cell-sub-meta text-crimson">Pot: -{{ $slip->potongan_formatted }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="status-pill {{ $statusClass }}">{{ $slip->status_label }}</span>
                            </td>
                            <td class="col-actions">
                                <a href="{{ route('penggajian.show', $slip) }}" class="btn-detail-link" title="Lihat rincian {{ $slip->kode_slip }}">
                                    <span>Rincian &rarr;</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    Belum ada slip penggajian pada periode atau filter yang dipilih.
                                    @if(($unpaidInfo['count'] ?? 0) > 0)
                                        Klik tombol <strong>Hitung &amp; Buat Slip Gaji</strong> untuk menghitung {{ $unpaidInfo['count'] }} catatan produksi yang siap digaji.
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="table-footer">
            <span>
                @if($penggajians->total() > 0)
                    Menampilkan <strong>{{ $penggajians->firstItem() }}–{{ $penggajians->lastItem() }}</strong> dari <strong>{{ $penggajians->total() }}</strong> slip penggajian
                @else
                    Menampilkan 0 slip penggajian
                @endif
            </span>

            <div class="pagination-controls">
                <a href="{{ $penggajians->previousPageUrl() ?? '#' }}" class="page-btn {{ $penggajians->onFirstPage() ? 'is-disabled' : '' }}">
                    Sebelumnya
                </a>

                @for($page = 1; $page <= max(1, $penggajians->lastPage()); $page++)
                    <a href="{{ $penggajians->url($page) }}" class="page-btn {{ $page === $penggajians->currentPage() ? 'is-current' : '' }}">
                        {{ $page }}
                    </a>
                @endfor

                <a href="{{ $penggajians->nextPageUrl() ?? '#' }}" class="page-btn {{ ! $penggajians->hasMorePages() ? 'is-disabled' : '' }}">
                    Selanjutnya
                </a>
            </div>
        </div>
    </section>
</div>

@include('penggajian.partials.modal-generate')
@include('penggajian.partials.modal-bobot')
@endsection

@push('scripts')
    <script src="{{ asset('js/penggajian.js') }}"></script>
@endpush
