<?php
/*
|--------------------------------------------------------------------------
| Logika Inventaris & Pesanan
|--------------------------------------------------------------------------
| Stok tidak disimpan sebagai angka statis di tabel barang, melainkan
| dihitung dinamis dari unit fisik (unit_barang) yang layak dikurangi unit
| yang memiliki alokasi 'ditahan' / 'aktif' pada rentang tanggal beririsan.
| Rentang bersifat inklusif: unit yang selesai tgl 13 belum bisa dipakai
| pesanan yang mulai tgl 13 (aman terhadap keterlambatan).
| Alokasi 'aktif' yang telat dikembalikan dianggap terpakai hingga hari ini.
*/

// Hanya unit berkondisi 'baik' dengan status tersedia/disewa yang layak ditawarkan
const SQL_UNIT_LAYAK = "u.kondisi = 'baik' AND u.status_unit IN ('tersedia','disewa')";

// Correlated subquery untuk mengecek apakah unit sedang terpakai pada rentang (:mulai .. :selesai)
const SQL_UNIT_TERPAKAI = "EXISTS (
    SELECT 1 FROM alokasi_unit a
    JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
    JOIN pesanan p ON p.id_pesanan = d.id_pesanan
    WHERE a.id_unit = u.id_unit
      AND a.status_alokasi IN ('ditahan','aktif')
      AND p.tanggal_mulai <= :selesai
      AND (CASE WHEN a.status_alokasi = 'aktif'
                THEN GREATEST(p.tanggal_selesai, CURDATE())
                ELSE p.tanggal_selesai END) >= :mulai
)";

/** Menghitung jumlah unit fisik yang tersedia untuk 1 barang pada rentang tanggal. */
function jumlahTersedia(PDO $pdo, $idBarang, $mulai, $selesai)
{
    $sql = "SELECT COUNT(*) FROM unit_barang u
            WHERE u.id_barang = :id AND " . SQL_UNIT_LAYAK . "
              AND NOT " . SQL_UNIT_TERPAKAI;
    $st = $pdo->prepare($sql);
    $st->execute([':id' => $idBarang, ':mulai' => $mulai, ':selesai' => $selesai]);
    return (int) $st->fetchColumn(); // Mengambil nilai skalar hasil COUNT(*)
}

/** Jumlah unit layak sewa saat ini (dipakai saat penyewa belum memilih tanggal). */
function jumlahUnitLayak(PDO $pdo, $idBarang)
{
    $st = $pdo->prepare("SELECT COUNT(*) FROM unit_barang u WHERE u.id_barang = ? AND " . SQL_UNIT_LAYAK);
    $st->execute([$idBarang]);
    return (int) $st->fetchColumn();
}

