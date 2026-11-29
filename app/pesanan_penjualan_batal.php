<?php
require_once __DIR__ . '/../config/require_login.php'; fm_require_login();
	include "../config/koneksi.php";

	$suser = mysqli_real_escape_string($koneksi, $_GET['suser']);
    $scabang = mysqli_real_escape_string($koneksi, $_GET['scabang']);
    
	$modal=mysqli_query($koneksi,"Delete 
                                    FROM tblorderjual_detail 
                                    WHERE 
                                    user='$suser' and kd_cabang='$scabang' and 
                                    status_trx='0'");

	echo"<script>window.location=('pesanan_penjualan_add.php');</script>";
?>