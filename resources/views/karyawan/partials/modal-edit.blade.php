<div class="modal-overlay" id="modalEditKaryawan" role="dialog" aria-modal="true" aria-labelledby="editModalTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <div>
                <span class="modal-pill">Master Data Karyawan Konveksi</span>
                <h2 class="modal-title" id="editModalTitle">Edit Data Karyawan</h2>
                <p class="modal-subtitle">Perbarui identitas, penugasan divisi, dan status operasional karyawan <strong id="editModalSubtitleName"></strong>.</p>
            </div>
            <button type="button" class="modal-close" data-close-modal="modalEditKaryawan" aria-label="Tutup modal">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form id="formEditKaryawan" action="{{ old('_form_type') === 'edit' ? old('_edit_url', '#') : '#' }}" method="POST" class="modal-form">
            @csrf
            @method('PUT')
            <input type="hidden" name="_form_type" value="edit">
            <input type="hidden" id="edit_karyawan_meta_url" name="_edit_url" value="{{ old('_form_type') === 'edit' ? old('_edit_url') : '' }}">
            <input type="hidden" id="edit_karyawan_meta_kode" name="_edit_kode" value="{{ old('_form_type') === 'edit' ? old('_edit_kode') : '' }}">
            <input type="hidden" id="edit_karyawan_meta_toggle" name="_edit_toggle_url" value="{{ old('_form_type') === 'edit' ? old('_edit_toggle_url') : '' }}">

            <div class="modal-body">
                <div>
                    <h3 class="form-section-title">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span>1. Identitas Pribadi &amp; Kontak</span>
                    </h3>

                    <div class="form-row-2">
                        <div class="field-group">
                            <div class="field-label-row">
                                <label for="edit_nomor_identitas" class="field-label">ID Karyawan</label>
                                <span class="field-hint-top">Auto-generated</span>
                            </div>
                            <input type="text" id="edit_nomor_identitas" value="{{ old('_form_type') === 'edit' ? old('_edit_kode') : '' }}" class="field-input" readonly>
                            <p class="field-help">Dihasilkan otomatis oleh sistem.</p>
                        </div>

                        <div class="field-group">
                            <div class="field-label-row">
                                <label for="edit_nama_lengkap" class="field-label">Nama Lengkap Karyawan <span class="field-required">*</span></label>
                            </div>
                            <input
                                type="text"
                                id="edit_nama_lengkap"
                                name="nama_lengkap"
                                value="{{ old('_form_type') === 'edit' ? old('nama_lengkap') : '' }}"
                                required
                                class="field-input"
                            >
                            <p class="field-help">Nama sesuai KTP untuk keperluan validasi arsip dan payroll.</p>
                            @if(old('_form_type') === 'edit')
                                @error('nama_lengkap')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>
                    </div>

                    <div class="field-group">
                        <div class="field-label-row">
                            <label for="edit_no_hp" class="field-label">Nomor Telepon / WhatsApp <span class="field-required">*</span></label>
                        </div>
                        <div class="phone-input-group">
                            <span class="phone-prefix">+62</span>
                            <input
                                type="tel"
                                id="edit_no_hp"
                                name="no_hp"
                                inputmode="numeric"
                                value="{{ old('_form_type') === 'edit' ? old('no_hp') : '' }}"
                                placeholder="0812-3456-7890 (11-13 digit)"
                                required
                                class="field-input"
                            >
                        </div>
                        <p class="field-help">Wajib terdiri dari 11 hingga 13 digit angka aktif.</p>
                        @if(old('_form_type') === 'edit')
                            @error('no_hp')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>
                </div>

                <div>
                    <h3 class="form-section-title">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <span>2. Penempatan Kerja &amp; Status Operasional</span>
                    </h3>

                    <div class="form-row-equal">
                        <div class="field-group">
                            <div class="field-label-row">
                                <label for="edit_bagian" class="field-label">Bagian / Divisi Kerja <span class="field-required">*</span></label>
                            </div>
                            <select id="edit_bagian" name="bagian" required class="field-select">
                                @foreach($bagianOptions as $bagianKey => $subDivisi)
                                    <option value="{{ $bagianKey }}" {{ (old('_form_type') === 'edit' && old('bagian') === $bagianKey) ? 'selected' : '' }}>
                                        {{ $bagianKey }} ({{ $subDivisi }})
                                    </option>
                                @endforeach
                            </select>
                            @if(old('_form_type') === 'edit')
                                @error('bagian')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="field-group">
                            <div class="field-label-row">
                                <label for="edit_tanggal_masuk" class="field-label">Tanggal Mulai Bekerja <span class="field-required">*</span></label>
                            </div>
                            <input
                                type="date"
                                id="edit_tanggal_masuk"
                                name="tanggal_masuk"
                                value="{{ old('_form_type') === 'edit' ? old('tanggal_masuk') : '' }}"
                                required
                                class="field-input"
                            >
                            @if(old('_form_type') === 'edit')
                                @error('tanggal_masuk')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>
                    </div>

                    <div class="field-group">
                        <div class="field-label-row">
                            <span class="field-label">Status Kepegawaian <span class="field-required">*</span></span>
                        </div>
                        <div class="status-radio-group">
                            <label class="status-radio-option">
                                <input type="radio" id="edit_status_aktif" name="status" value="aktif" {{ (old('_form_type') === 'edit' && old('status', 'aktif') === 'aktif') ? 'checked' : '' }}>
                                <span>Aktif Bekerja</span>
                            </label>
                            <label class="status-radio-option">
                                <input type="radio" id="edit_status_nonaktif" name="status" value="non-aktif" {{ (old('_form_type') === 'edit' && old('status') === 'non-aktif') ? 'checked' : '' }}>
                                <span>Non-Aktif</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div>
                    <h3 class="form-section-title">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span>3. Ketentuan Kompensasi &amp; Catatan Operasional</span>
                    </h3>

                    <div class="comp-info-box">
                        <div class="comp-info-head">
                            <span>Skema Perhitungan Upah</span>
                            <span class="comp-info-tag">Standar Konveksi</span>
                        </div>
                        <p class="comp-info-text">
                            <strong>Borongan Reguler + Insentif Bonus Target Pcs</strong><br>
                            Tarif upah dan bonus per pcs dikomputasi otomatis oleh modul Penggajian dari rekaman SPK harian yang diselesaikan.
                        </p>
                    </div>

                    <div class="field-group">
                        <div class="field-label-row">
                            <label for="edit_catatan_khusus" class="field-label">Catatan Khusus / Keahlian Mesin</label>
                            <span class="field-hint-top">(Opsional)</span>
                        </div>
                        <textarea id="edit_catatan_khusus" name="catatan_khusus" class="field-textarea"></textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="submit" form="formToggleStatusKaryawan" id="btnToggleStatusKaryawan" class="btn btn-danger-outline">
                    Nonaktifkan Karyawan
                </button>

                <div class="modal-footer-actions">
                    <button type="button" class="btn btn-outline" data-close-modal="modalEditKaryawan">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Perubahan Data</span>
                    </button>
                </div>
            </div>
        </form>

        <form id="formToggleStatusKaryawan" action="#" method="POST" hidden>
            @csrf
            @method('PATCH')
        </form>
    </div>
</div>
