<?php
declare(strict_types=1);

function recap_company_key(string $company): string
{
    $company = preg_replace('/\s+/u', ' ', trim($company)) ?? trim($company);
    return mb_strtolower($company, 'UTF-8');
}

function recap_passport_key(array $fields): string
{
    $passport = trim((string) ($fields['no_passport'] ?? ''));
    return strtoupper((string) preg_replace('/\s+/u', '', $passport));
}

function recap_xml(string $value): string
{
    return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function recap_xlsx_cell(string $value, int $column, int $row, bool $forceText = false): string
{
    $columnName = '';
    for ($number = $column + 1; $number > 0; $number = intdiv($number - 1, 26)) {
        $columnName = chr(65 + (($number - 1) % 26)) . $columnName;
    }

    if (!$forceText && is_numeric($value)) {
        return '<c r="' . $columnName . $row . '"><v>' . recap_xml($value) . '</v></c>';
    }

    return '<c r="' . $columnName . $row . '" t="inlineStr"><is><t xml:space="preserve">'
        . recap_xml($value) . '</t></is></c>';
}

function recap_xlsx_sheet(array $rows, bool $forceText = false): string
{
    $xmlRows = '';
    foreach ($rows as $rowIndex => $row) {
        $cells = '';
        foreach (array_values($row) as $columnIndex => $value) {
            $cells .= recap_xlsx_cell((string) $value, $columnIndex, $rowIndex + 1, $forceText);
        }
        $xmlRows .= '<row r="' . ($rowIndex + 1) . '">' . $cells . '</row>';
    }

    return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
        . '<sheetData>' . $xmlRows . '</sheetData></worksheet>';
}

function recap_download_rows_xlsx(
    string $filenamePrefix,
    string $sheetName,
    string $title,
    string $month,
    string $monthLabel,
    array $headers,
    array $rows
): never {
    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException('Fitur Excel membutuhkan ekstensi PHP ZipArchive.');
    }

    $temporaryFile = tempnam(sys_get_temp_dir(), 'tka-rekap-');
    if ($temporaryFile === false) {
        throw new RuntimeException('File sementara Excel tidak dapat dibuat.');
    }

    $zip = new ZipArchive();
    if ($zip->open($temporaryFile, ZipArchive::OVERWRITE) !== true) {
        unlink($temporaryFile);
        throw new RuntimeException('Berkas Excel tidak dapat disiapkan.');
    }

    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
        . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="' . recap_xml($sheetName) . '" sheetId="1" r:id="rId1"/></sheets></workbook>';
    $workbookRelationships = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '</Relationships>';
    $rootRelationships = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';
    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '</Types>';
    $entries = [
        '[Content_Types].xml' => $contentTypes,
        '_rels/.rels' => $rootRelationships,
        'xl/workbook.xml' => $workbook,
        'xl/_rels/workbook.xml.rels' => $workbookRelationships,
        'xl/worksheets/sheet1.xml' => recap_xlsx_sheet(array_merge([
            [$title, $monthLabel],
            [],
            $headers,
        ], $rows), true),
    ];

    foreach ($entries as $path => $contents) {
        if (!$zip->addFromString($path, $contents)) {
            $zip->close();
            unlink($temporaryFile);
            throw new RuntimeException('Berkas Excel gagal dibuat.');
        }
    }
    if (!$zip->close()) {
        unlink($temporaryFile);
        throw new RuntimeException('Berkas Excel gagal diselesaikan.');
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filenamePrefix . '-' . $month . '.xlsx"');
    header('Content-Length: ' . filesize($temporaryFile));
    readfile($temporaryFile);
    unlink($temporaryFile);
    exit;
}

function recap_excel_serial(string $date): string
{
    $dateOnly = substr($date, 0, 10);
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $dateOnly);
    if (!$parsed || $parsed->format('Y-m-d') !== $dateOnly) {
        return '';
    }

    return (string) $parsed->diff(new DateTimeImmutable('1899-12-30'))->days;
}

