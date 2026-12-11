<?php

namespace App\Services;

use App\Models\PermohonanLayanan;
use App\Models\User;
use App\Models\MagangApplication;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use PhpOffice\PhpSpreadsheet\IOFactory;

class KolektifAccountService
{
    /**
     * Dapatkan path lengkap file Excel peserta kolektif
     */
    public static function getExcelFilePath(PermohonanLayanan $layanan): ?string
    {
        if (empty($layanan->file_daftar_peserta)) {
            return null;
        }

        $path = $layanan->file_daftar_peserta;
        
        // Cek di disk public
        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->path($path);
        }

        // Cek path absolut
        if (file_exists($path)) {
            return $path;
        }

        $storagePath = storage_path('app/public/' . $path);
        if (file_exists($storagePath)) {
            return $storagePath;
        }

        return null;
    }

    /**
     * Parse daftar peserta dari berkas Excel yang diunggah
     */
    public static function parseParticipants(PermohonanLayanan $layanan): array
    {
        $filePath = self::getExcelFilePath($layanan);
        if (!$filePath || !file_exists($filePath)) {
            return [];
        }

        try {
            $spreadsheet = IOFactory::load($filePath);
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, true, true);

            if (empty($rows) || count($rows) < 2) {
                return [];
            }

            // Baris 1 adalah Header, mapping index kolom
            $headerRow = array_shift($rows);
            $colMap = self::mapColumns($headerRow);

            $participants = [];
            $rowNum = 2;

            foreach ($rows as $row) {
                $nama = trim((string) ($row[$colMap['nama']] ?? ''));
                $email = trim((string) ($row[$colMap['email']] ?? ''));

                // Jika nama dan email kosong, baris diabaikan (baris kosong)
                if (empty($nama) && empty($email)) {
                    $rowNum++;
                    continue;
                }

                $nik = trim((string) ($row[$colMap['nik']] ?? ''));
                $noHp = trim((string) ($row[$colMap['no_hp']] ?? ''));
                $tempatLahir = trim((string) ($row[$colMap['tempat_lahir']] ?? ''));
                $tanggalLahir = trim((string) ($row[$colMap['tanggal_lahir']] ?? ''));
                $asalKampus = trim((string) ($row[$colMap['asal_kampus']] ?? ''));
                $prodi = trim((string) ($row[$colMap['prodi']] ?? ''));
                $nim = trim((string) ($row[$colMap['nim']] ?? ''));
                $alamat = trim((string) ($row[$colMap['alamat']] ?? ''));
                $kataSandi = trim((string) ($row[$colMap['kata_sandi']] ?? ''));
                $konfirmasiSandi = trim((string) ($row[$colMap['konfirmasi_sandi']] ?? ''));

                // Cek apakah akun dengan email/NIK ini sudah ada di database
                $existingUser = null;
                if (!empty($email)) {
                    $existingUser = User::where('email', $email)->first();
                }
                if (!$existingUser && !empty($nik)) {
                    $existingUser = User::where('nik', $nik)->first();
                }

                $participants[] = [
                    'row_number' => $rowNum,
                    'nama' => $nama,
                    'email' => $email,
                    'nik' => $nik,
                    'no_hp' => $noHp,
                    'tempat_lahir' => $tempatLahir,
                    'tanggal_lahir' => self::formatTanggal($tanggalLahir),
                    'asal_instansi' => $asalKampus ?: ($layanan->asal_instansi ?? '-'),
                    'program_studi' => $prodi,
                    'nim' => $nim,
                    'alamat' => $alamat,
                    'kata_sandi' => $kataSandi,
                    'konfirmasi_sandi' => $konfirmasiSandi,
                    'is_account_created' => (bool) $existingUser,
                    'user_id' => $existingUser ? $existingUser->id : null,
                    'status_akun' => $existingUser ? $existingUser->status_akun : 'pending',
                ];

                $rowNum++;
            }

            return $participants;
        } catch (\Throwable $e) {
            Log::error('Gagal membaca Excel kolektif (Permohonan #' . $layanan->id . '): ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Generate / sinkronisasi akun peserta kolektif ke database
     */
    public static function generateAccounts(PermohonanLayanan $layanan): array
    {
        $participants = self::parseParticipants($layanan);
        if (empty($participants)) {
            return ['status' => 'warning', 'message' => 'Tidak ditemukan data peserta valid di berkas Excel lampiran.'];
        }

        $createdCount = 0;
        $updatedCount = 0;
        $createdAccounts = [];

        foreach ($participants as $p) {
            $email = $p['email'];
            $nama = $p['nama'];
            $nik = $p['nik'];

            // Lewati jika email atau nama kosong
            if (empty($email) || empty($nama)) {
                continue;
            }

            // Tentukan password: jika pemohon mengisi kata sandi di Excel, gunakan itu.
            // Jika kosong, buatkan password terstandar yang unik: Bogor@ + 4 digit NIK terakhir (atau Bogor@2026!)
            $cleanPassword = !empty($p['kata_sandi'])
                ? $p['kata_sandi']
                : ('Bogor@' . (!empty($nik) ? substr($nik, -4) : '2026!'));

            $user = User::where('email', $email)->first();
            if (!$user && !empty($nik)) {
                $user = User::where('nik', $nik)->first();
            }

            $isNew = false;
            if (!$user) {
                $user = new User();
                $user->email = $email;
                $user->password = Hash::make($cleanPassword);
                $user->role = 'peserta';
                $user->status_akun = 'aktif';
                $user->email_verified_at = now(); // Langsung aktif tanpa perlu kirim email aktivasi
                $user->activation_token = null;
                $isNew = true;
            } else {
                $user->status_akun = 'aktif';
                $user->email_verified_at = now(); // Pastikan email terverifikasi langsung
                $user->activation_token = null;
                // Jika password di Excel diisi eksplisit, update
                if (!empty($p['kata_sandi'])) {
                    $user->password = Hash::make($p['kata_sandi']);
                }
            }

            $user->name = $nama;
            if (!empty($nik)) $user->nik = $nik;
            if (!empty($p['no_hp'])) $user->no_hp = $p['no_hp'];
            if (!empty($p['tempat_lahir'])) $user->tempat_lahir = $p['tempat_lahir'];
            if (!empty($p['tanggal_lahir'])) $user->tanggal_lahir = $p['tanggal_lahir'];
            if (!empty($p['asal_instansi'])) $user->asal_instansi = $p['asal_instansi'];
            if (!empty($p['program_studi'])) $user->program_studi = $p['program_studi'];
            if (!empty($p['nim'])) $user->nim = $p['nim'];
            if (!empty($p['alamat'])) $user->alamat = $p['alamat'];
            if ($layanan->dinas_id) {
                $user->dinas_id = $layanan->dinas_id;
            }
            if ($layanan->tanggal_mulai) {
                $user->tanggal_mulai_magang = $layanan->tanggal_mulai;
            }
            if ($layanan->tanggal_selesai) {
                $user->tanggal_selesai_magang = $layanan->tanggal_selesai;
            }
            $user->save();

            // Tautkan ke MagangApplication dengan jumlah_orang = 0 (BEBAS KUOTA FISIK KANTOR DINAS)
            MagangApplication::updateOrCreate(
                [
                    'user_id' => $user->id,
                    'permohonan_layanan_id' => $layanan->id,
                ],
                [
                    'dinas_id' => $layanan->dinas_id,
                    'status' => 'diterima',
                    'jumlah_orang' => 0, // KKN / Kolektif tidak memotong kuota meja kantor
                    'tanggal_mulai' => $layanan->tanggal_mulai,
                    'tanggal_selesai' => $layanan->tanggal_selesai,
                    'pesan_lamaran' => 'Peserta Kolektif - ' . ($layanan->judul_kegiatan ?? 'Kegiatan'),
                ]
            );

            if ($isNew) {
                $createdCount++;
            } else {
                $updatedCount++;
            }

            $createdAccounts[] = [
                'nama' => $nama,
                'email' => $email,
                'nik' => $nik,
                'password_info' => !empty($p['kata_sandi']) ? 'Sesuai Excel' : $cleanPassword,
                'status' => 'Aktif',
            ];
        }

        return [
            'status' => 'success',
            'total' => count($participants),
            'created' => $createdCount,
            'updated' => $updatedCount,
            'accounts' => $createdAccounts,
            'message' => "Berhasil memverifikasi peserta kolektif: {$createdCount} akun baru dibuat & langsung aktif (tanpa perlu kirim email), {$updatedCount} akun disinkronisasi.",
        ];
    }

    /**
     * Map nama header di Excel ke indeks kolom A, B, C, dst
     */
    protected static function mapColumns(array $headerRow): array
    {
        $map = [
            'nama' => 'A',
            'email' => 'B',
            'nik' => 'C',
            'no_hp' => 'D',
            'tempat_lahir' => 'E',
            'tanggal_lahir' => 'F',
            'asal_kampus' => 'G',
            'prodi' => 'H',
            'nim' => 'I',
            'alamat' => 'J',
            'kata_sandi' => 'K',
            'konfirmasi_sandi' => 'L',
        ];

        foreach ($headerRow as $colLetter => $headerText) {
            $h = strtolower(trim((string) $headerText));
            if (str_contains($h, 'nama')) $map['nama'] = $colLetter;
            elseif (str_contains($h, 'email')) $map['email'] = $colLetter;
            elseif (str_contains($h, 'nik')) $map['nik'] = $colLetter;
            elseif (str_contains($h, 'whatsapp') || str_contains($h, 'hp') || str_contains($h, 'telp')) $map['no_hp'] = $colLetter;
            elseif (str_contains($h, 'tempat lahir')) $map['tempat_lahir'] = $colLetter;
            elseif (str_contains($h, 'tanggal lahir')) $map['tanggal_lahir'] = $colLetter;
            elseif (str_contains($h, 'kampus') || str_contains($h, 'sekolah') || str_contains($h, 'instansi')) $map['asal_kampus'] = $colLetter;
            elseif (str_contains($h, 'studi') || str_contains($h, 'jurusan') || str_contains($h, 'prodi')) $map['prodi'] = $colLetter;
            elseif (str_contains($h, 'nim') || str_contains($h, 'nis') || str_contains($h, 'induk')) $map['nim'] = $colLetter;
            elseif (str_contains($h, 'alamat')) $map['alamat'] = $colLetter;
            elseif (str_contains($h, 'konfirmasi')) $map['konfirmasi_sandi'] = $colLetter;
            elseif (str_contains($h, 'sandi') || str_contains($h, 'password')) $map['kata_sandi'] = $colLetter;
        }

        return $map;
    }

    /**
     * Format tanggal dari format Excel/string ke YYYY-MM-DD
     */
    protected static function formatTanggal(?string $dateStr): ?string
    {
        if (empty($dateStr)) return null;

        try {
            // Jika numerik (serial date Excel)
            if (is_numeric($dateStr)) {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($dateStr)->format('Y-m-d');
            }
            return \Carbon\Carbon::parse($dateStr)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}

