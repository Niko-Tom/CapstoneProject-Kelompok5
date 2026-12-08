
<div class="modal-overlay" id="modalCreateProduk" role="dialog"
     aria-modal="true" aria-labelledby="createProdukTitle">

    <div class="modal-dialog">

        <div class="modal-header">
            <div>
                <h2 class="modal-title" id="createProdukTitle">
                    Tambah Produk Baru
                </h2>
                <p class="modal-subtitle">
                    Lengkapi informasi produk yang akan dimasukkan ke katalog.
                </p>
            </div>

            <button type="button" class="modal-close"
                    data-close-modal aria-label="Tutup">&times;</button>
        </div>

        <form action="{{ route('katalog-produk.store') }}"
              method="POST" enctype="multipart/form-data"
              id="formCreateProduk" class="modal-form">

            @csrf
            <input type="hidden" name="_form_type" value="create">

            <div class="modal-body">

                <div class="form-grid-2">

                    <div class="field-group">
                        <label for="create_kode_produk" class="field-label">Kode Produk *</label>
                        <input type="text" id="create_kode_produk"
                               name="kode_produk" class="field-input"
                               value="{{ old('_form_type') === 'create' ? old('kode_produk') : '' }}"
                               placeholder="Contoh: PRD001" required>
                        @if(old('_form_type') === 'create')
                            @error('kode_produk')
                                <small class="field-error">{{ $message }}</small>
                            @enderror
                        @endif
                    </div>

                    <div class="field-group">
                        <label for="create_nama_produk" class="field-label">Nama Produk *</label>
                        <input type="text" id="create_nama_produk"
                               name="nama_produk" class="field-input"
                               value="{{ old('_form_type') === 'create' ? old('nama_produk') : '' }}"
                               placeholder="Masukkan nama produk" required>
                        @if(old('_form_type') === 'create')
                            @error('nama_produk')
                                <small class="field-error">{{ $message }}</small>
                            @enderror
                        @endif
                    </div>

                    <div class="field-group">
                        <label for="create_kategori" class="field-label">Kategori *</label>
                        <input type="text" id="create_kategori"
                               name="kategori" class="field-input"
                               value="{{ old('_form_type') === 'create' ? old('kategori') : '' }}"
                               placeholder="Contoh: Seragam" required>
                        @if(old('_form_type') === 'create')
                            @error('kategori')
                                <small class="field-error">{{ $message }}</small>
                            @enderror
                        @endif
                    </div>

                    <div class="field-group">
                        <label for="create_harga" class="field-label">Harga (Rp) *</label>
                        <input type="number" id="create_harga"
                               name="harga" class="field-input"
                               min="0" step="0.01"
                               value="{{ old('_form_type') === 'create' ? old('harga') : '' }}"
                               placeholder="Contoh: 150000" required>
                        @if(old('_form_type') === 'create')
                            @error('harga')
                                <small class="field-error">{{ $message }}</small>
                            @enderror
                        @endif
                    </div>

                    <div class="field-group">
                        <label for="create_stok" class="field-label">Stok Produk *</label>
                        <input type="number" id="create_stok"
                               name="stok" class="field-input"
                               min="0"
                               value="{{ old('_form_type') === 'create' ? old('stok', 0) : 0 }}"
                               required>
                        @if(old('_form_type') === 'create')
                            @error('stok')
                                <small class="field-error">{{ $message }}</small>
                            @enderror
                        @endif
                    </div>

                    <div class="field-group field-group--full">
                        <label for="create_deskripsi" class="field-label">Deskripsi Produk</label>
                        <textarea id="create_deskripsi" name="deskripsi"
                                  class="field-textarea" rows="3"
                                  placeholder="Masukkan deskripsi produk">{{ old('_form_type') === 'create' ? old('deskripsi') : '' }}</textarea>
                        @if(old('_form_type') === 'create')
                            @error('deskripsi')
                                <small class="field-error">{{ $message }}</small>
                            @enderror
                        @endif
                    </div>

                    <div class="field-group field-group--full">
                        <label for="create_foto" class="field-label">Foto Produk</label>

                        <input type="file" id="create_foto" name="foto"
                               class="field-input"
                               accept=".jpg,.jpeg,.png,image/jpeg,image/png">

                        <small class="form-hint">
                            Format JPG, JPEG, PNG. Maksimal 2 MB.
                        </small>

                        <img id="createFotoPreview" class="foto-preview"
                             src="" alt="Preview foto produk" hidden>

                        @if(old('_form_type') === 'create')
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
                    Simpan Produk
                </button>
            </div>

        </form>
    </div>
</div>
