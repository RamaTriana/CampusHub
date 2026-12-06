-- Run once on an existing database to add verifiable certificates (#10).
-- Fresh installs get this column from database.sql.
USE campushub;

ALTER TABLE sertifikat
    ADD COLUMN kode_verifikasi CHAR(14) DEFAULT NULL UNIQUE AFTER skkm_points;
