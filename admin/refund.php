<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$admin = wajibPeran('admin', 'superadmin');
prosesKedaluwarsa($pdo);

$fStatus = trim((string) ($_GET['status'] ?? ''));
$where = '';
$params = [];
if (in_array($fStatus, ['menunggu', 'diproses', 'berhasil', 'gagal'], true)) {
    $where = 'WHERE rf.status_refund = :st';
    $params[':st'] = $fStatus;
}

$sql = "SELECT rf.*, pb.alasan, pb.id_pesanan, p.kode_pesanan, pgn.nama AS nama_penyewa, pgn.no_telepon,
               byr.metode, adm.nama AS nama_admin
        FROM refund rf
        JOIN pembatalan pb ON pb.id_pembatalan = rf.id_pembatalan
        JOIN pesanan p ON p.id_pesanan = pb.id_pesanan
        JOIN pengguna pgn ON pgn.id_pengguna = p.id_pengguna
        JOIN pembayaran byr ON byr.id_pembayaran = rf.id_pembayaran
        LEFT JOIN pengguna adm ON adm.id_pengguna = rf.id_admin
        $where
        ORDER BY rf.dibuat_pada DESC";

$st = $pdo->prepare($sql);
$st->execute($params);
$refundList = $st->fetchAll();

$ringkas = $pdo->query("SELECT
    SUM(status_refund = 'menunggu') AS menunggu,
    SUM(status_refund = 'diproses') AS diproses,
    SUM(CASE WHEN status_refund = 'berhasil' THEN nominal_refund ELSE 0 END) AS total_cair
    FROM refund")->fetch();

$judul = 'Manajemen Refund';
$menu = 'refund';
require __DIR__ . '/../includes/admin_atas.php';
?>
<div class="admin-hero">
    <div>
        <span class="eyebrow">Keuangan &amp; Refund</span>
        <h1>Manajemen Pengembalian Dana (Refund)</h1>
        <p class="muted">Kelola pengembalian dana untuk pesanan berbayar yang pembatalannya telah disetujui (potongan <?= PERSEN_POTONGAN_REFUND ?>%).</p>
    </div>
</div>

<div class="grid grid-3 mb-3">
    <div class="stat"><div class="stat-top"><span class="stat-label">Menunggu Proses</span><span class="stat-icon orange"><span class="material-symbols-outlined">hourglass_top</span></span></div><div class="stat-value"><?= (int) ($ringkas['menunggu'] ?? 0) ?></div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Sedang Diproses</span><span class="stat-icon blue"><span class="material-symbols-outlined">sync</span></span></div><div class="stat-value"><?= (int) ($ringkas['diproses'] ?? 0) ?></div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Total Refund Berhasil</span><span class="stat-icon"><span class="material-symbols-outlined">payments</span></span></div><div class="stat-value"><?= rupiah($ringkas['total_cair'] ?? 0) ?></div></div>
</div>

<div class="tabs mb-3">
    <a href="<?= url('admin/refund.php') ?>" class="<?= $fStatus === '' ? 'active' : '' ?>">Semua</a>
    <a href="<?= url('admin/refund.php?status=menunggu') ?>" class="<?= $fStatus === 'menunggu' ? 'active' : '' ?>">Menunggu</a>
    <a href="<?= url('admin/refund.php?status=diproses') ?>" class="<?= $fStatus === 'diproses' ? 'active' : '' ?>">Diproses</a>
    <a href="<?= url('admin/refund.php?status=berhasil') ?>" class="<?= $fStatus === 'berhasil' ? 'active' : '' ?>">Berhasil</a>
    <a href="<?= url('admin/refund.php?status=gagal') ?>" class="<?= $fStatus === 'gagal' ? 'active' : '' ?>">Gagal</a>
</div>

<div class="card card-flush">
    <?php if ($refundList): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Pesanan</th><th>Penyewa</th><th>Nominal Dasar</th><th>Potongan</th><th>Nominal Refund</th><th>Status</th><th>Admin Pemroses</th><th class="text-right">Perbarui Status</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($refundList as $rf): ?>
                        <tr>
                            <td><a href="<?= url('admin/pesanan.php?id=' . urlencode($rf['id_pesanan'])) ?>"><strong><?= e($rf['kode_pesanan']) ?></strong></a><div class="small muted"><?= e($rf['metode']) ?></div></td>
                            <td><?= e($rf['nama_penyewa']) ?><div class="small muted"><?= e($rf['no_telepon']) ?></div></td>
                            <td><?= rupiah($rf['nominal_dasar']) ?></td>
                            <td><?= (int) $rf['persentase_potongan'] ?>% (<?= rupiah($rf['nominal_potongan']) ?>)</td>
                            <td class="fw-bold" style="color:var(--primary)"><?= rupiah($rf['nominal_refund']) ?></td>
                            <td><?= badge($rf['status_refund']) ?></td>
                            <td class="small muted"><?= e($rf['nama_admin'] ?? '-') ?><br><?= $rf['diproses_pada'] ? e(tglIndo($rf['diproses_pada'], true)) : '-' ?></td>
                            <td class="text-right">
                                <?php if (in_array($rf['status_refund'], ['menunggu', 'diproses', 'gagal'], true)): ?>
                                    <form method="POST" action="<?= url('proses/admin_pembatalan.php') ?>" class="flex" style="justify-content:flex-end">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="aksi" value="status_refund">
                                        <input type="hidden" name="id_refund" value="<?= e($rf['id_refund']) ?>">
                                        <select name="status_refund" class="input" style="min-height:34px;padding:4px 8px;width:auto">
                                            <option value="diproses" <?= $rf['status_refund'] === 'diproses' ? 'selected' : '' ?>>Diproses</option>
                                            <option value="berhasil">Berhasil</option>
                                            <option value="gagal">Gagal</option>
                                        </select>
                                        <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                    </form>
                                <?php else: ?>
                                    <span class="small muted">Selesai</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty"><span class="material-symbols-outlined">currency_exchange</span>Belum ada data refund.</div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_bawah.php'; ?>
