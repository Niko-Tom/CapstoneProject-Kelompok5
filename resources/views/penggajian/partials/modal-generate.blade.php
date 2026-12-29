@php
    $defaultNewStart = $unpaidInfo['default_new_start'] ?? now()->subDays(6)->toDateString();
    $defaultNewEnd = $unpaidInfo['default_new_end'] ?? now()->toDateString();
    $defaultNewPayDate = $unpaidInfo['default_new_pay_date'] ?? now()->addDay()->toDateString();
    $presetUnpaidStart = $unpaidInfo['earliest'] ?? $defaultNewStart;
    $presetUnpaidEnd = $unpaidInfo['latest'] ?? $defaultNewEnd;
@endphp

<div
    class="modal-overlay"
    id="modalGeneratePenggajian"
    role="dialog"
    aria-modal="true"
    aria-labelledby="generatePenggajianTitle"
    data-existing-periods="{{ json_encode($existingPeriodsMeta ?? []) }}"
    data-unpaid-records="{{ json_encode($unpaidRecordsMeta ?? []) }}"
    data-unpaid-count="{{ (int) ($unpaidInfo['count'] ?? 0) }}"
    data-unpaid-karyawan-ids="{{ json_encode($unpaidInfo['karyawan_ids'] ?? []) }}"
    data-default-start="{{ $defaultNewStart }}"
    data-default-end="{{ $defaultNewEnd }}"
    data-default-pay-date="{{ $defaultNewPayDate }}"
    data-unpaid-earliest="{{ $presetUnpaidStart }}"
    data-unpaid-latest="{{ $presetUnpaidEnd }}"
