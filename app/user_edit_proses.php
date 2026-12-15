<?php
require_once __DIR__ . '/../config/require_login.php'; fm_require_login();
	include "../config/koneksi.php";
require_once __DIR__ . '/_include_guard_master.php'; guardMasterWrite($koneksi, 'user_read');
	    
	$txtid= mysqli_real_escape_string($koneksi, $_POST['txtid']);    
	$txtuser= mysqli_real_escape_string($koneksi, $_POST['txtuser']);    
	require_once __DIR__ . '/../config/password_helper.php';
	// Kosong = password tidak diubah; isi = disimpan sebagai hash.
	$txtpwd_plain = (string) ($_POST['txtpwd'] ?? '');
	$txtpwd_sql = $txtpwd_plain === '' ? "password" : "'" . mysqli_real_escape_string($koneksi, fm_password_hash($txtpwd_plain)) . "'";
    $cbolevel= mysqli_real_escape_string($koneksi, $_POST['cbolevel']);

    
	mysqli_query($koneksi,"UPDATE tbuser 
                        SET nama_user='$txtuser', password=$txtpwd_sql, 
                        user_akses='$cbolevel'  
                        WHERE id='$txtid'");
								
	echo"<script>window.alert('Data User Berhasil disimpan!');
    window.location=('user.php');</script>";
?>