function recap_template_record(array $fields, string $company, string $companyAddress, string $date, int $number, string $status): array
{
    $jobTitle = $fields['jabatan_pekerjaan'] ?? $fields['jabatan'] ?? '';
    $immigrationExpiry = $fields['menetap_sampai'] ?? $fields['must_leave_indonesia'] ?? '';
    $savedCompanyAddress = trim((string) ($fields['alamat_pt'] ?? ''));

    return [
        (string) $number,
        $date,
        (string) ($fields['kab_kota_kantor_imigrasi'] ?? ''),
        (string) ($fields['nama_tka'] ?? ''),
        (string) ($fields['jenis_kelamin'] ?? ''),
        (string) ($fields['tempat_lahir'] ?? ''),
        (string) ($fields['tanggal_lahir'] ?? ''),
        (string) ($fields['warga_negara'] ?? ''),
        (string) ($fields['no_passport'] ?? ''),
        (string) ($fields['no_visa_kitas_kitap'] ?? ''),
        (string) ($fields['masa_berlaku_passport'] ?? ''),
        (string) ($fields['no_ikta_imta_rptka'] ?? ''),
        (string) $immigrationExpiry,
        $company,
        (string) ($fields['kab_kota_perusahaan'] ?? ''),
        (string) ($fields['kecamatan_perusahaan'] ?? ''),
        (string) ($fields['desa_kelurahan_perusahaan'] ?? ''),
        $savedCompanyAddress !== '' ? $savedCompanyAddress : $companyAddress,
        (string) $jobTitle,
        (string) ($fields['alamat_kabupaten_kota'] ?? ''),
        (string) ($fields['alamat_kecamatan'] ?? ''),
        (string) ($fields['alamat_desa_kelurahan'] ?? ''),
        (string) ($fields['alamat_rumah_kantor'] ?? ''),
        $status,
    ];
}

function recap_xml_document(string $xml): DOMDocument
{
    $document = new DOMDocument();
    $document->preserveWhiteSpace = false;
    if (!$document->loadXML($xml, LIBXML_NONET)) {
        throw new RuntimeException('Struktur template Excel tidak valid.');
    }

    return $document;
}

function recap_populate_template_sheet(string $sheetXml, array $rows, string $year): string
{
    $document = recap_xml_document($sheetXml);
    $namespace = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $sheetData = $document->getElementsByTagNameNS($namespace, 'sheetData')->item(0);
    if (!$sheetData instanceof DOMElement) {
        throw new RuntimeException('Template tidak memiliki area data yang valid.');
    }

    foreach (iterator_to_array($sheetData->childNodes) as $row) {
        if ($row instanceof DOMElement && (int) $row->getAttribute('r') >= 6) {
            $sheetData->removeChild($row);
        }
    }

    $dimension = $document->getElementsByTagNameNS($namespace, 'dimension')->item(0);
    if ($dimension instanceof DOMElement) {
        $dimension->setAttribute('ref', 'A1:X' . max(6, count($rows) + 5));
    }

    $cellStyles = [16, 17, 15, 15, 15, 15, 17, 15, 15, 27, 17, 15, 17, 15, 15, 15, 15, 15, 15, 15, 15, 15, 15, 15];
    $dateColumns = [1, 6, 10, 12];
    foreach ($rows as $rowIndex => $values) {
        $rowNumber = $rowIndex + 6;
        $rowElement = $document->createElementNS($namespace, 'row');
        $rowElement->setAttribute('r', (string) $rowNumber);
        $rowElement->setAttribute('ht', '30');
        $rowElement->setAttribute('customHeight', '1');
        foreach (array_values($values) as $columnIndex => $value) {
            $columnName = '';
            for ($number = $columnIndex + 1; $number > 0; $number = intdiv($number - 1, 26)) {
                $columnName = chr(65 + (($number - 1) % 26)) . $columnName;
            }
            $cellValue = trim((string) $value);
            $cell = $document->createElementNS($namespace, 'c');
            $cell->setAttribute('r', $columnName . $rowNumber);
            $cell->setAttribute('s', (string) ($cellStyles[$columnIndex] ?? 15));

            if (in_array($columnIndex, $dateColumns, true)) {
                $serial = $cellValue !== '' ? recap_excel_serial($cellValue) : '';
                if ($serial !== '') {
                    $cell->appendChild($document->createElementNS($namespace, 'v', $serial));
                }
            } elseif ($columnIndex === 0 && $cellValue !== '') {
                $cell->appendChild($document->createElementNS($namespace, 'v', $cellValue));
            } elseif ($cellValue !== '') {
                $cell->setAttribute('t', 'inlineStr');
                $inline = $document->createElementNS($namespace, 'is');
                $text = $document->createElementNS($namespace, 't');
                $text->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
                $text->appendChild($document->createTextNode($cellValue));
                $inline->appendChild($text);
                $cell->appendChild($inline);
            }
            $rowElement->appendChild($cell);
        }
        $sheetData->appendChild($rowElement);
    }

    foreach ($document->getElementsByTagNameNS($namespace, 'c') as $cell) {
        if (!$cell instanceof DOMElement || $cell->getAttribute('r') !== 'A2') {
            continue;
        }
        while ($cell->firstChild) {
            $cell->removeChild($cell->firstChild);
        }
        $cell->setAttribute('t', 'inlineStr');
        $inline = $document->createElementNS($namespace, 'is');
        $text = $document->createElementNS($namespace, 't', 'TAHUN ' . $year);
        $inline->appendChild($text);
        $cell->appendChild($inline);
        break;
    }

    $xml = $document->saveXML();
    if (!is_string($xml)) {
        throw new RuntimeException('Isi data template Excel gagal disimpan.');
    }
    return $xml;
}

