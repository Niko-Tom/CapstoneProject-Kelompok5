<div class="modal-overlay" id="modalCreateKaryawan" role="dialog" aria-modal="true" aria-labelledby="createModalTitle">
    <div class="modal-dialog">
        <div class="modal-header">
            <div>
                <span class="modal-pill">Master Data Karyawan Konveksi</span>
                <h2 class="modal-title" id="createModalTitle">Tambah Karyawan Baru</h2>
                <p class="modal-subtitle">Input identitas dan penempatan divisi kerja karyawan untuk kebutuhan pencatatan produksi dan penggajian.</p>
            </div>
            <button type="button" class="modal-close" data-close-modal="modalCreateKaryawan" aria-label="Tutup modal">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form action="{{ route('karyawan.store') }}" method="POST" class="modal-form">
            @csrf
            <input type="hidden" name="_form_type" value="create">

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
                                <label for="create_nomor_identitas" class="field-label">ID Karyawan</label>
                                <span class="field-hint-top">Auto-generated</span>
                            </div>
                            <input type="text" id="create_nomor_identitas" value="{{ $nextKode }}" class="field-input" readonly>
                            <p class="field-help">Dihasilkan otomatis oleh sistem.</p>
                        </div>

                        <div class="field-group">
                            <div class="field-label-row">
                                <label for="create_nama_lengkap" class="field-label">Nama Lengkap Karyawan <span class="field-required">*</span></label>
                            </div>
                            <input
                                type="text"
                                id="create_nama_lengkap"
                                name="nama_lengkap"
                                value="{{ old('_form_type') === 'create' ? old('nama_lengkap') : '' }}"
                                placeholder="Contoh: Budi Santoso"
                                required
                                class="field-input"
                            >
                            <p class="field-help">Nama sesuai KTP untuk keperluan validasi arsip dan payroll.</p>
                            @if(old('_form_type') === 'create')
                                @error('nama_lengkap')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>
                    </div>

                    <div class="field-group">
                        <div class="field-label-row">
                            <label for="create_no_hp" class="field-label">Nomor Telepon / WhatsApp <span class="field-required">*</span></label>
                        </div>
                        <div class="phone-input-group">
                            <span class="phone-prefix">+62</span>
                            <input
                                type="tel"
                                id="create_no_hp"
                                name="no_hp"
                                inputmode="numeric"
                                value="{{ old('_form_type') === 'create' ? old('no_hp') : '' }}"
                                placeholder="0812-3456-7890 (11-13 digit)"
                                required
                                class="field-input"
                            >
                        </div>
                        <p class="field-help">Wajib terdiri dari 11 hingga 13 digit angka aktif.</p>
                        @if(old('_form_type') === 'create')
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
                                <label for="create_bagian" class="field-label">Bagian / Divisi Kerja <span class="field-required">*</span></label>
                            </div>
                            <select id="create_bagian" name="bagian" required class="field-select">
                                <option value="">Pilih Divisi Penugasan...</option>
                                @foreach($bagianOptions as $bagianKey => $subDivisi)
                                    <option value="{{ $bagianKey }}" {{ (old('_form_type') === 'create' && old('bagian') === $bagianKey) ? 'selected' : '' }}>
                                        {{ $bagianKey }} ({{ $subDivisi }})
                                    </option>
                                @endforeach
                            </select>
                            @if(old('_form_type') === 'create')
                                @error('bagian')
                                    <p class="field-error">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div class="field-group">
                            <div class="field-label-row">
                                <label for="create_tanggal_masuk" class="field-label">Tanggal Mulai Bekerja <span class="field-required">*</span></label>
                            </div>
                            <input
                                type="date"
                                id="create_tanggal_masuk"
                                name="tanggal_masuk"
                                value="{{ old('_form_type') === 'create' ? old('tanggal_masuk') : date('Y-m-d') }}"
                                required
                                class="field-input"
                            >
                            @if(old('_form_type') === 'create')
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
                                <input type="radio" name="status" value="aktif" {{ (old('_form_type') !== 'create' || old('status', 'aktif') === 'aktif') ? 'checked' : '' }}>
                                <span>Aktif Bekerja</span>
                            </label>
                            <label class="status-radio-option">
                                <input type="radio" name="status" value="non-aktif" {{ (old('_form_type') === 'create' && old('status') === 'non-aktif') ? 'checked' : '' }}>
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
                            <label for="create_catatan_khusus" class="field-label">Catatan Khusus / Keahlian Mesin</label>
                            <span class="field-hint-top">(Opsional)</span>
                        </div>
                        <textarea
                            id="create_catatan_khusus"
                            name="catatan_khusus"
                            placeholder="Contoh: Spesialis jahit kerah kemeja drill, mahir mengoperasikan mesin jahit jarum 2..."
                            class="field-textarea"
                        >{{ old('_form_type') === 'create' ? old('catatan_khusus') : '' }}</textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <span class="modal-footer-note"><span class="field-required">*</span> Wajib diisi lengkap sebelum menyimpan</span>
                <div class="modal-footer-actions">
                    <button type="button" class="btn btn-outline" data-close-modal="modalCreateKaryawan">Batal</button>
                    <button type="submit" class="btn btn-primary">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan Data Karyawan</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
