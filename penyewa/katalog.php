<?php
/*
|--------------------------------------------------------------------------
| Halaman Katalog Publik (Pencarian, Filter Kategori, & Stok Per Tanggal)
|--------------------------------------------------------------------------
| Bagian atas memproses filter $_GET dan mengambil data dari MySQL,
| lalu bagian bawah merender kartu produk beserta ketersediaan unit fisik.
*/
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';
require_once __DIR__ . '/../includes/komponen.php';

prosesKedaluwarsa($pdo);

// Ambil parameter filter dari URL ($_GET)
$q = trim((string) ($_GET['q'] ?? ''));
$idKategori = (string) ($_GET['kategori'] ?? '');
$urut = (string) ($_GET['urut'] ?? 'terbaru');
$mulai = (string) ($_GET['tanggal_mulai'] ?? '');
$selesai = (string) ($_GET['tanggal_selesai'] ?? '');

$pakaiTanggal = false;
$errTanggal = null;
if ($mulai !== '' || $selesai !== '') {
    $errTanggal = validasiRentangSewa($mulai, $selesai);
    $pakaiTanggal = $errTanggal === null;
}

// Query statis tanpa input user untuk daftar chip kategori aktif
$kategori = $pdo->query("SELECT k.id_kategori, k.nama_kategori,
        (SELECT COUNT(*) FROM barang b WHERE b.id_kategori = k.id_kategori AND b.status_barang = 'aktif') AS n
    FROM kategori k WHERE k.status_kategori = 'aktif' ORDER BY k.nama_kategori")->fetchAll();

// Susun kondisi WHERE dinamis (hanya tampilkan produk & kategori berstatus aktif)
$where = ["b.status_barang = 'aktif'", "k.status_kategori = 'aktif'"];
$param = [];
if ($q !== '') {
    $where[] = '(b.nama_barang LIKE :q1 OR b.deskripsi LIKE :q2)';
    $param[':q1'] = '%' . $q . '%';
    $param[':q2'] = '%' . $q . '%';
}
if ($idKategori !== '') {
    $where[] = 'b.id_kategori = :kat';
    $param[':kat'] = $idKategori;
}

// Whitelist kolom ORDER BY karena nama kolom tidak dapat menggunakan placeholder (?)
$order = [
    'terbaru' => 'b.dibuat_pada DESC',
    'harga_naik' => 'b.harga_sewa_per_hari ASC',
    'harga_turun' => 'b.harga_sewa_per_hari DESC',
    'nama' => 'b.nama_barang ASC',
][$urut] ?? 'b.dibuat_pada DESC';

// Ambil daftar produk hasil JOIN barang & kategori menjadi array asosiatif PHP
$st = $pdo->prepare("SELECT b.*, k.nama_kategori FROM barang b
    JOIN kategori k ON k.id_kategori = b.id_kategori
    WHERE " . implode(' AND ', $where) . " ORDER BY $order");
$st->execute($param);
$barang = $st->fetchAll();

function linkKatalog($ubah)
{
    $p = array_merge($_GET, $ubah);
    $p = array_filter($p, fn($v) => $v !== '' && $v !== null);
    return url('penyewa/katalog.php' . ($p ? '?' . http_build_query($p) : ''));
}

$judul = 'Katalog Peralatan';
$menu = 'katalog';
require __DIR__ . '/../includes/header.php';
?>
<main class="page">
    <div class="container">
        <div class="page-header">
            <span class="eyebrow">Katalog</span>
            <h1>Peralatan Outdoor Siap Sewa</h1>
            <p>Pilih tanggal sewa untuk melihat jumlah unit yang benar-benar tersedia.</p>
        </div>
        <?= tampilFlash() ?>
        <?php if ($errTanggal): ?><div class="alert alert-warning"><span class="material-symbols-outlined">warning</span><?= e($errTanggal) ?></div><?php endif; ?>

        <div class="catalog-layout">
            <aside class="card filter-card">
                <form method="GET" id="form-filter">
                    <h4>Cari</h4>
                    <input class="input" name="q" value="<?= e($q) ?>" placeholder="Nama alat…">
                    <h4>Tanggal Sewa</h4>
                    <div class="form-group"><label class="small muted">Mulai</label><input class="input" type="date" name="tanggal_mulai" value="<?= e($mulai) ?>" min="<?= date('Y-m-d') ?>"></div>
                    <div class="form-group"><label class="small muted">Selesai</label><input class="input" type="date" name="tanggal_selesai" value="<?= e($selesai) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>"></div>
                    <h4>Urutkan</h4>
                    <select class="input" name="urut">
                        <option value="terbaru" <?= $urut === 'terbaru' ? 'selected' : '' ?>>Terbaru</option>
                        <option value="harga_naik" <?= $urut === 'harga_naik' ? 'selected' : '' ?>>Harga termurah</option>
                        <option value="harga_turun" <?= $urut === 'harga_turun' ? 'selected' : '' ?>>Harga termahal</option>
                        <option value="nama" <?= $urut === 'nama' ? 'selected' : '' ?>>Nama A–Z</option>
                    </select>
                    <?php if ($idKategori !== ''): ?><input type="hidden" name="kategori" value="<?= e($idKategori) ?>"><?php endif; ?>
                    <button class="btn btn-primary btn-block mt-2">Terapkan</button>
                    <?php if ($q !== '' || $idKategori !== '' || $mulai !== '' || $selesai !== ''): ?>
                        <a href="<?= url('penyewa/katalog.php') ?>" class="btn btn-ghost btn-block btn-sm mt-1">Reset Filter</a>
                    <?php endif; ?>
                </form>
                <h4>Kategori</h4>
                <div class="chip-list">
                    <a href="<?= linkKatalog(['kategori' => '']) ?>" class="<?= $idKategori === '' ? 'active' : '' ?>">Semua</a>
                    <?php foreach ($kategori as $k): ?>
                        <a href="<?= linkKatalog(['kategori' => $k['id_kategori']]) ?>" class="<?= $idKategori === $k['id_kategori'] ? 'active' : '' ?>">
                            <?= e($k['nama_kategori']) ?><span class="muted"><?= (int) $k['n'] ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </aside>

            <section>
                <div class="flex-between mb-2">
                    <p class="muted"><?= count($barang) ?> produk ditemukan
                        <?php if ($pakaiTanggal): ?>· ketersediaan <?= e(tglIndo($mulai)) ?> – <?= e(tglIndo($selesai)) ?><?php endif; ?></p>
                </div>
                <?php if ($barang): ?>
                    <div class="grid grid-3">
                        <?php foreach ($barang as $b):
                            $n = $pakaiTanggal ? jumlahTersedia($pdo, $b['id_barang'], $mulai, $selesai) : jumlahUnitLayak($pdo, $b['id_barang']);
                            echo kartuBarang($b, $n, $pakaiTanggal ? 'tersedia' : 'unit siap');
                        endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="card empty"><span class="material-symbols-outlined">search_off</span>Tidak ada produk yang cocok dengan pencarian.</div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
