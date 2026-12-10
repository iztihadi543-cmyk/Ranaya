<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$id = (string) ($_GET['id'] ?? '');
$st = $pdo->prepare("SELECT b.*, k.nama_kategori FROM barang b JOIN kategori k ON k.id_kategori = b.id_kategori
                     WHERE b.id_barang = ? AND b.status_barang = 'aktif' AND k.status_kategori = 'aktif'");
$st->execute([$id]);
$b = $st->fetch();
if (!$b) {
    http_response_code(404);
    $judul = 'Produk tidak ditemukan';
    require __DIR__ . '/../includes/header.php';
    echo '<main class="error-page"><div><h1>Produk tidak ditemukan</h1><a class="btn btn-primary mt-2" href="' . url('penyewa/katalog.php') . '">Kembali ke katalog</a></div></main>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

// Tanggal: dari query string, atau dari keranjang, atau default besok-lusa
$krj = $_SESSION['keranjang'] ?? [];
$mulai = (string) ($_GET['tanggal_mulai'] ?? ($krj['mulai'] ?? date('Y-m-d', strtotime('+1 day'))));
$selesai = (string) ($_GET['tanggal_selesai'] ?? ($krj['selesai'] ?? date('Y-m-d', strtotime('+3 day'))));
$errTanggal = validasiRentangSewa($mulai, $selesai);
$tersedia = $errTanggal ? null : jumlahTersedia($pdo, $b['id_barang'], $mulai, $selesai);

// Ringkasan kondisi unit fisik
$st = $pdo->prepare("SELECT
    SUM(kondisi = 'baik' AND status_unit IN ('tersedia','disewa')) AS layak,
    SUM(status_unit = 'perawatan' OR kondisi <> 'baik') AS perawatan,
    COUNT(*) AS total
    FROM unit_barang WHERE id_barang = ? AND status_unit <> 'nonaktif'");
$st->execute([$b['id_barang']]);
$kondisi = $st->fetch();

$judul = $b['nama_barang'];
$deskripsi = $b['deskripsi'];
$menu = 'katalog';
require __DIR__ . '/../includes/header.php';
?>
<main class="page">
    <div class="container">
        <div class="page-header">
            <a href="<?= url('penyewa/katalog.php') ?>" class="btn btn-ghost btn-sm"><span class="material-symbols-outlined">arrow_back</span>Katalog</a>
        </div>
        <?= tampilFlash() ?>
        <div class="detail-layout">
            <div>
                <div class="detail-img"><img src="<?= e(gambarBarang($b['foto'])) ?>" alt="<?= e($b['nama_barang']) ?>"></div>
                <div class="card mt-3">
                    <h3 class="mb-2">Kondisi Unit</h3>
                    <div class="info-list">
                        <div class="info-box"><div class="num"><?= (int) $kondisi['layak'] ?></div><div class="small muted">Unit kondisi baik</div></div>
                        <div class="info-box"><div class="num"><?= (int) $kondisi['perawatan'] ?></div><div class="small muted">Dalam perawatan</div></div>
                        <div class="info-box"><div class="num"><?= (int) $kondisi['total'] ?></div><div class="small muted">Total unit</div></div>
                    </div>
                    <p class="hint mt-2">Hanya unit berkondisi baik yang disewakan. Setiap unit diperiksa saat serah terima dan pengembalian.</p>
                </div>
            </div>

            <div>
                <span class="product-cat"><?= e($b['nama_kategori']) ?></span>
                <h1 class="mt-1"><?= e($b['nama_barang']) ?></h1>
                <div class="price mt-1" style="font-size:26px"><?= rupiah($b['harga_sewa_per_hari']) ?> <small>/hari per unit</small></div>
                <p class="mt-2"><?= nl2br(e($b['deskripsi'] ?: 'Belum ada deskripsi.')) ?></p>

                <form class="card booking-card mt-3" id="form-booking" method="POST" action="<?= url('proses/keranjang.php') ?>" data-harga="<?= (int) $b['harga_sewa_per_hari'] ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="aksi" value="tambah">
                    <input type="hidden" name="id_barang" value="<?= e($b['id_barang']) ?>">
                    <h3 class="mb-2">Atur Sewa</h3>
                    <?php if (!empty($krj['item'])): ?>
                        <div class="alert alert-info small"><span class="material-symbols-outlined">info</span>Keranjang Anda memakai periode <?= e(tglIndo($krj['mulai'])) ?> – <?= e(tglIndo($krj['selesai'])) ?>. Mengubah tanggal akan berlaku untuk seluruh keranjang.</div>
                    <?php endif; ?>
                    <div class="grid grid-2" style="gap:12px">
                        <div class="form-group"><label>Mulai sewa</label><input class="input" type="date" name="tanggal_mulai" value="<?= e($mulai) ?>" min="<?= date('Y-m-d') ?>" required></div>
                        <div class="form-group"><label>Selesai sewa</label><input class="input" type="date" name="tanggal_selesai" value="<?= e($selesai) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required></div>
                    </div>
                    <div class="flex-between mb-2">
                        <div>
                            <label class="label">Jumlah unit</label>
                            <div class="qty"><button type="button" data-step="-1">−</button><input type="number" name="jumlah" value="1" min="1" max="<?= max(1, (int) $tersedia) ?>"><button type="button" data-step="1">+</button></div>
                        </div>
                        <div class="text-right">
                            <?php if ($errTanggal): ?>
                                <span class="small text-danger"><?= e($errTanggal) ?></span>
                            <?php else: ?>
                                <div class="small muted">Tersedia <?= e(tglIndo($mulai)) ?> – <?= e(tglIndo($selesai)) ?></div>
                                <div class="fw-bold" style="font-size:18px;color:<?= $tersedia > 0 ? 'var(--primary)' : 'var(--danger)' ?>"><?= (int) $tersedia ?> unit</div>
                            <?php endif; ?>
                            <a href="#" class="small" onclick="var f=this.closest('form');location.href='?id=<?= e(urlencode($b['id_barang'])) ?>&tanggal_mulai='+f.tanggal_mulai.value+'&tanggal_selesai='+f.tanggal_selesai.value;return false;">Cek ulang ketersediaan</a>
                        </div>
                    </div>
                    <div class="summary-row"><span class="muted">Durasi</span><span id="est-durasi">-</span></div>
                    <div class="summary-row"><span class="muted">Jumlah</span><span id="est-jumlah">-</span></div>
                    <div class="summary-row total"><span>Estimasi biaya</span><span id="est-total">-</span></div>
                    <button class="btn btn-accent btn-block btn-lg mt-2" id="btn-tambah-keranjang" <?= ($tersedia ?? 0) < 1 ? 'disabled' : '' ?>>
                        <span class="material-symbols-outlined">add_shopping_cart</span>Tambah ke Keranjang
                    </button>
                    <p class="hint text-center mt-1">Durasi dihitung dari selisih tanggal (10 → 13 = 3 hari).</p>
                </form>
            </div>
        </div>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
