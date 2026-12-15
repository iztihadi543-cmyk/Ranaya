USE ranaya_outdoor;

INSERT INTO detail_pesanan
    (id_detail_pesanan, id_pesanan, id_barang, jumlah, harga_harian, subtotal)
SELECT
    REPLACE(UUID(), '-', ''),
    (SELECT id_pesanan FROM pesanan ORDER BY id_pesanan LIMIT 1),
    (SELECT id_barang FROM barang ORDER BY id_barang LIMIT 1),
    0,
    1000,
    0;
