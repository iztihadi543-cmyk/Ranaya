<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$admin = wajibPeran('admin', 'superadmin');
prosesKedaluwarsa($pdo);

// Statistik nyata dari database
$statInventaris = $pdo->query("SELECT
    (SELECT COUNT(*) FROM barang WHERE status_barang = 'aktif') AS produk_aktif,
    (SELECT COUNT(*) FROM unit_barang WHERE status_unit <> 'nonaktif') AS total_unit,
    (SELECT COUNT(*) FROM unit_barang u WHERE u.kondisi = 'baik' AND u.status_unit = 'tersedia'
        AND NOT EXISTS (
            SELECT 1 FROM alokasi_unit a
            JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
            JOIN pesanan p ON p.id_pesanan = d.id_pesanan
            WHERE a.id_unit = u.id_unit AND a.status_alokasi IN ('ditahan','aktif')
              AND p.tanggal_mulai <= CURDATE() AND p.tanggal_selesai >= CURDATE()
        )) AS unit_tersedia,
    (SELECT COUNT(*) FROM unit_barang WHERE status_unit = 'disewa') AS unit_disewa,
    (SELECT COUNT(*) FROM unit_barang WHERE status_unit = 'perawatan' OR (kondisi <> 'baik' AND status_unit <> 'nonaktif')) AS unit_perawatan")->fetch();

$statOperasional = $pdo->query("SELECT
    (SELECT COUNT(*) FROM pesanan WHERE status_pesanan IN ('menunggu_pembayaran','menunggu_persiapan')) AS pesanan_masuk,
    (SELECT COUNT(*) FROM pembayaran WHERE status_pembayaran = 'menunggu_verifikasi') AS bayar_menunggu,
    (SELECT COALESCE(SUM(nominal),0) FROM pembayaran WHERE status_pembayaran = 'menunggu_verifikasi') AS nominal_menunggu,
    (SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'siap_diambil') AS siap_diambil,
    (SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'sedang_disewa') AS sedang_disewa,
    (SELECT COUNT(*) FROM pembatalan WHERE status_pembatalan = 'diajukan') AS pembatalan_diajukan")->fetch();

// Antrean verifikasi pembayaran
$antreanBayar = $pdo->query("SELECT b.*, p.kode_pesanan, pgn.nama AS nama_penyewa
    FROM pembayaran b
    JOIN pesanan p ON p.id_pesanan = b.id_pesanan
    JOIN pengguna pgn ON pgn.id_pengguna = p.id_pengguna
    WHERE b.status_pembayaran = 'menunggu_verifikasi'
    ORDER BY b.dibuat_pada ASC LIMIT 5")->fetchAll();

// Antrean siap diambil
$antreanAmbil = $pdo->query("SELECT p.id_pesanan, p.kode_pesanan, p.tanggal_mulai, pgn.nama AS nama_penyewa,
    (SELECT COUNT(*) FROM detail_pesanan d WHERE d.id_pesanan = p.id_pesanan) AS jenis_alat
    FROM pesanan p
    JOIN pengguna pgn ON pgn.id_pengguna = p.id_pengguna
    WHERE p.status_pesanan = 'siap_diambil'
    ORDER BY p.tanggal_mulai ASC LIMIT 5")->fetchAll();

// Monitoring sewa berjalan & terlambat
$sewaBerjalan = $pdo->query("SELECT p.id_pesanan, p.kode_pesanan, p.tanggal_selesai, pgn.nama AS nama_penyewa, pgn.no_telepon
    FROM pesanan p
    JOIN pengguna pgn ON pgn.id_pengguna = p.id_pengguna
    WHERE p.status_pesanan = 'sedang_disewa'
    ORDER BY p.tanggal_selesai ASC LIMIT 5")->fetchAll();

// Pesanan terbaru
$pesananTerbaru = $pdo->query("SELECT p.*, pgn.nama AS nama_penyewa, pgn.no_telepon,
    (SELECT COALESCE(SUM(d.subtotal),0) FROM detail_pesanan d WHERE d.id_pesanan = p.id_pesanan) AS total_biaya,
    (SELECT COALESCE(SUM(d.jumlah),0) FROM detail_pesanan d WHERE d.id_pesanan = p.id_pesanan) AS total_unit,
    (SELECT b.status_pembayaran FROM pembayaran b WHERE b.id_pesanan = p.id_pesanan ORDER BY b.dibuat_pada DESC, b.id_pembayaran DESC LIMIT 1) AS status_bayar
    FROM pesanan p
    JOIN pengguna pgn ON pgn.id_pengguna = p.id_pengguna
    ORDER BY p.dibuat_pada DESC LIMIT 8")->fetchAll();

// Ringkasan tambahan khusus Superadmin
$superStat = null;
$auditTerbaru = [];
if ($admin['peran'] === 'superadmin') {
    $superStat = $pdo->query("SELECT
        (SELECT COALESCE(SUM(nominal),0) FROM pembayaran WHERE status_pembayaran = 'berhasil') AS pendapatan_sewa,
        (SELECT COALESCE(SUM(total_denda),0) FROM pengembalian WHERE status_denda = 'dibayar') AS pendapatan_denda,
        (SELECT COALESCE(SUM(nominal_refund),0) FROM refund WHERE status_refund = 'berhasil') AS total_refund,
        (SELECT COUNT(*) FROM pengguna WHERE peran = 'penyewa' AND status_akun = 'aktif') AS penyewa_aktif,
        (SELECT COUNT(*) FROM pengguna WHERE peran IN ('admin','superadmin') AND status_akun = 'aktif') AS pengelola_aktif,
        (SELECT COUNT(*) FROM pengguna WHERE status_akun = 'nonaktif') AS akun_nonaktif")->fetch();

    $auditTerbaru = $pdo->query("(SELECT 'Verifikasi Bayar' AS aktivitas, p.kode_pesanan AS referensi, adm.nama AS petugas, b.diperbarui_pada AS waktu
                                  FROM pembayaran b
                                  JOIN pesanan p ON p.id_pesanan = b.id_pesanan
                                  JOIN pengguna adm ON adm.id_pengguna = b.id_admin
                                  WHERE b.id_admin IS NOT NULL)
                                 UNION ALL
                                 (SELECT 'Serah Terima Ambil' AS aktivitas, p.kode_pesanan AS referensi, adm.nama AS petugas, pg.waktu_pengambilan AS waktu
                                  FROM pengambilan pg
                                  JOIN alokasi_unit a ON a.id_alokasi = pg.id_alokasi
                                  JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
                                  JOIN pesanan p ON p.id_pesanan = d.id_pesanan
                                  JOIN pengguna adm ON adm.id_pengguna = pg.id_admin)
                                 UNION ALL
                                 (SELECT 'Pengembalian Alat' AS aktivitas, p.kode_pesanan AS referensi, adm.nama AS petugas, pk.waktu_dikembalikan AS waktu
                                  FROM pengembalian pk
                                  JOIN alokasi_unit a ON a.id_alokasi = pk.id_alokasi
                                  JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
                                  JOIN pesanan p ON p.id_pesanan = d.id_pesanan
                                  JOIN pengguna adm ON adm.id_pengguna = pk.id_admin)
                                 ORDER BY waktu DESC LIMIT 8")->fetchAll();
}

$judul = 'Dashboard Operasional';
$menu = 'dashboard';
require __DIR__ . '/../includes/admin_atas.php';
?>
<div class="admin-hero">
    <div>
        <span class="eyebrow">Basecamp Operational Console</span>
        <h1>Dashboard Operasional &amp; Inventaris</h1>
        <p class="muted"><?= e(tglIndo(date('Y-m-d'))) ?> · Ringkasan stok unit fisik, verifikasi pembayaran, dan transaksi berjalan.</p>
    </div>
    <div class="flex flex-wrap">
        <a href="<?= url('admin/barang.php') ?>" class="btn btn-outline">Kelola Produk</a>
        <a href="<?= url('admin/pembayaran.php') ?>" class="btn btn-primary">Verifikasi Bayar (<?= (int) $statOperasional['bayar_menunggu'] ?>)</a>
    </div>
</div>

<div class="grid grid-4 mb-3">
    <div class="stat">
        <div class="stat-top"><span class="stat-label">Produk &amp; Unit Fisik</span><span class="stat-icon"><span class="material-symbols-outlined">inventory_2</span></span></div>
        <div class="stat-value"><?= (int) $statInventaris['total_unit'] ?></div>
        <div class="stat-sub"><?= (int) $statInventaris['produk_aktif'] ?> produk aktif · <?= (int) $statInventaris['unit_tersedia'] ?> unit siap · <?= (int) $statInventaris['unit_perawatan'] ?> perawatan</div>
    </div>
    <div class="stat">
        <div class="stat-top"><span class="stat-label">Verifikasi Bayar</span><span class="stat-icon orange"><span class="material-symbols-outlined">verified</span></span></div>
        <div class="stat-value"><?= (int) $statOperasional['bayar_menunggu'] ?></div>
        <div class="stat-sub">Total tertunda: <?= rupiah($statOperasional['nominal_menunggu']) ?></div>
    </div>
    <div class="stat">
        <div class="stat-top"><span class="stat-label">Pesanan Masuk &amp; Siap Ambil</span><span class="stat-icon"><span class="material-symbols-outlined">local_shipping</span></span></div>
        <div class="stat-value"><?= (int) $statOperasional['pesanan_masuk'] ?></div>
        <div class="stat-sub"><?= (int) $statOperasional['siap_diambil'] ?> pesanan siap diambil penyewa</div>
    </div>
    <div class="stat">
        <div class="stat-top"><span class="stat-label">Sewa Aktif</span><span class="stat-icon blue"><span class="material-symbols-outlined">hiking</span></span></div>
        <div class="stat-value"><?= (int) $statOperasional['sedang_disewa'] ?></div>
        <div class="stat-sub"><?= (int) $statInventaris['unit_disewa'] ?> unit fisik sedang di lapangan</div>
    </div>
</div>

<?php if ($superStat): ?>
    <div class="card mb-3" style="border-color:var(--sage)">
        <div class="card-head">
            <div>
                <span class="eyebrow">Ringkasan Superadmin</span>
                <h3>Ikhtisar Keuangan &amp; Akun Pengguna</h3>
            </div>
            <a href="<?= url('admin/pengguna.php') ?>" class="btn btn-primary btn-sm">Manajemen Pengguna</a>
        </div>
        <div class="grid grid-4">
            <div class="info-box"><div class="small muted">Pemasukan Sewa Terverifikasi</div><div class="num" style="font-size:20px"><?= rupiah($superStat['pendapatan_sewa']) ?></div></div>
            <div class="info-box"><div class="small muted">Denda Dibayar</div><div class="num" style="font-size:20px"><?= rupiah($superStat['pendapatan_denda']) ?></div></div>
            <div class="info-box"><div class="small muted">Total Refund Berhasil</div><div class="num" style="font-size:20px"><?= rupiah($superStat['total_refund']) ?></div></div>
            <div class="info-box"><div class="small muted">Akun Aktif</div><div class="num" style="font-size:20px"><?= (int) $superStat['penyewa_aktif'] ?> penyewa · <?= (int) $superStat['pengelola_aktif'] ?> admin</div><div class="small muted"><?= (int) $superStat['akun_nonaktif'] ?> nonaktif</div></div>
        </div>
    </div>
<?php endif; ?>

<div class="grid grid-2 mb-3">
    <div class="card">
        <div class="card-head">
            <h3>Antrean Verifikasi Pembayaran</h3>
            <a href="<?= url('admin/pembayaran.php') ?>" class="btn btn-ghost btn-sm">Buka Semua</a>
        </div>
        <?php if ($antreanBayar): ?>
            <div class="stack" style="gap:10px">
                <?php foreach ($antreanBayar as $ab): ?>
                    <div class="pay-box flex-between">
                        <div>
                            <strong><?= e($ab['kode_pesanan']) ?></strong> · <span class="small"><?= e($ab['nama_penyewa']) ?></span>
                            <div class="small muted"><?= e($ab['metode'] === 'transfer_bank' ? 'Transfer Bank' : 'QRIS') ?> · <strong><?= rupiah($ab['nominal']) ?></strong> · <?= e(tglIndo($ab['dibuat_pada'], true)) ?></div>
                        </div>
                        <a href="<?= url('admin/pembayaran.php?id=' . urlencode($ab['id_pembayaran'])) ?>" class="btn btn-primary btn-sm">Tinjau</a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="muted small">Tidak ada pembayaran yang menunggu verifikasi.</p>
        <?php endif; ?>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-head">
                <h3>Siap Diambil di Basecamp</h3>
                <a href="<?= url('admin/pengambilan.php') ?>" class="btn btn-ghost btn-sm">Buka Pickup</a>
            </div>
            <?php if ($antreanAmbil): ?>
                <div class="stack" style="gap:10px">
                    <?php foreach ($antreanAmbil as $aa): ?>
                        <div class="flex-between" style="padding:10px 0;border-bottom:1px solid var(--line)">
                            <div>
                                <strong><?= e($aa['nama_penyewa']) ?></strong>
                                <div class="small muted"><?= e($aa['kode_pesanan']) ?> · Mulai <?= e(tglIndo($aa['tanggal_mulai'])) ?></div>
                            </div>
                            <a href="<?= url('admin/pengambilan.php?id=' . urlencode($aa['id_pesanan'])) ?>" class="btn btn-accent btn-sm">Serahkan</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="muted small">Belum ada pesanan siap diambil.</p>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-head">
                <h3>Monitoring Sewa Berjalan</h3>
                <a href="<?= url('admin/pengembalian.php') ?>" class="btn btn-ghost btn-sm">Buka Retur</a>
            </div>
            <?php if ($sewaBerjalan): ?>
                <div class="stack" style="gap:10px">
                    <?php foreach ($sewaBerjalan as $sb):
                        $telat = hitungJamTerlambat($sb['tanggal_selesai'], date('Y-m-d H:i:s')); ?>
                        <div class="flex-between" style="padding:10px 0;border-bottom:1px solid var(--line)">
                            <div>
                                <strong><?= e($sb['nama_penyewa']) ?></strong>
                                <div class="small muted"><?= e($sb['kode_pesanan']) ?> · Batas <?= e(tglIndo($sb['tanggal_selesai'])) ?>, <?= substr(JAM_BATAS_KEMBALI, 0, 5) ?></div>
                            </div>
                            <div class="flex">
                                <?php if ($telat > 0): ?><span class="badge badge-dibatalkan"><i></i>Telat <?= $telat ?> jam</span><?php endif; ?>
                                <a href="<?= url('admin/pengembalian.php?id=' . urlencode($sb['id_pesanan'])) ?>" class="btn btn-outline btn-sm">Kembali</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="muted small">Tidak ada penyewaan yang sedang berjalan.</p>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="card card-flush mb-3">
    <div class="card-head">
        <h3>Pesanan Terbaru</h3>
        <a href="<?= url('admin/pesanan.php') ?>" class="btn btn-ghost btn-sm">Semua Pesanan</a>
    </div>
    <?php if ($pesananTerbaru): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>No. Pesanan</th><th>Penyewa</th><th>Periode</th><th>Unit</th><th>Total</th><th>Pembayaran</th><th>Status</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($pesananTerbaru as $pt): ?>
                        <tr>
                            <td><strong><?= e($pt['kode_pesanan']) ?></strong></td>
                            <td><?= e($pt['nama_penyewa']) ?><div class="small muted"><?= e($pt['no_telepon']) ?></div></td>
                            <td><?= e(tglIndo($pt['tanggal_mulai'])) ?> – <?= e(tglIndo($pt['tanggal_selesai'])) ?> (<?= (int) $pt['durasi_hari'] ?> hr)</td>
                            <td><?= (int) $pt['total_unit'] ?></td>
                            <td class="fw-bold"><?= rupiah($pt['total_biaya']) ?></td>
                            <td><?= badge(statusBayarPesanan($pt['status_bayar'])) ?></td>
                            <td><?= badge($pt['status_pesanan']) ?></td>
                            <td class="text-right"><a href="<?= url('admin/pesanan.php?id=' . urlencode($pt['id_pesanan'])) ?>" class="btn btn-outline btn-sm">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty"><span class="material-symbols-outlined">receipt_long</span>Belum ada transaksi pesanan.</div>
    <?php endif; ?>
</div>

<?php if ($superStat && $auditTerbaru): ?>
    <div class="card card-flush">
        <div class="card-head"><h3>Aktivitas Operasional Petugas Terbaru</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Aktivitas</th><th>Pesanan</th><th>Petugas</th><th>Waktu</th></tr></thead>
                <tbody>
                    <?php foreach ($auditTerbaru as $au): ?>
                        <tr>
                            <td><?= e($au['aktivitas']) ?></td>
                            <td><strong><?= e($au['referensi']) ?></strong></td>
                            <td><?= e($au['petugas']) ?></td>
                            <td class="small muted"><?= e(tglIndo($au['waktu'], true)) ?> WIB</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_bawah.php'; ?>
