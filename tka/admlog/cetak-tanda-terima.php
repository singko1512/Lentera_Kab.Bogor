<?php
declare(strict_types=1);

require __DIR__ . '/../includes/app.php';
require __DIR__ . '/../includes/tka-pdf-template.php';

$admin = current_user();
if (!$admin || ($admin['role'] ?? '') !== 'super_admin') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Akses ditolak. Silakan masuk sebagai super admin untuk mencetak tanda terima.');
}

function get_bukti_surat_details(string $documentId): array
{
    $today = date('Ymd');
    $logPath = DATA_DIR . '/bukti_surat_ticket.json';
    $legacyLogPath = __DIR__ . '/../assets/docx/bukti_surat_ticket.json';
    $handle = fopen($logPath, 'c+');
    if ($handle === false) {
        throw new RuntimeException('Nomor tiket tanda terima tidak dapat disimpan.');
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            throw new RuntimeException('Nomor tiket tanda terima tidak dapat dikunci.');
        }

        $stored = stream_get_contents($handle);
        if ($stored === false) {
            throw new RuntimeException('Nomor tiket tanda terima tidak dapat dibaca.');
        }

        $state = json_decode($stored, true);
        if (trim($stored) !== '' && !is_array($state)) {
            throw new RuntimeException('Data urutan nomor tiket tanda terima tidak valid.');
        }
        if (trim($stored) === '' && is_file($legacyLogPath)) {
            $legacyContents = file_get_contents($legacyLogPath);
            $legacyState = is_string($legacyContents) ? json_decode($legacyContents, true) : null;
            if (!is_array($legacyState)) {
                throw new RuntimeException('Data urutan nomor tiket tanda terima lama tidak valid.');
            }
            $state = $legacyState;
        }

        $state ??= [];
        $state['documents'] ??= [];
        if (!is_array($state['documents'])) {
            throw new RuntimeException('Data tiket tanda terima per dokumen tidak valid.');
        }

        $existing = $state['documents'][$documentId] ?? null;
        if (is_array($existing) && is_string($existing['ticket'] ?? null) && is_string($existing['received_at'] ?? null)) {
            return ['ticket' => $existing['ticket'], 'received_at' => $existing['received_at']];
        }

        $sequence = (($state['date'] ?? '') === $today)
            ? (int) ($state['sequence'] ?? 0) + 1
            : 1;
        $ticket = 'REG-WNA-' . $today . '-' . str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);
        $receivedAt = date('Y-m-d H:i:s');
        $state['date'] = $today;
        $state['sequence'] = $sequence;
        $state['documents'][$documentId] = ['ticket' => $ticket, 'received_at' => $receivedAt];
        $contents = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($contents === false || !rewind($handle) || !ftruncate($handle, 0) || fwrite($handle, $contents) !== strlen($contents) || !fflush($handle)) {
            throw new RuntimeException('Nomor tiket tanda terima tidak dapat disimpan.');
        }

        return ['ticket' => $ticket, 'received_at' => $receivedAt];
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

function get_bukti_surat_pdf_object(string $pdf, int $objectNumber): string
{
    $pattern = '/(?:^|\r?\n)' . $objectNumber . '\s+0\s+obj\b(.*?)\bendobj\b/s';
    if (preg_match_all($pattern, $pdf, $matches) === 0) {
        throw new RuntimeException('Struktur halaman template PDF tanda terima tidak dikenali.');
    }

    return trim((string) $matches[1][array_key_last($matches[1])]);
}

