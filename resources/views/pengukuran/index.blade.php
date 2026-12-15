@extends('layouts.admin')

@section('title', 'Data Pengukuran')

@push('styles')
<link rel="stylesheet" href="{{ asset('css/pengukuran.css') }}">
@endpush

@section('content')

@php
    $total = $stats['total'] ?? 0;
    $lengkap = $stats['lengkap'] ?? 0;
    $custom = $stats['custom'] ?? 0;
    $validasi = $stats['perlu_validasi'] ?? 0;

    $persenLengkap = $total > 0
        ? round(($lengkap / $total) * 100)
        : 0;
@endphp

<div class="measurement-page">

    {{-- HEADER --}}
    <div class="measurement-header">
        <div>
            <span class="page-eyebrow">MANAJEMEN DATA PRODUKSI</span>
            <h1>Data Pengukuran</h1>
            <p>
                Pencatatan dan arsip ukuran badan individu untuk
                keperluan pemotongan dan jahit pakaian.
            </p>
        </div>

        <div class="header-actions">
            <button type="button" class="btn-measure btn-secondary"
                onclick="openModal('importModal')">
                ⇧ Unggah Excel (Batch)
            </button>

            <button type="button" class="btn-measure btn-primary"
                onclick="openModal('inputModal')">
                ＋ Input Ukuran Baru
            </button>
        </div>
    </div>

    {{-- STATISTIK --}}
    <div class="measurement-stats">

        <div class="stat-card">
            <div class="stat-top">
                <span>TOTAL TERDATA</span>
                <span class="stat-icon">♧</span>
            </div>
            <h2>{{ number_format($total, 0, ',', '.') }}</h2>
            <small class="text-green">● Data pengukuran tersimpan</small>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span>UKURAN KHUSUS / CUSTOM</span>
                <span class="stat-icon">▱</span>
            </div>
            <h2>{{ number_format($custom, 0, ',', '.') }}</h2>
            <small>Data dengan catatan khusus</small>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span>DATA LENGKAP</span>
                <span class="stat-icon">▣</span>
            </div>
            <h2>{{ number_format($lengkap, 0, ',', '.') }}</h2>
            <small class="text-green">● {{ $persenLengkap }}% parameter terisi</small>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <span>PERLU VALIDASI</span>
                <span class="stat-icon">♧</span>
            </div>
            <h2 class="text-red">{{ number_format($validasi, 0, ',', '.') }}</h2>
            <small class="text-orange">▲ Periksa kelengkapan ukuran</small>
        </div>

    </div>

    {{-- TABEL DATA --}}
    <div class="measurement-panel">

        <div class="measurement-tabs">
            <a href="{{ route('pengukuran.index') }}"
                class="{{ empty($filters['detail_pesanan_id']) ? 'active' : '' }}">
                Semua SPK
                <span>{{ $total }}</span>
            </a>

            @foreach($detailPesanans as $detail)
                <a href="{{ route('pengukuran.index', ['detail_pesanan_id' => $detail->id]) }}"
                    class="{{ (string)($filters['detail_pesanan_id'] ?? '') === (string)$detail->id ? 'active' : '' }}">
                    {{ $detail->pesanan->kode_pesanan ?? 'SPK-' . $detail->id }}
                    <span>{{ $detail->dataPengukurans()->count() }}</span>
                </a>
            @endforeach
        </div>

        {{-- FILTER --}}
        <form action="{{ route('pengukuran.index') }}" method="GET"
            class="measurement-toolbar">

            <div class="toolbar-left">

                <div class="search-box">
                    <span>⌕</span>
                    <input type="search"
                        name="q"
                        value="{{ $filters['q'] ?? '' }}"
                        placeholder="Cari nama pemakai, kode SPK, atau instansi...">
                </div>

                <select name="detail_pesanan_id">
                    <option value="">Semua SPK</option>

                    @foreach($detailPesanans as $detail)
                        <option value="{{ $detail->id }}"
                            @selected((string)($filters['detail_pesanan_id'] ?? '') === (string)$detail->id)>
                            {{ $detail->pesanan->kode_pesanan ?? 'SPK-' . $detail->id }}
                        </option>
                    @endforeach
                </select>

                <button type="submit" class="btn-measure btn-filter">
                    Terapkan
                </button>

                <a href="{{ route('pengukuran.index') }}" class="reset-filter">
                    Reset
                </a>

            </div>

            <button type="button" class="btn-measure btn-secondary"
                onclick="window.print()">
                Cetak Form
            </button>

        </form>

        {{-- TABEL --}}
        <div class="table-responsive">
            <table class="measurement-table">

                <thead>
                    <tr>
                        <th>NO</th>
                        <th>NAMA INDIVIDU</th>
                        <th>INSTANSI / SPK</th>
                        <th>DADA</th>
                        <th>PINGGANG</th>
                        <th>PINGGUL</th>
                        <th>P. LENGAN</th>
                        <th>P. BAJU</th>
                        <th>CATATAN</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse($pengukurans as $index => $item)

                        @php
                            $detail = $item->detailPesanan;
                            $pesanan = $detail?->pesanan;

                            $nama = $item->nama_pemakai ?? '-';

                            $inisial = collect(
                                preg_split('/\s+/', trim($nama))
                            )->filter()->take(2)
                             ->map(fn($word) => mb_substr($word, 0, 1))
                             ->implode('');
                        @endphp

                        <tr>

                            <td>{{ $pengukurans->firstItem() + $index }}</td>

                            <td>
                                <div class="person-info">
                                    <div class="person-avatar">
                                        {{ $inisial ?: '-' }}
                                    </div>

                                    <div>
                                        <strong>{{ $nama }}</strong>
                                        <small>
                                            {{ $item->jenis_kelamin === 'laki_laki'
                                                ? 'Laki-laki'
                                                : 'Perempuan' }}
                                        </small>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <strong>
                                    {{ $pesanan?->pelanggan?->nama_instansi ?? '-' }}
                                </strong>
                                <small>
                                    {{ $pesanan?->kode_pesanan ?? '-' }}
                                </small>
                            </td>

                            <td>{{ number_format((float)$item->lingkar_dada, 1, ',', '.') }} <small>cm</small></td>
                            <td>{{ number_format((float)$item->lingkar_pinggang, 1, ',', '.') }} <small>cm</small></td>
                            <td>{{ number_format((float)$item->lingkar_pinggul, 1, ',', '.') }} <small>cm</small></td>
                            <td>{{ number_format((float)$item->panjang_lengan, 1, ',', '.') }} <small>cm</small></td>
                            <td>{{ number_format((float)$item->panjang_baju, 1, ',', '.') }} <small>cm</small></td>

                            <td>
                                @if($item->catatan)
                                    <span class="note-badge">Catatan</span>
                                    <small>{{ \Illuminate\Support\Str::limit($item->catatan, 30) }}</small>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td colspan="9" class="empty-table">
                                <div class="empty-icon">▤</div>
                                <strong>Belum ada data pengukuran</strong>
                                <p>Silakan tambahkan data pengukuran baru.</p>
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>
        </div>

        <div class="table-footer">
            <span>
                Menampilkan {{ $pengukurans->firstItem() ?? 0 }}
                sampai {{ $pengukurans->lastItem() ?? 0 }}
                dari {{ $pengukurans->total() }} data
            </span>

            {{ $pengukurans->onEachSide(1)->links() }}
        </div>

    </div>

    {{-- RINGKASAN UKURAN --}}
    <div class="measurement-summary">

        <div class="summary-header">
            <div>
                <h3>Ringkasan Kelengkapan Pengukuran</h3>
                <p>Persentase kelengkapan lima parameter ukuran fisik.</p>
            </div>

            <span>{{ $persenLengkap }}% Lengkap</span>
        </div>

        @foreach([
            'Lingkar Dada' => 'lingkar_dada',
            'Lingkar Pinggang' => 'lingkar_pinggang',
            'Lingkar Pinggul' => 'lingkar_pinggul',
            'Panjang Lengan' => 'panjang_lengan',
            'Panjang Baju' => 'panjang_baju'
        ] as $label => $field)

            @php
                $jumlah = \App\Models\DataPengukuran::whereNotNull($field)->count();
                $persen = $total > 0 ? round(($jumlah / $total) * 100) : 0;
            @endphp

            <div class="summary-item">
                <div class="summary-label">
                    <span>{{ $label }}</span>
                    <strong>{{ $persen }}%</strong>
                </div>

                <div class="progress-track">
                    <div class="progress-value" style="width: {{ $persen }}%"></div>
                </div>
            </div>

        @endforeach

    </div>

