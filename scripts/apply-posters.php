<?php

declare(strict_types=1);

/**
 * Swap the showcase posters for real ones (or remove them).
 *
 *   1. Put poster files in scripts/showcase/posters/ (see README there).
 *   2. php scripts/apply-posters.php
 *
 * For every showcase event: a matching file becomes its poster; without a
 * file the old generated poster is removed and the app shows a plain
 * stand-in. Events you created yourself are never touched.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/showcase/posters.php';

if (in_array(strtolower((string) APP_ENV), ['production', 'prod'], true)) {
    fwrite(STDERR, "Tidak dijalankan saat APP_ENV=production.\n");
    exit(1);
}

try {
    $db = (new Database())->conn;
} catch (Throwable) {
    fwrite(STDERR, "Tidak bisa terhubung ke database. Periksa DB_* di .env.\n");
    exit(1);
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$root = dirname(__DIR__);
$posterDir = $root . '/assets/uploads/poster';
$find = $db->prepare('SELECT id_event, poster FROM event WHERE judul = ?');
$update = $db->prepare('UPDATE event SET poster = ? WHERE id_event = ?');
$real = 0;
$cleared = 0;

foreach (SHOWCASE_POSTERS as $slug => $title) {
    $find->bind_param('s', $title);
    $find->execute();
    $rows = $find->get_result()->fetch_all(MYSQLI_ASSOC);
    if ($rows === []) {
        continue;
    }
    $source = showcase_poster_source($slug);
    foreach ($rows as $row) {
        $old = (string) ($row['poster'] ?? '');
        // Only replace files the showcase created; keep posters uploaded through the app.
        if ($old !== '' && !str_starts_with($old, 'showcase-')) {
            echo "  lewati \"$title\": poster diunggah lewat aplikasi\n";
            continue;
        }
        $new = $source === null ? null : showcase_poster_install($source, $root);
        $id = (int) $row['id_event'];
        $update->bind_param('si', $new, $id);
        $update->execute();
        if ($old !== '' && is_file($posterDir . '/' . basename($old))) {
            unlink($posterDir . '/' . basename($old));
        }
        $new === null ? $cleared++ : $real++;
    }
}

echo "Poster asli dipasang: $real. Poster lama dihapus (tanpa pengganti): $cleared.\n";
