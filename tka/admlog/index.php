<?php
ob_start();
require __DIR__ . '/../includes/app.php';

if (isset($_GET['logout'])) {
    session_destroy();
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'login') {
        $usernameInput = $_POST['username'] ?? $_POST['name'] ?? '';
        $passwordInput = $_POST['password'] ?? '';
        $username = is_string($usernameInput) ? trim($usernameInput) : '';
        $password = is_string($passwordInput) ? $passwordInput : '';
        $clientIp = login_client_ip();
        $retryAfter = login_rate_limit_remaining($username, $clientIp);
        if ($retryAfter > 0) {
            flash('error', login_rate_limit_message($retryAfter));
            redirect('index.php');
        }
        $turnstileTokenInput = $_POST['cf-turnstile-response'] ?? '';
        $turnstileToken = is_string($turnstileTokenInput) ? trim($turnstileTokenInput) : '';
        $turnstileResult = verify_turnstile_token($turnstileToken, 'admin_login');
        if ($turnstileResult !== true) {
            if ($turnstileResult === false) {
                $retryAfter = record_login_failure($username, $clientIp, false);
                if ($retryAfter > 0) {
                    flash('error', login_rate_limit_message($retryAfter));
                    redirect('index.php');
                }
            }
            flash('error', $turnstileResult === null
                ? 'Verifikasi keamanan sementara tidak tersedia. Silakan coba kembali nanti.'
                : 'Verifikasi CAPTCHA gagal. Silakan ulangi tantangan.');
            redirect('index.php');
        }
        $user = find_user_by_username($username, 'super_admin');
        if ($user && password_verify($password, $user['password'])) {
            clear_account_login_failures($username, $clientIp);
            session_regenerate_id(true);
            mark_last_login($user['id']);
            $user['last_login'] = date('Y-m-d H:i:s');
            $_SESSION['user'] = $user;
            redirect('index.php');
        }
        $retryAfter = record_login_failure($username, $clientIp);
        if ($retryAfter > 0) {
            flash('error', login_rate_limit_message($retryAfter));
            redirect('index.php');
        }
        flash('error', 'Kredensial super admin tidak sesuai.');
        redirect('index.php');
    }

    require_admin();
    if ($action === 'add_user') {
        $username = trim($_POST['username'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $jabatan = trim($_POST['jabatan'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $perusahaan = trim($_POST['perusahaan'] ?? '');
        $alamatPerusahaan = trim($_POST['alamat_perusahaan'] ?? '');
        $kabKotaPerusahaan = trim($_POST['kab_kota_perusahaan'] ?? '');
        $kecamatanPerusahaan = trim($_POST['kecamatan_perusahaan'] ?? '');
        $desaKelurahanPerusahaan = trim($_POST['desa_kelurahan_perusahaan'] ?? '');
        $noWhatsapp = trim($_POST['no_whatsapp'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($username === '' || strlen($password) < 8) {
            flash('error', 'Username dan password wajib diisi minimal 8 karakter.');
        } elseif (find_user_by_username($username)) {
            flash('error', 'Username tersebut sudah terdaftar.');
        } else {
            $insert = db()->prepare('INSERT INTO users (id, name, username, email, jabatan, perusahaan, alamat_perusahaan, kab_kota_perusahaan, kecamatan_perusahaan, desa_kelurahan_perusahaan, no_whatsapp, foto_profil, password, role, account_status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $insert->execute([
                'usr-' . bin2hex(random_bytes(6)),
                $name !== '' ? $name : '',
                $username,
                $email !== '' ? $email : null,
                $jabatan,
                $perusahaan,
                $alamatPerusahaan,
                $kabKotaPerusahaan,
                $kecamatanPerusahaan,
                $desaKelurahanPerusahaan,
                $noWhatsapp,
                '',
                password_hash($password, PASSWORD_DEFAULT),
                'user',
                'active',
                date('Y-m-d'),
            ]);
            flash('success', 'User baru berhasil ditambahkan. User perlu melengkapi profil saat login pertama kali.');
        }
    } elseif ($action === 'update_user') {
        $id = $_POST['id'] ?? '';
        $name = trim($_POST['name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $jabatan = trim($_POST['jabatan'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $perusahaan = trim($_POST['perusahaan'] ?? '');
        $alamatPerusahaan = trim($_POST['alamat_perusahaan'] ?? '');
        $kabKotaPerusahaan = trim($_POST['kab_kota_perusahaan'] ?? '');
        $kecamatanPerusahaan = trim($_POST['kecamatan_perusahaan'] ?? '');
        $desaKelurahanPerusahaan = trim($_POST['desa_kelurahan_perusahaan'] ?? '');
        $noWhatsapp = trim($_POST['no_whatsapp'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($id === '' || $name === '' || $username === '') {
            flash('error', 'Nama dan username wajib diisi untuk menyimpan perubahan.');
        } elseif ($password !== '' && strlen($password) < 8) {
            flash('error', 'Password baru minimal 8 karakter.');
        } else {
            $sql = "UPDATE users SET name = ?, username = ?, email = ?, jabatan = ?, perusahaan = ?, alamat_perusahaan = ?, kab_kota_perusahaan = ?, kecamatan_perusahaan = ?, desa_kelurahan_perusahaan = ?, no_whatsapp = ?";
            $params = [
                $name,
                $username,
                $email !== '' ? $email : null,
                $jabatan,
                $perusahaan,
                $alamatPerusahaan,
                $kabKotaPerusahaan,
                $kecamatanPerusahaan,
                $desaKelurahanPerusahaan,
                $noWhatsapp,
            ];
            if ($password !== '') {
                $sql .= ', password = ?';
                $params[] = password_hash($password, PASSWORD_DEFAULT);
            }
            $sql .= " WHERE id = ? AND role = 'user'";
            $params[] = $id;
            db()->prepare($sql)->execute($params);
            flash('success', 'Profil user berhasil diperbarui.');
        }
    } elseif ($action === 'update_user_status') {
        $id = is_string($_POST['id'] ?? null) ? trim($_POST['id']) : '';
        $requestedStatus = is_string($_POST['account_status'] ?? null) ? $_POST['account_status'] : '';
        $statusLabels = [
            'active' => 'Aktif',
            'limited' => 'Limited',
            'suspended' => 'Suspend',
            'deleted' => 'Deleted',
            'hard_deleted' => 'Delete Permanently',
        ];
        $targetQuery = db()->prepare("SELECT id FROM users WHERE id = ? AND role = 'user'");
        $targetQuery->execute([$id]);
        if ($id === '' || !$targetQuery->fetchColumn()) {
            flash('error', 'User tidak ditemukan.');
        } elseif (!isset($statusLabels[$requestedStatus])) {
            flash('error', 'Pilihan status user tidak valid.');
        } else {
            if ($requestedStatus === 'hard_deleted') {
                $documentRows = db()->prepare('SELECT stored_name, completion_document_stored_name FROM documents WHERE user_id = ?');
                $documentRows->execute([$id]);
                foreach ($documentRows as $doc) {
                    if (!empty($doc['stored_name'])) {
                        @unlink(UPLOAD_DIR . '/' . basename($doc['stored_name']));
                    }
                    if (!empty($doc['completion_document_stored_name'])) {
                        @unlink(UPLOAD_DIR . '/' . basename($doc['completion_document_stored_name']));
                    }
                }
                $deleteUser = db()->prepare("DELETE FROM users WHERE id = ? AND role = 'user'");
                $deleteUser->execute([$id]);
                flash('success', 'Akun user berhasil dihapus secara permanen dari database.');
            } else {
                $updateStatus = db()->prepare("UPDATE users SET account_status = ? WHERE id = ? AND role = 'user'");
                $updateStatus->execute([$requestedStatus, $id]);
                flash('success', 'Status user berhasil diubah menjadi ' . $statusLabels[$requestedStatus] . '.');
            }
        }
    } elseif ($action === 'delete_doc') {
        $id = $_POST['id'] ?? '';
        foreach (documents() as $doc) {
            if ($doc['id'] === $id && !empty($doc['stored_name'])) @unlink(UPLOAD_DIR . '/' . basename($doc['stored_name']));
            if ($doc['id'] === $id && !empty($doc['completion_document_stored_name'])) @unlink(UPLOAD_DIR . '/' . basename($doc['completion_document_stored_name']));
            if ($doc['id'] === $id) {
                $application = tka_application_for_document($doc['id']);
                $photo = is_array($application) ? ($application['_foto_tka'] ?? null) : null;
                if (is_array($photo) && !empty($photo['stored_name'])) @unlink(TKA_PHOTO_DIR . '/' . basename($photo['stored_name']));
            }
        }
        $delete = db()->prepare('DELETE FROM documents WHERE id = ?');
        $delete->execute([$id]);
        flash('success', 'Dokumen dihapus dari arsip.');
    }
    redirect('index.php');
}

$user = current_user();
$flash = take_flash();
if (!$user || $user['role'] !== 'super_admin'):
$turnstileConfigured = turnstile_is_configured();
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Super Admin | <?= e(APP_NAME) ?></title><link rel="icon" type="image/png" href="../assets/img/logo_bakesbangpol_2026.png"><link rel="stylesheet" href="../assets/style.css"><link rel="stylesheet" href="../assets/admin.css"><link rel="stylesheet" href="../assets/modern.css"><link rel="stylesheet" href="../assets/ui-refresh.css"><?php if ($turnstileConfigured): ?><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script><?php endif; ?></head><body class="admin-login"><div class="admin-login-card"><div class="brand-mark dark">BAKES<span>BANGPOL</span></div><p class="eyebrow">Ruang kendali &middot; internal</p><h1>Super admin</h1><p class="muted">Kelola akses pengguna dan seluruh arsip layanan.</p><?php if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?><form method="post" class="stack-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="login"><label>Username<input type="text" name="username" value="admin" required></label><label>Kata sandi<input type="password" name="password" placeholder="Masukkan kata sandi" required></label><?php if ($turnstileConfigured): ?><div class="cf-turnstile" data-sitekey="<?= e(turnstile_site_key()) ?>" data-action="admin_login"></div><?php else: ?><div class="alert error">Login belum tersedia karena konfigurasi Turnstile belum lengkap.</div><?php endif; ?><button class="button button-dark" type="submit"<?= $turnstileConfigured ? '' : ' disabled' ?>>Masuk ke ruang kendali <span>&#8594;</span></button></form><a class="back-link" href="../index.php">&#8592; Kembali ke portal pengguna</a></div></body></html>
<?php exit; endif;
$users = users();
$documents = documents();
$regularUsers = array_values(array_filter($users, fn (array $item): bool => $item['role'] === 'user'));
usort($regularUsers, static function (array $left, array $right): int {
    $byCompany = strcasecmp(
        trim((string) ($left['perusahaan'] ?? '')),
        trim((string) ($right['perusahaan'] ?? ''))
    );
    return $byCompany !== 0 ? $byCompany : strcasecmp($left['name'], $right['name']);
});
$activeUserCount = count(array_filter($regularUsers, fn (array $item): bool => ($item['account_status'] ?? 'active') === 'active'));
$clientUsers = array_map(
    static fn (array $item): array => array_intersect_key($item, array_flip([
        'id',
        'username',
        'name',
        'jabatan',
        'email',
        'perusahaan',
        'alamat_perusahaan',
        'kab_kota_perusahaan',
        'kecamatan_perusahaan',
        'desa_kelurahan_perusahaan',
        'no_whatsapp',
        'last_login',
        'account_status',
    ])),
    $regularUsers
);
usort($clientUsers, static fn (array $left, array $right): int => strcasecmp($left['username'], $right['username']));
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Super Admin | <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="../assets/img/logo_bakesbangpol_2026.png">
    <link rel="stylesheet" href="../assets/style.css">
    <link rel="stylesheet" href="../assets/admin.css">
    <link rel="stylesheet" href="../assets/modern.css">
    <style>
        .date-dot{display:inline-block;width:6px;height:6px;margin-right:7px;border-radius:50%;background:#3185d1;vertical-align:middle}
        .admin-edit-user-panel{min-width:0;max-width:100%;overflow:visible}.admin-edit-user-panel form{min-width:0}.admin-edit-user-panel input,.admin-edit-user-panel select,.admin-edit-user-panel textarea,.admin-edit-user-panel button{width:100%;max-width:100%;min-width:0;box-sizing:border-box}.admin-edit-user-panel textarea{resize:vertical}.admin-edit-user-panel button{white-space:normal}
        .admin-user-picker{position:relative;min-width:0}.admin-user-picker-trigger{display:block;min-height:46px;padding:12px 40px 12px 14px;border:1px solid #d6e1ec;border-radius:10px;background:#fff;color:#15304d;font:inherit;text-align:left;cursor:text}.admin-user-picker::after{position:absolute;top:17px;right:16px;width:8px;height:8px;border-right:2px solid currentColor;border-bottom:2px solid currentColor;content:"";pointer-events:none;transform:rotate(45deg);transition:transform .15s ease}.admin-user-picker--open::after{transform:rotate(225deg)}.admin-user-picker-trigger:focus-visible,.admin-user-picker-trigger[aria-invalid=true]{border-color:#347fba;box-shadow:0 0 0 3px rgba(52,127,186,.13);outline:none}.admin-user-picker-options{position:absolute;z-index:100;top:calc(100% + 6px);right:0;left:0;max-height:202px;overflow-y:auto;border:1px solid #d6e1ec;border-radius:10px;background:#fff;box-shadow:0 14px 28px rgba(15,42,66,.18)}.admin-user-picker--open-above .admin-user-picker-options{top:auto;bottom:calc(100% + 6px)}.admin-user-picker-options[hidden],.admin-user-picker-option[hidden],.admin-user-picker-empty[hidden],.admin-user-picker-error[hidden]{display:none}.admin-user-picker-option{display:flex;align-items:center;min-height:40px;padding:0 12px;overflow:hidden;color:#15304d;text-overflow:ellipsis;white-space:nowrap;cursor:pointer}.admin-user-picker-option:hover,.admin-user-picker-option.is-active,.admin-user-picker-option[aria-selected=true]{background:#eaf2fb}.admin-user-picker-empty{display:flex;align-items:center;min-height:40px;padding:0 12px;color:#64748b}.admin-user-picker-error{display:block;margin-top:6px;color:#b91c1c;font-size:12px;font-weight:600}
        body.admin-shell .admin-grid>.user-tools-column{grid-column:2;display:grid;align-content:start;gap:20px;min-width:0}body.admin-shell .user-tools-column>.upload-panel{min-width:0;padding:20px;border-radius:20px}
        .user-access-table{min-width:850px}.user-access-table th,.user-access-table td{vertical-align:middle}.user-access-table thead th{position:sticky;top:0;z-index:2}.account-status{display:inline-flex;align-items:center;padding:6px 11px;border-radius:999px;font-size:11px;font-weight:800;white-space:nowrap}.account-status-active{color:#17643b;background:#dcf4e5}.account-status-suspended{color:#805b00;background:#fff2c2}.account-status-limited{color:#a3480a;background:#ffead8}.account-status-deleted{color:#a52c2c;background:#ffe0e0}.user-status-actions{display:flex;align-items:center;gap:8px;min-width:205px}.user-status-actions select{min-width:120px;padding:8px 10px;border:1px solid #d5e2f0;border-radius:7px;background:#fff;color:#15304d;font:inherit;font-size:12px}.user-status-actions button{padding:8px 11px;border:0;border-radius:7px;background:#1559a6;color:#fff;font-size:11px;font-weight:800;cursor:pointer}
        .user-company-search-label{display:block;margin:0 0 6px;color:#15304d;font-size:13px;font-weight:700}.user-company-search{display:block;width:min(100%,420px);box-sizing:border-box;margin-bottom:14px;padding:11px 13px;border:1px solid #d5e2f0;border-radius:9px;background:#fff;color:#15304d;font:inherit}
        @media(max-width:850px){.user-status-actions{align-items:stretch;flex-direction:column;min-width:120px}.user-status-actions button{width:100%}}
        @media(max-width:850px){body.admin-shell .admin-grid>.user-tools-column{grid-column:1}.admin-edit-user-panel{grid-column:1!important}.admin-edit-user-panel form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.admin-edit-user-panel form label:first-of-type,.admin-edit-user-panel form label:nth-of-type(8),.admin-edit-user-panel form button{grid-column:1 / -1}}
        @media(max-width:560px){.admin-edit-user-panel{padding:16px!important}.admin-edit-user-panel form{grid-template-columns:1fr;gap:11px}.admin-edit-user-panel form label:first-of-type,.admin-edit-user-panel form label:nth-of-type(8),.admin-edit-user-panel form button{grid-column:auto}.admin-edit-user-panel h2{font-size:24px}.admin-edit-user-panel input,.admin-edit-user-panel select,.admin-edit-user-panel textarea{font-size:13px}}
    </style>
    <link rel="stylesheet" href="../assets/ui-refresh.css">
    <script>
window.addEventListener('DOMContentLoaded', function () {
    const userTableWrap = document.querySelector('.user-access-table-wrap');
    const userTable = userTableWrap && userTableWrap.querySelector('.user-access-table');
    const userRows = userTable && userTable.tBodies.length
        ? Array.from(userTable.tBodies[0].querySelectorAll('tr[data-user-row]'))
        : [];
    if (userTableWrap && userTable) {
        function limitVisibleUsers() {
            const visibleRows = userRows.filter(function (row) { return !row.hidden; });
            if (visibleRows.length <= 30) {
                userTableWrap.style.maxHeight = '';
                userTableWrap.style.overflowY = '';
                return;
            }
            userTableWrap.style.overflowY = 'auto';
            const wrapTop = userTableWrap.getBoundingClientRect().top;
            const firstHiddenRowTop = visibleRows[30].getBoundingClientRect().top;
            userTableWrap.style.maxHeight = (firstHiddenRowTop - wrapTop) + 'px';
        }
        limitVisibleUsers();
        window.addEventListener('resize', limitVisibleUsers);
    }

    const companySearch = document.querySelector('.user-company-search');
    if (companySearch) {
        const noResultsRow = document.querySelector('.user-search-empty-row');
        companySearch.addEventListener('input', function () {
            const query = companySearch.value.trim().toLocaleLowerCase('id-ID');
            let visibleCount = 0;
            userRows.forEach(function (row) {
                const company = row.cells[0].textContent.trim().toLocaleLowerCase('id-ID');
                row.hidden = !company.includes(query);
                if (!row.hidden) visibleCount++;
            });
            if (noResultsRow) noResultsRow.hidden = visibleCount > 0 || userRows.length === 0;
            if (userTableWrap && userTable) limitVisibleUsers();
        });
    }

    const form = document.querySelector('.upload-panel form');
    if (!form) return;
    const users = <?= json_encode($clientUsers, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
    if (!users.length) return;
    const edit = document.createElement('aside');
    edit.className = 'upload-panel admin-edit-user-panel';
    edit.innerHTML = '<p class="eyebrow">Pengaturan</p><h2>Edit user</h2><form method="post" class="stack-form"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update_user"><input type="hidden" name="id"><label>Pilih user<div class="admin-user-picker"><input type="text" class="admin-user-picker-trigger" autocomplete="off" placeholder="Pilih atau ketik username..." role="combobox" aria-autocomplete="list" aria-haspopup="listbox" aria-expanded="false" aria-controls="admin-user-picker-options"><div id="admin-user-picker-options" class="admin-user-picker-options" role="listbox" hidden></div></div><select name="user_picker" hidden></select><small class="admin-user-picker-error" role="alert" hidden>Pilih username terlebih dahulu.</small></label><label>Nama<input name="name" required></label><label>Username<input name="username" required></label><label>Jabatan<input name="jabatan"></label><label>Email<input type="email" name="email"></label><label>Perusahaan<input name="perusahaan"></label><label>Alamat Perusahaan<textarea name="alamat_perusahaan" rows="2"></textarea></label><label>Kabupaten/Kota Perusahaan<input name="kab_kota_perusahaan"></label><label>Kecamatan Perusahaan<input name="kecamatan_perusahaan"></label><label>Desa/Kelurahan Perusahaan<input name="desa_kelurahan_perusahaan"></label><label>No Whatsapp<input name="no_whatsapp"></label><label>Password baru<input type="password" name="password" minlength="8" placeholder="Kosongkan jika tidak diubah"></label><button class="button button-primary" type="submit">Simpan perubahan</button></form>';
    document.querySelector('.user-tools-column').appendChild(edit);
    const formEdit = edit.querySelector('form');
    const picker = formEdit.querySelector('[name="user_picker"]');
    const pickerWrap = edit.querySelector('.admin-user-picker');
    const trigger = pickerWrap.querySelector('.admin-user-picker-trigger');
    const options = pickerWrap.querySelector('.admin-user-picker-options');
    const error = edit.querySelector('.admin-user-picker-error');
    const optionItems = [];
    users.forEach(function (account) {
        picker.add(new Option(account.username, account.id));
        const item = document.createElement('div');
        item.id = 'admin-user-picker-option-' + optionItems.length;
        item.className = 'admin-user-picker-option';
        item.setAttribute('role', 'option');
        item.setAttribute('aria-selected', 'false');
        item.dataset.value = account.id;
        item.textContent = account.username;
        item.addEventListener('click', function () {
            selectUser(item);
        });
        options.appendChild(item);
        optionItems.push(item);
    });
    const emptyOption = document.createElement('div');
    emptyOption.className = 'admin-user-picker-empty';
    emptyOption.setAttribute('role', 'option');
    emptyOption.setAttribute('aria-disabled', 'true');
    emptyOption.textContent = 'Username tidak ditemukan.';
    emptyOption.hidden = true;
    options.appendChild(emptyOption);
    picker.hidden = true;
    picker.tabIndex = -1;
    picker.setAttribute('aria-hidden', 'true');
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
        const normalizedQuery = query.trim().toLocaleLowerCase('id-ID');
        let matches = 0;
        optionItems.forEach(function (item) {
            item.hidden = !item.textContent.toLocaleLowerCase('id-ID').includes(normalizedQuery);
            item.classList.remove('is-active');
            item.setAttribute('aria-selected', 'false');
            if (!item.hidden) matches++;
        });
        emptyOption.hidden = matches > 0;
        if (!options.hidden) setActiveOption(0);
    }
    function closeOptions() {
        options.hidden = true;
        trigger.setAttribute('aria-expanded', 'false');
        trigger.removeAttribute('aria-activedescendant');
        pickerWrap.classList.remove('admin-user-picker--open', 'admin-user-picker--open-above');
        activeIndex = -1;
    }
    function openOptions(index) {
        options.hidden = false;
        trigger.setAttribute('aria-expanded', 'true');
        pickerWrap.classList.add('admin-user-picker--open');
        const availableBelow = window.innerHeight - pickerWrap.getBoundingClientRect().bottom;
        pickerWrap.classList.toggle('admin-user-picker--open-above', availableBelow < options.getBoundingClientRect().height);
        setActiveOption(index);
    }
    function fillUser() {
        const account = users.find(function (item) { return item.id === picker.value; });
        if (!account) return;
        formEdit.querySelector('[name="id"]').value = account.id;
        trigger.value = account.username;
        ['name', 'username', 'jabatan', 'email', 'perusahaan', 'alamat_perusahaan', 'kab_kota_perusahaan', 'kecamatan_perusahaan', 'desa_kelurahan_perusahaan', 'no_whatsapp'].forEach(function (field) {
            formEdit.querySelector('[name="' + field + '"]').value = account[field] || '';
        });
    }
    function selectUser(item) {
        picker.value = item.dataset.value;
        trigger.value = item.textContent;
        error.hidden = true;
        trigger.removeAttribute('aria-invalid');
        optionItems.forEach(function (otherItem) {
            otherItem.setAttribute('aria-selected', String(otherItem === item));
        });
        closeOptions();
        fillUser();
        trigger.focus();
    }
    trigger.addEventListener('click', function () {
        if (options.hidden) {
            filterOptions('');
            const selectedIndex = optionItems.findIndex(function (item) { return item.dataset.value === picker.value; });
            openOptions(selectedIndex >= 0 ? selectedIndex : 0);
        }
    });
    trigger.addEventListener('input', function () {
        picker.value = '';
        formEdit.querySelector('[name="id"]').value = '';
        error.hidden = true;
        trigger.removeAttribute('aria-invalid');
        filterOptions(trigger.value);
        if (options.hidden) openOptions(0);
    });
    trigger.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowDown') {
            event.preventDefault();
            if (options.hidden) {
                filterOptions(picker.value ? '' : trigger.value);
                const selectedIndex = optionItems.findIndex(function (item) { return item.dataset.value === picker.value; });
                openOptions(selectedIndex >= 0 ? selectedIndex : 0);
            } else {
                setActiveOption(activeIndex + 1);
            }
        } else if (event.key === 'ArrowUp') {
            event.preventDefault();
            if (options.hidden) {
                filterOptions(picker.value ? '' : trigger.value);
                const selectedIndex = optionItems.findIndex(function (item) { return item.dataset.value === picker.value; });
                openOptions(selectedIndex >= 0 ? selectedIndex : visibleOptions().length - 1);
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
            selectUser(visibleOptions()[activeIndex]);
        } else if (event.key === 'Enter' && !picker.value) {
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
        if (!pickerWrap.contains(event.target)) closeOptions();
    });
    formEdit.addEventListener('submit', function (event) {
        if (picker.value) return;
        event.preventDefault();
        error.hidden = false;
        trigger.setAttribute('aria-invalid', 'true');
        trigger.focus();
        filterOptions(trigger.value);
        openOptions(0);
    });
    fillUser();
    optionItems.forEach(function (item) {
        item.setAttribute('aria-selected', String(item.dataset.value === picker.value));
    });

});
</script>
 </head>
<body class="admin-shell">
<header class="topbar">
    <a class="brand" href="index.php"><span class="brand-symbol">B</span><span><strong>BAKESBANGPOL</strong><small>Ruang Kendali</small></span></a>
    <nav class="admin-nav" aria-label="Navigasi admin">
        <a href="dokumen.php">Dokumen</a>
        <a href="rekapitulasi.php">Rekapitulasi</a>
    </nav>
    <div class="topbar-user"><span class="avatar admin-avatar">SA</span><span>Super Admin</span><a href="index.php?logout=1" class="logout-link">Keluar</a></div>
</header>
<main class="dashboard-wrap">
    <div class="welcome-row">
        <div><p class="eyebrow">Ruang kendali</p><h1>Kontrol layanan.</h1><p class="muted">Satu tempat untuk mengatur akses dan arsip pencatatan.</p></div>
        <div class="date-chip"><span class="date-dot" aria-hidden="true"></span><?= e(date('l, d F Y')) ?></div>
    </div>
    <?php if ($flash): ?><div class="alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
    <section class="stat-grid">
        <div class="stat-card"><span>User aktif</span><strong><?= $activeUserCount ?></strong><small>Di luar akun admin</small></div>
        <div class="stat-card accent"><span>Total arsip</span><strong><?= count($documents) ?></strong><small>Dokumen tersimpan</small></div>
        <div class="stat-card"><span>Sedang ditinjau</span><strong><?= count(array_filter($documents, fn (array $doc): bool => $doc['status'] === 'Sedang Ditinjau')) ?></strong><small>Menunggu tindakan admin</small></div>
    </section>
    <section class="admin-grid">
        <div class="section-block">
            <div class="section-heading"><div><p class="eyebrow">Akses portal</p><h2>Daftar user</h2></div></div>
            <label class="user-company-search-label" for="user-company-search">Cari nama perusahaan</label>
            <input id="user-company-search" class="user-company-search" type="search" placeholder="Ketik nama perusahaan..." autocomplete="off">
            <div class="table-wrap user-access-table-wrap">
                <table class="user-access-table">
                    <thead><tr><th>Perusahaan</th><th>Nama</th><th>Terakhir login</th><th>Bergabung</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                    <?php foreach ($regularUsers as $item): ?>
                        <tr data-user-row>
                            <td><?= e(trim((string) ($item['perusahaan'] ?? '')) ?: '-') ?></td>
                            <td><strong><?= e($item['name']) ?></strong></td>
                            <td><?= e(!empty($item['last_login']) ? $item['last_login'] : 'Belum pernah login') ?></td>
                            <td><?= e(format_date($item['created_at'])) ?></td>
                            <?php $accountStatus = $item['account_status'] ?? 'active'; ?>
                            <?php $accountStatusLabels = ['active' => 'Aktif', 'suspended' => 'Suspend', 'limited' => 'Limit', 'deleted' => 'Deleted']; ?>
                            <td><span class="account-status account-status-<?= e($accountStatus) ?>"><?= e($accountStatusLabels[$accountStatus] ?? 'Tidak diketahui') ?></span></td>
                            <td>
                                <form method="post" class="user-status-actions" onsubmit="return this.account_status.value !== 'deleted' || confirm('Tandai akun ini sebagai Deleted? Data dan dokumen tetap disimpan untuk keperluan audit.')">
                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="update_user_status">
                                    <input type="hidden" name="id" value="<?= e($item['id']) ?>">
                                    <select name="account_status" aria-label="Aksi untuk <?= e($item['name']) ?>" required>
                                        <option value="" selected disabled>Pilih aksi</option>
                                        <option value="limited">Limited</option>
                                        <option value="suspended">Suspend</option>
                                        <option value="deleted">Delete</option>
                                        <option value="hard_deleted">Delete Permanently</option>
                                        <?php if ($accountStatus !== 'active'): ?><option value="active">Aktifkan</option><?php endif; ?>
                                    </select>
                                    <button type="submit">Terapkan</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$regularUsers): ?><tr><td colspan="6" class="muted">Belum ada user tambahan.</td></tr><?php endif; ?>
                    <tr class="user-search-empty-row" hidden><td colspan="6" class="muted">Tidak ada perusahaan yang cocok dengan pencarian.</td></tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="user-tools-column">
            <aside class="upload-panel">
                <p class="eyebrow">Akses baru</p><h2>Tambah user</h2>
                <form method="post" class="stack-form">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="add_user">
                    <label>Nama lengkap<input type="text" name="name" placeholder="Nama user"></label>
                    <label>Username<input type="text" name="username" placeholder="Username login" required></label>
                    <label>Jabatan<input type="text" name="jabatan" placeholder="Jabatan"></label>
                    <label>Email<input type="email" name="email" placeholder="user@instansi.go.id"></label>
                    <label>Perusahaan<input type="text" name="perusahaan" placeholder="Nama perusahaan"></label>
                    <label>Alamat perusahaan<textarea name="alamat_perusahaan" rows="2" placeholder="Alamat perusahaan"></textarea></label>
                    <label>Kabupaten/Kota perusahaan<input type="text" name="kab_kota_perusahaan"></label>
                    <label>Kecamatan perusahaan<input type="text" name="kecamatan_perusahaan"></label>
                    <label>Desa/Kelurahan perusahaan<input type="text" name="desa_kelurahan_perusahaan"></label>
                    <label>No. WhatsApp<input type="text" name="no_whatsapp" placeholder="08**********"></label>
                    <label>Kata sandi awal<input type="password" name="password" placeholder="Minimal 8 karakter" minlength="8" required></label>
                    <button class="button button-primary" type="submit">Tambahkan user <span>＋</span></button>
                </form>
            </aside>
        </div>
    </section>
    <section class="section-block archive-block">
        <div class="section-heading"><div><p class="eyebrow">Pusat arsip</p><h2>Semua dokumen</h2></div><span class="count-label"><?= count($documents) ?> berkas</span></div>
        <div class="table-wrap archive-table-wrap">
            <table>
                <thead><tr><th>Berkas</th><th>Pemilik</th><th>Jenis</th><th>Status</th><th>Tanggal</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($documents as $doc): ?>
                    <tr>
                        <td><strong><?= e($doc['name']) ?></strong><small class="table-subtext"><?= e($doc['format']) ?> · <?= e(format_size((int) $doc['size'])) ?></small></td>
                        <td><?= e($doc['user_name']) ?></td>
                        <td><?= e($doc['type']) ?></td>
                        <td><span class="badge <?= $doc['status'] === 'Dokumen sudah selesai' ? 'success' : 'pending' ?>"><?= e($doc['status']) ?></span></td>
                        <td><?= e(format_date($doc['created_at'])) ?></td>
                        <td><form method="post" onsubmit="return confirm('Hapus berkas ini?')"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_doc"><input type="hidden" name="id" value="<?= e($doc['id']) ?>"><button class="icon-button danger" title="Hapus berkas" aria-label="Hapus berkas">×</button></form></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$documents): ?><tr><td colspan="6" class="muted">Belum ada arsip masuk.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
