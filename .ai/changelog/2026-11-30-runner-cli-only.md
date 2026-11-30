# 2026-11-30: runner hanya bisa dijalankan dari CLI

## Fixed
- Semua `.php` di `db/` dan `scripts/` menjawab 404 bila dipanggil lewat web.

## Changed
- Migrasi tidak bisa lagi dijalankan lewat browser. Di shared hosting pakai terminal atau cron sekali jalan:
  `php /path/db/migrations/<runner>.php up`.

## Removed
- `app/cabang_edit.php.before_patch` (salinan lama yang bisa dibaca lewat web).
