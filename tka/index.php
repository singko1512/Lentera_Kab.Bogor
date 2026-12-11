<?php
require __DIR__ . '/includes/app.php';

if (isset($_GET['logout']) && (current_user()['role'] ?? '') === 'super_admin') {
    session_destroy();
    redirect(app_base_path() . 'admlog/index.php');
}

$appBasePath = app_base_path();
$portalUrl = $appBasePath . 'index.php';
$assetPath = $appBasePath . 'assets/';
$uploadPath = 'upload.php';

if (isset($_GET['logout'])) {
    session_destroy();
    redirect($portalUrl);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'update_profile') {
        $user = require_user();
        $name = trim($_POST['name'] ?? '');
        $jabatan = trim($_POST['jabatan'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $perusahaan = trim((string) ($user['perusahaan'] ?? ''));
        $alamatPerusahaan = trim($_POST['alamat_perusahaan'] ?? '');
        $kabKotaPerusahaan = trim($_POST['kab_kota_perusahaan'] ?? '');
        $kecamatanPerusahaan = trim($_POST['kecamatan_perusahaan'] ?? '');
        $desaKelurahanPerusahaan = trim($_POST['desa_kelurahan_perusahaan'] ?? '');
        $noWhatsapp = trim($_POST['no_whatsapp'] ?? '');
        if (isset($_GET['complete_profile'])) {
            $name = mb_strtoupper($name, 'UTF-8');
            $jabatan = mb_strtoupper($jabatan, 'UTF-8');
            $alamatPerusahaan = mb_strtoupper($alamatPerusahaan, 'UTF-8');
            $kabKotaPerusahaan = mb_strtoupper($kabKotaPerusahaan, 'UTF-8');
            $kecamatanPerusahaan = mb_strtoupper($kecamatanPerusahaan, 'UTF-8');
            $desaKelurahanPerusahaan = mb_strtoupper($desaKelurahanPerusahaan, 'UTF-8');
        }
        $password = $_POST['password'] ?? '';
        $photo = $_FILES['foto_profil'] ?? null;
        $photoName = $user['foto_profil'] ?? '';

        if (
            $name === '' || $jabatan === '' || $email === '' || $perusahaan === ''
            || $alamatPerusahaan === '' || $kabKotaPerusahaan === ''
            || $kecamatanPerusahaan === '' || $desaKelurahanPerusahaan === '' || $noWhatsapp === ''
        ) {
            flash('error', 'Lengkapi semua data profil, termasuk Kabupaten/Kota, Kecamatan, dan Desa/Kelurahan perusahaan.');
            redirect($portalUrl . '?complete_profile=1');
        }
        if ($photo && $photo['error'] === UPLOAD_ERR_OK) {
            if (!is_valid_tka_photo_upload($photo)) {
                flash('error', 'Foto profil harus berupa JPG/PNG dan maksimal 5 MB.');
                redirect($portalUrl . '?complete_profile=1');
            }
            $photoMime = (new finfo(FILEINFO_MIME_TYPE))->file($photo['tmp_name']);
            $photoExtension = $photoMime === 'image/png' ? '.png' : '.jpg';
            $photoName = bin2hex(random_bytes(12)) . $photoExtension;
            $targetPath = __DIR__ . '/uploads/' . $photoName;
            if (!move_uploaded_file($photo['tmp_name'], $targetPath)) {
                flash('error', 'Foto profil gagal disimpan.');
                redirect($portalUrl . '?complete_profile=1');
            }
            if (!empty($user['foto_profil']) && file_exists(__DIR__ . '/uploads/' . basename($user['foto_profil']))) {
                @unlink(__DIR__ . '/uploads/' . basename($user['foto_profil']));
            }
        }

        $sql = 'UPDATE users SET name = ?, jabatan = ?, email = ?, perusahaan = ?, alamat_perusahaan = ?, kab_kota_perusahaan = ?, kecamatan_perusahaan = ?, desa_kelurahan_perusahaan = ?, no_whatsapp = ?, foto_profil = ?';
        $params = [
            $name,
            $jabatan,
            $email,
            $perusahaan,
            $alamatPerusahaan,
            $kabKotaPerusahaan,
            $kecamatanPerusahaan,
            $desaKelurahanPerusahaan,
            $noWhatsapp,
            $photoName,
        ];
        if ($password !== '') {
            $sql .= ', password = ?';
            $params[] = password_hash($password, PASSWORD_DEFAULT);
        }
        $sql .= ' WHERE id = ? AND role = \'user\'';
        $params[] = $user['id'];
        db()->prepare($sql)->execute($params);
        $_SESSION['user'] = find_user_by_username($user['username'], 'user');
        flash('success', 'Profil berhasil diperbarui.');
        redirect($portalUrl);
    }
    $usernameInput = $_POST['username'] ?? '';
    $passwordInput = $_POST['password'] ?? '';
    $username = is_string($usernameInput) ? trim($usernameInput) : '';
    $password = is_string($passwordInput) ? $passwordInput : '';
    $clientIp = login_client_ip();
    $retryAfter = login_rate_limit_remaining($username, $clientIp);
    if ($retryAfter > 0) {
        flash('error', login_rate_limit_message($retryAfter));
        redirect($portalUrl);
    }
    $turnstileTokenInput = $_POST['cf-turnstile-response'] ?? '';
    $turnstileToken = is_string($turnstileTokenInput) ? trim($turnstileTokenInput) : '';
    $turnstileResult = verify_turnstile_token($turnstileToken, 'user_login');
    if ($turnstileResult !== true) {
        if ($turnstileResult === false) {
            $retryAfter = record_login_failure($username, $clientIp, false);
            if ($retryAfter > 0) {
                flash('error', login_rate_limit_message($retryAfter));
                redirect($portalUrl);
            }
        }
        flash('error', $turnstileResult === null
            ? 'Verifikasi keamanan sementara tidak tersedia. Silakan coba kembali nanti.'
            : 'Verifikasi CAPTCHA gagal. Silakan ulangi tantangan.');
        redirect($portalUrl);
    }
    $user = find_user_by_username($username, 'user');
    if ($user && password_verify($password, $user['password'])) {
        clear_account_login_failures($username, $clientIp);
        $status = $user['account_status'] ?? 'active';
        if ($status === 'suspended') {
            flash('error', 'Akun Anda di Suspend, hubungi administrator.');
            redirect($portalUrl);
        }
        if ($status === 'deleted') {
            flash('error', 'Akun portal Anda tidak aktif. Hubungi administrator untuk informasi lebih lanjut.');
            redirect($portalUrl);
        }
        if (in_array($status, ['active', 'limited'], true)) {
            session_regenerate_id(true);
            mark_last_login($user['id']);
            $user['last_login'] = date('Y-m-d H:i:s');
            $_SESSION['user'] = $user;
            if (user_requires_profile_completion($user)) {
                flash('info', 'Silakan lengkapi profil Anda terlebih dahulu sebelum menggunakan portal.');
                redirect($portalUrl . '?complete_profile=1');
            }
            redirect($portalUrl);
        }
    }
    $retryAfter = record_login_failure($username, $clientIp);
    if ($retryAfter > 0) {
        flash('error', login_rate_limit_message($retryAfter));
        redirect($portalUrl);
    }
    flash('error', 'Username atau kata sandi salah.');
    redirect($portalUrl);
}

$user = current_user();
$flash = take_flash();
if ($user && ($user['role'] ?? '') === 'user' && (($user['account_status'] ?? 'active') === 'limited' || isset($_GET['complete_profile']))) {
    $completeProfileOnly = isset($_GET['complete_profile']);
    ?>
    <!doctype html>
    <html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= $completeProfileOnly ? 'Lengkapi Profil' : 'Akses Terbatas' ?> | <?= e(APP_NAME) ?></title>
        <base href="<?= e($appBasePath) ?>">
        <link rel="stylesheet" href="<?= $assetPath ?>style.css">
        <link rel="stylesheet" href="<?= $assetPath ?>public.css">
        <link rel="stylesheet" href="<?= $assetPath ?>modern.css">
        <link rel="stylesheet" href="<?= $assetPath ?>indonesia-region-combobox.css">
        <link rel="stylesheet" href="<?= $assetPath ?>mobile-operator.css">
        <link rel="stylesheet" href="<?= $assetPath ?>email-domain.css">
        <link rel="stylesheet" href="<?= $assetPath ?>ui-refresh.css">
    </head>
    <body class="site-shell user-portal">
        <header class="topbar"><a class="brand" href="<?= e($portalUrl) ?>"><span><strong><?= e(APP_NAME) ?></strong><small>Portal pengguna</small></span></a><a class="logout-link" href="<?= e($portalUrl) ?>?logout=1">Keluar</a></header>
        <main class="dashboard-wrap">
            <?php if ($completeProfileOnly): ?>
                <section class="section-block">
                    <p class="eyebrow">Profil akun</p>
                    <h1>Lengkapi profil Anda</h1>
                    <p class="muted">Akun baru harus melengkapi data profil sebelum dapat mengakses portal.</p>
                    <form method="post" enctype="multipart/form-data" class="stack-form profile-completion-form" style="max-width:760px; margin-top:20px;">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="action" value="update_profile">
                        <?php if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
                        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;">
                            <label>Nama<input type="text" name="name" value="<?= e($user['name'] ?? '') ?>" required></label>
                            <label>Jabatan<input type="text" name="jabatan" value="<?= e($user['jabatan'] ?? '') ?>" required></label>
                            <label>Email<input type="email" name="email" value="<?= e($user['email'] ?? '') ?>" required></label>
                            <label class="company-profile-field">Perusahaan<input type="text" value="<?= e(mb_strtoupper((string) ($user['perusahaan'] ?? ''), 'UTF-8')) ?>" disabled="" style="text-transform: uppercase;"><input type="hidden" name="perusahaan" value="<?= e($user['perusahaan'] ?? '') ?>"><small>Diatur oleh administrator dan tidak dapat diubah.</small></label>
                            <label style="grid-column:1 / -1;">Alamat Perusahaan<textarea name="alamat_perusahaan" rows="3" required><?= e($user['alamat_perusahaan'] ?? '') ?></textarea></label>
                            <label>Kabupaten/Kota Perusahaan<div class="indonesia-region-combobox"><input type="text" id="company-regency-complete" name="kab_kota_perusahaan" value="<?= e($user['kab_kota_perusahaan'] ?? '') ?>" data-indonesia-region="regency" data-indonesia-group="company-complete" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="company-region-list-complete-regency" placeholder="Ketik untuk mencari Kabupaten/Kota" autocomplete="off" required><div id="company-region-list-complete-regency" class="country-combobox-options indonesia-region-combobox-options" role="listbox" hidden></div></div></label>
                            <label>Kecamatan Perusahaan<div class="indonesia-region-combobox"><input type="text" id="company-district-complete" name="kecamatan_perusahaan" value="<?= e($user['kecamatan_perusahaan'] ?? '') ?>" data-indonesia-region="district" data-indonesia-group="company-complete" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="company-region-list-complete-district" placeholder="Ketik untuk mencari Kecamatan" autocomplete="off" required><div id="company-region-list-complete-district" class="country-combobox-options indonesia-region-combobox-options" role="listbox" hidden></div></div></label>
                            <label>Desa/Kelurahan Perusahaan<div class="indonesia-region-combobox"><input type="text" id="company-village-complete" name="desa_kelurahan_perusahaan" value="<?= e($user['desa_kelurahan_perusahaan'] ?? '') ?>" data-indonesia-region="village" data-indonesia-group="company-complete" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="company-region-list-complete-village" placeholder="Ketik untuk mencari Desa/Kelurahan" autocomplete="off" required><div id="company-region-list-complete-village" class="country-combobox-options indonesia-region-combobox-options" role="listbox" hidden></div></div></label>
                            <label>No Whatsapp
                                <div class="mobile-operator-control">
                                    <input type="text" name="no_whatsapp" data-mobile-operator-input value="<?= e($user['no_whatsapp'] ?? '') ?>" placeholder="08xxxxxxxxxx" autocomplete="tel" required>
                                    <span class="mobile-operator-badge" data-mobile-operator-badge role="status" aria-live="polite" aria-atomic="true" hidden><span class="mobile-operator-mark" aria-hidden="true"></span><span class="mobile-operator-name"></span></span>
                                </div>
                                <small class="mobile-operator-hint">Operator dikenali otomatis dari awalan nomor.</small>
                            </label>
                            <label>Foto Profil<input type="file" name="foto_profil" accept=".jpg,.jpeg,.png,image/jpeg,image/png" required></label>
                            <label style="grid-column:1 / -1;">Password baru (opsional)<input type="password" name="password" minlength="8" placeholder="Kosongkan jika tidak diubah"></label>
                        </div>
                        <button class="button button-primary" type="submit">Simpan profil</button>
                    </form>
                    <script>
                        document.querySelectorAll('.profile-completion-form [name="name"], .profile-completion-form [name="jabatan"], .profile-completion-form [name="email"], .profile-completion-form [name="alamat_perusahaan"]').forEach((field) => {
                            field.value = field.value.toLocaleUpperCase('id-ID');
                            field.addEventListener('input', () => {
                                const start = field.selectionStart;
                                const end = field.selectionEnd;
                                field.value = field.value.toLocaleUpperCase('id-ID');
                                if (start !== null && end !== null) field.setSelectionRange(start, end);
                            });
                        });
                    </script>
                </section>
            <?php else: ?>
                <section class="section-block"><p class="eyebrow">Status akun · Limited</p><h1>Akses portal dibatasi</h1><p class="muted">Akun Anda dapat login, tetapi seluruh fitur portal sementara tidak dapat diakses. Silakan hubungi administrator.</p></section>
            <?php endif; ?>
        </main>
        <?php if ($completeProfileOnly): ?><script src="<?= $assetPath ?>mobile-operator.js"></script><script src="<?= $assetPath ?>email-domain.js"></script><script src="<?= $assetPath ?>indonesia-region-combobox.js"></script><?php endif; ?>
    </body>
    </html>
    <?php
    exit;
}
$hour = (int) date('G');
$greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
$loginUsers = array_values(array_filter(
    users(),
    fn (array $item): bool => $item['role'] === 'user' && in_array($item['account_status'] ?? 'active', ['active', 'limited', 'suspended'], true)
));
usort($loginUsers, fn (array $left, array $right): int => strcasecmp($left['username'], $right['username']));
$documents = $user ? documents($user['id']) : [];
$stats = [
    'total' => count($documents),
    'reviewed' => count(array_filter($documents, fn (array $doc): bool => $doc['status'] === 'Sedang Ditinjau')),
    'processing' => count(array_filter($documents, fn (array $doc): bool => $doc['status'] === 'Sedang di Proses')),
    'repair' => count(array_filter($documents, fn (array $doc): bool => $doc['status'] === 'Perlu Diperbaiki')),
    'completed' => count(array_filter($documents, fn (array $doc): bool => $doc['status'] === 'Dokumen sudah selesai')),
];
$applicationTypes = [
    'Pencatatan Baru',
    'Perpanjangan',
    'EPO',
    'Pencatatan Kunjungan WNA',
    'Program Partners/Kerjasama',
];
$archiveDocumentsByType = [];
foreach ($documents as $document) {
    $archiveDocumentsByType[$document['type']][] = $document;
}
$archiveTypeOrder = array_merge($applicationTypes, ['Pencatatan Lainnya']);
$archiveGroups = [];
foreach ($archiveTypeOrder as $type) {
    $archiveGroups[$type] = $archiveDocumentsByType[$type] ?? [];
    unset($archiveDocumentsByType[$type]);
}
foreach ($archiveDocumentsByType as $type => $typeDocuments) {
    $archiveGroups[$type] = $typeDocuments;
}
$applicationCounts = array_fill_keys($applicationTypes, 0);
$applicationFieldsByDocument = [];
foreach ($documents as $document) {
    if (!array_key_exists($document['type'], $applicationCounts)) {
        continue;
    }
    $applicationCounts[$document['type']]++;
    if (!in_array($document['type'], ['Pencatatan Baru', 'Perpanjangan', 'EPO'], true)) {
        continue;
    }
    $fields = tka_application_for_document($document['id']);
    if (!is_array($fields)) {
        continue;
    }
    $applicationFieldsByDocument[$document['id']] = $fields;
}
$upcomingStayExpirations = tka_upcoming_stay_expirations(
    $documents,
    $applicationFieldsByDocument,
    new DateTimeImmutable('today')
);

$districts = [
    ['name' => 'Babakan Madang', 'values' => [0, 4, 4, 36, 58, 14]],
    ['name' => 'Bojonggede', 'values' => [0, 0, 0, 0, 2, 0]],
    ['name' => 'Caringin', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Cariu', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Ciampea', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Ciawi', 'values' => [0, 7, 0, 0, 24, 0]],
    ['name' => 'Cibinong', 'values' => [8, 6, 5, 25, 40, 11]],
    ['name' => 'Cibungbulang', 'values' => [0, 0, 0, 0, 2, 0]],
    ['name' => 'Cigombong', 'values' => [0, 0, 0, 0, 1, 0]],
    ['name' => 'Cigudeg', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Cijeruk', 'values' => [0, 0, 0, 0, 1, 0]],
    ['name' => 'Cileungsi', 'values' => [0, 0, 0, 14, 414, 0]],
    ['name' => 'Ciomas', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Cisarua', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Ciseeng', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Citeureup', 'values' => [19, 5, 19, 58, 78, 37]],
    ['name' => 'Dramaga', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Gunung Putri', 'values' => [0, 45, 7, 58, 178, 3]],
    ['name' => 'Gunung Sindur', 'values' => [0, 2, 0, 2, 7, 0]],
    ['name' => 'Jasinga', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Jonggol', 'values' => [0, 0, 0, 0, 0, 1]],
    ['name' => 'Klapanunggal', 'values' => [0, 0, 0, 0, 85, 0]],
    ['name' => 'Kemang', 'values' => [0, 0, 0, 0, 3, 0]],
    ['name' => 'Leuwiliang', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Leuwisadeng', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Megamendung', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Nanggung', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Pamijahan', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Parung', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Parung Panjang', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Rancabungur', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Rumpin', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Sukajaya', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Sukamakmur', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Sukaraja', 'values' => [0, 1, 0, 2, 10, 0]],
    ['name' => 'Tajur Halang', 'values' => [0, 0, 0, 0, 11, 0]],
    ['name' => 'Tamansari', 'values' => [0, 0, 0, 0, 1, 0]],
    ['name' => 'Tanjung Sari', 'values' => [0, 0, 0, 0, 0, 0]],
    ['name' => 'Tenjo', 'values' => [0, 0, 0, 0, 16, 0]],
    ['name' => 'Tenjolaya', 'values' => [0, 0, 0, 0, 0, 0]],
];

$trend = [];
foreach ([2020, 2021, 2022, 2023, 2024, 2025] as $index => $year) {
    $yearDistricts = array_map(fn (array $district): int => $district['values'][$index], $districts);
    $activeDistrictRows = array_filter(
        $districts,
        fn (array $district): bool => $district['values'][$index] > 0
    );
    $highestDistrictForYear = null;
    foreach ($activeDistrictRows as $district) {
        if ($highestDistrictForYear === null || $district['values'][$index] > $highestDistrictForYear['values'][$index]) {
            $highestDistrictForYear = $district;
        }
    }
    $trend[] = [
        'year' => $year,
        'total' => array_sum($yearDistricts),
        'active_districts' => count($activeDistrictRows),
        'highest_district' => $highestDistrictForYear['name'] ?? '',
    ];
}

$yearList = array_map(fn (array $item): int => (int) $item['year'], $trend);
$latestTrend = $trend[array_key_last($trend)];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $user ? 'Dashboard | ' . APP_NAME : 'Sebaran TKA Kabupaten Bogor | ' . APP_NAME ?></title>
    <base href="<?= e($appBasePath) ?>">
    <link rel="stylesheet" href="<?= $assetPath ?>style.css">
    <link rel="stylesheet" href="<?= $assetPath ?>public.css">
    <link rel="stylesheet" href="<?= $assetPath ?>modern.css">
    <link rel="stylesheet" href="<?= $assetPath ?>indonesia-region-combobox.css">
    <link rel="stylesheet" href="<?= $assetPath ?>mobile-operator.css">
    <link rel="stylesheet" href="<?= $assetPath ?>email-domain.css">
    <link rel="icon" type="image/png" href="<?= $assetPath ?>img/logo_bakesbangpol_2026.png">
    <?php if (!$user && turnstile_is_configured()): ?><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script><?php endif; ?>
    <?php if ($user): ?><style><?= file_get_contents(__DIR__ . '/assets/user.css') ?></style><style><?= file_get_contents(__DIR__ . '/assets/user-contrast.css') ?></style><?php endif; ?>
    <style>
        .profile-menu{position:relative}.profile-menu summary{display:flex;align-items:center;gap:11px;cursor:pointer;list-style:none}.profile-menu summary::-webkit-details-marker{display:none}.profile-menu-dropdown{position:absolute;right:0;top:calc(100% + 10px);z-index:20;min-width:150px;padding:7px;background:#fff;border:1px solid #dfe7e2;border-radius:6px;box-shadow:0 12px 28px rgba(31,55,45,.14)}.profile-menu-dropdown a{display:block;padding:9px 11px;color:#17251f;font-size:12px;font-weight:700;border-radius:4px}.profile-menu-dropdown a:hover{background:#f0f5f1}.profile-menu-dropdown .logout-link{color:#a34c31}.profile-panel{display:none;position:fixed;inset:0;z-index:50;align-items:center;justify-content:center;padding:22px;background:rgba(23,37,31,.46)}.profile-panel.is-open{display:flex}.profile-dialog{width:min(100%,680px);max-height:calc(100vh - 44px);overflow:auto;padding:26px;background:#fff;border:1px solid #dfe7e2;border-radius:10px;box-shadow:0 24px 70px rgba(23,37,31,.25)}.profile-dialog-header{display:flex;align-items:flex-start;justify-content:space-between;gap:20px;margin-bottom:18px}.profile-dialog-header h2{margin-bottom:4px}.profile-close{width:32px;height:32px;border:0;border-radius:50%;background:#f0f5f1;color:#17251f;font-size:22px;line-height:1;cursor:pointer}.profile-form{display:grid;grid-template-columns:1fr 1fr;gap:13px 16px}.profile-form label{margin:0}.profile-form label:nth-last-child(2),.profile-form button{grid-column:1 / -1}.profile-form button{justify-self:start}.profile-panel-backdrop{position:absolute;inset:0;cursor:pointer}@media(max-width:620px){.profile-panel{padding:12px}.profile-dialog{padding:20px}.profile-form{grid-template-columns:1fr}}
            .brand-logo{width:38px;height:38px;object-fit:contain;border-radius:50%;background:#fff;padding:2px}.public-brand-logo{display:inline-block;width:38px;height:38px;object-fit:contain;vertical-align:middle;margin-right:10px}
            .user-status-grid{grid-template-columns:repeat(5,minmax(0,1fr))}.user-status-grid .stat-card{min-width:0}.user-status-grid .stat-card span{line-height:1.35}.user-status-grid .stat-card strong{color:#0b376d}@media(max-width:1050px){.user-status-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}@media(max-width:680px){.user-status-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.user-status-grid .stat-card{padding:16px}.user-status-grid .stat-card strong{font-size:30px}}@media(max-width:420px){.user-status-grid{grid-template-columns:1fr}}
        .user-status-grid .stat-card:not(.accent) strong{position:relative;isolation:isolate;align-self:flex-start;width:max-content;text-shadow:none}
        .user-status-grid .stat-card:not(.accent) strong::before{content:"";position:absolute;z-index:-1;top:50%;left:50%;width:48px;height:38px;border-radius:50%;background:radial-gradient(ellipse,rgba(49,130,202,.2),rgba(49,130,202,0) 72%);transform:translate(-50%,-50%);pointer-events:none}
        .profile-completion-form input:not([type=email]):not([type=password]):not([type=file]),.profile-completion-form textarea{text-transform:uppercase}
        .profile-completion-form input[name="name"],.profile-completion-form input[name="jabatan"],.profile-completion-form textarea[name="alamat_perusahaan"]{text-transform:uppercase}
        .profile-completion-form input[name="email"]{text-transform:uppercase}
        .profile-completion-form .company-profile-field,.profile-form .company-profile-field{cursor:not-allowed}
        .profile-completion-form .company-profile-field input:disabled,.profile-form .company-profile-field input:disabled{background:#e8edf3;color:#66758a;border-color:#c8d2de;box-shadow:none;cursor:not-allowed;opacity:1}
        .profile-dialog{position:relative;z-index:1}.profile-panel-backdrop{z-index:0}
    </style>
    <style>
        .user-portal .content-grid{grid-template-columns:1fr}
        .application-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px;align-items:stretch}
        .application-card{min-width:0}
        .application-card h3{margin:0 0 14px;color:#0b376d;font-size:18px}
        .application-card .stack-form{min-width:0}
        .application-card .button{width:100%;white-space:normal}
        .archive-filters{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px}
        .archive-filter-button{display:inline-flex;align-items:center;gap:8px;max-width:100%;padding:9px 13px;border:1px solid #d5e2f0;border-radius:999px;background:#f8fbff;color:#15304d;font:600 13px Manrope,sans-serif;cursor:pointer}
        .archive-filter-button[aria-pressed="true"]{border-color:#1559a6;background:#1559a6;color:#fff}
        .archive-filter-button span{font:500 11px 'DM Mono',monospace;opacity:.8}
        .archive-filter-empty{padding:18px;border:1px dashed #b9c9d9;border-radius:14px;background:#f8fbff;color:#52677b}
        .application-card .template-download-button{margin-bottom:10px;background:#eaf2fb;border:1px solid #c4dcf5;color:#0b376d}
        .application-card .template-download-button:hover{background:#dcecff}
        .user-overview-grid{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(320px,.85fr);gap:18px;margin-bottom:26px}
        .user-overview-grid .section-block{min-width:0;margin:0}
        .user-application-chart{position:relative;height:300px}
        .user-application-chart canvas{max-height:300px}
        .stay-reminder-heading{display:block;margin-bottom:16px}
        .stay-reminder-heading h2{margin-bottom:12px}
        .stay-reminder-meta{display:flex;align-items:center;justify-content:space-between;gap:12px}
        .stay-reminder-list{box-sizing:border-box;display:grid;grid-template-columns:minmax(0,1fr);grid-auto-rows:86px;gap:12px;height:282px;overflow-y:auto;align-content:start;padding:2px 12px 2px 0}
        .stay-reminder-item{box-sizing:border-box;display:flex;flex-direction:row;align-items:flex-start;justify-content:space-between;gap:16px;min-width:0;height:86px;padding:14px 16px;border:1px solid #d5e2f0;border-radius:14px;background:#f8fbff}
        .stay-reminder-name{display:flex;align-items:flex-start;gap:6px;min-width:0}
        .stay-reminder-number{flex:0 0 auto;color:#52677b;font-size:13px}
        .stay-reminder-name strong{min-width:0;overflow-wrap:anywhere}
        .stay-reminder-item strong,.stay-reminder-item span{display:block}
        .stay-reminder-item strong{color:#0b376d}
        .stay-reminder-item span,.stay-reminder-item small{font-size:14px;color:#52677b}
        .stay-reminder-days{flex:0 0 auto;text-align:right}
        .stay-reminder-days.soon strong{color:#b84f36}
        .stay-reminder-empty{padding:18px;border:1px dashed #b9c9d9;border-radius:14px;background:#f8fbff;color:#52677b}
        @media(max-width:900px){.user-overview-grid{grid-template-columns:1fr}}
        .form-modal{position:fixed;inset:0;display:flex;align-items:center;justify-content:center;padding:20px;z-index:120;background:rgba(15,39,55,.46)}
        .form-modal[hidden]{display:none}
        .form-modal-backdrop{position:absolute;inset:0}
        .form-modal-dialog{position:relative;z-index:1;width:min(100%,560px);background:#fff;border:1px solid #d5e2f0;border-radius:12px;padding:24px 22px;box-shadow:0 25px 70px rgba(15,39,55,.2)}
        .form-modal-header{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;margin-bottom:12px}
        .form-modal-close{border:0;background:#edf3fb;border-radius:50%;width:32px;height:32px;font-size:22px;cursor:pointer;color:#15304d}
        .requirement-list{margin:12px 0 18px;padding-left:18px;color:#15304d;line-height:1.7}
        .form-modal-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:14px}
        .completion-download-button{display:inline-flex;margin-top:9px;padding:9px 12px;font-size:11px}
        .repair-document-button{display:inline-flex;margin-top:9px;padding:9px 12px;font-size:11px}
        @media(max-width:1050px){.application-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
        @media(max-width:620px){.application-grid{grid-template-columns:1fr}}
    </style>
    <style>
        body.site-shell.user-portal {
            background: linear-gradient(180deg, #eef6ff 0%, #f7fafc 28%, #f2f6f8 100%);
            color: #122637;
        }
        .site-shell.user-portal .topbar {
            position: sticky;
            top: 0;
            z-index: 30;
            background: rgba(11, 30, 52, 0.88);
            backdrop-filter: blur(14px);
            border-bottom: 1px solid rgba(255,255,255,0.08);
            box-shadow: 0 14px 40px rgba(15, 23, 42, 0.18);
            padding: 14px 28px;
        }
        .site-shell.user-portal .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }
        .site-shell.user-portal .brand strong {
            display: block;
            font-size: 1.2rem;
            letter-spacing: 0.08em;
            color: #edf6ff;
        }
        .site-shell.user-portal .brand small {
            color: rgba(237, 246, 255, 0.78);
        }
        .site-shell.user-portal .brand-logo {
            width: 42px;
            height: 42px;
            padding: 4px;
            border-radius: 14px;
            background: rgba(255,255,255,.88);
            box-shadow: 0 8px 18px rgba(0,0,0,0.08);
        }
        .topbar-user {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .profile-menu summary {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 6px 8px 6px 6px;
            border-radius: 999px;
            background: rgba(255,255,255,0.06);
            color: #edf6ff;
            border: 1px solid rgba(255,255,255,0.08);
        }
        .profile-menu summary:hover {
            background: rgba(255,255,255,0.1);
        }
        .profile-menu .avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            overflow: hidden;
            background: linear-gradient(135deg, #dbeafe, #bfdbfe);
            color: #112d4a;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            border: 2px solid rgba(255,255,255,0.5);
            box-shadow: 0 8px 18px rgba(15, 23, 42, 0.24);
        }
        .profile-menu-dropdown {
            min-width: 170px;
            padding: 8px;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            background: rgba(255,255,255,0.98);
            box-shadow: 0 22px 50px rgba(15, 23, 42, 0.16);
        }
        .profile-menu-dropdown a {
            display: block;
            padding: 10px 12px;
            border-radius: 10px;
            color: #0f172a;
            font-weight: 700;
        }
        .profile-menu-dropdown a:hover {
            background: #edf5ff;
        }
        .site-shell.user-portal .dashboard-wrap {
            max-width: 1380px;
            margin: 0 auto;
            padding: 32px 24px 60px;
        }
        .site-shell.user-portal .welcome-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            margin: 4px 0 24px;
            padding: 0 6px;
        }
        .site-shell.user-portal .welcome-row h1 {
            margin: 4px 0 8px;
            font-size: clamp(2rem, 3vw, 2.8rem);
            line-height: 1.1;
            color: #0f172a;
        }
        .site-shell.user-portal .date-chip {
            border-radius: 999px;
            padding: 10px 16px;
            color: #0f172a;
            background: rgba(255,255,255,0.8);
            border: 1px solid rgba(148,163,184,0.25);
            box-shadow: 0 12px 26px rgba(15, 23, 42, 0.08);
            font-weight: 700;
        }
        .site-shell.user-portal .eyebrow {
            letter-spacing: 0.12em;
            font-size: 0.72rem;
            color: #2563eb;
        }
        .site-shell.user-portal .stat-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 28px;
        }
        .site-shell.user-portal .stat-card {
            position: relative;
            overflow: hidden;
            padding: 20px 18px 18px;
            border-radius: 22px;
            background: linear-gradient(135deg, rgba(255,255,255,0.95), rgba(239,246,255,0.9));
            border: 1px solid rgba(148,163,184,0.2);
            box-shadow: 0 18px 34px rgba(15, 23, 42, 0.08);
        }
        .site-shell.user-portal .stat-card::before {
            content: "";
            position: absolute;
            inset: 0 auto auto 0;
            width: 88px;
            height: 88px;
            background: radial-gradient(circle, rgba(59,130,246,0.18), transparent 70%);
            pointer-events: none;
        }
        .site-shell.user-portal .stat-card span,
        .site-shell.user-portal .stat-card small {
            position: relative;
            z-index: 1;
        }
        .site-shell.user-portal .stat-card strong {
            position: relative;
            z-index: 1;
            display: block;
            margin: 12px 0 6px;
            font-size: clamp(2.2rem, 3vw, 2.8rem);
            line-height: 1;
            color: #0f172a;
        }
        .site-shell.user-portal .stat-card.accent {
            background: linear-gradient(135deg, #0f172a, #1d4ed8);
            border-color: transparent;
            color: #edf6ff;
        }
        .site-shell.user-portal .stat-card.accent span,
        .site-shell.user-portal .stat-card.accent small,
        .site-shell.user-portal .stat-card.accent strong {
            color: #edf6ff;
        }
        .site-shell.user-portal .section-block {
            background: rgba(255,255,255,0.82);
            backdrop-filter: blur(6px);
            border: 1px solid rgba(148,163,184,0.18);
            border-radius: 24px;
            box-shadow: 0 20px 40px rgba(15, 23, 42, 0.06);
            padding: 22px 20px;
        }
        .site-shell.user-portal .section-heading {
            margin-bottom: 18px;
        }
        .site-shell.user-portal .section-heading h2 {
            margin: 0;
            color: #0f172a;
            font-size: clamp(1.4rem, 2vw, 1.9rem);
        }
        .site-shell.user-portal .count-label {
            padding: 7px 10px;
            border-radius: 999px;
            background: #eff6ff;
            color: #1d4ed8;
            font-weight: 700;
            font-size: 0.75rem;
        }
        .site-shell.user-portal .document-list {
            display: grid;
            gap: 14px;
        }
        .site-shell.user-portal .document-row {
            display: grid;
            grid-template-columns: auto 1fr auto;
            align-items: center;
            gap: 16px;
            border: 1px solid rgba(148,163,184,0.18);
            border-radius: 18px;
            padding: 16px 18px;
            background: linear-gradient(180deg, rgba(255,255,255,0.8), rgba(248,250,252,0.95));
        }
        .site-shell.user-portal .file-icon {
            width: 52px;
            height: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            background: linear-gradient(135deg, #dbeafe, #e0f2fe);
            color: #1d4ed8;
            font-weight: 800;
            letter-spacing: 0.05em;
        }
        .site-shell.user-portal .file-info strong {
            display: block;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .site-shell.user-portal .file-info span,
        .site-shell.user-portal .file-info small {
            display: block;
            color: #475569;
        }
        .site-shell.user-portal .badge {
            padding: 8px 12px;
            border-radius: 999px;
            font-size: 0.7rem;
            font-weight: 800;
            letter-spacing: 0.02em;
        }
        .site-shell.user-portal .badge.success {
            background: rgba(34,197,94,0.12);
            color: #166534;
        }
        .site-shell.user-portal .badge.danger {
            background: rgba(239,68,68,0.12);
            color: #b91c1c;
        }
        .site-shell.user-portal .badge.pending {
            background: rgba(59,130,246,0.12);
            color: #1d4ed8;
        }
        .site-shell.user-portal .application-card {
            border-radius: 22px;
            padding: 20px 18px;
            background: linear-gradient(180deg, rgba(255,255,255,0.92), rgba(241,245,249,0.95));
            border: 1px solid rgba(148,163,184,0.16);
            box-shadow: 0 22px 38px rgba(15, 23, 42, 0.06);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .site-shell.user-portal .application-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 24px 44px rgba(15, 23, 42, 0.1);
        }
        .site-shell.user-portal .application-card h3 {
            color: #0f172a;
            font-size: 1.22rem;
            margin-bottom: 12px;
        }
        .site-shell.user-portal .application-card p {
            color: #475569;
            min-height: 72px;
        }
        .site-shell.user-portal .button,
        .site-shell.user-portal button.button {
            border: 0;
            border-radius: 12px;
            padding: 12px 16px;
            font-weight: 800;
            transition: all 0.2s ease;
        }
        .site-shell.user-portal .button:hover,
        .site-shell.user-portal button.button:hover {
            transform: translateY(-1px);
            filter: brightness(0.98);
        }
        .site-shell.user-portal .button-primary {
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: #fff;
            box-shadow: 0 12px 20px rgba(37,99,235,0.25);
        }
        .site-shell.user-portal .template-download-button {
            background: linear-gradient(135deg, #e8f0ff, #f0f9ff);
            color: #1d4ed8;
            border: 1px solid rgba(96,165,250,0.4);
        }
        .site-shell.user-portal .profile-form input,
        .site-shell.user-portal .profile-form textarea {
            border-radius: 14px;
            border: 1px solid #d7e3f1;
            background: rgba(248,250,252,0.95);
            padding: 12px 14px;
            color: #0f172a;
            box-shadow: inset 0 1px 2px rgba(15,23,42,0.02);
        }
        .site-shell.user-portal .profile-form input:focus,
        .site-shell.user-portal .profile-form textarea:focus {
            outline: 2px solid rgba(59,130,246,0.18);
            border-color: rgba(59,130,246,0.5);
        }
        .site-shell.user-portal .profile-dialog {
            border-radius: 26px;
            background: linear-gradient(180deg, rgba(255,255,255,0.98), rgba(248,250,252,0.96));
            box-shadow: 0 30px 80px rgba(15, 23, 42, 0.18);
        }
        .site-shell.user-portal .profile-close {
            background: #eaf2ff;
            color: #1d4ed8;
        }
        @media (max-width: 980px) {
            .site-shell.user-portal .stat-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .site-shell.user-portal .welcome-row {
                flex-direction: column;
                align-items: flex-start;
            }
        }
        @media (max-width: 640px) {
            .site-shell.user-portal .dashboard-wrap {
                padding: 24px 16px 40px;
            }
            .site-shell.user-portal .stat-grid,
            .site-shell.user-portal .application-grid {
                grid-template-columns: 1fr;
            }
            .site-shell.user-portal .document-row {
                grid-template-columns: 1fr;
            }
            .site-shell.user-portal .profile-menu summary {
                gap: 8px;
                padding-right: 10px;
            }
        }
        .site-shell.user-portal {
            font-size: 17px;
            line-height: 1.65;
            font-weight: 400;
        }
        .site-shell.user-portal .brand strong {
            font-weight: 500;
        }
        .site-shell.user-portal .brand small,
        .site-shell.user-portal .profile-menu summary > span:last-child {
            font-size: 16px;
            font-weight: 400;
        }
        .site-shell.user-portal .welcome-row h1 {
            font-size: clamp(2.2rem, 3.2vw, 3rem);
            font-weight: 500;
            line-height: 1.2;
        }
        .site-shell.user-portal .welcome-row > div > .muted {
            font-size: 18px;
        }
        .site-shell.user-portal .date-chip {
            font-size: 17px;
            font-weight: 400;
            line-height: 1.4;
            padding: 12px 18px;
        }
        .site-shell.user-portal .eyebrow {
            font-size: 14px;
            font-weight: 500;
        }
        .site-shell.user-portal .stat-card span {
            font-size: 16px;
            font-weight: 400;
        }
        .site-shell.user-portal .stat-card strong {
            font-size: clamp(2.4rem, 3.2vw, 3rem);
            font-weight: 500;
        }
        .site-shell.user-portal .stat-card small {
            font-size: 15px;
            font-weight: 400;
        }
        .site-shell.user-portal .section-heading h2 {
            font-size: clamp(1.6rem, 2.2vw, 2rem);
            font-weight: 500;
        }
        .site-shell.user-portal .count-label {
            font-size: 14px;
            font-weight: 400;
        }
        .site-shell.user-portal .file-info strong {
            font-size: 17px;
            font-weight: 500;
        }
        .site-shell.user-portal .file-info span,
        .site-shell.user-portal .file-info small,
        .site-shell.user-portal .application-card p {
            font-size: 16px;
            line-height: 1.6;
        }
        .site-shell.user-portal .badge {
            font-size: 14px;
            font-weight: 500;
        }
        .site-shell.user-portal .application-card h3 {
            font-size: 21px;
            font-weight: 500;
        }
        .site-shell.user-portal .button,
        .site-shell.user-portal button.button {
            font-size: 16px;
            font-weight: 500;
        }
        .site-shell.user-portal .profile-menu-dropdown a {
            font-size: 15px;
            font-weight: 400;
        }
        @media (max-width: 640px) {
            .site-shell.user-portal {
                font-size: 16px;
            }
            .site-shell.user-portal .date-chip {
                font-size: 16px;
            }
            .site-shell.user-portal .welcome-row > div > .muted {
                font-size: 16px;
            }
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-plugin-datalabels"></script>
    <link rel="stylesheet" href="<?= $assetPath ?>ui-refresh.css">
    <?php if (!$user): ?><link rel="stylesheet" href="<?= $assetPath ?>public-home-polish.css?v=4"><?php endif; ?>
    <link rel="stylesheet" href="<?= $assetPath ?>dashboard-polish.css">
</head>
<body class="site-shell<?= $user ? ' user-portal dashboard-portal' : '' ?>">
<?php if ($user): ?>
    <header class="topbar">
        <a class="brand" href="<?= $portalUrl ?>"><img class="brand-logo" src="<?= $assetPath ?>img/logo_bakesbangpol_2026.png" alt="Logo Bakesbangpol"><span><strong>BAKESBANGPOL</strong><small>Layanan Pencatatan TKA</small></span></a>
        <div class="topbar-user"><details class="profile-menu"><summary><span class="avatar"><?php if (!empty($user['foto_profil'])): ?><img style="width:100%;height:100%;object-fit:cover;border-radius:50%;" src="<?= e('uploads/' . basename($user['foto_profil'])) ?>" alt="Foto profil"><?php else: ?><?= e(strtoupper(substr($user['name'], 0, 1))) ?><?php endif; ?></span><span><?= e($user['name']) ?></span></summary><div class="profile-menu-dropdown"><a href="#profile" onclick="openProfile(event)">Edit profil</a><a href="?logout=1" class="logout-link">Keluar</a></div></details></div>
    </header>
    <main class="dashboard-wrap">
        <div class="welcome-row"><div><p class="eyebrow">Portal pengguna</p><h1><?= e($greeting) ?>, <?= e(explode(' ', $user['name'])[0]) ?>.</h1></div><div class="date-chip">● <?= e(date('l, d F Y')) ?></div></div>
        <?php if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
        <section class="stat-grid user-status-grid"><div class="stat-card"><span>Total Dokumen Pengajuan</span><strong><?= $stats['total'] ?></strong><small>Semua pengajuan Anda</small></div><div class="stat-card"><span>Ditinjau</span><strong><?= $stats['reviewed'] ?></strong><small>Dokumen sedang ditinjau</small></div><div class="stat-card"><span>Diproses</span><strong><?= $stats['processing'] ?></strong><small>Dokumen sedang diproses</small></div><div class="stat-card"><span>Diperbaiki</span><strong><?= $stats['repair'] ?></strong><small>Dokumen perlu diperbaiki</small></div><div class="stat-card accent"><span>Dokumen Telah Selesai</span><strong><?= $stats['completed'] ?></strong><small>Dokumen selesai diproses</small></div></section>
        <section class="user-overview-grid" aria-label="Rekap pengajuan dan pengingat masa berlaku">
            <div class="section-block">
                <div class="section-heading"><div><p class="eyebrow">Rekap Anda</p><h2>Grafik Pengajuan</h2></div></div>
                <div class="user-application-chart"><canvas id="userApplicationChart" role="img" aria-label="Jumlah pengajuan per jenis layanan"></canvas></div>
            </div>
            <div class="section-block">
                <div class="section-heading stay-reminder-heading">
                    <div><p class="eyebrow">Pengingat Pencatatan TKA</p><h2>Masa Menetap Mendekati Habis</h2></div>
                    <div class="stay-reminder-meta"><span class="count-label">Total TKA: <?= count($upcomingStayExpirations) ?></span><span class="count-label">30 hari</span></div>
                </div>
                <?php if (!$upcomingStayExpirations): ?>
                    <div class="stay-reminder-empty">Belum ada masa berlaku yang akan berakhir dalam 30 hari ke depan.</div>
                <?php else: ?>
                    <div class="stay-reminder-list" tabindex="0" aria-label="Daftar TKA dengan masa menetap yang berakhir dalam 30 hari">
                        <?php foreach ($upcomingStayExpirations as $index => $expiration): ?>
                            <div class="stay-reminder-item">
                                <div>
                                    <div class="stay-reminder-name"><span class="stay-reminder-number"><?= $index + 1 ?>.</span><strong><?= e($expiration['name']) ?></strong></div>
                                    <span><?= e($expiration['type']) ?> · <?= e($expiration['expiration']) ?></span>
                                </div>
                                <div class="stay-reminder-days <?= $expiration['days_left'] <= 7 ? 'soon' : '' ?>"><strong><?= $expiration['days_left'] === 0 ? 'Hari ini' : $expiration['days_left'] . ' hari lagi' ?></strong><?php if ($expiration['status'] !== ''): ?><small><?= e($expiration['status']) ?></small><?php endif; ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
        <section class="content-grid">
            <div class="section-block">
                <div class="section-heading">
                    <div><p class="eyebrow">Arsip Anda</p><h2>Dokumen terbaru</h2></div>
                    <span class="count-label"><?= count($documents) ?> berkas</span>
                </div>
                <?php if (!$documents): ?>
                    <div class="empty-state"><div class="empty-icon">＋</div><h3>Belum ada dokumen</h3><p>Pilih jenis pengajuan pada bagian Pengajuan untuk mengunggah berkas.</p></div>
                <?php else: ?>
                    <div class="archive-filters" role="group" aria-label="Pilih jenis layanan untuk memfilter arsip">
                        <button class="archive-filter-button" type="button" data-archive-filter="" aria-pressed="true">Semua <span><?= count($documents) ?></span></button>
                        <?php foreach ($archiveGroups as $type => $typeDocuments): ?>
                            <button class="archive-filter-button" type="button" data-archive-filter="<?= e($type) ?>" aria-pressed="false"><?= e($type) ?> <span><?= count($typeDocuments) ?></span></button>
                        <?php endforeach; ?>
                    </div>
                    <div class="document-list">
                        <?php foreach ($documents as $doc): ?>
                            <div class="document-row archive-document-row" data-archive-document-type="<?= e($doc['type']) ?>">
                                <div class="file-icon">DOC</div>
                                <div class="file-info">
                                    <strong><?= e($doc['name']) ?></strong>
                                    <span><?= e($doc['type']) ?> · <?= e(format_size((int) $doc['size'])) ?></span>
                                    <?php if (!empty($doc['admin_note'])): ?><small class="document-note">Catatan admin: <?= e($doc['admin_note']) ?></small><?php endif; ?>
                                    <?php if ($doc['status'] === 'Dokumen sudah selesai' && !empty($doc['completion_document_stored_name'])): ?>
                                        <a class="button button-primary completion-download-button" href="admlog/dokumen-selesai.php?id=<?= urlencode($doc['id']) ?>">Unduh Dokumen/Surat Selesai(PDF) <span>↓</span></a>
                                    <?php endif; ?>
                                    <?php if ($doc['status'] === 'Perlu Diperbaiki'): ?>
                                        <a class="button button-primary repair-document-button" href="perbaiki.php?id=<?= urlencode($doc['id']) ?>">Perbaiki pengajuan <span>→</span></a>
                                    <?php endif; ?>
                                </div>
                                <span class="badge <?= $doc['status'] === 'Dokumen sudah selesai' ? 'success' : ($doc['status'] === 'Perlu Diperbaiki' ? 'danger' : 'pending') ?>"><?= e($doc['status']) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="archive-filter-empty" aria-live="polite" hidden>Belum ada dokumen untuk jenis layanan ini.</div>
                    <script>
                        (() => {
                            const filters = document.querySelectorAll('.archive-filter-button');
                            const rows = document.querySelectorAll('.archive-document-row');
                            const emptyMessage = document.querySelector('.archive-filter-empty');
                            filters.forEach((button) => {
                                button.addEventListener('click', () => {
                                    const selectedType = button.dataset.archiveFilter;
                                    let visibleCount = 0;
                                    rows.forEach((row) => {
                                        const matches = selectedType === '' || row.dataset.archiveDocumentType === selectedType;
                                        row.style.display = matches ? '' : 'none';
                                        if (matches) visibleCount++;
                                    });
                                    filters.forEach((filter) => filter.setAttribute('aria-pressed', String(filter === button)));
                                    emptyMessage.hidden = visibleCount > 0;
                                });
                            });
                        })();
                    </script>
                <?php endif; ?>
            </div>
        </section>
        <section class="section-block application-section">
            <div class="section-heading"><div><p class="eyebrow">Layanan TKA</p><h2>Pengajuan</h2></div></div>
            <p class="muted">Hanya berkas PDF valid. Maksimal 5 MB per berkas.</p>
            <div class="application-grid">
                <?php foreach (['Pencatatan Baru', 'Perpanjangan', 'EPO', 'Pencatatan Kunjungan WNA', 'Program Partners/Kerjasama'] as $applicationType): ?>
                    <article class="upload-panel application-card">
                        <?php
                        $applicationLabels = [
                            'Pencatatan Baru' => 'Pencatatan Baru TKA',
                            'Perpanjangan' => 'Perpanjangan Pencatatan TKA',
                            'EPO' => 'Exit Permit Only (EPO)',
                            'Pencatatan Kunjungan WNA' => 'Pencatatan Kunjungan WNA',
                            'Program Partners/Kerjasama' => 'Program Partners/Kerjasama',
                        ];
                        ?>
                        <h3><?= e($applicationLabels[$applicationType]) ?></h3>
                        <?php if ($applicationType === 'Pencatatan Baru'): ?>
                            <p class="muted">Isi data tenaga kerja asing dan unggah surat permohonan resmi perusahaan.</p>
                            <a class="button template-download-button" href="assets/docx/formTKA_2026.docx" download>Unduh Form TKA<span>↓</span></a>
                            <a class="button button-primary" href="baru.php">Buka formulir <span>→</span></a>
                        <?php elseif ($applicationType === 'Perpanjangan'): ?>
                            <p class="muted">Isi data perpanjangan dan unggah surat perusahaan serta surat pencatatan lama.</p>
                            <a class="button template-download-button" href="assets/docx/formTKA_2026_perpanjangan.docx" download>Unduh Form TKA<span>↓</span></a>
                            <a class="button button-primary" href="perpanjangan.php">Buka formulir <span>→</span></a>
                        <?php elseif ($applicationType === 'EPO'): ?>
                            <p class="muted">Warga negara asing yang keluar dari wilayah Indonesia.</p>
                            <button class="button template-download-button" type="button" data-epo-modal="open">Lihat Persyaratan <span>↓</span></button>
                            <a class="button button-primary" href="epo.php">Buka formulir <span>→</span></a>
                        <?php elseif ($applicationType === 'Program Partners/Kerjasama'): ?>
                            <p class="muted">Kerja Sama antara Pemerintah Republik Indonesia dengan Negara Lain. (Pencatatan Tenaga Asing atau Warga Negara Asing)</p>
                            <button class="button template-download-button" type="button" data-partner-modal="open">Lihat Persyaratan <span>↓</span></button>
                            <a class="button button-primary" href="program-kerjasama.php">Buka formulir <span>→</span></a>
                        <?php else: ?>
                            <p class="muted">Form untuk penyedia akomodasi melaporkan kunjungan warga negara asing.</p>
                            <a class="button button-primary" href="kunjungan.php">Buka formulir <span>→</span></a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <div id="epoRequirementsModal" class="form-modal" hidden>
                <div class="form-modal-backdrop" data-close-epo-modal="true"></div>
                <div class="form-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="epoRequirementsTitle">
                    <div class="form-modal-header">
                        <div>
                            <p class="eyebrow">Persyaratan</p>
                            <h3 id="epoRequirementsTitle">Exit Permit Only (EPO)</h3>
                        </div>
                        <button type="button" class="form-modal-close" data-close-epo-modal="true" aria-label="Tutup">×</button>
                    </div>
                    <ul class="requirement-list">
                        <li>Surat dari perusahaan dengan perihal Pemberitahuan dan Laporan EPO.</li>
                        <li>Surat EPO dari Imigrasi Bogor.</li>
                        <li>Passpor.</li>
                        <li>Surat Keputusan Direktur Jenderal Pembinaan Penempatan Tenaga Kerja dan Perluasan Kesempatan Kerja Kemenaker R.I tentang Pengesahan Rencana Penggunaan TKA.</li>
                        <li>Surat Pencatatan Keberadaan Orang Asing / Tenaga Kerja Warga Negara Asing Pendatang (TKWNAP) dari Badan Kesatuan Bangsa dan Politik Kabupaten Bogor.</li>
                    </ul>
                    <div class="form-modal-actions">
                        <button type="button" class="button button-secondary" data-close-epo-modal="true">Tutup</button>
                        <a class="button button-primary" href="epo.php">Buka formulir</a>
                    </div>
                </div>
            </div>
            <div id="programPartnersRequirementsModal" class="form-modal" hidden>
                <div class="form-modal-backdrop" data-close-partner-modal="true"></div>
                <div class="form-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="programPartnersRequirementsTitle">
                    <div class="form-modal-header">
                        <div>
                            <p class="eyebrow">Persyaratan</p>
                            <h3 id="programPartnersRequirementsTitle">Program Partners/Kerjasama</h3>
                        </div>
                        <button type="button" class="form-modal-close" data-close-partner-modal="true" aria-label="Tutup">×</button>
                    </div>
                    <ul class="requirement-list">
                        <li>Surat dari Instansi/Lembaga/Organisasi/Perusahaan.</li>
                        <li>Surat dari Kepala Biro Perencanaan dan Kerja Sama pada Kementerian Pendidikan Dasar dan Menengah Republik Indonesia.</li>
                        <li>Surat dari Kepala Biro Kerja Sama Teknik Luar Negeri pada Kementerian Sekretariat Negara Republik Indonesia.</li>
                    </ul>
                    <div class="form-modal-actions">
                        <button type="button" class="button button-secondary" data-close-partner-modal="true">Tutup</button>
                        <a class="button button-primary" href="program-kerjasama.php">Buka formulir</a>
                    </div>
                </div>
            </div>
        </section>
        <section id="profile" class="profile-panel" aria-hidden="true"><div class="profile-panel-backdrop" onclick="closeProfile()"></div><div class="profile-dialog" role="dialog" aria-modal="true" aria-labelledby="profile-title"><div class="profile-dialog-header"><div><p class="eyebrow">Profil akun</p><h2 id="profile-title">Edit profil</h2><p class="muted">Perbarui informasi akun Anda.</p></div><button type="button" class="profile-close" onclick="closeProfile()" aria-label="Tutup">×</button></div><form method="post" enctype="multipart/form-data" class="stack-form profile-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update_profile"><label>Nama<input type="text" name="name" value="<?= e($user['name']) ?>" required></label><label>Jabatan<input type="text" name="jabatan" value="<?= e($user['jabatan'] ?? '') ?>"></label><label>Email<input type="email" name="email" value="<?= e($user['email']) ?>" required></label><label>Perusahaan<input type="text" name="perusahaan" value="<?= e($user['perusahaan'] ?? '') ?>" required></label><label>Alamat Perusahaan<textarea name="alamat_perusahaan" rows="2" required><?= e($user['alamat_perusahaan'] ?? '') ?></textarea></label><label>Kabupaten/Kota Perusahaan<input type="text" name="kab_kota_perusahaan" value="<?= e($user['kab_kota_perusahaan'] ?? '') ?>" required></label><label>Kecamatan Perusahaan<input type="text" name="kecamatan_perusahaan" value="<?= e($user['kecamatan_perusahaan'] ?? '') ?>" required></label><label>Desa/Kelurahan Perusahaan<input type="text" name="desa_kelurahan_perusahaan" value="<?= e($user['desa_kelurahan_perusahaan'] ?? '') ?>" required></label><label>No Whatsapp<div class="mobile-operator-control"><input type="text" name="no_whatsapp" data-mobile-operator-input value="<?= e($user['no_whatsapp'] ?? '') ?>" placeholder="08xxxxxxxxxx" autocomplete="tel"><span class="mobile-operator-badge" data-mobile-operator-badge role="status" aria-live="polite" aria-atomic="true" hidden><span class="mobile-operator-mark" aria-hidden="true"></span><span class="mobile-operator-name"></span></span></div><small class="mobile-operator-hint">Operator dikenali otomatis dari awalan nomor.</small></label><label class="profile-photo-field" style="grid-column:1 / -1;">Foto Profil<input type="file" name="foto_profil" accept=".jpg,.jpeg,.png,image/jpeg,image/png"><span class="profile-photo-preview" style="display:flex;align-items:center;gap:12px;margin-top:8px;">
                    <?php if (!empty($user['foto_profil'])): ?>
                        <img src="<?= e('uploads/' . basename($user['foto_profil'])) ?>" alt="Foto profil" style="width:60px;height:60px;object-fit:cover;border-radius:50%;border:1px solid #dfe7e2;">
                        <small class="muted">Pilih file baru untuk mengganti foto profil saat ini.</small>
                    <?php else: ?>
                        <span style="display:inline-flex;align-items:center;justify-content:center;width:60px;height:60px;border-radius:50%;background:#dfe7e2;color:#17251f;font-weight:700;font-size:24px;"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
                        <small class="muted">Belum ada foto profil, pilih file untuk menambahkan.</small>
                    <?php endif; ?>
                </span></label><label>Password baru<input type="password" name="password" minlength="8" placeholder="Kosongkan jika tidak diubah"></label><button class="button button-primary" type="submit">Simpan profil</button></form></div></section>
    </main>
<?php else: ?>
    <header class="public-header">
        <div class="brand-wrap">
            <div class="brand-mark dark"><img class="public-brand-logo" src="<?= $assetPath ?>img/logo_bakesbangpol_2026.png" alt="Logo Bakesbangpol">PENCATATAN <span>TKA</span></div>
            <div>
                <strong>BAKESBANGPOL</strong>
                <small>Kabupaten Bogor</small>
            </div>
        </div>
    </header>

    <main class="public-page">
        <section class="hero-panel">
            <div class="hero-copy">
                <p class="eyebrow">Pencatatan TKA Kabupaten Bogor</p>
                <h1>Sebaran Tenaga Kerja Asing Tahun 2020 – 2025.</h1>
                <p class="muted">Pencatatan TKA di Wilayah Kabupaten Bogor dengan berdasarkan data yang tersedia.</p>
            </div>
        </section>

        <div class="public-content-grid">
        <section class="panel-block compact-grid">
            <div class="card chart-panel">
                <div class="card-head">
                    <div>
                        <p class="eyebrow">Grafik</p>
                        <h2>Sebaran TKA</h2>
                    </div>
                    <label class="mini-select">
                        <span>Tahun</span>
                        <select id="yearFilter">
                            <?php foreach ($yearList as $year): ?>
                                <option value="<?= $year ?>" <?= $year === $latestTrend['year'] ? 'selected' : '' ?>><?= $year ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
                <canvas id="tkaChart" height="124"></canvas>
            </div>

            <div class="card summary-panel">
                <p class="eyebrow">Ringkasan</p>
                <h2 id="selectedYearLabel"><?= $latestTrend['year'] ?></h2>
                <div class="summary-box">
                    <span>Total</span>
                    <strong id="selectedYearTotal"><?= number_format($latestTrend['total'], 0, ',', '.') ?></strong>
                </div>
                <div class="summary-box muted-box" id="activeDistrictSummary"<?= $latestTrend['active_districts'] > 0 ? '' : ' hidden' ?>>
                    <span>Kecamatan aktif</span>
                    <strong id="selectedYearActiveDistricts"><?= $latestTrend['active_districts'] ?></strong>
                </div>
                <div class="summary-box muted-box" id="highestDistrictSummary"<?= $latestTrend['active_districts'] > 0 ? '' : ' hidden' ?>>
                    <span>Wilayah tertinggi</span>
                    <strong id="selectedYearHighestDistrict"><?= e($latestTrend['highest_district']) ?></strong>
                </div>
            </div>
        </section>

        <section class="portal-block compact-portal">
            <div class="portal-box">
                <div class="portal-copy">
                    <p class="eyebrow">MASUK KE PORTAL</p>
                </div>
                <form method="post" class="stack-form compact-form">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <?php if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
                    <label>Username<select name="username" required autofocus><option value="">-- PILIH USERNAME --</option><?php foreach ($loginUsers as $loginUser): ?><option value="<?= e($loginUser['username']) ?>"><?= e($loginUser['username']) ?></option><?php endforeach; ?></select></label>
                    <label>Password<input type="password" name="password" placeholder="Masukkan kata sandi" required></label>
                    <?php if (turnstile_is_configured()): ?>
                        <div class="cf-turnstile" data-sitekey="<?= e(turnstile_site_key()) ?>" data-action="user_login"></div>
                    <?php else: ?>
                        <div class="alert error">Login belum tersedia karena konfigurasi Turnstile belum lengkap.</div>
                    <?php endif; ?>
                    <button class="button button-primary" type="submit"<?= turnstile_is_configured() ? '' : ' disabled' ?>>Masuk portal</button>
                </form>
            </div>
        </section>
        </div>
    </main>
<?php endif; ?>

<footer class="site-footer">
    <div class="site-footer-inner">
        <nav aria-label="Media sosial Bakesbangpol Kabupaten Bogor">
            <ul class="site-footer-socials">
                <li><a href="https://www.instagram.com/kesbangpolbogor/" target="_blank" rel="noopener noreferrer" aria-label="Instagram Bakesbangpol Kabupaten Bogor" title="Instagram">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 2h10a5 5 0 0 1 5 5v10a5 5 0 0 1-5 5H7a5 5 0 0 1-5-5V7a5 5 0 0 1 5-5Zm0 2a3 3 0 0 0-3 3v10a3 3 0 0 0 3 3h10a3 3 0 0 0 3-3V7a3 3 0 0 0-3-3H7Zm5 3a5 5 0 1 1 0 10 5 5 0 0 1 0-10Zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6Zm5.5-3a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3Z"/></svg>
                </a></li>
                <li><a href="https://www.facebook.com/kesbangpol.kabbogor/" target="_blank" rel="noopener noreferrer" aria-label="Facebook Bakesbangpol Kabupaten Bogor" title="Facebook">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13.5 21v-8.2h2.8l.4-3.2h-3.2V7.5c0-.9.3-1.6 1.6-1.6h1.7V3.1c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3v2.3H7.3v3.2h2.8V21h3.4Z"/></svg>
                </a></li>
                <li><a href="https://x.com/bogorkesbangpol" target="_blank" rel="noopener noreferrer" aria-label="X Bakesbangpol Kabupaten Bogor" title="X">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18.9 2H22l-6.8 7.8L23.2 22h-6.3L12 14.6 5.5 22H2.3l7.3-8.4L1.8 2h6.5l4.4 6.8L18.9 2Zm-1.1 18h1.7L7.3 3.9H5.5L17.8 20Z"/></svg>
                </a></li>
                <li><a href="https://www.youtube.com/channel/UCvVIXxLh3r4nTPu6zLuQNkQ" target="_blank" rel="noopener noreferrer" aria-label="YouTube Bakesbangpol Kabupaten Bogor" title="YouTube">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8ZM9.6 15.6V8.4l6.3 3.6-6.3 3.6Z"/></svg>
                </a></li>
                <li><a href="https://www.tiktok.com/@bakesbangpolkabbogor" target="_blank" rel="noopener noreferrer" aria-label="TikTok Bakesbangpol Kabupaten Bogor" title="TikTok">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19.6 6.3a5.8 5.8 0 0 1-3.5-4.8V1h-4.2v15a2.6 2.6 0 1 1-2.6-2.6c.4 0 .8.1 1.1.2v-4.3a7 7 0 1 0 5.7 6.8V8.5a10 10 0 0 0 5.8 1.9V6.2c-.8 0-1.6-.1-2.3-.4Z"/></svg>
                </a></li>
            </ul>
        </nav>
        <hr class="site-footer-divider">
        <p class="site-footer-copyright">&copy; 2026 IndonesianRoot - Made with ❤️</p>
    </div>
</footer>

<script>
(() => {
    const select = document.querySelector('.compact-form select[name="username"]');
    if (!select) return;

    const shouldAutofocus = select.hasAttribute('autofocus');
    const form = select.form;
    const picker = document.createElement('div');
    picker.className = 'username-picker';

    const trigger = document.createElement('input');
    trigger.type = 'text';
    trigger.className = 'username-picker-trigger';
    trigger.autocomplete = 'off';
    trigger.placeholder = 'Pilih atau ketik username...';
    trigger.setAttribute('role', 'combobox');
    trigger.setAttribute('aria-autocomplete', 'list');
    trigger.setAttribute('aria-haspopup', 'listbox');
    trigger.setAttribute('aria-expanded', 'false');
    trigger.setAttribute('aria-controls', 'username-picker-options');
    trigger.setAttribute('aria-required', 'true');

    const options = document.createElement('div');
    options.id = 'username-picker-options';
    options.className = 'username-picker-options';
    options.setAttribute('role', 'listbox');
    options.hidden = true;

    const optionItems = Array.from(select.options)
        .filter(function (option) { return option.value !== ''; })
        .map(function (option, index) {
            const item = document.createElement('div');
            item.id = 'username-picker-option-' + index;
            item.className = 'username-picker-option';
            item.setAttribute('role', 'option');
            item.setAttribute('aria-selected', 'false');
            item.dataset.value = option.value;
            item.textContent = option.textContent;
            item.addEventListener('click', function () {
                selectUsername(item);
            });
            options.appendChild(item);
            return item;
        });

    const emptyOption = document.createElement('div');
    emptyOption.className = 'username-picker-empty';
    emptyOption.setAttribute('role', 'option');
    emptyOption.setAttribute('aria-disabled', 'true');
    emptyOption.textContent = 'Username tidak ditemukan.';
    emptyOption.hidden = true;
    options.appendChild(emptyOption);

    const error = document.createElement('small');
    error.className = 'username-picker-error';
    error.id = 'username-picker-error';
    error.setAttribute('role', 'alert');
    error.textContent = 'Pilih username terlebih dahulu.';
    error.hidden = true;
    trigger.setAttribute('aria-describedby', error.id);

    picker.appendChild(trigger);
    picker.appendChild(options);
    picker.appendChild(error);
    select.before(picker);
    select.hidden = true;
    select.required = false;
    select.removeAttribute('autofocus');
    select.tabIndex = -1;
    select.setAttribute('aria-hidden', 'true');

    let activeIndex = -1;
    function visibleOptions() {
        return optionItems.filter(function (item) { return !item.hidden; });
    }

    function setActiveOption(index) {
        const visibleItems = visibleOptions();
        if (!visibleItems.length) {
            activeIndex = -1;
            trigger.removeAttribute('aria-activedescendant');
            return;
        }
        activeIndex = Math.max(0, Math.min(index, visibleItems.length - 1));
        optionItems.forEach(function (item) {
            item.classList.remove('is-active');
        });
        visibleItems[activeIndex].classList.add('is-active');
        trigger.setAttribute('aria-activedescendant', visibleItems[activeIndex].id);
        visibleItems[activeIndex].scrollIntoView({ block: 'nearest' });
    }

    function filterOptions(query) {
        const normalizedQuery = query.trim().toLocaleLowerCase();
        let matches = 0;
        optionItems.forEach(function (item) {
            item.hidden = !item.textContent.toLocaleLowerCase().includes(normalizedQuery);
            item.classList.remove('is-active');
            item.setAttribute('aria-selected', 'false');
            if (!item.hidden) matches++;
        });
        emptyOption.hidden = matches > 0;
        if (!options.hidden) setActiveOption(0);
    }

    function selectUsername(item) {
        select.value = item.dataset.value;
        trigger.value = item.textContent;
        error.hidden = true;
        trigger.removeAttribute('aria-invalid');
        optionItems.forEach(function (otherItem) {
            otherItem.setAttribute('aria-selected', String(otherItem === item));
        });
        closeOptions();
        trigger.focus();
    }

    function openOptions(index) {
        options.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        picker.classList.add('username-picker--open');
        const availableBelow = window.innerHeight - picker.getBoundingClientRect().bottom;
        picker.classList.toggle('username-picker--open-above', availableBelow < options.getBoundingClientRect().height);
        setActiveOption(index);
    }

    function closeOptions() {
        options.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        trigger.removeAttribute('aria-activedescendant');
        picker.classList.remove('username-picker--open');
        picker.classList.remove('username-picker--open-above');
        activeIndex = -1;
    }

    trigger.addEventListener('click', function () {
        if (options.hidden) {
            if (select.value) {
                trigger.select();
                filterOptions('');
                openOptions(select.selectedIndex - 1);
            } else {
                filterOptions(trigger.value);
                openOptions(0);
            }
        }
    });
    trigger.addEventListener('input', function () {
        select.value = '';
        error.hidden = true;
        trigger.removeAttribute('aria-invalid');
        filterOptions(trigger.value);
        if (options.hidden) openOptions(0);
    });
    trigger.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            if (options.hidden) {
                if (select.value) filterOptions('');
                else filterOptions(trigger.value);
                openOptions(select.value ? select.selectedIndex - 1 : 0);
            } else {
                setActiveOption(activeIndex + 1);
            }
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            if (options.hidden) {
                if (select.value) filterOptions('');
                else filterOptions(trigger.value);
                openOptions(visibleOptions().length - 1);
            } else {
                setActiveOption(activeIndex - 1);
            }
        } else if (event.key === 'Home' && !options.hidden) {
            event.preventDefault();
            setActiveOption(0);
        } else if (event.key === 'End' && !options.hidden) {
            event.preventDefault();
            setActiveOption(visibleOptions().length - 1);
        } else if (event.key === 'Enter' && !options.hidden && activeIndex >= 0) {
            event.preventDefault();
            selectUsername(visibleOptions()[activeIndex]);
        } else if (event.key === 'Enter' && !select.value) {
            event.preventDefault();
            filterOptions(trigger.value);
            openOptions(0);
        } else if (event.key === 'Escape' && !options.hidden) {
            event.preventDefault();
            closeOptions();
        } else if (event.key === 'Tab' && !options.hidden) {
            closeOptions();
        }
    });
    document.addEventListener('click', function (event) {
        if (!picker.contains(event.target)) closeOptions();
    });
    form.addEventListener('submit', function (event) {
        if (select.value) return;
        event.preventDefault();
        error.hidden = false;
        trigger.setAttribute('aria-invalid', 'true');
        trigger.focus();
        filterOptions(trigger.value);
        openOptions(0);
    });
    if (shouldAutofocus) trigger.focus();
})();
</script>
<script>
    function openProfile(event) {
        event.preventDefault();
        const profile = document.getElementById('profile');
        profile.classList.add('is-open');
        profile.style.display = 'flex';
        profile.setAttribute('aria-hidden', 'false');
        document.querySelector('.profile-menu').removeAttribute('open');
        document.body.style.overflow = 'hidden';
    }

    function closeProfile() {
        const profile = document.getElementById('profile');
        if (!profile) return;
        profile.classList.remove('is-open');
        profile.style.display = 'none';
        profile.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeProfile();
    });

    const profileDialog = document.querySelector('.profile-dialog');
    if (profileDialog) {
        profileDialog.addEventListener('click', function (event) {
            event.stopPropagation();
        });
    }

    const epoModal = document.getElementById('epoRequirementsModal');
    const epoOpenButtons = document.querySelectorAll('[data-epo-modal="open"]');
    const epoCloseButtons = document.querySelectorAll('[data-close-epo-modal="true"]');
    epoOpenButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            if (epoModal) {
                epoModal.hidden = false;
            }
        });
    });
    epoCloseButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            if (epoModal) {
                epoModal.hidden = true;
            }
        });
    });
    if (epoModal) {
        epoModal.addEventListener('click', function (event) {
            if (event.target === epoModal) {
                epoModal.hidden = true;
            }
        });
    }

    const partnerModal = document.getElementById('programPartnersRequirementsModal');
    const partnerOpenButtons = document.querySelectorAll('[data-partner-modal="open"]');
    const partnerCloseButtons = document.querySelectorAll('[data-close-partner-modal="true"]');
    partnerOpenButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            if (partnerModal) {
                partnerModal.hidden = false;
            }
        });
    });
    partnerCloseButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            if (partnerModal) {
                partnerModal.hidden = true;
            }
        });
    });
    if (partnerModal) {
        partnerModal.addEventListener('click', function (event) {
            if (event.target === partnerModal) {
                partnerModal.hidden = true;
            }
        });
    }

    const companyField = document.querySelector('.profile-form input[name="perusahaan"]');
    if (companyField) {
        companyField.disabled = true;
        const companyLabel = companyField.closest('label');
        if (companyLabel) {
            companyLabel.classList.add('company-profile-field');
            const hint = document.createElement('small');
            hint.className = 'muted';
            hint.textContent = 'Diatur oleh administrator dan tidak dapat diubah.';
            companyLabel.appendChild(hint);
        }
    }

    document.querySelectorAll('.profile-form input[type="text"], .profile-form input[type="email"], .profile-form textarea').forEach(function (field) {
        if (field.name === 'password' || field.name === 'no_whatsapp') {
            return;
        }
        field.style.textTransform = 'uppercase';
        field.addEventListener('input', function () {
            field.value = field.value.toUpperCase();
        });
    });

    if (window.ChartDataLabels) {
        Chart.register(ChartDataLabels);
    }
    const userApplicationCanvas = document.getElementById('userApplicationChart');
    if (userApplicationCanvas) {
        new Chart(userApplicationCanvas, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_keys($applicationCounts), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
                datasets: [{
                    label: 'Jumlah pengajuan',
                    data: <?= json_encode(array_values($applicationCounts), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>,
                    backgroundColor: ['#2563eb', '#0d9488', '#f59e0b', '#6366f1', '#0891b2'],
                    borderRadius: 8,
                    maxBarThickness: 34
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    datalabels: {
                        anchor: 'end',
                        align: 'right',
                        color: '#15304d',
                        font: { size: 13, weight: '500' },
                        formatter: value => value.toLocaleString('id-ID')
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: 'rgba(148,163,184,.2)' }
                    },
                    y: { grid: { display: false } }
                }
            }
        });
    }

    const yearlyData = <?= json_encode(array_column($trend, 'total', 'year'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const yearlyActiveDistricts = <?= json_encode(array_column($trend, 'active_districts', 'year'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const yearlyHighestDistricts = <?= json_encode(array_column($trend, 'highest_district', 'year'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    const years = Object.keys(yearlyData).map(Number);
    const chartCtx = document.getElementById('tkaChart');
    const selectedYearLabel = document.getElementById('selectedYearLabel');
    const selectedYearTotal = document.getElementById('selectedYearTotal');
    const activeDistrictSummary = document.getElementById('activeDistrictSummary');
    const selectedYearActiveDistricts = document.getElementById('selectedYearActiveDistricts');
    const highestDistrictSummary = document.getElementById('highestDistrictSummary');
    const selectedYearHighestDistrict = document.getElementById('selectedYearHighestDistrict');
    const yearFilter = document.getElementById('yearFilter');

    if (chartCtx) {
        new Chart(chartCtx, {
            type: 'line',
            data: {
                labels: years,
                datasets: [{
                    label: 'Jumlah TKA',
                    data: years.map(year => yearlyData[year]),
                    borderColor: '#1d4ed8',
                    backgroundColor: 'rgba(29, 78, 216, 0.16)',
                    borderWidth: 3,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#1d4ed8',
                    fill: true,
                    tension: 0.35
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    datalabels: {
                        anchor: 'end',
                        align: 'top',
                        color: '#123d7a',
                        font: { weight: '700', size: 11 },
                        formatter: (value) => value.toLocaleString('id-ID')
                    },
                    tooltip: { enabled: false }
                },
                scales: {
                    x: { grid: { display: false } },
                    y: {
                        beginAtZero: false,
                        ticks: {
                            callback: (value) => `${value.toLocaleString('id-ID')}`
                        }
                    }
                }
            }
        });

        function updateSummary(year) {
            const total = yearlyData[year] || 0;
            const activeDistricts = yearlyActiveDistricts[year] || 0;
            const highestDistrict = yearlyHighestDistricts[year] || '';
            selectedYearLabel.textContent = year;
            selectedYearTotal.textContent = total.toLocaleString('id-ID');
            selectedYearActiveDistricts.textContent = activeDistricts.toLocaleString('id-ID');
            activeDistrictSummary.hidden = activeDistricts === 0;
            selectedYearHighestDistrict.textContent = highestDistrict;
            highestDistrictSummary.hidden = highestDistrict === '';
        }

        yearFilter.addEventListener('change', function () {
            const selectedYear = Number(this.value);
            updateSummary(selectedYear);
        });

        updateSummary(<?= $latestTrend['year'] ?>);
    }
</script>
<script src="<?= $assetPath ?>mobile-operator.js"></script>
<script src="<?= $assetPath ?>email-domain.js"></script>
<script src="<?= $assetPath ?>indonesia-region-combobox.js"></script>
</body>
</html>
