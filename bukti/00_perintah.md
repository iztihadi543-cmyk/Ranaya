# Log perintah

Waktu lokal komputer: 2026-12-15, WIB (UTC+07). Perintah SQL lengkap yang dijalankan dari file ada di `../sql_tambahan/`; keluaran mentah CLI disimpan di file bukti terkait. Waktu inspeksi pertama hanya diketahui sekitar menitnya; waktu berikutnya berasal dari cap waktu PowerShell saat perintah dijalankan.

| Waktu | Perintah yang dijalankan | Hasil / keluaran |
|---|---|---|
| sekitar 16:39 | PowerShell: `Get-Command mysql,mysqldump,php`; daftar isi repo; `git status --short`; baca awal `tests\uji_sistem.php` | Ditemukan MySQL 8.0.30 dan PHP Laragon; tidak mengubah kode. |
| 16:39:38 | `mysqldump -h127.0.0.1 -P3306 -uroot ranaya_outdoor > bukti/00_backup_sebelum.sql` | Gagal, exit 2: PowerShell meneruskan host sebagai `127`. Pesan MySQL tersimpan di `00_backup_error_mysql.txt`; keluaran shell lengkap di `00_backup_error.txt`. |
| 16:39:41 | Baca `bukti\00_backup_error.txt`; periksa ukuran file backup | Pemeriksaan setelah percobaan gagal. |
| 16:39:57 | `mysqldump --host=127.0.0.1 --port=3306 --user=root ranaya_outdoor > bukti/00_backup_sebelum.sql` | Berhasil, exit 0; backup 66.160 byte. |
| 16:40:06 | MySQL `SHOW TABLES`; hitung dan daftar `information_schema.KEY_COLUMN_USAGE`; ambil metadata kolom dari `information_schema.COLUMNS` | Berhasil. Keluaran: `01_show_tables_awal.txt`, `02_fk_awal.txt`, `_schema_columns.txt`. |
| 16:40:19 | MySQL `SELECT ... UNION ALL` hitungan awal 12 tabel; hitung pelanggaran 10 aturan CHECK; `mysqldump --no-data --skip-comments ranaya_outdoor` | Berhasil. Keluaran: `00_count_awal.txt`, `_check_pelanggaran_awal.txt`, `_schema_initial.sql`. |
| 16:40:33 | MySQL query relasi transaksi, alokasi, pembayaran, dan pengguna; percobaan membentuk perintah PHP hash gagal di parser PowerShell sebelum PHP berjalan | Query MySQL berhasil ke `_existing_relationships.txt`. Percobaan PHP tidak mengubah database. |
| 16:41:17 | `php -r "echo password_hash(\"Penyewa123\", PASSWORD_DEFAULT);"`; query daftar kategori, barang, dan unit | Query katalog berhasil ke `_existing_catalog_inventory.txt`. PHP keluar 255 karena string diteruskan tanpa kutip PHP; pesan aktual PHP dicatat di `_password_hash_error_awal.txt`. |
| 16:41:22 | Baca keluaran percobaan hash; `php -v` | PHP 8.5.12 terdeteksi. |
| 16:41:36 | Percobaan kedua `php -r` untuk hash | Gagal dengan pesan PHP yang sama; tidak ada perubahan database. |
| 16:41:43 | `php -r "echo password_hash('Penyewa123', PASSWORD_DEFAULT);"` dijalankan melalui `cmd.exe` agar kutip literal diteruskan | Berhasil, hash aktual disimpan di `_password_hash_output.txt`. |
| 16:42:46 | `mysql ... ranaya_outdoor < sql_tambahan/03_check_constraints.sql` | Berhasil; menerapkan 10 CHECK constraint. Keluaran `03_check_constraints_apply.txt`. |
| 16:42:54 | `mysql ... < sql_tambahan/03_check_negative_test.sql`; MySQL query `information_schema.TABLE_CONSTRAINTS` | INSERT uji gagal sesuai harapan dengan `ERROR 3819`; keluaran mentah `03_check_gagal.txt`. Daftar constraint di `03_check_daftar.txt`. |
| 16:43:05 | `mysql ... ranaya_outdoor < sql_tambahan/04_seed.sql` | Berhasil, exit 0. Keluaran `04_seed_apply.txt`. |
| 16:43:18 | MySQL hitung semua 12 tabel dengan `UNION ALL`; `mysql ... < sql_tambahan/05_view.sql` | Berhasil. Hitungan `04_count_per_tabel.txt`; keluaran pembuatan view `05_view_apply.txt`. |
| 16:43:32 | `SELECT * FROM v_ringkasan_pesanan ... LIMIT 5`; `SELECT * FROM v_ketersediaan_unit ... LIMIT 5`; `SHOW FULL TABLES WHERE Table_type='VIEW'`; audit relasi transaksi dan nilai CHECK | Semua berhasil; keluaran masing-masing `05_view_v_ringkasan_pesanan.txt`, `05_view_v_ketersediaan_unit.txt`, `05_show_views.txt`, `_seed_integrity.txt`. |
| 16:43:44 | `mysql ... ranaya_outdoor < sql_tambahan/06_trigger.sql` | Berhasil; membuat tabel log dan trigger. Keluaran `06_trigger_apply.txt`. |
| 16:43:52 | MySQL `SHOW TRIGGERS`; `UPDATE unit_barang ... WHERE kode_unit='UAS-0016'` lalu `SELECT` log; `SHOW FULL TABLES WHERE Table_type='BASE TABLE'` | Berhasil. Bukti trigger di `06_show_triggers.txt` dan `06_bukti_trigger.txt`; daftar 13 tabel dasar di `_final_table_list.txt`. |
| 16:44:06 | `php tests/uji_sistem.php > bukti/08_uji_sistem.txt 2>&1` | Exit 0; 17 lulus, 0 gagal. Exit code disimpan di `08_exit_code.txt`. |
| 16:44:15 | `mysqldump --host=127.0.0.1 --port=3306 --user=root --routines --triggers ranaya_outdoor > sql_tambahan/ranaya_outdoor_final.sql` | Berhasil, exit 0. Ukuran dan waktu dicatat di `09_dump_final_info.txt`. |
| 16:44:42 | PowerShell pencarian DDL CHECK, view, dan tabel log di dump; `git status --short`; MySQL hitung total tabel dasar, FK, dan CHECK | Berhasil. Metrik akhir di `_final_summary_metrics.txt`; perubahan app tidak dibuat. |
| 16:44:51 | PowerShell cari `TRIGGER` dan `trg_unit_barang_audit_status` di dump akhir | DDL trigger ditemukan di dump. |
| 16:46:38 | Simpan teks query verifikasi yang sebelumnya dijalankan langsung via `mysql --execute` ke file SQL untuk dokumentasi | File `00_verifikasi_awal.sql`, `04_verifikasi_lanjutan.sql`, dan `06_bukti_trigger.sql` dibuat; tidak dijalankan ulang. Output bukti tetap berasal dari eksekusi MySQL pada waktu yang tercantum di atas. |
| 16:46:56 | `mysql ... < sql_tambahan/00_verifikasi_awal.sql`; `mysql ... < sql_tambahan/04_verifikasi_lanjutan.sql` | Kedua skrip hanya-baca berhasil, exit 0. Output validasi saat ini di `_verifikasi_awal_sql.txt` dan `_verifikasi_lanjutan_sql.txt`; tidak mengubah data. |

## SQL yang dieksekusi

- `sql_tambahan/03_check_constraints.sql` — menambahkan 10 CHECK.
- `sql_tambahan/03_check_negative_test.sql` — satu INSERT yang sengaja melanggar CHECK.
- `sql_tambahan/04_seed.sql` — data penyewa, kategori, unit, transaksi, pengambilan/pengembalian, pembatalan, dan refund.
- `sql_tambahan/05_view.sql` — dua view.
- `sql_tambahan/06_trigger.sql` — tabel audit dan trigger.
- `sql_tambahan/00_verifikasi_awal.sql`, `04_verifikasi_lanjutan.sql`, dan `06_bukti_trigger.sql` — salinan query diagnostik/bukti untuk dokumentasi; tidak dijalankan ulang.
- `sql_tambahan/ranaya_outdoor_final.sql` — dump akhir hasil mysqldump, bukan dijalankan sebagai skrip.
