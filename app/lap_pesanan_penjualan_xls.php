<?php
require_once __DIR__ . '/../config/sql_safe.php'; // fm_sql_str / fm_sql_num
    session_start();
    if (empty($_SESSION['_iduser'])) { header("location:../index.php"); exit; }
    include "../config/koneksi.php";
                
    date_default_timezone_set('Asia/Jakarta');
    $waktuaja_skr=date('h:i');
    function ubahformatTgl($tanggal) {
        $pisah = explode('/',$tanggal);
        $urutan = array($pisah[2],$pisah[1],$pisah[0]);
        $satukan = implode('-',$urutan);
        return $satukan;
    }
                
	$tgl_pilih_dari= mysqli_real_escape_string($koneksi, $_GET['stgl1']);
	$tgl_pilih_sampai= mysqli_real_escape_string($koneksi, $_GET['stgl2']);	
	$nopelanggan= mysqli_real_escape_string($koneksi, $_GET['ssup']);	
    
    $tglmulai = fm_sql_str(ubahformatTgl($_GET['stgl1'])); 
    $tglselesai = fm_sql_str(ubahformatTgl($_GET['stgl2'])); 
                
            if($nopelanggan=='') {
            // ---- SQL Hasil Data ----- 
                $sql_query="SELECT *, DATE_FORMAT(tanggal,'%d/%m/%Y') AS tanggal_trx 
                FROM view_pesanan_penjualan_h 
                                    WHERE kd_cabang='".addslashes($_SESSION['_cabang'])."' AND 
                                    (tanggal>='$tglmulai' AND 
                                    tanggal<='$tglselesai') 
                                    ORDER BY tanggal, no_order";      

            // ---- SQL Total Data -----                            
                $cari_kd=mysqli_query($koneksi,"SELECT 
                                                count(*) as tot 
                                                FROM view_pesanan_penjualan_h 
                                                WHERE kd_cabang='".addslashes($_SESSION['_cabang'])."' AND 
                                                (tanggal>='$tglmulai' AND 
                                                tanggal<='$tglselesai')");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $tot=$tm_cari['tot'];  
                $hasil_cari="Hasil Pencarian ditemukan ".$tot." data";             
            } else {
            // ---- SQL Hasil Data ----- 
                $sql_query="SELECT *, DATE_FORMAT(tanggal,'%d/%m/%Y') AS tanggal_trx 
                FROM view_pesanan_penjualan_h 
                                    WHERE kd_cabang='".addslashes($_SESSION['_cabang'])."' AND 
                                    (tanggal>='$tglmulai' AND 
                                    tanggal<='$tglselesai') AND 
                                    (no_pelanggan like '%".$nopelanggan."%') OR 
                                    (namapelanggan like '%".$nopelanggan."%') 
                                    ORDER BY tanggal, no_order";                   

            // ---- SQL Total Data -----                            
                $cari_kd=mysqli_query($koneksi,"SELECT 
                                                count(*) as tot 
                                                FROM view_pesanan_penjualan_h 
                                                WHERE kd_cabang='".addslashes($_SESSION['_cabang'])."' AND 
                                                (tanggal>='$tglmulai' AND 
                                                tanggal<='$tglselesai') AND 
                                                (no_pelanggan like '%".$nopelanggan."%') OR 
                                    (namapelanggan like '%".$nopelanggan."%')");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $tot=$tm_cari['tot'];  
                $hasil_cari="Hasil Pencarian ditemukan ".$tot." data";                
            }
            

    $nama_file="Laporan Pesanan Penjualan ".$tgl_pilih_dari." s/d ".$tgl_pilih_sampai.".xls";
?>

<!DOCTYPE html>
<html>
<head>
	<title></title>
</head>
<body>
	<style type="text/css">
	body{
		font-family: sans-serif;
	}
	table{
		margin: 20px auto;
		border-collapse: collapse;
	}
	table th,
	table td{
		border: 1px solid #3c3c3c;
		padding: 3px 8px;

	}
	a{
		background: blue;
		color: #fff;
		padding: 8px 10px;
		text-decoration: none;
		border-radius: 2px;
	}
	</style>

	<?php
	header("Content-type: application/vnd-ms-excel");
	header("Content-Disposition: attachment; filename=$nama_file");
	?>


										<b>
										<h4>
										Laporan Pesanan Penjualan<br> Periode <?php echo fm_h($tgl_pilih_dari); ?>&nbsp;s/d&nbsp;<?php echo fm_h($tgl_pilih_sampai); ?>
										</h4>
										</b> 

	<table border="1" cellspacing="0" style="width: 100%">
												<tr>																			
                                            <td bgcolor="gainsboro" align="center" width="5%"><b>No</b></td>
                                            <td bgcolor="gainsboro" align="center" width="10%"><b>No. Pesanan</b></td>
                                            <td bgcolor="gainsboro" align="center" width="9%"><b>Tanggal</b></td>
                                            <td bgcolor="gainsboro" width="9%"><b>Kode Pelanggan</b></td>
                                            <td bgcolor="gainsboro" width="10%"><b>Nama Pelanggan</b></td>
                                            <td bgcolor="gainsboro" width="10%"><b>Sales</b></td>
                                            <td bgcolor="gainsboro" width="9%" align="right"><b>Total Jumlah</b></td>
                                            <td bgcolor="gainsboro" width="10%" align="right"><b>Total Order</b></td>
                                            <td bgcolor="gainsboro" width="9%" align="right"><b>Diskon</b></td>
                                            <td bgcolor="gainsboro" width="9%" align="right"><b>Pajak</b></td>
                                            <td bgcolor="gainsboro" width="10%" align="right"><b>Total Akhir</b></td>
												</tr>
		<?php 

$query = mysqli_query($koneksi,$sql_query);
		$no = 0;
        $tot_qty=0;
                $tot_jual=0;
                
                $tot_diskon=0;
                $tot_pajak=0;
                $tot_akhir=0;
while($row = mysqli_fetch_array($query))
{
                                                $no++;
                                            $status_order=$row['status'];
                                            if($status_order=='0') {
                                                $ket_status="Open";
                                            } else {
                                                $ket_status="Closed";
                                            }
                                            $tot_qty=$tot_qty+$row['total_qty'];
                                            $tot_jual=$tot_jual+$row['total_akhir'];
                                            $tot_diskon=$tot_diskon+$row['diskon'];
                                            $tot_pajak=$tot_pajak+$row['pajak'];  
                                            $tot_akhir=$tot_akhir+$row['total_akhir'];
																						?>
<tr>
                                            <td align="center"><?php echo $no; ?></td>														
                                            <td align="center"><?php echo $row['no_order']?></td>														
                                            <td align="center"><?php echo $row['tanggal_trx']?></td>	
                                            <td><?php echo $row['no_pelanggan']?></td>									
                                            <td><?php echo $row['namapelanggan']?></td>	
                                            <td><?php echo $row['namasales']?></td>	
                                            <td align="center"><?php echo $row['total_qty']?></td>
                                            
                                            <td align="right"><?php echo $row['total_jual']?></td>
                                            <td align="right"><?php echo $row['diskon']?></td>
                                            <td align="right"><?php echo $row['pajak']?></td>
                                            <td align="right"><?php echo $row['total_akhir']?></td>
        </tr>



		<?php 
		}
		?>
                                        <tr>
                                            <td colspan="6" align="right" bgcolor="gainsboro"><b>Total : &nbsp;</b></td>														
                                            <td align="center" bgcolor="gainsboro"><b><?php echo $tot_qty; ?></b></td>
                                            <td align="right" bgcolor="gainsboro"><b><?php echo $tot_jual; ?></b></td>

                                            <td align="right" bgcolor="gainsboro"><b><?php echo $tot_diskon; ?></b></td>
                                            <td align="right" bgcolor="gainsboro"><b><?php echo $tot_pajak; ?></b></td>
                                            <td align="right" bgcolor="gainsboro"><b><?php echo $tot_akhir; ?></b></td>                                            
                                        </tr>        
	</table>
</body>
</html>
