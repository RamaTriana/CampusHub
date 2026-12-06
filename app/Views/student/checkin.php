<?php

use CampusHub\Core\View;

$pageTitle = 'Check-in Event | ' . APP_NAME;
$pageCSS = ['dashboard-portals.css'];
require dirname(__DIR__, 3) . '/app/Views/layouts/student/layout-start.php';
?>
<section class="ch-content">
    <header class="ch-page-head">
        <div>
            <h1>Check-in Event</h1>
            <p>Pindai QR yang ditampilkan panitia, atau ketik kode 6 karakter di bawahnya. Hanya untuk event yang pendaftarannya sudah disetujui.</p>
        </div>
    </header>
    <?php if (is_array($flash ?? null)) : ?>
        <div class="ch-toast ch-toast--<?= View::escape(strtolower((string) ($flash['type'] ?? 'info'))) ?>" role="status"><?= nl2br(View::escape((string) ($flash['message'] ?? ''))) ?></div>
    <?php endif; ?>

    <div class="ch-scan-layout">
        <section class="ch-panel ch-scanner" data-scanner aria-labelledby="scan-title">
            <h2 id="scan-title">Pindai QR</h2>
            <div class="ch-scanner-view">
                <video playsinline muted aria-label="Pratinjau kamera"></video>
                <span class="ch-scanner-frame" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
                <span class="ch-scanner-placeholder" aria-hidden="true"><?= ch_icon('camera') ?></span>
            </div>
            <p class="ch-scanner-status" data-scan-status aria-live="polite">Kamera belum aktif.</p>
            <div class="ch-scanner-actions">
                <button class="ch-btn ch-btn--teal" type="button" data-scan-start><?= ch_icon('camera') ?> Nyalakan kamera</button>
                <button class="ch-btn ch-btn--small" type="button" data-scan-stop>Hentikan</button>
            </div>
        </section>

        <section class="ch-panel ch-code-entry" aria-labelledby="code-title">
            <h2 id="code-title">Atau ketik kode</h2>
            <form id="checkin-form" method="post" action="/student/checkin">
                <?= View::csrfField() ?>
                <label class="ch-visually-hidden" for="kode-checkin">Kode check-in</label>
                <input class="ch-checkin-input" id="kode-checkin" name="kode" type="text"
                    inputmode="text" autocomplete="one-time-code" autocapitalize="characters" spellcheck="false"
                    maxlength="7" minlength="6" pattern="[A-Za-z0-9 ]{6,7}" required
                    value="<?= View::escape($code) ?>" placeholder="K7M2QX">
                <button class="ch-btn ch-btn--teal" type="submit">Catat kehadiran</button>
            </form>
            <p class="ch-panel-sub">Kode berisi huruf dan angka tanpa 0, O, 1, atau I. Berlaku beberapa menit saja. Salah 5 kali dalam 10 menit akan dikunci sementara.</p>
        </section>
    </div>
</section>
<?php $extraJS = ['qr-scanner.js'];
require dirname(__DIR__, 3) . '/app/Views/layouts/student/layout-end.php'; ?>
