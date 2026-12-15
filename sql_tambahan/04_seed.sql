USE ranaya_outdoor;

SET @id_admin := (
    SELECT id_pengguna
    FROM pengguna
    WHERE peran = 'admin'
    ORDER BY id_pengguna
    LIMIT 1
);

CREATE TEMPORARY TABLE seed_numbers (
    n INT NOT NULL PRIMARY KEY
);

INSERT INTO seed_numbers (n) VALUES
    (1), (2), (3), (4), (5), (6), (7), (8), (9), (10),
    (11), (12), (13), (14), (15), (16), (17), (18), (19), (20),
    (21), (22), (23), (24), (25), (26), (27), (28), (29), (30);

CREATE TEMPORARY TABLE seed_new_users (
    n INT NOT NULL PRIMARY KEY,
    id_pengguna CHAR(32) NOT NULL
);

INSERT INTO seed_new_users (n, id_pengguna)
SELECT n, REPLACE(UUID(), '-', '')
FROM seed_numbers
WHERE n <= 8;

INSERT INTO pengguna
    (id_pengguna, nama, email, no_telepon, password, peran, status_akun)
SELECT
    id_pengguna,
    CONCAT('Penyewa UAS ', LPAD(n, 2, '0')),
    CONCAT('penyewa.uas.', LPAD(n, 2, '0'), '@ranaya.test'),
    CONCAT('0896000000', LPAD(n, 2, '0')),
    '$2y$12$zmEq0gvNYb9B63O8ZzskpenxNT1cfjydsyBzNX69Xk7BDqPCu3Th6',
    'penyewa',
    'aktif'
FROM seed_new_users;

CREATE TEMPORARY TABLE seed_new_categories (
    n INT NOT NULL PRIMARY KEY,
    id_kategori CHAR(32) NOT NULL
);

INSERT INTO seed_new_categories (n, id_kategori)
SELECT n, REPLACE(UUID(), '-', '')
FROM seed_numbers
WHERE n <= 8;

INSERT INTO kategori
    (id_kategori, nama_kategori, deskripsi, status_kategori, dibuat_oleh, diperbarui_oleh)
SELECT
    id_kategori,
    CONCAT('Kategori UAS ', LPAD(n + 7, 2, '0')),
    'Kategori tambahan untuk data UAS',
    'aktif',
    @id_admin,
    @id_admin
FROM seed_new_categories;

CREATE TEMPORARY TABLE seed_new_units (
    n INT NOT NULL PRIMARY KEY,
    id_unit CHAR(32) NOT NULL,
    id_barang CHAR(32) NOT NULL
);

INSERT INTO seed_new_units (n, id_unit, id_barang)
SELECT
    nums.n,
    REPLACE(UUID(), '-', ''),
    items.id_barang
FROM seed_numbers AS nums
JOIN (
    SELECT id_barang, ROW_NUMBER() OVER (ORDER BY id_barang) AS rn
    FROM barang
) AS items ON items.rn = MOD(nums.n - 1, 15) + 1
WHERE nums.n <= 16;

INSERT INTO unit_barang
    (id_unit, id_barang, kode_unit, kondisi, status_unit, dibuat_oleh, diperbarui_oleh)
SELECT
    id_unit,
    id_barang,
    CONCAT('UAS-', LPAD(n, 4, '0')),
    'baik',
    'tersedia',
    @id_admin,
    @id_admin
FROM seed_new_units;

CREATE TEMPORARY TABLE seed_completed (
    n INT NOT NULL PRIMARY KEY,
    id_pesanan CHAR(32) NOT NULL,
    id_detail CHAR(32) NOT NULL,
    id_pembayaran CHAR(32) NOT NULL,
    id_alokasi CHAR(32) NOT NULL,
    id_pengambilan CHAR(32) NOT NULL,
    id_pengembalian CHAR(32) NOT NULL,
    id_pengguna CHAR(32) NOT NULL,
    id_barang CHAR(32) NOT NULL,
    id_unit CHAR(32) NOT NULL,
    harga_harian INT NOT NULL,
    tanggal_mulai DATE NOT NULL
);

