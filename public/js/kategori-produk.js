document.addEventListener('DOMContentLoaded', function () {
    const pageRoot = document.getElementById('kategoriPageRoot');
    if (!pageRoot) return;

    const createModal = document.getElementById('modalCreateKategori');
    const editModal = document.getElementById('modalEditKategori');
    const openCreateBtn = document.getElementById('btnOpenCreateKategori');
    const editForm = document.getElementById('formEditKategori');
    const filterForm = document.getElementById('kategoriFilterForm');
    const checkDupUrl = pageRoot.getAttribute('data-check-duplicate-url') || '';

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

    document.querySelectorAll('.js-auto-submit').forEach(function (el) {
        el.addEventListener('change', function () {
            if (filterForm) filterForm.submit();
        });
    });

    if (openCreateBtn) {
        openCreateBtn.addEventListener('click', function () {
            openModal(createModal);
        });
    }

    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            closeModal(document.getElementById(btn.getAttribute('data-close-modal')));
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

    // Isi & Buka Modal Edit Kategori
    function fillAndOpenEditModal(d) {
        if (!editForm || !editModal || !d) return;

        editForm.action = d.updateUrl || '#';
        editForm.setAttribute('data-ignore-id', d.id || '');

        const setVal = function (id, val) {
            const el = document.getElementById(id);
            if (el) el.value = val !== undefined && val !== null ? val : '';
        };

        setVal('edit_meta_action', d.updateUrl);
        setVal('edit_meta_id', d.id);
        setVal('edit_meta_kode', d.kode);

        const kodePill = document.getElementById('editKodePill');
        if (kodePill) kodePill.textContent = d.kode || 'KAT';

        setVal('edit_kode_kategori', d.kode);
        setVal('edit_nama_kategori', d.nama);
        setVal('edit_jenis_item', d.jenis);
        setVal('edit_deskripsi', d.deskripsi);
        setVal('edit_urutan_tampil', d.urutan);
        setVal('edit_status_aktif', d.status);

        const itemsCount = parseInt(d.itemsCount || '0', 10) || 0;
        const lockHint = document.getElementById('editJenisLockHint');
        if (lockHint) {
            lockHint.textContent = itemsCount > 0
                ? 'Kategori ini sedang digunakan oleh ' + itemsCount + ' item katalog sehingga jenis item tidak boleh diubah.'
                : 'Pilih apakah kategori ini untuk Produk Garment atau Material Kain.';
        }

        const editDupWarn = document.getElementById('editDupWarning');
        if (editDupWarn) editDupWarn.classList.remove('is-visible');

        openModal(editModal);
    }

    document.querySelectorAll('.js-edit-kategori').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const row = btn.closest('tr');
            if (row) fillAndOpenEditModal(row.dataset);
        });
    });

    // Konfirmasi Hapus Baris
    document.querySelectorAll('.js-delete-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const nama = form.getAttribute('data-nama') || 'kategori ini';
            if (!confirm('Apakah Anda yakin ingin menghapus kategori "' + nama + '"?')) {
                event.preventDefault();
            }
        });
    });

    // Cek Duplikasi Nama Kategori Real-Time
    function attachDuplicateChecker(inputEl, warningEl, warningTextEl, getIgnoreId) {
        if (!inputEl || !warningEl || !checkDupUrl) return;
        let timer = null;

        inputEl.addEventListener('input', function () {
            clearTimeout(timer);
            const value = inputEl.value.trim();

            if (value.length < 2) {
                warningEl.classList.remove('is-visible');
                return;
            }

            timer = setTimeout(function () {
                const params = new URLSearchParams({ nama: value });
                const ignoreId = getIgnoreId ? getIgnoreId() : '';
                if (ignoreId) params.set('ignore_id', ignoreId);

                fetch(checkDupUrl + '?' + params.toString(), {
                    headers: { 'Accept': 'application/json' }
                })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        if (data && data.duplicate) {
                            if (warningTextEl) warningTextEl.textContent = data.message;
                            warningEl.classList.add('is-visible');
                        } else {
                            warningEl.classList.remove('is-visible');
                        }
                    })
                    .catch(function () {});
            }, 300);
        });
    }

    attachDuplicateChecker(
        document.getElementById('create_nama_kategori'),
        document.getElementById('createDupWarning'),
        document.getElementById('createDupWarningText'),
        null
    );

    attachDuplicateChecker(
        document.getElementById('edit_nama_kategori'),
        document.getElementById('editDupWarning'),
        document.getElementById('editDupWarningText'),
        function () {
            return editForm ? editForm.getAttribute('data-ignore-id') : '';
        }
    );

    // Checkbox & Aksi Massal
    const selectAllCheckbox = document.getElementById('selectAllKategori');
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

            if (action === 'delete') {
                if (!confirm('Apakah Anda yakin ingin menghapus ' + selectedIds.length + ' kategori terpilih?')) {
                    return;
                }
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

    // Auto-open modal jika validasi server gagal
    const autoModal = pageRoot.getAttribute('data-open-modal');
    if (autoModal === 'create') openModal(createModal);
    if (autoModal === 'edit') openModal(editModal);
});
