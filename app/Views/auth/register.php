<!DOCTYPE html>
<html lang="id">
<head>
    <?php require __DIR__ . '/partials/head.php'; ?>
    <title>Buat akun | CampusHub</title>
</head>
<body class="au">
<main class="au-shell">
    <?php require __DIR__ . '/partials/side.php'; ?>

    <section class="au-main" aria-labelledby="register-title">
        <div class="au-card au-card--wide">
            <a class="au-back" href="/">Kembali ke beranda</a>
            <h1 id="register-title">Buat akun mahasiswa</h1>
            <p class="au-lead">Akun panitia dan admin dibuat oleh admin kampus. Semua kolom wajib diisi kecuali foto.</p>

            <?php require __DIR__ . '/partials/flash.php'; ?>

            <form class="au-form" id="registerForm" action="/register" method="POST" enctype="multipart/form-data">
                <?= \CampusHub\Core\View::csrfField() ?>
                <div class="au-grid">
                    <div class="au-field">
                        <label for="nama">Nama lengkap</label>
                        <input type="text" id="nama" name="nama" autocomplete="name" required maxlength="100">
                    </div>
                    <div class="au-field">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" autocomplete="username" required maxlength="50">
                    </div>
                </div>
                <div class="au-field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" autocomplete="email" required maxlength="100">
                </div>
                <div class="au-grid">
                    <div class="au-field">
                        <label for="password">Password</label>
                        <div class="au-password">
                            <input type="password" id="password" name="password" autocomplete="new-password" required minlength="8" aria-describedby="password-hint">
                            <button type="button" class="au-reveal" data-reveal="password" aria-pressed="false">Tampilkan</button>
                        </div>
                        <small id="password-hint">Minimal 8 karakter.</small>
                    </div>
                    <div class="au-field">
                        <label for="confirm_password">Ulangi password</label>
                        <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password" required minlength="8" data-match="password">
                        <small class="au-match" aria-live="polite"></small>
                    </div>
                </div>
                <div class="au-field">
                    <label for="foto">Foto profil (opsional)</label>
                    <input type="file" id="foto" name="foto" accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-describedby="foto-hint">
                    <small id="foto-hint">JPG atau PNG, maksimal 2 MB.</small>
                </div>
                <button class="au-submit" type="submit">Buat akun</button>
            </form>

            <p class="au-switch">Sudah punya akun? <a href="/login">Masuk</a></p>
        </div>
    </section>
</main>
</body>
</html>
