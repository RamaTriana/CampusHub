<?php

use CampusHub\Core\View;

$proposal = is_array($proposal ?? null) ? $proposal : null;
$old = is_array($old ?? null) ? $old : [];
$categories = is_array($categories ?? null) ? $categories : [];
$venues = is_array($venues ?? null) ? $venues : [];
$pageTitle = ($proposal ? 'Perbaiki Proposal' : 'Proposal Baru') . ' | ' . APP_NAME;
$pageCSS = ['dashboard-portals.css'];
require dirname(__DIR__, 3) . '/app/Views/layouts/committee/layout-start.php';
$v = static function (string $key, string $default = '') use ($old, $proposal): string {
    $value = $old[$key] ?? ($proposal[$key] ?? $default);
    return is_scalar($value) ? (string) $value : $default;
};
$minDate = (new DateTimeImmutable('+3 days'))->format('Y-m-d');
?>
<section class="ch-content">
    <header class="ch-page-head">
        <div>
            <a class="ch-link" href="/committee/proposals">Kembali ke proposal</a>
            <h1><?= $proposal ? 'Perbaiki proposal' : 'Proposal event baru' ?></h1>
            <p>Isi seperti proposal kegiatan biasa. Admin akan mengecek gedung, tanggal, dan pengajuan dana sebelum event terbit.</p>
        </div>
    </header>

    <?php if (is_array($flash ?? null)) : ?>
        <div class="ch-toast ch-toast--<?= View::escape(strtolower((string) $flash['type'])) ?>" role="alert"><?= nl2br(View::escape((string) $flash['message'])) ?></div>
    <?php endif; ?>
    <?php if (!($hasOrganization ?? false)) : ?>
        <div class="ch-toast ch-toast--warning" role="status">Akunmu belum terhubung ke organisasi. Proposal baru bisa dikirim setelah admin menghubungkannya.</div>
    <?php endif; ?>
    <?php if ($proposal && !empty($proposal['catatan_admin'])) : ?>
        <blockquote class="ch-note"><strong>Catatan admin sebelumnya</strong><?= nl2br(View::escape((string) $proposal['catatan_admin'])) ?></blockquote>
    <?php endif; ?>

    <form class="ch-proposal-form" method="post" action="/committee/proposals/save" enctype="multipart/form-data">
        <?= View::csrfField() ?>
        <?php if ($proposal) : ?><input type="hidden" name="id_event" value="<?= (int) $proposal['id_event'] ?>"><?php endif; ?>

        <fieldset class="ch-form-section">
            <legend><span>1</span> Tentang event</legend>
            <label class="ch-field ch-field--wide">Judul event
                <input type="text" name="judul" required minlength="5" maxlength="150" value="<?= View::escape($v('judul')) ?>" placeholder="Contoh: Seminar Nasional Keamanan Siber 2026">
            </label>
            <label class="ch-field">Kategori
                <select name="id_kategori" required>
                    <option value="">Pilih kategori</option>
                    <?php foreach ($categories as $c) : ?>
                        <option value="<?= (int) $c['id_kategori'] ?>" <?= $v('id_kategori') === (string) $c['id_kategori'] ? 'selected' : '' ?>><?= View::escape($c['nama_kategori']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="ch-field">Tingkat
                <select name="tingkat" required>
                    <?php foreach (EVENT_LEVELS as $level) : ?>
                        <option value="<?= View::escape($level) ?>" <?= $v('tingkat', 'Kampus') === $level ? 'selected' : '' ?>><?= View::escape($level) ?></option>
                    <?php endforeach; ?>
                </select>
                <small>Menentukan poin SKKM sesuai aturan kampus.</small>
            </label>
            <label class="ch-field ch-field--wide">Deskripsi untuk peserta
                <textarea name="deskripsi" rows="4" required minlength="20"><?= View::escape($v('deskripsi')) ?></textarea>
            </label>
            <label class="ch-field">Kuota peserta
                <input type="number" name="kuota" min="1" max="5000" required value="<?= View::escape($v('kuota', '100')) ?>">
            </label>
            <label class="ch-field">Poster (opsional)
                <input type="file" name="poster" accept=".jpg,.jpeg,.png,image/jpeg,image/png">
                <small>JPG atau PNG, maksimal 2 MB.</small>
            </label>
        </fieldset>

        <fieldset class="ch-form-section">
            <legend><span>2</span> Tempat dan waktu</legend>
            <label class="ch-field">Gedung kampus
                <select name="id_gedung">
                    <option value="">Bukan gedung kampus</option>
                    <?php foreach ($venues as $g) : ?>
                        <option value="<?= (int) $g['id_gedung'] ?>" <?= $v('id_gedung') === (string) $g['id_gedung'] ? 'selected' : '' ?>><?= View::escape($g['nama_gedung'] . ' (' . (int) $g['kapasitas'] . ' orang)') ?></option>
                    <?php endforeach; ?>
                </select>
                <small>Bentrok jadwal gedung dicek otomatis.</small>
            </label>
            <label class="ch-field">Lokasi lain
                <input type="text" name="lokasi" maxlength="150" value="<?= View::escape($proposal && !$proposal['id_gedung'] ? $v('lokasi') : (string) ($old['lokasi'] ?? '')) ?>" placeholder="Isi jika di luar gedung kampus / online">
            </label>
            <label class="ch-field">Tanggal
                <input type="date" name="tanggal" required min="<?= View::escape($minDate) ?>" value="<?= View::escape($v('tanggal')) ?>">
                <small>Paling cepat 3 hari dari hari ini.</small>
            </label>
            <div class="ch-field ch-field--pair">
                <label>Mulai<input type="time" name="jam" required value="<?= View::escape(substr($v('jam', '08:00'), 0, 5)) ?>"></label>
                <label>Selesai<input type="time" name="jam_selesai" value="<?= View::escape(substr($v('jam_selesai'), 0, 5)) ?>"></label>
            </div>
        </fieldset>

        <fieldset class="ch-form-section">
            <legend><span>3</span> Pendanaan</legend>
            <label class="ch-switch">
                <input type="checkbox" name="butuh_dana" value="1" <?= $v('butuh_dana') === '1' ? 'checked' : '' ?> data-toggle-target="dana-field">
                <span>Butuh pendanaan dari kampus (gedung pusat PNB)</span>
            </label>
            <label class="ch-field" id="dana-field">Dana yang diajukan (Rupiah)
                <input type="text" name="dana_diajukan" inputmode="numeric" value="<?= View::escape($v('dana_diajukan') !== '0' ? $v('dana_diajukan') : '') ?>" placeholder="Contoh: 2500000">
            </label>
        </fieldset>

        <fieldset class="ch-form-section">
            <legend><span>4</span> Isi proposal</legend>
            <label class="ch-field ch-field--wide">Latar belakang, tujuan, sasaran, dan susunan acara
                <textarea name="proposal" rows="9" required minlength="50" placeholder="Latar belakang:&#10;Tujuan:&#10;Sasaran peserta:&#10;Susunan acara:&#10;08.00 Registrasi&#10;09.00 Pembukaan"><?= View::escape($v('proposal')) ?></textarea>
            </label>
        </fieldset>

        <div class="ch-form-actions">
            <a class="ch-btn ch-btn--outline" href="/committee/proposals">Batal</a>
            <button class="ch-btn ch-btn--teal" type="submit">Kirim ke admin</button>
        </div>
    </form>
</section>
<?php require dirname(__DIR__, 3) . '/app/Views/layouts/committee/layout-end.php'; ?>