</div>

{{-- MODAL INPUT UKURAN --}}
<div class="measure-modal" id="inputModal">

    <div class="modal-overlay" onclick="closeModal('inputModal')"></div>

    <div class="measure-modal-content">

        <div class="modal-heading">
            <div>
                <span class="page-eyebrow">FORMULIR PENGUKURAN</span>
                <h2>Input Ukuran Baru</h2>
                <p>Lengkapi identitas pemakai dan parameter ukuran.</p>
            </div>

            <button type="button" class="modal-close"
                onclick="closeModal('inputModal')">×</button>
        </div>

        <form action="{{ route('pengukuran.store') }}" method="POST">
            @csrf

            <div class="modal-body">

                <div class="form-section">
                    <h3><span>01</span> Data Anggota & Relasi SPK</h3>

                    <div class="form-grid">

                        <label class="form-field full">
                            Instansi & SPK Terkait *

                            <select name="detail_pesanan_id" required>
                                <option value="">Pilih SPK / item pesanan</option>

                                @foreach($detailPesanans as $detail)
                                    <option value="{{ $detail->id }}">
                                        {{ $detail->pesanan->kode_pesanan ?? 'SPK-' . $detail->id }}
                                        -
                                        {{ $detail->pesanan->pelanggan->nama_instansi ?? '-' }}
                                        -
                                        {{ $detail->nama_item }}
                                    </option>
                                @endforeach
                            </select>

                            @error('detail_pesanan_id')
                                <small class="error-message">{{ $message }}</small>
                            @enderror
                        </label>

                        <label class="form-field">
                            Nama Lengkap Pemakai *

                            <input type="text"
                                name="nama_pemakai"
                                value="{{ old('nama_pemakai') }}"
                                placeholder="Masukkan nama lengkap"
                                required>

                            @error('nama_pemakai')
                                <small class="error-message">{{ $message }}</small>
                            @enderror
                        </label>

                        <label class="form-field">
                            Jenis Kelamin *

                            <select name="jenis_kelamin" required>
                                <option value="">Pilih jenis kelamin</option>
                                <option value="laki_laki">Laki-laki</option>
                                <option value="perempuan">Perempuan</option>
                            </select>
                        </label>

                    </div>
                </div>

                <div class="form-section">
                    <h3><span>02</span> Parameter Ukuran Fisik (cm)</h3>

                    <div class="form-grid five">

                        @foreach([
                            'lingkar_dada' => 'Lingkar Dada',
                            'lingkar_pinggang' => 'Lingkar Pinggang',
                            'lingkar_pinggul' => 'Lingkar Pinggul',
                            'panjang_lengan' => 'Panjang Lengan',
                            'panjang_baju' => 'Panjang Baju'
                        ] as $field => $label)

                            <label class="form-field">
                                {{ $label }} *

                                <div class="unit-input">
                                    <input type="number"
                                        name="{{ $field }}"
                                        step="0.01"
                                        min="1"
                                        placeholder="0.0"
                                        value="{{ old($field) }}"
                                        required>
                                    <span>cm</span>
                                </div>

                                @error($field)
                                    <small class="error-message">{{ $message }}</small>
                                @enderror
                            </label>

                        @endforeach

                    </div>
                </div>

                <div class="form-section">
                    <h3><span>03</span> Catatan Fitting Khusus</h3>

                    <label class="form-field">
                        Catatan / Instruksi Pola

                        <textarea name="catatan" rows="3"
                            placeholder="Tambahkan catatan pengukuran jika diperlukan...">{{ old('catatan') }}</textarea>
                    </label>
                </div>

            </div>

            <div class="modal-footer">
                <button type="button" class="btn-measure btn-secondary"
                    onclick="closeModal('inputModal')">
                    Batal
                </button>

                <button type="submit" class="btn-measure btn-primary">
                    Simpan Data Ukuran →
                </button>
            </div>

        </form>

    </div>
