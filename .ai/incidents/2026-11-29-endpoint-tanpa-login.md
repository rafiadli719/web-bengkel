# Sapuan endpoint tanpa login (2026-11-29, lokal, commit ff994ca)

## Kesimpulan
KRITIS. 100 file di `app/` (di luar `_archive`) yang MENULIS data tidak punya cek login.

Paling berbahaya (dibaca dari kode):
- `app/user_edit_proses.php`: ganti nama, password, dan level user mana pun.
- `app/profile_proses.php`: upload file tanpa cek ekstensi ke `file_upload/` dengan nama asli. Nginx lokal menjalankan `.php` di folder mana pun, jadi ini jalan ke eksekusi kode.
- `app/user_del.php`, `app/cabang_del.php`, `app/pelanggan_del.php`: hapus lewat GET.
- `app/fix_trigger_error.php`: POST `drop_trigger` menghapus trigger database.
- `.htaccess` (termasuk `app/_archive/.htaccess`) tidak berlaku di nginx.
- `file_upload/` dilayani publik (file ABSENSI menjawab 200) dan 35 file di dalamnya masuk git.

## Cara dan batas
- Statis: 1290 file PHP di `app/`; guard dicari di file dan include-nya (kedalaman 3). `config/koneksi.php` bukan guard.
- HTTP tanpa cookie: 438 file yang tidak cocok pola tulis. 364 menjawab 302, 63 menjawab 200, sisanya 401/403.
- Satu penulis dipanggil dengan kunci yang tidak ada (`penjualan_batal.php`, 0 baris): dieksekusi tanpa login.
- Penulis lain TIDAK dipanggil. Eksploit upload TIDAK diuji.
- Pola `if (empty(session)) {redirect} else {...}` (410 file): tidak ada penulisan di luar blok; 7 file masih menjalankan query di luar blok.
- Upload tanpa guard: `profile_proses.php`, dua di `_archive`, `_keuangan/kasir/process_pengadaan_verification.php` (ekstensi dibatasi).
- Deteksi pemakai = pencarian nama file di PHP/JS. "Tanpa pemakai" perlu dicek ulang sebelum dihapus.
- fm1 dan produksi belum diperiksa.
- Belum disapu: `api/`, folder lain di root, dan 62 file `app/` yang koneksinya tidak terdeteksi (sebagian besar `_archive` dan library).

