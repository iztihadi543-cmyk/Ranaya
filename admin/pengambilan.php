<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$admin = wajibPeran('admin', 'superadmin');
prosesKedaluwarsa($pdo);

$pilihId = trim((string) ($_GET['id'] ?? ''));

$antrean = $pdo->query("SELECT p.*, pgn.nama AS nama_penyewa, pgn.no_telepon,
    (SELECT COUNT(*) FROM alokasi_unit a JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
     WHERE d.id_pesanan = p.id_pesanan AND a.status_alokasi = 'ditahan') AS jumlah_unit
    FROM pesanan p
    JOIN pengguna pgn ON pgn.id_pengguna = p.id_pengguna
    WHERE p.status_pesanan = 'siap_diambil'
    ORDER BY p.tanggal_mulai ASC, p.dibuat_pada ASC")->fetchAll();

$persiapanCount = (int) $pdo->query("SELECT COUNT(*) FROM pesanan WHERE status_pesanan = 'menunggu_persiapan'")->fetchColumn();
$ambilHariIni = (int) $pdo->query("SELECT COUNT(DISTINCT d.id_pesanan) FROM pengambilan pg
    JOIN alokasi_unit a ON a.id_alokasi = pg.id_alokasi
    JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
    WHERE DATE(pg.waktu_pengambilan) = CURDATE()")->fetchColumn();

$aktif = null;
if ($antrean) {
    foreach ($antrean as $row) {
        if ($pilihId !== '' && $row['id_pesanan'] === $pilihId) {
            $aktif = $row;
            break;
        }
    }
    if (!$aktif) {
        $aktif = $antrean[0];
    }
}

$alokasiAktif = [];
if ($aktif) {
    $stAl = $pdo->prepare("SELECT a.id_alokasi, u.kode_unit, u.kondisi, b.nama_barang
                           FROM alokasi_unit a
                           JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
                           JOIN unit_barang u ON u.id_unit = a.id_unit
                           JOIN barang b ON b.id_barang = u.id_barang
                           WHERE d.id_pesanan = ? AND a.status_alokasi = 'ditahan'
                           ORDER BY b.nama_barang, u.kode_unit");
    $stAl->execute([$aktif['id_pesanan']]);
    $alokasiAktif = $stAl->fetchAll();
}

$riwayatAmbil = $pdo->query("SELECT p.id_pesanan, p.kode_pesanan, pgn.nama AS nama_penyewa,
    MAX(pg.waktu_pengambilan) AS waktu_ambil, COUNT(*) AS unit_diserahkan, adm.nama AS nama_admin
    FROM pengambilan pg
    JOIN alokasi_unit a ON a.id_alokasi = pg.id_alokasi
    JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
    JOIN pesanan p ON p.id_pesanan = d.id_pesanan
    JOIN pengguna pgn ON pgn.id_pengguna = p.id_pengguna
    JOIN pengguna adm ON adm.id_pengguna = pg.id_admin
    GROUP BY p.id_pesanan, p.kode_pesanan, pgn.nama, adm.nama
    ORDER BY waktu_ambil DESC LIMIT 10")->fetchAll();

$judul = 'Pengambilan Alat (Pickup)';
$menu = 'pengambilan';
require __DIR__ . '/../includes/admin_atas.php';
?>
<div class="admin-hero">
    <div>
        <span class="eyebrow">Handover Basecamp</span>
        <h1>Manajemen Pengambilan Alat (Pickup)</h1>
        <p class="muted">Periksa identitas asli penyewa secara fisik dan catat kondisi setiap unit sebelum serah terima.</p>
    </div>
    <?php if ($persiapanCount > 0): ?>
        <a href="<?= url('admin/pesanan.php?status=menunggu_persiapan') ?>" class="btn btn-outline">
            <?= $persiapanCount ?> Pesanan Perlu Disiapkan
        </a>
    <?php endif; ?>
</div>

<div class="grid grid-3 mb-3">
    <div class="stat"><div class="stat-top"><span class="stat-label">Siap Diambil</span><span class="stat-icon"><span class="material-symbols-outlined">local_shipping</span></span></div><div class="stat-value"><?= count($antrean) ?></div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Menunggu Persiapan</span><span class="stat-icon orange"><span class="material-symbols-outlined">inventory</span></span></div><div class="stat-value"><?= $persiapanCount ?></div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Diserahkan Hari Ini</span><span class="stat-icon blue"><span class="material-symbols-outlined">task_alt</span></span></div><div class="stat-value"><?= $ambilHariIni ?></div></div>
</div>

<?php if (!$antrean): ?>
    <div class="card empty mb-3">
        <span class="material-symbols-outlined">local_shipping</span>
        <p>Belum ada pesanan berstatus Siap Diambil saat ini.</p>
    </div>
<?php else: ?>
    <div class="two-col mb-3" style="grid-template-columns:360px 1fr">
        <div class="stack" style="gap:10px">
            <?php foreach ($antrean as $row):
                $sel = $aktif && $aktif['id_pesanan'] === $row['id_pesanan']; ?>
                <a href="<?= url('admin/pengambilan.php?id=' . urlencode($row['id_pesanan'])) ?>"
                   class="card" style="padding:16px;display:block;color:inherit;border-color:<?= $sel ? 'var(--primary)' : 'var(--line)' ?>;box-shadow:<?= $sel ? 'var(--shadow-2)' : 'var(--shadow-1)' ?>">
                    <div class="flex-between mb-1">
                        <strong><?= e($row['kode_pesanan']) ?></strong>
                        <?= badge($row['status_pesanan']) ?>
                    </div>
                    <div class="fw-bold"><?= e($row['nama_penyewa']) ?></div>
                    <div class="small muted mt-1"><?= e(tglIndo($row['tanggal_mulai'])) ?> – <?= e(tglIndo($row['tanggal_selesai'])) ?> · <?= (int) $row['jumlah_unit'] ?> unit</div>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($aktif): ?>
            <div class="card">
                <div class="card-head">
                    <div>
                        <span class="eyebrow">Checklist Serah Terima</span>
                        <h3><?= e($aktif['kode_pesanan']) ?> · <?= e($aktif['nama_penyewa']) ?></h3>
                        <div class="small muted">Telp: <?= e($aktif['no_telepon']) ?> · Periode <?= e(tglIndo($aktif['tanggal_mulai'])) ?> – <?= e(tglIndo($aktif['tanggal_selesai'])) ?></div>
                    </div>
                    <a href="<?= url('admin/pesanan.php?id=' . urlencode($aktif['id_pesanan'])) ?>" class="btn btn-outline btn-sm">Detail Pesanan</a>
                </div>

                <form method="POST" action="<?= url('proses/pengambilan.php') ?>" id="form-pengambilan">
                    <?= csrfField() ?>
                    <input type="hidden" name="id_pesanan" value="<?= e($aktif['id_pesanan']) ?>">

                    <div class="pay-box mb-3">
                        <label class="check">
                            <input type="checkbox" name="identitas_diperiksa" value="1" required id="cek-identitas">
                            <span>
                                <strong>Identitas asli penyewa (KTP/SIM) telah diperiksa secara fisik</strong>
                                <div class="small muted">Sesuai kebijakan keamanan data, aplikasi tidak menyimpan foto atau nomor identitas.</div>
                            </span>
                        </label>
                    </div>

                    <div class="form-group">
                        <label for="waktu_pengambilan">Waktu Pengambilan</label>
                        <input class="input" type="datetime-local" id="waktu_pengambilan" name="waktu_pengambilan" value="<?= date('Y-m-d\TH:i') ?>" required>
                    </div>

                    <h4 class="mb-2">Inspeksi Unit Keluar</h4>
                    <div class="table-wrap mb-3">
                        <table class="table">
                            <thead><tr><th>Kode Unit</th><th>Produk</th><th>Kondisi Keluar</th><th>Catatan Serah Terima</th></tr></thead>
                            <tbody>
                                <?php foreach ($alokasiAktif as $al): ?>
                                    <tr>
                                        <td><code><strong><?= e($al['kode_unit']) ?></strong></code></td>
                                        <td><?= e($al['nama_barang']) ?></td>
                                        <td>
                                            <select name="kondisi_keluar[<?= e($al['id_alokasi']) ?>]" class="input" style="min-height:38px">
                                                <option value="baik">Baik</option>
                                                <option value="perlu_perawatan">Perlu Perawatan</option>
                                                <option value="rusak">Rusak</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input class="input" style="min-height:38px" name="catatan[<?= e($al['id_alokasi']) ?>]" maxlength="255" placeholder="Kelengkapan / catatan…">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <button type="submit" class="btn btn-accent btn-block btn-lg" id="btn-konfirmasi-ambil">
                        <span class="material-symbols-outlined">how_to_reg</span>Konfirmasi Pengambilan Alat
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="card card-flush">
    <div class="card-head"><h3>Riwayat Pengambilan Terbaru</h3></div>
    <?php if ($riwayatAmbil): ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Kode Pesanan</th><th>Penyewa</th><th>Unit Diserahkan</th><th>Waktu Pengambilan</th><th>Petugas</th></tr></thead>
                <tbody>
                    <?php foreach ($riwayatAmbil as $ra): ?>
                        <tr>
                            <td><a href="<?= url('admin/pesanan.php?id=' . urlencode($ra['id_pesanan'])) ?>"><strong><?= e($ra['kode_pesanan']) ?></strong></a></td>
                            <td><?= e($ra['nama_penyewa']) ?></td>
                            <td><?= (int) $ra['unit_diserahkan'] ?> unit</td>
                            <td><?= e(tglIndo($ra['waktu_ambil'], true)) ?> WIB</td>
                            <td><?= e($ra['nama_admin']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty">Belum ada riwayat pengambilan.</div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin_bawah.php'; ?>
