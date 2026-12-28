document.addEventListener('DOMContentLoaded', function () {
    const pageRoot = document.getElementById('pelangganPageRoot');
    const createModal = document.getElementById('modalCreatePelanggan');
    const editModal = document.getElementById('modalEditPelanggan');
    const detailModal = document.getElementById('modalDetailPelanggan');
    const openCreateBtn = document.getElementById('btnOpenCreatePelanggan');
    const editForm = document.getElementById('formEditPelanggan');
    const checkDupUrl = pageRoot ? pageRoot.getAttribute('data-check-duplicate-url') : '';
    const pesananBaseUrl = pageRoot ? pageRoot.getAttribute('data-pesanan-url') : '';

    let activeDetailDataset = null;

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

    [createModal, editModal, detailModal].forEach(function (modal) {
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
            closeModal(detailModal);
        }
    });

    // ===== Isi & Buka Modal Edit =====
    function fillAndOpenEditModal(d) {
        if (!editForm || !editModal || !d) return;

        editForm.action = d.updateUrl;
        editForm.setAttribute('data-ignore-id', d.id || '');

        const setVal = function (id, val) {
            const el = document.getElementById(id);
            if (el) el.value = val || '';
        };

        setVal('edit_meta_url', d.updateUrl);
        setVal('edit_meta_id', d.id);
        setVal('edit_meta_kode', d.kode);

        const kodePill = document.getElementById('editModalKodePill');
        if (kodePill) kodePill.textContent = 'ID: ' + (d.kode || '-');

        setVal('edit_nama_instansi', d.nama);
        setVal('edit_kategori', d.kategori);
        setVal('edit_npwp', d.npwp);
        setVal('edit_wilayah', d.wilayah);
        setVal('edit_alamat', d.alamat);
        setVal('edit_nama_kontak_person', d.pic);
        setVal('edit_jabatan_pic', d.jabatan);
        setVal('edit_no_hp_wa', d.hp);
        setVal('edit_email', d.email);
        setVal('edit_estimasi_anggota', d.anggota);
        setVal('edit_catatan_khusus', d.catatan);

        const stAktif = document.getElementById('edit_status_aktif');
        const stNonAktif = document.getElementById('edit_status_nonaktif');
        if (d.status === 'non-aktif') {
            if (stNonAktif) stNonAktif.checked = true;
        } else {
            if (stAktif) stAktif.checked = true;
        }

        const editDupWarn = document.getElementById('editDuplicateWarning');
        if (editDupWarn) editDupWarn.classList.remove('is-visible');

        openModal(editModal);
    }

    // ===== Isi & Buka Modal Detail Profil =====
    function renderDetailOrders(orders) {
        const container = document.getElementById('detailOrdersContainer');
        if (!container) return;

        container.innerHTML = '';

        if (!Array.isArray(orders) || orders.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'empty-state';
            empty.textContent = 'Belum ada riwayat pesanan tercatat untuk instansi ini.';
            container.appendChild(empty);
            return;
        }

        const wrap = document.createElement('div');
        wrap.className = 'detail-orders-wrap';

        const table = document.createElement('table');
        table.className = 'detail-orders-table';

        const thead = document.createElement('thead');
        const headRow = document.createElement('tr');
        ['Kode SPK', 'Rincian Busana', 'Total Qty', 'Tenggat', 'Status'].forEach(function (label) {
            const th = document.createElement('th');
            th.textContent = label;
            headRow.appendChild(th);
        });
        thead.appendChild(headRow);
        table.appendChild(thead);

        const tbody = document.createElement('tbody');
        orders.forEach(function (ord) {
            const tr = document.createElement('tr');

            const tdKode = document.createElement('td');
            const link = document.createElement('a');
            link.className = 'detail-order-link';
            link.href = ord.url || pesananBaseUrl || '#';
            link.textContent = ord.kode || '-';
            tdKode.appendChild(link);
            tr.appendChild(tdKode);

            const tdItems = document.createElement('td');
            tdItems.textContent = ord.items || '-';
            tr.appendChild(tdItems);

            const tdQty = document.createElement('td');
            tdQty.className = 'detail-order-qty';
            tdQty.textContent = Number(ord.qty || 0).toLocaleString('id-ID') + ' Pcs';
            tr.appendChild(tdQty);

            const tdDeadline = document.createElement('td');
            tdDeadline.textContent = ord.deadline || '-';
            tr.appendChild(tdDeadline);

            const tdStatus = document.createElement('td');
            const pill = document.createElement('span');
            const statusKey = ord.status || 'pending';
            pill.className = 'detail-order-status detail-order-status--' + statusKey;
            pill.textContent = ord.status_label || statusKey;
            tdStatus.appendChild(pill);
            tr.appendChild(tdStatus);

            tbody.appendChild(tr);
        });
        table.appendChild(tbody);
        wrap.appendChild(table);
        container.appendChild(wrap);
    }

    function fillAndOpenDetailModal(d) {
        if (!detailModal || !d) return;
        activeDetailDataset = d;

        const setText = function (id, val) {
            const el = document.getElementById(id);
            if (el) el.textContent = val && String(val).trim() !== '' ? val : '-';
        };

        const totalPesanan = parseInt(d.totalPesanan || '0', 10) || 0;
        const totalProduksi = parseInt(d.totalProduksi || '0', 10) || 0;
        const estimasiAnggota = parseInt(d.anggota || '0', 10) || 0;

        setText('detailKode', d.kode);
        setText('detailKategori', d.kategori);
        setText('detailTitleNama', d.nama);
        setText('detailNamaLengkap', d.nama);
        setText('detailKategoriText', d.kategori);
        setText('detailAlamat', d.alamat);
        setText('detailWilayah', d.wilayah);
        setText('detailNpwp', d.npwp);
        setText('detailPic', d.pic);
        setText('detailJabatan', d.jabatan);
        setText('detailHp', d.hp);
        setText('detailEmail', d.email);
        setText('detailTotalPesanan', totalPesanan.toLocaleString('id-ID') + ' Pesanan');
        setText('detailTotalProduksi', totalProduksi.toLocaleString('id-ID') + ' Pcs');
        setText('detailAnggota', estimasiAnggota.toLocaleString('id-ID') + ' Orang');
        setText('detailStatusVal', d.status === 'aktif' ? 'Aktif' : 'Non-Aktif');
        setText('detailCatatan', d.catatan && d.catatan.trim() !== ''
            ? d.catatan
            : 'Belum ada catatan khusus pengiriman atau fakturisasi.');

        const viewOrdersBtn = document.getElementById('btnViewPelangganOrders');
        if (viewOrdersBtn && pesananBaseUrl) {
            viewOrdersBtn.href = pesananBaseUrl + '?q=' + encodeURIComponent(d.nama || '');
        }

        let parsedOrders = [];
        try {
            parsedOrders = d.orders ? JSON.parse(d.orders) : [];
        } catch (err) {
            parsedOrders = [];
        }
        renderDetailOrders(parsedOrders);

        openModal(detailModal);
    }

    document.querySelectorAll('.js-view-pelanggan').forEach(function (btn) {
        btn.addEventListener('click', function (event) {
            event.stopPropagation();
            const row = btn.closest('tr');
            if (row) fillAndOpenDetailModal(row.dataset);
        });
    });

    document.querySelectorAll('.js-edit-pelanggan').forEach(function (btn) {
        btn.addEventListener('click', function (event) {
            event.stopPropagation();
            const row = btn.closest('tr');
            if (row) fillAndOpenEditModal(row.dataset);
        });
    });

    const editFromDetailBtn = document.getElementById('btnEditFromDetail');
    if (editFromDetailBtn) {
        editFromDetailBtn.addEventListener('click', function () {
            closeModal(detailModal);
            if (activeDetailDataset) {
                fillAndOpenEditModal(activeDetailDataset);
            }
        });
    }

    document.querySelectorAll('.js-delete-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            event.stopPropagation();
            const nama = form.getAttribute('data-nama') || 'instansi ini';
            if (!confirm('Apakah Anda yakin ingin menghapus data ' + nama + '?')) {
                event.preventDefault();
            }
        });
    });

    // ===== Deteksi Anti-Duplikasi Instansi Secara Real-Time =====
    function attachDuplicateChecker(inputEl, warningEl, warningTextEl, getIgnoreId) {
        if (!inputEl || !warningEl || !checkDupUrl) return;
        let timer = null;

        inputEl.addEventListener('input', function () {
            clearTimeout(timer);
            const value = inputEl.value.trim();

            if (value.length < 3) {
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
        document.getElementById('create_nama_instansi'),
        document.getElementById('createDuplicateWarning'),
        document.getElementById('createDuplicateWarningText'),
        null
    );

    attachDuplicateChecker(
        document.getElementById('edit_nama_instansi'),
        document.getElementById('editDuplicateWarning'),
        document.getElementById('editDuplicateWarningText'),
        function () {
            return editForm ? editForm.getAttribute('data-ignore-id') : '';
        }
    );

    // ===== Checkbox & Aksi Massal =====
    const selectAllCheckbox = document.getElementById('selectAllPelanggan');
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
        if (bulkForm) {
            bulkForm.classList.toggle('is-visible', count > 0);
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
                if (!confirm('Apakah Anda yakin ingin menghapus ' + selectedIds.length + ' instansi yang dipilih?')) {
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

    // Terapkan persentase donut distribusi kategori mitra dari data-attribute
    const distDonut = document.getElementById('pelangganDistDonut');
    if (distDonut) {
        const dinasEnd = distDonut.getAttribute('data-dinas-end') || '0';
        const swastaEnd = distDonut.getAttribute('data-swasta-end') || '0';
        const pendidikanEnd = distDonut.getAttribute('data-pendidikan-end') || '0';
        distDonut.style.setProperty('--dinas-end', dinasEnd + '%');
        distDonut.style.setProperty('--swasta-end', swastaEnd + '%');
        distDonut.style.setProperty('--pendidikan-end', pendidikanEnd + '%');
    }

    // Buka otomatis modal jika validasi gagal
    if (pageRoot) {
        const autoModal = pageRoot.getAttribute('data-open-modal');
        if (autoModal === 'create') {
            openModal(createModal);
        } else if (autoModal === 'edit') {
            openModal(editModal);
        }
    }
});
