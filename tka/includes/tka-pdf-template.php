<?php
declare(strict_types=1);

function normalize_tka_export_value(mixed $value): string
{
    if ($value === null || is_array($value)) {
        return '-';
    }

    $text = trim((string) $value);
    $text = preg_replace('/\s+/', ' ', $text) ?? $text;
    return $text === '' ? '-' : $text;
}

function normalize_tka_pdf_region_value(mixed $value, string $level = 'regency'): string
{
    $region = normalize_tka_export_value($value);
    if ($region === '-') {
        return $region;
    }

    if ($level === 'regency') {
        $region = preg_replace('/^KOTA\s+ADMINISTRASI\s+/iu', 'KOTA ', $region) ?? $region;
        return mb_strtoupper($region, 'UTF-8');
    }

    if ($level === 'district') {
        $districtName = preg_replace('/^(?:KECAMATAN|KEC\.?)\s*/iu', '', $region) ?? $region;
        $districtNameKey = mb_strtolower(preg_replace('/\s+/', '', $districtName) ?? $districtName, 'UTF-8');
        $bogorDistrictNames = [
            'gunungputri' => 'GUNUNG PUTRI',
            'gunungsindur' => 'GUNUNG SINDUR',
            'parungpanjang' => 'PARUNG PANJANG',
        ];
        if (isset($bogorDistrictNames[$districtNameKey])) {
            return 'KEC. ' . $bogorDistrictNames[$districtNameKey];
        }
    }

    return $region;
}

function tka_pdf_address_value(mixed $street, mixed $village, mixed $district, mixed $regency): string
{
    $parts = [];
    $streetAddress = normalize_tka_export_value($street);
    if ($streetAddress !== '-') {
        $parts[] = $streetAddress;
    }

    $villageName = normalize_tka_export_value($village);
    if ($villageName !== '-') {
        $isDesa = preg_match('/^DESA\b/iu', $villageName) === 1;
        $villageName = preg_replace('/^(?:DESA|KELURAHAN|KEL\.?)\s*/iu', '', $villageName) ?? $villageName;
        $parts[] = ($isDesa ? 'DESA ' : 'KEL. ') . $villageName;
    }

    $districtName = normalize_tka_pdf_region_value($district, 'district');
    if ($districtName !== '-') {
        $districtName = preg_replace('/^(?:KECAMATAN|KEC\.?)\s*/iu', '', $districtName) ?? $districtName;
        $parts[] = 'KEC. ' . $districtName;
    }

    $regencyName = normalize_tka_pdf_region_value($regency);
    if ($regencyName !== '-') {
        if (preg_match('/^KOTA(?:\s|$)/iu', $regencyName) === 1) {
            $parts[] = $regencyName;
        } else {
            $regencyName = preg_replace('/^(?:KABUPATEN|KAB\.?)\s*/iu', '', $regencyName) ?? $regencyName;
            $parts[] = 'KAB. ' . $regencyName;
        }
    }

    return $parts ? implode(', ', $parts) : '-';
}

function format_indonesian_date_long(string $dateString): string
{
    $date = date_create_immutable($dateString ?: 'now');
    if (!$date) {
        return $dateString;
    }

    $dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $dayNames[(int) $date->format('w')] . ', ' . $date->format('d') . ' ' . $monthNames[(int) $date->format('n') - 1] . ' ' . $date->format('Y');
}

function format_indonesian_date_short(string $dateString): string
{
    $date = date_create_immutable($dateString ?: 'now');
    if (!$date) {
        return $dateString;
    }

    $monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $date->format('d') . ' ' . $monthNames[(int) $date->format('n') - 1] . ' ' . $date->format('Y');
}

function tka_export_replacement_map(array $fields, string $company, string $serviceType, ?string $recordDate = null): array
{
    $date = date_create_immutable($recordDate ?: date('Y-m-d'));
    $dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    $nomorSuratPt = normalize_tka_export_value($fields['nomor_surat_pt'] ?? $fields['nomor_surat'] ?? $fields['nomor'] ?? '');
    $tanggalSuratPt = normalize_tka_export_value($fields['tanggal_surat_pt'] ?? $fields['tanggal_surat'] ?? '');
    if ($tanggalSuratPt !== '-' && $tanggalSuratPt !== '' && strtotime($tanggalSuratPt) !== false) {
        $tanggalSuratPt = format_indonesian_date_short($tanggalSuratPt);
    } elseif ($tanggalSuratPt === '-') {
        $tanggalSuratPt = format_indonesian_date_short($date->format('Y-m-d'));
    }

    $perihal = normalize_tka_export_value($fields['perihal_surat_pt'] ?? $fields['perihal'] ?? $serviceType);
    $nama = normalize_tka_export_value($fields['nama_tka'] ?? $fields['nama'] ?? '');
    $jumlahHari = $dayNames[(int) $date->format('w')];
    $tanggalSaatIni = $date->format('d') . ' ' . $monthNames[(int) $date->format('n') - 1] . ' ' . $date->format('Y');

    $map = [
        '$pt' => normalize_tka_export_value($company),
        '$nomorsuratpt' => $nomorSuratPt === '-' ? '' : $nomorSuratPt,
        '$tanggalsuratpt' => $tanggalSuratPt === '-' ? '' : $tanggalSuratPt,
        '$perihalsuratpt' => $perihal === '-' ? '' : $perihal,
        '$hari' => $jumlahHari,
        '$tanggal' => $tanggalSaatIni,
        '$nama' => $nama === '-' ? '' : $nama,
        '$namatka' => $nama === '-' ? '' : $nama,
        '$jenis_kelamin' => normalize_tka_export_value($fields['jenis_kelamin'] ?? ''),
        '$tempat_lahir' => normalize_tka_export_value($fields['tempat_lahir'] ?? ''),
        '$tanggal_lahir' => normalize_tka_export_value($fields['tanggal_lahir'] ?? ''),
        '$warga_negara' => normalize_tka_export_value($fields['warga_negara'] ?? ''),
        '$jabatan_pekerjaan' => normalize_tka_export_value($fields['jabatan_pekerjaan'] ?? ''),
        '$no_passport' => normalize_tka_export_value($fields['no_passport'] ?? ''),
        '$no_visa_kitas_kitap' => normalize_tka_export_value($fields['no_visa_kitas_kitap'] ?? ''),
        '$masa_berlaku_passport' => normalize_tka_export_value($fields['masa_berlaku_passport'] ?? ''),
        '$no_ikta_imta_rptka' => normalize_tka_export_value($fields['no_ikta_imta_rptka'] ?? ''),
        '$menetap_sampai' => normalize_tka_export_value($fields['menetap_sampai'] ?? ''),
        '$maksud_kedatangan' => normalize_tka_export_value($fields['maksud_kedatangan'] ?? ''),
        '$alamat_rumah_kantor' => normalize_tka_export_value($fields['alamat_rumah_kantor'] ?? ''),
        '$sponsor' => normalize_tka_export_value($fields['sponsor'] ?? ''),
        '$alamat_pt' => normalize_tka_export_value($fields['alamat_pt'] ?? ''),
    ];

    foreach ($map as $key => $value) {
        if ($value === '-') {
            $map[$key] = '';
        }
    }

    return $map;
}

