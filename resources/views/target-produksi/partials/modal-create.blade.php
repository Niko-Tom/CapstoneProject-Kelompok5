@php
    $routeStore = Route::has('target-produksi.store') ? route('target-produksi.store') : '#';
@endphp

<div class="modal-overlay" id="modalCreateProduksi" role="dialog" aria-modal="true" aria-labelledby="createProduksiTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <div class="modal-header-title-wrap">
                <div class="modal-title-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                    </svg>
                </div>
                <div>
                    <h2 class="modal-title" id="createProduksiTitle">Catat Target &amp; Hasil Produksi Harian</h2>
                    <p class="modal-subtitle">Tetapkan target harian karyawan aktif dan catat capaian hasil jahit untuk kalkulasi insentif bonus.</p>
                </div>
            </div>

            <button type="button" class="modal-close" data-close-modal="modalCreateProduksi" aria-label="Tutup modal">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form action="{{ $routeStore }}" method="POST" class="modal-form" id="formCreateProduksi">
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

                <div class="form-grid-2">
                    <div class="form-field">
                        <label for="create_karyawan_id">Pilih Karyawan <span class="req">*</span></label>
                        <select name="karyawan_id" id="create_karyawan_id" required>
                            <option value="">-- Pilih Karyawan Aktif --</option>
                            @foreach(($karyawans ?? collect())->groupBy('bagian') as $bagianLabel => $groupKaryawans)
                                <optgroup label="{{ $bagianLabel }} — {{ \App\Models\Karyawan::BAGIAN_OPTIONS[$bagianLabel] ?? 'Produksi' }}">
                                    @foreach($groupKaryawans as $kry)
                                        <option
                                            value="{{ $kry->id }}"
                                            data-bagian="{{ $kry->bagian }}"
                                            {{ (string) old('karyawan_id') === (string) $kry->id ? 'selected' : '' }}
                                        >
                                            {{ $kry->nama_lengkap }} ({{ $kry->nomor_identitas }})
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <small class="field-hint">Hanya karyawan aktif; kuota SPK dihitung otomatis per divisi kerja.</small>
                    </div>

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
                </div>

                <div class="form-field">
                    <label for="create_detail_pesanan_id">SPK / Model Pakaian Terkait <span class="req">*</span></label>
                    <select name="detail_pesanan_id" id="create_detail_pesanan_id" required>
                        <option value="">-- Pilih SPK &amp; Item Busana --</option>
                        @foreach($detailPesanans ?? [] as $dp)
                            @php
                                $sisaPerBagian = $dp->sisaKuotaPerBagian();
                                $realisasiPerBagian = $dp->realisasiPerBagian();
                            @endphp
                            <option
                                value="{{ $dp->id }}"
                                data-nama-item="{{ $dp->nama_item }}"
                                data-kuota-total="{{ (int) $dp->jumlah_pesanan }}"
                                data-sisa-per-bagian='@json($sisaPerBagian)'
                                data-realisasi-per-bagian='@json($realisasiPerBagian)'
                                data-tarif-pokok="{{ (float) $dp->tarif_borongan_pokok }}"
                                data-tarif-bonus="{{ (float) $dp->tarif_bonus_lembur }}"
                                {{ (string) old('detail_pesanan_id') === (string) $dp->id ? 'selected' : '' }}
                            >
                                {{ $dp->pesanan?->kode_pesanan ?? 'SPK' }} &mdash; {{ $dp->nama_item }} ({{ $dp->pesanan?->pelanggan?->nama_instansi ?? '-' }} &bull; Kuota {{ number_format($dp->jumlah_pesanan, 0, ',', '.') }} Pcs)
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="pcs-card-grid">
                    <div class="pcs-input-box">
                        <div class="pcs-input-head">
                            <label for="create_target_pcs">Target Harian (Pcs) <span class="req">*</span></label>
                            <span class="pcs-input-meta">Standar shift</span>
                        </div>
                        <div class="pcs-input-wrap">
                            <input
                                type="number"
                                name="target_pcs"
                                id="create_target_pcs"
                                min="1"
                                step="1"
                                value="{{ old('target_pcs', 25) }}"
                                required
                            >
                            <span>Pcs</span>
                        </div>
                    </div>

                    <div class="pcs-input-box">
                        <div class="pcs-input-head">
                            <label for="create_realisasi_target_pcs">Hasil Normal (Pcs)</label>
                            <span class="pcs-input-meta">0 jika baru target</span>
                        </div>
                        <div class="pcs-input-wrap">
                            <input
                                type="number"
                                name="realisasi_target_pcs"
                                id="create_realisasi_target_pcs"
                                min="0"
                                step="1"
                                value="{{ old('realisasi_target_pcs', 0) }}"
                            >
                            <span>Pcs</span>
                        </div>
                    </div>

                    <div class="pcs-input-box pcs-input-box--extra">
                        <div class="pcs-input-head">
                            <label for="create_pcs_tambahan_lembur">Hasil Ekstra / Lembur</label>
                            <span class="pcs-input-meta">Insentif bonus</span>
                        </div>
                        <div class="pcs-input-wrap">
                            <input
                                type="number"
                                name="pcs_tambahan_lembur"
                                id="create_pcs_tambahan_lembur"
                                min="0"
                                step="1"
                                value="{{ old('pcs_tambahan_lembur', 0) }}"
                            >
                            <span>+Pcs</span>
                        </div>
                    </div>
                </div>

                <!-- Live Summary & Validasi Sisa Kuota -->
                <div class="live-summary-box" id="createSummaryBox">
                    <div>
                        <p class="live-summary-main">
                            Total Produksi Terverifikasi: <strong id="createTotalPcs">0 Pcs</strong>
                        </p>
                        <p class="live-summary-sub" id="createSummaryDetail">
                            Status: Menunggu Realisasi &bull; Estimasi Bonus: Rp 0
                        </p>
                    </div>
                    <span class="status-pill status-pill--pending" id="createStatusBadge">Menunggu Realisasi</span>
                </div>

                <div class="quota-warning-box" id="createQuotaWarning">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                    <span id="createQuotaWarningText">Total hasil produksi melebihi sisa kuota item pesanan yang tersedia.</span>
                </div>

                <div class="form-field">
                    <label for="create_catatan">Catatan Pengerjaan (Opsional)</label>
                    <textarea
                        name="catatan"
                        id="create_catatan"
                        rows="3"
                        placeholder="Contoh: Selesai jahit kerah &amp; kancing, tidak ada kendala mesin..."
                    >{{ old('catatan') }}</textarea>
                </div>
            </div>

            <div class="modal-footer">
                <span class="modal-footer-note">Tarif borongan &amp; bonus dihitung otomatis dari SPK terkait</span>
                <div class="modal-footer-actions">
                    <button type="button" class="btn btn-outline" data-close-modal="modalCreateProduksi">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Hasil Produksi</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
