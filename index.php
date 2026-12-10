<?php

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/includes/inventaris.php';
require_once __DIR__ . '/includes/komponen.php';

// Admin/superadmin yang membuka beranda diarahkan ke panel admin
$user = penggunaLogin();
if ($user && $user['peran'] !== 'penyewa') {
    redirect('admin/dashboard.php');
}

// Kategori aktif + jumlah unit layak sewa (data nyata)
$kategori = $pdo->query("SELECT k.id_kategori, k.nama_kategori, k.deskripsi,
        (SELECT COUNT(*) FROM unit_barang u JOIN barang b ON b.id_barang = u.id_barang
         WHERE b.id_kategori = k.id_kategori AND b.status_barang = 'aktif'
           AND u.kondisi = 'baik' AND u.status_unit IN ('tersedia','disewa')) AS jumlah_unit
    FROM kategori k WHERE k.status_kategori = 'aktif' ORDER BY k.nama_kategori LIMIT 5")->fetchAll();

// Produk populer: paling sering disewa, lalu terbaru
$populer = $pdo->query("SELECT b.*, k.nama_kategori,
        (SELECT COALESCE(SUM(d.jumlah),0) FROM detail_pesanan d WHERE d.id_barang = b.id_barang) AS total_sewa
    FROM barang b JOIN kategori k ON k.id_kategori = b.id_kategori
    WHERE b.status_barang = 'aktif' AND k.status_kategori = 'aktif'
    ORDER BY total_sewa DESC, b.dibuat_pada DESC LIMIT 6")->fetchAll();

$ikonKategori = ['camping', 'backpack', 'outdoor_grill', 'bed', 'flashlight_on', 'hiking'];

$judul = 'Rental Perlengkapan Outdoor & Camping';
$menu = 'beranda';
require __DIR__ . '/includes/header.php';
?>
<main>
    <section class="hero">
        <div class="hero-bg" style="background-image:url('<?= url('assets/images/hero.jpg') ?>')"></div>
        <div class="container">
            <span class="hero-pill"><span class="material-symbols-outlined" style="font-size:16px">verified</span>Rental outdoor terawat &amp; higienis</span>
            <h1>Siapkan Petualanganmu Bersama <em>Ranaya Outdoor</em></h1>
            <p>Sewa tenda, carrier, alat masak, dan perlengkapan pendakian lainnya secara online. Bayar via QRIS atau transfer, lalu ambil di basecamp kami.</p>
            <div class="flex" style="justify-content:center;flex-wrap:wrap">
                <a href="<?= url('penyewa/katalog.php') ?>" class="btn btn-accent btn-lg" id="hero-katalog">Lihat Katalog <span class="material-symbols-outlined">arrow_forward</span></a>
                <a href="#cara-sewa" class="btn btn-light btn-lg">Cara Menyewa</a>
            </div>
            <div class="hero-trust">
                <span><span class="material-symbols-outlined">sanitizer</span>Dicek &amp; dibersihkan tiap sewa</span>
                <span><span class="material-symbols-outlined">qr_code_2</span>QRIS &amp; transfer bank</span>
                <span><span class="material-symbols-outlined">inventory</span>Stok per unit real-time</span>
            </div>
        </div>
    </section>

    <div class="container">
        <form class="search-panel" action="<?= url('penyewa/katalog.php') ?>" method="GET" id="form-cari-hero">
            <div>
                <label class="label" for="cari-q">Cari alat</label>
                <input class="input" id="cari-q" name="q" placeholder="Tenda, carrier, kompor…">
            </div>
            <div>
                <label class="label" for="cari-mulai">Tanggal mulai</label>
                <input class="input" type="date" id="cari-mulai" name="tanggal_mulai" min="<?= date('Y-m-d') ?>">
            </div>
            <div>
                <label class="label" for="cari-selesai">Tanggal selesai</label>
                <input class="input" type="date" id="cari-selesai" name="tanggal_selesai" min="<?= date('Y-m-d', strtotime('+1 day')) ?>">
            </div>
            <button class="btn btn-primary btn-lg"><span class="material-symbols-outlined">search</span>Cek Ketersediaan</button>
        </form>
    </div>

    <section class="section">
        <div class="container">
            <div class="section-head">
                <div><span class="eyebrow">Sesuai kebutuhan</span><h2>Kategori Pilihan</h2></div>
                <a href="<?= url('penyewa/katalog.php') ?>" class="btn btn-ghost">Semua kategori <span class="material-symbols-outlined">chevron_right</span></a>
            </div>
            <?php if ($kategori): ?>
                <div class="grid grid-5">
                    <?php foreach ($kategori as $i => $k): ?>
                        <a href="<?= url('penyewa/katalog.php?kategori=' . urlencode($k['id_kategori'])) ?>" class="cat-card">
                            <div class="cat-icon"><span class="material-symbols-outlined"><?= $ikonKategori[$i % count($ikonKategori)] ?></span></div>
                            <h4><?= e($k['nama_kategori']) ?></h4>
                            <p class="muted small"><?= e($k['deskripsi'] ?: 'Perlengkapan pilihan Ranaya') ?></p>
                            <div class="count"><?= (int) $k['jumlah_unit'] ?> unit layak sewa</div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card empty"><span class="material-symbols-outlined">category</span>Kategori belum tersedia.</div>
            <?php endif; ?>
        </div>
    </section>

    <section class="section" style="padding-top:0">
        <div class="container">
            <div class="section-head">
                <div><span class="eyebrow">Pilihan penyewa</span><h2>Peralatan Populer Siap Sewa</h2></div>
            </div>
            <?php if ($populer): ?>
                <div class="grid grid-3">
                    <?php foreach ($populer as $b): ?>
                        <?= kartuBarang($b, jumlahUnitLayak($pdo, $b['id_barang'])) ?>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="card empty"><span class="material-symbols-outlined">inventory_2</span>Produk belum tersedia. Silakan kembali lagi nanti.</div>
            <?php endif; ?>
        </div>
    </section>

    <section class="section" style="background:#fff">
        <div class="container">
            <div class="text-center mb-3"><span class="eyebrow">Kenapa Ranaya</span><h2>Sewa Tenang, Petualangan Lancar</h2></div>
            <div class="grid grid-4 mt-3">
                <div class="feature"><div class="cat-icon"><span class="material-symbols-outlined">cleaning_services</span></div><h4>Bersih &amp; Terawat</h4><p class="muted small mt-1">Setiap unit dicek kondisinya sebelum keluar dan setelah kembali.</p></div>
                <div class="feature"><div class="cat-icon"><span class="material-symbols-outlined">sell</span></div><h4>Harga Transparan</h4><p class="muted small mt-1">Tarif per hari jelas, total biaya dihitung otomatis sebelum checkout.</p></div>
                <div class="feature"><div class="cat-icon"><span class="material-symbols-outlined">event_available</span></div><h4>Stok Akurat</h4><p class="muted small mt-1">Ketersediaan dihitung per unit fisik berdasarkan tanggal sewa.</p></div>
                <div class="feature"><div class="cat-icon"><span class="material-symbols-outlined">support_agent</span></div><h4>Pelayanan Ramah</h4><p class="muted small mt-1">Tim basecamp siap membantu memilih perlengkapan yang tepat.</p></div>
            </div>
        </div>
    </section>

    <section class="section" id="cara-sewa">
        <div class="container">
            <div class="text-center mb-3"><span class="eyebrow">Alur praktis</span><h2>6 Langkah Mudah Menyewa</h2></div>
            <div class="grid grid-3 mt-3">
                <?php
                $langkah = [
                    ['Pilih Peralatan', 'Telusuri katalog dan cek ketersediaan sesuai tanggal.'],
                    ['Tentukan Tanggal', 'Atur tanggal mulai & selesai, masukkan ke keranjang.'],
                    ['Checkout Pesanan', 'Konfirmasi pesanan; total biaya dihitung otomatis.'],
                    ['Upload Bukti Bayar', 'Bayar via QRIS/transfer dan unggah bukti dalam ' . BATAS_BAYAR_MENIT . ' menit.'],
                    ['Verifikasi Admin', 'Admin memeriksa pembayaran dan menyiapkan unit.'],
                    ['Ambil di Basecamp', 'Bawa identitas asli, cek kondisi alat, dan berangkat!'],
                ];
                foreach ($langkah as $i => [$t, $d]): ?>
                    <div class="step"><div class="step-no"><?= sprintf('%02d', $i + 1) ?></div><h4><?= e($t) ?></h4><p class="muted small mt-1"><?= e($d) ?></p></div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="container">
        <div class="cta-band">
            <div>
                <h2>Rencanakan Liburan Akhir Pekanmu</h2>
                <p class="mt-1">Amankan unit tenda dan perlengkapan terbaik sebelum kehabisan.</p>
            </div>
            <a href="<?= url('penyewa/katalog.php') ?>" class="btn btn-accent btn-lg">Pesan Alat Sekarang</a>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
