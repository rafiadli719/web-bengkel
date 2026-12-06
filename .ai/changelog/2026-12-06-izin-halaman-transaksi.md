# 2026-12-06: penjaga izin halaman transaksi, laporan, stok, dan app/_ajax

## Fixed
- Halaman transaksi, laporan, stok, dan `app/_ajax` bisa dipakai lewat URL oleh user login tanpa izin menu.
- Enam endpoint `app/_ajax` memakai include `../config/koneksi.php` yang tidak ada (get-workorder-details,
  save-mechanic-percentages, save-pickup-details, save-workorder-to-service, edit_spk_keluhan, hapus_spk_keluhan).
- `access-sync-report.php` menolak CRM dan KEU padahal ada di menu mereka.

## Added
- `app/_include_izin_halaman_transaksi.php`: aturan izin per pola nama file.

## Aturan
- File baru yang namanya cocok pola otomatis dijaga. File yang tidak cocok TIDAK dijaga.
- `pr_*` dan pesanan pembelian juga boleh untuk MNG dan posisi di `tb_master_approval_pembelian`.
- Penjaga hanya jalan di file yang memuat `config/koneksi.php`.

## Uji lokal
- Statis: 0 posisi terkunci dari menunya.
- HTTP, 11 posisi (akun uji sementara, sudah dihapus): semua menu transaksi/laporan yang berizin terbuka.
- Belum diuji: klik alur lintas modul di browser, dan enam endpoint yang include-nya baru diperbaiki.

## Belum tercakup
- `kas_masuk*`, `kas_keluar*` (tidak ada izin menu), `ajax-*`/`get_*`/`cari_*` di root `app/`, `master_*` lama,
  `master-diskon-periode`, `setting*`, `kendaraan_pindah_tangan*`, skrip migrasi/perbaikan.
- Folder `_keuangan`, `_komplain`, `_inventory` belum diaudit.
