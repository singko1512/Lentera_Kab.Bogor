<?php
ob_start();
require __DIR__ . '/../includes/app.php';

if (isset($_GET['logout'])) {
    session_destroy();
    redirect('index.php');
}

require_admin();
$statuses = ['Perlu Diperbaiki', 'Sedang Ditinjau', 'Sedang di Proses', 'Dokumen sudah selesai'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = trim($_POST['id'] ?? '');
    $status = trim($_POST['status'] ?? '');
    $note = trim($_POST['admin_note'] ?? '');
    if (!in_array($status, $statuses, true)) {
        flash('error', 'Status dokumen tidak valid.');
    } elseif (
        $status === 'Dokumen sudah selesai'
        && (
            !is_valid_pdf_upload($_FILES['completion_document'] ?? null)
            || strlen((string) ($_FILES['completion_document']['name'] ?? '')) > 255
        )
    ) {
        flash('error', 'Untuk menyelesaikan dokumen, wajib unggah PDF. File harus PDF valid dan maksimal 5 MB.');
    } else {
        $find = db()->prepare('SELECT completion_document_stored_name FROM documents WHERE id = ?');
        $find->execute([$id]);
        $document = $find->fetch();
        if (!$document) {
            flash('error', 'Dokumen tidak ditemukan.');
        } else {
            $newStoredName = null;
            $newOriginalName = null;
            $newSize = null;
            if ($status === 'Dokumen sudah selesai') {
                $completionFile = $_FILES['completion_document'];
                $newStoredName = bin2hex(random_bytes(16)) . '.pdf';
                $newOriginalName = basename($completionFile['name']);
                $newSize = $completionFile['size'];
                if (!move_uploaded_file($completionFile['tmp_name'], UPLOAD_DIR . '/' . $newStoredName)) {
                    flash('error', 'PDF surat selesai tidak dapat disimpan. Silakan coba lagi.');
                    redirect('dokumen.php');
                }
            }

            if ($newStoredName !== null) {
                $update = db()->prepare('UPDATE documents SET status = ?, admin_note = ?, reviewed_at = ?, completion_document_name = ?, completion_document_stored_name = ?, completion_document_size = ? WHERE id = ?');
                $update->execute([$status, $note !== '' ? $note : null, date('Y-m-d H:i:s'), $newOriginalName, $newStoredName, $newSize, $id]);
                $oldStoredName = (string) ($document['completion_document_stored_name'] ?? '');
                if ($oldStoredName !== '') {
                    $oldPath = UPLOAD_DIR . '/' . basename($oldStoredName);
                    if (is_file($oldPath)) {
                        unlink($oldPath);
                    }
                }
            } else {
                $update = db()->prepare('UPDATE documents SET status = ?, admin_note = ?, reviewed_at = ? WHERE id = ?');
                $update->execute([$status, $note !== '' ? $note : null, date('Y-m-d H:i:s'), $id]);
            }
            flash('success', 'Status, catatan, dan dokumen selesai berhasil disimpan. User akan melihat pembaruan saat login.');
        }
    }
    redirect('dokumen.php');
}

