-- Run once on an existing database (Laragon/XAMPP) to add self check-in (#9).
-- Fresh installs get this table from database.sql.
USE campushub;

CREATE TABLE IF NOT EXISTS sesi_checkin (
    id_sesi INT AUTO_INCREMENT PRIMARY KEY,
    id_event INT NOT NULL,
    kode CHAR(6) NOT NULL,
    dibuat_oleh INT NOT NULL,
    berlaku_sampai DATETIME NOT NULL,
    ditutup_pada DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sesi_checkin_kode (kode),
    CONSTRAINT fk_sesi_checkin_event FOREIGN KEY (id_event)
        REFERENCES event(id_event) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_sesi_checkin_user FOREIGN KEY (dibuat_oleh)
        REFERENCES users(id_user) ON UPDATE CASCADE ON DELETE CASCADE
);
