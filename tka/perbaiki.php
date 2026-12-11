<?php
declare(strict_types=1);

require __DIR__ . '/includes/app.php';

$user = current_user();
if (!$user || ($user['role'] ?? '') !== 'user' || ($user['account_status'] ?? 'active') !== 'active') {
    header('Location: index.php');
    exit;
}

$documentId = trim($_GET['id'] ?? $_POST['id'] ?? '');
$query = db()->prepare('SELECT * FROM documents WHERE id = ? AND user_id = ? AND status = ?');
$query->execute([$documentId, $user['id'], 'Perlu Diperbaiki']);
$document = $query->fetch();
if (!$document) {
    http_response_code(404);
    exit('Pengajuan tidak ditemukan atau tidak sedang menunggu perbaikan.');
}

$isAccommodation = in_array($document['type'], ['Pencatatan Lainnya', 'Pencatatan Kunjungan WNA'], true);
$isApplication = in_array($document['type'], ['Pencatatan Baru', 'Perpanjangan', 'Pencatatan Lainnya', 'Pencatatan Kunjungan WNA', 'Program Partners/Kerjasama'], true);
$usesCompanyProfile = in_array($document['type'], ['Pencatatan Baru', 'Perpanjangan'], true);
$profileQuery = db()->prepare(
    'SELECT perusahaan, alamat_perusahaan, kab_kota_perusahaan, kecamatan_perusahaan, desa_kelurahan_perusahaan
     FROM users WHERE id = ? AND role = ?'
);
$profileQuery->execute([$user['id'], 'user']);
$companyProfile = $profileQuery->fetch() ?: [];
$companyProfileFields = [
    'sponsor' => trim((string) ($companyProfile['perusahaan'] ?? '')),
    'alamat_pt' => trim((string) ($companyProfile['alamat_perusahaan'] ?? '')),
    'kab_kota_perusahaan' => trim((string) ($companyProfile['kab_kota_perusahaan'] ?? '')),
    'kecamatan_perusahaan' => trim((string) ($companyProfile['kecamatan_perusahaan'] ?? '')),
    'desa_kelurahan_perusahaan' => trim((string) ($companyProfile['desa_kelurahan_perusahaan'] ?? '')),
];
$applicationFields = $isApplication ? (tka_application_for_document($documentId) ?? []) : [];
$expiredRecord = $applicationFields['_surat_pencatatan_lama'] ?? null;
$photoAttachment = $applicationFields['_foto_tka'] ?? null;
unset($applicationFields['_surat_pencatatan_lama'], $applicationFields['_foto_tka']);
$originalApplicationFields = $applicationFields;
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
    'maksud_kedatangan' => ['Maksud Kedatangan', $usesCompanyProfile ? 'purpose' : 'textarea'],
    'alamat_rumah_kantor' => ['Alamat Rumah / Kantor di Indonesia', 'textarea'],
    'alamat_kabupaten_kota' => ['Kabupaten/Kota Tempat Tinggal', 'region'],
    'alamat_kecamatan' => ['Kecamatan Tempat Tinggal', 'region'],
    'alamat_desa_kelurahan' => ['Desa/Kelurahan Tempat Tinggal', 'region'],
    'sponsor' => ['Sponsor / Perusahaan', 'text'],
    'alamat_pt' => ['Alamat Perusahaan', 'textarea'],
];
if ($usesCompanyProfile) {
    $fieldDefinitions += [
        'kab_kota_perusahaan' => ['Kabupaten/Kota Perusahaan', 'text'],
        'kecamatan_perusahaan' => ['Kecamatan Perusahaan', 'text'],
        'desa_kelurahan_perusahaan' => ['Desa/Kelurahan Perusahaan', 'text'],
    ];
}
$applicationLetterDefinitions = [
    'nomor_surat_perusahaan' => 'Nomor Surat Perusahaan',
    'tanggal_surat' => 'Tanggal Surat',
    'perihal_surat' => 'Perihal Surat',
];
$countryOptions = [
    'Afghanistan','Albania','Algeria','Andorra','Angola','Antigua and Barbuda','Argentina','Armenia','Australia','Austria','Azerbaijan','Bahamas','Bahrain','Bangladesh','Barbados','Belarus','Belgium','Belize','Benin','Bhutan','Bolivia','Bosnia and Herzegovina','Botswana','Brazil','Brunei','Bulgaria','Burkina Faso','Burundi','Cabo Verde','Cambodia','Cameroon','Canada','Central African Republic','Chad','Chile','China','Colombia','Comoros','Congo (Republic of the Congo)','Costa Rica','Croatia','Cuba','Cyprus','Czech Republic','Democratic Republic of the Congo','Denmark','Djibouti','Dominica','Dominican Republic','Ecuador','Egypt','El Salvador','Equatorial Guinea','Eritrea','Estonia','Eswatini','Ethiopia','Fiji','Finland','France','Gabon','Gambia','Georgia','Germany','Ghana','Greece','Grenada','Guatemala','Guinea','Guinea-Bissau','Guyana','Haiti','Honduras','Hungary','Iceland','India','Indonesia','Iran','Iraq','Ireland','Israel','Italy','Jamaica','Japan','Jordan','Kazakhstan','Kenya','Kiribati','Kosovo','Kuwait','Kyrgyzstan','Laos','Latvia','Lebanon','Lesotho','Liberia','Libya','Liechtenstein','Lithuania','Luxembourg','Madagascar','Malawi','Malaysia','Maldives','Mali','Malta','Marshall Islands','Mauritania','Mauritius','Mexico','Micronesia','Moldova','Monaco','Mongolia','Montenegro','Morocco','Mozambique','Myanmar','Namibia','Nauru','Nepal','Netherlands','New Zealand','Nicaragua','Niger','Nigeria','North Korea','North Macedonia','Norway','Oman','Pakistan','Palau','Palestine','Panama','Papua New Guinea','Paraguay','Peru','Philippines','Poland','Portugal','Qatar','Romania','Russia','Rwanda','Saint Kitts and Nevis','Saint Lucia','Saint Vincent and the Grenadines','Samoa','San Marino','Sao Tome and Principe','Saudi Arabia','Senegal','Serbia','Seychelles','Sierra Leone','Singapore','Slovakia','Slovenia','Solomon Islands','Somalia','South Africa','South Korea','South Sudan','Spain','Sri Lanka','Sudan','Suriname','Sweden','Switzerland','Syria','Taiwan','Tajikistan','Tanzania','Thailand','Timor-Leste','Togo','Tonga','Trinidad and Tobago','Tunisia','Turkey','Turkmenistan','Tuvalu','Uganda','Ukraine','United Arab Emirates','United Kingdom','United States','Uruguay','Uzbekistan','Vanuatu','Vatican City','Venezuela','Vietnam','Yemen','Zambia','Zimbabwe'
];
$countryOptions = require __DIR__ . '/includes/countries.php';
if ($isAccommodation) {
    $fieldDefinitions = [
        'tujuan_kunjungan' => ['Tujuan kunjungan', 'select'],
        'tujuan_kunjungan_lainnya' => ['Tujuan kunjungan lainnya', 'text'],
        'tanggal_mulai' => ['Tanggal mulai', 'date'],
        'tanggal_selesai' => ['Tanggal selesai', 'date'],
    ];
}
$oldFields = $applicationFields;
if ($usesCompanyProfile) {
    foreach ($companyProfileFields as $key => $value) {
        $oldFields[$key] = $value;
    }
    $savedPurpose = trim((string) ($oldFields['maksud_kedatangan'] ?? ''));
    $oldFields['maksud_kedatangan_pilihan'] = in_array($savedPurpose, ['BEKERJA', 'INVESTOR'], true)
        ? $savedPurpose
        : ($savedPurpose !== '' ? 'LAINNYA' : '');
    $oldFields['maksud_kedatangan_lainnya'] = $oldFields['maksud_kedatangan_pilihan'] === 'LAINNYA'
        ? $savedPurpose
        : '';
}
$error = null;
$success = take_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $submittedFields = $_POST['fields'] ?? [];
    if ($isApplication) {
        $oldFields = [];
        if (is_array($submittedFields)) {
            if (!$isAccommodation) {
                foreach ($applicationLetterDefinitions as $key => $_label) {
                    $value = $submittedFields[$key] ?? '';
                    $oldFields[$key] = is_string($value) ? trim($value) : '';
                }
            }
            foreach ($fieldDefinitions as $key => $_definition) {
                if ($usesCompanyProfile && array_key_exists($key, $companyProfileFields)) {
                    continue;
                }
                $value = $submittedFields[$key] ?? '';
                $oldFields[$key] = is_string($value) ? trim($value) : '';
                if ($key === 'warga_negara') {
                    $oldFields[$key] = normalize_tka_country($oldFields[$key]);
                }
            }
            if ($usesCompanyProfile) {
                foreach ($companyProfileFields as $key => $value) {
                    $oldFields[$key] = $value;
                }
                $purposeChoice = is_string($submittedFields['maksud_kedatangan_pilihan'] ?? null)
                    ? trim($submittedFields['maksud_kedatangan_pilihan'])
                    : '';
                $purposeOther = is_string($submittedFields['maksud_kedatangan_lainnya'] ?? null)
                    ? trim($submittedFields['maksud_kedatangan_lainnya'])
                    : '';
                $oldFields['maksud_kedatangan_pilihan'] = $purposeChoice;
                $oldFields['maksud_kedatangan_lainnya'] = $purposeOther;
                $oldFields['maksud_kedatangan'] = $purposeChoice === 'LAINNYA' ? $purposeOther : $purposeChoice;
            }
        }
        if (!$isAccommodation && !$error) {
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
        }
        foreach ($fieldDefinitions as $key => [$label, $type]) {
            if ($error) {
                break;
            }
            if ($type === 'purpose') {
                $purposeChoice = $oldFields['maksud_kedatangan_pilihan'] ?? '';
                $purposeOther = trim((string) ($oldFields['maksud_kedatangan_lainnya'] ?? ''));
                if (!in_array($purposeChoice, ['BEKERJA', 'INVESTOR', 'LAINNYA'], true)) {
                    $error = 'Pilih Maksud Kedatangan Yang Tersedia.';
                } elseif ($purposeChoice === 'LAINNYA' && $purposeOther === '') {
                    $error = 'Mohon Isi Maksud Kedatangan Lainnya.';
                } else {
                    $oldFields['maksud_kedatangan'] = $purposeChoice === 'LAINNYA' ? $purposeOther : $purposeChoice;
                }
                continue;
            }
            if (($oldFields[$key] ?? '') === '') {
                if ($isAccommodation && $key === 'tujuan_kunjungan_lainnya' && ($oldFields['tujuan_kunjungan'] ?? '') !== 'Lainnya') {
                    continue;
                }
                $error = 'Mohon lengkapi isian ' . $label . '.';
                break;
            }
            if ($isAccommodation && $key === 'tujuan_kunjungan' && !in_array($oldFields[$key], ['Berlibur', 'Penelitian', 'Kunjungan Keluarga', 'Mahasiswa Asing', 'Bekerja', 'Dinas Kenegaraan', 'Lainnya'], true)) {
                $error = 'Pilihan tujuan kunjungan tidak valid.';
                break;
            }
            if (!$isAccommodation && $key === 'jenis_kelamin' && !in_array($oldFields[$key], ['Laki-laki', 'Perempuan'], true)) {
                $error = 'Pilihan jenis kelamin tidak valid.';
                break;
            }
            if (
                $type === 'country'
                && !in_array($oldFields[$key], $countryOptions, true)
                && $oldFields[$key] !== normalize_tka_country((string) ($originalApplicationFields[$key] ?? ''))
            ) {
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
            if ($isAccommodation && ($oldFields['tujuan_kunjungan'] ?? '') !== 'Lainnya') {
                $oldFields['tujuan_kunjungan_lainnya'] = '';
            }
        }
        if ($isAccommodation && !$error && $oldFields['tanggal_selesai'] < $oldFields['tanggal_mulai']) {
            $error = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
        }
    }

    $fileInputs = [];
    if ($isAccommodation) {
        $fileInputs['passport'] = [
            'label' => 'Paspor PDF',
            'required' => false,
            'current_name' => $document['name'],
            'current_stored_name' => $document['stored_name'],
        ];
    } elseif ($isApplication) {
        $fileInputs['surat_perusahaan'] = [
            'label' => 'Surat permohonan perusahaan',
            'required' => false,
            'current_name' => $document['name'],
            'current_stored_name' => $document['stored_name'],
        ];
        if ($document['type'] === 'Perpanjangan') {
            $fileInputs['surat_pencatatan_lama'] = [
                'label' => 'Surat pencatatan lama',
                'required' => false,
                'current_name' => is_array($expiredRecord) ? ($expiredRecord['original_name'] ?? 'Surat pencatatan lama') : 'Surat pencatatan lama',
                'current_stored_name' => is_array($expiredRecord) ? ($expiredRecord['stored_name'] ?? '') : '',
            ];
        }
        if (in_array($document['type'], ['Pencatatan Baru', 'Perpanjangan'], true)) {
            $fileInputs['foto_tka'] = [
                'label' => 'Foto TKA',
                'required' => false,
                'image' => true,
                'current_name' => is_array($photoAttachment) ? ($photoAttachment['original_name'] ?? 'Foto TKA') : 'Belum ada foto',
                'current_stored_name' => is_array($photoAttachment) ? ($photoAttachment['stored_name'] ?? '') : '',
            ];
        }
    } else {
        $fileInputs['document'] = [
            'label' => 'Berkas pengajuan',
            'required' => true,
            'current_name' => $document['name'],
            'current_stored_name' => $document['stored_name'],
        ];
    }

    $newFiles = [];
    foreach ($fileInputs as $inputName => $definition) {
        $file = $_FILES[$inputName] ?? null;
        if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
            if ($definition['required'] && !$error) {
                $error = 'Silakan unggah berkas pengganti untuk ' . $definition['label'] . '.';
            }
            continue;
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'Berkas ' . $definition['label'] . ' gagal diunggah. Silakan coba kembali.';
            break;
        }
        if (!is_uploaded_file($file['tmp_name']) || $file['size'] > 5 * 1024 * 1024) {
            $error = 'Berkas ' . $definition['label'] . ' tidak valid atau melebihi 5 MB.';
            break;
        }

        if (!empty($definition['image'])) {
            if (!is_valid_tka_photo_upload($file)) {
                $error = 'Foto TKA harus berupa JPG atau PNG valid, maksimal 5 MB.';
                break;
            }
            $photoMime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $newFiles[$inputName] = [
                'temporary_path' => $file['tmp_name'],
                'original_name' => basename($file['name']),
                'extension' => $photoMime === 'image/png' ? 'png' : 'jpg',
                'format' => $photoMime,
                'size' => (int) $file['size'],
            ];
            continue;
        }

        if (!is_valid_pdf_upload($file)) {
            $error = 'Berkas ' . $definition['label'] . ' harus berupa PDF valid tanpa ekstensi tambahan dan maksimal 5 MB.';
            break;
        }
        $newFiles[$inputName] = [
            'temporary_path' => $file['tmp_name'],
            'original_name' => basename($file['name']),
            'extension' => 'pdf',
            'format' => 'PDF',
            'size' => (int) $file['size'],
        ];
    }

    if (!$error && $isApplication && !$newFiles && $oldFields === $originalApplicationFields) {
        $error = 'Ubah data formulir atau unggah minimal satu berkas pengganti sebelum mengirim perbaikan.';
    }

    if (!$error) {
        foreach ($newFiles as $inputName => &$newFile) {
            $newFile['stored_name'] = bin2hex(random_bytes(12)) . '.' . $newFile['extension'];
            $storageDirectory = $inputName === 'foto_tka' ? TKA_PHOTO_DIR : UPLOAD_DIR;
            $newFile['path'] = $storageDirectory . '/' . $newFile['stored_name'];
            if (!move_uploaded_file($newFile['temporary_path'], $newFile['path'])) {
                foreach ($newFiles as $savedFile) {
                    if (isset($savedFile['path']) && is_file($savedFile['path'])) {
                        unlink($savedFile['path']);
                    }
                }
                $error = 'Berkas perbaikan tidak dapat disimpan. Silakan coba kembali.';
                break;
            }
        }
        unset($newFile);
    }

    if (!$error) {
        try {
            $fieldsJson = null;
            if ($isApplication) {
                $fieldsWithAttachment = $oldFields;
                if ($usesCompanyProfile) {
                    unset($fieldsWithAttachment['maksud_kedatangan_pilihan'], $fieldsWithAttachment['maksud_kedatangan_lainnya']);
                }
                if ($document['type'] === 'Perpanjangan') {
                    $fieldsWithAttachment['_surat_pencatatan_lama'] = [
                        'stored_name' => $newFiles['surat_pencatatan_lama']['stored_name'] ?? ($expiredRecord['stored_name'] ?? ''),
                        'original_name' => $newFiles['surat_pencatatan_lama']['original_name'] ?? ($expiredRecord['original_name'] ?? ''),
                    ];
                }
                if (in_array($document['type'], ['Pencatatan Baru', 'Perpanjangan'], true)) {
                    $fieldsWithAttachment['_foto_tka'] = [
                        'stored_name' => $newFiles['foto_tka']['stored_name'] ?? ($photoAttachment['stored_name'] ?? ''),
                        'original_name' => $newFiles['foto_tka']['original_name'] ?? ($photoAttachment['original_name'] ?? ''),
                        'mime' => $newFiles['foto_tka']['format'] ?? ($photoAttachment['mime'] ?? ''),
                    ];
                }
                $fieldsJson = json_encode($fieldsWithAttachment, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            }
        } catch (JsonException $exception) {
            foreach ($newFiles as $newFile) {
                if (isset($newFile['path']) && is_file($newFile['path'])) {
                    unlink($newFile['path']);
                }
            }
            $error = 'Data formulir tidak dapat diproses. Periksa kembali isian Anda.';
        }
    }

    if (!$error) {
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $primaryFileInput = $isAccommodation ? 'passport' : ($isApplication ? 'surat_perusahaan' : 'document');
            if (isset($newFiles[$primaryFileInput])) {
                $primary = $newFiles[$primaryFileInput];
                $updateDocument = $pdo->prepare('UPDATE documents SET name = ?, stored_name = ?, format = ?, size = ?, status = ?, admin_note = NULL, reviewed_at = NULL, created_at = ? WHERE id = ? AND user_id = ? AND status = ?');
                $updateDocument->execute([
                    $primary['original_name'],
                    $primary['stored_name'],
                    $primary['format'],
                    $primary['size'],
                    'Sedang Ditinjau',
                    date('Y-m-d H:i:s'),
                    $documentId,
                    $user['id'],
                    'Perlu Diperbaiki',
                ]);
            } else {
                $updateDocument = $pdo->prepare('UPDATE documents SET status = ?, admin_note = NULL, reviewed_at = NULL, created_at = ? WHERE id = ? AND user_id = ? AND status = ?');
                $updateDocument->execute(['Sedang Ditinjau', date('Y-m-d H:i:s'), $documentId, $user['id'], 'Perlu Diperbaiki']);
            }
            if ($updateDocument->rowCount() !== 1) {
                throw new RuntimeException('Pengajuan tidak lagi menunggu perbaikan.');
            }
            if ($isApplication) {
                $updateApplication = $pdo->prepare('UPDATE tka_applications SET fields_json = ? WHERE document_id = ? AND user_id = ?');
                $updateApplication->execute([$fieldsJson, $documentId, $user['id']]);
                $applicationExists = $pdo->prepare('SELECT 1 FROM tka_applications WHERE document_id = ? AND user_id = ?');
                $applicationExists->execute([$documentId, $user['id']]);
                if (!$applicationExists->fetchColumn()) {
                    throw new RuntimeException('Data formulir pengajuan tidak ditemukan.');
                }
            }
            $pdo->commit();

            $oldStoredNames = [];
            if (isset($newFiles[$primaryFileInput])) {
                $oldStoredNames[] = $document['stored_name'];
            }
            if (isset($newFiles['surat_pencatatan_lama']) && is_array($expiredRecord) && !empty($expiredRecord['stored_name'])) {
                $oldStoredNames[] = $expiredRecord['stored_name'];
            }
            if (isset($newFiles['foto_tka']) && is_array($photoAttachment) && !empty($photoAttachment['stored_name'])) {
                $oldPhotoPath = TKA_PHOTO_DIR . '/' . basename((string) $photoAttachment['stored_name']);
                if (is_file($oldPhotoPath)) {
                    unlink($oldPhotoPath);
                }
            }
            foreach ($oldStoredNames as $oldStoredName) {
                $oldPath = UPLOAD_DIR . '/' . basename($oldStoredName);
                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }
            flash('success', 'Perbaikan berhasil dikirim. Pengajuan kembali berstatus Sedang Ditinjau.');
            header('Location: index.php');
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($newFiles as $newFile) {
                if (isset($newFile['path']) && is_file($newFile['path'])) {
                    unlink($newFile['path']);
                }
            }
            error_log('Perbaikan pengajuan gagal disimpan: ' . $exception->getMessage());
            $error = 'Perbaikan belum dapat disimpan. Silakan coba kembali atau hubungi administrator.';
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Perbaiki Pengajuan | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="assets/img/logo_bakesbangpol_2026.png">
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="assets/user.css">
    <link rel="stylesheet" href="assets/user-contrast.css">
    <link rel="stylesheet" href="assets/modern.css">
    <link rel="stylesheet" href="assets/country-combobox.css">
    <link rel="stylesheet" href="assets/indonesia-region-combobox.css">
    <style>
        .brand-logo{width:38px;height:38px;object-fit:contain;border-radius:50%;background:#fff;padding:2px}
        .repair-note{padding:18px 20px;margin-bottom:22px;border:1px solid #efc4bd;border-left:4px solid #b84f36;border-radius:6px;background:#fff5f3}
        .repair-note strong{display:block;margin-bottom:6px;color:#8d3026}
        .repair-note p{margin:0;color:#713c35;line-height:1.7;white-space:pre-wrap}
        .repair-file{margin-top:22px;padding:18px;border:1px solid #d5e2f0;background:#f5f9fe;border-radius:8px}
        .repair-file h3{color:#0b376d}
        .repair-file p{font-size:12px;line-height:1.6}
        .repair-file label{margin-top:14px}
    </style>
    <style>
        .new-form-page{max-width:1120px;margin:auto;padding:36px 24px 70px}
        .new-form-top{display:flex;align-items:center;justify-content:space-between;gap:18px;margin-bottom:25px}
        .new-form-top a{color:#1559a6;font-size:12px;font-weight:800}
        .form-intro{margin-bottom:22px}
        .tka-form-card{padding:28px;background:#fff;border:1px solid #d5e2f0;border-radius:10px;box-shadow:0 12px 28px rgba(25,69,112,.06)}
        .form-section-heading{margin:4px 0 20px}
        .form-section-heading h2{color:#0b376d}
        .tka-fields{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px 20px}
        .tka-fields label{margin:0}
        .tka-fields .wide{grid-column:1/-1}
        .tka-fields input,.tka-fields select,.tka-fields textarea{width:100%;padding:12px 14px;border:1px solid #d6e0da;border-radius:10px;background:#fff;color:#15304d;font:14px Manrope,sans-serif;box-shadow:0 1px 2px rgba(16,24,40,.03);transition:border-color .2s ease,box-shadow .2s ease,transform .2s ease}
        .tka-fields input:focus,.tka-fields select:focus,.tka-fields textarea:focus{outline:none;border-color:#2c7be5;box-shadow:0 0 0 4px rgba(44,123,229,.12)}
        .tka-fields textarea{min-height:96px;resize:vertical}
        .signature-upload{margin-top:26px;padding:22px;border:1px solid #d5e2f0;background:#f5f9fe;border-radius:8px}
        .signature-upload h3{color:#0b376d}
        .signature-upload p{font-size:12px;line-height:1.7}
        .signature-upload input{width:100%;background:white}
        .form-actions{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-top:24px}
        .form-actions .button{min-width:220px}
        .form-note{font-size:11px;color:#718079;line-height:1.6}
        .required-mark{color:#b84f36}
        .tka-form-card .alert:first-child{margin-top:0}
        .modern-date-field{background-image:linear-gradient(135deg,#f8fbff,#edf5ff);background-size:20px 20px;background-position:calc(100% - 12px) center;background-repeat:no-repeat;cursor:pointer}
        .modern-date-field::-webkit-calendar-picker-indicator{filter:invert(.5) sepia(1) saturate(2.5) hue-rotate(180deg) brightness(.9)}
        .flatpickr-calendar{max-width:320px!important;width:320px!important}
        .flatpickr-months{padding:0 8px}
        .flatpickr-current-month{padding-top:4px}
        .flatpickr-current-month .cur-month{font-size:1.05rem!important;font-weight:700}
        .flatpickr-monthSelect-months,.flatpickr-current-month .numInputWrapper{max-width:100%}
        .flatpickr-monthDropdown-months{font-size:1rem}
        .flatpickr-weekdays{height:26px}
        .flatpickr-days{width:100%}
        .flatpickr-day{max-width:40px}
        @media(max-width:640px){
            .new-form-page{padding:25px 15px 45px}
            .new-form-top{align-items:flex-start}
            .tka-form-card{padding:20px}
            .tka-fields{grid-template-columns:1fr}
            .tka-fields .wide{grid-column:auto}
            .form-actions{align-items:stretch;flex-direction:column}
            .form-actions .button{width:100%}
            .flatpickr-calendar{width:100%!important;max-width:100%!important}
        }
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
    <div class="new-form-top"><div><p class="eyebrow">Perlu perbaikan · <?= e($document['type']) ?></p><h1>Perbaiki pengajuan</h1><p class="muted"><?= e($document['name']) ?></p></div><a href="index.php">← Kembali ke dashboard</a></div>
    <?php if ($document['admin_note']): ?><section class="repair-note"><strong>Catatan dari admin</strong><p><?= e($document['admin_note']) ?></p></section><?php endif; ?>
    <div class="form-intro"><p class="muted">Perbarui data dan dokumen sesuai catatan perbaikan. Data perusahaan yang terkunci mengikuti Profil Akun.</p></div>
    <?php if ($success): ?><div class="alert <?= e($success['type']) ?>"><?= e($success['message']) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="tka-form-card">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="id" value="<?= e($documentId) ?>">
        <?php if ($isApplication): ?>
            <?php if (!$isAccommodation): ?>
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
            <?php endif; ?>
            <?php if ($usesCompanyProfile): ?>
                <section class="signature-upload">
                    <p class="eyebrow">Data yang dimohonkan</p>
                    <h3>Identitas Tenaga Kerja Asing</h3>
                    <div class="tka-fields">
            <?php else: ?>
                <div class="form-section-heading"><p class="eyebrow">Data pengajuan</p><h2>Periksa dan perbarui data TKA</h2></div>
                <div class="tka-fields">
            <?php endif; ?>
                <?php if ($isAccommodation): ?>
                    <label>Tujuan kunjungan
                        <select name="fields[tujuan_kunjungan]" id="repairPurpose" required>
                            <?php foreach (['Berlibur', 'Penelitian', 'Kunjungan Keluarga', 'Mahasiswa Asing', 'Bekerja', 'Dinas Kenegaraan', 'Lainnya'] as $purpose): ?>
                                <option value="<?= e($purpose) ?>" <?= ($oldFields['tujuan_kunjungan'] ?? '') === $purpose ? 'selected' : '' ?>><?= e($purpose) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label id="repairOtherPurposeLabel" <?= ($oldFields['tujuan_kunjungan'] ?? '') === 'Lainnya' ? '' : 'hidden' ?>>Tujuan kunjungan lainnya
                        <input type="text" name="fields[tujuan_kunjungan_lainnya]" id="repairOtherPurpose" value="<?= e($oldFields['tujuan_kunjungan_lainnya'] ?? '') ?>" <?= ($oldFields['tujuan_kunjungan'] ?? '') === 'Lainnya' ? 'required' : 'disabled' ?>>
                    </label>
                    <?php foreach (['tanggal_mulai' => 'Tanggal mulai', 'tanggal_selesai' => 'Tanggal selesai'] as $key => $label): ?>
                        <label><?= e($label) ?><input type="text" class="modern-date-field" name="fields[<?= e($key) ?>]" value="<?= e($oldFields[$key] ?? '') ?>" placeholder="Pilih tanggal" required></label>
                    <?php endforeach; ?>
                <?php else: ?>
                    <?php foreach ($fieldDefinitions as $key => [$label, $type]): ?>
                        <?php if ($usesCompanyProfile && $key === 'sponsor'): ?>
                            </div>
                        </section>
                        <section class="signature-upload">
                            <p class="eyebrow">Data perusahaan</p>
                            <h3>Profil Perusahaan</h3>
                            <div class="tka-fields">
                        <?php endif; ?>
                        <?php if ($usesCompanyProfile && array_key_exists($key, $companyProfileFields)): ?>
                            <label class="<?= $key === 'alamat_pt' ? 'wide ' : '' ?>company-profile-field">
                                <?= e($label) ?> <span class="required-mark">*</span>
                                <?php if ($key === 'alamat_pt'): ?>
                                    <textarea rows="3" disabled><?= e($companyProfileFields[$key]) ?></textarea>
                                <?php else: ?>
                                    <input type="text" value="<?= e($companyProfileFields[$key]) ?>" disabled>
                                <?php endif; ?>
                                <small>Diambil dari profil akun. Ubah melalui menu Edit Profil.</small>
                            </label>
                        <?php else: ?>
                        <label class="<?= $type === 'textarea' ? 'wide' : '' ?>">
                            <?= e($label) ?> <span class="required-mark">*</span>
                            <?php if ($type === 'purpose'): ?>
                                <select id="purpose-choice" name="fields[maksud_kedatangan_pilihan]" required>
                                    <option value="">Pilih Maksud Kedatangan</option>
                                    <?php foreach (['BEKERJA', 'INVESTOR', 'LAINNYA'] as $option): ?>
                                        <option value="<?= e($option) ?>" <?= ($oldFields['maksud_kedatangan_pilihan'] ?? '') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="text" id="purpose-other" name="fields[maksud_kedatangan_lainnya]" value="<?= e($oldFields['maksud_kedatangan_lainnya'] ?? '') ?>" placeholder="Tuliskan Maksud Kedatangan" <?= ($oldFields['maksud_kedatangan_pilihan'] ?? '') === 'LAINNYA' ? 'required' : 'hidden disabled' ?>>
                            <?php elseif ($type === 'textarea'): ?>
                                <textarea name="fields[<?= e($key) ?>]" rows="3" required><?= e($oldFields[$key] ?? '') ?></textarea>
                            <?php elseif ($type === 'select'): ?>
                                <select name="fields[<?= e($key) ?>]" required>
                                    <option value="">Pilih jenis kelamin</option>
                                    <?php foreach (['Laki-laki', 'Perempuan'] as $option): ?>
                                        <option value="<?= e($option) ?>" <?= ($oldFields[$key] ?? '') === $option ? 'selected' : '' ?>><?= e($option) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php elseif ($type === 'country'): ?>
                                <?php $countryListId = 'repair-country-list-' . $key; ?>
                                <div class="country-combobox">
                                    <input type="text" id="<?= e($key) ?>" name="fields[<?= e($key) ?>]" value="<?= e(normalize_tka_country((string) ($oldFields[$key] ?? '')) ) ?>" data-country-combobox data-countries="<?= e(json_encode($countryOptions, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) ?>" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="<?= e($countryListId) ?>" placeholder="Ketik untuk mencari negara" autocomplete="off" required>
                                    <div id="<?= e($countryListId) ?>" class="country-combobox-options" role="listbox" hidden></div>
                                </div>
                            <?php elseif ($type === 'region'): ?>
                                <?php
                                $regionLevel = $key === 'alamat_kabupaten_kota' ? 'regency' : ($key === 'alamat_kecamatan' ? 'district' : 'village');
                                $regionListId = 'repair-region-list-' . $key;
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
                <?php endif; ?>
            <?php if ($usesCompanyProfile): ?>
                    </div>
                </section>
            <?php else: ?>
                </div>
            <?php endif; ?>
            <?php if ($isAccommodation): ?>
                <section class="repair-file">
                    <h3>Paspor PDF</h3>
                    <p>Berkas saat ini: <strong><?= e($document['name']) ?></strong>. Unggah PDF pengganti jika perlu diperbaiki. Maksimal 5 MB.</p>
                    <label>Paspor pengganti<input type="file" name="passport" accept=".pdf,application/pdf"></label>
                </section>
            <?php else: ?>
                <section class="repair-file">
                    <h3>Surat permohonan perusahaan</h3>
                    <p>Berkas saat ini: <strong><?= e($document['name']) ?></strong>. Unggah PDF pengganti jika perlu diperbaiki. Maksimal 5 MB.</p>
                    <label>PDF pengganti<input type="file" name="surat_perusahaan" accept=".pdf,application/pdf"></label>
                </section>
            <?php endif; ?>
            <?php if ($document['type'] === 'Perpanjangan'): ?>
                <section class="repair-file">
                    <h3>Surat pencatatan lama</h3>
                    <p>Berkas saat ini: <strong><?= e(is_array($expiredRecord) ? ($expiredRecord['original_name'] ?? 'Tidak diketahui') : 'Tidak tersedia') ?></strong>. Unggah PDF pengganti jika perlu diperbaiki. Maksimal 5 MB.</p>
                    <label>PDF pengganti<input type="file" name="surat_pencatatan_lama" accept=".pdf,application/pdf"></label>
                </section>
            <?php endif; ?>
            <?php if (in_array($document['type'], ['Pencatatan Baru', 'Perpanjangan'], true)): ?>
                <section class="repair-file">
                    <h3>Foto TKA</h3>
                    <p>Foto saat ini: <strong><?= e(is_array($photoAttachment) ? ($photoAttachment['original_name'] ?? 'Foto TKA') : 'Belum ada foto') ?></strong>. Unggah foto pengganti jika perlu diperbarui. Format JPG atau PNG, maksimal 5 MB.</p>
                    <label>Foto TKA pengganti<input type="file" name="foto_tka" accept=".jpg,.jpeg,.png,image/jpeg,image/png"></label>
                </section>
            <?php endif; ?>
            <div class="form-actions"><span class="form-note">Ubah data formulir atau unggah minimal satu berkas pengganti.</span><button class="button button-primary" type="submit">Kirim perbaikan <span>→</span></button></div>
        <?php else: ?>
            <div class="form-section-heading"><p class="eyebrow">Berkas pengajuan</p><h2>Unggah dokumen yang sudah diperbaiki</h2></div>
            <section class="repair-file">
                <p>Berkas saat ini: <strong><?= e($document['name']) ?></strong>. Hanya PDF valid, maksimal 5 MB.</p>
                <label>Berkas pengganti<input type="file" name="document" accept=".pdf,application/pdf" required></label>
            </section>
            <div class="form-actions"><span class="form-note">Setelah dikirim, pengajuan kembali ke status Sedang Ditinjau.</span><button class="button button-primary" type="submit">Kirim perbaikan <span>→</span></button></div>
        <?php endif; ?>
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
<?php if ($isAccommodation): ?><script>
    const repairPurpose = document.getElementById('repairPurpose');
    const repairOtherPurposeLabel = document.getElementById('repairOtherPurposeLabel');
    const repairOtherPurpose = document.getElementById('repairOtherPurpose');
    repairPurpose.addEventListener('change', () => {
        const isOther = repairPurpose.value === 'Lainnya';
        repairOtherPurposeLabel.hidden = !isOther;
        repairOtherPurpose.disabled = !isOther;
        repairOtherPurpose.required = isOther;
    });
</script>
<?php endif; ?>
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
if (purposeChoice && purposeOther) {
    purposeChoice.addEventListener('change', () => {
        const isOther = purposeChoice.value === 'LAINNYA';
        purposeOther.hidden = !isOther;
        purposeOther.disabled = !isOther;
        purposeOther.required = isOther;
    });
}
if (<?= $usesCompanyProfile ? 'true' : 'false' ?>) {
    document.addEventListener('DOMContentLoaded', () => {
        const fields = document.querySelectorAll('input[type="text"], input[type="email"], textarea');
        fields.forEach((field) => {
            if (field.name === 'no_whatsapp') {
                field.setAttribute('inputmode', 'numeric');
                field.setAttribute('pattern', '[0-9]+');
                field.addEventListener('input', () => {
                    field.value = field.value.replace(/[^0-9]/g, '');
                });
                return;
            }
            if (field.readOnly) {
                return;
            }
            field.style.textTransform = 'uppercase';
            field.addEventListener('input', () => {
                field.value = field.value.toUpperCase();
            });
        });
    });
}
</script>
<script src="assets/submission-summary.js"></script>
</body>
</html>
