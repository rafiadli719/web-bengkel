<?php
/**
 * Penjaga stok dobel pembelian.
 *
 * Penerimaan barang (DO) sudah menambah stok. Nota pembelian untuk PO yang sudah punya DO
 * wajib membawa nomor DO (Daftar DO > Buat Invoice), karena nota tanpa nomor DO menambah stok lagi.
 */

if (!function_exists('po_daftar_do')) {

    /** Nomor DO aktif (tidak dibatalkan) milik satu PO di satu cabang. */
    function po_daftar_do($koneksi, $no_po, $kd_cabang)
    {
        if ((string)$no_po === '') {
            return array();
        }
        $po  = mysqli_real_escape_string($koneksi, $no_po);
        $cab = mysqli_real_escape_string($koneksi, $kd_cabang);
        $q = mysqli_query($koneksi, "SELECT no_do FROM tbldelivery_order_header
                                     WHERE no_po='$po' AND kd_cabang='$cab' AND status_do<>'cancelled'
                                     ORDER BY no_do");
        $hasil = array();
        while ($q && ($r = mysqli_fetch_assoc($q))) {
            $hasil[] = $r['no_do'];
        }
        return $hasil;
    }

    /** Header DO aktif milik cabang, atau null. */
    function do_header_aktif($koneksi, $no_do, $kd_cabang)
    {
        $do  = mysqli_real_escape_string($koneksi, $no_do);
        $cab = mysqli_real_escape_string($koneksi, $kd_cabang);
        $q = mysqli_query($koneksi, "SELECT no_do, no_po, no_supplier FROM tbldelivery_order_header
                                     WHERE no_do='$do' AND kd_cabang='$cab' AND status_do<>'cancelled'");
        $r = $q ? mysqli_fetch_assoc($q) : null;
        return $r ? $r : null;
    }

    /** Baris DO yang belum dibuatkan nota: array(no_item => qty). */
    function do_sisa_item($koneksi, $no_do, $kd_cabang)
    {
        $do  = mysqli_real_escape_string($koneksi, $no_do);
        $cab = mysqli_real_escape_string($koneksi, $kd_cabang);
        $sisa = array();
        $q = mysqli_query($koneksi, "SELECT no_item, SUM(qty_terima) AS qty FROM tbldelivery_order_detail
                                     WHERE no_do='$do' GROUP BY no_item");
        while ($q && ($r = mysqli_fetch_assoc($q))) {
            $sisa[$r['no_item']] = (float)$r['qty'];
        }
        $q = mysqli_query($koneksi, "SELECT d.no_item, SUM(d.quantity) AS qty
                                     FROM tblpembelian_detail d
                                     JOIN tblpembelian_header h ON h.notransaksi=d.no_transaksi AND h.kd_cabang=d.kd_cabang
                                     WHERE h.no_do='$do' AND h.kd_cabang='$cab'
                                     GROUP BY d.no_item");
        while ($q && ($r = mysqli_fetch_assoc($q))) {
            if (isset($sisa[$r['no_item']])) {
                $sisa[$r['no_item']] -= (float)$r['qty'];
            }
        }
        return array_filter($sisa, function ($qty) { return $qty > 0; });
    }

    /**
     * Nomor DO dari nota yang sedang disusun. Penanda di baris sementara (kolom id_inv) lebih
     * dipercaya daripada sesi, karena barisnya tetap ada sesudah logout atau sesi habis.
     * Sesi hanya cadangan saat semua baris sedang dihapus.
     */
    function do_konteks($koneksi, $nama_user, $kd_cabang)
    {
        $u   = mysqli_real_escape_string($koneksi, $nama_user);
        $cab = mysqli_real_escape_string($koneksi, $kd_cabang);
        $q = mysqli_query($koneksi, "SELECT id_inv FROM tblpembelian_detail
                                     WHERE user='$u' AND kd_cabang='$cab' AND status_trx='0' AND id_inv<>'' LIMIT 1");
        if ($q && ($r = mysqli_fetch_assoc($q))) {
            return $r['id_inv'];
        }
        $k = isset($_SESSION['pembelian_do']) ? $_SESSION['pembelian_do'] : null;
        return ($k && $k['cabang'] === $kd_cabang) ? $k['no_do'] : '';
    }

    function do_konteks_set($no_do, $kd_cabang)
    {
        $_SESSION['pembelian_do'] = array('no_do' => $no_do, 'cabang' => $kd_cabang);
    }

    function do_konteks_hapus()
    {
        unset($_SESSION['pembelian_do']);
    }

    /** Kosongkan baris nota yang belum disimpan milik pengguna ini. */
    function pembelian_kosongkan_temp($koneksi, $nama_user, $kd_cabang)
    {
        $u   = mysqli_real_escape_string($koneksi, $nama_user);
        $cab = mysqli_real_escape_string($koneksi, $kd_cabang);
        mysqli_query($koneksi, "DELETE FROM tblpembelian_detail WHERE user='$u' AND kd_cabang='$cab' AND status_trx='0'");
    }

    /** Tandai semua baris sementara sebagai milik DO, termasuk yang ditambahkan belakangan. */
    function do_tandai_temp($koneksi, $no_do, $nama_user, $kd_cabang)
    {
        $do  = mysqli_real_escape_string($koneksi, $no_do);
        $u   = mysqli_real_escape_string($koneksi, $nama_user);
        $cab = mysqli_real_escape_string($koneksi, $kd_cabang);
        mysqli_query($koneksi, "UPDATE tblpembelian_detail SET id_inv='$do'
                                WHERE user='$u' AND kd_cabang='$cab' AND status_trx='0'");
    }

    /** Salin sisa item DO ke baris nota sementara, harga dari PO (cadangan: harga pokok barang). */
    function do_salin_ke_temp($koneksi, $header, array $sisa, $nama_user, $kd_cabang)
    {
        pembelian_kosongkan_temp($koneksi, $nama_user, $kd_cabang);
        $u   = mysqli_real_escape_string($koneksi, $nama_user);
        $cab = mysqli_real_escape_string($koneksi, $kd_cabang);
        $po  = mysqli_real_escape_string($koneksi, $header['no_po']);
        $do  = mysqli_real_escape_string($koneksi, $header['no_do']);
        foreach ($sisa as $no_item => $qty) {
            $item = mysqli_real_escape_string($koneksi, $no_item);
            $harga = 0;
            $q = mysqli_query($koneksi, "SELECT harga_pokok FROM tblorder_detail
                                         WHERE no_order='$po' AND kd_cabang='$cab' AND no_item='$item' LIMIT 1");
            if ($q && ($r = mysqli_fetch_assoc($q))) {
                $harga = (float)$r['harga_pokok'];
            }
            if ($harga <= 0) {
                $q = mysqli_query($koneksi, "SELECT hargapokok FROM tblitem WHERE noitem='$item' OR kodebarcode='$item' LIMIT 1");
                if ($q && ($r = mysqli_fetch_assoc($q))) {
                    $harga = (float)$r['hargapokok'];
                }
            }
            $total = $harga * $qty;
            mysqli_query($koneksi, "INSERT INTO tblpembelian_detail
                    (no_transaksi, no_item, harga_pokok, quantity, qty_order, qty_retur, potongan, harga_sp, total,
                     user, kd_cabang, nobaris, sts_order, id_inv)
                    VALUES ('', '$item', '$harga', '$qty', '$qty', '0', '0', '0', '$total', '$u', '$cab', '0', '', '$do')");
        }
    }

    /** Alert lalu pindah halaman, eksekusi berhenti. */
    function pembelian_tolak($pesan, $tujuan)
    {
        echo '<script>window.alert(' . json_encode($pesan, JSON_HEX_TAG) . ');window.location=' . json_encode($tujuan, JSON_HEX_TAG) . ';</script>';
        exit;
    }

    /** Tolak nota tanpa nomor DO untuk PO yang barangnya sudah diterima lewat DO. */
    function pembelian_cek_po_sudah_do($koneksi, $no_po, $kd_cabang)
    {
        $daftar = po_daftar_do($koneksi, $no_po, $kd_cabang);
        if ($daftar) {
            pembelian_tolak(
                "PO $no_po sudah diterima lewat " . implode(', ', $daftar)
                . ". Buat nota lewat Daftar DO > Buat Invoice supaya stok tidak bertambah dua kali.",
                'do_list.php'
            );
        }
    }
}
