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
            renderBatchKaryawanList(false);
            updateCreateLiveSummary();
            checkCreatePaidPeriodWarning();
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

    // ===== Modal Create Multi-Karyawan per SPK (Batch) =====
    const createTanggalEl = document.getElementById('create_tanggal_produksi');
    const createDetailSel = document.getElementById('create_detail_pesanan_id');
    const createTotalEl = document.getElementById('createTotalPcs');
    const createSubEl = document.getElementById('createSummaryDetail');
    const createBadgeEl = document.getElementById('createStatusBadge');
    const createQuotaWarn = document.getElementById('createQuotaWarning');
    const createQuotaText = document.getElementById('createQuotaWarningText');
    const createPaidWarn = document.getElementById('createPaidPeriodWarning');
    const createPaidWarnText = document.getElementById('createPaidPeriodWarningText');
    const createProgressCard = document.getElementById('createDivisiProgressCard');
    const createProgressTitle = document.getElementById('createDivisiProgressTitle');
    const createProgressQuota = document.getElementById('createDivisiProgressQuota');
    const createProgressGrid = document.getElementById('createDivisiProgressGrid');
    const createProgressFoot = document.getElementById('createDivisiProgressFoot');
    const batchKaryawanList = document.getElementById('batchKaryawanList');
    const batchEmptyPrompt = document.getElementById('batchEmptyPrompt');
    const batchQuickActions = document.getElementById('batchQuickActions');
    const batchSelectedCountPill = document.getElementById('batchSelectedCountPill');
    const btnBatchSelectAll = document.getElementById('btnBatchSelectAll');
    const btnBatchClearAll = document.getElementById('btnBatchClearAll');
    const btnCreateSubmit = document.getElementById('btnCreateSubmitProduksi');
    const btnCreateSubmitLabel = document.getElementById('btnCreateSubmitLabel');
    const createForm = document.getElementById('formCreateProduksi');

    const OFFICIAL_DIVISIONS = ['Cutting', 'Bordir', 'Penjahit', 'Finishing', 'Tukang Press'];

    let paidPayrollPeriods = [];
    let existingRecordKeys = new Set();
    let allKaryawans = [];
    let oldBatchEntriesByKaryawan = {};

    if (createModal) {
        try {
            paidPayrollPeriods = JSON.parse(createModal.getAttribute('data-paid-periods') || '[]');
        } catch {
            paidPayrollPeriods = [];
        }
        try {
            const parsedKeys = JSON.parse(createModal.getAttribute('data-existing-record-keys') || '[]');
            if (Array.isArray(parsedKeys)) {
                existingRecordKeys = new Set(parsedKeys.map(String));
            }
        } catch {
            existingRecordKeys = new Set();
        }
        try {
            const parsedKaryawans = JSON.parse(createModal.getAttribute('data-karyawans') || '[]');
            if (Array.isArray(parsedKaryawans)) {
                allKaryawans = parsedKaryawans;
            }
        } catch {
            allKaryawans = [];
        }
        try {
            const parsedOld = JSON.parse(createModal.getAttribute('data-old-entries') || '[]');
            if (Array.isArray(parsedOld)) {
                parsedOld.forEach(function (entry) {
                    if (entry && entry.karyawan_id) {
                        oldBatchEntriesByKaryawan[String(entry.karyawan_id)] = entry;
                    }
                });
            }
        } catch {
            oldBatchEntriesByKaryawan = {};
        }
    }

    function updateDivisiBadge(selectEl, badgeEl) {
        if (!badgeEl || !selectEl) return null;
        const opt = selectEl.options[selectEl.selectedIndex];
        const bagian = opt && opt.value !== '' ? opt.getAttribute('data-bagian') : null;
        if (bagian) {
            badgeEl.textContent = 'Divisi: ' + bagian;
            badgeEl.classList.remove('is-hidden');
        } else {
            badgeEl.classList.add('is-hidden');
        }
        return bagian;
    }

    function getSisaMap(detailSel) {
        const detailOpt = detailSel?.options[detailSel.selectedIndex];
        if (!detailOpt || detailOpt.value === '') return null;
        const raw = detailOpt.getAttribute('data-sisa-per-bagian');
        if (!raw) return null;
        try {
            return JSON.parse(raw);
        } catch {
            return null;
        }
    }

    function renderDivisiProgressPanel(cardEl, titleEl, quotaEl, gridEl, footEl, detailSel, activeBagians, effectiveSisaOverride) {
        if (!cardEl || !gridEl || !detailSel) return;
        const opt = detailSel.options[detailSel.selectedIndex];
        if (!opt || opt.value === '') {
            cardEl.classList.add('is-hidden');
            return;
        }

        const activeList = Array.isArray(activeBagians)
            ? activeBagians
            : (activeBagians ? [activeBagians] : []);

        const kuota = parseInt(opt.getAttribute('data-kuota-total') || '0', 10) || 0;
        const kode = opt.getAttribute('data-kode-pesanan') || 'SPK';
        const namaItem = opt.getAttribute('data-nama-item') || 'Item';
        const realisasiMap = getRealisasiMap(detailSel) || {};

        if (titleEl) titleEl.textContent = kode + ' — ' + namaItem;
        if (quotaEl) quotaEl.textContent = 'Kuota: ' + kuota.toLocaleString('id-ID') + ' Pcs';

        gridEl.innerHTML = '';
        OFFICIAL_DIVISIONS.forEach(function (div) {
            const done = parseInt(realisasiMap[div] || '0', 10) || 0;
            const pct = kuota > 0 ? Math.min(100, Math.round((done / kuota) * 100)) : 0;

            const row = document.createElement('div');
            row.className = 'divisi-prog-row'
                + (activeList.includes(div) ? ' is-active' : '')
                + (kuota > 0 && done >= kuota ? ' is-done' : '');

            const nameEl = document.createElement('span');
            nameEl.className = 'divisi-prog-name';
            nameEl.textContent = div;

            const valEl = document.createElement('span');
            valEl.className = 'divisi-prog-val';
            valEl.textContent = done.toLocaleString('id-ID') + ' / ' + kuota.toLocaleString('id-ID') + ' Pcs';

            const barWrap = document.createElement('div');
            barWrap.className = 'divisi-prog-bar';
            const fill = document.createElement('div');
            fill.className = 'divisi-prog-fill';
            fill.style.width = pct + '%';
            barWrap.appendChild(fill);

            row.appendChild(nameEl);
            row.appendChild(valEl);
            row.appendChild(barWrap);
            gridEl.appendChild(row);
        });

        if (footEl) {
            if (activeList.length === 1) {
                const singleBagian = activeList[0];
                const doneDiv = parseInt(realisasiMap[singleBagian] || '0', 10) || 0;
                const sisaDiv = effectiveSisaOverride !== null && effectiveSisaOverride !== undefined
                    ? effectiveSisaOverride
                    : Math.max(0, kuota - doneDiv);
                const prevStage = upstreamStageMap[singleBagian];
                if (prevStage) {
                    const prevDone = parseInt(realisasiMap[prevStage] || '0', 10) || 0;
                    const readyFromPrev = Math.max(0, prevDone - doneDiv);
                    footEl.textContent = 'Sisa kuota ' + singleBagian + ': ' + sisaDiv.toLocaleString('id-ID') + ' Pcs • Bahan siap dari ' + prevStage + ': ' + readyFromPrev.toLocaleString('id-ID') + ' Pcs (' + prevDone.toLocaleString('id-ID') + '/' + kuota.toLocaleString('id-ID') + ').';
                } else {
                    footEl.textContent = 'Sisa kuota ' + singleBagian + ': ' + sisaDiv.toLocaleString('id-ID') + ' Pcs (tahap pertama produksi).';
                }
            } else if (activeList.length > 1) {
                const parts = activeList.map(function (div) {
                    const doneDiv = parseInt(realisasiMap[div] || '0', 10) || 0;
                    return div + ' (sisa ' + Math.max(0, kuota - doneDiv).toLocaleString('id-ID') + ')';
                });
                footEl.textContent = 'Divisi aktif pada batch ini: ' + parts.join(' • ') + '.';
            } else {
                footEl.textContent = 'Centang satu atau lebih karyawan di bawah ini sesuai divisi yang memiliki sisa kuota.';
            }
        }

        cardEl.classList.remove('is-hidden');
    }

    function checkCreatePaidPeriodWarning() {
        if (!createPaidWarn || !createPaidWarnText || !createTanggalEl) return;
        const val = createTanggalEl.value;
        if (!val || !Array.isArray(paidPayrollPeriods) || paidPayrollPeriods.length === 0) {
            createPaidWarn.classList.remove('is-visible');
            return;
        }

        const matched = paidPayrollPeriods.find(function (p) {
            return p.start <= val && val <= p.end;
        });

        if (matched) {
            createPaidWarnText.textContent = 'Perhatian: Tanggal produksi ini jatuh pada periode penggajian ' + matched.label + ' yang sudah berstatus Sudah Dibayar. Catatan baru pada tanggal tersebut tidak dapat ditambahkan ke slip yang sudah dibayar.';
            createPaidWarn.classList.add('is-visible');
        } else {
            createPaidWarn.classList.remove('is-visible');
        }
    }

    if (createTanggalEl) {
        createTanggalEl.addEventListener('change', function () {
            checkCreatePaidPeriodWarning();
            renderBatchKaryawanList(true);
            updateCreateLiveSummary();
        });
        createTanggalEl.addEventListener('input', checkCreatePaidPeriodWarning);
        checkCreatePaidPeriodWarning();
    }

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

    function collectCurrentBatchState() {
        const state = {};
        if (!batchKaryawanList) return state;
        batchKaryawanList.querySelectorAll('.batch-emp-card').forEach(function (card) {
            const kid = card.getAttribute('data-karyawan-id');
            const cb = card.querySelector('.batch-emp-check');
            if (!kid || !cb || !cb.checked) return;
            state[kid] = {
                target_pcs: card.querySelector('.js-batch-target')?.value || '20',
                realisasi_target_pcs: card.querySelector('.js-batch-normal')?.value || '0',
                pcs_tambahan_lembur: card.querySelector('.js-batch-lembur')?.value || '0',
                catatan: card.querySelector('.js-batch-note')?.value || '',
            };
        });
        return state;
    }

    function setCardCheckedState(card, checked) {
        const cb = card.querySelector('.batch-emp-check');
        if (cb && cb.disabled) return;
        if (cb) cb.checked = checked;
        card.classList.toggle('is-checked', checked);
        card.querySelectorAll('.js-batch-input').forEach(function (inp) {
            inp.disabled = !checked;
        });
    }

    function renderBatchKaryawanList(preserveCurrentValues) {
        if (!batchKaryawanList || !batchEmptyPrompt || !createDetailSel) return;

        const detailId = createDetailSel.value;
        const tanggal = createTanggalEl?.value || '';
        const sisaMap = getSisaMap(createDetailSel);

        if (!detailId || !sisaMap) {
            batchKaryawanList.innerHTML = '';
            batchKaryawanList.classList.add('is-hidden');
            batchEmptyPrompt.classList.remove('is-hidden');
            batchEmptyPrompt.innerHTML = 'Pilih <strong>SPK / Model Pakaian Aktif</strong> di atas terlebih dahulu untuk menampilkan karyawan dengan sisa kuota produksi.';
            if (batchQuickActions) batchQuickActions.classList.add('is-hidden');
            return;
        }

        const savedState = preserveCurrentValues ? collectCurrentBatchState() : oldBatchEntriesByKaryawan;

        const eligibleKaryawans = allKaryawans.filter(function (k) {
            const sisa = parseInt(sisaMap[k.bagian] || '0', 10) || 0;
            return sisa > 0;
        });

        batchKaryawanList.innerHTML = '';

        if (eligibleKaryawans.length === 0) {
            batchKaryawanList.classList.add('is-hidden');
            batchEmptyPrompt.classList.remove('is-hidden');
            batchEmptyPrompt.textContent = 'Seluruh 5 divisi pada item SPK ini sudah mencapai 100% kuota. Tidak ada sisa kuota yang perlu dicatat.';
            if (batchQuickActions) batchQuickActions.classList.add('is-hidden');
            return;
        }

        batchEmptyPrompt.classList.add('is-hidden');
        batchKaryawanList.classList.remove('is-hidden');

        let availableCount = 0;

        eligibleKaryawans.forEach(function (k, idx) {
            const sisaDiv = parseInt(sisaMap[k.bagian] || '0', 10) || 0;
            const dupKey = String(k.id) + '|' + String(detailId) + '|' + String(tanggal);
            const isRecorded = Boolean(tanggal && existingRecordKeys.has(dupKey));
            if (!isRecorded) availableCount++;

            const prevEntry = !isRecorded ? savedState[String(k.id)] : null;
            const isChecked = Boolean(prevEntry);
            const defaultTarget = prevEntry ? String(prevEntry.target_pcs ?? Math.min(20, sisaDiv)) : String(Math.max(1, Math.min(20, sisaDiv)));
            const defaultNormal = prevEntry ? String(prevEntry.realisasi_target_pcs ?? 0) : '0';
            const defaultLembur = prevEntry ? String(prevEntry.pcs_tambahan_lembur ?? 0) : '0';
            const defaultNote = prevEntry ? String(prevEntry.catatan ?? '') : '';

            const card = document.createElement('div');
            card.className = 'batch-emp-card' + (isRecorded ? ' is-recorded' : '') + (isChecked ? ' is-checked' : '');
            card.setAttribute('data-karyawan-id', String(k.id));
            card.setAttribute('data-karyawan-nama', k.nama_lengkap);
            card.setAttribute('data-bagian', k.bagian);

            // Header baris karyawan
            const head = document.createElement('label');
            head.className = 'batch-emp-head';

            const left = document.createElement('div');
            left.className = 'batch-emp-left';

            const cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.className = 'batch-emp-check';
            cb.checked = isChecked;
            cb.disabled = isRecorded;

            const avatar = document.createElement('div');
            avatar.className = 'batch-emp-avatar';
            avatar.textContent = k.inisial || 'KR';

            const info = document.createElement('div');
            info.className = 'batch-emp-info';
            const nameP = document.createElement('p');
            nameP.className = 'batch-emp-name';
            nameP.textContent = k.nama_lengkap;
            const codeP = document.createElement('p');
            codeP.className = 'batch-emp-code';
            codeP.textContent = k.nomor_identitas;
            info.appendChild(nameP);
            info.appendChild(codeP);

            left.appendChild(cb);
            left.appendChild(avatar);
            left.appendChild(info);

            const right = document.createElement('div');
            right.className = 'batch-emp-right';

            const divPill = document.createElement('span');
            divPill.className = 'batch-div-pill';
            divPill.textContent = k.bagian;
            right.appendChild(divPill);

            if (isRecorded) {
                const recTag = document.createElement('span');
                recTag.className = 'batch-recorded-tag';
                recTag.textContent = 'Sudah tercatat';
                right.appendChild(recTag);
            } else {
                const sisaTag = document.createElement('span');
                sisaTag.className = 'batch-sisa-tag';
                sisaTag.textContent = 'Sisa: ' + sisaDiv.toLocaleString('id-ID') + ' Pcs';
                right.appendChild(sisaTag);
            }

            head.appendChild(left);
            head.appendChild(right);
            card.appendChild(head);

            // Area input khusus karyawan yang dicentang
            const fieldsWrap = document.createElement('div');
            fieldsWrap.className = 'batch-emp-fields';

            const hiddenKry = document.createElement('input');
            hiddenKry.type = 'hidden';
            hiddenKry.name = 'entries[' + idx + '][karyawan_id]';
            hiddenKry.value = String(k.id);
            hiddenKry.className = 'js-batch-input';
            hiddenKry.disabled = !isChecked;
            fieldsWrap.appendChild(hiddenKry);

            const grid = document.createElement('div');
            grid.className = 'batch-field-grid';

            // 1) Target Harian
            const boxTarget = document.createElement('div');
            boxTarget.className = 'batch-num-box';
            const headTarget = document.createElement('div');
            headTarget.className = 'batch-num-head';
            const lblTarget = document.createElement('label');
            lblTarget.textContent = 'Target Harian';
            headTarget.appendChild(lblTarget);
            const wrapTarget = document.createElement('div');
            wrapTarget.className = 'batch-num-wrap';
            const inpTarget = document.createElement('input');
            inpTarget.type = 'number';
            inpTarget.min = '1';
            inpTarget.max = '10000';
            inpTarget.step = '1';
            inpTarget.name = 'entries[' + idx + '][target_pcs]';
            inpTarget.value = defaultTarget;
            inpTarget.className = 'js-batch-input js-batch-target';
            inpTarget.required = true;
            inpTarget.disabled = !isChecked;
            const unitTarget = document.createElement('span');
            unitTarget.textContent = 'Pcs';
            wrapTarget.appendChild(inpTarget);
            wrapTarget.appendChild(unitTarget);
            boxTarget.appendChild(headTarget);
            boxTarget.appendChild(wrapTarget);

            // 2) Hasil Normal + tombol "= Target"
            const boxNormal = document.createElement('div');
            boxNormal.className = 'batch-num-box';
            const headNormal = document.createElement('div');
            headNormal.className = 'batch-num-head';
            const lblNormal = document.createElement('label');
            lblNormal.textContent = 'Hasil Normal';
            const copyBtn = document.createElement('button');
            copyBtn.type = 'button';
            copyBtn.className = 'btn-copy-target';
            copyBtn.textContent = '= Target';
            copyBtn.title = 'Salin Target Harian ke Hasil Normal';
            headNormal.appendChild(lblNormal);
            headNormal.appendChild(copyBtn);
            const wrapNormal = document.createElement('div');
            wrapNormal.className = 'batch-num-wrap';
            const inpNormal = document.createElement('input');
            inpNormal.type = 'number';
            inpNormal.min = '0';
            inpNormal.max = '10000';
            inpNormal.step = '1';
            inpNormal.name = 'entries[' + idx + '][realisasi_target_pcs]';
            inpNormal.value = defaultNormal;
            inpNormal.className = 'js-batch-input js-batch-normal';
            inpNormal.disabled = !isChecked;
            const unitNormal = document.createElement('span');
            unitNormal.textContent = 'Pcs';
            wrapNormal.appendChild(inpNormal);
            wrapNormal.appendChild(unitNormal);
            boxNormal.appendChild(headNormal);
            boxNormal.appendChild(wrapNormal);

            // 3) Hasil Ekstra / Lembur
            const boxLembur = document.createElement('div');
            boxLembur.className = 'batch-num-box batch-num-box--extra';
            const headLembur = document.createElement('div');
            headLembur.className = 'batch-num-head';
            const lblLembur = document.createElement('label');
            lblLembur.textContent = 'Hasil Ekstra';
            headLembur.appendChild(lblLembur);
            const wrapLembur = document.createElement('div');
            wrapLembur.className = 'batch-num-wrap';
            const inpLembur = document.createElement('input');
            inpLembur.type = 'number';
            inpLembur.min = '0';
            inpLembur.max = '10000';
            inpLembur.step = '1';
            inpLembur.name = 'entries[' + idx + '][pcs_tambahan_lembur]';
            inpLembur.value = defaultLembur;
            inpLembur.className = 'js-batch-input js-batch-lembur';
            inpLembur.disabled = !isChecked;
            const unitLembur = document.createElement('span');
            unitLembur.textContent = '+Pcs';
            wrapLembur.appendChild(inpLembur);
            wrapLembur.appendChild(unitLembur);
            boxLembur.appendChild(headLembur);
            boxLembur.appendChild(wrapLembur);

            grid.appendChild(boxTarget);
            grid.appendChild(boxNormal);
            grid.appendChild(boxLembur);
            fieldsWrap.appendChild(grid);

            // Catatan singkat opsional
            const inpNote = document.createElement('input');
            inpNote.type = 'text';
            inpNote.name = 'entries[' + idx + '][catatan]';
            inpNote.maxLength = 1000;
            inpNote.placeholder = 'Catatan pengerjaan ' + k.nama_lengkap + ' (opsional)...';
            inpNote.value = defaultNote;
            inpNote.className = 'batch-note-input js-batch-input js-batch-note';
            inpNote.disabled = !isChecked;
            fieldsWrap.appendChild(inpNote);

            card.appendChild(fieldsWrap);
            batchKaryawanList.appendChild(card);

            cb.addEventListener('change', function () {
                setCardCheckedState(card, cb.checked);
                updateCreateLiveSummary();
            });

            copyBtn.addEventListener('click', function () {
                inpNormal.value = String(Math.max(0, parseInt(inpTarget.value || '0', 10) || 0));
                updateCreateLiveSummary();
            });

            [inpTarget, inpNormal, inpLembur].forEach(function (inp) {
                inp.addEventListener('input', updateCreateLiveSummary);
                inp.addEventListener('change', updateCreateLiveSummary);
            });
        });

        if (batchQuickActions) {
            batchQuickActions.classList.toggle('is-hidden', availableCount === 0);
        }

        // Bersihkan oldBatchEntries setelah dipakai sekali saat reload error
        if (!preserveCurrentValues) {
            oldBatchEntriesByKaryawan = {};
        }
    }

    function updateCreateLiveSummary() {
        const detailOpt = createDetailSel?.options[createDetailSel.selectedIndex];
        const hasSpk = Boolean(detailOpt && detailOpt.value !== '');
        const tarifBonus = parseFloat(detailOpt?.getAttribute('data-tarif-bonus') || '0') || 0;
        const sisaMap = getSisaMap(createDetailSel) || {};
        const realisasiMap = getRealisasiMap(createDetailSel) || {};

        const checkedCards = batchKaryawanList
            ? Array.from(batchKaryawanList.querySelectorAll('.batch-emp-card.is-checked'))
            : [];

        let selectedCount = checkedCards.length;
        let grandTarget = 0;
        let grandNormal = 0;
        let grandLembur = 0;
        const targetByBagian = {};
        const totalByBagian = {};
        const activeBagians = [];
        let rowViolation = '';

        checkedCards.forEach(function (card) {
            const nama = card.getAttribute('data-karyawan-nama') || 'Karyawan';
            const bagian = card.getAttribute('data-bagian') || '';
            const t = Math.max(0, parseInt(card.querySelector('.js-batch-target')?.value || '0', 10) || 0);
            const n = Math.max(0, parseInt(card.querySelector('.js-batch-normal')?.value || '0', 10) || 0);
            const l = Math.max(0, parseInt(card.querySelector('.js-batch-lembur')?.value || '0', 10) || 0);

            grandTarget += t;
            grandNormal += n;
            grandLembur += l;

            if (bagian) {
                if (!activeBagians.includes(bagian)) activeBagians.push(bagian);
                targetByBagian[bagian] = (targetByBagian[bagian] || 0) + t;
                totalByBagian[bagian] = (totalByBagian[bagian] || 0) + (n + l);
            }

            if (!rowViolation && t < 1) {
                rowViolation = nama + ': Target harian minimal 1 Pcs.';
            } else if (!rowViolation && n > t) {
                rowViolation = nama + ': Hasil normal (' + n + ' Pcs) melebihi target harian (' + t + ' Pcs). Kelebihannya catat di kolom Hasil Ekstra.';
            }
        });

        renderDivisiProgressPanel(
            createProgressCard,
            createProgressTitle,
            createProgressQuota,
            createProgressGrid,
            createProgressFoot,
            createDetailSel,
            activeBagians,
            null
        );

        const grandTotal = grandNormal + grandLembur;
        const bonus = grandLembur * tarifBonus;

        if (batchSelectedCountPill) {
            batchSelectedCountPill.textContent = selectedCount + ' dipilih';
        }
        if (createTotalEl) {
            createTotalEl.textContent = grandTotal.toLocaleString('id-ID') + ' Pcs';
        }
        if (createSubEl) {
            createSubEl.textContent = selectedCount + ' karyawan dipilih • Target ' + grandTarget.toLocaleString('id-ID') + ' Pcs • Estimasi Bonus Lembur: ' + formatRupiah(bonus);
        }
        if (createBadgeEl) {
            if (selectedCount === 0) {
                createBadgeEl.textContent = 'Belum Dipilih';
                createBadgeEl.className = 'status-pill status-pill--pending';
            } else {
                const st = computeStatusInfo(grandTarget, grandNormal, grandLembur, false);
                createBadgeEl.textContent = st.label;
                createBadgeEl.className = 'status-pill ' + st.cls;
            }
        }
        if (btnCreateSubmitLabel) {
            btnCreateSubmitLabel.textContent = selectedCount > 0
                ? 'Simpan Catatan (' + selectedCount + ' Karyawan)'
                : 'Simpan Catatan Produksi';
        }

        // Cek pelanggaran kuota gabungan per divisi & peringatan lembut urutan estafet
        let quotaViolation = '';
        let stageSoftWarning = '';

        Object.keys(targetByBagian).forEach(function (bag) {
            const sisaDiv = parseInt(sisaMap[bag] || '0', 10) || 0;
            const sumTarget = targetByBagian[bag] || 0;
            const sumTotal = totalByBagian[bag] || 0;

            if (!quotaViolation && sumTarget > sisaDiv) {
                quotaViolation = 'Total target gabungan divisi ' + bag + ' (' + sumTarget.toLocaleString('id-ID') + ' Pcs) melebihi sisa kuota ' + bag + ' pada item ini (' + sisaDiv.toLocaleString('id-ID') + ' Pcs).';
            } else if (!quotaViolation && sumTotal > sisaDiv) {
                quotaViolation = 'Total hasil gabungan divisi ' + bag + ' (' + sumTotal.toLocaleString('id-ID') + ' Pcs) melebihi sisa kuota ' + bag + ' pada item ini (' + sisaDiv.toLocaleString('id-ID') + ' Pcs).';
            }

            if (!stageSoftWarning && sumTotal > 0) {
                const prevStage = upstreamStageMap[bag];
                if (prevStage) {
                    const prevProjected = (parseInt(realisasiMap[prevStage] || '0', 10) || 0) + (totalByBagian[prevStage] || 0);
                    const curProjected = (parseInt(realisasiMap[bag] || '0', 10) || 0) + sumTotal;
                    if (curProjected > prevProjected) {
                        stageSoftWarning = 'Catatan alur produksi: Proyeksi realisasi ' + bag + ' (' + curProjected + ' Pcs) melebihi tahap ' + prevStage + ' (' + prevProjected + ' Pcs). Pastikan tahap sebelumnya sudah dicatat.';
                    }
                }
            }
        });

        let hasHardError = !hasSpk || selectedCount === 0;
        if (createQuotaWarn && createQuotaText) {
            createQuotaWarn.classList.remove('is-danger');
            if (rowViolation !== '') {
                createQuotaText.textContent = rowViolation;
                createQuotaWarn.classList.add('is-visible', 'is-danger');
                hasHardError = true;
            } else if (quotaViolation !== '') {
                createQuotaText.textContent = quotaViolation;
                createQuotaWarn.classList.add('is-visible', 'is-danger');
                hasHardError = true;
            } else if (stageSoftWarning !== '') {
                createQuotaText.textContent = stageSoftWarning;
                createQuotaWarn.classList.add('is-visible');
            } else {
                createQuotaWarn.classList.remove('is-visible');
            }
        }

        if (btnCreateSubmit) {
            btnCreateSubmit.disabled = hasHardError;
        }
        return !hasHardError;
    }

    if (createDetailSel) {
        createDetailSel.addEventListener('change', function () {
            renderBatchKaryawanList(false);
            updateCreateLiveSummary();
        });
    }

    if (btnBatchSelectAll) {
        btnBatchSelectAll.addEventListener('click', function () {
            if (!batchKaryawanList) return;
            batchKaryawanList.querySelectorAll('.batch-emp-card:not(.is-recorded)').forEach(function (card) {
                setCardCheckedState(card, true);
            });
            updateCreateLiveSummary();
        });
    }

    if (btnBatchClearAll) {
        btnBatchClearAll.addEventListener('click', function () {
            if (!batchKaryawanList) return;
            batchKaryawanList.querySelectorAll('.batch-emp-card').forEach(function (card) {
                setCardCheckedState(card, false);
            });
            updateCreateLiveSummary();
        });
    }

    if (createForm) {
        createForm.addEventListener('submit', function (event) {
            if (!updateCreateLiveSummary()) {
                event.preventDefault();
            }
        });
    }

    renderBatchKaryawanList(false);
    updateCreateLiveSummary();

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
    const editDivisiBadge = document.getElementById('editKaryawanDivisiBadge');
    const editProgressCard = document.getElementById('editDivisiProgressCard');
    const editProgressTitle = document.getElementById('editDivisiProgressTitle');
    const editProgressQuota = document.getElementById('editDivisiProgressQuota');
    const editProgressGrid = document.getElementById('editDivisiProgressGrid');
    const editProgressFoot = document.getElementById('editDivisiProgressFoot');
    const btnEditCopyTarget = document.getElementById('btnEditCopyTarget');
    const btnEditSubmit = document.getElementById('btnEditSubmitProduksi');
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
        const editBagian = updateDivisiBadge(editKaryawanSel, editDivisiBadge);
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

        renderDivisiProgressPanel(
            editProgressCard,
            editProgressTitle,
            editProgressQuota,
            editProgressGrid,
            editProgressFoot,
            editDetailSel,
            editBagian,
            effectiveSisa
        );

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

        let hasHardError = false;
        if (editQuotaWarn && editQuotaText) {
            const divText = quotaInfo.bagian ? ' bagian ' + quotaInfo.bagian : '';
            const sameOrig = editOriginContext.status !== 'dibatalkan' &&
                String(editDetailSel?.value || '') === String(editOriginContext.detailId) &&
                quotaInfo.bagian === editOriginContext.bagian;
            const stageWarn = !isCancelled
                ? getStageOrderWarning(editDetailSel, quotaInfo.bagian, total, sameOrig ? editOriginContext.totalPcs : 0)
                : '';
            editQuotaWarn.classList.remove('is-danger');

            if (!isCancelled && normal > target) {
                editQuotaText.textContent = 'Peringatan: Hasil normal (' + normal + ' Pcs) melebihi target harian (' + target + ' Pcs). Kelebihannya harap dicatat di kolom Hasil Ekstra / Lembur.';
                editQuotaWarn.classList.add('is-visible', 'is-danger');
                hasHardError = true;
            } else if (!isCancelled && effectiveSisa !== null && target > effectiveSisa) {
                editQuotaText.textContent = 'Peringatan: Target harian (' + target + ' Pcs) melebihi sisa kuota' + divText + ' (' + effectiveSisa + ' Pcs).';
                editQuotaWarn.classList.add('is-visible', 'is-danger');
                hasHardError = true;
            } else if (!isCancelled && effectiveSisa !== null && total > effectiveSisa) {
                editQuotaText.textContent = 'Peringatan: Total hasil (' + total + ' Pcs) melebihi sisa kuota' + divText + ' (' + effectiveSisa + ' Pcs).';
                editQuotaWarn.classList.add('is-visible', 'is-danger');
                hasHardError = true;
            } else if (stageWarn !== '') {
                editQuotaText.textContent = stageWarn;
                editQuotaWarn.classList.add('is-visible');
            } else {
                editQuotaWarn.classList.remove('is-visible');
            }
        }

        if (btnEditSubmit) {
            btnEditSubmit.disabled = hasHardError;
        }
        return !hasHardError;
    }

    if (btnEditCopyTarget) {
        btnEditCopyTarget.addEventListener('click', function () {
            if (!editTargetEl || !editNormalEl) return;
            editNormalEl.value = String(Math.max(0, parseInt(editTargetEl.value || '0', 10) || 0));
            updateEditLiveSummary();
        });
    }

    if (editForm) {
        editForm.addEventListener('submit', function (event) {
            if (!updateEditLiveSummary()) {
                event.preventDefault();
            }
        });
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
