<?php $judul = 'Akses Ditolak'; require __DIR__ . '/header.php'; ?>
<main class="error-page">
    <div>
        <span class="material-symbols-outlined" style="font-size:64px;color:var(--accent)">lock</span>
        <h1 class="mt-2">Akses Ditolak</h1>
        <p class="muted mt-1">Anda tidak memiliki izin untuk membuka halaman ini.</p>
        <a href="<?= url('index.php') ?>" class="btn btn-primary mt-3">Kembali ke Beranda</a>
    </div>
</main>
<?php require __DIR__ . '/footer.php'; ?>
