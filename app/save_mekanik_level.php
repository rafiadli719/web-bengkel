<?php
require_once __DIR__ . '/../config/require_login.php'; fm_require_login();
	include "../config/koneksi.php";
	
	$txtnama= mysqli_real_escape_string($koneksi, $_POST['txtnama']);

	mysqli_query($koneksi,"INSERT INTO tbmekanik_level 
							(mekanik_level) 
							VALUES 
							('$txtnama')");
								
	echo"<script>window.alert('Data Level Mekanik Berhasil disimpan!');window.location=('mekanik_level.php');</script>";
?>