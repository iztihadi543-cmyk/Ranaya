<?php
/*
|--------------------------------------------------------------------------
| Koneksi Database MySQL (PDO)
|--------------------------------------------------------------------------
| Menyediakan objek koneksi terpusat ($pdo) yang dipakai di seluruh halaman
| dan file pemroses aplikasi.
*/

$host = '127.0.0.1';
$port = '3306';
$dbname = 'ranaya_outdoor';
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            // Lempar PDOException saat terjadi error SQL agar bisa ditangkap try-catch / rollBack
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Hasil query default berupa array asosiatif sesuai nama kolom
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Gunakan native prepared statements di sisi MySQL (mencegah SQL Injection)
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

    // Menyamakan zona waktu MySQL (NOW(), CURDATE()) dengan zona waktu PHP (WIB)
    $pdo->exec("SET time_zone = '+07:00'");

} catch (PDOException $e) {
    // Catat detail error ke log server, tampilkan pesan umum ke pengguna
    error_log($e->getMessage());
    die('Koneksi database gagal. Periksa konfigurasi database.');
}
