document.addEventListener('DOMContentLoaded', function () {
    const pageRoot = document.getElementById('produksiPageRoot');
    if (!pageRoot) return;

    const createModal = document.getElementById('modalCreateProduksi');
    const editModal = document.getElementById('modalEditProduksi');
    const openCreateBtn = document.getElementById('btnOpenCreateProduksi');
    const filterForm = document.getElementById('produksiFilterForm');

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

    // ===== Progress Bar Riwayat SPK =====
    document.querySelectorAll('[data-progress-pct]').forEach(function (bar) {
        const pct = Math.max(0, Math.min(100, parseInt(bar.getAttribute('data-progress-pct') || '0', 10) || 0));
        bar.style.width = pct + '%';
    });

    // ===== Filter Dropdown Auto-Submit =====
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

    const upstreamStageMap = {
        'Bordir': 'Cutting',
        'Penjahit': 'Cutting',
        'Finishing': 'Penjahit',
        'Tukang Press': 'Finishing',
    };

    function getRealisasiMap(detailSel) {
        const detailOpt = detailSel?.options[detailSel.selectedIndex];
        if (!detailOpt || detailOpt.value === '') return null;
        const raw = detailOpt.getAttribute('data-realisasi-per-bagian');
        if (!raw) return null;
        try {
            return JSON.parse(raw);
        } catch (err) {
            return null;
        }
    }

    function getStageOrderWarning(detailSel, bagian, totalInput, subtractOwnPcs) {
        if (!bagian || totalInput <= 0) return '';
        const prevStage = upstreamStageMap[bagian];
        if (!prevStage) return '';

        const map = getRealisasiMap(detailSel);
        if (!map) return '';

        const prevDone = parseInt(map[prevStage] || '0', 10) || 0;
        const currentDone = Math.max(0, (parseInt(map[bagian] || '0', 10) || 0) - (subtractOwnPcs || 0));
        const projected = currentDone + totalInput;

        if (projected > prevDone) {
            const detailOpt = detailSel?.options[detailSel.selectedIndex];
            const namaItem = detailOpt ? (detailOpt.getAttribute('data-nama-item') || '') : '';
            const itemLabel = namaItem !== '' ? ' (' + namaItem + ')' : '';
            return 'Catatan alur produksi' + itemLabel + ': Total realisasi ' + bagian + ' (' + projected + ' Pcs) melebihi hasil tahap ' + prevStage + ' pada item ini (' + prevDone + ' Pcs). Pastikan tahap sebelumnya sudah diinput.';
        }
        return '';
    }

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
            const divText = quotaInfo.bagian ? ' bagian ' + quotaInfo.bagian : '';
            const stageWarn = getStageOrderWarning(createDetailSel, quotaInfo.bagian, total, 0);
            if (normal > target) {
                createQuotaText.textContent = 'Peringatan: Hasil normal (' + normal + ' Pcs) melebihi target harian (' + target + ' Pcs). Kelebihannya harap dicatat di kolom Hasil Ekstra / Lembur.';
                createQuotaWarn.classList.add('is-visible');
            } else if (quotaInfo.sisa !== null && target > quotaInfo.sisa) {
                createQuotaText.textContent = 'Peringatan: Target harian (' + target + ' Pcs) melebihi sisa kuota' + divText + ' (' + quotaInfo.sisa + ' Pcs).';
                createQuotaWarn.classList.add('is-visible');
            } else if (quotaInfo.sisa !== null && total > quotaInfo.sisa) {
                createQuotaText.textContent = 'Peringatan: Total hasil (' + total + ' Pcs) melebihi sisa kuota' + divText + ' (' + quotaInfo.sisa + ' Pcs).';
                createQuotaWarn.classList.add('is-visible');
            } else if (stageWarn !== '') {
                createQuotaText.textContent = stageWarn;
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
    const editKaryawanSel = document.getElementById('edit_karyawan_id');
    const editDetailSel = document.getElementById('edit_detail_pesanan_id');
    const editTargetEl = document.getElementById('edit_target_pcs');
    const editNormalEl = document.getElementById('edit_realisasi_target_pcs');
    const editLemburEl = document.getElementById('edit_pcs_tambahan_lembur');
    const editStatusSel = document.getElementById('edit_status_target');
    const editTotalEl = document.getElementById('editTotalPcs');
    const editSubEl = document.getElementById('editSummaryDetail');
    const editBonusEl = document.getElementById('editBonusRupiah');
    const editQuotaWarn = document.getElementById('editQuotaWarning');
    const editQuotaText = document.getElementById('editQuotaWarningText');
    let editOriginContext = { detailId: '', bagian: '', totalPcs: 0, status: '' };

    function updateEditLiveSummary() {
        const target = Math.max(0, parseInt(editTargetEl?.value || '0', 10) || 0);
        const normal = Math.max(0, parseInt(editNormalEl?.value || '0', 10) || 0);
        const lembur = Math.max(0, parseInt(editLemburEl?.value || '0', 10) || 0);
        const total = normal + lembur;
        const isCancelled = editStatusSel?.value === 'dibatalkan';

        const selectedOpt = editDetailSel?.options[editDetailSel.selectedIndex];
        const tarifBonus = parseFloat(selectedOpt?.getAttribute('data-tarif-bonus') || '0') || 0;
        const quotaInfo = getSelectedSisaByBagian(editDetailSel, editKaryawanSel);
        let effectiveSisa = quotaInfo.sisa;
        if (
            effectiveSisa !== null &&
            editOriginContext.status !== 'dibatalkan' &&
            String(editDetailSel?.value || '') === String(editOriginContext.detailId) &&
            quotaInfo.bagian &&
            quotaInfo.bagian === editOriginContext.bagian
        ) {
            effectiveSisa += editOriginContext.totalPcs;
        }

        const bonus = isCancelled ? 0 : lembur * tarifBonus;
        const st = computeStatusInfo(target, normal, lembur, isCancelled);

        if (editTotalEl) editTotalEl.textContent = total.toLocaleString('id-ID') + ' Pcs';
        if (editSubEl) {
            const sisaLabel = effectiveSisa !== null && quotaInfo.bagian
                ? ' • Sisa Kuota ' + quotaInfo.bagian + ': ' + effectiveSisa.toLocaleString('id-ID') + ' Pcs'
                : '';
            editSubEl.textContent = 'Status: ' + st.label + (lembur > 0 && !isCancelled ? ' (+' + lembur + ' Pcs insentif aktif)' : '') + sisaLabel;
        }
        if (editBonusEl) editBonusEl.textContent = formatRupiah(bonus);

        if (editQuotaWarn && editQuotaText) {
            const divText = quotaInfo.bagian ? ' bagian ' + quotaInfo.bagian : '';
            const sameOrig = editOriginContext.status !== 'dibatalkan' &&
                String(editDetailSel?.value || '') === String(editOriginContext.detailId) &&
                quotaInfo.bagian === editOriginContext.bagian;
            const stageWarn = !isCancelled
                ? getStageOrderWarning(editDetailSel, quotaInfo.bagian, total, sameOrig ? editOriginContext.totalPcs : 0)
                : '';

            if (!isCancelled && normal > target) {
                editQuotaText.textContent = 'Peringatan: Hasil normal (' + normal + ' Pcs) melebihi target harian (' + target + ' Pcs). Kelebihannya harap dicatat di kolom Hasil Ekstra / Lembur.';
                editQuotaWarn.classList.add('is-visible');
            } else if (!isCancelled && effectiveSisa !== null && target > effectiveSisa) {
                editQuotaText.textContent = 'Peringatan: Target harian (' + target + ' Pcs) melebihi sisa kuota' + divText + ' (' + effectiveSisa + ' Pcs).';
                editQuotaWarn.classList.add('is-visible');
            } else if (!isCancelled && effectiveSisa !== null && total > effectiveSisa) {
                editQuotaText.textContent = 'Peringatan: Total hasil (' + total + ' Pcs) melebihi sisa kuota' + divText + ' (' + effectiveSisa + ' Pcs).';
                editQuotaWarn.classList.add('is-visible');
            } else if (stageWarn !== '') {
                editQuotaText.textContent = stageWarn;
                editQuotaWarn.classList.add('is-visible');
            } else {
                editQuotaWarn.classList.remove('is-visible');
            }
        }
    }

    [editKaryawanSel, editDetailSel, editTargetEl, editNormalEl, editLemburEl, editStatusSel].forEach(function (el) {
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

        const origKryOpt = editKaryawanSel?.options[editKaryawanSel.selectedIndex];
        editOriginContext = {
            detailId: d.detailId || '',
            bagian: origKryOpt ? (origKryOpt.getAttribute('data-bagian') || '') : '',
            totalPcs: (parseInt(d.normalPcs || '0', 10) || 0) + (parseInt(d.lemburPcs || '0', 10) || 0),
            status: d.status || '',
        };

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
