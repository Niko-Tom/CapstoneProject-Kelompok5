<div class="modal-overlay" id="modalEditProduksi" role="dialog" aria-modal="true" aria-labelledby="editProduksiTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <div class="modal-header-title-wrap">
                <div class="modal-title-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                    </svg>
                </div>
                <div>
                    <div class="modal-title-inline">
                        <h2 class="modal-title" id="editProduksiTitle">Edit Catatan Hasil Produksi</h2>
                        <span class="modal-code-pill" id="editKodePill">{{ old('_edit_kode', '#PRD') }}</span>
                    </div>
                    <p class="modal-subtitle">Perbarui target harian, capaian hasil jahit, alokasi SPK, atau koreksi lembur.</p>
                </div>
            </div>

            <button type="button" class="modal-close" data-close-modal="modalEditProduksi" aria-label="Tutup modal">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form action="{{ old('_edit_url', '#') }}" method="POST" class="modal-form" id="formEditProduksi">
            @csrf
            @method('PUT')
            <input type="hidden" name="_form_type" value="edit">
            <input type="hidden" name="_edit_url" id="edit_meta_url" value="{{ old('_edit_url') }}">
            <input type="hidden" name="_edit_kode" id="edit_meta_kode" value="{{ old('_edit_kode') }}">
            <input type="hidden" name="_edit_delete_url" id="edit_meta_delete_url" value="{{ old('_edit_delete_url') }}">

            <div class="modal-body">
                @if($errors->any() && old('_form_type') === 'edit')
                    <div class="modal-error-alert">
                        <strong>Periksa kembali perubahan data:</strong>
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="form-grid-2">
                    <div class="form-field">
                        <div class="label-with-badge">
                            <label for="edit_karyawan_id">Pilih Karyawan <span class="req">*</span></label>
                            <span class="karyawan-divisi-pill is-hidden" id="editKaryawanDivisiBadge">Divisi: -</span>
                        </div>
                        <select name="karyawan_id" id="edit_karyawan_id" required>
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
                    </div>

                    <div class="form-field">
                        <label for="edit_tanggal_produksi">Tanggal Produksi <span class="req">*</span></label>
                        <input
                            type="date"
                            name="tanggal_produksi"
                            id="edit_tanggal_produksi"
                            value="{{ old('tanggal_produksi') }}"
                            required
                        >
                    </div>
                </div>

                <div class="form-field">
                    <label for="edit_detail_pesanan_id">SPK / Model Pakaian Terkait <span class="req">*</span></label>
                    <select name="detail_pesanan_id" id="edit_detail_pesanan_id" required>
                        <option value="">-- Pilih SPK &amp; Item Busana --</option>
                        @foreach($detailPesanans ?? [] as $dp)
                            @php
                                $sisaPerBagian = $dp->sisaKuotaPerBagian();
                                $realisasiPerBagian = $dp->realisasiPerBagian();
                                $kodeSpk = $dp->pesanan?->kode_pesanan ?? 'SPK';
                            @endphp
                            <option
                                value="{{ $dp->id }}"
                                data-kode-pesanan="{{ $kodeSpk }}"
                                data-nama-item="{{ $dp->nama_item }}"
                                data-kuota-total="{{ (int) $dp->jumlah_pesanan }}"
                                data-sisa-per-bagian='@json($sisaPerBagian)'
                                data-realisasi-per-bagian='@json($realisasiPerBagian)'
                                data-tarif-pokok="{{ (float) $dp->tarif_borongan_pokok }}"
                                data-tarif-bonus="{{ (float) $dp->tarif_bonus_lembur }}"
                                {{ (string) old('detail_pesanan_id') === (string) $dp->id ? 'selected' : '' }}
                            >
                                {{ $kodeSpk }} &mdash; {{ $dp->nama_item }} ({{ $dp->pesanan?->pelanggan?->nama_instansi ?? '-' }} &bull; Kuota {{ number_format($dp->jumlah_pesanan, 0, ',', '.') }} Pcs)
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Mini Progress Bar 5 Divisi untuk Item SPK Terpilih -->
                <div class="divisi-progress-card is-hidden" id="editDivisiProgressCard">
                    <div class="divisi-progress-head">
                        <strong class="divisi-progress-title" id="editDivisiProgressTitle">Progres 5 Divisi Item SPK</strong>
                        <span class="divisi-progress-quota" id="editDivisiProgressQuota">Kuota: 0 Pcs</span>
                    </div>
                    <div class="divisi-progress-grid" id="editDivisiProgressGrid"></div>
                    <p class="divisi-progress-foot" id="editDivisiProgressFoot"></p>
                </div>

                <div class="pcs-card-grid">
                    <div class="pcs-input-box">
                        <div class="pcs-input-head">
                            <label for="edit_target_pcs">Target Harian <span class="req">*</span></label>
                            <span class="pcs-input-meta">Target shift</span>
                        </div>
                        <div class="pcs-input-wrap">
                            <input
                                type="number"
                                name="target_pcs"
                                id="edit_target_pcs"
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
                            <label for="edit_realisasi_target_pcs">Hasil Normal</label>
                            <button type="button" class="btn-copy-target" id="btnEditCopyTarget" title="Salin angka Target Harian ke Hasil Normal">
                                = Target
                            </button>
                        </div>
                        <div class="pcs-input-wrap">
                            <input
                                type="number"
                                name="realisasi_target_pcs"
                                id="edit_realisasi_target_pcs"
                                min="0"
                                step="1"
                                value="{{ old('realisasi_target_pcs', 0) }}"
                            >
                            <span>Pcs</span>
                        </div>
                    </div>

                    <div class="pcs-input-box pcs-input-box--extra">
                        <div class="pcs-input-head">
                            <label for="edit_pcs_tambahan_lembur">Hasil Ekstra / Lembur</label>
                            <span class="pcs-input-meta">Insentif aktif</span>
                        </div>
                        <div class="pcs-input-wrap">
                            <input
                                type="number"
                                name="pcs_tambahan_lembur"
                                id="edit_pcs_tambahan_lembur"
                                min="0"
                                step="1"
                                value="{{ old('pcs_tambahan_lembur', 0) }}"
                            >
                            <span>+Pcs</span>
                        </div>
                    </div>
                </div>

                <!-- Live Summary Card dengan Bonus Terkalkulasi (Mockup 3) -->
                <div class="live-summary-box live-summary-box--edit" id="editSummaryBox">
                    <div>
                        <p class="live-summary-main">
                            Total Produksi Terverifikasi: <strong id="editTotalPcs">0 Pcs</strong>
                        </p>
                        <p class="live-summary-sub" id="editSummaryDetail">
                            Status: Menunggu Realisasi
                        </p>
                    </div>
                    <div class="live-bonus-box">
                        <span class="live-bonus-label">Bonus Terkalkulasi</span>
                        <strong class="live-bonus-val" id="editBonusRupiah">Rp 0</strong>
                    </div>
                </div>

                <div class="quota-warning-box" id="editQuotaWarning">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                    <span id="editQuotaWarningText">Total hasil produksi melebihi sisa kuota item pesanan yang tersedia.</span>
                </div>

                <div class="form-field">
                    <label for="edit_status_target">Status Catatan</label>
                    <select name="status_target" id="edit_status_target">
                        <option value="auto" {{ old('status_target', 'auto') === 'auto' ? 'selected' : '' }}>
                            Hitung Otomatis dari Capaian (Direkomendasikan)
                        </option>
                        <option value="dibatalkan" {{ old('status_target') === 'dibatalkan' ? 'selected' : '' }}>
                            Dibatalkan
                        </option>
                    </select>
                </div>

                <div class="form-field">
                    <label for="edit_catatan">Catatan Pengerjaan (Opsional)</label>
                    <textarea
                        name="catatan"
                        id="edit_catatan"
                        rows="3"
                        placeholder="Catatan hasil pengerjaan atau kendala produksi..."
                    >{{ old('catatan') }}</textarea>
                </div>
            </div>

            <div class="modal-footer modal-footer--split">
                <button type="button" class="btn btn-danger-outline" id="btnDeleteFromEditModal">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                    <span>Hapus Catatan Ini</span>
                </button>

                <div class="modal-footer-actions">
                    <button type="button" class="btn btn-outline" data-close-modal="modalEditProduksi">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnEditSubmitProduksi">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Perubahan Catatan</span>
                    </button>
                </div>
            </div>
        </form>

        <form action="#" method="POST" id="formDeleteFromEditModal" class="is-hidden">
            @csrf
            @method('DELETE')
        </form>
    </div>
</div>
