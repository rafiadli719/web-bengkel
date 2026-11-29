<?php
require_once __DIR__ . '/../config/require_login.php'; fm_require_login();
	include "../config/koneksi.php";

	$txtid = mysqli_real_escape_string($koneksi, $_GET['kd']);
	$modal=mysqli_query($koneksi,"Delete FROM tbmekanik_level WHERE id='$txtid'");

	echo"<script>window.alert('Data Level Mekanik Berhasil dihapus!');window.location=('mekanik_level.php');</script>";
?>