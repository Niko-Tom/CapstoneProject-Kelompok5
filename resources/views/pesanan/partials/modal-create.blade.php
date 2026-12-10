<div class="modal-overlay" id="modalCreatePesanan" aria-hidden="true">
    <div class="modal-dialog modal-dialog--xl" role="dialog" aria-modal="true" aria-labelledby="modalCreatePesananTitle">
        <div class="modal-header">
            <div class="modal-header-lead">
                <div class="modal-header-icon">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <div class="modal-title-row">
                        <h2 class="modal-title" id="modalCreatePesananTitle">Buat Pesanan Baru</h2>
                        <span class="kode-pill">{{ $nextKode }}</span>
                    </div>
                    <p class="modal-subtitle">Pencatatan pesanan seragam instansi resmi B2B dengan rincian multi-item dan tarif borongan.</p>
                </div>
            </div>
            <button type="button" class="modal-close js-close-modal" aria-label="Tutup">&times;</button>
        </div>

        <form action="{{ route('pesanan.store') }}" method="POST" id="formCreatePesanan" class="modal-form">
            @csrf
            <input type="hidden" name="_form_type" value="create">
            <input type="hidden" name="status_pesanan" id="create_status_pesanan" value="{{ old('_form_type') === 'create' ? old('status_pesanan', 'dalam_proses') : 'dalam_proses' }}">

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

                <div class="order-modal-split">
                    <!-- Kolom Kiri: Identitas Instansi & Jadwal -->
                    <div class="order-col-left">
                        <div class="section-heading-row">
                            <h3 class="section-heading">Identitas Instansi &amp; Jadwal</h3>
                            <span class="section-req-note">Wajib diisi <span class="req">*</span></span>
                        </div>

                        <div class="form-group">
                            <div class="label-between">
                                <label for="create_pelanggan_id" class="form-label">Instansi Pemesan <span class="req">*</span></label>
                                <a href="{{ route('pelanggan.index') }}" class="inline-link">+ Tambah Klien</a>
                            </div>
                            <select id="create_pelanggan_id" name="pelanggan_id" class="form-control js-pelanggan-select" data-prefix="create" required>
                                <option value="">-- Pilih Instansi / Pelanggan Aktif --</option>
                                @foreach($pelanggans as $pelanggan)
                                    <option
                                        value="{{ $pelanggan->id }}"
                                        data-pic="{{ $pelanggan->nama_kontak_person }}"
                                        data-hp="{{ $pelanggan->no_hp_wa }}"
                                        data-alamat="{{ $pelanggan->alamat }}"
                                        data-kode="{{ $pelanggan->kode_instansi }}"
                                        {{ (old('_form_type') === 'create' && (string) old('pelanggan_id') === (string) $pelanggan->id) ? 'selected' : '' }}
                                    >
                                        {{ $pelanggan->nama_instansi }} ({{ $pelanggan->kode_instansi }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="create_pic_preview" class="form-label">Nama PIC Instansi</label>
                                <input type="text" id="create_pic_preview" class="form-control form-control--readonly" placeholder="Otomatis dari data klien" readonly>
                            </div>
                            <div class="form-group">
                                <label for="create_hp_preview" class="form-label">Kontak Telepon / WA</label>
                                <input type="text" id="create_hp_preview" class="form-control form-control--readonly" placeholder="Otomatis dari data klien" readonly>
                            </div>
                        </div>

                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="create_tanggal_pesanan" class="form-label">Tanggal Masuk <span class="req">*</span></label>
                                <input
                                    type="date"
                                    id="create_tanggal_pesanan"
                                    name="tanggal_pesanan"
                                    value="{{ old('_form_type') === 'create' ? old('tanggal_pesanan', now()->toDateString()) : now()->toDateString() }}"
                                    class="form-control js-lead-date"
                                    data-prefix="create"
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="create_deadline_produksi" class="form-label">Tenggat Selesai <span class="req">*</span></label>
                                <input
                                    type="date"
                                    id="create_deadline_produksi"
                                    name="deadline_produksi"
                                    value="{{ old('_form_type') === 'create' ? old('deadline_produksi', now()->addDays(21)->toDateString()) : now()->addDays(21)->toDateString() }}"
                                    class="form-control js-lead-date"
                                    data-prefix="create"
                                    required
                                >
                            </div>
                        </div>

                        <div class="form-group">
                            <span class="form-label">Metode Penyerahan</span>
                            @php
                                $createMetode = old('_form_type') === 'create' ? old('metode_penyerahan', 'kirim_instansi') : 'kirim_instansi';
                            @endphp
                            <div class="delivery-grid">
                                <label class="delivery-option {{ $createMetode === 'kirim_instansi' ? 'is-selected' : '' }}">
                                    <input type="radio" name="metode_penyerahan" value="kirim_instansi" {{ $createMetode === 'kirim_instansi' ? 'checked' : '' }} class="js-delivery-radio">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                                    </svg>
                                    <div>
                                        <span class="delivery-title">Kirim Instansi</span>
                                        <span class="delivery-sub">Ekspedisi Logistik</span>
                                    </div>
                                </label>

                                <label class="delivery-option {{ $createMetode === 'ambil_workshop' ? 'is-selected' : '' }}">
                                    <input type="radio" name="metode_penyerahan" value="ambil_workshop" {{ $createMetode === 'ambil_workshop' ? 'checked' : '' }} class="js-delivery-radio">
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5" />
                                    </svg>
                                    <div>
                                        <span class="delivery-title">Ambil di Workshop</span>
                                        <span class="delivery-sub">Mandiri</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="create_alamat_pengiriman" class="form-label">Alamat Pengiriman / Serah Terima</label>
                            <textarea
                                id="create_alamat_pengiriman"
                                name="alamat_pengiriman"
                                rows="3"
                                class="form-control"
                                placeholder="Alamat lengkap pengiriman seragam (otomatis terisi dari profil klien, dapat disesuaikan)"
                            >{{ old('_form_type') === 'create' ? old('alamat_pengiriman') : '' }}</textarea>
                        </div>

                        <div class="leadtime-banner">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Lead Time Estimasi: <strong id="createLeadTimeText">21 Hari</strong></span>
                        </div>
                    </div>

                    <!-- Kolom Kanan: Spesifikasi Busana & Ukuran (Multi-Item) -->
                    <div class="order-col-right">
                        <div class="section-heading-row">
                            <h3 class="section-heading">Spesifikasi Busana &amp; Ukuran</h3>
                            <span class="total-qty-pill">Total: <strong id="createGrandTotalQty">0</strong> Pcs</span>
                        </div>

                        <div
                            class="items-repeater"
                            id="createItemsContainer"
                            data-prefix="create"
                            data-old-items="{{ old('_form_type') === 'create' ? json_encode(old('items', [])) : '[]' }}"
                        ></div>

                        <button type="button" class="btn-add-item js-add-item-btn" data-target="createItemsContainer">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                            </svg>
                            <span>Tambah Item Busana Lain</span>
                        </button>

                        <div class="form-group note-card-box">
                            <label for="create_catatan" class="form-label">Catatan Khusus Finishing &amp; Bordir</label>
                            <textarea
                                id="create_catatan"
                                name="catatan"
                                rows="3"
                                class="form-control"
                                placeholder="Contoh: Bordir monogram logo resmi instansi pada dada kiri, nama pegawai di atas saku kanan. Toleransi jahitan ±1.5 cm."
                            >{{ old('_form_type') === 'create' ? old('catatan') : '' }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer modal-footer--between">
                <button type="submit" class="btn btn-outline js-submit-draft" data-status-target="create_status_pesanan">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
                    </svg>
                    <span>Simpan Draf (Pending)</span>
                </button>

                <div class="modal-footer-actions">
                    <button type="button" class="btn btn-outline js-close-modal">Batal</button>
                    <button type="submit" class="btn btn-primary js-submit-publish" data-status-target="create_status_pesanan">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                        <span>Simpan &amp; Terbitkan Pesanan</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
