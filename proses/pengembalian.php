<?php
/*
|--------------------------------------------------------------------------
| Pemrosesan Pengembalian Alat & Perhitungan Denda Keterlambatan
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$admin = wajibPeran('admin', 'superadmin');
wajibPostCsrf('admin/pengembalian.php');

$aksi = (string) ($_POST['aksi'] ?? '');

if ($aksi === 'konfirmasi') {
    $idPesanan = trim((string) ($_POST['id_pesanan'] ?? ''));
    $waktuRaw = trim((string) ($_POST['waktu_dikembalikan'] ?? ''));
    $statusDendaPilih = (string) ($_POST['status_denda'] ?? 'dibayar');
    $kondisiMap = $_POST['kondisi_kembali'] ?? [];
    $catatanMap = $_POST['catatan_kondisi'] ?? [];

    if (!in_array($statusDendaPilih, ['belum_dibayar', 'dibayar', 'dibebaskan'], true)) {
        $statusDendaPilih = 'belum_dibayar';
    }

    $ts = $waktuRaw !== '' ? strtotime($waktuRaw) : time();
    if ($ts === false) {
        setFlash('error', 'Format waktu pengembalian tidak valid.');
        redirect('admin/pengembalian.php?id=' . urlencode($idPesanan));
    }
    $waktuKembali = date('Y-m-d H:i:s', $ts);

    try {
        $pdo->beginTransaction();

        $stP = $pdo->prepare("SELECT * FROM pesanan WHERE id_pesanan = ? FOR UPDATE");
        $stP->execute([$idPesanan]);
        $pesanan = $stP->fetch();
        if (!$pesanan) {
            throw new RuntimeException('Pesanan tidak ditemukan.');
        }
        if ($pesanan['status_pesanan'] !== 'sedang_disewa') {
            throw new RuntimeException('Pesanan ini tidak berstatus Sedang Disewa.');
        }

        $stA = $pdo->prepare("SELECT a.id_alokasi, a.id_unit, u.kode_unit
                              FROM alokasi_unit a
                              JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
                              JOIN unit_barang u ON u.id_unit = a.id_unit
                              WHERE d.id_pesanan = ? AND a.status_alokasi = 'aktif'
                              FOR UPDATE");
        $stA->execute([$idPesanan]);
        $alokasi = $stA->fetchAll();

        if (!$alokasi) {
            throw new RuntimeException('Tidak ada unit aktif yang ditemukan pada pesanan ini.');
        }

        $jamTerlambat = hitungJamTerlambat($pesanan['tanggal_selesai'], $waktuKembali);
        $dendaPerUnit = $jamTerlambat * TARIF_DENDA_PER_JAM;
        $statusDendaFinal = $dendaPerUnit > 0 ? $statusDendaPilih : 'dibebaskan';

        $insKembali = $pdo->prepare("INSERT INTO pengembalian
            (id_pengembalian, id_admin, id_alokasi, waktu_dikembalikan, kondisi_kembali, catatan_kondisi, jam_terlambat, tarif_per_jam, total_denda, status_denda)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $updAlok = $pdo->prepare("UPDATE alokasi_unit SET status_alokasi = 'selesai' WHERE id_alokasi = ?");
        $updUnitBaik = $pdo->prepare("UPDATE unit_barang SET kondisi = 'baik', status_unit = 'tersedia', catatan_kondisi = COALESCE(?, catatan_kondisi), diperbarui_oleh = ? WHERE id_unit = ?");
        $updUnitRawat = $pdo->prepare("UPDATE unit_barang SET kondisi = ?, status_unit = 'perawatan', catatan_kondisi = COALESCE(?, catatan_kondisi), diperbarui_oleh = ? WHERE id_unit = ?");

        foreach ($alokasi as $al) {
            $idAl = $al['id_alokasi'];
            $knd = (string) ($kondisiMap[$idAl] ?? 'baik');
            if (!in_array($knd, ['baik', 'rusak', 'perlu_perawatan'], true)) {
                $knd = 'baik';
            }

            $cat = trim((string) ($catatanMap[$idAl] ?? ''));
            $cat = $cat !== '' ? mb_substr($cat, 0, 500) : null;

            $insKembali->execute([
                buatId(),
                $admin['id_pengguna'],
                $idAl,
                $waktuKembali,
                $knd,
                $cat,
                $jamTerlambat,
                TARIF_DENDA_PER_JAM,
                $dendaPerUnit,
                $statusDendaFinal,
            ]);
            $updAlok->execute([$idAl]);

            if ($knd === 'baik') {
                $updUnitBaik->execute([$cat, $admin['id_pengguna'], $al['id_unit']]);
            } else {
                // Unit rusak / perlu perawatan tidak boleh tersedia untuk disewa
                $updUnitRawat->execute([$knd, $cat, $admin['id_pengguna'], $al['id_unit']]);
            }
        }

        $pdo->prepare("UPDATE pesanan SET status_pesanan = 'selesai' WHERE id_pesanan = ?")
            ->execute([$idPesanan]);

        $pdo->commit();
        $totalDendaPesanan = $dendaPerUnit * count($alokasi);
        $pesan = 'Pengembalian pesanan ' . $pesanan['kode_pesanan'] . ' berhasil diproses.';
        if ($totalDendaPesanan > 0) {
            $pesan .= ' Total denda keterlambatan (' . $jamTerlambat . ' jam): ' . rupiah($totalDendaPesanan) . '.';
        }
        setFlash('success', $pesan);
        redirect('admin/pengembalian.php');

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Gagal memproses pengembalian.');
        redirect('admin/pengembalian.php?id=' . urlencode($idPesanan));
    }
}

if ($aksi === 'status_denda') {
    $idPengembalian = trim((string) ($_POST['id_pengembalian'] ?? ''));
    $statusBaru = (string) ($_POST['status_denda'] ?? '');
    if (!in_array($statusBaru, ['dibayar', 'dibebaskan'], true)) {
        setFlash('error', 'Status denda tidak valid.');
        redirect('admin/pengembalian.php?tab=denda');
    }

    try {
        $pdo->prepare("UPDATE pengembalian SET status_denda = ?, id_admin = ? WHERE id_pengembalian = ? AND status_denda = 'belum_dibayar'")
            ->execute([$statusBaru, $admin['id_pengguna'], $idPengembalian]);
        setFlash('success', 'Status denda diperbarui menjadi ' . labelStatus($statusBaru) . '.');
    } catch (PDOException $e) {
        error_log($e->getMessage());
        setFlash('error', 'Gagal memperbarui status denda.');
    }
    redirect('admin/pengembalian.php?tab=denda');
}

redirect('admin/pengembalian.php');
