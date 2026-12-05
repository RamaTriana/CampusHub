<?php

declare(strict_types=1);

/**
 * Bring an existing CampusHub database up to date.
 *
 *   php scripts/migrate.php
 *
 * Each step checks the live schema first, so running it twice is harmless
 * and it works whether or not earlier migrations were applied by hand.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

try {
    $db = (new Database())->conn;
} catch (Throwable $e) {
    fwrite(STDERR, "Tidak bisa terhubung ke database. Periksa DB_* di .env.\n");
    exit(1);
}

$schema = $db->query('SELECT DATABASE()')->fetch_row()[0];
$has = static function (string $table, ?string $column = null) use ($db, $schema): bool {
    $sql = $column === null
        ? 'SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?'
        : 'SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ?';
    $stmt = $db->prepare($sql);
    $params = $column === null ? [$schema, $table] : [$schema, $table, $column];
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    return $stmt->get_result()->fetch_row() !== null;
};
$run = static function (string $file) use ($db): void {
    $sql = (string) file_get_contents(__DIR__ . '/../docs/sql/migrations/' . $file);
    if (!$db->multi_query($sql)) {
        throw new RuntimeException($db->error);
    }
    do {
        if ($result = $db->store_result()) {
            $result->free();
        }
    } while ($db->more_results() && $db->next_result());
    if ($db->errno) {
        throw new RuntimeException($db->error);
    }
};

$steps = [
    '001-self-checkin.sql' => static fn (): bool => $has('sesi_checkin'),
    '002-verifiable-certificates.sql' => static fn (): bool => $has('sertifikat', 'kode_verifikasi'),
    '003-event-cancelled-status.sql' => static function () use ($db, $schema): bool {
        $row = $db->query("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = '" . $db->real_escape_string($schema) . "' AND TABLE_NAME = 'event' AND COLUMN_NAME = 'status'")->fetch_row();
        return is_array($row) && str_contains((string) $row[0], 'Dibatalkan');
    },
    '004-proposals-venues-skkm.sql' => static fn (): bool => $has('event', 'id_gedung'),
];

foreach ($steps as $file => $isApplied) {
    if ($isApplied()) {
        echo "sudah ada  $file\n";
        continue;
    }
    try {
        $run($file);
        echo "diterapkan $file\n";
    } catch (Throwable $e) {
        fwrite(STDERR, "GAGAL      $file: " . $e->getMessage() . "\n");
        exit(1);
    }
}

echo "Database sudah versi terbaru.\n";
