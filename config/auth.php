<?php
/*
|==========================================================================
| [POIN 3: ALUR DATA - GERBANG KEAMANAN & SESSION]
|==========================================================================
| Dimuat di awal setiap halaman & file proses. Menyediakan:
|   1. Koneksi database ($pdo) & helper umum (fungsi.php)
|   2. Pengelolaan PHP Session yang aman (httponly, samesite)
|   3. Gerbang otorisasi wajibLogin() dan wajibPeran() (RBAC)
*/

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../includes/fungsi.php';

/*
|--------------------------------------------------------------------------
| [1] Memulai Session dengan Cookie Aman
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {

    session_set_cookie_params([
        'httponly' => true, // Mencegah cookie session dibaca lewat JavaScript (XSS)
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax' // Membantu mencegah serangan CSRF lintas situs
    ]);

    session_start();
}

/*
|--------------------------------------------------------------------------
| Mengambil Data Pengguna yang Login
|--------------------------------------------------------------------------
*/

function penggunaLogin()
{
    if (!isset($_SESSION['pengguna'])) {
        return null;
    }

    return $_SESSION['pengguna'];
}

/*
|--------------------------------------------------------------------------
| Menghapus Session Sepenuhnya
|--------------------------------------------------------------------------
*/

function hapusSession()
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();

        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
}

/*
|--------------------------------------------------------------------------
| [2] Memeriksa Status Login & Validasi Ulang Akun ke Database
|--------------------------------------------------------------------------
| [POIN 4: EKSEKUSI QUERY] Contoh Prepared Statement memakai named
| placeholder (:id) agar input tidak pernah menyatu dengan sintaks SQL.
*/

function wajibLogin()
{
    $pengguna = penggunaLogin();

    if (!$pengguna) {
        setFlash('error', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }

    try {
        global $pdo;

        // Tahap 1 (Prepare): template SQL dikirim ke MySQL untuk di-compile
        $query = "SELECT id_pengguna, nama, email, no_telepon, peran, status_akun
                  FROM pengguna
                  WHERE id_pengguna = :id
                  LIMIT 1";

        $stmt = $pdo->prepare($query);

        // Tahap 2 (Execute): nilai parameter :id dikirim terpisah dari query SQL
        $stmt->execute([
            ':id' => $pengguna['id_pengguna']
        ]);

        // Tahap 3 (Fetch): ambil 1 baris data sebagai array asosiatif
        $data = $stmt->fetch();

        // Jika akun sudah dinonaktifkan admin (soft delete), paksa keluar
        if (!$data || $data['status_akun'] !== 'aktif') {
            hapusSession();
            session_start();
            setFlash('error', 'Akun Anda tidak aktif. Hubungi admin.');
            redirect('login.php');
        }

        // Sinkronkan data session dengan data terbaru dari database
        $_SESSION['pengguna'] = $data;

        return $data;

    } catch (PDOException $e) {
        error_log($e->getMessage());

        http_response_code(500);
        die('Terjadi kesalahan saat memeriksa akun.');
    }
}

/*
|--------------------------------------------------------------------------
| [3] Memeriksa Hak Akses Berdasarkan Peran (RBAC)
|--------------------------------------------------------------------------
| Contoh pemakaian: wajibPeran('admin', 'superadmin') atau wajibPeran('penyewa')
*/

function wajibPeran(...$peranDiizinkan)
{
    $pengguna = wajibLogin();

    if (!in_array($pengguna['peran'], $peranDiizinkan, true)) {
        http_response_code(403);
        require ROOT_PATH . '/includes/403.php';
        exit;
    }

    return $pengguna;
}

/*
|--------------------------------------------------------------------------
| Mengarahkan Pengguna Sesuai Peran
|--------------------------------------------------------------------------
*/

function arahkanSesuaiPeran($peran)
{
    switch ($peran) {

        case 'penyewa':
            redirect('penyewa/dashboard.php');
            break;

        case 'admin':
        case 'superadmin':
            redirect('admin/dashboard.php');
            break;

        default:
            redirect('login.php');
            break;
    }
}
