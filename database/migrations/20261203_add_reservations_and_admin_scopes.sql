USE parkirku_up;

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

ALTER TABLE users_admin
    MODIFY role VARCHAR(30) NOT NULL DEFAULT 'manager',
    ADD COLUMN location_id INT UNSIGNED NULL AFTER role,
    ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1 AFTER location_id,
    ADD CONSTRAINT fk_users_admin_parking_location
        FOREIGN KEY (location_id) REFERENCES parking_locations(id)
        ON DELETE RESTRICT ON UPDATE CASCADE;

UPDATE users_admin SET role = 'manager' WHERE role IN ('Admin', 'Manager Parkir');
UPDATE users_admin SET role = 'faculty_admin' WHERE role = 'Petugas';
UPDATE users_admin a
JOIN parking_locations l ON l.name = 'Fakultas Teknik'
SET a.location_id = l.id
WHERE a.role = 'faculty_admin' AND a.location_id IS NULL;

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
