<?php
require_once __DIR__ . '/../config/sql_safe.php'; // fm_sql_str / fm_sql_num 
	session_start();
	include '../config/koneksi.php';
 
	// Input login tidak boleh masuk SQL mentah (sesi di sini diterima seluruh aplikasi).
	$txtnama = (string)($_POST['txtnama'] ?? '');
	$txtpass = (string)($_POST['txtpass'] ?? '');
	$cbocabang = preg_replace('/[^A-Za-z0-9_ .-]/', '', (string)($_POST['cbocabang'] ?? ''));
	function fm_q($koneksi, $sql, ...$p) {
		$st = mysqli_prepare($koneksi, $sql);
		if (!$st) { return false; }
		mysqli_stmt_bind_param($st, str_repeat('s', count($p)), ...$p);
		mysqli_stmt_execute($st);
		return mysqli_stmt_get_result($st);
	}

	require_once __DIR__ . '/../config/password_helper.php';
	$data = fm_q($koneksi, "SELECT id, user_akses, password FROM tbuser WHERE nama_user=? AND status_row='0' LIMIT 1", $txtnama);
	$tm_cari = $data ? mysqli_fetch_array($data) : null;
	$cek = ($tm_cari && fm_password_verify($txtpass, $tm_cari['password'])) ? 1 : 0;
	if($cek > 0){		
		$id_user=$tm_cari['id'];
		$lvl_akses=$tm_cari['user_akses'];
        $_SESSION['_iduser']=$id_user;
        $_SESSION['_cabang']=$cbocabang;
        
        if($lvl_akses=='1') {
            header("location:_penjualan/index.php");			
        }

	} else {		
        $data = fm_q($koneksi, "SELECT * FROM tbdokter WHERE user_name=? AND user_password=?", $txtnama, $txtpass);
        $cek = $data ? mysqli_num_rows($data) : 0;
        if($cek > 0){		
            $cari_kd=fm_q($koneksi, "SELECT kode_dokter, nama_dokter FROM tbdokter WHERE user_name=? AND user_password=?", $txtnama, $txtpass);			
            $tm_cari=mysqli_fetch_array($cari_kd);
            $id_user=$tm_cari['kode_dokter'];
            $nm_user=$tm_cari['nama_dokter'];
            $_SESSION['_iduser']=$id_user;
            $_SESSION['_nmuser']=$nm_user;            
            header("location:_dokter/index.php");			
        } else {
            echo"<script>window.alert('Anda Belum Terdaftar!');window.location=('index.php');</script>";			            
        }    
	}
?>