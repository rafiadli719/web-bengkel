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
    
    $tglmulai = fm_sql_str(ubahformatTgl($_GET['stgl1'])); 
    $tglselesai = fm_sql_str(ubahformatTgl($_GET['stgl2'])); 
                
            // ---- SQL Hasil Data ----- 
                $sql_query="SELECT *, DATE_FORMAT(tanggal,'%d/%m/%Y') AS tanggal_trx 
                FROM tbitem_keluar_header 
                                    WHERE kd_cabang='".addslashes($_SESSION['_cabang'])."' AND 
                                    (tanggal>='$tglmulai' AND 
                                    tanggal<='$tglselesai') 
                                    ORDER BY tanggal, no_transaksi";      

            // ---- SQL Total Data -----                            
                $cari_kd=mysqli_query($koneksi,"SELECT 
                                                count(*) as tot 
                                                FROM tbitem_keluar_header 
                                                WHERE kd_cabang='".addslashes($_SESSION['_cabang'])."' AND 
                                                (tanggal>='$tglmulai' AND 
                                                tanggal<='$tglselesai')");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $tot=$tm_cari['tot'];  
                $hasil_cari="Hasil Pencarian ditemukan ".$tot." data";             

            

    $nama_file="Laporan Penyesuaian Stok (Item Keluar) ".$tgl_pilih_dari." s/d ".$tgl_pilih_sampai.".pdf";
		
	require_once("dompdf/autoload.inc.php");
	use Dompdf\Dompdf;
	$dompdf = new Dompdf();
	$query = mysqli_query($koneksi,$sql_query);
	
	$html = '<table style="margin: 0 0pt; width: 100%; border-collapse:collapse;" border="0">
                <tr>
                    <td align="center"><b>Laporan Penyesuaian Stok (Item Keluar) <br>Periode '.$tgl_pilih_dari.' s/d '.$tgl_pilih_sampai.'</b></td>
                </tr>
            </table>
            <br>
            <table style="margin: 0 0pt; width: 100%; border-collapse:collapse;" border="1">											
                <tr>																			
                                            <td bgcolor="gainsboro" align="center" width="5%"><b>No</b></td>                                                                        
                                            <td bgcolor="gainsboro" width="10%"><b>No. Transaksi</b></td>
                                            <td bgcolor="gainsboro" class="center" width="10%"><b>Tanggal</b></td>
                                            <td bgcolor="gainsboro" width="75%">Keterangan</td>
                </tr>';
            
                $no = 1;
                while($row = mysqli_fetch_array($query))
                    {
														
            $html .= "<tr>
                <td align=center>".$no."</td>
                <td>".$row['no_transaksi']."</td>
                <td align=center>".$row['tanggal_trx']."</td>
                <td>".$row['note']."</td>		
            </tr>";
            $no++;
            }
            
$html .= "</table></html>";
$dompdf->loadHtml($html);
// Setting ukuran dan orientasi kertas
$dompdf->setPaper('A4', 'landscape');
// Rendering dari HTML Ke PDF
$dompdf->render();
// Melakukan output file Pdf
$dompdf->stream($nama_file);
?>
