-- Migration: tambah kolom role pada tabel users
USE spp_diskominfo;

-- Tambahkan kolom role bila belum ada (kompatibel MySQL 8 / MariaDB)
SET @col_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'users'
    AND COLUMN_NAME = 'role'
);
SET @ddl := IF(@col_exists = 0,
  "ALTER TABLE users ADD COLUMN role ENUM('admin','user') NOT NULL DEFAULT 'user' AFTER nama_lengkap",
  "SELECT 'kolom role sudah ada' AS info"
);
PREPARE stmt FROM @ddl;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Pastikan akun seed default jadi admin
UPDATE users SET role = 'admin' WHERE username = 'admin';

-- Reset PIN admin ke 123456 (hash bcrypt)
UPDATE users
SET password_hash = '$2y$10$yjpe1B6fdEYCz1GNI1ycdubgmJWbwMlIAC.SMf9A7hKKllEVchGf.'
WHERE username = 'admin';
