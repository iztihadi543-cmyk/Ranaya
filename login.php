<?php

require_once __DIR__ . '/config/auth.php';

// Jika sudah login, arahkan sesuai peran
if (penggunaLogin()) {
    arahkanSesuaiPeran($_SESSION['pengguna']['peran']);
}

$emailLama = $_SESSION['old_email'] ?? '';
unset($_SESSION['old_email']);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | Ranaya Outdoor</title>
    <meta name="description" content="Masuk ke akun Ranaya Outdoor untuk menyewa perlengkapan outdoor.">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&display=block" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-side" style="background-image:url('<?= url('assets/images/auth.jpg') ?>')">
        <div>
            <span class="hero-pill">Basecamp Ranaya</span>
            <h2>Perlengkapan siap, petualangan tinggal berangkat.</h2>
            <p>Pesan online, bayar via QRIS atau transfer, lalu ambil alat di basecamp.</p>
        </div>
    </div>
    <div class="auth-main">
        <div class="auth-box">
            <a href="<?= url('index.php') ?>" class="brand">
                <span class="brand-mark"><span class="material-symbols-outlined">landscape</span></span>
                Ranaya<span class="accent">Outdoor</span>
            </a>
            <h1>Selamat datang kembali</h1>
            <p class="muted mb-3">Masuk untuk melanjutkan penyewaan perlengkapan outdoor.</p>

            <?= tampilFlash() ?>

            <form action="proses/login.php" method="POST" novalidate>
                <?= csrfField() ?>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input class="input" type="email" id="email" name="email" maxlength="80" value="<?= e($emailLama) ?>" placeholder="nama@email.com" required autofocus>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input class="input" type="password" id="password" name="password" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block btn-lg" id="btn-login">Masuk</button>
            </form>

            <p class="mt-3 text-center muted">
                Belum memiliki akun? <a href="register.php" class="fw-bold">Daftar sekarang</a>
            </p>
        </div>
    </div>
</div>
</body>
</html>
