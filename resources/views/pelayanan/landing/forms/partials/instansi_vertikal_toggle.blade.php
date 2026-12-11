<div id="checkbox-wrap-instansi-vertikal" class="mb-2">
    <label class="inline-flex items-center gap-2 cursor-pointer select-none text-xs font-semibold text-on-surface-variant hover:text-primary transition-colors">
        <input type="checkbox" id="toggle-instansi-vertikal" class="sr-only">
        <span id="box-instansi-vertikal" class="w-4 h-4 rounded-[5px] flex items-center justify-center transition-colors shrink-0" style="border: 1.5px solid #94a3b8; background-color: #ffffff;">
            <svg id="check-instansi-vertikal" class="w-3 h-3 text-white transition-opacity" style="opacity: 0;" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
            </svg>
        </span>
        <span>Instansi Vertikal / Di Luar Pemkab Bogor (Isi Manual)</span>
    </label>
</div>
<div id="wrapper-instansi-vertikal" class="hidden mt-1">
    <input type="text" id="input-instansi-vertikal" name="tempat_kegiatan" class="w-full rounded-lg border-outline-variant bg-surface-bright focus:border-secondary focus:ring focus:ring-secondary/20 font-body-md text-body-md p-3 text-on-surface" placeholder="Ketik nama instansi vertikal, misal: Badan Pusat Statistik Kabupaten Bogor / Polres Bogor / ATR/BPN" disabled>
    <p class="text-[11px] text-on-surface-variant mt-1">Gunakan opsi ini khusus untuk instansi vertikal (BPS, Polres, Kodim, BPN, Kemenag, Pengadilan, dll.) atau lembaga di luar OPD Pemkab Bogor.</p>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const checkboxWrap = document.getElementById('checkbox-wrap-instansi-vertikal');
    const checkbox = document.getElementById('toggle-instansi-vertikal');
    const boxVisual = document.getElementById('box-instansi-vertikal');
    const checkVisual = document.getElementById('check-instansi-vertikal');
    const selectDinas = document.querySelector('select[name="dinas_id"]');
    const wrapperManual = document.getElementById('wrapper-instansi-vertikal');
    const inputManual = document.getElementById('input-instansi-vertikal');
    if (!checkboxWrap || !checkbox || !selectDinas || !wrapperManual || !inputManual) return;

    // Selalu posisikan checkbox di atas dropdown & freetext agar konsisten
    selectDinas.parentNode.insertBefore(checkboxWrap, selectDinas);

    function syncInstansiMode() {
        if (checkbox.checked) {
            if (boxVisual) {
                boxVisual.style.backgroundColor = '#2563eb';
                boxVisual.style.borderColor = '#2563eb';
            }
            if (checkVisual) checkVisual.style.opacity = '1';
            selectDinas.value = '';
            selectDinas.disabled = true;
            selectDinas.removeAttribute('required');
            selectDinas.classList.add('hidden');
            wrapperManual.classList.remove('hidden');
            inputManual.disabled = false;
            inputManual.setAttribute('required', 'required');
            inputManual.focus();
        } else {
            if (boxVisual) {
                boxVisual.style.backgroundColor = '#ffffff';
                boxVisual.style.borderColor = '#94a3b8';
            }
            if (checkVisual) checkVisual.style.opacity = '0';
            inputManual.value = '';
            inputManual.disabled = true;
            inputManual.removeAttribute('required');
            wrapperManual.classList.add('hidden');
            selectDinas.classList.remove('hidden');
            selectDinas.disabled = false;
            selectDinas.setAttribute('required', 'required');
        }
    }

    checkbox.addEventListener('change', syncInstansiMode);
});
</script>
