<?php
/*
|--------------------------------------------------------------------------
| Pemrosesan CRUD Produk Peralatan (Admin & Superadmin)
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/auth.php';

$admin = wajibPeran('admin', 'superadmin');
wajibPostCsrf('admin/barang.php');

$aksi = (string) ($_POST['aksi'] ?? '');

if ($aksi === 'tambah') {
    $idKat = trim((string) ($_POST['id_kategori'] ?? ''));
    $nama = inputTeks('nama_barang', 40);
    $deskripsi = inputTeks('deskripsi', 120);
    $harga = (int) ($_POST['harga_sewa_per_hari'] ?? 0);

    if ($nama === '' || mb_strlen($nama) > 40) {
        setFlash('error', 'Nama produk wajib diisi (maksimal 40 karakter).');
        redirect('admin/barang.php');
    }
    if ($harga <= 0) {
        setFlash('error', 'Harga sewa per hari harus lebih dari 0.');
        redirect('admin/barang.php');
    }

    $cekKat = $pdo->prepare("SELECT 1 FROM kategori WHERE id_kategori = ? AND status_kategori = 'aktif' LIMIT 1");
    $cekKat->execute([$idKat]);
    if (!$cekKat->fetchColumn()) {
        setFlash('error', 'Kategori tidak ditemukan atau tidak aktif.');
        redirect('admin/barang.php');
    }

    $foto = null;
    try {
        $foto = unggahGambar($_FILES['foto'] ?? [], 'barang');
        $pdo->prepare("INSERT INTO barang
            (id_barang, id_kategori, nama_barang, deskripsi, harga_sewa_per_hari, foto, status_barang, dibuat_oleh, diperbarui_oleh)
            VALUES (?, ?, ?, ?, ?, ?, 'aktif', ?, ?)")
            ->execute([buatId(), $idKat, $nama, $deskripsi !== '' ? $deskripsi : null, $harga, $foto, $admin['id_pengguna'], $admin['id_pengguna']]);

        setFlash('success', 'Produk "' . $nama . '" berhasil ditambahkan. Tambahkan unit fisiknya di menu Unit Fisik.');
    } catch (Throwable $e) {
        if ($foto) {
            hapusBerkas($foto);
        }
        setFlash('error', get_class($e) === 'Exception' ? $e->getMessage() : 'Gagal menyimpan produk.');
    }
    redirect('admin/barang.php');
}

if ($aksi === 'ubah') {
    $id = trim((string) ($_POST['id_barang'] ?? ''));
    $idKat = trim((string) ($_POST['id_kategori'] ?? ''));
    $nama = inputTeks('nama_barang', 40);
    $deskripsi = inputTeks('deskripsi', 120);
    $harga = (int) ($_POST['harga_sewa_per_hari'] ?? 0);
    $status = (string) ($_POST['status_barang'] ?? 'aktif');

    $stLama = $pdo->prepare("SELECT * FROM barang WHERE id_barang = ? LIMIT 1");
    $stLama->execute([$id]);
    $lama = $stLama->fetch();
    if (!$lama) {
        setFlash('error', 'Produk tidak ditemukan.');
        redirect('admin/barang.php');
    }

    if ($nama === '' || mb_strlen($nama) > 40 || $harga <= 0) {
        setFlash('error', 'Nama produk dan harga sewa harus valid.');
        redirect('admin/barang.php?edit=' . urlencode($id));
    }
    if (!in_array($status, ['aktif', 'nonaktif'], true)) {
        $status = 'aktif';
    }

    $cekKat = $pdo->prepare("SELECT 1 FROM kategori WHERE id_kategori = ? LIMIT 1");
    $cekKat->execute([$idKat]);
    if (!$cekKat->fetchColumn()) {
        setFlash('error', 'Kategori tidak valid.');
        redirect('admin/barang.php?edit=' . urlencode($id));
    }

    $fotoBaru = null;
    $fotoDipakai = $lama['foto'];

    try {
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] !== UPLOAD_ERR_NO_FILE) {
            $fotoBaru = unggahGambar($_FILES['foto'], 'barang');
            $fotoDipakai = $fotoBaru;
        }

        $pdo->prepare("UPDATE barang
                       SET id_kategori = ?, nama_barang = ?, deskripsi = ?, harga_sewa_per_hari = ?, foto = ?, status_barang = ?, diperbarui_oleh = ?
                       WHERE id_barang = ?")
            ->execute([$idKat, $nama, $deskripsi !== '' ? $deskripsi : null, $harga, $fotoDipakai, $status, $admin['id_pengguna'], $id]);

        if ($fotoBaru && $lama['foto'] !== $fotoBaru) {
            hapusBerkas($lama['foto']);
        }
        setFlash('success', 'Produk berhasil diperbarui.');
    } catch (Throwable $e) {
        if ($fotoBaru) {
            hapusBerkas($fotoBaru);
        }
        setFlash('error', get_class($e) === 'Exception' ? $e->getMessage() : 'Gagal memperbarui produk.');
    }
    redirect('admin/barang.php');
}

if ($aksi === 'status') {
    $id = trim((string) ($_POST['id_barang'] ?? ''));
    try {
        $st = $pdo->prepare("SELECT status_barang FROM barang WHERE id_barang = ? LIMIT 1");
        $st->execute([$id]);
        $sekarang = $st->fetchColumn();
        if (!$sekarang) {
            setFlash('error', 'Produk tidak ditemukan.');
            redirect('admin/barang.php');
        }
        $baru = $sekarang === 'aktif' ? 'nonaktif' : 'aktif';
        $pdo->prepare("UPDATE barang SET status_barang = ?, diperbarui_oleh = ? WHERE id_barang = ?")
            ->execute([$baru, $admin['id_pengguna'], $id]);
        setFlash('success', 'Status produk diubah menjadi ' . $baru . '.');
    } catch (PDOException $e) {
        error_log($e->getMessage());
        setFlash('error', 'Gagal mengubah status produk.');
    }
    redirect('admin/barang.php');
}

redirect('admin/barang.php');
