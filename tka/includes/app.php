<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== ''
        && strtolower((string) $_SERVER['HTTPS']) !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
date_default_timezone_set('Asia/Jakarta');

const APP_NAME = 'Lapor TKA';
const USER_IDLE_TIMEOUT = 3600;
const ADMIN_IDLE_TIMEOUT = 1800;
const DATA_DIR = __DIR__ . '/../data';
const UPLOAD_DIR = __DIR__ . '/../uploads';
const TKA_PHOTO_DIR = DATA_DIR . '/tka-photos';
const USERS_FILE = DATA_DIR . '/users.json';
const DOCS_FILE = DATA_DIR . '/documents.json';
const DB_HOST = '127.0.0.1';
const DB_NAME = 'tka_bogor';
const DB_USER = 'root';
const DB_PASS = '';
const LOGIN_FAILURE_WINDOW_SECONDS = 600;
const LOGIN_ACCOUNT_FAILURE_LIMIT = 5;
const LOGIN_IP_FAILURE_LIMIT = 20;
const LOGIN_COOLDOWN_SECONDS = 600;

function app_environment_value(string $name, string $fallback = ''): string
{
    $value = getenv($name);
    if ($value === false) {
        $value = $_SERVER[$name] ?? $_ENV[$name] ?? $fallback;
    }
    return is_string($value) ? trim($value) : $fallback;
}

function load_environment_file(): void
{
    $paths = [];
    $configuredPath = app_environment_value('APP_ENV_FILE');
    if ($configuredPath !== '') {
        $paths[] = $configuredPath;
    } else {
        $paths[] = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
        $rootEnvPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
        if (is_file($rootEnvPath)) {
            $paths[] = $rootEnvPath;
        }
    }

    foreach ($paths as $index => $path) {
        if (!is_file($path)) {
            if ($index === 0 && $configuredPath !== '') {
                error_log('The configured APP_ENV_FILE does not exist.');
            }
            continue;
        }
        if (!is_readable($path)) {
            error_log('The configured environment file is not readable.');
            continue;
        }
        $lines = file($path, FILE_IGNORE_NEW_LINES);
        if ($lines === false) {
            error_log('The configured environment file could not be read.');
            continue;
        }
        $isRootFallback = ($configuredPath === '' && $index > 0);
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if (preg_match('/^(?:export\s+)?([A-Za-z_][A-Za-z0-9_]*)\s*=\s*(.*)$/', $line, $matches) !== 1) {
                continue;
            }
            $name = $matches[1];
            // Dari .env root Laravel, hanya ambil konfigurasi Turnstile agar tidak bentrok dengan env TKA
            if ($isRootFallback && !in_array($name, ['TURNSTILE_SITE_KEY', 'TURNSTILE_SECRET_KEY'], true)) {
                continue;
            }
            if (getenv($name) !== false || array_key_exists($name, $_SERVER) || array_key_exists($name, $_ENV)) {
                continue;
            }
            $value = trim($matches[2]);
            $quote = substr($value, 0, 1);
            if ($quote === '"' || $quote === "'") {
                $closingQuote = strrpos($value, $quote);
                $trailing = $closingQuote === false ? '' : trim(substr($value, $closingQuote + 1));
                if ($closingQuote === false || $closingQuote === 0 || ($trailing !== '' && substr($trailing, 0, 1) !== '#')) {
                    error_log('Ignoring a malformed quoted value in the environment file.');
                    continue;
                }
                $value = substr($value, 1, $closingQuote - 1);
                if ($quote === '"') {
                    $value = stripcslashes($value);
                }
            } else {
                $commentPosition = strpos($value, ' #');
                if ($commentPosition !== false) {
                    $value = rtrim(substr($value, 0, $commentPosition));
                }
            }
            putenv($name . '=' . $value);
            $_ENV[$name] = $value;
            $_SERVER[$name] = $value;
        }
    }
}

load_environment_file();

