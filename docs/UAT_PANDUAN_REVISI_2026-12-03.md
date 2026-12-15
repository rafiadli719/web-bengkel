# Revisi panduan UAT, 2026-12-03

Teks pengganti untuk panduan UAT. Password sengaja tidak ditulis; diberikan langsung ke tiap divisi.

## Mulai di sini: akun uji (cabang PST / Pusat)

| Divisi | Username |
|---|---|
| Customer Service | uat_cs |
| Kepala Mekanik | uat_km |
| Mekanik | uat_mk |
| Kasir | uat_kasir |
| Pengadaan | uat_pengadaan |
| Keuangan | uat_keuangan |
| Manager | uat_manager |
| Kepala Cabang | uat_kacab |
| CRM | uat_crm |
| HRD | uat_hrd |
| Administrator | uat_admin |

## Mulai di sini: data contoh

- Pelanggan: UAT PELANGGAN, HP 089900000001, nopol G9999UAT
- Barang: UATBRG01 "UAT OLI CONTOH" (pokok 50.000, jual 60.000)
- Jasa: SVS001 (40.000)
- Supplier: UATSUP "UAT SUPPLIER"

Jadwal UAT: belum ditentukan. Kontak bantuan: belum ditentukan.

## Kasir

- Pemasukan dan Pengeluaran: ketik beberapa huruf di kolom **Nama Transaksi**, lalu klik salah satu saran.
  Kode akun terisi sendiri.
- Urutan tutup kas: **Kas Akhir** > Simpan Kas Akhir > **Closing** > Lanjut Closing > Lanjut Closing (konfirmasi).
- Setor uang: menu **Setoran Keuangan CS** > isi Nama Pengantar > centang transaksi > submit.
- Servis hanya bisa dibayar kalau semua keluhan selesai: di panel kiri, klik **Ubah status** pada keluhan,
  pilih **Selesai**, lalu **Simpan Perubahan**.
- DP: centang **Servis Mesin Besar / Part Inden (bisa DP)**, muat ulang halaman, klik **Catat DP**, isi nominal.
  Sisanya dibayar lewat **PROSES BAYAR**.

## Pengadaan

- Urutan: Pesanan Pembelian > Submit untuk Approval > Approve > Buat DO dari PO > **Simpan & Terima**
  > Daftar DO > **Buat Invoice**.
- Stok bertambah saat DO diterima. Nota dari DO tidak menambah stok lagi.
- Bayar hutang: pilih supplier, cari, centang faktur, Proses Pembayaran, **Edit Jumlah Bayar** per faktur, simpan.
- Terima piutang: urutan yang sama, mulai dari nomor HP/kode pelanggan.
- Purchase Request: sesudah Submit, Manager atau Admin membuka PR lalu **Setujui PR** atau **Tolak PR**.

## Customer Service: komplain

- Isi nopol, klik kolom lain, tunggu sebentar, lalu pilih **No Service Asli** (wajib).

## Catatan IT

- Hapus butir "Risiko stok dobel": sudah diperbaiki (commit 4430084).
- Tab "Catatan IT" jangan dibagikan ke pengguna divisi.

## Tambahan langkah

- Pelanggan baru: pilih merek yang punya Tipe; Tipe wajib terisi.
- Antrian: Action > Mulai Proses, lalu Action > Tandai Selesai.

