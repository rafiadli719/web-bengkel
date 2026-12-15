<?php
require_once __DIR__ . '/../../config/sql_safe.php'; // fm_sql_str / fm_sql_num
session_start();
include "../../config/koneksi.php";

if(empty($_SESSION['_iduser'])){
    die("Unauthorized access");
}

$response = array('success' => false, 'message' => '', 'antrian_id' => '');

try {
    $no_antrian = fm_sql_str($_POST['no_antrian'] ?? '');
    $no_service = fm_sql_str($_POST['no_service'] ?? '');
    $kd_cabang_ns = mysqli_real_escape_string($koneksi, $_SESSION['_cabang'] ?? ''); // identitas servis = (no_service, kd_cabang)
    $prioritas = fm_sql_str($_POST['prioritas'] ?? 'normal');
    $estimasi_waktu = fm_sql_str($_POST['estimasi_waktu'] ?? 0);
    $catatan = fm_sql_str($_POST['catatan'] ?? '');
    
    if(empty($no_antrian) || empty($no_service)) {
        throw new Exception('Nomor antrian dan nomor service harus diisi');
    }
    
    $tanggal = date('Y-m-d');
    $jam_ambil = date('H:i:s');
    
    // Cek apakah sudah ada antrian untuk service ini
    $check_query = "SELECT id FROM tb_antrian_servis WHERE no_service = '$no_service' AND kd_cabang = '$kd_cabang_ns'";
    $check_result = mysqli_query($koneksi, $check_query);
    
    if(mysqli_num_rows($check_result) > 0) {
        // Update antrian yang sudah ada
        $update_query = "UPDATE tb_antrian_servis SET 
                        no_antrian = '$no_antrian',
                        prioritas = '$prioritas',
                        estimasi_waktu = '$estimasi_waktu',
                        catatan = '$catatan',
                        updated_at = CURRENT_TIMESTAMP
                        WHERE no_service = '$no_service' AND kd_cabang = '$kd_cabang_ns'";
        
        if(mysqli_query($koneksi, $update_query)) {
            $response['success'] = true;
            $response['message'] = 'Antrian berhasil diupdate';
            
            // Ambil ID antrian
            $get_id = mysqli_query($koneksi, "SELECT id FROM tb_antrian_servis WHERE no_service = '$no_service' AND kd_cabang = '$kd_cabang_ns'");
            $antrian_data = mysqli_fetch_array($get_id);
            $response['antrian_id'] = $antrian_data['id'];
        } else {
            throw new Exception('Gagal update antrian: ' . mysqli_error($koneksi));
        }
    } else {
        // Insert antrian baru
        $insert_query = "INSERT INTO tb_antrian_servis 
                        (no_antrian, no_service, tanggal, jam_ambil, status_antrian, prioritas, estimasi_waktu, catatan) 
                        VALUES 
                        ('$no_antrian', '$no_service', '$tanggal', '$jam_ambil', 'menunggu', '$prioritas', '$estimasi_waktu', '$catatan')";
        
        if(mysqli_query($koneksi, $insert_query)) {
            $response['success'] = true;
            $response['message'] = 'Antrian berhasil disimpan';
            $response['antrian_id'] = mysqli_insert_id($koneksi);
        } else {
            throw new Exception('Gagal simpan antrian: ' . mysqli_error($koneksi));
        }
    }
    
    // Log aktivitas
    $user_id = $_SESSION['_iduser'];
    $user_nama = $_SESSION['username'] ?? 'Unknown';
    $log_query = "INSERT INTO tb_log_antrian 
                  (no_antrian, no_service, aktivitas, keterangan, user_id, user_nama) 
                  VALUES 
                  ('$no_antrian', '$no_service', 'Simpan Antrian', 'Antrian berhasil disimpan', '$user_id', '$user_nama')";
    mysqli_query($koneksi, $log_query);
    
} catch (Exception $e) {
    $response['message'] = 'Kesalahan: ' . $e->getMessage();
}

header('Content-Type: application/json');
echo json_encode($response);
?>
