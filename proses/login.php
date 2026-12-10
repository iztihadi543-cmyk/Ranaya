<?php

require_once __DIR__ . '/../config/auth.php';

// Memastikan permintaan POST dengan token CSRF valid
wajibPostCsrf('login.php');

// Mengambil data dari formulir
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Fungsi untuk mengembalikan pesan kesalahan
function gagalLogin($pesan, $email = '')
{
    setFlash('error', $pesan);
    $_SESSION['old_email'] = $email;
    redirect('login.php');
}

// Validasi input
if ($email === '' || $password === '') {
    gagalLogin('Email dan password wajib diisi.', $email);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    gagalLogin('Format email tidak valid.', $email);
}

try {

    // Mencari pengguna berdasarkan email
    $query = "SELECT
                id_pengguna,
                nama,
                email,
                no_telepon,
                password,
                peran,
                status_akun
              FROM pengguna
              WHERE email = :email
              LIMIT 1";

    $stmt = $pdo->prepare($query);

    $stmt->execute([
        ':email' => $email
    ]);

    $pengguna = $stmt->fetch();

    // Memeriksa email dan password
    if (!$pengguna || !password_verify($password, $pengguna['password'])) {
        gagalLogin('Email atau password salah.', $email);
    }

    // Memeriksa status akun
    if ($pengguna['status_akun'] !== 'aktif') {
        gagalLogin('Akun Anda sedang dinonaktifkan.', $email);
    }

    // Mengganti session ID untuk keamanan (mencegah session fixation)
    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);

    // Menyimpan identitas pengguna ke session (tanpa hash password)
    $_SESSION['pengguna'] = [
        'id_pengguna' => $pengguna['id_pengguna'],
        'nama' => $pengguna['nama'],
        'email' => $pengguna['email'],
        'no_telepon' => $pengguna['no_telepon'],
        'peran' => $pengguna['peran'],
        'status_akun' => $pengguna['status_akun']
    ];

    setFlash('success', 'Selamat datang, ' . $pengguna['nama'] . '!');

    // Mengarahkan pengguna berdasarkan peran
    arahkanSesuaiPeran($pengguna['peran']);

} catch (PDOException $e) {

    error_log($e->getMessage());

    gagalLogin('Terjadi kesalahan pada database. Silakan coba kembali.', $email);

}