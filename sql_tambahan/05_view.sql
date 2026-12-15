USE ranaya_outdoor;

CREATE OR REPLACE VIEW v_ringkasan_pesanan AS
SELECT
    p.id_pesanan,
    p.kode_pesanan,
    u.nama AS nama_penyewa,
    p.tanggal_mulai,
    p.tanggal_selesai,
    p.durasi_hari,
    p.status_pesanan,
    b.nama_barang,
    d.jumlah,
    d.harga_harian,
    d.subtotal
FROM pesanan AS p
JOIN pengguna AS u ON u.id_pengguna = p.id_pengguna
JOIN detail_pesanan AS d ON d.id_pesanan = p.id_pesanan
JOIN barang AS b ON b.id_barang = d.id_barang;

CREATE OR REPLACE VIEW v_ketersediaan_unit AS
SELECT
    ub.id_unit,
    ub.kode_unit,
    b.nama_barang,
    k.nama_kategori,
    ub.kondisi,
    ub.status_unit,
    CASE
        WHEN ub.status_unit = 'tersedia' AND au.id_alokasi IS NULL THEN 'tersedia'
        ELSE 'tidak tersedia'
    END AS ketersediaan
FROM unit_barang AS ub
JOIN barang AS b ON b.id_barang = ub.id_barang
JOIN kategori AS k ON k.id_kategori = b.id_kategori
LEFT JOIN alokasi_unit AS au
    ON au.id_unit = ub.id_unit
    AND au.status_alokasi IN ('ditahan', 'aktif');
