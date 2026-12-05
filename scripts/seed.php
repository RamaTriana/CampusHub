<?php

declare(strict_types=1);

/**
 * Create the first admin account, and optionally fictional demo data.
 *
 *   php scripts/seed.php           # first admin only
 *   php scripts/seed.php --demo    # first admin + demo data (not in production)
 *
 * Settings come from the environment or .env:
 *   SEED_ADMIN_USERNAME (default: admin), SEED_ADMIN_EMAIL, SEED_ADMIN_PASSWORD
 *   SEED_DEMO_PASSWORD  (optional; generated and printed once if empty)
 *
 * Safe to run more than once: existing accounts and demo data are skipped,
 * never overwritten.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/seed-lib.php';

$options = campushub_seed_parse_args($argv);

if ($options['help'] || $options['unknown'] !== []) {
    foreach ($options['unknown'] as $unknown) {
        fwrite(STDERR, "Opsi tidak dikenal: $unknown\n");
    }
    echo "Pemakaian: php scripts/seed.php [--demo]\n";
    exit($options['unknown'] === [] ? 0 : 2);
}

$admin = [
    'username' => env('SEED_ADMIN_USERNAME', 'admin'),
    'email' => env('SEED_ADMIN_EMAIL'),
    'password' => env('SEED_ADMIN_PASSWORD'),
];

$errors = campushub_seed_validate_admin($admin);
if ($errors !== []) {
    foreach ($errors as $error) {
        fwrite(STDERR, "ERROR: $error\n");
    }
    fwrite(STDERR, "Isi variabel di .env (lihat .env.example), lalu jalankan lagi.\n");
    exit(1);
}

if ($options['demo'] && !campushub_seed_demo_allowed(APP_ENV)) {
    fwrite(STDERR, "ERROR: --demo ditolak karena APP_ENV=" . APP_ENV . ".\n");
    exit(1);
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $db = (new Database())->conn;
} catch (RuntimeException $exception) {
    fwrite(STDERR, "ERROR: tidak bisa terhubung ke database. Periksa DB_HOST, DB_PORT, DB_USER, DB_PASSWORD, DB_NAME.\n");
    exit(1);
}

/** Return the id of a user with this username or email, or null. */
$findUser = static function (string $username, string $email) use ($db): ?int {
    $statement = $db->prepare('SELECT id_user FROM users WHERE username = ? OR email = ? LIMIT 1');
    $statement->bind_param('ss', $username, $email);
    $statement->execute();
    $row = $statement->get_result()->fetch_assoc();

    return $row === null ? null : (int) $row['id_user'];
};

