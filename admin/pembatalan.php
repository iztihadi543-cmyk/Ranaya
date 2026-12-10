<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$admin = wajibPeran('admin', 'superadmin');
prosesKedaluwarsa($pdo);

$tab = (string) ($_GET['tab'] ?? 'diajukan');
if (!in_array($tab, ['diajukan', 'semua'], true)) {
    $tab = 'diajukan';
}

$where = $tab === 'diajukan' ? "WHERE pb.status_pembatalan = 'diajukan'" : '';
$daftar = $pdo->query("SELECT pb.*, p.kode_pesanan, p.tanggal_mulai, p.tanggal_selesai, p.status_pesanan,
                              pgn.nama AS nama_penyewa, pgn.no_telepon,
                              adm.nama AS nama_admin,
                              (SELECT b.nominal FROM pembayaran b WHERE b.id_pesanan = p.id_pesanan AND b.status_pembayaran = 'berhasil' ORDER BY b.dibuat_pada DESC LIMIT 1) AS nominal_bayar,
                              rf.nominal_refund, rf.status_refund
                       FROM pembatalan pb
                       JOIN pesanan p ON p.id_pesanan = pb.id_pesanan
                       JOIN pengguna pgn ON pgn.id_pengguna = pb.id_pengguna
                       LEFT JOIN pengguna adm ON adm.id_pengguna = pb.id_admin
                       LEFT JOIN refund rf ON rf.id_pembatalan = pb.id_pembatalan
                       $where
                       ORDER BY pb.diajukan_pada DESC")->fetchAll();

$judul = 'Manajemen Pembatalan';
$menu = 'pembatalan';
require __DIR__ . '/../includes/admin_atas.php';
?>
<div class="admin-hero">
    <div>
        <span class="eyebrow">Pembatalan Pesanan</span>
        <h1>Pengajuan Pembatalan Sewa</h1>
        <p class="muted">Pembatalan pesanan berbayar sebelum pengambilan dikenakan potongan refund <?= PERSEN_POTONGAN_REFUND ?>%.</p>
    </div>
    <a href="<?= url('admin/refund.php') ?>" class="btn btn-outline">Kelola Refund</a>
</div>

<div class="tabs mb-3">
    <a href="<?= url('admin/pembatalan.php?tab=diajukan') ?>" class="<?= $tab === 'diajukan' ? 'active' : '' ?>">Menunggu Persetujuan</a>
    <a href="<?= url('admin/pembatalan.php?tab=semua') ?>" class="<?= $tab === 'semua' ? 'active' : '' ?>">Semua Riwayat</a>
</div>

<div class="card card-flush">
    <?php if ($daftar): ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Pesanan</th><th>Penyewa</th><th>Alasan Pembatalan</th><th>Estimasi Refund</th><th>Status</th><th class="text-right">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($daftar as $row):
                        $dasar = (int) ($row['nominal_bayar'] ?? 0);
                        $potongan = (int) round($dasar * PERSEN_POTONGAN_REFUND / 100);
                        $kembali = $dasar - $potongan;
                        ?>
                        <tr>
                            <td>
                                <a href="<?= url('admin/pesanan.php?id=' . urlencode($row['id_pesanan'])) ?>"><strong><?= e($row['kode_pesanan']) ?></strong></a>
                                <div class="small muted"><?= e(tglIndo($row['tanggal_mulai'])) ?> – <?= e(tglIndo($row['tanggal_selesai'])) ?></div>
                            </td>
                            <td><?= e($row['nama_penyewa']) ?><div class="small muted"><?= e($row['no_telepon']) ?></div></td>
                            <td>
                                <?= e($row['alasan']) ?>
                                <div class="small muted mt-1">Diajukan <?= e(tglIndo($row['diajukan_pada'], true)) ?></div>
                            </td>
                            <td>
                                <?php if ($dasar > 0): ?>
                                    <strong><?= rupiah($row['nominal_refund'] ?? $kembali) ?></strong>
                                    <div class="small muted">Dari <?= rupiah($dasar) ?> (−<?= PERSEN_POTONGAN_REFUND ?>%)</div>
                                    <?php if ($row['status_refund']): ?><div class="mt-1"><?= badge($row['status_refund']) ?></div><?php endif; ?>
                                <?php else: ?>
                                    <span class="muted">Tanpa pembayaran</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= badge($row['status_pembatalan']) ?>
                                <?php if ($row['nama_admin']): ?><div class="small muted mt-1">Oleh <?= e($row['nama_admin']) ?></div><?php endif; ?>
                            </td>
                            <td class="text-right">
                                <?php if ($row['status_pembatalan'] === 'diajukan'): ?>
                                    <form method="POST" action="<?= url('proses/admin_pembatalan.php') ?>" class="flex" style="justify-content:flex-end">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="id_pembatalan" value="<?= e($row['id_pembatalan']) ?>">
                                        <button type="submit" name="aksi" value="tolak" class="btn btn-danger btn-sm">Tolak</button>
                                        <button type="submit" name="aksi" value="setujui" class="btn btn-primary btn-sm">Setujui &amp; Buat Refund</button>
                                    </form>
                                <?php elseif ($row['status_refund']): ?>
                                    <a href="<?= url('admin/refund.php') ?>" class="btn btn-outline btn-sm">Lihat Refund</a>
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
        <div class="empty"><span class="material-symbols-outlined">cancel</span>Tidak ada data pembatalan.</div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_bawah.php'; ?>
