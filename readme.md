# RANAYA OUTDOOR

**Sistem Manajemen Penyewaan Perlengkapan Outdoor (PHP Native & MySQL)**

## 1. Deskripsi Sistem

Ranaya Outdoor adalah aplikasi web penyewaan perlengkapan outdoor & camping untuk satu usaha rental (single-business rental management system). Sistem ini menghubungkan pelanggan (penyewa) dan pengelola (admin & superadmin) dalam alur terpadu mulai dari penelusuran katalog, pemesanan, pembayaran manual, verifikasi admin, serah terima pengambilan, pengembalian & perhitungan denda, hingga pembatalan dan refund.

## 2. Peran Pengguna

| Peran | Hak Akses Utama |
|---|---|
| **Penyewa** | Mendaftar akun, melihat katalog & ketersediaan tanggal, mengelola keranjang, checkout, mengunggah bukti bayar (QRIS/transfer bank), memantau pesanan, mengajukan pembatalan, mengelola profil. |
| **Admin** | Dashboard operasional, kelola kategori, produk, dan unit fisik, mengelola status pesanan, verifikasi pembayaran manual + alokasi unit, mencatat pengambilan & verifikasi identitas fisik, mencatat pengembalian & denda, memproses pembatalan & refund. |
| **Superadmin** | Seluruh hak akses Admin ditambah ringkasan operasional/keuangan dan manajemen akun pengguna (membuat akun Admin/Superadmin, mengubah peran, mengaktifkan/menonaktifkan akun). |

## 3. Struktur Proyek

```text
ranaya-outdoor/
├── admin/                  # Panel operasional Admin & Superadmin
│   ├── dashboard.php       # Ringkasan inventaris, operasional, & superadmin
│   ├── kategori.php        # CRUD kategori peralatan
│   ├── barang.php          # CRUD produk + upload foto
│   ├── unit.php            # Manajemen unit fisik & riwayat kondisi
│   ├── pesanan.php         # Daftar & detail pesanan + tukar unit
│   ├── pembayaran.php      # Antrean verifikasi pembayaran manual
│   ├── pengambilan.php     # Checklist handover & verifikasi KTP fisik
│   ├── pengembalian.php    # Inspeksi pengembalian & perhitungan denda
│   ├── pembatalan.php      # Persetujuan pembatalan pesanan
│   ├── refund.php          # Manajemen pengembalian dana (refund)
│   ├── pengguna.php        # Manajemen akun & peran (khusus Superadmin)
│   └── profil.php          # Profil & ubah password admin
├── penyewa/                # Area publik & halaman khusus Penyewa
│   ├── katalog.php         # Pencarian, filter kategori, cek stok tanggal
│   ├── detail_barang.php   # Detail produk, kondisi unit, form booking
│   ├── keranjang.php       # Keranjang sewa berbasis PHP Session
│   ├── checkout.php        # Ringkasan checkout sebelum buat pesanan
│   ├── pembayaran.php      # Info QRIS/Transfer + unggah bukti bayar
│   ├── pesanan.php         # Riwayat, detail, & pembatalan pesanan
│   ├── dashboard.php       # Dashboard penyewa + notifikasi
│   └── profil.php          # Profil & ubah password penyewa
├── proses/                 # Pemroses form POST (terproteksi CSRF & peran)
├── config/                 # Konfigurasi aplikasi, PDO, autentikasi
├── includes/               # Helper umum, logika inventaris, layout
├── assets/                 # CSS, JS, gambar hero & QRIS
├── uploads/                # Berkas gambar produk & bukti bayar (terproteksi)
├── setup/                  # Skrip CLI untuk membuat superadmin & seed awal
├── tests/                  # Skrip uji alur sistem (CLI)
├── berkas.php              # Endpoint terotorisasi untuk melihat bukti bayar
├── index.php               # Beranda publik Ranaya Outdoor
├── login.php               # Halaman masuk
├── register.php            # Halaman pendaftaran penyewa
└── logout.php              # Keluar (POST + CSRF)
```

## 4. Instalasi & Konfigurasi di Laragon

1. Letakkan proyek di `C:\laragon\www\ranaya-outdoor`.
2. Jalankan Laragon (**Start All**) agar Apache dan MySQL 8.0 aktif.
3. Pastikan database `ranaya_outdoor` sudah dibuat dan 12 tabelnya ter-import.
4. Periksa koneksi database di `config/database.php`:
   - Host: `127.0.0.1`, Port: `3306`, Database: `ranaya_outdoor`, Username: `root`, Password: `""`.
5. Sesuaikan informasi rekening bank, path gambar QRIS (`GAMBAR_QRIS`), alamat basecamp, dan konstanta aturan bisnis di `config/app.php`.
6. Untuk membuat akun Superadmin, Admin, dan data katalog awal via terminal:
   ```bash
   php setup/seed_awal.php
   ```
   Atau untuk membuat superadmin baru secara terpisah:
   ```bash
   php setup/buat_superadmin.php "Nama Superadmin" email@domain.com 08123456789 PasswordKuat123
   ```

### Akun Awal (dari `setup/seed_awal.php`)

- **Superadmin**: `superadmin@ranaya.id` / `RanayaSuper123`
- **Admin**: `admin@ranaya.id` / `RanayaAdmin123`

> Segera ubah password akun bawaan melalui menu **Profil Saya** setelah login di lingkungan produksi.

## 5. Aturan Bisnis Utama

- **Durasi sewa**: dihitung dari selisih tanggal mulai dan tanggal selesai (contoh: 10–13 = 3 hari).
- **Batas pembayaran**: 15 menit sejak pesanan dibuat (`BATAS_BAYAR_MENIT`). Pesanan yang lewat batas otomatis berstatus `kedaluwarsa`.
- **Metode pembayaran**: hanya `QRIS` dan `transfer_bank`, diverifikasi manual oleh admin.
- **Alokasi unit fisik**: ketersediaan dihitung per unit fisik (`unit_barang`) dan ditahan (`alokasi_unit`) hanya setelah pembayaran disetujui admin menggunakan transaksi database dan penguncian baris (`FOR UPDATE`).
- **Denda keterlambatan**: Rp10.000 per unit fisik per jam (`TARIF_DENDA_PER_JAM`) setelah batas jam kembali (`JAM_BATAS_KEMBALI = 21:00`), dengan pembulatan ke atas untuk keterlambatan sebagian jam.
- **Kondisi unit kembali**: unit yang dikembalikan dalam kondisi `rusak` atau `perlu_perawatan` otomatis berstatus `perawatan` dan tidak ditawarkan kepada penyewa.
- **Pembatalan & Refund**: pesanan berbayar yang dibatalkan sebelum pengambilan dikenakan potongan refund 20% (`PERSEN_POTONGAN_REFUND`).

## 6. Menjalankan Pengujian

1. Cek sintaks seluruh file PHP:
   ```powershell
   Get-ChildItem -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }
   ```
2. Jalankan pengujian integrasi alur bisnis terhadap database MySQL (via CLI):
   ```bash
   php tests/uji_sistem.php
   ```
