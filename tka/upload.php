<?php
require __DIR__ . '/includes/app.php';
$user = current_user();
if (
    !$user
    || ($user['role'] ?? '') !== 'user'
    || ($user['account_status'] ?? 'active') !== 'active'
) {
    http_response_code(404);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}
verify_csrf();
$file = $_FILES['document'] ?? null;
$type = trim($_POST['type'] ?? 'Dokumen pendukung');

if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
    flash('error', 'Berkas belum berhasil diunggah.');
    redirect('index.php');
}
if (!is_valid_pdf_upload($file)) {
    flash('error', 'Berkas harus berupa PDF yang valid, tanpa ekstensi tambahan, dan maksimal 5 MB.');
    redirect('index.php');
}

$storedName = bin2hex(random_bytes(12)) . '.pdf';
if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $storedName)) {
    flash('error', 'Berkas tidak dapat disimpan.');
    redirect('index.php');
}

try {
    $insert = db()->prepare('INSERT INTO documents (id, user_id, user_name, name, stored_name, type, format, size, status, admin_note, reviewed_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $insert->execute([
        'doc-' . bin2hex(random_bytes(6)),
        $user['id'],
        $user['name'],
        basename($file['name']),
        $storedName,
        $type,
        'PDF',
        $file['size'],
        'Sedang Ditinjau',
        null,
        null,
        date('Y-m-d H:i:s'),
    ]);
} catch (PDOException $exception) {
    error_log('Dokumen gagal dicatat: ' . $exception->getMessage());
    $storedPath = UPLOAD_DIR . '/' . $storedName;
    if (is_file($storedPath) && !unlink($storedPath)) {
        error_log('Berkas dokumen gagal dihapus setelah penyimpanan metadata gagal: ' . $storedName);
    }
    flash('error', 'Dokumen gagal dikirim karena terjadi kendala. Silakan coba kembali atau hubungi administrator.');
    redirect('index.php');
}
flash('success', 'Dokumen berhasil dikirim dan berstatus Sedang Ditinjau.');
redirect('index.php');
