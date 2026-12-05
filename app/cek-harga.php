<?php
// Cek Harga Barang/Jasa (baca saja). Padanan FRM_CEKHARGA di FITMOTOR APP.mdb.
// Harga = tblitem_harga_cabang cabang login, jatuh ke tblitem bila cabang belum punya harga
// (sama dengan view_cari_item yang dipakai layar penjualan/servis).
session_start();
if (empty($_SESSION['_iduser'])) {
    header("location:../index.php");
    exit;
}
include "../config/koneksi.php";
require_once "_include_menu_rbac.php";

function ch_rows($koneksi, $sql, array $params = [])
{
    $stmt = mysqli_prepare($koneksi, $sql);
    if (!$stmt) {
        error_log("[cek-harga] " . mysqli_error($koneksi));
        return null;
    }
    if ($params) {
        mysqli_stmt_bind_param($stmt, str_repeat('s', count($params)), ...$params);
    }
    if (!mysqli_stmt_execute($stmt)) {
        error_log("[cek-harga] " . mysqli_stmt_error($stmt));
        return null;
    }
    $rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $rows;
}

function ch_h($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function ch_rp($n)
{
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
}

function ch_qty($n)
{
    $s = number_format((float) $n, 2, ',', '.');
    return substr($s, -3) === ',00' ? substr($s, 0, -3) : $s;
}

// Setiap kata harus cocok di salah satu kolom: "kampas beat" menemukan "KAMPAS REM BEAT".
function ch_cari($q, array $kolom, array &$params)
{
    $syarat = [];
    foreach (preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY) as $kata) {
        $like = '%' . addcslashes($kata, '%_\\') . '%';
        $atau = [];
        foreach ($kolom as $k) {
            $atau[] = "$k LIKE ?";
            $params[] = $like;
        }
        $syarat[] = '(' . implode(' OR ', $atau) . ')';
    }
    return $syarat;
}

function ch_get($nama)
{
    return isset($_GET[$nama]) && is_string($_GET[$nama]) ? trim($_GET[$nama]) : '';
}

$id_user = $_SESSION['_iduser'];
$kd_cabang = (string) $_SESSION['_cabang'];
$lihat_pokok = canAccessPage($koneksi, $id_user, 'barang_read');

$user = ch_rows($koneksi, "SELECT nama_user, foto_user FROM tbuser WHERE id=?", [$id_user]);
$_nama = $user[0]['nama_user'] ?? '';
$foto_user = !empty($user[0]['foto_user']) ? $user[0]['foto_user'] : 'file_upload/avatar.png';

$cabang = ch_rows($koneksi, "SELECT kode_cabang, nama_cabang FROM tbcabang ORDER BY nama_cabang") ?: [];
$nama_cabang = $kd_cabang;
foreach ($cabang as $c) {
    if ($c['kode_cabang'] === $kd_cabang) {
        $nama_cabang = $c['nama_cabang'];
    }
}

$tab = ch_get('tab') === 'jasa' ? 'jasa' : 'barang';
$q = ch_get('q');
$jenis = ch_get('jenis');
$stok = ch_get('stok');
$kd = ch_get('kd');
$batas = 100;
$gagal = false;
$lebih = false;

