<?php
declare(strict_types=1);

require __DIR__ . '/includes/app.php';

$user = current_user();
if (!$user || ($user['role'] ?? '') !== 'user' || ($user['account_status'] ?? 'active') !== 'active') {
    header('Location: index.php');
    exit;
}

$purposes = ['Berlibur', 'Penelitian', 'Kunjungan Keluarga', 'Mahasiswa Asing', 'Bekerja', 'Dinas Kenegaraan', 'Lainnya'];
$fields = [
    'tujuan_kunjungan' => '',
    'tujuan_kunjungan_lainnya' => '',
    'tanggal_mulai' => '',
    'tanggal_selesai' => '',
];
$error = null;
$success = take_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $submitted = $_POST['fields'] ?? [];
    if (is_array($submitted)) {
        foreach ($fields as $key => $_default) {
            $value = $submitted[$key] ?? '';
            $fields[$key] = is_string($value) ? trim($value) : '';
        }
    }

    if (!in_array($fields['tujuan_kunjungan'], $purposes, true)) {
        $error = 'Pilih tujuan kunjungan yang tersedia.';
    } elseif ($fields['tujuan_kunjungan'] === 'Lainnya' && $fields['tujuan_kunjungan_lainnya'] === '') {
        $error = 'Tuliskan tujuan kunjungan lainnya.';
    } else {
        foreach (['tanggal_mulai' => 'Tanggal mulai', 'tanggal_selesai' => 'Tanggal selesai'] as $key => $label) {
            $date = DateTime::createFromFormat('!Y-m-d', $fields[$key]);
            if (!$date || $date->format('Y-m-d') !== $fields[$key]) {
                $error = $label . ' wajib diisi dengan tanggal yang valid.';
                break;
            }
        }
        if (!$error && $fields['tanggal_selesai'] < $fields['tanggal_mulai']) {
            $error = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
        }
    }

    $document = $_FILES['dokumen_pendukung'] ?? null;
    if (!$error && (!$document || $document['error'] !== UPLOAD_ERR_OK)) {
        $error = 'Unggah dokumen pendukung dalam format PDF, JPG, atau PNG.';
    }
    if (!$error && $document) {
        $isPdf = preg_match('/\.pdf$/i', (string) ($document['name'] ?? '')) === 1;
        if ($isPdf) {
            if (!is_valid_pdf_upload($document)) {
                $error = 'Dokumen pendukung harus berupa PDF valid tanpa ekstensi tambahan dan maksimal 5 MB.';
            }
        } elseif (!is_valid_tka_photo_upload($document)) {
            $error = 'Dokumen pendukung harus berupa JPG/PNG valid atau PDF valid, maksimal 5 MB.';
        }
    }

    if (!$error && $document) {
        try {
            $fieldsJson = json_encode($fields, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $error = 'Data formulir tidak dapat diproses. Periksa kembali isian Anda.';
        }
    }

    if (!$error && $document) {
        $pdo = db();
        $extension = strtolower(pathinfo((string) ($document['name'] ?? ''), PATHINFO_EXTENSION));
        $storedName = bin2hex(random_bytes(12)) . ($extension === 'png' ? '.png' : ($extension === 'jpg' || $extension === 'jpeg' ? '.jpg' : '.pdf'));
        $targetPath = UPLOAD_DIR . '/' . $storedName;
        if (!move_uploaded_file($document['tmp_name'], $targetPath)) {
            $error = 'Berkas dokumen pendukung tidak dapat disimpan. Silakan coba kembali.';
        } else {
            $documentId = 'doc-' . bin2hex(random_bytes(6));
            $applicationId = 'tka-' . bin2hex(random_bytes(6));
            $createdAt = date('Y-m-d H:i:s');
            $format = strtoupper($extension === '' ? 'PDF' : ($extension === 'png' ? 'PNG' : ($extension === 'jpg' || $extension === 'jpeg' ? 'JPG' : 'PDF')));
            try {
                $pdo->beginTransaction();
                $insertDocument = $pdo->prepare('INSERT INTO documents (id, user_id, user_name, name, stored_name, type, format, size, status, admin_note, reviewed_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $insertDocument->execute([
                    $documentId,
                    $user['id'],
                    $user['name'],
                    basename($document['name']),
                    $storedName,
                    'Pencatatan Kunjungan WNA',
                    $format,
                    $document['size'],
                    'Sedang Ditinjau',
                    null,
                    null,
                    $createdAt,
                ]);
                $insertApplication = $pdo->prepare('INSERT INTO tka_applications (id, user_id, document_id, fields_json, created_at) VALUES (?, ?, ?, ?, ?)');
                $insertApplication->execute([$applicationId, $user['id'], $documentId, $fieldsJson, $createdAt]);
                $pdo->commit();
                flash('success', 'Laporan kunjungan berhasil dikirim dan menunggu peninjauan.');
                header('Location: kunjungan.php');
                exit;
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                unlink($targetPath);
                error_log('Laporan akomodasi TKA gagal disimpan: ' . $exception->getMessage());
                $error = 'Laporan belum dapat disimpan. Silakan coba kembali atau hubungi administrator.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pencatatan Kunjungan WNA | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="assets/img/logo_bakesbangpol_2026.png">
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/user.css">
    <link rel="stylesheet" href="assets/user-contrast.css">
    <link rel="stylesheet" href="assets/modern.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .brand-logo{width:38px;height:38px;object-fit:contain;border-radius:50%;background:#fff;padding:2px}.accommodation-form-page{max-width:900px;margin:auto;padding:36px 24px 70px}.accommodation-form-head{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;margin-bottom:24px}.accommodation-form-head h1{color:#0b376d}.accommodation-form-head a{color:#1559a6;font-size:12px;font-weight:800}.accommodation-form-card{padding:28px;background:#fff;border:1px solid #d5e2f0;border-radius:10px;box-shadow:0 12px 28px rgba(25,69,112,.06)}.accommodation-form-card label{margin:0}.accommodation-form-fields{display:grid;gap:20px}.accommodation-form-card textarea{min-height:95px;resize:vertical;border:1px solid #d6e0da;border-radius:3px;background:#fff;color:#15304d;font:14px Manrope,sans-serif;padding:13px 14px}.accommodation-file{padding:20px;border:1px solid #d5e2f0;background:#f5f9fe;border-radius:8px}.accommodation-file h2{color:#0b376d}.accommodation-file p{font-size:12px;line-height:1.6}.stay-dates{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.modern-date-field{background-image:linear-gradient(135deg,#f8fbff,#edf5ff);background-size:20px 20px;background-position:calc(100% - 12px) center;background-repeat:no-repeat;cursor:pointer}.flatpickr-calendar{width:320px!important;max-width:calc(100vw - 24px)!important}.flatpickr-months,.flatpickr-months .flatpickr-month{height:40px!important;overflow:visible!important}.flatpickr-current-month{top:0!important;left:12.5%!important;width:75%!important;height:40px!important;padding:0!important;display:block!important;text-align:center!important;white-space:nowrap!important;line-height:40px!important;font-size:16px!important}.flatpickr-current-month .cur-month{display:inline-block!important;width:auto!important;margin:0 4px 0 0!important;padding:0!important;vertical-align:middle!important;white-space:nowrap!important;line-height:26px!important;font-size:16px!important;font-weight:700}.flatpickr-current-month .numInputWrapper{display:inline-block!important;width:4.5em!important;height:26px!important;vertical-align:middle!important;line-height:26px!important}.flatpickr-current-month input.cur-year{display:inline-block!important;box-sizing:border-box!important;width:100%!important;min-height:0!important;height:26px!important;margin:0!important;padding:0!important;border:0!important;border-radius:0!important;background:transparent!important;vertical-align:middle!important;line-height:26px!important;text-align:left!important;font:inherit!important}.flatpickr-months .flatpickr-prev-month,.flatpickr-months .flatpickr-next-month{height:40px!important;padding:10px 8px!important}.accommodation-form-actions{display:flex;align-items:center;justify-content:space-between;gap:18px;margin-top:24px}.accommodation-form-actions .button{min-width:220px}.accommodation-note{font-size:11px;color:#718079;line-height:1.6}@media(max-width:640px){.accommodation-form-page{padding:25px 15px 45px}.accommodation-form-head{display:block}.accommodation-form-head a{display:inline-block;margin-top:10px}.accommodation-form-card{padding:20px}.stay-dates{grid-template-columns:1fr}.accommodation-form-actions{align-items:stretch;flex-direction:column}.accommodation-form-actions .button{width:100%}.flatpickr-calendar{width:100%!important;max-width:100%!important}}
    </style>
    <link rel="stylesheet" href="assets/ui-refresh.css">
    <link rel="stylesheet" href="assets/submission-summary.css">
</head>
<body class="site-shell user-portal">
<header class="topbar">
    <a class="brand" href="index.php"><img class="brand-logo" src="assets/img/logo_bakesbangpol_2026.png" alt="Logo Bakesbangpol"><span><strong>BAKESBANGPOL</strong><small>Layanan Pencatatan TKA</small></span></a>
    <div class="topbar-user"><span><?= e($user['name']) ?></span><a class="logout-link" href="index.php">Kembali</a></div>
</header>
<main class="accommodation-form-page">
    <div class="accommodation-form-head"><div><p class="eyebrow">Layanan TKA · Penyedia akomodasi</p><h1>Pencatatan Kunjungan WNA</h1><p class="muted">Laporkan kunjungan warga negara asing yang menginap di akomodasi Anda.</p></div><a href="index.php">← Kembali ke dashboard</a></div>
    <?php if ($success): ?><div class="alert <?= e($success['type']) ?>"><?= e($success['message']) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="accommodation-form-card">
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="accommodation-form-fields">
            <section class="accommodation-file">
                <h2>Upload Dokumen Pendukung / Passpor / ITAS / Lainnya</h2>
                <p>Unggah dokumen pendukung yang relevan dalam format PDF, JPG, atau PNG. Maksimal 5 MB.</p>
                <input type="file" name="dokumen_pendukung" accept=".pdf,application/pdf,.jpg,.jpeg,.png,image/jpeg,image/png" required>
            </section>
            <label>Tujuan kunjungan ke Kabupaten Bogor
                <select name="fields[tujuan_kunjungan]" id="tujuanKunjungan" required>
                    <option value="">Pilih tujuan kunjungan</option>
                    <?php foreach ($purposes as $purpose): ?>
                        <option value="<?= e($purpose) ?>" <?= $fields['tujuan_kunjungan'] === $purpose ? 'selected' : '' ?>><?= e($purpose) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label id="tujuanLainnyaLabel" <?= $fields['tujuan_kunjungan'] === 'Lainnya' ? '' : 'hidden' ?>>Tuliskan tujuan kunjungan
                <input type="text" name="fields[tujuan_kunjungan_lainnya]" id="tujuanKunjunganLainnya" value="<?= e($fields['tujuan_kunjungan_lainnya']) ?>" <?= $fields['tujuan_kunjungan'] === 'Lainnya' ? 'required' : 'disabled' ?>>
            </label>
            <div><strong>Berapa lama tinggal di Akomodasi Tersebut</strong>
                <div class="stay-dates"><label>Tanggal Checkin<input type="text" class="modern-date-field" name="fields[tanggal_mulai]" value="<?= e($fields['tanggal_mulai']) ?>" placeholder="Pilih tanggal" required></label><label>Tanggal Checkout<input type="text" class="modern-date-field" name="fields[tanggal_selesai]" value="<?= e($fields['tanggal_selesai']) ?>" placeholder="Pilih tanggal" required></label></div>
            </div>
        </div>
        <div class="accommodation-form-actions"><span class="accommodation-note">Pastikan data sesuai dokumen perjalanan dan catatan akomodasi.</span><button class="button button-primary" type="submit">Kirim laporan <span>→</span></button></div>
    </form>
    <div class="submit-confirm-overlay" id="submit-confirm-modal" aria-hidden="true">
        <div class="submit-confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="submit-confirm-title">
            <header class="submission-summary-header">
                <span class="submission-summary-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 4h8l4 4v12H4V4h4Z"/><path d="M14 4v5h5M8 14l2.5 2.5L16 11"/></svg>
                </span>
                <div class="submission-summary-heading">
                    <h3 id="submit-confirm-title">Ringkasan Pengajuan</h3>
                    <p>Periksa kembali rincian data Anda sebelum dikirim ke Bakesbangpol</p>
                </div>
                <button type="button" class="submission-summary-close" data-summary-close aria-label="Tutup ringkasan">×</button>
            </header>
            <dl class="submission-summary-list" aria-live="polite"></dl>
            <div class="submit-confirm-actions">
                <button type="button" class="button button-secondary" id="submit-confirm-cancel">Periksa Kembali</button>
                <button type="button" class="button button-primary" id="submit-confirm-accept">Kirim Sekarang</button>
            </div>
        </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
<script>
flatpickr.localize(flatpickr.l10ns.id);
    const purposeSelect = document.getElementById('tujuanKunjungan');
    const otherPurposeLabel = document.getElementById('tujuanLainnyaLabel');
    const otherPurposeInput = document.getElementById('tujuanKunjunganLainnya');
    purposeSelect.addEventListener('change', () => {
        const isOther = purposeSelect.value === 'Lainnya';
        otherPurposeLabel.hidden = !isOther;
        otherPurposeInput.disabled = !isOther;
        otherPurposeInput.required = isOther;
    });
    flatpickr('.modern-date-field', {
        dateFormat: 'Y-m-d',
        altInput: true,
        altFormat: 'd-m-Y',
        allowInput: false,
        monthSelectorType: 'static',
        showMonths: 1,
        enableTime: false,
        locale: 'id',
        disableMobile: true
    });
</script>
<script src="assets/submission-summary.js"></script>
</body>
</html>
