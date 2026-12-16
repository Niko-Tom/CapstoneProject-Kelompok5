
@extends('layouts.admin')

@section('title', 'Target Produksi Harian')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/target-produksi.css') }}">
@endpush

@section('content')
<div class="target-page" id="targetPageRoot">

    {{-- HEADER HALAMAN --}}
    <header class="page-header">
        <div>
            <p class="page-eyebrow">
                MANAJEMEN PRODUKSI &bull; CV PRASTY MANDIRI
            </p>
            <h1 class="page-title">Target Produksi Harian</h1>
            <p class="page-subtitle">
                Pengaturan dan pemantauan target jumlah produksi
                harian setiap karyawan bagian penjahitan.
            </p>
        </div>
    </header>

    {{-- NOTIFIKASI VALIDASI --}}
    @if ($errors->any())
        <div class="target-alert target-alert--error">
            <strong>Periksa kembali data yang dimasukkan.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- RINGKASAN TARGET --}}
    <section class="target-metrics">

        <article class="target-metric-card">
            <div class="target-metric-icon target-icon--blue">
                <span>01</span>
            </div>
            <div>
                <span class="target-metric-label">Total Target</span>
                <h3 class="target-metric-value">
                    {{ number_format($stats['total'] ?? 0, 0, ',', '.') }}
                </h3>
                <span class="target-metric-caption">Penetapan target</span>
            </div>
        </article>

        <article class="target-metric-card">
            <div class="target-metric-icon target-icon--amber">
                <span>02</span>
            </div>
            <div>
                <span class="target-metric-label">Sedang Berjalan</span>
                <h3 class="target-metric-value">
                    {{ number_format($stats['berjalan'] ?? 0, 0, ',', '.') }}
                </h3>
                <span class="target-metric-caption">Target aktif dikerjakan</span>
            </div>
        </article>

        <article class="target-metric-card">
            <div class="target-metric-icon target-icon--green">
                <span>03</span>
            </div>
            <div>
                <span class="target-metric-label">Target Selesai</span>
                <h3 class="target-metric-value">
                    {{ number_format($stats['selesai'] ?? 0, 0, ',', '.') }}
                </h3>
                <span class="target-metric-caption">Target telah diselesaikan</span>
            </div>
        </article>

        <article class="target-metric-card">
            <div class="target-metric-icon target-icon--red">
                <span>04</span>
            </div>
            <div>
                <span class="target-metric-label">Dibatalkan</span>
                <h3 class="target-metric-value">
                    {{ number_format($stats['dibatalkan'] ?? 0, 0, ',', '.') }}
                </h3>
                <span class="target-metric-caption">Target tidak dilanjutkan</span>
            </div>
        </article>

    </section>

    {{-- FORM PENETAPAN TARGET --}}
    <section class="target-form-card">

        <div class="target-section-heading">
            <div>
                <span class="target-section-eyebrow">PENUGASAN PRODUKSI</span>
                <h2>Form Penetapan Target</h2>
                <p>
                    Tentukan karyawan, tanggal produksi,
                    dan jumlah target jahitan.
                </p>
            </div>
        </div>

        <form
            action="{{ route('target-produksi.store') }}"
            method="POST"
            class="target-form"
        >
            @csrf

            <div class="target-form-grid">

                {{-- PILIH PENJAHIT --}}
                <div class="target-field">
                    <label for="karyawan_id">
                        Nama Penjahit <span>*</span>
                    </label>

                    <select
                        name="karyawan_id"
                        id="karyawan_id"
                        class="@error('karyawan_id') is-invalid @enderror"
                        required
                    >
                        <option value="">-- Pilih Penjahit --</option>

                        @foreach ($karyawans as $karyawan)
                            <option
                                value="{{ $karyawan->id }}"
                                {{ old('karyawan_id') == $karyawan->id ? 'selected' : '' }}
                            >
                                {{ $karyawan->nama_lengkap }}
                                ({{ $karyawan->nomor_identitas }})
                            </option>
                        @endforeach
                    </select>

                    @error('karyawan_id')
                        <small class="target-error">{{ $message }}</small>
                    @enderror

                    <small class="target-hint">
                        Hanya karyawan bagian Penjahit yang aktif.
                    </small>
                </div>

                {{-- TANGGAL PRODUKSI --}}
                <div class="target-field">
                    <label for="tanggal_produksi">
                        Tanggal Produksi <span>*</span>
                    </label>

                    <input
                        type="date"
                        name="tanggal_produksi"
                        id="tanggal_produksi"
                        value="{{ old('tanggal_produksi', now()->toDateString()) }}"
                        class="@error('tanggal_produksi') is-invalid @enderror"
                        required
                    >

                    @error('tanggal_produksi')
                        <small class="target-error">{{ $message }}</small>
                    @enderror
                </div>

                {{-- JUMLAH TARGET --}}
                <div class="target-field">
                    <label for="target_pcs">
                        Jumlah Target Produksi (PCS) <span>*</span>
                    </label>

                    <input
                        type="number"
                        name="target_pcs"
                        id="target_pcs"
                        min="1"
                        step="1"
                        value="{{ old('target_pcs') }}"
                        placeholder="Contoh: 50"
                        class="@error('target_pcs') is-invalid @enderror"
                        required
                    >

                    @error('target_pcs')
                        <small class="target-error">{{ $message }}</small>
                    @enderror

                    <small class="target-hint">
                        Masukkan target dalam satuan potong (PCS).
                    </small>
                </div>

                {{-- CATATAN --}}
                <div class="target-field target-field--full">
                    <label for="catatan">Catatan Produksi</label>

                    <textarea
                        name="catatan"
                        id="catatan"
                        rows="3"
                        placeholder="Tambahkan instruksi atau catatan produksi (opsional)..."
                    >{{ old('catatan') }}</textarea>

                    @error('catatan')
                        <small class="target-error">{{ $message }}</small>
                    @enderror
                </div>

            </div>

            <div class="target-form-footer">
                <span class="target-required-note">
                    <span>*</span> Wajib diisi
                </span>

                <button type="reset" class="target-btn target-btn--outline">
                    Reset Form
                </button>

                <button type="submit" class="target-btn target-btn--primary">
                    + Tetapkan Target
                </button>
            </div>

        </form>
    </section>

    {{-- DAFTAR TARGET PRODUKSI --}}
    <section class="target-table-card">

        <div class="target-section-heading">
            <div>
                <span class="target-section-eyebrow">ARSIP PENUGASAN</span>
                <h2>Daftar Target Harian</h2>
                <p>
                    Daftar penetapan target produksi seluruh penjahit.
                </p>
            </div>
        </div>

        {{-- FILTER DAN PENCARIAN --}}
        <form
            action="{{ route('target-produksi.index') }}"
            method="GET"
            class="target-filter-form"
        >
            <div class="target-search-field">
                <input
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Cari nama atau nomor identitas penjahit..."
                >
            </div>

            <input
                type="date"
                name="tanggal"
                value="{{ request('tanggal') }}"
                aria-label="Filter tanggal produksi"
            >

            <select name="status" aria-label="Filter status target">
                <option value="">Semua Status</option>
                @foreach (\App\Models\TargetProduksi::STATUS_OPTIONS as $key => $label)
                    <option
                        value="{{ $key }}"
                        {{ request('status') === $key ? 'selected' : '' }}
                    >
                        {{ $label }}
                    </option>
                @endforeach
            </select>

            <button type="submit" class="target-btn target-btn--primary">
                Terapkan
            </button>

            <a
                href="{{ route('target-produksi.index') }}"
                class="target-btn target-btn--outline"
            >
                Reset
            </a>
        </form>

        {{-- TABEL --}}
        <div class="target-table-wrapper">
            <table class="target-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Tanggal Produksi</th>
                        <th>Identitas Penjahit</th>
                        <th>Target Produksi</th>
                        <th>Status</th>
                        <th>Catatan</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($targets as $index => $target)
                        <tr>
                            <td>
                                {{ $targets->firstItem() + $index }}
                            </td>

                            <td>
                                {{ $target->tanggal_produksi->format('d/m/Y') }}
                            </td>

                            <td>
                                <div class="target-employee">
                                    <strong>
                                        {{ $target->karyawan?->nama_lengkap ?? 'Karyawan tidak tersedia' }}
                                    </strong>
                                    <small>
                                        {{ $target->karyawan?->nomor_identitas ?? '-' }}
                                    </small>
                                </div>
                            </td>

                            <td>
                                <strong class="target-pcs">
                                    {{ number_format($target->target_pcs, 0, ',', '.') }}
                                    PCS
                                </strong>
                            </td>

                            <td>
                                @php
                                    $statusClass = [
                                        'berjalan' => 'target-status--running',
                                        'selesai' => 'target-status--completed',
                                        'dibatalkan' => 'target-status--cancelled',
                                    ][$target->status_target] ?? 'target-status--default';
                                @endphp

                                <span class="target-status {{ $statusClass }}">
                                    {{ \App\Models\TargetProduksi::STATUS_OPTIONS[$target->status_target] ?? ucfirst($target->status_target) }}
                                </span>
                            </td>

                            <td>
                                {{ $target->catatan ?: '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="target-empty">
                                <strong>Belum Ada Data Target</strong>
                                <p>
                                    Data penetapan target produksi
                                    akan ditampilkan di sini.
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- PAGINATION --}}
        @if ($targets->hasPages())
            <div class="target-pagination">
                {{ $targets->links() }}
            </div>
        @endif

    </section>

</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/target-produksi.js') }}"></script>
@endpush
