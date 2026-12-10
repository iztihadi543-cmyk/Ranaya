<?php
/*
|--------------------------------------------------------------------------
| Pembuatan Pesanan oleh Penyewa (Transaksional)
|--------------------------------------------------------------------------
| Catatan aturan bisnis: alokasi_unit belum ditahan saat checkout —
| unit hanya dialokasikan ketika admin menyetujui bukti pembayaran.
| Namun ketersediaan diperiksa ulang sebelum pesanan disimpan.
*/

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$penyewa = wajibPeran('penyewa');
wajibPostCsrf('penyewa/keranjang.php');
prosesKedaluwarsa($pdo);

$krj = $_SESSION['keranjang'] ?? null;
if (!$krj || empty($krj['item'])) {
    setFlash('warning', 'Keranjang Anda kosong.');
    redirect('penyewa/katalog.php');
}

$mulai = (string) ($krj['mulai'] ?? '');
$selesai = (string) ($krj['selesai'] ?? '');
$err = validasiRentangSewa($mulai, $selesai);
if ($err) {
    setFlash('error', $err);
    redirect('penyewa/keranjang.php');
}

$durasi = hitungDurasi($mulai, $selesai);
$catatan = inputTeks('catatan', 500);

try {
    $pdo->beginTransaction();

    $idPesanan = buatId();
    $kode = buatKodePesanan($pdo);
    $batasBayar = date('Y-m-d H:i:s', time() + BATAS_BAYAR_MENIT * 60);

    $detailSiap = [];
    $stBarang = $pdo->prepare("SELECT b.id_barang, b.nama_barang, b.harga_sewa_per_hari
                               FROM barang b JOIN kategori k ON k.id_kategori = b.id_kategori
                               WHERE b.id_barang = ? AND b.status_barang = 'aktif' AND k.status_kategori = 'aktif'
                               FOR UPDATE");

    // Urutkan ID barang untuk mencegah deadlock
    $item = $krj['item'];
    ksort($item);

    foreach ($item as $idBarang => $qty) {
        $qty = (int) $qty;
        if ($qty < 1) {
            throw new RuntimeException('Jumlah unit tidak valid.');
        }

        $stBarang->execute([$idBarang]);
        $b = $stBarang->fetch();
        if (!$b) {
            throw new RuntimeException('Salah satu produk tidak ditemukan atau sudah dinonaktifkan.');
        }

        $tersedia = jumlahTersedia($pdo, $idBarang, $mulai, $selesai);
        if ($tersedia < $qty) {
            throw new RuntimeException('Stok "' . $b['nama_barang'] . '" tidak mencukupi (tersedia ' . $tersedia . ' unit).');
        }

        $harga = (int) $b['harga_sewa_per_hari'];
        $detailSiap[] = [
            'id_detail_pesanan' => buatId(),
            'id_barang' => $idBarang,
            'jumlah' => $qty,
            'harga_harian' => $harga,
            'subtotal' => $harga * $qty * $durasi,
        ];
    }

    if (empty($detailSiap)) {
        throw new RuntimeException('Tidak ada item valid di keranjang.');
    }

    $pdo->prepare("INSERT INTO pesanan
        (id_pesanan, kode_pesanan, id_pengguna, tanggal_mulai, tanggal_selesai, durasi_hari, status_pesanan, batas_pembayaran, catatan)
        VALUES (?, ?, ?, ?, ?, ?, 'menunggu_pembayaran', ?, ?)")
        ->execute([$idPesanan, $kode, $penyewa['id_pengguna'], $mulai, $selesai, $durasi, $batasBayar, $catatan !== '' ? $catatan : null]);

    $insDetail = $pdo->prepare("INSERT INTO detail_pesanan
        (id_detail_pesanan, id_pesanan, id_barang, jumlah, harga_harian, subtotal)
        VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($detailSiap as $d) {
        $insDetail->execute([$d['id_detail_pesanan'], $idPesanan, $d['id_barang'], $d['jumlah'], $d['harga_harian'], $d['subtotal']]);
    }

    $pdo->commit();
    unset($_SESSION['keranjang']);

    setFlash('success', 'Pesanan ' . $kode . ' berhasil dibuat. Silakan lakukan pembayaran sebelum batas waktu.');
    redirect('penyewa/pembayaran.php?id=' . urlencode($idPesanan));

} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($e instanceof RuntimeException) {
        setFlash('error', $e->getMessage());
    } else {
        error_log($e->getMessage());
        setFlash('error', 'Gagal membuat pesanan. Silakan coba lagi.');
    }
    redirect('penyewa/keranjang.php');
}
