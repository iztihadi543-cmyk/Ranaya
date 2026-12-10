<?php
/*
|--------------------------------------------------------------------------
| Pemrosesan Status Persiapan & Tukar Unit Pesanan (Admin & Superadmin)
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$admin = wajibPeran('admin', 'superadmin');
wajibPostCsrf('admin/pesanan.php');

$aksi = (string) ($_POST['aksi'] ?? '');
$idPesanan = trim((string) ($_POST['id_pesanan'] ?? ''));

if ($aksi === 'siap_diambil') {
    try {
        $pdo->beginTransaction();

        $st = $pdo->prepare("SELECT * FROM pesanan WHERE id_pesanan = ? FOR UPDATE");
        $st->execute([$idPesanan]);
        $pesanan = $st->fetch();
        if (!$pesanan) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        if ($pesanan['status_pesanan'] !== 'menunggu_persiapan') {
            throw new RuntimeException('Pesanan harus berstatus Menunggu Persiapan untuk ditandai Siap Diambil.');
        }

        // Verifikasi alokasi unit sudah lengkap sesuai detail_pesanan
        $stReq = $pdo->prepare("SELECT COALESCE(SUM(jumlah),0) FROM detail_pesanan WHERE id_pesanan = ?");
        $stReq->execute([$idPesanan]);
        $dibutuhkan = (int) $stReq->fetchColumn();

        $stAlok = $pdo->prepare("SELECT COUNT(*) FROM alokasi_unit a
                                 JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
                                 WHERE d.id_pesanan = ? AND a.status_alokasi = 'ditahan'");
        $stAlok->execute([$idPesanan]);
        $dialokasikan = (int) $stAlok->fetchColumn();

        if ($dialokasikan < $dibutuhkan || $dibutuhkan < 1) {
            throw new RuntimeException('Alokasi unit fisik belum lengkap.');
        }

        $pdo->prepare("UPDATE pesanan SET status_pesanan = 'siap_diambil' WHERE id_pesanan = ?")
            ->execute([$idPesanan]);

        $pdo->commit();
        setFlash('success', 'Pesanan ' . $pesanan['kode_pesanan'] . ' ditandai Siap Diambil.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Gagal memperbarui status pesanan.');
    }
    redirect('admin/pesanan.php?id=' . urlencode($idPesanan));
}

if ($aksi === 'tukar_unit') {
    $idAlokasi = trim((string) ($_POST['id_alokasi'] ?? ''));
    $idUnitBaru = trim((string) ($_POST['id_unit_baru'] ?? ''));

    try {
        $pdo->beginTransaction();

        $stA = $pdo->prepare("SELECT a.*, d.id_barang, p.id_pesanan, p.tanggal_mulai, p.tanggal_selesai, p.status_pesanan
                              FROM alokasi_unit a
                              JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
                              JOIN pesanan p ON p.id_pesanan = d.id_pesanan
                              WHERE a.id_alokasi = ? FOR UPDATE");
        $stA->execute([$idAlokasi]);
        $alok = $stA->fetch();

        if (!$alok || $alok['status_alokasi'] !== 'ditahan' || !in_array($alok['status_pesanan'], ['menunggu_persiapan', 'siap_diambil'], true)) {
            throw new RuntimeException('Alokasi ini tidak dapat ditukar.');
        }

        // Pastikan unit baru berasal dari barang yang sama & benar-benar tersedia di tanggal pesanan
        $avail = ambilUnitTersedia($pdo, $alok['id_barang'], $alok['tanggal_mulai'], $alok['tanggal_selesai'], 100);
        if (!in_array($idUnitBaru, $avail, true)) {
            throw new RuntimeException('Unit pengganti tidak tersedia untuk periode sewa ini.');
        }

        $pdo->prepare("UPDATE alokasi_unit SET id_unit = ? WHERE id_alokasi = ?")
            ->execute([$idUnitBaru, $idAlokasi]);

        $pdo->commit();
        setFlash('success', 'Unit alokasi berhasil ditukar.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Gagal menukar unit.');
    }
    redirect('admin/pesanan.php?id=' . urlencode($idPesanan));
}

redirect('admin/pesanan.php');
