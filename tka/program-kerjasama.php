<?php
declare(strict_types=1);

require __DIR__ . '/includes/app.php';

$user = current_user();
if (!$user || ($user['role'] ?? '') !== 'user' || ($user['account_status'] ?? 'active') !== 'active') {
    header('Location: index.php');
    exit;
}

$countryOptions = require __DIR__ . '/includes/countries.php';
$countryOptionsJson = json_encode($countryOptions, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
$personFields = [
    'nama_tka' => '',
    'jenis_kelamin' => '',
    'warga_negara' => '',
    'no_passport' => '',
    'tempat_penugasan' => '',
    'tempat_tinggal' => '',
    'tanggal_kedatangan' => '',
    'tanggal_keluar' => '',
];
$maxPeople = 20;
$personCount = 1;
$people = [$personFields];
$error = null;
$success = take_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $submittedCount = filter_var($_POST['jumlah_tka'] ?? null, FILTER_VALIDATE_INT);
    if ($submittedCount === false || $submittedCount < 1 || $submittedCount > $maxPeople) {
        $error = 'Jumlah TKA/WNA harus antara 1 dan ' . $maxPeople . ' orang.';
    } else {
        $personCount = $submittedCount;
    }

    $submittedPeople = $_POST['people'] ?? [];
    if (is_array($submittedPeople)) {
        for ($index = 0; $index < $personCount; $index++) {
            $submittedPerson = $submittedPeople[$index] ?? [];
            if (!is_array($submittedPerson)) {
                $submittedPerson = [];
            }
            foreach ($personFields as $key => $_default) {
                $value = $submittedPerson[$key] ?? '';
                if ($key === 'tempat_penugasan' && is_array($value)) {
                    $locations = [];
                    foreach ($value as $location) {
                        if (is_string($location) && trim($location) !== '') {
                            $locations[] = trim($location);
                        }
                    }
                    $people[$index][$key] = implode("\n", $locations);
                } else {
                    $people[$index][$key] = is_string($value) ? trim($value) : '';
                }
                if (!in_array($key, ['tanggal_kedatangan', 'tanggal_keluar'], true)) {
                    $people[$index][$key] = mb_strtoupper($people[$index][$key], 'UTF-8');
                }
            }
            $people[$index]['warga_negara'] = normalize_tka_country($people[$index]['warga_negara']);
        }
    }

    if (!$error) {
        foreach ($people as $index => $person) {
            foreach ($personFields as $field => $_default) {
                if ($person[$field] === '') {
                    $error = 'Semua kolom TKA/WNA orang ke-' . ($index + 1) . ' wajib diisi.';
                    break 2;
                }
            }
            if (!in_array($person['warga_negara'], $countryOptions, true)) {
                $error = 'Pilih Warga Negara dari daftar yang tersedia untuk orang ke-' . ($index + 1) . '.';
                break;
            }
            if (!in_array($person['jenis_kelamin'], ['LAKI-LAKI', 'PEREMPUAN'], true)) {
                $error = 'Pilih Jenis Kelamin yang valid untuk orang ke-' . ($index + 1) . '.';
                break;
            }
            foreach (['tanggal_kedatangan' => 'Tanggal Kedatangan di Indonesia', 'tanggal_keluar' => 'Tanggal Keluar dari Indonesia'] as $key => $label) {
                $date = DateTime::createFromFormat('!Y-m-d', $person[$key]);
                if (!$date || $date->format('Y-m-d') !== $person[$key]) {
                    $error = 'Format ' . $label . ' orang ke-' . ($index + 1) . ' tidak valid.';
                    break 2;
                }
            }
            if ($person['tanggal_keluar'] < $person['tanggal_kedatangan']) {
                $error = 'Tanggal keluar dari Indonesia orang ke-' . ($index + 1) . ' tidak boleh lebih awal dari tanggal kedatangan.';
                break;
            }
        }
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
            $fields = $people[0];
            if ($personCount > 1) {
                $fields['jumlah_tka'] = $personCount;
                $fields['_daftar_tka'] = $people;
            }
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
                    'Program Partners/Kerjasama',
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
                flash('success', 'Formulir Program Partners/Kerjasama berhasil dikirim dan menunggu peninjauan.');
                header('Location: index.php');
                exit;
            } catch (PDOException $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                unlink($targetPath);
                error_log('Formulir Program Partners/Kerjasama gagal disimpan: ' . $exception->getMessage());
                $error = 'Formulir Program Partners/Kerjasama belum dapat disimpan. Silakan coba kembali atau hubungi administrator.';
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
    <title>Program Partners/Kerjasama | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="assets/img/logo_bakesbangpol_2026.png">
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/user.css">
    <link rel="stylesheet" href="assets/user-contrast.css">
    <link rel="stylesheet" href="assets/modern.css">
    <link rel="stylesheet" href="assets/country-combobox.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        .brand-logo{width:38px;height:38px;object-fit:contain;border-radius:50%;background:#fff;padding:2px}.partner-page{max-width:1100px;margin:auto;padding:36px 24px 70px}.partner-head{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;margin-bottom:24px}.partner-head h1{color:#0b376d}.partner-head a{color:#1559a6;font-size:12px;font-weight:800}.partner-card{padding:28px;background:#fff;border:1px solid #d5e2f0;border-radius:10px;box-shadow:0 12px 28px rgba(25,69,112,.06)}.partner-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px 20px}.partner-fields label{margin:0}.partner-fields .wide{grid-column:1/-1}.partner-fields input,.partner-fields select,.partner-fields textarea{width:100%;padding:12px 14px;border:1px solid #d6e0da;border-radius:10px;background:#fff;color:#15304d;font:14px Manrope,sans-serif;box-shadow:0 1px 2px rgba(16,24,40,.03);transition:border-color .2s ease,box-shadow .2s ease,transform .2s ease}.partner-fields input:focus,.partner-fields select:focus,.partner-fields textarea:focus{outline:none;border-color:#2c7be5;box-shadow:0 0 0 4px rgba(44,123,229,.12)}.partner-file{margin-top:18px;padding:20px;border:1px solid #d5e2f0;background:#f5f9fe;border-radius:8px}.partner-file h2{color:#0b376d}.partner-file p{font-size:12px;line-height:1.6}.partner-actions{display:flex;justify-content:space-between;align-items:center;gap:18px;margin-top:24px}.partner-actions .button{min-width:220px}.partner-note{font-size:11px;color:#718079;line-height:1.6}.modern-date-field{background-image:linear-gradient(135deg,#f8fbff,#edf5ff);background-size:20px 20px;background-position:calc(100% - 12px) center;background-repeat:no-repeat;cursor:pointer}.modern-date-field::-webkit-calendar-picker-indicator{filter:invert(0.5) sepia(1) saturate(2.5) hue-rotate(180deg) brightness(.9)}.flatpickr-calendar{width:320px!important;max-width:calc(100vw - 24px)!important}.flatpickr-months,.flatpickr-months .flatpickr-month{height:40px!important;overflow:visible!important}.flatpickr-current-month{top:0!important;left:12.5%!important;width:75%!important;height:40px!important;padding:0!important;display:block!important;text-align:center!important;white-space:nowrap!important;line-height:40px!important;font-size:16px!important}.flatpickr-current-month .cur-month{display:inline-block!important;width:auto!important;margin:0 4px 0 0!important;padding:0!important;vertical-align:middle!important;white-space:nowrap!important;line-height:26px!important;font-size:16px!important;font-weight:700}.flatpickr-current-month .numInputWrapper{display:inline-block!important;width:4.5em!important;height:26px!important;vertical-align:middle!important;line-height:26px!important}.flatpickr-current-month input.cur-year{display:inline-block!important;box-sizing:border-box!important;width:100%!important;min-height:0!important;height:26px!important;margin:0!important;padding:0!important;border:0!important;border-radius:0!important;background:transparent!important;vertical-align:middle!important;line-height:26px!important;text-align:left!important;font:inherit!important}.flatpickr-months .flatpickr-prev-month,.flatpickr-months .flatpickr-next-month{height:40px!important;padding:10px 8px!important}@media(max-width:640px){.partner-page{padding:25px 15px 45px}.partner-head{display:block}.partner-head a{display:inline-block;margin-top:10px}.partner-card{padding:20px}.partner-fields{grid-template-columns:1fr}.partner-actions{align-items:stretch;flex-direction:column}.partner-actions .button{width:100%}}
        .person-card{margin-top:20px;padding:20px;border:1px solid #d5e2f0;border-radius:8px;background:#fbfdff}.person-card h2{margin:0 0 18px;color:#0b376d;font-size:18px}
        .assignment-locations{grid-column:1/-1}.assignment-location-row{display:flex;align-items:flex-end;gap:10px;margin-top:10px}.assignment-location-row label{flex:1}.assignment-location-row button,.assignment-location-add{padding:9px 12px;border:1px solid #1559a6;border-radius:8px;background:#fff;color:#1559a6;font-weight:700;cursor:pointer}.assignment-location-add{margin-top:10px}.assignment-location-row button:disabled,.assignment-location-add:disabled{opacity:.5;cursor:not-allowed}
    </style>
    <link rel="stylesheet" href="assets/ui-refresh.css">
    <link rel="stylesheet" href="assets/submission-summary.css">
</head>
<body class="site-shell user-portal">
<header class="topbar">
    <a class="brand" href="index.php"><img class="brand-logo" src="assets/img/logo_bakesbangpol_2026.png" alt="Logo Bakesbangpol"><span><strong>BAKESBANGPOL</strong><small>Layanan Pencatatan TKA</small></span></a>
    <div class="topbar-user"><span><?= e($user['name']) ?></span><a class="logout-link" href="index.php">Kembali</a></div>
</header>
<main class="partner-page">
    <div class="partner-head"><div><p class="eyebrow">Layanan TKA · Program Partners/Kerjasama</p><h1>Program Partners/Kerjasama</h1></div><a href="index.php">← Kembali ke dashboard</a></div>
    <?php if ($success): ?><div class="alert <?= e($success['type']) ?>"><?= e($success['message']) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="partner-card" data-summary-person-groups="[data-person-card]">
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <div class="partner-fields">
            <label class="wide">Jumlah TKA/WNA
                <select id="jumlah-tka" name="jumlah_tka" required>
                    <?php for ($count = 1; $count <= $maxPeople; $count++): ?>
                        <option value="<?= $count ?>" <?= $personCount === $count ? 'selected' : '' ?>><?= $count ?> Orang</option>
                    <?php endfor; ?>
                </select>
            </label>
        </div>
        <?php for ($index = 0; $index < $maxPeople; $index++): ?>
            <?php $person = $people[$index] ?? $personFields; ?>
            <section class="person-card" data-person-card="<?= $index ?>" <?= $index >= $personCount ? 'hidden' : '' ?>>
                <h2>Data TKA/WNA Orang <?= $index + 1 ?></h2>
                <div class="partner-fields">
                    <label>Nama TKA/WNA <input type="text" name="people[<?= $index ?>][nama_tka]" value="<?= e($person['nama_tka']) ?>" <?= $index < $personCount ? 'required' : 'disabled' ?>></label>
                    <label>Jenis Kelamin
                        <select name="people[<?= $index ?>][jenis_kelamin]" <?= $index < $personCount ? 'required' : 'disabled' ?>>
                            <option value="">PILIH JENIS KELAMIN</option>
                            <option value="LAKI-LAKI" <?= $person['jenis_kelamin'] === 'LAKI-LAKI' ? 'selected' : '' ?>>LAKI-LAKI</option>
                            <option value="PEREMPUAN" <?= $person['jenis_kelamin'] === 'PEREMPUAN' ? 'selected' : '' ?>>PEREMPUAN</option>
                        </select>
                    </label>
                    <label>Warga Negara
                        <div class="country-combobox">
                            <input type="text" id="warga_negara_<?= $index ?>" name="people[<?= $index ?>][warga_negara]" value="<?= e($person['warga_negara']) ?>" data-country-combobox data-countries="<?= e($countryOptionsJson) ?>" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="country-list-warga_negara_<?= $index ?>" placeholder="Ketik untuk mencari negara" autocomplete="off" <?= $index < $personCount ? 'required' : 'disabled' ?>>
                            <div id="country-list-warga_negara_<?= $index ?>" class="country-combobox-options" role="listbox" hidden></div>
                        </div>
                    </label>
                    <label>Nomor Passpor <input type="text" name="people[<?= $index ?>][no_passport]" value="<?= e($person['no_passport']) ?>" <?= $index < $personCount ? 'required' : 'disabled' ?>></label>
                    <?php
                    $personLocations = array_values(array_filter(
                        array_map('trim', explode("\n", $person['tempat_penugasan'])),
                        static fn (string $location): bool => $location !== ''
                    ));
                    if (!$personLocations) {
                        $personLocations = [''];
                    }
                    ?>
                    <div class="assignment-locations" data-assignment-locations>
                        <div class="assignment-location-list">
                            <?php foreach ($personLocations as $locationIndex => $location): ?>
                                <div class="assignment-location-row" data-assignment-location-row>
                                    <label><span><?= $locationIndex === 0 ? 'Tempat Penugasan di Indonesia' : 'Tempat Penugasan Tambahan' ?></span>
                                        <input type="text" name="people[<?= $index ?>][tempat_penugasan][]" value="<?= e($location) ?>" <?= $index === 0 && $locationIndex === 0 ? 'required' : '' ?> <?= $index < $personCount ? '' : 'disabled' ?>>
                                    </label>
                                    <button type="button" data-remove-assignment-location aria-label="Hapus tempat penugasan" <?= count($personLocations) === 1 || $index >= $personCount ? 'disabled' : '' ?>>Hapus</button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button class="assignment-location-add" type="button" data-add-assignment-location <?= $index >= $personCount ? 'disabled' : '' ?>>+ Tambah tempat penugasan</button>
                    </div>
                    <label>Alamat Tempat Tinggal di Indonesia <input type="text" name="people[<?= $index ?>][tempat_tinggal]" value="<?= e($person['tempat_tinggal']) ?>" <?= $index < $personCount ? 'required' : 'disabled' ?>></label>
                    <label>Tanggal Kedatangan di Indonesia <input type="text" class="modern-date-field" name="people[<?= $index ?>][tanggal_kedatangan]" value="<?= e($person['tanggal_kedatangan']) ?>" placeholder="Pilih tanggal" <?= $index < $personCount ? 'required' : 'disabled' ?>></label>
                    <label>Tanggal Keluar dari Indonesia <input type="text" class="modern-date-field" name="people[<?= $index ?>][tanggal_keluar]" value="<?= e($person['tanggal_keluar']) ?>" placeholder="Pilih tanggal" <?= $index < $personCount ? 'required' : 'disabled' ?>></label>
                </div>
            </section>
        <?php endfor; ?>
        <div class="partner-file">
            <h2>Upload Dokumen Pendukung</h2>
            <p>Unggah berkas pendukung sesuai persyaratan Program Partners/Kerjasama. Format PDF, JPG, atau PNG. Maksimal 5 MB.</p>
            <input type="file" name="dokumen_pendukung" accept=".pdf,application/pdf,.jpg,.jpeg,.png,image/jpeg,image/png" required>
        </div>
        <div class="partner-actions"><span class="partner-note">Pastikan semua data dan dokumen sesuai dengan persyaratan yang berlaku.</span><button class="button button-primary" type="submit">Kirim formulir <span>→</span></button></div>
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
document.querySelectorAll('.partner-card input[type="text"], .partner-card textarea').forEach((field) => {
    const uppercaseField = () => {
        field.value = field.value.toLocaleUpperCase('id-ID');
    };
    uppercaseField();
    field.addEventListener('input', uppercaseField);
});
function syncAssignmentLocationGroup(group) {
    const active = !group.closest('[data-person-card]').hidden;
    const rows = Array.from(group.querySelectorAll('[data-assignment-location-row]'));
    rows.forEach((row, index) => {
        row.querySelector('label span').textContent = index === 0 ? 'Tempat Penugasan di Indonesia' : 'Tempat Penugasan Tambahan';
        row.querySelector('input').disabled = !active;
        row.querySelector('input').required = active && index === 0;
        row.querySelector('[data-remove-assignment-location]').disabled = !active || rows.length === 1;
    });
    group.querySelector('[data-add-assignment-location]').disabled = !active;
}
document.querySelectorAll('[data-assignment-locations]').forEach((group) => {
    group.addEventListener('click', (event) => {
        const removeButton = event.target.closest('[data-remove-assignment-location]');
        if (removeButton) {
            const rows = group.querySelectorAll('[data-assignment-location-row]');
            if (rows.length > 1) {
                removeButton.closest('[data-assignment-location-row]').remove();
                syncAssignmentLocationGroup(group);
            }
            return;
        }

        if (event.target.closest('[data-add-assignment-location]')) {
            const firstRow = group.querySelector('[data-assignment-location-row]');
            const newRow = firstRow.cloneNode(true);
            const input = newRow.querySelector('input');
            input.value = '';
            input.addEventListener('input', () => {
                input.value = input.value.toLocaleUpperCase('id-ID');
            });
            group.querySelector('.assignment-location-list').append(newRow);
            syncAssignmentLocationGroup(group);
        }
    });
    syncAssignmentLocationGroup(group);
});
const peopleCount = document.getElementById('jumlah-tka');
peopleCount.addEventListener('change', () => {
    document.querySelectorAll('[data-person-card]').forEach((card, index) => {
        const active = index < Number(peopleCount.value);
        card.hidden = !active;
        card.querySelectorAll('input, select, textarea').forEach((control) => {
            control.disabled = !active;
            control.required = active && !control.closest('[data-assignment-location-row]');
            if (control._flatpickr && control._flatpickr.altInput) {
                control._flatpickr.altInput.disabled = !active;
            }
        });
        card.querySelectorAll('[data-assignment-locations]').forEach(syncAssignmentLocationGroup);
    });
});
</script>
<script src="assets/submission-summary.js"></script>
</body>
</html>
