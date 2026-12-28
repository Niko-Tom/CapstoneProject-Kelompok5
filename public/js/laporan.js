document.addEventListener('DOMContentLoaded', function () {
    // Tombol cetak langsung pada halaman dokumen cetak (print.blade.php)
    const triggerPrintBtn = document.getElementById('btnTriggerPrintDoc');
    if (triggerPrintBtn) {
        triggerPrintBtn.addEventListener('click', function () {
            window.print();
        });
    }

    // Auto-submit dropdown filter
    document.querySelectorAll('.js-auto-submit').forEach(function (el) {
        el.addEventListener('change', function () {
            const form = el.closest('form');
            if (form) form.submit();
        });
    });

    // Saat tanggal diubah manual, ubah mode periode menjadi 'range'
    const filterDari = document.getElementById('filterDari');
    const filterSampai = document.getElementById('filterSampai');
    const periodeMode = document.getElementById('laporanPeriodeMode');

    function setRangeMode() {
        if (periodeMode) {
            periodeMode.value = 'range';
        }
    }

    if (filterDari) filterDari.addEventListener('change', setRangeMode);
    if (filterSampai) filterSampai.addEventListener('change', setRangeMode);

    // Modal Cetak Laporan
    const printModal = document.getElementById('modalPrintLaporan');
    const openPrintBtn = document.getElementById('btnOpenPrintModal');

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

    if (openPrintBtn) {
        openPrintBtn.addEventListener('click', function () {
            openModal(printModal);
        });
    }

    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-close-modal');
            closeModal(targetId ? document.getElementById(targetId) : null);
        });
    });

    if (printModal) {
        printModal.addEventListener('click', function (event) {
            if (event.target === printModal) {
                closeModal(printModal);
            }
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeModal(printModal);
        }
    });

    // Pratinjau interaktif orientasi kertas & toggle elemen di Modal Cetak
    const orientRadios = Array.from(document.querySelectorAll('.js-paper-orient'));
    const paperCards = Array.from(document.querySelectorAll('[data-paper-card]'));
    const previewFrame = document.getElementById('previewSheetFrame');
    const previewOrientLabel = document.getElementById('previewOrientLabel');
    const previewBottomCaption = document.getElementById('previewBottomCaption');

    function syncPaperPreview() {
        const checked = orientRadios.find(function (r) { return r.checked; });
        const orient = checked ? checked.value : 'landscape';
        const isPortrait = orient === 'portrait';

        paperCards.forEach(function (card) {
            card.classList.toggle('is-selected', card.getAttribute('data-paper-card') === orient);
        });

        if (previewFrame) {
            previewFrame.classList.toggle('is-portrait', isPortrait);
            previewFrame.classList.toggle('is-landscape', !isPortrait);
        }

        const labelText = isPortrait ? 'A4 Potret' : 'A4 Lanskap';
        if (previewOrientLabel) {
            const parts = previewOrientLabel.textContent.split('•');
            const suffix = parts.length > 1 ? ' • ' + parts[1].trim() : '';
            previewOrientLabel.textContent = labelText + suffix;
        }
        if (previewBottomCaption) {
            previewBottomCaption.textContent = 'Pratinjau ' + labelText + ' • Dokumen resmi siap cetak / Simpan PDF';
        }
    }

    orientRadios.forEach(function (radio) {
        radio.addEventListener('change', syncPaperPreview);
    });

    const previewTotalRow = document.getElementById('previewTotalRow');
    const previewSignBlock = document.getElementById('previewSignBlock');
    const previewDetailCells = Array.from(document.querySelectorAll('.js-preview-detail'));

    document.querySelectorAll('.js-print-toggle').forEach(function (cb) {
        cb.addEventListener('change', function () {
            const target = cb.getAttribute('data-preview-target');
            if (target === 'total' && previewTotalRow) {
                previewTotalRow.classList.toggle('is-hidden', !cb.checked);
            } else if (target === 'ttd' && previewSignBlock) {
                previewSignBlock.classList.toggle('is-hidden', !cb.checked);
            } else if (target === 'detail') {
                previewDetailCells.forEach(function (cell) {
                    cell.classList.toggle('is-hidden', !cb.checked);
                });
            }
        });
    });

    syncPaperPreview();
});
