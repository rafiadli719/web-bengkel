# PRD (DRAFT) — Kelompok Fitur "Harga Jual"

Tanggal: 2026-12-08. Status: draft untuk dilengkapi Novian. Belum ada kode yang diubah.
Asal: tanggapan management 7 Des 2026, poin 1, 2, 3 ("satu rangkaian, jadikan satu kelompok fitur").
Sumber data: FITMOTOR APP.mdb (query dan tabel Access), DB lokal `fitmotor_dbbengkel`, kode `app/`.

## 1. Tujuan

Satu kelompok fitur untuk seluruh siklus harga: hitung acuan harga beli, hitung harga jual dari margin, klasifikasi status harga (8 kategori), review, dan update harga. Syarat dari management: alur hitung dan update harga beli/jual **100% sama** dengan yang berjalan sekarang di Access.

Termasuk: Cek Harga (poin 1, sudah ada), harga jual dari 4 pembelian terakhir + margin (poin 2), status harga 8 kategori + update harga (poin 3).
Di luar cakupan: Moving Average / HPP persediaan (jalur terpisah), voucher, stok opname.

## 2. Alur dan rumus di Access (acuan, sumber kebenaran)

### 2.1 Acuan harga beli
- Per item, ambil harga beli net (`HRGNET`) dari 4 pembelian terakhir (query `BELI_PERITEM_TERAKHIR / KEDUA / KETIGA / KEEMPAT_TERAKHIR_SOURCE`, digabung di `CEK_PEMBELIAN_SOURCE`).
- `MAKS` = nilai tertinggi dari empat harga itu. `ACUAN_PKK = IIf(MAKS = 0, HargaPokok, MAKS)`.
- Hanya item aktif: `NoItem <> '-'`, `STATUSITEM = '1'`, `STATUSPRODUK = '1'`.

### 2.2 Harga jual
`HRG_JUAL = BULAT * Round((ACUAN_PKK * MARGIN) / BULAT + 0.49) + MARGINPLUS`, ditambah nilai jasa untuk item berjasa.
- `MARGIN`, `MARGINPLUS`, `BULAT` diambil per `JENIS` dari tabel `HARGA_JUAL`.
- Nilai Access (per JENIS): AKIGEN 1.10/5000/1000, BAUDMU 1.40/500/500, IMITAS 1.28/0/500, KTNMNM 1.25/0/500, OLIGEN 1.10/1000/1000, ORISIN 1.15/0/500, VARIAS 1.70/0/500, NOSTOK 1.05/0/500.
- Nilai jasa per tag nama item, tabel `HARGA_JUAL_PLUSJASA`: (PK) 7000, (PS) 9000, (PB) 12000, (PC) 4000, BARANG 0.
- Catatan: `Round` Access memakai pembulatan bankir (setengah ke genap). Karena ada `+0.49`, hasilnya praktis pembulatan ke atas. Implementasi harus diuji dengan vektor uji dari data riil, jangan memakai `round()` PHP begitu saja.

### 2.3 Status harga (8 kategori)
Dibandingkan: `HargaPokok` dan `HargaJual` saat ini di item, melawan `ACUAN_PKK` dan `HRG_JUAL` hasil hitung. Urutan evaluasi (query `CEK_PEMBELIAN_HRGJUAL`):

| Urutan | Kondisi | Status |
|---|---|---|
| 1 | HargaJual kosong atau 0 | 2. UPDATE HRG JUAL NAIK |
| 2 | ACUAN > HargaPokok dan HRG_JUAL > HargaJual | 1. UPDATE HRG JUAL NAIK & HRG POKOK NAIK |
| 3 | ACUAN = HargaPokok dan HRG_JUAL > HargaJual | 2. UPDATE HRG JUAL NAIK |
| 4 | HargaPokok = 0, atau (ACUAN > HargaPokok dan HRG_JUAL = HargaJual) | 3. UPDATE HRG POKOK NAIK |
| 5 | ACUAN < HargaPokok dan HRG_JUAL > HargaJual | 4. UPDATE HRG JUAL NAIK & HRG POKOK TURUN |
| 6 | ACUAN < HargaPokok dan HRG_JUAL < HargaJual | 5. UPDATE HRG JUAL TURUN & HRG POKOK TURUN |
| 7 | ACUAN = HargaPokok dan HRG_JUAL < HargaJual | 6. UPDATE HRG JUAL TURUN |
| 8 | ACUAN < HargaPokok dan HRG_JUAL = HargaJual | 7. UPDATE HRG POKOK TURUN |
| 9 | selain itu | 8. OK HRG POKOK & HRG JUAL |

Daftar kerja: `CEK_PEMBELIAN_NAIK` (status 1-4) dan `CEK_PEMBELIAN_TURUN` (status 4-7). Status 4 muncul di kedua daftar. Form update: `FR_UPDATE_HARGA_TURUN`, `FRM_UPDATEITEM_CARI`. Cek tambahan: `HARGA_JUAL_SALAH` (HargaPokok > HargaJual).

