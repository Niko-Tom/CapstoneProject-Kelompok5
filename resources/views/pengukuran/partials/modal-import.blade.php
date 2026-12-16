<div class="modal-overlay" id="modalImportPengukuran" aria-hidden="true">
    <div class="modal-dialog modal-dialog--md" role="dialog" aria-modal="true" aria-labelledby="modalImportPengukuranTitle">
        <div class="modal-header">
            <div class="modal-header-lead">
                <div class="modal-header-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <div class="modal-title-row">
                        <h2 class="modal-title" id="modalImportPengukuranTitle">Import Data Pengukuran dari CSV</h2>
                        <span class="kode-pill">Batch Antropometri</span>
                    </div>
                    <p class="modal-subtitle">Unggah berkas spreadsheet CSV untuk memasukkan data antropometri pegawai secara massal ke sistem produksi.</p>
                </div>
            </div>
            <button type="button" class="modal-close js-close-modal" aria-label="Tutup">&times;</button>
        </div>

        <form action="{{ route('pengukuran.import') }}" method="POST" enctype="multipart/form-data" class="modal-form">
            @csrf
            <input type="hidden" name="_form_type" value="import">

            <div class="modal-body">
                @if($errors->any() && old('_form_type') === 'import')
                    <div class="form-error-box">
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="form-group">
                    <div class="label-between">
                        <label for="import_detail_pesanan_id" class="form-label">Pilih SPK Tujuan / Instansi <span class="req">*</span></label>
                        <a href="{{ route('pengukuran.template') }}" class="inline-link">Unduh Template Format (.csv)</a>
                    </div>
                    <select id="import_detail_pesanan_id" name="detail_pesanan_id" class="form-control" required>
                        <option value="">-- Pilih SPK &amp; Item Pesanan Tujuan --</option>
                        @foreach($detailPesanans as $detail)
                            <option value="{{ $detail->id }}" {{ (old('_form_type') === 'import' && (string) old('detail_pesanan_id') === (string) $detail->id) ? 'selected' : '' }}>
                                {{ $detail->pesanan->pelanggan->nama_instansi ?? '-' }} ({{ $detail->pesanan->kode_pesanan ?? '-' }}) — {{ $detail->nama_item }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="import-info-note">
                    Kolom wajib terdaftar: <strong>nama_pemakai, lingkar_bahu, lebar_dada, lingkar_pinggang, panjang_badan, panjang_lengan</strong> (opsional: <code>nip_id</code>, <code>jenis_kelamin</code>, <code>is_custom</code>, <code>catatan_khusus</code>).
                </div>

                <div class="form-group">
                    <label for="import_file_input" class="form-label">Unggah Berkas Antropometri <span class="req">*</span></label>
                    <label for="import_file_input" class="dropzone-box" id="importDropzone">
                        <span class="dropzone-icon">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                            </svg>
                        </span>
                        <span class="dropzone-title">Klik untuk memilih berkas CSV atau tarik ke area ini</span>
                        <span class="dropzone-sub">Mendukung format .CSV (Maksimal ukuran berkas 10 MB)</span>
                        <input type="file" id="import_file_input" name="file_import" accept=".csv,text/csv" class="dropzone-input" required>
                    </label>
                    <div id="importFilePreview" class="file-selected-card is-hidden">
                        <span id="importFileName" class="file-selected-name"></span>
                        <span id="importFileSize" class="file-selected-size"></span>
                    </div>
                </div>

                <label class="checkbox-label">
                    <input type="hidden" name="update_existing" value="0">
                    <input type="checkbox" name="update_existing" value="1" checked>
                    <span>Perbarui otomatis jika NIP / Nama Pegawai sudah terdaftar pada item SPK tersebut</span>
                </label>
            </div>

            <div class="modal-footer modal-footer--between">
                <span class="modal-footer-note">Sistem otomatis menghitung kategori size dari 5 parameter fisik.</span>
                <div class="modal-footer-actions">
                    <button type="button" class="btn btn-outline js-close-modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Mulai Proses Import</button>
                </div>
            </div>
        </form>
    </div>
</div>
