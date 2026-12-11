<?php
/*
|--------------------------------------------------------------------------
| Halaman Kelola Kategori (READ & Form CRUD)
|--------------------------------------------------------------------------
| Bagian atas  : Back-end (cek akses, filter $_GET, query SELECT ke database)
| Bagian bawah : Front-end (tabel daftar kategori & form POST ke proses/kategori.php)
*/

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$admin = wajibPeran('admin', 'superadmin');
prosesKedaluwarsa($pdo);

// Ambil parameter pencarian (?q=...) dan ID edit (?edit=...) dari URL
$q = trim((string) ($_GET['q'] ?? ''));
$editId = trim((string) ($_GET['edit'] ?? ''));

// Susun filter WHERE dinamis dengan named placeholder agar aman dari SQL Injection
$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(k.nama_kategori LIKE :q1 OR k.deskripsi LIKE :q2)';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
}

// READ: Ambil daftar kategori beserta jumlah produk, jumlah unit fisik, dan nama admin pembaru
$sql = "SELECT k.*,
        (SELECT COUNT(*) FROM barang b WHERE b.id_kategori = k.id_kategori) AS jumlah_produk,
        (SELECT COUNT(*) FROM unit_barang u JOIN barang b ON b.id_barang = u.id_barang WHERE b.id_kategori = k.id_kategori AND u.status_unit <> 'nonaktif') AS jumlah_unit,
        p.nama AS nama_pembaru
        FROM kategori k
        LEFT JOIN pengguna p ON p.id_pengguna = k.diperbarui_oleh"
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . " ORDER BY k.nama_kategori ASC";

$st = $pdo->prepare($sql);
$st->execute($params);
$kategori = $st->fetchAll(); // Hasil query diubah menjadi array asosiatif PHP

// READ (1 baris): Ambil data lama kategori jika sedang membuka mode edit (?edit=<id>)
$editData = null;
if ($editId !== '') {
    $stE = $pdo->prepare("SELECT * FROM kategori WHERE id_kategori = ? LIMIT 1");
    $stE->execute([$editId]);
    $editData = $stE->fetch() ?: null;
}

$judul = 'Kelola Kategori';
$menu = 'kategori';
// Memuat layout atas admin beserta tampilan notifikasi flash dari session
require __DIR__ . '/../includes/admin_atas.php';
?>
<div class="admin-hero">
    <div>
        <span class="eyebrow">Inventaris</span>
        <h1>Kategori Peralatan</h1>
        <p class="muted">Kelola pengelompokan produk perlengkapan outdoor Ranaya.</p>
    </div>
    <button type="button" class="btn btn-primary" data-modal="modal-tambah-kategori" id="btn-tambah-kategori">
        <span class="material-symbols-outlined">add</span>Tambah Kategori
    </button>
</div>

<div class="card mb-3">
    <form method="GET" class="toolbar">
        <input class="input" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau deskripsi kategori…" style="min-width:260px">
        <button class="btn btn-outline">Cari</button>
        <?php if ($q !== ''): ?><a href="<?= url('admin/kategori.php') ?>" class="btn btn-ghost">Reset</a><?php endif; ?>
    </form>
</div>

