<div class="modal-overlay" id="modalCreateKategori" role="dialog" aria-modal="true" aria-labelledby="createKategoriTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <div>
                <span class="modal-pill">MASTER KATEGORI KATALOG</span>
                <h2 class="modal-title" id="createKategoriTitle">Tambah Kategori Baru</h2>
                <p class="modal-subtitle">Kategori aktif akan otomatis muncul di form Daftar Produk dan filter halaman Pesanan.</p>
            </div>
            <button type="button" class="modal-close" data-close-modal="modalCreateKategori" aria-label="Tutup modal">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form action="{{ route('kategori-produk.store') }}" method="POST" class="modal-form">
            @csrf
            <input type="hidden" name="_form_type" value="create">

            <div class="modal-body">
                @if($errors->any() && old('_form_type', 'create') === 'create')
                    <div class="form-error-box">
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
                        <label for="create_kode_kategori">Kode Kategori <span class="hint">(Opsional)</span></label>
                        <input
                            type="text"
                            id="create_kode_kategori"
                            name="kode_kategori"
                            value="{{ old('_form_type') === 'create' ? old('kode_kategori') : '' }}"
                            maxlength="20"
                            placeholder="{{ $nextKode ?? 'KAT-008' }}"
                        >
                        <small class="field-hint">Kosongkan agar sistem membuat otomatis ({{ $nextKode ?? 'KAT-008' }}).</small>
                    </div>

                    <div class="form-field">
                        <label for="create_jenis_item">Jenis Item <span class="req">*</span></label>
                        <select id="create_jenis_item" name="jenis_item" required>
                            @foreach($jenisOptions as $key => $label)
                                <option value="{{ $key }}" {{ (old('_form_type') === 'create' ? old('jenis_item', 'produk') : 'produk') === $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-field">
                    <label for="create_nama_kategori">Nama Kategori <span class="req">*</span></label>
                    <input
                        type="text"
                        id="create_nama_kategori"
                        name="nama_kategori"
                        value="{{ old('_form_type') === 'create' ? old('nama_kategori') : '' }}"
                        maxlength="80"
                        placeholder="Contoh: Seragam Batik Instansi, Rompi Safety, Jas Almamater"
                        required
                    >
                    <div class="dup-warning" id="createDupWarning">
                        <span id="createDupWarningText"></span>
                    </div>
                </div>

                <div class="form-field">
                    <label for="create_deskripsi">Deskripsi Singkat <span class="hint">(Opsional)</span></label>
                    <textarea
                        id="create_deskripsi"
                        name="deskripsi"
                        rows="3"
                        maxlength="500"
                        placeholder="Penjelasan singkat jenis pakaian atau material yang masuk dalam kategori ini..."
                    >{{ old('_form_type') === 'create' ? old('deskripsi') : '' }}</textarea>
                </div>

                <div class="form-grid-2">
                    <div class="form-field">
                        <label for="create_urutan_tampil">Urutan Tampil</label>
                        <input
                            type="number"
                            id="create_urutan_tampil"
                            name="urutan_tampil"
                            value="{{ old('_form_type') === 'create' ? old('urutan_tampil', ($stats['total'] ?? 0) + 1) : (($stats['total'] ?? 0) + 1) }}"
                            min="0"
                            max="65535"
                        >
                    </div>

                    <div class="form-field">
                        <label for="create_status_aktif">Status Kategori</label>
                        <select id="create_status_aktif" name="status_aktif">
                            <option value="aktif" {{ (old('_form_type') === 'create' ? old('status_aktif', 'aktif') : 'aktif') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="non-aktif" {{ (old('_form_type') === 'create' && old('status_aktif') === 'non-aktif') ? 'selected' : '' }}>Non-Aktif</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="modalCreateKategori">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>