function generate_tka_application_docx(array $fields, string $company, string $serviceType, ?string $recordDate = null): string
{
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('Ekstensi ZIP belum aktif. Buka php.ini, aktifkan extension=zip, lalu restart Apache/XAMPP agar DOCX otomatis bisa dibuat.');
    }

    $templatePath = __DIR__ . '/../assets/docx/dokumenTKA.docx';
    if (!is_file($templatePath)) {
        throw new RuntimeException('Template dokumen TKA tidak tersedia di assets/docx/dokumenTKA.docx.');
    }

    $sourceZip = new ZipArchive();
    $openSource = $sourceZip->open($templatePath, ZipArchive::RDONLY);
    if ($openSource !== true) {
        throw new RuntimeException('Template DOCX tidak dapat dibuka.');
    }

    $xml = $sourceZip->getFromName('word/document.xml');
    if ($xml === false) {
        $sourceZip->close();
        throw new RuntimeException('Struktur template DOCX tidak valid: word/document.xml tidak ditemukan.');
    }

    $replacementMap = tka_export_replacement_map($fields, $company, $serviceType, $recordDate);
    $xml = strtr($xml, $replacementMap);

    $tempPath = tempnam(sys_get_temp_dir(), 'tka-docx-');
    if ($tempPath === false) {
        $sourceZip->close();
        throw new RuntimeException('Sistem tidak dapat membuat berkas dokumen sementara.');
    }

    $outputZip = new ZipArchive();
    $openOutput = $outputZip->open($tempPath, ZipArchive::OVERWRITE | ZipArchive::CREATE);
    if ($openOutput !== true) {
        $sourceZip->close();
        unlink($tempPath);
        throw new RuntimeException('Sistem tidak dapat menulis berkas DOCX hasil pengisian.');
    }

    for ($index = 0; $index < $sourceZip->numFiles; $index++) {
        $name = $sourceZip->getNameIndex($index);
        $content = $sourceZip->getFromName($name);
        if ($content === false) {
            continue;
        }

        if ($name === 'word/document.xml') {
            $content = $xml;
        }

        $outputZip->addFromString($name, $content);
    }

    $outputZip->close();
    $sourceZip->close();

    $result = file_get_contents($tempPath);
    unlink($tempPath);

    if ($result === false) {
        throw new RuntimeException('Hasil DOCX yang sudah diisi tidak dapat dibaca kembali.');
    }

    return $result;
}

function tka_pdf_uint16(string $data, int $offset): int
{
    $value = unpack('nvalue', substr($data, $offset, 2));
    if (!is_array($value)) {
        throw new RuntimeException('Struktur font Arial tidak valid.');
    }

    return (int) $value['value'];
}

function tka_pdf_int16(string $data, int $offset): int
{
    $value = tka_pdf_uint16($data, $offset);
    return $value >= 0x8000 ? $value - 0x10000 : $value;
}

function tka_pdf_uint32(string $data, int $offset): int
{
    $value = unpack('Nvalue', substr($data, $offset, 4));
    if (!is_array($value)) {
        throw new RuntimeException('Struktur font Arial tidak valid.');
    }

    return (int) $value['value'];
}

function tka_pdf_font_table(string $fontData, string $tableName): array
{
    $tableCount = tka_pdf_uint16($fontData, 4);
    for ($index = 0; $index < $tableCount; $index++) {
        $recordOffset = 12 + ($index * 16);
        $name = substr($fontData, $recordOffset, 4);
        if ($name === $tableName) {
            $offset = tka_pdf_uint32($fontData, $recordOffset + 8);
            $length = tka_pdf_uint32($fontData, $recordOffset + 12);
            if ($offset + $length > strlen($fontData)) {
                break;
            }

            return [$offset, $length];
        }
    }

    throw new RuntimeException('Tabel font Arial tidak lengkap: ' . $tableName . '.');
}

function tka_pdf_load_font(bool $bold): array
{
    $windowsDirectory = getenv('WINDIR');
    $fontStyle = $bold ? 'Bold' : 'Regular';
    $fontFile = $bold ? 'arialbd.ttf' : 'arial.ttf';
    $fontPath = rtrim(is_string($windowsDirectory) && $windowsDirectory !== '' ? $windowsDirectory : 'C:\\Windows', '\\/')
        . '\\Fonts\\' . $fontFile;
    $fontData = file_get_contents($fontPath);
    if ($fontData === false || strlen($fontData) < 12) {
        throw new RuntimeException('Font Arial ' . $fontStyle . ' tidak ditemukan. Pastikan Arial tersedia di folder Windows\\Fonts.');
    }

    [$headOffset] = tka_pdf_font_table($fontData, 'head');
    [$hheaOffset] = tka_pdf_font_table($fontData, 'hhea');
    [$hmtxOffset] = tka_pdf_font_table($fontData, 'hmtx');
    [$maxpOffset] = tka_pdf_font_table($fontData, 'maxp');
    [$cmapOffset] = tka_pdf_font_table($fontData, 'cmap');
    [$os2Offset] = tka_pdf_font_table($fontData, 'OS/2');

    $unitsPerEm = tka_pdf_uint16($fontData, $headOffset + 18);
    $glyphCount = tka_pdf_uint16($fontData, $maxpOffset + 4);
    $metricCount = tka_pdf_uint16($fontData, $hheaOffset + 34);
    if ($unitsPerEm === 0 || $glyphCount === 0 || $metricCount === 0) {
        throw new RuntimeException('Metrik font Arial ' . $fontStyle . ' tidak valid.');
    }

    $widths = [];
    $lastAdvance = 0;
    for ($glyph = 0; $glyph < $glyphCount; $glyph++) {
        if ($glyph < $metricCount) {
            $lastAdvance = tka_pdf_uint16($fontData, $hmtxOffset + ($glyph * 4));
        }
        $widths[] = $lastAdvance;
    }

    $cmapTableCount = tka_pdf_uint16($fontData, $cmapOffset + 2);
    $format12Offset = null;
    $format4Offset = null;
    for ($index = 0; $index < $cmapTableCount; $index++) {
        $recordOffset = $cmapOffset + 4 + ($index * 8);
        $platform = tka_pdf_uint16($fontData, $recordOffset);
        $encoding = tka_pdf_uint16($fontData, $recordOffset + 2);
        $subtableOffset = $cmapOffset + tka_pdf_uint32($fontData, $recordOffset + 4);
        $format = tka_pdf_uint16($fontData, $subtableOffset);
        if ($format === 12 && ($platform === 3 && $encoding === 10)) {
            $format12Offset = $subtableOffset;
        } elseif ($format === 12 && $format12Offset === null) {
            $format12Offset = $subtableOffset;
        } elseif ($format === 4 && ($platform === 3 && in_array($encoding, [0, 1], true))) {
            $format4Offset = $subtableOffset;
        } elseif ($format === 4 && $format4Offset === null) {
            $format4Offset = $subtableOffset;
        }
    }

    if ($format12Offset === null && $format4Offset === null) {
        throw new RuntimeException('Pemetaan karakter Unicode pada font Arial ' . $fontStyle . ' tidak tersedia.');
    }

    $format12Groups = [];
    if ($format12Offset !== null) {
        $groupCount = tka_pdf_uint32($fontData, $format12Offset + 12);
        for ($index = 0; $index < $groupCount; $index++) {
            $groupOffset = $format12Offset + 16 + ($index * 12);
            $format12Groups[] = [
                tka_pdf_uint32($fontData, $groupOffset),
                tka_pdf_uint32($fontData, $groupOffset + 4),
                tka_pdf_uint32($fontData, $groupOffset + 8),
            ];
        }
    }

    $format4Segments = [];
    if ($format4Offset !== null) {
        $segmentCount = intdiv(tka_pdf_uint16($fontData, $format4Offset + 6), 2);
        $endCodeOffset = $format4Offset + 14;
        $startCodeOffset = $endCodeOffset + ($segmentCount * 2) + 2;
        $deltaOffset = $startCodeOffset + ($segmentCount * 2);
        $rangeOffset = $deltaOffset + ($segmentCount * 2);
        for ($index = 0; $index < $segmentCount; $index++) {
            $format4Segments[] = [
                tka_pdf_uint16($fontData, $startCodeOffset + ($index * 2)),
                tka_pdf_uint16($fontData, $endCodeOffset + ($index * 2)),
                tka_pdf_int16($fontData, $deltaOffset + ($index * 2)),
                tka_pdf_uint16($fontData, $rangeOffset + ($index * 2)),
                $rangeOffset + ($index * 2),
            ];
        }
    }

    $scale = 1000 / $unitsPerEm;
    $bbox = [];
    foreach ([36, 38, 40, 42] as $offset) {
        $bbox[] = (int) round(tka_pdf_int16($fontData, $headOffset + $offset) * $scale);
    }

    return [
        'data' => $fontData,
        'fontName' => $bold ? 'Arial-BoldMT' : 'ArialMT',
        'fontWeight' => $bold ? 700 : 400,
        'widths' => $widths,
        'unitsPerEm' => $unitsPerEm,
        'format12Groups' => $format12Groups,
        'format4Segments' => $format4Segments,
        'fontBBox' => $bbox,
        'ascent' => (int) round(tka_pdf_int16($fontData, $hheaOffset + 4) * $scale),
        'descent' => (int) round(tka_pdf_int16($fontData, $hheaOffset + 6) * $scale),
        'capHeight' => (int) round(tka_pdf_int16($fontData, $os2Offset + 88) * $scale),
    ];
}

