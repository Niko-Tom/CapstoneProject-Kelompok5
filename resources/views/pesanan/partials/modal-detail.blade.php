<div class="modal-overlay" id="modalDetailPesanan" aria-hidden="true">
    <div class="modal-dialog modal-dialog--xl" role="dialog" aria-modal="true" aria-labelledby="detailKodeTitle">
        <div class="modal-header">
            <div>
                <div class="modal-title-row">
                    <h2 class="modal-title">Detail Pesanan</h2>
                    <span class="kode-pill" id="detailKodeTitle">#SPK-2026-0001</span>
                    <span class="status-chip status-chip--indigo" id="detailStatusChip">
                        <span class="status-chip-dot"></span>
                        <span id="detailStatusText">-</span>
                    </span>
                </div>
                <p class="modal-subtitle">
                    Instansi: <strong id="detailInstansiSub">-</strong>
                    &bull; Target Pengiriman: <strong id="detailDeadlineSub">-</strong>
                    &bull; Total Pesanan: <strong id="detailTotalQtySub">0 Pcs</strong>
                </p>
            </div>
            <button type="button" class="modal-close js-close-modal" aria-label="Tutup">&times;</button>
        </div>

        <div class="modal-body">
            <!-- Progress Produksi 5 Divisi & Rincian per Model Pakaian -->
            <section class="progress-panel">
                <div class="progress-panel-head">
                    <div class="progress-panel-title-wrap">
                        <span class="progress-panel-label">PROGRESS PRODUKSI</span>
                        <span class="progress-overall-pill" id="detailProgresOverall">0% Keseluruhan</span>
                    </div>
                    <a href="#" class="progress-history-link" id="detailProduksiLink">
                        <span>Lihat Riwayat Produksi</span>
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>
                </div>

                <div class="detail-divisi-grid" id="detailDivisiProgressGrid"></div>

                <div class="detail-item-progress-wrap is-hidden" id="detailItemProgressWrap">
                    <p class="detail-item-progress-label" id="detailItemProgressLabel">Rincian Progres per Model Pakaian:</p>
                    <div class="detail-item-progress-scroll">
                        <table class="detail-item-progress-table">
                            <thead>
                                <tr>
                                    <th>Model Pakaian</th>
                                    <th class="col-num">Kuota</th>
                                    <th class="col-num">Cutting</th>
                                    <th class="col-num">Bordir</th>
                                    <th class="col-num">Penjahit</th>
                                    <th class="col-num">Finishing</th>
                                    <th class="col-num">Tukang Press</th>
                                </tr>
                            </thead>
                            <tbody id="detailItemProgressBody"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- 2 Kolom Informasi & Rincian Ukuran -->
            <div class="detail-split">
                <div class="detail-col-left">
                    <div class="detail-card">
                        <div class="detail-card-head">
                            <span class="detail-card-title">INFORMASI PEMESAN</span>
                            <span class="verified-pill">Terverifikasi</span>
                        </div>

                        <div class="detail-info-list">
                            <div>
                                <span class="detail-label">Instansi</span>
                                <p class="detail-val detail-val--strong" id="detailInstansiNama">-</p>
                            </div>

                            <div class="detail-info-pair">
                                <div>
                                    <span class="detail-label">Penanggung Jawab (PIC)</span>
                                    <p class="detail-val" id="detailPicNama">-</p>
                                </div>
                                <div>
                                    <span class="detail-label">No. Kontak</span>
                                    <p class="detail-val" id="detailPicHp">-</p>
                                </div>
                            </div>

                            <div class="detail-info-pair">
                                <div>
                                    <span class="detail-label">Tanggal Masuk</span>
                                    <p class="detail-val" id="detailTanggalMasuk">-</p>
                                </div>
                                <div>
                                    <span class="detail-label">Tenggat Waktu</span>
                                    <p class="detail-val" id="detailTenggatWaktu">-</p>
                                </div>
                            </div>

                            <div>
                                <span class="detail-label">Metode Penyerahan</span>
                                <p class="detail-val" id="detailMetodePenyerahan">-</p>
                            </div>

                            <div>
                                <span class="detail-label">Alamat Pengiriman</span>
                                <p class="detail-val" id="detailAlamatPengiriman">-</p>
                            </div>
                        </div>
                    </div>

                    <div class="detail-card">
                        <div class="detail-card-head">
                            <span class="detail-card-title">SPESIFIKASI BAHAN &amp; BORDIR</span>
                        </div>
                        <p class="detail-note-text" id="detailCatatan">-</p>
                        <div id="detailRevisiWrap" class="detail-revisi-box is-hidden">
                            <span class="detail-label">Catatan Revisi Terakhir</span>
                            <p class="detail-note-text" id="detailCatatanRevisi">-</p>
                        </div>
                    </div>
                </div>

                <div class="detail-col-right">
                    <div class="detail-card detail-card--full-height">
                        <div class="detail-card-head">
                            <span class="detail-card-title">RINCIAN UKURAN PAKAIAN</span>
                            <span class="detail-total-label">Total: <strong id="detailTotalQtyCard">0 Pcs</strong></span>
                        </div>

                        <div id="detailItemsList" class="detail-items-list"></div>

                        <div class="tolerance-banner">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Toleransi batas potong kain: ±1.5 cm sesuai standar penjahitan CV Prasty Mandiri.</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal-footer modal-footer--between">
            <button type="button" class="btn btn-outline" id="btnDetailToEdit">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                </svg>
                <span>Edit Pesanan</span>
            </button>

            <button type="button" class="btn btn-primary js-close-modal">Tutup</button>
        </div>
    </div>
</div>
