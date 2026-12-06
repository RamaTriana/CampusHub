<?php
$e = static fn (mixed $value): string => \CampusHub\Core\View::escape((string) $value);
$formatDate = static function (string $iso): string {
    $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $parts = explode('-', substr($iso, 0, 10));
    return count($parts) === 3 && checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])
        ? (int) $parts[2] . ' ' . $months[(int) $parts[1] - 1] . ' ' . $parts[0]
        : $iso;
};
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Verifikasi Sertifikat | <?= $e(APP_NAME) ?></title>
    <link rel="icon" type="image/png" href="/public/assets/images/logo.png">
    <link rel="stylesheet" href="/public/assets/css/verify.css">
</head>
<body>
<main class="verify">
    <header class="verify-brand">
        <img src="/public/assets/images/logo.png" alt="" width="40" height="40">
        <span>CampusHub</span>
    </header>
    <h1>Verifikasi Sertifikat</h1>
    <p class="verify-lead">Masukkan kode verifikasi yang tercetak di bagian bawah sertifikat.</p>

    <form class="verify-form" method="get" action="/verify">
        <label for="kode">Kode verifikasi</label>
        <div class="verify-row">
            <input id="kode" name="kode" type="text" required maxlength="20" autocomplete="off" spellcheck="false"
                placeholder="XXXX-XXXX-XXXX" value="<?= $e($code) ?>">
            <button type="submit">Cek</button>
        </div>
    </form>

    <?php if ($state === 'malformed') : ?>
        <section class="verify-result verify-result--bad" role="status">
            <h2>Format kode tidak valid</h2>
            <p>Kode terdiri dari 12 huruf dan angka, misalnya <code>K7M2-QX9P-ZT4H</code>.</p>
        </section>
    <?php elseif ($state === 'not_found') : ?>
        <section class="verify-result verify-result--bad" role="status">
            <h2>Sertifikat tidak ditemukan</h2>
            <p>Tidak ada sertifikat CampusHub dengan kode <code><?= $e($code) ?></code>. Periksa kembali penulisannya.</p>
        </section>
    <?php elseif ($state === 'found' && is_array($certificate)) :
        $valid = $certificate['status'] === 'Terbit'; ?>
        <section class="verify-result <?= $valid ? 'verify-result--ok' : 'verify-result--bad' ?>" role="status">
            <h2 data-verify-status="<?= $e($certificate['status']) ?>"><?= $valid ? 'Sertifikat asli dan berlaku' : 'Sertifikat telah dicabut' ?></h2>
            <dl>
                <dt>Nama</dt><dd><?= $e($certificate['nama']) ?></dd>
                <dt>Event</dt><dd><?= $e($certificate['judul']) ?></dd>
                <dt>Penyelenggara</dt><dd><?= $e($certificate['organisasi']) ?></dd>
                <dt>Tanggal event</dt><dd><?= $e($formatDate((string) $certificate['tanggal'])) ?></dd>
                <dt>Poin SKKM</dt><dd><?= $e(number_format((float) $certificate['skkm_points'], 2, ',', '.')) ?></dd>
                <dt>Diterbitkan</dt><dd><?= $e($formatDate((string) $certificate['tanggal_terbit'])) ?></dd>
                <dt>Kode</dt><dd><code><?= $e($code) ?></code></dd>
            </dl>
        </section>
    <?php endif; ?>

    <p class="verify-note">Halaman ini hanya menampilkan data yang diperlukan untuk memeriksa keaslian. NIM dan kontak peserta tidak ditampilkan.</p>
</main>
</body>
</html>
