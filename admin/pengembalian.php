<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$admin = wajibPeran('admin', 'superadmin');
prosesKedaluwarsa($pdo);

$tab = (string) ($_GET['tab'] ?? 'aktif');
if (!in_array($tab, ['aktif', 'riwayat', 'denda'], true)) {
    $tab = 'aktif';
}
$pilihId = trim((string) ($_GET['id'] ?? ''));

$sewaAktif = $pdo->query("SELECT p.*, pgn.nama AS nama_penyewa, pgn.no_telepon,
    (SELECT COUNT(*) FROM alokasi_unit a JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
     WHERE d.id_pesanan = p.id_pesanan AND a.status_alokasi = 'aktif') AS jumlah_unit
    FROM pesanan p
    JOIN pengguna pgn ON pgn.id_pengguna = p.id_pengguna
    WHERE p.status_pesanan = 'sedang_disewa'
    ORDER BY p.tanggal_selesai ASC, p.dibuat_pada ASC")->fetchAll();

$jatuhTempo = 0;
foreach ($sewaAktif as $sa) {
    if (hitungJamTerlambat($sa['tanggal_selesai'], date('Y-m-d H:i:s')) > 0) {
        $jatuhTempo++;
    }
}

$dendaBelum = (int) $pdo->query("SELECT COUNT(*) FROM pengembalian WHERE status_denda = 'belum_dibayar' AND total_denda > 0")->fetchColumn();

$aktif = null;
$alokasiAktif = [];
if ($tab === 'aktif' && $sewaAktif) {
    foreach ($sewaAktif as $row) {
        if ($pilihId !== '' && $row['id_pesanan'] === $pilihId) {
            $aktif = $row;
            break;
        }
    }
    if (!$aktif) {
        $aktif = $sewaAktif[0];
    }
    $stAl = $pdo->prepare("SELECT a.id_alokasi, u.kode_unit, b.nama_barang, pg.waktu_pengambilan
                           FROM alokasi_unit a
                           JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
                           JOIN unit_barang u ON u.id_unit = a.id_unit
                           JOIN barang b ON b.id_barang = u.id_barang
                           LEFT JOIN pengambilan pg ON pg.id_alokasi = a.id_alokasi
                           WHERE d.id_pesanan = ? AND a.status_alokasi = 'aktif'
                           ORDER BY b.nama_barang, u.kode_unit");
    $stAl->execute([$aktif['id_pesanan']]);
    $alokasiAktif = $stAl->fetchAll();
}

$riwayatKembali = [];
if ($tab === 'riwayat' || $tab === 'denda') {
    $whereDenda = $tab === 'denda' ? "WHERE pk.status_denda = 'belum_dibayar' AND pk.total_denda > 0" : '';
    $riwayatKembali = $pdo->query("SELECT pk.*, u.kode_unit, b.nama_barang, p.id_pesanan, p.kode_pesanan, p.tanggal_selesai,
                                          pgn.nama AS nama_penyewa, adm.nama AS nama_admin
                                   FROM pengembalian pk
                                   JOIN alokasi_unit a ON a.id_alokasi = pk.id_alokasi
                                   JOIN unit_barang u ON u.id_unit = a.id_unit
                                   JOIN barang b ON b.id_barang = u.id_barang
                                   JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
                                   JOIN pesanan p ON p.id_pesanan = d.id_pesanan
                                   JOIN pengguna pgn ON pgn.id_pengguna = p.id_pengguna
                                   JOIN pengguna adm ON adm.id_pengguna = pk.id_admin
                                   $whereDenda
                                   ORDER BY pk.waktu_dikembalikan DESC LIMIT 50")->fetchAll();
}

$judul = 'Pengembalian & Denda';
$menu = 'pengembalian';
require __DIR__ . '/../includes/admin_atas.php';
?>
<div class="admin-hero">
    <div>
        <span class="eyebrow">Inbound &amp; Inspeksi</span>
        <h1>Pengembalian Alat &amp; Perhitungan Denda</h1>
        <p class="muted">Periksa kondisi fisik unit yang dikembalikan. Keterlambatan dihitung <?= rupiah(TARIF_DENDA_PER_JAM) ?>/unit/jam (dibulatkan ke atas).</p>
    </div>
</div>

<div class="grid grid-3 mb-3">
    <div class="stat"><div class="stat-top"><span class="stat-label">Sedang Disewa</span><span class="stat-icon blue"><span class="material-symbols-outlined">hiking</span></span></div><div class="stat-value"><?= count($sewaAktif) ?></div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Melewati Batas Kembali</span><span class="stat-icon red"><span class="material-symbols-outlined">warning</span></span></div><div class="stat-value"><?= $jatuhTempo ?></div></div>
    <div class="stat"><div class="stat-top"><span class="stat-label">Unit Denda Belum Dibayar</span><span class="stat-icon orange"><span class="material-symbols-outlined">payments</span></span></div><div class="stat-value"><?= $dendaBelum ?></div></div>
</div>

<div class="tabs mb-3">
    <a href="<?= url('admin/pengembalian.php?tab=aktif') ?>" class="<?= $tab === 'aktif' ? 'active' : '' ?>">Sedang Disewa <span class="n">(<?= count($sewaAktif) ?>)</span></a>
    <a href="<?= url('admin/pengembalian.php?tab=denda') ?>" class="<?= $tab === 'denda' ? 'active' : '' ?>">Denda Belum Dibayar <span class="n">(<?= $dendaBelum ?>)</span></a>
    <a href="<?= url('admin/pengembalian.php?tab=riwayat') ?>" class="<?= $tab === 'riwayat' ? 'active' : '' ?>">Riwayat Pengembalian</a>
</div>

<?php if ($tab === 'aktif'): ?>
    <?php if (!$sewaAktif): ?>
        <div class="card empty"><span class="material-symbols-outlined">assignment_return</span>Tidak ada pesanan yang sedang disewa saat ini.</div>
    <?php else: ?>
        <div class="two-col" style="grid-template-columns:360px 1fr">
            <div class="stack" style="gap:10px">
                <?php foreach ($sewaAktif as $row):
                    $sel = $aktif && $aktif['id_pesanan'] === $row['id_pesanan'];
                    $jamTelat = hitungJamTerlambat($row['tanggal_selesai'], date('Y-m-d H:i:s'));
                    ?>
                    <a href="<?= url('admin/pengembalian.php?tab=aktif&id=' . urlencode($row['id_pesanan'])) ?>"
                       class="card" style="padding:16px;display:block;color:inherit;border-color:<?= $sel ? 'var(--primary)' : ($jamTelat > 0 ? '#F5C2C7' : 'var(--line)') ?>;box-shadow:<?= $sel ? 'var(--shadow-2)' : 'var(--shadow-1)' ?>">
                        <div class="flex-between mb-1">
                            <strong><?= e($row['kode_pesanan']) ?></strong>
                            <?php if ($jamTelat > 0): ?>
                                <span class="badge badge-dibatalkan"><i></i>Telat <?= $jamTelat ?> jam</span>
                            <?php else: ?>
                                <?= badge('sedang_disewa') ?>
                            <?php endif; ?>
                        </div>
                        <div class="fw-bold"><?= e($row['nama_penyewa']) ?></div>
                        <div class="small muted mt-1">Batas: <?= e(tglIndo($row['tanggal_selesai'])) ?>, <?= substr(JAM_BATAS_KEMBALI, 0, 5) ?> · <?= (int) $row['jumlah_unit'] ?> unit</div>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if ($aktif):
                $jamPreview = hitungJamTerlambat($aktif['tanggal_selesai'], date('Y-m-d H:i:s'));
                $dendaPerUnit = $jamPreview * TARIF_DENDA_PER_JAM;
                $totalDendaEst = $dendaPerUnit * count($alokasiAktif);
                ?>
                <div class="card">
                    <div class="card-head">
                        <div>
                            <span class="eyebrow">Inspeksi Pengembalian</span>
                            <h3><?= e($aktif['kode_pesanan']) ?> · <?= e($aktif['nama_penyewa']) ?></h3>
                            <div class="small muted">Telp: <?= e($aktif['no_telepon']) ?> · Batas kembali: <strong><?= e(tglIndo($aktif['tanggal_selesai'])) ?>, <?= substr(JAM_BATAS_KEMBALI, 0, 5) ?> WIB</strong></div>
                        </div>
                        <a href="<?= url('admin/pesanan.php?id=' . urlencode($aktif['id_pesanan'])) ?>" class="btn btn-outline btn-sm">Detail Pesanan</a>
                    </div>

                    <form method="POST" action="<?= url('proses/pengembalian.php') ?>" id="form-pengembalian">
                        <?= csrfField() ?>
                        <input type="hidden" name="aksi" value="konfirmasi">
                        <input type="hidden" name="id_pesanan" value="<?= e($aktif['id_pesanan']) ?>">

                        <div class="grid grid-2">
                            <div class="form-group">
                                <label for="waktu_dikembalikan">Waktu Dikembalikan Aktual</label>
                                <input class="input" type="datetime-local" id="waktu_dikembalikan" name="waktu_dikembalikan" value="<?= date('Y-m-d\TH:i') ?>" required>
                            </div>
                            <div class="form-group">
                                <label for="status_denda">Status Pembayaran Denda (bila terlambat)</label>
                                <select class="input" id="status_denda" name="status_denda">
                                    <option value="dibayar">Dibayar Langsung di Basecamp</option>
                                    <option value="belum_dibayar">Belum Dibayar (Tagih Kemudian)</option>
                                    <option value="dibebaskan">Dibebaskan (Kebijakan Admin)</option>
                                </select>
                            </div>
                        </div>

                        <div class="pay-box mb-3" id="box-preview-denda" data-batas="<?= e($aktif['tanggal_selesai'] . ' ' . JAM_BATAS_KEMBALI) ?>" data-tarif="<?= TARIF_DENDA_PER_JAM ?>" data-unit="<?= count($alokasiAktif) ?>">
                            <div class="flex-between">
                                <span>Estimasi Keterlambatan (<?= count($alokasiAktif) ?> unit)</span>
                                <strong id="preview-jam"><?= $jamPreview ?> jam</strong>
                            </div>
                            <div class="flex-between mt-1">
                                <span>Estimasi Total Denda (<?= rupiah(TARIF_DENDA_PER_JAM) ?>/unit/jam)</span>
                                <strong id="preview-denda" style="color:<?= $totalDendaEst > 0 ? 'var(--danger)' : 'var(--primary)' ?>"><?= rupiah($totalDendaEst) ?></strong>
                            </div>
                        </div>

                        <h4 class="mb-2">Inspeksi Kondisi Setiap Unit</h4>
                        <div class="table-wrap mb-3">
                            <table class="table">
                                <thead><tr><th>Kode Unit</th><th>Produk</th><th>Kondisi Kembali</th><th>Catatan Kondisi / Kerusakan</th></tr></thead>
                                <tbody>
                                    <?php foreach ($alokasiAktif as $al): ?>
                                        <tr>
                                            <td><code><strong><?= e($al['kode_unit']) ?></strong></code></td>
                                            <td><?= e($al['nama_barang']) ?></td>
                                            <td>
                                                <select name="kondisi_kembali[<?= e($al['id_alokasi']) ?>]" class="input" style="min-height:38px">
                                                    <option value="baik">Baik (Siap Sewa)</option>
                                                    <option value="perlu_perawatan">Perlu Perawatan</option>
                                                    <option value="rusak">Rusak</option>
                                                </select>
                                            </td>
                                            <td>
                                                <input class="input" style="min-height:38px" name="catatan_kondisi[<?= e($al['id_alokasi']) ?>]" maxlength="500" placeholder="Keterangan kondisi unit…">
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <p class="hint mb-2">Unit yang ditandai "Perlu Perawatan" atau "Rusak" otomatis berstatus <strong>Perawatan</strong> dan tidak ditawarkan kepada penyewa.</p>

                        <button type="submit" class="btn btn-primary btn-block btn-lg" id="btn-konfirmasi-kembali">
                            <span class="material-symbols-outlined">assignment_turned_in</span>Konfirmasi Pengembalian Alat
                        </button>
                    </form>
                </div>
                <script>
                (function () {
                    var inp = document.getElementById('waktu_dikembalikan');
                    var box = document.getElementById('box-preview-denda');
                    if (!inp || !box) return;
                    var batas = new Date(box.dataset.batas.replace(' ', 'T')).getTime();
                    var tarif = parseInt(box.dataset.tarif, 10);
                    var unit = parseInt(box.dataset.unit, 10);
                    function upd() {
                        var t = new Date(inp.value).getTime();
                        var jam = (!isNaN(t) && t > batas) ? Math.ceil((t - batas) / 3600000) : 0;
                        var total = jam * tarif * unit;
                        document.getElementById('preview-jam').textContent = jam + ' jam';
                        var el = document.getElementById('preview-denda');
                        el.textContent = 'Rp' + total.toLocaleString('id-ID');
                        el.style.color = total > 0 ? 'var(--danger)' : 'var(--primary)';
                    }
                    inp.addEventListener('input', upd);
                })();
                </script>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php else: ?>
    <div class="card card-flush">
        <?php if ($riwayatKembali): ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr><th>Pesanan</th><th>Penyewa</th><th>Unit</th><th>Dikembalikan</th><th>Kondisi</th><th>Denda</th><th>Status Denda</th><th class="text-right">Aksi</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($riwayatKembali as $rk): ?>
                            <tr>
                                <td><a href="<?= url('admin/pesanan.php?id=' . urlencode($rk['id_pesanan'])) ?>"><strong><?= e($rk['kode_pesanan']) ?></strong></a></td>
                                <td><?= e($rk['nama_penyewa']) ?></td>
                                <td><code><?= e($rk['kode_unit']) ?></code><div class="small muted"><?= e($rk['nama_barang']) ?></div></td>
                                <td><?= e(tglIndo($rk['waktu_dikembalikan'], true)) ?><div class="small muted">Telat <?= (int) $rk['jam_terlambat'] ?> jam</div></td>
                                <td><?= badge($rk['kondisi_kembali']) ?><?php if ($rk['catatan_kondisi']): ?><div class="small muted"><?= e($rk['catatan_kondisi']) ?></div><?php endif; ?></td>
                                <td class="fw-bold"><?= rupiah($rk['total_denda']) ?></td>
                                <td><?= badge($rk['status_denda']) ?></td>
                                <td class="text-right">
                                    <?php if ($rk['status_denda'] === 'belum_dibayar' && (int) $rk['total_denda'] > 0): ?>
                                        <form method="POST" action="<?= url('proses/pengembalian.php') ?>" class="flex" style="justify-content:flex-end">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="aksi" value="status_denda">
                                            <input type="hidden" name="id_pengembalian" value="<?= e($rk['id_pengembalian']) ?>">
                                            <button type="submit" name="status_denda" value="dibayar" class="btn btn-primary btn-sm">Lunas</button>
                                            <button type="submit" name="status_denda" value="dibebaskan" class="btn btn-ghost btn-sm">Bebaskan</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="small muted"><?= e($rk['nama_admin']) ?></span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty"><span class="material-symbols-outlined">assignment_return</span>Belum ada data pada daftar ini.</div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_bawah.php'; ?>
