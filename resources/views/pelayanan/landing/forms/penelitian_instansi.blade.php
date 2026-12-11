@extends('pelayanan.layouts.app')

@section('styles')
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200&display=block" rel="stylesheet"/>
<script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                    "background": "#f8f9ff",
                    "secondary": "#115cb9",
                    "surface-variant": "#d3e4fe",
                    "on-surface-variant": "#43474f",
                    "tertiary-container": "#2e343a",
                    "error": "#ba1a1a",
                    "on-secondary": "#ffffff",
                    "on-error": "#ffffff",
                    "on-error-container": "#93000a",
                    "tertiary-fixed-dim": "#c1c7cf",
                    "on-secondary-fixed": "#001a40",
                    "on-primary-fixed": "#001b3c",
                    "primary-fixed": "#d5e3ff",
                    "tertiary-fixed": "#dde3eb",
                    "inverse-primary": "#a7c8ff",
                    "on-background": "#0b1c30",
                    "surface-bright": "#f8f9ff",
                    "primary-fixed-dim": "#a7c8ff",
                    "on-tertiary-fixed": "#161c22",
                    "primary-container": "#003366",
                    "on-tertiary-container": "#969ca4",
                    "on-tertiary-fixed-variant": "#41474e",
                    "on-surface": "#0b1c30",
                    "surface-tint": "#3a5f94",
                    "outline": "#737780",
                    "surface-container-highest": "#d3e4fe",
                    "inverse-surface": "#213145",
                    "primary": "#001e40",
                    "on-secondary-container": "#003370",
                    "on-tertiary": "#ffffff",
                    "inverse-on-surface": "#eaf1ff",
                    "on-primary-container": "#799dd6",
                    "secondary-fixed": "#d7e2ff",
                    "outline-variant": "#c3c6d1",
                    "on-secondary-fixed-variant": "#004491",
                    "error-container": "#ffdad6",
                    "secondary-fixed-dim": "#acc7ff",
                    "on-primary-fixed-variant": "#1f477b",
                    "surface-container": "#e5eeff",
                    "secondary-container": "#659dfe",
                    "surface-container-high": "#dce9ff",
                    "on-primary": "#ffffff",
                    "surface-container-lowest": "#ffffff",
                    "surface-container-low": "#eff4ff",
                    "surface": "#f8f9ff",
                    "surface-dim": "#cbdbf5",
                    "tertiary": "#191f25"
            },
            "borderRadius": {
                    "DEFAULT": "0.25rem",
                    "lg": "0.5rem",
                    "xl": "0.75rem",
                    "full": "9999px"
            },
            "spacing": {
                    "gutter": "1.5rem",
                    "margin-desktop": "2.5rem",
                    "stack-lg": "2rem",
                    "margin-mobile": "1rem",
                    "container-max": "1280px",
                    "stack-sm": "0.5rem",
                    "stack-md": "1rem"
            },
            "fontFamily": {
                    "caption": [
                            "Plus Jakarta Sans"
                    ],
                    "body-md": [
                            "Plus Jakarta Sans"
                    ],
                    "headline-lg-mobile": [
                            "Plus Jakarta Sans"
                    ],
                    "headline-lg": [
                            "Plus Jakarta Sans"
                    ],
                    "label-md": [
                            "Plus Jakarta Sans"
                    ],
                    "title-lg": [
                            "Plus Jakarta Sans"
                    ],
                    "display-lg": [
                            "Plus Jakarta Sans"
                    ],
                    "body-lg": [
                            "Plus Jakarta Sans"
                    ],
                    "headline-md": [
                            "Plus Jakarta Sans"
                    ]
            },
            "fontSize": {
                    "caption": [
                            "12px",
                            {
                                    "lineHeight": "16px",
                                    "fontWeight": "400"
                            }
                    ],
                    "body-md": [
                            "16px",
                            {
                                    "lineHeight": "24px",
                                    "fontWeight": "400"
                            }
                    ],
                    "headline-lg-mobile": [
                            "24px",
                            {
                                    "lineHeight": "32px",
                                    "fontWeight": "700"
                            }
                    ],
                    "headline-lg": [
                            "32px",
                            {
                                    "lineHeight": "40px",
                                    "fontWeight": "700"
                            }
                    ],
                    "label-md": [
                            "14px",
                            {
                                    "lineHeight": "20px",
                                    "fontWeight": "500"
                            }
                    ],
                    "title-lg": [
                            "20px",
                            {
                                    "lineHeight": "28px",
                                    "fontWeight": "600"
                            }
                    ],
                    "display-lg": [
                            "48px",
                            {
                                    "lineHeight": "60px",
                                    "letterSpacing": "-0.02em",
                                    "fontWeight": "700"
                            }
                    ],
                    "body-lg": [
                            "18px",
                            {
                                    "lineHeight": "28px",
                                    "fontWeight": "400"
                            }
                    ],
                    "headline-md": [
                            "24px",
                            {
                                    "lineHeight": "32px",
                                    "fontWeight": "600"
                            }
                    ]
            }
    },
        },
      }
</script>

@endsection

@section('content')


