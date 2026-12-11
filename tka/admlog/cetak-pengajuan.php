<?php
declare(strict_types=1);

require __DIR__ . '/../includes/app.php';
require __DIR__ . '/../includes/tka-pdf-template.php';

$admin = current_user();
if (!$admin || ($admin['role'] ?? '') !== 'super_admin') {
    header('Location: index.php');
    exit;
}

$documentId = $_GET['id'] ?? '';
if (!is_string($documentId)) {
    http_response_code(400);
    exit('ID pengajuan tidak valid.');
}

$format = strtolower(trim((string) ($_GET['format'] ?? 'pdf')));
if (!in_array($format, ['pdf', 'docx'], true)) {
    $format = 'pdf';
}

$query = db()->prepare(
    'SELECT d.id, d.type, d.user_id, d.created_at, u.perusahaan, u.alamat_perusahaan
     FROM documents d
     INNER JOIN users u ON u.id = d.user_id
     WHERE d.id = ? AND d.type IN (?, ?)'
);
$query->execute([trim($documentId), 'Pencatatan Baru', 'Perpanjangan']);
$document = $query->fetch();
$fields = $document ? tka_application_for_document($document['id']) : null;
if (!$document || !is_array($fields)) {
    http_response_code(404);
    exit('Data pengajuan TKA tidak ditemukan.');
}

$fields['sponsor'] = trim((string) ($fields['sponsor'] ?? '')) ?: trim((string) ($document['perusahaan'] ?? ''));
$fields['alamat_pt'] = trim((string) ($fields['alamat_pt'] ?? '')) ?: trim((string) ($document['alamat_perusahaan'] ?? ''));
unset($fields['_surat_pencatatan_lama']);
$company = $fields['sponsor'];
$recordDate = isset($document['created_at']) && is_string($document['created_at'])
    ? $document['created_at']
    : date('Y-m-d');

try {
    if ($format === 'docx') {
        $docxFields = $fields;
        unset($docxFields['_foto_tka']);
        $content = generate_tka_application_docx(
            $docxFields,
            $company,
            (string) $document['type'],
            $recordDate
        );
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="Data-TKA-' . $document['id'] . '.docx"');
        header('Content-Length: ' . strlen($content));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        echo $content;
        exit;
    }

    $content = generate_tka_application_pdf(
        $fields,
        $company,
        (string) $document['type'],
        $recordDate
    );
} catch (RuntimeException $exception) {
    error_log('Ekspor dokumen TKA gagal: ' . $exception->getMessage());
    http_response_code(422);
    exit(e($exception->getMessage()));
}

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="Data-TKA-' . $document['id'] . '.pdf"');
header('Content-Length: ' . strlen($content));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
echo $content;
