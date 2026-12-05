# 2026-12-05: penjaga izin halaman Data Master

## Fixed
- Halaman Data Master (barang, pelanggan, kendaraan, supplier, wilayah, motor, cabang, akun, dll.) bisa
  dibuka dan dipakai lewat URL oleh user login tanpa izin menu.

## Added
- `app/_include_izin_halaman_master.php`: peta file ke izin menu, dipanggil dari `config/koneksi.php`.

## Aturan
- Izin yang dipakai = izin menu di `menu_config.php`; tambah, edit, hapus, dan simpan memakai izin yang sama.
- Daftar/tambah pelanggan dan kendaraan juga boleh untuk `input_servis_read` atau `penjualan_add_read`.
- `workorder-hapus.php` tidak dijaga (dipakai layar servis).
- Halaman master baru WAJIB ditambahkan ke peta di `_include_izin_halaman_master.php`.

## Belum tercakup
- Endpoint `app/_ajax/*`, serta halaman di luar Data Master (transaksi, laporan).

## Hasil uji lokal (HTTP, akun uji sementara, sudah dihapus)
- Tanpa posisi: 216/222 ditolak 403. Sisanya 3 stub redirect (tujuannya dijaga, kecuali
  `input_kepala_mekanik_harian.php` yang bukan Data Master) dan 3 `*_edit_proses` yang pada GET langsung
  redirect; pada POST ditolak 403.
- Tanpa sesi: 219/222 ditolak (sisanya 3 stub yang sama).
- ADM: 57 halaman terbuka, 0 ditolak. Posisi lain sesuai izin menu; `barang_add`/`supplier_add` tetap ditolak
  untuk PGD oleh `_include_guard_master.php` (izin tulis, sudah ada sebelumnya).

## Temuan lain (belum diperbaiki)
- `barang_rst.php` fatal error baris 379 bila dibuka tanpa parameter (`_urut` kosong).
