<?php
use CampusHub\Core\View;

$events = is_array($events ?? null) ? $events : [];
$eventsAvailable = (bool) ($eventsAvailable ?? true);
$signedIn = (bool) ($signedIn ?? false);
$dashboardUrl = is_string($dashboardUrl ?? null) ? $dashboardUrl : '/login';

$months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CampusHub, Politeknik Negeri Bali</title>
    <meta name="description" content="Daftar event organisasi kampus Politeknik Negeri Bali, absen dengan kode, dan unduh sertifikat yang bisa diverifikasi.">
    <meta name="theme-color" content="#13203a">
    <link rel="icon" type="image/png" href="/public/assets/images/logo.png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="/public/assets/css/landing.css">
    <link rel="modulepreload" href="/public/assets/vendor/three/three.module.min.js">
    <script type="module" src="/public/assets/js/landing/campus-scene.js"></script>
</head>
<body class="lp">
<a class="lp-skip" href="#konten">Lewati ke konten</a>

<header class="lp-nav">
    <a class="lp-brand" href="/" aria-label="CampusHub, beranda">
        <img src="/public/assets/images/logo.png" alt="" width="34" height="34">
        <span>CampusHub</span>
    </a>
    <nav aria-label="Navigasi utama">
        <a href="#event">Event</a>
        <a href="#cara-kerja">Cara kerja</a>
        <a href="#verifikasi">Cek sertifikat</a>
    </nav>
    <?php if ($signedIn) : ?>
        <a class="lp-btn lp-btn--small" href="<?= View::escape($dashboardUrl) ?>">Buka dashboard</a>
    <?php else : ?>
        <a class="lp-btn lp-btn--small" href="/login">Masuk</a>
    <?php endif; ?>
</header>

<!-- 3D campus. Decorative: every fact it illustrates is also in the text. -->
<div class="lp-scene" aria-hidden="true">
    <canvas id="campus-canvas"></canvas>
    <svg class="lp-scene-fallback" viewBox="0 0 1600 900" preserveAspectRatio="xMidYMax slice">
        <defs>
            <linearGradient id="sky" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#13203a"/>
                <stop offset=".62" stop-color="#3b3f63"/>
                <stop offset="1" stop-color="#e59a5b"/>
            </linearGradient>
        </defs>
        <rect width="1600" height="900" fill="url(#sky)"/>
        <circle cx="1220" cy="610" r="70" fill="#f6c66b" opacity=".85"/>
        <path d="M0 760 Q400 700 800 735 T1600 720 V900 H0Z" fill="#1d3a3f"/>
        <g fill="#0f1b2d">
            <path d="M210 760 V610 h30 v-30 h20 v-30 h20 v190z M300 760 V550 h20 v30 h20 v30 h30 v150z"/>
            <path d="M520 760 V600 H860 V760z M500 600 L690 520 L880 600z"/>
            <path d="M1000 760 V640 H1240 V760z M985 640 L1120 575 L1255 640z"/>
            <path d="M760 760 v-60 h80 v60z M770 700 q30 -60 60 0z M790 660 a10 10 0 1 0 20 0 a10 10 0 1 0 -20 0"/>
        </g>
    </svg>
</div>