<!-- Main Content Area -->
<main class="max-w-container-max mx-auto px-margin-desktop py-stack-lg flex flex-col gap-stack-lg">
<!-- Header Section -->
<div class="flex flex-col gap-stack-sm w-full">
<nav aria-label="Breadcrumb" class="flex text-on-surface-variant dark:text-white/70 font-caption text-caption">
<ol class="inline-flex items-center space-x-1 md:space-x-2">
<li class="inline-flex items-center"><a href="{{ route('home') }}" class="hover:text-secondary transition-colors cursor-pointer">Beranda</a></li>
<li><span class="material-symbols-outlined text-[16px] mx-1">chevron_right</span></li>
<li class="inline-flex items-center"><a href="{{ route('home') }}" class="hover:text-secondary transition-colors cursor-pointer">Jenis Pelayanan</a></li>
<li><span class="material-symbols-outlined text-[16px] mx-1">chevron_right</span></li>
<li aria-current="page" class="text-primary font-medium">Penelitian (Instansi / Lembaga Lainnya)</li>
</ol>
</nav>
<h1 class="font-headline-lg text-headline-lg text-primary mt-2">Form Pengajuan Penelitian (Instansi / Lembaga Lainnya)</h1>
<p class="font-body-lg text-body-lg text-on-surface-variant dark:text-white/70 max-w-3xl">Lengkapi formulir di bawah ini untuk mengajukan permohonan rekomendasi pelaksanaan program Kuliah Kerja Nyata (KKN) di wilayah Kabupaten Bogor.</p>
</div>
<div class="flex flex-col md:flex-row gap-stack-lg">
<!-- Sidebar (Tahapan Pengajuan) -->
<aside class="w-full md:w-64 flex-shrink-0 flex flex-col gap-stack-md">
<div class="bg-surface-container-lowest rounded-xl shadow-[0px_4px_20px_rgba(0,0,0,0.05)] p-6">
<h3 class="font-title-lg text-title-lg text-primary mb-stack-sm">Jenis Pelayanan</h3>
<p class="font-body-md text-body-md text-on-surface-variant font-semibold">Penelitian (Instansi / Lembaga Lainnya)</p>
<div class="h-px bg-outline-variant my-stack-md"></div>
<h4 class="font-label-md text-label-md text-on-surface-variant uppercase tracking-wider mb-stack-md">Tahapan Pengajuan</h4>
<ol id="stepper-sidebar" class="relative border-l border-outline-variant ml-3 space-y-6">
<li class="pl-6 relative">
<span class="absolute -left-[9px] top-1 flex items-center justify-center w-4 h-4 rounded-full bg-secondary ring-4 ring-surface-container-lowest"></span>
<h5 class="font-label-md text-label-md text-primary font-bold">1. Data Pemohon</h5>
<p class="font-caption text-caption text-secondary">Sedang Berlangsung</p>
</li>
<li class="pl-6 relative">
<span class="absolute -left-[9px] top-1 flex items-center justify-center w-4 h-4 rounded-full bg-surface-variant ring-4 ring-surface-container-lowest border border-outline-variant"></span>
<h5 class="font-label-md text-label-md text-on-surface-variant">2. Informasi Kegiatan</h5>
<p class="font-caption text-caption text-outline">Menunggu</p>
</li>
<li class="pl-6 relative">
<span class="absolute -left-[9px] top-1 flex items-center justify-center w-4 h-4 rounded-full bg-surface-variant ring-4 ring-surface-container-lowest border border-outline-variant"></span>
<h5 class="font-label-md text-label-md text-on-surface-variant">3. Dokumen Persyaratan</h5>
<p class="font-caption text-caption text-outline">Menunggu</p>
</li>
</ol>
</div>
</aside>
<!-- Form Canvas -->
<div class="flex-1 flex flex-col gap-stack-lg">
<form id="layanan-form" class="flex flex-col gap-stack-lg" enctype="multipart/form-data">
<input type="hidden" name="jenis_layanan_slug" value="{{ $jenisLayanan->slug ?? '' }}" />
<!-- Section 1: Data Pemohon -->
<div id="step-1" class="step-content bg-surface-container-lowest rounded-xl shadow-[0px_4px_20px_rgba(0,0,0,0.05)] border-t-4 border-primary p-6 md:p-8 flex flex-col gap-stack-md">
<h2 class="font-title-lg text-title-lg text-primary flex items-center gap-2 border-b border-surface-variant pb-3">
<span class="material-symbols-outlined" data-icon="person">person</span>
                        1. Data Pemohon
                    </h2>
<div class="grid grid-cols-1 md:grid-cols-2 gap-stack-md mt-2">
<div class="flex flex-col gap-stack-sm md:col-span-2">
<label class="font-label-md text-label-md text-on-surface">Email <span class="text-error">*</span></label>
<input name="email" class="rounded-lg border-outline-variant bg-surface-bright focus:border-secondary focus:ring focus:ring-secondary/20 font-body-md text-body-md p-3 text-on-surface" placeholder="Masukkan alamat email aktif" type="email" required value="{{ auth()->check() ? auth()->user()->email : '' }}">
</div>
<div class="flex flex-col gap-stack-sm md:col-span-2">
<label class="font-label-md text-label-md text-on-surface">Jenis Permohonan Rekomendasi <span class="text-error">*</span></label>
<p class="font-caption text-caption text-on-surface-variant">Silakan pilih salah satu</p>
<select name="jenis_permohonan" class="rounded-lg border-outline-variant bg-surface-bright focus:border-secondary focus:ring focus:ring-secondary/20 font-body-md text-body-md p-3 text-on-surface" required>
    <option value="" disabled selected>Pilih Jenis Permohonan</option>
    <option value="Penelitian">Penelitian</option>
    <option value="Pengambilan Data">Pengambilan Data</option>
    <option value="Wawancara">Wawancara</option>
    <option value="Survei">Survei</option>
    <option value="Pelaksanaan Kegiatan">Pelaksanaan Kegiatan</option>
</select>
</div>
<div class="flex flex-col gap-stack-sm md:col-span-2">
<label class="font-label-md text-label-md text-on-surface">Jumlah Peserta <span class="text-error">*</span></label>
<div class="flex flex-wrap items-center gap-4 mt-1">
    <label class="flex items-center gap-2 cursor-pointer">
        <input type="radio" name="jumlah_peserta" value="Individu (1 Orang)" class="text-secondary focus:ring-secondary" checked onchange="togglePeserta(this.value)">
        <span class="font-body-md text-body-md text-on-surface">Individu (1 Orang)</span>
    </label>
    <label class="flex items-center gap-2 cursor-pointer">
        <input type="radio" name="jumlah_peserta" value="Kelompok (> 1 Orang)" class="text-secondary focus:ring-secondary" onchange="togglePeserta(this.value)">
        <span class="font-body-md text-body-md text-on-surface">Kelompok (2 - 20 Orang)</span>
    </label>
    <label class="flex items-center gap-2 cursor-pointer">
        <input type="radio" name="jumlah_peserta" value="Kolektif" class="text-secondary focus:ring-secondary" onchange="togglePeserta(this.value)">
        <span class="font-body-md text-body-md text-on-surface">Kolektif (> 20 Orang)</span>
    </label>
</div>

<!-- Info & Unduh Template Kolektif yang Ramping (Tidak Merusak Layout Form) -->
<div id="container-info-kolektif" style="display: none;" class="mt-2.5 p-3.5 rounded-lg border border-primary/20 bg-primary/5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
    <div class="flex items-start gap-2.5 text-on-surface">
        <span class="material-symbols-outlined text-primary text-[20px] shrink-0 mt-0.5">info</span>
        <div>
            <span class="font-semibold text-primary block text-xs">Catatan Pendaftaran Kolektif:</span>
            <p class="text-on-surface-variant text-xs leading-relaxed mt-0.5">
                Pilihan ini digunakan jika jumlah peserta <strong>lebih dari 20 orang</strong>. Anda cukup mengunduh format Excel di samping, mengisi data seluruh peserta, lalu mengunggahnya pada <strong>Langkah 3 (Dokumen Persyaratan)</strong> tanpa perlu menginput satu per satu di website.
            </p>
        </div>
    </div>
    <a href="{{ route('layanan.download_template_kolektif') }}?v={{ time() }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-md bg-primary text-on-primary font-semibold text-xs hover:opacity-90 transition-opacity shadow-xs shrink-0 self-start sm:self-center">
        <span class="material-symbols-outlined text-[15px]">download</span>
        <span>Unduh Format Excel</span>
    </a>
</div>
</div>

