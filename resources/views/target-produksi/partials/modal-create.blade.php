@php
    $routeStoreBatch = Route::has('target-produksi.store-batch') ? route('target-produksi.store-batch') : '#';
    $oldBatchEntries = old('_form_type') === 'create' ? old('entries', []) : [];
@endphp

<div
    class="modal-overlay"
    id="modalCreateProduksi"
    role="dialog"
    aria-modal="true"
    aria-labelledby="createProduksiTitle"
    data-paid-periods="{{ json_encode($paidPayrollPeriods ?? []) }}"
    data-existing-record-keys="{{ json_encode($existingRecordKeys ?? []) }}"
    data-karyawans="{{ json_encode($karyawansMeta ?? []) }}"
    data-old-entries="{{ json_encode($oldBatchEntries) }}"
>
    <div class="modal-dialog modal-dialog--batch">
        <div class="modal-header">
            <div class="modal-header-title-wrap">
                <div class="modal-title-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                </div>
                <div>
                    <h2 class="modal-title" id="createProduksiTitle">Catat Target &amp; Hasil Produksi Harian</h2>
                    <p class="modal-subtitle">Pilih SPK aktif lalu centang 1 atau beberapa karyawan sekaligus untuk mencatat target, hasil normal, dan lembur.</p>
                </div>
            </div>

            <button type="button" class="modal-close" data-close-modal="modalCreateProduksi" aria-label="Tutup modal">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form action="{{ $routeStoreBatch }}" method="POST" class="modal-form" id="formCreateProduksi">
            @csrf
            <input type="hidden" name="_form_type" value="create">

            <div class="modal-body">
                @if($errors->any() && old('_form_type', 'create') === 'create')
                    <div class="modal-error-alert">
                        <strong>Periksa kembali isian formulir:</strong>
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Langkah 1: Pilih Tanggal & SPK Aktif -->
                <div class="form-grid-batch-top">
                    <div class="form-field">
                        <label for="create_tanggal_produksi">Tanggal Produksi <span class="req">*</span></label>
                        <input
                            type="date"
                            name="tanggal_produksi"
                            id="create_tanggal_produksi"
                            value="{{ old('tanggal_produksi', ($filters['tanggal'] ?? '') !== '' ? $filters['tanggal'] : now()->toDateString()) }}"
                            required
                        >
                    </div>

                    <div class="form-field">
                        <div class="label-with-badge">
                            <label for="create_detail_pesanan_id">SPK / Model Pakaian Aktif <span class="req">*</span></label>
                            <span class="spk-filter-meta" id="createSpkFilterMeta">{{ count($activeDetailPesanans ?? []) }} SPK aktif</span>
                        </div>
                        <select name="detail_pesanan_id" id="create_detail_pesanan_id" required>
                            <option value="">-- Pilih SPK &amp; Item Busana Aktif --</option>
                            @foreach($activeDetailPesanans ?? [] as $dp)
                                @php
                                    $sisaPerBagian = $dp->sisaKuotaPerBagian();
                                    $realisasiPerBagian = $dp->realisasiPerBagian();
                                    $kodeSpk = $dp->pesanan?->kode_pesanan ?? 'SPK';
                                    $namaInstansi = $dp->pesanan?->pelanggan?->nama_instansi ?? '-';
                                @endphp
                                <option
                                    value="{{ $dp->id }}"
                                    data-kode-pesanan="{{ $kodeSpk }}"
                                    data-instansi="{{ $namaInstansi }}"
                                    data-nama-item="{{ $dp->nama_item }}"
                                    data-kuota-total="{{ (int) $dp->jumlah_pesanan }}"
                                    data-sisa-per-bagian='@json($sisaPerBagian)'
                                    data-realisasi-per-bagian='@json($realisasiPerBagian)'
                                    data-tarif-pokok="{{ (float) $dp->tarif_borongan_pokok }}"
                                    data-tarif-bonus="{{ (float) $dp->tarif_bonus_lembur }}"
                                    {{ (string) old('detail_pesanan_id') === (string) $dp->id ? 'selected' : '' }}
                                >
                                    {{ $kodeSpk }} &mdash; {{ $dp->nama_item }} ({{ $namaInstansi }} &bull; {{ number_format($dp->jumlah_pesanan, 0, ',', '.') }} Pcs)
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Peringatan Lembut Periode Gaji Sudah Dibayar -->
                <div class="quota-warning-box" id="createPaidPeriodWarning">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                    <span id="createPaidPeriodWarningText"></span>
                </div>

                <!-- Mini Progress Bar 5 Divisi untuk Item SPK Terpilih -->
                <div class="divisi-progress-card is-hidden" id="createDivisiProgressCard">
                    <div class="divisi-progress-head">
                        <strong class="divisi-progress-title" id="createDivisiProgressTitle">Progres 5 Divisi Item SPK</strong>
                        <span class="divisi-progress-quota" id="createDivisiProgressQuota">Kuota: 0 Pcs</span>
                    </div>
                    <div class="divisi-progress-grid" id="createDivisiProgressGrid"></div>
                    <p class="divisi-progress-foot" id="createDivisiProgressFoot"></p>
                </div>

                <!-- Langkah 2: Checklist Multi-Karyawan Sesuai Sisa Kuota SPK -->
                <div class="batch-section" id="batchKaryawanSection">
                    <div class="batch-section-head">
                        <div class="batch-head-left">
                            <span class="batch-section-title">Pilih Karyawan yang Bertugas</span>
                            <span class="batch-selected-pill" id="batchSelectedCountPill">0 dipilih</span>
                        </div>
                        <div class="batch-head-actions is-hidden" id="batchQuickActions">
                            <button type="button" class="btn-mini-link" id="btnBatchSelectAll">Pilih Semua Tersedia</button>
                            <span class="batch-action-sep">&bull;</span>
                            <button type="button" class="btn-mini-link btn-mini-link--muted" id="btnBatchClearAll">Kosongkan</button>
                        </div>
                    </div>

                    <div class="batch-empty-state" id="batchEmptyPrompt">
                        Pilih <strong>SPK / Model Pakaian Aktif</strong> di atas terlebih dahulu untuk menampilkan karyawan dengan sisa kuota produksi.
                    </div>

                    <div class="batch-karyawan-list is-hidden" id="batchKaryawanList"></div>
                </div>

                <!-- Ringkasan Live Gabungan Batch -->
                <div class="live-summary-box" id="createSummaryBox">
                    <div>
                        <p class="live-summary-main">
                            Total Produksi Batch: <strong id="createTotalPcs">0 Pcs</strong>
                        </p>
                        <p class="live-summary-sub" id="createSummaryDetail">
                            0 karyawan dipilih &bull; Estimasi Bonus Lembur: Rp 0
                        </p>
                    </div>
                    <span class="status-pill status-pill--pending" id="createStatusBadge">Belum Dipilih</span>
                </div>

                <div class="quota-warning-box" id="createQuotaWarning">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                    <span id="createQuotaWarningText">Periksa kembali isian target dan sisa kuota per divisi.</span>
                </div>
            </div>

            <div class="modal-footer">
                <span class="modal-footer-note">Semua karyawan terpilih disimpan serentak dalam 1 transaksi</span>
                <div class="modal-footer-actions">
                    <button type="button" class="btn btn-outline" data-close-modal="modalCreateProduksi">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnCreateSubmitProduksi" disabled>
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span id="btnCreateSubmitLabel">Simpan Catatan Produksi</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
