@extends('layouts.admin')

@section('title', 'Karyawan')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/karyawan.css') }}">
@endpush

@section('content')
<div
    class="karyawan-page"
    id="karyawanPageRoot"
    data-open-modal="{{ $errors->any() ? old('_form_type', 'create') : '' }}"
>
    <!-- Header Halaman -->
    <header class="page-header">
        <div>
            <p class="page-eyebrow">MASTER DATA &amp; ORGANISASI &bull; <span>Terkoneksi SPK &amp; Payroll</span></p>
            <h1 class="page-title">Karyawan</h1>
            <p class="page-subtitle">
                Pengelolaan data identitas karyawan konveksi yang terhubung langsung dengan pencatatan hasil produksi harian dan sistem penggajian.
            </p>
        </div>

        <div class="page-actions">
            <a href="{{ route('karyawan.export', request()->query()) }}" class="btn btn-outline">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                </svg>
                <span>Ekspor Data</span>
            </a>

            <button type="button" id="btnOpenCreateKaryawan" class="btn btn-primary">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
                <span>+ Tambah Karyawan</span>
            </button>
        </div>
    </header>

    <!-- 4 Kartu Metrik Ringkasan -->
    <section class="metrics-grid">
        <article class="metric-card">
            <div class="metric-header">
                <span class="metric-label">Total Tenaga Kerja</span>
                <div class="metric-icon metric-icon--blue">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                </div>
            </div>
            <div class="metric-value">{{ $stats['total'] }}</div>
            <p class="metric-note metric-note--success">{{ $stats['aktif'] }} Aktif Operasional</p>
        </article>

        <article class="metric-card">
            <div class="metric-header">
                <span class="metric-label">Divisi Sewing (Jahit)</span>
                <div class="metric-icon metric-icon--blue">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M14.121 14.121L19 19m-7-7l7-7m-7 7l-2.879 2.879a3 3 0 11-4.242-4.242L10.757 7.757m0 0L17 1.5l5.5 5.5-6.243 6.243" />
                    </svg>
                </div>
            </div>
            <div class="metric-value">{{ $stats['sewing'] }}</div>
            <p class="metric-note">{{ $stats['persen_sewing'] }}% dari total kapasitas</p>
        </article>

        <article class="metric-card">
            <div class="metric-header">
                <span class="metric-label">Tenaga Siap Alokasi</span>
                <div class="metric-icon metric-icon--emerald">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="metric-value">{{ $stats['aktif'] }}</div>
            <p class="metric-note metric-note--success">{{ $stats['persen_aktif'] }}% siap target produksi</p>
        </article>

        <article class="metric-card">
            <div class="metric-header">
                <span class="metric-label">Status Sinkronisasi Gaji</span>
                <div class="metric-icon metric-icon--slate">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                    </svg>
                </div>
            </div>
            <div class="metric-value metric-value--sm">Siap Hitung</div>
            <p class="metric-note">Tarif borongan &amp; lembur valid</p>
        </article>
    </section>

    <!-- Pencarian & Filter -->
    <section class="filter-card">
        <form action="{{ route('karyawan.index') }}" method="GET" class="filter-form">
            <div class="search-box">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
                <input
                    type="text"
                    name="q"
                    value="{{ $filters['q'] }}"
                    placeholder="Cari nama karyawan atau ID Karyawan..."
                    class="search-input"
                >
            </div>

            <button type="submit" class="btn btn-primary">Cari</button>

            <select name="bagian" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Bagian</option>
                @foreach($bagianOptions as $bagianKey => $subDivisi)
                    <option value="{{ $bagianKey }}" {{ $filters['bagian'] === $bagianKey ? 'selected' : '' }}>
                        {{ $bagianKey }}
                    </option>
                @endforeach
            </select>

            <select name="status" class="filter-select" onchange="this.form.submit()">
                <option value="">Semua Status</option>
                <option value="aktif" {{ $filters['status'] === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="non-aktif" {{ $filters['status'] === 'non-aktif' ? 'selected' : '' }}>Non-Aktif</option>
            </select>

            <a href="{{ route('karyawan.index') }}" class="btn-icon-reset" title="Reset filter" aria-label="Reset filter">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </a>
        </form>
    </section>

    <!-- Tabel Direktori Karyawan -->
    <section class="table-card">
        <form id="bulkActionForm" action="{{ route('karyawan.bulk-action') }}" method="POST" class="bulk-action-bar">
            @csrf
            <input type="hidden" name="action" id="bulkActionInput" value="">
            <div id="bulkHiddenIds"></div>

            <div class="bulk-action-info">
                <span class="bulk-count-pill" id="bulkSelectedCount">0</span>
                <span>karyawan dipilih untuk aksi massal</span>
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
            <table class="karyawan-table">
                <thead>
                    <tr>
                        <th class="col-check"><input type="checkbox" id="selectAllKaryawan" aria-label="Pilih semua karyawan"></th>
                        <th class="col-no">NO.</th>
                        <th>ID KARYAWAN</th>
                        <th>NAMA LENGKAP &amp; KONTAK</th>
                        <th>BAGIAN / POSISI</th>
                        <th>BERGABUNG</th>
                        <th>STATUS</th>
                        <th>AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($karyawans as $index => $karyawan)
                        @php
                            $isSelected = $selectedKaryawan && $selectedKaryawan->id === $karyawan->id;
                            $rowNumber = str_pad((string) ($karyawans->firstItem() + $index), 2, '0', STR_PAD_LEFT);
                        @endphp
                        <tr
                            class="js-karyawan-row {{ $isSelected ? 'is-selected' : '' }}"
                            data-id="{{ $karyawan->id }}"
                            data-kode="{{ $karyawan->nomor_identitas }}"
                            data-nama="{{ $karyawan->nama_lengkap }}"
                            data-inisial="{{ $karyawan->inisial }}"
                            data-hp="{{ $karyawan->no_hp }}"
                            data-bagian="{{ $karyawan->bagian }}"
                            data-sub-divisi="{{ $karyawan->sub_divisi }}"
                            data-status="{{ $karyawan->status }}"
                            data-tanggal-raw="{{ $karyawan->tanggal_masuk?->format('Y-m-d') }}"
                            data-tanggal-formatted="{{ $karyawan->tanggal_masuk?->translatedFormat('d M Y') }}"
                            data-catatan="{{ $karyawan->catatan_khusus ?? '' }}"
                            data-update-url="{{ route('karyawan.update', $karyawan) }}"
                            data-toggle-url="{{ route('karyawan.toggle-status', $karyawan) }}"
                            data-kartu-spk-url="{{ route('karyawan.kartu-spk', $karyawan) }}"
                        >
                            <td class="col-check">
                                <input type="checkbox" class="js-row-checkbox" value="{{ $karyawan->id }}" aria-label="Pilih {{ $karyawan->nama_lengkap }}">
                            </td>
                            <td class="col-no">{{ $rowNumber }}</td>
                            <td>
                                <span class="code-badge">{{ $karyawan->nomor_identitas }}</span>
                            </td>
                            <td>
                                <div class="employee-cell">
                                    <span class="employee-avatar">{{ $karyawan->inisial }}</span>
                                    <div>
                                        <p class="employee-name">{{ $karyawan->nama_lengkap }}</p>
                                        <p class="employee-phone">
                                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                            </svg>
                                            <span>{{ $karyawan->no_hp }}</span>
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <p class="bagian-primary">{{ $karyawan->bagian }}</p>
                                <p class="bagian-sub">{{ $karyawan->sub_divisi }}</p>
                            </td>
                            <td>{{ $karyawan->tanggal_masuk?->translatedFormat('d M Y') }}</td>
                            <td>
                                <span class="status-chip {{ $karyawan->is_aktif ? 'status-chip--aktif' : 'status-chip--nonaktif' }}">
                                    <span class="status-chip-dot"></span>
                                    <span>{{ $karyawan->is_aktif ? 'Aktif' : 'Non-Aktif' }}</span>
                                </span>
                            </td>
                            <td>
                                <div class="action-group">
                                    <button
                                        type="button"
                                        class="btn-row-action btn-row-action--edit js-edit-karyawan"
                                        title="Edit {{ $karyawan->nama_lengkap }}"
                                        aria-label="Edit {{ $karyawan->nama_lengkap }}"
                                    >
                                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                        </svg>
                                    </button>

                                    <form
                                        action="{{ route('karyawan.destroy', $karyawan) }}"
                                        method="POST"
                                        class="js-delete-form"
                                        data-nama="{{ $karyawan->nama_lengkap }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            class="btn-row-action btn-row-action--delete"
                                            title="Hapus {{ $karyawan->nama_lengkap }}"
                                            aria-label="Hapus {{ $karyawan->nama_lengkap }}"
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
                                    Belum ada data karyawan yang sesuai dengan pencarian atau filter.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="table-footer">
            <span>
                @if($karyawans->total() > 0)
                    Menampilkan <strong>{{ $karyawans->firstItem() }}–{{ $karyawans->lastItem() }}</strong> dari <strong>{{ $karyawans->total() }}</strong> karyawan konveksi
                @else
                    Menampilkan 0 karyawan konveksi
                @endif
            </span>

            <div class="pagination-controls">
                <a href="{{ $karyawans->previousPageUrl() ?? '#' }}" class="page-btn {{ $karyawans->onFirstPage() ? 'is-disabled' : '' }}">
                    Sebelumnya
                </a>

                @for($page = 1; $page <= max(1, $karyawans->lastPage()); $page++)
                    <a href="{{ $karyawans->url($page) }}" class="page-btn {{ $page === $karyawans->currentPage() ? 'is-current' : '' }}">
                        {{ $page }}
                    </a>
                @endfor

                <a href="{{ $karyawans->nextPageUrl() ?? '#' }}" class="page-btn {{ !$karyawans->hasMorePages() ? 'is-disabled' : '' }}">
                    Selanjutnya
                </a>
            </div>
        </div>
    </section>

    <!-- Panel Detail Karyawan & Relasi Produksi -->
    @if($selectedKaryawan)
        <section class="detail-grid">
            <div class="detail-card">
                <div class="detail-card-head">
                    <h2 class="detail-heading">
                        <span class="detail-dot"></span>
                        <span>Detail Karyawan &amp; Relasi Produksi</span>
                    </h2>
                    <span class="code-badge" id="detailKodeBadge">{{ $selectedKaryawan->nomor_identitas }}</span>
                </div>

                <div class="detail-profile-box">
                    <div class="detail-profile-left">
                        <div class="detail-avatar-lg" id="detailInisial">{{ $selectedKaryawan->inisial }}</div>
                        <div>
                            <h3 class="detail-name" id="detailNama">{{ $selectedKaryawan->nama_lengkap }}</h3>
                            <p class="detail-role" id="detailBagian">{{ $selectedKaryawan->bagian }} ({{ $selectedKaryawan->sub_divisi }})</p>
                            <span id="detailStatusBadge" class="status-chip {{ $selectedKaryawan->is_aktif ? 'status-chip--aktif' : 'status-chip--nonaktif' }}">
                                <span class="status-chip-dot"></span>
                                <span>{{ $selectedKaryawan->is_aktif ? 'Aktif Bekerja' : 'Non-Aktif' }}</span>
                            </span>
                        </div>
                    </div>

                    <div class="detail-profile-meta">
                        <div>
                            <p class="meta-label">Nomor Kontak / WA</p>
                            <p class="meta-value" id="detailHp">{{ $selectedKaryawan->no_hp }}</p>
                        </div>
                        <div>
                            <p class="meta-label">Tanggal Masuk</p>
                            <p class="meta-value" id="detailTanggal">{{ $selectedKaryawan->tanggal_masuk?->translatedFormat('d M Y') }}</p>
                        </div>
                    </div>
                </div>

                <div class="rekap-head">
                    <h4 class="rekap-title">Rekap Hasil Produksi (Bulan Berjalan)</h4>
                    <span class="rekap-tag">Otomatisasi SPK</span>
                </div>

                <div class="rekap-boxes">
                    <div class="rekap-box">
                        <p class="rekap-box-label">Terselesaikan</p>
                        <p class="rekap-box-value">0 <span class="rekap-box-unit">Pcs</span></p>
                        <p class="rekap-box-note">Tersinkronisasi dengan modul Produksi</p>
                    </div>
                    <div class="rekap-box rekap-box--indigo">
                        <p class="rekap-box-label">Ekstra / Lembur</p>
                        <p class="rekap-box-value">0 <span class="rekap-box-unit">Pcs</span></p>
                        <p class="rekap-box-note">Rekaman lembur borongan SPK</p>
                    </div>
                </div>

                <div class="payroll-ready-box">
                    <div class="payroll-ready-top">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Skema Upah Terverifikasi</span>
                    </div>
                    <p class="payroll-ready-sub">Borongan Reguler + Lembur SPK</p>
                    <div class="payroll-ready-lock">
                        <span>Nominal gaji hanya dapat diakses melalui modul Penggajian resmi</span>
                        <span class="lock-tag">TERKUNCI</span>
                    </div>
                </div>

                <div class="detail-actions">
                    <a
                        href="{{ route('karyawan.kartu-spk', $selectedKaryawan) }}"
                        target="_blank"
                        id="detailKartuSpkBtn"
                        class="btn btn-outline"
                    >
                        Cetak Kartu SPK
                    </a>
                    <a href="#" class="btn btn-primary">Buka di Penggajian &rarr;</a>
                </div>
            </div>

            <div class="side-cards">
                <article class="side-info-card">
                    <div class="side-icon side-icon--amber">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="side-info-title">Catatan Penugasan Mesin</h3>
                        <p class="side-info-text" id="detailCatatan">
                            {{ $selectedKaryawan->catatan_khusus ?: 'Belum ada catatan khusus penugasan mesin untuk karyawan ini.' }}
                        </p>
                    </div>
                </article>

                <article class="side-info-card">
                    <div class="side-icon side-icon--indigo">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <h3 class="side-info-title">Log Aktivitas Terakhir</h3>
                        <p class="side-info-text">
                            Terdaftar aktif pada sistem operasional CV Prasty Mandiri dan siap menerima penugasan target produksi harian.
                        </p>
                    </div>
                </article>
            </div>
        </section>
    @endif
</div>

@include('karyawan.partials.modal-create')
@include('karyawan.partials.modal-edit')
@endsection

@push('scripts')
    <script src="{{ asset('js/karyawan.js') }}"></script>
@endpush