## 3. Kondisi di web saat ini

| Komponen | Kondisi | Masalah |
|---|---|---|
| Cek Harga `app/cek-harga.php` | Ada, baca saja, harga per cabang (`tblitem_harga_cabang`, fallback `tblitem`) | Status harga belum tampil. |
| Master margin `tbhargajual` (halaman `margin_jual*.php`) | Ada, 10 baris | **Semua `margin` = 1.0.** Kolom bertipe `decimal(10,1)`, tidak bisa menyimpan 1.28 atau 1.15. Ada baris sampah (`DUMMYQA`, AKIGEN margin 999999999.9). Tidak ada kode yang memakainya untuk menghitung harga. |
| `tbharga_jual_rules` | Ada, kosong | Tidak dipakai. Duplikat `tbhargajual`. |
| Harga Plus Jasa | Tidak ada tabel di DB web | Tabel Access `HARGA_JUAL_PLUSJASA` tidak ikut termigrasi. |
| `tbstatus_harga` | 8 label sama dengan Access, plus 1 baris `DUMMYQA` | Hanya master label, tidak ada logika klasifikasi. |
| Alarm Harga Beli | Trigger `trg_alarm_harga_beli` (AFTER INSERT `tblpembelian_detail`) mengisi `alarm_harga_beli`. Halaman `alarm-harga-beli.php` untuk review. | Membandingkan harga beli lama dan baru dengan ambang 5% naik / 10% turun (`tb_master_threshold_harga`). Ambang itu **tidak ada di Access**. Label klasifikasi berbeda dari 8 status Access. Acuan hanya pembelian terakhir, bukan MAKS dari 4. |
| Update harga | Belum ada alur "terapkan harga hasil hitung" | Harga jual masih diubah manual. |

## 4. Selisih Access vs web (daftar yang harus ditutup)

1. Acuan MAKS 4 pembelian terakhir belum ada.
2. Rumus harga jual belum ada.
3. Data margin web salah (semua 1.0) dan kolom tidak cukup presisi.
4. Tabel Plus Jasa hilang.
5. Klasifikasi 8 status belum ada (hanya alarm berbasis ambang persen).
6. Alur update harga (naik/turun, per cabang) belum ada.
7. Cek Harga belum menampilkan status harga.
8. Dua tabel margin (`tbhargajual`, `tbharga_jual_rules`) dan sampah uji perlu dirapikan.

## 5. Temuan di Access yang perlu keputusan

- Query `CEK_PEMBELIAN_STATUS_X` memakai nilai jasa yang ditulis langsung: (PK) +5000, (PS) +7000, (PB) +10000, (C) +1500. Tabel `HARGA_JUAL_PLUSJASA` berisi (PK) 7000, (PS) 9000, (PB) 12000, (PC) 4000. Dua sumber ini beda. Mana yang dipakai di operasional sekarang?
- Pembulatan `Round` bankir di Access (lihat 2.2).
- Ada varian query "per supplier" (`BELI_PERITEM_PERSUPLIER_*`). Belum jelas dipakai untuk acuan atau hanya laporan.

## 6. Pertanyaan untuk Novian

1. Apa arti "otomatis" pada poin 2? (a) harga jual berubah sendiri saat pembelian masuk, (b) sistem hanya menghitung usulan lalu staf menyetujui (alur Access sekarang), atau (c) lainnya.
2. Ambang 5% / 10% pada alarm web tetap dipertahankan, atau diganti 8 status Access saja?
3. Siapa yang boleh menerapkan update harga (pengadaan pusat atau tiap cabang)? Apakah harga berlaku per cabang atau seragam?
4. Nilai jasa mana yang benar (lihat bagian 5)?
5. Acuan 4 pembelian terakhir: lintas semua supplier, atau per supplier?
6. Item "Cek Harga" yang butuh status harga: seluruh 8 status, atau hanya naik/turun/OK?

## 7. Usulan lingkup dan fase (bila PRD disetujui)

- Fase A, data: perbaiki tipe kolom margin, muat ulang margin dan Plus Jasa dari Access, hapus baris sampah, satukan ke satu tabel.
- Fase B, mesin hitung: fungsi acuan, harga jual, dan klasifikasi 8 status. Diuji terhadap hasil query Access pada item yang sama (vektor uji, hasil harus identik).
- Fase C, layar: daftar naik/turun, review, terapkan harga (dengan log siapa dan kapan), status harga di Cek Harga.
- Fase D, integrasi: hubungkan dengan alarm yang ada, atau gantikan, sesuai jawaban nomor 2.

Syarat selesai: hasil web identik dengan Access untuk sampel item dari tiap JENIS, termasuk item berjasa dan item dengan MAKS = 0.