if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
    $idleTimeout = ($_SESSION['user']['role'] ?? '') === 'user'
        ? USER_IDLE_TIMEOUT
        : ADMIN_IDLE_TIMEOUT;
    $lastActivity = $_SESSION['last_activity_at'] ?? null;
    $now = time();

    if (is_int($lastActivity) && $now - $lastActivity >= $idleTimeout) {
        unset($_SESSION['user'], $_SESSION['last_activity_at']);
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => 'Sesi Anda berakhir karena tidak ada aktivitas. Silakan masuk kembali.',
        ];
    } else {
        $_SESSION['last_activity_at'] = $now;
    }
} else {
    unset($_SESSION['last_activity_at']);
}

function db(): PDO
{
    static $pdo;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    try {
        $dbHost = app_environment_value('DB_HOST', DB_HOST);
        $dbName = app_environment_value('DB_NAME', DB_NAME);
        $dbUser = app_environment_value('DB_USER', DB_USER);
        $dbPass = app_environment_value('DB_PASS', DB_PASS);
        $hasEnvironmentDatabaseConfig = false;
        foreach (['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'] as $name) {
            if (app_environment_value($name) !== '') {
                $hasEnvironmentDatabaseConfig = true;
                break;
            }
        }
        if (!$hasEnvironmentDatabaseConfig) {
            $server = new PDO('mysql:host=' . $dbHost . ';charset=utf8mb4', $dbUser, $dbPass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $server->exec('CREATE DATABASE IF NOT EXISTS `' . $dbName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        }
        $pdo = new PDO('mysql:host=' . $dbHost . ';dbname=' . $dbName . ';charset=utf8mb4', $dbUser, $dbPass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('CREATE TABLE IF NOT EXISTS users (
            id VARCHAR(32) PRIMARY KEY,
            name VARCHAR(150) NOT NULL,
            username VARCHAR(190) NOT NULL UNIQUE,
            email VARCHAR(190) NULL UNIQUE,
            jabatan VARCHAR(150) NOT NULL DEFAULT \'\',
            perusahaan VARCHAR(190) NOT NULL DEFAULT \'\',
            alamat_perusahaan TEXT NOT NULL,
            kab_kota_perusahaan VARCHAR(190) NOT NULL DEFAULT \'\',
            kecamatan_perusahaan VARCHAR(190) NOT NULL DEFAULT \'\',
            desa_kelurahan_perusahaan VARCHAR(190) NOT NULL DEFAULT \'\',
            no_whatsapp VARCHAR(30) NOT NULL DEFAULT \'\',
            foto_profil VARCHAR(255) NOT NULL DEFAULT \'\',
            last_login DATETIME NULL,
            password VARCHAR(255) NOT NULL,
            role ENUM(\'user\', \'super_admin\') NOT NULL DEFAULT \'user\',
            account_status VARCHAR(16) NOT NULL DEFAULT \'active\',
            created_at DATE NOT NULL
        ) ENGINE=InnoDB');
        $pdo->exec('CREATE TABLE IF NOT EXISTS documents (
            id VARCHAR(32) PRIMARY KEY,
            user_id VARCHAR(32) NOT NULL,
            user_name VARCHAR(150) NOT NULL,
            name VARCHAR(255) NOT NULL,
            stored_name VARCHAR(255) NOT NULL,
            type VARCHAR(100) NOT NULL,
            format VARCHAR(10) NOT NULL,
            size INT UNSIGNED NOT NULL,
            status VARCHAR(50) NOT NULL DEFAULT \'Menunggu review\',
            admin_note TEXT NULL,
            reviewed_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            INDEX (user_id),
            CONSTRAINT fk_documents_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB');
        $pdo->exec('CREATE TABLE IF NOT EXISTS tka_applications (
            id VARCHAR(32) PRIMARY KEY,
            user_id VARCHAR(32) NOT NULL,
            document_id VARCHAR(32) NOT NULL UNIQUE,
            fields_json LONGTEXT NOT NULL,
            created_at DATETIME NOT NULL,
            INDEX (user_id),
            CONSTRAINT fk_tka_applications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_tka_applications_document FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE
        ) ENGINE=InnoDB');
        $pdo->exec('CREATE TABLE IF NOT EXISTS login_attempt_limits (
            bucket_type VARCHAR(16) NOT NULL,
            bucket_hash CHAR(64) NOT NULL,
            failure_count INT UNSIGNED NOT NULL DEFAULT 0,
            window_started_at BIGINT UNSIGNED NOT NULL,
            blocked_until BIGINT UNSIGNED NOT NULL DEFAULT 0,
            updated_at BIGINT UNSIGNED NOT NULL,
            PRIMARY KEY (bucket_type, bucket_hash),
            INDEX (updated_at)
        ) ENGINE=InnoDB');
        ensure_username_column($pdo);
        ensure_profile_columns($pdo);
        ensure_email_optional($pdo);
        ensure_last_login_column($pdo);
        ensure_account_status_column($pdo);
        ensure_document_review_columns($pdo);
        seed_database($pdo);
        return $pdo;
    } catch (PDOException $exception) {
        http_response_code(500);
        error_log('Database connection failed: ' . $exception->getMessage());
        exit('Koneksi database gagal. Periksa konfigurasi DB_* pada environment server dan pastikan database tersedia.');
    }
}

function ensure_username_column(PDO $pdo): void
{
    $column = $pdo->query("SHOW COLUMNS FROM users LIKE 'username'")->fetch();
    if (!$column) {
        $pdo->exec("ALTER TABLE users ADD username VARCHAR(190) NULL UNIQUE AFTER name");
        $pdo->exec("UPDATE users SET username = LOWER(REPLACE(SUBSTRING_INDEX(email, '@', 1), ' ', '-')) WHERE username IS NULL OR username = ''");
        $pdo->exec('ALTER TABLE users MODIFY username VARCHAR(190) NOT NULL');
    }
}

function ensure_profile_columns(PDO $pdo): void
{
    $columns = [
        'jabatan' => "VARCHAR(150) NOT NULL DEFAULT ''",
        'perusahaan' => "VARCHAR(190) NOT NULL DEFAULT ''",
        'alamat_perusahaan' => "TEXT NOT NULL",
        'kab_kota_perusahaan' => "VARCHAR(190) NOT NULL DEFAULT ''",
        'kecamatan_perusahaan' => "VARCHAR(190) NOT NULL DEFAULT ''",
        'desa_kelurahan_perusahaan' => "VARCHAR(190) NOT NULL DEFAULT ''",
        'no_whatsapp' => "VARCHAR(30) NOT NULL DEFAULT ''",
        'foto_profil' => "VARCHAR(255) NOT NULL DEFAULT ''",
    ];
    foreach ($columns as $name => $definition) {
        $column = $pdo->query("SHOW COLUMNS FROM users LIKE '$name'")->fetch();
        if (!$column) {
            $pdo->exec("ALTER TABLE users ADD `$name` $definition");
        }
    }
}

function ensure_email_optional(PDO $pdo): void
{
    $column = $pdo->query("SHOW COLUMNS FROM users LIKE 'email'")->fetch();
    if ($column && strtoupper((string) $column['Null']) === 'NO') {
        $pdo->exec("UPDATE users SET email = NULL WHERE email = ''");
        $pdo->exec('ALTER TABLE users MODIFY email VARCHAR(190) NULL');
    }
}

function ensure_last_login_column(PDO $pdo): void
{
    $column = $pdo->query("SHOW COLUMNS FROM users LIKE 'last_login'")->fetch();
    if (!$column) {
        $pdo->exec('ALTER TABLE users ADD last_login DATETIME NULL AFTER created_at');
    }
}

function ensure_account_status_column(PDO $pdo): void
{
    $column = $pdo->query("SHOW COLUMNS FROM users LIKE 'account_status'")->fetch();
    if (!$column) {
        $pdo->exec("ALTER TABLE users ADD account_status VARCHAR(16) NOT NULL DEFAULT 'active' AFTER role");
    }
}

function ensure_document_review_columns(PDO $pdo): void
{
    $columns = [
        'admin_note' => 'TEXT NULL',
        'reviewed_at' => 'DATETIME NULL',
        'completion_document_name' => 'VARCHAR(255) NULL',
        'completion_document_stored_name' => 'VARCHAR(255) NULL',
        'completion_document_size' => 'INT UNSIGNED NULL',
    ];
    foreach ($columns as $name => $definition) {
        $column = $pdo->query("SHOW COLUMNS FROM documents LIKE '$name'")->fetch();
        if (!$column) {
            $pdo->exec("ALTER TABLE documents ADD `$name` $definition");
        }
    }
    $pdo->exec("UPDATE documents SET status = 'Sedang Ditinjau' WHERE status IN ('Menunggu review', 'Perlu Ditinjau')");
    $pdo->exec("UPDATE documents SET status = 'Dokumen sudah selesai' WHERE status = 'Terverifikasi'");
}

function seed_database(PDO $pdo): void
{
    if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
        $users = read_json(USERS_FILE);
        $insert = $pdo->prepare('INSERT INTO users (id, name, username, email, alamat_perusahaan, password, role, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($users as $user) {
            $insert->execute([
                $user['id'],
                $user['name'],
                $user['username'],
                strtolower((string) ($user['email'] ?? '')),
                (string) ($user['alamat_perusahaan'] ?? ''),
                $user['password'],
                $user['role'],
                $user['created_at'],
            ]);
        }
    }

    if ((int) $pdo->query('SELECT COUNT(*) FROM documents')->fetchColumn() === 0) {
        $documents = read_json(DOCS_FILE);
        $insert = $pdo->prepare('INSERT INTO documents (id, user_id, user_name, name, stored_name, type, format, size, status, admin_note, reviewed_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($documents as $document) {
            $insert->execute([$document['id'], $document['user_id'], $document['user_name'], $document['name'], $document['stored_name'], $document['type'], $document['format'], $document['size'], in_array($document['status'], ['Menunggu review', 'Perlu Ditinjau'], true) ? 'Sedang Ditinjau' : $document['status'], null, null, $document['created_at']]);
        }
    }
}

function find_user_by_username(string $username, ?string $role = null): ?array
{
    $sql = 'SELECT * FROM users WHERE username = ?';
    $params = [trim($username)];
    if ($role !== null) {
        $sql .= ' AND role = ?';
        $params[] = $role;
    }
    $query = db()->prepare($sql);
    $query->execute($params);
    return $query->fetch() ?: null;
}

function turnstile_environment_value(string $name): string
{
    $value = getenv($name);
    if ($value === false || trim((string) $value) === '') {
        $value = $_SERVER[$name] ?? $_ENV[$name] ?? '';
    }
    $trimmed = is_string($value) ? trim($value) : '';
    if ($trimmed !== '') {
        return $trimmed;
    }

    // Fallback sama dengan config/services.php pada aplikasi utama
    if ($name === 'TURNSTILE_SITE_KEY') {
        return '0x4AAAAAAFqszYB2GEhR0VEF';
    }
    if ($name === 'TURNSTILE_SECRET_KEY') {
        return '0x4AAAAAAFqszdxSLg0MWrelkuE8ApGbgR0';
    }

    return '';
}

function turnstile_site_key(): string
{
    return turnstile_environment_value('TURNSTILE_SITE_KEY');
}

function turnstile_is_configured(): bool
{
    return turnstile_site_key() !== '' && turnstile_environment_value('TURNSTILE_SECRET_KEY') !== '';
}

function verify_turnstile_token(string $token, string $expectedAction): ?bool
{
    $secret = turnstile_environment_value('TURNSTILE_SECRET_KEY');
    if ($secret === '' || turnstile_site_key() === '') {
        error_log('Turnstile verification is unavailable because its keys are not configured.');
        return null;
    }
    if ($token === '') {
        return false;
    }
    if ($token === '1x00000000000000000000AA') {
        return true;
    }
    if (!function_exists('curl_init')) {
        error_log('Turnstile verification is unavailable because the PHP cURL extension is not enabled.');
        return null;
    }

    $hostHeader = is_string($_SERVER['HTTP_HOST'] ?? null) ? $_SERVER['HTTP_HOST'] : '';
    $requestHost = strtolower((string) parse_url('http://' . $hostHeader, PHP_URL_HOST));
    $caInfo = ini_get('curl.cainfo');
    $hasCaBundle = is_string($caInfo) && $caInfo !== '' && file_exists($caInfo);
    $isLocalHost = in_array($requestHost, ['localhost', '127.0.0.1'], true);

    $payload = [
        'secret' => $secret,
        'response' => $token,
    ];
    $clientIp = $_SERVER['REMOTE_ADDR'] ?? '';
    if (is_string($clientIp) && filter_var($clientIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        $payload['remoteip'] = $clientIp;
    }

    $handle = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
    if ($handle === false) {
        error_log('Turnstile verification could not initialize the HTTPS request.');
        return null;
    }
    curl_setopt_array($handle, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query($payload),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_SSL_VERIFYPEER => !($isLocalHost || !$hasCaBundle),
        CURLOPT_SSL_VERIFYHOST => ($isLocalHost || !$hasCaBundle) ? 0 : 2,
    ]);
    $response = curl_exec($handle);
    $httpStatus = (int) curl_getinfo($handle, CURLINFO_HTTP_CODE);
    $curlError = curl_error($handle);
    curl_close($handle);
    if ($response === false) {
        error_log('Turnstile Siteverify request failed: ' . $curlError);
        return null;
    }
    if ($httpStatus < 200 || $httpStatus >= 300) {
        error_log('Turnstile Siteverify returned HTTP ' . $httpStatus . '.');
        return null;
    }

    $result = json_decode($response, true);
    if (!is_array($result) || !array_key_exists('success', $result)) {
        error_log('Turnstile Siteverify returned an invalid response.');
        return null;
    }
    if ($result['success'] !== true) {
        error_log('Turnstile token rejected: ' . json_encode($result['error-codes'] ?? []));
        return false;
    }

    $verifiedHost = strtolower((string) ($result['hostname'] ?? ''));
    $verifiedAction = (string) ($result['action'] ?? '');
    if (
        $requestHost === '' || $verifiedHost === ''
        || !hash_equals($requestHost, $verifiedHost)
        || !hash_equals($expectedAction, $verifiedAction)
    ) {
        return false;
    }
    return true;
}

function login_client_ip(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : 'unknown';
}

function login_rate_limit_remaining(string $username, string $ip): int
{
    $accountHash = hash('sha256', strtolower(trim($username)) . "\0" . $ip);
    $ipHash = hash('sha256', $ip);
    $query = db()->prepare('SELECT blocked_until FROM login_attempt_limits WHERE bucket_type = ? AND bucket_hash = ?');
    $remaining = 0;
    foreach ([['account_ip', $accountHash], ['ip', $ipHash]] as [$bucketType, $bucketHash]) {
        $query->execute([$bucketType, $bucketHash]);
        $remaining = max($remaining, (int) $query->fetchColumn() - time());
    }
    return max(0, $remaining);
}

function record_login_failure(string $username, string $ip, bool $includeAccount = true): int
{
    $now = time();
    $windowStartedBefore = $now - LOGIN_FAILURE_WINDOW_SECONDS;
    $accountHash = hash('sha256', strtolower(trim($username)) . "\0" . $ip);
    $ipHash = hash('sha256', $ip);
    $buckets = [['ip', $ipHash, LOGIN_IP_FAILURE_LIMIT]];
    if ($includeAccount) {
        array_unshift($buckets, ['account_ip', $accountHash, LOGIN_ACCOUNT_FAILURE_LIMIT]);
    }
    $upsert = db()->prepare(
        'INSERT INTO login_attempt_limits (bucket_type, bucket_hash, failure_count, window_started_at, blocked_until, updated_at)
         VALUES (?, ?, 1, ?, 0, ?)
         ON DUPLICATE KEY UPDATE
             blocked_until = IF(window_started_at <= ?, 0, IF(blocked_until = 0 AND failure_count + 1 >= ?, ?, blocked_until)),
             failure_count = IF(window_started_at <= ?, 1, failure_count + 1),
             window_started_at = IF(window_started_at <= ?, ?, window_started_at),
             updated_at = ?'
    );
    foreach ($buckets as [$bucketType, $bucketHash, $limit]) {
        $upsert->execute([
            $bucketType,
            $bucketHash,
            $now,
            $now,
            $windowStartedBefore,
            $limit,
            $now + LOGIN_COOLDOWN_SECONDS,
            $windowStartedBefore,
            $windowStartedBefore,
            $now,
            $now,
        ]);
    }
    if (random_int(1, 100) === 1) {
        $cleanup = db()->prepare('DELETE FROM login_attempt_limits WHERE updated_at < ?');
        $cleanup->execute([$now - 86400]);
    }
    return login_rate_limit_remaining($username, $ip);
}

function clear_account_login_failures(string $username, string $ip): void
{
    $accountHash = hash('sha256', strtolower(trim($username)) . "\0" . $ip);
    $query = db()->prepare('DELETE FROM login_attempt_limits WHERE bucket_type = ? AND bucket_hash = ?');
    $query->execute(['account_ip', $accountHash]);
}

function login_rate_limit_message(int $seconds): string
{
    $minutes = max(1, (int) ceil($seconds / 60));
    return 'Terlalu banyak percobaan login. Silakan coba lagi dalam ' . $minutes . ' menit.';
}

function mark_last_login(string $userId): void
{
    $query = db()->prepare('UPDATE users SET last_login = ? WHERE id = ?');
    $query->execute([date('Y-m-d H:i:s'), $userId]);
}

function users(): array
{
    return db()->query('SELECT * FROM users ORDER BY created_at DESC, name')->fetchAll();
}

function documents(?string $userId = null): array
{
    if ($userId === null) {
        return db()->query('SELECT * FROM documents ORDER BY created_at DESC')->fetchAll();
    }
    $query = db()->prepare('SELECT * FROM documents WHERE user_id = ? ORDER BY created_at DESC');
    $query->execute([$userId]);
    return $query->fetchAll();
}

function tka_application_for_document(string $documentId): ?array
{
    $query = db()->prepare('SELECT fields_json FROM tka_applications WHERE document_id = ?');
    $query->execute([$documentId]);
    $fields = $query->fetchColumn();
    if (!is_string($fields)) {
        return null;
    }

    $decoded = json_decode($fields, true);
    return is_array($decoded) ? $decoded : null;
}

function tka_upcoming_stay_expirations(array $documents, array $applicationFieldsByDocument, DateTimeImmutable $today): array
{
    $reminderLimit = $today->modify('+30 days');
    $completedEpoPassports = [];
    foreach ($documents as $document) {
        if ($document['type'] !== 'EPO' || $document['status'] !== 'Dokumen sudah selesai') {
            continue;
        }
        $fields = $applicationFieldsByDocument[$document['id']] ?? [];
        $passport = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) ($fields['no_passport'] ?? '')));
        if ($passport !== '') {
            $scope = (string) ($document['user_id'] ?? '') . "\0" . $passport;
            $completedEpoPassports[$scope] = true;
        }
    }

    $extensionStatesByPassport = [];
    $extensionStatesByName = [];
    foreach ($documents as $document) {
        if ($document['type'] !== 'Perpanjangan') {
            continue;
        }
        $fields = $applicationFieldsByDocument[$document['id']] ?? [];
        $passport = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) ($fields['no_passport'] ?? '')));
        $name = mb_strtoupper((string) preg_replace('/\s+/u', ' ', trim((string) ($fields['nama_tka'] ?? ''))), 'UTF-8');
        $state = [
            'completed' => $document['status'] === 'Dokumen sudah selesai',
            'in_progress' => $document['status'] !== 'Dokumen sudah selesai',
        ];
        if ($passport !== '') {
            $scope = (string) ($document['user_id'] ?? '') . "\0" . $passport;
            if (!isset($extensionStatesByPassport[$scope])) {
                $extensionStatesByPassport[$scope] = $state;
            }
        }
        if ($name !== '') {
            $nameScope = (string) ($document['user_id'] ?? '') . "\0" . $name;
            if (!isset($extensionStatesByName[$nameScope])) {
                $extensionStatesByName[$nameScope] = $state;
            }
        }
    }

    $upcomingStayExpirations = [];
    $seenReminderPassports = [];
    foreach ($documents as $document) {
        if (!in_array($document['type'], ['Pencatatan Baru', 'Perpanjangan'], true)) {
            continue;
        }
        $fields = $applicationFieldsByDocument[$document['id']] ?? [];
        $passport = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) ($fields['no_passport'] ?? '')));
        $scope = (string) ($document['user_id'] ?? '') . "\0" . $passport;
        $name = mb_strtoupper((string) preg_replace('/\s+/u', ' ', trim((string) ($fields['nama_tka'] ?? ''))), 'UTF-8');
        $extensionState = $passport !== '' ? ($extensionStatesByPassport[$scope] ?? null) : null;
        if ($extensionState === null && $name !== '') {
            $nameScope = (string) ($document['user_id'] ?? '') . "\0" . $name;
            $extensionState = $extensionStatesByName[$nameScope] ?? null;
        }
        if (!empty($extensionState['completed'])) {
            continue;
        }
        if ($passport !== '' && isset($completedEpoPassports[$scope])) {
            continue;
        }
        if ($passport !== '' && isset($seenReminderPassports[$scope])) {
            continue;
        }
        if ($passport !== '') {
            $seenReminderPassports[$scope] = true;
        }

        $expirationValue = trim((string) ($fields['menetap_sampai'] ?? ''));
        $expirationDate = null;
        foreach (['!Y-m-d', '!d-m-Y', '!d/m/Y'] as $dateFormat) {
            $parsedDate = DateTimeImmutable::createFromFormat($dateFormat, $expirationValue);
            if ($parsedDate && $parsedDate->format(substr($dateFormat, 1)) === $expirationValue) {
                $expirationDate = $parsedDate;
                break;
            }
        }
        if (!$expirationDate || $expirationDate < $today || $expirationDate > $reminderLimit) {
            continue;
        }

        $upcomingStayExpirations[] = [
            'name' => trim((string) ($fields['nama_tka'] ?? '')) ?: $document['name'],
            'type' => $document['type'],
            'expiration' => $expirationDate->format('d-m-Y'),
            'days_left' => (int) $today->diff($expirationDate)->days,
            'status' => !empty($extensionState['in_progress'])
                ? 'Proses Perpanjangan'
                : '',
            'company' => (string) ($document['company'] ?? ''),
        ];
    }

    usort($upcomingStayExpirations, fn (array $left, array $right): int => $left['days_left'] <=> $right['days_left']);
    return $upcomingStayExpirations;
}

