<?php
require_once __DIR__ . '/../config/require_login.php'; fm_require_login();
	include "../config/koneksi.php";
require_once __DIR__ . '/_include_guard_master.php'; guardMasterWrite($koneksi, 'user_read');
	    
	$id=mysqli_real_escape_string($koneksi, $_GET['kd']);        
	mysqli_query($koneksi,"UPDATE tbuser 
                        SET status_row='1'  
                        WHERE id='$id'");
								
	echo"<script>window.alert('Data User Berhasil dihapus!');
    window.location=('user.php');</script>";
?>