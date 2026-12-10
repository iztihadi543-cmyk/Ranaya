<?php
require_once __DIR__ . '/../config/auth.php';

$admin = wajibPeran('admin', 'superadmin');
$judul = 'Profil Pengelola';
$menu = 'profil';
require __DIR__ . '/../includes/admin_atas.php';
?>
<div class="admin-hero">
    <div>
        <span class="eyebrow">Akun Pengelola</span>
        <h1>Profil <?= e(labelStatus($admin['peran'])) ?></h1>
        <p class="muted">Perbarui informasi kontak atau kata sandi akun operasional Anda.</p>
    </div>
</div>

<div class="grid grid-2">
    <div class="card">
        <h3 class="mb-2">Informasi Akun</h3>
        <form method="POST" action="<?= url('proses/profil.php') ?>">
            <?= csrfField() ?>
            <input type="hidden" name="aksi" value="profil">
            <div class="form-group">
                <label for="nama">Nama Lengkap</label>
                <input class="input" type="text" id="nama" name="nama" maxlength="50" value="<?= e($admin['nama']) ?>" required>
            </div>
            <div class="form-group">
                <label for="email">Email</label>
                <input class="input" type="email" id="email" name="email" maxlength="80" value="<?= e($admin['email']) ?>" required>
            </div>
            <div class="form-group">
                <label for="no_telepon">Nomor Telepon</label>
                <input class="input" type="tel" id="no_telepon" name="no_telepon" maxlength="20" value="<?= e($admin['no_telepon']) ?>" required>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>

    <div class="card">
        <h3 class="mb-2">Ubah Password</h3>
        <form method="POST" action="<?= url('proses/profil.php') ?>">
            <?= csrfField() ?>
            <input type="hidden" name="aksi" value="password">
            <div class="form-group">
                <label for="password_lama">Password Saat Ini</label>
                <input class="input" type="password" id="password_lama" name="password_lama" required>
            </div>
            <div class="form-group">
                <label for="password_baru">Password Baru</label>
                <input class="input" type="password" id="password_baru" name="password_baru" minlength="8" maxlength="72" required>
            </div>
            <div class="form-group">
                <label for="konfirmasi_password">Konfirmasi Password Baru</label>
                <input class="input" type="password" id="konfirmasi_password" name="konfirmasi_password" minlength="8" maxlength="72" required>
            </div>
            <button type="submit" class="btn btn-accent">Perbarui Password</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/admin_bawah.php'; ?>