<!-- [FORM UPDATE] Muncul saat ?edit=<id> aktif; kirim POST aksi=ubah ke proses/kategori.php -->
<?php if ($editData): ?>
    <div class="card mb-3" style="border-color:var(--primary)">
        <div class="card-head">
            <h3>Edit Kategori: <?= e($editData['nama_kategori']) ?></h3>
            <a href="<?= url('admin/kategori.php') ?>" class="btn btn-ghost btn-sm">Batal</a>
        </div>
        <form method="POST" action="<?= url('proses/kategori.php') ?>">
            <?= csrfField() ?>
            <input type="hidden" name="aksi" value="ubah">
            <input type="hidden" name="id_kategori" value="<?= e($editData['id_kategori']) ?>">
            <div class="grid grid-2">
                <div class="form-group">
                    <label for="edit_nama">Nama Kategori</label>
                    <input class="input" id="edit_nama" name="nama_kategori" maxlength="30" value="<?= e($editData['nama_kategori']) ?>" required>
                </div>
                <div class="form-group">
                    <label for="edit_status">Status</label>
                    <select class="input" id="edit_status" name="status_kategori">
                        <option value="aktif" <?= $editData['status_kategori'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= $editData['status_kategori'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label for="edit_deskripsi">Deskripsi Singkat</label>
                <input class="input" id="edit_deskripsi" name="deskripsi" maxlength="100" value="<?= e($editData['deskripsi'] ?? '') ?>">
            </div>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>
<?php endif; ?>

<!-- [TABEL READ] Loop foreach array $kategori dari DB; semua teks dibungkus e() (anti-XSS) -->
<div class="card card-flush">
    <?php if ($kategori): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Nama Kategori</th><th>Deskripsi</th><th>Produk</th><th>Unit Fisik</th><th>Status</th><th>Diperbarui</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($kategori as $k): ?>
                        <tr>
                            <td><strong><?= e($k['nama_kategori']) ?></strong></td>
                            <td class="muted"><?= e($k['deskripsi'] ?: '-') ?></td>
                            <td><?= (int) $k['jumlah_produk'] ?> produk</td>
                            <td><?= (int) $k['jumlah_unit'] ?> unit</td>
                            <td><?= badge($k['status_kategori']) ?></td>
                            <td class="small muted"><?= e($k['nama_pembaru'] ?? '-') ?><br><?= e(tglIndo($k['diperbarui_pada'], true)) ?></td>
                            <td class="text-right">
                                <div class="flex" style="justify-content:flex-end">
                                    <!-- Tombol Ubah -> kirim GET ?edit=<id> untuk memuat form edit -->
                                    <a href="<?= url('admin/kategori.php?edit=' . urlencode($k['id_kategori'])) ?>" class="btn btn-outline btn-sm">Ubah</a>
                                    <!-- [FORM SOFT DELETE] Kirim POST aksi=status untuk Nonaktifkan / Aktifkan -->
                                    <form method="POST" action="<?= url('proses/kategori.php') ?>">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="aksi" value="status">
                                        <input type="hidden" name="id_kategori" value="<?= e($k['id_kategori']) ?>">
                                        <button type="submit" class="btn btn-sm <?= $k['status_kategori'] === 'aktif' ? 'btn-danger' : 'btn-primary' ?>">
                                            <?= $k['status_kategori'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty"><span class="material-symbols-outlined">category</span>Belum ada kategori terdaftar.</div>
    <?php endif; ?>
</div>

<!-- [FORM CREATE] Modal tambah baru; kirim POST aksi=tambah + token CSRF ke proses/kategori.php -->
<div class="modal" id="modal-tambah-kategori">
    <div class="modal-box">
        <div class="flex-between mb-2">
            <h3>Tambah Kategori Baru</h3>
            <button type="button" class="btn btn-ghost btn-sm" data-close><span class="material-symbols-outlined">close</span></button>
        </div>
        <form method="POST" action="<?= url('proses/kategori.php') ?>">
            <?= csrfField() ?>
            <input type="hidden" name="aksi" value="tambah">
            <div class="form-group">
                <label for="nama_kategori">Nama Kategori</label>
                <input class="input" id="nama_kategori" name="nama_kategori" maxlength="30" required placeholder="Contoh: Tenda Camping">
                <div class="hint">Maksimal 30 karakter.</div>
            </div>
            <div class="form-group">
                <label for="deskripsi">Deskripsi (opsional)</label>
                <input class="input" id="deskripsi" name="deskripsi" maxlength="100" placeholder="Keterangan singkat kategori…">
            </div>
            <div class="flex" style="justify-content:flex-end">
                <button type="button" class="btn btn-ghost" data-close>Batal</button>
                <button type="submit" class="btn btn-primary">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/../includes/admin_bawah.php'; ?>
