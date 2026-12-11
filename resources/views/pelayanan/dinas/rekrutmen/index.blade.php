@extends('pelayanan.layouts.dinas_stitch')

@section('content')
@php
    $rawDinasName = $dinas->name ?? $dinas->nama ?? Auth::user()->dinas->name ?? Auth::user()->dinas->nama ?? 'Instansi';
    $dinasSingkat = \App\Models\Dinas::formatSingkatan($rawDinasName);
@endphp

<div class="max-w-container-max mx-auto space-y-6 pb-12" x-data="{ search: '', statusFilter: 'all' }">
    <!-- Page Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 bg-white p-6 rounded-2xl border border-outline-variant/30 shadow-soft">
        <div>
            <div class="flex items-center gap-2 mb-1">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-primary/10 text-primary border border-primary/20">
                    <span class="material-symbols-outlined text-[16px]">business</span>
                    {{ $dinasSingkat }}
                </span>
                <span class="text-caption text-on-surface-variant">• Rekrutmen Internal</span>
            </div>
            <h2 class="text-2xl md:text-3xl font-bold text-on-surface tracking-tight">Daftar Rekrutmen & Lowongan Magang</h2>
            <p class="text-sm text-on-surface-variant mt-1">Kelola formasi, alokasi kuota, dan status pembukaan lowongan magang yang dapat dipilih pemohon.</p>
        </div>
        <a href="{{ route('dinas.rekrutmen.create') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-primary text-white font-semibold text-sm hover:bg-primary/90 hover:shadow-lg hover:-translate-y-0.5 transition-all shadow-sm shrink-0">
            <span class="material-symbols-outlined text-[20px]">add_circle</span>
            <span>Buka Lowongan Baru</span>
        </a>
    </div>

    @if(session('success'))
    <div class="p-4 rounded-xl bg-emerald-50 text-emerald-800 font-medium flex items-center gap-3 border border-emerald-200 shadow-xs">
        <span class="material-symbols-outlined text-emerald-600 text-[22px]">check_circle</span>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('success_swal'))
    <div class="p-4 rounded-xl bg-emerald-50 text-emerald-800 font-medium flex items-center gap-3 border border-emerald-200 shadow-xs">
        <span class="material-symbols-outlined text-emerald-600 text-[22px]">check_circle</span>
        <span>{{ session('success_swal') }}</span>
    </div>
    @endif

    <!-- Stat Cards Overview -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Card 1: Total Lowongan -->
        <div class="bg-white p-5 rounded-2xl border border-outline-variant/30 shadow-soft flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-primary border border-blue-100 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[26px]">work</span>
            </div>
            <div>
                <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Total Formasi</p>
                <h4 class="text-2xl font-bold text-on-surface mt-0.5">{{ $totalLowongan ?? $rekrutmen->count() }}</h4>
                <p class="text-xs text-on-surface-variant mt-0.5">Bidang / Unit Terdaftar</p>
            </div>
        </div>

        <!-- Card 2: Formasi Aktif -->
        <div class="bg-white p-5 rounded-2xl border border-outline-variant/30 shadow-soft flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[26px]">check_circle</span>
            </div>
            <div>
                <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Formasi Aktif</p>
                <h4 class="text-2xl font-bold text-emerald-700 mt-0.5">{{ $lowonganAktif ?? $rekrutmen->where('is_active', true)->count() }}</h4>
                <p class="text-xs text-emerald-600 font-medium mt-0.5">Terbuka untuk Pendaftar</p>
            </div>
        </div>

        <!-- Card 3: Total Kuota -->
        <div class="bg-white p-5 rounded-2xl border border-outline-variant/30 shadow-soft flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 border border-purple-100 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[26px]">group</span>
            </div>
            <div>
                <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Alokasi Total Kuota</p>
                <h4 class="text-2xl font-bold text-on-surface mt-0.5">{{ $totalKuota ?? $rekrutmen->sum('kuota') }}</h4>
                <p class="text-xs text-on-surface-variant mt-0.5">Kapasitas Keseluruhan</p>
            </div>
        </div>

        <!-- Card 4: Sisa Kuota Tersedia -->
        <div class="bg-white p-5 rounded-2xl border border-outline-variant/30 shadow-soft flex items-center gap-4">
            @php
                $sisaGlobal = $totalSisaKuota ?? $rekrutmen->sum(fn($r) => $r->slot_tersedia);
            @endphp
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[26px]">how_to_reg</span>
            </div>
            <div>
                <p class="text-xs font-semibold text-on-surface-variant uppercase tracking-wider">Sisa Slot Tersedia</p>
                <h4 class="text-2xl font-bold {{ $sisaGlobal > 0 ? 'text-amber-700' : 'text-rose-600' }} mt-0.5">{{ $sisaGlobal }}</h4>
                <p class="text-xs text-on-surface-variant mt-0.5">Slot Kosong Dapat Dipilih</p>
            </div>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white p-4 rounded-2xl border border-outline-variant/30 shadow-soft flex flex-col sm:flex-row items-center justify-between gap-4">
        <!-- Search Input -->
        <div class="relative w-full sm:w-80">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-on-surface-variant text-[20px]">search</span>
            <input type="text" x-model="search" placeholder="Cari nama bidang atau formasi..." class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-outline-variant bg-surface-container-low text-sm text-on-surface placeholder:text-on-surface-variant/70 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all">
            <button x-show="search.length > 0" @click="search = ''" class="absolute right-3 top-1/2 -translate-y-1/2 text-on-surface-variant hover:text-on-surface" type="button">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <!-- Filter Status Tabs -->
        <div class="flex items-center gap-1.5 p-1 bg-surface-container-low border border-outline-variant/40 rounded-xl self-stretch sm:self-auto">
            <button type="button" @click="statusFilter = 'all'" :class="statusFilter === 'all' ? 'bg-white text-primary font-bold shadow-xs' : 'text-on-surface-variant hover:text-on-surface font-medium'" class="px-3.5 py-1.5 rounded-lg text-xs transition-all">
                Semua Status
            </button>
            <button type="button" @click="statusFilter = 'active'" :class="statusFilter === 'active' ? 'bg-white text-emerald-700 font-bold shadow-xs' : 'text-on-surface-variant hover:text-on-surface font-medium'" class="px-3.5 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                Dibuka
            </button>
            <button type="button" @click="statusFilter = 'inactive'" :class="statusFilter === 'inactive' ? 'bg-white text-rose-700 font-bold shadow-xs' : 'text-on-surface-variant hover:text-on-surface font-medium'" class="px-3.5 py-1.5 rounded-lg text-xs transition-all flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                Ditutup
            </button>
        </div>
    </div>

    <!-- Data Table Card -->
    <div class="bg-white rounded-2xl shadow-soft border border-outline-variant/30 overflow-hidden">
        <div class="overflow-x-auto w-full">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#F8FAFC] border-b border-outline-variant/40">
                        <th class="py-4 px-6 text-xs font-bold text-slate-500 uppercase tracking-wider">Nama Posisi & Bidang</th>
                        <th class="py-4 px-6 text-xs font-bold text-slate-500 uppercase tracking-wider">Kualifikasi / Persyaratan</th>
                        <th class="py-4 px-6 text-xs font-bold text-slate-500 uppercase tracking-wider text-center">Status Kuota</th>
                        <th class="py-4 px-6 text-xs font-bold text-slate-500 uppercase tracking-wider text-center">Status Publikasi</th>
                        <th class="py-4 px-6 text-xs font-bold text-slate-500 uppercase tracking-wider text-right pr-6">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-outline-variant/30 text-sm text-on-surface">
                    @forelse($rekrutmen as $r)
                    @php
                        $bidangName = $r->bidang->name ?? 'Bidang Umum';
                        $judulPosisi = $r->judul ?? $bidangName;
                        $slotTersedia = $r->slot_tersedia;
                        $kuotaTotal = (int) $r->kuota;
                        $terisi = max(0, $kuotaTotal - $slotTersedia);
                        $percentTerisi = $kuotaTotal > 0 ? min(100, round(($terisi / $kuotaTotal) * 100)) : 0;
                        
                        if ($slotTersedia <= 0) {
                            $kuotaBadge = 'bg-rose-50 text-rose-700 border-rose-200';
                            $progressColor = 'bg-rose-500';
                        } elseif ($slotTersedia <= 2) {
                            $kuotaBadge = 'bg-amber-50 text-amber-700 border-amber-200';
                            $progressColor = 'bg-amber-500';
                        } else {
                            $kuotaBadge = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                            $progressColor = 'bg-emerald-500';
                        }
                    @endphp
                    <tr class="hover:bg-slate-50/70 transition-colors group"
                        x-show="(statusFilter === 'all' || (statusFilter === 'active' && {{ $r->is_active ? 'true' : 'false' }}) || (statusFilter === 'inactive' && {{ !$r->is_active ? 'true' : 'false' }})) && ('{{ strtolower(addslashes($judulPosisi . ' ' . $bidangName . ' ' . ($r->deskripsi_persyaratan ?? ''))) }}'.includes(search.toLowerCase()))">
                        
                        <!-- Nama Posisi & Bidang -->
                        <td class="py-4 px-6">
                            <div class="flex items-start gap-3">
                                <div class="w-10 h-10 rounded-xl bg-blue-50 text-primary border border-blue-100 flex items-center justify-center shrink-0 mt-0.5">
                                    <span class="material-symbols-outlined text-[20px]">apartment</span>
                                </div>
                                <div class="space-y-1">
                                    <p class="font-bold text-on-surface text-base group-hover:text-primary transition-colors leading-snug">
                                        {{ $judulPosisi }}
                                    </p>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-xs font-semibold bg-surface-container text-on-surface-variant border border-outline-variant/50">
                                            <span class="material-symbols-outlined text-[14px]">account_tree</span>
                                            {{ $bidangName }}
                                        </span>
                                        @if($r->tanggal_berakhir)
                                        <span class="inline-flex items-center gap-1 text-xs text-on-surface-variant" title="Tanggal Penutupan">
                                            <span class="material-symbols-outlined text-[14px] text-amber-600">event</span>
                                            <span>Batas: {{ \Carbon\Carbon::parse($r->tanggal_berakhir)->translatedFormat('d M Y') }}</span>
                                        </span>
                                        @else
                                        <span class="inline-flex items-center gap-1 text-xs text-slate-400">
                                            <span class="material-symbols-outlined text-[14px]">all_inclusive</span>
                                            <span>Terbuka Kontinu</span>
                                        </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </td>

                        <!-- Deskripsi / Persyaratan -->
                        <td class="py-4 px-6 max-w-sm">
                            @if(!empty($r->deskripsi_persyaratan))
                            <p class="text-xs text-on-surface-variant leading-relaxed line-clamp-2" title="{{ $r->deskripsi_persyaratan }}">
                                {{ $r->deskripsi_persyaratan }}
                            </p>
                            @else
                            <span class="text-xs text-slate-400 italic">Tidak ada syarat khusus</span>
                            @endif
                        </td>

                        <!-- Status Kuota & Progress Bar -->
                        <td class="py-4 px-6 text-center">
                            <div class="inline-flex flex-col items-center gap-1.5 min-w-[130px]">
                                <div class="flex items-center justify-between w-full text-xs font-semibold">
                                    <span class="text-slate-600">Sisa: <strong class="{{ $slotTersedia > 0 ? 'text-primary' : 'text-rose-600' }}">{{ $slotTersedia }}</strong></span>
                                    <span class="text-slate-400">Total: {{ $kuotaTotal }}</span>
                                </div>
                                <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden border border-slate-200/60">
                                    <div class="{{ $progressColor }} h-2 rounded-full transition-all duration-500" style="width: {{ $percentTerisi }}%"></div>
                                </div>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold border {{ $kuotaBadge }}">
                                    @if($slotTersedia <= 0)
                                        Kuota Penuh
                                    @else
                                        {{ $terisi }} Terisi ({{ $percentTerisi }}%)
                                    @endif
                                </span>
                            </div>
                        </td>

                        <!-- Status Publikasi -->
                        <td class="py-4 px-6 text-center">
                            @if($r->is_active)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shadow-2xs">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span>Aktif / Dibuka</span>
                            </span>
                            @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                <span>Ditutup / Draft</span>
                            </span>
                            @endif
                        </td>

                        <!-- Aksi -->
                        <td class="py-4 px-6 pr-6 text-right">
                            <div class="flex items-center justify-end gap-1.5">
                                <a href="{{ route('dinas.rekrutmen.edit', $r->id) }}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-surface-container text-on-surface-variant hover:bg-primary hover:text-white transition-all text-xs font-semibold" title="Edit Formasi">
                                    <span class="material-symbols-outlined text-[16px]">edit</span>
                                    <span>Edit</span>
                                </a>
                                
                                <div x-data="{ showModal: false }" class="inline-block">
                                    <button @click="showModal = true" type="button" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white transition-all text-xs font-semibold border border-rose-200/60" title="Hapus Formasi">
                                        <span class="material-symbols-outlined text-[16px]">delete</span>
                                        <span>Hapus</span>
                                    </button>

                                    <!-- Delete Modal -->
                                    <div x-show="showModal" x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4" x-cloak>
                                        <div @click.away="showModal = false" x-transition.scale.origin.bottom class="bg-white rounded-2xl p-6 max-w-sm w-full shadow-2xl text-center relative border-t-4 border-rose-500">
                                            <div class="w-14 h-14 rounded-full bg-rose-50 text-rose-600 border border-rose-100 flex items-center justify-center mx-auto mb-4">
                                                <span class="material-symbols-outlined text-[32px]">warning</span>
                                            </div>
                                            <h3 class="text-lg font-bold mb-2 text-on-surface">Hapus Formasi Lowongan?</h3>
                                            <p class="text-xs text-on-surface-variant mb-6 leading-relaxed">
                                                Formasi <strong>{{ $judulPosisi }}</strong> akan dihapus dari daftar lowongan instansi. Tindakan ini tidak dapat dibatalkan.
                                            </p>
                                            <div class="flex items-center justify-center gap-3">
                                                <button @click="showModal = false" type="button" class="flex-1 px-4 py-2.5 bg-slate-100 text-slate-700 rounded-xl text-xs font-bold hover:bg-slate-200 transition-colors">Batal</button>
                                                <form action="{{ route('dinas.rekrutmen.destroy', $r->id) }}" method="POST" class="flex-1">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="w-full px-4 py-2.5 bg-rose-600 text-white rounded-xl text-xs font-bold hover:bg-rose-700 transition-colors shadow-xs">Ya, Hapus</button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="py-12 px-6 text-center text-on-surface-variant">
                            <div class="flex flex-col items-center justify-center gap-3 max-w-sm mx-auto">
                                <div class="w-16 h-16 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center">
                                    <span class="material-symbols-outlined text-[36px]">work_off</span>
                                </div>
                                <h4 class="font-bold text-on-surface text-base">Belum Ada Formasi Lowongan</h4>
                                <p class="text-xs text-on-surface-variant leading-relaxed">Instansi Anda belum membuka formasi lowongan magang. Silakan buat formasi lowongan baru untuk menerima pendaftaran peserta.</p>
                                <a href="{{ route('dinas.rekrutmen.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-primary text-white font-semibold text-xs hover:bg-primary/90 transition-all mt-2">
                                    <span class="material-symbols-outlined text-[16px]">add</span>
                                    <span>Buka Formasi Pertama</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
