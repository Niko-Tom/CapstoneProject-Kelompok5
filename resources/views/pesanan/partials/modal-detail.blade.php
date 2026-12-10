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
            <!-- Progress Produksi 4 Tahap -->
            <section class="progress-panel">
                <div class="progress-panel-head">
                    <span class="progress-panel-label">PROGRESS PRODUKSI</span>
                    <span class="progress-panel-step" id="detailTahapCounter">Tahap 1 dari 4</span>
                </div>

                <div class="progress-steps" id="detailProgressSteps">
                    <div class="progress-step" data-step="1">
                        <span class="step-badge">1</span>
                        <div class="step-body">
                            <p class="step-title">1. Potong Kain</p>
                            <p class="step-sub" data-step-sub="1">Menunggu antrean</p>
                        </div>
                    </div>

                    <div class="progress-step" data-step="2">
                        <span class="step-badge">2</span>
                        <div class="step-body">
                            <div class="step-title-row">
                                <p class="step-title">2. Jahit Perakitan</p>
                                <span class="step-pct" id="detailProgresPct">0%</span>
                            </div>
                            <div class="step-bar">
                                <div class="step-bar-fill" id="detailProgresBar"></div>
                            </div>
                        </div>
                    </div>

                    <div class="progress-step" data-step="3">
                        <span class="step-badge">3</span>
                        <div class="step-body">
                            <p class="step-title">3. Finishing &amp; QC</p>
                            <p class="step-sub" data-step-sub="3">Menunggu antrean</p>
                        </div>
                    </div>

                    <div class="progress-step" data-step="4">
                        <span class="step-badge">4</span>
                        <div class="step-body">
                            <p class="step-title">4. Pengepakan &amp; Kirim</p>
                            <p class="step-sub" data-step-sub="4">Estimasi selesai</p>
                        </div>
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
