<div class="modal-overlay" id="modalEditKatalog" aria-hidden="true">
    <div class="modal-dialog modal-dialog--lg" role="dialog" aria-modal="true" aria-labelledby="modalEditKatalogTitle">
        <div class="modal-header">
            <div>
                <h2 class="modal-title" id="modalEditKatalogTitle">Edit Produk / Material</h2>
                <p class="modal-subtitle">Perbarui informasi spesifikasi, harga estimasi, atau foto produk.</p>
            </div>
            <button type="button" class="modal-close js-close-modal" aria-label="Tutup">&times;</button>
        </div>

        <form id="formEditKatalog" action="{{ old('_form_type') === 'edit' ? old('_edit_action', '#') : '#' }}" method="POST" enctype="multipart/form-data" class="modal-form">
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

                <div class="form-grid">
                    <div class="form-group">
                        <label for="edit_jenis_item" class="form-label">Jenis Item <span class="req">*</span></label>
                        <select id="edit_jenis_item" name="jenis_item" class="form-control" required>
                            @foreach($jenisOptions as $key => $label)
                                <option value="{{ $key }}" {{ (old('_form_type') === 'edit' && old('jenis_item') === $key) ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="edit_kategori" class="form-label">
                            Kategori <span class="req">*</span>
                            <a href="{{ route('kategori-produk.index') }}" class="hint">(+ Kelola Kategori)</a>
                        </label>
                        <select id="edit_kategori" name="kategori_produk_id" class="form-control" required>
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($kategoris as $kat)
                                <option
                                    value="{{ $kat->id }}"
                                    data-jenis="{{ $kat->jenis_item }}"
                                    data-status="{{ $kat->status_aktif }}"
                                    {{ (old('_form_type') === 'edit' && (string) old('kategori_produk_id') === (string) $kat->id) ? 'selected' : '' }}
                                >
                                    {{ $kat->nama_kategori }}{{ $kat->is_aktif ? '' : ' (Non-Aktif)' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group form-group--full">
                        <label for="edit_nama_produk" class="form-label">Nama Produk / Material <span class="req">*</span></label>
                        <input type="text" id="edit_nama_produk" name="nama_produk" value="{{ old('_form_type') === 'edit' ? old('nama_produk') : '' }}" class="form-control" maxlength="120" required>
                    </div>

                    <div class="form-group">
                        <label for="edit_kode_produk" class="form-label">Kode Produk <span class="req">*</span></label>
                        <input type="text" id="edit_kode_produk" name="kode_produk" value="{{ old('_form_type') === 'edit' ? old('kode_produk') : '' }}" class="form-control" maxlength="30" required>
                    </div>

                    <div class="form-group">
                        <label for="edit_label_seri" class="form-label">Label Seri</label>
                        <input type="text" id="edit_label_seri" name="label_seri" value="{{ old('_form_type') === 'edit' ? old('label_seri') : '' }}" class="form-control" maxlength="80">
                    </div>

                    <div class="form-group">
                        <label for="edit_harga_mulai_dari" class="form-label">Harga Mulai Dari (Rp) <span class="req">*</span></label>
                        <input type="number" id="edit_harga_mulai_dari" name="harga_mulai_dari" value="{{ old('_form_type') === 'edit' ? old('harga_mulai_dari') : '' }}" class="form-control" min="0" step="500" required>
                    </div>

                    <div class="form-group">
                        <label for="edit_min_order_pcs" class="form-label">Minimal Order (Pcs) <span class="req">*</span> <span class="hint">(Min. 12 pcs)</span></label>
                        <input type="number" id="edit_min_order_pcs" name="min_order_pcs" value="{{ old('_form_type') === 'edit' ? old('min_order_pcs') : '' }}" class="form-control" min="12" required>
                    </div>

                    <div class="form-group">
                        <label for="edit_badge_unggulan" class="form-label">Badge Unggulan</label>
                        <input type="text" id="edit_badge_unggulan" name="badge_unggulan" value="{{ old('_form_type') === 'edit' ? old('badge_unggulan') : '' }}" class="form-control" maxlength="80">
                    </div>

                    <div class="form-group">
                        <label for="edit_urutan_tampil" class="form-label">Urutan Tampil</label>
                        <input type="number" id="edit_urutan_tampil" name="urutan_tampil" value="{{ old('_form_type') === 'edit' ? old('urutan_tampil') : '' }}" class="form-control" min="0">
                    </div>

                    <div class="form-group form-group--full">
                        <label for="edit_deskripsi_spesifikasi" class="form-label">Deskripsi &amp; Spesifikasi Teknis <span class="req">*</span></label>
                        <textarea id="edit_deskripsi_spesifikasi" name="deskripsi_spesifikasi" rows="3" class="form-control" required>{{ old('_form_type') === 'edit' ? old('deskripsi_spesifikasi') : '' }}</textarea>
                    </div>

                    <div class="form-group">
                        <label for="edit_rekomendasi_bahan" class="form-label">Rekomendasi Bahan</label>
                        <textarea id="edit_rekomendasi_bahan" name="rekomendasi_bahan" rows="2" class="form-control">{{ old('_form_type') === 'edit' ? old('rekomendasi_bahan') : '' }}</textarea>
                    </div>

                    <div class="form-group">
                        <label for="edit_karakteristik_fisik" class="form-label">Karakteristik Fisik</label>
                        <textarea id="edit_karakteristik_fisik" name="karakteristik_fisik" rows="2" class="form-control">{{ old('_form_type') === 'edit' ? old('karakteristik_fisik') : '' }}</textarea>
                    </div>

                    <div class="form-group">
                        <label for="edit_cocok_untuk" class="form-label">Cocok Untuk</label>
                        <textarea id="edit_cocok_untuk" name="cocok_untuk" rows="2" class="form-control">{{ old('_form_type') === 'edit' ? old('cocok_untuk') : '' }}</textarea>
                    </div>

                    <div class="form-group">
                        <label for="edit_opsi_kustomisasi" class="form-label">Opsi Kustomisasi</label>
                        <textarea id="edit_opsi_kustomisasi" name="opsi_kustomisasi" rows="2" class="form-control">{{ old('_form_type') === 'edit' ? old('opsi_kustomisasi') : '' }}</textarea>
                    </div>

                    <div class="form-group form-group--full">
                        <label for="edit_foto_produk" class="form-label">Ganti Foto Produk <span class="hint">(Kosongkan jika tidak ingin mengubah foto — JPG, PNG, WEBP maks. 2MB)</span></label>
                        <div class="upload-box">
                            <input type="file" id="edit_foto_produk" name="foto_produk" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="form-control js-image-input" data-preview="editFotoPreview">
                            <img id="editFotoPreview" class="upload-preview is-hidden" alt="Preview foto produk">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="edit_status_aktif" class="form-label">Status</label>
                        <select id="edit_status_aktif" name="status_aktif" class="form-control">
                            <option value="aktif" {{ (old('_form_type') === 'edit' && old('status_aktif') === 'aktif') ? 'selected' : '' }}>Aktif</option>
                            <option value="non-aktif" {{ (old('_form_type') === 'edit' && old('status_aktif') === 'non-aktif') ? 'selected' : '' }}>Non-Aktif</option>
                        </select>
                    </div>

                    <div class="form-group form-group--checkbox">
                        <label class="checkbox-label">
                            <input type="hidden" name="tampil_publik" value="0">
                            <input type="checkbox" id="edit_tampil_publik" name="tampil_publik" value="1" {{ (old('_form_type') === 'edit' && old('tampil_publik')) ? 'checked' : '' }}>
                            <span>Tampilkan pada halaman Katalog Web Publik</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline js-close-modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