## Penulis yang masih dipakai (91)
- `app/cabang_del.php` <- cabang.php
- `app/cabang_edit_proses.php` <- cabang_edit.php
- `app/cabang_tipe_del.php` <- cabang_tipe.php
- `app/cabang_tipe_edit_proses.php` <- cabang_tipe_edit.php
- `app/desa_del.php` <- desa.php
- `app/desa_edit_proses.php` <- desa_edit.php
- `app/edit_bayar_hutang_proses.php` <- edit_bayar_hutang.php
- `app/edit_bayar_piutang_proses.php` <- edit_bayar_piutang.php
- `app/function_servis.php` <- ajax-save-service.php, koneksi_komplain.php, helper-functions.php
- `app/hapus_bayar_hutang.php` <- _pmby_hutang_list_cetak.php, _pmby_hutang_list_next.php, pmby_hutang_add_next1.php
- `app/hapus_bayar_piutang.php` <- _pmby_piutang_list_cetak.php, _pmby_piutang_list_next.php
- `app/helper-functions.php` <- ajax-catat-dp.php, function_servis.php, lap_komisi_mekanik.php
- `app/hjual_jasa_edit_proses.php` <- hjual_jasa_edit.php
- `app/kab_del.php` <- kab.php
- `app/kab_edit_proses.php` <- kab_edit.php
- `app/kas_keluar_del.php` <- kas_keluar.php
- `app/kas_keluar_edit_proses.php` <- kas_keluar_edit.php
- `app/kas_keluar_proses.php` <- kas_keluar_add.php
- `app/kas_masuk_del.php` <- kas_masuk.php
- `app/kas_masuk_edit_proses.php` <- kas_masuk_edit.php
- `app/kas_masuk_proses.php` <- kas_masuk_add.php
- `app/kec_del.php` <- kec.php
- `app/kec_edit_proses.php` <- kec_edit.php
- `app/kendaraan_del.php` <- kendaraan.php, kendaraan_rst.php
- `app/kendaraan_edit_proses.php` <- kendaraan_edit.php
- `app/keping_del.php` <- keping.php
- `app/keping_edit_proses.php` <- keping_edit.php
- `app/margin_jual_edit_proses.php` <- margin_jual_edit.php
- `app/mekanik_level_del.php` <- mekanik_level.php
- `app/mekanik_level_edit_proses.php` <- mekanik_level_edit.php
- `app/motor_kategori_del.php` <- motor_kategori.php
- `app/motor_kategori_edit_proses.php` <- motor_kategori_edit.php
- `app/motor_pabrik_del.php` <- motor_pabrik.php
- `app/motor_pabrik_edit_proses.php` <- motor_pabrik_edit.php
- `app/motor_tipe_del.php` <- motor_tipe.php
- `app/motor_tipe_edit_proses.php` <- motor_tipe_edit.php
- `app/motor_warna_del.php` <- motor_warna.php
- `app/motor_warna_edit_proses.php` <- motor_warna_edit.php
- `app/pelanggan_awal_piutang_save.php` <- pelanggan_awal_piutang.php
- `app/pelanggan_del.php` <- pelanggan.php, pelanggan_rst.php
- `app/pelanggan_edit_proses.php` <- pelanggan_edit.php
- `app/pembelian_batal.php` <- pembelian_add.php, pembelian_add_rst.php
- `app/penjualan_batal.php` <- penjualan_add.php, penjualan_add_rst.php
- `app/pesanan_pembelian_batal.php` <- pesanan_pembelian_add.php, pesanan_pembelian_add_rst.php
- `app/pesanan_penjualan_batal.php` <- _pesanan_penjualan_cab_lainnya.php, _pesanan_penjualan_lainnya.php, pesanan_penjualan_add.php
- `app/pmby_hutang_batal.php` <- _pmby_hutang_button_next.php
- `app/pmby_piutang_batal.php` <- _pmby_piutang_button_next.php
- `app/profile_proses.php` <- profile.php
- `app/prop_del.php` <- prop.php
- `app/prop_edit_proses.php` <- prop_edit.php
- `app/proses-add-detail/penjualan.php` <- menu_config.php, penjualan_add.php, penjualan_add_next.php
- `app/sales_del.php` <- sales.php
- `app/sales_edit_proses.php` <- sales_edit.php
- `app/save-no-servis-jemput.php` <- input_pelanggan_awal.php, pelanggan_add_enhanced.php, pelanggan_add_servis.php
- `app/save_akun_kas.php` <- akun_kas_add.php
- `app/save_cabang.php` <- cabang_add.php
- `app/save_cabang_tipe.php` <- cabang_tipe_add.php
- `app/save_desa.php` <- desa_add.php
- `app/save_hjual_jasa.php` <- hjual_jasa_add.php
- `app/save_kab.php` <- kab_add.php
- `app/save_kec.php` <- kec_add.php
- `app/save_kel_akun.php` <- kelompok_akun_add.php
- `app/save_keping.php` <- keping_add.php
- `app/save_mekanik_level.php` <- mekanik_level_add.php
- `app/save_motor_kategori.php` <- motor_kategori_add.php
- `app/save_motor_pabrik.php` <- motor_pabrik_add.php
- `app/save_motor_tipe.php` <- motor_tipe_add.php
- `app/save_motor_warna.php` <- motor_warna_add.php
- `app/save_pembelian.php` <- pembelian_add_next_rst.php
- `app/save_penjualan.php` <- penjualan_add_next_rst.php
- `app/save_penjualan_h.php` <- cari_pelanggan_jl.php, cari_pelanggan_jl_rst.php
- `app/save_pesanan_pembelian.php` <- pesanan_pembelian_add_next_rst.php
- `app/save_pesanan_penjualan.php` <- pesanan_penjualan_add_next_rst.php
- `app/save_pesanan_penjualan_h.php` <- cari_pelanggan_jl_pesan_rst.php
- `app/save_prop.php` <- prop_add.php
- `app/save_sub_akun.php` <- sub_akun_add.php
- `app/servis_hapus_jemput_paket.php` <- _servis_add_jemput_detail_servis.php
- `app/servis_hapus_paket_byr.php` <- _servis_byr_detail_servis.php
- `app/servis_hapus_paket_garansi.php` <- _servis_garansi_detail_servis.php
- `app/so-item-keluar-batal.php` <- so-item-keluar-rst.php
- `app/so-item-masuk-batal.php` <- so-item-masuk-rst.php
- `app/status_harga_edit_proses.php` <- status_harga_edit.php
- `app/stok_keluar_batal.php` <- stok_keluar_add.php, stok_keluar_add_rst.php
- `app/stok_masuk_batal.php` <- stok_masuk_add.php, stok_masuk_add_rst.php
- `app/user_del.php` <- user.php
- `app/user_edit_proses.php` <- user_edit.php
- `app/wo_batal.php` <- paket_add.php, paket_add_rst.php
- `app/wo_hapus_brg.php` <- _wo_brg_detail.php
- `app/wo_hapus_brg_detail.php` <- _wo_brg_detail_edit.php
- `app/wo_hapus_jasa.php` <- _wo_jasa_detail.php
- `app/wo_hapus_jasa_detail.php` <- _wo_jasa_detail_edit.php

