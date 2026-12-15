<?php
require_once __DIR__ . '/../config/require_login.php'; fm_require_login();
	include "../config/koneksi.php";
	session_start();
	
	// Hanya password sendiri: id dari sesi, bukan dari form.
	$txtid= (int)$_SESSION['_iduser'];
	require_once __DIR__ . '/../config/password_helper.php';
	$txtpwd_plain = (string)($_POST['txtpwd'] ?? '');
	$txtpwd= mysqli_real_escape_string($koneksi, fm_password_hash($txtpwd_plain));
	if ($txtpwd_plain === '') { echo "<script>window.alert('Password wajib diisi.');window.history.back();</script>"; exit; }
			
	mysqli_query($koneksi,"UPDATE tbuser SET password='$txtpwd' WHERE id='$txtid'");
	echo"<script>window.alert('Password berhasil diubah! Silahkan login kembali');
    window.location=('../index.php');</script>";
?>