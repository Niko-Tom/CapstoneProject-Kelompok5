document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('pesananPageRoot');
    const minOrderPcs = Number(root?.dataset.minOrder || 12);

    const modalCreate = document.getElementById('modalCreatePesanan');
    const modalEdit = document.getElementById('modalEditPesanan');
    const modalDetail = document.getElementById('modalDetailPesanan');
    const formEdit = document.getElementById('formEditPesanan');
    const editActionInput = document.getElementById('edit_action_url');
    const katalogTemplate = document.getElementById('katalogProdukOptionsTemplate');

    const createItemsContainer = document.getElementById('createItemsContainer');
    const editItemsContainer = document.getElementById('editItemsContainer');

    let currentDetailOrder = null;

    const kategoriJahitList = [
        'Tailoring Standar',
        'Konveksi Reguler',
        'Heavy-Duty Safety',
        'Custom Eksklusif',
    ];

    const openModal = (el) => {
        if (!el) return;
        el.classList.add('is-open');
        el.setAttribute('aria-hidden', 'false');
    };

    const closeAllModals = () => {
        [modalCreate, modalEdit, modalDetail].forEach((m) => {
            if (!m) return;
            m.classList.remove('is-open');
            m.setAttribute('aria-hidden', 'true');
        });
    };

    document.querySelectorAll('.js-close-modal').forEach((btn) => {
        btn.addEventListener('click', closeAllModals);
    });

    [modalCreate, modalEdit, modalDetail].forEach((overlay) => {
        overlay?.addEventListener('click', (e) => {
            if (e.target === overlay) closeAllModals();
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAllModals();
    });

    const formatRupiah = (val) => {
        const num = Number(val || 0);
        return 'Rp ' + num.toLocaleString('id-ID');
    };

    // ===== Pelanggan Auto-Fill (PIC, HP, Alamat) =====
    const syncPelangganPreview = (selectEl, overwriteAddress = false) => {
        if (!selectEl) return;
        const prefix = selectEl.dataset.prefix;
        const option = selectEl.options[selectEl.selectedIndex];

        const picEl = document.getElementById(`${prefix}_pic_preview`);
        const hpEl = document.getElementById(`${prefix}_hp_preview`);
        const alamatEl = document.getElementById(`${prefix}_alamat_pengiriman`);

        if (picEl) picEl.value = option?.dataset.pic || '';
        if (hpEl) hpEl.value = option?.dataset.hp || '';

        if (alamatEl && overwriteAddress && option?.dataset.alamat) {
            alamatEl.value = option.dataset.alamat;
        }
    };

    document.querySelectorAll('.js-pelanggan-select').forEach((select) => {
        select.addEventListener('change', () => {
            syncPelangganPreview(select, select.dataset.prefix === 'create');
        });
        syncPelangganPreview(select, false);
    });

    // ===== Lead Time Estimator =====
    const updateLeadTime = (prefix) => {
        const startEl = document.getElementById(`${prefix}_tanggal_pesanan`);
        const endEl = document.getElementById(`${prefix}_deadline_produksi`);
        const outEl = document.getElementById(`${prefix}LeadTimeText`);
        if (!startEl || !endEl || !outEl) return;

        if (!startEl.value || !endEl.value) {
            outEl.textContent = '0 Hari';
            return;
        }

        const startDate = new Date(startEl.value);
        const endDate = new Date(endEl.value);
        const diffDays = Math.round((endDate - startDate) / (1000 * 60 * 60 * 24));
        outEl.textContent = diffDays >= 0 ? `${diffDays} Hari` : 'Tanggal tidak valid';
    };

    document.querySelectorAll('.js-lead-date').forEach((input) => {
        input.addEventListener('change', () => updateLeadTime(input.dataset.prefix));
    });
    updateLeadTime('create');
    updateLeadTime('edit');

    // ===== Delivery Radio Cards =====
    document.querySelectorAll('.js-delivery-radio').forEach((radio) => {
        radio.addEventListener('change', () => {
            const group = radio.closest('.delivery-grid');
            group?.querySelectorAll('.delivery-option').forEach((label) => {
                label.classList.toggle('is-selected', label.contains(radio) && radio.checked);
            });
        });
    });

    // ===== Draft vs Publish Submit Buttons =====
    document.querySelectorAll('.js-submit-draft').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.dataset.statusTarget);
            if (target) target.value = 'pending';
        });
    });

    document.querySelectorAll('.js-submit-publish').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.dataset.statusTarget);
            if (target) target.value = 'dalam_proses';
        });
    });

    // ===== Multi-Item Repeater Engine =====
    const recalcContainerTotals = (container) => {
        if (!container) return;
        const prefix = container.dataset.prefix;
        const cards = Array.from(container.querySelectorAll('.item-card'));
        let grandTotal = 0;

        cards.forEach((card, idx) => {
            // Re-index badge & input names
            const indexBadge = card.querySelector('.item-index-badge');
            if (indexBadge) indexBadge.textContent = String(idx + 1);

            card.querySelectorAll('[data-field]').forEach((input) => {
                const field = input.dataset.field;
                input.name = `items[${idx}][${field}]`;
            });

            const removeBtn = card.querySelector('.btn-remove-item');
            if (removeBtn) {
                removeBtn.classList.toggle('is-hidden', cards.length <= 1);
            }

            const metode = card.querySelector('[data-field="metode_ukur"]')?.value || 'size_matrix';
            const matrixWrap = card.querySelector('.size-matrix-wrap');
            const directWrap = card.querySelector('.direct-qty-wrap');
            const directQtyInput = card.querySelector('.js-direct-qty');
            const hiddenQtyInput = card.querySelector('[data-field="jumlah_pesanan"]');

            let subtotal = 0;
            if (metode === 'size_matrix') {
                matrixWrap?.classList.remove('is-hidden');
                directWrap?.classList.add('is-hidden');

                card.querySelectorAll('.js-size-input').forEach((sz) => {
                    subtotal += Math.max(0, parseInt(sz.value || '0', 10) || 0);
                });

                if (hiddenQtyInput) hiddenQtyInput.value = String(subtotal);
                if (directQtyInput) directQtyInput.value = String(subtotal);
            } else {
                matrixWrap?.classList.add('is-hidden');
                directWrap?.classList.remove('is-hidden');

                subtotal = Math.max(0, parseInt(directQtyInput?.value || '0', 10) || 0);
                if (hiddenQtyInput) hiddenQtyInput.value = String(subtotal);
            }

            grandTotal += subtotal;

            const subtotalBadge = card.querySelector('.item-subtotal-badge');
            const minWarn = card.querySelector('.item-min-warn');
            if (subtotalBadge) {
                subtotalBadge.textContent = `Subtotal: ${subtotal} Pcs`;
                subtotalBadge.classList.toggle('is-invalid', subtotal < minOrderPcs);
            }
            if (minWarn) {
                minWarn.classList.toggle('is-hidden', subtotal >= minOrderPcs);
            }
        });

        const grandEl = document.getElementById(`${prefix}GrandTotalQty`);
        if (grandEl) grandEl.textContent = grandTotal.toLocaleString('id-ID');

        const itemCountEl = document.getElementById(`${prefix}TotalItemCount`);
        if (itemCountEl) itemCountEl.textContent = String(cards.length);
    };

    const createItemCard = (container, data = {}) => {
        const card = document.createElement('div');
        card.className = 'item-card';

        const metode = data.metode_ukur || 'size_matrix';
        const initialQty = Number(data.jumlah_pesanan ?? 12);

        card.innerHTML = `
            <input type="hidden" data-field="id" value="${data.id ?? ''}">
            <input type="hidden" data-field="jumlah_pesanan" value="${initialQty}">

            <div class="item-card-head">
                <div class="item-card-title-wrap">
                    <span class="item-index-badge">1</span>
                    <p class="item-card-heading">Item Busana Baru</p>
                </div>
                <div class="item-card-head-right">
                    <span class="item-subtotal-badge">Subtotal: 0 Pcs</span>
                    <button type="button" class="btn-remove-item" title="Hapus item" aria-label="Hapus item">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">Produk Katalog <span class="req">*</span></label>
                    <select class="form-control js-katalog-select" data-field="katalog_produk_id" required></select>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Item Busana <span class="req">*</span></label>
                    <input type="text" class="form-control js-item-name-input" data-field="nama_item" maxlength="150" placeholder="Contoh: Kemeja PDH Pria Lengan Panjang" required>
                </div>
            </div>

            <div class="form-grid-3">
                <div class="form-group">
                    <label class="form-label">Bahan Kain</label>
                    <input type="text" class="form-control js-item-bahan-input" data-field="bahan_kain" maxlength="120" placeholder="Contoh: Taipan Tropical Navy">
                </div>
                <div class="form-group">
                    <label class="form-label">Kategori Jahit</label>
                    <select class="form-control js-kategori-jahit-select" data-field="kategori_jahit"></select>
                </div>
                <div class="form-group">
                    <label class="form-label">Metode Ukur</label>
                    <select class="form-control js-metode-ukur-select" data-field="metode_ukur">
                        <option value="size_matrix">Size Matrix (S–Custom)</option>
                        <option value="ukur_individu">Pengukuran Individu</option>
                    </select>
                </div>
            </div>

            <div class="size-matrix-wrap">
                <div class="size-matrix-head">
                    <span>Distribusi Ukuran (Pcs)</span>
                    <span>Toleransi ±1.5 cm</span>
                </div>
                <div class="size-matrix-grid">
                    <div class="size-cell">
                        <span class="size-cell-label">S</span>
                        <input type="number" min="0" class="size-cell-input js-size-input" data-field="qty_s" value="0">
                    </div>
                    <div class="size-cell">
                        <span class="size-cell-label">M</span>
                        <input type="number" min="0" class="size-cell-input js-size-input" data-field="qty_m" value="0">
                    </div>
                    <div class="size-cell">
                        <span class="size-cell-label">L</span>
                        <input type="number" min="0" class="size-cell-input js-size-input" data-field="qty_l" value="0">
                    </div>
                    <div class="size-cell">
                        <span class="size-cell-label">XL</span>
                        <input type="number" min="0" class="size-cell-input js-size-input" data-field="qty_xl" value="0">
                    </div>
                    <div class="size-cell">
                        <span class="size-cell-label">XXL</span>
                        <input type="number" min="0" class="size-cell-input js-size-input" data-field="qty_xxl" value="0">
                    </div>
                    <div class="size-cell">
                        <span class="size-cell-label">CUSTOM</span>
                        <input type="number" min="0" class="size-cell-input js-size-input" data-field="qty_custom" value="0">
                    </div>
                </div>
            </div>

            <div class="form-group direct-qty-wrap is-hidden">
                <label class="form-label">Total Kuantitas Ukur Individu (Pcs) <span class="req">*</span></label>
                <input type="number" min="${minOrderPcs}" class="form-control js-direct-qty" value="${initialQty}" placeholder="Minimal ${minOrderPcs} pcs">
            </div>

            <p class="item-min-warn is-hidden">Minimal kuantitas per item pesanan B2B adalah ${minOrderPcs} pcs (1 lusin).</p>

            <div class="form-grid-2">
                <div class="form-group">
                    <label class="form-label">Tarif Borongan Pokok (Rp / pcs) <span class="req">*</span></label>
                    <input type="number" min="0" step="500" class="form-control" data-field="tarif_borongan_pokok" placeholder="Contoh: 28000" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Tarif Bonus Lembur (Rp / pcs) <span class="req">*</span></label>
                    <input type="number" min="0" step="500" class="form-control" data-field="tarif_bonus_lembur" placeholder="Contoh: 5000" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Catatan Item <span class="hint">(Opsional)</span></label>
                <input type="text" class="form-control" data-field="catatan_item" maxlength="500" placeholder="Keterangan kancing, saku, bordir khusus item ini...">
            </div>
        `;

        // Populate select options safely
        const katalogSelect = card.querySelector('.js-katalog-select');
        if (katalogSelect && katalogTemplate) {
            katalogSelect.appendChild(katalogTemplate.content.cloneNode(true));
            if (data.katalog_produk_id) {
                katalogSelect.value = String(data.katalog_produk_id);
            }
        }

        const jahitSelect = card.querySelector('.js-kategori-jahit-select');
        if (jahitSelect) {
            kategoriJahitList.forEach((opt) => {
                const optionEl = document.createElement('option');
                optionEl.value = opt;
                optionEl.textContent = opt;
                jahitSelect.appendChild(optionEl);
            });
            jahitSelect.value = data.kategori_jahit || 'Tailoring Standar';
        }

        // Populate field values safely via DOM properties
        const nameInput = card.querySelector('.js-item-name-input');
        const headingEl = card.querySelector('.item-card-heading');
        const bahanInput = card.querySelector('.js-item-bahan-input');
        const metodeSelect = card.querySelector('.js-metode-ukur-select');

        nameInput.value = data.nama_item || '';
        headingEl.textContent = data.nama_item || 'Item Busana Baru';
        bahanInput.value = data.bahan_kain || '';
        metodeSelect.value = metode;

        card.querySelector('[data-field="qty_s"]').value = String(data.qty_s ?? 0);
        card.querySelector('[data-field="qty_m"]').value = String(data.qty_m ?? 0);
        card.querySelector('[data-field="qty_l"]').value = String(data.qty_l ?? 0);
        card.querySelector('[data-field="qty_xl"]').value = String(data.qty_xl ?? 0);
        card.querySelector('[data-field="qty_xxl"]').value = String(data.qty_xxl ?? 0);
        card.querySelector('[data-field="qty_custom"]').value = String(data.qty_custom ?? 0);
        card.querySelector('[data-field="tarif_borongan_pokok"]').value = String(data.tarif_borongan_pokok ?? 0);
        card.querySelector('[data-field="tarif_bonus_lembur"]').value = String(data.tarif_bonus_lembur ?? 0);
        card.querySelector('[data-field="catatan_item"]').value = data.catatan_item || '';

        // Events
        katalogSelect.addEventListener('change', () => {
            const opt = katalogSelect.options[katalogSelect.selectedIndex];
            if (opt?.dataset.nama && !nameInput.value.trim()) {
                nameInput.value = opt.dataset.nama;
                headingEl.textContent = opt.dataset.nama;
            }
            if (opt?.dataset.bahan && !bahanInput.value.trim()) {
                bahanInput.value = opt.dataset.bahan.split(',')[0].trim();
            }
        });

        nameInput.addEventListener('input', () => {
            headingEl.textContent = nameInput.value.trim() || 'Item Busana Baru';
        });

        metodeSelect.addEventListener('change', () => recalcContainerTotals(container));
        card.querySelectorAll('.js-size-input, .js-direct-qty').forEach((inp) => {
            inp.addEventListener('input', () => recalcContainerTotals(container));
        });

        card.querySelector('.btn-remove-item').addEventListener('click', () => {
            card.remove();
            recalcContainerTotals(container);
        });

        container.appendChild(card);
        recalcContainerTotals(container);
    };

    const initRepeater = (container, items) => {
        if (!container) return;
        container.innerHTML = '';
        if (Array.isArray(items) && items.length > 0) {
            items.forEach((item) => createItemCard(container, item));
        } else {
            createItemCard(container, { qty_m: 12, jumlah_pesanan: 12, tarif_borongan_pokok: 25000, tarif_bonus_lembur: 5000 });
        }
    };

    // Init Create Repeater (restore old items if validation failed)
    try {
        const oldCreateItems = JSON.parse(createItemsContainer?.dataset.oldItems || '[]');
        initRepeater(createItemsContainer, oldCreateItems);
    } catch {
        initRepeater(createItemsContainer, []);
    }

    // Restore Edit Repeater if validation failed
    try {
        const oldEditItems = JSON.parse(editItemsContainer?.dataset.oldItems || '[]');
        if (oldEditItems.length > 0) {
            initRepeater(editItemsContainer, oldEditItems);
        }
    } catch {
        // ignore
    }

    document.querySelectorAll('.js-add-item-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const container = document.getElementById(btn.dataset.target);
            if (container) {
                createItemCard(container, { qty_m: 12, jumlah_pesanan: 12, tarif_borongan_pokok: 25000, tarif_bonus_lembur: 5000 });
            }
        });
    });

    document.getElementById('btnOpenCreatePesanan')?.addEventListener('click', () => {
        openModal(modalCreate);
    });

    // Auto-open modal on validation error
    const initialModal = root?.dataset.openModal;
    if (initialModal === 'create') openModal(modalCreate);
    if (initialModal === 'edit') openModal(modalEdit);

    // ===== Open Edit Modal =====
    const openEditModalWithOrder = (order) => {
        if (!order || !formEdit) return;

        formEdit.action = order.update_url;
        if (editActionInput) editActionInput.value = order.update_url;

        document.getElementById('editKodeBadge').textContent = order.kode_pesanan;
        document.getElementById('editStatusHeaderText').textContent = order.status_label;
        document.getElementById('editCreatorMeta').textContent = `Pembuat: ${order.creator_name || 'Admin Produksi'}`;

        const pelangganSelect = document.getElementById('edit_pelanggan_id');
        if (pelangganSelect) {
            pelangganSelect.value = String(order.pelanggan_id || '');
            syncPelangganPreview(pelangganSelect, false);
        }

        document.getElementById('edit_tanggal_pesanan').value = order.tanggal_pesanan || '';
        document.getElementById('edit_deadline_produksi').value = order.deadline_produksi || '';
        document.getElementById('edit_status_pesanan').value = order.status_pesanan || 'pending';
        document.getElementById('edit_tahap_produksi').value = order.tahap_produksi || 'menunggu_ukur';
        document.getElementById('edit_progres_persen').value = String(order.progres_persen ?? 0);
        document.getElementById('edit_metode_penyerahan').value = order.metode_penyerahan || 'kirim_instansi';
        document.getElementById('edit_alamat_pengiriman').value = order.alamat_pengiriman || '';
        document.getElementById('edit_catatan').value = order.catatan || '';
        document.getElementById('edit_catatan_revisi').value = order.catatan_revisi || '';

        updateLeadTime('edit');
        initRepeater(editItemsContainer, order.items || []);

        openModal(modalEdit);
    };

    document.querySelectorAll('.js-edit-pesanan').forEach((btn) => {
        btn.addEventListener('click', () => {
            const tr = btn.closest('tr');
            if (!tr?.dataset.orderJson) return;
            try {
                openEditModalWithOrder(JSON.parse(tr.dataset.orderJson));
            } catch {
                // ignore malformed json
            }
        });
    });

    document.getElementById('btnCancelOrderStatus')?.addEventListener('click', () => {
        if (!confirm('Batalkan pesanan ini? Status pesanan akan diubah menjadi Dibatalkan.')) return;
        const statusSelect = document.getElementById('edit_status_pesanan');
        if (statusSelect) statusSelect.value = 'dibatalkan';
        formEdit?.submit();
    });

    // ===== Open Detail Modal =====
    const statusChipClassMap = {
        pending: 'status-chip--amber',
        dalam_proses: 'status-chip--indigo',
        selesai: 'status-chip--emerald',
        dikirim: 'status-chip--sky',
        dibatalkan: 'status-chip--crimson',
    };

    const populateDetailModal = (order) => {
        currentDetailOrder = order;

        document.getElementById('detailKodeTitle').textContent = `#${order.kode_pesanan}`;
        document.getElementById('detailStatusText').textContent = order.status_label;
        const statusChipEl = document.getElementById('detailStatusChip');
        if (statusChipEl) {
            statusChipEl.className = `status-chip ${statusChipClassMap[order.status_pesanan] || 'status-chip--slate'}`;
        }
        document.getElementById('detailInstansiSub').textContent = order.pelanggan_nama;
        document.getElementById('detailDeadlineSub').textContent = order.deadline_produksi_fmt;
        document.getElementById('detailTotalQtySub').textContent = `${Number(order.total_qty || 0).toLocaleString('id-ID')} Pcs`;

        document.getElementById('detailInstansiNama').textContent = order.pelanggan_nama;
        document.getElementById('detailPicNama').textContent = order.pelanggan_pic;
        document.getElementById('detailPicHp').textContent = order.pelanggan_hp;
        document.getElementById('detailTanggalMasuk').textContent = order.tanggal_pesanan_fmt;
        document.getElementById('detailTenggatWaktu').textContent = order.deadline_produksi_fmt;
        document.getElementById('detailMetodePenyerahan').textContent = order.metode_penyerahan_label;
        document.getElementById('detailAlamatPengiriman').textContent = order.alamat_pengiriman || '-';
        document.getElementById('detailCatatan').textContent = order.catatan || 'Tidak ada catatan spesifikasi khusus.';

        const revisiWrap = document.getElementById('detailRevisiWrap');
        if (order.catatan_revisi) {
            document.getElementById('detailCatatanRevisi').textContent = order.catatan_revisi;
            revisiWrap?.classList.remove('is-hidden');
        } else {
            revisiWrap?.classList.add('is-hidden');
        }

        // Progress Produksi 5 Divisi Real-Time
        const overallPct = Math.min(100, Math.max(0, Number(order.progres_persen || 0)));
        const overallEl = document.getElementById('detailProgresOverall');
        if (overallEl) {
            overallEl.textContent = `${overallPct}% Keseluruhan • ${order.tahap_label || ''}`;
        }

        const prodLinkEl = document.getElementById('detailProduksiLink');
        if (prodLinkEl) {
            if (order.status_pesanan === 'dibatalkan' || !order.produksi_url) {
                prodLinkEl.classList.add('is-hidden');
            } else {
                prodLinkEl.href = order.produksi_url;
                prodLinkEl.classList.remove('is-hidden');
            }
        }

        const divisiGrid = document.getElementById('detailDivisiProgressGrid');
        const divisiList = Array.isArray(order.divisi_progress) ? order.divisi_progress : [];
        if (divisiGrid) {
            divisiGrid.innerHTML = '';
            divisiList.forEach((div) => {
                const card = document.createElement('div');
                card.className = 'detail-div-card';

                const top = document.createElement('div');
                top.className = 'detail-div-top';

                const nameEl = document.createElement('span');
                nameEl.className = 'detail-div-name';
                nameEl.textContent = div.bagian || '-';

                const pctEl = document.createElement('span');
                pctEl.className = 'detail-div-pct';
                pctEl.textContent = `${Number(div.percent || 0)}%`;

                top.append(nameEl, pctEl);

                const bar = document.createElement('div');
                bar.className = 'detail-div-bar';

                const fill = document.createElement('span');
                fill.className = `detail-div-bar-fill${Number(div.percent || 0) >= 100 ? ' is-complete' : ''}`;
                fill.style.width = `${Math.min(100, Math.max(0, Number(div.percent || 0)))}%`;
                bar.appendChild(fill);

                const qtyEl = document.createElement('span');
                qtyEl.className = 'detail-div-qty';
                qtyEl.textContent = `${Number(div.done || 0).toLocaleString('id-ID')} / ${Number(div.quota || 0).toLocaleString('id-ID')} Pcs`;

                card.append(top, bar, qtyEl);
                divisiGrid.appendChild(card);
            });
        }

        // Rincian Progres per Model Pakaian (untuk pesanan multi-item)
        const itemProgWrap = document.getElementById('detailItemProgressWrap');
        const itemProgLabel = document.getElementById('detailItemProgressLabel');
        const itemProgBody = document.getElementById('detailItemProgressBody');
        const orderItems = Array.isArray(order.items) ? order.items : [];
        const stageOrder = ['Cutting', 'Bordir', 'Penjahit', 'Finishing', 'Tukang Press'];

        if (itemProgWrap && itemProgBody) {
            itemProgBody.innerHTML = '';
            if (orderItems.length > 1) {
                if (itemProgLabel) {
                    itemProgLabel.textContent = `Rincian Progres per Model Pakaian (${orderItems.length} Item):`;
                }
                orderItems.forEach((item) => {
                    const tr = document.createElement('tr');
                    const kuota = Number(item.jumlah_pesanan || 0);
                    const doneMap = item.divisi_done || {};

                    const tdName = document.createElement('td');
                    tdName.className = 'detail-item-prog-name';
                    tdName.textContent = item.nama_item || '-';
                    tr.appendChild(tdName);

                    const tdQuota = document.createElement('td');
                    tdQuota.className = 'col-num';
                    const strongQuota = document.createElement('strong');
                    strongQuota.textContent = `${kuota.toLocaleString('id-ID')} Pcs`;
                    tdQuota.appendChild(strongQuota);
                    tr.appendChild(tdQuota);

                    stageOrder.forEach((stage) => {
                        const td = document.createElement('td');
                        td.className = 'col-num';
                        const done = Number(doneMap[stage] || 0);
                        const pill = document.createElement('span');
                        pill.className = `detail-item-qty-pill${kuota > 0 && done >= kuota ? ' is-complete' : ''}`;
                        pill.textContent = `${done.toLocaleString('id-ID')}/${kuota.toLocaleString('id-ID')}`;
                        td.appendChild(pill);
                        tr.appendChild(td);
                    });

                    itemProgBody.appendChild(tr);
                });
                itemProgWrap.classList.remove('is-hidden');
            } else {
                itemProgWrap.classList.add('is-hidden');
            }
        }

        // Multi-item size breakdown tables (built safely via DOM)
        document.getElementById('detailTotalQtyCard').textContent = `${Number(order.total_qty || 0).toLocaleString('id-ID')} Pcs`;
        const itemsList = document.getElementById('detailItemsList');
        itemsList.innerHTML = '';

        (order.items || []).forEach((item, idx) => {
            const block = document.createElement('div');
            block.className = 'detail-item-block';

            const head = document.createElement('div');
            head.className = 'detail-item-head';

            const title = document.createElement('p');
            title.className = 'detail-item-name';
            title.textContent = `${idx + 1}. ${item.nama_item}`;

            const qty = document.createElement('span');
            qty.className = 'detail-item-qty';
            qty.textContent = `${Number(item.jumlah_pesanan || 0).toLocaleString('id-ID')} Pcs`;

            head.append(title, qty);
            block.appendChild(head);

            const sub = document.createElement('p');
            sub.className = 'detail-item-sub';
            const parts = [];
            if (item.bahan_kain) parts.push(`Bahan: ${item.bahan_kain}`);
            if (item.kategori_jahit) parts.push(item.kategori_jahit);
            parts.push(`Tarif Borongan: ${formatRupiah(item.tarif_borongan_pokok)}/pcs`);
            parts.push(`Bonus Lembur: ${formatRupiah(item.tarif_bonus_lembur)}/pcs`);
            sub.textContent = parts.join(' • ');
            block.appendChild(sub);

            const table = document.createElement('table');
            table.className = 'detail-size-table';
            const thead = document.createElement('thead');
            const headRow = document.createElement('tr');
            ['Ukuran', 'S', 'M', 'L', 'XL', 'XXL', 'Custom', 'Subtotal'].forEach((lbl) => {
                const th = document.createElement('th');
                th.textContent = lbl;
                headRow.appendChild(th);
            });
            thead.appendChild(headRow);

            const tbody = document.createElement('tbody');
            const bodyRow = document.createElement('tr');
            const cells = [
                'Jumlah (Pcs)',
                item.qty_s || '-',
                item.qty_m || '-',
                item.qty_l || '-',
                item.qty_xl || '-',
                item.qty_xxl || '-',
                item.qty_custom || '-',
                item.jumlah_pesanan || 0,
            ];
            cells.forEach((val) => {
                const td = document.createElement('td');
                td.textContent = String(val);
                bodyRow.appendChild(td);
            });
            tbody.appendChild(bodyRow);

            table.append(thead, tbody);
            block.appendChild(table);
            itemsList.appendChild(block);
        });

        openModal(modalDetail);
    };

    document.querySelectorAll('.js-view-pesanan').forEach((btn) => {
        btn.addEventListener('click', () => {
            const tr = btn.closest('tr');
            if (!tr?.dataset.orderJson) return;
            try {
                populateDetailModal(JSON.parse(tr.dataset.orderJson));
            } catch {
                // ignore
            }
        });
    });

    document.getElementById('btnDetailToEdit')?.addEventListener('click', () => {
        if (!currentDetailOrder) return;
        closeAllModals();
        openEditModalWithOrder(currentDetailOrder);
    });

    // ===== Delete Confirmation =====
    document.querySelectorAll('.js-delete-form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!confirm(`Hapus pesanan ${form.dataset.kode} beserta seluruh rincian itemnya?`)) {
                e.preventDefault();
            }
        });
    });

    // ===== Bulk Selection =====
    const selectAll = document.getElementById('selectAllPesanan');
    const rowCheckboxes = document.querySelectorAll('.js-row-checkbox');
    const bulkForm = document.getElementById('bulkActionForm');
    const bulkCount = document.getElementById('bulkSelectedCount');
    const bulkHiddenIds = document.getElementById('bulkHiddenIds');
    const bulkActionInput = document.getElementById('bulkActionInput');

    const syncBulkBar = () => {
        const checked = Array.from(rowCheckboxes).filter((cb) => cb.checked);
        if (bulkCount) bulkCount.textContent = String(checked.length);
        bulkForm?.classList.toggle('is-visible', checked.length > 0);
        if (selectAll) {
            selectAll.checked = rowCheckboxes.length > 0 && checked.length === rowCheckboxes.length;
        }
    };

    selectAll?.addEventListener('change', () => {
        rowCheckboxes.forEach((cb) => {
            cb.checked = selectAll.checked;
        });
        syncBulkBar();
    });

    rowCheckboxes.forEach((cb) => cb.addEventListener('change', syncBulkBar));

    document.getElementById('btnClearBulkSelection')?.addEventListener('click', () => {
        if (selectAll) selectAll.checked = false;
        rowCheckboxes.forEach((cb) => {
            cb.checked = false;
        });
        syncBulkBar();
    });

    document.querySelectorAll('.js-bulk-trigger').forEach((btn) => {
        btn.addEventListener('click', () => {
            const action = btn.dataset.bulkAction;
            const ids = Array.from(rowCheckboxes).filter((cb) => cb.checked).map((cb) => cb.value);
            if (!ids.length) return;
            if (action === 'delete' && !confirm(`Hapus ${ids.length} pesanan terpilih?`)) return;

            bulkActionInput.value = action;
            bulkHiddenIds.innerHTML = ids.map((id) => `<input type="hidden" name="ids[]" value="${id}">`).join('');
            bulkForm.submit();
        });
    });
});
