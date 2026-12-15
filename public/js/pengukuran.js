document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('pengukuranPageRoot');
    const modalCreate = document.getElementById('modalCreatePengukuran');
    const modalEdit = document.getElementById('modalEditPengukuran');
    const modalImport = document.getElementById('modalImportPengukuran');
    const formEdit = document.getElementById('formEditPengukuran');
    const editActionInput = document.getElementById('edit_action_url');

    const openModal = (el) => {
        if (!el) return;
        el.classList.add('is-open');
        el.setAttribute('aria-hidden', 'false');
    };

    const closeAllModals = () => {
        [modalCreate, modalEdit, modalImport].forEach((m) => {
            if (!m) return;
            m.classList.remove('is-open');
            m.setAttribute('aria-hidden', 'true');
        });
    };

    document.getElementById('btnOpenCreatePengukuran')?.addEventListener('click', () => openModal(modalCreate));
    document.getElementById('btnOpenImportPengukuran')?.addEventListener('click', () => openModal(modalImport));
    document.getElementById('btnPrintPengukuran')?.addEventListener('click', () => window.print());

    document.querySelectorAll('.js-close-modal').forEach((btn) => {
        btn.addEventListener('click', closeAllModals);
    });

    [modalCreate, modalEdit, modalImport].forEach((overlay) => {
        overlay?.addEventListener('click', (e) => {
            if (e.target === overlay) closeAllModals();
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAllModals();
    });

    // Auto-submit filter dropdowns
    document.querySelectorAll('.js-auto-submit').forEach((select) => {
        select.addEventListener('change', () => {
            select.closest('form')?.submit();
        });
    });

    // Apply distribution progress bar widths cleanly from data-percent
    document.querySelectorAll('.js-progress-fill').forEach((bar) => {
        const pct = Math.min(100, Math.max(0, parseFloat(bar.dataset.percent || '0') || 0));
        bar.style.width = `${pct}%`;
    });

    // Live 5-parameter size estimation
    const updateSizeRecommendation = (prefix) => {
        const dada = parseFloat(document.getElementById(`${prefix}_lebar_dada`)?.value || '0') || 0;
        const pinggang = parseFloat(document.getElementById(`${prefix}_lingkar_pinggang`)?.value || '0') || 0;
        const isCustom = Boolean(document.getElementById(`${prefix}_is_custom`)?.checked);
        const output = document.getElementById(`${prefix}SizeEstimate`);
        if (!output) return;

        let size = 'S';
        if (dada === 0 && pinggang === 0) {
            size = 'M';
        } else if (dada >= 116 || pinggang >= 104) {
            size = 'XXL+';
        } else if (dada >= 108 || pinggang >= 96) {
            size = 'XL';
        } else if (dada >= 100 || pinggang >= 86) {
            size = 'L';
        } else if (dada >= 92 || pinggang >= 76) {
            size = 'M';
        }

        output.textContent = isCustom
            ? `Custom (${size} — Perlu Atensi Pola)`
            : `Size ${size} (Standar)`;
    };

    document.querySelectorAll('.js-size-calc').forEach((el) => {
        const eventName = el.type === 'checkbox' ? 'change' : 'input';
        el.addEventListener(eventName, () => updateSizeRecommendation(el.dataset.prefix));
    });
    updateSizeRecommendation('create');
    updateSizeRecommendation('edit');

    // Draft vs Lengkap submit toggle
    document.querySelectorAll('.js-submit-draf').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.dataset.target);
            if (target) target.value = 'draf';
        });
    });

    document.querySelectorAll('.js-submit-lengkap').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.dataset.target);
            if (target) target.value = 'lengkap';
        });
    });

    // Auto-open modal on validation error
    const initialModal = root?.dataset.openModal;
    if (initialModal === 'create') openModal(modalCreate);
    if (initialModal === 'edit') openModal(modalEdit);
    if (initialModal === 'import') openModal(modalImport);

    // Populate Edit Modal
    document.querySelectorAll('.js-edit-pengukuran').forEach((btn) => {
        btn.addEventListener('click', () => {
            const tr = btn.closest('tr');
            if (!tr?.dataset.measureJson || !formEdit) return;

            let data;
            try {
                data = JSON.parse(tr.dataset.measureJson);
            } catch {
                return;
            }

            formEdit.action = data.update_url;
            if (editActionInput) editActionInput.value = data.update_url;

            const badge = document.getElementById('editKodeSpkBadge');
            if (badge) badge.textContent = data.kode_pesanan || '-';

            document.getElementById('edit_detail_pesanan_id').value = String(data.detail_pesanan_id || '');
            document.getElementById('edit_nama_pemakai').value = data.nama_pemakai || '';
            document.getElementById('edit_nip_id').value = data.nip_id || '';
            document.getElementById('edit_jenis_kelamin').value = data.jenis_kelamin || 'laki_laki';
            document.getElementById('edit_lingkar_bahu').value = data.lingkar_bahu ?? '';
            document.getElementById('edit_lebar_dada').value = data.lebar_dada ?? '';
            document.getElementById('edit_lingkar_pinggang').value = data.lingkar_pinggang ?? '';
            document.getElementById('edit_panjang_badan').value = data.panjang_badan ?? '';
            document.getElementById('edit_panjang_lengan').value = data.panjang_lengan ?? '';
            document.getElementById('edit_is_custom').checked = Boolean(data.is_custom);
            document.getElementById('edit_status_fitting').value = data.status_fitting || 'lengkap';
            document.getElementById('edit_catatan_khusus').value = data.catatan_khusus || '';

            updateSizeRecommendation('edit');
            openModal(modalEdit);
        });
    });

    // CSV File Input Preview
    const importInput = document.getElementById('import_file_input');
    const importPreview = document.getElementById('importFilePreview');
    const importFileName = document.getElementById('importFileName');
    const importFileSize = document.getElementById('importFileSize');

    importInput?.addEventListener('change', () => {
        const file = importInput.files?.[0];
        if (!file) {
            importPreview?.classList.add('is-hidden');
            return;
        }

        if (importFileName) importFileName.textContent = file.name;
        if (importFileSize) importFileSize.textContent = `${Math.max(1, Math.round(file.size / 1024))} KB`;
        importPreview?.classList.remove('is-hidden');
    });

    // Delete Confirmation
    document.querySelectorAll('.js-delete-form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!confirm(`Hapus data pengukuran atas nama "${form.dataset.nama}"?`)) {
                e.preventDefault();
            }
        });
    });

    // Bulk Selection
    const selectAll = document.getElementById('selectAllPengukuran');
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
            if (action === 'delete' && !confirm(`Hapus ${ids.length} data pengukuran terpilih?`)) return;

            bulkActionInput.value = action;
            bulkHiddenIds.innerHTML = ids.map((id) => `<input type="hidden" name="ids[]" value="${id}">`).join('');
            bulkForm.submit();
        });
    });
});
