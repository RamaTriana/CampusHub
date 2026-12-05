<?php

declare(strict_types=1);

/**
 * Pure helpers for scripts/seed.php. They do not touch the database,
 * so tests/run.php can test them without MySQL.
 */

/**
 * @param list<string> $argv
 * @return array{demo: bool, help: bool, unknown: list<string>}
 */
function campushub_seed_parse_args(array $argv): array
{
    $options = ['demo' => false, 'help' => false, 'unknown' => []];

    foreach (array_slice($argv, 1) as $argument) {
        match ($argument) {
            '--demo' => $options['demo'] = true,
            '--help', '-h' => $options['help'] = true,
            default => $options['unknown'][] = $argument,
        };
    }

    return $options;
}

/**
 * Validate the first-admin settings that come from the environment.
 *
 * @param array{username: ?string, email: ?string, password: ?string} $admin
 * @return list<string> human-readable problems; empty means valid
 */
function campushub_seed_validate_admin(array $admin): array
{
    $errors = [];
    $username = $admin['username'] ?? '';
    $email = $admin['email'] ?? '';
    $password = $admin['password'] ?? '';

    if (preg_match('/\A[A-Za-z0-9_.]{3,50}\z/', (string) $username) !== 1) {
        $errors[] = 'SEED_ADMIN_USERNAME harus 3-50 karakter: huruf, angka, titik atau garis bawah.';
    }

    if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen((string) $email) > 100) {
        $errors[] = 'SEED_ADMIN_EMAIL wajib diisi dengan alamat email yang valid.';
    }

    if (strlen((string) $password) < 12) {
        $errors[] = 'SEED_ADMIN_PASSWORD wajib diisi, minimal 12 karakter.';
    }

    return $errors;
}

/**
 * Demo data may only be created outside production.
 */
function campushub_seed_demo_allowed(string $appEnv): bool
{
    return !in_array(strtolower(trim($appEnv)), ['production', 'prod'], true);
}

/**
 * Fictional demo dataset. Dates are relative to $today so the demo
 * always has one past event and two upcoming ones.
 *
 * @return array<string, mixed>
 */
function campushub_seed_demo_dataset(DateTimeImmutable $today): array
{
    return [
        'organizations' => [
            ['nama' => '[Demo] Himpunan Mahasiswa TRPL', 'deskripsi' => 'Organisasi contoh untuk demo CampusHub.'],
            ['nama' => '[Demo] UKM Fotografi', 'deskripsi' => 'Organisasi contoh untuk demo CampusHub.'],
        ],
        'categories' => [
            ['nama' => '[Demo] Seminar', 'deskripsi' => 'Kategori contoh.'],
            ['nama' => '[Demo] Workshop', 'deskripsi' => 'Kategori contoh.'],
        ],
        'committee' => [
            'nama' => 'Panitia Demo',
            'username' => 'demo.panitia',
            'email' => 'panitia@demo.campushub.test',
            'organization' => 0,
        ],
        'students' => [
            ['nama' => 'Ayu Lestari', 'nim' => 'DEMO0001', 'username' => 'demo.ayu'],
            ['nama' => 'Bagus Pratama', 'nim' => 'DEMO0002', 'username' => 'demo.bagus'],
            ['nama' => 'Citra Dewi', 'nim' => 'DEMO0003', 'username' => 'demo.citra'],
            ['nama' => 'Dimas Saputra', 'nim' => 'DEMO0004', 'username' => 'demo.dimas'],
            ['nama' => 'Eka Wulandari', 'nim' => 'DEMO0005', 'username' => 'demo.eka'],
        ],
        'events' => [
            [
                'judul' => '[Demo] Seminar Karier Software Engineer',
                'organization' => 0,
                'category' => 0,
                'tanggal' => $today->modify('-7 days')->format('Y-m-d'),
                'status' => 'Selesai',
                'attended' => [0, 1, 2],
            ],
            [
                'judul' => '[Demo] Workshop Git dan GitHub',
                'organization' => 0,
                'category' => 1,
                'tanggal' => $today->modify('+7 days')->format('Y-m-d'),
                'status' => 'Publish',
                'attended' => [],
            ],
            [
                'judul' => '[Demo] Hunting Foto Kampus',
                'organization' => 1,
                'category' => 1,
                'tanggal' => $today->modify('+14 days')->format('Y-m-d'),
                'status' => 'Publish',
                'attended' => [],
            ],
        ],
    ];
}
