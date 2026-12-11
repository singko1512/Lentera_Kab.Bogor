@extends('pelayanan.layouts.dinas_stitch')

@section('title', 'Detail Pengajuan Magang')

@section('content')
<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto" x-data="{ previewModalOpen: false, previewUrl: '', previewTitle: '', previewExt: '' }">
    <!-- Page Header -->
    <div class="mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <a href="{{ route('dinas.applications.index') }}" class="text-on-surface-variant hover:text-primary transition-colors">
                    <span class="material-symbols-outlined">arrow_back</span>
                </a>
                <h1 class="text-display-sm font-display-sm text-on-surface">Detail Pengajuan</h1>
            </div>
            <p class="text-body-md text-on-surface-variant">Review dan verifikasi permohonan magang peserta</p>
        </div>
        
        <!-- Status Badge -->
        <div>
            @php
                $statusColor = 'bg-surface-container-high text-on-surface';
                if ($application->status == 'menunggu') $statusColor = 'bg-[#F59E0B]/10 text-[#F59E0B] border-[#F59E0B]/20';
                if ($application->status == 'diterima' || $application->status == 'aktif') $statusColor = 'bg-primary/10 text-primary border-primary/20';
                if ($application->status == 'ditolak') $statusColor = 'bg-error/10 text-error border-error/20';
                if ($application->status == 'perlu_revisi') $statusColor = 'bg-amber-100 text-amber-800 border-amber-300';
            @endphp
            <span class="px-4 py-2 rounded-full border {{ $statusColor }} font-semibold text-sm flex items-center gap-2 shadow-sm">
                @if($application->status == 'menunggu')
                    <span class="w-2 h-2 rounded-full bg-current animate-pulse"></span>
                @endif
                {{ ucfirst($application->status) }}
            </span>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 bg-green-50 text-green-700 p-4 rounded-xl border border-green-200 flex items-center gap-2">
            <span class="material-symbols-outlined">check_circle</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <!-- Main Content: Applicant Details -->
        <div class="xl:col-span-2 space-y-6">
            @if($application->permohonanLayanan && $application->permohonanLayanan->statusMaster)
                @php
                    $kbKode = $application->permohonanLayanan->statusMaster->kode;
                    $kbNama = $application->permohonanLayanan->statusMaster->nama;
                    if (in_array($kbKode, ['disetujui', 'selesai'])) {
                        $bannerBg = 'bg-emerald-50 border-emerald-200 text-emerald-900';
                        $bannerIcon = 'verified';
                        $bannerIconColor = 'text-emerald-600';
                        $bannerDesc = 'Surat Rekomendasi Resmi Kesbangpol telah disetujui dan diterbitkan. Instansi Anda dapat segera memproses penerimaan dan penempatan bidang.';
                    } elseif ($kbKode == 'ditolak') {
                        $bannerBg = 'bg-red-50 border-red-200 text-red-900';
                        $bannerIcon = 'cancel';
                        $bannerIconColor = 'text-red-600';
                        $bannerDesc = 'Permohonan Rekomendasi telah DITOLAK oleh Kesbangpol. ' . ($application->permohonanLayanan->keterangan ? 'Alasan: ' . $application->permohonanLayanan->keterangan : '');
                    } elseif ($kbKode == 'perlu_revisi') {
                        $bannerBg = 'bg-orange-50 border-orange-200 text-orange-900';
                        $bannerIcon = 'history_edu';
                        $bannerIconColor = 'text-orange-600';
                        $bannerDesc = 'Permohonan ini sedang dalam proses perbaikan/revisi berkas oleh pemohon sesuai catatan Kesbangpol: ' . ($application->permohonanLayanan->keterangan ?? '-');
                    } else {
                        $bannerBg = 'bg-amber-50 border-amber-200 text-amber-900';
                        $bannerIcon = 'pending_actions';
                        $bannerIconColor = 'text-amber-600';
                        $bannerDesc = 'Pengajuan ini telah masuk ke sistem dan memotong kuota instansi Anda, namun status Surat Rekomendasi masih menunggu verifikasi berkas di Bakesbangpol Kab. Bogor.';
                    }
                @endphp
                <div class="p-4 rounded-2xl border {{ $bannerBg }} flex items-start gap-3.5 shadow-xs">
                    <span class="material-symbols-outlined {{ $bannerIconColor }} text-2xl mt-0.5">{{ $bannerIcon }}</span>
                    <div class="flex-1">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-xs uppercase tracking-wider font-bold opacity-75">Status Kesbangpol</span>
                            <span class="font-bold text-sm bg-white/70 px-2 py-0.5 rounded border border-current/20">{{ $kbNama }}</span>
                        </div>
                        <p class="text-xs leading-relaxed opacity-90">{{ $bannerDesc }}</p>
                    </div>
                </div>
            @endif

            <!-- Data Diri Card -->
            <div class="bg-white rounded-2xl shadow-soft p-6 border border-outline-variant/30 relative overflow-hidden">
                <div class="absolute top-0 right-0 w-32 h-32 bg-primary/5 rounded-bl-full -z-10"></div>
                <h3 class="text-title-md font-title-md text-on-surface mb-6 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">person</span>
                    Data Pemohon
                </h3>
                
                <div class="flex flex-col sm:flex-row gap-6 mb-6 pb-6 border-b border-outline-variant/40">
                    <div class="w-20 h-20 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold text-2xl border-2 border-primary/20 flex-shrink-0">
                        {{ strtoupper(substr($application->user->nama ?? ($application->user->name ?? 'P'), 0, 1)) }}
                    </div>
                    <div class="flex-1">
                        <h4 class="text-title-lg font-title-lg text-on-surface mb-1">{{ $application->user->nama ?? ($application->user->name ?? 'User Tidak Ditemukan') }}</h4>
                        <div class="flex flex-wrap gap-3 mt-2">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-surface-container-low rounded-lg text-sm text-on-surface-variant border border-outline-variant/50">
                                <span class="material-symbols-outlined text-[16px]">school</span>
                                {{ $application->user->asal_instansi ?? ($application->instansi_asal ?? '-') }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-surface-container-low rounded-lg text-sm text-on-surface-variant border border-outline-variant/50">
                                <span class="material-symbols-outlined text-[16px]">badge</span>
                                {{ $application->user->nim ?? ($application->nim_nis ?? '-') }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <p class="text-label-sm text-on-surface-variant mb-1">Email</p>
                        <p class="text-body-md text-on-surface font-medium flex items-center gap-2">
                            <span class="material-symbols-outlined text-[16px] text-primary">mail</span>
                            {{ $application->user->email ?? '-' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-label-sm text-on-surface-variant mb-1">No. WhatsApp</p>
                        <p class="text-body-md text-on-surface font-medium flex items-center gap-2">
                            <span class="material-symbols-outlined text-[16px] text-primary">call</span>
                            {{ $application->user->no_hp ?? '-' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-label-sm text-on-surface-variant mb-1">Jurusan / Program Studi</p>
                        <p class="text-body-md text-on-surface font-medium">{{ $application->user->program_studi ?? ($application->jurusan ?? '-') }}</p>
                    </div>
                    <div>
                        <p class="text-label-sm text-on-surface-variant mb-1">Alamat Domisili</p>
                        <p class="text-body-md text-on-surface font-medium">{{ $application->user->alamat ?? ($application->alamat ?? '-') }}</p>
                    </div>
                </div>
            </div>

            <!-- Dokumen Lampiran Card -->
            <div class="bg-white rounded-2xl shadow-soft p-6 border border-outline-variant/30">
                <h3 class="text-title-md font-title-md text-on-surface mb-6 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">folder_open</span>
                    Dokumen Lampiran Pengajuan
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @if($application->permohonanLayanan && $application->permohonanLayanan->file_surat_final)
                    <div class="flex items-center justify-between p-3 border border-emerald-300 bg-emerald-50/50 rounded-xl hover:bg-emerald-50 transition-colors">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-emerald-600">verified</span>
                            <div>
                                <p class="text-body-sm font-semibold text-on-surface">Surat Rekomendasi Kesbangpol (Final)</p>
                                <p class="text-[11px] text-emerald-700">Telah ditandatangani / TTE</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="previewUrl = '{{ route('surat.pdf', $application->permohonanLayanan->id) }}'; previewTitle = 'Surat Rekomendasi Kesbangpol (Final)'; previewExt = 'pdf'; previewModalOpen = true" class="text-primary hover:text-primary-dark font-medium text-sm flex items-center gap-1 bg-white border border-emerald-200 px-3 py-1.5 rounded-lg transition-colors shadow-xs">
                                <span class="material-symbols-outlined text-[16px]">visibility</span> Lihat
                            </button>
                            <a href="{{ route('surat.pdf', $application->permohonanLayanan->id) }}" target="_blank" class="text-primary hover:text-primary-dark p-1.5 rounded-lg hover:bg-emerald-100 transition-colors" title="Buka di Tab Baru">
                                <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                            </a>
                        </div>
                    </div>
                    @elseif($application->permohonanLayanan && $application->permohonanLayanan->statusMaster && in_array($application->permohonanLayanan->statusMaster->kode, ['disetujui', 'selesai', 'diterima', 'aktif']))
                    <div class="flex items-center justify-between p-3 border border-amber-200 bg-amber-50/60 rounded-xl">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-amber-600">hourglass_top</span>
                            <div>
                                <p class="text-body-sm font-semibold text-amber-900">Surat Rekomendasi Kesbangpol</p>
                                <p class="text-[11px] text-amber-700">Sedang diproses / menunggu TTE Kesbangpol</p>
                            </div>
                        </div>
                        <span class="text-[11px] font-semibold text-amber-800 bg-amber-100 px-2.5 py-1 rounded-md border border-amber-300">
                            Menunggu TTE
                        </span>
                    </div>
                    @endif

                    @if($application->permohonanLayanan && $application->permohonanLayanan->file_ktp)
                    <div class="flex items-center justify-between p-3 border border-outline-variant/50 rounded-xl hover:bg-surface-container-low transition-colors">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-[#F59E0B]">badge</span>
                            <div>
                                <p class="text-body-sm font-semibold text-on-surface">KTP / Identitas</p>
                                <p class="text-[11px] text-on-surface-variant">Identitas Pemohon</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="previewUrl = '{{ route('berkas.preview', [$application->permohonan_layanan_id, 'file_ktp']) }}'; previewTitle = 'KTP / Identitas'; previewExt = '{{ strtolower(pathinfo($application->permohonanLayanan->file_ktp, PATHINFO_EXTENSION)) }}'; previewModalOpen = true" class="text-primary hover:text-primary-dark font-medium text-sm flex items-center gap-1 bg-primary/10 px-3 py-1.5 rounded-lg transition-colors">
                                <span class="material-symbols-outlined text-[16px]">visibility</span> Lihat
                            </button>
                            <a href="{{ route('berkas.preview', [$application->permohonan_layanan_id, 'file_ktp']) }}" target="_blank" class="text-primary hover:text-primary-dark p-1.5 rounded-lg hover:bg-primary/10 transition-colors" title="Buka di Tab Baru">
                                <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                            </a>
                        </div>
                    </div>
                    @endif

                    @php
                        $fileKtmVal = $application->permohonanLayanan?->file_ktm ?: ($application->permohonanLayanan?->file_kartu_pelajar ?: $application->permohonanLayanan?->file_id_card);
                    @endphp
                    @if($fileKtmVal)
                    <div class="flex items-center justify-between p-3 border border-outline-variant/50 rounded-xl hover:bg-surface-container-low transition-colors">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-[#8B5CF6]">badge</span>
                            <div>
                                <p class="text-body-sm font-semibold text-on-surface">KTM / Kartu Pelajar / ID Card</p>
                                <p class="text-[11px] text-on-surface-variant">Identitas Siswa/Mahasiswa/Pemohon</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="previewUrl = '{{ route('berkas.preview', [$application->permohonan_layanan_id, 'file_ktm']) }}'; previewTitle = 'KTM / Kartu Pelajar'; previewExt = '{{ strtolower(pathinfo($fileKtmVal, PATHINFO_EXTENSION)) }}'; previewModalOpen = true" class="text-primary hover:text-primary-dark font-medium text-sm flex items-center gap-1 bg-primary/10 px-3 py-1.5 rounded-lg transition-colors">
                                <span class="material-symbols-outlined text-[16px]">visibility</span> Lihat
                            </button>
                            <a href="{{ route('berkas.preview', [$application->permohonan_layanan_id, 'file_ktm']) }}" target="_blank" class="text-primary hover:text-primary-dark p-1.5 rounded-lg hover:bg-primary/10 transition-colors" title="Buka di Tab Baru">
                                <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                            </a>
                        </div>
                    </div>
                    @endif

                    @php
                        $fileSuratPermohonan = $application->permohonanLayanan?->file_surat_permohonan;
                        $fileSuratPengantar = $application->permohonanLayanan?->file_surat_pengantar;
                        $isSameSurat = ($fileSuratPermohonan && $fileSuratPengantar && $fileSuratPermohonan === $fileSuratPengantar);
                    @endphp

                    @if($fileSuratPermohonan && !$isSameSurat)
                    <div class="flex items-center justify-between p-3 border border-outline-variant/50 rounded-xl hover:bg-surface-container-low transition-colors">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-[#F59E0B]">description</span>
                            <div>
                                <p class="text-body-sm font-semibold text-on-surface">Surat Permohonan</p>
                                <p class="text-[11px] text-on-surface-variant">Dari Perguruan Tinggi / Sekolah</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="previewUrl = '{{ route('berkas.preview', [$application->permohonan_layanan_id, 'file_surat_permohonan']) }}'; previewTitle = 'Surat Permohonan'; previewExt = '{{ strtolower(pathinfo($fileSuratPermohonan, PATHINFO_EXTENSION)) }}'; previewModalOpen = true" class="text-primary hover:text-primary-dark font-medium text-sm flex items-center gap-1 bg-primary/10 px-3 py-1.5 rounded-lg transition-colors">
                                <span class="material-symbols-outlined text-[16px]">visibility</span> Lihat
                            </button>
                            <a href="{{ route('berkas.preview', [$application->permohonan_layanan_id, 'file_surat_permohonan']) }}" target="_blank" class="text-primary hover:text-primary-dark p-1.5 rounded-lg hover:bg-primary/10 transition-colors" title="Buka di Tab Baru">
                                <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                            </a>
                        </div>
                    </div>
                    @endif

                    @if($fileSuratPengantar)
                    <div class="flex items-center justify-between p-3 border border-outline-variant/50 rounded-xl hover:bg-surface-container-low transition-colors">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-[#10B981]">assignment</span>
                            <div>
                                <p class="text-body-sm font-semibold text-on-surface">Surat Pengantar Asli</p>
                                <p class="text-[11px] text-on-surface-variant">Dari Instansi Pendidikan</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="previewUrl = '{{ route('berkas.preview', [$application->permohonan_layanan_id, 'file_surat_pengantar']) }}'; previewTitle = 'Surat Pengantar Asli'; previewExt = '{{ strtolower(pathinfo($fileSuratPengantar, PATHINFO_EXTENSION)) }}'; previewModalOpen = true" class="text-primary hover:text-primary-dark font-medium text-sm flex items-center gap-1 bg-primary/10 px-3 py-1.5 rounded-lg transition-colors">
                                <span class="material-symbols-outlined text-[16px]">visibility</span> Lihat
                            </button>
                            <a href="{{ route('berkas.preview', [$application->permohonan_layanan_id, 'file_surat_pengantar']) }}" target="_blank" class="text-primary hover:text-primary-dark p-1.5 rounded-lg hover:bg-primary/10 transition-colors" title="Buka di Tab Baru">
                                <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                            </a>
                        </div>
                    </div>
                    @endif

                    @if($application->permohonanLayanan && $application->permohonanLayanan->file_surat_lokasi)
                    <div class="flex items-center justify-between p-3 border border-outline-variant/50 rounded-xl hover:bg-surface-container-low transition-colors">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-[#0284C7]">holiday_village</span>
                            <div>
                                <p class="text-body-sm font-semibold text-on-surface">Surat Izin Lokasi Kegiatan</p>
                                <p class="text-[11px] text-on-surface-variant">Dari Lokasi Penelitian / Kegiatan</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="previewUrl = '{{ route('berkas.preview', [$application->permohonan_layanan_id, 'file_surat_lokasi']) }}'; previewTitle = 'Surat Lokasi Kegiatan'; previewExt = '{{ strtolower(pathinfo($application->permohonanLayanan->file_surat_lokasi, PATHINFO_EXTENSION)) }}'; previewModalOpen = true" class="text-primary hover:text-primary-dark font-medium text-sm flex items-center gap-1 bg-primary/10 px-3 py-1.5 rounded-lg transition-colors">
                                <span class="material-symbols-outlined text-[16px]">visibility</span> Lihat
                            </button>
                            <a href="{{ route('berkas.preview', [$application->permohonan_layanan_id, 'file_surat_lokasi']) }}" target="_blank" class="text-primary hover:text-primary-dark p-1.5 rounded-lg hover:bg-primary/10 transition-colors" title="Buka di Tab Baru">
                                <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                            </a>
                        </div>
                    </div>
                    @endif

                    @if($application->permohonanLayanan && $application->permohonanLayanan->file_proposal)
                    <div class="flex items-center justify-between p-3 border border-outline-variant/50 rounded-xl hover:bg-surface-container-low transition-colors">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-[#F59E0B]">menu_book</span>
                            <div>
                                <p class="text-body-sm font-semibold text-on-surface">Proposal Kegiatan</p>
                                <p class="text-[11px] text-on-surface-variant">Rencana Kegiatan Magang / Penelitian</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="previewUrl = '{{ route('berkas.preview', [$application->permohonan_layanan_id, 'file_proposal']) }}'; previewTitle = 'Proposal Kegiatan'; previewExt = '{{ strtolower(pathinfo($application->permohonanLayanan->file_proposal, PATHINFO_EXTENSION)) }}'; previewModalOpen = true" class="text-primary hover:text-primary-dark font-medium text-sm flex items-center gap-1 bg-primary/10 px-3 py-1.5 rounded-lg transition-colors">
                                <span class="material-symbols-outlined text-[16px]">visibility</span> Lihat
                            </button>
                            <a href="{{ route('berkas.preview', [$application->permohonan_layanan_id, 'file_proposal']) }}" target="_blank" class="text-primary hover:text-primary-dark p-1.5 rounded-lg hover:bg-primary/10 transition-colors" title="Buka di Tab Baru">
                                <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                            </a>
                        </div>
                    </div>
                    @endif

                    @if($application->permohonanLayanan && $application->permohonanLayanan->file_surat_rekomendasi_lama)
                    <div class="flex items-center justify-between p-3 border border-outline-variant/50 rounded-xl hover:bg-surface-container-low transition-colors">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-[#6B7280]">history</span>
                            <div>
                                <p class="text-body-sm font-semibold text-on-surface">Surat Rekomendasi Lama</p>
                                <p class="text-[11px] text-on-surface-variant">Dokumen Pengajuan Perpanjangan</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="previewUrl = '{{ route('berkas.preview', [$application->permohonan_layanan_id, 'file_surat_rekomendasi_lama']) }}'; previewTitle = 'Surat Rekomendasi Lama'; previewExt = '{{ strtolower(pathinfo($application->permohonanLayanan->file_surat_rekomendasi_lama, PATHINFO_EXTENSION)) }}'; previewModalOpen = true" class="text-primary hover:text-primary-dark font-medium text-sm flex items-center gap-1 bg-primary/10 px-3 py-1.5 rounded-lg transition-colors">
                                <span class="material-symbols-outlined text-[16px]">visibility</span> Lihat
                            </button>
                            <a href="{{ route('berkas.preview', [$application->permohonan_layanan_id, 'file_surat_rekomendasi_lama']) }}" target="_blank" class="text-primary hover:text-primary-dark p-1.5 rounded-lg hover:bg-primary/10 transition-colors" title="Buka di Tab Baru">
                                <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                            </a>
                        </div>
                    </div>
                    @endif

                    @if($application->permohonanLayanan && $application->permohonanLayanan->file_pendukung)
                    <div class="flex items-center justify-between p-3 border border-outline-variant/50 rounded-xl hover:bg-surface-container-low transition-colors">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-[#6B7280]">folder</span>
                            <div>
                                <p class="text-body-sm font-semibold text-on-surface">Dokumen Pendukung Lainnya</p>
                                <p class="text-[11px] text-on-surface-variant">Lampiran Tambahan</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="previewUrl = '{{ route('berkas.preview', [$application->permohonan_layanan_id, 'file_pendukung']) }}'; previewTitle = 'Dokumen Pendukung'; previewExt = '{{ strtolower(pathinfo($application->permohonanLayanan->file_pendukung, PATHINFO_EXTENSION)) }}'; previewModalOpen = true" class="text-primary hover:text-primary-dark font-medium text-sm flex items-center gap-1 bg-primary/10 px-3 py-1.5 rounded-lg transition-colors">
                                <span class="material-symbols-outlined text-[16px]">visibility</span> Lihat
                            </button>
                            <a href="{{ route('berkas.preview', [$application->permohonan_layanan_id, 'file_pendukung']) }}" target="_blank" class="text-primary hover:text-primary-dark p-1.5 rounded-lg hover:bg-primary/10 transition-colors" title="Buka di Tab Baru">
                                <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                            </a>
                        </div>
                    </div>
                    @endif

                    @if($application->file_surat_penerimaan)
                    <div class="flex items-center justify-between p-3 border border-green-300 bg-green-50 rounded-xl md:col-span-2">
                        <div class="flex items-center gap-3">
                            <span class="material-symbols-outlined text-green-600">task_alt</span>
                            <div>
                                <p class="text-body-sm font-semibold text-green-900">Surat Penerimaan / Balasan Dinas</p>
                                <p class="text-[11px] text-green-700">Diupload oleh Dinas</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            <button type="button" @click="previewUrl = '{{ $application->permohonan_layanan_id ? route('berkas.preview', [$application->permohonan_layanan_id, 'file_surat_penerimaan']) : url('/dokumen/' . $application->file_surat_penerimaan) }}'; previewTitle = 'Surat Penerimaan'; previewExt = '{{ strtolower(pathinfo($application->file_surat_penerimaan, PATHINFO_EXTENSION)) }}'; previewModalOpen = true" class="text-white bg-green-600 hover:bg-green-700 font-medium text-sm flex items-center gap-1 px-3 py-1.5 rounded-lg transition-colors">
                                <span class="material-symbols-outlined text-[16px]">visibility</span> Lihat
                            </button>
                            <a href="{{ $application->permohonan_layanan_id ? route('berkas.preview', [$application->permohonan_layanan_id, 'file_surat_penerimaan']) : url('/dokumen/' . $application->file_surat_penerimaan) }}" target="_blank" class="text-green-700 hover:text-green-900 p-1.5 rounded-lg hover:bg-green-100 transition-colors" title="Buka di Tab Baru">
                                <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                            </a>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Sidebar Content: Application & Action -->
        <div class="space-y-6">
            <!-- Detail Pilihan Magang -->
            <div class="bg-white rounded-2xl shadow-soft p-6 border border-outline-variant/30">
                <h3 class="text-title-md font-title-md text-on-surface mb-4 border-b border-outline-variant/40 pb-3">
                    Detail Pengajuan Dinas
                </h3>
                <div class="space-y-4">
                    <div>
                        <p class="text-label-sm text-on-surface-variant mb-1">Dinas Tujuan</p>
                        <p class="text-body-md font-semibold text-on-surface">{{ $application->dinas->name ?? ($dinas->name ?? '-') }}</p>
                    </div>
                    <div>
                        <p class="text-label-sm text-on-surface-variant mb-1">Penempatan Bidang</p>
                        <p class="text-body-md font-bold text-primary">{{ $application->bidang->name ?? 'Belum Ditentukan' }}</p>
                    </div>
                    <div>
                        <p class="text-label-sm text-on-surface-variant mb-1">Periode Magang</p>
                        @php
                            $tglMulai = $application->tanggal_mulai ?? $application->permohonanLayanan?->tanggal_mulai ?? $application->user?->tanggal_mulai_magang;
                            $tglSelesai = $application->tanggal_selesai ?? $application->permohonanLayanan?->tanggal_selesai ?? $application->user?->tanggal_selesai_magang;
                        @endphp
                        <div class="flex items-center gap-2 mt-1">
                            <span class="material-symbols-outlined text-[16px] text-primary">calendar_month</span>
                            <span class="text-sm font-medium">
                                {{ $tglMulai ? \Carbon\Carbon::parse($tglMulai)->translatedFormat('d M Y') : '-' }}
                                <span class="text-on-surface-variant mx-1">-</span>
                                {{ $tglSelesai ? \Carbon\Carbon::parse($tglSelesai)->translatedFormat('d M Y') : '-' }}
                            </span>
                        </div>
                    </div>
                    <div>
                        <p class="text-label-sm text-on-surface-variant mb-1">Tanggal Pengajuan</p>
                        <p class="text-body-sm text-on-surface">{{ $application->created_at->format('d M Y H:i') }}</p>
                    </div>
                </div>
            </div>

            <!-- Formulir Keputusan Admin Dinas -->
            <div class="bg-surface-container-lowest rounded-2xl p-6 border-2 border-primary/20">
                <h3 class="text-title-md font-title-md text-on-surface mb-4 flex items-center gap-2">
                    <span class="material-symbols-outlined text-primary">gavel</span>
                    Keputusan Verifikasi Dinas
                </h3>

                @php
                    $canVerify = true;
                    $cantVerifyReason = null;
                    $kbKode = optional(optional($application->permohonanLayanan)->statusMaster)->kode;

                    if (in_array($application->status, ['ditolak', 'expired', 'selesai'])) {
                        $canVerify = false;
                        $cantVerifyReason = 'Status pengajuan saat ini sudah ' . strtoupper($application->status) . ' dan tidak dapat diubah kembali.';
                    } elseif ($kbKode !== 'disetujui' && $kbKode !== 'selesai') {
                        $canVerify = false;
                        $cantVerifyReason = 'Menunggu Surat Rekomendasi disetujui oleh Bakesbangpol sebelum instansi Anda dapat memberikan keputusan.';
                    } elseif ($application->expired_at && \Carbon\Carbon::parse($application->expired_at)->isPast()) {
                        $canVerify = false;
                        $cantVerifyReason = 'Pengajuan ini telah melewati batas masa berlaku (kedaluwarsa).';
                    }
                @endphp

                @if(!$canVerify)
                    <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-start gap-2.5">
                        <span class="material-symbols-outlined text-amber-600 text-lg mt-0.5">info</span>
                        <div>
                            <p class="font-bold">Formulir Keputusan Dinonaktifkan</p>
                            <p class="mt-0.5 text-amber-800 leading-relaxed">{{ $cantVerifyReason }}</p>
                        </div>
                    </div>
                @else
                <form action="{{ route('dinas.applications.verify', $application->id) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-label-sm font-bold text-on-surface mb-2">Keputusan Dinas <span class="text-red-500">*</span></label>
                        <select name="status" id="dinas_status_select" class="w-full px-3 py-2.5 border border-outline-variant/50 rounded-xl focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm font-medium" required onchange="toggleDinasFields(this.value)">
                            <option value="">-- Pilih Keputusan --</option>
                            <option value="diterima" {{ $application->status == 'diterima' ? 'selected' : '' }}>Terima (Setujui Dokumen)</option>
                            <option value="ditolak" {{ $application->status == 'ditolak' ? 'selected' : '' }}>Tolak Dokumen</option>
                        </select>
                    </div>

                    <!-- Bidang Penempatan Dropdown -->
                    @php
                        $targetBidangId = $application->bidang_id 
                            ?? optional($application->rekrutmen)->bidang_id 
                            ?? optional($application->user)->bidang_id;

                        // Jika hanya 1 bidang yang membuka kuota, langsung jadikan target default
                        if ($bidangs->count() === 1) {
                            $targetBidangId = $bidangs->first()->id;
                        } elseif (!$targetBidangId && !empty($bidangs)) {
                            $searchTerms = array_filter([
                                $application->bidang->name ?? (is_string($application->bidang) ? $application->bidang : null),
                                optional(optional($application->rekrutmen)->bidang)->name,
                                $application->bidang_nama ?? null,
                                optional($application->permohonanLayanan)->tempat_kegiatan,
                                optional($application->permohonanLayanan)->keterangan,
                                optional($application->user)->program_studi,
                            ]);

                            foreach ($searchTerms as $term) {
                                $termClean = strtolower(trim($term));
                                if (!$termClean) continue;

                                foreach ($bidangs as $b) {
                                    $bName = strtolower(trim($b->name));
                                    if ($bName === $termClean || str_contains($bName, $termClean) || str_contains($termClean, $bName)) {
                                        $targetBidangId = $b->id;
                                        break 2;
                                    }
                                }
                            }
                        }
                    @endphp
                    <div id="bidang_container" class="{{ $application->status == 'diterima' ? '' : 'hidden' }}">
                        <label class="block text-label-sm font-bold text-on-surface mb-2">Penempatan Bidang Kerja <span class="text-red-500">*</span></label>
                        
                        @if($bidangs->isEmpty())
                            <div class="p-3 bg-red-50 border border-red-200 rounded-xl text-xs text-red-800 flex items-start gap-2 mb-2">
                                <span class="material-symbols-outlined text-red-600 text-sm mt-0.5">warning</span>
                                <div>
                                    <p class="font-bold">Tidak Ada Bidang dengan Kuota Terbuka</p>
                                    <p class="mt-0.5">Saat ini tidak ada bidang yang membuka kuota penerimaan atau kuota telah penuh. Silakan buka lowongan / tambah kuota terlebih dahulu di menu <strong>Lowongan</strong>.</p>
                                </div>
                            </div>
                        @elseif($bidangs->count() === 1)
                            @php $onlyBidang = $bidangs->first(); @endphp
                            <div class="p-3 bg-blue-50 border border-blue-200 rounded-xl text-xs text-blue-900 flex items-start gap-2 mb-2">
                                <span class="material-symbols-outlined text-blue-600 text-sm mt-0.5">lock</span>
                                <div>
                                    <p class="font-bold">Penempatan Otomatis: {{ $onlyBidang->name }}</p>
                                    <p class="mt-0.5">Hanya bidang ini yang membuka kuota pada instansi Anda. Peserta secara otomatis ditetapkan ke bidang ini.</p>
                                </div>
                            </div>
                            <select name="bidang_id" id="bidang_id" class="w-full px-3 py-2.5 border border-outline-variant/50 rounded-xl bg-surface-container-low text-sm font-bold text-on-surface focus:outline-none">
                                <option value="{{ $onlyBidang->id }}" selected>
                                    {{ $onlyBidang->name }} @if(isset($onlyBidang->sisa_slot)) (Sisa Kuota: {{ $onlyBidang->sisa_slot }}) @endif
                                </option>
                            </select>
                            <p class="text-xs text-on-surface-variant mt-1">Karena hanya satu bidang yang membuka kuota, penempatan otomatis diarahkan ke bidang ini.</p>
                        @else
                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-700 flex items-start gap-2 mb-2">
                                <span class="material-symbols-outlined text-primary text-sm mt-0.5">tune</span>
                                <div>
                                    <p class="font-bold">Pilih Bidang Penempatan</p>
                                    <p class="mt-0.5">Terdapat {{ $bidangs->count() }} bidang yang membuka kuota. Admin dinas dapat menentukan penempatan sesuai bidang yang diinginkan.</p>
                                </div>
                            </div>
                            <select name="bidang_id" id="bidang_id" class="w-full px-3 py-2.5 border border-outline-variant/50 rounded-xl focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm font-medium">
                                <option value="">-- Pilih Bidang Penempatan ({{ $bidangs->count() }} Tersedia) --</option>
                                @foreach($bidangs as $b)
                                    @php
                                        $isSelected = ($targetBidangId == $b->id);
                                    @endphp
                                    <option value="{{ $b->id }}" {{ $isSelected ? 'selected' : '' }}>
                                        {{ $b->name }} @if(isset($b->sisa_slot)) (Sisa Kuota: {{ $b->sisa_slot }}) @endif
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-xs text-on-surface-variant mt-1">Peserta akan ditempatkan di bidang yang dipilih dan akun presensi akan terhubung ke bidang tersebut.</p>
                        @endif
                    </div>

                    <div>
                        <label class="block text-label-sm font-medium text-on-surface mb-2">Catatan Admin Dinas (Opsional)</label>
                        <textarea name="catatan_admin" rows="3" class="w-full px-3 py-2 border border-outline-variant/50 rounded-xl focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-sm" placeholder="Tuliskan catatan atau instruksi penempatan...">{{ $application->catatan_admin }}</textarea>
                    </div>

                    <button type="submit" class="w-full py-3 px-4 bg-primary text-white hover:bg-primary-dark rounded-xl font-semibold text-sm transition-colors text-center shadow-md shadow-primary/20 flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">save</span>
                        Simpan
                    </button>
                </form>
                @endif
            </div>
        </div>
    </div>

    <!-- Modal Preview Dokumen -->
    <div x-show="previewModalOpen" 
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 overflow-hidden bg-black/60 backdrop-blur-sm flex items-center justify-center p-4" 
         style="display: none;">
        <div @click.away="previewModalOpen = false" class="bg-white rounded-2xl shadow-2xl w-full max-w-5xl h-[85vh] flex flex-col overflow-hidden animate-in fade-in zoom-in-95 duration-200">
            <!-- Header Modal -->
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 bg-gray-50 shrink-0">
                <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-primary">visibility</span>
                    <h3 class="text-lg font-bold text-gray-800" x-text="previewTitle || 'Preview Dokumen Lampiran'">Preview Dokumen Lampiran</h3>
                    <a :href="previewUrl" target="_blank" class="inline-flex items-center gap-1 text-xs font-bold text-primary bg-primary/10 hover:bg-primary/20 px-3 py-1.5 rounded-lg transition-colors">
                        <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                        Buka di Tab Baru
                    </a>
                </div>
                <button type="button" @click="previewModalOpen = false" class="w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-200 text-gray-500 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>
            
            <!-- Content Frame -->
            <div class="flex-1 overflow-hidden bg-slate-900/5 relative flex items-center justify-center">
                <template x-if="previewUrl">
                    <div class="w-full h-full flex flex-col">
                        <!-- Image Viewer -->
                        <template x-if="['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'].includes(previewExt)">
                            <div class="w-full h-full flex items-center justify-center p-6 bg-slate-900/90 overflow-auto">
                                <img :src="previewUrl" class="max-h-full max-w-full object-contain rounded-lg shadow-2xl border border-white/10" alt="Preview Image" />
                            </div>
                        </template>

                        <!-- Office Doc Viewer (Word / Excel) -->
                        <template x-if="['doc', 'docx', 'xls', 'xlsx'].includes(previewExt)">
                            <div class="w-full h-full flex flex-col">
                                <div class="bg-amber-50 border-b border-amber-200 px-4 py-2 text-xs text-amber-800 flex items-center justify-between shrink-0">
                                    <span class="flex items-center gap-1.5 font-semibold">
                                        <span class="material-symbols-outlined text-[16px]">info</span>
                                        Dokumen Office (.docx/.xlsx) ditampilkan via Online Viewer
                                    </span>
                                    <a :href="previewUrl + '?download=1'" download class="font-bold text-amber-900 underline hover:text-amber-700">Unduh File Asli</a>
                                </div>
                                <iframe :src="'https://docs.google.com/gview?url=' + encodeURIComponent(previewUrl) + '&embedded=true'" class="w-full h-full border-0"></iframe>
                            </div>
                        </template>

                        <!-- Default PDF / Standard Web Viewer -->
                        <template x-if="!['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'doc', 'docx', 'xls', 'xlsx'].includes(previewExt)">
                            <iframe :src="previewUrl" class="w-full h-full border-0"></iframe>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

<script>
function toggleDinasFields(val) {
    const bidangContainer = document.getElementById('bidang_container');
    const bidangSelect = document.getElementById('bidang_id');

    if (val === 'diterima') {
        bidangContainer.classList.remove('hidden');
        if (bidangSelect) {
            bidangSelect.required = true;
            if (!bidangSelect.value) {
                const preselected = bidangSelect.querySelector('option[selected]');
                if (preselected && preselected.value) {
                    bidangSelect.value = preselected.value;
                } else if (bidangSelect.options.length > 1) {
                    bidangSelect.selectedIndex = 1;
                }
            }
        }
    } else {
        bidangContainer.classList.add('hidden');
        if (bidangSelect) {
            bidangSelect.required = false;
        }
    }
}
</script>
@endsection
