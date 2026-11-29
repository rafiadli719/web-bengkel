<?php
require_once __DIR__ . '/../config/require_login.php'; fm_require_login();
include "../config/koneksi.php";
session_start();

$folder = "../file_upload/";
$folder_save = "file_upload/";

// Hanya profil milik sendiri: id diambil dari sesi, bukan dari form.
$id_user = (int)$_SESSION['_iduser'];
$txtuser = mysqli_real_escape_string($koneksi, (string)($_POST['txtuser'] ?? ''));
if ($txtuser === '') {
    echo "<script>window.alert('Nama user wajib diisi.');window.history.back();</script>";
    exit;
}

$foto_save = "";
$upload = $_FILES['id-input-file-3'] ?? null;
if ($upload && !empty($upload['tmp_name'])) {
    // Ekstensi ditentukan dari isi file; nama asli tidak dipakai.
    $ekstensi = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
    $info = @getimagesize($upload['tmp_name']);
    if (!$info || !isset($ekstensi[$info[2]]) || $upload['size'] > 2 * 1024 * 1024) {
        echo "<script>window.alert('Foto harus JPG, PNG, atau GIF, maksimal 2 MB.');window.history.back();</script>";
        exit;
    }
    $name = 'profil_' . $id_user . '_' . bin2hex(random_bytes(8)) . '.' . $ekstensi[$info[2]];
    if (move_uploaded_file($upload['tmp_name'], $folder . $name)) {
        $foto_save = $folder_save . $name;
    }
}

if ($foto_save === '') {
    mysqli_query($koneksi, "UPDATE tbuser SET nama_user='$txtuser' WHERE id='$id_user'");
} else {
    mysqli_query($koneksi, "UPDATE tbuser SET nama_user='$txtuser', foto_user='$foto_save' WHERE id='$id_user'");
}
echo "<script>window.alert('Profil User berhasil diubah! Silahkan login kembali');
window.location=('../index.php');</script>";
