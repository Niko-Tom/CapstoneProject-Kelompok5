document.addEventListener('DOMContentLoaded', function () {
    // Print Slip Gaji button (slip.blade.php)
    const printBtn = document.getElementById('btnPrintSlipNow');
    if (printBtn) {
        printBtn.addEventListener('click', function () {
            window.print();
        });
    }

    // Confirm forms (Mark Paid / Delete Slip)
    document.querySelectorAll('.js-confirm-form').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const msg = form.getAttribute('data-confirm') || 'Apakah Anda yakin ingin melanjutkan?';
            if (!confirm(msg)) {
                event.preventDefault();
            }
        });
    });

    // Filter auto-submit (index.blade.php)
    document.querySelectorAll('.js-auto-submit').forEach(function (el) {
        el.addEventListener('change', function () {
            const form = el.closest('form');
            if (form) form.submit();
        });
    });

    // Modal Helper (Generate Penggajian & Atur Bobot Divisi)
    const pageRoot = document.getElementById('penggajianPageRoot');
    const generateModal = document.getElementById('modalGeneratePenggajian');
    const bobotModal = document.getElementById('modalBobotDivisi');
    const openGenerateBtn = document.getElementById('btnOpenGenerateModal');
    const openBobotBtn = document.getElementById('btnOpenBobotModal');
    const managedModals = [generateModal, bobotModal].filter(Boolean);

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
        const anyOpen = managedModals.some(function (m) {
            return m.classList.contains('is-open');
        });
        if (!anyOpen) {
            document.body.style.overflow = '';
        }
    }

    if (openGenerateBtn) {
        openGenerateBtn.addEventListener('click', function () {
            openModal(generateModal);
        });
    }

    if (openBobotBtn) {
        openBobotBtn.addEventListener('click', function () {
            openModal(bobotModal);
            syncBobotTotal();
        });
    }

    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetId = btn.getAttribute('data-close-modal');
            closeModal(targetId ? document.getElementById(targetId) : null);
        });
    });

    managedModals.forEach(function (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeModal(modal);
            }
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            managedModals.forEach(closeModal);
        }
    });

    if (pageRoot) {
        const autoOpen = pageRoot.getAttribute('data-open-modal');
        if (autoOpen === 'generate') {
            openModal(generateModal);
        } else if (autoOpen === 'bobot') {
            openModal(bobotModal);
        }
    }

    // Pintasan Periode di Modal Generate (Semua Belum Digaji / Mingguan / Bulanan)
    const periodeMulaiInput = document.getElementById('gen_periode_mulai');
    const periodeSelesaiInput = document.getElementById('gen_periode_selesai');
    const presetButtons = Array.from(document.querySelectorAll('.js-period-preset'));

    function syncActivePresetChip() {
        if (!periodeMulaiInput || !periodeSelesaiInput) return;
        const curStart = periodeMulaiInput.value;
        const curEnd = periodeSelesaiInput.value;
        presetButtons.forEach(function (chip) {
            const match = chip.getAttribute('data-start') === curStart && chip.getAttribute('data-end') === curEnd;
            chip.classList.toggle('is-active', match);
        });
    }

    presetButtons.forEach(function (chip) {
        chip.addEventListener('click', function () {
            const startVal = chip.getAttribute('data-start');
            const endVal = chip.getAttribute('data-end');
            if (periodeMulaiInput && startVal) periodeMulaiInput.value = startVal;
            if (periodeSelesaiInput && endVal) periodeSelesaiInput.value = endVal;
            syncActivePresetChip();
        });
    });

    if (periodeMulaiInput) periodeMulaiInput.addEventListener('change', syncActivePresetChip);
    if (periodeSelesaiInput) periodeSelesaiInput.addEventListener('change', syncActivePresetChip);
    syncActivePresetChip();

    // Kalkulator Real-Time Modal Pengaturan Bobot Divisi (Wajib Total 100%)
    const bobotInputs = Array.from(document.querySelectorAll('.js-bobot-input'));
    const bobotTotalBar = document.getElementById('bobotTotalBar');
    const bobotTotalValue = document.getElementById('bobotTotalValue');
    const bobotTotalStatus = document.getElementById('bobotTotalStatus');
    const btnSubmitBobot = document.getElementById('btnSubmitBobot');
    const btnResetBobotDefault = document.getElementById('btnResetBobotDefault');
    const SAMPLE_TARIF_SPK = 30000;

    function formatIdNumber(num) {
        return Math.round(num).toLocaleString('id-ID');
    }

    function formatPctNumber(num) {
        const rounded = Math.round(num * 100) / 100;
        if (Math.abs(rounded - Math.round(rounded)) < 0.001) {
            return String(Math.round(rounded));
        }
        return rounded.toFixed(2).replace(/\.?0+$/, '').replace('.', ',');
    }

    function syncBobotTotal() {
        if (bobotInputs.length === 0) return;

        let total = 0;
        let hasInvalidField = false;

        bobotInputs.forEach(function (input) {
            const raw = parseFloat(input.value);
            const val = Number.isFinite(raw) ? raw : 0;
            total += val;

            if (!Number.isFinite(raw) || raw < 1 || raw > 96) {
                hasInvalidField = true;
            }

            const bagian = input.getAttribute('data-bagian');
            const simEl = document.querySelector('.js-bobot-sim[data-sim-bagian="' + bagian + '"]');
            if (simEl) {
                const simRp = Math.max(0, SAMPLE_TARIF_SPK * (val / 100));
                simEl.textContent = 'Rp ' + formatIdNumber(simRp) + '/pcs';
            }
        });

        const totalRounded = Math.round(total * 100) / 100;
        const diff = Math.round((100 - totalRounded) * 100) / 100;
        const isExact = Math.abs(diff) <= 0.01 && !hasInvalidField;

        if (bobotTotalValue) {
            bobotTotalValue.textContent = formatPctNumber(totalRounded) + '%';
        }

        if (bobotTotalBar) {
            bobotTotalBar.classList.toggle('is-valid', isExact);
            bobotTotalBar.classList.toggle('is-invalid', !isExact);
        }

        if (bobotTotalStatus) {
            if (hasInvalidField) {
                bobotTotalStatus.textContent = 'Setiap divisi wajib bernilai 1% – 96%';
            } else if (isExact) {
                bobotTotalStatus.textContent = 'Tepat 100% • Siap disimpan';
            } else if (diff > 0) {
                bobotTotalStatus.textContent = 'Kurang ' + formatPctNumber(diff) + '% untuk mencapai 100%';
            } else {
                bobotTotalStatus.textContent = 'Melebihi 100% sebesar ' + formatPctNumber(Math.abs(diff)) + '%';
            }
        }

        if (btnSubmitBobot) {
            btnSubmitBobot.disabled = !isExact;
        }
    }

    bobotInputs.forEach(function (input) {
        input.addEventListener('input', syncBobotTotal);
    });

    if (btnResetBobotDefault) {
        btnResetBobotDefault.addEventListener('click', function () {
            bobotInputs.forEach(function (input) {
                const defVal = input.getAttribute('data-default');
                if (defVal !== null) {
                    input.value = defVal;
                }
            });
            syncBobotTotal();
        });
    }

    syncBobotTotal();

    // Bulk Action Checkbox & Toolbar
    const selectAll = document.getElementById('selectAllPenggajian');
    const rowChecks = Array.from(document.querySelectorAll('.js-row-checkbox'));
    const bulkForm = document.getElementById('bulkPenggajianForm');
    const bulkCountEl = document.getElementById('bulkSelectedCount');
    const bulkActionInput = document.getElementById('bulkPenggajianAction');
    const bulkHiddenIds = document.getElementById('bulkPenggajianHiddenIds');
    const clearBulkBtn = document.getElementById('btnClearBulkSelection');

    function syncBulkToolbar() {
        const checked = rowChecks.filter(function (cb) { return cb.checked; });
        const count = checked.length;

        if (bulkCountEl) bulkCountEl.textContent = String(count);
        if (bulkForm) bulkForm.classList.toggle('is-visible', count > 0);
        if (selectAll) {
            selectAll.checked = count > 0 && count === rowChecks.length;
            selectAll.indeterminate = count > 0 && count < rowChecks.length;
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', function () {
            rowChecks.forEach(function (cb) { cb.checked = selectAll.checked; });
            syncBulkToolbar();
        });
    }

    rowChecks.forEach(function (cb) {
        cb.addEventListener('change', syncBulkToolbar);
    });

    if (clearBulkBtn) {
        clearBulkBtn.addEventListener('click', function () {
            rowChecks.forEach(function (cb) { cb.checked = false; });
            syncBulkToolbar();
        });
    }

    document.querySelectorAll('.js-bulk-trigger').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const action = btn.getAttribute('data-bulk-action');
            const selectedIds = rowChecks
                .filter(function (cb) { return cb.checked; })
                .map(function (cb) { return cb.value; });

            if (selectedIds.length === 0) return;

            const confirmMsg = action === 'mark_paid'
                ? 'Tandai ' + selectedIds.length + ' slip gaji terpilih sebagai Sudah Dibayar?'
                : 'Hapus slip gaji berstatus Menunggu dari ' + selectedIds.length + ' item terpilih?';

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
});
