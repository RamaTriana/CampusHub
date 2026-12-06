<?php

require_once dirname(__DIR__) . '/guard.php';

$committeeName = is_string($userName ?? null) && trim($userName) !== '' ? trim($userName) : 'Panitia';
$photoFile = basename(is_string($photo ?? null) ? $photo : 'default.png');
$profilePath = dirname(__DIR__, 4) . '/assets/uploads/profile/' . $photoFile;
$photoUrl = in_array($photoFile, ['default.png', 'default-avatar.png'], true)
    || !is_file($profilePath)
    ? '/public/assets/images/image.png'
    : '/assets/uploads/profile/' . rawurlencode($photoFile);
?>

<header class="ch-topbar">
    <button class="ch-mobile-menu-toggle" type="button" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="ch-sidebar">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"></path></svg>
    </button>
    <p class="ch-topbar-title"><?= \CampusHub\Core\View::escape(trim(explode('|', (string) ($pageTitle ?? 'Dashboard'))[0])) ?></p>
    <form class="ch-topbar-search" action="/committee/participants" method="get" role="search">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
        <label class="ch-visually-hidden" for="ch-topbar-q">Cari peserta...</label>
        <input id="ch-topbar-q" type="search" name="q" placeholder="Cari peserta..." autocomplete="off">
    </form>
    <a class="ch-topbar-icon" href="/committee/attendance" aria-label="Kehadiran"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9M10.3 21a1.94 1.94 0 0 0 3.4 0"></path></svg></a>
    <div class="ch-topbar-user">
        <img class="ch-profile-photo" src="<?= \CampusHub\Core\View::escape($photoUrl) ?>" alt="" width="40" height="40">
        <span><strong><?= \CampusHub\Core\View::escape($committeeName) ?></strong><small>Panitia</small></span>
    </div>
</header>