function recap_download_db_template_xlsx(
    string $month,
    string $monthLabel,
    array $rosterRows,
    string $monthTabName,
    array $monthlyApplicationRows,
    array $summaryRows,
    array $expiringRows,
    array $unmatchedRows,
    array $totals,
    int $activeTotal,
    int $expiringTotal
): never {
    if (!class_exists(ZipArchive::class) || !class_exists(DOMDocument::class)) {
        throw new RuntimeException('Ekspor template Excel membutuhkan ekstensi PHP ZipArchive dan DOM.');
    }

    $templatePath = dirname(__DIR__) . '/assets/docx/DB_TKA.xlsx';
    if (!is_file($templatePath)) {
        throw new RuntimeException('Template Excel DB_TKA.xlsx tidak ditemukan.');
    }
    $template = new ZipArchive();
    if ($template->open($templatePath) !== true) {
        throw new RuntimeException('Template Excel DB_TKA.xlsx tidak dapat dibuka.');
    }

    $sheetXml = $template->getFromName('xl/worksheets/sheet1.xml');
    $workbookXml = $template->getFromName('xl/workbook.xml');
    $relationshipsXml = $template->getFromName('xl/_rels/workbook.xml.rels');
    $contentTypesXml = $template->getFromName('[Content_Types].xml');
    if (!is_string($sheetXml) || !is_string($workbookXml) || !is_string($relationshipsXml) || !is_string($contentTypesXml)) {
        $template->close();
        throw new RuntimeException('Template Excel tidak memiliki struktur lembar kerja yang diperlukan.');
    }

    $mainNamespace = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $sheetXml = recap_populate_template_sheet($sheetXml, $rosterRows, substr($month, 0, 4));
    $workbookDocument = recap_xml_document($workbookXml);
    $relationshipsNamespace = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    $packageRelationshipsNamespace = 'http://schemas.openxmlformats.org/package/2006/relationships';
    $relationshipsDocument = recap_xml_document($relationshipsXml);
    $sheets = $workbookDocument->getElementsByTagNameNS($mainNamespace, 'sheets')->item(0);
    if (!$sheets instanceof DOMElement) {
        $template->close();
        throw new RuntimeException('Daftar lembar Excel tidak ditemukan pada template.');
    }
    $monthSheetPath = null;
    foreach ($workbookDocument->getElementsByTagNameNS($mainNamespace, 'sheet') as $sheet) {
        if ($sheet->getAttribute('name') !== $monthTabName) {
            continue;
        }
        $relationshipId = $sheet->getAttributeNS($relationshipsNamespace, 'id');
        foreach ($relationshipsDocument->getElementsByTagNameNS($packageRelationshipsNamespace, 'Relationship') as $relationship) {
            if ($relationship->getAttribute('Id') !== $relationshipId) {
                continue;
            }
            $target = $relationship->getAttribute('Target');
            $monthSheetPath = str_starts_with($target, '/') ? ltrim($target, '/') : 'xl/' . ltrim($target, '/');
            break;
        }
        break;
    }
    if (!is_string($monthSheetPath)) {
        $template->close();
        throw new RuntimeException('Lembar bulan ' . $monthTabName . ' tidak ditemukan pada template Excel.');
    }
    $monthSheetSource = $template->getFromName($monthSheetPath);
    if (!is_string($monthSheetSource)) {
        $template->close();
        throw new RuntimeException('Lembar bulanan pada template Excel tidak dapat dibaca.');
    }
    $monthSheetXml = recap_populate_template_sheet($monthSheetSource, $monthlyApplicationRows, substr($month, 0, 4));

    $sheetIds = [];
    foreach ($workbookDocument->getElementsByTagNameNS($mainNamespace, 'sheet') as $sheet) {
        $sheetIds[] = (int) $sheet->getAttribute('sheetId');
    }
    $newSheetId = max($sheetIds ?: [0]) + 1;
    $relationshipIds = [];
    foreach ($relationshipsDocument->getElementsByTagNameNS($packageRelationshipsNamespace, 'Relationship') as $relationship) {
        if (preg_match('/^rId(\d+)$/', $relationship->getAttribute('Id'), $matches)) {
            $relationshipIds[] = (int) $matches[1];
        }
    }
    $newRelationshipId = 'rId' . (max($relationshipIds ?: [0]) + 1);
    $sheetNumbers = [];
    for ($index = 0; $index < $template->numFiles; $index++) {
        $entryName = $template->getNameIndex($index);
        if (is_string($entryName) && preg_match('~^xl/worksheets/sheet(\d+)\.xml$~', $entryName, $matches)) {
            $sheetNumbers[] = (int) $matches[1];
        }
    }
    $newSheetPath = 'xl/worksheets/sheet' . (max($sheetNumbers ?: [0]) + 1) . '.xml';
    $newSheet = $workbookDocument->createElementNS($mainNamespace, 'sheet');
    $newSheet->setAttribute('name', 'REKAP BULANAN');
    $newSheet->setAttribute('sheetId', (string) $newSheetId);
    $newSheet->setAttributeNS($relationshipsNamespace, 'r:id', $newRelationshipId);
    $sheets->appendChild($newSheet);

    $newRelationship = $relationshipsDocument->createElementNS($packageRelationshipsNamespace, 'Relationship');
    $newRelationship->setAttribute('Id', $newRelationshipId);
    $newRelationship->setAttribute('Type', $relationshipsNamespace . '/worksheet');
    $newRelationship->setAttribute('Target', substr($newSheetPath, strlen('xl/')));
    $relationshipsDocument->documentElement->appendChild($newRelationship);

    $contentTypesNamespace = 'http://schemas.openxmlformats.org/package/2006/content-types';
    $contentTypesDocument = recap_xml_document($contentTypesXml);
    $override = $contentTypesDocument->createElementNS($contentTypesNamespace, 'Override');
    $override->setAttribute('PartName', '/' . $newSheetPath);
    $override->setAttribute('ContentType', 'application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml');
    $contentTypesDocument->documentElement->appendChild($override);

    $monthlyRows = [
        ['REKAPITULASI PENGAJUAN TKA', $monthLabel],
        ['Peringkat Top 10 berdasarkan jumlah laporan Pencatatan Baru pada bulan terpilih.'],
        ['Total laporan Pencatatan Baru', (string) $totals['Pencatatan Baru']],
        ['Total laporan Perpanjangan', (string) $totals['Perpanjangan']],
        ['TKA tercatat belum EPO pada akhir bulan', (string) $activeTotal],
        ['Batas menetap dari hari ini hingga 30 hari ke depan', (string) $expiringTotal],
        ['Pengajuan belum cocok', (string) count($unmatchedRows)],
        ['No', 'Perusahaan', 'Pencatatan Baru', 'Perpanjangan', 'TKA belum EPO', 'Hampir habis'],
    ];
    $monthlyRows = array_merge($monthlyRows, $summaryRows, [
        [],
        ['TKA MENDEKATI BATAS MENETAP', $monthLabel],
        ['Perusahaan', 'Nama TKA', 'Batas menetap sampai', 'Jenis catatan terakhir'],
    ], $expiringRows, [
        [],
        ['PENGAJUAN YANG BELUM DAPAT DICOCOKKAN', $monthLabel],
        ['Perusahaan', 'Nama TKA', 'Jenis pengajuan', 'Tanggal laporan', 'Keterangan'],
    ], $unmatchedRows);
    $monthlyXml = recap_xlsx_sheet($monthlyRows);
    $updatedFiles = [
        'xl/worksheets/sheet1.xml' => $sheetXml,
        $monthSheetPath => $monthSheetXml,
        'xl/workbook.xml' => $workbookDocument->saveXML(),
        'xl/_rels/workbook.xml.rels' => $relationshipsDocument->saveXML(),
        '[Content_Types].xml' => $contentTypesDocument->saveXML(),
        $newSheetPath => $monthlyXml,
    ];
    foreach ($updatedFiles as $contents) {
        if (!is_string($contents)) {
            $template->close();
            throw new RuntimeException('Template Excel gagal diperbarui.');
        }
    }

    $temporaryFile = tempnam(sys_get_temp_dir(), 'tka-rekap-');
    if ($temporaryFile === false) {
        $template->close();
        throw new RuntimeException('File sementara Excel tidak dapat dibuat.');
    }
    $output = new ZipArchive();
    if ($output->open($temporaryFile, ZipArchive::OVERWRITE) !== true) {
        $template->close();
        unlink($temporaryFile);
        throw new RuntimeException('Berkas Excel tidak dapat disiapkan.');
    }
    for ($index = 0; $index < $template->numFiles; $index++) {
        $entryName = $template->getNameIndex($index);
        if (!is_string($entryName)) {
            continue;
        }
        $contents = $updatedFiles[$entryName] ?? $template->getFromIndex($index);
        if (!is_string($contents) || !$output->addFromString($entryName, $contents)) {
            $output->close();
            $template->close();
            unlink($temporaryFile);
            throw new RuntimeException('Data template Excel gagal disalin.');
        }
    }
    $template->close();
    if (!$output->addFromString($newSheetPath, $monthlyXml) || !$output->close()) {
        unlink($temporaryFile);
        throw new RuntimeException('Lembar rekap bulanan gagal ditambahkan ke Excel.');
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="rekapitulasi-tka-' . $month . '.xlsx"');
    header('Content-Length: ' . filesize($temporaryFile));
    readfile($temporaryFile);
    unlink($temporaryFile);
    exit;
}

function recap_download_epo_xlsx(string $month, string $monthLabel, array $rows): never
{
    if (!class_exists(ZipArchive::class)) {
        throw new RuntimeException('Fitur Excel membutuhkan ekstensi PHP ZipArchive.');
    }
    $temporaryFile = tempnam(sys_get_temp_dir(), 'tka-rekap-');
    if ($temporaryFile === false) {
        throw new RuntimeException('File sementara Excel tidak dapat dibuat.');
    }

    $zip = new ZipArchive();
    $opened = $zip->open($temporaryFile, ZipArchive::OVERWRITE);
    if ($opened !== true) {
        unlink($temporaryFile);
        throw new RuntimeException('Berkas Excel tidak dapat disiapkan.');
    }

    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
        . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
        . '<sheets><sheet name="REKAP EPO" sheetId="1" r:id="rId1"/></sheets></workbook>';
    $workbookRelationships = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
        . '</Relationships>';
    $rootRelationships = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
        . '</Relationships>';
    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
        . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
        . '</Types>';

    $entries = [
        '[Content_Types].xml' => $contentTypes,
        '_rels/.rels' => $rootRelationships,
        'xl/workbook.xml' => $workbook,
        'xl/_rels/workbook.xml.rels' => $workbookRelationships,
        'xl/worksheets/sheet1.xml' => recap_xlsx_sheet(array_merge([
            ['REKAPITULASI EPO', $monthLabel],
            [],
            ['No', 'Tanggal Pengajuan', 'Perusahaan', 'Nama TKA', 'Nomor Paspor', 'Warga Negara', 'Jabatan', 'Termination Date', 'Must Leave Indonesia', 'Nomor Surat Pencatatan', 'Nomor EPO Imigrasi'],
        ], $rows)),
    ];

    foreach ($entries as $path => $contents) {
        if (!$zip->addFromString($path, $contents)) {
            $zip->close();
            unlink($temporaryFile);
            throw new RuntimeException('Berkas Excel gagal dibuat.');
        }
    }
    if (!$zip->close()) {
        unlink($temporaryFile);
        throw new RuntimeException('Berkas Excel gagal diselesaikan.');
    }

    $downloadName = 'rekapitulasi-epo-' . $month . '.xlsx';
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $downloadName . '"');
    header('Content-Length: ' . filesize($temporaryFile));
    readfile($temporaryFile);
    unlink($temporaryFile);
    exit;
}
