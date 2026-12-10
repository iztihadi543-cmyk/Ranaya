<?php

require_once __DIR__ . '/../config/auth.php';

// Memastikan formulir dikirim menggunakan POST + CSRF
wajibPostCsrf('register.php');

// Mengambil dan membersihkan input
$nama = trim($_POST['nama'] ?? '');
$email = trim($_POST['email'] ?? '');
$noTelepon = trim($_POST['no_telepon'] ?? '');
$password = $_POST['password'] ?? '';
$konfirmasiPassword = $_POST['konfirmasi_password'] ?? '';

// Fungsi untuk mengirim pesan dan kembali ke registrasi
function gagalRegister($pesan)
{
    global $nama, $email, $noTelepon;
    setFlash('error', $pesan);
    $_SESSION['old_register'] = ['nama' => $nama, 'email' => $email, 'no_telepon' => $noTelepon];
    redirect('register.php');
}

// Validasi nama
if ($nama === '' || mb_strlen($nama) > 50) {
    gagalRegister('Nama wajib diisi dan maksimal 50 karakter.');
}

// Validasi email
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 80) {
    gagalRegister('Format email tidak valid.');
}

// Validasi nomor telepon
if (!preg_match('/^\+?[0-9]{10,19}$/', $noTelepon)) {
    gagalRegister('Nomor telepon harus berisi 10-20 digit (boleh diawali +).');
}

// Validasi password
if (strlen($password) < 8 || strlen($password) > 72) {
    gagalRegister('Password harus memiliki 8-72 karakter.');
}

// Memeriksa kesesuaian password
if ($password !== $konfirmasiPassword) {
    gagalRegister('Konfirmasi password tidak sesuai.');
}

try {

    // Memeriksa apakah email sudah digunakan
    $stmtEmail = $pdo->prepare("SELECT id_pengguna FROM pengguna WHERE email = :email LIMIT 1");
    $stmtEmail->execute([':email' => $email]);

    if ($stmtEmail->fetch()) {
        gagalRegister('Email sudah terdaftar.');
    }

    // Memeriksa apakah nomor telepon sudah digunakan
    $stmtTelepon = $pdo->prepare("SELECT id_pengguna FROM pengguna WHERE no_telepon = :telepon LIMIT 1");
    $stmtTelepon->execute([':telepon' => $noTelepon]);

    if ($stmtTelepon->fetch()) {
        gagalRegister('Nomor telepon sudah terdaftar.');
    }

    // Menyimpan pengguna baru — peran SELALU 'penyewa' (tidak dari input)
    $stmtInsert = $pdo->prepare("INSERT INTO pengguna
                    (id_pengguna, nama, email, no_telepon, password, peran, status_akun)
                    VALUES (:id, :nama, :email, :telepon, :password, 'penyewa', 'aktif')");

    $stmtInsert->execute([
        ':id' => buatId(),
        ':nama' => $nama,
        ':email' => $email,
        ':telepon' => $noTelepon,
        ':password' => password_hash($password, PASSWORD_DEFAULT)
    ]);

    setFlash('success', 'Pendaftaran berhasil! Silakan masuk.');
    $_SESSION['old_email'] = $email;
    redirect('login.php');

} catch (PDOException $e) {

    error_log($e->getMessage());

    gagalRegister('Terjadi kesalahan pada database. Silakan coba kembali.');

}
