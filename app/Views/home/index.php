<?php
use CampusHub\Core\View;

$events = is_array($events ?? null) ? $events : [];
$eventsAvailable = (bool) ($eventsAvailable ?? true);
$signedIn = (bool) ($signedIn ?? false);
$dashboardUrl = is_string($dashboardUrl ?? null) ? $dashboardUrl : '/login';
$months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$icon = static fn (string $name): string => match ($name) {
    'calendar' => '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>',
    'pin' => '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>',
    default => '',
};
?><!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CampusHub, Politeknik Negeri Bali</title>
    <meta name="description" content="Daftar event organisasi kampus Politeknik Negeri Bali, absen dengan kode, dan unduh sertifikat yang bisa diverifikasi.">
    <meta name="theme-color" content="#00236f">
    <link rel="icon" type="image/png" href="/public/assets/images/logo.png">
    <link rel="stylesheet" href="/public/assets/css/fonts.css">
    <link rel="stylesheet" href="/public/assets/css/landing.css">
    <link rel="stylesheet" href="/public/assets/css/campus-kit.css">
    <link rel="modulepreload" href="/public/assets/vendor/three/three.module.min.js">
    <script type="module" src="/public/assets/js/landing/campus-scene.js"></script>
    <script src="/public/assets/js/landing/menu.js" defer></script>
</head>
<body class="lp">
<a class="lp-skip" href="#konten">Lewati ke konten</a>

<header class="lp-nav">
    <a class="lp-brand" href="/" aria-label="CampusHub, beranda">CampusHub</a>
    <nav class="lp-menu" id="lp-menu" aria-label="Navigasi utama">
        <a href="#fitur">Fitur</a>
        <a href="#event">Event</a>
        <a href="#verifikasi">Cek sertifikat</a>
    </nav>
    <div class="lp-nav-actions">
        <?php if ($signedIn) : ?>
            <a class="lp-btn lp-btn--ghost" href="/logout.php">Keluar</a>
            <a class="lp-btn lp-btn--primary" href="<?= View::escape($dashboardUrl) ?>">Buka dashboard</a>
        <?php else : ?>
            <a class="lp-btn lp-btn--ghost" href="/login">Masuk</a>
            <a class="lp-btn lp-btn--primary" href="/register">Daftar</a>
        <?php endif; ?>
        <button class="lp-menu-toggle" type="button" aria-expanded="false" aria-controls="lp-menu">Menu</button>
    </div>
</header>