<!-- Kolom Jumlah Angka Pendaftar Kelompok (Stepper + dan -) -->
<div id="container-jumlah-kelompok" style="display: none;" class="flex flex-col gap-3 md:col-span-2 p-4 rounded-xl border border-secondary/30 bg-surface-container-low/70 transition-all">
    <div>
        <label class="font-label-md text-label-md text-on-surface font-semibold flex items-center gap-2">
            <span class="material-symbols-outlined text-secondary text-[20px]">group</span>
            Jumlah Pendaftar (Termasuk Perwakilan) <span class="text-error">*</span>
        </label>
        <p class="font-caption text-caption text-on-surface-variant mt-0.5">Tentukan total pendaftar dalam kelompok (2 s.d. 20 orang. Jika lebih dari 20 orang, gunakan opsi Kolektif)</p>
    </div>
    <div class="flex items-center gap-3">
        <div class="inline-flex items-center bg-surface-bright border-2 border-outline-variant rounded-xl overflow-hidden shadow-sm">
            <button type="button" onclick="ubahJumlahAnggota(-1)" class="w-10 h-10 flex items-center justify-center text-on-surface hover:bg-surface-variant/50 active:bg-surface-variant/80 transition-colors font-bold select-none cursor-pointer" title="Kurangi jumlah pendaftar">
                <span class="material-symbols-outlined text-[18px]">remove</span>
            </button>
            <input type="number" id="input-jumlah-anggota" name="jumlah_anggota_count" min="2" max="50" value="2" oninput="handleJumlahAnggotaInput(this)" class="w-14 h-10 text-center font-bold text-primary bg-transparent border-0 focus:ring-0 p-0 text-base" />
            <button type="button" onclick="ubahJumlahAnggota(1)" class="w-10 h-10 flex items-center justify-center text-on-surface hover:bg-surface-variant/50 active:bg-surface-variant/80 transition-colors font-bold select-none cursor-pointer" title="Tambah jumlah pendaftar">
                <span class="material-symbols-outlined text-[18px]">add</span>
            </button>
        </div>
        <span class="font-body-md text-body-md font-semibold text-on-surface">Orang</span>
    </div>
</div>

<div class="flex flex-col gap-stack-sm md:col-span-2">
<label id="label-atas-nama" class="font-label-md text-label-md text-on-surface">Atas Nama <span class="text-error">*</span></label>
<input name="atas_nama" class="rounded-lg border-outline-variant bg-surface-bright focus:border-secondary focus:ring focus:ring-secondary/20 font-body-md text-body-md p-3 text-on-surface" placeholder="Masukkan nama perwakilan / instansi" type="text" required value="{{ auth()->check() ? auth()->user()->nama : '' }}">
</div>

@include('pelayanan.partials.dynamic_anggota_tag')
<div class="flex flex-col gap-stack-sm md:col-span-2">
<label class="font-label-md text-label-md text-on-surface">Nomor WhatsApp Aktif <span class="text-error">*</span></label>
<input name="no_hp" maxlength="15" oninput="this.value = this.value.replace(/[^0-9+]/g, ''); if(this.value.startsWith('0')) this.value = '+62' + this.value.substring(1);" class="rounded-lg border-outline-variant bg-surface-bright focus:border-secondary focus:ring focus:ring-secondary/20 font-body-md text-body-md p-3 text-on-surface" placeholder="Masukkan nomor HP/WhatsApp aktif" type="tel" required value="{{ auth()->check() ? auth()->user()->no_hp : '' }}">
</div>
</div>
</div>
<div id="step-2" class="step-content hidden bg-surface-container-lowest rounded-xl shadow-[0px_4px_20px_rgba(0,0,0,0.05)] border-t-4 border-primary p-6 md:p-8 flex flex-col gap-stack-md">
<h2 class="font-title-lg text-title-lg text-primary flex items-center gap-2 border-b border-surface-variant pb-3">
<span class="material-symbols-outlined" data-icon="work">work</span>
                        2. Informasi Kegiatan
                    </h2>
<div class="grid grid-cols-1 md:grid-cols-2 gap-stack-md mt-2">
<div class="flex flex-col gap-stack-sm md:col-span-2">
<label class="font-label-md text-label-md text-on-surface">Judul Penelitian / Pengambilan Data / Wawancara / Survei / Pelaksanaan Kegiatan <span class="text-error">*</span></label>
<input name="judul_kegiatan" class="rounded-lg border-outline-variant bg-surface-bright focus:border-secondary focus:ring focus:ring-secondary/20 font-body-md text-body-md p-3 text-on-surface" placeholder="Masukkan judul" type="text" required>
</div>
<div class="flex flex-col gap-stack-sm md:col-span-2">
<label class="font-label-md text-label-md text-on-surface">Waktu Pelaksanaan <span class="text-error">*</span></label>
<p class="font-caption text-caption text-on-surface-variant">(Penelitian / Pengambilan Data / Wawancara / Survei / Pelaksanaan Kegiatan)<br/>Contoh: 17 Agustus 2021 s.d. 17 Oktober 2021.<br/>Masa berlaku maksimal 3 (tiga) bulan. Apabila kegiatan berlangsung lebih dari 3 (tiga) bulan, wajib mengajukan perpanjangan dengan mencantumkan surat rekomendasi yang telah diterbitkan sebelumnya.</p>
</div>
<div class="flex flex-col gap-stack-sm">
<label class="font-label-md text-label-md text-on-surface">Tanggal Mulai <span class="text-error">*</span></label>
<input name="tanggal_mulai" class="rounded-lg border-outline-variant bg-surface-bright focus:border-secondary focus:ring focus:ring-secondary/20 font-body-md text-body-md p-3 text-on-surface" type="date" required value="{{ date('Y-m-d') }}">
</div>
<div class="flex flex-col gap-stack-sm">
<label class="font-label-md text-label-md text-on-surface">Tanggal Selesai <span class="text-error">*</span></label>
<input name="tanggal_selesai" class="rounded-lg border-outline-variant bg-surface-bright focus:border-secondary focus:ring focus:ring-secondary/20 font-body-md text-body-md p-3 text-on-surface" type="date" required>
<p class="font-caption text-caption text-on-surface-variant">Minimal 1 bulan dari tanggal mulai (jika kegiatan lebih dari 3 bulan, wajib mengajukan perpanjangan izin)</p>
</div>
<div class="flex flex-col gap-stack-sm md:col-span-2">
<label class="font-label-md text-label-md text-on-surface">Tempat Pelaksanaan <span class="text-error">*</span></label>
<p class="font-caption text-caption text-on-surface-variant">(Penelitian / Pengambilan Data / Wawancara / Survei / Pelaksanaan Kegiatan)</p>
<select name="dinas_id" class="w-full rounded-lg border-outline-variant bg-surface-bright focus:border-secondary focus:ring focus:ring-secondary/20 font-body-md text-body-md p-3 text-on-surface" required>
    <option value="">-- Pilih Instansi / Dinas (Hanya yang Membuka Kuota) --</option>
    @forelse($dinasList as $dinas)
        <option value="{{ $dinas->id }}" data-original-name="{{ $dinas->name }}" data-base-kuota="{{ $dinas->sisa_kuota }}">
            {{ $dinas->name }} (Sisa Kuota: {{ $dinas->sisa_kuota }})
        </option>
    @empty
        <option value="" disabled>Saat ini belum ada instansi yang membuka kuota penerimaan</option>
    @endforelse
