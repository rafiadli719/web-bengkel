<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
// Hash password (password_hash) butuh minimal 60 karakter. Pastikan tbuser.password VARCHAR(255).
// Pakai: php 2026-12-06_run_tbuser_password_len.php [up|down]
// down: tidak mengecilkan kolom (akan memotong hash); hanya mencetak ukuran sekarang.
error_reporting(E_ALL);
ini_set('display_errors', 1);
mysqli_report(MYSQLI_REPORT_OFF);
require_once __DIR__ . '/../../config/koneksi.php';
if (!$koneksi) { echo "Koneksi gagal: " . mysqli_connect_error() . "\n"; exit(1); }
$arah = $argv[1] ?? '';
if (!in_array($arah, ['up', 'down'], true)) { echo "Argumen: up|down\n"; exit(1); }
$r = mysqli_query($koneksi, "SELECT CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tbuser' AND COLUMN_NAME = 'password'");
$c = $r ? mysqli_fetch_assoc($r) : null;
if (!$c) { echo "Kolom tbuser.password tidak ditemukan\n"; exit(1); }
echo "Ukuran sekarang: " . $c['CHARACTER_MAXIMUM_LENGTH'] . "\n";
if ($arah === 'down') { echo "DOWN: tidak ada perubahan (mengecilkan kolom akan memotong hash)\n"; exit(0); }
if ((int) $c['CHARACTER_MAXIMUM_LENGTH'] >= 255) { echo "Sudah cukup, tidak ada perubahan\n"; exit(0); }
$null = $c['IS_NULLABLE'] === 'YES' ? 'NULL' : 'NOT NULL';
if (!mysqli_query($koneksi, "ALTER TABLE tbuser MODIFY `password` VARCHAR(255) $null")) { echo "SQL error: " . mysqli_error($koneksi) . "\n"; exit(1); }
echo "UP selesai: tbuser.password VARCHAR(255)\n";
