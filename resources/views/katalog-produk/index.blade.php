
@extends('layouts.admin')

@section('title', 'Katalog Produk')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/katalog-produk.css') }}">
@endpush

@section('content')

<div
    class="katalog-page"
    id="katalogPageRoot"
    data-open-modal="{{ $errors->any() ? old('_form_type', 'create') : '' }}"
    data-edit-id="{{ old('_produk_id', '') }}"
>

    <!-- Header -->
    <header class="page-header">
        <div>
            <p class="page-eyebrow">
                INVENTARIS PRODUK &bull; CV PRASTY MANDIRI
            </p>

            <h1 class="page-title">Katalog Produk</h1>

            <p class="page-subtitle">
                Kelola informasi, harga, stok, dan foto produk perusahaan.
            </p>
        </div>

        <div class="page-actions">
            <button type="button" id="btnOpenCreateProduk" class="btn btn-primary">
                <span>+ Tambah Produk</span>
            </button>
        </div>
    </header>

    <!-- Statistik -->
    <section class="produk-metrics">

        <article class="kpi-card">
            <span class="kpi-label">Total Produk</span>
            <p class="kpi-value">{{ $stats['total'] }}</p>
            <span>Produk terdaftar</span>
        </article>

        <article class="kpi-card">
            <span class="kpi-label">Total Stok</span>
            <p class="kpi-value">
                {{ number_format($stats['total_stok'], 0, ',', '.') }}
            </p>
            <span>Unit tersedia</span>
        </article>

        <article class="kpi-card">
            <span class="kpi-label">Stok Menipis</span>
            <p class="kpi-value">{{ $stats['stok_menipis'] }}</p>
            <span>Produk dengan stok maksimal 5</span>
        </article>

        <article class="kpi-card">
            <span class="kpi-label">Kategori Produk</span>
            <p class="kpi-value">{{ $stats['total_kategori'] }}</p>
            <span>Kategori terdaftar</span>
        </article>

    </section>

    <!-- Filter -->
    
<!-- Filter Pencarian dan Kategori -->
<section class="filter-card">
    <form action="{{ route('katalog-produk.index') }}"
          method="GET"
          class="filter-form">

        <div class="search-box">
            <input
                type="text"
                name="q"
                value="{{ $filters['q'] }}"
                placeholder="Cari kode, nama, atau kategori produk..."
                class="search-input"
            >
        </div>

        <button type="submit" class="btn btn-primary">
            Cari
        </button>

        <select
            name="kategori"
            class="filter-select"
            onchange="this.form.submit()"
        >
            <option value="">Semua Kategori</option>

            @foreach($kategoriOptions as $kategori)
                <option value="{{ $kategori }}"
                    {{ $filters['kategori'] === $kategori ? 'selected' : '' }}>
                    {{ $kategori }}
                </option>
            @endforeach
        </select>

        <a href="{{ route('katalog-produk.index') }}"
           class="btn btn-outline">
            Reset
        </a>

    </form>
</section>

    </section>

    <!-- Tabel Produk -->
    <section class="table-card">

        <div class="table-responsive">
            <table class="produk-table">

                <thead>
                    <tr>
                        <th>FOTO</th>
                        <th>KODE PRODUK</th>
                        <th>NAMA PRODUK</th>
                        <th>KATEGORI</th>
                        <th>HARGA</th>
                        <th>STOK</th>
                        <th>AKSI</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($produks as $produk)

                        <tr
                            data-id="{{ $produk->id }}"
                            data-kode="{{ $produk->kode_produk }}"
                            data-nama="{{ $produk->nama_produk }}"
                            data-kategori="{{ $produk->kategori }}"
                            data-deskripsi="{{ $produk->deskripsi }}"
                            data-harga="{{ $produk->harga }}"
                            data-stok="{{ $produk->stok }}"
                            data-foto="{{ $produk->foto }}"
                            data-foto-url="{{ $produk->foto ? asset('storage/' . $produk->foto) : '' }}"
                            data-update-url="{{ route('katalog-produk.update', $produk) }}"
                        >

                            <td>
                                @if($produk->foto)
                                    <img
                                        src="{{ asset('storage/' . $produk->foto) }}"
                                        alt="{{ $produk->nama_produk }}"
                                        class="produk-thumbnail"
                                    >
                                @else
                                    <div class="produk-no-image">
                                        No Image
                                    </div>
                                @endif
                            </td>

                            <td>{{ $produk->kode_produk }}</td>

                            <td>{{ $produk->nama_produk }}</td>

                            <td>{{ $produk->kategori }}</td>

                            <td>
                                Rp {{ number_format($produk->harga, 0, ',', '.') }}
                            </td>

                            <td>
                                <span class="{{ $produk->stok <= 5 ? 'stok-warning' : 'stok-normal' }}">
                                    {{ $produk->stok }}
                                </span>
                            </td>

                            <td>
                                <div class="action-group">

                                    <button
                                        type="button"
                                        class="btn-row-action btn-row-action--edit js-edit-produk"
                                        title="Edit Produk"
                                    >
                                        Edit
                                    </button>

                                    <form
                                        action="{{ route('katalog-produk.destroy', $produk) }}"
                                        method="POST"
                                        class="js-delete-produk"
                                        data-nama="{{ $produk->nama_produk }}"
                                    >
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit"
                                                class="btn-row-action btn-row-action--delete">
                                            Hapus
                                        </button>
                                    </form>

                                </div>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="7">
                                <div class="empty-state">
                                    Belum ada produk yang terdaftar.
                                </div>
                            </td>
                        </tr>

                    @endforelse

                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        
<div class="table-footer">

    <div class="table-info">
        @if($produks->total() > 0)
            Menampilkan
            <strong>{{ $produks->firstItem() }}–{{ $produks->lastItem() }}</strong>
            dari
            <strong>{{ $produks->total() }}</strong>
            produk

            @if($filters['q'] || $filters['kategori'])
                <span class="filter-active-label">
                    Hasil pencarian
                </span>
            @endif
        @else
            Tidak ada produk yang ditemukan.
        @endif
    </div>

    @if($produks->hasPages())
        <div class="pagination-wrapper">
            {{ $produks->onEachSide(1)->links() }}
        </div>
    @endif

</div>


    </section>

</div>

@include('katalog-produk.partials.modal-create')
@include('katalog-produk.partials.modal-edit')

@endsection

@push('scripts')
    <script src="{{ asset('js/katalog-produk.js') }}"></script>
@endpush
