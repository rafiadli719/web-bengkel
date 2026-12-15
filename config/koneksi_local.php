<?php
require_once __DIR__ . '/db_secret.php'; // fm_db_pass() 
	// Local XAMPP Database Configuration
	$koneksi = mysqli_connect("localhost","fitmotor_LOGIN",fm_db_pass(),"fitmotor_dbbengkel");
	if (mysqli_connect_errno()){
		echo "Koneksi database gagal : " . mysqli_connect_error();
	}
?>
