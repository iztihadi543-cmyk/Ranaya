<?php
/*
|--------------------------------------------------------------------------
| Pemrosesan Profil & Ganti Password (Penyewa, Admin, Superadmin)
|--------------------------------------------------------------------------
*/

require_once __DIR__ . '/../config/auth.php';

$pengguna = wajibLogin();
$tujuan = $pengguna['peran'] === 'penyewa' ? 'penyewa/profil.php' : 'admin/profil.php';
wajibPostCsrf($tujuan);

$aksi = (string) ($_POST['aksi'] ?? '');

if ($aksi === 'profil') {
    $nama = inputTeks('nama', 50);
    $email = trim((string) ($_POST['email'] ?? ''));
    $telepon = trim((string) ($_POST['no_telepon'] ?? ''));

    if ($nama === '' || mb_strlen($nama) > 50) {
        setFlash('error', 'Nama wajib diisi dan maksimal 50 karakter.');
        redirect($tujuan);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 80) {
        setFlash('error', 'Format email tidak valid.');
        redirect($tujuan);
    }
    if (!preg_match('/^\+?[0-9]{10,19}$/', $telepon)) {
        setFlash('error', 'Nomor telepon harus berisi 10-20 digit (boleh diawali +).');
        redirect($tujuan);
    }

    try {
        $cekEmail = $pdo->prepare("SELECT 1 FROM pengguna WHERE email = ? AND id_pengguna <> ? LIMIT 1");
        $cekEmail->execute([$email, $pengguna['id_pengguna']]);
        if ($cekEmail->fetchColumn()) {
            setFlash('error', 'Email sudah digunakan oleh akun lain.');
            redirect($tujuan);
        }

        $cekTelp = $pdo->prepare("SELECT 1 FROM pengguna WHERE no_telepon = ? AND id_pengguna <> ? LIMIT 1");
        $cekTelp->execute([$telepon, $pengguna['id_pengguna']]);
        if ($cekTelp->fetchColumn()) {
            setFlash('error', 'Nomor telepon sudah digunakan oleh akun lain.');
            redirect($tujuan);
        }

        $pdo->prepare("UPDATE pengguna SET nama = ?, email = ?, no_telepon = ? WHERE id_pengguna = ?")
            ->execute([$nama, $email, $telepon, $pengguna['id_pengguna']]);

        $_SESSION['pengguna']['nama'] = $nama;
        $_SESSION['pengguna']['email'] = $email;
        $_SESSION['pengguna']['no_telepon'] = $telepon;

        setFlash('success', 'Data profil berhasil diperbarui.');
    } catch (PDOException $e) {
        error_log($e->getMessage());
        setFlash('error', 'Gagal memperbarui profil.');
    }

    redirect($tujuan);
}

if ($aksi === 'password') {
    $lama = (string) ($_POST['password_lama'] ?? '');
    $baru = (string) ($_POST['password_baru'] ?? '');
    $konf = (string) ($_POST['konfirmasi_password'] ?? '');

    if ($lama === '' || strlen($baru) < 8 || strlen($baru) > 72) {
        setFlash('error', 'Password baru harus berisi 8–72 karakter.');
        redirect($tujuan);
    }
    if ($baru !== $konf) {
        setFlash('error', 'Konfirmasi password baru tidak sesuai.');
        redirect($tujuan);
    }

    try {
        $st = $pdo->prepare("SELECT password FROM pengguna WHERE id_pengguna = ? LIMIT 1");
        $st->execute([$pengguna['id_pengguna']]);
        $hash = $st->fetchColumn();

        if (!$hash || !password_verify($lama, $hash)) {
            setFlash('error', 'Password saat ini tidak sesuai.');
            redirect($tujuan);
        }

        $pdo->prepare("UPDATE pengguna SET password = ? WHERE id_pengguna = ?")
            ->execute([password_hash($baru, PASSWORD_DEFAULT), $pengguna['id_pengguna']]);

        session_regenerate_id(true);
        setFlash('success', 'Password berhasil diperbarui.');
    } catch (PDOException $e) {
        error_log($e->getMessage());
        setFlash('error', 'Gagal memperbarui password.');
    }

    redirect($tujuan);
}

redirect($tujuan);
