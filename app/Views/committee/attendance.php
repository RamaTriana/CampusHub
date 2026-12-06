<?php

use CampusHub\Core\View;

$pageTitle = 'Kehadiran | ' . APP_NAME;
$pageCSS = ['dashboard-portals.css'];
require dirname(__DIR__, 3) . '/app/Views/layouts/committee/layout-start.php';
$summaryTotal = ['approved' => 0, 'present' => 0, 'absent' => 0];
foreach ($summary as $eventSummary) {
    foreach ($summaryTotal as $key => $value) {
        $summaryTotal[$key] += (int) $eventSummary[$key];
    }
}
$remaining = max(0, $summaryTotal['approved'] - $summaryTotal['present'] - $summaryTotal['absent']);
$query = http_build_query(array_filter($filters, static fn (string $value): bool => $value !== ''));
?>
<section class="ch-content">
    <header class="ch-page-head">
        <div>
            <h1>Kehadiran</h1>
            <p>Dua cara mencatat kehadiran: mahasiswa memindai QR sesi check-in, atau panitia menandai manual di daftar peserta.</p>
        </div>
        <dl class="ch-att-summary" aria-label="Ringkasan kehadiran">
            <div><dt>Disetujui</dt><dd><?= (int) $summaryTotal['approved'] ?></dd></div>
            <div class="is-present"><dt>Hadir</dt><dd><?= (int) $summaryTotal['present'] ?></dd></div>
            <div class="is-absent"><dt>Tidak hadir</dt><dd><?= (int) $summaryTotal['absent'] ?></dd></div>
            <div><dt>Belum dicatat</dt><dd><?= (int) $remaining ?></dd></div>
        </dl>
    </header>

    <?php if (is_array($flash ?? null)) : ?>
        <div class="ch-toast ch-toast--<?= View::escape(strtolower((string) ($flash['type'] ?? 'info'))) ?>" role="status"><?= nl2br(View::escape((string) ($flash['message'] ?? ''))) ?></div>
    <?php endif; ?>

    <div class="ch-att-layout">
        <section class="ch-panel ch-att-session" aria-labelledby="checkin-heading">
            <div class="ch-panel-head">
                <h2 id="checkin-heading">Sesi check-in QR</h2>
                <span class="ch-chip"><?= (int) $checkinMinutes ?> menit per sesi</span>
            </div>

            <?php if ($checkinSessions === []) : ?>
                <div class="ch-att-idle">
                    <span class="ch-att-idle-icon" aria-hidden="true"><?= ch_icon('scan') ?></span>
                    <p>Belum ada sesi aktif. Buka sesi saat acara dimulai, lalu tampilkan QR di layar ruangan.</p>
                </div>
            <?php endif; ?>

            <?php foreach ($checkinSessions as $session) : ?>
                <article class="ch-att-live" data-expires="<?= View::escape(str_replace(' ', 'T', (string) $session['berlaku_sampai'])) ?>">
                    <p class="ch-att-live-event"><span class="ch-live-dot" aria-hidden="true"></span><?= View::escape($session['judul']) ?></p>
                    <div class="ch-qr-code" data-qr-code="<?= View::escape($session['kode']) ?>" role="img" aria-label="QR check-in untuk kode <?= View::escape($session['kode']) ?>"></div>
                    <strong class="ch-checkin-code" data-checkin-code="<?= View::escape($session['kode']) ?>"><?= View::escape($session['kode']) ?></strong>
                    <p class="ch-att-timer">Sisa waktu <b data-countdown>--:--</b> (sampai <?= View::escape(substr((string) $session['berlaku_sampai'], 11, 5)) ?>)</p>
                    <div class="ch-att-live-actions">
                        <button class="ch-btn ch-btn--small" type="button" data-fullscreen>Tampilkan layar penuh</button>
                        <form method="post" action="/committee/checkin/close" data-confirm="Tutup sesi check-in ini?">
                            <?= View::csrfField() ?>
                            <input type="hidden" name="id_event" value="<?= (int) $session['id_event'] ?>">
                            <button class="ch-btn ch-btn--small ch-btn--reject" type="submit">Tutup sesi</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>

            <form class="ch-att-open" method="post" action="/committee/checkin/open">
                <?= View::csrfField() ?>
                <label class="ch-field">Buka sesi untuk event
                    <select name="id_event" required>
                        <option value="">Pilih event</option>
                        <?php foreach ($events as $event) : ?>
                            <option value="<?= (int) $event['id_event'] ?>" <?= (string) $event['id_event'] === $filters['event'] ? 'selected' : '' ?>><?= View::escape($event['judul']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button class="ch-btn ch-btn--teal" type="submit"><?= ch_icon('scan') ?> Buka sesi check-in</button>
            </form>
            <p class="ch-panel-sub">Mahasiswa memindai QR dari menu Check-in di CampusHub atau kamera HP. Kode 6 huruf di bawah QR bisa diketik manual.</p>
        </section>

        <section class="ch-panel ch-att-list" aria-labelledby="manual-heading">
            <div class="ch-panel-head">
                <h2 id="manual-heading">Presensi manual</h2>
                <span class="ch-panel-sub"><?= (int) $total ?> peserta</span>
            </div>
            <form class="ch-att-filters" method="get">
                <input type="search" name="q" value="<?= View::escape($filters['q']) ?>" placeholder="Cari nama atau NIM" aria-label="Cari peserta">
                <select name="event" aria-label="Event">
                    <option value="">Semua event</option>
                    <?php foreach ($events as $event) : ?>
                        <option value="<?= (int) $event['id_event'] ?>" <?= (string) $event['id_event'] === $filters['event'] ? 'selected' : '' ?>><?= View::escape($event['judul']) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="status" aria-label="Status">
                    <option value="">Semua status</option>
                    <?php foreach ([ATTENDANCE_PRESENT, ATTENDANCE_ABSENT, 'Belum diperiksa'] as $status) : ?>
                        <option value="<?= View::escape($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= View::escape($status) ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="ch-btn ch-btn--small" type="submit">Terapkan</button>
            </form>

            <?php if ($items === []) : ?>
                <p class="ch-admin-empty">Belum ada pendaftaran disetujui yang cocok dengan filter.</p>
            <?php else : ?>
                <ul class="ch-att-people">
                    <?php foreach ($items as $item) :
                        $state = $item['status_hadir'] === ATTENDANCE_PRESENT ? 'is-present' : ($item['status_hadir'] === ATTENDANCE_ABSENT ? 'is-absent' : '');
                        $initials = mb_strtoupper(mb_substr((string) $item['nama'], 0, 1) . mb_substr((string) strrchr(' ' . $item['nama'], ' '), 1, 1));
                        ?>
                        <li class="ch-att-person <?= View::escape($state) ?>">
                            <span class="ch-att-avatar" aria-hidden="true"><?= View::escape($initials) ?></span>
                            <span class="ch-att-who">
                                <strong><?= View::escape($item['nama']) ?></strong>
                                <small><?= View::escape(($item['nim'] ?: $item['email']) . ' · ' . $item['judul']) ?></small>
                                <?php if (!empty($item['waktu_checkin'])) : ?><small class="ch-att-time">Tercatat <?= View::escape(substr((string) $item['waktu_checkin'], 11, 5)) ?> WITA</small><?php endif; ?>
                            </span>
                            <form class="ch-att-toggle" method="post" action="/committee/attendance/update" data-auto-submit>
                                <?= View::csrfField() ?>
                                <input type="hidden" name="id_pendaftaran" value="<?= (int) $item['id_pendaftaran'] ?>">
                                <fieldset>
                                    <legend class="ch-visually-hidden">Kehadiran <?= View::escape($item['nama']) ?></legend>
                                    <label class="is-yes"><input type="radio" name="status" value="<?= View::escape(ATTENDANCE_PRESENT) ?>" <?= $item['status_hadir'] === ATTENDANCE_PRESENT ? 'checked' : '' ?>><span>Hadir</span></label>
                                    <label class="is-no"><input type="radio" name="status" value="<?= View::escape(ATTENDANCE_ABSENT) ?>" <?= $item['status_hadir'] === ATTENDANCE_ABSENT ? 'checked' : '' ?>><span>Tidak</span></label>
                                </fieldset>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <?php if ($pages > 1) : ?>
                <nav class="ch-admin-pagination" aria-label="Halaman kehadiran">
                    <?php if ($page > 1) : ?><a class="ch-btn ch-btn--small" href="?<?= View::escape($query) ?>&amp;page=<?= (int) $page - 1 ?>">Sebelumnya</a><?php endif; ?>
                    <span>Halaman <?= (int) $page ?> dari <?= (int) $pages ?></span>
                    <?php if ($page < $pages) : ?><a class="ch-btn ch-btn--small" href="?<?= View::escape($query) ?>&amp;page=<?= (int) $page + 1 ?>">Berikutnya</a><?php endif; ?>
                </nav>
            <?php endif; ?>
        </section>
    </div>
</section>
<?php $extraJS = ['../vendor/qrcode/qrcode.js', 'checkin-qr.js'];
require dirname(__DIR__, 3) . '/app/Views/layouts/committee/layout-end.php'; ?>
