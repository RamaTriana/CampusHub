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
$cards = [
    ['Total pengguna', (int) ($stats['users'] ?? 0), 'Akun terdaftar', 100, 'navy', '/admin/users',
        '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"></path>'],
    ['Organisasi', (int) ($stats['organizations'] ?? 0), 'HMJ, BEM, dan UKM', 100, 'teal', '/admin/organisasi/',
        '<path d="M3 21h18M5 21V7l7-4 7 4v14M9 10h.01M15 10h.01M9 14h.01M15 14h.01M10 21v-4h4v4"></path>'],
    ['Event aktif', $published, $published . ' dari ' . $events . ' event dipublikasikan', $percent($published, $events), 'brown', '/admin/event/',
        '<rect x="3" y="5" width="18" height="16" rx="2"></rect><path d="M16 3v4M8 3v4M3 10h18"></path>'],
    ['Pendaftaran', $registrations, $pending . ' menunggu persetujuan', $percent($registrations - $pending, $registrations), 'blue', '/admin/participants',
        '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"></path>'],
];
?>

<body class="ch-dashboard ch-dashboard--admin">
<a class="ch-skip-link" href="#main-content">Lewati ke konten utama</a>

<div class="ch-admin-shell">
    <?php require dirname(__DIR__, 3) . '/app/Views/layouts/admin/sidebar.php'; ?>
    <button class="ch-sidebar-backdrop" type="button" aria-label="Tutup menu navigasi" tabindex="-1" hidden></button>

    <main class="ch-main" id="main-content">
        <?php require dirname(__DIR__, 3) . '/app/Views/layouts/admin/topbar.php'; ?>

        <div class="ch-content">
            <?php
            $hour = (int) date('G');
            $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));
            $dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            $monthLong = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            $proposalsWaiting = (int) ($stats['pending_proposals'] ?? 0);
            $todo = ($pending > 0 ? 1 : 0) + ((int) ($stats['draft_events'] ?? 0) > 0 ? 1 : 0) + ($proposalsWaiting > 0 ? 1 : 0);
            ?>
            <section class="ch-command" aria-labelledby="admin-hello">
                <div class="ch-command-copy">
                    <p class="ch-command-date"><?= View::escape($dayNames[(int) date('w')] . ', ' . date('j') . ' ' . $monthLong[(int) date('n') - 1] . ' ' . date('Y')) ?></p>
                    <h1 id="admin-hello"><?= View::escape($greeting) ?>, <?= View::escape(explode(' ', $adminName)[0]) ?>.</h1>
                    <p><?= $todo > 0 ? 'Ada ' . (int) $todo . ' hal yang menunggu tindakanmu hari ini.' : 'Semua beres. Tidak ada yang menunggu tindakanmu hari ini.' ?></p>
                </div>
                <div class="ch-command-actions">
                    <a class="ch-command-action" href="/admin/proposals"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"></path><path d="M14 3v6h6M9 15l2 2 4-4"></path></svg>Tinjau proposal<?php if ($proposalsWaiting > 0) : ?><span class="ch-command-count"><?= (int) $proposalsWaiting ?></span><?php endif; ?></a>
                    <a class="ch-command-action" href="/admin/participants?status=Menunggu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 11l3 3L22 4M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path></svg>Tinjau pendaftaran<?php if ($pending > 0) : ?><span class="ch-command-count"><?= (int) $pending ?></span><?php endif; ?></a>
                    <a class="ch-command-action" href="/admin/reports/export"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"></path></svg>Export laporan</a>
                </div>
                <svg class="ch-command-art" viewBox="0 0 320 200" aria-hidden="true">
                    <path d="M20 200V120h22v-18h14V84h14v116zM96 200V84h14v18h14v18h22v80z" fill="currentColor" opacity=".18"/>
                    <path d="M170 200V130h130v70zM160 132l75-44 75 44z" fill="currentColor" opacity=".12"/>
                    <circle cx="262" cy="52" r="26" fill="currentColor" opacity=".14"/>
                </svg>
            </section>

            <?php if ($pending > 0 || (int) ($stats['draft_events'] ?? 0) > 0) : ?>
                <div class="ch-notice ch-admin-alert" role="status">
                    <span class="ch-notice-icon" aria-hidden="true">!</span>
                    <p>
                        Perlu ditindaklanjuti:
                        <?php if ($pending > 0) : ?>
                            <a href="/admin/participants?status=Menunggu"><?= (int) $pending ?> pendaftaran menunggu</a>
                        <?php endif; ?>
                        <?php if ((int) ($stats['draft_events'] ?? 0) > 0) : ?>
                            <a href="/admin/event?status=Draft"><?= (int) $stats['draft_events'] ?> event berstatus Draft</a>
                        <?php endif; ?>
                    </p>
                </div>
            <?php endif; ?>

            <section class="ch-admin-stats" aria-label="Ringkasan angka">
                <?php foreach ($cards as [$label, $value, $hint, $bar, $tone, $href, $icon]) : ?>
                    <a class="ch-stat ch-stat--<?= View::escape($tone) ?>" href="<?= View::escape($href) ?>">
                        <span class="ch-stat-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><?= $icon ?></svg></span>
                        <span class="ch-stat-label"><?= View::escape($label) ?></span>
                        <strong class="ch-stat-value"><?= number_format($value, 0, ',', '.') ?></strong>
                        <span class="ch-stat-hint"><?= View::escape($hint) ?></span>
                        <span class="ch-stat-bar" aria-hidden="true"><span style="width: <?= (int) $bar ?>%"></span></span>
                    </a>
                <?php endforeach; ?>
            </section>

            <div class="ch-admin-insights">
                <section class="ch-panel" aria-labelledby="trend-title">
                    <div class="ch-panel-head">
                        <h2 id="trend-title">Tren Event</h2>
                        <span class="ch-chip">6 bulan terakhir</span>
                    </div>
                    <?php if (array_sum(array_column($trend, 'total')) === 0) : ?>
                        <p class="ch-admin-empty">Belum ada event dalam enam bulan terakhir.</p>
                    <?php else : ?>
                        <ol class="ch-bars" aria-label="Jumlah event per bulan">
                            <?php foreach ($trend as $index => $month) :
                                $monthNumber = (int) substr((string) $month['month'], 5, 2);
                                $isLast = $index === count($trend) - 1;
                                ?>
                                <li class="<?= $isLast ? 'is-current' : '' ?>">
                                    <span class="ch-bar" style="height: <?= (int) round(((int) $month['total'] / $trendMax) * 100) ?>%">
                                        <span class="ch-bar-value"><?= (int) $month['total'] ?></span>
                                    </span>
                                    <span class="ch-bar-label"><?= View::escape($monthNames[$monthNumber - 1] ?? '') ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                </section>

                <section class="ch-panel ch-panel--navy" aria-labelledby="attendance-title">
                    <h2 id="attendance-title">Tingkat Kehadiran</h2>
                    <p>Peserta hadir dari pendaftaran yang disetujui.</p>
                    <div class="ch-ring" style="--value: <?= (int) $attendanceRate ?>" role="img" aria-label="<?= (int) $attendanceRate ?> persen hadir">
                        <strong><?= (int) $attendanceRate ?>%</strong>
                        <span>hadir</span>
                    </div>
                    <dl class="ch-panel-foot">
                        <div><dt>Hadir</dt><dd><?= number_format($present, 0, ',', '.') ?></dd></div>
                        <div><dt>Disetujui</dt><dd><?= number_format($approved, 0, ',', '.') ?></dd></div>
                    </dl>
                </section>
            </div>

            <div class="ch-admin-insights ch-admin-insights--even">
                <section class="ch-panel" aria-labelledby="top-events-title">
                    <div class="ch-panel-head">
                        <h2 id="top-events-title">Event paling diminati</h2>
                        <a class="ch-link" href="/admin/reports">Laporan lengkap</a>
                    </div>
                    <?php if ($topEvents === []) : ?>
                        <p class="ch-admin-empty">Belum ada pendaftaran.</p>
                    <?php else : ?>
                        <ol class="ch-rank">
                            <?php foreach ($topEvents as $i => $event) : ?>
                                <li>
                                    <span class="ch-rank-no"><?= (int) $i + 1 ?></span>
                                    <span class="ch-rank-body">
                                        <strong><?= View::escape($event['judul']) ?></strong>
                                        <small><?= View::escape($event['nama_organisasi']) ?></small>
                                        <span class="ch-rank-bar"><span style="width: <?= (int) round((int) $event['pendaftar'] / $topMax * 100) ?>%"></span></span>
                                    </span>
                                    <span class="ch-rank-value"><?= (int) $event['pendaftar'] ?><small>/<?= (int) $event['kuota'] ?></small></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                </section>

                <section class="ch-panel" aria-labelledby="org-activity-title">
                    <div class="ch-panel-head">
                        <h2 id="org-activity-title">Aktivitas organisasi</h2>
                        <a class="ch-link" href="/admin/organisasi/">Kelola</a>
                    </div>
                    <?php if ($organizationActivity === []) : ?>
                        <p class="ch-admin-empty">Belum ada organisasi.</p>
                    <?php else : ?>
                        <ul class="ch-org-activity">
                            <?php foreach ($organizationActivity as $org) : ?>
                                <li>
                                    <span class="ch-org-avatar" aria-hidden="true"><?= View::escape(mb_strtoupper(mb_substr((string) $org['nama_organisasi'], 0, 2))) ?></span>
                                    <span class="ch-rank-body">
                                        <strong><?= View::escape($org['nama_organisasi']) ?></strong>
                                        <span class="ch-rank-bar ch-rank-bar--teal"><span style="width: <?= (int) round((int) $org['events'] / $orgMax * 100) ?>%"></span></span>
                                    </span>
                                    <span class="ch-rank-value"><?= (int) $org['events'] ?><small> event</small></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
            </div>

            <section class="ch-panel ch-panel--table" aria-labelledby="admin-recent-events">
                <div class="ch-panel-head">
                    <h2 id="admin-recent-events">Event Terbaru</h2>
                    <a class="ch-link" href="/admin/event/">Lihat semua event</a>
                </div>
                <?php if ($recentEvents === []) : ?>
                    <p class="ch-admin-empty">Belum ada event yang tercatat.</p>
                <?php else : ?>
                    <div class="ch-table-wrap">
                        <table class="ch-table">
                            <thead>
                            <tr><th scope="col">Judul event</th><th scope="col">Organisasi</th><th scope="col">Tanggal</th><th scope="col">Status</th><th scope="col"><span class="ch-visually-hidden">Aksi</span></th></tr>
                            </thead>
                            <tbody>
                            <?php foreach ($recentEvents as $event) : ?>
                                <tr class="ch-row-<?= View::escape($statusClass((string) $event['status'])) ?>">
                                    <td><strong><?= View::escape($event['judul']) ?></strong><small><?= View::escape($event['nama_kategori']) ?></small></td>
                                    <td><?= View::escape($event['nama_organisasi']) ?></td>
                                    <td><?= View::escape(date('j', strtotime((string) $event['tanggal'])) . ' ' . ($monthNames[(int) date('n', strtotime((string) $event['tanggal'])) - 1] ?? '') . ' ' . date('Y', strtotime((string) $event['tanggal']))) ?></td>
                                    <td><span class="ch-pill <?= View::escape($statusClass((string) $event['status'])) ?>"><?= View::escape($event['status']) ?></span></td>
                                    <td><a class="ch-btn ch-btn--small" href="/admin/event/edit?id=<?= (int) $event['id_event'] ?>">Kelola</a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <?php if ($upcomingEvents !== []) : ?>
                <section class="ch-panel" aria-labelledby="admin-upcoming-events">
                    <div class="ch-panel-head"><h2 id="admin-upcoming-events">Event Mendatang</h2></div>
                    <ul class="ch-agenda">
                        <?php foreach ($upcomingEvents as $event) : ?>
                            <li>
                                <time datetime="<?= View::escape($event['tanggal']) ?>">
                                    <strong><?= (int) date('j', strtotime((string) $event['tanggal'])) ?></strong>
                                    <span><?= View::escape($monthNames[(int) date('n', strtotime((string) $event['tanggal'])) - 1] ?? '') ?></span>
                                </time>
                                <span><strong><?= View::escape($event['judul']) ?></strong><small><?= View::escape($event['lokasi']) ?>, <?= View::escape($event['nama_organisasi']) ?></small></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endif; ?>
        </div>

        <?php require dirname(__DIR__, 3) . '/app/Views/layouts/admin/footer.php'; ?>
    </main>
</div>
<?php
$pageJS = ['ui.js', 'sidebar.js'];
require dirname(__DIR__, 3) . '/app/Views/layouts/scripts.php';
?>
