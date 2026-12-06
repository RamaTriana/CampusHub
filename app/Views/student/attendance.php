<?php

use CampusHub\Core\View;

$pageTitle = 'Riwayat Kehadiran | ' . APP_NAME;
$pageCSS = ['dashboard-portals.css'];
require dirname(__DIR__, 3) . '/app/Views/layouts/student/layout-start.php';
$history = is_array($history ?? null) ? $history : [];
$present = count(array_filter($history, static fn (array $h): bool => $h['status_hadir'] === ATTENDANCE_PRESENT));
$rate = $history === [] ? 0 : (int) round($present / count($history) * 100);
$months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$fmt = static function (string $date) use ($months): string {
    $ts = strtotime($date);
    return $ts === false ? $date : date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
};
?>
<section class="ch-content">
    <header class="ch-page-head">
        <div>
            <h1>Riwayat Kehadiran</h1>
            <p>Event yang pendaftarannya disetujui dan catatan kehadiranmu.</p>
        </div>
        <a class="ch-btn ch-btn--teal" href="/student/checkin">Check-in sekarang</a>
    </header>
    <section class="ch-student-stats" aria-label="Ringkasan kehadiran">
        <div class="ch-student-stat"><span><small>Event disetujui</small><strong><?= count($history) ?></strong></span></div>
        <div class="ch-student-stat ch-student-stat--teal"><span><small>Hadir</small><strong><?= (int) $present ?></strong></span></div>
        <div class="ch-student-stat ch-student-stat--brown"><span><small>Tingkat kehadiran</small><strong><?= (int) $rate ?>%</strong></span></div>
    </section>
    <section class="ch-panel ch-panel--table" aria-labelledby="history-title">
        <div class="ch-panel-head"><h2 id="history-title">Semua event</h2></div>
        <div class="ch-table-wrap"><table class="ch-table">
            <thead><tr><th scope="col">Event</th><th scope="col">Tanggal</th><th scope="col">Kehadiran</th><th scope="col">Waktu check-in</th></tr></thead>
            <tbody>
            <?php if ($history === []) : ?>
                <tr><td colspan="4">Belum ada pendaftaran yang disetujui. Daftar event dulu dari halaman Event.</td></tr>
            <?php else : foreach ($history as $row) :
                $tone = match ($row['status_hadir']) { ATTENDANCE_PRESENT => 'is-success', ATTENDANCE_ABSENT => 'is-danger', default => 'is-warning' };
                ?>
                <tr class="ch-row-<?= View::escape($tone) ?>">
                    <td><strong><?= View::escape($row['judul']) ?></strong><small><?= View::escape($row['nama_organisasi']) ?>, <?= View::escape($row['lokasi']) ?></small></td>
                    <td><?= View::escape($fmt((string) $row['tanggal'])) ?></td>
                    <td><span class="ch-pill <?= View::escape($tone) ?>"><?= View::escape($row['status_hadir']) ?></span></td>
                    <td><?= View::escape($row['waktu_checkin'] ? substr((string) $row['waktu_checkin'], 11, 5) . ' WITA' : '—') ?></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table></div>
    </section>
</section>
<?php require dirname(__DIR__, 3) . '/app/Views/layouts/student/layout-end.php'; ?>
