@extends('layouts.admin')

@section('title', 'Daftar Pesanan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pesanan.css') }}">
@endpush

@section('content')
@php
    $statusOptions = $statusOptions ?? \App\Models\Pesanan::STATUS_OPTIONS;
    $tahapOptions = $tahapOptions ?? \App\Models\Pesanan::TAHAP_PRODUKSI_OPTIONS;
    $metodePenyerahanOptions = $metodePenyerahanOptions ?? \App\Models\Pesanan::METODE_PENYERAHAN_OPTIONS;
    $metodeUkurOptions = $metodeUkurOptions ?? \App\Models\DetailPesanan::METODE_UKUR_OPTIONS;
    $kategoriJahitOptions = $kategoriJahitOptions ?? \App\Models\DetailPesanan::KATEGORI_JAHIT_OPTIONS;
    $kategoriProdukOptions = $kategoriProdukOptions ?? [];
    $pelanggans = $pelanggans ?? collect();
    $katalogProduks = $katalogProduks ?? collect();
    $nextKode = $nextKode ?? \App\Models\Pesanan::generateNextCode();
    $filters = array_merge(['q' => '', 'status' => '', 'periode' => '', 'kategori' => ''], $filters ?? []);
    $stats = array_merge([
        'total' => 0,
        'aktif' => 0,
        'sedang_dijahit' => 0,
        'menunggu_ukur' => 0,
        'deadline_minggu_ini' => 0,
        'count_pending' => 0,
        'count_dalam_proses' => 0,
        'count_selesai' => 0,
        'count_dikirim' => 0,
        'count_dibatalkan' => 0,
        'antrian_potong' => 0,
    ], $stats ?? []);
@endphp

<div
    class="pesanan-page"
    id="pesananPageRoot"
    data-open-modal="{{ $errors->any() ? old('_form_type', 'create') : '' }}"
    data-min-order="{{ \App\Models\DetailPesanan::MIN_ORDER_PCS }}"
