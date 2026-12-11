<?php
declare(strict_types=1);

require __DIR__ . '/includes/app.php';

$user = current_user();
if (!$user || ($user['role'] ?? '') !== 'user' || ($user['account_status'] ?? 'active') !== 'active') {
    header('Location: index.php');
    exit;
}

$countryOptions = require __DIR__ . '/includes/countries.php';
$fields = [
    'nama_tka' => '',
    'warga_negara' => '',
    'no_passport' => '',
    'jabatan' => '',
    'nomor_epo_imigrasi' => '',
    'termination_date' => '',
    'must_leave_indonesia' => '',
    'nomor_surat_pencatatan' => '',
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
            if (!in_array($key, ['termination_date', 'must_leave_indonesia'], true)) {
                $fields[$key] = mb_strtoupper($fields[$key], 'UTF-8');
            }
        }
    }

    foreach (['nama_tka', 'warga_negara', 'no_passport', 'jabatan', 'nomor_epo_imigrasi', 'termination_date', 'must_leave_indonesia', 'nomor_surat_pencatatan'] as $field) {
        if (($fields[$field] ?? '') === '') {
            $error = 'Semua kolom formulir EPO wajib diisi.';
            break;
        }
    }

    if (!$error) {
        $dateKeys = ['termination_date' => 'Termination Date', 'must_leave_indonesia' => 'Must Leave Indonesia'];
        foreach ($dateKeys as $key => $label) {
            $date = DateTime::createFromFormat('!Y-m-d', $fields[$key]);
            if (!$date || $date->format('Y-m-d') !== $fields[$key]) {
                $error = 'Format tanggal pada ' . $label . ' tidak valid.';
                break;
            }
        }
    }

    if (!$error && !in_array(normalize_tka_country($fields['warga_negara']), $countryOptions, true)) {
        $error = 'Pilih Warga Negara dari daftar yang tersedia.';
    }

    $document = $_FILES['dokumen_pendukung'] ?? null;
    if (!$error && (!$document || $document['error'] !== UPLOAD_ERR_OK)) {
        $error = 'Unggah dokumen pendukung.';
    }

    if (!$error && $document) {
        $isPdf = preg_match('/\.pdf$/i', (string) ($document['name'] ?? '')) === 1;
        if ($isPdf) {
            if (!is_valid_pdf_upload($document)) {
                $error = 'Dokumen pendukung harus berupa PDF yang valid dan maksimal 5 MB.';
            }
        } elseif (!is_valid_tka_photo_upload($document)) {
            $error = 'Dokumen pendukung harus berupa JPG/PNG atau PDF yang valid, maksimal 5 MB.';
        }
    }

    if (!$error) {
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
            $error = 'Dokumen pendukung tidak dapat disimpan. Silakan coba kembali.';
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
                    'EPO',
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
                flash('success', 'Formulir EPO berhasil dikirim dan menunggu peninjauan.');
                header('Location: index.php');
                exit;
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                unlink($targetPath);
                error_log('Formulir EPO gagal disimpan: ' . $exception->getMessage());
                $error = 'Formulir EPO belum dapat disimpan. Silakan coba kembali atau hubungi administrator.';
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
    <title>Exit Permit Only (EPO) | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="assets/img/logo_bakesbangpol_2026.png">
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/user.css">
    <link rel="stylesheet" href="assets/user-contrast.css">
    <link rel="stylesheet" href="assets/modern.css">
    <link rel="stylesheet" href="assets/country-combobox.css">
    <style>
        .brand-logo{width:38px;height:38px;object-fit:contain;border-radius:50%;background:#fff;padding:2px}.epo-page{max-width:1100px;margin:auto;padding:36px 24px 70px}.epo-head{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;margin-bottom:24px}.epo-head h1{color:#0b376d}.epo-head a{color:#1559a6;font-size:12px;font-weight:800}.epo-card{padding:28px;background:#fff;border:1px solid #d5e2f0;border-radius:10px;box-shadow:0 12px 28px rgba(25,69,112,.06)}.epo-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px 20px}.epo-fields label{margin:0}.epo-fields .wide{grid-column:1/-1}.epo-fields input,.epo-fields select,.epo-fields textarea{width:100%;padding:12px 14px;border:1px solid #d6e0da;border-radius:10px;background:#fff;color:#15304d;font:14px Manrope,sans-serif;box-shadow:0 1px 2px rgba(16,24,40,.03);transition:border-color .2s ease,box-shadow .2s ease,transform .2s ease}.epo-fields input:focus,.epo-fields select:focus,.epo-fields textarea:focus{outline:none;border-color:#2c7be5;box-shadow:0 0 0 4px rgba(44,123,229,.12)}.epo-file{margin-top:18px;padding:20px;border:1px solid #d5e2f0;background:#f5f9fe;border-radius:8px}.epo-file h2{color:#0b376d}.epo-file p{font-size:12px;line-height:1.6}.epo-actions{display:flex;justify-content:space-between;align-items:center;gap:18px;margin-top:24px}.epo-actions .button{min-width:220px}.epo-note{font-size:11px;color:#718079;line-height:1.6}.modern-date-field{background-image:linear-gradient(135deg,#f8fbff,#edf5ff);background-size:20px 20px;background-position:calc(100% - 12px) center;background-repeat:no-repeat;cursor:pointer}.modern-date-field::-webkit-calendar-picker-indicator{filter:invert(0.5) sepia(1) saturate(2.5) hue-rotate(180deg) brightness(.9)}@media(max-width:640px){.epo-page{padding:25px 15px 45px}.epo-head{display:block}.epo-head a{display:inline-block;margin-top:10px}.epo-card{padding:20px}.epo-fields{grid-template-columns:1fr}.epo-actions{align-items:stretch;flex-direction:column}.epo-actions .button{width:100%}}
        .flatpickr-calendar{width:320px!important;max-width:calc(100vw - 24px)!important}.flatpickr-months,.flatpickr-months .flatpickr-month{height:40px!important;overflow:visible!important}.flatpickr-current-month{top:0!important;left:12.5%!important;width:75%!important;height:40px!important;padding:0!important;display:block!important;text-align:center!important;white-space:nowrap!important;line-height:40px!important;font-size:16px!important}.flatpickr-current-month .cur-month{display:inline-block!important;width:auto!important;margin:0 4px 0 0!important;padding:0!important;vertical-align:middle!important;white-space:nowrap!important;line-height:26px!important;font-size:16px!important;font-weight:700}.flatpickr-current-month .numInputWrapper{display:inline-block!important;width:4.5em!important;height:26px!important;vertical-align:middle!important;line-height:26px!important}.flatpickr-current-month input.cur-year{display:inline-block!important;box-sizing:border-box!important;width:100%!important;min-height:0!important;height:26px!important;margin:0!important;padding:0!important;border:0!important;border-radius:0!important;background:transparent!important;vertical-align:middle!important;line-height:26px!important;text-align:left!important;font:inherit!important}.flatpickr-months .flatpickr-prev-month,.flatpickr-months .flatpickr-next-month{height:40px!important;padding:10px 8px!important}
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="assets/ui-refresh.css">
    <link rel="stylesheet" href="assets/submission-summary.css">
</head>
<body class="site-shell user-portal">
<header class="topbar">
    <a class="brand" href="index.php"><img class="brand-logo" src="assets/img/logo_bakesbangpol_2026.png" alt="Logo Bakesbangpol"><span><strong>BAKESBANGPOL</strong><small>Layanan Pencatatan TKA</small></span></a>
    <div class="topbar-user"><span><?= e($user['name']) ?></span><a class="logout-link" href="index.php">Kembali</a></div>
</header>
<main class="epo-page">
    <div class="epo-head"><div><p class="eyebrow">Layanan TKA · Exit Permit Only</p><h1>Exit Permit Only (EPO)</h1><p class="muted">Warga Negara Asing (WNA) yang keluar dari wilayah Indonesia.</p></div><a href="index.php">← Kembali ke dashboard</a></div>
    <?php if ($success): ?><div class="alert <?= e($success['type']) ?>"><?= e($success['message']) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="epo-card">
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="epo-fields">
            <label>Nama TKA <input type="text" name="fields[nama_tka]" value="<?= e($fields['nama_tka']) ?>" required></label>
            <label>Warga Negara
                <div class="country-combobox">
                    <input type="text" id="warga_negara" name="fields[warga_negara]" value="<?= e(mb_strtoupper($fields['warga_negara'], 'UTF-8')) ?>" data-country-combobox data-countries="<?= e(json_encode($countryOptions, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) ?>" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="country-list-warga_negara" placeholder="Ketik untuk mencari negara" autocomplete="off" required>
                    <div id="country-list-warga_negara" class="country-combobox-options" role="listbox" hidden></div>
                </div>
            </label>
            <label>Nomor Passpor <input type="text" name="fields[no_passport]" value="<?= e($fields['no_passport']) ?>" required></label>
            <label>Jabatan <input type="text" name="fields[jabatan]" value="<?= e($fields['jabatan']) ?>" required></label>
            <label>Nomor EPO Imigrasi <input type="text" name="fields[nomor_epo_imigrasi]" value="<?= e($fields['nomor_epo_imigrasi']) ?>" required></label>
            <label>Termination Date <input type="text" class="modern-date-field" name="fields[termination_date]" value="<?= e($fields['termination_date']) ?>" placeholder="Pilih tanggal" required></label>
            <label>Must Leave Indonesia <input type="text" class="modern-date-field" name="fields[must_leave_indonesia]" value="<?= e($fields['must_leave_indonesia']) ?>" placeholder="Pilih tanggal" required></label>
            <label class="wide">Nomor Surat Pencatatan dari Badan Kesatuan Bangsa dan Politik Kabupaten Bogor <input type="text" name="fields[nomor_surat_pencatatan]" value="<?= e($fields['nomor_surat_pencatatan']) ?>" placeholder="200.1.3.5 / **** - Wasnas/**/2026" required></label>
        </div>
        <div class="epo-file">
            <h2>Upload Dokumen Pendukung</h2>
            <p>Unggah berkas pendukung yang relevan, seperti dokumen perjalanan atau surat penunjang. Format PDF, JPG, atau PNG. Maksimal 5 MB.</p>
            <input type="file" name="dokumen_pendukung" accept=".pdf,application/pdf,.jpg,.jpeg,.png,image/jpeg,image/png" required>
        </div>
        <div class="epo-actions"><span class="epo-note">Pastikan semua data dan dokumen sesuai dengan kebutuhan pengajuan EPO.</span><button class="button button-primary" type="submit">Kirim formulir <span>→</span></button></div>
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
<script src="assets/country-combobox.js"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/l10n/id.js"></script>
<script>
flatpickr.localize(flatpickr.l10ns.id);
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
document.querySelectorAll('.epo-card input[type="text"]:not(.modern-date-field), .epo-card textarea').forEach((field) => {
    field.value = field.value.toLocaleUpperCase('id-ID');
    field.addEventListener('input', () => {
        field.value = field.value.toLocaleUpperCase('id-ID');
    });
});
</script>
<script src="assets/submission-summary.js"></script>
</body>
</html>
