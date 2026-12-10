<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$penyewa = wajibPeran('penyewa');
prosesKedaluwarsa($pdo);

$uid = $penyewa['id_pengguna'];

$stStat = $pdo->prepare("SELECT
    COUNT(*) AS total,
    SUM(status_pesanan = 'menunggu_pembayaran') AS menunggu_bayar,
    SUM(status_pesanan IN ('menunggu_persiapan','siap_diambil','sedang_disewa')) AS aktif,
    SUM(status_pesanan = 'selesai') AS selesai
    FROM pesanan WHERE id_pengguna = ?");
$stStat->execute([$uid]);
$stat = $stStat->fetch();

// Pesanan terbaru beserta total & pembayaran terakhir
$stOrd = $pdo->prepare("SELECT p.*,
    (SELECT COALESCE(SUM(d.subtotal),0) FROM detail_pesanan d WHERE d.id_pesanan = p.id_pesanan) AS total_biaya,
    (SELECT b.status_pembayaran FROM pembayaran b WHERE b.id_pesanan = p.id_pesanan ORDER BY b.dibuat_pada DESC, b.id_pembayaran DESC LIMIT 1) AS status_bayar,
    (SELECT b.catatan_admin FROM pembayaran b WHERE b.id_pesanan = p.id_pesanan ORDER BY b.dibuat_pada DESC, b.id_pembayaran DESC LIMIT 1) AS catatan_bayar
    FROM pesanan p
    WHERE p.id_pengguna = ?
    ORDER BY p.dibuat_pada DESC");
$stOrd->execute([$uid]);
$semuaPesanan = $stOrd->fetchAll();

$menungguBayar = [];
$sewaAktif = [];
$notifikasi = [];

foreach ($semuaPesanan as $p) {
    if ($p['status_pesanan'] === 'menunggu_pembayaran') {
        $menungguBayar[] = $p;
        if ($p['status_bayar'] === 'ditolak') {
            $notifikasi[] = [
                'ikon' => 'warning',
                'warna' => 'orange',
                'judul' => 'Pembayaran ' . $p['kode_pesanan'] . ' ditolak',
                'isi' => ($p['catatan_bayar'] ?: 'Bukti pembayaran tidak valid.') . ' Unggah ulang sebelum batas waktu.',
                'link' => 'penyewa/pembayaran.php?id=' . urlencode($p['id_pesanan']),
            ];
        } elseif ($p['status_bayar'] === 'menunggu_verifikasi') {
            $notifikasi[] = [
                'ikon' => 'hourglass_top',
                'warna' => 'blue',
                'judul' => 'Bukti bayar ' . $p['kode_pesanan'] . ' sedang diperiksa',
                'isi' => 'Menunggu verifikasi manual admin basecamp.',
                'link' => 'penyewa/pembayaran.php?id=' . urlencode($p['id_pesanan']),
            ];
        }
    }
    if (in_array($p['status_pesanan'], ['menunggu_persiapan', 'siap_diambil', 'sedang_disewa'], true)) {
        $sewaAktif[] = $p;
    }
    if ($p['status_pesanan'] === 'siap_diambil') {
        $notifikasi[] = [
            'ikon' => 'inventory',
            'warna' => '',
            'judul' => $p['kode_pesanan'] . ' siap diambil di basecamp',
            'isi' => 'Bawa identitas asli (KTP/SIM) saat pengambilan alat.',
            'link' => 'penyewa/pesanan.php?id=' . urlencode($p['id_pesanan']),
        ];
    }
    if ($p['status_pesanan'] === 'sedang_disewa' && time() > strtotime($p['tanggal_selesai'] . ' ' . JAM_BATAS_KEMBALI)) {
        $notifikasi[] = [
            'ikon' => 'schedule',
            'warna' => 'red',
            'judul' => 'Batas kembali ' . $p['kode_pesanan'] . ' terlewat',
            'isi' => 'Segera kembalikan alat ke basecamp. Denda ' . rupiah(TARIF_DENDA_PER_JAM) . '/unit/jam berlaku.',
            'link' => 'penyewa/pesanan.php?id=' . urlencode($p['id_pesanan']),
        ];
    }
}

// Notifikasi pembatalan/refund terbaru
$stRef = $pdo->prepare("SELECT p.id_pesanan, p.kode_pesanan, pb.status_pembatalan, rf.status_refund, rf.nominal_refund
                        FROM pembatalan pb
                        JOIN pesanan p ON p.id_pesanan = pb.id_pesanan
                        LEFT JOIN refund rf ON rf.id_pembatalan = pb.id_pembatalan
                        WHERE pb.id_pengguna = ?
                        ORDER BY pb.diajukan_pada DESC LIMIT 3");
$stRef->execute([$uid]);
foreach ($stRef->fetchAll() as $rf) {
    if ($rf['status_pembatalan'] === 'disetujui' || $rf['status_refund']) {
        $notifikasi[] = [
            'ikon' => 'currency_exchange',
            'warna' => 'blue',
            'judul' => 'Pembatalan ' . $rf['kode_pesanan'] . ' · ' . labelStatus($rf['status_pembatalan']),
            'isi' => $rf['status_refund'] ? ('Refund ' . rupiah($rf['nominal_refund']) . ' (' . labelStatus($rf['status_refund']) . ')') : 'Pembatalan disetujui.',
            'link' => 'penyewa/pesanan.php?id=' . urlencode($rf['id_pesanan']),
        ];
    }
}

$judul = 'Dashboard Penyewa';
$menu = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<main class="page">
    <div class="container">
        <div class="page-header flex-between">
            <div>
                <span class="eyebrow">Area Penyewa</span>
                <h1>Halo, <?= e($penyewa['nama']) ?></h1>
                <p>Pantau pesanan aktif, jadwal pengambilan, pembayaran, dan riwayat sewa Anda.</p>
            </div>
            <a href="<?= url('penyewa/katalog.php') ?>" class="btn btn-accent"><span class="material-symbols-outlined">explore</span>Sewa Peralatan</a>
        </div>

        <?= tampilFlash() ?>

        <?php if (!empty($_SESSION['keranjang']['item'])): ?>
            <div class="alert alert-info flex-between">
                <div class="flex">
                    <span class="material-symbols-outlined">shopping_bag</span>
                    <span>Anda memiliki <strong><?= (int) array_sum($_SESSION['keranjang']['item']) ?> unit</strong> di keranjang yang siap untuk checkout.</span>
                </div>
                <a href="<?= url('penyewa/checkout.php') ?>" class="btn btn-accent btn-sm">Lanjut Checkout</a>
            </div>
        <?php endif; ?>

        <div class="grid grid-4 mb-3">
            <div class="stat">
                <div class="stat-top"><span class="stat-label">Menunggu Bayar</span><span class="stat-icon orange"><span class="material-symbols-outlined">payments</span></span></div>
                <div class="stat-value"><?= (int) ($stat['menunggu_bayar'] ?? 0) ?></div>
                <div class="stat-sub">Perlu unggah / verifikasi bukti</div>
            </div>
            <div class="stat">
                <div class="stat-top"><span class="stat-label">Pesanan Aktif</span><span class="stat-icon blue"><span class="material-symbols-outlined">camping</span></span></div>
                <div class="stat-value"><?= (int) ($stat['aktif'] ?? 0) ?></div>
                <div class="stat-sub">Persiapan, siap ambil &amp; disewa</div>
            </div>
            <div class="stat">
                <div class="stat-top"><span class="stat-label">Riwayat Selesai</span><span class="stat-icon"><span class="material-symbols-outlined">task_alt</span></span></div>
                <div class="stat-value"><?= (int) ($stat['selesai'] ?? 0) ?></div>
                <div class="stat-sub">Penyewaan tuntas</div>
            </div>
            <div class="stat">
                <div class="stat-top"><span class="stat-label">Total Pesanan</span><span class="stat-icon"><span class="material-symbols-outlined">receipt_long</span></span></div>
                <div class="stat-value"><?= (int) ($stat['total'] ?? 0) ?></div>
                <div class="stat-sub">Seluruh transaksi akun Anda</div>
            </div>
        </div>

        <div class="two-col">
            <div class="stack">
                <?php if ($menungguBayar): ?>
                    <div class="card">
                        <div class="card-head">
                            <h3>Menunggu Pembayaran</h3>
                        </div>
                        <div class="stack" style="gap:12px">
                            <?php foreach ($menungguBayar as $mb): ?>
                                <div class="pay-box flex-between">
                                    <div>
                                        <strong><?= e($mb['kode_pesanan']) ?></strong> · <?= badge(statusBayarPesanan($mb['status_bayar'])) ?>
                                        <div class="small muted mt-1">Tagihan <?= rupiah($mb['total_biaya']) ?> · Batas <?= e(tglIndo($mb['batas_pembayaran'], true)) ?> WIB</div>
                                    </div>
                                    <a href="<?= url('penyewa/pembayaran.php?id=' . urlencode($mb['id_pesanan'])) ?>" class="btn btn-accent btn-sm">
                                        <?= $mb['status_bayar'] === 'menunggu_verifikasi' ? 'Lihat Status' : 'Upload Bukti' ?>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-head">
                        <h3>Penyewaan Aktif</h3>
                        <a href="<?= url('penyewa/pesanan.php') ?>" class="btn btn-ghost btn-sm">Lihat Semua</a>
                    </div>
                    <?php if ($sewaAktif): ?>
                        <div class="table-wrap">
                            <table class="table">
                                <thead><tr><th>Kode</th><th>Periode</th><th>Total</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                                <tbody>
                                    <?php foreach ($sewaAktif as $sa): ?>
                                        <tr>
                                            <td><strong><?= e($sa['kode_pesanan']) ?></strong></td>
                                            <td><?= e(tglIndo($sa['tanggal_mulai'])) ?> – <?= e(tglIndo($sa['tanggal_selesai'])) ?></td>
                                            <td class="fw-bold"><?= rupiah($sa['total_biaya']) ?></td>
                                            <td><?= badge($sa['status_pesanan']) ?></td>
                                            <td class="text-right"><a href="<?= url('penyewa/pesanan.php?id=' . urlencode($sa['id_pesanan'])) ?>" class="btn btn-outline btn-sm">Detail</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty"><span class="material-symbols-outlined">hiking</span>Belum ada penyewaan aktif saat ini.</div>
                    <?php endif; ?>
                </div>

                <div class="card card-flush">
                    <div class="card-head">
                        <h3>Riwayat Pesanan Terbaru</h3>
                    </div>
                    <?php if ($semuaPesanan): ?>
                        <div class="table-wrap">
                            <table class="table">
                                <thead><tr><th>Kode</th><th>Tanggal Sewa</th><th>Total</th><th>Status</th><th class="text-right">Detail</th></tr></thead>
                                <tbody>
                                    <?php foreach (array_slice($semuaPesanan, 0, 5) as $rp): ?>
                                        <tr>
                                            <td><strong><?= e($rp['kode_pesanan']) ?></strong></td>
                                            <td><?= e(tglIndo($rp['tanggal_mulai'])) ?> – <?= e(tglIndo($rp['tanggal_selesai'])) ?></td>
                                            <td><?= rupiah($rp['total_biaya']) ?></td>
                                            <td><?= badge($rp['status_pesanan']) ?></td>
                                            <td class="text-right"><a href="<?= url('penyewa/pesanan.php?id=' . urlencode($rp['id_pesanan'])) ?>" class="btn btn-ghost btn-sm">Buka</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty"><span class="material-symbols-outlined">receipt_long</span>Anda belum memiliki riwayat pesanan.</div>
                    <?php endif; ?>
                </div>
            </div>

            <aside class="stack">
                <div class="card">
                    <div class="card-head">
                        <h3>Notifikasi</h3>
                    </div>
                    <?php if ($notifikasi): ?>
                        <?php foreach (array_slice($notifikasi, 0, 5) as $n): ?>
                            <a href="<?= url($n['link']) ?>" class="notif" style="color:inherit">
                                <span class="stat-icon <?= e($n['warna']) ?>"><span class="material-symbols-outlined"><?= e($n['ikon']) ?></span></span>
                                <div>
                                    <div class="fw-bold small"><?= e($n['judul']) ?></div>
                                    <div class="small muted"><?= e($n['isi']) ?></div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="muted small">Tidak ada pemberitahuan baru.</p>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <div class="card-head">
                        <h3>Profil Saya</h3>
                        <a href="<?= url('penyewa/profil.php') ?>" class="btn btn-outline btn-sm">Ubah</a>
                    </div>
                    <dl class="detail-grid" style="grid-template-columns:1fr">
                        <div><dt>Nama</dt><dd><?= e($penyewa['nama']) ?></dd></div>
                        <div><dt>Email</dt><dd><?= e($penyewa['email']) ?></dd></div>
                        <div><dt>No. Telepon</dt><dd><?= e($penyewa['no_telepon']) ?></dd></div>
                    </dl>
                </div>
            </aside>
        </div>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
