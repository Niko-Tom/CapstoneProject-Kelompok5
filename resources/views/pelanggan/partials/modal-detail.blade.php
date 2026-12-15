<div class="modal-overlay" id="modalDetailPelanggan" role="dialog" aria-modal="true" aria-labelledby="detailTitleNama">
    <div class="modal-dialog modal-dialog--wide">
        <div class="modal-header">
            <div>
                <div class="modal-header-meta">
                    <span class="modal-pill">PROFIL PELANGGAN &amp; INSTANSI</span>
                    <span class="modal-pill" id="detailKode">-</span>
                    <span class="modal-pill" id="detailKategori">-</span>
                </div>
                <h2 class="modal-title" id="detailTitleNama">-</h2>
            </div>

            <div class="modal-header-actions">
                <button type="button" id="btnEditFromDetail" class="btn btn-sm btn-outline">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                    </svg>
                    <span>Edit Data Pelanggan</span>
                </button>
                <button type="button" class="modal-close" data-close-modal="modalDetailPelanggan" aria-label="Tutup modal">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <div class="modal-body">
            <div class="detail-kpi-row">
                <div class="detail-kpi-box">
                    <p class="detail-kpi-label">Total Pesanan</p>
                    <p class="detail-kpi-val" id="detailTotalPesanan">0 Pesanan</p>
                    <p class="detail-kpi-sub">Terhubung modul Pesanan</p>
                </div>
                <div class="detail-kpi-box">
                    <p class="detail-kpi-label">Total Produksi</p>
                    <p class="detail-kpi-val" id="detailTotalProduksi">0 Pcs</p>
                    <p class="detail-kpi-sub">Akumulasi kuantitas pesanan</p>
                </div>
                <div class="detail-kpi-box">
                    <p class="detail-kpi-label">Estimasi Pegawai</p>
                    <p class="detail-kpi-val" id="detailAnggota">0 Orang</p>
                    <p class="detail-kpi-sub">Cakupan seragam instansi</p>
                </div>
                <div class="detail-kpi-box">
                    <p class="detail-kpi-label">Status Rekanan</p>
                    <p class="detail-kpi-val" id="detailStatusVal">Aktif</p>
                    <p class="detail-kpi-sub">Mitra B2B terdaftar</p>
                </div>
            </div>

            <div class="detail-info-grid">
                <div class="detail-info-panel">
                    <h4>Data Kantor &amp; Administrasi</h4>
                    <dl class="detail-dl">
                        <div>
                            <dt>Nama Instansi Lengkap</dt>
                            <dd id="detailNamaLengkap">-</dd>
                        </div>
                        <div>
                            <dt>Kategori &amp; Wilayah</dt>
                            <dd><span id="detailKategoriText">-</span> &bull; <span id="detailWilayah">-</span></dd>
                        </div>
                        <div>
                            <dt>Alamat Kantor Resmi</dt>
                            <dd id="detailAlamat">-</dd>
                        </div>
                        <div>
                            <dt>NPWP Instansi / Perusahaan</dt>
                            <dd id="detailNpwp">-</dd>
                        </div>
                    </dl>
                </div>

                <div class="detail-info-panel">
                    <h4>Penanggung Jawab Pesanan (PIC)</h4>
                    <dl class="detail-dl">
                        <div>
                            <dt>Nama Pejabat Penanggung Jawab</dt>
                            <dd id="detailPic">-</dd>
                        </div>
                        <div>
                            <dt>Jabatan / Divisi</dt>
                            <dd id="detailJabatan">-</dd>
                        </div>
                        <div>
                            <dt>WhatsApp / Telepon</dt>
                            <dd id="detailHp">-</dd>
                        </div>
                        <div>
                            <dt>Email Korespondensi</dt>
                            <dd id="detailEmail">-</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div>
                <h3 class="form-section-title">
                    <span>Catatan Pengiriman &amp; Operasional</span>
                </h3>
                <div class="detail-note-panel" id="detailCatatan">-</div>
            </div>

            <div>
                <h3 class="form-section-title">
                    <span>Riwayat Pesanan Instansi</span>
                    <span class="form-section-sub">Tersinkronisasi langsung dari modul Pesanan</span>
                </h3>
                <div id="detailOrdersContainer">
                    <div class="empty-state">
                        Belum ada riwayat pesanan tercatat untuk instansi ini.
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <span class="modal-footer-note">Data profil instansi tersimpan pada direktori pelanggan CV Prasty Mandiri</span>
            <div class="modal-footer-actions">
                <a href="{{ route('pesanan.index') }}" id="btnViewPelangganOrders" class="btn btn-outline">Lihat di Modul Pesanan</a>
                <button type="button" class="btn btn-outline" data-close-modal="modalDetailPelanggan">Tutup</button>
            </div>
        </div>
    </div>
</div>
