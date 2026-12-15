<?php
require_once __DIR__ . '/../config/sql_safe.php'; // fm_h / fm_sql_str
session_start();
if (empty($_SESSION['_iduser'])) {
    header("location:../index.php");
} else {
    $id_user = $_SESSION['_iduser'];
    $kd_cabang = $_SESSION['_cabang'];
    include "../config/koneksi.php";
    require_once __DIR__ . '/_include_guard_master.php'; guardMasterWrite($koneksi, 'barang_write');
    
    // Data User
    $cari_kd = mysqli_query($koneksi, "SELECT nama_user, password, user_akses, foto_user FROM tbuser WHERE id='$id_user'");
    $tm_cari = mysqli_fetch_array($cari_kd);
    $_nama = $tm_cari['nama_user'];
    $pwd = $tm_cari['password'];
    $lvl_akses = $tm_cari['user_akses'];
    $foto_user = $tm_cari['foto_user'];
    if ($foto_user == '') {
        $foto_user = "file_upload/avatar.png";
    }

    // Data Cabang
    $cari_kd = mysqli_query($koneksi, "SELECT nama_cabang, tipe_cabang FROM tbcabang WHERE kode_cabang='$kd_cabang'");
    $tm_cari = mysqli_fetch_array($cari_kd);
    $nama_cabang = $tm_cari['nama_cabang'];
    $tipe_cabang = $tm_cari['tipe_cabang'];

    $tgl_skr = date('d');
    $bulan_skr = date('m');
    $thn_skr = date('Y');

    // Include konfigurasi Accurate API (sesuai pola yang berhasil)
    include "../config/accurate_config.php";

    /**
     * Function untuk check status koneksi Accurate API
     */
    function checkAccurateConnection() {
        if (!defined('ACCURATE_API_TOKEN') || !defined('ACCURATE_SIGNATURE_SECRET') || !defined('ACCURATE_API_BASE_URL')) {
            return [
                'status' => 'disconnected',
                'message' => 'Konfigurasi API tidak lengkap'
            ];
        }

        try {
            $timestamp = formatTimestamp();
            $signature = generateApiSignature($timestamp, ACCURATE_SIGNATURE_SECRET);
            $url = ACCURATE_API_BASE_URL . '/api/api-token.do';

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                "Authorization: Bearer " . ACCURATE_API_TOKEN,
                "X-Api-Timestamp: $timestamp",
                "X-Api-Signature: $signature",
                "Content-Type: application/x-www-form-urlencoded",
                "Accept: application/json"
            ]);
            curl_setopt($ch, CURLOPT_TIMEOUT, 5);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2); curl_setopt($ch, CURLOPT_CAINFO, dirname(__DIR__) . '/config/cacert.pem');

            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curl_error = curl_error($ch);
            curl_close($ch);

            if (!empty($curl_error)) {
                return [
                    'status' => 'disconnected',
                    'message' => 'Connection error: ' . $curl_error
                ];
            }

            if ($http_code == 200) {
                $result = json_decode($response, true);
                if ($result && isset($result['s']) && $result['s'] == true) {
                    return [
                        'status' => 'connected',
                        'message' => 'Terhubung dengan Accurate Online'
                    ];
                } else {
                    return [
                        'status' => 'disconnected',
                        'message' => 'API Token tidak valid atau permission tidak mencukupi'
                    ];
                }
            } else {
                $error_messages = [
                    401 => 'API Token tidak valid atau expired',
                    403 => 'Akses ditolak - periksa permission API token',
                    404 => 'Endpoint tidak ditemukan',
                    500 => 'Server error'
                ];
                
                $error_msg = $error_messages[$http_code] ?? "HTTP Error: $http_code";
                return [
                    'status' => 'disconnected',
                    'message' => $error_msg
                ];
            }
        } catch (Exception $e) {
            return [
                'status' => 'disconnected',
                'message' => 'Exception: ' . $e->getMessage()
            ];
        }
    }

    // Check Accurate connection dan simpan ke session
    if (defined('ACCURATE_API_TOKEN') && defined('ACCURATE_SIGNATURE_SECRET') && defined('ACCURATE_API_BASE_URL')) {
        $accurate_connection = checkAccurateConnection();
        $_SESSION['accurate_status'] = $accurate_connection['status'];
        $_SESSION['accurate_message'] = $accurate_connection['message'];
    } else {
        $_SESSION['accurate_status'] = 'disconnected';
        $_SESSION['accurate_message'] = 'File konfigurasi Accurate tidak ditemukan atau tidak lengkap';
    }

    // Get data kategori untuk edit
    $kd = mysqli_real_escape_string($koneksi, $_GET['kd']);
    $cari_kd = mysqli_query($koneksi, "SELECT * FROM tblitemjenis WHERE id='$kd'");
    $tm_cari = mysqli_fetch_array($cari_kd);    
    $jenis = $tm_cari['jenis'];
    $namajenis = $tm_cari['namajenis'];
    $keterangan = $tm_cari['keterangan'] ?? '';
    $ikut_margin_jenis = $tm_cari['ikut_margin_jenis'] ?? '1';
    $margin_khusus = $tm_cari['margin_khusus'] ?? '';
}
?>

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1" />
        <meta charset="utf-8" />
        <title><?php include "../lib/titel.php"; ?></title>

        <meta name="description" content="with draggable and editable events" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0" />

        <!-- bootstrap & fontawesome -->
        <link rel="stylesheet" href="assets/css/bootstrap.min.css" />
        <link rel="stylesheet" href="assets/font-awesome/4.5.0/css/font-awesome.min.css" />

        <!-- page specific plugin styles -->
        <link rel="stylesheet" href="assets/css/jquery-ui.custom.min.css" />
        <link rel="stylesheet" href="assets/css/fullcalendar.min.css" />

        <!-- text fonts -->
        <link rel="stylesheet" href="assets/css/fonts.googleapis.com.css" />

        <!-- ace styles -->
        <link rel="stylesheet" href="assets/css/ace.min.css" class="ace-main-stylesheet" id="main-ace-style" />
        <link rel="stylesheet" href="assets/css/ace-skins.min.css" />
        <link rel="stylesheet" href="assets/css/ace-rtl.min.css" />

        <!-- ace settings handler -->
        <script src="assets/js/ace-extra.min.js"></script>
        <script type="text/javascript" src="chartjs/Chart.js"></script>

        <script src="https://code.highcharts.com/highcharts.js"></script>
        <script src="https://code.highcharts.com/modules/exporting.js"></script>
        <script src="https://code.highcharts.com/modules/export-data.js"></script>
        <script src="https://code.highcharts.com/modules/accessibility.js"></script>   

        <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.8.0/main.css' rel='stylesheet' />
    </head>

    <body class="no-skin">
        <div id="navbar" class="navbar navbar-default ace-save-state">
            <div class="navbar-container ace-save-state" id="navbar-container">
                <button type="button" class="navbar-toggle menu-toggler pull-left" id="menu-toggler" data-target="#sidebar">
                    <span class="sr-only">Toggle sidebar</span>
                    <span class="icon-bar"></span>
                    <span class="icon-bar"></span>
                    <span class="icon-bar"></span>
                </button>

                <div class="navbar-header pull-left">
                    <table>
                        <tr>
                            <td width="20%">
                                <a href="index.php" class="navbar-brand">
                                    <small>
                                        <i class="fa fa-leaf"></i>
                                        <?php include "../lib/subtitel.php"; ?>
                                    </small>                            
                                </a>                                
                            </td>
                            <td></td>                           
                        </tr>
                    </table>
                </div>

                <div class="navbar-buttons navbar-header pull-right" role="navigation">
                    <ul class="nav ace-nav">
                        <li class="light-blue dropdown-modal">
                            <a data-toggle="dropdown" href="#" class="dropdown-toggle">
                                <img class="nav-user-photo" src="../<?php echo $foto_user; ?>" alt="User Profil" />
                                <span class="user-info">
                                    <small>Welcome,</small>
                                    <?php echo $_nama; ?>
                                </span>
                                <i class="ace-icon fa fa-caret-down"></i>
                            </a>

                            <ul class="user-menu dropdown-menu-right dropdown-menu dropdown-yellow dropdown-caret dropdown-close">
                                <li>
                                    <a href="change_pwd.php">
                                        <i class="ace-icon fa fa-cog"></i>
                                        Change Password
                                    </a>
                                </li>
                                <li>
                                    <a href="profile.php">
                                        <i class="ace-icon fa fa-user"></i>
                                        Profile
                                    </a>
                                </li>
                                <li class="divider"></li>
                                <li>
                                    <a href="logout.php">
                                        <i class="ace-icon fa fa-power-off"></i>
                                        Logout
                                    </a>
                                </li>
                            </ul>
                        </li>
                    </ul>
                </div>
                
                <!-- Status Accurate API Indicator -->
                <div class="navbar-header pull-right">
                    <?php if (isset($_SESSION['accurate_status'])): ?>
                        <span class="navbar-brand">
                            <small style="color: <?php echo $_SESSION['accurate_status'] == 'connected' ? 'green' : 'orange'; ?>">
                                <i class="fa fa-circle"></i> Accurate: <?php echo $_SESSION['accurate_status']; ?>
                            </small>
                        </span>
                    <?php endif; ?>
                </div>
            </div><!-- /.navbar-container -->
        </div>

        <div class="main-container ace-save-state" id="main-container">
            <script type="text/javascript">
                try { ace.settings.loadState('main-container') } catch(e) {}
            </script>

            <div id="sidebar" class="sidebar responsive ace-save-state">
                <script type="text/javascript">
                    try { ace.settings.loadState('sidebar') } catch(e) {}
                </script>

                <?php include "menu_dashboard.php"; ?>

                <div class="sidebar-toggle sidebar-collapse" id="sidebar-collapse">
                    <i id="sidebar-toggle-icon" class="ace-icon fa fa-angle-double-left ace-save-state" data-icon1="ace-icon fa fa-angle-double-left" data-icon2="ace-icon fa fa-angle-double-right"></i>
                </div>
            </div>

            <div class="main-content">
                <div class="main-content-inner">
                    <div class="breadcrumbs ace-save-state" id="breadcrumbs">
                        <ul class="breadcrumb">
                            <li>
                                <i class="ace-icon fa fa-home home-icon"></i>
                                <a href="index.php">Home</a>
                            </li>
                            <li>
                                <a href="#">Data Master</a>
                            </li>                            
                            <li>
                                <a href="#">Daftar Item</a>
                            </li>                                                        
                            <li>
                                <a href="barang_kategori.php">Kategori Barang</a>
                            </li>                                                                                    
                            <li class="active">Edit Kategori Item</li>
                        </ul><!-- /.breadcrumb -->
                    </div>

                    <div class="page-content">
                        <!-- Alert untuk status Accurate -->
                        <?php if (isset($_SESSION['accurate_status'])): ?>
                            <div class="alert alert-<?php echo $_SESSION['accurate_status'] == 'connected' ? 'success' : 'warning'; ?> alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">×</span>
                                </button>
                                <strong>Status Accurate API:</strong> 
                                <?php if ($_SESSION['accurate_status'] == 'connected'): ?>
                                    <i class="fa fa-check-circle"></i> ✅ Terhubung - Perubahan akan disimpan lokal dan membuat kategori baru di Accurate Online
                                <?php else: ?>
                                    <i class="fa fa-exclamation-triangle"></i> ⚠️ Tidak terhubung - Perubahan hanya disimpan di database lokal
                                    <br><small><?php echo $_SESSION['accurate_message']; ?></small>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <br>
                        <div class="row">
                            <div class="col-xs-12">
                                <form class="form-horizontal" action="barang_kategori_edit_proses_updated.php" method="post">
                                    <input type="hidden" name="txtid" class="form-control" value="<?php echo fm_h($kd); ?>"/>
                                    
                                    <h4><strong>DATA AWAL</strong></h4>
                                    <div class="alert alert-info">
                                        <small>Data awal yang muncul hanya tampilan, bisa mengubahnya di kolom "edit menjadi"</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label no-padding-right"><strong>KATEGORI ITEM</strong></label>
                                        <div class="col-sm-9">
                                            <input type="text" class="form-control" value="<?php echo $jenis; ?>" readonly style="background-color: #f5f5f5;" />
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label no-padding-right"><strong>KETERANGAN</strong></label>
                                        <div class="col-sm-9">
                                            <textarea class="form-control" rows="2" readonly style="background-color: #f5f5f5;"><?php echo $keterangan; ?></textarea>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label no-padding-right"><strong>MARGIN SESUAI JENIS</strong></label>
                                        <div class="col-sm-9">
                                            <input type="text" class="form-control" value="<?php echo ($ikut_margin_jenis == '1') ? 'YA' : 'TIDAK'; ?>" readonly style="background-color: #f5f5f5;" />
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label no-padding-right"><strong>MARGIN KATEGORI</strong></label>
                                        <div class="col-sm-9">
                                            <input type="text" class="form-control" value="<?php echo ($margin_khusus != '') ? $margin_khusus . '%' : '-'; ?>" readonly style="background-color: #f5f5f5;" />
                                        </div>
                                    </div>
                                    
                                    <hr style="border-top: 2px solid #ddd; margin: 30px 0;">
                                    <h4><strong>EDIT MENJADI</strong></h4>
                                    <div class="alert alert-warning">
                                        <small>Muncul isi data dari awal, namun bisa diubah sesuai kebutuhan</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label no-padding-right"><strong>KATEGORI ITEM</strong></label>
                                        <div class="col-sm-9">
                                            <input type="text" name="txtkategori" class="form-control" value="<?php echo $jenis; ?>" required />
                                            <small class="text-muted">Kode kategori item (hanya 1 kata, tidak boleh spasi)</small>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label no-padding-right"><strong>NAMA KATEGORI</strong></label>
                                        <div class="col-sm-9">
                                            <input type="text" name="txtnama" class="form-control" value="<?php echo $namajenis; ?>" required />
                                            <small class="text-muted">Nama lengkap kategori</small>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label no-padding-right"><strong>KETERANGAN</strong></label>
                                        <div class="col-sm-9">
                                            <textarea name="txtketerangan" class="form-control" rows="3" required><?php echo $keterangan; ?></textarea>
                                            <small class="text-muted">Keterangan diisi bebas sesuai arti</small>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label no-padding-right"><strong>MARGIN SESUAI JENIS</strong></label>
                                        <div class="col-sm-9">
                                            <select name="margin_sesuai_jenis" class="form-control" required>
                                                <option value="">-- Pilih --</option>
                                                <option value="YA" <?php echo ($ikut_margin_jenis == '1') ? 'selected' : ''; ?>>YA</option>
                                                <option value="TIDAK" <?php echo ($ikut_margin_jenis == '0') ? 'selected' : ''; ?>>TIDAK</option>
                                            </select>
                                            <small class="text-muted">Hanya bisa diisi YA/TIDAK</small>
                                        </div>
                                    </div>
                                    
                                    <div class="form-group" id="margin_kategori_group" style="<?php echo ($ikut_margin_jenis == '0') ? 'display: block;' : 'display: none;'; ?>">
                                        <label class="col-sm-3 control-label no-padding-right"><strong>MARGIN KATEGORI</strong></label>
                                        <div class="col-sm-9">
                                            <div class="input-group">
                                                <input type="number" name="txtmargin" class="form-control" min="0" max="100" step="0.01" value="<?php echo $margin_khusus; ?>" />
                                                <span class="input-group-addon">%</span>
                                            </div>
                                            <small class="text-muted">Kolom margin kategori aktif jika jawaban sebelumnya "TIDAK", hanya bisa diisi angka</small>
                                        </div>
                                    </div>
                                    
                                    <!-- Info sinkronisasi -->
                                    <div class="form-group">
                                        <div class="col-sm-offset-2 col-sm-9">
                                            <div class="alert alert-info">
                                                <i class="fa fa-info-circle"></i> 
                                                <strong>Informasi:</strong> 
                                                Perubahan data kategori akan disimpan ke database lokal. 
                                                <?php if (isset($_SESSION['accurate_status']) && $_SESSION['accurate_status'] == 'connected'): ?>
                                                    Sistem akan otomatis membuat kategori baru di Accurate Online dengan kode sesuai nama kategori.
                                                <?php else: ?>
                                                    Sinkronisasi ke Accurate Online tidak tersedia karena koneksi API bermasalah.
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="clearfix form-actions">
                                        <div class="col-md-offset-2 col-md-9">
                                            <button class="btn btn-info" type="submit">
                                                <i class="ace-icon fa fa-check bigger-110"></i>
                                                Update
                                                <?php if (isset($_SESSION['accurate_status']) && $_SESSION['accurate_status'] == 'connected'): ?>
                                                    & Create New in Accurate
                                                <?php endif; ?>
                                            </button>
                                                 
                                            <button class="btn" type="reset">
                                                <i class="ace-icon fa fa-undo bigger-110"></i>
                                                Reset
                                            </button>
                                                 
                                            <a href="barang_kategori.php" class="btn btn-default">
                                                <i class="ace-icon fa fa-arrow-left bigger-110"></i>
                                                Kembali
                                            </a>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Panel informasi Accurate -->
                        <div class="row">
                            <div class="col-xs-12">
                                <div class="widget-box">
                                    <div class="widget-header widget-header-small">
                                        <h5 class="widget-title">
                                            <i class="ace-icon fa fa-cloud"></i>
                                            Status Integrasi Accurate Online
                                        </h5>
                                    </div>
                                    <div class="widget-body">
                                        <div class="widget-main">
                                            <div class="row">
                                                <div class="col-sm-6">
                                                    <div class="form-group">
                                                        <label class="control-label">Status Koneksi:</label>
                                                        <span class="badge badge-<?php echo (isset($_SESSION['accurate_status']) && $_SESSION['accurate_status'] == 'connected') ? 'success' : 'warning'; ?>">
                                                            <?php echo isset($_SESSION['accurate_status']) ? strtoupper($_SESSION['accurate_status']) : 'UNKNOWN'; ?>
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="col-sm-6">
                                                    <div class="form-group">
                                                        <label class="control-label">Last Check:</label>
                                                        <span class="text-muted"><?php echo date('d/m/Y H:i:s'); ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-sm-12">
                                                    <div class="form-group">
                                                        <label class="control-label">Message:</label>
                                                        <p class="help-block">
                                                            <?php echo isset($_SESSION['accurate_message']) ? $_SESSION['accurate_message'] : 'Status tidak tersedia'; ?>
                                                        </p>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-sm-12">
                                                    <button type="button" class="btn btn-sm btn-primary" onclick="window.location.reload();">
                                                        <i class="fa fa-refresh"></i> Refresh Status
                                                    </button>
                                                    <?php if (!isset($_SESSION['accurate_status']) || $_SESSION['accurate_status'] != 'connected'): ?>
                                                        <button type="button" class="btn btn-sm btn-info" onclick="showTroubleshooting();">
                                                            <i class="fa fa-question-circle"></i> Troubleshooting
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div><!-- /.page-content -->
                </div>
            </div><!-- /.main-content -->

            <div class="footer">
                <div class="footer-inner">
                    <div class="footer-content">
                        <?php include "../lib/footer.php"; ?>
                    </div>
                </div>
            </div>

            <a href="#" id="btn-scroll-up" class="btn-scroll-up btn btn-sm btn-inverse">
                <i class="ace-icon fa fa-angle-double-up icon-only bigger-110"></i>
            </a>
        </div><!-- /.main-container -->

        <!-- Modal Troubleshooting -->
        <div class="modal fade" id="troubleshootingModal" tabindex="-1" role="dialog">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">×</span>
                        </button>
                        <h4 class="modal-title">
                            <i class="fa fa-wrench"></i> Troubleshooting Koneksi Accurate
                        </h4>
                    </div>
                    <div class="modal-body">
                        <h5>Langkah-langkah pemecahan masalah:</h5>
                        <ol>
                            <li><strong>Periksa Konfigurasi API:</strong>
                                <ul>
                                    <li>Pastikan file <code>accurate_config.php</code> ada</li>
                                    <li>Periksa <code>ACCURATE_API_TOKEN</code> tidak kosong</li>
                                    <li>Periksa <code>ACCURATE_SIGNATURE_SECRET</code> tidak kosong</li>
                                    <li>Periksa <code>ACCURATE_API_BASE_URL</code> sudah benar</li>
                                </ul>
                            </li>
                            <li><strong>Periksa API Token:</strong>
                                <ul>
                                    <li>Login ke Accurate Online</li>
                                    <li>Buka menu Developer > API Token</li>
                                    <li>Pastikan token masih aktif</li>
                                    <li>Periksa permission untuk item category</li>
                                </ul>
                            </li>
                            <li><strong>Periksa Koneksi Internet:</strong>
                                <ul>
                                    <li>Pastikan server dapat mengakses internet</li>
                                    <li>Cek firewall tidak memblokir koneksi</li>
                                </ul>
                            </li>
                        </ol>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- basic scripts -->
        <script src="assets/js/jquery-2.1.4.min.js"></script>
        <script type="text/javascript">
            if('ontouchstart' in document.documentElement) document.write("<script src='assets/js/jquery.mobile.custom.min.js'>"+"<"+"/script>");
        </script>
        <script src="assets/js/bootstrap.min.js"></script>

        <!-- page specific plugin scripts -->
        <script src="assets/js/jquery-ui.custom.min.js"></script>
        <script src="assets/js/jquery.ui.touch-punch.min.js"></script>
        <script src="assets/js/chosen.jquery.min.js"></script>
        <script src="assets/js/spinbox.min.js"></script>
        <script src="assets/js/bootstrap-datepicker.min.js"></script>
        <script src="assets/js/bootstrap-timepicker.min.js"></script>
        <script src="assets/js/moment.min.js"></script>
        <script src="assets/js/daterangepicker.min.js"></script>
        <script src="assets/js/bootstrap-datetimepicker.min.js"></script>
        <script src="assets/js/bootstrap-colorpicker.min.js"></script>
        <script src="assets/js/jquery.knob.min.js"></script>
        <script src="assets/js/autosize.min.js"></script>
        <script src="assets/js/jquery.inputlimiter.min.js"></script>
        <script src="assets/js/jquery.maskedinput.min.js"></script>
        <script src="assets/js/bootstrap-tag.min.js"></script>

        <!-- ace scripts -->
        <script src="assets/js/ace-elements.min.js"></script>
        <script src="assets/js/ace.min.js"></script>

        <!-- inline scripts related to this page -->
        <script type="text/javascript">
            jQuery(function($) {
                // Initialize chosen select
                if(!ace.vars['touch']) {
                    $('.chosen-select').chosen({allow_single_deselect:true}); 
                    $(window)
                    .off('resize.chosen')
                    .on('resize.chosen', function() {
                        $('.chosen-select').each(function() {
                             var $this = $(this);
                             $this.next().css({'width': $this.parent().width()});
                        })
                    }).trigger('resize.chosen');
                    $(document).on('settings.ace.chosen', function(e, event_name, event_val) {
                        if(event_name != 'sidebar_collapsed') return;
                        $('.chosen-select').each(function() {
                             var $this = $(this);
                             $this.next().css({'width': $this.parent().width()});
                        })
                    });
                }

                // Initialize tooltips and popovers
                $('[data-rel=tooltip]').tooltip({container:'body'});
                $('[data-rel=popover]').popover({container:'body'});

                // Initialize autosize for textareas
                autosize($('textarea[class*=autosize]'));
                
                // Input masks
                $.mask.definitions['~']='[+-]';
                $('.input-mask-date').mask('99/99/9999');
                $('.input-mask-phone').mask('(999) 999-9999');

                // Auto-hide alert after 15 seconds
                setTimeout(function() {
                    $('.alert-dismissible').fadeOut('slow');
                }, 15000);

                // Focus pada field kode kategori
                $('#txtkd').focus();

                // Form validation
                $('form').on('submit', function(e) {
                    var kode = $('#txtkd').val().trim();
                    var nama = $('#txtnama').val().trim();
                    
                    if (kode === '' || nama === '') {
                        e.preventDefault();
                        alert('Kode dan Nama Kategori harus diisi!');
                        return false;
                    }
                    
                    var confirmMessage = 'Apakah Anda yakin ingin menyimpan perubahan kategori ini?\n\n' +
                                       'Kode: ' + kode + '\n' +
                                       'Nama: ' + nama + '\n\n' +
                                       'Perubahan akan disimpan ke database lokal';
                    
                    <?php if (isset($_SESSION['accurate_status']) && $_SESSION['accurate_status'] == 'connected'): ?>
                        confirmMessage += ' dan akan membuat kategori baru di Accurate Online.';
                    <?php else: ?>
                        confirmMessage += '.\nSinkronisasi ke Accurate tidak tersedia.';
                    <?php endif; ?>
                    
                    return confirm(confirmMessage);
                });

                // Auto-uppercase untuk kode
                $('#txtkd').on('input', function() {
                    this.value = this.value.toUpperCase();
                });

                // Auto-uppercase untuk nama
                $('#txtnama').on('input', function() {
                    this.value = this.value.toUpperCase();
                });
            });

            // Function untuk show troubleshooting modal
            function showTroubleshooting() {
                $('#troubleshootingModal').modal('show');
            }

            // Auto-refresh status setiap 5 menit
            setInterval(function() {
                // Bisa ditambahkan AJAX call untuk refresh status tanpa reload page
                console.log('Auto-checking Accurate status...');
            }, 300000); // 5 menit
        </script>
    <script>
$(document).ready(function() {
    // Handle margin sesuai jenis change
    $('select[name="margin_sesuai_jenis"]').on('change', function() {
        var value = $(this).val();
        if (value === 'TIDAK') {
            $('#margin_kategori_group').show();
            $('input[name="txtmargin"]').prop('required', true);
        } else {
            $('#margin_kategori_group').hide();
            $('input[name="txtmargin"]').prop('required', false);
            $('input[name="txtmargin"]').val('');
        }
    });
    
    // Auto-uppercase untuk kategori dan keterangan
    $('input[name="txtkategori"]').on('input', function() {
        this.value = this.value.toUpperCase().replace(/\s/g, '');
    });
    
    $('textarea[name="txtketerangan"]').on('input', function() {
        this.value = this.value.toUpperCase();
    });
});
</script>
</body>
</html>