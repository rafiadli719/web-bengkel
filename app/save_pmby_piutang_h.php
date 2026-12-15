<?php
require_once __DIR__ . '/../config/sql_safe.php'; // fm_sql_str / fm_sql_num
require_once __DIR__ . '/../config/require_login.php'; fm_require_login();
    include "../config/koneksi.php";
    
	date_default_timezone_set('Asia/Jakarta');
	$waktuaja_skr=date('h:i');
	function ubahformatTgl($tanggal) {
		$pisah = explode('/',$tanggal);
		$urutan = array($pisah[2],$pisah[1],$pisah[0]);
		$satukan = implode('-',$urutan);
		return $satukan;
	}
    
	$txttglpesan = fm_sql_str(ubahformatTgl($_GET['stgl'])); 
	$kdpel = fm_sql_str($_GET['kdpel']);
    $txtuser = fm_sql_str($_GET['suser']); 
 
    
    include "function_pmby_piutang.php";
    $LastID=FormatNoTrans(OtomatisID());	
        
    mysqli_query($koneksi,"INSERT INTO tblpiutang_header 
                            (no_transaksi, tanggal, no_pelanggan, user) 
                            VALUES 
                            ('$LastID','$txttglpesan','$kdpel','$txtuser')");
    echo"<script>window.location=('pmby_piutang_add_next.php?nobyr=$LastID');</script>";        
?>