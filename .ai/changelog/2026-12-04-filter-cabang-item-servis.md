# 2026-12-04: item servis difilter per cabang

## Fixed
- Layar servis (reguler, jemput, garansi, bayar, template item, handler keluhan/temuan, AJAX item) hanya membaca,
  mengubah, dan menghapus item milik cabang sesi: `kd_cabang IN (<cabang sesi>,'')`. Sebelumnya total bayar ikut
  menjumlah item cabang lain bernomor servis sama.
- Semua INSERT item servis yang tersisa sekarang mengisi `kd_cabang`.
- Regresi dari b5e5ec9: cek DP di `servis-garansi.php` memakai variabel total yang salah, sehingga bayar garansi
  dengan DP selalu ditolak.

## Uji lokal (SV26000003750, bentrok dengan PACUL)
- Tagihan reguler 40.000 (sebelumnya 151.000). Item PACUL tidak tampil di layar reguler, jemput, garansi.
- Pembayaran penuh sampai tersimpan belum dijalankan.

## Belum
- Query tanpa filter cabang di riwayat, daftar, dan laporan: `_mechanic_history`, `_pesanan_penjualan_detail_dulu`,
  `tab-previous-service-readonly`, `tab-riwayat-servis-asal-redesign`, `admin-backfill-tbstok-servis`,
  `fix_antrian`, `lap_komisi_mekanik`, `servis-carinopol-garansi`, `servis-reguler`, `temuan-penawaran-export`.
- `servis-garansi.php` tidak membaca `?snoserv`, padahal redirect-nya sendiri memakai `snoserv`.

## Lanjutan (menutup bagian "Belum" di atas)
- Riwayat, daftar, laporan komisi, cari nopol garansi, ekspor, dan backfill kini memfilter item per cabang.
- `servis-garansi.php` membaca `?snoserv`; servis asal garansi mendahulukan cabang sesi.
- Uji lokal: komisi, daftar servis, cari nopol garansi, ekspor estimasi PDF, tab riwayat servis asal tampil tanpa error.
  `admin-backfill-tbstok-servis.php`, `fix_antrian.php`, dan tab riwayat mekanik tidak dijalankan.
- Perhatian fm1: baris item lama dengan `kd_cabang` kosong tidak ikut dihitung di laporan komisi (butuh backfill).
