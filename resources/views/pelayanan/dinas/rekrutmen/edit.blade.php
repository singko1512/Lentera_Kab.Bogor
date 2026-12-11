@extends('pelayanan.layouts.dinas_stitch')

@section('content')
<div class="max-w-3xl mx-auto space-y-6 pb-12">
    <!-- Page Header -->
    <div class="flex items-center gap-4 bg-white p-6 rounded-2xl border border-outline-variant/30 shadow-soft">
        <a href="{{ route('dinas.rekrutmen.index') }}" class="w-10 h-10 rounded-xl bg-surface-container flex items-center justify-center text-on-surface-variant hover:bg-primary hover:text-white transition-all shrink-0" title="Kembali">
            <span class="material-symbols-outlined text-[20px]">arrow_back</span>
        </a>
        <div>
            <h2 class="text-2xl font-bold text-on-surface tracking-tight">Edit Formasi Lowongan Magang</h2>
            <p class="text-xs text-on-surface-variant mt-0.5">Perbarui informasi formasi, alokasi kuota, atau status pembukaan lowongan.</p>
        </div>
    </div>

    @if ($errors->any())
    <div class="bg-rose-50 text-rose-700 p-4 rounded-2xl border border-rose-200 flex gap-3 shadow-xs">
        <span class="material-symbols-outlined text-rose-500 shrink-0 mt-0.5">error</span>
        <div>
            <p class="font-bold text-xs uppercase tracking-wider mb-1">Periksa Formulir Anda:</p>
            <ul class="list-disc pl-4 text-xs space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif

    <div class="bg-white rounded-2xl shadow-soft border border-outline-variant/30 overflow-hidden">
        <form action="{{ route('dinas.rekrutmen.update', $rekrutmen->id) }}" method="POST" class="p-6 md:p-8 space-y-6">
            @csrf
            @method('PUT')
            
            <!-- Penempatan Bidang -->
            <div class="space-y-1.5">
                <label class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-primary text-[18px]">account_tree</span>
                    <span>Penempatan Bidang / Unit Kerja <span class="text-rose-500">*</span></span>
                </label>
                <div class="relative">
                    <select name="bidang_id" required class="w-full bg-slate-50 border border-outline-variant rounded-xl px-4 py-3 text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary appearance-none pr-10">
                        <option value="" disabled {{ empty($rekrutmen->bidang_id) ? 'selected' : '' }}>-- Pilih Bidang / Unit Kerja --</option>
                        @foreach($bidangs as $bidang)
                        <option value="{{ $bidang->id }}" {{ old('bidang_id', $rekrutmen->bidang_id) == $bidang->id ? 'selected' : '' }}>{{ $bidang->name }}</option>
                        @endforeach
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-on-surface-variant">
                        <span class="material-symbols-outlined text-[20px]">expand_more</span>
                    </div>
                </div>
                <p class="text-[11px] text-on-surface-variant">Bidang / divisi pembimbing yang menaungi peserta magang.</p>
            </div>

            <!-- Judul Lowongan -->
            <div class="space-y-1.5">
                <label class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-primary text-[18px]">badge</span>
                    <span>Nama Formasi / Judul Posisi <span class="text-rose-500">*</span></span>
                </label>
                <input type="text" name="judul" value="{{ old('judul', $rekrutmen->judul) }}" class="w-full bg-slate-50 border border-outline-variant rounded-xl px-4 py-3 text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary" required maxlength="150">
                <p class="text-[11px] text-on-surface-variant">Nama posisi atau judul formasi magang.</p>
            </div>

            <!-- Kuota & Tanggal Penutupan -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-primary text-[18px]">group</span>
                        <span>Kuota Peserta <span class="text-rose-500">*</span></span>
                    </label>
                    <div class="relative">
                        <input type="number" name="kuota" value="{{ old('kuota', $rekrutmen->kuota) }}" class="w-full bg-slate-50 border border-outline-variant rounded-xl px-4 py-3 text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary" required min="1" max="1000">
                        <span class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-semibold text-slate-400">Orang</span>
                    </div>
                    <p class="text-[11px] text-on-surface-variant">Kapasitas maksimal kuota peserta yang dibuka.</p>
                </div>
                
                <div class="space-y-1.5">
                    <label class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-primary text-[18px]">event</span>
                        <span>Batas Tanggal Penutupan</span>
                    </label>
                    <input type="date" name="tanggal_berakhir" value="{{ old('tanggal_berakhir', $rekrutmen->tanggal_berakhir ? $rekrutmen->tanggal_berakhir->format('Y-m-d') : '') }}" class="w-full bg-slate-50 border border-outline-variant rounded-xl px-4 py-3 text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary">
                    <p class="text-[11px] text-on-surface-variant">Kosongkan jika lowongan terus dibuka tanpa batas waktu.</p>
                </div>
            </div>

            <!-- Persyaratan / Kualifikasi -->
            <div class="space-y-1.5">
                <label class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-primary text-[18px]">description</span>
                    <span>Persyaratan & Kualifikasi Khusus</span>
                </label>
                <textarea name="deskripsi_persyaratan" rows="4" class="w-full bg-slate-50 border border-outline-variant rounded-xl px-4 py-3 text-sm text-on-surface focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary leading-relaxed">{{ old('deskripsi_persyaratan', $rekrutmen->deskripsi_persyaratan) }}</textarea>
                <p class="text-[11px] text-on-surface-variant">Kualifikasi jurusan, keahlian khusus, atau syarat tambahan (opsional).</p>
            </div>

            <!-- Status Publikasi -->
            <div class="p-4 rounded-xl bg-slate-50 border border-outline-variant/40 space-y-2">
                <label class="text-xs font-bold text-slate-700 uppercase tracking-wider block">Status Pembukaan Lowongan</label>
                <div class="flex flex-wrap items-center gap-6">
                    <label class="flex items-center gap-2 cursor-pointer group">
                        <input type="radio" name="is_active" value="1" {{ old('is_active', $rekrutmen->is_active ? '1' : '0') == '1' ? 'checked' : '' }} class="w-4 h-4 text-primary border-outline-variant focus:ring-primary">
                        <span class="text-sm font-semibold text-emerald-700 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            Aktif / Buka Pendaftaran
                        </span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer group">
                        <input type="radio" name="is_active" value="0" {{ old('is_active', $rekrutmen->is_active ? '1' : '0') == '0' ? 'checked' : '' }} class="w-4 h-4 text-primary border-outline-variant focus:ring-primary">
                        <span class="text-sm font-semibold text-slate-500 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                            Tutup Sementara / Draft
                        </span>
                    </label>
                </div>
            </div>

            <div class="pt-4 border-t border-outline-variant/30 flex items-center justify-end gap-3">
                <a href="{{ route('dinas.rekrutmen.index') }}" class="px-5 py-2.5 bg-slate-100 text-slate-700 text-xs font-bold rounded-xl hover:bg-slate-200 transition-all">Batal</a>
                <button type="submit" class="px-6 py-2.5 bg-primary text-white text-xs font-bold rounded-xl hover:bg-primary/90 hover:shadow-md transition-all flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">save</span>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
