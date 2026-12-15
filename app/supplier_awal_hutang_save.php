<?php
require_once __DIR__ . '/../config/sql_safe.php'; // fm_sql_str / fm_sql_num
	include "../config/koneksi.php";
	require_once __DIR__ . '/_include_guard_master.php'; guardMasterWrite($koneksi, 'supplier_write');

	date_default_timezone_set('Asia/Jakarta');
	$waktuaja_skr=date('h:i');
	function ubahformatTgl($tanggal) {
		$pisah = explode('/',$tanggal);
		$urutan = array($pisah[2],$pisah[1],$pisah[0]);
		$satukan = implode('-',$urutan);
		return $satukan;
	}
    
	$txttglpesan = fm_sql_str(ubahformatTgl($_POST['id-date-picker-1'])); 	    
	$txtkd= mysqli_real_escape_string($koneksi, $_POST['txtkd']);
	$txtsaldo= mysqli_real_escape_string($koneksi, $_POST['txtsaldo']);
	//$txtnote= mysqli_real_escape_string($koneksi, $_POST['txtnote']);    
    
//	mysqli_query($koneksi,"INSERT INTO tbsaldo_hutang 
//                            (nosupplier, tanggal, saldo_awal, keterangan) 
//                            VALUES 
//                            ('$txtkd','$txttglpesan','$txtsaldo','$txtnote')");

	mysqli_query($koneksi,"UPDATE tblsupplier 
                            SET saldoawal='$txtsaldo', pertanggal='$txttglpesan' 
                            WHERE nosupplier='$txtkd'");
								
	echo"<script>window.alert('Saldo Awal Hutang Berhasil disimpan!');
    window.location=('supplier.php');</script>";
?>