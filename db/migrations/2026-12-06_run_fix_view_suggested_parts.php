<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Memperbaiki view_suggested_parts: dibuat dengan character_set_client latin1 tetapi collation_connection
// utf8mb4_unicode_ci, dan memaksa COLLATE utf8mb4 pada kolom latin1, sehingga SELECT dan mysqldump gagal (ERROR 1253).
// Dibuat ulang memakai CONVERT(... USING utf8mb4), yang sah untuk kolom latin1 maupun utf8mb4.
// Pakai: php 2026-12-06_run_fix_view_suggested_parts.php [up|down]   (down = hapus view; tidak ada definisi lama yang sehat)
error_reporting(E_ALL);
ini_set('display_errors', 1);
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/../../config/koneksi.php';
if (!$koneksi) { echo "Koneksi gagal: " . mysqli_connect_error() . "\n"; exit(1); }
$arah = $argv[1] ?? '';
if (!in_array($arah, ['up', 'down'], true)) { echo "Argumen: up|down\n"; exit(1); }
function qq($sql) { global $koneksi; $r = mysqli_query($koneksi, $sql); if (!$r) { echo "SQL error: " . mysqli_error($koneksi) . "\n"; exit(1); } return $r; }
qq("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
if ($arah === 'down') { qq("DROP VIEW IF EXISTS view_suggested_parts"); echo "DOWN selesai\n"; exit(0); }
qq("CREATE OR REPLACE VIEW view_suggested_parts AS
 SELECT m.kode_temuan AS kode_temuan, mt.nama_temuan AS nama_temuan, m.noitem AS kode_barang, i.namaitem AS nama_barang,
        i.hargajual AS harga_jual, i.quantity AS stok, i.jenis AS kategori, m.is_primary AS is_primary,
        m.prioritas AS prioritas, m.qty_default AS qty_default, m.keterangan AS keterangan,
        CASE WHEN i.quantity > 5 THEN 'ready_stock' WHEN i.quantity > 0 THEN 'stok_terbatas' ELSE 'indent' END AS status_stok
   FROM tbmaster_temuan_barang_mapping m
   JOIN tbmaster_temuan mt ON CONVERT(m.kode_temuan USING utf8mb4) = CONVERT(mt.kode_temuan USING utf8mb4)
   JOIN tblitem i ON CONVERT(m.noitem USING utf8mb4) = CONVERT(i.noitem USING utf8mb4)
  WHERE m.status_aktif = 1 AND i.statusitem <> 0
  ORDER BY m.kode_temuan, m.is_primary DESC, m.prioritas");
$r = qq("SELECT COUNT(*) FROM view_suggested_parts");
echo "UP selesai, baris view: " . mysqli_fetch_row($r)[0] . "\n";
