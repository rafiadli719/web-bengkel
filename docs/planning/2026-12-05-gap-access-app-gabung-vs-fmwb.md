# Gap fitur Access (APP, GABUNG, FITMOTOR) vs FM Web Base

Tanggal: 2026-12-05. Status: analisa saja, belum ada kode yang diubah.

## Sumber dan batas keyakinan

- `D:/BENGKEL 2.0/FITMOTOR APP.mdb` (74 form, 10 report, 288 query)
- `D:/BENGKEL 2.0/FITMOTOR GABUNG.mdb` (27 form, 249 query)
- `D:/BENGKEL 2.0/FITMOTOR.mdb` (2 form menu, 4 report info yang juga ada di APP)
- Web: `app/menu_config.php` dan pencarian kode (`git grep`).

Dibaca dengan mdbtools: nama form/report/query, SQL query, dan potongan teks form. Isi form, tombol, dan VBA
tidak dibaca utuh. Label **BELUM** berarti tidak ditemukan di kode, belum diuji di browser.

## 1. Belum ada di web

| No | Fitur Access | Jejak di Access | Kondisi web |
|----|--------------|-----------------|-------------|
| 1 | Cek Harga Barang/Jasa | `FRM_CEKHARGA_CARI`, `FRM_CEKHARGA_BARANG`; filter nama/kode, barang/jasa, kategori, status harga, status stok | Tidak ada halaman cek harga |
| 2 | Hitung harga jual dari acuan pembelian | `CEK_PEMBELIAN_SOURCE`, `HARGA_JUAL`, `HARGA_JUAL_PLUSJASA` | Master `margin_jual.php` dan `hjual_jasa.php` ada, tetapi tidak ditemukan kode yang memakainya untuk menghitung harga jual; `hargajual` massal hanya masuk lewat sinkron Access |
| 3 | Status harga 8 kategori (naik/turun/OK) dan update harga | `CEK_PEMBELIAN_HRGJUAL`, `FRM_UPDATEITEM_CARI/DETAIL`, `FR_UPDATE_HARGA_TURUN`, `FR_UPDATE_HRGPOKOK_NOL`, `HARGA_JUAL_SALAH` | Hanya `alarm-harga-beli.php` (review alarm). Sama dengan G1 dan G2 di gap docx |
| 4 | Info ganti oli berikutnya | `RPT_INFO_GANTI_OLI`, `GANTI_OLI_STATISTIK`, `FR_REMINDER_JADWAL_SERVIS`, `REMINDER_HARI_ITEM` | Tidak ditemukan |
| 5 | Info pajak motor jatuh tempo | `RPT_INFO_PAJAK_MOTOR`, `JATUH_TEMPO_PAJAK` | Tidak ditemukan |
| 6 | Pengingat tune up / pelanggan 90-180 hari tidak kembali | `RPT_INFO_TUNEUP_*`, `PELANGGAN_BELUM_TUNEUP`, `FR_PENGINGATSERVIS_CARI` | Tidak ditemukan halaman pengingat |
| 7 | Voucher gratis cuci motor (berlaku 5 hari, varian 89 ribu) | `FR_GRATIS_CUCI_MOTOR`, `RPT_GRATIS_CUCI_MOTOR`, `CUCI_MOTOR` | Hanya muncul sebagai jasa; tidak ditemukan daftar/cetak voucher |
| 8 | Daftar motor promo | `FR_DAFTAR_MOTOR_PROMO` | Tidak ditemukan |
| 9 | Input advisor per nota servis dan insentif advisor | `FRM_INPUT_ADVISOR`, `TBLService_Advisor`, `INSENTIF_JUAL_SERVIS_ADVISOR_*` | Kata advisor hanya di sinkron dan `lap_profit_insentif.php`; tidak ditemukan input |
| 10 | Export nomor WA ke Google Contacts | `FR_NOMOR_WA_GCONTACT_DEPAN`, `NOMOR_WA_*` | Tidak ditemukan |
| 11 | Laba rugi / hitung HPP | `FR_LABARUGI_HITUNG_HPP`, `LABARUGI_*` | Hanya laba penjualan dan laba insentif; HPP kini Moving Average, laba rugi belum ada |
| 12 | Upload hasil stok opname dari file | `FR_UPLOAD_STOK_OPNAM`, `FR_DOWNLOAD_STOK_OPNAM`, `EXPORT_CSV_STOK_OPNAM` | Upload file opname tidak ditemukan |
| 13 | Buat data opname barang tidak laku | `FR_BUATDATA_STOK_OPNAM_TIDAKLAKU`, `STOK_OPNAM_DATA_TIDAKLAKU` | Tidak ditemukan sebagai acuan opname |

