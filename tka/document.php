<?php
require __DIR__ . '/includes/app.php';

$user = current_user();
$id = trim($_GET['id'] ?? '');
$photoRequest = isset($_GET['photo']);
$query = db()->prepare('SELECT * FROM documents WHERE id = ?');
$query->execute([$id]);
$document = $query->fetch();

if (
    !$document
    || !$user
    || (($user['role'] ?? '') === 'user' && ($user['account_status'] ?? 'active') !== 'active')
    || (($user['role'] ?? '') !== 'super_admin' && (($user['role'] ?? '') !== 'user' || $document['user_id'] !== $user['id']))
) {
    http_response_code(404);
    exit('Dokumen tidak ditemukan.');
}

if ($photoRequest) {
    $application = db()->prepare('SELECT fields_json FROM tka_applications WHERE document_id = ?');
    $application->execute([$document['id']]);
    $applicationData = $application->fetch();
    $fields = is_array($applicationData) && !empty($applicationData['fields_json']) ? json_decode($applicationData['fields_json'], true) : [];
    $photoInfo = is_array($fields['_foto_tka'] ?? null) ? $fields['_foto_tka'] : null;
    $storedName = is_array($photoInfo) ? trim((string) ($photoInfo['stored_name'] ?? '')) : '';
    if ($storedName === '') {
        http_response_code(404);
        exit('Foto TKA tidak ditemukan.');
    }

    $path = TKA_PHOTO_DIR . '/' . basename($storedName);
    if (!is_file($path)) {
        http_response_code(404);
        exit('File foto TKA tidak ditemukan.');
    }

    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $mime = $extension === 'png' ? 'image/png' : 'image/jpeg';
    $originalName = trim((string) ($photoInfo['original_name'] ?? 'foto-tka.jpg')) ?: 'foto-tka.jpg';
    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($path));
    $download = isset($_GET['download']);
    header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . rawurlencode(basename($originalName)) . '"');
    readfile($path);
    exit;
}

$path = UPLOAD_DIR . '/' . basename($document['stored_name']);
if (!is_file($path)) {
    http_response_code(404);
    exit('File dokumen tidak ditemukan.');
}

$mimeTypes = ['PDF' => 'application/pdf', 'JPG' => 'image/jpeg', 'PNG' => 'image/png'];
$mime = $mimeTypes[$document['format']] ?? 'application/octet-stream';
header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($path));
$download = isset($_GET['download']);
header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . rawurlencode(basename($document['name'])) . '"');
readfile($path);
exit;
