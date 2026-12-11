<?php
/*
|--------------------------------------------------------------------------
| Pemrosesan CRUD Kategori (Admin & Superadmin)
|--------------------------------------------------------------------------
| Menangani operasi tulis (POST) dari halaman admin/kategori.php:
|   - tambah : Create (INSERT kategori baru)
|   - ubah   : Update (perbarui data kategori)
|   - status : Soft Delete (nonaktifkan / aktifkan kategori)
| Setelah selesai, pesan disimpan ke session flash lalu redirect (pola PRG).
*/

require_once __DIR__ . '/../config/auth.php';

$admin = wajibPeran('admin', 'superadmin'); // Cek login & hak akses peran
wajibPostCsrf('admin/kategori.php');        // Pastikan HTTP POST + token CSRF valid

$aksi = (string) ($_POST['aksi'] ?? '');

/* ---------- CREATE: Tambah Kategori Baru ---------- */
if ($aksi === 'tambah') {
    $nama = inputTeks('nama_kategori', 30);
    $deskripsi = inputTeks('deskripsi', 100);

    if ($nama === '' || mb_strlen($nama) > 30) {
        setFlash('error', 'Nama kategori wajib diisi (maksimal 30 karakter).');
        redirect('admin/kategori.php');
    }

    try {
        // Cek duplikat nama kategori (tidak peka huruf besar/kecil)
        $cek = $pdo->prepare("SELECT 1 FROM kategori WHERE LOWER(nama_kategori) = LOWER(?) LIMIT 1");
        $cek->execute([$nama]);
        if ($cek->fetchColumn()) {
            setFlash('error', 'Nama kategori "' . $nama . '" sudah ada.');
            redirect('admin/kategori.php');
        }

        // Simpan kategori baru dengan prepared statement & ID acak 32 karakter hex
        $pdo->prepare("INSERT INTO kategori (id_kategori, nama_kategori, deskripsi, status_kategori, dibuat_oleh, diperbarui_oleh)
                       VALUES (?, ?, ?, 'aktif', ?, ?)")
            ->execute([buatId(), $nama, $deskripsi !== '' ? $deskripsi : null, $admin['id_pengguna'], $admin['id_pengguna']]);

        setFlash('success', 'Kategori "' . $nama . '" berhasil ditambahkan.');
    } catch (PDOException $e) {
        error_log($e->getMessage());
        setFlash('error', 'Gagal menyimpan kategori.');
    }
    redirect('admin/kategori.php');
}

/* ---------- UPDATE: Ubah Data Kategori ---------- */
if ($aksi === 'ubah') {
    $id = trim((string) ($_POST['id_kategori'] ?? ''));
    $nama = inputTeks('nama_kategori', 30);
    $deskripsi = inputTeks('deskripsi', 100);
    $status = (string) ($_POST['status_kategori'] ?? 'aktif');

    if ($nama === '' || mb_strlen($nama) > 30) {
        setFlash('error', 'Nama kategori wajib diisi (maksimal 30 karakter).');
        redirect('admin/kategori.php?edit=' . urlencode($id));
    }
    // Pastikan nilai status hanya dari daftar yang diizinkan
    if (!in_array($status, ['aktif', 'nonaktif'], true)) {
        $status = 'aktif';
    }

    try {
        // Cek duplikat nama kategori kecuali baris kategori ini sendiri
        $cek = $pdo->prepare("SELECT 1 FROM kategori WHERE LOWER(nama_kategori) = LOWER(?) AND id_kategori <> ? LIMIT 1");
        $cek->execute([$nama, $id]);
        if ($cek->fetchColumn()) {
            setFlash('error', 'Nama kategori "' . $nama . '" sudah digunakan.');
            redirect('admin/kategori.php?edit=' . urlencode($id));
        }

        // Perbarui data kategori berdasarkan primary key
        $pdo->prepare("UPDATE kategori SET nama_kategori = ?, deskripsi = ?, status_kategori = ?, diperbarui_oleh = ?
                       WHERE id_kategori = ?")
            ->execute([$nama, $deskripsi !== '' ? $deskripsi : null, $status, $admin['id_pengguna'], $id]);

        setFlash('success', 'Kategori berhasil diperbarui.');
    } catch (PDOException $e) {
        error_log($e->getMessage());
        setFlash('error', 'Gagal memperbarui kategori.');
    }
    redirect('admin/kategori.php');
}

/* ---------- SOFT DELETE: Nonaktifkan / Aktifkan Kategori ---------- */
// Menggunakan perubahan status (bukan DELETE FROM) agar relasi Foreign Key
// pada tabel barang dan riwayat pesanan lama tetap terjaga.
if ($aksi === 'status') {
    $id = trim((string) ($_POST['id_kategori'] ?? ''));
    try {
        $st = $pdo->prepare("SELECT status_kategori FROM kategori WHERE id_kategori = ? LIMIT 1");
        $st->execute([$id]);
        $sekarang = $st->fetchColumn();
        if (!$sekarang) {
            setFlash('error', 'Kategori tidak ditemukan.');
            redirect('admin/kategori.php');
        }

        $baru = $sekarang === 'aktif' ? 'nonaktif' : 'aktif';
        $pdo->prepare("UPDATE kategori SET status_kategori = ?, diperbarui_oleh = ? WHERE id_kategori = ?")
            ->execute([$baru, $admin['id_pengguna'], $id]);
        setFlash('success', 'Status kategori diubah menjadi ' . $baru . '.');
    } catch (PDOException $e) {
        error_log($e->getMessage());
        setFlash('error', 'Gagal mengubah status kategori.');
    }
    redirect('admin/kategori.php');
}

redirect('admin/kategori.php');
