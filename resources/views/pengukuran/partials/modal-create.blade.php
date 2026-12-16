<div class="modal-overlay" id="modalCreatePengukuran" aria-hidden="true">
    <div class="modal-dialog modal-dialog--lg" role="dialog" aria-modal="true" aria-labelledby="modalCreatePengukuranTitle">
        <div class="modal-header">
            <div class="modal-header-lead">
                <div class="modal-header-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                    </svg>
                </div>
                <div>
                    <h2 class="modal-title" id="modalCreatePengukuranTitle">Input Data Pengukuran Baru</h2>
                    <p class="modal-subtitle">Masukkan data antropometri pegawai untuk penentuan pola jahit pesanan instansi.</p>
                </div>
            </div>
            <button type="button" class="modal-close js-close-modal" aria-label="Tutup">&times;</button>
        </div>

        <form action="{{ route('pengukuran.store') }}" method="POST" id="formCreatePengukuran" class="modal-form">
            @csrf
            <input type="hidden" name="_form_type" value="create">
            <input type="hidden" name="status_fitting" id="create_status_fitting" value="{{ old('_form_type') === 'create' ? old('status_fitting', 'lengkap') : 'lengkap' }}">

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

                <div class="form-section-box">
                    <h3 class="form-section-title">1. Data Anggota &amp; Relasi SPK</h3>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="create_detail_pesanan_id" class="form-label">Instansi &amp; SPK Terkait <span class="req">*</span></label>
                            <select id="create_detail_pesanan_id" name="detail_pesanan_id" class="form-control" required>
                                <option value="">-- Pilih SPK &amp; Item Pesanan --</option>
                                @foreach($detailPesanans as $detail)
                                    <option
                                        value="{{ $detail->id }}"
                                        {{ (old('_form_type') === 'create' && (string) old('detail_pesanan_id') === (string) $detail->id) ? 'selected' : '' }}
                                    >
                                        {{ $detail->pesanan->pelanggan->nama_instansi ?? '-' }} ({{ $detail->pesanan->kode_pesanan ?? '-' }} — {{ $detail->nama_item }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="create_nama_pemakai" class="form-label">Nama Lengkap Pegawai / Pemakai <span class="req">*</span></label>
                            <input
                                type="text"
                                id="create_nama_pemakai"
                                name="nama_pemakai"
                                value="{{ old('_form_type') === 'create' ? old('nama_pemakai') : '' }}"
                                class="form-control"
                                maxlength="150"
                                placeholder="Contoh: Hendra Setiawan"
                                required
                            >
                        </div>

                        <div class="form-group">
                            <label for="create_nip_id" class="form-label">NIP / ID Pegawai <span class="hint">(Opsional)</span></label>
                            <input
                                type="text"
                                id="create_nip_id"
                                name="nip_id"
                                value="{{ old('_form_type') === 'create' ? old('nip_id') : '' }}"
                                class="form-control"
                                maxlength="50"
                                placeholder="Contoh: 198503122008011002"
                            >
                        </div>

                        <div class="form-group">
                            <label for="create_jenis_kelamin" class="form-label">Jenis Kelamin <span class="req">*</span></label>
                            <select id="create_jenis_kelamin" name="jenis_kelamin" class="form-control" required>
                                @foreach($genderOptions as $gKey => $gLabel)
                                    <option value="{{ $gKey }}" {{ (old('_form_type') === 'create' ? old('jenis_kelamin', 'laki_laki') : 'laki_laki') === $gKey ? 'selected' : '' }}>
                                        {{ $gLabel }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-section-box">
                    <div class="section-head-inline">
                        <h3 class="form-section-title">2. Parameter Ukuran Fisik (Centimeter / cm)</h3>
                        <span class="param-badge">5 Parameter Utama</span>
                    </div>

                    <div class="param-grid-5">
                        <div class="form-group">
                            <label for="create_lingkar_bahu" class="form-label">Lebar Bahu <span class="req">*</span></label>
                            <div class="unit-input">
                                <input type="number" step="0.1" min="10" max="150" id="create_lingkar_bahu" name="lingkar_bahu" value="{{ old('_form_type') === 'create' ? old('lingkar_bahu') : '' }}" class="form-control js-size-calc" data-prefix="create" placeholder="46.0">
                                <span class="unit-suffix">cm</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="create_lebar_dada" class="form-label">Lingkar Dada <span class="req">*</span></label>
                            <div class="unit-input">
                                <input type="number" step="0.1" min="30" max="250" id="create_lebar_dada" name="lebar_dada" value="{{ old('_form_type') === 'create' ? old('lebar_dada') : '' }}" class="form-control js-size-calc" data-prefix="create" placeholder="104.0">
                                <span class="unit-suffix">cm</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="create_lingkar_pinggang" class="form-label">Lkr. Pinggang <span class="req">*</span></label>
                            <div class="unit-input">
                                <input type="number" step="0.1" min="30" max="250" id="create_lingkar_pinggang" name="lingkar_pinggang" value="{{ old('_form_type') === 'create' ? old('lingkar_pinggang') : '' }}" class="form-control js-size-calc" data-prefix="create" placeholder="88.0">
                                <span class="unit-suffix">cm</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="create_panjang_badan" class="form-label">Panjang Badan <span class="req">*</span></label>
                            <div class="unit-input">
                                <input type="number" step="0.1" min="20" max="200" id="create_panjang_badan" name="panjang_badan" value="{{ old('_form_type') === 'create' ? old('panjang_badan') : '' }}" class="form-control js-size-calc" data-prefix="create" placeholder="74.0">
                                <span class="unit-suffix">cm</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="create_panjang_lengan" class="form-label">Panjang Lengan <span class="req">*</span></label>
                            <div class="unit-input">
                                <input type="number" step="0.1" min="10" max="150" id="create_panjang_lengan" name="panjang_lengan" value="{{ old('_form_type') === 'create' ? old('panjang_lengan') : '' }}" class="form-control js-size-calc" data-prefix="create" placeholder="61.0">
                                <span class="unit-suffix">cm</span>
                            </div>
                        </div>
                    </div>

                    <div class="recommend-row">
                        <div class="recommend-box">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                            </svg>
                            <span>Estimasi Rekomendasi Pola: <strong id="createSizeEstimate">Size M (Standar)</strong></span>
                        </div>

                        <label class="checkbox-label">
                            <input type="hidden" name="is_custom" value="0">
                            <input type="checkbox" id="create_is_custom" name="is_custom" value="1" class="js-size-calc" data-prefix="create" {{ (old('_form_type') === 'create' && old('is_custom')) ? 'checked' : '' }}>
                            <span>Tandai sebagai Ukuran Khusus / Perlu Atensi Pola</span>
                        </label>
                    </div>
                </div>

                <div class="form-section-box">
                    <h3 class="form-section-title">3. Catatan Fitting Khusus <span class="hint">(Opsional)</span></h3>
                    <div class="form-group">
                        <textarea
                            id="create_catatan_khusus"
                            name="catatan_khusus"
                            rows="3"
                            class="form-control"
                            placeholder="Catatan postur tubuh (misal: perut buncit +3cm, lengan manset kancing 2, hijab friendly)..."
                        >{{ old('_form_type') === 'create' ? old('catatan_khusus') : '' }}</textarea>
                    </div>
                </div>
            </div>

            <div class="modal-footer modal-footer--between">
                <span class="modal-footer-note">Standar toleransi potong pola CV Prasty Mandiri ±1.5 cm</span>
                <div class="modal-footer-actions">
                    <button type="button" class="btn btn-outline js-close-modal">Batal</button>
                    <button type="submit" class="btn btn-outline js-submit-draf" data-target="create_status_fitting">
                        Simpan Draf
                    </button>
                    <button type="submit" class="btn btn-primary js-submit-lengkap" data-target="create_status_fitting">
                        Simpan Data Ukuran
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
