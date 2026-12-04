<?php
session_start();
if(empty($_SESSION['_iduser'])){
    header("location:../index.php");
    exit;
} else {
    $id_user=$_SESSION['_iduser'];	
    $kd_cabang=$_SESSION['_cabang'];		                	
    include "../config/koneksi.php";
    include_once "../lib/rbac.php";
    include "_include_kategori_member.php"; // F1-A: masa garansi dinamis per tier member
    rbac_require_any(array('input_servis_garansi_read','servis_garansi_read','servis_menu_read','service_create','service_update'));
    
    // User data
    $cari_kd=mysqli_query($koneksi,"SELECT 
                                    nama_user, password, user_akses, foto_user 
                                    FROM tbuser WHERE id='$id_user'");			
    $tm_cari=mysqli_fetch_array($cari_kd);
    $_nama=$tm_cari['nama_user'] ?? '';				        
    $pwd=$tm_cari['password'] ?? '';				        
    $lvl_akses=$tm_cari['user_akses'] ?? '';				                
    $foto_user=$tm_cari['foto_user'] ?? '';				
    if($foto_user=='') {
        $foto_user="file_upload/avatar.png";
    }

    // ------- Data Cabang ----------
    $cari_kd=mysqli_query($koneksi,"SELECT 
                                    nama_cabang, tipe_cabang 
                                    FROM tbcabang 
                                    WHERE kode_cabang='$kd_cabang'");			
    $tm_cari=mysqli_fetch_array($cari_kd);
    $nama_cabang=$tm_cari['nama_cabang'] ?? '';				        
    $tipe_cabang=$tm_cari['tipe_cabang'] ?? '';	
    // --------------------
    
    $tgl_skr=date('d');	
    $bulan_skr=date('m');
    $thn_skr=date('Y');

    // Initialize search variables
    $search_query = '';
    $where_clause = '';

    // Handle search
    if(isset($_POST['btncari'])) {
        $search_query = mysqli_real_escape_string($koneksi, $_POST['txtsearch']);

        if(!empty($search_query)) {
            $where_clause = "WHERE (s.no_service LIKE '%$search_query%') OR
                                   (s.no_pelanggan LIKE '%$search_query%') OR
                                   (s.no_polisi LIKE '%$search_query%') OR
                                   (p.namapelanggan LIKE '%$search_query%')";
        }
    }

    // Count results (query utama di bawah dibatasi LIMIT 100 - hitung total dulu biar
    // pesan ke user jujur soal itu, bukan diam-diam kepotong)
    $count_sql = "SELECT COUNT(*) as total
                 FROM tblservice s
                 LEFT JOIN tblpelanggan p ON s.no_pelanggan = p.nopelanggan
                 $where_clause " . (!empty($where_clause) ? "AND" : "WHERE") . " s.status_servis IN ('bayar', 'selesai')";
    $count_result = mysqli_query($koneksi, $count_sql);
    $total_found = mysqli_fetch_assoc($count_result)['total'];

    if (!empty($search_query)) {
        $hasil = "Ditemukan $total_found data service garansi" . ($total_found > 100 ? " (menampilkan 100 terbaru, persempit pencarian untuk hasil lebih spesifik)" : "");
    } else {
        $hasil = "Data Service Garansi (" . ($total_found > 100 ? "100 data terbaru dari $total_found" : "$total_found data") . ")";
    }

    // Main query - Only show completed services (status 3 or 4) for warranty
    // Totals di-JOIN sekali, menghindari N+1 queries di loop
    // F1-A: masa garansi dinamis per tier member pelanggan (jawaban A3, 2026-07-04),
    // di-JOIN sekali di sini juga supaya tidak N+1 di loop tampilan.
    // Perbaikan performa: dulu SUM barang/jasa dihitung lewat derived table
    // GROUP BY atas SELURUH tblservis_barang (361rb baris)/tblservis_jasa (91rb
    // baris) sebelum LIMIT 100 diterapkan -> 13,7 detik/request. s.* dibatasi
    // LIMIT 100 dulu di subquery $svc, baru agregat dihitung per no_service
    // via correlated subquery (pakai index idx_no_service, jalan cepat karena
    // cuma 100 baris).
    $sql_query = "SELECT svc.*, p.namapelanggan, v.merek, v.tipe, v.warna,
                         DATE_FORMAT(svc.tanggal,'%d/%m/%Y') AS tanggal_trx,
                         DATEDIFF(CURDATE(), svc.tanggal) AS hari_berlalu,
                         COALESCE((SELECT SUM(b.total) FROM tblservis_barang b WHERE b.no_service = svc.no_service AND b.kd_cabang IN (svc.kd_cabang,'')), 0) AS harga_brg,
                         COALESCE((SELECT SUM(j.total) FROM tblservis_jasa j WHERE j.no_service = svc.no_service AND j.kd_cabang IN (svc.kd_cabang,'')), 0) AS harga_jasa,
                         COALESCE((SELECT SUM(j2.waktu) FROM tblservis_jasa j2 WHERE j2.no_service = svc.no_service AND j2.kd_cabang IN (svc.kd_cabang,'')), 0) AS totwaktu,
                         COALESCE(mkm.masa_garansi_hari, 7) AS masa_garansi_hari,
                         COALESCE(mkm.masa_garansi_maks_hari, 14) AS masa_garansi_maks_hari
                  FROM (
                      SELECT s.* FROM tblservice s
                      $where_clause
                      " . (!empty($where_clause) ? "AND" : "WHERE") . " s.status_servis IN ('bayar', 'selesai')
                      ORDER BY s.tanggal DESC, s.jam DESC
                      LIMIT 100
                  ) svc
                  LEFT JOIN tblpelanggan p ON svc.no_pelanggan = p.nopelanggan
                  LEFT JOIN view_cari_kendaraan v ON svc.no_polisi = v.nopolisi
                  LEFT JOIN statistik_pelanggan sp ON sp.no_pelanggan = svc.no_pelanggan
                  LEFT JOIN tbmaster_kategori_member mkm ON mkm.status_member = COALESCE(sp.status_member, 'Bronze')
                  ORDER BY svc.tanggal DESC, svc.jam DESC";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php include "../lib/titel.php"; ?></title>
    <meta name="description" content="Data Service Garansi">

    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/font-awesome/4.5.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="assets/css/jquery-ui.custom.min.css">
    <link rel="stylesheet" href="assets/css/fonts.googleapis.com.css">
    <link rel="stylesheet" href="assets/css/ace.min.css" id="main-ace-style">
    <link rel="stylesheet" href="assets/css/ace-skins.min.css">
    <link rel="stylesheet" href="assets/css/ace-rtl.min.css">

    <style>
        .service-status {
            font-weight: bold;
        }
        
        .status-selesai { color: #3498db; }
        .status-finish { color: #27ae60; }
        
        .table-hover tbody tr:hover {
            background-color: #f8f9fa;
        }
        
        .action-buttons {
            white-space: nowrap;
        }
        
        .btn-xs {
            padding: 1px 5px;
            font-size: 10px;
            margin: 1px;
        }
        
        .search-section {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .highlight-search {
            background-color: #fff3cd;
        }

        .warranty-info {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
    </style>
</head>

<body class="no-skin">
    <!-- Navbar -->
    <div id="navbar" class="navbar navbar-default ace-save-state">
        <div class="navbar-container ace-save-state" id="navbar-container">
            <button type="button" class="navbar-toggle menu-toggler pull-left" id="menu-toggler" data-target="#sidebar">
                <span class="sr-only">Toggle sidebar</span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
                <span class="icon-bar"></span>
            </button>

            <div class="navbar-header pull-left">
                <a href="index.php" class="navbar-brand">
                    <small><?php include "../lib/logo.php"; ?> <?php include "../lib/subtitel.php"; ?></small>
                </a>
            </div>

            <div class="navbar-buttons navbar-header pull-right">
                <ul class="nav ace-nav">
                    <li class="light-blue dropdown-modal">
                        <a data-toggle="dropdown" href="#" class="dropdown-toggle">
                            <img class="nav-user-photo" src="../<?php echo $foto_user; ?>" alt="User Profile">
                            <span class="user-info"><small>Welcome,</small> <?php echo $_nama; ?></span>
                            <i class="ace-icon fa fa-caret-down"></i>
                        </a>
                        <ul class="user-menu dropdown-menu-right dropdown-menu dropdown-yellow dropdown-caret dropdown-close">
                            <li><a href="change_pwd.php"><i class="ace-icon fa fa-cog"></i> Change Password</a></li>
                            <li><a href="profile.php"><i class="ace-icon fa fa-user"></i> Profile</a></li>
                            <li class="divider"></li>
                            <li><a href="logout.php"><i class="ace-icon fa fa-power-off"></i> Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="main-container ace-save-state" id="main-container">
        <div id="sidebar" class="sidebar responsive ace-save-state">
            <?php include "menu_dashboard.php"; ?>
            <div class="sidebar-toggle sidebar-collapse" id="sidebar-collapse">
                <i id="sidebar-toggle-icon" class="ace-icon fa fa-angle-double-left ace-save-state"></i>
            </div>
        </div>

        <div class="main-content">
            <div class="main-content-inner">
                <!-- Breadcrumbs -->
                <div class="breadcrumbs ace-save-state" id="breadcrumbs">
                    <ul class="breadcrumb">
                        <li><i class="ace-icon fa fa-home home-icon"></i> <a href="index.php">Home</a></li>
                        <li><a href="#">Service Garansi</a></li>
                        <li class="active">Pilih Data Service Sebelumnya</li>
                    </ul>
                </div>

                <div class="page-content">
                    <div class="page-header">
                        <h1>
                            Service Garansi
                            <small>
                                <i class="ace-icon fa fa-angle-double-right"></i>
                                Pilih Data Service Sebelumnya untuk Garansi
                            </small>
                        </h1>
                    </div>

                    <!-- Warranty Info -->
                    <div class="warranty-info">
                        <h4><i class="ace-icon fa fa-shield"></i> Informasi Service Garansi</h4>
                        <p><strong>Catatan:</strong> Hanya menampilkan service yang sudah selesai atau finish. Service garansi dapat dibuat berdasarkan riwayat service sebelumnya.</p>
                    </div>

                    <!-- Search Section -->
                    <div class="search-section">
                        <div class="row">
                            <div class="col-md-8">
                                <form class="form-horizontal" role="form" action="" method="post">
                                    <div class="form-group">
                                        <label class="col-sm-3 control-label no-padding-right" for="txtsearch">
                                            Cari Data:
                                        </label>
                                        <div class="col-sm-9">
                                            <div class="input-group">
                                                <input type="text" 
                                                       class="form-control" 
                                                       name="txtsearch" 
                                                       id="txtsearch"
                                                       value="<?php echo htmlspecialchars($search_query); ?>" 
                                                       placeholder="No. Service, No. Polisi, Nama Pelanggan..."
                                                       autocomplete="off">
                                                <div class="input-group-btn">
                                                    <button type="submit" 
                                                            name="btncari" 
                                                            class="btn btn-primary">
                                                        <i class="ace-icon fa fa-search"></i> Cari
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </form>
                            </div>
                            <div class="col-md-4">
                                <a href="servis-reguler.php" class="btn btn-default btn-block">
                                    <i class="fa fa-arrow-left"></i> Kembali ke Service Reguler
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Results -->
                    <div class="row">
                        <div class="col-xs-12">
                            <div class="table-header">
                                <?php echo $hasil; ?>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-striped table-bordered table-hover">
                                    <thead>
                                        <tr class="info">
                                            <th width="8%">Aksi</th>
                                            <th width="12%">No. Service</th>
                                            <th width="10%">Tanggal</th>
                                            <th width="8%">Jam</th>
                                            <th width="10%">No. Polisi</th>
                                            <th width="20%">Nama Pelanggan</th>
                                            <th width="15%">Kendaraan</th>
                                            <th width="8%">Status</th>
                                            <th width="9%">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $sql = mysqli_query($koneksi, $sql_query);
                                        $no = 1;
                                        
                                        if (mysqli_num_rows($sql) > 0) {
                                            while ($tampil = mysqli_fetch_array($sql)) {
                                                $no_service = $tampil['no_service'];
                                                $status = $tampil['status_servis'] ?? '';

                                                // Determine status description
                                                switch($status) {
                                                    case 'bayar':
                                                        $ket_status = 'Lunas';
                                                        $status_class = 'status-finish';
                                                        break;
                                                    case 'selesai':
                                                        $ket_status = 'Selesai';
                                                        $status_class = 'status-selesai';
                                                        break;
                                                    default:
                                                        $ket_status = ucfirst($status);
                                                        $status_class = '';
                                                        break;
                                                }
                                                
                                                // Totals sudah di-JOIN di main query
                                                $harga_brg    = $tampil['harga_brg'];
                                                $harga_jasa   = $tampil['harga_jasa'];
                                                $totwaktu     = $tampil['totwaktu'];
                                                $harga_servis = $harga_brg + $harga_jasa;

                                                // F1-A: Garansi eligibility check — masa garansi dinamis per tier member (A3, 2026-07-04)
                                                $hari_berlalu = (int)($tampil['hari_berlalu'] ?? 0);
                                                $masa_garansi_standar = (int)($tampil['masa_garansi_hari'] ?? 7);
                                                $masa_garansi_maks = (int)($tampil['masa_garansi_maks_hari'] ?? 14);
                                                if ($hari_berlalu <= $masa_garansi_standar) {
                                                    $garansi_status = 'ok';
                                                    $garansi_badge = '<span style="background:#d4edda;color:#155724;padding:2px 6px;border-radius:3px;font-size:10px;font-weight:600;">'.$hari_berlalu.' hari ✓</span>';
                                                } elseif ($hari_berlalu <= $masa_garansi_maks) {
                                                    $garansi_status = 'warning';
                                                    $garansi_badge = '<span style="background:#fff3cd;color:#856404;padding:2px 6px;border-radius:3px;font-size:10px;font-weight:600;">'.$hari_berlalu.' hari ⚠</span>';
                                                } else {
                                                    $garansi_status = 'expired';
                                                    $garansi_badge = '<span style="background:#f8d7da;color:#721c24;padding:2px 6px;border-radius:3px;font-size:10px;font-weight:600;">'.$hari_berlalu.' hari ✗</span>';
                                                }
                                                
                                                // Highlight search results
                                                $row_class = '';
                                                if (!empty($search_query)) {
                                                    if (stripos($tampil['no_service'], $search_query) !== false || 
                                                        stripos($tampil['no_polisi'], $search_query) !== false || 
                                                        stripos($tampil['namapelanggan'], $search_query) !== false) {
                                                        $row_class = 'highlight-search';
                                                    }
                                                }
                                        ?>
                                        <tr class="<?php echo $row_class; ?>">
                                            <td class="action-buttons">
                                                <div class="btn-group">
                                                    <button data-toggle="dropdown" class="btn dropdown-toggle btn-minier btn-success">
                                                        Pilih
                                                        <span class="ace-icon fa fa-caret-down icon-on-right"></span>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-default">
                                                        <li>
                                                            <?php
                                                            $garansi_url = 'servis-garansi.php?ref_service=' . urlencode($tampil['no_service']) . '&kd=&kdjasa=';
                                                            if ($garansi_status === 'ok'):
                                                            ?>
                                                            <a href="<?= $garansi_url ?>">
                                                                <i class="ace-icon fa fa-shield"></i> Buat Service Garansi
                                                            </a>
                                                            <?php elseif ($garansi_status === 'warning'): ?>
                                                            <a href="<?= $garansi_url ?>&garansi_override=warning"
                                                               onclick="return confirm('PERINGATAN: Garansi sudah <?= $hari_berlalu ?> hari (melebihi <?= $masa_garansi_standar ?> hari standar untuk tier member ini). Perlu alasan dan persetujuan Supervisor.\n\nLanjutkan?')">
                                                                <i class="ace-icon fa fa-exclamation-triangle" style="color:#ffc107;"></i> Buat Garansi (⚠ <?= $hari_berlalu ?> hari)
                                                            </a>
                                                            <?php else: ?>
                                                            <a href="<?= $garansi_url ?>&garansi_override=expired"
                                                               onclick="return confirm('PERINGATAN: Garansi sudah KADALUARSA (<?= $hari_berlalu ?> hari, melebihi <?= $masa_garansi_maks ?> hari maksimal untuk tier member ini).\n\nHanya bisa dilanjutkan dengan persetujuan Supervisor.\n\nLanjutkan?')" style="color:#dc3545;">
                                                                <i class="ace-icon fa fa-times-circle" style="color:#dc3545;"></i> Garansi Kadaluarsa (<?= $hari_berlalu ?> hari)
                                                            </a>
                                                            <?php endif; ?>
                                                        </li>
                                                        <li class="divider"></li>
                                                        <li>
                                                            <a href="servis-print.php?snoserv=<?php echo urlencode($tampil['no_service']); ?>&cab=<?php echo urlencode($tampil['kd_cabang'] ?? ''); ?>" target="_blank">
                                                                <i class="ace-icon fa fa-print"></i> Lihat Invoice Asli
                                                            </a>
                                                        </li>
                                                    </ul>
                                                </div>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($tampil['no_service']); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo $tampil['tanggal_trx']; ?><br>
                                                <?= $garansi_badge ?>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($tampil['jam']); ?>
                                            </td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($tampil['no_polisi']); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($tampil['namapelanggan']); ?>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($tampil['merek'] . ' ' . $tampil['tipe']); ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($tampil['warna']); ?></small>
                                            </td>
                                            <td>
                                                <span class="service-status <?php echo $status_class; ?>">
                                                    <?php echo $ket_status; ?>
                                                </span>
                                                <br><small class="text-muted"><?php echo $totwaktu; ?> menit</small>
                                            </td>
                                            <td class="text-right">
                                                <strong>Barang:</strong><br>Rp <?php echo number_format($harga_brg, 0, ',', '.'); ?><br>
                                                <strong>Jasa:</strong><br>Rp <?php echo number_format($harga_jasa, 0, ',', '.'); ?><br>
                                                <hr style="margin: 2px 0;">
                                                <strong>Total:</strong><br>Rp <?php echo number_format($harga_servis, 0, ',', '.'); ?>
                                            </td>
                                        </tr>
                                        <?php
                                            $no++;
                                            }
                                        } else {
                                            echo '<tr><td colspan="9" class="text-center text-muted">
                                                    <h4><i class="ace-icon fa fa-search"></i> Tidak ada data ditemukan</h4>';
                                            if (!empty($search_query)) {
                                                echo '<p>Tidak ada hasil untuk pencarian: <strong>' . htmlspecialchars($search_query) . '</strong></p>';
                                            } else {
                                                echo '<p>Belum ada data service yang selesai untuk dijadikan garansi.</p>';
                                            }
                                            echo '</td></tr>';
                                        }
                                        ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($search_query) && mysqli_num_rows($sql) > 0): ?>
                    <div class="row">
                        <div class="col-xs-12">
                            <div class="alert alert-info">
                                <i class="ace-icon fa fa-info-circle"></i>
                                <strong>Tips:</strong> Pilih "Buat Service Garansi" untuk membuat service garansi berdasarkan service sebelumnya. Data service dan pelanggan akan otomatis terisi.
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <div class="footer-inner">
                <div class="footer-content">
                    <?php include "../lib/footer.php"; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script src="assets/js/jquery-2.1.4.min.js"></script>
    <script src="assets/js/bootstrap.min.js"></script>
    <script src="assets/js/ace-elements.min.js"></script>
    <script src="assets/js/ace.min.js"></script>

    <script>
        $(document).ready(function() {
            // Auto-focus on search field
            $('#txtsearch').focus();
            
            // Search on Enter key
            $('#txtsearch').on('keypress', function(e) {
                if (e.which === 13) {
                    $('button[name="btncari"]').click();
                }
            });
            
            // Enhanced table interactions
            $('.table tbody tr').hover(
                function() {
                    $(this).addClass('active');
                },
                function() {
                    $(this).removeClass('active');
                }
            );
        });
    </script>
</body>
</html>

<?php 
}
?>