<main id="konten">
    <section class="lp-chapter lp-hero" data-chapter="0" aria-labelledby="hero-title">
        <div class="lp-copy">
            <h1 id="hero-title">Kegiatan kampus PNB, dari daftar sampai sertifikat.</h1>
            <p>CampusHub mempertemukan organisasi, panitia, dan mahasiswa Politeknik Negeri Bali di satu tempat. Cari event, daftar, absen, lalu unduh sertifikatmu.</p>
            <div class="lp-actions">
                <?php if ($signedIn) : ?>
                    <a class="lp-btn" href="<?= View::escape($dashboardUrl) ?>">Buka dashboard</a>
                <?php else : ?>
                    <a class="lp-btn" href="/register">Buat akun mahasiswa</a>
                <?php endif; ?>
                <a class="lp-link" href="#event">Lihat event terdekat</a>
            </div>
        </div>
        <p class="lp-scroll-hint">Gulir untuk berkeliling kampus</p>
    </section>

    <div id="cara-kerja">
        <section class="lp-chapter" data-chapter="1" aria-labelledby="ch1">
            <div class="lp-copy lp-copy--panel">
                <p class="lp-step">Langkah 1 dari 3</p>
                <h2 id="ch1">Temukan event, daftar sekali klik.</h2>
                <p>Semua event yang sudah dipublikasikan organisasi muncul di satu daftar. Saring per kategori atau penyelenggara, lihat sisa kuota, dan pantau status pendaftaranmu dari dashboard.</p>
            </div>
        </section>

        <section class="lp-chapter" data-chapter="2" aria-labelledby="ch2">
            <div class="lp-copy lp-copy--panel lp-copy--right">
                <p class="lp-step">Langkah 2 dari 3</p>
                <h2 id="ch2">Absen pakai kode enam huruf.</h2>
                <p>Saat acara dimulai, panitia membuka sesi check-in yang berlaku 15 menit. Kode tampil di layar ruangan, peserta memasukkannya dari ponsel, dan kehadiran tercatat tanpa antre tanda tangan.</p>
            </div>
        </section>

        <section class="lp-chapter" data-chapter="3" aria-labelledby="ch3" id="verifikasi">
            <div class="lp-copy lp-copy--panel">
                <p class="lp-step">Langkah 3 dari 3</p>
                <h2 id="ch3">Sertifikat yang bisa dicek siapa saja.</h2>
                <p>Peserta yang hadir mendapat sertifikat PDF dengan kode verifikasi. Rekruter atau pihak kampus cukup memasukkan kodenya di sini.</p>
                <form class="lp-verify" action="/verify" method="get">
                    <label for="kode">Kode verifikasi</label>
                    <div>
                        <input id="kode" name="kode" type="text" inputmode="text" autocomplete="off"
                               placeholder="XXXX-XXXX-XXXX" maxlength="20" required
                               pattern="[A-Za-z0-9\- ]{12,20}">
                        <button class="lp-btn" type="submit">Cek sertifikat</button>
                    </div>
                </form>
            </div>
        </section>
    </div>

    <section class="lp-events" id="event" aria-labelledby="event-title">
        <div class="lp-events-inner">
            <h2 id="event-title">Event terdekat</h2>
            <?php if (!$eventsAvailable) : ?>
                <p class="lp-empty">Daftar event belum bisa dimuat. Coba muat ulang halaman sebentar lagi.</p>
            <?php elseif ($events === []) : ?>
                <p class="lp-empty">Belum ada event yang dipublikasikan. Organisasi kampus bisa mengajukan event lewat panitia masing-masing.</p>
            <?php else : ?>
                <ol class="lp-event-list">
                    <?php foreach ($events as $event) :
                        $timestamp = strtotime((string) $event['tanggal']) ?: time();
                        ?>
                        <li class="lp-event">
                            <time class="lp-event-date" datetime="<?= View::escape((string) $event['tanggal']) ?>">
                                <strong><?= (int) date('j', $timestamp) ?></strong>
                                <span><?= View::escape($months[(int) date('n', $timestamp) - 1] . ' ' . date('Y', $timestamp)) ?></span>
                            </time>
                            <div class="lp-event-body">
                                <h3><?= View::escape((string) $event['judul']) ?></h3>
                                <p>Diadakan <?= View::escape((string) $event['nama_organisasi']) ?></p>
                                <span class="lp-tag"><?= View::escape((string) $event['nama_kategori']) ?></span>
                            </div>
                            <p class="lp-event-meta">
                                <?= View::escape($days[(int) date('w', $timestamp)] . ', ' . substr((string) $event['jam'], 0, 5) . ' WITA') ?><br>
                                <?= View::escape((string) $event['lokasi']) ?>
                            </p>
                            <a class="lp-event-cta" href="<?= $signedIn ? '/student/events/detail?id=' . (int) $event['id_event'] : '/login' ?>"
                               aria-label="Daftar <?= View::escape((string) $event['judul']) ?>">Daftar</a>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>
    </section>

    <section class="lp-roles" aria-labelledby="roles-title">
        <div class="lp-events-inner">
            <h2 id="roles-title">Satu akun, sesuai peranmu</h2>
            <dl class="lp-role-list">
                <div><dt>Mahasiswa</dt><dd>Daftar event, absen dengan kode, kumpulkan sertifikat dan poin SKKM.</dd></div>
                <div><dt>Panitia</dt><dd>Kelola peserta, buka sesi check-in, unggah dokumentasi, terbitkan sertifikat sekaligus.</dd></div>
                <div><dt>Admin</dt><dd>Atur organisasi, kategori, dan akun, lalu pantau laporan seluruh kegiatan.</dd></div>
            </dl>
        </div>
    </section>
</main>

<footer class="lp-footer">
    <p>CampusHub, sistem informasi organisasi dan event kampus Politeknik Negeri Bali.</p>
    <p>Model 3D kampus adalah ilustrasi bergaya, bukan replika arsitektur.</p>
</footer>
</body>
</html>
