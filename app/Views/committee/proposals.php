<?php

use CampusHub\Core\View;

$pageTitle = 'Proposal Event | ' . APP_NAME;
$pageCSS = ['dashboard-portals.css'];
require dirname(__DIR__, 3) . '/app/Views/layouts/committee/layout-start.php';
$proposals = is_array($proposals ?? null) ? $proposals : [];
$points = is_array($points ?? null) ? $points : [];
$totalPoints = array_sum(array_map(static fn (array $p): float => (float) $p['skkm_panitia'], $points));
$steps = ['Diajukan' => 'Diajukan', 'Publish' => 'Disetujui', 'Berlangsung' => 'Berlangsung', 'Selesai' => 'Selesai'];
$stepIndex = static fn (string $status): int => match ($status) {
    'Draft' => -1, 'Diajukan', 'Ditolak' => 0, 'Publish' => 1, 'Berlangsung' => 2, 'Selesai' => 3, default => -1,
};
?>
<section class="ch-content">
    <header class="ch-page-head">
        <div>
            <h1>Proposal Event</h1>
            <p>Ajukan event organisasimu: gedung, tanggal, tingkat, dan pendanaan. Admin meninjau lalu menyetujui atau mengembalikan dengan catatan.</p>
        </div>
        <a class="ch-btn ch-btn--teal" href="/committee/proposals/form">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>
            Tulis proposal baru
        </a>
    </header>

    <?php if (is_array($flash ?? null)) : ?>
        <div class="ch-toast ch-toast--<?= View::escape(strtolower((string) $flash['type'])) ?>" role="status"><?= nl2br(View::escape((string) $flash['message'])) ?></div>
    <?php endif; ?>

    <div class="ch-proposal-layout">
        <div class="ch-paper-stack">
            <?php if ($proposals === []) : ?>
                <div class="ch-paper ch-paper--empty">
                    <h2>Meja proposal masih kosong</h2>
                    <p>Proposal pertamamu akan muncul di sini lengkap dengan status tinjauannya.</p>
                    <a class="ch-btn ch-btn--teal" href="/committee/proposals/form">Tulis proposal</a>
                </div>
            <?php endif; ?>
            <?php foreach ($proposals as $p) :
                $index = $stepIndex((string) $p['status']);
                $number = sprintf('%s/%03d', date('Y', strtotime((string) ($p['diajukan_pada'] ?? $p['tanggal'])) ?: time()), (int) $p['id_event']);
                ?>
                <article class="ch-paper">
                    <header class="ch-paper-head">
                        <span class="ch-paper-no">No. <?= View::escape($number) ?></span>
                        <span class="ch-stamp <?= View::escape(ch_tone((string) $p['status'])) ?>"><?= View::escape($p['status'] === 'Publish' ? 'Disetujui' : (string) $p['status']) ?></span>
                    </header>
                    <h2><?= View::escape($p['judul']) ?></h2>
                    <dl class="ch-paper-facts">
                        <div><dt>Tanggal</dt><dd><?= View::escape(ch_day((string) $p['tanggal']) . ', ' . ch_date((string) $p['tanggal'])) ?></dd></div>
                        <div><dt>Tempat</dt><dd><?= View::escape((string) $p['tempat']) ?></dd></div>
                        <div><dt>Tingkat</dt><dd><?= View::escape($p['nama_kategori'] . ' ' . $p['tingkat']) ?></dd></div>
                        <div><dt>Dana pusat</dt><dd><?= (int) $p['butuh_dana'] === 1 ? View::escape(ch_rupiah((int) $p['dana_diajukan'])) : 'Tidak perlu' ?></dd></div>
                        <div><dt>SKKM</dt><dd><?= View::escape(ch_points((float) $p['skkm_peserta'])) ?> peserta, <?= View::escape(ch_points((float) $p['skkm_panitia'])) ?> panitia</dd></div>
                    </dl>
                    <?php if ($p['status'] !== 'Draft' && $p['status'] !== 'Dibatalkan') : ?>
                        <ol class="ch-steps" aria-label="Tahap proposal">
                            <?php $i = 0; foreach ($steps as $label) : ?>
                                <li class="<?= View::escape($i < $index ? 'is-done' : ($i === $index ? ($p['status'] === 'Ditolak' ? 'is-rejected' : 'is-current') : '')) ?>"><?= View::escape($i === 0 && $p['status'] === 'Ditolak' ? 'Dikembalikan' : $label) ?></li>
                            <?php $i++; endforeach; ?>
                        </ol>
                    <?php endif; ?>
                    <?php if (!empty($p['catatan_admin'])) : ?>
                        <blockquote class="ch-note"><strong>Catatan admin</strong><?= nl2br(View::escape((string) $p['catatan_admin'])) ?></blockquote>
                    <?php endif; ?>
                    <?php if (in_array($p['status'], ['Draft', 'Ditolak'], true)) : ?>
                        <a class="ch-btn ch-btn--small" href="/committee/proposals/form?id=<?= (int) $p['id_event'] ?>"><?= $p['status'] === 'Ditolak' ? 'Perbaiki dan ajukan lagi' : 'Lanjutkan' ?></a>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>

        <aside class="ch-panel ch-skkm-card" aria-labelledby="skkm-title">
            <h2 id="skkm-title">SKKM kepanitiaan</h2>
            <p>Poin yang kamu kumpulkan dari event yang sudah selesai.</p>
            <strong class="ch-skkm-total"><?= View::escape(ch_points($totalPoints)) ?><small> poin</small></strong>
            <?php if ($points === []) : ?>
                <p class="ch-admin-empty">Belum ada event selesai dengan poin panitia.</p>
            <?php else : ?>
                <ul class="ch-skkm-list">
                    <?php foreach ($points as $row) : ?>
                        <li><span><?= View::escape($row['judul']) ?><small><?= View::escape($row['tingkat'] . ', ' . ch_date((string) $row['tanggal'])) ?></small></span><b>+<?= View::escape(ch_points((float) $row['skkm_panitia'])) ?></b></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </aside>
    </div>
</section>
<?php require dirname(__DIR__, 3) . '/app/Views/layouts/committee/layout-end.php'; ?>
