<?php
require_once __DIR__ . '/db_secret.php'; // fm_db_pass()
	// Local XAMPP Database Configuration for Testing
	require_once __DIR__ . '/security_bootstrap.php'; // pengaman umum: cookie sesi, header, tolak POST lintas-origin
	require_once __DIR__ . '/sql_safe.php'; // fm_sql_str / fm_sql_num
	// Suppress connection warnings
	error_reporting(E_ERROR | E_PARSE);
	ini_set('display_errors', 0);

	$envBootstrap = __DIR__ . '/db_env.php';
	if (is_file($envBootstrap)) { include $envBootstrap; }
	mysqli_report(MYSQLI_REPORT_OFF);
	$DB_HOST = getenv('DB_HOST') ?: 'localhost';
	$DB_USER = getenv('DB_USER') ?: 'fitmotor_LOGIN';
	$DB_PASS = fm_db_pass();
	$DB_NAME = getenv('DB_NAME') ?: 'fitmotor_dbbengkel';
	$koneksi = @mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
	if ($koneksi) {
		@mysqli_set_charset($koneksi, 'latin1');
		// Set session variable untuk harga per cabang di view_cari_item
		if (!empty($_SESSION['_cabang'])) {
			$_kd_f = mysqli_real_escape_string($koneksi, $_SESSION['_cabang']);
			@mysqli_query($koneksi, "SET @kd_cabang_filter = '$_kd_f'");
		}
	}
	// Izin halaman Data Master (barang, pelanggan, supplier, dst.)
	if ($koneksi && is_file(__DIR__ . '/../app/_include_izin_halaman_master.php')) {
		require_once __DIR__ . '/../app/_include_izin_halaman_master.php';
		fm_jaga_halaman_master($koneksi);
	}
	// Helper kop dokumen per cabang (fm_kop_query)
	if (is_file(__DIR__ . '/kop_cabang.php')) { require_once __DIR__ . '/kop_cabang.php'; }
	if (mysqli_connect_errno()){
		// Don't output HTML errors - let calling script handle it
		// echo "Koneksi database gagal : " . mysqli_connect_error();
		// exit;
	}
?>
