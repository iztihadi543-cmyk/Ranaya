<?php
/*
|--------------------------------------------------------------------------
| Pemrosesan Unggah Bukti Pembayaran oleh Penyewa
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$penyewa = wajibPeran('penyewa');
wajibPostCsrf('penyewa/pesanan.php');
prosesKedaluwarsa($pdo);

$idPesanan = trim((string) ($_POST['id_pesanan'] ?? ''));
$metode = (string) ($_POST['metode'] ?? '');

if (!in_array($metode, ['QRIS', 'transfer_bank'], true)) {
    setFlash('error', 'Metode pembayaran tidak valid.');
    redirect('penyewa/pembayaran.php?id=' . urlencode($idPesanan));
}

$pathBaru = null;

try {
    $pdo->beginTransaction();

    $st = $pdo->prepare("SELECT * FROM pesanan WHERE id_pesanan = ? AND id_pengguna = ? FOR UPDATE");
    $st->execute([$idPesanan, $penyewa['id_pengguna']]);
    $pesanan = $st->fetch();

    if (!$pesanan) {
        throw new RuntimeException('Pesanan tidak ditemukan.');
    }

    if ($pesanan['status_pesanan'] !== 'menunggu_pembayaran') {
        throw new RuntimeException('Status pesanan tidak lagi menunggu pembayaran.');
    }

    if (strtotime($pesanan['batas_pembayaran']) < time()) {
        $pdo->prepare("UPDATE pesanan SET status_pesanan = 'kedaluwarsa' WHERE id_pesanan = ?")
            ->execute([$idPesanan]);
        $pdo->commit();
        setFlash('error', 'Batas waktu pembayaran telah berakhir dan pesanan kedaluwarsa.');
        redirect('penyewa/pesanan.php?id=' . urlencode($idPesanan));
    }

    // Pastikan tidak ada pengajuan yang masih menunggu verifikasi atau sudah berhasil
    $stCek = $pdo->prepare("SELECT status_pembayaran FROM pembayaran
                            WHERE id_pesanan = ? AND status_pembayaran IN ('menunggu_verifikasi','berhasil')
                            LIMIT 1 FOR UPDATE");
    $stCek->execute([$idPesanan]);
    if ($stCek->fetch()) {
        throw new RuntimeException('Pembayaran untuk pesanan ini sudah dikirim dan sedang diproses.');
    }

    $nominal = totalPesanan($pdo, $idPesanan);
    if ($nominal <= 0) {
        throw new RuntimeException('Nominal pesanan tidak valid.');
    }

    $pathBaru = unggahGambar($_FILES['bukti_pembayaran'] ?? [], 'bukti');

    $pdo->prepare("INSERT INTO pembayaran
        (id_pembayaran, id_pesanan, metode, nominal, bukti_pembayaran, status_pembayaran, batas_pembayaran)
        VALUES (?, ?, ?, ?, ?, 'menunggu_verifikasi', ?)")
        ->execute([buatId(), $idPesanan, $metode, $nominal, $pathBaru, $pesanan['batas_pembayaran']]);

    $pdo->commit();
    setFlash('success', 'Bukti pembayaran berhasil diunggah. Admin akan memverifikasi secara manual.');
    redirect('penyewa/pembayaran.php?id=' . urlencode($idPesanan));

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($pathBaru) {
        hapusBerkas($pathBaru);
    }
    if ($e instanceof RuntimeException || get_class($e) === 'Exception') {
        setFlash('error', $e->getMessage());
    } else {
        error_log($e->getMessage());
        setFlash('error', 'Gagal mengunggah bukti pembayaran.');
    }
    redirect('penyewa/pembayaran.php?id=' . urlencode($idPesanan));
}
