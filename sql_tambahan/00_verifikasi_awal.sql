USE ranaya_outdoor;

SHOW TABLES;

SELECT COUNT(*) AS jumlah_fk
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'ranaya_outdoor'
  AND REFERENCED_TABLE_NAME IS NOT NULL;

SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'ranaya_outdoor'
  AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY TABLE_NAME, CONSTRAINT_NAME;

SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = 'ranaya_outdoor'
ORDER BY TABLE_NAME, ORDINAL_POSITION;

SELECT 'pengguna' AS tabel, COUNT(*) AS jumlah FROM pengguna
UNION ALL SELECT 'kategori', COUNT(*) FROM kategori
UNION ALL SELECT 'barang', COUNT(*) FROM barang
UNION ALL SELECT 'unit_barang', COUNT(*) FROM unit_barang
UNION ALL SELECT 'pesanan', COUNT(*) FROM pesanan
UNION ALL SELECT 'detail_pesanan', COUNT(*) FROM detail_pesanan
UNION ALL SELECT 'alokasi_unit', COUNT(*) FROM alokasi_unit
UNION ALL SELECT 'pembayaran', COUNT(*) FROM pembayaran
UNION ALL SELECT 'pengambilan', COUNT(*) FROM pengambilan
UNION ALL SELECT 'pengembalian', COUNT(*) FROM pengembalian
UNION ALL SELECT 'pembatalan', COUNT(*) FROM pembatalan
UNION ALL SELECT 'refund', COUNT(*) FROM refund;

SELECT 'barang.harga_sewa_per_hari' AS check_data, COUNT(*) AS pelanggaran
FROM barang WHERE harga_sewa_per_hari <= 0
UNION ALL SELECT 'detail_pesanan.jumlah', COUNT(*) FROM detail_pesanan WHERE jumlah <= 0
UNION ALL SELECT 'detail_pesanan.harga_harian', COUNT(*) FROM detail_pesanan WHERE harga_harian <= 0
UNION ALL SELECT 'pesanan.durasi_hari', COUNT(*) FROM pesanan WHERE durasi_hari <= 0
UNION ALL SELECT 'pesanan.tanggal_selesai', COUNT(*) FROM pesanan WHERE tanggal_selesai < tanggal_mulai
UNION ALL SELECT 'pembayaran.nominal', COUNT(*) FROM pembayaran WHERE nominal <= 0
UNION ALL SELECT 'pengembalian.jam_terlambat', COUNT(*) FROM pengembalian WHERE jam_terlambat < 0
UNION ALL SELECT 'pengembalian.total_denda', COUNT(*) FROM pengembalian WHERE total_denda < 0
UNION ALL SELECT 'refund.nominal_dasar', COUNT(*) FROM refund WHERE nominal_dasar < 0
UNION ALL SELECT 'refund.nominal_refund', COUNT(*) FROM refund WHERE nominal_refund < 0;

SELECT p.id_pesanan, p.kode_pesanan, p.id_pengguna, p.tanggal_mulai, p.tanggal_selesai,
       p.durasi_hari, p.status_pesanan,
       COUNT(DISTINCT d.id_detail_pesanan) AS detail_count,
       COUNT(DISTINCT a.id_alokasi) AS alokasi_count,
       COUNT(DISTINCT py.id_pembayaran) AS pembayaran_count
FROM pesanan p
LEFT JOIN detail_pesanan d ON d.id_pesanan = p.id_pesanan
LEFT JOIN alokasi_unit a ON a.id_detail_pesanan = d.id_detail_pesanan
LEFT JOIN pembayaran py ON py.id_pesanan = p.id_pesanan
GROUP BY p.id_pesanan;

SELECT a.id_alokasi, a.status_alokasi, a.id_unit, d.id_pesanan, ub.status_unit,
       pg.id_pengambilan, pk.id_pengembalian
FROM alokasi_unit a
JOIN detail_pesanan d ON d.id_detail_pesanan = a.id_detail_pesanan
JOIN unit_barang ub ON ub.id_unit = a.id_unit
LEFT JOIN pengambilan pg ON pg.id_alokasi = a.id_alokasi
LEFT JOIN pengembalian pk ON pk.id_alokasi = a.id_alokasi;

SELECT id_pembayaran, id_pesanan, metode, nominal, status_pembayaran, id_admin
FROM pembayaran;

SELECT id_pengguna, nama, email, no_telepon, peran, status_akun
FROM pengguna;

SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori;

SELECT id_barang, id_kategori, nama_barang, harga_sewa_per_hari, foto
FROM barang ORDER BY nama_barang;

SELECT id_unit, id_barang, kode_unit, kondisi, status_unit
FROM unit_barang ORDER BY kode_unit;
