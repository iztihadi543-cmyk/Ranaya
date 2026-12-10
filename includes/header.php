<?php
/**
 * Header publik & penyewa.
 * Variabel opsional: $judul, $deskripsi, $menu (beranda|katalog|keranjang|dashboard|pesanan|profil)
 */
$judul = $judul ?? 'Ranaya Outdoor';
$deskripsi = $deskripsi ?? 'Ranaya Outdoor — rental perlengkapan outdoor & camping terawat, mudah dipesan online.';
$menu = $menu ?? '';
$user = penggunaLogin();
$jumlahKeranjang = isset($_SESSION['keranjang']['item']) ? array_sum($_SESSION['keranjang']['item']) : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul) ?> | Ranaya Outdoor</title>
    <meta name="description" content="<?= e($deskripsi) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&display=block" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
</head>
<body>
<header class="navbar">
    <div class="container">
        <a href="<?= url('index.php') ?>" class="brand" id="nav-brand">
            <span class="brand-mark"><span class="material-symbols-outlined">landscape</span></span>
            Ranaya<span class="accent">Outdoor</span>
        </a>
        <nav class="nav-links" id="nav-links">
            <a href="<?= url('index.php') ?>" class="<?= $menu === 'beranda' ? 'active' : '' ?>">Beranda</a>
            <a href="<?= url('penyewa/katalog.php') ?>" class="<?= $menu === 'katalog' ? 'active' : '' ?>">Katalog</a>
            <?php if ($user && $user['peran'] === 'penyewa'): ?>
                <a href="<?= url('penyewa/dashboard.php') ?>" class="<?= $menu === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
                <a href="<?= url('penyewa/pesanan.php') ?>" class="<?= $menu === 'pesanan' ? 'active' : '' ?>">Pesanan Saya</a>
            <?php else: ?>
                <a href="<?= url('index.php#cara-sewa') ?>">Cara Sewa</a>
                <a href="<?= url('index.php#kontak') ?>">Kontak</a>
            <?php endif; ?>
        </nav>
        <div class="nav-actions">
            <?php if (!$user || $user['peran'] === 'penyewa'): ?>
                <a href="<?= url('penyewa/keranjang.php') ?>" class="cart-btn" id="nav-keranjang" title="Keranjang">
                    <span class="material-symbols-outlined">shopping_bag</span>
                    <?php if ($jumlahKeranjang > 0): ?><span class="count"><?= (int) $jumlahKeranjang ?></span><?php endif; ?>
                </a>
            <?php endif; ?>
            <?php if ($user): ?>
                <a href="<?= url($user['peran'] === 'penyewa' ? 'penyewa/profil.php' : 'admin/dashboard.php') ?>" class="user-chip" id="nav-user">
                    <span class="avatar"><?= e(mb_strtoupper(mb_substr($user['nama'], 0, 1))) ?></span>
                    <span class="nm"><?= e($user['nama']) ?></span>
                </a>
                <form action="<?= url('logout.php') ?>" method="POST">
                    <?= csrfField() ?>
                    <button class="btn btn-ghost btn-sm" id="btn-logout" title="Keluar"><span class="material-symbols-outlined">logout</span></button>
                </form>
            <?php else: ?>
                <a href="<?= url('login.php') ?>" class="btn btn-ghost" id="nav-login">Masuk</a>
                <a href="<?= url('register.php') ?>" class="btn btn-accent" id="nav-daftar">Daftar</a>
            <?php endif; ?>
            <button class="nav-toggle" data-toggle="#nav-links" aria-label="Menu"><span class="material-symbols-outlined">menu</span></button>
        </div>
    </div>
</header>
