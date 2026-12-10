<?php

require_once __DIR__ . '/config/auth.php';

if (penggunaLogin()) {
    arahkanSesuaiPeran($_SESSION['pengguna']['peran']);
}

$lama = $_SESSION['old_register'] ?? [];
unset($_SESSION['old_register']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun | Ranaya Outdoor</title>
    <meta name="description" content="Buat akun Ranaya Outdoor untuk mulai menyewa perlengkapan outdoor.">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&display=block" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-side" style="background-image:url('<?= url('assets/images/hero.jpg') ?>')">
        <div>
            <span class="hero-pill">Gabung Ranaya</span>
            <h2>Satu akun untuk semua petualanganmu.</h2>
            <p>Pantau pesanan, status pembayaran, dan riwayat sewa di satu tempat.</p>
        </div>
    </div>
    <div class="auth-main">
        <div class="auth-box">
            <a href="<?= url('index.php') ?>" class="brand">
                <span class="brand-mark"><span class="material-symbols-outlined">landscape</span></span>
                Ranaya<span class="accent">Outdoor</span>
            </a>
            <h1>Buat akun penyewa</h1>
            <p class="muted mb-3">Isi data diri dengan benar untuk memudahkan verifikasi saat pengambilan alat.</p>

            <?= tampilFlash() ?>

            <form action="proses/register.php" method="POST">
                <?= csrfField() ?>
                <div class="form-group">
                    <label for="nama">Nama Lengkap</label>
                    <input class="input" type="text" id="nama" name="nama" maxlength="50" value="<?= e($lama['nama'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input class="input" type="email" id="email" name="email" maxlength="80" value="<?= e($lama['email'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label for="no_telepon">Nomor Telepon / WhatsApp</label>
                    <input class="input" type="tel" id="no_telepon" name="no_telepon" maxlength="20" value="<?= e($lama['no_telepon'] ?? '') ?>" placeholder="08xxxxxxxxxx" required>
                </div>
                <div class="grid grid-2" style="gap:12px">
                    <div class="form-group">
                        <label for="password">Password</label>
                        <input class="input" type="password" id="password" name="password" minlength="8" maxlength="72" required>
                    </div>
                    <div class="form-group">
                        <label for="konfirmasi_password">Konfirmasi</label>
                        <input class="input" type="password" id="konfirmasi_password" name="konfirmasi_password" minlength="8" maxlength="72" required>
                    </div>
                </div>
                <p class="hint mb-2">Password minimal 8 karakter.</p>
                <button type="submit" class="btn btn-accent btn-block btn-lg" id="btn-daftar">Daftar</button>
            </form>

            <p class="mt-3 text-center muted">
                Sudah memiliki akun? <a href="login.php" class="fw-bold">Masuk di sini</a>
            </p>
        </div>
    </div>
</div>
</body>
</html>
