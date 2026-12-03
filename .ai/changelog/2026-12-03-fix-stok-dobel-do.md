# 2026-12-03: stok dobel antara Penerimaan (DO) dan nota pembelian

## Fixed
- PO yang sudah punya DO masih bisa dibuatkan nota lewat Pembelian > Dari PO tanpa nomor DO, sehingga stok
  masuk dua kali (`do_from_po.php` sudah menambah stok, lalu nota menambah lagi).
- Sekarang nota tanpa nomor DO untuk PO ber-DO ditolak di `pembelian_add.php` dan `pembelian_add_rst.php`.
  Tombol "Proses Pembelian" di Dari PO mengarah ke Daftar DO.
- Daftar DO > Buat Invoice sekarang memuat sisa barang DO beserta harga dan cara bayar dari PO.
  Nomor DO dicatat di baris sementara (`tblpembelian_detail.id_inv`) supaya tidak hilang sesudah logout.
- Alert "Qty Invoice melebihi Qty Terima DO" dulu membuat halaman fatal error (PHP 8); sekarang tampil.

## Added
- `app/_include_po_do_guard.php`.

## Uji
- Lokal, HTTP, akun uji CIKDITIRO: ditolak di jalur lama, nota dari DO tidak menambah stok, PO tanpa DO tetap
  dimuat, baris tertinggal sesudah logout ditolak. Data uji dihapus. Belum diuji klik di browser.

## Known issues
- PO yang barangnya sudah diterima lewat DO tetap `status='0'`, jadi tetap tampil di Dari PO.
- Penjaga membaca `tbldelivery_order_header`; database yang memakai `tbldo_header` tidak terlindungi.
