<?php

declare(strict_types=1);

/**
 * Fill CampusHub with a realistic PNB showcase: organisations with logos,
 * venues, SKKM rules, events (past, today, upcoming), proposals
 * waiting for review, registrations, attendance, certificates (PDF) and
 * documentation photos.
 *
 *   php scripts/migrate.php          # make sure the schema is current
 *   php scripts/seed-showcase.php    # then load the showcase
 *
 * Not allowed when APP_ENV=production. Safe to run twice: it stops if the
 * showcase organisations already exist. All people are fictional.
 * Account password: SEED_DEMO_PASSWORD from .env (or a generated one,
 * printed once at the end).
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';
spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'CampusHub\\')) {
        $file = __DIR__ . '/../app/' . str_replace('\\', '/', substr($class, 10)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

use CampusHub\Models\AccessCode;
use CampusHub\Models\CertificatePdf;

if (in_array(strtolower((string) APP_ENV), ['production', 'prod'], true)) {
    fwrite(STDERR, "Data contoh tidak boleh dibuat saat APP_ENV=production.\n");
    exit(1);
}

try {
    $db = (new Database())->conn;
} catch (Throwable) {
    fwrite(STDERR, "Tidak bisa terhubung ke database. Periksa DB_* di .env.\n");
    exit(1);
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$q = static function (string $sql, array $params = []) use ($db) {
    $stmt = $db->prepare($sql);
    if ($params !== []) {
        $types = '';
        foreach ($params as $p) {
            $types .= is_int($p) ? 'i' : (is_float($p) ? 'd' : 's');
        }
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    return $result === false ? $db->insert_id : $result;
};

$hasColumn = $db->query("SHOW COLUMNS FROM event LIKE 'id_gedung'")->num_rows > 0;
if (!$hasColumn) {
    fwrite(STDERR, "Skema database belum terbaru. Jalankan dulu: php scripts/migrate.php\n");
    exit(1);
}
// Marker: the showcase panitia account. Existing organisations with the same
// names (your own data) are reused, not duplicated.
if ($q('SELECT id_user FROM users WHERE username = ?', ['panitia.hmjti'])->fetch_row() !== null) {
    echo "Data contoh sudah pernah dibuat (akun panitia.hmjti ada). Tidak ada yang diubah.\n";
    exit(0);
}

$root = dirname(__DIR__);
$assets = __DIR__ . '/showcase/assets';
require_once __DIR__ . '/showcase/posters.php';
$posterFor = static function (string $slug) use ($root): ?string {
    $source = showcase_poster_source($slug);
    return $source === null ? null : showcase_poster_install($source, $root);
};
$copy = static function (string $file, string $folder) use ($assets, $root): string {
    $ext = pathinfo($file, PATHINFO_EXTENSION);
    $name = $folder === 'sertifikat' ? 'template-showcase-' . bin2hex(random_bytes(4)) . '.jpg' : 'showcase-' . bin2hex(random_bytes(6)) . '.' . $ext;
    $dir = $root . '/assets/uploads/' . $folder;
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    copy($assets . '/' . $file, $dir . '/' . $name);
    return $name;
};

$password = (string) env('SEED_DEMO_PASSWORD', '');
$generated = false;
if (strlen($password) < 12) {
    $password = 'pnb-' . bin2hex(random_bytes(6));
    $generated = true;
}
$hash = password_hash($password, PASSWORD_DEFAULT);
mt_srand(2026);

$db->begin_transaction();
try {
    // Venues --------------------------------------------------------------
    $venues = [];
    foreach ([
        ['Auditorium PNB', 500, 'Gedung utama acara besar, kursi bertingkat'],
        ['Gedung Serba Guna', 800, 'Lantai datar, cocok untuk lomba dan pameran'],
        ['GOR Kampus PNB', 300, 'Lapangan olahraga indoor'],
        ['Ruang Seminar Gedung P', 120, 'Proyektor dan sound system'],
        ['Lab Komputer TI 1', 40, '40 PC'],
        ['Lab Komputer TI 2', 40, '40 PC'],
        ['Lab Multimedia', 35, 'iMac dan pen tablet'],
        ['Perpustakaan Lantai 2', 80, 'Ruang diskusi'],
    ] as [$name, $cap, $note]) {
        $existing = $q('SELECT id_gedung FROM gedung WHERE nama_gedung = ?', [$name])->fetch_row();
        $venues[$name] = $existing ? (int) $existing[0] : (int) $q('INSERT INTO gedung (nama_gedung, kapasitas, keterangan) VALUES (?, ?, ?)', [$name, $cap, $note]);
    }

    // Categories and SKKM rules (peserta / panitia per level) ---------------
    $categories = [];
    $rules = [
        'Seminar' => ['Kegiatan seminar dan talkshow', [1, 1, 2, 3, 5, 8], [2, 2, 3, 4, 6, 10]],
        'Workshop' => ['Kelas praktik singkat', [1, 1, 2, 2, 4, 6], [2, 2, 3, 3, 5, 8]],
        'Kompetisi' => ['Lomba dan turnamen', [2, 2, 3, 5, 8, 12], [2, 3, 4, 5, 7, 10]],
        'Pelatihan' => ['Pelatihan bertahap', [1, 1, 2, 2, 3, 5], [2, 2, 2, 3, 4, 6]],
        'Webinar' => ['Seminar daring', [0.5, 0.5, 1, 1.5, 2, 3], [1, 1, 2, 2, 3, 4]],
        'Sosial dan Pengabdian' => ['Bakti sosial dan pengabdian masyarakat', [2, 2, 3, 3, 4, 5], [3, 3, 4, 4, 5, 6]],
        'Kegiatan Organisasi' => ['Rapat kerja, makrab, kaderisasi', [0.5, 1, 1, 1, 2, 2], [1, 2, 2, 2, 3, 3]],
    ];
    foreach ($rules as $name => [$desc, $participant, $committee]) {
        $existing = $q('SELECT id_kategori FROM kategori_event WHERE nama_kategori = ?', [$name])->fetch_row();
        $id = $existing ? (int) $existing[0] : (int) $q('INSERT INTO kategori_event (nama_kategori, deskripsi) VALUES (?, ?)', [$name, $desc]);
        $categories[$name] = $id;
        foreach (EVENT_LEVELS as $i => $level) {
            $q('INSERT INTO aturan_skkm (id_kategori, tingkat, poin_peserta, poin_panitia) VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE poin_peserta = VALUES(poin_peserta), poin_panitia = VALUES(poin_panitia)',
                [$id, $level, (float) $participant[$i], (float) $committee[$i]]);
        }
    }
    $levelIndex = array_flip(EVENT_LEVELS);
    $pointsFor = static fn (string $cat, string $level): array => [
        (float) $rules[$cat][1][$levelIndex[$level]],
        (float) $rules[$cat][2][$levelIndex[$level]],
    ];

    // Organisations ---------------------------------------------------------
    $orgs = [];
    foreach ([
        ['HMJ Teknologi Informasi', 'Himpunan Mahasiswa Jurusan Teknologi Informasi PNB. Wadah mahasiswa TRPL dan MI untuk seminar, lomba, dan pengembangan diri.', 'logo-hmjti.png', 'template-hmjti.jpg'],
        ['PNBIT', 'Komunitas teknologi mahasiswa PNB: kelas coding, bootcamp desain, dan proyek open source.', 'logo-pnbit.png', null],
        ['UKM Pingpong', 'Unit Kegiatan Mahasiswa tenis meja. Latihan rutin dan turnamen antar jurusan.', 'logo-ukm-pingpong.png', null],
        ['Pingpong Training Center', 'Komunitas pelatihan tenis meja untuk pemula sampai atlet kampus.', 'logo-ptc.png', null],
        ['BEM PNB', 'Badan Eksekutif Mahasiswa Politeknik Negeri Bali.', 'logo-bem.png', null],
        ['UKM Fotografi', 'Belajar fotografi dan mendokumentasikan kegiatan kampus.', 'logo-fotografi.png', null],
    ] as [$name, $desc, $logo, $template]) {
        $existing = $q('SELECT id_organisasi, logo, deskripsi, template_sertifikat FROM organisasi WHERE nama_organisasi = ?', [$name])->fetch_assoc();
        if ($existing !== null) {
            // Keep the user's own data; only fill what is empty.
            $q('UPDATE organisasi SET logo = COALESCE(NULLIF(logo, \'\'), ?), deskripsi = COALESCE(NULLIF(deskripsi, \'\'), ?),
                    template_sertifikat = COALESCE(template_sertifikat, ?) WHERE id_organisasi = ?',
                [$copy($logo, 'organisasi'), $desc, $template ? $copy($template, 'sertifikat') : null, (int) $existing['id_organisasi']]);
            $orgs[$name] = (int) $existing['id_organisasi'];
            continue;
        }
        $orgs[$name] = (int) $q(
            'INSERT INTO organisasi (nama_organisasi, logo, deskripsi, template_sertifikat) VALUES (?, ?, ?, ?)',
            [$name, $copy($logo, 'organisasi'), $desc, $template ? $copy($template, 'sertifikat') : null]
        );
    }

    // People ----------------------------------------------------------------
    $newUser = static function (string $name, string $username, string $role, ?int $org, ?string $nim) use ($q, $hash): int {
        return (int) $q(
            'INSERT INTO users (id_organisasi, nama, nim, email, username, password, role, status) VALUES (?, ?, ?, ?, ?, ?, ?, \'Aktif\')',
            [$org, $name, $nim, $username . '@showcase.campushub.test', $username, $hash, $role]
        );
    };
    $committees = [
        'HMJ Teknologi Informasi' => $newUser('Komang Adi Wiratama', 'panitia.hmjti', ROLE_COMMITTEE, $orgs['HMJ Teknologi Informasi'], null),
        'PNBIT' => $newUser('Ni Luh Putu Sari', 'panitia.pnbit', ROLE_COMMITTEE, $orgs['PNBIT'], null),
        'UKM Pingpong' => $newUser('I Made Bayu Saputra', 'panitia.pingpong', ROLE_COMMITTEE, $orgs['UKM Pingpong'], null),
        'Pingpong Training Center' => $newUser('Kadek Rina Dewi', 'panitia.ptc', ROLE_COMMITTEE, $orgs['Pingpong Training Center'], null),
        'BEM PNB' => $newUser('Gede Arya Pratama', 'panitia.bem', ROLE_COMMITTEE, $orgs['BEM PNB'], null),
        'UKM Fotografi' => $newUser('Putu Ayu Lestari', 'panitia.foto', ROLE_COMMITTEE, $orgs['UKM Fotografi'], null),
    ];
    $first = ['I Made', 'Ni Made', 'I Wayan', 'Ni Wayan', 'I Nyoman', 'Ni Nyoman', 'I Ketut', 'Ni Ketut', 'I Putu', 'Ni Putu', 'I Kadek', 'Ni Kadek', 'I Komang', 'Ni Komang', 'I Gede', 'Ni Luh'];
    $last = ['Arya', 'Dewi', 'Saputra', 'Lestari', 'Wirawan', 'Pratiwi', 'Adnyana', 'Sukma', 'Yasa', 'Anggreni', 'Mahendra', 'Ayu', 'Darma', 'Purnami', 'Widana', 'Sari'];
    $students = [];
    for ($i = 1; $i <= 28; $i++) {
        $name = $first[($i - 1) % 16] . ' ' . $last[($i * 7) % 16] . ' ' . $last[($i * 3) % 16];
        $students[] = $newUser($name, sprintf('mhs%02d', $i), ROLE_STUDENT, null, sprintf('DEMO-%04d', $i));
    }

    // Events -------------------------------------------------------------------
    $events = [
        // poster, title, org, category, level, date, time, end, venue, quota, desc, funding
        ['seminar-ai', 'Seminar AI untuk Pariwisata Bali', 'HMJ Teknologi Informasi', 'Seminar', 'Kampus', '2026-11-28', '09:00', '12:00', 'Auditorium PNB', 250, 'Bagaimana AI dipakai hotel dan biro wisata di Bali, dari chatbot reservasi sampai prediksi kunjungan.', 0],
        ['pelatihan-git', 'Pelatihan Git dan GitHub untuk Tim', 'PNBIT', 'Pelatihan', 'Jurusan', '2026-11-22', '13:00', '16:00', 'Lab Komputer TI 1', 40, 'Branch, pull request, dan code review untuk proyek kelompok.', 0],
        ['latihan-pingpong', 'Kelas Teknik Dasar Tenis Meja', 'Pingpong Training Center', 'Pelatihan', 'Internal', date('Y-m-d'), '15:00', '17:00', 'GOR Kampus PNB', 30, 'Grip, footwork, dan servis dasar. Bet disediakan panitia.', 0],
        ['uiux-bootcamp', 'UI/UX Bootcamp: Figma untuk Pemula', 'PNBIT', 'Workshop', 'Kampus', '2026-12-06', '09:00', '15:00', 'Lab Multimedia', 35, 'Dari wireframe ke prototipe interaktif dalam sehari. Bawa laptop.', 1500000],
        ['webinar-karier', 'Webinar Karier: Kerja di Jerman Lulusan Vokasi', 'BEM PNB', 'Webinar', 'Nasional', '2026-12-10', '19:00', '21:00', null, 500, 'Alumni berbagi jalur Ausbildung, anabin, dan visa kerja di Jerman.', 0],
        ['seminar-siber', 'Seminar Nasional Keamanan Siber 2026', 'HMJ Teknologi Informasi', 'Seminar', 'Nasional', '2026-12-12', '08:30', '15:00', 'Auditorium PNB', 450, 'Pembicara dari BSSN dan industri membahas keamanan aplikasi web dan cloud.', 12500000],
        ['workshop-flutter', 'Workshop Flutter: Dari Nol ke Play Store', 'PNBIT', 'Workshop', 'Kampus', '2026-12-15', '09:00', '16:00', 'Lab Komputer TI 2', 40, 'Bangun aplikasi Flutter pertama dan rilis ke Play Store.', 0],
        ['pingpong-cup', 'Turnamen Tenis Meja Antar Jurusan', 'UKM Pingpong', 'Kompetisi', 'Kampus', '2026-12-18', '08:00', '17:00', 'GOR Kampus PNB', 64, 'Sistem gugur, kategori tunggal putra dan putri. Hadiah total Rp3.000.000.', 3000000],
        ['hackathon', 'PNB Hackathon 2026: Smart Tourism Bali', 'HMJ Teknologi Informasi', 'Kompetisi', 'Regional', '2026-12-20', '08:00', '20:00', 'Gedung Serba Guna', 120, '24 jam membangun solusi pariwisata cerdas untuk Bali. Tim 3 orang.', 18000000],
        ['bakti-sosial', 'Bakti Sosial Desa Kampial', 'BEM PNB', 'Sosial dan Pengabdian', 'Kampus', '2026-12-21', '07:00', '13:00', null, 60, 'Bersih pantai, donor buku, dan kelas komputer untuk anak desa.', 5000000],
        ['makrab', 'Malam Keakraban HMJ TI 2026', 'HMJ Teknologi Informasi', 'Kegiatan Organisasi', 'Jurusan', '2026-12-27', '16:00', '22:00', null, 150, 'Kenalan angkatan baru dengan kakak tingkat di tepi pantai.', 0],
        ['lomba-desain', 'Lomba Desain Poster Pariwisata', 'BEM PNB', 'Kompetisi', 'Nasional', '2027-01-03', '09:00', '15:00', null, 200, 'Tema: Bali Berkelanjutan. Karya dikirim daring.', 4000000],
    ];
    $today = date('Y-m-d');
    $eventIds = [];
    foreach ($events as [$poster, $title, $org, $cat, $level, $date, $time, $end, $venue, $quota, $desc, $fund]) {
        [$pp, $pc] = $pointsFor($cat, $level);
        $status = $date < $today ? 'Selesai' : ($date === $today ? 'Berlangsung' : 'Publish');
        $eventIds[$poster] = [
            'id' => (int) $q(
                'INSERT INTO event (id_organisasi, id_panitia, id_kategori, judul, deskripsi, poster, tanggal, jam, jam_selesai, lokasi, kuota,
                                    status, id_gedung, tingkat, skkm_peserta, skkm_panitia, butuh_dana, dana_diajukan, proposal, diajukan_pada)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $orgs[$org], $committees[$org], $categories[$cat], $title, $desc, $posterFor($poster),
                    $date, $time, $end, $venue ?? ($poster === 'webinar-karier' || $poster === 'lomba-desain' ? 'Online (Zoom)' : ($poster === 'makrab' ? 'Pantai Mengiat, Nusa Dua' : 'Desa Kampial, Nusa Dua')),
                    $quota, $status, $venue ? $venues[$venue] : null, $level, $pp, $pc, $fund > 0 ? 1 : 0, $fund,
                    "Latar belakang:\n$desc\n\nSasaran: mahasiswa PNB.\nSusunan acara: registrasi, pembukaan, sesi inti, penutupan.",
                    (new DateTimeImmutable($date))->modify('-14 days')->format('Y-m-d 10:00:00'),
                ]
            ),
            'date' => $date, 'status' => $status, 'quota' => $quota, 'org' => $org, 'title' => $title, 'points' => $pp,
        ];
    }

    // Proposals still on the admin's desk, one sent back, one draft.
    $proposal = static function (string $title, string $org, string $cat, string $level, string $date, ?string $venue, int $fund, string $status, ?string $note) use ($q, $orgs, $committees, $categories, $venues, $pointsFor): void {
        [$pp, $pc] = $pointsFor($cat, $level);
        $q('INSERT INTO event (id_organisasi, id_panitia, id_kategori, judul, deskripsi, tanggal, jam, jam_selesai, lokasi, kuota, status,
                               id_gedung, tingkat, skkm_peserta, skkm_panitia, butuh_dana, dana_diajukan, proposal, catatan_admin, diajukan_pada)
            VALUES (?, ?, ?, ?, ?, ?, \'09:00\', \'15:00\', ?, 150, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $orgs[$org], $committees[$org], $categories[$cat], $title, 'Deskripsi singkat untuk peserta: ' . $title . '.', $date,
            $venue ?? 'Online', $status, $venue ? $venues[$venue] : null, $level, $pp, $pc, $fund > 0 ? 1 : 0, $fund,
            "Latar belakang:\nMahasiswa butuh wadah untuk $title.\n\nTujuan:\n1. Menambah wawasan.\n2. Membangun jejaring.\n\nSusunan acara:\n08.30 Registrasi\n09.00 Pembukaan\n09.30 Sesi inti\n14.30 Penutupan",
            $note, $status === 'Draft' ? null : date('Y-m-d H:i:s', strtotime('-' . random_int(1, 5) . ' days')),
        ]);
    };
    $proposal('Pameran Karya Akhir Mahasiswa TI', 'HMJ Teknologi Informasi', 'Kegiatan Organisasi', 'Kampus', '2027-01-10', 'Gedung Serba Guna', 7500000, 'Diajukan', null);
    $proposal('Workshop Fotografi Produk UMKM', 'UKM Fotografi', 'Workshop', 'Kampus', '2027-01-08', 'Lab Multimedia', 2000000, 'Diajukan', null);
    $proposal('Seminar Startup Digital Bali', 'PNBIT', 'Seminar', 'Regional', '2026-12-12', 'Auditorium PNB', 9000000, 'Diajukan', null);
    $proposal('Lomba Robotika Pelajar SMA se-Bali', 'HMJ Teknologi Informasi', 'Kompetisi', 'Regional', '2027-01-17', 'GOR Kampus PNB', 25000000, 'Ditolak', 'GOR dipakai Porseni tanggal itu. Mohon pindah ke Gedung Serba Guna dan rinci anggaran hadiah.');
    $proposal('Kelas Fotografi Ponsel', 'UKM Fotografi', 'Pelatihan', 'Internal', '2027-01-20', null, 0, 'Draft', null);

    // Registrations, attendance, certificates, documentation ------------------------------
    $docFiles = array_map(static fn (int $i): string => "doc-$i.jpg", range(1, 8));
    $docCaptions = ['Pembukaan oleh ketua panitia', 'Sesi praktik peserta', 'Tanya jawab dengan pembicara', 'Foto bersama', 'Penyerahan sertifikat', 'Suasana ruang acara', 'Diskusi kelompok', 'Penutupan'];
    $issued = 0;
    foreach ($eventIds as $slug => $event) {
        $count = min(count($students), max(6, (int) round($event['quota'] * 0.18)));
        $picked = (array) array_rand($students, $count);
        foreach ($picked as $n => $key) {
            $status = $event['status'] === 'Publish' && $n % 9 === 8 ? STATUS_PENDING : ($n % 13 === 12 ? STATUS_REJECTED : STATUS_APPROVED);
            $registration = (int) $q('INSERT INTO pendaftaran (id_event, id_user, status, tanggal_daftar) VALUES (?, ?, ?, ?)', [
                $event['id'], $students[$key], $status, (new DateTimeImmutable($event['date']))->modify('-' . (3 + $n % 9) . ' days')->format('Y-m-d 09:15:00'),
            ]);
            if ($status !== STATUS_APPROVED || $event['status'] === 'Publish') {
                continue;
            }
            $present = $event['status'] === 'Selesai' ? $n % 6 !== 5 : $n % 3 === 0;
            $checkin = $present ? $event['date'] . ' ' . sprintf('%02d:%02d:00', 8 + $n % 2, 5 + ($n * 7) % 50) : null;
            $attendance = (int) $q('INSERT INTO kehadiran (id_pendaftaran, status_hadir, waktu_checkin) VALUES (?, ?, ?)', [
                $registration, $present ? ATTENDANCE_PRESENT : ATTENDANCE_ABSENT, $checkin,
            ]);
            if ($present && $event['status'] === 'Selesai') {
                $name = (string) $q('SELECT nama FROM users WHERE id_user = ?', [$students[$key]])->fetch_row()[0];
                $code = AccessCode::verificationCode();
                $templateRow = $q('SELECT template_sertifikat FROM organisasi WHERE nama_organisasi = ?', [$event['org']])->fetch_row();
                $template = $templateRow && $templateRow[0] ? $root . '/assets/uploads/sertifikat/' . $templateRow[0] : null;
                $pdf = CertificatePdf::render([
                    'nama' => $name, 'judul' => $event['title'], 'organisasi' => $event['org'], 'tanggal' => $event['date'],
                    'skkm' => rtrim(rtrim(number_format($event['points'], 2, ',', '.'), '0'), ','), 'kode' => $code,
                    'verify_url' => rtrim((string) BASE_URL, '/') . '/verify?kode=' . $code,
                    'background' => $template && is_file($template) ? (string) file_get_contents($template) : null,
                ]);
                $file = 'showcase-' . bin2hex(random_bytes(8)) . '.pdf';
                file_put_contents($root . '/assets/uploads/sertifikat/' . $file, $pdf);
                $q('INSERT INTO sertifikat (id_kehadiran, file_sertifikat, skkm_points, kode_verifikasi, status) VALUES (?, ?, ?, ?, \'Terbit\')',
                    [$attendance, $file, $event['points'], $code]);
                $issued++;
            }
        }
        if ($event['status'] !== 'Publish') {
            foreach (array_slice($docFiles, ($event['id'] % 4) * 2, 4) as $i => $photo) {
                $q('INSERT INTO dokumentasi (id_event, foto, keterangan, created_at) VALUES (?, ?, ?, ?)', [
                    $event['id'], $copy($photo, 'dokumentasi'), $docCaptions[($i + $event['id']) % 8], $event['date'] . ' 16:00:00',
                ]);
            }
        }
    }

    $db->commit();
} catch (Throwable $e) {
    $db->rollback();
    fwrite(STDERR, 'Gagal membuat data contoh: ' . $e->getMessage() . "\n");
    exit(1);
}

echo "Data contoh PNB dibuat:\n";
echo "  6 organisasi (dengan logo), 8 gedung, 7 kategori dan aturan SKKM\n";
echo "  12 event (poster asli dari scripts/showcase/posters/ bila ada), 5 proposal (3 menunggu, 1 dikembalikan, 1 draft)\n";
echo "  28 mahasiswa, pendaftaran, kehadiran, $issued sertifikat PDF, galeri dokumentasi\n\n";
echo "Akun (password sama untuk semua):\n";
echo "  panitia.hmjti, panitia.pnbit, panitia.pingpong, panitia.ptc, panitia.bem, panitia.foto\n";
echo "  mhs01 ... mhs28\n";
echo $generated
    ? "  password: $password  (simpan sekarang; atau isi SEED_DEMO_PASSWORD di .env)\n"
    : "  password: nilai SEED_DEMO_PASSWORD di .env\n";
echo "Admin memakai akun admin yang sudah ada.\n";
