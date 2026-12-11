<?php
/*
|==========================================================================
| [POIN 1: KONSEP BASIS DATA LANJUTAN] & [POIN 4: EKSEKUSI QUERY LANJUTAN]
|==========================================================================
| File ini berisi inti logika inventaris berbasis unit fisik:
|   1. Stok Dinamis  : tidak disimpan sebagai angka statis di tabel barang,
|      melainkan dihitung dari unit_barang layak dikurangi alokasi_unit
|      yang beririsan pada rentang tanggal sewa.
|   2. Concurrency   : memakai penguncian baris (FOR UPDATE) di dalam
|      transaksi agar 2 pesanan tidak merebut unit fisik yang sama.
|   3. Anti-Deadlock : baris tabel barang selalu dikunci dalam urutan ID
|      yang konsisten (ORDER BY d.id_barang).
|   4. Lazy Expire   : pesanan melewati 15 menit otomatis kedaluwarsa.
|
| Catatan irisan tanggal (inklusif): unit yang selesai tgl 13 belum bisa
| dipakai pesanan yang mulai tgl 13 (aman terhadap keterlambatan).
| Alokasi 'aktif' yang telat kembali dianggap terpakai hingga CURDATE().
*/

// [1] Kondisi SQL: hanya unit berkondisi 'baik' yang layak disewakan
//     (unit 'rusak' / 'perlu_perawatan' / 'nonaktif' otomatis tidak dihitung)
const SQL_UNIT_LAYAK = "u.kondisi = 'baik' AND u.status_unit IN ('tersedia','disewa')";

// [2] [POIN 4: CORRELATED SUBQUERY + MULTI-TABLE JOIN + CASE WHEN + GREATEST]
//     Mengecek apakah sebuah unit (u.id_unit) sedang dipakai pada rentang (:mulai .. :selesai)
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

/**
 * [3] [POIN 1 & 3] Menghitung jumlah unit tersedia untuk 1 barang pada rentang tanggal.
 *     Dipakai di Katalog Penyewa, Keranjang, dan Checkout untuk menampilkan stok real-time.
 */
function jumlahTersedia(PDO $pdo, $idBarang, $mulai, $selesai)
{
    // Unit layak AND NOT sedang terpakai di rentang tanggal tersebut
    $sql = "SELECT COUNT(*) FROM unit_barang u
            WHERE u.id_barang = :id AND " . SQL_UNIT_LAYAK . "
              AND NOT " . SQL_UNIT_TERPAKAI;
    $st = $pdo->prepare($sql);
    $st->execute([':id' => $idBarang, ':mulai' => $mulai, ':selesai' => $selesai]);

    // fetchColumn() mengambil 1 nilai skalar hasil COUNT(*)
    return (int) $st->fetchColumn();
}

/** Jumlah unit layak sewa saat ini (dipakai jika penyewa belum memilih tanggal). */
function jumlahUnitLayak(PDO $pdo, $idBarang)
{
    $st = $pdo->prepare("SELECT COUNT(*) FROM unit_barang u WHERE u.id_barang = ? AND " . SQL_UNIT_LAYAK);
    $st->execute([$idBarang]);
    return (int) $st->fetchColumn();
}

/**
 * [4] [POIN 1: ROW-LEVEL LOCKING] Memilih sejumlah ID unit fisik yang bebas
 *     dan langsung mengunci barisnya (FOR UPDATE) di dalam transaksi aktif.
 */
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

    // FETCH_COLUMN mengubah hasil 1 kolom menjadi array 1 dimensi berisi daftar id_unit
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * [5] [POIN 1: ALOKASI TRANSAKSIONAL & ANTI-DEADLOCK]
 *     Mengalokasikan unit fisik ke tabel alokasi_unit (status 'ditahan').
 *     WAJIB dipanggil di dalam beginTransaction(). Melempar RuntimeException
 *     jika stok kurang agar pemanggil melakukan rollBack().
 */
function alokasikanUnitPesanan(PDO $pdo, array $pesanan)
{
    // Urutkan d.id_barang agar semua transaksi mengunci barang dalam urutan sama -> anti-deadlock
    $st = $pdo->prepare("SELECT d.id_detail_pesanan, d.id_barang, d.jumlah, b.nama_barang
                         FROM detail_pesanan d JOIN barang b ON b.id_barang = d.id_barang
                         WHERE d.id_pesanan = ? ORDER BY d.id_barang");
    $st->execute([$pesanan['id_pesanan']]);
    $detail = $st->fetchAll();

    // Kunci baris induk di tabel barang (FOR UPDATE) sehingga verifikasi pesanan lain
    // yang meminta barang sama diproses bergiliran -> mencegah double booking (race condition)
    $kunci = $pdo->prepare("SELECT id_barang FROM barang WHERE id_barang = ? FOR UPDATE");
    foreach ($detail as $d) {
        $kunci->execute([$d['id_barang']]);
    }

    // [POIN 4: EFISIENSI PREPARED STATEMENT] Prepare 1x di luar loop, execute berulang di dalam loop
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

/** [POIN 4: FUNGSI AGREGASI] Total biaya sewa pesanan dari SUM(subtotal) + COALESCE. */
function totalPesanan(PDO $pdo, $idPesanan)
{
    $st = $pdo->prepare("SELECT COALESCE(SUM(subtotal),0) FROM detail_pesanan WHERE id_pesanan = ?");
    $st->execute([$idPesanan]);
    return (int) $st->fetchColumn();
}

/**
 * [6] [POIN 1: LAZY EXPIRATION] & [POIN 4: $pdo->exec() + NOT EXISTS]
 *     Otomatis mengubah pesanan yang melewati batas_pembayaran (15 menit)
 *     menjadi 'kedaluwarsa' jika belum ada bukti bayar yang menunggu/berhasil.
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
