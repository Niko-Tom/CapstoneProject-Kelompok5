@extends('layouts.admin')

@section('title', 'Katalog Produk & Material')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/katalog-produk.css') }}">
@endpush

@section('content')
<div
    class="katalog-page"
    id="katalogPageRoot"
    data-open-modal="{{ $errors->any() ? old('_form_type', 'create') : '' }}"
>
    <!-- Header Halaman -->
    <header class="page-header">
        <div>
            <p class="page-eyebrow">MASTER PRODUK &bull; CV PRASTY MANDIRI</p>
            <h1 class="page-title">Katalog Produk &amp; Material</h1>
            <p class="page-subtitle">
                Kelola daftar produk konveksi seragam B2B, spesifikasi teknis, estimasi harga dasar, dan direktori material kain.
            </p>
        </div>

        <div class="page-actions">
            <a href="{{ route('kategori-produk.index') }}" class="btn btn-outline">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                </svg>
                <span>Kelola Kategori</span>
            </a>

            <button type="button" id="btnOpenCreateKatalog" class="btn btn-primary">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Produk</span>
            </button>
        </div>
    </header>

    <!-- 3 Kartu KPI Ringkasan -->
    <section class="katalog-metrics">
        <article class="kpi-card">
            <div class="kpi-head">
                <div>
                    <span class="kpi-label">Total Item Katalog</span>
                    <p class="kpi-value">{{ $stats['total'] ?? 0 }}</p>
                </div>
                <div class="kpi-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </div>
            </div>
            <div class="kpi-footer">
                <span class="kpi-pill kpi-pill--green">{{ $stats['produk'] ?? 0 }} Produk</span>
                <span>&bull; {{ $stats['material_kain'] ?? 0 }} Material Kain</span>
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-head">
                <div>
                    <span class="kpi-label">Tampil di Web Publik</span>
                    <p class="kpi-value">{{ $stats['publik'] ?? 0 }}<span class="kpi-unit">Item</span></p>
                </div>
                <div class="kpi-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                </div>
            </div>
            <div class="kpi-footer">
                <span class="kpi-pill kpi-pill--indigo">Etalase Aktif</span>
                <span>Tersinkronisasi ke halaman katalog publik</span>
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-head">
                <div>
                    <span class="kpi-label">Item Aktif</span>
                    <p class="kpi-value">{{ $stats['aktif'] ?? 0 }}</p>
                </div>
                <div class="kpi-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="kpi-footer">
                <span class="kpi-pill kpi-pill--green">Siap Dipesan</span>
                <span>Dapat dipilih pada modul Pemesanan B2B</span>
            </div>
        </article>
    </section>

    <!-- Pencarian & Filter -->
    <section class="filter-card">
        <form action="{{ route('katalog-produk.index') }}" method="GET" class="filter-form">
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
                    placeholder="Cari nama produk, kode (PRD/KAI), kategori, atau bahan..."
                    class="search-input"
                >
            </div>

            <button type="submit" class="btn btn-primary">Cari</button>

            <div class="category-tabs" role="tablist" aria-label="Filter jenis item">
                <a
                    href="{{ route('katalog-produk.index', array_filter(['q' => $filters['q'] ?? '', 'kategori' => $filters['kategori'] ?? '', 'status' => $filters['status'] ?? ''])) }}"
                    class="category-tab {{ ($filters['jenis_item'] ?? '') === '' ? 'is-active' : '' }}"
                >
                    Semua Jenis
                </a>
                @foreach($jenisOptions as $jenisKey => $jenisLabel)
                    <a
                        href="{{ route('katalog-produk.index', array_filter(['q' => $filters['q'] ?? '', 'jenis_item' => $jenisKey, 'kategori' => $filters['kategori'] ?? '', 'status' => $filters['status'] ?? ''])) }}"
                        class="category-tab {{ ($filters['jenis_item'] ?? '') === $jenisKey ? 'is-active' : '' }}"
                    >
                        {{ $jenisLabel }}
                    </a>
                @endforeach
            </div>

            <select name="kategori" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Kategori</option>
                @foreach($kategoris as $kat)
                    @php
                        $isKatSelected = ((string) ($filters['kategori'] ?? '') === (string) $kat->id)
                            || (($filters['kategori'] ?? '') === $kat->nama_kategori);
                    @endphp
                    <option value="{{ $kat->id }}" {{ $isKatSelected ? 'selected' : '' }}>
                        {{ $kat->nama_kategori }}
                    </option>
                @endforeach
            </select>

            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="aktif" {{ ($filters['status'] ?? '') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="non-aktif" {{ ($filters['status'] ?? '') === 'non-aktif' ? 'selected' : '' }}>Non-Aktif</option>
            </select>

            <a href="{{ route('katalog-produk.index') }}" class="btn-icon-reset" title="Reset filter" aria-label="Reset filter">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </a>
        </form>
    </section>

    <!-- Tabel Master Katalog Produk -->
    <section class="table-card">
        <form id="bulkActionForm" action="{{ route('katalog-produk.bulk-action') }}" method="POST" class="bulk-action-bar">
            @csrf
            <input type="hidden" name="action" id="bulkActionInput" value="">
            <div id="bulkHiddenIds"></div>

            <div class="bulk-action-info">
                <span class="bulk-count-pill" id="bulkSelectedCount">0</span>
                <span>item dipilih untuk aksi massal</span>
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
            <table class="katalog-table">
                <thead>
                    <tr>
                        <th class="col-check"><input type="checkbox" id="selectAllKatalog" aria-label="Pilih semua item"></th>
                        <th>PRODUK / MATERIAL</th>
                        <th>KATEGORI &amp; JENIS</th>
                        <th>HARGA MULAI DARI</th>
                        <th>MIN. ORDER</th>
                        <th>VISIBILITAS</th>
                        <th>STATUS</th>
                        <th>AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($produks as $produk)
                        @php
                            $kategoriDisplay = $produk->kategoriProduk?->nama_kategori ?? $produk->kategori;
                        @endphp
                        <tr
                            data-id="{{ $produk->id }}"
                            data-kode="{{ $produk->kode_produk }}"
                            data-jenis="{{ $produk->jenis_item }}"
                            data-nama="{{ $produk->nama_produk }}"
                            data-kategori-id="{{ $produk->kategori_produk_id ?? '' }}"
                            data-kategori="{{ $kategoriDisplay }}"
                            data-label-seri="{{ $produk->label_seri ?? '' }}"
                            data-badge="{{ $produk->badge_unggulan ?? '' }}"
                            data-deskripsi="{{ $produk->deskripsi_spesifikasi }}"
                            data-bahan="{{ $produk->rekomendasi_bahan ?? '' }}"
                            data-karakteristik="{{ $produk->karakteristik_fisik ?? '' }}"
                            data-cocok="{{ $produk->cocok_untuk ?? '' }}"
                            data-kustomisasi="{{ $produk->opsi_kustomisasi ?? '' }}"
                            data-harga="{{ (float) $produk->harga_mulai_dari }}"
                            data-harga-formatted="{{ $produk->harga_formatted }}"
                            data-min-order="{{ $produk->min_order_pcs }}"
                            data-urutan="{{ $produk->urutan_tampil }}"
                            data-publik="{{ $produk->tampil_publik ? '1' : '0' }}"
                            data-status="{{ $produk->status_aktif }}"
                            data-foto-url="{{ $produk->foto_url ?? '' }}"
                            data-update-url="{{ route('katalog-produk.update', $produk) }}"
                        >
                            <td class="col-check">
                                <input type="checkbox" class="js-row-checkbox" value="{{ $produk->id }}" aria-label="Pilih {{ $produk->nama_produk }}">
                            </td>
                            <td>
                                <div class="produk-cell">
                                    @if($produk->foto_url)
                                        <img src="{{ $produk->foto_url }}" alt="{{ $produk->nama_produk }}" class="produk-thumb">
                                    @else
                                        <div class="produk-thumb produk-thumb--placeholder">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                        </div>
                                    @endif
                                    <div>
                                        <div class="produk-name-row">
                                            <p class="produk-name">{{ $produk->nama_produk }}</p>
                                            @if($produk->badge_unggulan)
                                                <span class="unggulan-badge">{{ $produk->badge_unggulan }}</span>
                                            @endif
                                        </div>
                                        <p class="produk-meta">
                                            {{ $produk->kode_produk }}
                                            @if($produk->label_seri)
                                                &bull; {{ $produk->label_seri }}
                                            @endif
                                            &bull; Urutan {{ $produk->nomor_seri }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <p class="kat-name">{{ $kategoriDisplay }}</p>
                                <span class="jenis-badge {{ $produk->jenis_item === 'material_kain' ? 'jenis-badge--kain' : 'jenis-badge--produk' }}">
                                    {{ $jenisOptions[$produk->jenis_item] ?? $produk->jenis_item }}
                                </span>
                            </td>
                            <td>
                                <p class="harga-val">{{ $produk->harga_formatted }}</p>
                                <p class="harga-sub">{{ $produk->jenis_item === 'material_kain' ? 'referensi bahan' : 'per pcs (estimasi)' }}</p>
                            </td>
                            <td>
                                <span class="min-order-pill">{{ $produk->min_order_pcs }} pcs</span>
                            </td>
                            <td>
                                <span class="vis-badge {{ $produk->tampil_publik ? 'vis-badge--publik' : 'vis-badge--internal' }}">
                                    {{ $produk->tampil_publik ? 'Publik' : 'Internal' }}
                                </span>
                            </td>
                            <td>
                                <span class="status-chip {{ $produk->is_aktif ? 'status-chip--aktif' : 'status-chip--nonaktif' }}">
                                    <span class="status-chip-dot"></span>
                                    <span>{{ $produk->is_aktif ? 'Aktif' : 'Non-Aktif' }}</span>
                                </span>
                            </td>
                            <td>
                                <div class="action-group">
                                    <button
                                        type="button"
                                        class="btn-row-action btn-row-action--view js-view-katalog"
                                        title="Lihat Detail {{ $produk->nama_produk }}"
                                        aria-label="Lihat Detail {{ $produk->nama_produk }}"
                                    >
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        class="btn-row-action btn-row-action--edit js-edit-katalog"
                                        title="Edit {{ $produk->nama_produk }}"
                                        aria-label="Edit {{ $produk->nama_produk }}"
                                    >
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                        </svg>
                                    </button>

                                    <form
                                        action="{{ route('katalog-produk.destroy', $produk) }}"
                                        method="POST"
                                        class="js-delete-form"
                                        data-nama="{{ $produk->nama_produk }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="btn-row-action btn-row-action--delete"
                                            title="Hapus {{ $produk->nama_produk }}"
                                            aria-label="Hapus {{ $produk->nama_produk }}"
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
                                    Belum ada data katalog produk atau material yang sesuai dengan pencarian atau filter.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <span>
                @if($produks->total() > 0)
                    Menampilkan <strong>{{ $produks->firstItem() }}–{{ $produks->lastItem() }}</strong> dari <strong>{{ $produks->total() }}</strong> item katalog
                @else
                    Menampilkan 0 item katalog
                @endif
            </span>

            <div class="pagination-controls">
                <a href="{{ $produks->previousPageUrl() ?? '#' }}" class="page-btn {{ $produks->onFirstPage() ? 'is-disabled' : '' }}">
                    Sebelumnya
                </a>

                @for($page = 1; $page <= max(1, $produks->lastPage()); $page++)
                    <a href="{{ $produks->url($page) }}" class="page-btn {{ $page === $produks->currentPage() ? 'is-current' : '' }}">
                        {{ $page }}
                    </a>
                @endfor

                <a href="{{ $produks->nextPageUrl() ?? '#' }}" class="page-btn {{ !$produks->hasMorePages() ? 'is-disabled' : '' }}">
                    Selanjutnya
                </a>
            </div>
        </div>
    </section>
</div>

@include('katalog-produk.partials.modal-create')
@include('katalog-produk.partials.modal-edit')
@include('katalog-produk.partials.modal-detail')
@endsection

@push('scripts')
    <script src="{{ asset('js/katalog-produk.js') }}"></script>
@endpush
