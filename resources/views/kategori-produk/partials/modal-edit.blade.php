<div class="modal-overlay" id="modalEditKategori" role="dialog" aria-modal="true" aria-labelledby="editKategoriTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <div>
                <div class="modal-header-meta">
                    <span class="modal-pill">EDIT KATEGORI KATALOG</span>
                    <span class="modal-pill" id="editKodePill">{{ old('_edit_kode', 'KAT') }}</span>
                </div>
                <h2 class="modal-title" id="editKategoriTitle">Perbarui Kategori Produk</h2>
                <p class="modal-subtitle">Perubahan nama kategori akan otomatis tersinkronisasi ke seluruh item produk terkait.</p>
            </div>
            <button type="button" class="modal-close" data-close-modal="modalEditKategori" aria-label="Tutup modal">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form
            id="formEditKategori"
            action="{{ old('_form_type') === 'edit' ? old('_edit_action', '#') : '#' }}"
            method="POST"
            class="modal-form"
            data-ignore-id="{{ old('_form_type') === 'edit' ? old('_edit_id', '') : '' }}"
        >
            @csrf
            @method('PUT')
            <input type="hidden" name="_form_type" value="edit">
            <input type="hidden" name="_edit_action" id="edit_meta_action" value="{{ old('_form_type') === 'edit' ? old('_edit_action', '') : '' }}">
            <input type="hidden" name="_edit_id" id="edit_meta_id" value="{{ old('_form_type') === 'edit' ? old('_edit_id', '') : '' }}">
            <input type="hidden" name="_edit_kode" id="edit_meta_kode" value="{{ old('_form_type') === 'edit' ? old('_edit_kode', '') : '' }}">

            <div class="modal-body">
                @if($errors->any() && old('_form_type') === 'edit')
                    <div class="form-error-box">
                        <strong>Periksa kembali perubahan kategori:</strong>
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="form-grid-2">
                    <div class="form-field">
                        <label for="edit_kode_kategori">Kode Kategori <span class="req">*</span></label>
                        <input
                            type="text"
                            id="edit_kode_kategori"
                            name="kode_kategori"
                            value="{{ old('_form_type') === 'edit' ? old('kode_kategori') : '' }}"
                            maxlength="20"
                            required
                        >
                    </div>

                    <div class="form-field">
                        <label for="edit_jenis_item">Jenis Item <span class="req">*</span></label>
                        <select id="edit_jenis_item" name="jenis_item" required>
                            @foreach($jenisOptions as $key => $label)
                                <option value="{{ $key }}" {{ (old('_form_type') === 'edit' && old('jenis_item') === $key) ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        <small class="field-hint" id="editJenisLockHint">Jenis item tidak dapat diubah jika sudah memiliki item produk terkait.</small>
                    </div>
                </div>

                <div class="form-field">
                    <label for="edit_nama_kategori">Nama Kategori <span class="req">*</span></label>
                    <input
                        type="text"
                        id="edit_nama_kategori"
                        name="nama_kategori"
                        value="{{ old('_form_type') === 'edit' ? old('nama_kategori') : '' }}"
                        maxlength="80"
                        required
                    >
                    <div class="dup-warning" id="editDupWarning">
                        <span id="editDupWarningText"></span>
                    </div>
                </div>

                <div class="form-field">
                    <label for="edit_deskripsi">Deskripsi Singkat <span class="hint">(Opsional)</span></label>
                    <textarea
                        id="edit_deskripsi"
                        name="deskripsi"
                        rows="3"
                        maxlength="500"
                    >{{ old('_form_type') === 'edit' ? old('deskripsi') : '' }}</textarea>
                </div>

                <div class="form-grid-2">
                    <div class="form-field">
                        <label for="edit_urutan_tampil">Urutan Tampil</label>
                        <input
                            type="number"
                            id="edit_urutan_tampil"
                            name="urutan_tampil"
                            value="{{ old('_form_type') === 'edit' ? old('urutan_tampil', 0) : 0 }}"
                            min="0"
                            max="65535"
                        >
                    </div>

                    <div class="form-field">
                        <label for="edit_status_aktif">Status Kategori</label>
                        <select id="edit_status_aktif" name="status_aktif">
                            <option value="aktif" {{ (old('_form_type') === 'edit' && old('status_aktif') === 'aktif') ? 'selected' : '' }}>Aktif</option>
                            <option value="non-aktif" {{ (old('_form_type') === 'edit' && old('status_aktif') === 'non-aktif') ? 'selected' : '' }}>Non-Aktif</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="modalEditKategori">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
