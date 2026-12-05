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
    <div class="ch-bento" aria-labelledby="committee-overview-title">
        <section class="ch-tile ch-tile--iris ch-hello ch-span-8">
            <p class="ch-hello-date"><?= View::escape(ch_day(date('Y-m-d')) . ', ' . ch_date(date('Y-m-d'), true)) ?></p>
            <h1 id="committee-overview-title">Halo, <?= View::escape(explode(' ', $committeeName)[0]) ?></h1>
            <p>Kelola event organisasimu, dari proposal sampai sertifikat.</p>
            <div class="ch-hello-actions">
                <a class="ch-chip-action ch-chip-action--solid" href="/committee/proposals/form"><?= ch_icon('pen') ?>Ajukan event</a>
                <a class="ch-chip-action" href="/committee/attendance"><?= ch_icon('scan') ?>Buka check-in QR</a>
                <a class="ch-chip-action" href="/committee/participants/export"><?= ch_icon('download') ?>Export peserta</a>
            </div>
            <svg class="ch-hello-art" viewBox="0 0 240 200" aria-hidden="true">
                <path d="M20 200V120h22v-18h14V84h14v116zM96 200V84h14v18h14v18h22v80z" fill="#fff" opacity=".16"/>
                <circle cx="200" cy="56" r="22" fill="#ffc44d" opacity=".9"/>
            </svg>
        </section>
        <a class="ch-tile ch-tile--lemon ch-span-4" href="/committee/attendance">
            <span class="ch-tile-icon" aria-hidden="true"><?= ch_icon('users') ?></span>
            <span class="ch-tile-label">Peserta hari ini</span>
            <strong class="ch-tile-value"><?= (int) $stats['participants_today'] ?></strong>
            <span class="ch-tile-hint">pendaftaran disetujui untuk event hari ini</span>
        </a>
        <a class="ch-tile ch-tile--mint ch-span-4" href="/committee/events">
            <span class="ch-tile-icon" aria-hidden="true"><?= ch_icon('clipboard') ?></span>
            <span class="ch-tile-label">Event ditugaskan</span>
            <strong class="ch-tile-value"><?= (int) $stats['events'] ?></strong>
            <span class="ch-tile-hint">semua event yang kamu pegang</span>
        </a>
        <a class="ch-tile ch-tile--peach ch-span-4" href="/committee/certificates">
            <span class="ch-tile-icon" aria-hidden="true"><?= ch_icon('award') ?></span>
            <span class="ch-tile-label">Sertifikat terbit</span>
            <strong class="ch-tile-value"><?= (int) $stats['certificates'] ?></strong>
            <span class="ch-tile-hint">untuk peserta yang hadir</span>
        </a>
        <section class="ch-tile ch-tile--sky ch-span-4" aria-labelledby="checkin-title">
            <span class="ch-tile-icon" aria-hidden="true"><?= ch_icon('check') ?></span>
            <div class="ch-tile-head"><h2 id="checkin-title">Progres check-in</h2></div>
            <?php if ($checkinEvents === []) : ?>
                <p class="ch-admin-empty">Muncul setelah ada peserta yang disetujui.</p>
            <?php else : ?>
                <ul class="ch-progress-list">
                    <?php foreach (array_slice($checkinEvents, 0, 3) as $index => $event) :
                        $approvedParticipants = (int) $event['approved_participants'];
                        $checkedIn = (int) $event['checked_in'];
                        $progress = (int) round(($checkedIn / $approvedParticipants) * 100);
                        ?>
                        <li>
                            <div><span><?= View::escape(mb_strimwidth((string) $event['judul'], 0, 28, '…', 'UTF-8')) ?></span><strong><?= (int) $progress ?>%</strong></div>
                            <div class="ch-progress<?= $index % 2 ? ' ch-progress--navy' : '' ?>" role="progressbar" aria-label="Progres check-in <?= View::escape((string) $event['judul']) ?>" aria-valuenow="<?= (int) $progress ?>" aria-valuemin="0" aria-valuemax="100"><span style="width: <?= (int) $progress ?>%"></span></div>
                            <small><?= (int) $checkedIn ?> dari <?= (int) $approvedParticipants ?> hadir</small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <section class="ch-panel" aria-labelledby="committee-events-title">
        <div class="ch-panel-head">
            <h2 id="committee-events-title">Event mendatang</h2>
            <a class="ch-link" href="/committee/events">Semua event saya</a>
        </div>
        <?php if ($events === []) : ?>
            <div class="ch-empty-card"><h3>Belum ada event</h3><p>Ajukan proposal event. Setelah admin menyetujui, event muncul di sini.</p></div>
        <?php else : ?>
            <ul class="ch-event-rows">
                <?php foreach ($events as $event) : ?>
                    <li class="ch-event-row <?= View::escape($accent($event)) ?>">
                        <span class="ch-event-row-thumb" aria-hidden="true">
                            <?php if (($event['poster_url'] ?? null) !== null) : ?><img src="<?= View::escape((string) $event['poster_url']) ?>" alt="" loading="lazy"><?php else : ?><?= ch_icon('calendar') ?><?php endif; ?>
                        </span>
                        <div class="ch-event-row-body">
                            <h3><?= View::escape((string) $event['judul']) ?></h3>
                            <p>
                                <span><?= View::escape(ch_date((string) $event['tanggal'])) ?></span>
                                <span><?= View::escape((string) ($event['lokasi'] ?? '')) ?></span>
                                <span><?= (int) ($event['total_registrations'] ?? 0) ?> pendaftar, <?= (int) ($event['approved_participants'] ?? 0) ?> disetujui</span>
                            </p>
                        </div>
                        <span class="ch-pill <?= View::escape(ch_tone((string) $event['status'])) ?>"><?= View::escape((string) $event['tanggal'] === $today ? 'Hari ini' : (string) $event['status']) ?></span>
                        <div class="ch-event-row-actions">
                            <a class="ch-btn ch-btn--small" href="/committee/participants?event=<?= (int) $event['id_event'] ?>">Peserta</a>
                            <a class="ch-btn ch-btn--small ch-btn--navy" href="/committee/attendance?event=<?= (int) $event['id_event'] ?>">Check-in</a>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="ch-panel" aria-labelledby="docs-title">
        <div class="ch-panel-head">
            <h2 id="docs-title">Dokumentasi terbaru</h2>
            <a class="ch-link" href="/committee/documentation">Unggah atau lihat semua</a>
        </div>
        <?php if ($documentation === []) : ?>
            <p class="ch-admin-empty">Dokumentasi kegiatan belum tersedia.</p>
        <?php else : ?>
            <ul class="ch-gallery">
                <?php foreach (array_slice($documentation, 0, 4) as $item) : ?>
                    <li><img src="<?= View::escape((string) $item['url']) ?>" alt="<?= View::escape((string) ($item['keterangan'] ?: $item['judul'])) ?>" loading="lazy"><span><?= View::escape((string) $item['judul']) ?></span></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <p class="ch-footnote">Ringkasan dan progres di atas dihitung hanya dari event yang ditugaskan kepada akun panitia ini.</p>
</section>
<?php require dirname(__DIR__, 3) . '/app/Views/layouts/committee/layout-end.php'; ?>