## 2. Ada sebagian, perlu dicocokkan

| Fitur Access | Web | Yang belum pasti |
|--------------|-----|------------------|
| Tipe member dari frekuensi (>=6 GOLD, >=3 SILVER, per nomor telepon) | `_include_kategori_member.php`, `member-loyalty-program.php` | Apakah aturan hitungnya sama |
| Statistik item per minggu/bulan | `rencana_order.php`, `procurement_dashboard.php`, min/max | Tampilan statistik per item |
| Insentif mekanik/admin per siklus | `lap_komisi_mekanik.php`, `lap_profit_insentif.php` | Pembagian per siklus dan admin |
| Cek dan perbaiki mekanik kosong/salah | planning integrasi Cek Mekanik 2026-10-01 | Halaman tidak ditemukan |
| Daftar nota servis kosong (admin) | `laporan-cancel-servis.php` | Beda fungsi atau tidak |
| Update supplier item massal | edit supplier/item satu per satu | Fitur massal tidak ditemukan |
| Piutang antar cabang | modul antar cabang, laporan piutang | Tampilan khusus antar cabang |
| Cek data kinerja (`FR_CEK_DATA_KINERJA`) | tidak ditemukan dengan nama itu | Isi form belum dibaca |

## 3. Sudah ada

History kendaraan (`kendaraan-history.php`), cari pelanggan/kendaraan, input garapan, penawaran, nota
komplain (modul komplain), rencana order, min/max, penyesuaian stok manual dan otomatis, surat jemput/ambil
motor (`sp-ambil-motor.php`), kartu stok, harga pokok dan stok semua cabang di `barang_rst.php`.

## 4. Usul tidak dipindah

Form upload master/order/jual antar database Access, FIFO kosong dan HPPSTS (diganti Moving Average),
objek `X_*`, `*_LAMA`, `*_TRIAL`, `*_TEMP`.

## Rumus cek harga di Access

- `ACUAN_PKK` = nilai `MAKS` dari harga beli net 4 pembelian terakhir; jika 0, pakai Harga Pokok master.
- `HRG_JUAL` = `BULAT * Round((ACUAN_PKK * MARGIN) / BULAT + 0.49) + MARGINPLUS`, ditambah
  `HARGA_JUAL_PLUSJASA.NILAI` untuk item berjasa. `MARGIN`, `MARGINPLUS`, `BULAT` per jenis barang.
- Ada juga teks query yang menambah nominal untuk nama berakhiran (PK)/(PS)/(PB)/(C). Query asalnya belum
  dipastikan; cek sebelum dipakai.

## Usulan urutan

1. Fungsi acuan harga dan halaman Cek Harga (fitur 1-3). Butuh keputusan K-1 dan K-2 di
   `GAP_KEBUTUHAN_DOCX_VS_FMWB_2026-10-13.md`. Halaman Cek Harga baca-saja (harga jual, stok) tidak menunggu.
2. Pengingat pelanggan: ganti oli, tune up, pajak (4-6). Interval oli butuh K-4.
3. Opname: upload file dan acuan barang tidak laku (12-13).
4. Advisor, voucher cuci, motor promo, export kontak (7-10).
5. Laba rugi (11), sesudah COA.