// Pilihan jenis dari barang yang ada: kode jenis hasil sinkron Access (ORISIN, IMITAS, ...) tidak ada di tbljenis.
$daftar_jenis = ch_rows($koneksi, "SELECT i.jenis AS kodejenis, COALESCE(MAX(j.namajenis), i.jenis) AS namajenis
                                     FROM tblitem i LEFT JOIN tbljenis j ON j.kodejenis = i.jenis
                                    WHERE i.statusitem = '1' AND i.jenis <> ''
                                 GROUP BY i.jenis ORDER BY namajenis") ?: [];

$barang = $jasa = $paket = [];
$detail = null;
$per_cabang = [];
$dicari = ($q !== '' || $jenis !== '');

if ($tab === 'barang' && $kd !== '') {
    $d = ch_rows($koneksi, "SELECT i.noitem, i.namaitem, i.kodebarcode, i.satuan, i.hargapokok, i.hargajual,
                                   COALESCE(j.namajenis, i.jenis) AS namajenis
                              FROM tblitem i LEFT JOIN tbljenis j ON j.kodejenis = i.jenis
                             WHERE i.noitem = ? AND i.statusitem = '1'", [$kd]);
    if ($d === null) {
        $gagal = true;
    } elseif ($d) {
        $detail = $d[0];
        $harga = ch_rows($koneksi, "SELECT kd_cabang, hargapokok, hargajual FROM tblitem_harga_cabang WHERE noitem = ?", [$kd]);
        $saldo = ch_rows($koneksi, "SELECT kd_cabang, SUM(masuk - keluar) AS saldo FROM tbstok WHERE no_item = ? GROUP BY kd_cabang", [$kd]);
        $gagal = ($harga === null || $saldo === null);
        $harga = array_column($harga ?: [], null, 'kd_cabang');
        $saldo = array_column($saldo ?: [], 'saldo', 'kd_cabang');
        foreach ($cabang as $c) {
            $k = $c['kode_cabang'];
            $per_cabang[] = [
                'kode' => $k,
                'nama' => $c['nama_cabang'],
                'khusus' => isset($harga[$k]),
                'hargapokok' => $harga[$k]['hargapokok'] ?? $detail['hargapokok'],
                'hargajual' => $harga[$k]['hargajual'] ?? $detail['hargajual'],
                'saldo' => $saldo[$k] ?? 0,
            ];
        }
    }
} elseif ($tab === 'barang' && $dicari) {
    $params = [$kd_cabang];
    $where = ["i.statusitem = '1'", "i.noitem NOT IN ('-','--')"];
    $where = array_merge($where, ch_cari($q, ['i.noitem', 'i.namaitem', 'i.kodebarcode'], $params));
    if ($jenis !== '') {
        $where[] = "i.jenis = ?";
        $params[] = $jenis;
    }
    if ($stok === 'ada' || $stok === 'kosong') {
        $op = $stok === 'ada' ? '>' : '<=';
        $where[] = "(SELECT COALESCE(SUM(s.masuk - s.keluar), 0) FROM tbstok s
                      WHERE s.no_item = i.noitem AND s.kd_cabang = ?) $op 0";
        $params[] = $kd_cabang;
    }
    $barang = ch_rows($koneksi, "SELECT i.noitem, i.namaitem, i.satuan, COALESCE(j.namajenis, i.jenis) AS namajenis,
                                        COALESCE(h.hargapokok, i.hargapokok) AS hargapokok,
                                        COALESCE(h.hargajual, i.hargajual) AS hargajual,
                                        h.noitem IS NOT NULL AS harga_cabang
                                   FROM tblitem i
                              LEFT JOIN tblitem_harga_cabang h ON h.noitem = i.noitem AND h.kd_cabang = ?
                              LEFT JOIN tbljenis j ON j.kodejenis = i.jenis
                                  WHERE " . implode(' AND ', $where) . "
                               ORDER BY i.namaitem LIMIT " . ($batas + 1), $params);
    if ($barang === null) {
        $gagal = true;
        $barang = [];
    }
    $lebih = count($barang) > $batas;
    $barang = array_slice($barang, 0, $batas);
    if ($barang) {
        $kode = array_column($barang, 'noitem');
        $tanda = implode(',', array_fill(0, count($kode), '?'));
        $saldo = ch_rows($koneksi, "SELECT no_item, SUM(masuk - keluar) AS semua,
                                           SUM(CASE WHEN kd_cabang = ? THEN masuk - keluar ELSE 0 END) AS sini
                                      FROM tbstok WHERE no_item IN ($tanda) GROUP BY no_item",
            array_merge([$kd_cabang], $kode));
        $gagal = ($saldo === null);
        $saldo = array_column($saldo ?: [], null, 'no_item');
        foreach ($barang as &$b) {
            $b['stok_sini'] = $saldo[$b['noitem']]['sini'] ?? 0;
            $b['stok_semua'] = $saldo[$b['noitem']]['semua'] ?? 0;
        }
        unset($b);
    }
} elseif ($tab === 'jasa') {
    $params = [];
    $where = ch_cari($q, ['noitem', 'namaitem'], $params);
    $jasa = ch_rows($koneksi, "SELECT noitem, namaitem, waktu, harga FROM tblitem_jasa"
        . ($where ? " WHERE " . implode(' AND ', $where) : "") . " ORDER BY namaitem LIMIT 300", $params);
    $params = [];
    $where = ch_cari($q, ['kode_wo', 'nama_wo'], $params);
    $paket = ch_rows($koneksi, "SELECT kode_wo, nama_wo, waktu, harga FROM tbworkorderheader"
        . ($where ? " WHERE " . implode(' AND ', $where) : "") . " ORDER BY nama_wo LIMIT 300", $params);
    $gagal = ($jasa === null || $paket === null);
    $jasa = $jasa ?: [];
    $paket = $paket ?: [];
}

$kembali = 'cek-harga.php?' . http_build_query(['q' => $q, 'jenis' => $jenis, 'stok' => $stok]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1" />
    <meta charset="utf-8" />
    <title><?php include "../lib/titel.php"; ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <link rel="stylesheet" href="assets/css/bootstrap.min.css" />
    <link rel="stylesheet" href="assets/font-awesome/4.5.0/css/font-awesome.min.css" />
    <link rel="stylesheet" href="assets/css/fonts.googleapis.com.css" />
    <link rel="stylesheet" href="assets/css/ace.min.css" class="ace-main-stylesheet" id="main-ace-style" />
    <link rel="stylesheet" href="assets/css/ace-skins.min.css" />
    <link rel="stylesheet" href="assets/css/ace-rtl.min.css" />
    <script src="assets/js/ace-extra.min.js"></script>
</head>
<body class="no-skin">
<div id="navbar" class="navbar navbar-default ace-save-state">
    <div class="navbar-container ace-save-state" id="navbar-container">
        <?php include "_include_navbar.php"; ?>
    </div>
</div>
<div class="main-container ace-save-state" id="main-container">
    <div id="sidebar" class="sidebar responsive ace-save-state">
        <?php include "menu_dashboard.php"; ?>
        <div class="sidebar-toggle sidebar-collapse" id="sidebar-collapse">
            <i id="sidebar-toggle-icon" class="ace-icon fa fa-angle-double-left ace-save-state" data-icon1="ace-icon fa fa-angle-double-left" data-icon2="ace-icon fa fa-angle-double-right"></i>
        </div>
    </div>
    <div class="main-content">
        <div class="main-content-inner">
            <div class="breadcrumbs ace-save-state" id="breadcrumbs">
                <ul class="breadcrumb">
                    <li><i class="ace-icon fa fa-home home-icon"></i> <a href="index.php">Home</a></li>
                    <li class="active">Cek Harga</li>
                </ul>
            </div>
            <div class="page-content">
                <div class="page-header">
                    <h1>Cek Harga <small>cabang <?php echo ch_h($nama_cabang); ?></small></h1>
                </div>

                <ul class="nav nav-tabs">
                    <li class="<?php echo $tab === 'barang' ? 'active' : ''; ?>"><a href="cek-harga.php">Barang</a></li>
                    <li class="<?php echo $tab === 'jasa' ? 'active' : ''; ?>"><a href="cek-harga.php?tab=jasa">Jasa &amp; Paket</a></li>
                </ul>
                <div class="space-8"></div>

                <?php if ($gagal) { ?>
                    <div class="alert alert-danger">Data gagal dibaca. Coba lagi; bila tetap gagal, laporkan ke IT.</div>
                <?php } ?>

                <?php if ($detail) { ?>
                    <p><a href="<?php echo ch_h($kembali); ?>"><i class="fa fa-arrow-left"></i> Kembali ke pencarian</a></p>
                    <h4><?php echo ch_h($detail['namaitem']); ?></h4>
                    <p class="text-muted">
                        Kode <?php echo ch_h($detail['noitem']); ?>
                        <?php if ((string) $detail['kodebarcode'] !== '') { ?> | Barcode <?php echo ch_h($detail['kodebarcode']); ?><?php } ?>
                        | <?php echo ch_h($detail['namajenis']); ?> | <?php echo ch_h($detail['satuan']); ?>
                    </p>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Cabang</th>
                                    <?php if ($lihat_pokok) { ?><th class="text-right">Harga Pokok</th><?php } ?>
                                    <th class="text-right">Harga Jual</th>
                                    <th class="text-right">Stok</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($per_cabang as $c) { ?>
                                <tr class="<?php echo $c['kode'] === $kd_cabang ? 'info' : ''; ?>">
                                    <td>
                                        <?php echo ch_h($c['nama']); ?>
                                        <?php if (!$c['khusus']) { ?><span class="label label-grey" title="Cabang ini belum punya harga sendiri">harga umum</span><?php } ?>
                                    </td>
                                    <?php if ($lihat_pokok) { ?><td class="text-right"><?php echo ch_rp($c['hargapokok']); ?></td><?php } ?>
                                    <td class="text-right"><strong><?php echo ch_rp($c['hargajual']); ?></strong></td>
                                    <td class="text-right"><?php echo ch_qty($c['saldo']); ?></td>
                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>

                <?php } else { ?>
                    <form method="get" action="cek-harga.php" class="form-inline">
                        <?php if ($tab === 'jasa') { ?><input type="hidden" name="tab" value="jasa"><?php } ?>
                        <input type="text" name="q" class="form-control" style="min-width:260px" autofocus
                               placeholder="<?php echo $tab === 'jasa' ? 'Nama atau kode jasa' : 'Nama, kode, atau barcode'; ?>"
                               value="<?php echo ch_h($q); ?>">
                        <?php if ($tab === 'barang') { ?>
                            <select name="jenis" class="form-control">
                                <option value="">Semua jenis</option>
                                <?php foreach ($daftar_jenis as $j) { ?>
                                    <option value="<?php echo ch_h($j['kodejenis']); ?>"<?php echo $jenis === (string) $j['kodejenis'] ? ' selected' : ''; ?>><?php echo ch_h($j['namajenis']); ?></option>
                                <?php } ?>
                            </select>
                            <select name="stok" class="form-control">
                                <option value="">Semua stok</option>
                                <option value="ada"<?php echo $stok === 'ada' ? ' selected' : ''; ?>>Stok ada</option>
                                <option value="kosong"<?php echo $stok === 'kosong' ? ' selected' : ''; ?>>Stok kosong</option>
                            </select>
                        <?php } ?>
                        <button type="submit" class="btn btn-primary btn-sm"><i class="fa fa-search"></i> Cari</button>
                    </form>
                    <div class="space-8"></div>

                    <?php if ($tab === 'barang') { ?>
                        <?php if (!$dicari) { ?>
                            <div class="alert alert-info">Ketik nama, kode, atau barcode barang, atau pilih jenis.</div>
                        <?php } elseif (!$barang && !$gagal) { ?>
                            <div class="alert alert-warning">Barang tidak ditemukan.</div>
                        <?php } elseif ($barang) { ?>
                            <?php if ($lebih) { ?>
                                <div class="alert alert-warning">Menampilkan <?php echo $batas; ?> barang pertama. Persempit kata cari.</div>
                            <?php } ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped table-hover">
                                    <thead>
                                        <tr>
                                            <th>Kode</th>
                                            <th>Nama Barang</th>
                                            <th>Jenis</th>
                                            <?php if ($lihat_pokok) { ?><th class="text-right">Harga Pokok</th><?php } ?>
                                            <th class="text-right">Harga Jual</th>
                                            <th class="text-right">Stok Cabang</th>
                                            <th class="text-right">Stok Semua</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($barang as $b) { ?>
                                        <tr class="<?php echo $b['stok_sini'] <= 0 ? 'danger' : ''; ?>">
                                            <td><?php echo ch_h($b['noitem']); ?></td>
                                            <td><?php echo ch_h($b['namaitem']); ?></td>
                                            <td><?php echo ch_h($b['namajenis']); ?></td>
                                            <?php if ($lihat_pokok) { ?><td class="text-right"><?php echo ch_rp($b['hargapokok']); ?></td><?php } ?>
                                            <td class="text-right">
                                                <strong><?php echo ch_rp($b['hargajual']); ?></strong>
                                                <?php if (!$b['harga_cabang']) { ?><br><span class="label label-grey" title="Cabang ini belum punya harga sendiri">harga umum</span><?php } ?>
                                            </td>
                                            <td class="text-right"><?php echo ch_qty($b['stok_sini']); ?> <?php echo ch_h($b['satuan']); ?></td>
                                            <td class="text-right"><?php echo ch_qty($b['stok_semua']); ?></td>
                                            <td class="center">
                                                <a class="btn btn-info btn-minier" href="<?php echo ch_h($kembali . '&' . http_build_query(['kd' => $b['noitem']])); ?>">Per cabang</a>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php } ?>
                    <?php } else { ?>
                        <?php foreach ([['Jasa', $jasa, 'noitem', 'namaitem'], ['Paket Pekerjaan', $paket, 'kode_wo', 'nama_wo']] as $blok) { ?>
                            <h4><?php echo $blok[0]; ?></h4>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped table-hover">
                                    <thead><tr><th width="15%">Kode</th><th>Nama</th><th class="text-right" width="12%">Waktu (menit)</th><th class="text-right" width="15%">Harga</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($blok[1] as $r) { ?>
                                        <tr>
                                            <td><?php echo ch_h($r[$blok[2]]); ?></td>
                                            <td><?php echo ch_h($r[$blok[3]]); ?></td>
                                            <td class="text-right"><?php echo ch_h($r['waktu']); ?></td>
                                            <td class="text-right"><strong><?php echo ch_rp($r['harga']); ?></strong></td>
                                        </tr>
                                    <?php } ?>
                                    <?php if (!$blok[1]) { ?><tr><td colspan="4" class="center text-muted">Tidak ditemukan.</td></tr><?php } ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php } ?>
                    <?php } ?>
                <?php } ?>
            </div>
        </div>
    </div>
    <div class="footer">
        <div class="footer-inner">
            <div class="footer-content"><?php include "../lib/footer.php"; ?></div>
        </div>
    </div>
</div>
<script src="assets/js/jquery-2.1.4.min.js"></script>
<script src="assets/js/bootstrap.min.js"></script>
<script src="assets/js/ace-elements.min.js"></script>
<script src="assets/js/ace.min.js"></script>
</body>
</html>
