<?php

use CampusHub\Core\View;

$pageTitle = 'Tiket Saya | ' . APP_NAME;
$pageCSS = ['dashboard-portals.css'];
require dirname(__DIR__, 3) . '/app/Views/layouts/student/layout-start.php';
$items = is_array($items ?? null) ? $items : [];
?>
<section class="ch-content">
    <header class="ch-page-head">
        <div>
            <h1>Tiket Saya</h1>
            <p><?= (int) $total ?> pendaftaran. Setiap pendaftaran adalah tiket: cap di sisi kanan menunjukkan statusnya.</p>
        </div>
        <a class="ch-btn ch-btn--teal" href="/student/events">Cari event</a>
    </header>
    <?php if (is_array($flash ?? null)) : ?>
        <div class="ch-toast ch-toast--<?= View::escape(strtolower((string) ($flash['type'] ?? 'info'))) ?>" role="status"><?= nl2br(View::escape((string) ($flash['message'] ?? ''))) ?></div>
    <?php endif; ?>

    <?php if ($items === []) : ?>
        <div class="ch-empty-card"><h3>Belum ada tiket</h3><p>Daftar ke event yang sedang dibuka dan tiketmu muncul di sini.</p></div>
    <?php else : ?>
        <ul class="ch-tickets">
            <?php foreach ($items as $item) :
                $canCancel = in_array($item['status'], [STATUS_PENDING, STATUS_APPROVED], true) && $item['event_status'] === 'Publish' && $item['tanggal'] >= date('Y-m-d');
                $ts = strtotime((string) $item['tanggal']) ?: time();
                ?>
                <li class="ch-ticket <?= View::escape(ch_tone((string) $item['status'])) ?>">
                    <div class="ch-ticket-main">
                        <span class="ch-ticket-kicker"><?= View::escape($item['nama_kategori'] . ' · ' . $item['nama_organisasi']) ?></span>
                        <h2><a href="/student/events/detail?id=<?= (int) $item['id_event'] ?>"><?= View::escape($item['judul']) ?></a></h2>
                        <dl>
                            <div><dt>Tempat</dt><dd><?= View::escape((string) $item['lokasi']) ?></dd></div>
                            <div><dt>Jam</dt><dd><?= View::escape(substr((string) $item['jam'], 0, 5)) ?> WITA</dd></div>
                            <div><dt>No. tiket</dt><dd>CH-<?= str_pad((string) (int) $item['id_pendaftaran'], 6, '0', STR_PAD_LEFT) ?></dd></div>
                        </dl>
                        <div class="ch-ticket-actions">
                            <?php if ($canCancel) : ?>
                                <form method="post" action="/student/registration/cancel" data-confirm="Batalkan pendaftaran event ini?">
                                    <?= View::csrfField() ?><input type="hidden" name="id_pendaftaran" value="<?= (int) $item['id_pendaftaran'] ?>">
                                    <button class="ch-btn ch-btn--small ch-btn--reject" type="submit">Batalkan</button>
                                </form>
                            <?php elseif (in_array($item['status'], [STATUS_PENDING, STATUS_APPROVED], true)) : ?>
                                <span class="ch-muted">Pembatalan ditutup</span>
                            <?php endif; ?>
                            <?php if ($item['status'] === STATUS_APPROVED && in_array($item['event_status'], ['Publish', 'Berlangsung'], true)) : ?>
                                <a class="ch-btn ch-btn--small" href="/student/checkin">Check-in</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="ch-ticket-stub" aria-label="Tanggal event">
                        <span class="ch-ticket-month"><?= View::escape(strtoupper(substr(ch_date((string) $item['tanggal']), strpos(ch_date((string) $item['tanggal']), ' ') + 1, 3))) ?></span>
                        <strong><?= (int) date('j', $ts) ?></strong>
                        <span><?= View::escape(ch_day((string) $item['tanggal']) . ' ' . date('Y', $ts)) ?></span>
                        <span class="ch-stamp <?= View::escape(ch_tone((string) $item['status'])) ?>"><?= View::escape((string) $item['status']) ?></span>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if ($pages > 1) : ?>
        <nav class="ch-admin-pagination" aria-label="Halaman tiket">
            <?php if ($page > 1) : ?><a class="ch-btn ch-btn--small" href="?page=<?= (int) $page - 1 ?>">Sebelumnya</a><?php endif; ?>
            <span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?></span>
            <?php if ($page < $pages) : ?><a class="ch-btn ch-btn--small" href="?page=<?= (int) $page + 1 ?>">Berikutnya</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
<?php require dirname(__DIR__, 3) . '/app/Views/layouts/student/layout-end.php'; ?>
