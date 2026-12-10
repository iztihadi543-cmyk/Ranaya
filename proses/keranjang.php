<?php
/*
|--------------------------------------------------------------------------
| Pemrosesan Keranjang Sewa (Disimpan di PHP Session)
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

wajibPostCsrf('penyewa/keranjang.php');
prosesKedaluwarsa($pdo);

$user = penggunaLogin();
if ($user && $user['peran'] !== 'penyewa') {
    setFlash('error', 'Akun pengelola tidak dapat menggunakan keranjang penyewa.');
    redirect('admin/dashboard.php');
}

$aksi = (string) ($_POST['aksi'] ?? '');

if ($aksi === 'kosongkan') {
    unset($_SESSION['keranjang']);
    setFlash('success', 'Keranjang dikosongkan.');
    redirect('penyewa/keranjang.php');
}

if ($aksi === 'hapus') {
    $idBarang = (string) ($_POST['id_barang'] ?? '');
    if (isset($_SESSION['keranjang']['item'][$idBarang])) {
        unset($_SESSION['keranjang']['item'][$idBarang]);
        if (empty($_SESSION['keranjang']['item'])) {
            unset($_SESSION['keranjang']);
        }
        setFlash('success', 'Item dihapus dari keranjang.');
    }
    redirect('penyewa/keranjang.php');
}

if ($aksi === 'tambah') {
    $idBarang = trim((string) ($_POST['id_barang'] ?? ''));
    $mulai = trim((string) ($_POST['tanggal_mulai'] ?? ''));
    $selesai = trim((string) ($_POST['tanggal_selesai'] ?? ''));
    $jumlah = max(1, (int) ($_POST['jumlah'] ?? 1));

    $err = validasiRentangSewa($mulai, $selesai);
    if ($err) {
        setFlash('error', $err);
        redirect('penyewa/detail_barang.php?id=' . urlencode($idBarang));
    }

    $st = $pdo->prepare("SELECT b.id_barang, b.nama_barang
                         FROM barang b JOIN kategori k ON k.id_kategori = b.id_kategori
                         WHERE b.id_barang = ? AND b.status_barang = 'aktif' AND k.status_kategori = 'aktif'
                         LIMIT 1");
    $st->execute([$idBarang]);
    $barang = $st->fetch();
    if (!$barang) {
        setFlash('error', 'Produk tidak ditemukan atau sudah tidak aktif.');
        redirect('penyewa/katalog.php');
    }

    $krj = $_SESSION['keranjang'] ?? ['mulai' => $mulai, 'selesai' => $selesai, 'item' => []];
    $tanggalSama = ($krj['mulai'] ?? '') === $mulai && ($krj['selesai'] ?? '') === $selesai;
    $jumlahBaru = $tanggalSama ? ((int) ($krj['item'][$idBarang] ?? 0) + $jumlah) : $jumlah;

    $tersedia = jumlahTersedia($pdo, $idBarang, $mulai, $selesai);
    if ($tersedia < 1) {
        setFlash('error', 'Stok "' . $barang['nama_barang'] . '" tidak tersedia untuk periode yang dipilih.');
        redirect('penyewa/detail_barang.php?id=' . urlencode($idBarang) . '&tanggal_mulai=' . urlencode($mulai) . '&tanggal_selesai=' . urlencode($selesai));
    }
    if ($jumlahBaru > $tersedia) {
        setFlash('error', 'Stok "' . $barang['nama_barang'] . '" hanya tersedia ' . $tersedia . ' unit pada periode tersebut.');
        redirect('penyewa/detail_barang.php?id=' . urlencode($idBarang) . '&tanggal_mulai=' . urlencode($mulai) . '&tanggal_selesai=' . urlencode($selesai));
    }

    // Jika tanggal berubah, validasi item lain yang sudah ada di keranjang
    $itemValid = $krj['item'] ?? [];
    if (!$tanggalSama && $itemValid) {
        $peringatan = [];
        foreach ($itemValid as $idLain => $qtyLain) {
            if ($idLain === $idBarang) {
                continue;
            }
            $stokLain = jumlahTersedia($pdo, $idLain, $mulai, $selesai);
            if ($stokLain < 1) {
                unset($itemValid[$idLain]);
                $peringatan[] = 'Sebagian item lama dihapus karena tidak tersedia di tanggal baru.';
            } elseif ($qtyLain > $stokLain) {
                $itemValid[$idLain] = $stokLain;
                $peringatan[] = 'Jumlah item lama disesuaikan dengan stok pada tanggal baru.';
            }
        }
        if ($peringatan) {
            setFlash('warning', implode(' ', array_unique($peringatan)));
        }
    }

    $itemValid[$idBarang] = $jumlahBaru;
    $_SESSION['keranjang'] = [
        'mulai' => $mulai,
        'selesai' => $selesai,
        'item' => $itemValid,
    ];

    setFlash('success', '"' . $barang['nama_barang'] . '" ditambahkan ke keranjang.');
    redirect('penyewa/keranjang.php');
}

if ($aksi === 'perbarui') {
    $krj = $_SESSION['keranjang'] ?? null;
    if (!$krj || empty($krj['item'])) {
        setFlash('warning', 'Keranjang Anda kosong.');
        redirect('penyewa/keranjang.php');
    }

    $mulai = trim((string) ($_POST['tanggal_mulai'] ?? $krj['mulai']));
    $selesai = trim((string) ($_POST['tanggal_selesai'] ?? $krj['selesai']));
    $err = validasiRentangSewa($mulai, $selesai);
    if ($err) {
        setFlash('error', $err);
        redirect('penyewa/keranjang.php');
    }

    $inputJumlah = $_POST['jumlah'] ?? [];
    $itemBaru = [];
    $peringatan = [];

    foreach ($krj['item'] as $idBarang => $qtyLama) {
        $qty = isset($inputJumlah[$idBarang]) ? (int) $inputJumlah[$idBarang] : (int) $qtyLama;
        if ($qty <= 0) {
            continue;
        }
        $st = $pdo->prepare("SELECT b.nama_barang FROM barang b JOIN kategori k ON k.id_kategori = b.id_kategori
                             WHERE b.id_barang = ? AND b.status_barang = 'aktif' AND k.status_kategori = 'aktif'");
        $st->execute([$idBarang]);
        $nama = $st->fetchColumn();
        if (!$nama) {
            $peringatan[] = 'Produk tidak aktif dihapus dari keranjang.';
            continue;
        }
        $tersedia = jumlahTersedia($pdo, $idBarang, $mulai, $selesai);
        if ($tersedia < 1) {
            $peringatan[] = '"' . $nama . '" tidak tersedia pada periode tersebut dan dihapus.';
            continue;
        }
        if ($qty > $tersedia) {
            $qty = $tersedia;
            $peringatan[] = 'Jumlah "' . $nama . '" disesuaikan ke stok maksimal (' . $tersedia . ' unit).';
        }
        $itemBaru[$idBarang] = $qty;
    }

    if (empty($itemBaru)) {
        unset($_SESSION['keranjang']);
    } else {
        $_SESSION['keranjang'] = [
            'mulai' => $mulai,
            'selesai' => $selesai,
            'item' => $itemBaru,
        ];
    }

    if ($peringatan) {
        setFlash('warning', implode(' ', $peringatan));
    } else {
        setFlash('success', 'Keranjang berhasil diperbarui.');
    }
    redirect('penyewa/keranjang.php');
}

redirect('penyewa/keranjang.php');