<main id="konten">
    <div class="lp-stage">
        <canvas id="campus-canvas" aria-hidden="true"></canvas>
        <img class="lp-stage-fallback" src="/public/assets/images/campus-fallback.svg" alt="" aria-hidden="true">

        <!-- Labels pinned to the 3D buildings (positioned by the scene script). -->
        <div class="lp-pins" aria-hidden="true">
            <span class="lp-pin" data-pin="0,11.5,15" data-chapter-pin="1">Patung Saraswati</span>
            <span class="lp-pin" data-pin="-13,4.8,21.5" data-chapter-pin="1">Gerbang Politeknik Negeri Bali</span>
            <span class="lp-pin" data-pin="2,18,-15" data-chapter-pin="2">Gedung kuliah</span>
            <span class="lp-pin" data-pin="-12.5,20,5" data-chapter-pin="3">Ruang acara</span>
            <span class="lp-pin" data-pin="20,12,0" data-chapter-pin="4">Perpustakaan</span>
        </div>

        <section class="lp-chapter lp-hero" data-chapter="0" aria-labelledby="hero-title">
            <p class="lp-kicker">Politeknik Negeri Bali</p>
            <h1 id="hero-title">Kegiatan kampus, dari daftar sampai sertifikat.</h1>
            <p class="lp-hero-lead">CampusHub menyatukan organisasi, panitia, dan mahasiswa PNB. Cari event, daftar, absen dengan kode, lalu unduh sertifikatmu.</p>
            <div class="lp-actions">
                <?php if ($signedIn) : ?>
                    <a class="lp-btn lp-btn--primary lp-btn--lg" href="<?= View::escape($dashboardUrl) ?>">Buka dashboard</a>
                <?php else : ?>
                    <a class="lp-btn lp-btn--primary lp-btn--lg" href="/register">Buat akun mahasiswa</a>
                <?php endif; ?>
                <a class="lp-btn lp-btn--ghost lp-btn--lg" href="#event">Lihat event terdekat</a>
            </div>
            <p class="lp-scroll">Gulir untuk berkeliling kampus</p>
        </section>

        <div id="fitur">
            <section class="lp-chapter" data-chapter="1" aria-labelledby="f1">
                <article class="lp-card">
                    <p class="lp-card-step">1 / 4</p>
                    <h2 id="f1">Semua event kampus di satu pintu.</h2>
                    <p>Event dari HMJ, BEM, dan UKM yang sudah dipublikasikan tampil di satu daftar. Saring per kategori atau penyelenggara tanpa menunggu broadcast grup.</p>
                </article>
            </section>

            <section class="lp-chapter lp-chapter--right" data-chapter="2" aria-labelledby="f2">
                <article class="lp-card">
                    <p class="lp-card-step">2 / 4</p>
                    <h2 id="f2">Daftar sekali klik, status selalu jelas.</h2>
                    <p>Sisa kuota terlihat sebelum mendaftar. Setelah itu, status Pending, Disetujui, atau Ditolak bisa dipantau dari dashboard.</p>
                    <dl class="lp-specs">
                        <div><dt>Kuota</dt><dd>terlihat sebelum daftar</dd></div>
                        <div><dt>Batal</dt><dd>bisa sebelum acara</dd></div>
                    </dl>
                </article>
            </section>

            <section class="lp-chapter" data-chapter="3" aria-labelledby="f3">
                <article class="lp-card">
                    <p class="lp-card-step">3 / 4</p>
                    <h2 id="f3">Absen pakai kode, bukan antre tanda tangan.</h2>
                    <p>Panitia membuka sesi check-in, kodenya tampil di layar ruangan, dan peserta memasukkannya dari ponsel.</p>
                    <dl class="lp-specs">
                        <div><dt>6</dt><dd>huruf per kode</dd></div>
                        <div><dt>15</dt><dd>menit per sesi</dd></div>
                        <div><dt>5</dt><dd>kali salah, lalu dikunci</dd></div>
                    </dl>
                </article>
            </section>

            <section class="lp-chapter lp-chapter--right" data-chapter="4" aria-labelledby="f4" id="verifikasi">
                <article class="lp-card">
                    <p class="lp-card-step">4 / 4</p>
                    <h2 id="f4">Sertifikat yang bisa dicek siapa saja.</h2>
                    <p>Peserta yang hadir mendapat sertifikat PDF berkode. Masukkan kodenya di sini untuk memastikan sertifikat itu asli.</p>
                    <form class="lp-verify" action="/verify" method="get">
                        <label for="kode">Kode verifikasi</label>
                        <div>
                            <input id="kode" name="kode" type="text" autocomplete="off" placeholder="XXXX-XXXX-XXXX" maxlength="20" required pattern="[A-Za-z0-9\- ]{12,20}">
                            <button class="lp-btn lp-btn--primary" type="submit">Cek</button>
                        </div>
                    </form>
                </article>
            </section>

            <section class="lp-chapter lp-finale" data-chapter="5" aria-labelledby="f5">
                <h2 id="f5">Satu akun untuk mahasiswa, panitia, dan admin.</h2>
            </section>
        </div>
    </div>

    <section class="lp-events" id="event" aria-labelledby="event-title">
        <div class="lp-wrap">
            <div class="lp-section-head">
                <div>
                    <h2 id="event-title">Event terdekat</h2>
                    <p>Event yang sudah dipublikasikan organisasi kampus.</p>
                </div>
                <a class="lp-more" href="<?= $signedIn ? '/student/events' : '/login' ?>">Lihat semua</a>
            </div>
            <?php if (!$eventsAvailable) : ?>
                <p class="lp-empty">Daftar event belum bisa dimuat. Coba muat ulang halaman sebentar lagi.</p>
            <?php elseif ($events === []) : ?>
                <p class="lp-empty">Belum ada event yang dipublikasikan. Event baru akan muncul di sini begitu organisasi menerbitkannya.</p>
            <?php else : ?>
                <ul class="lp-event-grid ch-mading">
                    <?php foreach ($events as $event) :
                        $ts = strtotime((string) $event['tanggal']) ?: time();
                        $poster = $event['poster_url'] ?? null;
                        ?>
                        <li class="lp-event ch-pinned">
                            <div class="lp-event-media">
                                <?php if (is_string($poster)) : ?>
                                    <img src="<?= View::escape($poster) ?>" alt="" loading="lazy">
                                <?php else : ?>
                                    <span class="lp-event-placeholder" aria-hidden="true"><?= View::escape((string) $event['nama_organisasi']) ?></span>
                                <?php endif; ?>
                                <span class="lp-badge"><?= View::escape((string) $event['nama_kategori']) ?></span>
                            </div>
                            <div class="lp-event-body">
                                <h3><?= View::escape((string) $event['judul']) ?></h3>
                                <p><?= $icon('calendar') ?><?= View::escape(date('j', $ts) . ' ' . $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts) . ', ' . substr((string) $event['jam'], 0, 5) . ' WITA') ?></p>
                                <p><?= $icon('pin') ?><?= View::escape((string) $event['lokasi']) ?></p>
                                <a class="lp-btn lp-btn--primary lp-btn--block" href="<?= $signedIn ? '/student/events/detail?id=' . (int) $event['id_event'] : '/login' ?>"
                                   aria-label="Daftar <?= View::escape((string) $event['judul']) ?>">Daftar</a>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>

    <section class="lp-roles" aria-labelledby="roles-title">
        <div class="lp-wrap">
            <h2 id="roles-title">Sesuai peranmu</h2>
            <dl class="lp-role-list">
                <div><dt>Mahasiswa</dt><dd>Cari dan daftar event, absen dengan kode, kumpulkan sertifikat dan poin SKKM.</dd></div>
                <div><dt>Panitia</dt><dd>Kelola peserta, buka sesi check-in, unggah dokumentasi, terbitkan sertifikat sekaligus.</dd></div>
                <div><dt>Admin</dt><dd>Atur organisasi, kategori, dan akun, lalu pantau laporan seluruh kegiatan.</dd></div>
            </dl>
        </div>
    </section>
</main>

<footer class="lp-footer">
    <div class="lp-wrap">
        <div>
            <strong>CampusHub</strong>
            <p>Sistem informasi organisasi dan event kampus Politeknik Negeri Bali.</p>
        </div>
        <p class="lp-footer-note">Model 3D kampus adalah ilustrasi bergaya berdasarkan foto, bukan denah resmi.</p>
    </div>
</footer>
</body>
</html>
