@extends('layouts.admin')

@section('title', 'Pelanggan & Instansi')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pelanggan.css') }}">
@endpush

@section('content')
<div
    class="pelanggan-page"
    id="pelangganPageRoot"
    data-open-modal="{{ $errors->any() ? old('_form_type', 'create') : '' }}"
    data-check-duplicate-url="{{ route('pelanggan.check-duplicate') }}"
    data-pesanan-url="{{ route('pesanan.index') }}"
>
    <!-- Header Halaman -->
    <header class="page-header">
        <div>
            <p class="page-eyebrow">OPERASIONAL / PELANGGAN</p>
            <h1 class="page-title">Pelanggan &amp; Instansi</h1>
            <p class="page-subtitle">
                Kelola direktori mitra instansi, kontak PIC, dan riwayat pemesanan.
            </p>
        </div>

        <div class="page-actions">
            <a href="{{ route('pelanggan.export', request()->query()) }}" class="btn btn-outline">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Ekspor Data</span>
            </a>

            <button type="button" id="btnOpenCreatePelanggan" class="btn btn-primary">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Pelanggan</span>
            </button>
        </div>
    </header>

    <!-- 3 Kartu KPI Ringkasan -->
    <section class="pelanggan-metrics">
        <article class="kpi-card">
            <div class="kpi-head">
                <div>
                    <span class="kpi-label">Total Instansi Mitra</span>
                    <p class="kpi-value">{{ $stats['total'] }}</p>
                </div>
                <div class="kpi-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                    </svg>
                </div>
            </div>
            <div class="kpi-footer">
                <span class="kpi-pill kpi-pill--green">{{ $stats['aktif'] }} Aktif</span>
                <span>Instansi aktif bermitra</span>
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-head">
                <div>
                    <span class="kpi-label">Instansi Berstatus Aktif</span>
                    <p class="kpi-value">{{ $stats['aktif'] }}<span class="kpi-unit">Mitra</span></p>
                </div>
                <div class="kpi-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="kpi-footer">
                <span class="kpi-pill kpi-pill--indigo">Siap Pesan</span>
                <span>Tersinkronisasi dengan modul Pemesanan</span>
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-head">
                <div>
                    <span class="kpi-label">Estimasi Pegawai Mitra</span>
                    <p class="kpi-value">{{ number_format($stats['total_anggota'], 0, ',', '.') }}</p>
                </div>
                <div class="kpi-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
            </div>
            <div class="kpi-footer">
                <span class="kpi-pill kpi-pill--green">B2B Terdata</span>
                <span>Cakupan profil pegawai instansi</span>
            </div>
        </article>
    </section>

    <!-- Pencarian, Tombol Cari, & Tab Kategori -->
    <section class="filter-card">
        <form action="{{ route('pelanggan.index') }}" method="GET" class="filter-form">
            @if($filters['kategori'] !== '')
                <input type="hidden" name="kategori" value="{{ $filters['kategori'] }}">
            @endif

            <div class="search-box">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari nama instansi, kontak person (PIC), atau nomor telepon..."
                    class="search-input"
                >
            </div>

            <button type="submit" class="btn btn-primary">Cari</button>

            <div class="category-tabs" role="tablist" aria-label="Filter kategori instansi">
                <a
                    href="{{ route('pelanggan.index', array_filter(['q' => $filters['q'], 'status' => $filters['status']])) }}"
                    class="category-tab {{ $filters['kategori'] === '' ? 'is-active' : '' }}"
                >
                    Semua Kategori
                </a>
                @foreach($kategoriOptions as $katKey => $katShort)
                    <a
                        href="{{ route('pelanggan.index', array_filter(['q' => $filters['q'], 'kategori' => $katKey, 'status' => $filters['status']])) }}"
                        class="category-tab {{ $filters['kategori'] === $katKey ? 'is-active' : '' }}"
                    >
                        {{ $katKey }}
                    </a>
                @endforeach
            </div>

            <select name="status" class="filter-select js-auto-submit" aria-label="Filter status">
                <option value="">Semua Status</option>
                <option value="aktif" {{ $filters['status'] === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="non-aktif" {{ $filters['status'] === 'non-aktif' ? 'selected' : '' }}>Non-Aktif</option>
            </select>

            <a href="{{ route('pelanggan.index') }}" class="btn-icon-reset" title="Reset filter" aria-label="Reset filter">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </a>
        </form>
    </section>

    <!-- Tabel Direktori Pelanggan -->
    <section class="table-card">
        <form id="bulkActionForm" action="{{ route('pelanggan.bulk-action') }}" method="POST" class="bulk-action-bar">
            @csrf
            <input type="hidden" name="action" id="bulkActionInput" value="">
            <div id="bulkHiddenIds"></div>

            <div class="bulk-action-info">
                <span class="bulk-count-pill" id="bulkSelectedCount">0</span>
                <span>instansi dipilih untuk aksi massal</span>
            </div>

            <div class="bulk-action-buttons">
                <button type="button" class="btn btn-sm btn-success-outline js-bulk-trigger" data-bulk-action="activate">
                    Aktifkan Terpilih
                </button>
                <button type="button" class="btn btn-sm btn-outline js-bulk-trigger" data-bulk-action="deactivate">
                    Nonaktifkan Terpilih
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
            <table class="pelanggan-table">
                <thead>
                    <tr>
                        <th class="col-check"><input type="checkbox" id="selectAllPelanggan" aria-label="Pilih semua instansi"></th>
                        <th>NAMA INSTANSI / PERUSAHAAN</th>
                        <th>KONTAK PIC</th>
                        <th>KONTAK &amp; EMAIL RESMI</th>
                        <th>WILAYAH OPERASIONAL</th>
                        <th>STATUS</th>
                        <th>AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pelanggans as $pelanggan)
                        @php
                            $catClass = match ($pelanggan->kategori) {
                                'Swasta' => 'cat-badge--swasta',
                                'Pendidikan' => 'cat-badge--pendidikan',
                                'Lainnya' => 'cat-badge--lainnya',
                                default => 'cat-badge--dinas',
                            };
                            $totalPesanan = $pelanggan->pesanans->count();
                            $totalProduksiPcs = $pelanggan->pesanans
                                ->where('status_pesanan', '!=', 'dibatalkan')
                                ->sum(fn ($ord) => $ord->total_qty);
                            $ordersPayload = $pelanggan->pesanans->map(function ($ord) {
                                $itemsLabel = $ord->detailPesanans->pluck('nama_item')->filter()->take(2)->implode(', ');
                                if ($ord->detailPesanans->count() > 2) {
                                    $itemsLabel .= ' (+' . ($ord->detailPesanans->count() - 2) . ' lainnya)';
                                }

                                return [
                                    'kode' => $ord->kode_pesanan,
                                    'tanggal' => $ord->tanggal_pesanan ? $ord->tanggal_pesanan->format('d M Y') : '-',
                                    'deadline' => $ord->deadline_produksi ? $ord->deadline_produksi->format('d M Y') : '-',
                                    'items' => $itemsLabel !== '' ? $itemsLabel : '-',
                                    'qty' => $ord->total_qty,
                                    'status' => $ord->status_pesanan,
                                    'status_label' => $ord->status_label,
                                    'url' => route('pesanan.index', ['q' => $ord->kode_pesanan]),
                                ];
                            })->values()->all();
                        @endphp
                        <tr
                            data-id="{{ $pelanggan->id }}"
                            data-kode="{{ $pelanggan->kode_instansi }}"
                            data-nama="{{ $pelanggan->nama_instansi }}"
                            data-kategori="{{ $pelanggan->kategori }}"
                            data-npwp="{{ $pelanggan->npwp ?? '' }}"
                            data-wilayah="{{ $pelanggan->wilayah ?? '' }}"
                            data-alamat="{{ $pelanggan->alamat }}"
                            data-pic="{{ $pelanggan->nama_kontak_person }}"
                            data-jabatan="{{ $pelanggan->jabatan_pic ?? '' }}"
                            data-hp="{{ $pelanggan->no_hp_wa }}"
                            data-email="{{ $pelanggan->email ?? '' }}"
                            data-anggota="{{ $pelanggan->estimasi_anggota }}"
                            data-status="{{ $pelanggan->status_aktif }}"
                            data-catatan="{{ $pelanggan->catatan_khusus ?? '' }}"
                            data-update-url="{{ route('pelanggan.update', $pelanggan) }}"
                            data-total-pesanan="{{ $totalPesanan }}"
                            data-total-produksi="{{ $totalProduksiPcs }}"
                            data-orders='@json($ordersPayload)'
                        >
                            <td class="col-check">
                                <input type="checkbox" class="js-row-checkbox" value="{{ $pelanggan->id }}" aria-label="Pilih {{ $pelanggan->nama_instansi }}">
                            </td>
                            <td>
                                <div class="instansi-cell">
                                    <span class="instansi-avatar">{{ $pelanggan->inisial }}</span>
                                    <div>
                                        <div class="instansi-name-row">
                                            <p class="instansi-name">{{ $pelanggan->nama_instansi }}</p>
                                            <span class="cat-badge {{ $catClass }}">{{ $pelanggan->kategori_singkat }}</span>
                                        </div>
                                        <p class="instansi-meta">
                                            ID: {{ $pelanggan->kode_instansi }} &bull; Anggota: {{ number_format($pelanggan->estimasi_anggota, 0, ',', '.') }} Orang
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <p class="pic-name">{{ $pelanggan->nama_kontak_person }}</p>
                                <p class="pic-role">{{ $pelanggan->jabatan_pic ?: 'Penanggung Jawab' }}</p>
                            </td>
                            <td>
                                <p class="contact-line">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                    </svg>
                                    <span>{{ $pelanggan->no_hp_wa }}</span>
                                </p>
                                @if($pelanggan->email)
                                    <p class="contact-line contact-line--sub">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                        </svg>
                                        <span>{{ $pelanggan->email }}</span>
                                    </p>
                                @endif
                            </td>
                            <td>
                                <span class="wilayah-cell">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>{{ $pelanggan->wilayah ?: 'Yogyakarta' }}</span>
                                </span>
                            </td>
                            <td>
                                <span class="status-chip {{ $pelanggan->is_aktif ? 'status-chip--aktif' : 'status-chip--nonaktif' }}">
                                    <span class="status-chip-dot"></span>
                                    <span>{{ $pelanggan->is_aktif ? 'Aktif' : 'Non-Aktif' }}</span>
                                </span>
                            </td>
                            <td>
                                <div class="action-group">
                                    <button
                                        type="button"
                                        class="btn-row-action btn-row-action--view js-view-pelanggan"
                                        title="Lihat Profil {{ $pelanggan->nama_instansi }}"
                                        aria-label="Lihat Profil {{ $pelanggan->nama_instansi }}"
                                    >
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        class="btn-row-action btn-row-action--edit js-edit-pelanggan"
                                        title="Edit {{ $pelanggan->nama_instansi }}"
                                        aria-label="Edit {{ $pelanggan->nama_instansi }}"
                                    >
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                        </svg>
                                    </button>

                                    <form
                                        action="{{ route('pelanggan.destroy', $pelanggan) }}"
                                        method="POST"
                                        class="js-delete-form"
                                        data-nama="{{ $pelanggan->nama_instansi }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="btn-row-action btn-row-action--delete"
                                            title="Hapus {{ $pelanggan->nama_instansi }}"
                                            aria-label="Hapus {{ $pelanggan->nama_instansi }}"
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
                            <td colspan="7">
                                <div class="empty-state">
                                    Belum ada data pelanggan instansi yang sesuai dengan pencarian atau filter.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <span>
                @if($pelanggans->total() > 0)
                    Menampilkan <strong>{{ $pelanggans->firstItem() }}–{{ $pelanggans->lastItem() }}</strong> dari <strong>{{ $pelanggans->total() }}</strong> instansi mitra
                @else
                    Menampilkan 0 instansi mitra
                @endif
            </span>

            <div class="pagination-controls">
                <a href="{{ $pelanggans->previousPageUrl() ?? '#' }}" class="page-btn {{ $pelanggans->onFirstPage() ? 'is-disabled' : '' }}">
                    Sebelumnya
                </a>

                @for($page = 1; $page <= max(1, $pelanggans->lastPage()); $page++)
                    <a href="{{ $pelanggans->url($page) }}" class="page-btn {{ $page === $pelanggans->currentPage() ? 'is-current' : '' }}">
                        {{ $page }}
                    </a>
                @endfor

                <a href="{{ $pelanggans->nextPageUrl() ?? '#' }}" class="page-btn {{ !$pelanggans->hasMorePages() ? 'is-disabled' : '' }}">
                    Selanjutnya
                </a>
            </div>
        </div>
    </section>

    <!-- Distribusi Kategori Mitra -->
    @php
        $dinasEnd = $stats['persen_dinas'];
        $swastaEnd = min(100, $stats['persen_dinas'] + $stats['persen_swasta']);
        $pendidikanEnd = min(100, $swastaEnd + $stats['persen_pendidikan']);
    @endphp
    <section class="dist-card">
        <div class="dist-left">
            <div>
                <p class="dist-eyebrow">Distribusi Kategori Mitra</p>
                <p class="dist-percent">{{ $stats['dominan_persen'] }}%</p>
                <p class="dist-caption">Didominasi {{ $stats['dominan_label'] }}</p>
            </div>
            <div
                class="dist-donut"
                id="pelangganDistDonut"
                data-dinas-end="{{ $dinasEnd }}"
                data-swasta-end="{{ $swastaEnd }}"
                data-pendidikan-end="{{ $pendidikanEnd }}"
            ></div>
        </div>

        <div class="dist-legends">
            <div class="dist-legend-item">
                <p class="dist-legend-label"><span class="legend-dot legend-dot--dinas"></span> Dinas / Pemda</p>
                <p class="dist-legend-val">{{ $stats['dinas'] }} Instansi</p>
            </div>
            <div class="dist-legend-item">
                <p class="dist-legend-label"><span class="legend-dot legend-dot--swasta"></span> Korporasi Swasta</p>
                <p class="dist-legend-val">{{ $stats['swasta'] }} Perusahaan</p>
            </div>
            <div class="dist-legend-item">
                <p class="dist-legend-label"><span class="legend-dot legend-dot--pendidikan"></span> Institusi Pendidikan</p>
                <p class="dist-legend-val">{{ $stats['pendidikan'] }} Lembaga</p>
            </div>
            <div class="dist-legend-item">
                <p class="dist-legend-label"><span class="legend-dot legend-dot--lainnya"></span> Lainnya</p>
                <p class="dist-legend-val">{{ $stats['lainnya'] }} Mitra</p>
            </div>
        </div>
    </section>
</div>

@include('pelanggan.partials.modal-create')
@include('pelanggan.partials.modal-edit')
@include('pelanggan.partials.modal-detail')
@endsection

@push('scripts')
    <script src="{{ asset('js/pelanggan.js') }}"></script>
@endpush
