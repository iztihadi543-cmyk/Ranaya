<?php
/*
|--------------------------------------------------------------------------
| Pemrosesan Persetujuan Pembatalan & Pengelolaan Refund (Admin & Superadmin)
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$admin = wajibPeran('admin', 'superadmin');
wajibPostCsrf('admin/pembatalan.php');

$aksi = (string) ($_POST['aksi'] ?? '');

if ($aksi === 'setujui' || $aksi === 'tolak') {
    $idPembatalan = trim((string) ($_POST['id_pembatalan'] ?? ''));

    try {
        $pdo->beginTransaction();

        $stB = $pdo->prepare("SELECT * FROM pembatalan WHERE id_pembatalan = ? FOR UPDATE");
        $stB->execute([$idPembatalan]);
        $batal = $stB->fetch();

        if (!$batal || $batal['status_pembatalan'] !== 'diajukan') {
            throw new RuntimeException('Pengajuan pembatalan tidak ditemukan atau sudah diproses.');
        }

        $stP = $pdo->prepare("SELECT * FROM pesanan WHERE id_pesanan = ? FOR UPDATE");
        $stP->execute([$batal['id_pesanan']]);
        $pesanan = $stP->fetch();
        if (!$pesanan || $pesanan['status_pesanan'] !== 'menunggu_pembatalan') {
            throw new RuntimeException('Status pesanan tidak lagi Menunggu Pembatalan.');
        }

        if ($aksi === 'tolak') {
            $pdo->prepare("UPDATE pembatalan SET status_pembatalan = 'ditolak', id_admin = ?, diproses_pada = NOW() WHERE id_pembatalan = ?")
                ->execute([$admin['id_pengguna'], $idPembatalan]);
            $pdo->prepare("UPDATE pesanan SET status_pesanan = 'menunggu_persiapan' WHERE id_pesanan = ?")
                ->execute([$pesanan['id_pesanan']]);

            $pdo->commit();
            setFlash('success', 'Pengajuan pembatalan ' . $pesanan['kode_pesanan'] . ' ditolak.');
            redirect('admin/pembatalan.php');
        }

        // Setujui pembatalan: lepaskan alokasi unit 'ditahan' & buat catatan refund (potongan 20%)
        $stPay = $pdo->prepare("SELECT * FROM pembayaran WHERE id_pesanan = ? AND status_pembayaran = 'berhasil' ORDER BY dibuat_pada DESC LIMIT 1 FOR UPDATE");
        $stPay->execute([$pesanan['id_pesanan']]);
        $bayar = $stPay->fetch();

        if (!$bayar) {
            throw new RuntimeException('Data pembayaran berhasil tidak ditemukan untuk pesanan ini.');
        }

        $pdo->prepare("UPDATE pembatalan SET status_pembatalan = 'disetujui', id_admin = ?, diproses_pada = NOW() WHERE id_pembatalan = ?")
            ->execute([$admin['id_pengguna'], $idPembatalan]);

        $pdo->prepare("UPDATE pesanan SET status_pesanan = 'dibatalkan' WHERE id_pesanan = ?")
            ->execute([$pesanan['id_pesanan']]);

        $pdo->prepare("UPDATE alokasi_unit a
                       JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
                       SET a.status_alokasi = 'dibatalkan'
                       WHERE d.id_pesanan = ? AND a.status_alokasi = 'ditahan'")
            ->execute([$pesanan['id_pesanan']]);

        $nominalDasar = (int) $bayar['nominal'];
        $persenPotong = PERSEN_POTONGAN_REFUND;
        $nominalPotong = (int) round($nominalDasar * $persenPotong / 100);
        $nominalRefund = $nominalDasar - $nominalPotong;

        $pdo->prepare("INSERT INTO refund
            (id_refund, id_pembatalan, id_pembayaran, nominal_dasar, persentase_potongan, nominal_potongan, nominal_refund, id_admin, status_refund)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')")
            ->execute([buatId(), $idPembatalan, $bayar['id_pembayaran'], $nominalDasar, $persenPotong, $nominalPotong, $nominalRefund, $admin['id_pengguna']]);

        $pdo->commit();
        setFlash('success', 'Pembatalan ' . $pesanan['kode_pesanan'] . ' disetujui. Data refund sebesar ' . rupiah($nominalRefund) . ' telah dibuat.');
        redirect('admin/refund.php');

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Gagal memproses pembatalan.');
        redirect('admin/pembatalan.php');
    }
}

if ($aksi === 'status_refund') {
    $idRefund = trim((string) ($_POST['id_refund'] ?? ''));
    $statusBaru = (string) ($_POST['status_refund'] ?? '');

    if (!in_array($statusBaru, ['diproses', 'berhasil', 'gagal'], true)) {
        setFlash('error', 'Status refund tidak valid.');
        redirect('admin/refund.php');
    }

    try {
        $pdo->beginTransaction();

        $stR = $pdo->prepare("SELECT * FROM refund WHERE id_refund = ? FOR UPDATE");
        $stR->execute([$idRefund]);
        $refund = $stR->fetch();

        if (!$refund) {
            throw new RuntimeException('Data refund tidak ditemukan.');
        }
        if ($refund['status_refund'] === 'berhasil') {
            throw new RuntimeException('Refund yang sudah berhasil tidak dapat diubah kembali.');
        }

        $pdo->prepare("UPDATE refund SET status_refund = ?, id_admin = ?, diproses_pada = NOW() WHERE id_refund = ?")
            ->execute([$statusBaru, $admin['id_pengguna'], $idRefund]);

        if ($statusBaru === 'berhasil') {
            $pdo->prepare("UPDATE pembatalan SET status_pembatalan = 'selesai' WHERE id_pembatalan = ?")
                ->execute([$refund['id_pembatalan']]);
        }

        $pdo->commit();
        setFlash('success', 'Status refund diperbarui menjadi ' . labelStatus($statusBaru) . '.');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Gagal memperbarui status refund.');
    }
    redirect('admin/refund.php');
}

redirect('admin/pembatalan.php');
