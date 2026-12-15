USE ranaya_outdoor;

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

SELECT 'selesai_tanpa_pickup_atau_return' AS pemeriksaan, COUNT(*) AS jumlah
FROM pesanan p
WHERE p.kode_pesanan LIKE 'UAS-SELESAI-%'
  AND (
      NOT EXISTS (
          SELECT 1
          FROM detail_pesanan d
          JOIN alokasi_unit a ON a.id_detail_pesanan = d.id_detail_pesanan
          JOIN pengambilan pg ON pg.id_alokasi = a.id_alokasi
          WHERE d.id_pesanan = p.id_pesanan
      )
      OR NOT EXISTS (
          SELECT 1
          FROM detail_pesanan d
          JOIN alokasi_unit a ON a.id_detail_pesanan = d.id_detail_pesanan
          JOIN pengembalian pk ON pk.id_alokasi = a.id_alokasi
          WHERE d.id_pesanan = p.id_pesanan
      )
  )
UNION ALL
SELECT 'batal_tanpa_refund', COUNT(*)
FROM pesanan p
WHERE p.kode_pesanan LIKE 'UAS-BATAL-%'
  AND NOT EXISTS (
      SELECT 1
      FROM pembatalan pb
      JOIN refund rf ON rf.id_pembatalan = pb.id_pembatalan
      WHERE pb.id_pesanan = p.id_pesanan
  )
UNION ALL
SELECT 'order_selesai_seed', COUNT(*)
FROM pesanan
WHERE kode_pesanan LIKE 'UAS-SELESAI-%' AND status_pesanan = 'selesai'
UNION ALL
SELECT 'order_batal_seed', COUNT(*)
FROM pesanan
WHERE kode_pesanan LIKE 'UAS-BATAL-%' AND status_pesanan = 'dibatalkan';

SELECT 'barang_harga_invalid', COUNT(*) FROM barang WHERE harga_sewa_per_hari <= 0
UNION ALL SELECT 'detail_invalid', COUNT(*) FROM detail_pesanan WHERE jumlah <= 0 OR harga_harian <= 0
UNION ALL SELECT 'pesanan_invalid', COUNT(*) FROM pesanan
    WHERE durasi_hari <= 0 OR tanggal_selesai < tanggal_mulai
UNION ALL SELECT 'pembayaran_invalid', COUNT(*) FROM pembayaran WHERE nominal <= 0
UNION ALL SELECT 'pengembalian_invalid', COUNT(*) FROM pengembalian
    WHERE jam_terlambat < 0 OR total_denda < 0
UNION ALL SELECT 'refund_invalid', COUNT(*) FROM refund
    WHERE nominal_dasar < 0 OR nominal_refund < 0;

SELECT * FROM v_ringkasan_pesanan ORDER BY kode_pesanan LIMIT 5;
SELECT * FROM v_ketersediaan_unit ORDER BY kode_unit LIMIT 5;
SHOW FULL TABLES WHERE Table_type = 'VIEW';

SELECT TABLE_NAME, CONSTRAINT_NAME, CONSTRAINT_TYPE, ENFORCED
FROM information_schema.TABLE_CONSTRAINTS
WHERE TABLE_SCHEMA = 'ranaya_outdoor'
ORDER BY CONSTRAINT_TYPE, TABLE_NAME, CONSTRAINT_NAME;

SHOW TRIGGERS;
SHOW FULL TABLES WHERE Table_type = 'BASE TABLE';

SELECT 'total_table' AS metrik, COUNT(*) AS jumlah
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'ranaya_outdoor' AND TABLE_TYPE = 'BASE TABLE'
UNION ALL
SELECT 'jumlah_fk', COUNT(*)
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = 'ranaya_outdoor' AND REFERENCED_TABLE_NAME IS NOT NULL
UNION ALL
SELECT 'check_constraint', COUNT(*)
FROM information_schema.TABLE_CONSTRAINTS
WHERE TABLE_SCHEMA = 'ranaya_outdoor' AND CONSTRAINT_TYPE = 'CHECK';
