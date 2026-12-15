# 2026-12-08 — Tanggapan management atas progress FMWB (Novian, 7 Des 2026)

Sumber: `TANGGAPAN PROGRESS FMWB 7 DES 26.txt`. Keputusan di bawah menggantikan daftar gap fitur Access vs web sebelumnya.

## Added
- `docs/planning/PRD_HARGA_JUAL_2026-12-08.md` (draft): kelompok fitur Harga Jual (poin 1, 2, 3), rumus Access, selisih dengan web, 6 pertanyaan untuk Novian. Belum ada kode.

## Changed (keputusan management)
- Cek Harga: disediakan; pastikan fungsi dasar lengkap (cari nama/kode, filter kategori, status harga, status stok).
- Harga jual otomatis + status harga 8 kategori + update harga: satu kelompok fitur; alur hitung dan update harus 100% sama dengan yang berjalan. Menunggu jawaban Novian soal arti "otomatis".
- Pajak motor jatuh tempo: pending.
- Voucher gratis cuci motor: disediakan, menunggu PRD dari Novian (ditagih minggu depan).
- Stok opname upload + opname barang tidak laku: satu alur; seluruh proses SO dari web, metode dipilih pengadaan (semua item, kategori/rak/tipe moving, random); diajukan divisi pengadaan. Upload file tidak dibuat.
- Export WA ke Google Contacts: cek dulu apakah CRO sudah mengajukan project.
- Laba rugi: project diajukan oleh keuangan.
- Advisor per nota: web hanya menyimpan data sync (`tblservice_advisor`, 74.262 baris, kode angka). Tidak ada input advisor di servis web. Belum dibuat; konfirmasi ke Novian.
- Tipe member: sudah ada di web, ambang beda dari Access (web: nominal Rp2jt/5jt/10jt atau kunjungan 5/10/20, ada Platinum; Access: >=6 GOLD, >=3 SILVER). Menunggu keputusan ambang mana yang berlaku.

## Removed (tidak perlu dibuat)
- Info ganti oli berikutnya, pengingat tune up / pelanggan 90-180 hari, daftar motor promo.
- Diabaikan: statistik item, insentif per siklus, cek mekanik, daftar nota servis kosong, update supplier massal, piutang antar cabang, cek data kinerja.

## Fixed
- Tidak ada.

## Temuan data (belum diperbaiki)
- `tbhargajual.margin` bertipe `decimal(10,1)` dan semua bernilai 1.0 (Access: 1.05 sampai 1.70); ada baris sampah `DUMMYQA` dan AKIGEN margin 999999999.9.
- `tbharga_jual_rules` kosong; tabel Plus Jasa tidak ada di DB web.
- Access: nilai jasa di query `CEK_PEMBELIAN_STATUS_X` (5000/7000/10000/1500) beda dari tabel `HARGA_JUAL_PLUSJASA` (7000/9000/12000/4000).
