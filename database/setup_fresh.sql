-- ==========================================
-- database/setup_fresh.sql
-- Script instalasi database PARKIRKU UP dari nol (khusus setup baru/kosong)
-- PERINGATAN: JANGAN jalankan pada database yang sudah memiliki data produksi/lokal.
-- ==========================================

CREATE DATABASE IF NOT EXISTS parkirku_up
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE parkirku_up;

-- -----------------------------------------------
-- 1. Tabel users_civitas (mahasiswa, dosen, tenaga kependidikan)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS users_civitas (
    id            INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
    nama          VARCHAR(150)    NOT NULL,
    email         VARCHAR(254)    NOT NULL UNIQUE,
    foto_profil   VARCHAR(255)    NULL,
    npm           VARCHAR(20)     NOT NULL UNIQUE,
    password      VARCHAR(255)    NOT NULL,
    peran         ENUM('Mahasiswa','Dosen','Tenaga Kependidikan') NOT NULL DEFAULT 'Mahasiswa',
    fakultas      VARCHAR(100)    NOT NULL DEFAULT 'Fakultas Teknik',
    jenjang       VARCHAR(3)      NULL,
    program_studi VARCHAR(150)    NULL,
    plat          VARCHAR(20)     NOT NULL,
    tipe          ENUM('Mobil','Motor') NOT NULL DEFAULT 'Mobil',
    berlaku       VARCHAR(50)     NOT NULL DEFAULT '1 Semester (6 Bulan)',
    created_at    TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- 2. Tabel users_mitra (vendor/mitra kampus)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS users_mitra (
    id          INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
    id_mitra    VARCHAR(20)     NOT NULL UNIQUE,
    nama        VARCHAR(150)    NOT NULL,
    pic         VARCHAR(150)    NOT NULL,
    email       VARCHAR(254)    NOT NULL UNIQUE,
    foto_profil VARCHAR(255)    NULL,
    password    VARCHAR(255)    NOT NULL,
    plat        VARCHAR(20)     NOT NULL,
    tipe        ENUM('Mobil','Motor') NOT NULL DEFAULT 'Mobil',
    berlaku     VARCHAR(50)     NOT NULL DEFAULT '1 Bulan (Aktif)',
    created_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- 3. Tabel parking_locations (lokasi & kapasitas parkir)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS parking_locations (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name            VARCHAR(120) NOT NULL UNIQUE,
    capacity_car    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    capacity_motor  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    active          TINYINT(1) NOT NULL DEFAULT 1,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO parking_locations (name, capacity_car, capacity_motor) VALUES
    ('Fakultas Teknik', 20, 40),
    ('Fakultas Ekonomi & Bisnis', 15, 30),
    ('Fakultas Hukum', 12, 24),
    ('Fakultas Pariwisata', 8, 16),
    ('Fakultas Farmasi', 10, 20),
    ('Psikologi & Ilmu Komunikasi', 10, 20);

-- -----------------------------------------------
-- 4. Tabel users_admin (manager & admin parkir fakultas)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS users_admin (
    id          INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
    username    VARCHAR(50)     NOT NULL UNIQUE,
    nama        VARCHAR(150)    NOT NULL,
    password    VARCHAR(255)    NOT NULL,
    role        VARCHAR(30)     NOT NULL DEFAULT 'manager',
    location_id INT UNSIGNED    NULL,
    active      TINYINT(1)      NOT NULL DEFAULT 1,
    created_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP       DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_admin_parking_location
        FOREIGN KEY (location_id) REFERENCES parking_locations(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Akun manager default: username = admin, password = admin123
INSERT IGNORE INTO users_admin (username, nama, password, role)
VALUES (
    'admin',
    'Administrator Parkir UP',
    '$2y$10$rq3A7KY8Yfk86F1NOWp9ZeDy3UrOXqF1mJHg/bi9XceAPs2zkx/4e',
    'manager'
);

-- -----------------------------------------------
-- 5. Tabel parking_reservations (reservasi & transaksi parkir)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS parking_reservations (
    id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_type       ENUM('civitas','mitra') NOT NULL,
    user_ref        VARCHAR(30) NOT NULL,
    user_name       VARCHAR(150) NOT NULL,
    plate           VARCHAR(20) NOT NULL,
    vehicle_type    ENUM('Mobil','Motor') NOT NULL,
    location_id     INT UNSIGNED NOT NULL,
    status          ENUM('reserved','parking','completed','expired','cancelled') NOT NULL DEFAULT 'reserved',
    expires_at      DATETIME NOT NULL,
    started_at      DATETIME NULL,
    ended_at        DATETIME NULL,
    duration_hours  SMALLINT UNSIGNED NULL,
    cost            INT UNSIGNED NOT NULL DEFAULT 0,
    created_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_reservation_user (user_type, user_ref, status),
    INDEX idx_reservation_location (location_id, status, expires_at),
    INDEX idx_reservation_plate (plate, status),
    CONSTRAINT fk_reservation_location
        FOREIGN KEY (location_id) REFERENCES parking_locations(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- 6. Tabel parkir_log (tabel kompatibilitas historis)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS parkir_log (
    id              INT UNSIGNED    AUTO_INCREMENT PRIMARY KEY,
    plat            VARCHAR(20)     NOT NULL,
    tipe            ENUM('Mobil','Motor') NOT NULL,
    peran           VARCHAR(50)     NOT NULL DEFAULT 'Umum',
    waktu_masuk     DATETIME        NOT NULL,
    waktu_keluar    DATETIME        NULL,
    durasi_jam      TINYINT UNSIGNED NULL,
    biaya           INT UNSIGNED    NOT NULL DEFAULT 0,
    status          ENUM('Parkir','Keluar') NOT NULL DEFAULT 'Parkir',
    created_at      TIMESTAMP       DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
