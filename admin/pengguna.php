<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$superadmin = wajibPeran('superadmin');
prosesKedaluwarsa($pdo);

$fPeran = trim((string) ($_GET['peran'] ?? ''));
$fStatus = trim((string) ($_GET['status'] ?? ''));
$q = trim((string) ($_GET['q'] ?? ''));
$editId = trim((string) ($_GET['edit'] ?? ''));

$where = [];
$params = [];
if (in_array($fPeran, ['penyewa', 'admin', 'superadmin'], true)) {
    $where[] = 'peran = :prn';
    $params[':prn'] = $fPeran;
}
if (in_array($fStatus, ['aktif', 'nonaktif'], true)) {
    $where[] = 'status_akun = :st';
    $params[':st'] = $fStatus;
}
if ($q !== '') {
    $where[] = '(nama LIKE :q1 OR email LIKE :q2 OR no_telepon LIKE :q3)';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
    $params[':q3'] = '%' . $q . '%';
}

$sql = "SELECT id_pengguna, nama, email, no_telepon, peran, status_akun, dibuat_pada, diperbarui_pada
        FROM pengguna"
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . " ORDER BY FIELD(peran,'superadmin','admin','penyewa'), dibuat_pada DESC";

$st = $pdo->prepare($sql);
$st->execute($params);
$penggunaList = $st->fetchAll();

