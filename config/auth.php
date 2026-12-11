<?php
/*
|--------------------------------------------------------------------------
| Autentikasi, Session, & Otorisasi Peran (RBAC)
|--------------------------------------------------------------------------
| Dimuat di awal setiap halaman/proses untuk menghubungkan database ($pdo),
| membuka session aman, dan memeriksa status login serta hak akses peran.
*/

require_once __DIR__ . '/app.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/../includes/fungsi.php';

/*
|--------------------------------------------------------------------------
| Memulai Session
|--------------------------------------------------------------------------
*/

if (session_status() === PHP_SESSION_NONE) {

    session_set_cookie_params([
        'httponly' => true, // Cookie session tidak dapat diakses lewat JavaScript
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax' // Mengurangi risiko pengiriman cookie lintas situs (CSRF)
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
| Memeriksa Status Login dan Akun
|--------------------------------------------------------------------------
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

        // Validasi ulang akun langsung ke database memakai prepared statement (:id)
        $query = "SELECT id_pengguna, nama, email, no_telepon, peran, status_akun
                  FROM pengguna
                  WHERE id_pengguna = :id
                  LIMIT 1";

        $stmt = $pdo->prepare($query);

        $stmt->execute([
            ':id' => $pengguna['id_pengguna']
        ]);

        $data = $stmt->fetch();

        // Hentikan sesi jika akun sudah dinonaktifkan (soft delete) oleh admin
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
| Memeriksa Hak Akses Berdasarkan Peran
|--------------------------------------------------------------------------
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
