CREATE DATABASE IF NOT EXISTS tka_bogor CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tka_bogor;

CREATE TABLE IF NOT EXISTS users (
    id VARCHAR(32) PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    username VARCHAR(190) NOT NULL UNIQUE,
    email VARCHAR(190) NULL UNIQUE,
    jabatan VARCHAR(150) NOT NULL DEFAULT '',
    perusahaan VARCHAR(190) NOT NULL DEFAULT '',
    alamat_perusahaan TEXT NOT NULL,
    no_whatsapp VARCHAR(30) NOT NULL DEFAULT '',
    foto_profil VARCHAR(255) NOT NULL DEFAULT '',
    last_login DATETIME NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'super_admin') NOT NULL DEFAULT 'user',
    account_status VARCHAR(16) NOT NULL DEFAULT 'active',
    created_at DATE NOT NULL
);

CREATE TABLE IF NOT EXISTS login_attempt_limits (
    bucket_type VARCHAR(16) NOT NULL,
    bucket_hash CHAR(64) NOT NULL,
    failure_count INT UNSIGNED NOT NULL DEFAULT 0,
    window_started_at BIGINT UNSIGNED NOT NULL,
    blocked_until BIGINT UNSIGNED NOT NULL DEFAULT 0,
    updated_at BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (bucket_type, bucket_hash),
    INDEX (updated_at)
);

CREATE TABLE IF NOT EXISTS documents (
    id VARCHAR(32) PRIMARY KEY,
    user_id VARCHAR(32) NOT NULL,
    user_name VARCHAR(150) NOT NULL,
    name VARCHAR(255) NOT NULL,
    stored_name VARCHAR(255) NOT NULL,
    type VARCHAR(100) NOT NULL,
    format VARCHAR(10) NOT NULL,
    size INT UNSIGNED NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'Menunggu review',
    admin_note TEXT NULL,
    reviewed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    INDEX (user_id),
    CONSTRAINT fk_documents_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

INSERT IGNORE INTO users (id, name, username, email, password, role, created_at) VALUES
('usr-admin', 'Super Admin', 'admin', 'admin@bogorkab.go.id', '$2y$10$uC/XAPsc6AGC5GQActJ1W.r/IAOZGWuh.PSQicRz0LQ3FKSzVXILa', 'super_admin', '2026-08-21');