>
    <!-- Header Halaman -->
    <header class="page-header">
        <div>
            <p class="page-eyebrow">MANAJEMEN PESANAN B2B &bull; CV PRASTY MANDIRI</p>
            <h1 class="page-title">Pesanan</h1>
            <p class="page-subtitle">
                Kelola pesanan pakaian seragam B2B, rincian item multi-produk, distribusi ukuran, tenggat waktu, dan status pengerjaan.
            </p>
        </div>

        <div class="page-actions">
            <a
                href="{{ route('pesanan.export', array_filter($filters)) }}"
                class="btn btn-outline"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Ekspor Data</span>
            </a>

            <button type="button" id="btnOpenCreatePesanan" class="btn btn-primary">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Buat Pesanan Baru</span>
            </button>
        </div>
    </header>

    <!-- 4 Kartu KPI Ringkasan -->
    <section class="pesanan-metrics">
        <article class="kpi-card">
            <div class="kpi-head">
                <div>
                    <span class="kpi-label">Total Pesanan Aktif</span>
                    <div class="kpi-value-row">
                        <p class="kpi-value">{{ $stats['aktif'] }}</p>
                        <span class="kpi-note kpi-note--green">Aktif produksi</span>
                    </div>
                </div>
                <div class="kpi-icon kpi-icon--indigo">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </div>
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-head">
                <div>
                    <span class="kpi-label">Sedang Dijahit</span>
                    <div class="kpi-value-row">
                        <p class="kpi-value">{{ $stats['sedang_dijahit'] }}</p>
                        <span class="kpi-note">Pesanan berjalan</span>
                    </div>
                </div>
                <div class="kpi-icon kpi-icon--blue">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.121 14.121L19 19m-7-7l7-7m-7 7l-2.879 2.879M12 12L9.121 9.121m0 5.758a3 3 0 10-4.243 4.243 3 3 0 004.243-4.243zm0-5.758a3 3 0 10-4.243-4.243 3 3 0 004.243 4.243z" />
                    </svg>
                </div>
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-head">
                <div>
                    <span class="kpi-label">Menunggu Ukur</span>
                    <div class="kpi-value-row">
                        <p class="kpi-value">{{ $stats['menunggu_ukur'] }}</p>
                        <span class="kpi-note kpi-note--amber">Perlu jadwal tim</span>
                    </div>
                </div>
                <div class="kpi-icon kpi-icon--amber">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                    </svg>
                </div>
            </div>
        </article>

        <article class="kpi-card">
            <div class="kpi-head">
                <div>
                    <span class="kpi-label">Tenggat Minggu Ini</span>
                    <div class="kpi-value-row">
                        <p class="kpi-value kpi-value--crimson">{{ $stats['deadline_minggu_ini'] }}</p>
                        <span class="kpi-note">Prioritas QC</span>
                    </div>
                </div>
                <div class="kpi-icon kpi-icon--crimson">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
            </div>
        </article>
    </section>

    <!-- Tab Status Cepat -->
    <nav class="status-tab-strip" aria-label="Filter status pesanan">
        <a
            href="{{ route('pesanan.index', array_filter(['q' => $filters['q'], 'periode' => $filters['periode'], 'kategori' => $filters['kategori']])) }}"
            class="status-tab-item {{ $filters['status'] === '' ? 'is-active' : '' }}"
        >
            <span>Semua Pesanan</span>
            <span class="status-tab-count">{{ $stats['total'] }}</span>
        </a>

        <a
            href="{{ route('pesanan.index', array_filter(['q' => $filters['q'], 'status' => 'pending', 'periode' => $filters['periode'], 'kategori' => $filters['kategori']])) }}"
            class="status-tab-item {{ $filters['status'] === 'pending' ? 'is-active' : '' }}"
        >
            <span>Menunggu Produksi</span>
            <span class="status-tab-count">{{ $stats['count_pending'] }}</span>
        </a>

        <a
            href="{{ route('pesanan.index', array_filter(['q' => $filters['q'], 'status' => 'dalam_proses', 'periode' => $filters['periode'], 'kategori' => $filters['kategori']])) }}"
            class="status-tab-item {{ $filters['status'] === 'dalam_proses' ? 'is-active' : '' }}"
        >
            <span>Dalam Proses Jahit</span>
            <span class="status-tab-count">{{ $stats['count_dalam_proses'] }}</span>
        </a>

        <a
            href="{{ route('pesanan.index', array_filter(['q' => $filters['q'], 'status' => 'selesai', 'periode' => $filters['periode'], 'kategori' => $filters['kategori']])) }}"
            class="status-tab-item {{ $filters['status'] === 'selesai' ? 'is-active' : '' }}"
        >
            <span>Selesai</span>
            <span class="status-tab-count">{{ $stats['count_selesai'] }}</span>
        </a>

        <a
            href="{{ route('pesanan.index', array_filter(['q' => $filters['q'], 'status' => 'dikirim', 'periode' => $filters['periode'], 'kategori' => $filters['kategori']])) }}"
            class="status-tab-item {{ $filters['status'] === 'dikirim' ? 'is-active' : '' }}"
        >
            <span>Dikirim</span>
            <span class="status-tab-count">{{ $stats['count_dikirim'] }}</span>
        </a>

        <a
            href="{{ route('pesanan.index', array_filter(['q' => $filters['q'], 'status' => 'dibatalkan', 'periode' => $filters['periode'], 'kategori' => $filters['kategori']])) }}"
            class="status-tab-item {{ $filters['status'] === 'dibatalkan' ? 'is-active' : '' }}"
        >
            <span>Dibatalkan</span>
            <span class="status-tab-count">{{ $stats['count_dibatalkan'] }}</span>
        </a>
    </nav>

    <!-- Toolbar Pencarian & Filter -->
    <section class="filter-card">
        <form action="{{ route('pesanan.index') }}" method="GET" class="filter-form">
            <div class="search-box">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari nomor pesanan, nama instansi, PIC, atau item busana..."
                    class="search-input"
                >
            </div>

            <button type="submit" class="btn btn-primary">Cari</button>

            <select name="status" class="filter-select" onchange="this.form.submit()" aria-label="Filter status">
                <option value="">Semua Status</option>
                @foreach($statusOptions as $statusKey => $statusLabel)
                    <option value="{{ $statusKey }}" {{ $filters['status'] === $statusKey ? 'selected' : '' }}>
                        {{ $statusLabel }}
                    </option>
                @endforeach
            </select>

            <select name="periode" class="filter-select" onchange="this.form.submit()" aria-label="Filter rentang waktu">
                <option value="">Rentang Tanggal</option>
                <option value="minggu_ini" {{ $filters['periode'] === 'minggu_ini' ? 'selected' : '' }}>Tenggat Minggu Ini</option>
                <option value="bulan_ini" {{ $filters['periode'] === 'bulan_ini' ? 'selected' : '' }}>Bulan Ini</option>
                <option value="terlambat" {{ $filters['periode'] === 'terlambat' ? 'selected' : '' }}>Melewati Tenggat</option>
            </select>

            <select name="kategori" class="filter-select" onchange="this.form.submit()" aria-label="Filter jenis pakaian">
                <option value="">Semua Jenis Pakaian</option>
                @foreach($kategoriProdukOptions as $katKey => $katLabel)
                    @if($katKey !== 'Material Kain')
                        <option value="{{ $katKey }}" {{ $filters['kategori'] === $katKey ? 'selected' : '' }}>
                            {{ $katKey }}
                        </option>
                    @endif
                @endforeach
            </select>

            <a href="{{ route('pesanan.index') }}" class="btn-icon-reset" title="Reset filter" aria-label="Reset filter">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </a>
        </form>
    </section>

    <!-- Tabel Daftar Pesanan -->
    <section class="table-card">
        <form id="bulkActionForm" action="{{ route('pesanan.bulk-action') }}" method="POST" class="bulk-action-bar">
            @csrf
            <input type="hidden" name="action" id="bulkActionInput" value="">
            <div id="bulkHiddenIds"></div>

            <div class="bulk-action-info">
                <span class="bulk-count-pill" id="bulkSelectedCount">0</span>
                <span>pesanan dipilih untuk aksi massal</span>
            </div>

            <div class="bulk-action-buttons">
                <button type="button" class="btn btn-sm btn-outline js-bulk-trigger" data-bulk-action="proses">
                    Tandai Dalam Proses
                </button>
                <button type="button" class="btn btn-sm btn-success-outline js-bulk-trigger" data-bulk-action="selesai">
                    Tandai Selesai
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
            <table class="pesanan-table">
                <thead>
                    <tr>
                        <th class="col-check">
                            <input type="checkbox" id="selectAllPesanan" aria-label="Pilih semua pesanan">
                        </th>
                        <th>NO. PESANAN &amp; TANGGAL</th>
                        <th>PELANGGAN / INSTANSI</th>
                        <th>ITEM &amp; KUANTITAS</th>
                        <th>TENGGAT</th>
                        <th>STATUS</th>
                        <th>AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pesanans as $pesanan)
                        @php
                            $firstItem = $pesanan->detailPesanans->first();
                            $otherItemsCount = max(0, $pesanan->detailPesanans->count() - 1);
                            $sisaHari = $pesanan->sisa_hari_deadline;
                            $isActiveOrder = in_array($pesanan->status_pesanan, ['pending', 'dalam_proses'], true);
                            $deadlineClass = 'deadline-sub--normal';
                            if ($isActiveOrder && $sisaHari < 0) {
                                $deadlineClass = 'deadline-sub--danger';
                            } elseif ($isActiveOrder && $sisaHari <= 7) {
                                $deadlineClass = 'deadline-sub--warn';
                            } elseif (! $isActiveOrder) {
                                $deadlineClass = 'deadline-sub--done';
                            }

                            $statusChipClass = match ($pesanan->status_pesanan) {
                                'pending' => 'status-chip--amber',
                                'dalam_proses' => 'status-chip--indigo',
                                'selesai' => 'status-chip--emerald',
                                'dikirim' => 'status-chip--sky',
                                'dibatalkan' => 'status-chip--crimson',
                                default => 'status-chip--slate',
                            };

                            $bagianNames = array_keys(\App\Models\Karyawan::BAGIAN_OPTIONS);
                            $totalQtyOrder = (int) $pesanan->total_qty;
                            $orderDivisiTotals = array_fill_keys($bagianNames, 0);
                            $itemsPayload = [];

                            foreach ($pesanan->detailPesanans as $item) {
                                $itemRealisasi = $item->realisasiPerBagian();
                                foreach ($bagianNames as $bagName) {
                                    $orderDivisiTotals[$bagName] += (int) ($itemRealisasi[$bagName] ?? 0);
                                }
                                $itemsPayload[] = [
                                    'id' => $item->id,
                                    'katalog_produk_id' => $item->katalog_produk_id,
                                    'produk_nama' => $item->katalogProduk->nama_produk ?? '',
                                    'nama_item' => $item->nama_item,
                                    'bahan_kain' => $item->bahan_kain ?? '',
                                    'kategori_jahit' => $item->kategori_jahit ?? 'Tailoring Standar',
                                    'metode_ukur' => $item->metode_ukur,
                                    'qty_s' => (int) $item->qty_s,
                                    'qty_m' => (int) $item->qty_m,
                                    'qty_l' => (int) $item->qty_l,
                                    'qty_xl' => (int) $item->qty_xl,
                                    'qty_xxl' => (int) $item->qty_xxl,
                                    'qty_custom' => (int) $item->qty_custom,
                                    'jumlah_pesanan' => (int) $item->jumlah_pesanan,
                                    'tarif_borongan_pokok' => (float) $item->tarif_borongan_pokok,
                                    'tarif_bonus_lembur' => (float) $item->tarif_bonus_lembur,
                                    'catatan_item' => $item->catatan_item ?? '',
                                    'divisi_done' => $itemRealisasi,
                                ];
                            }

                            $divisiProgressPayload = [];
                            foreach ($bagianNames as $bagName) {
                                $doneBag = (int) $orderDivisiTotals[$bagName];
                                $divisiProgressPayload[] = [
                                    'bagian' => $bagName,
                                    'done' => $doneBag,
                                    'quota' => $totalQtyOrder,
                                    'percent' => $totalQtyOrder > 0 ? min(100, (int) round(($doneBag / $totalQtyOrder) * 100)) : 0,
                                ];
                            }

                            $orderPayload = [
                                'id' => $pesanan->id,
                                'kode_pesanan' => $pesanan->kode_pesanan,
                                'pelanggan_id' => $pesanan->pelanggan_id,
                                'pelanggan_nama' => $pesanan->pelanggan->nama_instansi ?? '-',
                                'pelanggan_kode' => $pesanan->pelanggan->kode_instansi ?? '',
                                'pelanggan_pic' => $pesanan->pelanggan->nama_kontak_person ?? '-',
                                'pelanggan_hp' => $pesanan->pelanggan->no_hp_wa ?? '-',
                                'tanggal_pesanan' => $pesanan->tanggal_pesanan?->format('Y-m-d') ?? '',
                                'tanggal_pesanan_fmt' => $pesanan->tanggal_pesanan?->translatedFormat('d M Y') ?? '-',
                                'deadline_produksi' => $pesanan->deadline_produksi?->format('Y-m-d') ?? '',
                                'deadline_produksi_fmt' => $pesanan->deadline_produksi?->translatedFormat('d M Y') ?? '-',
                                'lead_time_hari' => $pesanan->lead_time_hari,
                                'metode_penyerahan' => $pesanan->metode_penyerahan,
                                'metode_penyerahan_label' => $pesanan->metode_penyerahan_label,
                                'alamat_pengiriman' => $pesanan->alamat_pengiriman ?? ($pesanan->pelanggan->alamat ?? ''),
                                'status_pesanan' => $pesanan->status_pesanan,
                                'status_label' => $pesanan->status_label,
                                'tahap_produksi' => $pesanan->tahap_produksi,
                                'tahap_label' => $pesanan->tahap_label,
                                'progres_persen' => $pesanan->progres_persen,
                                'catatan' => $pesanan->catatan ?? '',
                                'catatan_revisi' => $pesanan->catatan_revisi ?? '',
                                'creator_name' => $pesanan->creator->name ?? 'Admin Produksi',
                                'total_qty' => $totalQtyOrder,
                                'update_url' => route('pesanan.update', $pesanan),
                                'produksi_url' => route('target-produksi.index', ['tanggal' => 'all', 'pesanan_id' => $pesanan->id]),
                                'divisi_progress' => $divisiProgressPayload,
                                'items' => $itemsPayload,
                            ];
                        @endphp

                        <tr data-order-json="{{ json_encode($orderPayload) }}">
                            <td class="col-check">
                                <input
                                    type="checkbox"
                                    class="js-row-checkbox"
                                    value="{{ $pesanan->id }}"
                                    aria-label="Pilih pesanan {{ $pesanan->kode_pesanan }}"
                                >
                            </td>

                            <td>
                                <p class="kode-pesanan">{{ $pesanan->kode_pesanan }}</p>
                                <p class="tanggal-pesanan">{{ $pesanan->tanggal_pesanan?->translatedFormat('d M Y') ?? '-' }}</p>
                            </td>

                            <td>
                                <div class="instansi-cell">
                                    <div class="instansi-icon">
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="instansi-name">{{ $pesanan->pelanggan->nama_instansi ?? '-' }}</p>
                                        <p class="instansi-pic">PIC: {{ $pesanan->pelanggan->nama_kontak_person ?? '-' }}</p>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <div class="item-summary">
                                    <p class="item-title">
                                        {{ $firstItem->nama_item ?? 'Belum ada item' }}
                                        @if($otherItemsCount > 0)
                                            <span class="item-more-pill">+{{ $otherItemsCount }} item lainnya</span>
                                        @endif
                                    </p>
                                    <p class="item-meta">
                                        <strong class="qty-badge">{{ number_format($pesanan->total_qty, 0, ',', '.') }} pcs</strong>
                                        @if($firstItem?->bahan_kain)
                                            <span>&bull; {{ $firstItem->bahan_kain }}</span>
                                        @endif
                                    </p>
                                </div>
                            </td>

                            <td>
                                <p class="deadline-date">{{ $pesanan->deadline_produksi?->translatedFormat('d M Y') ?? '-' }}</p>
                                <p class="deadline-sub {{ $deadlineClass }}">
                                    @if(! $isActiveOrder)
                                        {{ $pesanan->status_label }}
                                    @elseif($sisaHari < 0)
                                        Terlambat {{ abs($sisaHari) }} hari
                                    @elseif($sisaHari === 0)
                                        Hari ini
                                    @elseif($sisaHari === 1)
                                        Besok
                                    @else
                                        {{ $sisaHari }} hari lagi
                                    @endif
                                </p>
                            </td>

                            <td>
                                @php
                                    $prodCatatanCount = (int) $pesanan->detailPesanans->sum('produksi_aktif_count');
                                @endphp
                                <span class="status-chip {{ $statusChipClass }}">
                                    <span class="status-chip-dot"></span>
                                    <span>{{ $pesanan->status_label }}</span>
                                </span>
                                <p class="tahap-meta">{{ $pesanan->tahap_label }} ({{ $pesanan->progres_persen }}%)</p>
                                @if($pesanan->status_pesanan !== 'dibatalkan')
                                    <a
                                        href="{{ route('target-produksi.index', ['tanggal' => 'all', 'pesanan_id' => $pesanan->id]) }}"
                                        class="pesanan-prod-link"
                                    >
                                        Produksi: {{ number_format($prodCatatanCount, 0, ',', '.') }} catatan &rarr;
                                    </a>
                                @endif
                            </td>

                            <td>
                                <div class="action-group">
                                    <button
                                        type="button"
                                        class="btn-detail-inline js-view-pesanan"
                                        title="Lihat Detail {{ $pesanan->kode_pesanan }}"
                                    >
                                        <span>Lihat Detail</span>
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                        </svg>
                                    </button>

                                    <button
                                        type="button"
                                        class="btn-row-action btn-row-action--edit js-edit-pesanan"
                                        title="Edit {{ $pesanan->kode_pesanan }}"
                                        aria-label="Edit {{ $pesanan->kode_pesanan }}"
                                    >
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                        </svg>
                                    </button>

                                    <form
                                        action="{{ route('pesanan.destroy', $pesanan) }}"
                                        method="POST"
                                        class="js-delete-form"
                                        data-kode="{{ $pesanan->kode_pesanan }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="btn-row-action btn-row-action--delete"
                                            title="Hapus {{ $pesanan->kode_pesanan }}"
                                            aria-label="Hapus {{ $pesanan->kode_pesanan }}"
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
                                    Belum ada data pesanan yang sesuai dengan pencarian atau filter.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <span>
                @if($pesanans->total() > 0)
                    Menampilkan <strong>{{ $pesanans->firstItem() }}–{{ $pesanans->lastItem() }}</strong> dari <strong>{{ $pesanans->total() }}</strong> pesanan
                @else
                    Menampilkan 0 pesanan
                @endif
            </span>

            <div class="pagination-controls">
                <a href="{{ $pesanans->previousPageUrl() ?? '#' }}" class="page-btn {{ $pesanans->onFirstPage() ? 'is-disabled' : '' }}">
                    &lsaquo; Sebelumnya
                </a>

                @for($page = 1; $page <= max(1, $pesanans->lastPage()); $page++)
                    <a href="{{ $pesanans->url($page) }}" class="page-btn {{ $page === $pesanans->currentPage() ? 'is-current' : '' }}">
                        {{ $page }}
                    </a>
                @endfor

                <a href="{{ $pesanans->nextPageUrl() ?? '#' }}" class="page-btn {{ !$pesanans->hasMorePages() ? 'is-disabled' : '' }}">
                    Selanjutnya &rsaquo;
                </a>
            </div>
        </div>
    </section>

    <!-- Banner Ringkasan Antrian Produksi -->
    <section class="sync-banner">
        <div class="sync-banner-left">
            <div class="sync-banner-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </div>
            <div>
                <p class="sync-banner-title">Integrasi Sinkronisasi Antrian Produksi</p>
                <p class="sync-banner-desc">
                    {{ $stats['aktif'] }} pesanan aktif siap disinkronkan ke modul Pengukuran Badan, Target Harian, dan Penggajian Borongan.
                </p>
            </div>
        </div>
        <a href="{{ route('katalog-produk.index') }}" class="btn btn-outline">Lihat Katalog Produk</a>
    </section>
</div>

<!-- Template Option Katalog Produk untuk Repeater JS -->
<template id="katalogProdukOptionsTemplate">
    <option value="">-- Pilih Produk Katalog --</option>
    @foreach($katalogProduks as $kp)
        <option
            value="{{ $kp->id }}"
            data-nama="{{ $kp->nama_produk }}"
            data-bahan="{{ $kp->rekomendasi_bahan ?? '' }}"
        >
            {{ $kp->kode_produk }} — {{ $kp->nama_produk }}
        </option>
    @endforeach
</template>

@include('pesanan.partials.modal-create')
@include('pesanan.partials.modal-edit')
@include('pesanan.partials.modal-detail')
@endsection

@push('scripts')
    <script src="{{ asset('js/pesanan.js') }}"></script>
@endpush