$ringkas = $pdo->query("SELECT
    SUM(peran = 'penyewa') AS penyewa,
    SUM(peran = 'admin') AS admin,
    SUM(peran = 'superadmin') AS superadmin,
    SUM(status_akun = 'nonaktif') AS nonaktif
    FROM pengguna")->fetch();

$editUser = null;
if ($editId !== '') {
    $stE = $pdo->prepare("SELECT id_pengguna, nama, email, no_telepon, peran, status_akun FROM pengguna WHERE id_pengguna = ? LIMIT 1");
    $stE->execute([$editId]);
    $editUser = $stE->fetch() ?: null;
}

$judul = 'Manajemen Pengguna';
$menu = 'pengguna';
require __DIR__ . '/../includes/admin_atas.php';
?>
<div class="admin-hero">
    <div>
        <span class="eyebrow">Khusus Superadmin</span>
        <h1>Manajemen Akun &amp; Peran Pengguna</h1>
        <p class="muted">Buat akun admin/superadmin, ubah peran pengelola, atau aktifkan dan nonaktifkan akun pengguna.</p>
    </div>
    <button type="button" class="btn btn-primary" data-modal="modal-tambah-admin" id="btn-tambah-admin">
        <span class="material-symbols-outlined">person_add</span>Tambah Admin / Superadmin
    </button>
</div>

<div class="grid grid-4 mb-3">
    <div class="stat"><div class="stat-top"><span class="stat-label">Penyewa</span><span class="stat-icon"><span class="material-symbols-outlined">group</span></span></div><div class="stat-value"><?= (int) ($ringkas['penyewa'] ?? 0) ?></div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Admin</span><span class="stat-icon blue"><span class="material-symbols-outlined">badge</span></span></div><div class="stat-value"><?= (int) ($ringkas['admin'] ?? 0) ?></div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Superadmin</span><span class="stat-icon orange"><span class="material-symbols-outlined">shield_person</span></span></div><div class="stat-value"><?= (int) ($ringkas['superadmin'] ?? 0) ?></div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Akun Nonaktif</span><span class="stat-icon red"><span class="material-symbols-outlined">person_off</span></span></div><div class="stat-value"><?= (int) ($ringkas['nonaktif'] ?? 0) ?></div></div>
</div>

<div class="card mb-3">
    <form method="GET" class="toolbar">
        <input class="input" name="q" value="<?= e($q) ?>" placeholder="Cari nama, email, telepon…" style="min-width:240px">
        <select class="input" name="peran">
            <option value="">Semua Peran</option>
            <option value="penyewa" <?= $fPeran === 'penyewa' ? 'selected' : '' ?>>Penyewa</option>
            <option value="admin" <?= $fPeran === 'admin' ? 'selected' : '' ?>>Admin</option>
            <option value="superadmin" <?= $fPeran === 'superadmin' ? 'selected' : '' ?>>Superadmin</option>
        </select>
        <select class="input" name="status">
            <option value="">Semua Status</option>
            <option value="aktif" <?= $fStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="nonaktif" <?= $fStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <button class="btn btn-outline">Filter</button>
        <?php if ($q !== '' || $fPeran !== '' || $fStatus !== ''): ?><a href="<?= url('admin/pengguna.php') ?>" class="btn btn-ghost">Reset</a><?php endif; ?>
    </form>
</div>

<?php if ($editUser): ?>
    <div class="card mb-3" style="border-color:var(--primary)">
        <div class="card-head">
            <h3>Ubah Akun: <?= e($editUser['nama']) ?></h3>
            <a href="<?= url('admin/pengguna.php') ?>" class="btn btn-ghost btn-sm">Batal</a>
        </div>
        <form method="POST" action="<?= url('proses/pengguna.php') ?>">
            <?= csrfField() ?>
            <input type="hidden" name="aksi" value="ubah">
            <input type="hidden" name="id_pengguna" value="<?= e($editUser['id_pengguna']) ?>">
            <div class="grid grid-2">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input class="input" name="nama" maxlength="50" value="<?= e($editUser['nama']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input class="input" type="email" name="email" maxlength="80" value="<?= e($editUser['email']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Nomor Telepon</label>
                    <input class="input" name="no_telepon" maxlength="20" value="<?= e($editUser['no_telepon']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Peran</label>
                    <select class="input" name="peran">
                        <option value="penyewa" <?= $editUser['peran'] === 'penyewa' ? 'selected' : '' ?>>Penyewa</option>
                        <option value="admin" <?= $editUser['peran'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="superadmin" <?= $editUser['peran'] === 'superadmin' ? 'selected' : '' ?>>Superadmin</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Reset Password (opsional)</label>
                <input class="input" type="password" name="password_baru" minlength="8" maxlength="72" placeholder="Kosongkan jika tidak ingin mengganti password">
            </div>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>
<?php endif; ?>

<div class="card card-flush">
    <?php if ($penggunaList): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Nama</th><th>Kontak</th><th>Peran</th><th>Status</th><th>Terdaftar</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($penggunaList as $u):
                        $diriSendiri = $u['id_pengguna'] === $superadmin['id_pengguna']; ?>
                        <tr>
                            <td>
                                <strong><?= e($u['nama']) ?></strong>
                                <?php if ($diriSendiri): ?><span class="small muted">(Anda)</span><?php endif; ?>
                            </td>
                            <td><?= e($u['email']) ?><div class="small muted"><?= e($u['no_telepon']) ?></div></td>
                            <td><?= badge($u['peran']) ?></td>
                            <td><?= badge($u['status_akun']) ?></td>
                            <td class="small muted"><?= e(tglIndo($u['dibuat_pada'])) ?></td>
                            <td class="text-right">
                                <div class="flex" style="justify-content:flex-end">
                                    <a href="<?= url('admin/pengguna.php?edit=' . urlencode($u['id_pengguna'])) ?>" class="btn btn-outline btn-sm">Ubah</a>
                                    <?php if (!$diriSendiri): ?>
                                        <form method="POST" action="<?= url('proses/pengguna.php') ?>">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="aksi" value="status">
                                            <input type="hidden" name="id_pengguna" value="<?= e($u['id_pengguna']) ?>">
                                            <button type="submit" class="btn btn-sm <?= $u['status_akun'] === 'aktif' ? 'btn-danger' : 'btn-primary' ?>">
                                                <?= $u['status_akun'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty"><span class="material-symbols-outlined">manage_accounts</span>Tidak ada pengguna ditemukan.</div>
    <?php endif; ?>
</div>

<div class="modal" id="modal-tambah-admin">
    <div class="modal-box">
        <div class="flex-between mb-2">
            <h3>Buat Akun Pengelola Baru</h3>
            <button type="button" class="btn btn-ghost btn-sm" data-close><span class="material-symbols-outlined">close</span></button>
        </div>
        <form method="POST" action="<?= url('proses/pengguna.php') ?>">
            <?= csrfField() ?>
            <input type="hidden" name="aksi" value="tambah">
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input class="input" name="nama" maxlength="50" required>
            </div>
            <div class="grid grid-2">
                <div class="form-group">
                    <label>Email</label>
                    <input class="input" type="email" name="email" maxlength="80" required>
                </div>
                <div class="form-group">
                    <label>Nomor Telepon</label>
                    <input class="input" type="tel" name="no_telepon" maxlength="20" required>
                </div>
            </div>
            <div class="form-group">
                <label>Peran Akun</label>
                <select class="input" name="peran" required>
                    <option value="admin">Admin</option>
                    <option value="superadmin">Superadmin</option>
                </select>
            </div>
            <div class="grid grid-2">
                <div class="form-group">
                    <label>Password</label>
                    <input class="input" type="password" name="password" minlength="8" maxlength="72" required>
                </div>
                <div class="form-group">
                    <label>Konfirmasi Password</label>
                    <input class="input" type="password" name="konfirmasi_password" minlength="8" maxlength="72" required>
                </div>
            </div>
            <div class="flex" style="justify-content:flex-end">
                <button type="button" class="btn btn-ghost" data-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Akun</button>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/admin_bawah.php'; ?>
