<?php
declare(strict_types=1);

require __DIR__ . '/includes/app.php';

$user = current_user();
if (!$user || ($user['role'] ?? '') !== 'user' || ($user['account_status'] ?? 'active') !== 'active') {
    header('Location: index.php');
    exit;
}

$fieldDefinitions = [
    'nama_tka' => ['Nama TKA', 'text'],
    'jenis_kelamin' => ['Jenis Kelamin', 'select'],
    'tempat_lahir' => ['Tempat Lahir', 'text'],
    'tanggal_lahir' => ['Tanggal Lahir', 'date'],
    'warga_negara' => ['Warga Negara', 'country'],
    'jabatan_pekerjaan' => ['Jabatan Dalam Pekerjaan', 'text'],
    'no_passport' => ['Nomor Paspor', 'text'],
    'no_visa_kitas_kitap' => ['Nomor VISA / KITAS / KITAP', 'text'],
    'masa_berlaku_passport' => ['Masa Berlaku Paspor', 'date'],
    'no_ikta_imta_rptka' => ['Nomor IKTA / IMTA / RPTKA', 'text'],
    'menetap_sampai' => ['Menetap Sampai Dengan', 'date'],
    'maksud_kedatangan' => ['Maksud Kedatangan', 'purpose'],
    'alamat_rumah_kantor' => ['Alamat Rumah / Kantor di Indonesia', 'textarea'],
    'alamat_kabupaten_kota' => ['Kabupaten/Kota Tempat Tinggal', 'region'],
    'alamat_kecamatan' => ['Kecamatan Tempat Tinggal', 'region'],
    'alamat_desa_kelurahan' => ['Desa/Kelurahan Tempat Tinggal', 'region'],
    'sponsor' => ['Sponsor / Perusahaan', 'text'],
    'alamat_pt' => ['Alamat Perusahaan', 'textarea'],
    'kab_kota_perusahaan' => ['Kabupaten/Kota Perusahaan', 'text'],
    'kecamatan_perusahaan' => ['Kecamatan Perusahaan', 'text'],
    'desa_kelurahan_perusahaan' => ['Desa/Kelurahan Perusahaan', 'text'],
];
$applicationLetterDefinitions = [
    'nomor_surat_perusahaan' => 'Nomor Surat Perusahaan',
    'tanggal_surat' => 'Tanggal Surat',
    'perihal_surat' => 'Perihal Surat',
];

$countryOptions = require __DIR__ . '/includes/countries.php';

