<?php

use CampusHub\Core\View;

$p = is_array($proposal ?? null) ? $proposal : [];
$pageTitle = 'Tinjau Proposal | ' . APP_NAME;
$pageCSS = ['dashboard-portals.css'];
$activeAdminSection = 'proposals';
require dirname(__DIR__, 4) . '/app/Views/layouts/admin/layout-start.php';
$pending = ($p['status'] ?? '') === 'Diajukan';
$number = sprintf('%s/%03d', date('Y', strtotime((string) ($p['diajukan_pada'] ?? 'now')) ?: time()), (int) ($p['id_event'] ?? 0));
?>
<section class="ch-content">
    <a class="ch-link" href="/admin/proposals">Kembali ke meja proposal</a>
    <?php if (is_array($flash ?? null)) : ?>
        <div class="ch-toast ch-toast--<?= View::escape(strtolower((string) $flash['type'])) ?>" role="alert"><?= nl2br(View::escape((string) $flash['message'])) ?></div>
    <?php endif; ?>

    <div class="ch-review">
        <article class="ch-paper ch-paper--doc">
            <header class="ch-paper-head">
                <span class="ch-paper-no">Proposal No. <?= View::escape($number) ?> &middot; diajukan <?= View::escape(ch_date(substr((string) $p['diajukan_pada'], 0, 10), true)) ?></span>
                <span class="ch-stamp <?= View::escape(ch_tone((string) $p['status'])) ?>"><?= View::escape($p['status'] === 'Publish' ? 'Disetujui' : (string) $p['status']) ?></span>
            </header>
            <p class="ch-paper-org"><?= View::escape($p['nama_organisasi']) ?></p>
            <h1><?= View::escape($p['judul']) ?></h1>
            <dl class="ch-paper-facts ch-paper-facts--grid">
                <div><dt>Tanggal</dt><dd><?= View::escape(ch_day((string) $p['tanggal']) . ', ' . ch_date((string) $p['tanggal'], true)) ?></dd></div>
                <div><dt>Waktu</dt><dd><?= View::escape(substr((string) $p['jam'], 0, 5) . ($p['jam_selesai'] ? '–' . substr((string) $p['jam_selesai'], 0, 5) : '') . ' WITA') ?></dd></div>
                <div><dt>Tempat</dt><dd><?= View::escape((string) ($p['nama_gedung'] ?? $p['lokasi'])) ?><?= $p['kapasitas'] ? ' (' . (int) $p['kapasitas'] . ' orang)' : '' ?></dd></div>
                <div><dt>Kuota</dt><dd><?= (int) $p['kuota'] ?> peserta</dd></div>
                <div><dt>Kategori</dt><dd><?= View::escape($p['nama_kategori'] . ', tingkat ' . $p['tingkat']) ?></dd></div>
                <div><dt>Pendanaan pusat</dt><dd><?= (int) $p['butuh_dana'] === 1 ? View::escape(ch_rupiah((int) $p['dana_diajukan'])) : 'Tidak mengajukan' ?></dd></div>
                <div><dt>Penanggung jawab</dt><dd><?= View::escape($p['nama_panitia'] . ' (' . $p['email_panitia'] . ')') ?></dd></div>
            </dl>
            <h2>Deskripsi untuk peserta</h2>
            <p><?= nl2br(View::escape((string) $p['deskripsi'])) ?></p>
            <h2>Isi proposal</h2>
            <div class="ch-paper-body"><?= nl2br(View::escape((string) ($p['proposal'] ?? ''))) ?></div>
        </article>

        <aside class="ch-review-side">
            <?php if (is_array($p['conflict'] ?? null)) : ?>
                <div class="ch-toast ch-toast--danger" role="alert"><strong>Bentrok gedung.</strong> <?= View::escape($p['conflict']['judul'] . ' (' . $p['conflict']['nama_organisasi'] . ')') ?> juga memakai gedung ini di tanggal yang sama.</div>
            <?php endif; ?>
            <?php if ($pending) : ?>
                <form class="ch-panel ch-decision" method="post" action="/admin/proposals/decide">
                    <?= View::csrfField() ?>
                    <input type="hidden" name="id_event" value="<?= (int) $p['id_event'] ?>">
                    <h2>Keputusan</h2>
                    <p class="ch-panel-sub">Poin diisi otomatis dari aturan SKKM. Ubah bila perlu.</p>
                    <div class="ch-field--pair">
                        <label>SKKM peserta<input type="text" inputmode="decimal" name="skkm_peserta" value="<?= View::escape(ch_points((float) $p['skkm_peserta'])) ?>"></label>
                        <label>SKKM panitia<input type="text" inputmode="decimal" name="skkm_panitia" value="<?= View::escape(ch_points((float) $p['skkm_panitia'])) ?>"></label>
                    </div>
                    <label class="ch-field">Catatan untuk panitia
                        <textarea name="catatan_admin" rows="4" maxlength="500" placeholder="Wajib diisi bila dikembalikan. Contoh: Auditorium dipakai wisuda, mohon pindah ke GSG."></textarea>
                    </label>
                    <div class="ch-decision-actions">
                        <button class="ch-btn ch-btn--reject" type="submit" name="keputusan" value="tolak">Kembalikan</button>
                        <button class="ch-btn ch-btn--teal" type="submit" name="keputusan" value="setujui">Setujui dan terbitkan</button>
                    </div>
                </form>
            <?php else : ?>
                <div class="ch-panel">
                    <h2>Sudah diputuskan</h2>
                    <p>Status saat ini: <strong><?= View::escape((string) $p['status']) ?></strong>.</p>
                    <?php if (!empty($p['catatan_admin'])) : ?><blockquote class="ch-note"><strong>Catatan</strong><?= nl2br(View::escape((string) $p['catatan_admin'])) ?></blockquote><?php endif; ?>
                    <p>SKKM: <?= View::escape(ch_points((float) $p['skkm_peserta'])) ?> peserta, <?= View::escape(ch_points((float) $p['skkm_panitia'])) ?> panitia.</p>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</section>
<?php require dirname(__DIR__, 4) . '/app/Views/layouts/admin/layout-end.php'; ?>
