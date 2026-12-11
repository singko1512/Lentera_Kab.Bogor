(() => {
    const operatorPrefixes = [
        { prefix: '085154', key: 'byu', name: 'by.U', mark: 'by.U' },
        { prefix: '085155', key: 'byu', name: 'by.U', mark: 'by.U' },
        { prefix: '085156', key: 'byu', name: 'by.U', mark: 'by.U' },
        { prefix: '085157', key: 'byu', name: 'by.U', mark: 'by.U' },
        { prefix: '085159', key: 'byu', name: 'by.U', mark: 'by.U' },
        { prefix: '085191', key: 'byu', name: 'by.U', mark: 'by.U' },
        ...['0811', '0812', '0813', '0821', '0822', '0823', '0825', '0851', '0852', '0853']
            .map((prefix) => ({ prefix, key: 'telkomsel', name: 'Telkomsel', mark: 'TSEL' })),
        ...['0814', '0815', '0816', '0855', '0856', '0857', '0858']
            .map((prefix) => ({ prefix, key: 'indosat', name: 'Indosat', mark: 'IM3' })),
        ...['0817', '0818', '0819', '0859', '0877', '0878']
            .map((prefix) => ({ prefix, key: 'xl', name: 'XL', mark: 'XL' })),
        ...['0831', '0832', '0833', '0838', '0876']
            .map((prefix) => ({ prefix, key: 'axis', name: 'AXIS', mark: 'AXIS' })),
        ...['0890', '0895', '0896', '0897', '0898', '0899']
            .map((prefix) => ({ prefix, key: 'tri', name: 'Tri', mark: '3' })),
        ...['0881', '0882', '0883', '0884', '0885', '0886', '0887', '0888', '0889']
            .map((prefix) => ({ prefix, key: 'smartfren', name: 'Smartfren', mark: 'SF' })),
    ].sort((left, right) => right.prefix.length - left.prefix.length);

    document.querySelectorAll('[data-mobile-operator-input]').forEach((input) => {
        const container = input.closest('.mobile-operator-control');
        const badge = container?.querySelector('[data-mobile-operator-badge]');
        if (!badge) {
            return;
        }

        const mark = badge.querySelector('.mobile-operator-mark');
        const name = badge.querySelector('.mobile-operator-name');
        const updateOperator = () => {
            const digits = input.value.replace(/\D/g, '');
            const localNumber = digits.startsWith('62') ? `0${digits.slice(2)}` : digits;
            const operator = operatorPrefixes.find(({ prefix }) => localNumber.startsWith(prefix));
            badge.hidden = !operator;
            if (operator) {
                badge.dataset.operator = operator.key;
                mark.textContent = operator.mark;
                name.textContent = operator.name;
            } else {
                delete badge.dataset.operator;
                mark.textContent = '';
                name.textContent = '';
            }
        };

        input.setAttribute('inputmode', 'numeric');
        input.setAttribute('pattern', '[0-9]+');
        input.addEventListener('input', () => {
            input.value = input.value.replace(/\D/g, '');
            updateOperator();
        });
        updateOperator();
    });
})();
