<?php
/*
|--------------------------------------------------------------------------
| Pemrosesan Verifikasi Pembayaran Manual & Alokasi Unit Transaksional
|--------------------------------------------------------------------------
| Memproses keputusan admin (setujui/tolak) dari admin/pembayaran.php di
| dalam satu transaksi database. Saat disetujui, 3 tabel diperbarui secara
| atomik: alokasi_unit (INSERT), pembayaran (UPDATE), dan pesanan (UPDATE).
*/

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$admin = wajibPeran('admin', 'superadmin');
wajibPostCsrf('admin/pembayaran.php');
prosesKedaluwarsa($pdo);

// Ambil input keputusan verifikasi dari form POST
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
    // Mulai transaksi agar perubahan lintas tabel bersifat atomik (berhasil semua atau batal semua)
    $pdo->beginTransaction();

    // Kunci baris pembayaran (FOR UPDATE) agar tidak diverifikasi ganda secara bersamaan
    $stPay = $pdo->prepare("SELECT * FROM pembayaran WHERE id_pembayaran = ? FOR UPDATE");
    $stPay->execute([$idPembayaran]);
    $bayar = $stPay->fetch();

    if (!$bayar) {
        throw new RuntimeException('Data pembayaran tidak ditemukan.');
    }
    if ($bayar['status_pembayaran'] !== 'menunggu_verifikasi') {
        throw new RuntimeException('Pembayaran ini sudah diverifikasi sebelumnya (status: ' . $bayar['status_pembayaran'] . ').');
    }

    // Kunci baris pesanan terkait sebelum mengubah status atau mengalokasikan unit
    $stOrd = $pdo->prepare("SELECT * FROM pesanan WHERE id_pesanan = ? FOR UPDATE");
    $stOrd->execute([$bayar['id_pesanan']]);
    $pesanan = $stOrd->fetch();

    if (!$pesanan) {
        throw new RuntimeException('Data pesanan tidak ditemukan.');
    }

    if ($keputusan === 'setujui') {
        if ($pesanan['status_pesanan'] !== 'menunggu_pembayaran') {
            throw new RuntimeException('Pesanan tidak lagi berstatus Menunggu Pembayaran.');
        }

        // Alokasikan unit fisik ke alokasi_unit (status 'ditahan'); gagal -> lempar Exception -> rollBack
        alokasikanUnitPesanan($pdo, $pesanan);

        // Perbarui status pembayaran menjadi berhasil & catat admin verifikator
        $pdo->prepare("UPDATE pembayaran
                       SET status_pembayaran = 'berhasil', id_admin = ?, catatan_admin = ?, dibayar_pada = NOW()
                       WHERE id_pembayaran = ?")
            ->execute([$admin['id_pengguna'], $catatan !== '' ? $catatan : null, $idPembayaran]);

        // Perbarui status pesanan agar masuk tahap persiapan alat
        $pdo->prepare("UPDATE pesanan SET status_pesanan = 'menunggu_persiapan' WHERE id_pesanan = ?")
            ->execute([$pesanan['id_pesanan']]);

        // Simpan seluruh perubahan secara permanen, lalu kembali ke halaman admin (pola PRG)
        $pdo->commit();
        setFlash('success', 'Pembayaran ' . $pesanan['kode_pesanan'] . ' disetujui dan unit fisik telah dialokasikan.');
        redirect('admin/pembayaran.php');
    }

    // Keputusan === 'tolak'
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
    // Batalkan semua perubahan jika stok habis atau terjadi error database
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Gagal memverifikasi pembayaran.');
    redirect('admin/pembayaran.php?id=' . urlencode($idPembayaran));
}