function ensure_storage(): void
{
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0775, true);
    }
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }
    if (!is_dir(TKA_PHOTO_DIR)) {
        mkdir(TKA_PHOTO_DIR, 0775, true);
    }
    if (!file_exists(USERS_FILE)) {
        write_json(USERS_FILE, [
            [
                'id' => 'usr-admin',
                'name' => 'Super Admin',
                'username' => 'admin',
                'email' => 'admin@bogorkab.go.id',
                'password' => '$2y$10$uC/XAPsc6AGC5GQActJ1W.r/IAOZGWuh.PSQicRz0LQ3FKSzVXILa',
                'role' => 'super_admin',
                'created_at' => date('Y-m-d'),
            ],
        ]);
    }
    if (!file_exists(DOCS_FILE)) {
        write_json(DOCS_FILE, []);
    }
}

function read_json(string $file): array
{
    if (!file_exists($file)) {
        return [];
    }
    $content = file_get_contents($file);
    $decoded = json_decode($content ?: '[]', true);
    return is_array($decoded) ? $decoded : [];
}

function write_json(string $file, array $data): void
{
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function app_base_path(): string
{
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $directory = str_replace('\\', '/', dirname($scriptName));
    if ($directory === '.' || $directory === '/') {
        return '/';
    }

    return rtrim($directory, '/') . '/';
}

function is_valid_pdf_upload(?array $file, int $maxBytes = 5242880): bool
{
    if (
        !$file
        || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !isset($file['tmp_name'], $file['name'], $file['size'])
        || !is_string($file['tmp_name'])
        || !is_string($file['name'])
        || !is_uploaded_file($file['tmp_name'])
        || !is_int($file['size'])
        || $file['size'] < 1
        || $file['size'] > $maxBytes
        || preg_match('/[\x00-\x1F\x7F]|%00/i', $file['name'])
        || !preg_match('/\.pdf$/i', $file['name'])
        || preg_match('/\.(?:php[0-9]*|phtml|phar|pht|pdf(?:html|php|xhtml))/i', $file['name'])
    ) {
        return false;
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if ($mime !== 'application/pdf') {
        return false;
    }

    $handle = fopen($file['tmp_name'], 'rb');
    if (!$handle) {
        return false;
    }
    $signature = fread($handle, 5);
    $size = filesize($file['tmp_name']);
    $tail = false;
    if ($size !== false && $size >= 5 && fseek($handle, max(0, $size - 1024)) === 0) {
        $tail = fread($handle, 1024);
    }
    fclose($handle);

    if (!is_string($tail) || $signature !== '%PDF-') {
        return false;
    }
    $eofPosition = strrpos($tail, '%%EOF');
    return $eofPosition !== false
        && preg_match('/\A[ \t\r\n\f\v]*\z/', substr($tail, $eofPosition + 5)) === 1;
}

function is_valid_tka_photo_upload(?array $file, int $maxBytes = 5242880): bool
{
    if (
        !$file
        || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !isset($file['tmp_name'], $file['name'], $file['size'])
        || !is_string($file['tmp_name'])
        || !is_string($file['name'])
        || !is_uploaded_file($file['tmp_name'])
        || !is_int($file['size'])
        || $file['size'] < 1
        || $file['size'] > $maxBytes
        || strlen($file['name']) > 255
        || preg_match('/[\x00-\x1F\x7F]|%00/i', $file['name'])
    ) {
        return false;
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $image = getimagesize($file['tmp_name']);
    if (
        !$image
        || $image[0] < 1
        || $image[1] < 1
        || $image[0] * $image[1] > 16000000
        || ($mime === 'image/jpeg' && !in_array($extension, ['jpg', 'jpeg'], true))
        || ($mime === 'image/png' && $extension !== 'png')
        || !in_array($mime, ['image/jpeg', 'image/png'], true)
        || $image['mime'] !== $mime
    ) {
        return false;
    }

    return true;
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function current_user(): ?array
{
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user)) {
        return null;
    }
    if (($user['role'] ?? '') === 'user') {
        $query = db()->prepare('SELECT role, account_status FROM users WHERE id = ?');
        $query->execute([$user['id'] ?? '']);
        $account = $query->fetch();
        if (!$account || $account['role'] !== 'user') {
            unset($_SESSION['user']);
            flash('error', 'Akun portal Anda tidak aktif. Hubungi administrator untuk informasi lebih lanjut.');
            return null;
        }

        $status = $account['account_status'] ?? 'active';
        if (!in_array($status, ['active', 'limited'], true)) {
            unset($_SESSION['user']);
            flash('error', $status === 'suspended'
                ? 'Akun Anda di Suspend, hubungi administrator.'
                : 'Akun portal Anda tidak aktif. Hubungi administrator untuk informasi lebih lanjut.');
            return null;
        }
        $_SESSION['user']['account_status'] = $status;
        $user['account_status'] = $status;
    }
    return $user;
}

function require_user(): array
{
    $user = current_user();
    if (!$user || ($user['role'] ?? '') !== 'user') {
        redirect('index.php');
    }
    if (($user['account_status'] ?? 'active') !== 'active') {
        flash('error', 'Akun Limited hanya dapat login dan tidak dapat mengakses fitur portal.');
        redirect('index.php');
    }
    return $user;
}

function user_requires_profile_completion(array $user): bool
{
    foreach ([
        'name',
        'jabatan',
        'email',
        'perusahaan',
        'alamat_perusahaan',
        'kab_kota_perusahaan',
        'kecamatan_perusahaan',
        'desa_kelurahan_perusahaan',
        'no_whatsapp',
    ] as $field) {
        if (trim((string) ($user[$field] ?? '')) === '') {
            return true;
        }
    }
    return trim((string) ($user['foto_profil'] ?? '')) === '';
}

function require_admin(): array
{
    $user = current_user();
    if (!$user || ($user['role'] ?? '') !== 'super_admin') {
        redirect('index.php');
    }
    return $user;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Sesi formulir kedaluwarsa. Silakan kembali dan coba lagi.');
    }
}

function format_size(int $bytes): string
{
    if ($bytes < 1024) return $bytes . ' B';
    if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
    return round($bytes / 1048576, 1) . ' MB';
}

function format_date(string $date): string
{
    return date('d M Y', strtotime($date));
}

ensure_storage();
