(function () {
    'use strict';

    const maxCents = 999999999999999n;
    function scaled(value, scale) {
        const text = String(value);
        if (!new RegExp('^\\d+(?:\\.\\d{1,' + scale + '})?$').test(text)) throw new Error('Nilai angka tidak valid.');
        const parts = text.split('.');
        return BigInt(parts[0] + (parts[1] || '').padEnd(scale, '0'));
    }
    function amount(cents) {
        return String(cents / 100n) + '.' + String(cents % 100n).padStart(2, '0');
    }
    function calculate(row) {
        let result = scaled(row.harga_satuan, 2);
        for (let i = 1; i <= 4; i++) result *= scaled(row['volume_' + i] ?? 1, 4);
        const divisor = 10n ** 16n;
        const cents = (result + divisor / 2n) / divisor;
        if (cents > maxCents) throw new Error('Jumlah pelayanan melebihi batas nilai.');
        return amount(cents);
    }
    function projectCagr(row) {
        const first = Number(row.realisasi_tahun_3);
        const semester = Number(row.realisasi_jan_jun);
        scaled(row.realisasi_tahun_3, 2);
        scaled(row.realisasi_jan_jun, 2);
        if (first <= 0 || semester <= 0 || first > 9999999999999.99 || semester > 9999999999999.99) {
            throw new Error('Isi realisasi tahun −3 dan Jan–Jun dengan nilai lebih besar dari nol.');
        }
        if (row.realisasi_tahun_2 !== '' && row.realisasi_tahun_2 != null) scaled(row.realisasi_tahun_2, 2);
        const prognosis = semester * 2;
        const factor = Math.sqrt(prognosis / first);
        const projection = Math.round(prognosis * factor);
        if (!Number.isFinite(projection) || projection < 1 || projection > 9999999999999.99) {
            throw new Error('Hasil proyeksi harus minimal 1 dan maksimal 9.999.999.999.999,99.');
        }
        return { prognosis, cagr: (factor - 1) * 100, projection: projection.toFixed(2) };
    }
    function withCagrVolume(row) {
        const projection = projectCagr(row).projection;
        if (Number(projection) > 99999999999.9999) throw new Error('Hasil proyeksi melebihi batas Volume 1 (99.999.999.999,9999).');
        return { ...row, volume_1: String(Number(projection)) };
    }
    function total(rows) {
        const cents = rows.reduce((sum, row) => sum + scaled(calculate(row), 2), 0n);
        if (cents > maxCents) throw new Error('Total pendapatan melebihi batas Rp9.999.999.999.999,99.');
        return amount(cents);
    }
    function referenceService(catalog, code, description) {
        return catalog.find(account => account.kode_rek === code)?.pelayanan.find(service => service.uraian === description) || null;
    }
    if (typeof module !== 'undefined' && module.exports) module.exports = { calculate, total, projectCagr, withCagrVolume, referenceService };
    if (typeof document === 'undefined') return;
    window.PendapatanPelayanan = { calculate, total };

    const form = document.getElementById('pendapatan-pelayanan-form');
    if (!form) return;
    const isPerubahan = form.dataset.changeMode === '1';
    const isLocalEditor = form.dataset.localEditor === '1';
    let localSide = null;
    const list = document.getElementById('pelayanan-list');
    const add = document.getElementById('add-pelayanan');
    const template = document.getElementById('pelayanan-template');
    const display = document.getElementById('pendapatan-total');
    const status = document.getElementById('pendapatan-status');
    const catalog = JSON.parse(document.getElementById('referensi-pendapatan')?.textContent || '[]');
    const rsudCatalog = JSON.parse(document.getElementById('referensi-pendapatan-rsud')?.textContent || '{}');
    const codeSelect = document.getElementById('kode-rek');
    const descriptionSelect = document.getElementById('uraian-rekening');
    let activeEditorUpt = null;
    const format = value => Number(value).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 });
    const trimTrailingZeros = value => {
        const s = String(value ?? '');
        return s.includes('.') ? s.replace(/(\.\d*?[1-9])0+$/, '$1').replace(/\.0+$/, '') : s;
    };
    const toInputMoney = value => trimTrailingZeros(value).replace('.', ',');
    const rows = () => Array.from(list.querySelectorAll('.pelayanan-row'));
    let nextIndex = Math.max(-1, ...rows().map(row => Number(row.dataset.index))) + 1;

    const PUSKESMAS_UNITS = ['Klaster 1', 'Klaster 2', 'Klaster 3', 'Klaster 4', 'Lintas Klaster'];
    const LABKES_UNITS = [
        'Manajemen',
        'Tim Kerja Mutu',
        'Tim Program Layanan Laboratorium Klinik',
        'Tim Program Biomolekuler',
        'Tim Penguatan SDM & Kemitraan',
        'Tim Surveilans Faktor Resiko Kesehatan & Kejadian Luar biasa',
        'Tim Program Layanan Laboratorium Kesehatan Masyarakat',
    ];

    const RSUD_UNITS = [
        'Seksi Pelayanan Medik',
        'Seksi Penunjang, Mutu dan Humas',
        'Subbagian Tata Usaha',
    ];

    function getUnitsFor(upt) {
        const normalized = String(upt || '').trim();
        if (normalized === 'Labkes Kota Sukabumi') return LABKES_UNITS;
        if (normalized.toLowerCase() === 'rsud al-mulk') return RSUD_UNITS;
        return PUSKESMAS_UNITS;
    }

    function updateUnitOptions(select, upt, selectedValue) {
        if (!select) return;
        const units = getUnitsFor(upt);
        const val = selectedValue !== undefined && selectedValue !== null ? String(selectedValue) : select.value;
        select.replaceChildren(
            option('', 'Pilih Unit Pelayanan'),
            ...units.map(u => {
                const opt = option(u, u);
                if (u === val) opt.selected = true;
                return opt;
            })
        );
        if (val && !units.includes(val)) {
            const customOpt = option(val, val);
            customOpt.selected = true;
            select.appendChild(customOpt);
        }
        select.value = val;
    }

    function option(value, text) {
        const element = document.createElement('option');
        element.value = value;
        element.textContent = text;
        return element;
    }
    function updateDescription() {
        if (!codeSelect || !catalog.length) return;
        const account = catalog.find(account => account.kode_rek === codeSelect.value);
        descriptionSelect.replaceChildren(option(account?.uraian || '', account?.uraian || 'Otomatis sesuai kode rekening'));
    }
    function syncUraianRequired(row) {
        const select = row.querySelector('.pelayanan-select');
        if (!select) return;
        select.required = false;
    }
    function getActiveUpt() {
        if (activeEditorUpt !== null) return activeEditorUpt;
        const bludVal = document.getElementById('nama-blud')?.value;
        return String(bludVal || form.dataset.currentUpt || form.dataset.userUpt || '').trim();
    }
    function isRsudMode(uptOverride) {
        const upt = String(uptOverride ?? getActiveUpt()).trim().toLowerCase();
        return upt === 'rsud al-mulk' && Object.keys(rsudCatalog).length > 0;
    }
    function findRsudService(unitPelayanan, description) {
        if (!description) return null;
        const unitKey = String(unitPelayanan || '').trim();
        const unitEntries = unitKey && rsudCatalog[unitKey]
            ? [[unitKey, rsudCatalog[unitKey]]]
            : Object.entries(rsudCatalog);
        for (const [unitName, unitData] of unitEntries) {
            for (const item of unitData.items || []) {
                if (item[2] === description) {
                    return {
                        unit_pelayanan: unitName,
                        katIdx: item[0],
                        subIdx: item[1],
                        uraian: item[2],
                        harga_satuan: item[3],
                    };
                }
            }
        }
        return null;
    }
    function isManualMode(row) {
        return Boolean(row?.querySelector?.('.manual-uraian-toggle')?.checked);
    }
    function syncRsudPanel(row, uptOverride) {
        const panel = row.querySelector('.rsud-filter-panel');
        if (panel) panel.hidden = !isRsudMode(uptOverride) || isManualMode(row);
    }
    function syncManualMode(row, uptOverride) {
        const toggle = row.querySelector('.manual-uraian-toggle');
        const selectWrap = row.querySelector('.uraian-select-wrap');
        const manualWrap = row.querySelector('.uraian-manual-wrap');
        const select = row.querySelector('.pelayanan-select');
        const manualInput = row.querySelector('.pelayanan-manual-input');
        const manual = Boolean(toggle?.checked);

        if (toggle) toggle.setAttribute('aria-expanded', String(manual));
        if (selectWrap) selectWrap.hidden = manual;
        if (manualWrap) manualWrap.hidden = !manual;
        if (manualInput) manualInput.disabled = !manual;
        if (select) {
            if (manual) {
                select.disabled = true;
            } else {
                const hasContext = isRsudMode(uptOverride)
                    ? Boolean(rsudCatalog[row.querySelector('.unit-pelayanan-select')?.value || ''])
                    : Boolean(codeSelect && catalog.find(account => account.kode_rek === codeSelect.value));
                select.disabled = !hasContext;
            }
        }
        syncRsudPanel(row, uptOverride);
        syncUraianRequired(row);
    }
    function populateRsudSubCategories(row, unitData, preserveSub = true) {
        const katSelect = row.querySelector('.rsud-kategori-select');
        const subSelect = row.querySelector('.rsud-subkategori-select');
        if (!katSelect || !subSelect || !unitData) return;

        const prevSub = preserveSub ? subSelect.value : '';
        const katVal = katSelect.value;
        const allowedSubIndexes = new Set();
        (unitData.items || []).forEach(item => {
            if (katVal === '' || String(item[0]) === katVal) {
                allowedSubIndexes.add(item[1]);
            }
        });

        const subOptions = [option('', 'Semua Sub Kategori')];
        (unitData.sub_categories || []).forEach((label, idx) => {
            if (allowedSubIndexes.has(idx)) {
                subOptions.push(option(String(idx), label));
            }
        });
        subSelect.replaceChildren(...subOptions);
        subSelect.disabled = allowedSubIndexes.size === 0;
        subSelect.value = prevSub !== '' && allowedSubIndexes.has(Number(prevSub)) ? prevSub : '';
    }
    function populateRsudFilters(row, unitData, matchedItem = null, forceReset = false) {
        const katSelect = row.querySelector('.rsud-kategori-select');
        const subSelect = row.querySelector('.rsud-subkategori-select');
        const searchInput = row.querySelector('.rsud-search-input');
        if (!katSelect || !subSelect) return;

        if (!unitData) {
            katSelect.replaceChildren(option('', 'Semua Kategori'));
            subSelect.replaceChildren(option('', 'Semua Sub Kategori'));
            katSelect.disabled = true;
            subSelect.disabled = true;
            if (searchInput) searchInput.value = '';
            return;
        }

        const prevKat = forceReset ? '' : katSelect.value;
        katSelect.replaceChildren(
            option('', 'Semua Kategori'),
            ...(unitData.categories || []).map((label, idx) => option(String(idx), label))
        );
        katSelect.disabled = false;

        if (matchedItem && (forceReset || prevKat === '')) {
            katSelect.value = String(matchedItem.katIdx);
            populateRsudSubCategories(row, unitData, false);
            subSelect.value = String(matchedItem.subIdx);
            if (searchInput && forceReset) searchInput.value = '';
        } else {
            katSelect.value = prevKat;
            populateRsudSubCategories(row, unitData, !forceReset);
            if (searchInput && forceReset) searchInput.value = '';
        }
    }
    function updateServicePrice(row) {
        if (isManualMode(row) || row.querySelector('.pelayanan-manual-input')?.value.trim()) return;
        let price = '';
        if (isRsudMode()) {
            const unitName = row.querySelector('.unit-pelayanan-select')?.value || '';
            const service = findRsudService(unitName, row.querySelector('.pelayanan-select').value);
            price = service?.harga_satuan ?? '';
        } else {
            if (!codeSelect || !catalog.length) return;
            const service = referenceService(catalog, codeSelect.value, row.querySelector('.pelayanan-select').value);
            price = service?.harga_satuan ?? '';
        }
        row.querySelector('.harga-value').value = String(price);
        row.querySelector('.harga-view').value = toInputMoney(price);
        syncPrice(row);
    }
    function populateRsudServices(row, selected, preservePrice = false, syncFilters = false) {
        const savedPrice = row.querySelector('.harga-value').value;
        const unitName = row.querySelector('.unit-pelayanan-select')?.value || '';
        const unitData = rsudCatalog[unitName] || null;
        const select = row.querySelector('.pelayanan-select');
        const manualInput = row.querySelector('.pelayanan-manual-input');
        const infoEl = row.querySelector('.rsud-match-info');
        const matchedItem = findRsudService(unitName, selected);

        if (syncFilters) {
            populateRsudFilters(row, unitData, matchedItem, false);
        }

        if (!unitData) {
            select.replaceChildren(option('', 'Pilih Unit Pelayanan terlebih dahulu'));
            select.disabled = true;
            if (infoEl) infoEl.textContent = 'Pilih Unit Pelayanan RSUD Al-Mulk untuk memuat daftar layanan.';
            const manualToggle = row.querySelector('.manual-uraian-toggle');
            if (selected && manualInput) {
                manualInput.value = selected;
                if (manualToggle) manualToggle.checked = true;
            }
            select.value = '';
            syncManualMode(row);
            if ((isManualMode(row) || manualInput?.value.trim()) && savedPrice !== '') {
                row.querySelector('.harga-view').value = toInputMoney(savedPrice);
                syncPrice(row);
            }
            return;
        }

        const katVal = row.querySelector('.rsud-kategori-select')?.value ?? '';
        const subVal = row.querySelector('.rsud-subkategori-select')?.value ?? '';
        const query = (row.querySelector('.rsud-search-input')?.value || '').trim().toLowerCase();
        const categories = unitData.categories || [];
        const subCategories = unitData.sub_categories || [];

        const filtered = (unitData.items || []).filter(item => {
            if (katVal !== '' && String(item[0]) !== katVal) return false;
            if (subVal !== '' && String(item[1]) !== subVal) return false;
            if (query !== '') {
                const haystack = (
                    item[2] + ' ' +
                    (categories[item[0]] || '') + ' ' +
                    (subCategories[item[1]] || '') + ' ' +
                    String(item[3] ?? '')
                ).toLowerCase();
                if (!haystack.includes(query)) return false;
            }
            return true;
        });

        const MAX_RENDER = 250;
        const rendered = filtered.slice(0, MAX_RENDER);
        if (matchedItem && !rendered.some(item => item[2] === matchedItem.uraian)) {
            const rawMatch = (unitData.items || []).find(item => item[2] === matchedItem.uraian);
            if (rawMatch) rendered.unshift(rawMatch);
        }

        const options = [option('', filtered.length ? 'Pilih Jenis Pelayanan' : 'Tidak ada layanan yang cocok')];
        rendered.forEach(item => {
            const label = item[2] + ' — Rp ' + format(item[3] ?? 0);
            options.push(option(item[2], label));
        });
        if (filtered.length > MAX_RENDER) {
            const hint = option('', `... ${filtered.length - MAX_RENDER} layanan lainnya (persempit Kategori atau Cari)`);
            hint.disabled = true;
            options.push(hint);
        }

        select.replaceChildren(...options);
        select.disabled = false;

        if (infoEl) {
            infoEl.textContent = filtered.length > MAX_RENDER
                ? `Menampilkan ${MAX_RENDER} dari ${filtered.length} layanan pada ${unitName}. Pilih Kategori/Sub Kategori atau ketik pencarian untuk mempersempit.`
                : `Menampilkan ${filtered.length} layanan (${unitName}).`;
        }

        const manualToggle = row.querySelector('.manual-uraian-toggle');
        const isKnownService = Boolean(selected && matchedItem);
        if (selected && !isKnownService && manualInput) {
            manualInput.value = selected;
            if (manualToggle) manualToggle.checked = true;
        }
        select.value = isKnownService ? selected : '';
        syncManualMode(row);

        if (isManualMode(row) || manualInput?.value.trim()) {
            if (savedPrice !== '') {
                row.querySelector('.harga-view').value = toInputMoney(savedPrice);
                syncPrice(row);
            }
            return;
        }

        if (preservePrice && savedPrice !== '') {
            row.querySelector('.harga-view').value = toInputMoney(savedPrice);
            syncPrice(row);
        } else updateServicePrice(row);
    }
    function populateServices(row, selected, preservePrice = false) {
        syncRsudPanel(row);
        if (isRsudMode()) {
            populateRsudServices(row, selected, preservePrice, true);
            return;
        }
        if (!codeSelect || !catalog.length) return;
        const savedPrice = row.querySelector('.harga-value').value;
        const account = catalog.find(account => account.kode_rek === codeSelect.value);
        const select = row.querySelector('.pelayanan-select');
        const manualInput = row.querySelector('.pelayanan-manual-input');

        select.replaceChildren(
            option('', account ? 'Pilih Jenis Pelayanan' : 'Pilih kode rekening terlebih dahulu'),
            ...(account?.pelayanan || []).map(service => option(service.uraian, service.uraian))
        );
        select.disabled = !account;

        const manualToggle = row.querySelector('.manual-uraian-toggle');
        const isKnownService = Boolean(selected && referenceService(catalog, codeSelect.value, selected));
        if (selected && !isKnownService && manualInput) {
            manualInput.value = selected;
            if (manualToggle) manualToggle.checked = true;
        }

        select.value = isKnownService ? selected : '';
        syncManualMode(row);

        if (isManualMode(row) || manualInput?.value.trim()) {
            if (savedPrice !== '') {
                row.querySelector('.harga-view').value = toInputMoney(savedPrice);
                syncPrice(row);
            }
            return;
        }

        if (preservePrice && savedPrice !== '') {
            row.querySelector('.harga-view').value = toInputMoney(savedPrice);
            syncPrice(row);
        } else updateServicePrice(row);
    }

    function syncMoney(view, hidden) {
        const raw = view.value.replace(/\./g, '');
        view.setCustomValidity('');
        if (!/^\d+(?:,\d{0,2})?$/.test(raw)) {
            hidden.value = '';
            if (view.value !== '') view.setCustomValidity('Gunakan angka dan koma untuk maksimal 2 desimal.');
            return;
        }
        const caret = view.selectionStart ?? view.value.length;
        const countBefore = view.value.slice(0, caret).replace(/\./g, '').length;
        const parts = raw.split(',');
        const whole = parts[0].replace(/^0+(?=\d)/, '');
        view.value = whole.replace(/\B(?=(\d{3})+(?!\d))/g, '.') + (parts.length > 1 ? ',' + parts[1] : '');
        let position = 0;
        let count = 0;
        while (position < view.value.length && count < countBefore) {
            if (view.value[position] !== '.') count++;
            position++;
        }
        view.setSelectionRange(position, position);
        hidden.value = whole + (parts[1] ? '.' + parts[1] : '');
        if (scaled(hidden.value, 2) > maxCents) {
            hidden.value = '';
            view.setCustomValidity('Nilai maksimal Rp9.999.999.999.999,99.');
        }
    }

    function syncPrice(row) {
        if (!row.querySelector('.harga-view').disabled) syncMoney(row.querySelector('.harga-view'), row.querySelector('.harga-value'));
    }

    function syncHistory(row) {
        row.querySelectorAll('.cagr-view').forEach(view => {
            if (!view.disabled) syncMoney(view, row.querySelector('.cagr-value[data-field="' + view.dataset.field + '"]'));
        });
    }

    function setMode(row) {
        const active = row.querySelector('.cagr-toggle').checked;
        row.querySelector('.cagr-toggle').setAttribute('aria-expanded', String(active));
        row.querySelector('.cagr-panel').hidden = !active;
        row.querySelectorAll('.manual-field').forEach(field => {
            field.hidden = false;
            field.querySelectorAll('input').forEach(input => { input.disabled = false; });
        });
        row.querySelectorAll('.cagr-view, .cagr-value').forEach(input => {
            input.disabled = !active;
            if (input.classList.contains('cagr-view')) input.required = active && input.dataset.field !== 'realisasi_tahun_2';
        });
    }

    function read(row) {
        const result = { harga_satuan: row.querySelector('.harga-value').value };
        row.querySelectorAll('.volume').forEach((input, index) => {
            if (!input.validity.valid) throw new Error('Periksa volume pelayanan.');
            result['volume_' + (index + 1)] = input.value;
        });
        return result;
    }
    function readHistory(row) {
        const data = {};
        row.querySelectorAll('.cagr-value').forEach(input => { data[input.dataset.field] = input.value; });
        if (Array.from(row.querySelectorAll('.cagr-view')).some(input => !input.validity.valid)) throw new Error('Periksa nilai realisasi CAGR.');
        return data;
    }
    function refresh() {
        let valid = true;
        let historyValid = true;
        const data = [];
        status.textContent = '';
        rows().forEach((row, index) => {
            row.querySelector('.pelayanan-number').textContent = index + 1;
            row.querySelector('.remove-pelayanan').disabled = rows().length === 1;
            try {
                const value = read(row);
                row.querySelector('.pelayanan-jumlah').value = format(calculate(value));
                data.push(value);
            } catch (error) {
                row.querySelector('.pelayanan-jumlah').value = '-';
                valid = false;
            }
            const useVolume = row.querySelector('.use-cagr-volume');
            const cagrStatus = row.querySelector('.cagr-status');
            useVolume.disabled = true;
            cagrStatus.textContent = 'Klik Gunakan sebagai Vol 1 untuk menyalin proyeksi ke Volume 1. Isian manual lainnya tetap dipertahankan.';
            if (row.querySelector('.cagr-toggle').checked) {
                try {
                    const projection = projectCagr(readHistory(row));
                    row.querySelector('.cagr-prognosis').value = format(projection.prognosis);
                    row.querySelector('.cagr-persen').value = format(projection.cagr) + '%';
                    row.querySelector('.cagr-proyeksi').value = format(projection.projection);
                    if (Number(projection.projection) <= 99999999999.9999) useVolume.disabled = false;
                    else cagrStatus.textContent = 'Proyeksi melebihi batas Volume 1 (99.999.999.999,9999). Sesuaikan data realisasi untuk menggunakan hasilnya.';
                } catch (error) {
                    row.querySelectorAll('.cagr-prognosis, .cagr-persen, .cagr-proyeksi').forEach(input => { input.value = '-'; });
                    cagrStatus.textContent = error.message;
                    historyValid = false;
                }
            }
        });
        add.disabled = rows().length >= 100;
        if (!valid) {
            display.textContent = '-';
        } else {
            try {
                display.textContent = 'Rp ' + format(total(data));
            } catch (error) {
                display.textContent = '-';
                status.textContent = error.message;
                valid = false;
            }
        }
        if (!historyValid) status.textContent = 'Lengkapi realisasi CAGR pada pelayanan yang mengaktifkan perhitungan CAGR.';
        return valid && historyValid;
    }
    function initialize(row) {
        const manualVal = isManualMode(row)
            ? (row.querySelector('.pelayanan-manual-input')?.value.trim() || '')
            : '';
        const initialUraian = manualVal !== ''
            ? manualVal
            : (row.querySelector('.pelayanan-select')?.value || '');
        populateServices(row, initialUraian, true);
        row.querySelector('.harga-view').value = toInputMoney(row.querySelector('.harga-value').value);
        row.querySelectorAll('.cagr-view').forEach(view => {
            view.value = toInputMoney(row.querySelector('.cagr-value[data-field="' + view.dataset.field + '"]').value);
        });
        setMode(row);
        syncManualMode(row);
        syncPrice(row);
        syncHistory(row);
    }
    updateDescription();
    rows().forEach(initialize);
    codeSelect?.addEventListener('change', function () {
        updateDescription();
        rows().forEach(row => {
            if (isRsudMode()) {
                const currentUraian = isManualMode(row)
                    ? (row.querySelector('.pelayanan-manual-input')?.value.trim() || '')
                    : (row.querySelector('.pelayanan-select')?.value || '');
                populateServices(row, currentUraian, true);
                return;
            }
            const manualVal = isManualMode(row)
                ? (row.querySelector('.pelayanan-manual-input')?.value.trim() || '')
                : '';
            populateServices(row, manualVal, isManualMode(row));
        });
        refresh();
    });
    list.addEventListener('input', function (event) {
        const row = event.target.closest('.pelayanan-row');
        if (!row) return;
        if (event.target.classList.contains('rsud-search-input')) {
            if (isRsudMode()) {
                const select = row.querySelector('.pelayanan-select');
                populateRsudServices(row, select?.value || '', true, false);
            }
            return;
        }
        if (event.target.classList.contains('pelayanan-manual-input')) {
            if (event.target.value.trim() !== '') {
                const select = row.querySelector('.pelayanan-select');
                if (select) select.value = '';
            }
            syncUraianRequired(row);
        }
        if (event.target.classList.contains('harga-view')) syncPrice(row);
        if (event.target.classList.contains('cagr-view')) syncHistory(row);
        refresh();
    });
    list.addEventListener('change', function (event) {
        const row = event.target.closest('.pelayanan-row');
        if (!row) return;
        if (event.target.classList.contains('unit-pelayanan-select')) {
            if (isRsudMode()) {
                const unitData = rsudCatalog[event.target.value] || null;
                populateRsudFilters(row, unitData, null, true);
                populateRsudServices(row, '', false, false);
                refresh();
            }
            return;
        }
        if (event.target.classList.contains('rsud-kategori-select')) {
            if (isRsudMode()) {
                const unitData = rsudCatalog[row.querySelector('.unit-pelayanan-select')?.value || ''] || null;
                populateRsudSubCategories(row, unitData, false);
                populateRsudServices(row, row.querySelector('.pelayanan-select')?.value || '', true, false);
                refresh();
            }
            return;
        }
        if (event.target.classList.contains('rsud-subkategori-select')) {
            if (isRsudMode()) {
                populateRsudServices(row, row.querySelector('.pelayanan-select')?.value || '', true, false);
                refresh();
            }
            return;
        }
        if (event.target.classList.contains('manual-uraian-toggle')) {
            const select = row.querySelector('.pelayanan-select');
            const manualInput = row.querySelector('.pelayanan-manual-input');
            if (event.target.checked) {
                if (select) select.value = '';
                syncManualMode(row);
                manualInput?.focus();
            } else {
                if (manualInput) manualInput.value = '';
                syncManualMode(row);
                if (isRsudMode()) {
                    populateRsudServices(row, select?.value || '', true, false);
                }
            }
            refresh();
            return;
        }
        if (event.target.classList.contains('pelayanan-select')) {
            if (event.target.value !== '') {
                const manualInput = row.querySelector('.pelayanan-manual-input');
                if (manualInput) manualInput.value = '';
            }
            updateServicePrice(row);
            refresh();
            return;
        }
        if (!event.target.classList.contains('cagr-toggle')) return;
        setMode(row);
        syncPrice(row);
        syncHistory(row);
        refresh();
    });
    list.addEventListener('click', async function (event) {
        const useVolume = event.target.closest('.use-cagr-volume');
        if (useVolume) {
            if (useVolume.disabled) return;
            const row = useVolume.closest('.pelayanan-row');
            try {
                const volume = row.querySelector('.volume');
                volume.value = withCagrVolume(readHistory(row)).volume_1;
                refresh();
                row.querySelector('.cagr-status').textContent = 'Hasil proyeksi telah disalin ke Volume 1. Jumlah pelayanan dihitung ulang dari seluruh volume dan harga satuan.';
                volume.focus();
            } catch (error) {
                row.querySelector('.cagr-status').textContent = error.message;
            }
            return;
        }
        const button = event.target.closest('.remove-pelayanan');
        if (!button || rows().length <= 1) return;
        if (!await window.confirmDelete?.({ title: 'Hapus Pelayanan?', text: 'Hapus jenis pelayanan ini dari rincian pendapatan?' })) return;
        if (rows().length <= 1) return;
        button.closest('.pelayanan-row').remove();
        refresh();
    });
    add.addEventListener('click', function () {
        if (rows().length >= 100) return;
        list.insertAdjacentHTML('beforeend', template.innerHTML.replace(/__INDEX__/g, String(nextIndex++)));
        const row = rows().at(-1);
        initialize(row);
        refresh();
        row.querySelector('input').focus();
    });
    form.addEventListener('submit', function (event) {
        rows().forEach(syncPrice);
        rows().forEach(syncHistory);
        if (!refresh() || !form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
            return;
        }
        if (isLocalEditor) {
            event.preventDefault();
            const services = {};
            for (const [name, value] of new FormData(form)) {
                const match = name.match(/^jenis_pelayanan\[(\d+)\]\[(\w+)\]$/);
                if (!match) continue;
                services[match[1]] ??= {};
                services[match[1]][match[2]] = match[2] === 'gunakan_cagr' ? value === '1' : value;
            }
            window.dispatchEvent(new CustomEvent('pendapatan:rincian', { detail: {
                side: localSide,
                services: Object.values(services).map(service => ({
                    ...service,
                    uraian: (service.uraian_manual || '').trim() !== '' ? service.uraian_manual.trim() : (service.uraian || ''),
                })),
            } }));
            window.bootstrap.Modal.getOrCreateInstance(modal).hide();
        }
    });
    const modal = document.getElementById('modalPendapatan');
    function openEditor(record = null) {
        form.reset();
        document.getElementById('pendapatan-method').value = record ? 'PUT' : 'POST';
        document.getElementById('pendapatan-id').value = record ? record.id : '';
        form.action = record ? form.dataset.updateUrl.replace(/\/0$/, '/' + record.id) : form.dataset.storeUrl;
        document.getElementById('modalPendapatanLabel').textContent = isPerubahan ? 'Usulkan Perubahan Rincian Pendapatan' : (record ? 'Kelola Pelayanan Pendapatan' : 'Tambah Rincian Pendapatan');
        document.getElementById('kode-rek').value = record?.kode_rek || '';
        const changeCode = document.getElementById('kode-rek-perubahan');
        if (changeCode) changeCode.value = record?.kode_rek || '';
        document.getElementById('uraian-rekening').value = record?.uraian || '';
        updateDescription();
        const blud = document.getElementById('nama-blud');
        if (blud) blud.value = record?.nama_blud || document.getElementById('puskesmas-filter')?.value || '';
        form.querySelectorAll('.pendapatan-errors').forEach(element => { element.hidden = true; });
        list.innerHTML = '';
        nextIndex = 0;
        const currentUpt = record?.nama_blud || blud?.value || form.dataset.currentUpt || form.dataset.userUpt || '';
        activeEditorUpt = currentUpt;
        updateUnitOptions(template.content.querySelector('.unit-pelayanan-select'), currentUpt);
        syncRsudPanel(template.content, currentUpt);
        const data = record?.jenis_pelayanans?.length ? record.jenis_pelayanans : [{}];
        data.forEach(service => {
            list.insertAdjacentHTML('beforeend', template.innerHTML.replace(/__INDEX__/g, String(nextIndex++)));
            const row = rows().at(-1);
            updateUnitOptions(row.querySelector('.unit-pelayanan-select'), currentUpt, service.unit_pelayanan);
            syncRsudPanel(row, currentUpt);
            const manualToggle = row.querySelector('.manual-uraian-toggle');
            if (manualToggle) manualToggle.checked = false;
            const manualInput = row.querySelector('.pelayanan-manual-input');
            if (manualInput) manualInput.value = '';
            const resolvedUraian = String((service.uraian_manual || '').trim() || service.uraian || '').trim();
            row.querySelectorAll('input[name], select[name]').forEach(input => {
                const key = input.name.match(/\[([^\]]+)\]$/)?.[1];
                if (input.classList.contains('cagr-toggle')) input.checked = Boolean(service.gunakan_cagr);
                else if (input.classList.contains('manual-uraian-toggle')) { /* handled */ }
                else if (input.classList.contains('pelayanan-manual-input')) { /* handled by populateServices */ }
                else if (input.classList.contains('pelayanan-select')) populateServices(row, resolvedUraian);
                else if (input.classList.contains('unit-pelayanan-select')) { /* handled */ }
                else if (key !== 'gunakan_cagr' && key !== 'uraian_manual' && Object.hasOwn(service, key)) {
                    input.value = input.classList.contains('volume') ? trimTrailingZeros(service[key] ?? 1) : (service[key] ?? '');
                }
            });
            initialize(row);
        });
        refresh();
    }
    document.getElementById('nama-blud')?.addEventListener('change', function () {
        const upt = this.value || form.dataset.userUpt || '';
        activeEditorUpt = upt;
        rows().forEach(row => {
            updateUnitOptions(row.querySelector('.unit-pelayanan-select'), upt);
            syncRsudPanel(row, upt);
            if (isRsudMode(upt)) {
                populateRsudFilters(row, null, null, true);
            }
            populateServices(row, '', false);
        });
        updateUnitOptions(template.content.querySelector('.unit-pelayanan-select'), upt);
        syncRsudPanel(template.content, upt);
        refresh();
    });
    document.getElementById('tambah-pendapatan')?.addEventListener('click', () => openEditor());
    window.addEventListener('pendapatan:open', function (event) {
        if (!isLocalEditor) return;
        localSide = event.detail.side;
        openEditor(event.detail.record);
        document.getElementById('modalPendapatanLabel').textContent = 'Rincian Pelayanan ' + (localSide === 'sumber' ? 'Sumber' : 'Tujuan') + ' Setelah Pergeseran';
        window.bootstrap.Modal.getOrCreateInstance(modal).show();
    });
    document.querySelectorAll('.edit-pendapatan').forEach(button => {
        button.addEventListener('click', () => openEditor(JSON.parse(button.dataset.record)));
    });
    window.addEventListener('load', function () {
        if (!modal) return;
        if (modal.dataset.openOnLoad === '1') {
            window.bootstrap.Modal.getOrCreateInstance(modal).show();
            return;
        }
        const editingId = new URLSearchParams(window.location.search).get('edit');
        const button = Array.from(document.querySelectorAll('.edit-pendapatan')).find(button => button.dataset.pendapatanId === editingId);
        if (button) {
            openEditor(JSON.parse(button.dataset.record));
            window.bootstrap.Modal.getOrCreateInstance(modal).show();
        }
    });
    refresh();
}());
