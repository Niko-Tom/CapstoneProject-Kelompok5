
document.addEventListener('DOMContentLoaded', function () {
    const root = document.getElementById('katalogPageRoot');

    if (!root) return;

    const createModal = document.getElementById('modalCreateProduk');
    const editModal = document.getElementById('modalEditProduk');

    const createForm = document.getElementById('formCreateProduk');
    const editForm = document.getElementById('formEditProduk');

    const openCreateButton = document.getElementById('btnOpenCreateProduk');

    const createFoto = document.getElementById('create_foto');
    const createPreview = document.getElementById('createFotoPreview');

    const editFoto = document.getElementById('edit_foto');
    const editPreview = document.getElementById('editFotoPreview');

    // =========================================
    // BUKA DAN TUTUP MODAL
    // =========================================

    function openModal(modal) {
        if (!modal) return;

        modal.classList.add('is-open');
        document.body.classList.add('modal-open');
    }

    function closeModal(modal) {
        if (!modal) return;

        modal.classList.remove('is-open');

        if (!document.querySelector('.modal-overlay.is-open')) {
            document.body.classList.remove('modal-open');
        }
    }

    // =========================================
    // MODAL TAMBAH PRODUK
    // =========================================

    openCreateButton?.addEventListener('click', function () {
        createForm?.reset();

        if (createPreview) {
            createPreview.src = '';
            createPreview.hidden = true;
        }

        openModal(createModal);
    });

    // =========================================
    // TUTUP MODAL
    // =========================================

    document.querySelectorAll('[data-close-modal]').forEach(button => {
        button.addEventListener('click', function () {
            closeModal(this.closest('.modal-overlay'));
        });
    });

    [createModal, editModal].forEach(modal => {
        modal?.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeModal(modal);
            }
        });
    });

    // =========================================
    // PREVIEW FOTO
    // =========================================

    function previewFoto(input, preview) {
        const file = input.files[0];

        if (!file || !preview) return;

        const allowedTypes = ['image/jpeg', 'image/png'];

        if (!allowedTypes.includes(file.type)) {
            alert('Foto harus berformat JPG, JPEG, atau PNG.');
            input.value = '';
            preview.src = '';
            preview.hidden = true;
            return;
        }

        if (file.size > 2 * 1024 * 1024) {
            alert('Ukuran foto maksimal 2 MB.');
            input.value = '';
            preview.src = '';
            preview.hidden = true;
            return;
        }

        const reader = new FileReader();

        reader.onload = function (event) {
            preview.src = event.target.result;
            preview.hidden = false;
        };

        reader.readAsDataURL(file);
    }

    createFoto?.addEventListener('change', function () {
        previewFoto(this, createPreview);
    });

    editFoto?.addEventListener('change', function () {
        previewFoto(this, editPreview);
    });

    // =========================================
    // EDIT PRODUK
    // =========================================

    function isiFormEdit(row, gunakanDataLama = false) {
        if (!row || !editForm) return;

        editForm.action = row.dataset.updateUrl;

        const produkId = editForm.querySelector('[name="_produk_id"]');

        if (produkId && !gunakanDataLama) {
    produkId.value = row.dataset.id;
}

        // Saat validasi gagal, pertahankan input lama dari Blade.
        if (!gunakanDataLama) {
            document.getElementById('edit_kode_produk').value = row.dataset.kode || '';
            document.getElementById('edit_nama_produk').value = row.dataset.nama || '';
            document.getElementById('edit_kategori').value = row.dataset.kategori || '';
            document.getElementById('edit_harga').value = row.dataset.harga || '';
            document.getElementById('edit_stok').value = row.dataset.stok || '';
            document.getElementById('edit_deskripsi').value = row.dataset.deskripsi || '';
        }

        if (editFoto) {
            editFoto.value = '';
        }

        if (editPreview) {
            if (row.dataset.fotoUrl) {
                editPreview.src = row.dataset.fotoUrl;
                editPreview.hidden = false;
            } else {
                editPreview.src = '';
                editPreview.hidden = true;
            }
        }

        openModal(editModal);
    }

    document.querySelectorAll('.js-edit-produk').forEach(button => {
        button.addEventListener('click', function () {
            const row = this.closest('tr');
            isiFormEdit(row);
        });
    });

    // =========================================
    // KONFIRMASI HAPUS
    // =========================================

    document.querySelectorAll('.js-delete-produk').forEach(form => {
        form.addEventListener('submit', function (event) {
            const nama = this.dataset.nama || 'produk ini';

            if (!confirm('Apakah kamu yakin ingin menghapus produk "' + nama + '"?')) {
                event.preventDefault();
            }
        });
    });

    // =========================================
    // BUKA MODAL KEMBALI JIKA VALIDASI GAGAL
    // =========================================

    const openModalType = root.dataset.openModal;

    if (openModalType === 'create') {
        openModal(createModal);
    }

    if (openModalType === 'edit') {
        const editId = root.dataset.editId;

        const row = document.querySelector(
            '.produk-table tbody tr[data-id="' + editId + '"]'
        );

        if (row) {
            isiFormEdit(row, true);
        } else {
            openModal(editModal);
        }
    }

    // =========================================
    // TOMBOL ESCAPE
    // =========================================

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeModal(createModal);
            closeModal(editModal);
        }
    });
});
