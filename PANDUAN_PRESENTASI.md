# Panduan Presentasi & Peta Source Code — Ranaya Outdoor

Dokumen ini memetakan **4 poin utama pengujian** ke file-file inti proyek. Komentar penjelasan di dalam source code ditulis secara natural agar tetap rapi saat dibaca maupun ditunjukkan ke penguji, dengan penandaan eksplisit (`CREATE`, `READ`, `UPDATE`, `SOFT DELETE`) khusus pada modul CRUD Kategori (`admin/kategori.php` & `proses/kategori.php`).

---

## Struktur Folder Proyek

```text
ranaya-outdoor/
├── config/         # Koneksi PDO (database.php), aturan bisnis (app.php), session & RBAC (auth.php)
├── includes/       # Logika stok dinamis & alokasi (inventaris.php), helper keamanan (fungsi.php), UI (komponen.php)
├── admin/          # Halaman tampilan + query READ untuk Admin & Superadmin
├── penyewa/        # Halaman tampilan + query READ untuk Penyewa & publik
├── proses/         # Back-end pemroses POST (CREATE, UPDATE, SOFT DELETE, & Transaksi) — tanpa HTML
├── berkas.php      # Endpoint penyaji gambar bukti pembayaran terproteksi
├── assets/         # CSS, JavaScript ringan (app.js), gambar statis
├── uploads/        # Berkas gambar produk & bukti bayar yang diunggah aplikasi
├── setup/          # Skrip CLI pembuatan akun superadmin & data awal
├── tests/          # Skrip pengujian integrasi end-to-end terhadap MySQL
├── arsip/          # Mockup desain & foto mentah (diarsipkan, tidak dipakai runtime)
├── index.php       # Beranda publik
├── login.php       # Halaman login (+ register.php, logout.php)
└── PANDUAN_PRESENTASI.md
```

---

## Peta 4 Poin Pengujian → File yang Ditunjukkan

### Poin 1 — Konsep Basis Data Lanjutan
- `includes/inventaris.php`: stok dinamis berbasis unit fisik (`unit_barang` dikurangi `alokasi_unit` pada irisan tanggal), penguncian baris (`FOR UPDATE`), pencegahan *deadlock* (`ORDER BY d.id_barang`), dan *lazy expiration* 15 menit (`prosesKedaluwarsa()`).
- `proses/verifikasi.php`: transaksi ACID (`beginTransaction()`, `commit()`, `rollBack()`) yang mengubah 3 tabel sekaligus (`alokasi_unit`, `pembayaran`, `pesanan`).
- `includes/fungsi.php`: `buatId()` menghasilkan primary key acak 32 karakter hex (bukan auto-increment).

### Poin 2 — Koneksi & CRUD *(diberi komentar lengkap)*
- **Koneksi PDO**: `config/database.php` (`ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES => false`, zona waktu `+07:00`).
- **CRUD Kategori (paling simpel, cukup buka 2 file ini):**
  - `admin/kategori.php` — **READ** (daftar kategori + filter `?q=` + ambil 1 data `?edit=`) dan form Front-end untuk Tambah, Ubah, dan Nonaktifkan.
  - `proses/kategori.php` — **CREATE** (`aksi = 'tambah'`), **UPDATE** (`aksi = 'ubah'`), dan **SOFT DELETE** (`aksi = 'status'` → `aktif`/`nonaktif`, menjaga Foreign Key).

### Poin 3 — Alur Data (Back-end ke Front-end & Sebaliknya)
- **Alur Sederhana (PRG + SSR)**: `admin/kategori.php` ↔ `proses/kategori.php` (Form `POST` + CSRF → validasi & simpan DB → `setFlash()` → `redirect()` → `GET` render array PHP ke HTML + `e()` anti-XSS).
- **Alur Lintas Peran**: `berkas.php` (bukti bayar privat) → `admin/pembayaran.php` → `proses/verifikasi.php` → `penyewa/katalog.php` + `includes/komponen.php` (stok otomatis berkurang).
- **Keamanan & Sesi**: `config/auth.php` (`wajibLogin`, `wajibPeran`) & `includes/fungsi.php` (`e`, `setFlash`/`tampilFlash`, `csrfField`/`wajibPostCsrf`).

### Poin 4 — Eksekusi Query
- **`$pdo->prepare()` + `$stmt->execute()`**: metode utama untuk semua query berparameter, baik positional (`?`) di `proses/kategori.php` maupun named (`:q1`, `:q2`) di `admin/kategori.php` dan `penyewa/katalog.php`.
- **`$pdo->query()`**: untuk `SELECT` statis tanpa input user (misal `penyewa/katalog.php`, `admin/dashboard.php`).
- **`$pdo->exec()`**: untuk perintah statis tanpa result set (`config/database.php` & `prosesKedaluwarsa()` di `includes/inventaris.php`).
- **Query Lanjutan**: Dynamic `WHERE` + Whitelist `ORDER BY` (`penyewa/katalog.php`), Correlated Subquery `EXISTS`/`NOT EXISTS` (`includes/inventaris.php`), Multi-table `JOIN` & `UNION ALL` (`admin/dashboard.php`).

---

## Cek Cepat Sebelum Presentasi
```powershell
# Cek sintaks seluruh file PHP
Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }

# Jalankan uji integrasi database
php tests/uji_sistem.php
```
