# 2026-11-29 — Link PDF invoice bertanda tangan, DP Kredit, bersih data uji

## Fixed
- `servis-print-pdf.php`: wajib login atau link bertanda tangan (HMAC, berlaku 7 hari); data difilter `(no_service, kd_cabang)`; output di-escape.
- `servis-send-invoice-wa.php`: mengirim link bertanda tangan. Gagal dengan pesan jelas bila secret kosong.
- Penjualan: memilih Kredit mengisi Jumlah Bayar 0 (sebelumnya sebesar total, tersimpan lunas). Nilai masih bisa diisi manual.

## Added
- `config/link_sign.php`. Env `FM_LINK_SECRET` (minimal 32 karakter) di `config/db_env.php`, tanpa default.

## Removed
- Data uji lokal: `JL26000019905`, `JL26000019906` (header, detail, `tbstok`) dan 1 draft `admin`.

## Fixed (sesudah review)
- `servis-estimasi-pdf.php`: wajib login (sebelumnya terbuka), error DB tidak lagi ditampilkan. Semua query dibatasi `kd_cabang` sesi; baris lama tanpa `kd_cabang` tidak tampil.
- Dari review: staf login hanya bisa membuka PDF cabangnya sendiri (cabang lain 403); Tab di Cara Bayar tidak menimpa DP.

## Hasil uji (lokal)
- PDF: link sah 200; tanpa tanda tangan, tanda tangan salah, cabang diganti, format lama, `sig[]` = 403; sesi login 200.
- DP Kredit: diuji di browser (nilai form), tanpa menyimpan transaksi.
- Pengiriman WhatsApp tidak diuji (tidak mengirim pesan).

## Deploy
- Tambahkan `putenv('FM_LINK_SECRET=...')` (`openssl rand -hex 32`) ke `config/db_env.php` di server.
- Link PDF lama yang sudah terkirim ke pelanggan akan ditolak (403).

## Belum
- fm1 tidak bisa dihubungi (SSH 2222 timeout): ngrok belum dimatikan, kode belum di-deploy, Fase 6 belum jalan.
- `supplier_alias`: menunggu pemetaan manual.
