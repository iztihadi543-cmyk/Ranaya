<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$admin = wajibPeran('admin', 'superadmin');
prosesKedaluwarsa($pdo);

$fBarang = trim((string) ($_GET['barang'] ?? ''));
$fKondisi = trim((string) ($_GET['kondisi'] ?? ''));
$fStatus = trim((string) ($_GET['status'] ?? ''));
$q = trim((string) ($_GET['q'] ?? ''));
$editId = trim((string) ($_GET['edit'] ?? ''));
$riwayatId = trim((string) ($_GET['riwayat'] ?? ''));

$daftarBarang = $pdo->query("SELECT b.id_barang, b.nama_barang, b.status_barang
                             FROM barang b ORDER BY b.nama_barang ASC")->fetchAll();

$where = [];
$params = [];
if ($fBarang !== '') {
    $where[] = 'u.id_barang = :brg';
    $params[':brg'] = $fBarang;
}
if (in_array($fKondisi, ['baik', 'rusak', 'perlu_perawatan'], true)) {
    $where[] = 'u.kondisi = :knd';
    $params[':knd'] = $fKondisi;
}
if (in_array($fStatus, ['tersedia', 'disewa', 'perawatan', 'nonaktif'], true)) {
    $where[] = 'u.status_unit = :st';
    $params[':st'] = $fStatus;
}
if ($q !== '') {
    $where[] = '(u.kode_unit LIKE :q1 OR b.nama_barang LIKE :q2)';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
}

$sql = "SELECT u.*, b.nama_barang,
        (SELECT COUNT(*) FROM alokasi_unit a WHERE a.id_unit = u.id_unit AND a.status_alokasi IN ('ditahan','aktif')) AS alokasi_berjalan
        FROM unit_barang u
        JOIN barang b ON b.id_barang = u.id_barang"
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . " ORDER BY b.nama_barang ASC, u.kode_unit ASC";
$st = $pdo->prepare($sql);
$st->execute($params);
$unitList = $st->fetchAll();

$ringkas = $pdo->query("SELECT
    COUNT(*) AS total,
    SUM(kondisi = 'baik' AND status_unit = 'tersedia') AS tersedia,
    SUM(status_unit = 'disewa') AS disewa,
    SUM(status_unit = 'perawatan' OR kondisi <> 'baik') AS perawatan
    FROM unit_barang WHERE status_unit <> 'nonaktif'")->fetch();

$editUnit = null;
if ($editId !== '') {
    $stE = $pdo->prepare("SELECT u.*, b.nama_barang FROM unit_barang u JOIN barang b ON b.id_barang = u.id_barang WHERE u.id_unit = ? LIMIT 1");
    $stE->execute([$editId]);
    $editUnit = $stE->fetch() ?: null;
}

$riwayatUnit = null;
$riwayatLog = [];
if ($riwayatId !== '') {
    $stR = $pdo->prepare("SELECT u.*, b.nama_barang FROM unit_barang u JOIN barang b ON b.id_barang = u.id_barang WHERE u.id_unit = ? LIMIT 1");
    $stR->execute([$riwayatId]);
    $riwayatUnit = $stR->fetch() ?: null;
    if ($riwayatUnit) {
        $stLog = $pdo->prepare("SELECT a.status_alokasi, a.dibuat_pada, p.id_pesanan, p.kode_pesanan, p.tanggal_mulai, p.tanggal_selesai,
                                       pgn.nama AS nama_penyewa, pg.waktu_pengambilan, pg.kondisi_keluar,
                                       pk.waktu_dikembalikan, pk.kondisi_kembali, pk.catatan_kondisi, pk.total_denda
                                FROM alokasi_unit a
                                JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
                                JOIN pesanan p ON p.id_pesanan = d.id_pesanan
                                JOIN pengguna pgn ON pgn.id_pengguna = p.id_pengguna
                                LEFT JOIN pengambilan pg ON pg.id_alokasi = a.id_alokasi
                                LEFT JOIN pengembalian pk ON pk.id_alokasi = a.id_alokasi
                                WHERE a.id_unit = ?
                                ORDER BY a.dibuat_pada DESC");
        $stLog->execute([$riwayatId]);
        $riwayatLog = $stLog->fetchAll();
    }
}

$judul = 'Unit Alat & Fisik';
$menu = 'unit';
require __DIR__ . '/../includes/admin_atas.php';
?>
<div class="admin-hero">
    <div>
        <span class="eyebrow">Inventaris Fisik</span>
        <h1>Manajemen Unit Alat &amp; Kondisi</h1>
        <p class="muted">Setiap peralatan dilacak per unit fisik. Unit rusak atau perlu perawatan tidak ditawarkan sebagai stok tersedia.</p>
    </div>
    <button type="button" class="btn btn-primary" data-modal="modal-tambah-unit" id="btn-tambah-unit">
        <span class="material-symbols-outlined">add</span>Tambah Unit Fisik
    </button>
</div>

<div class="grid grid-4 mb-3">
    <div class="stat"><div class="stat-top"><span class="stat-label">Total Unit Aktif</span><span class="stat-icon"><span class="material-symbols-outlined">qr_code_2</span></span></div><div class="stat-value"><?= (int) ($ringkas['total'] ?? 0) ?></div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Siap Disewa</span><span class="stat-icon"><span class="material-symbols-outlined">check_circle</span></span></div><div class="stat-value"><?= (int) ($ringkas['tersedia'] ?? 0) ?></div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Sedang Disewa</span><span class="stat-icon blue"><span class="material-symbols-outlined">hiking</span></span></div><div class="stat-value"><?= (int) ($ringkas['disewa'] ?? 0) ?></div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Perawatan / Rusak</span><span class="stat-icon orange"><span class="material-symbols-outlined">build</span></span></div><div class="stat-value"><?= (int) ($ringkas['perawatan'] ?? 0) ?></div></div>
</div>

<div class="card mb-3">
    <form method="GET" class="toolbar">
        <input class="input" name="q" value="<?= e($q) ?>" placeholder="Cari kode unit atau produk…" style="min-width:200px">
        <select class="input" name="barang">
            <option value="">Semua Produk</option>
            <?php foreach ($daftarBarang as $db): ?>
                <option value="<?= e($db['id_barang']) ?>" <?= $fBarang === $db['id_barang'] ? 'selected' : '' ?>><?= e($db['nama_barang']) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="input" name="kondisi">
            <option value="">Semua Kondisi</option>
            <option value="baik" <?= $fKondisi === 'baik' ? 'selected' : '' ?>>Baik</option>
            <option value="perlu_perawatan" <?= $fKondisi === 'perlu_perawatan' ? 'selected' : '' ?>>Perlu Perawatan</option>
            <option value="rusak" <?= $fKondisi === 'rusak' ? 'selected' : '' ?>>Rusak</option>
        </select>
        <select class="input" name="status">
            <option value="">Semua Status</option>
            <option value="tersedia" <?= $fStatus === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
            <option value="disewa" <?= $fStatus === 'disewa' ? 'selected' : '' ?>>Disewa</option>
            <option value="perawatan" <?= $fStatus === 'perawatan' ? 'selected' : '' ?>>Perawatan</option>
            <option value="nonaktif" <?= $fStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <button class="btn btn-outline">Filter</button>
        <?php if ($q !== '' || $fBarang !== '' || $fKondisi !== '' || $fStatus !== ''): ?>
            <a href="<?= url('admin/unit.php') ?>" class="btn btn-ghost">Reset</a>
        <?php endif; ?>
    </form>
</div>

<?php if ($editUnit): ?>
    <div class="card mb-3" style="border-color:var(--primary)">
        <div class="card-head">
            <h3>Perbarui Unit: <code><?= e($editUnit['kode_unit']) ?></code> (<?= e($editUnit['nama_barang']) ?>)</h3>
            <a href="<?= url('admin/unit.php') ?>" class="btn btn-ghost btn-sm">Tutup</a>
        </div>
        <form method="POST" action="<?= url('proses/unit.php') ?>">
            <?= csrfField() ?>
            <input type="hidden" name="aksi" value="ubah">
            <input type="hidden" name="id_unit" value="<?= e($editUnit['id_unit']) ?>">
            <div class="grid grid-3">
                <div class="form-group">
                    <label>Kode Unit</label>
                    <input class="input" name="kode_unit" maxlength="15" value="<?= e($editUnit['kode_unit']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Kondisi Fisik</label>
                    <select class="input" name="kondisi">
                        <option value="baik" <?= $editUnit['kondisi'] === 'baik' ? 'selected' : '' ?>>Baik</option>
                        <option value="perlu_perawatan" <?= $editUnit['kondisi'] === 'perlu_perawatan' ? 'selected' : '' ?>>Perlu Perawatan</option>
                        <option value="rusak" <?= $editUnit['kondisi'] === 'rusak' ? 'selected' : '' ?>>Rusak</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status Unit</label>
                    <select class="input" name="status_unit">
                        <option value="tersedia" <?= $editUnit['status_unit'] === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                        <option value="perawatan" <?= $editUnit['status_unit'] === 'perawatan' ? 'selected' : '' ?>>Perawatan</option>
                        <option value="disewa" <?= $editUnit['status_unit'] === 'disewa' ? 'selected' : '' ?>>Disewa</option>
                        <option value="nonaktif" <?= $editUnit['status_unit'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Catatan Kondisi / Perawatan</label>
                <textarea class="input" name="catatan_kondisi" maxlength="500"><?= e($editUnit['catatan_kondisi'] ?? '') ?></textarea>
                <div class="hint">Jika kondisi bukan "Baik", status otomatis dialihkan dari "Tersedia" ke "Perawatan".</div>
            </div>
            <button type="submit" class="btn btn-primary">Simpan Perubahan Unit</button>
        </form>
    </div>
<?php endif; ?>

<?php if ($riwayatUnit): ?>
    <div class="card mb-3" style="border-color:var(--secondary)">
        <div class="card-head">
            <h3>Riwayat Penggunaan Unit <code><?= e($riwayatUnit['kode_unit']) ?></code> · <?= e($riwayatUnit['nama_barang']) ?></h3>
            <a href="<?= url('admin/unit.php') ?>" class="btn btn-ghost btn-sm">Tutup</a>
        </div>
        <?php if ($riwayatLog): ?>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Pesanan</th><th>Penyewa</th><th>Periode</th><th>Alokasi</th><th>Kondisi Keluar</th><th>Kondisi Kembali</th></tr></thead>
                    <tbody>
                        <?php foreach ($riwayatLog as $rl): ?>
                            <tr>
                                <td><a href="<?= url('admin/pesanan.php?id=' . urlencode($rl['id_pesanan'])) ?>"><strong><?= e($rl['kode_pesanan']) ?></strong></a></td>
                                <td><?= e($rl['nama_penyewa']) ?></td>
                                <td><?= e(tglIndo($rl['tanggal_mulai'])) ?> – <?= e(tglIndo($rl['tanggal_selesai'])) ?></td>
                                <td><?= badge($rl['status_alokasi']) ?></td>
                                <td><?= $rl['waktu_pengambilan'] ? badge($rl['kondisi_keluar']) . ' <span class="small muted">' . e(tglIndo($rl['waktu_pengambilan'], true)) . '</span>' : '-' ?></td>
                                <td>
                                    <?php if ($rl['waktu_dikembalikan']): ?>
                                        <?= badge($rl['kondisi_kembali']) ?> <span class="small muted"><?= e(tglIndo($rl['waktu_dikembalikan'], true)) ?></span>
                                        <?php if ($rl['catatan_kondisi']): ?><div class="small muted"><?= e($rl['catatan_kondisi']) ?></div><?php endif; ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="muted">Unit ini belum pernah dialokasikan ke pesanan mana pun.</p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="card card-flush">
    <?php if ($unitList): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Kode Unit</th><th>Produk</th><th>Kondisi</th><th>Status</th><th>Catatan Kondisi</th><th>Alokasi Aktif/Ditahan</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($unitList as $u): ?>
                        <tr>
                            <td><code><strong><?= e($u['kode_unit']) ?></strong></code></td>
                            <td><?= e($u['nama_barang']) ?></td>
                            <td><?= badge($u['kondisi']) ?></td>
                            <td><?= badge($u['status_unit']) ?></td>
                            <td class="small muted"><?= e($u['catatan_kondisi'] ?: '-') ?></td>
                            <td><?= (int) $u['alokasi_berjalan'] > 0 ? '<span class="fw-bold">' . (int) $u['alokasi_berjalan'] . ' aktif/ditahan</span>' : '<span class="muted">-</span>' ?></td>
                            <td class="text-right">
                                <div class="flex" style="justify-content:flex-end">
                                    <a href="<?= url('admin/unit.php?riwayat=' . urlencode($u['id_unit'])) ?>" class="btn btn-ghost btn-sm">Riwayat</a>
                                    <a href="<?= url('admin/unit.php?edit=' . urlencode($u['id_unit'])) ?>" class="btn btn-outline btn-sm">Ubah</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty"><span class="material-symbols-outlined">qr_code_2</span>Belum ada unit fisik terdaftar.</div>
    <?php endif; ?>
</div>

<div class="modal" id="modal-tambah-unit">
    <div class="modal-box">
        <div class="flex-between mb-2">
            <h3>Tambah Unit Fisik</h3>
            <button type="button" class="btn btn-ghost btn-sm" data-close><span class="material-symbols-outlined">close</span></button>
        </div>
        <?php if (!$daftarBarang): ?>
            <div class="alert alert-warning">Tambahkan produk terlebih dahulu di menu Produk.</div>
        <?php else: ?>
            <form method="POST" action="<?= url('proses/unit.php') ?>">
                <?= csrfField() ?>
                <input type="hidden" name="aksi" value="tambah">
                <div class="form-group">
                    <label>Produk</label>
                    <select class="input" name="id_barang" required>
                        <option value="">-- Pilih Produk --</option>
                        <?php foreach ($daftarBarang as $db): ?>
                            <option value="<?= e($db['id_barang']) ?>" <?= $fBarang === $db['id_barang'] ? 'selected' : '' ?>><?= e($db['nama_barang']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="grid grid-2">
                    <div class="form-group">
                        <label>Jumlah Unit Ditambahkan</label>
                        <input class="input" type="number" name="jumlah_tambah" value="1" min="1" max="20" required>
                        <div class="hint">1–20 unit sekaligus (kode otomatis berurutan).</div>
                    </div>
                    <div class="form-group">
                        <label>Kode Unit Khusus (opsional, untuk 1 unit)</label>
                        <input class="input" name="kode_unit" maxlength="15" placeholder="Kosongkan untuk otomatis">
                    </div>
                </div>
                <div class="grid grid-2">
                    <div class="form-group">
                        <label>Kondisi Awal</label>
                        <select class="input" name="kondisi">
                            <option value="baik">Baik</option>
                            <option value="perlu_perawatan">Perlu Perawatan</option>
                            <option value="rusak">Rusak</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Status Awal</label>
                        <select class="input" name="status_unit">
                            <option value="tersedia">Tersedia</option>
                            <option value="perawatan">Perawatan</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label>Catatan Kondisi (opsional)</label>
                    <input class="input" name="catatan_kondisi" maxlength="255" placeholder="Contoh: Unit baru, lengkap pasak & frame">
                </div>
                <div class="flex" style="justify-content:flex-end">
                    <button type="button" class="btn btn-ghost" data-close>Batal</button>
                    <button type="submit" class="btn btn-primary">Tambah Unit</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../includes/admin_bawah.php'; ?>
