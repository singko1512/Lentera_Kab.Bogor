<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\PermohonanLayanan;
use App\Models\Dinas;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class ImportExcelData
{
    public static function parseDateRange($dateStr, $fallbackDate)
    {
        $start = null;
        $end = null;
        $fallback = Carbon::parse($fallbackDate);

        if (empty($dateStr) || trim($dateStr) === '-' || strlen(trim($dateStr)) < 3) {
            return [$fallback->toDateString(), $fallback->copy()->addMonths(1)->toDateString()];
        }

        $str = strtolower(trim($dateStr));
        $str = str_replace([
            'januari', 'februari', 'maret', 'april', 'mei', 'juni',
            'juli', 'agustus', 'september', 'oktober', 'november', 'desember',
            'jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec',
            'seperti', 'october'
        ], [
            'jan', 'feb', 'mar', 'apr', 'may', 'jun',
            'jul', 'aug', 'sep', 'oct', 'nov', 'dec',
            'jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec',
            'sep', 'oct'
        ], $str);

        // Cari pola tanggal YYYY atau DD-MM-YYYY
        // Normalisasi separator
        $parts = preg_split('/\s*(?:s\.d\.?|s\/d|sd|-|sampai dengan|sampai)\s*/i', $str);

        if (count($parts) >= 2) {
            try {
                $p1 = trim($parts[0]);
                $p2 = trim($parts[1]);

                // Hapus hari jika ada (senin, selasa, dst)
                $p1 = preg_replace('/^(?:senin|selasa|rabu|kamis|jumat|sabtu|minggu)\s*,?\s*/i', '', $p1);
                $p2 = preg_replace('/^(?:senin|selasa|rabu|kamis|jumat|sabtu|minggu)\s*,?\s*/i', '', $p2);

                // Tambahkan tahun jika p1 tidak ada tahun tapi p2 ada
                if (preg_match('/\b(202[3-7])\b/', $p2, $mYear)) {
                    if (!preg_match('/\b(202[3-7])\b/', $p1)) {
                        $p1 .= ' ' . $mYear[1];
                    }
                }

                $t1 = strtotime($p1);
                $t2 = strtotime($p2);

                if ($t1 && $t2) {
                    $start = date('Y-m-d', $t1);
                    $end = date('Y-m-d', $t2);
                } elseif ($t2) {
                    $end = date('Y-m-d', $t2);
                    $start = Carbon::parse($end)->subMonths(1)->toDateString();
                } elseif ($t1) {
                    $start = date('Y-m-d', $t1);
                    $end = Carbon::parse($start)->addMonths(1)->toDateString();
                }
            } catch (\Throwable $e) {}
        } elseif (count($parts) === 1) {
            try {
                $p = trim($parts[0]);
                $p = preg_replace('/^(?:senin|selasa|rabu|kamis|jumat|sabtu|minggu)\s*,?\s*/i', '', $p);
                $t = strtotime($p);
                if ($t) {
                    $start = date('Y-m-d', $t);
                    $end = Carbon::parse($start)->addMonths(1)->toDateString();
                }
            } catch (\Throwable $e) {}
        }

        if (!$start) $start = $fallback->toDateString();
        if (!$end) $end = Carbon::parse($start)->addMonths(1)->toDateString();

        if ($end < $start) {
            $end = Carbon::parse($start)->addMonths(1)->toDateString();
        }

        return [$start, $end];
    }

    public static function matchDinas($tempat, $allDinas)
    {
        if (empty($tempat)) return null;
        $t = strtolower($tempat);

        // Prioritas pencocokan nama dinas / badan / kecamatan
        foreach ($allDinas as $d) {
            $dName = strtolower($d->name);
            // Bersihkan prefix
            $shortName = trim(str_replace(['badan ', 'dinas ', 'kecamatan '], '', $dName));
            
            if (str_contains($t, $dName)) {
                return $d->id;
            }

            if (strlen($shortName) > 4 && str_contains($t, $shortName)) {
                return $d->id;
            }
        }

        // Singkatan umum
        if (str_contains($t, 'perpustakaan') || str_contains($t, 'galeri') || str_contains($t, 'disarpus') || str_contains($t, 'kearsipan') || str_contains($t, 'arsip')) return 7;
        if (str_contains($t, 'diskominfo')) return 11;
        if (str_contains($t, 'bakesbangpol') || str_contains($t, 'kesbangpol')) return 2;
        if (str_contains($t, 'bappedalitbang') || str_contains($t, 'bapperida')) return 6;
        if (str_contains($t, 'bappenda')) return 5;
        if (str_contains($t, 'bpbd')) return 3;
        if (str_contains($t, 'disdukcapil') || str_contains($t, 'dukcapil')) return 8;
        if (str_contains($t, 'dinkes') || str_contains($t, 'puskesmas') || str_contains($t, 'pukesmas') || str_contains($t, 'rumah sakit') || str_contains($t, 'rsud') || str_contains($t, 'posyandu') || str_contains($t, 'faskes') || str_contains($t, 'pkm ')) return 9;
        if (str_contains($t, 'dlh') || str_contains($t, 'lingkungan hidup')) return 13;
        if (str_contains($t, 'disnaker')) return 29;
        if (str_contains($t, 'dp3ap2kb') || str_contains($t, 'dp3a')) return 18;
        if (str_contains($t, 'dpmd')) return 17;
        if (str_contains($t, 'disperkim')) return 26;
        if (str_contains($t, 'dpmptsp')) return 20;
        if (str_contains($t, 'dispora')) return 19;
        if (str_contains($t, 'diskopukm') || str_contains($t, 'koperasi')) return 12;

        return null;
    }
}