## Penulis tanpa pemakai terdeteksi (9)
- `app/check_database_structure.php`
- `app/database_migration_custom_items.php`
- `app/database_update_optimizer.php`
- `app/db_update_procurement.php`
- `app/paket_edith_proses.php`
- `app/pelanggan_kategori_edit_proses.php`
- `app/run_migration_history_service.php`
- `app/save_pelanggan_kategori.php`
- `app/save_pmby_piutang_h.php`

## Pembaca tanpa login, masih dipakai (18)
- `app/_ajax/ajax-search-barang.php` <- tab-item-barang-redesign.php
- `app/_ajax/ajax-search-jasa.php` <- tab-item-jasa-redesign.php
- `app/_keuangan/kasir/includes/super_admin_task_reminder.php` <- sidebar.php
- `app/cari_kab.php` <- desa_add.php, desa_edit.php, kec_add.php
- `app/cari_kec.php` <- desa_add.php, desa_edit.php, kec_edit.php
- `app/cari_kel.php` <- kec_edit.php
- `app/funcion_wo.php` <- paket_add.php, paket_add_rst.php
- `app/function_kas.php` <- kas_keluar_add.php, kas_masuk_add.php
- `app/function_pembelian.php` <- pembelian_add.php, pembelian_add_rst.php, pembelian_cab_add_proses.php
- `app/function_penjualan.php` <- penjualan_add.php, penjualan_add_rst.php, penjualan_cab_add_proses.php
- `app/function_pesanan_pembelian.php` <- pesanan_pembelian_add.php, pesanan_pembelian_add_rst.php
- `app/function_pesanan_penjualan.php` <- penjualan_mitra_add.php, pesanan_penjualan_add.php, pesanan_penjualan_add_rst.php
- `app/function_pmby_hutang.php` <- pmby_hutang_add.php
- `app/function_pmby_piutang.php` <- pmby_piutang_add.php, pmby_piutang_add_rst.php, save_pmby_piutang_h.php
- `app/function_stok_keluar.php` <- so-item-keluar-rst.php, stok_keluar_add.php, stok_keluar_add_rst.php
- `app/function_stok_masuk.php` <- item_masuk_otomatis_rst.php, so-item-masuk-rst.php, stok_masuk_add.php
- `app/so-item-masuk-struk.php` <- so-keluar-add-cetak.php, so-masuk-add-cetak.php
- `app/sp-ambil-motor.php` <- servis-reguler.php

## Pembaca tanpa pemakai terdeteksi (1)
- `app/fix_trigger_error.php`

## Usulan perbaikan (belum dikerjakan)
1. Satu helper `config/require_login.php` (401 lalu `exit`), dipasang di semua penulis dan pembaca yang masih dipakai.
2. File tanpa pemakai dan skrip migrasi/perbaikan dipindah keluar dari folder web.
3. `profile_proses.php`: cek login, hanya user sendiri, ekstensi gambar, nama file acak.
4. Nginx: tolak eksekusi PHP di `file_upload/`, tolak akses `_archive/`.
5. Sesudahnya: cek hak akses per peran (login saja belum cukup untuk `user_edit_proses.php`).
