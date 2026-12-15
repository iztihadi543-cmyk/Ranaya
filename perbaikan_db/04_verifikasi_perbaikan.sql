-- 04_verifikasi_perbaikan.sql (hanya membaca)
SELECT 'jumlah baris per tabel' AS pemeriksaan;
SELECT 'pengguna' AS tabel, COUNT(*) AS jumlah FROM pengguna UNION ALL
SELECT 'kategori', COUNT(*) FROM kategori UNION ALL
SELECT 'barang', COUNT(*) FROM barang UNION ALL
SELECT 'unit_barang', COUNT(*) FROM unit_barang UNION ALL
SELECT 'pesanan', COUNT(*) FROM pesanan UNION ALL
SELECT 'detail_pesanan', COUNT(*) FROM detail_pesanan UNION ALL
SELECT 'alokasi_unit', COUNT(*) FROM alokasi_unit UNION ALL
SELECT 'pembayaran', COUNT(*) FROM pembayaran UNION ALL
SELECT 'pengambilan', COUNT(*) FROM pengambilan UNION ALL
SELECT 'pengembalian', COUNT(*) FROM pengembalian UNION ALL
SELECT 'pembatalan', COUNT(*) FROM pembatalan UNION ALL
SELECT 'refund', COUNT(*) FROM refund;

SELECT 'foreign key dengan aturan ON DELETE' AS pemeriksaan, COUNT(*) AS jumlah
  FROM information_schema.REFERENTIAL_CONSTRAINTS
 WHERE CONSTRAINT_SCHEMA = 'ranaya_outdoor';

SELECT 'baris view = jumlah unit (harus sama)' AS pemeriksaan,
       (SELECT COUNT(*) FROM v_ketersediaan_unit) AS baris_view,
       (SELECT COUNT(*) FROM unit_barang) AS jumlah_unit;

SELECT 'unit tersedia hari ini' AS pemeriksaan, COUNT(*) AS jumlah
  FROM v_ketersediaan_unit WHERE ketersediaan = 'tersedia';

SELECT 'pesanan lewat tanggal masih menunggu (harus 0)' AS pemeriksaan, COUNT(*) AS jumlah
  FROM pesanan WHERE status_pesanan = 'menunggu_persiapan' AND tanggal_selesai < CURDATE();

SELECT 'alokasi ditahan/aktif tanpa pesanan yang masih berjalan (harus 0)' AS pemeriksaan, COUNT(*) AS jumlah
  FROM alokasi_unit au
  JOIN detail_pesanan d ON d.id_detail_pesanan = au.id_detail_pesanan
  JOIN pesanan p ON p.id_pesanan = d.id_pesanan
 WHERE au.status_alokasi IN ('ditahan','aktif') AND p.tanggal_selesai < CURDATE();

SELECT 'CHECK constraint aktif' AS pemeriksaan, COUNT(*) AS jumlah
  FROM information_schema.TABLE_CONSTRAINTS
 WHERE CONSTRAINT_SCHEMA = 'ranaya_outdoor' AND CONSTRAINT_TYPE = 'CHECK';
