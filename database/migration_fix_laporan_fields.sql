-- =============================================================
-- Migration: sinkronkan kolom tabel `laporan` dengan field yang
-- benar-benar dikirim oleh form saat ini (pendahuluan, hariTanggal,
-- pukul, agendaPembahasan, penandatangan).
--
-- Jalankan di DB yang sudah ada:
--   mysql -u root -p spp_diskominfo < migration_fix_laporan_fields.sql
-- =============================================================

USE spp_diskominfo;

-- --- Tambah kolom baru bila belum ada ---

SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporan' AND COLUMN_NAME = 'nama_pelapor');
SET @ddl := IF(@col_exists = 0,
    'ALTER TABLE laporan ADD COLUMN nama_pelapor VARCHAR(255) NULL AFTER id',
    'SELECT ''kolom nama_pelapor sudah ada'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporan' AND COLUMN_NAME = 'pendahuluan');
SET @ddl := IF(@col_exists = 0,
    'ALTER TABLE laporan ADD COLUMN pendahuluan TEXT NULL AFTER perihal_surat',
    'SELECT ''kolom pendahuluan sudah ada'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporan' AND COLUMN_NAME = 'hari_tanggal');
SET @ddl := IF(@col_exists = 0,
    'ALTER TABLE laporan ADD COLUMN hari_tanggal VARCHAR(255) NULL AFTER nama_kegiatan',
    'SELECT ''kolom hari_tanggal sudah ada'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporan' AND COLUMN_NAME = 'pukul');
SET @ddl := IF(@col_exists = 0,
    'ALTER TABLE laporan ADD COLUMN pukul VARCHAR(100) NULL AFTER hari_tanggal',
    'SELECT ''kolom pukul sudah ada'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporan' AND COLUMN_NAME = 'agenda_pembahasan');
SET @ddl := IF(@col_exists = 0,
    'ALTER TABLE laporan ADD COLUMN agenda_pembahasan TEXT NULL AFTER pukul',
    'SELECT ''kolom agenda_pembahasan sudah ada'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporan' AND COLUMN_NAME = 'penandatangan');
SET @ddl := IF(@col_exists = 0,
    'ALTER TABLE laporan ADD COLUMN penandatangan TEXT NULL AFTER kesimpulan_saran_rtl',
    'SELECT ''kolom penandatangan sudah ada'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- --- Kolom lama (tanggal_waktu_rapat / tanggal_waktu_selesai) sudah tidak
--     diisi oleh form ini lagi -> longgarkan jadi NULLABLE supaya INSERT
--     tidak gagal karena NOT NULL tanpa nilai default. ---

SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporan' AND COLUMN_NAME = 'tanggal_waktu_rapat');
SET @ddl := IF(@col_exists > 0,
    'ALTER TABLE laporan MODIFY COLUMN tanggal_waktu_rapat DATETIME NULL',
    'SELECT ''kolom tanggal_waktu_rapat tidak ada'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @col_exists := (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'laporan' AND COLUMN_NAME = 'tanggal_waktu_selesai');
SET @ddl := IF(@col_exists > 0,
    'ALTER TABLE laporan MODIFY COLUMN tanggal_waktu_selesai DATETIME NULL',
    'SELECT ''kolom tanggal_waktu_selesai tidak ada'' AS info');
PREPARE stmt FROM @ddl; EXECUTE stmt; DEALLOCATE PREPARE stmt;
