<?php
require_once __DIR__ . '/../config/sql_safe.php'; // fm_sql_str / fm_sql_num
require_once __DIR__ . '/../config/require_login.php'; fm_require_login();
if (session_status() === PHP_SESSION_NONE) { session_start(); } // kd_cabang dari sesi (Fase K)
    include "../config/koneksi.php";
    
	date_default_timezone_set('Asia/Jakarta');
	$waktuaja_skr=date('h:i');
	function ubahformatTgl($tanggal) {
		$pisah = explode('/',$tanggal);
		$urutan = array($pisah[2],$pisah[1],$pisah[0]);
		$satukan = implode('-',$urutan);
		return $satukan;
	}
    
	$txttgl = fm_sql_str(ubahformatTgl($_POST['id-date-picker-1'])); 
	//$txtcabang= mysqli_real_escape_string($koneksi, $_POST['txtcabang']);
    //$txtuser= mysqli_real_escape_string($koneksi, $_POST['txtuser']); 
            
    $txtnobyr= mysqli_real_escape_string($koneksi, $_POST['txtnobyr']);
    $cboakun= mysqli_real_escape_string($koneksi, $_POST['cboakun']);
    $txtnote= mysqli_real_escape_string($koneksi, $_POST['txtnote']);
    $txtjml= mysqli_real_escape_string($koneksi, $_POST['txtjml']);
    $cboakunbiaya= mysqli_real_escape_string($koneksi, $_POST['cboakunbiaya']);
    
    mysqli_query($koneksi,"UPDATE tblkas_keluar_masuk 
                        SET tanggal='$txttgl', uraian='$txtnote', masuk='$txtjml', 
                        kode_akun='$cboakun', 
                        kode_akun_biaya='$cboakunbiaya' 
                        WHERE kode_km='$txtnobyr' AND kd_cabang='{$_SESSION['_cabang']}'");
                                                  
    echo"<script>window.alert('Kas Masuk Berhasil disimpan!');window.location=('kas_masuk.php');</script>";        
?>