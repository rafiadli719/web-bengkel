<?php
// Penjaga izin halaman. Peta transaksi/laporan/AJAX ada di _include_izin_halaman_transaksi.php.
// Izin lihat/pakai halaman Data Master. Izin tulis barang/supplier tetap di _include_guard_master.php.
// Dipanggil dari config/koneksi.php, jadi berlaku
// untuk file di app/ yang terdaftar di bawah (halaman, tambah, edit, hapus, simpan).
// Kunci: izin yang boleh (salah satu, dipisah |). Nilai: nama file tanpa .php.
if (!function_exists('fm_jaga_halaman_master')) {
    function fm_izin_halaman_master($nama)
    {
        $peta = [
            'akun_biaya_read' => 'akun_biaya akun_biaya_del akun_biaya_edit akun_biaya_edit_proses akun_kel_biaya_del akun_kel_biaya_edit akun_kel_biaya_edit_proses kelompok_akun_add save_kel_akun save_sub_akun sub_akun_add',
            'akun_kas_read' => 'akun_kas akun_kas_add akun_kas_del akun_kas_edit akun_kas_edit_proses save_akun_kas',
            'barang_kategori_read' => 'barang_kategori barang_kategori_add_new barang_kategori_del_new barang_kategori_edit barang_kategori_edit_proses_updated save_barang_kategori save_barang_kategori_new',
            'barang_pabrik_read' => 'barang_pabrik barang_pabrik_del barang_pabrik_edit barang_pabrik_edit_proses pabrik_barang_add save_barang_pabrik',
            'barang_rak_read' => 'barang_rak barang_rak_add barang_rak_del barang_rak_edit barang_rak_edit_proses save_barang_rak',
            'barang_read' => 'barang barang_add barang_add_improved barang_del barang_edit barang_edit_improved barang_edit_proses barang_list_improved barang_rst barang_validate jasa-input jasa-list save_barang save_barang_improved',
            'barang_read|stok_akhir_read' => 'barang_history_hp barang_kartu_stok barang_kartu_stok_rst barang_stok_akhir',
            'barang_satuan_read' => 'barang_satuan barang_satuan_add barang_satuan_del barang_satuan_edit barang_satuan_edit_proses save_barang_satuan',
            'cabang_master_read' => 'cabang cabang_add cabang_del cabang_edit cabang_edit_proses save_cabang',
            'cabang_tipe_read' => 'cabang_tipe cabang_tipe_add cabang_tipe_del cabang_tipe_edit cabang_tipe_edit_proses save_cabang_tipe',
            'desa_read' => 'desa desa_add desa_del desa_edit desa_edit_proses save_desa',
            'fastmoves_read' => 'master-fastmoves',
            'hjual_jasa_read' => 'hjual_jasa hjual_jasa_add hjual_jasa_del hjual_jasa_edit hjual_jasa_edit_proses save_hjual_jasa',
            'item_motor_mapping_read' => 'item-motor-mapping',
            'jasa_motor_mapping_read' => 'jasa-motor-mapping',
            'kab_read' => 'kab kab_add kab_del kab_edit kab_edit_proses save_kab',
            'kec_read' => 'kec kec_add kec_del kec_edit kec_edit_proses save_kec',
            'kendaraan_master_read' => 'kendaraan_del kendaraan_edit kendaraan_edit_proses',
            'kendaraan_master_read|input_servis_read|penjualan_add_read' => 'kendaraan kendaraan_add kendaraan_rst save_kendaraan',
            'kepala_mekanik_read' => 'master_kepala_mekanik',
            'keping_read' => 'keping keping_add keping_del keping_edit keping_edit_proses save_keping',
            'margin_jual_read' => 'margin_jual margin_jual_add margin_jual_del margin_jual_edit margin_jual_edit_proses save_margin_jual',
            'master_barang_custom_read' => 'master-barang-custom',
            'master_karyawan_read' => 'master_karyawan master_karyawan_add master_karyawan_edit',
            'master_keluhan_read' => 'master-keluhan-crud',
            'master_posisi_read' => 'master-posisi',
            'master_read' => 'access-sync access-sync-monitor master_perusahaan',
            'master_read|laporan_menu_read' => 'access-sync-report',
            'master_temuan_mapping_jasa_read' => 'master-temuan-mapping-jasa master-temuan-mapping-jasa-add',
            'master_temuan_mapping_read' => 'master-temuan-mapping master-temuan-mapping-add',
            'master_temuan_read' => 'master-temuan',
            'mekanik_level_read' => 'mekanik_level mekanik_level_add mekanik_level_del mekanik_level_edit mekanik_level_edit_proses save_mekanik_level',
            'mekanik_master_read' => 'mekanik mekanik_management',
            'member_loyalty_read' => 'master_kategori_member member-loyalty-program',
            'motor_kategori_read' => 'motor_kategori motor_kategori_add motor_kategori_del motor_kategori_edit motor_kategori_edit_proses save_motor_kategori',
            'motor_pabrik_read' => 'motor_pabrik motor_pabrik_add motor_pabrik_del motor_pabrik_edit motor_pabrik_edit_proses save_motor_pabrik',
            'motor_tipe_read' => 'motor_tipe motor_tipe_add motor_tipe_del motor_tipe_edit motor_tipe_edit_proses save_motor_tipe',
            'motor_warna_read' => 'motor_warna motor_warna_add motor_warna_del motor_warna_edit motor_warna_edit_proses save_motor_warna',
            'paket_read' => 'workorder-detail-hapus workorder-detail-view workorder-export workorder-hapus-master workorder-input workorder-list',
            'pelanggan_kategori_read' => 'pelanggan_kategori pelanggan_kategori_edit_proses save_pelanggan_kategori',
            'pelanggan_master_read' => 'pelanggan_del pelanggan_edit pelanggan_edit_proses',
            'pelanggan_master_read|input_servis_read|penjualan_add_read' => 'pelanggan pelanggan_add pelanggan_add_enhanced pelanggan_add_servis pelanggan_rst save_pelanggan',
            'prop_read' => 'prop prop_add prop_del prop_edit prop_edit_proses save_prop',
            'sales_read' => 'sales sales_add sales_del sales_edit sales_edit_proses save_sales',
            'setting_antarcabang_read' => 'setting_antarcabang',
            'statistik_pelanggan_read' => 'statistik_pelanggan_dashboard',
            'status_harga_read' => 'save_status_harga status_harga status_harga_add status_harga_del status_harga_edit status_harga_edit_proses',
            'supplier_read' => 'save_supplier supplier supplier_add supplier_del supplier_edit supplier_edit_proses',
            'tarif_jemput_read' => 'master-tarif-jemput master-tarif-jemput-del master-tarif-jemput-edit',
            'user_read' => 'user user_del user_edit user_edit_proses user_management',
            'wo_mapping_read' => 'master-workorder-mapping',
            'workorder_motor_mapping_read' => 'workorder-motor-mapping',
        ];
        foreach ($peta as $izin => $daftar) {
            if (in_array($nama, explode(' ', $daftar), true)) {
                return explode('|', $izin);
            }
        }
        return [];
    }

    function fm_jaga_halaman_master($koneksi)
    {
        $script = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $app = (string) realpath(__DIR__);
        if ($script === false || strncasecmp($script, $app . DIRECTORY_SEPARATOR, strlen($app) + 1) !== 0) {
            return;
        }
        // strtolower: di Windows BARANG.PHP menjalankan file yang sama.
        $rel = strtolower(str_replace('\\', '/', substr($script, strlen($app) + 1)));
        $nama = substr($rel, 0, strlen($rel) - strlen(pathinfo($rel, PATHINFO_EXTENSION)) - 1);
        $ajax = strncmp($nama, '_ajax/', 6) === 0;
        if (strpos($nama, '/') !== false && !$ajax) {
            return;
        }
        require_once __DIR__ . '/_include_izin_halaman_transaksi.php';
        $butuh = fm_izin_halaman_master($nama) ?: fm_izin_halaman_transaksi($nama);
        if (!$butuh) {
            return;
        }
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        if (empty($_SESSION['_iduser'])) {
            if ($ajax) {
                http_response_code(401);
                exit('Silakan login terlebih dahulu.');
            }
            header('Location: ' . (strpos($nama, '/') === false ? '' : '../') . '../login.php');
            exit;
        }
        require_once __DIR__ . '/_include_menu_rbac.php';
        $punya = getUserPermissions($koneksi, $_SESSION['_iduser']);
        foreach ($butuh as $izin) {
            if ($izin === '@approver' ? fm_approver_pembelian($koneksi, $_SESSION['_iduser']) : hasRbacPermission($punya, $izin)) {
                return;
            }
        }
        if ($ajax) {
            http_response_code(403);
            header('Content-Type: application/json');
            exit(json_encode(['success' => false, 'status' => 'error', 'message' => 'Anda tidak punya izin untuk aksi ini.']));
        }
        $tujuan = (strpos($nama, '/') === false ? '' : '../') . '403.php?permission=' . urlencode($butuh[0]);
        if (headers_sent()) {
            echo '<script>window.location.replace(' . json_encode($tujuan) . ');</script>';
        } else {
            header('Location: ' . $tujuan);
        }
        exit;
    }
}
