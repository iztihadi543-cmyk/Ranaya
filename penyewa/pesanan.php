<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$penyewa = wajibPeran('penyewa');
prosesKedaluwarsa($pdo);

$idDetail = trim((string) ($_GET['id'] ?? ''));

if ($idDetail !== '') {
    $st = $pdo->prepare("SELECT * FROM pesanan WHERE id_pesanan = ? AND id_pengguna = ? LIMIT 1");
    $st->execute([$idDetail, $penyewa['id_pengguna']]);
    $pesanan = $st->fetch();

    if (!$pesanan) {
        setFlash('error', 'Pesanan tidak ditemukan.');
        redirect('penyewa/pesanan.php');
    }

    $total = totalPesanan($pdo, $idDetail);
    $bayar = pembayaranTerakhir($pdo, $idDetail);

    $stDet = $pdo->prepare("SELECT d.*, b.nama_barang, b.foto FROM detail_pesanan d
                            JOIN barang b ON b.id_barang = d.id_barang
                            WHERE d.id_pesanan = ?");
    $stDet->execute([$idDetail]);
    $items = $stDet->fetchAll();

    // Unit fisik yang dialokasikan + catatan ambil/kembali
    $stUnit = $pdo->prepare("SELECT a.status_alokasi, u.kode_unit, b.nama_barang,
                                    pg.waktu_pengambilan, pg.kondisi_keluar,
                                    pk.waktu_dikembalikan, pk.kondisi_kembali, pk.jam_terlambat, pk.total_denda, pk.status_denda
                             FROM alokasi_unit a
                             JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
                             JOIN unit_barang u ON u.id_unit = a.id_unit
                             JOIN barang b ON b.id_barang = u.id_barang
                             LEFT JOIN pengambilan pg ON pg.id_alokasi = a.id_alokasi
                             LEFT JOIN pengembalian pk ON pk.id_alokasi = a.id_alokasi
                             WHERE d.id_pesanan = ?
                             ORDER BY b.nama_barang, u.kode_unit");
    $stUnit->execute([$idDetail]);
    $alokasi = $stUnit->fetchAll();

    $stBatal = $pdo->prepare("SELECT pb.*, rf.nominal_dasar, rf.persentase_potongan, rf.nominal_potongan, rf.nominal_refund, rf.status_refund, rf.diproses_pada AS refund_diproses
                              FROM pembatalan pb
                              LEFT JOIN refund rf ON rf.id_pembatalan = pb.id_pembatalan
                              WHERE pb.id_pesanan = ? LIMIT 1");
    $stBatal->execute([$idDetail]);
    $batal = $stBatal->fetch();

    $totalDenda = array_sum(array_column($alokasi, 'total_denda'));

    $bisaBayar = $pesanan['status_pesanan'] === 'menunggu_pembayaran'
        && strtotime($pesanan['batas_pembayaran']) >= time()
        && (!$bayar || $bayar['status_pembayaran'] === 'ditolak');

    $bisaBatalLangsung = $pesanan['status_pesanan'] === 'menunggu_pembayaran'
        && (!$bayar || $bayar['status_pembayaran'] !== 'menunggu_verifikasi');

    $bisaAjukanBatal = in_array($pesanan['status_pesanan'], ['menunggu_persiapan', 'siap_diambil'], true)
        && (!$batal || $batal['status_pembatalan'] === 'ditolak');

    $judul = 'Pesanan ' . $pesanan['kode_pesanan'];
    $menu = 'pesanan';
    require __DIR__ . '/../includes/header.php';
    ?>
    <main class="page">
        <div class="container">
            <div class="page-header flex-between">
                <div>
                    <a href="<?= url('penyewa/pesanan.php') ?>" class="btn btn-ghost btn-sm"><span class="material-symbols-outlined">arrow_back</span>Daftar Pesanan</a>
                    <h1 class="mt-1"><?= e($pesanan['kode_pesanan']) ?></h1>
                    <p>Dibuat <?= e(tglIndo($pesanan['dibuat_pada'], true)) ?></p>
                </div>
                <div class="flex">
                    <?= badge($pesanan['status_pesanan']) ?>
                    <?= badge(statusBayarPesanan($bayar['status_pembayaran'] ?? null)) ?>
                </div>
            </div>

            <?= tampilFlash() ?>

            <?php if ($bayar && $bayar['status_pembayaran'] === 'ditolak'): ?>
                <div class="alert alert-warning">
                    <span class="material-symbols-outlined">warning</span>
                    <span><strong>Pembayaran Ditolak:</strong> <?= e($bayar['catatan_admin'] ?: 'Silakan unggah ulang bukti yang valid.') ?></span>
                </div>
            <?php endif; ?>

            <div class="two-col">
                <div class="stack">
                    <div class="card">
                        <h3 class="mb-2">Informasi Sewa</h3>
                        <dl class="detail-grid">
                            <div><dt>Mulai Sewa</dt><dd><?= e(tglIndo($pesanan['tanggal_mulai'])) ?></dd></div>
                            <div><dt>Selesai &amp; Batas Kembali</dt><dd><?= e(tglIndo($pesanan['tanggal_selesai'])) ?>, <?= substr(JAM_BATAS_KEMBALI, 0, 5) ?> WIB</dd></div>
                            <div><dt>Durasi</dt><dd><?= (int) $pesanan['durasi_hari'] ?> hari</dd></div>
                            <div><dt>Total Biaya Sewa</dt><dd class="fw-bold"><?= rupiah($total) ?></dd></div>
                            <?php if ($pesanan['catatan']): ?>
                                <div style="grid-column:1/-1"><dt>Catatan Anda</dt><dd><?= e($pesanan['catatan']) ?></dd></div>
                            <?php endif; ?>
                        </dl>
                    </div>

                    <div class="card">
                        <h3 class="mb-2">Daftar Peralatan</h3>
                        <div class="table-wrap">
                            <table class="table">
                                <thead><tr><th>Alat</th><th>Tarif/hari</th><th>Jumlah</th><th class="text-right">Subtotal</th></tr></thead>
                                <tbody>
                                    <?php foreach ($items as $it): ?>
                                        <tr>
                                            <td>
                                                <div class="flex">
                                                    <img class="thumb" src="<?= e(gambarBarang($it['foto'])) ?>" alt="">
                                                    <strong><?= e($it['nama_barang']) ?></strong>
                                                </div>
                                            </td>
                                            <td><?= rupiah($it['harga_harian']) ?></td>
                                            <td><?= (int) $it['jumlah'] ?> unit</td>
                                            <td class="text-right fw-bold"><?= rupiah($it['subtotal']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <?php if ($alokasi): ?>
                        <div class="card">
                            <h3 class="mb-2">Unit Fisik Dialokasikan</h3>
                            <div class="table-wrap">
                                <table class="table">
                                    <thead><tr><th>Kode Unit</th><th>Produk</th><th>Alokasi</th><th>Pengambilan</th><th>Pengembalian / Denda</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($alokasi as $al): ?>
                                            <tr>
                                                <td><code><?= e($al['kode_unit']) ?></code></td>
                                                <td><?= e($al['nama_barang']) ?></td>
                                                <td><?= badge($al['status_alokasi']) ?></td>
                                                <td><?= $al['waktu_pengambilan'] ? e(tglIndo($al['waktu_pengambilan'], true)) . ' (' . e(labelStatus($al['kondisi_keluar'])) . ')' : '<span class="muted">-</span>' ?></td>
                                                <td>
                                                    <?php if ($al['waktu_dikembalikan']): ?>
                                                        <?= e(tglIndo($al['waktu_dikembalikan'], true)) ?> · <?= badge($al['kondisi_kembali']) ?>
                                                        <?php if ((int) $al['total_denda'] > 0): ?>
                                                            <div class="small mt-1 text-danger">Telat <?= (int) $al['jam_terlambat'] ?> jam · Denda <?= rupiah($al['total_denda']) ?> <?= badge($al['status_denda']) ?></div>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($batal): ?>
                        <div class="card">
                            <div class="card-head">
                                <h3>Informasi Pembatalan &amp; Refund</h3>
                                <?= badge($batal['status_pembatalan']) ?>
                            </div>
                            <dl class="detail-grid">
                                <div><dt>Diajukan pada</dt><dd><?= e(tglIndo($batal['diajukan_pada'], true)) ?></dd></div>
                                <div><dt>Diproses pada</dt><dd><?= $batal['diproses_pada'] ? e(tglIndo($batal['diproses_pada'], true)) : '-' ?></dd></div>
                                <div style="grid-column:1/-1"><dt>Alasan</dt><dd><?= e($batal['alasan']) ?></dd></div>
                            </dl>
                            <?php if ($batal['status_refund']): ?>
                                <div class="pay-box mt-2">
                                    <div class="flex-between mb-1"><strong>Status Refund</strong><?= badge($batal['status_refund']) ?></div>
                                    <div class="summary-row"><span class="muted">Nominal dasar</span><span><?= rupiah($batal['nominal_dasar']) ?></span></div>
                                    <div class="summary-row"><span class="muted">Potongan (<?= (int) $batal['persentase_potongan'] ?>%)</span><span>−<?= rupiah($batal['nominal_potongan']) ?></span></div>
                                    <div class="summary-row total"><span>Dana Dikembalikan</span><span><?= rupiah($batal['nominal_refund']) ?></span></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <aside class="stack sticky-side">
                    <div class="card">
                        <h3 class="mb-2">Aksi &amp; Status</h3>
                        <div class="summary-row"><span class="muted">Total Sewa</span><span class="fw-bold"><?= rupiah($total) ?></span></div>
                        <?php if ($totalDenda > 0): ?>
                            <div class="summary-row text-danger"><span>Total Denda</span><span class="fw-bold"><?= rupiah($totalDenda) ?></span></div>
                        <?php endif; ?>

                        <?php if ($bisaBayar): ?>
                            <a href="<?= url('penyewa/pembayaran.php?id=' . urlencode($idDetail)) ?>" class="btn btn-accent btn-block btn-lg mt-2" id="btn-bayar-pesanan">
                                <span class="material-symbols-outlined">payments</span>Bayar Sekarang
                            </a>
                        <?php else: ?>
                            <a href="<?= url('penyewa/pembayaran.php?id=' . urlencode($idDetail)) ?>" class="btn btn-outline btn-block mt-2">
                                Detail Pembayaran
                            </a>
                        <?php endif; ?>

                        <?php if ($bisaBatalLangsung || $bisaAjukanBatal): ?>
                            <button type="button" class="btn btn-danger btn-block mt-2" data-modal="modal-batal" id="btn-buka-batal">
                                <span class="material-symbols-outlined">cancel</span><?= $bisaBatalLangsung ? 'Batalkan Pesanan' : 'Ajukan Pembatalan' ?>
                            </button>
                        <?php endif; ?>
                    </div>

                    <div class="card">
                        <h3 class="mb-2">Progres Pesanan</h3>
                        <?php
                        $tahap = ['menunggu_pembayaran', 'menunggu_persiapan', 'siap_diambil', 'sedang_disewa', 'selesai'];
                        $idx = array_search($pesanan['status_pesanan'], $tahap, true);
                        ?>
                        <ul class="timeline">
                            <?php foreach ($tahap as $i => $stNama):
                                $cls = $idx !== false ? ($i < $idx ? 'done' : ($i === $idx ? 'now' : '')) : ''; ?>
                                <li class="<?= $cls ?>"><?= e(labelStatus($stNama)) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </aside>
            </div>
        </div>
    </main>

    <?php if ($bisaBatalLangsung || $bisaAjukanBatal): ?>
        <div class="modal" id="modal-batal">
            <div class="modal-box">
                <div class="flex-between mb-2">
                    <h3><?= $bisaBatalLangsung ? 'Batalkan Pesanan' : 'Ajukan Pembatalan Pesanan' ?></h3>
                    <button type="button" class="btn btn-ghost btn-sm" data-close><span class="material-symbols-outlined">close</span></button>
                </div>
                <?php if ($bisaAjukanBatal):
                    $potongan = (int) round(($bayar['nominal'] ?? $total) * PERSEN_POTONGAN_REFUND / 100);
                    $danaKembali = ($bayar['nominal'] ?? $total) - $potongan;
                    ?>
                    <div class="alert alert-warning small">
                        <span class="material-symbols-outlined">info</span>
                        <div>
                            Pembatalan setelah pembayaran diverifikasi dikenakan potongan <strong><?= PERSEN_POTONGAN_REFUND ?>%</strong>
                            (<?= rupiah($potongan) ?>). Estimasi dana refund: <strong><?= rupiah($danaKembali) ?></strong> setelah disetujui admin.
                        </div>
                    </div>
                <?php endif; ?>
                <form method="POST" action="<?= url('proses/pembatalan.php') ?>">
                    <?= csrfField() ?>
                    <input type="hidden" name="id_pesanan" value="<?= e($idDetail) ?>">
                    <div class="form-group">
                        <label for="alasan">Alasan Pembatalan</label>
                        <textarea class="input" id="alasan" name="alasan" minlength="5" maxlength="500" required placeholder="Tuliskan alasan pembatalan pesanan…"></textarea>
                    </div>
                    <div class="flex" style="justify-content:flex-end">
                        <button type="button" class="btn btn-ghost" data-close>Tutup</button>
                        <button type="submit" class="btn btn-danger" id="btn-konfirmasi-batal">Kirim Pembatalan</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

// Tampilan daftar pesanan penyewa
$filterStatus = trim((string) ($_GET['status'] ?? ''));
$sql = "SELECT p.*,
        (SELECT COALESCE(SUM(d.subtotal),0) FROM detail_pesanan d WHERE d.id_pesanan = p.id_pesanan) AS total_biaya,
        (SELECT COALESCE(SUM(d.jumlah),0) FROM detail_pesanan d WHERE d.id_pesanan = p.id_pesanan) AS total_unit,
        (SELECT b.status_pembayaran FROM pembayaran b WHERE b.id_pesanan = p.id_pesanan ORDER BY b.dibuat_pada DESC, b.id_pembayaran DESC LIMIT 1) AS status_bayar
        FROM pesanan p
        WHERE p.id_pengguna = :uid";
$params = [':uid' => $penyewa['id_pengguna']];
if ($filterStatus !== '') {
    $sql .= " AND p.status_pesanan = :st";
    $params[':st'] = $filterStatus;
}
$sql .= " ORDER BY p.dibuat_pada DESC";

$st = $pdo->prepare($sql);
$st->execute($params);
$daftar = $st->fetchAll();

$daftarStatus = [
    '' => 'Semua',
    'menunggu_pembayaran' => 'Menunggu Pembayaran',
    'menunggu_persiapan' => 'Menunggu Persiapan',
    'siap_diambil' => 'Siap Diambil',
    'sedang_disewa' => 'Sedang Disewa',
    'selesai' => 'Selesai',
    'dibatalkan' => 'Dibatalkan',
];

$judul = 'Pesanan Saya';
$menu = 'pesanan';
require __DIR__ . '/../includes/header.php';
?>
<main class="page">
    <div class="container">
        <div class="page-header flex-between">
            <div>
                <span class="eyebrow">Riwayat Transaksi</span>
                <h1>Pesanan Saya</h1>
            </div>
            <a href="<?= url('penyewa/katalog.php') ?>" class="btn btn-accent">Sewa Alat Lagi</a>
        </div>

        <?= tampilFlash() ?>

        <div class="tabs mb-3">
            <?php foreach ($daftarStatus as $k => $lbl): ?>
                <a href="<?= url('penyewa/pesanan.php' . ($k ? '?status=' . urlencode($k) : '')) ?>" class="<?= $filterStatus === $k ? 'active' : '' ?>"><?= e($lbl) ?></a>
            <?php endforeach; ?>
        </div>

        <div class="card card-flush">
            <?php if ($daftar): ?>
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr><th>Kode Pesanan</th><th>Periode Sewa</th><th>Unit</th><th>Total</th><th>Pembayaran</th><th>Status Rental</th><th class="text-right">Aksi</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daftar as $row): ?>
                                <tr>
                                    <td><strong><?= e($row['kode_pesanan']) ?></strong><div class="small muted"><?= e(tglIndo($row['dibuat_pada'], true)) ?></div></td>
                                    <td><?= e(tglIndo($row['tanggal_mulai'])) ?> – <?= e(tglIndo($row['tanggal_selesai'])) ?><div class="small muted"><?= (int) $row['durasi_hari'] ?> hari</div></td>
                                    <td><?= (int) $row['total_unit'] ?> unit</td>
                                    <td class="fw-bold"><?= rupiah($row['total_biaya']) ?></td>
                                    <td><?= badge(statusBayarPesanan($row['status_bayar'])) ?></td>
                                    <td><?= badge($row['status_pesanan']) ?></td>
                                    <td class="text-right">
                                        <?php if ($row['status_pesanan'] === 'menunggu_pembayaran' && (!$row['status_bayar'] || $row['status_bayar'] === 'ditolak')): ?>
                                            <a href="<?= url('penyewa/pembayaran.php?id=' . urlencode($row['id_pesanan'])) ?>" class="btn btn-accent btn-sm">Bayar</a>
                                        <?php endif; ?>
                                        <a href="<?= url('penyewa/pesanan.php?id=' . urlencode($row['id_pesanan'])) ?>" class="btn btn-outline btn-sm">Detail</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty">
                    <span class="material-symbols-outlined">receipt_long</span>
                    <p>Belum ada pesanan pada kategori ini.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
