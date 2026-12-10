<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

prosesKedaluwarsa($pdo);

$user = penggunaLogin();
if ($user && $user['peran'] !== 'penyewa') {
    redirect('admin/dashboard.php');
}

$krj = $_SESSION['keranjang'] ?? null;
$items = [];
$mulai = $krj['mulai'] ?? date('Y-m-d', strtotime('+1 day'));
$selesai = $krj['selesai'] ?? date('Y-m-d', strtotime('+3 day'));
$durasi = hitungDurasi($mulai, $selesai);
$totalEstimasi = 0;
$adaKendala = false;

if ($krj && !empty($krj['item'])) {
    $ids = array_keys($krj['item']);
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare("SELECT b.*, k.nama_kategori FROM barang b
                         JOIN kategori k ON k.id_kategori = b.id_kategori
                         WHERE b.id_barang IN ($ph)");
    $st->execute($ids);
    $map = [];
    foreach ($st->fetchAll() as $row) {
        $map[$row['id_barang']] = $row;
    }

    foreach ($krj['item'] as $idBarang => $qty) {
        if (!isset($map[$idBarang]) || $map[$idBarang]['status_barang'] !== 'aktif') {
            $adaKendala = true;
            continue;
        }
        $b = $map[$idBarang];
        $stok = $durasi > 0 ? jumlahTersedia($pdo, $idBarang, $mulai, $selesai) : 0;
        if ($stok < $qty) {
            $adaKendala = true;
        }
        $sub = (int) $b['harga_sewa_per_hari'] * (int) $qty * max(1, $durasi);
        $totalEstimasi += $sub;
        $items[] = [
            'barang' => $b,
            'qty' => (int) $qty,
            'stok' => $stok,
            'subtotal' => $sub,
        ];
    }
}

$judul = 'Keranjang Sewa';
$menu = 'keranjang';
require __DIR__ . '/../includes/header.php';
?>
<main class="page">
    <div class="container">
        <div class="page-header flex-between">
            <div>
                <span class="eyebrow">Langkah 1 dari 2</span>
                <h1>Keranjang Sewa</h1>
                <p>Periksa kembali tanggal sewa dan jumlah unit sebelum melanjutkan ke checkout.</p>
            </div>
            <?php if ($items): ?>
                <form method="POST" action="<?= url('proses/keranjang.php') ?>" data-confirm="Kosongkan seluruh keranjang?">
                    <?= csrfField() ?>
                    <input type="hidden" name="aksi" value="kosongkan">
                    <button class="btn btn-danger btn-sm"><span class="material-symbols-outlined">delete_sweep</span>Kosongkan</button>
                </form>
            <?php endif; ?>
        </div>

        <?= tampilFlash() ?>

        <?php if (!$items): ?>
            <div class="card empty">
                <span class="material-symbols-outlined">shopping_bag</span>
                <h3>Keranjang sewa masih kosong</h3>
                <p class="muted mt-1">Jelajahi katalog untuk memilih tenda, carrier, atau perlengkapan camping lainnya.</p>
                <a href="<?= url('penyewa/katalog.php') ?>" class="btn btn-accent mt-3">Lihat Katalog</a>
            </div>
        <?php else: ?>
            <?php if ($adaKendala): ?>
                <div class="alert alert-warning">
                    <span class="material-symbols-outlined">warning</span>
                    <span>Sebagian item memiliki stok kurang untuk tanggal dipilih. Sesuaikan jumlah atau ubah tanggal lalu klik <strong>Perbarui Keranjang</strong>.</span>
                </div>
            <?php endif; ?>

            <div class="two-col">
                <div class="card">
                    <form method="POST" action="<?= url('proses/keranjang.php') ?>" id="form-keranjang">
                        <?= csrfField() ?>
                        <input type="hidden" name="aksi" value="perbarui">

                        <div class="pay-box mb-3">
                            <div class="flex-between mb-2">
                                <h4>Periode Sewa</h4>
                                <span class="badge badge-siap_diambil"><i></i><?= (int) $durasi ?> hari sewa</span>
                            </div>
                            <div class="grid grid-2" style="gap:12px">
                                <div>
                                    <label class="small muted">Tanggal mulai</label>
                                    <input class="input" type="date" name="tanggal_mulai" value="<?= e($mulai) ?>" min="<?= date('Y-m-d') ?>" required>
                                </div>
                                <div>
                                    <label class="small muted">Tanggal selesai</label>
                                    <input class="input" type="date" name="tanggal_selesai" value="<?= e($selesai) ?>" min="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                                </div>
                            </div>
                        </div>

                        <?php foreach ($items as $it): $b = $it['barang']; ?>
                            <div class="cart-item">
                                <img src="<?= e(gambarBarang($b['foto'])) ?>" alt="<?= e($b['nama_barang']) ?>">
                                <div>
                                    <span class="product-cat"><?= e($b['nama_kategori']) ?></span>
                                    <h4><a href="<?= url('penyewa/detail_barang.php?id=' . urlencode($b['id_barang'])) ?>"><?= e($b['nama_barang']) ?></a></h4>
                                    <div class="small muted mt-1">
                                        <?= rupiah($b['harga_sewa_per_hari']) ?>/hari ·
                                        <span style="color:<?= $it['stok'] >= $it['qty'] ? 'var(--secondary)' : 'var(--danger)' ?>">
                                            Tersedia <?= (int) $it['stok'] ?> unit
                                        </span>
                                    </div>
                                    <div class="flex mt-2">
                                        <div class="qty">
                                            <button type="button" data-step="-1">−</button>
                                            <input type="number" name="jumlah[<?= e($b['id_barang']) ?>]" value="<?= (int) $it['qty'] ?>" min="1" max="<?= max(1, (int) $it['stok']) ?>">
                                            <button type="button" data-step="1">+</button>
                                        </div>
                                        <button type="submit" form="hapus-<?= e($b['id_barang']) ?>" class="btn btn-ghost btn-sm text-danger" title="Hapus item">
                                            <span class="material-symbols-outlined">delete</span>Hapus
                                        </button>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <div class="small muted">Subtotal</div>
                                    <div class="price"><?= rupiah($it['subtotal']) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div class="flex-between mt-3">
                            <a href="<?= url('penyewa/katalog.php') ?>" class="btn btn-outline"><span class="material-symbols-outlined">add</span>Tambah Alat Lain</a>
                            <button type="submit" class="btn btn-primary" id="btn-perbarui-keranjang"><span class="material-symbols-outlined">sync</span>Perbarui Keranjang</button>
                        </div>
                    </form>

                    <?php foreach ($items as $it): $b = $it['barang']; ?>
                        <form id="hapus-<?= e($b['id_barang']) ?>" method="POST" action="<?= url('proses/keranjang.php') ?>" style="display:none">
                            <?= csrfField() ?>
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id_barang" value="<?= e($b['id_barang']) ?>">
                        </form>
                    <?php endforeach; ?>
                </div>

                <aside class="card sticky-side">
                    <h3 class="mb-2">Ringkasan Biaya</h3>
                    <div class="summary-row"><span class="muted">Periode</span><span><?= e(tglIndo($mulai)) ?> – <?= e(tglIndo($selesai)) ?></span></div>
                    <div class="summary-row"><span class="muted">Durasi sewa</span><span><?= (int) $durasi ?> hari</span></div>
                    <div class="summary-row"><span class="muted">Total jenis alat</span><span><?= count($items) ?> jenis (<?= array_sum(array_column($items, 'qty')) ?> unit)</span></div>
                    <div class="summary-row total"><span>Total Estimasi</span><span><?= rupiah($totalEstimasi) ?></span></div>

                    <?php if (!$user): ?>
                        <div class="alert alert-info small mt-2">
                            <span class="material-symbols-outlined">info</span>
                            <span>Silakan masuk dengan akun penyewa untuk melanjutkan checkout.</span>
                        </div>
                    <?php endif; ?>

                    <a href="<?= url('penyewa/checkout.php') ?>" class="btn btn-accent btn-block btn-lg mt-2 <?= $adaKendala ? 'disabled' : '' ?>" id="btn-lanjut-checkout">
                        Lanjut ke Checkout <span class="material-symbols-outlined">arrow_forward</span>
                    </a>
                    <p class="hint text-center mt-2">Pembayaran diverifikasi manual setelah pesanan dibuat. Batas upload bukti <?= BATAS_BAYAR_MENIT ?> menit.</p>
                </aside>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
