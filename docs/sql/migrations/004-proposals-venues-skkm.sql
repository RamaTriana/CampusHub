-- M3: event proposals with venue booking, funding request, level and SKKM
-- points; per-organisation certificate templates; ongoing/proposal statuses.
CREATE TABLE IF NOT EXISTS gedung (
    id_gedung INT AUTO_INCREMENT PRIMARY KEY,
    nama_gedung VARCHAR(100) NOT NULL UNIQUE,
    kapasitas INT NOT NULL DEFAULT 0,
    keterangan VARCHAR(255) DEFAULT NULL
);

ALTER TABLE event
    MODIFY status ENUM('Draft','Diajukan','Ditolak','Publish','Berlangsung','Selesai','Dibatalkan') DEFAULT 'Draft',
    ADD COLUMN id_gedung INT DEFAULT NULL,
    ADD COLUMN jam_selesai TIME DEFAULT NULL,
    ADD COLUMN tingkat ENUM('Internal','Jurusan','Kampus','Regional','Nasional','Internasional') NOT NULL DEFAULT 'Kampus',
    ADD COLUMN skkm_peserta DECIMAL(5,2) NOT NULL DEFAULT 0,
    ADD COLUMN skkm_panitia DECIMAL(5,2) NOT NULL DEFAULT 0,
    ADD COLUMN butuh_dana TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN dana_diajukan INT UNSIGNED NOT NULL DEFAULT 0,
    ADD COLUMN proposal TEXT DEFAULT NULL,
    ADD COLUMN catatan_admin VARCHAR(500) DEFAULT NULL,
    ADD COLUMN diajukan_pada DATETIME DEFAULT NULL,
    ADD CONSTRAINT fk_event_gedung FOREIGN KEY (id_gedung) REFERENCES gedung(id_gedung) ON UPDATE CASCADE ON DELETE SET NULL;

ALTER TABLE organisasi ADD COLUMN template_sertifikat VARCHAR(255) DEFAULT NULL;

CREATE TABLE IF NOT EXISTS aturan_skkm (
    id_aturan INT AUTO_INCREMENT PRIMARY KEY,
    id_kategori INT NOT NULL,
    tingkat ENUM('Internal','Jurusan','Kampus','Regional','Nasional','Internasional') NOT NULL,
    poin_peserta DECIMAL(5,2) NOT NULL DEFAULT 0,
    poin_panitia DECIMAL(5,2) NOT NULL DEFAULT 0,
    UNIQUE KEY uq_aturan (id_kategori, tingkat),
    CONSTRAINT fk_aturan_kategori FOREIGN KEY (id_kategori) REFERENCES kategori_event(id_kategori) ON UPDATE CASCADE ON DELETE CASCADE
);
