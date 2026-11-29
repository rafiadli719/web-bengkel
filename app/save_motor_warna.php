<?php
require_once __DIR__ . '/../config/require_login.php'; fm_require_login();
	include "../config/koneksi.php";
	
	$txtnama= mysqli_real_escape_string($koneksi, $_POST['txtnama']);

	mysqli_query($koneksi,"INSERT INTO tbwarna 
							(warna) 
							VALUES 
							('$txtnama')");
								
	echo"<script>window.alert('Data Warna Motor Berhasil disimpan!');
    window.location=('motor_warna.php');</script>";
?>