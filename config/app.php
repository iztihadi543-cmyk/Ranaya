<?php
/*
|--------------------------------------------------------------------------
| Konfigurasi Aplikasi Ranaya Outdoor
|--------------------------------------------------------------------------
| Seluruh aturan bisnis yang dapat diubah dikumpulkan di sini.
*/

date_default_timezone_set('Asia/Jakarta');

// Base URL dihitung otomatis agar bisa berjalan di http://localhost/ranaya-outdoor
// maupun di virtual host Laragon http://ranaya-outdoor.test
if (!defined('BASE_URL')) {
    $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $appRoot = realpath(__DIR__ . '/..');
    $base = '';
    if ($docRoot && $appRoot) {
        $docRoot = str_replace('\\', '/', $docRoot);
        $appRoot = str_replace('\\', '/', $appRoot);
        if (stripos($appRoot, $docRoot) === 0) {
            $base = substr($appRoot, strlen($docRoot));
        }
    }
    define('BASE_URL', rtrim($base, '/'));
}

define('ROOT_PATH', str_replace('\\', '/', realpath(__DIR__ . '/..')));

// Aturan bisnis
define('BATAS_BAYAR_MENIT', 15);        // batas unggah bukti pembayaran
define('TARIF_DENDA_PER_JAM', 10000);   // per unit per jam (dibulatkan ke atas)
define('PERSEN_POTONGAN_REFUND', 20);   // potongan refund pembatalan berbayar
define('JAM_BATAS_KEMBALI', '21:00:00');// batas jam pengembalian pada tanggal_selesai
define('MAKS_HARI_SEWA', 30);
define('MAKS_UKURAN_UPLOAD', 2 * 1024 * 1024); // 2 MB

// Informasi pembayaran manual (ganti dengan data asli usaha)
define('INFO_BANK', [
    ['bank' => 'BCA', 'nomor' => '1234567890', 'atas_nama' => 'Ranaya Outdoor'],
    ['bank' => 'Mandiri', 'nomor' => '1370012345678', 'atas_nama' => 'Ranaya Outdoor'],
]);
define('GAMBAR_QRIS', 'assets/images/qris.svg'); // letakkan gambar QRIS asli di sini

// Informasi kontak usaha
define('KONTAK_ALAMAT', 'Jl. Contoh Basecamp No. 10, Bandung');
define('KONTAK_TELEPON', '0812-0000-0000');
define('KONTAK_EMAIL', 'halo@ranayaoutdoor.id');
define('JAM_OPERASIONAL', '08:00 - 21:00 WIB');