function tka_pdf_load_bold_font(): array
{
    return tka_pdf_load_font(true);
}

function tka_pdf_load_regular_font(): array
{
    return tka_pdf_load_font(false);
}

function tka_pdf_glyph_id(array $font, int $codepoint): int
{
    foreach ($font['format12Groups'] as [$start, $end, $firstGlyph]) {
        if ($codepoint >= $start && $codepoint <= $end) {
            return $firstGlyph + $codepoint - $start;
        }
    }

    if ($codepoint <= 0xFFFF) {
        foreach ($font['format4Segments'] as [$start, $end, $delta, $rangeOffset, $rangeWordOffset]) {
            if ($codepoint < $start || $codepoint > $end) {
                continue;
            }
            if ($rangeOffset === 0) {
                return ($codepoint + $delta) & 0xFFFF;
            }

            $glyphOffset = $rangeWordOffset + $rangeOffset + (($codepoint - $start) * 2);
            $glyph = tka_pdf_uint16($font['data'], $glyphOffset);
            return $glyph === 0 ? 0 : ($glyph + $delta) & 0xFFFF;
        }
    }

    return 0;
}

function tka_pdf_characters(string $text): array
{
    $characters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
    if (!is_array($characters)) {
        throw new RuntimeException('Teks pengajuan mengandung encoding UTF-8 yang tidak valid.');
    }

    return $characters;
}

function tka_pdf_text_glyphs(string $text, array $font): array
{
    $glyphs = [];
    foreach (tka_pdf_characters($text) as $character) {
        $codepoint = mb_ord($character, 'UTF-8');
        $glyph = tka_pdf_glyph_id($font, $codepoint);
        if ($glyph === 0) {
            throw new RuntimeException(sprintf(
                'Arial tidak mendukung karakter U+%04X pada data pengajuan.',
                $codepoint
            ));
        }
        $glyphs[] = ['id' => $glyph, 'character' => $character];
    }

    return $glyphs;
}

function tka_pdf_text_width(array $glyphs, array $font, float $fontSize): float
{
    $units = 0;
    foreach ($glyphs as $glyph) {
        $units += $font['widths'][$glyph['id']];
    }

    return $units * $fontSize / $font['unitsPerEm'];
}

function tka_pdf_wrap_text(string $text, array $font, float $maxWidth = 282.5, float $fontSize = 12): array
{
    $words = preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (!$words) {
        return [''];
    }

    $lines = [];
    $line = '';
    foreach ($words as $word) {
        $candidate = $line === '' ? $word : $line . ' ' . $word;
        if ($line !== '' && tka_pdf_text_width(tka_pdf_text_glyphs($candidate, $font), $font, $fontSize) > $maxWidth) {
            $lines[] = $line;
            $line = '';
            $candidate = $word;
        }

        if (tka_pdf_text_width(tka_pdf_text_glyphs($word, $font), $font, $fontSize) > $maxWidth) {
            foreach (tka_pdf_characters($word) as $character) {
                $candidate = $line . $character;
                if ($line !== '' && tka_pdf_text_width(tka_pdf_text_glyphs($candidate, $font), $font, $fontSize) > $maxWidth) {
                    $lines[] = $line;
                    $line = '';
                }
                $line .= $character;
            }
        } else {
            $line = $candidate;
        }
    }

    if ($line !== '') {
        $lines[] = $line;
    }

    return $lines ?: [''];
}

function tka_pdf_text_command(
    string $text,
    float $x,
    float $y,
    array $font,
    array &$unicodeByGlyph,
    bool $justify = false,
    float $fontSize = 12,
    float $targetWidth = 282.5,
    string $fontResource = 'TKA'
): string {
    $glyphs = tka_pdf_text_glyphs($text, $font);
    $naturalWidth = tka_pdf_text_width($glyphs, $font, $fontSize);
    $spaceCount = count(array_filter(
        $glyphs,
        static fn (array $glyph): bool => $glyph['character'] === ' '
    ));
    $extraPerSpace = $justify && $spaceCount > 0
        ? max(0, ($targetWidth - $naturalWidth) / $spaceCount)
        : 0;

    $encoded = '';
    $parts = [];
    foreach ($glyphs as $glyph) {
        $unicodeByGlyph[$glyph['id']] ??= strtoupper(bin2hex(mb_convert_encoding(
            $glyph['character'],
            'UTF-16BE',
            'UTF-8'
        )));
        $encoded .= sprintf('%04X', $glyph['id']);
        if ($extraPerSpace > 0 && $glyph['character'] === ' ') {
            $parts[] = '<' . $encoded . '>';
            $parts[] = sprintf('%.2F', -($extraPerSpace / $fontSize) * 1000);
            $encoded = '';
        }
    }
    if ($encoded !== '') {
        $parts[] = '<' . $encoded . '>';
    }

    $textOperator = $extraPerSpace > 0
        ? '[' . implode(' ', $parts) . '] TJ'
        : '<' . $encoded . '> Tj';

    return sprintf(
        "BT /" . $fontResource . " %.2F Tf 1 0 0 1 %.2F %.2F Tm %s ET\n",
        $fontSize,
        $x,
        $y,
        $textOperator
    );
}