</select>
@include('pelayanan.landing.forms.partials.instansi_vertikal_toggle')
<div id="dinas-quota-warning" class="hidden"></div>
<p class="text-xs text-primary mt-1.5 flex items-start gap-1.5 bg-primary/5 p-2 rounded-lg border border-primary/20">
    <span class="material-symbols-outlined text-[16px] shrink-0 text-primary mt-0.5">help</span>
    <span><strong>Catatan Pemilihan Instansi:</strong> Untuk lokasi di desa/kelurahan, pilih <strong>Kecamatan</strong> wilayah tersebut. Untuk lokasi di <strong>Rumah Sakit / RSUD, Puskesmas, atau Posyandu</strong>, silakan pilih <strong>DINAS KESEHATAN</strong>. Nama spesifik Rumah Sakit / Puskesmas / Desa dicantumkan pada kolom <strong>Keterangan Tambahan</strong>.</span>
</p>
<p class="text-xs text-on-surface-variant mt-1.5 flex items-center gap-1.5 text-secondary">
    <span class="material-symbols-outlined text-[15px]">info</span>
    <span>Hanya menampilkan instansi yang aktif membuka kuota. Kuota instansi yang Anda pilih akan langsung terpotong otomatis saat permohonan dikirim.</span>
</p>
</div>
</div>
</div>
<!-- Section 3: Dokumen Persyaratan -->
<div id="step-3" class="step-content hidden bg-surface-container-lowest rounded-xl shadow-[0px_4px_20px_rgba(0,0,0,0.05)] border-t-4 border-primary p-6 md:p-8 flex flex-col gap-stack-md">
<h2 class="font-title-lg text-title-lg text-primary flex items-center gap-2 border-b border-surface-variant pb-3">
<span class="material-symbols-outlined" data-icon="folder_open">folder_open</span>
                        3. Dokumen Persyaratan
                    </h2>
<div class="grid grid-cols-1 md:grid-cols-2 gap-stack-md mt-2">
<label class="flex flex-col gap-stack-sm p-4 border-2 border-dashed border-outline-variant rounded-xl bg-surface-bright hover:bg-surface-container-low transition-colors text-center cursor-pointer relative overflow-hidden">
<input type="file" name="file_ktp" accept="application/pdf" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" required>
<span class="material-symbols-outlined text-4xl text-secondary mx-auto">badge</span>
<span class="font-label-md text-label-md text-primary mt-2">Upload KTP</span>
<span class="font-caption text-caption text-outline">Format file: PDF. Wajib *</span>
</label>
<label class="flex flex-col gap-stack-sm p-4 border-2 border-dashed border-outline-variant rounded-xl bg-surface-bright hover:bg-surface-container-low transition-colors text-center cursor-pointer relative overflow-hidden">
<input type="file" name="file_surat_pengantar" accept="application/pdf" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" required>
<span class="material-symbols-outlined text-4xl text-secondary mx-auto">draft</span>
<span class="font-label-md text-label-md text-primary mt-2">Surat Pengantar / Permohonan Asli dari Instansi / Lembaga</span>
<span class="font-caption text-caption text-outline">Surat harus ditujukan kepada Kepala Badan Kesbangpol Kabupaten Bogor. Format file: PDF. Maks 10 MB. Wajib *</span>
</label>
<label class="flex flex-col gap-stack-sm p-4 border-2 border-dashed border-outline-variant rounded-xl bg-surface-bright hover:bg-surface-container-low transition-colors text-center cursor-pointer relative overflow-hidden">
<input type="file" name="file_surat_lokasi" accept="application/pdf" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" required>
<span class="material-symbols-outlined text-4xl text-secondary mx-auto">assignment</span>
<span class="font-label-md text-label-md text-primary mt-2">Surat dari Lokasi Pelaksanaan Kegiatan</span>
<span class="font-caption text-caption text-outline">Surat harus memiliki bukti tanda terima koordinasi berupa paraf atau tanda tangan yang dibubuhi cap/stempel. Format file: PDF. Maks 10 MB. Wajib *</span>
</label>
<label class="flex flex-col gap-stack-sm p-4 border-2 border-dashed border-outline-variant rounded-xl bg-surface-bright hover:bg-surface-container-low transition-colors text-center cursor-pointer relative overflow-hidden">
<input type="file" name="file_proposal" accept="application/pdf" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" required>
<span class="material-symbols-outlined text-4xl text-secondary mx-auto">menu_book</span>
<span class="font-label-md text-label-md text-primary mt-2">Proposal Penelitian / Pengambilan Data / Wawancara / Survei / Pelaksanaan Kegiatan</span>
<span class="font-caption text-caption text-outline">Format file: PDF. Maks 10 MB. Wajib *</span>
</label>
<label class="flex flex-col gap-stack-sm p-4 border-2 border-dashed border-outline-variant rounded-xl bg-surface-bright hover:bg-surface-container-low transition-colors text-center cursor-pointer relative overflow-hidden">
<input type="file" name="file_surat_kesbangpol_jabar" accept="application/pdf" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" required>
<span class="material-symbols-outlined text-4xl text-secondary mx-auto">account_balance</span>
<span class="font-label-md text-label-md text-primary mt-2">Surat Keterangan Penelitian dari Badan Kesbangpol Provinsi Jawa Barat</span>
<span class="font-caption text-caption text-outline">Format file: PDF. Maks 10 MB. Wajib *</span>
</label>
<label class="flex flex-col gap-stack-sm p-4 border-2 border-dashed border-outline-variant rounded-xl bg-surface-bright hover:bg-surface-container-low transition-colors text-center cursor-pointer relative overflow-hidden">
<input type="file" name="file_surat_kemendagri" accept="application/pdf" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" required>
<span class="material-symbols-outlined text-4xl text-secondary mx-auto">gavel</span>
<span class="font-label-md text-label-md text-primary mt-2">Surat Keterangan Penelitian dari Direktorat Jenderal Politik dan Pemerintahan Umum (Ditjen Polpum) Kementerian Dalam Negeri</span>
<span class="font-caption text-caption text-outline">Format file: PDF. Maks 10 MB. Wajib *</span>
</label>
<label class="flex flex-col gap-stack-sm p-4 border-2 border-dashed border-outline-variant rounded-xl bg-surface-bright hover:bg-surface-container-low transition-colors text-center cursor-pointer relative overflow-hidden md:col-span-2">
<input type="file" name="file_pendukung" accept="application/pdf" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
<span class="material-symbols-outlined text-4xl text-secondary mx-auto">attach_file</span>
<span class="font-label-md text-label-md text-primary mt-2">Dokumen Pendukung Lainnya</span>
<span class="font-caption text-caption text-outline">Format file: PDF. (Opsional)</span>
</label>
<!-- Upload Berkas Excel Kolektif (Hanya muncul jika memilih Kolektif) -->
<div id="container-upload-kolektif" style="display: none;" class="flex flex-col gap-stack-sm md:col-span-2">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
        <label class="font-label-md text-label-md text-on-surface flex items-center gap-1">
            <span>Berkas Rekapitulasi Peserta Kolektif (.xlsx / .xls) <span class="text-error">*</span></span>
        </label>
        <a href="{{ route('layanan.download_template_kolektif') }}?v={{ time() }}" class="text-xs font-semibold text-primary hover:underline inline-flex items-center gap-1 self-start sm:self-auto">
            <span class="material-symbols-outlined text-[15px]">download</span>
            <span>Unduh Format Excel</span>
        </a>
    </div>
    <p class="font-caption text-caption text-on-surface-variant">
        Khusus pendaftaran peserta lebih dari 20 orang. Lampirkan berkas Excel yang telah diisi lengkap dengan data seluruh anggota.
    </p>
    <label class="flex flex-col gap-stack-sm p-6 border-2 border-dashed border-outline-variant rounded-xl bg-surface-bright hover:bg-surface-container-low transition-colors text-center cursor-pointer relative overflow-hidden">
        <input type="file" id="file_daftar_peserta" name="file_daftar_peserta" accept=".xlsx,.xls,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
        <span class="material-symbols-outlined text-4xl text-primary mx-auto">upload_file</span>
        <span class="font-label-md text-label-md text-primary mt-2 file-name-display" id="label-file-kolektif">Pilih atau Seret Berkas Excel (.xlsx, .xls)</span>
        <span class="font-caption text-caption text-outline">Format file: XLSX, XLS, CSV. Maksimal 2 MB. Wajib untuk Pendaftaran Kolektif *</span>
    </label>
