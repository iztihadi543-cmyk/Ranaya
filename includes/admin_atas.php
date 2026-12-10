<?php
/**
 * Layout admin (bagian atas). Variabel: $judul, $menu, $admin (pengguna login)
 */
$judul = $judul ?? 'Dashboard';
$menu = $menu ?? '';
$admin = $admin ?? penggunaLogin();

// Hitungan badge sidebar dari data nyata
$hitung = $pdo->query("SELECT
    (SELECT COUNT(*) FROM pembayaran WHERE status_pembayaran = 'menunggu_verifikasi') AS bayar,
    (SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'siap_diambil') AS ambil,
    (SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'sedang_disewa') AS kembali,
    (SELECT COUNT(*) FROM pembatalan WHERE status_pembatalan = 'diajukan') AS batal,
    (SELECT COUNT(*) FROM refund WHERE status_refund IN ('menunggu','diproses')) AS refund")->fetch();

$menuAdmin = [
    'Operasional' => [
        ['dashboard', 'dashboard.php', 'space_dashboard', 'Dashboard', 0],
        ['pesanan', 'pesanan.php', 'receipt_long', 'Pesanan', 0],
        ['pembayaran', 'pembayaran.php', 'verified', 'Verifikasi Bayar', $hitung['bayar']],
        ['pengambilan', 'pengambilan.php', 'local_shipping', 'Pengambilan', $hitung['ambil']],
        ['pengembalian', 'pengembalian.php', 'assignment_return', 'Pengembalian & Denda', $hitung['kembali']],
        ['pembatalan', 'pembatalan.php', 'cancel', 'Pembatalan', $hitung['batal']],
        ['refund', 'refund.php', 'currency_exchange', 'Refund', $hitung['refund']],
    ],
    'Inventaris' => [
        ['kategori', 'kategori.php', 'category', 'Kategori', 0],
        ['barang', 'barang.php', 'inventory_2', 'Produk', 0],
        ['unit', 'unit.php', 'qr_code_2', 'Unit Fisik', 0],
    ],
];
if ($admin['peran'] === 'superadmin') {
    $menuAdmin['Superadmin'] = [['pengguna', 'pengguna.php', 'manage_accounts', 'Manajemen Pengguna', 0]];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title><?= e($judul) ?> | Ranaya Ops</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&display=block" rel="stylesheet">
    <link rel="stylesheet" href="<?= url('assets/css/app.css') ?>">
</head>
<body>
<div class="admin">
    <aside class="sidebar" id="sidebar">
        <a href="<?= url('admin/dashboard.php') ?>" class="brand">
            <span class="brand-mark"><span class="material-symbols-outlined">landscape</span></span>
            <span>Ranaya<span class="accent">Ops</span><small>Basecamp Console</small></span>
        </a>
        <?php foreach ($menuAdmin as $grup => $items): ?>
            <div class="side-label"><?= e($grup) ?></div>
            <?php foreach ($items as [$kunci, $file, $ikon, $label, $n]): ?>
                <a href="<?= url('admin/' . $file) ?>" class="side-link <?= $menu === $kunci ? 'active' : '' ?>" id="menu-<?= $kunci ?>">
                    <span class="material-symbols-outlined"><?= $ikon ?></span><?= e($label) ?>
                    <?php if ($n > 0): ?><span class="pill"><?= (int) $n ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
        <div class="side-foot">
            <a href="<?= url('admin/profil.php') ?>" class="side-link <?= $menu === 'profil' ? 'active' : '' ?>"><span class="material-symbols-outlined">person</span>Profil Saya</a>
            <a href="<?= url('index.php') ?>" class="side-link" target="_blank"><span class="material-symbols-outlined">open_in_new</span>Lihat Website</a>
            <form action="<?= url('logout.php') ?>" method="POST">
                <?= csrfField() ?>
                <button class="side-link btn-block" style="border:0;background:none;cursor:pointer;font:inherit" id="btn-logout"><span class="material-symbols-outlined">logout</span>Keluar</button>
            </form>
        </div>
    </aside>
    <div class="admin-main">
        <div class="topbar">
            <div class="flex">
                <button class="nav-toggle" data-toggle="#sidebar" aria-label="Menu"><span class="material-symbols-outlined">menu</span></button>
                <span class="status-open"><i></i>Jam Operasional <?= e(JAM_OPERASIONAL) ?></span>
            </div>
            <a href="<?= url('admin/profil.php') ?>" class="user-chip">
                <span class="avatar"><?= e(mb_strtoupper(mb_substr($admin['nama'], 0, 1))) ?></span>
                <span class="nm"><?= e($admin['nama']) ?> <small class="muted">· <?= e(labelStatus($admin['peran'])) ?></small></span>
            </a>
        </div>
        <main class="admin-content">
            <?= tampilFlash() ?>