function tka_pdf_to_unicode_cmap(array $unicodeByGlyph): string
{
    $cmap = "/CIDInit /ProcSet findresource begin\n12 dict begin\nbegincmap\n"
        . "/CIDSystemInfo << /Registry (Adobe) /Ordering (UCS) /Supplement 0 >> def\n"
        . "/CMapName /TKAUnicode def\n/CMapType 2 def\n"
        . "1 begincodespacerange\n<0000> <FFFF>\nendcodespacerange\n";
    foreach (array_chunk($unicodeByGlyph, 100, true) as $entries) {
        $cmap .= count($entries) . " beginbfchar\n";
        foreach ($entries as $glyph => $unicode) {
            $cmap .= sprintf("<%04X> <%s>\n", $glyph, $unicode);
        }
        $cmap .= "endbfchar\n";
    }
    $cmap .= "endcmap\nCMapName currentdict /CMap defineresource pop\nend\nend";

    return $cmap;
}

function tka_pdf_font_objects(
    array $font,
    array $unicodeByGlyph,
    int $firstObject = 270
): array
{
    $fontObject = $firstObject;
    $descendantObject = $firstObject + 1;
    $descriptorObject = $firstObject + 2;
    $fontFileObject = $firstObject + 3;
    $unicodeObject = $firstObject + 4;
    $fontName = $font['fontName'] ?? 'Arial-BoldMT';
    $fontWeight = $font['fontWeight'] ?? 700;
    $widths = array_map(
        static fn (int $width): int => (int) round($width * 1000 / $font['unitsPerEm']),
        $font['widths']
    );
    $widthObject = '/W [0 [' . implode(' ', $widths) . ']]';
    $fontFile = $font['data'];
    $fontDescriptor = sprintf(
        '<< /Type /FontDescriptor /FontName /%s /Flags 32 /FontBBox [%s] /ItalicAngle 0 /Ascent %d /Descent %d /CapHeight %d /StemV 80 /FontWeight %d /FontFile2 %d 0 R >>',
        $fontName,
        implode(' ', $font['fontBBox']),
        $font['ascent'],
        $font['descent'],
        $font['capHeight'],
        $fontWeight,
        $fontFileObject
    );
    $toUnicode = tka_pdf_to_unicode_cmap($unicodeByGlyph);

    return [
        $fontObject . ' 0 obj' . "\n<< /Type /Font /Subtype /Type0 /BaseFont /" . $fontName . " /Encoding /Identity-H /DescendantFonts [" . $descendantObject . " 0 R] /ToUnicode " . $unicodeObject . " 0 R >>\nendobj\n",
        $descendantObject . ' 0 obj' . "\n<< /Type /Font /Subtype /CIDFontType2 /BaseFont /" . $fontName . " /CIDSystemInfo << /Registry (Adobe) /Ordering (Identity) /Supplement 0 >> /FontDescriptor " . $descriptorObject . " 0 R /CIDToGIDMap /Identity /DW 1000 " . $widthObject . " >>\nendobj\n",
        $descriptorObject . ' 0 obj' . "\n" . $fontDescriptor . "\nendobj\n",
        $fontFileObject . ' 0 obj' . "\n<< /Length " . strlen($fontFile) . " /Length1 " . strlen($fontFile) . " >>\nstream\n" . $fontFile . "\nendstream\nendobj\n",
        $unicodeObject . ' 0 obj' . "\n<< /Length " . strlen($toUnicode) . " >>\nstream\n" . $toUnicode . "\nendstream\nendobj\n",
    ];
}

function tka_pdf_append_objects(
    string $pdf,
    string $previousXref,
    string $pageObject,
    string $overlay,
    array $fontObjects,
    array $additionalObjects = []
): string
{
    $offsets = [];
    $objects = [
        "3 0 obj\n" . $pageObject . "\nendobj\n",
        "269 0 obj\n<< /Length " . strlen($overlay) . " >>\nstream\n" . $overlay . "endstream\nendobj\n",
        ...$fontObjects,
        ...$additionalObjects,
    ];
    foreach ($objects as $object) {
        if (preg_match('/^(\d+)\s+0\s+obj/', $object, $objectMatch) !== 1) {
            throw new RuntimeException('Struktur font PDF TKA tidak valid.');
        }
        $objectNumber = (int) $objectMatch[1];
        $offsets[$objectNumber] = strlen($pdf);
        $pdf .= $object;
    }

    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n";
    $objectNumbers = array_keys($offsets);
    sort($objectNumbers);
    $groups = [];
    foreach ($objectNumbers as $objectNumber) {
        $lastGroupIndex = array_key_last($groups);
        if ($lastGroupIndex === null || $objectNumber !== $groups[$lastGroupIndex]['last'] + 1) {
            $groups[] = ['first' => $objectNumber, 'last' => $objectNumber];
        } else {
            $groups[$lastGroupIndex]['last'] = $objectNumber;
        }
    }
    foreach ($groups as $group) {
        $pdf .= $group['first'] . ' ' . ($group['last'] - $group['first'] + 1) . "\n";
        for ($objectNumber = $group['first']; $objectNumber <= $group['last']; $objectNumber++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$objectNumber]);
        }
    }
    $size = max($objectNumbers) + 1;
    $pdf .= "trailer\n<< /Size " . $size . " /Root 1 0 R /Prev " . $previousXref . " >>\n";
    $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF";

    return $pdf;
}

