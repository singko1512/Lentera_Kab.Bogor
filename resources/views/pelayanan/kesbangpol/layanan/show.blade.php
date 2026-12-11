@extends('pelayanan.layouts.kesbangpol_stitch')

@section('content')
<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6" x-data="{ previewModalOpen: false, previewUrl: '', previewTitle: '', previewExt: '' }">
    <div class="flex flex-col lg:flex-row gap-6">
        <!-- Kolom Data Pemohon -->
        <div class="w-full lg:w-2/3 flex flex-col gap-6">
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-6">
                <div class="bg-gray-50 px-6 py-4 border-b border-gray-200 flex flex-wrap justify-between items-center gap-2">
                    <h2 class="text-lg font-bold text-gray-800 m-0">Data Pemohon</h2>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('kesbangpol.layanan.generate_docx', $layanan->id) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1 bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-semibold rounded-full transition-colors shadow-sm" title="Generate & Download Surat Rekomendasi (.docx)">
                            <span class="material-symbols-outlined text-[16px]">description</span>
                            Unduh Draf Word (.docx)
                        </a>
                        @php
                            $statusKode = strtolower($layanan->statusMaster->kode ?? '');
                            $badgeClass = match($statusKode) {
                                'menunggu_verifikasi', 'menunggu', 'proses' => 'bg-amber-100 text-amber-800 border border-amber-200',
                                'disetujui', 'selesai', 'diterima' => 'bg-emerald-100 text-emerald-800 border border-emerald-200',
                                'ditolak' => 'bg-rose-100 text-rose-800 border border-rose-200',
                                'perlu_revisi' => 'bg-orange-100 text-orange-800 border border-orange-200',
                                default => 'bg-slate-100 text-slate-700 border border-slate-200'
                            };
                        @endphp
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center px-3 py-1 text-xs font-semibold rounded-full whitespace-nowrap {{ $badgeClass }}">
                                {{ $layanan->statusMaster->nama ?? 'Unknown' }}
                            </span>
                            @if($layanan->isRevisiSelesai())
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800 border border-emerald-300 shadow-xs animate-pulse">
                                    <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                    Revisi Baru Masuk
                                </span>
                            @elseif($layanan->isMenungguRevisiUser())
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 text-xs font-bold rounded-full bg-amber-100 text-amber-800 border border-amber-300 shadow-xs">
                                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-ping"></span>
                                    Menunggu Revisi Pemohon
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="p-6">
                    {{-- Alert Box Informasi Revisi --}}
                    @if($layanan->isRevisiSelesai())
                        <div class="mb-6 p-4 bg-emerald-50/90 border-2 border-emerald-400 rounded-xl shadow-xs text-emerald-950">
                            <div class="flex items-start gap-3.5">
                                <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center shrink-0 shadow-sm mt-0.5">
                                    <span class="material-symbols-outlined text-[24px]">published_with_changes</span>
                                </div>
                                <div class="flex-1">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <h4 class="font-bold text-sm text-emerald-950 flex items-center gap-2">
                                            Pemohon Telah Mengunggah Dokumen Revisi
                                            <span class="text-[11px] font-bold bg-emerald-200 text-emerald-900 px-2 py-0.5 rounded-full">Siap Diverifikasi Ulang</span>
                                        </h4>
                                        <span class="text-xs font-semibold text-emerald-800 bg-white/80 px-2.5 py-1 rounded-lg border border-emerald-200">
                                            <span class="material-symbols-outlined text-[14px] align-middle mr-0.5">schedule</span>
                                            {{ $layanan->tanggal_revisi ? $layanan->tanggal_revisi->format('d/m/Y H:i') : $layanan->updated_at->format('d/m/Y H:i') }} WIB
                                        </span>
                                    </div>
                                    <div class="mt-2.5 text-xs space-y-2 text-emerald-900 leading-relaxed">
                                        @if($layanan->keterangan)
                                            <div class="bg-white/90 p-2.5 rounded-lg border border-emerald-200">
                                                <span class="font-bold text-gray-700">Permintaan Revisi Sebelumnya (dari Kesbangpol):</span>
                                                <p class="text-rose-700 font-semibold mt-0.5">{{ $layanan->keterangan }}</p>
                                            </div>
                                        @endif
                                        @if($layanan->catatan_pemohon)
                                            <div class="bg-white/90 p-2.5 rounded-lg border border-emerald-200">
                                                <span class="font-bold text-gray-700">Pesan / Keterangan dari Pemohon:</span>
                                                <p class="text-gray-900 font-medium mt-0.5 italic">"{{ $layanan->catatan_pemohon }}"</p>
                                            </div>
                                        @endif
                                        @if(!empty($layanan->dokumen_direvisi))
                                            <div class="flex items-center flex-wrap gap-1.5 pt-0.5">
                                                <span class="font-bold text-emerald-950">Dokumen yang baru diupload:</span>
                                                @php
                                                    $labels = [
                                                        'file_ktp' => 'KTP / Identitas',
                                                        'file_ktm' => 'KTM / Kartu Pelajar',
                                                        'file_kartu_pelajar' => 'Kartu Pelajar',
                                                        'file_id_card' => 'ID Card / Tanda Pengenal',
                                                        'file_surat_pengantar' => 'Surat Pengantar',
                                                        'file_surat_permohonan' => 'Surat Permohonan',
                                                        'file_surat_lokasi' => 'Surat Izin Lokasi Kegiatan',
                                                        'file_proposal' => 'Proposal',
                                                        'file_surat_kesbangpol_jabar' => 'Surat Kesbangpol Jabar',
                                                        'file_surat_kemendagri' => 'Surat Kemendagri',
                                                        'file_surat_rekomendasi_lama' => 'Surat Rekomendasi Lama',
                                                        'file_daftar_peserta' => 'Daftar Peserta',
                                                        'file_pendukung' => 'Dokumen Pendukung',
                                                    ];
                                                @endphp
                                                @foreach($layanan->dokumen_direvisi as $docKey)
                                                    <span class="px-2 py-0.5 bg-emerald-600 text-white rounded font-bold text-[11px] shadow-xs">
                                                        {{ $labels[$docKey] ?? $docKey }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @elseif($layanan->isMenungguRevisiUser())
                        <div class="mb-6 p-4 bg-amber-50/90 border-2 border-amber-300 rounded-xl shadow-xs text-amber-950">
                            <div class="flex items-start gap-3.5">
                                <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0 shadow-sm mt-0.5">
                                    <span class="material-symbols-outlined text-[24px]">pending_actions</span>
                                </div>
                                <div class="flex-1">
                                    <h4 class="font-bold text-sm text-amber-950">Menunggu Pemohon Mengunggah Dokumen Revisi</h4>
                                    <p class="text-xs text-amber-800 mt-0.5">Kesbangpol telah meminta perbaikan pada permohonan ini. Pemohon belum mengunggah file revisi terbaru.</p>
                                    @if($layanan->keterangan)
                                        <div class="mt-2 bg-white/90 p-2.5 rounded-lg border border-amber-200 text-xs">
                                            <span class="font-bold text-gray-700">Catatan Revisi yang Diminta:</span>
                                            <p class="text-rose-600 font-bold mt-0.5">{{ $layanan->keterangan }}</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-y-4 gap-x-2 text-sm text-gray-700">
                        <div class="font-semibold md:col-span-1">ID Permohonan</div>
                        <div class="md:col-span-2">#{{ $layanan->id }}</div>
                        
                        <div class="font-semibold md:col-span-1">Jenis Layanan</div>
                        <div class="md:col-span-2 text-capitalize">{{ $layanan->jenisLayanan->nama ?? '-' }}</div>
                        
                        <div class="font-semibold md:col-span-1">Atas Nama</div>
                        <div class="md:col-span-2">{{ $layanan->atas_nama }}</div>
                        
                        <div class="font-semibold md:col-span-1">Asal Instansi</div>
                        <div class="md:col-span-2">{{ $layanan->asal_instansi ?? '-' }}</div>
                        
                        <div class="font-semibold md:col-span-1">Nomor HP</div>
                        <div class="md:col-span-2">{{ $layanan->no_hp }}</div>

                        @if($layanan->judul_kegiatan)
                        <div class="font-semibold md:col-span-1">Judul / Tema</div>
                        <div class="md:col-span-2">{{ $layanan->judul_kegiatan }}</div>
                        @endif
                        
                        <div class="font-semibold md:col-span-1">Tanggal Pelaksanaan</div>
                        <div class="md:col-span-2">@if($layanan->tanggal_mulai && $layanan->tanggal_selesai){{ \Carbon\Carbon::parse($layanan->tanggal_mulai)->format('d/m/Y') }} s/d {{ \Carbon\Carbon::parse($layanan->tanggal_selesai)->format('d/m/Y') }}@elseif($layanan->tanggal_mulai)Mulai {{ \Carbon\Carbon::parse($layanan->tanggal_mulai)->format('d/m/Y') }}@else-@endif</div>
                        
                        @if($layanan->keterangan)
                            <div class="font-semibold md:col-span-1">Catatan Revisi Kesbangpol</div>
                            <div class="md:col-span-2">
                                <span class="text-rose-600 font-semibold">{{ $layanan->keterangan }}</span>
                                @if($layanan->isRevisiSelesai())
                                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                        Sudah ditindaklanjuti pemohon
                                    </span>
                                @elseif($layanan->isMenungguRevisiUser())
                                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                        Menunggu respon pemohon
                                    </span>
                                @endif
                            </div>
                        @endif

                        @if($layanan->catatan_pemohon)
                            <div class="font-semibold md:col-span-1">Pesan Pemohon</div>
                            <div class="md:col-span-2 text-gray-800 font-medium italic">"{{ $layanan->catatan_pemohon }}"</div>
                        @endif
                    </div>

                    <hr class="my-6 border-gray-200">
                    
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-md font-bold text-gray-800 m-0">Dokumen Lampiran</h3>
                        @if($layanan->isRevisiSelesai())
                            <span class="text-xs text-emerald-700 font-semibold flex items-center gap-1 bg-emerald-50 px-2.5 py-1 rounded-md border border-emerald-200">
                                <span class="material-symbols-outlined text-[14px]">info</span>
                                Dokumen bertanda hijau adalah hasil revisi terbaru
                            </span>
                        @endif
                    </div>

                    <div class="flex flex-col gap-3">
                        @php
                            $dokumens = [
                                'file_ktp' => ['icon' => 'badge', 'label' => 'KTP / Identitas', 'always_show' => true],
                                'file_ktm' => ['icon' => 'badge', 'label' => 'KTM / Kartu Pelajar / ID Card', 'always_show' => true],
                                'file_surat_pengantar' => ['icon' => 'description', 'label' => 'Surat Pengantar Asli', 'always_show' => true],
                                'file_surat_lokasi' => ['icon' => 'holiday_village', 'label' => 'Surat Izin Tempat / Lokasi Kegiatan', 'always_show' => false],
                                'file_proposal' => ['icon' => 'menu_book', 'label' => 'Proposal Kegiatan', 'always_show' => true],
                                'file_surat_rekomendasi_lama' => ['icon' => 'history', 'label' => 'Surat Rekomendasi Lama', 'always_show' => false],
                                'file_surat_kesbangpol_jabar' => ['icon' => 'verified', 'label' => 'Surat Kesbangpol Jabar', 'always_show' => false],
                                'file_surat_kemendagri' => ['icon' => 'verified', 'label' => 'Surat Kemendagri', 'always_show' => false],
                                'file_daftar_peserta' => ['icon' => 'groups', 'label' => 'Daftar Nama Peserta', 'always_show' => false],
                                'file_pendukung' => ['icon' => 'folder', 'label' => 'Dokumen Pendukung Lainnya', 'always_show' => false],
                            ];
                        @endphp
                        @foreach($dokumens as $field => $info)
                            @php
                                $fileValue = $layanan->$field;
                                if (!$fileValue && $field === 'file_surat_pengantar') {
                                    $fileValue = $layanan->file_surat_permohonan;
                                } elseif (!$fileValue && $field === 'file_ktm') {
                                    $fileValue = $layanan->file_kartu_pelajar ?: $layanan->file_id_card;
                                }
                            @endphp
                            @if($fileValue)
                            @php
                                $isNewlyRevised = is_array($layanan->dokumen_direvisi) && (in_array($field, $layanan->dokumen_direvisi) || ($field === 'file_surat_pengantar' && in_array('file_surat_permohonan', $layanan->dokumen_direvisi)));
                                if (!$isNewlyRevised && $layanan->isRevisiSelesai() && !empty($layanan->keterangan)) {
                                    $ketLower = strtolower($layanan->keterangan);
                                    if (str_contains($field, 'ktp') && (str_contains($ketLower, 'ktp') || str_contains($ketLower, 'identitas'))) {
                                        $isNewlyRevised = true;
                                    } elseif (str_contains($field, 'proposal') && str_contains($ketLower, 'proposal')) {
                                        $isNewlyRevised = true;
                                    } elseif (str_contains($field, 'pengantar') && str_contains($ketLower, 'pengantar')) {
                                        $isNewlyRevised = true;
                                    }
                                }
                            @endphp
                            <div class="flex items-center justify-between p-3 rounded-lg border {{ $isNewlyRevised ? 'border-emerald-300 bg-emerald-50/50 shadow-xs' : 'border-gray-200 hover:bg-gray-50' }} transition-colors">
                                <div class="flex items-center text-gray-700 flex-wrap gap-2">
                                    <span class="material-symbols-outlined {{ $isNewlyRevised ? 'text-emerald-600' : 'text-primary' }} mr-1">{{ $info['icon'] }}</span>
                                    <span class="font-medium {{ $isNewlyRevised ? 'text-emerald-950 font-bold' : '' }}">{{ $info['label'] }}</span>
                                    @if($isNewlyRevised)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-600 text-white shadow-xs">
                                            <span class="material-symbols-outlined text-[13px]">check_circle</span>
                                            Baru Direvisi
                                        </span>
                                    @endif
                                </div>
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="previewUrl = '{{ route('berkas.preview', [$layanan->id, $field]) }}'; previewTitle = '{{ $info['label'] }}'; previewExt = '{{ strtolower(pathinfo($fileValue, PATHINFO_EXTENSION)) }}'; previewModalOpen = true" class="w-8 h-8 rounded-full flex items-center justify-center {{ $isNewlyRevised ? 'hover:bg-emerald-100 text-emerald-700' : 'hover:bg-primary/10 text-primary' }} transition-colors focus:outline-none" title="Lihat Preview">
                                        <span class="material-symbols-outlined text-[20px]">visibility</span>
                                    </button>
                                    <a href="{{ route('berkas.preview', [$layanan->id, $field]) }}" target="_blank" class="w-8 h-8 rounded-full flex items-center justify-center {{ $isNewlyRevised ? 'hover:bg-emerald-100 text-emerald-700' : 'hover:bg-primary/10 text-primary' }} transition-colors focus:outline-none" title="Buka / Download di Tab Baru">
                                        <span class="material-symbols-outlined text-[20px]">open_in_new</span>
                                    </a>
                                </div>
                            </div>
                            @elseif(!empty($info['always_show']))
                            <div class="flex items-center justify-between p-3 rounded-lg border border-dashed border-gray-200 bg-gray-50/60 transition-colors">
                                <div class="flex items-center text-gray-400 gap-2">
                                    <span class="material-symbols-outlined text-gray-400 mr-1">{{ $info['icon'] }}</span>
                                    <span class="font-medium text-gray-500">{{ $info['label'] }}</span>
                                </div>
                                <div class="flex items-center">
                                    <span class="text-[11px] font-medium text-gray-400 bg-gray-100 px-2.5 py-0.5 rounded border border-gray-200">
                                        Belum Diunggah
                                    </span>
                                </div>
                            </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        
        
        <!-- Kolom Aksi Verifikasi & Dokumen Final -->
        <div class="w-full lg:w-1/3 flex flex-col gap-6">
            <!-- Box 1: Draf Surat Rekomendasi Kesbangpol (DOCX & PDF Template) -->
            <div class="bg-blue-50/80 rounded-xl shadow-sm border border-blue-200 p-5">
                <div class="flex items-center gap-3 mb-2">
                    <div class="w-9 h-9 rounded-lg bg-blue-600 text-white flex items-center justify-center shadow-sm">
                        <span class="material-symbols-outlined text-[20px]">description</span>
                    </div>
                    <div>
                        <h3 class="text-sm font-bold text-gray-900">Draf Surat Rekomendasi</h3>
                        <p class="text-[11px] text-gray-600">Draf otomatis Kesbangpol</p>
                    </div>
                </div>
                <p class="text-xs text-gray-600 mb-3.5 leading-relaxed">
                    Unduh draf rekomendasi untuk diedit nomor & pejabat, lalu ditandatangani / TTE sebelum diunggah ke Surat Final.
                </p>
                <div class="flex flex-col gap-2">
                    <a href="{{ route('kesbangpol.layanan.generate_docx', $layanan->id) }}" target="_blank" class="w-full flex items-center justify-center gap-2 py-2.5 px-4 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition-all shadow-xs">
                        <span class="material-symbols-outlined text-[18px]">description</span>
                        <span>Unduh Draf Word (.docx)</span>
                    </a>
                </div>

                <!-- Koreksi Data Memperhatikan, Penanggung Jawab & Tembusan -->
                <div x-data="{ openMeta: false }" class="mt-3 pt-3 border-t border-blue-200/80">
                    <button type="button" @click="openMeta = !openMeta" class="w-full flex items-center justify-between px-3 py-2 rounded-lg bg-white border border-blue-200 hover:border-blue-400 text-xs font-bold text-blue-800 transition-colors">
                        <span class="flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[16px]">edit_document</span>
                            Sesuaikan Dasar Surat, Penanggung Jawab & Tembusan
                        </span>
                        <span class="material-symbols-outlined text-[18px] transition-transform" :class="openMeta ? 'rotate-180' : ''">expand_more</span>
                    </button>

                    <form x-show="openMeta" x-cloak action="{{ route('kesbangpol.layanan.update_surat_meta', $layanan->id) }}" method="POST" class="mt-3 p-3.5 bg-white rounded-xl border border-blue-200 flex flex-col gap-2.5">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Jabatan Penandatangan Surat Pengajuan</label>
                            <input type="text" name="penandatangan_jabatan" value="{{ $layanan->penandatangan_jabatan ?? '' }}" placeholder="Misal: Dekan Fakultas Ekonomi Univ. Pakuan / Kepala SMK..." class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary text-xs py-1.5 px-2.5">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Nama Penandatangan (Penanggung Jawab)</label>
                            <input type="text" name="penandatangan_nama" value="{{ $layanan->penandatangan_nama ?? '' }}" placeholder="Misal: Dr. RETNO MARTANTI, SE., M.Si" class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary text-xs py-1.5 px-2.5">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <div>
                                <label class="block text-[11px] font-bold text-gray-700 mb-1">Nomor Surat Dasar</label>
                                <input type="text" name="nomor_surat_pengantar" value="{{ $layanan->nomor_surat_pengantar ?? '' }}" placeholder="Misal: 824/WD.1/FEB-UP/VII/2026" class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary text-xs py-1.5 px-2.5">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-gray-700 mb-1">Tanggal Surat Dasar</label>
                                <input type="date" name="tanggal_surat_pengantar" value="{{ $layanan->tanggal_surat_pengantar ? $layanan->tanggal_surat_pengantar->format('Y-m-d') : '' }}" class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary text-xs py-1.5 px-2.5">
                            </div>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Perihal Surat Dasar</label>
                            <input type="text" name="perihal_surat_pengantar" value="{{ $layanan->perihal_surat_pengantar ?? '' }}" placeholder="Misal: Permohonan Izin Penelitian / Magang" class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary text-xs py-1.5 px-2.5">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Tembusan Instansi (poin 4 dst., 1 per baris)</label>
                            <textarea name="tembusan_surat" rows="2" placeholder="Kosongkan untuk otomatis dari Jabatan Penandatangan, atau isi misal: Yth. Dekan Fakultas..." class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary text-xs py-1.5 px-2.5">{{ $layanan->tembusan_surat ?? '' }}</textarea>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Dasar Surat Tambahan di Memperhatikan (Opsional, 1 per baris)</label>
                            <textarea name="memperhatikan_tambahan" rows="2" placeholder="Misal surat Kemendagri / DPMPTSP Jabar (untuk Penelitian Instansi)..." class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary text-xs py-1.5 px-2.5">{{ $layanan->memperhatikan_tambahan ?? '' }}</textarea>
                        </div>
                        <button type="submit" class="w-full py-2 px-3 bg-blue-700 hover:bg-blue-800 text-white rounded-lg text-xs font-bold transition-colors">
                            Simpan Data Draf Surat
                        </button>
                    </form>
                </div>
            </div>

            <!-- Box 2: Surat Rekomendasi Final (TTE / Bertandatangan) -->
            <div class="bg-white rounded-xl shadow-sm border {{ $layanan->file_surat_final ? 'border-emerald-300' : 'border-amber-300' }} overflow-hidden">
                <div class="{{ $layanan->file_surat_final ? 'bg-emerald-50' : 'bg-amber-50' }} px-6 py-4 border-b {{ $layanan->file_surat_final ? 'border-emerald-200' : 'border-amber-200' }} flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined {{ $layanan->file_surat_final ? 'text-emerald-700' : 'text-amber-700' }} text-[22px]">verified_user</span>
                        <h3 class="text-sm font-bold text-gray-900 m-0">Surat Rekomendasi Final (TTE)</h3>
                    </div>
                </div>

                <div class="p-6">
                    @if($layanan->file_surat_final)
                        <div class="p-3.5 bg-emerald-50/70 rounded-xl border border-emerald-200 mb-4">
                            <div class="flex items-center justify-between gap-3">
                                <div class="flex items-center gap-2.5 overflow-hidden">
                                    <span class="material-symbols-outlined text-red-600 text-[28px] shrink-0">picture_as_pdf</span>
                                    <div class="truncate">
                                        <p class="text-xs font-bold text-gray-800 truncate">Surat Rekomendasi Final Terpasang</p>
                                        <p class="text-[11px] text-gray-500 truncate">{{ basename($layanan->file_surat_final) }}</p>
                                    </div>
                                </div>
                                <a href="{{ route('surat.pdf', $layanan->id) }}" target="_blank" class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-xs transition-all">
                                    <span class="material-symbols-outlined text-[15px]">visibility</span>
                                    <span>Lihat File</span>
                                </a>
                            </div>

                            <!-- Riwayat Singkat Pengunggahan -->
                            <div class="mt-3 pt-3 border-t border-emerald-200/80 text-[11px] text-gray-600 space-y-1">
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-500">Diunggah Oleh:</span>
                                    <span class="font-semibold text-gray-800">{{ $layanan->pengunggahSuratFinal->name ?? 'Petugas Kesbangpol' }}</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-500">Waktu Unggah:</span>
                                    <span class="font-semibold text-gray-800">{{ $layanan->surat_final_diunggah_pada ? $layanan->surat_final_diunggah_pada->format('d M Y, H:i') . ' WIB' : '-' }}</span>
                                </div>
                                @php
                                    $displayNomorSurat = $layanan->suratRekomendasi->nomor_surat ?? '';
                                    if ($displayNomorSurat && preg_match('/\b433\b/', $displayNomorSurat)) {
                                        $displayNomorSurat = preg_replace('/\b433\b/', (string)\App\Services\SuratTemplateService::getSequentialNumber($layanan), $displayNomorSurat);
                                    }
                                @endphp
                                @if(!empty($displayNomorSurat))
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-500">Nomor Surat:</span>
                                    <span class="font-semibold text-gray-800">{{ $displayNomorSurat }}</span>
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- Form Ganti Surat Final (Selalu Tampil, Bisa Mengganti File Berkali-kali) -->
                        <div x-data="{ openGanti: false }">
                            <button type="button" @click="openGanti = !openGanti" class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-lg border border-gray-300 hover:border-gray-400 bg-gray-50 text-xs font-bold text-gray-700 transition-colors">
                                <span class="flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[16px] text-primary">upload_file</span>
                                    Ganti Surat Final
                                </span>
                                <span class="material-symbols-outlined text-[18px] transition-transform" :class="openGanti ? 'rotate-180' : ''">expand_more</span>
                            </button>

                            <div x-show="openGanti" x-cloak class="mt-3 p-4 bg-gray-50 rounded-xl border border-gray-200">
                                <form action="{{ route('kesbangpol.layanan.upload_surat_final', $layanan->id) }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-3">
                                    @csrf
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 mb-1">Nomor Surat Baru (Opsional)</label>
                                        <input type="text" name="nomor_surat" value="{{ $layanan->suratRekomendasi->nomor_surat ?? '' }}" placeholder="Contoh: 000.9.2 / 1 - Wasnas" class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary text-xs shadow-sm py-1.5 px-3">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-gray-700 mb-1">File PDF Surat Final Baru <span class="text-red-500">*</span></label>
                                        <input type="file" name="file_surat_final" accept=".pdf" required class="block w-full text-xs text-gray-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary hover:file:text-white transition-colors cursor-pointer">
                                        <p class="text-[10px] text-gray-500 mt-1">Maks. {{ config('lentera.max_upload_size', 2048) / 1024 }} MB (PDF saja).</p>
                                    </div>
                                    <button type="submit" class="w-full flex items-center justify-center gap-1.5 py-2 px-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-xs transition-colors mt-1">
                                        <span class="material-symbols-outlined text-[16px]">sync</span>
                                        <span>Ganti Surat Final Sekarang</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @else
                        <div class="mb-4 text-xs text-amber-800 bg-amber-50 p-3 rounded-xl border border-amber-200 leading-relaxed">
                            <div class="flex items-start gap-2">
                                <span class="material-symbols-outlined text-amber-600 text-[18px] shrink-0 mt-0.5">info</span>
                                <div>
                                    <strong>Surat Rekomendasi Final Belum Diunggah.</strong>
                                    <p class="mt-0.5 text-gray-600">Unduh draft di atas, edit nomor surat & lakukan TTE/tanda tangan basah, lalu unggah dokumen final di bawah ini agar dapat diunduh pemohon.</p>
                                </div>
                            </div>
                        </div>

                        <!-- Form Upload Surat Final (Aksi Terpisah) -->
                        <form action="{{ route('kesbangpol.layanan.upload_surat_final', $layanan->id) }}" method="POST" enctype="multipart/form-data" class="flex flex-col gap-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Nomor Surat Resmi (Opsional)</label>
                                <input type="text" name="nomor_surat" value="{{ $layanan->suratRekomendasi->nomor_surat ?? '' }}" placeholder="Contoh: 000.9.2 / {{ \App\Services\SuratTemplateService::getSequentialNumber($layanan) }} - Wasnas" class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring-primary text-xs shadow-sm py-1.5 px-3">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Upload Surat Final (PDF Bertandatangan) <span class="text-red-500">*</span></label>
                                <input type="file" name="file_surat_final" accept=".pdf" required class="block w-full text-xs text-gray-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary hover:file:text-white transition-colors cursor-pointer">
                                <p class="text-[10px] text-gray-500 mt-1">Maks. {{ config('lentera.max_upload_size', 2048) / 1024 }} MB (PDF saja).</p>
                            </div>
                            <button type="submit" class="w-full flex items-center justify-center gap-1.5 py-2.5 px-4 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-bold shadow-xs transition-colors mt-1">
                                <span class="material-symbols-outlined text-[17px]">upload_file</span>
                                <span>Upload Surat Final yang Sudah Ditandatangani</span>
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <!-- Box 3: Aksi Verifikasi Layanan -->
            @php
                $currentKode = $layanan->statusMaster->kode ?? 'menunggu_verifikasi';
            @endphp
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="bg-gray-50 px-6 py-4 border-b border-gray-200 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-gray-800 m-0">Aksi Verifikasi</h2>
                </div>
                <div class="p-6">
                    @if(in_array($currentKode, ['disetujui', 'selesai']))
                        <div class="bg-emerald-50/80 border-l-4 border-emerald-500 p-3.5 mb-4 rounded-r-lg">
                            <div class="flex items-start gap-2.5">
                                <span class="material-symbols-outlined text-emerald-600 text-[20px] shrink-0 mt-0.5">check_circle</span>
                                <div class="text-xs text-emerald-800">
                                    <strong class="font-bold">Layanan ini telah disetujui.</strong>
                                    <p class="mt-0.5 text-emerald-700">Status verifikasi dapat diperbarui kapan saja jika dibutuhkan.</p>
                                </div>
                            </div>
                        </div>
                    @elseif($currentKode === 'ditolak')
                        <div class="bg-red-50/80 border-l-4 border-red-500 p-3.5 mb-4 rounded-r-lg">
                            <div class="flex items-start gap-2.5">
                                <span class="material-symbols-outlined text-red-600 text-[20px] shrink-0 mt-0.5">cancel</span>
                                <div class="text-xs text-red-800">
                                    <strong class="font-bold">Layanan ini telah ditolak.</strong>
                                    @if($layanan->keterangan)
                                        <p class="mt-0.5 text-red-700">Alasan: {{ $layanan->keterangan }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @elseif($currentKode === 'perlu_revisi')
                        <div class="bg-amber-50/80 border-l-4 border-amber-500 p-3.5 mb-4 rounded-r-lg">
                            <div class="flex items-start gap-2.5">
                                <span class="material-symbols-outlined text-amber-600 text-[20px] shrink-0 mt-0.5">warning</span>
                                <div class="text-xs text-amber-800">
                                    <strong class="font-bold">Status: Perlu Revisi Pemohon.</strong>
                                    @if($layanan->keterangan)
                                        <p class="mt-0.5 text-amber-700">Catatan: {{ $layanan->keterangan }}</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    <form action="{{ route('kesbangpol.layanan.verify', $layanan->id) }}" method="POST" class="flex flex-col gap-4">
                        @csrf
                        <div>
                            <label class="block text-sm font-bold text-gray-700 mb-2">Keputusan</label>
                            <select name="status" id="status" class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 shadow-sm text-sm" required onchange="toggleRevisiField()">
                                <option value="">-- Pilih Keputusan --</option>
                                <option value="disetujui" {{ in_array($currentKode, ['disetujui', 'selesai']) ? 'selected' : '' }}>Terima (Setujui Layanan)</option>
                                <option value="ditolak" {{ $currentKode === 'ditolak' ? 'selected' : '' }}>Tolak Layanan</option>
                            </select>
                        </div>
                        
                        <div id="keterangan_field" class="{{ $currentKode === 'ditolak' ? '' : 'hidden' }}">
                            <label class="block text-sm font-bold text-gray-700 mb-2">Keterangan / Alasan Tolak</label>
                            <textarea name="keterangan" class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 shadow-sm text-sm" rows="3">{{ $layanan->keterangan }}</textarea>
                        </div>

                        <div id="surat_field" class="{{ in_array($currentKode, ['disetujui', 'selesai', 'menunggu_verifikasi']) ? '' : 'hidden' }} flex flex-col gap-3">
                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">Nomor Surat Rekomendasi (Opsional)</label>
                                <input type="text" name="nomor_surat" value="{{ $layanan->suratRekomendasi->nomor_surat ?? '' }}" placeholder="Contoh: 000.9.2 / {{ \App\Services\SuratTemplateService::getSequentialNumber($layanan) }} - Wasnas" class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 shadow-sm text-sm">
                                <p class="mt-1 text-xs text-gray-500">Biarkan kosong untuk menggunakan format default, atau isi manual sesuai penomoran buku kendali Kesbangpol.</p>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-gray-700 mb-2">
                                    Dinas Tujuan Layanan <span class="text-red-500">*</span>
                                </label>
                                <select name="dinas_id" class="w-full rounded-lg border-gray-300 focus:border-primary focus:ring focus:ring-primary focus:ring-opacity-50 shadow-sm text-sm">
                                    <option value="">-- Pilih Dinas Tujuan --</option>
                                    @foreach($allDinas ?? [] as $d)
                                        <option value="{{ $d->id }}" {{ ($layanan->dinas_id == $d->id || (empty($layanan->dinas_id) && (str_contains(strtolower($layanan->tempat_kegiatan), strtolower($d->name)) || str_contains(strtolower($d->name), strtolower($layanan->tempat_kegiatan))))) ? 'selected' : '' }}>
                                            {{ $d->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-1 text-xs text-gray-500">Data akan otomatis diteruskan ke Dinas yang dipilih untuk verifikasi penempatan bidang.</p>
                            </div>
                        </div>

                        <button type="submit" class="w-full flex items-center justify-center gap-2 py-2.5 px-4 border border-transparent rounded-lg shadow-sm text-sm font-bold text-white bg-primary hover:bg-primary-dark focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary transition-all mt-2">
                            <span class="material-symbols-outlined text-[18px]">save</span>
                            <span>{{ in_array($currentKode, ['disetujui', 'selesai']) ? 'Perbarui Verifikasi' : 'Simpan Verifikasi' }}</span>
                        </button>
                    </form>
                    
                    <a href="{{ route('kesbangpol.layanan.index') }}" class="w-full flex justify-center py-2 px-4 border border-gray-300 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary transition-colors mt-3">
                        Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>


    <!-- Kartu Verifikasi & Pembuatan Akun Peserta Kolektif (Full Width 100%) -->
@if(!empty($layanan->file_daftar_peserta) || !empty($pesertaKolektif))
            <!-- Kartu Verifikasi & Pembuatan Akun Peserta Kolektif -->
            <div class="bg-white rounded-xl shadow-sm border border-emerald-300 overflow-hidden">
                <div class="bg-emerald-50/90 px-6 py-4 border-b border-emerald-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <div class="w-9 h-9 rounded-lg bg-emerald-600 text-white flex items-center justify-center shadow-xs shrink-0">
                            <span class="material-symbols-outlined text-[20px]">groups</span>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-emerald-950">Verifikasi Peserta Jalur Kolektif</h3>
                            <p class="text-xs text-emerald-800">{{ count($pesertaKolektif ?? []) }} peserta terbaca dari berkas Excel pendaftaran.</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <a href="{{ route('berkas.preview', [$layanan->id, 'file_daftar_peserta']) }}" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-white border border-emerald-300 text-emerald-800 rounded-lg text-xs font-bold hover:bg-emerald-50 transition-colors shadow-2xs">
                            <span class="material-symbols-outlined text-[15px]">download</span>
                            <span>Unduh Excel Asli</span>
                        </a>
                        <form action="{{ route('kesbangpol.layanan.generate_kolektif_accounts', $layanan->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Apakah Anda yakin ingin memverifikasi dan membuat/mensinkronkan akun seluruh peserta di dalam file Excel ini?');">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-emerald-700 hover:bg-emerald-800 text-white rounded-lg text-xs font-bold shadow-xs transition-colors">
                                <span class="material-symbols-outlined text-[16px]">how_to_reg</span>
                                <span>Verifikasi & Buat Akun Peserta</span>
                            </button>
                        </form>
                    </div>
                </div>
                <div class="p-4 sm:p-6">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold uppercase tracking-wider">
                                    <th class="py-2.5 px-3">No</th>
                                    <th class="py-2.5 px-3">Nama Lengkap</th>
                                    <th class="py-2.5 px-3">Email (Username)</th>
                                    <th class="py-2.5 px-3">NIK</th>
                                    <th class="py-2.5 px-3">No WhatsApp</th>
                                    <th class="py-2.5 px-3">Asal Kampus / Sekolah</th>
                                    <th class="py-2.5 px-3 text-center">Status Akun</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-slate-700">
                                @forelse($pesertaKolektif ?? [] as $idx => $p)
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="py-2.5 px-3 text-slate-500 font-semibold">{{ $idx + 1 }}</td>
                                    <td class="py-2.5 px-3 font-bold text-slate-900">{{ $p['nama'] }}</td>
                                    <td class="py-2.5 px-3 text-primary">{{ $p['email'] }}</td>
                                    <td class="py-2.5 px-3 font-mono text-[11px]">{{ $p['nik'] ?: '-' }}</td>
                                    <td class="py-2.5 px-3">{{ $p['no_hp'] ?: '-' }}</td>
                                    <td class="py-2.5 px-3">{{ $p['asal_instansi'] ?: '-' }}</td>
                                    <td class="py-2.5 px-3 text-center">
                                        @if(!empty($p['is_account_created']))
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                                Aktif Terdaftar
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                                Belum Digenerate
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="py-6 text-center text-slate-400">Belum ada baris peserta terbaca dari berkas Excel.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4 p-3.5 bg-emerald-50/80 rounded-lg border border-emerald-200 flex items-start gap-2.5 text-[11px] text-emerald-950 leading-relaxed">
                        <span class="material-symbols-outlined text-emerald-600 text-[18px] shrink-0 mt-0.5">verified_user</span>
                        <div>
                            <strong>Akun Langsung Aktif (Tanpa Perlu Kirim / Verifikasi Email):</strong> Seluruh peserta jalur kolektif yang dibuatkan akunnya langsung berstatus <strong>Aktif</strong> (`email_verified_at` terisi) dan dapat langsung login di portal Lentera menggunakan <strong>Email</strong> dan <strong>Kata Sandi</strong> mereka tanpa perlu menunggu email aktivasi. Peserta dapat memperbarui profil dan sandi masing-masing secara mandiri setelah login.
                        </div>
                    </div>
                </div>
            </div>
            @endif

    <!-- Smart Preview Modal -->
    <div x-show="previewModalOpen" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-4 sm:p-6">
        <div x-show="previewModalOpen" x-transition.opacity class="fixed inset-0 bg-black/60 backdrop-blur-sm" @click="previewModalOpen = false"></div>
        <div x-show="previewModalOpen" 
             x-transition.scale.origin.bottom 
             class="relative w-full max-w-5xl bg-white rounded-2xl shadow-2xl overflow-hidden flex flex-col"
             style="height: 90vh;">
            
            <!-- Header -->
            <div class="flex items-center justify-between px-6 py-4 border-b border-gray-100 bg-gray-50 shrink-0">
                <div class="flex items-center gap-3">
                    <h3 class="text-lg font-bold text-gray-800" x-text="previewTitle || 'Preview Dokumen'">Preview Dokumen</h3>
                    <a :href="previewUrl" target="_blank" class="inline-flex items-center gap-1 text-xs font-bold text-primary bg-primary/10 hover:bg-primary/20 px-3 py-1.5 rounded-lg transition-colors">
                        <span class="material-symbols-outlined text-[16px]">open_in_new</span>
                        Buka di Tab Baru
                    </a>
                </div>
                <button type="button" @click="previewModalOpen = false" class="w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-200 text-gray-500 transition-colors">
                    <span class="material-symbols-outlined text-[20px]">close</span>
                </button>
            </div>
            
            <!-- Content Renderer -->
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
function toggleRevisiField() {
    var statusEl = document.getElementById('status');
    if (!statusEl) return;
    var status = statusEl.value;
    var ket = document.getElementById('keterangan_field');
    var surat = document.getElementById('surat_field');
    var textarea = document.querySelector('textarea[name="keterangan"]');
    
    if (status === 'ditolak') {
        if (ket) ket.classList.remove('hidden');
        if (textarea) textarea.required = true;
    } else {
        if (ket) ket.classList.add('hidden');
        if (textarea) textarea.required = false;
    }

    if (status === 'disetujui') {
        if (surat) surat.classList.remove('hidden');
    } else {
        if (surat) surat.classList.add('hidden');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    toggleRevisiField();
});
</script>
@endsection
