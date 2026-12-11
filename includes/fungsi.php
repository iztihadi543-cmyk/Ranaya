<?php
/*
|--------------------------------------------------------------------------
| Fungsi Bantu Umum
|--------------------------------------------------------------------------
*/

function url($path = '')
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect($path)
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

/** Kembali ke halaman sebelumnya (hanya jika berasal dari host yang sama). */
function kembali($fallback = 'index.php')
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref && parse_url($ref, PHP_URL_HOST) === explode(':', $host)[0]) {
        header('Location: ' . $ref);
        exit;
    }
    redirect($fallback);
}

// [POIN 3: KEAMANAN OUTPUT / ANTI-XSS]
// Wajib membungkus setiap teks dari database/input sebelum dicetak ke HTML
function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// [POIN 1: PRIMARY KEY NON-SEQUENTIAL]
// Menghasilkan ID acak 32 karakter hex (128-bit) agar ID di URL tidak mudah ditebak
function buatId()
{
    return bin2hex(random_bytes(16));
}

function rupiah($angka)
{
    return 'Rp' . number_format((int) $angka, 0, ',', '.');
}

/* ---------- [POIN 3: FLASH MESSAGE / JEMBATAN POLA PRG] ---------- */
// Menitipkan notifikasi di $_SESSION sebelum redirect(), lalu ditampilkan
// sekali dan langsung dihapus (unset) saat halaman tujuan dimuat.

function setFlash($jenis, $pesan)
{
    $_SESSION['flash'][] = ['jenis' => $jenis, 'pesan' => $pesan];
}

function ambilFlash()
{
    $data = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $data;
}

function tampilFlash()
{
    $html = '';
    foreach (ambilFlash() as $f) {
        $ikon = $f['jenis'] === 'success' ? 'check_circle' : ($f['jenis'] === 'warning' ? 'warning' : 'error');
        $html .= '<div class="alert alert-' . e($f['jenis']) . '" role="alert">'
            . '<span class="material-symbols-outlined">' . $ikon . '</span>'
            . '<span>' . e($f['pesan']) . '</span></div>';
    }
    return $html;
}

/* ---------- [POIN 3: PROTEKSI CSRF PADA SEMUA FORM POST] ---------- */
// Setiap form yang mengubah data menyisipkan csrfField(), lalu file di proses/
// memvalidasinya dengan wajibPostCsrf() memakai perbandingan aman hash_equals().

function csrfToken()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/** Wajib POST + token CSRF valid untuk setiap proses yang mengubah data. */
function wajibPostCsrf($fallback = 'index.php')
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        redirect($fallback);
    }
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        setFlash('error', 'Sesi formulir tidak valid atau kedaluwarsa. Silakan coba lagi.');
        kembali($fallback);
    }
}

/* ---------- Input ---------- */

function inputTeks($nama, $maks = 255)
{
    $nilai = trim((string) ($_POST[$nama] ?? ''));
    return mb_substr($nilai, 0, $maks);
}

function validTanggal($tgl)
{
    $d = DateTime::createFromFormat('Y-m-d', (string) $tgl);
    return $d && $d->format('Y-m-d') === $tgl;
}

/* ---------- Tanggal ---------- */

function tglIndo($tanggal, $denganJam = false)
{
    if (!$tanggal) {
        return '-';
    }
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($tanggal);
    $hasil = date('j', $t) . ' ' . $bulan[(int) date('n', $t)] . ' ' . date('Y', $t);
    if ($denganJam) {
        $hasil .= ', ' . date('H:i', $t);
    }
    return $hasil;
}

/**
 * Durasi sewa = selisih tanggal. Contoh 10 → 13 = 3 hari.
 * Mengembalikan 0 jika tidak valid.
 */
function hitungDurasi($mulai, $selesai)
{
    if (!validTanggal($mulai) || !validTanggal($selesai)) {
        return 0;
    }
    $a = new DateTime($mulai);
    $b = new DateTime($selesai);
    if ($b <= $a) {
        return 0;
    }
    return (int) $a->diff($b)->days;
}

/**
 * Validasi rentang tanggal sewa. Mengembalikan pesan error atau null.
 */
function validasiRentangSewa($mulai, $selesai)
{
    if (!validTanggal($mulai) || !validTanggal($selesai)) {
        return 'Tanggal sewa tidak valid.';
    }
    if ($mulai < date('Y-m-d')) {
        return 'Tanggal mulai tidak boleh sebelum hari ini.';
    }
    $durasi = hitungDurasi($mulai, $selesai);
    if ($durasi < 1) {
        return 'Tanggal selesai harus setelah tanggal mulai (minimal 1 hari).';
    }
    if ($durasi > MAKS_HARI_SEWA) {
        return 'Durasi sewa maksimal ' . MAKS_HARI_SEWA . ' hari.';
    }
    return null;
}

