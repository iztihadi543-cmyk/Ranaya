<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$admin = wajibPeran('admin', 'superadmin');
prosesKedaluwarsa($pdo);

$q = trim((string) ($_GET['q'] ?? ''));
$fKat = trim((string) ($_GET['kategori'] ?? ''));
$fStatus = trim((string) ($_GET['status'] ?? ''));
$editId = trim((string) ($_GET['edit'] ?? ''));

$kategoriList = $pdo->query("SELECT * FROM kategori ORDER BY nama_kategori ASC")->fetchAll();
$kategoriAktif = array_filter($kategoriList, fn($k) => $k['status_kategori'] === 'aktif');

$where = [];
$params = [];
if ($q !== '') {
    $where[] = '(b.nama_barang LIKE :q1 OR b.deskripsi LIKE :q2)';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
}
if ($fKat !== '') {
    $where[] = 'b.id_kategori = :kat';
    $params[':kat'] = $fKat;
}
if (in_array($fStatus, ['aktif', 'nonaktif'], true)) {
    $where[] = 'b.status_barang = :st';
    $params[':st'] = $fStatus;
}

$sql = "SELECT b.*, k.nama_kategori,
        (SELECT COUNT(*) FROM unit_barang u WHERE u.id_barang = b.id_barang AND u.status_unit <> 'nonaktif') AS total_unit,
        (SELECT COUNT(*) FROM unit_barang u WHERE u.id_barang = b.id_barang AND u.kondisi = 'baik' AND u.status_unit = 'tersedia') AS unit_tersedia
        FROM barang b
        JOIN kategori k ON k.id_kategori = b.id_kategori"
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . " ORDER BY b.dibuat_pada DESC";

$st = $pdo->prepare($sql);
$st->execute($params);
$produk = $st->fetchAll();

$editData = null;
if ($editId !== '') {
    $stE = $pdo->prepare("SELECT * FROM barang WHERE id_barang = ? LIMIT 1");
    $stE->execute([$editId]);
    $editData = $stE->fetch() ?: null;
}

$judul = 'Kelola Produk';
$menu = 'barang';
require __DIR__ . '/../includes/admin_atas.php';
?>
<div class="admin-hero">
    <div>
        <span class="eyebrow">Inventaris</span>
        <h1>Kelola Produk Peralatan</h1>
        <p class="muted">Atur katalog perlengkapan, tarif sewa harian, dan gambar produk. Stok fisik dikelola per unit di menu Unit Fisik.</p>
    </div>
    <button type="button" class="btn btn-primary" data-modal="modal-tambah-barang" id="btn-tambah-barang">
        <span class="material-symbols-outlined">add</span>Tambah Produk
    </button>
</div>

<div class="card mb-3">
    <form method="GET" class="toolbar">
        <input class="input" name="q" value="<?= e($q) ?>" placeholder="Cari nama produk…" style="min-width:220px">
        <select class="input" name="kategori">
            <option value="">Semua Kategori</option>
            <?php foreach ($kategoriList as $k): ?>
                <option value="<?= e($k['id_kategori']) ?>" <?= $fKat === $k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="input" name="status">
            <option value="">Semua Status</option>
            <option value="aktif" <?= $fStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="nonaktif" <?= $fStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <button class="btn btn-outline">Filter</button>
        <?php if ($q !== '' || $fKat !== '' || $fStatus !== ''): ?><a href="<?= url('admin/barang.php') ?>" class="btn btn-ghost">Reset</a><?php endif; ?>
    </form>
</div>