function generate_bukti_surat_pdf(string $ticketNumber, string $receivedAt, string $companyName, string $jenisPengajuan): string
{
    $templatePath = __DIR__ . '/../assets/docx/bukti_surat.pdf';
    if (!is_file($templatePath) || !is_readable($templatePath)) {
        throw new RuntimeException('Template PDF tanda terima tidak tersedia atau tidak dapat dibaca.');
    }

    $template = file_get_contents($templatePath);
    if ($template === false || !str_starts_with($template, '%PDF-')) {
        throw new RuntimeException('Template PDF tanda terima tidak tersedia atau tidak valid.');
    }

    if (preg_match('/startxref\s+(\d+)\s+%%EOF\s*$/s', $template, $xrefMatch) !== 1) {
        throw new RuntimeException('Struktur halaman template PDF tanda terima tidak dikenali.');
    }

    $pageDictionary = get_bukti_surat_pdf_object($template, 3);
    if (preg_match('/\/Contents\s+(\d+)\s+0\s+R\b/', $pageDictionary, $contentsMatch) !== 1) {
        throw new RuntimeException('Struktur halaman template PDF tanda terima tidak dikenali.');
    }

    $fontResourceContainer = 'page';
    $fontResourceObjectNumber = null;
    if (preg_match('/\/Resources\s+(\d+)\s+0\s+R\b/', $pageDictionary, $resourcesMatch) === 1) {
        $resourcesDictionary = get_bukti_surat_pdf_object($template, (int) $resourcesMatch[1]);
        if (preg_match('/\/Font\s+(\d+)\s+0\s+R\b/', $resourcesDictionary, $fontResourcesMatch) === 1) {
            $fontResources = get_bukti_surat_pdf_object($template, (int) $fontResourcesMatch[1]);
            $fontResourceContainer = 'font';
            $fontResourceObjectNumber = (int) $fontResourcesMatch[1];
        } elseif (preg_match('/\/Font\s*<</', $resourcesDictionary) === 1) {
            $fontResources = $resourcesDictionary;
            $fontResourceContainer = 'resources';
            $fontResourceObjectNumber = (int) $resourcesMatch[1];
        } else {
            throw new RuntimeException('Font halaman template PDF tanda terima tidak dapat disiapkan.');
        }
    } elseif (
        preg_match('/\/Resources\s*<</', $pageDictionary) === 1
        && preg_match('/\/Font\s*<</', $pageDictionary) === 1
    ) {
        $fontResources = $pageDictionary;
    } else {
        throw new RuntimeException('Font halaman template PDF tanda terima tidak dapat disiapkan.');
    }

    if ($fontResourceContainer === 'font') {
        $fontResources = preg_replace('/>>\s*$/', '/TKA 270 0 R>>', $fontResources, 1, $fontResourceCount);
    } else {
        $fontResources = preg_replace('/(\/Font\s*<<)/', '$1/TKA 270 0 R', $fontResources, 1, $fontResourceCount);
    }
    if (!is_string($fontResources) || $fontResourceCount !== 1) {
        throw new RuntimeException('Font halaman template PDF tanda terima tidak dapat disiapkan.');
    }
    $additionalObjects = [];
    if ($fontResourceContainer !== 'page') {
        $additionalObjects[] = $fontResourceObjectNumber . " 0 obj\n" . $fontResources . "\nendobj\n";
    } else {
        $pageDictionary = $fontResources;
    }

    $font = tka_pdf_load_bold_font();
    $unicodeByGlyph = [];
    $overlay = '';
    $rowBaselines = [223.45, 203.13, 182.53, 162.13];
    foreach (array_values([$ticketNumber, $receivedAt, $companyName, $jenisPengajuan]) as $index => $value) {
        $lines = tka_pdf_wrap_text(mb_strtoupper(trim($value), 'UTF-8'), $font, 370, 12);
        foreach ($lines as $lineIndex => $line) {
            $overlay .= tka_pdf_text_command($line, 282.95, $rowBaselines[$index] - ($lineIndex * 14), $font, $unicodeByGlyph, false, 12);
        }
    }

    $pageDictionary = preg_replace(
        '/\/Contents\s+' . preg_quote($contentsMatch[1], '/') . '\s+0\s+R\b/',
        '/Contents [' . $contentsMatch[1] . ' 0 R 269 0 R]',
        $pageDictionary,
        1
    );
    if (!is_string($pageDictionary)) {
        throw new RuntimeException('Halaman template PDF tanda terima tidak dapat disiapkan.');
    }

    return tka_pdf_append_objects(
        $template . "\n",
        $xrefMatch[1],
        $pageDictionary,
        $overlay,
        tka_pdf_font_objects($font, $unicodeByGlyph),
        $additionalObjects
    );
}

$documentId = trim((string) ($_GET['id'] ?? ''));
$applicationType = trim((string) ($_GET['type'] ?? ''));
if ($documentId === '' || !in_array($applicationType, ['EPO', 'Pencatatan Kunjungan WNA', 'Program Partners/Kerjasama'], true)) {
    http_response_code(400);
    exit('Parameter cetak tanda terima tidak valid.');
}

$query = db()->prepare(
    'SELECT d.id, d.type, d.user_id, d.created_at, u.name, u.perusahaan, u.alamat_perusahaan
     FROM documents d
     INNER JOIN users u ON u.id = d.user_id
     WHERE d.id = ? AND d.type = ?'
);
$query->execute([$documentId, $applicationType]);
$document = $query->fetch();
if (!$document) {
    http_response_code(404);
    exit('Dokumen tidak ditemukan.');
}

$companyName = trim((string) ($document['perusahaan'] ?? ''));
if ($companyName === '') {
    $companyName = trim((string) ($document['name'] ?? ''));
}

$receiptDetails = get_bukti_surat_details((string) $document['id']);
$jenisPengajuan = match ($applicationType) {
    'EPO' => 'EXIT PERMIT ONLY (EPO)',
    'Pencatatan Kunjungan WNA' => 'PENCATATAN KUNJUNGAN WNA',
    'Program Partners/Kerjasama' => 'PROGRAM PARTNERS/KERJASAMA',
    default => mb_strtoupper($applicationType, 'UTF-8'),
};

try {
    $pdf = generate_bukti_surat_pdf($receiptDetails['ticket'], $receiptDetails['received_at'], $companyName, $jenisPengajuan);
} catch (RuntimeException $exception) {
    error_log('Cetak tanda terima gagal: ' . $exception->getMessage());
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Tanda terima tidak dapat dibuat. Periksa template PDF dan font Arial.');
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="bukti_surat.pdf"');
header('Content-Length: ' . strlen($pdf));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
echo $pdf;
