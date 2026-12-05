<?php

require_once dirname(__DIR__) . '/guard.php';

$studentName = is_string($userName ?? null) && trim($userName) !== '' ? trim($userName) : 'Mahasiswa';
$currentPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$currentPath = is_string($currentPath) ? $currentPath : '/';
$activeStudentSection = is_string($activeStudentSection ?? null)
    ? $activeStudentSection
    : match (true) {
        str_starts_with($currentPath, '/student/organizations') => 'organizations',
        str_starts_with($currentPath, '/student/attendance') => 'attendance',
        str_starts_with($currentPath, '/student/events') => 'events',
        str_starts_with($currentPath, '/student/registrations') => 'registrations',
        str_starts_with($currentPath, '/student/schedule') => 'schedule',
        str_starts_with($currentPath, '/student/checkin') => 'checkin',
        str_starts_with($currentPath, '/student/certificates') => 'certificates',
        str_starts_with($currentPath, '/student/profile') => 'profile',
        default => 'dashboard',
    };

$studentMenu = [
    'dashboard' => ['/student/dashboard', 'Dashboard', '<rect x="3" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="3" width="7" height="7" rx="1"></rect><rect x="14" y="14" width="7" height="7" rx="1"></rect><rect x="3" y="14" width="7" height="7" rx="1"></rect>'],
    'events' => ['/student/events', 'Jelajahi Event', '<rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18"></path>'],
    'registrations' => ['/student/registrations', 'Pendaftaran Saya', '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"></path>'],
    'organizations' => ['/student/organizations', 'Organisasi', '<path d="M3 21h18M5 21V7l7-4 7 4v14"></path>'],
    'attendance' => ['/student/attendance', 'Kehadiran', '<path d="M9 11l3 3L22 4"></path>'],
    'schedule' => ['/student/schedule', 'Jadwal Saya', '<circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path>'],
    'checkin' => ['/student/checkin', 'Check-in Event', '<path d="M9 11l3 3L22 4"></path><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>'],
    'certificates' => ['/student/certificates', 'Sertifikat Saya', '<circle cx="12" cy="8" r="6"></circle><path d="m8.2 13.8-1.2 9 5-3 5 3-1.2-9"></path>'],
    'profile' => ['/student/profile', 'Profil', '<circle cx="12" cy="8" r="4"></circle><path d="M4 21v-2a8 8 0 0 1 16 0v2"></path>'],
];
?>

<?php
$photoFile = basename(is_string($photo ?? null) ? $photo : 'default.png');
$photoUrl = in_array($photoFile, ['default.png', 'default-avatar.png'], true)
    || !is_file(dirname(__DIR__, 4) . '/assets/uploads/profile/' . $photoFile)
    ? '/public/assets/images/image.png'
    : '/assets/uploads/profile/' . rawurlencode($photoFile);
$studentNav = array_diff_key($studentMenu, ['profile' => true, 'certificates' => true]);
$shortLabels = ['events' => 'Event', 'registrations' => 'Tiket Saya', 'schedule' => 'Jadwal', 'checkin' => 'Check-in'];
?>
<!-- Students get a top navigation bar instead of a sidebar (Figma: student portal). -->
<header class="ch-studentbar">
    <a class="ch-studentbar-brand" href="/student/dashboard" aria-label="CampusHub, dashboard mahasiswa">CampusHub</a>
    <form class="ch-topbar-search" action="/student/events" method="get" role="search">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
        <label class="ch-visually-hidden" for="ch-student-q">Cari event</label>
        <input id="ch-student-q" type="search" name="q" placeholder="Cari event..." autocomplete="off">
    </form>
    <button class="ch-studentbar-toggle" type="button" aria-expanded="false" aria-controls="ch-student-nav" data-nav-toggle>Menu</button>
    <nav class="ch-studentbar-nav" id="ch-student-nav" aria-label="Menu mahasiswa">
        <?php foreach ($studentNav as $section => [$href, $label, $icon]) : ?>
            <a class="<?= $activeStudentSection === $section ? 'is-active' : '' ?>"
               href="<?= \CampusHub\Core\View::escape($href) ?>" <?= $activeStudentSection === $section ? 'aria-current="page"' : '' ?>><?= \CampusHub\Core\View::escape($shortLabels[$section] ?? $label) ?></a>
        <?php endforeach; ?>
        <a class="ch-studentbar-logout" href="/logout.php">Keluar</a>
    </nav>
    <a class="ch-studentbar-certs<?= $activeStudentSection === 'certificates' ? ' is-active' : '' ?>" href="/student/certificates">
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"></rect><path d="M8 20h8M12 16v4"></path></svg>
        Sertifikat Saya
    </a>
    <a class="ch-studentbar-user" href="/student/profile" aria-label="Profil <?= \CampusHub\Core\View::escape($studentName) ?>">
        <span><strong><?= \CampusHub\Core\View::escape($studentName) ?></strong><small>Portal Mahasiswa</small></span>
        <img src="<?= \CampusHub\Core\View::escape($photoUrl) ?>" alt="" width="40" height="40">
    </a>
    <a class="ch-studentbar-exit" href="/logout.php" aria-label="Keluar dari akun" title="Keluar">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M21 3v18"></path></svg>
    </a>
</header>
