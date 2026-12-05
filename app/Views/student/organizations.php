<?php

use CampusHub\Core\View;

$pageTitle = 'Organisasi Kampus | ' . APP_NAME;
$pageCSS = ['dashboard-portals.css'];
require dirname(__DIR__, 3) . '/app/Views/layouts/student/layout-start.php';
$organizations = is_array($organizations ?? null) ? $organizations : [];
?>
<section class="ch-content">
    <header class="ch-page-head">
        <div>
            <h1>Organisasi Kampus</h1>
            <p><?= count($organizations) ?> HMJ, BEM, dan UKM di Politeknik Negeri Bali. Pilih salah satu untuk melihat event dan dokumentasinya.</p>
        </div>
    </header>
    <?php if ($organizations === []) : ?>
        <div class="ch-empty-card"><h3>Belum ada organisasi</h3><p>Organisasi akan tampil setelah ditambahkan oleh admin.</p></div>
    <?php else : ?>
        <ul class="ch-org-grid">
            <?php foreach ($organizations as $org) :
                $initials = mb_strtoupper(mb_substr(preg_replace('/[^\p{L}\p{N} ]/u', '', (string) $org['nama_organisasi']), 0, 2));
                ?>
                <li>
                    <a class="ch-org-card" href="/student/organizations/detail?id=<?= (int) $org['id_organisasi'] ?>">
                        <span class="ch-org-logo">
                            <?php if ($org['logo_url'] !== null) : ?><img src="<?= View::escape($org['logo_url']) ?>" alt="" loading="lazy"><?php else : ?><?= View::escape($initials) ?><?php endif; ?>
                        </span>
                        <span class="ch-org-body">
                            <strong><?= View::escape($org['nama_organisasi']) ?></strong>
                            <small><?= View::escape(mb_strimwidth(trim((string) ($org['deskripsi'] ?? '')), 0, 110, '…', 'UTF-8') ?: 'Belum ada deskripsi.') ?></small>
                        </span>
                        <span class="ch-org-meta"><?= (int) $org['upcoming'] ?> event akan datang</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php require dirname(__DIR__, 3) . '/app/Views/layouts/student/layout-end.php'; ?>
