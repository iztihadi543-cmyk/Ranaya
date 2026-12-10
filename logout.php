<?php

require_once __DIR__ . '/config/auth.php';

// Logout hanya melalui POST dengan token CSRF
wajibPostCsrf('index.php');

// Menghapus seluruh data session & cookie
hapusSession();

// Session baru untuk pesan perpisahan
session_start();
session_regenerate_id(true);
setFlash('success', 'Anda telah keluar.');

header('Location: ' . url('login.php'));
exit;