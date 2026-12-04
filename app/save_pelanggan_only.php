<?php
session_start();
header('Content-Type: application/json');

if (empty($_SESSION['_iduser'])) {
    echo json_encode(['success' => false, 'message' => 'Session tidak valid']);
    exit;
}

include "../config/koneksi.php";
require_once __DIR__ . '/_customer_identity.php';

try {
    // Get form data
    $nama = mysqli_real_escape_string($koneksi, $_POST['txtnama']);
    $gender = mysqli_real_escape_string($koneksi, $_POST['cbogender']);
    $tgl_lahir = mysqli_real_escape_string($koneksi, $_POST['id-date-picker-1']);
    $valid_tgl_lahir = mysqli_real_escape_string($koneksi, $_POST['cbovalid']);
    $provinsi = mysqli_real_escape_string($koneksi, $_POST['cboprovinsi']);
    $kota = mysqli_real_escape_string($koneksi, $_POST['cbokota']);
    $kecamatan = mysqli_real_escape_string($koneksi, $_POST['cbokecamatan']);
    $alamat = mysqli_real_escape_string($koneksi, $_POST['txtalamat']);
    $patokan = mysqli_real_escape_string($koneksi, $_POST['txtpatokan']);
    $google_maps = mysqli_real_escape_string($koneksi, $_POST['txtgooglemaps']);
    $nowa = mysqli_real_escape_string($koneksi, $_POST['txtnowa']);
    $info_sumber = mysqli_real_escape_string($koneksi, $_POST['cboinformasisumber']);

    if (trim($nowa) === '') {
        echo json_encode(['success' => false, 'message' => 'Nomor WA wajib diisi supaya sistem bisa mengenali pelanggan yang sama di kunjungan berikutnya']);
        exit;
    }
    
    // Vehicle data
    $nopol = strtoupper(mysqli_real_escape_string($koneksi, $_POST['txtnopol']));
    $bulan_pajak = mysqli_real_escape_string($koneksi, $_POST['cbobulanpajak']);
    $tahun_pajak = mysqli_real_escape_string($koneksi, $_POST['txtthnpajak']);
    $merek_id = (int) ($_POST['cbomerek'] ?? 0) ?: null; // NULL: tblpelanggan punya foreign key
    $tipe_id = (int) ($_POST['cbotipe'] ?? 0) ?: null; // NULL: tblpelanggan punya foreign key
    $jenis_id = (int) ($_POST['cbojenis'] ?? 0) ?: null; // NULL: tblpelanggan punya foreign key
    $warna_id = (int) ($_POST['cbowarna'] ?? 0) ?: null; // NULL: tblpelanggan punya foreign key
    
    // Convert date format from dd/mm/yyyy to yyyy-mm-dd
    $tgl_lahir_parts = explode('/', $tgl_lahir);
    if (count($tgl_lahir_parts) == 3) {
        $tgl_lahir_formatted = $tgl_lahir_parts[2] . '-' . $tgl_lahir_parts[1] . '-' . $tgl_lahir_parts[0];
    } else {
        $tgl_lahir_formatted = date('Y-m-d');
    }
    
    // Handle file upload
    $foto_rumah = '';
    if (isset($_FILES['fotorumah']) && $_FILES['fotorumah']['error'] == 0) {
        $upload_dir = '../file_upload/customer_photos/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = strtolower(pathinfo($_FILES['fotorumah']['name'], PATHINFO_EXTENSION));
        $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        if (in_array($file_extension, $allowed_extensions)) {
            $foto_rumah = 'customer_' . preg_replace('/[^0-9]/', '', $nowa) . '_' . time() . '.' . $file_extension;
            $upload_path = $upload_dir . $foto_rumah;
            
            if (move_uploaded_file($_FILES['fotorumah']['tmp_name'], $upload_path)) {
                $foto_rumah = 'file_upload/customer_photos/' . $foto_rumah;
            } else {
                $foto_rumah = '';
            }
        }
    }
    
    // Start transaction
    mysqli_autocommit($koneksi, false);
    
    $customer_resolution = fitmotorResolveCustomerCodeByPhone($koneksi, $nowa);
    if ($customer_resolution['status'] === 'ambiguous') {
        echo json_encode([
            'success' => false,
            'message' => 'Nomor WA sudah terhubung ke lebih dari satu pelanggan. Rapikan merge pelanggan dulu sebelum tambah motor baru.'
        ]);
        exit;
    }

    $customer_exists = ($customer_resolution['status'] === 'existing');
    $customer_code = $customer_exists ? $customer_resolution['code'] : fitmotorGenerateCustomerCode($koneksi);
    
    if ($customer_exists) {
        // Update existing customer
        $update_sql = "UPDATE tblpelanggan SET 
                       namapelanggan = ?, 
                       alamat = ?, 
                       kota = ?, 
                       propinsi = ?, 
                       telephone = ?, 
                       patokan = ?, 
                       tgllahir = ?, 
                       gender = ?, 
                       valid_tgl_lahir = ?, 
                       informasi_sumber = ?, 
                       bl_pajak = ?, 
                       th_pajak = ?, 
                       tipe_id = CASE WHEN ? IS NOT NULL THEN ? WHEN ? IS NULL OR ? = merek_id THEN tipe_id ELSE NULL END,
                       merek_id = COALESCE(?, merek_id), 
                       jenis_id = COALESCE(?, jenis_id), 
                       warna_id = COALESCE(?, warna_id)";
        
        $params = [$nama, $alamat, $kota, $provinsi, $nowa, $patokan, $tgl_lahir_formatted, 
                  $gender, $valid_tgl_lahir, $info_sumber, $bulan_pajak, $tahun_pajak, 
                  $tipe_id, $tipe_id, $merek_id, $merek_id, $merek_id, $jenis_id, $warna_id];
        $types = "sssssssssssssssssss";
        
        if (!empty($google_maps)) {
            $update_sql .= ", link_gmaps = ?";
            $params[] = $google_maps;
            $types .= "s";
        }
        
        if (!empty($foto_rumah)) {
            $update_sql .= ", foto_tampak_rumah = ?";
            $params[] = $foto_rumah;
            $types .= "s";
        }
        
        $update_sql .= " WHERE nopelanggan = ?";
        $params[] = $customer_code;
        $types .= "s";
        
        $stmt = mysqli_prepare($koneksi, $update_sql);
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        $success = mysqli_stmt_execute($stmt);
        $error_simpan = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        
    } else {
        // Insert new customer
        $insert_sql = "INSERT INTO tblpelanggan 
                      (nopelanggan, namapelanggan, alamat, kota, propinsi, kodepost, negara, 
                       telephone, fax, kontakperson, note, potongan, tipepot, lavelharga, kgrup, 
                       patokan, klat, klong, panggilan, saldoawal, pertanggal, tgllahir, 
                       id_panggilan, bl_pajak, th_pajak, merek_id, tipe_id, jenis_id, warna_id, 
                       gender, valid_tgl_lahir, informasi_sumber, link_gmaps, foto_tampak_rumah) 
                      VALUES 
                      (?, ?, ?, ?, ?, '', '', ?, '', 'WA', '', 0, 'C', '3', '001', ?, 
                       '', '', '', 0, CURDATE(), ?, 0, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = mysqli_prepare($koneksi, $insert_sql);
        mysqli_stmt_bind_param($stmt, "ssssssssssiiiisssss", 
                              $customer_code, $nama, $alamat, $kota, $provinsi, $nowa, $patokan, 
                              $tgl_lahir_formatted, $bulan_pajak, $tahun_pajak, $merek_id, 
                              $tipe_id, $jenis_id, $warna_id, $gender, $valid_tgl_lahir, 
                              $info_sumber, $google_maps, $foto_rumah);
        $success = mysqli_stmt_execute($stmt);
        $error_simpan = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
    }
    
    if (!$success) {
        throw new Exception("Gagal menyimpan data pelanggan: " . ($error_simpan ?? mysqli_error($koneksi)));
    }
    
    // tblkendaraan NOT NULL tanpa foreign key: pilihan kosong disimpan 0.
    $merek_id = (int) $merek_id; $tipe_id = (int) $tipe_id; $jenis_id = (int) $jenis_id; $warna_id = (int) $warna_id;

    // Check if vehicle exists
    $check_vehicle = mysqli_prepare($koneksi, "SELECT nopolisi FROM tblkendaraan WHERE nopolisi = ?");
    mysqli_stmt_bind_param($check_vehicle, "s", $nopol);
    mysqli_stmt_execute($check_vehicle);
    $vehicle_result = mysqli_stmt_get_result($check_vehicle);
    $vehicle_exists = mysqli_num_rows($vehicle_result) > 0;
    mysqli_stmt_close($check_vehicle);
    
    // tblkendaraan menyimpan nama teks tipe/jenis/warna (NOT NULL tanpa default)
    // di samping kode-nya, sama seperti save_pelanggan_servis.php & save_kendaraan.php.
    $lookupNama = function ($sql, $id) use ($koneksi) {
        $nama_hasil = '';
        $st = mysqli_prepare($koneksi, $sql);
        if ($st) {
            mysqli_stmt_bind_param($st, "i", $id);
            mysqli_stmt_execute($st);
            $res = mysqli_stmt_get_result($st);
            if ($res && $row = mysqli_fetch_row($res)) {
                $nama_hasil = (string) $row[0];
            }
            mysqli_stmt_close($st);
        }
        return $nama_hasil;
    };
    $tipe_nama = $lookupNama("SELECT tipe FROM tbtipe_motor WHERE kode_tipe = ?", (int) $tipe_id);
    $jenis_nama = $lookupNama("SELECT jenis FROM tbjenis_motor WHERE kd = ?", (int) $jenis_id);
    $warna_nama = $lookupNama("SELECT warna FROM tbwarna WHERE id = ?", (int) $warna_id);
    $tahun_buat = $bulan_pajak . '-' . $tahun_pajak;
    $tahun_rakit = $tahun_pajak;
    $alamat_kendaraan = mb_substr($alamat, 0, 50); // kolom alamat varchar(50)

    if (!$vehicle_exists) {
        // Insert vehicle data
        $insert_vehicle = mysqli_prepare($koneksi, "INSERT INTO tblkendaraan
                                        (nopolisi, pemilik, alamat, kode_merek, tipe, kode_tipe, jenis, kode_jenis,
                                         tahun_buat, tahun_rakit, warna, kode_warna)
                                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($insert_vehicle, "sssisisisssi", $nopol, $customer_code, $alamat_kendaraan, $merek_id,
                               $tipe_nama, $tipe_id, $jenis_nama, $jenis_id, $tahun_buat, $tahun_rakit, $warna_nama, $warna_id);
        $vehicle_success = mysqli_stmt_execute($insert_vehicle);
        $vehicle_error = mysqli_stmt_error($insert_vehicle);
        mysqli_stmt_close($insert_vehicle);

        if (!$vehicle_success) {
            throw new Exception("Gagal menyimpan data kendaraan: " . $vehicle_error);
        }
    } else {
        // Pilihan motor yang kosong tidak menimpa data lama. Tipe dikosongkan hanya kalau merek diganti.
        // Urutan SET penting: MySQL menghitung dari kiri, tipe harus sebelum kode_merek.
        $update_vehicle = mysqli_prepare($koneksi, "UPDATE tblkendaraan SET pemilik = ?, alamat = ?,
                                        tipe = CASE WHEN ? <> 0 THEN ? WHEN ? = 0 OR ? = kode_merek THEN tipe ELSE '' END,
                                        kode_tipe = CASE WHEN ? <> 0 THEN ? WHEN ? = 0 OR ? = kode_merek THEN kode_tipe ELSE 0 END,
                                        kode_merek = COALESCE(NULLIF(?, 0), kode_merek),
                                        jenis = COALESCE(NULLIF(?, ''), jenis), kode_jenis = COALESCE(NULLIF(?, 0), kode_jenis),
                                        warna = COALESCE(NULLIF(?, ''), warna), kode_warna = COALESCE(NULLIF(?, 0), kode_warna),
                                        tahun_buat = ? WHERE nopolisi = ?");
        mysqli_stmt_bind_param($update_vehicle, "ssisiiiiiiisisiss", $customer_code, $alamat_kendaraan,
                               $tipe_id, $tipe_nama, $merek_id, $merek_id,
                               $tipe_id, $tipe_id, $merek_id, $merek_id,
                               $merek_id, $jenis_nama, $jenis_id, $warna_nama, $warna_id, $tahun_buat, $nopol);
        mysqli_stmt_execute($update_vehicle);
        mysqli_stmt_close($update_vehicle);
    }
    
    // Commit transaction
    mysqli_commit($koneksi);
    
    echo json_encode([
        'success' => true, 
        'message' => 'Data berhasil disimpan',
        'nopol' => $nopol
    ]);
    
} catch (Exception $e) {
    // Rollback transaction
    mysqli_rollback($koneksi);
    
    echo json_encode([
        'success' => false, 
        'message' => $e->getMessage()
    ]);
}

mysqli_close($koneksi);
?>
