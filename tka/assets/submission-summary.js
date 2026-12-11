(function () {
    'use strict';

    function getControlLabel(control) {
        const label = control.labels && control.labels[0];
        if (label) {
            const labelCopy = label.cloneNode(true);
            labelCopy.querySelectorAll('input, select, textarea, button, [role="listbox"], .required-mark').forEach(function (element) {
                element.remove();
            });
            const text = labelCopy.textContent.replace(/\s+/g, ' ').replace(/\s*\*\s*/g, ' ').trim();
            if (text) {
                return text;
            }
        }

        const fileSection = control.closest('.signature-upload, .epo-file, .partner-file, .accommodation-file, .repair-file');
        const sectionHeading = fileSection && fileSection.querySelector('h2, h3');
        if (sectionHeading) {
            return sectionHeading.textContent.replace(/\s+/g, ' ').replace(/\s*\*\s*/g, ' ').trim();
        }

        return control.name.replace(/^fields\[|\]$/g, '').replace(/[_-]+/g, ' ');
    }

    function getControlValue(control) {
        if (control instanceof HTMLInputElement && control.type === 'file') {
            return control.files.length
                ? Array.from(control.files).map(function (file) { return file.name; }).join(', ')
                : 'Belum dipilih';
        }

        if (control instanceof HTMLSelectElement) {
            return Array.from(control.selectedOptions).map(function (option) {
                return option.textContent.trim();
            }).filter(Boolean).join(', ') || 'Belum diisi';
        }

        if (control instanceof HTMLInputElement && control.type === 'checkbox') {
            return control.checked ? 'Ya' : 'Tidak';
        }

        if (control instanceof HTMLInputElement && control.type === 'radio') {
            const label = control.labels && control.labels[0];
            return control.checked && label ? label.textContent.trim() : '';
        }

        const dateInput = control._flatpickr && control._flatpickr.altInput;
        const value = dateInput ? dateInput.value.trim() : control.value.trim();
        return value || 'Belum diisi';
    }

    function updateSummary(form, list) {
        list.replaceChildren();
        const ignoredTypes = ['hidden', 'submit', 'button', 'reset', 'image'];
        const processedRadioGroups = new Set();
        const personGroups = new Map();
        const personGroupSelector = form.dataset.summaryPersonGroups;
        const controls = Array.from(form.elements).filter(function (control) {
            return (control instanceof HTMLInputElement
                || control instanceof HTMLSelectElement
                || control instanceof HTMLTextAreaElement)
                && !control.disabled
                && !ignoredTypes.includes(control.type)
                && control.name !== 'csrf'
                && !control.closest('[hidden]');
        });

        controls.forEach(function (control) {
            if (control instanceof HTMLInputElement && control.type === 'radio') {
                if (processedRadioGroups.has(control.name)) {
                    return;
                }
                processedRadioGroups.add(control.name);
                const selectedControl = controls.find(function (item) {
                    return item instanceof HTMLInputElement
                        && item.type === 'radio'
                        && item.name === control.name
                        && item.checked;
                });
                if (!selectedControl) {
                    return;
                }
                control = selectedControl;
            }

            const value = getControlValue(control);
            if (value === '') {
                return;
            }

            const row = document.createElement('div');
            row.className = 'submission-summary-row';
            const label = document.createElement('dt');
            label.textContent = getControlLabel(control);
            const detail = document.createElement('dd');
            detail.textContent = value;
            row.append(label, detail);

            const personCard = personGroupSelector && control.closest(personGroupSelector);
            if (personCard) {
                let personGroup = personGroups.get(personCard);
                if (!personGroup) {
                    personGroup = document.createElement('section');
                    personGroup.className = 'submission-summary-person';
                    const heading = document.createElement('h4');
                    heading.className = 'submission-summary-person-title';
                    const cardHeading = personCard.querySelector('h2, h3');
                    heading.textContent = cardHeading ? cardHeading.textContent.trim() : 'Data per orang';
                    const fields = document.createElement('div');
                    fields.className = 'submission-summary-person-fields';
                    personGroup.append(heading, fields);
                    personGroups.set(personCard, fields);
                    list.append(personGroup);
                }
                personGroups.get(personCard).append(row);
            } else {
                list.append(row);
            }
        });

        if (!list.childElementCount) {
            const emptyMessage = document.createElement('div');
            emptyMessage.className = 'submission-summary-empty';
            const emptyLabel = document.createElement('dt');
            emptyLabel.textContent = 'Ringkasan';
            const emptyValue = document.createElement('dd');
            emptyValue.textContent = 'Tidak ada data untuk ditampilkan.';
            emptyMessage.append(emptyLabel, emptyValue);
            list.append(emptyMessage);
        }
    }

    document.querySelectorAll('.submit-confirm-overlay').forEach(function (modal) {
        const form = modal.previousElementSibling;
        const summary = modal.querySelector('.submission-summary-list');
        const sendButton = modal.querySelector('#submit-confirm-accept');
        const closeButtons = modal.querySelectorAll('#submit-confirm-cancel, [data-summary-close]');
        const dialog = modal.querySelector('[role="dialog"]');

        if (!(form instanceof HTMLFormElement) || !summary || !sendButton || !dialog) {
            return;
        }

        let confirmed = false;
        let previousFocus = null;

        function closeModal() {
            modal.classList.remove('visible');
            modal.setAttribute('aria-hidden', 'true');
            document.body.style.overflow = '';
            if (previousFocus instanceof HTMLElement) {
                previousFocus.focus();
            }
        }

        function openModal() {
            updateSummary(form, summary);
            previousFocus = document.activeElement;
            modal.classList.add('visible');
            modal.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
            modal.querySelector('[data-summary-close]').focus();
        }

        form.addEventListener('submit', function (event) {
            if (confirmed) {
                confirmed = false;
                return;
            }

            event.preventDefault();
            openModal();
        });

        closeButtons.forEach(function (button) {
            button.addEventListener('click', closeModal);
        });

        sendButton.addEventListener('click', function () {
            if (!form.reportValidity()) {
                return;
            }
            confirmed = true;
            form.requestSubmit();
        });

        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                closeModal();
            }
        });

        dialog.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeModal();
                return;
            }

            if (event.key !== 'Tab') {
                return;
            }

            const focusableElements = Array.from(dialog.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'));
            if (!focusableElements.length) {
                return;
            }

            const firstElement = focusableElements[0];
            const lastElement = focusableElements[focusableElements.length - 1];
            if (event.shiftKey && document.activeElement === firstElement) {
                event.preventDefault();
                lastElement.focus();
            } else if (!event.shiftKey && document.activeElement === lastElement) {
                event.preventDefault();
                firstElement.focus();
            }
        });
    });
})();
