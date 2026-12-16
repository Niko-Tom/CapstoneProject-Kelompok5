<div class="modal-overlay" id="modalEditPengukuran" aria-hidden="true">
    <div class="modal-dialog modal-dialog--lg" role="dialog" aria-modal="true" aria-labelledby="modalEditPengukuranTitle">
        <div class="modal-header">
            <div class="modal-header-lead">
                <div class="modal-header-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                    </svg>
                </div>
                <div>
                    <div class="modal-title-row">
                        <h2 class="modal-title" id="modalEditPengukuranTitle">Edit Data Pengukuran</h2>
                        <span class="kode-pill" id="editKodeSpkBadge">-</span>
                    </div>
                    <p class="modal-subtitle">Perbarui parameter ukuran badan, klasifikasi pola, atau catatan fitting pegawai.</p>
                </div>
            </div>
            <button type="button" class="modal-close js-close-modal" aria-label="Tutup">&times;</button>
        </div>

        <form
            id="formEditPengukuran"
            action="{{ old('_form_type') === 'edit' ? old('_edit_action', '#') : '#' }}"
            method="POST"
            class="modal-form"
        >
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

                <div class="form-section-box">
                    <h3 class="form-section-title">1. Data Anggota &amp; Relasi SPK</h3>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="edit_detail_pesanan_id" class="form-label">Instansi &amp; SPK Terkait <span class="req">*</span></label>
                            <select id="edit_detail_pesanan_id" name="detail_pesanan_id" class="form-control" required>
                                @foreach($detailPesanans as $detail)
                                    <option value="{{ $detail->id }}" {{ (old('_form_type') === 'edit' && (string) old('detail_pesanan_id') === (string) $detail->id) ? 'selected' : '' }}>
                                        {{ $detail->pesanan->pelanggan->nama_instansi ?? '-' }} ({{ $detail->pesanan->kode_pesanan ?? '-' }} — {{ $detail->nama_item }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="edit_nama_pemakai" class="form-label">Nama Lengkap Pegawai / Pemakai <span class="req">*</span></label>
                            <input type="text" id="edit_nama_pemakai" name="nama_pemakai" value="{{ old('_form_type') === 'edit' ? old('nama_pemakai') : '' }}" class="form-control" maxlength="150" required>
                        </div>

                        <div class="form-group">
                            <label for="edit_nip_id" class="form-label">NIP / ID Pegawai</label>
                            <input type="text" id="edit_nip_id" name="nip_id" value="{{ old('_form_type') === 'edit' ? old('nip_id') : '' }}" class="form-control" maxlength="50">
                        </div>

                        <div class="form-group">
                            <label for="edit_jenis_kelamin" class="form-label">Jenis Kelamin <span class="req">*</span></label>
                            <select id="edit_jenis_kelamin" name="jenis_kelamin" class="form-control" required>
                                @foreach($genderOptions as $gKey => $gLabel)
                                    <option value="{{ $gKey }}" {{ (old('_form_type') === 'edit' && old('jenis_kelamin') === $gKey) ? 'selected' : '' }}>{{ $gLabel }}</option>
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
                            <label for="edit_lingkar_bahu" class="form-label">Lebar Bahu</label>
                            <div class="unit-input">
                                <input type="number" step="0.1" min="10" max="150" id="edit_lingkar_bahu" name="lingkar_bahu" value="{{ old('_form_type') === 'edit' ? old('lingkar_bahu') : '' }}" class="form-control js-size-calc" data-prefix="edit">
                                <span class="unit-suffix">cm</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="edit_lebar_dada" class="form-label">Lingkar Dada</label>
                            <div class="unit-input">
                                <input type="number" step="0.1" min="30" max="250" id="edit_lebar_dada" name="lebar_dada" value="{{ old('_form_type') === 'edit' ? old('lebar_dada') : '' }}" class="form-control js-size-calc" data-prefix="edit">
                                <span class="unit-suffix">cm</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="edit_lingkar_pinggang" class="form-label">Lkr. Pinggang</label>
                            <div class="unit-input">
                                <input type="number" step="0.1" min="30" max="250" id="edit_lingkar_pinggang" name="lingkar_pinggang" value="{{ old('_form_type') === 'edit' ? old('lingkar_pinggang') : '' }}" class="form-control js-size-calc" data-prefix="edit">
                                <span class="unit-suffix">cm</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="edit_panjang_badan" class="form-label">Panjang Badan</label>
                            <div class="unit-input">
                                <input type="number" step="0.1" min="20" max="200" id="edit_panjang_badan" name="panjang_badan" value="{{ old('_form_type') === 'edit' ? old('panjang_badan') : '' }}" class="form-control js-size-calc" data-prefix="edit">
                                <span class="unit-suffix">cm</span>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="edit_panjang_lengan" class="form-label">Panjang Lengan</label>
                            <div class="unit-input">
                                <input type="number" step="0.1" min="10" max="150" id="edit_panjang_lengan" name="panjang_lengan" value="{{ old('_form_type') === 'edit' ? old('panjang_lengan') : '' }}" class="form-control js-size-calc" data-prefix="edit">
                                <span class="unit-suffix">cm</span>
                            </div>
                        </div>
                    </div>

                    <div class="recommend-row">
                        <div class="recommend-box">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                            </svg>
                            <span>Estimasi Rekomendasi Pola: <strong id="editSizeEstimate">Size M (Standar)</strong></span>
                        </div>

                        <label class="checkbox-label">
                            <input type="hidden" name="is_custom" value="0">
                            <input type="checkbox" id="edit_is_custom" name="is_custom" value="1" class="js-size-calc" data-prefix="edit" {{ (old('_form_type') === 'edit' && old('is_custom')) ? 'checked' : '' }}>
                            <span>Tandai sebagai Ukuran Khusus / Perlu Atensi Pola</span>
                        </label>
                    </div>
                </div>

                <div class="form-section-box">
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="edit_status_fitting" class="form-label">Status Fitting <span class="req">*</span></label>
                            <select id="edit_status_fitting" name="status_fitting" class="form-control" required>
                                @foreach($statusFittingOptions as $sfKey => $sfLabel)
                                    <option value="{{ $sfKey }}" {{ (old('_form_type') === 'edit' && old('status_fitting') === $sfKey) ? 'selected' : '' }}>{{ $sfLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="edit_catatan_khusus" class="form-label">Catatan Fitting Khusus</label>
                            <textarea id="edit_catatan_khusus" name="catatan_khusus" rows="2" class="form-control">{{ old('_form_type') === 'edit' ? old('catatan_khusus') : '' }}</textarea>
                        </div>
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