INSERT INTO seed_completed
SELECT
    nums.n,
    REPLACE(UUID(), '-', ''),
    REPLACE(UUID(), '-', ''),
    REPLACE(UUID(), '-', ''),
    REPLACE(UUID(), '-', ''),
    REPLACE(UUID(), '-', ''),
    REPLACE(UUID(), '-', ''),
    renters.id_pengguna,
    items.id_barang,
    units.id_unit,
    items.harga_sewa_per_hari,
    DATE_SUB(CURDATE(), INTERVAL (120 + nums.n * 5) DAY)
FROM seed_numbers AS nums
JOIN (
    SELECT id_pengguna, ROW_NUMBER() OVER (ORDER BY id_pengguna) AS rn
    FROM pengguna
    WHERE peran = 'penyewa'
) AS renters ON renters.rn = MOD(nums.n - 1, 13) + 1
JOIN (
    SELECT id_barang, harga_sewa_per_hari, ROW_NUMBER() OVER (ORDER BY id_barang) AS rn
    FROM barang
) AS items ON items.rn = nums.n
JOIN seed_new_units AS units ON units.n = nums.n
WHERE nums.n <= 15;

CREATE TEMPORARY TABLE seed_cancelled (
    n INT NOT NULL PRIMARY KEY,
    id_pesanan CHAR(32) NOT NULL,
    id_detail CHAR(32) NOT NULL,
    id_pembayaran CHAR(32) NOT NULL,
    id_pembatalan CHAR(32) NOT NULL,
    id_refund CHAR(32) NOT NULL,
    id_pengguna CHAR(32) NOT NULL,
    id_barang CHAR(32) NOT NULL,
    harga_harian INT NOT NULL,
    tanggal_mulai DATE NOT NULL
);

INSERT INTO seed_cancelled
SELECT
    nums.n,
    REPLACE(UUID(), '-', ''),
    REPLACE(UUID(), '-', ''),
    REPLACE(UUID(), '-', ''),
    REPLACE(UUID(), '-', ''),
    REPLACE(UUID(), '-', ''),
    renters.id_pengguna,
    items.id_barang,
    items.harga_sewa_per_hari,
    DATE_ADD(CURDATE(), INTERVAL (20 + nums.n * 2) DAY)
FROM seed_numbers AS nums
JOIN (
    SELECT id_pengguna, ROW_NUMBER() OVER (ORDER BY id_pengguna) AS rn
    FROM pengguna
    WHERE peran = 'penyewa'
) AS renters ON renters.rn = MOD(nums.n + 4, 13) + 1
JOIN (
    SELECT id_barang, harga_sewa_per_hari, ROW_NUMBER() OVER (ORDER BY id_barang) AS rn
    FROM barang
) AS items ON items.rn = nums.n
WHERE nums.n <= 15;

INSERT INTO pesanan
    (id_pesanan, kode_pesanan, id_pengguna, tanggal_mulai, tanggal_selesai,
     durasi_hari, status_pesanan, batas_pembayaran, catatan)
SELECT
    id_pesanan,
    CONCAT('UAS-SELESAI-', LPAD(n, 3, '0')),
    id_pengguna,
    tanggal_mulai,
    DATE_ADD(tanggal_mulai, INTERVAL 3 DAY),
    3,
    'selesai',
    TIMESTAMP(DATE_SUB(tanggal_mulai, INTERVAL 1 DAY)),
    'Data seed UAS: sewa selesai dan dikembalikan'
FROM seed_completed;

INSERT INTO detail_pesanan
    (id_detail_pesanan, id_pesanan, id_barang, jumlah, harga_harian, subtotal)
SELECT id_detail, id_pesanan, id_barang, 1, harga_harian, harga_harian * 3
FROM seed_completed;

INSERT INTO pembayaran
    (id_pembayaran, id_pesanan, metode, nominal, status_pembayaran, id_admin,
     batas_pembayaran, dibayar_pada)
