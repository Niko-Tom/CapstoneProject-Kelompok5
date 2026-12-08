
<div class="modal-overlay" id="modalEditProduk" role="dialog"
     aria-modal="true" aria-labelledby="editProdukTitle">

    <div class="modal-dialog">

        <div class="modal-header">
            <div>
                <h2 class="modal-title" id="editProdukTitle">
                    Edit Informasi Produk
                </h2>
                <p class="modal-subtitle">
                    Perbarui informasi produk yang sudah terdaftar.
                </p>
            </div>

            <button type="button" class="modal-close"
                    data-close-modal aria-label="Tutup">&times;</button>
        </div>

        <form action="#" method="POST" enctype="multipart/form-data"
              id="formEditProduk" class="modal-form">

           @csrf
@method('PUT')

<input type="hidden" name="_form_type" value="edit">
<input type="hidden" name="_produk_id" value="{{ old('_produk_id', '') }}">

            <div class="modal-body">

                <div class="form-grid-2">

                    
<div class="field-group">
    <label for="edit_kode_produk" class="field-label">Kode Produk *</label>
    <input type="text" id="edit_kode_produk"
           name="kode_produk" class="field-input"
           value="{{ old('_form_type') === 'edit' ? old('kode_produk') : '' }}"
           required>
    @if(old('_form_type') === 'edit')
        @error('kode_produk')
            <small class="field-error">{{ $message }}</small>
        @enderror
    @endif
</div>

<div class="field-group">
    <label for="edit_nama_produk" class="field-label">Nama Produk *</label>
    <input type="text" id="edit_nama_produk"
           name="nama_produk" class="field-input"
           value="{{ old('_form_type') === 'edit' ? old('nama_produk') : '' }}"
           required>
    @if(old('_form_type') === 'edit')
        @error('nama_produk')
            <small class="field-error">{{ $message }}</small>
        @enderror
    @endif
</div>

<div class="field-group">
    <label for="edit_kategori" class="field-label">Kategori *</label>
    <input type="text" id="edit_kategori"
           name="kategori" class="field-input"
           value="{{ old('_form_type') === 'edit' ? old('kategori') : '' }}"
           required>
    @if(old('_form_type') === 'edit')
        @error('kategori')
            <small class="field-error">{{ $message }}</small>
        @enderror
    @endif
</div>

<div class="field-group">
    <label for="edit_harga" class="field-label">Harga (Rp) *</label>
    <input type="number" id="edit_harga"
           name="harga" class="field-input"
           value="{{ old('_form_type') === 'edit' ? old('harga') : '' }}"
           min="0" step="0.01" required>
    @if(old('_form_type') === 'edit')
        @error('harga')
            <small class="field-error">{{ $message }}</small>
        @enderror
    @endif
</div>

<div class="field-group">
    <label for="edit_stok" class="field-label">Stok Produk *</label>
    <input type="number" id="edit_stok"
           name="stok" class="field-input"
           value="{{ old('_form_type') === 'edit' ? old('stok') : '' }}"
           min="0" required>
    @if(old('_form_type') === 'edit')
        @error('stok')
            <small class="field-error">{{ $message }}</small>
        @enderror
    @endif
</div>

<div class="field-group field-group--full">
    <label for="edit_deskripsi" class="field-label">Deskripsi Produk</label>
    <textarea id="edit_deskripsi" name="deskripsi"
              class="field-textarea" rows="3">{{ old('_form_type') === 'edit' ? old('deskripsi') : '' }}</textarea>
    @if(old('_form_type') === 'edit')
        @error('deskripsi')
            <small class="field-error">{{ $message }}</small>
        @enderror
    @endif
</div>


                    <div class="field-group field-group--full">
                        <label for="edit_foto" class="field-label">Ganti Foto Produk</label>

                        <input type="file" id="edit_foto" name="foto"
                               class="field-input"
                               accept=".jpg,.jpeg,.png,image/jpeg,image/png">

                        <small class="form-hint">
                            Kosongkan jika tidak ingin mengganti foto.
                            Format JPG, JPEG, PNG. Maksimal 2 MB.
                        </small>

                        <img id="editFotoPreview" class="foto-preview"
                             src="" alt="Preview foto produk" hidden>

                        @if(old('_form_type') === 'edit')
                            @error('foto')
                                <small class="field-error">{{ $message }}</small>
                            @enderror
                        @endif
                    </div>

                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline"
                        data-close-modal>Batal</button>

                <button type="submit" class="btn btn-primary">
                    Simpan Perubahan
                </button>
            </div>

        </form>
    </div>
</div>
