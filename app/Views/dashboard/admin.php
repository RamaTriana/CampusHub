<?php

use CampusHub\Core\View;

$pageTitle = 'Ringkasan Dashboard | ' . APP_NAME;
$pageCSS = ['dashboard-portals.css'];
require dirname(__DIR__, 3) . '/app/Views/layouts/head.php';
$adminName = is_string($userName ?? null) && trim($userName) !== '' ? trim($userName) : 'Admin';
$role = is_string($role ?? null) && trim($role) !== '' ? trim($role) : ROLE_ADMIN;
$activeAdminSection = 'dashboard';
$recentEvents = is_array($recentEvents ?? null) ? $recentEvents : [];
$upcomingEvents = is_array($upcomingEvents ?? null) ? $upcomingEvents : [];
$trend = is_array($trend ?? null) ? $trend : [];
$attendance = is_array($attendance ?? null) ? $attendance : ['approved' => 0, 'present' => 0];
$stats = is_array($stats ?? null) ? $stats : [];
$topEvents = is_array($topEvents ?? null) ? $topEvents : [];
$organizationActivity = is_array($organizationActivity ?? null) ? $organizationActivity : [];
$topMax = max(1, ...array_map(static fn (array $e): int => (int) $e['pendaftar'], $topEvents ?: [['pendaftar' => 0]]));
$orgMax = max(1, ...array_map(static fn (array $o): int => (int) $o['events'], $organizationActivity ?: [['events' => 0]]));

$events = (int) ($stats['events'] ?? 0);
$published = (int) ($stats['published_events'] ?? 0);
$registrations = (int) ($stats['registrations'] ?? 0);
$pending = (int) ($stats['pending_registrations'] ?? 0);
$approved = (int) ($attendance['approved'] ?? 0);
$present = (int) ($attendance['present'] ?? 0);
$attendanceRate = $approved > 0 ? (int) round(min(1, $present / $approved) * 100) : 0;
$trendMax = max(1, ...array_map(static fn (array $m): int => (int) $m['total'], $trend ?: [['total' => 0]]));
$monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$percent = static fn (int $part, int $whole): int => $whole > 0 ? (int) round(min(1, $part / $whole) * 100) : 0;
$statusClass = static fn (string $status): string => match ($status) {
    'Publish' => 'is-success',
    'Draft' => 'is-warning',
    'Selesai' => 'is-neutral',
    'Dibatalkan' => 'is-danger',
    default => 'is-neutral',
};
$hour = (int) date('G');
$greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));
$proposalsWaiting = (int) ($stats['pending_proposals'] ?? 0);
$drafts = (int) ($stats['draft_events'] ?? 0);
$todo = ($pending > 0 ? 1 : 0) + ($drafts > 0 ? 1 : 0) + ($proposalsWaiting > 0 ? 1 : 0);
?>

<body class="ch-dashboard ch-dashboard--admin">
<a class="ch-skip-link" href="#main-content">Lewati ke konten utama</a>

