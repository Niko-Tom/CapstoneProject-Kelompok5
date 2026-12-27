<div class="modal-overlay" id="modalCreateKatalog" aria-hidden="true">
    <div class="modal-dialog modal-dialog--lg" role="dialog" aria-modal="true" aria-labelledby="modalCreateKatalogTitle">
        <div class="modal-header">
            <div>
                <h2 class="modal-title" id="modalCreateKatalogTitle">Tambah Produk / Material Baru</h2>
                <p class="modal-subtitle">Lengkapi spesifikasi produk konveksi atau material kain untuk katalog internal &amp; publik.</p>
            </div>
            <button type="button" class="modal-close js-close-modal" aria-label="Tutup">&times;</button>
        </div>

        <form action="{{ route('katalog-produk.store') }}" method="POST" enctype="multipart/form-data" class="modal-form">
            @csrf
            <input type="hidden" name="_form_type" value="create">

            <div class="modal-body">
                @if($errors->any() && old('_form_type') === 'create')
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
                        <label for="create_jenis_item" class="form-label">Jenis Item <span class="req">*</span></label>
                        <select id="create_jenis_item" name="jenis_item" class="form-control" required>
                            @foreach($jenisOptions as $key => $label)
                                <option value="{{ $key }}" {{ (old('_form_type') === 'create' ? old('jenis_item', 'produk') : 'produk') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="create_kategori" class="form-label">
                            Kategori <span class="req">*</span>
                            <a href="{{ route('kategori-produk.index') }}" class="hint">(+ Kelola Kategori)</a>
                        </label>
                        <select id="create_kategori" name="kategori_produk_id" class="form-control" required>
                            <option value="">-- Pilih Kategori --</option>
                            @foreach($kategorisAktif as $kat)
                                <option
                                    value="{{ $kat->id }}"
                                    data-jenis="{{ $kat->jenis_item }}"
                                    {{ (old('_form_type') === 'create' && (string) old('kategori_produk_id') === (string) $kat->id) ? 'selected' : '' }}
                                >
                                    {{ $kat->nama_kategori }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="form-group form-group--full">
                        <label for="create_nama_produk" class="form-label">Nama Produk / Material <span class="req">*</span></label>
                        <input type="text" id="create_nama_produk" name="nama_produk" value="{{ old('_form_type') === 'create' ? old('nama_produk') : '' }}" class="form-control" maxlength="120" placeholder="Contoh: Kemeja PDL Lapangan American Drill" required>
                    </div>

                    <div class="form-group">
                        <label for="create_kode_produk" class="form-label">Kode Produk <span class="hint">(Opsional, otomatis jika kosong)</span></label>
                        <input type="text" id="create_kode_produk" name="kode_produk" value="{{ old('_form_type') === 'create' ? old('kode_produk') : '' }}" class="form-control" maxlength="30" placeholder="PRD-007 / KAI-007">
                    </div>

                    <div class="form-group">
                        <label for="create_label_seri" class="form-label">Label Seri</label>
                        <input type="text" id="create_label_seri" name="label_seri" value="{{ old('_form_type') === 'create' ? old('label_seri') : '' }}" class="form-control" maxlength="80" placeholder="Contoh: Kategori Manufaktur">
                    </div>

                    <div class="form-group">
                        <label for="create_harga_mulai_dari" class="form-label">Harga Mulai Dari (Rp) <span class="req">*</span></label>
                        <input type="number" id="create_harga_mulai_dari" name="harga_mulai_dari" value="{{ old('_form_type') === 'create' ? old('harga_mulai_dari', 0) : 0 }}" class="form-control" min="0" step="500" required>
                    </div>

                    <div class="form-group">
                        <label for="create_min_order_pcs" class="form-label">Minimal Order (Pcs) <span class="req">*</span> <span class="hint">(Min. 12 pcs)</span></label>
                        <input type="number" id="create_min_order_pcs" name="min_order_pcs" value="{{ old('_form_type') === 'create' ? old('min_order_pcs', 12) : 12 }}" class="form-control" min="12" required>
                    </div>

                    <div class="form-group">
                        <label for="create_badge_unggulan" class="form-label">Badge Unggulan</label>
                        <input type="text" id="create_badge_unggulan" name="badge_unggulan" value="{{ old('_form_type') === 'create' ? old('badge_unggulan') : '' }}" class="form-control" maxlength="80" placeholder="Contoh: Reinforced Seams / Standar K3">
                    </div>

                    <div class="form-group">
                        <label for="create_urutan_tampil" class="form-label">Urutan Tampil</label>
                        <input type="number" id="create_urutan_tampil" name="urutan_tampil" value="{{ old('_form_type') === 'create' ? old('urutan_tampil', 0) : 0 }}" class="form-control" min="0">
                    </div>

                    <div class="form-group form-group--full">
                        <label for="create_deskripsi_spesifikasi" class="form-label">Deskripsi &amp; Spesifikasi Teknis <span class="req">*</span></label>
                        <textarea id="create_deskripsi_spesifikasi" name="deskripsi_spesifikasi" rows="3" class="form-control" placeholder="Jelaskan potongan, standar jahitan, saku, dan detail teknis lainnya..." required>{{ old('_form_type') === 'create' ? old('deskripsi_spesifikasi') : '' }}</textarea>
                    </div>

                    <div class="form-group">
                        <label for="create_rekomendasi_bahan" class="form-label">Rekomendasi Bahan</label>
                        <textarea id="create_rekomendasi_bahan" name="rekomendasi_bahan" rows="2" class="form-control" placeholder="Contoh: American Drill, Japan Drill, Taipan Tropical">{{ old('_form_type') === 'create' ? old('rekomendasi_bahan') : '' }}</textarea>
                    </div>

                    <div class="form-group">
                        <label for="create_karakteristik_fisik" class="form-label">Karakteristik Fisik</label>
                        <textarea id="create_karakteristik_fisik" name="karakteristik_fisik" rows="2" class="form-control" placeholder="Contoh: Tahan abrasi, breathable, tidak mudah kusut">{{ old('_form_type') === 'create' ? old('karakteristik_fisik') : '' }}</textarea>
                    </div>

                    <div class="form-group">
                        <label for="create_cocok_untuk" class="form-label">Cocok Untuk</label>
                        <textarea id="create_cocok_untuk" name="cocok_untuk" rows="2" class="form-control" placeholder="Contoh: Seragam teknisi lapangan, instansi pemerintah">{{ old('_form_type') === 'create' ? old('cocok_untuk') : '' }}</textarea>
                    </div>

                    <div class="form-group">
                        <label for="create_opsi_kustomisasi" class="form-label">Opsi Kustomisasi</label>
                        <textarea id="create_opsi_kustomisasi" name="opsi_kustomisasi" rows="2" class="form-control" placeholder="Contoh: Bordir komputer logo, scotchlite, pilihan warna">{{ old('_form_type') === 'create' ? old('opsi_kustomisasi') : '' }}</textarea>
                    </div>

                    <div class="form-group form-group--full">
                        <label for="create_foto_produk" class="form-label">Foto Produk <span class="hint">(JPG, PNG, WEBP — maks. 2MB)</span></label>
                        <div class="upload-box">
                            <input type="file" id="create_foto_produk" name="foto_produk" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="form-control js-image-input" data-preview="createFotoPreview">
                            <img id="createFotoPreview" class="upload-preview is-hidden" alt="Preview foto produk">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="create_status_aktif" class="form-label">Status</label>
                        <select id="create_status_aktif" name="status_aktif" class="form-control">
                            <option value="aktif" {{ (old('_form_type') === 'create' ? old('status_aktif', 'aktif') : 'aktif') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                            <option value="non-aktif" {{ (old('_form_type') === 'create' && old('status_aktif') === 'non-aktif') ? 'selected' : '' }}>Non-Aktif</option>
                        </select>
                    </div>

                    <div class="form-group form-group--checkbox">
                        <label class="checkbox-label">
                            <input type="hidden" name="tampil_publik" value="0">
                            <input type="checkbox" name="tampil_publik" value="1" {{ (old('_form_type') === 'create' ? old('tampil_publik', '1') : '1') ? 'checked' : '' }}>
                            <span>Tampilkan pada halaman Katalog Web Publik</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline js-close-modal">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Produk</button>
            </div>
        </form>
    </div>
</div>
