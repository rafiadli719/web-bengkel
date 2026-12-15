<?php
require_once __DIR__ . '/../config/sql_safe.php'; // fm_sql_str / fm_sql_num
	session_start();
	if(empty($_SESSION['_iduser'])){
		header("location:../index.php");
	} else {
		$id_user=$_SESSION['_iduser'];
		$kd_cabang=$_SESSION['_cabang'];
		include "../config/koneksi.php";
        
		$cari_kd=mysqli_query($koneksi,"SELECT 
                                        nama_user, password, user_akses, foto_user 
                                        FROM tbuser WHERE id='$id_user'");			
		$tm_cari=mysqli_fetch_array($cari_kd);
		$_nama=$tm_cari['nama_user'];				        
		$pwd=$tm_cari['password'];				        
		$lvl_akses=$tm_cari['user_akses'];				                
		$foto_user=$tm_cari['foto_user'];				
		if($foto_user=='') {
			$foto_user="file_upload/avatar.png";
		}

		$tgl_skr=date('d');	
		$bulan_skr=date('m');
		$thn_skr=date('Y');

		$nobl=mysqli_real_escape_string($koneksi, $_GET['noorder']);
        $txtcaribrg = fm_sql_str(trim($_GET['kd']));
        $tot=0;
        
		$cari_kd=mysqli_query($koneksi,"SELECT 
                                        tanggal, no_pelanggan, user, no_sales 
                                        FROM tblpenjualan_header 
                                        WHERE notransaksi='$nobl' AND kd_cabang='{$_SESSION['_cabang']}'");
		$tm_cari=mysqli_fetch_array($cari_kd);	
		$tanggal_order=$tm_cari['tanggal'];
		$no_supplier=$tm_cari['no_pelanggan'];
		$user_order=$tm_cari['user'];
		$no_sales=$tm_cari['no_sales'];
        
		$cari_kd=mysqli_query($koneksi,"SELECT 
                                        namapelanggan 
                                        FROM tblpelanggan 
                                        WHERE nopelanggan='$no_supplier'");
		$tm_cari=mysqli_fetch_array($cari_kd);	
		$namapelanggan=$tm_cari['namapelanggan'];
        
        $cari_kd=mysqli_query($koneksi,"SELECT namaitem 
                                        FROM view_cari_item 
                                        WHERE 
                                        noitem='$txtcaribrg'");			
        $tm_cari=mysqli_fetch_array($cari_kd);
        $txtnamaitem=$tm_cari['namaitem'];        
        
        if(isset($_POST['btnadd'])) {	
			$txtkdbarang= mysqli_real_escape_string($koneksi, $_POST['txtkdbarang']);
			$txtqty= mysqli_real_escape_string($koneksi, $_POST['txtqty']);
			$txtpot= mysqli_real_escape_string($koneksi, $_POST['txtpot']);
            
            $cari_kd=mysqli_query($koneksi,"SELECT hargajual FROM tblitem WHERE noitem='$txtkdbarang'");			
            $tm_cari=mysqli_fetch_array($cari_kd);
            $txthargabarang=$tm_cari['hargajual'];        

            $subtotal=($txthargabarang*$txtqty)-$txtpot;

            if($txtkdbarang<>'') {
                // qty_order/qty_retur/user/kd_cabang/nobaris/sts_order NOT NULL tanpa
                // default (beberapa gak diisi sama sekali) -> INSERT selalu gagal silent.
                mysqli_query($koneksi,"INSERT INTO tblpenjualan_detail
                                        (no_transaksi, no_item, harga_jual, quantity, qty_order,
                                        qty_retur, potongan, harga_sp, harga_pokok, total, user, kd_cabang, nobaris, sts_order)
                                        VALUES
                                        ('$nobl', '$txtkdbarang','$txthargabarang','$txtqty','$txtqty',
                                        '0','$txtpot','0','0','$subtotal','$_nama','$kd_cabang','0','')");

                $cari_kd=mysqli_query($koneksi,"SELECT sum(total) as tot 
                                                FROM tblpenjualan_detail 
                                                WHERE 
                                                no_transaksi='$nobl' AND kd_cabang='{$_SESSION['_cabang']}'");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $tot=$tm_cari['tot']; 
        
                $txtcaribrg = "";
                $txtnamaitem= "";        
                //$txtharga_jual= "0";      
            } else {
                $txtcaribrg = "";
                $txtnamaitem= "";        
                //$txtharga_jual= "0";                    
            }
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

		<!--[if lte IE 9]>
			<link rel="stylesheet" href="assets/css/ace-part2.min.css" class="ace-main-stylesheet" />
		<![endif]-->
		<link rel="stylesheet" href="assets/css/ace-skins.min.css" />
		<link rel="stylesheet" href="assets/css/ace-rtl.min.css" />

		<!--[if lte IE 9]>
		  <link rel="stylesheet" href="assets/css/ace-ie.min.css" />
		<![endif]-->

		<!-- inline styles related to this page -->

		<!-- ace settings handler -->
		<script src="assets/js/ace-extra.min.js"></script>

		<!-- HTML5shiv and Respond.js for IE8 to support HTML5 elements and media queries -->

		<!--[if lte IE 8]>
		<script src="assets/js/html5shiv.min.js"></script>
		<script src="assets/js/respond.min.js"></script>
		<![endif]-->
	<script type="text/javascript" src="chartjs/Chart.js"></script>

    <script src="https://code.highcharts.com/highcharts.js"></script>
    <script src="https://code.highcharts.com/modules/exporting.js"></script>
    <script src="https://code.highcharts.com/modules/export-data.js"></script>
    <script src="https://code.highcharts.com/modules/accessibility.js"></script>	


        <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.8.0/main.css' rel='stylesheet' />
		
	</head>

	<body class="no-skin">
		<div id="navbar" class="navbar navbar-default          ace-save-state">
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
							<td>

                            </td>							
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
				<div class="navbar-header pull-right">
					<a href="#" class="navbar-brand"><small></small></a>					
				</div>
			</div><!-- /.navbar-container -->
		</div>
		
		<div class="main-container ace-save-state" id="main-container">
			<script type="text/javascript">
				try{ace.settings.loadState('main-container')}catch(e){}
			</script>

			<div id="sidebar" class="sidebar                  responsive                    ace-save-state">
				<script type="text/javascript">
					try{ace.settings.loadState('sidebar')}catch(e){}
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
								<a href="#">Penjualan</a>
							</li>                            
                            <li>
								<a href="penjualan.php">Transaksi Penjualan</a>
							</li>                            
							<li class="active">Tambah Data</li>
						</ul><!-- /.breadcrumb -->
					</div>

					<div class="page-content">

                        <form class="form-horizontal" action="#" method="post" role="form">
						<div class="row">
							<div class="col-xs-12 col-sm-12">
								<div class="widget-box">
									<div class="widget-body">
										<div class="widget-main">	
                                            <br>
                                            <div class="row">
                                                <div class="col-xs-12 col-sm-5">
                                                    <div class="form-group">
                                                        <label class="col-sm-4 control-label no-padding-right" for="txtnopesanan"> No. Penjualan :</label>									
                                                        <div class="col-sm-7">
                                                            <input type="text" class="form-control" value="<?php echo fm_h($nobl); ?>" disabled />
                                                        </div>
                                                    </div>
                                                    <div class="form-group">
                                                        <label class="col-sm-4 control-label no-padding-right" for="form-field-1"> Tanggal :</label>									
                                                        <div class="col-sm-7">
                                                            <div class="input-group">
                                                                <input class="form-control date-picker" id="id-date-picker-1" name="id-date-picker-1" type="text" 
                                                                value="<?php echo $tanggal_order; ?>" autocomplete="off" disabled data-date-format="dd/mm/yyyy" />
                                                                <span class="input-group-addon">
                                                                    <i class="fa fa-calendar bigger-110"></i>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                                                                        <div class="form-group">
                                                        <label class="col-sm-3 control-label no-padding-right" for="txtuser"> Supplier :</label>									
                                                        <div class="col-sm-8">
                                                            <select class="col-xs-10 col-sm-12" name="cbosales" id="cbosales" disabled >
                                                            <option value="">- Pilih -</option>
                                                            <?php
                                                                $q = mysqli_query($koneksi,"select nosales, namasales FROM tblsales order by namasales asc");
                                                                while ($row1 = mysqli_fetch_array($q)){
                                                                    $k_id           = $row1['nosales'];
                                                                    $k_opis         = $row1['namasales'];
                                                            ?>
                                                            <option value='<?php echo $k_id; ?>' <?php if ($k_id == $no_sales){ echo 'selected'; } ?>><?php echo $k_opis; ?></option>
                                                            <?php
                                                                }
                                                            ?>
                                                            </select>
                                                        </div>
                                                    </div>                                                                                                        
                                                </div>
                                                <div class="col-xs-12 col-sm-2">

                                                </div>
                                                <div class="col-xs-12 col-sm-5">
                                                    <div class="form-group">
                                                        <label class="col-sm-3 control-label no-padding-right" for="txtuser"> User :</label>									
                                                        <div class="col-sm-8">
                                                            <input type="text" class="form-control" 
                                                            value="<?php echo $user_order; ?>" disabled />
                                                        </div>
                                                    </div>
                                                    <div class="form-group">
                                                        <label class="col-sm-3 control-label no-padding-right" for="txtuser"> Pelanggan :</label>									
                                                        <div class="col-sm-8">
                                                            <input type="text" id="txtkey" name="txtkey" class="col-xs-10 col-sm-12" 
                                                             value="<?php echo $namapelanggan; ?>" disabled />
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
										</div>
									</div>
								</div>	
							</div>
                        </div>
                        </form>

						<div class="row">
							<div class="col-xs-12 col-sm-12">
								<div class="widget-box">
									<div class="widget-body">
										<div class="widget-main">	
                                            <div class="row">
                                                <form class="form-horizontal" action="cari_item_penjualan_jl.php" method="post" role="form">                                            
                                                    <input type="hidden" name="txtnoorder" 
                                                    class="form-control" value="<?php echo fm_h($nobl); ?>"/>
                                                    <div class="col-xs-12 col-sm-3">
                                                        <div class="input-group">
                                                            <input type="text" id="txtcaribrg" name="txtcaribrg" 
                                                            class="form-control search-query" placeholder="Masukkan Kode/Nama Item.." 
                                                            value="<?php echo $txtcaribrg; ?>" />
                                                            <span class="input-group-btn">
                                                                <button type="submit" class="btn btn-purple btn-sm">
                                                                    <span class="ace-icon fa fa-search icon-on-right bigger-110"></span>
                                                                </button>
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <div class="col-xs-12 col-sm-4">
                                                        <input type="text" id="txtnamabrg" name="txtnamabrg" 
                                                        class="col-xs-10 col-sm-12" 
                                                        value="<?php echo $txtnamaitem; ?>" disabled />
                                                    </div>
                                                </form>      
                                                <form action="" method="post">
                                                    <input type="hidden" name="txtkdbarang" 
                                                    class="form-control" value="<?php echo $txtcaribrg; ?>"/>
                                                    
                                                    <div class="col-xs-12 col-sm-2">
                                                        <div class="form-group">
                                                            <label class="col-sm-6 control-label no-padding-right" for="form-field-1"> Jumlah: </label>
                                                            <div class="col-sm-6">
                                                                <input type="text" id="txtqty" name="txtqty" 
                                                                class="col-xs-10 col-sm-12" required autocomplete="off" />
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-xs-12 col-sm-2">
                                                        <div class="form-group">
                                                            <label class="col-sm-6 control-label no-padding-right" for="form-field-1"> Potongan: </label>
                                                            <div class="col-sm-6">
                                                                <input type="text" id="txtpot" name="txtpot" 
                                                                class="col-xs-10 col-sm-12" value="0" autocomplete="off" />
                                                            </div>
                                                        </div>
                                                    </div>                                                                                                        
                                                    <div class="col-xs-12 col-sm-1">
                                                        <button type="submit" 
                                                        class="btn btn-sm btn-primary" id="btnadd" name="btnadd">+</button>
                                                    </div> 
                                                </form>                                      
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
							<div class="col-xs-12 col-sm-12">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <td class="center" width="5%"></td>
                                            <td class="center" width="5%">No</td>
                                            <td width="15%">Kode</td>
                                            <td width="30%">Nama Item</td>
                                            <td align="right" width="8%">Pesan</td>
                                            <td align="right" width="8%">Jumlah</td>
                                            <td align="right" width="8%">Harga</td>
                                            <td align="right" width="8%">Pot.</td>
                                            <td align="right" width="13%">Total</td>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                            $no = 0 ;
                                            $sql = mysqli_query($koneksi,"SELECT 
                                                                        id, no_item, qty_order, quantity, 
                                                                        harga_jual, total, potongan 
                                                                        FROM tblpenjualan_detail 
                                                                        WHERE no_transaksi='$nobl' AND kd_cabang='{$_SESSION['_cabang']}'");
                                            while ($tampil = mysqli_fetch_array($sql)) {
                                                $no++;
                                                $no_item=$tampil['no_item'];
                                                $cari_kd=mysqli_query($koneksi,"SELECT namaitem 
                                                                                FROM tblitem 
                                                                                WHERE noitem='$no_item'");			
                                                $tm_cari=mysqli_fetch_array($cari_kd);
                                                $namaitem_tbl=$tm_cari['namaitem'];				 
                                        ?>
                                        <tr>
                                            <td class="center">
                                                <div class="btn-group">
                                                    <button data-toggle="dropdown" class="btn dropdown-toggle btn-minier btn-yellow">
                                                        Aksi
                                                        <span class="ace-icon fa fa-caret-down icon-on-right"></span>
                                                    </button>
                                                    <ul class="dropdown-menu dropdown-default">
                                                        <li>
                                                            <a href="penjualan_add_next.php?kd=<?php echo $tampil['id']; ?>&kdsup=<?php echo $cbosupplier; ?>">Pilih</a>
                                                        </li>
                                                    </ul>
                                                </div><!-- /.btn-group -->                                                        
                                            </td>	
                                            <td class="center"><?php echo $no ?></td>
                                            <td><?php echo $tampil['no_item']?></td>														
                                            <td><?php echo $namaitem_tbl; ?></td>		
                                            <td class="center"><?php echo $tampil['qty_order']?></td>
                                            <td class="center"><?php echo $tampil['quantity']?></td>														                                                                                                                
                                            <td align="right"><?php echo number_format($tampil['harga_jual'],0)?></td>														                                                        
                                            <td align="right"><?php echo number_format($tampil['potongan'],0)?></td>
                                            <td align="right"><?php echo number_format($tampil['total'],0)?></td>														                                                                                                                
                                        </tr>
                                    <?php
                                        }
                                    ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <form class="form-horizontal" action="save_penjualan.php" method="post" role="form">
                        <input type="hidden" name="no_order"  class="form-control" 
                        value="<?php echo fm_h($nobl); ?>"/>
                        
                        <div class="row">
							<div class="col-xs-12 col-sm-2">
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="ace-icon fa fa-save icon-on-right bigger-110"></i>
                                    &nbsp;Simpan
                                </button>
                            </div>
							<div class="col-xs-12 col-sm-2">
                                <button type="submit" class="btn disabled btn-block">
                                    <i class="ace-icon fa fa-print icon-on-right bigger-110"></i>
                                    &nbsp;Cetak
                                </button>                            
                            </div>
							<div class="col-xs-12 col-sm-2">
                                <button type="submit" class="btn disabled btn-block">
                                    <i class="ace-icon fa fa-pencil icon-on-right bigger-110"></i>
                                    &nbsp;Input 
                                </button>                            
                            </div>
							<div class="col-xs-12 col-sm-2">
                            
                            </div>
							<div class="col-xs-12 col-sm-4">
                                <div class="form-group">
                                    <label class="col-sm-6 control-label no-padding-right" for="form-field-1"> Sub Total : </label>
                                    <div class="col-sm-6">
                                        <input type="text" class="col-xs-10 col-sm-12" 
                                        value="<?php echo number_format($tot,0)?>" disabled />
                                        
                                        <input type="hidden" id="txttotal" name="txttotal" 
                                        class="form-control" value="<?php echo $tot; ?>"/>                                                                
                                    </div>
                                </div>                            
                                <div class="form-group">
                                    <label class="col-sm-6 control-label no-padding-right" for="form-field-1"> Potongan Faktur : </label>
                                    <div class="col-sm-2">
                                        <input type="text" class="col-xs-10 col-sm-12" 
                                        value="0" 
                                        id="txtpotfaktur_persen" name="txtpotfaktur_persen" autocomplete="off" />
                                    </div>
                                    <div class="col-sm-4">
                                        <input type="text" class="col-xs-10 col-sm-12" 
                                        value="0" 
                                        id="txtpotfaktur_nom" name="txtpotfaktur_nom" autocomplete="off" />
                                    </div>
                                </div>                                                            
                                <div class="form-group">
                                    <label class="col-sm-6 control-label no-padding-right" for="form-field-1"> Pajak : </label>
                                    <div class="col-sm-2">
                                        <input type="text" class="col-xs-10 col-sm-12" 
                                        value="0" 
                                        id="txtpajak_persen" name="txtpajak_persen" autocomplete="off" />
                                    </div>
                                    <div class="col-sm-4">
                                        <input type="text" class="col-xs-10 col-sm-12" 
                                        value="0" 
                                        id="txtpajak_nom1" name="txtpajak_nom1" disabled />

                                        <input type="hidden" id="txtpajak_nom" name="txtpajak_nom" 
                                        class="form-control" value="0"/>                                                                
                                    </div>
                                </div>   
                                <div class="form-group">
                                    <label class="col-sm-6 control-label no-padding-right" for="form-field-1"> Total Netto : </label>
                                    <div class="col-sm-6">
                                        <input type="text" class="col-xs-10 col-sm-12" 
                                        id="txtnet1" name="txtnet1" value="<?php echo number_format($tot,0)?>" disabled />

                                        <input type="hidden" id="txtnet" name="txtnet" 
                                        class="form-control" value="<?php echo number_format($tot,0)?>"/>                                                                
                                    </div>
                                </div>                                                                                                                     
                                <div class="form-group">
                                    <label class="col-sm-6 control-label no-padding-right" for="form-field-1"> DP/Uang Muka : </label>
                                    <div class="col-sm-6">
                                        <input type="text" class="col-xs-10 col-sm-12" 
                                        value="0" id="txtdp" name="txtdp" autocomplete="off" />
                                    </div>
                                </div>                                                                                                                     
                                <div class="form-group">
                                    <label class="col-sm-6 control-label no-padding-right" for="form-field-1"> Kekurangan : </label>
                                    <div class="col-sm-6">
                                        <input type="text" class="col-xs-10 col-sm-12" 
                                        id="txtkekurangan1" name="txtkekurangan1" 
                                        value="<?php echo number_format($tot,0)?>" disabled />

                                        <input type="hidden" id="txtkekurangan" name="txtkekurangan" 
                                        class="form-control" value="<?php echo number_format($tot,0)?>"/>                                                                
                                    </div>
                                </div>                                                                                                                                                     
                            </div>                            
                        </div>
                    </form>
                        
					</div><!-- /.page-content -->
				</div>
			</div><!-- /.main-content -->

			<a href="#" id="btn-scroll-up" class="btn-scroll-up btn btn-sm btn-inverse">
				<i class="ace-icon fa fa-angle-double-up icon-only bigger-110"></i>
			</a>
		</div><!-- /.main-container -->

		<!-- basic scripts -->

		<!--[if !IE]> -->
		<script src="assets/js/jquery-2.1.4.min.js"></script>

		<!-- <![endif]-->

		<!--[if IE]>
<script src="assets/js/jquery-1.11.3.min.js"></script>
<![endif]-->
		<script type="text/javascript">
			if('ontouchstart' in document.documentElement) document.write("<script src='assets/js/jquery.mobile.custom.min.js'>"+"<"+"/script>");
		</script>
		<script src="assets/js/bootstrap.min.js"></script>

		<!-- page specific plugin scripts -->

		<!--[if lte IE 8]>
		  <script src="assets/js/excanvas.min.js"></script>
		<![endif]-->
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
				$('#id-disable-check').on('click', function() {
					var inp = $('#form-input-readonly').get(0);
					if(inp.hasAttribute('disabled')) {
						inp.setAttribute('readonly' , 'true');
						inp.removeAttribute('disabled');
						inp.value="This text field is readonly!";
					}
					else {
						inp.setAttribute('disabled' , 'disabled');
						inp.removeAttribute('readonly');
						inp.value="This text field is disabled!";
					}
				});
			
			
				if(!ace.vars['touch']) {
					$('.chosen-select').chosen({allow_single_deselect:true}); 
					//resize the chosen on window resize
			
					$(window)
					.off('resize.chosen')
					.on('resize.chosen', function() {
						$('.chosen-select').each(function() {
							 var $this = $(this);
							 $this.next().css({'width': $this.parent().width()});
						})
					}).trigger('resize.chosen');
					//resize chosen on sidebar collapse/expand
					$(document).on('settings.ace.chosen', function(e, event_name, event_val) {
						if(event_name != 'sidebar_collapsed') return;
						$('.chosen-select').each(function() {
							 var $this = $(this);
							 $this.next().css({'width': $this.parent().width()});
						})
					});
			
			
					$('#chosen-multiple-style .btn').on('click', function(e){
						var target = $(this).find('input[type=radio]');
						var which = parseInt(target.val());
						if(which == 2) $('#form-field-select-4').addClass('tag-input-style');
						 else $('#form-field-select-4').removeClass('tag-input-style');
					});
				}
			
			
				$('[data-rel=tooltip]').tooltip({container:'body'});
				$('[data-rel=popover]').popover({container:'body'});
			
				autosize($('textarea[class*=autosize]'));
				
				$('textarea.limited').inputlimiter({
					remText: '%n character%s remaining...',
					limitText: 'max allowed : %n.'
				});
			
				$.mask.definitions['~']='[+-]';
				$('.input-mask-date').mask('99/99/9999');
				$('.input-mask-phone').mask('(999) 999-9999');
				$('.input-mask-eyescript').mask('~9.99 ~9.99 999');
				$(".input-mask-product").mask("a*-999-a999",{placeholder:" ",completed:function(){alert("Anda mengetik: "+this.val());}});
			
			
			
				$( "#input-size-slider" ).css('width','200px').slider({
					value:1,
					range: "min",
					min: 1,
					max: 8,
					step: 1,
					slide: function( event, ui ) {
						var sizing = ['', 'input-sm', 'input-lg', 'input-mini', 'input-small', 'input-medium', 'input-large', 'input-xlarge', 'input-xxlarge'];
						var val = parseInt(ui.value);
						$('#form-field-4').attr('class', sizing[val]).attr('placeholder', '.'+sizing[val]);
					}
				});
			
				$( "#input-span-slider" ).slider({
					value:1,
					range: "min",
					min: 1,
					max: 12,
					step: 1,
					slide: function( event, ui ) {
						var val = parseInt(ui.value);
						$('#form-field-5').attr('class', 'col-xs-'+val).val('.col-xs-'+val);
					}
				});
			
			
				
				//"jQuery UI Slider"
				//range slider tooltip example
				$( "#slider-range" ).css('height','200px').slider({
					orientation: "vertical",
					range: true,
					min: 0,
					max: 100,
					values: [ 17, 67 ],
					slide: function( event, ui ) {
						var val = ui.values[$(ui.handle).index()-1] + "";
			
						if( !ui.handle.firstChild ) {
							$("<div class='tooltip right in' style='display:none;left:16px;top:-6px;'><div class='tooltip-arrow'></div><div class='tooltip-inner'></div></div>")
							.prependTo(ui.handle);
						}
						$(ui.handle.firstChild).show().children().eq(1).text(val);
					}
				}).find('span.ui-slider-handle').on('blur', function(){
					$(this.firstChild).hide();
				});
				
				
				$( "#slider-range-max" ).slider({
					range: "max",
					min: 1,
					max: 10,
					value: 2
				});
				
				$( "#slider-eq > span" ).css({width:'90%', 'float':'left', margin:'15px'}).each(function() {
					// read initial values from markup and remove that
					var value = parseInt( $( this ).text(), 10 );
					$( this ).empty().slider({
						value: value,
						range: "min",
						animate: true
						
					});
				});
				
				$("#slider-eq > span.ui-slider-purple").slider('disable');//disable third item
			
				
				$('#id-input-file-1 , #id-input-file-2').ace_file_input({
					no_file:'No File ...',
					btn_choose:'Choose',
					btn_change:'Change',
					droppable:false,
					onchange:null,
					thumbnail:false //| true | large
					//whitelist:'gif|png|jpg|jpeg'
					//blacklist:'exe|php'
					//onchange:''
					//
				});
				//pre-show a file name, for example a previously selected file
				//$('#id-input-file-1').ace_file_input('show_file_list', ['myfile.txt'])
			
			
				$('#id-input-file-3').ace_file_input({
					style: 'well',
					btn_choose: 'Drop files here or click to choose',
					btn_change: null,
					no_icon: 'ace-icon fa fa-cloud-upload',
					droppable: true,
					thumbnail: 'small'//large | fit
					//,icon_remove:null//set null, to hide remove/reset button
					/**,before_change:function(files, dropped) {
						//Check an example below
						//or examples/file-upload.html
						return true;
					}*/
					/**,before_remove : function() {
						return true;
					}*/
					,
					preview_error : function(filename, error_code) {
						//name of the file that failed
						//error_code values
						//1 = 'FILE_LOAD_FAILED',
						//2 = 'IMAGE_LOAD_FAILED',
						//3 = 'THUMBNAIL_FAILED'
						//alert(error_code);
					}
			
				}).on('change', function(){
					//console.log($(this).data('ace_input_files'));
					//console.log($(this).data('ace_input_method'));
				});
				
				
				//$('#id-input-file-3')
				//.ace_file_input('show_file_list', [
					//{type: 'image', name: 'name of image', path: 'http://path/to/image/for/preview'},
					//{type: 'file', name: 'hello.txt'}
				//]);
			
				
				
			
				//dynamically change allowed formats by changing allowExt && allowMime function
				$('#id-file-format').removeAttr('checked').on('change', function() {
					var whitelist_ext, whitelist_mime;
					var btn_choose
					var no_icon
					if(this.checked) {
						btn_choose = "Drop images here or click to choose";
						no_icon = "ace-icon fa fa-picture-o";
			
						whitelist_ext = ["jpeg", "jpg", "png", "gif" , "bmp"];
						whitelist_mime = ["image/jpg", "image/jpeg", "image/png", "image/gif", "image/bmp"];
					}
					else {
						btn_choose = "Drop files here or click to choose";
						no_icon = "ace-icon fa fa-cloud-upload";
						
						whitelist_ext = null;//all extensions are acceptable
						whitelist_mime = null;//all mimes are acceptable
					}
					var file_input = $('#id-input-file-3');
					file_input
					.ace_file_input('update_settings',
					{
						'btn_choose': btn_choose,
						'no_icon': no_icon,
						'allowExt': whitelist_ext,
						'allowMime': whitelist_mime
					})
					file_input.ace_file_input('reset_input');
					
					file_input
					.off('file.error.ace')
					.on('file.error.ace', function(e, info) {
						//console.log(info.file_count);//number of selected files
						//console.log(info.invalid_count);//number of invalid files
						//console.log(info.error_list);//a list of errors in the following format
						
						//info.error_count['ext']
						//info.error_count['mime']
						//info.error_count['size']
						
						//info.error_list['ext']  = [list of file names with invalid extension]
						//info.error_list['mime'] = [list of file names with invalid mimetype]
						//info.error_list['size'] = [list of file names with invalid size]
						
						
						/**
						if( !info.dropped ) {
							//perhapse reset file field if files have been selected, and there are invalid files among them
							//when files are dropped, only valid files will be added to our file array
							e.preventDefault();//it will rest input
						}
						*/
						
						
						//if files have been selected (not dropped), you can choose to reset input
						//because browser keeps all selected files anyway and this cannot be changed
						//we can only reset file field to become empty again
						//on any case you still should check files with your server side script
						//because any arbitrary file can be uploaded by user and it's not safe to rely on browser-side measures
					});
					
					
					/**
					file_input
					.off('file.preview.ace')
					.on('file.preview.ace', function(e, info) {
						console.log(info.file.width);
						console.log(info.file.height);
						e.preventDefault();//to prevent preview
					});
					*/
				
				});
			
				$('#spinner1').ace_spinner({value:0,min:0,max:200,step:10, btn_up_class:'btn-info' , btn_down_class:'btn-info'})
				.closest('.ace-spinner')
				.on('changed.fu.spinbox', function(){
					//console.log($('#spinner1').val())
				}); 
				$('#spinner2').ace_spinner({value:0,min:0,max:10000,step:100, touch_spinner: true, icon_up:'ace-icon fa fa-caret-up bigger-110', icon_down:'ace-icon fa fa-caret-down bigger-110'});
				$('#spinner3').ace_spinner({value:0,min:-100,max:100,step:10, on_sides: true, icon_up:'ace-icon fa fa-plus bigger-110', icon_down:'ace-icon fa fa-minus bigger-110', btn_up_class:'btn-success' , btn_down_class:'btn-danger'});
				$('#spinner4').ace_spinner({value:0,min:-100,max:100,step:10, on_sides: true, icon_up:'ace-icon fa fa-plus', icon_down:'ace-icon fa fa-minus', btn_up_class:'btn-purple' , btn_down_class:'btn-purple'});
			
				//$('#spinner1').ace_spinner('disable').ace_spinner('value', 11);
				//or
				//$('#spinner1').closest('.ace-spinner').spinner('disable').spinner('enable').spinner('value', 11);//disable, enable or change value
				//$('#spinner1').closest('.ace-spinner').spinner('value', 0);//reset to 0
			
			
				//datepicker plugin
				//link
				$('.date-picker').datepicker({
					autoclose: true,
					todayHighlight: true
				})
				//show datepicker when clicking on the icon
				.next().on(ace.click_event, function(){
					$(this).prev().focus();
				});
			
				//or change it into a date range picker
				$('.input-daterange').datepicker({autoclose:true});
			
			
				//to translate the daterange picker, please copy the "examples/daterange-fr.js" contents here before initialization
				$('input[name=date-range-picker]').daterangepicker({
					'applyClass' : 'btn-sm btn-success',
					'cancelClass' : 'btn-sm btn-default',
					locale: {
						applyLabel: 'Apply',
						cancelLabel: 'Cancel',
					}
				})
				.prev().on(ace.click_event, function(){
					$(this).next().focus();
				});
			
			
				$('#timepicker1').timepicker({
					minuteStep: 1,
					showSeconds: true,
					showMeridian: false,
					disableFocus: true,
					icons: {
						up: 'fa fa-chevron-up',
						down: 'fa fa-chevron-down'
					}
				}).on('focus', function() {
					$('#timepicker1').timepicker('showWidget');
				}).next().on(ace.click_event, function(){
					$(this).prev().focus();
				});
				
				
			
				
				if(!ace.vars['old_ie']) $('#date-timepicker1').datetimepicker({
				 //format: 'MM/DD/YYYY h:mm:ss A',//use this option to display seconds
				 icons: {
					time: 'fa fa-clock-o',
					date: 'fa fa-calendar',
					up: 'fa fa-chevron-up',
					down: 'fa fa-chevron-down',
					previous: 'fa fa-chevron-left',
					next: 'fa fa-chevron-right',
					today: 'fa fa-arrows ',
					clear: 'fa fa-trash',
					close: 'fa fa-times'
				 }
				}).next().on(ace.click_event, function(){
					$(this).prev().focus();
				});
				
			
				$('#colorpicker1').colorpicker();
				//$('.colorpicker').last().css('z-index', 2000);//if colorpicker is inside a modal, its z-index should be higher than modal'safe
			
				$('#simple-colorpicker-1').ace_colorpicker();
				//$('#simple-colorpicker-1').ace_colorpicker('pick', 2);//select 2nd color
				//$('#simple-colorpicker-1').ace_colorpicker('pick', '#fbe983');//select #fbe983 color
				//var picker = $('#simple-colorpicker-1').data('ace_colorpicker')
				//picker.pick('red', true);//insert the color if it doesn't exist
			
			
				$(".knob").knob();
				
				
				var tag_input = $('#form-field-tags');
				try{
					tag_input.tag(
					  {
						placeholder:tag_input.attr('placeholder'),
						//enable typeahead by specifying the source array
						source: ace.vars['US_STATES'],//defined in ace.js >> ace.enable_search_ahead
						/**
						//or fetch data from database, fetch those that match "query"
						source: function(query, process) {
						  $.ajax({url: 'remote_source.php?q='+encodeURIComponent(query)})
						  .done(function(result_items){
							process(result_items);
						  });
						}
						*/
					  }
					)
			
					//programmatically add/remove a tag
					var $tag_obj = $('#form-field-tags').data('tag');
					$tag_obj.add('Programmatically Added');
					
					var index = $tag_obj.inValues('some tag');
					$tag_obj.remove(index);
				}
				catch(e) {
					//display a textarea for old IE, because it doesn't support this plugin or another one I tried!
					tag_input.after('<textarea id="'+tag_input.attr('id')+'" name="'+tag_input.attr('name')+'" rows="3">'+tag_input.val()+'</textarea>').remove();
					//autosize($('#form-field-tags'));
				}
				
				
				/////////
				$('#modal-form input[type=file]').ace_file_input({
					style:'well',
					btn_choose:'Drop files here or click to choose',
					btn_change:null,
					no_icon:'ace-icon fa fa-cloud-upload',
					droppable:true,
					thumbnail:'large'
				})
				
				//chosen plugin inside a modal will have a zero width because the select element is originally hidden
				//and its width cannot be determined.
				//so we set the width after modal is show
				$('#modal-form').on('shown.bs.modal', function () {
					if(!ace.vars['touch']) {
						$(this).find('.chosen-container').each(function(){
							$(this).find('a:first-child').css('width' , '210px');
							$(this).find('.chosen-drop').css('width' , '210px');
							$(this).find('.chosen-search input').css('width' , '200px');
						});
					}
				})
				/**
				//or you can activate the chosen plugin after modal is shown
				//this way select element becomes visible with dimensions and chosen works as expected
				$('#modal-form').on('shown', function () {
					$(this).find('.modal-chosen').chosen();
				})
				*/
			
				
				
				$(document).one('ajaxloadstart.page', function(e) {
					autosize.destroy('textarea[class*=autosize]')
					
					$('.limiterBox,.autosizejs').remove();
					$('.daterangepicker.dropdown-menu,.colorpicker.dropdown-menu,.bootstrap-datetimepicker-widget.dropdown-menu').remove();
				});
			
			});
		</script>
        
<script type="text/javascript">
    $(document).ready(function() {
        $("#txtpotfaktur_persen").keyup(function() {
            var subtotal = $("#txttotal").val();
            var potfkt_persen  = $("#txtpotfaktur_persen").val();
            var txtpajak_nom = $("#txtpajak_nom").val();
            var txtdp = $("#txtdp").val();
                        
            var potfkt_nom = (parseInt(potfkt_persen))/100 * parseInt(subtotal);
            var net = parseInt(subtotal)-parseInt(potfkt_nom)+parseInt(txtpajak_nom);
            var kekurangan = parseInt(net)-parseInt(txtdp);
            
            $("#txtpotfaktur_nom").val(potfkt_nom);
            $("#txtnet").val(net);
            $("#txtnet1").val(net);
            $("#txtkekurangan").val(kekurangan);            
            $("#txtkekurangan1").val(kekurangan);                        
        });
    });
</script>

<script type="text/javascript">
    $(document).ready(function() {
        $("#txtpotfaktur_nom").keyup(function() {
            var subtotal = $("#txttotal").val();
            var potfkt_nom  = $("#txtpotfaktur_nom").val();
            var txtpajak_nom = $("#txtpajak_nom").val();
            var txtdp = $("#txtdp").val();
            
            var potfkt_persen = (parseInt(potfkt_nom)/parseInt(subtotal))*100;
            var net = parseInt(subtotal)-parseInt(potfkt_nom)+parseInt(txtpajak_nom);
            var kekurangan = parseInt(net)-parseInt(txtdp);
            
            $("#txtpotfaktur_persen").val(potfkt_persen);
            $("#txtnet").val(net);
            $("#txtnet1").val(net);            
            $("#txtkekurangan").val(kekurangan);            
            $("#txtkekurangan1").val(kekurangan);                                    
        });
    });
</script>

<script type="text/javascript">
    $(document).ready(function() {
        $("#txtpajak_persen").keyup(function() {
            var subtotal = $("#txttotal").val();
            var potfaktur_nom = $("#txtpotfaktur_nom").val();
            var pajak_persen  = $("#txtpajak_persen").val();
            var txtdp = $("#txtdp").val();
            
            var pajak_nom = (parseInt(pajak_persen)/100)*parseInt(subtotal);
            var net = parseInt(subtotal)-parseInt(potfaktur_nom)+parseInt(pajak_nom);
            var kekurangan = parseInt(net)-parseInt(txtdp);
            
            $("#txtpajak_nom").val(pajak_nom);
            $("#txtpajak_nom1").val(pajak_nom);
            $("#txtnet").val(net);
            $("#txtnet1").val(net);            
            $("#txtkekurangan").val(kekurangan);            
            $("#txtkekurangan1").val(kekurangan);                                                
        });
    });
</script>

<script type="text/javascript">
    $(document).ready(function() {
        $("#txtdp").keyup(function() {
            var net = $("#txtnet").val();
            var txtdp = $("#txtdp").val();
            var kekurangan = parseInt(net)-parseInt(txtdp);
            
            $("#txtkekurangan").val(kekurangan);            
            $("#txtkekurangan1").val(kekurangan);                                                
        });
    });
</script>
        
	</body>
</html>

<?php 
	}
?>
