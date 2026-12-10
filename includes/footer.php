<footer class="footer" id="kontak">
    <div class="container">
        <div class="grid grid-4">
            <div>
                <div class="brand mb-2"><span class="brand-mark"><span class="material-symbols-outlined">landscape</span></span>Ranaya<span class="accent">Outdoor</span></div>
                <p style="color:rgba(255,255,255,.7)">Rental perlengkapan outdoor &amp; camping yang terawat, higienis, dan siap menemani petualanganmu.</p>
            </div>
            <div>
                <h4>Jelajahi</h4>
                <a href="<?= url('penyewa/katalog.php') ?>">Katalog Alat</a>
                <a href="<?= url('index.php#cara-sewa') ?>">Cara Sewa</a>
                <a href="<?= url('register.php') ?>">Daftar Akun</a>
            </div>
            <div>
                <h4>Kontak &amp; Lokasi</h4>
                <p style="color:rgba(255,255,255,.75)"><?= e(KONTAK_ALAMAT) ?></p>
                <p style="color:rgba(255,255,255,.75)">Telp/WA: <?= e(KONTAK_TELEPON) ?></p>
                <p style="color:rgba(255,255,255,.75)"><?= e(KONTAK_EMAIL) ?></p>
            </div>
            <div>
                <h4>Pembayaran</h4>
                <p style="color:rgba(255,255,255,.75)">QRIS &amp; Transfer Bank, diverifikasi manual oleh admin.</p>
                <p style="color:rgba(255,255,255,.75)">Jam operasional: <?= e(JAM_OPERASIONAL) ?></p>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> Ranaya Outdoor. Seluruh hak dilindungi.</span>
            <span>Wajib membawa identitas asli saat pengambilan alat.</span>
        </div>
    </div>
</footer>
<script src="<?= url('assets/js/app.js') ?>"></script>
</body>
</html>
