<?php
declare(strict_types=1);

require __DIR__ . '/../includes/app.php';

$user = current_user();
if (!$user || !in_array($user['role'] ?? '', ['user', 'super_admin'], true)) {
    http_response_code(404);
    exit('Dokumen tidak ditemukan.');
}

$documentId = trim($_GET['id'] ?? '');
$query = db()->prepare('SELECT user_id, status, completion_document_name, completion_document_stored_name FROM documents WHERE id = ?');
$query->execute([$documentId]);
$document = $query->fetch();

if (
    !$document
    || $document['status'] !== 'Dokumen sudah selesai'
    || empty($document['completion_document_stored_name'])
    || (($user['role'] ?? '') === 'user' && ($user['account_status'] ?? 'active') !== 'active')
    || (($user['role'] ?? '') !== 'super_admin' && $document['user_id'] !== $user['id'])
) {
    http_response_code(404);
    exit('Dokumen selesai tidak ditemukan.');
}

$storedName = basename((string) $document['completion_document_stored_name']);
$path = UPLOAD_DIR . '/' . $storedName;
if (!is_file($path)) {
    http_response_code(404);
    exit('File dokumen selesai tidak ditemukan.');
}

$downloadName = basename((string) ($document['completion_document_name'] ?: 'surat-pencatatan-tkwnap.pdf'));
header('Content-Type: application/pdf');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($path));
header('Content-Disposition: attachment; filename="' . rawurlencode($downloadName) . '"');
readfile($path);
exit;
