<?php
require_once __DIR__ . '/../config/require_login.php'; fm_require_login();
	include "../config/koneksi.php";

	$txtid = mysqli_real_escape_string($koneksi, $_GET['kd']);
	$modal=mysqli_query($koneksi,"Delete FROM tbtipe_motor WHERE kode_tipe='$txtid'");

	echo"<script>window.alert('Data Tipe Motor Berhasil dihapus!');
    window.location=('motor_tipe.php');</script>";
?>