/**
 * Denda keterlambatan: jam terlambat dibulatkan ke atas.
 * Batas kembali = tanggal_selesai + JAM_BATAS_KEMBALI.
 */
function hitungJamTerlambat($tanggalSelesai, $waktuKembali)
{
    $batas = strtotime($tanggalSelesai . ' ' . JAM_BATAS_KEMBALI);
    $kembali = strtotime($waktuKembali);
    $detik = $kembali - $batas;
    return $detik > 0 ? (int) ceil($detik / 3600) : 0;
}

/* ---------- Upload gambar ---------- */

/**
 * Validasi & simpan gambar (JPG/PNG/WEBP). Mengembalikan path relatif
 * (mis. "uploads/barang/abc.jpg") atau melempar Exception berisi pesan ramah.
 */
function unggahGambar($file, $subfolder)
{
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new Exception('Berkas tidak valid.');
    }
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        throw new Exception('Berkas gambar wajib dipilih.');
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Gagal mengunggah berkas (kode ' . (int) $file['error'] . ').');
    }
    if ($file['size'] > MAKS_UKURAN_UPLOAD) {
        throw new Exception('Ukuran berkas maksimal 2 MB.');
    }

    $izin = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($izin[$mime])) {
        throw new Exception('Format berkas harus JPG, PNG, atau WEBP.');
    }

    $ekstAsli = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ekstAsli, ['jpg', 'jpeg', 'png', 'webp'], true)) {
        throw new Exception('Ekstensi berkas tidak diizinkan.');
    }
    if (@getimagesize($file['tmp_name']) === false) {
        throw new Exception('Berkas bukan gambar yang valid.');
    }

    $folder = ROOT_PATH . '/uploads/' . $subfolder;
    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }

    // Nama acak 24 hex agar path muat di kolom barang.foto (VARCHAR 50)
    $nama = bin2hex(random_bytes(12)) . '.' . $izin[$mime];
    if (!move_uploaded_file($file['tmp_name'], $folder . '/' . $nama)) {
        throw new Exception('Gagal menyimpan berkas.');
    }
    return 'uploads/' . $subfolder . '/' . $nama;
}

function hapusBerkas($pathRelatif)
{
    if (!$pathRelatif || strpos($pathRelatif, 'uploads/') !== 0 || strpos($pathRelatif, '..') !== false) {
        return;
    }
    $p = ROOT_PATH . '/' . $pathRelatif;
    if (is_file($p)) {
        @unlink($p);
    }
}

/* ---------- Label status ---------- */

function labelStatus($status)
{
    $label = [
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'menunggu_verifikasi' => 'Menunggu Verifikasi',
        'menunggu_persiapan' => 'Menunggu Persiapan',
        'siap_diambil' => 'Siap Diambil',
        'sedang_disewa' => 'Sedang Disewa',
        'menunggu_pembatalan' => 'Menunggu Pembatalan',
        'dibatalkan' => 'Dibatalkan',
        'selesai' => 'Selesai',
        'kedaluwarsa' => 'Kedaluwarsa',
        'berhasil' => 'Berhasil',
        'ditolak' => 'Ditolak',
        'diajukan' => 'Diajukan',
        'disetujui' => 'Disetujui',
        'menunggu' => 'Menunggu',
        'diproses' => 'Diproses',
        'gagal' => 'Gagal',
        'aktif' => 'Aktif',
        'nonaktif' => 'Nonaktif',
        'tersedia' => 'Tersedia',
        'disewa' => 'Disewa',
        'perawatan' => 'Perawatan',
        'baik' => 'Baik',
        'rusak' => 'Rusak',
        'perlu_perawatan' => 'Perlu Perawatan',
        'ditahan' => 'Ditahan',
        'belum_dibayar' => 'Belum Dibayar',
        'dibayar' => 'Dibayar',
        'dibebaskan' => 'Dibebaskan',
        'belum_bayar' => 'Belum Bayar',
        'penyewa' => 'Penyewa',
        'admin' => 'Admin',
        'superadmin' => 'Superadmin',
    ];
    return $label[$status] ?? ucwords(str_replace('_', ' ', (string) $status));
}

function badge($status)
{
    return '<span class="badge badge-' . e($status) . '"><i></i>' . e(labelStatus($status)) . '</span>';
}

function gambarBarang($foto)
{
    if ($foto && is_file(ROOT_PATH . '/' . $foto)) {
        return url($foto);
    }
    return url('assets/images/no-image.svg');
}
