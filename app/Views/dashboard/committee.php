<?php

use CampusHub\Core\View;

$pageTitle = 'Dashboard Panitia | ' . APP_NAME;
$pageCSS = ['dashboard-portals.css'];
$activeCommitteeSection = 'dashboard';
require dirname(__DIR__, 3) . '/app/Views/layouts/committee/layout-start.php';
$committeeName = is_string($userName ?? null) && trim($userName) !== '' ? trim($userName) : 'Panitia';
$stats = is_array($stats ?? null) ? $stats : ['events' => 0, 'participants_today' => 0, 'certificates' => 0];
$events = is_array($events ?? null) ? $events : [];
$documentation = is_array($documentation ?? null) ? $documentation : [];
$months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$fmt = static function (string $date) use ($months): string {
    $ts = strtotime($date);
    return $ts === false ? $date : date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
};
$today = date('Y-m-d');
$accent = static fn (array $e): string => match (true) {
    ($e['status'] ?? '') === 'Draft' => 'is-warning',
    (string) ($e['tanggal'] ?? '') === $today => 'is-live',
    (string) ($e['tanggal'] ?? '') < $today => 'is-neutral',
    default => 'is-success',
};
$checkinEvents = array_values(array_filter($events, static fn (array $e): bool => (int) ($e['approved_participants'] ?? 0) > 0));
?>
<section class="ch-content">
    <header class="ch-page-head ch-committee-welcome">
        <div>
            <h1>Selamat datang, <?= View::escape($committeeName) ?>.</h1>
            <p>Event yang ditugaskan kepadamu, peserta hari ini, dan progres check-in.</p>
        </div>
        <a class="ch-btn ch-btn--outline" href="/committee/participants/export">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"></path></svg>
            Export peserta
        </a>
    </header>

    <section aria-labelledby="committee-overview-title">
        <h2 id="committee-overview-title" class="ch-visually-hidden">Ringkasan kepanitiaan</h2>
        <div class="ch-committee-kpis">
            <a class="ch-kpi ch-kpi--teal" href="/committee/events">
                <span class="ch-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18M9 15l2 2 4-4"></path></svg></span>
                <span><small>Event ditugaskan</small><strong><?= (int) $stats['events'] ?></strong></span>
            </a>
            <a class="ch-kpi ch-kpi--navy" href="/committee/attendance">
                <span class="ch-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"></path></svg></span>
                <span><small>Peserta hari ini</small><strong><?= (int) $stats['participants_today'] ?></strong></span>
            </a>
            <a class="ch-kpi ch-kpi--brown" href="/committee/certificates">
                <span class="ch-kpi-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="9" r="6"></circle><path d="m9.5 9 1.8 1.8L15 7.5M8.2 14.2 7 22l5-3 5 3-1.2-7.8"></path></svg></span>
                <span><small>Sertifikat terbit</small><strong><?= (int) $stats['certificates'] ?></strong></span>
            </a>
        </div>
    </section>

    <section aria-labelledby="committee-events-title">
        <div class="ch-panel-head">
            <h2 id="committee-events-title">Event mendatang</h2>
            <a class="ch-link" href="/committee/events">Semua event saya</a>
        </div>
        <?php if ($events === []) : ?>
            <div class="ch-empty-card"><h3>Belum ada event yang ditugaskan</h3><p>Admin menugaskan event ke akun panitia. Event yang ditugaskan akan tampil di sini.</p></div>
        <?php else : ?>
            <ul class="ch-event-rows">
                <?php foreach ($events as $event) : ?>
                    <li class="ch-event-row <?= View::escape($accent($event)) ?>">
                        <span class="ch-event-row-thumb" aria-hidden="true">
                            <?php if (($event['poster_url'] ?? null) !== null) : ?>
                                <img src="<?= View::escape((string) $event['poster_url']) ?>" alt="" loading="lazy">
                            <?php else : ?>
                                <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18"></path></svg>
                            <?php endif; ?>
                        </span>
                        <div class="ch-event-row-body">
                            <h3><?= View::escape((string) $event['judul']) ?></h3>
                            <p>
                                <span><?= View::escape($fmt((string) $event['tanggal'])) ?></span>
                                <span><?= View::escape((string) ($event['lokasi'] ?? '')) ?></span>
                                <span><?= (int) ($event['total_registrations'] ?? 0) ?> pendaftar, <?= (int) ($event['approved_participants'] ?? 0) ?> disetujui</span>
                            </p>
                        </div>
                        <span class="ch-pill <?= View::escape((string) $event['tanggal'] === $today ? 'is-success' : '') ?>"><?= View::escape((string) $event['tanggal'] === $today ? 'Hari ini' : (string) $event['status']) ?></span>
                        <div class="ch-event-row-actions">
                            <a class="ch-btn ch-btn--small" href="/committee/participants?event=<?= (int) $event['id_event'] ?>">Peserta</a>
                            <a class="ch-btn ch-btn--small" href="/committee/events/detail?id=<?= (int) $event['id_event'] ?>">Detail</a>
                            <a class="ch-btn ch-btn--small ch-btn--navy" href="/committee/attendance?event=<?= (int) $event['id_event'] ?>">Check-in</a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <div class="ch-committee-bottom">
        <section class="ch-panel" aria-labelledby="docs-title">
            <div class="ch-panel-head">
                <h2 id="docs-title">Dokumentasi terbaru</h2>
                <a class="ch-link" href="/committee/documentation">Lihat semua</a>
            </div>
            <?php if ($documentation === []) : ?>
                <p class="ch-admin-empty">Dokumentasi kegiatan belum tersedia. <a class="ch-link" href="/committee/documentation">Unggah foto</a></p>
            <?php else : ?>
                <div class="ch-doc-thumbs">
                    <?php foreach (array_slice($documentation, 0, 4) as $item) : ?>
                        <figure>
                            <img src="<?= View::escape((string) $item['url']) ?>" alt="<?= View::escape((string) ($item['keterangan'] ?: $item['judul'])) ?>" loading="lazy">
                            <figcaption><?= View::escape((string) $item['judul']) ?></figcaption>
                        </figure>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="ch-panel" aria-labelledby="checkin-title">
            <div class="ch-panel-head"><h2 id="checkin-title">Progres check-in</h2></div>
            <?php if ($checkinEvents === []) : ?>
                <p class="ch-admin-empty">Progres check-in tersedia setelah ada pendaftaran peserta yang disetujui.</p>
            <?php else : ?>
                <ul class="ch-progress-list">
                    <?php foreach ($checkinEvents as $index => $event) :
                        $approvedParticipants = (int) $event['approved_participants'];
                        $checkedIn = (int) $event['checked_in'];
                        $progress = (int) round(($checkedIn / $approvedParticipants) * 100);
                        ?>
                        <li>
                            <div><span><?= View::escape((string) $event['judul']) ?></span><strong><?= (int) $progress ?>%</strong></div>
                            <div class="ch-progress<?= $index % 2 ? ' ch-progress--navy' : '' ?>" role="progressbar" aria-label="Progres check-in <?= View::escape((string) $event['judul']) ?>" aria-valuenow="<?= (int) $progress ?>" aria-valuemin="0" aria-valuemax="100"><span style="width: <?= (int) $progress ?>%"></span></div>
                            <small><?= (int) $checkedIn ?> dari <?= (int) $approvedParticipants ?> peserta hadir</small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <a class="ch-btn ch-btn--outline-teal" href="/committee/attendance">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2m10 0h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2M7 12h10"></path></svg>
                Buka sesi check-in dengan QR
            </a>
        </section>
    </div>

    <p class="ch-footnote">Ringkasan dan progres di atas dihitung hanya dari event yang ditugaskan kepada akun panitia ini.</p>
</section>
<?php require dirname(__DIR__, 3) . '/app/Views/layouts/committee/layout-end.php'; ?>