</div>
@include('pelayanan.landing.forms.partials.surat_pengantar_meta')
<div class="flex flex-col gap-stack-sm md:col-span-2 mt-4">
<label class="font-label-md text-label-md text-on-surface">Keterangan Tambahan (Termasuk Lokasi Desa / Kelurahan)</label>
<p class="font-caption text-caption text-on-surface-variant">Diisi apabila terdapat informasi tambahan yang perlu disampaikan.</p>
<textarea name="keterangan" class="rounded-lg border-outline-variant bg-surface-bright focus:border-secondary focus:ring focus:ring-secondary/20 font-body-md text-body-md p-3 text-on-surface min-h-[100px]" placeholder="Contoh: Lokasi kegiatan bertempat di Desa Bojonggede RT 01/RW 04, atau catatan penting lainnya..."></textarea>
</div>
</div>
</div>
<!-- Actions -->
<div class="flex justify-between items-center w-full mt-stack-sm pt-stack-md border-t border-surface-variant">
    <button type="button" id="btn-prev" class="font-label-md text-label-md text-on-surface-variant bg-surface-container-high px-6 py-3 rounded-lg hover:bg-surface-variant transition-colors hidden" onclick="prevStep()">Kembali</button>
    <div class="ml-auto flex gap-3">
        <button type="button" id="btn-next" class="font-label-md text-label-md bg-primary-container text-on-primary rounded-lg px-8 py-3 hover:opacity-90 transition-opacity flex items-center gap-2 shadow-sm" onclick="nextStep()">
            Lanjutkan
            <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
        </button>
        <button type="submit" id="btn-submit" class="font-label-md text-label-md bg-primary text-on-primary rounded-lg px-8 py-3 hover:opacity-90 transition-opacity flex items-center gap-2 shadow-sm hidden">
            Kirim Pengajuan
            <span class="material-symbols-outlined text-[18px]">send</span>
        </button>
    </div>
</div>
</form>

</div>
</div>
</main>






<!-- Success Modal -->
<div id="success-modal" class="fixed inset-0 z-[100] hidden flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/30 backdrop-blur-sm transition-opacity opacity-0 duration-300" id="success-backdrop"></div>
    
    <div id="success-box" class="relative bg-surface-container-lowest rounded-[24px] p-8 md:p-10 max-w-md w-full text-center shadow-[0_10px_40px_rgba(0,0,0,0.1)] opacity-0 scale-90 transition-all duration-500 ease-out">
        
        <!-- Tombol Tutup (X) di Pojok Kanan Atas -->
        <a href="{{ route('home') }}" class="absolute top-4 right-4 w-9 h-9 rounded-full flex items-center justify-center text-on-surface-variant hover:text-on-surface hover:bg-surface-variant/50 transition-colors" title="Tutup">
            <span class="material-symbols-outlined text-[20px]">close</span>
        </a>
        
        <!-- Animated Checkmark -->
        <div class="w-24 h-24 bg-[#e6f4ea] rounded-full flex items-center justify-center mx-auto mb-6 transform transition-transform duration-700 delay-150 scale-0" id="success-icon" style="transition-timing-function: cubic-bezier(0.34, 1.56, 0.64, 1);">
            <span class="material-symbols-outlined text-[64px] text-[#137333]">check_circle</span>
        </div>
        
        <h3 class="font-headline-md text-headline-md text-primary mb-3">Pengajuan Berhasil!</h3>
        <p class="font-body-md text-body-md text-on-surface-variant mb-6 leading-relaxed">
            Silahkan tunggu <span class="font-bold text-on-surface">3-5 hari kerja</span> dan nantikan informasinya di dashboard anda.
        </p>
        
        <button type="button" onclick="openAppReviewModal()" class="w-full py-3 px-4 bg-gradient-to-r from-primary to-secondary text-white font-label-md text-label-md font-bold rounded-xl shadow-md hover:opacity-95 transition-all flex items-center justify-center gap-2 mb-2">
            <span class="material-symbols-outlined text-[19px]">rate_review</span>
            <span>Beri Kritik &amp; Saran</span>
        </button>
        <a href="{{ route('home') }}" class="inline-block w-full py-2.5 text-on-surface-variant hover:text-on-surface text-xs font-semibold">
            Lewati &amp; Kembali ke Beranda
        </a>
    </div>
</div>