</div>

{{-- MODAL IMPORT EXCEL --}}
<div class="measure-modal" id="importModal">

    <div class="modal-overlay" onclick="closeModal('importModal')"></div>

    <div class="measure-modal-content">

        <div class="modal-heading">
            <div>
                <span class="page-eyebrow">IMPORT DATA MASSAL</span>
                <h2>Import Data Pengukuran dari Excel</h2>
                <p>Unggah spreadsheet untuk memasukkan data pengukuran.</p>
            </div>

            <button type="button" class="modal-close"
                onclick="closeModal('importModal')">×</button>
        </div>

        <div class="modal-body">

            <label class="form-field">
                Pilih SPK Tujuan *

                <select id="importSpk">
                    <option value="">Pilih SPK / item pesanan</option>

                    @foreach($detailPesanans as $detail)
                        <option value="{{ $detail->id }}">
                            {{ $detail->pesanan->kode_pesanan ?? 'SPK-' . $detail->id }}
                            - {{ $detail->pesanan->pelanggan->nama_instansi ?? '-' }}
                        </option>
                    @endforeach
                </select>
            </label>

            <div class="upload-box">
                <div class="upload-symbol">⇧</div>
                <h3>Unggah File Excel</h3>
                <p>Pilih file .xlsx, .xls, atau .csv dari perangkat Anda.</p>

                <input type="file" id="excelFile"
                    accept=".xlsx,.xls,.csv">

                <small id="excelFileName"></small>
            </div>

            <div class="import-information">
                <strong>Format kolom yang digunakan</strong>
                <p>
                    nama_pemakai, jenis_kelamin, lingkar_dada,
                    lingkar_pinggang, lingkar_pinggul,
                    panjang_lengan, panjang_baju, catatan.
                </p>
            </div>

            <div class="import-warning">
                Tampilan pemilihan file ini belum menjalankan proses
                impor ke database. Backend import perlu dibuat terpisah.
            </div>

        </div>

        <div class="modal-footer">
            <button type="button" class="btn-measure btn-secondary"
                onclick="closeModal('importModal')">
                Tutup
            </button>
        </div>

    </div>
</div>

@endsection

@push('scripts')
<script src="{{ asset('js/pengukuran.js') }}"></script>
@endpush