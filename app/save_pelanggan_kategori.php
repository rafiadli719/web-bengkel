<?php
require_once __DIR__ . '/../config/require_login.php'; fm_require_login();
	include "../config/koneksi.php";
	
	$txtkd= mysqli_real_escape_string($koneksi, $_POST['txtkd']);
	$txtnama= mysqli_real_escape_string($koneksi, $_POST['txtnama']);
	$txtdiskon= mysqli_real_escape_string($koneksi, $_POST['txtdiskon']);

	mysqli_query($koneksi,"INSERT INTO tblpelanggangrup 
							(kgrup, grup, diskon) 
							VALUES 
							('$txtkd','$txtnama','$txtdiskon')");
								
	echo"<script>window.alert('Data Kategori Pelanggan Berhasil disimpan!');
    window.location=('pelanggan_kategori.php');</script>";
?>