<?php
/*
|--------------------------------------------------------------------------
| Penyaji Berkas Bukti Pembayaran Terproteksi
|--------------------------------------------------------------------------
| Memastikan hanya pemilik pesanan atau admin/superadmin yang dapat melihat
| berkas bukti pembayaran di uploads/bukti/ sebelum dialirkan ke browser.
*/

require_once __DIR__ . '/config/auth.php';

$pengguna = wajibLogin();

// Validasi format ID pembayaran (32 karakter hex)
$idPembayaran = trim((string) ($_GET['id'] ?? ''));
if ($idPembayaran === '' || !preg_match('/^[a-f0-9]{32}$/i', $idPembayaran)) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}

// Ambil path berkas dan pemilik pesanan dari database
$st = $pdo->prepare("SELECT b.bukti_pembayaran, p.id_pengguna
                     FROM pembayaran b
                     JOIN pesanan p ON p.id_pesanan = b.id_pesanan
                     WHERE b.id_pembayaran = ?
                     LIMIT 1");
$st->execute([$idPembayaran]);
$data = $st->fetch();

if (!$data) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}

// Cek otorisasi: hanya admin/superadmin atau penyewa pemilik pesanan
$boleh = in_array($pengguna['peran'], ['admin', 'superadmin'], true)
    || $data['id_pengguna'] === $pengguna['id_pengguna'];

if (!$boleh) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// Pastikan path berada di dalam folder uploads/bukti/ (cegah path traversal)
$relatif = (string) $data['bukti_pembayaran'];
if ($relatif === '' || strpos($relatif, 'uploads/bukti/') !== 0 || strpos($relatif, '..') !== false) {
    http_response_code(404);
    exit('Berkas tidak valid.');
}

$path = ROOT_PATH . '/' . $relatif;
if (!is_file($path)) {
    http_response_code(404);
    exit('Berkas fisik tidak ditemukan.');
}

// Verifikasi tipe MIME asli berkas sebelum dikirim ke browser
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($path) ?: 'application/octet-stream';
$izin = ['image/jpeg', 'image/png', 'image/webp'];
if (!in_array($mime, $izin, true)) {
    http_response_code(403);
    exit('Tipe berkas tidak diizinkan.');
}

// Alirkan isi gambar dengan header Content-Type yang sesuai
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="' . basename($path) . '"');
header('Cache-Control: private, max-age=300');

readfile($path);
exit;
