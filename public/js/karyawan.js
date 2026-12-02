document.addEventListener('DOMContentLoaded', function () {
    const createModal = document.getElementById('modalCreateKaryawan');
    const editModal = document.getElementById('modalEditKaryawan');
    const openCreateBtn = document.getElementById('btnOpenCreateKaryawan');
    const editForm = document.getElementById('formEditKaryawan');
    const toggleStatusForm = document.getElementById('formToggleStatusKaryawan');
    const toggleStatusBtn = document.getElementById('btnToggleStatusKaryawan');
    const pageRoot = document.getElementById('karyawanPageRoot');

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

    if (openCreateBtn) {
        openCreateBtn.addEventListener('click', function () {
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
            if (event.target === modal) {
                closeModal(modal);
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeModal(createModal);
            closeModal(editModal);
        }
    });

    function fillAndOpenEditModal(dataset) {
        if (!editForm || !editModal) return;

        editForm.action = dataset.updateUrl;

        const metaUrl = document.getElementById('edit_karyawan_meta_url');
        const metaKode = document.getElementById('edit_karyawan_meta_kode');
        const metaToggle = document.getElementById('edit_karyawan_meta_toggle');
        if (metaUrl) metaUrl.value = dataset.updateUrl || '';
        if (metaKode) metaKode.value = dataset.kode || '';
        if (metaToggle) metaToggle.value = dataset.toggleUrl || '';

        const kodeInput = document.getElementById('edit_nomor_identitas');
        const namaInput = document.getElementById('edit_nama_lengkap');
        const hpInput = document.getElementById('edit_no_hp');
        const bagianSelect = document.getElementById('edit_bagian');
        const tanggalInput = document.getElementById('edit_tanggal_masuk');
        const catatanInput = document.getElementById('edit_catatan_khusus');
        const subtitleEl = document.getElementById('editModalSubtitleName');
        const statusAktif = document.getElementById('edit_status_aktif');
        const statusNonAktif = document.getElementById('edit_status_nonaktif');

        if (kodeInput) kodeInput.value = dataset.kode || '';
        if (namaInput) namaInput.value = dataset.nama || '';
        if (hpInput) hpInput.value = dataset.hp || '';
        if (bagianSelect) bagianSelect.value = dataset.bagian || 'Penjahit';
        if (tanggalInput) tanggalInput.value = dataset.tanggalRaw || '';
        if (catatanInput) catatanInput.value = dataset.catatan || '';
        if (subtitleEl) subtitleEl.textContent = dataset.nama || 'karyawan';

        if (dataset.status === 'non-aktif') {
            if (statusNonAktif) statusNonAktif.checked = true;
        } else {
            if (statusAktif) statusAktif.checked = true;
        }

        if (toggleStatusForm && toggleStatusBtn) {
            toggleStatusForm.action = dataset.toggleUrl;
            const isAktif = dataset.status === 'aktif';
            toggleStatusBtn.textContent = isAktif ? 'Nonaktifkan Karyawan' : 'Aktifkan Karyawan';
        }

        openModal(editModal);
    }

    document.querySelectorAll('.js-edit-karyawan').forEach(function (btn) {
        btn.addEventListener('click', function (event) {
            event.stopPropagation();
            const row = btn.closest('tr');
            if (row) {
                fillAndOpenEditModal(row.dataset);
            }
        });
    });

    document.querySelectorAll('.js-delete-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.stopPropagation();
            const nama = form.getAttribute('data-nama') || 'karyawan ini';
            if (!confirm('Apakah Anda yakin ingin menghapus data ' + nama + '?')) {
                event.preventDefault();
            }
        });
        form.addEventListener('click', function (event) {
            event.stopPropagation();
        });
    });

    // ===== Checkbox & Aksi Massal (Bulk Actions) =====
    const selectAllCheckbox = document.getElementById('selectAllKaryawan');
    const rowCheckboxes = Array.from(document.querySelectorAll('.js-row-checkbox'));
    const bulkForm = document.getElementById('bulkActionForm');
    const bulkCountEl = document.getElementById('bulkSelectedCount');
    const bulkActionInput = document.getElementById('bulkActionInput');
    const bulkHiddenIds = document.getElementById('bulkHiddenIds');
    const clearBulkBtn = document.getElementById('btnClearBulkSelection');

    function syncBulkToolbar() {
        const checkedBoxes = rowCheckboxes.filter(function (cb) {
            return cb.checked;
        });
        const count = checkedBoxes.length;

        if (bulkCountEl) bulkCountEl.textContent = String(count);

        if (bulkForm) {
            if (count > 0) {
                bulkForm.classList.add('is-visible');
            } else {
                bulkForm.classList.remove('is-visible');
            }
        }

        if (selectAllCheckbox) {
            selectAllCheckbox.checked = count > 0 && count === rowCheckboxes.length;
            selectAllCheckbox.indeterminate = count > 0 && count < rowCheckboxes.length;
        }
    }

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function () {
            rowCheckboxes.forEach(function (cb) {
                cb.checked = selectAllCheckbox.checked;
            });
            syncBulkToolbar();
        });
    }

    rowCheckboxes.forEach(function (cb) {
        cb.addEventListener('click', function (event) {
            event.stopPropagation();
        });
        cb.addEventListener('change', syncBulkToolbar);
    });

    if (clearBulkBtn) {
        clearBulkBtn.addEventListener('click', function () {
            rowCheckboxes.forEach(function (cb) {
                cb.checked = false;
            });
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

            if (action === 'delete') {
                const confirmed = confirm('Apakah Anda yakin ingin menghapus ' + selectedIds.length + ' karyawan yang dipilih?');
                if (!confirmed) return;
            }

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

    // ===== Interaksi Klik Baris Tabel -> Update Panel Detail =====
    const rows = document.querySelectorAll('.js-karyawan-row');

    rows.forEach(function (row) {
        row.addEventListener('click', function (event) {
            if (event.target.closest('button, a, input, form')) {
                return;
            }

            rows.forEach(function (r) {
                r.classList.remove('is-selected');
            });
            row.classList.add('is-selected');

            const d = row.dataset;
            const setText = function (id, val) {
                const el = document.getElementById(id);
                if (el) el.textContent = val;
            };

            setText('detailKodeBadge', d.kode || '-');
            setText('detailInisial', d.inisial || 'KR');
            setText('detailNama', d.nama || '-');
            setText('detailBagian', (d.bagian || '-') + ' (' + (d.subDivisi || '-') + ')');
            setText('detailHp', d.hp || '-');
            setText('detailTanggal', d.tanggalFormatted || '-');
            setText('detailCatatan', d.catatan && d.catatan.trim() !== ''
                ? d.catatan
                : 'Belum ada catatan khusus penugasan mesin untuk karyawan ini.');

            const statusBadge = document.getElementById('detailStatusBadge');
            if (statusBadge) {
                const isAktif = d.status === 'aktif';
                statusBadge.className = 'status-chip ' + (isAktif ? 'status-chip--aktif' : 'status-chip--nonaktif');
                statusBadge.innerHTML = '<span class="status-chip-dot"></span><span>' + (isAktif ? 'Aktif Bekerja' : 'Non-Aktif') + '</span>';
            }
        });
    });

    // Buka otomatis modal jika ada error validasi setelah submit
    if (pageRoot) {
        const autoModal = pageRoot.getAttribute('data-open-modal');
        if (autoModal === 'create') {
            openModal(createModal);
        } else if (autoModal === 'edit') {
            openModal(editModal);
        }
    }
});
