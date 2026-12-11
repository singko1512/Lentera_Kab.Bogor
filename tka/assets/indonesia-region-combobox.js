(() => {
    const companyFields = {
        kab_kota_perusahaan: 'regency',
        kecamatan_perusahaan: 'district',
        desa_kelurahan_perusahaan: 'village',
    };
    document.querySelectorAll('form.stack-form').forEach((form, formIndex) => {
        Object.entries(companyFields).forEach(([name, level]) => {
            const input = form.querySelector(`input[name="${name}"]`);
            if (!input || input.dataset.indonesiaRegion) return;
            const group = `company-profile-${formIndex}`;
            const listId = `${group}-${level}-options`;
            const wrapper = document.createElement('div');
            wrapper.className = 'indonesia-region-combobox';
            input.parentElement.insertBefore(wrapper, input);
            wrapper.append(input);
            input.id = `${group}-${level}`;
            input.dataset.indonesiaRegion = level;
            input.dataset.indonesiaGroup = group;
            input.setAttribute('role', 'combobox');
            input.setAttribute('aria-autocomplete', 'list');
            input.setAttribute('aria-expanded', 'false');
            input.setAttribute('aria-controls', listId);
            input.setAttribute('placeholder', 'Ketik untuk mencari wilayah');
            input.setAttribute('autocomplete', 'off');
            const list = document.createElement('div');
            list.id = listId;
            list.className = 'country-combobox-options indonesia-region-combobox-options';
            list.setAttribute('role', 'listbox');
            list.hidden = true;
            wrapper.append(list);
        });
    });

    const inputs = [...document.querySelectorAll('[data-indonesia-region]')];
    if (inputs.length === 0) return;

    const regionDataUrl = new URL('docx/indonesia-region-data.json', document.currentScript.src);
    const regionDataPromise = fetch(regionDataUrl)
        .then((response) => {
            if (!response.ok) throw new Error(`Data wilayah lokal merespons HTTP ${response.status}.`);
            return response.json();
        })
        .then((data) => {
            if (!Array.isArray(data.regencies)) throw new Error('Format data wilayah lokal tidak valid.');
            return data;
        });
    const groups = new Map();
    const normalize = (value) => value
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLocaleUpperCase('id-ID')
        .replace(/^KABUPATEN\s*/i, 'KAB. ')
        .replace(/^KAB\.?\s*/i, 'KAB. ')
        .replace(/^KOTA\s*/i, 'KOTA ')
        .replace(/^KECAMATAN\s*/i, 'KEC. ')
        .replace(/^KEC\.?\s*/i, 'KEC. ')
        .replace(/^KELURAHAN\s*/i, 'KEL. ')
        .replace(/^KEL\.?\s*/i, 'KEL. ')
        .replace(/^DESA ADAT\s*/i, 'DS. ')
        .replace(/^DESA\s*/i, 'DS. ')
        .replace(/^DS\.?\s*/i, 'DS. ')
        .trim();
    const normalizeRegionName = (value) => normalize(value)
        .replace(/^(KAB\.|KOTA|KEC\.|DS\.|KEL\.)\s*/, '')
        .trim();

    const formatRegion = (item, level, kind = 'DS') => {
        let name = String(item.name || '').trim();
        if (level === 'regency') {
            name = name.toLocaleUpperCase('id-ID');
            if (/^KOTA\s+/i.test(name)) return name.replace(/^KOTA\s+/i, 'KOTA ');
            return `KAB. ${name.replace(/^KABUPATEN\s+/i, '').replace(/^KAB\.\s*/i, '')}`;
        }
        if (level === 'district') {
            const nameWithoutPrefix = name.replace(/^KECAMATAN\s+/i, '').replace(/^KEC\.\s*/i, '');
            const bogorDistrictNames = {
                gunungputri: 'GUNUNG PUTRI',
                gunungsindur: 'GUNUNG SINDUR',
                parungpanjang: 'PARUNG PANJANG',
            };
            const displayName = bogorDistrictNames[nameWithoutPrefix.toLocaleLowerCase('id-ID').replace(/\s+/g, '')]
                || nameWithoutPrefix.toLocaleUpperCase('id-ID');
            return `KEC. ${displayName}`;
        }
        name = name.toLocaleUpperCase('id-ID');
        return `${kind}. ${name.replace(/^(DESA|DS\.?|KELURAHAN|KEL\.?)\s*/i, '')}`;
    };

    const normalizeDistrict = (value) => normalizeRegionName(value).replace(/\s+/g, '');

    const getGroup = (name) => {
        if (!groups.has(name)) groups.set(name, { selected: {}, inputs: {} });
        return groups.get(name);
    };

    const regionsFor = async (level, group) => {
        const data = await regionDataPromise;
        if (level === 'regency') return data.regencies;
        if (level === 'district') {
            if (!group.selected.regency) throw new Error('Pilih Kabupaten/Kota terlebih dahulu.');
            return group.selected.regency.districts;
        }
        if (!group.selected.district) throw new Error('Pilih Kecamatan terlebih dahulu.');
        return group.selected.district.villages;
    };

    const itemsFor = (level, items) => items.flatMap((item) => {
        if (level !== 'village') {
            return [{ item, kind: '', value: formatRegion(item, level) }];
        }
        const kind = String(item.type || '').toLocaleUpperCase('id-ID').includes('KELURAHAN') ? 'KEL' : 'DS';
        return [{ item, kind, value: formatRegion(item, level, kind) }];
    });

    const restoreGroup = async (group, levelToLoad) => {
        const regencyInput = group.inputs.regency;
        if (!group.selected.regency && regencyInput.value.trim()) {
            const candidates = (await regionsFor('regency', group))
                .filter((item) => (
                    normalize(formatRegion(item, 'regency')) === normalize(regencyInput.value)
                    || normalizeRegionName(formatRegion(item, 'regency')) === normalizeRegionName(regencyInput.value)
                ));
            if (candidates.length !== 1) {
                throw new Error('Kabupaten/Kota tersimpan tidak dapat dicocokkan secara unik. Pilih ulang dari daftar.');
            }
            group.selected.regency = candidates[0];
            regencyInput.value = formatRegion(candidates[0], 'regency');
        }

        const districtInput = group.inputs.district;
        if (levelToLoad === 'village' && !group.selected.district && districtInput.value.trim() && group.selected.regency) {
            const candidates = (await regionsFor('district', group))
                .filter((item) => normalizeDistrict(formatRegion(item, 'district')) === normalizeDistrict(districtInput.value));
            if (candidates.length !== 1) {
                throw new Error('Kecamatan tersimpan tidak ditemukan pada Kabupaten/Kota yang dipilih. Pilih ulang dari daftar.');
            }
            group.selected.district = candidates[0];
            districtInput.value = formatRegion(candidates[0], 'district');
        }

    };

    const attach = (input) => {
        const level = input.dataset.indonesiaRegion;
        const groupName = input.dataset.indonesiaGroup;
        const group = getGroup(groupName);
        const optionsElement = document.getElementById(input.getAttribute('aria-controls'));
        const initialValue = input.value.trim();
        group.inputs[level] = input;

        let filteredItems = [];
        let activeIndex = -1;
        let loading = false;

        const hideOptions = () => {
            optionsElement.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            activeIndex = -1;
        };

        const showMessage = (message) => {
            optionsElement.replaceChildren();
            const emptyMessage = document.createElement('div');
            emptyMessage.className = 'country-combobox-empty';
            emptyMessage.textContent = message;
            optionsElement.append(emptyMessage);
            optionsElement.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        };

        const selectItem = (option) => {
            input.value = option.value;
            group.selected[level] = option.item;
            input.setCustomValidity('');
            if (level === 'regency') {
                group.selected.district = null;
                group.selected.village = null;
                group.inputs.district.value = '';
                group.inputs.village.value = '';
            } else if (level === 'district') {
                group.selected.village = null;
                group.inputs.village.value = '';
            }
            hideOptions();
            input.focus();
        };

        const renderOptions = async () => {
            if (loading) return;
            loading = true;
            showMessage('Memuat daftar wilayah Indonesia…');
            try {
                if (level !== 'regency') await restoreGroup(group, level);
                const items = await regionsFor(level, group);
                const query = normalize(input.value);
                filteredItems = itemsFor(level, items)
                    .filter((option) => (
                        normalize(option.value).includes(query)
                        || normalize(String(option.item.name || '')).includes(query)
                    ))
                    .slice(0, 20);
                optionsElement.replaceChildren();
                activeIndex = -1;

                if (filteredItems.length === 0) {
                    showMessage('Wilayah tidak ditemukan');
                    return;
                }

                filteredItems.forEach((option, index) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'country-combobox-option';
                    button.id = `${optionsElement.id}-option-${index}`;
                    button.setAttribute('role', 'option');
                    button.setAttribute('aria-selected', 'false');
                    const label = document.createElement('span');
                    label.className = 'indonesia-region-option-label';
                    label.textContent = option.value;
                    button.append(label);
                    if (level === 'regency') {
                        const province = document.createElement('span');
                        province.className = 'indonesia-region-option-meta';
                        province.textContent = String(option.item.province).toLocaleUpperCase('id-ID');
                        button.append(province);
                    }
                    button.addEventListener('mousedown', (event) => event.preventDefault());
                    button.addEventListener('click', () => selectItem(option));
                    optionsElement.append(button);
                });
                optionsElement.hidden = false;
                input.setAttribute('aria-expanded', 'true');
            } catch (error) {
                input.setCustomValidity('');
                showMessage(error.message || 'Data wilayah lokal gagal dimuat.');
            } finally {
                loading = false;
            }
        };

        const setActiveOption = (index) => {
            const options = optionsElement.querySelectorAll('[role=option]');
            if (options.length === 0) return;
            activeIndex = (index + options.length) % options.length;
            options.forEach((option, optionIndex) => {
                option.setAttribute('aria-selected', optionIndex === activeIndex ? 'true' : 'false');
            });
            input.setAttribute('aria-activedescendant', options[activeIndex].id);
            options[activeIndex].scrollIntoView({ block: 'nearest' });
        };

        input.addEventListener('input', () => {
            group.selected[level] = null;
            if (level === 'regency') {
                group.selected.district = null;
                group.selected.village = null;
                group.inputs.district.value = '';
                group.inputs.village.value = '';
            } else if (level === 'district') {
                group.selected.village = null;
                group.inputs.village.value = '';
            }
            input.setCustomValidity('');
            void renderOptions();
        });
        input.addEventListener('focus', () => void renderOptions());
        input.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                if (optionsElement.hidden) void renderOptions();
                setActiveOption(activeIndex + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                if (optionsElement.hidden) void renderOptions();
                setActiveOption(activeIndex < 0 ? 0 : activeIndex - 1);
            } else if (event.key === 'Enter' && !optionsElement.hidden && activeIndex >= 0) {
                event.preventDefault();
                selectItem(filteredItems[activeIndex]);
            } else if (event.key === 'Escape') {
                hideOptions();
            }
        });
        input.addEventListener('blur', () => {
            window.setTimeout(() => {
                const unchangedLegacyValue = input.value.trim() === initialValue && initialValue !== '';
                const currentSelection = group.selected[level];
                const isSelected = currentSelection && input.value === formatRegion(currentSelection, level, level === 'village'
                    ? input.value.trim().toLocaleUpperCase('id-ID').startsWith('KEL') ? 'KEL' : 'DS'
                    : 'DS');
                if (!isSelected && !unchangedLegacyValue && input.value.trim()) {
                    input.setCustomValidity('Pilih wilayah dari daftar yang tersedia.');
                }
                hideOptions();
            }, 120);
        });
        input.form?.addEventListener('submit', (event) => {
            const unchangedLegacyValue = input.value.trim() === initialValue && initialValue !== '';
            const currentSelection = group.selected[level];
            const isSelected = currentSelection && input.value === formatRegion(currentSelection, level, level === 'village'
                ? input.value.trim().toLocaleUpperCase('id-ID').startsWith('KEL') ? 'KEL' : 'DS'
                : 'DS');
            if (!isSelected && !unchangedLegacyValue) {
                input.setCustomValidity('Pilih wilayah dari daftar yang tersedia.');
                event.preventDefault();
                input.reportValidity();
            }
        });
        document.addEventListener('click', (event) => {
            if (!optionsElement.parentElement.contains(event.target)) hideOptions();
        });
    };

    inputs.forEach(attach);
})();
