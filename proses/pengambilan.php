<?php
/*
|--------------------------------------------------------------------------
| Pemrosesan Konfirmasi Pengambilan Alat (Pickup Handover)
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$admin = wajibPeran('admin', 'superadmin');
wajibPostCsrf('admin/pengambilan.php');

$idPesanan = trim((string) ($_POST['id_pesanan'] ?? ''));
$identitas = ($_POST['identitas_diperiksa'] ?? '') === '1' ? 1 : 0;
$waktuRaw = trim((string) ($_POST['waktu_pengambilan'] ?? ''));
$kondisiMap = $_POST['kondisi_keluar'] ?? [];
$catatanMap = $_POST['catatan'] ?? [];

if ($identitas !== 1) {
    setFlash('error', 'Identitas asli penyewa wajib diperiksa secara fisik sebelum menyerahkan alat.');
    redirect('admin/pengambilan.php?id=' . urlencode($idPesanan));
}

$ts = $waktuRaw !== '' ? strtotime($waktuRaw) : time();
if ($ts === false) {
    setFlash('error', 'Format waktu pengambilan tidak valid.');
    redirect('admin/pengambilan.php?id=' . urlencode($idPesanan));
}
$waktuPengambilan = date('Y-m-d H:i:s', $ts);

try {
    $pdo->beginTransaction();

    $stP = $pdo->prepare("SELECT * FROM pesanan WHERE id_pesanan = ? FOR UPDATE");
    $stP->execute([$idPesanan]);
    $pesanan = $stP->fetch();
    if (!$pesanan) {
        throw new RuntimeException('Pesanan tidak ditemukan.');
    }
    if ($pesanan['status_pesanan'] !== 'siap_diambil') {
        throw new RuntimeException('Pesanan harus berstatus Siap Diambil.');
    }

    $stA = $pdo->prepare("SELECT a.id_alokasi, a.id_unit, u.kode_unit
                          FROM alokasi_unit a
                          JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
                          JOIN unit_barang u ON u.id_unit = a.id_unit
                          WHERE d.id_pesanan = ? AND a.status_alokasi = 'ditahan'
                          FOR UPDATE");
    $stA->execute([$idPesanan]);
    $alokasi = $stA->fetchAll();

    if (!$alokasi) {
        throw new RuntimeException('Tidak ada alokasi unit yang siap diserahkan.');
    }

    $insAmbil = $pdo->prepare("INSERT INTO pengambilan
        (id_pengambilan, id_admin, id_alokasi, identitas_diperiksa, waktu_pengambilan, kondisi_keluar, catatan)
        VALUES (?, ?, ?, 1, ?, ?, ?)");
    $updAlok = $pdo->prepare("UPDATE alokasi_unit SET status_alokasi = 'aktif' WHERE id_alokasi = ?");
    $updUnit = $pdo->prepare("UPDATE unit_barang SET status_unit = 'disewa' WHERE id_unit = ?");

    foreach ($alokasi as $al) {
        $idAl = $al['id_alokasi'];
        $knd = (string) ($kondisiMap[$idAl] ?? 'baik');
        if (!in_array($knd, ['baik', 'rusak', 'perlu_perawatan'], true)) {
            $knd = 'baik';
        }
        if ($knd !== 'baik') {
            throw new RuntimeException('Unit ' . $al['kode_unit'] . ' tidak berkondisi baik. Tukar unit di Detail Pesanan sebelum diserahkan.');
        }

        $cat = trim((string) ($catatanMap[$idAl] ?? ''));
        $cat = $cat !== '' ? mb_substr($cat, 0, 500) : null;

        $insAmbil->execute([buatId(), $admin['id_pengguna'], $idAl, $waktuPengambilan, $knd, $cat]);
        $updAlok->execute([$idAl]);
        $updUnit->execute([$al['id_unit']]);
    }

    $pdo->prepare("UPDATE pesanan SET status_pesanan = 'sedang_disewa' WHERE id_pesanan = ?")
        ->execute([$idPesanan]);

    $pdo->commit();
    setFlash('success', 'Pengambilan untuk pesanan ' . $pesanan['kode_pesanan'] . ' berhasil dicatat.');
    redirect('admin/pengambilan.php');

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Gagal mencatat pengambilan alat.');
    redirect('admin/pengambilan.php?id=' . urlencode($idPesanan));
}
