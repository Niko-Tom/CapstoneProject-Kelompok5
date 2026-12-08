<div class="modal-overlay" id="modalCreatePelanggan" role="dialog" aria-modal="true" aria-labelledby="createPelangganTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <div>
                <h2 class="modal-title" id="createPelangganTitle">Tambah Pelanggan / Instansi Baru</h2>
                <p class="modal-subtitle">Masukkan data identitas institusi, penanggung jawab (PIC), dan kontak resmi mitra B2B.</p>
            </div>
            <button type="button" class="modal-close" data-close-modal="modalCreatePelanggan" aria-label="Tutup modal">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form action="{{ route('pelanggan.store') }}" method="POST" class="modal-form">
            @csrf
            <input type="hidden" name="_form_type" value="create">

            <div class="modal-body">
                <div>
                    <h3 class="form-section-title">
                        <span>1. Identitas Lembaga / Perusahaan</span>
                        <span class="form-section-sub">Deteksi Anti-Duplikasi Aktif</span>
                    </h3>

                    <div class="form-grid-2">
                        <div class="field-group">
                            <label for="create_nama_instansi" class="field-label">Nama Resmi Instansi / Perusahaan <span class="field-required">*</span></label>
                            <input
                                type="text"
                                id="create_nama_instansi"
                                name="nama_instansi"
                                value="{{ old('_form_type') === 'create' ? old('nama_instansi') : '' }}"
                                placeholder="misal: Dinas Perhubungan Prov. DIY"
                                required
                                class="field-input"
                            >
                            <div id="createDuplicateWarning" class="duplicate-warning">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                                </svg>
                                <span id="createDuplicateWarningText"></span>
                            </div>
                            @if(old('_form_type') === 'create')
                                @error('nama_instansi')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="field-group">
                            <label for="create_kategori" class="field-label">Kategori Instansi <span class="field-required">*</span></label>
                            <select id="create_kategori" name="kategori" required class="field-select">
                                <option value="">Pilih Kategori Mitra...</option>
                                @foreach($kategoriOptions as $katKey => $katShort)
                                    <option value="{{ $katKey }}" {{ (old('_form_type') === 'create' && old('kategori') === $katKey) ? 'selected' : '' }}>
                                        {{ $katKey }}
                                    </option>
                                @endforeach
                            </select>
                            @if(old('_form_type') === 'create')
                                @error('kategori')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="field-group">
                            <label for="create_kode_instansi" class="field-label">Kode ID Instansi</label>
                            <input type="text" id="create_kode_instansi" value="{{ $nextKode }}" class="field-input" readonly>
                        </div>

                        <div class="field-group">
                            <label for="create_wilayah" class="field-label">Wilayah Operasional</label>
                            <input
                                type="text"
                                id="create_wilayah"
                                name="wilayah"
                                value="{{ old('_form_type') === 'create' ? old('wilayah') : '' }}"
                                placeholder="misal: Kab. Sleman, DIY"
                                class="field-input"
                            >
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="field-group">
                            <label for="create_npwp" class="field-label">NPWP / No. Identitas Resmi</label>
                            <input
                                type="text"
                                id="create_npwp"
                                name="npwp"
                                inputmode="numeric"
                                pattern="[0-9.\-]+"
                                value="{{ old('_form_type') === 'create' ? old('npwp') : '' }}"
                                placeholder="01.345.678.9-541.000 (15-16 digit, opsional)"
                                class="field-input"
                            >
                            @if(old('_form_type') === 'create')
                                @error('npwp')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="field-group">
                            <label for="create_estimasi_anggota" class="field-label">Estimasi Jumlah Anggota / Pesanan <span class="field-required">*</span></label>
                            <input
                                type="number"
                                min="12"
                                id="create_estimasi_anggota"
                                name="estimasi_anggota"
                                value="{{ old('_form_type') === 'create' ? old('estimasi_anggota') : '' }}"
                                placeholder="Minimal 12 pcs/orang"
                                required
                                class="field-input"
                            >
                            @if(old('_form_type') === 'create')
                                @error('estimasi_anggota')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>
                    </div>

                    <div class="field-group">
                        <label for="create_alamat" class="field-label">Alamat Lengkap Kantor / Tujuan Drop Seragam <span class="field-required">*</span></label>
                        <textarea
                            id="create_alamat"
                            name="alamat"
                            required
                            placeholder="Jl. Babarsari No. 12, Sleman, D.I. Yogyakarta"
                            class="field-textarea"
                        >{{ old('_form_type') === 'create' ? old('alamat') : '' }}</textarea>
                        @if(old('_form_type') === 'create')
                            @error('alamat')
                                <p class="field-error">{{ $message }}</p>
                            @enderror
                        @endif
                    </div>
                </div>

                <div>
                    <h3 class="form-section-title">
                        <span>2. Kontak Penanggung Jawab (PIC) &amp; Komunikasi Resmi</span>
                        <span class="form-section-sub">Koordinasi Pesanan &amp; Pengukuran</span>
                    </h3>

                    <div class="form-grid-2">
                        <div class="field-group">
                            <label for="create_nama_kontak_person" class="field-label">Nama Lengkap PIC <span class="field-required">*</span></label>
                            <input
                                type="text"
                                id="create_nama_kontak_person"
                                name="nama_kontak_person"
                                value="{{ old('_form_type') === 'create' ? old('nama_kontak_person') : '' }}"
                                placeholder="misal: Bambang Setyawan, S.IP"
                                required
                                class="field-input"
                            >
                            @if(old('_form_type') === 'create')
                                @error('nama_kontak_person')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="field-group">
                            <label for="create_jabatan_pic" class="field-label">Jabatan / Divisi</label>
                            <input
                                type="text"
                                id="create_jabatan_pic"
                                name="jabatan_pic"
                                value="{{ old('_form_type') === 'create' ? old('jabatan_pic') : '' }}"
                                placeholder="misal: Kasubag Umum & Pengadaan"
                                class="field-input"
                            >
                        </div>
                    </div>

                    <div class="form-grid-2">
                        <div class="field-group">
                            <label for="create_no_hp_wa" class="field-label">No. Telepon / WhatsApp PIC <span class="field-required">*</span></label>
                            <input
                                type="tel"
                                id="create_no_hp_wa"
                                name="no_hp_wa"
                                inputmode="numeric"
                                value="{{ old('_form_type') === 'create' ? old('no_hp_wa') : '' }}"
                                placeholder="0812-4439-8812 (11-13 digit)"
                                required
                                class="field-input"
                            >
                            @if(old('_form_type') === 'create')
                                @error('no_hp_wa')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="field-group">
                            <label for="create_email" class="field-label">Email Resmi Instansi</label>
                            <input
                                type="email"
                                id="create_email"
                                name="email"
                                value="{{ old('_form_type') === 'create' ? old('email') : '' }}"
                                placeholder="dishub@jogjaprov.go.id"
                                class="field-input"
                            >
                            @if(old('_form_type') === 'create')
                                @error('email')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>
                    </div>
                </div>

               
