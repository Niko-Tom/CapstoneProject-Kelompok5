<div class="modal-overlay" id="modalEditPelanggan" role="dialog" aria-modal="true" aria-labelledby="editPelangganTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <div>
                <div class="modal-header-meta">
                    <span class="modal-pill modal-pill--amber">Perbarui Informasi</span>
                    <span class="modal-pill" id="editModalKodePill">{{ old('_form_type') === 'edit' && old('_edit_kode') ? 'ID: ' . old('_edit_kode') : 'ID: -' }}</span>
                </div>
                <h2 class="modal-title" id="editPelangganTitle">Edit Data Pelanggan / Instansi</h2>
                <p class="modal-subtitle">Perbarui informasi kontak PIC, instansi, atau alamat pengiriman seragam operasional.</p>
            </div>
            <button type="button" class="modal-close" data-close-modal="modalEditPelanggan" aria-label="Tutup modal">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form
            id="formEditPelanggan"
            action="{{ old('_form_type') === 'edit' ? old('_edit_url', '#') : '#' }}"
            method="POST"
            class="modal-form"
            data-ignore-id="{{ old('_form_type') === 'edit' ? old('_edit_id', '') : '' }}"
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="_form_type" value="edit">
            <input type="hidden" id="edit_meta_url" name="_edit_url" value="{{ old('_form_type') === 'edit' ? old('_edit_url') : '' }}">
            <input type="hidden" id="edit_meta_id" name="_edit_id" value="{{ old('_form_type') === 'edit' ? old('_edit_id') : '' }}">
            <input type="hidden" id="edit_meta_kode" name="_edit_kode" value="{{ old('_form_type') === 'edit' ? old('_edit_kode') : '' }}">

            <div class="modal-body">
                <div>
                    <h3 class="form-section-title">
                        <span>1. Identitas Instansi / Lembaga</span>
                        <span class="form-section-sub">Data Profil Legalitas</span>
                    </h3>

                    <div class="field-group">
                        <label for="edit_nama_instansi" class="field-label">Nama Instansi / Perusahaan <span class="field-required">*</span></label>
                        <input
                            type="text"
                            id="edit_nama_instansi"
                            name="nama_instansi"
                            value="{{ old('_form_type') === 'edit' ? old('nama_instansi') : '' }}"
                            required
                            class="field-input"
                        >
                        <div id="editDuplicateWarning" class="duplicate-warning">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                            </svg>
                            <span id="editDuplicateWarningText"></span>
                        </div>
                        @if(old('_form_type') === 'edit')
                            @error('nama_instansi')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>

                    <div class="form-grid-2">
                        <div class="field-group">
                            <label for="edit_kategori" class="field-label">Kategori Instansi <span class="field-required">*</span></label>
                            <select id="edit_kategori" name="kategori" required class="field-select">
                                @foreach($kategoriOptions as $katKey => $katShort)
                                    <option value="{{ $katKey }}" {{ (old('_form_type') === 'edit' && old('kategori') === $katKey) ? 'selected' : '' }}>
                                        {{ $katKey }}
                                    </option>
                                @endforeach
                            </select>
                            @if(old('_form_type') === 'edit')
                                @error('kategori')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="field-group">
                            <label for="edit_npwp" class="field-label">NPWP / No. Identitas Resmi</label>
                            <input
                                type="text"
                                id="edit_npwp"
                                name="npwp"
                                inputmode="numeric"
                                pattern="[0-9.\-]+"
                                value="{{ old('_form_type') === 'edit' ? old('npwp') : '' }}"
                                placeholder="01.345.678.9-541.000 (15-16 digit)"
                                class="field-input"
                            >
                            @if(old('_form_type') === 'edit')
                                @error('npwp')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="field-group">
                            <label for="edit_wilayah" class="field-label">Wilayah Operasional</label>
                            <input
                                type="text"
                                id="edit_wilayah"
                                name="wilayah"
                                value="{{ old('_form_type') === 'edit' ? old('wilayah') : '' }}"
                                class="field-input"
                            >
                        </div>

                        <div class="field-group">
                            <label for="edit_estimasi_anggota" class="field-label">Estimasi Anggota / Pesanan <span class="field-required">*</span></label>
                            <input
                                type="number"
                                min="12"
                                id="edit_estimasi_anggota"
                                name="estimasi_anggota"
                                value="{{ old('_form_type') === 'edit' ? old('estimasi_anggota') : '' }}"
                                placeholder="Minimal 12"
                                required
                                class="field-input"
                            >
                            @if(old('_form_type') === 'edit')
                                @error('estimasi_anggota')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>
                    </div>

                    <div class="field-group">
                        <label for="edit_alamat" class="field-label">Alamat Lengkap Kantor / Tujuan Drop Seragam <span class="field-required">*</span></label>
                        <textarea id="edit_alamat" name="alamat" required class="field-textarea">{{ old('_form_type') === 'edit' ? old('alamat') : '' }}</textarea>
                        @if(old('_form_type') === 'edit')
                            @error('alamat')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>
                </div>

                <div>
                    <h3 class="form-section-title">
                        <span>2. Kontak Penanggung Jawab (PIC)</span>
                        <span class="form-section-sub">Koordinasi Ukur Lapangan &amp; Serah Terima</span>
                    </h3>

                    <div class="form-grid-2">
                        <div class="field-group">
                            <label for="edit_nama_kontak_person" class="field-label">Nama Lengkap PIC <span class="field-required">*</span></label>
                            <input
                                type="text"
                                id="edit_nama_kontak_person"
                                name="nama_kontak_person"
                                value="{{ old('_form_type') === 'edit' ? old('nama_kontak_person') : '' }}"
                                required
                                class="field-input"
                            >
                            @if(old('_form_type') === 'edit')
                                @error('nama_kontak_person')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="field-group">
                            <label for="edit_jabatan_pic" class="field-label">Jabatan / Divisi</label>
                            <input
                                type="text"
                                id="edit_jabatan_pic"
                                name="jabatan_pic"
                                value="{{ old('_form_type') === 'edit' ? old('jabatan_pic') : '' }}"
                                class="field-input"
                            >
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="field-group">
                            <label for="edit_no_hp_wa" class="field-label">No. Telepon / WhatsApp Aktif <span class="field-required">*</span></label>
                            <input
                                type="tel"
                                id="edit_no_hp_wa"
                                name="no_hp_wa"
                                inputmode="numeric"
                                value="{{ old('_form_type') === 'edit' ? old('no_hp_wa') : '' }}"
                                placeholder="0812-3456-7890 (11-13 digit)"
                                required
                                class="field-input"
                            >
                            @if(old('_form_type') === 'edit')
                                @error('no_hp_wa')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="field-group">
                            <label for="edit_email" class="field-label">Alamat Email Resmi</label>
                            <input
                                type="email"
                                id="edit_email"
                                name="email"
                                value="{{ old('_form_type') === 'edit' ? old('email') : '' }}"
                                class="field-input"
                            >
                            @if(old('_form_type') === 'edit')
                                @error('email')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>
                    </div>
                </div>

                <div>
                    <h3 class="form-section-title">
                        <span>3. Catatan Operasional &amp; Status Rekanan</span>
                        <span class="form-section-sub">Workflow Produksi Garmen</span>
                    </h3>

                    <div class="status-toggle-card">
                        <div>
                            <p class="status-toggle-title">Status Akun Rekanan</p>
                            <p class="status-toggle-desc">Instansi aktif dapat dimasukkan dalam daftar pemesanan dan pendataan ukuran seragam.</p>
                        </div>
                        <div class="status-radio-inline">
                            <label>
                                <input type="radio" id="edit_status_aktif" name="status_aktif" value="aktif" {{ (old('_form_type') === 'edit' && old('status_aktif', 'aktif') === 'aktif') ? 'checked' : '' }}>
                                <span>Aktif</span>
                            </label>
                            <label>
                                <input type="radio" id="edit_status_nonaktif" name="status_aktif" value="non-aktif" {{ (old('_form_type') === 'edit' && old('status_aktif') === 'non-aktif') ? 'checked' : '' }}>
                                <span>Non-Aktif</span>
                            </label>
                        </div>
                    </div>

                    <div class="field-group">
                        <label for="edit_catatan_khusus" class="field-label">Catatan Khusus Pengiriman &amp; Fakturisasi</label>
                        <textarea id="edit_catatan_khusus" name="catatan_khusus" class="field-textarea">{{ old('_form_type') === 'edit' ? old('catatan_khusus') : '' }}</textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <span class="modal-footer-note">Pastikan nama instansi tidak duplikat dengan mitra lain</span>
                <div class="modal-footer-actions">
                    <button type="button" class="btn btn-outline" data-close-modal="modalEditPelanggan">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Perubahan Data</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
