USE ranaya_outdoor;

UPDATE unit_barang
SET status_unit = 'perawatan'
WHERE kode_unit = 'UAS-0016'
  AND status_unit = 'tersedia';

SELECT ROW_COUNT() AS baris_diubah;

SELECT id_log, id_unit, status_lama, status_baru, waktu_ubah
FROM log_status_unit
WHERE id_unit = (SELECT id_unit FROM unit_barang WHERE kode_unit = 'UAS-0016')
ORDER BY waktu_ubah;
