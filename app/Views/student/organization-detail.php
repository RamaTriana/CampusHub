<?php

use CampusHub\Core\View;

$org = is_array($organization ?? null) ? $organization : [];
$events = is_array($events ?? null) ? $events : [];
$gallery = is_array($gallery ?? null) ? $gallery : [];
$pageTitle = (string) ($org['nama_organisasi'] ?? 'Organisasi') . ' | ' . APP_NAME;
$pageCSS = ['dashboard-portals.css'];
require dirname(__DIR__, 3) . '/app/Views/layouts/student/layout-start.php';
$months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$fmt = static function (string $date) use ($months): string {
    $ts = strtotime($date);
    return $ts === false ? $date : date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
};
$initials = mb_strtoupper(mb_substr(preg_replace('/[^\p{L}\p{N} ]/u', '', (string) ($org['nama_organisasi'] ?? '')), 0, 2));
?>
<section class="ch-org-hero">
    <a class="ch-back" href="/student/organizations">Semua organisasi</a>
    <div class="ch-org-hero-row">
        <span class="ch-org-logo ch-org-logo--lg">
            <?php if (($org['logo_url'] ?? null) !== null) : ?><img src="<?= View::escape($org['logo_url']) ?>" alt=""><?php else : ?><?= View::escape($initials) ?><?php endif; ?>
        </span>
        <div>
            <h1><?= View::escape($org['nama_organisasi'] ?? '') ?></h1>
            <p><?= nl2br(View::escape((string) ($org['deskripsi'] ?? '') ?: 'Organisasi ini belum menulis deskripsi.')) ?></p>
        </div>
    </div>
</section>
<div class="ch-content ch-student-content ch-student-content--flat">
    <section aria-labelledby="org-events">
        <div class="ch-student-section-head"><h2 id="org-events">Event</h2></div>
        <?php if ($events === []) : ?>
            <div class="ch-empty-card"><p>Belum ada event yang dipublikasikan organisasi ini.</p></div>
        <?php else : ?>
            <ul class="ch-event-grid">
                <?php foreach ($events as $event) : $done = $event['status'] === 'Selesai'; ?>
                    <li class="ch-event-card<?= $done ? ' is-done' : '' ?>">
                        <a class="ch-event-card-media" href="/student/events/detail?id=<?= (int) $event['id_event'] ?>" tabindex="-1" aria-hidden="true">
                            <?php if ($event['poster_url'] !== null) : ?><img src="<?= View::escape($event['poster_url']) ?>" alt="" loading="lazy"><?php else : ?><span class="ch-student-poster-placeholder"><?= View::escape($event['nama_kategori']) ?></span><?php endif; ?>
                            <span class="ch-event-badge"><?= $done ? 'Selesai' : View::escape($event['nama_kategori']) ?></span>
                        </a>
                        <div class="ch-event-card-body">
                            <h3><a href="/student/events/detail?id=<?= (int) $event['id_event'] ?>"><?= View::escape($event['judul']) ?></a></h3>
                            <p><?= View::escape($fmt((string) $event['tanggal']) . ', ' . substr((string) $event['jam'], 0, 5)) ?></p>
                            <p><?= View::escape($event['lokasi']) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section aria-labelledby="org-gallery">
        <div class="ch-student-section-head"><h2 id="org-gallery">Dokumentasi kegiatan</h2></div>
        <?php if ($gallery === []) : ?>
            <div class="ch-empty-card"><p>Dokumentasi akan muncul setelah panitia mengunggah foto kegiatan.</p></div>
        <?php else : ?>
            <ul class="ch-gallery">
                <?php foreach ($gallery as $photo) : ?>
                    <li>
                        <a href="<?= View::escape($photo['url']) ?>" target="_blank" rel="noopener">
                            <img src="<?= View::escape($photo['url']) ?>" alt="<?= View::escape($photo['keterangan'] ?: $photo['judul']) ?>" loading="lazy">
                        </a>
                        <span><?= View::escape($photo['judul']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
<?php require dirname(__DIR__, 3) . '/app/Views/layouts/student/layout-end.php'; ?>
