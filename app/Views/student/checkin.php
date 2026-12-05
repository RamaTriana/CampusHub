<?php

$pageTitle = 'Check-in Event | ' . APP_NAME;
$pageCSS = ['dashboard-portals.css'];
require dirname(__DIR__, 3) . '/app/Views/layouts/student/layout-start.php';
?>
<section class="ch-content ch-admin-page">
    <div class="page-header"><div><h1>Check-in Event</h1><p>Masukkan kode 6 karakter yang ditampilkan panitia di lokasi event. Kode hanya berlaku beberapa menit.</p></div></div>
    <?php if (is_array($flash ?? null)) : ?><div class="alert alert-<?= \CampusHub\Core\View::escape(strtolower((string) ($flash['type'] ?? 'info'))) ?>" role="status"><?= nl2br(\CampusHub\Core\View::escape((string) ($flash['message'] ?? ''))) ?></div><?php endif; ?>
    <form class="ch-checkin-form" method="post" action="/student/checkin">
        <?= \CampusHub\Core\View::csrfField() ?>
        <label for="kode-checkin">Kode check-in</label>
        <input class="form-control ch-checkin-input" id="kode-checkin" name="kode" type="text"
            inputmode="text" autocomplete="one-time-code" autocapitalize="characters" spellcheck="false"
            maxlength="7" minlength="6" pattern="[A-Za-z0-9 ]{6,7}" required
            value="<?= \CampusHub\Core\View::escape($code) ?>" placeholder="contoh: K7M2QX">
        <button class="btn btn-primary" type="submit">Check-in</button>
    </form>
    <p class="ch-checkin-help">Hanya untuk event yang pendaftarannya sudah disetujui. Kode berisi huruf dan angka tanpa 0, O, 1, atau I.</p>
</section>
<?php require dirname(__DIR__, 3) . '/app/Views/layouts/student/layout-end.php'; ?>