SELECT
    id_pembayaran,
    id_pesanan,
    IF(MOD(n, 2) = 0, 'QRIS', 'transfer_bank'),
    harga_harian * 3,
    'berhasil',
    @id_admin,
    TIMESTAMP(DATE_SUB(tanggal_mulai, INTERVAL 1 DAY)),
    TIMESTAMP(DATE_SUB(tanggal_mulai, INTERVAL 2 DAY))
FROM seed_completed;

INSERT INTO alokasi_unit (id_alokasi, id_detail_pesanan, id_unit, status_alokasi)
SELECT id_alokasi, id_detail, id_unit, 'selesai'
FROM seed_completed;

INSERT INTO pengambilan
    (id_pengambilan, id_admin, id_alokasi, identitas_diperiksa, waktu_pengambilan, kondisi_keluar)
SELECT
    id_pengambilan,
    @id_admin,
    id_alokasi,
    1,
    TIMESTAMP(tanggal_mulai, '08:00:00'),
    'baik'
FROM seed_completed;

INSERT INTO pengembalian
    (id_pengembalian, id_admin, id_alokasi, waktu_dikembalikan, kondisi_kembali,
     jam_terlambat, tarif_per_jam, total_denda, status_denda)
SELECT
    id_pengembalian,
    @id_admin,
    id_alokasi,
    TIMESTAMP(DATE_ADD(tanggal_mulai, INTERVAL 3 DAY), '20:00:00'),
    'baik',
    0,
    10000,
    0,
    'dibebaskan'
FROM seed_completed;

INSERT INTO pesanan
    (id_pesanan, kode_pesanan, id_pengguna, tanggal_mulai, tanggal_selesai,
     durasi_hari, status_pesanan, batas_pembayaran, catatan)
SELECT
    id_pesanan,
    CONCAT('UAS-BATAL-', LPAD(n, 3, '0')),
    id_pengguna,
    tanggal_mulai,
    DATE_ADD(tanggal_mulai, INTERVAL 3 DAY),
    3,
    'dibatalkan',
    DATE_ADD(NOW(), INTERVAL 15 MINUTE),
    'Data seed UAS: pesanan dibatalkan sebelum masa sewa'
FROM seed_cancelled;

INSERT INTO detail_pesanan
    (id_detail_pesanan, id_pesanan, id_barang, jumlah, harga_harian, subtotal)
SELECT id_detail, id_pesanan, id_barang, 1, harga_harian, harga_harian * 3
FROM seed_cancelled;

INSERT INTO pembayaran
    (id_pembayaran, id_pesanan, metode, nominal, status_pembayaran, id_admin,
     batas_pembayaran, dibayar_pada)
SELECT
    id_pembayaran,
    id_pesanan,
    IF(MOD(n, 2) = 0, 'QRIS', 'transfer_bank'),
    harga_harian * 3,
    'berhasil',
    @id_admin,
    DATE_ADD(NOW(), INTERVAL 15 MINUTE),
    NOW()
FROM seed_cancelled;

INSERT INTO pembatalan
    (id_pembatalan, id_pesanan, id_pengguna, id_admin, alasan, status_pembatalan, diproses_pada)
SELECT
    id_pembatalan,
    id_pesanan,
    id_pengguna,
    @id_admin,
    'Pembatalan seed UAS sebelum tanggal sewa',
    'disetujui',
    NOW()
FROM seed_cancelled;

INSERT INTO refund
    (id_refund, id_pembatalan, id_pembayaran, nominal_dasar, persentase_potongan,
     nominal_potongan, nominal_refund, id_admin, status_refund, diproses_pada)
SELECT
    cancelled.id_refund,
    cancelled.id_pembatalan,
    cancelled.id_pembayaran,
    cancelled.harga_harian * 3,
    0,
    0,
    cancelled.harga_harian * 3,
    @id_admin,
    'berhasil',
    NOW()
FROM seed_cancelled AS cancelled;
