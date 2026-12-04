<?php
// Nama baris tblservis_jasa: no_item bisa kode workorder, kode master jasa, atau item lama.
if (!function_exists('fm_nama_jasa')) {
    function fm_nama_jasa($koneksi, $kode)
    {
        static $cache = [];
        if (isset($cache[$kode])) {
            return $cache[$kode];
        }
        $k = mysqli_real_escape_string($koneksi, (string) $kode);
        $sumber = [
            "SELECT nama_wo FROM tbworkorderheader WHERE kode_wo='$k' LIMIT 1",
            "SELECT namaitem FROM tblitem_jasa WHERE noitem='$k' LIMIT 1",
            "SELECT namaitem FROM tblitem WHERE noitem='$k' LIMIT 1",
        ];
        foreach ($sumber as $sql) {
            $q = mysqli_query($koneksi, $sql);
            $row = $q ? mysqli_fetch_row($q) : null;
            if ($row && trim((string) $row[0]) !== '') {
                return $cache[$kode] = $row[0];
            }
        }
        return $cache[$kode] = (string) $kode;
    }
}
