<div class="modal-overlay" id="modalEditPesanan" aria-hidden="true">
    <div class="modal-dialog modal-dialog--xl" role="dialog" aria-modal="true" aria-labelledby="modalEditPesananTitle">
        <div class="modal-header">
            <div>
                <div class="modal-title-row">
                    <span class="kode-pill" id="editKodeBadge">SPK-2026-0001</span>
                    <span class="status-chip status-chip--indigo" id="editStatusHeaderBadge">
                        <span class="status-chip-dot"></span>
                        <span id="editStatusHeaderText">Dalam Proses</span>
                    </span>
                    <span class="header-creator-meta" id="editCreatorMeta"></span>
                </div>
                <h2 class="modal-title" id="modalEditPesananTitle">Edit Data Pesanan</h2>
                <p class="modal-subtitle">Perbarui rincian item busana, distribusi ukuran, jadwal tenggat, atau progres produksi.</p>
            </div>
            <button type="button" class="modal-close js-close-modal" aria-label="Tutup">&times;</button>
        </div>

        <form
            id="formEditPesanan"
            action="{{ old('_form_type') === 'edit' ? old('_edit_action', '#') : '#' }}"
            method="POST"
            class="modal-form"
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="_form_type" value="edit">
            <input type="hidden" name="_edit_action" id="edit_action_url" value="{{ old('_form_type') === 'edit' ? old('_edit_action', '') : '' }}">

            <div class="modal-body">
                @if($errors->any() && old('_form_type') === 'edit')
                    <div class="form-error-box">
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="order-modal-split">
                    <!-- Kolom Kiri: Data Instansi, Jadwal & Status -->
                    <div class="order-col-left">
                        <div class="section-heading-row">
                            <h3 class="section-heading">Data Instansi &amp; Pemesan</h3>
                            <span class="verified-pill">Terverifikasi</span>
                        </div>

                        <div class="form-group">
                            <label for="edit_pelanggan_id" class="form-label">Nama Instansi / Perusahaan <span class="req">*</span></label>
                            <select id="edit_pelanggan_id" name="pelanggan_id" class="form-control js-pelanggan-select" data-prefix="edit" required>
                                <option value="">-- Pilih Instansi / Pelanggan --</option>
                                @foreach($pelanggans as $pelanggan)
                                    <option
                                        value="{{ $pelanggan->id }}"
                                        data-pic="{{ $pelanggan->nama_kontak_person }}"
                                        data-hp="{{ $pelanggan->no_hp_wa }}"
                                        data-alamat="{{ $pelanggan->alamat }}"
                                        data-kode="{{ $pelanggan->kode_instansi }}"
                                        {{ (old('_form_type') === 'edit' && (string) old('pelanggan_id') === (string) $pelanggan->id) ? 'selected' : '' }}
                                    >
                                        {{ $pelanggan->nama_instansi }} ({{ $pelanggan->kode_instansi }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="edit_pic_preview" class="form-label">Penanggung Jawab (PIC)</label>
                                <input type="text" id="edit_pic_preview" class="form-control form-control--readonly" readonly>
                            </div>
                            <div class="form-group">
                                <label for="edit_hp_preview" class="form-label">No. Kontak PIC</label>
                                <input type="text" id="edit_hp_preview" class="form-control form-control--readonly" readonly>
                            </div>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="edit_tanggal_pesanan" class="form-label">Tanggal Pesanan <span class="req">*</span></label>
                                <input
                                    type="date"
                                    id="edit_tanggal_pesanan"
                                    name="tanggal_pesanan"
                                    value="{{ old('_form_type') === 'edit' ? old('tanggal_pesanan') : '' }}"
                                    class="form-control js-lead-date"
                                    data-prefix="edit"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <div class="label-between">
                                    <label for="edit_deadline_produksi" class="form-label">Target Kirim <span class="req">*</span></label>
                                    <span class="lead-badge" id="editLeadTimeText">0 Hari</span>
                                </div>
                                <input
                                    type="date"
                                    id="edit_deadline_produksi"
                                    name="deadline_produksi"
                                    value="{{ old('_form_type') === 'edit' ? old('deadline_produksi') : '' }}"
                                    class="form-control js-lead-date"
                                    data-prefix="edit"
                                    required
                                >
                            </div>
                        </div>

                        <div class="form-grid-3">
                            <div class="form-group">
                                <label for="edit_status_pesanan" class="form-label">Status Pesanan <span class="req">*</span></label>
                                <select id="edit_status_pesanan" name="status_pesanan" class="form-control" required>
                                    @foreach($statusOptions as $statusKey => $statusLabel)
                                        <option value="{{ $statusKey }}" {{ (old('_form_type') === 'edit' && old('status_pesanan') === $statusKey) ? 'selected' : '' }}>
                                            {{ $statusLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="edit_tahap_produksi" class="form-label">Tahap Produksi <span class="req">*</span></label>
                                <select id="edit_tahap_produksi" name="tahap_produksi" class="form-control" required>
                                    @foreach($tahapOptions as $tahapKey => $tahapLabel)
                                        <option value="{{ $tahapKey }}" {{ (old('_form_type') === 'edit' && old('tahap_produksi') === $tahapKey) ? 'selected' : '' }}>
                                            {{ $tahapLabel }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="edit_progres_persen" class="form-label">Progres (%)</label>
                                <input
                                    type="number"
                                    id="edit_progres_persen"
                                    name="progres_persen"
                                    min="0"
                                    max="100"
                                    value="{{ old('_form_type') === 'edit' ? old('progres_persen', 0) : 0 }}"
                                    class="form-control"
                                >
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="edit_metode_penyerahan" class="form-label">Metode Penyerahan</label>
                            <select id="edit_metode_penyerahan" name="metode_penyerahan" class="form-control">
                                @foreach($metodePenyerahanOptions as $metodeKey => $metodeLabel)
                                    <option value="{{ $metodeKey }}" {{ (old('_form_type') === 'edit' && old('metode_penyerahan') === $metodeKey) ? 'selected' : '' }}>
                                        {{ $metodeLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="edit_alamat_pengiriman" class="form-label">Alamat Serah Terima Seragam</label>
                            <textarea id="edit_alamat_pengiriman" name="alamat_pengiriman" rows="2" class="form-control">{{ old('_form_type') === 'edit' ? old('alamat_pengiriman') : '' }}</textarea>
                        </div>

                        <div class="form-group">
                            <div class="label-between">
                                <label for="edit_catatan_revisi" class="form-label">Catatan Perubahan / Revisi</label>
                                <span class="hint">Audit Internal</span>
                            </div>
                            <textarea
                                id="edit_catatan_revisi"
                                name="catatan_revisi"
                                rows="2"
                                class="form-control"
                                placeholder="Catat alasan revisi tenggat, kuantitas, atau spesifikasi..."
                            >{{ old('_form_type') === 'edit' ? old('catatan_revisi') : '' }}</textarea>
                        </div>
                    </div>

                    <!-- Kolom Kanan: Rincian Item & Matriks Ukuran -->
                    <div class="order-col-right">
                        <div class="section-heading-row">
                            <h3 class="section-heading">Rincian Item &amp; Matriks Ukuran</h3>
                            <button type="button" class="inline-action-btn js-add-item-btn" data-target="editItemsContainer">
                                + Tambah Item
                            </button>
                        </div>

                        <div
                            class="items-repeater"
                            id="editItemsContainer"
                            data-prefix="edit"
                            data-old-items="{{ old('_form_type') === 'edit' ? json_encode(old('items', [])) : '[]' }}"
                        ></div>

                        <div class="total-summary-box">
                            <div>
                                <p class="total-summary-title">Total Produksi Pesanan</p>
                                <p class="total-summary-sub"><span id="editTotalItemCount">0</span> model pakaian terdaftar</p>
                            </div>
                            <div class="total-summary-right">
                                <span class="total-summary-label">KUANTITAS TOTAL</span>
                                <p class="total-summary-val"><strong id="editGrandTotalQty">0</strong> Pcs</p>
                            </div>
                        </div>

                        <div class="form-group note-card-box">
                            <label for="edit_catatan" class="form-label">Spesifikasi Bahan, Warna &amp; Detail Bordir</label>
                            <textarea
                                id="edit_catatan"
                                name="catatan"
                                rows="3"
                                class="form-control"
                                placeholder="Rincian bahan utama, warna benang bordir, dan detail pengerjaan..."
                            >{{ old('_form_type') === 'edit' ? old('catatan') : '' }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer modal-footer--between">
                <button type="button" class="btn btn-danger-outline" id="btnCancelOrderStatus">
                    Batalkan Pesanan
                </button>

                <div class="modal-footer-actions">
                    <button type="button" class="btn btn-outline js-close-modal">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
