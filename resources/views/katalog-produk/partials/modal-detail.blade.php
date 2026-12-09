<div class="modal-overlay" id="modalDetailKatalog" aria-hidden="true">
    <div class="modal-dialog modal-dialog--lg" role="dialog" aria-modal="true" aria-labelledby="detailNamaProduk">
        <div class="modal-header">
            <div>
                <span class="detail-kode" id="detailKodeProduk">PRD-001</span>
                <h2 class="modal-title" id="detailNamaProduk">Detail Produk</h2>
            </div>
            <button type="button" class="modal-close js-close-modal" aria-label="Tutup">&times;</button>
        </div>

        <div class="modal-body">
            <div class="detail-hero">
                <img id="detailFotoImg" class="detail-photo is-hidden" alt="Foto Produk">
                <div class="detail-summary">
                    <div class="detail-badges">
                        <span class="jenis-badge jenis-badge--produk" id="detailKategori">-</span>
                        <span class="unggulan-badge is-hidden" id="detailBadge">-</span>
                        <span class="vis-badge vis-badge--publik" id="detailVisibilitas">Publik</span>
                    </div>
                    <p class="detail-price" id="detailHarga">Rp 0</p>
                    <p class="detail-min-order">Minimal pemesanan: <strong id="detailMinOrder">12 pcs</strong></p>
                </div>
            </div>

            <div class="detail-grid">
                <div class="detail-block detail-block--full">
                    <p class="detail-label">Deskripsi &amp; Spesifikasi Teknis</p>
                    <p class="detail-text" id="detailDeskripsi">-</p>
                </div>
                <div class="detail-block">
                    <p class="detail-label">Rekomendasi Bahan</p>
                    <p class="detail-text" id="detailBahan">-</p>
                </div>
                <div class="detail-block">
                    <p class="detail-label">Karakteristik Fisik</p>
                    <p class="detail-text" id="detailKarakteristik">-</p>
                </div>
                <div class="detail-block">
                    <p class="detail-label">Cocok Untuk</p>
                    <p class="detail-text" id="detailCocok">-</p>
                </div>
                <div class="detail-block">
                    <p class="detail-label">Opsi Kustomisasi</p>
                    <p class="detail-text" id="detailKustomisasi">-</p>
                </div>
            </div>
        </div>

        <div class="modal-footer">
            <button type="button" class="btn btn-outline js-close-modal">Tutup</button>
        </div>
    </div>
</div>
