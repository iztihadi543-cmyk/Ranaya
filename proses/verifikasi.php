<?php
/*
|==========================================================================
| [POIN 1: TRANSAKSI ACID & ROW LOCKING (FOR UPDATE)]
| [POIN 3: ALUR DATA LINTAS PERAN (ADMIN -> DB -> STOK KATALOG PENYEWA)]
| [POIN 4: EKSEKUSI MULTI-TABEL DALAM SATU TRANSAKSI]
|==========================================================================
| Menerima POST dari form admin/pembayaran.php saat Admin klik
| "Verifikasi & Setujui" atau "Tolak Pembayaran".
| Jika disetujui, 3 tabel diubah serentak secara atomik:
|   1. INSERT alokasi_unit (status = 'ditahan') -> stok katalog berkurang
|   2. UPDATE pembayaran   (status = 'berhasil')
|   3. UPDATE pesanan      (status = 'menunggu_persiapan')
*/

// [1] Gerbang keamanan, otorisasi peran, & validasi CSRF
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$admin = wajibPeran('admin', 'superadmin');
wajibPostCsrf('admin/pembayaran.php');
prosesKedaluwarsa($pdo);

// [2] Ambil data form POST dari admin/pembayaran.php
$idPembayaran = trim((string) ($_POST['id_pembayaran'] ?? ''));
$keputusan = (string) ($_POST['keputusan'] ?? '');
$catatan = inputTeks('catatan_admin', 500);

if (!in_array($keputusan, ['setujui', 'tolak'], true)) {
    setFlash('error', 'Keputusan verifikasi tidak valid.');
    redirect('admin/pembayaran.php');
}

if ($keputusan === 'tolak' && $catatan === '') {
    setFlash('error', 'Catatan penolakan wajib diisi agar penyewa mengetahui alasannya.');
    redirect('admin/pembayaran.php?id=' . urlencode($idPembayaran));
}

try {
    // [3] [POIN 1: TRANSAKSI ACID] Semua query di bawah harus berhasil semua, atau batal semua
    $pdo->beginTransaction();

    // Kunci baris pembayaran dengan FOR UPDATE agar tidak diverifikasi ganda oleh 2 admin bersamaan
    $stPay = $pdo->prepare("SELECT * FROM pembayaran WHERE id_pembayaran = ? FOR UPDATE");
    $stPay->execute([$idPembayaran]);
    $bayar = $stPay->fetch();

    if (!$bayar) {
        throw new RuntimeException('Data pembayaran tidak ditemukan.');
    }
    if ($bayar['status_pembayaran'] !== 'menunggu_verifikasi') {
        throw new RuntimeException('Pembayaran ini sudah diverifikasi sebelumnya (status: ' . $bayar['status_pembayaran'] . ').');
    }

    // Kunci baris pesanan terkait dengan FOR UPDATE
    $stOrd = $pdo->prepare("SELECT * FROM pesanan WHERE id_pesanan = ? FOR UPDATE");
    $stOrd->execute([$bayar['id_pesanan']]);
    $pesanan = $stOrd->fetch();

    if (!$pesanan) {
        throw new RuntimeException('Data pesanan tidak ditemukan.');
    }

    // [4A] CABANG SETUJUI -> alokasikan unit fisik + update pembayaran & pesanan
    if ($keputusan === 'setujui') {
        if ($pesanan['status_pesanan'] !== 'menunggu_pembayaran') {
            throw new RuntimeException('Pesanan tidak lagi berstatus Menunggu Pembayaran.');
        }

        // Langkah 4.1: INSERT unit fisik ke alokasi_unit (status 'ditahan') + kunci barang FOR UPDATE
        // Jika stok kurang -> lempar RuntimeException -> otomatis masuk catch & rollBack()
        alokasikanUnitPesanan($pdo, $pesanan);

        // Langkah 4.2: UPDATE status pembayaran menjadi 'berhasil' + catat id_admin & waktu bayar
        $pdo->prepare("UPDATE pembayaran
                       SET status_pembayaran = 'berhasil', id_admin = ?, catatan_admin = ?, dibayar_pada = NOW()
                       WHERE id_pembayaran = ?")
            ->execute([$admin['id_pengguna'], $catatan !== '' ? $catatan : null, $idPembayaran]);

        // Langkah 4.3: UPDATE status pesanan menjadi 'menunggu_persiapan'
        $pdo->prepare("UPDATE pesanan SET status_pesanan = 'menunggu_persiapan' WHERE id_pesanan = ?")
            ->execute([$pesanan['id_pesanan']]);

        // Commit permanen -> mulai titik ini, stok di penyewa/katalog.php otomatis berkurang
        $pdo->commit();
        setFlash('success', 'Pembayaran ' . $pesanan['kode_pesanan'] . ' disetujui dan unit fisik telah dialokasikan.');
        redirect('admin/pembayaran.php');
    }

    // [4B] CABANG TOLAK -> update pembayaran 'ditolak' & beri jendela 15 menit lagi
    $pdo->prepare("UPDATE pembayaran
                   SET status_pembayaran = 'ditolak', id_admin = ?, catatan_admin = ?
                   WHERE id_pembayaran = ?")
        ->execute([$admin['id_pengguna'], $catatan, $idPembayaran]);

    // Beri penyewa jendela waktu baru 15 menit untuk unggah ulang bukti jika masih menunggu pembayaran
    if ($pesanan['status_pesanan'] === 'menunggu_pembayaran') {
        $batasBaru = date('Y-m-d H:i:s', time() + BATAS_BAYAR_MENIT * 60);
        $pdo->prepare("UPDATE pesanan SET batas_pembayaran = ? WHERE id_pesanan = ?")
            ->execute([$batasBaru, $pesanan['id_pesanan']]);
    }

    $pdo->commit();
    setFlash('success', 'Pembayaran ' . $pesanan['kode_pesanan'] . ' ditolak dan penyewa diberi kesempatan unggah ulang.');
    redirect('admin/pembayaran.php');

} catch (Throwable $e) {
    // [5] [POIN 1: ROLLBACK] Batalkan seluruh perubahan jika terjadi konflik stok / error DB
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Gagal memverifikasi pembayaran.');
    redirect('admin/pembayaran.php?id=' . urlencode($idPembayaran));
}
