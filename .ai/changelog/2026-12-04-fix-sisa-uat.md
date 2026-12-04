# 2026-12-04: sisa bug UAT

## Fixed
- Item jasa/barang layar jemput dan garansi sekarang tersimpan dengan `kd_cabang` (24 INSERT).
- Pembayaran ditolak kalau DP pending melebihi total setelah diskon/PPN (reguler, jemput, garansi).
- Simpan ulang pelanggan dengan pilihan motor kosong tidak lagi menghapus data motor.
- Nama jasa diambil dari workorder, master jasa, lalu item (`app/_include_nama_jasa.php`).

## Uji lokal
- Simpan ulang pelanggan (harness CLI), insert jasa garansi, blokir DP, nama jasa: lulus. Jemput tidak diuji klik.

## Belum
- INSERT tanpa `kd_cabang` masih ada di reguler-rst, penawaran approve, reguler-byr, helper-functions.
- Total bayar servis menjumlah item tanpa filter cabang: servis cabang lain bernomor sama ikut terhitung.
- Belum diuji: diskon dan persetujuan, Ajukan Revisi, serah terima, menu Manager/CRM/HRD, antar cabang.
