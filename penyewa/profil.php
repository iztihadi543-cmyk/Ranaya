<?php
require_once __DIR__ . '/../config/auth.php';

$penyewa = wajibPeran('penyewa');
$judul = 'Profil Saya';
$menu = 'profil';
require __DIR__ . '/../includes/header.php';
?>
<main class="page">
    <div class="container">
        <div class="page-header">
            <span class="eyebrow">Pengaturan Akun</span>
            <h1>Profil Penyewa</h1>
            <p>Perbarui informasi kontak atau ganti password akun Anda.</p>
        </div>

        <?= tampilFlash() ?>

        <div class="grid grid-2">
            <div class="card">
                <h3 class="mb-2">Informasi Pribadi</h3>
                <form method="POST" action="<?= url('proses/profil.php') ?>" id="form-profil">
                    <?= csrfField() ?>
                    <input type="hidden" name="aksi" value="profil">
                    <div class="form-group">
                        <label for="nama">Nama Lengkap</label>
                        <input class="input" type="text" id="nama" name="nama" maxlength="50" value="<?= e($penyewa['nama']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input class="input" type="email" id="email" name="email" maxlength="80" value="<?= e($penyewa['email']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="no_telepon">Nomor Telepon / WhatsApp</label>
                        <input class="input" type="tel" id="no_telepon" name="no_telepon" maxlength="20" value="<?= e($penyewa['no_telepon']) ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary" id="btn-simpan-profil">Simpan Perubahan</button>
                </form>
            </div>

            <div class="card">
                <h3 class="mb-2">Ubah Password</h3>
                <form method="POST" action="<?= url('proses/profil.php') ?>" id="form-password">
                    <?= csrfField() ?>
                    <input type="hidden" name="aksi" value="password">
                    <div class="form-group">
                        <label for="password_lama">Password Saat Ini</label>
                        <input class="input" type="password" id="password_lama" name="password_lama" required>
                    </div>
                    <div class="form-group">
                        <label for="password_baru">Password Baru</label>
                        <input class="input" type="password" id="password_baru" name="password_baru" minlength="8" maxlength="72" required>
                        <div class="hint">Minimal 8 karakter.</div>
                    </div>
                    <div class="form-group">
                        <label for="konfirmasi_password">Konfirmasi Password Baru</label>
                        <input class="input" type="password" id="konfirmasi_password" name="konfirmasi_password" minlength="8" maxlength="72" required>
                    </div>
                    <button type="submit" class="btn btn-accent" id="btn-ubah-password">Perbarui Password</button>
                </form>
            </div>
        </div>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
