# Ringkasan bukti UAS Sistem Basis Data

| No | Item | Status (berhasil/gagal/tidak dikerjakan) | File bukti | Catatan |
|---:|---|---|---|---|
| 0 | Backup dan jumlah awal | berhasil | `00_backup_sebelum.sql`, `00_count_awal.txt` | Backup awal 66.160 byte. Percobaan pertama gagal karena PowerShell membaca `-h127.0.0.1` sebagai host `127`; error asli ada di `00_backup_error_mysql.txt`, lalu backup berhasil dengan opsi `--host`. |
| 1 | Verifikasi tabel dan foreign key | berhasil | `01_show_tables_awal.txt`, `02_fk_awal.txt` | Kondisi awal berisi 12 tabel dan 25 foreign key. Hitungan aktual awal: pengguna 7, kategori 7, barang 15, unit_barang 13; berbeda dari asumsi yang diberikan. |
| 2 | CHECK constraint dan uji gagal | berhasil | `03_check_daftar.txt`, `03_check_gagal.txt` | 10 CHECK aktif. Tidak ditemukan data awal yang melanggar. INSERT uji ditolak dengan `ERROR 3819 (HY000): Check constraint 'chk_detail_pesanan_jumlah_positif' is violated.` Ini kegagalan yang memang diharapkan. |
| 3 | Seeding | berhasil | `04_count_per_tabel.txt`, `04_seed_apply.txt`, `_seed_integrity.txt` | Semua 12 tabel mencapai minimal 15 baris: pengguna 15, kategori 15, barang 15, unit_barang 29, pesanan 33, detail_pesanan 35, alokasi_unit 20, pembayaran 33, pengambilan 15, pengembalian 15, pembatalan 15, refund 15. Tidak ada nilai seed yang melanggar CHECK; 15 sewa selesai memiliki pickup/pengembalian dan 15 pembatalan memiliki refund. Hash password dihasilkan dari PHP dan outputnya tersimpan di `_password_hash_output.txt`. |
| 4 | View | berhasil | `05_show_views.txt`, `05_view_v_ringkasan_pesanan.txt`, `05_view_v_ketersediaan_unit.txt` | Kedua view dibuat dan masing-masing menggabungkan minimal tiga tabel; SELECT LIMIT 5 berhasil. |
| 5 | Trigger audit | berhasil | `06_show_triggers.txt`, `06_bukti_trigger.txt`, `_final_table_list.txt` | Trigger mencatat perubahan `UAS-0016` dari `tersedia` ke `perawatan`. Tabel `log_status_unit` membuat jumlah tabel dasar menjadi 13. |
| 6 | Stored procedure | tidak dikerjakan | — | Opsional; tidak diperlukan setelah CHECK, view, dan trigger berhasil. |
| 7 | Bukti transaction terpisah | tidak dikerjakan | — | Tidak ditambahkan sesuai instruksi; tes aplikasi yang ada tetap dijalankan. |
| 8 | Tes aplikasi | berhasil | `08_uji_sistem.txt`, `08_exit_code.txt` | 17 lulus, 0 gagal; exit code 0. Tidak ada perubahan pada kode aplikasi atau tes. |
| 9 | Dump akhir | berhasil | `../sql_tambahan/ranaya_outdoor_final.sql`, `09_dump_final_info.txt` | Dibuat dengan opsi `--routines --triggers`; trigger, view, CHECK, dan data terbaru terverifikasi di dump. Ukuran 79.453 byte. |

## Catatan kegagalan dan keputusan

- Percobaan backup awal gagal dengan `mysqldump: Got error: 2005: Unknown MySQL server host '127' (11001) when trying to connect`. Tidak ada perubahan database saat itu; percobaan berikutnya memakai opsi `--host=127.0.0.1` dan backup berhasil.
- Percobaan awal membuat hash PHP gagal karena kutip string tidak sampai sebagai literal PHP (`Undefined constant "Penyewa123"`); percobaan kutip awal lainnya gagal pada parser PowerShell sebelum PHP berjalan. Pesan fatal PHP dicatat di `_password_hash_error_awal.txt`; perintah yang dikutip dengan benar kemudian berhasil dan hash aktual dipakai pada data seed.
- Tidak ada data awal yang melanggar aturan CHECK, sehingga constraint ditambahkan tanpa menghapus atau mengubah baris lama.
- INSERT dengan `jumlah=0` sengaja gagal dan pesan MySQL aslinya disimpan sebagai bukti penegakan CHECK.
- Jumlah kategori/pengguna awal lebih besar dari perkiraan, sedangkan unit lebih sedikit. Seeding ditentukan dari hitungan nyata: kategori dan pengguna menjadi 15, barang yang sudah 15 tidak ditambah, dan unit ditambah sampai 29.
- Stored procedure tidak dibuat karena opsional. Tidak ada database atau tabel yang dihapus dan tidak ada kode aplikasi yang diubah.