$documents = db()->query(
    'SELECT d.*, u.name AS account_name, u.perusahaan AS company_name
     FROM documents d
     LEFT JOIN users u ON u.id = d.user_id
     ORDER BY d.created_at DESC'
)->fetchAll();
$flash = take_flash();
function document_status_class(string $status): string
{
    return match ($status) {
        'Perlu Diperbaiki' => 'status-repair',
        'Sedang di Proses' => 'status-process',
        'Dokumen sudah selesai' => 'status-done',
        default => 'status-review',
    };
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dokumen User | <?= APP_NAME ?></title>
    <link rel="icon" type="image/png" href="../assets/img/logo_bakesbangpol_2026.png">
    <link rel="stylesheet" href="../assets/style.css">
    <link rel="stylesheet" href="../assets/admin.css">
    <link rel="stylesheet" href="../assets/modern.css">
    <style>
        .document-admin-wrap{width:min(100%,1240px);margin:0 auto;padding:30px 28px 48px}
        .document-admin-head{display:flex;align-items:flex-end;justify-content:space-between;gap:20px;margin-bottom:22px}
        .document-admin-head h1{margin-bottom:6px;color:#0b376d}
        .document-admin-head .eyebrow{color:#1559a6}
        .document-admin-card{padding:20px;background:#fff;border:1px solid #d5e2f0;border-radius:12px;box-shadow:0 12px 28px rgba(25,69,112,.07)}
        .document-item{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(160px,.7fr) minmax(0,1fr);gap:16px;align-items:start;padding:22px 0;border-bottom:1px solid #d5e2f0}
        .document-item:first-of-type{padding-top:4px}
        .document-item:last-child{border-bottom:0;padding-bottom:4px}
        .document-name,.document-owner,.document-item>div{min-width:0}
        .document-name strong,.document-name small,.document-owner strong,.document-owner small{display:block;overflow-wrap:anywhere}
        .document-name small,.document-owner small{margin-top:5px;color:#718079}
        .document-owner{font-size:13px;font-weight:700;color:#15304d}
        .document-actions{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}
        .document-actions a{display:inline-flex;align-items:center;padding:8px 10px;border:1px solid #dfebf7;border-radius:8px;background:#f2f7fd;color:#1559a6;font-size:12px;font-weight:700;text-decoration:none}
        .document-actions a:hover{background:#e3f0ff}
        .document-status{display:inline-block;padding:7px 11px;border-radius:999px;font-size:11px;font-weight:800}
        .status-review{background:#fff1d6;color:#8b5a16}
        .status-repair{background:#ffe2df;color:#a13d35}
        .status-process{background:#dcecff;color:#1559a6}
        .status-done{background:#dff4e7;color:#247346}
        .document-review-form{grid-column:1/-1;display:grid;grid-template-columns:minmax(180px,.65fr) minmax(0,1.35fr);gap:14px;padding:18px;border:1px solid #e4ebf3;border-radius:12px;background:#f8fbff}
        .document-review-form label{display:block;min-width:0;margin:0;color:#15304d;font-size:12px;font-weight:700}
        .document-review-form select,.document-review-form textarea,.completion-document-field input[type=file]{box-sizing:border-box;width:100%;max-width:100%;margin-top:7px}
        .document-review-form textarea{min-height:92px;resize:vertical}
        .document-review-form button{grid-column:1/-1;justify-self:start;border:0}
        .completion-document-field{grid-column:1/-1;min-width:0;padding:14px;background:#f2f7fc;border:1px solid #d5e2f0;border-radius:8px}
        .completion-document-field small{display:block;margin-top:8px;color:#64748b;font-weight:400;line-height:1.5}
        .back-admin{color:#1559a6;font-size:12px;font-weight:800}
        @media(max-width:760px){.document-admin-wrap{padding:24px 16px 38px}.document-item{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}.document-item>div:nth-child(3){grid-column:1/-1}.document-review-form{grid-template-columns:minmax(0,1fr)}.document-review-form button,.completion-document-field{grid-column:1}}
        @media(max-width:520px){.document-admin-head{display:block}.document-admin-head .back-admin{display:inline-block;margin-top:10px}.document-admin-card{padding:16px}.document-item{grid-template-columns:minmax(0,1fr);gap:12px}.document-item>div:nth-child(3),.document-review-form{grid-column:1}.document-review-form{padding:14px}.document-review-form button{width:100%}}
    </style>
    <link rel="stylesheet" href="../assets/ui-refresh.css">
</head>
<body class="admin-shell">
<header class="topbar">
    <a class="brand" href="index.php"><span class="brand-symbol">B</span><span><strong>BAKESBANGPOL</strong><small>Ruang Kendali</small></span></a>
    <nav class="admin-nav" aria-label="Navigasi admin">
        <a href="dokumen.php" aria-current="page">Dokumen</a>
        <a href="rekapitulasi.php">Rekapitulasi</a>
    </nav>
    <div class="topbar-user"><span class="avatar admin-avatar">SA</span><span>Super Admin</span><a href="index.php?logout=1" class="logout-link">Keluar</a></div>
</header>
<main class="document-admin-wrap">
    <div class="document-admin-head"><div><p class="eyebrow">Pusat dokumen</p><h1>Dokumen user</h1><p class="muted">Lihat, download, dan kirim status serta catatan kepada user.</p></div><a class="back-admin" href="index.php">Kembali ke dashboard</a></div>
    <?php if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <section class="document-admin-card">
        <?php if (!$documents): ?><p class="muted">Belum ada dokumen yang diunggah user.</p><?php endif; ?>
        <?php foreach ($documents as $document): ?>
            <?php $applicationFields = in_array($document['type'], ['Pencatatan Baru', 'Perpanjangan', 'Pencatatan Lainnya', 'Pencatatan Kunjungan WNA', 'EPO', 'Program Partners/Kerjasama'], true) ? tka_application_for_document($document['id']) : null; ?>
            <?php $accountName = trim((string) ($document['account_name'] ?? '')) ?: trim((string) $document['user_name']); ?>
            <article class="document-item">
                <div class="document-name"><strong><?= e($document['name']) ?></strong><small><?= e($document['type']) ?> · <?= e(format_size((int) $document['size'])) ?> · <?= e(format_date($document['created_at'])) ?></small><div class="document-actions"><a href="../document.php?id=<?= urlencode($document['id']) ?>" target="_blank" rel="noopener">Lihat</a><a href="../document.php?id=<?= urlencode($document['id']) ?>&download=1">Download</a><?php if ($applicationFields && is_array($applicationFields['_foto_tka'] ?? null) && !empty($applicationFields['_foto_tka']['stored_name'])): ?><a href="../document.php?id=<?= urlencode($document['id']) ?>&photo=1" target="_blank" rel="noopener">Lihat Foto TKA</a><a href="../document.php?id=<?= urlencode($document['id']) ?>&photo=1&download=1">Download Foto TKA</a><?php endif; ?><?php if ($applicationFields): ?><a href="form-pencatatan.php?id=<?= urlencode($document['id']) ?>&type=<?= urlencode($document['type']) ?>">Data formulir</a><?php endif; ?><?php if (in_array($document['type'], ['Pencatatan Baru', 'Perpanjangan'], true)): ?><a href="cetak-pengajuan.php?id=<?= urlencode($document['id']) ?>&format=pdf" target="_blank" rel="noopener">Cetak PDF TKA</a><?php endif; ?><?php if ($document['status'] === 'Dokumen sudah selesai' && !empty($document['completion_document_stored_name'])): ?><a href="dokumen-selesai.php?id=<?= urlencode($document['id']) ?>">Unduh surat selesai</a><?php endif; ?></div></div>
                <div class="document-owner"><strong><?= e($accountName !== '' ? $accountName : 'Nama pemohon tidak tersedia') ?></strong><?php if (!empty($document['company_name'])): ?><small><?= e($document['company_name']) ?></small><?php endif; ?></div>
                <div><span class="document-status <?= e(document_status_class($document['status'])) ?>"><?= e($document['status']) ?></span><?php if (!empty($document['admin_note'])): ?><p class="muted">Catatan: <?= e($document['admin_note']) ?></p><?php endif; ?></div>
                <form method="post" class="document-review-form" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= e($document['id']) ?>"><label>Status<select name="status" class="document-status-select"><?php foreach ($statuses as $status): ?><option value="<?= e($status) ?>" <?= $status === $document['status'] ? 'selected' : '' ?>><?= e($status) ?></option><?php endforeach; ?></select></label><label>Catatan untuk user<textarea name="admin_note" placeholder="Isi catatan jika perlu diperbaiki"><?= e($document['admin_note']) ?></textarea></label><label class="completion-document-field">PDF Surat Pencatatan Keberadaan Orang Asing / TKWNAP <input type="file" name="completion_document" accept=".pdf,application/pdf"><small>Wajib saat memilih “Dokumen sudah selesai”. Unggah surat dari Badan Kesatuan Bangsa dan Politik Kabupaten Bogor yang telah di-TTE Kepala Badan (PDF valid, maksimal 5 MB).</small></label><button class="button button-primary" type="submit">Simpan status</button></form>
            </article>
        <?php endforeach; ?>
    </section>
</main>
<script>
document.querySelectorAll('.document-review-form').forEach(function (form) {
    const status = form.querySelector('.document-status-select');
    const upload = form.querySelector('input[name="completion_document"]');
    const updateRequired = function () {
        upload.required = status.value === 'Dokumen sudah selesai';
    };
    status.addEventListener('change', updateRequired);
    updateRequired();
});
</script>
</body>
</html>
