<?php
/*
|==========================================================================
| [POIN 3: ALUR DATA - KOMPONEN RENDER FRONT-END (ARRAY PHP -> HTML)]
|==========================================================================
| Mengubah 1 baris array produk ($b) + angka stok dinamis ($tersedia)
| menjadi potongan HTML kartu produk. Memakai ob_start()/ob_get_clean()
| serta membungkus seluruh teks dengan e() untuk mencegah serangan XSS.
*/
function kartuBarang(array $b, $tersedia, $keteranganTersedia = 'unit siap')
{
    $link = url('penyewa/detail_barang.php?id=' . urlencode($b['id_barang']));
    $habis = $tersedia !== null && $tersedia < 1;
    ob_start(); ?>
    <article class="product-card">
        <a href="<?= $link ?>" class="product-img">
            <img src="<?= e(gambarBarang($b['foto'])) ?>" alt="<?= e($b['nama_barang']) ?>" loading="lazy">
            <?php if ($tersedia !== null): ?>
                <!-- Chip stok otomatis berubah mengikuti hasil jumlahTersedia() di database -->
                <span class="stock-chip <?= $habis ? 'habis' : '' ?>"><i></i><?= $habis ? 'Tidak tersedia' : (int) $tersedia . ' ' . e($keteranganTersedia) ?></span>
            <?php endif; ?>
        </a>
        <div class="product-body">
            <span class="product-cat"><?= e($b['nama_kategori'] ?? '') ?></span>
            <h3><a href="<?= $link ?>"><?= e($b['nama_barang']) ?></a></h3>
            <p><?= e($b['deskripsi'] ?? '') ?></p>
            <div class="product-foot">
                <div class="price"><?= rupiah($b['harga_sewa_per_hari']) ?> <small>/hari</small></div>
                <a href="<?= $link ?>" class="btn btn-accent btn-sm">Detail</a>
            </div>
        </div>
    </article>
    <?php return ob_get_clean();
}
