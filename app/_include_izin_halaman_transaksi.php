<?php
// Izin halaman transaksi, laporan, stok, dan app/_ajax. Aturan pertama yang cocok dipakai.
// Kunci: pola nama file (tanpa .php, huruf kecil; endpoint AJAX diawali "_ajax/").
// Nilai: izin yang boleh (salah satu, dipisah |). "@approver" = posisi pemberi persetujuan pembelian.
// File yang tidak cocok pola mana pun tidak dijaga di sini.
if (!function_exists('fm_izin_halaman_transaksi')) {
    function fm_izin_halaman_transaksi($nama)
    {
        $servis = 'servis_menu_read';
        $servis_lihat = 'servis_menu_read|lap_servis_read|lap_cancel_servis_read';
        $antar = 'antar_cabang_read|antar_cabang_pesan_read|antar_cabang_tarik_read|antar_cabang_terima_read|antar_cabang_mitra_read|antar_cabang_mitra_upload_read|antar_cabang_mitra_add_read|antar_cabang_mitra_terima_read|antar_cabang_list_read';
        $beli = 'pembelian_read|pembelian_add_read|pembelian_dari_po_read';
        $po = 'pesanan_pembelian_read|pesanan_pembelian_add_read|pesanan_pembelian_upload_read|pembelian_dari_po_read';
        $jual = 'penjualan_read|penjualan_add_read|penjualan_dari_so_read';
        $so = 'pesanan_penjualan_read|pesanan_penjualan_add_read|penjualan_dari_so_read';
        $proc = 'procurement_dashboard_read|rencana_order_read';
        $lihat = '(detail|cetak|struk|print|pdf|view)';

        $aturan = [
            // AJAX
            '#^_ajax/ajax-(minmax-calculation|rencana-order)$#' => $proc,
            '#^_ajax/ajax-validate-po-upload$#' => 'pesanan_pembelian_upload_read',
            '#^_ajax/ajax-validate-antarcab-upload$#' => 'antar_cabang_mitra_upload_read',
            '#^_ajax/ajax-access-sync$#' => 'master_read',
            '#^_ajax/ajax-cari-(barang|jasa)$#' => "paket_read|$antar",
            '#^_ajax/ajax-search-(barang|jasa)$#' => "$servis|$jual|$so",
            '#^_ajax/ajax-refresh-antrian-dashboard$#' => '',
            '#^_ajax/#' => $servis,

            // Laporan
            '#^lap_(pesanan_pembelian|pesanan_penjualan|pembelian|penjualan|pmby_hutang|pmby_piutang|stok_masuk|stok_keluar|kas_masuk|kas_keluar|antarcab_kirim|antarcab_terima|antarcab|servis)(_pdf|_xls)?$#' => 'lap_$1_read',
            '#^lap_retur_pembelian#' => 'pembelian_read',
            '#^lap_retur_penjualan#' => 'penjualan_read',
            '#^lap_profit_penjualan#' => 'lap_penjualan_read',
            '#^lap_profit_insentif#' => 'laporan_menu_read',
            '#^lap_komisi_mekanik#' => 'laporan_menu_read|lap_servis_read',
            '#^lap_rekap_kunjungan#' => 'lap_servis_read',
            '#^lap_selisih_opname#' => 'lap_stok_masuk_read',
            '#^(lap_cancel_servis|laporan-cancel-servis)#' => 'lap_cancel_servis_read',
            '#^laporan_(hutang|piutang)_(summary|detail)#' => 'lap_$1_$2_read',
            '#^laporan-dp$#' => $servis,

            // Antar cabang (sebelum pola penjualan/pembelian)
            '#^(penjualan|pesanan_penjualan|pembelian|pesanan_pembelian)_(cab|antarcab|mitra)(_|$)#' => $antar,
            '#^(pengadaan_antarcab|antarcab_|penerimaan_(antarcab|mitra))#' => $antar,

            // Kas lama (tanpa menu) dan setting diskon member
            '#^(kas_masuk|kas_keluar)#' => 'akun_kas_read',
            '#^setting_diskon_member_item$#' => 'member_loyalty_read',

            // Retur, struk bayar, saldo awal, paket
            '#^(save_retur_pembelian|ajax_get_items_retur_pembelian)$#' => $beli,
            '#^(save_retur_penjualan|ajax_get_items_retur_penjualan)$#' => $jual,
            '#^(save_retur_servis|ajax_get_items_retur_servis)$#' => $servis,
            '#^po_approval_action$#' => "$po|@approver",
            '#^pembayaran_hutang_struk$#' => 'pmby_hutang_read',
            '#^pembayaran_piutang_struk$#' => 'pmby_piutang_read|pmby_piutang_add_read',
            '#^supplier_awal_hutang#' => 'supplier_read',
            '#^pelanggan_awal_piutang#' => 'pelanggan_master_read',
            '#^(paket|wo)(_|$)#' => 'paket_read',

            // Pembelian
            '#^pr_#' => 'pr_read|@approver',
            '#^master-approval-pembelian$#' => 'pesanan_pembelian_read',
            "#^pesanan_pembelian.*$lihat#" => "$po|lap_pesanan_pembelian_read|do_read|@approver",
            '#^(pesanan_pembelian|save_pesanan_pembelian)#' => "$po|@approver",
            '#^do_#' => "do_read|pembelian_dari_po_read",
            "#^(pembelian|retur_pembelian|retur-pembelian).*$lihat#" => "$beli|lap_pembelian_read|do_read",
            '#^(pembelian|retur_pembelian|retur-pembelian|save_pembelian|alarm-harga-beli)#' => $beli,
            '#^(pmby_hutang|_pmby_hutang|save_pmby_hutang|hapus_bayar_hutang|edit_bayar_hutang)#' => 'pmby_hutang_read',
            '#^(procurement_dashboard|rencana_order)#' => $proc,

            // Penjualan
            '#^penjualan_buat_servis#' => "$jual|$servis",
            "#^pesanan_penjualan.*$lihat#" => "$so|lap_pesanan_penjualan_read",
            '#^(pesanan_penjualan|save_pesanan_penjualan)#' => $so,
            "#^(penjualan|retur_penjualan|retur-penjualan).*$lihat#" => "$jual|lap_penjualan_read|$servis",
            '#^(penjualan|retur_penjualan|retur-penjualan|save_penjualan)#' => $jual,
            '#^(pmby_piutang|_pmby_piutang|save_pmby_piutang|hapus_bayar_piutang|edit_bayar_piutang)#' => 'pmby_piutang_read|pmby_piutang_add_read',

            // Servis
            '#^approval-diskon$#' => 'diskon_approval_approve',
            "#^servis.*$lihat#" => $servis_lihat,
            '#^(servis|retur_servis|retur-servis|kelola-antrian|input_kepala_mekanik_harian|report-tracking-keluhan)#' => "$servis|input_km_harian_read|kelola_antrian_read|jadwal_jemput_read",

            // Stok
            '#^penyesuaian-stok-masuk#' => 'stok_masuk_manual_read',
            '#^penyesuaian-stok-keluar#' => 'stok_keluar_manual_read',
            '#^penyesuaian-stok-otomatis#' => 'stok_otomatis_read',
            '#^(stok-akhir|kartu_stok)#' => 'stok_akhir_read',
            '#^(stok_masuk|so-item-masuk|item_masuk)#' => 'stok_masuk_manual_read|stok_otomatis_read',
            '#^(stok_keluar|so-item-keluar|item_keluar)#' => 'stok_keluar_manual_read|stok_otomatis_read',
        ];
        foreach ($aturan as $pola => $izin) {
            if (preg_match($pola, $nama, $m)) {
                if ($izin === '') {
                    return [];
                }
                for ($i = count($m) - 1; $i > 0; $i--) {
                    $izin = str_replace('$' . $i, $m[$i], $izin);
                }
                return array_values(array_unique(explode('|', $izin)));
            }
        }
        return [];
    }

    function fm_approver_pembelian($koneksi, $id_user)
    {
        $q = mysqli_query($koneksi, "SELECT kode_posisi FROM tbuser WHERE id='" . mysqli_real_escape_string($koneksi, $id_user) . "'");
        $u = $q ? mysqli_fetch_assoc($q) : null;
        if (!$u || $u['kode_posisi'] === null || $u['kode_posisi'] === '') {
            return false;
        }
        if ($u['kode_posisi'] === 'MNG') {
            return true;
        }
        $q = mysqli_query($koneksi, "SELECT 1 FROM tb_master_approval_pembelian WHERE kode_posisi='" . mysqli_real_escape_string($koneksi, $u['kode_posisi']) . "' LIMIT 1");
        return $q && mysqli_num_rows($q) > 0;
    }
}
