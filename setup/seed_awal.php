<?php
/**
 * Seeder awal operasional Ranaya Outdoor (CLI-only).
 * Jalankan sekali untuk menyiapkan akun superadmin, admin, dan katalog awal jika masih kosong:
 *   php setup/seed_awal.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/fungsi.php';

function buatGambarProdukContoh($judul, $warnaRgb, $subfolder = 'barang')
{
    $dir = ROOT_PATH . '/uploads/' . $subfolder;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $nama = bin2hex(random_bytes(12)) . '.png';
    $path = $dir . '/' . $nama;

    if (function_exists('imagecreatetruecolor')) {
        $im = imagecreatetruecolor(600, 450);
        $bg = imagecolorallocate($im, $warnaRgb[0], $warnaRgb[1], $warnaRgb[2]);
        $accent = imagecolorallocate($im, 217, 138, 67);
        $cream = imagecolorallocate($im, 246, 244, 236);
        $dark = imagecolorallocate($im, 23, 63, 53);
        imagefilledrectangle($im, 0, 0, 600, 450, $bg);
        imagefilledpolygon($im, [140, 330, 300, 120, 460, 330], $cream);
        imagefilledpolygon($im, [220, 330, 300, 180, 380, 330], $accent);
        imagefilledrectangle($im, 0, 360, 600, 450, $dark);
        imagestring($im, 5, 32, 392, $judul, $cream);
        imagepng($im, $path);
        imagedestroy($im);
    } else {
        // Fallback PNG 1x1 valid jika ekstensi GD tidak aktif
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));
    }

    return 'uploads/' . $subfolder . '/' . $nama;
}

// 1. Pastikan Superadmin & Admin ada
$akunAwal = [
    ['Superadmin Ranaya', 'superadmin@ranaya.id', '081100000001', 'RanayaSuper123', 'superadmin'],
    ['Admin Operasional', 'admin@ranaya.id', '081100000002', 'RanayaAdmin123', 'admin'],
];

$idPembuat = null;
foreach ($akunAwal as [$nama, $email, $telp, $pass, $peran]) {
    $st = $pdo->prepare("SELECT id_pengguna FROM pengguna WHERE email = ? LIMIT 1");
    $st->execute([$email]);
    $id = $st->fetchColumn();
    if (!$id) {
        $id = buatId();
        $pdo->prepare("INSERT INTO pengguna (id_pengguna, nama, email, no_telepon, password, peran, status_akun)
                       VALUES (?, ?, ?, ?, ?, ?, 'aktif')")
            ->execute([$id, $nama, $email, $telp, password_hash($pass, PASSWORD_DEFAULT), $peran]);
        echo "Akun {$peran} dibuat: {$email} / {$pass}\n";
    } else {
        echo "Akun {$peran} sudah ada: {$email}\n";
    }
    if ($peran === 'superadmin') {
        $idPembuat = $id;
    }
}

// 2. Seed kategori, barang, dan unit fisik jika kategori masih kosong
$jmlKat = (int) $pdo->query("SELECT COUNT(*) FROM kategori")->fetchColumn();
if ($jmlKat === 0) {
    $katData = [
        ['Tenda Camping', 'Tenda dome kapasitas 2 hingga 6 orang tahan cuaca'],
        ['Tas Carrier', 'Ransel gunung kapasitas 45L - 80L lengkap raincover'],
        ['Peralatan Masak', 'Kompor windproof, nesting, dan perlengkapan masak'],
        ['Peralatan Tidur', 'Sleeping bag polar, matras foil, dan matras gulung'],
        ['Safety & Trekking', 'Headlamp, tracking pole, dan perlengkapan navigasi'],
    ];

    $katMap = [];
    $insKat = $pdo->prepare("INSERT INTO kategori (id_kategori, nama_kategori, deskripsi, status_kategori, dibuat_oleh, diperbarui_oleh)
                             VALUES (?, ?, ?, 'aktif', ?, ?)");
    foreach ($katData as [$nk, $dk]) {
        $idK = buatId();
        $insKat->execute([$idK, $nk, $dk, $idPembuat, $idPembuat]);
        $katMap[$nk] = $idK;
    }

    $barangData = [
        ['Tenda Camping', 'Tenda Dome Borneo 4P', 'Tenda double layer waterproof kapasitas 4 orang.', 45000, [36, 87, 71], 'TDB', 4],
        ['Tas Carrier', 'Carrier Gunung 60L Pro', 'Tas gunung ergonomis dengan backsystem nyaman + raincover.', 40000, [23, 63, 53], 'CGR', 4],
        ['Peralatan Masak', 'Kompor Windproof Portable', 'Kompor lipat tahan angin dengan pemantik otomatis.', 15000, [53, 104, 87], 'KWP', 5],
        ['Peralatan Masak', 'Cooking Set Nesting 3P', 'Set panci dan teflon aluminium ringan untuk 2-4 orang.', 18000, [63, 102, 90], 'CSN', 4],
        ['Peralatan Tidur', 'Sleeping Bag Polar Hangat', 'Kantong tidur bahan polar lembut untuk suhu dingin.', 18000, [39, 78, 67], 'SBP', 6],
        ['Safety & Trekking', 'Trekking Pole Anti-Shock', 'Sepasang tongkat daki aluminium ringan 7075.', 12000, [27, 79, 64], 'TPA', 6],
    ];

    $insBrg = $pdo->prepare("INSERT INTO barang (id_barang, id_kategori, nama_barang, deskripsi, harga_sewa_per_hari, foto, status_barang, dibuat_oleh, diperbarui_oleh)
                             VALUES (?, ?, ?, ?, ?, ?, 'aktif', ?, ?)");
    $insUnit = $pdo->prepare("INSERT INTO unit_barang (id_unit, id_barang, kode_unit, kondisi, status_unit, catatan_kondisi, dibuat_oleh, diperbarui_oleh)
                              VALUES (?, ?, ?, 'baik', 'tersedia', 'Unit siap sewa kondisi prima', ?, ?)");

    foreach ($barangData as [$katNama, $nama, $desk, $harga, $rgb, $prefix, $jmlUnit]) {
        $idB = buatId();
        $foto = buatGambarProdukContoh($nama, $rgb);
        $insBrg->execute([$idB, $katMap[$katNama], $nama, $desk, $harga, $foto, $idPembuat, $idPembuat]);

        for ($i = 1; $i <= $jmlUnit; $i++) {
            $kodeUnit = $prefix . '-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $insUnit->execute([buatId(), $idB, $kodeUnit, $idPembuat, $idPembuat]);
        }
    }

    echo "Seed kategori (5), produk (6), dan unit fisik (29) berhasil ditambahkan.\n";
} else {
    echo "Kategori sudah terisi ({$jmlKat} data). Seed katalog dilewati.\n";
}