<!-- Wizard Script -->
<script>
    const storageKey = 'form_step_' + window.location.pathname;
    const formDataKey = 'form_data_' + window.location.pathname;
    let currentStep = parseInt(sessionStorage.getItem(storageKey)) || 1;
    const totalSteps = 3;
    const form = document.getElementById('layanan-form');
    
    function saveFormData() {
        const fd = new FormData(form);
        const dataObj = {};
        for (let [key, value] of fd.entries()) {
            if (!(value instanceof File)) {
                dataObj[key] = value;
            }
        }
        sessionStorage.setItem(formDataKey, JSON.stringify(dataObj));
    }

    function getMinEndDate(startDateStr) {
        if (!startDateStr) return '';
        const parts = startDateStr.split('-');
        if (parts.length !== 3) return '';
        const year = parseInt(parts[0], 10);
        const month = parseInt(parts[1], 10) - 1;
        const day = parseInt(parts[2], 10);

        const d = new Date(year, month, day);
        d.setMonth(d.getMonth() + 1);

        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const dayStr = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${dayStr}`;
    }

    function getMaxEndDate(startDateStr) {
        if (!startDateStr) return '';
        const parts = startDateStr.split('-');
        if (parts.length !== 3) return '';
        const year = parseInt(parts[0], 10);
        const month = parseInt(parts[1], 10) - 1;
        const day = parseInt(parts[2], 10);

        const d = new Date(year, month, day);
        d.setMonth(d.getMonth() + 3);

        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const dayStr = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${dayStr}`;
    }

    function syncDateConstraints() {
        const tglMulai = form.querySelector('[name="tanggal_mulai"]');
        const tglSelesai = form.querySelector('[name="tanggal_selesai"]');
        if (tglMulai && tglSelesai) {
            if (tglMulai.value) {
                const minDate = getMinEndDate(tglMulai.value);
                tglSelesai.min = minDate;
                tglSelesai.removeAttribute('max');
                // Tidak paksa reset nilai agar user bebas memilih tanggal
                // Validasi range dilakukan saat klik Lanjut (nextStep)
            }
        }
    }

    function restoreFormData() {
        const savedData = sessionStorage.getItem(formDataKey);
        if (savedData) {
            try {
                const dataObj = JSON.parse(savedData);
                for (let key in dataObj) {
                    const radios = form.querySelectorAll(`input[type="radio"][name="${key}"]`);
                    if (radios.length > 0) {
                        radios.forEach(r => {
                            r.checked = (r.value === dataObj[key]);
                        });
                    } else {
                        const input = form.querySelector(`[name="${key}"]`);
                        if (input && input.type !== 'file') {
                            if (dataObj[key]) {
                                input.value = dataObj[key];
                            }
                        }
                    }
                }
            } catch (e) {}
        }
        const tglMulai = form.querySelector('[name="tanggal_mulai"]');
        if (tglMulai && !tglMulai.value) {
            tglMulai.value = new Date().toISOString().split('T')[0];
        }
        syncDateConstraints();
    }

    form.addEventListener('input', saveFormData);
    form.addEventListener('change', saveFormData);

    document.addEventListener('DOMContentLoaded', () => {
        restoreFormData();
        updateWizard();
        const checkedPeserta = document.querySelector('input[name="jumlah_peserta"]:checked');
        if(checkedPeserta) {
            togglePeserta(checkedPeserta.value);
        } else {
            togglePeserta('Individu (1 Orang)');
        }
        updateRealtimeDinasKuota();

        const inputJumlah = document.getElementById('input-jumlah-anggota');
        if (inputJumlah) {
            inputJumlah.addEventListener('blur', function() {
                let val = parseInt(this.value);
                if (isNaN(val) || val < 2) val = 2;
                if (val > 50) val = 50;
                this.value = val;
                if (typeof renderDynamicAnggota === 'function') renderDynamicAnggota(val);
                updateRealtimeDinasKuota();
            });
        }

        const selectDinas = form.querySelector('select[name="dinas_id"]');
        if (selectDinas) {
            selectDinas.addEventListener('change', updateRealtimeDinasKuota);
        }

        const tglMulai = form.querySelector('[name="tanggal_mulai"]');
        const tglSelesai = form.querySelector('[name="tanggal_selesai"]');
        if (tglMulai) {
            tglMulai.addEventListener('change', syncDateConstraints);
            tglMulai.addEventListener('input', syncDateConstraints);
        }
        if (tglSelesai) {
            tglSelesai.addEventListener('change', () => {
                // Validasi dilakukan saat tombol Lanjut ditekan (nextStep)
                // agar user bebas mengganti bulan/tahun di date picker tanpa terganggu alert
            });
        }
    });
    
    function updateWizard() {
        // Hide all steps
        for (let i = 1; i <= totalSteps; i++) {
            document.getElementById('step-' + i).classList.add('hidden');
        }
        // Show current step
        document.getElementById('step-' + currentStep).classList.remove('hidden');
        
        // Update Buttons
        const btnPrev = document.getElementById('btn-prev');
        const btnNext = document.getElementById('btn-next');
        const btnSubmit = document.getElementById('btn-submit');
        
        if (currentStep === 1) {
            btnPrev.classList.add('hidden');
            btnNext.classList.remove('hidden');
            btnSubmit.classList.add('hidden');
        } else if (currentStep === totalSteps) {
            btnPrev.classList.remove('hidden');
            btnNext.classList.add('hidden');
            btnSubmit.classList.remove('hidden');
        } else {
            btnPrev.classList.remove('hidden');
            btnNext.classList.remove('hidden');
            btnSubmit.classList.add('hidden');
        }
        
        // Update Sidebar Timeline
        const sidebar = document.getElementById('stepper-sidebar');
        if (sidebar) {
            const listItems = sidebar.querySelectorAll('li');
            listItems.forEach((li, index) => {
                const stepNum = index + 1;
                const dot = li.querySelector('span');
                const title = li.querySelector('h5');
                const subtitle = li.querySelector('p');
                
                if (stepNum < currentStep) {
                    // Completed
                    dot.className = 'absolute -left-[9px] top-1 flex items-center justify-center w-4 h-4 rounded-full bg-secondary ring-4 ring-surface-container-lowest';
                    title.className = 'font-label-md text-label-md text-primary font-bold';
                    subtitle.className = 'font-caption text-caption text-secondary';
                    subtitle.textContent = 'Selesai';
                } else if (stepNum === currentStep) {
                    // Active
                    dot.className = 'absolute -left-[9px] top-1 flex items-center justify-center w-4 h-4 rounded-full bg-secondary ring-4 ring-surface-container-lowest';
                    title.className = 'font-label-md text-label-md text-primary font-bold';
                    subtitle.className = 'font-caption text-caption text-secondary';
                    subtitle.textContent = 'Sedang Berlangsung';
                } else {
                    // Pending
                    dot.className = 'absolute -left-[9px] top-1 flex items-center justify-center w-4 h-4 rounded-full bg-surface-variant ring-4 ring-surface-container-lowest border border-outline-variant';
                    title.className = 'font-label-md text-label-md text-on-surface-variant';
                    subtitle.className = 'font-caption text-caption text-outline';
                    subtitle.textContent = 'Menunggu';
                }
            });
        }
        
        // Scroll to top of form
        window.scrollTo({ top: 0, behavior: 'smooth' });
        updateRealtimeDinasKuota();
    }
    
    function nextStep() {
        // Validate inputs in the current step
        const currentStepEl = document.getElementById('step-' + currentStep);
        const inputs = currentStepEl.querySelectorAll('input, select, textarea');
        let isValid = true;
        
        for (let i = 0; i < inputs.length; i++) {
            if (!inputs[i].checkValidity()) {
                inputs[i].reportValidity();
                isValid = false;
                break;
            }
        }

        const tglMulai = form.querySelector('[name="tanggal_mulai"]');
        const tglSelesai = form.querySelector('[name="tanggal_selesai"]');
        if (isValid && tglMulai && tglSelesai && tglMulai.value && tglSelesai.value) {
            const minDate = getMinEndDate(tglMulai.value);
            if (minDate && tglSelesai.value < minDate) {
                alert('Masa berlaku kegiatan minimal 1 (satu) bulan dari tanggal mulai.');
                tglSelesai.focus();
                isValid = false;
            }
        }

        if (isValid && currentStep === 2) {
            const selectDinas = form.querySelector('select[name="dinas_id"]');
            if (selectDinas && selectDinas.value) {
                const opt = selectDinas.options[selectDinas.selectedIndex];
                const baseKuota = parseInt(opt.getAttribute('data-base-kuota') || '0');
                const totalPendaftar = getJumlahPendaftarSaatIni();
                if (baseKuota < totalPendaftar) {
                    alert(`Instansi "${opt.getAttribute('data-original-name') || ''}" tidak memiliki kuota yang cukup untuk ${totalPendaftar} orang pendaftar (sisa kuota: ${baseKuota}). Silakan pilih instansi lain.`);
                    selectDinas.focus();
                    isValid = false;
                }
            }
        }
        
        if (isValid && currentStep < totalSteps) {
            currentStep++;
            sessionStorage.setItem(storageKey, currentStep);
            updateWizard();
        }
    }
    
    function prevStep() {
        if (currentStep > 1) {
            currentStep--;
            sessionStorage.setItem(storageKey, currentStep);
            updateWizard();
        }
    }

    // Handle File Input Preview
    document.querySelectorAll('input[type="file"]').forEach(input => {
        const label = input.closest('label');
        if (!label) return;
        const titleSpan = label.querySelector('span:nth-of-type(2)');
        const iconSpan = label.querySelector('.material-symbols-outlined');
        
        if (!titleSpan || !iconSpan) return;

        const originalTitle = titleSpan.textContent;
        const originalIcon = iconSpan.textContent;

        input.addEventListener('change', function(e) {
            let fileBadge = label.querySelector('.uploaded-file-badge');
            if (this.files && this.files.length > 0) {
                const fileName = this.files[0].name;
                
                // Judul deskripsi seperti 'Upload KTP' tetap tampil
                titleSpan.textContent = originalTitle;
                titleSpan.classList.remove('text-primary');
                titleSpan.classList.add('text-[#137333]', 'font-bold');
                
                // Tampilkan nama file dalam badge terpisah di bawah judul
                if (!fileBadge) {
                    fileBadge = document.createElement('div');
                    fileBadge.className = 'uploaded-file-badge flex items-center justify-center gap-1.5 text-xs font-semibold text-[#137333] bg-white/90 border border-[#137333]/30 rounded-lg py-1 px-2.5 max-w-[95%] mx-auto shadow-xs mt-1';
                    titleSpan.insertAdjacentElement('afterend', fileBadge);
                }
                fileBadge.innerHTML = `<span class="material-symbols-outlined text-[15px] shrink-0 text-[#137333]">description</span><span class="truncate" title="${fileName}">${fileName}</span>`;
                fileBadge.classList.remove('hidden');
                
                iconSpan.textContent = 'check_circle';
                iconSpan.classList.remove('text-secondary');
                iconSpan.classList.add('text-[#137333]');
                
                label.classList.remove('border-dashed', 'border-outline-variant', 'bg-surface-bright');
                label.classList.add('border-solid', 'border-[#137333]', 'bg-[#e6f4ea]');
            } else {
                titleSpan.textContent = originalTitle;
                titleSpan.classList.add('text-primary');
                titleSpan.classList.remove('text-[#137333]', 'font-bold');
                
                if (fileBadge) {
                    fileBadge.classList.add('hidden');
                }

                iconSpan.textContent = originalIcon;
                iconSpan.classList.add('text-secondary');
                iconSpan.classList.remove('text-[#137333]');
                
                label.classList.add('border-dashed', 'border-outline-variant', 'bg-surface-bright');
                label.classList.remove('border-solid', 'border-[#137333]', 'bg-[#e6f4ea]');
            }
        });
    });

    // Handle Form Submit
    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const checkedPeserta = document.querySelector('input[name="jumlah_peserta"]:checked');
        const isKolektif = checkedPeserta && checkedPeserta.value.includes('Kolektif');
        const fileDaftarPeserta = document.getElementById('file_daftar_peserta');
        if (isKolektif && (!fileDaftarPeserta || !fileDaftarPeserta.files || !fileDaftarPeserta.files.length)) {
            alert('Pendaftaran jalur Kolektif wajib mengunggah berkas formulir Excel yang telah diisi pada Dokumen Persyaratan.');
            if (fileDaftarPeserta) fileDaftarPeserta.focus();
            return;
        }
        
        const btnSubmit = document.getElementById('btn-submit');
        const originalText = btnSubmit.innerHTML;
        btnSubmit.innerHTML = 'Mengirim...';
        btnSubmit.disabled = true;

        const formData = new FormData(form);
        
        fetch('{{ route("layanan.submit") }}', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            btnSubmit.innerHTML = originalText;
            btnSubmit.disabled = false;
            
            if (data.status === 'success') {
                if (typeof handleLayananSubmitSuccess === 'function') {
                    handleLayananSubmitSuccess(data, storageKey, formDataKey);
                } else {
                    window.location.href = "{{ route('home') }}";
                }
            } else {
                alert(data.message || 'Terjadi kesalahan saat memproses data.');
            }
        })
        .catch(error => {
            btnSubmit.innerHTML = originalText;
            btnSubmit.disabled = false;
            alert('Terjadi kesalahan koneksi.');
            console.error(error);
        });
    });

    function getJumlahPendaftarSaatIni() {
        const checkedRadio = document.querySelector('input[name="jumlah_peserta"]:checked');
        if (checkedRadio && checkedRadio.value.includes('Kelompok')) {
            const inputJumlah = document.getElementById('input-jumlah-anggota');
            return inputJumlah ? (parseInt(inputJumlah.value) || 2) : 2;
        }
        return 1;
    }

    function ubahJumlahAnggota(delta) {
        const inputJumlah = document.getElementById('input-jumlah-anggota');
        if (!inputJumlah) return;
        let val = parseInt(inputJumlah.value) || 2;
        val += delta;
        if (val < 2) val = 2;
        if (val > 50) val = 50;
        inputJumlah.value = val;
        if (typeof renderDynamicAnggota === 'function') renderDynamicAnggota(val);
        updateRealtimeDinasKuota();
    }

    function handleJumlahAnggotaInput(inputEl) {
        let val = parseInt(inputEl.value);
        if (!isNaN(val) && val >= 2) {
            if (val > 50) val = 50;
            if (typeof renderDynamicAnggota === 'function') renderDynamicAnggota(val);
            updateRealtimeDinasKuota();
        }
    }

    function updateRealtimeDinasKuota() {
        const totalPendaftar = getJumlahPendaftarSaatIni();
        const selectDinas = form.querySelector('select[name="dinas_id"]');
        if (!selectDinas) return;

        const warningEl = document.getElementById('dinas-quota-warning');
        let selectedOptionInvalid = false;
        let selectedDinasName = '';
        let selectedDinasKuota = 0;
        let visibleCount = 0;

        Array.from(selectDinas.options).forEach(opt => {
            if (!opt.value) return;
            const baseName = opt.getAttribute('data-original-name') || opt.text.split(' (Sisa Kuota')[0].split(' (Sisa:')[0].split(' (Kuota')[0].trim();
            if (!opt.getAttribute('data-original-name')) {
                opt.setAttribute('data-original-name', baseName);
            }
            const baseKuota = parseInt(opt.getAttribute('data-base-kuota') || '0');

            if (baseKuota >= totalPendaftar) {
                visibleCount++;
                opt.hidden = false;
                opt.style.display = '';
                opt.disabled = false;
                opt.text = `${baseName} (Sisa Kuota: ${baseKuota})`;
            } else {
                // Kuota instansi tidak mencukupi untuk jumlah pendaftar -> sembunyikan (hide) dari dropdown
                opt.hidden = true;
                opt.style.display = 'none';
                opt.disabled = true;
                if (opt.selected) {
                    selectedOptionInvalid = true;
                    selectedDinasName = baseName;
                    selectedDinasKuota = baseKuota;
                    opt.selected = false;
                    selectDinas.value = '';
                }
            }
        });

        const defaultOpt = selectDinas.options[0];
        if (defaultOpt) {
            if (visibleCount === 0) {
                defaultOpt.text = totalPendaftar > 1
                    ? `-- Tidak Ada Instansi dengan Kuota Cukup (Minimal ${totalPendaftar} slot) --`
                    : `-- Tidak ada instansi yang membuka kuota saat ini --`;
            } else {
                defaultOpt.text = '-- Pilih Instansi / Dinas (Hanya yang Membuka Kuota) --';
            }
        }

        if (warningEl) {
            if (visibleCount === 0) {
                warningEl.className = 'mt-2 p-3 rounded-lg border border-error/40 bg-error/10 text-error flex items-center gap-2 text-sm';
                warningEl.innerHTML = `<span class="material-symbols-outlined text-[18px]">error</span><span>Maaf, tidak ada instansi yang memiliki sisa kuota minimal <strong>${totalPendaftar} slot</strong> untuk kelompok Anda.</span>`;
            } else if (selectedOptionInvalid) {
                warningEl.className = 'mt-2 p-3 rounded-lg border border-amber-500/40 bg-amber-50 text-amber-800 flex items-center gap-2 text-sm';
                warningEl.innerHTML = `<span class="material-symbols-outlined text-[18px]">warning</span><span>Pilihan instansi sebelumnya (<strong>${selectedDinasName}</strong>) otomatis direset karena kuotanya (${selectedDinasKuota}) kurang dari <strong>${totalPendaftar} orang</strong>. Hanya instansi dengan kuota &ge; ${totalPendaftar} yang ditampilkan.</span>`;
            } else if (totalPendaftar > 1 && selectDinas.value) {
                const selectedOpt = selectDinas.options[selectDinas.selectedIndex];
                const baseKuota = parseInt(selectedOpt.getAttribute('data-base-kuota') || '0');
                const sisa = baseKuota - totalPendaftar;
                warningEl.className = 'mt-2 p-3 rounded-lg border border-secondary/40 bg-secondary/10 text-secondary flex items-center gap-2 text-sm';
                warningEl.innerHTML = `<span class="material-symbols-outlined text-[18px]">info</span><span>Pendaftaran kelompok <strong>${totalPendaftar} orang</strong> akan memotong <strong>${totalPendaftar} kuota</strong> instansi secara otomatis (sisa kuota instansi menjadi ${sisa}).</span>`;
            } else if (totalPendaftar > 1) {
                warningEl.className = 'mt-2 p-3 rounded-lg border border-secondary/40 bg-secondary/10 text-secondary flex items-center gap-2 text-sm';
                warningEl.innerHTML = `<span class="material-symbols-outlined text-[18px]">info</span><span>Menampilkan <strong>${visibleCount} instansi</strong> yang memiliki sisa kuota minimal <strong>${totalPendaftar} slot</strong>. Instansi yang kuotanya kurang dari ${totalPendaftar} otomatis disembunyikan.</span>`;
            } else {
                warningEl.className = 'hidden';
                warningEl.innerHTML = '';
            }
        }
    }

            function togglePeserta(value) {
        const containerJumlahKelompok = document.getElementById('container-jumlah-kelompok');
        const containerDynamicAnggota = document.getElementById('container-dynamic-anggota');
        const containerInfoKolektif = document.getElementById('container-info-kolektif');
        const containerUploadKolektif = document.getElementById('container-upload-kolektif');
        const fileDaftarPeserta = document.getElementById('file_daftar_peserta');
        const inputJumlah = document.getElementById('input-jumlah-anggota');

        if (value && value.includes('Kolektif')) {
            // Sembunyikan kelompok (agar form tidak bertambah kolom anggota)
            if (containerJumlahKelompok) containerJumlahKelompok.style.display = 'none';
            if (containerDynamicAnggota) {
                containerDynamicAnggota.style.display = 'none';
                containerDynamicAnggota.innerHTML = '';
            }
            // Tampilkan tombol unduh template & upload pada langkah 3
            if (containerInfoKolektif) containerInfoKolektif.style.display = 'flex';
            if (containerUploadKolektif) containerUploadKolektif.style.display = 'flex';
            if (fileDaftarPeserta) fileDaftarPeserta.required = true;
        } else if (value && value.includes('Kelompok')) {
            if (containerInfoKolektif) containerInfoKolektif.style.display = 'none';
            if (containerUploadKolektif) containerUploadKolektif.style.display = 'none';
            if (fileDaftarPeserta) fileDaftarPeserta.required = false;

            if (containerJumlahKelompok) {
                containerJumlahKelompok.style.display = 'flex';
            }
            if (containerDynamicAnggota) {
                containerDynamicAnggota.style.display = 'flex';
            }

            let count = inputJumlah ? (parseInt(inputJumlah.value) || 2) : 2;
            if (count < 2) count = 2;
            if (inputJumlah) inputJumlah.value = count;
            if (typeof renderDynamicAnggota === 'function') {
                renderDynamicAnggota(count);
            }
        } else {
            // Individu: Form bersih, tetap standar
            if (containerInfoKolektif) containerInfoKolektif.style.display = 'none';
            if (containerUploadKolektif) containerUploadKolektif.style.display = 'none';
            if (fileDaftarPeserta) fileDaftarPeserta.required = false;

            if (containerJumlahKelompok) {
                containerJumlahKelompok.style.display = 'none';
            }
            if (containerDynamicAnggota) {
                containerDynamicAnggota.style.display = 'none';
                containerDynamicAnggota.innerHTML = '';
            }
        }
        if (typeof updateRealtimeDinasKuota === 'function') {
            updateRealtimeDinasKuota();
        }
    }

    const inputKolektif = document.getElementById('file_daftar_peserta');
    if (inputKolektif) {
        inputKolektif.addEventListener('change', function() {
            const display = document.getElementById('label-file-kolektif');
            if (display && this.files && this.files.length) {
                display.textContent = 'Berkas dipilih: ' + this.files[0].name;
                display.classList.remove('text-primary');
                display.classList.add('text-secondary', 'font-bold');
            }
        });
    }
</script>

@endsection








@include('pelayanan.partials.datalist_instansi')
