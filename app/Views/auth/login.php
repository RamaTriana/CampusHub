<!DOCTYPE html>
<html lang="id">
<head>
    <?php require __DIR__ . '/partials/head.php'; ?>
    <title>Masuk | CampusHub</title>
</head>
<body class="au">
<main class="au-shell">
    <?php require __DIR__ . '/partials/side.php'; ?>

    <section class="au-main" aria-labelledby="login-title">
        <div class="au-card">
            <a class="au-back" href="/">Kembali ke beranda</a>
            <h1 id="login-title">Masuk ke CampusHub</h1>
            <p class="au-lead">Gunakan username dan password akunmu. Admin, panitia, dan mahasiswa masuk dari halaman yang sama.</p>

            <?php require __DIR__ . '/partials/flash.php'; ?>

            <form class="au-form" action="/login" method="POST" novalidate>
                <?= \CampusHub\Core\View::csrfField() ?>
                <div class="au-field">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" autocomplete="username" required maxlength="50" autofocus>
                </div>
                <div class="au-field">
                    <label for="password">Password</label>
                    <div class="au-password">
                        <input type="password" id="password" name="password" autocomplete="current-password" required>
                        <button type="button" class="au-reveal" data-reveal="password" aria-pressed="false">Tampilkan</button>
                    </div>
                </div>
                <button class="au-submit" type="submit">Masuk</button>
            </form>

            <p class="au-switch">Belum punya akun? <a href="/register">Buat akun mahasiswa</a></p>
            <p class="au-note">Lupa password? Hubungi admin CampusHub di kampus untuk mengatur ulang.</p>
        </div>
    </section>
</main>
</body>
</html>
