<?php
/**
 * Pengujian Integrasi & Alur Bisnis End-to-End Ranaya Outdoor (CLI-only).
 * Menjalankan skenario nyata terhadap database MySQL lalu membersihkan data uji di blok finally.
 *
 * Penggunaan: php tests/uji_sistem.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/fungsi.php';
require_once __DIR__ . '/../includes/inventaris.php';

$lulus = 0;
$gagal = 0;

function cek($kondisi, $namaUji)
{
    global $lulus, $gagal;
    if ($kondisi) {
        $lulus++;
        echo "[PASS] {$namaUji}\n";
    } else {
        $gagal++;
        echo "[FAIL] {$namaUji}\n";
    }
}

$sampah = [
    'pengguna' => [],
    'kategori' => [],
    'barang' => [],
    'unit' => [],
    'pesanan' => [],
];

try {
    // 1. Uji helper perhitungan durasi & denda
    cek(hitungDurasi('2026-12-10', '2026-12-13') === 3, 'Perhitungan durasi sewa (10 -> 13 = 3 hari)');
    cek(hitungDurasi('2026-12-13', '2026-12-10') === 0, 'Validasi durasi negatif ditolak');
    cek(hitungJamTerlambat('2026-12-13', '2026-12-13 21:00:00') === 0, 'Tepat waktu jam 21:00 = 0 jam terlambat');
    cek(hitungJamTerlambat('2026-12-13', '2026-12-13 22:10:00') === 2, 'Terlambat 1 jam 10 menit dibulatkan ke atas = 2 jam');
    cek((hitungJamTerlambat('2026-12-13', '2026-12-13 22:10:00') * TARIF_DENDA_PER_JAM) === 20000, 'Tarif denda Rp10.000/jam/unit = Rp20.000 untuk 2 jam');

    // 2. Uji pembuatan pengguna uji (admin & penyewa)
    $idAdmin = buatId();
    $idPenyewa = buatId();
    $idPenyewa2 = buatId();
    $sampah['pengguna'] = [$idAdmin, $idPenyewa, $idPenyewa2];

    $insUser = $pdo->prepare("INSERT INTO pengguna (id_pengguna, nama, email, no_telepon, password, peran, status_akun)
                              VALUES (?, ?, ?, ?, ?, ?, ?)");
    $insUser->execute([$idAdmin, 'Admin Uji', 'adm.uji.' . substr($idAdmin, 0, 6) . '@ranaya.test', '0899' . random_int(10000000, 99999999), password_hash('Rahasia123', PASSWORD_DEFAULT), 'admin', 'aktif']);
    $insUser->execute([$idPenyewa, 'Penyewa Uji 1', 'p1.uji.' . substr($idPenyewa, 0, 6) . '@ranaya.test', '0898' . random_int(10000000, 99999999), password_hash('Rahasia123', PASSWORD_DEFAULT), 'penyewa', 'aktif']);
    $insUser->execute([$idPenyewa2, 'Penyewa Uji 2', 'p2.uji.' . substr($idPenyewa2, 0, 6) . '@ranaya.test', '0897' . random_int(10000000, 99999999), password_hash('Rahasia123', PASSWORD_DEFAULT), 'penyewa', 'aktif']);
    cek(true, 'Akun uji admin & penyewa berhasil dibuat');

    // 3. Uji kategori, produk, dan unit fisik (1 unit baik, 1 unit perawatan)
    $idKat = buatId();
    $sampah['kategori'][] = $idKat;
    $pdo->prepare("INSERT INTO kategori (id_kategori, nama_kategori, deskripsi, status_kategori, dibuat_oleh, diperbarui_oleh)
                   VALUES (?, ?, 'Kategori uji sementara', 'aktif', ?, ?)")
        ->execute([$idKat, 'UjiKat-' . substr($idKat, 0, 6), $idAdmin, $idAdmin]);

    $idBrg1 = buatId();
    $idBrg2 = buatId();
    $sampah['barang'] = [$idBrg1, $idBrg2];
    $insBrg = $pdo->prepare("INSERT INTO barang (id_barang, id_kategori, nama_barang, deskripsi, harga_sewa_per_hari, foto, status_barang, dibuat_oleh, diperbarui_oleh)
                             VALUES (?, ?, ?, 'Barang uji', ?, 'assets/images/no-image.svg', 'aktif', ?, ?)");
    $insBrg->execute([$idBrg1, $idKat, 'Tenda Uji', 50000, $idAdmin, $idAdmin]);
    $insBrg->execute([$idBrg2, $idKat, 'Kompor Uji', 15000, $idAdmin, $idAdmin]);

    $idUnit1 = buatId();
    $idUnitRusak = buatId();
    $idUnit2 = buatId();
    $sampah['unit'] = [$idUnit1, $idUnitRusak, $idUnit2];
    $insUnit = $pdo->prepare("INSERT INTO unit_barang (id_unit, id_barang, kode_unit, kondisi, status_unit, dibuat_oleh, diperbarui_oleh)
                              VALUES (?, ?, ?, ?, ?, ?, ?)");
    $insUnit->execute([$idUnit1, $idBrg1, 'UJI-T-' . substr($idUnit1, 0, 4), 'baik', 'tersedia', $idAdmin, $idAdmin]);
    $insUnit->execute([$idUnitRusak, $idBrg1, 'UJI-R-' . substr($idUnitRusak, 0, 4), 'perlu_perawatan', 'perawatan', $idAdmin, $idAdmin]);
    $insUnit->execute([$idUnit2, $idBrg2, 'UJI-K-' . substr($idUnit2, 0, 4), 'baik', 'tersedia', $idAdmin, $idAdmin]);

    $mulai = date('Y-m-d', strtotime('+5 days'));
    $selesai = date('Y-m-d', strtotime('+8 days'));
    $durasi = hitungDurasi($mulai, $selesai);
    cek(jumlahTersedia($pdo, $idBrg1, $mulai, $selesai) === 1, 'Unit perlu_perawatan tidak dihitung tersedia (hanya 1 unit baik)');

    // 4. Uji pesanan multi-item & konflik stok saat verifikasi pembayaran
    $idPes1 = buatId();
    $idPes2 = buatId();
    $sampah['pesanan'] = [$idPes1, $idPes2];

    $insOrd = $pdo->prepare("INSERT INTO pesanan (id_pesanan, kode_pesanan, id_pengguna, tanggal_mulai, tanggal_selesai, durasi_hari, status_pesanan, batas_pembayaran)
                             VALUES (?, ?, ?, ?, ?, ?, 'menunggu_pembayaran', DATE_ADD(NOW(), INTERVAL 15 MINUTE))");
    $insDet = $pdo->prepare("INSERT INTO detail_pesanan (id_detail_pesanan, id_pesanan, id_barang, jumlah, harga_harian, subtotal)
                             VALUES (?, ?, ?, ?, ?, ?)");

    // Pesanan 1: 1 Tenda + 1 Kompor (3 hari = 195.000)
    $insOrd->execute([$idPes1, 'UJI-' . substr($idPes1, 0, 6), $idPenyewa, $mulai, $selesai, $durasi]);
    $insDet->execute([buatId(), $idPes1, $idBrg1, 1, 50000, 50000 * $durasi]);
    $insDet->execute([buatId(), $idPes1, $idBrg2, 1, 15000, 15000 * $durasi]);

    // Pesanan 2 pada periode sama untuk Tenda yang sama (sebelum bayar masih tersedia!)
    $insOrd->execute([$idPes2, 'UJI-' . substr($idPes2, 0, 6), $idPenyewa2, $mulai, $selesai, $durasi]);
    $insDet->execute([buatId(), $idPes2, $idBrg1, 1, 50000, 50000 * $durasi]);

    cek(totalPesanan($pdo, $idPes1) === 195000, 'Total pesanan multi-item dihitung akurat (Rp195.000)');

    // Verifikasi bayar pesanan 1 -> alokasi berhasil
    $idPay1 = buatId();
    $pdo->prepare("INSERT INTO pembayaran (id_pembayaran, id_pesanan, metode, nominal, bukti_pembayaran, status_pembayaran, batas_pembayaran)
                   VALUES (?, ?, 'QRIS', 195000, 'uploads/bukti/uji.jpg', 'menunggu_verifikasi', DATE_ADD(NOW(), INTERVAL 15 MINUTE))")
        ->execute([$idPay1, $idPes1]);

    $pdo->beginTransaction();
    $p1 = $pdo->query("SELECT * FROM pesanan WHERE id_pesanan = '{$idPes1}'")->fetch();
    alokasikanUnitPesanan($pdo, $p1);
    $pdo->prepare("UPDATE pembayaran SET status_pembayaran = 'berhasil', id_admin = ?, dibayar_pada = NOW() WHERE id_pembayaran = ?")
        ->execute([$idAdmin, $idPay1]);
    $pdo->prepare("UPDATE pesanan SET status_pesanan = 'menunggu_persiapan' WHERE id_pesanan = ?")->execute([$idPes1]);
    $pdo->commit();

    cek(jumlahTersedia($pdo, $idBrg1, $mulai, $selesai) === 0, 'Setelah pembayaran diverifikasi, stok Tenda periode tsb menjadi 0');

    // Pesanan 2 mencoba verifikasi -> wajib gagal karena stok habis
    $konflikTertolak = false;
    try {
        $pdo->beginTransaction();
        $p2 = $pdo->query("SELECT * FROM pesanan WHERE id_pesanan = '{$idPes2}'")->fetch();
        alokasikanUnitPesanan($pdo, $p2);
        $pdo->commit();
    } catch (RuntimeException $e) {
        $pdo->rollBack();
        $konflikTertolak = true;
    }
    cek($konflikTertolak, 'Konflik alokasi ganda saat verifikasi pembayaran dicegah');

    // 5. Uji pickup -> return terlambat + unit rusak
    $pdo->prepare("UPDATE pesanan SET status_pesanan = 'siap_diambil' WHERE id_pesanan = ?")->execute([$idPes1]);
    $aloks = $pdo->query("SELECT a.id_alokasi, a.id_unit FROM alokasi_unit a JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan WHERE d.id_pesanan = '{$idPes1}'")->fetchAll();
    cek(count($aloks) === 2, 'Alokasi fisik dibuat untuk kedua jenis barang (2 unit)');

    foreach ($aloks as $al) {
        $pdo->prepare("INSERT INTO pengambilan (id_pengambilan, id_admin, id_alokasi, identitas_diperiksa, waktu_pengambilan, kondisi_keluar) VALUES (?, ?, ?, 1, NOW(), 'baik')")
            ->execute([buatId(), $idAdmin, $al['id_alokasi']]);
        $pdo->prepare("UPDATE alokasi_unit SET status_alokasi = 'aktif' WHERE id_alokasi = ?")->execute([$al['id_alokasi']]);
        $pdo->prepare("UPDATE unit_barang SET status_unit = 'disewa' WHERE id_unit = ?")->execute([$al['id_unit']]);
    }
    $pdo->prepare("UPDATE pesanan SET status_pesanan = 'sedang_disewa' WHERE id_pesanan = ?")->execute([$idPes1]);

    // Simulasi kembali terlambat 1 jam 10 menit, Tenda rusak, Kompor baik
    $waktuTelat = $selesai . ' 22:10:00';
    $jamTelat = hitungJamTerlambat($selesai, $waktuTelat);
    $dendaPerUnit = $jamTelat * TARIF_DENDA_PER_JAM;
    foreach ($aloks as $idx => $al) {
        $knd = $al['id_unit'] === $idUnit1 ? 'rusak' : 'baik';
        $pdo->prepare("INSERT INTO pengembalian (id_pengembalian, id_admin, id_alokasi, waktu_dikembalikan, kondisi_kembali, jam_terlambat, tarif_per_jam, total_denda, status_denda)
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'belum_dibayar')")
            ->execute([buatId(), $idAdmin, $al['id_alokasi'], $waktuTelat, $knd, $jamTelat, TARIF_DENDA_PER_JAM, $dendaPerUnit]);
        $pdo->prepare("UPDATE alokasi_unit SET status_alokasi = 'selesai' WHERE id_alokasi = ?")->execute([$al['id_alokasi']]);
        $pdo->prepare("UPDATE unit_barang SET kondisi = ?, status_unit = ? WHERE id_unit = ?")
            ->execute([$knd, $knd === 'baik' ? 'tersedia' : 'perawatan', $al['id_unit']]);
    }
    $pdo->prepare("UPDATE pesanan SET status_pesanan = 'selesai' WHERE id_pesanan = ?")->execute([$idPes1]);

    $stUnitCek = $pdo->prepare("SELECT kondisi, status_unit FROM unit_barang WHERE id_unit = ?");
    $stUnitCek->execute([$idUnit1]);
    $uRusakAfter = $stUnitCek->fetch();
    cek($uRusakAfter['kondisi'] === 'rusak' && $uRusakAfter['status_unit'] === 'perawatan', 'Unit dikembalikan rusak otomatis berstatus perawatan');
    cek(jumlahTersedia($pdo, $idBrg1, $mulai, $selesai) === 0, 'Unit rusak tidak ditawarkan kembali sebagai unit tersedia');
    cek(jumlahTersedia($pdo, $idBrg2, $mulai, $selesai) === 1, 'Unit dikembalikan baik kembali tersedia');

    // 6. Uji pembatalan berbayar + refund 20% + penolakan + kedaluwarsa lazy
    $idPes3 = buatId();
    $sampah['pesanan'][] = $idPes3;
    $insOrd->execute([$idPes3, 'UJI-' . substr($idPes3, 0, 6), $idPenyewa2, $mulai, $selesai, $durasi]);
    $insDet->execute([buatId(), $idPes3, $idBrg2, 1, 15000, 15000 * $durasi]);
    $idPay3 = buatId();
    $pdo->prepare("INSERT INTO pembayaran (id_pembayaran, id_pesanan, metode, nominal, bukti_pembayaran, status_pembayaran, id_admin, dibayar_pada, batas_pembayaran)
                   VALUES (?, ?, 'transfer_bank', ?, 'uploads/bukti/uji3.jpg', 'berhasil', ?, NOW(), DATE_ADD(NOW(), INTERVAL 15 MINUTE))")
        ->execute([$idPay3, $idPes3, 15000 * $durasi, $idAdmin]);
    $p3 = $pdo->query("SELECT * FROM pesanan WHERE id_pesanan = '{$idPes3}'")->fetch();
    alokasikanUnitPesanan($pdo, $p3);

    $idBatal3 = buatId();
    $pdo->prepare("INSERT INTO pembatalan (id_pembatalan, id_pesanan, id_pengguna, id_admin, alasan, status_pembatalan, diproses_pada)
                   VALUES (?, ?, ?, ?, 'Uji batal berbayar', 'disetujui', NOW())")
        ->execute([$idBatal3, $idPes3, $idPenyewa2, $idAdmin]);
    $pdo->prepare("UPDATE pesanan SET status_pesanan = 'dibatalkan' WHERE id_pesanan = ?")->execute([$idPes3]);
    $pdo->prepare("UPDATE alokasi_unit a JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan SET a.status_alokasi = 'dibatalkan' WHERE d.id_pesanan = ?")->execute([$idPes3]);

    $dasar3 = 15000 * $durasi;
    $pot3 = (int) round($dasar3 * PERSEN_POTONGAN_REFUND / 100);
    $ref3 = $dasar3 - $pot3;
    $pdo->prepare("INSERT INTO refund (id_refund, id_pembatalan, id_pembayaran, nominal_dasar, persentase_potongan, nominal_potongan, nominal_refund, id_admin, status_refund)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'menunggu')")
        ->execute([buatId(), $idBatal3, $idPay3, $dasar3, PERSEN_POTONGAN_REFUND, $pot3, $ref3, $idAdmin]);

    cek($pot3 === 9000 && $ref3 === 36000, 'Potongan refund 20% dari Rp45.000 = Rp9.000, refund Rp36.000');
    cek(jumlahTersedia($pdo, $idBrg2, $mulai, $selesai) === 1, 'Alokasi dilepaskan kembali setelah pembatalan disetujui');

    // Uji kedaluwarsa otomatis
    $pdo->prepare("UPDATE pesanan SET status_pesanan = 'menunggu_pembayaran', batas_pembayaran = DATE_SUB(NOW(), INTERVAL 20 MINUTE) WHERE id_pesanan = ?")
        ->execute([$idPes2]);
    prosesKedaluwarsa($pdo);
    $stExp = $pdo->prepare("SELECT status_pesanan FROM pesanan WHERE id_pesanan = ?");
    $stExp->execute([$idPes2]);
    cek($stExp->fetchColumn() === 'kedaluwarsa', 'Pesanan melewati batas 15 menit otomatis kedaluwarsa');

} finally {
    // Pembersihan seluruh data uji dalam urutan aman terhadap FK
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if (!empty($sampah['pesanan'])) {
        $ph = implode(',', array_fill(0, count($sampah['pesanan']), '?'));
        $pdo->prepare("DELETE pk FROM pengembalian pk JOIN alokasi_unit a ON a.id_alokasi = pk.id_alokasi JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan WHERE d.id_pesanan IN ($ph)")->execute($sampah['pesanan']);
        $pdo->prepare("DELETE pg FROM pengambilan pg JOIN alokasi_unit a ON a.id_alokasi = pg.id_alokasi JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan WHERE d.id_pesanan IN ($ph)")->execute($sampah['pesanan']);
        $pdo->prepare("DELETE rf FROM refund rf JOIN pembatalan pb ON pb.id_pembatalan = rf.id_pembatalan WHERE pb.id_pesanan IN ($ph)")->execute($sampah['pesanan']);
        $pdo->prepare("DELETE FROM pembatalan WHERE id_pesanan IN ($ph)")->execute($sampah['pesanan']);
        $pdo->prepare("DELETE FROM pembayaran WHERE id_pesanan IN ($ph)")->execute($sampah['pesanan']);
        $pdo->prepare("DELETE a FROM alokasi_unit a JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan WHERE d.id_pesanan IN ($ph)")->execute($sampah['pesanan']);
        $pdo->prepare("DELETE FROM detail_pesanan WHERE id_pesanan IN ($ph)")->execute($sampah['pesanan']);
        $pdo->prepare("DELETE FROM pesanan WHERE id_pesanan IN ($ph)")->execute($sampah['pesanan']);
    }
    if (!empty($sampah['unit'])) {
        $ph = implode(',', array_fill(0, count($sampah['unit']), '?'));
        $pdo->prepare("DELETE FROM unit_barang WHERE id_unit IN ($ph)")->execute($sampah['unit']);
    }
    if (!empty($sampah['barang'])) {
        $ph = implode(',', array_fill(0, count($sampah['barang']), '?'));
        $pdo->prepare("DELETE FROM barang WHERE id_barang IN ($ph)")->execute($sampah['barang']);
    }
    if (!empty($sampah['kategori'])) {
        $ph = implode(',', array_fill(0, count($sampah['kategori']), '?'));
        $pdo->prepare("DELETE FROM kategori WHERE id_kategori IN ($ph)")->execute($sampah['kategori']);
    }
    if (!empty($sampah['pengguna'])) {
        $ph = implode(',', array_fill(0, count($sampah['pengguna']), '?'));
        $pdo->prepare("DELETE FROM pengguna WHERE id_pengguna IN ($ph)")->execute($sampah['pengguna']);
    }
}

echo "\nRingkasan uji integrasi DB: {$lulus} lulus, {$gagal} gagal.\n";
exit($gagal > 0 ? 1 : 0);
