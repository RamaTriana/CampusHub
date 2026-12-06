<?php

use CampusHub\Core\View;

$pageTitle = 'Sertifikat Saya | ' . APP_NAME;
$pageCSS = ['dashboard-portals.css'];
require dirname(__DIR__, 3) . '/app/Views/layouts/student/layout-start.php';
$items = is_array($items ?? null) ? $items : [];
$issued = array_filter($items, static fn (array $i): bool => ($i['certificate_status'] ?? '') === 'Terbit');
$totalPoints = array_sum(array_map(static fn (array $i): float => (float) $i['skkm_points'], $issued));
?>
<section class="ch-content">
    <header class="ch-page-head">
        <div>
            <h1>Lemari Piagam</h1>
            <p>Sertifikat dari event yang kamu ikuti, lengkap dengan poin SKKM dan kode verifikasi yang bisa dicek siapa saja.</p>
        </div>
        <div class="ch-skkm-badge" aria-label="Total poin SKKM">
            <small>Total SKKM di halaman ini</small>
            <strong><?= View::escape(ch_points($totalPoints)) ?></strong>
        </div>
    </header>

    <?php if ($items === []) : ?>
        <div class="ch-empty-card"><h3>Belum ada sertifikat</h3><p>Ikuti event dan lakukan check-in. Sertifikat terbit setelah panitia menerbitkannya.</p></div>
    <?php else : ?>
        <ul class="ch-plaques">
            <?php foreach ($items as $item) :
                $filename = basename((string) ($item['file_sertifikat'] ?? ''));
                $safePdf = $filename !== ''
                    && preg_match('/\A[a-zA-Z0-9._-]+\.pdf\z/i', $filename) === 1
                    && is_file(dirname(__DIR__, 3) . '/assets/uploads/sertifikat/' . $filename);
                $state = (string) ($item['certificate_status'] ?? '');
                $isIssued = $state === 'Terbit' && $safePdf;
                ?>
                <li class="ch-plaque<?= $isIssued ? ' is-issued' : '' ?>">
                    <div class="ch-plaque-frame">
                        <span class="ch-plaque-kicker">Sertifikat</span>
                        <h2><?= View::escape($item['judul']) ?></h2>
                        <p><?= View::escape(ch_date((string) $item['tanggal'], true)) ?></p>
                        <?php if ($isIssued) : ?>
                            <span class="ch-plaque-seal" aria-label="Poin SKKM"><b><?= View::escape(ch_points((float) $item['skkm_points'])) ?></b>SKKM</span>
                        <?php endif; ?>
                    </div>
                    <div class="ch-plaque-foot">
                        <?php if ($isIssued) : ?>
                            <a class="ch-btn ch-btn--small ch-btn--navy" href="/certificates/download?id=<?= (int) $item['id_sertifikat'] ?>">Unduh PDF</a>
                            <?php if (!empty($item['kode_verifikasi'])) : ?>
                                <a class="ch-code" href="/verify?kode=<?= View::escape($item['kode_verifikasi']) ?>" title="Cek keaslian"><?= View::escape($item['kode_verifikasi']) ?></a>
                            <?php endif; ?>
                        <?php elseif ($state === 'Dicabut') : ?>
                            <span class="ch-stamp ch-stamp--mini is-danger">Dicabut</span>
                        <?php else : ?>
                            <span class="ch-muted"><?= ($item['status_hadir'] ?? '') === ATTENDANCE_PRESENT ? 'Menunggu panitia menerbitkan' : 'Menunggu kehadiran' ?></span>
                        <?php endif; ?>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if ($pages > 1) : ?>
        <nav class="ch-admin-pagination" aria-label="Halaman sertifikat saya">
            <?php if ($page > 1) : ?><a class="ch-btn ch-btn--small" href="?page=<?= (int) $page - 1 ?>">Sebelumnya</a><?php endif; ?>
            <span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?></span>
            <?php if ($page < $pages) : ?><a class="ch-btn ch-btn--small" href="?page=<?= (int) $page + 1 ?>">Berikutnya</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
<?php require dirname(__DIR__, 3) . '/app/Views/layouts/student/layout-end.php'; ?>
