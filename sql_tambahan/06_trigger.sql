USE ranaya_outdoor;

CREATE TABLE IF NOT EXISTS log_status_unit (
    id_log CHAR(32) NOT NULL PRIMARY KEY,
    id_unit CHAR(32) NOT NULL,
    status_lama VARCHAR(20) NOT NULL,
    status_baru VARCHAR(20) NOT NULL,
    waktu_ubah DATETIME NOT NULL
);

DROP TRIGGER IF EXISTS trg_unit_barang_audit_status;

DELIMITER //
CREATE TRIGGER trg_unit_barang_audit_status
AFTER UPDATE ON unit_barang
FOR EACH ROW
BEGIN
    IF NOT (OLD.status_unit <=> NEW.status_unit) THEN
        INSERT INTO log_status_unit
            (id_log, id_unit, status_lama, status_baru, waktu_ubah)
        VALUES
            (REPLACE(UUID(), '-', ''), OLD.id_unit, OLD.status_unit, NEW.status_unit, NOW());
    END IF;
END//
DELIMITER ;
