<?php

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
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );

    // Menyamakan zona waktu MySQL dengan PHP (WIB)
    $pdo->exec("SET time_zone = '+07:00'");

} catch (PDOException $e) {
    error_log($e->getMessage());
    die('Koneksi database gagal. Periksa konfigurasi database.');
}
