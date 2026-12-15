# 2026-12-06: perbaikan temuan audit HIGH dan MEDIUM (belum commit, belum deploy)

Dasar: `audit/05-security-audit-report.md`. Regresi di lingkungan uji Docker terisolasi (klon DB teranonimkan).

## Fixed
- SEC-01 SQL injection `cari_kab/kec/kel.php`: kode wilayah disaring angka+titik dan di-escape.
- SEC-02 Password: hash bertahap (`config/password_helper.php`). Login menerima teks lama lalu menggantinya jadi hash.
  Ganti password, tambah/ubah user, akun mekanik otomatis, login `dashboard/` dan `_managemen/change_pwd_proses.php` memakai hash.
  Form edit user tidak lagi menampilkan password. Migrasi `2026-12-06_run_tbuser_password_len.php` (pastikan VARCHAR(255)).
- SEC-03 Kredensial: password DB dihapus dari 54 file kode, dokumen, dan tools; diganti `fm_db_pass()` (`config/db_secret.php`).
  WAJIB: tiap server punya `config/db_env.php` + `app/db_env.php` berisi `DB_PASS` sebelum deploy. Lihat `docs/keamanan/KREDENSIAL_DB.md`.
- SEC-04 Privilese DB: skrip hak minimum `docs/keamanan/DB_LEAST_PRIVILEGE.sql` (TIDAK dijalankan).
- SEC-05 Izin `kas_masuk*`, `kas_keluar*` (izin `akun_kas_read`) dan `setting_diskon_member_item` (`member_loyalty_read`).
- SEC-06 Halaman login memakai input username, tanpa daftar user.
- SEC-07/08 `config/security_bootstrap.php`: cookie sesi HttpOnly + SameSite=Lax (+Secure di HTTPS) + strict mode, header
  X-Frame-Options, nosniff, Referrer-Policy, CSP frame-ancestors, HSTS (HTTPS), sembunyikan X-Powered-By.
- SEC-09 Penjaga POST lintas-origin (Origin/Referer harus sama dengan host; tambahan lewat env `FM_ALLOWED_ORIGINS`).
- SEC-10 `.htaccess` menolak berkas non-aplikasi; aturan nginx di `docs/keamanan/NGINX_DENY_RULES.md` (harus dipasang manual di fm1/produksi).
- SEC-11 Verifikasi TLS cURL aktif di 46 tempat memakai `config/cacert.pem`.
- SEC-13 SQL injection tidak langsung: 444 sink tercemar di 160 file dibungkus `fm_sql_str`/`fm_sql_num` (`config/sql_safe.php`);
  sisa 2 terbukti false positive.
- SEC-14 XSS: 600+ keluaran nilai request di-escape `fm_h()`. Sisa 32 deteksi analisis statis adalah false positive (sudah `urlencode`).
- FN-01 `lib/rbac.php` membaca izin lewat `kode_posisi` dulu (akun `user_akses` NULL tidak lagi kena 403).
- FN-02 `view_suggested_parts` dibuat ulang (`2026-12-06_run_fix_view_suggested_parts.php`, sudah dijalankan di DB lokal).

## Bug yang ketemu dan dibetulkan saat regresi
- Codemod sempat memaksa `fm_sql_num` pada teks (pencarian item, no DO, no servis, login dashboard) dan boolean `pr_add.php`; sudah dikembalikan.
- Pass kedua menghasilkan `fm_h(" . fm_h($x) . ")` bertingkat di 74 tempat; sudah dirapikan.

## Belum
- Putar (rotate) password DB, `WA_API_KEY`, token Accurate: nilai lama ada di riwayat git.
- Pasang aturan nginx; cabut hak global `fitmotor_LOGIN`; verifikasi `.env` produksi.
- SEC-12 dependensi (dompdf 3.x, phpspreadsheet 5.10) dan FN-03 error DataTables: tingkat LOW, belum dikerjakan.
- CSP penuh (script-src) belum, butuh pembersihan inline script.

## Perbaikan setelah review (2026-12-15)
- Payload Accurate (barang, satuan, supplier, stok keluar) memakai nilai asli, bukan nilai yang sudah di-escape untuk SQL.
- `save_barang_pabrik.php` tidak lagi double-escape nama merek; `save_barang.php` meng-escape catatan di SQL.
- `_sync_gabung_direct.vbs` membaca `DB_PASS` dari environment dan berhenti bila kosong. Set env ini di PC sync.
- `config/config.php` membaca `DB_HOST`/`DB_USER`/`DB_NAME` dari env; kolom password hash dihapus dari `app/user.php`;
  nomor servis di header garansi tampil lagi.

## Perhatian saat deploy
- Jalankan `2026-12-06_run_tbuser_password_len.php` SEBELUM kode aktif. Kolom yang pendek memotong hash dan user tidak bisa login.
- Password sekarang peka huruf besar/kecil (sebelumnya mengikuti collation `_ci`).
