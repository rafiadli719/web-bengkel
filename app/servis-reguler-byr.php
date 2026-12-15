<?php
require_once __DIR__ . '/../config/sql_safe.php'; // fm_sql_str / fm_sql_num
	session_start();
	if(empty($_SESSION['_iduser'])){
		header("location:../index.php");
	} else {
		$id_user=$_SESSION['_iduser'];		
        $kd_cabang=$_SESSION['_cabang'];        
		include "../config/koneksi.php";
        include "_include_customer_vehicle_sync.php";
        include_once "../lib/rbac.php";
        rbac_require_any(array('service_update','input_servis_read','servis_reguler_read','servis_menu_read'));
        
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

    // ------- Data Cabang ----------
		$cari_kd=mysqli_query($koneksi,"SELECT 
                                        nama_cabang, tipe_cabang 
                                        FROM tbcabang 
                                        WHERE kode_cabang='$kd_cabang'");			
		$tm_cari=mysqli_fetch_array($cari_kd);
		$nama_cabang=$tm_cari['nama_cabang'];				        
        $tipe_cabang=$tm_cari['tipe_cabang'];	
    // --------------------				        
        
		$no_service=mysqli_real_escape_string($koneksi, $_GET['snoserv']);
        $txtcaribrg = fm_sql_str($_GET['kd'] ?? '');
        $txtcarisrv = fm_sql_str($_GET['kdjasa'] ?? '');
        $txtcariwo = fm_sql_str($_GET['kdwo'] ?? '');
        
		$cari_kd=mysqli_query($koneksi,"SELECT 
                                        tanggal, 
                                        DATE_FORMAT(tanggal,'%d/%m/%Y') AS tanggal_serv, 
                                        jam, no_pelanggan, no_polisi, 
                                        total, 
                                        diskon_persen, diskon_nom, 
                                        ppn_persen, ppn_nom, 
                                        total_grand, status_servis
                                        FROM tblservice
                                        WHERE no_service='$no_service' AND kd_cabang='$kd_cabang'");
		$tm_cari=mysqli_fetch_array($cari_kd);	
		$tanggal=$tm_cari['tanggal_serv'];                
        $tanggal_srv=$tm_cari['tanggal'];
		$jam=$tm_cari['jam'];        
		$kode_pelanggan=$tm_cari['no_pelanggan'];        
		$no_polisi=$tm_cari['no_polisi'];        
		$diskon_persen=$tm_cari['diskon_persen'];        
		$ppn_persen=$tm_cari['ppn_persen'];
        $status_servis=$tm_cari['status_servis'] ?? 'datang';        
                
        $customerRow = fitmotorFindCustomerForService($koneksi, $kode_pelanggan, $no_polisi);
        $bundle = fitmotorGetCustomerVehicleBundle($koneksi, $no_polisi, $kode_pelanggan);
        $vehicleRow = $bundle['vehicle'] ?? [];
        $bundleCustomer = $bundle['customer'] ?? [];
		$namapelanggan=$customerRow['namapelanggan'] ?? ($bundleCustomer['namapelanggan'] ?? '');
		$pemilik=$vehicleRow['pemilik'] ?? '';
		$jenis=$vehicleRow['jenis'] ?? '';
		$merek=$vehicleRow['merek'] ?? ($vehicleRow['tipe'] ?? '');
		$warna=$vehicleRow['warna'] ?? '';
		$no_rangka=$vehicleRow['no_rangka'] ?? '';
		$no_mesin=$vehicleRow['no_mesin'] ?? '';
        
        $km_skr="";
        $km_berikut="";

            // == Total dari Item & Waktu Service ==============
                $cari_kd=mysqli_query($koneksi,"SELECT sum(total) as tot, 
                                                sum(waktu) as tot_waktu 
                                                FROM tblservis_jasa 
                                                WHERE 
                                                no_service='$no_service' AND kd_cabang IN ('{$_SESSION['_cabang']}','')");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $total_service=(float)($tm_cari['tot'] ?? 0); 
                $total_waktu=(int)($tm_cari['tot_waktu'] ?? 0); // NULL (tanpa jasa) -> 0, kolom int strict  

            // == Total dari Item Barang ==============
                $cari_kd=mysqli_query($koneksi,"SELECT sum(total) as tot 
                                                FROM tblservis_barang 
                                                WHERE 
                                                no_service='$no_service' AND kd_cabang IN ('{$_SESSION['_cabang']}','')");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $total_barang=(float)($tm_cari['tot'] ?? 0); 
        
        $tot=$total_service+$total_barang;
        $diskon_rp=($diskon_persen/100)*$tot;
        $ppn_rp=($ppn_persen/100)*$tot;
        $net=$tot-$diskon_rp+$ppn_rp;
        $bayar=$net;
        $kembalian=$bayar-$net;
        
        // Cek work order
        if($txtcariwo=='') {
            $txtnamawo="";            
        } else {
            $cari_kd=mysqli_query($koneksi,"SELECT nama_wo 
                                            FROM tbworkorderheader 
                                            WHERE 
                                            kode_wo='$txtcariwo'");			
            $tm_cari=mysqli_fetch_array($cari_kd);
            $txtnamawo=$tm_cari['nama_wo'];            
        }
        
        if($txtcarisrv=='') {
            $txtnamasrv="";            
        } else {
            $cari_kd=mysqli_query($koneksi,"SELECT nama_wo 
                                            FROM tbworkorderheader 
                                            WHERE 
                                            kode_wo='$txtcarisrv'");			
            $tm_cari=mysqli_fetch_array($cari_kd);
            $txtnamasrv=$tm_cari['nama_wo'];            
        }

        if($txtcaribrg=='') {
            $txtnamaitem="";            
        } else {
            $cari_kd=mysqli_query($koneksi,"SELECT namaitem 
                                            FROM view_cari_item 
                                            WHERE 
                                            noitem='$txtcaribrg'");			
            $tm_cari=mysqli_fetch_array($cari_kd);
            $txtnamaitem=$tm_cari['namaitem'];            
        }

        // Update Status Servis
        if(isset($_POST['btnupdatestatus'])) {
            $no_service = mysqli_real_escape_string($koneksi, $_POST['txtnosrv']);
            $status_servis_baru = mysqli_real_escape_string($koneksi, $_POST['cbostatus']);
            
            mysqli_query($koneksi,"UPDATE tblservice
                                   SET status_servis='$status_servis_baru'
                                   WHERE no_service='$no_service' AND kd_cabang='$kd_cabang'");
            
            echo"<script>window.location=('servis-reguler-byr.php?snoserv=$no_service&kd=$txtcaribrg&kdjasa=$txtcarisrv&kdwo=$txtcariwo');
            </script>";
        }

        // Add Work Order
        if(isset($_POST['btnaddworkorder'])) {
            $no_service = mysqli_real_escape_string($koneksi, $_POST['txtnosrv']);
            $kode_wo = mysqli_real_escape_string($koneksi, $_POST['txtcariwo']);
            
            $km_skr=mysqli_real_escape_string($koneksi, $_POST['txtkm_skr']);
            $km_berikut=mysqli_real_escape_string($koneksi, $_POST['txtkm_next']);

            if($kode_wo != '') {
                // Check if work order exists
                $check_wo = mysqli_query($koneksi,"SELECT COUNT(*) as count FROM tbservis_workorder 
                                                   WHERE no_service='$no_service' AND kode_wo='$kode_wo'");
                $check_result = mysqli_fetch_array($check_wo);
                
                if($check_result['count'] == 0) {
                    // Insert work order
                    mysqli_query($koneksi,"INSERT INTO tbservis_workorder 
                                          (no_service, kode_wo, status_pengerjaan) 
                                          VALUES 
                                          ('$no_service','$kode_wo','diproses')");

                    // Auto add jasa dan barang dari work order
                    $detail_wo = mysqli_query($koneksi,"SELECT kode_barang, tipe, harga, total, jumlah 
                                                        FROM tbworkorderdetail 
                                                        WHERE kode_wo='$kode_wo'");
                    
                    while($detail = mysqli_fetch_array($detail_wo)) {
                        if($detail['tipe'] == '1') { // Jasa
                            $waktu_query = mysqli_query($koneksi,"SELECT waktu FROM tbworkorderheader WHERE kode_wo='{$detail['kode_barang']}'");
                            $waktu_data = mysqli_fetch_array($waktu_query);
                            $waktu = $waktu_data['waktu'] ?? 0;
                            
                            mysqli_query($koneksi,"INSERT INTO tblservis_jasa 
                                                  (kd_cabang, no_service, no_item, harga, waktu, potongan, total, nobaris) 
                                                  SELECT '{$_SESSION['_cabang']}', '$no_service', '{$detail['kode_barang']}', '{$detail['harga']}', '$waktu', '0', '{$detail['total']}', COALESCE(MAX(nobaris),0)+1 FROM tblservis_jasa WHERE no_service='$no_service' AND kd_cabang IN ('{$_SESSION['_cabang']}','')");
                        } else { // Barang
                            mysqli_query($koneksi,"INSERT INTO tblservis_barang 
                                                  (kd_cabang, no_service, no_item, quantity, qty_retur, harga_jual, potongan, total, nobaris) 
                                                  SELECT '{$_SESSION['_cabang']}', '$no_service', '{$detail['kode_barang']}', '{$detail['jumlah']}', '0', '{$detail['harga']}', '0', '{$detail['total']}', COALESCE(MAX(nobaris),0)+1 FROM tblservis_barang WHERE no_service='$no_service' AND kd_cabang IN ('{$_SESSION['_cabang']}','')");
                        }
                    }
                }
            }
            
            echo"<script>window.location=('servis-reguler-byr.php?snoserv=$no_service&kd=$txtcaribrg&kdjasa=$txtcarisrv&kdwo=');
            </script>";
        }

        // Update Status Work Order
        if(isset($_POST['btnupdatestatuswo'])) {
            $wo_id = mysqli_real_escape_string($koneksi, $_POST['wo_id']);
            $status_wo = mysqli_real_escape_string($koneksi, $_POST['status_wo']);
            $keterangan = fm_sql_str($_POST['keterangan_wo'] ?? '');
            
            mysqli_query($koneksi,"UPDATE tbservis_workorder 
                                   SET status_pengerjaan='$status_wo', 
                                       keterangan_tidak_selesai='$keterangan' 
                                   WHERE id='$wo_id'");
            
            echo"<script>window.location=('servis-reguler-byr.php?snoserv=$no_service&kd=$txtcaribrg&kdjasa=$txtcarisrv&kdwo=$txtcariwo');
            </script>";
        }
                
		if(isset($_POST['btnaddkeluhan'])) {				
			$no_service= mysqli_real_escape_string($koneksi, $_POST['txtnosrv']);	
			$txtkeluhan= mysqli_real_escape_string($koneksi, $_POST['txtkeluhan']);	

            $km_skr=mysqli_real_escape_string($koneksi, $_POST['txtkm_skr']);
            $km_berikut=mysqli_real_escape_string($koneksi, $_POST['txtkm_next']);     

			$txtcarisrv= mysqli_real_escape_string($koneksi, $_POST['txtcarisrv']);	
            $txtcaribrg= mysqli_real_escape_string($koneksi, $_POST['txtcaribrg']);
            $txtcariwo= mysqli_real_escape_string($koneksi, $_POST['txtcariwo']);

            mysqli_query($koneksi,"INSERT INTO tbservis_keluhan_status 
                            (no_service, keluhan, status_pengerjaan) 
                            VALUES 
                            ('$no_service','$txtkeluhan','datang')");  

            echo"<script>window.location=('servis-reguler-byr.php?snoserv=$no_service&kd=$txtcaribrg&kdjasa=$txtcarisrv&kdwo=$txtcariwo');
            </script>";
        }

        // Update Status Keluhan
        if(isset($_POST['btnupdatestatuskeluhan'])) {
            $keluhan_id = mysqli_real_escape_string($koneksi, $_POST['keluhan_id']);
            $status_keluhan = mysqli_real_escape_string($koneksi, $_POST['status_keluhan']);
            $keterangan = fm_sql_str($_POST['keterangan_keluhan'] ?? '');
            
            mysqli_query($koneksi,"UPDATE tbservis_keluhan_status 
                                   SET status_pengerjaan='$status_keluhan', 
                                       keterangan_tidak_selesai='$keterangan' 
                                   WHERE id='$keluhan_id'");
            
            echo"<script>window.location=('servis-reguler-byr.php?snoserv=$no_service&kd=$txtcaribrg&kdjasa=$txtcarisrv&kdwo=$txtcariwo');
            </script>";
        }        

        // Search Work Order
        if(isset($_POST['btncariwo'])) {
            $no_service= mysqli_real_escape_string($koneksi, $_POST['txtnosrv']);
            $txtcariwo= mysqli_real_escape_string($koneksi, $_POST['txtcariwo']);
            $txtcarisrv= mysqli_real_escape_string($koneksi, $_POST['txtcarisrv']);
            $txtcaribrg= mysqli_real_escape_string($koneksi, $_POST['txtcaribrg']);

            $km_skr=mysqli_real_escape_string($koneksi, $_POST['txtkm_skr']);
            $km_berikut=mysqli_real_escape_string($koneksi, $_POST['txtkm_next']);
                                            
            $cari_kd=mysqli_query($koneksi,"SELECT 
                                            count(*) as tot  
                                            FROM 
                                            tbworkorderheader 
                                            WHERE kode_wo='$txtcariwo'");			
            $tm_cari=mysqli_fetch_array($cari_kd);
            $tot_cari=$tm_cari['tot'];        

            if($tot_cari=='1') {
                $cari_kd=mysqli_query($koneksi,"SELECT nama_wo 
                                        FROM tbworkorderheader 
                                        WHERE 
                                        kode_wo='$txtcariwo'");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $txtnamawo=$tm_cari['nama_wo'];
                $txtcariwo="$txtcariwo";
            } else {
                $cbocari="";
                $cbourut="52";
                echo"<script>window.location=('servis-add-workorder-cari.php?&snoserv=$no_service&_key=$txtcariwo&_cari=$cbocari&_urut=$cbourut&_flt=asc');</script>";
            }                
        }

		if(isset($_POST['btnaddpengerjaan'])) {				
			$no_service= mysqli_real_escape_string($koneksi, $_POST['txtnosrv']);	
			$txtitempengerjaan= mysqli_real_escape_string($koneksi, $_POST['txtitempengerjaan']);	
			$cbomekanik= mysqli_real_escape_string($koneksi, $_POST['cbomekanik']);	            

            $km_skr=mysqli_real_escape_string($koneksi, $_POST['txtkm_skr']);
            $km_berikut=mysqli_real_escape_string($koneksi, $_POST['txtkm_next']);            

			$txtcarisrv= mysqli_real_escape_string($koneksi, $_POST['txtcarisrv']);	
            $txtcaribrg= mysqli_real_escape_string($koneksi, $_POST['txtcaribrg']);
            $txtcariwo= mysqli_real_escape_string($koneksi, $_POST['txtcariwo']);
            
            mysqli_query($koneksi,"INSERT INTO tbservis_pengerjaan 
                            (no_service, item_pengerjaan, kd_mekanik) 
                            VALUES 
                            ('$no_service','$txtitempengerjaan','$cbomekanik')");    

            echo"<script>window.location=('servis-reguler-byr.php?snoserv=$no_service&kd=$txtcaribrg&kdjasa=$txtcarisrv&kdwo=$txtcariwo');
            </script>";
        }        

		if(isset($_POST['btncarisrv'])) {	
            $no_service= mysqli_real_escape_string($koneksi, $_POST['txtnosrv']);			
			$txtcarisrv= mysqli_real_escape_string($koneksi, $_POST['txtcarisrv']);	

            $km_skr=mysqli_real_escape_string($koneksi, $_POST['txtkm_skr']);
            $km_berikut=mysqli_real_escape_string($koneksi, $_POST['txtkm_next']);            

            $txtcaribrg= mysqli_real_escape_string($koneksi, $_POST['txtcaribrg']);
            $txtcariwo= mysqli_real_escape_string($koneksi, $_POST['txtcariwo']);       
                                            
            $cari_kd=mysqli_query($koneksi,"SELECT 
                                            count(*) as tot  
                                            FROM 
                                            tbworkorderheader 
                                            WHERE kode_wo='$txtcarisrv'");			
            $tm_cari=mysqli_fetch_array($cari_kd);
            $tot_cari=$tm_cari['tot'];        

                if($tot_cari=='1') {
                    $cari_kd=mysqli_query($koneksi,"SELECT nama_wo 
                                            FROM tbworkorderheader 
                                            WHERE 
                                            kode_wo='$txtcarisrv'");			
                    $tm_cari=mysqli_fetch_array($cari_kd);
                    $txtnamasrv=$tm_cari['nama_wo'];
                    $txtcarisrv="$txtcarisrv";

            // == Total dari Item & Waktu Service ==============
                $cari_kd=mysqli_query($koneksi,"SELECT sum(total) as tot, 
                                                sum(waktu) as tot_waktu 
                                                FROM tblservis_jasa 
                                                WHERE 
                                                no_service='$no_service' AND kd_cabang IN ('{$_SESSION['_cabang']}','')");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $total_service=(float)($tm_cari['tot'] ?? 0); 
                $total_waktu=(int)($tm_cari['tot_waktu'] ?? 0); // NULL (tanpa jasa) -> 0, kolom int strict  

                // == Total dari Item Barang ==============
                    $cari_kd=mysqli_query($koneksi,"SELECT sum(total) as tot 
                                                    FROM tblservis_barang 
                                                    WHERE 
                                                    no_service='$no_service' AND kd_cabang IN ('{$_SESSION['_cabang']}','')");			
                    $tm_cari=mysqli_fetch_array($cari_kd);
                    $total_barang=(float)($tm_cari['tot'] ?? 0); 
                    
                    $tot=$total_service+$total_barang;
                    $diskon_rp=($diskon_persen/100)*$tot;
                    $ppn_rp=($ppn_persen/100)*$tot;
                    $net=$tot-$diskon_rp+$ppn_rp;
                    $bayar=$net;
                    $kembalian=$bayar-$net;
                } else {
                    $cbocari="";
                    $cbourut="52";
                    echo"<script>window.location=('servis-add-jasa-cari.php?&snoserv=$no_service&_key=$txtcarisrv&_cari=$cbocari&_urut=$cbourut&_flt=asc');</script>";
                }                
        }        

        if(isset($_POST['btnaddsrv'])) {	
            $no_service= mysqli_real_escape_string($koneksi, $_POST['txtnosrv']);			
            $km_skr=mysqli_real_escape_string($koneksi, $_POST['txtkm_skr']);
            $km_berikut=mysqli_real_escape_string($koneksi, $_POST['txtkm_next']);           
 
			$txtkdsrv= mysqli_real_escape_string($koneksi, $_POST['txtcarisrv']);
			$txtpotsrv= mysqli_real_escape_string($koneksi, $_POST['txtpotsrv']);
 
            $txtcaribrg= mysqli_real_escape_string($koneksi, $_POST['txtcaribrg']);
            $txtcariwo= mysqli_real_escape_string($koneksi, $_POST['txtcariwo']);      
                       
            $cari_kd=mysqli_query($koneksi,"SELECT 
                                            nama_wo, waktu, harga 
                                            FROM tbworkorderheader 
                                            WHERE kode_wo='$txtkdsrv'");			
            $tm_cari=mysqli_fetch_array($cari_kd);
            $txthargasrv=$tm_cari['harga'];        
            $waktu=$tm_cari['waktu'];
            
            $subtotal=$txthargasrv-($txthargasrv*($txtpotsrv/100));

            if($txtkdsrv<>'') {
                mysqli_query($koneksi,"INSERT INTO tblservis_jasa 
                                        (kd_cabang, no_service, no_item, harga, waktu, 
                                        potongan, total, nobaris) 
                                        SELECT '{$_SESSION['_cabang']}', '$no_service', '$txtkdsrv','$txthargasrv','$waktu',
                                        '$txtpotsrv','$subtotal', COALESCE(MAX(nobaris),0)+1 FROM tblservis_jasa WHERE no_service='$no_service' AND kd_cabang IN ('{$_SESSION['_cabang']}','')");

            // == Total dari Item & Waktu Service ==============
                $cari_kd=mysqli_query($koneksi,"SELECT sum(total) as tot, 
                                                sum(waktu) as tot_waktu 
                                                FROM tblservis_jasa 
                                                WHERE 
                                                no_service='$no_service' AND kd_cabang IN ('{$_SESSION['_cabang']}','')");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $total_service=(float)($tm_cari['tot'] ?? 0); 
                $total_waktu=(int)($tm_cari['tot_waktu'] ?? 0); // NULL (tanpa jasa) -> 0, kolom int strict 

            // == Total dari Item Barang ==============
                $cari_kd=mysqli_query($koneksi,"SELECT sum(total) as tot 
                                                FROM tblservis_barang 
                                                WHERE 
                                                no_service='$no_service' AND kd_cabang IN ('{$_SESSION['_cabang']}','')");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $total_barang=(float)($tm_cari['tot'] ?? 0); 
                
                $tot=$total_service+$total_barang;
                $diskon_rp=($diskon_persen/100)*$tot;
                $ppn_rp=($ppn_persen/100)*$tot;
                $net=$tot-$diskon_rp+$ppn_rp;
                $bayar=$net;
                $kembalian=$bayar-$net;
        
                $txtcarisrv = "";
                $txtnamasrv= "";        
            } else {
                $txtcarisrv = "";
                $txtnamasrv= "";        
            }
        }                  

		if(isset($_POST['btncari'])) {				
            $no_service= mysqli_real_escape_string($koneksi, $_POST['txtnosrv']);			
			$txtcaribrg= mysqli_real_escape_string($koneksi, $_POST['txtcaribrg']);	

            $km_skr=mysqli_real_escape_string($koneksi, $_POST['txtkm_skr']);
            $km_berikut=mysqli_real_escape_string($koneksi, $_POST['txtkm_next']);            
                        
			$txtcarisrv= mysqli_real_escape_string($koneksi, $_POST['txtcarisrv']);
            $txtcariwo= mysqli_real_escape_string($koneksi, $_POST['txtcariwo']);
            
            $cari_kd=mysqli_query($koneksi,"SELECT count(noitem) as tot 
                                            FROM view_cari_item 
                                            WHERE 
                                            noitem='$txtcaribrg'");			
            $tm_cari=mysqli_fetch_array($cari_kd);
            $tot_cari=$tm_cari['tot'];        
            
                if($tot_cari=='1') {
                    $cari_kd=mysqli_query($koneksi,"SELECT namaitem 
                                            FROM view_cari_item 
                                            WHERE 
                                            noitem='$txtcaribrg'");			
                    $tm_cari=mysqli_fetch_array($cari_kd);
                    $txtnamaitem=$tm_cari['namaitem'];
                    $txtcaribrg="$txtcaribrg";

            // == Total dari Item & Waktu Service ==============
                $cari_kd=mysqli_query($koneksi,"SELECT sum(total) as tot, 
                                                sum(waktu) as tot_waktu 
                                                FROM tblservis_jasa 
                                                WHERE 
                                                no_service='$no_service' AND kd_cabang IN ('{$_SESSION['_cabang']}','')");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $total_service=(float)($tm_cari['tot'] ?? 0); 
                $total_waktu=(int)($tm_cari['tot_waktu'] ?? 0); // NULL (tanpa jasa) -> 0, kolom int strict 

                // == Total dari Item Barang ==============
                    $cari_kd=mysqli_query($koneksi,"SELECT sum(total) as tot 
                                                    FROM tblservis_barang 
                                                    WHERE 
                                                    no_service='$no_service' AND kd_cabang IN ('{$_SESSION['_cabang']}','')");			
                    $tm_cari=mysqli_fetch_array($cari_kd);
                    $total_barang=(float)($tm_cari['tot'] ?? 0); 
                    
                    $tot=$total_service+$total_barang;
                    $diskon_rp=($diskon_persen/100)*$tot;
                    $ppn_rp=($ppn_persen/100)*$tot;
                    $net=$tot-$diskon_rp+$ppn_rp;
                    $bayar=$net;
                    $kembalian=$bayar-$net;                    
                } else {
                    $cbocari="";
                    $cbourut="35";
                    echo"<script>window.location=('servis-add-item-cari.php?&snoserv=$no_service&_key=$txtcaribrg&_cari=$cbocari&_urut=$cbourut&_flt=asc');</script>";
                }                
        }            

        if(isset($_POST['btnadd'])) {	
            $no_service= mysqli_real_escape_string($koneksi, $_POST['txtnosrv']);			
            $km_skr=mysqli_real_escape_string($koneksi, $_POST['txtkm_skr']);
            $km_berikut=mysqli_real_escape_string($koneksi, $_POST['txtkm_next']);           
            
			$txtkdbarang= mysqli_real_escape_string($koneksi, $_POST['txtcaribrg']);
			$txtqty= max(1, (int)round((float)$_POST['txtqty'])); // quantity = kolom int, total harus dihitung dari qty bulat
			$txtpot= mysqli_real_escape_string($koneksi, $_POST['txtpot']);

			$txtcarisrv= mysqli_real_escape_string($koneksi, $_POST['txtcarisrv']);
            $txtcariwo= mysqli_real_escape_string($koneksi, $_POST['txtcariwo']);
            
            $cari_kd=mysqli_query($koneksi,"SELECT hargajual FROM tblitem WHERE noitem='$txtkdbarang'");			
            $tm_cari=mysqli_fetch_array($cari_kd);
            $txthargabarang=$tm_cari['hargajual'];        

            $subtotal=($txthargabarang*$txtqty)-(($txthargabarang*$txtqty)*($txtpot/100));

            if($txtkdbarang<>'') {
                mysqli_query($koneksi,"INSERT INTO tblservis_barang 
                                        (kd_cabang, no_service, no_item, harga_jual, quantity, 
                                        potongan, total, nobaris) 
                                        SELECT '{$_SESSION['_cabang']}', '$no_service', '$txtkdbarang','$txthargabarang','$txtqty',
                                        '$txtpot','$subtotal', COALESCE(MAX(nobaris),0)+1 FROM tblservis_barang WHERE no_service='$no_service' AND kd_cabang IN ('{$_SESSION['_cabang']}','')");

            // == Total dari Item & Waktu Service ==============
                $cari_kd=mysqli_query($koneksi,"SELECT sum(total) as tot, 
                                                sum(waktu) as tot_waktu 
                                                FROM tblservis_jasa 
                                                WHERE 
                                                no_service='$no_service' AND kd_cabang IN ('{$_SESSION['_cabang']}','')");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $total_service=(float)($tm_cari['tot'] ?? 0); 
                $total_waktu=(int)($tm_cari['tot_waktu'] ?? 0); // NULL (tanpa jasa) -> 0, kolom int strict 

            // == Total dari Item Barang ==============
                $cari_kd=mysqli_query($koneksi,"SELECT sum(total) as tot 
                                                FROM tblservis_barang 
                                                WHERE 
                                                no_service='$no_service' AND kd_cabang IN ('{$_SESSION['_cabang']}','')");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $total_barang=(float)($tm_cari['tot'] ?? 0); 
                
                $tot=$total_service+$total_barang;
                $diskon_rp=($diskon_persen/100)*$tot;
                $ppn_rp=($ppn_persen/100)*$tot;
                $net=$tot-$diskon_rp+$ppn_rp;
                $bayar=$net;
                $kembalian=$bayar-$net;
        
                $txtcaribrg = "";
                $txtnamaitem= "";        
            } else {
                $txtcaribrg = "";
                $txtnamaitem= "";        
            }
        }           

        if(isset($_POST['btnsimpan'])) {	
            $no_service= mysqli_real_escape_string($koneksi, $_POST['txtnosrv']);			
            require_once __DIR__ . '/_include_inv_shadow.php'; // Moving Average live BR-05
            $kurang_live = inv_live_cek_servis($koneksi, $kd_cabang, $no_service, false); if ($kurang_live) { echo "<script>window.alert(" . json_encode('Stok tidak mencukupi untuk ' . $kurang_live['item'] . '. Tersedia: ' . $kurang_live['tersedia'] . ', dibutuhkan: ' . $kurang_live['diminta']) . ");window.history.back();</script>"; exit; }
            inv_live_tx_begin($koneksi, $kd_cabang); // Moving Average live: transaksi atomik (komit otomatis di akhir request)
            $km_skr=mysqli_real_escape_string($koneksi, $_POST['txtkm_skr']);
            $km_berikut=mysqli_real_escape_string($koneksi, $_POST['txtkm_next']);    

            $txtpotfaktur_persen= mysqli_real_escape_string($koneksi, $_POST['txtpotfaktur_persen']);  
            $txtpotfaktur_nom= mysqli_real_escape_string($koneksi, $_POST['txtpotfaktur_nom']);   
            $txtpajak_persen= mysqli_real_escape_string($koneksi, $_POST['txtpajak_persen']);   
            $bayar= mysqli_real_escape_string($koneksi, $_POST['txtbayar']);   
                
            // == Total dari Item & Waktu Service ==============
                $cari_kd=mysqli_query($koneksi,"SELECT sum(total) as tot, 
                                                sum(waktu) as tot_waktu 
                                                FROM tblservis_jasa 
                                                WHERE 
                                                no_service='$no_service' AND kd_cabang IN ('{$_SESSION['_cabang']}','')");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $total_service=(float)($tm_cari['tot'] ?? 0); 
                $total_waktu=(int)($tm_cari['tot_waktu'] ?? 0); // NULL (tanpa jasa) -> 0, kolom int strict 

            // == Total dari Item Barang ==============
                $cari_kd=mysqli_query($koneksi,"SELECT sum(total) as tot 
                                                FROM tblservis_barang 
                                                WHERE 
                                                no_service='$no_service' AND kd_cabang IN ('{$_SESSION['_cabang']}','')");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $total_barang=(float)($tm_cari['tot'] ?? 0); 

                $tot=$total_service+$total_barang;
                $ppn=$tot*($txtpajak_persen/100);
                $net=$tot-$txtpotfaktur_nom+$ppn;
                $kembalian=$bayar-$net;           

                mysqli_query($koneksi,"UPDATE 
                                        tblservice 
                                        SET status='4', 
                                        total='$tot', 
                                        diskon_persen='$txtpotfaktur_persen', diskon_nom='$txtpotfaktur_nom', 
                                        ppn_persen='$txtpajak_persen', ppn_nom='$ppn', 
                                        total_grand='$net', 
                                        bayar='$bayar', kembali='$kembalian',
                                        total_waktu='$total_waktu',
                                        status_servis='bayar'
                                        WHERE
                                        no_service='$no_service' AND kd_cabang='$kd_cabang'");

                $sql = mysqli_query($koneksi,"SELECT * FROM tblservis_barang 
                                                WHERE 
                                                no_service='$no_service' AND kd_cabang IN ('{$_SESSION['_cabang']}','')");
                // Guard potong ganda (temuan F0-08): sama dengan jalur servis lain, per nomor servis DAN cabang
                $chk_stok_byr = mysqli_query($koneksi, "SELECT COUNT(*) AS cnt FROM tbstok WHERE no_transaksi='$no_service' AND tipe='4' AND kd_cabang='$kd_cabang'");
                $sudah_potong_byr = $chk_stok_byr && (int) mysqli_fetch_assoc($chk_stok_byr)['cnt'] > 0;
                while (!$sudah_potong_byr && ($tampil = mysqli_fetch_array($sql))) {
                    $no_item=$tampil['no_item'];
                    $qty=$tampil['quantity'];
                    mysqli_query($koneksi,"INSERT INTO tbstok 
                                        (tipe, no_transaksi, no_item, 
                                        tanggal, masuk, keluar, keterangan, 
                                        kd_cabang) 
                                        VALUES 
                                        ('4','$no_service','$no_item',
                                        '$tanggal_srv','0','$qty',
                                        'Penjualan Service','$kd_cabang')"); 
                                        require_once __DIR__ . '/_include_inv_shadow.php'; $hasil_inv = inv_atomic_out($koneksi, $kd_cabang, $no_item, $qty, 'SERVIS', $no_service, 'Servis', ($_nama ?? ''), (int)($tampil['nobaris'] ?? 0)); inv_snapshot_hpp($koneksi, 'tblservis_barang', $hasil_inv, $no_service, $no_item, $kd_cabang); // Moving Average shadow
                }
                
            echo"<script>window.alert('Data Service Berhasil disimpan!');
            window.location=('servis-reguler-cetak.php?snoserv=$no_service');</script>";                        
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
								<a href="#">Servis Reguler</a>
							</li>                            
							<li class="active">Pembayaran Servis</li>
						</ul><!-- /.breadcrumb -->
					</div>

					<div class="page-content">

                        <form class="form-horizontal" action="" method="post" role="form">                                            
                            <input type="hidden" name="txtnosrv" 
                            class="form-control" value="<?php echo fm_h($no_service); ?>"/>
                            <input type="hidden" name="txtcariwo" 
                            class="form-control" value="<?php echo fm_h($txtcariwo); ?>"/>
                            <input type="hidden" name="txtcarisrv" 
                            class="form-control" value="<?php echo fm_h($txtcarisrv); ?>"/>
                            <input type="hidden" name="txtcaribrg" 
                            class="form-control" value="<?php echo $txtcaribrg; ?>"/>
                        
                            <div class="row">
                                <div class="col-xs-12 col-sm-7">
                                    <?php include "_template/_servis_byr_header.php"; ?>                            
                                </div>
                                <div class="col-xs-12 col-sm-5">
                                    <?php include "_template/_servis_byr_header_kanan.php"; ?>                            
                                </div>    
                            </div>

                            <div class="row">
                                                <div class="col-xs-8 col-sm-4">
                                                    <button class="btn btn-primary btn-block" type="submit" 
                                                    id="btnsimpan" name="btnsimpan">
                                                        Simpan Pembayaran
                                                    </button>                                                
                                                </div>
                                                <div class="col-xs-8 col-sm-4">
                                                    <button class="btn disabled btn-primary btn-block" type="button" 
                                                    id="btncetak" name="btncetak">
                                                        Cetak Nota
                                                    </button>                                                
                                                </div>
                                                <div class="col-xs-8 col-sm-4">
                                                    <a href="servis-reguler.php" 
                                                    onclick="return confirm('Keluar dari Form Pembayaran. Lanjutkan?')">                                                                    
                                                        <button class="btn btn-primary btn-block" type="button">
                                                            Batal/Keluar
                                                        </button>
                                                    </a>                                                
                                                </div>
                            </div>
                            
                        </form>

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
                        
            var potfkt_nom = (parseInt(potfkt_persen))/100 * parseInt(subtotal);
            var net = parseInt(subtotal)-parseInt(potfkt_nom)+parseInt(txtpajak_nom);
            
            $("#txtpotfaktur_nom").val(potfkt_nom);
            $("#txtnet").val(net);
            $("#txtnet1").val(net);
            $("#txtbayar").val(net);   
            $("#txtkembalian").val(0);            
            $("#txtkembalian1").val(0);                                             
        });
    });
</script>

<script type="text/javascript">
    $(document).ready(function() {
        $("#txtpotfaktur_nom").keyup(function() {
            var subtotal = $("#txttotal").val();
            var potfkt_nom  = $("#txtpotfaktur_nom").val();
            var txtpajak_nom = $("#txtpajak_nom").val();
            
            var potfkt_persen = (parseInt(potfkt_nom)/parseInt(subtotal))*100;
            var net = parseInt(subtotal)-parseInt(potfkt_nom)+parseInt(txtpajak_nom);
            
            $("#txtpotfaktur_persen").val(potfkt_persen);
            $("#txtnet").val(net);
            $("#txtnet1").val(net); 
            $("#txtbayar").val(net);              
            $("#txtkembalian").val(0);            
            $("#txtkembalian1").val(0);                                    
        });
    });
</script>

<script type="text/javascript">
    $(document).ready(function() {
        $("#txtpajak_persen").keyup(function() {
            var subtotal = $("#txttotal").val();
            var potfaktur_nom = $("#txtpotfaktur_nom").val();
            var pajak_persen  = $("#txtpajak_persen").val();
            
            var pajak_nom = (parseInt(pajak_persen)/100)*parseInt(subtotal);
            var net = parseInt(subtotal)-parseInt(potfaktur_nom)+parseInt(pajak_nom);
            
            $("#txtpajak_nom").val(pajak_nom);
            $("#txtpajak_nom1").val(pajak_nom);
            $("#txtnet").val(net);
            $("#txtnet1").val(net);         
            $("#txtbayar").val(net);   
            $("#txtkembalian").val(0);            
            $("#txtkembalian1").val(0);                                                
        });
    });
</script>

<script type="text/javascript">
    $(document).ready(function() {
        $("#txtbayar").keyup(function() {
            var net = $("#txtnet").val();
            var txtdp = $("#txtbayar").val();
            var kekurangan = parseInt(txtdp)-parseInt(net);
            
            $("#txtkembalian").val(kekurangan);            
            $("#txtkembalian1").val(kekurangan);                                                
        });
    });
</script>

        
	</body>
</html>

<?php 
	}
?>
