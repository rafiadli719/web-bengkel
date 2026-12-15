-- Hak minimum untuk akun aplikasi. Jalankan sebagai root, ganti password. TIDAK dijalankan otomatis.
-- Akun lama `fitmotor_LOGIN` di MySQL lokal memiliki SUPER, FILE, CREATE USER, GRANT OPTION global (audit SEC-04).
CREATE USER IF NOT EXISTS 'fm_app'@'%' IDENTIFIED BY 'GANTI-DENGAN-PASSWORD-KUAT';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE, SHOW VIEW, CREATE TEMPORARY TABLES, LOCK TABLES
  ON fitmotor_dbbengkel.* TO 'fm_app'@'%';
-- Akun terpisah untuk migrasi (DDL), dipakai hanya saat deploy:
CREATE USER IF NOT EXISTS 'fm_migrasi'@'localhost' IDENTIFIED BY 'GANTI-DENGAN-PASSWORD-LAIN';
GRANT ALL PRIVILEGES ON fitmotor_dbbengkel.* TO 'fm_migrasi'@'localhost';
-- Cabut hak global dari akun lama setelah semua server dipindah:
-- REVOKE SUPER, FILE, CREATE USER, SHUTDOWN, PROCESS, RELOAD, REPLICATION SLAVE, REPLICATION CLIENT ON *.* FROM 'fitmotor_LOGIN'@'%';
-- REVOKE GRANT OPTION ON *.* FROM 'fitmotor_LOGIN'@'%';
