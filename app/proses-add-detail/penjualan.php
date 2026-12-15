<?php
require_once __DIR__ . '/../../config/sql_safe.php'; // fm_sql_str / fm_sql_num
require_once __DIR__ . '/../../config/require_login.php'; fm_require_login_if_direct(__FILE__);
			$txtkdbarang = fm_sql_str($_POST['txtcaribrg']);
			$txtqty = fm_sql_str($_POST['txtqty']);
            if (!is_numeric($txtqty) || (float)$txtqty <= 0) { echo "<script>window.alert('Qty harus lebih dari 0.');window.history.back();</script>"; exit; }
            $txtpot = fm_sql_str($_POST['txtpot']);
            
            $tgl_pilih= $_POST['id-date-picker-1'];
            $nopesanan= $_POST['txtnopesanan'];            
            $nopelanggan=$_POST['txtkey'];
            $nmpelanggan=$_POST['txtnmpelanggan'];
            $cbosales=$_POST['cbosales'];
            
            if($txtkdbarang<>'') {
            // -- Cek Stok ------------
                $cari_kd=mysqli_query($koneksi,"SELECT 
                                                saldo 
                                                FROM 
                                                view_stok_master 
                                                WHERE 
                                                kd_cabang='$kd_cabang' and  
                                                no_item='$txtkdbarang'");			
                $tm_cari=mysqli_fetch_array($cari_kd);
                $stok_akhir=$tm_cari['saldo'];				                                                                                                                                         
                // Moving Average live (BR-05): stok yang berlaku = saldo ledger baru; bukan live -> tidak berubah
                require_once __DIR__ . '/../_include_inv_shadow.php';
                $stok_live = inv_live_saldo($koneksi, $kd_cabang, $txtkdbarang);
                if ($stok_live !== null) { $stok_akhir = $stok_live; }
            // ---------------------

                if($stok_akhir=='0') {
                    // Pesan Stok Kosong
                    echo"<script>window.alert('Stok Barang kosong!');
                    window.location=('penjualan_add_rst.php?stgl=$tgl_pilih&ssup=$nopelanggan&ssales=$cbosales&kd=$txtkdbarang&spesan=$nopesanan');</script>";			                                                    
                } else {
                    if($txtqty>$stok_akhir) {
                        // Pesan Stok tidak cukup
                        echo"<script>window.alert('Stok Barang tidak mencukupi!');
                        window.location=('penjualan_add_rst.php?stgl=$tgl_pilih&ssup=$nopelanggan&ssales=$cbosales&kd=$txtkdbarang&spesan=$nopesanan');</script>";			                                                    
                    } else {
                        $stok_proses=$stok_akhir-$txtqty;
                        if($stok_proses<0) {
                            // Pesan Stok tidak cukup                        
                            echo"<script>window.alert('Stok Barang tidak mencukupi!');
                            window.location=('penjualan_add_rst.php?stgl=$tgl_pilih&ssup=$nopelanggan&ssales=$cbosales&kd=$txtkdbarang&spesan=$nopesanan');</script>";			                                                    
                        } else {
                            // Baru Proses Simpan Data
                            
                            // Cek dulu sudah pernah tersimpan belum
                            $data = mysqli_query($koneksi,"SELECT * FROM tblpenjualan_detail 
                                                                WHERE 
                                                                user='$_nama' and kd_cabang='$kd_cabang' 
                                                                and no_item='$txtkdbarang' and 
                                                                status_trx='0'");
                            $cek = mysqli_num_rows($data);                            
                            if($cek > 0){
                                $txtkdbarang="";
                                echo"<script>window.alert('Item Barang sudah ada!');
                                window.location=('penjualan_add_rst.php?stgl=$tgl_pilih&ssup=$nopelanggan&ssales=$cbosales&kd=$txtkdbarang&spesan=$nopesanan');</script>";			                                                    
                            } else {
                                // 1. Mencari Harga Jual ========
                                $cari_kd=mysqli_query($koneksi,"SELECT 
                                                                hargajual, hargajual2, hargajual3, 
                                                                hjqtyd2, hjqtyd3, hjqtys1, hjqtys2 
                                                                FROM 
                                                                tblitem 
                                                                WHERE 
                                                                noitem='$txtkdbarang'");			
                                $tm_cari=mysqli_fetch_array($cari_kd);
                                $txtharga_ke1=$tm_cari['hargajual'];        
                                $txtharga_ke2=$tm_cari['hargajual2'];        
                                $txtharga_ke3=$tm_cari['hargajual3']; 

                                // 2. Mengambil Qty Barang yang diinput ========
                                $txtqty_ke1=$tm_cari['hjqtys1'];
                                $txtqty_ke2=$tm_cari['hjqtys2'];
                                $txtqty_ke3=$tm_cari['hjqtyd3'];                                   

                                // 3. Mencari Harga Jual berdasarkan jumlah item ========
                                if($txtqty<=$txtqty_ke1) {
                                    $txthargabarang=$txtharga_ke1;
                                } else {
                                    if($txtqty_ke1<=$txtqty_ke2) {
                                        $txthargabarang=$txtharga_ke2;                      
                                    } else {
                                        $txthargabarang=$txtharga_ke3;                    
                                    }
                                }                            

                                // 4. Menghitung Sub Total ========  
                                $subtotal=($txthargabarang*$txtqty)-(($txthargabarang*$txtqty)*($txtpot/100));                          

                                // 5. Simpan Ke Tabel Detail ========
                                // nobaris/qty_retur/sts_order NOT NULL tanpa default di skema
                                // sekarang tapi gak pernah diisi di sini -> INSERT selalu gagal
                                // (silent, return value gak dicek). Diisi 0/'' sama kayak data lama.
                                mysqli_query($koneksi,"INSERT INTO tblpenjualan_detail
                                            (no_transaksi, no_item, harga_jual, quantity, qty_order,
                                            qty_retur, potongan, harga_sp, harga_pokok, total, user, kd_cabang, nobaris, sts_order)
                                            VALUES
                                            ('', '$txtkdbarang','$txthargabarang',
                                            '$txtqty','$txtqty','0','$txtpot','0','0','$subtotal',
                                            '$_nama','$kd_cabang','0','')");
                            }
                        }
                    }     
                }
            } else {
                echo"<script>window.alert('Belum ada item barang yang dipilih!');
                window.location=('penjualan_add_rst.php?stgl=$tgl_pilih&ssup=$nopelanggan&ssales=$cbosales&kd=$txtkdbarang&spesan=$nopesanan');</script>";			                                                    
            }

            // == Total dari Item Barang ==============
            $cari_kd=mysqli_query($koneksi,"SELECT 
                                                sum(total) as tot, 
                                                sum(qty_order) as tot_qty_order, 
                                                sum(quantity) as tot_qty_jual, 
                                                sum(qty_retur) as tot_qty_retur 
                                                FROM tblpenjualan_detail 
                                                WHERE 
                                                user='$_nama' and 
                                                kd_cabang='$kd_cabang' and 
                                                status_trx='0'");			
            $tm_cari=mysqli_fetch_array($cari_kd);
            $tot=$tm_cari['tot'];                 
            $total_qty_order=$tm_cari['tot_qty_order'];                 
            $total_qty_jual=$tm_cari['tot_qty_jual'];                                 
            $tot_qty_retur=$tm_cari['tot_qty_retur']; 
            $txtcaribrg = "";
            $txtnamaitem= "";        
?>