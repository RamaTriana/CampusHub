-- Reference queries kept from development notes.
-- NOT executed by any setup script. Several use "?" placeholders that
-- belong to prepared statements in the PHP models, so they are not valid
-- standalone SQL. Moved out of database.sql so the schema loads cleanly.

SELECT
    e.id_event,
    e.judul,
    e.tanggal,
    e.lokasi,
    e.kuota,

    -- jumlah peserta yang sudah disetujui
    COUNT(CASE WHEN p.status = 'Disetujui' THEN 1 END) AS kuota_terpakai,

    -- sisa kuota
    e.kuota - COUNT(CASE WHEN p.status = 'Disetujui' THEN 1 END) AS kuota_tersisa

FROM event e
LEFT JOIN pendaftaran p
       ON e.id_event = p.id_event
GROUP BY
    e.id_event,
    e.judul,
    e.tanggal,
    e.lokasi,
    e.kuota
ORDER BY e.tanggal ASC;

SELECT
    e.*,
    COUNT(CASE WHEN p.status = 'Disetujui' THEN 1 END) AS kuota_terpakai,
    e.kuota - COUNT(CASE WHEN p.status = 'Disetujui' THEN 1 END) AS kuota_tersisa
FROM event e
LEFT JOIN pendaftaran p
       ON e.id_event = p.id_event
WHERE e.id_event = 1
GROUP BY e.id_event;

SELECT
    e.id_event,
    e.kuota,
    COUNT(CASE WHEN p.status = 'Disetujui' THEN 1 END) AS terpakai
FROM event e
LEFT JOIN pendaftaran p
       ON e.id_event = p.id_event
WHERE e.id_event = ?
GROUP BY e.id_event;

SELECT
    e.id_event,
    e.judul,
    e.kuota - COUNT(CASE WHEN p.status = 'Disetujui' THEN 1 END) AS kuota_tersisa,
    CASE
        WHEN e.kuota - COUNT(CASE WHEN p.status = 'Disetujui' THEN 1 END) <= 0
            THEN 'Penuh'
        ELSE 'Tersedia'
    END AS status_kuota
FROM event e
LEFT JOIN pendaftaran p
       ON e.id_event = p.id_event
GROUP BY e.id_event, e.judul, e.kuota;