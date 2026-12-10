<?php
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$penyewa = wajibPeran('penyewa');
prosesKedaluwarsa($pdo);

$idPesanan = trim((string) ($_GET['id'] ?? ''));
$st = $pdo->prepare("SELECT * FROM pesanan WHERE id_pesanan = ? AND id_pengguna = ? LIMIT 1");
$st->execute([$idPesanan, $penyewa['id_pengguna']]);
$pesanan = $st->fetch();

if (!$pesanan) {
    setFlash('error', 'Pesanan tidak ditemukan.');
    redirect('penyewa/pesanan.php');
}

$total = totalPesanan($pdo, $idPesanan);

$stDetail = $pdo->prepare("SELECT d.*, b.nama_barang FROM detail_pesanan d
                           JOIN barang b ON b.id_barang = d.id_barang
                           WHERE d.id_pesanan = ?");
$stDetail->execute([$idPesanan]);
$detail = $stDetail->fetchAll();

$stBayar = $pdo->prepare("SELECT * FROM pembayaran WHERE id_pesanan = ? ORDER BY dibuat_pada DESC, id_pembayaran DESC");
$stBayar->execute([$idPesanan]);
$riwayatBayar = $stBayar->fetchAll();
$bayarTerakhir = $riwayatBayar[0] ?? null;

$bolehUnggah = $pesanan['status_pesanan'] === 'menunggu_pembayaran'
    && strtotime($pesanan['batas_pembayaran']) >= time()
    && (!$bayarTerakhir || $bayarTerakhir['status_pembayaran'] === 'ditolak');

$menungguVerif = $bayarTerakhir && $bayarTerakhir['status_pembayaran'] === 'menunggu_verifikasi';

$judul = 'Pembayaran ' . $pesanan['kode_pesanan'];
$menu = 'pesanan';
require __DIR__ . '/../includes/header.php';
?>
<main class="page">
    <div class="container">
        <div class="page-header flex-between">
            <div>
                <a href="<?= url('penyewa/pesanan.php?id=' . urlencode($idPesanan)) ?>" class="btn btn-ghost btn-sm"><span class="material-symbols-outlined">arrow_back</span>Detail Pesanan</a>
                <h1 class="mt-1">Pembayaran <?= e($pesanan['kode_pesanan']) ?></h1>
                <p>Periode sewa <?= e(tglIndo($pesanan['tanggal_mulai'])) ?> – <?= e(tglIndo($pesanan['tanggal_selesai'])) ?> (<?= (int) $pesanan['durasi_hari'] ?> hari)</p>
            </div>
            <div class="flex">
                <?= badge($pesanan['status_pesanan']) ?>
                <?php if ($bayarTerakhir): ?>
                    <?= badge($bayarTerakhir['status_pembayaran']) ?>
                <?php endif; ?>
            </div>
        </div>

        <?= tampilFlash() ?>

        <?php if ($pesanan['status_pesanan'] === 'kedaluwarsa'): ?>
            <div class="alert alert-error">
                <span class="material-symbols-outlined">timer_off</span>
                <span>Pesanan ini kedaluwarsa karena melewati batas waktu pembayaran. Silakan buat pesanan baru di katalog.</span>
            </div>
        <?php elseif ($menungguVerif): ?>
            <div class="alert alert-info">
                <span class="material-symbols-outlined">hourglass_top</span>
                <span>Bukti pembayaran Anda telah diterima dan sedang menunggu verifikasi manual oleh admin.</span>
            </div>
        <?php elseif ($bayarTerakhir && $bayarTerakhir['status_pembayaran'] === 'ditolak'): ?>
            <div class="alert alert-warning">
                <span class="material-symbols-outlined">warning</span>
                <div>
                    <strong>Pembayaran sebelumnya ditolak:</strong> <?= e($bayarTerakhir['catatan_admin'] ?: 'Bukti pembayaran tidak sesuai.') ?>
                    <?php if ($bolehUnggah): ?>
                        <div class="small mt-1">Silakan unggah ulang bukti pembayaran yang benar sebelum batas waktu berakhir.</div>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif ($bayarTerakhir && $bayarTerakhir['status_pembayaran'] === 'berhasil'): ?>
            <div class="alert alert-success">
                <span class="material-symbols-outlined">verified</span>
                <span>Pembayaran sudah diverifikasi admin pada <?= e(tglIndo($bayarTerakhir['dibayar_pada'], true)) ?>.</span>
            </div>
        <?php endif; ?>

        <div class="two-col">
            <div class="stack">
                <?php if ($bolehUnggah): ?>
                    <div class="card">
                        <div class="flex-between mb-2">
                            <h3>1. Pilih Metode &amp; Lakukan Pembayaran</h3>
                            <div class="text-right">
                                <div class="small muted">Sisa waktu unggah</div>
                                <div class="countdown" data-countdown="<?= strtotime($pesanan['batas_pembayaran']) ?>">--:--</div>
                                <div class="small muted">Batas: <?= e(tglIndo($pesanan['batas_pembayaran'], true)) ?> WIB</div>
                            </div>
                        </div>

                        <div class="pay-box mb-3">
                            <div class="flex-between">
                                <span class="muted">Total yang harus dibayar</span>
                                <span class="price" style="font-size:24px"><?= rupiah($total) ?></span>
                            </div>
                        </div>

                        <div class="grid grid-2" style="gap:16px">
                            <div class="pay-box text-center">
                                <h4 class="mb-2">QRIS Ranaya Outdoor</h4>
                                <div class="qris-img mb-2">
                                    <img src="<?= url(GAMBAR_QRIS) ?>" alt="QRIS Ranaya Outdoor" style="width:100%;height:100%;object-fit:contain">
                                </div>
                                <p class="small muted">Scan kode QRIS di atas melalui aplikasi e-wallet atau mobile banking Anda.</p>
                            </div>
                            <div class="pay-box">
                                <h4 class="mb-2">Transfer Bank Manual</h4>
                                <div class="stack" style="gap:10px">
                                    <?php foreach (INFO_BANK as $bank): ?>
                                        <div style="background:#fff;border:1px solid var(--line);border-radius:10px;padding:12px">
                                            <div class="small muted fw-bold"><?= e($bank['bank']) ?></div>
                                            <div style="font-family:var(--font-head);font-size:18px;font-weight:700;color:var(--primary)"><?= e($bank['nomor']) ?></div>
                                            <div class="small muted">a.n. <?= e($bank['atas_nama']) ?></div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <p class="small muted mt-2">Transfer sesuai nominal tagihan hingga digit terakhir agar verifikasi lebih cepat.</p>
                            </div>
                        </div>
                    </div>

                    <div class="card">
                        <h3 class="mb-2">2. Unggah Bukti Pembayaran</h3>
                        <form method="POST" action="<?= url('proses/pembayaran.php') ?>" enctype="multipart/form-data" id="form-bayar">
                            <?= csrfField() ?>
                            <input type="hidden" name="id_pesanan" value="<?= e($idPesanan) ?>">

                            <div class="form-group">
                                <label>Metode yang digunakan</label>
                                <div class="grid grid-2" style="gap:12px">
                                    <label class="radio-card">
                                        <input type="radio" name="metode" value="QRIS" <?= (!$bayarTerakhir || $bayarTerakhir['metode'] === 'QRIS') ? 'checked' : '' ?>>
                                        <strong>QRIS</strong>
                                        <div class="small muted">Pembayaran via scan QRIS</div>
                                    </label>
                                    <label class="radio-card">
                                        <input type="radio" name="metode" value="transfer_bank" <?= ($bayarTerakhir && $bayarTerakhir['metode'] === 'transfer_bank') ? 'checked' : '' ?>>
                                        <strong>Transfer Bank</strong>
                                        <div class="small muted">Transfer rekening BCA / Mandiri</div>
                                    </label>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Foto / Screenshot Bukti Pembayaran</label>
                                <label class="dropzone" for="bukti_pembayaran">
                                    <input type="file" id="bukti_pembayaran" name="bukti_pembayaran" accept="image/jpeg,image/png,image/webp" required>
                                    <span class="material-symbols-outlined">cloud_upload</span>
                                    <div class="fw-bold mt-1" data-filename>Klik untuk pilih gambar bukti pembayaran</div>
                                    <div class="small muted mt-1">Format JPG, PNG, atau WEBP · maksimal 2 MB</div>
                                </label>
                            </div>

                            <button type="submit" class="btn btn-accent btn-block btn-lg" id="btn-kirim-bukti">
                                <span class="material-symbols-outlined">upload_file</span>Kirim Bukti Pembayaran
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

                <?php if ($riwayatBayar): ?>
                    <div class="card">
                        <h3 class="mb-2">Riwayat Pengajuan Pembayaran</h3>
                        <div class="stack">
                            <?php foreach ($riwayatBayar as $rb): ?>
                                <div style="border:1px solid var(--line);border-radius:12px;padding:16px">
                                    <div class="flex-between mb-1">
                                        <strong><?= e($rb['metode'] === 'transfer_bank' ? 'Transfer Bank' : 'QRIS') ?> · <?= rupiah($rb['nominal']) ?></strong>
                                        <?= badge($rb['status_pembayaran']) ?>
                                    </div>
                                    <div class="small muted">Diunggah: <?= e(tglIndo($rb['dibuat_pada'], true)) ?></div>
                                    <?php if ($rb['catatan_admin']): ?>
                                        <div class="small mt-1"><strong>Catatan Admin:</strong> <?= e($rb['catatan_admin']) ?></div>
                                    <?php endif; ?>
                                    <?php if ($rb['bukti_pembayaran']): ?>
                                        <div class="mt-2">
                                            <a href="<?= url('berkas.php?id=' . urlencode($rb['id_pembayaran'])) ?>" target="_blank" class="btn btn-outline btn-sm">
                                                <span class="material-symbols-outlined">image</span>Lihat Bukti
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <aside class="card sticky-side">
                <h3 class="mb-2">Rincian Pesanan</h3>
                <?php foreach ($detail as $d): ?>
                    <div class="summary-row">
                        <span><?= e($d['nama_barang']) ?> <small class="muted">× <?= (int) $d['jumlah'] ?></small></span>
                        <span><?= rupiah($d['subtotal']) ?></span>
                    </div>
                <?php endforeach; ?>
                <div class="summary-row"><span class="muted">Durasi</span><span><?= (int) $pesanan['durasi_hari'] ?> hari</span></div>
                <div class="summary-row total"><span>Total Tagihan</span><span><?= rupiah($total) ?></span></div>
                <a href="<?= url('penyewa/pesanan.php?id=' . urlencode($idPesanan)) ?>" class="btn btn-outline btn-block mt-3">Lihat Detail Pesanan</a>
            </aside>
        </div>
    </div>
</main>
<?php require __DIR__ . '/../includes/footer.php'; ?>
