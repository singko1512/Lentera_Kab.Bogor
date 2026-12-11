<?php
declare(strict_types=1);

require __DIR__ . '/../includes/app.php';
$admin = current_user();
if (!$admin || ($admin['role'] ?? '') !== 'super_admin') {
    header('Location: index.php');
    exit;
}

$documentId = trim($_GET['id'] ?? '');
$query = db()->prepare('SELECT a.fields_json FROM tka_applications a INNER JOIN documents d ON d.id = a.document_id WHERE a.document_id = ? AND d.type = ?');
$query->execute([$documentId, 'Perpanjangan']);
$fields = json_decode((string) $query->fetchColumn(), true);
$attachment = is_array($fields) ? ($fields['_surat_pencatatan_lama'] ?? null) : null;
if (!is_array($attachment) || empty($attachment['stored_name'])) {
    http_response_code(404);
    exit('Lampiran perpanjangan tidak ditemukan.');
}

$storedName = basename((string) $attachment['stored_name']);
$path = UPLOAD_DIR . '/' . $storedName;
if (!is_file($path)) {
    http_response_code(404);
    exit('File lampiran tidak ditemukan.');
}

$downloadName = basename((string) ($attachment['original_name'] ?? 'surat-pencatatan-lama.pdf'));
header('Content-Type: application/pdf');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . rawurlencode($downloadName) . '"');
readfile($path);
exit;
