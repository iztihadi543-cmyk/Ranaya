<?php
/*
|==========================================================================
| [POIN 3: ALUR DATA LINTAS PERAN - PANEL INSPEKSI & VERIFIKASI ADMIN]
| [POIN 4: MULTI-TABLE JOIN + CONDITIONAL AGGREGATION]
|==========================================================================
| Pasangan Back-end pemroses POST : proses/verifikasi.php
| Penyaji gambar bukti bayar      : berkas.php?id=<id_pembayaran>
*/

// =========================================================================
// BAGIAN A — BACK-END (Query Antrean Pembayaran & Cek Ketersediaan Stok)
// =========================================================================
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$admin = wajibPeran('admin', 'superadmin');
prosesKedaluwarsa($pdo);

// [1] Filter tab (whitelist) & pencarian dari $_GET
$tab = (string) ($_GET['tab'] ?? 'menunggu_verifikasi');
if (!in_array($tab, ['menunggu_verifikasi', 'berhasil', 'ditolak'], true)) {
    $tab = 'menunggu_verifikasi';
}
$q = trim((string) ($_GET['q'] ?? ''));
$pilihId = trim((string) ($_GET['id'] ?? ''));

// [2] [POIN 4: CONDITIONAL SUM] Hitung jumlah pembayaran per status dalam 1 query
$hitungTab = $pdo->query("SELECT
    SUM(status_pembayaran = 'menunggu_verifikasi') AS menunggu,
    SUM(status_pembayaran = 'berhasil') AS berhasil,
    SUM(status_pembayaran = 'ditolak') AS ditolak
    FROM pembayaran")->fetch();

$where = ['b.status_pembayaran = :st'];
$params = [':st' => $tab];
if ($q !== '') {
    $where[] = '(p.kode_pesanan LIKE :q1 OR pgn.nama LIKE :q2)';
    $params[':q1'] = '%' . $q . '%';
    $params[':q2'] = '%' . $q . '%';
}

// [3] [POIN 4: MULTI-TABLE JOIN (pembayaran + pesanan + pengguna penyewa + pengguna admin)]
$sql = "SELECT b.*, p.kode_pesanan, p.tanggal_mulai, p.tanggal_selesai, p.durasi_hari, p.status_pesanan,
               pgn.nama AS nama_penyewa, pgn.no_telepon, pgn.email,
               adm.nama AS nama_admin
        FROM pembayaran b
        JOIN pesanan p ON p.id_pesanan = b.id_pesanan
        JOIN pengguna pgn ON pgn.id_pengguna = p.id_pengguna
        LEFT JOIN pengguna adm ON adm.id_pengguna = b.id_admin
        WHERE " . implode(' AND ', $where) . "
        ORDER BY b.dibuat_pada " . ($tab === 'menunggu_verifikasi' ? 'ASC' : 'DESC');

$st = $pdo->prepare($sql);
$st->execute($params);
$daftar = $st->fetchAll();

// Item terpilih untuk panel inspeksi
$aktif = null;
if ($daftar) {
    foreach ($daftar as $row) {
        if ($pilihId !== '' && $row['id_pembayaran'] === $pilihId) {
            $aktif = $row;
            break;
        }
    }
    if (!$aktif) {
        $aktif = $daftar[0];
    }
}

// [4] Ambil detail item pesanan terpilih & hitung stok terkini untuk periode sewa tersebut
$detailAktif = [];
$stokCukup = true;
if ($aktif) {
    $stDet = $pdo->prepare("SELECT d.*, br.nama_barang FROM detail_pesanan d
                            JOIN barang br ON br.id_barang = d.id_barang
                            WHERE d.id_pesanan = ?");
    $stDet->execute([$aktif['id_pesanan']]);
    $detailAktif = $stDet->fetchAll();
    foreach ($detailAktif as &$d) {
        $d['tersedia'] = jumlahTersedia($pdo, $d['id_barang'], $aktif['tanggal_mulai'], $aktif['tanggal_selesai']);
        if ($d['tersedia'] < (int) $d['jumlah']) {
            $stokCukup = false;
        }
    }
    unset($d);
}

$judul = 'Verifikasi Pembayaran';
$menu = 'pembayaran';
require __DIR__ . '/../includes/admin_atas.php';

// =========================================================================
// BAGIAN B — FRONT-END (Tampilkan Bukti via berkas.php & Form Keputusan)
// =========================================================================
?>
<div class="admin-hero">
    <div>
        <span class="eyebrow">Verifikasi Manual</span>
        <h1>Antrean Verifikasi Pembayaran</h1>
        <p class="muted">Periksa bukti transfer atau QRIS pelanggan. Unit fisik ditahan otomatis ketika pembayaran disetujui.</p>
    </div>
</div>

<div class="flex-between mb-3">
    <div class="tabs">
        <a href="<?= url('admin/pembayaran.php?tab=menunggu_verifikasi') ?>" class="<?= $tab === 'menunggu_verifikasi' ? 'active' : '' ?>">Menunggu <span class="n">(<?= (int) ($hitungTab['menunggu'] ?? 0) ?>)</span></a>
        <a href="<?= url('admin/pembayaran.php?tab=berhasil') ?>" class="<?= $tab === 'berhasil' ? 'active' : '' ?>">Disetujui <span class="n">(<?= (int) ($hitungTab['berhasil'] ?? 0) ?>)</span></a>
        <a href="<?= url('admin/pembayaran.php?tab=ditolak') ?>" class="<?= $tab === 'ditolak' ? 'active' : '' ?>">Ditolak <span class="n">(<?= (int) ($hitungTab['ditolak'] ?? 0) ?>)</span></a>
    </div>
    <form method="GET" class="toolbar">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <input class="input" name="q" value="<?= e($q) ?>" placeholder="Cari kode pesanan / penyewa…">
        <button class="btn btn-outline btn-sm">Cari</button>
    </form>
</div>

<?php if (!$daftar): ?>
    <div class="card empty">
        <span class="material-symbols-outlined">verified</span>
        <p>Tidak ada pembayaran pada kategori ini.</p>
    </div>
<?php else: ?>
    <div class="two-col" style="grid-template-columns:380px 1fr">
        <div class="stack" style="gap:10px">
            <?php foreach ($daftar as $row):
                $selected = $aktif && $aktif['id_pembayaran'] === $row['id_pembayaran'];
                ?>
                <a href="<?= url('admin/pembayaran.php?tab=' . urlencode($tab) . '&id=' . urlencode($row['id_pembayaran'])) ?>"
                   class="card" style="padding:16px;display:block;color:inherit;border-color:<?= $selected ? 'var(--primary)' : 'var(--line)' ?>;box-shadow:<?= $selected ? 'var(--shadow-2)' : 'var(--shadow-1)' ?>">
                    <div class="flex-between mb-1">
                        <strong><?= e($row['kode_pesanan']) ?></strong>
                        <?= badge($row['status_pembayaran']) ?>
                    </div>
                    <div class="fw-bold"><?= e($row['nama_penyewa']) ?></div>
                    <div class="flex-between small muted mt-1">
                        <span><?= e($row['metode'] === 'transfer_bank' ? 'Transfer Bank' : 'QRIS') ?> · <?= rupiah($row['nominal']) ?></span>
                        <span><?= e(tglIndo($row['dibuat_pada'], true)) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <?php if ($aktif): ?>
            <div class="card">
                <div class="card-head">
                    <div>
                        <span class="eyebrow">Inspeksi Bukti</span>
                        <h3><?= e($aktif['kode_pesanan']) ?> · <?= e($aktif['nama_penyewa']) ?></h3>
                    </div>
                    <?= badge($aktif['status_pembayaran']) ?>
                </div>

                <div class="grid grid-2" style="align-items:start">
                    <div>
                        <!-- [POIN 3: BERKAS PRIVAT] Bukti bayar disajikan lewat berkas.php (dicek login & peran di DB) -->
                        <?php if ($aktif['bukti_pembayaran']): ?>
                            <a href="<?= url('berkas.php?id=' . urlencode($aktif['id_pembayaran'])) ?>" target="_blank" title="Klik untuk ukuran penuh">
                                <img class="proof-img" src="<?= url('berkas.php?id=' . urlencode($aktif['id_pembayaran'])) ?>" alt="Bukti pembayaran">
                            </a>
                            <p class="hint mt-1 text-center">Klik gambar untuk membuka di tab baru.</p>
                        <?php else: ?>
                            <div class="empty">Tidak ada berkas bukti pembayaran.</div>
                        <?php endif; ?>
                    </div>

                    <div class="stack">
                        <dl class="detail-grid">
                            <div><dt>Metode</dt><dd><?= e($aktif['metode'] === 'transfer_bank' ? 'Transfer Bank' : 'QRIS') ?></dd></div>
                            <div><dt>Nominal Tagihan</dt><dd class="fw-bold" style="color:var(--primary)"><?= rupiah($aktif['nominal']) ?></dd></div>
                            <div><dt>Periode Sewa</dt><dd><?= e(tglIndo($aktif['tanggal_mulai'])) ?> – <?= e(tglIndo($aktif['tanggal_selesai'])) ?> (<?= (int) $aktif['durasi_hari'] ?> hr)</dd></div>
                            <div><dt>Telepon</dt><dd><?= e($aktif['no_telepon']) ?></dd></div>
                            <div><dt>Waktu Upload</dt><dd><?= e(tglIndo($aktif['dibuat_pada'], true)) ?></dd></div>
                            <div><dt>Status Pesanan</dt><dd><?= badge($aktif['status_pesanan']) ?></dd></div>
                        </dl>

                        <div>
                            <h4 class="mb-1">Item &amp; Cek Ketersediaan Unit Saat Ini</h4>
                            <table class="table">
                                <thead><tr><th>Alat</th><th>Pesan</th><th>Stok Periode</th></tr></thead>
                                <tbody>
                                    <?php foreach ($detailAktif as $d): ?>
                                        <tr>
                                            <td><?= e($d['nama_barang']) ?></td>
                                            <td><?= (int) $d['jumlah'] ?> unit</td>
                                            <td>
                                                <?php if ($aktif['status_pembayaran'] === 'berhasil'): ?>
                                                    <span class="small muted">Sudah dialokasikan</span>
                                                <?php else: ?>
                                                    <strong style="color:<?= $d['tersedia'] >= $d['jumlah'] ? 'var(--secondary)' : 'var(--danger)' ?>">
                                                        <?= (int) $d['tersedia'] ?> tersedia
                                                    </strong>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($aktif['status_pembayaran'] === 'menunggu_verifikasi'): ?>
                            <?php if (!$stokCukup): ?>
                                <div class="alert alert-error small">
                                    <span class="material-symbols-outlined">error</span>
                                    <span>Stok unit untuk periode ini tidak mencukupi (kemungkinan sudah dialokasikan ke pesanan lain). Persetujuan diblokir; tolak pembayaran dengan catatan yang jelas.</span>
                                </div>
                            <?php endif; ?>

                            <!-- [POIN 3: FORM KEPUTUSAN POST] Kirim csrf_token, id_pembayaran, catatan_admin, & keputusan ke proses/verifikasi.php -->
                            <form method="POST" action="<?= url('proses/verifikasi.php') ?>" class="stack" style="gap:12px">
                                <?= csrfField() ?>
                                <input type="hidden" name="id_pembayaran" value="<?= e($aktif['id_pembayaran']) ?>">
                                <div class="form-group" style="margin-bottom:0">
                                    <label for="catatan_admin">Catatan Verifikasi (wajib diisi jika menolak)</label>
                                    <textarea class="input" id="catatan_admin" name="catatan_admin" maxlength="500" placeholder="Contoh: Mutasi BCA sesuai / Bukti buram atau nominal kurang…"></textarea>
                                </div>
                                <div class="grid grid-2" style="gap:10px">
                                    <button type="submit" name="keputusan" value="tolak" class="btn btn-danger" id="btn-tolak-bayar">
                                        <span class="material-symbols-outlined">close</span>Tolak Pembayaran
                                    </button>
                                    <button type="submit" name="keputusan" value="setujui" class="btn btn-primary" id="btn-setujui-bayar" <?= !$stokCukup ? 'disabled' : '' ?>>
                                        <span class="material-symbols-outlined">verified</span>Verifikasi &amp; Setujui
                                    </button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="pay-box small">
                                <div><strong>Diverifikasi oleh:</strong> <?= e($aktif['nama_admin'] ?? '-') ?></div>
                                <div><strong>Catatan:</strong> <?= e($aktif['catatan_admin'] ?: '-') ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/admin_bawah.php'; ?>
