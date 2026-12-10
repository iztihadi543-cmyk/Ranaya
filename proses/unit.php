<?php
/*
|--------------------------------------------------------------------------
| Pemrosesan Unit Fisik Peralatan (Admin & Superadmin)
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../includes/inventaris.php';

$admin = wajibPeran('admin', 'superadmin');
wajibPostCsrf('admin/unit.php');

$aksi = (string) ($_POST['aksi'] ?? '');

if ($aksi === 'tambah') {
    $idBarang = trim((string) ($_POST['id_barang'] ?? ''));
    $jumlah = max(1, min(20, (int) ($_POST['jumlah_tambah'] ?? 1)));
    $kodeManual = strtoupper(inputTeks('kode_unit', 15));
    $kondisi = (string) ($_POST['kondisi'] ?? 'baik');
    $status = (string) ($_POST['status_unit'] ?? 'tersedia');
    $catatan = inputTeks('catatan_kondisi', 500);

    if (!in_array($kondisi, ['baik', 'rusak', 'perlu_perawatan'], true)) {
        $kondisi = 'baik';
    }
    if (!in_array($status, ['tersedia', 'perawatan'], true)) {
        $status = 'tersedia';
    }
    if ($kondisi !== 'baik' && $status === 'tersedia') {
        $status = 'perawatan';
    }

    $stB = $pdo->prepare("SELECT id_barang, nama_barang FROM barang WHERE id_barang = ? LIMIT 1");
    $stB->execute([$idBarang]);
    $barang = $stB->fetch();
    if (!$barang) {
        setFlash('error', 'Produk tidak ditemukan.');
        redirect('admin/unit.php');
    }

    try {
        $pdo->beginTransaction();

        if ($jumlah === 1 && $kodeManual !== '') {
            if (!preg_match('/^[A-Z0-9\-]{2,15}$/', $kodeManual)) {
                throw new RuntimeException('Kode unit hanya boleh huruf, angka, dan tanda hubung (2–15 karakter).');
            }
            $cek = $pdo->prepare("SELECT 1 FROM unit_barang WHERE kode_unit = ? LIMIT 1");
            $cek->execute([$kodeManual]);
            if ($cek->fetchColumn()) {
                throw new RuntimeException('Kode unit "' . $kodeManual . '" sudah digunakan.');
            }
            $daftarKode = [$kodeManual];
        } else {
            $daftarKode = [];
            $huruf = strtoupper(preg_replace('/[^A-Za-z]/', '', $barang['nama_barang']));
            $prefix = str_pad(substr($huruf, 0, 3), 3, 'X');
            $stLast = $pdo->prepare("SELECT kode_unit FROM unit_barang WHERE kode_unit LIKE ? ORDER BY kode_unit DESC LIMIT 1");
            $stLast->execute([$prefix . '-%']);
            $akhir = $stLast->fetchColumn();
            $no = $akhir ? ((int) substr($akhir, 4)) + 1 : 1;
            $cek = $pdo->prepare("SELECT 1 FROM unit_barang WHERE kode_unit = ? LIMIT 1");

            for ($i = 0; $i < $jumlah; $i++) {
                do {
                    $k = $prefix . '-' . str_pad((string) $no, 4, '0', STR_PAD_LEFT);
                    $cek->execute([$k]);
                    $no++;
                } while ($cek->fetchColumn());
                $daftarKode[] = $k;
            }
        }

        $ins = $pdo->prepare("INSERT INTO unit_barang
            (id_unit, id_barang, kode_unit, kondisi, status_unit, catatan_kondisi, dibuat_oleh, diperbarui_oleh)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($daftarKode as $k) {
            $ins->execute([
                buatId(),
                $idBarang,
                $k,
                $kondisi,
                $status,
                $catatan !== '' ? $catatan : null,
                $admin['id_pengguna'],
                $admin['id_pengguna'],
            ]);
        }

        $pdo->commit();
        setFlash('success', count($daftarKode) . ' unit fisik untuk "' . $barang['nama_barang'] . '" berhasil ditambahkan (' . implode(', ', $daftarKode) . ').');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Gagal menambah unit fisik.');
    }

    redirect('admin/unit.php?barang=' . urlencode($idBarang));
}

if ($aksi === 'ubah') {
    $idUnit = trim((string) ($_POST['id_unit'] ?? ''));
    $kodeUnit = strtoupper(inputTeks('kode_unit', 15));
    $kondisi = (string) ($_POST['kondisi'] ?? 'baik');
    $status = (string) ($_POST['status_unit'] ?? 'tersedia');
    $catatan = inputTeks('catatan_kondisi', 500);

    if (!preg_match('/^[A-Z0-9\-]{2,15}$/', $kodeUnit)) {
        setFlash('error', 'Kode unit harus 2–15 karakter (huruf kapital, angka, tanda hubung).');
        redirect('admin/unit.php?edit=' . urlencode($idUnit));
    }
    if (!in_array($kondisi, ['baik', 'rusak', 'perlu_perawatan'], true)
        || !in_array($status, ['tersedia', 'disewa', 'perawatan', 'nonaktif'], true)) {
        setFlash('error', 'Pilihan kondisi atau status unit tidak valid.');
        redirect('admin/unit.php?edit=' . urlencode($idUnit));
    }

    // Aturan bisnis: unit rusak / perlu perawatan tidak boleh berstatus tersedia
    if ($kondisi !== 'baik' && $status === 'tersedia') {
        $status = 'perawatan';
    }

    try {
        $pdo->beginTransaction();

        $stU = $pdo->prepare("SELECT * FROM unit_barang WHERE id_unit = ? FOR UPDATE");
        $stU->execute([$idUnit]);
        $lama = $stU->fetch();
        if (!$lama) {
            throw new RuntimeException('Unit tidak ditemukan.');
        }

        $cekKode = $pdo->prepare("SELECT 1 FROM unit_barang WHERE kode_unit = ? AND id_unit <> ? LIMIT 1");
        $cekKode->execute([$kodeUnit, $idUnit]);
        if ($cekKode->fetchColumn()) {
            throw new RuntimeException('Kode unit "' . $kodeUnit . '" sudah dipakai unit lain.');
        }

        // Cek apakah unit sedang dialokasikan aktif atau ditahan
        $stAlok = $pdo->prepare("SELECT status_alokasi FROM alokasi_unit WHERE id_unit = ? AND status_alokasi IN ('aktif','ditahan') LIMIT 1");
        $stAlok->execute([$idUnit]);
        $alokStatus = $stAlok->fetchColumn();

        if ($alokStatus === 'aktif' && $status !== 'disewa') {
            throw new RuntimeException('Unit sedang aktif disewa oleh pelanggan. Proses melalui menu Pengembalian.');
        }
        if ($alokStatus && in_array($status, ['perawatan', 'nonaktif'], true)) {
            throw new RuntimeException('Unit sedang dialokasikan pada pesanan berjalan (' . $alokStatus . ').');
        }

        $pdo->prepare("UPDATE unit_barang
                       SET kode_unit = ?, kondisi = ?, status_unit = ?, catatan_kondisi = ?, diperbarui_oleh = ?
                       WHERE id_unit = ?")
            ->execute([$kodeUnit, $kondisi, $status, $catatan !== '' ? $catatan : null, $admin['id_pengguna'], $idUnit]);

        $pdo->commit();
        setFlash('success', 'Data unit ' . $kodeUnit . ' berhasil diperbarui.');
        redirect('admin/unit.php');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        setFlash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Gagal memperbarui unit.');
        redirect('admin/unit.php?edit=' . urlencode($idUnit));
    }
}

redirect('admin/unit.php');
