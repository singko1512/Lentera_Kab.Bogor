<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PermohonanLayanan;
use App\Models\JenisLayanan;
use App\Models\StatusMaster;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class LayananController extends Controller
{
    public function index()
    {
        $layanans = PermohonanLayanan::with(['jenisLayanan', 'statusMaster'])
            ->where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('pelayanan.layanan.index', compact('layanans'));
    }

    public function show($id)
    {
        $layanan = PermohonanLayanan::with(['jenisLayanan', 'statusMaster'])
            ->where('user_id', Auth::id())
            ->findOrFail($id);

        return view('pelayanan.layanan.show', compact('layanan'));
    }

    private function checkActiveLayanan($slug = null)
    {
        if ($slug === 'perpanjangan') {
            return null; // Perpanjangan selalu boleh diajukan meski kegiatan belum selesai
        }

        $now = now()->toDateString();

        // Cek apakah ada permohonan layanan yang masih aktif/berjalan.
        // PENGECUALIAN: jika permohonan sudah disetujui kesbangpol tapi kemudian DITOLAK oleh dinas,
        // user diperbolehkan membuat permohonan baru.
        $activeLayanan = \App\Models\PermohonanLayanan::where('user_id', Auth::id())
            ->whereHas('statusMaster', function($q) {
                $q->whereIn('kode', ['menunggu_verifikasi', 'disetujui']);
            })
            ->whereDate('tanggal_selesai', '>=', $now)
            // Jangan anggap aktif jika MagangApplication terkait sudah ditolak dinas
            ->whereDoesntHave('magangApplication', function($mq) {
                $mq->where('status', 'ditolak');
            })
            ->first();

        if ($activeLayanan) {
            return 'Kegiatan Anda saat ini masih berjalan. Pendaftaran baru dapat dilakukan setelah kegiatan selesai, atau ajukan perpanjangan jika butuh tambahan waktu.';
        }

        // Cek juga di magang application — hanya yang belum ditolak dinas
        $activeMagang = \App\Models\MagangApplication::where('user_id', Auth::id())
            ->whereIn('status', ['menunggu', 'diterima', 'aktif'])
            ->whereDate('tanggal_selesai', '>=', $now)
            ->first();

        if ($activeMagang) {
            return 'Magang Anda saat ini masih aktif. Pendaftaran baru dapat dilakukan setelah magang selesai, atau ajukan perpanjangan jika butuh tambahan waktu.';
        }

        return null;
    }

    public function create($slug)
    {
        $errorMsg = $this->checkActiveLayanan($slug);
        if ($errorMsg) {
            return redirect()->back()->with('error', $errorMsg);
        }

        $jenisLayanan = JenisLayanan::where('slug', $slug)->firstOrFail();
        
        // Cari instansi aktif peserta (jika sedang berjalan masa magangnya)
        $userActiveDinas = null;
        $activeMagang = null;
        if (Auth::check()) {
            $activeMagang = \App\Models\MagangApplication::with(['dinas', 'rekrutmen.dinas'])
                ->where('user_id', Auth::id())
                ->whereIn('status', ['menunggu', 'diterima', 'aktif'])
                ->latest()
                ->first();

            if ($activeMagang) {
                $userActiveDinas = $activeMagang->dinas ?? $activeMagang->rekrutmen?->dinas;
            }

            if (!$userActiveDinas) {
                $lastPermohonan = \App\Models\PermohonanLayanan::with('dinas')
                    ->where('user_id', Auth::id())
                    ->whereNotNull('dinas_id')
                    ->latest()
                    ->first();
                $userActiveDinas = $lastPermohonan?->dinas;
            }

            if (!$userActiveDinas && Auth::user()->dinas_id) {
                $userActiveDinas = \App\Models\Dinas::find(Auth::user()->dinas_id);
            }
        }

        // Hanya tampilkan instansi yang sedang membuka rekrutmen aktif dan masih memiliki sisa kuota (sisa_kuota > 0)
        // KECUALI jika untuk perpanjangan, kuota baru tidak menjadi pembatas
        if ($slug === 'perpanjangan') {
            $dinasList = \App\Models\Dinas::orderBy('name')->get();
        } else {
            $dinasList = \App\Models\Dinas::where(function ($q) {
                    $q->whereNull('status_magang')
                      ->orWhere('status_magang', 'otomatis')
                      ->orWhere('status_magang', 'tersedia');
                })
                ->whereHas('rekrutmens', function ($q) {
                    $q->where('is_active', true);
                })
                ->with(['rekrutmens' => function ($q) {
                    $q->where('is_active', true);
                }])
                ->orderBy('name')
                ->get()
                ->filter(function ($dinas) {
                    return $dinas->sisa_kuota > 0;
                })
                ->values();
        }

        $registeredUsers = \App\Models\User::whereIn('role', ['peserta', 'user'])
            ->where('status_akun', '!=', 'diblokir')
            ->where('id', '!=', Auth::id())
            ->select('id', 'name', 'asal_instansi', 'program_studi', 'email')
            ->orderBy('name')
            ->get();
        
        // Render view berdasarkan slug
        return view('pelayanan.landing.forms.' . $slug, compact('jenisLayanan', 'dinasList', 'registeredUsers', 'userActiveDinas', 'activeMagang'));
    }

    public function submit(Request $request)
    {
        $errorMsg = $this->checkActiveLayanan($request->jenis_layanan_slug);
        if ($errorMsg) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $errorMsg,
                ], 422);
            }
            return redirect()->back()->with('error', $errorMsg);
        }

        $isKolektif = $request->jumlah_peserta && str_contains(strtolower($request->jumlah_peserta), 'kolektif');
        $uploadRules = $this->getFileUploadRules();
        if ($isKolektif) {
            $uploadRules['file_daftar_peserta'] = 'required|file|mimes:xlsx,xls,csv,pdf|max:' . config('lentera.max_upload_size', 2048);
        }

        $validationRules = array_merge([
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => [
                'nullable',
                'date',
                'after_or_equal:tanggal_mulai',
                function ($attribute, $value, $fail) use ($request) {
                    if ($request->filled('tanggal_mulai') && $value) {
                        $tglMulai = Carbon::parse($request->tanggal_mulai);
                        $tglSelesai = Carbon::parse($value);

                        if ($tglSelesai->lessThan($tglMulai->copy()->addMonth())) {
                            $fail('Durasi kegiatan minimal 1 (satu) bulan dari tanggal mulai.');
                        }
                    }
                },
            ],
        ], $uploadRules);

        $validationMessages = array_merge([
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ], $this->getFileUploadMessages());

        $request->validate($validationRules, $validationMessages, $this->getFileUploadAttributes());

        return \Illuminate\Support\Facades\DB::transaction(function () use ($request) {
            $jenisLayanan = JenisLayanan::where('slug', $request->jenis_layanan_slug)->firstOrFail();
            $statusMenunggu = StatusMaster::where('kode', 'menunggu_verifikasi')->firstOrFail();

            // Validasi ketersediaan kuota instansi tujuan jika dinas_id dipilih
            $targetDinas = null;
            $chosenRekrutmen = null;

            // Hitung total peserta yang didaftarkan (1 jika Individu, atau minimal 2 jika Kelompok, atau Kolektif)
            $isKelompok = $request->jumlah_peserta && str_contains($request->jumlah_peserta, 'Kelompok');
            $isKolektif = $request->jumlah_peserta && str_contains(strtolower($request->jumlah_peserta), 'kolektif');
            $anggotaList = [];
            $anggotaUsers = collect();

            if ($isKolektif && !$request->hasFile('file_daftar_peserta')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Pendaftaran secara kolektif wajib mengunggah berkas formulir Excel pendaftaran kolektif yang telah diisi.'
                ], 422);
            }

            if ($request->has('anggota_user_ids') && is_array($request->anggota_user_ids)) {
                $cleanUserIds = array_values(array_filter($request->anggota_user_ids));
                if (!empty($cleanUserIds)) {
                    $anggotaUsers = \App\Models\User::whereIn('id', $cleanUserIds)->get();
                    $anggotaList = $anggotaUsers->pluck('name')->toArray();
                }
            }
            if (empty($anggotaList) && $request->has('nama_anggota') && is_array($request->nama_anggota)) {
                $anggotaList = array_values(array_filter(array_map('trim', $request->nama_anggota)));
            }

            $totalPeserta = 1;
            if ($isKelompok) {
                if (count($anggotaList) < 1) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Pendaftaran kelompok wajib men-tag minimal 1 anggota kelompok yang telah terdaftar di Bangga Online.'
                    ], 422);
                }
                $totalPeserta = count($anggotaList) + 1;
            }

            $isPerpanjangan = ($request->jenis_layanan_slug === 'perpanjangan');
            $prevMagang = $isPerpanjangan
                ? \App\Models\MagangApplication::where('user_id', Auth::id())
                    ->whereIn('status', ['menunggu', 'diterima', 'aktif'])
                    ->latest()
                    ->first()
                : null;

            if ($request->filled('dinas_id')) {
                $targetDinas = \App\Models\Dinas::find($request->dinas_id);
                if (!$targetDinas) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Instansi tujuan tidak ditemukan.'
                    ], 422);
                }

                if (!$isPerpanjangan && in_array($targetDinas->status_magang, ['tidak_tersedia', 'penuh'])) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Instansi ' . $targetDinas->name . ' saat ini tidak menerima pengajuan magang/PKL (Status: ' . strtoupper($targetDinas->status_magang) . ').'
                    ], 422);
                }

                // Ambil semua rekrutmen aktif dengan lockForUpdate untuk mencegah race condition
                $activeRekrutmens = \App\Models\Rekrutmen::where('dinas_id', $targetDinas->id)
                    ->where('is_active', true)
                    ->orderBy('created_at', 'asc')
                    ->lockForUpdate()
                    ->get();

                if ($activeRekrutmens->isEmpty()) {
                    // Buat rekrutmen default jika belum ada
                    $defaultRek = \App\Models\Rekrutmen::create([
                        'dinas_id' => $targetDinas->id,
                        'judul' => 'Penerimaan Magang / PKL ' . $targetDinas->name,
                        'kuota' => config('lentera.default_quota', 10),
                        'is_active' => true,
                    ]);
                    $activeRekrutmens = \App\Models\Rekrutmen::where('id', $defaultRek->id)->lockForUpdate()->get();
                }

                // Pilih rekrutmen yang kuotanya masih tersedia mencukupi untuk $totalPeserta orang (urutan FIFO berdasarkan created_at)
                $statusMemakai = config('lentera.status_memakai_kuota', ['menunggu', 'diterima', 'aktif']);
                foreach ($activeRekrutmens as $rek) {
                    $terisi = (int) \App\Models\MagangApplication::where('rekrutmen_id', $rek->id)
                        ->whereIn('status', $statusMemakai)
                        ->sum(\Illuminate\Support\Facades\DB::raw('COALESCE(jumlah_orang, 1)'));

                    if (($rek->kuota - $terisi) >= $totalPeserta) {
                        $chosenRekrutmen = $rek;
                        break;
                    }
                }

                if (!$chosenRekrutmen) {
                    if ($isPerpanjangan) {
                        // Untuk perpanjangan, peserta sudah berjalan magangnya dan tidak memotong kuota baru
                        $chosenRekrutmen = ($prevMagang && $prevMagang->rekrutmen_id)
                            ? \App\Models\Rekrutmen::find($prevMagang->rekrutmen_id)
                            : ($activeRekrutmens->first() ?? \App\Models\Rekrutmen::where('dinas_id', $targetDinas->id)->first());
                    } else {
                        $sisaTersedia = $targetDinas->sisa_kuota;
                        $pesanError = $totalPeserta > 1
                            ? 'Instansi ' . $targetDinas->name . ' hanya memiliki sisa kuota ' . $sisaTersedia . ', tidak mencukupi untuk ' . $totalPeserta . ' orang pendaftar kelompok. Silakan pilih instansi lain yang kuotanya mencukupi.'
                            : 'Instansi ' . $targetDinas->name . ' saat ini kuotanya sudah penuh. Silakan pilih instansi yang tersedia.';

                        return response()->json([
                            'status' => 'error',
                            'message' => $pesanError
                        ], 422);
                    }
                }
            }

            $permohonan = new PermohonanLayanan();
            $permohonan->user_id = Auth::id();
            $permohonan->jenis_layanan_id = $jenisLayanan->id;
            $permohonan->status_master_id = $statusMenunggu->id;

            // Mapping Text Fields
            $permohonan->jenis_permohonan = $request->jenis_permohonan;

            // Handle Peserta Kelompok / Individu
            $atasNamaPerwakilan = trim($request->atas_nama);

            if ($isKolektif) {
                $permohonan->atas_nama = $atasNamaPerwakilan . ' (Kolektif)';
                $catatanKolektif = "Jalur Pendaftaran: KOLEKTIF\nPenanggung Jawab / Koordinator: " . $atasNamaPerwakilan . "\nBerkas Data Peserta: Terlampir via Berkas Excel Formulir Pendaftaran Kolektif.";
                $permohonan->catatan_pemohon = $permohonan->catatan_pemohon ? ($permohonan->catatan_pemohon . "\n\n" . $catatanKolektif) : $catatanKolektif;
            } elseif ($isKelompok && !empty($anggotaList)) {
                $semuaNama = array_merge([$atasNamaPerwakilan], $anggotaList);
                $joinedNama = implode(', ', $semuaNama);
                if (mb_strlen($joinedNama) > 250) {
                    $permohonan->atas_nama = mb_substr($atasNamaPerwakilan . ' dkk (' . count($semuaNama) . ' orang)', 0, 250);
                } else {
                    $permohonan->atas_nama = $joinedNama;
                }

                if ($anggotaUsers->isNotEmpty()) {
                    $detailLines = [];
                    foreach ($anggotaUsers as $idx => $aUser) {
                        $kampus = $aUser->asal_instansi ?: 'Instansi/Kampus';
                        $detailLines[] = ($idx + 1) . ". {$aUser->name} ({$kampus} - {$aUser->email})";
                    }
                    $catatanAnggota = "Pendaftaran Kelompok (" . count($semuaNama) . " Orang):\nKetua: {$atasNamaPerwakilan} (" . ($permohonan->asal_instansi ?: (Auth::user()->asal_instansi ?? '-')) . ")\nAnggota Terdaftar:\n" . implode("\n", $detailLines);
                } else {
                    $catatanAnggota = "Perwakilan / Ketua: " . $atasNamaPerwakilan . "\nAnggota:\n- " . implode("\n- ", $anggotaList);
                }

                $permohonan->catatan_pemohon = $permohonan->catatan_pemohon ? ($permohonan->catatan_pemohon . "\n\n" . $catatanAnggota) : $catatanAnggota;
            } else {
                $permohonan->atas_nama = $atasNamaPerwakilan;
            }

            $permohonan->no_hp = $request->no_hp ?: (Auth::user()->no_hp ?? '-');
            $permohonan->asal_instansi = $request->asal_instansi;
            $permohonan->judul_kegiatan = $request->judul_kegiatan;
            $permohonan->dinas_id = $request->dinas_id;
            if ($targetDinas) {
                $permohonan->tempat_kegiatan = $targetDinas->name;
            } else {
                $permohonan->tempat_kegiatan = $request->tempat_kegiatan ?? $request->tempat_pkl ?? $request->tempat_kkn;
            }
            $permohonan->tanggal_mulai = $request->tanggal_mulai;
            $permohonan->tanggal_selesai = $request->tanggal_selesai;
            $permohonan->nomor_surat_pengantar = $request->filled('nomor_surat_pengantar') ? trim($request->nomor_surat_pengantar) : null;
            $permohonan->tanggal_surat_pengantar = $request->filled('tanggal_surat_pengantar') ? $request->tanggal_surat_pengantar : null;
            $permohonan->perihal_surat_pengantar = $request->filled('perihal_surat_pengantar') ? trim($request->perihal_surat_pengantar) : null;
            $permohonan->penandatangan_jabatan = $request->filled('penandatangan_jabatan') ? trim($request->penandatangan_jabatan) : null;
            $permohonan->penandatangan_nama = $request->filled('penandatangan_nama') ? trim($request->penandatangan_nama) : null;
            if ($request->filled('keterangan')) {
                $userKet = trim($request->keterangan);
                $permohonan->catatan_pemohon = $permohonan->catatan_pemohon 
                    ? ($permohonan->catatan_pemohon . "\n\nKeterangan Tambahan:\n" . $userKet)
                    : $userKet;
            }
            $permohonan->keterangan = null;

            // Handle File Uploads (All possible files)
            $fileFields = [
                'file_ktp', 'file_ktm', 'file_surat_permohonan', 'file_surat_pengantar',
                'file_surat_lokasi', 'file_proposal', 'file_surat_kesbangpol_jabar',
                'file_surat_kemendagri', 'file_surat_rekomendasi_lama', 'file_pendukung',
                'file_daftar_peserta', 'file_id_card', 'file_kartu_pelajar'
            ];

            foreach ($fileFields as $field) {
                if ($request->hasFile($field)) {
                    $path = $request->file($field)->store('permohonan/' . $field, 'public');
                    $permohonan->{$field} = $path;
                }
            }

            // Sinkronisasi otomatis file_surat_pengantar & file_surat_permohonan agar terbaca di semua modul admin & dinas
            if (!empty($permohonan->file_surat_pengantar) && empty($permohonan->file_surat_permohonan)) {
                $permohonan->file_surat_permohonan = $permohonan->file_surat_pengantar;
            } elseif (!empty($permohonan->file_surat_permohonan) && empty($permohonan->file_surat_pengantar)) {
                $permohonan->file_surat_pengantar = $permohonan->file_surat_permohonan;
            }

            // Sinkronisasi identitas kartu (KTM / Kartu Pelajar / ID Card)
            if (empty($permohonan->file_ktm)) {
                if (!empty($permohonan->file_kartu_pelajar)) {
                    $permohonan->file_ktm = $permohonan->file_kartu_pelajar;
                } elseif (!empty($permohonan->file_id_card)) {
                    $permohonan->file_ktm = $permohonan->file_id_card;
                }
            }

            $permohonan->save();

            // Otomatis langsung buat file surat (PDF dan DOCX) dari template database saat pengajuan diajukan
            try {
                $permohonan->loadMissing(['jenisLayanan', 'user', 'statusMaster', 'suratRekomendasi', 'dinas']);
                \App\Services\SuratTemplateService::generateInitialFiles($permohonan);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Gagal generate berkas surat awal saat pengajuan: ' . $e->getMessage());
            }

            // OTOMATIS MEMOTONG KUOTA INSTANSI TUJUAN & MENGIRIMKAN NOTIFIKASI KE INSTANSI TUJUAN SEJAD AWAL
            if ($targetDinas && $chosenRekrutmen) {
                $masaPengajuanHari = config('lentera.masa_berlaku_pengajuan_hari', 30);
                $expiredAt = now()->addDays($masaPengajuanHari);

                // Tautkan langsung ke MagangApplication dengan status 'menunggu' sehingga kuota langsung terpotong oleh sistem
                $magangApp = \App\Models\MagangApplication::updateOrCreate(
                    [
                        'user_id' => Auth::id(),
                        'permohonan_layanan_id' => $permohonan->id,
                    ],
                    [
                        'dinas_id' => $targetDinas->id,
                        'rekrutmen_id' => $chosenRekrutmen->id,
                        'bidang_id' => $prevMagang?->bidang_id,
                        'status' => 'menunggu',
                        'jumlah_orang' => $isPerpanjangan ? 0 : $totalPeserta,
                        'pesan_lamaran' => $permohonan->judul_kegiatan,
                        'tanggal_mulai' => $permohonan->tanggal_mulai,
                        'tanggal_selesai' => $permohonan->tanggal_selesai,
                        'berlaku_sampai' => $expiredAt->toDateString(),
                        'expired_at' => $expiredAt,
                    ]
                );

                // Kirim notifikasi masuk langsung ke akun instansi tujuan sejak awal
                $dinasUsers = \App\Models\User::where('dinas_id', $targetDinas->id)->where('role', 'dinas')->get();
                $namaPemohon = $permohonan->atas_nama ?: (Auth::user()->name ?? 'Pemohon');
                $asalInstansi = $permohonan->asal_instansi ?: (Auth::user()->asal_instansi ?? '-');
                $layananNama = $jenisLayanan->nama ?? 'Surat Rekomendasi';

                foreach ($dinasUsers as $dUser) {
                    \App\Models\Notification::create([
                        'user_id' => $dUser->id,
                        'judul' => 'Pengajuan Baru Masuk (' . $layananNama . ')',
                        'pesan' => 'Permohonan baru atas nama ' . $namaPemohon . ' (' . $asalInstansi . ') telah diajukan ke instansi Anda melalui verifikasi Kesbangpol.',
                        'link' => route('dinas.applications.show', $magangApp->id),
                        'dibaca' => false,
                    ]);
                }
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Permohonan berhasil dikirim!',
                    'permohonan_id' => $permohonan->id,
                ]);
            }

            return redirect()->route('landing.profile')->with('success', 'Permohonan berhasil dikirim!');
        });
    }

    public function update(Request $request, $id)
    {
        $validationRules = array_merge([
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
        ], $this->getFileUploadRules());

        $validationMessages = array_merge([
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
        ], $this->getFileUploadMessages());

        $request->validate($validationRules, $validationMessages, $this->getFileUploadAttributes());

        return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $id) {
            $permohonan = PermohonanLayanan::where('user_id', Auth::id())->lockForUpdate()->findOrFail($id);

            $kodeStatus = optional($permohonan->statusMaster)->kode;
            // Hanya bisa edit jika statusnya perlu_revisi atau menunggu_verifikasi
            if (!in_array($kodeStatus, ['perlu_revisi', 'menunggu_verifikasi'])) {
                if ($request->wantsJson()) {
                    return response()->json(['status' => 'error', 'message' => 'Permohonan tidak dapat diubah pada status saat ini.'], 403);
                }
                return redirect()->back()->with('error', 'Permohonan tidak dapat diubah pada status saat ini.');
            }

            // Update text fields jika ada dalam request dan tidak bernilai kosong
            if ($request->filled('atas_nama')) $permohonan->atas_nama = $request->atas_nama;
            if ($request->filled('no_hp')) $permohonan->no_hp = $request->no_hp;
            if ($request->filled('asal_instansi')) $permohonan->asal_instansi = $request->asal_instansi;
            if ($request->filled('judul_kegiatan')) $permohonan->judul_kegiatan = $request->judul_kegiatan;
            
            if ($request->filled('dinas_id') && $request->dinas_id != $permohonan->dinas_id) {
                $newDinas = \App\Models\Dinas::find($request->dinas_id);
                if (!$newDinas || in_array($newDinas->status_magang, ['tidak_tersedia', 'penuh'])) {
                    if ($request->wantsJson()) {
                        return response()->json(['status' => 'error', 'message' => 'Instansi tujuan tidak tersedia atau kuotanya penuh.'], 422);
                    }
                    return redirect()->back()->with('error', 'Instansi tujuan tidak tersedia atau kuotanya penuh.');
                }

                // Lock rekrutmen aktif dinas baru
                $activeRekrutmens = \App\Models\Rekrutmen::where('dinas_id', $newDinas->id)
                    ->where('is_active', true)
                    ->orderBy('created_at', 'asc')
                    ->lockForUpdate()
                    ->get();

                if ($activeRekrutmens->isEmpty()) {
                    $defaultRek = \App\Models\Rekrutmen::create([
                        'dinas_id' => $newDinas->id,
                        'judul' => 'Penerimaan Magang / PKL ' . $newDinas->name,
                        'kuota' => config('lentera.default_quota', 10),
                        'is_active' => true,
                    ]);
                    $activeRekrutmens = \App\Models\Rekrutmen::where('id', $defaultRek->id)->lockForUpdate()->get();
                }

                $oldMagangApp = \App\Models\MagangApplication::where('permohonan_layanan_id', $permohonan->id)->first();
                $existingJumlahOrang = ($oldMagangApp && $oldMagangApp->jumlah_orang > 0) ? (int)$oldMagangApp->jumlah_orang : 1;

                $statusMemakai = config('lentera.status_memakai_kuota', ['menunggu', 'diterima', 'aktif']);
                $chosenRekrutmen = null;
                foreach ($activeRekrutmens as $rek) {
                    $terisi = (int) \App\Models\MagangApplication::where('rekrutmen_id', $rek->id)
                        ->whereIn('status', $statusMemakai)
                        ->sum(\Illuminate\Support\Facades\DB::raw('COALESCE(jumlah_orang, 1)'));

                    if (($rek->kuota - $terisi) >= $existingJumlahOrang) {
                        $chosenRekrutmen = $rek;
                        break;
                    }
                }

                if (!$chosenRekrutmen) {
                    $errMsg = $existingJumlahOrang > 1
                        ? 'Sisa kuota di ' . $newDinas->name . ' tidak mencukupi untuk ' . $existingJumlahOrang . ' pendaftar.'
                        : 'Kuota penerimaan di ' . $newDinas->name . ' saat ini sudah penuh.';
                    if ($request->wantsJson()) {
                        return response()->json(['status' => 'error', 'message' => $errMsg], 422);
                    }
                    return redirect()->back()->with('error', $errMsg);
                }

                $permohonan->dinas_id = $newDinas->id;
                $permohonan->tempat_kegiatan = $newDinas->name;

                // Update pada MagangApplication: lepaskan booking lama dan buat booking baru pada satu transaksi
                $masaPengajuanHari = config('lentera.masa_berlaku_pengajuan_hari', 30);
                $expiredAt = now()->addDays($masaPengajuanHari);

                $magangApp = \App\Models\MagangApplication::updateOrCreate(
                    [
                        'user_id' => Auth::id(),
                        'permohonan_layanan_id' => $permohonan->id,
                    ],
                    [
                        'dinas_id' => $newDinas->id,
                        'rekrutmen_id' => $chosenRekrutmen->id,
                        'status' => 'menunggu',
                        'jumlah_orang' => $existingJumlahOrang,
                        'tanggal_mulai' => $permohonan->tanggal_mulai,
                        'tanggal_selesai' => $permohonan->tanggal_selesai,
                        'berlaku_sampai' => $expiredAt->toDateString(),
                        'expired_at' => $expiredAt,
                    ]
                );

                // Beritahu instansi tujuan baru
                $dinasUsers = \App\Models\User::where('dinas_id', $newDinas->id)->where('role', 'dinas')->get();
                foreach ($dinasUsers as $dUser) {
                    \App\Models\Notification::create([
                        'user_id' => $dUser->id,
                        'judul' => 'Pengajuan Baru Dialihkan ke Instansi Anda',
                        'pesan' => 'Permohonan atas nama ' . ($permohonan->atas_nama ?: Auth::user()->name) . ' telah dialihkan ke instansi Anda.',
                        'link' => route('dinas.applications.show', $magangApp->id),
                        'dibaca' => false,
                    ]);
                }
            } elseif ($request->filled('tempat_kegiatan')) {
                $permohonan->tempat_kegiatan = $request->tempat_kegiatan;
            }

            if ($request->filled('tanggal_mulai')) $permohonan->tanggal_mulai = $request->tanggal_mulai;
            if ($request->filled('tanggal_selesai')) $permohonan->tanggal_selesai = $request->tanggal_selesai;
            if ($request->has('nomor_surat_pengantar')) $permohonan->nomor_surat_pengantar = $request->filled('nomor_surat_pengantar') ? trim($request->nomor_surat_pengantar) : null;
            if ($request->has('tanggal_surat_pengantar')) $permohonan->tanggal_surat_pengantar = $request->filled('tanggal_surat_pengantar') ? $request->tanggal_surat_pengantar : null;
            if ($request->has('perihal_surat_pengantar')) $permohonan->perihal_surat_pengantar = $request->filled('perihal_surat_pengantar') ? trim($request->perihal_surat_pengantar) : null;
            if ($request->has('penandatangan_jabatan')) $permohonan->penandatangan_jabatan = $request->filled('penandatangan_jabatan') ? trim($request->penandatangan_jabatan) : null;
            if ($request->has('penandatangan_nama')) $permohonan->penandatangan_nama = $request->filled('penandatangan_nama') ? trim($request->penandatangan_nama) : null;

            // Sinkronisasi tanggal pada MagangApplication jika ada
            \App\Models\MagangApplication::where('permohonan_layanan_id', $permohonan->id)->update([
                'tanggal_mulai' => $permohonan->tanggal_mulai,
                'tanggal_selesai' => $permohonan->tanggal_selesai,
            ]);

            $fileFields = [
                'file_ktp', 'file_ktm', 'file_surat_permohonan', 'file_surat_pengantar',
                'file_surat_lokasi', 'file_proposal', 'file_surat_kesbangpol_jabar',
                'file_surat_kemendagri', 'file_surat_rekomendasi_lama', 'file_pendukung',
                'file_daftar_peserta', 'file_id_card', 'file_kartu_pelajar'
            ];

            $updatedFiles = [];
            foreach ($fileFields as $field) {
                if ($request->hasFile($field)) {
                    // Delete old file if exists
                    if ($permohonan->{$field}) {
                        Storage::disk('public')->delete($permohonan->{$field});
                    }
                    $path = $request->file($field)->store('permohonan/' . $field, 'public');
                    $permohonan->{$field} = $path;
                    $updatedFiles[] = $field;
                }
            }

            // Sinkronisasi otomatis file_surat_pengantar & file_surat_permohonan
            if (in_array('file_surat_pengantar', $updatedFiles) && !in_array('file_surat_permohonan', $updatedFiles)) {
                $permohonan->file_surat_permohonan = $permohonan->file_surat_pengantar;
            } elseif (in_array('file_surat_permohonan', $updatedFiles) && !in_array('file_surat_pengantar', $updatedFiles)) {
                $permohonan->file_surat_pengantar = $permohonan->file_surat_permohonan;
            }

            // Sinkronisasi identitas kartu (KTM / Kartu Pelajar / ID Card)
            if (empty($permohonan->file_ktm)) {
                if (!empty($permohonan->file_kartu_pelajar)) {
                    $permohonan->file_ktm = $permohonan->file_kartu_pelajar;
                } elseif (!empty($permohonan->file_id_card)) {
                    $permohonan->file_ktm = $permohonan->file_id_card;
                }
            }

            // Catat metadata revisi agar Admin Kesbangpol langsung mengetahui update ini
            $permohonan->status_revisi = 'sudah_direvisi';
            $permohonan->tanggal_revisi = now();
            if (!empty($updatedFiles)) {
                $permohonan->dokumen_direvisi = $updatedFiles;
            }
            if ($request->filled('catatan_pemohon')) {
                $permohonan->catatan_pemohon = $request->catatan_pemohon;
            }

            // Kembalikan status ke menunggu_verifikasi setelah revisi/edit
            $statusMenunggu = StatusMaster::where('kode', 'menunggu_verifikasi')->first();
            if ($statusMenunggu) {
                $permohonan->status_master_id = $statusMenunggu->id;
            }
            
            $permohonan->save();
            
            // Regenerate berkas surat draf jika pemohon memperbarui data
            try {
                $permohonan->loadMissing(['jenisLayanan', 'user', 'statusMaster', 'suratRekomendasi', 'dinas']);
                \App\Services\SuratTemplateService::generateInitialFiles($permohonan);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Gagal regenerate berkas surat saat revisi: ' . $e->getMessage());
            }

            // Kirim notifikasi ke admin/kesbangpol
            try {
                $adminUsers = \App\Models\User::whereIn('role', ['admin', 'superadmin', 'kesbangpol'])->get();
                foreach ($adminUsers as $admin) {
                    \App\Models\Notification::create([
                        'user_id' => $admin->id,
                        'judul' => 'Revisi Dokumen Masuk',
                        'pesan' => 'Pemohon ' . ($permohonan->atas_nama ?? 'Peserta') . ' telah memperbarui dokumen revisi untuk permohonan #' . $permohonan->id . '.',
                        'link' => route('kesbangpol.layanan.show', $permohonan->id),
                        'dibaca' => false,
                    ]);
                }
            } catch (\Throwable $e) {
                // Non-blocking notification fail
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Permohonan berhasil diperbarui!'
                ]);
            }

            return redirect()->back()->with('success', 'Pembaruan permohonan berhasil dikirim!');
        });
    }

    public function destroy(Request $request, $id)
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $id) {
            $permohonan = PermohonanLayanan::where('user_id', Auth::id())->lockForUpdate()->findOrFail($id);

            $kodeStatus = optional($permohonan->statusMaster)->kode;
            // Hapus cuma bisa kalau status pengajuannya baru terkirim (menunggu_verifikasi)
            if ($kodeStatus !== 'menunggu_verifikasi') {
                if ($request->wantsJson()) {
                    return response()->json(['status' => 'error', 'message' => 'Permohonan hanya dapat dihapus saat berstatus baru terkirim / menunggu verifikasi.'], 403);
                }
                return redirect()->back()->with('error', 'Permohonan hanya dapat dihapus saat berstatus baru terkirim / menunggu verifikasi.');
            }

            // Hapus file-file terlampir
            $fileFields = [
                'file_ktp', 'file_ktm', 'file_surat_permohonan', 'file_surat_pengantar',
                'file_surat_lokasi', 'file_proposal', 'file_surat_kesbangpol_jabar',
                'file_surat_kemendagri', 'file_surat_rekomendasi_lama', 'file_pendukung',
                'file_daftar_peserta', 'file_id_card', 'file_kartu_pelajar', 'file_surat_keluaran', 'file_surat_final'
            ];

            foreach ($fileFields as $field) {
                if ($permohonan->{$field}) {
                    Storage::disk('public')->delete($permohonan->{$field});
                }
            }

            // Hapus juga MagangApplication terkait agar kuota instansi tujuan kembali
            \App\Models\MagangApplication::where('permohonan_layanan_id', $permohonan->id)->delete();

            $permohonan->delete();

            if ($request->wantsJson()) {
                return response()->json(['status' => 'success', 'message' => 'Permohonan berhasil dihapus!']);
            }

            return redirect()->back()->with('success', 'Permohonan berhasil dihapus!');
        });
    }

    /**
     * Preview / download dokumen permohonan dengan otorisasi ketat.
     */
    public function previewBerkas($permohonanId, $field)
    {
        $allowedFields = [
            'file_ktp', 'file_ktm', 'file_surat_permohonan', 'file_surat_pengantar',
            'file_surat_lokasi', 'file_proposal', 'file_surat_kesbangpol_jabar',
            'file_surat_kemendagri', 'file_surat_rekomendasi_lama', 'file_pendukung',
            'file_daftar_peserta', 'file_id_card', 'file_kartu_pelajar', 'file_surat_keluaran',
            'file_surat_penerimaan'
        ];

        if (!in_array($field, $allowedFields)) {
            abort(404, 'Berkas tidak ditemukan.');
        }

        $permohonan = PermohonanLayanan::findOrFail($permohonanId);
        $user = Auth::user();

        if (!$user) {
            abort(401);
        }

        $isOwner = ($permohonan->user_id === $user->id);
        $isAdmin = $user->isAdmin();
        $isKesbangpol = $user->isKesbangpol();
        $currentDinasId = \App\Support\CurrentDinas::id();
        $isDestinationDinas = ($currentDinasId && $permohonan->dinas_id && (int)$permohonan->dinas_id === (int)$currentDinasId);

        if (!$isOwner && !$isAdmin && !$isKesbangpol && !$isDestinationDinas) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat berkas ini.');
        }

        if ($field === 'file_surat_penerimaan') {
            $magangApp = \App\Models\MagangApplication::where('permohonan_layanan_id', $permohonan->id)->latest()->first();
            $filePath = $magangApp?->file_surat_penerimaan;
        } else {
            $filePath = $permohonan->{$field};
            if (!$filePath && $field === 'file_surat_pengantar') {
                $filePath = $permohonan->file_surat_permohonan;
            } elseif (!$filePath && $field === 'file_surat_permohonan') {
                $filePath = $permohonan->file_surat_pengantar;
            } elseif (!$filePath && $field === 'file_ktm') {
                $filePath = $permohonan->file_kartu_pelajar ?: $permohonan->file_id_card;
            } elseif (!$filePath && $field === 'file_kartu_pelajar') {
                $filePath = $permohonan->file_ktm;
            } elseif (!$filePath && $field === 'file_id_card') {
                $filePath = $permohonan->file_ktm;
            }
        }

        if (!$filePath || !Storage::disk('public')->exists($filePath)) {
            abort(404, 'Berkas tidak ditemukan di server.');
        }

        $fullPath = Storage::disk('public')->path($filePath);
        return response()->file($fullPath);
    }

    public function downloadTemplateKolektif()
    {
        $filePath = public_path('templates/format_pendaftaran_kolektif.xlsx');
        if (!file_exists($filePath)) {
            abort(404, 'Template berkas formulir pendaftaran kolektif tidak ditemukan.');
        }

        return response()->download($filePath, 'Format_Pendaftaran_Kolektif_Lentera_Terbaru.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    private function getFileUploadRules(): array
    {
        $maxIdentitySize = config('lentera.max_upload_size', 2048);
        $maxDocumentSize = config('lentera.max_document_upload_size', 10240);
        return [
            'file_ktp' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:' . $maxIdentitySize,
            'file_ktm' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:' . $maxIdentitySize,
            'file_id_card' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:' . $maxIdentitySize,
            'file_kartu_pelajar' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:' . $maxIdentitySize,
            'file_surat_permohonan' => 'nullable|file|mimes:pdf|max:' . $maxDocumentSize,
            'file_surat_pengantar' => 'nullable|file|mimes:pdf|max:' . $maxDocumentSize,
            'file_surat_lokasi' => 'nullable|file|mimes:pdf|max:' . $maxDocumentSize,
            'file_proposal' => 'nullable|file|mimes:pdf|max:' . $maxDocumentSize,
            'file_surat_kesbangpol_jabar' => 'nullable|file|mimes:pdf|max:' . $maxDocumentSize,
            'file_surat_kemendagri' => 'nullable|file|mimes:pdf|max:' . $maxDocumentSize,
            'file_surat_rekomendasi_lama' => 'nullable|file|mimes:pdf|max:' . $maxDocumentSize,
            'file_pendukung' => 'nullable|file|mimes:pdf|max:' . $maxDocumentSize,
            'file_daftar_peserta' => 'nullable|file|mimes:xlsx,xls,csv,pdf|max:' . $maxIdentitySize,
            'nomor_surat_pengantar' => 'nullable|string|max:255',
            'tanggal_surat_pengantar' => 'nullable|date',
            'perihal_surat_pengantar' => 'nullable|string|max:255',
            'penandatangan_jabatan' => 'nullable|string|max:255',
            'penandatangan_nama' => 'nullable|string|max:255',
        ];
    }

    private function getFileUploadMessages(): array
    {
        return [
            'file' => ':attribute harus berupa berkas yang valid.',
            'mimes' => ':attribute harus berupa dokumen dengan format: :values.',
            'max' => ':attribute tidak boleh berukuran lebih dari :max kilobita (KB).',
        ];
    }

    private function getFileUploadAttributes(): array
    {
        return [
            'file_ktp' => 'File KTP',
            'file_ktm' => 'File KTM',
            'file_id_card' => 'File ID Card',
            'file_kartu_pelajar' => 'File Kartu Pelajar',
            'file_surat_permohonan' => 'Surat Permohonan',
            'file_surat_pengantar' => 'Surat Pengantar',
            'file_surat_lokasi' => 'Surat Lokasi',
            'file_proposal' => 'Proposal Kegiatan',
            'file_surat_kesbangpol_jabar' => 'Surat Rekomendasi Kesbangpol Provinsi Jabar',
            'file_surat_kemendagri' => 'Surat Rekomendasi Kemendagri',
            'file_surat_rekomendasi_lama' => 'Surat Rekomendasi Lama',
            'file_pendukung' => 'Dokumen Pendukung',
            'file_daftar_peserta' => 'Berkas Formulir Excel Pendaftaran Kolektif',
        ];
    }
}
