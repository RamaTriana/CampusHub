<?php

use CampusHub\Core\View;

$pageTitle = 'Dashboard Mahasiswa | ' . APP_NAME;
$pageCSS = ['dashboard-portals.css'];
require dirname(__DIR__, 3) . '/app/Views/layouts/student/layout-start.php';
$studentName = is_string($userName ?? null) && trim($userName) !== '' ? trim($userName) : 'Mahasiswa';
$stats = is_array($stats ?? null) ? $stats : ['registrations' => 0, 'certificates' => 0, 'upcoming' => 0];
$events = is_array($events ?? null) ? $events : [];
$registrations = is_array($registrations ?? null) ? $registrations : [];
$categories = is_array($categories ?? null) ? $categories : [];
$months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$formatDate = static function (string $date) use ($months): string {
    $ts = strtotime($date);
    return $ts === false ? $date : date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
};
$statusClass = static fn (string $status): string => match ($status) {
    'Disetujui' => 'is-success',
    'Menunggu' => 'is-warning',
    'Ditolak' => 'is-danger',
    default => '',
};
?>
<section class="ch-student-hero" aria-labelledby="student-welcome-title">
    <p class="ch-student-hello">Halo, <?= View::escape($studentName) ?></p>
    <h1 id="student-welcome-title">Cari Event Kampus Favoritmu</h1>
    <form class="ch-hero-search" action="/student/events" method="get" role="search">
        <label class="ch-visually-hidden" for="hero-q">Cari event</label>
        <input id="hero-q" type="search" name="q" placeholder="Ketik workshop, lomba, atau seminar..." autocomplete="off">
        <button type="submit">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
            Temukan
        </button>
    </form>
    <?php if ($categories !== []) : ?>
        <nav class="ch-hero-chips" aria-label="Kategori event">
            <?php foreach (array_slice($categories, 0, 5) as $category) : ?>
                <a href="/student/events?category=<?= (int) $category['id_kategori'] ?>"><?= View::escape($category['nama_kategori']) ?></a>
            <?php endforeach; ?>
            <a href="/student/events">Filter lainnya</a>
        </nav>
    <?php endif; ?>
</section>

<div class="ch-content ch-student-content">
    <section class="ch-student-stats" aria-label="Ringkasan aktivitas">
        <a class="ch-student-stat" href="/student/registrations">
            <span class="ch-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18M9 15l2 2 4-4"></path></svg></span>
            <span><small>Event diikuti</small><strong><?= str_pad((string) (int) $stats['registrations'], 2, '0', STR_PAD_LEFT) ?></strong></span>
        </a>
        <a class="ch-student-stat ch-student-stat--teal" href="/student/certificates">
            <span class="ch-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="9" r="6"></circle><path d="m9.5 9 1.8 1.8L15 7.5M8.2 14.2 7 22l5-3 5 3-1.2-7.8"></path></svg></span>
            <span><small>Sertifikat</small><strong><?= str_pad((string) (int) $stats['certificates'], 2, '0', STR_PAD_LEFT) ?></strong></span>
        </a>
        <a class="ch-student-stat ch-student-stat--brown" href="/student/schedule">
            <span class="ch-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 14h4l2 3h4l2-3h4M4 14l2-8h12l2 8v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1z"></path></svg></span>
            <span><small>Event akan datang</small><strong><?= str_pad((string) (int) $stats['upcoming'], 2, '0', STR_PAD_LEFT) ?></strong></span>
        </a>
    </section>

    <section aria-labelledby="open-events-title">
        <div class="ch-student-section-head">
            <div>
                <h2 id="open-events-title">Event mendatang untukmu</h2>
                <p>Event yang dipublikasikan dan masih punya kuota.</p>
            </div>
            <a class="ch-link" href="/student/events">Lihat semua</a>
        </div>
        <?php if ($events === []) : ?>
            <div class="ch-empty-card">
                <h3>Belum ada event yang tersedia</h3>
                <p>Event yang dipublikasikan dan masih memiliki kuota akan tampil di sini.</p>
            </div>
        <?php else : ?>
            <ul class="ch-event-grid ch-mading">
                <?php foreach ($events as $event) : ?>
                    <li class="ch-event-card ch-pinned">
                        <a class="ch-event-card-media" href="/student/events/detail?id=<?= (int) $event['id_event'] ?>" tabindex="-1" aria-hidden="true">
                            <?php if (($event['poster_url'] ?? null) !== null) : ?>
                                <img src="<?= View::escape($event['poster_url']) ?>" alt="" loading="lazy">
                            <?php else : ?>
                                <span class="ch-student-poster-placeholder"><?= View::escape($event['nama_organisasi']) ?></span>
                            <?php endif; ?>
                            <span class="ch-event-badge"><?= View::escape($event['nama_kategori']) ?></span>
                        </a>
                        <div class="ch-event-card-body">
                            <h3><a href="/student/events/detail?id=<?= (int) $event['id_event'] ?>"><?= View::escape($event['judul']) ?></a></h3>
                            <p><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18"></path></svg><?= View::escape($formatDate((string) $event['tanggal']) . ', ' . substr((string) $event['jam'], 0, 5)) ?></p>
                            <p><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"></path><circle cx="12" cy="10" r="2.5"></circle></svg><?= View::escape($event['lokasi'] ?? $event['nama_organisasi']) ?></p>
                            <p class="ch-event-quota"><?= (int) $event['remaining'] ?> kursi tersisa</p>
                            <a class="ch-btn ch-btn--teal" href="/student/events/detail?id=<?= (int) $event['id_event'] ?>">Daftar</a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="ch-panel ch-panel--table" aria-labelledby="my-registrations-title">
        <div class="ch-panel-head">
            <h2 id="my-registrations-title">Pendaftaran terbaru</h2>
            <a class="ch-link" href="/student/registrations">Semua pendaftaran</a>
        </div>
        <div class="ch-table-wrap"><table class="ch-table">
            <thead><tr><th scope="col">Event</th><th scope="col">Tanggal event</th><th scope="col">Tanggal daftar</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php if ($registrations === []) : ?>
                <tr><td colspan="4">Kamu belum mendaftar event. Pilih event di atas untuk mulai.</td></tr>
            <?php else : foreach ($registrations as $registration) : ?>
                <tr class="ch-row-<?= View::escape($statusClass((string) $registration['status'])) ?>">
                    <td><a href="/student/events/detail?id=<?= (int) $registration['id_event'] ?>"><strong><?= View::escape($registration['judul']) ?></strong></a></td>
                    <td><?= View::escape($formatDate((string) $registration['tanggal'])) ?></td>
                    <td><?= View::escape($formatDate(substr((string) $registration['tanggal_daftar'], 0, 10))) ?></td>
                    <td><span class="ch-pill <?= View::escape($statusClass((string) $registration['status'])) ?>"><?= View::escape($registration['status']) ?></span></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table></div>
    </section>
</div>
<?php require dirname(__DIR__, 3) . '/app/Views/layouts/student/layout-end.php'; ?>
