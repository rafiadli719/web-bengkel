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
                $sql_query="SELECT *, DATE_FORMAT(tanggal,'%d/%m/%Y') AS tanggal_trx FROM view_pembayaran_piutang 
                                    WHERE kd_cabang='".addslashes($_SESSION['_cabang'])."' AND 
                                    (tanggal>='$tglmulai' AND 
                                    tanggal<='$tglselesai') 
                                    ORDER BY tanggal, no_transaksi";      

            // ---- SQL Total Data -----                            
                $cari_kd=mysqli_query($koneksi,"SELECT 
                                                count(*) as tot 
                                                FROM view_pembayaran_piutang 
                                                WHERE kd_cabang='".addslashes($_SESSION['_cabang'])."' AND 
                                                (tanggal>='$tglmulai' AND 
                                                tanggal<='$tglselesai')");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $tot=$tm_cari['tot'];  
                $hasil_cari="Hasil Pencarian ditemukan ".$tot." data";             
            } else {
            // ---- SQL Hasil Data ----- 
                $sql_query="SELECT *, DATE_FORMAT(tanggal,'%d/%m/%Y') AS tanggal_trx FROM view_pembayaran_piutang 
                                    WHERE kd_cabang='".addslashes($_SESSION['_cabang'])."' AND 
                                    (tanggal>='$tglmulai' AND 
                                    tanggal<='$tglselesai') AND 
                                    (no_pelanggan like '%".$nopelanggan."%') OR 
                                    (namapelanggan like '%".$nopelanggan."%') 
                                    ORDER BY tanggal, no_transaksi";                   

            // ---- SQL Total Data -----                            
                $cari_kd=mysqli_query($koneksi,"SELECT 
                                                count(*) as tot 
                                                FROM view_pembayaran_piutang 
                                                WHERE kd_cabang='".addslashes($_SESSION['_cabang'])."' AND 
                                                (tanggal>='$tglmulai' AND 
                                                tanggal<='$tglselesai') AND 
                                                (no_pelanggan like '%".$nopelanggan."%') OR 
                                    (namapelanggan like '%".$nopelanggan."%')");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $tot=$tm_cari['tot'];  
                $hasil_cari="Hasil Pencarian ditemukan ".$tot." data";                
            }
            

    $nama_file="Laporan Pembayaran Piutang ".$tgl_pilih_dari." s/d ".$tgl_pilih_sampai.".pdf";
		
	require_once("dompdf/autoload.inc.php");
	use Dompdf\Dompdf;
	$dompdf = new Dompdf();
	$query = mysqli_query($koneksi,$sql_query);
	
	$html = '<table style="margin: 0 0pt; width: 100%; border-collapse:collapse;" border="0">
                <tr>
                    <td align="center"><b>Laporan Pembayaran Piutang <br>Periode '.$tgl_pilih_dari.' s/d '.$tgl_pilih_sampai.'</b></td>
                </tr>
            </table>
            <br>
            <table style="margin: 0 0pt; width: 100%; border-collapse:collapse;" border="1">											
                <tr>																			
                                            <td bgcolor="gainsboro" align="center" width="5%"><b>No</b></td>                                                                        
                                            <td bgcolor="gainsboro" width="15%"><b>No. Transaksi</b></td>
                                            <td bgcolor="gainsboro" align="center" width="10%"><b>Tanggal</b></td>                                            
                                            <td bgcolor="gainsboro" width="10%"><b>Kode Pelanggan</b></td>
                                            <td bgcolor="gainsboro" width="45%"><b>Nama Pelanggan</b></td>
                                            <td bgcolor="gainsboro" align="right" width="15%"><b>Total Bayar</b></td>
                </tr>';
            
                $no = 1;
                $tot_byr=0;
                while($row = mysqli_fetch_array($query))
                    {
                        $tot_byr=$tot_byr+$row['total_bayar'];
														
            $html .= "<tr>
                <td align=center>".$no."</td>
                <td align=center>".$row['no_transaksi']."</td>
                <td align=center>".$row['tanggal_trx']."</td>
                <td>".$row['no_pelanggan']."</td>		
                <td>".$row['namapelanggan']."</td>		
                <td align=right>".number_format($row['total_bayar'])."</td>
            </tr>";
            $no++;
            }

            $html .= "<tr>
                <td colspan=5 align=right>Total : &nbsp;</td>
                <td align=right>".number_format($tot_byr)."</td>
            </tr>";
            
$html .= "</table></html>";
$dompdf->loadHtml($html);
// Setting ukuran dan orientasi kertas
$dompdf->setPaper('A4', 'landscape');
// Rendering dari HTML Ke PDF
$dompdf->render();
// Melakukan output file Pdf
$dompdf->stream($nama_file);
?>
