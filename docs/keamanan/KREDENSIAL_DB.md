# Kredensial database

Sejak audit 2026-12-06, password DB TIDAK lagi tertulis di kode (`fm_db_pass()` di `config/db_secret.php`).

Setiap server (lokal, fm1, produksi) WAJIB punya salah satu:
- env `DB_PASS`, atau
- `config/db_env.php` dan `app/db_env.php` (di-.gitignore) berisi `putenv('DB_PASS=...');` (juga `DB_HOST`, `DB_USER`, `DB_NAME`).

Tanpa itu koneksi gagal dan error ditulis ke log PHP ("DB_PASS belum diatur").

## Rotasi (wajib)
Password lama sudah ada di riwayat git dan di 54 file lama. Setelah semua server memakai `db_env.php`:
1. `ALTER USER 'fitmotor_LOGIN'@'%' IDENTIFIED BY '<password baru>';` (atau user baru, lihat `DB_LEAST_PRIVILEGE.sql`).
2. Perbarui `db_env.php` di tiap server.
3. Ganti juga `WA_API_KEY` (techarea) dan token Accurate; kunci lama ikut terekam di riwayat git dan log.

## Kunci API lain
`WA_API_KEY` (WhatsApp gateway) juga dibaca dari env: tambahkan `putenv('WA_API_KEY=...');` di `config/db_env.php`. Kode tidak lagi menyimpan nilainya.