function tka_pdf_wrap_styled_segments(
    array $segments,
    array $regularFont,
    array $boldFont,
    float $maxWidth,
    float $fontSize
): array {
    $lines = [];
    $runs = [];
    $lineWidth = 0.0;
    $pendingSpace = '';

    foreach ($segments as $segment) {
        $bold = $segment['bold'];
        $font = $bold ? $boldFont : $regularFont;
        $tokens = preg_split('/(\s+)/u', $segment['text'], -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($tokens as $token) {
            if (preg_match('/^\s+$/u', $token) === 1) {
                if ($runs !== []) {
                    $pendingSpace = $token;
                }
                continue;
            }

            $spaceWidth = $pendingSpace === ''
                ? 0
                : tka_pdf_text_width(tka_pdf_text_glyphs($pendingSpace, $font), $font, $fontSize);
            $wordWidth = tka_pdf_text_width(tka_pdf_text_glyphs($token, $font), $font, $fontSize);
            if ($runs !== [] && $lineWidth + $spaceWidth + $wordWidth > $maxWidth) {
                $lines[] = $runs;
                $runs = [];
                $lineWidth = 0.0;
                $pendingSpace = '';
                $spaceWidth = 0.0;
            }

            if ($pendingSpace !== '') {
                tka_pdf_append_styled_run($runs, $pendingSpace, $bold);
                $lineWidth += $spaceWidth;
                $pendingSpace = '';
            }
            tka_pdf_append_styled_run($runs, $token, $bold);
            $lineWidth += $wordWidth;
        }
    }

    if ($runs !== []) {
        $lines[] = $runs;
    }

    return $lines;
}

function tka_pdf_append_styled_run(array &$runs, string $text, bool $bold): void
{
    $lastIndex = array_key_last($runs);
    if ($lastIndex !== null && $runs[$lastIndex]['bold'] === $bold) {
        $runs[$lastIndex]['text'] .= $text;
        return;
    }

    $runs[] = ['text' => $text, 'bold' => $bold];
}

function tka_pdf_styled_line_command(
    array $runs,
    float $x,
    float $y,
    array $regularFont,
    array $boldFont,
    array &$regularUnicodeByGlyph,
    array &$boldUnicodeByGlyph,
    bool $justify,
    float $fontSize,
    float $targetWidth
): string {
    $totalWidth = 0.0;
    $spaceCount = 0;
    foreach ($runs as $run) {
        $font = $run['bold'] ? $boldFont : $regularFont;
        $glyphs = tka_pdf_text_glyphs($run['text'], $font);
        $totalWidth += tka_pdf_text_width($glyphs, $font, $fontSize);
        $spaceCount += count(array_filter(
            $glyphs,
            static fn (array $glyph): bool => $glyph['character'] === ' '
        ));
    }
    $extraPerSpace = $justify && $spaceCount > 0
        ? max(0, ($targetWidth - $totalWidth) / $spaceCount)
        : 0;

    $command = '';
    foreach ($runs as $run) {
        $bold = $run['bold'];
        $font = $bold ? $boldFont : $regularFont;
        $glyphs = tka_pdf_text_glyphs($run['text'], $font);
        $runWidth = tka_pdf_text_width($glyphs, $font, $fontSize);
        $runSpaces = count(array_filter(
            $glyphs,
            static fn (array $glyph): bool => $glyph['character'] === ' '
        ));
        $unicodeByGlyph = $bold ? $boldUnicodeByGlyph : $regularUnicodeByGlyph;
        $command .= tka_pdf_text_command(
            $run['text'],
            $x,
            $y,
            $font,
            $unicodeByGlyph,
            $extraPerSpace > 0,
            $fontSize,
            $runWidth + ($extraPerSpace * $runSpaces),
            $bold ? 'TKA' : 'TKAR'
        );
        if ($bold) {
            $boldUnicodeByGlyph = $unicodeByGlyph;
        } else {
            $regularUnicodeByGlyph = $unicodeByGlyph;
        }
        $x += $runWidth + ($extraPerSpace * $runSpaces);
    }

    return $command;
}

function tka_pdf_date(string $value): string
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    if (!$date || $date->format('Y-m-d') !== $value) {
        return $value;
    }

    $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return $date->format('j') . ' ' . strtoupper($months[(int) $date->format('n') - 1]) . ' ' . $date->format('Y');
}

function tka_pdf_png_paeth(int $left, int $above, int $upperLeft): int
{
    $estimate = $left + $above - $upperLeft;
    $leftDistance = abs($estimate - $left);
    $aboveDistance = abs($estimate - $above);
    $upperLeftDistance = abs($estimate - $upperLeft);

    if ($leftDistance <= $aboveDistance && $leftDistance <= $upperLeftDistance) {
        return $left;
    }
    if ($aboveDistance <= $upperLeftDistance) {
        return $above;
    }

    return $upperLeft;
}

function tka_pdf_png_unfilter_row(string $filteredRow, string $previousRow, int $bytesPerPixel): string
{
    if ($filteredRow === '') {
        throw new RuntimeException('Data foto PNG TKA tidak valid.');
    }

    $filter = ord($filteredRow[0]);
    $row = substr($filteredRow, 1);
    $rowLength = strlen($row);
    $decodedRow = str_repeat("\0", $rowLength);
    for ($index = 0; $index < $rowLength; $index++) {
        $left = $index >= $bytesPerPixel ? ord($decodedRow[$index - $bytesPerPixel]) : 0;
        $above = $previousRow === '' ? 0 : ord($previousRow[$index]);
        $upperLeft = $previousRow !== '' && $index >= $bytesPerPixel
            ? ord($previousRow[$index - $bytesPerPixel])
            : 0;
        $value = ord($row[$index]);

        switch ($filter) {
            case 0:
                break;
            case 1:
                $value += $left;
                break;
            case 2:
                $value += $above;
                break;
            case 3:
                $value += intdiv($left + $above, 2);
                break;
            case 4:
                $value += tka_pdf_png_paeth($left, $above, $upperLeft);
                break;
            default:
                throw new RuntimeException('Format filter pada foto PNG TKA tidak didukung.');
        }

        $decodedRow[$index] = chr($value & 0xFF);
    }

    return $decodedRow;
}

