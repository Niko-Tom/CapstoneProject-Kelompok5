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
    const openAddToPeriodBtn = document.getElementById('btnOpenAddToPeriodModal');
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
            configureGenerateModalNewMode();
            openModal(generateModal);
            validateGeneratePeriod();
        });
    }

    if (openAddToPeriodBtn) {
        openAddToPeriodBtn.addEventListener('click', function () {
            if (openAddToPeriodBtn.disabled) return;
            const pStart = openAddToPeriodBtn.getAttribute('data-period-start') || '';
            const pEnd = openAddToPeriodBtn.getAttribute('data-period-end') || '';
            const pPayDate = openAddToPeriodBtn.getAttribute('data-period-pay-date') || '';
            const pLabel = openAddToPeriodBtn.getAttribute('data-period-label') || '';
            configureGenerateModalAppendMode(pStart, pEnd, pPayDate, pLabel);
            openModal(generateModal);
            validateGeneratePeriod();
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

    // Pintasan Periode, Mode Tambah Karyawan & Validasi Real-Time di Modal Generate
    const periodeMulaiInput = document.getElementById('gen_periode_mulai');
    const periodeSelesaiInput = document.getElementById('gen_periode_selesai');
    const tanggalPenggajianInput = document.getElementById('gen_tanggal_penggajian');
    const targetKaryawanSelect = document.getElementById('gen_karyawan_id');
    const allKaryawanOption = document.getElementById('genAllKaryawanOption');
    const modalTitleEl = document.getElementById('generatePenggajianTitle');
    const modalSubtitleEl = document.getElementById('generatePenggajianSubtitle');
    const appendPeriodBanner = document.getElementById('appendPeriodBanner');
    const appendPeriodTitle = document.getElementById('appendPeriodTitle');
    const btnSwitchToNewPeriod = document.getElementById('btnSwitchToNewPeriod');
    const presetPeriodRow = document.getElementById('presetPeriodRow');
    const generatePeriodAlert = document.getElementById('generatePeriodAlert');
    const generatePeriodAlertTitle = document.getElementById('generatePeriodAlertTitle');
    const generatePeriodAlertText = document.getElementById('generatePeriodAlertText');
    const btnUseSafePeriod = document.getElementById('btnUseSafePeriod');
    const btnSubmitGenerate = document.getElementById('btnSubmitGenerate');
    const btnSubmitGenerateLabel = document.getElementById('btnSubmitGenerateLabel');
    const formGeneratePenggajian = document.getElementById('formGeneratePenggajian');
    const presetButtons = Array.from(document.querySelectorAll('.js-period-preset'));

    let existingPeriods = [];
    let unpaidRecords = [];
    let unpaidKaryawanIds = [];
    let unpaidCount = 0;
    let defaultStart = '';
    let defaultEnd = '';
    let defaultPayDate = '';
    let unpaidEarliest = '';
    let unpaidLatest = '';
    let isAppendMode = false;

    if (generateModal) {
        try {
            existingPeriods = JSON.parse(generateModal.getAttribute('data-existing-periods') || '[]');
        } catch {
            existingPeriods = [];
        }
        try {
            unpaidRecords = JSON.parse(generateModal.getAttribute('data-unpaid-records') || '[]');
        } catch {
            unpaidRecords = [];
        }
        try {
            unpaidKaryawanIds = JSON.parse(generateModal.getAttribute('data-unpaid-karyawan-ids') || '[]').map(Number);
        } catch {
            unpaidKaryawanIds = [];
        }
        unpaidCount = parseInt(generateModal.getAttribute('data-unpaid-count') || '0', 10) || 0;
        defaultStart = generateModal.getAttribute('data-default-start') || '';
        defaultEnd = generateModal.getAttribute('data-default-end') || '';
        defaultPayDate = generateModal.getAttribute('data-default-pay-date') || '';
        unpaidEarliest = generateModal.getAttribute('data-unpaid-earliest') || '';
        unpaidLatest = generateModal.getAttribute('data-unpaid-latest') || '';
    }

    function parseIsoDate(iso) {
        if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return null;
        const parts = iso.split('-').map(Number);
        return new Date(parts[0], parts[1] - 1, parts[2]);
    }

    function toIsoDate(dateObj) {
        if (!(dateObj instanceof Date) || Number.isNaN(dateObj.getTime())) return '';
        const y = dateObj.getFullYear();
        const m = String(dateObj.getMonth() + 1).padStart(2, '0');
        const d = String(dateObj.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + d;
    }

    function addDaysIso(iso, days) {
        const dt = parseIsoDate(iso);
        if (!dt) return '';
        dt.setDate(dt.getDate() + days);
        return toIsoDate(dt);
    }

    function addOneMonthMinusOneDayIso(iso) {
        const dt = parseIsoDate(iso);
        if (!dt) return '';
        const targetMonth = dt.getMonth() + 1;
        const origDay = dt.getDate();
        const candidate = new Date(dt.getFullYear(), targetMonth, origDay);
        // Jika tanggal melewati akhir bulan tujuan (misal 31 Jan -> Mar), rapatkan ke akhir bulan tujuan
        if (candidate.getMonth() !== targetMonth % 12) {
            candidate.setDate(0);
        }
        candidate.setDate(candidate.getDate() - 1);
        return toIsoDate(candidate);
    }

    function formatIsoDateId(isoDate) {
        if (!isoDate || !/^\d{4}-\d{2}-\d{2}$/.test(isoDate)) return isoDate || '-';
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        const parts = isoDate.split('-');
        const yr = parts[0];
        const mo = months[parseInt(parts[1], 10) - 1] || parts[1];
        const dy = String(parseInt(parts[2], 10)).padStart(2, '0');
        return dy + ' ' + mo + ' ' + yr;
    }

    function formatRangeId(startIso, endIso) {
        if (!startIso || !endIso) return '-';
        if (startIso === endIso) return formatIsoDateId(startIso);
        const startFull = formatIsoDateId(startIso);
        const endFull = formatIsoDateId(endIso);
        if (startIso.slice(0, 4) === endIso.slice(0, 4)) {
            return startFull.slice(0, -5) + ' – ' + endFull;
        }
        return startFull + ' – ' + endFull;
    }

    function syncPayDateFromEndDate() {
        if (!periodeSelesaiInput || !tanggalPenggajianInput) return;
        const endVal = periodeSelesaiInput.value;
        if (!endVal) return;
        const nextDay = addDaysIso(endVal, 1);
        if (nextDay) {
            tanggalPenggajianInput.value = nextDay;
        }
    }

    function hasPartialOverlap(startStr, endStr) {
        return existingPeriods.some(function (p) {
            return p.start <= endStr && p.end >= startStr && !(p.start === startStr && p.end === endStr);
        });
    }

    function computeMatchingUnpaid(startVal, endVal, excludedKaryawanIds, onlyKaryawanId) {
        const countsByKaryawan = {};
        let totalRecords = 0;

        unpaidRecords.forEach(function (rec) {
            if (!rec || !rec.date) return;
            if (rec.date < startVal || rec.date > endVal) return;
            const kid = Number(rec.karyawan_id);
            if (Array.isArray(excludedKaryawanIds) && excludedKaryawanIds.includes(kid)) return;
            if (onlyKaryawanId !== null && kid !== onlyKaryawanId) return;
            countsByKaryawan[kid] = (countsByKaryawan[kid] || 0) + 1;
            totalRecords++;
        });

        const matchingKaryawanIds = Object.keys(countsByKaryawan).map(Number);
        return {
            totalRecords: totalRecords,
            karyawanCount: matchingKaryawanIds.length,
            countsByKaryawan: countsByKaryawan,
        };
    }

    function refreshKaryawanDropdownOptions(startVal, endVal, exactMatch) {
        if (!targetKaryawanSelect) return;

        const registeredIds = exactMatch && Array.isArray(exactMatch.karyawan_ids)
            ? exactMatch.karyawan_ids.map(Number)
            : [];

        const validRange = Boolean(startVal && endVal && endVal >= startVal);
        const rangeStats = validRange
            ? computeMatchingUnpaid(startVal, endVal, registeredIds, null)
            : { totalRecords: 0, karyawanCount: 0, countsByKaryawan: {} };

        if (allKaryawanOption) {
            if (exactMatch && rangeStats.karyawanCount > 0) {
                allKaryawanOption.textContent = '-- Tambahkan Semua ' + rangeStats.karyawanCount + ' Karyawan Belum Terdaftar (' + rangeStats.totalRecords + ' catatan) --';
            } else if (validRange && rangeStats.karyawanCount > 0) {
                allKaryawanOption.textContent = '-- Hitung Semua ' + rangeStats.karyawanCount + ' Karyawan Siap Digaji (' + rangeStats.totalRecords + ' catatan) --';
            } else {
                allKaryawanOption.textContent = '-- Hitung Semua Karyawan yang Memiliki Catatan Produksi --';
            }
        }

        Array.from(targetKaryawanSelect.options).forEach(function (opt) {
            if (!opt.value) return;
            const baseLabel = opt.getAttribute('data-base-label') || opt.textContent.trim();
            const kid = parseInt(opt.value, 10);
            const isRegistered = registeredIds.includes(kid);

            if (isRegistered) {
                opt.textContent = baseLabel + ' — Sudah terdaftar';
                opt.disabled = true;
                if (opt.selected) {
                    targetKaryawanSelect.value = '';
                }
            } else if (validRange) {
                const cnt = rangeStats.countsByKaryawan[kid] || 0;
                opt.disabled = false;
                opt.textContent = cnt > 0
                    ? baseLabel + ' — ' + cnt + ' catatan siap digaji'
                    : baseLabel + ' — 0 catatan di rentang ini';
            } else {
                opt.disabled = false;
                opt.textContent = baseLabel;
            }
        });
    }

    function setGenerateDateFieldsLocked(locked) {
        [periodeMulaiInput, periodeSelesaiInput, tanggalPenggajianInput].forEach(function (field) {
            if (!field) return;
            field.readOnly = Boolean(locked);
            field.classList.toggle('is-locked-field', Boolean(locked));
            if (locked) {
                field.setAttribute('tabindex', '-1');
                field.setAttribute('aria-readonly', 'true');
            } else {
                field.removeAttribute('tabindex');
                field.removeAttribute('aria-readonly');
            }
        });
    }

    function configureGenerateModalNewMode() {
        isAppendMode = false;
        setGenerateDateFieldsLocked(false);
        if (modalTitleEl) modalTitleEl.textContent = 'Hitung & Buat Slip Gaji Otomatis';
        if (modalSubtitleEl) modalSubtitleEl.textContent = 'Kalkulasi gaji borongan dan bonus lembur dari catatan produksi yang belum masuk slip gaji.';
        if (btnSubmitGenerateLabel) btnSubmitGenerateLabel.textContent = 'Proses & Buat Slip Gaji';
        if (appendPeriodBanner) appendPeriodBanner.classList.add('is-hidden');
        if (presetPeriodRow) presetPeriodRow.classList.remove('is-hidden');

        if (periodeMulaiInput && defaultStart) periodeMulaiInput.value = defaultStart;
        if (periodeSelesaiInput && defaultEnd) periodeSelesaiInput.value = defaultEnd;
        if (tanggalPenggajianInput) {
            tanggalPenggajianInput.value = defaultPayDate || addDaysIso(defaultEnd, 1);
        }
        if (targetKaryawanSelect) targetKaryawanSelect.value = '';

        syncActivePresetChip();
    }

    function configureGenerateModalAppendMode(startStr, endStr, payDateStr, label) {
        isAppendMode = true;
        if (modalTitleEl) modalTitleEl.textContent = 'Tambah Karyawan ke Periode ' + (label || formatRangeId(startStr, endStr));
        if (modalSubtitleEl) modalSubtitleEl.textContent = 'Lengkapi slip gaji karyawan yang belum terdaftar pada periode ini tanpa membuat periode baru.';
        if (btnSubmitGenerateLabel) btnSubmitGenerateLabel.textContent = 'Tambahkan ke Periode Ini';
        if (appendPeriodBanner) appendPeriodBanner.classList.remove('is-hidden');
        if (appendPeriodTitle) appendPeriodTitle.textContent = 'Melengkapi Periode: ' + (label || formatRangeId(startStr, endStr));
        if (presetPeriodRow) presetPeriodRow.classList.add('is-hidden');

        if (periodeMulaiInput && startStr) periodeMulaiInput.value = startStr;
        if (periodeSelesaiInput && endStr) periodeSelesaiInput.value = endStr;
        if (tanggalPenggajianInput) {
            tanggalPenggajianInput.value = payDateStr || addDaysIso(endStr, 1);
        }
        if (targetKaryawanSelect) targetKaryawanSelect.value = '';

        setGenerateDateFieldsLocked(true);
        syncActivePresetChip();
    }

    function showPeriodAlert(variant, title, text, showSafeBtn) {
        if (!generatePeriodAlert) return;
        generatePeriodAlert.classList.remove('is-hidden', 'is-warning', 'is-info', 'is-success');
        if (variant === 'warning') generatePeriodAlert.classList.add('is-warning');
        if (variant === 'info') generatePeriodAlert.classList.add('is-info');
        if (variant === 'success') generatePeriodAlert.classList.add('is-success');
        if (generatePeriodAlertTitle) generatePeriodAlertTitle.textContent = title;
        if (generatePeriodAlertText) generatePeriodAlertText.textContent = text;
        if (btnUseSafePeriod) {
            btnUseSafePeriod.classList.toggle('is-hidden', !showSafeBtn);
        }
    }

    function hidePeriodAlert() {
        if (!generatePeriodAlert) return;
        generatePeriodAlert.classList.add('is-hidden');
        generatePeriodAlert.classList.remove('is-warning', 'is-info', 'is-success');
        if (btnUseSafePeriod) btnUseSafePeriod.classList.add('is-hidden');
    }

    function setGenerateSubmitDisabled(disabled) {
        if (btnSubmitGenerate) {
            btnSubmitGenerate.disabled = Boolean(disabled);
        }
    }

    function validateGeneratePeriod() {
        if (!periodeMulaiInput || !periodeSelesaiInput || !generateModal) return true;

        const startVal = periodeMulaiInput.value;
        const endVal = periodeSelesaiInput.value;

        if (!startVal || !endVal) {
            refreshKaryawanDropdownOptions('', '', null);
            showPeriodAlert(
                'danger',
                'Rentang Tanggal Belum Lengkap',
                'Lengkapi tanggal Periode Mulai dan Periode Selesai terlebih dahulu.',
                false
            );
            setGenerateSubmitDisabled(true);
            return false;
        }

        if (endVal < startVal) {
            refreshKaryawanDropdownOptions('', '', null);
            showPeriodAlert(
                'danger',
                'Rentang Tanggal Tidak Valid',
                'Tanggal Periode Selesai tidak boleh lebih awal dari Periode Mulai.',
                defaultStart !== '' && defaultEnd !== '' && !hasPartialOverlap(defaultStart, defaultEnd)
            );
            setGenerateSubmitDisabled(true);
            return false;
        }

        const partialMatches = [];
        let exactMatch = null;
        let latestEnd = '';

        existingPeriods.forEach(function (p) {
            if (p.start <= endVal && p.end >= startVal) {
                if (p.start === startVal && p.end === endVal) {
                    exactMatch = p;
                } else {
                    partialMatches.push(p);
                    if (!latestEnd || p.end > latestEnd) {
                        latestEnd = p.end;
                    }
                }
            }
        });

        refreshKaryawanDropdownOptions(startVal, endVal, exactMatch);

        const selectedKry = targetKaryawanSelect && targetKaryawanSelect.value
            ? parseInt(targetKaryawanSelect.value, 10)
            : null;

        if (partialMatches.length > 0) {
            const labels = partialMatches.map(function (p) { return p.label; }).join(', ');
            const suggestText = latestEnd
                ? ' Pilih tanggal mulai setelah ' + formatIsoDateId(latestEnd) + ' agar tidak tumpang tindih.'
                : '';
            const safeCandidateStart = defaultStart || addDaysIso(latestEnd, 1);
            const safeCandidateEnd = defaultEnd || addDaysIso(safeCandidateStart, 6);
            const canOfferSafeBtn = safeCandidateStart !== '' && safeCandidateEnd !== ''
                && (safeCandidateStart !== startVal || safeCandidateEnd !== endVal)
                && !hasPartialOverlap(safeCandidateStart, safeCandidateEnd);

            showPeriodAlert(
                'danger',
                'Periode Tumpang Tindih (Overlap) Terdeteksi',
                'Rentang tanggal yang dipilih bertabrakan dengan periode slip yang sudah ada: ' + labels + '.' + suggestText,
                canOfferSafeBtn
            );
            setGenerateSubmitDisabled(true);
            return false;
        }

        const registeredIds = exactMatch && Array.isArray(exactMatch.karyawan_ids)
            ? exactMatch.karyawan_ids.map(Number)
            : [];

        if (exactMatch) {
            if (selectedKry !== null && registeredIds.includes(selectedKry)) {
                showPeriodAlert(
                    'danger',
                    'Slip Karyawan Sudah Ada pada Periode Ini',
                    'Karyawan terpilih sudah memiliki slip gaji pada periode ' + exactMatch.label + '. Buka Rincian Slip lalu klik Hitung Ulang Data jika ada catatan produksi susulan.',
                    false
                );
                setGenerateSubmitDisabled(true);
                return false;
            }

            const matchStats = computeMatchingUnpaid(startVal, endVal, registeredIds, selectedKry);

            if (matchStats.totalRecords === 0) {
                const msg = selectedKry !== null
                    ? 'Karyawan terpilih tidak memiliki catatan produksi belum digaji pada periode ' + exactMatch.label + '.'
                    : 'Tidak ada karyawan tambahan dengan catatan produksi belum digaji pada periode ' + exactMatch.label + '. Gunakan tombol Hitung Ulang Data di Rincian Slip untuk catatan susulan karyawan yang sudah terdaftar.';
                showPeriodAlert(
                    'warning',
                    'Tidak Ada Catatan Siap Ditambahkan',
                    msg,
                    false
                );
                setGenerateSubmitDisabled(true);
                return false;
            }

            showPeriodAlert(
                'success',
                'Siap Ditambahkan ke Periode ' + exactMatch.label,
                'Ditemukan ' + matchStats.totalRecords + ' catatan produksi dari ' + matchStats.karyawanCount + ' karyawan belum terdaftar yang siap dibuatkan slip pada periode ini.',
                false
            );
            setGenerateSubmitDisabled(false);
            return true;
        }

        if (unpaidCount <= 0) {
            showPeriodAlert(
                'warning',
                'Belum Ada Catatan Produksi Siap Digaji',
                'Seluruh catatan produksi yang selesai sudah masuk ke dalam slip gaji. Tambahkan atau selesaikan realisasi produksi baru terlebih dahulu sebelum membuat slip berikutnya.',
                false
            );
            setGenerateSubmitDisabled(true);
            return false;
        }

        const newRangeStats = computeMatchingUnpaid(startVal, endVal, [], selectedKry);
        if (newRangeStats.totalRecords === 0) {
            const rangeText = formatRangeId(startVal, endVal);
            const extraHint = unpaidEarliest && unpaidLatest && (unpaidLatest < startVal || unpaidEarliest > endVal)
                ? ' Catatan belum digaji saat ini tercatat pada rentang ' + formatRangeId(unpaidEarliest, unpaidLatest) + '.'
                : '';
            showPeriodAlert(
                'warning',
                'Belum Ada Catatan Produksi pada Rentang Ini',
                'Tidak ditemukan catatan produksi siap digaji pada rentang ' + rangeText + '.' + extraHint,
                false
            );
            setGenerateSubmitDisabled(true);
            return false;
        }

        showPeriodAlert(
            'success',
            'Siap Diproses: ' + newRangeStats.totalRecords + ' Catatan Produksi',
            'Ditemukan ' + newRangeStats.totalRecords + ' catatan produksi dari ' + newRangeStats.karyawanCount + ' karyawan pada rentang ' + formatRangeId(startVal, endVal) + '.',
            false
        );
        setGenerateSubmitDisabled(false);
        return true;
    }

    function syncActivePresetChip() {
        if (!periodeMulaiInput || !periodeSelesaiInput) return;
        const curStart = periodeMulaiInput.value;
        const curEnd = periodeSelesaiInput.value;

        const weeklyEnd = addDaysIso(curStart, 6);
        const monthlyEnd = addOneMonthMinusOneDayIso(curStart);

        presetButtons.forEach(function (chip) {
            const type = chip.getAttribute('data-preset-type');
            let match = false;
            if (type === 'weekly') {
                match = Boolean(curStart && curEnd === weeklyEnd);
            } else if (type === 'monthly') {
                match = Boolean(curStart && curEnd === monthlyEnd);
            } else if (type === 'unpaid') {
                const unpaidForward = unpaidLatest && curStart && unpaidLatest >= curStart && curEnd === unpaidLatest;
                const unpaidExact = unpaidEarliest && unpaidLatest && curStart === unpaidEarliest && curEnd === unpaidLatest;
                match = Boolean(unpaidCount > 0 && (unpaidForward || unpaidExact));
            }
            chip.classList.toggle('is-active', match);
        });
    }

    presetButtons.forEach(function (chip) {
        chip.addEventListener('click', function () {
            if (!periodeMulaiInput || !periodeSelesaiInput) return;
            const type = chip.getAttribute('data-preset-type');
            const curStart = periodeMulaiInput.value || defaultStart;

            if (type === 'weekly' && curStart) {
                // Periode Mulai tetap dipertahankan, Periode Selesai menyesuaikan (+6 hari = 7 hari)
                periodeMulaiInput.value = curStart;
                periodeSelesaiInput.value = addDaysIso(curStart, 6);
            } else if (type === 'monthly' && curStart) {
                // Periode Mulai tetap dipertahankan, Periode Selesai menyesuaikan (+1 bulan - 1 hari)
                periodeMulaiInput.value = curStart;
                periodeSelesaiInput.value = addOneMonthMinusOneDayIso(curStart);
            } else if (type === 'unpaid') {
                // Jika ada catatan >= Periode Mulai, hanya geser Periode Selesai ke tanggal catatan terbaru.
                // Jika catatan belum digaji berada di tanggal lebih lama (mencegah tanggal terbalik), pakai rentang aktual catatan belum digaji.
                if (unpaidCount > 0 && unpaidLatest && curStart && unpaidLatest >= curStart) {
                    periodeSelesaiInput.value = unpaidLatest;
                } else if (unpaidCount > 0 && unpaidEarliest && unpaidLatest) {
                    periodeMulaiInput.value = unpaidEarliest;
                    periodeSelesaiInput.value = unpaidLatest;
                }
            }

            syncPayDateFromEndDate();
            syncActivePresetChip();
            validateGeneratePeriod();
        });
    });

    if (btnSwitchToNewPeriod) {
        btnSwitchToNewPeriod.addEventListener('click', function () {
            configureGenerateModalNewMode();
            validateGeneratePeriod();
        });
    }

    if (btnUseSafePeriod) {
        btnUseSafePeriod.addEventListener('click', function () {
            if (periodeMulaiInput && defaultStart) periodeMulaiInput.value = defaultStart;
            if (periodeSelesaiInput && defaultEnd) periodeSelesaiInput.value = defaultEnd;
            syncPayDateFromEndDate();
            syncActivePresetChip();
            validateGeneratePeriod();
        });
    }

    if (periodeMulaiInput) {
        periodeMulaiInput.addEventListener('change', function () {
            syncActivePresetChip();
            validateGeneratePeriod();
        });
        periodeMulaiInput.addEventListener('input', validateGeneratePeriod);
    }

    if (periodeSelesaiInput) {
        periodeSelesaiInput.addEventListener('change', function () {
            syncPayDateFromEndDate();
            syncActivePresetChip();
            validateGeneratePeriod();
        });
        periodeSelesaiInput.addEventListener('input', function () {
            syncPayDateFromEndDate();
            validateGeneratePeriod();
        });
    }

    if (targetKaryawanSelect) {
        targetKaryawanSelect.addEventListener('change', validateGeneratePeriod);
    }

    if (formGeneratePenggajian) {
        formGeneratePenggajian.addEventListener('submit', function (event) {
            if (!validateGeneratePeriod()) {
                event.preventDefault();
            }
        });
    }

    syncActivePresetChip();
    validateGeneratePeriod();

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
