document.addEventListener('DOMContentLoaded', function () {
    const pageRoot = document.getElementById('produksiPageRoot');
    if (!pageRoot) return;

    const createModal = document.getElementById('modalCreateProduksi');
    const editModal = document.getElementById('modalEditProduksi');
    const openCreateBtn = document.getElementById('btnOpenCreateProduksi');
    const filterForm = document.getElementById('produksiFilterForm');
    const headerDatePicker = document.getElementById('headerDatePicker');
    const filterTanggalHidden = document.getElementById('filterTanggalHidden');

    function openModal(modal) {
        if (!modal) return;
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        const bodyEl = modal.querySelector('.modal-body');
        if (bodyEl) bodyEl.scrollTop = 0;
    }

    function closeModal(modal) {
        if (!modal) return;
        modal.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    function formatRupiah(amount) {
        return 'Rp ' + Math.round(Number(amount || 0)).toLocaleString('id-ID');
    }

    function computeStatusInfo(target, normal, lembur, forceCancelled) {
        if (forceCancelled) {
            return { label: 'Dibatalkan', cls: 'status-pill--cancelled' };
        }
        const total = normal + lembur;
        if (total === 0) {
            return { label: 'Menunggu Realisasi', cls: 'status-pill--pending' };
        }
        if (lembur > 0 || total > target) {
            return { label: 'Melebihi Target', cls: 'status-pill--exceed' };
        }
        if (normal >= target) {
            return { label: 'Tercapai', cls: 'status-pill--achieved' };
        }
        return { label: 'Kurang dari Target', cls: 'status-pill--below' };
    }

    // ===== Date Picker Header & Filter Auto-Submit =====
    if (headerDatePicker && filterForm && filterTanggalHidden) {
        headerDatePicker.addEventListener('change', function () {
            filterTanggalHidden.value = headerDatePicker.value || '';
            filterForm.submit();
        });
    }

    document.querySelectorAll('.js-auto-submit').forEach(function (selectEl) {
        selectEl.addEventListener('change', function () {
            if (filterForm) filterForm.submit();
        });
    });

    // ===== Modal Open / Close =====
    if (openCreateBtn) {
        openCreateBtn.addEventListener('click', function () {
            updateCreateLiveSummary();
            openModal(createModal);
        });
    }

    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-close-modal');
            closeModal(document.getElementById(targetId));
        });
    });

    [createModal, editModal].forEach(function (modal) {
        if (!modal) return;
        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeModal(modal);
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeModal(createModal);
            closeModal(editModal);
        }
    });

    // ===== Kalkulasi Real-Time Modal Create =====
    const createKaryawanSel = document.getElementById('create_karyawan_id');
    const createDetailSel = document.getElementById('create_detail_pesanan_id');
    const createTargetEl = document.getElementById('create_target_pcs');
    const createNormalEl = document.getElementById('create_realisasi_target_pcs');
    const createLemburEl = document.getElementById('create_pcs_tambahan_lembur');
    const createTotalEl = document.getElementById('createTotalPcs');
    const createSubEl = document.getElementById('createSummaryDetail');
    const createBadgeEl = document.getElementById('createStatusBadge');
    const createQuotaWarn = document.getElementById('createQuotaWarning');
    const createQuotaText = document.getElementById('createQuotaWarningText');

    function getSelectedSisaByBagian(detailSel, karyawanSel) {
        const detailOpt = detailSel?.options[detailSel.selectedIndex];
        const kryOpt = karyawanSel?.options[karyawanSel.selectedIndex];
        if (!detailOpt || detailOpt.value === '') return { sisa: null, bagian: null };

        const bagian = kryOpt && kryOpt.value !== '' ? kryOpt.getAttribute('data-bagian') : null;
        const rawMap = detailOpt.getAttribute('data-sisa-per-bagian');
        if (rawMap && bagian) {
            try {
                const map = JSON.parse(rawMap);
                if (Object.prototype.hasOwnProperty.call(map, bagian)) {
                    return { sisa: parseInt(map[bagian], 10) || 0, bagian: bagian };
                }
            } catch (err) {}
        }

        const totalKuota = parseInt(detailOpt.getAttribute('data-kuota-total') || '0', 10);
        return { sisa: totalKuota || null, bagian: bagian };
    }

    function updateCreateLiveSummary() {
        const target = Math.max(0, parseInt(createTargetEl?.value || '0', 10) || 0);
        const normal = Math.max(0, parseInt(createNormalEl?.value || '0', 10) || 0);
        const lembur = Math.max(0, parseInt(createLemburEl?.value || '0', 10) || 0);
        const total = normal + lembur;

        const selectedOpt = createDetailSel?.options[createDetailSel.selectedIndex];
        const tarifBonus = parseFloat(selectedOpt?.getAttribute('data-tarif-bonus') || '0') || 0;
        const quotaInfo = getSelectedSisaByBagian(createDetailSel, createKaryawanSel);

        const bonus = lembur * tarifBonus;
        const st = computeStatusInfo(target, normal, lembur, false);

        if (createTotalEl) createTotalEl.textContent = total.toLocaleString('id-ID') + ' Pcs';
        if (createSubEl) {
            const sisaLabel = quotaInfo.sisa !== null && quotaInfo.bagian
                ? ' • Sisa Kuota ' + quotaInfo.bagian + ': ' + quotaInfo.sisa.toLocaleString('id-ID') + ' Pcs'
                : '';
            createSubEl.textContent = 'Status: ' + st.label + ' • Estimasi Bonus Lembur: ' + formatRupiah(bonus) + sisaLabel;
        }
        if (createBadgeEl) {
            createBadgeEl.textContent = st.label;
            createBadgeEl.className = 'status-pill ' + st.cls;
        }

        if (createQuotaWarn && createQuotaText) {
            if (quotaInfo.sisa !== null && total > quotaInfo.sisa) {
                const divText = quotaInfo.bagian ? ' bagian ' + quotaInfo.bagian : '';
                createQuotaText.textContent = 'Peringatan: Total hasil (' + total + ' Pcs) melebihi sisa kuota' + divText + ' (' + quotaInfo.sisa + ' Pcs).';
                createQuotaWarn.classList.add('is-visible');
            } else {
                createQuotaWarn.classList.remove('is-visible');
            }
        }
    }

    [createKaryawanSel, createDetailSel, createTargetEl, createNormalEl, createLemburEl].forEach(function (el) {
        if (el) {
            el.addEventListener('input', updateCreateLiveSummary);
            el.addEventListener('change', updateCreateLiveSummary);
        }
    });

    // ===== Modal Edit & Kalkulasi Real-Time =====
    const editForm = document.getElementById('formEditProduksi');
    const editDeleteForm = document.getElementById('formDeleteFromEditModal');
    const editDeleteBtn = document.getElementById('btnDeleteFromEditModal');
    const editKodePill = document.getElementById('editKodePill');
    const editDetailSel = document.getElementById('edit_detail_pesanan_id');
    const editTargetEl = document.getElementById('edit_target_pcs');
    const editNormalEl = document.getElementById('edit_realisasi_target_pcs');
    const editLemburEl = document.getElementById('edit_pcs_tambahan_lembur');
    const editStatusSel = document.getElementById('edit_status_target');
    const editTotalEl = document.getElementById('editTotalPcs');
    const editSubEl = document.getElementById('editSummaryDetail');
    const editBonusEl = document.getElementById('editBonusRupiah');

    function updateEditLiveSummary() {
        const target = Math.max(0, parseInt(editTargetEl?.value || '0', 10) || 0);
        const normal = Math.max(0, parseInt(editNormalEl?.value || '0', 10) || 0);
        const lembur = Math.max(0, parseInt(editLemburEl?.value || '0', 10) || 0);
        const total = normal + lembur;
        const isCancelled = editStatusSel?.value === 'dibatalkan';

        const selectedOpt = editDetailSel?.options[editDetailSel.selectedIndex];
        const tarifBonus = parseFloat(selectedOpt?.getAttribute('data-tarif-bonus') || '0') || 0;
        const bonus = isCancelled ? 0 : lembur * tarifBonus;
        const st = computeStatusInfo(target, normal, lembur, isCancelled);

        if (editTotalEl) editTotalEl.textContent = total.toLocaleString('id-ID') + ' Pcs';
        if (editSubEl) {
            editSubEl.textContent = 'Status: ' + st.label + (lembur > 0 && !isCancelled ? ' (+' + lembur + ' Pcs insentif aktif)' : '');
        }
        if (editBonusEl) editBonusEl.textContent = formatRupiah(bonus);
    }

    [editDetailSel, editTargetEl, editNormalEl, editLemburEl, editStatusSel].forEach(function (el) {
        if (el) {
            el.addEventListener('input', updateEditLiveSummary);
            el.addEventListener('change', updateEditLiveSummary);
        }
    });

    function fillAndOpenEditModal(d) {
        if (!editForm || !editModal || !d) return;

        editForm.action = d.updateUrl || '#';
        if (editDeleteForm) editDeleteForm.action = d.deleteUrl || '#';
        if (editDeleteBtn) editDeleteBtn.setAttribute('data-nama', d.karyawanNama || d.kode || 'catatan ini');

        const setVal = function (id, val) {
            const el = document.getElementById(id);
            if (el) el.value = val !== undefined && val !== null ? val : '';
        };

        setVal('edit_meta_url', d.updateUrl);
        setVal('edit_meta_kode', '#' + (d.kode || 'PRD'));
        setVal('edit_meta_delete_url', d.deleteUrl);
        if (editKodePill) editKodePill.textContent = '#' + (d.kode || 'PRD');

        setVal('edit_karyawan_id', d.karyawanId);
        setVal('edit_tanggal_produksi', d.tanggal);
        setVal('edit_detail_pesanan_id', d.detailId);
        setVal('edit_target_pcs', d.targetPcs);
        setVal('edit_realisasi_target_pcs', d.normalPcs);
        setVal('edit_pcs_tambahan_lembur', d.lemburPcs);
        setVal('edit_status_target', d.status === 'dibatalkan' ? 'dibatalkan' : 'auto');
        setVal('edit_catatan', d.catatan);

        updateEditLiveSummary();
        openModal(editModal);
    }

    document.querySelectorAll('.js-edit-produksi').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const row = btn.closest('tr');
            if (row) fillAndOpenEditModal(row.dataset);
        });
    });

    if (editDeleteBtn && editDeleteForm) {
        editDeleteBtn.addEventListener('click', function () {
            const nama = editDeleteBtn.getAttribute('data-nama') || 'catatan produksi ini';
            if (confirm('Apakah Anda yakin ingin menghapus catatan produksi ' + nama + '?')) {
                editDeleteForm.submit();
            }
        });
    }

    // ===== Konfirmasi Hapus Baris =====
    document.querySelectorAll('.js-delete-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const nama = form.getAttribute('data-nama') || 'catatan ini';
            if (!confirm('Apakah Anda yakin ingin menghapus catatan produksi ' + nama + '?')) {
                event.preventDefault();
            }
        });
    });

    // ===== Checkbox & Aksi Massal =====
    const selectAllCheckbox = document.getElementById('selectAllProduksi');
    const rowCheckboxes = Array.from(document.querySelectorAll('.js-row-checkbox'));
    const bulkForm = document.getElementById('bulkActionForm');
    const bulkCountEl = document.getElementById('bulkSelectedCount');
    const bulkActionInput = document.getElementById('bulkActionInput');
    const bulkHiddenIds = document.getElementById('bulkHiddenIds');
    const clearBulkBtn = document.getElementById('btnClearBulkSelection');

    function syncBulkToolbar() {
        const checked = rowCheckboxes.filter(function (cb) { return cb.checked; });
        const count = checked.length;

        if (bulkCountEl) bulkCountEl.textContent = String(count);
        if (bulkForm) bulkForm.classList.toggle('is-visible', count > 0);
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = count > 0 && count === rowCheckboxes.length;
            selectAllCheckbox.indeterminate = count > 0 && count < rowCheckboxes.length;
        }
    }

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function () {
            rowCheckboxes.forEach(function (cb) { cb.checked = selectAllCheckbox.checked; });
            syncBulkToolbar();
        });
    }

    rowCheckboxes.forEach(function (cb) {
        cb.addEventListener('change', syncBulkToolbar);
    });

    if (clearBulkBtn) {
        clearBulkBtn.addEventListener('click', function () {
            rowCheckboxes.forEach(function (cb) { cb.checked = false; });
            syncBulkToolbar();
        });
    }

    document.querySelectorAll('.js-bulk-trigger').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const action = btn.getAttribute('data-bulk-action');
            const selectedIds = rowCheckboxes
                .filter(function (cb) { return cb.checked; })
                .map(function (cb) { return cb.value; });

            if (selectedIds.length === 0) return;

            const confirmMsg = action === 'delete'
                ? 'Apakah Anda yakin ingin menghapus ' + selectedIds.length + ' catatan produksi terpilih?'
                : 'Apakah Anda yakin ingin membatalkan ' + selectedIds.length + ' catatan produksi terpilih?';

            if (!confirm(confirmMsg)) return;

            if (bulkActionInput && bulkHiddenIds && bulkForm) {
                bulkActionInput.value = action;
                bulkHiddenIds.innerHTML = '';
                selectedIds.forEach(function (id) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'ids[]';
                    input.value = id;
                    bulkHiddenIds.appendChild(input);
                });
                bulkForm.submit();
            }
        });
    });

    // Buka otomatis modal jika validasi server gagal
    const autoModal = pageRoot.getAttribute('data-open-modal');
    if (autoModal === 'create') {
        updateCreateLiveSummary();
        openModal(createModal);
    } else if (autoModal === 'edit') {
        updateEditLiveSummary();
        openModal(editModal);
    }
});