function tka_pdf_png_image_data(string $path): array
{
    $png = file_get_contents($path);
    if ($png === false || !str_starts_with($png, "\x89PNG\r\n\x1A\n")) {
        throw new RuntimeException('Foto PNG TKA tidak dapat dibaca.');
    }

    $offset = 8;
    $imageHeader = null;
    $compressedImageData = '';
    $palette = '';
    $transparency = '';
    $hasTransparency = false;
    $pngLength = strlen($png);
    while ($offset + 12 <= $pngLength) {
        $chunkHeader = unpack('Nlength', substr($png, $offset, 4));
        $chunkLength = $chunkHeader['length'];
        $chunkType = substr($png, $offset + 4, 4);
        $chunkDataStart = $offset + 8;
        $chunkEnd = $chunkDataStart + $chunkLength;
        if ($chunkEnd + 4 > $pngLength) {
            throw new RuntimeException('Struktur foto PNG TKA tidak lengkap.');
        }
        $chunkData = substr($png, $chunkDataStart, $chunkLength);

        if ($chunkType === 'IHDR') {
            if ($chunkLength !== 13 || $imageHeader !== null) {
                throw new RuntimeException('Header foto PNG TKA tidak valid.');
            }
            $imageHeader = unpack(
                'Nwidth/Nheight/CbitDepth/CcolorType/Ccompression/Cfilter/Cinterlace',
                $chunkData
            );
        } elseif ($chunkType === 'IDAT') {
            $compressedImageData .= $chunkData;
        } elseif ($chunkType === 'PLTE') {
            $palette = $chunkData;
        } elseif ($chunkType === 'tRNS') {
            $transparency = $chunkData;
            $hasTransparency = true;
        } elseif ($chunkType === 'IEND') {
            break;
        }

        $offset = $chunkEnd + 4;
    }

    if (
        !is_array($imageHeader)
        || $imageHeader['width'] < 1
        || $imageHeader['height'] < 1
        || $imageHeader['width'] * $imageHeader['height'] > 16000000
        || $imageHeader['bitDepth'] !== 8
        || $imageHeader['compression'] !== 0
        || $imageHeader['filter'] !== 0
        || $imageHeader['interlace'] !== 0
        || $compressedImageData === ''
    ) {
        throw new RuntimeException('Format foto PNG TKA tidak didukung. Gunakan PNG 8-bit non-interlaced atau JPG.');
    }

    $width = $imageHeader['width'];
    $height = $imageHeader['height'];
    $colorType = $imageHeader['colorType'];
    $channelsByType = [0 => 1, 2 => 3, 3 => 1, 4 => 2, 6 => 4];
    if (!isset($channelsByType[$colorType])) {
        throw new RuntimeException('Jenis warna pada foto PNG TKA tidak didukung.');
    }
    if ($colorType === 3 && ($palette === '' || strlen($palette) % 3 !== 0 || strlen($palette) > 768)) {
        throw new RuntimeException('Palet warna pada foto PNG TKA tidak valid.');
    }

    if (in_array($colorType, [0, 2, 3], true) && !$hasTransparency) {
        $colorSpace = match ($colorType) {
            0 => '/DeviceGray',
            2 => '/DeviceRGB',
            3 => '[/Indexed /DeviceRGB ' . (intdiv(strlen($palette), 3) - 1) . ' <' . strtoupper(bin2hex($palette)) . '>]',
        };
        $predictorColors = $colorType === 2 ? 3 : 1;
        return [
            'width' => $width,
            'height' => $height,
            'colorSpace' => $colorSpace,
            'imageData' => $compressedImageData,
            'decodeParms' => '/DecodeParms << /Predictor 15 /Colors ' . $predictorColors . ' /BitsPerComponent 8 /Columns ' . $width . ' >> ',
            'alphaData' => null,
        ];
    }

    $decodedData = zlib_decode($compressedImageData);
    $sourceChannels = $channelsByType[$colorType];
    $sourceRowLength = $width * $sourceChannels;
    $expectedDataLength = ($sourceRowLength + 1) * $height;
    if (!is_string($decodedData) || strlen($decodedData) !== $expectedDataLength) {
        throw new RuntimeException('Data piksel pada foto PNG TKA tidak valid.');
    }

    $colorData = '';
    $alphaData = '';
    $previousRow = '';
    $transparentGray = $colorType === 0 && strlen($transparency) === 2
        ? unpack('ngray', $transparency)['gray']
        : null;
    $transparentRgb = $colorType === 2 && strlen($transparency) === 6
        ? array_values(unpack('nred/ngreen/nblue', $transparency))
        : null;
    for ($rowIndex = 0; $rowIndex < $height; $rowIndex++) {
        $filteredRow = substr($decodedData, $rowIndex * ($sourceRowLength + 1), $sourceRowLength + 1);
        $row = tka_pdf_png_unfilter_row($filteredRow, $previousRow, $sourceChannels);
        $previousRow = $row;
        $colorRow = '';
        $alphaRow = '';

        for ($column = 0; $column < $width; $column++) {
            $pixelOffset = $column * $sourceChannels;
            $alpha = 255;
            switch ($colorType) {
                case 0:
                    $gray = ord($row[$pixelOffset]);
                    $colorRow .= chr($gray);
                    if ($transparentGray !== null && $gray === $transparentGray) {
                        $alpha = 0;
                    }
                    break;
                case 2:
                    $red = ord($row[$pixelOffset]);
                    $green = ord($row[$pixelOffset + 1]);
                    $blue = ord($row[$pixelOffset + 2]);
                    $colorRow .= $row[$pixelOffset] . $row[$pixelOffset + 1] . $row[$pixelOffset + 2];
                    if ($transparentRgb !== null && [$red, $green, $blue] === $transparentRgb) {
                        $alpha = 0;
                    }
                    break;
                case 3:
                    $paletteIndex = ord($row[$pixelOffset]);
                    if ($paletteIndex >= intdiv(strlen($palette), 3)) {
                        throw new RuntimeException('Indeks palet foto PNG TKA tidak valid.');
                    }
                    $paletteOffset = $paletteIndex * 3;
                    $colorRow .= substr($palette, $paletteOffset, 3);
                    if (isset($transparency[$paletteIndex])) {
                        $alpha = ord($transparency[$paletteIndex]);
                    }
                    break;
                case 4:
                    $colorRow .= $row[$pixelOffset];
                    $alpha = ord($row[$pixelOffset + 1]);
                    break;
                case 6:
                    $colorRow .= $row[$pixelOffset] . $row[$pixelOffset + 1] . $row[$pixelOffset + 2];
                    $alpha = ord($row[$pixelOffset + 3]);
                    break;
            }
            $alphaRow .= chr($alpha);
        }

        $colorData .= $colorRow;
        $alphaData .= $alphaRow;
    }

    $compressedColorData = gzcompress($colorData);
    $compressedAlphaData = gzcompress($alphaData);
    if ($compressedColorData === false || $compressedAlphaData === false) {
        throw new RuntimeException('Foto PNG TKA tidak dapat diproses untuk PDF.');
    }

    return [
        'width' => $width,
        'height' => $height,
        'colorSpace' => $colorType === 0 || $colorType === 4 ? '/DeviceGray' : '/DeviceRGB',
        'imageData' => $compressedColorData,
        'decodeParms' => '',
        'alphaData' => $compressedAlphaData,
    ];
}

function tka_pdf_photo_image_objects(string $path): array
{
    if (!is_file($path)) {
        throw new RuntimeException('File foto TKA tidak ditemukan.');
    }

    $imageInfo = getimagesize($path);
    if (
        !is_array($imageInfo)
        || $imageInfo[0] < 1
        || $imageInfo[1] < 1
        || $imageInfo[0] * $imageInfo[1] > 16000000
    ) {
        throw new RuntimeException('File foto TKA tidak valid atau ukurannya melebihi batas.');
    }

    $imageObjectNumber = 280;
    $objects = [];
    if (($imageInfo['mime'] ?? '') === 'image/jpeg') {
        $imageData = file_get_contents($path);
        if ($imageData === false) {
            throw new RuntimeException('Foto JPG TKA tidak dapat dibaca.');
        }
        $colorSpace = match ($imageInfo['channels'] ?? 3) {
            1 => '/DeviceGray',
            3 => '/DeviceRGB',
            4 => '/DeviceCMYK',
            default => throw new RuntimeException('Format warna pada foto JPG TKA tidak didukung.'),
        };
        $imageDictionary = '/Type /XObject /Subtype /Image /Width ' . $imageInfo[0]
            . ' /Height ' . $imageInfo[1] . ' /ColorSpace ' . $colorSpace
            . ' /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($imageData);
        $objects[] = $imageObjectNumber . " 0 obj\n<< " . $imageDictionary . " >>\nstream\n"
            . $imageData . "\nendstream\nendobj\n";
    } elseif (($imageInfo['mime'] ?? '') === 'image/png') {
        $pngImage = tka_pdf_png_image_data($path);
        $alphaObjectNumber = $pngImage['alphaData'] === null ? null : $imageObjectNumber + 1;
        $imageDictionary = '/Type /XObject /Subtype /Image /Width ' . $pngImage['width']
            . ' /Height ' . $pngImage['height'] . ' /ColorSpace ' . $pngImage['colorSpace']
            . ' /BitsPerComponent 8 ' . $pngImage['decodeParms']
            . ($alphaObjectNumber === null ? '' : '/SMask ' . $alphaObjectNumber . ' 0 R ')
            . '/Filter /FlateDecode /Length ' . strlen($pngImage['imageData']);
        $objects[] = $imageObjectNumber . " 0 obj\n<< " . $imageDictionary . " >>\nstream\n"
            . $pngImage['imageData'] . "\nendstream\nendobj\n";

        if ($alphaObjectNumber !== null) {
            $objects[] = $alphaObjectNumber . " 0 obj\n<< /Type /XObject /Subtype /Image /Width "
                . $pngImage['width'] . ' /Height ' . $pngImage['height']
                . ' /ColorSpace /DeviceGray /BitsPerComponent 8 /Filter /FlateDecode /Length '
                . strlen($pngImage['alphaData']) . " >>\nstream\n" . $pngImage['alphaData']
                . "\nendstream\nendobj\n";
        }
    } else {
        throw new RuntimeException('Foto TKA harus berformat JPG atau PNG.');
    }

    return [
        'objects' => $objects,
        'imageObjectNumber' => $imageObjectNumber,
        'nextObjectNumber' => $imageObjectNumber + count($objects),
        'width' => $imageInfo[0],
        'height' => $imageInfo[1],
    ];
}

