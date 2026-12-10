<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$admin = wajibPeran('admin', 'superadmin');
prosesKedaluwarsa($pdo);

$idDetail = trim((string) ($_GET['id'] ?? ''));

if ($idDetail !== '') {
    $st = $pdo->prepare("SELECT p.*, pgn.nama AS nama_penyewa, pgn.email, pgn.no_telepon
                         FROM pesanan p
                         JOIN pengguna pgn ON pgn.id_pengguna = p.id_pengguna
                         WHERE p.id_pesanan = ? LIMIT 1");
    $st->execute([$idDetail]);
    $pesanan = $st->fetch();

    if (!$pesanan) {
        setFlash('error', 'Pesanan tidak ditemukan.');
        redirect('admin/pesanan.php');
    }

    $total = totalPesanan($pdo, $idDetail);
    $bayar = pembayaranTerakhir($pdo, $idDetail);

    $stDet = $pdo->prepare("SELECT d.*, b.nama_barang, b.foto FROM detail_pesanan d
                            JOIN barang b ON b.id_barang = d.id_barang
                            WHERE d.id_pesanan = ?");
    $stDet->execute([$idDetail]);
    $items = $stDet->fetchAll();

    $stAlok = $pdo->prepare("SELECT a.*, d.id_barang, u.kode_unit, u.kondisi, u.status_unit, b.nama_barang,
                                    pg.waktu_pengambilan, pg.kondisi_keluar, pg.identitas_diperiksa, pg.catatan AS catatan_ambil,
                                    pk.waktu_dikembalikan, pk.kondisi_kembali, pk.jam_terlambat, pk.total_denda, pk.status_denda, pk.catatan_kondisi AS catatan_kembali
                             FROM alokasi_unit a
                             JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
                             JOIN unit_barang u ON u.id_unit = a.id_unit
                             JOIN barang b ON b.id_barang = u.id_barang
                             LEFT JOIN pengambilan pg ON pg.id_alokasi = a.id_alokasi
                             LEFT JOIN pengembalian pk ON pk.id_alokasi = a.id_alokasi
                             WHERE d.id_pesanan = ?
                             ORDER BY b.nama_barang, u.kode_unit");
    $stAlok->execute([$idDetail]);
    $alokasi = $stAlok->fetchAll();

    // Unit alternatif jika admin ingin menukar unit yang masih 'ditahan'
    $opsiGanti = [];
    if (in_array($pesanan['status_pesanan'], ['menunggu_persiapan', 'siap_diambil'], true)) {
        foreach ($items as $it) {
            $idList = ambilUnitTersedia($pdo, $it['id_barang'], $pesanan['tanggal_mulai'], $pesanan['tanggal_selesai'], 50);
            if ($idList) {
                $ph = implode(',', array_fill(0, count($idList), '?'));
                $stU = $pdo->prepare("SELECT id_unit, kode_unit FROM unit_barang WHERE id_unit IN ($ph) ORDER BY kode_unit");
                $stU->execute($idList);
                $opsiGanti[$it['id_barang']] = $stU->fetchAll();
            } else {
                $opsiGanti[$it['id_barang']] = [];
            }
        }
    }

    $judul = 'Detail Pesanan ' . $pesanan['kode_pesanan'];
    $menu = 'pesanan';
    require __DIR__ . '/../includes/admin_atas.php';
    ?>
    <div class="admin-hero">
        <div>
            <a href="<?= url('admin/pesanan.php') ?>" class="btn btn-ghost btn-sm"><span class="material-symbols-outlined">arrow_back</span>Daftar Pesanan</a>
            <h1 class="mt-1"><?= e($pesanan['kode_pesanan']) ?></h1>
            <p class="muted">Dibuat <?= e(tglIndo($pesanan['dibuat_pada'], true)) ?> · Penyewa: <strong><?= e($pesanan['nama_penyewa']) ?></strong></p>
        </div>
        <div class="flex">
            <?= badge($pesanan['status_pesanan']) ?>
            <?= badge(statusBayarPesanan($bayar['status_pembayaran'] ?? null)) ?>
        </div>
    </div>

    <div class="two-col">
        <div class="stack">
            <div class="card">
                <h3 class="mb-2">Informasi Penyewa &amp; Sewa</h3>
                <dl class="detail-grid">
                    <div><dt>Nama Penyewa</dt><dd><?= e($pesanan['nama_penyewa']) ?></dd></div>
                    <div><dt>Telepon / WA</dt><dd><?= e($pesanan['no_telepon']) ?></dd></div>
                    <div><dt>Email</dt><dd><?= e($pesanan['email']) ?></dd></div>
                    <div><dt>Periode Sewa</dt><dd><?= e(tglIndo($pesanan['tanggal_mulai'])) ?> – <?= e(tglIndo($pesanan['tanggal_selesai'])) ?> (<?= (int) $pesanan['durasi_hari'] ?> hari)</dd></div>
                    <div><dt>Batas Pembayaran</dt><dd><?= e(tglIndo($pesanan['batas_pembayaran'], true)) ?> WIB</dd></div>
                    <div><dt>Total Sewa</dt><dd class="fw-bold"><?= rupiah($total) ?></dd></div>
                    <?php if ($pesanan['catatan']): ?>
                        <div style="grid-column:1/-1"><dt>Catatan Penyewa</dt><dd><?= e($pesanan['catatan']) ?></dd></div>
                    <?php endif; ?>
                </dl>
            </div>

            <div class="card">
                <h3 class="mb-2">Item Pesanan</h3>
                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>Produk</th><th>Harga/hari</th><th>Jumlah</th><th class="text-right">Subtotal</th></tr></thead>
                        <tbody>
                            <?php foreach ($items as $it): ?>
                                <tr>
                                    <td><strong><?= e($it['nama_barang']) ?></strong></td>
                                    <td><?= rupiah($it['harga_harian']) ?></td>
                                    <td><?= (int) $it['jumlah'] ?> unit</td>
                                    <td class="text-right fw-bold"><?= rupiah($it['subtotal']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <h3 class="mb-2">Alokasi Unit Fisik</h3>
                <?php if ($alokasi): ?>
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Kode Unit</th><th>Produk</th><th>Status Alokasi</th><th>Ambil / Kembali</th><th class="text-right">Tukar Unit</th></tr></thead>
                            <tbody>
                                <?php foreach ($alokasi as $al): ?>
                                    <tr>
                                        <td><code><strong><?= e($al['kode_unit']) ?></strong></code></td>
                                        <td><?= e($al['nama_barang']) ?></td>
                                        <td><?= badge($al['status_alokasi']) ?></td>
                                        <td class="small">
                                            <?php if ($al['waktu_pengambilan']): ?>
                                                Ambil: <?= e(tglIndo($al['waktu_pengambilan'], true)) ?> (<?= e(labelStatus($al['kondisi_keluar'])) ?>)
                                            <?php endif; ?>
                                            <?php if ($al['waktu_dikembalikan']): ?>
                                                <br>Kembali: <?= e(tglIndo($al['waktu_dikembalikan'], true)) ?> · <?= badge($al['kondisi_kembali']) ?>
                                                <?php if ((int) $al['total_denda'] > 0): ?>
                                                    <br><span class="text-danger">Denda <?= rupiah($al['total_denda']) ?> (<?= (int) $al['jam_terlambat'] ?> jam)</span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                            <?php if (!$al['waktu_pengambilan'] && !$al['waktu_dikembalikan']): ?>
                                                <span class="muted">Menunggu pengambilan</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right">
                                            <?php if ($al['status_alokasi'] === 'ditahan' && !empty($opsiGanti[$al['id_barang']])): ?>
                                                <form method="POST" action="<?= url('proses/admin_pesanan.php') ?>" class="flex" style="justify-content:flex-end">
                                                    <?= csrfField() ?>
                                                    <input type="hidden" name="aksi" value="tukar_unit">
                                                    <input type="hidden" name="id_pesanan" value="<?= e($idDetail) ?>">
                                                    <input type="hidden" name="id_alokasi" value="<?= e($al['id_alokasi']) ?>">
                                                    <select name="id_unit_baru" class="input" style="min-height:34px;padding:4px 8px;width:auto">
                                                        <?php foreach ($opsiGanti[$al['id_barang']] as $op): ?>
                                                            <option value="<?= e($op['id_unit']) ?>"><?= e($op['kode_unit']) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" class="btn btn-outline btn-sm">Tukar</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="muted">Unit belum dialokasikan (menunggu verifikasi pembayaran).</p>
                <?php endif; ?>
            </div>
        </div>

        <aside class="stack sticky-side">
            <div class="card">
                <h3 class="mb-2">Kelola Status Pesanan</h3>
                <p class="small muted mb-2">Status saat ini: <?= badge($pesanan['status_pesanan']) ?></p>

                <?php if ($pesanan['status_pesanan'] === 'menunggu_persiapan'): ?>
                    <form method="POST" action="<?= url('proses/admin_pesanan.php') ?>">
                        <?= csrfField() ?>
                        <input type="hidden" name="aksi" value="siap_diambil">
                        <input type="hidden" name="id_pesanan" value="<?= e($idDetail) ?>">
                        <button type="submit" class="btn btn-primary btn-block" id="btn-siap-diambil">
                            <span class="material-symbols-outlined">inventory</span>Tandai Siap Diambil
                        </button>
                    </form>
                    <p class="hint mt-2">Pastikan seluruh unit fisik telah dicek dan dikemas sebelum menandai siap diambil.</p>
                <?php elseif ($pesanan['status_pesanan'] === 'siap_diambil'): ?>
                    <a href="<?= url('admin/pengambilan.php?id=' . urlencode($idDetail)) ?>" class="btn btn-accent btn-block">
                        <span class="material-symbols-outlined">local_shipping</span>Proses Pengambilan
                    </a>
                <?php elseif ($pesanan['status_pesanan'] === 'sedang_disewa'): ?>
                    <a href="<?= url('admin/pengembalian.php?id=' . urlencode($idDetail)) ?>" class="btn btn-primary btn-block">
                        <span class="material-symbols-outlined">assignment_return</span>Proses Pengembalian
                    </a>
                <?php elseif ($pesanan['status_pesanan'] === 'menunggu_pembatalan'): ?>
                    <a href="<?= url('admin/pembatalan.php') ?>" class="btn btn-danger btn-block">Tinjau Pembatalan</a>
                <?php elseif ($bayar && $bayar['status_pembayaran'] === 'menunggu_verifikasi'): ?>
                    <a href="<?= url('admin/pembayaran.php?id=' . urlencode($bayar['id_pembayaran'])) ?>" class="btn btn-accent btn-block">Verifikasi Pembayaran</a>
                <?php else: ?>
                    <p class="small muted">Tidak ada tindakan status lanjutan.</p>
                <?php endif; ?>
            </div>

            <?php if ($bayar): ?>
                <div class="card">
                    <h3 class="mb-2">Pembayaran Terakhir</h3>
                    <div class="summary-row"><span class="muted">Metode</span><span><?= e($bayar['metode'] === 'transfer_bank' ? 'Transfer Bank' : 'QRIS') ?></span></div>
                    <div class="summary-row"><span class="muted">Nominal</span><span class="fw-bold"><?= rupiah($bayar['nominal']) ?></span></div>
                    <div class="summary-row"><span class="muted">Status</span><span><?= badge($bayar['status_pembayaran']) ?></span></div>
                    <?php if ($bayar['bukti_pembayaran']): ?>
                        <a href="<?= url('berkas.php?id=' . urlencode($bayar['id_pembayaran'])) ?>" target="_blank" class="btn btn-outline btn-block btn-sm mt-2">Lihat Bukti Pembayaran</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </aside>
    </div>
    <?php
    require __DIR__ . '/../includes/admin_bawah.php';
    exit;
}

// Daftar pesanan admin
$fStatus = trim((string) ($_GET['status'] ?? ''));
$q = trim((string) ($_GET['q'] ?? ''));

$where = [];
$params = [];
if ($fStatus !== '') {
    $where[] = 'p.status_pesanan = :st';
    $params[':st'] = $fStatus;
}
if ($q !== '') {
    $where[] = '(p.kode_pesanan LIKE :q1 OR pgn.nama LIKE :q2)';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
}

$sql = "SELECT p.*, pgn.nama AS nama_penyewa, pgn.no_telepon,
        (SELECT COALESCE(SUM(d.subtotal),0) FROM detail_pesanan d WHERE d.id_pesanan = p.id_pesanan) AS total_biaya,
        (SELECT COALESCE(SUM(d.jumlah),0) FROM detail_pesanan d WHERE d.id_pesanan = p.id_pesanan) AS total_unit,
        (SELECT GROUP_CONCAT(CONCAT(d.jumlah, 'x ', b.nama_barang) SEPARATOR ', ')
         FROM detail_pesanan d JOIN barang b ON b.id_barang = d.id_barang WHERE d.id_pesanan = p.id_pesanan) AS ringkasan_item,
        (SELECT b.status_pembayaran FROM pembayaran b WHERE b.id_pesanan = p.id_pesanan ORDER BY b.dibuat_pada DESC, b.id_pembayaran DESC LIMIT 1) AS status_bayar
        FROM pesanan p
        JOIN pengguna pgn ON pgn.id_pengguna = p.id_pengguna"
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
        . " ORDER BY p.dibuat_pada DESC";

$st = $pdo->prepare($sql);
$st->execute($params);
$pesananList = $st->fetchAll();

$tabs = [
    '' => 'Semua',
    'menunggu_pembayaran' => 'Menunggu Bayar',
    'menunggu_persiapan' => 'Persiapan',
    'siap_diambil' => 'Siap Diambil',
    'sedang_disewa' => 'Sedang Disewa',
    'menunggu_pembatalan' => 'Pengajuan Batal',
    'selesai' => 'Selesai',
    'dibatalkan' => 'Dibatalkan',
    'kedaluwarsa' => 'Kedaluwarsa',
];

$judul = 'Kelola Pesanan';
$menu = 'pesanan';
require __DIR__ . '/../includes/admin_atas.php';
?>
<div class="admin-hero">
    <div>
        <span class="eyebrow">Transaksi</span>
        <h1>Manajemen Pesanan &amp; Booking</h1>
        <p class="muted">Pantau seluruh pesanan penyewaan, status pembayaran, dan persiapan unit.</p>
    </div>
</div>

<div class="card mb-3">
    <form method="GET" class="toolbar">
        <input class="input" name="q" value="<?= e($q) ?>" placeholder="Cari kode pesanan atau nama penyewa…" style="min-width:260px">
        <?php if ($fStatus !== ''): ?><input type="hidden" name="status" value="<?= e($fStatus) ?>"><?php endif; ?>
        <button class="btn btn-outline">Cari</button>
        <?php if ($q !== '' || $fStatus !== ''): ?><a href="<?= url('admin/pesanan.php') ?>" class="btn btn-ghost">Reset</a><?php endif; ?>
    </form>
</div>

<div class="tabs mb-3">
    <?php foreach ($tabs as $k => $lbl): ?>
        <a href="<?= url('admin/pesanan.php' . ($k ? '?status=' . urlencode($k) : '')) ?>" class="<?= $fStatus === $k ? 'active' : '' ?>"><?= e($lbl) ?></a>
    <?php endforeach; ?>
</div>

<div class="card card-flush">
    <?php if ($pesananList): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Kode Pesanan</th><th>Penyewa</th><th>Periode &amp; Durasi</th><th>Item</th><th>Total</th><th>Pembayaran</th><th>Status</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($pesananList as $row): ?>
                        <tr>
                            <td><strong><?= e($row['kode_pesanan']) ?></strong><div class="small muted"><?= e(tglIndo($row['dibuat_pada'], true)) ?></div></td>
                            <td><?= e($row['nama_penyewa']) ?><div class="small muted"><?= e($row['no_telepon']) ?></div></td>
                            <td><?= e(tglIndo($row['tanggal_mulai'])) ?> – <?= e(tglIndo($row['tanggal_selesai'])) ?><div class="small muted"><?= (int) $row['durasi_hari'] ?> hari</div></td>
                            <td class="small"><?= e($row['ringkasan_item']) ?> (<?= (int) $row['total_unit'] ?>)</td>
                            <td class="fw-bold"><?= rupiah($row['total_biaya']) ?></td>
                            <td><?= badge(statusBayarPesanan($row['status_bayar'])) ?></td>
                            <td><?= badge($row['status_pesanan']) ?></td>
                            <td class="text-right">
                                <a href="<?= url('admin/pesanan.php?id=' . urlencode($row['id_pesanan'])) ?>" class="btn btn-outline btn-sm">Detail</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty"><span class="material-symbols-outlined">receipt_long</span>Tidak ada pesanan pada filter ini.</div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_bawah.php'; ?>
