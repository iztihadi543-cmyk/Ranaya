<?php
/**
 * Membuat akun superadmin pertama. HANYA bisa dijalankan via terminal:
 *   php setup/buat_superadmin.php "Nama" email@domain.com 08123456789 PasswordKuat123
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/fungsi.php';

[$_, $nama, $email, $telepon, $password] = array_pad($argv, 5, null);

if (!$nama || !filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^\+?[0-9]{10,19}$/', (string) $telepon) || strlen((string) $password) < 8) {
    fwrite(STDERR, "Penggunaan: php setup/buat_superadmin.php \"Nama\" email telepon password(min 8)\n");
    exit(1);
}

$cek = $pdo->prepare("SELECT 1 FROM pengguna WHERE email = ? OR no_telepon = ?");
$cek->execute([$email, $telepon]);
if ($cek->fetchColumn()) {
    fwrite(STDERR, "Email atau nomor telepon sudah terdaftar.\n");
    exit(1);
}

$pdo->prepare("INSERT INTO pengguna (id_pengguna, nama, email, no_telepon, password, peran, status_akun)
               VALUES (?, ?, ?, ?, ?, 'superadmin', 'aktif')")
    ->execute([buatId(), mb_substr($nama, 0, 50), $email, $telepon, password_hash($password, PASSWORD_DEFAULT)]);

echo "Superadmin {$email} berhasil dibuat.\n";
