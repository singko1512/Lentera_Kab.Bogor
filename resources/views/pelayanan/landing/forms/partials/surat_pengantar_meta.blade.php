<div class="flex flex-col gap-stack-sm md:col-span-2 mt-2 p-4 sm:p-5 rounded-xl bg-surface-container-low/60 border border-outline-variant/40">
    <div class="flex items-center gap-2 border-b border-outline-variant/30 pb-2">
        <span class="material-symbols-outlined text-primary text-[20px]">description</span>
        <div>
            <h3 class="font-label-md text-label-md text-primary font-bold">Detail Surat Pengajuan / Pengantar yang Diunggah <span class="text-xs font-normal text-on-surface-variant">(Opsional)</span></h3>
            <p class="font-caption text-caption text-on-surface-variant">Isi sesuai data yang tertera pada Surat Permohonan / Pengantar resmi dari kampus, sekolah, atau instansi Anda. Boleh dikosongkan jika pengajuan individu tanpa surat pengantar instansi.</p>
        </div>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-1">
        <div class="flex flex-col gap-1">
            <label class="font-label-md text-label-md text-on-surface">Nomor Surat Pengajuan</label>
            <input type="text" name="nomor_surat_pengantar" class="rounded-lg border-outline-variant bg-surface-bright focus:border-secondary focus:ring focus:ring-secondary/20 font-body-md text-body-md p-2.5 text-on-surface" placeholder="Contoh: B/19273/UN37.1.9/KM.07/2026">
        </div>
        <div class="flex flex-col gap-1">
            <label class="font-label-md text-label-md text-on-surface">Tanggal Surat Pengajuan</label>
            <input type="date" name="tanggal_surat_pengantar" class="rounded-lg border-outline-variant bg-surface-bright focus:border-secondary focus:ring focus:ring-secondary/20 font-body-md text-body-md p-2.5 text-on-surface">
        </div>
        <div class="flex flex-col gap-1 md:col-span-2">
            <label class="font-label-md text-label-md text-on-surface">Perihal Surat Pengajuan</label>
            <input type="text" name="perihal_surat_pengantar" class="rounded-lg border-outline-variant bg-surface-bright focus:border-secondary focus:ring focus:ring-secondary/20 font-body-md text-body-md p-2.5 text-on-surface" placeholder="Contoh: Permohonan Izin Penelitian / Permohonan PKL / Magang">
        </div>
        <div class="flex flex-col gap-1">
            <label class="font-label-md text-label-md text-on-surface">Jabatan Penandatangan Surat</label>
            <input type="text" name="penandatangan_jabatan" class="rounded-lg border-outline-variant bg-surface-bright focus:border-secondary focus:ring focus:ring-secondary/20 font-body-md text-body-md p-2.5 text-on-surface" placeholder="Contoh: Dekan Fakultas Ekonomi / Rektor / Kaprodi / Wakil Rektor / Kepala Sekolah">
            <span class="font-caption text-caption text-on-surface-variant">Sertakan nama fakultas/kampus/sekolah agar tertulis lengkap di surat & tembusan.</span>
        </div>
        <div class="flex flex-col gap-1">
            <label class="font-label-md text-label-md text-on-surface">Nama Penandatangan Surat (Penanggung Jawab)</label>
            <input type="text" name="penandatangan_nama" class="rounded-lg border-outline-variant bg-surface-bright focus:border-secondary focus:ring focus:ring-secondary/20 font-body-md text-body-md p-2.5 text-on-surface" placeholder="Contoh: Dr. RETNO MARTANTI ENDAH LESTARI, SE., M.Si">
            <span class="font-caption text-caption text-on-surface-variant">Nama pejabat beserta gelar yang menandatangani surat pengajuan.</span>
        </div>
    </div>
</div>