<div>
    <h3 class="form-section-title">
    <span>3. Status & Preferensi Layanan Seragam</span>
    <span class="form-section-sub">Status wajib, catatan opsional</span>
</h3>

    {{-- Status Pelanggan --}}
    <div class="field-group">
        <label class="field-label">
            Status Pelanggan <span class="field-required">*</span>
        </label>

        <div>
            <label>
                <input
                    type="radio"
                    id="create_status_aktif"
                    name="status_aktif"
                    value="aktif"
                    {{ (old('_form_type') === 'create' ? old('status_aktif', 'aktif') : 'aktif') === 'aktif' ? 'checked' : '' }}
                    required
                >
                Aktif
            </label>

            <label>
                <input
                    type="radio"
                    id="create_status_nonaktif"
                    name="status_aktif"
                    value="non-aktif"
                    {{ (old('_form_type') === 'create' && old('status_aktif') === 'non-aktif') ? 'checked' : '' }}
                >
                Nonaktif
            </label>
        </div>

        @if(old('_form_type') === 'create')
            @error('status_aktif')
                <p class="field-error">{{ $message }}</p>
            @enderror
        @endif
    </div>

    {{-- Catatan Tambahan --}}
    <div class="field-group">
        <label for="create_catatan_khusus" class="field-label">
            Catatan Tambahan
        </label>

        <textarea
            id="create_catatan_khusus"
            name="catatan_khusus"
            placeholder="Catatan spesifikasi pengiriman sampel bahan atau rencana jadwal ukur on-site..."
            class="field-textarea"
        >{{ old('_form_type') === 'create' ? old('catatan_khusus') : '' }}</textarea>
    </div>
</div>

            </div>

            <div class="modal-footer">
                <span class="modal-footer-note"><span class="field-required">*</span> Wajib diisi lengkap sebelum menyimpan</span>
                <div class="modal-footer-actions">
                    <button type="button" class="btn btn-outline" data-close-modal="modalCreatePelanggan">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Data Instansi</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
