<?php
/*
|==========================================================================
| [POIN 2: KONEKSI DATABASE] & [POIN 4: KONFIGURASI EKSEKUSI QUERY]
|==========================================================================
| File ini adalah pusat koneksi PHP ke database MySQL menggunakan PDO
| (PHP Data Objects). Semua halaman dan file proses memakai variabel $pdo
| dari file ini sehingga konfigurasi koneksi terpusat di satu tempat.
*/

// [1] Parameter koneksi MySQL (Laragon lokal)
$host = '127.0.0.1';
$port = '3306';
$dbname = 'ranaya_outdoor';
$username = 'root';
$password = '';

try {
    // [2] Membuat objek koneksi PDO dengan charset utf8mb4
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            // Error SQL melempar PDOException agar bisa ditangkap try-catch & rollBack()
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

            // Hasil fetch() / fetchAll() otomatis berupa array asosiatif (nama kolom)
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

            // [POIN 4] Native Prepared Statements di server MySQL (proteksi SQL Injection maksimal)
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

    // [3] [POIN 4: $pdo->exec()] Perintah statis tanpa result set untuk menyamakan
    //     zona waktu MySQL (NOW(), CURDATE()) dengan Asia/Jakarta di PHP (WIB)
    $pdo->exec("SET time_zone = '+07:00'");

} catch (PDOException $e) {
    // Error asli hanya dicatat di log server agar kredensial & struktur DB tidak bocor ke user
    error_log($e->getMessage());
    die('Koneksi database gagal. Periksa konfigurasi database.');
}
