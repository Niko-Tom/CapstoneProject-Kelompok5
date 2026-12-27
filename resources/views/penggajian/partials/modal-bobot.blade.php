<div class="modal-overlay" id="modalBobotDivisi" role="dialog" aria-modal="true" aria-labelledby="bobotDivisiTitle">
    <div class="modal-dialog modal-dialog--bobot">
        <div class="modal-header">
            <div class="modal-header-title-wrap">
                <div class="modal-title-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                    </svg>
                </div>
                <div>
                    <h2 class="modal-title" id="bobotDivisiTitle">Atur Bobot Penggajian per Divisi</h2>
                    <p class="modal-subtitle">Sesuaikan proporsi pembagian tarif borongan SPK ke 5 divisi kerja (total wajib 100%).</p>
                </div>
            </div>

            <button type="button" class="modal-close" data-close-modal="modalBobotDivisi" aria-label="Tutup modal">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form action="{{ route('penggajian.bobot.update') }}" method="POST" class="modal-form" id="bobotDivisiForm">
            @csrf
            @method('PUT')
            <input type="hidden" name="_form_type" value="bobot">

            <div class="modal-body">
                @if($errors->any() && old('_form_type') === 'bobot')
                    <div class="modal-error-alert">
                        <strong>Periksa kembali persentase bobot divisi:</strong>
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="bobot-audit-note">
                    <p>
                        <strong>Keamanan Arsip Gaji:</strong> Perubahan bobot <strong>tidak mengubah</strong> slip gaji lama yang sudah berstatus <em>Sudah Dibayar</em>. Bobot baru otomatis berlaku untuk slip baru, estimasi di menu Produksi, serta slip berstatus <em>Menunggu</em> setelah klik <strong>Hitung Ulang Data</strong>.
                    </p>
                </div>

                <div class="bobot-list">
                    @foreach($bobotDivisiRows ?? [] as $row)
                        @php
                            $bagianKey = $row->bagian;
                            $currentVal = old("bobot.{$bagianKey}", (float) $row->persentase);
                            $defaultVal = (float) ($bobotDivisiDefaults[$bagianKey] ?? $row->persentase);
                            $simRp = round(30000 * (((float) $currentVal) / 100));
                        @endphp
                        <div class="bobot-row">
                            <div class="bobot-row-info">
                                <p class="bobot-row-name">{{ $bagianKey }}</p>
                                <p class="bobot-row-desc">{{ $row->keterangan }}</p>
                            </div>
                            <div class="bobot-row-controls">
                                <div class="bobot-input-wrap">
                                    <input
                                        type="number"
                                        name="bobot[{{ $bagianKey }}]"
                                        value="{{ rtrim(rtrim(number_format((float) $currentVal, 2, '.', ''), '0'), '.') }}"
                                        min="1"
                                        max="96"
                                        step="0.5"
                                        required
                                        class="bobot-input js-bobot-input"
                                        data-bagian="{{ $bagianKey }}"
                                        data-default="{{ rtrim(rtrim(number_format($defaultVal, 2, '.', ''), '0'), '.') }}"
                                        aria-label="Persentase bobot {{ $bagianKey }}"
                                    >
                                    <span class="bobot-input-suffix">%</span>
                                </div>
                                <span class="bobot-sim-rupiah js-bobot-sim" data-sim-bagian="{{ $bagianKey }}">
                                    Rp {{ number_format($simRp, 0, ',', '.') }}/pcs
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="bobot-total-bar is-valid" id="bobotTotalBar">
                    <div>
                        <p class="bobot-total-title">Total Proporsi 5 Divisi</p>
                        <p class="bobot-total-sub">Simulasi di kanan berdasarkan contoh tarif SPK <strong>Rp 30.000/pcs</strong></p>
                    </div>
                    <div class="bobot-total-right">
                        <strong class="bobot-total-value" id="bobotTotalValue">100%</strong>
                        <span class="bobot-total-status" id="bobotTotalStatus">Tepat 100% &bull; Siap disimpan</span>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline btn-sm" id="btnResetBobotDefault">
                    Reset Default
                </button>
                <div class="modal-footer-actions">
                    <button type="button" class="btn btn-outline" data-close-modal="modalBobotDivisi">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitBobot">
                        <span>Simpan Bobot Divisi</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
