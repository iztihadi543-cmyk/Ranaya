<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$penyewa = wajibPeran('penyewa');
prosesKedaluwarsa($pdo);

$krj = $_SESSION['keranjang'] ?? null;
if (!$krj || empty($krj['item'])) {
    setFlash('warning', 'Keranjang Anda kosong. Pilih perlengkapan terlebih dahulu.');
    redirect('penyewa/katalog.php');
}

$mulai = (string) ($krj['mulai'] ?? '');
$selesai = (string) ($krj['selesai'] ?? '');
$err = validasiRentangSewa($mulai, $selesai);
if ($err) {
    setFlash('error', $err);
    redirect('penyewa/keranjang.php');
}
$durasi = hitungDurasi($mulai, $selesai);

$ids = array_keys($krj['item']);
$ph = implode(',', array_fill(0, count($ids), '?'));
$st = $pdo->prepare("SELECT b.*, k.nama_kategori FROM barang b
                     JOIN kategori k ON k.id_kategori = b.id_kategori
                     WHERE b.id_barang IN ($ph) AND b.status_barang = 'aktif' AND k.status_kategori = 'aktif'");
$st->execute($ids);
$map = [];
foreach ($st->fetchAll() as $row) {
    $map[$row['id_barang']] = $row;
}

$items = [];
$total = 0;
foreach ($krj['item'] as $idBarang => $qty) {
    if (!isset($map[$idBarang])) {
        setFlash('error', 'Ada produk yang sudah tidak tersedia di keranjang.');
        redirect('penyewa/keranjang.php');
    }
    $stok = jumlahTersedia($pdo, $idBarang, $mulai, $selesai);
    if ($stok < (int) $qty) {
        setFlash('error', 'Stok "' . $map[$idBarang]['nama_barang'] . '" tersisa ' . $stok . ' unit untuk periode yang dipilih.');
        redirect('penyewa/keranjang.php');
    }
    $sub = (int) $map[$idBarang]['harga_sewa_per_hari'] * (int) $qty * $durasi;
    $total += $sub;
    $items[] = ['barang' => $map[$idBarang], 'qty' => (int) $qty, 'subtotal' => $sub];
}

$judul = 'Checkout Pesanan';
$menu = 'keranjang';
require __DIR__ . '/../includes/header.php';
?>
<main class="page">
    <div class="container">
        <div class="page-header">
            <a href="<?= url('penyewa/keranjang.php') ?>" class="btn btn-ghost btn-sm"><span class="material-symbols-outlined">arrow_back</span>Kembali ke Keranjang</a>
            <h1 class="mt-1">Checkout Penyewaan</h1>
            <p>Konfirmasi rincian penyewaan sebelum pesanan dibuat.</p>
        </div>
        <?= tampilFlash() ?>

        <form method="POST" action="<?= url('proses/pesanan.php') ?>" class="two-col" id="form-checkout">
            <?= csrfField() ?>
            <div class="stack">
                <div class="card">
                    <h3 class="mb-2">Data Penyewa</h3>
                    <dl class="detail-grid">
                        <div><dt>Nama Lengkap</dt><dd><?= e($penyewa['nama']) ?></dd></div>
                        <div><dt>Nomor Telepon / WA</dt><dd><?= e($penyewa['no_telepon']) ?></dd></div>
                        <div><dt>Email</dt><dd><?= e($penyewa['email']) ?></dd></div>
                        <div><dt>Identitas Pengambilan</dt><dd>KTP / SIM asli ditunjukkan saat ambil alat</dd></div>
                    </dl>
                    <p class="hint">Pastikan nomor telepon aktif. Anda dapat memperbarui data di halaman <a href="<?= url('penyewa/profil.php') ?>">Profil</a>.</p>
                </div>

                <div class="card">
                    <h3 class="mb-2">Rincian Peralatan (<?= e(tglIndo($mulai)) ?> – <?= e(tglIndo($selesai)) ?> · <?= (int) $durasi ?> hari)</h3>
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr><th>Alat</th><th>Tarif/hari</th><th>Jumlah</th><th class="text-right">Subtotal</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $it): $b = $it['barang']; ?>
                                    <tr>
                                        <td>
                                            <strong><?= e($b['nama_barang']) ?></strong>
                                            <div class="small muted"><?= e($b['nama_kategori']) ?></div>
                                        </td>
                                        <td><?= rupiah($b['harga_sewa_per_hari']) ?></td>
                                        <td><?= (int) $it['qty'] ?> unit</td>
                                        <td class="text-right fw-bold"><?= rupiah($it['subtotal']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card">
                    <div class="form-group" style="margin-bottom:0">
                        <label for="catatan">Catatan Pesanan (opsional)</label>
                        <textarea class="input" id="catatan" name="catatan" maxlength="500" placeholder="Contoh: Rencana pengambilan pukul 09:00 WIB…"></textarea>
                    </div>
                </div>
            </div>

            <aside class="card sticky-side">
                <h3 class="mb-2">Ringkasan Pembayaran</h3>
                <div class="summary-row"><span class="muted">Mulai sewa</span><span><?= e(tglIndo($mulai)) ?></span></div>
                <div class="summary-row"><span class="muted">Batas pengembalian</span><span><?= e(tglIndo($selesai)) ?>, <?= substr(JAM_BATAS_KEMBALI, 0, 5) ?> WIB</span></div>
                <div class="summary-row"><span class="muted">Durasi</span><span><?= (int) $durasi ?> hari</span></div>
                <div class="summary-row total"><span>Total Tagihan</span><span><?= rupiah($total) ?></span></div>

                <div class="alert alert-info small mt-2">
                    <span class="material-symbols-outlined">schedule</span>
                    <div>
                        <strong>Ketentuan Sewa:</strong>
                        <ul style="margin:4px 0 0 16px">
                            <li>Batas unggah bukti bayar <?= BATAS_BAYAR_MENIT ?> menit setelah checkout.</li>
                            <li>Stok unit ditahan setelah pembayaran diverifikasi admin.</li>
                            <li>Denda keterlambatan <?= rupiah(TARIF_DENDA_PER_JAM) ?>/unit/jam (pembulatan ke atas).</li>
                        </ul>
                    </div>
                </div>

                <button type="submit" class="btn btn-accent btn-block btn-lg mt-2" id="btn-buat-pesanan">
                    Buat Pesanan &amp; Bayar <span class="material-symbols-outlined">arrow_forward</span>
                </button>
            </aside>
        </form>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