$insertUser = static function (
    ?int $organizationId,
    string $name,
    ?string $nim,
    string $email,
    string $username,
    string $password,
    string $role
) use ($db): int {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $statement = $db->prepare(
        'INSERT INTO users (id_organisasi, nama, nim, email, username, password, role, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $status = STATUS_ACTIVE;
    $statement->bind_param('isssssss', $organizationId, $name, $nim, $email, $username, $hash, $role, $status);
    $statement->execute();

    return (int) $db->insert_id;
};

// 1. First admin -------------------------------------------------------------
if ($findUser((string) $admin['username'], (string) $admin['email']) !== null) {
    echo "Admin '{$admin['username']}' atau email-nya sudah ada. Dilewati (password tidak diubah).\n";
} else {
    $insertUser(null, 'Administrator', null, (string) $admin['email'], (string) $admin['username'], (string) $admin['password'], ROLE_ADMIN);
    echo "Admin '{$admin['username']}' dibuat.\n";
}

if (!$options['demo']) {
    exit(0);
}

// 2. Demo data ----------------------------------------------------------------
$dataset = campushub_seed_demo_dataset(new DateTimeImmutable('today'));

$marker = $db->prepare('SELECT id_organisasi FROM organisasi WHERE nama_organisasi = ? LIMIT 1');
$markerName = $dataset['organizations'][0]['nama'];
$marker->bind_param('s', $markerName);
$marker->execute();
if ($marker->get_result()->fetch_assoc() !== null) {
    echo "Data demo sudah ada. Dilewati.\n";
    exit(0);
}

$demoPassword = env('SEED_DEMO_PASSWORD', '');
$generatedPassword = false;
if ($demoPassword === null || strlen($demoPassword) < 12) {
    $demoPassword = bin2hex(random_bytes(8));
    $generatedPassword = true;
}

$db->begin_transaction();
try {
    $organizationIds = [];
    $organizationStatement = $db->prepare('INSERT INTO organisasi (nama_organisasi, deskripsi) VALUES (?, ?)');
    foreach ($dataset['organizations'] as $organization) {
        $organizationStatement->bind_param('ss', $organization['nama'], $organization['deskripsi']);
        $organizationStatement->execute();
        $organizationIds[] = (int) $db->insert_id;
    }

    $categoryIds = [];
    $categoryStatement = $db->prepare('INSERT INTO kategori_event (nama_kategori, deskripsi) VALUES (?, ?)');
    foreach ($dataset['categories'] as $category) {
        $categoryStatement->bind_param('ss', $category['nama'], $category['deskripsi']);
        $categoryStatement->execute();
        $categoryIds[] = (int) $db->insert_id;
    }

    $committee = $dataset['committee'];
    $committeeId = $insertUser(
        $organizationIds[$committee['organization']],
        $committee['nama'],
        null,
        $committee['email'],
        $committee['username'],
        $demoPassword,
        ROLE_COMMITTEE
    );

    $studentIds = [];
    foreach ($dataset['students'] as $student) {
        $studentIds[] = $insertUser(
            null,
            $student['nama'],
            $student['nim'],
            $student['username'] . '@demo.campushub.test',
            $student['username'],
            $demoPassword,
            ROLE_STUDENT
        );
    }

    $eventStatement = $db->prepare(
        "INSERT INTO event (id_organisasi, id_panitia, id_kategori, judul, deskripsi, tanggal, jam, lokasi, kuota, status)
         VALUES (?, ?, ?, ?, 'Event contoh untuk demo CampusHub.', ?, '09:00:00', 'Gedung Demo, Lantai 1', 50, ?)"
    );
    $registrationStatement = $db->prepare(
        "INSERT INTO pendaftaran (id_event, id_user, status) VALUES (?, ?, 'Disetujui')"
    );
    $attendanceStatement = $db->prepare(
        "INSERT INTO kehadiran (id_pendaftaran, status_hadir, waktu_checkin) VALUES (?, ?, ?)"
    );

    foreach ($dataset['events'] as $event) {
        $eventStatement->bind_param(
            'iiisss',
            $organizationIds[$event['organization']],
            $committeeId,
            $categoryIds[$event['category']],
            $event['judul'],
            $event['tanggal'],
            $event['status']
        );
        $eventStatement->execute();
        $eventId = (int) $db->insert_id;

        foreach ($studentIds as $index => $studentId) {
            $registrationStatement->bind_param('ii', $eventId, $studentId);
            $registrationStatement->execute();
            $registrationId = (int) $db->insert_id;

            if ($event['status'] === 'Selesai') {
                $present = in_array($index, $event['attended'], true);
                $status = $present ? ATTENDANCE_PRESENT : ATTENDANCE_ABSENT;
                $checkin = $present ? $event['tanggal'] . ' 08:55:00' : null;
                $attendanceStatement->bind_param('iss', $registrationId, $status, $checkin);
                $attendanceStatement->execute();
            }
        }
    }

    $db->commit();
} catch (Throwable $exception) {
    $db->rollback();
    fwrite(STDERR, 'ERROR: data demo gagal dibuat: ' . $exception->getMessage() . "\n");
    exit(1);
}

echo "Data demo dibuat: 2 organisasi, 2 kategori, 1 panitia (demo.panitia), 5 mahasiswa (demo.ayu, ...), 3 event.\n";
if ($generatedPassword) {
    echo "Password semua akun demo (hanya ditampilkan sekali): $demoPassword\n";
}