<div class="ch-admin-shell">
    <?php require dirname(__DIR__, 3) . '/app/Views/layouts/admin/sidebar.php'; ?>
    <button class="ch-sidebar-backdrop" type="button" aria-label="Tutup menu navigasi" tabindex="-1" hidden></button>

    <main class="ch-main" id="main-content">
        <?php require dirname(__DIR__, 3) . '/app/Views/layouts/admin/topbar.php'; ?>

        <div class="ch-content">
            <div class="ch-bento">
                <section class="ch-tile ch-tile--iris ch-hello ch-span-8" aria-labelledby="admin-hello">
                    <p class="ch-hello-date"><?= View::escape(['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][(int) date('w')] . ', ' . ch_date(date('Y-m-d'), true)) ?></p>
                    <h1 id="admin-hello"><?= View::escape($greeting) ?>, <?= View::escape(explode(' ', $adminName)[0]) ?></h1>
                    <p><?= $todo > 0 ? 'Ada ' . (int) $todo . ' hal yang menunggu tindakanmu hari ini.' : 'Semua beres, tidak ada yang menunggu tindakanmu.' ?></p>
                    <div class="ch-hello-actions">
                        <a class="ch-chip-action ch-chip-action--solid" href="/admin/proposals"><?= ch_icon('inbox') ?>Tinjau proposal<?php if ($proposalsWaiting > 0) : ?><span class="ch-chip-count"><?= (int) $proposalsWaiting ?></span><?php endif; ?></a>
                        <a class="ch-chip-action" href="/admin/participants?status=Menunggu"><?= ch_icon('check') ?>Pendaftaran<?php if ($pending > 0) : ?><span class="ch-chip-count"><?= (int) $pending ?></span><?php endif; ?></a>
                        <?php if ($drafts > 0) : ?><a class="ch-chip-action" href="/admin/event?status=Draft"><?= ch_icon('pen') ?><?= (int) $drafts ?> draft</a><?php endif; ?>
                        <a class="ch-chip-action" href="/admin/reports/export"><?= ch_icon('download') ?>Export laporan</a>
                    </div>
                    <svg class="ch-hello-art" viewBox="0 0 240 200" aria-hidden="true">
                        <path d="M20 200V120h22v-18h14V84h14v116zM96 200V84h14v18h14v18h22v80z" fill="#fff" opacity=".16"/>
                        <path d="M140 200v-62h90v62zM132 140l53-34 53 34z" fill="#fff" opacity=".12"/>
                        <circle cx="200" cy="56" r="22" fill="#ffc44d" opacity=".9"/>
                    </svg>
                </section>

                <section class="ch-tile ch-tile--ink ch-span-4" aria-labelledby="attendance-title">
                    <h2 id="attendance-title">Tingkat kehadiran</h2>
                    <p>Hadir dari pendaftaran yang disetujui.</p>
                    <div class="ch-ring" style="--value: <?= (int) $attendanceRate ?>" role="img" aria-label="<?= (int) $attendanceRate ?> persen hadir">
                        <strong><?= (int) $attendanceRate ?>%</strong><span>hadir</span>
                    </div>
                    <p class="ch-tile-foot"><b style="color:#fff"><?= number_format($present, 0, ',', '.') ?></b> hadir dari <?= number_format($approved, 0, ',', '.') ?> peserta</p>
                </section>

                <a class="ch-tile ch-tile--lilac ch-span-3" href="/admin/users">
                    <span class="ch-tile-icon" aria-hidden="true"><?= ch_icon('users') ?></span>
                    <span class="ch-tile-label">Pengguna</span>
                    <strong class="ch-tile-value"><?= number_format((int) ($stats['users'] ?? 0), 0, ',', '.') ?></strong>
                    <span class="ch-tile-hint">akun terdaftar</span>
                </a>
                <a class="ch-tile ch-tile--mint ch-span-3" href="/admin/organisasi/">
                    <span class="ch-tile-icon" aria-hidden="true"><?= ch_icon('building') ?></span>
                    <span class="ch-tile-label">Organisasi</span>
                    <strong class="ch-tile-value"><?= (int) ($stats['organizations'] ?? 0) ?></strong>
                    <span class="ch-tile-hint">HMJ, BEM, dan UKM</span>
                </a>
                <a class="ch-tile ch-tile--peach ch-span-3" href="/admin/event/">
                    <span class="ch-tile-icon" aria-hidden="true"><?= ch_icon('calendar') ?></span>
                    <span class="ch-tile-label">Event aktif</span>
                    <strong class="ch-tile-value"><?= (int) $published ?></strong>
                    <span class="ch-tile-hint">dari <?= (int) $events ?> event</span>
                    <span class="ch-meter" aria-hidden="true"><span style="width: <?= (int) $percent($published, $events) ?>%"></span></span>
                </a>
                <a class="ch-tile ch-tile--sky ch-span-3" href="/admin/participants">
                    <span class="ch-tile-icon" aria-hidden="true"><?= ch_icon('ticket') ?></span>
                    <span class="ch-tile-label">Pendaftaran</span>
                    <strong class="ch-tile-value"><?= number_format($registrations, 0, ',', '.') ?></strong>
                    <span class="ch-tile-hint"><?= (int) $pending ?> menunggu persetujuan</span>
                </a>

                <section class="ch-tile ch-span-7" aria-labelledby="trend-title">
                    <div class="ch-tile-head"><h2 id="trend-title">Tren event</h2><span class="ch-chip">6 bulan terakhir</span></div>
                    <?php if (array_sum(array_column($trend, 'total')) === 0) : ?>
                        <p class="ch-admin-empty">Belum ada event dalam enam bulan terakhir.</p>
                    <?php else : ?>
                        <ol class="ch-bars" aria-label="Jumlah event per bulan">
                            <?php foreach ($trend as $index => $month) : $monthNumber = (int) substr((string) $month['month'], 5, 2); ?>
                                <li class="<?= $index === count($trend) - 1 ? 'is-current' : '' ?>">
                                    <span class="ch-bar" style="height: <?= (int) round(((int) $month['total'] / $trendMax) * 100) ?>%"><span class="ch-bar-value"><?= (int) $month['total'] ?></span></span>
                                    <span class="ch-bar-label"><?= View::escape($monthNames[$monthNumber - 1] ?? '') ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                </section>

                <section class="ch-tile ch-tile--lemon ch-span-5" aria-labelledby="top-events-title">
                    <span class="ch-tile-icon" aria-hidden="true"><?= ch_icon('flame') ?></span>
                    <div class="ch-tile-head"><h2 id="top-events-title">Paling diminati</h2></div>
                    <?php if ($topEvents === []) : ?>
                        <p class="ch-admin-empty">Belum ada pendaftaran.</p>
                    <?php else : ?>
                        <ol class="ch-rank">
                            <?php foreach (array_slice($topEvents, 0, 4) as $i => $event) : ?>
                                <li>
                                    <span class="ch-rank-no"><?= (int) $i + 1 ?></span>
                                    <span class="ch-rank-body"><strong><?= View::escape($event['judul']) ?></strong><small><?= View::escape($event['nama_organisasi']) ?></small>
                                        <span class="ch-rank-bar"><span style="width: <?= (int) round((int) $event['pendaftar'] / $topMax * 100) ?>%"></span></span></span>
                                    <span class="ch-rank-value"><?= (int) $event['pendaftar'] ?><small>/<?= (int) $event['kuota'] ?></small></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                </section>

                <section class="ch-tile ch-tile--mint ch-span-5" aria-labelledby="org-activity-title">
                    <span class="ch-tile-icon" aria-hidden="true"><?= ch_icon('trophy') ?></span>
                    <div class="ch-tile-head"><h2 id="org-activity-title">Organisasi teraktif</h2></div>
                    <?php if ($organizationActivity === []) : ?>
                        <p class="ch-admin-empty">Belum ada organisasi.</p>
                    <?php else : ?>
                        <ul class="ch-org-activity">
                            <?php foreach (array_slice($organizationActivity, 0, 4) as $org) : ?>
                                <li>
                                    <span class="ch-org-avatar" aria-hidden="true"><?= View::escape(mb_strtoupper(mb_substr((string) $org['nama_organisasi'], 0, 2))) ?></span>
                                    <span class="ch-rank-body"><strong><?= View::escape($org['nama_organisasi']) ?></strong>
                                        <span class="ch-rank-bar ch-rank-bar--teal"><span style="width: <?= (int) round((int) $org['events'] / $orgMax * 100) ?>%"></span></span></span>
                                    <span class="ch-rank-value"><?= (int) $org['events'] ?><small> event</small></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>

                <section class="ch-tile ch-tile--sky ch-span-7" aria-labelledby="admin-upcoming-events">
                    <span class="ch-tile-icon" aria-hidden="true"><?= ch_icon('calendar') ?></span>
                    <div class="ch-tile-head"><h2 id="admin-upcoming-events">Segera berlangsung</h2></div>
                    <?php if ($upcomingEvents === []) : ?>
                        <p class="ch-admin-empty">Belum ada event terbit yang akan datang.</p>
                    <?php else : ?>
                        <ul class="ch-agenda">
                            <?php foreach (array_slice($upcomingEvents, 0, 4) as $event) : ?>
                                <li>
                                    <time datetime="<?= View::escape($event['tanggal']) ?>"><strong><?= (int) date('j', strtotime((string) $event['tanggal'])) ?></strong><span><?= View::escape($monthNames[(int) date('n', strtotime((string) $event['tanggal'])) - 1] ?? '') ?></span></time>
                                    <span><strong><?= View::escape($event['judul']) ?></strong><small><?= View::escape($event['lokasi']) ?>, <?= View::escape($event['nama_organisasi']) ?></small></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
            </div>

            <section class="ch-panel ch-panel--table" aria-labelledby="admin-recent-events">
                <div class="ch-panel-head">
                    <h2 id="admin-recent-events">Event terbaru</h2>
                    <a class="ch-link" href="/admin/event/">Lihat semua event</a>
                </div>
                <?php if ($recentEvents === []) : ?>
                    <p class="ch-admin-empty">Belum ada event yang tercatat.</p>
                <?php else : ?>
                    <div class="ch-table-wrap">
                        <table class="ch-table">
                            <thead><tr><th scope="col">Judul event</th><th scope="col">Organisasi</th><th scope="col">Tanggal</th><th scope="col">Status</th><th scope="col"><span class="ch-visually-hidden">Aksi</span></th></tr></thead>
                            <tbody>
                            <?php foreach ($recentEvents as $event) : ?>
                                <tr>
                                    <td><strong><?= View::escape($event['judul']) ?></strong><small><?= View::escape($event['nama_kategori']) ?></small></td>
                                    <td><?= View::escape($event['nama_organisasi']) ?></td>
                                    <td><?= View::escape(ch_date((string) $event['tanggal'])) ?></td>
                                    <td><span class="ch-pill <?= View::escape(ch_tone((string) $event['status'])) ?>"><?= View::escape($event['status']) ?></span></td>
                                    <td><a class="ch-btn ch-btn--small" href="/admin/event/edit?id=<?= (int) $event['id_event'] ?>">Kelola</a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <?php require dirname(__DIR__, 3) . '/app/Views/layouts/admin/footer.php'; ?>
    </main>
</div>
<?php
$pageJS = ['ui.js', 'sidebar.js'];
require dirname(__DIR__, 3) . '/app/Views/layouts/scripts.php';
?>
