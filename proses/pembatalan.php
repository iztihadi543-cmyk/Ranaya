<?php
/*
|--------------------------------------------------------------------------
| Pemrosesan Pembatalan Pesanan oleh Penyewa
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$penyewa = wajibPeran('penyewa');
wajibPostCsrf('penyewa/pesanan.php');
prosesKedaluwarsa($pdo);

$idPesanan = trim((string) ($_POST['id_pesanan'] ?? ''));
$alasan = inputTeks('alasan', 500);

if (mb_strlen($alasan) < 5) {
    setFlash('error', 'Alasan pembatalan wajib diisi minimal 5 karakter.');
    redirect('penyewa/pesanan.php?id=' . urlencode($idPesanan));
}

try {
    $pdo->beginTransaction();

    $st = $pdo->prepare("SELECT * FROM pesanan WHERE id_pesanan = ? AND id_pengguna = ? FOR UPDATE");
    $st->execute([$idPesanan, $penyewa['id_pengguna']]);
    $pesanan = $st->fetch();

    if (!$pesanan) {
        throw new RuntimeException('Pesanan tidak ditemukan.');
    }

    $stBayar = $pdo->prepare("SELECT * FROM pembayaran WHERE id_pesanan = ? ORDER BY dibuat_pada DESC, id_pembayaran DESC LIMIT 1 FOR UPDATE");
    $stBayar->execute([$idPesanan]);
    $bayar = $stBayar->fetch();

    if ($pesanan['status_pesanan'] === 'menunggu_pembayaran') {
        if ($bayar && $bayar['status_pembayaran'] === 'menunggu_verifikasi') {
            throw new RuntimeException('Pembayaran sedang diverifikasi admin. Tunggu hasil verifikasi terlebih dahulu.');
        }

        $pdo->prepare("UPDATE pesanan SET status_pesanan = 'dibatalkan' WHERE id_pesanan = ?")
            ->execute([$idPesanan]);

        $stCek = $pdo->prepare("SELECT id_pembatalan FROM pembatalan WHERE id_pesanan = ? FOR UPDATE");
        $stCek->execute([$idPesanan]);
        if ($idAda = $stCek->fetchColumn()) {
            $pdo->prepare("UPDATE pembatalan SET alasan = ?, status_pembatalan = 'selesai', diproses_pada = NOW() WHERE id_pembatalan = ?")
                ->execute([$alasan, $idAda]);
        } else {
            $pdo->prepare("INSERT INTO pembatalan (id_pembatalan, id_pesanan, id_pengguna, alasan, status_pembatalan, diproses_pada)
                           VALUES (?, ?, ?, ?, 'selesai', NOW())")
                ->execute([buatId(), $idPesanan, $penyewa['id_pengguna'], $alasan]);
        }

        $pdo->commit();
        setFlash('success', 'Pesanan berhasil dibatalkan.');
        redirect('penyewa/pesanan.php?id=' . urlencode($idPesanan));
    }

    if (in_array($pesanan['status_pesanan'], ['menunggu_persiapan', 'siap_diambil'], true)) {
        $stCek = $pdo->prepare("SELECT id_pembatalan, status_pembatalan FROM pembatalan WHERE id_pesanan = ? FOR UPDATE");
        $stCek->execute([$idPesanan]);
        $ada = $stCek->fetch();

        if ($ada && $ada['status_pembatalan'] !== 'ditolak') {
            throw new RuntimeException('Pengajuan pembatalan untuk pesanan ini sudah tercatat.');
        }

        if ($ada && $ada['status_pembatalan'] === 'ditolak') {
            $pdo->prepare("UPDATE pembatalan
                           SET alasan = ?, status_pembatalan = 'diajukan', id_admin = NULL, diajukan_pada = NOW(), diproses_pada = NULL
                           WHERE id_pembatalan = ?")
                ->execute([$alasan, $ada['id_pembatalan']]);
        } else {
            $pdo->prepare("INSERT INTO pembatalan (id_pembatalan, id_pesanan, id_pengguna, alasan, status_pembatalan)
                           VALUES (?, ?, ?, ?, 'diajukan')")
                ->execute([buatId(), $idPesanan, $penyewa['id_pengguna'], $alasan]);
        }

        $pdo->prepare("UPDATE pesanan SET status_pesanan = 'menunggu_pembatalan' WHERE id_pesanan = ?")
            ->execute([$idPesanan]);

        $pdo->commit();
        setFlash('success', 'Pengajuan pembatalan dikirim dan menunggu persetujuan admin (potongan refund ' . PERSEN_POTONGAN_REFUND . '%).');
        redirect('penyewa/pesanan.php?id=' . urlencode($idPesanan));
    }

    throw new RuntimeException('Pesanan dengan status saat ini tidak dapat dibatalkan.');

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Gagal memproses pembatalan.');
    redirect('penyewa/pesanan.php?id=' . urlencode($idPesanan));
}
