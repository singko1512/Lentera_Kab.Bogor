(() => {
    const inputs = document.querySelectorAll('[data-country-combobox]');

    inputs.forEach((input) => {
        const optionsElement = document.getElementById(input.getAttribute('aria-controls'));
        const countries = JSON.parse(input.dataset.countries || '[]');
        const initialValue = input.value.trim().toLocaleUpperCase('id-ID');
        input.value = initialValue === 'TIONGKOK' || initialValue === 'REPUBLIK RAKYAT CHINA'
            ? 'CHINA'
            : initialValue;
        let filteredCountries = [];
        let activeIndex = -1;

        const normalize = (value) => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase();
        const aliases = { CHINA: ['tiongkok', 'republik rakyat china'] };
        const matchingCountry = (value) => countries.find((country) => (
            normalize(country) === normalize(value.trim())
            || (aliases[country] || []).includes(normalize(value.trim()))
        ));

        const hideOptions = () => {
            optionsElement.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            activeIndex = -1;
        };

        const chooseCountry = (country) => {
            input.value = country;
            input.setCustomValidity('');
            hideOptions();
            input.focus();
        };

        const renderOptions = () => {
            const query = normalize(input.value.trim());
            filteredCountries = countries.filter((country) => (
                normalize(country).includes(query)
                || (aliases[country] || []).some((alias) => normalize(alias).includes(query))
            )).slice(0, 12);
            optionsElement.replaceChildren();
            activeIndex = -1;

            if (filteredCountries.length === 0) {
                const emptyMessage = document.createElement('div');
                emptyMessage.className = 'country-combobox-empty';
                emptyMessage.textContent = 'Negara tidak ditemukan';
                optionsElement.append(emptyMessage);
            } else {
                filteredCountries.forEach((country, index) => {
                    const option = document.createElement('button');
                    option.type = 'button';
                    option.className = 'country-combobox-option';
                    option.id = `${optionsElement.id}-option-${index}`;
                    option.setAttribute('role', 'option');
                    option.setAttribute('aria-selected', 'false');
                    option.textContent = country;
                    option.addEventListener('mousedown', (event) => event.preventDefault());
                    option.addEventListener('click', () => chooseCountry(country));
                    optionsElement.append(option);
                });
            }

            optionsElement.hidden = false;
            input.setAttribute('aria-expanded', 'true');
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
            input.setCustomValidity(input.value !== '' && !matchingCountry(input.value)
                ? 'Pilih negara dari daftar yang tersedia.'
                : '');
            renderOptions();
        });
        input.addEventListener('focus', renderOptions);
        input.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                if (optionsElement.hidden) renderOptions();
                setActiveOption(activeIndex + 1);
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                if (optionsElement.hidden) renderOptions();
                setActiveOption(activeIndex < 0 ? 0 : activeIndex - 1);
            } else if (event.key === 'Enter' && !optionsElement.hidden && activeIndex >= 0) {
                event.preventDefault();
                chooseCountry(filteredCountries[activeIndex]);
            } else if (event.key === 'Escape') {
                hideOptions();
            }
        });
        input.addEventListener('blur', () => {
            const matchedCountry = matchingCountry(input.value);
            if (matchedCountry) input.value = matchedCountry;
            input.setCustomValidity(input.value !== '' && !matchedCountry
                ? 'Pilih negara dari daftar yang tersedia.'
                : '');
            window.setTimeout(hideOptions, 120);
        });
        input.form?.addEventListener('submit', (event) => {
            if (input.disabled) return;

            const matchedCountry = matchingCountry(input.value);
            if (matchedCountry) {
                input.value = matchedCountry;
                input.setCustomValidity('');
            } else {
                input.setCustomValidity('Pilih negara dari daftar yang tersedia.');
                event.preventDefault();
                input.reportValidity();
            }
        });

        document.addEventListener('click', (event) => {
            if (!optionsElement.parentElement.contains(event.target)) hideOptions();
        });
    });
})();
