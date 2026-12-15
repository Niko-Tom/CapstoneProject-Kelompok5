@extends('layouts.admin')

@section('title', 'Data Pengukuran')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pengukuran.css') }}">
@endpush

@section('content')
<div
    class="pengukuran-page"
    id="pengukuranPageRoot"
    data-open-modal="{{ $errors->any() ? old('_form_type', 'create') : '' }}"
>
    <!-- Header Halaman -->
    <header class="page-header">
        <div>
            <p class="page-eyebrow">MANAJEMEN DATA ANTROPOMETRI &bull; CV PRASTY MANDIRI</p>
            <h1 class="page-title">Data Pengukuran</h1>
            <p class="page-subtitle">
                Pencatatan dan arsip ukuran badan individu pegawai atau anggota instansi untuk keperluan pemotongan dan jahit pakaian seragam berstandar presisi tinggi.
            </p>
        </div>

        <div class="page-actions">
            <button type="button" id="btnOpenImportPengukuran" class="btn btn-outline">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                </svg>
                <span>Unggah Excel / CSV (Batch)</span>
            </button>

            <button type="button" id="btnOpenCreatePengukuran" class="btn btn-primary">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Input Ukuran Baru</span>
            </button>
        </div>
    </header>

    <!-- 4 Kartu KPI Ringkasan -->
    <section class="pengukuran-metrics">
        <article class="kpi-card">
            <div class="kpi-head">
                <div>
                    <span class="kpi-label">Total Terdata</span>
                    <p class="kpi-value">{{ number_format($stats['total'], 0, ',', '.') }}</p>
                </div>
                <div class="kpi-icon kpi-icon--indigo">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
            </div>
            <div class="kpi-footer">
                <span class="kpi-pill kpi-pill--green">{{ $stats['kuota_persen'] }}% Target</span>
                <span>dari kuota pesanan aktif</span>
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-head">
                <div>
                    <span class="kpi-label">Ukuran Khusus / Custom</span>
                    <p class="kpi-value">{{ number_format($stats['custom'], 0, ',', '.') }}</p>
                </div>
                <div class="kpi-icon kpi-icon--amber">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                    </svg>
                </div>
            </div>
            <div class="kpi-footer">
                <span class="kpi-pill kpi-pill--slate">{{ $stats['custom_persen'] }}%</span>
                <span>perlu penyesuaian pola</span>
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-head">
                <div>
                    <span class="kpi-label">Data Lengkap</span>
                    <p class="kpi-value">{{ number_format($stats['lengkap'], 0, ',', '.') }}</p>
                </div>
                <div class="kpi-icon kpi-icon--emerald">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="kpi-footer">
                <span class="kpi-pill kpi-pill--green">{{ $stats['lengkap_persen'] }}% terverifikasi</span>
                <span>5 parameter lengkap</span>
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-head">
                <div>
                    <span class="kpi-label">Catatan Fitting Khusus</span>
                    <p class="kpi-value kpi-value--crimson">{{ number_format($stats['catatan'], 0, ',', '.') }}</p>
                </div>
                <div class="kpi-icon kpi-icon--crimson">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                </div>
            </div>
            <div class="kpi-footer">
                <span class="kpi-pill kpi-pill--amber">Perlu atensi pola</span>
            </div>
        </article>
    </section>

    <!-- Toolbar Pencarian & Filter -->
    <section class="filter-card">
        <form action="{{ route('pengukuran.index') }}" method="GET" class="filter-form">
            <div class="search-box">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari nama, NIP/ID anggota, kode SPK, atau instansi..."
                    class="search-input"
                >
            </div>

            <button type="submit" class="btn btn-primary">Cari</button>

            <select name="pesanan_id" class="filter-select filter-select--spk js-auto-submit" aria-label="Filter berdasarkan SPK">
                <option value="">Semua SPK</option>
                @foreach($pesanans as $spk)
                    @php
                        $spkMeasured = (int) $spk->detailPesanans->sum('data_pengukurans_count');
                    @endphp
                    <option value="{{ $spk->id }}" {{ (string) $filters['pesanan_id'] === (string) $spk->id ? 'selected' : '' }}>
                        {{ $spk->kode_pesanan }} &mdash; {{ \Illuminate\Support\Str::limit($spk->pelanggan?->nama_instansi ?? '-', 24) }} ({{ $spkMeasured }})
                    </option>
                @endforeach
            </select>

            <select name="pelanggan_id" class="filter-select js-auto-submit" aria-label="Filter instansi">
                <option value="">Semua Instansi</option>
                @foreach($pelanggans as $plg)
                    <option value="{{ $plg->id }}" {{ (string) $filters['pelanggan_id'] === (string) $plg->id ? 'selected' : '' }}>
                        {{ $plg->nama_instansi }}
                    </option>
                @endforeach
            </select>

            <select name="jenis_kelamin" class="filter-select js-auto-submit" aria-label="Filter gender">
                <option value="">Semua Gender</option>
                @foreach($genderOptions as $gKey => $gLabel)
                    <option value="{{ $gKey }}" {{ $filters['jenis_kelamin'] === $gKey ? 'selected' : '' }}>
                        {{ $gLabel }}
                    </option>
                @endforeach
            </select>

            <select name="status_fitting" class="filter-select js-auto-submit" aria-label="Filter status fitting">
                <option value="">Status Fitting</option>
                <option value="lengkap" {{ $filters['status_fitting'] === 'lengkap' ? 'selected' : '' }}>Lengkap / Terverifikasi</option>
                <option value="draf" {{ $filters['status_fitting'] === 'draf' ? 'selected' : '' }}>Draf / Belum Lengkap</option>
                <option value="custom" {{ $filters['status_fitting'] === 'custom' ? 'selected' : '' }}>Ukuran Khusus / Custom</option>
            </select>

            <a href="{{ route('pengukuran.index') }}" class="btn-icon-reset" title="Reset filter" aria-label="Reset filter">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </a>

            <div class="toolbar-right-actions">
                <button type="button" id="btnPrintPengukuran" class="btn btn-outline btn-sm">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    <span>Cetak Form Jahit</span>
                </button>

                <a href="{{ route('pengukuran.export', array_filter($filters)) }}" class="btn btn-outline btn-sm">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>Ekspor</span>
                </a>
            </div>
        </form>
    </section>

    <!-- Tabel Data Pengukuran -->
    <section class="table-card">
        <form id="bulkActionForm" action="{{ route('pengukuran.bulk-action') }}" method="POST" class="bulk-action-bar">
            @csrf
            <input type="hidden" name="action" id="bulkActionInput" value="">
            <div id="bulkHiddenIds"></div>

            <div class="bulk-action-info">
                <span class="bulk-count-pill" id="bulkSelectedCount">0</span>
                <span>data individu dipilih</span>
            </div>

            <div class="bulk-action-buttons">
                <button type="button" class="btn btn-sm btn-success-outline js-bulk-trigger" data-bulk-action="set_lengkap">
                    Verifikasi Lengkap
                </button>
                <button type="button" class="btn btn-sm btn-outline js-bulk-trigger" data-bulk-action="set_custom">
                    Tandai Custom
                </button>
                <button type="button" class="btn btn-sm btn-danger-outline js-bulk-trigger" data-bulk-action="delete">
                    Hapus Terpilih
                </button>
                <button type="button" class="btn btn-sm btn-outline" id="btnClearBulkSelection">
                    Batal Pilih
                </button>
            </div>
        </form>

        <div class="table-responsive">
            <table class="pengukuran-table">
                <thead>
                    <tr>
                        <th class="col-check">
                            <input type="checkbox" id="selectAllPengukuran" aria-label="Pilih semua data pengukuran">
                        </th>
                        <th>NAMA INDIVIDU &amp; NIP</th>
                        <th>INSTANSI / SPK</th>
                        <th>BAHU</th>
                        <th>LKR. DADA</th>
                        <th>LKR. PINGGANG</th>
                        <th>PJG. BADAN</th>
                        <th>PJG. LENGAN</th>
                        <th>KATEGORI SIZE</th>
                        <th>AKSI &amp; CATATAN</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pengukurans as $item)
                        @php
                            $detail = $item->detailPesanan;
                            $pesanan = $detail?->pesanan;
                            $pelanggan = $pesanan?->pelanggan;

                            $rowPayload = [
                                'id' => $item->id,
                                'detail_pesanan_id' => $item->detail_pesanan_id,
                                'nama_pemakai' => $item->nama_pemakai,
                                'nip_id' => $item->nip_id ?? '',
                                'jenis_kelamin' => $item->jenis_kelamin,
                                'lingkar_bahu' => $item->lingkar_bahu !== null ? (float) $item->lingkar_bahu : '',
                                'lebar_dada' => $item->lebar_dada !== null ? (float) $item->lebar_dada : '',
                                'lingkar_pinggang' => $item->lingkar_pinggang !== null ? (float) $item->lingkar_pinggang : '',
                                'panjang_badan' => $item->panjang_badan !== null ? (float) $item->panjang_badan : '',
                                'panjang_lengan' => $item->panjang_lengan !== null ? (float) $item->panjang_lengan : '',
                                'is_custom' => (bool) $item->is_custom,
                                'status_fitting' => $item->status_fitting,
                                'catatan_khusus' => $item->catatan_khusus ?? '',
                                'kode_pesanan' => $pesanan?->kode_pesanan ?? '-',
                                'update_url' => route('pengukuran.update', $item),
                            ];
                        @endphp

                        <tr data-measure-json="{{ json_encode($rowPayload) }}">
                            <td class="col-check">
                                <input
                                    type="checkbox"
                                    class="js-row-checkbox"
                                    value="{{ $item->id }}"
                                    aria-label="Pilih data {{ $item->nama_pemakai }}"
                                >
                            </td>

                            <td>
                                <div class="person-cell">
                                    <div class="person-avatar {{ $item->is_custom ? 'person-avatar--custom' : '' }}">
                                        {{ $item->inisial }}
                                    </div>
                                    <div>
                                        <p class="person-name">
                                            {{ $item->nama_pemakai }}
                                            @if($item->is_custom)
                                                <span class="custom-dot" title="Ukuran khusus / perlu atensi pola"></span>
                                            @endif
                                        </p>
                                        <p class="person-meta">
                                            @if($item->nip_id)
                                                NIP/ID. {{ $item->nip_id }} &bull;
                                            @endif
                                            {{ $item->gender_singkat }}
                                            @if($item->status_fitting === 'draf')
                                                &bull; <span class="draf-tag">Draf</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <p class="spk-instansi">{{ $pelanggan?->nama_instansi ?? '-' }}</p>
                                <p class="spk-sub">
                                    {{ $pesanan?->kode_pesanan ?? '-' }}
                                    @if($detail?->nama_item)
                                        ({{ \Illuminate\Support\Str::limit($detail->nama_item, 22) }})
                                    @endif
                                </p>
                            </td>

                            <td class="measure-val">
                                {{ $item->lingkar_bahu !== null ? number_format((float) $item->lingkar_bahu, 1) : '-' }}
                                @if($item->lingkar_bahu !== null)<span class="cm-unit">cm</span>@endif
                            </td>
                            <td class="measure-val">
                                {{ $item->lebar_dada !== null ? number_format((float) $item->lebar_dada, 1) : '-' }}
                                @if($item->lebar_dada !== null)<span class="cm-unit">cm</span>@endif
                            </td>
                            <td class="measure-val">
                                {{ $item->lingkar_pinggang !== null ? number_format((float) $item->lingkar_pinggang, 1) : '-' }}
                                @if($item->lingkar_pinggang !== null)<span class="cm-unit">cm</span>@endif
                            </td>
                            <td class="measure-val">
                                {{ $item->panjang_badan !== null ? number_format((float) $item->panjang_badan, 1) : '-' }}
                                @if($item->panjang_badan !== null)<span class="cm-unit">cm</span>@endif
                            </td>
                            <td class="measure-val">
                                {{ $item->panjang_lengan !== null ? number_format((float) $item->panjang_lengan, 1) : '-' }}
                                @if($item->panjang_lengan !== null)<span class="cm-unit">cm</span>@endif
                            </td>

                            <td>
                                <span class="size-badge {{ $item->is_custom ? 'size-badge--custom' : 'size-badge--std' }}">
                                    {{ $item->kategori_size_label }}
                                </span>
                            </td>

                            <td>
                                <div class="action-cell">
                                    @if($item->catatan_khusus)
                                        <span class="note-pill" title="{{ $item->catatan_khusus }}">
                                            {{ \Illuminate\Support\Str::limit($item->catatan_khusus, 22) }}
                                        </span>
                                    @endif

                                    <div class="action-group">
                                        <button
                                            type="button"
                                            class="btn-row-action btn-row-action--edit js-edit-pengukuran"
                                            title="Edit ukuran {{ $item->nama_pemakai }}"
                                            aria-label="Edit ukuran {{ $item->nama_pemakai }}"
                                        >
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                            </svg>
                                        </button>

                                        <form
                                            action="{{ route('pengukuran.destroy', $item) }}"
                                            method="POST"
                                            class="js-delete-form"
                                            data-nama="{{ $item->nama_pemakai }}"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="btn-row-action btn-row-action--delete"
                                                title="Hapus ukuran {{ $item->nama_pemakai }}"
                                                aria-label="Hapus ukuran {{ $item->nama_pemakai }}"
                                            >
                                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10">
                                <div class="empty-state">
                                    Belum ada data pengukuran individu yang sesuai dengan pencarian atau filter.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <span>
                @if($pengukurans->total() > 0)
                    Menampilkan <strong>{{ $pengukurans->firstItem() }}–{{ $pengukurans->lastItem() }}</strong> dari <strong>{{ $pengukurans->total() }}</strong> total data individu
                    &bull; <span class="footer-verified-text">{{ $stats['lengkap'] }} terverifikasi</span>
                @else
                    Menampilkan 0 data individu
                @endif
            </span>

            <div class="pagination-controls">
                <a href="{{ $pengukurans->previousPageUrl() ?? '#' }}" class="page-btn {{ $pengukurans->onFirstPage() ? 'is-disabled' : '' }}">
                    Sebelumnya
                </a>

                @for($page = 1; $page <= max(1, $pengukurans->lastPage()); $page++)
                    <a href="{{ $pengukurans->url($page) }}" class="page-btn {{ $page === $pengukurans->currentPage() ? 'is-current' : '' }}">
                        {{ $page }}
                    </a>
                @endfor

                <a href="{{ $pengukurans->nextPageUrl() ?? '#' }}" class="page-btn {{ !$pengukurans->hasMorePages() ? 'is-disabled' : '' }}">
                    Selanjutnya
                </a>
            </div>
        </div>
    </section>

    <!-- Panel Sebaran Kategori Ukuran -->
    <section class="distribution-card">
        <div class="distribution-head">
            <div>
                <h2 class="distribution-title">
                    Sebaran Kategori Ukuran
                    @if($activePesanan)
                        {{ $activePesanan->kode_pesanan }} ({{ $activePesanan->pelanggan?->nama_instansi ?? '-' }})
                    @elseif($activeDetail)
                        {{ $activeDetail->pesanan->kode_pesanan ?? '' }} ({{ $activeDetail->pesanan->pelanggan->nama_instansi ?? '' }})
                    @else
                        Seluruh SPK Aktif
                    @endif
                </h2>
                <p class="distribution-sub">Ringkasan pengelompokan ukuran antropometri pegawai terdata berdasarkan 5 parameter fisik.</p>
            </div>
            <span class="distribution-badge">{{ $sizeDistribution['total'] }} Pegawai</span>
        </div>

        <div class="distribution-bars">
            @foreach($sizeDistribution['rows'] as $row)
                <div class="dist-row">
                    <div class="dist-row-meta">
                        <span class="dist-row-label {{ $row['variant'] === 'custom' ? 'dist-row-label--custom' : '' }}">{{ $row['label'] }}</span>
                        <span class="dist-row-val {{ $row['variant'] === 'custom' ? 'dist-row-val--custom' : '' }}">
                            {{ $row['count'] }} Orang ({{ $row['percent'] }}%)
                        </span>
                    </div>
                    <div class="dist-track">
                        <div
                            class="dist-fill {{ $row['variant'] === 'custom' ? 'dist-fill--custom' : '' }} js-progress-fill"
                            data-percent="{{ $row['percent'] }}"
                        ></div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="distribution-footer">
            <span>Status Pengukuran: {{ $stats['lengkap_persen'] }}% data fisik telah selesai diverifikasi</span>
            <span class="distribution-std-note">Standar 5 Parameter Fisik (cm)</span>
        </div>
    </section>
</div>

@include('pengukuran.partials.modal-create')
@include('pengukuran.partials.modal-edit')
@include('pengukuran.partials.modal-import')
@endsection

@push('scripts')
    <script src="{{ asset('js/pengukuran.js') }}"></script>
@endpush
