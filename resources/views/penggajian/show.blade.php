@extends('layouts.admin')

@section('title', 'Rincian Penggajian ' . ($penggajian->karyawan?->nama_lengkap ?? $penggajian->kode_slip))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/penggajian.css') }}">
@endpush

@section('content')
@php
    $kry = $penggajian->karyawan;
    $isPaid = $penggajian->status_pembayaran === 'dibayar';
    $totalPcs = $penggajian->total_pcs_dikerjakan;
@endphp

<div class="penggajian-page" id="penggajianShowRoot">
    <!-- Top Bar Navigasi (Sesuai Mockup 2) -->
    <div class="detail-topbar">
        <div>
            <a href="{{ route('penggajian.index') }}" class="btn-back-pill">
                &larr; Kembali ke Daftar Penggajian
            </a>
            <p class="detail-breadcrumb">
                Penggajian / {{ $penggajian->periode_label }} / <strong>{{ $kry?->nama_lengkap ?? '-' }} ({{ $kry?->nomor_identitas ?? '-' }})</strong>
            </p>
            <div class="detail-title-row">
                <h1 class="page-title">Rincian Penggajian Karyawan</h1>
                <span class="status-pill {{ $isPaid ? 'status-pill--paid' : 'status-pill--pending' }}">
                    {{ $penggajian->status_label }}
                </span>
            </div>
            <p class="page-subtitle">
                Kode Slip: <strong>{{ $penggajian->kode_slip }}</strong>
                &bull; Periode: <strong>{{ $penggajian->periode_label }}</strong>
                &bull; Divisi: <strong>{{ $kry?->bagian ?? '-' }} ({{ $kry?->sub_divisi ?? 'Produksi' }})</strong>
            </p>
        </div>

        <div class="detail-topbar-actions">
            <div class="slip-nav-group">
                @if($prevSlipId)
                    <a href="{{ route('penggajian.show', $prevSlipId) }}" class="slip-nav-btn">&lsaquo; Karyawan Sebelumnya</a>
                @else
                    <span class="slip-nav-btn is-disabled">&lsaquo; Karyawan Sebelumnya</span>
                @endif

                @if($nextSlipId)
                    <a href="{{ route('penggajian.show', $nextSlipId) }}" class="slip-nav-btn">Karyawan Berikutnya &rsaquo;</a>
                @else
                    <span class="slip-nav-btn is-disabled">Karyawan Berikutnya &rsaquo;</span>
                @endif
            </div>

            <a href="{{ route('penggajian.slip', $penggajian) }}" target="_blank" rel="noopener" class="btn btn-primary">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                <span>Cetak Slip Gaji (PDF)</span>
            </a>
        </div>
    </div>

    <!-- 3 Kartu KPI Detail (Sesuai Mockup 2) -->
    <section class="gaji-metrics">
        <article class="kpi-card kpi-card--accent-navy">
            <div class="kpi-head">
                <span class="kpi-label">TOTAL GAJI BERSIH</span>
                <div class="kpi-icon kpi-icon--indigo">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
            </div>
            <div class="kpi-value-row">
                <p class="kpi-value kpi-value--money">{{ $penggajian->total_penghasilan_formatted }}</p>
            </div>
            <p class="kpi-caption kpi-caption--emerald">
                {{ $isPaid ? 'Dibayar pada ' . ($penggajian->tanggal_dibayar?->translatedFormat('d M Y, H:i') ?? '-') : 'Take Home Pay siap dibayarkan' }}
            </p>
        </article>

        <article class="kpi-card kpi-card--accent-emerald">
            <div class="kpi-head">
                <span class="kpi-label">TOTAL HASIL PRODUKSI</span>
                <div class="kpi-icon kpi-icon--slate">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                    </svg>
                </div>
            </div>
            <div class="kpi-value-row">
                <p class="kpi-value">{{ number_format($totalPcs, 0, ',', '.') }}</p>
                <span class="kpi-unit">Pcs</span>
            </div>
            <p class="kpi-caption">
                {{ number_format($penggajian->jumlah_pcs_target_selesai, 0, ',', '.') }} Normal + {{ number_format($penggajian->jumlah_pcs_lembur, 0, ',', '.') }} Ekstra
            </p>
        </article>

        <article class="kpi-card kpi-card--accent-royal">
            <div class="kpi-head">
                <span class="kpi-label">BONUS EKSTRA TERHITUNG</span>
                <div class="kpi-icon kpi-icon--emerald">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="kpi-value-row">
                <p class="kpi-value kpi-value--money text-emerald">{{ $penggajian->bonus_lembur_formatted }}</p>
            </div>
            <p class="kpi-caption">
                @if($penggajian->jumlah_pcs_lembur > 0)
                    {{ number_format($penggajian->jumlah_pcs_lembur, 0, ',', '.') }} Pcs Ekstra &times; rata-rata Rp {{ number_format((float) $penggajian->tarif_bonus_lembur, 0, ',', '.') }}/pcs
                @else
                    Tidak ada hasil ekstra/lembur pada periode ini
                @endif
            </p>
        </article>
    </section>

    <!-- 2 Kolom Konten (Sesuai Mockup 2) -->
    <div class="detail-split-grid">
        <!-- Kolom Kiri: Identitas Karyawan & Breakdown Komponen Gaji -->
        <section class="detail-panel-card">
            <div class="detail-panel-head">
                <div>
                    <p class="panel-eyebrow">Identitas Karyawan Terpilih</p>
                    <h2 class="panel-title">Profil &amp; Breakdown Gaji</h2>
                    <p class="panel-sub">Basis data kompensasi borongan CV Prasty Mandiri</p>
                </div>
                <span class="code-chip">{{ $kry?->nomor_identitas ?? '-' }}</span>
            </div>

            <div class="profile-summary-box">
                <div class="emp-avatar emp-avatar--lg">{{ $kry?->inisial ?? 'KR' }}</div>
                <div class="profile-summary-info">
                    <div class="profile-name-row">
                        <strong>{{ $kry?->nama_lengkap ?? '-' }}</strong>
                        <span class="active-tag">{{ $kry?->status === 'aktif' ? 'Aktif' : 'Non-Aktif' }}</span>
                    </div>
                    <p>{{ $kry?->bagian ?? '-' }} &bull; {{ $kry?->sub_divisi ?? 'Operasional Produksi' }}</p>
                    <p class="profile-contact">Kontak: {{ $kry?->no_hp ?? '-' }} &bull; Metode: {{ $penggajian->metode_pembayaran ?? 'Transfer Bank' }}</p>
                </div>
            </div>

            <h3 class="breakdown-heading">Breakdown Komponen Perhitungan Gaji</h3>

            <div class="breakdown-list">
                <div class="breakdown-row">
                    <div>
                        <p class="breakdown-title">Gaji Pokok Borongan (Porsi {{ $kry?->bagian ?? 'Divisi' }} {{ $bobotPersen ?? 100 }}%)</p>
                        <p class="breakdown-sub">{{ number_format($penggajian->jumlah_pcs_target_selesai, 0, ',', '.') }} Pcs selesai &times; tarif divisi (rata-rata Rp {{ number_format((float) $penggajian->tarif_borongan, 0, ',', '.') }}/pcs)</p>
                    </div>
                    <div class="breakdown-val-col">
                        <strong>{{ $penggajian->gaji_pokok_formatted }}</strong>
                        <span>Bobot {{ $bobotPersen ?? 100 }}% SPK</span>
                    </div>
                </div>

                <div class="breakdown-row">
                    <div>
                        <p class="breakdown-title">Akumulasi Produksi Normal</p>
                        <p class="breakdown-sub">Dari {{ $penggajian->details->count() }} catatan produksi terverifikasi</p>
                    </div>
                    <div class="breakdown-val-col">
                        <strong>{{ number_format($penggajian->jumlah_pcs_target_selesai, 0, ',', '.') }} Pcs</strong>
                        <span class="text-emerald">Tercatat</span>
                    </div>
                </div>

                <div class="breakdown-row">
                    <div>
                        <p class="breakdown-title">Akumulasi Ekstra / Lembur</p>
                        <p class="breakdown-sub">
                            +{{ number_format($penggajian->jumlah_pcs_lembur, 0, ',', '.') }} Pcs &times; tarif bonus lembur SPK
                        </p>
                    </div>
                    <div class="breakdown-val-col">
                        <strong class="text-emerald">+ {{ $penggajian->bonus_lembur_formatted }}</strong>
                        <span>Insentif Lembur</span>
                    </div>
                </div>

                <div class="breakdown-row">
                    <div>
                        <p class="breakdown-title">Potongan / Kasbon</p>
                        <p class="breakdown-sub">Pengurang upah bersih (opsional)</p>
                    </div>
                    <div class="breakdown-val-col">
                        <strong class="{{ (float) $penggajian->potongan > 0 ? 'text-crimson' : '' }}">- {{ $penggajian->potongan_formatted }}</strong>
                        <span>{{ (float) $penggajian->potongan > 0 ? 'Dipotong' : 'Tanpa potongan' }}</span>
                    </div>
                </div>
            </div>

            <div class="total-banner-navy">
                <div>
                    <span class="total-banner-label">TOTAL GAJI BERSIH ({{ strtoupper($penggajian->periode_label) }})</span>
                    <p class="total-banner-value">{{ $penggajian->total_penghasilan_formatted }}</p>
                    <span class="total-banner-sub">Validasi sistem bersih &bull; Sumber data langsung dari catatan produksi</span>
                </div>
                <div class="total-banner-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                </div>
            </div>

            <!-- Aksi Penggajian -->
            <div class="detail-action-row">
                <a href="{{ route('penggajian.slip', $penggajian) }}" target="_blank" rel="noopener" class="btn btn-primary btn-flex">
                    <span>Cetak Slip Gaji (PDF)</span>
                </a>

                @if(! $isPaid)
                    <form action="{{ route('penggajian.recalculate', $penggajian) }}" method="POST" class="inline-form">
                        @csrf
                        <button type="submit" class="btn btn-outline">
                            <span>Hitung Ulang Data</span>
                            @if(($extraUnpaidCount ?? 0) > 0)
                                <span class="btn-badge btn-badge--dark">+{{ $extraUnpaidCount }}</span>
                            @endif
                        </button>
                    </form>
                @endif
            </div>

            @if(! $isPaid)
                <!-- Form Penyesuaian Potongan/Catatan & Tombol Bayar -->
                <div class="adjust-box">
                    <h4 class="adjust-title">Penyesuaian Slip &amp; Konfirmasi Pembayaran</h4>

                    @if($errors->any())
                        <div class="modal-error-alert">
                            <ul>
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('penggajian.update', $penggajian) }}" method="POST" class="adjust-form">
                        @csrf
                        @method('PUT')

                        <div class="form-grid-2">
                            <div class="form-field">
                                <label for="edit_tanggal_penggajian">Tanggal Penggajian</label>
                                <input type="date" name="tanggal_penggajian" id="edit_tanggal_penggajian" value="{{ old('tanggal_penggajian', $penggajian->tanggal_penggajian?->format('Y-m-d')) }}" required>
                            </div>
                            <div class="form-field">
                                <label for="edit_potongan">Potongan / Kasbon (Rp)</label>
                                <input type="number" name="potongan" id="edit_potongan" min="0" step="1000" value="{{ old('potongan', (int) round((float) $penggajian->potongan)) }}">
                            </div>
                        </div>

                        <div class="form-field">
                            <label for="edit_metode_pembayaran">Metode Pembayaran</label>
                            <select name="metode_pembayaran" id="edit_metode_pembayaran">
                                @foreach($metodeOptions as $mKey => $mLabel)
                                    <option value="{{ $mKey }}" {{ old('metode_pembayaran', $penggajian->metode_pembayaran ?? 'Transfer Bank') === $mKey ? 'selected' : '' }}>
                                        {{ $mLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-field">
                            <label for="edit_catatan">Catatan Slip (Opsional)</label>
                            <textarea name="catatan" id="edit_catatan" rows="2" placeholder="Catatan pembayaran atau keterangan potongan...">{{ old('catatan', $penggajian->catatan) }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-outline btn-sm">Simpan Penyesuaian</button>
                    </form>

                    <div class="pay-and-delete-row">
                        <form action="{{ route('penggajian.mark-paid', $penggajian) }}" method="POST" class="js-confirm-form" data-confirm="Tandai slip {{ $penggajian->kode_slip }} ({{ $penggajian->total_penghasilan_formatted }}) sebagai Sudah Dibayar? Slip yang sudah dibayar akan terkunci.">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="metode_pembayaran" value="{{ $penggajian->metode_pembayaran ?? 'Transfer Bank' }}">
                            <button type="submit" class="btn btn-emerald">
                                Tandai Sudah Dibayar
                            </button>
                        </form>

                        <form action="{{ route('penggajian.destroy', $penggajian) }}" method="POST" class="js-confirm-form" data-confirm="Hapus slip {{ $penggajian->kode_slip }}? Catatan produksi terkait akan terbuka kembali untuk dihitung ulang.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger-outline">
                                Hapus Slip
                            </button>
                        </form>
                    </div>
                </div>
            @elseif($penggajian->catatan)
                <div class="paid-note-box">
                    <strong>Catatan Pembayaran:</strong> {{ $penggajian->catatan }}
                </div>
            @endif
        </section>

        <!-- Kolom Kanan: Bukti Sumber Data Komputasi — Log Catatan Produksi Harian -->
        <section class="detail-panel-card">
            <div class="detail-panel-head">
                <div>
                    <p class="panel-eyebrow">Bukti Sumber Data Komputasi</p>
                    <h2 class="panel-title">Log Catatan Produksi Harian</h2>
                    <p class="panel-sub">
                        Audit transparan dasar perhitungan gaji <strong>{{ $kry?->nama_lengkap ?? '-' }}</strong> ({{ $penggajian->details->count() }} catatan produksi)
                    </p>
                </div>
                <span class="code-chip code-chip--slate">{{ $penggajian->kode_slip }}</span>
            </div>

            <div class="log-table-wrap">
                <table class="log-table">
                    <thead>
                        <tr>
                            <th>TANGGAL</th>
                            <th>NO. SPK &amp; MODEL</th>
                            <th class="col-num">TARGET</th>
                            <th class="col-num">NORMAL</th>
                            <th class="col-num">EKSTRA</th>
                            <th class="col-num">SUBTOTAL UPAH</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($penggajian->details as $det)
                            <tr>
                                <td class="col-date-nowrap">
                                    <strong>{{ $det->tanggal_produksi?->translatedFormat('d M Y') ?? '-' }}</strong>
                                    <span class="log-sub-text">{{ $det->tanggal_produksi?->translatedFormat('l') ?? '' }}</span>
                                </td>
                                <td>
                                    <p class="log-spk">{{ $det->kode_pesanan }}</p>
                                    <p class="log-item">{{ $det->nama_item }}</p>
                                    <span class="log-rate">
                                        Tarif Rp {{ number_format((float) $det->tarif_borongan, 0, ',', '.') }}/pcs
                                        @if($det->jumlah_pcs_lembur > 0)
                                            &bull; Bonus Rp {{ number_format((float) $det->tarif_bonus_lembur, 0, ',', '.') }}/pcs
                                        @endif
                                    </span>
                                </td>
                                <td class="col-num">{{ number_format($det->target_pcs, 0, ',', '.') }} Pcs</td>
                                <td class="col-num"><strong>{{ number_format($det->jumlah_pcs_target_selesai, 0, ',', '.') }} Pcs</strong></td>
                                <td class="col-num">
                                    @if($det->jumlah_pcs_lembur > 0)
                                        <span class="extra-pcs-text">+{{ number_format($det->jumlah_pcs_lembur, 0, ',', '.') }} Pcs</span>
                                    @else
                                        <span class="zero-muted">0</span>
                                    @endif
                                </td>
                                <td class="col-num">
                                    <strong>Rp {{ number_format((float) $det->subtotal_penghasilan, 0, ',', '.') }}</strong>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="empty-log-cell">Belum ada rincian catatan produksi terhubung.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Ringkasan Akumulasi Output (Sesuai Mockup 2) -->
            <div class="log-summary-footer">
                <div class="log-summary-left">
                    <div class="log-summary-icon">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div>
                        <p class="log-summary-title">Ringkasan Akumulasi Catatan Produksi</p>
                        <p class="log-summary-sub">{{ $penggajian->details->count() }} catatan harian terverifikasi &bull; Terkunci anti gaji ganda</p>
                    </div>
                </div>

                <div class="log-summary-boxes">
                    <div class="summary-mini-box">
                        <span>Normal</span>
                        <strong>{{ number_format($penggajian->jumlah_pcs_target_selesai, 0, ',', '.') }} Pcs</strong>
                    </div>
                    <div class="summary-mini-box">
                        <span>Ekstra</span>
                        <strong class="text-emerald">+{{ number_format($penggajian->jumlah_pcs_lembur, 0, ',', '.') }} Pcs</strong>
                    </div>
                    <div class="summary-mini-box summary-mini-box--navy">
                        <span>Total Output</span>
                        <strong>{{ number_format($totalPcs, 0, ',', '.') }} Pcs</strong>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <!-- Banner Verifikasi Bawah (Sesuai Mockup 2) -->
    <section class="verification-footer-card">
        <div class="verification-left">
            <div class="verification-icon">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <div>
                <p class="verification-title">Verifikasi &amp; Validasi Data Penggajian</p>
                <p class="verification-sub">
                    Perhitungan kompensasi dihitung otomatis dari akumulasi {{ $penggajian->details->count() }} catatan produksi harian yang tercatat di sistem.
                </p>
            </div>
        </div>
        <span class="verification-badge {{ $isPaid ? 'is-paid' : '' }}">
            Status: {{ $isPaid ? 'Valid / Sudah Dibayar' : 'Valid / Siap Dibayarkan' }}
        </span>
    </section>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/penggajian.js') }}"></script>
@endpush
