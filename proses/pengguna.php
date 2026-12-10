<?php
/*
|--------------------------------------------------------------------------
| Pemrosesan Manajemen Pengguna (Khusus Superadmin)
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/auth.php';

$superadmin = wajibPeran('superadmin');
wajibPostCsrf('admin/pengguna.php');

$aksi = (string) ($_POST['aksi'] ?? '');

if ($aksi === 'tambah') {
    $nama = inputTeks('nama', 50);
    $email = trim((string) ($_POST['email'] ?? ''));
    $telepon = trim((string) ($_POST['no_telepon'] ?? ''));
    $peran = (string) ($_POST['peran'] ?? 'admin');
    $password = (string) ($_POST['password'] ?? '');
    $konf = (string) ($_POST['konfirmasi_password'] ?? '');

    if ($nama === '' || mb_strlen($nama) > 50) {
        setFlash('error', 'Nama wajib diisi (maksimal 50 karakter).');
        redirect('admin/pengguna.php');
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 80) {
        setFlash('error', 'Format email tidak valid.');
        redirect('admin/pengguna.php');
    }
    if (!preg_match('/^\+?[0-9]{10,19}$/', $telepon)) {
        setFlash('error', 'Nomor telepon harus berisi 10–20 digit.');
        redirect('admin/pengguna.php');
    }
    if (!in_array($peran, ['admin', 'superadmin'], true)) {
        setFlash('error', 'Peran harus Admin atau Superadmin.');
        redirect('admin/pengguna.php');
    }
    if (strlen($password) < 8 || strlen($password) > 72 || $password !== $konf) {
        setFlash('error', 'Password harus 8–72 karakter dan sesuai dengan konfirmasi.');
        redirect('admin/pengguna.php');
    }

    try {
        $cek = $pdo->prepare("SELECT 1 FROM pengguna WHERE email = ? OR no_telepon = ? LIMIT 1");
        $cek->execute([$email, $telepon]);
        if ($cek->fetchColumn()) {
            setFlash('error', 'Email atau nomor telepon sudah terdaftar.');
            redirect('admin/pengguna.php');
        }

        $pdo->prepare("INSERT INTO pengguna (id_pengguna, nama, email, no_telepon, password, peran, status_akun)
                       VALUES (?, ?, ?, ?, ?, ?, 'aktif')")
            ->execute([buatId(), $nama, $email, $telepon, password_hash($password, PASSWORD_DEFAULT), $peran]);

        setFlash('success', 'Akun ' . labelStatus($peran) . ' "' . $nama . '" berhasil dibuat.');
    } catch (PDOException $e) {
        error_log($e->getMessage());
        setFlash('error', 'Gagal membuat akun pengguna.');
    }
    redirect('admin/pengguna.php');
}

if ($aksi === 'ubah') {
    $id = trim((string) ($_POST['id_pengguna'] ?? ''));
    $nama = inputTeks('nama', 50);
    $email = trim((string) ($_POST['email'] ?? ''));
    $telepon = trim((string) ($_POST['no_telepon'] ?? ''));
    $peran = (string) ($_POST['peran'] ?? '');
    $passBaru = (string) ($_POST['password_baru'] ?? '');

    if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 80 || !preg_match('/^\+?[0-9]{10,19}$/', $telepon)) {
        setFlash('error', 'Data nama, email, atau nomor telepon tidak valid.');
        redirect('admin/pengguna.php?edit=' . urlencode($id));
    }
    if (!in_array($peran, ['penyewa', 'admin', 'superadmin'], true)) {
        setFlash('error', 'Peran tidak valid.');
        redirect('admin/pengguna.php?edit=' . urlencode($id));
    }
    if ($id === $superadmin['id_pengguna'] && $peran !== 'superadmin') {
        setFlash('error', 'Anda tidak dapat menurunkan peran akun Anda sendiri.');
        redirect('admin/pengguna.php?edit=' . urlencode($id));
    }
    if ($passBaru !== '' && (strlen($passBaru) < 8 || strlen($passBaru) > 72)) {
        setFlash('error', 'Password baru harus berisi 8–72 karakter.');
        redirect('admin/pengguna.php?edit=' . urlencode($id));
    }

    try {
        $stLama = $pdo->prepare("SELECT peran, status_akun FROM pengguna WHERE id_pengguna = ? LIMIT 1");
        $stLama->execute([$id]);
        $lama = $stLama->fetch();
        if (!$lama) {
            setFlash('error', 'Akun tidak ditemukan.');
            redirect('admin/pengguna.php');
        }

        if ($lama['peran'] === 'superadmin' && $peran !== 'superadmin') {
            $jmlSuper = (int) $pdo->query("SELECT COUNT(*) FROM pengguna WHERE peran = 'superadmin' AND status_akun = 'aktif'")->fetchColumn();
            if ($jmlSuper <= 1) {
                setFlash('error', 'Harus ada minimal satu akun Superadmin aktif.');
                redirect('admin/pengguna.php?edit=' . urlencode($id));
            }
        }

        $cek = $pdo->prepare("SELECT 1 FROM pengguna WHERE (email = ? OR no_telepon = ?) AND id_pengguna <> ? LIMIT 1");
        $cek->execute([$email, $telepon, $id]);
        if ($cek->fetchColumn()) {
            setFlash('error', 'Email atau nomor telepon sudah dipakai akun lain.');
            redirect('admin/pengguna.php?edit=' . urlencode($id));
        }

        if ($passBaru !== '') {
            $pdo->prepare("UPDATE pengguna SET nama = ?, email = ?, no_telepon = ?, peran = ?, password = ? WHERE id_pengguna = ?")
                ->execute([$nama, $email, $telepon, $peran, password_hash($passBaru, PASSWORD_DEFAULT), $id]);
        } else {
            $pdo->prepare("UPDATE pengguna SET nama = ?, email = ?, no_telepon = ?, peran = ? WHERE id_pengguna = ?")
                ->execute([$nama, $email, $telepon, $peran, $id]);
        }

        setFlash('success', 'Data akun "' . $nama . '" berhasil diperbarui.');
    } catch (PDOException $e) {
        error_log($e->getMessage());
        setFlash('error', 'Gagal memperbarui akun.');
    }
    redirect('admin/pengguna.php');
}

if ($aksi === 'status') {
    $id = trim((string) ($_POST['id_pengguna'] ?? ''));
    if ($id === $superadmin['id_pengguna']) {
        setFlash('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        redirect('admin/pengguna.php');
    }

    try {
        $st = $pdo->prepare("SELECT nama, peran, status_akun FROM pengguna WHERE id_pengguna = ? LIMIT 1");
        $st->execute([$id]);
        $target = $st->fetch();
        if (!$target) {
            setFlash('error', 'Pengguna tidak ditemukan.');
            redirect('admin/pengguna.php');
        }

        $baru = $target['status_akun'] === 'aktif' ? 'nonaktif' : 'aktif';
        if ($target['peran'] === 'superadmin' && $baru === 'nonaktif') {
            $jmlSuper = (int) $pdo->query("SELECT COUNT(*) FROM pengguna WHERE peran = 'superadmin' AND status_akun = 'aktif'")->fetchColumn();
            if ($jmlSuper <= 1) {
                setFlash('error', 'Tidak dapat menonaktifkan Superadmin aktif terakhir.');
                redirect('admin/pengguna.php');
            }
        }

        $pdo->prepare("UPDATE pengguna SET status_akun = ? WHERE id_pengguna = ?")
            ->execute([$baru, $id]);

        setFlash('success', 'Status akun "' . $target['nama'] . '" diubah menjadi ' . $baru . '.');
    } catch (PDOException $e) {
        error_log($e->getMessage());
        setFlash('error', 'Gagal mengubah status akun.');
    }
    redirect('admin/pengguna.php');
}

redirect('admin/pengguna.php');
