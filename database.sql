-- CampusHub database schema (MySQL 8 / MariaDB 10.4+).
-- Loaded by: docker compose (first start), CI, or manually:
--   mysql -u root -p < database.sql
-- Example queries live in docs/sql/reference-queries.sql.

CREATE DATABASE IF NOT EXISTS campushub
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
USE campushub;

CREATE TABLE organisasi (
    id_organisasi INT AUTO_INCREMENT PRIMARY KEY,
    nama_organisasi VARCHAR(100) NOT NULL,
    logo VARCHAR(255) DEFAULT NULL,
    deskripsi TEXT,
    -- JPEG background each organisation prepares for its own certificates
    template_sertifikat VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    id_organisasi INT NULL,
    nama VARCHAR(100) NOT NULL,
    nim VARCHAR(20) DEFAULT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Admin','Panitia','Mahasiswa') NOT NULL,
    foto VARCHAR(255) DEFAULT 'default.png',
    status ENUM('Aktif','Nonaktif') DEFAULT 'Aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_user_organisasi
    FOREIGN KEY (id_organisasi)
    REFERENCES organisasi(id_organisasi)
    ON UPDATE CASCADE
    ON DELETE SET NULL
);

CREATE TABLE kategori_event (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Campus venues that events can book (M3: proposal flow).
CREATE TABLE gedung (
    id_gedung INT AUTO_INCREMENT PRIMARY KEY,
    nama_gedung VARCHAR(100) NOT NULL UNIQUE,
    kapasitas INT NOT NULL DEFAULT 0,
    keterangan VARCHAR(255) DEFAULT NULL
);

CREATE TABLE event (
    id_event INT AUTO_INCREMENT PRIMARY KEY,

    id_organisasi INT NOT NULL,
    id_panitia INT NOT NULL,
    id_kategori INT NOT NULL,

    judul VARCHAR(150) NOT NULL,
    deskripsi TEXT NOT NULL,
    poster VARCHAR(255),

    tanggal DATE NOT NULL,
    jam TIME NOT NULL,

    lokasi VARCHAR(150) NOT NULL,

    kuota INT NOT NULL,

    -- Draft -> Diajukan (proposal) -> Publish | Ditolak; Publish -> Berlangsung -> Selesai
    status ENUM('Draft','Diajukan','Ditolak','Publish','Berlangsung','Selesai','Dibatalkan') DEFAULT 'Draft',

    -- Proposal details (panitia submits, admin approves)
    id_gedung INT DEFAULT NULL,
    jam_selesai TIME DEFAULT NULL,
    tingkat ENUM('Internal','Jurusan','Kampus','Regional','Nasional','Internasional') NOT NULL DEFAULT 'Kampus',
    skkm_peserta DECIMAL(5,2) NOT NULL DEFAULT 0,
    skkm_panitia DECIMAL(5,2) NOT NULL DEFAULT 0,
    butuh_dana TINYINT(1) NOT NULL DEFAULT 0,
    dana_diajukan INT UNSIGNED NOT NULL DEFAULT 0,
    proposal TEXT DEFAULT NULL,
    catatan_admin VARCHAR(500) DEFAULT NULL,
    diajukan_pada DATETIME DEFAULT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_event_gedung
    FOREIGN KEY (id_gedung)
    REFERENCES gedung(id_gedung)
    ON UPDATE CASCADE
    ON DELETE SET NULL,

    CONSTRAINT fk_event_organisasi
    FOREIGN KEY (id_organisasi)
    REFERENCES organisasi(id_organisasi)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

    CONSTRAINT fk_event_panitia
    FOREIGN KEY (id_panitia)
    REFERENCES users(id_user)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

    CONSTRAINT fk_event_kategori
    FOREIGN KEY (id_kategori)
    REFERENCES kategori_event(id_kategori)
    ON UPDATE CASCADE
    ON DELETE CASCADE
);

CREATE TABLE pendaftaran (
    id_pendaftaran INT AUTO_INCREMENT PRIMARY KEY,

    id_event INT NOT NULL,
    id_user INT NOT NULL,

    status ENUM('Menunggu','Disetujui','Ditolak') DEFAULT 'Disetujui',

    tanggal_daftar TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_pendaftaran_event
    FOREIGN KEY (id_event)
    REFERENCES event(id_event)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

    CONSTRAINT fk_pendaftaran_user
    FOREIGN KEY (id_user)
    REFERENCES users(id_user)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

    UNIQUE(id_event,id_user)
);

CREATE TABLE kehadiran (
    id_kehadiran INT AUTO_INCREMENT PRIMARY KEY,

    id_pendaftaran INT NOT NULL UNIQUE,

    status_hadir ENUM('Hadir','Tidak Hadir') DEFAULT 'Tidak Hadir',

    waktu_checkin DATETIME DEFAULT NULL,

    CONSTRAINT fk_kehadiran_pendaftaran
    FOREIGN KEY (id_pendaftaran)
    REFERENCES pendaftaran(id_pendaftaran)
    ON UPDATE CASCADE
    ON DELETE CASCADE
);

CREATE TABLE sertifikat (
    id_sertifikat INT AUTO_INCREMENT PRIMARY KEY,

    id_kehadiran INT NOT NULL UNIQUE,

    file_sertifikat VARCHAR(255) NOT NULL,

    status ENUM('Terbit','Dicabut') NOT NULL DEFAULT 'Terbit',

    skkm_points DECIMAL(8,2) NOT NULL DEFAULT 0,

    -- Public verification code (issue #10), e.g. K7M2-QX9P-ZT4H.
    -- NULL for certificates uploaded manually before this feature.
    kode_verifikasi CHAR(14) DEFAULT NULL UNIQUE,

    tanggal_upload TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_sertifikat_kehadiran
    FOREIGN KEY (id_kehadiran)
    REFERENCES kehadiran(id_kehadiran)
    ON UPDATE CASCADE
    ON DELETE CASCADE
);

CREATE TABLE dokumentasi (
    id_dokumentasi INT AUTO_INCREMENT PRIMARY KEY,

    id_event INT NOT NULL,

    foto VARCHAR(255) NOT NULL,

    keterangan VARCHAR(255),

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_dokumentasi_event
    FOREIGN KEY (id_event)
    REFERENCES event(id_event)
    ON UPDATE CASCADE
    ON DELETE CASCADE
);

-- Self check-in sessions (issue #9): a committee member opens a short-lived
-- code for one event; registered students enter it to mark themselves present.
CREATE TABLE sesi_checkin (
    id_sesi INT AUTO_INCREMENT PRIMARY KEY,

    id_event INT NOT NULL,
    kode CHAR(6) NOT NULL,
    dibuat_oleh INT NOT NULL,

    berlaku_sampai DATETIME NOT NULL,
    ditutup_pada DATETIME DEFAULT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_sesi_checkin_kode (kode),

    CONSTRAINT fk_sesi_checkin_event
    FOREIGN KEY (id_event)
    REFERENCES event(id_event)
    ON UPDATE CASCADE
    ON DELETE CASCADE,

    CONSTRAINT fk_sesi_checkin_user
    FOREIGN KEY (dibuat_oleh)
    REFERENCES users(id_user)
    ON UPDATE CASCADE
    ON DELETE CASCADE
);

-- SKKM points by category and level (campus rules). Panitia earn points too.
CREATE TABLE aturan_skkm (
    id_aturan INT AUTO_INCREMENT PRIMARY KEY,
    id_kategori INT NOT NULL,
    tingkat ENUM('Internal','Jurusan','Kampus','Regional','Nasional','Internasional') NOT NULL,
    poin_peserta DECIMAL(5,2) NOT NULL DEFAULT 0,
    poin_panitia DECIMAL(5,2) NOT NULL DEFAULT 0,
    UNIQUE KEY uq_aturan (id_kategori, tingkat),
    CONSTRAINT fk_aturan_kategori
    FOREIGN KEY (id_kategori)
    REFERENCES kategori_event(id_kategori)
    ON UPDATE CASCADE
    ON DELETE CASCADE
);
