# 2026-12-06: barang_rst tanpa parameter, indeks saldo stok

## Fixed
- `app/barang_rst.php` tidak lagi error bila dibuka tanpa parameter atau dengan pilihan urut/cari kosong.
- Web lokal 500: `php.ini` untuk Laragon PHP 8.3 NTS dibuat (di luar repo). Perlu restart Laragon.

## Added
- Migrasi `db/migrations/2026-12-06_run_index_stok_saldo.php` (up|down): indeks `tbstok.idx_item_cab_saldo`.
  Lokal, filter stok Cek Harga tanpa kata cari: 2,22s menjadi 0,39s. fm1 dan produksi BELUM.
