# 2026-12-03: temuan uji klik UAT di fm1 (lewat ngrok, akun uat_*, cabang PST)

Jangan commit berkas ini: repo bisa diakses siswa PKL.

Alur utama sudah diuji; sisa di bagian "Belum diuji". fm1 putus dua kali (sekitar 12:00 dan 12:20),
stabil lagi sejak sekitar 12:40.

## Lulus
- Servis `SV26000103576`: input CS, keluhan/jasa/barang oleh KM, bayar kasir, stok keluar.
- Penjualan tunai `JL26000020149`, kredit `JL26000020150`, retur jual `RJ26000000001`.
- Kasir: kas awal, pemasukan, pengeluaran, omset, kas akhir, closing (selisih 0), setoran `SETORAN-20261203-C3SJ8O`.
- Keuangan: setoran tampil di monitoring; piutang uji tampil di ringkasan piutang.
- Pengadaan: PO `PW26000000005`, approve, `DO202612PST00001`, nota `BL26000030378` (stok tidak dobel), retur beli `RP26000000016`.
- Komplain: input CS `KPL-20261203-0001..0003`; usulan KM terima/tolak; KACAB setuju (servis garansi
  `GAR-20261203-0001` dibuat), tolak (ditutup), non-rework selesai. PIC dipindah manual sebelumnya.

- Antrian: Mulai Proses, Tandai Selesai (`GAR-20261203-0001`).
- Pelanggan baru oleh CS `CST2612030001`, servis `SV26000103577`, batal servis oleh kasir.
- PR `PR202612PST88642`: header, tambah barang, submit.

## Diperbaiki (commit 4feecb2, fm1 sudah di-deploy dan diuji ulang)
Bug 1, 2, 3, 5, 6 (tiga endpoint DP saja), 7. Uji ulang: bayar hutang dan piutang sebagian, setujui PR
`PR202612PST88642`, ubah status keluhan dan DP pada `SV26000103578`. Daftar bug di bawah adalah temuan awal.

## Bug
1. BLOKER, bayar hutang supplier gagal: "Data truncated for column 'total_bayar'".
   `app/pmby_hutang_add.php:90-93` mengisi `tblhutang_detail` tanpa `kd_cabang`; `pmby_hutang_add_next.php`
   menjumlah dengan filter `kd_cabang`, hasilnya NULL.
2. Pola yang sama, BELUM diuji: `pmby_piutang_add.php:93`, `pmby_piutang_add_rst.php:93`, `save_penjualan.php:128`.
3. BLOKER UAT: tidak ada tombol untuk menandai keluhan "selesai" di layar servis
   (`_template/panel-kiri-kasir.php` hanya label). Bayar ditolak selama keluhan masih "datang".
   Saat uji, status diubah lewat endpoint `_ajax/update_status_keluhan.php`.
4. Penjualan kredit tersimpan tanpa tanggal jatuh tempo.

5. BLOKER, terima piutang: tombol simpan tetap `disabled`. `_template/_pmby_piutang_list.php:60` memanggil
   `jQuery(...)` sebelum jQuery dimuat (`pmby_piutang_add.php` include baris 282, jQuery baris 311).

   Terbukti di browser: console `jQuery is not defined`.
6. BLOKER, DP servis tidak bisa dipakai: `_ajax/ajax-toggle-boleh-dp.php` 500 karena `include "../config/koneksi.php"`
   (seharusnya `../../config/`). Path salah yang sama: `ajax-batal-dp`, `ajax-catat-dp`, `ajax-get-workorder-details`,
   `ajax-save-mechanic-percentages`, `ajax-save-pickup-details`, `ajax-save-workorder-to-service`,
   `edit_spk_keluhan`, `hapus_spk_keluhan` (delapan berkas ini belum diuji klik).
7. PR tidak bisa disetujui: tidak ditemukan kode yang mengisi `status_pr='approved'` atau `'rejected'`.
   `total_qty` dan `total_estimasi` header PR tetap 0.
8. Pelanggan baru gagal disimpan saat Tipe motor kosong (merek tanpa tipe); pesan errornya kosong karena
   `save_pelanggan_only.php` menutup statement sebelum membaca error.
9. Popup validasi WA menampilkan kode pelanggan di kolom Nama dan "Tidak ada nomor tersimpan", padahal
   `tblpelanggan.telephone` terisi (pelanggan yang baru dibuat).

## Perlu keputusan
- Pembuat PO bisa menyetujui PO sendiri; PO berstatus draft sudah tampil di halaman Buat DO.
- Komplain otomatis masuk ke KM/KACAB urutan pertama di cabang (urut kode karyawan). Di PST: `KRY-00010`,
  jadi `uat_km` tidak melihat komplain baru.
- Kepala Mekanik juga melihat tombol PROSES BAYAR.
- Laporan Kas Masuk/Keluar membaca `tblkas_keluar_masuk`, bukan transaksi kasir.
- Menu Keuangan/Admin `view_transaksi_admin.php` dibuka langsung hanya menampilkan "Transaksi tidak ditemukan".

## Tampilan
- Baris jasa di servis menampilkan kode ("SVS001 SVS001"), bukan nama jasa.

## Keamanan
- Halaman login menampilkan semua nama pengguna.
- Password tersimpan tanpa hash; akun `admin` memakai password 5 karakter.
- Link ngrok publik, dan kredensial admin pernah dibagikan lewat chat.

## Sisa data uji di fm1
- Nota `BL26000030378` masih belum lunas; baris draf `HT26000004255` tertinggal di `tblhutang_detail`.
- PIC komplain uji diubah ke `UAT-KM` / `UAT-KACAB`.
- Nonaktifkan akun sesudah UAT: `fm1:~/backups/uat-nonaktifkan-akun.sql`.
- Backup sebelum UAT: `fm1:~/backups/pre-uat-20261203-fitmotor_dbbengkel.sql.gz`.

## Belum diuji
DP (terhalang bug 6), permintaan dan persetujuan diskon, Ajukan Revisi (tombol hilang sesudah setoran dikirim),
serah terima antar kasir, hitung ulang Stok Min/Maks (mengubah banyak baris, tidak dijalankan), transaksi di menu
Manager/CRM/HRD (menunya sudah dibuka), terima piutang (terhalang bug 5), bayar hutang (terhalang bug 1).

## Data uji tambahan
`CST2612030001` (G 8888 UAT), `SV26000103577` (dibatalkan), `PR202612PST88642` (submitted).

## Lanjutan (fm1 di 2c95375, diuji klik)
Diperbaiki dan lulus: batas DP (tolak tanpa item, di bawah 50%, di atas total), PO hanya dari PR disetujui,
jatuh tempo kredit (`JL26000020151` 2027-01-02), pelanggan baru tanpa Tipe (`CST2612030002`), popup WA.
Data uji baru: `SV26000103579` (DP pending 5.000), `SV26000103580`, draf PO dari `PR202612PST88642`.
Sisa: batas atas DP tanpa diskon/PPN; item servis jemput dan garansi tersimpan tanpa `kd_cabang`;
simpan ulang pelanggan dengan plat lama dan motor kosong mengosongkan data motor.
