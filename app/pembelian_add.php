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

    // ------- Data Cabang ----------
		$cari_kd=mysqli_query($koneksi,"SELECT 
                                        nama_cabang, tipe_cabang 
                                        FROM tbcabang 
                                        WHERE kode_cabang='$kd_cabang'");			
		$tm_cari=mysqli_fetch_array($cari_kd);
		$nama_cabang=$tm_cari['nama_cabang'];				        
        $tipe_cabang=$tm_cari['tipe_cabang'];	
    // --------------------
    
		$tgl_skr=date('d');	
		$bulan_skr=date('m');
		$thn_skr=date('Y');

		include "function_pembelian.php";
		$LastID=FormatNoTrans(OtomatisID());	

        $txtcaribrg="";
        $txtnamaitem="";
        $tgl_pilih=date('d/m/Y');
        $cbo_supplier="";
        $nopesanan="";
        $no_do= isset($_GET['do']) ? mysqli_real_escape_string($koneksi, $_GET['do']) : '';
        $cbocarabyr_form = 'Tunai';
        $txtsyarat_form = '';
        $tot="0";
        $total_qty_beli="0";
        $total_qty_order="0";

        if(isset($_POST['cbocarabyr'])) { $cbocarabyr_form = mysqli_real_escape_string($koneksi, $_POST['cbocarabyr']); }
        if(isset($_POST['txtsyarat'])) { $txtsyarat_form = mysqli_real_escape_string($koneksi, $_POST['txtsyarat']); }
        if($cbocarabyr_form!=='Tunai' && $cbocarabyr_form!=='Kredit') { $cbocarabyr_form = 'Tunai'; }

        // Nota dari DO: stok sudah masuk saat penerimaan, jadi konteks DO tidak boleh hilang.
        require_once __DIR__ . '/_include_po_do_guard.php';
        if(isset($_GET['do']) && $_GET['do'] != '') {
            $do_header = do_header_aktif($koneksi, $_GET['do'], $kd_cabang);
            if(!$do_header) { pembelian_tolak('DO tidak ditemukan atau dibatalkan.', 'do_list.php'); }
            $nopesanan = mysqli_real_escape_string($koneksi, $do_header['no_po']);
            $cbo_supplier = $do_header['no_supplier'];
            if($_SERVER['REQUEST_METHOD'] !== 'GET') {
                if(do_konteks($koneksi,$_nama,$kd_cabang) !== $do_header['no_do']) {
                    pembelian_tolak('Layar ini sudah tidak berlaku. Buka ulang nota dari DO.', 'do_list.php');
                }
                do_tandai_temp($koneksi, $do_header['no_do'], $_nama, $kd_cabang);
            }
            if($_SERVER['REQUEST_METHOD'] === 'GET') {
                $cek_temp = mysqli_query($koneksi,"SELECT 1 FROM tblpembelian_detail WHERE user='".mysqli_real_escape_string($koneksi,$_nama)."' AND kd_cabang='$kd_cabang' AND status_trx='0' LIMIT 1");
                if(do_konteks($koneksi,$_nama,$kd_cabang) !== $do_header['no_do'] || mysqli_num_rows($cek_temp) == 0) {
                    $sisa = do_sisa_item($koneksi, $do_header['no_do'], $kd_cabang);
                    if(!$sisa) { pembelian_tolak('Semua barang di DO ini sudah dibuatkan nota.', 'do_list.php'); }
                    do_salin_ke_temp($koneksi, $do_header, $sisa, $_nama, $kd_cabang);
                } else {
                    do_tandai_temp($koneksi, $do_header['no_do'], $_nama, $kd_cabang);
                }
                do_konteks_set($do_header['no_do'], $kd_cabang);
                // Cara bayar mengikuti termin PO
                $qpt = mysqli_query($koneksi,"SELECT payment_term FROM tblorder_header WHERE no_order='$nopesanan' AND kd_cabang='$kd_cabang'");
                $pt = ($qpt && ($rpt = mysqli_fetch_assoc($qpt))) ? (string)$rpt['payment_term'] : '';
                if(strpos($pt, 'Kredit:') === 0) { $cbocarabyr_form = 'Kredit'; $txtsyarat_form = substr($pt, 7); }
                // Isi total dari baris yang baru disalin
                $rt = mysqli_fetch_assoc(mysqli_query($koneksi,"SELECT sum(total) as tot, sum(qty_order) as tot_qty_order, sum(quantity) as tot_qty_beli FROM tblpembelian_detail WHERE user='".mysqli_real_escape_string($koneksi,$_nama)."' AND kd_cabang='$kd_cabang' AND status_trx='0'"));
                $tot = $rt['tot']; $total_qty_order = $rt['tot_qty_order']; $total_qty_beli = $rt['tot_qty_beli'];
            }
        } elseif(do_konteks($koneksi,$_nama,$kd_cabang) !== '') {
            if($_SERVER['REQUEST_METHOD'] === 'GET') {
                // Mulai nota lain: baris milik DO dibuang supaya tidak tersimpan tanpa nomor DO.
                pembelian_kosongkan_temp($koneksi, $_nama, $kd_cabang);
                do_konteks_hapus();
            } else {
                pembelian_tolak('Lanjutkan nota dari DO yang sedang dibuka.', 'pembelian_add.php?do='.urlencode(do_konteks($koneksi,$_nama,$kd_cabang)));
            }
        }

        // Handle auto-load from PO via GET parameter
        if(isset($_GET['po']) && $_GET['po'] != '' && empty($_GET['do'])) {
            $nopesanan = mysqli_real_escape_string($koneksi, $_GET['po']);
            pembelian_cek_po_sudah_do($koneksi, $_GET['po'], $kd_cabang);

            // Check if PO exists and is valid
            $data = mysqli_query($koneksi,"SELECT no_order, no_supplier, payment_term
                                            FROM tblorder_header
                                            WHERE no_order='$nopesanan' AND kd_cabang='$kd_cabang' AND status='0'");
            $cek = mysqli_num_rows($data);
            if($cek > 0){
                $po_data = mysqli_fetch_array($data);
                $cbo_supplier = $po_data['no_supplier'];

                if(isset($po_data['payment_term']) && $po_data['payment_term'] != ''){
                    $pt = $po_data['payment_term'];
                    if(strpos($pt, 'Kredit:') === 0){
                        $cbocarabyr_form = 'Kredit';
                        $txtsyarat_form = substr($pt, 7);
                    } elseif(strpos($pt, 'Tunai:') === 0){
                        $cbocarabyr_form = 'Tunai';
                        $txtsyarat_form = '';
                    }
                }

                // Clear existing temp items for this user first
                mysqli_query($koneksi,"DELETE FROM tblpembelian_detail
                                        WHERE user='$_nama' AND kd_cabang='$kd_cabang' AND status_trx='0'");

                // Copy PO items to pembelian_detail temp
                $sql = mysqli_query($koneksi,"SELECT * FROM tblorder_detail WHERE no_order='$nopesanan' AND kd_cabang='$kd_cabang'");
                while ($tampil = mysqli_fetch_array($sql)) {
                    $no_item = $tampil['no_item'];
                    $txthargabarang = $tampil['harga_pokok'];
                    $txtqty = $tampil['quantity'];
                    $subtotal = $tampil['total'];

                    if ((float)$txthargabarang <= 0) {
                        $qh = mysqli_query($koneksi, "SELECT hargapokok FROM tblitem WHERE noitem='".mysqli_real_escape_string($koneksi,$no_item)."' OR kodebarcode='".mysqli_real_escape_string($koneksi,$no_item)."' LIMIT 1");
                        if ($qh && mysqli_num_rows($qh) > 0) {
                            $rh = mysqli_fetch_assoc($qh);
                            $txthargabarang = (float)$rh['hargapokok'];
                        }
                    }
                    if ((float)$subtotal <= 0) {
                        $subtotal = ((float)$txthargabarang) * ((int)$txtqty);
                    }

                    // nobaris/qty_retur/harga_sp/sts_order/id_inv NOT NULL tanpa default
                    // gak diisi -> INSERT selalu gagal silent (pola sama kayak Penjualan).
                    mysqli_query($koneksi,"INSERT INTO tblpembelian_detail
                                            (no_transaksi, no_item, harga_pokok,
                                            quantity, qty_order, qty_retur, potongan, harga_sp, total,
                                            user, kd_cabang, nobaris, sts_order, id_inv)
                                            VALUES
                                            ('', '$no_item','$txthargabarang',
                                            '$txtqty','$txtqty','0','0','0','$subtotal',
                                            '$_nama','$kd_cabang','0','','')");
                }

                // Calculate totals
                $cari_kd=mysqli_query($koneksi,"SELECT
                                                sum(total) as tot,
                                                sum(qty_order) as tot_qty_order,
                                                sum(quantity) as tot_qty_beli
                                                FROM tblpembelian_detail
                                                WHERE
                                                user='$_nama' and
                                                kd_cabang='$kd_cabang' and
                                                status_trx='0'");
                $tm_cari=mysqli_fetch_array($cari_kd);
                $tot=$tm_cari['tot'];
                $total_qty_order=$tm_cari['tot_qty_order'];
                $total_qty_beli=$tm_cari['tot_qty_beli'];
            } else {
                echo"<script>window.alert('PO tidak ditemukan atau sudah diproses!');window.location=('pembelian_dari_po.php');</script>";
            }
        }

		if(isset($_POST['btncari_pesanan'])) {
			$txtcaribrg= mysqli_real_escape_string($koneksi, $_POST['txtcaribrg']);	
            $tgl_pilih= mysqli_real_escape_string($koneksi, $_POST['id-date-picker-1']);
            $cbo_supplier= mysqli_real_escape_string($koneksi, $_POST['cbosupplier']);
            $nopesanan= mysqli_real_escape_string($koneksi, $_POST['txtnopesanan']);
            if(isset($_POST['cbocarabyr'])) { $cbocarabyr_form = mysqli_real_escape_string($koneksi, $_POST['cbocarabyr']); }
            if(isset($_POST['txtsyarat'])) { $txtsyarat_form = mysqli_real_escape_string($koneksi, $_POST['txtsyarat']); }

            // == Cari Data Pesanan ==
            if(do_konteks($koneksi,$_nama,$kd_cabang) !== '') {
                pembelian_tolak('Barang nota ini sudah diambil dari DO.', 'pembelian_add.php?do='.urlencode(do_konteks($koneksi,$_nama,$kd_cabang)));
            }
            if($nopesanan<>'') {
                pembelian_cek_po_sudah_do($koneksi, $_POST['txtnopesanan'], $kd_cabang);
                $data = mysqli_query($koneksi,"SELECT 
                                                no_order 
                                                FROM 
                                                tblorder_header 
                                                WHERE 
                                                no_order='$nopesanan' AND kd_cabang='$kd_cabang' and 
                                                status='0'");
                $cek = mysqli_num_rows($data);                
                if($cek > 0){
                    
                    // Cari data Supplier
                    $cari_kd=mysqli_query($koneksi,"SELECT 
                                                    no_supplier 
                                                    FROM 
                                                    tblorder_header 
                                                    WHERE 
                                                    no_order='$nopesanan' AND kd_cabang='$kd_cabang'");			
                    $tm_cari=mysqli_fetch_array($cari_kd);
                    $cbo_supplier=$tm_cari['no_supplier'];	
                // End Cari Pelanggan
                
                // Pindahkan Data Pesanan ke pebelian
                    $sql = mysqli_query($koneksi,"SELECT * FROM tblorder_detail 
                                                WHERE no_order='$nopesanan' AND kd_cabang='$kd_cabang'");
                    while ($tampil = mysqli_fetch_array($sql)) {
                        $no_item=$tampil['no_item'];
                        $txthargabarang=$tampil['harga_pokok'];
                        $txtqty=$tampil['quantity']; 
                        //$txtpot=$tampil['potongan'];
                        $subtotal=$tampil['total'];                       

                        if ((float)$txthargabarang <= 0) {
                            $qh = mysqli_query($koneksi, "SELECT hargapokok FROM tblitem WHERE noitem='".mysqli_real_escape_string($koneksi,$no_item)."' OR kodebarcode='".mysqli_real_escape_string($koneksi,$no_item)."' LIMIT 1");
                            if ($qh && mysqli_num_rows($qh) > 0) {
                                $rh = mysqli_fetch_assoc($qh);
                                $txthargabarang = (float)$rh['hargapokok'];
                            }
                        }
                        if ((float)$subtotal <= 0) {
                            $subtotal = ((float)$txthargabarang) * ((int)$txtqty);
                        }

                        // nobaris/qty_retur/harga_sp/sts_order/id_inv NOT NULL tanpa default.
                        mysqli_query($koneksi,"INSERT INTO tblpembelian_detail
                                                (no_transaksi, no_item, harga_pokok,
                                                quantity, qty_order, qty_retur, potongan, harga_sp, total,
                                                user, kd_cabang, nobaris, sts_order, id_inv)
                                                VALUES
                                                ('', '$no_item','$txthargabarang',
                                                '$txtqty','$txtqty','0','0','0','$subtotal',
                                                '$_nama','$kd_cabang','0','','')");
                    }
                // End ====
    
                } else {
                    $kdbrg="";
                    $cbo_supplier="";
                    echo"<script>window.alert('No. Pesanan Tidak ada atau sudah dipakai!');
                    window.location=('pembelian_add_rst.php?stgl=$tgl_pilih&ssup=$cbo_supplier&kd=$kdbrg&spesan=$nopesanan');</script>";			                                
                }
            }
            
            // == Total dari Item Barang ==============
                $cari_kd=mysqli_query($koneksi,"SELECT 
                                                sum(total) as tot, 
                                                sum(qty_order) as tot_qty_order, 
                                                sum(quantity) as tot_qty_beli 
                                                FROM tblpembelian_detail 
                                                WHERE 
                                                user='$_nama' and 
                                                kd_cabang='$kd_cabang' and 
                                                status_trx='0'");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $tot=$tm_cari['tot'];                 
                $total_qty_order=$tm_cari['tot_qty_order'];                 
                $total_qty_beli=$tm_cari['tot_qty_beli'];                                               
        }
        
		if(isset($_POST['btncari'])) {				
			$txtcaribrg= mysqli_real_escape_string($koneksi, $_POST['txtcaribrg']);	
            $tgl_pilih= mysqli_real_escape_string($koneksi, $_POST['id-date-picker-1']);
            $cbo_supplier= mysqli_real_escape_string($koneksi, $_POST['cbosupplier']);
            $nopesanan= mysqli_real_escape_string($koneksi, $_POST['txtnopesanan']);
            if(isset($_POST['cbocarabyr'])) { $cbocarabyr_form = mysqli_real_escape_string($koneksi, $_POST['cbocarabyr']); }
            if(isset($_POST['txtsyarat'])) { $txtsyarat_form = mysqli_real_escape_string($koneksi, $_POST['txtsyarat']); }
            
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
            } else {
                $cbocari="";
                $cbourut="35";
                echo"<script>
                    localStorage.setItem('activeTab', '#item-barang');
                    window.location=('pembelian_add_item_cari.php?stgl=$tgl_pilih&ssup=$cbo_supplier&spesan=$nopesanan&_key=$txtcaribrg&_cari=$cbocari&_urut=$cbourut&_flt=asc');
                </script>";
            }

                                                
            // == Total dari Item Barang ==============
                $cari_kd=mysqli_query($koneksi,"SELECT 
                                                sum(total) as tot, 
                                                sum(qty_order) as tot_qty_order, 
                                                sum(quantity) as tot_qty_beli 
                                                FROM tblpembelian_detail 
                                                WHERE 
                                                user='$_nama' and 
                                                kd_cabang='$kd_cabang' and 
                                                status_trx='0'");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $tot=$tm_cari['tot'];                 
                $total_qty_order=$tm_cari['tot_qty_order'];                 
                $total_qty_beli=$tm_cari['tot_qty_beli'];                                 
        }            

        if(isset($_POST['btnadd'])) {	
			$txtkdbarang= mysqli_real_escape_string($koneksi, $_POST['txtcaribrg']);
			$txtqty= mysqli_real_escape_string($koneksi, $_POST['txtqty']);
            if (!is_numeric($txtqty) || (float)$txtqty <= 0) { echo "<script>window.alert('Qty harus lebih dari 0.');window.history.back();</script>"; exit; }
            $txtpot= mysqli_real_escape_string($koneksi, $_POST['txtpot']);
            $tgl_pilih= mysqli_real_escape_string($koneksi, $_POST['id-date-picker-1']);
            $cbo_supplier= mysqli_real_escape_string($koneksi, $_POST['cbosupplier']);
            $nopesanan= mysqli_real_escape_string($koneksi, $_POST['txtnopesanan']);
            if(isset($_POST['cbocarabyr'])) { $cbocarabyr_form = mysqli_real_escape_string($koneksi, $_POST['cbocarabyr']); }
            if(isset($_POST['txtsyarat'])) { $txtsyarat_form = mysqli_real_escape_string($koneksi, $_POST['txtsyarat']); }
            
            $cari_kd=mysqli_query($koneksi,"SELECT hargapokok FROM tblitem WHERE noitem='$txtkdbarang'");			
            $tm_cari=mysqli_fetch_array($cari_kd);
            $txthargabarang=$tm_cari['hargapokok'];        

            $subtotal=($txthargabarang*$txtqty)-(($txthargabarang*$txtqty)*($txtpot/100));
            //$subtotal=$txthargabarang*$txtqty;
            
            if($txtkdbarang<>'') {

                $data = mysqli_query($koneksi,"SELECT * FROM tblpembelian_detail 
                                                WHERE 
                                                user='$_nama' and kd_cabang='$kd_cabang' 
                                                and no_item='$txtkdbarang' and 
                                                status_trx='0'");
                $cek = mysqli_num_rows($data);
                if($cek > 0){
                    $kdbrg="";
                    echo"<script>window.alert('Item Barang sudah ada!');
                    window.location=('pembelian_add_rst.php?stgl=$tgl_pilih&ssup=$cbo_supplier&kd=$kdbrg&spesan=$nopesanan');</script>";			                                
                } else {                
                    // nobaris/qty_order/qty_retur/harga_sp/sts_order/id_inv NOT NULL tanpa default.
                    mysqli_query($koneksi,"INSERT INTO tblpembelian_detail
                                            (no_transaksi, no_item, harga_pokok, quantity, qty_order,
                                            qty_retur, potongan, harga_sp, total, user, kd_cabang, nobaris, sts_order, id_inv)
                                            VALUES
                                            ('', '$txtkdbarang','$txthargabarang',
                                            '$txtqty','$txtqty','0','$txtpot','0','$subtotal',
                                            '$_nama','$kd_cabang','0','','')");

                  
                }

            // == Total dari Item Barang ==============
                $cari_kd=mysqli_query($koneksi,"SELECT 
                                                sum(total) as tot, 
                                                sum(qty_order) as tot_qty_order, 
                                                sum(quantity) as tot_qty_beli 
                                                FROM tblpembelian_detail 
                                                WHERE 
                                                user='$_nama' and 
                                                kd_cabang='$kd_cabang' and 
                                                status_trx='0'");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $tot=$tm_cari['tot'];                 
                $total_qty_order=$tm_cari['tot_qty_order'];                 
                $total_qty_beli=$tm_cari['tot_qty_beli'];                                  
        
                $txtcaribrg = "";
                $txtnamaitem= "";        
            } else {
                $txtcaribrg = "";
                $txtnamaitem= "";        
            }
        }     

        if(isset($_POST['btnsimpan'])) {
            $txttotal_harga= mysqli_real_escape_string($koneksi, $_POST['txttotal_harga']);            
            if($txttotal_harga=='0') {
                echo"<script>window.alert('Belum ada Item barang yang dipilih. Transaksi tidak dapat disimpan!');window.location=('pembelian_add.php');</script>";                            
            } else {
            if(do_konteks($koneksi,$_nama,$kd_cabang) === '') {
                if(!empty($_POST['no_do'])) {
                    pembelian_tolak('Nota dari DO harus dibuka ulang lewat Daftar DO > Buat Invoice.', 'do_list.php');
                }
                pembelian_cek_po_sudah_do($koneksi, isset($_POST['txtnopesanan']) ? trim($_POST['txtnopesanan']) : '', $kd_cabang);
            }
            // insert ke order header                
                date_default_timezone_set('Asia/Jakarta');
                $waktuaja_skr=date('h:i');
                function ubahformatTgl($tanggal) {
                    $tanggal = trim((string)$tanggal);
                    if($tanggal==='') { return ''; }
                    if(preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) { return $tanggal; }
                    if(strpos($tanggal, '/') !== false) {
                        $pisah = explode('/',$tanggal);
                        if(count($pisah)===3) {
                            $urutan = array($pisah[2],$pisah[1],$pisah[0]);
                            return implode('-', $urutan);
                        }
                    }
                    if(strpos($tanggal, '-') !== false) {
                        $pisah = explode('-',$tanggal);
                        if(count($pisah)===3 && strlen($pisah[0])<=2 && strlen($pisah[2])===4) {
                            $urutan = array($pisah[2],$pisah[1],$pisah[0]);
                            return implode('-', $urutan);
                        }
                    }
                    return $tanggal;
                }
                function toNumber($val) {
                    if($val===null) { return 0; }
                    $val = trim((string)$val);
                    if($val==='') { return 0; }
                    if(strpos($val, ',') !== false) {
                        $val = str_replace('.', '', $val);
                        $val = str_replace(' ', '', $val);
                        $val = str_replace(',', '.', $val);
                    } else {
                        $val = str_replace(',', '', $val);
                        $val = str_replace(' ', '', $val);
                    }
                    $val = preg_replace('/[^0-9\.-]/', '', $val);
                    if($val==='' || $val==='-' || $val==='.') { return 0; }
                    return (float)$val;
                }
                
                $txttglpesan = fm_sql_str(ubahformatTgl($_POST['id-date-picker-1'])); 
                require_once __DIR__ . '/_include_inv_shadow.php'; if (inv_cabang_live($koneksi, $kd_cabang)) { $txttglpesan = date('Y-m-d'); } // Moving Average live: tanpa backdate (BR-06)
                inv_live_tx_begin($koneksi, $kd_cabang); // Moving Average live: transaksi atomik (komit otomatis di akhir request)
                $nopesanan= mysqli_real_escape_string($koneksi, $_POST['txtnopesanan']);
                $cbosupplier= mysqli_real_escape_string($koneksi, $_POST['cbosupplier']);
                $txttotal_harga= mysqli_real_escape_string($koneksi, $_POST['txttotal_harga']);
                $cbocarabyr= isset($_POST['cbocarabyr']) ? mysqli_real_escape_string($koneksi, $_POST['cbocarabyr']) : 'Tunai';
                if($cbocarabyr!=='Tunai' && $cbocarabyr!=='Kredit') { $cbocarabyr = 'Tunai'; }
                $txtsyarat= isset($_POST['txtsyarat']) ? mysqli_real_escape_string($koneksi, $_POST['txtsyarat']) : '';                                
                $txtnote= mysqli_real_escape_string($koneksi, $_POST['txtnote']);
                $txtno_faktur= mysqli_real_escape_string($koneksi, $_POST['txtno_faktur']);
                $txttgl_faktur= isset($_POST['id-date-picker-faktur']) ? ubahformatTgl($_POST['id-date-picker-faktur']) : '';                                                
                $txtpotfaktur_persen= mysqli_real_escape_string($koneksi, $_POST['txtpotfaktur_persen']);  
                $txtpotfaktur_nom= mysqli_real_escape_string($koneksi, $_POST['txtpotfaktur_nom']);   
                $txtpajak_persen= mysqli_real_escape_string($koneksi, $_POST['txtpajak_persen']);   
                $txtpajak_nom= mysqli_real_escape_string($koneksi, $_POST['txtpajak_nom']);   
                $txtnet= mysqli_real_escape_string($koneksi, $_POST['txtnet']);   
                $txtdp= mysqli_real_escape_string($koneksi, $_POST['txtdp']);   
                $txtkekurangan= mysqli_real_escape_string($koneksi, $_POST['txtkekurangan']);
                // Nomor DO dan PO diambil dari server, bukan dari form
                $no_do = mysqli_real_escape_string($koneksi, do_konteks($koneksi,$_nama,$kd_cabang));
                if($no_do!='') {
                    $do_header = do_header_aktif($koneksi, do_konteks($koneksi,$_nama,$kd_cabang), $kd_cabang);
                    if(!$do_header) { pembelian_tolak('DO tidak ditemukan atau dibatalkan.', 'do_list.php'); }
                    $nopesanan = mysqli_real_escape_string($koneksi, $do_header['no_po']);
                }

                $syarat_hari = (int)toNumber($txtsyarat);
                if($cbocarabyr=='Kredit' && $syarat_hari<=0) {
                    echo"<script>window.alert('Syarat (hari) wajib diisi untuk cara bayar Kredit!');window.history.back();</script>";
                    exit;
                }

                $cari_kd=mysqli_query($koneksi,"SELECT sum(quantity) as tot 
                                                FROM tblpembelian_detail 
                                                WHERE 
                                                user='$_nama' and 
                                                kd_cabang='$kd_cabang' and 
                                                status_trx='0'");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $tot_qty=$tm_cari['tot'];                 

                $cari_kd=mysqli_query($koneksi,"SELECT 
                                                COALESCE(sum(total),0) as tot_total 
                                                FROM tblpembelian_detail 
                                                WHERE 
                                                user='$_nama' and 
                                                kd_cabang='$kd_cabang' and 
                                                status_trx='0'");
                $tm_cari=mysqli_fetch_array($cari_kd);
                $subtotal = (float)$tm_cari['tot_total'];

                $pot_persen = (float)toNumber($txtpotfaktur_persen);
                $pot_nom = (float)toNumber($txtpotfaktur_nom);
                if($pot_nom<=0 && $pot_persen>0) {
                    $pot_nom = ($subtotal * $pot_persen) / 100;
                } elseif($pot_persen<=0 && $pot_nom>0 && $subtotal>0) {
                    $pot_persen = ($pot_nom / $subtotal) * 100;
                }
                if($pot_nom<0) { $pot_nom = 0; }

                $pajak_persen = (float)toNumber($txtpajak_persen);
                $dasar_pajak = $subtotal - $pot_nom;
                if($dasar_pajak < 0) { $dasar_pajak = 0; }
                $pajak_nom = ($dasar_pajak * $pajak_persen) / 100;
                if($pajak_nom<0) { $pajak_nom = 0; }

                $netto = $dasar_pajak + $pajak_nom;
                $dp = (float)toNumber($txtdp);
                if($dp < 0) { $dp = 0; }
                if($dp > $netto) { $dp = $netto; }
                $kekurangan = $netto - $dp;

                $tanggal_order='';
                // total_qty_order kolom int NOT NULL -> default harus '0', bukan '' (dulu
                // '' bikin INSERT header gagal tiap transaksi tanpa referensi pesanan).
                $total_qty_order='0';
                if($nopesanan<>'') {
                    $q_po=mysqli_query($koneksi,"SELECT tanggal, total_qty FROM tblorder_header WHERE no_order='".mysqli_real_escape_string($koneksi,$nopesanan)."' AND kd_cabang='$kd_cabang'");
                    if($q_po) {
                        $tm_po=mysqli_fetch_array($q_po);
                        if($tm_po) {
                            $tanggal_order=$tm_po['tanggal'];
                            $total_qty_order=$tm_po['total_qty'];
                        }
                    }
                }

                $tanggal_jt='';
                if($cbocarabyr=='Kredit' && $syarat_hari>0) {
                    $base_ts = strtotime($txttglpesan);
                    if($base_ts!==false) {
                        $tanggal_jt = date('Y-m-d', strtotime('+'.$syarat_hari.' days', $base_ts));
                    }
                }
                
                // Jika invoice refer ke DO, validasi agar tidak melebihi qty_terima DO
                if($no_do!=''){
                    $violations = [];
                    $qtemp = mysqli_query($koneksi, "SELECT no_item, SUM(quantity) AS qty FROM tblpembelian_detail WHERE user='$_nama' AND kd_cabang='$kd_cabang' AND status_trx='0' GROUP BY no_item");
                    while($row = mysqli_fetch_assoc($qtemp)){
                        $no_item_chk = $row['no_item'];
                        $qty_new = (int)$row['qty'];
                        // Qty diterima di DO untuk item ini
                        $qallow = mysqli_query($koneksi, "SELECT COALESCE(SUM(qty_terima),0) AS allow_qty FROM tbldelivery_order_detail WHERE no_do='".mysqli_real_escape_string($koneksi,$no_do)."' AND no_item='".mysqli_real_escape_string($koneksi,$no_item_chk)."'");
                        $allow_qty = (int)mysqli_fetch_assoc($qallow)['allow_qty'];
                        // Qty yang sudah diinvoice sebelumnya untuk DO ini
                        $qused = mysqli_query($koneksi, "SELECT COALESCE(SUM(d.quantity),0) AS used_qty FROM tblpembelian_detail d JOIN tblpembelian_header h ON h.notransaksi=d.no_transaksi WHERE h.no_do='".mysqli_real_escape_string($koneksi,$no_do)."' AND d.no_item='".mysqli_real_escape_string($koneksi,$no_item_chk)."'");
                        $used_qty = (int)mysqli_fetch_assoc($qused)['used_qty'];
                        if(($used_qty + $qty_new) > $allow_qty){
                            $violations[] = $no_item_chk;
                        }
                    }
                    if(!empty($violations)){
                        echo '<script>window.alert(' . json_encode('Qty Invoice melebihi Qty Terima DO untuk item: ' . implode(', ', $violations), JSON_HEX_TAG) . '); window.history.back();</script>';
                        exit;
                    }
                }
                // BUG KRITIS pola sama kayak Penjualan (E2E 2026-09-29): Id_tabel NOT NULL
                // tanpa default gak diisi + total_retur='' (harus '0', kolom double) +
                // no_faktur/tanggal_faktur/tipe_transaksi BUKAN kolom di skema (gak pernah
                // ada) -> INSERT header SELALU gagal silent, tapi kode di bawah tetap
                // lanjut UPDATE detail + INSERT tbstok (nambah stok) gak peduli hasil
                // insert. Sekarang digerbang $header_ok. no_faktur/tanggal_faktur dari
                // form gak ke-simpan sama sekali sampai kolomnya ditambahin ke skema
                // (keputusan Rafi, bukan hal yang boleh diputuskan sepihak di sini).
                $header_ok = mysqli_query($koneksi,"INSERT INTO tblpembelian_header
                                        (notransaksi,
                                        status, carabayar,
                                        tanggal, no_order, tanggal_order,
                                        no_supplier, note, total_qty_order,
                                        total_qty, total_beli,
                                        diskon, total_diskon,
                                        pajak, total_pajak,
                                        total_akhir, total_retur, pembayaran,
                                        tanggal_jt, tanggal_lunas,
                                        jumlah_bayar, user, kd_cabang,
                                        lama_hari, Id_tabel)
                                        VALUES
                                        ('$LastID',
                                        'Pembelian','$cbocarabyr',
                                        '$txttglpesan','$nopesanan','$tanggal_order',
                                        '$cbosupplier','$txtnote','$total_qty_order',
                                        '$tot_qty','$subtotal',
                                        '$pot_persen','$pot_nom',
                                        '$pajak_persen','$pajak_nom',
                                        '$netto','0','$dp',
                                        '$tanggal_jt','',
                                        '$kekurangan',
                                        '$_nama','$kd_cabang',
                                        '$syarat_hari','')");
                // status_lunas ikut kekurangan (dulu tidak diisi -> tunai lunas terbaca belum lunas di laporan hutang/piutang)
                if ($header_ok) { mysqli_query($koneksi, "UPDATE tblpembelian_header SET status_lunas='".(((float)$txtkekurangan <= 0) ? '1' : '0')."', tanggal_lunas=IF((".(((float)$txtkekurangan <= 0) ? '1' : '0')."='1'), '".date('Y-m-d')."', tanggal_lunas) WHERE notransaksi='$LastID' AND kd_cabang='$kd_cabang'"); }

                if (!$header_ok) {
                    echo "<script>window.alert('Gagal menyimpan transaksi. Coba lagi atau hubungi admin.');window.location=('pembelian_add.php');</script>";
                } else {

                if($no_do!=''){
                    mysqli_query($koneksi,"UPDATE tblpembelian_header SET no_do='".mysqli_real_escape_string($koneksi,$no_do)."' WHERE notransaksi='$LastID' AND kd_cabang='{$_SESSION['_cabang']}'");
                }

                mysqli_query($koneksi,"UPDATE tblpembelian_detail 
                                        SET 
                                        no_transaksi='$LastID', status_trx='1' 
                                        WHERE 
                                        user='$_nama' and 
                                        kd_cabang='$kd_cabang' and 
                                        status_trx='0'");

                $sql = mysqli_query($koneksi,"SELECT * FROM tblpembelian_detail 
                                                WHERE no_transaksi='$LastID' AND kd_cabang='{$_SESSION['_cabang']}'");
                while ($tampil = mysqli_fetch_array($sql)) {
                    $no_item=$tampil['no_item'];
                    $qty=$tampil['quantity'];
                    if($no_do==''){
                        mysqli_query($koneksi,"INSERT INTO tbstok 
                                            (tipe, no_transaksi, no_item, 
                                            tanggal, masuk, keluar, keterangan, 
                                            kd_cabang) 
                                            VALUES 
                                            ('2','$LastID','$no_item',
                                            '$txttglpesan','$qty','0',
                                            'Pembelian','$kd_cabang')"); 
                                            require_once __DIR__ . '/_include_inv_shadow.php'; inv_atomic_in($koneksi, $kd_cabang, $no_item, $qty, inv_biaya_satuan($tampil['total'], $qty, $tampil['harga_pokok']), 'PEMBELIAN', $LastID, 'Pembelian', ($_nama ?? ''), (int)($tampil['nobaris'] ?? 0)); // Moving Average shadow

                        if($nopesanan<>'') {
                            mysqli_query($koneksi,"UPDATE tblorder_detail 
                                                    SET 
                                                    qty_terima = qty_terima + $qty 
                                                    WHERE 
                                                    no_order='$nopesanan' AND kd_cabang='$kd_cabang' and 
                                                    no_item='$no_item'");                        
                        }
                    }
                }

                if($nopesanan<>'') {
                    if($no_do==''){
                        mysqli_query($koneksi,"UPDATE tblorder_header 
                                                SET 
                                                status='1' 
                                                WHERE 
                                                no_order='$nopesanan' AND kd_cabang='$kd_cabang'");    
                    }
                }
                                
                do_konteks_hapus();
                echo"<script>window.location=('pembelian_cetak.php?nopesanan=$LastID');</script>";
//                }
                }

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
								<a href="pembelian.php">Pembelian</a>
							</li>                            
							<li class="active">Tambah Data</li>
						</ul><!-- /.breadcrumb -->
					</div>

					<div class="page-content">

                        <form class="form-horizontal" action="" method="post" role="form">
                        <input type="hidden" name="txttotal_harga"  class="form-control" value="<?php echo $tot; ?>"/>
                        <input type="hidden" name="active_tab" id="active_tab" value="purchase-details"/>
                        <input type="hidden" name="no_do" value="<?php echo htmlspecialchars($no_do); ?>"/>
						<div class="row">
							<div class="col-xs-12">
								<div class="widget-box">
									<div class="widget-header widget-header-blue widget-header-flat">
										<h4 class="widget-title lighter">
											<i class="ace-icon fa fa-truck orange"></i>
											Pembelian #<?php echo $LastID; ?>
										</h4>
                                        <div class="widget-body">
                                        <div class="widget-main padding-12 no-padding-left no-padding-right">
                                            <div class="alert alert-info">
                                                <i class="fa fa-info-circle"></i>
                                                Ini adalah Pembelian (Invoice/GR). Dokumen ini mempengaruhi stok dan hutang.
                                                <?php if(isset($no_do) && $no_do!=''){ ?>
                                                Transaksi ini terkait DO <strong><?php echo htmlspecialchars($no_do); ?></strong>, sehingga stok tidak diposting ulang.
                                                <?php } ?>
                                            </div>
                                            <div class="tabbable">
												<ul class="nav nav-tabs" id="myTab">
													<li class="active">
														<a data-toggle="tab" href="#purchase-details" aria-expanded="true">
															<i class="green ace-icon fa fa-list-alt bigger-120"></i>
															Purchase Details
														</a>
													</li>

													<li class="">
														<a data-toggle="tab" href="#purchase-items" aria-expanded="false">
															<i class="blue ace-icon fa fa-truck bigger-120"></i>
															Item Barang
														</a>
													</li>

													<li class="">
														<a data-toggle="tab" href="#purchase-payment" aria-expanded="false">
															<i class="orange ace-icon fa fa-credit-card bigger-120"></i>
															Payment Information
														</a>
													</li>
												</ul>

												<div class="tab-content">
													<div id="purchase-details" class="tab-pane fade active in">
														<div class="row">
															<div class="col-xs-12">
																<div class="padding-18">
																	<div class="row">
																		<div class="col-xs-12 col-sm-6">
																			<div class="form-group">
																				<label class="col-sm-4 control-label no-padding-right"> No. Transaksi :</label>									
																				<div class="col-sm-8">
																					<input type="text" class="form-control" 
																					value="<?php echo $LastID; ?>" readonly="true" />
																				</div>
																			</div>
																			<div class="form-group">
																				<label class="col-sm-4 control-label no-padding-right"> Tanggal :</label>									
																				<div class="col-sm-8">
																					<div class="input-group">
																						<input class="form-control date-picker" id="id-date-picker-1" name="id-date-picker-1" type="text" autocomplete="off" 
																						value="<?php echo fm_h($tgl_pilih); ?>" data-date-format="dd/mm/yyyy" />
																						<span class="input-group-addon">
																							<i class="fa fa-calendar bigger-110"></i>
																						</span>
																					</div>
																				</div>
																			</div>
																			<div class="form-group">
																				<label class="col-sm-4 control-label no-padding-right"> No. Pesanan :</label>									
																				<div class="col-sm-8">
																					<div class="input-group">
																						<input type="text" class="form-control" id="txtnopesanan" name="txtnopesanan" 
																						value="<?php echo $nopesanan; ?>" placeholder="No. Pesanan Pembelian" />
																						<div class="input-group-btn">
																							<button type="submit" class="btn btn-default no-border btn-sm" 
																							id="btncari_pesanan" name="btncari_pesanan">
																							<i class="ace-icon fa fa-check icon-on-right bigger-110"></i>
																							</button>
																						</div>
																					</div>     
																				</div>
																			</div>
																		</div>
																		<div class="col-xs-12 col-sm-6">
																			<div class="form-group">
																				<label class="col-sm-3 control-label no-padding-right"> User :</label>									
																				<div class="col-sm-9">
																					<input type="text" class="form-control" 
																					value="<?php echo $_nama; ?>" disabled />
																				</div>
																			</div>
																			<div class="form-group">
																				<label class="col-sm-3 control-label no-padding-right"> Supplier :</label>									
																				<div class="col-sm-9">
																					<select class="form-control" name="cbosupplier" id="cbosupplier" required >
																					<option value="">- Pilih Supplier -</option>
																					<?php
																						$q = mysqli_query($koneksi,"select nosupplier, namasupplier FROM tblsupplier order by namasupplier asc");
																						while ($row1 = mysqli_fetch_array($q)){
																							$k_id           = $row1['nosupplier'];
																							$k_opis         = $row1['namasupplier'];
																					?>
																					<option value='<?php echo $k_id; ?>' <?php if ($k_id == $cbo_supplier){ echo 'selected'; } ?>><?php echo $k_opis; ?></option>
																					<?php
																						}
																					?>
																					</select>
																				</div>
																			</div>
																			<div class="form-group">
																				<label class="col-sm-3 control-label no-padding-right"> No. Faktur :</label>									
																				<div class="col-sm-9">
																					<input type="text" class="form-control" id="txtno_faktur" name="txtno_faktur" 
																					placeholder="Nomor Faktur Supplier" />
																					<span class="help-block">Isi nomor faktur dari supplier</span>
																				</div>
																			</div>
																			<div class="form-group">
																				<label class="col-sm-3 control-label no-padding-right"> Tgl. Faktur :</label>									
																				<div class="col-sm-9">
																					<div class="input-group">
																						<input class="form-control date-picker" id="id-date-picker-faktur" name="id-date-picker-faktur" type="text" autocomplete="off" 
																						data-date-format="dd/mm/yyyy" placeholder="dd/mm/yyyy" />
																						<span class="input-group-addon">
																							<i class="fa fa-calendar bigger-110"></i>
																						</span>
																					</div>
																					<span class="help-block">Tanggal faktur dari supplier</span>
																				</div>
																			</div>
																		</div>
																	</div>
																	
																	<div class="hr hr-24"></div>
																	
																	<div class="row">
																		<div class="col-xs-6">
																			<div class="form-group">
																				<label class="col-sm-4 control-label no-padding-right"> Cara Bayar </label>
																				<div class="col-sm-8">
																					<select class="form-control" id="cbocarabyr" name="cbocarabyr">
																						<option value="Tunai" <?php echo ($cbocarabyr_form=='Tunai') ? 'selected' : ''; ?>>Tunai</option>
																						<option value="Kredit" <?php echo ($cbocarabyr_form=='Kredit') ? 'selected' : ''; ?>>Kredit</option>
																					</select>
																				</div>
																			</div>
																		</div>
																		<div class="col-xs-6">
																			<div class="form-group">
																				<label class="col-sm-7 control-label no-padding-right"> Jml. Pesan </label>
																				<div class="col-sm-5">
																					<input type="text" class="form-control" value="<?php echo $total_qty_order; ?>" readonly="true" />
																				</div>
																			</div>
																		</div>
																		<div class="col-xs-6">
																			<div class="form-group">
																				<label class="col-sm-4 control-label no-padding-right"> Syarat </label>
																				<div class="col-sm-6">
																					<input type="text" class="form-control" id="txtsyarat" name="txtsyarat" placeholder="Syarat pembayaran" value="<?php echo htmlspecialchars($txtsyarat_form); ?>" />
																				</div>
																				<label class="col-sm-2 control-label no-padding-right"> hari </label>                                                        
																			</div>
																		</div>
																		<div class="col-xs-6">
																			<div class="form-group">
																				<label class="col-sm-7 control-label no-padding-right"> Jml. Beli </label>
																				<div class="col-sm-5">
																					<input type="text" class="form-control" value="<?php echo $total_qty_beli; ?>" readonly="true" />
																				</div>
																			</div>
																		</div>
																		<div class="col-xs-12">
																			<div class="form-group">
																				<label class="col-sm-2 control-label no-padding-right"> Keterangan </label>
																				<div class="col-sm-10">
																					<textarea class="form-control" id="txtnote" name="txtnote" rows="3" placeholder="Keterangan pembelian..."></textarea>
																				</div>
																			</div>
																		</div>
																	</div>
																</div>
															</div>
														</div>
													</div>

													<div id="purchase-items" class="tab-pane fade">
														<div class="row">
															<div class="col-xs-12">
																<div class="padding-18">
																	<?php include "_template/_pembelian_detail.php"; ?>
																</div>
															</div>
														</div>
													</div>

													<div id="purchase-payment" class="tab-pane fade">
														<div class="row">
															<div class="col-xs-12">
																<div class="padding-18">
																	<div class="row">
																		<div class="col-sm-6">
																			<h5 class="blue">
																				<i class="ace-icon fa fa-credit-card"></i>
																				Informasi Pembayaran
																			</h5>
																			<div class="space-6"></div>
																		</div>
																	</div>
																	
																	<?php include "_template/_pembelian_total.php"; ?>
																	
																	<div class="hr hr-24"></div>
																	
																	<div class="row">
																		<div class="col-xs-3">
																			<button class="btn btn-success btn-block" type="submit" 
																			id="btnsimpan" name="btnsimpan">
																				<i class="ace-icon fa fa-save"></i>
																				Simpan
																			</button>                                                
																		</div>
																		<div class="col-xs-3">
																			<a href="pembelian_batal.php?suser=<?php echo $_nama; ?>&scabang=<?php echo $kd_cabang; ?>" 
																			onclick="return confirm('Inputan Pembelian akan dibatalkan. Lanjutkan?')">                                                                    
																				<button class="btn btn-warning btn-block" type="button">
																					<i class="ace-icon fa fa-times"></i>
																					Batal
																				</button>
																			</a>                                                
																		</div>
																		<div class="col-xs-3">
																			<button class="btn btn-info btn-block disabled" type="button" 
																			id="btncetak" name="btncetak">
																				<i class="ace-icon fa fa-print"></i>
																				Cetak
																			</button>                                                
																		</div>
																		<div class="col-xs-3">
																			<a href="pembelian.php">
																			<button class="btn btn-default btn-block" type="button">
																				<i class="ace-icon fa fa-arrow-left"></i>
																				Tutup
																			</button>  
																			</a>
																		</div>                                                
																	</div>
																</div>
															</div>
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
				// Tab persistence - maintain active tab on page reload
				function saveActiveTab() {
					var activeTab = $('.nav-tabs li.active a').attr('href');
					if (activeTab) {
						localStorage.setItem('activeTab', activeTab);
						$('#active_tab').val(activeTab.replace('#', ''));
					}
				}
				
				function restoreActiveTab() {
					var activeTab = localStorage.getItem('activeTab');
					var urlParams = new URLSearchParams(window.location.search);
					var targetTab = urlParams.get('tab');
					
					// Priority: URL parameter > localStorage
					if (targetTab) {
						$('.nav-tabs a[href="#' + targetTab + '"]').tab('show');
						localStorage.setItem('activeTab', '#' + targetTab);
					} else if (activeTab) {
						$('.nav-tabs a[href="' + activeTab + '"]').tab('show');
					}
				}
				
				// Save active tab when clicked
				$('.nav-tabs a').on('click', function() {
					saveActiveTab();
				});
				
				// Restore active tab on page load
				restoreActiveTab();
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
            var kekurangan = parseInt(net)-parseInt(net);
            
            $("#txtpotfaktur_nom").val(potfkt_nom);
            $("#txtnet").val(net);
            $("#txtnet1").val(net);
            $("#txtdp").val(net);   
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
            
            var potfkt_persen = (parseInt(potfkt_nom)/parseInt(subtotal))*100;
            var net = parseInt(subtotal)-parseInt(potfkt_nom)+parseInt(txtpajak_nom);
            var kekurangan = parseInt(net)-parseInt(net);
            
            $("#txtpotfaktur_persen").val(potfkt_persen);
            $("#txtnet").val(net);
            $("#txtnet1").val(net); 
            $("#txtdp").val(net);              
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
            
            var pajak_nom = (parseInt(pajak_persen)/100)*parseInt(subtotal);
            var net = parseInt(subtotal)-parseInt(potfaktur_nom)+parseInt(pajak_nom);
            var kekurangan = parseInt(net)-parseInt(net);
            
            $("#txtpajak_nom").val(pajak_nom);
            $("#txtpajak_nom1").val(pajak_nom);
            $("#txtnet").val(net);
            $("#txtnet1").val(net);         
$("#txtdp").val(net);   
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
