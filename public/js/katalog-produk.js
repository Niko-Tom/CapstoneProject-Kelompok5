document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('katalogPageRoot');
    const modalCreate = document.getElementById('modalCreateKatalog');
    const modalEdit = document.getElementById('modalEditKatalog');
    const modalDetail = document.getElementById('modalDetailKatalog');
    const formEdit = document.getElementById('formEditKatalog');
    const editActionInput = document.getElementById('edit_action_url');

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

    const createJenisSelect = document.getElementById('create_jenis_item');
    const createKategoriSelect = document.getElementById('create_kategori');
    const editJenisSelect = document.getElementById('edit_jenis_item');
    const editKategoriSelect = document.getElementById('edit_kategori');

    const syncKategoriOptionsByJenis = (jenisSelect, kategoriSelect, keepValue = '') => {
        if (!jenisSelect || !kategoriSelect) return;
        const selectedJenis = jenisSelect.value;
        const currentVal = keepValue || kategoriSelect.value;
        let currentStillValid = false;

        Array.from(kategoriSelect.options).forEach((opt) => {
            if (!opt.value) {
                opt.hidden = false;
                opt.disabled = false;
                return;
            }
            const optJenis = opt.getAttribute('data-jenis');
            const optStatus = opt.getAttribute('data-status') || 'aktif';
            const matchesJenis = !optJenis || optJenis === selectedJenis;
            const allowedStatus = optStatus === 'aktif' || opt.value === String(currentVal);
            const visible = matchesJenis && allowedStatus;

            opt.hidden = !visible;
            opt.disabled = !visible;

            if (visible && opt.value === String(currentVal)) {
                currentStillValid = true;
            }
        });

        if (currentStillValid) {
            kategoriSelect.value = String(currentVal);
        } else {
            kategoriSelect.value = '';
        }
    };

    createJenisSelect?.addEventListener('change', () => syncKategoriOptionsByJenis(createJenisSelect, createKategoriSelect));
    editJenisSelect?.addEventListener('change', () => syncKategoriOptionsByJenis(editJenisSelect, editKategoriSelect));

    document.getElementById('btnOpenCreateKatalog')?.addEventListener('click', () => {
        syncKategoriOptionsByJenis(createJenisSelect, createKategoriSelect);
        openModal(modalCreate);
    });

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

    // Auto-open modal on validation error
    const initialModal = root?.dataset.openModal;
    if (initialModal === 'create') {
        syncKategoriOptionsByJenis(createJenisSelect, createKategoriSelect);
        openModal(modalCreate);
    }
    if (initialModal === 'edit') {
        syncKategoriOptionsByJenis(editJenisSelect, editKategoriSelect);
        openModal(modalEdit);
    }

    // Populate Edit Modal
    document.querySelectorAll('.js-edit-katalog').forEach((btn) => {
        btn.addEventListener('click', () => {
            const tr = btn.closest('tr');
            if (!tr || !formEdit) return;

            formEdit.action = tr.dataset.updateUrl;
            if (editActionInput) editActionInput.value = tr.dataset.updateUrl;

            document.getElementById('edit_jenis_item').value = tr.dataset.jenis;
            syncKategoriOptionsByJenis(editJenisSelect, editKategoriSelect, tr.dataset.kategoriId || '');
            document.getElementById('edit_nama_produk').value = tr.dataset.nama;
            document.getElementById('edit_kode_produk').value = tr.dataset.kode;
            document.getElementById('edit_label_seri').value = tr.dataset.labelSeri;
            document.getElementById('edit_badge_unggulan').value = tr.dataset.badge;
            document.getElementById('edit_harga_mulai_dari').value = tr.dataset.harga;
            document.getElementById('edit_min_order_pcs').value = tr.dataset.minOrder;
            document.getElementById('edit_urutan_tampil').value = tr.dataset.urutan;
            document.getElementById('edit_deskripsi_spesifikasi').value = tr.dataset.deskripsi;
            document.getElementById('edit_rekomendasi_bahan').value = tr.dataset.bahan;
            document.getElementById('edit_karakteristik_fisik').value = tr.dataset.karakteristik;
            document.getElementById('edit_cocok_untuk').value = tr.dataset.cocok;
            document.getElementById('edit_opsi_kustomisasi').value = tr.dataset.kustomisasi;
            document.getElementById('edit_status_aktif').value = tr.dataset.status;
            document.getElementById('edit_tampil_publik').checked = tr.dataset.publik === '1';

            const fileInput = document.getElementById('edit_foto_produk');
            if (fileInput) fileInput.value = '';

            const preview = document.getElementById('editFotoPreview');
            if (preview) {
                if (tr.dataset.fotoUrl) {
                    preview.src = tr.dataset.fotoUrl;
                    preview.classList.remove('is-hidden');
                } else {
                    preview.src = '';
                    preview.classList.add('is-hidden');
                }
            }

            openModal(modalEdit);
        });
    });

    // Populate Detail Modal
    document.querySelectorAll('.js-view-katalog').forEach((btn) => {
        btn.addEventListener('click', () => {
            const tr = btn.closest('tr');
            if (!tr) return;

            document.getElementById('detailKodeProduk').textContent = tr.dataset.kode;
            document.getElementById('detailNamaProduk').textContent = tr.dataset.nama;
            document.getElementById('detailKategori').textContent = tr.dataset.kategori;
            document.getElementById('detailHarga').textContent = tr.dataset.hargaFormatted;
            document.getElementById('detailMinOrder').textContent = `${tr.dataset.minOrder} pcs`;
            document.getElementById('detailVisibilitas').textContent = tr.dataset.publik === '1' ? 'Publik' : 'Internal';
            document.getElementById('detailDeskripsi').textContent = tr.dataset.deskripsi || '-';
            document.getElementById('detailBahan').textContent = tr.dataset.bahan || '-';
            document.getElementById('detailKarakteristik').textContent = tr.dataset.karakteristik || '-';
            document.getElementById('detailCocok').textContent = tr.dataset.cocok || '-';
            document.getElementById('detailKustomisasi').textContent = tr.dataset.kustomisasi || '-';

            const badge = document.getElementById('detailBadge');
            if (badge) {
                if (tr.dataset.badge) {
                    badge.textContent = tr.dataset.badge;
                    badge.classList.remove('is-hidden');
                } else {
                    badge.classList.add('is-hidden');
                }
            }

            const img = document.getElementById('detailFotoImg');
            if (img) {
                if (tr.dataset.fotoUrl) {
                    img.src = tr.dataset.fotoUrl;
                    img.classList.remove('is-hidden');
                } else {
                    img.src = '';
                    img.classList.add('is-hidden');
                }
            }

            openModal(modalDetail);
        });
    });

    // Image Preview on File Select
    document.querySelectorAll('.js-image-input').forEach((input) => {
        input.addEventListener('change', (e) => {
            const file = e.target.files?.[0];
            const preview = document.getElementById(input.dataset.preview);
            if (!preview) return;
            if (file) {
                preview.src = URL.createObjectURL(file);
                preview.classList.remove('is-hidden');
            } else {
                preview.src = '';
                preview.classList.add('is-hidden');
            }
        });
    });

    // Delete Confirmation
    document.querySelectorAll('.js-delete-form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!confirm(`Hapus "${form.dataset.nama}" dari katalog?`)) {
                e.preventDefault();
            }
        });
    });

    // Bulk Selection
    const selectAll = document.getElementById('selectAllKatalog');
    const rowCheckboxes = document.querySelectorAll('.js-row-checkbox');
    const bulkForm = document.getElementById('bulkActionForm');
    const bulkCount = document.getElementById('bulkSelectedCount');
    const bulkHiddenIds = document.getElementById('bulkHiddenIds');
    const bulkActionInput = document.getElementById('bulkActionInput');

    const syncBulkBar = () => {
        const checked = Array.from(rowCheckboxes).filter((cb) => cb.checked);
        if (bulkCount) bulkCount.textContent = checked.length;
        bulkForm?.classList.toggle('is-visible', checked.length > 0);
        if (selectAll) {
            selectAll.checked = rowCheckboxes.length > 0 && checked.length === rowCheckboxes.length;
        }
    };

    selectAll?.addEventListener('change', () => {
        rowCheckboxes.forEach((cb) => (cb.checked = selectAll.checked));
        syncBulkBar();
    });

    rowCheckboxes.forEach((cb) => cb.addEventListener('change', syncBulkBar));

    document.getElementById('btnClearBulkSelection')?.addEventListener('click', () => {
        if (selectAll) selectAll.checked = false;
        rowCheckboxes.forEach((cb) => (cb.checked = false));
        syncBulkBar();
    });

    document.querySelectorAll('.js-bulk-trigger').forEach((btn) => {
        btn.addEventListener('click', () => {
            const action = btn.dataset.bulkAction;
            const ids = Array.from(rowCheckboxes).filter((cb) => cb.checked).map((cb) => cb.value);
            if (!ids.length) return;
            if (action === 'delete' && !confirm(`Hapus ${ids.length} item terpilih dari katalog?`)) return;

            bulkActionInput.value = action;
            bulkHiddenIds.innerHTML = ids.map((id) => `<input type="hidden" name="ids[]" value="${id}">`).join('');
            bulkForm.submit();
        });
    });
});
