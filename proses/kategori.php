<?php
/*
|==========================================================================
| [POIN 2: CRUD SEDERHANA (CREATE, UPDATE, SOFT DELETE)]
| [POIN 3: ALUR DATA - POLA PRG (POST -> VALIDASI -> DB -> FLASH -> REDIRECT)]
| [POIN 4: EKSEKUSI QUERY - PREPARED STATEMENT POSITIONAL (?)]
|==========================================================================
| File ini adalah contoh CRUD paling bersih untuk dipresentasikan:
|   - Pasangan Front-end / READ : admin/kategori.php
|   - Tidak merender HTML, hanya memproses POST lalu redirect kembali.
|   - Cabang operasi ditentukan oleh $_POST['aksi']: 'tambah' | 'ubah' | 'status'
*/

// [1] Gerbang Keamanan & Koneksi Database ($pdo)
require_once __DIR__ . '/../config/auth.php';

$admin = wajibPeran('admin', 'superadmin'); // Cek login & peran (RBAC)
wajibPostCsrf('admin/kategori.php');        // Wajib HTTP POST + token CSRF valid

$aksi = (string) ($_POST['aksi'] ?? '');

/*
|--------------------------------------------------------------------------
| [2] [POIN 2: CRUD - CREATE] Tambah Kategori Baru (INSERT INTO)
|--------------------------------------------------------------------------
*/
if ($aksi === 'tambah') {
    // Ambil & bersihkan input teks dari form modal admin/kategori.php
    $nama = inputTeks('nama_kategori', 30);
    $deskripsi = inputTeks('deskripsi', 100);

    // Validasi input wajib & batas panjang
    if ($nama === '' || mb_strlen($nama) > 30) {
        setFlash('error', 'Nama kategori wajib diisi (maksimal 30 karakter).');
        redirect('admin/kategori.php');
    }

    try {
        // Cek duplikat nama kategori (case-insensitive) dengan Prepared Statement
        $cek = $pdo->prepare("SELECT 1 FROM kategori WHERE LOWER(nama_kategori) = LOWER(?) LIMIT 1");
        $cek->execute([$nama]);
        if ($cek->fetchColumn()) {
            setFlash('error', 'Nama kategori "' . $nama . '" sudah ada.');
            redirect('admin/kategori.php');
        }

        // [POIN 4] Eksekusi INSERT memakai placeholder (?) agar kebal SQL Injection
        // buatId() membuat primary key acak 32 karakter hex; catat jejak audit admin
        $pdo->prepare("INSERT INTO kategori (id_kategori, nama_kategori, deskripsi, status_kategori, dibuat_oleh, diperbarui_oleh)
                       VALUES (?, ?, ?, 'aktif', ?, ?)")
            ->execute([buatId(), $nama, $deskripsi !== '' ? $deskripsi : null, $admin['id_pengguna'], $admin['id_pengguna']]);

        // [POIN 3: POLA PRG] Simpan pesan di $_SESSION['flash'] lalu redirect (cegah double submit saat refresh)
        setFlash('success', 'Kategori "' . $nama . '" berhasil ditambahkan.');
    } catch (PDOException $e) {
        error_log($e->getMessage());
        setFlash('error', 'Gagal menyimpan kategori.');
    }
    redirect('admin/kategori.php');
}

/*
|--------------------------------------------------------------------------
| [3] [POIN 2: CRUD - UPDATE] Ubah Data Kategori (UPDATE ... WHERE)
|--------------------------------------------------------------------------
*/
if ($aksi === 'ubah') {
    $id = trim((string) ($_POST['id_kategori'] ?? ''));
    $nama = inputTeks('nama_kategori', 30);
    $deskripsi = inputTeks('deskripsi', 100);
    $status = (string) ($_POST['status_kategori'] ?? 'aktif');

    if ($nama === '' || mb_strlen($nama) > 30) {
        setFlash('error', 'Nama kategori wajib diisi (maksimal 30 karakter).');
        redirect('admin/kategori.php?edit=' . urlencode($id));
    }
    // Whitelist nilai status agar tidak bisa diisi nilai sembarangan dari browser
    if (!in_array($status, ['aktif', 'nonaktif'], true)) {
        $status = 'aktif';
    }

    try {
        // Cek duplikat nama kategori KECUALI baris kategori ini sendiri (id_kategori <> ?)
        $cek = $pdo->prepare("SELECT 1 FROM kategori WHERE LOWER(nama_kategori) = LOWER(?) AND id_kategori <> ? LIMIT 1");
        $cek->execute([$nama, $id]);
        if ($cek->fetchColumn()) {
            setFlash('error', 'Nama kategori "' . $nama . '" sudah digunakan.');
            redirect('admin/kategori.php?edit=' . urlencode($id));
        }

        // Eksekusi UPDATE berdasarkan primary key id_kategori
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

/*
|--------------------------------------------------------------------------
| [4] [POIN 2: CRUD - SOFT DELETE] Nonaktifkan / Aktifkan Kategori
|--------------------------------------------------------------------------
| Sengaja TIDAK memakai DELETE FROM (hard delete) demi menjaga integritas
| Foreign Key dengan tabel barang & riwayat pesanan lama. Saat berstatus
| 'nonaktif', kategori otomatis tidak tampil di katalog penyewa.
*/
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

        // Balikkan status: aktif <-> nonaktif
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