function generate_tka_application_pdf(array $fields, string $company, string $serviceType, ?string $recordDate = null): string
{
    $templatePath = __DIR__ . '/../assets/docx/dokumenTKA.pdf';
    if (!is_file($templatePath)) {
        throw new RuntimeException('Template PDF TKA tidak tersedia di assets/docx/dokumenTKA.pdf.');
    }

    $template = file_get_contents($templatePath);
    if ($template === false || !str_starts_with($template, '%PDF-')) {
        throw new RuntimeException('Template PDF TKA tidak dapat dibaca atau bukan berkas PDF valid.');
    }

    if (
        preg_match('/3\s+0\s+obj\s*(.*?)\s*endobj/s', $template, $pageMatch) !== 1
        || preg_match('/\/Font\s*<<[^>]*>>/', $pageMatch[1]) !== 1
        || preg_match('/\/Contents\s+4\s+0\s+R\b/', $pageMatch[1]) !== 1
        || preg_match('/startxref\s+(\d+)\s+%%EOF\s*$/s', $template, $xrefMatch) !== 1
    ) {
        throw new RuntimeException('Struktur halaman pertama pada template PDF TKA tidak dikenali.');
    }

    $birth = normalize_tka_export_value($fields['tempat_lahir'] ?? '');
    $birthDate = tka_pdf_date(trim((string) ($fields['tanggal_lahir'] ?? '')));
    if ($birthDate !== '') {
        $birth .= ' / ' . $birthDate;
    }

    $values = [
        normalize_tka_export_value($fields['nama_tka'] ?? $fields['nama'] ?? ''),
        normalize_tka_export_value($fields['jenis_kelamin'] ?? ''),
        $birth,
        normalize_tka_export_value($fields['warga_negara'] ?? ''),
        normalize_tka_export_value($fields['jabatan_pekerjaan'] ?? ''),
        normalize_tka_export_value($fields['no_passport'] ?? ''),
        normalize_tka_export_value($fields['no_visa_kitas_kitap'] ?? ''),
        tka_pdf_date(trim((string) ($fields['masa_berlaku_passport'] ?? ''))),
        normalize_tka_export_value($fields['no_ikta_imta_rptka'] ?? ''),
        tka_pdf_date(trim((string) ($fields['menetap_sampai'] ?? ''))),
        normalize_tka_export_value($fields['maksud_kedatangan'] ?? ''),
        tka_pdf_address_value(
            $fields['alamat_rumah_kantor'] ?? '',
            $fields['alamat_desa_kelurahan'] ?? '',
            $fields['alamat_kecamatan'] ?? '',
            $fields['alamat_kabupaten_kota'] ?? ''
        ),
        normalize_tka_export_value($fields['sponsor'] ?? ''),
        tka_pdf_address_value(
            $fields['alamat_pt'] ?? '',
            $fields['desa_kelurahan_perusahaan'] ?? '',
            $fields['kecamatan_perusahaan'] ?? '',
            $fields['kab_kota_perusahaan'] ?? ''
        ),
    ];
    $values = array_map(
        static fn (string $value): string => mb_strtoupper($value, 'UTF-8'),
        $values
    );

    $photoImage = null;
    if (isset($fields['_foto_tka'])) {
        $photoInfo = $fields['_foto_tka'];
        if (!is_array($photoInfo) || !is_string($photoInfo['stored_name'] ?? null)) {
            throw new RuntimeException('Data foto TKA pada pengajuan tidak valid.');
        }
        $photoStoredName = basename(trim($photoInfo['stored_name']));
        if ($photoStoredName === '' || $photoStoredName !== trim($photoInfo['stored_name'])) {
            throw new RuntimeException('Nama file foto TKA pada pengajuan tidak valid.');
        }
        $photoImage = tka_pdf_photo_image_objects(TKA_PHOTO_DIR . '/' . $photoStoredName);
    }

    $font = tka_pdf_load_bold_font();
    $regularFont = tka_pdf_load_regular_font();
    $unicodeByGlyph = [];
    $regularUnicodeByGlyph = [];
    $contentRightEdge = 540.0;
    $paragraphWidth = $contentRightEdge - 72.025;
    $valueColumnStart = 257.5;
    $valueColumnWidth = $contentRightEdge - $valueColumnStart;
    $overlay = "q 1 1 1 rg 68 130 485 302 re f Q\n0 g\n";

    $applicationLetterNumber = normalize_tka_export_value(
        $fields['nomor_surat_perusahaan']
            ?? $fields['nomor_surat_pt']
            ?? $fields['nomor_surat']
            ?? ''
    );
    $applicationLetterNumber = mb_strtoupper($applicationLetterNumber, 'UTF-8');
    $applicationLetterDate = normalize_tka_export_value(
        $fields['tanggal_surat']
            ?? $fields['tanggal_surat_pt']
            ?? ''
    );
    if ($applicationLetterDate !== '-') {
        $applicationLetterDate = tka_pdf_date($applicationLetterDate);
    }
    $applicationLetterDate = mb_strtoupper($applicationLetterDate, 'UTF-8');
    $applicationLetterSubject = normalize_tka_export_value(
        $fields['perihal_surat']
            ?? $fields['perihal_surat_pt']
            ?? $fields['perihal']
            ?? ''
    );
    $applicationLetterSubject = mb_strtoupper($applicationLetterSubject, 'UTF-8');
    $applicationLetterSegments = [
        ['text' => 'Surat Permohonan : ', 'bold' => false],
        ['text' => mb_strtoupper(normalize_tka_export_value($company), 'UTF-8'), 'bold' => true],
        ['text' => '. Nomor : ', 'bold' => false],
        ['text' => $applicationLetterNumber === '-' ? '' : $applicationLetterNumber, 'bold' => true],
        ['text' => ', Tanggal : ', 'bold' => false],
        ['text' => $applicationLetterDate === '-' ? '' : $applicationLetterDate, 'bold' => true],
        ['text' => ', Perihal : ', 'bold' => false],
        ['text' => ($applicationLetterSubject === '-' ? '' : $applicationLetterSubject) . '.', 'bold' => true],
    ];
    $applicationLetterLines = tka_pdf_wrap_styled_segments($applicationLetterSegments, $regularFont, $font, $paragraphWidth, 12);
    $overlay .= "q 1 1 1 rg 70 423 500 77 re f Q\n0 g\n";
    foreach ($applicationLetterLines as $lineIndex => $line) {
        $overlay .= tka_pdf_styled_line_command(
            $line,
            72.025,
            488.55 - ($lineIndex * 13.8),
            $regularFont,
            $font,
            $regularUnicodeByGlyph,
            $unicodeByGlyph,
            $lineIndex < count($applicationLetterLines) - 1,
            12,
            $paragraphWidth
        );
    }

    $dateMap = tka_export_replacement_map([], $company, $serviceType, $recordDate);
    $statementSegments = [
        ['text' => 'Pada hari ini ', 'bold' => false],
        ['text' => $dateMap['$hari'], 'bold' => true],
        ['text' => ' tanggal ', 'bold' => false],
        ['text' => $dateMap['$tanggal'], 'bold' => true],
        ['text' => ' Badan Kesatuan Bangsa Dan Politik Kabupaten Bogor telah mencatat keberadaan Orang Asing, atas nama :', 'bold' => false],
    ];
    $statementLines = tka_pdf_wrap_styled_segments($statementSegments, $regularFont, $font, $paragraphWidth, 12);
    $statementY = 488.55 - (count($applicationLetterLines) * 13.8) - 4;
    foreach ($statementLines as $lineIndex => $line) {
        $overlay .= tka_pdf_styled_line_command(
            $line,
            72.025,
            $statementY - ($lineIndex * 13.8),
            $regularFont,
            $font,
            $regularUnicodeByGlyph,
            $unicodeByGlyph,
            $lineIndex < count($statementLines) - 1,
            12,
            $paragraphWidth
        );
    }

    $labels = [
        'Nama TKA',
        'Jenis Kelamin',
        'Tempat / Tanggal Lahir',
        'Warga Negara',
        'Pekerjaan',
        'No. Passport',
        'No. VISA/KITAS/KITAP',
        'Masa Berlaku Passport',
        'No. IKTA/IMTA/RPTKA',
        'Menetap Sampai Dengan',
        'Maksud Kedatangan',
        'Alamat Rumah/Kantor',
        'Sponsor',
        'Alamat PT',
    ];
    $y = $statementY - ((count($statementLines) - 1) * 13.8) - 17;
    $valueFontSize = 12.0;
    $valueLineHeight = 14.0;
    $rowMinimumHeight = 14.0;
    $rowSpacing = 4.0;
    foreach ($values as $index => $value) {
        $wrappedLines = tka_pdf_wrap_text($value, $font, $valueColumnWidth, $valueFontSize);
        $overlay .= tka_pdf_text_command((string) ($index + 1) . '.', 72.025, $y, $regularFont, $regularUnicodeByGlyph, false, 12, 282.5, 'TKAR');
        $overlay .= tka_pdf_text_command($labels[$index], 100.43, $y, $regularFont, $regularUnicodeByGlyph, false, 12, 282.5, 'TKAR');
        $overlay .= tka_pdf_text_command(':', 247.55, $y, $regularFont, $regularUnicodeByGlyph, false, 12, 282.5, 'TKAR');
        foreach ($wrappedLines as $lineIndex => $line) {
            $justify = count($wrappedLines) > 1 && $lineIndex < count($wrappedLines) - 1;
            $overlay .= tka_pdf_text_command($line, $valueColumnStart, $y - ($lineIndex * $valueLineHeight), $font, $unicodeByGlyph, $justify, $valueFontSize, $valueColumnWidth);
        }
        $y -= max($rowMinimumHeight, count($wrappedLines) * $valueLineHeight);
        if ($index < count($values) - 1) {
            $y -= $rowSpacing;
        }
    }

    $pageDictionary = preg_replace('/\/Contents\s+4\s+0\s+R\b/', '/Contents [4 0 R 269 0 R]', $pageMatch[1], 1);
    $pageDictionary = is_string($pageDictionary)
        ? preg_replace('/\/Font\s*<<([^>]*)>>/', '/Font<<$1/TKA 270 0 R/TKAR 275 0 R>>', $pageDictionary, 1)
        : null;
    if (!is_string($pageDictionary)) {
        throw new RuntimeException('Halaman pertama template PDF TKA tidak dapat disiapkan untuk pengisian.');
    }

    $additionalObjects = [];
    if ($photoImage !== null) {
        if (
            preg_match('/18\s+0\s+obj\s*(.*?)\s*endobj/s', $template, $secondPageMatch) !== 1
            || preg_match('/\/Contents\s+19\s+0\s+R\b/', $secondPageMatch[1]) !== 1
            || preg_match('/\/XObject\s*<<[^>]*>>/', $secondPageMatch[1]) !== 1
        ) {
            throw new RuntimeException('Halaman foto pada template PDF TKA tidak dapat disiapkan.');
        }

        $photoOverlayObjectNumber = $photoImage['nextObjectNumber'];
        $secondPageDictionary = preg_replace(
            '/\/Contents\s+19\s+0\s+R\b/',
            '/Contents [19 0 R ' . $photoOverlayObjectNumber . ' 0 R]',
            $secondPageMatch[1],
            1
        );
        $secondPageDictionary = is_string($secondPageDictionary)
            ? preg_replace(
                '/\/XObject\s*<<([^>]*)>>/',
                '/XObject<<$1/TKAPhoto ' . $photoImage['imageObjectNumber'] . ' 0 R>>',
                $secondPageDictionary,
                1
            )
            : null;
        if (!is_string($secondPageDictionary)) {
            throw new RuntimeException('Foto TKA tidak dapat ditambahkan ke halaman kedua PDF.');
        }

        $photoBoxX = 72.0;
        $photoBoxY = 481.96;
        $photoBoxWidth = 85.0;
        $photoBoxHeight = 113.35;
        $photoScale = max(
            $photoBoxWidth / $photoImage['width'],
            $photoBoxHeight / $photoImage['height']
        );
        $drawWidth = $photoImage['width'] * $photoScale;
        $drawHeight = $photoImage['height'] * $photoScale;
        $drawX = $photoBoxX + (($photoBoxWidth - $drawWidth) / 2);
        $drawY = $photoBoxY + (($photoBoxHeight - $drawHeight) / 2);
        $photoOverlay = sprintf(
            "q 1 1 1 rg %.2F %.2F %.2F %.2F re f Q\n"
            . "q %.2F %.2F %.2F %.2F re W n\n"
            . "%.4F 0 0 %.4F %.4F %.4F cm /TKAPhoto Do\n"
            . "Q\n0.75 w 0 G %.2F %.2F %.2F %.2F re S\n",
            $photoBoxX,
            $photoBoxY,
            $photoBoxWidth,
            $photoBoxHeight,
            $photoBoxX,
            $photoBoxY,
            $photoBoxWidth,
            $photoBoxHeight,
            $drawWidth,
            $drawHeight,
            $drawX,
            $drawY,
            $photoBoxX,
            $photoBoxY,
            $photoBoxWidth,
            $photoBoxHeight
        );
        $additionalObjects = [
            "18 0 obj\n" . $secondPageDictionary . "\nendobj\n",
            ...$photoImage['objects'],
            $photoOverlayObjectNumber . " 0 obj\n<< /Length " . strlen($photoOverlay)
                . " >>\nstream\n" . $photoOverlay . "endstream\nendobj\n",
        ];
    }

    $pdf = tka_pdf_append_objects(
        $template . "\n",
        $xrefMatch[1],
        $pageDictionary,
        $overlay,
        tka_pdf_font_objects($font, $unicodeByGlyph),
        [
            ...tka_pdf_font_objects($regularFont, $regularUnicodeByGlyph, 275),
            ...$additionalObjects,
        ]
    );

    return $pdf;
}
