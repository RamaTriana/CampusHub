<?php

use CampusHub\Core\View;

$pageTitle = 'Proposal Event | ' . APP_NAME;
$pageCSS = ['dashboard-portals.css'];
$activeAdminSection = 'proposals';
require dirname(__DIR__, 4) . '/app/Views/layouts/admin/layout-start.php';
$board = is_array($board ?? null) ? $board : ['Diajukan' => [], 'Disetujui' => [], 'Ditolak' => []];
$schedule = is_array($schedule ?? null) ? $schedule : ['from' => date('Y-m-d'), 'days' => 14, 'venues' => [], 'bookings' => []];
$columns = [
    'Diajukan' => ['Menunggu keputusan', 'Proposal yang perlu kamu tinjau.'],
    'Disetujui' => ['Disetujui', 'Sudah terbit atau berjalan.'],
    'Ditolak' => ['Dikembalikan', 'Menunggu perbaikan dari panitia.'],
];
$start = new DateTimeImmutable((string) $schedule['from']);
?>
<section class="ch-content">
    <header class="ch-page-head">
        <div>
            <h1>Meja Proposal</h1>
            <p>Tinjau proposal panitia: gedung, tanggal, tingkat, dan pengajuan dana. Setujui agar event terbit, atau kembalikan dengan catatan.</p>
        </div>
        <a class="ch-btn ch-btn--outline" href="/admin/skkm">Aturan poin SKKM</a>
    </header>

    <?php if (is_array($flash ?? null)) : ?>
        <div class="ch-toast ch-toast--<?= View::escape(strtolower((string) $flash['type'])) ?>" role="status"><?= nl2br(View::escape((string) $flash['message'])) ?></div>
    <?php endif; ?>

    <div class="ch-kanban">
        <?php foreach ($columns as $key => [$title, $hint]) : ?>
            <section class="ch-kanban-col ch-kanban-col--<?= View::escape(strtolower($key)) ?>" aria-labelledby="col-<?= View::escape(strtolower($key)) ?>">
                <header>
                    <h2 id="col-<?= View::escape(strtolower($key)) ?>"><?= View::escape($title) ?></h2>
                    <span class="ch-count"><?= count($board[$key]) ?></span>
                </header>
                <p><?= View::escape($hint) ?></p>
                <?php if ($board[$key] === []) : ?>
                    <div class="ch-kanban-empty">Kosong</div>
                <?php endif; ?>
                <?php foreach ($board[$key] as $p) : ?>
                    <a class="ch-kanban-card" href="/admin/proposals/detail?id=<?= (int) $p['id_event'] ?>">
                        <span class="ch-kanban-org"><?= View::escape($p['nama_organisasi']) ?></span>
                        <strong><?= View::escape($p['judul']) ?></strong>
                        <span class="ch-kanban-meta">
                            <span><?= View::escape(ch_day((string) $p['tanggal']) . ', ' . ch_date((string) $p['tanggal'])) ?></span>
                            <span><?= View::escape((string) $p['tempat']) ?></span>
                        </span>
                        <span class="ch-kanban-tags">
                            <span class="ch-tag"><?= View::escape($p['tingkat']) ?></span>
                            <?php if ((int) $p['butuh_dana'] === 1) : ?><span class="ch-tag ch-tag--money"><?= View::escape(ch_rupiah((int) $p['dana_diajukan'])) ?></span><?php endif; ?>
                        </span>
                        <?php if ($key !== 'Diajukan') : ?><span class="ch-stamp ch-stamp--mini <?= View::escape(ch_tone($key)) ?>"><?= View::escape($key) ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>

    <section class="ch-panel ch-venue-panel" aria-labelledby="venue-title">
        <div class="ch-panel-head">
            <div>
                <h2 id="venue-title">Jadwal Gedung, 14 hari ke depan</h2>
                <p class="ch-panel-sub">Kotak bergaris berarti masih proposal; kotak penuh sudah disetujui. Dua kotak di satu sel berarti bentrok.</p>
            </div>
        </div>
        <?php if ($schedule['venues'] === []) : ?>
            <p class="ch-admin-empty">Belum ada data gedung. Jalankan seeder data contoh atau tambahkan gedung.</p>
        <?php else : ?>
            <div class="ch-venue-scroll">
                <table class="ch-venue-grid">
                    <thead>
                    <tr>
                        <th scope="col">Gedung</th>
                        <?php for ($d = 0; $d < (int) $schedule['days']; $d++) : $day = $start->modify("+{$d} days"); ?>
                            <th scope="col" class="<?= in_array((int) $day->format('w'), [0, 6], true) ? 'is-weekend' : '' ?>"><span><?= View::escape(ch_day($day->format('Y-m-d'))) ?></span><?= (int) $day->format('j') ?></th>
                        <?php endfor; ?>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($schedule['venues'] as $venue) : ?>
                        <tr>
                            <th scope="row"><?= View::escape($venue['nama_gedung']) ?><small><?= (int) $venue['kapasitas'] ?> orang</small></th>
                            <?php for ($d = 0; $d < (int) $schedule['days']; $d++) :
                                $date = $start->modify("+{$d} days")->format('Y-m-d');
                                $items = $schedule['bookings'][(int) $venue['id_gedung']][$date] ?? [];
                                ?>
                                <td class="<?= count($items) > 1 ? 'is-clash' : '' ?>">
                                    <?php foreach ($items as $item) : ?>
                                        <a class="ch-booking <?= $item['status'] === 'Diajukan' ? 'is-pending' : '' ?>" href="/admin/proposals/detail?id=<?= (int) $item['id_event'] ?>" title="<?= View::escape($item['judul'] . ' (' . $item['nama_organisasi'] . ')') ?>">
                                            <?= View::escape(mb_strimwidth((string) $item['judul'], 0, 18, '…', 'UTF-8')) ?>
                                        </a>
                                    <?php endforeach; ?>
                                </td>
                            <?php endfor; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</section>
<?php require dirname(__DIR__, 4) . '/app/Views/layouts/admin/layout-end.php'; ?>