<?php if ($editData): ?>
    <div class="card mb-3" style="border-color:var(--primary)">
        <div class="card-head">
            <h3>Edit Produk: <?= e($editData['nama_barang']) ?></h3>
            <a href="<?= url('admin/barang.php') ?>" class="btn btn-ghost btn-sm">Batal</a>
        </div>
        <form method="POST" action="<?= url('proses/barang.php') ?>" enctype="multipart/form-data">
            <?= csrfField() ?>
            <input type="hidden" name="aksi" value="ubah">
            <input type="hidden" name="id_barang" value="<?= e($editData['id_barang']) ?>">
            <div class="grid grid-2">
                <div class="form-group">
                    <label>Nama Produk</label>
                    <input class="input" name="nama_barang" maxlength="40" value="<?= e($editData['nama_barang']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Kategori</label>
                    <select class="input" name="id_kategori" required>
                        <?php foreach ($kategoriList as $k): ?>
                            <option value="<?= e($k['id_kategori']) ?>" <?= $editData['id_kategori'] === $k['id_kategori'] ? 'selected' : '' ?>>
                                <?= e($k['nama_kategori']) ?><?= $k['status_kategori'] === 'nonaktif' ? ' (Nonaktif)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Harga Sewa / Hari (Rp)</label>
                    <input class="input" type="number" name="harga_sewa_per_hari" min="1000" step="500" value="<?= (int) $editData['harga_sewa_per_hari'] ?>" required>
                </div>
                <div class="form-group">
                    <label>Status Produk</label>
                    <select class="input" name="status_barang">
                        <option value="aktif" <?= $editData['status_barang'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= $editData['status_barang'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Deskripsi</label>
                <input class="input" name="deskripsi" maxlength="120" value="<?= e($editData['deskripsi'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Ganti Foto Produk (opsional)</label>
                <div class="flex">
                    <img src="<?= e(gambarBarang($editData['foto'])) ?>" alt="" style="width:64px;height:48px;object-fit:cover;border-radius:8px;border:1px solid var(--line)">
                    <input class="input" type="file" name="foto" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="hint">JPG/PNG/WEBP maksimal 2 MB. Kosongkan jika tidak ingin mengganti foto.</div>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </form>
    </div>
<?php endif; ?>

<div class="card card-flush">
    <?php if ($produk): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Produk</th><th>Kategori</th><th>Tarif/hari</th><th>Unit Fisik</th><th>Status</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($produk as $b): ?>
                        <tr>
                            <td>
                                <div class="flex">
                                    <img class="thumb" src="<?= e(gambarBarang($b['foto'])) ?>" alt="">
                                    <div>
                                        <strong><?= e($b['nama_barang']) ?></strong>
                                        <div class="small muted"><?= e($b['deskripsi'] ?: '-') ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?= e($b['nama_kategori']) ?></td>
                            <td class="fw-bold"><?= rupiah($b['harga_sewa_per_hari']) ?></td>
                            <td>
                                <a href="<?= url('admin/unit.php?barang=' . urlencode($b['id_barang'])) ?>" class="fw-bold">
                                    <?= (int) $b['unit_tersedia'] ?> tersedia / <?= (int) $b['total_unit'] ?> unit
                                </a>
                            </td>
                            <td><?= badge($b['status_barang']) ?></td>
                            <td class="text-right">
                                <div class="flex" style="justify-content:flex-end">
                                    <a href="<?= url('admin/unit.php?barang=' . urlencode($b['id_barang'])) ?>" class="btn btn-ghost btn-sm">Kelola Unit</a>
                                    <a href="<?= url('admin/barang.php?edit=' . urlencode($b['id_barang'])) ?>" class="btn btn-outline btn-sm">Ubah</a>
                                    <form method="POST" action="<?= url('proses/barang.php') ?>">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="aksi" value="status">
                                        <input type="hidden" name="id_barang" value="<?= e($b['id_barang']) ?>">
                                        <button type="submit" class="btn btn-sm <?= $b['status_barang'] === 'aktif' ? 'btn-danger' : 'btn-primary' ?>">
                                            <?= $b['status_barang'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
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
        <div class="empty"><span class="material-symbols-outlined">inventory_2</span>Belum ada produk.</div>
    <?php endif; ?>
</div>

<div class="modal" id="modal-tambah-barang">
    <div class="modal-box">
        <div class="flex-between mb-2">
            <h3>Tambah Produk Baru</h3>
            <button type="button" class="btn btn-ghost btn-sm" data-close><span class="material-symbols-outlined">close</span></button>
        </div>
        <?php if (!$kategoriAktif): ?>
            <div class="alert alert-warning">Buat kategori aktif terlebih dahulu sebelum menambah produk.</div>
        <?php else: ?>
            <form method="POST" action="<?= url('proses/barang.php') ?>" enctype="multipart/form-data">
                <?= csrfField() ?>
                <input type="hidden" name="aksi" value="tambah">
                <div class="form-group">
                    <label>Nama Produk</label>
                    <input class="input" name="nama_barang" maxlength="40" required placeholder="Contoh: Tenda Dome 4 Orang">
                    <div class="hint">Maksimal 40 karakter.</div>
                </div>
                <div class="grid grid-2">
                    <div class="form-group">
                        <label>Kategori</label>
                        <select class="input" name="id_kategori" required>
                            <option value="">-- Pilih Kategori --</option>
                            <?php foreach ($kategoriAktif as $k): ?>
                                <option value="<?= e($k['id_kategori']) ?>"><?= e($k['nama_kategori']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Harga Sewa / Hari (Rp)</label>
                        <input class="input" type="number" name="harga_sewa_per_hari" min="1000" step="500" required placeholder="45000">
                    </div>
                </div>
                <div class="form-group">
                    <label>Deskripsi Singkat</label>
                    <input class="input" name="deskripsi" maxlength="120" placeholder="Spesifikasi ringkas (maksimal 120 karakter)…">
                </div>
                <div class="form-group">
                    <label>Foto Produk</label>
                    <input class="input" type="file" name="foto" accept="image/jpeg,image/png,image/webp" required>
                    <div class="hint">Format JPG, PNG, atau WEBP, maksimal 2 MB.</div>
                </div>
                <div class="flex" style="justify-content:flex-end">
                    <button type="button" class="btn btn-ghost" data-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Produk</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/admin_bawah.php'; ?>