$profileCompany = trim((string) ($user['perusahaan'] ?? ''));
$profileCompanyAddress = trim((string) ($user['alamat_perusahaan'] ?? ''));
$profileCompanyKabKota = trim((string) ($user['kab_kota_perusahaan'] ?? ''));
$profileCompanyKecamatan = trim((string) ($user['kecamatan_perusahaan'] ?? ''));
$profileCompanyDesaKelurahan = trim((string) ($user['desa_kelurahan_perusahaan'] ?? ''));
$oldFields = [
    'sponsor' => $profileCompany,
    'alamat_pt' => $profileCompanyAddress,
    'kab_kota_perusahaan' => $profileCompanyKabKota,
    'kecamatan_perusahaan' => $profileCompanyKecamatan,
    'desa_kelurahan_perusahaan' => $profileCompanyDesaKelurahan,
];
foreach ($applicationLetterDefinitions as $key => $_label) {
    $oldFields[$key] = '';
}
$error = null;
$success = take_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $submittedFields = $_POST['fields'] ?? [];
    if (is_array($submittedFields)) {
        foreach ($applicationLetterDefinitions as $key => $_label) {
            $value = $submittedFields[$key] ?? '';
            $oldFields[$key] = is_string($value) ? trim($value) : '';
        }
        foreach ($fieldDefinitions as $key => $_definition) {
            if (in_array($key, ['sponsor', 'alamat_pt', 'kab_kota_perusahaan', 'kecamatan_perusahaan', 'desa_kelurahan_perusahaan'], true)) {
                continue;
            }
            $value = $submittedFields[$key] ?? '';
            $oldFields[$key] = is_string($value) ? trim($value) : '';
            if ($key === 'warga_negara') {
                $oldFields[$key] = normalize_tka_country($oldFields[$key]);
            }
        }
        $oldFields['sponsor'] = $profileCompany;
        $oldFields['alamat_pt'] = $profileCompanyAddress;
        $oldFields['kab_kota_perusahaan'] = $profileCompanyKabKota;
        $oldFields['kecamatan_perusahaan'] = $profileCompanyKecamatan;
        $oldFields['desa_kelurahan_perusahaan'] = $profileCompanyDesaKelurahan;
    }
    $purposeChoice = is_array($submittedFields) && is_string($submittedFields['maksud_kedatangan_pilihan'] ?? null)
        ? trim($submittedFields['maksud_kedatangan_pilihan'])
        : '';
    $purposeOther = is_array($submittedFields) && is_string($submittedFields['maksud_kedatangan_lainnya'] ?? null)
        ? trim($submittedFields['maksud_kedatangan_lainnya'])
        : '';
    $oldFields['maksud_kedatangan_pilihan'] = $purposeChoice;
    $oldFields['maksud_kedatangan_lainnya'] = $purposeOther;
    $oldFields['maksud_kedatangan'] = $purposeChoice === 'LAINNYA' ? $purposeOther : $purposeChoice;

    foreach ($applicationLetterDefinitions as $key => $label) {
        if (($oldFields[$key] ?? '') === '') {
            $error = 'Mohon lengkapi isian ' . $label . '.';
            break;
        }
    }
    if (!$error) {
        $letterDate = DateTime::createFromFormat('!Y-m-d', $oldFields['tanggal_surat']);
        if (!$letterDate || $letterDate->format('Y-m-d') !== $oldFields['tanggal_surat']) {
            $error = 'Format tanggal pada Tanggal Surat tidak valid.';
        }
    }

    foreach ($fieldDefinitions as $key => [$label, $type]) {
        if ($error) {
            break;
        }
        if ($type === 'purpose') {
            if (!in_array($purposeChoice, ['BEKERJA', 'INVESTOR', 'LAINNYA'], true)) {
                $error = 'Pilih Maksud Kedatangan Yang Tersedia.';
                break;
            }
            if ($purposeChoice === 'LAINNYA' && $purposeOther === '') {
                $error = 'Mohon Isi Maksud Kedatangan Lainnya.';
                break;
            }
            continue;
        }
        if (($oldFields[$key] ?? '') === '') {
            $error = 'Mohon lengkapi isian ' . $label . '.';
            break;
        }
        if ($key === 'jenis_kelamin' && !in_array($oldFields[$key], ['LAKI-LAKI', 'PEREMPUAN'], true)) {
            $error = 'Pilihan Jenis Kelamin tidak valid.';
            break;
        }
        if ($type === 'country' && !in_array($oldFields[$key], $countryOptions, true)) {
            $error = 'Pilih warga negara dari daftar yang tersedia.';
            break;
        }
        if ($type === 'date') {
            $date = DateTime::createFromFormat('!Y-m-d', $oldFields[$key]);
            if (!$date || $date->format('Y-m-d') !== $oldFields[$key]) {
                $error = 'Format tanggal pada ' . $label . ' tidak valid.';
                break;
            }
        }
    }

    $file = $_FILES['surat_perusahaan'] ?? null;
    if (!$error && (!$file || $file['error'] !== UPLOAD_ERR_OK)) {
        $error = 'Unggah surat permohonan perusahaan dalam format PDF.';
    }

    if (!$error && $file) {
        if (!is_valid_pdf_upload($file)) {
            $error = 'Surat harus berupa PDF valid tanpa ekstensi tambahan dan maksimal 5 MB.';
        }
    }

    $photo = $_FILES['foto_tka'] ?? null;
    if (!$error && !is_valid_tka_photo_upload($photo)) {
        $error = 'Unggah foto TKA berupa JPG atau PNG yang valid, maksimal 5 MB.';
    }

    if (!$error && $file) {
        try {
            $photoMime = (new finfo(FILEINFO_MIME_TYPE))->file($photo['tmp_name']);
            $photoStoredName = bin2hex(random_bytes(12)) . ($photoMime === 'image/png' ? '.png' : '.jpg');
            $fieldsWithPhoto = $oldFields;
            unset($fieldsWithPhoto['maksud_kedatangan_pilihan'], $fieldsWithPhoto['maksud_kedatangan_lainnya']);
            $fieldsWithPhoto['_foto_tka'] = [
                'stored_name' => $photoStoredName,
                'original_name' => basename($photo['name']),
                'mime' => $photoMime,
            ];
            $fieldsJson = json_encode($fieldsWithPhoto, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            $error = 'Data formulir tidak dapat diproses. Periksa kembali isian Anda.';
        }
    }

    if (!$error && $file) {
        $pdo = db();
        $storedName = bin2hex(random_bytes(12)) . '.pdf';
        $targetPath = UPLOAD_DIR . '/' . $storedName;
        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            $error = 'Berkas surat tidak dapat disimpan. Silakan coba kembali.';
        } elseif (!move_uploaded_file($photo['tmp_name'], TKA_PHOTO_DIR . '/' . $photoStoredName)) {
            unlink($targetPath);
            $error = 'Foto TKA tidak dapat disimpan. Silakan coba kembali.';
        } else {
            $documentId = 'doc-' . bin2hex(random_bytes(6));
            $applicationId = 'tka-' . bin2hex(random_bytes(6));
            $createdAt = date('Y-m-d H:i:s');
            try {
                $pdo->beginTransaction();
                $insertDocument = $pdo->prepare('INSERT INTO documents (id, user_id, user_name, name, stored_name, type, format, size, status, admin_note, reviewed_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $insertDocument->execute([
                    $documentId,
                    $user['id'],
                    $user['name'],
                    basename($file['name']),
                    $storedName,
                    'Pencatatan Baru',
                    'PDF',
                    $file['size'],
                    'Sedang Ditinjau',
                    null,
                    null,
                    $createdAt,
                ]);
                $insertApplication = $pdo->prepare('INSERT INTO tka_applications (id, user_id, document_id, fields_json, created_at) VALUES (?, ?, ?, ?, ?)');
                $insertApplication->execute([
                    $applicationId,
                    $user['id'],
                    $documentId,
                    $fieldsJson,
                    $createdAt,
                ]);
                $pdo->commit();
                flash('success', 'Pengajuan Pencatatan Baru beserta foto TKA berhasil dikirim dan menunggu peninjauan.');
                header('Location: baru.php');
                exit;
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                unlink($targetPath);
                $photoPath = TKA_PHOTO_DIR . '/' . $photoStoredName;
                if (is_file($photoPath)) {
                    unlink($photoPath);
                }
                error_log('Pencatatan TKA gagal disimpan: ' . $exception->getMessage());
                $error = 'Pengajuan belum dapat disimpan. Silakan coba kembali atau hubungi administrator.';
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
    <title>Pencatatan Baru | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="assets/img/logo_bakesbangpol_2026.png">
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/user.css">
    <link rel="stylesheet" href="assets/user-contrast.css">
    <link rel="stylesheet" href="assets/modern.css">
    <link rel="stylesheet" href="assets/country-combobox.css">
    <link rel="stylesheet" href="assets/indonesia-region-combobox.css">
    <style>
        .brand-logo{width:38px;height:38px;object-fit:contain;border-radius:50%;background:#fff;padding:2px}.new-form-page{max-width:1120px;margin:auto;padding:36px 24px 70px}.new-form-top{display:flex;align-items:center;justify-content:space-between;gap:18px;margin-bottom:25px}.new-form-top a{color:#1559a6;font-size:12px;font-weight:800}.form-intro{margin-bottom:22px}.tka-form-card{padding:28px;background:#fff;border:1px solid #d5e2f0;border-radius:10px;box-shadow:0 12px 28px rgba(25,69,112,.06)}.form-section-heading{margin:4px 0 20px}.form-section-heading h2{color:#0b376d}.tka-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px 20px}.tka-fields label{margin:0}.tka-fields .wide{grid-column:1/-1}.tka-fields input,.tka-fields select,.tka-fields textarea{width:100%;padding:12px 14px;border:1px solid #d6e0da;border-radius:10px;background:#fff;color:#15304d;font:14px Manrope,sans-serif;box-shadow:0 1px 2px rgba(16,24,40,.03);transition:border-color .2s ease,box-shadow .2s ease,transform .2s ease}.tka-fields input:focus,.tka-fields select:focus,.tka-fields textarea:focus{outline:none;border-color:#2c7be5;box-shadow:0 0 0 4px rgba(44,123,229,.12)}.tka-fields textarea{min-height:96px;resize:vertical}.signature-upload{margin-top:26px;padding:22px;border:1px solid #d5e2f0;background:#f5f9fe;border-radius:8px}.signature-upload h3{color:#0b376d}.signature-upload p{font-size:12px;line-height:1.7}.signature-upload input{width:100%;background:white}.form-actions{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-top:24px}.form-actions .button{min-width:220px}.form-note{font-size:11px;color:#718079;line-height:1.6}.required-mark{color:#b84f36}.tka-form-card .alert:first-child{margin-top:0}.modern-date-field{background-image:linear-gradient(135deg,#f8fbff,#edf5ff);background-size:20px 20px;background-position:calc(100% - 12px) center;background-repeat:no-repeat;cursor:pointer}.modern-date-field::-webkit-calendar-picker-indicator{filter:invert(0.5) sepia(1) saturate(2.5) hue-rotate(180deg) brightness(.9)}.flatpickr-calendar{max-width:320px !important;width:320px !important}.flatpickr-months{padding:0 8px}.flatpickr-current-month{padding-top:4px}.flatpickr-current-month .cur-month{font-size:1.05rem !important;font-weight:700}.flatpickr-monthSelect-months,.flatpickr-current-month .numInputWrapper{max-width:100%}.flatpickr-monthDropdown-months{font-size:1rem}.flatpickr-weekdays{height:26px}.flatpickr-days{width:100%}.flatpickr-day{max-width:40px}.@media(max-width:640px){.new-form-page{padding:25px 15px 45px}.new-form-top{align-items:flex-start}.tka-form-card{padding:20px}.tka-fields{grid-template-columns:1fr}.tka-fields .wide{grid-column:auto}.form-actions{align-items:stretch;flex-direction:column}.form-actions .button{width:100%}.flatpickr-calendar{width:100% !important;max-width:100% !important}}
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .purpose-field{display:grid;gap:9px}.purpose-field>label{margin:0}
        .flatpickr-calendar{width:320px!important;max-width:calc(100vw - 24px)!important}
        .flatpickr-months,.flatpickr-months .flatpickr-month{height:40px!important;overflow:visible!important}
        .flatpickr-current-month{top:0!important;left:12.5%!important;width:75%!important;height:40px!important;padding:0!important;display:block!important;text-align:center!important;white-space:nowrap!important;line-height:40px!important;font-size:16px!important}
        .flatpickr-current-month .cur-month{display:inline-block!important;width:auto!important;margin:0 4px 0 0!important;padding:0!important;vertical-align:middle!important;white-space:nowrap!important;line-height:26px!important;font-size:16px!important;font-weight:700}
        .flatpickr-current-month .numInputWrapper{display:inline-block!important;width:4.5em!important;height:26px!important;vertical-align:middle!important;line-height:26px!important}
        .flatpickr-current-month input.cur-year{display:inline-block!important;box-sizing:border-box!important;width:100%!important;min-height:0!important;height:26px!important;margin:0!important;padding:0!important;border:0!important;border-radius:0!important;background:transparent!important;vertical-align:middle!important;line-height:26px!important;text-align:left!important;font:inherit!important}
        .flatpickr-months .flatpickr-prev-month,.flatpickr-months .flatpickr-next-month{height:40px!important;padding:10px 8px!important}
    </style>
    <link rel="stylesheet" href="assets/ui-refresh.css">
    <link rel="stylesheet" href="assets/submission-summary.css">
    <style>
        .tka-fields label.company-profile-field{cursor:not-allowed}
        .tka-fields .company-profile-field input:disabled,.tka-fields .company-profile-field textarea:disabled{background:#e8edf3;color:#66758a;border-color:#c8d2de;box-shadow:none;cursor:not-allowed;opacity:1}
    </style>
</head>
<body class="site-shell user-portal">
<header class="topbar">
    <a class="brand" href="index.php"><img class="brand-logo" src="assets/img/logo_bakesbangpol_2026.png" alt="Logo Bakesbangpol"><span><strong>BAKESBANGPOL</strong><small>Layanan Pencatatan TKA</small></span></a>
    <div class="topbar-user"><span><?= e($user['name']) ?></span><a class="logout-link" href="index.php">Kembali</a></div>
</header>
<main class="new-form-page">
    <div class="new-form-top"><div><p class="eyebrow">Layanan TKA · Pengajuan</p><h1>Pencatatan Baru</h1></div><a href="index.php">← Kembali ke dashboard</a></div>
    <div class="form-intro"><p class="muted">Lengkapi data tenaga kerja asing sesuai dokumen resmi perusahaan. Pastikan data dan tanggal masa berlaku diisi dengan benar.</p></div>
    <?php if ($success): ?><div class="alert <?= e($success['type']) ?>"><?= e($success['message']) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="tka-form-card">
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <section class="signature-upload">
            <p class="eyebrow">Data surat permohonan</p>
            <h3>Data Surat Permohonan Resmi</h3>
            <p>Isi sesuai dengan surat permohonan resmi perusahaan yang diunggah.</p>
            <div class="tka-fields">
                <label>Nomor Surat Perusahaan <span class="required-mark">*</span><input type="text" name="fields[nomor_surat_perusahaan]" value="<?= e($oldFields['nomor_surat_perusahaan'] ?? '') ?>" required></label>
                <label>Tanggal Surat <span class="required-mark">*</span><input type="text" class="modern-date-field" name="fields[tanggal_surat]" value="<?= e($oldFields['tanggal_surat'] ?? '') ?>" placeholder="Pilih tanggal" required></label>
                <label class="wide">Perihal Surat <span class="required-mark">*</span><input type="text" name="fields[perihal_surat]" value="<?= e($oldFields['perihal_surat'] ?? '') ?>" required></label>
            </div>
        </section>
        <section class="signature-upload">
            <p class="eyebrow">Data yang dimohonkan</p>
            <h3>Identitas Tenaga Kerja Asing</h3>
            <div class="tka-fields">
            <?php foreach ($fieldDefinitions as $key => [$label, $type]): ?>
                <?php if ($key === 'sponsor'): ?>
                    </div>
                </section>
                <section class="signature-upload">
                    <p class="eyebrow">Data perusahaan</p>
                    <h3>Profil Perusahaan</h3>
                    <div class="tka-fields">
                <?php endif; ?>
                <?php if ($type === 'purpose'): ?>
                    <div class="purpose-field">
                        <label for="purpose-choice"><?= e($label) ?> <span class="required-mark">*</span></label>
                        <select id="purpose-choice" name="fields[maksud_kedatangan_pilihan]" required>
                            <option value="">Pilih Maksud Kedatangan</option>
                            <?php foreach (['BEKERJA', 'INVESTOR', 'LAINNYA'] as $option): ?>
                                <option value="<?= e($option) ?>" <?= ($oldFields['maksud_kedatangan_pilihan'] ?? '') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" id="purpose-other" name="fields[maksud_kedatangan_lainnya]" value="<?= e($oldFields['maksud_kedatangan_lainnya'] ?? '') ?>" placeholder="Tuliskan Maksud Kedatangan" <?= ($oldFields['maksud_kedatangan_pilihan'] ?? '') === 'LAINNYA' ? 'required' : 'hidden disabled' ?>>
                    </div>
                <?php elseif ($key === 'sponsor'): ?>
                    <label class="company-profile-field">
                        <?= e($label) ?> <span class="required-mark">*</span>
                        <input type="text" value="<?= e($profileCompany) ?>" disabled>
                        <small>Diambil dari profil akun. Ubah melalui menu Edit Profil.</small>
                    </label>
                <?php elseif ($key === 'alamat_pt'): ?>
                    <label class="wide company-profile-field">
                        <?= e($label) ?> <span class="required-mark">*</span>
                        <textarea rows="3" disabled><?= e($profileCompanyAddress) ?></textarea>
                        <small>Diambil dari profil akun. Ubah melalui menu Edit Profil.</small>
                    </label>
                <?php elseif ($key === 'kab_kota_perusahaan'): ?>
                    <label class="company-profile-field">
                        Kabupaten/Kota Perusahaan <span class="required-mark">*</span>
                        <input type="text" value="<?= e($profileCompanyKabKota) ?>" disabled>
                        <small>Diambil dari profil akun. Ubah melalui menu Edit Profil.</small>
                    </label>
                <?php elseif ($key === 'kecamatan_perusahaan'): ?>
                    <label class="company-profile-field">
                        Kecamatan Perusahaan <span class="required-mark">*</span>
                        <input type="text" value="<?= e($profileCompanyKecamatan) ?>" disabled>
                        <small>Diambil dari profil akun. Ubah melalui menu Edit Profil.</small>
                    </label>
                <?php elseif ($key === 'desa_kelurahan_perusahaan'): ?>
                    <label class="company-profile-field">
                        Desa/Kelurahan Perusahaan <span class="required-mark">*</span>
                        <input type="text" value="<?= e($profileCompanyDesaKelurahan) ?>" disabled>
                        <small>Diambil dari profil akun. Ubah melalui menu Edit Profil.</small>
                    </label>
                <?php else: ?>
                <label class="<?= in_array($type, ['textarea'], true) ? 'wide' : '' ?>">
                    <?= e($label) ?> <span class="required-mark">*</span>
                    <?php if ($type === 'textarea'): ?>
                        <textarea name="fields[<?= e($key) ?>]" rows="3" required><?= e($oldFields[$key] ?? '') ?></textarea>
                    <?php elseif ($type === 'select'): ?>
                        <select name="fields[<?= e($key) ?>]" required>
                            <option value="">Pilih Jenis Kelamin</option>
                            <?php foreach (['LAKI-LAKI', 'PEREMPUAN'] as $option): ?>
                                <option value="<?= e($option) ?>" <?= ($oldFields[$key] ?? '') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php elseif ($type === 'country'): ?>
                        <?php $countryListId = 'country-list-' . $key; ?>
                        <div class="country-combobox">
                            <input type="text" id="<?= e($key) ?>" name="fields[<?= e($key) ?>]" value="<?= e(mb_strtoupper($oldFields[$key] ?? '', 'UTF-8')) ?>" data-country-combobox data-countries="<?= e(json_encode($countryOptions, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) ?>" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="<?= e($countryListId) ?>" placeholder="Ketik untuk mencari negara" autocomplete="off" required>
                            <div id="<?= e($countryListId) ?>" class="country-combobox-options" role="listbox" hidden></div>
                        </div>
                    <?php elseif ($type === 'region'): ?>
                        <?php
                        $regionLevel = $key === 'alamat_kabupaten_kota' ? 'regency' : ($key === 'alamat_kecamatan' ? 'district' : 'village');
                        $regionListId = 'region-list-' . $key;
                        ?>
                        <div class="indonesia-region-combobox">
                            <input type="text" id="<?= e($key) ?>" name="fields[<?= e($key) ?>]" value="<?= e($oldFields[$key] ?? '') ?>" data-indonesia-region="<?= e($regionLevel) ?>" data-indonesia-group="residence" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="<?= e($regionListId) ?>" placeholder="Ketik untuk mencari wilayah" autocomplete="off" required>
                            <div id="<?= e($regionListId) ?>" class="country-combobox-options indonesia-region-combobox-options" role="listbox" hidden></div>
                        </div>
                    <?php elseif ($type === 'date'): ?>
                        <input type="text" class="modern-date-field" name="fields[<?= e($key) ?>]" value="<?= e($oldFields[$key] ?? '') ?>" placeholder="Pilih tanggal" required>
                    <?php else: ?>
                        <input type="<?= e($type) ?>" name="fields[<?= e($key) ?>]" value="<?= e($oldFields[$key] ?? '') ?>" required>
                    <?php endif; ?>
                </label>
                <?php endif; ?>
            <?php endforeach; ?>
            </div>
        </section>
        <section class="signature-upload">
            <p class="eyebrow">Foto identitas</p>
            <h3>Foto TKA <span class="required-mark">*</span></h3>
            <p>Unggah foto TKA yang jelas dalam format JPG atau PNG. Maksimal 5 MB. Foto ini akan disertakan pada lembar cetak data pengajuan.</p>
            <input type="file" name="foto_tka" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
        </section>
        <section class="signature-upload">
            <p class="eyebrow">Bukti pengajuan perusahaan</p>
            <h3>Surat permohonan resmi <span class="required-mark">*</span></h3>
            <p>Unggah satu berkas PDF surat permohonan dengan kop surat perusahaan dan tanda tangan Manager/HRD. Maksimal 5 MB.</p>
            <input type="file" name="surat_perusahaan" accept=".pdf,application/pdf" required>
        </section>
        <div class="form-actions"><span class="form-note"><span class="required-mark">*</span> Wajib diisi. Data dan surat akan diteruskan kepada admin untuk ditinjau.</span><button class="button button-primary" type="submit">Kirim pengajuan <span>→</span></button></div>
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
<script src="assets/indonesia-region-combobox.js"></script>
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
const purposeChoice = document.getElementById('purpose-choice');
const purposeOther = document.getElementById('purpose-other');
purposeChoice.addEventListener('change', () => {
    const isOther = purposeChoice.value === 'LAINNYA';
    purposeOther.hidden = !isOther;
    purposeOther.disabled = !isOther;
    purposeOther.required = isOther;
});
document.addEventListener('DOMContentLoaded', () => {
    const fields = document.querySelectorAll('input[type="text"], input[type="email"], textarea');
    fields.forEach((field) => {
        if (field.name === 'password' || field.getAttribute('type') === 'password') {
            return;
        }
        if (field.name === 'no_whatsapp') {
            field.setAttribute('inputmode', 'numeric');
            field.setAttribute('pattern', '[0-9]+');
            field.addEventListener('input', () => {
                field.value = field.value.replace(/[^0-9]/g, '');
            });
            return;
        }
        field.style.textTransform = 'uppercase';
        field.addEventListener('input', () => {
            field.value = field.value.toUpperCase();
        });
    });
});
</script>
<script src="assets/submission-summary.js"></script>
</body>
</html>