/** Mengambil daftar ID unit tersedia sambil mengunci barisnya (FOR UPDATE) di dalam transaksi. */
function ambilUnitTersedia(PDO $pdo, $idBarang, $mulai, $selesai, $jumlah)
{
    $sql = "SELECT u.id_unit FROM unit_barang u
            WHERE u.id_barang = :id AND " . SQL_UNIT_LAYAK . "
              AND NOT " . SQL_UNIT_TERPAKAI . "
            ORDER BY u.kode_unit
            LIMIT " . (int) $jumlah . "
            FOR UPDATE";
    $st = $pdo->prepare($sql);
    $st->execute([':id' => $idBarang, ':mulai' => $mulai, ':selesai' => $selesai]);
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Mengalokasikan unit fisik ke tabel alokasi_unit (status 'ditahan').
 * Harus dipanggil di dalam beginTransaction(); melempar Exception jika stok kurang
 * agar pemanggil membatalkan seluruh transaksi (rollBack).
 */
function alokasikanUnitPesanan(PDO $pdo, array $pesanan)
{
    // Urutkan d.id_barang agar kunci baris selalu diambil dalam urutan yang sama
    $st = $pdo->prepare("SELECT d.id_detail_pesanan, d.id_barang, d.jumlah, b.nama_barang
                         FROM detail_pesanan d JOIN barang b ON b.id_barang = d.id_barang
                         WHERE d.id_pesanan = ? ORDER BY d.id_barang");
    $st->execute([$pesanan['id_pesanan']]);
    $detail = $st->fetchAll();

    // Kunci baris barang (FOR UPDATE) secara terurut -> mencegah deadlock & alokasi ganda
    $kunci = $pdo->prepare("SELECT id_barang FROM barang WHERE id_barang = ? FOR UPDATE");
    foreach ($detail as $d) {
        $kunci->execute([$d['id_barang']]);
    }

    // Prepare 1 kali di luar loop lalu execute berulang agar lebih efisien
    $ins = $pdo->prepare("INSERT INTO alokasi_unit (id_alokasi, id_detail_pesanan, id_unit, status_alokasi)
                          VALUES (?, ?, ?, 'ditahan')");
    foreach ($detail as $d) {
        $unit = ambilUnitTersedia($pdo, $d['id_barang'], $pesanan['tanggal_mulai'], $pesanan['tanggal_selesai'], $d['jumlah']);
        if (count($unit) < (int) $d['jumlah']) {
            throw new RuntimeException('Stok "' . $d['nama_barang'] . '" tidak mencukupi untuk periode ini (tersedia '
                . count($unit) . ' dari ' . $d['jumlah'] . ' unit).');
        }
        foreach ($unit as $idUnit) {
            $ins->execute([buatId(), $d['id_detail_pesanan'], $idUnit]);
        }
    }
}

/** Total biaya sewa pesanan dari agregasi SUM(subtotal). */
function totalPesanan(PDO $pdo, $idPesanan)
{
    $st = $pdo->prepare("SELECT COALESCE(SUM(subtotal),0) FROM detail_pesanan WHERE id_pesanan = ?");
    $st->execute([$idPesanan]);
    return (int) $st->fetchColumn();
}

/**
 * Menandai pesanan yang melewati batas pembayaran (15 menit) tanpa bukti yang sedang
 * diverifikasi sebagai 'kedaluwarsa'. Dipanggil otomatis secara lazy tanpa cron job.
 */
function prosesKedaluwarsa(PDO $pdo)
{
    try {
        $pdo->exec("UPDATE pesanan p SET p.status_pesanan = 'kedaluwarsa'
                    WHERE p.status_pesanan = 'menunggu_pembayaran'
                      AND p.batas_pembayaran < NOW()
                      AND NOT EXISTS (SELECT 1 FROM pembayaran b
                                      WHERE b.id_pesanan = p.id_pesanan
                                        AND b.status_pembayaran IN ('menunggu_verifikasi','berhasil'))");
    } catch (PDOException $e) {
        error_log($e->getMessage());
    }
}

/** Pembayaran terakhir sebuah pesanan. */
function pembayaranTerakhir(PDO $pdo, $idPesanan)
{
    $st = $pdo->prepare("SELECT * FROM pembayaran WHERE id_pesanan = ? ORDER BY dibuat_pada DESC, id_pembayaran DESC LIMIT 1");
    $st->execute([$idPesanan]);
    return $st->fetch() ?: null;
}

/** Status pembayaran ringkas untuk ditampilkan. */
function statusBayarPesanan($statusBayar)
{
    return $statusBayar ?: 'belum_bayar';
}

function buatKodePesanan(PDO $pdo)
{
    $cek = $pdo->prepare("SELECT 1 FROM pesanan WHERE kode_pesanan = ?");
    do {
        $kode = 'RN-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $cek->execute([$kode]);
    } while ($cek->fetchColumn());
    return $kode;
}

/** Kode unit maks 15 karakter, contoh: TEN-0001 */
function buatKodeUnit(PDO $pdo, $namaBarang)
{
    $huruf = strtoupper(preg_replace('/[^A-Za-z]/', '', $namaBarang));
    $prefix = str_pad(substr($huruf, 0, 3), 3, 'X');
    $st = $pdo->prepare("SELECT kode_unit FROM unit_barang WHERE kode_unit LIKE ? ORDER BY kode_unit DESC LIMIT 1");
    $st->execute([$prefix . '-%']);
    $akhir = $st->fetchColumn();
    $no = $akhir ? ((int) substr($akhir, 4)) + 1 : 1;
    $cek = $pdo->prepare("SELECT 1 FROM unit_barang WHERE kode_unit = ?");
    do {
        $kode = $prefix . '-' . str_pad((string) $no, 4, '0', STR_PAD_LEFT);
        $cek->execute([$kode]);
        $no++;
    } while ($cek->fetchColumn());
    return $kode;
}
