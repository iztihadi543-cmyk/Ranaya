<?php
/*
|==========================================================================
| [POIN 3: ALUR DATA BERKAS PRIVAT TEROTORISASI]
|==========================================================================
| Bukti pembayaran penyewa tidak diakses langsung lewat folder uploads/bukti/.
| Endpoint ini memverifikasi login & kepemilikan data di database terlebih
| dahulu, baru mengalirkan file gambarnya ke browser lewat readfile().
*/

// [1] Cek wajib login
require_once __DIR__ . '/config/auth.php';

$pengguna = wajibLogin();

// [2] Validasi format ID pembayaran (harus tepat 32 karakter hex dari buatId())
$idPembayaran = trim((string) ($_GET['id'] ?? ''));
if ($idPembayaran === '' || !preg_match('/^[a-f0-9]{32}$/i', $idPembayaran)) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}

// [3] [POIN 4: JOIN + PREPARED STATEMENT] Ambil path file & pemilik pesanan dari database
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

// [4] Otorisasi: hanya Admin/Superadmin atau penyewa pemilik pesanan yang boleh melihat
$boleh = in_array($pengguna['peran'], ['admin', 'superadmin'], true)
    || $data['id_pengguna'] === $pengguna['id_pengguna'];

if (!$boleh) {
    http_response_code(403);
    exit('Akses ditolak.');
}

// [5] Validasi path (cegah path traversal "..") & verifikasi MIME asli file gambar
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

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($path) ?: 'application/octet-stream';
$izin = ['image/jpeg', 'image/png', 'image/webp'];
if (!in_array($mime, $izin, true)) {
    http_response_code(403);
    exit('Tipe berkas tidak diizinkan.');
}

// [6] Kirim header gambar & alirkan isi file ke browser (dipakai di tag <img src="berkas.php?id=...">)
header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Content-Disposition: inline; filename="' . basename($path) . '"');
header('Cache-Control: private, max-age=300');

readfile($path);
exit;
