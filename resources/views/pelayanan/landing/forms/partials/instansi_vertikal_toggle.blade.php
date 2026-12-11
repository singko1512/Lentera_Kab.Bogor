<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectDinas = document.querySelector('select[name="dinas_id"]');

    // Ubah select[name="dinas_id"] menjadi searchable custom dropdown agar popup rapi & tidak melebar keluar card
    if (selectDinas && !selectDinas.dataset.enhanced) {
        selectDinas.dataset.enhanced = 'true';
        selectDinas.classList.add('sr-only');
        selectDinas.setAttribute('tabindex', '-1');

        const wrapper = document.createElement('div');
        wrapper.className = 'relative w-full';
        selectDinas.parentNode.insertBefore(wrapper, selectDinas);
        wrapper.appendChild(selectDinas);

        const trigger = document.createElement('button');
        trigger.type = 'button';
        trigger.className = 'w-full flex items-center justify-between gap-2 text-left rounded-lg border border-outline-variant bg-surface-bright focus:border-secondary focus:ring focus:ring-secondary/20 font-body-md text-body-md p-3 text-on-surface cursor-pointer';
        trigger.innerHTML = `<span class="truncate" id="dinas-selected-label">-- Pilih Instansi / Dinas --</span><span class="material-symbols-outlined text-[20px] text-on-surface-variant shrink-0">expand_more</span>`;
        wrapper.appendChild(trigger);

        const dropdown = document.createElement('div');
        dropdown.className = 'hidden absolute left-0 right-0 bottom-full mb-1.5 z-50 bg-white border border-outline-variant/80 rounded-xl shadow-xl overflow-hidden';
        dropdown.innerHTML = `
            <div class="p-2 border-b border-outline-variant/40 bg-surface-container-low">
                <input type="text" placeholder="Cari nama instansi / dinas..." class="w-full px-3 py-2 text-sm rounded-lg border border-outline-variant/60 bg-white focus:border-primary focus:ring focus:ring-primary/20 outline-none" autocomplete="off">
            </div>
            <ul class="max-h-56 overflow-y-auto divide-y divide-outline-variant/20 text-sm"></ul>
        `;
        wrapper.appendChild(dropdown);

        const labelSpan = trigger.querySelector('#dinas-selected-label');
        const searchInput = dropdown.querySelector('input');
        const listEl = dropdown.querySelector('ul');

        function updateTriggerLabel() {
            const selectedOpt = selectDinas.options[selectDinas.selectedIndex];
            labelSpan.textContent = selectedOpt ? selectedOpt.textContent.trim() : '-- Pilih Instansi / Dinas --';
        }

        function renderOptions(filter = '') {
            const q = filter.trim().toLowerCase();
            listEl.innerHTML = '';
            let matchCount = 0;

            Array.from(selectDinas.options).forEach((opt) => {
                if (opt.value === '') return;
                const text = opt.textContent.trim();
                if (q && !text.toLowerCase().includes(q)) return;

                matchCount++;
                const li = document.createElement('li');
                const isSelected = selectDinas.value === opt.value;
                li.className = `px-3.5 py-2.5 cursor-pointer transition-colors whitespace-normal break-words leading-snug ${isSelected ? 'bg-primary/10 text-primary font-semibold' : 'text-on-surface hover:bg-surface-container-low'}`;
                li.textContent = text;
                li.addEventListener('click', () => {
                    selectDinas.value = opt.value;
                    selectDinas.dispatchEvent(new Event('change', { bubbles: true }));
                    updateTriggerLabel();
                    dropdown.classList.add('hidden');
                });
                listEl.appendChild(li);
            });

            if (matchCount === 0) {
                const emptyLi = document.createElement('li');
                emptyLi.className = 'px-3.5 py-3 text-center text-xs text-on-surface-variant';
                emptyLi.textContent = 'Instansi tidak ditemukan.';
                listEl.appendChild(emptyLi);
            }
        }

        trigger.addEventListener('click', () => {
            const isHidden = dropdown.classList.contains('hidden');
            dropdown.classList.toggle('hidden');
            if (isHidden) {
                searchInput.value = '';
                renderOptions();
                setTimeout(() => searchInput.focus(), 30);
            }
        });

        searchInput.addEventListener('input', () => renderOptions(searchInput.value));

        document.addEventListener('click', (e) => {
            if (!wrapper.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });

        updateTriggerLabel();
    }

    // Validasi semua field wajib (*) di step aktif sebelum pindah ke step berikutnya
    const btnNext = document.getElementById('btn-next');
    if (btnNext) {
        btnNext.addEventListener('click', function (e) {
            const activeStep = document.querySelector('.step-content:not(.hidden)');
            if (!activeStep) return;

            const requiredFields = activeStep.querySelectorAll('input[required]:not(:disabled), select[required]:not(:disabled), textarea[required]:not(:disabled)');
            for (const field of requiredFields) {
                if (!field.checkValidity()) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Data Belum Lengkap',
                            text: 'Harap lengkapi semua kolom bertanda wajib (*) pada langkah ini sebelum melanjutkan.',
                            confirmButtonColor: '#115cb9',
                            confirmButtonText: 'OK, Lengkapi'
                        }).then(() => {
                            if (field === selectDinas) {
                                selectDinas.nextElementSibling?.focus();
                            } else {
                                field.focus();
                                if (typeof field.reportValidity === 'function') {
                                    field.reportValidity();
                                }
                            }
                        });
                    } else {
                        alert('Harap lengkapi semua kolom bertanda wajib (*) pada langkah ini sebelum melanjutkan.');
                        field.focus();
                    }
                    return false;
                }
            }
        }, true);
    }

    // Jika ada field required di Step 1/2 yang belum diisi saat klik Kirim di Step 3,
    // otomatis pindah ke step tersebut & fokuskan field-nya agar tidak nge-stuck
    const parentForm = selectDinas ? selectDinas.closest('form') : document.querySelector('form');
    if (parentForm) {
        parentForm.addEventListener('invalid', function (e) {
            const invalidEl = e.target;
            const stepEl = invalidEl.closest('.step-content');
            if (stepEl && stepEl.classList.contains('hidden')) {
                e.preventDefault();
                document.querySelectorAll('.step-content').forEach(el => el.classList.add('hidden'));
                stepEl.classList.remove('hidden');
                setTimeout(() => {
                    invalidEl.focus();
                    if (typeof invalidEl.reportValidity === 'function') {
                        invalidEl.reportValidity();
                    }
                }, 50);
            }
        }, true);
    }
});
</script>
