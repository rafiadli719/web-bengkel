# 2026-12-03: lima penghalang UAT

## Fixed
- Bayar hutang dan terima piutang: baris detail kini membawa `kd_cabang`; daftar faktur dan cetak hanya cabang
  sendiri; faktur harus milik supplier/pelanggan terpilih.
- Terima piutang: skrip jalan sesudah jQuery dimuat; tombol cari tidak ikut divalidasi; bayar sebagian tercatat.
- DP servis: path include tiga endpoint DP dan filter cabang.
- Status keluhan bisa diubah dari panel servis.
- Purchase Request bisa disetujui/ditolak (tingkat sama dengan PO; di bawah tingkat hanya MNG/ADM); total header terisi.

## Known issues
- DP: minimum 50% belum berlaku (total servis baru terisi saat bayar), tanpa batas atas, tanpa cek posisi.
- PO masih bisa dibuat dari PR yang belum disetujui lewat URL; "Kembalikan ke Draft" tanpa cek posisi.
- Enam berkas `_ajax` lain masih memakai path include salah.
- Nomor bayar hutang/piutang dari COUNT: dua pengguna bisa mendapat nomor sama.