>
    <div class="modal-dialog">
        <div class="modal-header">
            <div class="modal-header-title-wrap">
                <div class="modal-title-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                </div>
                <div>
                    <h2 class="modal-title" id="generatePenggajianTitle">Hitung &amp; Buat Slip Gaji Otomatis</h2>
                    <p class="modal-subtitle" id="generatePenggajianSubtitle">Kalkulasi gaji borongan dan bonus lembur dari catatan produksi yang belum masuk slip gaji.</p>
                </div>
            </div>

            <button type="button" class="modal-close" data-close-modal="modalGeneratePenggajian" aria-label="Tutup modal">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <form action="{{ route('penggajian.generate') }}" method="POST" class="modal-form" id="formGeneratePenggajian">
            @csrf
            <input type="hidden" name="_form_type" value="generate">

            <div class="modal-body">
                @if($errors->any() && old('_form_type') === 'generate')
                    <div class="modal-error-alert">
                        <strong>Periksa kembali parameter perhitungan:</strong>
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="unpaid-summary-box">
                    <p class="unpaid-summary-title">
                        Catatan Produksi Siap Digaji: <strong>{{ number_format($unpaidInfo['count'] ?? 0, 0, ',', '.') }} Catatan</strong> ({{ number_format($unpaidInfo['karyawan_count'] ?? 0, 0, ',', '.') }} Karyawan)
                        @if(($unpaidInfo['count'] ?? 0) > 0 && ! empty($unpaidInfo['range_label']))
                            &bull; Rentang: <strong>{{ $unpaidInfo['range_label'] }}</strong>
                        @endif
                    </p>
                    <p class="unpaid-summary-sub">
                        Sistem menolak rentang tanggal yang tumpang tindih (overlap) dengan periode slip sebelumnya agar pembukuan tetap rapi dan bebas gaji ganda.
                        @if(! empty($unpaidInfo['latest_period_label']))
                            Periode terakhir tercatat: <strong>{{ $unpaidInfo['latest_period_label'] }}</strong>.
                        @endif
                    </p>
                </div>

                <!-- Banner Mode Tambah Karyawan ke Periode Eksisting -->
                <div class="append-mode-banner is-hidden" id="appendPeriodBanner">
                    <div>
                        <strong class="append-mode-title" id="appendPeriodTitle">Melengkapi Periode</strong>
                        <p class="append-mode-sub">Periode dan tanggal penggajian dikunci mengikuti periode aktif agar tidak terjadi kesalahan. Pilih 1 karyawan atau kosongkan untuk menambahkan semua karyawan yang belum terdaftar.</p>
                    </div>
                    <button type="button" class="btn-switch-mode" id="btnSwitchToNewPeriod">
                        Buat Periode Baru
                    </button>
                </div>

                <div class="preset-period-row" id="presetPeriodRow">
                    <span class="preset-period-label">Pintasan Periode:</span>
                    <div class="preset-period-buttons">
                        <button
                            type="button"
                            class="preset-chip js-period-preset"
                            data-preset-type="unpaid"
                        >
                            Semua Belum Digaji
                        </button>
                        <button
                            type="button"
                            class="preset-chip js-period-preset"
                            data-preset-type="weekly"
                        >
                            Mingguan (7 Hari)
                        </button>
                        <button
                            type="button"
                            class="preset-chip js-period-preset"
                            data-preset-type="monthly"
                        >
                            Bulanan (1 Bulan)
                        </button>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-field">
                        <label for="gen_periode_mulai">Periode Mulai <span class="req">*</span></label>
                        <input
                            type="date"
                            name="periode_mulai"
                            id="gen_periode_mulai"
                            value="{{ old('periode_mulai', $defaultNewStart) }}"
                            required
                        >
                    </div>

                    <div class="form-field">
                        <label for="gen_periode_selesai">Periode Selesai <span class="req">*</span></label>
                        <input
                            type="date"
                            name="periode_selesai"
                            id="gen_periode_selesai"
                            value="{{ old('periode_selesai', $defaultNewEnd) }}"
                            required
                        >
                    </div>
                </div>

                <!-- Live Preview & Peringatan Validasi Periode Real-Time -->
                <div class="period-live-alert is-hidden" id="generatePeriodAlert" role="alert">
                    <div class="period-live-alert-body">
                        <strong class="period-live-alert-title" id="generatePeriodAlertTitle">Peringatan Periode</strong>
                        <p class="period-live-alert-text" id="generatePeriodAlertText"></p>
                    </div>
                    <button type="button" class="btn-safe-period is-hidden" id="btnUseSafePeriod">
                        Gunakan Rentang Aman
                    </button>
                </div>

                <div class="form-grid-2">
                    <div class="form-field">
                        <label for="gen_tanggal_penggajian">Tanggal Penggajian <span class="req">*</span></label>
                        <input
                            type="date"
                            name="tanggal_penggajian"
                            id="gen_tanggal_penggajian"
                            value="{{ old('tanggal_penggajian', $defaultNewPayDate) }}"
                            required
                        >
                        <small class="field-hint">Otomatis 1 hari setelah Periode Selesai (tetap dapat diubah manual).</small>
                    </div>

                    <div class="form-field">
                        <label for="gen_metode_pembayaran">Metode Pembayaran</label>
                        <select name="metode_pembayaran" id="gen_metode_pembayaran">
                            @foreach($metodeOptions ?? \App\Models\Penggajian::METODE_PEMBAYARAN_OPTIONS as $mKey => $mLabel)
                                <option value="{{ $mKey }}" {{ old('metode_pembayaran', 'Transfer Bank') === $mKey ? 'selected' : '' }}>
                                    {{ $mLabel }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-field">
                    <label for="gen_karyawan_id">Target Karyawan (Opsional)</label>
                    <select name="karyawan_id" id="gen_karyawan_id">
                        <option value="" id="genAllKaryawanOption">-- Hitung Semua Karyawan yang Memiliki Catatan Produksi --</option>
                        @foreach(($karyawans ?? collect())->groupBy('bagian') as $bagLabel => $groupKry)
                            <optgroup label="{{ $bagLabel }}">
                                @foreach($groupKry as $k)
                                    <option
                                        value="{{ $k->id }}"
                                        data-base-label="{{ $k->nama_lengkap }} ({{ $k->nomor_identitas }})"
                                        {{ (string) old('karyawan_id') === (string) $k->id ? 'selected' : '' }}
                                    >
                                        {{ $k->nama_lengkap }} ({{ $k->nomor_identitas }})
                                    </option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    <small class="field-hint">Kosongkan untuk membuat slip gaji sekaligus bagi seluruh karyawan pada rentang periode tersebut.</small>
                </div>

                <div class="form-field">
                    <label for="gen_catatan">Catatan Slip Gaji (Opsional)</label>
                    <textarea
                        name="catatan"
                        id="gen_catatan"
                        rows="2"
                        placeholder="Contoh: Penggajian borongan pekanan minggu ke-4 Desember..."
                    >{{ old('catatan') }}</textarea>
                </div>
            </div>

            <div class="modal-footer">
                <span class="modal-footer-note">Tarif borongan &amp; lembur ditarik otomatis dari setiap SPK</span>
                <div class="modal-footer-actions">
                    <button type="button" class="btn btn-outline" data-close-modal="modalGeneratePenggajian">Batal</button>
                    <button type="submit" class="btn btn-primary" id="btnSubmitGenerate">
                        <span id="btnSubmitGenerateLabel">Proses &amp; Buat Slip Gaji</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
