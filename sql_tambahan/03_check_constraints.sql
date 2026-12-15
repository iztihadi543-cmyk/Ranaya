USE ranaya_outdoor;

ALTER TABLE barang
    ADD CONSTRAINT chk_barang_harga_sewa_positif
    CHECK (harga_sewa_per_hari > 0);

ALTER TABLE detail_pesanan
    ADD CONSTRAINT chk_detail_pesanan_jumlah_positif
    CHECK (jumlah > 0),
    ADD CONSTRAINT chk_detail_pesanan_harga_harian_positif
    CHECK (harga_harian > 0);

ALTER TABLE pesanan
    ADD CONSTRAINT chk_pesanan_durasi_hari_positif
    CHECK (durasi_hari > 0),
    ADD CONSTRAINT chk_pesanan_tanggal_valid
    CHECK (tanggal_selesai >= tanggal_mulai);

ALTER TABLE pembayaran
    ADD CONSTRAINT chk_pembayaran_nominal_positif
    CHECK (nominal > 0);

ALTER TABLE pengembalian
    ADD CONSTRAINT chk_pengembalian_jam_terlambat_nonnegatif
    CHECK (jam_terlambat >= 0),
    ADD CONSTRAINT chk_pengembalian_total_denda_nonnegatif
    CHECK (total_denda >= 0);

ALTER TABLE refund
    ADD CONSTRAINT chk_refund_nominal_dasar_nonnegatif
    CHECK (nominal_dasar >= 0),
    ADD CONSTRAINT chk_refund_nominal_refund_nonnegatif
    CHECK (nominal_refund >= 0);
