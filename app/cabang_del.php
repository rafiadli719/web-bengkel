<?php
require_once __DIR__ . '/../config/require_login.php'; fm_require_login();
	include "../config/koneksi.php";

	$txtid = mysqli_real_escape_string($koneksi, $_GET['kd']);
	$modal=mysqli_query($koneksi,"Delete FROM tbcabang WHERE kode_cabang='$txtid'");

	echo"<script>window.alert('Data Cabang Berhasil dihapus!');window.location=('cabang.php');</script>";
?>