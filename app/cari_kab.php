<?php require_once __DIR__ . '/../config/require_login.php'; fm_require_login(); ?>
<option value="">-Pilih Kabupaten/Kota-</option>

<?php
		include "../config/koneksi.php";
	error_reporting(E_ALL ^ E_DEPRECATED);

	$sql = mysqli_query($koneksi,"select kode, nama FROM tbl_adm where left(kode,2)='".$_POST["kec"]."' and length(kode)='5'");
	while($data_prov = mysqli_fetch_array($sql)){
?>
	<option value="<?php echo $data_prov["kode"] ?>">[<?php echo $data_prov["kode"] ?>] - <?php echo $data_prov["nama"] ?></option><br>
<?php
	}
?>