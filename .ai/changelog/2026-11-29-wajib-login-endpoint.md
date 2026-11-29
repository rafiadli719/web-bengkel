# 2026-11-29 — Wajib login di endpoint yang dipanggil langsung

## Fixed
- 120 file di `app/` (simpan, hapus, edit, AJAX, cetak, skrip perbaikan) sekarang menolak permintaan tanpa login (401).
- 14 di antaranya juga di-include halaman lain; dijaga hanya saat diminta langsung.
- `user_del.php`, `user_edit_proses.php`, dan skrip perbaikan database wajib izin `user_read`.
- `profile_proses.php`: hanya profil sendiri; upload hanya JPG/PNG/GIF maksimal 2 MB, nama file acak.
- `patch_cabang_edit.php`: hanya CLI.

## Added
- `config/require_login.php`.

## Hasil uji (lokal)
- 121 file tanpa cookie: 120 menjawab 401, 1 menjawab 404.
- Dengan login admin: dropdown wilayah, cari barang, penjualan, kas masuk, struk stok tetap 200; upload `.php` ditolak; upload PNG berhasil lalu dikembalikan.
- Belum diuji: klik tiap menu, akun non-admin, simpan di tiap modul.

## Belum
- Hak akses per peran: user login apa pun masih bisa memanggil sebagian besar endpoint ini.
- CSRF (hapus lewat GET).
- `api/` dan folder di luar `app/` belum disapu.
- Konfigurasi nginx (runbook). fm1 sudah di-deploy ke `26aba1c` (diuji tanpa login; uji klik dengan login belum).

## Fixed (sesudah review)
- `dashboard/cek_login.php` (login lama): SQL injection ditutup dengan query berparameter. Sebelumnya bisa membuat sesi yang lolos cek login.
- `_managemen/change_pwd_proses.php` dan `profile_proses.php`: wajib login, hanya akun sendiri.
- Dua `servis-carinopol-kosongkan.php` legacy dan `app/_handler_barang_custom.php`: wajib login.
- Skrip perbaikan database tetap bisa dijalankan lewat CLI.
- Diuji lokal: injeksi ditolak, login akun uji di `dashboard/` tetap berhasil, enam penulis tanpa cookie 401.

## Keputusan terbuka
- `dashboard/` dan `_managemen/` tidak dirujuk aplikasi aktif tetapi masih bisa dibuka lewat web. Hanya lubang yang diketahui yang ditambal; sisanya belum disapu.
