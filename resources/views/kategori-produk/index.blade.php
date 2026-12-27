@extends('layouts.admin')

@section('title', 'Daftar Kategori Produk')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/kategori-produk.css') }}">
@endpush

@section('content')
<div
    class="kategori-page"
    id="kategoriPageRoot"
    data-open-modal="{{ $errors->any() ? old('_form_type', 'create') : '' }}"
    data-check-duplicate-url="{{ route('kategori-produk.check-duplicate') }}"
>
    <!-- Header Halaman -->
    <header class="page-header">
        <div>
            <p class="page-eyebrow">KATALOG PRODUK &bull; CV PRASTY MANDIRI</p>
            <h1 class="page-title">Daftar Kategori Produk</h1>
            <p class="page-subtitle">
                Kelola pengelompokan kategori produk garment dan material kain secara dinamis agar katalog dan pemesanan B2B tetap terstruktur.
            </p>
        </div>

        <div class="page-actions">
            <a href="{{ route('katalog-produk.index') }}" class="btn btn-outline">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                </svg>
                <span>Lihat Daftar Produk</span>
            </a>

            <button type="button" id="btnOpenCreateKategori" class="btn btn-primary">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Kategori</span>
            </button>
        </div>
    </header>

    <!-- 3 Kartu KPI Ringkasan -->
    <section class="kategori-metrics">
        <article class="kpi-card">
            <div class="kpi-head">
                <div>
                    <span class="kpi-label">Total Kategori</span>
                    <p class="kpi-value">{{ $stats['total'] ?? 0 }}</p>
                </div>
                <div class="kpi-icon kpi-icon--indigo">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                    </svg>
                </div>
            </div>
            <div class="kpi-footer">
                <span class="kpi-pill kpi-pill--indigo">{{ $stats['produk'] ?? 0 }} Produk</span>
                <span>&bull; {{ $stats['material_kain'] ?? 0 }} Material Kain</span>
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-head">
                <div>
                    <span class="kpi-label">Kategori Aktif</span>
                    <p class="kpi-value">{{ $stats['aktif'] ?? 0 }}<span class="kpi-unit">Aktif</span></p>
                </div>
                <div class="kpi-icon kpi-icon--emerald">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="kpi-footer">
                <span class="kpi-pill kpi-pill--green">Siap Dipilih</span>
                <span>Tersedia pada form Daftar Produk &amp; Pesanan</span>
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-head">
                <div>
                    <span class="kpi-label">Total Item Terkait</span>
                    <p class="kpi-value">{{ $stats['total_item_terkait'] ?? 0 }}<span class="kpi-unit">Item</span></p>
                </div>
                <div class="kpi-icon kpi-icon--slate">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </div>
            </div>
            <div class="kpi-footer">
                <span class="kpi-pill kpi-pill--slate">Terhubung</span>
                <span>Produk &amp; material yang sudah dikelompokkan</span>
            </div>
        </article>
    </section>

    <!-- Pencarian & Filter -->
    <section class="filter-card">
        <form action="{{ route('kategori-produk.index') }}" method="GET" class="filter-form" id="kategoriFilterForm">
            @if(($filters['jenis_item'] ?? '') !== '')
                <input type="hidden" name="jenis_item" value="{{ $filters['jenis_item'] }}">
            @endif

            <div class="search-box">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] ?? '' }}"
                    placeholder="Cari nama kategori, kode (KAT-xxx), atau deskripsi..."
                    class="search-input"
                >
            </div>

            <button type="submit" class="btn btn-primary">Cari</button>

            <div class="category-tabs" role="tablist" aria-label="Filter jenis item kategori">
                <a
                    href="{{ route('kategori-produk.index', array_filter(['q' => $filters['q'] ?? '', 'status' => $filters['status'] ?? ''])) }}"
                    class="category-tab {{ ($filters['jenis_item'] ?? '') === '' ? 'is-active' : '' }}"
                >
                    Semua Jenis
                </a>
                @foreach($jenisOptions as $jenisKey => $jenisLabel)
                    <a
                        href="{{ route('kategori-produk.index', array_filter(['q' => $filters['q'] ?? '', 'jenis_item' => $jenisKey, 'status' => $filters['status'] ?? ''])) }}"
                        class="category-tab {{ ($filters['jenis_item'] ?? '') === $jenisKey ? 'is-active' : '' }}"
                    >
                        {{ $jenisLabel }}
                    </a>
                @endforeach
            </div>

            <select name="status" class="filter-select js-auto-submit" aria-label="Filter status kategori">
                <option value="">Semua Status</option>
                <option value="aktif" {{ ($filters['status'] ?? '') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="non-aktif" {{ ($filters['status'] ?? '') === 'non-aktif' ? 'selected' : '' }}>Non-Aktif</option>
            </select>

            <a href="{{ route('kategori-produk.index') }}" class="btn-icon-reset" title="Reset filter" aria-label="Reset filter">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </a>
        </form>
    </section>

    <!-- Tabel Daftar Kategori -->
    <section class="table-card">
        <form id="bulkActionForm" action="{{ route('kategori-produk.bulk-action') }}" method="POST" class="bulk-action-bar">
            @csrf
            <input type="hidden" name="action" id="bulkActionInput" value="">
            <div id="bulkHiddenIds"></div>

            <div class="bulk-action-info">
                <span class="bulk-count-pill" id="bulkSelectedCount">0</span>
                <span>kategori dipilih untuk aksi massal</span>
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
            <table class="kategori-table">
                <thead>
                    <tr>
                        <th class="col-check">
                            <input type="checkbox" id="selectAllKategori" aria-label="Pilih semua kategori">
                        </th>
                        <th>NO.</th>
                        <th>NAMA KATEGORI</th>
                        <th>JENIS ITEM</th>
                        <th>JUMLAH ITEM</th>
                        <th>URUTAN</th>
                        <th>STATUS</th>
                        <th class="col-actions">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($kategoris as $idx => $kategori)
                        <tr
                            data-id="{{ $kategori->id }}"
                            data-kode="{{ $kategori->kode_kategori }}"
                            data-nama="{{ $kategori->nama_kategori }}"
                            data-jenis="{{ $kategori->jenis_item }}"
                            data-deskripsi="{{ $kategori->deskripsi ?? '' }}"
                            data-urutan="{{ $kategori->urutan_tampil }}"
                            data-status="{{ $kategori->status_aktif }}"
                            data-items-count="{{ $kategori->katalog_produks_count }}"
                            data-update-url="{{ route('kategori-produk.update', $kategori) }}"
                        >
                            <td class="col-check">
                                <input type="checkbox" class="js-row-checkbox" value="{{ $kategori->id }}" aria-label="Pilih {{ $kategori->nama_kategori }}">
                            </td>
                            <td class="col-no">{{ $kategoris->firstItem() + $idx }}</td>
                            <td>
                                <p class="kat-title">{{ $kategori->nama_kategori }}</p>
                                <p class="kat-meta">
                                    <span class="kat-code">{{ $kategori->kode_kategori }}</span>
                                    @if($kategori->deskripsi)
                                        &bull; {{ \Illuminate\Support\Str::limit($kategori->deskripsi, 70) }}
                                    @endif
                                </p>
                            </td>
                            <td>
                                <span class="jenis-badge {{ $kategori->jenis_item === 'material_kain' ? 'jenis-badge--kain' : 'jenis-badge--produk' }}">
                                    {{ $jenisOptions[$kategori->jenis_item] ?? $kategori->jenis_item }}
                                </span>
                            </td>
                            <td>
                                <a
                                    href="{{ route('katalog-produk.index', ['kategori' => $kategori->id]) }}"
                                    class="item-count-link"
                                    title="Lihat daftar item pada kategori {{ $kategori->nama_kategori }}"
                                >
                                    {{ $kategori->katalog_produks_count }} Item
                                </a>
                            </td>
                            <td class="col-order">#{{ $kategori->urutan_tampil }}</td>
                            <td>
                                <span class="status-chip {{ $kategori->is_aktif ? 'status-chip--aktif' : 'status-chip--nonaktif' }}">
                                    <span class="status-chip-dot"></span>
                                    <span>{{ $kategori->is_aktif ? 'Aktif' : 'Non-Aktif' }}</span>
                                </span>
                            </td>
                            <td class="col-actions">
                                <div class="action-group">
                                    <button
                                        type="button"
                                        class="btn-row-action btn-row-action--edit js-edit-kategori"
                                        title="Edit kategori {{ $kategori->nama_kategori }}"
                                        aria-label="Edit kategori {{ $kategori->nama_kategori }}"
                                    >
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                        </svg>
                                    </button>

                                    <form
                                        action="{{ route('kategori-produk.destroy', $kategori) }}"
                                        method="POST"
                                        class="js-delete-form"
                                        data-nama="{{ $kategori->nama_kategori }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="btn-row-action btn-row-action--delete"
                                            title="Hapus kategori {{ $kategori->nama_kategori }}"
                                            aria-label="Hapus kategori {{ $kategori->nama_kategori }}"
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
                            <td colspan="8">
                                <div class="empty-state">
                                    Belum ada kategori produk yang sesuai dengan pencarian atau filter.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <span>
                @if($kategoris->total() > 0)
                    Menampilkan <strong>{{ $kategoris->firstItem() }}–{{ $kategoris->lastItem() }}</strong> dari <strong>{{ $kategoris->total() }}</strong> kategori
                @else
                    Menampilkan 0 kategori
                @endif
            </span>

            <div class="pagination-controls">
                <a href="{{ $kategoris->previousPageUrl() ?? '#' }}" class="page-btn {{ $kategoris->onFirstPage() ? 'is-disabled' : '' }}">
                    Sebelumnya
                </a>

                @for($page = 1; $page <= max(1, $kategoris->lastPage()); $page++)
                    <a href="{{ $kategoris->url($page) }}" class="page-btn {{ $page === $kategoris->currentPage() ? 'is-current' : '' }}">
                        {{ $page }}
                    </a>
                @endfor

                <a href="{{ $kategoris->nextPageUrl() ?? '#' }}" class="page-btn {{ !$kategoris->hasMorePages() ? 'is-disabled' : '' }}">
                    Selanjutnya
                </a>
            </div>
        </div>
    </section>
</div>

@include('kategori-produk.partials.modal-create')
@include('kategori-produk.partials.modal-edit')
@endsection

@push('scripts')
    <script src="{{ asset('js/kategori-produk.js') }}"></script>
@endpush
